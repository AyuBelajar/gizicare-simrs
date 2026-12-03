<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pembuat laporan instalasi gizi (D2). Milik Orang 4.
 *
 * Setiap laporan dikembalikan dalam bentuk seragam:
 *   ['judul' => string, 'kolom' => array<string>, 'baris' => array<array>]
 *
 * Bentuk yang seragam ini disengaja: tampilan tabel, ekspor Excel, dan
 * cetak PDF cukup ditulis sekali saja, lalu dipakai keempat jenis laporan.
 */
class LaporanGizi
{
    public const JENIS = [
        'skrining' => ['Skrining & status risiko', 'Jumlah pasien per status risiko dan ketepatan waktu skrining'],
        'sisa' => ['Sisa makanan', 'Rata-rata sisa per bangsal, waktu makan, dan jenis diet'],
        'porsi' => ['Rekap porsi dapur', 'Total porsi per hari dikali jenis diet'],
        'edukasi' => ['Edukasi gizi', 'Pasien pulang yang sudah dan belum diedukasi'],
    ];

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

    public function bangun(string $jenis): array
    {
        return match ($jenis) {
            'sisa' => $this->laporanSisaMakanan(),
            'porsi' => $this->laporanRekapPorsi(),
            'edukasi' => $this->laporanEdukasi(),
            default => $this->laporanSkrining(),
        };
    }

    /* ---------------- 1. Skrining & status risiko ---------------- */

    private function laporanSkrining(): array
    {
        $sql = "
            select r.tgl_masuk::date as tanggal,
                   b.nama_bangsal,
                   count(*) as pasien_baru,
                   count(*) filter (where {$this->sqlStatusTerakhir()} = 'berisiko')       as berisiko,
                   count(*) filter (where {$this->sqlStatusTerakhir()} = 'tidak_berisiko') as tidak_berisiko,
                   count(*) filter (where {$this->sqlStatusTerakhir()} is null)            as belum_diskrining,
                   count(*) filter (where {$this->sqlTepatWaktu()})                        as patuh
            from rawat_inap r
            join kamar k on k.id_kamar = r.id_kamar
            join bangsal b on b.id_bangsal = k.id_bangsal
            where r.tgl_masuk between :dari and :sampai {$this->filterBangsal()}
            group by r.tgl_masuk::date, b.nama_bangsal
            order by r.tgl_masuk::date, b.nama_bangsal
        ";

        $baris = collect($this->jalankan($sql))->map(fn ($b) => [
            Carbon::parse($b->tanggal)->translatedFormat('d M Y'),
            $b->nama_bangsal,
            (int) $b->pasien_baru,
            (int) $b->berisiko,
            (int) $b->tidak_berisiko,
            (int) $b->belum_diskrining,
            $b->patuh . '/' . $b->pasien_baru . ' (' . $this->persen((int) $b->patuh, (int) $b->pasien_baru) . '%)',
        ])->all();

        return [
            'judul' => self::JENIS['skrining'][0],
            'kolom' => ['Tanggal', 'Bangsal', 'Pasien baru', 'Berisiko', 'Tidak berisiko', 'Belum diskrining', 'Skrining ≤24 jam'],
            'baris' => $baris,
        ];
    }

    /* ---------------- 2. Sisa makanan ---------------- */

    private function laporanSisaMakanan(): array
    {
        // LATERAL dipakai supaya tiap baris sisa makanan dipasangkan dengan
        // TEPAT SATU order diet yang berlaku pada tanggal itu. Tanpa ini,
        // pasien yang dietnya berganti pada hari yang sama akan terhitung dua kali.
        $sql = "
            select b.nama_bangsal,
                   w.nama_waktu,
                   coalesce(dd.nama_diet, '(tanpa order diet)') as nama_diet,
                   count(*) as jumlah,
                   round(avg(s.skor_sisa)) as rata
            from sisa_makanan s
            join rawat_inap r on r.id_rawat = s.id_rawat
            join kamar k on k.id_kamar = r.id_kamar
            join bangsal b on b.id_bangsal = k.id_bangsal
            join waktu_makan w on w.id_waktu = s.id_waktu
            left join lateral (
                select d.nama_diet
                from order_diet o
                join jenis_diet d on d.id_diet = o.id_diet
                where o.id_rawat = s.id_rawat
                  and o.tgl_mulai <= s.tanggal
                  and (o.tgl_selesai is null or o.tgl_selesai >= s.tanggal)
                order by o.id_order desc
                limit 1
            ) dd on true
            where s.tanggal between :dari and :sampai {$this->filterBangsal()}
            group by b.nama_bangsal, w.nama_waktu, w.jam, dd.nama_diet
            order by b.nama_bangsal, w.jam, dd.nama_diet
        ";

        $baris = collect($this->jalankan($sql, tanggalSaja: true))->map(fn ($b) => [
            $b->nama_bangsal,
            $b->nama_waktu,
            $b->nama_diet,
            (int) $b->jumlah,
            (int) $b->rata . '%',
        ])->all();

        return [
            'judul' => self::JENIS['sisa'][0],
            'kolom' => ['Bangsal', 'Waktu makan', 'Jenis diet', 'Jumlah catatan', 'Rata-rata sisa'],
            'baris' => $baris,
        ];
    }

    /* ---------------- 3. Rekap porsi dapur ---------------- */

    private function laporanRekapPorsi(): array
    {
        // generate_series membuat satu baris per tanggal, lalu tiap pasien
        // yang sedang dirawat pada tanggal itu dipasangkan dengan diet
        // yang berlaku saat itu — bukan diet yang aktif hari ini.
        $sql = "
            select t.tanggal::date as tanggal,
                   d.nama_diet,
                   count(*) as porsi
            from generate_series(:dari::date, :sampai::date, interval '1 day') t(tanggal)
            join rawat_inap r
              on r.tgl_masuk::date <= t.tanggal
             and (r.tgl_keluar is null or r.tgl_keluar::date >= t.tanggal)
            join kamar k on k.id_kamar = r.id_kamar
            join lateral (
                select o.id_diet
                from order_diet o
                where o.id_rawat = r.id_rawat
                  and o.tgl_mulai <= t.tanggal
                  and (o.tgl_selesai is null or o.tgl_selesai >= t.tanggal)
                order by o.id_order desc
                limit 1
            ) eff on true
            join jenis_diet d on d.id_diet = eff.id_diet
            where true {$this->filterBangsal()}
            group by t.tanggal::date, d.nama_diet
            order by t.tanggal::date, d.nama_diet
        ";

        $baris = collect($this->jalankan($sql, tanggalSaja: true))->map(fn ($b) => [
            Carbon::parse($b->tanggal)->translatedFormat('d M Y'),
            $b->nama_diet,
            (int) $b->porsi,
        ])->all();

        return [
            'judul' => self::JENIS['porsi'][0],
            'kolom' => ['Tanggal', 'Jenis diet', 'Jumlah porsi'],
            'baris' => $baris,
        ];
    }

    /* ---------------- 4. Edukasi gizi ---------------- */

    private function laporanEdukasi(): array
    {
        $sql = "
            select b.nama_bangsal,
                   count(*) as pulang,
                   count(*) filter (where exists (
                       select 1 from edukasi_gizi e where e.id_rawat = r.id_rawat
                   )) as diedukasi
            from rawat_inap r
            join kamar k on k.id_kamar = r.id_kamar
            join bangsal b on b.id_bangsal = k.id_bangsal
            where r.tgl_keluar is not null
              and r.tgl_keluar between :dari and :sampai {$this->filterBangsal()}
            group by b.nama_bangsal
            order by b.nama_bangsal
        ";

        $baris = collect($this->jalankan($sql))->map(function ($b) {
            $pulang = (int) $b->pulang;
            $sudah = (int) $b->diedukasi;

            return [
                $b->nama_bangsal,
                $pulang,
                $sudah,
                $pulang - $sudah,
                $this->persen($sudah, $pulang) . '%',
            ];
        })->all();

        return [
            'judul' => self::JENIS['edukasi'][0],
            'kolom' => ['Bangsal', 'Pasien pulang', 'Sudah diedukasi', 'Belum diedukasi', 'Persentase'],
            'baris' => $baris,
        ];
    }

    /* ---------------- Alat bantu ---------------- */

    private function jalankan(string $sql, bool $tanggalSaja = false): array
    {
        $ikatan = [
            'dari' => $tanggalSaja ? $this->dari->toDateString() : $this->dari,
            'sampai' => $tanggalSaja ? $this->sampai->toDateString() : $this->sampai,
        ];

        if ($this->idBangsal) {
            $ikatan['bangsal'] = $this->idBangsal;
        }

        return DB::select($sql, $ikatan);
    }

    /** Potongan WHERE untuk filter bangsal; kosong bila "semua bangsal". */
    private function filterBangsal(): string
    {
        return $this->idBangsal ? ' and k.id_bangsal = :bangsal ' : '';
    }

    private function sqlStatusTerakhir(): string
    {
        return "(select s.status_risiko from skrining_gizi s
                 where s.id_rawat = r.id_rawat
                 order by s.tanggal desc, s.id_skrining desc limit 1)";
    }

    private function sqlTepatWaktu(): string
    {
        return "exists (select 1 from skrining_gizi s
                        where s.id_rawat = r.id_rawat
                          and s.tanggal <= r.tgl_masuk + interval '24 hours')";
    }

    private function persen(int $bagian, int $total): int
    {
        return $total > 0 ? (int) round($bagian / $total * 100) : 0;
    }
}
