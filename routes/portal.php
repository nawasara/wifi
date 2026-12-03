<?php

use Illuminate\Support\Facades\Route;
use Nawasara\Wifi\Http\Controllers\PortalController;
use Nawasara\Wifi\Http\Controllers\RouterController;

/*
| Portal login WiFi warga (publik, tanpa akun panel). Memakai grup `web`
| karena alur OIDC butuh sesi untuk state dan PKCE verifier.
*/
Route::middleware(['web', 'throttle:30,1'])->prefix('nawasara-wifi/portal')->group(function () {
    Route::get('/', [PortalController::class, 'start'])->name('nawasara-wifi.portal.start');
    Route::get('callback', [PortalController::class, 'callback'])->name('nawasara-wifi.portal.callback');
    Route::get('status/{token}', [PortalController::class, 'status'])
        ->where('token', '[A-Za-z0-9]{48}')
        ->name('nawasara-wifi.portal.status');
});

/*
| Dipanggil MikroTik. Tanpa grup `web`: tanpa sesi dan tanpa CSRF; router
| mengautentikasi diri dengan token di badan POST.
*/
Route::middleware(['throttle:120,1'])->prefix('nawasara-wifi/router')->group(function () {
    Route::post('grants', [RouterController::class, 'grants'])->name('nawasara-wifi.router.grants');
    Route::post('usage', [RouterController::class, 'usage'])->name('nawasara-wifi.router.usage');
});
