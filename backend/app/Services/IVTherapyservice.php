<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\IVTherapyBooking;
use App\Models\IVTherapyChair;
use App\Models\BookingLock;
use Carbon\Carbon;

class IVTherapyservice
{
    public function checkAvailability(int $branchId, string $date, string $startTime): array
    {
        $branch = Branch::findOrFail($branchId);
        $capacity = $branch->iv_chair_count;
        $lockDuration = config('clinic.lock_duration.iv_therapy'); // 1.5
        $start = Carbon::parse($date . ' ' . $startTime);
        $end = $start->copy()->addHours($lockDuration);

        // Hitung booking aktif yang overlap dengan timerange
        $activeCount = IVTherapyBooking::where('branch_id', $branchId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show', 'completed'])
            ->where('start_time', '<', $end->format('H:i:s'))
            ->where('end_time', '>', $start->format('H:i:s'))
            ->count();
        
        // Tambah soft lock aktif
        $lockedCount = BookingLock::where('service_type', 'iv_therapy')
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->where('expires_at', '>', now())
            ->where('start_time', '<', $end->format('H:i:s'))
            ->where('end_time', '>', $start->format('H:i:s'))
            ->count();
        
        $used = $activeCount + $lockedCount;
        $available = max(0, $capacity - $used);

        return [
            'branch_id' => $branchId,
            'date' => $date,
            'start_time' => $startTime,
            'end_time' => $end->format('H:i'),
            'capacity' => $capacity,
            'used' => $used,
            'available' => $available,
            'is_available' => $available > 0,
            'lock_duration_hours' => $lockDuration,
        ];
    }
    
    public function assignChair(int $branchId, string $date, string $startTime, string $endTime): ?int
    {
        $usedChairIds = IVTherapyBooking::where('branch_id', $branchId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show', 'completed'])
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->pluck('chair_id');
            
        $freeChair = IVTherapyChair::where('branch_id', $branchId)
            ->where('is_active', true)
            ->whereNotIn('id', $usedChairIds)
            ->orderBy('chair_number')
            ->first();
               
        return $freeChair ?->id;
    }

    public function getChairStatuses(int $branchId, string $date, string $time): array {
        $chairs = IVTherapyChair::where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('chair_number')
            ->get();

        return $chairs->map(function ($chair) use ($date, $time) {
            $booking = IVTherapyBooking::where('chair_id', $chair->id)
                ->where('booking_date', $date)
                ->whereNotIn('status', ['confirmed', 'in_progress'])
                ->where('start_time', '<=', $time)
                ->where('end_time', '>', $time)
                ->first();
            
            $status = 'available';
            if ($booking) {
                $status = $booking->status === 'in_progress' ? 'in_progress' : 'booked';
            }

            return [
                'chair_id' => $chair->id,
                'chair_number' => $chair->chair_number,
                'status' => $status,
                'booking' => $booking ? [
                    'booking_code' => $booking->booking_code,
                    'patient_name' => $booking->patient->name,
                    'start_time' => $booking->start_time,
                    'end_time' => $booking->end_time,
                ] : null,
            ];
        })->toArray();
    }
}
