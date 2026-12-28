@php
    $searchableEmployees = $employees->map(fn ($employee) => [
        'id' => $employee->id,
        'name' => $employee->name,
        'employee_id' => $employee->employee_id,
        'office' => $employee->office,
        'position' => $employee->position,
        'photo_url' => $employee->profile_photo_path ? asset('storage/'.$employee->profile_photo_path) : null,
    ])->values();
@endphp

<section class="panel locator-search-panel">
    <label for="locator-employee-search">Search an employee</label>
    <div class="locator-search-wrap">
        <input id="locator-employee-search" type="search" list="locator-employee-options" placeholder="Type a name or employee ID" autocomplete="off" data-locator-search>
        <button class="locator-search-clear" type="button" aria-label="Clear employee search" data-clear-search>×</button>
        <div class="locator-suggestions" role="listbox" hidden data-locator-suggestions></div>
        <datalist id="locator-employee-options">
            @foreach ($searchableEmployees as $employee)
                <option value="{{ $employee['name'] }}" label="{{ $employee['employee_id'] }} · {{ $employee['position'] }} · {{ $employee['office'] }}"></option>
            @endforeach
        </datalist>
    </div>
    <small>{{ $searchHelp }}</small>
</section>

<script type="application/json" data-locator-employees>{!! json_encode($searchableEmployees, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
