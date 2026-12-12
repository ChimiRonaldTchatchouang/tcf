<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** J7 : tâches d'expression orale et productions orales (transcriptions) à corriger. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eo_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 48)->unique();
            $table->string('exam_session_id', 32)->nullable()->index();
            $table->unsignedTinyInteger('task_no');
            $table->string('kind', 24); // entretien_dirige | interaction | point_de_vue
            $table->string('name_fr', 80)->nullable();
            $table->text('prompt_fr');
            $table->unsignedSmallInteger('prep_seconds')->default(0);
            $table->unsignedSmallInteger('speak_seconds');
            $table->text('opening_fr');
            $table->text('role_card_fr')->nullable();
            $table->json('follow_ups_json')->nullable();
            $table->json('expected_points_json')->nullable();
            $table->json('useful_expressions_json')->nullable();
            $table->string('cefr_target', 8)->nullable();
            $table->json('rubric_json')->nullable();
            $table->timestamps();
        });

        Schema::create('eo_submissions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('eo_task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('exam_attempt_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('context', 16); // practice | exam
            $table->json('turns_json'); // [{role: examiner|candidate, text, seconds?}]
            $table->unsignedSmallInteger('speaking_seconds')->default(0);
            $table->unsignedSmallInteger('word_count')->default(0);
            $table->decimal('confidence', 3, 2)->nullable(); // confiance moyenne de la transcription
            $table->string('stt', 16)->default('browser');
            $table->string('status', 16)->default('queued'); // queued | grading | done | failed
            $table->string('error', 32)->nullable();
            $table->unsignedTinyInteger('score_20')->nullable();
            $table->unsignedTinyInteger('nclc')->nullable();
            $table->json('feedback_json')->nullable();
            $table->string('model')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eo_submissions');
        Schema::dropIfExists('eo_tasks');
    }
};
