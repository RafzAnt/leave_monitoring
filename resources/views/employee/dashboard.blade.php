@extends('layouts.portal')

@use('Carbon\CarbonInterface')
@use('Illuminate\Support\Number')

@section('content')
    @php
        $formatDays = fn (float|int $days): string => Number::format($days, maxPrecision: 2);
        $dayWord = fn (float|int $days): string => (float) $days === 1.0 ? 'day' : 'days';
        $relativeDay = function (CarbonInterface $date) use ($today): string {
            $daysAway = (int) $today->diffInDays($date->copy()->startOfDay());

            return match ($daysAway) {
                0 => 'Today',
                1 => 'Tomorrow',
                default => "In {$daysAway} days",
            };
        };
        $usageTotal = $monthlyLeaveUsage->sum('total');
    @endphp

    <section class="dash-hero" aria-labelledby="dash-greeting">
        <div class="dash-hero-copy">
            <p class="dash-hero-date">{{ $today->format('l, F j, Y') }}</p>
            <h1 id="dash-greeting">{{ $greeting }}, {{ $firstName }}</h1>
            <p class="dash-hero-meta">{{ collect([$user->position, $user->office, $user->employee_id])->filter()->join(' · ') }}</p>
            <p class="dash-today is-{{ $todayStatus['tone'] }}">
                <span class="dash-today-dot" aria-hidden="true"></span>
                <strong>{{ $todayStatus['label'] }}</strong>
                @if ($todayStatus['detail'])
                    <span>{{ $todayStatus['detail'] }}</span>
                @endif
            </p>
        </div>

        <nav class="dash-hero-actions" aria-label="Quick actions">
            <a class="dash-hero-btn is-primary" href="{{ route('employee.page', ['page' => 'apply']) }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                Apply for leave
            </a>
            <a class="dash-hero-btn" href="{{ route('employee.page', ['page' => 'activity']) }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                Log activity
            </a>
            <a class="dash-hero-btn" href="{{ route('employee.page', ['page' => 'calendar']) }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                Calendar
            </a>
        </nav>
    </section>

    <div class="dash-kpis is-three">
        @foreach ($leaveCredits as $credit)
            <article class="dash-kpi">
                <h2>{{ $credit['label'] }}</h2>
                <p class="dash-kpi-value">{{ $formatDays($credit['balance']) }} <small>{{ $dayWord($credit['balance']) }} available</small></p>
                <p class="dash-kpi-foot">{{ $credit['used'] }} {{ $dayWord($credit['used']) }} used in {{ $today->year }}</p>
            </article>
        @endforeach

        <article class="dash-kpi">
            <h2>Pending requests</h2>
            <p class="dash-kpi-value">{{ $pendingCount }} <small>awaiting review</small></p>
            <p class="dash-kpi-foot">
                @if ($pendingCount > 0)
                    {{ $formatDays($pendingDays) }} {{ $dayWord($pendingDays) }} requested in total
                @else
                    Nothing is waiting for a decision
                @endif
            </p>
        </article>
    </div>

    <div class="dash-grid">
        <section class="panel dash-panel" aria-labelledby="dash-usage-title">
            <div class="panel-head">
                <div>
                    <h3 id="dash-usage-title">Leave days in {{ $today->year }}</h3>
                    <p class="muted">Your approved leave per month, counted in working days.</p>
                </div>
                <p class="dash-usage-total"><strong>{{ $usageTotal }}</strong> {{ $dayWord($usageTotal) }} this year</p>
            </div>

            <div class="dash-legend">
                <span><i class="is-taken" aria-hidden="true"></i>Taken</span>
                <span><i class="is-scheduled" aria-hidden="true"></i>Scheduled</span>
            </div>

            <div class="dash-chart" role="group" aria-label="Approved leave days per month in {{ $today->year }}">
                <div class="dash-chart-axis" aria-hidden="true">
                    @foreach ([$chartMax, $chartMax / 2, 0] as $tick)
                        <span style="bottom: {{ $tick / $chartMax * 100 }}%">{{ $tick }}</span>
                    @endforeach
                </div>
                <div class="dash-chart-plot">
                    <div class="dash-chart-grid" aria-hidden="true">
                        <span style="bottom: 100%"></span>
                        <span style="bottom: 50%"></span>
                        <span style="bottom: 0"></span>
                    </div>
                    <div class="dash-chart-cols">
                        @foreach ($monthlyLeaveUsage as $usage)
                            <div
                                class="dash-chart-col {{ $usage['is_current'] ? 'is-current' : '' }}"
                                role="img"
                                tabindex="0"
                                aria-label="{{ $usage['month']->format('F') }}: {{ $usage['total'] }} {{ $dayWord($usage['total']) }}, {{ $usage['taken'] }} taken, {{ $usage['scheduled'] }} scheduled"
                            >
                                <span class="dash-chart-bar">
                                    @if ($usage['taken'] > 0)
                                        <span class="dash-chart-seg is-taken" style="height: {{ round($usage['taken'] / $chartMax * 100, 2) }}%"></span>
                                    @endif
                                    @if ($usage['scheduled'] > 0)
                                        <span class="dash-chart-seg is-scheduled" style="height: {{ round($usage['scheduled'] / $chartMax * 100, 2) }}%"></span>
                                    @endif
                                </span>
                                <span class="dash-chart-label">{{ $usage['month']->format('M') }}</span>
                                <span class="dash-chart-tip">
                                    <strong>{{ $usage['total'] }} {{ $dayWord($usage['total']) }}</strong>
                                    <span>{{ $usage['month']->format('F Y') }}</span>
                                    <small><i class="is-taken"></i>{{ $usage['taken'] }} taken</small>
                                    <small><i class="is-scheduled"></i>{{ $usage['scheduled'] }} scheduled</small>
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <details class="dash-table-toggle">
                <summary>View as table</summary>
                <div class="dash-table-wrap">
                    <table class="dash-table">
                        <thead>
                            <tr>
                                <th scope="col">Month</th>
                                <th scope="col">Taken</th>
                                <th scope="col">Scheduled</th>
                                <th scope="col">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($monthlyLeaveUsage as $usage)
                                <tr>
                                    <th scope="row">{{ $usage['month']->format('F') }}</th>
                                    <td>{{ $usage['taken'] }}</td>
                                    <td>{{ $usage['scheduled'] }}</td>
                                    <td>{{ $usage['total'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        <section class="panel dash-panel" aria-labelledby="dash-allowance-title">
            <div class="panel-head">
                <div>
                    <h3 id="dash-allowance-title">Yearly allowance</h3>
                    <p class="muted">Days used in {{ $today->year }} out of each yearly allowance.</p>
                </div>
                <a class="link-blue" href="{{ route('employee.page', ['page' => 'balances']) }}">Balances →</a>
            </div>

            <ul class="dash-meters">
                @foreach ($leaveAllowances as $allowance)
                    <li class="dash-meter">
                        <div class="dash-meter-head">
                            <strong>{{ $allowance['label'] }}</strong>
                            <span><b>{{ $allowance['used'] }}</b> of {{ $allowance['allowed'] }} days</span>
                        </div>
                        <span class="dash-meter-track" aria-hidden="true">
                            <span style="width: {{ round(min(100, $allowance['used'] / $allowance['allowed'] * 100), 2) }}%"></span>
                        </span>
                        <small>{{ $allowance['detail'] }}</small>
                    </li>
                @endforeach
            </ul>

            @if ($mandatoryLeaveDaysLeft > 0)
                <div class="dash-callout is-warning">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                    <div>
                        <strong>{{ $mandatoryLeaveDaysLeft }} Mandatory Leave {{ $dayWord($mandatoryLeaveDaysLeft) }} still to take</strong>
                        <p>Five days are required each year. Schedule them before {{ $today->copy()->endOfYear()->format('F j, Y') }}.</p>
                    </div>
                    <a class="btn small" href="{{ route('employee.page', ['page' => 'apply']) }}">Apply</a>
                </div>
            @else
                <div class="dash-callout is-good">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                    <div>
                        <strong>Mandatory Leave complete for {{ $today->year }}</strong>
                        <p>You have taken or scheduled all five required days.</p>
                    </div>
                </div>
            @endif
        </section>
    </div>

    <div class="dash-grid">
        <section class="panel dash-panel" aria-labelledby="dash-applications-title">
            <div class="panel-head">
                <h3 id="dash-applications-title">Recent applications</h3>
                <a class="link-blue" href="{{ route('employee.page', ['page' => 'applications']) }}">View all →</a>
            </div>

            <ul class="dash-list">
                @forelse ($applications->take(5) as $application)
                    <li class="dash-application">
                        <div class="dash-application-body">
                            <strong>{{ $application->leave_type }}</strong>
                            <small>{{ $application->leaveDatesLabel() }} · {{ $formatDays((float) $application->working_days) }} {{ $dayWord((float) $application->working_days) }}</small>
                            <small>
                                Filed {{ $application->created_at?->format('M j, Y') }}
                                @if ($application->decided_at)
                                    · {{ $application->status }} {{ $application->decided_at->format('M j, Y') }}
                                @endif
                            </small>
                            @if ($application->admin_comment)
                                <p class="dash-application-comment">{{ $application->admin_comment }}</p>
                            @endif
                        </div>
                        <span class="status {{ $application->status }}">{{ $application->status }}</span>
                    </li>
                @empty
                    <li class="dash-empty">
                        <p>You have not filed any leave applications yet.</p>
                        <a class="btn small" href="{{ route('employee.page', ['page' => 'apply']) }}">Apply for leave</a>
                    </li>
                @endforelse
            </ul>
        </section>

        <section class="panel dash-panel" aria-labelledby="dash-upcoming-title">
            <div class="panel-head">
                <h3 id="dash-upcoming-title">Coming up</h3>
                <a class="link-blue" href="{{ route('employee.page', ['page' => 'calendar']) }}">Calendar →</a>
            </div>

            <h4 class="dash-subhead">Your leave</h4>
            <ul class="dash-list">
                @forelse ($upcomingLeaves as $upcomingLeave)
                    <li class="dash-event">
                        <span class="dash-datebadge" aria-hidden="true">
                            <small>{{ $upcomingLeave['starts_on']->format('M') }}</small>
                            <strong>{{ $upcomingLeave['starts_on']->format('j') }}</strong>
                        </span>
                        <div class="dash-event-body">
                            <strong>{{ $upcomingLeave['leave']->leave_type }}</strong>
                            <small>{{ $relativeDay($upcomingLeave['starts_on']) }} · {{ $upcomingLeave['leave']->leaveDatesLabel() }}</small>
                        </div>
                        <span class="status {{ $upcomingLeave['leave']->status }}">{{ $upcomingLeave['leave']->status }}</span>
                    </li>
                @empty
                    <li class="dash-empty"><p>No upcoming leave scheduled.</p></li>
                @endforelse
            </ul>

            <h4 class="dash-subhead">Holidays</h4>
            <ul class="dash-list">
                @forelse ($upcomingHolidays as $holiday)
                    <li class="dash-event">
                        <span class="dash-datebadge is-holiday" aria-hidden="true">
                            <small>{{ $holiday->date->format('M') }}</small>
                            <strong>{{ $holiday->date->format('j') }}</strong>
                        </span>
                        <div class="dash-event-body">
                            <strong>{{ $holiday->name }}</strong>
                            <small>{{ $relativeDay($holiday->date) }} · {{ $holiday->date->format('l, M j') }} · {{ $holiday->holiday_type }}</small>
                        </div>
                    </li>
                @empty
                    <li class="dash-empty"><p>No upcoming holidays have been added.</p></li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="dash-grid">
        <section class="panel dash-panel" aria-labelledby="dash-team-title">
            <div class="panel-head">
                <div>
                    <h3 id="dash-team-title">Out of office {{ $weekIsNext ? 'next week' : 'this week' }}</h3>
                    <p class="muted">Approved leave, {{ $weekDays[0]['date']->format('M j') }} – {{ $weekDays[array_key_last($weekDays)]['date']->format('M j, Y') }}</p>
                </div>
                @unless ($weekIsNext)
                    <span class="dash-count">{{ $teamAwayToday }} out today</span>
                @endunless
            </div>

            @if ($teamAway->isEmpty())
                <p class="dash-empty">No one has approved leave {{ $weekIsNext ? 'next week' : 'this week' }}.</p>
            @else
                <div class="dash-week-wrap">
                    <table class="dash-week">
                        <thead>
                            <tr>
                                <th scope="col">Employee</th>
                                @foreach ($weekDays as $weekDay)
                                    <th scope="col" class="{{ $weekDay['date']->isSameDay($today) ? 'is-today' : '' }} {{ $weekDay['holiday'] ? 'is-holiday' : '' }}">
                                        <span>{{ $weekDay['date']->format('D') }}</span>
                                        <strong>{{ $weekDay['date']->format('j') }}</strong>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($teamAway->take(8) as $away)
                                <tr>
                                    <th scope="row">
                                        <span class="dash-avatar" aria-hidden="true">{{ strtoupper(substr($away['employee']->name, 0, 1)) }}</span>
                                        <span class="dash-week-name">{{ $away['employee']->name }}</span>
                                        @if ($away['employee']->is($user))
                                            <em class="dash-you">You</em>
                                        @endif
                                    </th>
                                    @foreach ($weekDays as $weekDay)
                                        @php($leaveType = $away['leave_types_by_date'][$weekDay['date']->toDateString()] ?? null)
                                        <td class="{{ $weekDay['holiday'] ? 'is-holiday' : '' }}">
                                            @if ($leaveType)
                                                <span class="dash-week-cell" title="{{ $leaveType }}"><span class="sr-only">{{ $leaveType }}</span></span>
                                            @elseif ($weekDay['holiday'])
                                                <span class="dash-week-holiday" title="{{ $weekDay['holiday']->name }}"><span aria-hidden="true">H</span><span class="sr-only">Holiday: {{ $weekDay['holiday']->name }}</span></span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($teamAway->count() > 8)
                    <p class="dash-more">
                        and {{ $teamAway->count() - 8 }} more ·
                        <a class="link-blue" href="{{ route('employee.page', ['page' => 'calendar']) }}">Open calendar</a>
                    </p>
                @endif
            @endif
        </section>

        <section class="panel dash-panel" aria-labelledby="dash-activity-title">
            <div class="panel-head">
                <h3 id="dash-activity-title">My activity</h3>
                <a class="link-blue" href="{{ route('employee.page', ['page' => 'activity']) }}">All activity →</a>
            </div>

            <div class="dash-callout {{ $activitiesLoggedToday > 0 ? 'is-good' : 'is-info' }}">
                @if ($activitiesLoggedToday > 0)
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                    <div>
                        <strong>{{ $activitiesLoggedToday }} {{ $activitiesLoggedToday === 1 ? 'activity' : 'activities' }} logged today</strong>
                        <p>Your entries appear in the admin Staff Locator.</p>
                    </div>
                @else
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                    <div>
                        <strong>No activity logged today</strong>
                        <p>Record where you are working so the office knows where to find you.</p>
                    </div>
                    <a class="btn small" href="{{ route('employee.page', ['page' => 'activity']) }}">Log now</a>
                @endif
            </div>

            <ul class="dash-list">
                @forelse ($recentActivities as $record)
                    <li class="dash-activity">
                        <span class="dash-activity-dot is-{{ $record->calendarCategory() }}" aria-hidden="true"></span>
                        <div class="dash-event-body">
                            <strong>{{ $record->activity_title }}</strong>
                            <small>{{ $record->location_name }} · {{ $record->activity_type }}</small>
                        </div>
                        <time datetime="{{ $record->recorded_at->toIso8601String() }}">
                            {{ $record->recorded_at->isToday() ? $record->recorded_at->format('g:i A') : $record->recorded_at->format('M j') }}
                        </time>
                    </li>
                @empty
                    <li class="dash-empty"><p>You have not logged any activities yet.</p></li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
