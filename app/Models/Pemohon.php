<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pemohon extends Model
{
    protected $table = 'pemohon';

    protected $fillable = [
        'nik',
        'nik_hash',
        'nama',
        'no_hp',
        'email',
        'alamat',
        'rt',
        'rw',
        'village_id',
        'desa_lain',
        'setuju_data_pribadi_at',
    ];

    protected $casts = [
        'nik' => 'encrypted',
        'setuju_data_pribadi_at' => 'datetime',
    ];

    public static function hashNik(string $nik): string
    {
        return hash_hmac('sha256', trim($nik), (string) config('app.key'));
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'village_id');
    }

    public function permohonan(): HasMany
    {
        return $this->hasMany(Permohonan::class, 'pemohon_id');
    }

    public function getMaskedNikAttribute(): string
    {
        $nik = (string) $this->nik;
        if (strlen($nik) < 8) {
            return str_repeat('*', strlen($nik));
        }

        return substr($nik, 0, 4) . str_repeat('*', strlen($nik) - 8) . substr($nik, -4);
    }

    public function getNamaDesaAttribute(): string
    {
        return $this->village?->nama ?? ($this->desa_lain ?: '-');
    }
}

