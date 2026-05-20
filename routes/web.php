<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\VendorManagementController;
use Illuminate\Support\Facades\Route;

// Ruta raíz redirige al login
Route::get('/', function () {
    return redirect()->route('admin.login');
});

// Rutas de autenticación del panel de administración
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.post');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

// Dashboard protegido
Route::get('/admin/dashboard', [AdminAuthController::class, 'dashboard'])->name('admin.dashboard');

// Gestión de solicitudes de vendedores
Route::get('/admin/vendor-requests', [VendorManagementController::class, 'index'])->name('admin.vendor-requests');
Route::post('/admin/vendor-requests/{id}/approve', [VendorManagementController::class, 'approve'])->name('admin.vendor-requests.approve');
Route::post('/admin/vendor-requests/{id}/reject', [VendorManagementController::class, 'reject'])->name('admin.vendor-requests.reject');