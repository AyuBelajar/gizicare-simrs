<?php

namespace App\Livewire\Pasien;

use App\Models\BentukMakanan;
use App\Models\JenisDiet;
use App\Models\OrderDiet;
use App\Models\RiwayatOrderDiet;
use App\Services\PeringatanService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Mary\Traits\Toast;

/**
 * Tab Order Diet di halaman Detail Pasien (A7). Milik Orang 4.
 *
 * Aturan yang dijaga di sini: satu pasien hanya boleh punya SATU order aktif.
 * Saat diet diubah, order lama ditutup dulu (status selesai + tgl_selesai),
 * baru order baru dibuat, lalu perubahannya dicatat di riwayat_order_diet.
 */
class TabOrderDiet extends Component
{
    use Toast;

    public int $idRawat;

    public ?int $id_diet = null;
    public ?int $id_bentuk = null;
    public string $tgl_mulai = '';
    public ?string $tgl_selesai = null;
    public string $catatan = '';

    public function mount(int $idRawat): void
    {
        $this->idRawat = $idRawat;
        $this->tgl_mulai = today()->toDateString();

        // Form diisi dari diet yang sedang berjalan, supaya ahli gizi
        // tinggal mengubah bagian yang perlu saja.
        if ($aktif = $this->dietAktif) {
            $this->id_diet = $aktif->id_diet;
            $this->id_bentuk = $aktif->id_bentuk;
            $this->catatan = (string) $aktif->catatan;
        }
    }

    #[Computed]
    public function dietAktif(): ?OrderDiet
    {
        return OrderDiet::with(['jenisDiet', 'bentukMakanan', 'ahliGizi'])
            ->where('id_rawat', $this->idRawat)
            ->aktif()
            ->first();
    }

    /**
     * Bentrok antara alergen pasien dan menu siklus hari ini untuk diet
     * yang sedang dipilih. Dihitung ulang tiap kali pilihan diet berubah,
     * jadi peringatannya muncul SEBELUM ahli gizi menekan Simpan.
     */
    #[Computed]
    public function bentrok(): array
    {
        return app(PeringatanService::class)
            ->cariBentrokAlergi($this->idRawat, $this->id_diet ? (int) $this->id_diet : null, $this->tgl_mulai);
    }

    /** Isi form dengan diet yang berlaku kemarin, tanpa langsung menyimpan. */
    public function salinDietKemarin(): void
    {
        $kemarin = today()->subDay()->toDateString();

        // Sengaja tidak memakai scope berlakuPada(), karena scope itu hanya
        // melihat order berstatus aktif, sedangkan diet kemarin biasanya
        // sudah berstatus selesai setelah diganti.
        $order = OrderDiet::where('id_rawat', $this->idRawat)
            ->whereDate('tgl_mulai', '<=', $kemarin)
            ->where(function ($q) use ($kemarin) {
                $q->whereNull('tgl_selesai')->orWhereDate('tgl_selesai', '>=', $kemarin);
            })
            ->orderByDesc('id_order')
            ->first();

        if (! $order) {
            $this->warning('Tidak ada diet yang tercatat untuk kemarin.');

            return;
        }

        $this->id_diet = $order->id_diet;
        $this->id_bentuk = $order->id_bentuk;
        $this->catatan = (string) $order->catatan;
        unset($this->bentrok);

        $this->info('Diet kemarin disalin ke form. Periksa dulu, lalu tekan Simpan.');
    }

    protected function rules(): array
    {
        return [
            'id_diet' => ['required', 'integer', 'exists:jenis_diet,id_diet'],
            'id_bentuk' => ['required', 'integer', 'exists:bentuk_makanan,id_bentuk'],
            'tgl_mulai' => ['required', 'date'],
            'tgl_selesai' => ['nullable', 'date', 'after_or_equal:tgl_mulai'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'id_diet.required' => 'Pilih jenis diet dulu.',
            'id_bentuk.required' => 'Pilih bentuk makanan dulu.',
            'tgl_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tgl_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ];
    }

    public function simpan(): void
    {
        $this->validate();

        $lama = $this->dietAktif;

        if ($lama && ! $this->adaPerubahan($lama)) {
            $this->warning('Tidak ada yang berubah dari diet yang sedang berjalan.');

            return;
        }

        $ringkasan = $this->ringkasanPerubahan($lama);

        DB::transaction(function () use ($lama, $ringkasan) {
            // Urutannya tidak boleh dibalik. Order lama harus berhenti aktif
            // lebih dulu, karena database melarang dua order aktif pada satu
            // rawat inap (partial unique index di migration order_diet).
            $lama?->update([
                'status' => 'selesai',
                'tgl_selesai' => $lama->tgl_selesai?->toDateString() ?? $this->tgl_mulai,
            ]);

            $baru = OrderDiet::create([
                'id_rawat' => $this->idRawat,
                'id_diet' => $this->id_diet,
                'id_bentuk' => $this->id_bentuk,
                'id_user' => Auth::id(),
                'tgl_mulai' => $this->tgl_mulai,
                'tgl_selesai' => $this->tgl_selesai ?: null,
                'status' => 'aktif',
                'catatan' => trim($this->catatan) ?: null,
            ]);

            RiwayatOrderDiet::create([
                'id_order' => $baru->id_order,
                'id_user' => Auth::id(),
                'perubahan' => $ringkasan,
            ]);
        });

        // Bentrok alergi dicatat SETELAH order tersimpan, supaya peringatannya
        // menggambarkan diet yang benar-benar berlaku, bukan yang batal disimpan.
        $bentrok = $this->bentrok;

        unset($this->dietAktif, $this->bentrok);

        if ($bentrok) {
            app(PeringatanService::class)->catatBentrokAlergi($this->idRawat, $bentrok);
            $this->warning('Order diet tersimpan, tetapi bentrok alergi dicatat sebagai peringatan.');

            return;
        }

        $this->success('Order diet tersimpan.');
    }

    /** Benarkah ada yang berubah dibanding order yang sedang aktif? */
    private function adaPerubahan(OrderDiet $lama): bool
    {
        return (int) $lama->id_diet !== (int) $this->id_diet
            || (int) $lama->id_bentuk !== (int) $this->id_bentuk
            || (string) $lama->catatan !== trim($this->catatan)
            || $lama->tgl_selesai?->toDateString() !== ($this->tgl_selesai ?: null);
    }

    /** Kalimat yang tampil di kartu riwayat, mis. "DM 1900 Biasa -> DM 1700 Lunak". */
    private function ringkasanPerubahan(?OrderDiet $lama): string
    {
        $baru = JenisDiet::find($this->id_diet)?->nama_diet
            . ' ' . BentukMakanan::find($this->id_bentuk)?->nama_bentuk;

        if (! $lama) {
            return 'Order awal: ' . trim($baru);
        }

        return trim($lama->jenisDiet?->nama_diet . ' ' . $lama->bentukMakanan?->nama_bentuk)
            . ' → ' . trim($baru);
    }

    public function render()
    {
        return view('livewire.pasien.tab-order-diet', [
            'opsiDiet' => JenisDiet::orderBy('nama_diet')->get(),
            'opsiBentuk' => BentukMakanan::orderBy('id_bentuk')->get(),
            'riwayat' => RiwayatOrderDiet::with('ahliGizi')
                ->whereIn('id_order', OrderDiet::where('id_rawat', $this->idRawat)->pluck('id_order'))
                ->orderByDesc('waktu')
                ->get(),
        ]);
    }
}
