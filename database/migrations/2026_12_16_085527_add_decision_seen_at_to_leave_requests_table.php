<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Records when the employee first opened My Applications after the admin approved or rejected
     * the application; until then the decision counts as a notification in the employee's sidebar.
     * Applications decided before this column existed are treated as already seen.
     */
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->timestamp('decision_seen_at')->nullable()->after('decided_at');
        });

        DB::table('leave_requests')
            ->whereNotNull('decided_at')
            ->update(['decision_seen_at' => DB::raw('decided_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn('decision_seen_at');
        });
    }
};
