# Theme Colors

Skill untuk menguruskan warna tema sistem PGB Berkarya.

## Color Scheme

| Portal | Primary Color | Gradient |
|--------|--------------|----------|
| **Sekolah** | `#0d6efd` (Biru) | `#0d6efd` → `#0b5ed7` |
| **PPD** | `#2d5016` (Hijau) | `#2d5016` → `#4a7c23` |
| **JPN** | `#1e3c72` (Biru Gelap) | `#1e3c72` → `#2a5298` |

## Files to Update

### School (Biru)
- `login.php` - Line 53: body background
- `templates/header.php` - School header (uses Bootstrap primary)

### PPD (Hijau)
- `admin/ppd-login.php` - Lines 55, 70: body & header background
- `admin/templates/header.php` - Lines 25, 46-51, 82: navbar & sidebar

### JPN (Biru Gelap)
- `admin/jpn-login.php` - Lines 55, 70: body & header background
- `admin/templates/header-jpn.php` - Lines 24, 45-50, 81: navbar & sidebar

## CSS Pattern

### Navbar Gradient
```css
.navbar-admin {
    background: linear-gradient(135deg, #PRIMARY 0%, #SECONDARY 100%) !important;
}
```

### Sidebar Active State
```css
.sidebar .nav-link:hover {
    background: #f8f9fa;
    border-left-color: #PRIMARY;
}
.sidebar .nav-link.active {
    background: #LIGHT_BG;  /* Light version of primary */
    border-left-color: #PRIMARY;
    color: #PRIMARY;
    font-weight: 600;
}
```

### Badge Color
```css
.badge-ppd { background: #2d5016; }
.badge-jpn { background: #1e3c72; }
```

## Updating Colors

1. Update login page background
2. Update header navbar gradient
3. Update sidebar hover/active colors
4. Update badge colors
5. Deploy to AWS

## Consistency Rule

**PENTING**: Warna header MESTI sama dengan warna login page masing-masing:
- Login Sekolah (biru) = Header Sekolah (biru)
- Login PPD (hijau) = Header PPD (hijau)
- Login JPN (biru gelap) = Header JPN (biru gelap)
