<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailPindah extends Model
{
    protected $table = 'detail_pindah';

    protected $primaryKey = 'permohonan_id';

    public $incrementing = false;

    protected $fillable = [
        'permohonan_id',
        'no_kk',
        'nama_kepala_keluarga',
        'desa_asal_id',
        'alamat_asal',
        'rt_asal',
        'rw_asal',
        'kabupaten_tujuan',
        'kecamatan_tujuan',
        'desa_tujuan',
        'alamat_tujuan',
        'rt_tujuan',
        'rw_tujuan',
        'alasan_pindah',
        'jenis_kepindahan',
        'status_kk_tidak_pindah',
        'rencana_tanggal_pindah',
        'ada_perubahan_perkawinan',
    ];

    protected $casts = [
        'no_kk' => 'encrypted',
        'rencana_tanggal_pindah' => 'date',
        'ada_perubahan_perkawinan' => 'boolean',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function desaAsal(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'desa_asal_id');
    }
}

