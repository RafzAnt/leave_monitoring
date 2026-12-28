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
     * Each reviewed application keeps the employee's Vacation and Sick Leave credits as they were
     * right before the decision, so 7.A of the printed CS Form No. 6 can certify them.
     * Applications reviewed before this column existed get their credits worked back from the
     * employee's current balances and the approved applications reviewed after them.
     */
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->decimal('vacation_credits_earned', 6, 2)->nullable()->after('working_days');
            $table->decimal('sick_credits_earned', 6, 2)->nullable()->after('vacation_credits_earned');
        });

        $this->recordCreditsOfReviewedApplications();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn(['vacation_credits_earned', 'sick_credits_earned']);
        });
    }

    /**
     * Walk each employee's reviewed applications from newest to oldest, adding back the days every
     * approval deducted, to find the credits the employee had before each decision.
     */
    private function recordCreditsOfReviewedApplications(): void
    {
        $reviewedApplications = DB::table('leave_requests')
            ->whereIn('status', ['Approved', 'Rejected'])
            ->orderByRaw('COALESCE(decided_at, updated_at) DESC')
            ->orderByDesc('id')
            ->get(['id', 'user_id', 'leave_type', 'working_days', 'status'])
            ->groupBy('user_id');

        $balances = DB::table('users')
            ->whereIn('id', $reviewedApplications->keys())
            ->get(['id', 'vacation_balance', 'sick_balance'])
            ->keyBy('id');

        foreach ($reviewedApplications as $userId => $applications) {
            $vacationCredits = (float) ($balances[$userId]->vacation_balance ?? 0);
            $sickCredits = (float) ($balances[$userId]->sick_balance ?? 0);

            foreach ($applications as $application) {
                if ($application->status === 'Approved') {
                    match ($application->leave_type) {
                        'Vacation Leave', 'Mandatory/Forced Leave' => $vacationCredits += (float) $application->working_days,
                        'Sick Leave' => $sickCredits += (float) $application->working_days,
                        default => null,
                    };
                }

                DB::table('leave_requests')->where('id', $application->id)->update([
                    'vacation_credits_earned' => $vacationCredits,
                    'sick_credits_earned' => $sickCredits,
                ]);
            }
        }
    }
};
