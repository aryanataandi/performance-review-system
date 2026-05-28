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
        Schema::create('bata_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reporter_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('reported_user_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('category');
            $table->text('description');
            $table->date('week_start_date');
            $table->string('status')->default('submitted');
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete()->cascadeOnUpdate();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('reporter_id');
            $table->index('reported_user_id');
            $table->index('category');
            $table->index('status');
            $table->index('week_start_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bata_reports');
    }
};
