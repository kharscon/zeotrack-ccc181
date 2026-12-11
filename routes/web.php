<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserRoleController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ZeoliteModuleController;
use App\Http\Controllers\CalibrationController;

Route::get('/', function () { return redirect()->route('login'); });
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/simulation/start', [SimulationController::class, 'start'])->name('simulation.start');
    Route::post('/simulation/stop', [SimulationController::class, 'stop'])->name('simulation.stop');
    Route::get('/simulation/status', [SimulationController::class, 'status'])->name('simulation.status');
    Route::get('/simulation/modules', [SimulationController::class, 'modules'])->name('simulation.modules');
    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
    Route::get('/history/export', [HistoryController::class, 'export'])->name('history.export');
    Route::resource('modules', ZeoliteModuleController::class)->only(['index']);
    Route::resource('modules', ZeoliteModuleController::class)->only(['store', 'update', 'destroy'])->middleware('can:manage-system');
    Route::get('/calibration', [CalibrationController::class, 'index'])->name('calibration.index');
    Route::put('/calibration', [CalibrationController::class, 'update'])->middleware('can:manage-system')->name('calibration.update');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->middleware('can:manage-system')->name('activity.index');
    Route::get('/users', [UserRoleController::class, 'index'])->middleware('can:manage-system')->name('users.index');
    Route::patch('/users/{user}', [UserRoleController::class, 'update'])->middleware('can:manage-system')->name('users.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
require __DIR__.'/auth.php';
