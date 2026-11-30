<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnggotaKkPerubahan extends Model
{
    protected $table = 'anggota_kk_perubahan';

    protected $fillable = [
        'permohonan_id',
        'nik',
        'nama',
        'hubungan_keluarga',
        'elemen_berubah',
        'nilai_lama',
        'nilai_baru',
    ];

    protected $casts = [
        'nik' => 'encrypted',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }
}

