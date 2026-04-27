# BSI Clinic — API Routes & Controllers (Flutter)

> Base URL: `https://api.bsiclinic.id/api/v1`
> Header: `Authorization: Bearer {jwt_token}` untuk semua endpoint terproteksi

---

## `routes/api.php`

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\SlotController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\EMRController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\IVTherapyController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\BloodTestController;

Route::prefix('v1')->group(function () {

    // ─── PUBLIC ROUTES (tidak perlu JWT) ────────────────────────
    Route::prefix('auth')->group(function () {
        Route::post('login',   [AuthController::class, 'login']);
        Route::post('refresh', [AuthController::class, 'refresh'])->middleware('jwt.auth');
    });

    Route::get('branches',        [BranchController::class, 'index']);
    Route::get('branches/{code}', [BranchController::class, 'show']);
    Route::get('services',        [ServiceController::class, 'index']);
    Route::get('services/{id}',   [ServiceController::class, 'show']);
    Route::get('doctors',         [DoctorController::class, 'index']);
    Route::get('doctors/{id}',    [DoctorController::class, 'show']);

    // ─── PROTECTED ROUTES (JWT required) ────────────────────────
    Route::middleware('jwt.auth')->group(function () {

        // Auth
        Route::post('auth/logout',          [AuthController::class, 'logout']);
        Route::get('auth/me',               [AuthController::class, 'me']);
        Route::put('auth/change-password',  [AuthController::class, 'changePassword']);

        // Patient Profile
        Route::get('patient/profile',  [PatientController::class, 'profile']);
        Route::put('patient/profile',  [PatientController::class, 'update']);

        // Doctors & Slots
        Route::get('doctors/{id}/schedule', [DoctorController::class, 'schedule']);
        Route::get('slots/available',        [SlotController::class, 'available']);
        Route::post('slots/lock',            [SlotController::class, 'lock']);
        Route::delete('slots/lock/{id}',     [SlotController::class, 'releaseLock']);

        // Bookings (Appointment + BSI Signature)
        Route::get('bookings',               [BookingController::class, 'index']);
        Route::post('bookings',              [BookingController::class, 'store']);
        Route::get('bookings/{id}',          [BookingController::class, 'show']);
        Route::put('bookings/{id}/cancel',   [BookingController::class, 'cancel']);
        Route::get('bookings/{id}/emr',      [BookingController::class, 'emr']);

        // IV Therapy
        Route::get('iv-therapy/chairs',              [IVTherapyController::class, 'chairs']);
        Route::get('iv-therapy/availability',        [IVTherapyController::class, 'availability']);
        Route::post('iv-therapy/bookings',           [IVTherapyController::class, 'store']);
        Route::get('iv-therapy/bookings',            [IVTherapyController::class, 'index']);
        Route::get('iv-therapy/bookings/{id}',       [IVTherapyController::class, 'show']);
        Route::put('iv-therapy/bookings/{id}/cancel',[IVTherapyController::class, 'cancel']);

        // Blood Test
        Route::get('blood-tests',              [BloodTestController::class, 'index']);
        Route::get('blood-tests/{id}',         [BloodTestController::class, 'show']);
        Route::get('blood-tests/{id}/results', [BloodTestController::class, 'results']);

        // EMR
        Route::get('emr',       [EMRController::class, 'index']);
        Route::get('emr/{id}',  [EMRController::class, 'show']);
        Route::get('emr/{id}/prescriptions', [EMRController::class, 'prescriptions']);

        // Notifications
        Route::get('notifications',               [NotificationController::class, 'index']);
        Route::put('notifications/{id}/read',     [NotificationController::class, 'markRead']);
        Route::put('notifications/read-all',      [NotificationController::class, 'markAllRead']);
    });
});
```

---

## `app/Http/Controllers/Api/AuthController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Helpers\JwtHelper;
use App\Repositories\PatientRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(private readonly PatientRepository $patientRepo) {}

    /**
     * Login pasien menggunakan no. rekam medis + password.
     * Response: JWT token + data pasien.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $patient = $this->patientRepo->findByMedicalRecordNo($request->medical_record_no);

        if (!$patient || !Hash::check($request->password, $patient->password)) {
            return response()->json([
                'success' => false,
                'message' => 'No. Rekam Medis atau password salah.',
            ], 401);
        }

        $tokenData = JwtHelper::generateToken($patient);

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data'    => [
                'token'   => $tokenData,
                'patient' => [
                    'id'                => $patient->id,
                    'medical_record_no' => $patient->medical_record_no,
                    'name'              => $patient->name,
                    'branch'            => $patient->branch->name,
                    'branch_code'       => $patient->branch->code,
                ],
            ],
        ]);
    }

    /**
     * Logout — invalidate token (client harus hapus token dari storage).
     */
    public function logout(Request $request): JsonResponse
    {
        // Dengan stateless JWT, logout hanya dilakukan di sisi client
        // Untuk enhanced security, bisa tambahkan blacklist token via Redis

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * Refresh JWT token.
     */
    public function refresh(Request $request): JsonResponse
    {
        $patient   = $request->user();
        $tokenData = JwtHelper::generateToken($patient);

        return response()->json([
            'success' => true,
            'data'    => ['token' => $tokenData],
        ]);
    }

    /**
     * Get profil pasien yang sedang login.
     */
    public function me(Request $request): JsonResponse
    {
        $patient = $request->user()->load('branch');

        return response()->json([
            'success' => true,
            'data'    => $patient,
        ]);
    }

    /**
     * Ganti password pasien.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:6|confirmed',
        ]);

        $patient = $request->user();

        if (!Hash::check($request->current_password, $patient->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password saat ini tidak sesuai.',
            ], 422);
        }

        $patient->update(['password' => bcrypt($request->new_password)]);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah.',
        ]);
    }
}
```

---

## `app/Http/Controllers/Api/BookingController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\BookingRequest;
use App\Services\BookingService;
use App\Repositories\BookingRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService    $bookingService,
        private readonly BookingRepository $bookingRepo,
    ) {}

    /**
     * Riwayat booking pasien yang sedang login.
     */
    public function index(Request $request): JsonResponse
    {
        $patient  = $request->user();
        $bookings = $this->bookingRepo->getPatientBookings($patient->id, $request->only('status', 'date_from', 'date_to'));

        return response()->json([
            'success' => true,
            'data'    => $bookings,
        ]);
    }

    /**
     * Buat booking baru dari Flutter.
     */
    public function store(BookingRequest $request): JsonResponse
    {
        $patient = $request->user();
        $data    = array_merge($request->validated(), ['patient_id' => $patient->id]);

        $booking = $this->bookingService->createBooking($data);

        return response()->json([
            'success' => true,
            'message' => 'Booking berhasil dibuat.',
            'data'    => $booking->load(['doctor.user', 'branch', 'service']),
        ], 201);
    }

    /**
     * Detail booking berdasarkan ID.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $patient = $request->user();
        $booking = $this->bookingRepo->findWithRelations($id);

        if (!$booking || $booking->patient_id !== $patient->id) {
            return response()->json(['success' => false, 'message' => 'Booking tidak ditemukan.'], 404);
        }

        return response()->json(['success' => true, 'data' => $booking]);
    }

    /**
     * Batalkan booking.
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $patient = $request->user();
        $booking = $this->bookingRepo->findWithRelations($id);

        if (!$booking || $booking->patient_id !== $patient->id) {
            return response()->json(['success' => false, 'message' => 'Booking tidak ditemukan.'], 404);
        }

        $booking = $this->bookingService->cancelBooking($booking, $request->reason);

        return response()->json([
            'success' => true,
            'message' => 'Booking berhasil dibatalkan.',
            'data'    => $booking,
        ]);
    }

    /**
     * Ambil EMR terkait booking (jika sudah finalized).
     */
    public function emr(Request $request, int $id): JsonResponse
    {
        $patient = $request->user();
        $booking = \App\Models\Booking::where('id', $id)
            ->where('patient_id', $patient->id)
            ->with(['emr.diagnoses', 'emr.prescriptions'])
            ->first();

        if (!$booking || !$booking->emr?->is_finalized) {
            return response()->json(['success' => false, 'message' => 'EMR belum tersedia.'], 404);
        }

        return response()->json(['success' => true, 'data' => $booking->emr]);
    }
}
```

---

## `app/Http/Controllers/Api/SlotController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SlotService;
use App\Services\LockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SlotController extends Controller
{
    public function __construct(
        private readonly SlotService  $slotService,
        private readonly LockService  $lockService,
    ) {}

    /**
     * Dapatkan slot yang tersedia untuk dokter pada tanggal tertentu.
     * GET /slots/available?doctor_id=1&branch_id=1&date=2024-01-15
     */
    public function available(Request $request): JsonResponse
    {
        $request->validate([
            'doctor_id' => 'required|integer|exists:doctors,id',
            'branch_id' => 'required|integer|exists:branches,id',
            'date'      => 'required|date|after_or_equal:today',
        ]);

        $slots = $this->slotService->getAvailableSlots(
            $request->doctor_id,
            $request->branch_id,
            $request->date
        );

        return response()->json([
            'success' => true,
            'data'    => $slots,
        ]);
    }

    /**
     * Buat soft lock untuk slot (TTL 5 menit).
     * POST /slots/lock
     */
    public function lock(Request $request): JsonResponse
    {
        $request->validate([
            'doctor_id'  => 'required|integer|exists:doctors,id',
            'branch_id'  => 'required|integer|exists:branches,id',
            'date'       => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time'   => 'required|date_format:H:i|after:start_time',
        ]);

        $lock = $this->lockService->acquireLock(
            'booking',
            $request->doctor_id,
            $request->branch_id,
            $request->date,
            $request->start_time,
            $request->end_time,
            $request->user()->id
        );

        return response()->json([
            'success'    => true,
            'message'    => 'Slot berhasil dikunci selama 5 menit.',
            'data'       => ['lock_id' => $lock->id, 'expires_at' => $lock->expires_at],
        ], 201);
    }

    /**
     * Batalkan lock yang sudah tidak diperlukan.
     * DELETE /slots/lock/{id}
     */
    public function releaseLock(Request $request, int $id): JsonResponse
    {
        $released = $this->lockService->releaseLockById($id);

        return response()->json([
            'success' => $released,
            'message' => $released ? 'Lock berhasil dilepas.' : 'Lock tidak ditemukan.',
        ]);
    }
}
```

---

## `app/Http/Controllers/Api/IVTherapyController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\IVTherapyBookingRequest;
use App\Services\IVTherapyService;
use App\Services\LockService;
use App\Repositories\IVTherapyRepository;
use App\Models\IVTherapyBooking;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class IVTherapyController extends Controller
{
    public function __construct(
        private readonly IVTherapyService    $ivService,
        private readonly LockService         $lockService,
        private readonly IVTherapyRepository $ivRepo,
    ) {}

    /**
     * Status kursi per cabang pada tanggal & waktu tertentu.
     * GET /iv-therapy/chairs?branch_id=1&date=2024-01-15&time=10:00
     */
    public function chairs(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id' => 'required|integer|exists:branches,id',
            'date'      => 'required|date',
            'time'      => 'required|date_format:H:i',
        ]);

        $statuses = $this->ivService->getChairStatuses(
            $request->branch_id,
            $request->date,
            $request->time
        );

        return response()->json(['success' => true, 'data' => $statuses]);
    }

    /**
     * Cek ketersediaan kursi IV di cabang pada waktu tertentu.
     * GET /iv-therapy/availability?branch_id=1&date=2024-01-15&start_time=10:00
     */
    public function availability(Request $request): JsonResponse
    {
        $request->validate([
            'branch_id'  => 'required|integer|exists:branches,id',
            'date'       => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
        ]);

        $result = $this->ivService->checkAvailability(
            $request->branch_id,
            $request->date,
            $request->start_time
        );

        return response()->json(['success' => true, 'data' => $result]);
    }

    /**
     * Buat booking IV Therapy.
     * POST /iv-therapy/bookings
     */
    public function store(IVTherapyBookingRequest $request): JsonResponse
    {
        $patient = $request->user();
        $data    = $request->validated();

        // Cek ketersediaan
        $availability = $this->ivService->checkAvailability(
            $data['branch_id'], $data['date'], $data['start_time']
        );

        if (!$availability['is_available']) {
            return response()->json([
                'success' => false,
                'message' => 'Maaf, kapasitas kursi IV penuh pada waktu yang dipilih.',
            ], 422);
        }

        // Assign kursi otomatis
        $service  = \App\Models\Service::findOrFail($data['service_id']);
        $start    = Carbon::parse($data['date'] . ' ' . $data['start_time']);
        $end      = $start->copy()->addHours($service->lock_duration_hours);
        $chairId  = $this->ivService->assignChair($data['branch_id'], $data['date'], $data['start_time'], $end->format('H:i:s'));

        if (!$chairId) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada kursi yang tersedia.',
            ], 422);
        }

        $booking = IVTherapyBooking::create([
            'booking_code'        => 'IV-' . strtoupper($data['branch_id']) . '-' . now()->format('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT),
            'patient_id'          => $patient->id,
            'branch_id'           => $data['branch_id'],
            'chair_id'            => $chairId,
            'service_id'          => $data['service_id'],
            'booking_date'        => $data['date'],
            'start_time'          => $data['start_time'],
            'end_time'            => $end->format('H:i'),
            'lock_duration_hours' => $service->lock_duration_hours,
            'notes'               => $data['notes'] ?? null,
            'status'              => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Booking IV Therapy berhasil dibuat.',
            'data'    => $booking->load(['branch', 'service', 'chair']),
        ], 201);
    }

    /**
     * Riwayat IV booking pasien.
     */
    public function index(Request $request): JsonResponse
    {
        $bookings = $this->ivRepo->getPatientHistory($request->user()->id);
        return response()->json(['success' => true, 'data' => $bookings]);
    }

    /**
     * Detail IV booking.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $booking = $this->ivRepo->findWithRelations($id);

        if (!$booking || $booking->patient_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Booking tidak ditemukan.'], 404);
        }

        return response()->json(['success' => true, 'data' => $booking]);
    }

    /**
     * Batalkan IV booking.
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $request->validate(['reason' => 'required|string|max:500']);
        $patient = $request->user();

        $booking = IVTherapyBooking::where('id', $id)
            ->where('patient_id', $patient->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->first();

        if (!$booking) {
            return response()->json(['success' => false, 'message' => 'Booking tidak dapat dibatalkan.'], 422);
        }

        $booking->update([
            'status'        => 'cancelled',
            'cancelled_at'  => now(),
            'cancel_reason' => $request->reason,
        ]);

        return response()->json(['success' => true, 'message' => 'Booking IV berhasil dibatalkan.']);
    }
}
```

---

## `app/Http/Controllers/Api/EMRController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Repositories\EMRRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EMRController extends Controller
{
    public function __construct(private readonly EMRRepository $emrRepo) {}

    /**
     * Riwayat kunjungan pasien (ringkasan EMR yang sudah finalized).
     */
    public function index(Request $request): JsonResponse
    {
        $emrs = $this->emrRepo->getPatientEMRs($request->user()->id);
        return response()->json(['success' => true, 'data' => $emrs]);
    }

    /**
     * Detail EMR satu kunjungan.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $emr = $this->emrRepo->findWithFullRelations($id);

        if (!$emr || $emr->patient_id !== $request->user()->id || !$emr->is_finalized) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan.'], 404);
        }

        return response()->json(['success' => true, 'data' => $emr]);
    }

    /**
     * Daftar resep dari kunjungan tertentu.
     */
    public function prescriptions(Request $request, int $id): JsonResponse
    {
        $emr = \App\Models\EMR::where('id', $id)
            ->where('patient_id', $request->user()->id)
            ->where('is_finalized', true)
            ->with('prescriptions')
            ->first();

        if (!$emr) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan.'], 404);
        }

        return response()->json(['success' => true, 'data' => $emr->prescriptions]);
    }
}
```

---

## `app/Http/Controllers/Api/BloodTestController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BloodTest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BloodTestController extends Controller
{
    /**
     * Riwayat blood test pasien.
     */
    public function index(Request $request): JsonResponse
    {
        $bloodTests = BloodTest::with(['branch', 'orderedBy'])
            ->where('patient_id', $request->user()->id)
            ->orderByDesc('scheduled_date')
            ->paginate(10);

        return response()->json(['success' => true, 'data' => $bloodTests]);
    }

    /**
     * Detail blood test.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $bloodTest = BloodTest::with(['branch', 'results'])
            ->where('id', $id)
            ->where('patient_id', $request->user()->id)
            ->first();

        if (!$bloodTest) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan.'], 404);
        }

        return response()->json(['success' => true, 'data' => $bloodTest]);
    }

    /**
     * Hasil lab lengkap dengan flag normal/abnormal.
     */
    public function results(Request $request, int $id): JsonResponse
    {
        $bloodTest = BloodTest::with('results')
            ->where('id', $id)
            ->where('patient_id', $request->user()->id)
            ->where('status', 'completed')
            ->first();

        if (!$bloodTest) {
            return response()->json(['success' => false, 'message' => 'Hasil belum tersedia.'], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'blood_test'       => $bloodTest,
                'results'          => $bloodTest->results,
                'has_critical'     => $bloodTest->hasCriticalResults(),
                'abnormal_count'   => $bloodTest->results->where('flag', '!=', 'normal')->count(),
            ],
        ]);
    }
}
```

---

## `app/Http/Controllers/Api/NotificationController.php`

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Daftar notifikasi pasien (terbaru dulu).
     */
    public function index(Request $request): JsonResponse
    {
        $notifications = Notification::where('patient_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        $unreadCount = Notification::where('patient_id', $request->user()->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
            'data'         => $notifications,
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca.
     */
    public function markRead(Request $request, int $id): JsonResponse
    {
        $notification = Notification::where('id', $id)
            ->where('patient_id', $request->user()->id)
            ->first();

        if (!$notification) {
            return response()->json(['success' => false, 'message' => 'Notifikasi tidak ditemukan.'], 404);
        }

        $notification->markAsRead();

        return response()->json(['success' => true, 'message' => 'Notifikasi ditandai dibaca.']);
    }

    /**
     * Tandai semua notifikasi sebagai sudah dibaca.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        Notification::where('patient_id', $request->user()->id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json(['success' => true, 'message' => 'Semua notifikasi ditandai dibaca.']);
    }
}
```

---

## Form Request Validations

### `app/Http/Requests/Api/LoginRequest.php`

```php
<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'medical_record_no' => 'required|string|max:20',
            'password'          => 'required|string|min:6',
        ];
    }

    public function messages(): array
    {
        return [
            'medical_record_no.required' => 'No. Rekam Medis wajib diisi.',
            'password.required'          => 'Password wajib diisi.',
        ];
    }
}
```

### `app/Http/Requests/Api/BookingRequest.php`

```php
<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class BookingRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'doctor_id'  => 'required|integer|exists:doctors,id',
            'branch_id'  => 'required|integer|exists:branches,id',
            'service_id' => 'required|integer|exists:services,id',
            'date'       => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'notes'      => 'nullable|string|max:1000',
        ];
    }
}
```

### `app/Http/Requests/Api/IVTherapyBookingRequest.php`

```php
<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class IVTherapyBookingRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'branch_id'  => 'required|integer|exists:branches,id',
            'service_id' => 'required|integer|exists:services,id,service_type,iv_therapy',
            'date'       => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'notes'      => 'nullable|string|max:1000',
        ];
    }
}
```
