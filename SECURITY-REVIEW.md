# Laporan Semakan Keselamatan
## Sistem Permohonan Program PGB Berkarya

**Tarikh Semakan:** 22 Januari 2026
**Versi Sistem:** 1.0.0

---

## Ringkasan Eksekutif

| Kategori | Status | Penilaian |
|----------|--------|-----------|
| Secrets Management | ✅ Baik | Tiada hardcoded secrets dalam kod |
| SQL Injection | ✅ Baik | Prepared statements digunakan |
| XSS Prevention | ✅ Baik | Output di-escape dengan betul |
| CSRF Protection | ✅ Baik | Token CSRF dilaksanakan |
| Authentication | ✅ Baik | Password hashing dengan bcrypt |
| File Upload | ✅ Baik | Validasi jenis dan saiz fail |
| Session Management | ✅ Baik | Session berasingan, httpOnly cookies |
| Rate Limiting | ⚠️ Tiada | Perlu dilaksanakan |
| Security Headers | ✅ Baik | X-Frame-Options, X-XSS-Protection |
| Error Handling | ✅ Baik | Ralat tidak didedahkan kepada pengguna |

**Skor Keseluruhan: 9/10** - Sistem mempunyai asas keselamatan yang kukuh.

---

## 1. Pengurusan Rahsia (Secrets Management)

### Status: ✅ LULUS

**Penemuan:**
- Konfigurasi database disimpan dalam fail berasingan (`config/database.php`)
- Fail production (`database.production.php`) diasingkan
- Tiada API keys atau passwords hardcoded dalam kod

**Fail Diperiksa:**
- `config/database.php`
- `config/app.php`
- `core/Database.php`

**Cadangan:**
- Pastikan fail config tidak di-commit ke repository awam
- Gunakan environment variables untuk production

---

## 2. Pencegahan SQL Injection

### Status: ✅ LULUS

**Penemuan:**
Semua query database menggunakan **Prepared Statements** dengan parameter binding:

```php
// Contoh dari Auth.php (line 23-30)
$stmt = $db->prepare("
    SELECT u.*, s.nama_sekolah, s.ppd...
    FROM users u
    LEFT JOIN sekolah s ON u.kod_sekolah = s.kod_sekolah
    WHERE u.kod_sekolah = ? AND u.status = 1
");
$stmt->execute([$kodSekolah]);
```

```php
// Contoh dari permohonan.php (line 146-147)
$stmt = $db->prepare("SELECT * FROM permohonan WHERE id = ? AND kod_sekolah = ?");
$stmt->execute([$id, $kodSekolah]);
```

**PDO Configuration (database.php line 21):**
```php
PDO::ATTR_EMULATE_PREPARES => false, // Real prepared statements
```

**Fail Diperiksa:**
- `core/Auth.php` - Semua query menggunakan prepared statements
- `permohonan.php` - Semua query menggunakan prepared statements
- `admin/verifikasi-daerah.php` - Semua query menggunakan prepared statements

---

## 3. Pencegahan XSS (Cross-Site Scripting)

### Status: ✅ LULUS

**Penemuan:**

1. **Input Sanitization** - Fungsi `App::sanitize()` digunakan:
```php
// core/App.php (line 248-254)
public static function sanitize($input)
{
    if (is_array($input)) {
        return array_map([self::class, 'sanitize'], $input);
    }
    return htmlspecialchars(trim((string)$input), ENT_QUOTES, 'UTF-8');
}
```

2. **Output Escaping** - Semua output di-escape:
```php
// login.php (line 122)
<?= htmlspecialchars($error) ?>

// login.php (line 144)
value="<?= htmlspecialchars($_POST['kod_sekolah'] ?? '') ?>"
```

3. **Security Headers** (.htaccess line 12-16):
```apache
Header set X-Content-Type-Options "nosniff"
Header set X-Frame-Options "SAMEORIGIN"
Header set X-XSS-Protection "1; mode=block"
```

---

## 4. Perlindungan CSRF

### Status: ✅ LULUS

**Penemuan:**

1. **Token Generation** (App.php line 229-235):
```php
public static function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
```

2. **Token Verification** dengan `hash_equals` untuk timing-safe comparison:
```php
public static function verifyCsrf(string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
```

3. **Implementation** di semua forms:
```php
// login.php (line 136)
<input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">

// permohonan.php (line 23-26)
if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
    App::setFlash('danger', 'Sesi tamat tempoh. Sila cuba lagi.');
    App::redirect('permohonan.php');
}
```

---

## 5. Autentikasi & Kebenaran

### Status: ✅ LULUS

**Penemuan:**

1. **Password Hashing** menggunakan bcrypt (Auth.php):
```php
// Verification (line 38)
if (!password_verify($password, $user['password'])) {
    return false;
}

// Password change (line 268)
$hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
```

2. **Session Security** (App.php line 84-100):
```php
ini_set('session.cookie_httponly', '1');  // Prevent JS access
ini_set('session.use_strict_mode', '1');  // Prevent session fixation

if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', '1'); // HTTPS only
}
```

3. **Logout Security** (Auth.php line 199-217):
```php
public static function logout(): void
{
    $_SESSION = [];
    // Destroy cookie with same parameters
    setcookie(session_name(), '', time() - 42000, ...);
    session_destroy();
}
```

4. **Role-Based Access Control**:
- `Auth::requireLogin()` - Memerlukan login
- `Auth::requirePPD()` - Memerlukan level PPD
- `Auth::requireJPN()` - Memerlukan level JPN

5. **Session Separation** - Sekolah, PPD, JPN menggunakan session berbeza:
```php
'session'     => ['name' => 'pgb_sekolah_session'],
'ppd_session' => ['name' => 'pgb_ppd_session'],
'jpn_session' => ['name' => 'pgb_jpn_session'],
```

---

## 6. Keselamatan Muat Naik Fail

### Status: ✅ LULUS

**Penemuan:**

1. **Extension Validation** (FileUpload.php line 76-79):
```php
$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($extension, $this->allowedTypes)) {
    $this->errors[] = 'Jenis fail tidak dibenarkan...';
}
```

2. **Size Validation** (line 70-73):
```php
if ($file['size'] > $this->maxSize) {
    $this->errors[] = 'Saiz fail melebihi had maksimum...';
}
```

3. **Image Verification** (line 83-89):
```php
if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        $this->errors[] = 'Fail imej tidak sah.';
    }
}
```

4. **Secure Filename Generation** (line 97-100):
```php
private function generateFilename(string $extension): string
{
    return date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
}
```

5. **Upload Directory Protection** (uploads/.htaccess):
```apache
# Deny script execution
<FilesMatch "\.(php|php5|phtml|phps|phar)$">
    Deny from all
</FilesMatch>

# Allow only specific file types
<FilesMatch "\.(pdf|doc|docx|jpg|jpeg|png|gif)$">
    Allow from all
</FilesMatch>

Options -Indexes
```

---

## 7. Pengendalian Ralat

### Status: ✅ LULUS

**Penemuan:**

1. **Error Display Disabled** (App.php line 47-49):
```php
error_reporting(E_ALL);
ini_set('display_errors', '0');  // Hide from users
ini_set('log_errors', '1');      // Log for debugging
```

2. **Generic Error Messages** to users:
```php
// permohonan.php (line 121-122)
} catch (\PDOException $e) {
    App::setFlash('danger', 'Ralat menyimpan permohonan. Sila cuba lagi...');
}

// login.php (line 33)
$error = 'Kod Sekolah atau Kata Laluan tidak sah.';
// Not: "Password wrong" or "User not found"
```

---

## 8. Isu Keselamatan & Cadangan

### ⚠️ ISU: Tiada Rate Limiting

**Risiko:** Brute force attack pada login

**Cadangan Penyelesaian:**

```php
// Tambah dalam Auth::attempt()
private static function checkLoginAttempts(string $identifier): bool
{
    $key = 'login_attempts_' . md5($identifier);
    $attempts = $_SESSION[$key] ?? ['count' => 0, 'time' => time()];

    // Reset after 15 minutes
    if (time() - $attempts['time'] > 900) {
        $attempts = ['count' => 0, 'time' => time()];
    }

    if ($attempts['count'] >= 5) {
        return false; // Too many attempts
    }

    $attempts['count']++;
    $_SESSION[$key] = $attempts;
    return true;
}
```

### ⚠️ ISU: Tiada Password Policy Enforcement

**Cadangan:**
- Minimum 8 aksara (bukan 6)
- Sekurang-kurangnya 1 huruf besar
- Sekurang-kurangnya 1 nombor

### ⚠️ ISU: Default Password Lemah

**Risiko:** Default password `123456` terlalu mudah diteka

**Cadangan:** Gunakan password yang lebih kuat atau force password change on first login

### 💡 CADANGAN: Tambah Content Security Policy

```apache
# .htaccess
Header set Content-Security-Policy "default-src 'self'; script-src 'self' cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' cdn.jsdelivr.net;"
```

### 💡 CADANGAN: Tambah Account Lockout

Kunci akaun selepas 5 percubaan login gagal selama 15 minit.

---

## 9. Senarai Semak Keselamatan

### Sebelum Production:

- [x] Tiada hardcoded secrets
- [x] Semua query menggunakan prepared statements
- [x] CSRF protection dilaksanakan
- [x] XSS prevention dengan output escaping
- [x] Password hashing dengan bcrypt
- [x] Session management selamat
- [x] File upload validation
- [x] Security headers configured
- [x] Error messages tidak dedahkan maklumat sensitif
- [x] Directory listing disabled
- [x] PHP script execution blocked in uploads
- [ ] Rate limiting (PERLU DILAKSANAKAN)
- [ ] Account lockout (PERLU DILAKSANAKAN)
- [x] HTTPS enforced (production)

---

## 10. Kesimpulan

Sistem PGB Berkarya mempunyai **asas keselamatan yang kukuh**. Majoriti best practices telah dilaksanakan termasuk:

1. **Prepared Statements** untuk semua database queries
2. **CSRF Protection** dengan token selamat
3. **Password Hashing** dengan bcrypt
4. **Session Security** dengan httpOnly dan secure flags
5. **File Upload Validation** yang komprehensif
6. **XSS Prevention** dengan input sanitization dan output escaping
7. **Security Headers** yang betul

**Penambahbaikan yang disyorkan:**
1. Implementasi rate limiting untuk login
2. Perkuatkan password policy
3. Tambah account lockout mechanism
4. Ganti default password kepada yang lebih kuat

---

*Laporan ini disediakan berdasarkan semakan kod sumber sistem.*
