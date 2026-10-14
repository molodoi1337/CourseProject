<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Прогресс изучения карточки конкретным пользователем (параметры алгоритма SM-2).
     * Если записи нет — карточка для пользователя новая.
     */
    public function up(): void
    {
        Schema::create('card_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('repetitions')->default(0);   // успешных повторений подряд (n)
            $table->unsignedInteger('interval_days')->default(0);      // текущий интервал (I)
            $table->decimal('ease_factor', 4, 2)->default(2.50);       // коэффициент лёгкости (EF)
            $table->unsignedSmallInteger('lapses')->default(0);        // сколько раз слово забывалось
            $table->timestamp('due_at');                               // дата следующего повторения
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'card_id']);
            $table->index(['user_id', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_progress');
    }
};
