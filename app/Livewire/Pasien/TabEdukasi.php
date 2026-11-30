<?php

namespace App\Livewire\Pasien;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\EdukasiGizi;

class TabEdukasi extends Component
{
    public int $idRawat;
    public array $materi_pilihan = [];
    public string $materi_tambahan = '';
    public string $tanggal_edukasi;

    public function mount(int $idRawat): void
    {
        $this->idRawat = $idRawat;
        $this->tanggal_edukasi = Carbon::now()->toDateString();
    }

    public function simpanEdukasi(): void
    {
        $gabungan = $this->materi_pilihan;
        if (trim($this->materi_tambahan) !== '') {
            $gabungan[] = trim($this->materi_tambahan);
        }

        if (empty($gabungan)) {
            $this->addError('materi_pilihan', 'Pilih minimal satu materi edukasi.');
            return;
        }

        foreach ($gabungan as $item) {
            EdukasiGizi::create([
                'id_rawat' => $this->idRawat,
                'id_user' => Auth::id() ?? 1,
                'materi' => $item,
                'tanggal' => $this->tanggal_edukasi,
            ]);
        }

        $this->reset(['materi_pilihan', 'materi_tambahan']);
        session()->flash('success', 'Catatan edukasi gizi pulang berhasil disimpan.');
    }

    public function render()
    {
        $riwayatEdukasi = EdukasiGizi::where('id_rawat', $this->idRawat)->orderByDesc('tanggal')->get();
        return view('livewire.pasien.tab-edukasi', compact('riwayatEdukasi'));
    }
}