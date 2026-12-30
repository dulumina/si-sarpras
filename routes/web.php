<?php

use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Sarpras\ApprovalFlowController;
use App\Http\Controllers\Sarpras\AssetController;
use App\Http\Controllers\Sarpras\AuditLogController;
use App\Http\Controllers\Sarpras\CategoryController;
use App\Http\Controllers\Sarpras\DisposalController;
use App\Http\Controllers\Sarpras\LoanRequestController;
use App\Http\Controllers\Sarpras\MaintenanceReportController;
use App\Http\Controllers\Sarpras\MaintenanceScheduleController;
use App\Http\Controllers\Sarpras\ProcurementController;
use App\Http\Controllers\Sarpras\ReportController;
use App\Http\Controllers\Sarpras\StudentController;
use App\Http\Controllers\Sarpras\UnitController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::inertia('readme', 'readme')->name('readme');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Notifications
    Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::post('notifications/{id}/mark-read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::delete('notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    // Sarpras: asset categories
    Route::controller(CategoryController::class)->group(function () {
        Route::get('categories', 'index')->name('categories.index')->middleware('can:category.view');
        Route::get('categories/create', 'create')->name('categories.create')->middleware('can:category.create');
        Route::post('categories', 'store')->name('categories.store')->middleware('can:category.create');
        Route::get('categories/{category}/edit', 'edit')->name('categories.edit')->middleware('can:category.edit');
        Route::put('categories/{category}', 'update')->name('categories.update')->middleware('can:category.edit');
        Route::delete('categories/{category}', 'destroy')->name('categories.destroy')->middleware('can:category.delete');
    });

    // Sarpras: units
    Route::controller(UnitController::class)->group(function () {
        Route::get('units', 'index')->name('units.index')->middleware('can:unit.view');
        Route::get('units/create', 'create')->name('units.create')->middleware('can:unit.create');
        Route::post('units', 'store')->name('units.store')->middleware('can:unit.create');
        Route::get('units/{unit}/edit', 'edit')->name('units.edit')->middleware('can:unit.edit');
        Route::put('units/{unit}', 'update')->name('units.update')->middleware('can:unit.edit');
        Route::delete('units/{unit}', 'destroy')->name('units.destroy')->middleware('can:unit.delete');
    });

    // Sarpras: assets
    Route::controller(AssetController::class)->group(function () {
        Route::get('assets', 'index')->name('assets.index')->middleware('can:asset.view');
        Route::get('assets/scan/{code}', 'scan')->name('assets.scan')->middleware('can:asset.view');
        Route::get('assets/import/template', 'template')->name('assets.template')->middleware('can:asset.create');
        Route::post('assets/import', 'import')->name('assets.import')->middleware('can:asset.create');
        Route::get('assets/create', 'create')->name('assets.create')->middleware('can:asset.create');
        Route::post('assets', 'store')->name('assets.store')->middleware('can:asset.create');
        Route::get('assets/{asset}', 'show')->name('assets.show')->middleware('can:asset.view');
        Route::get('assets/{asset}/edit', 'edit')->name('assets.edit')->middleware('can:asset.edit');
        Route::put('assets/{asset}', 'update')->name('assets.update')->middleware('can:asset.edit');
        Route::delete('assets/{asset}', 'destroy')->name('assets.destroy')->middleware('can:asset.delete');
        Route::post('assets/{asset}/images', 'storeImage')->name('assets.images.store')->middleware('can:asset.edit');
        Route::delete('assets/{asset}/images/{imageId}', 'destroyImage')->name('assets.images.destroy')->middleware('can:asset.edit');
        Route::get('assets/{asset}/images/{imageId}/file', 'imageFile')->name('assets.images.file')->middleware('can:asset.view');
    });

    // Sarpras: students
    Route::controller(StudentController::class)->group(function () {
        Route::get('students', 'index')->name('students.index')->middleware('can:student.view');
        Route::get('students/create', 'create')->name('students.create')->middleware('can:student.create');
        Route::post('students', 'store')->name('students.store')->middleware('can:student.create');
        Route::get('students/import', 'importForm')->name('students.import.form')->middleware('can:student.create');
        Route::post('students/import', 'importCsv')->name('students.import')->middleware('can:student.create');
        Route::get('students/template', 'template')->name('students.template')->middleware('can:student.create');
        Route::get('students/{student}/edit', 'edit')->name('students.edit')->middleware('can:student.edit');
        Route::put('students/{student}', 'update')->name('students.update')->middleware('can:student.edit');
        Route::post('students/{student}/reset-password', 'resetAccountPassword')->name('students.reset-password')->middleware('can:student.edit');
        Route::post('students/{student}/toggle-account', 'toggleAccount')->name('students.toggle-account')->middleware('can:student.edit');
        Route::delete('students/{student}', 'destroy')->name('students.destroy')->middleware('can:student.delete');
    });

    // Sarpras: loan requests
    Route::controller(LoanRequestController::class)->group(function () {
        Route::get('loans', 'index')->name('loans.index')->middleware('can:loan.view');
        Route::get('loans/create', 'create')->name('loans.create')->middleware('can:loan.create');
        Route::post('loans', 'store')->name('loans.store')->middleware('can:loan.create');
        Route::get('loans/{loanRequest}', 'show')->name('loans.show')->middleware('can:loan.view');
        Route::post('loans/{loanRequest}/approve', 'approve')->name('loans.approve')->middleware('can:loan.approve');
        Route::post('loans/{loanRequest}/reject', 'reject')->name('loans.reject')->middleware('can:loan.approve');
        Route::post('loans/{loanRequest}/handover', 'handover')->name('loans.handover')->middleware('can:loan.approve');
        Route::post('loans/{loanRequest}/return', 'returnLoan')->name('loans.return')->middleware('can:loan.approve');
        Route::post('loans/{loanRequest}/cancel', 'cancel')->name('loans.cancel');
    });

    // Sarpras: procurement requests
    Route::controller(ProcurementController::class)->group(function () {
        Route::get('procurements', 'index')->name('procurements.index')->middleware('can:procurement.view');
        Route::get('procurements/create', 'create')->name('procurements.create')->middleware('can:procurement.create');
        Route::post('procurements', 'store')->name('procurements.store')->middleware('can:procurement.create');
        Route::get('procurements/{procurement}', 'show')->name('procurements.show')->middleware('can:procurement.view');
        Route::post('procurements/{procurement}/approve', 'approve')->name('procurements.approve')->middleware('can:procurement.approve');
        Route::post('procurements/{procurement}/reject', 'reject')->name('procurements.reject')->middleware('can:procurement.approve');
        Route::post('procurements/{procurement}/receive', 'receive')->name('procurements.receive')->middleware('can:procurement.receive');
    });

    // Sarpras: asset disposals
    Route::controller(DisposalController::class)->group(function () {
        Route::get('disposals', 'index')->name('disposals.index')->middleware('can:disposal.view');
        Route::get('disposals/create', 'create')->name('disposals.create')->middleware('can:disposal.create');
        Route::post('disposals', 'store')->name('disposals.store')->middleware('can:disposal.create');
        Route::get('disposals/{disposal}', 'show')->name('disposals.show')->middleware('can:disposal.view');
        Route::get('disposals/{disposal}/attachment/{type}', 'attachment')->name('disposals.attachment')->middleware('can:disposal.view');
        Route::post('disposals/{disposal}/approve', 'approve')->name('disposals.approve')->middleware('can:disposal.approve');
        Route::post('disposals/{disposal}/reject', 'reject')->name('disposals.reject')->middleware('can:disposal.approve');
        Route::post('disposals/{disposal}/complete', 'complete')->name('disposals.complete')->middleware('can:disposal.complete');
    });

    // Sarpras: loan approval flow configuration
    Route::controller(ApprovalFlowController::class)->group(function () {
        Route::get('approval-flow', 'edit')->name('approval_flow.edit')->middleware('role:super-admin');
        Route::put('approval-flow', 'update')->name('approval_flow.update')->middleware('role:super-admin');
    });

    // Sarpras: damage reports
    Route::controller(MaintenanceReportController::class)->group(function () {
        Route::get('maintenance-reports', 'index')->name('maintenance-reports.index')->middleware('can:maintenance-report.view');
        Route::get('maintenance-reports/create', 'create')->name('maintenance-reports.create')->middleware('can:maintenance-report.create');
        Route::post('maintenance-reports', 'store')->name('maintenance-reports.store')->middleware('can:maintenance-report.create');
        Route::get('maintenance-reports/{maintenanceReport}', 'show')->name('maintenance-reports.show')->middleware('can:maintenance-report.view');
        Route::get('maintenance-reports/{maintenanceReport}/photo', 'photo')->name('maintenance-reports.photo')->middleware('can:maintenance-report.view');
        Route::patch('maintenance-reports/{maintenanceReport}/assign', 'assign')->name('maintenance-reports.assign')->middleware('can:maintenance-report.assign');
        Route::patch('maintenance-reports/{maintenanceReport}/start', 'start')->name('maintenance-reports.start')->middleware('can:maintenance-report.process');
        Route::patch('maintenance-reports/{maintenanceReport}/complete', 'complete')->name('maintenance-reports.complete')->middleware('can:maintenance-report.process');
        Route::patch('maintenance-reports/{maintenanceReport}/cancel', 'cancel')->name('maintenance-reports.cancel')->middleware('can:maintenance-report.cancel');
    });

    // Sarpras: maintenance schedules
    Route::controller(MaintenanceScheduleController::class)->group(function () {
        Route::get('maintenance-schedules', 'index')->name('maintenance-schedules.index')->middleware('can:maintenance-schedule.view');
        Route::get('maintenance-schedules/create', 'create')->name('maintenance-schedules.create')->middleware('can:maintenance-schedule.create');
        Route::post('maintenance-schedules', 'store')->name('maintenance-schedules.store')->middleware('can:maintenance-schedule.create');
        Route::get('maintenance-schedules/{maintenanceSchedule}/edit', 'edit')->name('maintenance-schedules.edit')->middleware('can:maintenance-schedule.edit');
        Route::put('maintenance-schedules/{maintenanceSchedule}', 'update')->name('maintenance-schedules.update')->middleware('can:maintenance-schedule.edit');
        Route::delete('maintenance-schedules/{maintenanceSchedule}', 'destroy')->name('maintenance-schedules.destroy')->middleware('can:maintenance-schedule.delete');
        Route::patch('maintenance-schedules/{maintenanceSchedule}/complete', 'complete')->name('maintenance-schedules.complete')->middleware('can:maintenance-schedule.execute');
    });

    // Sarpras: reports
    Route::controller(ReportController::class)->group(function () {
        Route::get('reports/loans', 'loans')->name('reports.loans')->middleware('can:report.view');
        Route::get('reports/maintenance', 'maintenance')->name('reports.maintenance')->middleware('can:report.view');
        Route::get('reports/asset-governance', 'governance')->name('reports.governance')->middleware('can:report.view');
        Route::get('reports/assets', 'assets')->name('reports.assets')->middleware('can:report.view');
    });

    // Sarpras: read-only audit trail
    Route::get('audit-logs', [AuditLogController::class, 'index'])
        ->name('audit-logs.index')
        ->middleware('can:audit-log.view');
});

Route::middleware(['auth', 'verified', 'role:super-admin|admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('users', UserController::class);
    });

Route::middleware(['auth', 'verified', 'role:super-admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('roles', RoleController::class);
        Route::get('permissions/scan', [PermissionController::class, 'scan'])->name('permissions.scan');
        Route::post('permissions/bulk', [PermissionController::class, 'storeBulk'])->name('permissions.store-bulk');
        Route::resource('permissions', PermissionController::class);
    });

require __DIR__.'/settings.php';
