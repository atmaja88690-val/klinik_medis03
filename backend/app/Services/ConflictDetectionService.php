<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\IVTherapyBooking;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ConflictDetectionService
{
    public function checkPatientConflict(
        int    $patientId,
        string $date,
        string $startTime,
        int   $serviceId
    ): void {
        $service = Service::findOrFail($serviceId);
        $start = Carbon::parse($date . ' ' . $startTime);
        $end = $start->copy()->addHours($service->lock_duration_hours);
        $startStr = $start->format('H:i:s');
        $endStr = $end->format('H:i:s');

        $conflictBooking = Booking::where('patient_id', $patientId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->whereTime('start_time', '<', $endStr)
            ->whereTime('end_time', '>', $startStr)
            ->first();

        if ($conflictBooking) {
            throw ValidationException::withMessages([
                'start_time' => "Patient has a conflicting booking on ({$conflictBooking->booking_code}).",
            ]);
        }

        // Cek conflict di iv_therapy_bookings
        $conflictIV = IVTherapyBooking::where('patient_id', $patientId)
            ->where('booking_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('start_time', '<', $endStr)
            ->where('end_time', '>', $startStr)
            ->first();

        if ($conflictIV) {
            throw ValidationException::withMessages([
                'start_time' => "Patient has a conflicting booking on ({$conflictIV->booking_code}).",
            ]);
        }

    }
}
