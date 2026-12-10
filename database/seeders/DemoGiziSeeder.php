<?php

namespace Database\Seeders;

use App\Services\PeringatanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Seeder khusus untuk DEMO. Dibuat Orang 4.
 *
 * Tujuannya membuat dashboard dan laporan terlihat hidup saat direkam:
 * pasien masuk tersebar beberapa minggu, sebagian sudah pulang, skrining
 * ada yang tepat waktu ada yang telat, sisa makanan terisi tiap hari,
 * dan beberapa pasien memicu peringatan otomatis.
 *
 * SIFATNYA MENAMBAH, bukan menghapus. Tidak ada truncate di sini, jadi
 * data yang sudah ada tidak hilang. Tetapi seeder ini MENGUBAH tanggal
 * masuk dan memulangkan sebagian pasien, dan database dipakai berlima —
 * jadi umumkan dulu di grup sebelum menjalankannya.
 *
 * Jalankan: php artisan db:seed --class=DemoGiziSeeder
 */
class DemoGiziSeeder extends Seeder
{
    /** Berapa hari ke belakang sisa makanan diisi. */
    private const HARI_SISA = 10;

    public function run(): void
    {
        $idUser = DB::table('users')->where('role', 'ahli_gizi')->value('id_user')
            ?? DB::table('users')->value('id_user');

        if (! $idUser) {
            $this->command->error('Belum ada akun pengguna. Jalankan seeder utama dulu.');

            return;
        }

        $waktu = DB::table('waktu_makan')->orderBy('jam')->pluck('id_waktu')->all();
        $diet = DB::table('jenis_diet')->pluck('id_diet')->all();
        $bentuk = DB::table('bentuk_makanan')->pluck('id_bentuk')->all();

        if (! $waktu || ! $diet || ! $bentuk) {
            $this->command->error('Master data (waktu makan / jenis diet / bentuk makanan) masih kosong.');

            return;
        }

        $this->sebarTanggalMasuk();
        $this->pulangkanSebagian();
        $this->isiSkrining($idUser);
        $this->isiOrderDiet($idUser, $diet, $bentuk);
        $this->isiSisaMakanan($idUser, $waktu);
        $this->isiEdukasi($idUser);

        // Biar peringatan muncul lewat jalur yang sebenarnya, bukan ditulis manual.
        app(PeringatanService::class)->cekSisaMakanan(
            DB::table('rawat_inap')->pluck('id_rawat')->all()
        );

        $this->command->info('Seeder demo selesai. Buka Dashboard Kepala dan pilih periode 3 bulan terakhir.');
    }

    /** Tanggal masuk disebar 6 minggu ke belakang supaya grafik per minggu ada isinya. */
    private function sebarTanggalMasuk(): void
    {
        $rentang = DB::table('rawat_inap')
            ->selectRaw('max(tgl_masuk)::date - min(tgl_masuk)::date as hari')
            ->value('hari');

        if ((int) $rentang >= 20) {
            $this->command->line('Tanggal masuk sudah tersebar, dilewati.');

            return;
        }

        foreach (DB::table('rawat_inap')->pluck('id_rawat') as $i => $id) {
            DB::table('rawat_inap')->where('id_rawat', $id)->update([
                'tgl_masuk' => today()->subDays(rand(1, 42))->setTime(rand(6, 21), rand(0, 59)),
            ]);
        }

        $this->command->line('Tanggal masuk disebar 6 minggu ke belakang.');
    }

    /** Sepertiga pasien dipulangkan, supaya kartu "Edukasi sebelum pulang" ada isinya. */
    private function pulangkanSebagian(): void
    {
        $kandidat = DB::table('rawat_inap')
            ->where('status', 'aktif')
            ->whereDate('tgl_masuk', '<=', today()->subDays(4))
            ->inRandomOrder()
            ->limit(10)
            ->get(['id_rawat', 'tgl_masuk']);

        foreach ($kandidat as $r) {
            $keluar = Carbon::parse($r->tgl_masuk)->addDays(rand(3, 9));

            if ($keluar->isFuture()) {
                $keluar = today()->subDay();
            }

            DB::table('rawat_inap')->where('id_rawat', $r->id_rawat)->update([
                'status' => 'pulang',
                'tgl_keluar' => $keluar,
            ]);
        }

        $this->command->line($kandidat->count() . ' pasien ditandai sudah pulang.');
    }

    /** Skrining untuk episode yang belum punya. 85% tepat waktu, 35% berisiko. */
    private function isiSkrining(int $idUser): void
    {
        $belum = DB::table('rawat_inap as r')
            ->whereRaw('not exists (select 1 from skrining_gizi s where s.id_rawat = r.id_rawat)')
            ->get(['r.id_rawat', 'r.tgl_masuk']);

        $baris = [];

        foreach ($belum as $r) {
            $masuk = Carbon::parse($r->tgl_masuk);
            $tepatWaktu = rand(1, 100) <= 85;
            $berisiko = rand(1, 100) <= 35;

            $baris[] = [
                'id_rawat' => $r->id_rawat,
                'id_user' => $idUser,
                'instrumen' => 'MST',
                'skor' => $berisiko ? rand(2, 5) : rand(0, 1),
                'status_risiko' => $berisiko ? 'berisiko' : 'tidak_berisiko',
                'tanggal' => $tepatWaktu
                    ? $masuk->copy()->addHours(rand(2, 20))
                    : $masuk->copy()->addHours(rand(26, 60)),
                'jadwal_reskrining' => $berisiko ? null : $masuk->copy()->addDays(7)->toDateString(),
            ];
        }

        foreach (array_chunk($baris, 100) as $potongan) {
            DB::table('skrining_gizi')->insert($potongan);
        }

        $this->command->line(count($baris) . ' skrining ditambahkan.');
    }

    /** Order diet aktif untuk pasien yang masih dirawat tapi belum punya order. */
    private function isiOrderDiet(int $idUser, array $diet, array $bentuk): void
    {
        $belum = DB::table('rawat_inap as r')
            ->where('r.status', 'aktif')
            ->whereRaw("not exists (select 1 from order_diet o where o.id_rawat = r.id_rawat and o.status = 'aktif')")
            ->get(['r.id_rawat', 'r.tgl_masuk']);

        $baris = [];

        foreach ($belum as $r) {
            $baris[] = [
                'id_rawat' => $r->id_rawat,
                'id_diet' => $diet[array_rand($diet)],
                'id_bentuk' => $bentuk[array_rand($bentuk)],
                'id_user' => $idUser,
                'tgl_mulai' => Carbon::parse($r->tgl_masuk)->toDateString(),
                'tgl_selesai' => null,
                'status' => 'aktif',
                'catatan' => null,
            ];
        }

        foreach (array_chunk($baris, 100) as $potongan) {
            DB::table('order_diet')->insert($potongan);
        }

        $this->command->line(count($baris) . ' order diet ditambahkan.');
    }

    /**
     * Sisa makanan sepuluh hari terakhir, tiap waktu makan.
     * Tiga pasien sengaja dibuat sisa tinggi berturut-turut supaya
     * peringatan otomatis benar-benar muncul saat demo.
     */
    private function isiSisaMakanan(int $idUser, array $waktu): void
    {
        $semua = DB::table('rawat_inap')->get(['id_rawat', 'tgl_masuk', 'tgl_keluar']);
        $bermasalah = $semua->random(min(3, $semua->count()))->pluck('id_rawat')->all();

        $baris = [];

        foreach ($semua as $r) {
            $mulai = Carbon::parse($r->tgl_masuk)->startOfDay();
            $selesai = $r->tgl_keluar ? Carbon::parse($r->tgl_keluar)->startOfDay() : today();

            if ($mulai->lt(today()->subDays(self::HARI_SISA))) {
                $mulai = today()->subDays(self::HARI_SISA);
            }

            if ($mulai->gt($selesai)) {
                continue;
            }

            for ($hari = $mulai->copy(); $hari->lte($selesai); $hari->addDay()) {
                $sisaHariIni = $hari->diffInDays($selesai, false);

                foreach ($waktu as $idWaktu) {
                    // Tiga hari terakhir pasien bermasalah: selalu di atas 50%.
                    $skor = in_array($r->id_rawat, $bermasalah, true) && $sisaHariIni <= 0
                        ? [75, 100][rand(0, 1)]
                        : $this->skorWajar();

                    $baris[] = [
                        'id_rawat' => $r->id_rawat,
                        'id_waktu' => $idWaktu,
                        'id_user' => $idUser,
                        'tanggal' => $hari->toDateString(),
                        'skor_sisa' => $skor,
                    ];
                }
            }
        }

        foreach (array_chunk($baris, 300) as $potongan) {
            DB::table('sisa_makanan')->insertOrIgnore($potongan);
        }

        $this->command->line(count($baris) . ' catatan sisa makanan ditambahkan.');
    }

    /** Sebagian besar pasien yang pulang sudah diedukasi, sebagian belum. */
    private function isiEdukasi(int $idUser): void
    {
        $pulang = DB::table('rawat_inap as r')
            ->where('r.status', 'pulang')
            ->whereRaw('not exists (select 1 from edukasi_gizi e where e.id_rawat = r.id_rawat)')
            ->get(['r.id_rawat', 'r.tgl_keluar']);

        $materi = [
            'Pengaturan makan diabetes di rumah',
            'Diet rendah garam untuk hipertensi',
            'Makanan tinggi protein pascaoperasi',
            'Pemilihan bahan makanan sehari-hari',
        ];

        $baris = [];

        foreach ($pulang as $r) {
            if (rand(1, 100) > 80) {
                continue;   // sebagian sengaja dibiarkan belum diedukasi
            }

            $baris[] = [
                'id_rawat' => $r->id_rawat,
                'id_user' => $idUser,
                'materi' => $materi[array_rand($materi)],
                'tanggal' => Carbon::parse($r->tgl_keluar)->subHours(rand(2, 12)),
            ];
        }

        foreach (array_chunk($baris, 100) as $potongan) {
            DB::table('edukasi_gizi')->insert($potongan);
        }

        $this->command->line(count($baris) . ' catatan edukasi ditambahkan.');
    }

    /** Sebagian besar pasien sisanya sedikit; sesekali besar. */
    private function skorWajar(): int
    {
        $undi = rand(1, 100);

        return match (true) {
            $undi <= 45 => 0,
            $undi <= 75 => 25,
            $undi <= 90 => 50,
            $undi <= 97 => 75,
            default => 100,
        };
    }
}
