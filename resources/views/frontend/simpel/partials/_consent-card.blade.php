<div class="space-y-4">
    <div>
        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan untuk Petugas <span class="text-slate-400 font-normal">(Opsional)</span></label>
        <textarea name="catatan_pemohon" rows="2" maxlength="1000"
                  placeholder="Tuliskan keterangan tambahan bila diperlukan (mis. jadwal kehadiran di loket)..."
                  class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500"></textarea>
        <p x-show="fieldError('catatan_pemohon')" x-text="fieldError('catatan_pemohon')" class="text-rose-600 text-[11px] mt-1"></p>
    </div>

    <label class="flex items-start gap-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-200 cursor-pointer hover:bg-slate-100/70 transition">
        <input type="checkbox" name="setuju_data_pribadi" value="1" required
               class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
        <span class="text-xs text-slate-700 leading-relaxed">
            Saya menyatakan data dan berkas yang dikirim benar adanya serta menyetujui pemrosesan data pribadi oleh Pemerintah Kecamatan Mlarak untuk keperluan pelayanan administrasi sesuai peraturan perundang-undangan. Dokumen asli wajib dibawa saat verifikasi di loket.
        </span>
    </label>
    <p x-show="fieldError('setuju_data_pribadi')" x-text="fieldError('setuju_data_pribadi')" class="text-rose-600 text-[11px] -mt-2"></p>
</div>

