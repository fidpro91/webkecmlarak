@extends('layouts.simpel-admin')

@section('title', 'Jejak Audit Sistem Simpel')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Jejak Audit &amp; Akuntabilitas Petugas</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Mencatat setiap tindakan petugas, login, verifikasi berkas, perubahan status, dan pembukaan dokumen sesuai UU PDP No. 27/2022.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-mono font-bold">
                <i class="fa-solid fa-shield-halved text-emerald-400 mr-1"></i> Audit Trail Aktif
            </span>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('simpel.admin.audit.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <div>
                <label class="block font-bold text-slate-600 mb-1">Petugas / Pelaku</label>
                <select name="user_id" onchange="this.form.submit()" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 bg-slate-50">
                    <option value="semua">Semua Petugas</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1">Jenis Aksi</label>
                <select name="aksi" onchange="this.form.submit()" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 bg-slate-50">
                    <option value="semua">Semua Aksi</option>
                    @foreach($aksiList as $ak)
                        <option value="{{ $ak }}" {{ request('aksi') === $ak ? 'selected' : '' }}>{{ $ak }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1">Objek Tipe</label>
                <select name="objek_tipe" onchange="this.form.submit()" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 bg-slate-50">
                    <option value="semua">Semua Objek</option>
                    @foreach($objekTipeList as $ot)
                        <option value="{{ $ot }}" {{ request('objek_tipe') === $ot ? 'selected' : '' }}>{{ $ot }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1">Kata Kunci / IP</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari aksi / IP..."
                       class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 rounded-xl bg-indigo-950 text-white font-bold text-xs cursor-pointer hover:bg-indigo-900 transition">
                    Filter Log
                </button>
                <a href="{{ route('simpel.admin.audit.index') }}" class="py-2 px-3 rounded-xl bg-slate-100 text-slate-600 font-bold text-xs hover:bg-slate-200 transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-700 uppercase font-bold tracking-wider text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">Waktu &amp; IP</th>
                        <th class="py-3.5 px-4">Petugas / Pelaku</th>
                        <th class="py-3.5 px-4">Aksi</th>
                        <th class="py-3.5 px-4">Objek Terkait</th>
                        <th class="py-3.5 px-4">Detail Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-mono text-[11px]">
                    @forelse($logs as $log)
                        @php
                            $aksiColor = match($log->aksi) {
                                'login' => 'bg-emerald-100 text-emerald-800',
                                'logout' => 'bg-slate-100 text-slate-700',
                                'ubah_status' => 'bg-indigo-100 text-indigo-800 font-bold',
                                'verifikasi_dokumen' => 'bg-sky-100 text-sky-800',
                                'lihat_dokumen' => 'bg-amber-100 text-amber-800',
                                'input_loket' => 'bg-emerald-100 text-emerald-800 font-bold',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 font-sans">
                                <span class="font-bold text-slate-900 block">{{ $log->created_at->format('d/m/Y H:i:s') }}</span>
                                <span class="font-mono text-[10px] text-slate-400">{{ $log->ip_address ?: '127.0.0.1' }}</span>
                            </td>
                            <td class="py-3 px-4 font-sans">
                                <strong class="text-slate-800 block">{{ $log->user?->name ?? 'Sistem / Anonim' }}</strong>
                                <span class="text-[10px] text-slate-400">{{ $log->user?->role_label ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] uppercase font-bold {{ $aksiColor }}">
                                    {{ $log->aksi }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-slate-800 font-bold">{{ $log->objek_tipe }}</span>
                                @if($log->objek_id)
                                    <span class="text-slate-400">#{{ $log->objek_id }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 max-w-md truncate">
                                @if($log->data_sesudah || $log->data_sebelum)
                                    <details class="cursor-pointer">
                                        <summary class="text-indigo-600 hover:underline text-[10px] font-sans font-bold">
                                            Lihat JSON Payload
                                        </summary>
                                        <div class="mt-2 p-2 bg-slate-900 text-amber-300 rounded-xl text-[10px] overflow-x-auto whitespace-pre font-mono">
@if($log->data_sebelum)Sebelum: {{ json_encode($log->data_sebelum, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}
@endif
Sesudah: {{ json_encode($log->data_sesudah, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}
                                        </div>
                                    </details>
                                @else
                                    <span class="text-slate-400 font-sans">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-slate-400 font-sans">
                                Belum ada aktivitas audit yang terekam.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-4 py-3 border-t border-slate-100 font-sans">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
