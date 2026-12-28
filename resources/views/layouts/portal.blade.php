<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DTI Leave Monitoring System</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}" sizes="any">
    <script>
        try {
            if (sessionStorage.getItem('dti-page-loading')) {
                sessionStorage.removeItem('dti-page-loading');
                document.documentElement.classList.add('is-page-loading');
            }
        } catch (error) {}
    </script>
    <link rel="stylesheet" href="{{ asset('css/base.css') }}?v={{ filemtime(public_path('css/base.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}?v={{ filemtime(public_path('css/portal.css')) }}">
    @if ($page === 'dashboard')
        <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}">
    @endif
    @if ($page === 'applications')
        <link rel="stylesheet" href="{{ asset('css/leave-form.css') }}?v={{ filemtime(public_path('css/leave-form.css')) }}">
    @endif
    @if ($user->role === 'admin' && $page === 'attendance')
        <link rel="stylesheet" href="{{ asset('css/attendance.css') }}?v={{ filemtime(public_path('css/attendance.css')) }}">
    @endif
    @if ($user->role === 'admin' && $page === 'calendar')
        <link rel="stylesheet" href="{{ asset('css/locator.css') }}?v={{ filemtime(public_path('css/locator.css')) }}">
        <script src="{{ asset('js/locator.js') }}?v={{ filemtime(public_path('js/locator.js')) }}" defer></script>
    @endif
    <script src="{{ asset('js/portal.js') }}?v={{ filemtime(public_path('js/portal.js')) }}" defer></script>
</head>
<body class="{{ $user->role === 'admin' && $page === 'history' ? 'admin-history-page' : '' }}">
    <aside class="sidebar" id="portal-sidebar">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true"><img src="{{ asset('images/dti-logo.png') }}" alt=""></span>
            <div class="brand-copy">
                <h1>DTI Bohol</h1>
                <p>Leave Monitoring System</p>
            </div>
        </div>

        @php
            $isAdmin = $user->role === 'admin';
            $navigation = $isAdmin
                ? [
                    'dashboard' => 'Dashboard',
                    'employees' => 'Employees',
                    'applications' => 'Applications',
                    'calendar' => 'Calendar',
                    'balances' => 'Leave Balances',
                    'history' => 'Leave History',
                    'reports' => 'Reports',
                    'accounts' => 'Account Management',
                    'settings' => 'Settings',
                ]
                : [
                    'dashboard' => 'Dashboard',
                    'apply' => 'Apply for Leave',
                    'applications' => 'My Applications',
                    'calendar' => 'Calendar',
                    'activity' => 'My Activity',
                    'balances' => 'Leave Balances',
                    'history' => 'Leave History',
                    'profile' => 'My Profile',
                    'settings' => 'Settings',
                ];
            $icons = [
                'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
                'employees' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
                'apply' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="M9 15h6"/>',
                'applications' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/>',
                'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
                'activity' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
                'balances' => '<path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/>',
                'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
                'reports' => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
                'accounts' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><circle cx="12" cy="10" r="2.5"/><path d="M8.5 16a4 4 0 0 1 7 0"/>',
                'profile' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M7 20.66V19a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v1.66"/>',
                'settings' => '<path d="M4 21v-7"/><path d="M4 10V3"/><path d="M12 21v-9"/><path d="M12 8V3"/><path d="M20 21v-5"/><path d="M20 12V3"/><path d="M1 14h6"/><path d="M9 8h6"/><path d="M17 16h6"/>',
            ];
        @endphp

        <p class="menu-label">{{ $isAdmin ? 'Administration' : 'Employee Portal' }}</p>

        <nav>
            @foreach ($navigation as $key => $label)
                @if ($isAdmin && $key === 'calendar')
                    <div class="nav-group {{ $page === 'calendar' ? 'is-open' : '' }}">
                        <button
                            class="nav-item nav-calendar-toggle {{ $page === 'calendar' ? 'active' : '' }}"
                            type="button"
                            data-nav-toggle
                            aria-expanded="{{ $page === 'calendar' ? 'true' : 'false' }}"
                        >
                            <span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24">{!! $icons[$key] !!}</svg></span>
                            {{ $label }}
                            <span class="nav-caret" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg></span>
                        </button>
                        <div class="nav-submenu">
                            <a
                                class="nav-subitem {{ $page === 'calendar' && $calendarSection === 'leave' ? 'active' : '' }}"
                                href="{{ route('admin.page', ['page' => 'calendar', 'section' => 'leave']) }}"
                            >Leave</a>
                            <a
                                class="nav-subitem {{ $page === 'calendar' && $calendarSection === 'locator' ? 'active' : '' }}"
                                href="{{ route('admin.page', ['page' => 'calendar', 'section' => 'locator']) }}"
                            >Staff Locator</a>
                        </div>
                    </div>
                @else
                    <a
                        class="nav-item {{ $page === $key ? 'active' : '' }}"
                        href="{{ route($isAdmin ? 'admin.page' : 'employee.page', ['page' => $key]) }}"
                    >
                        <span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24">{!! $icons[$key] !!}</svg></span>
                        {{ $label }}
                        @if (! $isAdmin && $key === 'applications' && ($unseenDecisionCount ?? 0) > 0)
                            <span class="nav-badge" aria-hidden="true">{{ $unseenDecisionCount > 99 ? '99+' : $unseenDecisionCount }}</span>
                            <span class="sr-only">({{ $unseenDecisionCount }} new {{ Str::plural('decision', $unseenDecisionCount) }})</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="logout-form">
            <button class="logout-item" type="button" aria-haspopup="dialog" data-dialog-open="logout-confirm-dialog">
                <span class="nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg></span>
                Log out
            </button>
        </div>
    </aside>
    <button class="sidebar-backdrop" type="button" aria-label="Close navigation menu"></button>

    <dialog class="logout-confirm-dialog" id="logout-confirm-dialog" aria-labelledby="logout-confirm-title" aria-describedby="logout-confirm-message" data-row-dialog>
        <form method="POST" action="{{ route('logout') }}" class="logout-confirm-form">
            @csrf
            <span class="logout-confirm-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg></span>
            <h3 id="logout-confirm-title">Log out?</h3>
            <p id="logout-confirm-message">Are you sure you want to log out of the DTI Leave Monitoring System?</p>
            <div class="logout-confirm-actions">
                <button class="btn light" type="button" data-dialog-close>No</button>
                <button class="btn" type="submit">Yes</button>
            </div>
        </form>
    </dialog>

    <div class="page-loader" role="status" aria-live="polite" data-page-loader>
        <span class="page-loader-bar" aria-hidden="true"></span>
        <div class="page-loader-card">
            <span class="page-loader-spinner" aria-hidden="true"><img src="{{ asset('images/dti-logo.png') }}" alt=""></span>
            <span class="page-loader-text">Loading page…</span>
        </div>
    </div>

    <main class="main">
        <header class="topbar">
            <button
                class="menu-toggle"
                type="button"
                aria-label="Open navigation menu"
                aria-controls="portal-sidebar"
                aria-expanded="false"
            >
                <span></span>
                <span></span>
                <span></span>
            </button>
            <h2>{{ $page === 'dashboard' ? ($isAdmin ? 'Admin' : 'Employee').' Dashboard' : ($navigation[$page] ?? ucfirst($page)) }}</h2>

            <div class="topbar-actions">
                <span class="topbar-date">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                    {{ now()->format('l, F j, Y') }}
                </span>
                <div class="profile">
                    <span class="avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    <div>
                        <strong>{{ $user->name }}</strong>
                        <small>{{ $isAdmin ? 'Administrator' : $user->employee_id }}</small>
                    </div>
                </div>
            </div>
        </header>

        <div class="content">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if (session('warning'))
                <div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </div>
    </main>
</body>
</html>
