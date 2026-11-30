<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailKematian extends Model
{
    protected $table = 'detail_kematian';

    protected $primaryKey = 'permohonan_id';

    public $incrementing = false;

    protected $fillable = [
        'permohonan_id',
        'nama_almarhum',
        'nik_almarhum',
        'no_kk',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'tanggal_meninggal',
        'jam_meninggal',
        'tempat_meninggal',
        'alamat_tempat_meninggal',
        'penerbit_surat_kematian',
        'no_surat_kematian',
        'tanggal_surat_kematian',
        'nama_pelapor',
        'nik_pelapor',
        'hubungan_pelapor',
        'saksi1_nama',
        'saksi1_nik',
        'saksi2_nama',
        'saksi2_nik',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_meninggal' => 'date',
        'tanggal_surat_kematian' => 'date',
        'nik_almarhum' => 'encrypted',
        'no_kk' => 'encrypted',
        'nik_pelapor' => 'encrypted',
        'saksi1_nik' => 'encrypted',
        'saksi2_nik' => 'encrypted',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }
}

