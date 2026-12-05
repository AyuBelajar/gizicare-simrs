<div class="space-y-5">

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs text-slate-500">Kepala Instalasi Gizi · {{ $labelPeriode }}</p>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Ringkasan</h1>
        </div>

        <div class="flex flex-wrap items-end gap-2">
            <div>
                <label class="text-[11px] text-slate-500 block mb-1">Dari</label>
                <input type="date" wire:model.live="dari" class="input input-bordered input-sm rounded-xl border-[#EFE6D5] text-xs">
            </div>
            <div>
                <label class="text-[11px] text-slate-500 block mb-1">Sampai</label>
                <input type="date" wire:model.live="sampai" class="input input-bordered input-sm rounded-xl border-[#EFE6D5] text-xs">
            </div>
            <div>
                <label class="text-[11px] text-slate-500 block mb-1">Bangsal</label>
                <select wire:model.live="idBangsal" class="select select-bordered select-sm rounded-xl border-[#EFE6D5] text-xs">
                    <option value="">Semua bangsal</option>
                    @foreach ($opsiBangsal as $b)
                        <option value="{{ $b->id_bangsal }}">{{ $b->nama_bangsal }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" wire:click="pilihPeriode('bulan_ini')"
                class="text-xs font-semibold px-3 py-2 rounded-lg border border-[#EFE6D5] hover:bg-[#FBF5E8] cursor-pointer">Bulan ini</button>
            <button type="button" wire:click="pilihPeriode('bulan_lalu')"
                class="text-xs font-semibold px-3 py-2 rounded-lg border border-[#EFE6D5] hover:bg-[#FBF5E8] cursor-pointer">Bulan lalu</button>
        </div>
    </div>

    {{-- Empat kartu indikator --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-5">
            <p class="text-xs font-semibold text-slate-500">Pasien berisiko malnutrisi</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $ringkasan['persen_berisiko'] }}%</p>
            <p class="text-xs text-slate-500 mt-1">
                {{ $ringkasan['berisiko'] }} dari {{ $ringkasan['pasien'] }} pasien pada periode ini
            </p>
        </div>

        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-5">
            <p class="text-xs font-semibold text-slate-500">Kepatuhan skrining ≤24 jam</p>
            <p class="text-3xl font-bold mt-2 {{ $ringkasan['persen_kepatuhan'] >= \App\Support\IndikatorMutu::TARGET_KEPATUHAN ? 'text-emerald-700' : 'text-amber-700' }}">
                {{ $ringkasan['persen_kepatuhan'] }}%
            </p>
            <p class="text-xs text-slate-500 mt-1">
                {{ $ringkasan['skrining_patuh'] }} dari {{ $ringkasan['skrining_total'] }} pasien ·
                target ≥{{ \App\Support\IndikatorMutu::TARGET_KEPATUHAN }}%
            </p>
        </div>

        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-5">
            <p class="text-xs font-semibold text-slate-500">Rata-rata sisa makanan</p>
            @if ($ringkasan['rata_sisa'] === null)
                <p class="text-3xl font-bold text-slate-300 mt-2">–</p>
                <p class="text-xs text-slate-400 mt-1">Belum ada data sisa makanan</p>
            @else
                <p class="text-3xl font-bold mt-2 {{ $ringkasan['rata_sisa'] > \App\Support\IndikatorMutu::BATAS_SISA ? 'text-rose-700' : 'text-emerald-700' }}">
                    {{ $ringkasan['rata_sisa'] }}%
                </p>
                <p class="text-xs text-slate-500 mt-1">Batas standar ≤{{ \App\Support\IndikatorMutu::BATAS_SISA }}%</p>
            @endif
        </div>

        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-5">
            <p class="text-xs font-semibold text-slate-500">Edukasi sebelum pulang</p>
            <p class="text-3xl font-bold text-slate-900 mt-2">{{ $ringkasan['persen_edukasi'] }}%</p>
            <p class="text-xs text-slate-500 mt-1">
                {{ $ringkasan['pulang_diedukasi'] }} dari {{ $ringkasan['pulang'] }} pasien pulang
            </p>
        </div>
    </div>

    {{-- Dua grafik batang --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-5">
            <h2 class="font-bold text-sm text-slate-900">Kepatuhan skrining ≤24 jam per minggu</h2>
            @if ($perMinggu->isEmpty())
                <p class="text-xs text-slate-400 mt-6 text-center">Belum ada pasien masuk pada periode ini.</p>
            @else
                <div class="mt-4 h-56"
                     wire:key="grafik-kepatuhan-{{ $dari }}-{{ $sampai }}-{{ $idBangsal }}"
                     x-data="{
                         chart: null,
                         init() {
                             this.chart = new Chart(this.$refs.kanvas, {
                                 type: 'bar',
                                 data: {
                                     labels: @js($perMinggu->pluck('label')),
                                     datasets: [{
                                         label: 'Kepatuhan',
                                         data: @js($perMinggu->pluck('persen')),
                                         backgroundColor: @js($perMinggu->map(fn ($m) => $m['persen'] >= \App\Support\IndikatorMutu::TARGET_KEPATUHAN ? '#10b981' : '#7A2841')),
                                         borderRadius: 6,
                                         maxBarThickness: 56
                                     }]
                                 },
                                 options: {
                                     responsive: true,
                                     maintainAspectRatio: false,
                                     plugins: {
                                         legend: { display: false },
                                         tooltip: { callbacks: { label: (c) => c.parsed.y + '% patuh' } }
                                     },
                                     scales: {
                                         y: { beginAtZero: true, max: 100, ticks: { callback: (v) => v + '%' }, grid: { color: '#EFE6D5' } },
                                         x: { grid: { display: false } }
                                     }
                                 }
                             });
                         },
                         destroy() { this.chart?.destroy(); }
                     }">
                    <canvas x-ref="kanvas"></canvas>
                </div>
                <p class="text-[11px] text-slate-400 mt-4">Garis target instalasi: {{ \App\Support\IndikatorMutu::TARGET_KEPATUHAN }}%</p>
            @endif
        </div>

        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-5">
            <h2 class="font-bold text-sm text-slate-900">Rata-rata sisa makanan per bangsal</h2>
            @if ($sisaBangsal->isEmpty())
                <p class="text-xs text-slate-400 mt-6 text-center">Belum ada data sisa makanan pada periode ini.</p>
            @else
                <div class="mt-4 h-56"
                     wire:key="grafik-sisa-{{ $dari }}-{{ $sampai }}-{{ $idBangsal }}"
                     x-data="{
                         chart: null,
                         init() {
                             this.chart = new Chart(this.$refs.kanvas, {
                                 type: 'bar',
                                 data: {
                                     labels: @js($sisaBangsal->pluck('bangsal')),
                                     datasets: [{
                                         label: 'Rata-rata sisa',
                                         data: @js($sisaBangsal->pluck('rata')),
                                         backgroundColor: @js($sisaBangsal->map(fn ($s) => $s['lewat_batas'] ? '#e11d48' : '#10b981')),
                                         borderRadius: 6,
                                         maxBarThickness: 28
                                     }]
                                 },
                                 options: {
                                     indexAxis: 'y',
                                     responsive: true,
                                     maintainAspectRatio: false,
                                     plugins: {
                                         legend: { display: false },
                                         tooltip: { callbacks: { label: (c) => c.parsed.x + '% sisa' } }
                                     },
                                     scales: {
                                         x: { beginAtZero: true, max: 100, ticks: { callback: (v) => v + '%' }, grid: { color: '#EFE6D5' } },
                                         y: { grid: { display: false } }
                                     }
                                 }
                             });
                         },
                         destroy() { this.chart?.destroy(); }
                     }">
                    <canvas x-ref="kanvas"></canvas>
                </div>
                <p class="text-[11px] text-slate-400 mt-4">Merah = di atas batas {{ \App\Support\IndikatorMutu::BATAS_SISA }}%</p>
            @endif
        </div>
    </div>

    {{-- Tabel ringkasan per bangsal --}}
    <div class="bg-white border border-[#EFE6D5] rounded-2xl overflow-hidden">
        <div class="p-5 pb-3 flex items-center justify-between gap-3 flex-wrap">
            <h2 class="font-bold text-sm text-slate-900">Ringkasan per bangsal</h2>
            <a href="{{ route('laporan.index') }}" class="text-xs font-semibold text-[#7A2841] hover:underline">Buka laporan lengkap</a>
        </div>

        @if ($tabel->isEmpty())
            <p class="text-xs text-slate-400 text-center py-10">Belum ada pasien masuk pada periode ini.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead>
                        <tr class="text-[11px] uppercase tracking-wide text-slate-500 bg-[#FBF5E8] border-y border-[#EFE6D5]">
                            <th class="py-3 px-5 font-bold">Bangsal</th>
                            <th class="py-3 px-5 font-bold">Pasien</th>
                            <th class="py-3 px-5 font-bold">Berisiko</th>
                            <th class="py-3 px-5 font-bold">Skrining ≤24 jam</th>
                            <th class="py-3 px-5 font-bold">Sisa makanan</th>
                            <th class="py-3 px-5 font-bold">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFE6D5]">
                        @foreach ($tabel as $t)
                            <tr>
                                <td class="py-3 px-5 font-semibold text-slate-800">{{ $t['bangsal'] }}</td>
                                <td class="py-3 px-5 text-slate-600">{{ $t['pasien'] }}</td>
                                <td class="py-3 px-5 text-slate-600">{{ $t['berisiko'] }} <span class="text-slate-400">({{ $t['persen_berisiko'] }}%)</span></td>
                                <td class="py-3 px-5 text-slate-600">{{ $t['kepatuhan'] }}%</td>
                                <td class="py-3 px-5 text-slate-600">{{ $t['sisa'] === null ? '–' : $t['sisa'] . '%' }}</td>
                                <td class="py-3 px-5">
                                    @php $w = match ($t['status']) {
                                        'Baik' => 'bg-emerald-100 text-emerald-800',
                                        'Perlu evaluasi' => 'bg-rose-100 text-rose-800',
                                        default => 'bg-[#F9EED7] text-amber-950',
                                    }; @endphp
                                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $w }}">{{ $t['status'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
