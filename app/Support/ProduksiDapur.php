<?php

namespace App\Support;

use App\Models\OrderDiet;
use App\Models\WaktuMakan;
use App\Services\PeringatanService;
use Illuminate\Support\Collection;

/**
 * Data produksi dapur bersama untuk Rekap Porsi (B1) dan Cetak Etiket (B2).
 * Satu baris = satu baki = satu pasien yang punya order diet berlaku pada tanggal itu.
 */
class ProduksiDapur
{
    /**
     * @return Collection<int, array<string, mixed>>
     */
    public static function baki($tanggal, $idWaktu, $idBangsal = null): Collection
    {
        $namaWaktu = WaktuMakan::find($idWaktu)?->nama_waktu;
        $peringatan = app(PeringatanService::class);

        return OrderDiet::berlakuPada($tanggal)   // scope bersama milik Orang 4
            ->with(['jenisDiet', 'bentukMakanan', 'rawatInap.pasien.alergi.alergen', 'rawatInap.kamar.bangsal'])
            ->whereHas('rawatInap', function ($q) use ($idBangsal) {
                $q->aktif()->when($idBangsal, fn ($r) => $r->whereHas('kamar', fn ($k) => $k->where('id_bangsal', $idBangsal)));
            })
            ->get()
            ->map(function (OrderDiet $o) use ($tanggal, $namaWaktu, $peringatan) {
                $r = $o->rawatInap;

                // Alergen pasien yang ada di menu siklus untuk waktu makan ini → perlu lauk pengganti
                $bentrok = collect($peringatan->cariBentrokAlergi($r->id_rawat, $o->id_diet, $tanggal))
                    ->where('waktu', $namaWaktu)
                    ->pluck('alergen')->unique()->values();

                return [
                    'id_rawat'       => $r->id_rawat,
                    'nama'           => $r->pasien->nama_pasien,
                    'no_rm'          => $r->pasien->no_rm,
                    'tgl_lahir'      => $r->pasien->tgl_lahir?->format('d-m-Y'),
                    'id_bangsal'     => $r->kamar->id_bangsal,
                    'bangsal'        => $r->kamar->bangsal->nama_bangsal,
                    'kamar'          => $r->kamar->no_kamar,
                    'id_diet'        => $o->id_diet,
                    'kode_diet'      => $o->jenisDiet->kode,
                    'diet'           => $o->jenisDiet->nama_diet,
                    'bentuk'         => $o->bentukMakanan->nama_bentuk,
                    'catatan'        => $o->catatan,
                    'alergi'         => $r->pasien->alergi->map(fn ($a) => $a->alergen?->nama_alergen)->filter()->implode(', '),
                    'lauk_pengganti' => $bentrok->isNotEmpty(),
                    'bentrok'        => $bentrok->implode(', '),
                ];
            })
            ->sortBy(fn ($b) => [$b['bangsal'], $b['kamar'], $b['nama']])
            ->values();
    }
}