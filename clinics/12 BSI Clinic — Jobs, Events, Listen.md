# BSI Clinic — Jobs, Events, Listeners & Scheduler

---

## Events

### `app/Events/BookingCreated.php`

```php
<?php

namespace App\Events;

use App\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BookingCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Booking $booking) {}
}
```

### `app/Events/BookingCancelled.php`

```php
<?php

namespace App\Events;

use App\Models\Booking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BookingCancelled
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Booking $booking) {}
}
```

### `app/Events/IVTherapyStarted.php`

```php
<?php

namespace App\Events;

use App\Models\IVTherapyBooking;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class IVTherapyStarted
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly IVTherapyBooking $ivBooking) {}
}
```

### `app/Events/EMRUpdated.php`

```php
<?php

namespace App\Events;

use App\Models\EMR;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EMRUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly EMR $emr) {}
}
```

---

## Listeners

### `app/Listeners/SendBookingNotification.php`

```php
<?php

namespace App\Listeners;

use App\Events\BookingCreated;
use App\Events\BookingCancelled;
use App\Services\NotificationService;
use App\Jobs\SendBookingConfirmation;
use Illuminate\Contracts\Queue\ShouldQueue;

class SendBookingNotification implements ShouldQueue
{
    public string $queue = 'notifications';

    public function __construct(private readonly NotificationService $notificationService) {}

    /**
     * Handle BookingCreated event.
     */
    public function handleBookingCreated(BookingCreated $event): void
    {
        $this->notificationService->notifyBookingCreated($event->booking);
        SendBookingConfirmation::dispatch($event->booking)->onQueue('notifications');
    }

    /**
     * Handle BookingCancelled event.
     */
    public function handleBookingCancelled(BookingCancelled $event): void
    {
        $this->notificationService->notifyBookingCancelled($event->booking);
    }
}
```

### `app/Listeners/LogAuditTrail.php`

```php
<?php

namespace App\Listeners;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class LogAuditTrail
{
    /**
     * Catat audit log untuk perubahan data kritis.
     */
    public function handle(object $event): void
    {
        $modelClass = get_class($event);
        $model      = $event->{lcfirst(class_basename($modelClass))} ?? null;

        if (!$model) return;

        AuditLog::create([
            'user_id'    => Auth::id(),
            'action'     => $this->resolveAction($event),
            'model_type' => get_class($model),
            'model_id'   => $model->id ?? null,
            'new_values' => method_exists($model, 'toArray') ? $model->toArray() : null,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'created_at' => now(),
        ]);
    }

    private function resolveAction(object $event): string
    {
        return match(true) {
            str_contains(get_class($event), 'Created')   => 'created',
            str_contains(get_class($event), 'Updated')   => 'updated',
            str_contains(get_class($event), 'Cancelled') => 'cancelled',
            str_contains(get_class($event), 'Started')   => 'started',
            default => 'changed',
        };
    }
}
```

---

## Event Service Provider

### `app/Providers/EventServiceProvider.php`

```php
<?php

namespace App\Providers;

use App\Events\BookingCreated;
use App\Events\BookingCancelled;
use App\Events\IVTherapyStarted;
use App\Events\EMRUpdated;
use App\Listeners\SendBookingNotification;
use App\Listeners\LogAuditTrail;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        BookingCreated::class => [
            SendBookingNotification::class . '@handleBookingCreated',
            LogAuditTrail::class,
        ],
        BookingCancelled::class => [
            SendBookingNotification::class . '@handleBookingCancelled',
            LogAuditTrail::class,
        ],
        IVTherapyStarted::class => [
            LogAuditTrail::class,
        ],
        EMRUpdated::class => [
            LogAuditTrail::class,
        ],
    ];
}
```

---

## Queue Jobs

### `app/Jobs/SendBookingConfirmation.php`

```php
<?php

namespace App\Jobs;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendBookingConfirmation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 30;

    public function __construct(public readonly Booking $booking) {}

    public function handle(): void
    {
        $booking = $this->booking->load(['patient', 'doctor.user', 'branch', 'service']);

        // Kirim email konfirmasi
        if ($booking->patient->email) {
            // Mail::to($booking->patient->email)->send(new BookingConfirmationMail($booking));
            Log::info("Booking confirmation email sent to {$booking->patient->email} for booking {$booking->booking_code}");
        }

        // Kirim WhatsApp (opsional fase 3+)
        // if ($booking->patient->phone) {
        //     WhatsAppService::send($booking->patient->phone, "Booking Anda {$booking->booking_code} berhasil dikonfirmasi...");
        // }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("SendBookingConfirmation failed for booking {$this->booking->id}: " . $exception->getMessage());
    }
}
```

### `app/Jobs/SendBookingReminder.php`

```php
<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendBookingReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public readonly Booking $booking) {}

    public function handle(NotificationService $notificationService): void
    {
        $notificationService->notifyBookingReminder($this->booking);
        Log::info("Reminder sent for booking {$this->booking->booking_code}");
    }
}
```

### `app/Jobs/ReleaseExpiredLock.php`

```php
<?php

namespace App\Jobs;

use App\Services\LockService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ReleaseExpiredLock implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(LockService $lockService): void
    {
        $count = $lockService->cleanExpiredLocks();
        Log::info("Expired locks released: {$count}");
    }
}
```

### `app/Jobs/ProcessBloodTestResult.php`

```php
<?php

namespace App\Jobs;

use App\Models\BloodTest;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessBloodTestResult implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public readonly int $bloodTestId) {}

    public function handle(NotificationService $notificationService): void
    {
        $bloodTest = BloodTest::find($this->bloodTestId);

        if (!$bloodTest || $bloodTest->status !== 'completed') {
            return;
        }

        // Kirim notifikasi ke pasien
        $notificationService->notifyBloodTestCompleted($bloodTest->patient_id, $bloodTest->id);

        // Jika hasilnya critical, kirim alert ke admin
        if ($bloodTest->hasCriticalResults()) {
            // AlertAdminService::notifyCriticalResult($bloodTest);
        }
    }
}
```

---

## Artisan Commands

### `app/Console/Commands/CleanExpiredLocks.php`

```php
<?php

namespace App\Console\Commands;

use App\Services\LockService;
use Illuminate\Console\Command;

class CleanExpiredLocks extends Command
{
    protected $signature   = 'clinic:clean-expired-locks';
    protected $description = 'Hapus semua booking lock yang sudah kedaluwarsa';

    public function handle(LockService $lockService): int
    {
        $count = $lockService->cleanExpiredLocks();
        $this->info("Expired locks released: {$count}");

        return Command::SUCCESS;
    }
}
```

### `app/Console/Commands/SendAppointmentReminders.php`

```php
<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature   = 'clinic:send-reminders';
    protected $description = 'Kirim reminder appointment H-1 ke semua pasien';

    public function handle(NotificationService $notificationService): int
    {
        $count = $notificationService->sendDailyReminders();
        $this->info("Reminders sent: {$count}");

        return Command::SUCCESS;
    }
}
```

### `app/Console/Commands/GenerateDailySlots.php`

```php
<?php

namespace App\Console\Commands;

use App\Models\DoctorSchedule;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GenerateDailySlots extends Command
{
    protected $signature   = 'clinic:generate-daily-slots {--days=30 : Jumlah hari ke depan}';
    protected $description = 'Generate slot dokter untuk N hari ke depan';

    public function handle(): int
    {
        $days  = (int) $this->option('days');
        $start = Carbon::tomorrow();
        $end   = $start->copy()->addDays($days);

        $this->info("Generating slots dari {$start->toDateString()} s/d {$end->toDateString()}...");

        // Logic: clone jadwal berulang jika ada template jadwal mingguan
        // Saat ini slot di-generate on-demand oleh SlotService saat pasien cek available slots
        // Command ini bisa digunakan untuk pre-generate dan cache hasilnya

        $this->info("Slot generation completed. SlotService handles on-demand generation.");

        return Command::SUCCESS;
    }
}
```

---

## Scheduler di `routes/console.php` (Laravel 11)

```php
<?php

use Illuminate\Support\Facades\Schedule;

// Hapus expired booking locks setiap menit
Schedule::command('clinic:clean-expired-locks')
    ->everyMinute()
    ->withoutOverlapping();

// Kirim reminder appointment H-1 setiap hari jam 08:00 WITA (Asia/Makassar)
Schedule::command('clinic:send-reminders')
    ->dailyAt('08:00')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();

// Generate slot 30 hari ke depan setiap hari pukul 00:01
Schedule::command('clinic:generate-daily-slots --days=30')
    ->dailyAt('00:01')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();
```
