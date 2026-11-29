# Research-Kit 03: Usability-Testprotokoll (Ausgangslage Standard-Moodle 5.3 und [PRODUKTNAME])

Stand: 2026-11-14 · Status: vorbereitet, Testinstanz und Referenzpfade offen · Bezug: OP-3.04, OP-4.02, US-E29-014, Ziel „SUS mindestens 80 je Persona, Kernaufgaben in höchstens 3 Klicks“ (00-zusammenfassung.md)

Kennzeichnung: **[F]** Fakt mit Quelle · **[A]** Annahme · **[E]** Empfehlung

## 1 Zweck
1. **Ausgangslage (OP-3.04):** SUS, Task Success, Zeit und Klicks auf unverändertem Moodle 5.3 messen. Die veröffentlichten SUS-Werte für Moodle liegen zwischen 57,57 und 76,98 und stammen aus unterschiedlichen Kontexten (phase-3/01-pain-points-top30.md, Belege tracker-66 und peer-14); eine eigene Messung mit unseren Personas und Aufgaben fehlt.
2. **Abnahme (US-E29-014):** Dasselbe Protokoll prüft später jeden Release-Kandidaten von [PRODUKTNAME]. Gleiche Aufgaben, gleiche Messregeln, damit der Unterschied belastbar ist.
3. **Wettbewerbsbewertung (OP-4.02):** Die Bewertung K01 UX/UI für Standard-Moodle (2) und für [PRODUKTNAME] (Zielbild 4) wird mit den Messwerten überprüft (Regel in 04-auswertung-vorlage.md, Abschnitt 5).

## 2 Testumgebung

### 2.1 Ausgangslage Standard-Moodle 5.3
- [F] Moodle 5.3.1 (Build 20261112), unverändert, Theme Boost (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/version.php, abgerufen 2026-11-14).
- Standardeinstellungen nach Installation; nur notwendige Änderungen: Sprachpaket Deutsch, Zeitzone Europe/Berlin, E-Mail an Test-Postfach, Selbstregistrierung aus. Jede Abweichung wird im Testbericht aufgelistet [E].
- Keine Zusatz-Plugins, außer wenn eine Aufgabe sie benötigt und das Plugin im MVP gebündelt ist; dann als eigene Variante kennzeichnen [E].
- Testdaten: Kursgerüste mit dem Kernwerkzeug tool_generator (CLI `maketestcourse.php`, Größen XS bis XXL; github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/admin/tool/generator/cli/maketestcourse.php, abgerufen 2026-11-14), ergänzt um ein Szenario-Skript mit realistischen Inhalten: 3 Kurse je Lernender, Aufgaben mit Fristen in den nächsten 7 Tagen, 12 eingereichte Abgaben, Bewertungen mit Feedback, Aktivitätsabschluss, 2 Pflichtschulungskurse mit globalen Gruppen (Kohorten) je Abteilung.
- P05 in der Ausgangslage: Rolle „Führungskraft“ im Nutzerkontext von 8 Teammitgliedern (Kernmechanismus, den auch US-E10-003 nutzt) und Block `block_mentees` auf dem Dashboard (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/blocks/mentees, abgerufen 2026-11-14). Das ist die nächstliegende Kernkonfiguration; die Messung dokumentiert die Lücke [A].
- P08 und P10: eigene Infrastrukturumgebung (Container oder VM) mit Moodle 5.2 und den MVP-Plugins mod_customcert, mod_attendance und filter_multilang2 für die Upgrade-Aufgabe; dazu ein leeres System für die Selbsthosting-Aufgabe.
- Endgeräte: Laptop mit Firefox und Chrome in aktueller Version; Smartphone (Android und iOS) im mobilen Browser. Die offizielle App wird nicht in der Ausgangslage getestet, sondern in einer eigenen Runde (US-E04-011) [E].

### 2.2 [PRODUKTNAME] (spätere Läufe)
- Release-Kandidat auf derselben Moodle-Version, Starter-Site passend zur Zielgruppe der Teilnehmenden, Standard-Preset, KI-Paket aus (ADR-0003).
- Gleiche Szenariodaten (über Szenario-Skript reproduzierbar).
- Optional zusätzlicher Lauf mit KI-Paket als getrennte Variante; Ergebnisse werden nie mit dem Lauf ohne KI vermischt.

## 3 Ablauf einer Sitzung (45 Minuten Test)
| Schritt | Minuten | Inhalt |
|---|---|---|
| 1 | 3 | Einwilligung bestätigt (siehe 01), Hinweis: Wir testen die Software, nicht Sie |
| 2 | 2 | Vorfragebogen: Erfahrung mit Moodle (keine, unter 1 Jahr, 1 bis 3 Jahre, länger), Gerät, assistive Technik |
| 3 | 30 | 5 bis 7 Aufgaben in fester, je Persona dokumentierter Reihenfolge; nach jeder Aufgabe die Single-Ease-Frage (1 sehr schwierig bis 7 sehr leicht) [A, gängige Ergänzung zum SUS nach Sauro und Lewis, Fachwissen, nicht gegen Originalquelle geprüft] |
| 4 | 5 | SUS-Fragebogen (Abschnitt 6) |
| 5 | 5 | Nachgespräch: Was war am schwierigsten? Was am angenehmsten? |

- Moderation: Laut-Denken erlaubt, aber keine Hilfe. Ein Hinweis nur nach Abbruchkriterium, dann gilt die Aufgabe als nicht erfolgreich.
- Bei Teilnehmenden mit Screenreader: 60 Minuten Testblock, nur 4 bis 5 Aufgaben, eigenes Gerät und eigene Einstellungen bevorzugt (Abschnitt 8).

## 4 Messgrößen und Regeln

| Messgröße | Definition | Zielwert [PRODUKTNAME] | Quelle Zielwert |
|---|---|---|---|
| Task Success | 1 = Aufgabe ohne Hilfe vollständig gelöst und Erfolgskriterium erfüllt; 0 = nicht gelöst, falsches Ergebnis, Hinweis nötig oder Zeitlimit überschritten. Teilerfolge werden notiert, zählen aber als 0. | mindestens 80 % je Aufgabe | US-E29-014/AK2 |
| Zeit | Sekunden von „Start“ (Aufgabe vorgelesen, Startseite geladen) bis Erfolgskriterium erreicht oder Abbruch. Nur erfolgreiche Versuche gehen in den Median ein. | je Aufgabe, siehe Tabellen | [A] aus Referenzpfad mal 3, gerundet |
| Klicks | Anzahl Aktivierungen von Bedienelementen, die Seite oder Zustand ändern: Mausklick, Tippen, Enter oder Leertaste auf Link, Schaltfläche, Menü, Registerkarte, Auswahl. Nicht gezählt: Texteingabe, Scrollen, Fokusbewegung per Tab oder Screenreader-Navigation, Dialoge des Betriebssystems (Dateiauswahl). Gezählt ab Startzustand bis Erfolgskriterium, auf dem tatsächlich gewählten Weg. | höchstens 3 bei Kernaufgaben | US-E29-014/AK2, 00-zusammenfassung.md |
| Referenzpfad | kürzester Weg, vor dem Test von zwei Personen der Studienleitung unabhängig ermittelt und dokumentiert (Klicks, Zeit einer geübten Person) | wird je Aufgabe und Version eingetragen | [E] |
| Abbruch | Person gibt auf, oder Zeitlimit (Referenzzeit mal 5, mindestens 3, höchstens 10 Minuten) überschritten | | [A] |
| SEQ | Single-Ease-Frage je Aufgabe, 1 bis 7 | Median mindestens 6 bei Kernaufgaben | [A] |
| SUS | Abschnitt 6 | Mittelwert mindestens 80 je Persona | US-E29-014/AK1 |

Hinweis zur Klickregel: Der Zielwert „höchstens 3“ gilt in [PRODUKTNAME] nur für Aufgaben, die als Kernaufgabe markiert sind (Spalte K). Für die Ausgangslage wird der tatsächliche Wert ohne Zielvorgabe erfasst. Klickzahlen werden zusätzlich als automatisierte Behat-Szenarien hinterlegt (US-E29-014, Hinweise).

## 5 Aufgaben je Persona
Legende: **K** = Kernaufgabe (Klickziel höchstens 3), **Zeit** = Zielzeit [PRODUKTNAME] als Median [A], **Base** = in Ausgangslage Standard-Moodle 5.3 testbar (ja, Lücke = Funktion fehlt, Messung dokumentiert die Lücke, nein = nicht testbar). Startzustand ist, sofern nicht anders genannt, das Dashboard nach Anmeldung.

### P01 Lea, Lernende
| ID | Szenario (vorzulesen) | Erfolgskriterium | K | Zeit | Base | Story | PP |
|---|---|---|---|---|---|---|---|
| T01-1 | „Sie haben 10 Minuten Zeit. Öffnen Sie die Aufgabe, die als Nächstes fällig ist.“ | richtige Aktivität geöffnet | ja | 20 s | ja | US-E02-001 | PP-10 |
| T01-2 | „Nennen Sie alle Abgaben, die in den nächsten 7 Tagen fällig sind.“ | alle 3 genannt, keine falsche | ja | 30 s | ja | US-E02-002 | PP-10, PP-12 |
| T01-3 | „Machen Sie im Kurs Statistik dort weiter, wo Sie zuletzt aufgehört haben.“ | zuletzt geöffnete, nicht abgeschlossene Aktivität erreicht | ja | 20 s | ja | US-E03-001 | PP-10, PP-31 |
| T01-4 | „Reichen Sie die bereitgestellte Datei für die Aufgabe ‚Essay 1‘ ein und prüfen Sie, ob sie angekommen ist.“ (Start: Aufgabenseite) | Abgabe eingereicht, Person benennt Bestätigung | ja | 90 s | ja | US-E06-017 | PP-19 |
| T01-5 | „Lesen Sie das Feedback zu Ihrer letzten bewerteten Abgabe.“ | Feedbacktext gefunden und sinngemäß wiedergegeben | ja | 40 s | ja | US-E06-007 | PP-19 |
| T01-6 | „Wie viel Prozent des Kurses Statistik haben Sie abgeschlossen?“ | Wert korrekt (Toleranz 5 Prozentpunkte) | nein | 30 s | ja | US-E02-003, US-E03-003 | PP-19 |
| T01-7 | „Abonnieren Sie Ihre Termine in Ihrem eigenen Kalender.“ | Kalender-URL kopiert oder exportiert | nein | 90 s | ja | US-E09-003 | PP-12 |

Mobil: T01-1, T01-2 und T01-4 werden zusätzlich auf dem Smartphone getestet (US-E04-001).

### P02 Tobias, Lehrender
| ID | Szenario | Erfolgskriterium | K | Zeit | Base | Story | PP |
|---|---|---|---|---|---|---|---|
| T02-1 | „Wie viele Abgaben warten in allen Ihren Kursen auf eine Bewertung?“ | Zahl korrekt | ja | 30 s | ja | US-E02-006 | PP-08 |
| T02-2 | „Bewerten Sie die Abgabe von Person A in ‚Essay 1‘ mit 12 Punkten und dem Feedback ‚Gute Gliederung‘.“ (Start: Kursseite; Texteingabe zählt nicht als Klick, Speichern zählt) | Note und Feedback gespeichert | ja | 60 s | ja | US-E06-001 | PP-08 |
| T02-3 | „Wie viel Prozent der Abgaben in ‚Essay 1‘ sind schon bewertet?“ | Wert korrekt | ja | 30 s | ja | US-E06-009 | PP-08 |
| T02-4 | „Senden Sie eine Ankündigung an alle Teilnehmenden: ‚Sitzung am Freitag entfällt‘.“ | Beitrag im Ankündigungsforum, Versand an alle | ja | 60 s | ja | US-E09-005 | PP-11, PP-12 |
| T02-5 | „Welche Teilnehmenden liegen im Kurs zurück (unter 50 % abgeschlossen)?“ | Liste korrekt | nein | 90 s | ja | US-E10-002 | PP-14 |
| T02-6 | „Gewichten Sie ‚Essay‘ mit 40 % und ‚Klausur‘ mit 60 % in der Gesamtnote.“ | Gewichtung korrekt gespeichert | nein | 180 s | ja | US-E06-015 | PP-08 |

### P03 Mira, Kursautorin
| ID | Szenario | Erfolgskriterium | K | Zeit | Base | Story | PP |
|---|---|---|---|---|---|---|---|
| T03-1 | „Legen Sie einen neuen Kurs ‚Arbeitsschutz 2027‘ auf Basis der Vorlage ‚Pflichtschulung‘ an.“ (Ausgangslage: Vorlage als Kurs vorhanden, Weg über Kopieren oder Wiederherstellen erlaubt) | Kurs mit Struktur der Vorlage vorhanden | nein | 5 min (Persona-Ziel unter 15 min) | ja | US-E05-001 | PP-07, PP-15 |
| T03-2 | „Fügen Sie in Abschnitt 2 eine Aufgabe ‚Reflexion‘ hinzu.“ (Start: Kursseite) | Aktivität im richtigen Abschnitt | ja | 45 s | ja | US-E05-003 | PP-07 |
| T03-3 | „Verschieben Sie Abschnitt 4 vor Abschnitt 2, nur mit der Tastatur.“ | Reihenfolge korrekt | nein | 60 s | ja | US-E05-005 | PP-07, PP-25 |
| T03-4 | „Prüfen Sie den Text auf der Startseite des Kurses auf Barrierefreiheitsprobleme und beheben Sie das gemeldete.“ | Problem erkannt und behoben | nein | 3 min | ja | US-E05-006 | PP-32 |
| T03-5 | „Binden Sie das bereitgestellte H5P-Paket in Abschnitt 3 ein.“ | H5P-Inhalt angezeigt | nein | 2 min | ja | US-E17-003 | PP-07 |

### P04 Dr. Kaya, Bildungsmanagerin
| ID | Szenario | Erfolgskriterium | K | Zeit | Base | Story | PP |
|---|---|---|---|---|---|---|---|
| T04-1 | „Wie hoch ist die Abschlussquote der Pflichtschulung Datenschutz je Abteilung?“ | Werte korrekt für alle Abteilungen | ja | 60 s | ja (Report Builder) | US-E10-001, US-E10-004 | PP-14 |
| T04-2 | „Exportieren Sie diesen Bericht als CSV.“ | Datei erzeugt | ja | 20 s | ja | US-E10-005 | PP-14 |
| T04-3 | „Weisen Sie die Pflichtschulung allen Personen der Abteilung Vertrieb mit Frist 31. März zu.“ | Zuweisung und Frist wirksam | nein | 3 min | ja (über Kohorten-Einschreibung, Frist als Lücke) | US-E11-001, US-E11-002 | PP-14 |
| T04-4 | „Stellen Sie ein, dass die Schulung jährlich wiederholt werden muss.“ | Zyklus eingerichtet | nein | 3 min | Lücke | US-E11-003 | PP-14 |

### P05 Jens, Führungskraft
| ID | Szenario | Erfolgskriterium | K | Zeit | Base | Story | PP |
|---|---|---|---|---|---|---|---|
| T05-1 | „Sehen Sie nach, wer in Ihrem Team die Pflichtschulung Arbeitsschutz noch nicht abgeschlossen hat.“ | alle offenen Personen korrekt genannt | ja | 30 s | Lücke (block_mentees zeigt Personen, keinen Schulungsstatus) | US-E10-003, US-E11-006 | PP-14 [A] |
| T05-2 | „Wer ist überfällig? Erinnern Sie genau diese Personen.“ | Erinnerung nur an überfällige Personen | ja | 45 s | Lücke | US-E11-006 | PP-12 |
| T05-3 | „Sie haben diese E-Mail erhalten (Eskalation). Was ist zu tun? Erledigen Sie es.“ (Start: E-Mail im Test-Postfach) | betroffene Personen aus der Nachricht erkannt und Team-Sicht geöffnet | ja | 60 s | Lücke | US-E11-005 | PP-12 |
| T05-4 | „Welche Informationen über Ihre Mitarbeitenden können Sie hier sehen, welche nicht?“ | Person benennt korrekt: Status und Fristen sichtbar, Noten und Verweildauer nicht | nein | 60 s | nein (erst [PRODUKTNAME]) | US-E10-003/AK3, ADR-0007 | keiner |

Für die Ausgangslage gilt: Task Success 0 ist bei Lücken erwartet; erfasst werden Lösungsversuche, Zeit bis zur Aufgabe und Ersatzwege (z. B. Nachfrage beim Bildungsmanagement). Der SUS wird trotzdem erhoben, mit dem Hinweis im Bericht.

### P06 Sandra, Instanz-Admin
| ID | Szenario | Erfolgskriterium | K | Zeit | Base | Story | PP |
|---|---|---|---|---|---|---|---|
| T06-1 | „Ändern Sie die Mindestlänge für Passwörter auf 12 Zeichen.“ | Einstellung gespeichert | ja | 45 s | ja | US-E14-002 | PP-23 |
| T06-2 | „Laden Sie das bereitgestellte Logo hoch und setzen Sie die Markenfarbe #1A5276.“ | Logo und Farbe sichtbar | nein | 2 min | ja | US-E15-001 | PP-04 |
| T06-3 | „Schalten Sie Badges für die gesamte Plattform ab, ohne Daten zu löschen.“ | Funktion aus, vorhandene Badges erhalten | ja | 45 s | ja | US-E14-004, US-E14-005 | PP-23, PP-13 |
| T06-4 | „Erzwingen Sie die Zwei-Faktor-Anmeldung für alle Admins.“ | MFA für Admin-Rolle aktiv | nein | 3 min | ja (tool_mfa) | US-E16-006 | PP-23 |
| T06-5 | „Exportieren Sie die aktuelle Konfiguration, um sie auf der Testinstanz einzuspielen.“ | Exportdatei erzeugt | nein | 2 min | ja (tool_admin_presets) | US-E14-007 | PP-23 |
| T06-6 | „Bereiten Sie die Anmeldung über den Identitätsanbieter Ihrer Organisation (OpenID Connect) vor; die Zugangsdaten liegen bereit.“ | Dienst konfiguriert, Testanmeldung erfolgreich | nein | 10 min | ja (auth_oauth2) | US-E16-002 | PP-17 |

Kernwerkzeuge tool_mfa, tool_admin_presets und tool_oauth2 sind in 5.3 vorhanden (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/admin/tool, abgerufen 2026-11-14).

### P07 Marco, Partner-Admin (nur [PRODUKTNAME] ab R2)
| ID | Szenario | Erfolgskriterium | K | Zeit | Base | Story |
|---|---|---|---|---|---|---|
| T07-1 | „Legen Sie für Kunde ‚Muster AG‘ eine Instanz unter Ihrer Marke an.“ | Instanz erreichbar, Partnermarke sichtbar | nein | unter 10 min | nein | US-E24-003 |
| T07-2 | „Wie hoch ist die Abrechnung für Muster AG im letzten Monat?“ | Betrag korrekt | ja | 30 s | nein | US-E24-004 |
| T07-3 | „Stellen Sie die Absenderadresse auf Ihre Domain um.“ | Domain validiert | nein | 5 min | nein | US-E24-005 |

### P08 Plattformbetrieb (Betriebsaufgaben)
Klickzahlen sind hier nicht aussagekräftig; gemessen werden Dauer, Zahl manueller Schritte, Fehler und Erfolg. SUS nur im Lauf mit [PRODUKTNAME] (Betriebskonsole), in der Ausgangslage SEQ und Nachgespräch [E].

| ID | Szenario | Erfolgskriterium | Zielwert [PRODUKTNAME] | Base | Story | PP |
|---|---|---|---|---|---|---|
| T08-1 | „Ermitteln Sie, ob alle installierten Plugins mit Moodle 5.3 kompatibel sind.“ | korrektes Ergebnis je Plugin | unter 5 min, 0 manuelle Recherche | ja | US-E29-007 | PP-03 |
| T08-2 | „Aktualisieren Sie die Testinstanz von 5.2 auf 5.3 mit allen Plugins.“ | Instanz läuft, Plugins aktiv, Smoke-Test grün | ohne manuellen Eingriff | ja | US-E23-004, US-E29-007 | PP-02, PP-09 |
| T08-3 | „Das Upgrade ist fehlgeschlagen (präparierter Fehler). Stellen Sie den vorherigen Stand her.“ | alter Stand läuft, keine Datenverluste seit Upgrade-Start | automatisch, unter 15 min | ja | US-E23-005 | PP-02 |
| T08-4 | „Prüfen Sie, ob auf dieser Instanz Kerndateien verändert wurden.“ | Abweichung korrekt gefunden | unter 2 min | ja | US-E29-016 | PP-03 |

### P09 Frau Albers, Auditorin
| ID | Szenario | Erfolgskriterium | K | Zeit | Base | Story | PP |
|---|---|---|---|---|---|---|---|
| T09-1 | „Erstellen Sie einen Nachweis, wer die Pflichtschulung Datenschutz am Stichtag 30. Juni abgeschlossen hatte.“ | korrekte Liste zum Stichtag | nein | 3 min | Lücke (nur aktueller Stand im Kern) [A] | US-E25-002 | PP-14 |
| T09-2 | „Wer hat in den letzten 30 Tagen Einstellungen geändert?“ | Änderungen mit Person und Datum genannt | ja | 45 s | ja (report_configlog) | US-E25-003 | keiner |
| T09-3 | „Finden Sie das Verzeichnis der Verarbeitungstätigkeiten der Plattform.“ | Verzeichnis geöffnet oder exportiert | ja | 45 s | ja (tool_dataprivacy) | US-E25-004 | keiner |

[F] report_configlog und tool_dataprivacy sind in 5.3 enthalten (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade public/report/configlog und public/admin/tool/dataprivacy, abgerufen 2026-11-14).

### P10 Deniz, Entwickler
| ID | Szenario | Erfolgskriterium | Zielwert | Base | Story |
|---|---|---|---|---|---|
| T10-1 | „Lesen Sie per Web Service die Struktur von Kurs 3 aus.“ | korrekte JSON-Antwort mit Abschnitten | unter 20 min inkl. Token | ja (core_course_get_contents) | US-E28-003, US-E17-011 |
| T10-2 | „Fügen Sie über einen Ausgabe-Hook einen Hinweis im Seitenkopf ein, ohne das Theme zu ändern.“ | Hinweis sichtbar, Theme unverändert | unter 30 min | nein (Hooks von [PRODUKTNAME]) | US-E28-001 |
| T10-3 | Tagebuchstudie: „Setzen Sie eine Instanz nur mit der Dokumentation auf.“ | Instanz läuft, Anmeldung möglich | unter 1 Tag (Persona-Ziel) | ja (Moodle-Installationsdoku) | US-E20-006 |

[F] Der Web Service core_course_get_contents ist in 5.3 definiert (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/lib/db/services.php, abgerufen 2026-11-14).

## 6 SUS-Fragebogen (deutsch)

### 6.1 Herkunft der Übersetzung
- **Eigene Arbeitsübersetzung** der Learnteq UG nach dem englischen Original der System Usability Scale (Brooke, 1996; Fachwissen, Originalquelle nicht abgerufen). „System“ wird durch „Lernplattform“ ersetzt [E].
- [F] Es gibt mehrere veröffentlichte deutsche Fassungen, die vor dem Feldeinsatz geprüft und bevorzugt verwendet werden sollen (laut Websuche vom 2026-11-14, Originale aus der Umgebung nicht abrufbar):
  - Rummel, Ruegenhagen u. a. (SAP, 2013), laut Suchergebnis gemeinfrei veröffentlicht in der SAP Community („System Usability Scale jetzt auch auf Deutsch“).
  - Gao, Kortum und Oswald (2020): Multi-Language Toolkit for the System Usability Scale, International Journal of Human-Computer Interaction 36 (20), DOI 10.1080/10447318.2020.1801173; deutsche Fassung psychometrisch geprüft.
  - Lohmann und Schäffer (2013) sowie eine positiv formulierte deutsche Fassung im International Journal of Human-Computer Interaction (2024, Universität St. Gallen).
  - Brix u. a. (GMDS 2023, Studies in Health Technology and Informatics, DOI 10.3233/SHTI230699) vergleichen vier deutsche Fassungen; laut Suchergebnis gilt nur die von Gao u. a. als systematisch validiert, die von Rummel u. a. als guter Kompromiss.
- [E] Entscheidung vor Feldstart: Fassung Rummel u. a. verwenden, wenn Wortlaut und Gemeinfreiheit an der Originalseite bestätigt sind; sonst Gao u. a. mit Lizenzprüfung. Die Arbeitsübersetzung unten dient nur für Pilot und Vorbereitung. Die Wahl wird festgehalten und in allen Läufen (Ausgangslage und [PRODUKTNAME]) identisch verwendet.

### 6.2 Arbeitsübersetzung (eigene Übersetzung, nicht validiert)
Antwortskala je Aussage: 1 = stimme überhaupt nicht zu, 2, 3, 4, 5 = stimme voll zu. Alle Aussagen beantworten; bei Unsicherheit die Mitte (3) wählen.

| Nr. | Aussage |
|---|---|
| 1 | Ich kann mir vorstellen, diese Lernplattform regelmäßig zu nutzen. |
| 2 | Ich fand die Lernplattform unnötig kompliziert. |
| 3 | Ich fand die Lernplattform einfach zu bedienen. |
| 4 | Ich glaube, ich bräuchte Unterstützung durch eine technisch versierte Person, um die Lernplattform nutzen zu können. |
| 5 | Ich fand, die verschiedenen Funktionen der Lernplattform waren gut aufeinander abgestimmt. |
| 6 | Ich fand, die Lernplattform war zu uneinheitlich. |
| 7 | Ich nehme an, dass die meisten Menschen sehr schnell lernen, mit dieser Lernplattform umzugehen. |
| 8 | Ich fand die Lernplattform sehr umständlich zu bedienen. |
| 9 | Ich fühlte mich bei der Nutzung der Lernplattform sehr sicher. |
| 10 | Ich musste viel lernen, bevor ich mit der Lernplattform arbeiten konnte. |

Barrierefreie Darstellung: als HTML-Formular mit Radiogruppen je Aussage (fieldset und legend), ohne Matrixtabelle; alternativ mündlich vorlesen und Antwort notieren [E].

### 6.3 Berechnung
- Ungerade Aussagen (1, 3, 5, 7, 9): Wert minus 1. Gerade Aussagen (2, 4, 6, 8, 10): 5 minus Wert. Summe mal 2,5 ergibt 0 bis 100 (Standardverfahren nach Brooke, Fachwissen).
- Fehlt eine Antwort, wird sie mit 3 ersetzt und im Bericht vermerkt; fehlen mehr als eine, wird der Bogen nicht gewertet [A].
- Einordnung: Ein SUS von 68 gilt in der Literatur als Durchschnitt (Sauro und Lewis, Fachwissen, nicht gegen Originalquelle geprüft); das Projektziel 80 liegt deutlich darüber.

## 7 Stichprobe und Auswertung
- Mindestens 5 Personen je getesteter Persona (US-E29-014/AK1). Empfehlung für die Ausgangslage: P01 und P02 je 8, übrige je 5 bis 6, siehe 01-rekrutierung.md [E].
- Kennzahlen je Persona und Aufgabe: Erfolgsquote mit Konfidenzintervall (adjustiertes Wald-Intervall, 90 %), Median der Zeit erfolgreicher Versuche, Median und Maximum der Klicks, Median SEQ. Je Persona: SUS-Mittelwert, Standardabweichung, 90-%-Konfidenzintervall (t-Verteilung) [E].
- Grenzen: Bei 5 bis 8 Personen sind Konfidenzintervalle breit (beim SUS typischerweise mehr als 10 Punkte) [A]. Die Ausgangslage dient als Orientierung, nicht als statistischer Beweis. Ein Vergleich Ausgangslage gegen [PRODUKTNAME] wird als Differenz mit Intervall berichtet; ein Unterschied gilt nur als belegt, wenn sich die Intervalle nicht überschneiden [E].
- Gleiche Personen in beiden Läufen sind erlaubt, aber nicht nötig; Lerneffekte werden durch mindestens 3 Monate Abstand oder neue Personen vermieden [E].
- Ergebnisse anonymisiert in docs/ (US-E29-014/AK3); jede Zielverfehlung wird als Story oder Fehler mit Persona-Bezug erfasst (04-auswertung-vorlage.md).
- Release-Gate (nur [PRODUKTNAME]): SUS unter 80 oder Kernaufgabe unter 80 % Erfolg oder über 3 Klicks blockiert die Freigabe, außer der Auftraggeber erteilt eine dokumentierte Ausnahme (US-E29-014/AK1, AK2).

## 8 Barrierefreiheit im Test
- Teilnehmende mit Screenreader: mindestens 2 bei P01, 1 bei P02, 1 Person mit reiner Tastaturbedienung bei P03 (01-rekrutierung.md). Kombinationen nach eigener Wahl; mindestens je einmal NVDA mit Firefox, JAWS mit Chrome oder Edge und VoiceOver auf iOS werden angestrebt [E].
- Sitzung remote mit eigener Ausstattung bevorzugt; Bildschirmfreigabe mit Ton, damit die Sprachausgabe hörbar ist. Vor Ort: vorbereitetes Gerät mit Standardeinstellungen und Zeit zum Anpassen.
- Klickregel: Aktivierungen per Tastatur oder Screenreader-Befehl auf Bedienelementen zählen als Klick, reine Lese- und Fokusnavigation nicht. Zusätzlich wird die Zahl der Navigationsbefehle bis zum Ziel grob notiert.
- Zeit: wird erfasst, aber getrennt ausgewertet und nicht am Zielwert gemessen [E].
- SUS: geht in den Persona-Mittelwert ein und wird zusätzlich als Teilgruppe ausgewiesen (nur ab 2 Personen, Datenschutz, siehe 01, Abschnitt 5.3).
- Barrierenprotokoll: Jede beobachtete Barriere mit Aufgabe, Seite, Hilfsmittel, Beschreibung, betroffenem WCAG-2.2-Erfolgskriterium (Vorschlag der Studienleitung), Schwere (blockierend, erheblich, gering). Blockierende Barrieren in [PRODUKTNAME] werden als Fehler zu US-E18-001 bis US-E18-004 erfasst; Barrieren in Standard-Moodle sind Kandidaten für Upstream-Beiträge (US-E29-009).
- Ergänzend, nicht ersetzend: automatisierte Prüfung mit axe-core je getesteter Seite (US-E18-010).

## 9 Vorbereitung (Checkliste)
- [ ] Testinstanz Standard-Moodle 5.3.1 mit Szenariodaten, Snapshot zum Zurücksetzen nach jeder Sitzung
- [ ] Referenzpfade je Aufgabe ermittelt und eingetragen (zwei Personen unabhängig)
- [ ] SUS-Fassung entschieden (Abschnitt 6.1)
- [ ] Pilot mit 2 internen Personen, Aufgabentexte angepasst
- [ ] Protokollbögen (04, Abschnitt 3) und Zeitmessung vorbereitet
- [ ] Barrierefreiheit der Einwilligung, Fragebögen und Aufgabentexte geprüft
- [ ] Aufgabenkatalog versioniert (US-E29-014/AK2): Version 1.0 = dieser Stand
