<?php

namespace Tests\Unit;

use App\Enums\Rating;
use App\Services\Srs\CardState;
use App\Services\Srs\Sm2Scheduler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Модульные тесты алгоритма SM-2 (тестирование методом «белого ящика»).
 */
class Sm2SchedulerTest extends TestCase
{
    private Sm2Scheduler $scheduler;

    protected function setUp(): void
    {
        $this->scheduler = new Sm2Scheduler;
    }

    public function test_first_successful_review_gives_one_day_interval(): void
    {
        $state = $this->scheduler->schedule(CardState::initial(), Rating::Good);

        $this->assertSame(1, $state->repetitions);
        $this->assertSame(1, $state->intervalDays);
        $this->assertSame(2.5, $state->easeFactor);
    }

    public function test_second_successful_review_gives_six_days_interval(): void
    {
        $state = $this->scheduler->schedule(new CardState(1, 1, 2.5), Rating::Good);

        $this->assertSame(2, $state->repetitions);
        $this->assertSame(6, $state->intervalDays);
    }

    public function test_next_intervals_are_multiplied_by_ease_factor(): void
    {
        $state = $this->scheduler->schedule(new CardState(2, 6, 2.5), Rating::Good);

        $this->assertSame(3, $state->repetitions);
        $this->assertSame(15, $state->intervalDays); // 6 · 2,5 = 15
    }

    public function test_interval_is_rounded_up(): void
    {
        $state = $this->scheduler->schedule(new CardState(2, 6, 2.36), Rating::Good);

        $this->assertSame(15, $state->intervalDays); // 6 · 2,36 = 14,16 → 15
    }

    public function test_interval_uses_updated_ease_factor(): void
    {
        // «Легко» сначала увеличивает коэффициент до 2,6, и на него умножается интервал: 6 · 2,6 = 15,6 → 16.
        // С прежним коэффициентом 2,5 получилось бы 15 (ошибку не замечали тесты с оценкой «Хорошо»)
        $state = $this->scheduler->schedule(new CardState(2, 6, 2.5), Rating::Easy);

        $this->assertSame(2.6, $state->easeFactor);
        $this->assertSame(16, $state->intervalDays);
    }

    public function test_floating_point_error_does_not_add_extra_day(): void
    {
        // В двоичной арифметике 75 · 1,36 = 102,00000000000001, и округление вверх дало бы 103
        $state = $this->scheduler->schedule(new CardState(3, 75, 1.36), Rating::Good);

        $this->assertSame(102, $state->intervalDays);
    }

    public function test_again_resets_repetitions_and_keeps_ease_factor(): void
    {
        $state = $this->scheduler->schedule(new CardState(4, 40, 2.2), Rating::Again);

        $this->assertSame(0, $state->repetitions);
        $this->assertSame(1, $state->intervalDays);
        $this->assertSame(2.2, $state->easeFactor);
    }

    public function test_review_after_lapse_starts_from_first_interval(): void
    {
        $lapsed = $this->scheduler->schedule(new CardState(4, 40, 2.2), Rating::Again);
        $state = $this->scheduler->schedule($lapsed, Rating::Good);

        $this->assertSame(1, $state->repetitions);
        $this->assertSame(1, $state->intervalDays);
    }

    #[DataProvider('easeFactorProvider')]
    public function test_ease_factor_changes_by_formula(Rating $rating, float $expected): void
    {
        $state = $this->scheduler->schedule(new CardState(2, 6, 2.5), $rating);

        $this->assertSame($expected, $state->easeFactor);
    }

    public static function easeFactorProvider(): array
    {
        return [
            'Легко (q = 5): +0,10' => [Rating::Easy, 2.6],
            'Хорошо (q = 4): без изменений' => [Rating::Good, 2.5],
            'Трудно (q = 3): −0,14' => [Rating::Hard, 2.36],
        ];
    }

    public function test_ease_factor_never_drops_below_minimum(): void
    {
        $state = $this->scheduler->schedule(new CardState(5, 30, 1.35), Rating::Hard);

        $this->assertSame(Sm2Scheduler::MIN_EASE_FACTOR, $state->easeFactor);
    }

    public function test_scheduler_does_not_modify_input_state(): void
    {
        $input = new CardState(2, 6, 2.5);
        $this->scheduler->schedule($input, Rating::Easy);

        $this->assertSame(2, $input->repetitions);
        $this->assertSame(6, $input->intervalDays);
        $this->assertSame(2.5, $input->easeFactor);
    }
}
