<?php

namespace App\Services;

use App\Models\DoctorSchedule;
use App\Models\Booking;
use App\Models\BookingLock;
use Carbon\Carbon;

class SlotService
{
    /**
     * Generate semua slot dari jadwal shift dokter.
     * Kembalikan array slot dengan status masing-masing.
     */
    public function getAvailableSlots(int $doctorId, int $branchId, string $date): array
    {
        $schedule = DoctorSchedule::where('doctor_id', $doctorId)
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->where('is_off', false)
            ->first();

        if (!$schedule) {
            return [];
        }

        $slots  = $this->generateSlots($schedule);
        $booked = $this->getBookedTimes($doctorId, $branchId, $date);
        $locked = $this->getLockedTimes($doctorId, $branchId, $date);

        return array_map(function ($slot) use ($booked, $locked, $schedule) {
            $start  = Carbon::parse($slot['start']);
            $end    = Carbon::parse($slot['end']);
            $status = $this->determineStatus($start, $end, $booked, $locked, $schedule);

            return array_merge($slot, ['status' => $status]);
        }, $slots);
    }

    /**
     * Generate slot berdasarkan parameter jadwal dokter.
     */
    private function generateSlots(DoctorSchedule $schedule): array
    {
        $slots    = [];
        $current  = Carbon::parse($schedule->date . ' ' . $schedule->start_time);
        $shiftEnd = Carbon::parse($schedule->date . ' ' . $schedule->end_time);
        $duration = $schedule->slot_duration_minutes;
        $buffer   = $schedule->buffer_minutes;

        while ($current->copy()->addMinutes($duration)->lte($shiftEnd)) {
            $slotEnd = $current->copy()->addMinutes($duration);

            // Skip jika overlap dengan jam istirahat
            if ($schedule->break_start && $schedule->break_end) {
                $breakStart = Carbon::parse($schedule->date . ' ' . $schedule->break_start);
                $breakEnd   = Carbon::parse($schedule->date . ' ' . $schedule->break_end);

                if ($current->lt($breakEnd) && $slotEnd->gt($breakStart)) {
                    $current = $breakEnd->copy();
                    continue;
                }
            }

            $slots[] = [
                'start'    => $current->format('H:i'),
                'end'      => $slotEnd->format('H:i'),
                'duration' => $duration,
            ];

            $current->addMinutes($duration + $buffer);
        }

        return $slots;
    }

    /**
     * Tentukan status slot: available | booked | locked | blocked.
     */
    private function determineStatus(
        Carbon $start,
        Carbon $end,
        array $booked,
        array $locked,
        DoctorSchedule $schedule
    ): string {
        $bufferSec = $schedule->buffer_minutes * 60;

        foreach ($booked as $b) {
            $bStart = Carbon::parse($b['start'])->subSeconds($bufferSec);
            $bEnd   = Carbon::parse($b['end'])->addSeconds($bufferSec);
            if ($start->lt($bEnd) && $end->gt($bStart)) {
                return 'booked';
            }
        }

        foreach ($locked as $l) {
            $lStart = Carbon::parse($l['start']);
            $lEnd   = Carbon::parse($l['end']);
            if ($start->lt($lEnd) && $end->gt($lStart)) {
                return 'locked';
            }
        }

        return 'available';
    }

    private function getBookedTimes(int $doctorId, int $branchId, string $date): array
    {
        return Booking::where('doctor_id', $doctorId)
            ->where('branch_id', $branchId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->get(['start_time', 'end_time'])
            ->map(fn($b) => ['start' => $b->start_time, 'end' => $b->end_time])
            ->toArray();
    }

    private function getLockedTimes(int $doctorId, int $branchId, string $date): array
    {
        return BookingLock::where('service_type', 'booking')
            ->where('resource_id', $doctorId)
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->where('expires_at', '>', now())
            ->get(['start_time', 'end_time'])
            ->map(fn($l) => ['start' => $l->start_time, 'end' => $l->end_time])
            ->toArray();
    }

    /**
     * Cek apakah slot tertentu masih available.
     */
    public function isSlotAvailable(int $doctorId, int $branchId, string $date, string $startTime): bool
    {
        $slots = $this->getAvailableSlots($doctorId, $branchId, $date);

        foreach ($slots as $slot) {
            if ($slot['start'] === $startTime && $slot['status'] === 'available') {
                return true;
            }
        }

        return false;
    }
}