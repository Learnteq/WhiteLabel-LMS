# Änderungen tool_ltqapidocs

## 0.1.0 (unveröffentlicht)

Erste Vorabversion (Version 2026121200, MATURITY_ALPHA), Inkrement 14 der Phase 7.

- Admin-Seite unter Server > Web Services mit allen Web-Service-Funktionen der Suite aus den Definitionen des Kerns: Navigation je Komponente, Suche ohne JavaScript, Tabellen der Parameter und Rückgabewerte, fehlende Beschreibungen und Hinweise (US-E17-011).
- OpenAPI 3.1 (JSON) als Download, über den Web Service `tool_ltqapidocs_get_openapi` und die Kommandozeile `cli/openapi.php` (`--output`, `--component`, `--check`, `--json` nach ltq-cli-result 1.0.0), mit `x-ltq-since`, `x-ltq-deprecated`, `x-ltq-feature`, `x-ltq-personal-data`.
- Prüfung „0 undokumentierte Funktionen“ als PHPUnit-Test über alle installierten Funktionen der Suite (AK1), Nachweis der Dienstbeschränkung des Kerns (AK2), Versionierungsregel mit `deprecated` (AK3), Fehler `featuredisabled` bei ausgeschaltetem Feature-Schlüssel (AK4).
- Recht `tool/ltqapidocs:view`, Feature-Schlüssel `tool_ltqapidocs`, Privacy `null_provider`.

Reparatur nach Review Runde 1 (ohne neue Versionsnummer, da unveröffentlicht):

- `x-ltq-services` nennt im weitergegebenen Dokument nur aktivierte eingebaute Dienste; eigene Dienste nur auf der Seite und mit `--include-custom-services`.
- `x-ltq-feature` wird bei mehreren Schlüsseln einer Komponente nicht mehr geraten (`null`, Hinweis `ambiguousfeature`); `featuredisabled` wird nur für Funktionen zugesagt, die ihren Schlüssel deklarieren.
- AK1 über die ganze Suite im CI-Eintrag MOODLE_503_STABLE mit PostgreSQL; Behat-Schritte auf den Hauptbereich beschränkt.
