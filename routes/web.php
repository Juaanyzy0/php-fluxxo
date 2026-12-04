<?php

use App\Http\Controllers\AuditoriaController;
use App\Http\Controllers\AuthClienteController;
use App\Http\Controllers\AuthStaffController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Estructura\DependenciaController;
use App\Http\Controllers\Estructura\OrganizacionController;
use App\Http\Controllers\Estructura\TaquillaController;
use App\Http\Controllers\Estructura\UsuarioStaffController;
use App\Http\Controllers\OperadorTurnoController;
use App\Http\Controllers\PantallaPublicaController;
use App\Http\Controllers\RehabilitacionClienteController;
use App\Http\Controllers\TurnoClienteController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ReglaPrioridadController;
use App\Http\Controllers\HorarioAtencionController;
use App\Http\Controllers\ServicioController;

// Pantalla Pública de Turnos en Tiempo Real (Sin login — TV / Recepción)
Route::get('/pantalla', [PantallaPublicaController::class, 'index'])->name('pantalla.publica');
Route::get('/pantalla/estado', [PantallaPublicaController::class, 'estado'])->name('pantalla.estado');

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

// Módulo 1: Portal del Cliente (Turnos, Check-In, Cancelación, Perfil y Polling)
Route::middleware('auth:cliente')->group(function (): void {
    Route::get('/cliente/servicios/{servicio}/horarios-disponibles', [TurnoClienteController::class, 'horariosDisponibles'])
        ->name('cliente.servicios.horarios-disponibles');
    Route::post('/cliente/turnos', [TurnoClienteController::class, 'store'])->name('cliente.turnos.store');
    Route::post('/cliente/turnos/{turno}/checkin', [TurnoClienteController::class, 'checkin'])->name('cliente.turnos.checkin');
    Route::post('/cliente/turnos/{turno}/cancelar', [TurnoClienteController::class, 'cancelar'])->name('cliente.turnos.cancelar');
    Route::get('/cliente/turno-activo/estado', [TurnoClienteController::class, 'estadoActivo'])->name('cliente.turnos.estado');
    Route::put('/cliente/perfil', [TurnoClienteController::class, 'actualizarPerfil'])->name('cliente.perfil.update');
});

// Módulo 2: Consola del Operador, Recepción Walk-In y Validación QR/Token
Route::middleware('role:Operador,Moderador,Administrador')->group(function (): void {
    Route::post('/operador/taquilla/asignar', [OperadorTurnoController::class, 'asignarTaquilla'])->name('operador.taquilla.asignar');
    Route::post('/operador/taquilla/liberar', [OperadorTurnoController::class, 'liberarTaquilla'])->name('operador.taquilla.liberar');
    Route::post('/operador/turnos/llamar-siguiente', [OperadorTurnoController::class, 'llamarSiguiente'])->name('operador.turnos.llamar-siguiente');
    Route::post('/operador/turnos/{turno}/iniciar', [OperadorTurnoController::class, 'iniciarAtencion'])->name('operador.turnos.iniciar');
    Route::post('/operador/turnos/{turno}/finalizar', [OperadorTurnoController::class, 'finalizarAtencion'])->name('operador.turnos.finalizar');
    Route::post('/operador/turnos/{turno}/ausente', [OperadorTurnoController::class, 'marcarAusente'])->name('operador.turnos.ausente');
    Route::post('/operador/turnos/walk-in', [OperadorTurnoController::class, 'registrarWalkIn'])->name('operador.turnos.walk-in');
    Route::post('/operador/turnos/validar-checkin', [OperadorTurnoController::class, 'validarCheckin'])->name('operador.turnos.validar-checkin');
    Route::get('/operador/cola/estado', [OperadorTurnoController::class, 'estadoCola'])->name('operador.cola.estado');
});

// Módulo 3: Rehabilitación de Clientes Penalizados y Auditoría (Moderador y Administrador)
Route::middleware('role:Moderador,Administrador')->group(function (): void {
    Route::post('/staff/clientes/{cliente}/rehabilitar', [RehabilitacionClienteController::class, 'rehabilitar'])->name('staff.clientes.rehabilitar');
    Route::get('/auditoria', [AuditoriaController::class, 'index'])->name('auditoria.index');
});

// Módulo 2.3: Estructura Organizacional (Solo Administrador)
Route::middleware('role:Administrador')
    ->prefix('estructura')
    ->name('estructura.')
    ->group(function (): void {
        Route::get('/organizacion', [OrganizacionController::class, 'edit'])->name('organizacion.edit');
        Route::put('/organizacion', [OrganizacionController::class, 'update'])->name('organizacion.update');

        Route::get('/dependencias', [DependenciaController::class, 'index'])->name('dependencias.index');
        Route::get('/dependencias/crear', [DependenciaController::class, 'create'])->name('dependencias.create');
        Route::post('/dependencias', [DependenciaController::class, 'store'])->name('dependencias.store');
        Route::get('/dependencias/{dependencia}/editar', [DependenciaController::class, 'edit'])->name('dependencias.edit');
        Route::put('/dependencias/{dependencia}', [DependenciaController::class, 'update'])->name('dependencias.update');
        Route::patch('/dependencias/{dependencia}/estado', [DependenciaController::class, 'cambiarEstado'])->name('dependencias.estado');

        Route::get('/taquillas', [TaquillaController::class, 'index'])->name('taquillas.index');
        Route::get('/taquillas/crear', [TaquillaController::class, 'create'])->name('taquillas.create');
        Route::post('/taquillas', [TaquillaController::class, 'store'])->name('taquillas.store');
        Route::get('/taquillas/{taquilla}/editar', [TaquillaController::class, 'edit'])->name('taquillas.edit');
        Route::put('/taquillas/{taquilla}', [TaquillaController::class, 'update'])->name('taquillas.update');
        Route::patch('/taquillas/{taquilla}/estado', [TaquillaController::class, 'cambiarEstado'])->name('taquillas.estado');

        Route::get('/staff', [UsuarioStaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/crear', [UsuarioStaffController::class, 'create'])->name('staff.create');
        Route::post('/staff', [UsuarioStaffController::class, 'store'])->name('staff.store');
        Route::get('/staff/{usuarioStaff}/editar', [UsuarioStaffController::class, 'edit'])->whereNumber('usuarioStaff')->name('staff.edit');
        Route::put('/staff/{usuarioStaff}', [UsuarioStaffController::class, 'update'])->whereNumber('usuarioStaff')->name('staff.update');
        Route::patch('/staff/{usuarioStaff}/estado', [UsuarioStaffController::class, 'cambiarEstado'])->whereNumber('usuarioStaff')->name('staff.estado');
    });
