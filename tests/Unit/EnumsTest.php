<?php

namespace Tests\Unit;

use App\Enums\CardStatus;
use App\Enums\PartOfSpeech;
use App\Enums\Rating;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Модульные тесты перечислений предметной области.
 */
class EnumsTest extends TestCase
{
    #[DataProvider('ratingProvider')]
    public function test_rating_maps_to_sm2_quality(Rating $rating, int $quality, bool $correct): void
    {
        $this->assertSame($quality, $rating->quality());
        $this->assertSame($correct, $rating->isCorrect());
    }

    public static function ratingProvider(): array
    {
        return [
            'Снова' => [Rating::Again, 1, false],
            'Трудно' => [Rating::Hard, 3, true],
            'Хорошо' => [Rating::Good, 4, true],
            'Легко' => [Rating::Easy, 5, true],
        ];
    }

    #[DataProvider('statusProvider')]
    public function test_card_status_depends_on_interval(?int $interval, CardStatus $expected): void
    {
        $this->assertSame($expected, CardStatus::fromInterval($interval));
    }

    public static function statusProvider(): array
    {
        return [
            'нет прогресса' => [null, CardStatus::New],
            '1 день' => [1, CardStatus::Learning],
            '20 дней' => [20, CardStatus::Learning],
            '21 день — граница' => [21, CardStatus::Learned],
            '100 дней' => [100, CardStatus::Learned],
        ];
    }

    public function test_part_of_speech_is_recognized_from_russian_and_english_text(): void
    {
        $this->assertSame(PartOfSpeech::Verb, PartOfSpeech::fromText('глагол'));
        $this->assertSame(PartOfSpeech::Verb, PartOfSpeech::fromText(' Verb '));
        $this->assertSame(PartOfSpeech::Other, PartOfSpeech::fromText('междометие'));
        $this->assertNull(PartOfSpeech::fromText(''));
    }
}
