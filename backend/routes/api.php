<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DiagnosticController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\NclcBandController;
use App\Http\Controllers\Api\PracticeController;
use App\Http\Controllers\Api\SpeakingController;
use App\Http\Controllers\Api\StudyPlanController;
use App\Http\Controllers\Api\WritingController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', HealthController::class);
    Route::get('/nclc-bands', NclcBandController::class);

    // Diagnostic gratuit, sans compte.
    Route::prefix('diagnostic')->middleware('throttle:diagnostic')->group(function () {
        Route::post('/step', [DiagnosticController::class, 'step']);
        Route::get('/writing', [DiagnosticController::class, 'writing']);
        Route::post('/result', [DiagnosticController::class, 'result']);
    });

    // Compte : numéro de téléphone, code à 6 chiffres, mot de passe.
    Route::prefix('auth')->group(function () {
        Route::post('/otp', [AuthController::class, 'otp'])->middleware('throttle:otp');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
        Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    });

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('/me', [MeController::class, 'show']);
        Route::patch('/me', [MeController::class, 'update']);
        Route::delete('/me', [MeController::class, 'destroy']);
        Route::get('/home', HomeController::class);
        Route::get('/study-plan', [StudyPlanController::class, 'show']);
        Route::post('/study-plan/regenerate', [StudyPlanController::class, 'regenerate']);
        Route::get('/study-plan/calendar.ics', [StudyPlanController::class, 'calendar']);
        Route::get('/practice', [PracticeController::class, 'overview']);
        Route::post('/practice/sessions', [PracticeController::class, 'start'])->middleware('throttle:practice');
        Route::get('/practice/sessions/{uuid}', [PracticeController::class, 'show']);
        Route::post('/practice/sessions/{uuid}/finish', [PracticeController::class, 'finish']);
        Route::get('/exams', [ExamController::class, 'index']);
        Route::post('/exams/{session}/start', [ExamController::class, 'start'])->middleware('throttle:practice');
        Route::post('/exams/attempts/{uuid}/submit', [ExamController::class, 'submit']);
        Route::get('/exams/attempts/{uuid}', [ExamController::class, 'show']);
        Route::get('/ee/tasks', [WritingController::class, 'index']);
        Route::get('/ee/tasks/{ref}', [WritingController::class, 'task']);
        Route::post('/ee/submissions', [WritingController::class, 'submit'])->middleware('throttle:writing');
        Route::get('/ee/submissions/{uuid}', [WritingController::class, 'show']);
        Route::get('/eo/tasks', [SpeakingController::class, 'index']);
        Route::get('/eo/tasks/{ref}', [SpeakingController::class, 'task']);
        Route::post('/eo/turns', [SpeakingController::class, 'turn'])->middleware('throttle:examiner');
        Route::post('/eo/submissions', [SpeakingController::class, 'submit'])->middleware('throttle:writing');
        Route::get('/eo/submissions/{uuid}', [SpeakingController::class, 'show']);
        Route::post('/answers/batch', [PracticeController::class, 'batch'])->middleware('throttle:answers');
    });
});
