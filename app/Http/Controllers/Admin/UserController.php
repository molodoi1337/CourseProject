<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArraySheet;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Управление пользователями.
 */
class UserController extends Controller
{
    private const SORTS = ['name', 'created_at', 'last_active_at'];

    public function index(Request $request): View
    {
        return view('admin.users.index', [
            'users' => $this->filtered($request)->paginate(20)->withQueryString(),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    /** Экспорт отфильтрованного списка пользователей в CSV. */
    public function export(Request $request): BinaryFileResponse
    {
        $rows = $this->filtered($request)->get()->map(fn (User $u) => [
            $u->name, $u->email, $u->role->name, $u->is_blocked ? 'Заблокирован' : 'Активен', $u->created_at?->format('d.m.Y'),
        ])->all();

        return Excel::download(
            new ArraySheet('Пользователи', ['Имя', 'Электронная почта', 'Роль', 'Состояние', 'Дата регистрации'], $rows),
            'polzovateli-'.now()->format('Y-m-d').'.csv',
            ExcelFormat::CSV,
        );
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', ['user' => $user, 'roles' => Role::orderBy('name')->get()]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->email))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'is_blocked' => ['boolean'],
        ]);
        $data['is_blocked'] = $request->boolean('is_blocked');

        // Администратор не может лишить прав или заблокировать сам себя
        if ($user->is($request->user()) && ((int) $data['role_id'] !== $user->role_id || $data['is_blocked'])) {
            return back()->with('error', 'Нельзя изменить свою роль или заблокировать собственную учётную запись.');
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', "Пользователь «{$user->name}» сохранён.");
    }

    public function toggleBlock(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Нельзя заблокировать собственную учётную запись.');
        }

        $user->update(['is_blocked' => ! $user->is_blocked]);

        return back()->with('success', $user->is_blocked
            ? "Пользователь «{$user->name}» заблокирован."
            : "Пользователь «{$user->name}» разблокирован.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Нельзя удалить собственную учётную запись.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', "Пользователь «{$user->name}» удалён вместе с его наборами и прогрессом.");
    }

    /** Поиск, фильтры и сортировка списка пользователей. */
    private function filtered(Request $request): Builder
    {
        $sort = in_array($request->sort, self::SORTS, true) ? $request->sort : 'created_at';
        $dir = $request->dir === 'asc' ? 'asc' : 'desc';

        return User::query()
            ->with('role')
            ->withCount('decks')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$request->q}%")
                ->orWhere('email', 'like', "%{$request->q}%")))
            ->when($request->filled('role'), fn ($q) => $q->where('role_id', $request->integer('role')))
            ->when($request->state === 'active', fn ($q) => $q->where('is_blocked', false))
            ->when($request->state === 'blocked', fn ($q) => $q->where('is_blocked', true))
            ->orderBy($sort, $dir)
            ->orderBy('id');
    }
}
