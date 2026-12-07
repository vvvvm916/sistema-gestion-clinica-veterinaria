<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\ClienteMascotaController;
use App\Http\Controllers\ComprobanteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoriaClinicaController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('guest')
    ->name('login.submit');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->group(function (): void {
    Route::middleware('rol:administrador')->group(function (): void {
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::put('/usuarios/{user}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::patch('/usuarios/{user}/estado', [UsuarioController::class, 'toggleActive'])->name('usuarios.estado');
    });

    Route::middleware('rol:recepcionista,administrador')->group(function (): void {
        Route::get('/clientes', [ClienteMascotaController::class, 'index'])->name('clientes.index');
        Route::post('/clientes/duenos', [ClienteMascotaController::class, 'storeDueno'])->name('duenos.store');
        Route::put('/clientes/duenos/{dueno}', [ClienteMascotaController::class, 'updateDueno'])->name('duenos.update');
        Route::post('/clientes/mascotas', [ClienteMascotaController::class, 'storeMascota'])->name('mascotas.store');
        Route::put('/clientes/mascotas/{mascota}', [ClienteMascotaController::class, 'updateMascota'])->name('mascotas.update');
        Route::delete('/clientes/duenos/{dueno}', [ClienteMascotaController::class, 'destroyDueno'])
            ->middleware('rol:administrador')
            ->name('duenos.destroy');
        Route::delete('/clientes/mascotas/{mascota}', [ClienteMascotaController::class, 'destroyMascota'])
            ->middleware('rol:administrador')
            ->name('mascotas.destroy');

        Route::get('/citas', [CitaController::class, 'index'])->name('citas.index');
        Route::post('/citas', [CitaController::class, 'store'])->name('citas.store');
        Route::put('/citas/{cita}', [CitaController::class, 'update'])->name('citas.update');
        Route::patch('/citas/{cita}/estado', [CitaController::class, 'updateEstado'])->name('citas.estado');
    });
});

Route::middleware(['auth', 'rol:administrador,veterinario'])->group(function (): void {
    Route::get('/historias', [HistoriaClinicaController::class, 'index'])->name('historias.index');
});

Route::middleware(['auth', 'rol:veterinario'])->group(function (): void {
    Route::post('/historias', [HistoriaClinicaController::class, 'store'])->name('historias.store');
});

Route::middleware(['auth', 'rol:administrador,veterinario'])->group(function (): void {
    Route::put('/historias/{historia}', [HistoriaClinicaController::class, 'update'])->name('historias.update');
});

Route::middleware(['auth', 'rol:administrador'])->group(function (): void {
    Route::delete('/historias/{historia}', [HistoriaClinicaController::class, 'destroy'])->name('historias.destroy');
});

Route::middleware(['auth', 'rol:administrador,veterinario,recepcionista'])->group(function (): void {
    Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario.index');
});

Route::middleware(['auth', 'rol:administrador,veterinario'])->group(function (): void {
    Route::post('/inventario/productos', [InventarioController::class, 'store'])->name('inventario.store');
    Route::put('/inventario/productos/{producto}', [InventarioController::class, 'update'])->name('inventario.update');
    Route::patch('/inventario/productos/{producto}/stock', [InventarioController::class, 'adjustStock'])->name('inventario.stock');
});

Route::middleware(['auth', 'rol:administrador,recepcionista'])->group(function (): void {
    Route::get('/comprobantes', [ComprobanteController::class, 'index'])->name('comprobantes.index');
    Route::post('/comprobantes', [ComprobanteController::class, 'store'])->name('comprobantes.store');
    Route::post('/comprobantes/{comprobante}/abonos', [ComprobanteController::class, 'abonar'])->name('comprobantes.abonar');
    Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
    Route::post('/reportes/pdf', [ReporteController::class, 'pdf'])->name('reportes.pdf');
});
