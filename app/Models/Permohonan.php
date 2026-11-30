<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Permohonan extends Model
{
    use SoftDeletes;

    protected $table = 'permohonan';

    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'diajukan' => 'Diajukan',
        'diperiksa' => 'Diperiksa Petugas',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'lengkap' => 'Berkas Lengkap',
        'diparaf' => 'Diparaf Kasi',
        'diproses' => 'Sedang Diproses',
        'selesai' => 'Selesai (Siap Diambil)',
        'diambil' => 'Sudah Diambil',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $fillable = [
        'nomor_registrasi',
        'kode_lacak',
        'periode',
        'no_urut',
        'jenis_layanan_id',
        'pemohon_id',
        'hubungan_pemohon',
        'kanal_pengajuan',
        'status',
        'desa_pengantar_id',
        'no_surat_pengantar_desa',
        'tanggal_surat_pengantar',
        'catatan_pemohon',
        'diajukan_at',
        'lengkap_at',
        'target_selesai_at',
        'selesai_at',
        'diambil_at',
        'petugas_pemeriksa_id',
        'petugas_proses_id',
        'nomor_dokumen_hasil',
        'alasan_penolakan',
        'data_tambahan',
    ];

    protected $casts = [
        'no_urut' => 'integer',
        'tanggal_surat_pengantar' => 'date',
        'diajukan_at' => 'datetime',
        'lengkap_at' => 'datetime',
        'target_selesai_at' => 'datetime',
        'selesai_at' => 'datetime',
        'diambil_at' => 'datetime',
        'data_tambahan' => 'array',
    ];

    public function jenisLayanan(): BelongsTo
    {
        return $this->belongsTo(JenisLayanan::class, 'jenis_layanan_id');
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(Pemohon::class, 'pemohon_id');
    }

    public function desaPengantar(): BelongsTo
    {
        return $this->belongsTo(Village::class, 'desa_pengantar_id');
    }

    public function petugasPemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_pemeriksa_id');
    }

    public function petugasProses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_proses_id');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(DokumenPermohonan::class, 'permohonan_id')->orderBy('persyaratan_id')->orderByDesc('versi');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'permohonan_id')->orderBy('created_at')->orderBy('id');
    }

    public function notifikasiLogs(): HasMany
    {
        return $this->hasMany(NotifikasiLog::class, 'permohonan_id')->orderByDesc('id');
    }

    public function detailKelahiran(): HasOne
    {
        return $this->hasOne(DetailKelahiran::class, 'permohonan_id');
    }

    public function detailKk(): HasOne
    {
        return $this->hasOne(DetailKk::class, 'permohonan_id');
    }

    public function anggotaKkPerubahan(): HasMany
    {
        return $this->hasMany(AnggotaKkPerubahan::class, 'permohonan_id');
    }

    public function detailPindah(): HasOne
    {
        return $this->hasOne(DetailPindah::class, 'permohonan_id');
    }

    public function anggotaPindah(): HasMany
    {
        return $this->hasMany(AnggotaPindah::class, 'permohonan_id');
    }

    public function detailKematian(): HasOne
    {
        return $this->hasOne(DetailKematian::class, 'permohonan_id');
    }

    public function detailDispensasiNikah(): HasOne
    {
        return $this->hasOne(DetailDispensasiNikah::class, 'permohonan_id');
    }

    public function calonPengantin(): HasMany
    {
        return $this->hasMany(CalonPengantin::class, 'permohonan_id');
    }

    public function detailSktm(): HasOne
    {
        return $this->hasOne(DetailSktm::class, 'permohonan_id');
    }

    public function detailLegalisasi(): HasOne
    {
        return $this->hasOne(DetailLegalisasi::class, 'permohonan_id');
    }

    public function getSubjekRingkasAttribute(): string
    {
        return match ($this->jenisLayanan?->kode) {
            'KLH' => $this->detailKelahiran ? 'Bayi: ' . $this->detailKelahiran->nama_bayi : '-',
            'KK' => $this->detailKk ? 'KK: ' . $this->detailKk->nama_kepala_keluarga : '-',
            'PND' => $this->detailPindah ? 'Tujuan: Kec. ' . $this->detailPindah->kecamatan_tujuan : '-',
            'KMT' => $this->detailKematian ? 'Alm: ' . $this->detailKematian->nama_almarhum : '-',
            'DSN' => $this->detailDispensasiNikah ? 'KUA: ' . $this->detailDispensasiNikah->kua_tujuan : '-',
            'SKTM' => $this->detailSktm ? 'Subjek: ' . $this->detailSktm->nama_subjek : '-',
            'LGS' => $this->detailLegalisasi ? 'PNS: ' . $this->detailLegalisasi->nama_pns : '-',
            default => $this->jenisLayanan?->nama ?? '-',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public static function generateKodeLacak(): string
    {
        do {
            $kode = strtoupper(Str::random(12));
        } while (self::where('kode_lacak', $kode)->exists());

        return $kode;
    }
}

