@extends('layouts.simpel-admin')

@section('title', 'Master Template Notifikasi WhatsApp (WARA)')

@section('content')
@php
    $canEdit = Auth::user()->hasSimpelRole('admin', 'kasi_pelayanan');
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-900 text-[10px] font-extrabold uppercase">
                <i class="fa-brands fa-whatsapp"></i> Integrasi REST API WARA Ponorogo
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Master Template Notifikasi WhatsApp</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Kelola 3 template resmi notifikasi WA ke pemohon: <strong>Diterima/Selesai</strong> (statis tanpa variabel dinamis), <strong>Data Tidak Lengkap</strong>, dan <strong>Data Ditolak</strong> (otomatis di-merge dengan alasan verifikator).
            </p>
        </div>
        <a href="{{ route('simpel.admin.notifikasi.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-950 hover:bg-indigo-900 text-white text-xs font-extrabold shadow-sm transition self-start">
            <i class="fa-solid fa-satellite-dish text-amber-300"></i> Buka Tracker Pengiriman WA
        </a>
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
                <p class="font-bold"><i class="fa-solid fa-circle-xmark mr-1"></i> {{ session('error') }}</p>
            @endif
            @foreach($errors->all() as $err)
                <p>&bull; {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <!-- 3 Master Template Cards -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @foreach($templates as $tpl)
            @php
                $accent = match($tpl->kode) {
                    'diterima' => ['border' => 'border-emerald-200', 'badge' => 'bg-emerald-100 text-emerald-800', 'icon' => 'fa-circle-check text-emerald-600'],
                    'tidak_lengkap' => ['border' => 'border-amber-200', 'badge' => 'bg-amber-100 text-amber-800', 'icon' => 'fa-rotate-left text-amber-600'],
                    default => ['border' => 'border-rose-200', 'badge' => 'bg-rose-100 text-rose-800', 'icon' => 'fa-ban text-rose-600'],
                };
            @endphp
            <div class="bg-white rounded-3xl p-5 sm:p-6 border {{ $accent['border'] }} shadow-sm flex flex-col justify-between space-y-4">
                <form method="POST" action="{{ route('simpel.admin.template-wa.update', $tpl) }}" class="space-y-4 text-xs flex-1 flex flex-col">
                    @csrf
                    @method('PUT')

                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-extrabold uppercase {{ $accent['badge'] }}">
                                {{ $tpl->kode }}
                            </span>
                            <h2 class="font-extrabold text-slate-900 text-sm sm:text-base mt-1.5 flex items-center gap-1.5">
                                <i class="fa-solid {{ $accent['icon'] }}"></i>
                                <span>{{ $tpl->nama }}</span>
                            </h2>
                        </div>
                        <label class="inline-flex items-center gap-1 text-[11px] font-bold text-slate-700">
                            <input type="checkbox" name="aktif" value="1" {{ $tpl->aktif ? 'checked' : '' }} {{ !$canEdit ? 'disabled' : '' }} class="rounded border-slate-300 text-emerald-600">
                            <span>Aktif</span>
                        </label>
                    </div>

                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Judul Template</label>
                        <input type="text" name="nama" value="{{ old('nama', $tpl->nama) }}" {{ !$canEdit ? 'readonly' : '' }} required
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-semibold">
                    </div>

                    <div class="flex-1 flex flex-col">
                        <label class="block font-bold text-slate-700 mb-1">Isi Pesan WhatsApp</label>
                        <textarea name="isi_template" rows="6" {{ !$canEdit ? 'readonly' : '' }} required
                                  class="w-full flex-1 rounded-2xl border-slate-200 text-xs p-3 leading-relaxed">{{ old('isi_template', $tpl->isi_template) }}</textarea>
                    </div>

                    @if($tpl->kode === 'diterima')
                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-900">
                            <strong><i class="fa-solid fa-lock mr-1"></i> Teks Statis (Tanpa Variabel Dinamis):</strong>
                            Template <code>diterima</code> dikirimkan langsung apa adanya saat permohonan selesai diproses tanpa placeholder variabel.
                        </div>
                    @else
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900">
                            <strong><i class="fa-solid fa-code-merge mr-1"></i> Variabel Merge Alasan:</strong>
                            Gunakan tag <code class="font-mono font-extrabold bg-white px-1.5 py-0.5 rounded">{alasan}</code> untuk menyisipkan alasan yang diketik verifikator pada popup SweetAlert.
                        </div>
                    @endif

                    @if($canEdit)
                        <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-950 hover:bg-indigo-900 text-white font-extrabold text-xs cursor-pointer transition">
                            Simpan Template {{ strtoupper(str_replace('_', ' ', $tpl->kode)) }}
                        </button>
                    @endif
                </form>
            </div>
        @endforeach
    </div>

    <!-- Konfigurasi Koneksi REST API WARA Ponorogo & Uji Coba Kirim -->
    @if($canEdit)
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-base">Konfigurasi Endpoint WARA Ponorogo</h3>
                        <p class="text-xs text-slate-500">Endpoint: <code class="font-mono text-[11px] text-indigo-700">{{ $waraBaseUrl }}/api/v1/wara/send</code> (<code class="font-mono">purpose: "notification"</code>)</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $hasToken ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                        {{ $hasToken ? 'Token Aktif' : 'Token Belum Diisi' }}
                    </span>
                </div>

                <form method="POST" action="{{ route('simpel.admin.template-wa.gateway') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Base URL WARA API *</label>
                        <input type="url" name="wara_base_url" value="{{ $waraBaseUrl }}" required
                               placeholder="https://rakaca.ponorogo.go.id"
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Bearer Token WARA API ({{ $hasToken ? 'Kosongkan jika tidak ingin mengubah token' : 'Wajib diisi agar WA terkirim' }})</label>
                        <input type="password" name="wara_api_token" placeholder="Masukkan Bearer Token WARA..."
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs cursor-pointer">
                        Simpan Konfigurasi API
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <div>
                    <h3 class="font-extrabold text-slate-900 text-base">Uji Kirim Pesan WARA API</h3>
                    <p class="text-xs text-slate-500">Uji koneksi pengiriman ke nomor WhatsApp dan pantau hasilnya di menu Tracker.</p>
                </div>

                <form method="POST" action="{{ route('simpel.admin.template-wa.test') }}" class="space-y-3 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nomor WhatsApp Tujuan *</label>
                        <input type="text" name="to" required placeholder="Contoh: 085755555091 atau 6285755555091"
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Pesan Uji Coba *</label>
                        <textarea name="message" rows="2" required class="w-full rounded-xl border-slate-200 text-xs p-2.5">Halo, ini pesan uji coba integrasi SIMPEL Kecamatan Mlarak melalui layanan WARA Ponorogo.</textarea>
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs cursor-pointer inline-flex items-center gap-1.5">
                        <i class="fa-brands fa-whatsapp text-sm"></i> Kirim Pesan Uji Coba
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
