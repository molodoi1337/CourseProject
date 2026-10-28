// Каркасы и мокапы трёх экранов «Лексикона» (телефон 390×844) для подраздела 2.1.
// Запуск из корня проекта: node docs/pz/mockups/build.mjs
// Создаёт screens.html — шесть кадров (.frame) для импорта в Figma и для снимков рисунков.
import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname(fileURLToPath(import.meta.url));
const root = join(here, '..', '..', '..');

// Иконки Lucide из node_modules проекта → встроенный SVG
async function icon(name, size = 20, color = 'currentColor', stroke = 1.75) {
    const mod = await import(join(root, 'node_modules/lucide/dist/esm/icons', `${name}.mjs`));
    const body = mod.default.map(([tag, attrs]) =>
        `<${tag} ${Object.entries(attrs).map(([k, v]) => `${k}="${v}"`).join(' ')}/>`).join('');
    return `<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="${color}" stroke-width="${stroke}" stroke-linecap="round" stroke-linejoin="round">${body}</svg>`;
}
const I = {};
for (const n of ['book-open', 'house', 'play', 'library', 'chart-column', 'user', 'flame', 'graduation-cap', 'clock',
    'arrow-left', 'volume-2', 'search', 'chevron-down', 'x', 'plus', 'sparkles']) {
    I[n] = (size, color) => icon(n, size, color);
}
const ic = async (n, size, color) => I[n](size, color);

// Шрифт IBM Plex Sans из пакета @fontsource (кириллица и латиница) — для снимков без интернета
const font = (subset, w) => readFileSync(join(root, `node_modules/@fontsource/ibm-plex-sans/files/ibm-plex-sans-${subset}-${w}-normal.woff2`)).toString('base64');
const faces = [400, 500, 600].flatMap((w) => ['latin', 'cyrillic'].map((s) =>
    `@font-face{font-family:'IBM Plex Sans';font-weight:${w};src:url(data:font/woff2;base64,${font(s, w)}) format('woff2');}`)).join('\n');

const C = { page: '#F5F7FA', surface: '#FFFFFF', ink: '#1F2A37', muted: '#667085', line: '#E4E7EC',
    primary: '#2F6FED', soft: '#EAF1FE', success: '#12B76A', warning: '#F79009', danger: '#D92D20' };

// ---------- Мокапы ----------
const logo = async () => `<div class="logo"><span class="logo-mark">${await ic('book-open', 18, '#fff')}</span><b>Лексикон</b></div>`;

const tabbar = async (active) => {
    const items = [['house', 'Главная'], ['play', 'Учить'], ['library', 'Каталог'], ['chart-column', 'Статистика'], ['user', 'Профиль']];
    let html = '';
    for (const [n, label] of items) {
        const on = label === active;
        html += `<div class="tab${on ? ' on' : ''}">${await ic(n, 22, on ? C.primary : C.muted)}<span>${label}</span></div>`;
    }
    return `<nav class="tabbar">${html}</nav>`;
};

async function mkHome() {
    const decks = [['Английский A1: общая лексика', 'A1', 64], ['Немецкий: первые слова', 'A1', 30], ['Английский для путешествий', 'A2', 12]];
    let list = '';
    for (const [t, lvl, p] of decks) {
        list += `<div class="deck"><div class="deck-top"><span class="deck-title">${t}</span><span class="pill">${lvl}</span></div>
            <div class="bar"><i style="width:${p}%"></i></div><div class="deck-sub">Выучено ${p}%</div></div>`;
    }
    return `<div class="frame mk" data-name="Мокап — Главная ученика">
      <header class="top">${await logo()}<span class="avatar">А</span></header>
      <main>
        <p class="hello">Добрый вечер, Анна</p>
        <section class="hero">
          <div class="hero-label">${await ic('sparkles', 16, '#fff')} План на сегодня</div>
          <div class="hero-num">18 <small>слов к повторению</small></div>
          <div class="hero-sub">и 10 новых слов · около 12 минут</div>
          <button class="btn-white">${await ic('play', 18, C.primary)} Начать тренировку</button>
        </section>
        <div class="stats">
          <div class="stat">${await ic('flame', 20, C.warning)}<b>7</b><span>дней подряд</span></div>
          <div class="stat">${await ic('graduation-cap', 20, C.success)}<b>124</b><span>выучено</span></div>
          <div class="stat">${await ic('clock', 20, C.primary)}<b>43</b><span>изучается</span></div>
        </div>
        <h3>Мои наборы</h3>
        ${list}
      </main>
      ${await tabbar('Главная')}
    </div>`;
}

async function mkStudy() {
    const btns = [['Снова', '1 дн.', C.danger], ['Трудно', '1 дн.', C.warning], ['Хорошо', '3 дн.', C.primary], ['Легко', '4 дн.', C.success]];
    let b = '';
    for (const [l, d, c] of btns) b += `<div class="rate" style="border-top-color:${c}"><b>${l}</b><span>${d}</span></div>`;
    return `<div class="frame mk" data-name="Мокап — Тренировка">
      <header class="top">${await ic('arrow-left', 22, C.ink)}<b class="title">Тренировка</b><span class="count">8 / 28</span></header>
      <div class="progress"><i style="width:28%"></i></div>
      <main class="study">
        <section class="flash">
          <span class="badge">Новое слово</span>
          <div class="word">journey <span class="speak">${await ic('volume-2', 22, C.primary)}</span></div>
          <div class="tr">[ˈdʒɜːni]</div>
          <hr>
          <div class="answer">путешествие, поездка</div>
          <div class="pos">существительное</div>
          <div class="example"><i>We had a long journey home.</i><br>Мы долго добирались домой.</div>
        </section>
        <p class="hint">Насколько легко вы вспомнили перевод?</p>
        <div class="rates">${b}</div>
      </main>
    </div>`;
}

async function mkCatalog() {
    const decks = [['Английский A1: общая лексика', 'Английский', 'A1', '190 слов · изучают 7', 'Продолжить'],
        ['Немецкий: первые слова', 'Немецкий', 'A1', '20 слов · изучают 9', 'Учить'],
        ['Английский B1: часть 7', 'Английский', 'B1', '193 слова · изучают 7', 'Учить']];
    let cards = '';
    for (const [t, lang, lvl, sub, act] of decks) {
        cards += `<div class="card"><div class="tags"><span class="tag">${lang}</span><span class="pill">${lvl}</span></div>
          <div class="card-title">${t}</div><div class="card-sub">${sub}</div>
          <button class="${act === 'Учить' ? 'btn-primary' : 'btn-outline'}">${await ic('play', 16, act === 'Учить' ? '#fff' : C.primary)} ${act}</button></div>`;
    }
    return `<div class="frame mk" data-name="Мокап — Каталог наборов">
      <header class="top">${await logo()}<span class="avatar">А</span></header>
      <main>
        <h2>Каталог наборов</h2>
        <div class="search">${await ic('search', 18, C.muted)}<span>Название или описание</span></div>
        <div class="chips"><span class="chip">Язык ${await ic('chevron-down', 14, C.ink)}</span><span class="chip on">A1</span><span class="chip">A2</span><span class="chip">B1</span><span class="chip ghost">${await ic('x', 14, C.muted)} Сбросить</span></div>
        ${cards}
      </main>
      ${await tabbar('Каталог')}
    </div>`;
}

// ---------- Каркасы: те же экраны без оформления ----------
const lines = (n, w = [90, 70]) => Array.from({ length: n }, (_, i) => `<div class="l" style="width:${w[i % w.length]}%"></div>`).join('');
const box = (label, h, extra = '') => `<div class="box" style="height:${h}px;${extra}"><span>${label}</span></div>`;
const tabs = `<div class="wtabs">${['Главная', 'Учить', 'Каталог', 'Статистика', 'Профиль'].map((t) => `<div><i></i><span>${t}</span></div>`).join('')}</div>`;

const wfHome = `<div class="frame wf" data-name="Каркас — Главная ученика">
  <div class="whead"><div class="wlogo">Логотип</div><div class="wav"></div></div>
  <div class="wbody">${lines(1, [55])}
    ${box('План на сегодня: слова к повторению и новые слова, кнопка «Начать тренировку»', 170)}
    <div class="wrow">${box('Серия', 84)}${box('Выучено', 84)}${box('Изучается', 84)}</div>
    <div class="wh">Мои наборы</div>
    ${box('Набор: название, уровень, полоса прогресса', 78)}${box('Набор', 78)}${box('Набор', 78)}
  </div>${tabs}</div>`;

const wfStudy = `<div class="frame wf" data-name="Каркас — Тренировка">
  <div class="whead"><div class="wsq"></div><div class="wt">Тренировка</div><div class="wt2">8 / 28</div></div>
  <div class="wbar"></div>
  <div class="wbody">${box('Карточка: слово, транскрипция, кнопка озвучивания, после нажатия — перевод и пример', 400)}
    ${lines(1, [70])}
    <div class="wgrid">${box('Снова', 70)}${box('Трудно', 70)}${box('Хорошо', 70)}${box('Легко', 70)}</div>
  </div></div>`;

const wfCatalog = `<div class="frame wf" data-name="Каркас — Каталог наборов">
  <div class="whead"><div class="wlogo">Логотип</div><div class="wav"></div></div>
  <div class="wbody">${lines(1, [60])}
    ${box('Поиск', 44)}
    <div class="wchips">${['Язык', 'A1', 'A2', 'B1', 'Сбросить'].map((c) => `<span>${c}</span>`).join('')}</div>
    ${box('Набор: язык, уровень, название, число слов, кнопка «Учить»', 138)}${box('Набор', 138)}${box('Набор', 138)}
  </div>${tabs}</div>`;

const css = `
${faces}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'IBM Plex Sans',sans-serif;background:#fff;color:${C.ink};padding:24px}
.row{display:flex;gap:28px;align-items:flex-start}
.frame{width:390px;height:844px;border-radius:28px;overflow:hidden;position:relative;border:1px solid ${C.line};flex:none}
/* мокапы */
.mk{background:${C.page}}
.top{height:60px;background:${C.surface};border-bottom:1px solid ${C.line};display:flex;align-items:center;justify-content:space-between;padding:0 18px;gap:12px}
.logo{display:flex;align-items:center;gap:8px;font-size:18px}
.logo-mark{width:32px;height:32px;border-radius:9px;background:${C.primary};display:flex;align-items:center;justify-content:center}
.avatar{width:34px;height:34px;border-radius:50%;background:${C.soft};color:${C.primary};font-weight:600;display:flex;align-items:center;justify-content:center}
main{padding:16px 18px}
.hello{font-size:15px;color:${C.muted};margin-bottom:12px}
.hero{background:${C.primary};color:#fff;border-radius:18px;padding:18px}
.hero-label{display:flex;align-items:center;gap:6px;font-size:13px;opacity:.9}
.hero-num{font-size:40px;font-weight:600;margin-top:6px;line-height:1.1}
.hero-num small{font-size:16px;font-weight:500}
.hero-sub{font-size:14px;opacity:.85;margin:4px 0 14px}
.btn-white{width:100%;height:46px;border:0;border-radius:12px;background:#fff;color:${C.primary};font:600 16px 'IBM Plex Sans';display:flex;align-items:center;justify-content:center;gap:8px}
.stats{display:flex;gap:10px;margin:14px 0 18px}
.stat{flex:1;background:${C.surface};border:1px solid ${C.line};border-radius:14px;padding:10px;display:flex;flex-direction:column;gap:2px}
.stat b{font-size:22px}.stat span{font-size:12px;color:${C.muted}}
h3{font-size:16px;margin-bottom:10px}
h2{font-size:22px;margin-bottom:12px}
.deck{background:${C.surface};border:1px solid ${C.line};border-radius:14px;padding:12px 14px;margin-bottom:10px}
.deck-top{display:flex;justify-content:space-between;gap:8px;align-items:center}
.deck-title{font-size:15px;font-weight:500}
.pill{font-size:12px;font-weight:600;color:${C.primary};background:${C.soft};border-radius:6px;padding:2px 7px}
.bar{height:6px;border-radius:3px;background:${C.line};margin:10px 0 6px;overflow:hidden}.bar i{display:block;height:100%;background:${C.success}}
.deck-sub{font-size:12px;color:${C.muted}}
.tabbar{position:absolute;left:0;right:0;bottom:0;height:72px;background:${C.surface};border-top:1px solid ${C.line};display:flex;padding:8px 6px 14px}
.tab{flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;font-size:11px;color:${C.muted}}
.tab.on{color:${C.primary};font-weight:600}
.title{font-size:17px;flex:1}.count{font-size:14px;color:${C.muted}}
.progress{height:4px;background:${C.line}}.progress i{display:block;height:100%;background:${C.primary}}
.study{padding-top:18px}
.flash{background:${C.surface};border:1px solid ${C.line};border-radius:20px;padding:22px 18px;text-align:center;box-shadow:0 6px 18px rgba(31,42,55,.06)}
.badge{font-size:12px;font-weight:600;color:${C.primary};background:${C.soft};border-radius:6px;padding:3px 8px}
.word{font-size:38px;font-weight:600;margin-top:14px;display:flex;align-items:center;justify-content:center;gap:8px}
.speak{width:40px;height:40px;border-radius:50%;background:${C.soft};display:flex;align-items:center;justify-content:center}
.tr{color:${C.muted};font-size:16px;margin-top:4px}
hr{border:0;border-top:1px dashed ${C.line};margin:20px 0}
.answer{font-size:24px;font-weight:500}.pos{font-size:13px;color:${C.muted};margin-top:2px}
.example{background:${C.page};border-radius:12px;padding:12px;margin-top:16px;font-size:14px;line-height:1.45}
.hint{text-align:center;font-size:13px;color:${C.muted};margin:18px 0 10px}
.rates{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.rate{background:${C.surface};border:1px solid ${C.line};border-top:4px solid;border-radius:12px;height:62px;display:flex;flex-direction:column;align-items:center;justify-content:center}
.rate b{font-size:15px}.rate span{font-size:12px;color:${C.muted}}
.search{height:44px;background:${C.surface};border:1px solid ${C.line};border-radius:12px;display:flex;align-items:center;gap:8px;padding:0 12px;color:${C.muted};font-size:15px}
.chips{display:flex;gap:6px;margin:12px 0 14px;flex-wrap:wrap}
.chip{height:32px;border:1px solid ${C.line};background:${C.surface};border-radius:16px;padding:0 12px;font-size:13px;display:flex;align-items:center;gap:4px}
.chip.on{background:${C.primary};border-color:${C.primary};color:#fff;font-weight:600}.chip.ghost{border-style:dashed;color:${C.muted}}
.card{background:${C.surface};border:1px solid ${C.line};border-radius:14px;padding:14px;margin-bottom:10px}
.tags{display:flex;gap:6px}.tag{font-size:12px;color:${C.muted};border:1px solid ${C.line};border-radius:6px;padding:2px 7px}
.card-title{font-size:16px;font-weight:600;margin:8px 0 2px}.card-sub{font-size:13px;color:${C.muted};margin-bottom:10px}
.btn-primary,.btn-outline{height:38px;border-radius:10px;font:600 14px 'IBM Plex Sans';display:inline-flex;align-items:center;gap:6px;padding:0 14px}
.btn-primary{background:${C.primary};color:#fff;border:0}.btn-outline{background:#fff;color:${C.primary};border:1px solid ${C.primary}}
/* каркасы */
.wf{background:#fff;color:#555;font-size:12px}
.whead{height:60px;border-bottom:1.5px solid #999;display:flex;align-items:center;justify-content:space-between;padding:0 18px;gap:10px}
.wlogo{width:120px;height:30px;border:1.5px solid #888;display:flex;align-items:center;justify-content:center;font-size:12px}
.wav,.wsq{width:32px;height:32px;border:1.5px solid #888;border-radius:50%}.wsq{border-radius:4px}
.wt{flex:1;font-size:16px;color:#333}.wt2{color:#777}
.wbar{height:6px;background:#ccc}
.wbody{padding:16px 18px;display:flex;flex-direction:column;gap:12px}
.l{height:12px;background:#d4d4d4;border-radius:2px}
.box{border:1.5px solid #888;border-radius:6px;background:repeating-linear-gradient(135deg,#fff 0 10px,#f2f2f2 10px 11px);display:flex;align-items:center;justify-content:center;text-align:center;padding:8px}
.box span{background:#fff;padding:2px 6px;font-size:12px;color:#444;line-height:1.35}
.wrow{display:flex;gap:10px}.wrow .box{flex:1}
.wgrid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.wh{font-size:14px;color:#333;font-weight:600}
.wchips{display:flex;gap:6px}.wchips span{border:1.5px solid #888;border-radius:14px;padding:4px 10px;font-size:12px}
.wtabs{position:absolute;left:0;right:0;bottom:0;height:72px;border-top:1.5px solid #999;display:flex;padding:10px 6px}
.wtabs div{flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;font-size:10px}
.wtabs i{width:22px;height:22px;border:1.5px solid #888;border-radius:4px}
`;

const html = `<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>Лексикон — каркасы и мокапы</title><style>${css}</style></head>
<body>
<div class="row" id="wireframes">${wfHome}${wfStudy}${wfCatalog}</div>
<div style="height:40px"></div>
<div class="row" id="mockups">${await mkHome()}${await mkStudy()}${await mkCatalog()}</div>
</body></html>`;

writeFileSync(join(here, 'screens.html'), html);
console.log('screens.html:', Math.round(html.length / 1024), 'КБ');
