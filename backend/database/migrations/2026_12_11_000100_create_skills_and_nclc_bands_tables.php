<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skills', function (Blueprint $table) {
            $table->string('code', 2)->primary();
            $table->string('name_fr');
            $table->string('name_en');
        });

        Schema::create('nclc_bands', function (Blueprint $table) {
            $table->id();
            $table->string('exam', 3);
            $table->string('skill_code', 2);
            $table->unsignedTinyInteger('nclc');
            $table->unsignedSmallInteger('min_score');
            $table->unsignedSmallInteger('max_score');

            $table->foreign('skill_code')->references('code')->on('skills');
            $table->unique(['exam', 'skill_code', 'nclc']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nclc_bands');
        Schema::dropIfExists('skills');
    }
};
