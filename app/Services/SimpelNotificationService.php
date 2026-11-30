<?php

namespace App\Services;

use App\Models\NotifikasiLog;
use App\Models\Pengaduan;
use App\Models\Permohonan;
use App\Models\WaNotificationTemplate;
use Illuminate\Support\Str;

class SimpelNotificationService
{
    /**
     * Kirim notifikasi WhatsApp ke pemohon memakai Master Template & REST API WARA Ponorogo
     * untuk status:
     * - 'selesai'         -> template 'diterima' (tanpa variabel dinamis)
     * - 'perlu_perbaikan' -> template 'tidak_lengkap' (dimerge dengan alasan verifikator)
     * - 'ditolak'         -> template 'ditolak' (dimerge dengan alasan penolakan verifikator)
     */
    public static function sendStatusTemplateWhatsapp(
        Permohonan $permohonan,
        string $statusPermohonan,
        ?string $alasan = null
    ): ?NotifikasiLog {
        $map = [
            'selesai' => ['kode' => 'diterima', 'jenis_log' => 'selesai'],
            'perlu_perbaikan' => ['kode' => 'tidak_lengkap', 'jenis_log' => 'perlu_perbaikan'],
            'ditolak' => ['kode' => 'ditolak', 'jenis_log' => 'ditolak'],
        ];

        if (!isset($map[$statusPermohonan])) {
            return null;
        }

        $permohonan->loadMissing('pemohon');
        $pemohon = $permohonan->pemohon;
        if (!$pemohon) {
            return null;
        }

        $meta = $map[$statusPermohonan];
        $template = WaNotificationTemplate::getByKode($meta['kode']);
        if (!$template || !$template->aktif) {
            return null;
        }

        $finalMessage = $template->renderMessage($statusPermohonan === 'selesai' ? null : $alasan);

        return WaraWhatsappService::sendAndLog(
            $pemohon->no_hp,
            $finalMessage,
            $meta['jenis_log'],
            $permohonan->id
        );
    }

    /**
     * Catat pesan notifikasi internal status lain (registrasi / lengkap / diproses).
     */
    public static function notifyPermohonan(Permohonan $permohonan, string $jenis, ?string $extraNote = null): void
    {
        if (in_array($jenis, ['selesai', 'perlu_perbaikan', 'ditolak'], true)) {
            self::sendStatusTemplateWhatsapp($permohonan, $jenis, $extraNote);
            return;
        }

        if (!in_array($jenis, ['registrasi', 'lengkap', 'diproses'], true)) {
            return;
        }

        $permohonan->loadMissing(['pemohon', 'jenisLayanan']);
        $pemohon = $permohonan->pemohon;
        if (!$pemohon) {
            return;
        }

        $kodeLayanan = $permohonan->jenisLayanan?->kode ?? 'SIMPEL';
        $noReg = $permohonan->nomor_registrasi;

        $pesan = match ($jenis) {
            'registrasi' => "[SIMPEL MLARAK] Pengajuan layanan {$kodeLayanan} diterima. No. Reg: {$noReg} | Kode Lacak: {$permohonan->kode_lacak}. Simpan kode ini untuk memantau berkas Anda.",
            'lengkap' => "[SIMPEL MLARAK] Berkas {$noReg} telah dinyatakan Lengkap. Estimasi selesai: " . ($permohonan->target_selesai_at?->format('d/m/Y H:i') ?? '-') . ' WIB.',
            'diproses' => "[SIMPEL MLARAK] Berkas {$noReg} sedang dalam tahap pengesahan/penandatanganan resmi.",
        };

        if (!empty($pemohon->no_hp)) {
            NotifikasiLog::create([
                'permohonan_id' => $permohonan->id,
                'tujuan' => WaraWhatsappService::normalizePhone($pemohon->no_hp),
                'kanal' => 'whatsapp',
                'provider' => 'sistem',
                'jenis' => $jenis,
                'isi' => $pesan,
                'status' => 'terkirim',
                'dikirim_at' => now(),
            ]);
        }
    }

    /**
     * Catat notifikasi tiket pengaduan bagi pengadu non-anonim.
     */
    public static function notifyPengaduan(Pengaduan $pengaduan, string $tahap = 'terbit'): void
    {
        if ($pengaduan->anonim) {
            return;
        }

        $pesan = $tahap === 'ditanggapi'
            ? "[SIMPEL MLARAK] Tiket pengaduan {$pengaduan->nomor_pengaduan} telah ditanggapi oleh petugas Kecamatan Mlarak ({$pengaduan->status_label})."
            : "[SIMPEL MLARAK] Tiket pengaduan {$pengaduan->nomor_pengaduan} berhasil didaftarkan. Estimasi tanggapan maks: " . ($pengaduan->target_tanggapan_at?->format('d/m/Y') ?? '3 hari kerja') . '.';

        if (!empty($pengaduan->no_hp)) {
            NotifikasiLog::create([
                'permohonan_id' => $pengaduan->permohonan_id,
                'tujuan' => WaraWhatsappService::normalizePhone($pengaduan->no_hp),
                'kanal' => 'whatsapp',
                'provider' => 'sistem',
                'jenis' => 'pengaduan',
                'isi' => Str::limit($pesan, 1000, '...'),
                'status' => 'terkirim',
                'dikirim_at' => now(),
            ]);
        }
    }
}
