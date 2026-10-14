<?php

namespace App\Http\Controllers;

use App\Enums\PartOfSpeech;
use App\Http\Requests\CardRequest;
use App\Models\Card;
use App\Models\Deck;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Добавление, изменение и удаление слов (только автор набора).
 */
class CardController extends Controller
{
    public function create(Deck $deck): View
    {
        Gate::authorize('update', $deck);

        return view('cards.create', ['deck' => $deck, 'card' => new Card, 'partsOfSpeech' => PartOfSpeech::cases()]);
    }

    public function store(CardRequest $request, Deck $deck): RedirectResponse
    {
        Gate::authorize('update', $deck);
        $card = $deck->cards()->create($request->validated());

        // Кнопка «Сохранить и добавить ещё» возвращает к пустой форме
        if ($request->boolean('add_another')) {
            return redirect()->route('decks.cards.create', $deck)->with('success', "Слово «{$card->word}» добавлено.");
        }

        return redirect()->route('decks.show', $deck)->with('success', "Слово «{$card->word}» добавлено.");
    }

    public function edit(Card $card): View
    {
        Gate::authorize('update', $card->deck);

        return view('cards.edit', ['deck' => $card->deck, 'card' => $card, 'partsOfSpeech' => PartOfSpeech::cases()]);
    }

    public function update(CardRequest $request, Card $card): RedirectResponse
    {
        Gate::authorize('update', $card->deck);
        $card->update($request->validated());

        return redirect()->route('decks.show', $card->deck)->with('success', "Слово «{$card->word}» сохранено.");
    }

    public function destroy(Card $card): RedirectResponse
    {
        Gate::authorize('update', $card->deck);
        $card->delete();

        return redirect()->route('decks.show', $card->deck)->with('success', "Слово «{$card->word}» удалено.");
    }
}
