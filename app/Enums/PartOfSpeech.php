<?php

namespace App\Enums;

/**
 * Часть речи слова.
 */
enum PartOfSpeech: string
{
    case Noun = 'noun';
    case Verb = 'verb';
    case Adjective = 'adjective';
    case Adverb = 'adverb';
    case Pronoun = 'pronoun';
    case Preposition = 'preposition';
    case Conjunction = 'conjunction';
    case Numeral = 'numeral';
    case Phrase = 'phrase';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Noun => 'существительное',
            self::Verb => 'глагол',
            self::Adjective => 'прилагательное',
            self::Adverb => 'наречие',
            self::Pronoun => 'местоимение',
            self::Preposition => 'предлог',
            self::Conjunction => 'союз',
            self::Numeral => 'числительное',
            self::Phrase => 'фраза',
            self::Other => 'другое',
        };
    }

    /**
     * Определяет часть речи по русскому или английскому названию (для импорта из файлов).
     */
    public static function fromText(?string $text): ?self
    {
        $text = mb_strtolower(trim((string) $text));
        if ($text === '') {
            return null;
        }

        foreach (self::cases() as $case) {
            if ($text === $case->value || $text === $case->label()) {
                return $case;
            }
        }

        return self::Other;
    }
}
