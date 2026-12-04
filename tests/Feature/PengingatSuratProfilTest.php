<?php

namespace Tests\Feature;

use App\Models\LaporanSurat;
use App\Models\Satuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menu "Pengingat" di profil: interval pengulangan pengingat surat belum
 * dibalas disimpan per pengguna (users.pengingat_surat_menit).
 */
class PengingatSuratProfilTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $kode, string $nama): User
    {
        $satuan = Satuan::firstOrCreate(['kode' => $kode], ['nama' => $nama, 'kategori' => 'Test']);

        return User::create([
            'name' => $nama, 'username' => 'uji_'.strtolower($kode), 'password' => bcrypt('x'),
            'satuan_id' => $satuan->id,
        ]);
    }

    public function test_default_interval_10_menit(): void
    {
        $user = $this->buatUser('SATLAKDUKTEK', 'Satlak Dukteksi');

        $this->assertSame(10, (int) $user->fresh()->pengingat_surat_menit);
    }

    public function test_satuan_bisa_mengatur_interval_pengingat_sendiri(): void
    {
        $user = $this->buatUser('SATLAKDUKTEK', 'Satlak Dukteksi');

        $this->actingAs($user)
            ->patchJson(route('profil-pengingat.update'), ['pengingat_surat_menit' => 30])
            ->assertOk()
            ->assertJson(['ok' => true, 'interval' => 30]);

        $this->assertSame(30, (int) $user->fresh()->pengingat_surat_menit);
    }

    public function test_interval_nol_berarti_pengingat_tidak_diulang(): void
    {
        $user = $this->buatUser('SATLAKDUKTEK', 'Satlak Dukteksi');

        $this->actingAs($user)
            ->patchJson(route('profil-pengingat.update'), ['pengingat_surat_menit' => 0])
            ->assertOk()
            ->assertJson(['interval' => 0]);

        $this->assertSame(0, (int) $user->fresh()->pengingat_surat_menit);
    }

    public function test_interval_bebas_dalam_rentang_diterima(): void
    {
        $user = $this->buatUser('SATLAKDUKTEK', 'Satlak Dukteksi');

        foreach ([1, 7, 45, 90, 1440] as $nilai) {
            $this->actingAs($user)
                ->patchJson(route('profil-pengingat.update'), ['pengingat_surat_menit' => $nilai])
                ->assertOk()
                ->assertJson(['interval' => $nilai]);

            $this->assertSame($nilai, (int) $user->fresh()->pengingat_surat_menit);
        }
    }

    public function test_interval_di_luar_rentang_ditolak(): void
    {
        $user = $this->buatUser('SATLAKDUKTEK', 'Satlak Dukteksi');

        foreach ([1441, 99999, -5, 'abc', 2.5] as $nilai) {
            $this->actingAs($user)
                ->patchJson(route('profil-pengingat.update'), ['pengingat_surat_menit' => $nilai])
                ->assertStatus(422);
        }

        $this->assertSame(10, (int) $user->fresh()->pengingat_surat_menit);
    }

    public function test_danpus_wadan_dan_urdal_tidak_memakai_pengingat(): void
    {
        foreach (['DANPUS' => 'Danpus', 'WADAN' => 'Wadan', 'URDAL' => 'Urdal'] as $kode => $nama) {
            $user = $this->buatUser($kode, $nama);

            $this->actingAs($user)
                ->patchJson(route('profil-pengingat.update'), ['pengingat_surat_menit' => 15])
                ->assertForbidden();

            $this->actingAs($user)
                ->getJson(route('pengingat-surat.index'))
                ->assertForbidden();
        }
    }

    public function test_daftar_pengingat_hanya_memuat_surat_milik_satuan_itu(): void
    {
        $danpus = $this->buatUser('DANPUS', 'Danpus');
        $duktek = $this->buatUser('SATLAKDUKTEK', 'Satlak Dukteksi');

        $this->actingAs($duktek)
            ->getJson(route('pengingat-surat.index'))
            ->assertOk()
            ->assertJson(['jumlah' => 0, 'interval' => 10, 'surat' => []]);

        LaporanSurat::create([
            'satuan_id' => $danpus->satuan_id, 'user_id' => $danpus->id,
            'tujuan_satuan_id' => $duktek->satuan_id, 'perihal' => 'SURAT TUNGGU BALAS',
            'kategori' => 'Umum', 'deskripsi' => 'isi', 'lampiran_path' => 'lampiran-surat/x.pdf',
            'prioritas' => 'Biasa', 'siklus' => 1,
            'status' => LaporanSurat::STATUS_DIKONFIRMASI,
        ]);

        $this->actingAs($duktek)
            ->getJson(route('pengingat-surat.index'))
            ->assertOk()
            ->assertJsonPath('jumlah', 1)
            ->assertJsonPath('surat.0.perihal', 'SURAT TUNGGU BALAS');
    }
}
