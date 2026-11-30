<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailKelahiran extends Model
{
    protected $table = 'detail_kelahiran';

    protected $primaryKey = 'permohonan_id';

    public $incrementing = false;

    protected $fillable = [
        'permohonan_id',
        'nama_bayi',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'jam_lahir',
        'anak_ke',
        'berat_gram',
        'panjang_cm',
        'tempat_dilahirkan',
        'penolong_kelahiran',
        'no_kk',
        'nama_ibu',
        'nik_ibu',
        'nama_ayah',
        'nik_ayah',
        'status_perkawinan_ortu',
        'no_akta_perkawinan',
        'no_surat_nakes',
        'tanggal_surat_nakes',
        'saksi1_nama',
        'saksi1_nik',
        'saksi2_nama',
        'saksi2_nik',
        'melewati_batas_usia',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_surat_nakes' => 'date',
        'anak_ke' => 'integer',
        'berat_gram' => 'integer',
        'panjang_cm' => 'integer',
        'melewati_batas_usia' => 'boolean',
        'no_kk' => 'encrypted',
        'nik_ibu' => 'encrypted',
        'nik_ayah' => 'encrypted',
        'saksi1_nik' => 'encrypted',
        'saksi2_nik' => 'encrypted',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }
}

