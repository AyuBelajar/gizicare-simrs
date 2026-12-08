<?php

use App\Models\RawatInap;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Halaman A7 Order Diet (standalone, dari menu samping). Milik Orang 4.
 *
 * Halaman ini hanya kerangka: pemilihan pasien + kartu identitas.
 * Form dan riwayatnya memakai komponen yang sama dengan tab di Detail Pasien,
 * yaitu pasien.tab-order-diet, supaya logikanya tidak ditulis dua kali.
 */
new class extends Component
{
    public ?int $id_rawat = null;

    public function mount($id_rawat = null): void
    {
        $idAktif = $id_rawat
            ?? request()->query('rawat')
            ?? session('pasien_gizi_aktif')
            ?? RawatInap::aktif()->orderBy('id_rawat')->value('id_rawat');

        $this->id_rawat = $idAktif ? (int) $idAktif : null;

        if ($this->id_rawat) {
            session(['pasien_gizi_aktif' => $this->id_rawat]);
        }
    }

    #[On('pasienDipilih')]
    public function gantiPasien(int $idRawat): void
    {
        $this->id_rawat = $idRawat;
        session(['pasien_gizi_aktif' => $idRawat]);
        unset($this->rawat);
    }

    #[Computed]
    public function rawat()
    {
        return $this->id_rawat
            ? RawatInap::with(['pasien.alergi.alergen', 'kamar.bangsal'])->find($this->id_rawat)
            : null;
    }
};
?>

<div class="space-y-5">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs text-slate-500">
                Asuhan Gizi
                @if ($this->rawat)
                    · {{ $this->rawat->pasien->nama_pasien }}
                    · {{ $this->rawat->kamar?->bangsal?->nama_bangsal }} {{ $this->rawat->kamar?->no_kamar }}
                @endif
            </p>
            <h1 class="text-2xl font-bold text-slate-900">Order Diet</h1>
        </div>
        @if ($this->id_rawat)
            @livewire('pasien.header-pencarian', ['idRawatAktif' => $this->id_rawat], key('cari-order-diet-'.$this->id_rawat))
        @endif
    </div>

    @if (! $this->rawat)
        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-10 text-center">
            <p class="text-sm text-slate-500">Belum ada pasien rawat inap aktif untuk ditampilkan.</p>
            <p class="text-xs text-slate-400 mt-1">Pilih pasien lewat menu Pasien Rawat Inap.</p>
        </div>
    @else
        {{-- Kartu identitas pasien --}}
        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-[#FADCE4] text-[#7A2841] font-bold flex items-center justify-center uppercase">
                    {{ \Illuminate\Support\Str::of($this->rawat->pasien->nama_pasien)->substr(0, 2) }}
                </div>
                <div>
                    <h2 class="font-bold text-base">{{ $this->rawat->pasien->nama_pasien }}</h2>
                    <p class="text-xs text-slate-500">
                        {{ $this->rawat->pasien->no_rm }}
                        · {{ $this->rawat->kamar?->bangsal?->nama_bangsal }} {{ $this->rawat->kamar?->no_kamar }}
                        · Dx: {{ $this->rawat->diagnosis_medis ?? '-' }}
                    </p>
                </div>
            </div>

            {{-- Alergi wajib terlihat di halaman order diet --}}
            <div class="flex items-center gap-2 flex-wrap">
                @forelse ($this->rawat->pasien->alergi as $a)
                    <span class="px-3 py-1.5 rounded-full bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                        Alergi {{ $a->alergen?->nama_alergen }}
                    </span>
                @empty
                    <span class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-500 text-xs">Tidak ada alergi tercatat</span>
                @endforelse
            </div>
        </div>

        {{-- Form & riwayat: komponen yang sama dengan tab di Detail Pasien --}}
        @livewire('pasien.tab-order-diet', ['idRawat' => $this->id_rawat], key('order-diet-'.$this->id_rawat))
    @endif
</div>
