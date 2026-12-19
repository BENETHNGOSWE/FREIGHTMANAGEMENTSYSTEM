<?php
use Illuminate\Support\Facades\Route;

Route::prefix('/')
    ->middleware('auth')
    ->group(function () {

        // The sales manager holds the full client list and hands clients out to his
        // salespeople. Behind the 'SalesManager' middleware in RouteServiceProvider.
        Route::get('sales/clients/assign', [App\Http\Controllers\Sales\ClientAssignmentController::class, 'index'])
            ->name('sales.clients.assign');

        Route::post('sales/clients/assign', [App\Http\Controllers\Sales\ClientAssignmentController::class, 'store'])
            ->name('sales.clients.assign.store');

        // KPI report: monthly performance per salesperson, screen + Excel.
        Route::get('sales/kpi', [App\Http\Controllers\Sales\KpiReportController::class, 'index'])
            ->name('sales.kpi.index');

        Route::get('sales/kpi/export', [App\Http\Controllers\Sales\KpiReportController::class, 'export'])
            ->name('sales.kpi.export');

    });
