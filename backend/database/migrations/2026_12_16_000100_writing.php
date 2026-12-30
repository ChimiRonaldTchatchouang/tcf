<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** J5 : tâches d'expression écrite des sessions et suivi de leur correction par IA. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ee_tasks', function (Blueprint $table) {
            $table->string('cefr_target', 8)->nullable()->change();
            $table->string('genre', 80)->nullable()->after('task_no');
            $table->json('documents_json')->nullable()->after('prompt_fr');
            $table->text('split_hint_fr')->nullable()->after('documents_json');
            $table->json('expected_points_json')->nullable();
            $table->json('useful_expressions_json')->nullable();
            $table->text('model_answer_fr')->nullable();
            $table->json('rubric_json')->nullable();
        });

        Schema::table('ee_submissions', function (Blueprint $table) {
            $table->uuid('uuid')->nullable()->unique()->after('id');
            $table->foreignId('exam_attempt_id')->nullable()->after('ee_task_id')->constrained()->cascadeOnDelete();
            $table->string('error', 32)->nullable()->after('status');
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('ee_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exam_attempt_id');
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropColumn(['uuid', 'error', 'input_tokens', 'output_tokens', 'graded_at']);
        });
        Schema::table('ee_tasks', function (Blueprint $table) {
            $table->dropColumn(['genre', 'documents_json', 'split_hint_fr', 'expected_points_json',
                'useful_expressions_json', 'model_answer_fr', 'rubric_json']);
        });
    }
};
