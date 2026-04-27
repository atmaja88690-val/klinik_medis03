<?php

namespace App\Repositories;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class BookingRepository
{
    /**
     * Ambil booking pasien dengan filter dan pagination.
     */
    public function getPatientBookings(int $patientId, array $filters = []): LengthAwarePaginator
    {
        $query = Booking::with(['doctor.user', 'branch', 'service'])
            ->where('patient_id', $patientId)
            ->orderByDesc('booking_date');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from']) && isset($filters['date_to'])) {
            $query->whereBetween('booking_date', [$filters['date_from'], $filters['date_to']]);
        }

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Ambil booking dokter dengan filter dan pagination.
     */
    public function getDoctorBookings(int $doctorId, array $filters = []): LengthAwarePaginator
    {
        $query = Booking::with(['patient.user', 'branch', 'service'])
            ->where('doctor_id', $doctorId)
            ->orderByDesc('booking_date');

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['date_from']) && isset($filters['date_to'])) {
            $query->whereBetween('booking_date', [$filters['date_from'], $filters['date_to']]);
        }

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Ambil booking berdasarkan tanggal.
     */
    public function getBookingsByDate(Carbon $date): Collection
    {
        return Booking::with(['patient.user', 'doctor.user', 'branch', 'service'])
            ->whereDate('booking_date', $date)
            ->get();
    }

    /**
     * Ambil booking berdasarkan status.
     */
    public function getBookingsByStatus(string $status): Collection
    {
        return Booking::with(['patient.user', 'doctor.user', 'branch', 'service'])
            ->where('status', $status)
            ->get();
    }

    /**
     * Ambil booking berdasarkan branch.
     */
    public function getBookingsByBranch(int $branchId): Collection
    {
        return Booking::with(['patient.user', 'doctor.user', 'service'])
            ->where('branch_id', $branchId)
            ->get();
    }

    /**
     * Ambil booking berdasarkan service.
     */
    public function getBookingsByService(int $serviceId): Collection
    {
        return Booking::with(['patient.user', 'doctor.user', 'branch'])
            ->where('service_id', $serviceId)
            ->get();
    }

    /**
     * Ambil booking berdasarkan ID.
     */
    public function find(int $id): ?Booking
    {
        return Booking::with(['patient.user', 'doctor.user', 'branch', 'service'])->find($id);
    }

    /**
     * Buat booking baru.
     */
    public function create(array $data): Booking
    {
        return Booking::create($data);
    }

    /**
     * Update booking.
     */
    public function update(Booking $booking, array $data): bool
    {
        return $booking->update($data);
    }

    /**
     * Hapus booking.
     */
    public function delete(Booking $booking): bool
    {
        return $booking->delete();
    }

    /**
     * Hitung total booking.
     */
    public function count(): int
    {
        return Booking::count();
    }

    /**
     * Hitung booking berdasarkan status.
     */
    public function countByStatus(string $status): int
    {
        return Booking::where('status', $status)->count();
    }

    /**
     * Hitung booking berdasarkan tanggal.
     */
    public function countByDate(Carbon $date): int
    {
        return Booking::whereDate('booking_date', $date)->count();
    }

    /**
     * Hitung booking berdasarkan branch.
     */
    public function countByBranch(int $branchId): int
    {
        return Booking::where('branch_id', $branchId)->count();
    }

    /**
     * Hitung booking berdasarkan service.
     */
    public function countByService(int $serviceId): int
    {
        return Booking::where('service_id', $serviceId)->count();
    }
}
