<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ContainerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\MaritimeNewsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PortController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentExceptionController;
use App\Http\Controllers\TrackingEventController;
use App\Http\Controllers\VesselController;
use App\Http\Controllers\VoyageController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

// Halaman utama.
Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

// Penggantian bahasa untuk pengunjung dan pengguna login.
Route::post('/language', [LanguageController::class, 'update'])
    ->name('language.update');

/*
|--------------------------------------------------------------------------
| Guest Routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    // Login.
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');

    // Registration.
    Route::get('/register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('/register', [RegisteredUserController::class, 'store'])
        ->middleware('throttle:3,1')
        ->name('register.store');

    // Password Reset.
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.store');
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {

    // Main Dashboard.
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // Notification Center.
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');

    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read');

    // Shipment Management.

    // Menampilkan daftar shipment.
    Route::get('/shipments', [ShipmentController::class, 'index'])
        ->middleware('role:admin,operator,customer')
        ->name('shipments.index');

    // Menampilkan formulir tambah shipment.
    Route::get('/shipments/create', [ShipmentController::class, 'create'])
        ->middleware('role:admin,operator')
        ->name('shipments.create');

    // Menyimpan shipment baru.
    Route::post('/shipments', [ShipmentController::class, 'store'])
        ->middleware('role:admin,operator')
        ->name('shipments.store');

    // Menyimpan pembaruan tracking (khusus admin dan operator).
    Route::post('/shipments/{shipment}/tracking', [TrackingEventController::class, 'store'])
        ->middleware('role:admin,operator')
        ->name('shipments.tracking.store');

    // Menampilkan detail shipment.
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])
        ->middleware('role:admin,operator,customer')
        ->name('shipments.show');

    // Mengubah / membatalkan shipment (khusus admin).
    Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])
        ->middleware('role:admin')
        ->name('shipments.edit');

    Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])
        ->middleware('role:admin')
        ->name('shipments.update');

    Route::patch('/shipments/{shipment}/cancel', [ShipmentController::class, 'cancel'])
        ->middleware('role:admin')
        ->name('shipments.cancel');

    // Maritime Fleet (Vessels / Ships), Ports, Voyages, Containers, Manifests, Maritime News.
    Route::get('/vessels', [VesselController::class, 'index'])->name('vessels.index');
    Route::get('/vessels/ais-global/tilejson', [VesselController::class, 'globalTilesJson'])->name('vessels.ais-global.tilejson');
    Route::get('/vessels/ais-global/tiles.json', [VesselController::class, 'globalTilesJson'])->name('vessels.ais-global.tiles-json');
    Route::get('/vessels/ais-global/tiles/{z}/{x}/{y}', [VesselController::class, 'globalVectorTile'])
        ->whereNumber(['z', 'x', 'y'])
        ->name('vessels.ais-global.tile');
    Route::get('/vessels/ais-global/stats', [VesselController::class, 'globalStats'])->name('vessels.ais-global.stats');
    Route::get('/vessels/ais-global/vessel/{mmsi}', [VesselController::class, 'globalVesselSnapshot'])
        ->whereNumber('mmsi')
        ->name('vessels.ais-global.vessel');
    Route::get('/vessels/create', [VesselController::class, 'create'])->middleware('role:admin')->name('vessels.create');
    Route::post('/vessels', [VesselController::class, 'store'])->middleware('role:admin')->name('vessels.store');
    Route::post('/vessels/ais-corridors-sync', [VesselController::class, 'syncCorridors'])->middleware('role:admin,operator')->name('vessels.ais-corridors-sync');
    Route::get('/vessels/{vessel}', [VesselController::class, 'show'])->name('vessels.show');
    Route::post('/vessels/{vessel}/ais-refresh', [VesselController::class, 'refreshAis'])->middleware('role:admin,operator')->name('vessels.ais-refresh');
    Route::get('/vessels/{vessel}/edit', [VesselController::class, 'edit'])->middleware('role:admin')->name('vessels.edit');
    Route::put('/vessels/{vessel}', [VesselController::class, 'update'])->middleware('role:admin')->name('vessels.update');
    Route::delete('/vessels/{vessel}', [VesselController::class, 'destroy'])->middleware('role:admin')->name('vessels.destroy');

    Route::get('/ports', [PortController::class, 'index'])->name('ports.index');
    Route::get('/ports/create', [PortController::class, 'create'])->middleware('role:admin')->name('ports.create');
    Route::post('/ports', [PortController::class, 'store'])->middleware('role:admin')->name('ports.store');
    Route::get('/ports/{port}', [PortController::class, 'show'])->name('ports.show');
    Route::get('/ports/{port}/edit', [PortController::class, 'edit'])->middleware('role:admin')->name('ports.edit');
    Route::put('/ports/{port}', [PortController::class, 'update'])->middleware('role:admin')->name('ports.update');
    Route::delete('/ports/{port}', [PortController::class, 'destroy'])->middleware('role:admin')->name('ports.destroy');

    Route::get('/voyages', [VoyageController::class, 'index'])->name('voyages.index');
    Route::get('/voyages/create', [VoyageController::class, 'create'])->middleware('role:admin,operator')->name('voyages.create');
    Route::post('/voyages', [VoyageController::class, 'store'])->middleware('role:admin,operator')->name('voyages.store');
    Route::get('/voyages/{voyage}', [VoyageController::class, 'show'])->name('voyages.show');
    Route::get('/voyages/{voyage}/edit', [VoyageController::class, 'edit'])->middleware('role:admin,operator')->name('voyages.edit');
    Route::put('/voyages/{voyage}', [VoyageController::class, 'update'])->middleware('role:admin,operator')->name('voyages.update');
    Route::delete('/voyages/{voyage}', [VoyageController::class, 'destroy'])->middleware('role:admin')->name('voyages.destroy');

    Route::get('/containers', [ContainerController::class, 'index'])->name('containers.index');
    Route::get('/containers/create', [ContainerController::class, 'create'])->middleware('role:admin,operator')->name('containers.create');
    Route::post('/containers', [ContainerController::class, 'store'])->middleware('role:admin,operator')->name('containers.store');
    Route::get('/containers/{container}', [ContainerController::class, 'show'])->name('containers.show');
    Route::get('/containers/{container}/edit', [ContainerController::class, 'edit'])->middleware('role:admin,operator')->name('containers.edit');
    Route::put('/containers/{container}', [ContainerController::class, 'update'])->middleware('role:admin,operator')->name('containers.update');
    Route::delete('/containers/{container}', [ContainerController::class, 'destroy'])->middleware('role:admin')->name('containers.destroy');

    Route::get('/manifests', [ManifestController::class, 'index'])->name('manifests.index');
    Route::get('/manifests/create', [ManifestController::class, 'create'])->middleware('role:admin,operator')->name('manifests.create');
    Route::post('/manifests', [ManifestController::class, 'store'])->middleware('role:admin,operator')->name('manifests.store');
    Route::get('/manifests/{manifest}', [ManifestController::class, 'show'])->name('manifests.show');
    Route::get('/manifests/{manifest}/edit', [ManifestController::class, 'edit'])->middleware('role:admin,operator')->name('manifests.edit');
    Route::put('/manifests/{manifest}', [ManifestController::class, 'update'])->middleware('role:admin,operator')->name('manifests.update');
    Route::delete('/manifests/{manifest}', [ManifestController::class, 'destroy'])->middleware('role:admin')->name('manifests.destroy');

    Route::get('/maritime-news', [MaritimeNewsController::class, 'index'])->name('maritime-news.index');
    Route::post('/maritime-news/sync', [MaritimeNewsController::class, 'sync'])->middleware('role:admin,operator')->name('maritime-news.sync');

    Route::get('/reports', [ReportController::class, 'index'])->middleware('role:admin,operator,customer')->name('reports.index');
    Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->middleware('role:admin,operator,customer')->name('reports.export.csv');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->middleware('role:admin,operator,customer')->name('reports.export.pdf');

    Route::get('/settings', [SettingsController::class, 'index'])->middleware('role:admin,operator,customer')->name('settings.index');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->middleware('role:admin,operator,customer')->name('settings.profile.update');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->middleware('role:admin,operator,customer')->name('settings.password.update');
    Route::put('/settings/system', [SettingsController::class, 'updateSystem'])->middleware('role:admin')->name('settings.system.update');

    // Admin User Management.
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/toggle-active', [UserManagementController::class, 'toggleActive'])->name('users.toggle-active');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
    });

    // Exception Management.

    // Daftar exception sesuai hak akses pengguna.
    Route::get('/exceptions', [ShipmentExceptionController::class, 'index'])
        ->middleware('role:admin,operator,customer')
        ->name('exceptions.index');

    // Mencatat exception baru oleh admin atau operator.
    Route::post('/exceptions', [ShipmentExceptionController::class, 'store'])
        ->middleware('role:admin,operator')
        ->name('exceptions.store');

    // Penugasan exception hanya untuk admin.
    Route::patch('/exceptions/{exception}/assign', [ShipmentExceptionController::class, 'assign'])
        ->middleware('role:admin')
        ->name('exceptions.assign');

    // Pembaruan status exception untuk admin dan operator.
    Route::patch('/exceptions/{exception}', [ShipmentExceptionController::class, 'update'])
        ->middleware('role:admin,operator')
        ->name('exceptions.update');

    // Logout.
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
