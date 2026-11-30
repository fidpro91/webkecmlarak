<?php

namespace Tests\Feature;

use App\Models\NotifikasiLog;
use App\Models\Pengaturan;
use App\Models\Permohonan;
use App\Models\User;
use App\Models\Village;
use App\Models\WaNotificationTemplate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SimpelWaraNotificationTest extends TestCase
{
    use DatabaseTransactions;

    private function submitSampleSktm(Village $village, string $phone = '085755555091', string $nik = '3502014455667788'): Permohonan
    {
        $res = $this->postJson('/layanan/simpel/sktm', [
            'nik' => $nik,
            'nama' => 'Rina Kartika',
            'no_hp' => $phone,
            'desa_pilihan' => (string) $village->id,
            'alamat' => 'Dusun Krajan RT 001 RW 001',
            'hubungan_pemohon' => 'diri_sendiri',
            'desa_pengantar_id' => $village->id,
            'no_surat_pengantar_desa' => '400/15/2026',
            'tanggal_surat_pengantar' => now()->toDateString(),
            'setuju_data_pribadi' => '1',
            'nama_subjek' => 'Rina Kartika',
            'nik_subjek' => $nik,
            'hubungan_dengan_pemohon' => 'diri_sendiri',
            'alamat_subjek' => 'Dusun Krajan RT 001 RW 001',
            'tujuan_penggunaan' => 'pendidikan',
            'instansi_tujuan' => 'Universitas Negeri',
            'dokumen' => [
                'SKTM-01' => UploadedFile::fake()->create('pengantar.pdf', 100, 'application/pdf'),
                'SKTM-02' => UploadedFile::fake()->image('kk.jpg'),
                'SKTM-03' => UploadedFile::fake()->image('ktp.jpg'),
            ],
        ]);

        $res->assertStatus(201);

        return Permohonan::where('nomor_registrasi', $res->json('data.nomor_registrasi'))
            ->with('dokumen')
            ->firstOrFail();
    }

    public function test_master_templates_enforce_static_diterima_and_allow_alasan_placeholder_for_others(): void
    {
        $kasi = User::factory()->create(['role' => 'kasi_pelayanan', 'aktif' => true]);

        $this->actingAs($kasi)->get(route('simpel.admin.template-wa.index'))
            ->assertStatus(200)
            ->assertSee('Master Template Notifikasi WhatsApp');

        $tplDiterima = WaNotificationTemplate::getByKode('diterima');
        $tplTidakLengkap = WaNotificationTemplate::getByKode('tidak_lengkap');
        $tplDitolak = WaNotificationTemplate::getByKode('ditolak');

        $this->assertNotNull($tplDiterima);
        $this->assertNotNull($tplTidakLengkap);
        $this->assertNotNull($tplDitolak);

        // Template diterima TIDAK BOLEH memiliki variabel dinamis {apapun}
        $this->actingAs($kasi)->put(route('simpel.admin.template-wa.update', $tplDiterima), [
            'nama' => 'Diterima',
            'isi_template' => 'Halo {nama}, berkas Anda selesai.',
            'aktif' => '1',
        ])->assertSessionHas('error');

        // Template diterima statis berhasil disimpan
        $staticMsg = 'Pengajuan pelayanan Anda telah diterima dan selesai. Silakan ambil dokumen di Loket PATEN Kecamatan Mlarak.';
        $this->actingAs($kasi)->put(route('simpel.admin.template-wa.update', $tplDiterima), [
            'nama' => 'Notifikasi Pengajuan Diterima',
            'isi_template' => $staticMsg,
            'aktif' => '1',
        ])->assertSessionHas('success');

        $this->assertEquals($staticMsg, $tplDiterima->fresh()->renderMessage('diabaikan'));

        // Template tidak_lengkap & ditolak me-merge alasan verifikator
        $this->actingAs($kasi)->put(route('simpel.admin.template-wa.update', $tplTidakLengkap), [
            'nama' => 'Data Tidak Lengkap',
            'isi_template' => 'Mohon maaf berkas Anda belum lengkap karena: {alasan}. Silakan perbaiki.',
            'aktif' => '1',
        ])->assertSessionHas('success');

        $this->assertEquals(
            'Mohon maaf berkas Anda belum lengkap karena: Fotokopi KK buram. Silakan perbaiki.',
            $tplTidakLengkap->fresh()->renderMessage('Fotokopi KK buram')
        );
    }

    public function test_wara_rest_api_sends_whatsapp_on_tidak_lengkap_selesai_and_ditolak(): void
    {
        Storage::fake('local');

        Pengaturan::set('wara_base_url', 'https://rakaca.ponorogo.go.id');
        Pengaturan::set('wara_api_token', 'wara-bearer-token-test');

        Http::fake([
            'https://rakaca.ponorogo.go.id/api/v1/wara/send' => Http::response([
                'success' => true,
                'message' => 'Message queued',
            ], 200),
        ]);

        $village = Village::firstOrFail();
        $verifier = User::factory()->create(['role' => 'petugas_loket', 'aktif' => true]);
        $permohonan = $this->submitSampleSktm($village, '085755555091');

        // Halaman detail verifikator me-render 3 menu parent dropdown, tombol Data Tidak Lengkap, SweetAlert template JS, & panel Tracker WA tanpa TTE Dukcapil
        $this->actingAs($verifier)->get(route('simpel.admin.permohonan.show', $permohonan))
            ->assertStatus(200)
            ->assertSee('Pelayanan')
            ->assertSee('Pengaduan & SKM')
            ->assertSee('Notifikasi & Sistem')
            ->assertSee('Data Tidak Lengkap')
            ->assertSee('Tracker Pesan WA Pemohon')
            ->assertSee('Pratinjau Pesan WA', false)
            ->assertDontSee('TTE Dukcapil');

        // 1. Verifikator menandai Data Tidak Lengkap (perlu_perbaikan) dengan alasan via SweetAlert
        $alasanKurang = 'Scan Surat Pengantar Desa terpotong pada bagian tanda tangan Kepala Desa';
        $resIncomplete = $this->actingAs($verifier)->postJson(route('simpel.admin.permohonan.status', $permohonan), [
            'status' => 'perlu_perbaikan',
            'catatan' => $alasanKurang,
        ]);

        $resIncomplete->assertStatus(200)
            ->assertJsonPath('wa_notification.status', 'terkirim')
            ->assertJsonPath('wa_notification.tujuan', '6285755555091');

        Http::assertSent(function (HttpClientRequest $req) use ($alasanKurang) {
            return $req->url() === 'https://rakaca.ponorogo.go.id/api/v1/wara/send'
                && $req->method() === 'POST'
                && $req->hasHeader('Authorization', 'Bearer wara-bearer-token-test')
                && ($req['to'] ?? null) === '6285755555091'
                && ($req['purpose'] ?? null) === 'notification'
                && str_contains((string) ($req['message'] ?? ''), $alasanKurang);
        });

        // 2. Verifikasi semua dokumen -> Lengkap -> Selesai (Diterima: teks statis tanpa variabel dinamis)
        foreach ($permohonan->dokumen as $doc) {
            $this->actingAs($verifier)->postJson(route('simpel.admin.dokumen.verify', $doc), [
                'status_verifikasi' => 'sesuai',
            ])->assertStatus(200);
        }
        $this->actingAs($verifier)->postJson(route('simpel.admin.permohonan.status', $permohonan), [
            'status' => 'lengkap',
        ])->assertStatus(200);

        $expectedStatic = WaNotificationTemplate::getByKode('diterima')->isi_template;

        $resSelesai = $this->actingAs($verifier)->postJson(route('simpel.admin.permohonan.status', $permohonan), [
            'status' => 'selesai',
            'nomor_dokumen_hasil' => '400/SKTM/01/2026',
        ]);

        $resSelesai->assertStatus(200)
            ->assertJsonPath('wa_notification.status', 'terkirim');

        Http::assertSent(function (HttpClientRequest $req) use ($expectedStatic) {
            return $req->url() === 'https://rakaca.ponorogo.go.id/api/v1/wara/send'
                && ($req['to'] ?? null) === '6285755555091'
                && ($req['purpose'] ?? null) === 'notification'
                && ($req['message'] ?? null) === trim($expectedStatic);
        });

        // 3. Pengajuan kedua Ditolak dengan alasan penolakan -> merge template ditolak & kirim WA
        $permohonan2 = $this->submitSampleSktm($village, '081299998888', '3502019988776655');
        $alasanTolak = 'Dokumen tidak memenuhi kriteria SKTM sesuai verifikasi faktual desa';

        $resTolak = $this->actingAs($verifier)->postJson(route('simpel.admin.permohonan.status', $permohonan2), [
            'status' => 'ditolak',
            'alasan_penolakan' => $alasanTolak,
        ]);

        $resTolak->assertStatus(200)
            ->assertJsonPath('wa_notification.status', 'terkirim')
            ->assertJsonPath('wa_notification.tujuan', '6281299998888');

        Http::assertSent(function (HttpClientRequest $req) use ($alasanTolak) {
            return ($req['to'] ?? null) === '6281299998888'
                && ($req['purpose'] ?? null) === 'notification'
                && str_contains((string) ($req['message'] ?? ''), $alasanTolak);
        });
    }

    public function test_failed_wara_delivery_is_logged_in_tracker_and_can_be_retried(): void
    {
        Storage::fake('local');

        Pengaturan::set('wara_base_url', 'https://rakaca.ponorogo.go.id');
        Pengaturan::set('wara_api_token', 'invalid-token');

        Http::fakeSequence('rakaca.ponorogo.go.id/api/v1/wara/send')
            ->push(['message' => 'Unauthenticated token'], 401)
            ->push(['success' => true], 200);

        $village = Village::firstOrFail();
        $verifier = User::factory()->create(['role' => 'petugas_loket', 'aktif' => true]);
        $permohonan = $this->submitSampleSktm($village, '085711112222');

        // Percobaan pertama gagal (HTTP 401)
        $res = $this->actingAs($verifier)->postJson(route('simpel.admin.permohonan.status', $permohonan), [
            'status' => 'ditolak',
            'alasan_penolakan' => 'Data identitas ganda',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('wa_notification.status', 'gagal');

        $failedLog = NotifikasiLog::where('permohonan_id', $permohonan->id)
            ->where('jenis', 'ditolak')
            ->firstOrFail();

        $this->assertEquals('gagal', $failedLog->status);
        $this->assertEquals(401, $failedLog->http_status);
        $this->assertStringContainsString('401', (string) $failedLog->pesan_galat);

        // Verifikator memantau di menu Tracker WA (/simpel-admin/notifikasi-log)
        $this->actingAs($verifier)->get(route('simpel.admin.notifikasi.index', ['status' => 'gagal']))
            ->assertStatus(200)
            ->assertSee('6285711112222')
            ->assertSee('GAGAL (401)')
            ->assertSee('Unauthenticated token');

        // Perbarui token & lakukan Kirim Ulang (Retry) dari Tracker -> berubah menjadi TERKIRIM (200)
        Pengaturan::set('wara_api_token', 'valid-token-fixed');

        $this->actingAs($verifier)->postJson(route('simpel.admin.notifikasi.retry', $failedLog))
            ->assertStatus(200)
            ->assertJsonPath('status', 'terkirim');

        $this->assertEquals('terkirim', $failedLog->fresh()->status);
        $this->assertEquals(200, $failedLog->fresh()->http_status);
    }
}
