<?php

namespace App\Livewire\Dapur;

use App\Models\SiklusMenu;
use App\Models\WaktuMakan;
use App\Support\ProduksiDapur;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Mary\Traits\Toast;

#[Layout('components.layouts.app')]
#[Title('Rekap Porsi')]
class RekapPorsi extends Component
{
    use Toast;

    public $tanggal;
    public $id_waktu;

    public function mount(): void
    {
        $this->tanggal = today()->toDateString();

        // Rekap untuk waktu makan BERIKUTNYA (jam 10.00 → Siang)
        $waktu = WaktuMakan::orderBy('jam')->get();
        $this->id_waktu = $waktu->first(fn ($w) => $w->jam >= now()->format('H:i'))?->id_waktu
            ?? $waktu->first()?->id_waktu;
    }

    /** Semua data yang dipakai tampilan dan PDF. */
    private function dataRekap(): array
    {
        $baki = ProduksiDapur::baki($this->tanggal, $this->id_waktu);

        // Menu siklus hari ini untuk waktu makan terpilih: [id_diet => deskripsi]
        $menu = SiklusMenu::untukTanggal($this->tanggal)
            ->where('id_waktu', $this->id_waktu)
            ->pluck('deskripsi_menu', 'id_diet');

        // 1) Total produksi: jenis diet × bentuk makanan (yang dimasak dapur)
        $produksi = $this->kelompokkan($baki, fn ($b) => $b['id_diet'] . '|' . $b['bentuk'])
            ->map(fn ($r) => $r + ['menu' => $menu[$r['id_diet']] ?? null])
            ->sortBy(fn ($r) => [$r['kode_diet'], $r['bentuk']])
            ->values();

        // 2) Per bangsal: bangsal × jenis diet × bentuk makanan (yang dikirim ke tiap bangsal)
        $perBangsal = $this->kelompokkan($baki, fn ($b) => $b['bangsal'] . '|' . $b['id_diet'] . '|' . $b['bentuk'])
            ->sortBy(fn ($r) => [$r['bangsal'], $r['kode_diet'], $r['bentuk']])
            ->groupBy('bangsal');

        $waktu = WaktuMakan::find($this->id_waktu);

        return [
            'produksi'    => $produksi,
            'perBangsal'  => $perBangsal,
            'totalPorsi'  => $baki->count(),
            'totalGanti'  => $baki->where('lauk_pengganti', true)->count(),
            'hariKe'      => SiklusMenu::hariKe($this->tanggal),
            'namaWaktu'   => $waktu?->nama_waktu,
            'jamWaktu'    => $waktu?->jam,
            'tanggalTeks' => Carbon::parse($this->tanggal)->format('d-m-Y'),
        ];
    }

    /** GROUP BY di sisi aplikasi: hitung porsi dan baki yang perlu lauk pengganti. */
    private function kelompokkan(Collection $baki, callable $kunci): Collection
    {
        return $baki->groupBy($kunci)->map(function (Collection $g) {
            $b = $g->first();
            $ganti = $g->where('lauk_pengganti', true);

            return [
                'bangsal'      => $b['bangsal'],
                'id_diet'      => $b['id_diet'],
                'kode_diet'    => $b['kode_diet'],
                'diet'         => $b['diet'],
                'bentuk'       => $b['bentuk'],
                'porsi'        => $g->count(),
                'ganti'        => $ganti->count(),
                'pasien_ganti' => $ganti->map(fn ($x) => "{$x['nama']} ({$x['kamar']}: {$x['bentrok']})")->implode('; '),
            ];
        });
    }

    public function unduhPdf()
    {
        $data = $this->dataRekap();

        if ($data['totalPorsi'] === 0) {
            $this->warning('Tidak ada porsi untuk dicetak.');
            return;
        }

        $pdf = Pdf::loadView('pdf.rekap-porsi', $data)->setPaper('a4');
        $namaFile = 'rekap-porsi-' . $this->tanggal . '-' . Str::slug($data['namaWaktu'] ?? 'makan') . '.pdf';

        return response()->streamDownload(fn () => print($pdf->output()), $namaFile);
    }

    public function render()
    {
        return view('livewire.dapur.rekap-porsi', $this->dataRekap() + [
            'opsiWaktu' => WaktuMakan::orderBy('jam')->get()
                ->map(fn ($w) => ['id' => $w->id_waktu, 'name' => "{$w->nama_waktu} ({$w->jam})"]),
        ]);
    }
}