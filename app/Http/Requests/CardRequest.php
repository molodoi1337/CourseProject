<?php

namespace App\Http\Requests;

use App\Enums\PartOfSpeech;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CardRequest extends FormRequest
{
    public function rules(): array
    {
        // При изменении карточки набор берётся из самой карточки, при создании — из адреса
        $deckId = $this->route('card')?->deck_id ?? $this->route('deck')?->id;

        return [
            'word' => [
                'required', 'string', 'max:100',
                Rule::unique('cards')->where('deck_id', $deckId)->ignore($this->route('card')),
            ],
            'translation' => ['required', 'string', 'max:255'],
            'transcription' => ['nullable', 'string', 'max:100'],
            'part_of_speech' => ['nullable', Rule::enum(PartOfSpeech::class)],
            'example' => ['nullable', 'string', 'max:500'],
            'example_translation' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['word.unique' => 'Такое слово уже есть в этом наборе.'];
    }

    protected function prepareForValidation(): void
    {
        // Транскрипцию храним без квадратных скобок
        $this->merge([
            'word' => trim((string) $this->word),
            'transcription' => trim((string) $this->transcription, " []/") ?: null,
        ]);
    }
}
