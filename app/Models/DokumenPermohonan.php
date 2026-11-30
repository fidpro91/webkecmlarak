<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenPermohonan extends Model
{
    protected $table = 'dokumen_permohonan';

    protected $fillable = [
        'permohonan_id',
        'persyaratan_id',
        'versi',
        'nama_file_asli',
        'path_file',
        'mime_type',
        'ukuran_kb',
        'checksum_sha256',
        'status_verifikasi',
        'catatan_verifikasi',
        'diverifikasi_oleh',
        'diverifikasi_at',
    ];

    protected $casts = [
        'versi' => 'integer',
        'ukuran_kb' => 'integer',
        'diverifikasi_at' => 'datetime',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function persyaratan(): BelongsTo
    {
        return $this->belongsTo(PersyaratanLayanan::class, 'persyaratan_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    public function isPdf(): bool
    {
        return $this->mime_type === 'application/pdf';
    }
}

