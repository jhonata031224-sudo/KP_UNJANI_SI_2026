<?php

namespace Tests\Feature;

use App\Models\LaporanSurat;
use App\Models\LaporanSuratRiwayat;
use App\Models\Satuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Surat Keluar dari satuan LAIN ke Danpus: selain Konfirmasi (yang langsung
 * menuntaskan surat), Danpus kini bisa menekan "Teruskan". Prosesnya sama
 * seperti surat buatan Danpus sendiri: prioritas + tindakan dipilih Danpus,
 * disposisi terkunci ke WADAN, surat berpindah ke Wadan, Wadan meneruskan ke
 * satuan tujuan akhir, dan surat tuntas begitu satuan tujuan akhir konfirmasi.
 *
 * Suratnya TETAP satu record yang sama (bukan surat baru).
 */
class DanpusTeruskanSuratSatuanTest extends TestCase
{
    use RefreshDatabase;

    private array $s = [];
    private array $u = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'DANPUS'       => 'Danpus',
            'WADAN'        => 'Wadan',
            'SATLAKDUKTEK' => 'Satlak Dukteksi',
            'SATLAKKAL'    => 'Satlak Kalsi',
        ] as $kode => $nama) {
            $this->s[$kode] = Satuan::firstOrCreate(['kode' => $kode], ['nama' => $nama, 'kategori' => 'Test']);
            $this->u[$kode] = User::create([
                'name' => $nama, 'username' => 'uji_'.strtolower($kode), 'password' => bcrypt('x'),
                'satuan_id' => $this->s[$kode]->id,
            ]);
        }
    }

    private function buatSuratKeDanpus(string $dariKode = 'SATLAKDUKTEK'): LaporanSurat
    {
        $surat = LaporanSurat::create([
            'satuan_id' => $this->s[$dariKode]->id, 'user_id' => $this->u[$dariKode]->id,
            'tujuan_satuan_id' => $this->s['DANPUS']->id, 'perihal' => 'ANGGARAN MEMBANGUN APLIKASI',
            'kategori' => 'Umum', 'deskripsi' => 'isi', 'lampiran_path' => 'lampiran-surat/x.pdf',
            'lampiran_nama_asli' => 'x.pdf', 'prioritas' => 'Rendah', 'status' => LaporanSurat::STATUS_MENUNGGU,
        ]);
        $surat->refresh();
        LaporanSuratRiwayat::create([
            'laporan_surat_id' => $surat->id, 'siklus' => $surat->siklus, 'aksi' => LaporanSuratRiwayat::AKSI_BUAT_SURAT,
            'pengirim_satuan_id' => $this->s[$dariKode]->id, 'penerima_satuan_id' => $this->s['DANPUS']->id,
            'user_id' => $this->u[$dariKode]->id, 'catatan' => 'x',
        ]);

        return $surat;
    }

    private function teruskan(LaporanSurat $surat, array $override = [])
    {
        return $this->actingAs($this->u['DANPUS'])->post("/laporan-surat/{$surat->id}/teruskan-danpus", array_merge([
            'prioritas' => 'Biasa',
            'tindakan'  => ['CATAT', 'ARSIP'],
        ], $override));
    }

    public function test_danpus_bisa_meneruskan_surat_satuan_ke_wadan_sebagai_record_yang_sama(): void
    {
        $surat = $this->buatSuratKeDanpus();

        $this->teruskan($surat, ['prioritas' => 'Biasa', 'catatan' => 'Mohon ditindaklanjuti'])
            ->assertSessionHasNoErrors();

        $surat->refresh();
        $this->assertSame(1, LaporanSurat::count(), 'Harus tetap satu record surat yang sama.');
        $this->assertSame($this->s['WADAN']->id, (int) $surat->tujuan_satuan_id);
        $this->assertSame($this->s['SATLAKDUKTEK']->id, (int) $surat->satuan_id, 'Pengirim asli tidak berubah.');
        $this->assertSame(LaporanSurat::STATUS_MENUNGGU, $surat->status);
        $this->assertFalse($surat->isSelesai());
        $this->assertSame('Biasa', $surat->prioritas);
        $this->assertSame('WADAN', $surat->disposisi_terakhir);
        $this->assertSame(['CATAT', 'ARSIP'], $surat->tindakan_terakhir);

        $teruskan = $surat->riwayats()->where('aksi', LaporanSuratRiwayat::AKSI_TERUSKAN)->first();
        $this->assertNotNull($teruskan);
        $this->assertSame($this->s['DANPUS']->id, (int) $teruskan->pengirim_satuan_id);
        $this->assertSame($this->s['WADAN']->id, (int) $teruskan->penerima_satuan_id);
        $this->assertSame('Mohon ditindaklanjuti', $teruskan->catatan);
        $this->assertTrue($surat->riwayats()->where('aksi', LaporanSuratRiwayat::AKSI_KONFIRMASI)->exists());

        // Wadan melihatnya di Surat Masuk; satuan pengirim asli tetap di Surat Keluar (belum tuntas).
        $wadan = $this->actingAs($this->u['WADAN'])->getJson('/laporan-surat/realtime')->assertOk()->json();
        $this->assertStringContainsString('ANGGARAN MEMBANGUN APLIKASI', $wadan['masuk_items_html'] ?? '');

        $pengirim = $this->actingAs($this->u['SATLAKDUKTEK'])->getJson('/laporan-surat/realtime')->assertOk()->json();
        $this->assertStringContainsString('ANGGARAN MEMBANGUN APLIKASI', $pengirim['terkirim_items_html'] ?? '');
        $this->assertStringNotContainsString('ANGGARAN MEMBANGUN APLIKASI', $pengirim['arsip_items_html'] ?? '');

        // Danpus: keluar dari Surat Masuk, tercatat di Arsip sebagai riwayat.
        $danpus = $this->actingAs($this->u['DANPUS'])->getJson('/laporan-surat/realtime')->assertOk()->json();
        $this->assertStringNotContainsString('ANGGARAN MEMBANGUN APLIKASI', $danpus['masuk_items_html'] ?? '');
    }

    public function test_alur_penuh_tuntas_saat_satuan_tujuan_akhir_konfirmasi(): void
    {
        $surat = $this->buatSuratKeDanpus('SATLAKDUKTEK');
        $this->teruskan($surat)->assertSessionHasNoErrors();

        // Wadan meneruskan ke satuan tujuan akhir (alur Wadan yang sudah ada).
        $this->actingAs($this->u['WADAN'])->post("/laporan-surat/{$surat->id}/teruskan", [
            'tujuan_satuan_id' => $this->s['SATLAKKAL']->id, 'disposisi' => 'DANSATLAK KALSI', 'tindakan' => ['SELESAIKAN'],
        ])->assertSessionHasNoErrors();

        $surat->refresh();
        $this->assertSame($this->s['SATLAKKAL']->id, (int) $surat->tujuan_satuan_id);
        $this->assertFalse($surat->isSelesai());

        // Satuan tujuan akhir konfirmasi -> alur tuntas untuk semua pihak.
        $this->actingAs($this->u['SATLAKKAL'])->patchJson("/laporan-surat/{$surat->id}/konfirmasi")->assertOk();

        $surat->refresh();
        $this->assertTrue($surat->isSelesai());
        $this->assertSame(LaporanSurat::STATUS_DIKONFIRMASI, $surat->status);

        $pengirim = $this->actingAs($this->u['SATLAKDUKTEK'])->getJson('/laporan-surat/realtime')->assertOk()->json();
        $this->assertStringNotContainsString('ANGGARAN MEMBANGUN APLIKASI', $pengirim['terkirim_items_html'] ?? '');
        $this->assertStringContainsString('ANGGARAN MEMBANGUN APLIKASI', $pengirim['arsip_items_html'] ?? '');
    }

    public function test_konfirmasi_wadan_atas_surat_yang_diteruskan_danpus_belum_menuntaskan(): void
    {
        $surat = $this->buatSuratKeDanpus();
        $this->teruskan($surat)->assertSessionHasNoErrors();

        $this->actingAs($this->u['WADAN'])->patchJson("/laporan-surat/{$surat->id}/konfirmasi")->assertOk();

        $this->assertFalse($surat->fresh()->isSelesai());
    }

    public function test_konfirmasi_biasa_danpus_tetap_menuntaskan_surat(): void
    {
        $surat = $this->buatSuratKeDanpus();

        $this->actingAs($this->u['DANPUS'])->patchJson("/laporan-surat/{$surat->id}/konfirmasi")->assertOk();

        $this->assertTrue($surat->fresh()->isSelesai());
    }

    public function test_kilat_wajib_deadline_dan_tindakan_wajib_dipilih(): void
    {
        $surat = $this->buatSuratKeDanpus();

        $this->teruskan($surat, ['prioritas' => 'Kilat'])->assertSessionHasErrors('deadline_at');
        $this->teruskan($surat, ['tindakan' => []])->assertSessionHasErrors('tindakan');
        $this->teruskan($surat, ['prioritas' => 'Tinggi'])->assertSessionHasErrors('prioritas');

        $this->assertSame($this->s['DANPUS']->id, (int) $surat->fresh()->tujuan_satuan_id, 'Surat belum boleh berpindah.');

        $this->teruskan($surat, ['prioritas' => 'Kilat', 'deadline_at' => now()->addDays(2)->format('Y-m-d H:i')])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($surat->fresh()->deadline_at);
        $this->assertSame('Kilat', $surat->fresh()->prioritas);
    }

    public function test_hanya_danpus_yang_boleh_meneruskan(): void
    {
        $surat = $this->buatSuratKeDanpus();

        foreach (['WADAN', 'SATLAKDUKTEK', 'SATLAKKAL'] as $kode) {
            $this->actingAs($this->u[$kode])->post("/laporan-surat/{$surat->id}/teruskan-danpus", [
                'prioritas' => 'Biasa', 'tindakan' => ['CATAT'],
            ])->assertForbidden();
        }

        $this->assertSame($this->s['DANPUS']->id, (int) $surat->fresh()->tujuan_satuan_id);
    }

    public function test_tidak_bisa_meneruskan_surat_buatan_danpus_sendiri_atau_yang_sudah_dikonfirmasi_atau_dua_kali(): void
    {
        // Surat buatan Danpus sendiri (bukan Surat Keluar satuan lain).
        $sendiri = LaporanSurat::create([
            'satuan_id' => $this->s['DANPUS']->id, 'user_id' => $this->u['DANPUS']->id,
            'tujuan_satuan_id' => $this->s['DANPUS']->id, 'perihal' => 'SURAT DANPUS', 'kategori' => 'Umum',
            'deskripsi' => 'isi', 'lampiran_path' => 'lampiran-surat/y.pdf', 'lampiran_nama_asli' => 'y.pdf',
            'prioritas' => 'Biasa', 'status' => LaporanSurat::STATUS_MENUNGGU,
        ]);
        $this->teruskan($sendiri)->assertStatus(422);

        // Sudah dikonfirmasi (= tuntas).
        $sudah = $this->buatSuratKeDanpus();
        $this->actingAs($this->u['DANPUS'])->patchJson("/laporan-surat/{$sudah->id}/konfirmasi")->assertOk();
        $this->teruskan($sudah)->assertStatus(422);

        // Sudah pernah diteruskan Danpus (kini ada di Wadan): tidak bisa diulang.
        $dua = $this->buatSuratKeDanpus();
        $this->teruskan($dua)->assertSessionHasNoErrors();
        $dua->refresh();
        $dua->update(['tujuan_satuan_id' => $this->s['DANPUS']->id]); // simulasi kembali ke Danpus
        $this->teruskan($dua)->assertStatus(422);
    }

    public function test_prioritas_rahasia_memindahkan_lampiran_ke_disk_privat(): void
    {
        Storage::fake('public');
        Storage::fake(LaporanSurat::DISK_RAHASIA);
        Storage::disk('public')->put('lampiran-surat/x.pdf', 'isi lampiran');

        $surat = $this->buatSuratKeDanpus();
        $this->teruskan($surat, ['prioritas' => 'Rahasia'])->assertSessionHasNoErrors();

        $this->assertSame('Rahasia', $surat->fresh()->prioritas);
        Storage::disk(LaporanSurat::DISK_RAHASIA)->assertExists('lampiran-surat/x.pdf');
        Storage::disk('public')->assertMissing('lampiran-surat/x.pdf');
    }
}
