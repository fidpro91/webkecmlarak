<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersyaratanLayanan extends Model
{
    protected $table = 'persyaratan_layanan';

    protected $fillable = [
        'jenis_layanan_id',
        'kode',
        'nama',
        'kelompok',
        'tipe',
        'wajib',
        'kondisi_wajib',
        'perlu_asli_di_loket',
        'dasar',
        'format_file',
        'maks_ukuran_kb',
        'keterangan',
        'urutan',
        'aktif',
    ];

    protected $casts = [
        'wajib' => 'boolean',
        'perlu_asli_di_loket' => 'boolean',
        'maks_ukuran_kb' => 'integer',
        'urutan' => 'integer',
        'aktif' => 'boolean',
    ];

    public function jenisLayanan(): BelongsTo
    {
        return $this->belongsTo(JenisLayanan::class, 'jenis_layanan_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenPermohonan::class, 'persyaratan_id');
    }
}

