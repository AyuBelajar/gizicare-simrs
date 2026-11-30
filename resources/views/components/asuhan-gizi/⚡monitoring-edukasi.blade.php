<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    public $id_rawat;
    public $pasien;

    public function mount($id_rawat = null)
    {
        $idAktif = $id_rawat ?? session('pasien_gizi_aktif');

        if (!$idAktif) {
            $first = DB::table('rawat_inap')->first();
            $idAktif = $first ? $first->id_rawat : 1;
        }

        $this->id_rawat = (int) $idAktif;
        session(['pasien_gizi_aktif' => $this->id_rawat]);
        $this->muatPasien();
    }

    #[On('pasienDipilih')]
    public function gantiPasien(int $idRawat)
    {
        $this->id_rawat = $idRawat;
        session(['pasien_gizi_aktif' => $idRawat]);
        $this->muatPasien();
    }

    public function muatPasien()
    {
        $this->pasien = DB::table('rawat_inap')
            ->join('pasien', 'rawat_inap.id_pasien', '=', 'pasien.id_pasien')
            ->leftJoin('kamar', 'rawat_inap.id_kamar', '=', 'kamar.id_kamar')
            ->leftJoin('bangsal', 'kamar.id_bangsal', '=', 'bangsal.id_bangsal')
            ->where('rawat_inap.id_rawat', $this->id_rawat)
            ->select('rawat_inap.*', 'pasien.*', 'kamar.no_kamar', 'bangsal.nama_bangsal')
            ->first();
    }
};
?>

<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs text-slate-500">Asuhan Gizi · {{ $pasien->nama_pasien ?? 'Pasien' }} · {{ $pasien->nama_bangsal ?? '' }} {{ $pasien->no_kamar ?? '' }}</p>
            <h1 class="text-2xl font-bold text-slate-900">Monitoring & Edukasi</h1>
        </div>
        @livewire('pasien.header-pencarian', ['idRawatAktif' => $id_rawat], key('search-monitoring-'.$id_rawat))
    </div>

    <div class="bg-white border border-[#EFE6D5] rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-[#FADCE4] text-[#7A2841] font-bold flex items-center justify-center uppercase">
                {{ substr($pasien->nama_pasien ?? 'PS', 0, 2) }}
            </div>
            <div>
                <h2 class="font-bold text-base">{{ $pasien->nama_pasien ?? 'Pasien' }}</h2>
                <p class="text-xs text-slate-500">RM {{ $pasien->no_rm ?? '-' }} · {{ $pasien->nama_bangsal ?? '' }} {{ $pasien->no_kamar ?? '' }} · {{ $pasien->diagnosis_medis ?? '-' }}</p>
            </div>
        </div>
        <a href="/pasien/{{ $id_rawat }}" class="px-4 py-2 rounded-xl bg-[#F9EED7] text-amber-950 text-xs font-bold">Detail pasien</a>
    </div>

    @livewire('pasien.tab-asupan', ['idRawat' => (int) $id_rawat], key('sidebar-asupan-'.$id_rawat))
    @livewire('pasien.tab-edukasi', ['idRawat' => (int) $id_rawat], key('sidebar-edukasi-'.$id_rawat))
</div>