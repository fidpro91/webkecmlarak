<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SimpelRole extends Model
{
    protected $table = 'roles';

    public const SIX_ROLES = [
        'admin' => [
            'nama' => 'Pengelola Sistem Simpel',
            'deskripsi' => 'Mengelola akun & peran, master layanan & persyaratan, desa, parameter pengaturan, hari libur, serta meninjau log audit; tidak memproses berkas.',
            'user_role_value' => 'admin_simpel',
        ],
        'camat' => [
            'nama' => 'Camat Mlarak',
            'deskripsi' => 'Menandatangani layanan yang memerlukan tanda tangan Camat serta memantau Dasbor Eksekutif kinerja SPP, pengaduan, dan IKM.',
            'user_role_value' => 'camat',
        ],
        'sekcam' => [
            'nama' => 'Sekretaris Kecamatan',
            'deskripsi' => 'Menandatangani layanan atas nama/bersama Camat serta memantau Dasbor Eksekutif kinerja pelayanan publik kecamatan.',
            'user_role_value' => 'sekcam',
        ],
        'kasi_pelayanan' => [
            'nama' => 'Kepala Seksi Pelayanan Masyarakat',
            'deskripsi' => 'Memaraf berkas layanan, mengawasi ketepatan waktu SLA SPP, menyusun jadwal petugas & pengganti, serta mengakses seluruh berkas dan laporan.',
            'user_role_value' => 'kasi_pelayanan',
        ],
        'petugas_loket' => [
            'nama' => 'Petugas Pelayanan (Staf Loket PATEN)',
            'deskripsi' => 'Memeriksa kelengkapan, memverifikasi dokumen, memberi nomor registrasi, memperbarui status berkas, dan menginput pengajuan dari loket; tidak mengubah master data.',
            'user_role_value' => 'petugas_loket',
        ],
        'pengelola_pengaduan' => [
            'nama' => 'Tim SKM & Pengelola Pengaduan',
            'deskripsi' => 'Mengelola tiket pengaduan multi-kanal, pencatatan hasil SKM per unsur, serta register rencana dan realisasi tindak lanjut SKM/FKP.',
            'user_role_value' => 'pengelola_pengaduan',
        ],
    ];

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }
}
