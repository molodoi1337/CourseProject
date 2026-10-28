"""
Сборка пояснительной записки в docx по СТО 1.01–2025 из файлов docs/pz/report/*.md.

Запуск из корня проекта:
    python3 docs/pz/tools/build_report.py 1-requirements.md --start-page 6 --out "docs/pz/docx/Раздел 1.docx"

Разметка исходных файлов:
    # 1 Раздел                  — заголовок раздела (с новой страницы)
    ## 1.1 Подраздел            — заголовок подраздела
    - пункт                     — элемент маркированного списка
    *текст*                     — курсив
    [@ключ], [@ключ, с. 25]     — ссылка на источник из report/sources.txt
    Таблица {#tab:id} Название  — подпись таблицы, затем таблица в формате Markdown
    ![Объект. Вид](файл.png){#fig:id} — рисунок с подписью
    $$ формула $$ {#eq:id}      — формула с номером; следом строки «где …» и «~ …» (пояснения)
    {@tab:id}, {@fig:id}, {@eq:id} — номер таблицы, рисунка или формулы

Нумерация рисунков, таблиц и формул сквозная по всем файлам report/*.md (в порядке имён файлов),
номера источников — по алфавитному списку из всех процитированных источников.
"""
import argparse
import os
import re
import sys

from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_ROW_HEIGHT_RULE, WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_LINE_SPACING, WD_TAB_ALIGNMENT, WD_BREAK
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Mm, Pt, RGBColor, Twips

PZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
REPORT = os.path.join(PZ, 'report')

FONT = 'Times New Roman'
TEXT_WIDTH = Mm(210 - 30 - 15)
INDENT = Cm(1.25)


# ---------- Источники, нумерация и ссылки ----------

def load_sources():
    sources = {}
    for line in open(os.path.join(REPORT, 'sources.txt'), encoding='utf-8'):
        line = line.strip()
        if not line or line.startswith('#'):
            continue
        key, text = (part.strip() for part in line.split('|', 1))
        sources[key] = text
    return sources


def source_order(text):
    """Законы, затем русскоязычные по алфавиту, затем иностранные (СТО, 6.16.2)."""
    law = 0 if text.startswith('Российская Федерация. Законы') else 1
    cyrillic = 0 if re.match(r'[А-Яа-яЁё]', text) else 1
    return law, cyrillic, text.lower().replace('ё', 'е')


def scan(files):
    """Номера таблиц, рисунков, формул и список процитированных источников по всем файлам."""
    labels, counters, cited = {}, {'tab': 0, 'fig': 0, 'eq': 0}, set()
    for path in files:
        text = open(path, encoding='utf-8').read()
        for m in re.finditer(r'\{#(tab|fig|eq):([\w-]+)[^}]*\}', text):
            counters[m.group(1)] += 1
            labels[f'{m.group(1)}:{m.group(2)}'] = counters[m.group(1)]
        for m in re.finditer(r'\[(@[^\]]+)\]', text):
            for part in m.group(1).split(';'):
                cited.add(part.strip().lstrip('@').split(',')[0].strip())
    return labels, cited


def resolve(text, labels, numbers):
    def ref(m):
        key = f'{m.group(1)}:{m.group(2)}'
        if key not in labels:
            sys.exit(f'Нет метки {key}')
        return str(labels[key])

    def cite(m):
        parts = []
        for part in m.group(1).split(';'):
            key, _, page = part.strip().lstrip('@').partition(',')
            if key.strip() not in numbers:
                sys.exit(f'Нет источника {key}')
            parts.append(str(numbers[key.strip()]) + (', ' + page.strip() if page else ''))
        return '[' + ', '.join(parts) + ']'

    text = re.sub(r'\{@(tab|fig|eq):([\w-]+)\}', ref, text)
    return re.sub(r'\[(@[^\]]+)\]', cite, text)


# ---------- Оформление ----------

def set_font(run_or_style, size=14, bold=None, italic=None):
    font = run_or_style.font
    font.name = FONT
    font.size = Pt(size)
    font.color.rgb = RGBColor(0, 0, 0)
    if bold is not None:
        font.bold = bold
    if italic is not None:
        font.italic = italic
    rpr = run_or_style.element.get_or_add_rPr()
    fonts = rpr.find(qn('w:rFonts'))
    if fonts is None:
        fonts = OxmlElement('w:rFonts')
        rpr.insert(0, fonts)
    for attr in ('w:ascii', 'w:hAnsi', 'w:eastAsia', 'w:cs'):
        fonts.set(qn(attr), FONT)
    lang = rpr.find(qn('w:lang'))
    if lang is None:
        lang = OxmlElement('w:lang')
        rpr.append(lang)
    lang.set(qn('w:val'), 'ru-RU')


def paragraph_format(p, indent=True, align=WD_ALIGN_PARAGRAPH.JUSTIFY, spacing=1.5):
    f = p.paragraph_format
    f.first_line_indent = INDENT if indent else Cm(0)
    f.left_indent = Cm(0)
    f.space_before = Pt(0)
    f.space_after = Pt(0)
    f.line_spacing = spacing
    f.alignment = align
    f.widow_control = True


def no_hyphens(p):
    ppr = p._p.get_or_add_pPr()
    ppr.append(OxmlElement('w:suppressAutoHyphens'))


def add_runs(p, text, size=14, bold=None):
    """Текст с курсивом *…*."""
    for i, part in enumerate(re.split(r'\*([^*]+)\*', text)):
        if part:
            run = p.add_run(part)
            set_font(run, size, bold=bold, italic=(i % 2 == 1) or None)


def setup(doc, start_page):
    section = doc.sections[0]
    section.page_width, section.page_height = Mm(210), Mm(297)
    section.left_margin, section.right_margin = Mm(30), Mm(15)
    section.top_margin, section.bottom_margin = Mm(20), Mm(20)
    section.footer_distance = Mm(10)

    normal = doc.styles['Normal']
    set_font(normal)
    paragraph_format(type('P', (), {'paragraph_format': normal.paragraph_format})())

    # Номер страницы внизу по центру (СТО, 6.18.1)
    footer = section.footer.paragraphs[0]
    paragraph_format(footer, indent=False, align=WD_ALIGN_PARAGRAPH.CENTER, spacing=1.0)
    run = footer.add_run()
    set_font(run, 12)
    for tag, text in (('begin', None), (None, 'PAGE'), ('end', None)):
        if tag:
            el = OxmlElement('w:fldChar')
            el.set(qn('w:fldCharType'), tag)
        else:
            el = OxmlElement('w:instrText')
            el.set(qn('xml:space'), 'preserve')
            el.text = text
        run._r.append(el)
    num = OxmlElement('w:pgNumType')
    num.set(qn('w:start'), str(start_page))
    section._sectPr.append(num)

    # Автоматические переносы слов (СТО, 6.1.2), кроме заголовков
    settings = doc.settings.element
    hyph = OxmlElement('w:autoHyphenation')
    settings.append(hyph)


# ---------- Блоки текста ----------

class Builder:
    def __init__(self, doc, labels, numbers):
        self.doc, self.labels, self.numbers = doc, labels, numbers
        self.first = True
        self.after_heading = False

    def blank(self):
        p = self.doc.add_paragraph()
        paragraph_format(p)
        return p

    def text(self, line, indent=True, align=WD_ALIGN_PARAGRAPH.JUSTIFY):
        self.after_heading = False
        p = self.doc.add_paragraph()
        paragraph_format(p, indent=indent, align=align)
        add_runs(p, resolve(line, self.labels, self.numbers))
        if line.endswith(':'):
            p.paragraph_format.keep_with_next = True
        return p

    def heading(self, text, level):
        if level == 1 and not self.first:
            self.doc.add_paragraph().add_run().add_break(WD_BREAK.PAGE)
        elif level == 2 and not self.first and not self.after_heading:
            self.blank()
        self.first = False
        p = self.doc.add_paragraph(style=f'Heading {level}')
        paragraph_format(p, align=WD_ALIGN_PARAGRAPH.LEFT)
        p.paragraph_format.keep_with_next = True
        no_hyphens(p)
        add_runs(p, text, size=16 if level == 1 else 14, bold=True)
        self.blank().paragraph_format.keep_with_next = True
        self.after_heading = True

    def structural(self, text):
        """Заголовок структурного элемента: по центру, прописными, полужирный 16."""
        if not self.first:
            self.doc.add_paragraph().add_run().add_break(WD_BREAK.PAGE)
        self.first = False
        p = self.doc.add_paragraph(style='Heading 1')
        paragraph_format(p, indent=False, align=WD_ALIGN_PARAGRAPH.CENTER)
        no_hyphens(p)
        add_runs(p, text.upper(), size=16, bold=True)
        self.blank()

    def formula(self, expr, label, explanations):
        self.blank()
        p = self.doc.add_paragraph()
        paragraph_format(p, indent=False, align=WD_ALIGN_PARAGRAPH.LEFT)
        stops = p.paragraph_format.tab_stops
        stops.add_tab_stop(Twips(TEXT_WIDTH.twips // 2), WD_TAB_ALIGNMENT.CENTER)
        stops.add_tab_stop(Twips(TEXT_WIDTH.twips), WD_TAB_ALIGNMENT.RIGHT)
        add_runs(p, f'\t{expr}\t({self.labels["eq:" + label]})')
        for i, line in enumerate(explanations):
            q = self.text(line, indent=False)
            if i > 0:
                q.paragraph_format.left_indent = Cm(1.0)
        self.blank()

    def table(self, label, title, rows, percents=None):
        self.blank()
        cap = self.doc.add_paragraph()
        paragraph_format(cap, indent=False, align=WD_ALIGN_PARAGRAPH.LEFT, spacing=1.0)
        cap.paragraph_format.keep_with_next = True
        run = cap.add_run('Таблица')
        set_font(run)
        spacing = OxmlElement('w:spacing')  # разреженный шрифт 2 пт (СТО, 6.14.3)
        spacing.set(qn('w:val'), '40')
        run.element.get_or_add_rPr().append(spacing)
        add_runs(cap, f' {self.labels["tab:" + label]} – {title}')
        self.blank().paragraph_format.keep_with_next = True

        header, aligns, body = rows[0], rows[1], rows[2:]
        centered = [a.strip().startswith(':') and a.strip().endswith(':') for a in aligns]
        table = self.doc.add_table(rows=len(body) + 1, cols=len(header))
        table.style = 'Table Grid'
        table.alignment = WD_TABLE_ALIGNMENT.CENTER
        widths = ([Twips(int(TEXT_WIDTH.twips * w / sum(percents))) for w in percents]
                  if percents else column_widths([header] + body, centered))
        for r, cells in enumerate([header] + body):
            row = table.rows[r]
            row.height = Mm(8)
            row.height_rule = WD_ROW_HEIGHT_RULE.AT_LEAST
            trpr = row._tr.get_or_add_trPr()
            trpr.append(OxmlElement('w:cantSplit'))
            if r == 0:
                trpr.append(OxmlElement('w:tblHeader'))  # повтор головки на следующей странице
            for c, value in enumerate(cells):
                cell = row.cells[c]
                cell.width = widths[c]
                p = cell.paragraphs[0]
                align = WD_ALIGN_PARAGRAPH.CENTER if (r == 0 or centered[c]) else WD_ALIGN_PARAGRAPH.LEFT
                paragraph_format(p, indent=False, align=align, spacing=1.0)
                no_hyphens(p)
                add_runs(p, resolve(value, self.labels, self.numbers), size=12, bold=(r == 0) or None)
                # таблица не разрывается между страницами: каждая строка держится со следующей
                p.paragraph_format.keep_with_next = r < len(body)
                cell.vertical_alignment = 1  # по центру по вертикали
        self.blank()

    def figure(self, title, path, label, width_cm=None, notes=()):
        self.blank()
        p = self.doc.add_paragraph()
        paragraph_format(p, indent=False, align=WD_ALIGN_PARAGRAPH.CENTER, spacing=1.0)
        p.paragraph_format.keep_with_next = True
        p.add_run().add_picture(os.path.join(REPORT, path), width=Cm(width_cm) if width_cm else TEXT_WIDTH)
        self.blank().paragraph_format.keep_with_next = True
        # Пояснительные данные: сплошной текст, одинарный интервал, перед наименованием рисунка (СТО, 6.10.8)
        for note in notes:
            n = self.text(note)
            n.paragraph_format.line_spacing = 1.0
            n.paragraph_format.keep_with_next = True
        cap = self.text(f'Рисунок {self.labels["fig:" + label]} – {title}', indent=False, align=WD_ALIGN_PARAGRAPH.CENTER)
        no_hyphens(cap)
        self.blank()

    def bullet(self, line):
        self.text('- ' + line)


def column_widths(rows, centered):
    cols = len(rows[0])
    weights = []
    for c in range(cols):
        if centered[c]:
            weights.append(max(len(rows[0][c]), 4) * 0.9)
            continue
        longest = max(len(r[c]) for r in rows)
        weights.append(min(max(longest, 8), 70))
    total = sum(weights)
    return [Twips(int(TEXT_WIDTH.twips * w / total)) for w in weights]


def split_row(line):
    return [cell.strip() for cell in line.strip().strip('|').split('|')]


def build(files, out, start_page, with_sources):
    all_files = sorted(os.path.join(REPORT, f) for f in os.listdir(REPORT) if f.endswith('.md'))
    labels, cited = scan(all_files)
    sources = load_sources()
    missing = cited - sources.keys()
    if missing:
        sys.exit(f'Нет в sources.txt: {missing}')
    ordered = sorted(cited, key=lambda k: source_order(sources[k]))
    numbers = {key: i + 1 for i, key in enumerate(ordered)}

    doc = Document()
    setup(doc, start_page)
    for level, size in ((1, 16), (2, 14)):
        style = doc.styles[f'Heading {level}']
        set_font(style, size, bold=True, italic=False)
        style.paragraph_format.space_before = Pt(0)
        style.paragraph_format.space_after = Pt(0)
    b = Builder(doc, labels, numbers)

    for name in files:
        lines = open(os.path.join(REPORT, name), encoding='utf-8').read().split('\n')
        i = 0
        while i < len(lines):
            line = lines[i].rstrip()
            if not line:
                i += 1
            elif line.startswith('## '):
                b.heading(line[3:], 2); i += 1
            elif line.startswith('# '):
                b.heading(line[2:], 1); i += 1
            elif line.startswith('- '):
                b.bullet(line[2:]); i += 1
            elif line.startswith('$$'):
                m = re.match(r'\$\$\s*(.+?)\s*\$\$\s*\{#eq:([\w-]+)\}', line)
                expl = []
                i += 1
                j = i
                while j < len(lines) and not lines[j].strip():
                    j += 1
                if j < len(lines) and lines[j].startswith('где '):
                    i = j
                while i < len(lines) and (lines[i].startswith('где ') or lines[i].startswith('~ ')):
                    expl.append(lines[i] if lines[i].startswith('где ') else lines[i][2:])
                    i += 1
                b.formula(m.group(1), m.group(2), expl)
            elif line.startswith('Таблица {#tab:'):
                m = re.match(r'Таблица \{#tab:([\w-]+)\}\s*(.+?)\s*(?:\{ширины=([\d,]+)\})?$', line)
                rows = []
                i += 1
                while i < len(lines) and not lines[i].strip():
                    i += 1
                while i < len(lines) and lines[i].startswith('|'):
                    rows.append(split_row(lines[i])); i += 1
                b.table(m.group(1), m.group(2), rows, [int(w) for w in m.group(3).split(',')] if m.group(3) else None)
            elif line.startswith('!['):
                m = re.match(r'!\[(.+?)\]\((.+?)\)\{#fig:([\w-]+)(?:\s+ширина=([\d.]+))?\}', line)
                i += 1
                notes = []
                while i < len(lines) and lines[i].startswith('> '):
                    notes.append(lines[i][2:]); i += 1
                b.figure(m.group(1), m.group(2), m.group(3), float(m.group(4)) if m.group(4) else None, notes)
            else:
                b.text(line); i += 1

    if with_sources:
        b.structural('Список использованных источников')
        for key in ordered:
            p = b.text(f'{numbers[key]}. {sources[key]}')

    doc.save(out)
    print(f'{out}: источников процитировано {len(ordered)}, таблиц {sum(1 for k in labels if k.startswith("tab"))}')


if __name__ == '__main__':
    ap = argparse.ArgumentParser()
    ap.add_argument('files', nargs='+')
    ap.add_argument('--out', required=True)
    ap.add_argument('--start-page', type=int, default=1)
    ap.add_argument('--sources', action='store_true', help='добавить список использованных источников')
    args = ap.parse_args()
    build(args.files, args.out, args.start_page, args.sources)
