<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Dashboard\AuthController;
use App\Http\Controllers\Dashboard\HomeController;
use App\Http\Controllers\Dashboard\AccountController;
use App\Http\Controllers\Dashboard\FormFieldController;
use App\Http\Controllers\Dashboard\FormTypeController;
use App\Http\Controllers\Dashboard\AiModelConfigController;
use App\Http\Controllers\Dashboard\BiometricLogController;

// Auth
Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login']);
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [HomeController::class, 'index'])->name('home');

        // Accounts
        Route::get('accounts/datatable', [AccountController::class, 'datatable'])->name('accounts.datatable');
        Route::resource('accounts', AccountController::class);
        Route::get('accounts/export/{format}', [AccountController::class, 'export'])->name('accounts.export');

        // Form Fields
        Route::get('form-fields/datatable', [FormFieldController::class, 'datatable'])->name('form-fields.datatable');
        Route::resource('form-fields', FormFieldController::class);
        Route::post('form-fields/{formField}/toggle', [FormFieldController::class, 'toggleStatus'])->name('form-fields.toggle');
        Route::get('form-fields/export/{format}', [FormFieldController::class, 'export'])->name('form-fields.export');

        //Form Types
        Route::get('form-types/datatable', [FormTypeController::class, 'datatable'])->name('form-types.datatable');
        Route::resource('form-types', FormTypeController::class);
        Route::post('form-types/{formType}/toggle', [FormTypeController::class, 'toggleStatus'])->name('form-types.toggle');
        Route::get('form-types/export/{format}', [FormTypeController::class, 'export'])->name('form-types.export');

        //ai model
        Route::resource('ai-models', AiModelConfigController::class)
            ->parameters(['ai-models' => 'aiModel'])
            ->except(['show']);

        // Biometric security logs
        Route::get('biometric-logs', [BiometricLogController::class, 'index'])
            ->name('biometric-logs.index');

    });
});
