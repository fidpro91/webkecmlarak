<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TindakLanjut extends Model
{
    protected $table = 'tindak_lanjut';

    public const SUMBER_LABELS = [
        'skm' => 'Survei Kepuasan Masyarakat (SKM)',
        'fkp' => 'Forum Konsultasi Publik (FKP)',
        'pengaduan' => 'Pengaduan Warga',
        'monev' => 'Monitoring & Evaluasi Internal',
    ];

    public const STATUS_LABELS = [
        'belum_dimulai' => 'Belum Dimulai',
        'berjalan' => 'Sedang Berjalan',
        'selesai' => 'Selesai Realisasi',
    ];

    protected $fillable = [
        'sumber',
        'periode',
        'unsur_atau_masalah',
        'temuan',
        'rencana_tindak_lanjut',
        'penanggung_jawab_id',
        'target_tanggal',
        'status',
        'realisasi',
        'tanggal_realisasi',
        'bukti_path',
        'pengaduan_id',
    ];

    protected $casts = [
        'target_tanggal' => 'date',
        'tanggal_realisasi' => 'date',
    ];

    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penanggung_jawab_id');
    }

    public function pengaduan(): BelongsTo
    {
        return $this->belongsTo(Pengaduan::class, 'pengaduan_id');
    }

    public function getSumberLabelAttribute(): string
    {
        return self::SUMBER_LABELS[$this->sumber] ?? ucfirst($this->sumber);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }
}
