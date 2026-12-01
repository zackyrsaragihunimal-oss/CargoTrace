<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExceptionApiController;
use App\Http\Controllers\Api\ResourceApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\TrackingApiController;
use App\Http\Controllers\Api\LiveLocationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| CargoTrace REST API Routes
|--------------------------------------------------------------------------
*/

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', 'active'])->group(function () {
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

    // Live GPS location update
    Route::post('/shipments/{shipment}/live-location', [LiveLocationController::class, 'store'])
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
});
