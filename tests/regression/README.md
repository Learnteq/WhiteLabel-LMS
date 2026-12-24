# Regressionstests

Jeder behobene Fehler bekommt einen Test, der vor dem Fix rot war.

Die Tests der Moodle-Plugins liegen nach den Moodle-Konventionen im Plugin selbst: PHPUnit unter `moodle/<typ>/<name>/tests/`, Behat unter `moodle/<typ>/<name>/tests/behat/`. Der Regressionstest steht dort bei der betroffenen Klasse oder dem betroffenen Ablauf und nennt im Kommentar die Befund-ID aus dem QA-Bericht (zum Beispiel `QA-N0.1.0-004`).

Dieser Ordner ist für Regressionstests, die zu keinem einzelnen Plugin gehören (CI-Skripte, Werkzeuge, Auslieferung). Dateiname mit Befund-ID oder Nummer des Issues.

Regressionstests laufen ab Stufe standard bei jedem Merge auf main und bei jedem Release (siehe `TESTING.md`).
