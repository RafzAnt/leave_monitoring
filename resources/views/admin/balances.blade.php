@extends('layouts.portal')

@section('content')
    <div class="heading">
        <h1>Leave Balances</h1>
        <p>Review and adjust employee leave credits.</p>
    </div>

    <section class="panel">
        <div class="panel-head">
            <h3>Employee Leave Credits <span class="muted">({{ $employees->count() }})</span></h3>
            <div class="employee-directory-actions">
                <input
                    class="table-search"
                    type="search"
                    data-table-search="balances-table"
                    placeholder="Search employees..."
                    aria-label="Search leave balances by employee name or ID"
                >
            </div>
        </div>

        <div class="table-wrap">
            <table id="balances-table">
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Vacation Leave</th>
                        <th>Sick Leave</th>
                        <th>Save</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            <td>
                                <strong>{{ $employee->name }}</strong><br>
                                <span class="muted">{{ $employee->employee_id }}</span>
                            </td>
                            <td colspan="3">
                                <form
                                    class="inline-form"
                                    method="POST"
                                    action="{{ route('admin.balances.update', $employee) }}"
                                >
                                    @csrf
                                    @method('PUT')

                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        name="vacation_balance"
                                        value="{{ $employee->vacation_balance }}"
                                        aria-label="Vacation balance"
                                    >
                                    <input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        name="sick_balance"
                                        value="{{ $employee->sick_balance }}"
                                        aria-label="Sick balance"
                                    >
                                    <button class="btn small">Update</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty">No employee accounts.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="field-help">
            Only Vacation Leave and Sick Leave carry credits, measured in working days. Approved Vacation and Mandatory/Forced Leave deduct from Vacation Leave; approved Sick Leave deducts from Sick Leave. Other leave types do not use credits.
        </p>
    </section>
@endsection
