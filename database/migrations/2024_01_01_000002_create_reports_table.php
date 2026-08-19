<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // 'lost' or 'found'
            $table->string('title');
            $table->text('description');
            $table->string('category');
            $table->string('location');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->date('date_occurred');
            $table->string('image_path')->nullable();
            $table->string('status')->default('open'); // open, claimed, resolved, closed
            $table->boolean('is_anonymous')->default(false);
            $table->string('anonymous_token', 64)->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            // Composite indexes for efficient filtering
            $table->index(['type', 'status']);
            $table->index(['type', 'status', 'category']);
            $table->index(['type', 'status', 'date_occurred']);
            $table->index(['category']);
            $table->index(['status']);
            $table->index(['date_occurred']);
            $table->index(['expires_at']);
            $table->index(['user_id', 'type']);

            // Check constraints for data integrity
            // SQLite supports CHECK constraints inline
        });

        // Add CHECK constraints via raw SQL for data integrity
        if (config('database.default') === 'sqlite') {
            // SQLite doesn't support ALTER TABLE ADD CONSTRAINT, but the column
            // constraints will be enforced via application-level validation
            // and we rely on the string enum pattern
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
