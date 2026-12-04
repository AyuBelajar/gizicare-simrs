<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Audit Log')]
class LihatAuditLog extends Component
{
    use WithPagination;

    // Pencarian langsung (kanan atas)
    public string $cari = '';

    // Isian filter (baru berlaku setelah tombol "Terapkan")
    public ?int $pilihUser = null;
    public ?string $pilihTabel = '';
    public ?string $pilihTanggal = '';

    // Filter yang sedang berlaku
    public ?int $filterUser = null;
    public string $filterTabel = '';
    public string $filterTanggal = '';

    public function mount(): void
    {
        $this->pilihTanggal = $this->filterTanggal = today()->toDateString();
    }

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    public function terapkan(): void
    {
        $this->filterUser    = $this->pilihUser ?: null;
        $this->filterTabel   = $this->pilihTabel ?? '';
        $this->filterTanggal = $this->pilihTanggal ?? '';
        $this->resetPage();
    }

    public function reset_filter(): void
    {
        $this->pilihUser = $this->filterUser = null;
        $this->pilihTabel = $this->filterTabel = '';
        $this->pilihTanggal = $this->filterTanggal = today()->toDateString();
        $this->cari = '';
        $this->resetPage();
    }

    /**
     * Query dasar, dipakai tabel dan ekspor supaya hasilnya sama.
     */
    private function query(): Builder
    {
        return AuditLog::query()
            ->with('user')
            ->when($this->filterUser, fn ($q) => $q->where('id_user', $this->filterUser))
            ->when($this->filterTabel, fn ($q) => $q->where('tabel_terkait', $this->filterTabel))
            ->when($this->filterTanggal, fn ($q) => $q->whereDate('created_at', $this->filterTanggal))
            ->when($this->cari, function ($q) {
                $kata = "%{$this->cari}%";
                $q->where(fn ($q) => $q
                    ->where('aksi', 'ilike', $kata)
                    ->orWhere('tabel_terkait', 'ilike', $kata)
                    ->orWhere('data_before', 'ilike', $kata)
                    ->orWhere('data_after', 'ilike', $kata)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'ilike', $kata)));
            })
            ->latest('created_at')
            ->latest('id_log');
    }

    /**
     * Ekspor hasil filter ke file CSV (bisa dibuka di Excel).
     */
    public function ekspor()
    {
        $logs = $this->query()->get();
        $namaFile = 'audit-log-' . ($this->filterTanggal ?: 'semua') . '.csv';

        return response()->streamDownload(function () use ($logs) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF");   // supaya Excel membaca huruf dengan benar
            fputcsv($f, ['Waktu', 'Pengguna', 'Aksi', 'Tabel', 'ID Record', 'Data sebelum', 'Data sesudah', 'IP'], ';');

            foreach ($logs as $log) {
                fputcsv($f, [
                    $log->created_at->format('Y-m-d H:i:s'),
                    $log->user?->name ?? 'Sistem',
                    $log->aksi,
                    $log->tabel_terkait,
                    $log->id_record,
                    $log->data_before,
                    $log->data_after,
                    $log->ip_address,
                ], ';');
            }

            fclose($f);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Ubah isi data_before / data_after menjadi baris-baris yang mudah dibaca.
     * Hasil: [ ['kolom' => ..., 'sebelum' => ..., 'sesudah' => ...], ... ]
     */
    public function rincian(AuditLog $log): array
    {
        $sebelum = json_decode($log->data_before ?? '', true);
        $sesudah = json_decode($log->data_after ?? '', true);

        // Bukan JSON (misalnya "Login berhasil")
        if (! is_array($sebelum) && ! is_array($sesudah)) {
            return [['kolom' => null, 'sebelum' => null, 'sesudah' => $log->data_after ?? '–']];
        }

        $sebelum = is_array($sebelum) ? $sebelum : [];
        $sesudah = is_array($sesudah) ? $sesudah : [];

        $baris = [];

        if ($log->aksi === 'Ubah') {
            foreach ($sesudah as $kolom => $nilai) {
                $baris[] = [
                    'kolom'   => $kolom,
                    'sebelum' => $this->format($sebelum[$kolom] ?? null),
                    'sesudah' => $this->format($nilai),
                ];
            }
        } else {
            // Tambah / Hapus: tampilkan maksimal 3 kolom pertama sebagai ringkasan
            $data = $log->aksi === 'Hapus' ? $sebelum : $sesudah;
            $data = collect($data)->except(['deleted_at'])->take(3);

            foreach ($data as $kolom => $nilai) {
                $baris[] = ['kolom' => $kolom, 'sebelum' => null, 'sesudah' => $this->format($nilai)];
            }
        }

        return $baris;
    }

    private function format($nilai): string
    {
        return match (true) {
            $nilai === null   => '–',
            is_bool($nilai)   => $nilai ? 'true' : 'false',
            is_array($nilai)  => json_encode($nilai, JSON_UNESCAPED_UNICODE),
            default           => (string) $nilai,
        };
    }

    public function render()
    {
        $logs = $this->query()->paginate(15);

        $judul = $this->filterTanggal === today()->toDateString()
            ? 'Aktivitas hari ini'
            : ($this->filterTanggal
                ? 'Aktivitas ' . \Carbon\Carbon::parse($this->filterTanggal)->translatedFormat('j M Y')
                : 'Semua aktivitas');

        return view('livewire.admin.lihat-audit-log', [
            'logs'      => $logs,
            'judul'     => $judul,
            'opsiUser'  => User::withTrashed()->orderBy('name')->get()
                ->map(fn ($u) => ['id' => $u->id_user, 'name' => $u->name])->all(),
            'opsiTabel' => AuditLog::query()->select('tabel_terkait')->distinct()
                ->orderBy('tabel_terkait')->pluck('tabel_terkait')
                ->map(fn ($t) => ['id' => $t, 'name' => $t])->all(),
            'warnaAksi' => [
                'Tambah' => 'badge-success',
                'Ubah'   => 'badge-warning',
                'Hapus'  => 'badge-error',
                'Login'  => 'badge-accent',
            ],
        ]);
    }
}