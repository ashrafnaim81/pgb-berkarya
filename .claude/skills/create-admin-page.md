# Create Admin Page

Skill untuk mencipta halaman admin baru (PPD atau JPN).

## Session Architecture

Sistem ini menggunakan 3 session berasingan:

| Portal | Session Name | Bootstrap File | Header Template |
|--------|-------------|----------------|-----------------|
| Sekolah | `session` | `bootstrap.php` | `templates/header.php` |
| PPD | `ppd_session` | `admin/bootstrap-ppd.php` | `admin/templates/header.php` |
| JPN | `jpn_session` | `admin/bootstrap-jpn.php` | `admin/templates/header-jpn.php` |

## User Levels

```php
// config/app.php
'user_levels' => [
    'sekolah' => 1,    // Level 1-49
    'ppd' => 50,       // Level 50-79
    'jpn' => 80,       // Level 80+
]
```

## Template: PPD Page

```php
<?php
/**
 * PPD Page Title
 * Description
 */

require_once __DIR__ . '/bootstrap-ppd.php';

use Core\App;
use Core\Auth;
use Core\Database;

Auth::requirePPD();

$db = Database::getInstance();
$currentPage = 'page-name';  // For sidebar active state
$pageTitle = 'Page Title';

// Your logic here

require_once __DIR__ . '/templates/header.php';
?>

<!-- Your HTML content -->

<?php require_once __DIR__ . '/templates/footer.php'; ?>
```

## Template: JPN Page

```php
<?php
/**
 * JPN Page Title
 * Description
 */

require_once __DIR__ . '/bootstrap-jpn.php';

use Core\App;
use Core\Auth;
use Core\Database;

Auth::requireJPN();

$db = Database::getInstance();
$currentPage = 'page-name';  // For sidebar active state
$pageTitle = 'Page Title';

// Your logic here

require_once __DIR__ . '/templates/header-jpn.php';
?>

<!-- Your HTML content -->

<?php require_once __DIR__ . '/templates/footer.php'; ?>
```

## Adding to Sidebar

### PPD Sidebar (admin/templates/header.php)
```php
<a class="nav-link <?= $currentPage === 'new-page' ? 'active' : '' ?>"
   href="<?= App::baseUrl('admin/new-page.php') ?>">
    <i class="bi bi-icon-name me-2"></i> Menu Text
</a>
```

### JPN Sidebar (admin/templates/header-jpn.php)
```php
<a class="nav-link <?= $currentPage === 'jpn-new-page' ? 'active' : '' ?>"
   href="<?= App::baseUrl('admin/jpn-new-page.php') ?>">
    <i class="bi bi-icon-name me-2"></i> Menu Text
</a>
```

## Common Patterns

### Flash Messages
```php
App::setFlash('success', 'Berjaya!');
App::setFlash('danger', 'Ralat!');
App::setFlash('warning', 'Amaran!');
```

### CSRF Protection
```php
// In form
<input type="hidden" name="csrf_token" value="<?= App::csrfToken() ?>">

// In handler
if (!App::verifyCsrf($_POST['csrf_token'] ?? '')) {
    $error = 'Sesi tamat tempoh.';
}
```

### Database Query
```php
$stmt = $db->prepare("SELECT * FROM table WHERE id = ?");
$stmt->execute([$id]);
$result = $stmt->fetch();  // Single row
$results = $stmt->fetchAll();  // Multiple rows
```
