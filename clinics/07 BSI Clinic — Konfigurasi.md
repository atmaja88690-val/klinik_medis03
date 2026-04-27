# BSI Clinic — Konfigurasi

---

## `config/clinic.php`

```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Cabang BSI
    |--------------------------------------------------------------------------
    */
    'branches' => [
        'JMB' => [
            'name'           => 'BSI Jimbaran',
            'iv_chair_count' => 6,
        ],
        'CGU' => [
            'name'           => 'BSI Canggu',
            'iv_chair_count' => 11,
        ],
        'UBD' => [
            'name'           => 'BSI Ubud',
            'iv_chair_count' => 6,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Lock Duration per Layanan (dalam jam)
    |--------------------------------------------------------------------------
    | Durasi pemblokiran slot setelah booking dikonfirmasi.
    */
    'lock_duration' => [
        'bsi_signature' => 2.0,    // jam — termasuk blood test pre-screening
        'blood_test'    => 2.0,    // jam — pengambilan + tunggu hasil
        'iv_therapy'    => 1.5,    // jam — untuk semua cabang
        'consultation'  => 0.5,   // jam — konsultasi reguler
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Slot Dokter
    |--------------------------------------------------------------------------
    */
    'slot' => [
        'default_duration_minutes' => 30,   // durasi 1 slot default
        'default_buffer_minutes'   => 10,   // jeda antar slot default
        'soft_lock_ttl_seconds'    => 300,  // 5 menit TTL soft lock
        'generate_days_ahead'      => 30,   // generate slot untuk 30 hari ke depan
    ],

    /*
    |--------------------------------------------------------------------------
    | Aturan Pembatalan Booking
    |--------------------------------------------------------------------------
    */
    'booking' => [
        'cancel_before_hours' => 24,  // Minimal H-1 untuk pembatalan
        'max_active_bookings' => 3,   // Maksimal booking aktif per pasien
    ],

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Notifikasi
    |--------------------------------------------------------------------------
    */
    'notification' => [
        'reminder_day_before_hour' => 9,  // Jam 09:00 untuk kirim reminder H-1
    ],

];
```

---

## `config/auth.php`

```php
<?php

return [

    'defaults' => [
        'guard'     => 'web',
        'passwords' => 'users',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | Guard 'web'  : Session-based untuk Admin Panel (Model: User)
    | Guard 'api'  : Custom JWT untuk Flutter App (Model: Patient)
    |
    */
    'guards' => [
        'web' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],

        'api' => [
            'driver'   => 'token',   // Diganti custom via JwtAuthenticate middleware
            'provider' => 'patients',
            'hash'     => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    */
    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model'  => App\Models\User::class,
        ],

        'patients' => [
            'driver' => 'eloquent',
            'model'  => App\Models\Patient::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Reset
    |--------------------------------------------------------------------------
    */
    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table'    => 'password_reset_tokens',
            'expire'   => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,

];
```

---

## `config/jwt.php`

```php
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | JWT Secret Key
    |--------------------------------------------------------------------------
    | Key untuk sign JWT. Set via env: JWT_SECRET
    | Minimum 256 bit (32 karakter) untuk HS256.
    */
    'secret' => env('JWT_SECRET'),

    /*
    |--------------------------------------------------------------------------
    | JWT Algorithm
    |--------------------------------------------------------------------------
    */
    'algo' => 'HS256',

    /*
    |--------------------------------------------------------------------------
    | Token TTL (dalam menit)
    |--------------------------------------------------------------------------
    | JWT_TTL=10080  → 7 hari
    */
    'ttl' => env('JWT_TTL', 10080),

    /*
    |--------------------------------------------------------------------------
    | Refresh TTL (dalam menit)
    |--------------------------------------------------------------------------
    | JWT_REFRESH_TTL=20160  → 14 hari
    */
    'refresh_ttl' => env('JWT_REFRESH_TTL', 20160),

    /*
    |--------------------------------------------------------------------------
    | Issuer Claim
    |--------------------------------------------------------------------------
    */
    'iss' => env('APP_URL', 'https://bsiclinic.id'),

];
```

---

## `config/logging.php` (tambahan channel API)

```php
<?php
// Tambahkan channel 'api' ke array channels yang sudah ada

'channels' => [
    // ... channel lainnya ...

    'api' => [
        'driver' => 'daily',
        'path'   => storage_path('logs/api.log'),
        'level'  => 'info',
        'days'   => 14,
    ],
],
```

---

## Helper: `app/Helpers/JwtHelper.php`

```php
<?php

namespace App\Helpers;

use App\Models\Patient;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Carbon\Carbon;

class JwtHelper
{
    /**
     * Generate JWT token untuk pasien.
     */
    public static function generateToken(Patient $patient): array
    {
        $secret    = config('jwt.secret');
        $ttlMin    = config('jwt.ttl', 10080);
        $issuedAt  = Carbon::now();
        $expiresAt = $issuedAt->copy()->addMinutes($ttlMin);

        $payload = [
            'iss'    => config('jwt.iss'),
            'sub'    => $patient->id,
            'mrn'    => $patient->medical_record_no,
            'branch' => $patient->branch_id,
            'iat'    => $issuedAt->timestamp,
            'exp'    => $expiresAt->timestamp,
        ];

        $token = JWT::encode($payload, $secret, config('jwt.algo'));

        return [
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'expires_at'   => $expiresAt->toISOString(),
            'expires_in'   => $ttlMin * 60, // detik
        ];
    }

    /**
     * Decode dan validasi JWT token.
     */
    public static function decodeToken(string $token): object
    {
        return JWT::decode($token, new Key(config('jwt.secret'), config('jwt.algo')));
    }
}
```
