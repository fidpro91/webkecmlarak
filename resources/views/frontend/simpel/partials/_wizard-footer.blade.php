<div class="fixed bottom-0 inset-x-0 z-30 bg-white/95 backdrop-blur-md border-t border-slate-200 shadow-[0_-6px_20px_rgba(15,23,42,0.06)]">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] sm:pb-3 flex items-center justify-between gap-3">
        <button type="button"
                x-show="step > 1"
                x-cloak
                @click="prevStep()"
                class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-bold transition cursor-pointer inline-flex items-center gap-1.5">
            <i class="fa-solid fa-arrow-left text-xs"></i> Sebelumnya
        </button>
        <a x-show="step === 1"
           href="{{ route('simpel.index') }}"
           class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-bold transition inline-flex items-center gap-1.5">
            Batal
        </a>

        <div class="text-[11px] text-slate-400 font-semibold hidden sm:block">
            Langkah <span x-text="step"></span> / <span x-text="totalSteps"></span>
        </div>

        <button type="button"
                x-show="step < totalSteps"
                @click="nextStep()"
                class="flex-1 sm:flex-initial px-6 py-2.5 rounded-xl bg-[#5c0c16] hover:bg-[#7a1220] text-white text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer inline-flex items-center justify-center gap-2">
            Lanjut <i class="fa-solid fa-arrow-right text-xs"></i>
        </button>

        <button type="button"
                x-show="step === totalSteps"
                x-cloak
                :disabled="submitting"
                @click="$refs.mainForm.requestSubmit()"
                class="flex-1 sm:flex-initial px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs sm:text-sm font-extrabold shadow-sm transition cursor-pointer inline-flex items-center justify-center gap-2">
            <i class="fa-solid fa-paper-plane"></i>
            <span x-text="submitting ? 'Mengirim...' : 'Kirim Pengajuan'"></span>
        </button>
    </div>
</div>

