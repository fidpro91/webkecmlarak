<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnggotaPindah extends Model
{
    protected $table = 'anggota_pindah';

    protected $fillable = [
        'permohonan_id',
        'nik',
        'nama',
        'hubungan_keluarga',
    ];

    protected $casts = [
        'nik' => 'encrypted',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }
}

