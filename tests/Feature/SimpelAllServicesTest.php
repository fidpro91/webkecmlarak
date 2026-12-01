<?php

namespace Tests\Feature;

use App\Models\DokumenPermohonan;
use App\Models\Permohonan;
use App\Models\User;
use App\Models\Village;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SimpelAllServicesTest extends TestCase
{
    use DatabaseTransactions;

    private function baseApplicantPayload(Village $village, bool $withPengantar = false): array
    {
        $data = [
            'nik' => '3502011234567890',
            'nama' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'email' => 'budi@example.com',
            'desa_pilihan' => (string) $village->id,
            'alamat' => 'Jl. Raya Mlarak No. 15',
            'rt' => '001',
            'rw' => '002',
            'hubungan_pemohon' => 'diri_sendiri',
            'setuju_data_pribadi' => '1',
        ];

        if ($withPengantar) {
            $data['desa_pengantar_id'] = (string) $village->id;
            $data['no_surat_pengantar_desa'] = '470/010/405.10/2026';
            $data['tanggal_surat_pengantar'] = now()->format('Y-m-d');
        }

        return $data;
    }

    public function test_wizard_and_standard_form_pages_render_according_to_layout_rules(): void
    {
        // 4 Form Wizards
        $kk = $this->get('/layanan/simpel/kartu-keluarga');
        $kk->assertStatus(200)->assertSee('x-data="kkForm"', false)->assertSee('x-ref="step4"', false);

        $pnd = $this->get('/layanan/simpel/pindah');
        $pnd->assertStatus(200)->assertSee('x-data="pindahForm"', false)->assertSee('x-ref="step5"', false);

        $kmt = $this->get('/layanan/simpel/kematian');
        $kmt->assertStatus(200)->assertSee('x-data="kematianForm"', false)->assertSee('x-ref="step5"', false);

        $dsn = $this->get('/layanan/simpel/dispensasi-nikah');
        $dsn->assertStatus(200)
            ->assertSee('x-data="dispensasiForm"', false)
            ->assertSee('x-ref="step5"', false)
            ->assertSee('[x-cloak] { display: none !important; }', false)
            ->assertSee('Object.getOwnPropertyDescriptors', false)
            ->assertSee('Calon Mempelai Perempuan')
            ->assertSee('Calon Mempelai Laki-laki')
            ->assertSee('Dokumen Umum (KUA)')
            ->assertSee('Untuk Calon Perempuan.');

        // SKTM & Legalisasi also use 4-step Form Wizard
        $sktm = $this->get('/layanan/simpel/sktm');
        $sktm->assertStatus(200)
            ->assertSee('x-data="sktmForm"', false)
            ->assertSee('x-ref="step1"', false)
            ->assertSee('x-ref="step4"', false);

        $lgs = $this->get('/layanan/simpel/legalisasi');
        $lgs->assertStatus(200)
            ->assertSee('x-data="legalisasiForm"', false)
            ->assertSee('x-ref="step1"', false)
            ->assertSee('x-ref="step4"', false);

        // Verify all 7 service form pages exclude Gratis & Enkripsi NIK labels and use uniform wizard footer
        $klh = $this->get('/layanan/simpel/kelahiran');
        $klh->assertStatus(200)
            ->assertDontSee('Enkripsi NIK')
            ->assertDontSee('Gratis')
            ->assertDontSee('sm:rounded-full', false)
            ->assertSee('Langkah <span x-text="step"></span> / <span x-text="totalSteps"></span>', false);

        foreach ([$klh, $kk, $pnd, $kmt, $dsn, $sktm, $lgs] as $pageResponse) {
            $pageResponse->assertDontSee('Gratis')
                ->assertDontSee('Enkripsi NIK')
                ->assertDontSee('name="email"', false)
                ->assertSee('accept="image/*,application/pdf"', false)
                ->assertSee('Ambil dari Kamera')
                ->assertSee('Buka Galeri Ponsel')
                ->assertSee('capture="environment"', false);
        }

        // Landing portal exposes form_url for all 7 services without Gratis label
        $index = $this->get('/layanan/simpel');
        $index->assertStatus(200)
            ->assertSee(json_encode(route('simpel.kk.create')), false)
            ->assertSee(json_encode(route('simpel.pindah.create')), false)
            ->assertSee(json_encode(route('simpel.kematian.create')), false)
            ->assertSee(json_encode(route('simpel.dispensasi.create')), false)
            ->assertSee(json_encode(route('simpel.sktm.create')), false)
            ->assertSee(json_encode(route('simpel.legalisasi.create')), false);
    }

    public function test_kk_conditional_requirements_and_encrypted_submission(): void
    {
        Storage::fake('local');
        $village = Village::firstOrFail();

        // Missing KK-02 & KK-03 when ada_perubahan_perkawinan=1 must fail 422
        $failResp = $this->postJson('/layanan/simpel/kartu-keluarga', array_merge(
            $this->baseApplicantPayload($village),
            [
                'no_kk' => '3502019988776655',
                'nama_kepala_keluarga' => 'Budi Santoso',
                'jenis_perubahan' => 'perubahan_data',
                'ada_perubahan_perkawinan' => '1',
                'anggota' => [
                    [
                        'nik' => '3502011234567891',
                        'nama' => 'Ani Wijaya',
                        'hubungan_keluarga' => 'istri',
                        'elemen_berubah' => 'status_perkawinan',
                        'nilai_lama' => 'Belum Kawin',
                        'nilai_baru' => 'Kawin Tercatat',
                    ],
                ],
                'dokumen' => [
                    'KK-01' => UploadedFile::fake()->create('kk.pdf', 120, 'application/pdf'),
                ],
            ]
        ));
        $failResp->assertStatus(422)->assertJsonValidationErrors(['dokumen.KK-02', 'dokumen.KK-03']);

        // Complete conditional submission passes
        $okResp = $this->postJson('/layanan/simpel/kartu-keluarga', array_merge(
            $this->baseApplicantPayload($village),
            [
                'no_kk' => '3502019988776655',
                'nama_kepala_keluarga' => 'Budi Santoso',
                'jenis_perubahan' => 'perubahan_data',
                'ada_perubahan_perkawinan' => '1',
                'anggota' => [
                    [
                        'nik' => '3502011234567891',
                        'nama' => 'Ani Wijaya',
                        'hubungan_keluarga' => 'istri',
                        'elemen_berubah' => 'status_perkawinan',
                        'nilai_lama' => 'Belum Kawin',
                        'nilai_baru' => 'Kawin Tercatat',
                    ],
                ],
                'dokumen' => [
                    'KK-01' => UploadedFile::fake()->create('kk.pdf', 120, 'application/pdf'),
                    'KK-02' => UploadedFile::fake()->image('buku_nikah.jpg'),
                    'KK-03' => UploadedFile::fake()->create('sptjm.pdf', 100, 'application/pdf'),
                ],
            ]
        ));

        $okResp->assertStatus(201)->assertJsonPath('success', true);
        $permohonan = Permohonan::where('nomor_registrasi', $okResp->json('data.nomor_registrasi'))
            ->with(['detailKk', 'anggotaKkPerubahan'])
            ->firstOrFail();

        $this->assertStringStartsWith('SLY-KK-', $permohonan->nomor_registrasi);
        $this->assertCount(1, $permohonan->anggotaKkPerubahan);

        $rawDetail = DB::table('detail_kk')->where('permohonan_id', $permohonan->id)->first();
        $this->assertNotEquals('3502019988776655', $rawDetail->no_kk);
        $this->assertEquals('3502019988776655', $permohonan->detailKk->no_kk);
    }

    public function test_pindah_enforces_ponorogo_non_mlarak_and_prints_f103(): void
    {
        Storage::fake('local');
        $village = Village::firstOrFail();

        // Rejects non-Ponorogo and Mlarak as destination
        $badResp = $this->postJson('/layanan/simpel/pindah', array_merge(
            $this->baseApplicantPayload($village),
            [
                'no_kk' => '3502019988776655',
                'nama_kepala_keluarga' => 'Budi Santoso',
                'desa_asal_id' => (string) $village->id,
                'alamat_asal' => 'Dukuh Tengah',
                'kabupaten_tujuan' => 'Kabupaten Madiun',
                'kecamatan_tujuan' => 'Mlarak',
                'desa_tujuan' => 'Gontor',
                'alamat_tujuan' => 'Jl. Baru No. 2',
                'alasan_pindah' => 'pekerjaan',
                'jenis_kepindahan' => 'kepala_keluarga_dan_seluruh_anggota',
                'rencana_tanggal_pindah' => now()->addDays(3)->format('Y-m-d'),
                'anggota' => [
                    ['nik' => '3502011234567890', 'nama' => 'Budi Santoso', 'hubungan_keluarga' => 'kepala_keluarga'],
                ],
                'dokumen' => [
                    'PND-01' => UploadedFile::fake()->create('kk.pdf', 120, 'application/pdf'),
                    'PND-02' => UploadedFile::fake()->image('ktp.jpg'),
                ],
            ]
        ));
        $badResp->assertStatus(422)->assertJsonValidationErrors(['kabupaten_tujuan', 'kecamatan_tujuan']);

        // Valid Ponorogo non-Mlarak move succeeds
        $okResp = $this->postJson('/layanan/simpel/pindah', array_merge(
            $this->baseApplicantPayload($village),
            [
                'no_kk' => '3502019988776655',
                'nama_kepala_keluarga' => 'Budi Santoso',
                'desa_asal_id' => (string) $village->id,
                'alamat_asal' => 'Dukuh Tengah',
                'kabupaten_tujuan' => 'Kabupaten Ponorogo',
                'kecamatan_tujuan' => 'Siman',
                'desa_tujuan' => 'Demangan',
                'alamat_tujuan' => 'Jl. Baru No. 2',
                'alasan_pindah' => 'pekerjaan',
                'jenis_kepindahan' => 'kepala_keluarga_dan_seluruh_anggota',
                'rencana_tanggal_pindah' => now()->addDays(3)->format('Y-m-d'),
                'anggota' => [
                    ['nik' => '3502011234567890', 'nama' => 'Budi Santoso', 'hubungan_keluarga' => 'kepala_keluarga'],
                ],
                'dokumen' => [
                    'PND-01' => UploadedFile::fake()->create('kk.pdf', 120, 'application/pdf'),
                    'PND-02' => UploadedFile::fake()->image('ktp.jpg'),
                ],
            ]
        ));

        $okResp->assertStatus(201)->assertJsonPath('success', true);
        $kodeLacak = $okResp->json('data.kode_lacak');
        $noReg = $okResp->json('data.nomor_registrasi');

        $f103 = $this->get("/layanan/simpel/pindah/{$kodeLacak}/f103");
        $f103->assertStatus(200)->assertSee('F-1.03')->assertSee('Siman')->assertSee($noReg);
    }

    public function test_kematian_validates_distinct_witnesses_and_submits(): void
    {
        Storage::fake('local');
        $village = Village::firstOrFail();

        $failResp = $this->postJson('/layanan/simpel/kematian', array_merge(
            $this->baseApplicantPayload($village),
            [
                'nama_almarhum' => 'Karman',
                'nik_almarhum' => '3502015544332211',
                'no_kk' => '3502019988776655',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1950-05-01',
                'tanggal_meninggal' => '1949-01-01', // Before birth date
                'tempat_meninggal' => 'rumah',
                'penerbit_surat_kematian' => 'kepala_desa',
                'nama_pelapor' => 'Budi Santoso',
                'nik_pelapor' => '3502011234567890',
                'hubungan_pelapor' => 'Anak',
                'saksi1_nama' => 'Saksi Satu',
                'saksi1_nik' => '3502010000000001',
                'saksi2_nama' => 'Saksi Dua',
                'saksi2_nik' => '3502010000000001', // Same NIK
                'dokumen' => [
                    'KMT-01' => UploadedFile::fake()->create('suket.pdf', 100, 'application/pdf'),
                    'KMT-02' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
                    'KMT-04' => UploadedFile::fake()->image('ktp_pelapor.jpg'),
                    'KMT-05' => UploadedFile::fake()->image('ktp_saksi.jpg'),
                ],
            ]
        ));
        $failResp->assertStatus(422)->assertJsonValidationErrors(['tanggal_meninggal', 'saksi2_nik']);

        $okResp = $this->postJson('/layanan/simpel/kematian', array_merge(
            $this->baseApplicantPayload($village),
            [
                'nama_almarhum' => 'Karman',
                'nik_almarhum' => '3502015544332211',
                'no_kk' => '3502019988776655',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1950-05-01',
                'tanggal_meninggal' => now()->subDays(2)->format('Y-m-d'),
                'tempat_meninggal' => 'rumah',
                'penerbit_surat_kematian' => 'kepala_desa',
                'nama_pelapor' => 'Budi Santoso',
                'nik_pelapor' => '3502011234567890',
                'hubungan_pelapor' => 'Anak',
                'saksi1_nama' => 'Saksi Satu',
                'saksi1_nik' => '3502010000000001',
                'saksi2_nama' => 'Saksi Dua',
                'saksi2_nik' => '3502010000000002',
                'dokumen' => [
                    'KMT-01' => UploadedFile::fake()->create('suket.pdf', 100, 'application/pdf'),
                    'KMT-02' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
                    'KMT-04' => UploadedFile::fake()->image('ktp_pelapor.jpg'),
                    'KMT-05' => UploadedFile::fake()->image('ktp_saksi.jpg'),
                ],
            ]
        ));
        $okResp->assertStatus(201)->assertJsonPath('success', true);
        $this->assertStringStartsWith('SLY-KMT-', $okResp->json('data.nomor_registrasi'));
    }

    public function test_dispensasi_nikah_saves_both_calon_and_flags_adult_age(): void
    {
        Storage::fake('local');
        $village = Village::firstOrFail();

        $docs = [];
        for ($i = 1; $i <= 12; $i++) {
            $kode = sprintf('DSN-%02d', $i);
            $docs[$kode] = UploadedFile::fake()->create("{$kode}.pdf", 100, 'application/pdf');
        }

        $resp = $this->postJson('/layanan/simpel/dispensasi-nikah', array_merge(
            $this->baseApplicantPayload($village),
            [
                'alasan_permohonan' => 'Kurang 10 hari kerja di KUA',
                'kua_tujuan' => 'KUA Kecamatan Mlarak',
                'rencana_tanggal_nikah' => now()->addDays(5)->format('Y-m-d'),
                'perempuan' => [
                    'nama' => 'Dewi Lestari',
                    'nik' => '3502012222222221',
                    'tempat_lahir' => 'Ponorogo',
                    'tanggal_lahir' => now()->subYears(22)->format('Y-m-d'),
                    'alamat' => 'Desa Mlarak',
                    'nama_ayah' => 'Slamet',
                    'nama_ibu' => 'Siti',
                    'no_kk' => '3502019988776601',
                    'status_perkawinan' => 'belum_kawin',
                ],
                'laki_laki' => [
                    'nama' => 'Rizki Pratama',
                    'nik' => '3502012222222222',
                    'tempat_lahir' => 'Ponorogo',
                    'tanggal_lahir' => now()->subYears(24)->format('Y-m-d'),
                    'alamat' => 'Desa Siwalan',
                    'nama_ayah' => 'Ahmad',
                    'nama_ibu' => 'Aminah',
                    'no_kk' => '3502019988776602',
                    'status_perkawinan' => 'belum_kawin',
                ],
                'dokumen' => $docs,
            ]
        ));

        $resp->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.peringatan_usia_cukup', true);

        $permohonan = Permohonan::where('nomor_registrasi', $resp->json('data.nomor_registrasi'))
            ->with(['calonPengantin', 'dokumen'])
            ->firstOrFail();
        $this->assertCount(2, $permohonan->calonPengantin);
        $this->assertCount(12, $permohonan->dokumen);
    }

    public function test_sktm_and_legalisasi_require_village_cover_letter_and_support_admin_verification(): void
    {
        Storage::fake('local');
        $village = Village::firstOrFail();

        // SKTM without pengantar must return 422
        $failSktm = $this->postJson('/layanan/simpel/sktm', array_merge(
            $this->baseApplicantPayload($village, false),
            [
                'nama_subjek' => 'Budi Santoso',
                'nik_subjek' => '3502011234567890',
                'hubungan_dengan_pemohon' => 'diri_sendiri',
                'alamat_subjek' => 'Jl. Raya Mlarak No. 15',
                'tujuan_penggunaan' => 'pendidikan',
                'dokumen' => [
                    'SKTM-01' => UploadedFile::fake()->create('pengantar.pdf', 100, 'application/pdf'),
                    'SKTM-02' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
                    'SKTM-03' => UploadedFile::fake()->image('ktp.jpg'),
                ],
            ]
        ));
        $failSktm->assertStatus(422)->assertJsonValidationErrors([
            'desa_pengantar_id',
            'no_surat_pengantar_desa',
            'tanggal_surat_pengantar',
        ]);

        // Valid SKTM submission
        $okSktm = $this->postJson('/layanan/simpel/sktm', array_merge(
            $this->baseApplicantPayload($village, true),
            [
                'nama_subjek' => 'Budi Santoso',
                'nik_subjek' => '3502011234567890',
                'hubungan_dengan_pemohon' => 'diri_sendiri',
                'alamat_subjek' => 'Jl. Raya Mlarak No. 15',
                'tujuan_penggunaan' => 'pendidikan',
                'instansi_tujuan' => 'SMAN 1 Mlarak',
                'dokumen' => [
                    'SKTM-01' => UploadedFile::fake()->create('pengantar.pdf', 100, 'application/pdf'),
                    'SKTM-02' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
                    'SKTM-03' => UploadedFile::fake()->image('ktp.jpg'),
                ],
            ]
        ));
        $okSktm->assertStatus(201)->assertJsonPath('success', true);
        $sktmReg = $okSktm->json('data.nomor_registrasi');

        // Valid Legalisasi submission & NIP encryption check
        $okLgs = $this->postJson('/layanan/simpel/legalisasi', array_merge(
            $this->baseApplicantPayload($village, true),
            [
                'jenis_dokumen' => 'daftar_susunan_keluarga_model_c',
                'nama_pns' => 'Drs. Haryono',
                'nip' => '197001011995031001',
                'instansi_pns' => 'SDN 1 Mlarak',
                'no_kk' => '3502019988776655',
                'tujuan_legalisasi' => 'pengajuan_pensiun',
                'jumlah_lembar' => 3,
                'dokumen' => [
                    'LGS-01' => UploadedFile::fake()->create('pengantar.pdf', 100, 'application/pdf'),
                    'LGS-02' => UploadedFile::fake()->image('ktp.jpg'),
                    'LGS-03' => UploadedFile::fake()->create('kk.pdf', 100, 'application/pdf'),
                ],
            ]
        ));
        $okLgs->assertStatus(201)->assertJsonPath('success', true);
        $lgsPermohonan = Permohonan::where('nomor_registrasi', $okLgs->json('data.nomor_registrasi'))->with('detailLegalisasi')->firstOrFail();
        $rawLgs = DB::table('detail_legalisasi')->where('permohonan_id', $lgsPermohonan->id)->first();
        $this->assertNotEquals('197001011995031001', $rawLgs->nip);
        $this->assertEquals('197001011995031001', $lgsPermohonan->detailLegalisasi->nip);

        // Generic track & Simpel Admin verification for SKTM
        $sktmPermohonan = Permohonan::where('nomor_registrasi', $sktmReg)->with('dokumen')->firstOrFail();
        $verifier = User::factory()->create(['role' => 'petugas_loket']);

        $this->actingAs($verifier)->get('/simpel-admin?layanan=SKTM')
            ->assertStatus(200)
            ->assertSee($sktmReg);

        $this->actingAs($verifier)->get("/simpel-admin/permohonan/{$sktmPermohonan->id}")
            ->assertStatus(200)
            ->assertSee('Data Rekomendasi SKTM')
            ->assertSee('SMAN 1 Mlarak');

        // Reject first document, return perlu_perbaikan, then citizen resubmits via generic track URL
        $firstDoc = $sktmPermohonan->dokumen->first();
        $this->actingAs($verifier)->postJson("/simpel-admin/dokumen/{$firstDoc->id}/verifikasi", [
            'status_verifikasi' => 'tidak_sesuai',
            'catatan_verifikasi' => 'Foto kurang jelas',
        ])->assertStatus(200);

        $this->actingAs($verifier)->postJson("/simpel-admin/permohonan/{$sktmPermohonan->id}/status", [
            'status' => 'perlu_perbaikan',
            'catatan' => 'Unggah ulang pengantar desa.',
        ])->assertStatus(200);

        $trackResp = $this->postJson('/layanan/simpel/lacak', [
            'nomor_registrasi' => $sktmReg,
            'last4_hp' => '7890',
        ]);
        $trackResp->assertStatus(200)
            ->assertJsonPath('data.status', 'perlu_perbaikan');

        $resubmitUrl = $trackResp->json('data.resubmit_url');
        $docKode = $firstDoc->persyaratan->kode;

        $this->postJson($resubmitUrl, [
            'dokumen' => [
                $docKode => UploadedFile::fake()->create('revisi.pdf', 120, 'application/pdf'),
            ],
        ])->assertStatus(200)->assertJsonPath('success', true);

        $sktmPermohonan->refresh();
        $this->assertEquals('diajukan', $sktmPermohonan->status);

        // Verify all latest docs sesuai then mark lengkap -> target_selesai_at uses 10 minutes SLA!
        $latestDocs = DokumenPermohonan::where('permohonan_id', $sktmPermohonan->id)
            ->get()
            ->groupBy('persyaratan_id')
            ->map(fn ($g) => $g->sortByDesc('versi')->first());

        foreach ($latestDocs as $doc) {
            $this->actingAs($verifier)->postJson("/simpel-admin/dokumen/{$doc->id}/verifikasi", [
                'status_verifikasi' => 'sesuai',
            ])->assertStatus(200);
        }

        $this->actingAs($verifier)->postJson("/simpel-admin/permohonan/{$sktmPermohonan->id}/status", [
            'status' => 'lengkap',
        ])->assertStatus(200)->assertJsonPath('status', 'lengkap');

        $sktmPermohonan->refresh();
        $this->assertNotNull($sktmPermohonan->target_selesai_at);
    }
}

