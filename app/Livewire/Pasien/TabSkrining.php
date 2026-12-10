<?php

namespace App\Livewire\Pasien;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class TabSkrining extends Component
{
    public int $idRawat;
    public $pasien;
    public string $instrumen = 'NRS-2002';

    // MST
    public ?int $mst_turun_bb = null;
    public ?int $mst_naik_turun_bb = null;
    public ?int $mst_nafsu_makan = null;

    // NRS-2002 Tahap 1
    public ?bool $nrs_imt_kurang = null;
    public ?bool $nrs_bb_turun = null;
    public ?bool $nrs_asupan_kurang = null;
    public ?bool $nrs_sakit_berat = null;

    // NRS-2002 Tahap 2
    public int $nrs_status_gizi = 0;
    public int $nrs_keparahan = 0;

    // STRONGkids
    public ?int $sk_klinis = null;
    public ?int $sk_risiko_tinggi = null;
    public ?int $sk_asupan_diare = null;
    public ?int $sk_bb_turun = null;

    public bool $tersimpan = false;
    public string $pesanSimpan = '';
    public bool $hasilBerisiko = false;

    public function mount(int $idRawat): void
    {
        $this->idRawat = $idRawat;
        $this->pasien = DB::table('rawat_inap')
            ->join('pasien', 'rawat_inap.id_pasien', '=', 'pasien.id_pasien')
            ->where('rawat_inap.id_rawat', $idRawat)
            ->select('rawat_inap.*', 'pasien.*')
            ->first();

        $usia = ($this->pasien && $this->pasien->tgl_lahir)
            ? Carbon::parse($this->pasien->tgl_lahir)->age
            : 30;

        $this->instrumen = $usia < 18 ? 'STRONGkids' : 'NRS-2002';

        $terakhir = DB::table('skrining_gizi')
            ->where('id_rawat', $idRawat)
            ->orderByDesc('tanggal')
            ->first();

        if ($terakhir && ! empty($terakhir->instrumen)) {
            $this->instrumen = $terakhir->instrumen;
        }
    }

    public function getUsiaProperty(): int
    {
        return ($this->pasien && $this->pasien->tgl_lahir)
            ? Carbon::parse($this->pasien->tgl_lahir)->age
            : 30;
    }

    public function getPerluTahap2Property(): bool
    {
        return $this->nrs_imt_kurang === true
            || $this->nrs_bb_turun === true
            || $this->nrs_asupan_kurang === true
            || $this->nrs_sakit_berat === true;
    }

    public function getSkorProperty(): int
    {
        if ($this->instrumen === 'MST') {
            return (int) ($this->mst_turun_bb ?? 0)
                + (int) ($this->mst_naik_turun_bb ?? 0)
                + (int) ($this->mst_nafsu_makan ?? 0);
        }

        if ($this->instrumen === 'STRONGkids') {
            return (int) ($this->sk_klinis ?? 0)
                + (int) ($this->sk_risiko_tinggi ?? 0)
                + (int) ($this->sk_asupan_diare ?? 0)
                + (int) ($this->sk_bb_turun ?? 0);
        }

        if (! $this->perluTahap2) {
            return 0;
        }

        $bonusUsia = $this->usia >= 70 ? 1 : 0;
        return $this->nrs_status_gizi + $this->nrs_keparahan + $bonusUsia;
    }

    public function getIsBerisikoProperty(): bool
    {
        if ($this->instrumen === 'MST') {
            return $this->skor >= 2;
        }
        if ($this->instrumen === 'STRONGkids') {
            return $this->skor >= 1;
        }
        return $this->skor >= 3;
    }

    public function simpan(): void
    {
        $skor = $this->skor;
        $berisiko = $this->isBerisiko;
        $statusRisiko = $berisiko ? 'berisiko' : 'tidak_berisiko';
        $jadwalReskrining = $berisiko ? null : Carbon::now()->addDays(7)->toDateString();

        $data = [
            'id_rawat' => $this->idRawat,
            'id_user' => Auth::id() ?? 1,
            'tanggal' => now(),
            'instrumen' => $this->instrumen,
            'skor' => $skor,
            'status_risiko' => $statusRisiko,
            'jadwal_reskrining' => $jadwalReskrining,
        ];

        if (Schema::hasColumn('skrining_gizi', 'created_at')) {
            $data['created_at'] = now();
        }
        if (Schema::hasColumn('skrining_gizi', 'updated_at')) {
            $data['updated_at'] = now();
        }

        DB::table('skrining_gizi')->insert($data);

        $this->tersimpan = true;
        $this->hasilBerisiko = $berisiko;
        $this->pesanSimpan = $berisiko
            ? "Pasien berisiko malnutrisi (Skor {$skor}). Lanjutkan ke Asesmen ADIME."
            : "Pasien tidak berisiko malnutrisi (Skor {$skor}). Re-skrining dijadwalkan " . Carbon::parse($jadwalReskrining)->format('d M Y') . ".";

        $this->dispatch('skriningDisimpan', [
            'status_risiko' => $statusRisiko,
            'skor' => $skor,
        ]);
    }

    public function render()
    {
        return view('livewire.pasien.tab-skrining');
    }
}