<?php

namespace App\Livewire\Pasien;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\SkriningGizi;

class TabSkrining extends Component
{
    public int $idRawat;
    public $pasien;
    public int $usia = 35;
    public string $instrumen = 'NRS-2002';

    public bool $q1 = false,$q2 = false, $q3 = false,$q4 = false;
    public int $skor_status_gizi = 0;
    public int $skor_penyakit = 0;

    public int $mst_turun_bb = 0;
    public int $mst_nafsu_makan = 0;

    public int $sk_kurus = 0,$sk_penyakit = 0, $sk_asupan = 0,$sk_turun_bb = 0;

    public function mount(int $idRawat): void
    {
        $this->idRawat =$idRawat;
        $this->pasien = DB::table('rawat_inap')
            ->join('pasien', 'rawat_inap.id_pasien', '=', 'pasien.id_pasien')
            ->where('rawat_inap.id_rawat', $idRawat)
            ->select('rawat_inap.*', 'pasien.*')
            ->first();

        if ($this->pasien && isset($this->pasien->tgl_lahir)) {
            $this->usia = Carbon::parse($this->pasien->tgl_lahir)->age;
            $this->instrumen =$this->usia < 18 ? 'STRONGkids' : 'NRS-2002';
        }
    }

    public function getSkorUsiaProperty(): int
    {
        return ($this->instrumen === 'NRS-2002' &&$this->usia >= 70) ? 1 : 0;
    }

    public function getTotalSkorProperty(): int
    {
        if ($this->instrumen === 'NRS-2002') {
            if (!$this->q1 && !$this->q2 && !$this->q3 && !$this->q4) return 0;
            return $this->skor_status_gizi + $this->skor_penyakit +$this->skorUsia;
        }
        if ($this->instrumen === 'MST') {
            return $this->mst_turun_bb +$this->mst_nafsu_makan;
        }
        return $this->sk_kurus +$this->sk_penyakit + $this->sk_asupan +$this->sk_turun_bb;
    }

    public function getStatusRisikoProperty(): string
    {
        $skor =$this->totalSkor;
        if ($this->instrumen === 'NRS-2002') return$skor >= 3 ? 'berisiko' : 'tidak_berisiko';
        if ($this->instrumen === 'MST') return$skor >= 2 ? 'berisiko' : 'tidak_berisiko';
        return $skor >= 1 ? 'berisiko' : 'tidak_berisiko';
    }

    public function getLabelKategoriRisikoProperty(): string
    {
        $skor =$this->totalSkor;
        if ($skor >= 5) return 'Berisiko malnutrisi · tinggi';
        if ($this->statusRisiko === 'berisiko') return 'Berisiko malnutrisi · sedang';
        return 'Tidak berisiko malnutrisi';
    }

    public function simpan(): void
    {
        $berisiko =$this->statusRisiko === 'berisiko';
        $jadwalReskrining =$berisiko ? null : Carbon::now()->addDays(7)->toDateString();

        SkriningGizi::create([
            'id_rawat' => $this->idRawat,
            'id_user' => Auth::id() ?? 1,
            'instrumen' => $this->instrumen,
            'skor' => $this->totalSkor,
            'status_risiko' => $this->statusRisiko,
            'tanggal' => Carbon::now(),
            'jadwal_reskrining' => $jadwalReskrining,
        ]);

        session()->flash('success', $berisiko
            ? 'Pasien berisiko malnutrisi (Skor ' . $this->totalSkor . '). Lanjutkan ke Asesmen ADIME.'
            : 'Tidak berisiko. Jadwal re-skrining otomatis ditetapkan pada ' . Carbon::now()->addDays(7)->format('d M Y') . '.');
    }

    public function render()
    {
        $riwayat = SkriningGizi::where('id_rawat',$this->idRawat)->orderByDesc('tanggal')->get();
        return view('livewire.pasien.tab-skrining', ['riwayat' => $riwayat]);
    }
}