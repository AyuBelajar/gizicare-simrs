# GiziCare — SIMRS Modul Gizi Rawat Inap

Tugas EAS mata kuliah **Sistem Informasi Manajemen Rumah Sakit**. Modul: **Gizi Rawat Inap** · Kelompok: *Kelompok 2* Kelas C

Anggota kelompok:

1. Annisa Fitri Ayu (5049231032) — Lead, akun & admin
2. Syarifah Aura Rabbani (5049231025) — Data pasien & master data
3. Farrelyna Savaqurin Ain (5049231041) — Asuhan gizi
4. Aura Vega Nisaa Putri (5049231022) — Order diet, peringatan & laporan
5. R. Rossa Alfi Nur (5049231083) — Produksi dapur

Aplikasi web Instalasi Gizi rawat inap (**Laravel 13 + Livewire 4 + MaryUI/Tailwind + PostgreSQL Supabase**) yang menghubungkan pekerjaan ahli gizi dan dapur: skrining gizi pasien baru, asesmen ADIME, order diet, rekap porsi dan etiket makanan, pencatatan sisa makanan, peringatan otomatis, sampai laporan mutu untuk Kepala Instalasi Gizi. Tampilan mengikuti mockup kelompok (15 halaman) dengan tema warna pink, krem, biru, ungu, dan peach.

## Alur kerja

| Langkah | Fitur | Pengguna |
|---|---|---|
| 1. Pasien masuk | Data pasien, alergi, dan rawat inap (bangsal/kamar) tercatat. Daftar pasien dengan pencarian nama/No. RM/kamar dan filter bangsal, diet, status risiko | Admin |
| 2. Skrining gizi | **NRS-2002** (dewasa) dan **STRONGkids** (anak), skor dan status risiko dihitung otomatis tanpa reload. Target maksimal 1×24 jam sejak masuk | Ahli Gizi |
| 3. Asesmen / re-skrining | Berisiko → **Asesmen ADIME** (BB, TB, IMT otomatis, kebutuhan energi & protein, diagnosis gizi format PES, intervensi, rencana monitoring). Tidak berisiko → jadwal re-skrining 7 hari | Ahli Gizi |
| 4. Order diet | Pilih jenis diet + bentuk makanan + catatan untuk dapur, **salin diet kemarin**, riwayat setiap perubahan, dan **cek bentrok alergi** dengan siklus menu | Ahli Gizi |
| 5. Rekap porsi | Total produksi per jenis diet × bentuk makanan dan rincian per bangsal, dihitung otomatis dari order diet yang berlaku. Baki yang perlu **lauk pengganti** (menu mengandung alergen pasien) ditandai. Unduh PDF | Petugas Dapur |
| 6. Etiket & distribusi | Etiket per baki (nama, RM, kamar, diet, bentuk, alergi) dicetak sebagai **PDF**. Status distribusi per bangsal: disiapkan → dikirim → diterima | Petugas Dapur |
| 7. Sisa makanan | Grid input **metode Comstock** (0/25/50/75/100%) per pasien per waktu makan. Sisa > 50% tiga kali berturut-turut → **peringatan otomatis** | Petugas Dapur |
| 8. Monitoring | Pencatatan berat badan, pemantauan asupan & sisa makanan, banner peringatan aktif; kembali ke langkah 4 bila target belum tercapai | Ahli Gizi |
| 9. Edukasi | Edukasi gizi sebelum pasien pulang beserta riwayatnya | Ahli Gizi |
| 10. Evaluasi mutu | Dashboard indikator mutu dan laporan dengan ekspor **Excel** dan **PDF** | Kepala Instalasi |

Setiap tambah/ubah/hapus data di langkah mana pun otomatis tercatat di **Audit Log** (siapa, kapan, data sebelum dan sesudah, alamat IP).

## Halaman per role

| Role | Halaman |
|---|---|
| **Ahli Gizi** | Dashboard to-do (pasien belum diskrining, jadwal re-skrining, order berubah, peringatan aktif), Daftar & Detail Pasien, Skrining Gizi, Asesmen ADIME, Order Diet, Monitoring & Edukasi, Rekap Porsi (lihat) |
| **Petugas Dapur** | Rekap Porsi + Status Distribusi, Cetak Etiket, Input Sisa Makanan, Cari Pasien |
| **Admin** | Master Data (jenis diet, bentuk makanan, bangsal & kamar, waktu makan, alergen, siklus menu), Kelola Akun & Role, Audit Log, Laporan |
| **Kepala Instalasi** | Dashboard Ringkasan (pasien berisiko, kepatuhan skrining ≤ 24 jam, rata-rata sisa makanan per bangsal, edukasi sebelum pulang), Laporan & Ekspor Excel/PDF, akses lihat ke halaman asuhan gizi dan dapur |

Detail Pasien menjadi halaman induk dengan tab Ringkasan, Skrining, Asesmen ADIME, Order Diet, Asupan & Sisa, dan Edukasi.

## Akun demo

Semua akun memakai password **`password`**.

| Email | Role | Halaman pertama setelah login |
|---|---|---|
| dewi@rs.local | Ahli Gizi | Dashboard to-do |
| putri@rs.local | Ahli Gizi | Dashboard to-do |
| rudi@rs.local | Petugas Dapur | Rekap Porsi |
| siti.n@rs.local | Petugas Dapur | Rekap Porsi |
| andi@rs.local | Admin | Kelola Akun |
| sri@rs.local | Kepala Instalasi | Dashboard Ringkasan |

Keamanan login: percobaan login dibatasi 5 kali gagal (harus menunggu sebelum mencoba lagi), akun yang dinonaktifkan admin tidak bisa masuk, dan waktu login terakhir tercatat. Setiap halaman dicek role-nya oleh middleware, sehingga role lain tidak bisa membuka halaman yang bukan haknya.

## Menjalankan di laptop

Kebutuhan: **PHP 8.4** (ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `fileinfo`, `gd`, `zip`, `intl`, `openssl`, `curl` aktif di `php.ini`), **Composer**, **Node.js LTS**, dan **Git**.

```bash
git clone https://github.com/AyuBelajar/gizicare-simrs.git
cd gizicare-simrs
composer install
npm install
copy .env.example .env          # macOS/Linux: cp .env.example .env
php artisan key:generate
```

Isi koneksi database Supabase di `.env` (nilai lengkapnya dibagikan di grup kelompok, **jangan ditulis di repo**):

```env
DB_CONNECTION=pgsql
DB_HOST=...
DB_PORT=...
DB_DATABASE=postgres
DB_USERNAME=...
DB_PASSWORD=...
```

Cek koneksi, lalu jalankan dua terminal sekaligus:

```bash
php artisan config:clear
php artisan migrate:status      # semua migration harus berstatus "Ran"

php artisan serve               # terminal 1
npm run dev                     # terminal 2 (biarkan tetap jalan)
```

Buka http://127.0.0.1:8000 lalu login dengan salah satu akun demo.

> **Setelah setiap `git pull`**, jalankan `composer install` dan `npm install` supaya package baru dari anggota lain (misalnya dompdf, Excel, Chart.js) ikut terpasang.

### Masalah yang sering muncul

| Pesan error | Penyebab | Solusi |
|---|---|---|
| `your php version (8.x) does not satisfy that requirement` | PHP terlalu lama | Pasang PHP 8.4 dan letakkan foldernya di atas PHP lama pada PATH |
| `could not find driver` | Driver PostgreSQL belum aktif | Aktifkan `extension=pdo_pgsql` dan `extension=pgsql` di `php.ini` |
| `vendor/autoload.php: Failed to open stream` | `composer install` belum dijalankan | Jalankan `composer install` |
| `Vite manifest not found` | `npm run dev` tidak jalan | Jalankan `npm run dev` di terminal kedua |
| `Failed to resolve import "chart.js/auto"` | Package JS baru belum terpasang | Jalankan `npm install` |
| `Class "Barryvdh\DomPDF\Facade\Pdf" not found` | Package PHP baru belum terpasang | Jalankan `composer install` |

## Struktur proyek

```
gizicare-simrs/
├── app/
│   ├── Http/Middleware/CekRole.php    # cek users.role di setiap route
│   ├── Livewire/
│   │   ├── Auth/                      # A1 Login
│   │   ├── Gizi/                      # A2 Dashboard to-do Ahli Gizi
│   │   ├── DaftarPasien, DetailPasien # A3 Daftar Pasien, A6 Detail Pasien
│   │   ├── Pasien/                    # tab-tab di Detail Pasien
│   │   ├── Dapur/                     # B1 Rekap Porsi, Status Distribusi, Input Sisa Makanan, B2 Cetak Etiket
│   │   ├── MasterData + Master/       # C1 Master Data (+ tab Siklus menu)
│   │   ├── Admin/                     # C2 Kelola Akun, C3 Audit Log
│   │   └── Kepala/                    # D1 Dashboard Ringkasan, D2 Laporan
│   ├── Models/                        # 21 model sesuai ERD (+ trait Auditable)
│   ├── Observers/AuditObserver.php    # mengisi audit_log otomatis
│   ├── Services/PeringatanService.php # bentrok alergi & sisa makanan > 50%
│   └── Support/                       # helper bersama: ProduksiDapur, LaporanGizi, IndikatorMutu, MasterCrud
├── config/menu.php                    # menu sidebar per role
├── database/
│   ├── migrations/                    # struktur 21 tabel
│   └── seeders/                       # akun demo, master data, pasien dummy, siklus menu
├── resources/views/
│   ├── components/asuhan-gizi/        # A4 Skrining, A5 Asesmen ADIME, A7 Order Diet, A8 Monitoring & Edukasi
│   ├── livewire/                      # tampilan komponen Livewire
│   └── pdf/                           # template PDF etiket, rekap porsi, laporan
└── routes/web.php                     # route per role
```

## Database

PostgreSQL di Supabase dengan **21 tabel** sesuai ERD. Satu database dipakai bersama oleh seluruh anggota.

| Kelompok | Tabel |
|---|---|
| Sistem & akun | `users`, `audit_log` |
| Master data | `bangsal`, `kamar`, `alergen`, `jenis_diet`, `bentuk_makanan`, `waktu_makan` |
| Pasien & rawat inap | `pasien`, `pasien_alergi`, `rawat_inap` |
| Asuhan gizi | `skrining_gizi`, `asesmen_gizi`, `edukasi_gizi`, `pengukuran_bb` |
| Diet & produksi dapur | `order_diet`, `riwayat_order_diet`, `sisa_makanan`, `distribusi_makanan`, `siklus_menu` |
| Peringatan | `peringatan` |

Beberapa aturan yang dijaga langsung di database:

- Satu rawat inap hanya boleh punya **satu order diet aktif**. Saat diet diubah, order lama ditutup (status selesai + `tgl_selesai`) lalu order baru dibuat, dan perubahannya tercatat di `riwayat_order_diet`.
- `sisa_makanan.skor_sisa` hanya boleh 0, 25, 50, 75, atau 100 (CHECK constraint), dan satu pasien hanya punya satu skor per waktu makan per hari.
- Siklus menu berlaku **10 hari** berdasarkan tanggal kalender (`SiklusMenu::hariKe()`), sehingga semua pasien dengan diet yang sama mendapat menu yang sama pada hari yang sama.
- Rekap porsi dan etiket tidak punya tabel sendiri, karena dihasilkan dari query `order_diet` yang berlaku pada tanggal tersebut.

### Mengubah struktur database

Struktur tabel **hanya diubah lewat migration baru**, bukan lewat Supabase Table Editor, supaya perubahannya tercatat di GitHub.

```bash
php artisan make:migration tambah_kolom_x_di_tabel_y
php artisan migrate --pretend   # cek dulu SQL yang akan dijalankan
php artisan migrate             # jalankan setelah dikabarkan di grup
```

Seeder dijalankan per kelas agar tidak menimpa data anggota lain, misalnya `php artisan db:seed --class=SiklusMenuSeeder`. **Jangan menjalankan `migrate:fresh`, `migrate:rollback`, atau `db:seed` tanpa izin di grup**, karena semua anggota memakai database yang sama.

## Kolaborasi GitHub

- Branch `main` dilindungi. Setiap fitur dikerjakan di branch `fitur/nama-fitur`.
- Sebelum mulai: `git checkout main`, `git pull origin main`, lalu buat branch baru.
- Setelah selesai: push branch, buat pull request ke `main` dengan deskripsi singkat dan screenshot, lalu direview Lead sebelum di-merge.
- Nama tabel dan kolom mengikuti ERD (snake_case). Satu komponen Livewire per halaman, dan nama route (`->name(...)`) tidak diubah.
- File `.env` dan folder `vendor/`, `node_modules/` tidak ikut di-commit.

## Pemetaan kriteria penilaian EAS

| Kriteria | Pemenuhan |
|---|---|
| Front-End | Laravel Blade + Livewire (skor skrining, IMT, dan pencarian langsung tanpa reload), MaryUI + Tailwind/daisyUI dengan tema warna kelompok, sidebar berbeda per role, grafik Chart.js di Dashboard Kepala, pratinjau dan PDF etiket |
| Menu Pencarian | Pencarian pasien (nama, No. RM, bangsal/kamar) + filter bangsal, diet, dan status risiko; pencarian dan filter di Kelola Akun, Audit Log, dan Master Data; filter tanggal, waktu makan, dan bangsal di halaman dapur; filter periode dan bangsal di Laporan |
| Fungsionalitas | Alur 10 langkah dari pasien masuk sampai evaluasi mutu, 4 role dengan middleware, validasi input, cek bentrok alergi, peringatan sisa makanan otomatis, batas percobaan login |
| Integrasi Database | PostgreSQL Supabase, 21 tabel sesuai ERD lewat migration, relasi Eloquent, seeder data dummy, audit trail otomatis lewat model observer |
| Kompleksitas & Kelengkapan | Skrining NRS-2002/STRONGkids, ADIME dengan format PES, riwayat order diet, siklus menu 10 hari, metode Comstock, lauk pengganti untuk pasien alergi, indikator mutu, ekspor Excel dan PDF |

## Catatan

Data pasien, menu, dan akun di aplikasi ini adalah **data contoh** untuk keperluan pembelajaran. Rumus skrining, kebutuhan gizi, dan ambang peringatan mengikuti acuan umum dan bukan acuan klinis resmi rumah sakit. Pengecekan bentrok alergi dilakukan dengan mencocokkan nama alergen pada deskripsi menu, sehingga penulisan menu di siklus menu perlu menyebut bahan secara jelas.