<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailKk extends Model
{
    protected $table = 'detail_kk';

    protected $primaryKey = 'permohonan_id';

    public $incrementing = false;

    protected $fillable = [
        'permohonan_id',
        'no_kk',
        'nama_kepala_keluarga',
        'jenis_perubahan',
        'alasan_perubahan',
        'ada_perubahan_perkawinan',
        'ada_perubahan_pendidikan',
        'ada_perubahan_pekerjaan',
        'ada_pindah_antar_kecamatan',
    ];

    protected $casts = [
        'no_kk' => 'encrypted',
        'ada_perubahan_perkawinan' => 'boolean',
        'ada_perubahan_pendidikan' => 'boolean',
        'ada_perubahan_pekerjaan' => 'boolean',
        'ada_pindah_antar_kecamatan' => 'boolean',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }
}

