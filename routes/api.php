<?php

use App\Http\Controllers\Api\VendorRequestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Rutas API para la aplicación Flutter
|
*/

// Endpoint para que Flutter envíe solicitudes de vendedores
Route::post('/vendor-requests', [VendorRequestController::class, 'store']);

// Endpoint para consultar estado de solicitud (opcional)
Route::get('/vendor-requests/{id}/status', [VendorRequestController::class, 'checkStatus']);
