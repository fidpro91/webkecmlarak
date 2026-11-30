@extends('layouts.simpel-admin')

@section('title', 'Jadwal & Status Petugas Loket')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Jadwal &amp; Status Petugas Loket (PATEN)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Kelola giliran petugas jaga, penunjukan petugas pengganti, kalender hari libur, dan jam pelayanan loket.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-900 border border-amber-200 text-xs font-bold">
                <i class="fa-solid fa-clock mr-1 text-amber-600"></i> {{ $jamKeterangan }}
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Petugas Loket Bertugas Hari Ini Widget -->
    <div class="bg-gradient-to-br from-indigo-950 via-slate-900 to-indigo-900 rounded-3xl p-5 sm:p-6 text-white shadow-md relative overflow-hidden">
        <div class="absolute -right-6 -bottom-6 w-36 h-36 bg-amber-400/10 rounded-full blur-2xl pointer-events-none"></div>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-5 relative z-10">
            <div class="flex items-start sm:items-center gap-4">
                <div class="w-14 h-14 rounded-2xl bg-amber-400 text-indigo-950 flex items-center justify-center text-2xl font-extrabold shadow-sm flex-shrink-0">
                    <i class="fa-solid fa-id-badge"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-400/20 text-amber-300 text-[10px] font-extrabold uppercase tracking-wider">
                            Petugas Jaga Hari Ini ({{ \Carbon\Carbon::today()->translatedFormat('l, d F Y') }})
                        </span>
                        @if($jadwalHariIni)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $jadwalHariIni->status === 'bertugas' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/30' : 'bg-rose-500/20 text-rose-300 border border-rose-400/30' }}">
                                {{ $jadwalHariIni->status_label }}
                            </span>
                        @endif
                    </div>
                    @if($jadwalHariIni)
                        <h2 class="text-xl sm:text-2xl font-extrabold mt-1 tracking-tight text-white">
                            {{ $jadwalHariIni->effective_officer->name }}
                        </h2>
                        <p class="text-xs text-indigo-200 mt-0.5">
                            Role: <span class="text-white font-semibold">{{ $jadwalHariIni->effective_officer->role_label }}</span>
                            • Jam: <span class="font-mono text-amber-300">{{ substr($jadwalHariIni->jam_mulai, 0, 5) }} - {{ substr($jadwalHariIni->jam_selesai, 0, 5) }} WIB</span>
                            @if($jadwalHariIni->status !== 'bertugas' && $jadwalHariIni->pengganti)
                                • <span class="text-amber-300 font-bold">(Menggantikan: {{ $jadwalHariIni->user->name }})</span>
                            @endif
                        </p>
                    @else
                        <h2 class="text-lg font-bold mt-1 text-slate-300">Belum ada petugas loket yang dijadwalkan hari ini.</h2>
                        <p class="text-xs text-indigo-200">Silakan tambahkan jadwal petugas loket di bawah.</p>
                    @endif
                </div>
            </div>

            @if($jadwalHariIni && (Auth::user()->canManageJadwal() || $jadwalHariIni->user_id === Auth::id()))
                <div class="bg-white/10 rounded-2xl p-3 border border-white/10 self-start md:self-auto flex items-center gap-3">
                    <form method="POST" action="{{ route('simpel.admin.jadwal.status', $jadwalHariIni) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <select name="status" class="py-1.5 px-3 text-xs rounded-xl bg-slate-900 text-white border-white/20 font-bold">
                            <option value="bertugas" {{ $jadwalHariIni->status === 'bertugas' ? 'selected' : '' }}>Bertugas</option>
                            <option value="berhalangan" {{ $jadwalHariIni->status === 'berhalangan' ? 'selected' : '' }}>Berhalangan</option>
                            <option value="tugas_luar" {{ $jadwalHariIni->status === 'tugas_luar' ? 'selected' : '' }}>Tugas Luar</option>
                            <option value="cuti" {{ $jadwalHariIni->status === 'cuti' ? 'selected' : '' }}>Cuti</option>
                        </select>
                        <select name="pengganti_user_id" class="py-1.5 px-3 text-xs rounded-xl bg-slate-900 text-white border-white/20 font-bold">
                            <option value="">-- Pilih Pengganti --</option>
                            @foreach($petugasUsers as $u)
                                @if($u->id !== $jadwalHariIni->user_id)
                                    <option value="{{ $u->id }}" {{ $jadwalHariIni->pengganti_user_id === $u->id ? 'selected' : '' }}>
                                        Pengganti: {{ $u->name }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-indigo-950 text-xs font-extrabold cursor-pointer transition">
                            Ubah Status
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Grid: Form Tambah & Kalender Hari Libur -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Tambah Jadwal -->
        @if(Auth::user()->canManageJadwal())
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-800 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-calendar-plus"></i>
                </div>
                <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Tambah Jadwal Petugas</h3>
            </div>

            <form method="POST" action="{{ route('simpel.admin.jadwal.store') }}" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Pilih Petugas Loket</label>
                    <select name="user_id" required class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 focus:border-indigo-600 focus:ring-indigo-600">
                        <option value="">-- Pilih Petugas --</option>
                        @foreach($petugasUsers as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role_label }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tanggal</label>
                        <input type="date" name="tanggal" value="{{ date('Y-m-d') }}" required
                               class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 focus:border-indigo-600 focus:ring-indigo-600">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Peran Loket</label>
                        <select name="peran_loket" class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3">
                            <option value="utama">Utama</option>
                            <option value="pengganti">Pengganti</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jam Mulai</label>
                        <input type="time" name="jam_mulai" value="{{ $jamBuka }}" required
                               class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jam Selesai</label>
                        <input type="time" name="jam_selesai" value="{{ $jamTutup }}" required
                               class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Status Kehadiran</label>
                    <select name="status" class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3">
                        <option value="bertugas">Bertugas (Hadir)</option>
                        <option value="berhalangan">Berhalangan</option>
                        <option value="tugas_luar">Tugas Luar</option>
                        <option value="cuti">Cuti</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Petugas Pengganti (Bila berhalangan)</label>
                    <select name="pengganti_user_id" class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3">
                        <option value="">-- Tidak Ada / Kosong --</option>
                        @foreach($petugasUsers as $u)
                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Catatan</label>
                    <input type="text" name="catatan" placeholder="Mis. Loket PATEN Pagi"
                           class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3">
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-950 hover:bg-indigo-900 text-white font-extrabold text-xs shadow-sm transition cursor-pointer">
                    Simpan Jadwal Petugas
                </button>
            </form>
        </div>
        @endif

        <!-- Tabel Jadwal Petugas Bulan Berjalan -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm {{ Auth::user()->canManageJadwal() ? 'lg:col-span-2' : 'lg:col-span-3' }} space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-800 flex items-center justify-center font-bold text-sm">
                        <i class="fa-solid fa-list-timeline"></i>
                    </div>
                    <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Daftar Jadwal Petugas</h3>
                </div>

                <form method="GET" action="{{ route('simpel.admin.jadwal.index') }}" class="flex items-center gap-2">
                    <input type="month" name="bulan" value="{{ $bulan }}" onchange="this.form.submit()"
                           class="py-1.5 px-3 text-xs rounded-xl border-slate-200 font-bold bg-slate-50">
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-700 uppercase font-bold tracking-wider text-[11px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-3">Tanggal &amp; Jam</th>
                            <th class="py-3 px-3">Petugas Loket</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3">Pengganti</th>
                            <th class="py-3 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($jadwalList as $j)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-3">
                                    <span class="font-bold text-slate-900 block">{{ $j->tanggal->translatedFormat('d M Y') }}</span>
                                    <span class="font-mono text-[11px] text-slate-400">{{ substr($j->jam_mulai, 0, 5) }} - {{ substr($j->jam_selesai, 0, 5) }}</span>
                                </td>
                                <td class="py-3 px-3">
                                    <strong class="text-slate-800 block">{{ $j->user->name }}</strong>
                                    <span class="text-[10px] text-slate-400">{{ $j->catatan ?? '-' }}</span>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $j->status === 'bertugas' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $j->status_label }}
                                    </span>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="text-slate-700">{{ $j->pengganti?->name ?? '-' }}</span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    @if(Auth::user()->canManageJadwal())
                                        <form method="POST" action="{{ route('simpel.admin.jadwal.destroy', $j) }}" onsubmit="return confirm('Hapus jadwal petugas ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-800 p-1 cursor-pointer" title="Hapus Jadwal">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">
                                    Belum ada jadwal tersimpan pada bulan {{ $bulan }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if(Auth::user()->canManageJadwal())
    <!-- Section: Hari Libur Resmi & Pengaturan Jam Layanan -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Pengaturan Jam Loket -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-sliders"></i>
                </div>
                <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Pengaturan Jam Pelayanan Loket</h3>
            </div>

            <form method="POST" action="{{ route('simpel.admin.pengaturan-jam.store') }}" class="space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jam Buka Loket</label>
                        <input type="time" name="jam_buka_loket" value="{{ $jamBuka }}" required
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jam Tutup Loket</label>
                        <input type="time" name="jam_tutup_loket" value="{{ $jamTutup }}" required
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Keterangan Jam Layanan (Ditampilkan ke Warga)</label>
                    <textarea name="jam_layanan_keterangan" rows="3" required
                              class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">{{ $jamKeterangan }}</textarea>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs shadow-sm transition cursor-pointer">
                    Perbarui Jam Pelayanan
                </button>
            </form>
        </div>

        <!-- Daftar Hari Libur Resmi -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm lg:col-span-2 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-700 flex items-center justify-center font-bold text-sm">
                        <i class="fa-solid fa-calendar-xmark"></i>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Kalender Hari Libur Resmi</h3>
                        <p class="text-[11px] text-slate-400">Digunakan untuk menghitung batas waktu SLA layanan kerja</p>
                    </div>
                </div>

                <!-- Form Tambah Hari Libur Mini -->
                <form method="POST" action="{{ route('simpel.admin.hari-libur.store') }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input type="date" name="tanggal" required class="py-1.5 px-3 text-xs rounded-xl border-slate-200">
                    <input type="text" name="keterangan" placeholder="Nama hari libur..." required class="py-1.5 px-3 text-xs rounded-xl border-slate-200 sm:w-44">
                    <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer">
                        + Tambah
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto max-h-72 overflow-y-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-700 uppercase font-bold tracking-wider text-[11px] sticky top-0 border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3">Tanggal Libur</th>
                            <th class="py-2.5 px-3">Keterangan</th>
                            <th class="py-2.5 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($hariLiburList as $hl)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-2.5 px-3 font-mono font-bold text-slate-800">
                                    {{ $hl->tanggal->translatedFormat('d F Y') }}
                                </td>
                                <td class="py-2.5 px-3 text-slate-700">
                                    {{ $hl->keterangan }}
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    <form method="POST" action="{{ route('simpel.admin.hari-libur.destroy', $hl) }}" onsubmit="return confirm('Hapus hari libur ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-800 p-1 cursor-pointer">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 text-center text-slate-400">
                                    Belum ada hari libur tersimpan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
