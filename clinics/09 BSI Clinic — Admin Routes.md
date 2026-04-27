# BSI Clinic — Admin Routes & Controllers

> Prefix: `/admin` | Auth: Session-based (Guard: web)

---

## `routes/web.php`

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\LogoutController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\SlotController;
use App\Http\Controllers\Admin\EMRController;
use App\Http\Controllers\Admin\IVTherapyController;
use App\Http\Controllers\Admin\BloodTestController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;

// ─── AUTH ────────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->group(function () {

    // Login / Logout (public)
    Route::get('login',         [LoginController::class, 'showForm'])->name('login');
    Route::post('login',        [LoginController::class, 'login'])->name('login.post');
    Route::post('logout',       [LogoutController::class, 'logout'])->name('logout');

    // ─── AUTHENTICATED ROUTES ────────────────────────────────────
    Route::middleware(['admin.auth', 'branch'])->group(function () {

        // Dashboard
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // ── Semua Role (superadmin, admin, doctor, nurse, staff) ──
        Route::middleware('role:superadmin,admin,doctor,nurse,staff')->group(function () {
            Route::get('bookings',                  [BookingController::class, 'index'])->name('bookings.index');
            Route::get('bookings/{booking}',        [BookingController::class, 'show'])->name('bookings.show');
            Route::get('bookings/calendar',         [BookingController::class, 'calendar'])->name('bookings.calendar');
            Route::patch('bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status');
        });

        // ── Superadmin + Admin + Staff ──────────────────────────
        Route::middleware('role:superadmin,admin,staff')->group(function () {
            Route::get('patients',              [PatientController::class, 'index'])->name('patients.index');
            Route::get('patients/create',       [PatientController::class, 'create'])->name('patients.create');
            Route::post('patients',             [PatientController::class, 'store'])->name('patients.store');
            Route::get('patients/{patient}',    [PatientController::class, 'show'])->name('patients.show');
            Route::get('patients/{patient}/edit', [PatientController::class, 'edit'])->name('patients.edit');
            Route::put('patients/{patient}',    [PatientController::class, 'update'])->name('patients.update');
            Route::post('patients/{patient}/reset-password', [PatientController::class, 'resetPassword'])->name('patients.reset-password');
            Route::get('patients/export',       [PatientController::class, 'export'])->name('patients.export');

            Route::get('bookings/create',           [BookingController::class, 'create'])->name('bookings.create');
            Route::post('bookings',                 [BookingController::class, 'store'])->name('bookings.store');

            Route::get('blood-test/orders',         [BloodTestController::class, 'orders'])->name('blood-test.orders');
            Route::post('blood-test',               [BloodTestController::class, 'store'])->name('blood-test.store');
        });

        // ── IV Therapy (Semua role kecuali doctor) ──────────────
        Route::middleware('role:superadmin,admin,nurse,staff')->group(function () {
            Route::get('iv-therapy',                [IVTherapyController::class, 'index'])->name('iv-therapy.index');
            Route::get('iv-therapy/booking',        [IVTherapyController::class, 'create'])->name('iv-therapy.create');
            Route::post('iv-therapy',               [IVTherapyController::class, 'store'])->name('iv-therapy.store');
            Route::get('iv-therapy/monitoring',     [IVTherapyController::class, 'monitoring'])->name('iv-therapy.monitoring');
            Route::patch('iv-therapy/{booking}/status', [IVTherapyController::class, 'updateStatus'])->name('iv-therapy.status');
        });

        // ── Blood Test Results (Nurse & Doctor & Admin) ─────────
        Route::middleware('role:superadmin,admin,doctor,nurse')->group(function () {
            Route::get('blood-test/results',        [BloodTestController::class, 'results'])->name('blood-test.results');
            Route::get('blood-test/{id}/results',   [BloodTestController::class, 'showResults'])->name('blood-test.show-results');
            Route::post('blood-test/{id}/results',  [BloodTestController::class, 'storeResults'])->name('blood-test.store-results');
        });

        // ── EMR (Doctor + Admin) ─────────────────────────────────
        Route::middleware('role:superadmin,admin,doctor')->group(function () {
            Route::get('emr',                   [EMRController::class, 'index'])->name('emr.index');
            Route::get('emr/create',            [EMRController::class, 'create'])->name('emr.create');
            Route::post('emr',                  [EMRController::class, 'store'])->name('emr.store');
            Route::get('emr/{emr}',             [EMRController::class, 'show'])->name('emr.show');
            Route::put('emr/{emr}',             [EMRController::class, 'update'])->name('emr.update');
            Route::post('emr/{emr}/finalize',   [EMRController::class, 'finalize'])->name('emr.finalize');
            Route::post('emr/{emr}/prescriptions',  [EMRController::class, 'addPrescription'])->name('emr.prescriptions.add');
            Route::post('emr/{emr}/diagnoses',      [EMRController::class, 'addDiagnosis'])->name('emr.diagnoses.add');
            Route::post('emr/{emr}/attachments',    [EMRController::class, 'uploadAttachment'])->name('emr.attachments.upload');
        });

        // ── Schedule (Admin) ────────────────────────────────────
        Route::middleware('role:superadmin,admin')->group(function () {
            Route::get('schedules',             [ScheduleController::class, 'index'])->name('schedules.index');
            Route::get('schedules/create',      [ScheduleController::class, 'create'])->name('schedules.create');
            Route::post('schedules',            [ScheduleController::class, 'store'])->name('schedules.store');
            Route::put('schedules/{schedule}',  [ScheduleController::class, 'update'])->name('schedules.update');
            Route::get('schedules/employee',    [ScheduleController::class, 'employee'])->name('schedules.employee');
            Route::post('schedules/employee',   [ScheduleController::class, 'storeEmployee'])->name('schedules.employee.store');

            Route::resource('doctors',   DoctorController::class);
            Route::resource('employees', EmployeeController::class);

            Route::get('reports/booking',       [ReportController::class, 'booking'])->name('reports.booking');
            Route::get('reports/revenue',       [ReportController::class, 'revenue'])->name('reports.revenue');
            Route::get('reports/occupancy',     [ReportController::class, 'occupancy'])->name('reports.occupancy');
        });

        // ── Superadmin Only ──────────────────────────────────────
        Route::middleware('role:superadmin')->group(function () {
            Route::resource('users', UserController::class);
            Route::get('branches/settings',     [BranchController::class, 'settings'])->name('branches.settings');
            Route::put('branches/{branch}',     [BranchController::class, 'update'])->name('branches.update');
        });
    });
});
```

---

## `app/Http/Controllers/Admin/Auth/LoginController.php`

```php
<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showForm()
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::guard('web')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::guard('web')->user();
            if (!$user->is_active) {
                Auth::guard('web')->logout();
                return back()->withErrors(['email' => 'Akun Anda tidak aktif.']);
            }

            return redirect()->intended(route('admin.dashboard'));
        }

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }
}
```

---

## `app/Http/Controllers/Admin/Auth/LogoutController.php`

```php
<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Anda telah logout.');
    }
}
```

---

## `app/Http/Controllers/Admin/DashboardController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Repositories\BookingRepository;
use App\Repositories\IVTherapyRepository;
use App\Services\IVTherapyService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(
        private readonly BookingRepository    $bookingRepo,
        private readonly IVTherapyRepository  $ivRepo,
        private readonly IVTherapyService     $ivService,
    ) {}

    public function index()
    {
        $user     = Auth::guard('web')->user();
        $branchId = $user->isSuperAdmin() ? request('branch_id', 1) : $user->branch_id;
        $today    = Carbon::today()->toDateString();

        $stats       = $this->bookingRepo->getTodayStats($branchId);
        $upcoming    = $this->bookingRepo->getUpcomingBookings($branchId, 2);
        $ivActive    = $this->ivRepo->getActiveTodayByBranch($branchId);
        $ivStatus    = $this->ivService->getChairStatuses($branchId, $today, Carbon::now()->format('H:i'));

        return view('admin.dashboard.index', compact(
            'stats', 'upcoming', 'ivActive', 'ivStatus', 'branchId'
        ));
    }
}
```

---

## `app/Http/Controllers/Admin/PatientController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PatientStoreRequest;
use App\Services\PatientService;
use App\Repositories\PatientRepository;
use App\Models\Patient;
use App\Models\Branch;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function __construct(
        private readonly PatientService    $patientService,
        private readonly PatientRepository $patientRepo,
    ) {}

    public function index(Request $request)
    {
        $patients = $this->patientRepo->paginate($request->only('branch_id', 'search', 'is_active'));
        $branches = Branch::where('is_active', true)->get();

        return view('admin.patients.index', compact('patients', 'branches'));
    }

    public function create()
    {
        $branches = Branch::where('is_active', true)->get();
        return view('admin.patients.create', compact('branches'));
    }

    public function store(PatientStoreRequest $request)
    {
        $result = $this->patientService->registerPatient($request->validated());

        return redirect()->route('admin.patients.show', $result['patient'])
            ->with('success', "Pasien berhasil didaftarkan.")
            ->with('plain_password', $result['plain_password'])
            ->with('medical_record_no', $result['patient']->medical_record_no);
    }

    public function show(int $id)
    {
        $patient = $this->patientRepo->findWithMedicalHistory($id);
        abort_if(!$patient, 404);

        return view('admin.patients.show', compact('patient'));
    }

    public function edit(Patient $patient)
    {
        $branches = Branch::where('is_active', true)->get();
        return view('admin.patients.edit', compact('patient', 'branches'));
    }

    public function update(Request $request, Patient $patient)
    {
        $data = $request->validate([
            'name'              => 'required|string|max:150',
            'phone'             => 'nullable|string|max:20',
            'email'             => 'nullable|email|max:150',
            'address'           => 'nullable|string',
            'emergency_contact' => 'nullable|string|max:150',
            'emergency_phone'   => 'nullable|string|max:20',
        ]);

        $patient->update($data);

        return redirect()->route('admin.patients.show', $patient)
            ->with('success', 'Data pasien berhasil diperbarui.');
    }

    public function resetPassword(Patient $patient)
    {
        $plain = $this->patientService->resetPassword($patient);

        return redirect()->route('admin.patients.show', $patient)
            ->with('success', 'Password berhasil direset.')
            ->with('plain_password', $plain);
    }

    public function export(Request $request)
    {
        // Export CSV pasien — implementasi dengan Maatwebsite Excel
        // return Excel::download(new PatientsExport($request->only('branch_id')), 'patients.csv');
    }
}
```

---

## `app/Http/Controllers/Admin/BookingController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookingManualRequest;
use App\Services\BookingService;
use App\Repositories\BookingRepository;
use App\Models\Booking;
use App\Models\Doctor;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService    $bookingService,
        private readonly BookingRepository $bookingRepo,
    ) {}

    public function index(Request $request)
    {
        $user     = Auth::guard('web')->user();
        $branchId = $user->isSuperAdmin() ? $request->get('branch_id') : $user->branch_id;

        $bookings = Booking::with(['patient', 'doctor.user', 'service'])
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->when($request->date, fn($q) => $q->where('booking_date', $request->date))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->search, fn($q) => $q->where('booking_code', 'like', "%{$request->search}%")
                ->orWhereHas('patient', fn($p) => $p->where('name', 'like', "%{$request->search}%"))
            )
            ->orderByDesc('booking_date')->orderBy('start_time')
            ->paginate(20);

        $branches = Branch::where('is_active', true)->get();

        return view('admin.bookings.index', compact('bookings', 'branches'));
    }

    public function create()
    {
        $doctors  = Doctor::with('user')->where('is_active', true)->get();
        $patients = Patient::where('is_active', true)->orderBy('name')->get();
        $services = Service::where('is_active', true)->get();
        $branches = Branch::where('is_active', true)->get();

        return view('admin.bookings.create', compact('doctors', 'patients', 'services', 'branches'));
    }

    public function store(BookingManualRequest $request)
    {
        $user    = Auth::guard('web')->user();
        $data    = $request->validated();
        $booking = $this->bookingService->createBooking($data, $user->id);

        return redirect()->route('admin.bookings.show', $booking)
            ->with('success', "Booking {$booking->booking_code} berhasil dibuat.");
    }

    public function show(Booking $booking)
    {
        $booking->load(['patient', 'doctor.user', 'branch', 'service', 'emr.diagnoses', 'emr.prescriptions', 'bloodTest.results']);
        return view('admin.bookings.show', compact('booking'));
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        $request->validate(['status' => 'required|in:confirmed,checked_in,completed,no_show,cancelled']);

        $updateData = ['status' => $request->status];

        if ($request->status === 'cancelled') {
            $request->validate(['cancel_reason' => 'required|string']);
            $updateData['cancelled_at']  = now();
            $updateData['cancel_reason'] = $request->cancel_reason;
        }

        $booking->update($updateData);

        return back()->with('success', 'Status booking berhasil diperbarui.');
    }

    public function calendar(Request $request)
    {
        $user     = Auth::guard('web')->user();
        $branchId = $user->isSuperAdmin() ? $request->get('branch_id', 1) : $user->branch_id;
        $doctors  = Doctor::with('user')->where('is_active', true)->get();
        $branches = Branch::where('is_active', true)->get();

        return view('admin.bookings.calendar', compact('doctors', 'branches', 'branchId'));
    }
}
```

---

## `app/Http/Controllers/Admin/EMRController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EMRStoreRequest;
use App\Services\EMRService;
use App\Repositories\EMRRepository;
use App\Models\EMR;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class EMRController extends Controller
{
    public function __construct(
        private readonly EMRService    $emrService,
        private readonly EMRRepository $emrRepo,
    ) {}

    public function index(Request $request)
    {
        $user    = Auth::guard('web')->user();
        $doctorId = $user->isDoctor() ? $user->doctor->id : $request->get('doctor_id');

        $emrs = EMR::with(['patient', 'doctor.user', 'branch'])
            ->when($doctorId, fn($q) => $q->where('doctor_id', $doctorId))
            ->when(!$user->isSuperAdmin(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->orderByDesc('visit_date')
            ->paginate(20);

        return view('admin.emr.index', compact('emrs'));
    }

    public function create(Request $request)
    {
        $booking = $request->booking_id ? Booking::with(['patient', 'doctor'])->find($request->booking_id) : null;
        return view('admin.emr.create', compact('booking'));
    }

    public function store(EMRStoreRequest $request)
    {
        $user = Auth::guard('web')->user();
        $emr  = $this->emrService->saveEMR($request->validated(), $user->doctor->id, $user->branch_id);

        return redirect()->route('admin.emr.show', $emr)
            ->with('success', 'EMR berhasil disimpan.');
    }

    public function show(EMR $emr)
    {
        $emr->load(['patient', 'doctor.user', 'branch', 'diagnoses', 'prescriptions', 'attachments', 'booking', 'ivBooking']);
        return view('admin.emr.show', compact('emr'));
    }

    public function update(EMRStoreRequest $request, EMR $emr)
    {
        abort_if($emr->is_finalized, 403, 'EMR sudah difinalisasi.');
        $emr->update($request->validated());

        return redirect()->route('admin.emr.show', $emr)->with('success', 'EMR berhasil diperbarui.');
    }

    public function finalize(EMR $emr)
    {
        $user = Auth::guard('web')->user();
        $this->emrService->finalizeEMR($emr, $user->id);

        return redirect()->route('admin.emr.show', $emr)->with('success', 'EMR berhasil difinalisasi.');
    }

    public function addDiagnosis(Request $request, EMR $emr)
    {
        $data = $request->validate([
            'icd10_code'  => 'nullable|string|max:10',
            'description' => 'required|string|max:255',
            'is_primary'  => 'boolean',
        ]);
        $this->emrService->addDiagnosis($emr, $data);

        return back()->with('success', 'Diagnosis ditambahkan.');
    }

    public function addPrescription(Request $request, EMR $emr)
    {
        $data = $request->validate([
            'medication_name' => 'required|string|max:150',
            'dosage'          => 'nullable|string|max:100',
            'frequency'       => 'nullable|string|max:100',
            'duration'        => 'nullable|string|max:100',
            'notes'           => 'nullable|string',
        ]);
        $this->emrService->addPrescription($emr, $data);

        return back()->with('success', 'Resep ditambahkan.');
    }

    public function uploadAttachment(Request $request, EMR $emr)
    {
        $request->validate([
            'file'      => 'required|file|max:10240', // max 10MB
            'file_type' => 'required|in:lab_result,radiology,photo,document,other',
        ]);

        $path = $request->file('file')->store("emr/{$emr->id}", 'public');

        $emr->attachments()->create([
            'file_type'   => $request->file_type,
            'file_path'   => $path,
            'file_name'   => $request->file('file')->getClientOriginalName(),
            'file_size'   => $request->file('file')->getSize(),
            'uploaded_by' => Auth::id(),
            'created_at'  => now(),
        ]);

        return back()->with('success', 'File berhasil diunggah.');
    }
}
```

---

## `app/Http/Controllers/Admin/IVTherapyController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\IVTherapyService;
use App\Repositories\IVTherapyRepository;
use App\Models\IVTherapyBooking;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Patient;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IVTherapyController extends Controller
{
    public function __construct(
        private readonly IVTherapyService    $ivService,
        private readonly IVTherapyRepository $ivRepo,
    ) {}

    public function index(Request $request)
    {
        $user     = Auth::guard('web')->user();
        $branchId = $user->isSuperAdmin() ? $request->get('branch_id', 1) : $user->branch_id;
        $date     = $request->get('date', Carbon::today()->toDateString());

        $chairStatuses = $this->ivService->getChairStatuses($branchId, $date, Carbon::now()->format('H:i'));
        $branches      = Branch::where('is_active', true)->get();

        return view('admin.iv-therapy.index', compact('chairStatuses', 'branches', 'branchId', 'date'));
    }

    public function monitoring(Request $request)
    {
        $user     = Auth::guard('web')->user();
        $branchId = $user->isSuperAdmin() ? $request->get('branch_id', 1) : $user->branch_id;
        $active   = $this->ivRepo->getActiveTodayByBranch($branchId);

        return view('admin.iv-therapy.monitoring', compact('active', 'branchId'));
    }

    public function create()
    {
        $branches = Branch::where('is_active', true)->get();
        $services = Service::where('service_type', 'iv_therapy')->where('is_active', true)->get();
        $patients = Patient::where('is_active', true)->orderBy('name')->get();

        return view('admin.iv-therapy.booking', compact('branches', 'services', 'patients'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'branch_id'  => 'required|exists:branches,id',
            'service_id' => 'required|exists:services,id',
            'date'       => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'notes'      => 'nullable|string',
        ]);

        $availability = $this->ivService->checkAvailability($data['branch_id'], $data['date'], $data['start_time']);

        if (!$availability['is_available']) {
            return back()->withErrors(['start_time' => 'Kapasitas kursi IV penuh pada waktu tersebut.']);
        }

        $service = \App\Models\Service::find($data['service_id']);
        $start   = Carbon::parse($data['date'] . ' ' . $data['start_time']);
        $end     = $start->copy()->addHours($service->lock_duration_hours);
        $chairId = $this->ivService->assignChair($data['branch_id'], $data['date'], $data['start_time'], $end->format('H:i:s'));

        $user    = Auth::guard('web')->user();
        $branch  = \App\Models\Branch::find($data['branch_id']);

        IVTherapyBooking::create([
            'booking_code'        => 'IV-' . $branch->code . '-' . now()->format('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT),
            'patient_id'          => $data['patient_id'],
            'branch_id'           => $data['branch_id'],
            'chair_id'            => $chairId,
            'service_id'          => $data['service_id'],
            'booking_date'        => $data['date'],
            'start_time'          => $data['start_time'],
            'end_time'            => $end->format('H:i'),
            'lock_duration_hours' => $service->lock_duration_hours,
            'notes'               => $data['notes'] ?? null,
            'status'              => 'confirmed',
            'created_by'          => $user->id,
        ]);

        return redirect()->route('admin.iv-therapy.index')->with('success', 'Booking IV berhasil dibuat.');
    }

    public function updateStatus(Request $request, IVTherapyBooking $booking)
    {
        $request->validate([
            'status' => 'required|in:confirmed,in_progress,completed,no_show,cancelled',
        ]);

        $booking->update(['status' => $request->status]);

        if ($request->status === 'in_progress') {
            $booking->update(['start_time' => now()->format('H:i:s')]);
        }

        return back()->with('success', 'Status IV booking diperbarui.');
    }
}
```

---

## `app/Http/Controllers/Admin/ReportController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function booking(Request $request)
    {
        $filters = $request->only('branch_id', 'date_from', 'date_to', 'service_id', 'doctor_id');
        $filters['date_from'] ??= Carbon::now()->startOfMonth()->toDateString();
        $filters['date_to']   ??= Carbon::now()->toDateString();

        $bookings = $this->reportService->bookingReport($filters);
        $branches = Branch::where('is_active', true)->get();

        return view('admin.reports.booking', compact('bookings', 'branches', 'filters'));
    }

    public function occupancy(Request $request)
    {
        $branchId = $request->get('branch_id', 1);
        $dateFrom = $request->get('date_from', Carbon::now()->startOfMonth()->toDateString());
        $dateTo   = $request->get('date_to', Carbon::now()->toDateString());

        $data     = $this->reportService->ivOccupancyReport($branchId, $dateFrom, $dateTo);
        $noShow   = $this->reportService->noShowReport($branchId, $dateFrom, $dateTo);
        $branches = Branch::where('is_active', true)->get();

        return view('admin.reports.occupancy', compact('data', 'noShow', 'branches', 'branchId', 'dateFrom', 'dateTo'));
    }

    public function revenue(Request $request)
    {
        // Implementasi laporan revenue
        $branches = Branch::where('is_active', true)->get();
        return view('admin.reports.revenue', compact('branches'));
    }
}
```

---

## `app/Http/Controllers/Admin/UserController.php`

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('branch')->orderBy('name')->paginate(20);
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        $branches = Branch::where('is_active', true)->get();
        return view('admin.users.create', compact('branches'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:150',
            'email'     => 'required|email|unique:users',
            'password'  => 'required|string|min:8|confirmed',
            'role'      => 'required|in:superadmin,admin,doctor,nurse,staff',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        $data['password'] = bcrypt($data['password']);
        User::create($data);

        return redirect()->route('admin.users.index')->with('success', 'User berhasil dibuat.');
    }

    public function edit(User $user)
    {
        $branches = Branch::where('is_active', true)->get();
        return view('admin.users.edit', compact('user', 'branches'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:150',
            'role'      => 'required|in:superadmin,admin,doctor,nurse,staff',
            'branch_id' => 'nullable|exists:branches,id',
            'is_active' => 'boolean',
        ]);

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        $user->update(['is_active' => false]);
        return redirect()->route('admin.users.index')->with('success', 'User berhasil dinonaktifkan.');
    }
}
```
