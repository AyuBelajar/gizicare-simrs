<div class="p-2 lg:p-4 flex flex-col gap-6">
    <style>[x-cloak] { display: none !important; }</style>


    {{-- ============ HEADER ============ --}}
    <header class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
        <div>
            <span class="text-sm opacity-60">
                Dashboard{{ $daftarBangsal ? ' · Bangsal ' . $daftarBangsal : '' }}
            </span>
            <h1 class="text-3xl font-extrabold tracking-tight">{{ $sapaan }}</h1>
        </div>

        <div class="flex items-center gap-3">
            {{-- Pencarian pasien: hasil muncul langsung di bawah kotak --}}
            <div class="relative md:w-80" x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape="buka = false">
                <label class="input w-full">
                    <x-icon name="o-magnifying-glass" class="w-4 h-4 opacity-60" />
                    <input type="search" placeholder="Cari nama, No. RM, atau kamar…"
                           wire:model.live.debounce.300ms="cari" @focus="buka = true" @input="buka = true"
                           autocomplete="off" aria-label="Cari pasien rawat inap" />
                    <span wire:loading wire:target="cari" class="loading loading-spinner loading-xs opacity-60"></span>
                </label>

                @if (mb_strlen(trim($cari)) >= 2)
                    <div x-show="buka" x-cloak
                         class="absolute right-0 left-0 mt-2 z-30 bg-base-100 border border-base-300 rounded-box shadow-lg overflow-hidden">
                        @forelse ($hasilCari as $h)
                            <a href="{{ route('pasien.show', ['idRawat' => $h->id_rawat]) }}" wire:key="cari-{{ $h->id_rawat }}"
                               class="flex items-center gap-3 px-4 py-2.5 hover:bg-base-200 focus:bg-base-200 outline-none">
                                <span class="w-8 h-8 rounded-full bg-primary text-primary-content flex items-center justify-center text-xs font-bold shrink-0">
                                    {{ $h->pasien?->inisial }}
                                </span>
                                <span class="min-w-0">
                                    <span class="block font-semibold truncate">{{ $h->pasien?->nama_pasien }}</span>
                                    <span class="block text-xs opacity-70">{{ $h->pasien?->no_rm }} · {{ $h->kamar?->label }}</span>
                                </span>
                            </a>
                        @empty
                            <div class="px-4 py-4 text-sm opacity-70">
                                Tidak ada pasien aktif yang cocok dengan "{{ $cari }}".
                            </div>
                        @endforelse

                        <a href="{{ route('pasien.index') }}"
                           class="block px-4 py-2.5 text-sm font-semibold border-t border-base-300 hover:bg-base-200">
                            Buka daftar Pasien Rawat Inap
                        </a>
                    </div>
                @endif
            </div>
            <span class="hidden md:inline text-sm opacity-60 whitespace-nowrap">
                {{ now()->translatedFormat('D, j M Y') }}
            </span>
        </div>
    </header>

    {{-- ============ KARTU RINGKASAN ============ --}}
    <section aria-label="Ringkasan" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @php
            $kartu = [
                ['Pasien rawat inap aktif', $totalAktif,            "{$masukHariIni} masuk hari ini",                          'o-user-group',              'bg-accent text-accent-content'],
                ['Belum diskrining',        $belumSkrining->count(), 'Batas 1×24 jam sejak masuk',                             'o-clock',                   'bg-warning text-warning-content'],
                ['Risiko gizi tinggi',      $risikoTinggi,          "{$persenTinggi}% dari pasien aktif",                       'o-exclamation-triangle',    'bg-primary text-primary-content'],
                ['Order diet berubah',      $orderBerubah->count(), 'Hari ini',                                                'o-arrow-path',              'bg-secondary text-secondary-content'],
            ];
        @endphp

        @foreach ($kartu as [$judul, $angka, $ket, $ikon, $warna])
            <div class="bg-base-100 border border-base-300 rounded-box p-5">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold opacity-80">{{ $judul }}</span>
                    <span class="w-8 h-8 rounded-xl flex items-center justify-center {{ $warna }}">
                        <x-icon :name="$ikon" class="w-4 h-4" />
                    </span>
                </div>
                <div class="text-4xl font-extrabold mt-2">{{ $angka }}</div>
                <div class="text-xs mt-1 opacity-70">{{ $ket }}</div>
            </div>
        @endforeach
    </section>

    {{-- ============ BANNER PERINGATAN ============ --}}
    @if ($peringatan->isNotEmpty())
        <div role="alert" class="rounded-box bg-error/10 border border-error/30 p-4 flex flex-col md:flex-row md:items-center gap-3">
            <x-icon name="o-bell-alert" class="w-6 h-6 text-error shrink-0" />
            <div class="flex-1">
                <div class="font-bold">{{ $peringatan->count() }} peringatan perlu ditinjau</div>
                <div class="text-sm opacity-80">
                    {{ $peringatan->take(3)->map(fn ($p) => ($p->rawatInap?->pasien?->nama_pasien ? $p->rawatInap->pasien->nama_pasien . ': ' : '') . $p->pesan)->implode(' · ') }}
                    @if ($peringatan->count() > 3)
                        · dan {{ $peringatan->count() - 3 }} lainnya
                    @endif
                </div>
            </div>
            @php $pertama = $peringatan->first(); @endphp
            <x-button label="Tinjau" class="btn-error btn-sm"
                      :link="route('pasien.show', ['idRawat' => $pertama->id_rawat])" />
        </div>
    @endif

    {{-- ============ TO-DO + RISIKO ============ --}}
    <div class="grid lg:grid-cols-2 gap-6">

        {{-- ---- Belum diskrining ---- --}}
        <section class="bg-base-100 border border-base-300 rounded-box p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-bold flex items-center gap-2">
                    Belum diskrining
                    <span class="badge badge-warning font-bold">{{ $belumSkrining->count() }}</span>
                </h2>
                <a href="{{ route('pasien.index') }}" class="text-sm link link-hover">Lihat semua</a>
            </div>

            @forelse ($belumSkrining->take(5) as $r)
                <div class="flex items-center gap-3 py-2.5 border-t border-base-300 first:border-t-0" wire:key="belum-{{ $r->id_rawat }}">
                    <span class="w-10 h-10 rounded-full bg-primary text-primary-content flex items-center justify-center text-sm font-bold shrink-0">
                        {{ $r->pasien?->inisial }}
                    </span>
                    <div class="flex-1 min-w-0">
                        <a href="{{ route('pasien.show', ['idRawat' => $r->id_rawat]) }}" class="font-semibold link link-hover truncate block">
                            {{ $r->pasien?->nama_pasien }}
                        </a>
                        <div class="text-xs opacity-70">
                            {{ $r->kamar?->label }} · masuk {{ $r->tgl_masuk->translatedFormat('j M, H.i') }}
                            @php
                                $jam  = $r->jamSejakMasuk;
                                $lama = $jam >= 48 ? intdiv($jam, 24) . ' hari' : $jam . ' jam';
                            @endphp
                            @if ($jam >= \App\Livewire\Gizi\DashboardGizi::BATAS_SKRINING_JAM)
                                · <span class="text-error font-semibold">terlambat {{ $lama }}</span>
                            @elseif ($jam >= 1)
                                · {{ $lama }} lalu
                            @endif
                        </div>
                    </div>
                    <x-button label="Skrining" class="btn-neutral btn-sm"
                              :link="route('gizi.skrining', ['rawat' => $r->id_rawat])" />
                </div>
            @empty
                <div class="py-6 text-center text-sm opacity-60">Semua pasien aktif sudah diskrining.</div>
            @endforelse
        </section>

        {{-- ---- Re-skrining ---- --}}
        <section class="bg-base-100 border border-base-300 rounded-box p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-bold flex items-center gap-2">
                    Jadwal re-skrining hari ini
                    <span class="badge badge-secondary font-bold">{{ $reskrining->count() }}</span>
                </h2>
                <a href="{{ route('pasien.index') }}" class="text-sm link link-hover">Lihat semua</a>
            </div>

            @forelse ($reskrining->take(5) as $r)
                <div class="flex items-center gap-3 py-2.5 border-t border-base-300 first:border-t-0" wire:key="reskrining-{{ $r->id_rawat }}">
                    <span class="w-10 h-10 rounded-full bg-secondary text-secondary-content flex items-center justify-center text-sm font-bold shrink-0">
                        {{ $r->pasien?->inisial }}
                    </span>
                    <div class="flex-1 min-w-0">
                        <a href="{{ route('pasien.show', ['idRawat' => $r->id_rawat]) }}" class="font-semibold link link-hover truncate block">
                            {{ $r->pasien?->nama_pasien }}
                        </a>
                        <div class="text-xs opacity-70">
                            {{ $r->kamar?->label }}
                            · skrining terakhir {{ $r->tglSkrining?->translatedFormat('j M') }}
                            · {{ $r->skrining->instrumen }} {{ $r->skrining->skor }}
                            @if ($r->jadwalReskrining->lt(today()))
                                · <span class="text-error font-semibold">terlewat</span>
                            @endif
                        </div>
                    </div>
                    <x-button label="Re-skrining" class="btn-outline border-base-300 btn-sm"
                              :link="route('gizi.skrining', ['rawat' => $r->id_rawat])" />
                </div>
            @empty
                <div class="py-6 text-center text-sm opacity-60">Tidak ada jadwal re-skrining hari ini.</div>
            @endforelse
        </section>

        {{-- ---- Order diet berubah ---- --}}
        <section class="bg-base-100 border border-base-300 rounded-box p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-bold flex items-center gap-2">
                    Order diet berubah
                    <span class="badge badge-accent font-bold">{{ $orderBerubah->count() }}</span>
                </h2>
                <a href="{{ route('dapur.rekap') }}" class="text-sm link link-hover">Ke rekap dapur</a>
            </div>

            @forelse ($orderBerubah->take(5) as $riwayat)
                @php $ri = $riwayat->orderDiet?->rawatInap; @endphp
                <div class="flex items-center gap-3 py-2.5 border-t border-base-300 first:border-t-0" wire:key="riwayat-{{ $riwayat->id_riwayat }}">
                    <span class="w-10 h-10 rounded-full bg-accent text-accent-content flex items-center justify-center text-sm font-bold shrink-0">
                        {{ $ri?->pasien?->inisial }}
                    </span>
                    <div class="flex-1 min-w-0">
                        @if ($ri)
                            <a href="{{ route('pasien.show', ['idRawat' => $ri->id_rawat]) }}" class="font-semibold link link-hover truncate block">
                                {{ $ri->pasien?->nama_pasien }}
                            </a>
                        @endif
                        <div class="text-xs opacity-70">
                            {{ $ri?->kamar?->label }} · {{ \Illuminate\Support\Str::limit($riwayat->perubahan, 80) }}
                        </div>
                    </div>
                    <span class="text-xs opacity-60 whitespace-nowrap">{{ $riwayat->waktu->format('H.i') }}</span>
                </div>
            @empty
                <div class="py-6 text-center text-sm opacity-60">Belum ada perubahan order diet hari ini.</div>
            @endforelse
        </section>

        {{-- ---- Status risiko per bangsal ---- --}}
        <section class="bg-base-100 border border-base-300 rounded-box p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-lg font-bold">Status risiko gizi per bangsal</h2>
                <span class="text-sm opacity-60">{{ $totalAktif }} pasien</span>
            </div>

            {{-- Legenda --}}
            <div class="flex flex-wrap gap-4 text-xs mb-4">
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-error"></span>Risiko tinggi</span>
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-warning"></span>Risiko sedang</span>
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-success"></span>Risiko rendah</span>
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-base-300"></span>Belum diskrining</span>
            </div>

            @forelse ($risikoPerBangsal as $bangsal => $n)
                <div class="flex items-center gap-3 py-2">
                    <span class="w-28 text-sm font-semibold truncate">{{ preg_replace('/\s*\(.*\)/', '', $bangsal) }}</span>
                    <div class="flex-1 flex h-7 rounded-lg overflow-hidden text-xs font-bold">
                        @foreach (['tinggi' => 'bg-error text-error-content', 'sedang' => 'bg-warning text-warning-content', 'rendah' => 'bg-success text-success-content', 'belum' => 'bg-base-300'] as $kat => $warna)
                            @if ($n[$kat] > 0)
                                <div class="{{ $warna }} flex items-center justify-center"
                                     style="width: {{ $n[$kat] / $n['total'] * 100 }}%"
                                     title="{{ ucfirst($kat) }}: {{ $n[$kat] }}">
                                    {{ $n[$kat] }}
                                </div>
                            @endif
                        @endforeach
                    </div>
                    <span class="w-8 text-right text-sm font-bold">{{ $n['total'] }}</span>
                </div>
            @empty
                <div class="py-6 text-center text-sm opacity-60">Belum ada pasien rawat inap aktif.</div>
            @endforelse

            <div class="mt-4 pt-4 border-t border-base-300 flex items-center justify-between text-sm">
                <span><b>Rekap hari ini</b> · {{ $porsiHariIni }} order diet aktif dikirim ke dapur</span>
                <a href="{{ route('dapur.rekap') }}" class="link link-hover font-semibold">Lihat rekap</a>
            </div>
        </section>
    </div>
</div>