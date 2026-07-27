<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\EquipementController;
use App\Http\Controllers\Web\EquipmentLabelController;
use App\Http\Controllers\Web\FailurePhotoController;
use App\Http\Controllers\Web\FailureReportController;
use App\Http\Controllers\Web\MouvementController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('connexion', [AuthController::class, 'create'])->name('login');
    Route::post('connexion', [AuthController::class, 'store'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::delete('deconnexion', [AuthController::class, 'destroy'])->name('logout');
    Route::resource('equipements', EquipementController::class)->except('show')->parameters(['equipements' => 'equipement']);
    Route::get('equipements/etiquettes', [EquipmentLabelController::class, 'index'])->name('equipements.labels');
    Route::get('equipements/{equipement}/qr.svg', [EquipmentLabelController::class, 'svg'])->name('equipements.qr');
    Route::get('equipements/{equipement}/etiquette', [EquipmentLabelController::class, 'show'])->name('equipements.label');
    Route::get('equipements/{equipement}', [EquipementController::class, 'show'])->name('equipements.show');
    Route::get('mouvements', [MouvementController::class, 'index'])->name('mouvements.index');
    Route::get('mouvements/nouveau', [MouvementController::class, 'create'])->name('mouvements.create');
    Route::post('mouvements', [MouvementController::class, 'store'])->name('mouvements.store');
    Route::get('signalements/nouveau', [FailureReportController::class, 'create'])->name('failures.create');
    Route::post('signalements', [FailureReportController::class, 'store'])->name('failures.store');
    Route::get('signalements/{mouvement}/photo', FailurePhotoController::class)->name('failures.photo');
    Route::resource('users', UserController::class)->except('show');
});
