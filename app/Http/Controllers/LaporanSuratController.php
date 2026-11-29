<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\LaporanSurat;
use App\Models\LaporanSuratRiwayat;
use App\Models\LaporanSuratTembusan;
use App\Models\Satuan;
use App\Models\User;
use App\Notifications\LaporanSuratBalasanDikonfirmasi;
use App\Notifications\LaporanSuratBaruDiterima;
use App\Notifications\LaporanSuratTembusanDiketahui;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Alur Surat Masuk, Surat Keluar, Disposisi & Tindakan Berkelanjutan:
 *   - Danpus -> Wadan -> Satrap Penindakan -> Wadan -> Danpus (Selesai / Siklus Baru)
 *   - Surat Keluar MURNI (bukan balasan) dari satuan manapun SELAIN Danpus
 *     & Wadan: Satuan -> Danpus (cek & konfirmasi via konfirmasi()) -> SELESAI.
 *     Begitu Danpus konfirmasi, surat otomatis is_selesai=true dan pindah ke
 *     Arsip Surat untuk KEDUA sisi (pengirim asli & Danpus) sekaligus --
 *     Danpus TIDAK mendisposisi ulang record yang sama ke Wadan. Kalau surat
 *     ini perlu ditindaklanjuti, Danpus membuat Surat Keluar BARU dari sisi
 *     dia sendiri (record baru, alur Danpus -> Wadan -> tujuan seperti biasa),
 *     bukan meneruskan surat murni yang sudah tuntas ini.
 *   - ALTERNATIF Konfirmasi: Danpus bisa menekan TERUSKAN pada Surat Keluar
 *     satuan lain (teruskanDanpus()). Record surat yang SAMA berpindah ke
 *     Wadan (disposisi WADAN, prioritas & tindakan dipilih Danpus) lalu
 *     berjalan seperti surat buatan Danpus: Wadan meneruskan ke satuan tujuan
 *     akhir, dan surat tuntas begitu satuan tujuan akhir konfirmasi.
 *   - Disposisi = penerima utama yang harus menangani surat.
 *   - Tindakan = instruksi yang harus dilakukan penerima.
 *   - Tembusan = pihak yang hanya mengetahui/menerima informasi.
 *   - Urdal View Only otomatis saat surat diteruskan ke satuan utama.
 *   - Hasil/RC otomatis masuk ke Urdal begitu Danpus menyatakan Selesai.
 *   - Semua disposisi, tindakan, penerusan, konfirmasi, dan tembusan tersimpan sebagai riwayat.
 */
class LaporanSuratController extends Controller
{
    /**
     * Realtime poll dari JS -- mengembalikan snapshot Surat Masuk, Surat Keluar, dan Arsip Surat.
     */
    public function realtime(Request $request): JsonResponse
    {
        $user   = $request->user()->load('satuan');
        $satuan = $user->satuan;
        abort_unless($satuan, 403, 'Akun belum terhubung ke satuan.');

        $kodeSatuan = strtoupper((string) $satuan->kode);
        $isDanpus   = $kodeSatuan === 'DANPUS';
        // Wadan: surat masuk termasuk yang sudah dikonfirmasi TAPI belum
        // diteruskan ke satuan lain -- surat baru pindah ke Arsip setelah
        // Wadan klik "Teruskan Surat" (tujuan_satuan_id pindah dari Wadan)
        // atau setelah is_selesai. Sama pola dengan DashboardController.
        // Tanpa pengecualian ini, polling realtime akan "menghilangkan"
        // tombol Teruskan Surat begitu Wadan klik Konfirmasi, karena surat
        // langsung dianggap pindah ke Arsip padahal belum diteruskan.
        $isWadan = $kodeSatuan === 'WADAN';
        $bolehKirimBalasan = LaporanSurat::satuanBolehKirimBalasanNaik($kodeSatuan);

        // 1. Surat Masuk:
        //    a. Surat di mana satuan ini adalah tujuan utama (tujuan_satuan_id)
        //       DAN berstatus MENUNGGU (atau, khusus Wadan, DIKONFIRMASI TAPI
        //       belum diteruskan) DAN belum selesai.
        //       (Khusus Danpus: surat awal Danpus TIDAK tampil di Surat Masuk Danpus sendiri,
        //        tetapi tetap di Surat Keluar Danpus sampai selesai).
        //    b. Surat di mana satuan ini terdaftar sebagai View Only atau Tembusan
        //       yang BELUM dikonfirmasi oleh satuan ini, dan belum selesai.
        $suratMasukUtama = LaporanSurat::with(['satuan', 'tujuanSatuan', 'riwayats.pengirimSatuan', 'tembusans'])
            ->where('tujuan_satuan_id', $satuan->id)
            ->where('is_selesai', false)
            ->when($isWadan, function ($q) {
                $q->whereIn('status', [LaporanSurat::STATUS_MENUNGGU, LaporanSurat::STATUS_DIKONFIRMASI]);
            }, function ($q) use ($satuan, $bolehKirimBalasan) {
                $q->where(function ($x) use ($satuan, $bolehKirimBalasan) {
                    $x->where('status', LaporanSurat::STATUS_MENUNGGU);
                    // Alur naik: surat turun dari Danpus yang sudah di-ACC satuan
                    // ini TETAP di Surat Masuk (tombol "Kirim Surat") sampai
                    // satuan ini mengirim balasannya -- bukan pindah ke Arsip.
                    if ($bolehKirimBalasan) {
                        $x->orWhere(fn ($m) => $m->menungguBalasanSatuan($satuan->id));
                    }
                });
            })
            ->when($isDanpus, function ($q) use ($satuan) {
                // Danpus hanya melihat di surat masuk jika dikembalikan/diteruskan kepadanya oleh Wadan/satuan lain
                $q->whereHas('riwayats', function ($rq) use ($satuan) {
                    $rq->where('penerima_satuan_id', $satuan->id);
                });
            })
            ->latest()
            ->get();

        $suratTembusanMasuk = LaporanSurat::with(['satuan', 'tujuanSatuan', 'riwayats.pengirimSatuan', 'tembusans'])
            ->where('is_selesai', false)
            ->whereHas('tembusans', function ($tq) use ($satuan) {
                $tq->where('satuan_id', $satuan->id)
                   ->whereNull('dikonfirmasi_at');
            })
            ->where('tujuan_satuan_id', '!=', $satuan->id)
            ->latest()
            ->get();

        $suratMasuk = $suratMasukUtama->concat($suratTembusanMasuk)->unique('id')->values();

        $payload = [
            'masuk_items_html' => $suratMasuk->map(
                fn (LaporanSurat $s) => view('cyclone.dashboards.partials.surat-masuk-row', ['s' => $s, 'satuan' => $satuan])->render()
            )->implode(''),
        ];

        // 2. Surat Keluar:
        //    Surat yang dibuat oleh satuan ini dan belum selesai / masih berjalan.
        $bisaKirimSurat = in_array($kodeSatuan, Satuan::KODE_KOTAMA, true)
            || in_array($kodeSatuan, Satuan::KODE_SATLAK, true)
            || in_array($kodeSatuan, Satuan::KODE_PEMBINAAN, true)
            || in_array($kodeSatuan, Satuan::KODE_UNSUR_PELAYANAN, true)
            || in_array($kodeSatuan, Satuan::KODE_UNSUR_PEMBANTU_PIMPINAN, true)
            || in_array($kodeSatuan, ['DANPUS', 'WADAN'], true);

        if ($bisaKirimSurat) {
            $terkirim = LaporanSurat::with(['satuan', 'tujuanSatuan', 'riwayats.pengirimSatuan', 'tembusans'])
                ->where('satuan_id', $satuan->id)
                ->where('is_selesai', false)
                // Danpus: surat yang alur 3 step-nya sudah terpenuhi otomatis
                // keluar dari sini & pindah ke Arsip (lihat query Arsip (a)).
                ->when($isDanpus, fn ($q) => $q->alurBelumTuntasSisiPengirim())
                ->latest()
                ->get();

            $payload['terkirim_items_html'] = $terkirim->map(
                fn (LaporanSurat $s) => view('cyclone.dashboards.partials.surat-terkirim-row', ['s' => $s, 'satuan' => $satuan])->render()
            )->implode('');
        }

        // 3. Arsip Surat:
        //    a. PENGIRIM ASLI (pembuat surat, satuan_id): baru masuk Arsip kalau
        //       SELURUH alur Danpus>Wadan>Satuan>Urdal sudah benar-benar tuntas
        //       (is_selesai = true, lewat aksi "Selesai" oleh Danpus) -- BUKAN
        //       cuma karena satu penerima di tengah alur (mis. Wadan) baru
        //       konfirmasi terima. Selama belum is_selesai, surat tetap tampil
        //       di Surat Keluar sisi pengirim (lihat query Surat Keluar di atas),
        //       supaya tidak nyangkut/ganda tampil di dua tempat sekaligus.
        //    b. PEMEGANG SAAT INI (tujuan_satuan_id): masuk Arsip kalau sudah
        //       dia sendiri konfirmasi (STATUS_DIKONFIRMASI) atau surat sudah
        //       is_selesai -- ini status konfirmasi langkahnya SENDIRI, terpisah
        //       dari status pengirim asli di atas.
        //    c. Tembusan yang sudah dikonfirmasi oleh satuan ini.
        //    d. Surat yang PERNAH ditangani/diteruskan oleh satuan ini (tercatat sebagai
        //       pengirim atau penerima di riwayat alur), tapi sekarang tanggung jawabnya
        //       sudah pindah ke satuan lain -- tetap tercatat sebagai riwayat historis di
        //       Arsip, supaya tidak "hilang" begitu saja setelah diteruskan lebih lanjut.
        $arsip = $kodeSatuan === 'URDAL'
            // Urdal = arsip pusat: semua surat yang sudah selesai (filter Asal di UI).
            ? LaporanSurat::with(['satuan', 'tujuanSatuan', 'riwayats.pengirimSatuan', 'tembusans'])->arsipPusat()->latest()->get()->unique('id')->values()
            : LaporanSurat::with(['satuan', 'tujuanSatuan', 'riwayats.pengirimSatuan', 'tembusans'])
            ->where(function ($q) use ($satuan, $isDanpus) {
                // (a) Pengirim asli -- nunggu is_selesai, bukan status per-langkah.
                //     Khusus Danpus: is_selesai ATAU alur 3 step sudah terpenuhi
                //     (Wadan sudah meneruskan & satuan tujuan akhir sudah konfirmasi).
                $q->where('satuan_id', $satuan->id)
                  ->where(function ($fin) use ($isDanpus) {
                      $fin->where('is_selesai', true);
                      if ($isDanpus) {
                          $fin->orWhere(fn ($t) => $t->alurTuntasSisiPengirim());
                      }
                  });
            })
            ->orWhere(function ($q) use ($satuan, $isWadan, $bolehKirimBalasan) {
                // (b) Pemegang saat ini -- status konfirmasi langkahnya sendiri.
                //     Khusus Wadan: SELAMA belum diteruskan (masih tujuan ke
                //     Wadan) dan belum is_selesai, surat TIDAK dianggap masuk
                //     Arsip walau statusnya sudah DIKONFIRMASI -- supaya
                //     tombol Teruskan Surat di Surat Masuk tidak hilang.
                $q->where('tujuan_satuan_id', $satuan->id)
                  ->where(function ($st) use ($isWadan, $bolehKirimBalasan) {
                      if ($isWadan) {
                          $st->where('is_selesai', true);
                      } else {
                          $st->where(function ($d) use ($bolehKirimBalasan) {
                              $d->where('status', LaporanSurat::STATUS_DIKONFIRMASI);
                              // Surat turun dari Danpus yang sudah di-ACC tapi belum
                              // dibalas (alur naik) BELUM boleh masuk Arsip -- masih
                              // di Surat Masuk dengan tombol "Kirim Surat".
                              if ($bolehKirimBalasan) {
                                  $d->whereDoesntHave('satuan', fn ($a) => $a->where('kode', 'DANPUS'));
                              }
                          })->orWhere('is_selesai', true);
                      }
                  });
            })
            ->orWhere(function ($q) use ($satuan) {
                // Tembusan / RC yang sudah dikonfirmasi oleh satuan ini
                $q->whereHas('tembusans', function ($tq) use ($satuan) {
                    $tq->where('satuan_id', $satuan->id)
                       ->whereNotNull('dikonfirmasi_at');
                });
            })
            ->orWhere(function ($q) use ($satuan) {
                // Hasil/RC khusus Urdal
                $q->where('is_selesai', true)
                  ->whereHas('tembusans', function ($tq) use ($satuan) {
                      $tq->where('satuan_id', $satuan->id)
                         ->where('jenis', LaporanSuratTembusan::JENIS_HASIL_RC);
                  });
            })
            ->orWhere(function ($q) use ($satuan) {
                // Pernah menangani (via riwayat), tapi bukan lagi pembuat asli
                // maupun pemegang aktif saat ini -- surat sudah lanjut ke
                // satuan berikutnya, jadi tampil sebagai riwayat historis saja.
                $q->where('satuan_id', '!=', $satuan->id)
                  ->where('tujuan_satuan_id', '!=', $satuan->id)
                  ->whereHas('riwayats', function ($rq) use ($satuan) {
                      $rq->where('pengirim_satuan_id', $satuan->id)
                         ->orWhere('penerima_satuan_id', $satuan->id);
                  });
            })
            ->latest()
            ->get()
            ->unique('id')
            ->values();

        $payload['arsip_items_html'] = $arsip->map(
            fn (LaporanSurat $s) => view('cyclone.dashboards.partials.surat-arsip-row', ['s' => $s, 'satuan' => $satuan])->render()
        )->implode('');

        return response()->json($payload, 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    /**
     * Membuat Surat Baru (Danpus / Kasansi / Satlak / Satuan lain).
     * Jika ada opsi tembusan[] (mis. dari Satrap Penindakan), otomatis dicatat ke laporan_surat_tembusans.
     */
    public function store(Request $request): RedirectResponse
    {
        $user       = $request->user()->load('satuan');
        $satuanAsal = $user->satuan;
        abort_unless($satuanAsal, 403, 'Akun ini belum terhubung ke satuan manapun.');
        $kodeAsal = strtoupper((string) $satuanAsal->kode);
        abort_unless(
            in_array($kodeAsal, Satuan::KODE_KOTAMA, true)
                || in_array($kodeAsal, Satuan::KODE_SATLAK, true)
                || in_array($kodeAsal, Satuan::KODE_PEMBINAAN, true)
                || in_array($kodeAsal, Satuan::KODE_UNSUR_PELAYANAN, true)
                || in_array($kodeAsal, Satuan::KODE_UNSUR_PEMBANTU_PIMPINAN, true)
                || in_array($kodeAsal, ['DANPUS', 'WADAN'], true),
            403,
            'Hanya Kasansi, Satlak, Sdir, Urdal, Pok Analis, atau Danpus/Wadan yang dapat mengirim Surat.'
        );

        // ALUR NAIK (balasan dari satuan penerima ke Wadan): request yang bawa
        // induk_surat_id dilempar ke method terpisah & langsung return, SEBELUM
        // validasi/logika Buat Surat Baru di bawah dijalankan. Jadi surat baru
        // (tanpa induk_surat_id) 100% lewat jalur lama yang tidak berubah.
        if ($request->filled('induk_surat_id')) {
            return $this->kirimBalasanNaik($request);
        }

        $isDanpus       = $kodeAsal === 'DANPUS';
        $prioritasRules = $isDanpus
            ? ['required', 'in:'.implode(',', LaporanSurat::PRIORITAS_DANPUS)]
            : ['required', 'in:Tinggi,Sedang,Rendah,Biasa,Kilat,Rahasia'];

        // Disposisi surat awal Danpus SELALU "WADAN" -- field-nya di form udah
        // dikunci/disable, jadi validasinya juga cuma nerima nilai itu (bukan
        // lagi daftar DISPOSISI_DANPUS_OPTIONS punya Wadan).
        $disposisiRules = $isDanpus
            ? ['required', 'string', 'in:'.LaporanSurat::DISPOSISI_AWAL_DANPUS]
            : ['nullable', 'string'];
        $tindakanRules = $isDanpus
            ? ['required', 'array', 'min:1']
            : ['nullable', 'array'];
        // Isi Ringkasan Surat: opsional buat Danpus (baik Rahasia maupun
        // prioritas lain) -- isinya toh nggak pernah dipaksa wajib lagi
        // sejak field ini dibikin opsional di form Buat Surat Danpus.
        $deskripsiRules = $isDanpus
            ? ['nullable', 'string', 'max:10000']
            : ['required', 'string', 'max:10000'];

        // Fondasi alur "Surat Keluar Murni" (bukan balasan): SEMUA satuan
        // SELAIN Danpus & Wadan wajib mengirim surat keluarnya ke DANPUS
        // dulu -- bukan pilihan bebas seperti sebelumnya (dulu cuma Satlak
        // yang dikunci ke Urdal, sekarang seragam ke Danpus buat SEMUA
        // satuan lain, termasuk Satlak). Alur lanjutannya:
        //   Satuan -> Danpus (cek & konfirmasi) -> disposisi ke Wadan
        //   (LaporanSuratController::disposisiUlang()) -> Wadan disposisi
        //   ke satuan tujuan akhir (LaporanSuratController::teruskan(),
        //   yang otomatis meng-cc Urdal sebagai View Only).
        // Tembusan (CC) tetap boleh bebas pilih satuan lain, KECUALI Danpus
        // & Wadan (keduanya cuma boleh menerima surat lewat alur disposisi
        // resmi di atas, bukan tembusan langsung). Lihat juga penguncian
        // yang sama di sisi form -- resources/views/.../laporan-role.blade.php.
        $isDanpusAtauWadan = in_array($kodeAsal, ['DANPUS', 'WADAN'], true);
        $danpusSatuan      = $isDanpusAtauWadan ? null : Satuan::where('kode', 'DANPUS')->first();
        abort_if(! $isDanpusAtauWadan && ! $danpusSatuan, 500, 'Satuan Danpus belum terdaftar di sistem.');

        $tujuanRules = $danpusSatuan
            ? ['required', 'integer', Rule::in([$danpusSatuan->id])]
            : ['required', 'integer', 'exists:satuans,id'];

        $tembusanItemRules = ['integer', 'exists:satuans,id'];
        if (! $isDanpusAtauWadan) {
            $idDanpusWadan = Satuan::whereIn('kode', ['DANPUS', 'WADAN'])->pluck('id')->all();
            $tembusanItemRules[] = Rule::notIn($idDanpusWadan);
        }

        // Deadline surat SAAT INI cuma dipakai Danpus dengan prioritas
        // Kilat (lihat field Deadline yang muncul di modal Buat Surat Baru,
        // laporan-danpus.blade.php, begitu opsi Kilat dipilih) -- wajib
        // diisi & harus di masa depan waktu itu, tapi tetap nullable buat
        // prioritas lain / satuan pengirim lain yang tidak punya field ini.
        $deadlineRules = $isDanpus
            ? ['nullable', 'date', 'required_if:prioritas,Kilat', 'after:now']
            : ['nullable', 'date'];

        $validated = $request->validate([
            'tujuan_satuan_id' => $tujuanRules,
            'perihal'          => ['required', 'string', 'max:255'],
            'kategori'         => ['required', 'string', 'max:255'],
            'deskripsi'        => $deskripsiRules,
            'prioritas'        => $prioritasRules,
            'deadline_at'      => $deadlineRules,
            'disposisi'        => $disposisiRules,
            'tindakan'         => $tindakanRules,
            'tindakan.*'       => ['string'],
            'tembusan'         => ['nullable', 'array'],
            'tembusan.*'       => $tembusanItemRules,
            'lampiran'         => ['required', 'file', 'max:10240'],
        ], [
            'tujuan_satuan_id.required' => 'Tujuan surat wajib dipilih.',
            'tujuan_satuan_id.in'       => 'Surat Keluar wajib ditujukan ke Danpus terlebih dahulu.',
            'disposisi.required'        => 'Disposisi wajib dipilih.',
            'tindakan.required'         => 'Tindakan wajib dipilih.',
            'tindakan.min'              => 'Pilih minimal satu tindakan.',
            'tembusan.*.not_in'         => 'Tembusan tidak boleh ditujukan ke Danpus atau Wadan.',
            'lampiran.required'         => 'Lampiran wajib diisi untuk mengirim Surat.',
            'deadline_at.required_if'   => 'Deadline wajib diisi untuk prioritas Kilat.',
            'deadline_at.after'         => 'Deadline harus lebih besar dari waktu sekarang.',
        ]);

        abort_if(
            (int) $validated['tujuan_satuan_id'] === (int) $satuanAsal->id,
            422,
            'Tujuan surat tidak boleh satuan sendiri.'
        );

        $tujuan = Satuan::findOrFail($validated['tujuan_satuan_id']);

        $lampiranFile = $request->file('lampiran');
        // Surat Rahasia: lampiran disimpan di disk PRIVAT (tidak bisa dibuka lewat URL publik).
        $diskLampiran = ($isDanpus && ($validated['prioritas'] ?? null) === LaporanSurat::PRIORITAS_DANPUS_RAHASIA)
            ? LaporanSurat::DISK_RAHASIA
            : 'public';
        $lampiranPath = $lampiranFile->store('lampiran-surat', $diskLampiran);
        abort_if(! $lampiranPath, 500, 'Gagal menyimpan file lampiran ke server.');

        // Pembuatan Surat Baru Standar
        $surat = LaporanSurat::create([
            'satuan_id'           => $satuanAsal->id,
            'user_id'             => $user->id,
            'tujuan_satuan_id'    => $tujuan->id,
            'perihal'             => $validated['perihal'],
            'kategori'            => $validated['kategori'] ?? null,
            'deskripsi'           => $validated['deskripsi'] ?? '',
            'prioritas'           => $validated['prioritas'],
            'deadline_at'         => $validated['deadline_at'] ?? null,
            'disposisi'           => $validated['disposisi'] ?? null,
            'tindakan'            => $validated['tindakan'] ?? null,
            'disposisi_terakhir'  => $validated['disposisi'] ?? null,
            'tindakan_terakhir'   => $validated['tindakan'] ?? null,
            'siklus'              => 1,
            'lampiran_path'       => $lampiranPath,
            'lampiran_nama_asli'  => $lampiranFile->getClientOriginalName(),
            'status'              => LaporanSurat::STATUS_MENUNGGU,
        ]);

        // Catat Riwayat Pembuatan Surat Awal
        $riwayat = LaporanSuratRiwayat::create([
            'laporan_surat_id'   => $surat->id,
            'siklus'             => 1,
            'aksi'               => LaporanSuratRiwayat::AKSI_BUAT_SURAT,
            'pengirim_satuan_id' => $satuanAsal->id,
            'penerima_satuan_id' => $tujuan->id,
            'user_id'            => $user->id,
            'disposisi'          => $surat->disposisi,
            'tindakan'           => $surat->tindakan,
            'catatan'            => $surat->deskripsi,
            'lampiran_path'      => $surat->lampiran_path,
            'lampiran_nama_asli' => $surat->lampiran_nama_asli,
        ]);

        // Tambahkan Tembusan opsional jika dipilih
        if (! empty($validated['tembusan'])) {
            foreach ($validated['tembusan'] as $tembusanSatuanId) {
                if ((int) $tembusanSatuanId !== (int) $satuanAsal->id && (int) $tembusanSatuanId !== (int) $tujuan->id) {
                    LaporanSuratTembusan::create([
                        'laporan_surat_id'         => $surat->id,
                        'laporan_surat_riwayat_id' => $riwayat->id,
                        'satuan_id'                => $tembusanSatuanId,
                        'jenis'                    => LaporanSuratTembusan::JENIS_TEMBUSAN,
                    ]);

                    foreach (User::where('satuan_id', $tembusanSatuanId)->get() as $penerimaTembusan) {
                        $penerimaTembusan->notify(new LaporanSuratBaruDiterima($surat));
                    }
                }
            }
        }

        foreach (User::where('satuan_id', $tujuan->id)->get() as $penerima) {
            $penerima->notify(new LaporanSuratBaruDiterima($surat));
        }

        ActivityLog::catat('laporan-surat.create', "Mengirim surat \"{$surat->perihalLog()}\" ke {$tujuan->nama}.", $user, [
            'laporan_surat_id' => $surat->id,
            'tujuan_satuan'    => $tujuan->nama,
            'prioritas'        => $surat->prioritas,
        ]);

        return back()->with('status', 'Surat berhasil dikirim ke '.$tujuan->nama.'.');
    }

    /**
     * ALUR NAIK -- satuan penerima (mis. Duktek) mengirim hasil pelaksanaan
     * surat turun dari Danpus KEMBALI ke Wadan lewat tombol "Kirim Surat" di
     * kartu Surat Masuk (dipanggil dari store() begitu ada induk_surat_id).
     *
     * Ini update baris surat yang SAMA (bukan baris baru): perihal, kategori,
     * prioritas, disposisi, dan tindakan otomatis terbawa, jadi request cuma
     * butuh lampiran + catatan opsional + tembusan opsional. Tujuan SELALU
     * Wadan (Urdal tidak jadi gerbang -- cuma numpang lihat lewat riwayat).
     * Setelah ini Wadan konfirmasi & meneruskan lewat kembalikanKeDanpus()
     * yang sudah ada, lalu Danpus tinggal selesai()/disposisiUlang().
     */
    private function kirimBalasanNaik(Request $request): RedirectResponse
    {
        $user   = $request->user()->load('satuan');
        $satuan = $user->satuan;
        abort_unless($satuan, 403, 'Akun ini belum terhubung ke satuan manapun.');

        $wadan = Satuan::where('kode', 'WADAN')->first();
        abort_unless($wadan, 500, 'Satuan Wadan belum terdaftar di sistem.');

        // Tembusan opsional (Satlak/Sdir/Pok Analis) -- TIDAK boleh ke
        // Wadan/Danpus/Urdal (otomatis/terikat struktural), 21 Kasansi (Kotama),
        // maupun satuan pengirim sendiri.
        $kodeDilarangTembusan = array_merge(LaporanSurat::KODE_TANPA_BALASAN_NAIK, Satuan::KODE_KOTAMA);
        $idDilarang = Satuan::whereIn('kode', $kodeDilarangTembusan)->pluck('id')
            ->push($satuan->id)
            ->all();

        $validated = $request->validate([
            'induk_surat_id' => ['required', 'integer', 'exists:laporan_surats,id'],
            'deskripsi'      => ['nullable', 'string', 'max:10000'],
            'tembusan'       => ['nullable', 'array'],
            'tembusan.*'     => ['integer', 'exists:satuans,id', Rule::notIn($idDilarang)],
            'lampiran'       => ['required', 'file', 'max:10240'],
        ], [
            'lampiran.required'   => 'Lampiran wajib diisi untuk mengirim Surat.',
            'tembusan.*.not_in'   => 'Tembusan tidak boleh ditujukan ke Danpus, Wadan, Urdal, atau satuan Anda sendiri.',
        ]);

        $induk = LaporanSurat::with(['satuan', 'tujuanSatuan', 'riwayats'])->findOrFail($validated['induk_surat_id']);

        abort_unless(
            (int) $induk->tujuan_satuan_id === (int) $satuan->id,
            403,
            'Surat ini bukan sedang berada di satuan Anda, tidak bisa dibalas.'
        );
        abort_if($induk->isSelesai(), 422, 'Surat ini sudah selesai dan tidak bisa dibalas lagi.');
        abort_unless(
            LaporanSurat::satuanBolehKirimBalasanNaik($satuan->kode),
            403,
            'Satuan Anda tidak menggunakan jalur Kirim Surat untuk membalas surat ini.'
        );
        abort_unless(
            strtoupper((string) ($induk->satuan->kode ?? '')) === 'DANPUS',
            422,
            'Kirim Surat hanya untuk membalas surat yang turun dari Danpus.'
        );
        abort_unless(
            $induk->status === LaporanSurat::STATUS_DIKONFIRMASI,
            422,
            'Konfirmasi surat terlebih dahulu sebelum mengirim balasannya.'
        );

        $lampiranFile = $request->file('lampiran');
        $lampiranPath = $lampiranFile->store('lampiran-surat', $induk->diskLampiranBaru());
        abort_if(! $lampiranPath, 500, 'Gagal menyimpan file lampiran ke server.');
        $lampiranNama = $lampiranFile->getClientOriginalName();

        $tembusanIds = collect($validated['tembusan'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        DB::transaction(function () use ($induk, $satuan, $wadan, $user, $validated, $lampiranPath, $lampiranNama, $tembusanIds) {
            // Surat mengalir balik ke Wadan, menunggu konfirmasi Wadan.
            $induk->update([
                'tujuan_satuan_id'   => $wadan->id,
                'status'             => LaporanSurat::STATUS_MENUNGGU,
                'lampiran_path'      => $lampiranPath,
                'lampiran_nama_asli' => $lampiranNama,
                'dikonfirmasi_at'    => null,
                'dikonfirmasi_oleh'  => null,
            ]);

            $riwayat = LaporanSuratRiwayat::create([
                'laporan_surat_id'   => $induk->id,
                'siklus'             => $induk->siklus,
                'aksi'               => LaporanSuratRiwayat::AKSI_SURAT_KELUAR,
                'pengirim_satuan_id' => $satuan->id,
                'penerima_satuan_id' => $wadan->id,
                'user_id'            => $user->id,
                'catatan'            => $validated['deskripsi'] ?? "Hasil pelaksanaan dikirim oleh {$satuan->nama}.",
                'lampiran_path'      => $lampiranPath,
                'lampiran_nama_asli' => $lampiranNama,
            ]);

            foreach ($tembusanIds as $tembusanSatuanId) {
                LaporanSuratTembusan::create([
                    'laporan_surat_id'         => $induk->id,
                    'laporan_surat_riwayat_id' => $riwayat->id,
                    'satuan_id'                => $tembusanSatuanId,
                    'jenis'                    => LaporanSuratTembusan::JENIS_TEMBUSAN,
                ]);
            }
        });

        foreach ($tembusanIds as $tembusanSatuanId) {
            foreach (User::where('satuan_id', $tembusanSatuanId)->get() as $penerimaTembusan) {
                $penerimaTembusan->notify(new LaporanSuratBaruDiterima(
                    $induk,
                    "Tembusan balasan surat dari {$satuan->nama}: {$induk->perihal}"
                ));
            }
        }

        foreach (User::where('satuan_id', $wadan->id)->get() as $penerima) {
            $penerima->notify(new LaporanSuratBaruDiterima(
                $induk,
                "Balasan surat dari {$satuan->nama}: {$induk->perihal}"
            ));
        }

        ActivityLog::catat('laporan-surat.balasan', "Mengirim balasan surat \"{$induk->perihalLog()}\" ke {$wadan->nama}.", $user, [
            'laporan_surat_id' => $induk->id,
            'tujuan_satuan'    => $wadan->nama,
        ]);

        return back()->with('status', 'Surat berhasil dikirim ke '.$wadan->nama.'.');
    }

    /**
     * Konfirmasi / ACC & Terima surat oleh penerima utama,
     * ATAU Konfirmasi tanda mengetahui oleh pihak tembusan / view only.
     */
    public function konfirmasi(Request $request, LaporanSurat $laporanSurat): RedirectResponse|JsonResponse
    {
        $user   = $request->user()->load('satuan');
        $satuan = $user->satuan;
        abort_unless($satuan, 403);

        // Dipakai oleh tombol "Konfirmasi" mode simpel Wadan (dipanggil via
        // fetch/AJAX supaya modal Detail Surat TIDAK ikut ter-reload/tertutup
        // seperti submit form biasa) -- lihat surat-detail-modal.blade.php.
        $wantsJson = $request->wantsJson() || $request->ajax();

        $isTujuanUtama = (int) $laporanSurat->tujuan_satuan_id === (int) $satuan->id;

        // Cek apakah user adalah pihak tembusan / view only
        $tembusanRow = LaporanSuratTembusan::where('laporan_surat_id', $laporanSurat->id)
            ->where('satuan_id', $satuan->id)
            ->first();

        if (! $isTujuanUtama && $tembusanRow) {
            // Konfirmasi Tembusan / View Only
            $tembusanRow->update([
                'dikonfirmasi_at'   => now(),
                'dikonfirmasi_oleh' => $user->id,
            ]);

            ActivityLog::catat('laporan-surat.konfirmasi-tembusan', "Mengkonfirmasi tanda terima surat \"{$laporanSurat->perihalLog()}\".", $user, [
                'laporan_surat_id' => $laporanSurat->id,
                'jenis_tembusan'   => $tembusanRow->jenis,
            ]);

            $pesan = 'Surat "'.$laporanSurat->perihal.'" berhasil dikonfirmasi (Mengetahui).';

            if ($wantsJson) {
                return response()->json(['status' => 'ok', 'message' => $pesan]);
            }

            return back()->with('status', $pesan);
        }

        // Penerima Utama: Konfirmasi / ACC & Terima
        abort_unless($isTujuanUtama, 403, 'Hanya penerima yang dapat mengkonfirmasi surat ini.');

        // Buat notifikasi info alur naik di bawah: cuma kirim sekali, saat
        // surat benar-benar berpindah dari belum-ACC ke ACC (bukan klik ulang).
        $barusanDikonfirmasi = ! $laporanSurat->isDikonfirmasi();

        // Surat Keluar MURNI (dibuat oleh satuan manapun SELAIN Danpus &
        // Wadan) yang dikonfirmasi LANGSUNG oleh Danpus: alurnya TUNTAS di
        // sini saja -- baik dari sisi pengirim asli maupun sisi Danpus,
        // dua-duanya langsung pindah ke Arsip Surat. Danpus TIDAK lagi
        // mendisposisi ulang record yang sama ke Wadan (disposisiUlang());
        // kalau surat ini perlu ditindaklanjuti, Danpus membuat Surat Keluar
        // baru dari sisi dia sendiri (alur Danpus -> Wadan -> tujuan seperti
        // biasa), bukan meneruskan record surat murni ini.
        $kodePengirimAsli     = strtoupper((string) ($laporanSurat->satuan->kode ?? ''));
        $isSuratMurniKeDanpus = strtoupper((string) $satuan->kode) === 'DANPUS'
            && ! in_array($kodePengirimAsli, ['DANPUS', 'WADAN'], true);

        // Surat BUATAN Danpus sendiri yang sudah berputar (Danpus -> Wadan ->
        // satuan -> balasan -> Wadan) lalu kembali & dikonfirmasi Danpus:
        // putaran penuh selesai, jadi otomatis tuntas (pindah ke Arsip Surat,
        // Hasil/RC ke Urdal) tanpa Danpus perlu menekan "Selesai" lagi.
        $isSuratDanpusKembali = strtoupper((string) $satuan->kode) === 'DANPUS'
            && $kodePengirimAsli === 'DANPUS';
        $perluTuntaskan = $isSuratDanpusKembali && ! $laporanSurat->isSelesai();

        // Surat dari satuan LAIN yang diteruskan Danpus ke Wadan (teruskanDanpus())
        // berjalan seperti surat buatan Danpus (Danpus -> Wadan -> satuan tujuan
        // akhir): begitu satuan tujuan akhir konfirmasi, alurnya tuntas -- surat
        // pindah ke Arsip Surat untuk pengirim asli juga. Wadan (peneruskan) &
        // Danpus tidak termasuk: keduanya cuma menjadi perantara.
        $isTuntasTeruskanDanpus = ! in_array(strtoupper((string) $satuan->kode), ['DANPUS', 'WADAN'], true)
            && ! $laporanSurat->isSelesai()
            && $laporanSurat->isDiteruskanDanpus();

        $laporanSurat->update(array_merge([
            'status'            => LaporanSurat::STATUS_DIKONFIRMASI,
            'dikonfirmasi_at'   => now(),
            'dikonfirmasi_oleh' => $user->id,
        ], $isSuratMurniKeDanpus ? ['is_selesai' => true] : [],
           $isTuntasTeruskanDanpus ? ['is_selesai' => true] : [],
           $perluTuntaskan ? ['is_selesai' => true, 'selesai_at' => now(), 'selesai_oleh' => $user->id] : []));

        // Catat riwayat konfirmasi penerima
        $riwayatKonfirmasi = LaporanSuratRiwayat::create([
            'laporan_surat_id'   => $laporanSurat->id,
            'siklus'             => $laporanSurat->siklus,
            'aksi'               => LaporanSuratRiwayat::AKSI_KONFIRMASI,
            'pengirim_satuan_id' => $satuan->id,
            'user_id'            => $user->id,
            'catatan'            => $isSuratMurniKeDanpus
                ? "Surat dikonfirmasi / ACC & Diterima oleh {$satuan->nama}. Surat dianggap tuntas -- tindak lanjut (jika ada) dibuat sebagai Surat Keluar baru oleh Danpus."
                : ($perluTuntaskan
                    ? "Surat dikonfirmasi / ACC & Diterima oleh {$satuan->nama}. Alur surat tuntas -- Hasil / Record Copy (RC) masuk ke Urdal."
                    : ($isTuntasTeruskanDanpus
                        ? "Surat dikonfirmasi / ACC & Diterima oleh {$satuan->nama}. Alur surat tuntas -- surat sudah sampai di satuan tujuan akhir."
                        : "Surat dikonfirmasi / ACC & Diterima oleh {$satuan->nama}.")),
        ]);

        if ($perluTuntaskan) {
            $this->kirimHasilRcKeUrdal($laporanSurat, $riwayatKonfirmasi);
        }

        // Danpus (ujung alur) konfirmasi / ACC surat -> kabari satuan terkait
        // lewat notifikasi INFORMASI (lonceng + suara + push popup; tidak bisa
        // diklik, lihat LaporanSuratBalasanDikonfirmasi):
        //  1) PENGIRIM ASLI surat (mis. Kasansi) -- SELALU, termasuk surat
        //     langsung ke Danpus tanpa balasan sama sekali. Dulu bagian ini
        //     terlewat karena notifikasi hanya dikirim bila ada balasan naik.
        //  2) Satuan yang mengirim BALASAN naik pada siklus ini (mis. Duktek),
        //     kecuali yang sudah masuk di poin 1 supaya tidak dobel.
        // Satuan Danpus sendiri tidak dinotifikasi. Hanya sekali, saat surat
        // benar-benar berpindah dari belum-ACC ke ACC (bukan klik ulang).
        if ($barusanDikonfirmasi && strtoupper((string) $satuan->kode) === 'DANPUS') {
            $pengirimAsliId = (int) $laporanSurat->satuan_id;

            $satuanPembalasIds = $laporanSurat->balasanNaikSiklusIni()
                ->pluck('pengirim_satuan_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->reject(fn ($id) => $id === (int) $satuan->id || $id === $pengirimAsliId)
                ->values();

            if ($pengirimAsliId !== (int) $satuan->id) {
                foreach (User::where('satuan_id', $pengirimAsliId)->get() as $penerimaInfo) {
                    $penerimaInfo->notify(new LaporanSuratBalasanDikonfirmasi($laporanSurat, true));
                }
            }

            if ($satuanPembalasIds->isNotEmpty()) {
                foreach (User::whereIn('satuan_id', $satuanPembalasIds)->get() as $penerimaInfo) {
                    $penerimaInfo->notify(new LaporanSuratBalasanDikonfirmasi($laporanSurat));
                }
            }
        }

        // Konfirmasi / ACC oleh satuan SELAIN Danpus (mis. Wadan menerima surat
        // dari Danpus, atau satuan AKHIR menerima surat yang diteruskan Wadan)
        // -> kabari pihak yang terlibat lewat notifikasi (lonceng + suara +
        // push popup) supaya tahu suratnya sudah diterima/sampai. Hanya sekali,
        // saat surat benar-benar berpindah dari belum-ACC ke ACC (bukan klik
        // ulang). Yang mengonfirmasi sendiri tidak dinotifikasi, dan tiap satuan
        // cuma dapat satu notifikasi. Konfirmasi oleh Danpus sudah ditangani
        // blok di atas.
        //  1) Danpus -- bila PENGIRIM ASLI surat, atau terlibat di riwayat alur.
        //  2) Wadan (peneruskan) -- bila surat ini diteruskan Wadan ke satuan
        //     yang mengonfirmasi (alur Danpus -> Wadan -> satuan akhir).
        if ($barusanDikonfirmasi && strtoupper((string) $satuan->kode) !== 'DANPUS') {
            $siklusIni = (int) $laporanSurat->siklus;

            $riwayatTeruskan = $laporanSurat->riwayats()
                ->where('aksi', LaporanSuratRiwayat::AKSI_TERUSKAN)
                ->where('siklus', $siklusIni)
                ->where('penerima_satuan_id', $satuan->id)
                ->get();
            $sampaiTujuan = $riwayatTeruskan->isNotEmpty();

            $idDanpus = (int) Satuan::whereRaw('UPPER(kode) = ?', ['DANPUS'])->value('id');
            $sudahDinotifikasi = [(int) $satuan->id];

            $kabari = function (int $satuanId, ?string $tab) use ($laporanSurat, $satuan, $sampaiTujuan, &$sudahDinotifikasi): void {
                if ($satuanId <= 0 || in_array($satuanId, $sudahDinotifikasi, true)) {
                    return;
                }
                $sudahDinotifikasi[] = $satuanId;
                foreach (User::where('satuan_id', $satuanId)->get() as $penerimaInfo) {
                    $penerimaInfo->notify(new LaporanSuratBalasanDikonfirmasi(
                        $laporanSurat, true, (string) $satuan->nama, $tab, $sampaiTujuan
                    ));
                }
            };

            // 1) Danpus sebagai pengirim asli.
            if ($kodePengirimAsli === 'DANPUS') {
                $kabari((int) $laporanSurat->satuan_id, null);
            }

            // 1b) Satuan pengirim asli surat yang diteruskan Danpus -- kabari
            //     suratnya sudah sampai & dikonfirmasi satuan tujuan akhir.
            if ($isTuntasTeruskanDanpus) {
                $kabari((int) $laporanSurat->satuan_id, '#arsip-surat');
            }

            if ($sampaiTujuan) {
                // 2) Wadan yang meneruskan -- suratnya sudah di Arsip Surat Wadan.
                foreach ($riwayatTeruskan->pluck('pengirim_satuan_id')->map(fn ($id) => (int) $id)->unique() as $idPeneruskan) {
                    $kabari($idPeneruskan, '#arsip-surat');
                }

                // 3) Danpus yang terlibat di alur (bukan pengirim asli), bila ada.
                if ($idDanpus > 0 && $laporanSurat->riwayats()
                        ->where('siklus', $siklusIni)
                        ->where(fn ($q) => $q->where('pengirim_satuan_id', $idDanpus)->orWhere('penerima_satuan_id', $idDanpus))
                        ->exists()) {
                    $kabari($idDanpus, null);
                }
            }
        }

        ActivityLog::catat('laporan-surat.konfirmasi', "Mengkonfirmasi surat \"{$laporanSurat->perihalLog()}\" dari {$laporanSurat->satuan->nama}.", $user, [
            'laporan_surat_id' => $laporanSurat->id,
            'pengirim_satuan'  => $laporanSurat->satuan->nama,
        ]);

        $pesan = 'Surat "'.$laporanSurat->perihal.'" berhasil dikonfirmasi / ACC & Diterima.';

        if ($wantsJson) {
            return response()->json([
                'status'             => 'ok',
                'message'            => $pesan,
                'dikonfirmasi_oleh'  => $satuan->nama,
                'dikonfirmasi_tanggal' => $laporanSurat->dikonfirmasi_at->translatedFormat('d M Y H:i'),
            ]);
        }

        return back()->with('status', $pesan);
    }

    /**
     * Wadan meneruskan surat ke Satuan Tujuan (misal: Satrap Penindakan).
     * Disposisi + Tindakan + Lampiran (opsional baru).
     * Urdal otomatis masuk sebagai View Only!
     */
    public function teruskan(Request $request, LaporanSurat $laporanSurat): RedirectResponse
    {
        $user   = $request->user()->load('satuan');
        $satuan = $user->satuan;
        abort_unless($satuan, 403);
        abort_unless(strtoupper((string) $satuan->kode) === 'WADAN', 403, 'Hanya Wadan yang dapat meneruskan surat ini.');
        abort_unless(
            (int) $laporanSurat->tujuan_satuan_id === (int) $satuan->id,
            403,
            'Surat ini bukan sedang berada di satuan Anda.'
        );
        // Catatan: dulu wajib klik "Konfirmasi / ACC & Terima" dulu baru bisa
        // meneruskan. Sekarang Wadan bisa langsung "Teruskan Surat" dari
        // modal Surat Masuk tanpa langkah konfirmasi terpisah -- kalau surat
        // belum dikonfirmasi, otomatis dikonfirmasi dulu (dicatat ke riwayat)
        // sesaat sebelum diteruskan, supaya jejak riwayatnya tetap lengkap.
        abort_if($laporanSurat->isSelesai(), 422, 'Surat ini sudah selesai.');

        // Wadan hanya boleh meneruskan surat ke Pok Analis, 4 Satlak, dan
        // 4 Sdir/Pembinaan -- Sansidam/Kotama TIDAK boleh jadi tujuan di sini,
        // walau di-request langsung (bukan lewat dropdown UI).
        $kodeWadanTujuan = array_merge(
            Satuan::KODE_UNSUR_PEMBANTU_PIMPINAN,
            Satuan::KODE_SATLAK,
            Satuan::KODE_PEMBINAAN,
        );
        $idTujuanDiizinkan = Satuan::whereIn('kode', $kodeWadanTujuan)->pluck('id')->all();

        $validated = $request->validate([
            'tujuan_satuan_id' => ['required', 'integer', 'exists:satuans,id', Rule::in($idTujuanDiizinkan)],
            'disposisi'        => ['required', 'string'],
            'tindakan'         => ['required', 'array', 'min:1'],
            'tindakan.*'       => ['string'],
            'catatan'          => ['nullable', 'string', 'max:5000'],
            'lampiran'         => ['nullable', 'file', 'max:10240'],
        ], [
            'tujuan_satuan_id.required' => 'Satuan tujuan penerusan wajib dipilih.',
            'tujuan_satuan_id.in'       => 'Satuan tujuan tidak valid untuk disposisi Wadan.',
            'disposisi.required'        => 'Disposisi wajib dipilih.',
            'tindakan.required'         => 'Tindakan wajib dipilih minimal satu.',
            'tindakan.min'              => 'Pilih minimal satu tindakan.',
        ]);

        $tujuan = Satuan::findOrFail($validated['tujuan_satuan_id']);

        // Khusus alur Surat Keluar Murni (satuan -> Danpus -> Wadan): Wadan
        // WAJIB mendisposisikan ke satuan SELAIN satuan yang membuat surat
        // ini di awal (satuan_id) -- tidak masuk akal mengembalikan surat
        // ke satuan yang sama persis sebagai "disposisi baru".
        abort_if(
            (int) $tujuan->id === (int) $laporanSurat->satuan_id,
            422,
            'Satuan tujuan disposisi tidak boleh sama dengan satuan pembuat surat ini.'
        );

        // Auto-konfirmasi implisit kalau surat ini belum sempat dikonfirmasi
        // manual (mis. Wadan langsung klik "Teruskan Surat" dari surat baru).
        if (! $laporanSurat->isDikonfirmasi()) {
            $laporanSurat->update([
                'status'            => LaporanSurat::STATUS_DIKONFIRMASI,
                'dikonfirmasi_at'   => now(),
                'dikonfirmasi_oleh' => $user->id,
            ]);

            LaporanSuratRiwayat::create([
                'laporan_surat_id'   => $laporanSurat->id,
                'siklus'             => $laporanSurat->siklus,
                'aksi'               => LaporanSuratRiwayat::AKSI_KONFIRMASI,
                'pengirim_satuan_id' => $satuan->id,
                'user_id'            => $user->id,
                'catatan'            => "Surat dikonfirmasi / ACC & Diterima oleh {$satuan->nama}.",
            ]);
        }

        $lampiranPath     = $laporanSurat->lampiran_path;
        $lampiranNamaAsli = $laporanSurat->lampiran_nama_asli;

        if ($request->hasFile('lampiran')) {
            $file             = $request->file('lampiran');
            $lampiranPath     = $file->store('lampiran-surat', $laporanSurat->diskLampiranBaru());
            $lampiranNamaAsli = $file->getClientOriginalName();
        }

        // Update surat agar dipegang oleh satuan tujuan baru
        $laporanSurat->update([
            'tujuan_satuan_id'   => $tujuan->id,
            'disposisi_terakhir' => $validated['disposisi'],
            'tindakan_terakhir'  => $validated['tindakan'],
            'status'             => LaporanSurat::STATUS_MENUNGGU,
            'lampiran_path'      => $lampiranPath,
            'lampiran_nama_asli' => $lampiranNamaAsli,
            'dikonfirmasi_at'    => null,
            'dikonfirmasi_oleh'  => null,
        ]);

        // Catat ke riwayat
        $riwayat = LaporanSuratRiwayat::create([
            'laporan_surat_id'   => $laporanSurat->id,
            'siklus'             => $laporanSurat->siklus,
            'aksi'               => LaporanSuratRiwayat::AKSI_TERUSKAN,
            'pengirim_satuan_id' => $satuan->id,
            'penerima_satuan_id' => $tujuan->id,
            'user_id'            => $user->id,
            'disposisi'          => $validated['disposisi'],
            'tindakan'           => $validated['tindakan'],
            'catatan'            => $validated['catatan'] ?? "Diteruskan ke {$tujuan->nama} oleh {$satuan->nama}.",
            'lampiran_path'      => $lampiranPath,
            'lampiran_nama_asli' => $lampiranNamaAsli,
        ]);

        // Requirement 3: URDAL otomatis masuk sebagai View Only jika tujuan bukan Urdal
        $urdalSatuan = Satuan::where('kode', 'URDAL')->first();
        if ($urdalSatuan && (int) $tujuan->id !== (int) $urdalSatuan->id && (int) $satuan->id !== (int) $urdalSatuan->id) {
            LaporanSuratTembusan::create([
                'laporan_surat_id'         => $laporanSurat->id,
                'laporan_surat_riwayat_id' => $riwayat->id,
                'satuan_id'                => $urdalSatuan->id,
                'jenis'                    => LaporanSuratTembusan::JENIS_VIEW_ONLY,
            ]);

            foreach (User::where('satuan_id', $urdalSatuan->id)->get() as $u) {
                $u->notify(new LaporanSuratBaruDiterima($laporanSurat));
            }
        }

        foreach (User::where('satuan_id', $tujuan->id)->get() as $p) {
            $p->notify(new LaporanSuratBaruDiterima($laporanSurat));
        }

        ActivityLog::catat('laporan-surat.teruskan', "Meneruskan surat \"{$laporanSurat->perihalLog()}\" ke {$tujuan->nama}.", $user, [
            'laporan_surat_id' => $laporanSurat->id,
            'tujuan_satuan'    => $tujuan->nama,
            'disposisi'        => $validated['disposisi'],
        ]);

        return back()->with('status', 'Surat berhasil diteruskan ke '.$tujuan->nama.'.');
    }

    /**
     * Danpus MENERUSKAN Surat Keluar dari satuan lain (satuan -> Danpus) ke
     * Wadan, sebagai pilihan lain di samping tombol Konfirmasi.
     *
     * Prosesnya sama seperti Danpus mengeluarkan surat sendiri: Danpus memilih
     * prioritas (Biasa / Kilat / Rahasia, + deadline bila Kilat) dan tindakan,
     * disposisi otomatis & terkunci ke WADAN, lalu surat berpindah ke Wadan
     * (Wadan konfirmasi & meneruskan ke satuan tujuan akhir lewat teruskan()).
     *
     * Surat TETAP satu record yang sama (bukan surat baru), jadi riwayat dari
     * satuan pengirim sampai satuan tujuan akhir utuh dalam satu surat. Surat
     * baru tuntas begitu satuan tujuan akhir konfirmasi (lihat konfirmasi()).
     * Konfirmasi biasa oleh Danpus tetap menuntaskan surat seperti sebelumnya.
     */
    public function teruskanDanpus(Request $request, LaporanSurat $laporanSurat): RedirectResponse
    {
        $user   = $request->user()->load('satuan');
        $satuan = $user->satuan;
        abort_unless($satuan && strtoupper((string) $satuan->kode) === 'DANPUS', 403, 'Hanya Danpus yang dapat meneruskan surat ini.');
        abort_unless(
            (int) $laporanSurat->tujuan_satuan_id === (int) $satuan->id,
            403,
            'Surat ini bukan sedang berada di Danpus.'
        );
        abort_if($laporanSurat->isSelesai(), 422, 'Surat ini sudah selesai.');
        abort_if($laporanSurat->isDikonfirmasi(), 422, 'Surat ini sudah dikonfirmasi, tidak dapat diteruskan lagi.');

        $laporanSurat->loadMissing('satuan');
        $kodePengirim = strtoupper((string) ($laporanSurat->satuan->kode ?? ''));
        abort_if(
            in_array($kodePengirim, ['DANPUS', 'WADAN'], true),
            422,
            'Hanya Surat Keluar dari satuan lain yang dapat diteruskan dari sini.'
        );
        abort_if(
            $laporanSurat->riwayats()
                ->where('aksi', LaporanSuratRiwayat::AKSI_TERUSKAN)
                ->where('pengirim_satuan_id', $satuan->id)
                ->exists(),
            422,
            'Surat ini sudah pernah diteruskan oleh Danpus.'
        );

        $wadanSatuan = Satuan::whereRaw('UPPER(kode) = ?', ['WADAN'])->first();
        abort_if(! $wadanSatuan, 500, 'Satuan Wadan belum terdaftar di sistem.');

        $validated = $request->validate([
            'prioritas'   => ['required', 'in:'.implode(',', LaporanSurat::PRIORITAS_DANPUS)],
            'deadline_at' => ['nullable', 'date', 'required_if:prioritas,Kilat', 'after:now'],
            'tindakan'    => ['required', 'array', 'min:1'],
            'tindakan.*'  => ['string'],
            'catatan'     => ['nullable', 'string', 'max:5000'],
            'lampiran'    => ['nullable', 'file', 'max:10240'],
        ], [
            'prioritas.required'      => 'Prioritas wajib dipilih.',
            'tindakan.required'       => 'Tindakan wajib dipilih minimal satu.',
            'tindakan.min'            => 'Pilih minimal satu tindakan.',
            'deadline_at.required_if' => 'Deadline wajib diisi untuk prioritas Kilat.',
            'deadline_at.after'       => 'Deadline harus lebih besar dari waktu sekarang.',
        ]);

        // Danpus memutuskan prioritas surat di sini (seperti saat membuat surat
        // sendiri). Deadline hanya diubah untuk Kilat; selain itu dibiarkan.
        $laporanSurat->update([
            'prioritas'   => $validated['prioritas'],
            'deadline_at' => $validated['prioritas'] === LaporanSurat::PRIORITAS_DANPUS_KILAT
                ? $validated['deadline_at']
                : $laporanSurat->deadline_at,
        ]);

        $lampiranPath     = $laporanSurat->lampiran_path;
        $lampiranNamaAsli = $laporanSurat->lampiran_nama_asli;

        if ($request->hasFile('lampiran')) {
            $file             = $request->file('lampiran');
            $lampiranPath     = $file->store('lampiran-surat', $laporanSurat->diskLampiranBaru());
            $lampiranNamaAsli = $file->getClientOriginalName();
        }

        // Prioritas bisa berubah (mis. jadi / tidak lagi Rahasia) -- pastikan semua
        // berkas lampiran surat ini berada di disk yang sesuai (privat untuk Rahasia).
        $this->selarasDiskLampiran(
            $laporanSurat,
            array_merge($laporanSurat->riwayats()->pluck('lampiran_path')->all(), [$lampiranPath])
        );

        $disposisi = LaporanSurat::DISPOSISI_AWAL_DANPUS;

        // Konfirmasi implisit Danpus (diterima lalu langsung diteruskan), dicatat
        // ke riwayat -- pola yang sama dengan teruskan() milik Wadan.
        LaporanSuratRiwayat::create([
            'laporan_surat_id'   => $laporanSurat->id,
            'siklus'             => $laporanSurat->siklus,
            'aksi'               => LaporanSuratRiwayat::AKSI_KONFIRMASI,
            'pengirim_satuan_id' => $satuan->id,
            'user_id'            => $user->id,
            'catatan'            => "Surat dikonfirmasi / ACC & Diterima oleh {$satuan->nama}.",
        ]);

        $laporanSurat->update([
            'tujuan_satuan_id'   => $wadanSatuan->id,
            'disposisi_terakhir' => $disposisi,
            'tindakan_terakhir'  => $validated['tindakan'],
            'status'             => LaporanSurat::STATUS_MENUNGGU,
            'lampiran_path'      => $lampiranPath,
            'lampiran_nama_asli' => $lampiranNamaAsli,
            'dikonfirmasi_at'    => null,
            'dikonfirmasi_oleh'  => null,
        ]);

        LaporanSuratRiwayat::create([
            'laporan_surat_id'   => $laporanSurat->id,
            'siklus'             => $laporanSurat->siklus,
            'aksi'               => LaporanSuratRiwayat::AKSI_TERUSKAN,
            'pengirim_satuan_id' => $satuan->id,
            'penerima_satuan_id' => $wadanSatuan->id,
            'user_id'            => $user->id,
            'disposisi'          => $disposisi,
            'tindakan'           => $validated['tindakan'],
            'catatan'            => $validated['catatan'] ?? "Diteruskan ke {$wadanSatuan->nama} oleh {$satuan->nama}.",
            'lampiran_path'      => $lampiranPath,
            'lampiran_nama_asli' => $lampiranNamaAsli,
        ]);

        // Kabari Wadan (penerima baru) & satuan pengirim asli (suratnya sudah
        // diterima Danpus dan sedang diteruskan).
        foreach (User::where('satuan_id', $wadanSatuan->id)->get() as $p) {
            $p->notify(new LaporanSuratBaruDiterima($laporanSurat));
        }
        foreach (User::where('satuan_id', $laporanSurat->satuan_id)->get() as $p) {
            $p->notify(new LaporanSuratBalasanDikonfirmasi($laporanSurat, true));
        }

        ActivityLog::catat('laporan-surat.teruskan-danpus', "Meneruskan surat \"{$laporanSurat->perihalLog()}\" ke {$wadanSatuan->nama}.", $user, [
            'laporan_surat_id' => $laporanSurat->id,
            'pengirim_satuan'  => $laporanSurat->satuan->nama,
            'prioritas'        => $laporanSurat->prioritas,
            'disposisi'        => $disposisi,
        ]);

        return back()->with('status', 'Surat berhasil diteruskan ke '.$wadanSatuan->nama.'.');
    }

    /**
     * Pindahkan berkas lampiran ke disk yang sesuai prioritas surat: disk privat
     * untuk surat Rahasia, disk publik untuk selainnya. Path berkas tidak berubah,
     * jadi semua rujukan di riwayat tetap valid. Berkas yang sudah di disk yang
     * benar (atau tidak ditemukan) dilewati.
     *
     * @param  array<int, string|null>  $paths
     */
    private function selarasDiskLampiran(LaporanSurat $surat, array $paths): void
    {
        $diskTujuan = $surat->diskLampiranBaru();
        $diskAsal   = $diskTujuan === 'public' ? LaporanSurat::DISK_RAHASIA : 'public';

        foreach (array_unique(array_filter($paths)) as $path) {
            if (Storage::disk($diskTujuan)->exists($path) || ! Storage::disk($diskAsal)->exists($path)) {
                continue;
            }

            $stream = Storage::disk($diskAsal)->readStream($path);
            if (! $stream) {
                continue;
            }

            Storage::disk($diskTujuan)->writeStream($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            Storage::disk($diskAsal)->delete($path);
        }
    }

    /**
     * Wadan meneruskan surat kembali ke Danpus untuk keputusan akhir.
     */
    public function kembalikanKeDanpus(Request $request, LaporanSurat $laporanSurat): RedirectResponse
    {
        $user   = $request->user()->load('satuan');
        $satuan = $user->satuan;
        abort_unless($satuan, 403);
        abort_unless(strtoupper((string) $satuan->kode) === 'WADAN', 403, 'Hanya Wadan yang dapat meneruskan surat ini ke Danpus.');
        abort_unless(
            (int) $laporanSurat->tujuan_satuan_id === (int) $satuan->id,
            403,
            'Surat ini bukan sedang berada di satuan Anda.'
        );
        abort_unless($laporanSurat->isDikonfirmasi(), 422, 'Konfirmasi surat terlebih dahulu sebelum meneruskannya ke Danpus.');
        abort_if($laporanSurat->isSelesai(), 422, 'Surat ini sudah selesai.');

        $danpusSatuan = Satuan::where('kode', 'DANPUS')->firstOrFail();

        $laporanSurat->update([
            'tujuan_satuan_id'  => $danpusSatuan->id,
            'status'            => LaporanSurat::STATUS_MENUNGGU,
            'dikonfirmasi_at'   => null,
            'dikonfirmasi_oleh' => null,
        ]);

        LaporanSuratRiwayat::create([
            'laporan_surat_id'   => $laporanSurat->id,
            'siklus'             => $laporanSurat->siklus,
            'aksi'               => LaporanSuratRiwayat::AKSI_TERUSKAN,
            'pengirim_satuan_id' => $satuan->id,
            'penerima_satuan_id' => $danpusSatuan->id,
            'user_id'            => $user->id,
            'catatan'            => $request->input('catatan', 'Diteruskan kembali ke Danpus untuk keputusan akhir.'),
        ]);

        foreach (User::where('satuan_id', $danpusSatuan->id)->get() as $p) {
            $p->notify(new LaporanSuratBaruDiterima($laporanSurat));
        }

        ActivityLog::catat('laporan-surat.ke-danpus', "Meneruskan surat \"{$laporanSurat->perihalLog()}\" kembali ke Danpus.", $user, [
            'laporan_surat_id' => $laporanSurat->id,
        ]);

        return back()->with('status', 'Surat berhasil diteruskan kembali ke Danpus untuk keputusan akhir.');
    }

    /**
     * Urdal meneruskan surat ke Wadan (mis. setelah cek & konfirmasi Surat
     * Keluar dari Satlak). Sekali klik, tanpa form disposisi/tindakan --
     * sama polanya dengan kembalikanKeDanpus() di atas (Wadan -> Danpus).
     */
    public function teruskanKeWadan(Request $request, LaporanSurat $laporanSurat): RedirectResponse
    {
        $user   = $request->user()->load('satuan');
        $satuan = $user->satuan;
        abort_unless($satuan, 403);
        abort_unless(strtoupper((string) $satuan->kode) === 'URDAL', 403, 'Hanya Urdal yang dapat meneruskan surat ini ke Wadan.');
        abort_unless(
            (int) $laporanSurat->tujuan_satuan_id === (int) $satuan->id,
            403,
            'Surat ini bukan sedang berada di satuan Anda.'
        );
        abort_unless($laporanSurat->isDikonfirmasi(), 422, 'Konfirmasi surat terlebih dahulu sebelum meneruskannya ke Wadan.');
        abort_if($laporanSurat->isSelesai(), 422, 'Surat ini sudah selesai.');

        $wadanSatuan = Satuan::where('kode', 'WADAN')->firstOrFail();

        $laporanSurat->update([
            'tujuan_satuan_id'  => $wadanSatuan->id,
            'status'            => LaporanSurat::STATUS_MENUNGGU,
            'dikonfirmasi_at'   => null,
            'dikonfirmasi_oleh' => null,
        ]);

        LaporanSuratRiwayat::create([
            'laporan_surat_id'   => $laporanSurat->id,
            'siklus'             => $laporanSurat->siklus,
            'aksi'               => LaporanSuratRiwayat::AKSI_TERUSKAN,
            'pengirim_satuan_id' => $satuan->id,
            'penerima_satuan_id' => $wadanSatuan->id,
            'user_id'            => $user->id,
            'catatan'            => $request->input('catatan', 'Diteruskan oleh Urdal ke Wadan.'),
        ]);

        foreach (User::where('satuan_id', $wadanSatuan->id)->get() as $p) {
            $p->notify(new LaporanSuratBaruDiterima($laporanSurat));
        }

        ActivityLog::catat('laporan-surat.ke-wadan', "Meneruskan surat \"{$laporanSurat->perihalLog()}\" ke Wadan.", $user, [
            'laporan_surat_id' => $laporanSurat->id,
        ]);

        return back()->with('status', 'Surat berhasil diteruskan ke Wadan.');
    }

    /**
     * Hasil / Record Copy (RC) surat yang tuntas masuk ke Urdal sebagai
     * tembusan jenis HASIL_RC + notifikasi ke user Urdal. Dipakai oleh
     * selesai() (manual) dan konfirmasi() (otomatis, surat buatan Danpus
     * yang sudah kembali & dikonfirmasi Danpus).
     */
    private function kirimHasilRcKeUrdal(LaporanSurat $laporanSurat, LaporanSuratRiwayat $riwayat): void
    {
        $urdalSatuan = Satuan::where('kode', 'URDAL')->first();
        if (! $urdalSatuan) {
            return;
        }

        LaporanSuratTembusan::create([
            'laporan_surat_id'         => $laporanSurat->id,
            'laporan_surat_riwayat_id' => $riwayat->id,
            'satuan_id'                => $urdalSatuan->id,
            'jenis'                    => LaporanSuratTembusan::JENIS_HASIL_RC,
        ]);

        foreach (User::where('satuan_id', $urdalSatuan->id)->get() as $u) {
            $u->notify(new LaporanSuratBaruDiterima($laporanSurat));
        }
    }

    /**
     * Keputusan Danpus: PILIHAN A - Selesai.
     * Surat dianggap selesai, Hasil / Record Copy (RC) otomatis masuk ke Urdal.
     */
    public function selesai(Request $request, LaporanSurat $laporanSurat): RedirectResponse
    {
        $user   = $request->user()->load('satuan');
        $satuan = $user->satuan;
        abort_unless($satuan && strtoupper((string) $satuan->kode) === 'DANPUS', 403, 'Hanya Danpus yang dapat menyelesaikan surat ini.');
        abort_unless(
            (int) $laporanSurat->tujuan_satuan_id === (int) $satuan->id,
            403,
            'Surat ini bukan sedang berada di Danpus.'
        );
        abort_unless($laporanSurat->isDikonfirmasi(), 422, 'Konfirmasi surat terlebih dahulu sebelum menyelesaikannya.');
        abort_if($laporanSurat->isSelesai(), 422, 'Surat ini sudah selesai.');

        $laporanSurat->update([
            'is_selesai'        => true,
            'status'            => LaporanSurat::STATUS_SELESAI,
            'selesai_at'        => now(),
            'selesai_oleh'      => $user->id,
            'dikonfirmasi_at'   => now(),
            'dikonfirmasi_oleh' => $user->id,
        ]);

        $riwayat = LaporanSuratRiwayat::create([
            'laporan_surat_id'   => $laporanSurat->id,
            'siklus'             => $laporanSurat->siklus,
            'aksi'               => LaporanSuratRiwayat::AKSI_SELESAI,
            'pengirim_satuan_id' => $satuan->id,
            'user_id'            => $user->id,
            'catatan'            => $request->input('catatan', 'Surat dinyatakan selesai oleh Danpus. Hasil / Record Copy (RC) masuk ke Urdal.'),
        ]);

        // Requirement 8A & 10: Hasil/RC masuk ke Urdal
        $this->kirimHasilRcKeUrdal($laporanSurat, $riwayat);

        ActivityLog::catat('laporan-surat.selesai', "Menyelesaikan surat \"{$laporanSurat->perihalLog()}\". Hasil/RC masuk ke Urdal.", $user, [
            'laporan_surat_id' => $laporanSurat->id,
        ]);

        return back()->with('status', 'Surat telah selesai. Hasil / RC telah diteruskan ke Urdal.');
    }

    /**
     * Keputusan Danpus: PILIHAN B - Siklus Baru / Tindakan Baru.
     * Membuat disposisi baru (misal kembali ke Wadan) dan memilih tindakan baru.
     * Tindakan lama tetap tercatat sebagai riwayat dan tidak hilang.
     */
    public function disposisiUlang(Request $request, LaporanSurat $laporanSurat): RedirectResponse
    {
        $user   = $request->user()->load('satuan');
        $satuan = $user->satuan;
        abort_unless($satuan && strtoupper((string) $satuan->kode) === 'DANPUS', 403, 'Hanya Danpus yang dapat membuat disposisi ulang.');
        abort_unless(
            (int) $laporanSurat->tujuan_satuan_id === (int) $satuan->id,
            403,
            'Surat ini bukan sedang berada di Danpus.'
        );
        abort_unless($laporanSurat->isDikonfirmasi(), 422, 'Konfirmasi surat terlebih dahulu sebelum membuat disposisi ulang.');
        abort_if($laporanSurat->isSelesai(), 422, 'Surat ini sudah selesai.');

        $validated = $request->validate([
            'tujuan_satuan_id' => ['required', 'integer', 'exists:satuans,id'],
            'disposisi'        => ['required', 'string'],
            'tindakan'         => ['required', 'array', 'min:1'],
            'tindakan.*'       => ['string'],
            'catatan'          => ['nullable', 'string', 'max:5000'],
            'lampiran'         => ['nullable', 'file', 'max:10240'],
        ], [
            'tujuan_satuan_id.required' => 'Satuan tujuan disposisi baru wajib dipilih.',
            'disposisi.required'        => 'Disposisi wajib dipilih.',
            'tindakan.required'         => 'Tindakan wajib dipilih minimal satu.',
            'tindakan.min'              => 'Pilih minimal satu tindakan.',
        ]);

        $tujuan = Satuan::findOrFail($validated['tujuan_satuan_id']);

        $lampiranPath     = $laporanSurat->lampiran_path;
        $lampiranNamaAsli = $laporanSurat->lampiran_nama_asli;

        if ($request->hasFile('lampiran')) {
            $file             = $request->file('lampiran');
            $lampiranPath     = $file->store('lampiran-surat', $laporanSurat->diskLampiranBaru());
            $lampiranNamaAsli = $file->getClientOriginalName();
        }

        $siklusBaru = (int) $laporanSurat->siklus + 1;

        $laporanSurat->update([
            'tujuan_satuan_id'   => $tujuan->id,
            'disposisi_terakhir' => $validated['disposisi'],
            'tindakan_terakhir'  => $validated['tindakan'],
            'siklus'             => $siklusBaru,
            'is_selesai'         => false,
            'status'             => LaporanSurat::STATUS_MENUNGGU,
            'lampiran_path'      => $lampiranPath,
            'lampiran_nama_asli' => $lampiranNamaAsli,
            'dikonfirmasi_at'    => null,
            'dikonfirmasi_oleh'  => null,
        ]);

        LaporanSuratRiwayat::create([
            'laporan_surat_id'   => $laporanSurat->id,
            'siklus'             => $siklusBaru,
            'aksi'               => LaporanSuratRiwayat::AKSI_TERUSKAN,
            'pengirim_satuan_id' => $satuan->id,
            'penerima_satuan_id' => $tujuan->id,
            'user_id'            => $user->id,
            'disposisi'          => $validated['disposisi'],
            'tindakan'           => $validated['tindakan'],
            'catatan'            => $validated['catatan'] ?? "Disposisi baru oleh Danpus (Siklus ke-{$siklusBaru}).",
            'lampiran_path'      => $lampiranPath,
            'lampiran_nama_asli' => $lampiranNamaAsli,
        ]);

        foreach (User::where('satuan_id', $tujuan->id)->get() as $p) {
            $p->notify(new LaporanSuratBaruDiterima($laporanSurat));
        }

        ActivityLog::catat('laporan-surat.disposisi-ulang', "Membuat disposisi baru untuk surat \"{$laporanSurat->perihalLog()}\" (Siklus {$siklusBaru}).", $user, [
            'laporan_surat_id' => $laporanSurat->id,
            'siklus'           => $siklusBaru,
            'tujuan_satuan'    => $tujuan->nama,
        ]);

        return back()->with('status', "Disposisi & tindakan baru berhasil dikirim (Siklus {$siklusBaru}).");
    }

    /**
     * Beri tahu semua pihak terkait bahwa satuan penerima Tembusan / View Only sudah
     * mengetahui surat: Danpus, Wadan, Urdal, satuan pengirim & tujuan surat, serta
     * pengirim/penerima langkah (riwayat) yang membuat tembusan itu (mis. satuan yang
     * mengirim balasan). Satuan yang baru saja mengonfirmasi tidak ikut diberi tahu.
     * Kegagalan kirim tidak boleh menggagalkan konfirmasi itu sendiri.
     */
    private function beritahuTembusanDiketahui(LaporanSurat $surat, LaporanSuratTembusan $tembusan, Satuan $yangMengetahui): void
    {
        try {
            $riwayat = $tembusan->riwayat;

            $satuanIds = Satuan::whereIn('kode', ['DANPUS', 'WADAN', 'URDAL'])->pluck('id')
                ->merge([
                    $surat->satuan_id,
                    $surat->tujuan_satuan_id,
                    $riwayat?->pengirim_satuan_id,
                    $riwayat?->penerima_satuan_id,
                ])
                ->filter()
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->reject(fn ($id) => $id === (int) $yangMengetahui->id)
                ->values();

            if ($satuanIds->isEmpty()) {
                return;
            }

            foreach (User::whereIn('satuan_id', $satuanIds)->get() as $penerima) {
                $penerima->notify(new LaporanSuratTembusanDiketahui($surat, $yangMengetahui->nama));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Buka/unduh berkas lampiran surat Rahasia (disk privat) -- hanya untuk pihak yang
     * berhak (LaporanSurat::bolehLihatIsi). Tanpa $riwayat = lampiran utama surat;
     * dengan $riwayat = lampiran langkah (mis. balasan). Surat biasa tetap memakai URL publik.
     */
    public function lampiran(Request $request, LaporanSurat $laporanSurat, ?LaporanSuratRiwayat $riwayat = null)
    {
        $laporanSurat->loadMissing('riwayats');
        abort_unless($laporanSurat->bolehLihatIsi($request->user()->satuan_id), 403, 'Anda tidak berhak membuka lampiran surat ini.');

        if ($riwayat) {
            abort_unless((int) $riwayat->laporan_surat_id === (int) $laporanSurat->id, 404);
            $path = $riwayat->lampiran_path;
            $nama = $riwayat->lampiran_nama_asli;
        } else {
            $path = $laporanSurat->lampiran_path;
            $nama = $laporanSurat->lampiran_nama_asli;
        }

        $disk = LaporanSurat::diskLampiranAda($path);
        abort_unless($disk, 404, 'Berkas lampiran tidak ditemukan.');

        return Storage::disk($disk)->response($path, $nama ?: basename($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Konfirmasi tanda mengetahui bagi penerima Tembusan / View Only.
     */
    public function konfirmasiTembusan(Request $request, LaporanSurat $laporanSurat): RedirectResponse
    {
        $user   = $request->user()->load('satuan');
        $satuan = $user->satuan;
        abort_unless($satuan, 403);

        $tembusan = LaporanSuratTembusan::where('laporan_surat_id', $laporanSurat->id)
            ->where('satuan_id', $satuan->id)
            ->firstOrFail();

        // Hanya konfirmasi PERTAMA yang memberi tahu pihak lain (klik ganda tidak mengulang notifikasi).
        $sudahDikonfirmasiSebelumnya = $tembusan->dikonfirmasi_at !== null;

        $tembusan->update([
            'dikonfirmasi_at'   => now(),
            'dikonfirmasi_oleh' => $user->id,
        ]);

        if (! $sudahDikonfirmasiSebelumnya) {
            $this->beritahuTembusanDiketahui($laporanSurat, $tembusan, $satuan);
        }

        ActivityLog::catat('laporan-surat.konfirmasi-tembusan', "Mengkonfirmasi tanda mengetahui surat \"{$laporanSurat->perihalLog()}\".", $user, [
            'laporan_surat_id' => $laporanSurat->id,
            'jenis'            => $tembusan->jenis,
        ]);

        return back()->with('status', 'Konfirmasi tanda mengetahui berhasil disimpan.');
    }

    public function destroy(Request $request, LaporanSurat $laporanSurat): RedirectResponse
    {
        $user   = $request->user()->load('satuan');
        $satuan = $user->satuan;
        abort_unless($satuan, 403);
        // Hanya pengirim (satuan asal) yang boleh menghapus dari Arsip Surat
        abort_unless((int) $laporanSurat->satuan_id === (int) $satuan->id, 403);

        if ($laporanSurat->lampiran_path) {
            // berkas bisa di disk publik (surat biasa) atau privat (surat rahasia)
            Storage::disk('public')->delete($laporanSurat->lampiran_path);
            Storage::disk(LaporanSurat::DISK_RAHASIA)->delete($laporanSurat->lampiran_path);
        }
        $perihal = $laporanSurat->perihalLog();
        $laporanSurat->delete();

        ActivityLog::catat('laporan-surat.delete', "Menghapus surat \"{$perihal}\" dari Arsip Surat.", $user, [
            'laporan_surat_id' => $laporanSurat->id,
        ]);

        return back()->with('status', 'Surat berhasil dihapus dari Arsip Surat.');
    }
}
