<?php

namespace App\Services;

use App\Models\Patient;
use Illuminate\Support\Facades\Hash;

class PatientService
{
    public function __construct(
        private readonly MedicalRecordNumberService $mrnService,
    ) {}
    
    public function registerPatient(array $data): array
    {
        $mrn = $this->mrnService->generate($data['branch_id']);
        $plainPassword = $this->generatePassword();
        
        $patient = Patient::create([
            ...$data,
            'medical_record_no' => $mrn,
            'password' => Hash::make($plainPassword),
        ]);
        
        return [
            'patient' => $patient,
            'password' => $plainPassword,
        ];
    }

    public function resetPassword(Patient $patient): string
    {
        $plain = $this->generatePassword();
        $patient->update(['password' => Hash::make($plain)]);
        return $plain;
    }
    
    private function generatePassword(int $length = 8): string
    {
        $chars = 'abcdefghjkmnpqrstuvwxyz23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        return substr(str_shuffle(str_repeat($chars, 5)), 0, $length);
    }
}
