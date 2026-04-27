<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Patient;
use App\Models\Booking;
use App\Models\IVTherapyBooking;

class NotificationService
{
    public function notifyBookingCreated(Booking $booking): void
    {
        Notification::create([
            'patient_id' => $booking->patient_id,
            'title'      => 'Booking Berhasil',
            'body'       => "Your Book Appointment ({$booking->booking_code}) at {$booking->booking_date->format('d M Y')} at {$booking->start_time} has been successfully created.",
            'type'       => 'booking_created',
            'data'       => ['booking_id' => $booking->id, 'booking_code' => $booking->booking_code],
        ]);
    }

    public function notifyBookingReminder(Booking $booking): void
    {
        Notification::create([
            'patient_id' => $booking->patient_id,
            'title'      => 'Reminder Appointment',
            'body'       => "Reminder: Your Appointment ({$booking->booking_code}) at {$booking->booking_date->format('d M Y')} at {$booking->start_time} will start soon in {$booking->branch->name}.",
            'type'       => 'reminder_appointment',
            'data'       => ['booking_id' => $booking->id, 'booking_code' => $booking->booking_code],
        ]);
    }

    public function notifyBookingCancelled(Booking $booking): void
    {
        Notification::create([
            'patient_id' => $booking->patient_id,
            'title'      => 'Booking Cancelled',
            'body'       => "Your Booking ({$booking->booking_code}) has been cancelled. Reason: {$booking->cancel_reason}",
            'type'       => 'booking_cancelled',
            'data'       => ['booking_id' => $booking->id, 'booking_code' => $booking->booking_code],
        ]);
    }

    public function notifyBloodTestCompleted(int $patientId, int $bloodTestId): void
    {
        Notification::create([
            'patient_id' => $patientId,
            'title'      => 'Lab Test Results Available',
            'body'       => 'Your lab test results are now available. Please check the application.',
            'type'       => 'blood_test_completed',
            'data'       => ['blood_test_id' => $bloodTestId],
        ]);
    }
    
    public function notifyIVClearanceApproved(IVTherapyBooking $ivBooking): void
    {
        Notification::create([
            'patient_id' => $ivBooking->patient_id,
            'title'      => 'IV Therapy Clearance Approved',
            'body'       => "Your pre-screening has been approved. Please come to {$ivBooking->branch->name} on {$ivBooking->booking_date->format('d M Y')} at {$ivBooking->start_time}.",
            'type'       => 'iv_clearance_approved',
            'data'       => ['iv_booking_id' => $ivBooking->id],
        ]);
    }
    
    public function notifyReminderAppointment(Booking $booking): void
    {
        $this->sendNotification([
            'patient_id' => $booking->patient_id,
            'title'      => 'Reminder Appointment',
            'body'       => "Reminder: your appointment ({$booking->booking_code}) on {$booking->booking_date->format('d M Y')} at {$booking->start_time} will start soon.",
            'type'       => 'reminder_appointment',
            'data'       => ['booking_id' => $booking->id, 'booking_code' => $booking->booking_code],
        ]);
    }

    public function notifyDailyReminders(): int
    {
        $tomorrow = now()->addDay()->format('Y-m-d');

        $bookings = Booking::with(['patient', 'branch'])
            ->where('booking_date', $tomorrow)
            ->whereIn('status', ['pending', 'confirmed'])
            ->get();

        foreach ($bookings as $booking) {
            $this->notifyBookingReminder($booking);
        }

        return $bookings->count();
    }
    
}