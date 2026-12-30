<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Entraînement (J3) : séances, réponses (idempotentes par client_uuid), révision espacée. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_sessions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('skill_code', 2);
            $table->string('kind', 12); // plan | skill | review
            $table->json('question_ids');
            $table->unsignedTinyInteger('total');
            $table->unsignedTinyInteger('correct')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();

            $table->index(['user_id', 'started_at']);
        });

        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('practice_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('context', 12)->default('practice'); // practice | exam
            $table->char('choice', 1)->nullable(); // null = sans réponse
            $table->boolean('is_correct');
            $table->unsignedInteger('time_ms')->nullable();
            $table->timestamp('answered_at');

            $table->index(['user_id', 'answered_at']);
            $table->index(['user_id', 'question_id']);
        });

        Schema::create('review_items', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('box')->default(1);
            $table->date('due_on');
            $table->timestamp('last_seen_at');

            $table->primary(['user_id', 'question_id']);
            $table->index(['user_id', 'due_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_items');
        Schema::dropIfExists('answers');
        Schema::dropIfExists('practice_sessions');
    }
};
