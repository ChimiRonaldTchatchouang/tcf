<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Comptes par numéro de téléphone (CONCEPTION §7). La table users d'origine (e-mail) n'a jamais servi :
 * elle est recréée. Les séances d'entraînement s'appelleront practice_sessions (« sessions » est la table
 * des sessions HTTP de Laravel).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->unique();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('password');
            $table->string('first_name', 60);
            $table->string('locale', 2)->default('fr');
            $table->string('target_exam', 3)->default('tcf');
            $table->unsignedTinyInteger('target_nclc')->default(7);
            $table->date('exam_date')->nullable();
            $table->unsignedTinyInteger('minutes_per_day')->default(20);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->index();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('nclc_estimates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('skill_code', 2);
            $table->string('source', 16); // diagnostic | exam | practice
            $table->unsignedSmallInteger('score')->nullable();
            $table->unsignedSmallInteger('score_low')->nullable();
            $table->unsignedSmallInteger('score_high')->nullable();
            $table->unsignedTinyInteger('nclc')->nullable(); // null = sous le NCLC 4
            $table->timestamp('computed_at');

            $table->index(['user_id', 'skill_code', 'computed_at']);
        });

        Schema::create('study_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('exam_date');
            $table->unsignedTinyInteger('target_nclc');
            $table->json('start_nclc_json');
            $table->unsignedSmallInteger('weeks');
            $table->boolean('realistic');
            $table->unsignedTinyInteger('suggested_target')->nullable();
            // Semaines et examens blancs planifiés (plan_weeks / plan_items viendront avec le suivi d'avancement).
            $table->json('schedule_json');
            $table->string('status', 16)->default('active');
            $table->timestamp('generated_at');
        });

        Schema::create('ee_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ee_task_id')->nullable()->constrained()->nullOnDelete();
            $table->string('context', 16); // diagnostic | practice | exam
            $table->text('text');
            $table->unsignedSmallInteger('word_count');
            $table->string('status', 16)->default('pending'); // pending | queued | grading | done | failed
            $table->unsignedTinyInteger('score_20')->nullable();
            $table->unsignedTinyInteger('nclc')->nullable();
            $table->json('feedback_json')->nullable();
            $table->string('model')->nullable();
            $table->timestamps();
        });

        Schema::create('user_settings', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->boolean('sounds_enabled')->default(true);
            $table->boolean('haptics_enabled')->default(true);
            $table->decimal('audio_speed', 3, 2)->default(1);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_settings');
        Schema::dropIfExists('ee_submissions');
        Schema::dropIfExists('study_plans');
        Schema::dropIfExists('nclc_estimates');
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('users');
    }
};
