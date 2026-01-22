# Database Operations

Skill untuk operasi database sistem PGB Berkarya.

## Database Info

- **Database Name**: pgb_berkarya
- **User**: pgb_user
- **Password**: PgbBerkarya2024!
- **Charset**: utf8mb4_unicode_ci

## Main Tables

### users
```sql
- id (INT, PK)
- kod_sekolah (VARCHAR) - NULL for admin
- username (VARCHAR) - For admin login
- password (VARCHAR) - Hashed
- nama (VARCHAR)
- email (VARCHAR)
- telefon (VARCHAR)
- level (INT) - 1=sekolah, 50=PPD, 80=JPN
- ppd (VARCHAR) - PPD name for admin
- status (TINYINT) - 1=active
- last_login (DATETIME)
```

### sekolah
```sql
- kod_sekolah (VARCHAR, PK)
- nama_sekolah (VARCHAR)
- ppd (VARCHAR)
- alamat, poskod, bandar, telefon, email
```

### permohonan
```sql
- id (INT, PK)
- kod_sekolah (VARCHAR, FK)
- nama_program (VARCHAR)
- peringkat (ENUM: 'daerah', 'negeri')
- status (INT):
    0 = Draf
    1 = Dihantar (menunggu PPD)
    2 = Disemak PPD
    3 = Diluluskan PPD (untuk daerah, selesai)
    4 = Ditolak PPD
    5 = Menunggu JPN (untuk negeri)
    6 = Diluluskan JPN
    7 = Ditolak JPN
- ppd_verifikasi_oleh, ppd_verifikasi_tarikh
- jpn_verifikasi_oleh, jpn_verifikasi_tarikh
```

## Common Queries

### Get applications by PPD
```php
$stmt = $db->prepare("
    SELECT p.*, s.nama_sekolah, s.ppd
    FROM permohonan p
    JOIN sekolah s ON p.kod_sekolah = s.kod_sekolah
    WHERE s.ppd = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$ppd]);
```

### Get statistics
```php
$stats = $db->query("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status IN (3,6) THEN 1 ELSE 0 END) as diluluskan,
        SUM(CASE WHEN status IN (4,7) THEN 1 ELSE 0 END) as ditolak,
        SUM(CASE WHEN status IN (1,2,5) THEN 1 ELSE 0 END) as dalam_proses
    FROM permohonan
")->fetch();
```

### Update application status
```php
$stmt = $db->prepare("
    UPDATE permohonan
    SET status = ?,
        ppd_verifikasi_oleh = ?,
        ppd_verifikasi_tarikh = NOW()
    WHERE id = ?
");
$stmt->execute([$status, $userId, $id]);
```

## Database Class Usage

```php
use Core\Database;

$db = Database::getInstance();

// Query with parameters
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

// Direct query (no parameters)
$results = $db->query("SELECT * FROM sekolah ORDER BY nama_sekolah")->fetchAll();
```

## Schema Files Location
- `database/schema.sql` - Main schema
- `database/admin_users.sql` - Admin user seeds
- `database/sekolah_johor.sql` - School data
