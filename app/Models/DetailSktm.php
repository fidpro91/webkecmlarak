<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailSktm extends Model
{
    protected $table = 'detail_sktm';

    protected $primaryKey = 'permohonan_id';

    public $incrementing = false;

    protected $fillable = [
        'permohonan_id',
        'nama_subjek',
        'nik_subjek',
        'hubungan_dengan_pemohon',
        'alamat_subjek',
        'tujuan_penggunaan',
        'instansi_tujuan',
        'keterangan_tujuan',
    ];

    protected $casts = [
        'nik_subjek' => 'encrypted',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }
}

