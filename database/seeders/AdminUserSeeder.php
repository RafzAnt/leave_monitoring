<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = config('app.admin_seed_password');

        if (! is_string($adminPassword) || strlen($adminPassword) < 8) {
            throw new RuntimeException('Set DTI_ADMIN_SEED_PASSWORD to a password with at least 8 characters before seeding.');
        }

        User::updateOrCreate(['email' => 'admin@gov.ph'], [
            'name' => 'HR Administrator', 'first_name' => 'HR', 'last_name' => 'Administrator', 'password' => Hash::make($adminPassword), 'role' => 'admin',
            'employee_id' => 'ADMIN', 'office' => 'DTI Bohol Provincial Office',
            'position' => 'HR Administrator', 'active' => true,
        ]);
    }
}
