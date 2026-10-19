<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\GuestProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Регистрация: новый пользователь всегда получает роль «Ученик».
     */
    public function store(RegisterRequest $request, GuestProgressService $guest): RedirectResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password, // хэшируется моделью (cast 'hashed')
            'role_id' => Role::idByCode(Role::LEARNER),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        // Слова, которые гость учил до регистрации, переносятся в новую учётную запись
        $moved = $guest->transferTo($user);
        $message = $moved
            ? 'Добро пожаловать в «Лексикон»! '.LoginController::movedMessage($moved)
            : 'Добро пожаловать в «Лексикон»! Выберите набор слов в каталоге или создайте свой.';

        return redirect()->route('dashboard')->with('success', $message);
    }
}
