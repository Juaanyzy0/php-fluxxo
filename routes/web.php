<?php

use App\Http\Controllers\AuthClienteController;
use App\Http\Controllers\AuthStaffController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReglaPrioridadController;
use App\Http\Controllers\HorarioAtencionController;
use App\Http\Controllers\ServicioController;

// Flujo Cliente Final (Registro automático + OTP SMS simulado)
Route::get('/', [AuthClienteController::class, 'showLogin'])->name('cliente.login');
Route::post('/cliente/solicitar-otp', [AuthClienteController::class, 'solicitarOtp'])->name('cliente.solicitar-otp');
Route::get('/cliente/verificar-otp', [AuthClienteController::class, 'showVerifyOtp'])->name('cliente.verificar-otp');
Route::post('/cliente/verificar-otp', [AuthClienteController::class, 'verifyOtp'])->name('cliente.verificar-otp.post');
Route::post('/cliente/reenviar-otp', [AuthClienteController::class, 'resendOtp'])->name('cliente.reenviar-otp');

// Flujo Staff / Admin (Correo + Contraseña -> OTP vía Mailtrap Sandbox)
Route::get('/staff/login', [AuthStaffController::class, 'showLogin'])->name('staff.login');
Route::post('/staff/login', [AuthStaffController::class, 'login'])->name('staff.login.post');
Route::get('/staff/verificar-otp', [AuthStaffController::class, 'showVerifyOtp'])->name('staff.verificar-otp');
Route::post('/staff/verificar-otp', [AuthStaffController::class, 'verifyOtp'])->name('staff.verificar-otp.post');
Route::post('/staff/reenviar-otp', [AuthStaffController::class, 'resendOtp'])->name('staff.reenviar-otp');

// Dashboard Único Dinámico por Rol y Logout Unificado
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::post('/logout', [DashboardController::class, 'logout'])->name('logout');


Route::middleware('role:Administrador,Moderador')->prefix('servicios')->name('servicios.')->group(function () {
        Route::get('/', [ServicioController::class, 'index'])->name('index');
        Route::get('/crear', [ServicioController::class, 'create'])->name('create');
        Route::post('/', [ServicioController::class, 'store'])->name('store');
        Route::get('/{servicio}/editar', [ServicioController::class, 'edit'])->name('edit');
        Route::put('/{servicio}', [ServicioController::class, 'update'])->name('update');
        Route::patch('/{servicio}/estado', [ServicioController::class, 'updateEstado'])->name('estado');
    });


    Route::middleware('role:Administrador,Moderador')
    ->prefix('servicios/{servicio}/horarios')
    ->name('horarios.')
    ->whereNumber(['servicio', 'horario'])
    ->group(function () {
        Route::get('/', [HorarioAtencionController::class, 'index'])->name('index');
        Route::get('/crear', [HorarioAtencionController::class, 'create'])->name('create');
        Route::post('/', [HorarioAtencionController::class, 'store'])->name('store');
        Route::get('/{horario}/editar', [HorarioAtencionController::class, 'edit'])->name('edit');
        Route::put('/{horario}', [HorarioAtencionController::class, 'update'])->name('update');
        Route::delete('/{horario}', [HorarioAtencionController::class, 'destroy'])->name('destroy');
    });


    Route::middleware('role:Administrador,Moderador')
    ->prefix('reglas-prioridad')
    ->name('reglas-prioridad.')
    ->whereNumber('regla')
    ->group(function () {
        Route::get('/', [ReglaPrioridadController::class, 'index'])->name('index');
        Route::get('/crear', [ReglaPrioridadController::class, 'create'])->name('create');
        Route::post('/', [ReglaPrioridadController::class, 'store'])->name('store');
        Route::get('/{regla}/editar', [ReglaPrioridadController::class, 'edit'])->name('edit');
        Route::put('/{regla}', [ReglaPrioridadController::class, 'update'])->name('update');
    });
