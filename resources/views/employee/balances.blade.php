@extends('layouts.portal')

@use('Illuminate\Support\Number')

@section('content')
    <div class="heading">
        <h1>Leave Balances</h1>
        <p>Your available leave credits. Approved requests are deducted automatically.</p>
    </div>

    <section class="panel">
        <div class="balance-grid">
            @foreach ($balance as $label => $days)
                <div class="balance-box">
                    <p>{{ $label }}</p>
                    <h2>{{ Number::format((float) $days, maxPrecision: 2) }} <small>{{ (float) $days === 1.0 ? 'day' : 'days' }}</small></h2>
                </div>
            @endforeach
        </div>

        <div class="note">
            The administrator may adjust credits when leave records are reconciled.
        </div>
    </section>
@endsection
