# Диаграммы пояснительной записки

Исходные тексты диаграмм и каркасов — в папке `src` (PlantUML), готовые изображения — в этой папке.

Пересборка всех изображений:

```bash
cd docs/diagrams/src && plantuml -tpng -o .. *.puml
```

Физическая модель БД (`src/db-physical.puml`) строится по структуре созданной базы данных:

```bash
php docs/diagrams/tools/generate-er.php > docs/diagrams/src/db-physical.puml
```
