<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilSkm extends Model
{
    protected $table = 'hasil_skm';

    protected $fillable = [
        'periode',
        'jenis_layanan_id',
        'unsur_kode',
        'unsur_nama',
        'nilai',
        'jumlah_responden',
        'sumber_dokumen',
    ];

    protected $casts = [
        'nilai' => 'decimal:2',
        'jumlah_responden' => 'integer',
    ];

    public function jenisLayanan(): BelongsTo
    {
        return $this->belongsTo(JenisLayanan::class, 'jenis_layanan_id');
    }

    public function getPredikatAttribute(): string
    {
        $val = (float) $this->nilai;
        if ($val >= 88.31) return 'Sangat Baik (A)';
        if ($val >= 76.61) return 'Baik (B)';
        if ($val >= 65.00) return 'Kurang Baik (C)';
        return 'Tidak Baik (D)';
    }
}
