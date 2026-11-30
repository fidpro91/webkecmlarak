<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisLayanan extends Model
{
    protected $table = 'jenis_layanan';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'unit_pelaksana',
        'standar_waktu_menit',
        'biaya',
        'produk_layanan',
        'perlu_paraf_kasi',
        'perlu_ttd_camat',
        'perlu_ttd_dukcapil',
        'rujukan_spp',
        'aktif',
        'urutan',
    ];

    protected $casts = [
        'standar_waktu_menit' => 'integer',
        'biaya' => 'decimal:2',
        'perlu_paraf_kasi' => 'boolean',
        'perlu_ttd_camat' => 'boolean',
        'perlu_ttd_dukcapil' => 'boolean',
        'aktif' => 'boolean',
        'urutan' => 'integer',
    ];

    public function persyaratan(): HasMany
    {
        return $this->hasMany(PersyaratanLayanan::class, 'jenis_layanan_id')->orderBy('urutan');
    }

    public function permohonan(): HasMany
    {
        return $this->hasMany(Permohonan::class, 'jenis_layanan_id');
    }

    public function getPerluTteDukcapilAttribute(): bool
    {
        return (bool) $this->perlu_ttd_dukcapil;
    }

    public function getStandarWaktuTeksAttribute(): string
    {
        $menit = (int) $this->standar_waktu_menit;
        if ($menit >= 1440 && $menit % 1440 === 0) {
            $hari = intdiv($menit, 1440);
            return $hari === 1 ? '24 Jam' : $hari . ' Hari';
        }
        if ($menit >= 60 && $menit % 60 === 0) {
            return intdiv($menit, 60) . ' Jam';
        }

        return $menit . ' Menit';
    }

    public function getBiayaLabelAttribute(): string
    {
        return ((float) $this->biaya <= 0) ? 'Rp 0 (Tanpa Biaya)' : 'Rp ' . number_format((float) $this->biaya, 0, ',', '.');
    }
}
