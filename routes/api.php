<?php

use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExchangeRateController;
use App\Http\Controllers\Api\MarketController;
use App\Http\Controllers\Api\PriceReportController;
use App\Http\Controllers\Api\ReportValidationController;
use App\Http\Controllers\Api\RoadController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VerificationRequestController;
use App\Http\Controllers\Api\WeatherController;
use Illuminate\Support\Facades\Route;
// === 1) Imports nuevos arriba de routes/api.php ===
use App\Http\Controllers\Api\PriceRangeLookupController;
use App\Http\Controllers\Api\SolicitudProductoController;

/* ---------- Autenticación ---------- */
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('google', [AuthController::class, 'google'])->middleware('throttle:10,1');
    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
});
Route::post('admin/auth/login', [Admin\AdminAuthController::class, 'login'])->middleware('throttle:10,1');

/* ---------- Lectura pública (mover al grupo autenticado si se quiere cerrar) ---------- */
Route::middleware('throttle:120,1')->group(function () {
    Route::get('catalog', [CatalogController::class, 'index']);
    Route::get('catalog/municipalities', [CatalogController::class, 'municipalities']);

    Route::get('indices', [MarketController::class, 'index']);
    Route::get('markets/{product:slug}', [MarketController::class, 'show']);
    Route::get('markets/{product:slug}/trend', [MarketController::class, 'trend']);
    Route::get('markets/{product:slug}/reports', [MarketController::class, 'reports']);
    Route::get('reports/latest', [PriceReportController::class, 'latest']);

    Route::get('routes', [RoadController::class, 'segments']);
    Route::get('road-reports', [RoadController::class, 'index']);
    Route::get('weather', [WeatherController::class, 'index']);
    Route::get('exchange-rates', [ExchangeRateController::class, 'index']);
    Route::get('dashboard/summary', [DashboardController::class, 'summary']);

    Route::get('ranking', [UserController::class, 'ranking']);
    Route::get('users/{user}', [UserController::class, 'show']);
});

/* ---------- Usuario autenticado ---------- */
Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [UserController::class, 'me']);
    Route::patch('me', [UserController::class, 'update']);

    Route::post('reports', [PriceReportController::class, 'store'])->middleware('throttle:20,1');
    Route::patch('reports/{report}', [PriceReportController::class, 'update']);
    Route::delete('reports/{report}', [PriceReportController::class, 'destroy']);
    Route::post('reports/{report}/validate', [ReportValidationController::class, 'store'])->middleware('throttle:60,1');

    Route::post('road-reports', [RoadController::class, 'store'])->middleware('throttle:20,1');
    Route::post('verification-requests', [VerificationRequestController::class, 'store'])->middleware('throttle:5,1');

    Route::get('price-ranges/active', [PriceRangeLookupController::class, 'active']);

    // Solicitudes de nuevos productos
    Route::get(
        'solicitudes-productos',
        [SolicitudProductoController::class, 'index']
    );

    Route::post(
        'solicitudes-productos',
        [SolicitudProductoController::class, 'store']
    )->middleware('throttle:10,1');


});

/* ---------- Moderación y administración ---------- */
Route::middleware(['auth:sanctum', 'role:admin,moderator'])->prefix('admin')->group(function () {
    Route::get('reports', [Admin\ReportModerationController::class, 'index']);
    Route::patch('reports/{report}', [Admin\ReportModerationController::class, 'update']);

     Route::get('lookups', [Admin\LookupController::class, 'index']);
    Route::get('products', [Admin\ProductController::class, 'index']);

    Route::get('verification-requests', [Admin\VerificationController::class, 'index']);
    Route::get('verification-requests/{verification}/document', [Admin\VerificationController::class, 'document']);
    Route::patch('verification-requests/{verification}', [Admin\VerificationController::class, 'update']);

    Route::get('anomalies', [Admin\AnomalyController::class, 'index']);
    Route::patch('anomalies/{anomaly}', [Admin\AnomalyController::class, 'update']);

    Route::get('audit-logs', [Admin\AuditLogController::class, 'index']);    
});

Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->group(function () {
    Route::post('exchange-rates', [Admin\ExchangeRateController::class, 'store']);
    Route::post('road-segments', [Admin\RoadSegmentController::class, 'store']);
    Route::patch('road-segments/{roadSegment}', [Admin\RoadSegmentController::class, 'update']);
    Route::delete('road-segments/{roadSegment}', [Admin\RoadSegmentController::class, 'destroy']);

    Route::post('products', [Admin\ProductController::class, 'store']);
    Route::patch('products/{product}', [Admin\ProductController::class, 'update']);
    Route::patch('products/{product}/toggle', [Admin\ProductController::class, 'toggle']);
    Route::get('price-ranges', [Admin\PriceRangeController::class, 'index']);
    Route::post('price-ranges', [Admin\PriceRangeController::class, 'store']);
    Route::patch('price-ranges/{priceRange}', [Admin\PriceRangeController::class, 'update']);
    Route::delete('price-ranges/{priceRange}', [Admin\PriceRangeController::class, 'destroy']);

    Route::get('users', [Admin\UserController::class, 'index']);
    Route::patch('users/{user}/block', [Admin\UserController::class, 'block']);
    Route::patch('users/{user}/unblock', [Admin\UserController::class, 'unblock']);

    // Administración de solicitudes de productos
    Route::get(
        'solicitudes-productos',
        [SolicitudProductoController::class, 'adminIndex']
    );

    Route::get(
        'solicitudes-productos/{id}/usuarios',
        [SolicitudProductoController::class, 'usuarios']
    );

    Route::patch(
        'solicitudes-productos/{id}/estado',
        [SolicitudProductoController::class, 'cambiarEstado']
    );
    
});






// === 2) Login del panel admin (junto al grupo 'auth') ===
//Route::post('admin/auth/login', [Admin\AdminAuthController::class, 'login'])->middleware('throttle:10,1');

// === 3) Dentro del grupo autenticado de usuario (middleware 'auth:sanctum') ===
//Route::get('price-ranges/active', [PriceRangeLookupController::class, 'active']);

// === 4) Dentro del grupo ['auth:sanctum', 'role:admin'] prefix 'admin' ===
/*Route::get('products', [Admin\ProductController::class, 'index']);
Route::post('products', [Admin\ProductController::class, 'store']);
Route::patch('products/{product}', [Admin\ProductController::class, 'update']);
Route::patch('products/{product}/toggle', [Admin\ProductController::class, 'toggle']);

Route::get('price-ranges', [Admin\PriceRangeController::class, 'index']);
Route::post('price-ranges', [Admin\PriceRangeController::class, 'store']);
Route::patch('price-ranges/{priceRange}', [Admin\PriceRangeController::class, 'update']);
Route::delete('price-ranges/{priceRange}', [Admin\PriceRangeController::class, 'destroy']);*/

// Dentro del grupo ['auth:sanctum', 'role:admin'] con prefix 'admin' en routes/api.php:
//Route::get('lookups', [Admin\LookupController::class, 'index']);

