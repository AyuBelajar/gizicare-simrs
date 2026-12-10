<?php

use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\DB;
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

    #[On('asesmenDisimpan')]
    public function tampilkanNotifAsesmen(): void
    {
        $this->toast = [
            'judul' => 'Asesmen ADIME berhasil disimpan!',
            'pesan' => 'Diagnosis gizi, kebutuhan energi & makronutrien telah diperbarui. Lanjutkan ke tahap berikutnya:',
            'url_diet' => '/gizi/order-diet',
            'url_monitoring' => "/gizi/monitoring/{$this->id_rawat}",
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

        $skriningTerakhir = DB::table('skrining_gizi')
            ->orderByDesc('tanggal')
            ->get()
            ->unique('id_rawat')
            ->keyBy('id_rawat');

        $asesmenTerakhir = DB::table('asesmen_gizi')
            ->orderByDesc('tanggal')
            ->get()
            ->unique('id_rawat')
            ->keyBy('id_rawat');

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

        $semuaPasien = $query->get()->map(function ($row) use ($skriningTerakhir, $asesmenTerakhir) {
            $row->skrining = $skriningTerakhir->get($row->id_rawat);
            $row->asesmen = $asesmenTerakhir->get($row->id_rawat);
            $row->usia = $row->tgl_lahir ? Carbon::parse($row->tgl_lahir)->age : null;
            $row->status_filter = $row->asesmen ? 'sudah_adime' : 'perlu_adime';
            return $row;
        })->sortByDesc(function ($row) {
            return ($row->skrining && $row->skrining->status_risiko === 'berisiko') ? 1 : 0;
        })->values();

        $ringkasan = [
            'semua' => $semuaPasien->count(),
            'perlu_adime' => $semuaPasien->where('status_filter', 'perlu_adime')->count(),
            'sudah_adime' => $semuaPasien->where('status_filter', 'sudah_adime')->count(),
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
        {{-- HEADER DAFTAR ASESMEN ADIME --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs text-slate-500">Asuhan Gizi · Daftar Asesmen & Terapi Diet (ADIME)</p>
                <h1 class="text-2xl font-bold text-slate-900">Asesmen Gizi (ADIME)</h1>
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
                    <span class="text-slate-500 mr-1">Status ADIME:</span>
                    @foreach([
                        'semua' => 'Semua (' . $ringkasan['semua'] . ')',
                        'perlu_adime' => 'Belum diasesmen (' . $ringkasan['perlu_adime'] . ')',
                        'sudah_adime' => 'Sudah diasesmen (' . $ringkasan['sudah_adime'] . ')',
                    ] as $key => $label)
                        <button type="button" wire:click="$set('filterStatus', '{{ $key }}')"
                            class="px-3 py-1.5 rounded-lg font-semibold transition cursor-pointer {{ $filterStatus === $key ? 'bg-[#FADCE4] text-[#7A2841]' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- TABEL WORKLIST ADIME --}}
        <div class="bg-white border border-[#EFE6D5] rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#FBF5E8] text-slate-500 border-b border-[#EFE6D5]">
                        <tr>
                            <th class="py-3.5 px-3.5 font-bold">Pasien</th>
                            <th class="py-3.5 px-3 font-bold">No. RM</th>
                            <th class="py-3.5 px-3 font-bold">Kamar</th>
                            <th class="py-3.5 px-3 font-bold">Hasil Skrining</th>
                            <th class="py-3.5 px-3 font-bold">Antropometri & Target</th>
                            <th class="py-3.5 px-3 font-bold">Status ADIME</th>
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
                                            <div class="font-bold text-slate-900">{{ $p->nama_pasien }}</div>
                                            <div class="text-[11px] text-slate-500">
                                                {{ $p->usia ? $p->usia . ' th · ' : '' }}Dx: {{ $p->diagnosis_medis ?? '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 font-medium text-slate-700 whitespace-nowrap">{{ $p->no_rm }}</td>
                                <td class="py-3.5 px-3 text-slate-700 whitespace-nowrap">{{ $p->nama_bangsal ?? '' }} {{ $p->no_kamar ?? '-' }}</td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    @if($p->skrining)
                                        <span class="inline-block px-2.5 py-1 rounded-lg font-bold {{ $p->skrining->status_risiko === 'berisiko' ? 'bg-[#FADCE4] text-[#7A2841]' : 'bg-[#D4EFFC] text-[#1E4E68]' }}">
                                            {{ $p->skrining->instrumen }} · Skor {{ $p->skrining->skor }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">Belum diskrining</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3">
                                    @if($p->asesmen)
                                        <div class="font-bold text-slate-800 whitespace-nowrap">IMT {{ $p->asesmen->imt }} · {{ number_format($p->asesmen->kebutuhan_energi, 0) }} kkal</div>
                                        <div class="text-[11px] text-slate-500 truncate max-w-xs">{{ $p->asesmen->diagnosis_gizi }}</div>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3 whitespace-nowrap">
                                    @if($p->asesmen)
                                        <span class="inline-block px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 font-bold">
                                            ✓ Final ({{ Carbon::parse($p->asesmen->tanggal)->format('d M') }})
                                        </span>
                                    @else
                                        <span class="inline-block px-2.5 py-1 rounded-lg bg-[#F9EED7] text-amber-950 font-semibold">Belum diasesmen</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-3.5 text-center whitespace-nowrap">
                                    <button type="button" wire:click="bukaForm({{ $p->id_rawat }})"
                                        class="px-3.5 py-1.5 rounded-lg font-bold cursor-pointer {{ $p->asesmen ? 'bg-[#F9EED7] text-amber-950 hover:bg-amber-200/70' : 'bg-[#FADCE4] text-[#7A2841] hover:bg-pink-200/80' }}">
                                        {{ $p->asesmen ? 'Revisi ADIME' : 'Buat ADIME' }}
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
        {{-- MODE FORM ASESMEN ADIME --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button type="button" wire:click="kembaliKeDaftar"
                    class="px-3.5 py-2 rounded-xl bg-white border border-[#EFE6D5] text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    ← Kembali ke Daftar
                </button>
                <div>
                    <p class="text-xs text-slate-500">Asuhan Gizi · {{ $pasien->nama_pasien ?? 'Pasien' }} · {{ $pasien->nama_bangsal ?? '' }} {{ $pasien->no_kamar ?? '' }}</p>
                    <h1 class="text-2xl font-bold text-slate-900">Asesmen Gizi (ADIME)</h1>
                </div>
            </div>
            @livewire('pasien.header-pencarian', ['idRawatAktif' => $id_rawat], key('search-asesmen-'.$id_rawat))
        </div>

        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-[#FADCE4] text-[#7A2841] font-bold flex items-center justify-center uppercase">
                    {{ substr($pasien->nama_pasien ?? 'PS', 0, 2) }}
                </div>
                <div>
                    <h2 class="font-bold text-base">{{ $pasien->nama_pasien ?? 'Pasien' }} <span class="text-xs font-normal text-slate-500">· {{ $pasien->no_rm ?? '-' }} · {{ $pasien->nama_bangsal ?? '' }} {{ $pasien->no_kamar ?? '' }}</span></h2>
                    <p class="text-xs text-slate-500">Dx medis: {{ $pasien->diagnosis_medis ?? '-' }}</p>
                </div>
            </div>
        </div>

        @livewire('pasien.tab-asesmen', ['idRawat' => (int) $id_rawat], key('sidebar-asesmen-'.$id_rawat))

        {{-- FLOATING TOAST NOTIFIKASI + TOMBOL LANJUT LANGSUNG --}}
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
                                <a href="{{ $toast['url_diet'] }}"
                                    class="px-3.5 py-2 rounded-xl bg-[#4A2B40] text-white text-xs font-bold hover:opacity-95 shadow-sm">
                                    Lanjut Order Diet →
                                </a>
                                <a href="{{ $toast['url_monitoring'] }}"
                                    class="px-3.5 py-2 rounded-xl bg-[#FADCE4] text-[#7A2841] text-xs font-bold hover:bg-pink-200/80">
                                    Monitoring & Edukasi →
                                </a>
                            </div>
                        </div>
                    </div>
                    <button type="button" wire:click="tutupToast" class="text-slate-400 hover:text-slate-600 text-sm font-bold cursor-pointer">✕</button>
                </div>
            </div>
        @endif
    @endif
</div>