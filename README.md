# KPI Marcomm TAG 2027 — Versi lengkap (Tahap 1 + 2 + 3)

Aplikasi Laravel 11 untuk laporan KPI bulanan, review, dan penilaian tim Marcomm.

**Isi Tahap 1:** login admin/staf · Master KPI (KPI, bobot, target, bulan penilaian, skala nilai A+–D, tanggal merah 2027, pengguna) · input laporan bulanan + unggah bukti · hitung skor otomatis (maks 120% per KPI, sub-target TAG/PAS, KPI yang belum jatuh tempo tidak dihitung) · review per KPI (approve / minta revisi) · Dashboard Tim + daftar KPI yang belum disubmit · Performa per orang · Rekap bulan/kuartal/semester/tahunan.

**Isi Tahap 2:** Meja Kerja tiap orang (tugas hari ini, tugas di luar KPI, catatan harian sesuai pekerjaan) · Meja Kerja Yogi (beri tugas ke PIC, approval, beban kerja tim, jadwal monthly meeting → tugas MOM otomatis H+7 hari kerja) · brief & SLA Bowo (rutin/menengah/besar, start terkunci, selesai = foto implementasi) · stok souvenir Rafi (upload Excel, item Rutin/Seasonal, stok standar, tugas restock/reorder otomatis) · Kalender Kerja (filter Saya/Tim) · angka laporan bulanan terisi otomatis dari Meja Kerja.

**Isi Tahap 3:** Penilaian Akhir Tahun per orang (nilai sistem = rata-rata 4 kuartal, grafik kuartal & tren, peta pencapaian KPI × bulan, disiplin laporan & tugas, saran kekuatan/area perbaikan otomatis, keputusan nilai akhir + rekomendasi + catatan, status draft/final) · unduh **PDF** lembar penilaian 1 halaman A4 dengan kolom tanda tangan · staf bisa melihat & mengunduh penilaiannya sendiri setelah ditetapkan final.

> **Sudah memasang Tahap 1 atau 2?** Langsung ke bagian **E. Memperbarui ke tahap berikutnya**. Jangan jalankan `composer setup` dari awal di hosting yang sudah berisi data.

---

## Akun awal

Semua kata sandi awal: **`marcomm2027`**. Minta setiap orang menggantinya lewat menu **Ganti kata sandi** setelah login pertama.

| Nama | Email login | Peran |
|---|---|---|
| Yogi | yogi@marcomm.local | Admin (Head Marketing) |
| Kevin | kevin@marcomm.local | Staf |
| Kelly | kelly@marcomm.local | Staf |
| Bowo | bowo@marcomm.local | Staf |
| Rafi | rafi@marcomm.local | Staf |
| Mutek | mutek@marcomm.local | Staf |
| Indah | indah@marcomm.local | Staf |
| Muti | muti@marcomm.local | Staf (nonaktif, KPI belum disusun) |

Email bisa diganti ke email kantor di **Master KPI → Ubah data**.

---

## A. Menjalankan di laptop (Windows + VS Code)

### 1. Pasang PHP dan Composer (sekali saja)

Cara paling mudah: pasang **Laragon** (https://laragon.org/download) versi *Full*. Laragon sudah berisi PHP 8, Composer, dan MySQL.

Setelah terpasang, buka Laragon → klik kanan → **PHP → Extensions**, lalu pastikan yang berikut tercentang: `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_sqlite`, `sqlite3`, `zip`.

> Cara lain: pasang PHP 8.2 atau yang lebih baru dan Composer secara terpisah. Di `php.ini`, aktifkan baris `extension=` untuk ekstensi di atas.

Cek di terminal:

```
php -v
composer -V
```

PHP harus versi **8.2 atau lebih baru**.

### 2. Buka proyek

1. Ekstrak `kpi-marcomm.zip`, misalnya ke `C:\laragon\www\kpi-marcomm` (atau folder mana saja).
2. Buka VS Code → **File → Open Folder** → pilih folder `kpi-marcomm`.
3. Buka terminal VS Code: **Terminal → New Terminal**.

### 3. Pasang dan siapkan (sekali saja)

Jalankan dua perintah ini berurutan:

```
composer install
composer setup
```

`composer setup` otomatis membuat file `.env`, kunci aplikasi, database SQLite, semua tabel, akun awal, KPI 2027, dan tanggal merah 2027. Aman kalau tidak sengaja dijalankan lagi, karena data yang sudah ada tidak akan ditimpa.

### 4. Jalankan

```
php artisan serve
```

Buka browser ke **http://127.0.0.1:8000**, lalu login sebagai `yogi@marcomm.local` / `marcomm2027`.

Untuk berhenti, tekan `Ctrl + C` di terminal. Besok cukup jalankan `php artisan serve` lagi.

---

## B. Memasang di hosting (cPanel)

Syarat paket hosting: **PHP 8.2+**, **MySQL/MariaDB**, kalau bisa ada **Terminal / SSH**, dan penyimpanan sekitar 5–10 GB untuk file bukti.

### 1. Buat database di cPanel

cPanel → **MySQL® Databases**:
1. Buat database, misalnya `namaakun_kpi`.
2. Buat user database dengan kata sandi yang kuat.
3. **Add User to Database** → centang **ALL PRIVILEGES**.

Catat nama database, user, dan kata sandinya.

### 2. Siapkan file

Di laptop, setelah `composer install` berhasil, zip **seluruh** folder `kpi-marcomm`, **termasuk folder `vendor`**. Jangan ikutkan file `database/database.sqlite`.

Upload zip itu lewat cPanel → **File Manager**, misalnya ke `/home/namaakun/kpi-marcomm`, lalu **Extract**.

### 3. Arahkan domain ke folder `public`

Paling rapi pakai subdomain, misalnya `kpi.namadomain.com`:
cPanel → **Domains / Subdomains** → buat subdomain → isi **Document Root** dengan `kpi-marcomm/public`.

> Penting: domain harus mengarah ke folder **`public`**, bukan ke folder utama proyek.

### 4. Atur file `.env`

Di File Manager, salin `.env.example` menjadi `.env`, lalu ubah bagian ini:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://kpi.namadomain.com

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=namaakun_kpi
DB_USERNAME=namaakun_userkpi
DB_PASSWORD=katasandi_database
```

Pastikan tanda `#` di depan baris `DB_HOST` sampai `DB_PASSWORD` sudah dihapus.

### 5. Jalankan perintah pemasangan

cPanel → **Terminal** (atau lewat SSH):

```
cd ~/kpi-marcomm
php artisan key:generate --force
php artisan migrate --seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Kalau hosting memakai beberapa versi PHP, perintah `php` mungkin perlu diganti, misalnya `/usr/local/bin/php82` (tanyakan ke penyedia hosting).

### 6. Izin folder

Folder `storage` dan `bootstrap/cache` harus bisa ditulis. Di File Manager, klik kanan → **Change Permissions** → **755** (centang *recurse into subdirectories* kalau ada).

Buka `https://kpi.namadomain.com`, login sebagai Yogi, lalu **langsung ganti kata sandi**.

---

## C. Pemakaian singkat

**Staf:** **Input Laporan** → pilih bulan → isi angka realisasi (desimal boleh pakai koma, misalnya `2,1`) → unggah bukti di tiap KPI (otomatis ikut menyimpan draft) → **Submit ke reviewer** paling lambat tanggal 5.

**Yogi (admin):**
- **Dashboard Tim** menampilkan skor, tren, dan kotak kuning berisi KPI yang belum disubmit.
- **Review Laporan** (tanggal 15): untuk tiap KPI pilih *Approve* atau *Minta revisi* dengan catatan, atau langsung *Approve semua*.
- **Performa per Orang** dan **Rekap Laporan** menampilkan skor per bulan, kuartal, semester, dan nilai tahunan.
- **Master KPI**: ubah KPI, bobot, target, dan bulan penilaian; atur skala nilai, tanggal merah, dan pengguna.

**Aturan hitung:**
- Pencapaian = realisasi ÷ target, maksimal 120%. Untuk ukuran "makin rendah makin baik" (skip rate, selisih stok), rumusnya dibalik.
- Skor bulan = Σ(bobot × pencapaian) ÷ total bobot KPI yang dinilai bulan itu.
- Kuartal dan semester = rata-rata skor bulanan. Nilai tahunan = rata-rata 4 kuartal.
- Nilai: ≥110 A+, ≥100 A, ≥90 B, ≥80 B-, ≥70 C, di bawahnya D. Skor dibulatkan dulu, jadi 109,6 → A+.

**Target khusus per bulan** (di Master KPI, kolom *Target khusus*): format `bulan-bulan:nilai`. Contoh `4-12:9` berarti target 9 untuk April–Desember.

---

### Meja Kerja (Tahap 2)

- **Staf:** halaman pertama setelah login. Isinya tugas yang diurutkan berdasarkan tenggat, dengan label **Dari Yogi**, **Tugas KPI** (otomatis), **Terkait KPI**, atau **Di luar KPI**. Tugas bisa dicentang selesai, dan klik judulnya untuk menulis update, mengunggah file, atau **minta mundur tenggat**. Di bawahnya ada catatan harian sesuai pekerjaan masing-masing: jadwal konten, leads, iklan, artikel media, blast, review Google, gift, monitoring aset, atau update website.
- **Otomatis masuk laporan:** angka seperti jumlah video tayang, leads, job tepat SLA, MOM tepat waktu, cek stok Senin, restock/reorder tepat waktu, review per cabang, dan update website langsung mengisi Input Laporan. Di Input Laporan ada tombol **Muat ulang angka otomatis**.
- **Yogi:** form **Beri tugas baru**. Kalau PIC = Bowo dan kelas SLA dipilih, tugas langsung menjadi **brief** dengan deadline otomatis (rutin = 24 hari kerja). Kolom **Menunggu keputusan Anda** berisi permintaan mundur tenggat, approval desain, perubahan jenis souvenir, dan souvenir rutin yang belum punya stok standar. Di bawahnya ada **Monthly meeting & MOM**.
- **SLA Bowo:** penyesuaian otomatis yang tidak dihitung terhadap Bowo: +1 hari kerja per revisi di atas 2, waktu tunggu approval lebih dari 2 hari kerja, dan +2 hari untuk Lubuk Linggau/Muratara.
- **Stok souvenir (Rafi):** setiap Senin unggah file dari sistem (kolom **Cabang · Kode Items · Nama Items · Kategori · Stok Items**; stok gudang pusat ditulis "Gudang HO"). Cek pratinjau, tentukan jenis item baru, lalu simpan. Item **rutin** di cabang ≤ 30% dari stok standar menjadi tugas restock, dan Gudang HO ≤ 40% menjadi tugas reorder, masing-masing dengan batas 3 hari kerja. Item **seasonal** hanya dipantau, dan diarsipkan otomatis saat tidak ada lagi di file. Stok standar diisi Yogi di halaman **Stok Souvenir**. Perubahan jenis yang diajukan Rafi berlaku setelah disetujui, dan tugas restock/reorder yang masih terbuka ditutup tanpa dihitung gagal.
- **Kalender Kerja:** menampilkan tugas, deadline SLA, meeting, jadwal konten/iklan/blast, tanggal merah, batas submit, dan tanggal review. Staf bisa memilih **Saya** atau **Tim** (tim hanya bisa dilihat). Kegiatan juga bisa ditambahkan langsung dari Kalender.

### Penilaian Akhir Tahun (Tahap 3)

1. Yogi membuka menu **Penilaian Akhir Tahun**. Tabelnya berisi skor Q1–Q4, nilai tahunan, dan status tiap orang.
2. Klik **Buka** untuk melihat grafik kuartal, tren bulanan, peta pencapaian KPI × bulan, serta disiplin laporan dan tugas.
3. Isi **Nilai akhir** (kosongkan untuk mengikuti sistem), **Rekomendasi**, **Kekuatan**, **Area perbaikan**, dan **Catatan**. Kolom kekuatan dan area perbaikan sudah terisi saran dari data, dan boleh diubah.
4. **Simpan draft** dulu, lalu **Tetapkan final**. Setelah final, staf melihat kotak "Penilaian akhir" di **Performa Saya** dan bisa mengunduh PDF-nya. Kalau perlu mengubah lagi, klik **Buka lagi**.
5. **Unduh PDF** tersedia kapan saja untuk Yogi, termasuk saat masih draft (tercetak status DRAFT).

## D. Masalah yang sering muncul

| Pesan / gejala | Solusi |
|---|---|
| `composer` tidak dikenali | Composer belum terpasang atau belum masuk PATH. Tutup lalu buka lagi VS Code setelah memasang Laragon/Composer. |
| `requires php ^8.2` | Versi PHP terlalu lama. Pakai PHP 8.2 atau lebih baru. |
| `could not find driver` | Ekstensi `pdo_sqlite` (laptop) atau `pdo_mysql` (hosting) belum aktif. |
| `ext-zip` / `ext-gd` diminta saat `composer install` | Aktifkan ekstensi `zip` dan `gd` di PHP. |
| `No application encryption key` | Jalankan `php artisan key:generate`. |
| Halaman 500 di hosting | Cek `storage/logs/laravel.log`. Biasanya `.env` salah atau izin folder `storage` belum diubah. |
| Upload gagal untuk file besar | Batas aplikasi 10 MB. Kalau hosting membatasi lebih kecil, naikkan `upload_max_filesize` dan `post_max_size` di *Select PHP Version → Options*. |
| Perubahan `.env` tidak terbaca di hosting | Jalankan `php artisan config:cache` lagi. |
| PDF gagal diunduh / layar putih di hosting | Pastikan ekstensi `gd` dan `mbstring` aktif, dan folder `storage` bisa ditulis. |

## E. Memperbarui dari versi sebelumnya (Tahap 1 atau Tahap 2)

**Di laptop:**
1. Tutup `php artisan serve` (tekan `Ctrl + C`).
2. Ekstrak zip versi baru, lalu salin **semua isinya** ke folder `kpi-marcomm` yang lama dan pilih *Replace*. **Jangan hapus** file `.env`, `database/database.sqlite`, dan folder `storage` yang lama.
3. Di terminal VS Code jalankan:
   ```
   composer install
   php artisan migrate --force
   php artisan optimize:clear
   php artisan serve
   ```

**Di hosting:**
1. Backup database (cPanel → phpMyAdmin → Export) dan folder `storage/app`.
2. Timpa file aplikasi dengan versi baru (termasuk folder `vendor` hasil `composer install` di laptop), **kecuali** file `.env` dan folder `storage`.
3. Jalankan `php artisan migrate --force`, lalu `php artisan config:cache`, `php artisan route:cache`, dan `php artisan view:cache`.

Laporan, akun, kata sandi, KPI, tugas, dan data stok yang sudah ada tetap aman. Perintah `migrate` hanya menambah tabel baru: Meja Kerja (dari Tahap 1) dan penilaian akhir tahun (dari Tahap 2).

## F. Tes otomatis (opsional)

```
php artisan test
```

Tes memakai database sementara di memori, jadi data asli Anda tidak tersentuh.
#   d a s h b o a r d - m a r c o m m  
 