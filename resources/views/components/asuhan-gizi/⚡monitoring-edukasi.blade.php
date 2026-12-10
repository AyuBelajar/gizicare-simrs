<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

new class extends Component
{
    public string $mode = 'daftar';
    public ?int $id_rawat = null;
    public $pasien;

    public string $cari = '';
    public string $filterStatus = 'semua';

    // State Toast UX Notifikasi Bawah
    public ?array $toast = null;

    public function mount($id_rawat = null)
    {
        if ($id_rawat) {
            $this->bukaForm((int) $id_rawat);
        }
    }

    public function bukaForm(int $idRawat): void
    {
        $this->id_rawat = $idRawat;
        $this->toast = null;
        session(['pasien_gizi_aktif' => $idRawat]);
        $this->muatPasien();
        $this->mode = 'form';
    }

    public function kembaliKeDaftar(): void
    {
        $this->mode = 'daftar';
        $this->pasien = null;
        $this->toast = null;
    }

    #[On('pasienDipilih')]
    public function gantiPasien(int $idRawat): void
    {
        $this->bukaForm($idRawat);
    }

    #[On('monitoringDisimpan')]
    public function tampilkanNotifMonitoring($payload = []): void
    {
        $jenis = $payload['jenis'] ?? 'Data monitoring';
        $this->toast = [
            'judul' => "{$jenis} berhasil disimpan!",
            'pesan' => 'Catatan pemantauan pasien telah diperbarui di rekam asuhan gizi.',
        ];
    }

    public function tutupToast(): void
    {
        $this->toast = null;
    }

    public function muatPasien(): void
    {
        $this->pasien = DB::table('rawat_inap')
            ->join('pasien', 'rawat_inap.id_pasien', '=', 'pasien.id_pasien')
            ->leftJoin('kamar', 'rawat_inap.id_kamar', '=', 'kamar.id_kamar')
            ->leftJoin('bangsal', 'kamar.id_bangsal', '=', 'bangsal.id_bangsal')
            ->where('rawat_inap.id_rawat', $this->id_rawat)
            ->select('rawat_inap.*', 'pasien.*', 'kamar.no_kamar', 'bangsal.nama_bangsal')
            ->first();
    }

    public function with(): array
    {
        if ($this->mode === 'form') {
            return [];
        }

        $bbTerakhir = DB::table('pengukuran_bb')
            ->orderByDesc('tanggal')
            ->get()
            ->unique('id_rawat')
            ->keyBy('id_rawat');

        $skriningTerakhir = DB::table('skrining_gizi')
            ->orderByDesc('tanggal')
            ->get()
            ->unique('id_rawat')
            ->keyBy('id_rawat');

        $edukasiCount = DB::table('edukasi_gizi')
            ->select('id_rawat', DB::raw('count(*) as total'))
            ->groupBy('id_rawat')
            ->pluck('total', 'id_rawat');

        $peringatanAktif = Schema::hasTable('peringatan')
            ? DB::table('peringatan')->where('status', 'aktif')->get()->groupBy('id_rawat')
            : collect();

        $query = DB::table('rawat_inap')
            ->join('pasien', 'rawat_inap.id_pasien', '=', 'pasien.id_pasien')
            ->leftJoin('kamar', 'rawat_inap.id_kamar', '=', 'kamar.id_kamar')
            ->leftJoin('bangsal', 'kamar.id_bangsal', '=', 'bangsal.id_bangsal')
            ->where('rawat_inap.status', 'aktif')
            ->select(
                'rawat_inap.id_rawat',
                'rawat_inap.diagnosis_medis',
                'pasien.nama_pasien',
                'pasien.no_rm',
                'pasien.tgl_lahir',
                'kamar.no_kamar',
                'bangsal.nama_bangsal'
            )
            ->orderBy('pasien.nama_pasien');

        if (trim($this->cari) !== '') {
            $q = '%' . strtolower(trim($this->cari)) . '%';
            $query->where(function ($sub) use ($q) {
                $sub->whereRaw('LOWER(pasien.nama_pasien) LIKE ?', [$q])
                    ->orWhereRaw('LOWER(pasien.no_rm) LIKE ?', [$q])
                    ->orWhereRaw('LOWER(kamar.no_kamar) LIKE ?', [$q])
                    ->orWhereRaw('LOWER(bangsal.nama_bangsal) LIKE ?', [$q]);
            });
        }

        $semuaPasien = $query->get()->map(function ($row) use ($bbTerakhir, $skriningTerakhir, $edukasiCount, $peringatanAktif) {
            $row->bb_terakhir = $bbTerakhir->get($row->id_rawat);
            $row->skrining = $skriningTerakhir->get($row->id_rawat);
            $row->usia = $row->tgl_lahir ? Carbon::parse($row->tgl_lahir)->age : null;
            $row->jumlah_edukasi = $edukasiCount[$row->id_rawat] ?? 0;
            $row->ada_peringatan = isset($peringatanAktif[$row->id_rawat]) && $peringatanAktif[$row->id_rawat]->isNotEmpty();
            $row->status_filter = $row->jumlah_edukasi > 0 ? 'sudah_edukasi' : 'belum_edukasi';
            return $row;
        });

        $ringkasan = [
            'semua' => $semuaPasien->count(),
            'belum_edukasi' => $semuaPasien->where('status_filter', 'belum_edukasi')->count(),
            'sudah_edukasi' => $semuaPasien->where('status_filter', 'sudah_edukasi')->count(),
        ];

        if ($this->filterStatus !== 'semua') {
            $semuaPasien = $semuaPasien->where('status_filter', $this->filterStatus)->values();
        }

        return [
            'daftarPasien' => $semuaPasien,
            'ringkasan' => $ringkasan,
            'tanggalHariIni' => Carbon::now()->locale('id')->translatedFormat('D, d M Y'),
        ];
    }
};
?>

<div class="space-y-5 relative">
    @if($mode === 'daftar')
        {{-- HEADER DAFTAR MONITORING & EDUKASI --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs text-slate-500">Asuhan Gizi · Pemantauan Asupan, Berat Badan & Edukasi Pulang</p>
                <h1 class="text-2xl font-bold text-slate-900">Monitoring & Edukasi</h1>
            </div>
            <div class="bg-white border border-[#EFE6D5] rounded-2xl px-4 py-2 text-xs font-semibold text-slate-700">
                📅 {{ $tanggalHariIni }}
            </div>
        </div>

        {{-- FILTER & PENCARIAN --}}
        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="relative w-full sm:w-80">
                    <input type="text" wire:model.live.debounce.250ms="cari"
                        placeholder="Cari nama pasien, No. RM, atau kamar..."
                        class="input input-bordered input-sm w-full rounded-xl border-[#EFE6D5] text-xs">
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="text-slate-500 mr-1">Status Edukasi Pulang:</span>
                    @foreach([
                        'semua' => 'Semua (' . $ringkasan['semua'] . ')',
                        'belum_edukasi' => 'Belum lengkap (' . $ringkasan['belum_edukasi'] . ')',
                        'sudah_edukasi' => 'Sudah diedukasi (' . $ringkasan['sudah_edukasi'] . ')',
                    ] as $key => $label)
                        <button type="button" wire:click="$set('filterStatus', '{{ $key }}')"
                            class="px-3 py-1.5 rounded-lg font-semibold transition cursor-pointer {{ $filterStatus === $key ? 'bg-[#FADCE4] text-[#7A2841]' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- TABEL WORKLIST MONITORING & EDUKASI --}}
        <div class="bg-white border border-[#EFE6D5] rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#FBF5E8] text-slate-500 border-b border-[#EFE6D5]">
                        <tr>
                            <th class="py-3.5 px-3.5 font-bold">Pasien</th>
                            <th class="py-3.5 px-3 font-bold">No. RM</th>
                            <th class="py-3.5 px-3 font-bold">Kamar</th>
                            <th class="py-3.5 px-3 font-bold">BB Terakhir</th>
                            <th class="py-3.5 px-3 font-bold">Jadwal Re-skrining</th>
                            <th class="py-3.5 px-3 font-bold">Edukasi Pulang</th>
                            <th class="py-3.5 px-3.5 font-bold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFE6D5]/70">
                        @forelse($daftarPasien as $p)
                            <tr class="hover:bg-[#FBF5E8]/40 transition">
                                <td class="py-3.5 px-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full bg-[#FADCE4] text-[#7A2841] font-bold flex items-center justify-center uppercase shrink-0">
                                            {{ substr($p->nama_pasien, 0, 2) }}
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                                <span>{{ $p->nama_pasien }}</span>
                                                @if($p->ada_peringatan)
                                                    <span class="inline-block px-2 py-0.5 rounded-lg bg-[#FADCE4] text-[#7A2841] text-[10px] font-bold whitespace-nowrap">⚠️ Sisa &gt;50%</span>
                                                @endif
                                            </div>
                                            <div class="text-[11px] text-slate-500">
                                                {{ $p->usia ? $p->usia . ' th · ' : '' }}Dx: {{ $p->diagnosis_medis ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 font-medium text-slate-700 whitespace-nowrap">{{ $p->no_rm }}</td>
                                <td class="py-3.5 px-3 text-slate-700 whitespace-nowrap">{{ $p->nama_bangsal ?? '' }} {{ $p->no_kamar ?? '-' }}</td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    @if($p->bb_terakhir)
                                        <span class="font-bold text-slate-800">{{ $p->bb_terakhir->berat_badan }} kg</span>
                                        <span class="text-slate-400">({{ Carbon::parse($p->bb_terakhir->tanggal)->format('d M') }})</span>
                                    @else
                                        <span class="text-slate-400">Belum dicatat</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 text-slate-600 whitespace-nowrap">
                                    @if($p->skrining && $p->skrining->jadwal_reskrining)
                                        {{ Carbon::parse($p->skrining->jadwal_reskrining)->format('d M Y') }}
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    @if($p->jumlah_edukasi > 0)
                                        <span class="inline-block px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-bold">✓ {{ $p->jumlah_edukasi }} materi</span>
                                    @else
                                        <span class="inline-block px-2.5 py-1 rounded-lg bg-[#F9EED7] text-amber-950 font-semibold">Belum lengkap</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                    <button type="button" wire:click="bukaForm({{ $p->id_rawat }})"
                                        class="px-3.5 py-1.5 rounded-lg bg-[#FADCE4] text-[#7A2841] hover:bg-pink-200/80 font-bold cursor-pointer">
                                        Pantau & Edukasi
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-400">Tidak ada data pasien yang sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @else
        {{-- MODE FORM MONITORING & EDUKASI --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button type="button" wire:click="kembaliKeDaftar"
                    class="px-3.5 py-2 rounded-xl bg-white border border-[#EFE6D5] text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    ← Kembali ke Daftar
                </button>
                <div>
                    <p class="text-xs text-slate-500">Asuhan Gizi · {{ $pasien->nama_pasien ?? 'Pasien' }} · {{ $pasien->nama_bangsal ?? '' }} {{ $pasien->no_kamar ?? '' }}</p>
                    <h1 class="text-2xl font-bold text-slate-900">Monitoring & Edukasi</h1>
                </div>
            </div>
            @livewire('pasien.header-pencarian', ['idRawatAktif' => $id_rawat], key('search-monitoring-'.$id_rawat))
        </div>

        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-[#FADCE4] text-[#7A2841] font-bold flex items-center justify-center uppercase">
                    {{ substr($pasien->nama_pasien ?? 'PS', 0, 2) }}
                </div>
                <div>
                    <h2 class="font-bold text-base">{{ $pasien->nama_pasien ?? 'Pasien' }}</h2>
                    <p class="text-xs text-slate-500">RM {{ $pasien->no_rm ?? '-' }} · {{ $pasien->nama_bangsal ?? '' }} {{ $pasien->no_kamar ?? '' }} · {{ $pasien->diagnosis_medis ?? '-' }}</p>
                </div>
            </div>
        </div>

        @livewire('pasien.tab-asupan', ['idRawat' => (int) $id_rawat], key('sidebar-asupan-'.$id_rawat))
        @livewire('pasien.tab-edukasi', ['idRawat' => (int) $id_rawat], key('sidebar-edukasi-'.$id_rawat))

        {{-- FLOATING TOAST NOTIFIKASI + TOMBOL KEMBALI KE DAFTAR --}}
        @if($toast)
            <div class="fixed bottom-5 right-5 z-50 max-w-md w-full bg-white border-2 border-emerald-500 shadow-2xl rounded-2xl p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 font-bold flex items-center justify-center shrink-0 text-base">
                            ✓
                        </div>
                        <div class="space-y-2">
                            <div class="font-bold text-sm text-slate-900">{{ $toast['judul'] }}</div>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ $toast['pesan'] }}</p>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <button type="button" wire:click="kembaliKeDaftar"
                                    class="px-4 py-2 rounded-xl bg-[#4A2B40] text-white text-xs font-bold hover:opacity-95 cursor-pointer">
                                    Kembali ke Daftar Monitoring
                                </button>
                                <button type="button" wire:click="tutupToast"
                                    class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold hover:bg-slate-200 cursor-pointer">
                                    Tetap di Halaman Ini
                                </button>
                            </div>
                        </div>
                    </div>
                    <button type="button" wire:click="tutupToast" class="text-slate-400 hover:text-slate-600 text-sm font-bold cursor-pointer">✕</button>
                </div>
            </div>
        @endif
    @endif
</div>