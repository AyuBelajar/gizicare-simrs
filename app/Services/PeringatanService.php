<?php

namespace App\Services;

use App\Models\Peringatan;
use App\Models\RawatInap;
use App\Models\SiklusMenu;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Service peringatan bersama. Milik Orang 4, dipakai dua bagian:
 *
 *  - Form Order Diet (A7, Orang 4) → cek bentrok alergi
 *  - Grid Input Sisa Makanan (B1, Orang 5) → sisa >50% tiga kali berturut-turut
 *
 * Hasilnya masuk ke tabel `peringatan`, lalu ditampilkan di banner
 * Monitoring (A8, Orang 3) dan Dashboard to-do (A2, Orang 1).
 */
class PeringatanService
{
    /** Batas sisa makanan yang dianggap bermasalah (persen). */
    public const BATAS_SISA = 50;

    /** Berapa kali makan berturut-turut sebelum peringatan dibuat. */
    public const BERTURUT = 3;

    /**
     * Cari bentrok antara alergen pasien dan menu siklus hari itu.
     * Hanya MENCARI, tidak menyimpan — supaya form bisa menampilkan
     * peringatannya sebelum ahli gizi menekan Simpan.
     *
     * @return array<int, array{hari_ke:int, alergen:string, waktu:string, menu:string}>
     */
    public function cariBentrokAlergi(int $idRawat, ?int $idDiet, $tanggal = null): array
    {
        if (! $idDiet) {
            return [];
        }

        $tanggal = $tanggal ? Carbon::parse($tanggal) : today();

        $alergen = RawatInap::with('pasien.alergi.alergen')
            ->find($idRawat)?->pasien?->alergi
            ->map(fn ($a) => $a->alergen?->nama_alergen)
            ->filter()
            ->values() ?? collect();

        if ($alergen->isEmpty()) {
            return [];
        }

        $bentrok = [];

        foreach (SiklusMenu::with('waktuMakan')->untukTanggal($tanggal)->where('id_diet', $idDiet)->get() as $menu) {
            $teksMenu = Str::lower($menu->deskripsi_menu);

            foreach ($alergen as $nama) {
                foreach ($this->kataKunciAlergen($nama) as $kunci) {
                    if (Str::contains($teksMenu, $kunci)) {
                        $bentrok[] = [
                            'hari_ke' => (int) $menu->hari_ke,
                            'alergen' => $nama,
                            'waktu' => $menu->waktuMakan?->nama_waktu ?? '-',
                            'menu' => $menu->deskripsi_menu,
                        ];

                        continue 2;   // satu alergen cukup sekali per menu
                    }
                }
            }
        }

        return $bentrok;
    }

    /**
     * Kata kunci pencarian untuk satu nama alergen.
     *
     * Nama alergen di master data sering lebih panjang daripada yang ditulis
     * di menu: "Susu sapi" vs menu "nasi tim, omelet sayur, susu". Maka selain
     * nama utuh, kata pertamanya ikut dicari. Nama bergaris miring seperti
     * "Gluten/gandum" dipecah jadi dua.
     *
     * Sengaja hanya kata PERTAMA, bukan semua kata. Kalau "sapi" ikut dicari,
     * menu "rendang sapi" akan salah dianggap bentrok alergi susu.
     *
     * @return array<int, string>
     */
    private function kataKunciAlergen(string $nama): array
    {
        $kunci = [Str::lower(trim($nama))];

        foreach (preg_split('#\s*/\s*#', $nama) as $bagian) {
            $bagian = Str::lower(trim($bagian));

            if ($bagian !== '') {
                $kunci[] = $bagian;
            }

            $kataPertama = Str::lower(Str::before(trim($bagian), ' '));

            if (Str::length($kataPertama) >= 4) {
                $kunci[] = $kataPertama;
            }
        }

        return array_values(array_unique(array_filter($kunci)));
    }

    /** Kalimat peringatan, mengikuti contoh di mockup A7. */
    public function pesanBentrok(array $bentrok): string
    {
        $b = $bentrok[0];
        $lain = count($bentrok) - 1;

        $pesan = "Siklus menu hari ke-{$b['hari_ke']}, {$b['waktu']}: {$b['menu']}, "
            . "sedangkan pasien punya alergen {$b['alergen']}.";

        if ($lain > 0) {
            $pesan .= " (+{$lain} menu lain juga bentrok)";
        }

        return Str::limit($pesan, 255, '');
    }

    /** Simpan peringatan bentrok alergi, kecuali yang sama persis masih berstatus baru. */
    public function catatBentrokAlergi(int $idRawat, array $bentrok): ?Peringatan
    {
        if (empty($bentrok)) {
            return null;
        }

        $pesan = $this->pesanBentrok($bentrok);

        $sudahAda = Peringatan::where('id_rawat', $idRawat)
            ->where('jenis', 'bentrok_alergi')
            ->where('status', 'baru')
            ->where('pesan', $pesan)
            ->exists();

        if ($sudahAda) {
            return null;
        }

        return Peringatan::create([
            'id_rawat' => $idRawat,
            'jenis' => 'bentrok_alergi',
            'pesan' => $pesan,
            'status' => 'baru',
        ]);
    }

    /**
     * Dipanggil Orang 5 dari grid Input Sisa Makanan (B1) setelah menyimpan:
     *     app(\App\Services\PeringatanService::class)->cekSisaMakanan($berubah);
     *
     * @param  array<int>  $idRawat  pasien yang skornya baru atau berubah
     */
    public function cekSisaMakanan(array $idRawat): void
    {
        foreach (array_unique($idRawat) as $id) {
            // Tiga catatan sisa makanan terakhir, urut waktu sebenarnya
            // (tanggal, lalu jam makan), bukan urut id.
            $terakhir = DB::table('sisa_makanan as s')
                ->join('waktu_makan as w', 'w.id_waktu', '=', 's.id_waktu')
                ->where('s.id_rawat', $id)
                ->orderByDesc('s.tanggal')
                ->orderByDesc('w.jam')
                ->limit(self::BERTURUT)
                ->pluck('s.skor_sisa');

            if ($terakhir->count() < self::BERTURUT) {
                continue;   // datanya belum cukup untuk menyimpulkan apa-apa
            }

            if ($terakhir->contains(fn ($skor) => (int) $skor <= self::BATAS_SISA)) {
                continue;   // ada yang masih wajar, rantainya putus
            }

            // Jangan menumpuk peringatan yang belum ditangani.
            $masihTerbuka = Peringatan::where('id_rawat', $id)
                ->where('jenis', 'sisa_makanan')
                ->where('status', 'baru')
                ->exists();

            if ($masihTerbuka) {
                continue;
            }

            Peringatan::create([
                'id_rawat' => $id,
                'jenis' => 'sisa_makanan',
                'pesan' => 'Sisa makanan lebih dari ' . self::BATAS_SISA . '% pada '
                    . self::BERTURUT . ' kali makan berturut-turut. Perlu ditinjau ahli gizi.',
                'status' => 'baru',
            ]);
        }
    }
}
