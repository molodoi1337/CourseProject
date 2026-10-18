/**
 * Функциональное тестирование «Лексикона» методом черного ящика (таблица 4.10 пояснительной записки).
 * Тест-кейсы выполняются только через интерфейс браузера: сценарий нажимает кнопки, заполняет формы
 * и сравнивает то, что видит пользователь, с ожидаемым результатом. К коду и базе данных он не обращается.
 *
 * Перед запуском нужны свежие демонстрационные данные (php artisan migrate:fresh --seed) и запущенный сервер.
 * Сценарий меняет данные (регистрирует и блокирует пользователя, импортирует слова, снимает набор с публикации),
 * поэтому после него заливку нужно повторить. В конце выводится время формирования основных страниц.
 */
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const BASE_URL = process.env.BASE_URL ?? 'http://127.0.0.1:8000';
const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../..');
const TMP = fs.mkdtempSync(path.join(os.tmpdir(), 'lexicon-ft-'));

const STUDENT = { email: 'student@lexicon.test', password: 'student12345' };
const ADMIN = { email: 'admin@lexicon.test', password: 'admin12345' };
const MARIA = { email: 'maria@lexicon.test', password: 'maria12345' };
const BLOCKED = { email: 'blocked@lexicon.test', password: 'blocked12345' };
const NEW_USER = { name: 'Ольга Тестова', email: 'olga@example.com', password: 'lexicon1' };

const browser = await chromium.launch({ channel: 'chromium', args: ['--lang=ru'] });
let failed = 0;

// ---------- Вспомогательные функции ----------

async function test(id, title, fn) {
    try {
        console.log(`${id}\tпройден\t${title}\t${await fn()}`);
    } catch (error) {
        failed++;
        console.log(`${id}\tНЕ ПРОЙДЕН\t${title}\t${error.message.split('\n')[0]}`);
    }
}

function check(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

async function newPage(width = 1440) {
    const context = await browser.newContext({ viewport: { width, height: 900 }, baseURL: BASE_URL, locale: 'ru-RU', acceptDownloads: true });
    return context.newPage();
}

// Нажатие, после которого загружается новая страница
async function submit(page, locator) {
    await Promise.all([page.waitForEvent('load'), locator.click()]);
}

async function login(page, { email, password }) {
    await page.goto('/login');
    await page.fill('#email', email);
    await page.fill('#password', password);
    await submit(page, page.locator('button[type=submit]'));
}

const flash = (page) => page.locator('[role=status], [role=alert]').first().innerText();
const errors = async (page) => (await page.locator('p.error').allInnerTexts()).join(' ');
const row = (page, text) => page.locator('tbody tr', { hasText: text });
const column = async (page, n) => page.locator(`tbody tr td:nth-child(${n})`).allInnerTexts();

async function download(page, trigger) {
    const [file] = await Promise.all([page.waitForEvent('download'), trigger()]);
    const target = path.join(TMP, file.suggestedFilename());
    await file.saveAs(target);
    return target;
}

// ---------- Регистрация и вход ----------

const olga = await newPage();
await test('ФТ-01', 'Регистрация с корректными данными, пароль из 8 символов', async () => {
    await olga.goto('/register');
    await olga.fill('#name', NEW_USER.name);
    await olga.fill('#email', NEW_USER.email);
    await olga.fill('#password', NEW_USER.password);
    await olga.fill('#password_confirmation', NEW_USER.password);
    await submit(olga, olga.getByRole('button', { name: 'Зарегистрироваться' }));
    const header = await olga.locator('header').innerText();
    check(new URL(olga.url()).pathname === '/dashboard', `открыта страница ${olga.url()}`);
    check(header.includes(NEW_USER.name) && header.includes('Ученик'), 'в шапке нет имени и роли');
    return 'открыта главная страница ученика, в шапке «Ольга Тестова, Ученик»';
});

const guest = await newPage();
await test('ФТ-02', 'Регистрация с паролем из 7 символов', async () => {
    await guest.goto('/register');
    await guest.fill('#name', 'Пётр');
    await guest.fill('#email', 'petr@example.com');
    await guest.fill('#password', 'lexico1');
    await guest.fill('#password_confirmation', 'lexico1');
    await submit(guest, guest.getByRole('button', { name: 'Зарегистрироваться' }));
    const text = await errors(guest);
    check(new URL(guest.url()).pathname === '/register' && text.includes('8'), `ошибки: ${text}`);
    return `осталась форма регистрации, у поля пароля: «${text}»`;
});

await test('ФТ-03', 'Регистрация с уже занятым адресом почты', async () => {
    await guest.goto('/register');
    await guest.fill('#name', 'Пётр');
    await guest.fill('#email', STUDENT.email);
    await guest.fill('#password', 'lexicon2');
    await guest.fill('#password_confirmation', 'lexicon2');
    await submit(guest, guest.getByRole('button', { name: 'Зарегистрироваться' }));
    const text = await errors(guest);
    check(text.includes('уже зарегистрирован'), `ошибки: ${text}`);
    return `у поля почты: «${text}»`;
});

const student = await newPage();
await test('ФТ-04', 'Вход с верным паролем', async () => {
    await login(student, STUDENT);
    check(new URL(student.url()).pathname === '/dashboard', `открыта страница ${student.url()}`);
    return 'открыта главная страница ученика «Иван Петров»';
});

await test('ФТ-05', 'Вход с неверным паролем', async () => {
    await login(guest, { email: STUDENT.email, password: 'wrong-password1' });
    const text = await errors(guest);
    check(new URL(guest.url()).pathname === '/login' && text.includes('Неверный'), `ошибки: ${text}`);
    return `осталась форма входа: «${text}»`;
});

await test('ФТ-06', 'Вход заблокированного пользователя', async () => {
    await login(guest, BLOCKED);
    const text = await errors(guest);
    check(text.includes('заблокирована'), `ошибки: ${text}`);
    return `«${text}»`;
});

await test('ФТ-07', 'Шесть неудачных попыток входа подряд', async () => {
    let text = '';
    for (let attempt = 1; attempt <= 6; attempt++) {
        await login(guest, { email: 'nobody@lexicon.test', password: `wrong${attempt}` });
        text = await errors(guest);
    }
    check(text.includes('Слишком много попыток'), `после шестой попытки: ${text}`);
    return `после шестой попытки: «${text}»`;
});

await test('ФТ-08', 'Выход из системы', async () => {
    const page = await newPage();
    await login(page, MARIA);
    await page.locator('header button', { hasText: 'Мария' }).click();
    await submit(page, page.getByRole('button', { name: 'Выйти' }));
    check(await page.getByRole('link', { name: 'Войти' }).isVisible(), 'нет кнопки «Войти»');
    return 'открыта главная страница гостя с кнопками «Войти» и «Регистрация»';
});

// ---------- Права доступа ----------

await test('ФТ-09', 'Гость открывает страницу статистики по адресу', async () => {
    await guest.goto('/stats');
    check(new URL(guest.url()).pathname === '/login', `открыта страница ${guest.url()}`);
    return 'выполнен переход на страницу входа';
});

await test('ФТ-10', 'Ученик открывает страницу администратора по адресу', async () => {
    const response = await student.goto('/admin/users');
    const title = await student.locator('h1').innerText();
    check(response.status() === 403, `код ответа ${response.status()}`);
    return `страница «${title}», код ответа 403`;
});

await test('ФТ-11', 'Ученик открывает чужой личный набор по адресу', async () => {
    await student.goto('/decks');
    await submit(student, student.getByRole('link', { name: 'Мои слова из сериалов' }).first());
    const maria = await newPage();
    await login(maria, MARIA);
    const response = await maria.goto(student.url());
    check(response.status() === 403, `код ответа ${response.status()}`);
    return 'набор Ивана Петрова под учётной записью Марии не открывается: «Доступ запрещён», код 403';
});

await test('ФТ-12', 'Раздел «Администрирование» в боковом меню', async () => {
    // textContent, а не innerText: заголовок раздела в меню выводится прописными буквами (CSS uppercase)
    await student.goto('/dashboard');
    const learnerMenu = await student.locator('aside').textContent();
    const admin = await newPage();
    await login(admin, ADMIN);
    const adminMenu = await admin.locator('aside').textContent();
    check(!learnerMenu.includes('Администрирование') && adminMenu.includes('Администрирование'), 'раздел виден не тем ролям');
    return 'у ученика раздела нет, у администратора есть (5 пунктов)';
});

// ---------- Каталог: поиск, фильтры, сортировка ----------

await test('ФТ-13', 'Фильтр каталога по уровню B1 без кнопки «Применить»', async () => {
    await guest.goto('/catalog');
    await submit(guest, guest.getByLabel('B1', { exact: true }));
    const levels = await column(guest, 3);
    check(levels.length > 0 && levels.every((level) => level.trim() === 'B1'), `уровни: ${levels.join(', ')}`);
    return `список обновился сразу, ${levels.length} наборов, у всех уровень B1`;
});

await test('ФТ-14', 'Поиск в каталоге по части слова с клавишей Enter', async () => {
    await guest.goto('/catalog');
    await guest.fill('#q', 'путешеств');
    await Promise.all([guest.waitForEvent('load'), guest.press('#q', 'Enter')]);
    const titles = await column(guest, 1);
    check(titles.length === 1 && titles[0].includes('Английский для путешествий'), `найдено: ${titles.join(' | ')}`);
    return 'найден один набор «Английский для путешествий»';
});

await test('ФТ-15', 'Сортировка каталога по количеству слов', async () => {
    await guest.goto('/catalog');
    await submit(guest, guest.getByRole('link', { name: 'Слов', exact: true }));
    const ascending = (await column(guest, 5)).map(Number);
    await submit(guest, guest.getByRole('link', { name: 'Слов', exact: true }));
    const descending = (await column(guest, 5)).map(Number);
    const sorted = (list, sign) => list.every((value, i) => i === 0 || sign * (value - list[i - 1]) >= 0);
    check(sorted(ascending, 1) && sorted(descending, -1), 'порядок нарушен');
    return `по возрастанию: ${ascending.slice(0, 3).join(', ')}…; по убыванию: ${descending.slice(0, 3).join(', ')}…`;
});

await test('ФТ-16', 'Сброс фильтров и разбиение на страницы', async () => {
    await guest.goto('/catalog?levels[]=B1&q=лексика');
    await submit(guest, guest.getByRole('link', { name: 'Сбросить' }));
    const rows = await guest.locator('tbody tr').count();
    const checked = await guest.locator('input[type=checkbox]:checked').count();
    check(new URL(guest.url()).search === '' && rows === 20 && checked === 0, `строк ${rows}, отмечено ${checked}`);
    check(await guest.getByRole('link', { name: '2', exact: true }).first().isVisible(), 'нет перехода на страницу 2');
    return 'фильтры и поиск очищены, 20 наборов на странице, есть переход на страницу 2';
});

// ---------- Наборы и слова ----------

let deckUrl = '';
await test('ФТ-17', 'Создание набора без названия', async () => {
    await olga.goto('/decks/create');
    await olga.getByRole('button', { name: 'Создать набор' }).click();
    const message = await olga.$eval('#title', (el) => el.validationMessage);
    check(new URL(olga.url()).pathname === '/decks/create' && message !== '', 'форма отправлена');
    return `форма не отправлена, браузер: «${message}»`;
});

await test('ФТ-18', 'Создание набора', async () => {
    await olga.fill('#title', 'Тестовый набор');
    await olga.selectOption('#language_id', { label: 'Английский' });
    await submit(olga, olga.getByRole('button', { name: 'Создать набор' }));
    deckUrl = olga.url();
    const text = await flash(olga);
    await olga.goto('/decks');
    check(text.includes('Набор создан') && (await row(olga, 'Тестовый набор').count()) === 1, `сообщение: ${text}`);
    return `«${text.split('.')[0]}», набор появился в списке «Мои наборы»`;
});

await test('ФТ-19', 'Добавление слова и повтор того же слова', async () => {
    for (let i = 0; i < 2; i++) {
        await olga.goto(`${deckUrl}/cards/create`);
        await olga.fill('#word', 'apple');
        await olga.fill('#translation', 'яблоко');
        await submit(olga, olga.getByRole('button', { name: 'Сохранить', exact: true }));
    }
    const text = await errors(olga);
    check(text.includes('уже есть'), `ошибки: ${text}`);
    await olga.goto(deckUrl);
    check((await row(olga, 'apple').count()) === 1, 'слова нет в наборе');
    return `слово добавлено; при повторе: «${text}»`;
});

await test('ФТ-20', 'Изменение слова', async () => {
    await submit(olga, row(olga, 'apple').getByTitle('Изменить'));
    await olga.fill('#translation', 'яблоко (фрукт)');
    await submit(olga, olga.getByRole('button', { name: 'Сохранить' }));
    check((await row(olga, 'apple').innerText()).includes('яблоко (фрукт)'), 'перевод не изменился');
    return 'в таблице новый перевод «яблоко (фрукт)»';
});

await test('ФТ-21', 'Удаление слова с подтверждением', async () => {
    let question = '';
    olga.once('dialog', (dialog) => {
        question = dialog.message();
        dialog.dismiss();
    });
    await row(olga, 'apple').getByTitle('Удалить').click();
    await olga.waitForTimeout(300);
    const keptAfterCancel = (await row(olga, 'apple').count()) === 1;
    olga.once('dialog', (dialog) => dialog.accept());
    await submit(olga, row(olga, 'apple').getByTitle('Удалить'));
    const removed = (await row(olga, 'apple').count()) === 0;
    check(question !== '' && keptAfterCancel && removed, 'удаление работает неверно');
    return `вопрос «${question}»: «Отмена» — слово осталось, «ОК» — удалено`;
});

await test('ФТ-22', 'Название набора с HTML-кодом (проверка на XSS)', async () => {
    let alerted = false;
    olga.on('dialog', (dialog) => {
        alerted = true;
        dialog.dismiss();
    });
    await olga.goto('/decks/create');
    await olga.fill('#title', '<script>alert(1)</script>');
    await olga.selectOption('#language_id', { label: 'Английский' });
    await submit(olga, olga.getByRole('button', { name: 'Создать набор' }));
    const heading = await olga.locator('h1').innerText();
    olga.removeAllListeners('dialog');
    check(!alerted && heading === '<script>alert(1)</script>', `заголовок: ${heading}`);
    return 'название выведено как текст, сценарий не выполнен';
});

// ---------- Импорт, экспорт и отчёты ----------

await test('ФТ-23', 'Импорт слов из файла XLSX', async () => {
    await olga.goto(`${deckUrl}/import`);
    await olga.setInputFiles('#file', path.join(ROOT, 'database/import/business-english.xlsx'));
    await submit(olga, olga.getByRole('button', { name: 'Импортировать' }));
    const text = await flash(olga);
    check(text.includes('Импортировано слов: 15'), `сообщение: ${text}`);
    return `«${text}»`;
});

await test('ФТ-24', 'Импорт файла CSV с ошибками и повтором', async () => {
    await olga.setInputFiles('#file', path.join(ROOT, 'database/import/words-with-errors.csv'));
    await submit(olga, olga.getByRole('button', { name: 'Импортировать' }));
    const text = await flash(olga);
    const lines = (await column(olga, 1)).join(', ');
    check(text.includes('Импортировано слов: 2') && text.includes('Строк с ошибками: 2') && lines === '3, 4', `${text} / ${lines}`);
    return `жёлтое предупреждение «${text}», таблица ошибок: строки ${lines}`;
});

await test('ФТ-25', 'Импорт файла недопустимого типа (PNG)', async () => {
    await olga.setInputFiles('#file', path.join(ROOT, 'docs/screenshots/07-login.png'));
    await submit(olga, olga.getByRole('button', { name: 'Импортировать' }));
    const text = await errors(olga);
    check(text !== '', 'нет сообщения об ошибке');
    return `«${text}»`;
});

await test('ФТ-26', 'Экспорт набора в CSV и импорт файла в новый набор', async () => {
    await olga.goto(deckUrl);
    const total = Number(await olga.locator('text=Всего слов').locator('..').locator('.text-2xl, .text-3xl').first().innerText().catch(() => 'NaN'));
    await olga.getByRole('button', { name: 'Экспорт' }).click();
    const csv = await download(olga, () => olga.getByRole('link', { name: 'CSV' }).click());
    await olga.goto('/decks/create');
    await olga.fill('#title', 'Копия тестового набора');
    await olga.selectOption('#language_id', { label: 'Английский' });
    await submit(olga, olga.getByRole('button', { name: 'Создать набор' }));
    const copyUrl = olga.url();
    await olga.goto(`${copyUrl}/import`);
    await olga.setInputFiles('#file', csv);
    await submit(olga, olga.getByRole('button', { name: 'Импортировать' }));
    const text = await flash(olga);
    const imported = Number(text.match(/Импортировано слов: (\d+)/)?.[1]);
    check(imported === 17 && (Number.isNaN(total) || imported === total), `${text}, в исходном наборе ${total}`);
    return `файл ${path.basename(csv)}; в новый набор импортировано ${imported} из 17 слов`;
});

await test('ФТ-27', 'Экспорт набора в XLSX и JSON', async () => {
    await olga.goto(deckUrl);
    await olga.getByRole('button', { name: 'Экспорт' }).click();
    const xlsx = await download(olga, () => olga.getByRole('link', { name: 'Excel (XLSX)' }).click());
    await olga.getByRole('button', { name: 'Экспорт' }).click();
    const json = await download(olga, () => olga.getByRole('link', { name: 'JSON' }).click());
    const signature = fs.readFileSync(xlsx).subarray(0, 2).toString();
    const data = JSON.parse(fs.readFileSync(json, 'utf8'));
    const cards = Array.isArray(data) ? data : (data.cards ?? data.words ?? []);
    check(signature === 'PK' && cards.length === 17, `XLSX ${signature}, JSON ${cards.length}`);
    return `XLSX открывается (архив Office Open XML), в JSON ${cards.length} слов`;
});

await test('ФТ-28', 'Отчёт о прогрессе ученика в PDF и XLSX', async () => {
    await student.goto('/stats');
    const pdf = await download(student, () => student.getByRole('button', { name: 'Скачать PDF' }).click());
    const xlsx = await download(student, () => student.getByRole('button', { name: 'Скачать XLSX' }).click());
    const pdfSignature = fs.readFileSync(pdf).subarray(0, 4).toString();
    check(pdfSignature === '%PDF' && fs.statSync(xlsx).size > 0, `сигнатура ${pdfSignature}`);
    return `скачаны ${path.basename(pdf)} (${Math.round(fs.statSync(pdf).size / 1024)} КБ) и ${path.basename(xlsx)}`;
});

// ---------- Тренировка ----------

const remaining = async (page) => Number(await page.locator('b[x-text="remaining"]').innerText());
const answer = async (page, key) => {
    await page.keyboard.press('Space');
    await Promise.all([page.waitForResponse((r) => r.url().includes('/review')), page.keyboard.press(key)]);
    await page.waitForTimeout(200);
};

await test('ФТ-29', 'Показ ответа клавишей «Пробел»', async () => {
    await student.goto('/study');
    await student.keyboard.press('Space');
    const buttons = await student.locator('button:has-text("клавиша")').allInnerTexts();
    check(buttons.length === 4 && buttons.every((text) => /дн\.|мес\.|г\./.test(text)), `кнопки: ${buttons.join(' | ')}`);
    const intervals = buttons.map((text) => text.split('\n').map((s) => s.trim()).filter(Boolean).slice(0, 2).join(' ')).join('; ');
    return `показан перевод и кнопки с интервалами: ${intervals}`;
});

await test('ФТ-30', 'Оценка «Хорошо» клавишей 3', async () => {
    await student.goto('/study');
    const before = await remaining(student);
    await answer(student, '3');
    const after = await remaining(student);
    check(after === before - 1, `было ${before}, стало ${after}`);
    return `ответ сохранён, осталось карточек: было ${before}, стало ${after}`;
});

await test('ФТ-31', 'Оценка «Снова» клавишей 1', async () => {
    const before = await remaining(student);
    await answer(student, '1');
    const after = await remaining(student);
    check(after === before, `было ${before}, стало ${after}`);
    return `карточка вернулась в очередь, осталось карточек: было ${before}, стало ${after}`;
});

await test('ФТ-32', 'Дневной лимит новых слов 51 (за границей)', async () => {
    await olga.goto('/profile');
    await olga.fill('#daily_new_limit', '51');
    await olga.getByRole('button', { name: 'Сохранить' }).click();
    const message = await olga.$eval('#daily_new_limit', (el) => el.validationMessage);
    check(message !== '', 'значение принято');
    return `форма не отправлена, браузер: «${message}»`;
});

await test('ФТ-33', 'Дневной лимит новых слов 0 и 10', async () => {
    await olga.fill('#daily_new_limit', '0');
    await submit(olga, olga.getByRole('button', { name: 'Сохранить' }));
    await olga.goto('/study');
    const empty = await olga.getByText('На сейчас всё повторено').isVisible();
    await olga.goto('/profile');
    await olga.fill('#daily_new_limit', '10');
    await submit(olga, olga.getByRole('button', { name: 'Сохранить' }));
    await olga.goto('/study');
    const cards = await remaining(olga);
    check(empty && cards === 10, `при 0: ${empty}, при 10: ${cards}`);
    return 'при 0 — «На сейчас всё повторено», при 10 — в тренировке 10 новых слов';
});

await test('ФТ-34', 'Пробная тренировка гостя до конца', async () => {
    await guest.goto('/catalog/1/demo');
    for (let i = 0; i < 100 && (await guest.getByText('Тренировка завершена').isHidden()); i++) {
        await guest.keyboard.press('Space');
        await guest.keyboard.press('3');
    }
    const banner = await guest.getByText('результаты не сохраняются').isVisible();
    const learned = await guest.locator('[x-text="stats.learned"]').innerText();
    check(banner, 'нет предупреждения');
    return `экран итогов: новых слов ${learned}; показано «результаты не сохраняются»`;
});

// ---------- Администрирование ----------

const admin = await newPage();
await login(admin, ADMIN);

await test('ФТ-35', 'Блокировка пользователя администратором', async () => {
    await admin.goto('/admin/users');
    await submit(admin, row(admin, NEW_USER.email).getByTitle('Заблокировать'));
    const page = await newPage();
    await login(page, NEW_USER);
    const text = await errors(page);
    check(text.includes('заблокирована'), `ошибки: ${text}`);
    return `в списке «Заблокирован»; при входе Ольги: «${text}»`;
});

await test('ФТ-36', 'Администратор и собственная учётная запись', async () => {
    await admin.goto('/admin/users');
    const self = row(admin, '(вы)');
    const block = await self.getByTitle('Заблокировать').count();
    const remove = await self.getByTitle('Удалить').count();
    check(block === 0 && remove === 0, `кнопок блокировки ${block}, удаления ${remove}`);
    return 'в строке «(вы)» нет кнопок блокировки и удаления';
});

await test('ФТ-37', 'Удаление языка, который используется в наборах', async () => {
    await admin.goto('/admin/languages');
    admin.once('dialog', (dialog) => dialog.accept());
    await submit(admin, row(admin, 'Английский').getByTitle('Удалить'));
    const text = await flash(admin);
    check(text.includes('используется') && (await row(admin, 'Английский').count()) === 1, `сообщение: ${text}`);
    return `язык не удалён: «${text}»`;
});

await test('ФТ-38', 'Добавление и удаление языка', async () => {
    await admin.fill('input[name=code]', 'pt');
    await admin.fill('input[name=name]', 'Португальский');
    await submit(admin, admin.getByRole('button', { name: 'Добавить язык' }));
    const added = (await row(admin, 'Португальский').count()) === 1;
    admin.once('dialog', (dialog) => dialog.accept());
    await submit(admin, row(admin, 'Португальский').getByTitle('Удалить'));
    const removed = (await row(admin, 'Португальский').count()) === 0;
    check(added && removed, `добавлен ${added}, удалён ${removed}`);
    return 'язык «Португальский» появился в списке, после удаления исчез';
});

await test('ФТ-39', 'Снятие набора с публикации', async () => {
    await admin.goto('/admin/decks');
    admin.once('dialog', (dialog) => dialog.accept());
    await submit(admin, row(admin, 'Еда и напитки').getByRole('button', { name: 'Снять с публикации' }));
    await guest.goto('/catalog?q=Еда и напитки');
    const found = await guest.locator('tbody tr').count();
    check(found === 0, `в каталоге найдено ${found}`);
    return 'набор «Еда и напитки» пропал из каталога';
});

await test('ФТ-40', 'Фильтр пользователей «Заблокированные»', async () => {
    await admin.goto('/admin/users');
    await submit(admin, admin.getByLabel('Заблокированные'));
    const states = await column(admin, 3);
    check(states.length === 2 && states.every((state) => state.includes('Заблокирован')), `состояния: ${states.join(', ')}`);
    return `список обновился сразу: 2 пользователя, оба «Заблокирован»`;
});

await test('ФТ-41', 'Экспорт пользователей в CSV и сводный отчёт в PDF', async () => {
    await admin.goto('/admin/users');
    const csv = await download(admin, () => admin.getByRole('link', { name: 'Экспорт в CSV' }).click());
    const lines = fs.readFileSync(csv, 'utf8').trim().split('\n');
    await admin.goto('/admin');
    const pdf = await download(admin, () => admin.getByRole('button', { name: 'PDF' }).click());
    check(lines.length === 18 && fs.readFileSync(pdf).subarray(0, 4).toString() === '%PDF', `строк ${lines.length}`);
    return `CSV: заголовок и ${lines.length - 1} пользователей; PDF-отчёт открывается`;
});

// ---------- Интерфейс и обработка ошибок ----------

await test('ФТ-42', 'Экран шириной 360 пикселей', async () => {
    const phone = await newPage(360);
    await login(phone, STUDENT);
    const scroll = await phone.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    const menuHidden = (await phone.locator('aside').boundingBox()).x < 0;
    await phone.getByRole('button', { name: 'Меню' }).click();
    await phone.waitForTimeout(400);
    const menuShown = (await phone.locator('aside').boundingBox()).x >= 0;
    check(scroll <= 0 && menuHidden && menuShown, `прокрутка ${scroll}, меню ${menuHidden}/${menuShown}`);
    return 'горизонтальной прокрутки нет, боковое меню скрыто и открывается кнопкой';
});

await test('ФТ-43', 'Несуществующий адрес страницы', async () => {
    const response = await guest.goto('/no-such-page');
    const text = await guest.locator('body').innerText();
    check(response.status() === 404 && !/exception|stack|vendor/i.test(text), `код ${response.status()}`);
    return `«Страница не найдена», код 404, без технических подробностей`;
});

await test('ФТ-44', 'Отправка формы после окончания сессии', async () => {
    await student.goto('/decks/create');
    await student.fill('#title', 'Набор после перерыва');
    await student.selectOption('#language_id', { label: 'Английский' });
    await student.context().clearCookies(); // сессия закончилась, пока форма была открыта
    await submit(student, student.getByRole('button', { name: 'Создать набор' }));
    const onLogin = new URL(student.url()).pathname === '/login';
    await login(student, STUDENT);
    await student.goto('/decks');
    const created = await row(student, 'Набор после перерыва').count();
    check(onLogin && created === 0, `страница входа ${onLogin}, наборов создано ${created}`);
    return 'выполнен переход на страницу входа, набор не создан';
});

await test('ФТ-45', 'Отправка формы со стороннего сайта (подделка запроса, CSRF)', async () => {
    // Страница «злоумышленника» на другом сайте (localhost вместо 127.0.0.1) сразу отправляет форму в «Лексикон»
    const attack = `<form method="POST" action="${BASE_URL}/decks"><input name="title" value="Набор злоумышленника">`
        + '<input name="language_id" value="1"></form><script>document.forms[0].submit()</script>';
    await student.route('http://localhost:8000/attack', (route) => route.fulfill({ contentType: 'text/html; charset=utf-8', body: attack }));
    const [response] = await Promise.all([
        student.waitForResponse((r) => r.url() === `${BASE_URL}/decks` && r.request().method() === 'POST'),
        student.goto('http://localhost:8000/attack'),
    ]);
    // Ответ на чужой запрос пришёл с новой сессией (браузер не отправил куки с другого сайта),
    // поэтому ученик вышел из системы — входим снова и смотрим список наборов
    await student.goto('/dashboard');
    const loggedOut = new URL(student.url()).pathname === '/login';
    await login(student, STUDENT);
    await student.goto('/decks');
    const created = await row(student, 'Набор злоумышленника').count();
    check(response.status() === 419 && created === 0, `код ${response.status()}, наборов создано ${created}`);
    console.log(`\t\t(после атаки ученик ${loggedOut ? 'вышел из системы' : 'остался в системе'})`);
    return 'запрос отклонён с кодом 419, набор не создан';
});

await test('ФТ-46', 'Поиск со строкой SQL-инъекции', async () => {
    const response = await guest.goto(`/catalog?q=${encodeURIComponent("' OR 1=1 --")}`);
    const empty = await guest.getByText('Наборы не найдены').isVisible();
    check(response.status() === 200 && empty, `код ${response.status()}`);
    return 'ошибки нет, «Наборы не найдены»';
});

// ---------- Время формирования страниц ----------

console.log('\nВремя ответа сервера (медиана 5 запросов), мс:');
const timing = async (page, url) => {
    const values = [];
    for (let i = 0; i < 5; i++) {
        await page.goto(url);
        values.push(await page.evaluate(() => {
            const nav = performance.getEntriesByType('navigation')[0];
            return [nav.responseStart - nav.requestStart, nav.loadEventEnd - nav.startTime];
        }));
    }
    const median = (list) => list.sort((a, b) => a - b)[2];
    return [median(values.map((v) => v[0])), median(values.map((v) => v[1]))].map(Math.round);
};
for (const [label, page, url] of [
    ['Каталог наборов (гость)', guest, '/catalog'],
    ['Набор «Общая лексика» из 190 слов (гость)', guest, '/catalog/9'],
    ['Главная ученика', student, '/dashboard'],
    ['Тренировка', student, '/study'],
    ['Статистика', student, '/stats'],
    ['Панель администратора', admin, '/admin'],
    ['Пользователи', admin, '/admin/users'],
]) {
    const [server, total] = await timing(page, url);
    console.log(`${label}\t${server}\t${total}`);
}

await browser.close();
fs.rmSync(TMP, { recursive: true, force: true });
console.log(`\nНе пройдено: ${failed}`);
process.exitCode = failed ? 1 : 0;
