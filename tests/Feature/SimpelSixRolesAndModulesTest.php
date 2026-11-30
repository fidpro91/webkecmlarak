<?php

namespace Tests\Feature;

use App\Models\JenisLayanan;
use App\Models\NotifikasiLog;
use App\Models\Pengaduan;
use App\Models\Pengaturan;
use App\Models\Permohonan;
use App\Models\SimpelRole;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SimpelSixRolesAndModulesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_six_roles_exist_in_roles_table_and_sync_with_users(): void
    {
        $expectedCodes = [
            'admin',
            'camat',
            'sekcam',
            'kasi_pelayanan',
            'petugas_loket',
            'pengelola_pengaduan',
        ];

        foreach ($expectedCodes as $kode) {
            $this->assertDatabaseHas('roles', ['kode' => $kode]);
        }

        $this->assertEquals(6, SimpelRole::whereIn('kode', $expectedCodes)->count());

        // Test auto-sync role_id and encrypted NIP on User
        $camatUser = User::create([
            'name' => 'Camat Uji',
            'nip' => '197001011995031099',
            'jabatan' => 'Camat Mlarak',
            'username' => 'camat_uji_test',
            'email' => 'camat.uji@mlarak.ponorogo.go.id',
            'password' => Hash::make('password'),
            'role' => 'camat',
            'aktif' => true,
        ]);

        $camatRole = SimpelRole::where('kode', 'camat')->firstOrFail();
        $this->assertEquals($camatRole->id, $camatUser->role_id);
        $this->assertEquals('camat', $camatUser->simpelRoleCode());

        $rawUser = DB::table('users')->where('id', $camatUser->id)->first();
        $this->assertNotEquals('197001011995031099', $rawUser->nip);
        $this->assertEquals('197001011995031099', $camatUser->fresh()->nip);
    }

    public function test_login_by_username_inactive_block_and_role_specific_home_redirects(): void
    {
        $adminSimpel = User::factory()->create([
            'username' => 'sysadmin_simpel_test',
            'role' => 'admin_simpel',
            'aktif' => true,
        ]);
        $camat = User::factory()->create([
            'username' => 'camat_simpel_test',
            'role' => 'camat',
            'aktif' => true,
        ]);
        $pengelolaPengaduan = User::factory()->create([
            'username' => 'tim_skm_test',
            'role' => 'pengelola_pengaduan',
            'aktif' => true,
        ]);
        $nonaktifUser = User::factory()->create([
            'username' => 'petugas_nonaktif_test',
            'role' => 'petugas_loket',
            'aktif' => false,
        ]);

        // Inactive user is rejected
        $this->post('/simpel-admin/login', [
            'email' => 'petugas_nonaktif_test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Login with username -> redirects to System Admin for admin_simpel & records last_login_at
        $this->post('/simpel-admin/login', [
            'email' => 'sysadmin_simpel_test',
            'password' => 'password',
        ])->assertRedirect(route('simpel.admin.sistem.index'));
        $this->assertNotNull($adminSimpel->fresh()->last_login_at);
        $this->post('/simpel-admin/logout');

        // Login as Camat -> redirects to Executive Dashboard
        $this->post('/simpel-admin/login', [
            'email' => 'camat_simpel_test',
            'password' => 'password',
        ])->assertRedirect(route('simpel.admin.eksekutif'));
        $this->post('/simpel-admin/logout');

        // Login as Pengelola Pengaduan -> redirects to Pengaduan Register
        $this->post('/simpel-admin/login', [
            'email' => 'tim_skm_test',
            'password' => 'password',
        ])->assertRedirect(route('simpel.admin.pengaduan.index'));
    }

    public function test_rbac_segregation_of_duties_and_full_paraf_ttd_workflow(): void
    {
        Storage::fake('local');

        $village = Village::firstOrFail();
        $adminSimpel = User::factory()->create(['role' => 'admin_simpel', 'aktif' => true]);
        $camat = User::factory()->create(['role' => 'camat', 'aktif' => true]);
        $sekcam = User::factory()->create(['role' => 'sekcam', 'aktif' => true]);
        $kasi = User::factory()->create(['role' => 'kasi_pelayanan', 'aktif' => true]);
        $petugasLoket = User::factory()->create(['role' => 'petugas_loket', 'aktif' => true]);
        $pengelolaPengaduan = User::factory()->create(['role' => 'pengelola_pengaduan', 'aktif' => true]);

        // 1. Citizen submits Legalisasi (LGS) -> requires Paraf Kasi AND TTD Camat/Sekcam
        $submit = $this->postJson('/layanan/simpel/legalisasi', [
            'nik' => '3502017788990011',
            'nama' => 'Drs. Suryo Wibowo',
            'no_hp' => '081355667788',
            'email' => 'suryo@example.com',
            'desa_pilihan' => (string) $village->id,
            'alamat' => 'Jl. Merdeka No. 5',
            'hubungan_pemohon' => 'diri_sendiri',
            'desa_pengantar_id' => $village->id,
            'no_surat_pengantar_desa' => '470/12/2026',
            'tanggal_surat_pengantar' => now()->toDateString(),
            'setuju_data_pribadi' => '1',
            'jenis_dokumen' => 'daftar_susunan_keluarga_model_c',
            'nama_pns' => 'Drs. Suryo Wibowo',
            'nip' => '197502022000031002',
            'instansi_pns' => 'SMPN 1 Mlarak',
            'no_kk' => '3502016655443322',
            'tujuan_legalisasi' => 'tunjangan_keluarga',
            'jumlah_lembar' => 2,
            'dokumen' => [
                'LGS-01' => UploadedFile::fake()->create('pengantar.pdf', 100, 'application/pdf'),
                'LGS-02' => UploadedFile::fake()->image('ktp.jpg'),
                'LGS-03' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
            ],
        ]);
        $submit->assertStatus(201);

        $permohonan = Permohonan::where('nomor_registrasi', $submit->json('data.nomor_registrasi'))
            ->with('dokumen')
            ->firstOrFail();

        // Check registration notification logged without leaking NIK
        $notifReg = NotifikasiLog::where('permohonan_id', $permohonan->id)->where('jenis', 'registrasi')->first();
        $this->assertNotNull($notifReg);
        $this->assertStringNotContainsString('3502017788990011', $notifReg->isi);

        // Direct tracking via 12-char kode_lacak (without phone digits) works & hides NIK
        $trackByToken = $this->postJson('/layanan/simpel/lacak', [
            'kode_lacak' => $permohonan->kode_lacak,
        ]);
        $trackByToken->assertStatus(200)
            ->assertJsonPath('data.nomor_registrasi', $permohonan->nomor_registrasi);
        $this->assertStringNotContainsString('3502017788990011', $trackByToken->getContent());

        // 2. Pengelola Sistem (admin_simpel) CANNOT view or process citizen applications (Segregation of Duties)
        $this->actingAs($adminSimpel)->get('/simpel-admin')->assertStatus(403);
        $this->actingAs($adminSimpel)->get("/simpel-admin/permohonan/{$permohonan->id}")->assertStatus(403);
        $this->actingAs($adminSimpel)->get('/simpel-admin/loket/buat')->assertStatus(403);

        // Pengelola Sistem CAN access System Admin & update parameters
        $this->actingAs($adminSimpel)->get('/simpel-admin/sistem')->assertStatus(200)
            ->assertSee('Matriks 6 Peran Pengguna Internal');
        $this->actingAs($adminSimpel)->post(route('simpel.admin.sistem.parameter.update'), [
            'kunci' => 'batas_usia_bayi_bulan',
            'nilai' => '12',
            'keterangan' => 'Batas usia bayi reguler',
        ])->assertRedirect();
        $this->actingAs($adminSimpel)->get('/simpel-admin/notifikasi-log')->assertStatus(200);

        // 3. Pengelola Pengaduan CANNOT access citizen permohonan or System Admin, CAN record multi-channel complaint
        $this->actingAs($pengelolaPengaduan)->get('/simpel-admin')->assertStatus(403);
        $this->actingAs($pengelolaPengaduan)->get('/simpel-admin/sistem')->assertStatus(403);
        $this->actingAs($pengelolaPengaduan)->post(route('simpel.admin.pengaduan.store'), [
            'kanal' => 'kotak_saran',
            'kategori' => 'sarana_prasarana',
            'anonim' => '1',
            'isi' => 'Mohon penambahan kipas angin pada sudut ruang tunggu loket PATEN.',
        ])->assertRedirect();
        $this->assertDatabaseHas('pengaduan', [
            'kanal' => 'kotak_saran',
            'kategori' => 'sarana_prasarana',
            'anonim' => 1,
        ]);

        // 4. Camat CANNOT verify initial loket checklist documents or access System Admin
        $firstDoc = $permohonan->dokumen->first();
        $this->actingAs($camat)->postJson("/simpel-admin/dokumen/{$firstDoc->id}/verifikasi", [
            'status_verifikasi' => 'sesuai',
        ])->assertStatus(403);
        $this->actingAs($camat)->get('/simpel-admin/sistem')->assertStatus(403);

        // 5. Petugas Loket views verifier dashboard & detail without TTE Dukcapil flags/buttons, verifies all documents & marks 'lengkap', but CANNOT mark 'diparaf' (403)
        $this->actingAs($petugasLoket)->get('/simpel-admin')
            ->assertStatus(200)
            ->assertDontSee('Menunggu TTE Dukcapil')
            ->assertDontSee('Proses TTE Dukcapil');

        $this->actingAs($petugasLoket)->get("/simpel-admin/permohonan/{$permohonan->id}")
            ->assertStatus(200)
            ->assertDontSee('Proses TTE Dukcapil');

        foreach ($permohonan->dokumen as $doc) {
            $this->actingAs($petugasLoket)->postJson("/simpel-admin/dokumen/{$doc->id}/verifikasi", [
                'status_verifikasi' => 'sesuai',
            ])->assertStatus(200);
        }
        $this->actingAs($petugasLoket)->postJson("/simpel-admin/permohonan/{$permohonan->id}/status", [
            'status' => 'lengkap',
        ])->assertStatus(200);

        $this->actingAs($petugasLoket)->postJson("/simpel-admin/permohonan/{$permohonan->id}/status", [
            'status' => 'diparaf',
        ])->assertStatus(403);

        // 6. Kasi Pelayanan marks 'diparaf' (200)
        $this->actingAs($kasi)->postJson("/simpel-admin/permohonan/{$permohonan->id}/status", [
            'status' => 'diparaf',
        ])->assertStatus(200)->assertJsonPath('status', 'diparaf');

        // 7. Camat & Sekcam view Executive Dashboard (Modul F) & Sekcam signs document ('selesai')
        $this->actingAs($camat)->get(route('simpel.admin.eksekutif'))
            ->assertStatus(200)
            ->assertSee('Monitoring Kinerja Pelayanan &amp; Akuntabilitas', false)
            ->assertSee($permohonan->nomor_registrasi);

        $this->actingAs($sekcam)->postJson("/simpel-admin/permohonan/{$permohonan->id}/status", [
            'status' => 'selesai',
            'nomor_dokumen_hasil' => '470/88/405.29.08/2026',
        ])->assertStatus(200)->assertJsonPath('status', 'selesai');

        $this->assertDatabaseHas('notifikasi_log', [
            'permohonan_id' => $permohonan->id,
            'jenis' => 'selesai',
        ]);
    }
}
