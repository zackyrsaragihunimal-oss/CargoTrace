<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContainerApiController;
use App\Http\Controllers\Api\ExceptionApiController;
use App\Http\Controllers\Api\ManifestApiController;
use App\Http\Controllers\Api\MaritimeIntelApiController;
use App\Http\Controllers\Api\PortApiController;
use App\Http\Controllers\Api\ResourceApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\TrackingApiController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\Api\VesselApiController;
use App\Http\Controllers\Api\VoyageApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CargoTrace REST API Routes
|--------------------------------------------------------------------------
*/

Route::post('/register', [AuthController::class, 'register'])
    ->middleware(['locale', 'throttle:5,1']);
Route::post('/login', [AuthController::class, 'login'])
    ->middleware(['locale', 'throttle:api-login']);

Route::middleware(['auth:sanctum', 'active', 'locale', 'throttle:api'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Shipments
    Route::get('/shipments', [ShipmentApiController::class, 'index'])
        ->middleware('role:admin,operator,customer');
    Route::post('/shipments', [ShipmentApiController::class, 'store'])
        ->middleware('role:admin,operator');
    Route::get('/shipments/{shipment}', [ShipmentApiController::class, 'show'])
        ->middleware('role:admin,operator,customer');
    Route::match(['put', 'patch'], '/shipments/{shipment}', [ShipmentApiController::class, 'update'])
        ->middleware('role:admin');
    Route::delete('/shipments/{shipment}', [ShipmentApiController::class, 'destroy'])
            ->middleware('role:admin');

        // Assign or change operator (admin only)
        Route::post('/shipments/{shipment}/assign-operator', [ShipmentApiController::class, 'assignOperator'])
            ->middleware('role:admin');



    // Tracking
    Route::get('/shipments/{shipment}/tracking', [TrackingApiController::class, 'index'])
        ->middleware('role:admin,operator,customer');
    Route::post('/shipments/{shipment}/tracking', [TrackingApiController::class, 'store'])
        ->middleware('role:admin,operator');


    // Carriers & Locations
    Route::get('/carriers', [ResourceApiController::class, 'carriers']);
    Route::post('/carriers', [ResourceApiController::class, 'storeCarrier'])
        ->middleware('role:admin');


    Route::get('/locations', [ResourceApiController::class, 'locations']);
    Route::post('/locations', [ResourceApiController::class, 'storeLocation'])
        ->middleware('role:admin');



    // Exceptions
    Route::get('/shipments/{shipment}/exceptions', [ExceptionApiController::class, 'index'])
        ->middleware('role:admin,operator,customer');
    Route::post('/shipments/{shipment}/exceptions', [ExceptionApiController::class, 'store'])
        ->middleware('role:admin,operator');
    Route::patch('/exceptions/{exception}', [ExceptionApiController::class, 'update'])
        ->middleware('role:admin,operator');

    // Maritime Fleet (Vessels / Ships) & AIS Position
    Route::get('/vessels', [VesselApiController::class, 'index']);
    Route::get('/vessels/{vessel}', [VesselApiController::class, 'show']);
    Route::post('/vessels', [VesselApiController::class, 'store'])->middleware('role:admin');
    Route::match(['put', 'patch'], '/vessels/{vessel}', [VesselApiController::class, 'update'])->middleware('role:admin');
    Route::delete('/vessels/{vessel}', [VesselApiController::class, 'destroy'])->middleware('role:admin');
    Route::match(['get', 'post'], '/vessels/{vessel}/position', [VesselApiController::class, 'position']);

    // /api/ships convenience alias
    Route::get('/ships', [VesselApiController::class, 'index']);
    Route::post('/ships', [VesselApiController::class, 'store'])->middleware('role:admin');

    // Ports
    Route::get('/ports', [PortApiController::class, 'index']);
    Route::post('/ports', [PortApiController::class, 'store'])->middleware('role:admin');
    Route::get('/ports/{port}', [PortApiController::class, 'show']);

    // Voyages & Sailing Schedules
    Route::get('/voyages', [VoyageApiController::class, 'index']);
    Route::post('/voyages', [VoyageApiController::class, 'store'])->middleware('role:admin,operator');
    Route::get('/voyages/{voyage}', [VoyageApiController::class, 'show']);

    // Containers & Manifests (RBAC + ownership scoped)
    Route::get('/containers', [ContainerApiController::class, 'index']);
    Route::post('/containers', [ContainerApiController::class, 'store'])->middleware('role:admin,operator');
    Route::get('/containers/{container}', [ContainerApiController::class, 'show']);

    Route::get('/manifests', [ManifestApiController::class, 'index']);
    Route::post('/manifests', [ManifestApiController::class, 'store'])->middleware('role:admin,operator');
    Route::get('/manifests/{manifest}', [ManifestApiController::class, 'show']);

    // Marine Weather & Official Maritime News
    Route::get('/ais/overview', [MaritimeIntelApiController::class, 'aisOverview'])
        ->middleware('role:admin,operator');
    Route::get('/weather/port', [MaritimeIntelApiController::class, 'portWeather']);
    Route::get('/maritime-news', [MaritimeIntelApiController::class, 'news']);

    // Admin User Management API
    Route::get('/users', [UserApiController::class, 'index'])->middleware('role:admin');
    Route::post('/users', [UserApiController::class, 'store'])->middleware('role:admin');
    Route::get('/users/{user}', [UserApiController::class, 'show'])->middleware('role:admin');
    Route::match(['put', 'patch'], '/users/{user}', [UserApiController::class, 'update'])->middleware('role:admin');
    Route::delete('/users/{user}', [UserApiController::class, 'destroy'])->middleware('role:admin');
});
