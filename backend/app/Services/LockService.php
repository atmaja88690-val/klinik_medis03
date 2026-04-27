<?php

namespace App\Services;

use App\Models\BookingLock;
use Carbon\Carbon;

class LockService
{
    /**
     * Buat soft lock untuk slot tertentu.
     * TTL: 5 menit (dari config clinic.slot.soft_lock_ttl_seconds)
     */
    public function acquireLock(
        string $serviceType,
        int    $resourceId,
        int    $branchId,
        string $date,
        string $startTime,
        ?int   $patientId = null
    ): BookingLock {

        $this->cleanExpiredLocks();

        $exiting = BookingLock::where('service_type', $serviceType)
            ->where('resource_id', $resourceId)
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->where('start_time', $startTime)
            ->where('expires_at', '>', now())
            ->first();

        if ($exiting) {
            throw new \RuntimeException('This slot is currently being processed by another user. Please try again later.');
        }

        $ttl = config('clinic.slot.soft_lock_ttl_seconds', 300);

        return BookingLock::create(
            [
                'service_type' => $serviceType,
                'resource_id'  => $resourceId,
                'branch_id'    => $branchId,
                'date'         => $date,
                'start_time'   => $startTime,
                'end_time'     => $endTime,
                'patient_id'   => $patientId,
                'expires_at'   => Carbon::now()->addSeconds($ttl),
                'created_at'   => now(), 
            ]
        );
    }

    public function releaseLockById(int $lockId): bool
    {
        return BookingLock::where('id', $lockId)->delete() > 0;
    }

    /**
     * Cek apakah slot sudah ter-lock.
     */
    public function releaseLock(
        string $serviceType,
        int    $resourceId,
        int    $branchId,
        string $date,
        string $startTime
    ): void {
        BookingLock::where('service_type', $serviceType)
            ->where('resource_id', $resourceId)
            ->where('branch_id', $branchId)
            ->where('date', $date)
            ->where('start_time', $startTime)
            ->delete();
    }

    /**
     * Cleanup expired locks (cron job).
     */
    public function cleanupExpiredLocks(): int
    {
        return BookingLock::where('expires_at', '<=', now())->delete();
    }
}
