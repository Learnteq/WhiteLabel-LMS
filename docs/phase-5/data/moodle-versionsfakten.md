# Moodle-Versionsfakten (verifiziert)

Quelle: github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE und main, Datei admin/environment.xml (Stand main) und Verzeichnisstruktur je Zweig. Abruf 2026-11-14.

| Version | Aktuelles Release | PHP mindestens | PostgreSQL | MariaDB | MySQL | public-Verzeichnis |
|---|---|---|---|---|---|---|
| 5.0 | 5.0.12 (Build 20261112) | 8.2.0 | 14 | 10.11 | 8.4 | nein |
| 5.1 | 5.1.9 (Build 20261112) | 8.2.0 | 15 | 10.11 | 8.4 | ja |
| 5.2 | 5.2.5 (Build 20261112) | 8.3.0 | 16 | 10.11 | 8.4 | ja |
| 5.3 | 5.3.1 (Build 20261112) | 8.3.0 | 17 | 11.4 | 8.4 | ja |
| 6.0 (main) | 6.0dev (Build 20261111) | 8.3.0 (Eintrag 5.3, 6.0 noch ohne eigenen Eintrag) | 17 | 11.4 | 8.4 | ja |

Moodle 5.3.1 enthält das AI Subsystem (Provider: anthropic, awsbedrock, azureai, deepseek, gemini, ollama, openai; Placements: courseassist, editor). Kerninventar: `docs/phase-2/data/kern-plugins-moodle-5.3.1.txt`.
