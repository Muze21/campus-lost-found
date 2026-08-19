<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lost_report_id')->constrained('reports')->cascadeOnDelete();
            $table->foreignId('found_report_id')->constrained('reports')->cascadeOnDelete();
            $table->unsignedTinyInteger('score'); // 0-100
            $table->json('explanation'); // Per-signal breakdown
            $table->string('status')->default('pending'); // pending, confirmed, dismissed
            $table->timestamps();

            // Prevent duplicate matches between the same pair
            $table->unique(['lost_report_id', 'found_report_id']);

            // Index for efficiently querying matches for a report
            $table->index(['lost_report_id', 'score']);
            $table->index(['found_report_id', 'score']);
            $table->index(['status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_matches');
    }
};
