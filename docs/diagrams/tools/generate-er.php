<?php

/*
 * Генерация физической модели БД (PlantUML, нотация IE) по information_schema MySQL.
 * Запуск: php docs/diagrams/tools/generate-er.php > docs/diagrams/src/db-physical.puml
 * Параметры подключения берутся из переменных окружения DB_HOST, DB_USERNAME, DB_PASSWORD, DB_DATABASE.
 * ER_COMPACT=1 — вариант для пояснительной записки: без служебных полей created_at, updated_at, remember_token.
 */
$compact = getenv('ER_COMPACT') === '1';
$pdo = new PDO(
    'mysql:host='.(getenv('DB_HOST') ?: '127.0.0.1').';dbname=information_schema;charset=utf8mb4',
    getenv('DB_USERNAME') ?: 'root',
    getenv('DB_PASSWORD') ?: '',
);
$db = getenv('DB_DATABASE') ?: 'lexicon';
$order = ['roles', 'users', 'languages', 'categories', 'decks', 'cards', 'deck_user', 'card_progress', 'reviews'];
$titles = [
    'roles' => 'Роли', 'users' => 'Пользователи', 'languages' => 'Языки', 'categories' => 'Категории',
    'decks' => 'Наборы слов', 'cards' => 'Карточки', 'deck_user' => 'Изучаемые наборы',
    'card_progress' => 'Прогресс изучения', 'reviews' => 'Журнал повторений',
];
$cols = $pdo->prepare('SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY FROM COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? ORDER BY ORDINAL_POSITION');
$fks = $pdo->prepare('SELECT k.TABLE_NAME, k.COLUMN_NAME, k.REFERENCED_TABLE_NAME, r.DELETE_RULE FROM KEY_COLUMN_USAGE k JOIN REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA WHERE k.TABLE_SCHEMA=? AND k.REFERENCED_TABLE_NAME IS NOT NULL');
$uniq = $pdo->prepare("SELECT s.TABLE_NAME, s.INDEX_NAME, GROUP_CONCAT(s.COLUMN_NAME ORDER BY s.SEQ_IN_INDEX) cols FROM STATISTICS s WHERE s.TABLE_SCHEMA=? AND s.NON_UNIQUE=0 AND s.INDEX_NAME<>'PRIMARY' GROUP BY s.TABLE_NAME, s.INDEX_NAME");
$fks->execute([$db]);
$fkList = $fks->fetchAll(PDO::FETCH_ASSOC);
$fkCols = [];
foreach ($fkList as $f) {
    $fkCols[$f['TABLE_NAME']][$f['COLUMN_NAME']] = $f;
}
$uniq->execute([$db]);
$uk = [];
foreach ($uniq->fetchAll(PDO::FETCH_ASSOC) as $u) {
    $c = explode(',', $u['cols']);
    if (count($c) === 1) {
        $uk[$u['TABLE_NAME']][$c[0]] = true;
    }
}

$out = "@startuml db-physical\n!include style.iuml\nskinparam linetype ortho\nhide circle\nskinparam nodesep 60\nskinparam ranksep 70\n\n";
foreach ($order as $t) {
    $cols->execute([$db, $t]);
    $out .= "entity \"<b>{$t}</b>\\n<size:11>{$titles[$t]}</size>\" as {$t} {\n";
    $rows = $cols->fetchAll(PDO::FETCH_ASSOC);
    if ($compact) {
        $rows = array_values(array_filter($rows, fn ($r) => ! in_array($r['COLUMN_NAME'], ['created_at', 'updated_at', 'remember_token'], true)));
    }
    $pk = array_filter($rows, fn ($r) => $r['COLUMN_KEY'] === 'PRI');
    $rest = array_filter($rows, fn ($r) => $r['COLUMN_KEY'] !== 'PRI');
    $fmt = function ($r) use ($t, $fkCols, $uk) {
        $type = strtoupper($r['COLUMN_TYPE']);
        if (str_starts_with($type, 'ENUM')) {
            $type = 'ENUM(A1…C2)';
        }
        if ($type === 'TINYINT(1)') {
            $type = 'BOOLEAN';
        }
        $marks = [];
        if ($r['COLUMN_KEY'] === 'PRI') {
            $marks[] = 'PK';
        }
        if (isset($fkCols[$t][$r['COLUMN_NAME']])) {
            $marks[] = 'FK';
        }
        if (isset($uk[$t][$r['COLUMN_NAME']])) {
            $marks[] = 'UK';
        }
        $req = $r['IS_NULLABLE'] === 'NO' ? '* ' : '  ';

        return "  {$req}{$r['COLUMN_NAME']} : {$type}".($marks ? ' <<'.implode(',', $marks).'>>' : '')."\n";
    };
    foreach ($pk as $r) {
        $out .= $fmt($r);
    }
    $out .= "  --\n";
    foreach ($rest as $r) {
        $out .= $fmt($r);
    }
    $out .= "}\n\n";
}
foreach ($fkList as $f) {
    $cols->execute([$db, $f['TABLE_NAME']]);
    $nullable = 'NO';
    foreach ($cols->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ($r['COLUMN_NAME'] === $f['COLUMN_NAME']) {
            $nullable = $r['IS_NULLABLE'];
        }
    }
    $parent = $nullable === 'YES' ? '|o' : '||';
    $rule = ['CASCADE' => 'CASCADE', 'RESTRICT' => 'RESTRICT', 'SET NULL' => 'SET NULL', 'NO ACTION' => 'RESTRICT'][$f['DELETE_RULE']];
    $out .= "{$f['REFERENCED_TABLE_NAME']} {$parent}--o{ {$f['TABLE_NAME']} : \"{$f['COLUMN_NAME']}\\n<size:10>ON DELETE {$rule}</size>\"\n";
}
$out .= "\n@enduml\n";
echo $out;
