@php
    $isWizard = $isWizard ?? true;
    $stepsCount = $stepsCount ?? 5;
@endphp
<header class="sticky top-0 z-30 bg-[#5c0c16]/95 text-white backdrop-blur-md border-b border-[#7a1220] shadow-sm">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('simpel.index') }}"
               class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition flex-shrink-0"
               title="Kembali ke Simpel">
                <i class="fa-solid fa-arrow-left text-sm"></i>
            </a>
            <div class="min-w-0">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-md bg-amber-400 text-slate-950 text-[10px] font-extrabold">{{ $kode }}</span>
                    <h1 class="font-extrabold text-sm sm:text-base tracking-tight truncate">{{ $judul }}</h1>
                </div>
                @if($isWizard)
                    <p class="text-[11px] text-rose-100/80 truncate">Langkah <span x-text="step"></span> dari {{ $stepsCount }} &bull; {{ $meta }}</p>
                @else
                    <p class="text-[11px] text-rose-100/80 truncate">{{ $meta }}</p>
                @endif
            </div>
        </div>

        <a href="{{ route('simpel.index', ['tab' => 'lacak']) }}"
           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition flex-shrink-0">
            <i class="fa-solid fa-magnifying-glass-location text-[11px]"></i>
            <span class="hidden sm:inline">Lacak Berkas</span>
        </a>
    </div>
</header>

