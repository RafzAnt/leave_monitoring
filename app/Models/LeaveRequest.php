<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'leave_type', 'leave_detail', 'leave_detail_specification', 'date_from', 'date_to', 'leave_dates', 'working_days', 'vacation_credits_earned', 'sick_credits_earned', 'reason', 'status', 'admin_comment', 'decided_by', 'decided_at'])]
class LeaveRequest extends Model
{
    public const LEAVE_DETAILS = [
        'Vacation Leave' => ['Within the Philippines', 'Abroad (specify)'],
        'Sick Leave' => ['In hospital (specify illness)', 'Out patient (specify illness)'],
        'Special Privilege Leave' => ['Within the Philippines', 'Abroad (specify)'],
        'Study Leave' => ["Completion of Master's Degree", 'BAR/Board Exam Review'],
        'Special Leave Benefits for Women' => ['Specify illness'],
    ];

    /**
     * Working days an employee may take each calendar year for these leave types.
     *
     * @var array<string, int>
     */
    public const YEARLY_ALLOWANCES = [
        'Mandatory/Forced Leave' => 5,
        'Special Privilege Leave' => 3,
        'Wellness Leave' => 5,
        'Solo Parent Leave' => 7,
    ];

    public const LEAVE_DETAILS_REQUIRING_SPECIFICATION = [
        'Abroad (specify)',
        'In hospital (specify illness)',
        'Out patient (specify illness)',
        'Specify illness',
    ];

    public const LEAVE_TYPES = [
        'Vacation Leave',
        'Mandatory/Forced Leave',
        'Sick Leave',
        'Maternity Leave',
        'Paternity Leave',
        'Special Privilege Leave',
        'Solo Parent Leave',
        'Study Leave',
        '10-Day VAWC Leave',
        'Rehabilitation Privilege Leave',
        'Special Leave Benefits for Women',
        'Special Emergency (Calamity) Leave',
        'Adoption Leave',
        'Wellness Leave',
    ];

    /**
     * Leave types listed under the "Other Leave" heading of the leave type choices.
     * "Other Leave" itself is only a heading and cannot be chosen.
     *
     * @var list<string>
     */
    public const OTHER_LEAVE_TYPES = [
        'Wellness Leave',
    ];

    protected function casts(): array
    {
        return [
            'date_from' => 'date',
            'date_to' => 'date',
            'leave_dates' => 'array',
            'decided_at' => 'datetime',
            'decision_seen_at' => 'datetime',
            'working_days' => 'decimal:2',
            'vacation_credits_earned' => 'decimal:2',
            'sick_credits_earned' => 'decimal:2',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /**
     * The yearly allowance (a key of YEARLY_ALLOWANCES) this leave counts against, if any.
     */
    public function yearlyAllowanceType(): ?string
    {
        $leaveType = $this->leave_type === 'Mandatory Leave' ? 'Mandatory/Forced Leave' : $this->leave_type;

        return array_key_exists($leaveType, self::YEARLY_ALLOWANCES) ? $leaveType : null;
    }

    /**
     * The credit balance this leave is charged to. Only Vacation Leave and Sick Leave
     * carry credits; Mandatory/Forced Leave is charged to Vacation Leave credits, and
     * every other leave type is recorded without touching any balance.
     */
    public function balanceField(): ?string
    {
        return match ($this->leave_type) {
            'Vacation Leave', 'Mandatory/Forced Leave' => 'vacation_balance',
            'Sick Leave' => 'sick_balance',
            default => null,
        };
    }

    /**
     * Fill in 7.A Certification of Leave Credits on CS Form No. 6: the employee's Vacation and Sick
     * Leave credits before this application, the days it takes from them, and what remains.
     *
     * Reviewed applications use the credits recorded when they were decided; pending applications
     * use the employee's current balances as of today.
     *
     * @return array{as_of: CarbonInterface, vacation: array{earned: float, less: float, balance: float}, sick: array{earned: float, less: float, balance: float}}
     */
    public function leaveCreditsCertification(User $employee): array
    {
        $hasRecordedCredits = $this->vacation_credits_earned !== null && $this->sick_credits_earned !== null;
        $credits = function (float $earned, string $balanceField): array {
            $less = $this->balanceField() === $balanceField ? (float) $this->working_days : 0.0;

            return ['earned' => $earned, 'less' => $less, 'balance' => $earned - $less];
        };

        return [
            'as_of' => $hasRecordedCredits ? ($this->decided_at ?? $this->updated_at) : now(),
            'vacation' => $credits((float) ($hasRecordedCredits ? $this->vacation_credits_earned : $employee->vacation_balance), 'vacation_balance'),
            'sick' => $credits((float) ($hasRecordedCredits ? $this->sick_credits_earned : $employee->sick_balance), 'sick_balance'),
        ];
    }

    /**
     * The working days as a plain number for tables and lists, e.g. "2" or "1.5" rather than "2.00".
     */
    public function formattedWorkingDays(): string
    {
        return Number::format((float) $this->working_days, maxPrecision: 2);
    }

    /**
     * Describe the working days the way CS Form No. 6 is filled in, e.g. "Two (2) Days".
     */
    public function workingDaysInWords(): string
    {
        $workingDays = (float) $this->working_days;
        $unit = $workingDays === 1.0 ? 'Day' : 'Days';

        if (floor($workingDays) !== $workingDays) {
            return Number::format($workingDays, maxPrecision: 2).' '.$unit;
        }

        return Str::ucfirst((string) Number::spell((int) $workingDays)).' ('.(int) $workingDays.') '.$unit;
    }

    /**
     * Every calendar day this application covers, oldest first, as Y-m-d strings.
     *
     * Applications filed by picking days list exactly those days; older applications cover
     * every day from date_from to date_to.
     *
     * @return list<string>
     */
    public function coveredDates(): array
    {
        if ($this->leave_dates) {
            return collect($this->leave_dates)->sort()->values()->all();
        }

        return collect(CarbonPeriod::create($this->date_from, $this->date_to))
            ->map(fn (CarbonInterface $date): string => $date->toDateString())
            ->all();
    }

    public function coversDate(CarbonInterface $date): bool
    {
        $dateKey = $date->toDateString();

        if ($this->leave_dates) {
            return in_array($dateKey, $this->leave_dates, true);
        }

        return $dateKey >= $this->date_from->toDateString() && $dateKey <= $this->date_to->toDateString();
    }

    /**
     * Describe the leave dates briefly for tables and lists, e.g. "Dec 8–9, 11, 2026".
     */
    public function leaveDatesLabel(): string
    {
        return $this->datesLabel('M', '–');
    }

    /**
     * Describe the leave dates the way CS Form No. 6 is filled in, e.g. "December 8-9, 2026".
     */
    public function inclusiveDatesLabel(): string
    {
        if ($this->leave_dates) {
            return $this->datesLabel('F', '-');
        }

        $dateFrom = $this->date_from;
        $dateTo = $this->date_to;

        return match (true) {
            $dateFrom->isSameDay($dateTo) => $dateFrom->format('F j, Y'),
            $dateFrom->isSameMonth($dateTo) => $dateFrom->format('F j').'-'.$dateTo->format('j, Y'),
            $dateFrom->isSameYear($dateTo) => $dateFrom->format('F j').' - '.$dateTo->format('F j, Y'),
            default => $dateFrom->format('F j, Y').' - '.$dateTo->format('F j, Y'),
        };
    }

    /**
     * Group the covered days into runs of consecutive days and list them per year,
     * e.g. "Dec 8–9, 11, 2026" or "Dec 30–31, 2026; Jan 4, 2027".
     */
    private function datesLabel(string $monthFormat, string $dash): string
    {
        $runs = [];
        foreach ($this->coveredDates() as $dateKey) {
            $date = Carbon::parse($dateKey);
            $lastRun = array_key_last($runs);

            if ($lastRun !== null && $runs[$lastRun]['end']->copy()->addDay()->isSameDay($date) && $runs[$lastRun]['end']->isSameYear($date)) {
                $runs[$lastRun]['end'] = $date;

                continue;
            }

            $runs[] = ['start' => $date, 'end' => $date];
        }

        return collect($runs)
            ->groupBy(fn (array $run): int => $run['start']->year)
            ->map(function (Collection $yearRuns, int $year) use ($monthFormat, $dash): string {
                $previousMonth = null;
                $runLabels = $yearRuns->map(function (array $run) use (&$previousMonth, $monthFormat, $dash): string {
                    ['start' => $start, 'end' => $end] = $run;
                    $startLabel = $previousMonth === $start->month ? $start->format('j') : $start->format($monthFormat.' j');
                    $endLabel = match (true) {
                        $start->isSameDay($end) => '',
                        $start->isSameMonth($end) => $dash.$end->format('j'),
                        default => ' '.$dash.' '.$end->format($monthFormat.' j'),
                    };
                    $previousMonth = $end->month;

                    return $startLabel.$endLabel;
                });

                return $runLabels->join(', ').', '.$year;
            })
            ->join('; ');
    }
}
