# NikelFleet — Aplikasi Pemesanan Kendaraan

Technical Test Fullstack Developer (Intern). Web app pemesanan kendaraan perusahaan tambang nikel dengan persetujuan berjenjang, dashboard grafik pemakaian, laporan periodik (export Excel), dan log aplikasi.

## Versi

| Komponen | Versi |
|---|---|
| PHP | 8.3.26 |
| Framework | Laravel 13.17 |
| Database | MySQL 8.4.3 |
| Export Excel | phpoffice/phpspreadsheet 5.12 |
| UI | Tailwind CSS (CDN) + Chart.js 4 (CDN) — tanpa build step |

## Akun Login

Semua password: `password`

| Role | Email | Jabatan |
|---|---|---|
| Admin | admin@nikel.test | Pengelola Pool |
| Approver | spv@nikel.test | Supervisor (Level 1) |
| Approver | manager@nikel.test | Manager (Level 2) |
| Approver | gm@nikel.test | General Manager (Level 3) |

## Instalasi

```bash
composer install
cp .env.example .env          # sesuaikan DB_USERNAME / DB_PASSWORD
php artisan key:generate
# buat database kosong: vehicle_booking
php artisan migrate --seed    # tabel + data contoh (8 region, 6 kendaraan, 5 driver, 60 riwayat pemesanan)
php artisan serve             # buka http://127.0.0.1:8000
```

Test otomatis alur lengkap: `php artisan test`

## Panduan Penggunaan

**Admin**
1. Login sebagai `admin@nikel.test`.
2. **Pemesanan → + Pemesanan Baru**: isi pegawai, tujuan, keperluan, kendaraan, driver, waktu, estimasi jarak (opsional; estimasi BBM = jarak / rasio km/L kendaraan).
3. Pilih **pihak yang menyetujui** per level. Minimal 2 level; tombol **+ Level** untuk menambah. Urutan menentukan jenjang.
4. Simpan. Status pemesanan `Menunggu`. Sistem menolak jika kendaraan/driver sudah terpakai di rentang waktu yang sama.
5. **Laporan**: pilih periode dan status → **Tampilkan** atau **Export Excel** (.xlsx).
6. **Log**: riwayat seluruh aktivitas (login, buat pemesanan, approve/reject, export).

**Approver**
1. Login sebagai approver (mis. `spv@nikel.test`).
2. **Persetujuan**: daftar pemesanan yang ditugaskan. Tombol **Setujui/Tolak** hanya muncul jika giliran level Anda (semua level sebelumnya sudah menyetujui).
3. Semua level menyetujui → status `Disetujui`. Satu level menolak → `Ditolak`, proses berhenti.

**Dashboard** (semua user): statistik, grafik pemakaian per bulan, grafik pemakaian & BBM per kendaraan, kendaraan dengan jadwal service ≤ 14 hari.

## Aturan Bisnis

- 2 role: `admin` (input pemesanan, laporan, log) dan `approver` (menyetujui).
- Persetujuan berjenjang N level (min. 2), sekuensial.
- Kendaraan: angkutan orang/barang, milik perusahaan/sewa (dengan nama perusahaan rental), per region (kantor pusat, cabang, 6 tambang).
- Log tiap proses disimpan di tabel `activity_logs` (menu Log) dan `storage/logs/laravel.log`.

## Diagram

Physical Data Model dan Activity Diagram: [docs/diagrams.md](docs/diagrams.md).
