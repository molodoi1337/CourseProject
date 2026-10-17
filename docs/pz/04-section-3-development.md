# 3 РАЗРАБОТКА ПРОГРАММНОГО ОБЕСПЕЧЕНИЯ

## 3.1 Разработка программных модулей

### 3.1.1 Состав программы

Программа состоит из модулей, перечисленных в таблице 3.1. Каждый модуль объединяет классы одной функциональной области: контроллеры принимают запросы, сервисы содержат бизнес-логику, модели работают с базой данных (подраздел 2.2.3). Общий объём исходного кода — около 6900 строк, включая шаблоны страниц, стили, комментарии и тесты. Полные тексты основных модулей приведены в приложении В.

Таблица 3.1 — Программные модули

| Модуль | Основные классы и файлы | Назначение | Строк |
|---|---|---|---|
| Модель данных | `app/Models`, `app/Enums`, `database/migrations` | Таблицы базы данных, модели, перечисления | 765 |
| Аутентификация и профиль | `RegisterController`, `LoginController`, `LoginRequest`, `RegisterRequest`, `ProfileController` | Регистрация, вход, выход, изменение профиля и пароля | 210 |
| Разграничение прав | `EnsureUserHasRole`, `EnsureUserIsActive`, `TrackLastActivity`, `DeckPolicy` | Проверка роли, блокировки и прав на наборы | 124 |
| Каталог, наборы и слова | `CatalogController`, `DeckController`, `CardController`, `DeckRequest`, `CardRequest`, `DashboardController` | Каталог с поиском и фильтрами, добавление, изменение и удаление наборов и слов | 468 |
| Интервальное повторение | `SchedulerInterface`, `Sm2Scheduler`, `CardState`, `ReviewService`, `StudyQueueService`, `StudyController`, `study.js` | Алгоритм SM-2, очередь тренировки, экран тренировки | 479 |
| Статистика и отчёты | `StatsService`, `ReportService`, `StatsController`, `Admin\ReportController`, `charts.js`, шаблоны отчётов | Графики, отчёты в форматах PDF и XLSX | 522 |
| Импорт и экспорт | `CardImportService`, `RowsImport`, `DeckExport`, `TemplateExport`, `ProgressReportExport`, `ArraySheet` | Загрузка слов из CSV и XLSX, выгрузка наборов в CSV, XLSX и JSON | 486 |
| Администрирование | `Admin\DashboardController`, `UserController`, `DeckController`, `LanguageController`, `CategoryController` | Пользователи, справочники, модерация каталога | 376 |
| Интерфейс | `resources/views`, `resources/css`, `resources/js/app.js` | Шаблоны страниц, компоненты, стили | 1700 |
| Начальные данные | `database/seeders`, `database/factories`, `database/tools` | Справочники, демонстрационные данные, общий словарь | 616 |
| Тесты | `tests/Unit`, `tests/Feature` | Модульные и функциональные тесты | 1118 |

### 3.1.2 Модуль интервального повторения

Центральная часть программы — расчёт интервалов по алгоритму SM-2 (подраздел 1.1.2). Алгоритм реализован в классе `Sm2Scheduler` (листинг 3.1). Метод `schedule()` получает текущее состояние карточки — объект `CardState` с числом успешных повторений n, интервалом I и коэффициентом лёгкости EF — и оценку ответа, а возвращает новое состояние. Метод не обращается к базе данных и не изменяет входные данные, поэтому его поведение полностью проверяется модульными тестами.

Листинг 3.1 — Методы schedule() и nextEaseFactor() класса Sm2Scheduler (app/Services/Srs/Sm2Scheduler.php)

```php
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
```

Оценка, выбранная пользователем, переводится в качество ответа q методом `quality()` перечисления `Rating`: «Снова» — 1, «Трудно» — 3, «Хорошо» — 4, «Легко» — 5. Формула коэффициента лёгкости в методе `nextEaseFactor()` записана так же, как в описании алгоритма [5]. Результат округляется до двух знаков, потому что в базе данных коэффициент хранится в типе DECIMAL(4,2).

Перед округлением интервала вверх произведение I · EF округляется до шести знаков после запятой. Это защищает от погрешности вычислений с плавающей точкой: например, 75 · 1,36 в двоичной арифметике равно 102,00000000000001, и функция `ceil()` без предварительного округления вернула бы 103 дня вместо 102. Этот случай проверяется отдельным модульным тестом (подраздел 4.1).

Пример расчёта для последовательности ответов приведён в таблице 3.2. Значения получены выполнением класса `Sm2Scheduler` и совпадают с ручным расчётом по формулам.

Таблица 3.2 — Пример расчёта параметров карточки

| № | Оценка (q) | n | EF | Расчёт интервала | I, дней |
|:-:|---|:-:|:-:|---|:-:|
| 1 | «Хорошо» (4) | 0 → 1 | 2,50 | I(1) = 1 | 1 |
| 2 | «Хорошо» (4) | 1 → 2 | 2,50 | I(2) = 6 | 6 |
| 3 | «Легко» (5) | 2 → 3 | 2,50 → 2,60 | 6 · 2,60 = 15,6 → 16 | 16 |
| 4 | «Трудно» (3) | 3 → 4 | 2,60 → 2,46 | 16 · 2,46 = 39,36 → 40 | 40 |
| 5 | «Снова» (1) | 4 → 0 | 2,46 | повторение заново | 1 |
| 6 | «Хорошо» (4) | 0 → 1 | 2,46 | I(1) = 1 | 1 |
| 7 | «Хорошо» (4) | 1 → 2 | 2,46 | I(2) = 6 | 6 |
| 8 | «Хорошо» (4) | 2 → 3 | 2,46 | 6 · 2,46 = 14,76 → 15 | 15 |

Сохранение результата выполняет сервис `ReviewService` (листинг 3.2). Он загружает прогресс карточки (или создаёт новый объект, если слово показывается впервые), вызывает алгоритм через интерфейс `SchedulerInterface`, увеличивает счётчик забываний при оценке «Снова», вычисляет дату следующего повторения и добавляет запись в журнал повторений. Обе записи сохраняются в одной транзакции.

Листинг 3.2 — Метод review() класса ReviewService (app/Services/Srs/ReviewService.php)

```php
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
```

### 3.1.3 Работа с базой данных

Работа с базой данных выполняется через ORM Eloquent: запросы строятся методами PHP, а фреймворк формирует из них SQL-запросы с параметрами. Значения, введённые пользователем, передаются в СУБД отдельно от текста запроса, поэтому SQL-инъекция невозможна.

Очередь тренировки формирует сервис `StudyQueueService` (листинг 3.3). Сначала выбираются карточки, срок повторения которых наступил, затем новые карточки — те, для которых у пользователя ещё нет записи прогресса. Количество новых карточек ограничено дневным лимитом за вычетом слов, начатых сегодня.

Листинг 3.3 — Формирование очереди тренировки (app/Services/StudyQueueService.php)

```php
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
```

SQL-запросы, которые Eloquent формирует по этому коду, получены из журнала запросов и приведены в листинге 3.4. Вместо знаков «?» СУБД подставляет параметры: идентификатор пользователя, номера изучаемых наборов и текущее время. Условие на пользователя в первом запросе стоит в предложении JOIN, чтобы соединение шло только с прогрессом текущего пользователя. Новые карточки выбираются подзапросом NOT EXISTS.

Листинг 3.4 — SQL-запросы формирования очереди тренировки

```sql
-- карточки, срок повторения которых наступил
select `cards`.* from `cards`
  inner join `card_progress` on `card_progress`.`card_id` = `cards`.`id`
    and `card_progress`.`user_id` = ?
  where `cards`.`deck_id` in (?, ?, ?, ?) and `card_progress`.`due_at` <= ?
  order by `card_progress`.`due_at` asc limit 200

-- сколько новых слов пользователь начал сегодня
select count(*) as `aggregate` from `card_progress` where `user_id` = ? and `created_at` >= ?

-- новые карточки в пределах дневного лимита
select * from `cards` where `cards`.`deck_id` in (?, ?, ?, ?)
  and not exists (select * from `card_progress`
    where `cards`.`id` = `card_progress`.`card_id` and `user_id` = ?)
  order by `cards`.`deck_id` asc, `cards`.`id` asc limit 10
```

Поиск, фильтрация и сортировка списков реализованы однотипно. В листинге 3.5 приведён метод каталога наборов. Каждое условие добавляется методом `when()` только тогда, когда пользователь заполнил соответствующий фильтр. Поле сортировки нельзя передать в SQL-запрос как параметр, поэтому оно проверяется по списку разрешённых значений: неизвестное значение заменяется сортировкой по дате публикации. Метод `withQueryString()` сохраняет условия поиска в ссылках постраничной навигации. Поиск по названию вынесен в локальную область видимости модели `Deck` (листинг 3.6).

Листинг 3.5 — Поиск, фильтрация и сортировка каталога (app/Http/Controllers/CatalogController.php)

```php
public function index(Request $request): View
{
    // Сортировка: разрешены только известные поля, иначе — по дате публикации
    $sort = in_array($request->sort, self::SORTS, true) ? $request->sort : 'published_at';
    $dir = $request->dir === 'asc' ? 'asc' : 'desc';
    $levels = array_values(array_intersect((array) $request->input('levels', []), array_column(Level::cases(), 'value')));

    $decks = Deck::published()
        ->with(['language', 'category', 'owner'])
        ->withCount(['cards', 'learners'])
        ->search($request->q)
        ->when($request->filled('language'), fn ($q) => $q->where('language_id', $request->integer('language')))
        ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->integer('category')))
        ->when($levels, fn ($q) => $q->whereIn('level', $levels))
        ->orderBy($sort, $dir)
        ->orderBy('id')
        ->paginate(20)
        ->withQueryString();

    return view('catalog.index', [
        'decks' => $decks,
        'languages' => Language::orderBy('name')->get(),
        'categories' => Category::orderBy('name')->get(),
        'levels' => Level::cases(),
        'selectedLevels' => $levels,
        'studiedIds' => $request->user()?->studiedDecks()->pluck('decks.id')->all() ?? [],
    ]);
}
```

Листинг 3.6 — Области видимости модели Deck (app/Models/Deck.php)

```php
/** Только опубликованные в каталоге наборы. */
#[Scope]
protected function published(Builder $query): void
{
    $query->where('is_public', true);
}

/** Поиск по названию и описанию. */
#[Scope]
protected function search(Builder $query, ?string $term): void
{
    $term = trim((string) $term);
    if ($term === '') {
        return;
    }

    $query->where(function (Builder $q) use ($term) {
        $q->where('title', 'like', "%{$term}%")
            ->orWhere('description', 'like', "%{$term}%");
    });
}
```

### 3.1.4 Обмен данными между браузером и сервером

Тренировка проходит без перезагрузки страницы. При открытии страницы сервер передаёт очередь карточек в формате JSON внутри HTML-кода, а после каждой оценки браузер отправляет запрос, описанный в таблице 3.3.

Таблица 3.3 — Запрос сохранения ответа на тренировке

| Параметр | Значение |
|---|---|
| Метод и адрес | POST /study/cards/{card}/review |
| Заголовки | Content-Type: application/json, Accept: application/json, X-CSRF-TOKEN |
| Тело запроса | `{"rating": 3}` — оценка от 1 до 4 |
| Успешный ответ | 200 OK, `{"interval_days": 1, "due": "16 октября 2026", "intervals": {"1": "1 дн.", "2": "6 дн.", "3": "6 дн.", "4": "6 дн."}}` |
| Ошибки | 403 — набор не изучается пользователем; 419 — запрос не прошёл защиту от подделки (отправлен с чужого сайта или с устаревшим токеном); 422 — недопустимая оценка |

В ответе поле `intervals` содержит подписи для четырёх кнопок на случай, если карточку придётся показать повторно. Обработка запроса на сервере приведена в листинге 3.7, отправка запроса из браузера — в листинге 3.8.

Листинг 3.7 — Обработка оценки на сервере (app/Http/Controllers/StudyController.php)

```php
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
```

Листинг 3.8 — Отправка оценки из браузера (resources/js/study.js)

```javascript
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
```

### 3.1.5 Подходы к программированию и стандарты кодирования

При разработке применялись следующие подходы:

- строгая типизация: у параметров и результатов всех методов указаны типы, ограниченные наборы значений (оценка, статус, уровень, часть речи) описаны перечислениями PHP;
- «тонкие» контроллеры: контроллер только принимает запрос, проверяет права и вызывает сервис, бизнес-логика находится в классах папки `app/Services`;
- внедрение зависимостей: сервисы получают нужные объекты через конструктор, а контейнер Laravel создаёт их автоматически;
- проверка входных данных отдельными классами запросов (`FormRequest`) до выполнения действия;
- комментарии на русском языке к неочевидным решениям (например, к округлению в алгоритме, к составу очереди тренировки, к определению кодировки при импорте);
- хранение истории изменений в системе контроля версий Git с отдельным коммитом на каждый завершённый этап работы.

Соответствие кода стандарту оформления PSR-12 [31] проверяется утилитой Laravel Pint, которая входит в состав проекта. Команда `./vendor/bin/pint --test` проверяет все файлы без изменения. При первой проверке отклонения от стандарта были найдены в 16 файлах: порядок перечисления интерфейсов, вид кавычек, отсутствие пустой строки перед оператором `continue`. Они исправлены командой `./vendor/bin/pint`, повторная проверка завершилась без замечаний.

## 3.2 Реализация интерфейса пользователя

### 3.2.1 Используемые технологии

Технологии реализации интерфейса перечислены в таблице 3.4.

Таблица 3.4 — Технологии реализации интерфейса

| Технология | Назначение |
|---|---|
| Blade | Шаблоны страниц: общие макеты (`layouts.app`, `layouts.auth`), компоненты (`x-filter-bar`, `x-sort-link`, `x-badge` и другие), автоматическое экранирование выводимых данных |
| Tailwind CSS 4 [19] | Оформление: переменные темы (цвета, шрифт), служебные классы, собственные классы компонентов |
| Alpine.js 3 [20] | Интерактивность без перезагрузки: меню, раскрывающиеся списки, экран тренировки, автоматическое применение фильтров |
| Chart.js 4 [21] | Графики на страницах статистики |
| Lucide [23] | Иконки, в сборку включаются только используемые |
| IBM Plex Sans [22] | Шрифт интерфейса, файлы шрифта входят в сборку |
| Web Speech API [24] | Озвучивание слова на экране тренировки |
| Vite | Сборка стилей и сценариев; в имена файлов добавляется хэш содержимого, поэтому браузер не использует устаревшую версию из кэша |

### 3.2.2 Настройка стилей

Цвета и шрифт интерфейса заданы в одном месте — в блоке `@theme` файла стилей (листинг 3.9). Tailwind CSS создаёт по каждой переменной служебные классы: например, переменная `--color-primary` даёт классы `bg-primary`, `text-primary`, `border-primary`. Повторяющиеся сочетания классов собраны в собственные классы компонентов (`.btn`, `.card`, `.table`, `.badge`) в слое `components`, поэтому шаблоны остаются короткими, а одинаковые элементы выглядят одинаково на всех страницах. Чтобы изменить, например, основной цвет приложения, достаточно изменить одну переменную.

Листинг 3.9 — Фрагмент файла стилей (resources/css/app.css)

```css
@theme {
    --font-sans: 'IBM Plex Sans', system-ui, 'Segoe UI', Arial, sans-serif;

    --color-page: #F5F7FA;          /* фон страницы */
    --color-surface: #FFFFFF;       /* карточки, таблицы, формы */
    --color-ink: #1F2A37;           /* основной текст, шапка */
    --color-muted: #667085;         /* второстепенный текст */
    --color-line: #E4E7EC;          /* рамки и разделители */

    --color-primary: #2F6FED;       /* основные действия, ссылки */
    --color-primary-hover: #2558C9;
    --color-primary-ink: #2558C9;   /* текст на светлом фоне: ссылки, значки, активное меню */
    --color-primary-soft: #EAF1FE;

    --color-success: #12B76A;       /* выучено, правильный ответ */
    --color-success-ink: #067647;
    --color-success-soft: #E7F8EF;

    --color-warning: #F79009;       /* к повторению, «Трудно» */
    --color-warning-ink: #B54708;
    --color-warning-soft: #FEF4E6;

    --color-danger: #D92D20;        /* ошибки, удаление, «Снова» */
    --color-danger-ink: #B42318;
    --color-danger-soft: #FDECEA;
}
```

```css
.btn {
    @apply inline-flex h-9 items-center justify-center gap-2 rounded-md border px-4 text-sm font-medium whitespace-nowrap
        no-underline transition-colors hover:no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40
        disabled:cursor-not-allowed disabled:opacity-50;
}
.btn-primary { @apply border-primary bg-primary text-white hover:bg-primary-hover; }
.btn-secondary { @apply border-line bg-surface text-ink hover:bg-page; }
.btn-danger { @apply border-line bg-surface text-danger-ink hover:border-danger hover:bg-danger-soft; }
.btn-ghost { @apply border-transparent bg-transparent text-muted hover:bg-page hover:text-ink; }
```

### 3.2.3 Шаблоны и компоненты

Каждая страница построена на общем макете `layouts.app`, который выводит шапку, боковое меню по роли пользователя, «хлебные крошки», заголовок и сообщения. Страница передаёт в макет только заголовок, «хлебные крошки», кнопки действий и своё содержимое. Повторяющиеся элементы оформлены компонентами Blade. В листинге 3.10 приведён компонент заголовка столбца с сортировкой: он формирует ссылку с параметрами `sort` и `dir`, сохраняя остальные условия поиска, и показывает значок направления сортировки.

Листинг 3.10 — Компонент заголовка столбца с сортировкой (resources/views/components/sort-link.blade.php)

```blade
{{-- Заголовок столбца таблицы с сортировкой по возрастанию/убыванию --}}
@props(['column', 'label', 'default' => false, 'defaultDir' => 'asc'])
@php
    $active = request('sort') === $column || (! request('sort') && $default);
    $dir = request('dir', $defaultDir);
    $next = $active && $dir === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['sort' => $column, 'dir' => $next, 'page' => null]);
@endphp
<a href="{{ $url }}" class="inline-flex items-center gap-1 text-muted no-underline hover:text-ink hover:no-underline {{ $active ? 'text-ink' : '' }}">
    {{ $label }}
    @if ($active)
        <x-icon :name="$dir === 'asc' ? 'arrow-up' : 'arrow-down'" class="size-3.5" />
    @else
        <x-icon name="arrow-up-down" class="size-3.5 opacity-50" />
    @endif
</a>
```

Компонент панели фильтров (листинг 3.11) реализует автоматическое применение фильтров. При изменении выпадающего списка, флажка или переключателя форма отправляется через 0,4 секунды. Задержка позволяет отметить несколько флажков подряд, и страница обновится один раз. Пустые поля перед отправкой отключаются, поэтому не попадают в адрес страницы.

Листинг 3.11 — Автоматическое применение фильтров (resources/views/components/filter-bar.blade.php)

```blade
<form method="GET"
      x-data
      @change.debounce.400ms="if ($event.target.matches('select, input[type=checkbox], input[type=radio]')) $el.requestSubmit()"
      @submit="[...$el.elements].forEach(e => { if (e.name && e.value === '') e.disabled = true })"
      @pageshow.window="[...$el.elements].forEach(e => e.disabled = false)"
      {{ $attributes->merge(['class' => 'card mb-4 flex flex-wrap items-end gap-3 p-4']) }}>
```

### 3.2.4 Графики

Данные для графиков готовит контроллер: сервис статистики выполняет запрос с группировкой повторений по дням (листинг 3.12), контроллер преобразует результат в подписи и ряды значений и передаёт их в шаблон. Шаблон записывает настройки графика в атрибут `data-chart` элемента `canvas`, а сценарий `charts.js` находит такие элементы и строит графики библиотекой Chart.js, подставляя цвета из палитры приложения.

Листинг 3.12 — Подсчёт повторений по дням (app/Services/StatsService.php)

```php
/**
 * Количество повторений и правильных ответов по дням за период.
 *
 * @return Collection<string, array{total: int, correct: int}> дата Y-m-d => значения
 */
public function reviewsByDay(User $user, CarbonInterface $from, CarbonInterface $to): Collection
{
    $rows = Review::query()
        ->where('user_id', $user->id)
        ->whereBetween('reviewed_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
        ->selectRaw('DATE(reviewed_at) as day, COUNT(*) as total, SUM(CASE WHEN rating > ? THEN 1 ELSE 0 END) as correct', [Rating::Again->value])
        ->groupBy('day')
        ->get()
        ->keyBy('day');

    return collect(CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()))
        ->mapWithKeys(function ($date) use ($rows) {
            $row = $rows->get($date->format('Y-m-d'));

            return [$date->format('Y-m-d') => [
                'total' => (int) ($row->total ?? 0),
                'correct' => (int) ($row->correct ?? 0),
            ]];
        });
}
```

## 3.3 Разграничение прав доступа пользователей

### 3.3.1 Регистрация и вход

При регистрации данные проверяются классом `RegisterRequest`: имя обязательно, адрес электронной почты должен быть корректным и уникальным, пароль — не короче 8 символов, содержать буквы и цифры и совпадать с подтверждением. Новый пользователь всегда получает роль «Ученик» (листинг 3.13). Пароль хэшируется алгоритмом bcrypt автоматически: в модели `User` для поля `password` задано приведение типа `hashed`.

Листинг 3.13 — Регистрация пользователя (app/Http/Controllers/Auth/RegisterController.php)

```php
/**
 * Регистрация: новый пользователь всегда получает роль «Ученик».
 */
public function store(RegisterRequest $request): RedirectResponse
{
    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => $request->password, // хэшируется моделью (cast 'hashed')
        'role_id' => Role::idByCode(Role::LEARNER),
    ]);

    Auth::login($user);
    $request->session()->regenerate();

    return redirect()->route('dashboard')->with('success', 'Добро пожаловать в «Лексикон»! Выберите набор слов в каталоге или создайте свой.');
}
```

Проверка логина и пароля выполняется методом `authenticate()` класса `LoginRequest` (листинг 3.14). Введённый пароль сравнивается с хэшем из базы данных функцией `Hash::check()`. Неудачные попытки подсчитываются ограничителем `RateLimiter`: после пяти ошибок в течение минуты для пары «адрес почты — IP-адрес» вход временно запрещается. Заблокированный пользователь получает сообщение о блокировке. После успешного входа контроллер обновляет идентификатор сессии, что защищает от атаки фиксации сессии.

Листинг 3.14 — Проверка логина и пароля (app/Http/Requests/Auth/LoginRequest.php)

```php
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
```

### 3.3.2 Проверка роли

Доступ к страницам ограничивается на уровне маршрутов (листинг 3.15). Маршруты, доступные всем, объявлены без ограничений; маршруты входа и регистрации — в группе с посредником `guest`; страницы ученика — с посредником `auth`; страницы администратора — с посредниками `auth` и `role:admin`.

Листинг 3.15 — Группы маршрутов (routes/web.php, фрагмент)

```php
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});
```

```php
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    // ... наборы, слова, тренировка, статистика, импорт и экспорт
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    // ... пользователи, модерация, справочники, отчёты
});
```

Посредник `role` (листинг 3.16) сравнивает код роли пользователя со списком разрешённых и при несовпадении завершает запрос с кодом 403. Посредник `EnsureUserIsActive` проверяет при каждом запросе, не заблокирован ли пользователь. Если администратор заблокировал учётную запись во время работы пользователя, сессия завершается при следующем же запросе.

Листинг 3.16 — Посредники проверки роли и блокировки (app/Http/Middleware)

```php
public function handle(Request $request, Closure $next, string ...$roles): Response
{
    $user = $request->user();

    if ($user === null || ! in_array($user->role->code, $roles, true)) {
        abort(403, 'Недостаточно прав для доступа к этой странице.');
    }

    return $next($request);
}
```

```php
public function handle(Request $request, Closure $next): Response
{
    if ($request->user()?->is_blocked) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => __('auth.blocked')]);
    }

    return $next($request);
}
```

### 3.3.3 Права на отдельные записи

Проверки роли недостаточно: ученик не должен изменять наборы других учеников. Права на конкретный набор описаны политикой `DeckPolicy` (листинг 3.17). Контроллеры вызывают её методом `Gate::authorize()` перед каждым действием, например `Gate::authorize('update', $deck)` в начале методов изменения набора и его слов. Если проверка не пройдена, пользователь получает ответ 403.

Листинг 3.17 — Политика доступа к наборам (app/Policies/DeckPolicy.php)

```php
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
```

Разграничение прав дополнительно отражено в интерфейсе: пункты меню администратора выводятся только администратору, кнопки изменения и удаления — только автору набора. Скрытие кнопок служит удобству, а безопасность обеспечивают проверки на сервере, поэтому прямой переход по адресу закрытой страницы также завершается ошибкой 403. Это проверяется функциональными тестами (подраздел 4.1).

### 3.3.4 Защита от распространённых атак

Меры защиты, реализованные в приложении, сведены в таблицу 3.5.

Таблица 3.5 — Меры защиты данных

| Угроза [12] | Мера защиты | Реализация |
|---|---|---|
| SQL-инъекция | Параметризованные запросы, проверка поля сортировки по списку | Eloquent, константы `SORTS` в контроллерах |
| Межсайтовое выполнение сценариев (XSS) | Экранирование всех выводимых данных | Конструкция `{{ }}` в Blade, `@js()` для данных JavaScript |
| Подделка запроса (CSRF) | Изменяющий запрос принимается, только если отправлен со страницы самого приложения: это видно по заголовку Sec-Fetch-Site, который ставит браузер; для браузеров без этого заголовка — токен в каждой форме и запросе | Посредник `PreventRequestForgery`, `@csrf`, заголовок X-CSRF-TOKEN |
| Подбор пароля | Не более 5 неудачных попыток в минуту | `RateLimiter` в `LoginRequest` |
| Кража паролей из БД | Хранение только хэша | bcrypt, приведение `hashed` в модели `User` |
| Фиксация сессии | Новый идентификатор сессии после входа | `session()->regenerate()` |
| Доступ к чужим данным | Проверка прав на каждую запись | `DeckPolicy`, проверка `isStudying()` при тренировке |
| Загрузка опасных файлов | Проверка типа и размера, файл не сохраняется | Правила `mimes:csv,txt,xlsx` и `max:2048` |
| Раскрытие технических сведений | Отключение подробных ошибок | `APP_DEBUG=false` в файле `.env` на рабочем сервере |

## 3.4 Экспорт и импорт данных

### 3.4.1 Состав функций

Функции импорта, экспорта и формирования отчётов перечислены в таблице 3.6. Для работы с электронными таблицами используется библиотека Laravel Excel [25], для формирования PDF — laravel-dompdf [26].

Таблица 3.6 — Импорт, экспорт и отчёты

| Функция | Формат | Класс | Кто использует |
|---|---|---|---|
| Импорт слов в набор | CSV, XLSX | `CardImportService`, `RowsImport` | Автор набора |
| Шаблон файла импорта | CSV, XLSX | `TemplateExport` | Ученик |
| Экспорт набора | CSV, XLSX | `DeckExport` | Ученик |
| Экспорт набора | JSON | `ExportController` | Ученик |
| Отчёт о прогрессе | PDF | `StatsController`, шаблон `reports/progress` | Ученик |
| Отчёт о прогрессе | XLSX, три листа | `ProgressReportExport` | Ученик |
| Сводный отчёт по пользователям | PDF, XLSX | `Admin\ReportController`, `ReportService` | Администратор |
| Список пользователей | CSV | `Admin\UserController::export()` | Администратор |
| Графики статистики | на странице | `StatsController`, `charts.js` | Ученик, администратор |

### 3.4.2 Импорт слов

Импорт выполняет сервис `CardImportService`. Файлы CSV, сохранённые русской версией Excel, часто имеют кодировку Windows-1251 и разделитель «;», а файлы из других программ — UTF-8 и разделитель «,». Поэтому кодировка определяется проверкой содержимого на соответствие UTF-8, а разделитель — по первой строке файла (листинг 3.18).

Листинг 3.18 — Чтение строк файла импорта (app/Services/CardImportService.php)

```php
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
```

Дальнейшая обработка выполняется в методе `import()`:

1. По первой строке определяется, в каком столбце находится каждое поле. Распознаются русские и английские заголовки, поэтому файл, выгруженный из приложения, можно загрузить обратно.
2. Каждая строка проверяется на заполнение обязательных полей (слово и перевод) и допустимую длину полей — с теми же ограничениями, что и в форме добавления слова. Строки с ошибками не загружаются, а номер строки и текст ошибки выводятся пользователю.
3. Слова, которые уже есть в наборе, пропускаются без учёта регистра букв.
4. Название части речи («существительное» или «noun») приводится к значению перечисления `PartOfSpeech`, у транскрипции удаляются квадратные скобки.
5. Все корректные строки сохраняются в одной транзакции.

### 3.4.3 Экспорт набора

Экспорт в CSV и XLSX выполняет класс `DeckExport` (листинг 3.19). Он реализует интерфейсы библиотеки Laravel Excel: `FromCollection` — источник данных, `WithHeadings` — строка заголовков, `WithMapping` — преобразование карточки в строку таблицы, `WithCustomCsvSettings` — параметры CSV. Заголовки столбцов совпадают с ожидаемыми при импорте. CSV сохраняется с разделителем «;» и меткой порядка байтов (BOM), благодаря которой русская версия Excel правильно определяет кодировку.

Листинг 3.19 — Экспорт набора слов (app/Exports/DeckExport.php)

```php
public function collection(): Enumerable
{
    return $this->deck->cards()->orderBy('id')->get();
}

/** @param Card $card */
public function map(mixed $card): array
{
    return [
        $card->word,
        $card->translation,
        $card->transcription,
        $card->part_of_speech?->label(),
        $card->example,
        $card->example_translation,
    ];
}

/** CSV с разделителем «;» и меткой BOM корректно открывается в русской версии Excel. */
public function getCsvSettings(): array
{
    return ['delimiter' => ';', 'use_bom' => true];
}
```

Экспорт в формат JSON выполняется без библиотеки. Контроллер собирает массив со сведениями о наборе и списком карточек и передаёт его функции `json_encode()` с флагами `JSON_UNESCAPED_UNICODE` (русские буквы записываются как есть) и `JSON_PRETTY_PRINT` (файл с отступами удобно читать).

### 3.4.4 Отчёты

Отчёт о прогрессе формирует контроллер статистики (листинг 3.20). Данные для отчёта собирает сервис `ReportService`: сводные показатели, количество слов по статусам, повторения по дням и список трудных слов. Для формата PDF эти данные передаются в шаблон Blade `reports/progress`, который библиотека dompdf преобразует в документ. Шаблон отчёта использует шрифт DejaVu Sans с поддержкой кириллицы, а повторения по дням изображены горизонтальными полосами, длина которых вычисляется в шаблоне. Для формата XLSX класс `ProgressReportExport` формирует книгу из трёх листов: «Сводка», «По дням» и «Трудные слова».

Листинг 3.20 — Формирование отчёта о прогрессе (app/Http/Controllers/StatsController.php)

```php
public function report(Request $request, string $format, ReportService $reports): Response
{
    $data = $request->validate([
        'from' => ['required', 'date', 'before_or_equal:to'],
        'to' => ['required', 'date', 'before_or_equal:today'],
    ]);
    $from = Carbon::parse($data['from']);
    $to = Carbon::parse($data['to']);

    $report = $reports->progress($request->user(), $from, $to);
    $fileName = 'otchet-o-progresse-'.$to->format('Y-m-d').'.'.$format;

    if ($format === 'xlsx') {
        return Excel::download(new ProgressReportExport($report), $fileName);
    }

    return Pdf::loadView('reports.progress', $report)->download($fileName);
}
```

Первая страница отчёта в формате PDF показана на рисунке 3.1.

![Рисунок 3.1](../images/report-progress-pdf.png)

Рисунок 3.1 — Отчёт о прогрессе в формате PDF (первая страница)

### 3.4.5 Загрузка общего словаря

Для наполнения каталога использован список из 7977 английских слов с переводом и транскрипцией в формате JSON. Анализ списка показал, что он собран из разных источников и содержит ошибки, поэтому перед загрузкой данные проходят подготовку скриптом `database/tools/prepare_words.py`. Результаты подготовки приведены в таблице 3.7.

Таблица 3.7 — Подготовка общего словаря

| Проблема в исходных данных | Обработка | Результат |
|---|---|---|
| Имена персонажей и названия городов (Emma, Hermione, Moscow) | Исключены по списку | Исключено 164 записи |
| Ошибочные записи (обрывки, машинный перевод вроде «superserver — суперприслуга») | Исключены по списку | Исключено 16 записей |
| Перевод совпадает со словом | Исключены | Исключено 2 записи |
| Обычные слова с заглавной буквы (Science, Polish = «лак») | Приведены к строчным; страны, месяцы, дни недели и языки оставлены с заглавной | — |
| Латинские буквы вместо русских («cовет») | Заменены на русские | Исправлено 6 переводов |
| Служебные маски подсказок («**l****») | Удалены | Исправлено 8 переводов |
| Лишние пробелы, нет пробела после запятой | Удалены, добавлены | Исправлено более 1000 переводов |
| Транскрипция в разных системах записи (' и :, ˈ и ː, ā и CH) | Приведена к записи IPA, американская запись удалена | — |
| Нет уровня владения языком | Определён по частоте употребления слова (шкала Zipf библиотеки wordfreq [32]) | Уровни A1–C2 |

После подготовки в словаре 7795 слов. Слова каждого уровня разбиты поровну на наборы не более чем по 200 слов, внутри уровня — от самых частых к редким. Получилось 42 публичных набора «Общая лексика» по 172–194 слова. Наборы создаёт класс `VocabularySeeder`. Слова одного набора добавляются одним запросом `INSERT` со всеми строками, поэтому загрузка всего словаря занимает менее 0,3 секунды. Правильность загрузки проверяется функциональными тестами: все слова словаря попадают в наборы, ни один набор не превышает 200 слов, повторный запуск не создаёт дубликатов.

Определение уровня по частоте употребления — приближённый метод: часто встречающиеся слова получают более низкий уровень, чем редкие. Для бытовой лексики уровень может оказаться завышенным (например, «sheep» — B1), поэтому в описании этих наборов указано, что уровень определён автоматически.
