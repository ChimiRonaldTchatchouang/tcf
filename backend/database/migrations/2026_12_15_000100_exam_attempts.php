<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Examens blancs (J4) : une tentative par passage, chrono officiel contrôlé par le serveur. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('exam_session_id', 32);
            $table->string('skill_code', 2);
            $table->timestamp('started_at');
            $table->timestamp('deadline_at');
            $table->timestamp('submitted_at')->nullable();
            $table->boolean('late')->default(false);
            $table->unsignedSmallInteger('score')->nullable();
            $table->unsignedTinyInteger('nclc')->nullable();
            $table->unsignedTinyInteger('correct')->nullable();
            $table->json('by_level_json')->nullable();

            $table->foreign('exam_session_id')->references('id')->on('exam_sessions')->cascadeOnDelete();
            $table->index(['user_id', 'exam_session_id']);
        });

        Schema::table('answers', function (Blueprint $table) {
            $table->foreignId('exam_attempt_id')->nullable()->after('practice_session_id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('answers', fn (Blueprint $t) => $t->dropConstrainedForeignId('exam_attempt_id'));
        Schema::dropIfExists('exam_attempts');
    }
};
