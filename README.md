# Sistem Permohonan Program PGB Berkarya

Sistem pengurusan permohonan program PGB Berkarya untuk sekolah-sekolah negeri Johor.

## Keperluan Sistem

- XAMPP (atau LAMP/WAMP) dengan:
  - PHP 8.0 atau lebih tinggi
  - MySQL 5.7+ / MariaDB 10.2+
- Web browser moden (Chrome, Firefox, Edge, Safari)

## Cara Pemasangan

### Langkah 1: Salin Folder

Salin folder `pgb-berkarya` ke dalam folder `htdocs` XAMPP anda:
- Windows: `C:\xampp\htdocs\pgb-berkarya`
- macOS: `/Applications/XAMPP/xamppfiles/htdocs/pgb-berkarya`
- Linux: `/opt/lampp/htdocs/pgb-berkarya`

### Langkah 2: Cipta Database

1. Buka phpMyAdmin di `http://localhost/phpmyadmin`
2. Import fail SQL mengikut urutan:

   ```
   database/schema.sql          (struktur dan jadual)
   database/sekolah_johor.sql   (data sekolah - jika ada)
   database/admin_users.sql     (akaun PPD dan JPN)
   database/dummy_data.sql      (data contoh - pilihan)
   ```

   **Atau** jalankan arahan berikut di terminal MySQL:
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p pgb_berkarya < database/sekolah_johor.sql
   mysql -u root -p pgb_berkarya < database/admin_users.sql
   ```

### Langkah 3: Konfigurasi Database

Edit fail `config/database.php` jika perlu:

```php
return [
    'host'      => 'localhost',
    'dbname'    => 'pgb_berkarya',
    'username'  => 'root',
    'password'  => '',  // Tukar jika ada password
    // ...
];
```

### Langkah 4: Buka Sistem

Buka browser dan layari:
- **Portal Sekolah:** `http://localhost/pgb-berkarya/`
- **Portal Admin:** `http://localhost/pgb-berkarya/admin/`

## Akaun Login

### Sekolah
- **Username:** Kod Sekolah (contoh: JBA0004)
- **Password:** `sekolah123`

### PPD
- **Username:** `ppd_batupahat`, `ppd_johorbahru`, dll.
- **Password:** `admin123`

### JPN
- **Username:** `jpn_admin`
- **Password:** `admin123`

### Admin
- **Username:** `admin`
- **Password:** `admin123`

## Struktur Folder

```
pgb-berkarya/
├── admin/           # Portal pentadbir sistem
├── assets/          # CSS, JavaScript, imej
├── config/          # Fail konfigurasi
├── core/            # Kelas PHP teras (App, Auth, Database)
├── database/        # Fail SQL untuk setup
├── includes/        # Komponen PHP (header, sidebar, dll)
├── jpn/             # Portal JPN
├── ppd/             # Portal PPD
├── uploads/         # Folder untuk fail yang dimuat naik
├── bootstrap.php    # Autoloader
├── index.php        # Halaman utama
├── login.php        # Halaman login
├── permohonan.php   # Borang permohonan
└── ...
```

## Status Permohonan

| Status | Keterangan |
|--------|------------|
| 0 | Draf |
| 1 | Dihantar |
| 2 | Semakan PPD |
| 3 | Lulus PPD |
| 4 | Tolak PPD |
| 5 | Semakan JPN |
| 6 | Lulus JPN |
| 7 | Tolak JPN |
| 8 | Surat Keluar |
| 9 | Selesai |

## Penyelesaian Masalah

### Ralat "Class not found"
Pastikan PHP 8.0+ dipasang dan extension PDO diaktifkan.

### Tidak boleh login
1. Semak database sudah diimport dengan betul
2. Semak konfigurasi database di `config/database.php`
3. Cuba reset password melalui phpMyAdmin

### Fail tidak boleh dimuat naik
1. Semak folder `uploads/` wujud dan boleh ditulis
2. Semak `php.ini` untuk `upload_max_filesize` dan `post_max_size`

## Sokongan

Untuk sebarang pertanyaan atau masalah teknikal, sila hubungi pentadbir sistem.

---
**Versi:** 1.0.0
**Tarikh:** Januari 2026
