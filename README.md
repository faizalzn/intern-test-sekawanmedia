# NikelFleet — Aplikasi Pemesanan Kendaraan

Technical Test Fullstack Developer (Intern). Web app pemesanan kendaraan perusahaan tambang nikel dengan persetujuan berjenjang, dashboard grafik pemakaian, laporan periodik (export Excel), monitoring kendaraan (BBM, jadwal service, riwayat pemakaian), dan log aplikasi.

## Versi

| Komponen | Versi |
|---|---|
| PHP | 8.3.26 |
| Framework | Laravel 13.44 |
| Database | MySQL 8.4.3 |
| Export Excel | phpoffice/phpspreadsheet 5.12 |
| UI | Tailwind CSS 4.3 + Chart.js 4.6, dibundel dengan Vite 8 |

Bahasa antarmuka Indonesia (`APP_LOCALE=id`): pesan validasi, pagination, nama bulan, dan format angka (1.234,5). File bahasa ada di `lang/`.

Aset frontend hasil build (`public/build`) sudah disertakan, jadi aplikasi bisa langsung dijalankan **tanpa Node.js dan tanpa koneksi internet**. Node.js (20.19+ / 22.12+) hanya diperlukan jika ingin mengubah CSS/JS.

## Akun Login

Semua password: `password`

| Role | Email | Jabatan |
|---|---|---|
| Admin | admin@nikel.test | Pengelola Pool |
| Approver | spv@nikel.test | Supervisor (Level 1) |
| Approver | manager@nikel.test | Manager (Level 2) |
| Approver | gm@nikel.test | General Manager (Level 3) |

## Instalasi

Kebutuhan: PHP 8.3 (ekstensi `pdo_mysql`, `zip`, `gd`, `xml`, `mbstring`), Composer, MySQL 8.

```bash
composer install
cp .env.example .env          # sesuaikan DB_USERNAME / DB_PASSWORD
php artisan key:generate
# buat database kosong: vehicle_booking
php artisan migrate --seed    # tabel + data contoh (lihat di bawah)
php artisan serve             # buka http://127.0.0.1:8000
```

Mengubah tampilan (opsional): `npm install` lalu `npm run dev` (hot reload) atau `npm run build`.

Test otomatis: `php artisan test` (alur pemesanan & persetujuan, aturan service, master data).

**Data contoh (seeder):** 8 region (kantor pusat, kantor cabang, 6 tambang), 6 kendaraan (angkutan orang/barang, milik/sewa) beserta riwayat service, 5 driver, 60 riwayat pemesanan 12 bulan terakhir (disetujui & ditolak), serta 4 pemesanan mendatang yang **menunggu persetujuan** agar setiap approver langsung punya tugas:

| Kode | Level | Giliran |
|---|---|---|
| BK-SEED-P01 | 2 | `spv@nikel.test` |
| BK-SEED-P02 | 2 | `manager@nikel.test` (level 1 sudah setuju) |
| BK-SEED-P03 | 3 | `gm@nikel.test` (level 1 & 2 sudah setuju) |
| BK-SEED-P04 | 3 | `spv@nikel.test` |

Kendaraan **B 1234 NK** sengaja dibuat melewati jadwal service untuk mendemokan aturan blokir pemesanan.

## Panduan Penggunaan

> **Untuk penguji:** [docs/USER_MANUAL.md](docs/USER_MANUAL.md) berisi skenario uji langkah demi langkah (dipetakan ke setiap ketentuan soal) lengkap dengan screenshot.

**Admin**
1. Login sebagai `admin@nikel.test`.
2. **Pemesanan → + Pemesanan Baru**: isi pegawai, tujuan, keperluan, kendaraan, driver, waktu, estimasi jarak (opsional; estimasi BBM = jarak / rasio km/L kendaraan).
3. Pilih **pihak yang menyetujui** per level. Minimal 2 level; tombol **+ Level** untuk menambah. Urutan menentukan jenjang.
4. Simpan. Status pemesanan `Menunggu`. Sistem menolak jika:
   - kendaraan/driver sudah terpakai di rentang waktu yang sama, atau
   - kendaraan sudah melewati jadwal service sebelum tanggal berangkat (ditandai "[lewat jadwal service]" dan tidak bisa dipilih; kendaraan dengan service ≤ 14 hari ditandai "[service tgl]").
5. **Kendaraan**: tambah/ubah/hapus kendaraan, filter jenis & kepemilikan. Halaman detail menampilkan total pemakaian, jarak, BBM, grafik pemakaian & konsumsi BBM 12 bulan, riwayat pemakaian, dan riwayat service. Form **Catat Service** memperbarui jadwal service berikutnya (membuka kembali kendaraan yang terblokir).
6. **Driver**: tambah/ubah/hapus driver, lihat total tugas & tugas berikutnya. Kendaraan/driver yang sudah punya riwayat pemesanan tidak bisa dihapus.
7. **Laporan**: pilih periode dan status → **Tampilkan** atau **Export Excel** (.xlsx).
8. **Log**: riwayat seluruh aktivitas (login, pemesanan, penolakan sistem, approve/reject, master data, service, export).

**Approver**
1. Login sebagai approver (mis. `spv@nikel.test`).
2. **Persetujuan**: daftar pemesanan yang ditugaskan. Tombol **Setujui/Tolak** hanya muncul jika giliran level Anda (semua level sebelumnya sudah menyetujui). Persetujuan juga bisa dilakukan dari halaman detail pemesanan.
3. Semua level menyetujui → status `Disetujui`. Satu level menolak → `Ditolak`, proses berhenti.

**Dashboard** (semua user): statistik per tahun, grafik pemakaian per bulan, grafik pemakaian & BBM per kendaraan, kendaraan dengan jadwal service ≤ 14 hari.

## Aturan Bisnis

- 2 role: `admin` (input pemesanan, master data, laporan, log) dan `approver` (menyetujui).
- Persetujuan berjenjang N level (min. 2), sekuensial.
- Kendaraan: angkutan orang/barang, milik perusahaan/sewa (dengan nama perusahaan rental), per region (kantor pusat, cabang, 6 tambang).
- Kendaraan yang melewati jadwal service tidak bisa dipesan sampai service dicatat.
- Log tiap proses disimpan di tabel `activity_logs` (menu Log) dan `storage/logs/laravel.log`.

| Aksi log | Keterangan |
|---|---|
| `login`, `login_failed`, `logout` | Autentikasi |
| `booking_created` | Pemesanan dibuat |
| `booking_conflict`, `booking_service_due` | Pemesanan ditolak sistem (bentrok jadwal / lewat jadwal service) |
| `approval_approved`, `approval_rejected` | Keputusan approver |
| `vehicle_created/updated/deleted`, `vehicle_serviced` | Master kendaraan & service |
| `driver_created/updated/deleted` | Master driver |
| `report_exported` | Export Excel |

## Diagram

Physical Data Model dan Activity Diagram: [docs/diagrams.md](docs/diagrams.md) (PNG: [docs/img](docs/img)).
