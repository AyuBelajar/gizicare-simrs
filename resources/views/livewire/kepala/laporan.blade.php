<div class="space-y-5">

    <div>
        <p class="text-xs text-slate-500">Laporan · dapat diakses Admin & Kepala Instalasi</p>
        <h1 class="text-2xl font-bold text-slate-900">Laporan</h1>
    </div>

    {{-- Filter periode & bangsal --}}
    <div class="bg-white border border-[#EFE6D5] rounded-2xl p-5 flex flex-wrap items-end gap-3">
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
        <p class="text-[11px] text-slate-400 ml-auto">Tabel diperbarui otomatis saat filter diubah.</p>
    </div>

    {{-- Pilihan jenis laporan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        @foreach ($daftarJenis as $kode => $info)
            <button type="button" wire:click="pilihJenis('{{ $kode }}')"
                class="text-left p-4 rounded-2xl border transition cursor-pointer
                    {{ $jenis === $kode ? 'border-[#7A2841] bg-[#FADCE4]' : 'border-[#EFE6D5] bg-white hover:bg-[#FBF5E8]' }}">
                <p class="text-sm font-bold text-slate-900">{{ $info[0] }}</p>
                <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">{{ $info[1] }}</p>
            </button>
        @endforeach
    </div>

    {{-- Pratinjau + tombol unduh --}}
    <div class="bg-white border border-[#EFE6D5] rounded-2xl overflow-hidden">
        <div class="p-5 pb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-sm text-slate-900">Pratinjau · {{ $data['judul'] }}</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">{{ $labelPeriode }}</p>
            </div>
            <div class="flex gap-2">
                <button type="button" wire:click="unduhPdf" wire:loading.attr="disabled"
                    class="text-xs font-semibold px-4 py-2.5 rounded-xl border border-[#EFE6D5] hover:bg-[#FBF5E8] cursor-pointer disabled:opacity-60">
                    Unduh PDF
                </button>
                <button type="button" wire:click="eksporExcel" wire:loading.attr="disabled"
                    class="text-xs font-semibold px-4 py-2.5 rounded-xl bg-[#4A2B40] text-white hover:opacity-95 cursor-pointer disabled:opacity-60">
                    Ekspor Excel
                </button>
            </div>
        </div>

        @if (empty($data['baris']))
            <p class="text-xs text-slate-400 text-center py-12">
                Tidak ada data pada periode ini. Coba ubah rentang tanggal atau pilih semua bangsal.
            </p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead>
                        <tr class="text-[11px] uppercase tracking-wide text-slate-500 bg-[#FBF5E8] border-y border-[#EFE6D5]">
                            @foreach ($data['kolom'] as $k)
                                <th class="py-3 px-5 font-bold whitespace-nowrap">{{ $k }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFE6D5]">
                        @foreach ($data['baris'] as $baris)
                            <tr>
                                @foreach ($baris as $sel)
                                    <td class="py-3 px-5 text-slate-700 whitespace-nowrap">{{ $sel }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-[11px] text-slate-400 px-5 py-3 border-t border-[#EFE6D5]">
                {{ count($data['baris']) }} baris
            </p>
        @endif
    </div>
</div>
