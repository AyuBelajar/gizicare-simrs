<div>
    <x-header title="Rekap Porsi" subtitle="Produksi dapur per waktu makan, dihitung dari order diet yang berlaku" separator>
        <x-slot:actions>
            <x-button label="Unduh PDF" icon="o-printer" wire:click="unduhPdf" class="btn-primary" spinner="unduhPdf" />
        </x-slot:actions>
    </x-header>

    <x-card shadow class="mb-4">
        <div class="grid md:grid-cols-3 gap-3 items-end">
            <x-datetime label="Tanggal" wire:model.live="tanggal" />
            <x-select label="Waktu makan" wire:model.live="id_waktu" :options="$opsiWaktu" />
            <div class="flex flex-wrap gap-2 pb-2">
                <x-badge :value="'Siklus hari ke-' . $hariKe" class="badge-info" />
                <x-badge :value="$totalPorsi . ' porsi'" class="badge-primary" />
                @if ($totalGanti)
                    <x-badge :value="$totalGanti . ' perlu lauk pengganti'" class="badge-error" />
                @endif
            </div>
        </div>
    </x-card>

    <div class="grid gap-6">
        {{-- 1. Total produksi --}}
        <x-card title="Total produksi" subtitle="Jenis diet × bentuk makanan yang perlu dimasak" shadow separator>
            @if ($produksi->isEmpty())
                <div class="py-6 text-center opacity-60">Belum ada order diet yang berlaku pada tanggal ini.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Jenis diet</th>
                                <th>Bentuk</th>
                                <th>Menu {{ $namaWaktu }}</th>
                                <th class="text-right">Porsi</th>
                                <th>Lauk pengganti</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($produksi as $r)
                                <tr wire:key="prod-{{ $r['id_diet'] }}-{{ $r['bentuk'] }}">
                                    <td><span class="font-medium">{{ $r['kode_diet'] }}</span> <span class="opacity-70">{{ $r['diet'] }}</span></td>
                                    <td>{{ $r['bentuk'] }}</td>
                                    <td class="text-xs">{{ $r['menu'] ?? '— (belum ada di siklus menu)' }}</td>
                                    <td class="text-right font-bold">{{ $r['porsi'] }}</td>
                                    <td>
                                        @if ($r['ganti'])
                                            <x-badge :value="$r['ganti'] . ' baki'" class="badge-error badge-sm" />
                                            <div class="text-xs opacity-70 mt-1">{{ $r['pasien_ganti'] }}</div>
                                        @else
                                            <span class="opacity-40">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3">Total</th>
                                <th class="text-right">{{ $totalPorsi }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-card>

        {{-- 2. Per bangsal --}}
        <x-card title="Per bangsal" subtitle="Jumlah baki yang dikirim ke tiap bangsal" shadow separator>
            @forelse ($perBangsal as $namaBangsal => $baris)
                <div class="mb-5" wire:key="bangsal-{{ $loop->index }}">
                    <div class="font-semibold mb-1">
                        {{ $namaBangsal }} <span class="font-normal opacity-60">· {{ $baris->sum('porsi') }} porsi</span>
                    </div>
                    <table class="table table-xs">
                        <thead>
                            <tr><th>Jenis diet</th><th>Bentuk</th><th class="text-right">Porsi</th><th>Lauk pengganti</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($baris as $r)
                                <tr>
                                    <td>{{ $r['kode_diet'] }} — {{ $r['diet'] }}</td>
                                    <td>{{ $r['bentuk'] }}</td>
                                    <td class="text-right font-bold">{{ $r['porsi'] }}</td>
                                    <td class="text-xs">{{ $r['ganti'] ? $r['pasien_ganti'] : '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <div class="py-6 text-center opacity-60">Belum ada order diet yang berlaku pada tanggal ini.</div>
            @endforelse
        </x-card>

        {{-- 3. Status distribusi --}}
        <livewire:dapur.status-distribusi />
    </div>
</div>