<div class="space-y-5">
    @if (session()->has('success'))
        <div class="p-4 rounded-2xl bg-emerald-100 border border-emerald-300 text-emerald-900 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    {{-- Banner Peringatan dari Orang 4 --}}
    @foreach($peringatan as $warn)
        <div class="p-4 rounded-2xl bg-[#FADCE4]/60 border border-rose-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-[#FADCE4] text-[#7A2841] flex items-center justify-center font-bold">⚠️</span>
                <div>
                    <div class="font-bold text-sm text-slate-900">{{ $warn->judul ?? 'Sisa makanan >50% tiga kali berturut-turut' }}</div>
                    <div class="text-xs text-slate-600">{{ $warn->pesan ?? 'Dari tabel peringatan · jenis: sisa_makanan · status: baru.' }}</div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Kiri: Tabel Sisa Makanan 7 Hari Terakhir (Comstock) --}}
        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-bold text-base text-slate-900">Sisa makanan 7 hari terakhir</h3>
                    <span class="text-xs text-slate-400">skor_sisa per waktu makan (Comstock)</span>
                </div>

                @if($sisaMakanan->isEmpty())
                    <div class="py-10 text-center text-xs text-slate-400 bg-[#FBF5E8] rounded-xl">
                        Belum ada data input sisa makanan dari bagian Produksi/Dapur.
                    </div>
                @else
                    @php
                        $tanggalUnik = $sisaMakanan->pluck('tanggal')->unique()->sort()->values();
                        $grouped = $sisaMakanan->groupBy('waktu_makan');
                    @endphp
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-center">
                            <thead>
                                <tr class="text-slate-400 border-b border-[#EFE6D5]">
                                    <th class="py-2 text-left font-bold">WAKTU</th>
                                    @foreach($tanggalUnik as $tgl)
                                        <th class="py-2 font-semibold">{{ \Carbon\Carbon::parse($tgl)->format('j/n') }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EFE6D5]/60">
                                @foreach(['Pagi', 'Siang', 'Malam'] as $waktu)
                                    <tr>
                                        <td class="py-3 text-left font-bold text-slate-800">{{ $waktu }}</td>
                                        @foreach($tanggalUnik as $tgl)
                                            @php
                                                $item = ($grouped[$waktu] ?? collect())->firstWhere('tanggal', $tgl);
                                                $persen = $item->persen_sisa ?? null;
                                                $badgeColor = $persen === null ? 'bg-slate-100 text-slate-400'
                                                    : ($persen <= 25 ? 'bg-[#D4EFFC] text-[#1E4E68]'
                                                    : ($persen <= 50 ? 'bg-[#F9EED7] text-amber-950' : 'bg-[#FADCE4] text-[#7A2841]'));
                                            @endphp
                                            <td class="py-3">
                                                <span class="px-2.5 py-1 rounded-full font-bold {{ $badgeColor }}">
                                                    {{ $persen !== null ? $persen.'%' : '-' }}
                                                </span>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Legenda Comstock --}}
            <div class="flex flex-wrap items-center gap-4 pt-4 mt-4 border-t border-[#EFE6D5] text-xs text-slate-600">
                <span class="flex items-center gap-1.5"><span class="px-2 py-0.5 rounded-full bg-[#D4EFFC] text-[#1E4E68] font-bold">≤25%</span> baik</span>
                <span class="flex items-center gap-1.5"><span class="px-2 py-0.5 rounded-full bg-[#F9EED7] text-amber-950 font-bold">26–50%</span> pantau</span>
                <span class="flex items-center gap-1.5"><span class="px-2 py-0.5 rounded-full bg-[#FADCE4] text-[#7A2841] font-bold">>50%</span> peringatan</span>
            </div>
        </div>

        {{-- Kanan: Monitoring Berat Badan & Asupan --}}
        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-6 space-y-5">
            <h3 class="font-bold text-base text-slate-900">Monitoring berat badan & asupan</h3>

            @php
                $bbAwal = $riwayatBb->first()->berat_badan ?? null;
                $bbTerakhir = $riwayatBb->last()->berat_badan ?? null;
                $selisihBb = ($bbAwal && $bbTerakhir) ? round($bbTerakhir - $bbAwal, 1) : 0;
            @endphp

            {{-- 3 Kartu Ringkasan --}}
            <div class="grid grid-cols-3 gap-3">
                <div class="rounded-2xl p-3.5 bg-indigo-100/80 text-indigo-950">
                    <div class="text-[11px] opacity-75">BB sekarang</div>
                    <div class="text-xl font-extrabold mt-0.5">{{ $bbTerakhir ? $bbTerakhir.' kg' : '—' }}</div>
                    <div class="text-[10px] opacity-75 mt-0.5">{{ $selisihBb != 0 ? ($selisihBb > 0 ? '+'.$selisihBb : $selisihBb).' kg' : 'Stabil' }}</div>
                </div>
                <div class="rounded-2xl p-3.5 bg-[#F9EED7] text-amber-950">
                    <div class="text-[11px] opacity-75">Target energi</div>
                    <div class="text-xl font-extrabold mt-0.5">{{ $asesmenTerakhir ? number_format($asesmenTerakhir->kebutuhan_energi, 0) : '—' }}</div>
                    <div class="text-[10px] opacity-75 mt-0.5">kkal / hari</div>
                </div>
                <div class="rounded-2xl p-3.5 bg-[#D4EFFC] text-[#1E4E68]">
                    <div class="text-[11px] opacity-75">Re-skrining</div>
                    <div class="text-xl font-extrabold mt-0.5">
                        {{ ($skriningTerakhir && $skriningTerakhir->jadwal_reskrining) ? \Carbon\Carbon::parse($skriningTerakhir->jadwal_reskrining)->format('d M') : '—' }}
                    </div>
                    <div class="text-[10px] opacity-75 mt-0.5">dari jadwal_reskrining</div>
                </div>
            </div>

            {{-- Tren Berat Badan (Horizontal Progress Bars seperti Mockup) --}}
            <div>
                <p class="text-xs font-bold text-slate-700 mb-2.5">Tren berat badan <span class="font-normal text-slate-400">(pengukuran_bb)</span></p>
                @if($riwayatBb->isEmpty())
                    <p class="text-xs text-slate-400 italic">Belum ada pengukuran berat badan.</p>
                @else
                    @php $maxBb = max($riwayatBb->max('berat_badan'), 1); @endphp
                    <div class="space-y-2">
                        @foreach($riwayatBb as $row)
                            @php $persenBar = min(100, max(30, round(($row->berat_badan / ($maxBb + 5)) * 100))); @endphp
                            <div class="flex items-center gap-3 text-xs">
                                <span class="w-10 text-slate-500 shrink-0">{{ \Carbon\Carbon::parse($row->tanggal)->format('j/n') }}</span>
                                <div class="flex-1 bg-[#FBF5E8] rounded-xl h-7 overflow-hidden">
                                    <div class="bg-indigo-200/90 h-full rounded-xl flex items-center justify-end pr-3 font-bold text-indigo-950"
                                         style="width: {{ $persenBar }}%">
                                        {{ $row->berat_badan }} kg
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Form Catat BB --}}
            <div class="pt-3 border-t border-[#EFE6D5] flex flex-wrap gap-3 items-end">
                <div class="flex-1 min-w-[110px]">
                    <label class="text-xs text-slate-600 block mb-1">Berat badan hari ini (kg)</label>
                    <input type="number" step="0.1" wire:model="berat_badan" placeholder="56.4" class="input input-bordered w-full rounded-xl border-[#EFE6D5] text-sm">
                </div>
                <div class="flex-1 min-w-[130px]">
                    <label class="text-xs text-slate-600 block mb-1">Tanggal</label>
                    <input type="date" wire:model="tanggal_bb" class="input input-bordered w-full rounded-xl border-[#EFE6D5] text-sm">
                </div>
                <button type="button" wire:click="simpanBb"
                    class="py-3 px-5 rounded-xl bg-[#4A2B40] text-white font-semibold text-sm hover:opacity-95 cursor-pointer">
                    + Catat BB
                </button>
            </div>
        </div>
    </div>
</div>