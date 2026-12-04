<?php

namespace App\Livewire\Dapur;

use App\Models\Bangsal;
use App\Support\ProduksiDapur;
use App\Models\WaktuMakan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Mary\Traits\Toast;

#[Layout('components.layouts.app')]
#[Title('Cetak Etiket')]
class CetakEtiket extends Component
{
    use Toast;

    public $tanggal;
    public $id_waktu;
    public $id_bangsal = '';   // kosong = semua bangsal

    public function mount(): void
    {
        $this->tanggal = today()->toDateString();

        // Etiket dicetak untuk waktu makan BERIKUTNYA (jam 10.00 → Siang)
        $waktu = WaktuMakan::orderBy('jam')->get();
        $this->id_waktu = $waktu->first(fn ($w) => $w->jam >= now()->format('H:i'))?->id_waktu
            ?? $waktu->first()?->id_waktu;
    }

       /** Data satu etiket per baki (pasien yang punya order diet berlaku pada tanggal ini). */
    private function dataEtiket(): Collection
    {
        $waktu = WaktuMakan::find($this->id_waktu);
        $tanggal = Carbon::parse($this->tanggal)->format('d-m-Y');

        return ProduksiDapur::baki($this->tanggal, $this->id_waktu, $this->id_bangsal ?: null)
            ->map(fn ($b) => $b + [
                'waktu'   => $waktu?->nama_waktu,
                'jam'     => $waktu?->jam,
                'tanggal' => $tanggal,
            ]);
    }
    
    public function unduhPdf()
    {
        $etiket = $this->dataEtiket();

        if ($etiket->isEmpty()) {
            $this->warning('Tidak ada etiket untuk dicetak.');
            return;
        }

        $pdf = Pdf::loadView('pdf.etiket', ['etiket' => $etiket])->setPaper('a4');
        $namaFile = 'etiket-' . $this->tanggal . '-' . Str::slug($etiket->first()['waktu'] ?? 'makan') . '.pdf';

        return response()->streamDownload(fn () => print($pdf->output()), $namaFile);
    }

    public function render()
    {
        return view('livewire.dapur.cetak-etiket', [
            'etiket'      => $this->dataEtiket(),
            'opsiBangsal' => Bangsal::orderBy('nama_bangsal')->get()
                ->map(fn ($b) => ['id' => $b->id_bangsal, 'name' => $b->nama_bangsal]),
            'opsiWaktu'   => WaktuMakan::orderBy('jam')->get()
                ->map(fn ($w) => ['id' => $w->id_waktu, 'name' => "{$w->nama_waktu} ({$w->jam})"]),
        ]);
    }
}