<?php

namespace Database\Seeders;

use App\Models\Holiday;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminUserSeeder::class);

        User::updateOrCreate(['email' => 'employee@dti.gov.ph'], [
            'name' => 'Juan Dela Cruz', 'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'password' => Hash::make('employee123'), 'role' => 'employee',
            'employee_id' => 'DTI-0001', 'office' => 'DTI Bohol Provincial Office',
            'position' => 'Trade-Industry Development Specialist', 'active' => true,
        ]);

        foreach ([
            ['2026-01-01', "New Year's Day", 'Regular Holiday'],
            ['2026-02-17', 'Chinese New Year', 'Additional Special Non-Working Day'],
            ['2026-02-25', 'EDSA People Power Revolution Anniversary', 'Special Working Day'],
            ['2026-04-02', 'Maundy Thursday', 'Regular Holiday'],
            ['2026-04-03', 'Good Friday', 'Regular Holiday'],
            ['2026-04-04', 'Black Saturday', 'Additional Special Non-Working Day'],
            ['2026-04-09', 'Araw ng Kagitingan', 'Regular Holiday'],
            ['2026-05-01', 'Labor Day', 'Regular Holiday'],
            ['2026-06-12', 'Independence Day', 'Regular Holiday'],
            ['2026-08-21', 'Ninoy Aquino Day', 'Special Non-Working Day'],
            ['2026-08-31', 'National Heroes Day', 'Regular Holiday'],
            ['2026-11-01', "All Saints' Day", 'Special Non-Working Day'],
            ['2026-11-02', "All Souls' Day", 'Additional Special Non-Working Day'],
            ['2026-11-30', 'Bonifacio Day', 'Regular Holiday'],
            ['2026-12-08', 'Feast of the Immaculate Conception of Mary', 'Special Non-Working Day'],
            ['2026-12-24', 'Christmas Eve', 'Additional Special Non-Working Day'],
            ['2026-12-25', 'Christmas Day', 'Regular Holiday'],
            ['2026-12-30', 'Rizal Day', 'Regular Holiday'],
            ['2026-12-31', 'Last Day of the Year', 'Special Non-Working Day'],
        ] as [$date, $name, $type]) {
            Holiday::updateOrCreate(['date' => $date], ['name' => $name, 'holiday_type' => $type]);
        }
    }
}
