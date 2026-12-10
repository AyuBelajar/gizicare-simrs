<?php

use App\Models\Bangsal;
use App\Models\RawatInap;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Halaman A7 Order Diet (standalone, dari menu samping). Milik Orang 4.
 *
 * Halaman dibuka dalam keadaan BELUM memilih pasien: yang tampil daftar
 * pasien rawat inap aktif beserta diet yang sedang berjalan. Ahli gizi
 * memilih dulu, baru formnya muncul.
 *
 * Form dan riwayatnya tetap memakai komponen yang sama dengan tab di
 * Detail Pasien, yaitu pasien.tab-order-diet, supaya logikanya satu tempat.
 */
new class extends Component
{
    public ?int $id_rawat = null;

    public string $cari = '';

    public string $idBangsal = '';

    public function mount($id_rawat = null): void
    {
        // Hanya terisi kalau pasiennya disebut di alamat, mis.
        // /gizi/order-diet/12 waktu datang dari halaman Detail Pasien.
        // Tidak lagi mengambil pasien pertama atau pasien terakhir
        // secara otomatis — itu bikin ahli gizi mengira sedang membuka
        // pasien yang tidak pernah dia pilih.
        $this->id_rawat = $id_rawat ? (int) $id_rawat : null;

        if ($this->id_rawat) {
            session(['pasien_gizi_aktif' => $this->id_rawat]);
        }
    }

    public function pilih(int $idRawat): void
    {
        $this->id_rawat = $idRawat;
        session(['pasien_gizi_aktif' => $idRawat]);
        unset($this->rawat);
    }

    public function gantiPasien(): void
    {
        $this->id_rawat = null;
        $this->cari = '';
        unset($this->rawat);
    }

    /** Dipakai kalau komponen pencarian lain mengirim pilihan pasien. */
    #[On('pasienDipilih')]
    public function dariPencarian(int $idRawat): void
    {
        $this->pilih($idRawat);
    }

    #[Computed]
    public function rawat()
    {
        return $this->id_rawat
            ? RawatInap::with(['pasien.alergi.alergen', 'kamar.bangsal'])->find($this->id_rawat)
            : null;
    }

    /** Pasien yang terakhir dibuka, ditawarkan sebagai jalan pintas. */
    #[Computed]
    public function terakhir()
    {
        $id = session('pasien_gizi_aktif');

        if (! $id || $id == $this->id_rawat) {
            return null;
        }

        return RawatInap::with('pasien')->aktif()->find($id);
    }

    /** Daftar pasien rawat inap aktif beserta diet yang sedang berjalan. */
    #[Computed]
    public function daftar(): array
    {
        $sql = "
            select r.id_rawat,
                   p.nama_pasien,
                   p.no_rm,
                   b.nama_bangsal,
                   k.no_kamar,
                   od.nama_diet,
                   od.nama_bentuk,
                   (select count(*) from pasien_alergi pa where pa.id_pasien = p.id_pasien) as jumlah_alergi
            from rawat_inap r
            join pasien p on p.id_pasien = r.id_pasien
            left join kamar k on k.id_kamar = r.id_kamar
            left join bangsal b on b.id_bangsal = k.id_bangsal
            left join lateral (
                select d.nama_diet, bm.nama_bentuk
                from order_diet o
                join jenis_diet d on d.id_diet = o.id_diet
                join bentuk_makanan bm on bm.id_bentuk = o.id_bentuk
                where o.id_rawat = r.id_rawat and o.status = 'aktif'
                order by o.id_order desc
                limit 1
            ) od on true
            where r.status = 'aktif'
        ";

        $ikatan = [];

        if ($kata = trim($this->cari)) {
            $sql .= " and (lower(p.nama_pasien) like :k1
                        or lower(p.no_rm) like :k2
                        or lower(coalesce(k.no_kamar, '')) like :k3
                        or lower(coalesce(b.nama_bangsal, '')) like :k4)";

            $pola = '%' . mb_strtolower($kata) . '%';
            $ikatan += ['k1' => $pola, 'k2' => $pola, 'k3' => $pola, 'k4' => $pola];
        }

        if ($this->idBangsal !== '') {
            $sql .= ' and k.id_bangsal = :bangsal';
            $ikatan['bangsal'] = (int) $this->idBangsal;
        }

        $sql .= ' order by b.nama_bangsal nulls last, k.no_kamar, p.nama_pasien limit 100';

        return DB::select($sql, $ikatan);
    }

    public function with(): array
    {
        return ['opsiBangsal' => Bangsal::orderBy('nama_bangsal')->get()];
    }
};
?>

<div class="space-y-5">

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="text-xs text-slate-500">
                Asuhan Gizi
                @if ($this->rawat)
                    · {{ $this->rawat->pasien->nama_pasien }}
                    · {{ $this->rawat->kamar?->bangsal?->nama_bangsal }} {{ $this->rawat->kamar?->no_kamar }}
                @else
                    · pilih pasien
                @endif
            </p>
            <h1 class="text-2xl font-bold text-slate-900">Order Diet</h1>
        </div>

        @if ($this->rawat)
            <button type="button" wire:click="gantiPasien"
                class="text-xs font-semibold px-4 py-2.5 rounded-xl border border-[#EFE6D5] bg-white hover:bg-[#FBF5E8] cursor-pointer">
                ← Ganti pasien
            </button>
        @endif
    </div>

    @if (! $this->rawat)

        {{-- ============ Keadaan awal: pilih pasien dulu ============ --}}

        @if ($this->terakhir)
            <div class="bg-[#FBF5E8] border border-[#EFE6D5] rounded-2xl px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-slate-600">
                    Terakhir kamu membuka <span class="font-bold text-slate-900">{{ $this->terakhir->pasien->nama_pasien }}</span>.
                </p>
                <button type="button" wire:click="pilih({{ $this->terakhir->id_rawat }})"
                    class="text-xs font-semibold px-4 py-2 rounded-xl bg-white border border-[#EFE6D5] hover:border-[#4A2B40] cursor-pointer">
                    Lanjutkan pasien ini
                </button>
            </div>
        @endif

        <div class="bg-white border border-[#EFE6D5] rounded-2xl overflow-hidden">
            <div class="p-5 pb-4 flex flex-wrap items-end gap-3">
                <div class="flex-1 min-w-56">
                    <label class="text-[11px] text-slate-500 block mb-1">Cari pasien</label>
                    <input type="text" wire:model.live.debounce.300ms="cari"
                        placeholder="Nama, No. RM, kamar, atau bangsal"
                        class="input input-bordered input-sm w-full rounded-xl border-[#EFE6D5] text-xs">
                </div>
                <div>
                    <label class="text-[11px] text-slate-500 block mb-1">Bangsal</label>
                    <select wire:model.live="idBangsal"
                        class="select select-bordered select-sm rounded-xl border-[#EFE6D5] text-xs">
                        <option value="">Semua bangsal</option>
                        @foreach ($opsiBangsal as $b)
                            <option value="{{ $b->id_bangsal }}">{{ $b->nama_bangsal }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="text-[11px] text-slate-400 ml-auto">
                    {{ count($this->daftar) }} pasien rawat inap aktif
                </p>
            </div>

            @if (empty($this->daftar))
                <p class="text-xs text-slate-400 text-center py-12">
                    Tidak ada pasien yang cocok. Coba kosongkan pencarian atau pilih semua bangsal.
                </p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="text-[11px] uppercase tracking-wide text-slate-500 bg-[#FBF5E8] border-y border-[#EFE6D5]">
                                <th class="py-3 px-5 font-bold">Pasien</th>
                                <th class="py-3 px-5 font-bold">Kamar</th>
                                <th class="py-3 px-5 font-bold">Diet aktif</th>
                                <th class="py-3 px-5 font-bold">Alergi</th>
                                <th class="py-3 px-5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EFE6D5]">
                            @foreach ($this->daftar as $p)
                                <tr class="hover:bg-[#FBF5E8]/60">
                                    <td class="py-3 px-5">
                                        <div class="font-semibold text-slate-800">{{ $p->nama_pasien }}</div>
                                        <div class="text-[11px] text-slate-500">RM {{ $p->no_rm }}</div>
                                    </td>
                                    <td class="py-3 px-5 text-slate-600 whitespace-nowrap">
                                        {{ $p->nama_bangsal ?? '—' }} {{ $p->no_kamar }}
                                    </td>
                                    <td class="py-3 px-5">
                                        @if ($p->nama_diet)
                                            <span class="text-slate-700">{{ $p->nama_diet }}</span>
                                            <span class="text-slate-400">· {{ $p->nama_bentuk }}</span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full bg-[#F9EED7] text-amber-950 text-[11px] font-bold">
                                                Belum ada order
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-5">
                                        @if ($p->jumlah_alergi > 0)
                                            <span class="px-2.5 py-1 rounded-full bg-rose-50 border border-rose-200 text-rose-800 text-[11px] font-bold">
                                                {{ $p->jumlah_alergi }} alergen
                                            </span>
                                        @else
                                            <span class="text-[11px] text-slate-400">—</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-5 text-right">
                                        <button type="button" wire:click="pilih({{ $p->id_rawat }})"
                                            class="text-xs font-semibold px-4 py-2 rounded-xl bg-[#4A2B40] text-white hover:opacity-95 cursor-pointer whitespace-nowrap">
                                            {{ $p->nama_diet ? 'Ubah diet' : 'Buat order' }}
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    @else

        {{-- ============ Pasien terpilih: kartu identitas + form ============ --}}

        <div class="bg-white border border-[#EFE6D5] rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-[#FADCE4] text-[#7A2841] font-bold flex items-center justify-center uppercase">
                    {{ \Illuminate\Support\Str::of($this->rawat->pasien->nama_pasien)->substr(0, 2) }}
                </div>
                <div>
                    <h2 class="font-bold text-base">{{ $this->rawat->pasien->nama_pasien }}</h2>
                    <p class="text-xs text-slate-500">
                        {{ $this->rawat->pasien->no_rm }}
                        · {{ $this->rawat->kamar?->bangsal?->nama_bangsal }} {{ $this->rawat->kamar?->no_kamar }}
                        · Dx: {{ $this->rawat->diagnosis_medis ?? '-' }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                @forelse ($this->rawat->pasien->alergi as $a)
                    <span class="px-3 py-1.5 rounded-full bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                        Alergi {{ $a->alergen?->nama_alergen }}
                    </span>
                @empty
                    <span class="px-3 py-1.5 rounded-full bg-slate-100 text-slate-500 text-xs">Tidak ada alergi tercatat</span>
                @endforelse
            </div>
        </div>

        @livewire('pasien.tab-order-diet', ['idRawat' => $this->id_rawat], key('order-diet-'.$this->id_rawat))

    @endif
</div>
