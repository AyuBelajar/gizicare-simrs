<div class="flex flex-wrap items-center gap-3 relative z-50">
    {{-- Kotak Pencarian Live Autocomplete --}}
    <div class="relative w-72 sm:w-80">
        <div class="flex items-center bg-white border border-[#EFE6D5] rounded-2xl px-3.5 py-2 shadow-2xs focus-within:border-[#4A2B40]">
            <svg class="w-4 h-4 text-slate-400 mr-2 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.5 10.5a7.5 7.5 0 0013.15 6.15z"/>
            </svg>
            <input type="text"
                wire:model.live.debounce.200ms="kataKunci"
                placeholder="Cari nama, No. RM, atau kamar..."
                autocomplete="off"
                class="w-full bg-transparent text-xs text-slate-800 placeholder-slate-400 focus:outline-none">
            @if($kataKunci !== '')
                <button type="button" wire:mousedown.prevent="$set('kataKunci', '')" class="text-slate-400 hover:text-slate-600 text-xs ml-1 cursor-pointer">✕</button>
            @endif
        </div>

        {{-- Hasil Pencarian Melayang --}}
        @if(strlen(trim($kataKunci)) >= 1)
            <div class="absolute right-0 left-0 mt-1.5 bg-white border border-[#EFE6D5] rounded-2xl shadow-xl z-[999] overflow-hidden max-h-72 overflow-y-auto">
                @forelse($hasilCari as $item)
                    <button type="button"
                        wire:key="cari-pasien-{{ $item->id_rawat }}"
                        wire:mousedown.prevent="pilihPasien({{ $item->id_rawat }})"
                        class="w-full text-left px-4 py-2.5 hover:bg-[#FBF5E8] border-b border-[#EFE6D5]/60 last:border-0 transition cursor-pointer flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900 truncate">{{ $item->nama_pasien }}</div>
                            <div class="text-[11px] text-slate-500">RM {{ $item->no_rm }}</div>
                        </div>
                        <span class="px-2 py-0.5 rounded-lg bg-[#F9EED7] text-amber-950 text-[10px] font-semibold shrink-0">
                            {{ $item->nama_bangsal ?? '' }} {{ $item->no_kamar ?? '-' }}
                        </span>
                    </button>
                @empty
                    <div class="px-4 py-3 text-xs text-slate-400 text-center">Pasien "{{ $kataKunci }}" tidak ditemukan.</div>
                @endforelse
            </div>
        @endif
    </div>

    {{-- Pill Tanggal Real-Time Otomatis --}}
    <div class="bg-white border border-[#EFE6D5] rounded-2xl px-4 py-2 flex items-center gap-2 text-xs font-semibold text-slate-700 shadow-2xs">
        <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
        <span>{{ $tanggalHariIni }}</span>
    </div>
</div>