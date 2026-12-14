<?php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\UserClientController;

// Ruta pública para iniciar sesión con LDAP.
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

// Estas rutas solo funcionan con una sesión autenticada y un usuario activo.
Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/clients', [ClientController::class, 'index']);

    // Administración: solo usuarios con rol admin.
    Route::middleware(EnsureAdmin::class)->group(function () {
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{user}/role', [UserController::class, 'updateRole']);
        Route::patch('/users/{user}/activate', [UserController::class, 'activate']);
        Route::patch('/users/{user}/deactivate', [UserController::class, 'deactivate']);
        Route::delete('/users/{user}', [UserController::class, 'destroy']);
        // Consultar los clientes asignados a un usuario.
        Route::get('/users/{user}/clients', [UserClientController::class, 'show']);
        // Reemplazar los clientes asignados a un usuario.
        Route::put('/users/{user}/clients', [UserClientController::class, 'update']);

        // Búsqueda en el directorio, con límite de peticiones.
        Route::get('/directory/users', [UserController::class, 'searchDirectory'])
            ->middleware('throttle:30,1');
    });
});
