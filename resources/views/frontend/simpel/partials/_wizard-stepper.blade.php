@php
    $stepsCount = $stepsCount ?? 5;
    $gridClass = $stepsCount === 4 ? 'grid-cols-4' : 'grid-cols-5';
@endphp
<div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-slate-200/90 shadow-sm space-y-3">
    <div class="grid {{ $gridClass }} gap-1.5">
        <template x-for="item in wizardSteps" :key="item.no">
            <button type="button"
                    @click="goToStep(item.no)"
                    class="flex flex-col items-center text-center gap-1 group cursor-pointer focus:outline-none">
                <span :class="step === item.no
                        ? 'bg-[#5c0c16] text-amber-300 ring-4 ring-rose-100'
                        : (step > item.no ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500')"
                      class="w-8 h-8 rounded-full text-xs font-extrabold flex items-center justify-center transition-all">
                    <i x-show="step > item.no" class="fa-solid fa-check text-[11px]"></i>
                    <span x-show="step <= item.no" x-text="item.no"></span>
                </span>
                <span :class="step === item.no ? 'text-[#5c0c16] font-extrabold' : (step > item.no ? 'text-emerald-700 font-bold' : 'text-slate-400 font-medium')"
                      class="text-[10px] sm:text-[11px] leading-tight truncate max-w-full"
                      x-text="item.label"></span>
            </button>
        </template>
    </div>
    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
        <div class="h-full bg-gradient-to-r from-[#5c0c16] to-emerald-600 rounded-full transition-all duration-300"
             :style="'width: ' + ((step / totalSteps) * 100) + '%'"></div>
    </div>
</div>

