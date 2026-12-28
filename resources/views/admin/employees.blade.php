@extends('layouts.portal')

@section('content')
    <div class="employees-page">
        <div class="heading">
            <h1>Employee Management</h1>
            <p>Add employees, update their details, or remove them from the active attendance roster. Saved attendance stays on record.</p>
        </div>

        <section class="panel">
            <div class="panel-head">
                <h3>Employee Directory <span class="muted">({{ $employees->count() }})</span></h3>
                <div class="employee-directory-actions">
                    <input
                        class="table-search"
                        data-table-search="employees-table"
                        placeholder="Search employees..."
                    >
                    <a class="btn" href="{{ route('admin.page', ['page' => 'accounts']) }}">＋ Add employee</a>
                </div>
            </div>

            <div class="table-wrap">
                <table id="employees-table">
                    <thead>
                        <tr>
                            <th>Employee ID</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Office / Position</th>
                            <th>Access</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employees as $employee)
                            <tr>
                                <td>{{ $employee->employee_id ?? '—' }}</td>
                                <td>{{ $employee->name }}</td>
                                <td>{{ $employee->username ?? $employee->email }}</td>
                                <td>
                                    {{ $employee->office }}<br>
                                    <span class="muted">{{ $employee->position }}</span>
                                </td>
                                <td>
                                    <span class="status {{ $employee->active ? 'Approved' : 'Rejected' }}">
                                        {{ $employee->active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td>
                                    <button class="btn small light" type="button" aria-haspopup="dialog" data-dialog-open="edit-employee-{{ $employee->id }}">Edit</button>
                                    <dialog
                                        class="employee-edit-dialog"
                                        id="edit-employee-{{ $employee->id }}"
                                        aria-labelledby="edit-employee-{{ $employee->id }}-title"
                                        data-row-dialog
                                    >
                                        <form class="employee-edit-form" method="POST" action="{{ route('admin.employees.update', $employee) }}">
                                            @csrf
                                            @method('PUT')
                                            <div class="employee-edit-dialog-head">
                                                <h3 id="edit-employee-{{ $employee->id }}-title">Edit {{ $employee->name }}</h3>
                                                <button class="employee-edit-dialog-close" type="button" aria-label="Close" data-dialog-close>&times;</button>
                                            </div>
                                            @php($employeeNameParts = $employee->leaveFormNameParts())
                                            <label>First Name<input name="first_name" value="{{ $employeeNameParts['first'] }}" maxlength="80" required></label>
                                            <label>Middle Name <span class="field-optional">(optional)</span><input name="middle_name" value="{{ $employeeNameParts['middle'] }}" maxlength="80"></label>
                                            <label>Last Name<input name="last_name" value="{{ $employeeNameParts['last'] }}" maxlength="80" required></label>
                                            <label>Employee ID<input name="employee_id" value="{{ $employee->employee_id }}" required></label>
                                            <label>Office<input name="office" value="{{ $employee->office }}" required></label>
                                            <label>Position<input name="position" value="{{ $employee->position }}" required></label>
                                            <div class="employee-edit-dialog-actions">
                                                <button class="btn light" type="button" data-dialog-close>Cancel</button>
                                                <button class="btn" type="submit">Save details</button>
                                            </div>
                                        </form>
                                    </dialog>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.employees.status', $employee) }}"
                                        data-confirm="{{ $employee->active ? 'Remove this employee from the active attendance roster?' : 'Restore this employee to the active attendance roster?' }}"
                                    >
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn small {{ $employee->active ? 'danger' : 'light' }}">
                                            {{ $employee->active ? 'Remove' : 'Restore' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty">No employee accounts.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

@endsection
