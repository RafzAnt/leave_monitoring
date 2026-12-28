<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $employees = User::where('role', 'employee')->get();
        $statuses = ['Present', 'Present', 'Late', 'Present', 'Excused'];

        foreach ($employees as $employee) {
            $date = Carbon::now()->startOfMonth();
            $markedWeekdays = 0;

            while ($markedWeekdays < count($statuses)) {
                if (! $date->isWeekend()) {
                    Attendance::firstOrCreate(
                        ['user_id' => $employee->id, 'date' => $date->toDateString()],
                        ['status' => $statuses[$markedWeekdays]],
                    );
                    $markedWeekdays++;
                }

                $date->addDay();
            }
        }
    }
}
