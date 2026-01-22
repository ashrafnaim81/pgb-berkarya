# PGB Berkarya Project Overview

Sistem Permohonan Program PGB Berkarya untuk JPN Johor.

## System Purpose

Sistem ini menguruskan permohonan program dari sekolah-sekolah di Johor:
1. **Sekolah** menghantar permohonan program (daerah/negeri)
2. **PPD** memverifikasi permohonan dari sekolah dalam daerah mereka
3. **JPN** memverifikasi permohonan program peringkat negeri

## User Roles

| Role | Level | Login Page | Dashboard |
|------|-------|------------|-----------|
| Sekolah | 1-49 | `/login.php` | `/index.php` |
| PPD | 50-79 | `/admin/ppd-login.php` | `/admin/index.php` |
| JPN | 80+ | `/admin/jpn-login.php` | `/admin/jpn-index.php` |

## Application Flow

```
Sekolah Submit → PPD Review →
  ├── Program Daerah: PPD Approve/Reject (END)
  └── Program Negeri: PPD Approve → JPN Review → JPN Approve/Reject (END)
```

## Directory Structure

```
pgb-berkarya/
├── admin/                    # Admin panel
│   ├── bootstrap-ppd.php     # PPD session init
│   ├── bootstrap-jpn.php     # JPN session init
│   ├── ppd-login.php         # PPD login
│   ├── jpn-login.php         # JPN login
│   ├── index.php             # PPD dashboard
│   ├── jpn-index.php         # JPN dashboard
│   ├── verifikasi-*.php      # PPD verification pages
│   ├── jpn-*.php             # JPN pages
│   └── templates/
│       ├── header.php        # PPD header (green)
│       ├── header-jpn.php    # JPN header (dark blue)
│       └── footer.php
├── core/
│   ├── App.php               # Main application class
│   ├── Auth.php              # Authentication
│   └── Database.php          # Database connection
├── config/
│   ├── app.php               # App config (development)
│   ├── app.production.php    # Production config
│   ├── database.php          # DB config (development)
│   └── database.production.php
├── templates/                # School portal templates
├── includes/                 # Shared includes
├── assets/                   # Static files
├── uploads/                  # User uploads
├── database/                 # SQL files
├── bootstrap.php             # School session init
├── login.php                 # School login
├── index.php                 # School dashboard
└── deploy.sh                 # AWS deployment script
```

## Key Files

### Core Classes
- `core/App.php` - Session, config, routing, flash messages
- `core/Auth.php` - Login, logout, level checking
- `core/Database.php` - PDO wrapper singleton

### Bootstrap Files
- `bootstrap.php` - School session (`session`)
- `admin/bootstrap-ppd.php` - PPD session (`ppd_session`)
- `admin/bootstrap-jpn.php` - JPN session (`jpn_session`)

## Important Conventions

1. **Naming**: JPN files prefixed with `jpn-`, PPD files prefixed with `ppd-` or no prefix
2. **Sessions**: NEVER mix session bootstrap files
3. **Colors**: Each portal has consistent color theme
4. **Language**: Interface in Bahasa Melayu

## Test Credentials (Development)

- **School**: JBA0004 / 123456
- **PPD**: ppd_johorbahru / admin123
- **JPN**: jpn_admin / admin123
