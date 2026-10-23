"""
Заполнение шаблонов преподавателя: титульный лист + содержание и лист задания.
Запуск из корня проекта: python3 docs/pz/tools/fill_forms.py
Номера страниц в содержании — план объёма: ровно 30 листов, приложений нет; при сборке записки их нужно сверить со списком pages.
"""
import re, sys, shutil, os, zipfile, tempfile

PZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
TEMPLATES = os.path.join(PZ, 'docx', 'templates')
OUT = sys.argv[1] if len(sys.argv) > 1 else os.path.join(PZ, 'docx')

# Шаблоны распаковываются во временный каталог
S = tempfile.mkdtemp()
for name, folder in [('КП МДК.02.01 2026 (титульный лист + содержание).docx', 'titul'),
                     ('КП МДК.02.01 2026 (лист задания).docx', 'zad')]:
    with zipfile.ZipFile(os.path.join(TEMPLATES, name)) as z:
        z.extractall(os.path.join(S, folder))

HL = re.compile(r'<w:highlight w:val="yellow"/>')

def runs_of(par):
    return list(re.finditer(r'<w:r(?: [^>]*)?>.*?</w:r>', par, re.S))

def set_text(run, text):
    """Заменяет текст run (единственный w:t) и снимает выделение."""
    run = HL.sub('', run)
    run = re.sub(r'<w:lang w:val="en-US"/>', '', run)
    return re.sub(r'<w:t(?: [^>]*)?>[^<]*</w:t>', '<w:t xml:space="preserve">' + text.replace('&', '&amp;') + '</w:t>', run, count=1)

def paragraphs(x):
    return list(re.finditer(r'<w:p[ >].*?</w:p>', x, re.S))

def para_text(p):
    return ''.join(re.findall(r'<w:t(?: [^>]*)?>([^<]*)</w:t>', p))

def replace_para(x, idx, new):
    m = paragraphs(x)[idx]
    return x[:m.start()] + new + x[m.end():]

def edit_runs(x, idx, fn):
    """fn(list_of_run_strings) -> list_of_run_strings для абзаца idx."""
    m = paragraphs(x)[idx]
    p = m.group(0)
    rs = runs_of(p)
    new_runs = fn([r.group(0) for r in rs])
    head = p[:rs[0].start()]
    tail = p[rs[-1].end():]
    return x[:m.start()] + head + ''.join(new_runs) + tail + x[m.end():]

def find_para(x, text, start=0):
    for i, m in enumerate(paragraphs(x)):
        if i >= start and text in para_text(m.group(0)):
            return i
    raise SystemExit('не найден абзац: ' + text)

def pack(src_dir, dst):
    if os.path.exists(dst):
        os.remove(dst)
    with zipfile.ZipFile(dst, 'w', zipfile.ZIP_DEFLATED) as z:
        # [Content_Types].xml первым
        names = []
        for root, _, files in os.walk(src_dir):
            for f in files:
                full = os.path.join(root, f)
                names.append(os.path.relpath(full, src_dir))
        names.sort(key=lambda n: (n != '[Content_Types].xml', n))
        for n in names:
            z.write(os.path.join(src_dir, n), n)

# ---------- Титульный лист и содержание ----------
d = os.path.join(S, 'titul_out')
shutil.rmtree(d, ignore_errors=True)
shutil.copytree(os.path.join(S, 'titul'), d)
path = os.path.join(d, 'word', 'document.xml')
x = open(path, encoding='utf-8').read()

# Тема: три строки таблицы вместо двух
theme = ['РАЗРАБОТКА ВЕБ-ПРИЛОЖЕНИЯ ДЛЯ', 'ИЗУЧЕНИЯ ИНОСТРАННЫХ СЛОВ НА ОСНОВЕ', 'ИНТЕРВАЛЬНОГО ПОВТОРЕНИЯ']
rows = list(re.finditer(r'<w:tr[ >].*?</w:tr>', x, re.S))
row1, row2 = rows[0].group(0), rows[1].group(0)

def row_with(row, text):
    p = re.search(r'<w:p[ >].*?</w:p>', row, re.S).group(0)
    rs = runs_of(p)
    first = set_text(rs[-1].group(0), text)
    newp = p[:rs[0].start()] + first + p[rs[-1].end():]
    return row.replace(p, newp)

new_rows = row_with(row1, theme[0]) + row_with(row2, theme[1]) + row_with(row2, theme[2])
x = x[:rows[0].start()] + new_rows + x[rows[1].end():]

# Третья строка темы на 34 пт выше — убираем три пустых абзаца из промежутка перед подписями
k = x.find('программного обеспечения')
k = x.find('</w:tbl>', k) + len('</w:tbl>')
for _ in range(3):
    m = re.match(r'<w:p [^>]*>(?:(?!</w:p>).)*</w:p>', x[k:], re.S)
    assert m and para_text(m.group(0)) == '', 'ожидался пустой абзац'
    x = x[:k] + x[k + m.end():]

# Обозначение документа: номер в списке журнала
i = find_para(x, 'КП01')
x = edit_runs(x, i, lambda rs: [set_text(r, '04') if 'NN' in r else r for r in rs])

# Группа и студент
i = find_para(x, 'ИСПП')
x = edit_runs(x, i, lambda rs: [set_text(r, '34') if 'NN' in r else r for r in rs])
i = find_para(x, 'И.О. Фамилия')
x = edit_runs(x, i, lambda rs: [set_text(r, 'Н.В. Нецветаев') if 'И.О. Фамилия' in r else r for r in rs])

# Содержание: номера страниц по плану объёма (уточняются при сборке)
pages = [
    ('Перечень сокращений и обозначений', '3'),
    ('Введение', '4'),
    ('1 Анализ и разработка требований', '6'),
    ('1.1 Назначение и область применения', '6'),
    ('1.2 Постановка задачи', '7'),
    ('1.3 Выбор состава программных и технических средств', '9'),
    ('2 Проектирование программного обеспечения', '11'),
    ('2.1 Проектирование интерфейса пользователя', '11'),
    ('2.2 Разработка архитектуры программного обеспечения', '13'),
    ('2.3 Проектирование базы данных', '15'),
    ('3 Разработка модулей программного обеспечения', '16'),
    ('3.1 Разработка программных модулей', '16'),
    ('3.2 Реализация интерфейса пользователя', '18'),
    ('3.3 Разграничение прав доступа пользователей', '19'),
    ('4 Тестирование и отладка программного обеспечения', '21'),
    ('4.1 Структурное тестирование', '21'),
    ('4.2 Функциональное тестирование', '22'),
    ('5 Инструкция по эксплуатации программного обеспечения', '24'),
    ('5.1 Установка программного обеспечения', '24'),
    ('5.2 Инструкция по работе', '25'),
    ('Заключение', '28'),
    ('Список использованных источников', '29'),
]
start = find_para(x, 'СОДЕРЖАНИЕ')
for title, page in pages:
    i = find_para(x, title, start)
    def fix(rs, page=page):
        # последний run с текстом после табуляции — номер страницы
        out = list(rs)
        tab = max(k for k, r in enumerate(out) if '<w:tab/>' in r)
        num = [k for k, r in enumerate(out) if k >= tab and re.search(r'<w:t(?: [^>]*)?>[^<]+</w:t>', r)]
        k = num[-1]
        r = out[k]
        if '<w:tab/>' in r and k == tab:   # табуляция и номер в одном run
            r = HL.sub('', r)
            r = re.sub(r'<w:t(?: [^>]*)?>[^<]*</w:t>', '<w:t>' + page + '</w:t>', r)
        else:
            r = set_text(r, page)
        out[k] = r
        return out
    x = edit_runs(x, i, fix)

assert not HL.search(x), 'остались выделенные заполнители'
open(path, 'w', encoding='utf-8').write(x)
pack(d, os.path.join(OUT, 'Титульный лист и содержание.docx'))

# ---------- Лист задания ----------
d = os.path.join(S, 'zad_out')
shutil.rmtree(d, ignore_errors=True)
shutil.copytree(os.path.join(S, 'zad'), d)
path = os.path.join(d, 'word', 'document.xml')
x = open(path, encoding='utf-8').read()

# «студенту группы ИСПП-34, 4 курса»
i = find_para(x, 'студенту')
x = edit_runs(x, i, lambda rs: [set_text(r, '34') if '>NN<' in r else (set_text(r, '4') if HL.search(r) else r) for r in rs])

# ФИО в дательном падеже (вписано пользователем в Word 23.10)
NAME_DATIVE = 'Нецветаеву Никите Викторовичу'
i = find_para(x, 'Фамилия, имя')
def put_name(rs):
    out, done = [], False
    for r in rs:
        if HL.search(r):
            if not done:
                out.append(set_text(r, NAME_DATIVE))
                done = True
            continue
        out.append(r)
    return out
x = edit_runs(x, i, put_name)

# Тема — сразу после подписи «1 Тема курсового проекта» вместо подчёркиваний:
# так освобождается строка для исходных данных и пункт 6 остаётся на лицевой стороне
i = find_para(x, 'Разработка …')
x = edit_runs(x, i, lambda rs: [set_text(r, 'веб-приложения для изучения иностранных слов на основе интервального повторения') if HL.search(r) else r for r in rs])
x = edit_runs(x, i, lambda rs: [set_text(rs[0], 'Разработка веб-приложения для изучения иностранных слов на основе интервального повторения')] + [r for r in rs if '<w:tab/>' in r])
label_i = find_para(x, '1 Тема курсового проекта')
assert label_i == i - 1
label, theme = paragraphs(x)[label_i].group(0), paragraphs(x)[i].group(0)
first_run = runs_of(label)[0].group(0).replace('<w:t>1 Тема курсового проекта</w:t>', '<w:t xml:space="preserve">1 Тема курсового проекта </w:t>')
merged = label[:runs_of(label)[0].start()] + first_run + ''.join(r.group(0) for r in runs_of(theme)) + '</w:p>'
m1, m2 = paragraphs(x)[label_i], paragraphs(x)[i]
x = x[:m1.start()] + merged + x[m2.end():]

# Исходные данные — 4 строки, текст целиком свой, а не фраза из шаблона
SOURCE_DATA = ('Разработать веб-приложение для изучения иностранных слов, содержащее каталог наборов слов, '
               'возможность тренировки с расчётом даты повторения по алгоритму SM-2, просмотр статистика прогресса, '
               'импорт и экспорт слов. В приложении должно быть реализовано разграничение прав доступа для гостя, '
               'ученика и администратора.')  # формулировка пользователя (23.10)
i = find_para(x, 'Разработать серверную')
def source_data(rs):
    out, done = [], False
    for r in rs:
        if '<w:tab/>' in r:
            out.append(r)
        elif not done:
            out.append(set_text(r, SOURCE_DATA))
            done = True
    return out
x = edit_runs(x, i, source_data)
nxt = paragraphs(x)[i + 1].group(0)
assert para_text(nxt) == '' and '<w:tab/>' in nxt, 'ожидалась пустая подчёркнутая строка'
x = replace_para(x, i + 1, '')

# «Студент группы ИСПП-34, 4 курса»
i = find_para(x, 'Студент группы')
x = edit_runs(x, i, lambda rs: [set_text(r, '34') if '>NN<' in r else (set_text(r, '4') if HL.search(r) else r) for r in rs])

assert not HL.search(x), 'остались выделенные заполнители: ' + str([para_text(x[m.start()-300:m.end()+300]) for m in HL.finditer(x)])
open(path, 'w', encoding='utf-8').write(x)
pack(d, os.path.join(OUT, 'Лист задания.docx'))
shutil.rmtree(S)
print('готово:', OUT)
