<?php

namespace App\Livewire\Gizi;

use App\Models\OrderDiet;
use App\Models\Peringatan;
use App\Models\RawatInap;
use App\Models\RiwayatOrderDiet;
use App\Models\SkriningGizi;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class DashboardGizi extends Component
{
    // Batas waktu skrining awal sejak pasien masuk
    public const BATAS_SKRINING_JAM = 24;

    // Kata kunci pencarian pasien di kanan atas
    public string $cari = '';

    /**
     * Pasien rawat inap aktif yang cocok dengan kata kunci
     * (nama, No. RM, nomor kamar, atau nama bangsal). Maksimal 6 hasil.
     */
    private function hasilCari()
    {
        $kata = trim($this->cari);
        if (mb_strlen($kata) < 2) {
            return collect();
        }

        $pola = "%{$kata}%";

        return RawatInap::aktif()
            ->with(['pasien', 'kamar.bangsal'])
            ->where(function ($q) use ($pola) {
                $q->whereHas('pasien', fn ($p) => $p
                        ->where('nama_pasien', 'ilike', $pola)
                        ->orWhere('no_rm', 'ilike', $pola))
                  ->orWhereHas('kamar', fn ($k) => $k
                        ->where('no_kamar', 'ilike', $pola)
                        ->orWhereHas('bangsal', fn ($b) => $b->where('nama_bangsal', 'ilike', $pola)));
            })
            ->limit(6)
            ->get();
    }

    /**
     * Samakan status_risiko dari tabel skrining_gizi menjadi: tinggi / sedang / rendah / belum.
     * Kalau Orang 3 memakai nilai lain, cukup sesuaikan fungsi ini.
     */
    public static function kategoriRisiko(?string $status): string
    {
        $s = strtolower(trim((string) $status));

        return match (true) {
            $s === ''                                     => 'belum',
            str_contains($s, 'tinggi')                    => 'tinggi',
            str_contains($s, 'sedang')                    => 'sedang',
            str_contains($s, 'rendah'), str_contains($s, 'tidak') => 'rendah',
            str_contains($s, 'berisiko')                  => 'tinggi',
            default                                       => 'rendah',
        };
    }

    private function sapaan(): string
    {
        $jam = now()->hour;

        $waktu = match (true) {
            $jam < 11 => 'pagi',
            $jam < 15 => 'siang',
            $jam < 18 => 'sore',
            default   => 'malam',
        };

        // "Dewi Lestari, S.Gz" → "Dewi"
        $nama = str(auth()->user()->name)->before(',')->explode(' ')->first();

        return "Selamat {$waktu}, {$nama}";
    }

    public function render()
    {
        // ---------- Pasien rawat inap aktif ----------
        $aktif = RawatInap::aktif()
            ->with(['pasien', 'kamar.bangsal'])
            ->orderBy('tgl_masuk')
            ->get();

        // Skrining terakhir per rawat inap (tanpa mengubah model milik Orang 3)
        $skriningTerakhir = SkriningGizi::whereIn('id_rawat', $aktif->pluck('id_rawat'))
            ->orderBy('tanggal')
            ->orderBy('id_skrining')
            ->get()
            ->keyBy('id_rawat');   // yang terakhir menimpa yang lama → tersisa skrining terbaru

        // Tempelkan info skrining ke setiap pasien supaya mudah dipakai di view
        $aktif->each(function ($r) use ($skriningTerakhir) {
            $s = $skriningTerakhir->get($r->id_rawat);

            $r->skrining         = $s;
            $r->risiko           = self::kategoriRisiko($s?->status_risiko);
            $r->tglSkrining      = $s?->tanggal ? Carbon::parse($s->tanggal) : null;
            $r->jadwalReskrining = $s?->jadwal_reskrining ? Carbon::parse($s->jadwal_reskrining) : null;
            $r->jamSejakMasuk    = (int) $r->tgl_masuk->diffInHours(now());
        });

        // ---------- To-do 1: belum diskrining ----------
        $belumSkrining = $aktif->filter(fn ($r) => $r->skrining === null)->values();

        // ---------- To-do 2: re-skrining hari ini / terlewat ----------
        $reskrining = $aktif
            ->filter(fn ($r) => $r->jadwalReskrining && $r->jadwalReskrining->lte(today()))
            ->sortBy('jadwalReskrining')
            ->values();

        // ---------- To-do 3: order diet berubah hari ini ----------
        $orderBerubah = RiwayatOrderDiet::with(['orderDiet.rawatInap.pasien', 'orderDiet.rawatInap.kamar.bangsal'])
            ->whereDate('waktu', today())
            ->orderByDesc('waktu')
            ->get();

        // ---------- Peringatan belum ditangani ----------
        $peringatan = Peringatan::baru()
            ->with('rawatInap.pasien')
            ->orderByDesc('created_at')
            ->get();

        // ---------- Status risiko per bangsal ----------
        $risikoPerBangsal = $aktif
            ->groupBy(fn ($r) => $r->kamar?->bangsal?->nama_bangsal ?? 'Tanpa bangsal')
            ->map(fn ($grup) => [
                'tinggi' => $grup->where('risiko', 'tinggi')->count(),
                'sedang' => $grup->where('risiko', 'sedang')->count(),
                'rendah' => $grup->where('risiko', 'rendah')->count(),
                'belum'  => $grup->where('risiko', 'belum')->count(),
                'total'  => $grup->count(),
            ])
            ->sortKeys();

        $risikoTinggi = $aktif->where('risiko', 'tinggi')->count();

        return view('livewire.gizi.dashboard-gizi', [
            'hasilCari'        => $this->hasilCari(),
            'sapaan'           => $this->sapaan(),
            'daftarBangsal'    => $risikoPerBangsal->keys()->map(fn ($b) => preg_replace('/\s*\(.*\)/', '', $b))->implode(', '),
            'totalAktif'       => $aktif->count(),
            'masukHariIni'     => $aktif->filter(fn ($r) => $r->tgl_masuk->isToday())->count(),
            'belumSkrining'    => $belumSkrining,
            'terlambat'        => $belumSkrining->where('jamSejakMasuk', '>=', self::BATAS_SKRINING_JAM)->count(),
            'risikoTinggi'     => $risikoTinggi,
            'persenTinggi'     => $aktif->count() ? round($risikoTinggi / $aktif->count() * 100) : 0,
            'reskrining'       => $reskrining,
            'orderBerubah'     => $orderBerubah,
            'peringatan'       => $peringatan,
            'risikoPerBangsal' => $risikoPerBangsal,
            'porsiHariIni'     => OrderDiet::berlakuPada(today())->count(),
        ]);
    }
}