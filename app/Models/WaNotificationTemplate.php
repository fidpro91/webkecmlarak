<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaNotificationTemplate extends Model
{
    protected $table = 'wa_notification_templates';

    public const DEFAULT_TEMPLATES = [
        'diterima' => [
            'nama' => 'Notifikasi Pengajuan Diterima / Selesai',
            'isi_template' => 'Yth. Pemohon Layanan Kecamatan Mlarak, pengajuan pelayanan Anda telah diterima dan selesai diproses. Silakan mengambil dokumen hasil pelayanan di Loket PATEN Kecamatan Mlarak pada jam kerja dengan membawa dokumen asli persyaratan. Terima kasih.',
            'ada_alasan' => false,
        ],
        'tidak_lengkap' => [
            'nama' => 'Notifikasi Data Tidak Lengkap (Perlu Perbaikan)',
            'isi_template' => 'Yth. Pemohon Layanan Kecamatan Mlarak, mohon maaf pengajuan pelayanan Anda belum dapat diproses lebih lanjut karena data/berkas belum lengkap dengan alasan: {alasan}. Silakan melakukan perbaikan berkas melalui portal Simpel Mlarak atau Loket Pelayanan. Terima kasih.',
            'ada_alasan' => true,
        ],
        'ditolak' => [
            'nama' => 'Notifikasi Pengajuan Ditolak',
            'isi_template' => 'Yth. Pemohon Layanan Kecamatan Mlarak, mohon maaf pengajuan pelayanan Anda ditolak dengan alasan: {alasan}. Untuk informasi lebih lanjut silakan menghubungi Loket Pelayanan PATEN Kecamatan Mlarak pada jam kerja. Terima kasih.',
            'ada_alasan' => true,
        ],
    ];

    protected $fillable = [
        'kode',
        'nama',
        'isi_template',
        'ada_alasan',
        'aktif',
        'updated_by',
    ];

    protected $casts = [
        'ada_alasan' => 'boolean',
        'aktif' => 'boolean',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Ambil template berdasarkan kode (otomatis membuat default bila belum di-seed).
     */
    public static function getByKode(string $kode): ?self
    {
        $template = static::where('kode', $kode)->first();

        if (!$template && isset(self::DEFAULT_TEMPLATES[$kode])) {
            $def = self::DEFAULT_TEMPLATES[$kode];
            $template = static::create([
                'kode' => $kode,
                'nama' => $def['nama'],
                'isi_template' => $def['isi_template'],
                'ada_alasan' => $def['ada_alasan'],
                'aktif' => true,
            ]);
        }

        return $template;
    }

    /**
     * Hasilkan pesan akhir:
     * - Untuk 'diterima' (ada_alasan = false): teks statis murni tanpa variabel dinamis.
     * - Untuk 'tidak_lengkap' dan 'ditolak' (ada_alasan = true): merge alasan verifikator ke placeholder {alasan}
     *   (atau gabungkan di akhir teks bila placeholder {alasan} tidak tercantum di template).
     */
    public function renderMessage(?string $alasan = null): string
    {
        $text = trim($this->isi_template);

        if (!$this->ada_alasan) {
            return $text;
        }

        $cleanReason = trim((string) $alasan);
        if ($cleanReason === '') {
            return str_replace(['{alasan}', '{{alasan}}'], '-', $text);
        }

        if (str_contains($text, '{{alasan}}')) {
            return str_replace('{{alasan}}', $cleanReason, $text);
        }

        if (str_contains($text, '{alasan}')) {
            return str_replace('{alasan}', $cleanReason, $text);
        }

        return $text . "\nAlasan: " . $cleanReason;
    }
}
