<?php

namespace App\Livewire\Pasien;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class HeaderPencarian extends Component
{
    public string $kataKunci = '';
    public int $idRawatAktif;

    public function mount(int $idRawatAktif): void
    {
        $this->idRawatAktif = $idRawatAktif;
    }

    public function pilihPasien(int $idRawat): void
    {
        $this->idRawatAktif = $idRawat;
        session(['pasien_gizi_aktif' => $idRawat]);
        $this->kataKunci = '';
        $this->dispatch('pasienDipilih', idRawat: $idRawat);
    }

    public function render()
    {
        $hasilCari = collect();

        if (strlen(trim($this->kataKunci)) >= 1) {
            $q = '%' . strtolower(trim($this->kataKunci)) . '%';
            $hasilCari = DB::table('rawat_inap')
                ->join('pasien', 'rawat_inap.id_pasien', '=', 'pasien.id_pasien')
                ->leftJoin('kamar', 'rawat_inap.id_kamar', '=', 'kamar.id_kamar')
                ->leftJoin('bangsal', 'kamar.id_bangsal', '=', 'bangsal.id_bangsal')
                ->where(function ($query) use ($q) {
                    $query->whereRaw('LOWER(pasien.nama_pasien) LIKE ?', [$q])
                          ->orWhereRaw('LOWER(pasien.no_rm) LIKE ?', [$q])
                          ->orWhereRaw('LOWER(kamar.no_kamar) LIKE ?', [$q])
                          ->orWhereRaw('LOWER(bangsal.nama_bangsal) LIKE ?', [$q]);
                })
                ->select(
                    'rawat_inap.id_rawat',
                    'pasien.nama_pasien',
                    'pasien.no_rm',
                    'kamar.no_kamar',
                    'bangsal.nama_bangsal'
                )
                ->orderBy('pasien.nama_pasien')
                ->limit(10)
                ->get();
        }

        return view('livewire.pasien.header-pencarian', [
            'hasilCari' => $hasilCari,
            'tanggalHariIni' => Carbon::now()->locale('id')->translatedFormat('D, d M Y'),
        ]);
    }
}