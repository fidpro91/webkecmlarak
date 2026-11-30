@extends('layouts.simpel-admin')

@section('title', 'Administrasi Sistem Simpel (Modul G)')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-900 text-[10px] font-extrabold uppercase">
                Modul G &bull; Pengelola Sistem Simpel
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Administrasi Sistem, Master Data, &amp; 6 Peran</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Kelola akun &amp; 6 peran internal Simpel, master 7 layanan &amp; 41 persyaratan SPP, master 15 desa, parameter sistem, serta audit log. Sesuai pemisahan tugas, Pengelola Sistem tidak memproses berkas warga.
            </p>
        </div>
        <div class="flex items-center gap-2 self-start">
            <a href="{{ route('simpel.admin.jadwal.index') }}" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-50 shadow-sm">
                <i class="fa-solid fa-calendar-xmark text-rose-600 mr-1"></i> Hari Libur &amp; Jam
            </a>
            <a href="{{ route('simpel.admin.audit.index') }}" class="px-3.5 py-2 rounded-xl bg-indigo-950 text-white text-xs font-bold hover:bg-indigo-900 shadow-sm">
                <i class="fa-solid fa-shield-halved text-amber-300 mr-1"></i> Jejak Audit
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            @if(session('error'))
                <p class="font-bold">{{ session('error') }}</p>
            @endif
            @foreach($errors->all() as $err)
                <p>&bull; {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <!-- Navigation Tabs -->
    <div class="bg-white rounded-2xl p-2 border border-slate-200 shadow-sm flex flex-wrap gap-1.5 text-xs font-bold">
        @php
            $tabs = [
                'akun' => ['icon' => 'fa-users-gear', 'label' => 'Akun & 6 Peran (' . $simpelUsers->count() . ')'],
                'layanan' => ['icon' => 'fa-layer-group', 'label' => 'Master Layanan & Syarat (' . $layananList->count() . ')'],
                'desa' => ['icon' => 'fa-map-location-dot', 'label' => 'Master Desa (' . $villages->count() . ')'],
                'parameter' => ['icon' => 'fa-sliders', 'label' => 'Parameter Pengaturan (' . $pengaturanList->count() . ')'],
            ];
        @endphp
        @foreach($tabs as $key => $meta)
            <a href="{{ route('simpel.admin.sistem.index', ['tab' => $key]) }}"
               class="px-4 py-2 rounded-xl transition flex items-center gap-2 {{ $activeTab === $key ? 'bg-indigo-950 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                <i class="fa-solid {{ $meta['icon'] }}"></i>
                <span>{{ $meta['label'] }}</span>
            </a>
        @endforeach
    </div>

    <!-- TAB 1: AKUN & 6 PERAN -->
    @if($activeTab === 'akun')
        <!-- Matriks 6 Peran Tabel roles -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                <i class="fa-solid fa-id-card-clip text-indigo-600"></i> Matriks 6 Peran Pengguna Internal (Tabel <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">roles</code>)
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 text-xs">
                @foreach($roles as $r)
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="px-2 py-0.5 rounded bg-indigo-950 text-amber-300 font-mono text-[10px] font-extrabold">{{ $r->kode }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">{{ $r->users_count }} Akun</span>
                        </div>
                        <h3 class="font-extrabold text-slate-900 text-sm">{{ $r->nama }}</h3>
                        <p class="text-[11px] text-slate-500 leading-relaxed">{{ $r->deskripsi }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Form Tambah Akun Simpel -->
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <h3 class="font-extrabold text-slate-900 text-base">Tambah Akun Internal Simpel</h3>
                <form method="POST" action="{{ route('simpel.admin.sistem.akun.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Peran Sistem (6 Roles) *</label>
                        <select name="role" required class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-semibold">
                            <option value="petugas_loket">petugas_loket — Petugas Pelayanan (Loket)</option>
                            <option value="kasi_pelayanan">kasi_pelayanan — Kasi Pelayanan Masyarakat</option>
                            <option value="camat">camat — Camat Mlarak</option>
                            <option value="sekcam">sekcam — Sekretaris Kecamatan</option>
                            <option value="pengelola_pengaduan">pengelola_pengaduan — Tim SKM &amp; Pengaduan</option>
                            <option value="admin_simpel">admin — Pengelola Sistem Simpel</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" required placeholder="Nama beserta gelar" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Username Login *</label>
                            <input type="text" name="username" required placeholder="staf_paten" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">NIP (Terenkripsi)</label>
                            <input type="text" name="nip" placeholder="1985..." class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jabatan</label>
                        <input type="text" name="jabatan" placeholder="Staf Pelayanan Masyarakat" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Email *</label>
                            <input type="email" name="email" required placeholder="nama@mlarak.ponorogo.go.id" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">No. HP/WA</label>
                            <input type="text" name="no_hp" placeholder="0812..." class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kata Sandi Awal *</label>
                        <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-950 hover:bg-indigo-900 text-white font-extrabold text-xs cursor-pointer">
                        Simpan Akun Simpel
                    </button>
                </form>
            </div>

            <!-- Daftar Akun Internal Simpel -->
            <div class="lg:col-span-2 bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <h3 class="font-extrabold text-slate-900 text-base">Daftar Akun Petugas &amp; Pimpinan Simpel</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 text-slate-700 uppercase font-bold text-[10px] border-b border-slate-200">
                            <tr>
                                <th class="py-3 px-3">Nama &amp; Jabatan</th>
                                <th class="py-3 px-3">Login &amp; Kontak</th>
                                <th class="py-3 px-3">Peran (<code class="font-mono">roles</code>)</th>
                                <th class="py-3 px-3 text-center">Status</th>
                                <th class="py-3 px-3 text-center">Kelola</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($simpelUsers as $u)
                                <tr class="hover:bg-slate-50">
                                    <td class="py-3 px-3">
                                        <strong class="text-slate-900 block">{{ $u->name }}</strong>
                                        <span class="text-[11px] text-slate-500">{{ $u->jabatan ?? '-' }}</span>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="font-mono text-[11px] text-slate-800 block">{{ $u->username ?? '-' }}</span>
                                        <span class="text-[11px] text-slate-500">{{ $u->email }}</span>
                                        @if($u->last_login_at)
                                            <span class="block text-[10px] text-emerald-700">Login: {{ $u->last_login_at->format('d/m H:i') }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-900 font-mono text-[10px] font-bold">{{ $u->simpelRoleCode() }}</span>
                                        <span class="block text-[10px] text-slate-500 mt-0.5">{{ $u->role_label }}</span>
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $u->aktif !== false ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                            {{ $u->aktif !== false ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        <details class="relative inline-block text-left">
                                            <summary class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold cursor-pointer list-none">Edit</summary>
                                            <div class="absolute right-0 mt-2 w-72 bg-white rounded-2xl shadow-xl border border-slate-200 p-4 z-30 space-y-2.5">
                                                <form method="POST" action="{{ route('simpel.admin.sistem.akun.update', $u) }}" class="space-y-2">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="text" name="name" value="{{ $u->name }}" required class="w-full rounded-lg border-slate-200 text-xs py-1.5 px-2.5" placeholder="Nama">
                                                    <input type="text" name="username" value="{{ $u->username }}" class="w-full rounded-lg border-slate-200 text-xs py-1.5 px-2.5 font-mono" placeholder="Username">
                                                    <input type="email" name="email" value="{{ $u->email }}" required class="w-full rounded-lg border-slate-200 text-xs py-1.5 px-2.5" placeholder="Email">
                                                    <input type="text" name="jabatan" value="{{ $u->jabatan }}" class="w-full rounded-lg border-slate-200 text-xs py-1.5 px-2.5" placeholder="Jabatan">
                                                    <input type="text" name="nip" value="{{ $u->nip }}" class="w-full rounded-lg border-slate-200 text-xs py-1.5 px-2.5 font-mono" placeholder="NIP">
                                                    <input type="text" name="no_hp" value="{{ $u->no_hp }}" class="w-full rounded-lg border-slate-200 text-xs py-1.5 px-2.5 font-mono" placeholder="No. HP">
                                                    <select name="role" class="w-full rounded-lg border-slate-200 text-xs py-1.5 px-2.5 font-semibold">
                                                        @foreach(['petugas_loket' => 'Petugas Loket', 'kasi_pelayanan' => 'Kasi Pelayanan', 'camat' => 'Camat', 'sekcam' => 'Sekcam', 'pengelola_pengaduan' => 'Pengelola Pengaduan', 'admin_simpel' => 'Pengelola Sistem'] as $rk => $rl)
                                                            <option value="{{ $rk }}" {{ $u->role === $rk ? 'selected' : '' }}>{{ $rl }}</option>
                                                        @endforeach
                                                    </select>
                                                    <select name="aktif" class="w-full rounded-lg border-slate-200 text-xs py-1.5 px-2.5">
                                                        <option value="1" {{ $u->aktif !== false ? 'selected' : '' }}>Status: Aktif</option>
                                                        <option value="0" {{ $u->aktif === false ? 'selected' : '' }}>Status: Nonaktif</option>
                                                    </select>
                                                    <input type="password" name="password" placeholder="Password baru (opsional)" class="w-full rounded-lg border-slate-200 text-xs py-1.5 px-2.5">
                                                    <button type="submit" class="w-full py-1.5 rounded-lg bg-indigo-950 text-white font-bold text-xs cursor-pointer">Simpan Perubahan</button>
                                                </form>
                                            </div>
                                        </details>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <!-- TAB 2: MASTER 7 LAYANAN & PERSYARATAN -->
    @if($activeTab === 'layanan')
        <div class="space-y-4">
            @foreach($layananList as $lay)
                <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                    <form method="POST" action="{{ route('simpel.admin.sistem.layanan.update', $lay) }}" class="grid grid-cols-1 lg:grid-cols-12 gap-3 items-end text-xs pb-4 border-b border-slate-100">
                        @csrf
                        @method('PUT')
                        <div class="lg:col-span-4">
                            <span class="px-2 py-0.5 rounded bg-indigo-950 text-amber-300 font-mono text-[10px] font-extrabold">{{ $lay->kode }}</span>
                            <label class="font-bold text-slate-700 ml-1">Nama Layanan SPP</label>
                            <input type="text" name="nama" value="{{ $lay->nama }}" required class="mt-1 w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-bold">
                        </div>
                        <div class="lg:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1">SLA (Menit)</label>
                            <input type="number" name="standar_waktu_menit" value="{{ $lay->standar_waktu_menit }}" required class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                        </div>
                        <div class="lg:col-span-3">
                            <label class="block font-bold text-slate-700 mb-1">Keluaran Produk</label>
                            <input type="text" name="produk_layanan" value="{{ $lay->produk_layanan }}" required class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                        </div>
                        <div class="lg:col-span-3 flex flex-wrap items-center gap-3">
                            <label class="inline-flex items-center gap-1 font-semibold"><input type="checkbox" name="perlu_paraf_kasi" value="1" {{ $lay->perlu_paraf_kasi ? 'checked' : '' }}> Paraf Kasi</label>
                            <label class="inline-flex items-center gap-1 font-semibold"><input type="checkbox" name="perlu_ttd_camat" value="1" {{ $lay->perlu_ttd_camat ? 'checked' : '' }}> TTD Camat</label>
                            <label class="inline-flex items-center gap-1 font-bold text-emerald-700"><input type="checkbox" name="aktif" value="1" {{ $lay->aktif ? 'checked' : '' }}> Aktif</label>
                            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-indigo-950 text-white font-bold text-xs cursor-pointer ml-auto">Simpan</button>
                        </div>
                    </form>

                    <div class="space-y-2">
                        <h4 class="text-xs font-extrabold text-slate-700">Daftar Persyaratan ({{ $lay->persyaratan->count() }} butir):</h4>
                        <div class="divide-y divide-slate-100 text-xs">
                            @foreach($lay->persyaratan as $sy)
                                <form method="POST" action="{{ route('simpel.admin.sistem.persyaratan.update', $sy) }}" class="py-2 flex flex-wrap items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <span class="font-mono font-bold text-[11px] bg-slate-100 px-2 py-1 rounded w-20 text-center">{{ $sy->kode }}</span>
                                    <input type="text" name="nama" value="{{ $sy->nama }}" class="flex-1 min-w-[200px] rounded-lg border-slate-200 text-xs py-1 px-2.5">
                                    <input type="number" name="maks_ukuran_kb" value="{{ $sy->maks_ukuran_kb }}" class="w-24 rounded-lg border-slate-200 text-xs py-1 px-2 font-mono" title="Maks KB">
                                    <label class="inline-flex items-center gap-1 text-[11px]"><input type="checkbox" name="wajib" value="1" {{ $sy->wajib ? 'checked' : '' }}> Wajib</label>
                                    <label class="inline-flex items-center gap-1 text-[11px]"><input type="checkbox" name="perlu_asli_di_loket" value="1" {{ $sy->perlu_asli_di_loket ? 'checked' : '' }}> Asli</label>
                                    <label class="inline-flex items-center gap-1 text-[11px]"><input type="checkbox" name="aktif" value="1" {{ $sy->aktif ? 'checked' : '' }}> Aktif</label>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-[11px] font-bold cursor-pointer">Ubah</button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach

            <!-- Tambah Persyaratan Baru -->
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-3">
                <h3 class="font-extrabold text-slate-900 text-sm">Tambah Persyaratan Layanan Baru</h3>
                <form method="POST" action="{{ route('simpel.admin.sistem.persyaratan.store') }}" class="grid grid-cols-1 sm:grid-cols-6 gap-3 text-xs items-end">
                    @csrf
                    <div>
                        <label class="block font-bold mb-1">Layanan</label>
                        <select name="jenis_layanan_id" class="w-full rounded-xl border-slate-200 text-xs py-2 px-2.5">
                            @foreach($layananList as $l)
                                <option value="{{ $l->id }}">{{ $l->kode }} — {{ $l->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Kode Unik</label>
                        <input type="text" name="kode" required placeholder="Mis. SKTM-05" class="w-full rounded-xl border-slate-200 text-xs py-2 px-2.5 font-mono">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold mb-1">Nama Dokumen Persyaratan</label>
                        <input type="text" name="nama" required placeholder="Nama persyaratan..." class="w-full rounded-xl border-slate-200 text-xs py-2 px-2.5">
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Maks (KB)</label>
                        <input type="number" name="maks_ukuran_kb" value="2048" required class="w-full rounded-xl border-slate-200 text-xs py-2 px-2.5 font-mono">
                    </div>
                    <div class="flex items-center gap-3">
                        <label class="inline-flex items-center gap-1 font-semibold"><input type="checkbox" name="wajib" value="1" checked> Wajib</label>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-950 text-white font-bold cursor-pointer">+ Tambah</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- TAB 3: MASTER 15 DESA -->
    @if($activeTab === 'desa')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-3 h-fit">
                <h3 class="font-extrabold text-slate-900 text-sm">Tambah / Perbarui Master Desa</h3>
                <form method="POST" action="{{ route('simpel.admin.sistem.desa.store') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Desa *</label>
                        <input type="text" name="nama" required placeholder="Contoh: Desa Mlarak" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kepala Desa</label>
                        <input type="text" name="kepala_desa" placeholder="Nama Kepala Desa" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-950 text-white font-bold cursor-pointer">Simpan Desa</button>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm">
                <h3 class="font-extrabold text-slate-900 text-sm mb-3">Daftar Desa Wilayah Kecamatan Mlarak ({{ $villages->count() }} Desa)</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                    @foreach($villages as $v)
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                            <div>
                                <strong class="text-slate-900 block">{{ $v->nama }}</strong>
                                <span class="text-[11px] text-slate-500">Kepala Desa: {{ $v->kepala_desa ?? '-' }}</span>
                            </div>
                            <span class="font-mono text-[10px] text-slate-400">#{{ $v->id }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- TAB 4: PARAMETER PENGATURAN -->
    @if($activeTab === 'parameter')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-3 h-fit">
                <h3 class="font-extrabold text-slate-900 text-sm">Simpan Parameter Pengaturan</h3>
                <form method="POST" action="{{ route('simpel.admin.sistem.parameter.update') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Kunci Parameter *</label>
                        <input type="text" name="kunci" required placeholder="batas_usia_bayi_bulan" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nilai Parameter *</label>
                        <input type="text" name="nilai" required placeholder="12" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Keterangan</label>
                        <input type="text" name="keterangan" placeholder="Penjelasan fungsi parameter" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-950 text-white font-bold cursor-pointer">Simpan Parameter</button>
                </form>
            </div>

            <div class="lg:col-span-2 bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-3">
                <h3 class="font-extrabold text-slate-900 text-sm">Parameter Aktif Aplikasi Simpel (Tabel <code class="font-mono">pengaturan</code>)</h3>
                <div class="divide-y divide-slate-100 text-xs">
                    @foreach($pengaturanList as $p)
                        <form method="POST" action="{{ route('simpel.admin.sistem.parameter.update') }}" class="py-2.5 flex flex-wrap sm:flex-nowrap items-center gap-2">
                            @csrf
                            <input type="hidden" name="kunci" value="{{ $p->kunci }}">
                            <input type="hidden" name="keterangan" value="{{ $p->keterangan }}">
                            <div class="w-56 flex-shrink-0">
                                <span class="font-mono font-bold text-slate-900 block">{{ $p->kunci }}</span>
                                <span class="text-[10px] text-slate-400">{{ $p->keterangan }}</span>
                            </div>
                            <input type="text" name="nilai" value="{{ $p->nilai }}" class="flex-1 rounded-xl border-slate-200 text-xs py-1.5 px-3 font-mono">
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 text-white font-bold text-xs cursor-pointer">Simpan</button>
                        </form>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
