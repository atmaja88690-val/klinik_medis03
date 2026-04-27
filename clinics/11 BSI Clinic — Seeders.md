# BSI Clinic — Seeders

> Semua seeder berada di `database/seeders/`

---

## `DatabaseSeeder.php`

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan seeding: penting karena ada foreign key dependencies.
     */
    public function run(): void
    {
        $this->call([
            BranchSeeder::class,           // 1. Cabang dulu
            ServiceSeeder::class,          // 2. Layanan
            IVChairSeeder::class,          // 3. Kursi IV per cabang
            SuperAdminSeeder::class,       // 4. User superadmin
            DoctorScheduleSeeder::class,   // 5. Contoh jadwal dokter
        ]);
    }
}
```

---

## `BranchSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            [
                'code'          => 'JMB',
                'name'          => 'BSI Jimbaran',
                'city'          => 'Jimbaran',
                'address'       => 'Jl. Uluwatu No. 1, Jimbaran, Kuta Selatan, Badung, Bali 80361',
                'phone'         => '(0361) 700001',
                'iv_chair_count'=> 6,
                'open_time'     => '08:00:00',
                'close_time'    => '20:00:00',
                'is_active'     => true,
            ],
            [
                'code'          => 'CGU',
                'name'          => 'BSI Canggu',
                'city'          => 'Canggu',
                'address'       => 'Jl. Batu Bolong No. 55, Canggu, Kuta Utara, Badung, Bali 80351',
                'phone'         => '(0361) 700002',
                'iv_chair_count'=> 11,
                'open_time'     => '08:00:00',
                'close_time'    => '20:00:00',
                'is_active'     => true,
            ],
            [
                'code'          => 'UBD',
                'name'          => 'BSI Ubud',
                'city'          => 'Ubud',
                'address'       => 'Jl. Monkey Forest No. 8, Ubud, Gianyar, Bali 80571',
                'phone'         => '(0361) 700003',
                'iv_chair_count'=> 6,
                'open_time'     => '08:00:00',
                'close_time'    => '20:00:00',
                'is_active'     => true,
            ],
        ];

        foreach ($branches as $branch) {
            Branch::updateOrCreate(['code' => $branch['code']], $branch);
        }

        $this->command->info('Branches seeded: JMB, CGU, UBD');
    }
}
```

---

## `IVChairSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\IVTherapyChair;
use Illuminate\Database\Seeder;

class IVChairSeeder extends Seeder
{
    public function run(): void
    {
        $branches = Branch::all();

        foreach ($branches as $branch) {
            for ($i = 1; $i <= $branch->iv_chair_count; $i++) {
                IVTherapyChair::updateOrCreate(
                    ['branch_id' => $branch->id, 'chair_number' => "K-{$i}"],
                    ['is_active' => true]
                );
            }

            $this->command->info("IV Chairs seeded for {$branch->name}: {$branch->iv_chair_count} kursi");
        }
    }
}
```

---

## `ServiceSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            // BSI Signature
            [
                'code'                => 'BSI_SIGNATURE',
                'name'                => 'BSI Signature',
                'service_type'        => 'signature',
                'lock_duration_hours' => 2.0,
                'price'               => 1500000.00,
                'description'         => 'Layanan premium BSI Signature termasuk konsultasi dokter dan blood test pre-screening.',
                'requires_blood_test' => true,
                'is_active'           => true,
            ],
            // Blood Test
            [
                'code'                => 'BLOOD_TEST_CBC',
                'name'                => 'Blood Test — CBC (Complete Blood Count)',
                'service_type'        => 'blood_test',
                'lock_duration_hours' => 2.0,
                'price'               => 250000.00,
                'description'         => 'Pemeriksaan darah lengkap (CBC) termasuk HGB, WBC, PLT, dll.',
                'requires_blood_test' => false,
                'is_active'           => true,
            ],
            [
                'code'                => 'BLOOD_TEST_FULL',
                'name'                => 'Blood Test — Full Panel',
                'service_type'        => 'blood_test',
                'lock_duration_hours' => 2.0,
                'price'               => 750000.00,
                'description'         => 'Panel pemeriksaan darah lengkap termasuk CBC, metabolik, fungsi ginjal, hati, dan vitamin.',
                'requires_blood_test' => false,
                'is_active'           => true,
            ],
            // IV Therapy
            [
                'code'                => 'IV_MYERS',
                'name'                => "IV Myers' Cocktail",
                'service_type'        => 'iv_therapy',
                'lock_duration_hours' => 1.5,
                'price'               => 850000.00,
                'description'         => "Myers' Cocktail IV Drip — Vitamin B komplex, Vitamin C, Magnesium, Kalsium.",
                'requires_blood_test' => true,
                'is_active'           => true,
            ],
            [
                'code'                => 'IV_VITC',
                'name'                => 'IV High-Dose Vitamin C',
                'service_type'        => 'iv_therapy',
                'lock_duration_hours' => 1.5,
                'price'               => 700000.00,
                'description'         => 'IV Vitamin C dosis tinggi untuk imun booster dan antioksidan.',
                'requires_blood_test' => true,
                'is_active'           => true,
            ],
            [
                'code'                => 'IV_GLUTATHIONE',
                'name'                => 'IV Glutathione',
                'service_type'        => 'iv_therapy',
                'lock_duration_hours' => 1.5,
                'price'               => 950000.00,
                'description'         => 'IV Glutathione untuk brightening dan antioksidan kuat.',
                'requires_blood_test' => true,
                'is_active'           => true,
            ],
            [
                'code'                => 'IV_NAD',
                'name'                => 'IV NAD+',
                'service_type'        => 'iv_therapy',
                'lock_duration_hours' => 1.5,
                'price'               => 1200000.00,
                'description'         => 'IV NAD+ untuk energi, anti-aging, dan performa kognitif.',
                'requires_blood_test' => true,
                'is_active'           => true,
            ],
            // Consultation
            [
                'code'                => 'CONSULTATION',
                'name'                => 'Konsultasi Dokter',
                'service_type'        => 'consultation',
                'lock_duration_hours' => 0.5,
                'price'               => 300000.00,
                'description'         => 'Konsultasi dokter umum / kesehatan holistik.',
                'requires_blood_test' => false,
                'is_active'           => true,
            ],
        ];

        foreach ($services as $service) {
            Service::updateOrCreate(['code' => $service['code']], $service);
        }

        $this->command->info('Services seeded: ' . count($services) . ' layanan');
    }
}
```

---

## `SuperAdminSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        // Superadmin — akses semua cabang
        User::updateOrCreate(
            ['email' => 'superadmin@bsiclinic.id'],
            [
                'branch_id' => null, // NULL = superadmin
                'name'      => 'Super Administrator',
                'email'     => 'superadmin@bsiclinic.id',
                'password'  => Hash::make('BSIClinic@2024'),
                'role'      => 'superadmin',
                'is_active' => true,
            ]
        );

        // Admin per cabang (contoh)
        $adminsByCabang = [
            ['branch_code' => 'JMB', 'email' => 'admin.jimbaran@bsiclinic.id', 'name' => 'Admin Jimbaran'],
            ['branch_code' => 'CGU', 'email' => 'admin.canggu@bsiclinic.id',   'name' => 'Admin Canggu'],
            ['branch_code' => 'UBD', 'email' => 'admin.ubud@bsiclinic.id',     'name' => 'Admin Ubud'],
        ];

        foreach ($adminsByCabang as $adminData) {
            $branch = \App\Models\Branch::where('code', $adminData['branch_code'])->first();
            if (!$branch) continue;

            User::updateOrCreate(
                ['email' => $adminData['email']],
                [
                    'branch_id' => $branch->id,
                    'name'      => $adminData['name'],
                    'email'     => $adminData['email'],
                    'password'  => Hash::make('BSIClinic@2024'),
                    'role'      => 'admin',
                    'is_active' => true,
                ]
            );
        }

        $this->command->info('SuperAdmin + 3 branch admins seeded');
        $this->command->warn('PENTING: Ganti password default setelah pertama login!');
        $this->command->info('Default password: BSIClinic@2024');
    }
}
```

---

## `DoctorScheduleSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Doctor;
use App\Models\Branch;
use App\Models\DoctorSchedule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DoctorScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $branchJMB = Branch::where('code', 'JMB')->first();
        $branchCGU = Branch::where('code', 'CGU')->first();

        // Buat dokter contoh
        $doctorUser1 = User::updateOrCreate(
            ['email' => 'dr.andi@bsiclinic.id'],
            [
                'branch_id' => $branchJMB->id,
                'name'      => 'dr. Andi Wijaya, SpGK',
                'email'     => 'dr.andi@bsiclinic.id',
                'password'  => Hash::make('BSIClinic@2024'),
                'role'      => 'doctor',
                'is_active' => true,
            ]
        );

        $doctor1 = Doctor::updateOrCreate(
            ['user_id' => $doctorUser1->id],
            [
                'specialization'  => 'Spesialis Gizi Klinik',
                'consultation_fee'=> 350000.00,
                'bio'             => 'Spesialis gizi klinik berpengalaman 10 tahun di bidang kesehatan holistik.',
                'is_active'       => true,
            ]
        );

        $doctorUser2 = User::updateOrCreate(
            ['email' => 'dr.sari@bsiclinic.id'],
            [
                'branch_id' => $branchCGU->id,
                'name'      => 'dr. Sari Dewi, SpPD',
                'email'     => 'dr.sari@bsiclinic.id',
                'password'  => Hash::make('BSIClinic@2024'),
                'role'      => 'doctor',
                'is_active' => true,
            ]
        );

        $doctor2 = Doctor::updateOrCreate(
            ['user_id' => $doctorUser2->id],
            [
                'specialization'  => 'Spesialis Penyakit Dalam',
                'consultation_fee'=> 400000.00,
                'bio'             => 'Spesialis penyakit dalam dengan keahlian di bidang anti-aging.',
                'is_active'       => true,
            ]
        );

        // Generate jadwal untuk 7 hari ke depan
        $startDate = Carbon::today();
        $endDate   = $startDate->copy()->addDays(7);

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            // Skip hari Minggu
            if ($date->isDayOfWeek(Carbon::SUNDAY)) continue;

            // Dokter 1 di Jimbaran (Senin-Jumat, 09:00-17:00)
            if ($date->isWeekday()) {
                DoctorSchedule::updateOrCreate(
                    ['doctor_id' => $doctor1->id, 'branch_id' => $branchJMB->id, 'date' => $date->toDateString()],
                    [
                        'start_time'            => '09:00:00',
                        'end_time'              => '17:00:00',
                        'break_start'           => '12:00:00',
                        'break_end'             => '13:00:00',
                        'slot_duration_minutes' => 30,
                        'buffer_minutes'        => 10,
                        'is_off'                => false,
                    ]
                );
            }

            // Dokter 2 di Canggu (Senin-Sabtu, 10:00-18:00)
            DoctorSchedule::updateOrCreate(
                ['doctor_id' => $doctor2->id, 'branch_id' => $branchCGU->id, 'date' => $date->toDateString()],
                [
                    'start_time'            => '10:00:00',
                    'end_time'              => '18:00:00',
                    'break_start'           => '13:00:00',
                    'break_end'             => '14:00:00',
                    'slot_duration_minutes' => 30,
                    'buffer_minutes'        => 10,
                    'is_off'                => false,
                ]
            );
        }

        $this->command->info('2 dokter dan jadwal 7 hari ke depan berhasil di-seed.');
    }
}
```
