<?php

namespace App\Http\Controllers\SimpelAdmin;

use App\Http\Controllers\Controller;
use App\Models\JenisLayanan;
use App\Models\NotifikasiLog;
use App\Models\Pengaturan;
use App\Models\PersyaratanLayanan;
use App\Models\SimpelRole;
use App\Models\User;
use App\Models\Village;
use App\Services\SimpelAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SystemAdminController extends Controller
{
    public const ALLOWED_SIMPEL_USER_ROLES = [
        'admin_simpel',
        'camat',
        'sekcam',
        'kasi_pelayanan',
        'petugas_loket',
        'pengelola_pengaduan',
    ];

    public function index(Request $request): View
    {
        $activeTab = $request->input('tab', 'akun');

        $roles = SimpelRole::withCount('users')->orderBy('id')->get();
        $simpelUsers = User::with('simpelRole')
            ->whereIn('role', User::SIMPEL_ROLES)
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        $layananList = JenisLayanan::with(['persyaratan' => fn ($q) => $q->orderBy('urutan')])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $villages = Village::orderBy('nama')->get();
        $pengaturanList = Pengaturan::orderBy('kunci')->get();

        return view('simpel-admin.sistem.index', compact(
            'activeTab',
            'roles',
            'simpelUsers',
            'layananList',
            'villages',
            'pengaturanList'
        ));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nip' => ['nullable', 'string', 'max:30'],
            'jabatan' => ['nullable', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(self::ALLOWED_SIMPEL_USER_ROLES)],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $newUser = User::create([
            'name' => $validated['name'],
            'nip' => $validated['nip'] ?: null,
            'jabatan' => $validated['jabatan'] ?: null,
            'username' => $validated['username'],
            'email' => strtolower($validated['email']),
            'no_hp' => $validated['no_hp'] ?: null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'aktif' => true,
        ]);

        SimpelAuditService::log('tambah_akun_simpel', 'users', $newUser->id, null, [
            'name' => $newUser->name,
            'email' => $newUser->email,
            'role' => $newUser->simpelRoleCode(),
        ]);

        return redirect()->route('simpel.admin.sistem.index', ['tab' => 'akun'])
            ->with('success', "Akun {$newUser->name} ({$newUser->role_label}) berhasil ditambahkan.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        if (!in_array($user->role, User::SIMPEL_ROLES, true)) {
            abort(403, 'Akun Admin Website tidak dikelola melalui modul Administrasi Sistem Simpel.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'nip' => ['nullable', 'string', 'max:30'],
            'jabatan' => ['nullable', 'string', 'max:120'],
            'username' => ['nullable', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(self::ALLOWED_SIMPEL_USER_ROLES)],
            'password' => ['nullable', 'string', 'min:8'],
            'aktif' => ['required', 'boolean'],
        ]);

        if ($user->id === $request->user()->id && !$request->boolean('aktif')) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $sebelum = [
            'name' => $user->name,
            'role' => $user->simpelRoleCode(),
            'aktif' => $user->aktif,
        ];

        $updateData = [
            'name' => $validated['name'],
            'nip' => $validated['nip'] ?: null,
            'jabatan' => $validated['jabatan'] ?: null,
            'username' => $validated['username'] ?: $user->username,
            'email' => strtolower($validated['email']),
            'no_hp' => $validated['no_hp'] ?: null,
            'role' => $validated['role'],
            'aktif' => $request->boolean('aktif'),
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        SimpelAuditService::log('ubah_akun_simpel', 'users', $user->id, $sebelum, [
            'name' => $user->name,
            'role' => $user->simpelRoleCode(),
            'aktif' => $user->aktif,
        ]);

        return redirect()->route('simpel.admin.sistem.index', ['tab' => 'akun'])
            ->with('success', "Data akun {$user->name} berhasil diperbarui.");
    }

    public function updateLayanan(Request $request, JenisLayanan $layanan): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'standar_waktu_menit' => ['required', 'integer', 'min:1', 'max:43200'],
            'produk_layanan' => ['required', 'string', 'max:255'],
            'rujukan_spp' => ['nullable', 'string', 'max:200'],
            'perlu_paraf_kasi' => ['nullable', 'boolean'],
            'perlu_ttd_camat' => ['nullable', 'boolean'],
            'perlu_ttd_dukcapil' => ['nullable', 'boolean'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $sebelum = $layanan->only(['standar_waktu_menit', 'perlu_paraf_kasi', 'perlu_ttd_camat', 'perlu_ttd_dukcapil', 'aktif']);

        $layanan->update([
            'nama' => $validated['nama'],
            'standar_waktu_menit' => (int) $validated['standar_waktu_menit'],
            'produk_layanan' => $validated['produk_layanan'],
            'rujukan_spp' => $validated['rujukan_spp'] ?? null,
            'perlu_paraf_kasi' => $request->boolean('perlu_paraf_kasi'),
            'perlu_ttd_camat' => $request->boolean('perlu_ttd_camat'),
            'perlu_ttd_dukcapil' => $request->has('perlu_ttd_dukcapil') ? $request->boolean('perlu_ttd_dukcapil') : $layanan->perlu_ttd_dukcapil,
            'aktif' => $request->boolean('aktif'),
        ]);

        SimpelAuditService::log('ubah_master_layanan', 'jenis_layanan', $layanan->id, $sebelum, $layanan->only(['standar_waktu_menit', 'perlu_paraf_kasi', 'perlu_ttd_camat', 'perlu_ttd_dukcapil', 'aktif']));

        return redirect()->route('simpel.admin.sistem.index', ['tab' => 'layanan'])
            ->with('success', "Master layanan {$layanan->kode} berhasil diperbarui.");
    }

    public function storePersyaratan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_layanan_id' => ['required', 'exists:jenis_layanan,id'],
            'kode' => ['required', 'string', 'max:20', 'unique:persyaratan_layanan,kode'],
            'nama' => ['required', 'string', 'max:200'],
            'kelompok' => ['nullable', 'string', 'max:30'],
            'wajib' => ['nullable', 'boolean'],
            'perlu_asli_di_loket' => ['nullable', 'boolean'],
            'maks_ukuran_kb' => ['required', 'integer', 'min:256', 'max:10240'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'urutan' => ['nullable', 'integer', 'min:0'],
        ]);

        $syarat = PersyaratanLayanan::create([
            'jenis_layanan_id' => (int) $validated['jenis_layanan_id'],
            'kode' => strtoupper(trim($validated['kode'])),
            'nama' => $validated['nama'],
            'kelompok' => $validated['kelompok'] ?: 'umum',
            'tipe' => 'dokumen',
            'wajib' => $request->boolean('wajib'),
            'perlu_asli_di_loket' => $request->boolean('perlu_asli_di_loket'),
            'dasar' => 'spp',
            'format_file' => 'pdf,jpg,jpeg,png',
            'maks_ukuran_kb' => (int) $validated['maks_ukuran_kb'],
            'keterangan' => $validated['keterangan'] ?? null,
            'urutan' => (int) ($validated['urutan'] ?? 99),
            'aktif' => true,
        ]);

        SimpelAuditService::log('tambah_persyaratan', 'persyaratan_layanan', $syarat->id, null, $syarat->toArray());

        return redirect()->route('simpel.admin.sistem.index', ['tab' => 'layanan'])
            ->with('success', "Persyaratan {$syarat->kode} berhasil ditambahkan.");
    }

    public function updatePersyaratan(Request $request, PersyaratanLayanan $persyaratan): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:200'],
            'maks_ukuran_kb' => ['required', 'integer', 'min:256', 'max:10240'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'wajib' => ['nullable', 'boolean'],
            'perlu_asli_di_loket' => ['nullable', 'boolean'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $sebelum = $persyaratan->only(['nama', 'wajib', 'perlu_asli_di_loket', 'maks_ukuran_kb', 'aktif']);

        $persyaratan->update([
            'nama' => $validated['nama'],
            'maks_ukuran_kb' => (int) $validated['maks_ukuran_kb'],
            'keterangan' => $validated['keterangan'] ?? null,
            'wajib' => $request->boolean('wajib'),
            'perlu_asli_di_loket' => $request->boolean('perlu_asli_di_loket'),
            'aktif' => $request->boolean('aktif'),
        ]);

        SimpelAuditService::log('ubah_persyaratan', 'persyaratan_layanan', $persyaratan->id, $sebelum, $persyaratan->only(['nama', 'wajib', 'perlu_asli_di_loket', 'maks_ukuran_kb', 'aktif']));

        return redirect()->route('simpel.admin.sistem.index', ['tab' => 'layanan'])
            ->with('success', "Persyaratan {$persyaratan->kode} berhasil diperbarui.");
    }

    public function storeDesa(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kepala_desa' => ['nullable', 'string', 'max:120'],
        ]);

        $slug = Str::slug($validated['nama']);
        $village = Village::updateOrCreate(
            ['slug' => $slug],
            [
                'nama' => $validated['nama'],
                'kepala_desa' => $validated['kepala_desa'] ?? '-',
            ]
        );

        SimpelAuditService::log('simpan_master_desa', 'villages', $village->id, null, $validated);

        return redirect()->route('simpel.admin.sistem.index', ['tab' => 'desa'])
            ->with('success', "Master desa {$village->nama} berhasil disimpan.");
    }

    public function updateParameter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kunci' => ['required', 'string', 'max:60', 'alpha_dash'],
            'nilai' => ['required', 'string', 'max:500'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $sebelum = Pengaturan::find($validated['kunci'])?->toArray();
        Pengaturan::set($validated['kunci'], $validated['nilai'], $validated['keterangan'] ?? null);

        SimpelAuditService::log('ubah_parameter', 'pengaturan', null, $sebelum, $validated);

        return redirect()->route('simpel.admin.sistem.index', ['tab' => 'parameter'])
            ->with('success', "Parameter '{$validated['kunci']}' berhasil diperbarui.");
    }

    public function notifikasiLog(Request $request): View
    {
        $query = NotifikasiLog::with('permohonan');

        if ($request->filled('kanal') && $request->kanal !== 'semua') {
            $query->where('kanal', $request->kanal);
        }

        if ($request->filled('jenis') && $request->jenis !== 'semua') {
            $query->where('jenis', $request->jenis);
        }

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('tujuan', 'like', "%{$search}%")
                    ->orWhere('isi', 'like', "%{$search}%");
            });
        }

        $notifikasiList = $query->orderByDesc('id')->paginate(25)->withQueryString();

        return view('simpel-admin.notifikasi.index', compact('notifikasiList'));
    }
}
