<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPetugas extends Model
{
    protected $table = 'jadwal_petugas';

    protected $fillable = [
        'user_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'peran_loket',
        'status',
        'pengganti_user_id',
        'catatan',
        'dibuat_oleh',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pengganti(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengganti_user_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function getEffectiveOfficerAttribute(): ?User
    {
        if ($this->status !== 'bertugas' && $this->pengganti) {
            return $this->pengganti;
        }
        return $this->user;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'bertugas' => 'Bertugas',
            'berhalangan' => 'Berhalangan',
            'tugas_luar' => 'Tugas Luar',
            'cuti' => 'Cuti',
            default => ucfirst($this->status),
        };
    }
}
