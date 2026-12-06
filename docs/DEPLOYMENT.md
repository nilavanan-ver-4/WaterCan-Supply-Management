# Surya Water Can — Deployment Guide

## Backend (VPS with Docker + Nginx)

### Prerequisites

- Ubuntu 22.04+ VPS with at least 2GB RAM
- Domain name (e.g., `api.surya.example.com`)
- SSL certificate (Let's Encrypt)

### Setup

1. **Install Docker & Docker Compose**
```bash
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
sudo usermod -aG docker $USER
```

2. **Clone repository**
```bash
git clone https://github.com/nilavanan-ver-4/WaterCan-Supply-Management.git
cd WaterCan-Supply-Management/backend
```

3. **Configure environment**
```bash
cp .env.example .env
nano .env
```
Edit:
- `APP_URL=https://api.surya.example.com`
- `DB_PASSWORD` (strong password)
- `DB_ROOT_PASSWORD` (strong password)
- `SMS_DRIVER`, `SMS_PROVIDER_*` (for OTP via SMS)
- `FIREBASE_*` (FCM credentials)
- `OTP_EXPOSE_IN_RESPONSE=false` (production)

4. **Build and start containers**
```bash
docker compose up -d --build
```

5. **Initialize database**
```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan storage:link
```

6. **Set up Nginx reverse proxy with SSL**
```bash
sudo apt install nginx certbot python3-certbot-nginx
```

Create `/etc/nginx/sites-available/api.surya.example.com`:
```nginx
server {
    listen 80;
    server_name api.surya.example.com;

    location / {
        proxy_pass http://localhost:8000;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

Enable site and get SSL certificate:
```bash
sudo ln -s /etc/nginx/sites-available/api.surya.example.com /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
sudo certbot --nginx -d api.surya.example.com
```

7. **Test API**
```bash
curl https://api.surya.example.com/api/v1/settings
```

8. **View logs**
```bash
docker compose logs -f app
docker compose logs -f web
docker compose logs -f db
```

9. **Backup database**
```bash
docker compose exec db mysqldump -u surya -p surya_water_can > backup.sql
```

## Flutter Apps

### Admin App

1. **Build APK**
```bash
cd admin_app
flutter build apk --release
```

2. **Distribute**
- Share APK directly to staff (WhatsApp, email, internal distribution)
- Or publish to Google Play (internal testing track)

### Public App

1. **Build APK/AAB**
```bash
cd public_app
flutter build appbundle --release
# Output: build/app/outputs/bundle/release/app-release.aab
```

2. **Play Store setup**
- Create app in Google Play Console
- Upload AAB
- Add store listing (screenshots, description, privacy policy)
- Set up pricing & distribution
- Submit for review

3. **AdMob setup**
- Create app in AdMob console
- Create ad units (banner, interstitial, native)
- Update `.env` with production ad unit IDs
- Rebuild app with production IDs
- Link AdMob to Play Store app

### Firebase Setup (for push notifications)

1. **Create Firebase project**
- Go to https://console.firebase.google.com
- Create new project "Surya Water Can"
- Add Android app (package: `com.surya.watercan.customer`)
- Add iOS app (bundle ID: `com.surya.watercan.customer`)
- Download `google-services.json` (Android) and `GoogleService-Info.plist` (iOS)

2. **Backend Firebase credentials**
- Go to Project Settings → Service Accounts → Generate new private key
- Save JSON file to `backend/storage/app/firebase/credentials.json`
- Update `.env`: `FIREBASE_CREDENTIALS=storage/app/firebase/credentials.json`

3. **Enable Cloud Messaging**
- Firebase Console → Engage → Messaging
- Note the server key (legacy) or use VAPID keys (HTTP v1 API)
- Backend already uses Kreait Firebase PHP with HTTP v1 API

## Maintenance

### Update backend
```bash
cd backend
git pull
docker compose down
docker compose up -d --build
docker compose exec app php artisan migrate
```

### Monitor
```bash
docker compose ps
docker compose logs -f --tail=100 app
```

### Scale (if needed)
- Add more `app` containers (update `docker-compose.yml` to use replicas)
- Use external MySQL (RDS, etc.) instead of containerized DB
- Add Redis for caching/queues
- Use Laravel Horizon for queue monitoring
