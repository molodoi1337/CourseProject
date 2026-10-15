# ПРИЛОЖЕНИЕ В

(справочное)

## Листинги основных программных модулей

Листинг В.1 — Интерфейс алгоритма планирования (app/Services/Srs/SchedulerInterface.php)

```php
<?php

namespace App\Services\Srs;

use App\Enums\Rating;

/**
 * Алгоритм планирования повторений (паттерн «Стратегия»).
 * Остальной код работает только с этим интерфейсом, поэтому алгоритм
 * можно заменить (например, на FSRS), не меняя контроллеры и сервисы.
 */
interface SchedulerInterface
{
    /**
     * Рассчитывает новое состояние карточки по оценке ответа.
     */
    public function schedule(CardState $state, Rating $rating): CardState;
}
```

Листинг В.2 — Состояние карточки (app/Services/Srs/CardState.php)

```php
<?php

namespace App\Services\Srs;

/**
 * Состояние карточки для алгоритма планирования повторений.
 * Неизменяемый объект: алгоритм не меняет его, а возвращает новое состояние.
 */
final readonly class CardState
{
    public const INITIAL_EASE_FACTOR = 2.5;

    public function __construct(
        public int $repetitions,   // n — успешных повторений подряд
        public int $intervalDays,  // I — интервал до следующего повторения, дней
        public float $easeFactor,  // EF — коэффициент лёгкости
    ) {}

    /** Состояние новой карточки, которая ещё ни разу не повторялась. */
    public static function initial(): self
    {
        return new self(0, 0, self::INITIAL_EASE_FACTOR);
    }
}
```

Листинг В.3 — Алгоритм SM-2 (app/Services/Srs/Sm2Scheduler.php)

```php
<?php

namespace App\Services\Srs;

use App\Enums\Rating;

/**
 * Алгоритм интервального повторения SM-2 (П. Возняк, SuperMemo, 1987).
 *
 * 1. Если качество ответа q < 3 — повторения начинаются заново: n = 0, I = 1 день,
 *    коэффициент лёгкости EF не меняется.
 * 2. Иначе EF пересчитывается: EF' = EF + (0,1 − (5 − q) · (0,08 + (5 − q) · 0,02)), но не меньше 1,3.
 * 3. Интервал: I(1) = 1 день, I(2) = 6 дней, I(n) = I(n − 1) · EF', округление вверх.
 */
final class Sm2Scheduler implements SchedulerInterface
{
    public const MIN_EASE_FACTOR = 1.3;

    public const FIRST_INTERVAL = 1;

    public const SECOND_INTERVAL = 6;

    public function schedule(CardState $state, Rating $rating): CardState
    {
        $q = $rating->quality();

        // Шаг 1: слово не вспомнили — начинаем заново
        if ($q < 3) {
            return new CardState(0, self::FIRST_INTERVAL, $state->easeFactor);
        }

        // Шаг 2: корректируем коэффициент лёгкости
        $easeFactor = $this->nextEaseFactor($state->easeFactor, $q);

        // Шаг 3: рассчитываем интервал
        $repetitions = $state->repetitions + 1;
        $interval = match ($repetitions) {
            1 => self::FIRST_INTERVAL,
            2 => self::SECOND_INTERVAL,
            // round(…, 6) убирает погрешность вычислений с плавающей точкой перед округлением вверх
            default => (int) ceil(round($state->intervalDays * $easeFactor, 6)),
        };

        return new CardState($repetitions, $interval, $easeFactor);
    }

    public function nextEaseFactor(float $easeFactor, int $q): float
    {
        $ef = $easeFactor + (0.1 - (5 - $q) * (0.08 + (5 - $q) * 0.02));

        return round(max(self::MIN_EASE_FACTOR, $ef), 2);
    }
}
```

Листинг В.4 — Обработка ответа на тренировке (app/Services/Srs/ReviewService.php)

```php
<?php

namespace App\Services\Srs;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\CardProgress;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Обработка ответа пользователя на тренировке:
 * пересчёт параметров карточки и запись в журнал повторений.
 */
class ReviewService
{
    public function __construct(private SchedulerInterface $scheduler) {}

    public function review(User $user, Card $card, Rating $rating, ?CarbonInterface $now = null): CardProgress
    {
        $now ??= now();

        // Обе записи сохраняются в одной транзакции: либо обе, либо ни одной
        return DB::transaction(function () use ($user, $card, $rating, $now) {
            $progress = CardProgress::firstOrNew(['user_id' => $user->id, 'card_id' => $card->id]);
            $before = $this->stateOf($progress);
            $after = $this->scheduler->schedule($before, $rating);

            if ($rating === Rating::Again && $before->repetitions > 0) {
                $progress->lapses++;
            }

            $progress->fill([
                'repetitions' => $after->repetitions,
                'interval_days' => $after->intervalDays,
                'ease_factor' => $after->easeFactor,
                'due_at' => $now->copy()->addDays($after->intervalDays),
                'last_reviewed_at' => $now,
            ])->save();

            Review::create([
                'user_id' => $user->id,
                'card_id' => $card->id,
                'rating' => $rating,
                'interval_before' => $before->intervalDays,
                'interval_after' => $after->intervalDays,
                'ease_factor_after' => $after->easeFactor,
                'reviewed_at' => $now,
            ]);

            return $progress;
        });
    }

    /**
     * Интервалы (в днях), которые получит карточка при каждой из оценок.
     * Показываются под кнопками на экране тренировки.
     *
     * @return array<int, int> оценка => интервал
     */
    public function previewIntervals(?CardProgress $progress): array
    {
        $state = $this->stateOf($progress);
        $result = [];
        foreach (Rating::cases() as $rating) {
            $result[$rating->value] = $this->scheduler->schedule($state, $rating)->intervalDays;
        }

        return $result;
    }

    private function stateOf(?CardProgress $progress): CardState
    {
        if ($progress === null || ! $progress->exists) {
            return CardState::initial();
        }

        return new CardState($progress->repetitions, $progress->interval_days, $progress->ease_factor);
    }
}
```

Листинг В.5 — Формирование очереди тренировки (app/Services/StudyQueueService.php)

```php
<?php

namespace App\Services;

use App\Models\Card;
use App\Models\CardProgress;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Формирование очереди карточек для тренировки.
 */
class StudyQueueService
{
    /** Ограничение на число карточек к повторению за одну тренировку. */
    public const MAX_DUE = 200;

    /**
     * Очередь: сначала карточки, срок повторения которых наступил,
     * затем новые карточки в пределах дневного лимита пользователя.
     *
     * @return Collection<int, Card>
     */
    public function queue(User $user, ?Deck $deck = null): Collection
    {
        $deckIds = $this->deckIds($user, $deck);

        $due = $this->cardsWithProgress($user, $deckIds)
            ->where('card_progress.due_at', '<=', now())
            ->orderBy('card_progress.due_at')
            ->limit(self::MAX_DUE)
            ->get();

        $new = $this->newCards($user, $deckIds)
            ->orderBy('cards.deck_id')
            ->orderBy('cards.id')
            ->limit($this->newCardsLeftToday($user))
            ->get();

        return $due->concat($new)->values();
    }

    /** Сколько новых слов пользователь ещё может начать сегодня. */
    public function newCardsLeftToday(User $user): int
    {
        $startedToday = CardProgress::where('user_id', $user->id)
            ->where('created_at', '>=', today())
            ->count();

        return max(0, $user->daily_new_limit - $startedToday);
    }

    /** Количество карточек к повторению на текущий момент. */
    public function dueCount(User $user, ?Deck $deck = null): int
    {
        return $this->cardsWithProgress($user, $this->deckIds($user, $deck))
            ->where('card_progress.due_at', '<=', now())
            ->count();
    }

    /** Количество новых карточек, доступных сегодня. */
    public function newCount(User $user, ?Deck $deck = null): int
    {
        $available = $this->newCards($user, $this->deckIds($user, $deck))->count();

        return min($available, $this->newCardsLeftToday($user));
    }

    private function deckIds(User $user, ?Deck $deck): array
    {
        return $deck ? [$deck->id] : $user->studiedDecks()->pluck('decks.id')->all();
    }

    private function cardsWithProgress(User $user, array $deckIds): Builder
    {
        return Card::query()
            ->select('cards.*')
            ->join('card_progress', function ($join) use ($user) {
                $join->on('card_progress.card_id', '=', 'cards.id')
                    ->where('card_progress.user_id', '=', $user->id);
            })
            ->whereIn('cards.deck_id', $deckIds)
            ->with(['deck.language']);
    }

    private function newCards(User $user, array $deckIds): Builder
    {
        return Card::query()
            ->whereIn('cards.deck_id', $deckIds)
            ->whereDoesntHave('progress', fn (Builder $q) => $q->where('user_id', $user->id))
            ->with(['deck.language']);
    }
}
```

Листинг В.6 — Контроллер тренировки (app/Http/Controllers/StudyController.php)

```php
<?php

namespace App\Http\Controllers;

use App\Enums\Rating;
use App\Models\Card;
use App\Models\CardProgress;
use App\Models\Deck;
use App\Services\Srs\ReviewService;
use App\Services\StudyQueueService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Тренировка слов по алгоритму интервального повторения.
 */
class StudyController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    /**
     * Страница тренировки по одному набору или по всем изучаемым наборам.
     */
    public function show(Request $request, StudyQueueService $queue, ?Deck $deck = null): View
    {
        $user = $request->user();
        if ($deck !== null) {
            abort_unless($user->isStudying($deck), 403, 'Добавьте набор в «Мои наборы», чтобы тренироваться по нему.');
        }

        $cards = $queue->queue($user, $deck);
        $progress = CardProgress::where('user_id', $user->id)
            ->whereIn('card_id', $cards->pluck('id'))
            ->get()
            ->keyBy('card_id');

        return view('study.show', [
            'cards' => $cards->map(fn (Card $card) => $this->payload($card, $progress->get($card->id))),
            'deck' => $deck,
            'demo' => false,
        ]);
    }

    /**
     * Сохранение ответа (вызывается из браузера без перезагрузки страницы).
     */
    public function review(Request $request, Card $card): JsonResponse
    {
        $data = $request->validate(['rating' => ['required', Rule::enum(Rating::class)]]);
        $user = $request->user();
        abort_unless($user->isStudying($card->deck), 403);

        $progress = $this->reviews->review($user, $card, Rating::from((int) $data['rating']));

        return response()->json([
            'interval_days' => $progress->interval_days,
            'due' => $progress->due_at->translatedFormat('j F Y'),
            'intervals' => $this->intervalLabels($progress),
        ]);
    }

    private function payload(Card $card, ?CardProgress $progress): array
    {
        return [
            'id' => $card->id,
            'word' => $card->word,
            'transcription' => $card->transcription,
            'translation' => $card->translation,
            'pos' => $card->part_of_speech?->label(),
            'example' => $card->example,
            'example_translation' => $card->example_translation,
            'lang' => $card->deck->language->code,
            'deck' => $card->deck->title,
            'is_new' => $progress === null,
            'intervals' => $this->intervalLabels($progress),
            'review_url' => route('study.review', $card),
        ];
    }

    /** Подписи под кнопками оценки: через сколько карточка будет показана снова. */
    private function intervalLabels(?CardProgress $progress): array
    {
        return array_map(Format::interval(...), $this->reviews->previewIntervals($progress));
    }
}
```

Листинг В.7 — Компонент экрана тренировки (resources/js/study.js)

```javascript
/**
 * Компонент Alpine.js для экрана тренировки.
 * Карточки приходят с сервера в виде JSON; ответ отправляется на сервер без перезагрузки страницы.
 */
const voices = { en: 'en-GB', de: 'de-DE', fr: 'fr-FR', es: 'es-ES', it: 'it-IT' };

export default (config) => ({
    queue: config.cards,
    demo: config.demo,
    total: config.cards.length,
    current: null,
    revealed: false,
    done: false,
    busy: false,
    error: null,
    seen: new Set(),
    stats: { reviewed: 0, learned: 0, answers: 0, correct: 0 },
    startedAt: Date.now(),
    elapsed: '',

    init() {
        this.next();
        window.addEventListener('keydown', (e) => this.onKey(e));
    },

    next() {
        this.revealed = false;
        this.current = this.queue.shift() ?? null;
        if (this.current === null) {
            this.finish();
        }
    },

    reveal() {
        if (this.current !== null) {
            this.revealed = true;
        }
    },

    /** Оценка ответа: 1 — Снова, 2 — Трудно, 3 — Хорошо, 4 — Легко. */
    async rate(rating) {
        if (!this.revealed || this.busy) return;
        const card = this.current;
        this.error = null;

        if (!this.demo) {
            this.busy = true;
            try {
                const response = await fetch(card.review_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': config.csrf,
                    },
                    body: JSON.stringify({ rating }),
                });
                if (!response.ok) throw new Error(response.status);
                card.intervals = (await response.json()).intervals;
            } catch {
                this.error = 'Не удалось сохранить ответ. Проверьте соединение и попробуйте ещё раз.';
                return;
            } finally {
                this.busy = false;
            }
        }

        this.stats.answers++;
        if (rating > 1) this.stats.correct++;
        if (!this.seen.has(card.id)) {
            this.seen.add(card.id);
            card.is_new ? this.stats.learned++ : this.stats.reviewed++;
        }

        // Невспомненное слово повторяется в конце текущей тренировки
        if (rating === 1) {
            card.is_new = false;
            this.queue.push(card);
        }

        this.next();
    },

    speak() {
        if (!this.current || !('speechSynthesis' in window)) return;
        const utterance = new SpeechSynthesisUtterance(this.current.word);
        utterance.lang = voices[this.current.lang] ?? this.current.lang;
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(utterance);
    },

    onKey(event) {
        if (this.done || event.target.closest('input, textarea, select')) return;
        if (event.code === 'Space') {
            event.preventDefault();
            this.reveal();
        } else if (this.revealed && ['1', '2', '3', '4'].includes(event.key)) {
            this.rate(Number(event.key));
        }
    },

    finish() {
        this.done = true;
        const seconds = Math.round((Date.now() - this.startedAt) / 1000);
        this.elapsed = `${Math.floor(seconds / 60)} мин ${seconds % 60} с`;
    },

    get remaining() {
        return this.queue.length + (this.current ? 1 : 0);
    },

    get progress() {
        return this.total ? Math.round((this.seen.size / this.total) * 100) : 100;
    },

    get accuracy() {
        return this.stats.answers ? Math.round((this.stats.correct / this.stats.answers) * 100) : 0;
    },
});
```

Листинг В.8 — Проверка логина и пароля (app/Http/Requests/Auth/LoginRequest.php)

```php
<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /** Допустимое число неудачных попыток входа в минуту. */
    public const MAX_ATTEMPTS = 5;

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Проверка логина и пароля с ограничением числа попыток.
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $user = User::where('email', mb_strtolower(trim($this->email)))->first();

        // Пароль сравнивается с хэшем, сохранённым в БД
        if ($user === null || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if ($user->is_blocked) {
            throw ValidationException::withMessages(['email' => __('auth.blocked')]);
        }

        RateLimiter::clear($this->throttleKey());
        Auth::login($user, $this->boolean('remember'));
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($this->throttleKey())]),
        ]);
    }

    /** Ключ счётчика попыток: адрес почты + IP-адрес. */
    private function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
```

Листинг В.9 — Посредник проверки роли (app/Http/Middleware/EnsureUserHasRole.php)

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Пропускает запрос, только если роль пользователя входит в список разрешённых.
 * Использование в маршрутах: ->middleware('role:admin')
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! in_array($user->role->code, $roles, true)) {
            abort(403, 'Недостаточно прав для доступа к этой странице.');
        }

        return $next($request);
    }
}
```

Листинг В.10 — Политика доступа к наборам (app/Policies/DeckPolicy.php)

```php
<?php

namespace App\Policies;

use App\Models\Deck;
use App\Models\User;

/**
 * Права доступа к наборам слов.
 */
class DeckPolicy
{
    /** Просмотр: публичный набор — всем; закрытый — автору, изучающим и администратору. */
    public function view(?User $user, Deck $deck): bool
    {
        if ($deck->is_public) {
            return true;
        }

        return $user !== null && ($deck->isOwnedBy($user) || $user->isAdmin() || $user->isStudying($deck));
    }

    /** Изменение набора и его слов — только автор. */
    public function update(User $user, Deck $deck): bool
    {
        return $deck->isOwnedBy($user);
    }

    /** Удаление — автор или администратор (модерация каталога). */
    public function delete(User $user, Deck $deck): bool
    {
        return $deck->isOwnedBy($user) || $user->isAdmin();
    }

    /** Добавить набор в изучаемые можно, если он публичный или свой. */
    public function study(User $user, Deck $deck): bool
    {
        return $deck->is_public || $deck->isOwnedBy($user);
    }

    /** Снять с публикации — автор или администратор. */
    public function unpublish(User $user, Deck $deck): bool
    {
        return $deck->isOwnedBy($user) || $user->isAdmin();
    }
}
```

Листинг В.11 — Импорт слов из файла (app/Services/CardImportService.php)

```php
<?php

namespace App\Services;

use App\Enums\PartOfSpeech;
use App\Imports\RowsImport;
use App\Models\Deck;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Импорт слов в набор из файла CSV или XLSX.
 */
class CardImportService
{
    public const MAX_ROWS = 1000;

    /** Названия столбцов, которые понимает импорт (русские и английские). */
    private const COLUMNS = [
        'word' => ['слово', 'word'],
        'translation' => ['перевод', 'translation'],
        'transcription' => ['транскрипция', 'transcription'],
        'part_of_speech' => ['часть речи', 'part of speech', 'part_of_speech'],
        'example' => ['пример', 'example'],
        'example_translation' => ['перевод примера', 'example translation', 'example_translation'],
    ];

    /**
     * @return array{imported: int, skipped: int, errors: array<int, string>}
     */
    public function import(Deck $deck, UploadedFile $file): array
    {
        $rows = $this->readRows($file);
        $header = array_shift($rows) ?? [];
        $columns = $this->mapColumns($header);

        if (! isset($columns['word'], $columns['translation'])) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => [
                1 => 'В первой строке файла должны быть заголовки столбцов, как минимум «слово» и «перевод». Скачайте шаблон.',
            ]];
        }

        if (count($rows) > self::MAX_ROWS) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => [
                1 => 'В файле больше '.self::MAX_ROWS.' строк. Разделите его на несколько файлов.',
            ]];
        }

        $existing = $deck->cards()->pluck('word')->map(fn ($w) => mb_strtolower($w))->flip();
        $result = ['imported' => 0, 'skipped' => 0, 'errors' => []];
        $toInsert = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2; // номер строки в файле (первая строка — заголовки)
            $data = $this->rowToData($row, $columns);

            if (implode('', $data) === '') {
                continue; // пустая строка
            }

            $validator = Validator::make($data, [
                'word' => ['required', 'string', 'max:100'],
                'translation' => ['required', 'string', 'max:255'],
                'transcription' => ['nullable', 'string', 'max:100'],
                'example' => ['nullable', 'string', 'max:500'],
                'example_translation' => ['nullable', 'string', 'max:500'],
            ]);

            if ($validator->fails()) {
                $result['errors'][$line] = implode(' ', $validator->errors()->all());

                continue;
            }

            $key = mb_strtolower($data['word']);
            if ($existing->has($key)) {
                $result['skipped']++;

                continue;
            }
            $existing->put($key, true);

            $data['part_of_speech'] = PartOfSpeech::fromText($data['part_of_speech'])?->value;
            $data['transcription'] = trim((string) $data['transcription'], ' []/') ?: null;
            $toInsert[] = $data;
        }

        // Все корректные строки сохраняются одной транзакцией
        DB::transaction(function () use ($deck, $toInsert) {
            foreach ($toInsert as $data) {
                $deck->cards()->create($data);
            }
        });
        $result['imported'] = count($toInsert);

        return $result;
    }

    private function readRows(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'xlsx') {
            $import = new RowsImport;
            Excel::import($import, $file, null, \Maatwebsite\Excel\Excel::XLSX);

            return $import->rows;
        }

        // CSV: определяем кодировку (Excel в Windows сохраняет CSV в Windows-1251) и разделитель
        $content = file_get_contents($file->getRealPath());
        $encoding = mb_check_encoding($content, 'UTF-8') ? 'UTF-8' : 'Windows-1251';
        $firstLine = strtok($content, "\n");
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

        $import = new RowsImport($delimiter, $encoding);
        Excel::import($import, $file, null, \Maatwebsite\Excel\Excel::CSV);

        return $import->rows;
    }

    /** Определяет, в каком столбце файла находится каждое поле. */
    private function mapColumns(array $header): array
    {
        $map = [];
        foreach ($header as $index => $title) {
            // Убираем метку BOM и лишние пробелы
            $title = mb_strtolower(trim(str_replace("\u{FEFF}", '', (string) $title)));
            foreach (self::COLUMNS as $field => $names) {
                if (in_array($title, $names, true)) {
                    $map[$field] = $index;
                }
            }
        }

        return $map;
    }

    private function rowToData(array $row, array $columns): array
    {
        $data = [];
        foreach (array_keys(self::COLUMNS) as $field) {
            $value = isset($columns[$field]) ? trim((string) ($row[$columns[$field]] ?? '')) : '';
            $data[$field] = $value === '' ? null : $value;
        }

        return $data;
    }
}
```
