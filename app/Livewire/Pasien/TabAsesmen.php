<?php

namespace App\Livewire\Pasien;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\AsesmenGizi;
use App\Models\PengukuranBb;

class TabAsesmen extends Component
{
    public int $idRawat;
    public int $usia = 35;
    public string $jenis_kelamin = 'L';

    // A - Antropometri
    public $bb = 68;
    public $tb = 156;
    public $bb_biasa = 72;
    public $lila = 31;

    // D - Diagnosis Gizi (Pilihan Terminologi PES Otomatis + Custom)
    public array $diagnosis_terpilih = ['NI-2.1', 'NC-1.2'];
    public string $custom_problem = '';
    public string $custom_etiology = '';
    public string $custom_signs = '';

    // I - Intervensi Gizi (Harris-Benedict & Preskripsi Diet)
    public $faktor_aktivitas = 1.2;
    public $faktor_stres = 1.1;
    public string $jenis_diet = 'Diet DM';
    public string $bentuk_makanan = 'Lunak';
    public string $frekuensi = '3x utama + 2x selingan';
    public string $rute = 'Oral';
    public string $tujuan_intervensi = 'Asupan ≥80% kebutuhan dalam 3 hari, mendukung pemulihan klinis pasien.';
    public string $edukasi_rencana = '';
    public string $koordinasi = '';

    // M & E - Monitoring & Evaluasi
    public string $rencana_monitor = 'Pantau daya terima makanan tiap jam makan (sisa <25%) dan evaluasi berat badan setiap 3 hari.';

    public function mount(int $idRawat): void
    {
        $this->idRawat = $idRawat;
        $pasien = DB::table('rawat_inap')
            ->join('pasien', 'rawat_inap.id_pasien', '=', 'pasien.id_pasien')
            ->where('rawat_inap.id_rawat', $idRawat)
            ->select('pasien.*')
            ->first();

        if ($pasien) {
            $this->usia = isset($pasien->tgl_lahir) ? Carbon::parse($pasien->tgl_lahir)->age : 35;
            $this->jenis_kelamin = $pasien->jenis_kelamin ?? 'L';
        }
    }

    public function getKamusDiagnosisProperty(): array
    {
        return [
            'NI-2.1' => [
                'judul' => 'NI-2.1 Asupan oral tidak adekuat',
                'problem' => 'Asupan oral tidak adekuat',
                'etiology' => 'kesulitan mengunyah, mual, dan penurunan nafsu makan',
                'signs' => 'asupan energi dan protein ±55% kebutuhan',
            ],
            'NC-1.2' => [
                'judul' => 'NC-1.2 Kesulitan mengunyah',
                'problem' => 'Kesulitan mengunyah',
                'etiology' => 'gigi tanggal sebagian / gangguan oral',
                'signs' => 'pasien hanya menghabiskan makanan lunak',
            ],
            'NC-2.2' => [
                'judul' => 'NC-2.2 Perubahan nilai lab terkait gizi',
                'problem' => 'Perubahan nilai laboratorium terkait gizi',
                'etiology' => 'gangguan metabolisme penyakit penyerta',
                'signs' => 'nilai laboratorium di luar batas rujukan normal',
            ],
            'NB-1.1' => [
                'judul' => 'NB-1.1 Kurang pengetahuan terkait makanan dan gizi',
                'problem' => 'Kurang pengetahuan terkait makanan dan gizi',
                'etiology' => 'belum pernah mendapatkan edukasi gizi terstruktur',
                'signs' => 'kebiasaan konsumsi gula dan lemak berlebih di rumah',
            ],
            'NI-5.8.2' => [
                'judul' => 'NI-5.8.2 Asupan karbohidrat berlebih',
                'problem' => 'Asupan karbohidrat berlebih',
                'etiology' => 'pola makan tinggi karbohidrat sederhana',
                'signs' => 'riwayat konsumsi minuman manis dan kudapan tinggi gula',
            ],
        ];
    }

    public function toggleDiagnosis(string $kode): void
    {
        if (in_array($kode, $this->diagnosis_terpilih)) {
            $this->diagnosis_terpilih = array_values(array_diff($this->diagnosis_terpilih, [$kode]));
        } else {
            $this->diagnosis_terpilih[] = $kode;
        }
    }

    public function getImtProperty(): float
    {
        if ($this->tb <= 0 || $this->bb <= 0) return 0;
        $tbMeter = $this->tb / 100;
        return round($this->bb / ($tbMeter * $tbMeter), 1);
    }

    public function getKategoriImtProperty(): string
    {
        $imt = $this->imt;
        if ($imt < 18.5) return 'Underweight';
        if ($imt < 25.0) return 'Normal';
        if ($imt < 27.0) return 'Gemuk Ringan';
        return 'Obesitas';
    }

    public function getPenurunanBbPersenProperty(): float
    {
        if ($this->bb_biasa <= 0 || $this->bb >= $this->bb_biasa) return 0;
        return round((($this->bb_biasa - $this->bb) / $this->bb_biasa) * 100, 1);
    }

    public function getBbIdealProperty(): float
    {
        if ($this->tb <= 100) return 0;
        $dasar = $this->tb - 100;
        $koreksi = ($this->jenis_kelamin === 'L' && $this->tb >= 160) || ($this->jenis_kelamin !== 'L' && $this->tb >= 150) ? 0.1 : 0;
        return round($dasar - ($dasar * $koreksi), 1);
    }

    public function getBmrProperty(): float
    {
        if ($this->bb <= 0 || $this->tb <= 0) return 0;
        if ($this->jenis_kelamin === 'L') {
            return round(66 + (13.7 * $this->bb) + (5 * $this->tb) - (6.8 * $this->usia), 0);
        }
        return round(655 + (9.6 * $this->bb) + (1.8 * $this->tb) - (4.7 * $this->usia), 0);
    }

    public function getKebutuhanEnergiProperty(): float
    {
        return round($this->bmr * (float) $this->faktor_aktivitas * (float) $this->faktor_stres, 0);
    }

    public function getStandarDietEnergiProperty(): int
    {
        return (int) (round($this->kebutuhanEnergi / 100) * 100);
    }

    public function getKebutuhanProteinProperty(): float
    {
        return round(($this->kebutuhanEnergi * 0.15) / 4, 0);
    }

    public function getKebutuhanLemakProperty(): float
    {
        return round(($this->kebutuhanEnergi * 0.25) / 9, 0);
    }

    public function getKebutuhanKarbohidratProperty(): float
    {
        return round(($this->kebutuhanEnergi * 0.60) / 4, 0);
    }

    public function simpan(): void
    {
        $this->validate([
            'bb' => 'required|numeric|min:1',
            'tb' => 'required|numeric|min:30',
        ]);

        $kamus = $this->kamusDiagnosis;
        $listPes = [];
        foreach ($this->diagnosis_terpilih as $kode) {
            if (isset($kamus[$kode])) {
                $d = $kamus[$kode];
                $listPes[] = "[{$kode}] P: {$d['problem']} | E: {$d['etiology']} | S: {$d['signs']}";
            }
        }
        if ($this->custom_problem) {
            $listPes[] = "P: {$this->custom_problem} | E: {$this->custom_etiology} | S: {$this->custom_signs}";
        }

        AsesmenGizi::create([
            'id_rawat' => $this->idRawat,
            'id_user' => Auth::id() ?? 1,
            'bb' => $this->bb,
            'tb' => $this->tb,
            'imt' => $this->imt,
            'kebutuhan_energi' => $this->kebutuhanEnergi,
            'kebutuhan_protein' => $this->kebutuhanProtein,
            'diagnosis_gizi' => implode(' ; ', $listPes) ?: 'Asupan gizi adekuat',
            'intervensi' => "{$this->jenis_diet} {$this->standarDietEnergi} kkal · Bentuk: {$this->bentuk_makanan} · Frekuensi: {$this->frekuensi} · Rute: {$this->rute}. Tujuan: {$this->tujuan_intervensi}",
            'rencana_monitor' => $this->rencana_monitor,
            'tanggal' => Carbon::now(),
        ]);

        PengukuranBb::create([
            'id_rawat' => $this->idRawat,
            'id_user' => Auth::id() ?? 1,
            'berat_badan' => $this->bb,
            'tanggal' => Carbon::now()->toDateString(),
        ]);

        session()->flash('success', 'Asesmen ADIME berhasil disimpan & berat badan awal tercatat ke tab Asupan & Sisa.');
    }

    public function render()
    {
        $riwayat = AsesmenGizi::where('id_rawat', $this->idRawat)->orderByDesc('tanggal')->get();
        return view('livewire.pasien.tab-asesmen', ['riwayat' => $riwayat]);
    }
}