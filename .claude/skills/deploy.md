# Deploy to VPS Hostinger

Skill untuk deploy sistem PGB Berkarya ke VPS Hostinger.

## Server Details
- **Domain**: pgb-berkarya.tsan.tech
- **IP Address**: 72.62.70.20
- **User**: root
- **Remote Path**: `/var/www/pgb-berkarya/`
- **Web Server**: Apache2 (Ubuntu)
- **SSL**: Let's Encrypt (auto-configured)

## Deploy Commands

### Deploy semua fail (recommended)
```bash
rsync -avz --delete \
    --exclude='config/database.php' \
    --exclude='uploads/' \
    --exclude='.git/' \
    --exclude='*.pem' \
    --exclude='Screenshot*.png' \
    --exclude='WhatsApp*.jpeg' \
    --exclude='*.csv' \
    --exclude='*.docx' \
    --exclude='backup_original/' \
    --exclude='pgb_berkarya.sql' \
    --exclude='test_*.php' \
    /Applications/XAMPP/xamppfiles/htdocs/pgb-berkarya/ \
    root@72.62.70.20:/var/www/pgb-berkarya/
```

### Deploy fail tertentu
```bash
scp <file_path> root@72.62.70.20:/var/www/pgb-berkarya/<remote_path>
```

### Deploy folder admin sahaja
```bash
scp admin/*.php root@72.62.70.20:/var/www/pgb-berkarya/admin/
```

### SSH ke server
```bash
ssh root@72.62.70.20
```

## Folder Structure di Server
```
/var/www/pgb-berkarya/
├── admin/           # Admin panel (PPD & JPN)
│   └── templates/   # Admin headers & footers
├── assets/          # CSS, JS, images
├── config/          # Configuration files
├── core/            # Core classes (App, Auth, Database)
├── database/        # SQL schema files
├── templates/       # School templates
└── uploads/         # Uploaded files (persist on server)
```

## Post-Deploy Commands
```bash
# Set ownership
ssh root@72.62.70.20 "chown -R www-data:www-data /var/www/pgb-berkarya"

# Set permissions
ssh root@72.62.70.20 "chmod -R 755 /var/www/pgb-berkarya && chmod -R 775 /var/www/pgb-berkarya/uploads"

# Restart Apache (jika perlu)
ssh root@72.62.70.20 "systemctl restart apache2"
```

## Important Notes
- **JANGAN** sync `config/database.php` - ia mengandungi credentials production
- **JANGAN** sync folder `uploads/` - data pengguna akan hilang
- Pastikan permission `www-data:www-data` selepas deploy
- Database credentials disimpan di server sahaja
