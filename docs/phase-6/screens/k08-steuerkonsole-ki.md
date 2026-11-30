# Screen k08: Steuerkonsole mit KI-Paket (KI-Governance)

Stand: 2026-11-30 · Datei: `design/screens/k08-steuerkonsole-ki.html` · Basis: Screen 08 `design/screens/08-steuerkonsole.html` (unverändert) · Mandant im Beispiel: Corvana Academy
Kennzeichnung: **[F]** Fakt (gemessen oder im Repository belegt), **[A]** Annahme, **[E]** Empfehlung bzw. Entscheidung.

Getrennte Variante nach ADR-0004, ADR-0016 und ADR-0017. Screen 08 enthält keinerlei KI-Elemente. k08 entsteht aus 08 und ergänzt nur den Reiter, den das KI-Paket über die Registrierung der Steuerkonsole beiträgt, sowie dessen Dialoge. Nach Änderungen an 08 ist k08 neu zu erzeugen.

## 1 Zweck

Instanz-Admin und Datenschutz steuern das optionale KI-Paket an einer Stelle: welche Funktion wo und für wen freigegeben ist, über welchen Provider in welcher Region sie läuft, wie viel sie verbrauchen darf, was protokolliert wird und wie das Paket rückstandsfrei entfernt wird. Ohne Paket existiert der Reiter nicht, und die Suche findet nichts dazu.

## 2 Personas

- **P06 Sandra, Instanz-Admin** (Hauptpersona): Freigaben, Provider, Kontingente.
- **P09 Frau Albers, Auditorin**: Audit-Log, DSFA-Vorlage, Drittlandbestätigung.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E26-001 | Separates Paket, standardmäßig aus | R2 | Hinweis „getrennt installiert, jede Funktion ab Werk aus“; Standard aller Funktionen „aus“ |
| US-E26-002 | Feingranulare Aktivierung | R2 | Funktionen einzeln schaltbar, Freigabe für Kategorie Fachtrainings und Rolle Schulungsautorin, „Freigabe bearbeiten“ |
| US-E26-003 | Provider-Wahl mit EU-Voreinstellung | R2 | AK1 Learnteq-Gateway (Open-Weight, DE) aktiv und empfohlen, weitere Provider wählbar; AK2 Drittland-Provider nur nach ausdrücklicher, protokollierter Bestätigung |
| US-E26-004 | Datenminimierung und kein Training | R2 | AK2 Spalten AV-Vertrag und Kein Training; AK3 Aufbewahrung von Prompt und Antwort 30 Tage |
| US-E26-005 | Audit-Log jeder KI-Nutzung | R2 | AK1 Person, Zeitpunkt, Kontext, Funktion, Provider, Token, Ergebnis, Freigabe; AK2 Status „Fehler“ und „Limit“; AK4 Frist 180 Tage, 30 bis 730 |
| US-E26-006 | Kosten- und Nutzungslimits | R2 | AK1 Warnung bei 80 % mit Benachrichtigung; Kontingent je Mandant, Funktion, Person; AK2 Text ohne Upgrade-Angebot; AK3 Zurücksetzung am Monatsersten |
| US-E26-008 | Menschliche Freigabe | R2 | Spalte „Freigabe“ im Audit-Log (freigegeben, bearbeitet, verworfen) |
| US-E26-009 | Rückstandsfreie Abschaltung und Deinstallation | R2 | Gefahrenzone mit Dialog; AK3 Export des Audit-Logs vor dem Löschen; AK4 übernommene Inhalte bleiben |
| US-E26-010 | DSFA-Vorlage und Verarbeitungsverzeichnis | R2 | AK1 Vorlage als ODT und DOCX, Baustein Verarbeitungsverzeichnis; AK2 Hinweis „seitdem keine Funktion neu freigegeben“ |
| US-E26-011 | Nutzerbezogener Hinweis und Verzicht | R2 | Beschreibung der Lernhilfe nennt Hinweis und Verzicht |
| US-E25-007 | KI-Nutzungsbericht | R2 | Audit-Log als Quelle des Berichts (EP-11) |
| US-E28-010 | Erweiterungsübersicht in der Steuerkonsole | R1.5 | Reiter entsteht nur durch Registrierung |
| US-E19-014 | Kern-KI ohne KI-Paket deaktiviert und gesperrt | MVP | Zustand „Nicht installiert“: keine KI-Elemente |

## 4 Adressierte Pain Points

- **PP-23** Administration unübersichtlich: KI-Governance gebündelt statt verteilt über Kern-Seiten „KI“ und „KI-Berichte“.
- **PP-14** Reporting: Audit-Log mit Export ohne IT-Hilfe.
- **PP-20** Gesamtkosten: Kontingente und Warnschwelle machen Kosten planbar.

## 5 Aufbau (nur Ergänzungen gegenüber 08)

1. **Reiter „KI-Governance“** am Ende der Reiterliste, mit Badge „82 % Kontingent“.
2. **Kopf** mit Erklärung und Badge „KI-Paket 1.0“; vier Kennzahlen (Funktionen freigegeben, Region, Kontingent, DSFA).
3. **Warnung** „80 % des Monatskontingents erreicht“ mit Folgen und Datum der Zurücksetzung.
4. **Gruppe KI-Funktionen**: Gliederungsentwurf (an, Freigabe für Kategorie und Rolle), Quizfragen-Entwurf, Zusammenfassung für Lernende (mit Hinweis „Betriebsrat einbeziehen“), Forenzusammenfassung (Stufe Erweitert). Gleiches Einstellungsmuster wie 08, daher auch Geändert-Status, Stufen und Suche.
5. **Gruppe Provider, Region und Fristen**: Tabelle der Provider mit Betrieb und Region, AV-Vertrag, Trainingsverzicht, übertragener Kennung, Status; Aktivierung des Drittland-Providers über Bestätigungsdialog; Region, Aufbewahrung, Frist des Audit-Logs.
6. **Gruppe Kontingente**: Messbalken für Mandant und Funktion, Einstellungen für Monats- und Personenlimit.
7. **KI-Audit-Log**: Tabelle mit Erfolg, Limit, Fehler, Freigabestatus; Zweckbindung als Text; CSV-Export.
8. **Datenschutz-Folgenabschätzung**: Vorlagen und Baustein.
9. **Gefahrenzone** „KI-Paket deinstallieren“ mit Dialog (Export, Bestätigung per Checkbox).
10. **Prototyp-Leiste:** zusätzlich „KI-Paket: Installiert, Nicht installiert“.

## 6 Zustände

| Zustand | Steuerung | Darstellung |
|---|---|---|
| Installiert | `?paket=an` (Standard) | wie oben |
| Nicht installiert | `?paket=ohne` | Reiter, Panel und Dialoge entfallen, Suche nach „Kontingent“ oder „KI“ liefert 0 Treffer, Tastaturnavigation der Reiter überspringt nichts Verborgenes; Seite entspricht Screen 08 [F: eigener Lauf] |
| Standard, Leer, Laden, Fehler, Erfolg | `?zustand=` | wie Screen 08 |
| Drittlandbestätigung | interaktiv | „Bestätigen“ erst nach Checkbox aktiv, Toast „Bestätigung protokolliert“ |
| Deinstallation | interaktiv | Export anbieten, Bestätigung per Checkbox, Toast mit Hinweis auf Rückstandsprüfung |

## 7 Barrierefreiheit

**Landmarks und Überschriften:** wie 08; Reiter-Panel H2 „KI-Governance“, H3 je Gruppe, Audit-Log, DSFA, Gefahrenzone; Dialoge mit H2.

**Fokusreihenfolge (Ergänzung):**
1. Reiterliste: … „Änderungsprotokoll“, **„KI-Governance“**
2. Im Panel: Gruppe Funktionen (Schalter, „Freigabe bearbeiten“, „Zurücksetzen“), Gruppe Provider (Tabellenbereich, „Aktivieren“, Region, Aufbewahrung, Frist), Gruppe Kontingente (Monatskontingent, Personenlimit), „Als CSV exportieren“, Audit-Tabelle, DSFA-Buttons, „Deinstallieren“
3. Dialog Drittland: Checkbox, „Abbrechen“ (Startfokus), „Bestätigen“

**Tastatur:** Reiter mit Pfeiltasten; ist das Paket nicht installiert, überspringt die Navigation den entfallenen Reiter (Erfassung vor der Standardlogik). Gate-Checkbox schaltet den Bestätigen-Button frei; beim Schließen wird sie zurückgesetzt.

**Screenreader:** Status immer als Text (Erfolg, Limit je Person, Fehler mit Ursache); Messbalken als `meter` mit `aria-valuetext` („82 Prozent verbraucht“); Tabellen mit `caption` und `scope`. Kein Sparkle-Symbol; KI wird ausgeschrieben.

**Kontraste [F]:** axe-core 0 Verstöße in Hell, Dunkel, Hochkontrast, LTR und RTL bei 1280 und 360 px; ohne Paket zusätzlich bei 320 px im Reiter Module.

**Zielgrößen, Reflow, Bewegung:** wie 08; Tabellen scrollen bei 320 px in fokussierbaren Bereichen, visuell versteckte Texte in Tabellen bleiben im Scrollbereich.

## 8 Dunkelmodus und RTL

- Warnung und Messbalken nutzen Statusrollen (`feedback-warning-*`), die je Modus geprüft sind; Gefahrenzone mit Rahmen in `feedback-danger-border`.
- RTL wie 08.

## 9 Umsetzung in Moodle

| Teil | Kern bzw. Erweiterungspunkt | Umsetzung |
|---|---|---|
| Reiter | EP-13 Feature-Registrierung und EP-14 Erweiterungsübersicht von `local_ltqconsole` | Beitrag von `local_ltqaicore`; ohne Registrierung kein Reiter, kein Hinweis (ADR-0004) |
| Kern-Seiten „KI“ | Admin-Kategorie `ai`, `aireports` (immer angelegt [F]) | über EP-15 ausgeblendet, Konsole ist der Einstieg |
| Funktionen | Feature-Schlüssel `<placement>:<funktion>` (ADR-0013), Capabilities | Freigabe je Kategorie, Kurs, Rolle; Kern-Schalter `enableaitools` ab 5.1 per Feature Detection |
| Provider | Kern-Provider-Instanzen, Hook `after_ai_provider_form_hook` | Zusatzfelder Region, Betreiber, AV-Vertrag, Trainingsverzicht; Drittlandbestätigung protokolliert; Hinweis auf Pseudonymwert der Kern-Provider (OP-5.FP02) |
| Kontingente | `aiprovider_ltqaigateway::is_request_allowed()` plus Prüfung im Placement | Warnung bei 80 % über Kern-Mitteilungen |
| Audit-Log | Tabelle in `local_ltqaicore`, Verweis auf `ai_action_register` | Berichtsquelle EP-11, Aufbewahrungskategorie EP-12 |
| DSFA | Dokumentvorlagen im Paket | ODT und DOCX |
| Deinstallation | Kern-Deinstallation, Privacy-API | sechs Schritte nach ADR-0017, Entscheidung 10 |
| Navigation ab 5.3 | React-Navigation | nicht betroffen, Reiter liegt im Seiteninhalt (OP-5.FP01) |

## 10 Offene Designfragen

1. Freigaben je Kategorie, Kurs und Rolle: eigener Dialog oder Wiederverwendung der Ebenenansicht aus „Module und Funktionen“?
2. Audit-Log für Lernhilfe mit Pseudonym: eigene Ansicht nur für die Rolle Datenschutzbeauftragte mit Anlassfeld (US-E26-005 AK5)?
3. Soll der Badge „82 % Kontingent“ am Reiter erst ab der Warnschwelle erscheinen (Vorschlag) oder immer?
4. Benennung „Externer Anbieter“: Anbieter- und Modellnamen der Kern-Provider anzeigen oder neutral halten? Entscheidung mit Rechtsprüfung (OP-1.04).
