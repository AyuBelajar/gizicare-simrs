<?php

namespace App\Livewire\Kepala;

use App\Exports\LaporanExport;
use App\Models\Bangsal;
use App\Support\LaporanGizi;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Mary\Traits\Toast;

/**
 * D2 Laporan & Ekspor. Milik Orang 4.
 * Dapat dibuka Admin dan Kepala Instalasi.
 */
#[Layout('components.layouts.app')]
#[Title('Laporan')]
class Laporan extends Component
{
    use Toast;

    #[Url]
    public string $jenis = 'skrining';

    #[Url]
    public string $dari = '';

    #[Url]
    public string $sampai = '';

    #[Url]
    public string $idBangsal = '';

    public function mount(): void
    {
        $this->dari = $this->dari ?: today()->startOfMonth()->toDateString();
        $this->sampai = $this->sampai ?: today()->toDateString();
    }

    public function pilihJenis(string $jenis): void
    {
        if (array_key_exists($jenis, LaporanGizi::JENIS)) {
            $this->jenis = $jenis;
            unset($this->laporan);
        }
    }

    #[Computed]
    public function laporan(): array
    {
        return LaporanGizi::periode($this->dari, $this->sampai, $this->idBangsal ? (int) $this->idBangsal : null)
            ->bangun($this->jenis);
    }

    private function namaBerkas(string $ekstensi): string
    {
        return 'laporan-' . Str::slug($this->laporan['judul'])
            . '-' . $this->dari . '-sd-' . $this->sampai . '.' . $ekstensi;
    }

    private function labelPeriode(): string
    {
        return Carbon::parse($this->dari)->translatedFormat('d M Y')
            . ' – ' . Carbon::parse($this->sampai)->translatedFormat('d M Y');
    }

    public function unduhPdf()
    {
        $data = $this->laporan;

        if (empty($data['baris'])) {
            $this->warning('Tidak ada data untuk dicetak pada periode ini.');

            return null;
        }

        $pdf = Pdf::loadView('pdf.laporan', [
            'judul' => $data['judul'],
            'kolom' => $data['kolom'],
            'baris' => $data['baris'],
            'periode' => $this->labelPeriode(),
            'bangsal' => $this->idBangsal ? Bangsal::find($this->idBangsal)?->nama_bangsal : 'Semua bangsal',
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(fn () => print ($pdf->output()), $this->namaBerkas('pdf'));
    }

    /**
     * Ekspor tabel apa adanya ke .xlsx lewat maatwebsite/excel.
     *
     * Sengaja hanya baris judul kolom dan datanya yang ditulis, tanpa baris
     * keterangan periode di atasnya. Baris keterangan membuat Excel gagal
     * mengenali tabel, sehingga Filter, Sort, dan Pivot Table tidak jalan.
     * Keterangan periode sudah ada di nama berkas dan di nama sheet.
     */
    public function eksporExcel()
    {
        $data = $this->laporan;

        if (empty($data['baris'])) {
            $this->warning('Tidak ada data untuk diekspor pada periode ini.');

            return null;
        }

        return Excel::download(
            new LaporanExport($data['judul'], $data['kolom'], $data['baris']),
            $this->namaBerkas('xlsx'),
        );
    }

    public function render()
    {
        return view('livewire.kepala.laporan', [
            'data' => $this->laporan,
            'daftarJenis' => LaporanGizi::JENIS,
            'opsiBangsal' => Bangsal::orderBy('nama_bangsal')->get(),
            'labelPeriode' => $this->labelPeriode(),
        ]);
    }
}
