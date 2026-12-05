<div>
    <x-header title="Cetak Etiket" subtitle="Label per baki: nama, kamar, diet, dan alergi" separator>
        <x-slot:actions>
            <x-button label="Generate PDF" icon="o-printer" wire:click="unduhPdf" class="btn-primary" spinner="unduhPdf" />
        </x-slot:actions>
    </x-header>

    <x-card shadow class="mb-4">
        <div class="grid md:grid-cols-3 gap-3">
            <x-datetime label="Tanggal" wire:model.live="tanggal" />
            <x-select label="Waktu makan" wire:model.live="id_waktu" :options="$opsiWaktu" />
            <x-select label="Bangsal" wire:model.live="id_bangsal" :options="$opsiBangsal" placeholder="Semua bangsal" />
        </div>
    </x-card>

    <div class="mb-3 text-sm">Pratinjau <b>{{ $etiket->count() }}</b> etiket</div>

    @if ($etiket->isEmpty())
        <x-card><div class="py-6 text-center opacity-60">Tidak ada pasien dengan order diet aktif untuk filter ini.</div></x-card>
    @else
        <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3">
            @foreach ($etiket as $i => $e)
                <div wire:key="etiket-{{ $i }}" class="rounded-box border-2 border-dashed border-base-300 bg-base-100 p-3 text-sm">
                    <div class="flex justify-between text-xs opacity-70">
                        <span>{{ $e['bangsal'] }} · Kamar {{ $e['kamar'] }}</span>
                        <span>{{ $e['waktu'] }} {{ $e['jam'] }}</span>
                    </div>
                    <div class="font-bold text-base mt-1">{{ $e['nama'] }}</div>
                    <div class="text-xs opacity-70">RM {{ $e['no_rm'] }} · Lahir {{ $e['tgl_lahir'] ?? '-' }}</div>

                    <div class="mt-2">
                        <b>Diet:</b> {{ $e['kode_diet'] }} — {{ $e['diet'] }} · {{ $e['bentuk'] }}
                    </div>
                    @if ($e['lauk_pengganti'])
                        <div class="mt-1"><x-badge :value="'Lauk pengganti (menu mengandung ' . $e['bentrok'] . ')'" class="badge-warning badge-sm" /></div>
                    @endif
                    @if ($e['catatan'])
                        <div class="text-xs"><b>Catatan:</b> {{ $e['catatan'] }}</div>
                    @endif

                    @if ($e['alergi'])
                        <div class="mt-2 rounded bg-error/15 text-error px-2 py-1 font-semibold">⚠ Alergi: {{ $e['alergi'] }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</div>