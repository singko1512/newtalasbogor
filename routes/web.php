<?php

declare(strict_types=1);

use App\Http\Controllers\BerandaController;
use App\Http\Controllers\PortalAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('/portal/captcha', [PortalAuthController::class, 'captcha'])->name('portal.captcha');
Route::post('/portal/login', [PortalAuthController::class, 'login'])->name('portal.login');
