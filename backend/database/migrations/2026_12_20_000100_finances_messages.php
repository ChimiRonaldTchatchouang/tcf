<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Comptabilité et e-mails de l'équipe (ADR 0010).
 * - Les pass survivent à la suppression d'un compte : la recette reste dans les comptes, avec l'e-mail d'alors.
 * - E-mails écrits par un admin, à un apprenant ou à un groupe ; désabonnement propre (email_news).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('passes', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
        Schema::table('passes', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->string('user_email', 190)->nullable()->after('user_id');
            $table->index(['created_at']);
        });
        DB::table('passes')->whereNull('user_email')->update([
            'user_email' => DB::raw('(SELECT email FROM users WHERE users.id = passes.user_id)'),
        ]);

        Schema::table('user_settings', function (Blueprint $table) {
            $table->boolean('email_news')->default(true);
        });

        Schema::create('admin_messages', function (Blueprint $table) {
            $table->id();
            $table->string('audience', 16); // user | all | active | none | expiring | expired | inactive
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 150);
            $table->text('body');
            $table->string('cta', 16)->default('none'); // none | app | offer | exams
            $table->unsignedInteger('recipients')->default(0);
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sent_by_email', 190)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_messages');
        Schema::table('user_settings', fn (Blueprint $t) => $t->dropColumn('email_news'));
        Schema::table('passes', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropColumn('user_email');
        });
    }
};
