<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\GuestProgressService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, GuestProgressService $guest): RedirectResponse
    {
        $request->authenticate();

        // Новый идентификатор сессии защищает от фиксации сессии (данные сессии при этом сохраняются)
        $request->session()->regenerate();
        $moved = $guest->transferTo($request->user());

        $home = $request->user()->isAdmin() ? route('admin.dashboard') : route('dashboard');

        return redirect()->intended($home)->with($moved ? ['success' => self::movedMessage($moved)] : []);
    }

    /** Сообщение о переносе прогресса, набранного без учётной записи. */
    public static function movedMessage(int $words): string
    {
        return 'Прогресс без регистрации сохранён в учётной записи: '.$words.' '.Format::plural($words, 'слово', 'слова', 'слов').'.';
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
