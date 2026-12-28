@php
    $locationTypes = \App\Models\EmployeeLocationRecord::LOCATION_TYPES;
    $activityTypes = \App\Models\EmployeeLocationRecord::ACTIVITY_TYPES;
@endphp

<dialog class="locator-dialog" data-locator-dialog>
    <div class="locator-dialog-head">
        <div><p class="locator-eyebrow">Location record</p><h2 data-detail-title>Employee activity</h2></div>
        <button type="button" class="locator-dialog-close" aria-label="Close" data-close-dialog>×</button>
    </div>
    <div class="locator-dialog-body">
        <section class="locator-employee-detail" data-employee-detail></section>
        <div class="locator-timeline" data-record-timeline></div>
        <div class="locator-map" data-location-map hidden></div>
        <form class="locator-record-form" method="POST" action="{{ route('admin.location-records.store') }}" data-record-form data-store-url="{{ route('admin.location-records.store') }}" data-update-url="{{ url('/admin/location-records') }}">
            @csrf
            <input type="hidden" name="_method" value="POST" data-method-input>
            <input type="hidden" name="user_id" data-form-user>
            <div class="locator-form-title"><h3 data-form-title>Add location record</h3><p class="muted">Records are saved as manual entries and added to the employee’s timeline.</p></div>
            <div class="locator-form-grid">
                <label>Employee<select name="user_id_display" required data-form-employee>
                    <option value="">Select employee</option>
                    @foreach ($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }} · {{ $employee->employee_id }}</option>@endforeach
                </select></label>
                <label>Date and recorded time<input name="recorded_at" type="datetime-local" required data-form-recorded></label>
                <label>Location type<select name="location_type" required data-form-location-type>@foreach ($locationTypes as $type)<option>{{ $type }}</option>@endforeach</select></label>
                <label>Location name<input name="location_name" maxlength="255" required data-form-location></label>
                <label>Activity type<select name="activity_type" required data-form-activity-type>@foreach ($activityTypes as $type)<option>{{ $type }}</option>@endforeach</select></label>
                <label>Activity title<input name="activity_title" maxlength="255" required data-form-title-input></label>
                <label>Start time<input name="started_at" type="datetime-local" data-form-start></label>
                <label>End time<input name="ended_at" type="datetime-local" data-form-end></label>
                <label class="locator-span-two">Address<textarea name="address" rows="2" maxlength="1000" data-form-address></textarea></label>
                <label class="locator-span-two">Activity description<textarea name="activity_description" rows="3" maxlength="5000" data-form-description></textarea></label>
                <label>Latitude<input name="latitude" type="number" step="any" min="-90" max="90" data-form-latitude></label>
                <label>Longitude<input name="longitude" type="number" step="any" min="-180" max="180" data-form-longitude></label>
            </div>
            <div class="locator-form-actions"><button class="btn" type="submit" data-save-record>Save record</button><button class="btn light" type="button" data-cancel-edit hidden>Cancel edit</button></div>
        </form>
    </div>
</dialog>
