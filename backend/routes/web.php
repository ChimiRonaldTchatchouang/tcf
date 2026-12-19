<?php

use App\Http\Controllers\SiteController;
use App\Http\Controllers\SpaController;
use App\Http\Controllers\UnsubscribeController;
use Illuminate\Support\Facades\Route;

// Pages publiques (Blade, sans JavaScript) : accueil, conseils et FAQ, contact et paiement.
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/conseils', [SiteController::class, 'tips'])->name('site.tips');
Route::get('/contact', [SiteController::class, 'contact'])->name('site.contact');
Route::post('/contact', [SiteController::class, 'send'])->middleware('throttle:contact')->name('site.contact.send');
Route::post('/whatsapp', [SiteController::class, 'whatsapp'])->middleware('throttle:contact')->name('site.whatsapp');

// Application React compilée dans public/app : toute route /app/* renvoie son index.html.
Route::get('/app/{path?}', SpaController::class)->where('path', '.*')->name('app');

// Désabonnement des e-mails automatiques (lien signé, sans connexion).
Route::match(['get', 'post'], '/email/desabonnement/{user}/{kind}', UnsubscribeController::class)
    ->middleware(['signed', 'throttle:30,1'])
    ->name('email.unsubscribe');
