# BSI Clinic — Blade Views (Bootstrap 5)

> Semua view berada di `resources/views/admin/`

---

## Layout: `resources/views/admin/layouts/app.blade.php`

```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BSI Clinic') — Admin Panel</title>

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @stack('styles')
</head>
<body>

<div class="d-flex">
    @include('admin.layouts.sidebar')

    <div class="flex-grow-1 min-vh-100 d-flex flex-column">
        @include('admin.layouts.navbar')

        <main class="flex-grow-1 p-4 bg-light">
            {{-- Flash messages --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="py-3 text-center text-muted small border-top bg-white">
            &copy; {{ date('Y') }} BSI Clinic. All rights reserved.
        </footer>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
```

---

## `resources/views/admin/layouts/sidebar.blade.php`

```html
<nav class="sidebar bg-dark text-white d-flex flex-column" style="width:260px;min-height:100vh;">
    <div class="p-3 border-bottom border-secondary">
        <h5 class="mb-0 fw-bold text-white">
            <i class="bi bi-hospital me-2 text-primary"></i>BSI Clinic
        </h5>
        <small class="text-muted">Admin Panel</small>
    </div>

    @php $role = Auth::guard('web')->user()->role; @endphp

    <ul class="nav flex-column p-2 flex-grow-1 overflow-auto">

        <li class="nav-item">
            <a href="{{ route('admin.dashboard') }}"
               class="nav-link text-white {{ request()->routeIs('admin.dashboard') ? 'active bg-primary rounded' : '' }}">
                <i class="bi bi-speedometer2 me-2"></i> Dashboard
            </a>
        </li>

        @if(in_array($role, ['superadmin','admin','staff']))
        <li class="nav-item">
            <a href="{{ route('admin.patients.index') }}"
               class="nav-link text-white {{ request()->routeIs('admin.patients.*') ? 'active bg-primary rounded' : '' }}">
                <i class="bi bi-people me-2"></i> Pasien
            </a>
        </li>
        @endif

        <li class="nav-item">
            <a href="{{ route('admin.bookings.index') }}"
               class="nav-link text-white {{ request()->routeIs('admin.bookings.*') ? 'active bg-primary rounded' : '' }}">
                <i class="bi bi-calendar-check me-2"></i> Booking
            </a>
        </li>

        @if(in_array($role, ['superadmin','admin','nurse','staff']))
        <li class="nav-item">
            <a href="{{ route('admin.iv-therapy.index') }}"
               class="nav-link text-white {{ request()->routeIs('admin.iv-therapy.*') ? 'active bg-primary rounded' : '' }}">
                <i class="bi bi-droplet-fill me-2"></i> IV Therapy
            </a>
        </li>
        @endif

        @if(in_array($role, ['superadmin','admin','nurse','doctor']))
        <li class="nav-item">
            <a href="{{ route('admin.blood-test.orders') }}"
               class="nav-link text-white {{ request()->routeIs('admin.blood-test.*') ? 'active bg-primary rounded' : '' }}">
                <i class="bi bi-eyedropper me-2"></i> Blood Test
            </a>
        </li>
        @endif

        @if(in_array($role, ['superadmin','admin','doctor']))
        <li class="nav-item">
            <a href="{{ route('admin.emr.index') }}"
               class="nav-link text-white {{ request()->routeIs('admin.emr.*') ? 'active bg-primary rounded' : '' }}">
                <i class="bi bi-file-medical me-2"></i> EMR
            </a>
        </li>
        @endif

        @if(in_array($role, ['superadmin','admin']))
        <li class="nav-item">
            <a href="{{ route('admin.schedules.index') }}"
               class="nav-link text-white {{ request()->routeIs('admin.schedules.*') ? 'active bg-primary rounded' : '' }}">
                <i class="bi bi-calendar3 me-2"></i> Jadwal
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link text-white" data-bs-toggle="collapse" href="#reportMenu">
                <i class="bi bi-bar-chart me-2"></i> Laporan <i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <div class="collapse {{ request()->routeIs('admin.reports.*') ? 'show' : '' }}" id="reportMenu">
                <ul class="nav flex-column ms-3">
                    <li><a href="{{ route('admin.reports.booking') }}" class="nav-link text-white-50 small">Booking</a></li>
                    <li><a href="{{ route('admin.reports.occupancy') }}" class="nav-link text-white-50 small">Occupancy IV</a></li>
                    <li><a href="{{ route('admin.reports.revenue') }}" class="nav-link text-white-50 small">Revenue</a></li>
                </ul>
            </div>
        </li>
        @endif

        @if($role === 'superadmin')
        <li class="nav-item">
            <a href="{{ route('admin.users.index') }}"
               class="nav-link text-white {{ request()->routeIs('admin.users.*') ? 'active bg-primary rounded' : '' }}">
                <i class="bi bi-person-gear me-2"></i> Manajemen User
            </a>
        </li>
        <li class="nav-item">
            <a href="{{ route('admin.branches.settings') }}"
               class="nav-link text-white {{ request()->routeIs('admin.branches.*') ? 'active bg-primary rounded' : '' }}">
                <i class="bi bi-gear me-2"></i> Pengaturan Cabang
            </a>
        </li>
        @endif
    </ul>

    <div class="p-3 border-top border-secondary">
        <div class="d-flex align-items-center gap-2">
            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width:36px;height:36px;">
                <i class="bi bi-person text-white"></i>
            </div>
            <div class="flex-grow-1 overflow-hidden">
                <div class="text-white small fw-medium text-truncate">{{ Auth::guard('web')->user()->name }}</div>
                <div class="text-muted small text-capitalize">{{ Auth::guard('web')->user()->role }}</div>
            </div>
        </div>
        <form action="{{ route('admin.logout') }}" method="POST" class="mt-2">
            @csrf
            <button class="btn btn-outline-secondary btn-sm w-100">
                <i class="bi bi-box-arrow-right me-1"></i> Logout
            </button>
        </form>
    </div>
</nav>
```

---

## `resources/views/admin/layouts/navbar.blade.php`

```html
<header class="bg-white border-bottom px-4 py-2 d-flex align-items-center justify-content-between sticky-top">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-md-none" id="sidebarToggle">
            <i class="bi bi-list"></i>
        </button>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Home</a></li>
                @yield('breadcrumb')
            </ol>
        </nav>
    </div>

    <div class="d-flex align-items-center gap-3">
        <span class="text-muted small">{{ now()->format('l, d M Y') }}</span>
        @if(Auth::guard('web')->user()->branch)
            <span class="badge bg-primary">{{ Auth::guard('web')->user()->branch->name }}</span>
        @else
            <span class="badge bg-warning text-dark">All Branches</span>
        @endif
    </div>
</header>
```

---

## `resources/views/admin/auth/login.blade.php`

```html
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — BSI Clinic Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <div class="card shadow" style="width: 420px;">
        <div class="card-body p-5">
            <div class="text-center mb-4">
                <h2 class="fw-bold text-primary">BSI Clinic</h2>
                <p class="text-muted">Admin Panel Login</p>
            </div>

            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('admin.login.post') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}" placeholder="admin@bsiclinic.id" required autofocus>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                           required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3 form-check">
                    <input type="checkbox" name="remember" class="form-check-input" id="remember">
                    <label class="form-check-label" for="remember">Ingat saya</label>
                </div>

                <button type="submit" class="btn btn-primary w-100">Masuk</button>
            </form>
        </div>
    </div>
</body>
</html>
```

---

## `resources/views/admin/dashboard/index.blade.php`

```html
@extends('admin.layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Dashboard</h4>
    <span class="text-muted">{{ now()->format('l, d F Y') }}</span>
</div>

{{-- Stats Cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 rounded-3 p-3">
                    <i class="bi bi-calendar-check fs-4 text-primary"></i>
                </div>
                <div>
                    <div class="text-muted small">Total Booking Hari Ini</div>
                    <div class="h4 mb-0 fw-bold">{{ $stats['total'] }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="bg-success bg-opacity-10 rounded-3 p-3">
                    <i class="bi bi-person-check fs-4 text-success"></i>
                </div>
                <div>
                    <div class="text-muted small">Check-in</div>
                    <div class="h4 mb-0 fw-bold">{{ $stats['checked_in'] }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="bg-info bg-opacity-10 rounded-3 p-3">
                    <i class="bi bi-droplet-fill fs-4 text-info"></i>
                </div>
                <div>
                    <div class="text-muted small">IV Aktif</div>
                    <div class="h4 mb-0 fw-bold">{{ $ivActive->count() }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="bg-warning bg-opacity-10 rounded-3 p-3">
                    <i class="bi bi-check-circle fs-4 text-warning"></i>
                </div>
                <div>
                    <div class="text-muted small">Selesai</div>
                    <div class="h4 mb-0 fw-bold">{{ $stats['completed'] }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- Upcoming Bookings --}}
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 fw-semibold">
                <i class="bi bi-clock me-2 text-primary"></i>Booking Upcoming (2 jam ke depan)
            </div>
            <div class="card-body p-0">
                @if($upcoming->isEmpty())
                    <div class="text-center py-4 text-muted">Tidak ada booking dalam 2 jam ke depan.</div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Jam</th>
                                    <th>Pasien</th>
                                    <th>Dokter</th>
                                    <th>Layanan</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($upcoming as $b)
                                <tr>
                                    <td><span class="fw-medium">{{ substr($b->start_time, 0, 5) }}</span></td>
                                    <td>
                                        <div class="fw-medium">{{ $b->patient->name }}</div>
                                        <div class="text-muted small">{{ $b->patient->medical_record_no }}</div>
                                    </td>
                                    <td>{{ $b->doctor->user->name }}</td>
                                    <td><span class="badge bg-light text-dark">{{ $b->service->name }}</span></td>
                                    <td>
                                        @php
                                            $badgeClass = match($b->status) {
                                                'pending'    => 'warning text-dark',
                                                'confirmed'  => 'primary',
                                                'checked_in' => 'info',
                                                default      => 'secondary',
                                            };
                                        @endphp
                                        <span class="badge bg-{{ $badgeClass }}">{{ ucfirst($b->status) }}</span>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- IV Chair Status --}}
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-0 fw-semibold">
                <i class="bi bi-droplet me-2 text-info"></i>Status Kursi IV (Real-time)
            </div>
            <div class="card-body">
                <div class="row g-2">
                    @foreach($ivStatus as $chair)
                    @php
                        $bg = match($chair['status']) {
                            'available'   => 'success',
                            'booked'      => 'warning',
                            'in_progress' => 'danger',
                            default       => 'secondary',
                        };
                    @endphp
                    <div class="col-4">
                        <div class="text-center p-2 rounded bg-{{ $bg }} bg-opacity-10 border border-{{ $bg }}">
                            <div class="fw-bold text-{{ $bg }}">{{ $chair['chair_number'] }}</div>
                            <div class="small text-muted">
                                {{ $chair['status'] === 'available' ? 'Kosong' : ($chair['status'] === 'in_progress' ? 'Berlangsung' : 'Terisi') }}
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                <div class="mt-3 d-flex gap-3 small">
                    <span><span class="badge bg-success">Kosong</span></span>
                    <span><span class="badge bg-warning text-dark">Terisi</span></span>
                    <span><span class="badge bg-danger">Berlangsung</span></span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
```

---

## `resources/views/admin/patients/index.blade.php`

```html
@extends('admin.layouts.app')
@section('title', 'Manajemen Pasien')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0">Manajemen Pasien</h4>
    <a href="{{ route('admin.patients.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Tambah Pasien
    </a>
</div>

{{-- Filter --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small">Cari</label>
                <input type="text" name="search" class="form-control" placeholder="Nama, No. RM, Telepon..."
                       value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Cabang</label>
                <select name="branch_id" class="form-select">
                    <option value="">Semua Cabang</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ request('branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-outline-primary w-100"><i class="bi bi-search me-1"></i>Filter</button>
            </div>
            <div class="col-md-2">
                <a href="{{ route('admin.patients.export', request()->query()) }}" class="btn btn-outline-success w-100">
                    <i class="bi bi-download me-1"></i>Export CSV
                </a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>No. Rekam Medis</th>
                        <th>Nama</th>
                        <th>Cabang</th>
                        <th>Jenis Kelamin</th>
                        <th>Telepon</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($patients as $p)
                    <tr>
                        <td><code>{{ $p->medical_record_no }}</code></td>
                        <td>
                            <div class="fw-medium">{{ $p->name }}</div>
                            <div class="text-muted small">{{ $p->date_of_birth->format('d M Y') }} ({{ $p->date_of_birth->age }} th)</div>
                        </td>
                        <td>{{ $p->branch->name }}</td>
                        <td>{{ $p->gender === 'male' ? 'Laki-laki' : 'Perempuan' }}</td>
                        <td>{{ $p->phone ?? '-' }}</td>
                        <td>
                            <span class="badge bg-{{ $p->is_active ? 'success' : 'secondary' }}">
                                {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('admin.patients.show', $p) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada data pasien.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white">{{ $patients->withQueryString()->links() }}</div>
</div>
@endsection
```

---

## `resources/views/admin/emr/create.blade.php`

```html
@extends('admin.layouts.app')
@section('title', 'Input EMR')

@section('content')
<h4 class="fw-bold mb-4">Input EMR — SOAP Notes</h4>

<form method="POST" action="{{ route('admin.emr.store') }}">
    @csrf
    @if($booking)
        <input type="hidden" name="booking_id" value="{{ $booking->id }}">
        <input type="hidden" name="patient_id" value="{{ $booking->patient_id }}">
        <input type="hidden" name="visit_date" value="{{ $booking->booking_date->format('Y-m-d') }}">

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <strong>Pasien:</strong> {{ $booking->patient->name }}<br>
                        <strong>No. RM:</strong> <code>{{ $booking->patient->medical_record_no }}</code>
                    </div>
                    <div class="col-md-6">
                        <strong>Tanggal:</strong> {{ $booking->booking_date->format('d M Y') }}<br>
                        <strong>Layanan:</strong> {{ $booking->service->name }}
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-3">
        {{-- Vital Signs --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 fw-semibold">
                    <i class="bi bi-heart-pulse me-2 text-danger"></i>Tanda Vital
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label small">Berat (kg)</label>
                            <input type="number" name="weight_kg" step="0.01" class="form-control" placeholder="65.5">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Tinggi (cm)</label>
                            <input type="number" name="height_cm" step="0.01" class="form-control" placeholder="170">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Tekanan Darah</label>
                            <input type="text" name="blood_pressure" class="form-control" placeholder="120/80">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Detak Jantung</label>
                            <input type="number" name="heart_rate" class="form-control" placeholder="80">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">Suhu (°C)</label>
                            <input type="number" name="temperature" step="0.1" class="form-control" placeholder="36.5">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small">SpO₂ (%)</label>
                            <input type="number" name="oxygen_saturation" class="form-control" placeholder="98">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SOAP Notes --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 fw-semibold">
                    <i class="bi bi-file-text me-2 text-primary"></i>SOAP Notes
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label"><span class="badge bg-primary me-1">S</span> Subjective — Keluhan Pasien</label>
                            <textarea name="subjective" class="form-control" rows="4" placeholder="Ceritakan keluhan yang disampaikan pasien..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><span class="badge bg-success me-1">O</span> Objective — Pemeriksaan Fisik</label>
                            <textarea name="objective" class="form-control" rows="4" placeholder="Temuan pemeriksaan fisik..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><span class="badge bg-warning text-dark me-1">A</span> Assessment — Penilaian/Diagnosis</label>
                            <textarea name="assessment" class="form-control" rows="4" placeholder="Diagnosis klinis..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label"><span class="badge bg-info me-1">P</span> Plan — Rencana Terapi</label>
                            <textarea name="plan" class="form-control" rows="4" placeholder="Rencana penanganan dan tindak lanjut..."></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-4">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-save me-1"></i> Simpan EMR
        </button>
        <a href="{{ route('admin.emr.index') }}" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
@endsection
```

---

## `resources/views/admin/iv-therapy/monitoring.blade.php`

```html
@extends('admin.layouts.app')
@section('title', 'Monitoring IV Therapy')

@section('content')
<div class="d-flex justify-content-between mb-4">
    <h4 class="fw-bold mb-0">Monitoring Sesi IV Aktif</h4>
    <a href="{{ route('admin.iv-therapy.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

@if($active->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-droplet fs-1 text-muted"></i>
            <p class="text-muted mt-3">Tidak ada sesi IV aktif saat ini.</p>
        </div>
    </div>
@else
    <div class="row g-3">
        @foreach($active as $iv)
        <div class="col-md-6 col-xl-4">
            <div class="card border-0 shadow-sm @if($iv->status === 'in_progress') border-start border-danger border-3 @endif">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <div class="fw-bold">{{ $iv->chair->chair_number }}</div>
                            <div class="text-muted small">{{ $iv->booking_code }}</div>
                        </div>
                        @php
                            $badgeClass = $iv->status === 'in_progress' ? 'danger' : 'warning text-dark';
                        @endphp
                        <span class="badge bg-{{ $badgeClass }}">
                            {{ $iv->status === 'in_progress' ? 'Berlangsung' : 'Menunggu' }}
                        </span>
                    </div>

                    <div class="mb-2">
                        <strong>Pasien:</strong> {{ $iv->patient->name }}<br>
                        <strong>No. RM:</strong> <code class="small">{{ $iv->patient->medical_record_no }}</code>
                    </div>
                    <div class="mb-2">
                        <strong>Layanan:</strong> {{ $iv->service->name }}<br>
                        <strong>Jadwal:</strong> {{ substr($iv->start_time, 0, 5) }} – {{ substr($iv->end_time, 0, 5) }}
                    </div>

                    @if($iv->is_cleared)
                        <div class="alert alert-success py-1 px-2 small mb-2">
                            <i class="bi bi-check-circle me-1"></i>Pre-screening disetujui
                        </div>
                    @else
                        <div class="alert alert-warning py-1 px-2 small mb-2">
                            <i class="bi bi-exclamation-triangle me-1"></i>Menunggu clearance
                        </div>
                    @endif

                    <div class="d-flex gap-2 mt-3">
                        @if($iv->status === 'confirmed')
                        <form method="POST" action="{{ route('admin.iv-therapy.status', $iv) }}" class="flex-grow-1">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="in_progress">
                            <button class="btn btn-success btn-sm w-100">
                                <i class="bi bi-play-fill me-1"></i>Mulai
                            </button>
                        </form>
                        @elseif($iv->status === 'in_progress')
                        <form method="POST" action="{{ route('admin.iv-therapy.status', $iv) }}" class="flex-grow-1">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="completed">
                            <button class="btn btn-primary btn-sm w-100">
                                <i class="bi bi-stop-fill me-1"></i>Selesai
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
@endif
@endsection

@push('scripts')
<script>
    // Auto-refresh halaman setiap 60 detik
    setTimeout(() => location.reload(), 60000);
</script>
@endpush
```
