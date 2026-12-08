<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('score_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained();
            $table->decimal('total_score', 5, 1)->index();
            $table->string('category');
            $table->json('breakdown');
            $table->json('flags');
            $table->dateTime('scored_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('score_results');
    }
};
