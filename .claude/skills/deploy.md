# Deploy to AWS Lightsail

Skill untuk deploy sistem PGB Berkarya ke AWS Lightsail.

## Server Details
- **IP Address**: 13.250.201.197
- **User**: bitnami
- **PEM Key**: `./LightsailDefaultKey-ap-southeast-1 (5).pem`
- **Remote Path**: `/opt/bitnami/apache/htdocs/pgb-berkarya/`
- **Domain**: pgb-berkarya.tsan.tech

## Deploy Commands

### Deploy semua fail
```bash
chmod 400 "./LightsailDefaultKey-ap-southeast-1 (5).pem"
rsync -avz --progress \
    --exclude '.git' \
    --exclude 'node_modules' \
    --exclude '.DS_Store' \
    --exclude '*.pem' \
    --exclude 'deploy.sh' \
    --exclude 'test_*.php' \
    -e "ssh -i \"./LightsailDefaultKey-ap-southeast-1 (5).pem\" -o StrictHostKeyChecking=no" \
    ./ bitnami@13.250.201.197:/opt/bitnami/apache/htdocs/pgb-berkarya/
```

### Deploy fail tertentu
```bash
scp -i "./LightsailDefaultKey-ap-southeast-1 (5).pem" -o StrictHostKeyChecking=no \
    <file_path> bitnami@13.250.201.197:/opt/bitnami/apache/htdocs/pgb-berkarya/<remote_path>
```

### SSH ke server
```bash
ssh -i "./LightsailDefaultKey-ap-southeast-1 (5).pem" bitnami@13.250.201.197
```

## Folder Structure di Server
```
/opt/bitnami/apache/htdocs/pgb-berkarya/
├── admin/           # Admin panel (PPD & JPN)
├── assets/          # CSS, JS, images
├── config/          # Configuration files
├── core/            # Core classes (App, Auth, Database)
├── database/        # SQL schema files
├── includes/        # Shared includes
├── templates/       # School templates
└── uploads/         # Uploaded files
```

## Important Notes
- Sentiasa gunakan path penuh: `/opt/bitnami/apache/htdocs/pgb-berkarya/`
- JANGAN upload ke `/opt/bitnami/apache/htdocs/` sahaja
- Pastikan permission betul selepas upload: `sudo chown -R bitnami:daemon <path>`
