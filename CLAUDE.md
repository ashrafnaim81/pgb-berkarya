# Claude Code Instructions - PGB Berkarya

## Quick Reference

### AWS Deployment
```bash
# IP: 13.250.201.197
# Path: /opt/bitnami/apache/htdocs/pgb-berkarya/
scp -i "./LightsailDefaultKey-ap-southeast-1 (5).pem" <file> bitnami@13.250.201.197:/opt/bitnami/apache/htdocs/pgb-berkarya/<path>
```

### Session Architecture
| Portal | Bootstrap | Header | Color |
|--------|-----------|--------|-------|
| Sekolah | `bootstrap.php` | `templates/header.php` | Biru `#0d6efd` |
| PPD | `admin/bootstrap-ppd.php` | `admin/templates/header.php` | Hijau `#2d5016` |
| JPN | `admin/bootstrap-jpn.php` | `admin/templates/header-jpn.php` | Biru Gelap `#1e3c72` |

### User Levels
- Sekolah: 1-49
- PPD: 50-79
- JPN: 80+

### Important Rules
1. **JANGAN** campur session bootstrap antara portal
2. **JANGAN** upload ke `/opt/bitnami/apache/htdocs/` - gunakan path penuh dengan `/pgb-berkarya/`
3. **PASTIKAN** warna header sama dengan warna login page
4. **GUNAKAN** `header-jpn.php` untuk semua halaman JPN
5. **GUNAKAN** `header.php` untuk semua halaman PPD

### Skills Available
- `.claude/skills/deploy.md` - AWS deployment
- `.claude/skills/create-admin-page.md` - Create PPD/JPN pages
- `.claude/skills/theme-colors.md` - Color management
- `.claude/skills/database.md` - Database operations
- `.claude/skills/project-overview.md` - System overview

### Test Credentials
- School: JBA0004 / 123456
- PPD: ppd_johorbahru / admin123
- JPN: jpn_admin / admin123
