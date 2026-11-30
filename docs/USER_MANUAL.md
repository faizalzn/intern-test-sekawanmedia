# User Manual — NikelFleet (Aplikasi Pemesanan Kendaraan)

Panduan ini ditujukan untuk penguji. Ikuti **Skenario Uji** secara berurutan (± 10 menit) untuk memverifikasi seluruh ketentuan soal. Cara instalasi ada di [README](../README.md#instalasi).

## Daftar Isi

1. [Peran & Akun](#1-peran--akun)
2. [Pemetaan Ketentuan Soal](#2-pemetaan-ketentuan-soal)
3. [Skenario Uji](#3-skenario-uji)
4. [Penjelasan Tiap Menu](#4-penjelasan-tiap-menu)
5. [Aturan Bisnis](#5-aturan-bisnis)
6. [Troubleshooting](#6-troubleshooting)

---

## 1. Peran & Akun

Semua password: **`password`**

| Peran | Email | Hak akses |
|---|---|---|
| Admin (pengelola pool) | `admin@nikel.test` | Membuat pemesanan, menentukan driver & approver, master kendaraan/driver, catat service, laporan, log |
| Approver Level 1 | `spv@nikel.test` | Menyetujui/menolak pemesanan yang ditugaskan |
| Approver Level 2 | `manager@nikel.test` | idem |
| Approver Level 3 | `gm@nikel.test` | idem |

> Tip: gunakan jendela **Incognito/Private** untuk login sebagai approver bersamaan dengan admin.

## 2. Pemetaan Ketentuan Soal

| Ketentuan | Di mana / cara cek |
|---|---|
| a. 2 jenis user (admin & approver) | Login dengan akun di atas; menu approver hanya Dashboard, Pemesanan, Persetujuan |
| b. Admin input pemesanan, tentukan driver & approver | Menu **Pemesanan → + Pemesanan Baru** ([Skenario 2](#skenario-2--admin-membuat-pemesanan)) |
| c. Persetujuan berjenjang min. 2 level | Form pemesanan minimal 2 level; level berikutnya baru bisa memproses setelah level sebelumnya setuju ([Skenario 3](#skenario-3--persetujuan-berjenjang)) |
| d. Approver menyetujui lewat aplikasi | Menu **Persetujuan** (tombol Setujui/Tolak) atau dari halaman detail pemesanan |
| e. Dashboard grafik pemakaian kendaraan | Menu **Dashboard**: grafik per bulan & per kendaraan (+ BBM) |
| f. Laporan periodik + export Excel | Menu **Laporan** → pilih periode → **Export Excel** |
| g. README | [README.md](../README.md): akun, versi PHP/DB/framework, panduan |
| Poin tambahan: Physical Data Model & Activity Diagram | [docs/diagrams.md](diagrams.md) (PNG di [docs/img](img)) |
| Poin tambahan: Log tiap proses | Menu **Log** (+ `storage/logs/laravel.log`) |
| Poin tambahan: UI/UX responsive | Buka di HP atau DevTools mode mobile ([contoh](#tampilan-mobile)) |

## 3. Skenario Uji

Data contoh sudah tersedia setelah `php artisan migrate --seed` (64 pemesanan, 4 di antaranya menunggu persetujuan).

### Skenario 1 — Dashboard

1. Login sebagai `admin@nikel.test`.
2. Lihat kartu statistik, grafik **Pemakaian per Bulan**, grafik **Pemakaian & BBM per Kendaraan**, dan tabel **Jadwal Service ≤ 14 hari** (merah = sudah lewat).
3. Ganti **Tahun** di kanan atas untuk melihat tahun lain.

![Dashboard](screenshots/01-dashboard.png)

### Skenario 2 — Admin membuat pemesanan

1. Menu **Pemesanan → + Pemesanan Baru**.
2. Isi nama pegawai, tujuan, keperluan.
3. Pilih **Kendaraan** dan **Driver**. Perhatikan kendaraan **B 1234 NK** bertanda **[lewat jadwal service]** sehingga tidak bisa dipilih.
4. Isi waktu mulai & selesai (≥ hari ini), estimasi jarak (opsional → estimasi BBM dihitung otomatis).
5. Pada **Pihak yang Menyetujui**, pilih Level 1 = Budi Santoso (Supervisor), Level 2 = Siti Rahma (Manager). Klik **+ Level** untuk menambah Level 3 = Andi Wijaya (GM).
6. **Simpan** → diarahkan ke detail pemesanan berstatus **Menunggu** dengan alur persetujuan per level.

![Form pemesanan](screenshots/02-pemesanan-baru.png)
![Detail pemesanan](screenshots/03-detail-pemesanan.png)

**Uji validasi (opsional):**
- Pilih hanya 1 approver → ditolak (minimal 2 level).
- Buat pemesanan lagi dengan kendaraan/driver yang sama di jam yang tumpang tindih → ditolak "sudah dipesan / sudah bertugas".

### Skenario 3 — Persetujuan berjenjang

1. Login sebagai `manager@nikel.test` (Level 2) → menu **Persetujuan**. Pemesanan dari Skenario 2 tampil dengan keterangan *"Menunggu persetujuan level sebelumnya"* — belum ada tombol.
2. Login sebagai `spv@nikel.test` (Level 1) → **Persetujuan** → isi catatan (opsional) → **Setujui**.
3. Kembali ke `manager@nikel.test` → tombol kini muncul → **Setujui**.
4. Jika ada Level 3, login `gm@nikel.test` → **Setujui**. Status pemesanan menjadi **Disetujui**.
5. Untuk menguji penolakan: pada pemesanan lain klik **Tolak** → status langsung **Ditolak** dan level berikutnya tidak bisa memproses.

Data contoh siap uji tanpa membuat pemesanan baru:

| Kode | Giliran approver |
|---|---|
| BK-SEED-P01 | `spv@nikel.test` (2 level) |
| BK-SEED-P02 | `manager@nikel.test` (level 1 sudah setuju) |
| BK-SEED-P03 | `gm@nikel.test` (3 level, level 1 & 2 sudah setuju) |
| BK-SEED-P04 | `spv@nikel.test` (3 level) |

![Persetujuan](screenshots/04-persetujuan-approver.png)

### Skenario 4 — Laporan & Export Excel

1. Login admin → menu **Laporan**.
2. Pilih **Dari**, **Sampai**, dan **Status** (opsional) → **Tampilkan**.
3. Klik **Export Excel** → file `laporan-pemesanan-<dari>-<sampai>.xlsx` terunduh (kolom: kode, pegawai, kendaraan, jenis, kepemilikan, region, driver, waktu, jarak, BBM, status, riwayat persetujuan).

![Laporan](screenshots/05-laporan.png)

### Skenario 5 — Monitoring kendaraan & jadwal service

1. Menu **Kendaraan** → daftar kendaraan dengan jenis (orang/barang), kepemilikan (milik/sewa + nama rental), region, total pemakaian, total BBM, status service.
2. Klik **B 1234 NK** → lihat statistik, grafik pemakaian & BBM 12 bulan, riwayat pemakaian, riwayat service.
3. Isi form **Catat Service** (tanggal hari ini, service berikutnya 3 bulan lagi) → **Simpan Service**.
4. Kembali ke **Pemesanan Baru** → B 1234 NK sekarang bisa dipilih.
5. Menu **Driver** → tambah/ubah driver; lihat total tugas & tugas berikutnya.

![Kendaraan](screenshots/06-kendaraan.png)
![Detail kendaraan](screenshots/07-detail-kendaraan.png)
![Driver](screenshots/08-driver.png)

### Skenario 6 — Log aplikasi

1. Login admin → menu **Log**.
2. Seluruh aksi dari skenario sebelumnya tercatat beserta user, waktu, dan IP: `login`, `booking_created`, `approval_approved`, `approval_rejected`, `booking_conflict`, `booking_service_due`, `vehicle_serviced`, `report_exported`, dll.

![Log](screenshots/09-log.png)

### Tampilan mobile

Semua halaman responsif; menu diringkas menjadi tombol menu (tiga garis) di kanan atas.

<p>
  <img src="screenshots/10-mobile-dashboard.png" alt="Dashboard mobile" width="260">
  <img src="screenshots/11-mobile-pemesanan.png" alt="Form pemesanan mobile" width="260">
</p>

## 4. Penjelasan Tiap Menu

| Menu | Peran | Fungsi |
|---|---|---|
| Dashboard | Semua | Statistik per tahun, grafik pemakaian, BBM, jadwal service; notifikasi jumlah persetujuan yang menunggu Anda |
| Pemesanan | Semua | Daftar pemesanan (admin: semua; approver: yang ditugaskan), cari & filter status, detail + alur persetujuan |
| Persetujuan | Semua | Kartu pemesanan yang ditugaskan ke Anda; Setujui/Tolak jika giliran Anda |
| Kendaraan | Admin | CRUD kendaraan, detail pemakaian & BBM, riwayat & pencatatan service |
| Driver | Admin | CRUD driver, total tugas & tugas berikutnya |
| Laporan | Admin | Laporan periodik + export Excel |
| Log | Admin | Riwayat seluruh aktivitas aplikasi |

## 5. Aturan Bisnis

- Persetujuan **sekuensial**: level *k* hanya bisa memproses setelah level 1…*k*-1 menyetujui.
- Semua level setuju → **Disetujui**. Satu level menolak → **Ditolak** (final).
- Kendaraan/driver tidak boleh dipakai dua pemesanan aktif (menunggu/disetujui) di rentang waktu yang tumpang tindih.
- Kendaraan yang jadwal service-nya sudah lewat sebelum tanggal berangkat tidak bisa dipesan sampai service dicatat.
- Estimasi BBM = jarak (km) ÷ rasio BBM kendaraan (km/L).
- Kendaraan/driver yang sudah memiliki riwayat pemesanan tidak bisa dihapus (menjaga integritas laporan).

## 6. Troubleshooting

| Masalah | Solusi |
|---|---|
| `SQLSTATE[HY000] [1049] Unknown database` | Buat database `vehicle_booking` terlebih dahulu |
| `Base table or view not found` | Jalankan `php artisan migrate --seed` |
| Export Excel gagal | Pastikan ekstensi PHP `zip`, `gd`, `xml` aktif |
| Ingin mengulang data contoh | `php artisan migrate:fresh --seed` (menghapus semua data) |
| Tampilan tanpa style | Pastikan folder `public/build` ada (sudah disertakan di repo); atau jalankan `npm install && npm run build` |
