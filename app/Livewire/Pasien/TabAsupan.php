<?php

namespace App\Livewire\Pasien;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use App\Models\PengukuranBb;
use App\Models\SkriningGizi;
use App\Models\AsesmenGizi;

class TabAsupan extends Component
{
    public int $idRawat;
    public $berat_badan;
    public string $tanggal_bb;

    public function mount(int $idRawat): void
    {
        $this->idRawat = $idRawat;
        $this->tanggal_bb = Carbon::now()->toDateString();
    }

    public function simpanBb(): void
    {
        $this->validate([
            'berat_badan' => 'required|numeric|min:1|max:300',
            'tanggal_bb' => 'required|date',
        ]);

        PengukuranBb::create([
            'id_rawat' => $this->idRawat,
            'id_user' => Auth::id() ?? 1,
            'berat_badan' => $this->berat_badan,
            'tanggal' => $this->tanggal_bb,
        ]);

        $this->reset('berat_badan');
        session()->flash('success', 'Berat badan berhasil dicatat ke grafik pemantauan.');
    }

    public function render()
    {
        $riwayatBb = PengukuranBb::where('id_rawat', $this->idRawat)->orderBy('tanggal', 'asc')->get();
        $skriningTerakhir = SkriningGizi::where('id_rawat', $this->idRawat)->orderByDesc('tanggal')->first();
        $asesmenTerakhir = AsesmenGizi::where('id_rawat', $this->idRawat)->orderByDesc('tanggal')->first();

        $sisaMakanan = Schema::hasTable('sisa_makanan')
            ? DB::table('sisa_makanan')->where('id_rawat', $this->idRawat)->orderByDesc('tanggal')->limit(21)->get()
            : collect();

        $peringatan = Schema::hasTable('peringatan')
            ? DB::table('peringatan')->where('id_rawat', $this->idRawat)->where('status', 'aktif')->get()
            : collect();

        return view('livewire.pasien.tab-asupan', compact('riwayatBb', 'skriningTerakhir', 'asesmenTerakhir', 'sisaMakanan', 'peringatan'));
    }
}