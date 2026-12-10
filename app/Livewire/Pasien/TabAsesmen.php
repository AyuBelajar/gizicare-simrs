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
    public $bb = null;
    public $tb = null;
    public $bb_biasa = null;
    public $lila = null;

    // A - Biokimia, Klinis/Fisik & Riwayat Gizi
    public array $biokimia = [
        ['nama' => 'GDS', 'hasil' => '', 'rujukan' => '<200 mg/dL', 'status' => 'Normal'],
        ['nama' => 'HbA1c', 'hasil' => '', 'rujukan' => '<7 %', 'status' => 'Normal'],
        ['nama' => 'Albumin', 'hasil' => '', 'rujukan' => '3,5–5,0 g/dL', 'status' => 'Normal'],
        ['nama' => 'Hemoglobin', 'hasil' => '', 'rujukan' => '12–16 g/dL', 'status' => 'Normal'],
        ['nama' => 'Kreatinin', 'hasil' => '', 'rujukan' => '0,6–1,1 mg/dL', 'status' => 'Normal'],
    ];
    public string $keadaan_umum = '';
    public string $tekanan_darah = '';
    public string $nadi_suhu = '';
    public string $recall_gizi = '';

    // D - Diagnosis Gizi
    public array $diagnosis_terpilih = [];

    // I - Intervensi Gizi
    public $faktor_aktivitas = 1.2;
    public $faktor_stres = 1.1;
    public string $jenis_diet = 'Diet Biasa';
    public string $bentuk_makanan = 'Biasa';
    public string $frekuensi = '3x utama + 2x selingan';
    public string $rute = 'Oral';
    public string $tujuan_intervensi = '';

    // M & E - Monitoring & Evaluasi
    public string $rencana_monitor = '';

    // Notifikasi UX
    public bool $tersimpan = false;
    public string $pesanSimpan = '';

    public function mount(int $idRawat): void
    {
        $this->idRawat = $idRawat;
        $this->tersimpan = false;
        $this->muatDataPasien();
    }

    public function muatDataPasien(): void
    {
        $pasien = DB::table('rawat_inap')
            ->join('pasien', 'rawat_inap.id_pasien', '=', 'pasien.id_pasien')
            ->where('rawat_inap.id_rawat', $this->idRawat)
            ->select('pasien.tgl_lahir', 'pasien.jenis_kelamin')
            ->first();

        if ($pasien) {
            $this->usia = isset($pasien->tgl_lahir) ? Carbon::parse($pasien->tgl_lahir)->age : 35;
            $this->jenis_kelamin = $pasien->jenis_kelamin ?? 'L';
        }

        $asesmenTerakhir = DB::table('asesmen_gizi')
            ->where('id_rawat', $this->idRawat)
            ->orderByDesc('tanggal')
            ->first();

        if ($asesmenTerakhir) {
            $this->bb = $asesmenTerakhir->bb;
            $this->tb = $asesmenTerakhir->tb;
            $this->rencana_monitor = $asesmenTerakhir->rencana_monitor ?? '';
        } else {
            $bbTerakhir = DB::table('pengukuran_bb')
                ->where('id_rawat', $this->idRawat)
                ->orderByDesc('tanggal')
                ->value('berat_badan');

            $this->bb = $bbTerakhir ?: null;
            $this->tb = null;
            $this->bb_biasa = null;
            $this->lila = null;
            $this->diagnosis_terpilih = [];
            $this->keadaan_umum = '';
            $this->tekanan_darah = '';
            $this->nadi_suhu = '';
            $this->recall_gizi = '';
            $this->tujuan_intervensi = '';
            $this->rencana_monitor = '';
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
        $bb = (float) $this->bb;
        $tb = (float) $this->tb;
        if ($tb <= 0 || $bb <= 0) {
            return 0;
        }
        $tbMeter = $tb / 100;
        return round($bb / ($tbMeter * $tbMeter), 1);
    }

    public function getKategoriImtProperty(): string
    {
        $imt = $this->imt;
        if ($imt <= 0) return 'Belum dihitung';
        if ($imt < 18.5) return 'Underweight';
        if ($imt < 25.0) return 'Normal';
        if ($imt < 27.0) return 'Gemuk Ringan';
        return 'Obesitas';
    }

    public function getPenurunanBbPersenProperty(): float
    {
        $bb = (float) $this->bb;
        $bbBiasa = (float) $this->bb_biasa;
        if ($bbBiasa <= 0 || $bb <= 0 || $bb >= $bbBiasa) {
            return 0;
        }
        return round((($bbBiasa - $bb) / $bbBiasa) * 100, 1);
    }

    public function getBbIdealProperty(): float
    {
        $tb = (float) $this->tb;
        if ($tb <= 100) {
            return 0;
        }
        $dasar = $tb - 100;
        $koreksi = (($this->jenis_kelamin === 'L' && $tb >= 160) || ($this->jenis_kelamin !== 'L' && $tb >= 150)) ? 0.1 : 0;
        return round($dasar - ($dasar * $koreksi), 1);
    }

    public function getBmrProperty(): float
    {
        $bb = (float) $this->bb;
        $tb = (float) $this->tb;
        if ($bb <= 0 || $tb <= 0) {
            return 0;
        }
        if ($this->jenis_kelamin === 'L') {
            return round(66 + (13.7 * $bb) + (5 * $tb) - (6.8 * $this->usia), 0);
        }
        return round(655 + (9.6 * $bb) + (1.8 * $tb) - (4.7 * $this->usia), 0);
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
            'bb' => 'required|numeric|min:1|max:300',
            'tb' => 'required|numeric|min:30|max:250',
        ], [
            'bb.required' => 'Berat badan wajib diisi.',
            'tb.required' => 'Tinggi badan wajib diisi.',
        ]);

        $kamus = $this->kamusDiagnosis;
        $listPes = [];
        foreach ($this->diagnosis_terpilih as $kode) {
            if (isset($kamus[$kode])) {
                $d = $kamus[$kode];
                $listPes[] = "[{$kode}] P: {$d['problem']} | E: {$d['etiology']} | S: {$d['signs']}";
            }
        }

        $ringkasanMonitor = "Target asupan ≥80% kebutuhan (tiap jam makan); Pantau BB tiap 3 hari. Evaluasi: " . ($this->rencana_monitor ?: 'Belum ada catatan evaluasi tambahan.');
        $now = Carbon::now();

        // Insert langsung via DB agar lebih cepat dari Eloquent + event observer
        DB::table('asesmen_gizi')->insert([
            'id_rawat' => $this->idRawat,
            'id_user' => Auth::id() ?? 1,
            'bb' => $this->bb,
            'tb' => $this->tb,
            'imt' => $this->imt,
            'kebutuhan_energi' => $this->kebutuhanEnergi,
            'kebutuhan_protein' => $this->kebutuhanProtein,
            'diagnosis_gizi' => implode(' ; ', $listPes) ?: 'Asupan gizi adekuat',
            'intervensi' => "{$this->jenis_diet} {$this->standarDietEnergi} kkal · Bentuk: {$this->bentuk_makanan} · Frekuensi: {$this->frekuensi} · Rute: {$this->rute}. Tujuan: {$this->tujuan_intervensi}",
            'rencana_monitor' => $ringkasanMonitor,
            'tanggal' => $now,
        ]);

        DB::table('pengukuran_bb')->insert([
            'id_rawat' => $this->idRawat,
            'id_user' => Auth::id() ?? 1,
            'berat_badan' => $this->bb,
            'tanggal' => $now->toDateString(),
        ]);

        $this->tersimpan = true;
        $this->pesanSimpan = "Asesmen ADIME lengkap (IMT {$this->imt} · {$this->standarDietEnergi} kkal) berhasil disimpan!";
        $this->dispatch('asesmenDisimpan');
    }

    public function render()
    {
        $riwayat = DB::table('asesmen_gizi')
            ->where('id_rawat', $this->idRawat)
            ->orderByDesc('tanggal')
            ->get();

        return view('livewire.pasien.tab-asesmen', [
            'riwayat' => $riwayat,
        ]);
    }
}