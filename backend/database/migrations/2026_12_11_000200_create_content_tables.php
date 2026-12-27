<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->string('id', 32)->primary(); // ex. tcf-ce-s01
            $table->string('exam', 16);
            $table->string('skill_code', 2);
            $table->unsignedTinyInteger('number');
            $table->string('title');
            $table->unsignedInteger('duration_seconds');
            $table->json('calibration_json')->nullable();
            $table->string('status', 16)->default('draft');
            $table->unsignedInteger('content_version')->default(1);
            $table->timestamps();

            $table->foreign('skill_code')->references('code')->on('skills');
            $table->unique(['exam', 'skill_code', 'number']);
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 48)->unique(); // ex. tcf-ce-s01-q01
            $table->string('exam_session_id', 32)->nullable();
            $table->unsignedTinyInteger('position')->nullable();
            $table->string('skill_code', 2);
            $table->string('cefr_level', 2);
            $table->unsignedSmallInteger('weight');
            $table->text('stem_fr');
            $table->json('document_json')->nullable();
            $table->json('audio_json')->nullable();
            $table->boolean('choices_spoken')->default(false);
            $table->boolean('has_image')->default(false);
            $table->text('explanation_fr')->nullable();
            $table->text('explanation_en')->nullable();
            $table->text('rule_fr')->nullable();
            $table->text('rule_en')->nullable();
            $table->json('tags')->nullable();
            $table->string('status', 16)->default('draft');
            $table->string('author')->nullable();
            $table->timestamps();

            $table->foreign('exam_session_id')->references('id')->on('exam_sessions')->cascadeOnDelete();
            $table->foreign('skill_code')->references('code')->on('skills');
            $table->index(['skill_code', 'cefr_level']);
        });

        Schema::create('choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->char('label', 1);
            $table->text('text')->nullable();
            $table->boolean('is_correct')->default(false);

            $table->unique(['question_id', 'label']);
        });

        Schema::create('ee_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('ref', 48)->unique();
            $table->string('context', 16)->default('session'); // session | diagnostic
            $table->string('exam_session_id', 32)->nullable();
            $table->unsignedTinyInteger('task_no');
            $table->text('prompt_fr');
            $table->unsignedSmallInteger('min_words');
            $table->unsignedSmallInteger('max_words');
            $table->string('cefr_target', 2)->nullable();
            $table->string('rubric_version', 16)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ee_tasks');
        Schema::dropIfExists('choices');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('exam_sessions');
    }
};
