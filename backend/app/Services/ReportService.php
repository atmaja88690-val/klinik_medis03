<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\IVTherapyBooking;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Laporan booking dalam rentang tanggal.
     */
    public function bookingReport(array $filters): Collection
    {
        $query = Booking::with(['patient', 'doctor.user', 'branch', 'service'])
            ->whereBetween('booking_date', [$filters['date_from'], $filters['date_to']]);

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['service_id'])) {
            $query->where('service_id', $filters['service_id']);
        }

        if (!empty($filters['doctor_id'])) {
            $query->where('doctor_id', $filters['doctor_id']);
        }

        return $query->orderBy('booking_date')->get();
    }

    public function ivOccupancyReport(int $branchId, string $dateFrom, string $dateTo): array
    {
        $branch   = Branch::findOrFail($branchId);
        $capacity = $branch->iv_chair_count;

        $bookings = IVTherapyBooking::where('branch_id', $branchId)
            ->whereBetween('booking_date', [$dateFrom, $dateTo])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->selectRaw('booking_date, COUNT(*) as total_bookings, SUM(lock_duration_hours) as total_hours')
            ->groupBy('booking_date')
            ->orderBy('booking_date')
            ->get();

        return $bookings->map(function ($row) use ($capacity) {
            $operationalHours = 12; // Asumsi 12 jam operasional
            $maxCapacityHours = $capacity * $operationalHours;
            $occupancyRate    = $maxCapacityHours > 0
                ? round(($row->total_hours / $maxCapacityHours) * 100, 1)
                : 0;
            return [
                'date' => $row->booking_date,
                'total_bookings' => $row->total_bookings,
                'total_hours' => $row->total_hours,
                'occupancy_rate' => $occupancyRate,
            ];
        })->toArray();
    }

    /**
     * Summary no-show rate per periode.
     */
    public function noShowReport(int $branchId, string $dateFrom, string $dateTo): array
    {
        $total  = Booking::where('branch_id', $branchId)
            ->whereBetween('booking_date', [$dateFrom, $dateTo])
            ->whereNotIn('status', ['pending', 'cancelled'])
            ->count();

        $noShow = Booking::where('branch_id', $branchId)
            ->whereBetween('booking_date', [$dateFrom, $dateTo])
            ->where('status', 'no_show')
            ->count();

        return [
            'total' => $total,
            'no_show' => $noShow,
            'no_show_rate' => $total > 0 ? round(($noShow / $total) * 100, 1) : 0,
        ];
    }
}
