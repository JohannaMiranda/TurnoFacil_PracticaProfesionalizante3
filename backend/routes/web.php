<?php

use App\Http\Controllers\AdminTurnoController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ClientaController;
use App\Http\Controllers\ComboController;
use App\Http\Controllers\ConversacionController;
use App\Http\Controllers\DisponibilidadController;
use App\Http\Controllers\FechaSimuladaController;
use App\Http\Controllers\HorarioDisponibleController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\MensajeController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\ProfesionalAgendaController;
use App\Http\Controllers\ProfesionalController;
use App\Http\Controllers\ProfesionalPerfilController;
use App\Http\Controllers\ProfesionalTurnoController;
use App\Http\Controllers\ResumenController;
use App\Http\Controllers\ServicioController;
use App\Http\Controllers\TurnoController;
use Illuminate\Support\Facades\Route;

Route::get('/', InicioController::class)->name('inicio');

// Aviso de pagos de Mercado Pago (público: el pago se verifica contra su API).
Route::post('/webhooks/mercadopago', [PagoController::class, 'webhook'])->name('mercadopago.webhook');

// Fecha y hora simuladas, solo para la presentación: responden 404 salvo con
// SIMULAR_FECHA=true (ver docs/fecha-simulada.md). Disponibles con o sin sesión.
Route::post('/fecha-simulada', [FechaSimuladaController::class, 'store'])->name('fecha-simulada.store');
Route::delete('/fecha-simulada', [FechaSimuladaController::class, 'destroy'])->name('fecha-simulada.destroy');

Route::middleware('guest')->group(function () {
    Route::get('/registro', [RegisteredUserController::class, 'create'])->name('registro');
    Route::post('/registro', [RegisteredUserController::class, 'store']);

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/servicios', [ServicioController::class, 'index'])->name('servicios.index');

    Route::get('/reservar/{servicio}/horarios', [HorarioDisponibleController::class, 'index'])->name('reserva.horarios');
    Route::get('/reservar/combo/{combo}/horarios', [HorarioDisponibleController::class, 'combo'])->name('reserva.combo.horarios');
    Route::post('/turnos', [TurnoController::class, 'store'])->name('turnos.store');
    Route::get('/turnos/{turno}/reprogramar', [TurnoController::class, 'formularioReprogramar'])->name('turnos.reprogramar.formulario');
    Route::put('/turnos/{turno}/reprogramar', [TurnoController::class, 'reprogramar'])->name('turnos.reprogramar');
    Route::put('/turnos/{turno}/cancelar', [TurnoController::class, 'cancelar'])->name('turnos.cancelar');
    Route::post('/turnos/{turno}/pagar', [PagoController::class, 'pagar'])->name('turnos.pagar');
    Route::get('/mis-turnos', [TurnoController::class, 'misTurnos'])->name('turnos.historial');
});

Route::middleware(['auth', 'personal'])->group(function () {
    Route::get('/chat', [MensajeController::class, 'index'])->name('chat.index');
    Route::post('/chat', [MensajeController::class, 'store'])->name('chat.store');
});

// Chats individuales entre clientas y profesionales (la administradora no participa).
Route::middleware(['auth', 'conversa'])->group(function () {
    Route::get('/mensajes', [ConversacionController::class, 'index'])->name('mensajes.index');
    Route::get('/mensajes/{usuario}', [ConversacionController::class, 'show'])->name('mensajes.show');
    Route::post('/mensajes/{usuario}', [ConversacionController::class, 'store'])->name('mensajes.store');
});

Route::middleware(['auth', 'administradora'])->group(function () {
    Route::get('/admin/servicios', [ServicioController::class, 'gestion'])->name('admin.servicios.index');
    Route::get('/servicios/nuevo', [ServicioController::class, 'create'])->name('servicios.create');
    Route::post('/servicios', [ServicioController::class, 'store'])->name('servicios.store');
    Route::get('/servicios/{servicio}/editar', [ServicioController::class, 'edit'])->name('servicios.edit');
    Route::put('/servicios/{servicio}', [ServicioController::class, 'update'])->name('servicios.update');
    Route::delete('/servicios/{servicio}', [ServicioController::class, 'destroy'])->name('servicios.destroy');

    Route::get('/disponibilidad', [DisponibilidadController::class, 'index'])->name('disponibilidad.index');
    Route::post('/disponibilidad', [DisponibilidadController::class, 'store'])->name('disponibilidad.store');
    Route::put('/disponibilidad/{disponibilidad}', [DisponibilidadController::class, 'update'])->name('disponibilidad.update');
    Route::delete('/disponibilidad/{disponibilidad}', [DisponibilidadController::class, 'destroy'])->name('disponibilidad.destroy');

    Route::get('/admin/profesionales', [ProfesionalController::class, 'index'])->name('admin.profesionales.index');
    Route::get('/admin/profesionales/nuevo', [ProfesionalController::class, 'create'])->name('admin.profesionales.create');
    Route::post('/admin/profesionales', [ProfesionalController::class, 'store'])->name('admin.profesionales.store');
    Route::get('/admin/profesionales/{profesional}/editar', [ProfesionalController::class, 'edit'])->name('admin.profesionales.edit');
    Route::put('/admin/profesionales/{profesional}', [ProfesionalController::class, 'update'])->name('admin.profesionales.update');
    Route::delete('/admin/profesionales/{profesional}', [ProfesionalController::class, 'destroy'])->name('admin.profesionales.destroy');

    Route::get('/admin/agenda', [AgendaController::class, 'index'])->name('admin.agenda.index');

    Route::get('/admin/clientas', [ClientaController::class, 'index'])->name('admin.clientas.index');
    Route::get('/admin/clientas/{clienta}', [ClientaController::class, 'show'])->name('admin.clientas.show');

    Route::get('/admin/resumen', [ResumenController::class, 'index'])->name('admin.resumen.index');

    Route::put('/admin/turnos/{turno}/confirmar', [AdminTurnoController::class, 'confirmar'])->name('admin.turnos.confirmar');
    Route::put('/admin/turnos/{turno}/atender', [AdminTurnoController::class, 'atender'])->name('admin.turnos.atender');
    Route::put('/admin/turnos/{turno}/cancelar', [AdminTurnoController::class, 'cancelar'])->name('admin.turnos.cancelar');
    Route::get('/admin/turnos/{turno}/reprogramar', [AdminTurnoController::class, 'formularioReprogramar'])->name('admin.turnos.reprogramar.formulario');
    Route::put('/admin/turnos/{turno}/reprogramar', [AdminTurnoController::class, 'reprogramar'])->name('admin.turnos.reprogramar');
});

Route::middleware(['auth', 'profesional'])->group(function () {
    Route::get('/mi-agenda', [ProfesionalAgendaController::class, 'index'])->name('profesional.agenda.index');
    Route::get('/mi-perfil', ProfesionalPerfilController::class)->name('profesional.perfil');

    Route::put('/profesional/turnos/{turno}/confirmar', [ProfesionalTurnoController::class, 'confirmar'])->name('profesional.turnos.confirmar');
    Route::put('/profesional/turnos/{turno}/atender', [ProfesionalTurnoController::class, 'atender'])->name('profesional.turnos.atender');
    Route::put('/profesional/turnos/{turno}/cancelar', [ProfesionalTurnoController::class, 'cancelar'])->name('profesional.turnos.cancelar');
    Route::get('/profesional/turnos/{turno}/reprogramar', [ProfesionalTurnoController::class, 'formularioReprogramar'])->name('profesional.turnos.reprogramar.formulario');
    Route::put('/profesional/turnos/{turno}/reprogramar', [ProfesionalTurnoController::class, 'reprogramar'])->name('profesional.turnos.reprogramar');
});

// RF-C01: la administradora y las profesionales pueden gestionar combos.
Route::middleware(['auth', 'gestiona_combos'])->group(function () {
    Route::get('/combos', [ComboController::class, 'index'])->name('combos.index');
    Route::get('/combos/nuevo', [ComboController::class, 'create'])->name('combos.create');
    Route::post('/combos', [ComboController::class, 'store'])->name('combos.store');
    Route::get('/combos/{combo}/editar', [ComboController::class, 'edit'])->name('combos.edit');
    Route::put('/combos/{combo}', [ComboController::class, 'update'])->name('combos.update');
    Route::delete('/combos/{combo}', [ComboController::class, 'destroy'])->name('combos.destroy');
    Route::put('/combos/{combo}/habilitar', [ComboController::class, 'habilitar'])->name('combos.habilitar');
});
