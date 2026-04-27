# BSI Clinic — Setup & Installation Guide

## Prerequisites

- PHP 8.2+ dengan ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`
- Composer 2.x
- MySQL 8.0
- Node.js 18+ & NPM (untuk Bootstrap asset)
- Flutter SDK 3.x (untuk mobile client)
- Redis (opsional, untuk cache & queue production)

---

## 1. Clone & Install Laravel

```bash
# Clone repository
git clone https://github.com/your-org/bsi-clinic.git
cd bsi-clinic

# Install PHP dependencies
composer install

# Install Node dependencies (Bootstrap 5 + Vite)
npm install
```

---

## 2. Konfigurasi Environment

```bash
# Copy .env dari template
cp .env.example .env

# Generate application key
php artisan key:generate
```

Edit `.env` sesuai environment (lihat `14-deployment.md` untuk file `.env` lengkap):

```env
APP_NAME="BSI Clinic"
APP_ENV=local
APP_KEY=               # Di-generate oleh key:generate
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Makassar

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bsi_clinic
DB_USERNAME=root
DB_PASSWORD=secret

JWT_SECRET=            # Di-generate oleh jwt:secret (langkah 5)
JWT_TTL=10080
JWT_REFRESH_TTL=20160

QUEUE_CONNECTION=database
CACHE_DRIVER=file
FILESYSTEM_DISK=local
```

---

## 3. Setup Database MySQL

```bash
# Buat database di MySQL
mysql -u root -p -e "CREATE DATABASE bsi_clinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Atau via SQL:
# CREATE DATABASE bsi_clinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

---

## 4. Jalankan Migrasi

```bash
# Jalankan semua migrasi (buat semua tabel)
php artisan migrate

# Jika ingin fresh (hapus semua tabel dan buat ulang)
php artisan migrate:fresh
```

---

## 5. Generate JWT Secret

```bash
# Generate JWT secret key (otomatis tulis ke .env)
php artisan jwt:secret

# Atau set manual di .env:
# JWT_SECRET=your-256-bit-secret-string-minimum-32-chars
```

---

## 6. Seed Data Awal

```bash
# Jalankan semua seeder (cabang, kursi IV, layanan, superadmin)
php artisan db:seed

# Atau seed per class:
php artisan db:seed --class=BranchSeeder
php artisan db:seed --class=IVChairSeeder
php artisan db:seed --class=ServiceSeeder
php artisan db:seed --class=SuperAdminSeeder
php artisan db:seed --class=DoctorScheduleSeeder
```

---

## 7. Setup Storage Link

```bash
# Buat symbolic link public/storage → storage/app/public
php artisan storage:link
```

---

## 8. Build Frontend Assets (Bootstrap 5)

```bash
# Development
npm run dev

# Production build
npm run build
```

---

## 9. Setup Queue (Background Jobs)

```bash
# Buat tabel queue di database
php artisan queue:table
php artisan migrate

# Jalankan queue worker (development)
php artisan queue:work --queue=notifications,default

# Jalankan dengan jumlah worker tertentu
php artisan queue:work --queue=notifications,default --tries=3 --timeout=60
```

Untuk production, gunakan **Supervisor** (lihat `14-deployment.md`).

---

## 10. Setup Scheduler (Cron)

```bash
# Tambahkan entry ini ke crontab server:
* * * * * cd /path/to/bsi-clinic && php artisan schedule:run >> /dev/null 2>&1
```

Jadwal yang dijalankan:
- **Setiap menit:** `clinic:clean-expired-locks` — hapus soft lock kedaluwarsa
- **Setiap hari 08:00 WITA:** `clinic:send-reminders` — kirim reminder H-1
- **Setiap hari 00:01 WITA:** `clinic:generate-daily-slots` — generate slot 30 hari ke depan

---

## 11. Jalankan Development Server

```bash
# Start Laravel development server
php artisan serve

# Start dengan host dan port custom
php artisan serve --host=0.0.0.0 --port=8000
```

---

## 12. Setup Flutter Client

```bash
# Masuk ke direktori Flutter
cd bsi_clinic_flutter

# Install dependencies
flutter pub get

# Generate kode (jika menggunakan build_runner)
flutter pub run build_runner build --delete-conflicting-outputs

# Jalankan di emulator/device
flutter run

# Build APK release
flutter build apk --release

# Build iOS
flutter build ios --release
```

---

## 13. Konfigurasi API URL di Flutter

Edit `lib/core/constants/api_constants.dart`:

```dart
class ApiConstants {
  // Development
  static const String baseUrl = 'http://10.0.2.2:8000/api/v1';  // Android emulator
  // static const String baseUrl = 'http://localhost:8000/api/v1';  // iOS simulator

  // Production
  // static const String baseUrl = 'https://api.bsiclinic.id/api/v1';
}
```

---

## 14. Artisan Commands Custom

```bash
# Hapus booking locks yang sudah kedaluwarsa
php artisan clinic:clean-expired-locks

# Kirim reminder appointment H-1
php artisan clinic:send-reminders

# Generate slot dokter untuk N hari ke depan
php artisan clinic:generate-daily-slots --days=30

# Contoh generate no. rekam medis (untuk testing)
php artisan tinker
>>> app(App\Services\MedicalRecordNumberService::class)->generate(1)
# Output: "BSI-JMB-2024-00001"
```

---

## 15. Testing

```bash
# Jalankan semua test
php artisan test

# Jalankan test spesifik
php artisan test --filter=BookingTest
php artisan test --filter=IVTherapyBookingTest
php artisan test --filter=SlotServiceTest

# Jalankan dengan coverage (butuh Xdebug/PCOV)
php artisan test --coverage

# Menggunakan Pest
./vendor/bin/pest
./vendor/bin/pest --filter=ConflictDetectionTest
```

---

## Urutan Setup Ringkas (Quick Start)

```bash
git clone https://github.com/your-org/bsi-clinic.git && cd bsi-clinic
composer install && npm install
cp .env.example .env
php artisan key:generate
# Edit .env (DB credentials)
php artisan migrate
php artisan jwt:secret
php artisan db:seed
php artisan storage:link
npm run build
php artisan serve
```
