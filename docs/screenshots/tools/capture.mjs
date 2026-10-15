/**
 * Съёмка экранов «Лексикона» для пояснительной записки.
 *
 * Перед запуском нужны свежие демонстрационные данные (php artisan migrate:fresh --seed)
 * и запущенный сервер (php artisan serve). Адрес сервера — переменная BASE_URL.
 * Снимки сохраняются в docs/screenshots в двойном разрешении: экран 1440×900 → файл 2880×1800.
 *
 * Сценарий не оставляет следов в базе: набор для проверки импорта создаётся и в конце удаляется.
 * Заодно он проверяет вёрстку: если таблица не помещается по ширине, в консоль выводится предупреждение.
 */
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { chromium } from 'playwright';

const BASE_URL = process.env.BASE_URL ?? 'http://127.0.0.1:8000';
const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../..');
const OUT = path.join(ROOT, 'docs/screenshots');

// Учётные записи из UserSeeder (они же перечислены в README)
const ACCOUNTS = {
    student: { email: 'student@lexicon.test', password: 'student12345' },
    admin: { email: 'admin@lexicon.test', password: 'admin12345' },
};

const DESKTOP = { viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 };
const PHONE = { viewport: { width: 390, height: 844 }, deviceScaleFactor: 3, isMobile: true, hasTouch: true };

// Полная сборка Chromium с русским интерфейсом: в облегчённой сборке (headless shell) нет русских
// надписей, и стандартные элементы форм показывались бы по-английски («Choose File», дата 09/17/2026)
const browser = await chromium.launch({ channel: 'chromium', args: ['--lang=ru'] });

// Новое окно браузера; если указана учётная запись — сразу вход через форму
async function open(device, account = null) {
    const context = await browser.newContext({ ...device, baseURL: BASE_URL, locale: 'ru-RU', timezoneId: 'Europe/Moscow' });
    const page = await context.newPage();
    if (account) {
        await page.goto('/login');
        await page.fill('#email', account.email);
        await page.fill('#password', account.password);
        await Promise.all([page.waitForURL((url) => url.pathname !== '/login'), page.click('button[type=submit]')]);
    }
    return page;
}

// Снимок экрана: ждём загрузку шрифтов и окончание анимации графиков, проверяем ширину таблиц
async function shot(page, name) {
    await page.waitForLoadState('networkidle');
    await page.evaluate(async () => {
        await document.fonts.ready;
    });
    if (await page.locator('canvas').count()) {
        await page.waitForTimeout(1500);
    }
    await page.mouse.move(0, 0);
    await page.screenshot({ path: path.join(OUT, `${name}.png`), animations: 'disabled' });

    const overflow = await page.evaluate(() => [document.documentElement, ...document.querySelectorAll('.overflow-x-auto')]
        .filter((el) => el.scrollWidth > el.clientWidth + 1)
        .map((el) => `${el.scrollWidth} > ${el.clientWidth} пикс.`));
    console.log(`${name}.png${overflow.length ? `  ВНИМАНИЕ: не помещается по ширине (${overflow.join(', ')})` : ''}`);
}

async function visit(page, url, name) {
    await page.goto(url);
    await shot(page, name);
}

// Нажатие кнопки, после которого загружается новая страница
async function submit(page, button) {
    await Promise.all([page.waitForEvent('load'), button.click()]);
}

// ---------- Гость ----------
const guest = await open(DESKTOP);
await visit(guest, '/', '01-guest-home');
await visit(guest, '/catalog', '02-guest-catalog');

// Фильтры каталога применяются сразу: отмечаем уровни и сортируем по числу изучающих
await submit(guest, guest.getByLabel('A2', { exact: true }));
await submit(guest, guest.getByLabel('B1', { exact: true }));
await submit(guest, guest.getByRole('link', { name: 'Изучают' }));
await submit(guest, guest.getByRole('link', { name: 'Изучают' }));
await shot(guest, '03-guest-catalog-filter');

await guest.goto('/catalog');
await submit(guest, guest.getByRole('link', { name: 'Английский: базовые слова' }).first());
const demoDeckUrl = guest.url();
await shot(guest, '04-guest-deck');

// Пробная тренировка: ответ показан, затем экран итогов. Сценарий отвечает за доли секунды, поэтому
// перед концом тренировки Date.now() на странице сдвигается на 4 мин 12 с — как у живого пользователя.
// Встроенные часы Playwright (page.clock) не подходят: они подменяют и requestAnimationFrame, через который
// Alpine показывает и скрывает элементы, и при остановленном времени экран итогов не появляется
await guest.addInitScript(() => {
    const realNow = Date.now;
    let shift = 0;
    Date.now = () => realNow() + shift;
    window.shiftTime = (ms) => {
        shift += ms;
    };
});
await guest.goto(`${demoDeckUrl}/demo`);
await guest.getByRole('button', { name: /Показать ответ/ }).click();
await shot(guest, '05-guest-demo');
await guest.evaluate(() => window.shiftTime((4 * 60 + 12) * 1000));
for (let i = 0; i < 100 && (await guest.getByText('Тренировка завершена').isHidden()); i++) {
    await guest.keyboard.press('Space');
    await guest.keyboard.press('3');
}
await shot(guest, '06-guest-demo-done');

await visit(guest, '/login', '07-login');

// Регистрация с ошибками: адрес уже занят, в пароле нет цифр, подтверждение не совпадает
await guest.goto('/register');
await guest.fill('#name', 'Иван Петров');
await guest.fill('#email', ACCOUNTS.student.email);
await guest.fill('#password', 'password');
await guest.fill('#password_confirmation', 'passwort');
await submit(guest, guest.getByRole('button', { name: 'Зарегистрироваться' }));
await shot(guest, '08-register-errors');

// ---------- Ученик ----------
const student = await open(DESKTOP, ACCOUNTS.student);
await visit(student, '/dashboard', '10-student-dashboard');

await student.goto('/study');
await shot(student, '11-student-study');
await student.getByRole('button', { name: /Показать ответ/ }).click();
await shot(student, '12-student-study-answer');

await visit(student, '/decks', '13-student-decks');
await submit(student, student.getByRole('link', { name: 'Мои слова из сериалов' }).first());
const ownDeckUrl = student.url();
await shot(student, '14-student-deck');

// Форма добавления слова (заполнена, но не отправлена)
await student.goto(`${ownDeckUrl}/cards/create`);
await student.fill('#word', 'binge-watch');
await student.fill('#transcription', 'ˈbɪndʒ wɒtʃ');
await student.fill('#translation', 'смотреть запоем');
await student.selectOption('#part_of_speech', 'verb');
await student.fill('#example', 'We binge-watched the whole season in one weekend.');
await student.fill('#example_translation', 'Мы посмотрели весь сезон запоем за одни выходные.');
await shot(student, '15-student-card-form');

await visit(student, '/stats', '16-student-stats');
await visit(student, '/profile', '17-student-profile');
await visit(student, '/admin', '18-student-forbidden');

// Создание набора и импорт слов: сначала файл без ошибок, затем файл с ошибками и повтором
await student.goto('/decks/create');
await student.fill('#title', 'Деловой английский');
await student.fill('#description', 'Слова для работы и деловой переписки');
await student.selectOption('#language_id', { label: 'Английский' });
await student.selectOption('#level', 'B1');
await student.selectOption('#category_id', { label: 'Работа и бизнес' });
await shot(student, '19-student-deck-create');
await submit(student, student.getByRole('button', { name: 'Создать набор' }));
const importDeckUrl = student.url();

await student.goto(`${importDeckUrl}/import`);
await student.setInputFiles('#file', path.join(ROOT, 'database/import/business-english.xlsx'));
await shot(student, '20-student-import');
await submit(student, student.getByRole('button', { name: 'Импортировать' }));
await shot(student, '21-student-import-done');
await student.setInputFiles('#file', path.join(ROOT, 'database/import/words-with-errors.csv'));
await submit(student, student.getByRole('button', { name: 'Импортировать' }));
await shot(student, '22-student-import-errors');

// Удаление временного набора (с подтверждением в диалоге браузера)
await student.goto(`${importDeckUrl}/edit`);
student.once('dialog', (dialog) => dialog.accept());
await submit(student, student.getByRole('button', { name: 'Удалить набор' }));

// ---------- Администратор ----------
const admin = await open(DESKTOP, ACCOUNTS.admin);
await visit(admin, '/admin', '30-admin-dashboard');
await visit(admin, '/admin/users', '31-admin-users');
await submit(admin, admin.locator('tr', { hasText: ACCOUNTS.student.email }).getByTitle('Изменить'));
await shot(admin, '32-admin-user-edit');
await visit(admin, '/admin/decks', '33-admin-decks');
await visit(admin, '/admin/languages', '34-admin-languages');
await visit(admin, '/admin/categories', '35-admin-categories');

// ---------- Телефон ----------
const phone = await open(PHONE, ACCOUNTS.student);
await phone.goto('/study');
await phone.getByRole('button', { name: /Показать ответ/ }).click();
await shot(phone, '40-phone-study');
await phone.goto('/dashboard');
await phone.getByRole('button', { name: 'Меню' }).click();
await shot(phone, '41-phone-menu');

await browser.close();
