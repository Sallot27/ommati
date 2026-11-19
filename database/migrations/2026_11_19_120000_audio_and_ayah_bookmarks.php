<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lectures and Friday khutbas listed from midad.com (the mp3 link is fetched on play).
        Schema::create('audio_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('midad_id')->unique();
            $table->string('title');
            $table->string('category', 150)->nullable();
            $table->string('scholar', 30)->nullable()->index(); // key in config/audio.php
            $table->string('speaker', 150)->nullable();
            $table->string('type', 10)->index();   // lecture | khutba
            $table->string('topic', 20)->index();
            $table->string('source', 100)->nullable();
            $table->date('published_on')->nullable();
            $table->timestamps();
        });

        // Ayah bookmarks: "where we stopped" in the Quran.
        Schema::create('quran_bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('surah');
            $table->unsignedSmallInteger('ayah');
            $table->string('note', 300)->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'surah', 'ayah']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quran_bookmarks');
        Schema::dropIfExists('audio_items');
    }
};
