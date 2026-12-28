<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('employee')->after('password');
            $table->string('employee_id')->nullable()->unique()->after('role');
            $table->string('office')->nullable()->after('employee_id');
            $table->string('position')->nullable()->after('office');
            $table->boolean('active')->default(true)->after('position');
            $table->decimal('vacation_balance', 6, 2)->default(15)->after('active');
            $table->decimal('sick_balance', 6, 2)->default(15)->after('vacation_balance');
            $table->decimal('special_balance', 6, 2)->default(3)->after('sick_balance');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['employee_id']);
            $table->dropColumn(['role', 'employee_id', 'office', 'position', 'active', 'vacation_balance', 'sick_balance', 'special_balance']);
        });
    }
};
