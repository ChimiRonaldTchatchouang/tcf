<?php

use App\Http\Controllers\SpaController;
use App\Http\Controllers\UnsubscribeController;
use Illuminate\Support\Facades\Route;

// Pages publiques (Blade). Le vrai contenu arrive au jalon J8.
Route::view('/', 'home')->name('home');

// Application React compilée dans public/app : toute route /app/* renvoie son index.html.
Route::get('/app/{path?}', SpaController::class)->where('path', '.*')->name('app');

// Désabonnement des e-mails automatiques (lien signé, sans connexion).
Route::match(['get', 'post'], '/email/desabonnement/{user}/{kind}', UnsubscribeController::class)
    ->middleware(['signed', 'throttle:30,1'])
    ->name('email.unsubscribe');
