<?php

use App\Http\Controllers\SpaController;
use Illuminate\Support\Facades\Route;

// Pages publiques (Blade). Le vrai contenu arrive au jalon J8.
Route::view('/', 'home')->name('home');

// Application React compilée dans public/app : toute route /app/* renvoie son index.html.
Route::get('/app/{path?}', SpaController::class)->where('path', '.*')->name('app');
