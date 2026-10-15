# ПРИЛОЖЕНИЕ Б

(справочное)

## Структура таблиц базы данных

Обозначения: PK — первичный ключ, FK — внешний ключ, UK — уникальный ключ. Все таблицы используют механизм хранения InnoDB и кодировку utf8mb4 со сравнением строк utf8mb4_unicode_ci.

Таблица Б.1 — Структура таблицы roles (роли пользователей)

| Поле | Тип данных | Обязательное | Ключ | По умолчанию | Описание |
|---|---|:-:|---|---|---|
| id | BIGINT UNSIGNED | да | PK | автоувеличение | Идентификатор роли |
| code | VARCHAR(20) | да | UK |  | Код роли (learner, admin), используется при проверке прав |
| name | VARCHAR(50) | да |  |  | Название роли в интерфейсе |

Таблица Б.2 — Структура таблицы users (пользователи)

| Поле | Тип данных | Обязательное | Ключ | По умолчанию | Описание |
|---|---|:-:|---|---|---|
| id | BIGINT UNSIGNED | да | PK | автоувеличение | Идентификатор пользователя |
| role_id | BIGINT UNSIGNED | да | FK → roles.id, ON DELETE RESTRICT |  | Роль пользователя |
| name | VARCHAR(100) | да |  |  | Имя |
| email | VARCHAR(255) | да | UK |  | Адрес электронной почты (логин) |
| password | VARCHAR(255) | да |  |  | Хэш пароля, полученный алгоритмом bcrypt |
| is_blocked | TINYINT(1), логический | да |  | 0 | Признак блокировки учётной записи |
| daily_new_limit | TINYINT UNSIGNED | да |  | 10 | Сколько новых слов в день добавлять в тренировку (0–50) |
| last_active_at | TIMESTAMP | нет |  |  | Время последней активности |
| remember_token | VARCHAR(100) | нет |  |  | Токен функции «Запомнить меня» |
| created_at | TIMESTAMP | нет |  |  | Дата и время регистрации |
| updated_at | TIMESTAMP | нет |  |  | Дата и время последнего изменения |

Таблица Б.3 — Структура таблицы languages (справочник изучаемых языков)

| Поле | Тип данных | Обязательное | Ключ | По умолчанию | Описание |
|---|---|:-:|---|---|---|
| id | BIGINT UNSIGNED | да | PK | автоувеличение | Идентификатор языка |
| code | VARCHAR(5) | да | UK |  | Код языка по ISO 639-1, используется для озвучивания |
| name | VARCHAR(50) | да | UK |  | Название языка |
| created_at | TIMESTAMP | нет |  |  | Дата и время создания записи |
| updated_at | TIMESTAMP | нет |  |  | Дата и время изменения записи |

Таблица Б.4 — Структура таблицы categories (справочник тематических категорий)

| Поле | Тип данных | Обязательное | Ключ | По умолчанию | Описание |
|---|---|:-:|---|---|---|
| id | BIGINT UNSIGNED | да | PK | автоувеличение | Идентификатор категории |
| name | VARCHAR(60) | да | UK |  | Название категории |
| created_at | TIMESTAMP | нет |  |  | Дата и время создания записи |
| updated_at | TIMESTAMP | нет |  |  | Дата и время изменения записи |

Таблица Б.5 — Структура таблицы decks (наборы слов)

| Поле | Тип данных | Обязательное | Ключ | По умолчанию | Описание |
|---|---|:-:|---|---|---|
| id | BIGINT UNSIGNED | да | PK | автоувеличение | Идентификатор набора |
| user_id | BIGINT UNSIGNED | да | FK → users.id, ON DELETE CASCADE |  | Автор набора |
| language_id | BIGINT UNSIGNED | да | FK → languages.id, ON DELETE RESTRICT |  | Изучаемый язык |
| category_id | BIGINT UNSIGNED | нет | FK → categories.id, ON DELETE SET NULL |  | Тематическая категория |
| title | VARCHAR(120) | да |  |  | Название набора |
| description | VARCHAR(500) | нет |  |  | Описание набора |
| level | ENUM('A1' … 'C2') | нет |  |  | Уровень по шкале CEFR |
| is_public | TINYINT(1), логический | да |  | 0 | Признак публикации в каталоге |
| published_at | TIMESTAMP | нет |  |  | Дата и время публикации |
| created_at | TIMESTAMP | нет |  |  | Дата и время создания |
| updated_at | TIMESTAMP | нет |  |  | Дата и время изменения |

Составные ключи и индексы: индекс (is_public, language_id).

Таблица Б.6 — Структура таблицы cards (карточки)

| Поле | Тип данных | Обязательное | Ключ | По умолчанию | Описание |
|---|---|:-:|---|---|---|
| id | BIGINT UNSIGNED | да | PK | автоувеличение | Идентификатор карточки |
| deck_id | BIGINT UNSIGNED | да | FK → decks.id, ON DELETE CASCADE |  | Набор, в который входит слово |
| word | VARCHAR(100) | да |  |  | Иностранное слово или выражение |
| translation | VARCHAR(255) | да |  |  | Перевод |
| transcription | VARCHAR(100) | нет |  |  | Транскрипция (без квадратных скобок) |
| part_of_speech | VARCHAR(20) | нет |  |  | Код части речи (noun, verb и т. д.) |
| example | VARCHAR(500) | нет |  |  | Пример употребления |
| example_translation | VARCHAR(500) | нет |  |  | Перевод примера |
| created_at | TIMESTAMP | нет |  |  | Дата и время добавления слова |
| updated_at | TIMESTAMP | нет |  |  | Дата и время изменения |

Составные ключи и индексы: уникальный ключ (deck_id, word).

Таблица Б.7 — Структура таблицы deck_user (изучаемые наборы пользователей)

| Поле | Тип данных | Обязательное | Ключ | По умолчанию | Описание |
|---|---|:-:|---|---|---|
| id | BIGINT UNSIGNED | да | PK | автоувеличение | Идентификатор записи |
| user_id | BIGINT UNSIGNED | да | FK → users.id, ON DELETE CASCADE |  | Пользователь |
| deck_id | BIGINT UNSIGNED | да | FK → decks.id, ON DELETE CASCADE |  | Изучаемый набор |
| created_at | TIMESTAMP | нет |  |  | Дата и время добавления набора в изучаемые |
| updated_at | TIMESTAMP | нет |  |  | Дата и время изменения |

Составные ключи и индексы: уникальный ключ (user_id, deck_id).

Таблица Б.8 — Структура таблицы card_progress (прогресс изучения карточек)

| Поле | Тип данных | Обязательное | Ключ | По умолчанию | Описание |
|---|---|:-:|---|---|---|
| id | BIGINT UNSIGNED | да | PK | автоувеличение | Идентификатор записи |
| user_id | BIGINT UNSIGNED | да | FK → users.id, ON DELETE CASCADE |  | Пользователь |
| card_id | BIGINT UNSIGNED | да | FK → cards.id, ON DELETE CASCADE |  | Карточка |
| repetitions | SMALLINT UNSIGNED | да |  | 0 | Число успешных повторений подряд (n) |
| interval_days | INT UNSIGNED | да |  | 0 | Текущий интервал повторения, дней (I) |
| ease_factor | DECIMAL(4,2) | да |  | 2.50 | Коэффициент лёгкости (EF) |
| lapses | SMALLINT UNSIGNED | да |  | 0 | Сколько раз слово было забыто |
| due_at | TIMESTAMP | да |  |  | Дата и время следующего повторения |
| last_reviewed_at | TIMESTAMP | нет |  |  | Дата и время последнего повторения |
| created_at | TIMESTAMP | нет |  |  | Дата и время первого ответа по карточке |
| updated_at | TIMESTAMP | нет |  |  | Дата и время изменения |

Составные ключи и индексы: индекс (user_id, due_at); уникальный ключ (user_id, card_id).

Таблица Б.9 — Структура таблицы reviews (журнал повторений)

| Поле | Тип данных | Обязательное | Ключ | По умолчанию | Описание |
|---|---|:-:|---|---|---|
| id | BIGINT UNSIGNED | да | PK | автоувеличение | Идентификатор записи |
| user_id | BIGINT UNSIGNED | да | FK → users.id, ON DELETE CASCADE |  | Пользователь |
| card_id | BIGINT UNSIGNED | да | FK → cards.id, ON DELETE CASCADE |  | Карточка |
| rating | TINYINT UNSIGNED | да |  |  | Оценка: 1 — «Снова», 2 — «Трудно», 3 — «Хорошо», 4 — «Легко» |
| interval_before | INT UNSIGNED | да |  | 0 | Интервал до ответа, дней |
| interval_after | INT UNSIGNED | да |  |  | Интервал после ответа, дней |
| ease_factor_after | DECIMAL(4,2) | да |  |  | Коэффициент лёгкости после ответа |
| reviewed_at | TIMESTAMP | да |  |  | Дата и время ответа |

Составные ключи и индексы: индекс (user_id, reviewed_at).
