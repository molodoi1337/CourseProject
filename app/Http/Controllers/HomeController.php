<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Deck;
use App\Models\Language;
use App\Services\GuestProgressService;
use Illuminate\Http\Request;

/**
 * Главная страница для гостя. Авторизованный пользователь сразу попадает в личный кабинет.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request, GuestProgressService $guest)
    {
        if ($request->user()) {
            return redirect()->route('dashboard');
        }

        $publicDeckIds = Deck::published()->pluck('id');

        return view('home', [
            'decksCount' => $publicDeckIds->count(),
            'wordsCount' => Card::whereIn('deck_id', $publicDeckIds)->count(),
            'languagesCount' => Language::whereHas('decks', fn ($q) => $q->where('is_public', true))->count(),
            'guestDecks' => $guest->decks(), // наборы, которые гость уже начал учить
            'popular' => Deck::published()->with('language')->withCount(['cards', 'learners'])
                ->orderByDesc('learners_count')->limit(3)->get(),
        ]);
    }
}
