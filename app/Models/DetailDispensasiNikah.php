<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetailDispensasiNikah extends Model
{
    protected $table = 'detail_dispensasi_nikah';

    protected $primaryKey = 'permohonan_id';

    public $incrementing = false;

    protected $fillable = [
        'permohonan_id',
        'alasan_permohonan',
        'kua_tujuan',
        'rencana_tanggal_nikah',
        'no_rekomendasi_kua',
        'tanggal_rekomendasi_kua',
    ];

    protected $casts = [
        'rencana_tanggal_nikah' => 'date',
        'tanggal_rekomendasi_kua' => 'date',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }
}

