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
        Schema::create('review_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_period_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('reviewee_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('relation');
            $table->string('status')->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamps();
            $table->softDeletes();

            $table->index('review_period_id');
            $table->index('reviewer_id');
            $table->index('reviewee_id');
            $table->index('relation');
            $table->index('status');
            $table->unique(['review_period_id', 'reviewer_id', 'reviewee_id', 'relation'], 'review_assignments_unique_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('review_assignments');
    }
};
