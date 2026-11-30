<div class="bg-white border border-[#EFE6D5] rounded-2xl p-6 space-y-5">
    @if (session()->has('success'))
        <div class="p-3.5 rounded-xl bg-emerald-100 text-emerald-900 text-xs font-medium">{{ session('success') }}</div>
    @endif

    <div class="flex items-center justify-between">
        <h3 class="font-bold text-base text-slate-900">Edukasi gizi</h3>
        @if($riwayatEdukasi->isEmpty())
            <span class="px-3 py-1 rounded-full bg-[#F9EED7] text-amber-950 text-xs font-bold">Belum lengkap</span>
        @else
            <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">✓ Sudah diedukasi</span>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        {{-- Kiri: Checklist Materi Edukasi Hari Ini --}}
        <div class="space-y-4">
            <p class="text-xs font-bold text-slate-700">Materi edukasi hari ini</p>

            <div class="space-y-2.5">
                @foreach([
                    'Diet terapi gizi sesuai kondisi di rumah',
                    'Pembatasan cairan, garam, dan gula sederhana',
                    'Pilihan sumber protein bernilai biologis tinggi',
                    'Tanda bahaya malnutrisi & kapan kontrol ulang'
                ] as $opsi)
                    <label class="flex items-center gap-3 cursor-pointer text-sm text-slate-800">
                        <input type="checkbox" wire:model="materi_pilihan" value="{{ $opsi }}"
                            class="checkbox checkbox-sm rounded-md border-[#EFE6D5] checked:bg-[#FADCE4] checked:border-[#7A2841]">
                        <span>{{ $opsi }}</span>
                    </label>
                @endforeach
            </div>

            <div>
                <input type="text" wire:model="materi_tambahan" placeholder="Materi tambahan khusus (opsional)..."
                    class="input input-bordered input-sm w-full rounded-xl border-[#EFE6D5] text-xs">
            </div>

            <div>
                <label class="text-xs text-slate-600 block mb-1">Tanggal</label>
                <input type="date" wire:model="tanggal_edukasi" class="input input-bordered w-full rounded-xl border-[#EFE6D5] text-sm">
            </div>
        </div>

        {{-- Kanan: Tabel Riwayat Edukasi (edukasi_gizi) --}}
        <div>
            <p class="text-xs font-bold text-slate-700 mb-3">Riwayat edukasi <span class="font-normal text-slate-400">(edukasi_gizi)</span></p>
            @if($riwayatEdukasi->isEmpty())
                <div class="p-6 rounded-2xl bg-[#FBF5E8] text-xs text-slate-400 text-center">
                    Belum ada riwayat edukasi tercatat untuk pasien ini.
                </div>
            @else
                <table class="w-full text-xs text-left">
                    <thead>
                        <tr class="text-slate-400 border-b border-[#EFE6D5]">
                            <th class="py-2 font-bold">TANGGAL</th>
                            <th class="py-2 font-bold">MATERI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFE6D5]/60">
                        @foreach($riwayatEdukasi as $edu)
                            <tr>
                                <td class="py-3 text-slate-500 whitespace-nowrap pr-3">{{ \Carbon\Carbon::parse($edu->tanggal)->format('d M') }}</td>
                                <td class="py-3 font-medium text-slate-800">{{ $edu->materi }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <div class="pt-4 border-t border-[#EFE6D5] flex flex-wrap items-center justify-between gap-3">
        <span class="text-xs text-slate-500">Edukasi wajib dicatat sebelum pasien pulang</span>
        <button type="button" wire:click="simpanEdukasi"
            class="py-2.5 px-6 rounded-xl bg-[#4A2B40] text-white font-semibold text-sm hover:opacity-95 cursor-pointer">
            💬 Simpan edukasi
        </button>
    </div>
</div>