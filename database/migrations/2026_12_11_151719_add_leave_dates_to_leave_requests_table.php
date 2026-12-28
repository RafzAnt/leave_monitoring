<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Applications filed by picking individual days store those days here. Older applications
     * keep this empty and are read as the full range from date_from to date_to.
     */
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->json('leave_dates')->nullable()->after('date_to');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Dropping the column loses which individual days were picked; date_from and date_to remain.
     */
    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn('leave_dates');
        });
    }
};
