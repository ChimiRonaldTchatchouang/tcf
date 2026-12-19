<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Accès complet (offre unique) et demandes reçues par le site public : contact, preuve de paiement
 * Orange Money, prise de contact par l'assistant WhatsApp. L'admin active l'accès à la main (ADR 0009).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_requests', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 16); // payment | question | whatsapp
            $table->string('status', 16)->default('new'); // new | done | rejected
            $table->string('name', 120);
            $table->string('email', 190)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('payer_phone', 32)->nullable();
            $table->string('transaction_ref', 64)->nullable();
            $table->unsignedInteger('amount_xaf')->nullable();
            $table->text('message')->nullable();
            $table->string('proof_path', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['status', 'kind', 'created_at']);
        });

        Schema::create('passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('plan', 16)->default('unique');
            $table->unsignedInteger('amount_xaf')->nullable();
            $table->string('source', 16)->default('manual'); // manual | payment (agrégateur, plus tard)
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable(); // null : sans limite de durée
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('contact_request_id')->nullable()->constrained('contact_requests')->nullOnDelete();
            $table->string('note', 300)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('passes');
        Schema::dropIfExists('contact_requests');
    }
};
