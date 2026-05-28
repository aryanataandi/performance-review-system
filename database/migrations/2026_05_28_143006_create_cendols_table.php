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
        Schema::create('cendols', function (Blueprint $table) {
            $table->id();
            $table->foreignId('giver_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('category');
            $table->text('message');
            $table->date('week_start_date');
            $table->timestamps();
            $table->softDeletes();

            $table->index('giver_id');
            $table->index('receiver_id');
            $table->index('category');
            $table->index('week_start_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cendols');
    }
};
