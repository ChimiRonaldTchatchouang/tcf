<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Comptes par e-mail (décision du 2026-12-11 : codes, programme, notes et relances passent par Resend).
 * Le téléphone devient facultatif (WhatsApp plus tard). Les codes en cours sont jetables : table recréée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 190)->nullable()->unique()->after('id');
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->string('phone', 20)->nullable()->change();
            $table->string('timezone', 40)->default('Africa/Douala')->after('locale');
            $table->string('study_time', 5)->default('19:00')->after('minutes_per_day');
            $table->timestamp('last_active_at')->nullable();
        });

        Schema::dropIfExists('otp_codes');
        Schema::create('otp_codes', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190)->index();
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        Schema::table('user_settings', function (Blueprint $table) {
            $table->boolean('email_daily')->default(true);
            $table->boolean('email_reminders')->default(true);
        });

        // Un e-mail automatique d'un type donné au plus une fois par jour et par personne (envois rejouables).
        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 24); // daily | reminder_2 | reminder_5 | plan | scores
            $table->date('sent_on');
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'kind', 'sent_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_logs');
        Schema::table('user_settings', fn (Blueprint $t) => $t->dropColumn(['email_daily', 'email_reminders']));
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropColumn(['email', 'email_verified_at', 'timezone', 'study_time', 'last_active_at']);
        });
    }
};
