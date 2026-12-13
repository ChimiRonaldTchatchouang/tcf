<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tableau de bord administrateur : rôle, statut du compte et journal d'audit des actions admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('learner')->after('password'); // learner | admin
            $table->string('status', 16)->default('active')->after('role'); // active | suspended
            $table->timestamp('suspended_at')->nullable()->after('status');
            $table->index('role');
        });

        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            // Le journal survit à la suppression d'un compte admin : on garde l'adresse au moment de l'action.
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('admin_email', 190)->nullable();
            $table->string('action', 48);
            $table->string('target_type', 32)->nullable();
            $table->string('target_id', 64)->nullable();
            $table->string('target_label', 190)->nullable();
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['action', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'status', 'suspended_at']);
        });
    }
};
