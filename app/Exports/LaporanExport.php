<?php

namespace App\Exports;

use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Ekspor laporan instalasi gizi ke .xlsx. Milik Orang 4.
 *
 * Kelas ini sengaja tidak tahu-menahu soal isi laporan. Dia hanya menerima
 * judul, nama kolom, dan baris dari App\Support\LaporanGizi. Karena keempat
 * jenis laporan memakai bentuk yang sama, satu kelas ini melayani semuanya.
 */
class LaporanExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        private string $judul,
        private array $kolom,
        private array $baris,
    ) {}

    public function array(): array
    {
        return $this->baris;
    }

    public function headings(): array
    {
        return $this->kolom;
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => '4A2B40']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'FBF5E8']],
            ],
        ];
    }

    /** Nama sheet. Excel membatasi 31 karakter dan melarang beberapa tanda baca. */
    public function title(): string
    {
        return Str::limit(str_replace(['[', ']', '*', '?', '/', '\\', ':'], '', $this->judul), 28, '');
    }
}
