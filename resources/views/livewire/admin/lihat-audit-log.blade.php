<div class="p-2 lg:p-4 flex flex-col gap-6">

    {{-- ============ HEADER ============ --}}
    <header class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
        <div>
            <span class="text-sm opacity-60">Pengaturan · dicatat otomatis oleh model observer</span>
            <h1 class="text-3xl font-extrabold tracking-tight">Audit Log</h1>
        </div>

        <div class="flex items-center gap-3">
            <x-input placeholder="Cari aktivitas…" icon="o-magnifying-glass"
                     wire:model.live.debounce.400ms="cari" clearable class="md:w-72" />
            <span class="hidden md:inline text-sm opacity-60 whitespace-nowrap">
                {{ now()->translatedFormat('D, j M Y') }}
            </span>
        </div>
    </header>

    {{-- ============ FILTER ============ --}}
    <section class="bg-base-100 border border-base-300 rounded-box p-5">
        <div class="grid md:grid-cols-[1fr_1fr_1fr_auto] gap-3 items-end">
            <x-select label="Pengguna" wire:model="pilihUser" :options="$opsiUser" placeholder="Semua pengguna" />
            <x-select label="Tabel" wire:model="pilihTabel" :options="$opsiTabel" placeholder="Semua tabel" />
            <x-datetime label="Tanggal" wire:model="pilihTanggal" />

            <div class="flex gap-2">
                <x-button label="Terapkan" icon="o-funnel" class="btn-neutral" wire:click="terapkan" spinner="terapkan" />
                <x-button label="Ekspor" icon="o-arrow-down-tray" class="btn-outline border-base-300"
                          wire:click="ekspor" spinner="ekspor" />
                <x-button icon="o-arrow-path" class="btn-ghost" wire:click="reset_filter" tooltip="Atur ulang filter" />
            </div>
        </div>
    </section>

    {{-- ============ TABEL AKTIVITAS ============ --}}
    <section class="bg-base-100 border border-base-300 rounded-box p-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-2 mb-4">
            <h2 class="text-lg font-bold">{{ $judul }} · {{ $logs->total() }} catatan</h2>
            <span class="text-sm opacity-60">Hanya bisa dilihat, tidak bisa diubah</span>
        </div>

        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Aksi</th>
                        <th>Tabel · id_record</th>
                        <th>data_before → data_after</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr wire:key="log-{{ $log->id_log }}">
                            <td class="whitespace-nowrap align-top">
                                {{ $log->created_at->format('H.i') }}
                                @unless ($log->created_at->isToday())
                                    <div class="text-xs opacity-60">{{ $log->created_at->translatedFormat('j M Y') }}</div>
                                @endunless
                            </td>

                            <td class="font-bold align-top whitespace-nowrap">
                                {{ $log->user?->name ?? 'Sistem' }}
                            </td>

                            <td class="align-top">
                                <span class="badge badge-soft {{ $warnaAksi[$log->aksi] ?? 'badge-ghost' }}">
                                    {{ $log->aksi }}
                                </span>
                            </td>

                            <td class="font-mono text-xs align-top whitespace-nowrap">
                                {{ $log->tabel_terkait }} #{{ $log->id_record }}
                            </td>

                            <td class="text-sm align-top">
                                @foreach ($this->rincian($log) as $r)
                                    <div class="leading-relaxed">
                                        @if ($r['kolom'])
                                            <span class="opacity-60">{{ $r['kolom'] }}</span>
                                        @endif

                                        @if ($r['sebelum'] !== null)
                                            <s class="opacity-60">{{ \Illuminate\Support\Str::limit($r['sebelum'], 40) }}</s> →
                                        @elseif ($r['kolom'])
                                            ·
                                        @endif

                                        <b>{{ \Illuminate\Support\Str::limit($r['sesudah'], 40) }}</b>
                                    </div>
                                @endforeach

                                @if ($log->aksi === 'Hapus')
                                    <div class="text-xs text-error mt-1">Data dihapus</div>
                                @endif
                            </td>

                            <td class="font-mono text-xs align-top">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-10 opacity-60">
                                Tidak ada aktivitas pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $logs->links() }}
        </div>
    </section>
</div>