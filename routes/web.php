<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CardController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeckController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\StudyController;
use Illuminate\Support\Facades\Route;

/*
| Доступно всем, включая гостей
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalog/{deck}', [CatalogController::class, 'show'])->name('catalog.show');

/*
| Только для гостей: регистрация, вход и тренировка без учётной записи
*/
Route::middleware('guest')->group(function () {
    Route::get('/catalog/{deck}/study', [StudyController::class, 'guest'])->name('catalog.study');
    Route::post('/catalog/cards/{card}/review', [StudyController::class, 'guestReview'])->name('catalog.review');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

/*
| Для авторизованных пользователей (ученик и администратор)
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // Наборы слов и карточки
    Route::resource('decks', DeckController::class);
    Route::post('/decks/{deck}/study', [DeckController::class, 'addToStudy'])->name('decks.study.add');
    Route::delete('/decks/{deck}/study', [DeckController::class, 'removeFromStudy'])->name('decks.study.remove');
    Route::resource('decks.cards', CardController::class)->shallow()->except(['index', 'show']);

    // Импорт и экспорт
    Route::get('/decks/{deck}/import', [ImportController::class, 'create'])->name('decks.import');
    Route::post('/decks/{deck}/import', [ImportController::class, 'store']);
    Route::get('/import/template.{format}', [ImportController::class, 'template'])
        ->whereIn('format', ['csv', 'xlsx'])->name('import.template');
    Route::get('/decks/{deck}/export.{format}', [ExportController::class, 'deck'])
        ->whereIn('format', ['csv', 'xlsx', 'json'])->name('decks.export');

    // Тренировка
    Route::get('/study/{deck?}', [StudyController::class, 'show'])->name('study');
    Route::post('/study/cards/{card}/review', [StudyController::class, 'review'])->name('study.review');

    // Статистика и отчёт о прогрессе
    Route::get('/stats', [StatsController::class, 'index'])->name('stats');
    Route::get('/stats/report.{format}', [StatsController::class, 'report'])
        ->whereIn('format', ['pdf', 'xlsx'])->name('stats.report');
});

/*
| Только для администратора
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('/users/export.csv', [Admin\UserController::class, 'export'])->name('users.export');
    Route::patch('/users/{user}/block', [Admin\UserController::class, 'toggleBlock'])->name('users.block');
    Route::resource('users', Admin\UserController::class)->only(['index', 'edit', 'update', 'destroy']);

    Route::get('/decks', [Admin\DeckController::class, 'index'])->name('decks.index');
    Route::patch('/decks/{deck}/unpublish', [Admin\DeckController::class, 'unpublish'])->name('decks.unpublish');
    Route::delete('/decks/{deck}', [Admin\DeckController::class, 'destroy'])->name('decks.destroy');

    Route::resource('languages', Admin\LanguageController::class)->except(['show', 'create']);
    Route::resource('categories', Admin\CategoryController::class)->except(['show', 'create']);

    Route::get('/reports/users.{format}', [Admin\ReportController::class, 'users'])
        ->whereIn('format', ['pdf', 'xlsx'])->name('reports.users');
});
