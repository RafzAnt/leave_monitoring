<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmployeeLocationRecordController;
use App\Http\Controllers\LeaveApplicationPdfController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::get('/sign-in', [AuthController::class, 'redirectToLogin'])->name('login.redirect');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:60,1')->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'role:employee'])->prefix('employee')->name('employee.')->group(function () {
    Route::post('/location-records', [EmployeeLocationRecordController::class, 'storeForEmployee'])->name('location-records.store');
    Route::get('/applications/{leaveRequest}/pdf', LeaveApplicationPdfController::class)->name('applications.download');
    Route::get('/{page?}', [PortalController::class, 'page'])->name('page');
    Route::post('/applications', [PortalController::class, 'apply'])->name('apply');
    Route::put('/profile', [PortalController::class, 'updateProfile'])->name('profile.update');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/location-records/export', [EmployeeLocationRecordController::class, 'export'])->name('location-records.export');
    Route::post('/location-records', [EmployeeLocationRecordController::class, 'store'])->name('location-records.store');
    Route::put('/location-records/{locationRecord}', [EmployeeLocationRecordController::class, 'update'])->name('location-records.update');
    Route::delete('/location-records/{locationRecord}', [EmployeeLocationRecordController::class, 'destroy'])->name('location-records.destroy');
    Route::get('/{page?}', [PortalController::class, 'page'])->name('page');
    Route::post('/employees', [PortalController::class, 'saveEmployee'])->name('employees.store');
    Route::put('/employees/{user}', [PortalController::class, 'updateEmployee'])->name('employees.update');
    Route::get('/accounts/{user}/password', [PortalController::class, 'showAccountPassword'])->name('accounts.password.show');
    Route::put('/accounts/{user}/password', [PortalController::class, 'resetAccountPassword'])->name('accounts.password');
    Route::patch('/employees/{user}/status', [PortalController::class, 'setEmployeeStatus'])->name('employees.status');
    Route::put('/employees/{user}/balances', [PortalController::class, 'updateBalance'])->name('balances.update');
    Route::get('/applications/{leaveRequest}', [PortalController::class, 'showApplicationForm'])->name('applications.show');
    Route::patch('/applications/{leaveRequest}', [PortalController::class, 'decide'])->name('applications.decide');
    Route::post('/holidays', [PortalController::class, 'saveHoliday'])->name('holidays.store');
    Route::delete('/holidays/{holiday}', [PortalController::class, 'deleteHoliday'])->name('holidays.destroy');
});
