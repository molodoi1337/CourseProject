"""
Подготовка общего англо-русского словаря для демонстрационных наборов.

Исходные данные: database/tools/source/mainWords.json — список слов в формате
{"id": 1, "en": "fly", "ru": "летать", "tr": "[flai]"}.
Результат: database/seeders/data/english-words.json — очищенный список
{"word", "translation", "transcription", "level"}, который загружает VocabularySeeder.

Что делает скрипт:
1. Исключает имена собственные (имена персонажей, города), сокращения-ошибки
   и записи без перевода (перевод совпадает со словом).
2. Исправляет регистр: обычные слова, записанные с заглавной буквы, переводит в строчные;
   названия стран, месяцев, дней недели, языков оставляет с заглавной.
3. Чистит перевод: пробелы, пробел после запятой, служебные маски вида «**l****»,
   латинские буквы, подставленные вместо похожих русских («cовет» → «совет»).
4. Приводит транскрипцию к единой записи IPA: ' → ˈ, , → ˌ, : → ː, ʋ → ʊ, Ɵ → θ;
   удаляет квадратные скобки; транскрипцию в американской записи (ā, ē, CH) отбрасывает.
5. Определяет уровень CEFR по частоте употребления слова (шкала Zipf библиотеки wordfreq):
   чем чаще слово встречается в английских текстах, тем ниже уровень.

Запуск (нужен Python 3 и пакет wordfreq: pip install wordfreq):
    python3 database/tools/prepare_words.py
"""

import json
import re
from collections import Counter
from pathlib import Path

from wordfreq import zipf_frequency

ROOT = Path(__file__).resolve().parents[2]
SOURCE = ROOT / "database/tools/source/mainWords.json"
TARGET = ROOT / "database/seeders/data/english-words.json"

# Пороги частоты (Zipf) для уровней: A1 — самые частые слова, C2 — самые редкие
LEVELS = [("A1", 5.2), ("A2", 4.6), ("B1", 4.1), ("B2", 3.6), ("C1", 3.0)]

# Имена людей, названия городов и мест — для словаря не нужны
PROPER_NAMES = set("""
aileen albert alec alexis alfred allen amy angela angeles anna anne anthony antony arcadia archie asa barbara
barnabas bella bellamy ben bennet berenice bertram beth betty beverley billy blake bradley caesar caleb
cambridge carla carlos catherine charles charley charlotte chris churchill cleopatra colin crawford dalton
dan darwin david des diana dick dorothy dudley dwight edinburgh edmund edward elinor eliza elizabeth elliot
eloise elton emma ernest ernie ethel eugene fairfax fanny forbes franz geoff geoffrey georgiana ginny gloria
golan gus hannah hans harold harriet hari hedwig henrietta hermione horace hugo inga irene isabella isobel
ivan jackson jake james jeanne jeff jenny jerusalem jessamy jessie jill jim joan jonas joseph josephine
josie justin kalgan kate kazan kenneth konrad laurie los louisa louise lucius lucy luke lydia madeira
mansfield marco margaret margarita maria marianne meg mildred molly morton moscow nancy napoleon nat ned
nell owen patsy paul percy perry peter philadelphia philip pompey ralph richard rome ron sam stephen steve
ted teddy thomas tim tommy walter william
""".split())

# Ошибочные или непригодные записи: обрывки, сокращения с неверным переводом, «технический мусор»
EXCLUDED = set("""
el et t st iso hrs rpm dos pre roman interbase superserver subqueries nulls bicyclelist enginedriver
""".split())

# Слова, которые пишутся с заглавной буквы (месяцы, дни недели, страны, языки, праздники)
CAPITALIZED = set("""
January February April May June July August September October November December Jan
Monday Tuesday Wednesday Thursday Friday Saturday Sunday
Germany Egypt England France Italy Russia Europe Asia Britain Venus Antarctic
English French Greek Italian Mexican German British Russian Christian Jew Turk
Christmas Easter Bible I TV OK ABC Dr Ms
""".split())

# Для этих слов перевод — имя собственное и пишется с заглавной буквы
CAPITALIZED_TRANSLATION = set("""
Germany Egypt England France Italy Russia Europe Asia Britain Venus Christmas Easter Bible
""".split())

# Латинские буквы, похожие на русские
HOMOGLYPHS = str.maketrans("aceopxyACEHKMOPTXB", "асеорхуАСЕНКМОРТХВ")

TRANSCRIPTION_FIXES = {"'": "ˈ", "’": "ˈ", ",": "ˌ", "‚": "ˌ", ":": "ː", "ʋ": "ʊ", "Ɵ": "θ", '"': ""}


def clean_word(en: str) -> str:
    en = en.strip()
    return en if en in CAPITALIZED else en.lower()


def clean_translation(ru: str, word: str) -> str:
    ru = re.sub(r"\s*\(?\*[\w*]*\*\)?", "", ru)  # маски подсказок: «**l****», «(*****c*)»
    tokens = []
    for token in re.split(r"(\s+)", ru):
        if re.search(r"[а-яё]", token, re.I) and re.search(r"[a-z]", token, re.I):
            token = token.translate(HOMOGLYPHS)       # «cовет» → «совет»
            token = re.sub(r"[a-z]", "", token, flags=re.I)  # оставшиеся латинские буквы внутри русского слова
        tokens.append(token)
    ru = "".join(tokens)
    ru = re.sub(r",(?=\S)", ", ", ru)        # пробел после запятой
    ru = re.sub(r"\s+", " ", ru).strip()
    if word in CAPITALIZED_TRANSLATION:
        return ru[:1].upper() + ru[1:]
    return ru[:1].lower() + ru[1:]


def clean_transcription(tr: str | None) -> str | None:
    if not tr or not tr.strip():
        return None
    if re.search(r"[āēōäA-Z]", tr):          # американская запись произношения, не IPA
        return None
    tr = tr.strip().strip("[]")
    for old, new in TRANSCRIPTION_FIXES.items():
        tr = tr.replace(old, new)
    return tr.strip() or None


def level_of(word: str) -> tuple[str, float]:
    zipf = zipf_frequency(word.lower(), "en")
    for level, threshold in LEVELS:
        if zipf >= threshold:
            return level, zipf
    return "C2", zipf


def main() -> None:
    source = json.loads(SOURCE.read_text(encoding="utf-8"))
    excluded = Counter()
    seen = set()
    words = []

    for item in source:
        en_key = item["en"].strip().lower()
        if en_key in PROPER_NAMES:
            excluded["имена собственные"] += 1
            continue
        if en_key in EXCLUDED:
            excluded["ошибочные записи"] += 1
            continue
        word = clean_word(item["en"])
        translation = clean_translation(item["ru"], word)
        if not translation or translation.lower() == word.lower():
            excluded["нет перевода"] += 1
            continue
        if word.lower() in seen:
            excluded["повторы"] += 1
            continue
        seen.add(word.lower())
        level, zipf = level_of(word)
        words.append({
            "word": word,
            "translation": translation,
            "transcription": clean_transcription(item.get("tr")),
            "level": level,
            "_zipf": zipf,
            "_id": item["id"],
        })

    # Внутри уровня сначала самые частые слова
    order = {level: i for i, (level, _) in enumerate(LEVELS + [("C2", 0)])}
    words.sort(key=lambda w: (order[w["level"]], -w["_zipf"], w["_id"]))
    for w in words:
        del w["_zipf"], w["_id"]

    TARGET.write_text(json.dumps(words, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")

    print(f"Исходных записей: {len(source)}, в словаре: {len(words)}")
    for reason, count in excluded.items():
        print(f"  исключено ({reason}): {count}")
    print("По уровням:", dict(Counter(w["level"] for w in words)))
    print("Без транскрипции:", sum(1 for w in words if not w["transcription"]))


if __name__ == "__main__":
    main()
