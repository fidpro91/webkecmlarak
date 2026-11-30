<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalonPengantin extends Model
{
    protected $table = 'calon_pengantin';

    protected $fillable = [
        'permohonan_id',
        'peran',
        'nama',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'nama_ayah',
        'nama_ibu',
        'no_kk',
        'status_perkawinan',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'nik' => 'encrypted',
        'no_kk' => 'encrypted',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function getUsiaAttribute(): ?int
    {
        return $this->tanggal_lahir ? Carbon::parse($this->tanggal_lahir)->age : null;
    }
}

