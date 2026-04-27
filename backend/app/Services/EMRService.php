<?php

namespace App\Services;

use App\Models\EMR;
use App\Models\EMRDiagnosis;
use App\Models\EMRPrescription;
use App\Models\AuditLog;
use App\Events\EMRUpdated;
use Illuminate\Validation\ValidationException;

class EMRService
{
    public function saveEMR(array $data, int $doctorId, int $branchId): EMR
    {
        $emr = EMR::updateOrCreate(
            [
                'booking_id'    => $data['booking_id'] ?? null,
                'iv_booking_id' => $data['iv_booking_id'] ?? null,
            ],
            array_merge($data, [
                'doctor_id' => $doctorId,
                'branch_id' => $branchId,
            ])
        );

        return $emr;
    }

    public function addDiagnosis(EMR $emr, array $diagnosisData): EMRDiagnosis
    {
        if ($emr->is_finalized) {
            throw ValidationException::withMessages([
                'emr' => 'EMR is finalized and cannot be changed.',
            ]);
        }
        return $emr->diagnoses()->create($diagnosisData);
    }

    public function addPrescription(EMR $emr, array $prescriptionData): EMRPrescription
    {
        if ($emr->is_finalized) {
            throw ValidationException::withMessages([
                'emr' => 'EMR is finalized and cannot be changed.',
            ]);
        }
        return $emr->prescriptions()->create($prescriptionData);
    }

    public function finalizeEMR(EMR $emr, int $finalizedBy): EMR
    {
        if ($emr->is_finalized) {
            throw ValidationException::withMessages([
                'emr' => 'EMR is already finalized.',
            ]);
        }

        $emr->update([
            'is_finalized' => true,
            'finalized_at' => now(),
        ]);

        AuditLog::create([
            'user_id'    => $finalizedBy,
            'action'     => 'finalized',
            'model_type' => EMR::class,
            'model_id'   => $emr->id,
            'new_values' => ['finalized_at' => now()->toISOString()],
        ]);

        event(new EMRUpdated($emr));

        return $emr;
    }
}
