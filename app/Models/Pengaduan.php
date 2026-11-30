<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengaduan extends Model
{
    protected $table = 'pengaduan';

    public const KATEGORI_LABELS = [
        'persyaratan' => 'Persyaratan Pelayanan',
        'prosedur' => 'Prosedur & Alur',
        'waktu_pelayanan' => 'Waktu Penyelesaian',
        'biaya_tarif' => 'Biaya / Tarif (Pungli)',
        'produk_layanan' => 'Produk Spesifikasi Layanan',
        'kompetensi_pelaksana' => 'Kompetensi Pelaksana',
        'perilaku_pelaksana' => 'Perilaku Pelaksana / Etika',
        'sarana_prasarana' => 'Sarana & Prasarana Loket',
        'penanganan_pengaduan' => 'Penanganan Pengaduan',
    ];

    public const STATUS_LABELS = [
        'baru' => 'Baru Masuk',
        'diproses' => 'Sedang Diproses',
        'selesai' => 'Selesai / Ditanggapi',
        'ditutup' => 'Ditutup',
    ];

    public const KANAL_LABELS = [
        'web' => 'Portal Simpel Web',
        'whatsapp' => 'WhatsApp Layanan',
        'qr' => 'Scan QR Loket',
        'kotak_saran' => 'Kotak Saran Fisik',
        'telepon' => 'Telepon Kantor',
        'email' => 'Email Resmi',
        'tatap_muka' => 'Tatap Muka / Loket',
    ];

    protected $fillable = [
        'nomor_pengaduan',
        'permohonan_id',
        'nama_pengadu',
        'no_hp',
        'email',
        'anonim',
        'kanal',
        'kategori',
        'isi',
        'lampiran_path',
        'status',
        'ditangani_oleh',
        'tanggapan',
        'ditanggapi_at',
        'target_tanggapan_at',
    ];

    protected $casts = [
        'anonim' => 'boolean',
        'ditanggapi_at' => 'datetime',
        'target_tanggapan_at' => 'datetime',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class, 'permohonan_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditangani_oleh');
    }

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(TindakLanjut::class, 'pengaduan_id');
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI_LABELS[$this->kategori] ?? ucfirst($this->kategori);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function getKanalLabelAttribute(): string
    {
        return self::KANAL_LABELS[$this->kanal] ?? ucfirst($this->kanal);
    }

    public static function generateNomorPengaduan(): string
    {
        $prefix = 'PGD-' . date('Ym') . '-';
        $latest = static::where('nomor_pengaduan', 'LIKE', $prefix . '%')
            ->orderBy('id', 'desc')
            ->first();

        if ($latest && preg_match('/-(\d{4})$/', $latest->nomor_pengaduan, $matches)) {
            $nextSeq = (int) $matches[1] + 1;
        } else {
            $nextSeq = 1;
        }

        return $prefix . str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
