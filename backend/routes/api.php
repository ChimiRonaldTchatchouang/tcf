<?php

use App\Http\Controllers\Admin\AccessController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminsController;
use App\Http\Controllers\Admin\AiController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\EmailController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\UserController;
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
        Route::post('/me/diagnostic', [MeController::class, 'diagnostic'])->middleware('throttle:diagnostic');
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

    // Espace administrateur : compte admin + code e-mail vérifié dans la session (EnsureAdmin).
    Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
        Route::get('/session', [AdminAuthController::class, 'session']);
        Route::post('/auth/code', [AdminAuthController::class, 'code'])->middleware('throttle:admin-code');
        Route::post('/auth/verify', [AdminAuthController::class, 'verify'])->middleware('throttle:admin-verify');
        Route::post('/auth/lock', [AdminAuthController::class, 'lock']);

        Route::middleware(['admin', 'throttle:admin'])->group(function () {
            Route::get('/overview', OverviewController::class);
            Route::get('/users', [UserController::class, 'index']);
            Route::get('/users/{user}', [UserController::class, 'show']);
            Route::post('/users/{user}/suspend', [UserController::class, 'suspend']);
            Route::post('/users/{user}/reactivate', [UserController::class, 'reactivate']);
            Route::delete('/users/{user}', [UserController::class, 'destroy']);
            Route::post('/users/{user}/access', [AccessController::class, 'grant']);
            Route::delete('/users/{user}/access', [AccessController::class, 'revoke']);
            Route::get('/finances', [FinanceController::class, 'overview']);
            Route::get('/finances/learners', [FinanceController::class, 'learners']);
            Route::get('/finances/export', [FinanceController::class, 'export']);
            Route::get('/subscriptions', [FinanceController::class, 'subscriptions']);
            Route::get('/messages', [MessageController::class, 'index']);
            Route::post('/messages/preview', [MessageController::class, 'preview']);
            Route::post('/messages/test', [MessageController::class, 'test'])->middleware('throttle:admin-code');
            Route::post('/messages', [MessageController::class, 'store']);
            Route::get('/requests', [AccessController::class, 'index']);
            Route::post('/requests/{contact}/approve', [AccessController::class, 'approve']);
            Route::post('/requests/{contact}/close', [AccessController::class, 'close']);
            Route::get('/requests/{contact}/proof', [AccessController::class, 'proof']);
            Route::get('/content/sessions', [ContentController::class, 'sessions']);
            Route::get('/content/sessions/{session}', [ContentController::class, 'show']);
            Route::get('/content/calibration', [ContentController::class, 'calibration']);
            Route::get('/ai', [AiController::class, 'overview']);
            Route::get('/ai/submissions', [AiController::class, 'submissions']);
            Route::post('/ai/retry', [AiController::class, 'retry']);
            Route::get('/emails', EmailController::class);
            Route::get('/system', [SystemController::class, 'show']);
            Route::post('/system/failed-jobs/{uuid}/retry', [SystemController::class, 'retry']);
            Route::delete('/system/failed-jobs/{uuid}', [SystemController::class, 'forget']);
            Route::get('/admins', [AdminsController::class, 'index']);
            Route::post('/admins', [AdminsController::class, 'store']);
            Route::delete('/admins/{user}', [AdminsController::class, 'destroy']);
            Route::get('/audit', [AdminsController::class, 'audit']);
        });
    });
});
