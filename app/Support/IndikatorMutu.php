<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Perhitungan indikator mutu instalasi gizi. Milik Orang 4.
 *
 * Dipakai dua halaman sekaligus:
 *   - D1 Dashboard Kepala  → angka ringkasan dan grafik
 *   - D2 Laporan           → tabel rinci dan ekspor Excel/PDF
 *
 * Semua method menerima rentang tanggal, supaya periode bisa difilter.
 */
class IndikatorMutu
{
    /** Batas waktu skrining setelah pasien masuk, sesuai standar instalasi. */
    public const JAM_SKRINING = 24;

    /** Target kepatuhan skrining (persen). */
    public const TARGET_KEPATUHAN = 95;

    /** Batas wajar rata-rata sisa makanan (persen). */
    public const BATAS_SISA = 20;

    public function __construct(
        private Carbon $dari,
        private Carbon $sampai,
        private ?int $idBangsal = null,
    ) {}

    public static function periode($dari, $sampai, ?int $idBangsal = null): self
    {
        return new self(
            Carbon::parse($dari)->startOfDay(),
            Carbon::parse($sampai)->endOfDay(),
            $idBangsal ?: null,
        );
    }

    /* ---------------- Angka ringkasan (kartu atas D1) ---------------- */

    public function ringkasan(): array
    {
        $pasien = $this->jumlahPasien();
        $berisiko = $this->jumlahBerisiko();
        $masuk = $pasien;
        $patuh = $this->jumlahSkriningTepatWaktu();
        $pulang = $this->jumlahPasienPulang();
        $diedukasi = $this->jumlahPulangDiedukasi();

        return [
            'pasien' => $pasien,
            'berisiko' => $berisiko,
            'persen_berisiko' => $this->persen($berisiko, $pasien),

            'skrining_patuh' => $patuh,
            'skrining_total' => $masuk,
            'persen_kepatuhan' => $this->persen($patuh, $masuk),

            'rata_sisa' => $this->rataSisaMakanan(),

            'pulang' => $pulang,
            'pulang_diedukasi' => $diedukasi,
            'persen_edukasi' => $this->persen($diedukasi, $pulang),
        ];
    }

    /* ---------------- Grafik ---------------- */

    /** Kepatuhan skrining per minggu, untuk grafik batang. */
    public function kepatuhanPerMinggu(): Collection
    {
        $baris = DB::table('rawat_inap as r')
            ->join('kamar as k', 'k.id_kamar', '=', 'r.id_kamar')
            ->whereBetween('r.tgl_masuk', [$this->dari, $this->sampai])
            ->when($this->idBangsal, fn ($q) => $q->where('k.id_bangsal', $this->idBangsal))
            ->selectRaw("date_trunc('week', r.tgl_masuk) as minggu")
            ->selectRaw('count(*) as masuk')
            ->selectRaw('count(*) filter (where ' . $this->sqlTepatWaktu() . ') as patuh')
            ->groupByRaw("date_trunc('week', r.tgl_masuk)")
            ->orderByRaw("date_trunc('week', r.tgl_masuk)")
            ->get();

        return $baris->values()->map(fn ($b, $i) => [
            'label' => 'Minggu ' . ($i + 1),
            'tanggal' => Carbon::parse($b->minggu)->format('d M'),
            'masuk' => (int) $b->masuk,
            'patuh' => (int) $b->patuh,
            'persen' => $this->persen((int) $b->patuh, (int) $b->masuk),
        ]);
    }

    /** Rata-rata sisa makanan per bangsal, untuk grafik batang. */
    public function sisaPerBangsal(): Collection
    {
        return DB::table('sisa_makanan as s')
            ->join('rawat_inap as r', 'r.id_rawat', '=', 's.id_rawat')
            ->join('kamar as k', 'k.id_kamar', '=', 'r.id_kamar')
            ->join('bangsal as b', 'b.id_bangsal', '=', 'k.id_bangsal')
            ->whereBetween('s.tanggal', [$this->dari->toDateString(), $this->sampai->toDateString()])
            ->when($this->idBangsal, fn ($q) => $q->where('k.id_bangsal', $this->idBangsal))
            ->groupBy('b.id_bangsal', 'b.nama_bangsal')
            ->orderBy('b.nama_bangsal')
            ->get([
                'b.nama_bangsal',
                DB::raw('round(avg(s.skor_sisa)) as rata'),
            ])
            ->map(fn ($b) => [
                'bangsal' => $b->nama_bangsal,
                'rata' => (int) $b->rata,
                'lewat_batas' => (int) $b->rata > self::BATAS_SISA,
            ]);
    }

    /* ---------------- Tabel ringkasan per bangsal ---------------- */

    public function perBangsal(): Collection
    {
        $baris = DB::table('rawat_inap as r')
            ->join('kamar as k', 'k.id_kamar', '=', 'r.id_kamar')
            ->join('bangsal as b', 'b.id_bangsal', '=', 'k.id_bangsal')
            ->whereBetween('r.tgl_masuk', [$this->dari, $this->sampai])
            ->when($this->idBangsal, fn ($q) => $q->where('k.id_bangsal', $this->idBangsal))
            ->groupBy('b.id_bangsal', 'b.nama_bangsal')
            ->orderBy('b.nama_bangsal')
            ->get([
                'b.id_bangsal',
                'b.nama_bangsal',
                DB::raw('count(*) as pasien'),
                DB::raw('count(*) filter (where ' . $this->sqlBerisiko() . ') as berisiko'),
                DB::raw('count(*) filter (where ' . $this->sqlTepatWaktu() . ') as patuh'),
            ]);

        $sisa = $this->sisaPerBangsal()->keyBy('bangsal');

        return $baris->map(function ($b) use ($sisa) {
            $rataSisa = $sisa[$b->nama_bangsal]['rata'] ?? null;
            $kepatuhan = $this->persen((int) $b->patuh, (int) $b->pasien);

            return [
                'bangsal' => $b->nama_bangsal,
                'pasien' => (int) $b->pasien,
                'berisiko' => (int) $b->berisiko,
                'persen_berisiko' => $this->persen((int) $b->berisiko, (int) $b->pasien),
                'kepatuhan' => $kepatuhan,
                'sisa' => $rataSisa,
                'status' => $this->statusBangsal($kepatuhan, $rataSisa),
            ];
        });
    }

    /** Label status bangsal, dipakai di kolom terakhir tabel D1. */
    private function statusBangsal(int $kepatuhan, ?int $sisa): string
    {
        if ($sisa !== null && $sisa > self::BATAS_SISA + 5) {
            return 'Perlu evaluasi';
        }

        if ($kepatuhan < self::TARGET_KEPATUHAN || ($sisa !== null && $sisa > self::BATAS_SISA)) {
            return 'Pantau';
        }

        return 'Baik';
    }

    /* ---------------- Hitungan dasar ---------------- */

    private function pasienPeriode()
    {
        return DB::table('rawat_inap as r')
            ->join('kamar as k', 'k.id_kamar', '=', 'r.id_kamar')
            ->whereBetween('r.tgl_masuk', [$this->dari, $this->sampai])
            ->when($this->idBangsal, fn ($q) => $q->where('k.id_bangsal', $this->idBangsal));
    }

    private function jumlahPasien(): int
    {
        return (int) $this->pasienPeriode()->count();
    }

    /** Pasien yang skrining TERAKHIR-nya berstatus berisiko. */
    private function jumlahBerisiko(): int
    {
        return (int) $this->pasienPeriode()->whereRaw($this->sqlBerisiko())->count();
    }

    private function jumlahSkriningTepatWaktu(): int
    {
        return (int) $this->pasienPeriode()->whereRaw($this->sqlTepatWaktu())->count();
    }

    private function jumlahPasienPulang(): int
    {
        return (int) DB::table('rawat_inap as r')
            ->join('kamar as k', 'k.id_kamar', '=', 'r.id_kamar')
            ->whereNotNull('r.tgl_keluar')
            ->whereBetween('r.tgl_keluar', [$this->dari, $this->sampai])
            ->when($this->idBangsal, fn ($q) => $q->where('k.id_bangsal', $this->idBangsal))
            ->count();
    }

    private function jumlahPulangDiedukasi(): int
    {
        return (int) DB::table('rawat_inap as r')
            ->join('kamar as k', 'k.id_kamar', '=', 'r.id_kamar')
            ->whereNotNull('r.tgl_keluar')
            ->whereBetween('r.tgl_keluar', [$this->dari, $this->sampai])
            ->when($this->idBangsal, fn ($q) => $q->where('k.id_bangsal', $this->idBangsal))
            ->whereRaw('exists (select 1 from edukasi_gizi e where e.id_rawat = r.id_rawat)')
            ->count();
    }

    private function rataSisaMakanan(): ?int
    {
        $nilai = DB::table('sisa_makanan as s')
            ->join('rawat_inap as r', 'r.id_rawat', '=', 's.id_rawat')
            ->join('kamar as k', 'k.id_kamar', '=', 'r.id_kamar')
            ->whereBetween('s.tanggal', [$this->dari->toDateString(), $this->sampai->toDateString()])
            ->when($this->idBangsal, fn ($q) => $q->where('k.id_bangsal', $this->idBangsal))
            ->avg('s.skor_sisa');

        return $nilai === null ? null : (int) round($nilai);
    }

    /* ---------------- Potongan SQL yang dipakai berulang ---------------- */

    /**
     * Benar bila skrining TERAKHIR pasien berstatus berisiko.
     * Dipakai di WHERE maupun di count(*) filter (...).
     */
    private function sqlBerisiko(): string
    {
        return "(select s.status_risiko from skrining_gizi s
                 where s.id_rawat = r.id_rawat
                 order by s.tanggal desc, s.id_skrining desc
                 limit 1) = 'berisiko'";
    }

    /** Benar bila pasien diskrining dalam 24 jam sejak masuk. */
    private function sqlTepatWaktu(): string
    {
        return "exists (select 1 from skrining_gizi s
                        where s.id_rawat = r.id_rawat
                          and s.tanggal <= r.tgl_masuk + interval '" . self::JAM_SKRINING . " hours')";
    }

    private function persen(int $bagian, int $total): int
    {
        return $total > 0 ? (int) round($bagian / $total * 100) : 0;
    }
}
