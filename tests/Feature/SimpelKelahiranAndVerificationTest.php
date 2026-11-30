<?php

namespace Tests\Feature;

use App\Models\DetailKelahiran;
use App\Models\DokumenPermohonan;
use App\Models\Permohonan;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SimpelKelahiranAndVerificationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_citizen_can_submit_kelahiran_application_and_print_f201(): void
    {
        Storage::fake('local');

        $formPage = $this->get('/layanan/simpel/kelahiran');
        $formPage->assertStatus(200);
        $formPage->assertSee('x-data="kelahiranForm"', false);
        $formPage->assertSee('x-ref="step1"', false);
        $formPage->assertSee('x-ref="step5"', false);
        $formPage->assertDontSee('class=\"text-sm', false);

        $village = Village::first();
        $this->assertNotNull($village);

        $response = $this->postJson('/layanan/simpel/kelahiran', [
            'nik' => '3502011234567890',
            'nama' => 'Siti Aminah',
            'no_hp' => '081234567890',
            'email' => 'siti@example.com',
            'desa_pilihan' => (string) $village->id,
            'alamat' => 'Jl. Raya Mlarak No. 10',
            'rt' => '001',
            'rw' => '002',
            'hubungan_pemohon' => 'keluarga',
            'setuju_data_pribadi' => '1',
            'nama_bayi' => 'Ahmad Pratama',
            'jenis_kelamin' => 'L',
            'tempat_lahir' => 'Ponorogo',
            'tanggal_lahir' => now()->subMonths(2)->format('Y-m-d'),
            'jam_lahir' => '08:30',
            'anak_ke' => 1,
            'berat_gram' => 3200,
            'panjang_cm' => 50,
            'tempat_dilahirkan' => 'rumah_sakit',
            'penolong_kelahiran' => 'dokter',
            'no_kk' => '3502019988776655',
            'nama_ibu' => 'Siti Aminah',
            'nik_ibu' => '3502011234567890',
            'status_perkawinan_ortu' => 'tercatat',
            'no_akta_perkawinan' => '123/KUA/2023',
            'nama_ayah' => 'Budi Santoso',
            'nik_ayah' => '3502011122334455',
            'saksi1_nama' => 'Slamet Riyadi',
            'saksi1_nik' => '3502010000000001',
            'saksi2_nama' => 'Ahmad Fauzi',
            'saksi2_nik' => '3502010000000002',
            'dokumen' => [
                'KLH-01' => UploadedFile::fake()->create('kk.pdf', 150, 'application/pdf'),
                'KLH-03' => UploadedFile::fake()->image('surat_desa.jpg'),
                'KLH-04' => UploadedFile::fake()->image('surat_bidan.png'),
                'KLH-05' => UploadedFile::fake()->create('surat_nikah.pdf', 120, 'application/pdf'),
                'KLH-06' => UploadedFile::fake()->image('ktp_ortu.jpg'),
                'KLH-07' => UploadedFile::fake()->image('ktp_saksi.jpg'),
            ],
        ]);

        $response->assertStatus(201)->assertJsonPath('success', true);
        $noReg = $response->json('data.nomor_registrasi');
        $kodeLacak = $response->json('data.kode_lacak');

        $this->assertStringStartsWith('SLY-KLH-', $noReg);
        $this->assertEquals(12, strlen($kodeLacak));

        $permohonan = Permohonan::where('nomor_registrasi', $noReg)->with(['pemohon', 'detailKelahiran', 'dokumen'])->firstOrFail();
        $this->assertEquals('diajukan', $permohonan->status);
        $this->assertCount(6, $permohonan->dokumen);

        // Verify NIK is encrypted in raw DB row
        $rawPemohon = DB::table('pemohon')->where('id', $permohonan->pemohon_id)->first();
        $this->assertNotEquals('3502011234567890', $rawPemohon->nik);
        $this->assertEquals('3502011234567890', $permohonan->pemohon->nik);

        // Verify files are stored on local (private) disk
        foreach ($permohonan->dokumen as $doc) {
            Storage::disk('local')->assertExists($doc->path_file);
        }

        // Verify F2-01 printable view works
        $printResponse = $this->get("/layanan/simpel/kelahiran/{$kodeLacak}/f201");
        $printResponse->assertStatus(200);
        $printResponse->assertSee('Ahmad Pratama');
        $printResponse->assertSee($noReg);
    }

    public function test_role_isolation_between_website_admin_and_simpel_verifier(): void
    {
        $websiteAdmin = User::factory()->create(['role' => 'admin']);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $simpelVerifier = User::factory()->create(['role' => 'petugas_loket']);

        // Website admins cannot access Simpel admin dashboard or log into Simpel admin login
        $this->actingAs($websiteAdmin)->get('/simpel-admin')->assertStatus(403);
        $this->actingAs($superAdmin)->get('/simpel-admin')->assertStatus(403);

        $this->post('/simpel-admin/login', [
            'email' => $websiteAdmin->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Simpel verifier cannot access website CMS admin
        $this->actingAs($simpelVerifier)->get('/admin')->assertStatus(403);

        // Simpel verifier CAN log in on Simpel admin login and view dashboard
        $this->post('/simpel-admin/login', [
            'email' => $simpelVerifier->email,
            'password' => 'password',
        ])->assertRedirect(route('simpel.admin.dashboard'));
        $this->assertAuthenticatedAs($simpelVerifier);
    }

    public function test_simpel_verifier_workflow_tracking_and_resubmission(): void
    {
        Storage::fake('local');

        $village = Village::first();
        $simpelVerifier = User::factory()->create(['role' => 'petugas_loket']);

        $submit = $this->postJson('/layanan/simpel/kelahiran', [
            'nik' => '3502019876543210',
            'nama' => 'Bapak Andi',
            'no_hp' => '085611223344',
            'desa_pilihan' => (string) $village->id,
            'alamat' => 'Dusun Krajan',
            'hubungan_pemohon' => 'keluarga',
            'setuju_data_pribadi' => '1',
            'nama_bayi' => 'Bayi Andi',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Ponorogo',
            'tanggal_lahir' => now()->subMonths(15)->format('Y-m-d'), // > 12 bulan
            'anak_ke' => 2,
            'tempat_dilahirkan' => 'puskesmas',
            'penolong_kelahiran' => 'bidan',
            'no_kk' => '3502015544332211',
            'nama_ibu' => 'Ibu Ani',
            'nik_ibu' => '3502014433221100',
            'status_perkawinan_ortu' => 'belum_tercatat',
            'saksi1_nama' => 'Saksi Satu',
            'saksi1_nik' => '3502010000000011',
            'saksi2_nama' => 'Saksi Dua',
            'saksi2_nik' => '3502010000000012',
            'dokumen' => [
                'KLH-01' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
                'KLH-03' => UploadedFile::fake()->image('desa.jpg'),
                'KLH-04' => UploadedFile::fake()->image('bidan.jpg'),
                'KLH-06' => UploadedFile::fake()->image('ktp_ortu.jpg'),
                'KLH-07' => UploadedFile::fake()->image('ktp_saksi.jpg'),
            ],
        ]);

        $submit->assertStatus(201)->assertJsonPath('data.melewati_batas_usia', true);
        $noReg = $submit->json('data.nomor_registrasi');
        $kodeLacak = $submit->json('data.kode_lacak');

        // Public tracking rejects wrong last 4 digits of phone
        $this->postJson('/layanan/simpel/lacak', [
            'nomor_registrasi' => $noReg,
            'last4_hp' => '9999',
        ])->assertStatus(404);

        // Public tracking succeeds with valid phone without exposing NIK
        $trackOk = $this->postJson('/layanan/simpel/lacak', [
            'nomor_registrasi' => $noReg,
            'last4_hp' => '3344',
        ]);
        $trackOk->assertStatus(200)->assertJsonPath('data.status', 'diajukan');
        $this->assertStringNotContainsString('3502019876543210', $trackOk->getContent());

        $permohonan = Permohonan::where('nomor_registrasi', $noReg)->with('dokumen.persyaratan')->firstOrFail();

        // Verifier views detail page & previews a document
        $this->actingAs($simpelVerifier)->get("/simpel-admin/permohonan/{$permohonan->id}")->assertStatus(200);
        $firstDoc = $permohonan->dokumen->first();
        $this->actingAs($simpelVerifier)->get("/simpel-admin/dokumen/{$firstDoc->id}/preview")->assertStatus(200);

        // Cannot mark 'lengkap' before verifying documents
        $this->actingAs($simpelVerifier)->postJson("/simpel-admin/permohonan/{$permohonan->id}/status", [
            'status' => 'lengkap',
        ])->assertStatus(422);

        // Reject KLH-01 and verify others 'sesuai'
        $klh01 = $permohonan->dokumen->firstWhere('persyaratan.kode', 'KLH-01');
        foreach ($permohonan->dokumen as $doc) {
            if ($doc->id === $klh01->id) {
                $this->actingAs($simpelVerifier)->postJson("/simpel-admin/dokumen/{$doc->id}/verifikasi", [
                    'status_verifikasi' => 'tidak_sesuai',
                    'catatan_verifikasi' => 'Foto KK buram, harap unggah ulang.',
                ])->assertStatus(200);
            } else {
                $this->actingAs($simpelVerifier)->postJson("/simpel-admin/dokumen/{$doc->id}/verifikasi", [
                    'status_verifikasi' => 'sesuai',
                ])->assertStatus(200);
            }
        }

        // Return to citizen for correction
        $this->actingAs($simpelVerifier)->postJson("/simpel-admin/permohonan/{$permohonan->id}/status", [
            'status' => 'perlu_perbaikan',
            'catatan' => 'Silakan unggah ulang KK asli dengan jelas.',
        ])->assertStatus(200);

        // Citizen resubmits KLH-01 (version 2)
        $this->postJson("/layanan/simpel/lacak/{$kodeLacak}/perbaiki", [
            'dokumen' => [
                'KLH-01' => UploadedFile::fake()->create('kk_jelas.pdf', 120, 'application/pdf'),
            ],
        ])->assertStatus(200);

        $klh01v2 = DokumenPermohonan::where('permohonan_id', $permohonan->id)
            ->where('persyaratan_id', $klh01->persyaratan_id)
            ->where('versi', 2)
            ->firstOrFail();

        $this->actingAs($simpelVerifier)->postJson("/simpel-admin/dokumen/{$klh01v2->id}/verifikasi", [
            'status_verifikasi' => 'sesuai',
        ])->assertStatus(200);

        // Now mark 'lengkap' -> sets lengkap_at and target_selesai_at
        $this->actingAs($simpelVerifier)->postJson("/simpel-admin/permohonan/{$permohonan->id}/status", [
            'status' => 'lengkap',
        ])->assertStatus(200);

        $permohonan->refresh();
        $this->assertNotNull($permohonan->lengkap_at);
        $this->assertNotNull($permohonan->target_selesai_at);

        // Complete lifecycle to 'selesai'
        $this->actingAs($simpelVerifier)->postJson("/simpel-admin/permohonan/{$permohonan->id}/status", [
            'status' => 'selesai',
            'nomor_dokumen_hasil' => '3502-LU-11112026-0001',
        ])->assertStatus(200);

        $permohonan->refresh();
        $this->assertEquals('selesai', $permohonan->status);
        $this->assertEquals('3502-LU-11112026-0001', $permohonan->nomor_dokumen_hasil);
    }
}

