<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotifikasiLog extends Model
{
    protected $table = 'notifikasi_log';

    public const JENIS_LABELS = [
        'selesai' => 'Diterima / Selesai',
        'diterima' => 'Diterima / Selesai',
        'perlu_perbaikan' => 'Data Tidak Lengkap',
        'tidak_lengkap' => 'Data Tidak Lengkap',
        'ditolak' => 'Data Ditolak',
        'registrasi' => 'Registrasi Awal',
        'lengkap' => 'Berkas Lengkap',
        'diproses' => 'Sedang Diproses',
        'pengaduan' => 'Tiket Pengaduan',
    ];

    protected $fillable = [
        'permohonan_id',
        'tujuan',
        'kanal',
        'provider',
        'jenis',
        'isi',
        'status',
        'http_status',
        'pesan_galat',
        'response_body',
        'dikirim_at',
        'dikirim_oleh',
    ];

    protected $casts = [
        'http_status' => 'integer',
        'dikirim_at' => 'datetime',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikirim_oleh');
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS_LABELS[$this->jenis] ?? ucfirst(str_replace('_', ' ', (string) $this->jenis));
    }
}
