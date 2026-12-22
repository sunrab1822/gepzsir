<?php

use App\Http\Controllers\Admin\LookupController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CounterReadingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\MachineController;
use App\Http\Controllers\MachineImportController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\PartImportController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PerformanceDueController;
use App\Http\Controllers\PlannedMaintenanceController;
use App\Http\Controllers\SchedulingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UnplannedWorkOrderController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('dashboard');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Gépek - minden bejelentkezett felhasználó
    Route::resource('machines', MachineController::class);
    Route::get('machines/{machine}/worksheet', [MachineController::class, 'worksheet'])->name('machines.worksheet');
    Route::post('machines/{machine}/tasks', [MachineController::class, 'storeTask'])->name('machines.tasks.store');
    Route::put('machines/{machine}/tasks/{task}', [MachineController::class, 'updateTask'])->name('machines.tasks.update');
    Route::delete('machines/{machine}/tasks/{task}', [MachineController::class, 'destroyTask'])->name('machines.tasks.destroy');
    Route::post('machines/{machine}/performance-tasks', [MachineController::class, 'storePerformanceTask'])->name('machines.performance-tasks.store');
    Route::put('machines/{machine}/performance-tasks/{task}', [MachineController::class, 'updatePerformanceTask'])->name('machines.performance-tasks.update');
    Route::delete('machines/{machine}/performance-tasks/{task}', [MachineController::class, 'destroyPerformanceTask'])->name('machines.performance-tasks.destroy');
    Route::post('machines/{machine}/part-requirements', [MachineController::class, 'storePartRequirement'])->name('machines.part-requirements.store');
    Route::delete('machines/{machine}/part-requirements/{requirement}', [MachineController::class, 'destroyPartRequirement'])->name('machines.part-requirements.destroy');
    Route::post('machines-import', [MachineImportController::class, 'store'])->name('machines.import');

    // Tervezett karbantartások áttekintése és elvégzés-rögzítés
    Route::get('planned-maintenance', [PlannedMaintenanceController::class, 'index'])->name('planned-maintenance.index');
    Route::get('planned-maintenance/{scheduleEntry}/complete', [PlannedMaintenanceController::class, 'edit'])->name('planned-maintenance.edit');
    Route::post('planned-maintenance/{scheduleEntry}/complete', [PlannedMaintenanceController::class, 'complete'])->name('planned-maintenance.complete');
    Route::post('planned-maintenance/{scheduleEntry}/reopen', [PlannedMaintenanceController::class, 'reopen'])->name('planned-maintenance.reopen');

    // Eseti javítások
    Route::resource('unplanned-work-orders', UnplannedWorkOrderController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
    Route::post('unplanned-work-orders/{workOrder}/parts', [UnplannedWorkOrderController::class, 'storePart'])->name('unplanned-work-orders.parts.store');

    // Számlálók
    Route::get('counter-readings', [CounterReadingController::class, 'index'])->name('counter-readings.index');
    Route::post('counter-readings', [CounterReadingController::class, 'store'])->name('counter-readings.store');
    Route::get('counter-readings/print', [CounterReadingController::class, 'printSheet'])->name('counter-readings.print');

    // Teljesítményciklus-esedékesség
    Route::get('performance-due', [PerformanceDueController::class, 'index'])->name('performance-due.index');
    Route::post('performance-due/{performanceTask}/schedule', [PerformanceDueController::class, 'schedule'])->name('performance-due.schedule');

    // Vezetői funkciók
    Route::middleware('role:admin|karbantartas-vezeto')->group(function () {
        // Ütemezés
        Route::get('scheduling', [SchedulingController::class, 'index'])->name('scheduling.index');
        Route::post('scheduling/entries', [SchedulingController::class, 'storeEntry'])->name('scheduling.entries.store');
        Route::put('scheduling/entries/{scheduleEntry}', [SchedulingController::class, 'updateEntry'])->name('scheduling.entries.update');
        Route::delete('scheduling/entries/{scheduleEntry}', [SchedulingController::class, 'destroyEntry'])->name('scheduling.entries.destroy');
        Route::post('scheduling/capacity', [SchedulingController::class, 'storeCapacity'])->name('scheduling.capacity.store');
        Route::post('scheduling/auto', [SchedulingController::class, 'autoGenerate'])->name('scheduling.auto');
        Route::get('scheduling/weekly', [SchedulingController::class, 'weekly'])->name('scheduling.weekly');
        Route::put('scheduling/drafts/{scheduleDraft}', [SchedulingController::class, 'updateDraft'])->name('scheduling.drafts.update');
        Route::delete('scheduling/drafts/{scheduleDraft}', [SchedulingController::class, 'destroyDraft'])->name('scheduling.drafts.destroy');
        Route::post('scheduling/transfer', [SchedulingController::class, 'transferDrafts'])->name('scheduling.transfer');

        // Kiértékelések
        Route::get('evaluations', [EvaluationController::class, 'index'])->name('evaluations.index');

        // Raktár
        Route::get('stock', [StockController::class, 'index'])->name('stock.index');
        Route::post('stock/{part}/order', [StockController::class, 'order'])->name('stock.order');
        Route::post('stock/order-requests/{workOrderPart}/toggle', [StockController::class, 'toggleOrderRequest'])->name('stock.order-requests.toggle');
        Route::post('stock/receipts', [StockController::class, 'storeReceipt'])->name('stock.receipts.store');

        // Alkalmazottak, partnerek
        Route::resource('employees', EmployeeController::class);
        Route::resource('partners', PartnerController::class);

        // Beállítások
        Route::get('admin/settings', [LookupController::class, 'index'])->name('admin.settings');
        Route::post('admin/lookups/{type}', [LookupController::class, 'store'])->name('admin.lookups.store');
        Route::put('admin/lookups/{type}/{id}', [LookupController::class, 'update'])->name('admin.lookups.update');
        Route::delete('admin/lookups/{type}/{id}', [LookupController::class, 'destroy'])->name('admin.lookups.destroy');
    });

    // Alkatrészek - minden felhasználó (karbantartó is látja)
    Route::resource('parts', PartController::class);
    Route::post('parts-import', [PartImportController::class, 'store'])->name('parts.import');

    // Felhasználókezelés - csak admin
    Route::middleware('role:admin')->group(function () {
        Route::resource('admin/users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
