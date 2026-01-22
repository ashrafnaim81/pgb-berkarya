# Dokumentasi Sistem Permohonan Program PGB Berkarya

## 1. Pengenalan

**Sistem Permohonan Program PGB Berkarya** adalah sistem pengurusan permohonan dalam talian untuk program-program yang dianjurkan oleh sekolah-sekolah di bawah Jabatan Pendidikan Negeri Johor. Sistem ini memudahkan proses permohonan, verifikasi, dan kelulusan program secara berpusat dan sistematik.

### 1.1 Objektif Sistem
- Memudahkan sekolah menghantar permohonan program secara dalam talian
- Menyediakan platform verifikasi berperingkat (PPD → JPN)
- Memantau status permohonan secara masa nyata
- Menyimpan rekod permohonan secara digital

### 1.2 Pengguna Sasaran
| Pengguna | Peranan |
|----------|---------|
| Sekolah | Menghantar permohonan program |
| PPD (Pejabat Pendidikan Daerah) | Verifikasi peringkat pertama |
| JPN (Jabatan Pendidikan Negeri) | Verifikasi dan kelulusan akhir |

---

## 2. Aliran Kerja Sistem

```
┌─────────────┐     ┌─────────────┐     ┌─────────────┐     ┌─────────────┐
│   SEKOLAH   │────▶│     PPD     │────▶│     JPN     │────▶│   SELESAI   │
│  Hantar     │     │  Verifikasi │     │  Kelulusan  │     │   Surat     │
│  Permohonan │     │  & Sokong   │     │  Akhir      │     │  Dikeluarkan│
└─────────────┘     └─────────────┘     └─────────────┘     └─────────────┘
```

### 2.1 Status Permohonan
| Kod | Status | Penerangan |
|-----|--------|------------|
| 0 | Draf | Permohonan belum dihantar |
| 1 | Dihantar | Permohonan baru dihantar |
| 2 | Dalam Semakan PPD | Sedang disemak oleh PPD |
| 3 | Diluluskan PPD | Disokong oleh PPD (program daerah) |
| 4 | Ditolak PPD | Ditolak oleh PPD |
| 5 | Dalam Semakan JPN | Sedang disemak oleh JPN (program negeri) |
| 6 | Diluluskan JPN | Diluluskan oleh JPN |
| 7 | Ditolak JPN | Ditolak oleh JPN |
| 8 | Surat Dikeluarkan | Surat kelulusan telah dikeluarkan |
| 9 | Selesai | Program telah selesai |

### 2.2 Peringkat Program
- **Peringkat Daerah**: Verifikasi oleh PPD sahaja
- **Peringkat Negeri**: Verifikasi oleh PPD, kemudian kelulusan oleh JPN

---

## 3. Modul & Fungsi

### 3.1 Portal Sekolah

#### 3.1.1 Log Masuk
- **URL**: `/login.php`
- **Kelayakan**: Kod Sekolah + Kata Laluan
- **Fungsi**: Akses ke portal sekolah

#### 3.1.2 Dashboard
- **URL**: `/index.php`
- **Fungsi**:
  - Paparan statistik permohonan
  - Senarai permohonan terkini
  - Akses pantas ke fungsi utama

#### 3.1.3 Permohonan Baru
- **URL**: `/permohonan.php`
- **Fungsi**:
  - Isi maklumat program (nama, tarikh, lokasi, dll.)
  - Pilih peringkat program (Daerah/Negeri)
  - Muat naik dokumen sokongan:
    - Kertas Kerja (PDF)
    - Surat Permohonan (PDF)
    - Poster/Banner (PDF/Gambar)
  - Simpan sebagai draf atau hantar terus

#### 3.1.4 Senarai Permohonan
- **URL**: `/index.php`
- **Fungsi**:
  - Lihat semua permohonan
  - Tapis mengikut status
  - Edit permohonan draf
  - Lihat status dan komen verifikasi

#### 3.1.5 Profil & Tetapan
- **URL**: `/profil.php`, `/tukar-password.php`
- **Fungsi**:
  - Lihat maklumat sekolah
  - Tukar kata laluan

#### 3.1.6 Laporan
- **URL**: `/laporan.php`
- **Fungsi**:
  - Lihat laporan permohonan
  - Tapis mengikut tarikh dan status

---

### 3.2 Portal Admin PPD

#### 3.2.1 Log Masuk PPD
- **URL**: `/admin/ppd-login.php`
- **Kelayakan**: Username PPD + Kata Laluan

#### 3.2.2 Dashboard PPD
- **URL**: `/admin/index.php`
- **Fungsi**:
  - Statistik permohonan dalam PPD
  - Senarai permohonan menunggu verifikasi
  - Akses pantas ke verifikasi

#### 3.2.3 Verifikasi Program Daerah
- **URL**: `/admin/verifikasi-daerah.php`
- **Fungsi**:
  - Senarai permohonan program daerah
  - Lihat butiran permohonan
  - Preview dokumen (Kertas Kerja, Surat, Poster)
  - **Semakan Kertas Kerja** dengan checklist 15 item:
    1. Muka Hadapan
    2. Pendahuluan
    3. Kaedah Pelaksanaan
    4. Sasaran Penyertaan
    5. Objektif
    6. Strategi Pelaksanaan
    7. Implikasi Kewangan
    8. Syarat Pertandingan/Penyertaan
    9. Jawatankuasa Program
    10. Cadangan Lantikan/Tugas AJK
    11. Rubrik Pemarkahan
    12. Kaedah Pengukuran Keberhasilan
    13. Pelan Pengurusan Risiko
    14. Penutup
    15. Pengesahan
  - **Button "Selesai Semakan"**: Auto-isi item tidak lengkap ke komen
  - Luluskan atau Tolak permohonan
  - Masukkan komen/sebab penolakan

#### 3.2.4 Verifikasi Program Negeri
- **URL**: `/admin/verifikasi-negeri.php`
- **Fungsi**:
  - Sama seperti program daerah
  - Permohonan yang disokong akan ke JPN

#### 3.2.5 Senarai Sekolah
- **URL**: `/admin/sekolah.php`
- **Fungsi**:
  - Lihat senarai sekolah dalam PPD
  - Carian sekolah
  - Lihat statistik permohonan setiap sekolah

#### 3.2.6 Tetapan PPD
- **URL**: `/admin/ppd-tetapan.php`
- **Fungsi**:
  - Tukar kata laluan sendiri
  - Reset kata laluan sekolah di bawah PPD

---

### 3.3 Portal Admin JPN

#### 3.3.1 Log Masuk JPN
- **URL**: `/admin/jpn-login.php`
- **Kelayakan**: Username JPN + Kata Laluan

#### 3.3.2 Dashboard JPN
- **URL**: `/admin/index.php`
- **Fungsi**:
  - Statistik permohonan seluruh negeri
  - Senarai permohonan menunggu kelulusan
  - Paparan mengikut PPD

#### 3.3.3 Verifikasi Program Negeri
- **URL**: `/admin/jpn-verifikasi.php`
- **Fungsi**:
  - Senarai permohonan program negeri yang telah disokong PPD
  - Tapis mengikut PPD
  - Preview dokumen dengan checklist
  - Luluskan atau Tolak permohonan
  - Muat naik surat kelulusan

#### 3.3.4 Laporan Keseluruhan
- **URL**: `/admin/jpn-laporan.php`
- **Fungsi**:
  - Laporan permohonan seluruh negeri
  - Tapis mengikut PPD, status, tarikh
  - Eksport data (jika ada)

#### 3.3.5 Senarai PPD
- **URL**: `/admin/jpn-ppd.php`
- **Fungsi**:
  - Lihat senarai PPD
  - Statistik permohonan setiap PPD

#### 3.3.6 Tetapan JPN
- **URL**: `/admin/jpn-tetapan.php`
- **Fungsi**:
  - Tukar kata laluan sendiri
  - Reset kata laluan admin PPD

---

## 4. Fitur Utama

### 4.1 Sistem Verifikasi Berperingkat
- Verifikasi automatik mengikut peringkat program
- Program daerah: PPD sahaja
- Program negeri: PPD → JPN

### 4.2 Preview Dokumen Dalam Sistem
- Preview PDF dan gambar tanpa muat turun
- Modal fullscreen untuk paparan lebih jelas
- Butang muat turun untuk simpan fail

### 4.3 Checklist Semakan Kertas Kerja
- 15 item semakan standard
- Panel checklist di sebelah preview dokumen
- Paparan status lengkap/tidak lengkap
- Auto-isi komen penolakan untuk item tidak lengkap

### 4.4 Pengurusan Kata Laluan
- Sekolah: Tukar kata laluan sendiri
- PPD: Tukar sendiri + Reset sekolah
- JPN: Tukar sendiri + Reset PPD

### 4.5 Session Berasingan
- Session sekolah, PPD, dan JPN diasingkan
- Pengguna boleh log masuk berbeza serentak

### 4.6 Notifikasi Flash Message
- Paparan mesej berjaya/gagal
- Auto-dismiss selepas beberapa saat

---

## 5. Keperluan Teknikal

### 5.1 Pelayan
- Apache Web Server
- PHP 8.0 atau lebih tinggi
- MySQL/MariaDB

### 5.2 PHP Extensions
- pdo_mysql
- mbstring
- fileinfo

### 5.3 Pelayar Web
- Google Chrome (disyorkan)
- Mozilla Firefox
- Microsoft Edge
- Safari

---

## 6. Struktur Fail

```
pgb-berkarya/
├── admin/                    # Portal Pentadbir
│   ├── templates/            # Template admin
│   ├── bootstrap-ppd.php     # Bootstrap PPD
│   ├── bootstrap-jpn.php     # Bootstrap JPN
│   ├── index.php             # Dashboard admin
│   ├── ppd-login.php         # Login PPD
│   ├── jpn-login.php         # Login JPN
│   ├── verifikasi-daerah.php # Verifikasi daerah
│   ├── verifikasi-negeri.php # Verifikasi negeri
│   ├── jpn-verifikasi.php    # Verifikasi JPN
│   ├── ppd-tetapan.php       # Tetapan PPD
│   └── jpn-tetapan.php       # Tetapan JPN
│
├── assets/                   # Fail statik
│   ├── css/style.css
│   └── js/app.js
│
├── config/                   # Konfigurasi
│   ├── app.php
│   └── database.php
│
├── core/                     # Kelas PHP Teras
│   ├── App.php               # Fungsi aplikasi
│   ├── Auth.php              # Autentikasi
│   ├── Database.php          # Sambungan DB
│   └── FileUpload.php        # Muat naik fail
│
├── templates/                # Template sekolah
│   ├── header.php
│   └── footer.php
│
├── uploads/                  # Fail dimuat naik
│
├── index.php                 # Dashboard sekolah
├── login.php                 # Login sekolah
├── permohonan.php            # Borang permohonan
├── profil.php                # Profil sekolah
└── tukar-password.php        # Tukar kata laluan
```

---

## 7. Keselamatan

### 7.1 Langkah Keselamatan
- Password hashing dengan `password_hash()`
- CSRF token protection
- Prepared statements (SQL injection prevention)
- Session management berasingan
- Input validation dan sanitization
- File upload validation (jenis & saiz)

### 7.2 Akses Kawalan
- Setiap portal memerlukan autentikasi
- Pengguna hanya akses data berkaitan
- PPD hanya lihat sekolah dalam daerah
- Admin JPN akses seluruh negeri

---

## 8. Sokongan

Untuk sebarang pertanyaan atau masalah teknikal, sila hubungi:
- **Pembangun Sistem**
- **Unit ICT JPN Johor**

---

*Dokumentasi ini dikemaskini pada: Januari 2026*
*Versi Sistem: 1.0.0*
