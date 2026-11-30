<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatus extends Model
{
    protected $table = 'riwayat_status';

    public $timestamps = false;

    protected $fillable = [
        'permohonan_id',
        'status_dari',
        'status_ke',
        'catatan',
        'pelaku_tipe',
        'user_id',
        'tampil_ke_pemohon',
        'created_at',
    ];

    protected $casts = [
        'tampil_ke_pemohon' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

