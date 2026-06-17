<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watchlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Data from OMDb
            $table->string('imdb_id');
            $table->string('title');
            $table->string('year')->nullable();
            $table->string('genre')->nullable();
            $table->string('director')->nullable();
            $table->text('plot')->nullable();
            $table->string('poster')->nullable();
            $table->string('imdb_rating')->nullable();
            $table->string('runtime')->nullable();

            // User-specific fields
            $table->enum('status', ['to_watch', 'watching', 'watched'])->default('to_watch');
            $table->unsignedTinyInteger('rating')->nullable(); // 1-10, user's personal rating
            $table->text('notes')->nullable();
            $table->timestamp('watched_at')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'imdb_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watchlist_items');
    }
};
