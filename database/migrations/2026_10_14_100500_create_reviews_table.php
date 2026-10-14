<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Журнал повторений: каждый ответ пользователя на тренировке.
     * По нему строятся статистика, графики и отчёты.
     */
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');                 // 1 — Снова, 2 — Трудно, 3 — Хорошо, 4 — Легко
            $table->unsignedInteger('interval_before')->default(0);
            $table->unsignedInteger('interval_after');
            $table->decimal('ease_factor_after', 4, 2);
            $table->timestamp('reviewed_at');

            $table->index(['user_id', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
