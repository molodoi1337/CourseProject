<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Карточки (слова) наборов.
     */
    public function up(): void
    {
        Schema::create('cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deck_id')->constrained()->cascadeOnDelete();
            $table->string('word', 100);
            $table->string('translation', 255);
            $table->string('transcription', 100)->nullable();
            $table->string('part_of_speech', 20)->nullable();
            $table->string('example', 500)->nullable();
            $table->string('example_translation', 500)->nullable();
            $table->timestamps();

            $table->unique(['deck_id', 'word']); // слово не повторяется внутри набора
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cards');
    }
};
