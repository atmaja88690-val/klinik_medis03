<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Patient;

class MedicalRecordNumberService
{
    public function generate(int $branchId): string
    {
        $branch = Branch::findOrFail($branchId);
        $year   = now()->year;
        $prefix = "BSI-{$branch->code}-{$year}-";

        $last = Patient::where('medical_record_no', 'like', $prefix . '%')
            ->orderByDesc('medical_record_no')
            ->value('medical_record_no');

        $nextNumber = $last
            ? (int) substr($last, strlen($prefix)) + 1
            : 1;

        return $prefix . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
    }
}
