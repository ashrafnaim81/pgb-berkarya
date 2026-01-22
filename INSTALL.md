# Panduan Pemasangan Sistem PGB Berkarya

## Keperluan Sistem
- XAMPP (Apache, MySQL, PHP 8.0+)
- PHP Extensions: pdo_mysql, mbstring, fileinfo

## Langkah Pemasangan

### 1. Salin Fail
Salin folder `pgb-berkarya` ke dalam folder `htdocs` XAMPP anda.
Contoh: `C:\xampp\htdocs\pgb-berkarya` (Windows) atau `/Applications/XAMPP/xamppfiles/htdocs/pgb-berkarya` (Mac)

### 2. Import Database
1. Buka phpMyAdmin: http://localhost/phpmyadmin
2. Cipta database baru dengan nama: `pgb_berkarya`
3. Pilih database tersebut
4. Klik tab "Import"
5. Pilih fail `pgb_berkarya.sql` dari folder projek
6. Klik "Go" untuk import

### 3. Konfigurasi Database
Edit fail `config/database.php` dan pastikan tetapan berikut:
```php
return [
    'host'      => 'localhost',
    'dbname'    => 'pgb_berkarya',
    'username'  => 'root',
    'password'  => '',  // Kosongkan jika tiada password
    ...
];
```

### 4. Konfigurasi URL
Edit fail `config/app.php` dan ubah `base_url`:
```php
'base_url' => 'http://localhost/pgb-berkarya',
```

### 5. Kebenaran Folder Upload
Pastikan folder `uploads/` boleh ditulis:
- Windows: Biasanya tiada masalah
- Mac/Linux: `chmod -R 755 uploads/`

### 6. Akses Sistem
- **Portal Sekolah**: http://localhost/pgb-berkarya/login.php
- **Portal PPD**: http://localhost/pgb-berkarya/admin/ppd-login.php
- **Portal JPN**: http://localhost/pgb-berkarya/admin/jpn-login.php

## Akaun Default

### Sekolah (contoh)
- Kod Sekolah: `JEA0001` (atau mana-mana kod sekolah dalam database)
- Kata Laluan: `123456`

### Admin PPD
- Username: `ppd_johor` (atau lihat senarai PPD dalam database)
- Kata Laluan: `123456`

### Admin JPN
- Username: `jpn_admin`
- Kata Laluan: `123456`

## Struktur Folder
```
pgb-berkarya/
├── admin/          # Portal pentadbir (PPD/JPN)
├── assets/         # CSS, JavaScript
├── config/         # Konfigurasi aplikasi
├── core/           # Kelas PHP teras
├── database/       # Fail SQL tambahan
├── templates/      # Template HTML (sekolah)
├── uploads/        # Fail yang dimuat naik
└── pgb_berkarya.sql # Database untuk import
```

## Masalah Lazim

### 1. Halaman Kosong / Error 500
- Semak Apache error log
- Pastikan PHP 8.0+ dipasang
- Pastikan extension PDO MySQL aktif

### 2. Gagal Login
- Pastikan database telah diimport
- Semak konfigurasi database

### 3. Gagal Upload Fail
- Pastikan folder `uploads/` boleh ditulis
- Semak `php.ini`: `upload_max_filesize` dan `post_max_size`

## Sokongan
Hubungi pembangun untuk sebarang pertanyaan.
