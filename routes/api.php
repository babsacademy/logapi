<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EquipmentActionController;
use App\Http\Controllers\Api\V1\EquipementController;
use App\Http\Controllers\Api\V1\MovementController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Web\FailurePhotoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);

        Route::apiResource('equipements', EquipementController::class)->names([
            'index' => 'api.v1.equipements.index',
            'store' => 'api.v1.equipements.store',
            'show' => 'api.v1.equipements.show',
            'update' => 'api.v1.equipements.update',
            'destroy' => 'api.v1.equipements.destroy',
        ]);
        Route::get('mouvements', [MovementController::class, 'index']);
        Route::get('mouvements/{mouvement}/photo', FailurePhotoController::class)->name('api.v1.failures.photo');
        Route::get('equipements/{equipement}/mouvements', [MovementController::class, 'forEquipment']);

        Route::post('equipements/{equipement}/emprunter', [EquipmentActionController::class, 'emprunter']);
        Route::post('equipements/{equipement}/retourner', [EquipmentActionController::class, 'retourner']);
        Route::post('equipements/{equipement}/signaler', [EquipmentActionController::class, 'signaler']);
        Route::post('equipements/{equipement}/maintenance', [EquipmentActionController::class, 'maintenance']);
        Route::post('equipements/{equipement}/remettre-en-service', [EquipmentActionController::class, 'remettreEnService']);
        Route::post('equipements/{equipement}/reformer', [EquipmentActionController::class, 'reformer']);

        Route::get('sync/snapshot', [SyncController::class, 'snapshot']);
        Route::get('sync/pull', [SyncController::class, 'pull']);
        Route::post('sync/push', [SyncController::class, 'push'])->middleware('throttle:60,1');
        Route::post('sync/ack', [SyncController::class, 'ack']);
    });
});
