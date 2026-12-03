<?php

namespace App\Livewire\Kepala;

use App\Models\Bangsal;
use App\Support\IndikatorMutu;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * D1 Dashboard Ringkasan Kepala Instalasi Gizi. Milik Orang 4.
 *
 * Halaman ini tidak punya tabel sendiri — semuanya hasil query dari
 * bagian orang lain: skrining (Orang 3), sisa makanan (Orang 5),
 * edukasi (Orang 3), dan rawat inap (Orang 2).
 */
#[Layout('components.layouts.app')]
#[Title('Dashboard Ringkasan')]
class DashboardKepala extends Component
{
    #[Url]
    public string $dari = '';

    #[Url]
    public string $sampai = '';

    #[Url]
    public string $idBangsal = '';   // kosong = semua bangsal

    public function mount(): void
    {
        $this->dari = $this->dari ?: today()->startOfMonth()->toDateString();
        $this->sampai = $this->sampai ?: today()->toDateString();
    }

    /** Bulan ini, bulan lalu, atau 3 bulan terakhir. */
    public function pilihPeriode(string $kode): void
    {
        [$this->dari, $this->sampai] = match ($kode) {
            'bulan_lalu' => [
                today()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                today()->subMonthNoOverflow()->endOfMonth()->toDateString(),
            ],
            'tiga_bulan' => [
                today()->subMonthsNoOverflow(2)->startOfMonth()->toDateString(),
                today()->toDateString(),
            ],
            default => [
                today()->startOfMonth()->toDateString(),
                today()->toDateString(),
            ],
        };
    }

    #[Computed]
    public function mutu(): IndikatorMutu
    {
        return IndikatorMutu::periode($this->dari, $this->sampai, $this->idBangsal ? (int) $this->idBangsal : null);
    }

    public function render()
    {
        return view('livewire.kepala.dashboard-kepala', [
            'ringkasan' => $this->mutu->ringkasan(),
            'perMinggu' => $this->mutu->kepatuhanPerMinggu(),
            'sisaBangsal' => $this->mutu->sisaPerBangsal(),
            'tabel' => $this->mutu->perBangsal(),
            'opsiBangsal' => Bangsal::orderBy('nama_bangsal')->get(),
            'labelPeriode' => Carbon::parse($this->dari)->translatedFormat('d M Y')
                . ' – ' . Carbon::parse($this->sampai)->translatedFormat('d M Y'),
        ]);
    }
}
