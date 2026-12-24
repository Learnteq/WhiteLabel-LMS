# QA-Bericht theme_ltq 0.5.0

- Release: `theme_ltq` 0.5.0 (Version 2026122300, MATURITY_ALPHA, `requires` 2025100600, `supported` [501, 503]) · Art: Inkrement, kein Release · Datum: 2026-12-23
- Umfang: sichtbarer Lernpfad auf der Kursseite (US-E07-003). Dieser Kurzbericht hält nur den Review-Befund fest.
- Testumgebung: keine; in diesem Nachtrag wurde nichts ausgeführt.
- Verantwortlich: Entwicklung

## 1 Zusammenfassung

Freigabe: nein. Der Nachtest zum Review-Befund ist nicht gelaufen.

## 2 Ergebnisse je Testart

| Testart | Ergebnis |
|---|---|
| Unit, Integration, End-to-End, Performance, Sicherheit | in diesem Bericht nicht erfasst, nicht ausgeführt |

## 3 Release-Tore Q-REL-01 bis Q-REL-11

Nicht geprüft.

## 4 Befunde

Quelle: Commit 6b700fb (Review-Befund). Die Schwere ist nachträglich aus der Änderung eingestuft, nicht aus dem Review überliefert.

| Nr. | Schwere | Befund | Reparatur | Test | Stand |
|---|---|---|---|---|---|
| QA-TH0.5.0-001 | niedrig | Der Test zum Bearbeitungsmodus prüfte nur eine Lehrperson ohne Lernrolle und damit nicht, dass der Bearbeitungsmodus den Lernpfad ausblendet | Die Person wird zusätzlich als Lernende eingeschrieben; ohne Bearbeitungsmodus muss der Pfad erscheinen, mit ihm nicht | `learning_path_test`; nicht gelaufen | behoben, Nachtest offen |

## 5 Nicht getestet

Für diesen Kurzbericht wurde nichts ausgeführt, auch nicht der geänderte Test. Ergebnisse früherer Läufe zu 0.5.0 sind hier nicht erfasst.

## 6 Risikoakzeptanzen und Freigabe

Keine. Keine Freigabe.
