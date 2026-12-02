<?php

namespace App\Http\Controllers;

use App\Models\LaporanSurat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Pengingat surat yang BELUM DIBALAS + pengaturan interval pengulangannya
 * (menu "Pengingat" di profil).
 *
 * "Belum dibalas" = surat turun dari Danpus yang sudah dikonfirmasi satuan
 * tetapi belum dikirim balik lewat "Kirim Surat" (LaporanSurat::
 * scopeMenungguBalasanSatuan). Hanya satuan yang boleh mengirim balasan naik
 * (LaporanSurat::satuanBolehKirimBalasanNaik) yang memakai fitur ini.
 */
class PengingatSuratController extends Controller
{
    /** Batas interval (menit) yang boleh diisi pengguna. 0 = tidak diulang. */
    public const MIN_MENIT = 1;

    public const MAKS_MENIT = 1440; // 24 jam

    public const DEFAULT_MENIT = 10;

    /** Daftar surat menunggu balasan (JSON) -- dipoll dashboard sesuai interval. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $satuan = $user->satuan;

        abort_unless(
            $satuan && LaporanSurat::satuanBolehKirimBalasanNaik($satuan->kode),
            403,
            'Pengingat surat tidak berlaku untuk akun ini.'
        );

        $surat = LaporanSurat::with(['satuan', 'tujuanSatuan'])
            ->menungguBalasanSatuan((int) $satuan->id)
            ->get()
            ->sortBy(fn ($s) => $s->dikonfirmasi_at ?? $s->updated_at)
            ->values();

        return response()->json([
            'jumlah' => $surat->count(),
            'interval' => (int) ($user->pengingat_surat_menit ?? self::DEFAULT_MENIT),
            'surat' => $surat->take(3)->map(function ($s) use ($satuan) {
                $sejak = $s->dikonfirmasi_at ?? $s->updated_at;

                return [
                    'perihal' => Str::limit($s->perihalUntuk((int) $satuan->id), 70),
                    'sejak' => $sejak ? $sejak->diffForHumans() : '',
                ];
            })->all(),
            'lainnya' => max(0, $surat->count() - 3),
        ]);
    }

    /** Simpan interval pengingat milik pengguna yang sedang login. */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless(
            $user->satuan && LaporanSurat::satuanBolehKirimBalasanNaik($user->satuan->kode),
            403,
            'Pengingat surat tidak berlaku untuk akun ini.'
        );

        $data = $request->validate([
            // 0 = dimatikan; selain itu bebas antara MIN_MENIT dan MAKS_MENIT.
            'pengingat_surat_menit' => ['required', 'integer', 'between:0,'.self::MAKS_MENIT],
        ], [
            'pengingat_surat_menit.required' => 'Isi interval pengingat terlebih dahulu.',
            'pengingat_surat_menit.integer' => 'Interval pengingat harus berupa angka bulat.',
            'pengingat_surat_menit.between' => 'Interval pengingat harus antara 1 menit sampai 24 jam.',
        ]);

        $user->forceFill(['pengingat_surat_menit' => (int) $data['pengingat_surat_menit']])->save();

        return response()->json([
            'ok' => true,
            'interval' => (int) $user->pengingat_surat_menit,
            'message' => $user->pengingat_surat_menit === 0
                ? 'Pengingat berulang dimatikan.'
                : 'Pengingat diatur setiap '.self::labelMenit((int) $user->pengingat_surat_menit).'.',
        ]);
    }

    public static function labelMenit(int $menit): string
    {
        if ($menit <= 0) {
            return 'Mati';
        }

        return $menit >= 60 && $menit % 60 === 0 ? ($menit / 60).' jam' : $menit.' menit';
    }
}
