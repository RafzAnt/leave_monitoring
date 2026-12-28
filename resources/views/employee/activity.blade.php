@extends('layouts.portal')

@section('content')
    <div class="heading">
        <h1>My Activity</h1>
        <p>Record where you are working and what DTI activity you are doing, such as a meeting, travel, business counseling, or price monitoring. Your entry will appear in the admin Staff Locator.</p>
    </div>

    <form class="panel" method="POST" action="{{ route('employee.location-records.store') }}">
        @csrf

        <div class="section-label">Employee Information</div>

        <div class="form-grid">
            <div class="field">
                <label for="employee-name">Employee Name</label>
                <input id="employee-name" value="{{ $user->name }}" readonly>
            </div>
            <div class="field">
                <label for="employee-id">Employee ID</label>
                <input id="employee-id" value="{{ $user->employee_id }}" readonly>
            </div>

            <div class="section-label">Location and Activity</div>

            <div class="field">
                <label for="location_type">Location type</label>
                <select id="location_type" name="location_type" required>
                    <option value="">Choose a location type</option>
                    @foreach (\App\Models\EmployeeLocationRecord::LOCATION_TYPES as $type)
                        <option value="{{ $type }}" @selected(old('location_type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="location_name">Location</label>
                <input
                    id="location_name"
                    name="location_name"
                    value="{{ old('location_name') }}"
                    placeholder="Example: Negosyo Center – Tubigon or Tagbilaran City Public Market"
                    maxlength="255"
                    required
                >
            </div>
            <div class="field">
                <label for="address">Address or details</label>
                <input id="address" name="address" value="{{ old('address') }}" maxlength="1000" placeholder="Optional">
            </div>
            <div class="field">
                <label for="activity_type">Activity type</label>
                <select id="activity_type" name="activity_type" required>
                    <option value="">Choose an activity type</option>
                    @foreach (\App\Models\EmployeeLocationRecord::ACTIVITY_TYPES as $type)
                        <option value="{{ $type }}" @selected(old('activity_type') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="activity_title">Activity</label>
                <input
                    id="activity_title"
                    name="activity_title"
                    value="{{ old('activity_title') }}"
                    placeholder="Example: Price monitoring of basic necessities"
                    maxlength="255"
                    required
                >
            </div>
            <div class="field full">
                <label for="activity_description">Extra details</label>
                <textarea id="activity_description" name="activity_description" maxlength="5000" placeholder="Optional details about the activity">{{ old('activity_description') }}</textarea>
            </div>
        </div>

        <div class="note">Date and time are saved automatically when you submit. Your location is entered manually; the system does not track you.</div>

        <div class="form-actions">
            <button class="btn" type="submit">Submit Activity</button>
        </div>
    </form>

    <section class="panel">
        <div class="panel-head">
            <h3>My Recent Activities</h3>
        </div>

        @forelse ($myLocationRecords as $record)
            <div class="list-item">
                <div>
                    <strong>{{ $record->activity_title }} · {{ $record->location_name }}</strong>
                    <small>{{ $record->recorded_at->format('M j, Y · g:i A') }} · {{ $record->activity_type }} · {{ $record->location_type }}</small>
                    @if ($record->activity_description)
                        <p class="muted">{{ $record->activity_description }}</p>
                    @endif
                </div>
            </div>
        @empty
            <p class="empty">You have not submitted any activities yet.</p>
        @endforelse
    </section>
@endsection
