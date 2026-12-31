<?php

use Illuminate\Support\Facades\Route;
use Nawasara\Wifi\Livewire\Point\Index as PointIndex;
use Nawasara\Wifi\Livewire\Session\Index as SessionIndex;
use Spatie\Permission\Middleware\PermissionMiddleware;

Route::middleware(['web', 'auth'])->prefix('nawasara-wifi')->group(function () {
    Route::get('points', PointIndex::class)
        ->middleware(PermissionMiddleware::using('wifi.point.view'))
        ->name('nawasara-wifi.point.index');

    Route::get('sessions', SessionIndex::class)
        ->middleware(PermissionMiddleware::using('wifi.session.view'))
        ->name('nawasara-wifi.session.index');
});
