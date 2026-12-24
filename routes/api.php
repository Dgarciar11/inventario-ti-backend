<?php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\UserClientController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\EquipmentModelController;
use App\Http\Controllers\Api\EquipmentTypeController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Middleware\EnsureClientAccess;

// Ruta pública para iniciar sesión con LDAP.
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');

// Estas rutas solo funcionan con una sesión autenticada y un usuario activo.
Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/clients', [ClientController::class, 'index']);
    // Catálogos de equipos: lectura para cualquier usuario autenticado.
    Route::get('/catalogs/equipment-types', [EquipmentTypeController::class, 'index']);
    Route::get('/catalogs/brands', [BrandController::class, 'index']);
    Route::get('/catalogs/equipment-models', [EquipmentModelController::class, 'index']);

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

        // Catálogos de equipos: gestión solo para admin.
        Route::post('/catalogs/equipment-types', [EquipmentTypeController::class, 'store']);
        Route::put('/catalogs/equipment-types/{equipmentType}', [EquipmentTypeController::class, 'update']);
        Route::patch('/catalogs/equipment-types/{equipmentType}/toggle', [EquipmentTypeController::class, 'toggle']);

        Route::post('/catalogs/brands', [BrandController::class, 'store']);
        Route::put('/catalogs/brands/{brand}', [BrandController::class, 'update']);
        Route::patch('/catalogs/brands/{brand}/toggle', [BrandController::class, 'toggle']);

        Route::post('/catalogs/equipment-models', [EquipmentModelController::class, 'store']);
        Route::put('/catalogs/equipment-models/{equipmentModel}', [EquipmentModelController::class, 'update']);
        Route::patch('/catalogs/equipment-models/{equipmentModel}/toggle', [EquipmentModelController::class, 'toggle']);
    });

    // Equipos: todas las rutas exigen un client_id al que el usuario tenga acceso.
    Route::middleware(EnsureClientAccess::class)->prefix('equipment')->group(function () {
        Route::get('/', [EquipmentController::class, 'index']);
        Route::post('/', [EquipmentController::class, 'store']);
        Route::get('/{equipment}', [EquipmentController::class, 'show'])->whereNumber('equipment');
        Route::put('/{equipment}', [EquipmentController::class, 'update'])->whereNumber('equipment');
        // Vincular o desvincular un accesorio.
        Route::put('/{equipment}/parent', [EquipmentController::class, 'setParent'])->whereNumber('equipment');
    });
});
