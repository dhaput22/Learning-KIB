<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dictionary_entries', function (Blueprint $table) {
            $table->id();
            $table->string('word', 60)->unique();
            $table->string('translation')->nullable();
            $table->boolean('translation_verified')->default(false);
            $table->string('phonetic')->nullable();
            $table->json('meanings');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dictionary_entries');
    }
};
