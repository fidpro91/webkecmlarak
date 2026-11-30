<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpVerifikasi extends Model
{
    protected $table = 'otp_verifikasi';

    protected $fillable = [
        'no_hp',
        'kode_hash',
        'percobaan',
        'kedaluwarsa_at',
        'dipakai_at',
    ];

    protected $casts = [
        'kedaluwarsa_at' => 'datetime',
        'dipakai_at' => 'datetime',
        'percobaan' => 'integer',
    ];
}
