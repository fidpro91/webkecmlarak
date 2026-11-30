<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailLegalisasi extends Model
{
    protected $table = 'detail_legalisasi';

    protected $primaryKey = 'permohonan_id';

    public $incrementing = false;

    protected $fillable = [
        'permohonan_id',
        'jenis_dokumen',
        'nama_pns',
        'nip',
        'instansi_pns',
        'no_kk',
        'tujuan_legalisasi',
        'jumlah_lembar',
        'keterangan_dokumen',
    ];

    protected $casts = [
        'nip' => 'encrypted',
        'no_kk' => 'encrypted',
        'jumlah_lembar' => 'integer',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }
}

