<?php

namespace App\Livewire\Dapur;

use App\Models\Bangsal;
use App\Models\RawatInap;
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

    /**
     * Data satu etiket per pasien (satu baki).
     * TODO: setelah tabel order_diet tersedia, isi 'diet', 'bentuk', dan 'catatan'
     * dari order diet aktif pasien, dan hanya tampilkan pasien yang punya order aktif.
     */
    private function dataEtiket(): Collection
    {
        $waktu = WaktuMakan::find($this->id_waktu);

        return RawatInap::aktif()
            ->with(['pasien.alergi.alergen', 'kamar.bangsal'])
            ->when($this->id_bangsal, fn ($q) => $q->whereHas('kamar', fn ($k) => $k->where('id_bangsal', $this->id_bangsal)))
            ->whereDate('tgl_masuk', '<=', $this->tanggal)
            ->get()
            ->sortBy(fn ($r) => [$r->kamar->bangsal->nama_bangsal, $r->kamar->no_kamar, $r->pasien->nama_pasien])
            ->map(fn ($r) => [
                'nama'      => $r->pasien->nama_pasien,
                'no_rm'     => $r->pasien->no_rm,
                'tgl_lahir' => $r->pasien->tgl_lahir?->format('d-m-Y'),
                'bangsal'   => $r->kamar->bangsal->nama_bangsal,
                'kamar'     => $r->kamar->no_kamar,
                'alergi'    => $r->pasien->alergi->map(fn ($a) => $a->alergen->nama_alergen)->filter()->implode(', '),
                'diet'      => null,   // TODO order_diet
                'bentuk'    => null,   // TODO order_diet
                'catatan'   => null,   // TODO order_diet
                'waktu'     => $waktu?->nama_waktu,
                'jam'       => $waktu?->jam,
                'tanggal'   => Carbon::parse($this->tanggal)->format('d-m-Y'),
            ])
            ->values();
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