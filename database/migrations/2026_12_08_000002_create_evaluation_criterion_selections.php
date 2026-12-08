<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evaluation_criterion_selections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('evaluation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('criterion_id')->constrained('evaluation_criteria')->restrictOnDelete();
            $table->string('respondent_type', 30);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['evaluation_id', 'respondent_type', 'criterion_id'], 'evaluation_criterion_selection_unique');
            $table->index(['evaluation_id', 'respondent_type', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_criterion_selections');
    }
};
