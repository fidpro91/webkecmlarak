@php
    $pengantarWajib = $pengantarWajib ?? false;
    $pengantarNote = $pengantarNote ?? ($pengantarWajib
        ? 'Wajib diisi sesuai Surat Pengantar dari Desa.'
        : 'Opsional — isi bila membawa surat pengantar dari desa.');
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">NIK Pemohon (16 Digit) *</label>
        <input type="text" name="nik" x-model="form.nik" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
               placeholder="3502xxxxxxxxxxxx"
               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono focus:border-emerald-500 focus:ring-emerald-500">
        <p x-show="fieldError('nik')" x-text="fieldError('nik')" class="text-rose-600 text-[11px] mt-1"></p>
    </div>

    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap Sesuai KTP *</label>
        <input type="text" name="nama" x-model="form.nama" maxlength="120" required
               placeholder="Nama lengkap sesuai KTP"
               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
        <p x-show="fieldError('nama')" x-text="fieldError('nama')" class="text-rose-600 text-[11px] mt-1"></p>
    </div>

    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor HP / WhatsApp Aktif *</label>
        <input type="tel" name="no_hp" x-model="form.no_hp" maxlength="20" required
               placeholder="0812xxxxxxxx"
               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
        <p x-show="fieldError('no_hp')" x-text="fieldError('no_hp')" class="text-rose-600 text-[11px] mt-1"></p>
    </div>

    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Email <span class="text-slate-400 font-normal">(Opsional)</span></label>
        <input type="email" name="email" x-model="form.email" maxlength="120"
               placeholder="nama@contoh.com"
               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
        <p x-show="fieldError('email')" x-text="fieldError('email')" class="text-rose-600 text-[11px] mt-1"></p>
    </div>

    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Desa / Kelurahan Domisili *</label>
        <select name="desa_pilihan" x-model="form.desa_pilihan" required
                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
            <option value="">-- Pilih Desa di Kecamatan Mlarak --</option>
            @foreach($villages as $village)
                <option value="{{ $village->id }}">Desa {{ $village->nama }}</option>
            @endforeach
            <option value="luar_mlarak">Luar Kecamatan Mlarak</option>
        </select>
        <p x-show="fieldError('desa_pilihan')" x-text="fieldError('desa_pilihan')" class="text-rose-600 text-[11px] mt-1"></p>
    </div>

    <div x-show="form.desa_pilihan === 'luar_mlarak'" x-cloak>
        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Desa / Kecamatan Asal *</label>
        <input type="text" name="desa_lain" x-model="form.desa_lain" maxlength="100"
               :required="form.desa_pilihan === 'luar_mlarak'"
               placeholder="Tuliskan desa & kecamatan domisili"
               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
        <p x-show="fieldError('desa_lain')" x-text="fieldError('desa_lain')" class="text-rose-600 text-[11px] mt-1"></p>
    </div>

    <div class="sm:col-span-2">
        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap (Jalan / Dukuh) *</label>
        <input type="text" name="alamat" x-model="form.alamat" maxlength="255" required
               placeholder="Dukuh / Nama Jalan / Nomor Rumah"
               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
        <p x-show="fieldError('alamat')" x-text="fieldError('alamat')" class="text-rose-600 text-[11px] mt-1"></p>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">RT</label>
            <input type="text" name="rt" x-model="form.rt" maxlength="3" inputmode="numeric" placeholder="001"
                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
        </div>
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">RW</label>
            <input type="text" name="rw" x-model="form.rw" maxlength="3" inputmode="numeric" placeholder="001"
                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
        </div>
    </div>

    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Hubungan Pemohon *</label>
        <select name="hubungan_pemohon" x-model="form.hubungan_pemohon" required
                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
            <option value="diri_sendiri">Diri Sendiri / Bersangkutan</option>
            <option value="keluarga">Anggota Keluarga</option>
            <option value="kuasa">Penerima Kuasa</option>
            <option value="perangkat_desa">Perangkat Desa</option>
        </select>
        <p x-show="fieldError('hubungan_pemohon')" x-text="fieldError('hubungan_pemohon')" class="text-rose-600 text-[11px] mt-1"></p>
    </div>
</div>

<!-- Surat Pengantar Desa -->
<div class="pt-3 border-t border-slate-100 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs font-extrabold text-slate-800">
            Surat Pengantar dari Desa
            @if($pengantarWajib)
                <span class="text-rose-600">*</span>
            @endif
        </p>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $pengantarWajib ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-600' }}">
            {{ $pengantarWajib ? 'Wajib' : 'Opsional' }}
        </span>
    </div>
    <p class="text-[11px] text-slate-500 -mt-1">{{ $pengantarNote }}</p>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div>
            <label class="block text-[11px] font-bold text-slate-700 mb-1">
                Desa Penerbit {{ $pengantarWajib ? '*' : '' }}
            </label>
            <select name="desa_pengantar_id" {{ $pengantarWajib ? 'required' : '' }}
                    class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 focus:border-emerald-500 focus:ring-emerald-500">
                <option value="">-- Pilih Desa --</option>
                @foreach($villages as $village)
                    <option value="{{ $village->id }}">Desa {{ $village->nama }}</option>
                @endforeach
            </select>
            <p x-show="fieldError('desa_pengantar_id')" x-text="fieldError('desa_pengantar_id')" class="text-rose-600 text-[11px] mt-1"></p>
        </div>
        <div>
            <label class="block text-[11px] font-bold text-slate-700 mb-1">
                Nomor Surat Pengantar {{ $pengantarWajib ? '*' : '' }}
            </label>
            <input type="text" name="no_surat_pengantar_desa" maxlength="60" {{ $pengantarWajib ? 'required' : '' }}
                   placeholder="Mis. 470/012/405.10/2026"
                   class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 focus:border-emerald-500 focus:ring-emerald-500">
            <p x-show="fieldError('no_surat_pengantar_desa')" x-text="fieldError('no_surat_pengantar_desa')" class="text-rose-600 text-[11px] mt-1"></p>
        </div>
        <div>
            <label class="block text-[11px] font-bold text-slate-700 mb-1">
                Tanggal Surat Pengantar {{ $pengantarWajib ? '*' : '' }}
            </label>
            <input type="date" name="tanggal_surat_pengantar" max="{{ date('Y-m-d') }}" {{ $pengantarWajib ? 'required' : '' }}
                   class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 focus:border-emerald-500 focus:ring-emerald-500">
            <p x-show="fieldError('tanggal_surat_pengantar')" x-text="fieldError('tanggal_surat_pengantar')" class="text-rose-600 text-[11px] mt-1"></p>
        </div>
    </div>
</div>

