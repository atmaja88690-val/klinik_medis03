# BSI Clinic — Deployment Guide

---

## `.env.example` (Lengkap)

```env
# ═══════════════════════════════════════════════════════
# APPLICATION
# ═══════════════════════════════════════════════════════
APP_NAME="BSI Clinic"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://api.bsiclinic.id
APP_TIMEZONE=Asia/Makassar

# ═══════════════════════════════════════════════════════
# DATABASE — MySQL 8
# ═══════════════════════════════════════════════════════
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bsi_clinic
DB_USERNAME=bsi_clinic_user
DB_PASSWORD=strong_password_here

# ═══════════════════════════════════════════════════════
# JWT (firebase/php-jwt)
# ═══════════════════════════════════════════════════════
JWT_SECRET=                 # Min 32 karakter, generate dengan: openssl rand -base64 48
JWT_TTL=10080               # 7 hari dalam menit
JWT_REFRESH_TTL=20160       # 14 hari dalam menit

# ═══════════════════════════════════════════════════════
# SESSION (untuk Admin Panel)
# ═══════════════════════════════════════════════════════
SESSION_DRIVER=database
SESSION_LIFETIME=480        # 8 jam dalam menit
SESSION_COOKIE=bsi_clinic_session
SESSION_SECURE_COOKIE=true

# ═══════════════════════════════════════════════════════
# CACHE
# ═══════════════════════════════════════════════════════
CACHE_DRIVER=file           # Upgrade ke redis untuk production traffic tinggi
# CACHE_DRIVER=redis
# REDIS_HOST=127.0.0.1
# REDIS_PASSWORD=null
# REDIS_PORT=6379

# ═══════════════════════════════════════════════════════
# QUEUE
# ═══════════════════════════════════════════════════════
QUEUE_CONNECTION=database   # Gunakan redis jika butuh lebih scalable
# QUEUE_CONNECTION=redis

# ═══════════════════════════════════════════════════════
# FILE STORAGE
# ═══════════════════════════════════════════════════════
FILESYSTEM_DISK=local       # Gunakan s3 untuk production
# AWS_ACCESS_KEY_ID=
# AWS_SECRET_ACCESS_KEY=
# AWS_DEFAULT_REGION=ap-southeast-1
# AWS_BUCKET=bsi-clinic-storage

# ═══════════════════════════════════════════════════════
# MAIL (SMTP)
# ═══════════════════════════════════════════════════════
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=noreply@bsiclinic.id
MAIL_PASSWORD=smtp_password_here
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@bsiclinic.id
MAIL_FROM_NAME="BSI Clinic"

# ═══════════════════════════════════════════════════════
# LOGGING
# ═══════════════════════════════════════════════════════
LOG_CHANNEL=daily
LOG_LEVEL=error             # error untuk production, debug untuk development
LOG_DEPRECATIONS_CHANNEL=null

# ═══════════════════════════════════════════════════════
# CORS (jika API diakses dari browser/Flutter Web)
# ═══════════════════════════════════════════════════════
# CORS_ALLOWED_ORIGINS=*
```

---

## `composer.json`

```json
{
    "name": "bsi/clinic-api",
    "description": "BSI Clinic — Laravel 11 API + Admin Panel",
    "type": "project",
    "require": {
        "php": "^8.2",
        "laravel/framework": "^11.0",
        "firebase/php-jwt": "^6.10",
        "spatie/laravel-activitylog": "^4.8",
        "league/fractal": "^0.20",
        "barryvdh/laravel-dompdf": "^2.1",
        "maatwebsite/excel": "^3.1",
        "fruitcake/laravel-cors": "^3.0"
    },
    "require-dev": {
        "fakerphp/faker": "^1.23",
        "laravel/telescope": "^5.0",
        "laravel/pint": "^1.0",
        "mockery/mockery": "^1.6",
        "nunomaduro/collision": "^8.0",
        "pestphp/pest": "^2.0",
        "pestphp/pest-plugin-laravel": "^2.0"
    },
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Database\\Factories\\": "database/factories/",
            "Database\\Seeders\\": "database/seeders/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Tests\\": "tests/"
        }
    },
    "scripts": {
        "post-autoload-dump": [
            "Illuminate\\Foundation\\ComposerScripts::postAutoloadDump",
            "@php artisan package:discover --ansi"
        ],
        "post-install-cmd": [
            "@php artisan key:generate --ansi",
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\""
        ],
        "post-update-cmd": [
            "@php artisan vendor:publish --tag=laravel-assets --ansi --force"
        ],
        "lint": "pint",
        "test": "pest"
    },
    "extra": {
        "laravel": {
            "dont-discover": []
        }
    },
    "config": {
        "optimize-autoloader": true,
        "preferred-install": "dist",
        "sort-packages": true,
        "allow-plugins": {
            "pestphp/pest-plugin": true,
            "php-http/discovery": true
        }
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
```

---

## Konfigurasi Nginx (Contoh)

```nginx
server {
    listen 80;
    listen 443 ssl;
    server_name api.bsiclinic.id;

    ssl_certificate     /etc/letsencrypt/live/api.bsiclinic.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/api.bsiclinic.id/privkey.pem;

    root /var/www/bsi-clinic/public;
    index index.php;

    # Security headers
    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-XSS-Protection "1; mode=block";
    add_header X-Content-Type-Options "nosniff";

    # Main Laravel router
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # PHP-FPM
    location ~ \.php$ {
        fastcgi_pass  unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    # Storage public
    location /storage {
        alias /var/www/bsi-clinic/storage/app/public;
    }

    # Deny access to .env and hidden files
    location ~ /\. {
        deny all;
    }

    location = /favicon.ico { log_not_found off; }
    location = /robots.txt  { log_not_found off; }

    # Gzip compression
    gzip on;
    gzip_types text/plain text/css application/json;

    # Max upload size (untuk lampiran EMR)
    client_max_body_size 10M;
}
```

---

## Supervisor Config (Queue Worker)

File: `/etc/supervisor/conf.d/bsi-clinic-worker.conf`

```ini
[program:bsi-clinic-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/bsi-clinic/artisan queue:work database --queue=notifications,default --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/bsi-clinic/storage/logs/worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=3
stopwaitsecs=3600
```

```bash
# Aktifkan supervisor
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start bsi-clinic-worker:*

# Cek status
sudo supervisorctl status

# Restart setelah deploy
sudo supervisorctl restart bsi-clinic-worker:*
```

---

## Cron Job (Scheduler)

```bash
# Edit crontab
crontab -e

# Tambahkan:
* * * * * www-data cd /var/www/bsi-clinic && php artisan schedule:run >> /dev/null 2>&1
```

---

## Deployment Checklist

```bash
# ─── INITIAL DEPLOYMENT ─────────────────────────────────

# 1. Clone repo
git clone https://github.com/your-org/bsi-clinic.git /var/www/bsi-clinic
cd /var/www/bsi-clinic

# 2. Install dependencies
composer install --no-dev --optimize-autoloader
npm install && npm run build

# 3. Setup environment
cp .env.example .env
php artisan key:generate

# 4. Edit .env dengan kredensial production
nano .env

# 5. Setup database
php artisan migrate --force
php artisan db:seed --force

# 6. Generate JWT secret
php artisan jwt:secret

# 7. Setup storage
php artisan storage:link
mkdir -p storage/logs storage/framework/{cache,sessions,views}
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# 8. Optimize
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# 9. Setup Supervisor & Cron (lihat bagian di atas)


# ─── UPDATE / REDEPLOY ──────────────────────────────────

git pull origin main
composer install --no-dev --optimize-autoloader
npm run build
php artisan migrate --force

# Clear & rebuild caches
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Restart queue workers
sudo supervisorctl restart bsi-clinic-worker:*

# Restart PHP-FPM
sudo systemctl restart php8.2-fpm
```

---

## Testing

### Unit Tests

```bash
# Semua test
php artisan test

# Feature: API
php artisan test tests/Feature/Api/

# Feature: Booking conflict detection
php artisan test --filter=ConflictDetectionTest

# Unit: SlotService
php artisan test --filter=SlotServiceTest

# Unit: LockService
php artisan test --filter=LockServiceTest
```

### Contoh Feature Test

```php
<?php
// tests/Feature/Api/BookingTest.php

namespace Tests\Feature\Api;

use App\Models\Patient;
use App\Models\Branch;
use App\Models\Doctor;
use App\Models\User;
use App\Models\Service;
use App\Models\DoctorSchedule;
use App\Helpers\JwtHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;
    private string  $token;
    private Doctor  $doctor;
    private Branch  $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::factory()->create(['code' => 'JMB', 'iv_chair_count' => 6]);

        $user          = User::factory()->create(['branch_id' => $this->branch->id, 'role' => 'doctor']);
        $this->doctor  = Doctor::factory()->create(['user_id' => $user->id]);

        $this->patient = Patient::factory()->create(['branch_id' => $this->branch->id]);
        $this->token   = JwtHelper::generateToken($this->patient)['access_token'];

        Service::factory()->create(['code' => 'CONSULTATION', 'service_type' => 'consultation', 'lock_duration_hours' => 0.5]);

        DoctorSchedule::factory()->create([
            'doctor_id'  => $this->doctor->id,
            'branch_id'  => $this->branch->id,
            'date'       => Carbon::tomorrow()->toDateString(),
            'start_time' => '09:00:00',
            'end_time'   => '17:00:00',
            'is_off'     => false,
        ]);
    }

    public function test_patient_can_see_available_slots(): void
    {
        $response = $this->withToken($this->token)->getJson('/api/v1/slots/available?' . http_build_query([
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'date'      => Carbon::tomorrow()->toDateString(),
        ]));

        $response->assertOk()
                 ->assertJsonStructure(['success', 'data'])
                 ->assertJsonPath('success', true);

        $this->assertNotEmpty($response->json('data'));
    }

    public function test_patient_can_create_booking(): void
    {
        $slots = $this->withToken($this->token)->getJson('/api/v1/slots/available?' . http_build_query([
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'date'      => Carbon::tomorrow()->toDateString(),
        ]))->json('data');

        $firstSlot = collect($slots)->firstWhere('status', 'available');
        $service   = Service::where('code', 'CONSULTATION')->first();

        $response = $this->withToken($this->token)->postJson('/api/v1/bookings', [
            'doctor_id'  => $this->doctor->id,
            'branch_id'  => $this->branch->id,
            'service_id' => $service->id,
            'date'       => Carbon::tomorrow()->toDateString(),
            'start_time' => $firstSlot['start'],
            'notes'      => 'Test booking',
        ]);

        $response->assertCreated()
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure(['data' => ['id', 'booking_code', 'status']]);
    }

    public function test_duplicate_booking_at_same_slot_is_rejected(): void
    {
        $slots   = $this->withToken($this->token)->getJson('/api/v1/slots/available?' . http_build_query([
            'doctor_id' => $this->doctor->id,
            'branch_id' => $this->branch->id,
            'date'      => Carbon::tomorrow()->toDateString(),
        ]))->json('data');

        $firstSlot = collect($slots)->firstWhere('status', 'available');
        $service   = Service::where('code', 'CONSULTATION')->first();

        $bookingData = [
            'doctor_id'  => $this->doctor->id,
            'branch_id'  => $this->branch->id,
            'service_id' => $service->id,
            'date'       => Carbon::tomorrow()->toDateString(),
            'start_time' => $firstSlot['start'],
        ];

        // Booking pertama harus berhasil
        $this->withToken($this->token)->postJson('/api/v1/bookings', $bookingData)->assertCreated();

        // Booking kedua di slot yang sama harus ditolak
        $this->withToken($this->token)->postJson('/api/v1/bookings', $bookingData)->assertUnprocessable();
    }
}
```

---

## Monitoring & Logging

```bash
# Lihat log aplikasi
tail -f /var/www/bsi-clinic/storage/logs/laravel.log

# Lihat log API
tail -f /var/www/bsi-clinic/storage/logs/api.log

# Lihat log queue worker
tail -f /var/www/bsi-clinic/storage/logs/worker.log

# Monitor queue jobs
php artisan queue:monitor database:notifications,database:default

# Cek failed jobs
php artisan queue:failed

# Retry semua failed jobs
php artisan queue:retry all
```

---

## Catatan Keamanan Production

1. **JWT_SECRET** — gunakan string acak minimum 256 bit: `openssl rand -base64 48`
2. **APP_DEBUG=false** — wajib di production
3. **Database password** — gunakan password kuat (minimal 16 karakter, campuran)
4. **HTTPS** — selalu aktifkan SSL dengan Let's Encrypt
5. **Rate limiting** — tambahkan rate limiter di `RouteServiceProvider` untuk endpoint API
6. **File upload** — batasi tipe file (MIME validation) dan ukuran di Nginx
7. **Admin Panel** — pertimbangkan IP whitelist untuk akses `/admin`
8. **Backup** — setup automated backup database harian (mysqldump + cron + S3)
9. **PHP Extensions** — pastikan `opcache` aktif untuk performa optimal
10. **Default passwords** — ganti semua password default seeder setelah first deploy
