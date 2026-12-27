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
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('category', 60);
            $table->string('condition', 30)->default('bekas_baik');
            $table->text('description');
            $table->unsignedBigInteger('price');
            $table->string('photo_path')->nullable();
            $table->string('status', 20)->default('available');
            $table->timestamps();

            // Performance indexes for primary catalog & search columns (NFR-002)
            $table->index('name');
            $table->index('category');
            $table->index('user_id');
            $table->index(['category', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
