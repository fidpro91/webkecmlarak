<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\HariLibur;
use App\Models\HasilSkm;
use App\Models\JadwalPetugas;
use App\Models\JenisLayanan;
use App\Models\Pengaduan;
use App\Models\Permohonan;
use App\Models\TindakLanjut;
use App\Models\User;
use App\Models\Village;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SimpelOperationalAndAccountabilityTest extends TestCase
{
    use DatabaseTransactions;
    protected function setUp(): void
    {
        parent::setUp();

        if (Village::count() === 0) {
            Village::create(['nama' => 'Mlarak', 'slug' => 'mlarak']);
        }
    }

    public function test_citizen_can_submit_complaint_and_track_ticket(): void
    {
        $payload = [
            'anonim' => false,
            'nama_pengadu' => 'Budi Santoso',
            'no_hp' => '081234567890',
            'email' => 'budi@example.com',
            'kategori' => 'persyaratan',
            'isi' => 'Mohon kejelasan berkas fisik asli yang wajib dibawa ke loket PATEN.',
        ];

        $response = $this->postJson(route('simpel.pengaduan.store'), $payload);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['nomor_pengaduan', 'data' => ['target_tanggapan_at']]);

        $ticketNo = $response->json('nomor_pengaduan');
        $this->assertMatchesRegularExpression('/^PGD-\d{6}-\d{4}$/', $ticketNo);

        $this->assertDatabaseHas('pengaduan', [
            'nomor_pengaduan' => $ticketNo,
            'nama_pengadu' => 'Budi Santoso',
            'kategori' => 'persyaratan',
            'status' => 'baru',
        ]);

        // Track complaint
        $trackRes = $this->postJson(route('simpel.pengaduan.track'), [
            'nomor_pengaduan' => $ticketNo,
        ]);

        $trackRes->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'nomor_pengaduan' => $ticketNo,
                    'status' => 'baru',
                    'status_label' => 'Baru Masuk',
                ],
            ]);
    }

    public function test_simpel_verifier_can_manage_schedule_and_holidays(): void
    {
        $petugasLoket = User::factory()->create(['role' => 'petugas_loket']);
        $kasiPelayanan = User::factory()->create(['role' => 'kasi_pelayanan']);

        // Petugas loket dapat melihat jadwal, tetapi tidak dapat menyusun jadwal atau menambah hari libur
        $this->actingAs($petugasLoket)->get(route('simpel.admin.jadwal.index'))
            ->assertStatus(200)
            ->assertSee('Jadwal &amp; Status Petugas Loket (PATEN)', false);

        $tomorrow = Carbon::tomorrow()->format('Y-m-d');
        $this->actingAs($petugasLoket)->post(route('simpel.admin.jadwal.store'), [
            'user_id' => $petugasLoket->id,
            'tanggal' => $tomorrow,
            'jam_mulai' => '08:00',
            'jam_selesai' => '15:00',
            'peran_loket' => 'utama',
            'status' => 'bertugas',
        ])->assertStatus(403);

        // Kasi Pelayanan berwenang menyusun jadwal petugas & hari libur
        $resStore = $this->actingAs($kasiPelayanan)->post(route('simpel.admin.jadwal.store'), [
            'user_id' => $petugasLoket->id,
            'tanggal' => $tomorrow,
            'jam_mulai' => '08:00',
            'jam_selesai' => '15:00',
            'peran_loket' => 'utama',
            'status' => 'bertugas',
            'catatan' => 'Piket Loket Utama PATEN',
        ]);

        $resStore->assertRedirect();
        $this->assertDatabaseHas('jadwal_petugas', [
            'user_id' => $petugasLoket->id,
            'tanggal' => $tomorrow,
            'status' => 'bertugas',
        ]);

        // Store Holiday
        $holidayDate = '2026-11-28';
        HariLibur::where('tanggal', $holidayDate)->delete();
        $resHoliday = $this->actingAs($kasiPelayanan)->post(route('simpel.admin.hari-libur.store'), [
            'tanggal' => $holidayDate,
            'keterangan' => 'Uji Coba Libur Khusus Kecamatan',
        ]);

        $resHoliday->assertRedirect();
        $this->assertDatabaseHas('hari_libur', [
            'tanggal' => $holidayDate,
            'keterangan' => 'Uji Coba Libur Khusus Kecamatan',
        ]);
    }

    public function test_simpel_verifier_can_respond_to_complaint(): void
    {
        $verifier = User::factory()->create(['role' => 'kasi_pelayanan']);

        $pengaduan = Pengaduan::create([
            'nomor_pengaduan' => Pengaduan::generateNomorPengaduan(),
            'nama_pengadu' => 'Siti Aminah',
            'no_hp' => '085712345678',
            'anonim' => false,
            'kanal' => 'web',
            'kategori' => 'waktu_pelayanan',
            'isi' => 'Kapan dokumen akta kelahiran siap diambil setelah verifikasi loket?',
            'status' => 'baru',
            'target_tanggapan_at' => now()->addWeekdays(3),
        ]);

        // Verifier views complaints list and detail
        $this->actingAs($verifier)->get(route('simpel.admin.pengaduan.index'))
            ->assertStatus(200)
            ->assertSee($pengaduan->nomor_pengaduan);

        $this->actingAs($verifier)->get(route('simpel.admin.pengaduan.show', $pengaduan))
            ->assertStatus(200)
            ->assertSee($pengaduan->nomor_pengaduan)
            ->assertSee('Siti Aminah');

        // Submit response
        $resTanggapan = $this->actingAs($verifier)->postJson(route('simpel.admin.pengaduan.tanggapan', $pengaduan), [
            'status' => 'selesai',
            'tanggapan' => 'Akta kelahiran terbit maksimal 24 jam kerja sesuai Standar Pelayanan Publik (SPP) 2026.',
        ]);

        $resTanggapan->assertStatus(200)
            ->assertJson(['success' => true, 'status' => 'selesai']);

        $this->assertDatabaseHas('pengaduan', [
            'id' => $pengaduan->id,
            'status' => 'selesai',
            'ditangani_oleh' => $verifier->id,
        ]);
    }

    public function test_simpel_verifier_can_register_walkin_applicant_at_loket(): void
    {
        $verifier = User::factory()->create(['role' => 'petugas_loket']);
        $layanan = JenisLayanan::where('kode', 'KLH')->firstOrFail();
        $village = Village::firstOrFail();

        $this->actingAs($verifier)->get(route('simpel.admin.loket.create'))
            ->assertStatus(200)
            ->assertSee('Input Pendaftaran Berkas (Loket PATEN)')
            ->assertDontSee('name="email"', false);

        $payload = [
            'jenis_layanan_id' => $layanan->id,
            'nik' => '3502998877665544',
            'nama' => 'Warga Walkin Loket',
            'no_hp' => '081299887766',
            'email' => 'walkin@example.com',
            'desa_pilihan' => (string) $village->id,
            'alamat' => 'Dukuh Krajan RT 01 RW 02',
            'hubungan_pemohon' => 'diri_sendiri',
            'catatan_loket' => 'Pendaftaran langsung berkas fisik di loket pelayanan.',
        ];

        $res = $this->actingAs($verifier)->post(route('simpel.admin.loket.store'), $payload);

        $res->assertRedirect();

        $this->assertDatabaseHas('permohonan', [
            'kanal_pengajuan' => 'loket',
            'status' => 'diperiksa',
            'petugas_pemeriksa_id' => $verifier->id,
        ]);

        $this->assertDatabaseHas('pemohon', [
            'nama' => 'Warga Walkin Loket',
        ]);
    }

    public function test_simpel_verifier_can_manage_tindak_lanjut_and_skm(): void
    {
        $verifier = User::factory()->create(['role' => 'kasi_pelayanan']);

        // Tindak Lanjut Index & Store
        $this->actingAs($verifier)->get(route('simpel.admin.tindak-lanjut.index'))
            ->assertStatus(200)
            ->assertSee('Register Tindak Lanjut (SKM, FKP &amp; Pengaduan)', false);

        $resTl = $this->actingAs($verifier)->post(route('simpel.admin.tindak-lanjut.store'), [
            'sumber' => 'skm',
            'periode' => '2026-TW3',
            'unsur_atau_masalah' => 'U3 - Percepatan Antrean Loket Jam Sibuk',
            'rencana_tindak_lanjut' => 'Membuka loket paralel tambahan pukul 09.00-11.00 WIB.',
            'penanggung_jawab_id' => $verifier->id,
            'target_tanggal' => '2026-09-30',
        ]);

        $resTl->assertRedirect();
        $this->assertDatabaseHas('tindak_lanjut', [
            'sumber' => 'skm',
            'periode' => '2026-TW3',
            'unsur_atau_masalah' => 'U3 - Percepatan Antrean Loket Jam Sibuk',
        ]);

        $tl = TindakLanjut::where('periode', '2026-TW3')->firstOrFail();

        // Update Realisasi
        $resRealisasi = $this->actingAs($verifier)->postJson(route('simpel.admin.tindak-lanjut.realisasi', $tl), [
            'status' => 'selesai',
            'realisasi' => 'Loket paralel tambahan berhasil diaktifkan dengan 2 petugas jaga serentak.',
            'tanggal_realisasi' => '2026-09-15',
        ]);

        $resRealisasi->assertStatus(200)->assertJson(['success' => true]);
        $this->assertDatabaseHas('tindak_lanjut', [
            'id' => $tl->id,
            'status' => 'selesai',
        ]);

        // SKM Index & Store
        $this->actingAs($verifier)->get(route('simpel.admin.skm.index'))
            ->assertStatus(200)
            ->assertSee('Survei Kepuasan Masyarakat (SKM)');

        $resSkm = $this->actingAs($verifier)->post(route('simpel.admin.skm.store'), [
            'periode' => '2026-TW3',
            'unsur_kode' => 'U1',
            'unsur_nama' => 'Kesesuaian Persyaratan Pelayanan',
            'nilai' => 89.25,
            'jumlah_responden' => 150,
            'sumber_dokumen' => 'Laporan SKM TW III 2026',
        ]);

        $resSkm->assertRedirect();
        $this->assertDatabaseHas('hasil_skm', [
            'periode' => '2026-TW3',
            'unsur_kode' => 'U1',
            'nilai' => 89.25,
        ]);
    }

    public function test_audit_trail_records_and_displays_logs(): void
    {
        $petugasLoket = User::factory()->create(['role' => 'petugas_loket']);
        $adminSimpel = User::factory()->create(['role' => 'admin_simpel']);

        \App\Services\SimpelAuditService::log('uji_coba_audit', 'users', $adminSimpel->id, null, ['status' => 'aktif'], $adminSimpel->id);

        // Petugas loket diblokir dari audit log; Pengelola Sistem memiliki akses penuh
        $this->actingAs($petugasLoket)->get(route('simpel.admin.audit.index'))->assertStatus(403);

        $resAudit = $this->actingAs($adminSimpel)->get(route('simpel.admin.audit.index'));
        $resAudit->assertStatus(200)
            ->assertSee('Jejak Audit &amp; Akuntabilitas Petugas', false)
            ->assertSee('uji_coba_audit');

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'uji_coba_audit',
            'user_id' => $adminSimpel->id,
        ]);
    }
}
