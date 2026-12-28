@extends('layouts.portal')

@section('content')
    <div class="heading">
        <h1>My Profile</h1>
        <p>View and update your name, office, and position. These details are printed on your leave form.</p>
    </div>

    <form class="panel" method="POST" action="{{ route('employee.profile.update') }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="field">
                <label for="employee-id">Employee ID</label>
                <input id="employee-id" value="{{ $user->employee_id }}" readonly>
            </div>
            <div class="field">
                <label for="username">Username</label>
                <input id="username" value="{{ $user->username ?? $user->email }}" readonly>
            </div>
            @php($profileNameParts = $user->leaveFormNameParts())
            <div class="field full name-fields">
                <div>
                    <label for="first_name">First Name</label>
                    <input id="first_name" name="first_name" value="{{ old('first_name', $profileNameParts['first']) }}" maxlength="80" autocomplete="given-name" required>
                </div>
                <div>
                    <label for="middle_name">Middle Name <span class="field-optional">(optional)</span></label>
                    <input id="middle_name" name="middle_name" value="{{ old('middle_name', $profileNameParts['middle']) }}" maxlength="80" autocomplete="additional-name">
                </div>
                <div>
                    <label for="last_name">Last Name</label>
                    <input id="last_name" name="last_name" value="{{ old('last_name', $profileNameParts['last']) }}" maxlength="80" autocomplete="family-name" required>
                </div>
            </div>
            <div class="field">
                <label for="office">Office</label>
                <input id="office" name="office" value="{{ old('office', $user->office) }}" required>
            </div>
            <div class="field">
                <label for="position">Position</label>
                <input id="position" name="position" value="{{ old('position', $user->position) }}" required>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn">Save Profile</button>
        </div>
    </form>
@endsection
