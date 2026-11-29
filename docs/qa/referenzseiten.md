# QA: Kernseiten und Referenzseiten

Stand: 2026-11-14 · Version 1.0 · Grundlage: US-E18-001 (AK5 und Hinweise) · Anforderungen: R-A11Y-01, R-A11Y-02, R-DOD-02, R-DS-02, R-PERF-02

## Zweck

Diese Liste ist die einzige Quelle für die Seiten, auf denen automatisierte und manuelle Qualitätsprüfungen laufen. Alle Stories, die von „Kernseiten“ oder „Referenzseiten“ sprechen, verweisen auf diese Datei. axe-core, Lighthouse, Screenshot-Vergleich (Visual Regression) und der Headless-Request-Test lesen die zu prüfenden Seiten ausschließlich aus der Tabelle unten (US-E18-001/AK5).

- **Kernseiten:** alle 30 Seiten KS-01 bis KS-30.
- **[R] Referenzseiten:** 20 Kernseiten, auf denen zusätzlich die vertieften Prüfungen laufen (Kontrast in Light und Dark Mode, RTL-Baseline, Token-Vergleich über Moodle-Versionen, Core Web Vitals, Zielgrößen, Reflow bei 320 px).
- **[T] Screenshot-Vergleich:** 10 Kernseiten, die den Screenshot-Vergleich beim Import eines Branding-Pakets in eine frische Instanz abdecken (US-E20-004/AK2).
- Jede Kernseite trägt genau ein Kennzeichen, entweder [R] oder [T].
- **Nicht enthalten:** Seiten des KI-Pakets (E26, E27) und KI-Bedienelemente des Moodle-Kerns. Die Kernseiten werden ohne KI-Paket geprüft; US-E19-014/AK3 stellt sicher, dass auf ihnen kein KI-Bedienelement erscheint. Plugin-Seiten mit eigener Oberfläche außerhalb dieser Liste prüft US-E18-010.

## Versionierung

- Die Datei liegt im Repository unter docs/qa/referenzseiten.md und wird wie Code versioniert (ADR-0001).
- Jede Änderung (Seite hinzufügen, entfernen, Kennzeichen ändern, URL-Muster oder Testdatensatz ändern) erfolgt per Merge Request mit Begründung und erhöht die Version: Kennzeichen- oder Seitenwechsel erhöhen die Hauptversion, Korrekturen an Pfad, Rolle oder Testdatensatz die Nebenversion.
- KS-IDs sind stabil und werden nie umnummeriert. Eine entfernte Seite behält ihre ID mit dem Vermerk „entfernt“ und dem Datum; neue Seiten erhalten die nächste freie ID.
- Die Aufteilung 30 Kernseiten, davon 20 [R] und 10 [T], ist in US-E18-001 festgelegt. Eine Änderung dieser Zahlen erfordert zuerst eine Änderung der Story.
- Wird eine Seite oder ihr Kennzeichen geändert, werden die betroffenen Screenshot-Baselines im selben Merge Request neu erzeugt und im Review freigegeben.

| Version | Datum | Änderung |
|---|---|---|
| 1.0 | 2026-11-14 | Erstfassung mit KS-01 bis KS-30 |

## Testdatensätze

| ID | Inhalt |
|---|---|
| TD-01 | Instanz mit Standard-Preset ohne KI-Paket, Sprache Deutsch, Theme mit Standard-Tokens, Light Mode als Ausgangszustand |
| TD-02 | Referenzkurs „QA-Kurs“ mit 4 Abschnitten, je einer Aufgabe, einem Test (5 Fragen), einem Forum mit 1 Diskussion und 3 Antworten, einer Textseite, einer H5P-Aktivität, Abschlussbedingungen und einem Badge |
| TD-03 | Testnutzer: qa-lernende (eingeschrieben in QA-Kurs, 1 Abgabe, 1 Testversuch, 1 Bewertung, 1 Badge, 1 Zertifikat, 2 ungelesene Nachrichten, 3 Fristen in den nächsten 7 Tagen), qa-lehrende (Rolle Lehrende im QA-Kurs, 5 offene Abgaben), qa-autorin (Kursersteller, Rolle Lehrende ohne Bewertungsrecht), qa-admin (Instanz-Admin), qa-fuehrung (Führungskraft mit 5 Teammitgliedern über US-E16-014) |
| TD-04 | Starter-Site „Weiterbildung“ installiert (US-E12-007) mit Startseite und einer im Builder erstellten Landingpage |
| TD-05 | Sprachpaket Arabisch aktiv, Testnutzer qa-lernende-ar mit Sprache Arabisch (dir="rtl"), sonst wie TD-03 |
| TD-06 | Neu provisionierte Instanz vor Abschluss des Setup-Assistenten (US-E21-006) |

## Kernseiten

Abkürzungen in der Spalte „Tests“: **A** axe-core, **L** Lighthouse (Light und Dark Mode), **K** Tastaturtest, **Z** Zoom 400 % und Reflow, **VR** Visual Regression, **H** Headless-Request-Test und CSP-Prüfung.

| KS-ID | Seite | Moodle-Pfad bzw. Seitentyp | Rolle (Testnutzer) | Testdatensatz | Kennzeichen | Tests | Relevante Stories |
|---|---|---|---|---|---|---|---|
| KS-01 | Login | /login/index.php | Gast, nicht angemeldet | TD-01 | [R] | A, L, K, Z, VR, H | US-E01-001, US-E01-003, US-E18-003, US-E19-007 |
| KS-02 | Dashboard Lernende | /my/ | Lernende (qa-lernende) | TD-01, TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E02-001, US-E02-002, US-E02-003, US-E02-009 |
| KS-03 | Meine Kurse | /my/courses.php | Lernende (qa-lernende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E02-003, US-E02-004 |
| KS-04 | Kursseite Lernende | /course/view.php?id={QA-Kurs} | Lernende (qa-lernende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E03-001, US-E03-002, US-E03-003, US-E12-006 |
| KS-05 | Aufgabe, Abgabeansicht | /mod/assign/view.php?id={Aufgabe} | Lernende (qa-lernende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E03-003, US-E18-003 |
| KS-06 | Test, Versuch bearbeiten | /mod/quiz/attempt.php?attempt={Versuch} | Lernende (qa-lernende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E06-005, US-E06-014, US-E18-003 |
| KS-07 | Forum, Diskussion | /mod/forum/discuss.php?d={Diskussion} | Lernende (qa-lernende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E09-006 |
| KS-08 | Textseite in der Fokusansicht | /mod/page/view.php?id={Seite} mit aktiver Fokusansicht | Lernende (qa-lernende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E12-006 (MVP), US-E03-004 (Komfort ab R2), US-E03-009 |
| KS-09 | H5P-Aktivität | /mod/h5pactivity/view.php?id={H5P} | Lernende (qa-lernende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E03-005 |
| KS-10 | Meine Bewertungen im Kurs | /grade/report/user/index.php?id={QA-Kurs} | Lernende (qa-lernende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E06-007, US-E18-003 |
| KS-11 | Profil | /user/profile.php | Lernende (qa-lernende) | TD-03 | [R] | A, L, K, Z, VR, H | US-E01-006 |
| KS-12 | Einstellungen und Darstellungsvorlieben | /user/preferences.php | Lernende (qa-lernende) | TD-03 | [R] | A, L, K, Z, VR, H | US-E01-008, US-E12-003, US-E18-003 |
| KS-13 | Nachrichten | /message/index.php | Lernende (qa-lernende) | TD-03 | [R] | A, L, K, Z, VR, H | US-E09-008, US-E18-003 |
| KS-14 | Kalender, anstehende Termine | /calendar/view.php?view=upcoming | Lernende (qa-lernende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E02-002, US-E09-003 |
| KS-15 | Dashboard Lehrende | /my/ | Lehrende (qa-lehrende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E02-006, US-E06-009 |
| KS-16 | Aufgabe, Bewertungsansicht | mod/assign Bewertungsansicht: /mod/assign/view.php?id={Aufgabe}&action=grader | Lehrende (qa-lehrende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E06-001, US-E06-002, US-E06-003, US-E06-008 |
| KS-17 | Bewertungsbuch | /grade/report/grader/index.php?id={QA-Kurs} | Lehrende (qa-lehrende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E06-009, US-E06-010 |
| KS-18 | Kursseite im Bearbeitungsmodus | /course/view.php?id={QA-Kurs} mit Bearbeiten an | Autorin (qa-autorin) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E05-003, US-E05-004, US-E05-005, US-E05-006 |
| KS-19 | Kursseite mobil mit Kursindex und Primärnavigation | /course/view.php?id={QA-Kurs} im Viewport 360 x 800 CSS-px, Kursindex-Drawer und Primärnavigation geöffnet | Lernende (qa-lernende) | TD-02, TD-03 | [R] | A, L, K, Z, VR, H | US-E04-001, US-E04-002, US-E02-004 |
| KS-20 | Steuerkonsole, Feature-Flags | Steuerkonsole: Modulübersicht mit Feature-Flags | Admin (qa-admin) | TD-01 | [R] | A, L, K, Z, VR, H | US-E14-004, US-E14-005, US-E14-010 |
| KS-21 | Startseite der Starter-Site | / (Frontpage) | Gast, nicht angemeldet | TD-04 | [T] | A, L, K, Z, VR, H | US-E12-007, US-E13-001, US-E15-013 |
| KS-22 | Landingpage aus dem Builder | Builder-Landingpage mit eigener URL | Gast, nicht angemeldet | TD-04 | [T] | A, L, K, Z, VR, H | US-E13-003, US-E13-009 |
| KS-23 | Builder, Bearbeitungsoberfläche | Builder: Startseite bearbeiten mit Blockbibliothek und Live-Vorschau | Admin (qa-admin) | TD-04 | [T] | A, L, K, Z, VR, H | US-E13-001, US-E13-002, US-E13-010, US-E13-011, US-E14-015 |
| KS-24 | Setup-Assistent, Schritt Branding | Setup-Assistent: Schritt 2 „Branding“ | Admin (qa-admin) | TD-06 | [T] | A, L, K, Z, VR, H | US-E14-001, US-E21-006 |
| KS-25 | Steuerkonsole, Einstellungssuche | Steuerkonsole: Einstellungssuche mit Trefferliste und Einstellungsansicht | Admin (qa-admin) | TD-01 | [T] | A, L, K, Z, VR, H | US-E14-002, US-E14-003, US-E14-013, US-E14-015 |
| KS-26 | Kurs aus Vorlage anlegen | /course/edit.php mit Vorlagenauswahl und Kurz-Assistent | Autorin (qa-autorin) | TD-02, TD-03 | [T] | A, L, K, Z, VR, H | US-E05-001, US-E05-011 |
| KS-27 | Meine Badges und Zertifikate | /badges/mybadges.php und Zertifikatsliste im Profil | Lernende (qa-lernende) | TD-02, TD-03 | [T] | A, L, K, Z, VR, H | US-E08-002, US-E08-009, US-E18-003 |
| KS-28 | Dashboard Führungskraft mit Teamstatus | /my/ | Führungskraft (qa-fuehrung) | TD-03 | [T] | A, L, K, Z, VR, H | US-E10-003, US-E11-006, US-E10-013 (nur mit Freigabe nach US-E19-015 und aktivem Feature-Flag, US-E11-006/AK7) |
| KS-29 | Dashboard Lernende in Arabisch (RTL) | /my/ mit dir="rtl" | Lernende (qa-lernende-ar) | TD-02, TD-05 | [T] | A, L, K, Z, VR, H | US-E12-005, US-E15-009 |
| KS-30 | Offline-Seite der installierbaren Web-App | Web-App: Offline-Fallback im Viewport 360 x 800 CSS-px | Lernende (qa-lernende) | TD-03 | [T] | A, L, K, Z, VR, H | US-E04-008, US-E04-009 |

## Abdeckung

| Bereich | Kernseiten |
|---|---|
| Lernende | KS-02 bis KS-14, KS-19, KS-27, KS-29, KS-30 |
| Lehrende | KS-15, KS-16, KS-17 |
| Autoren | KS-18, KS-26 |
| Admins | KS-20, KS-24, KS-25 |
| Builder | KS-21, KS-22, KS-23 |
| Führungskräfte | KS-28 |
| Gäste | KS-01, KS-21, KS-22 |
| Mobile | KS-19, KS-30; zusätzlich alle [R] im Viewport 320 bzw. 360 x 800 CSS-px |
| RTL | KS-29; zusätzlich alle [R] gegen die RTL-Baseline |

## Verwendung in Tests

| Test | Seiten | Stories |
|---|---|---|
| axe-core in CI, 0 Verstöße critical und serious | alle 30 Kernseiten | US-E18-001/AK1, US-E02-009/AK3 |
| axe-core Kontrastprüfung in Light und Dark Mode | 20 [R] | US-E12-003/AK3 |
| Lighthouse Accessibility ≥ 95 in Light und Dark Mode | alle 30 Kernseiten | US-E18-001/AK2 |
| Lighthouse mobil und Core Web Vitals (LCP, CLS, INP) | 20 [R] | US-E12-009/AK2, US-E12-007/AK2 |
| Tastaturtest ohne Tastaturfalle | alle 30 Kernseiten | US-E18-002/AK1 |
| Zoom 400 % und Reflow | alle 30 Kernseiten | US-E18-004/AK1 |
| Reflow bei 320 px, Textvergrößerung 200 %, Zielgrößen 24 x 24 CSS-px | 20 [R] | US-E04-001/AK1, US-E04-001/AK2, US-E04-002/AK1 |
| Visual Regression: Token-Vergleich Moodle 5.0 und 5.3 | 20 [R] | US-E12-001/AK3 |
| Visual Regression: RTL-Baseline | 20 [R] | US-E12-005/AK2, US-E15-009/AK1 |
| Visual Regression: Import eines Branding-Pakets, Abweichung unter 1 % | 10 [T] | US-E20-004/AK2 |
| Headless-Request-Test: keine Requests an fremde Hosts | alle 30 Kernseiten | US-E19-007/AK1 |
| CSP-Header-Prüfung | alle 30 Kernseiten | US-E19-002/AK2 |
| Behat: kein KI-Bedienelement ohne KI-Paket | alle 30 Kernseiten | US-E19-014/AK3 |

Hinweise:
- Light und Dark Mode, Viewports und Sprache sind Varianten derselben Kernseite und erhalten keine eigene KS-ID.
- Die manuelle Prüfung nach BITV-Test-Prüfschritten (US-E18-001/AK4) und die Screenreader-Kernaufgaben (US-E18-003/AK1) nutzen die Kernseiten als Stichprobe, sind aber nicht auf sie beschränkt.

## Gültigkeit je Release

Die Zahl 30 Kernseiten, davon 20 [R] und 10 [T], gilt in jedem Release (US-E18-001). Seiten, deren Funktion erst später kommt, werden im MVP durch eine Ersatzseite mit demselben Kennzeichen vertreten.

| KS-ID | ab Release | MVP-Ersatzseite |
|---|---|---|
| KS-08 | MVP (Layout aus US-E12-006) | entfällt |
| KS-26 | MVP für Vorlagenauswahl (US-E05-001); Kurz-Assistent (US-E05-011) ab R2 | Kurs aus Vorlage ohne Kurz-Assistent |
| KS-29 | MVP als RTL-Baseline (US-E12-005) mit dir="rtl" und Testsprache; arabisches Sprachpaket (US-E15-009) ab R3 | RTL-Baseline ohne arabische Übersetzung |
| KS-30 | R2 (US-E04-008) | Aufgabe Abgabeansicht mobil 360 x 800 CSS-px (US-E04-001, US-E06-001) |
| KS-28 | MVP, nur bei Freigabe nach US-E19-015; im Testlauf ist die Freigabe gesetzt | entfällt |
