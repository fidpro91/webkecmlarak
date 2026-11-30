<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Seluruh role internal Aplikasi SIMPEL MLARAK (terpisah penuh dari admin/super_admin Website CMS).
     * 'admin_simpel' memetakan ke roles.kode = 'admin' (Pengelola Sistem Simpel).
     * 'verifikator_simpel' dipertahankan sebagai alias kompatibilitas untuk 'petugas_loket'.
     */
    public const SIMPEL_ROLES = [
        'admin_simpel',
        'camat',
        'sekcam',
        'kasi_pelayanan',
        'petugas_loket',
        'pengelola_pengaduan',
        'verifikator_simpel',
    ];

    /**
     * Konstanta kompatibilitas untuk pengecekan akses panel Simpel.
     */
    public const SIMPEL_VERIFIER_ROLES = self::SIMPEL_ROLES;

    protected $fillable = [
        'name',
        'nip',
        'jabatan',
        'username',
        'email',
        'no_hp',
        'password',
        'role',
        'role_id',
        'photo',
        'aktif',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'nip' => 'encrypted',
            'aktif' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->isDirty('role') && Schema::hasTable('roles') && Schema::hasColumn('users', 'role_id')) {
                $kode = $user->simpelRoleCode();
                if ($kode !== null) {
                    $roleModel = SimpelRole::where('kode', $kode)->first();
                    $user->role_id = $roleModel?->id;
                } else {
                    $user->role_id = null;
                }
            }
        });
    }

    public function simpelRole(): BelongsTo
    {
        return $this->belongsTo(SimpelRole::class, 'role_id');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function socialMediaAccounts(): HasMany
    {
        return $this->hasMany(SocialMediaAccount::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Admin Website CMS (terpisah dari Pengelola Sistem Simpel).
     */
    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'super_admin'], true);
    }

    /**
     * Apakah akun ini merupakan salah satu dari 6 peran internal SIMPEL MLARAK dan berstatus aktif.
     */
    public function isSimpelVerifier(): bool
    {
        if ($this->aktif === false) {
            return false;
        }

        return in_array($this->role, self::SIMPEL_ROLES, true);
    }

    /**
     * Mengembalikan kode standar 6 peran sesuai kamus data 6.4.1 Tabel roles:
     * admin | camat | sekcam | kasi_pelayanan | petugas_loket | pengelola_pengaduan
     */
    public function simpelRoleCode(): ?string
    {
        return match ($this->role) {
            'admin_simpel' => 'admin',
            'camat' => 'camat',
            'sekcam' => 'sekcam',
            'kasi_pelayanan' => 'kasi_pelayanan',
            'petugas_loket', 'verifikator_simpel' => 'petugas_loket',
            'pengelola_pengaduan' => 'pengelola_pengaduan',
            default => null,
        };
    }

    /**
     * Cek apakah pengguna memiliki salah satu dari kode role Simpel yang diminta.
     * Mendukung baik kode tabel roles ('admin') maupun nilai users.role ('admin_simpel').
     */
    public function hasSimpelRole(string ...$roles): bool
    {
        if (!$this->isSimpelVerifier()) {
            return false;
        }

        $canonical = $this->simpelRoleCode();
        foreach ($roles as $r) {
            $normalized = match ($r) {
                'admin_simpel' => 'admin',
                'verifikator_simpel' => 'petugas_loket',
                default => $r,
            };
            if ($canonical === $normalized) {
                return true;
            }
        }

        return false;
    }

    // =========================================================================
    // Helper Hak Akses Spesifik (RBAC Matriks Tabel 2 doc/rancangan-simple.docx)
    // =========================================================================

    /** Melihat antrean & detail berkas permohonan (Petugas, Kasi, Camat, Sekcam). */
    public function canViewPermohonan(): bool
    {
        return $this->hasSimpelRole('petugas_loket', 'kasi_pelayanan', 'camat', 'sekcam');
    }

    /** Memverifikasi dokumen persyaratan & input pengajuan loket (Petugas Loket & Kasi Pelayanan). */
    public function canVerifyLoketDocuments(): bool
    {
        return $this->hasSimpelRole('petugas_loket', 'kasi_pelayanan');
    }

    /** Memaraf berkas layanan (Khusus Kepala Seksi Pelayanan Masyarakat). */
    public function canParafKasi(): bool
    {
        return $this->hasSimpelRole('kasi_pelayanan');
    }

    /** Menandatangani layanan TTD Camat/Sekcam (Camat & Sekretaris Kecamatan). */
    public function canSignCamat(): bool
    {
        return $this->hasSimpelRole('camat', 'sekcam');
    }

    /** Mengakses Dasbor Eksekutif Pimpinan Modul F (Camat, Sekcam, Kasi Pelayanan). */
    public function canViewExecutiveDashboard(): bool
    {
        return $this->hasSimpelRole('camat', 'sekcam', 'kasi_pelayanan');
    }

    /** Melihat jadwal petugas loket. */
    public function canViewJadwal(): bool
    {
        return $this->hasSimpelRole('petugas_loket', 'kasi_pelayanan', 'camat', 'sekcam', 'admin');
    }

    /** Menyusun/menghapus jadwal petugas loket (Kasi Pelayanan & Pengelola Sistem). */
    public function canManageJadwal(): bool
    {
        return $this->hasSimpelRole('kasi_pelayanan', 'admin');
    }

    /** Melihat pengaduan, SKM, & tindak lanjut (Pengelola Pengaduan, Kasi, Camat, Sekcam, Petugas Loket). */
    public function canViewPengaduanAndSkm(): bool
    {
        return $this->hasSimpelRole('pengelola_pengaduan', 'kasi_pelayanan', 'camat', 'sekcam', 'petugas_loket');
    }

    /** Mengelola tanggapan pengaduan, input SKM, & tindak lanjut SKM/FKP. */
    public function canManagePengaduanAndSkm(): bool
    {
        return $this->hasSimpelRole('pengelola_pengaduan', 'kasi_pelayanan');
    }

    /** Mengelola sistem, akun, master layanan/syarat, parameter, & audit log (Pengelola Sistem Simpel). */
    public function canManageSystem(): bool
    {
        return $this->hasSimpelRole('admin');
    }

    /** Meninjau log audit sistem. */
    public function canViewAuditLog(): bool
    {
        return $this->hasSimpelRole('admin', 'kasi_pelayanan', 'camat', 'sekcam');
    }

    /** Mengakses Tracker Pengiriman WA & melihat Master Template WA. */
    public function canViewWaTracker(): bool
    {
        return $this->hasSimpelRole('admin', 'kasi_pelayanan', 'petugas_loket', 'camat', 'sekcam');
    }

    /** Nama route beranda default di panel /simpel-admin sesuai peran pengguna. */
    public function simpelHomeRoute(): string
    {
        return match ($this->simpelRoleCode()) {
            'admin' => 'simpel.admin.sistem.index',
            'camat', 'sekcam' => 'simpel.admin.eksekutif',
            'pengelola_pengaduan' => 'simpel.admin.pengaduan.index',
            default => 'simpel.admin.dashboard',
        };
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'super_admin' => 'Super Admin Website',
            'admin' => 'Admin Website',
            'admin_simpel' => 'Pengelola Sistem Simpel',
            'camat' => 'Camat Mlarak',
            'sekcam' => 'Sekretaris Kecamatan',
            'kasi_pelayanan' => 'Kasi Pelayanan Masyarakat',
            'petugas_loket' => 'Petugas Pelayanan Simpel',
            'pengelola_pengaduan' => 'Tim SKM & Pengelola Pengaduan',
            'verifikator_simpel' => 'Petugas Pelayanan Simpel',
            default => ucfirst(str_replace('_', ' ', (string) $this->role)),
        };
    }

    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo && Storage::disk('public')->exists($this->photo)) {
            return Storage::disk('public')->url($this->photo);
        }

        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=059669&color=ffffff';
    }
}
