# Research-Kit 04: Auswertung, Synthese und Rückführung

Stand: 2026-11-14 · Status: Vorlage, wird nach der Feldphase ausgefüllt · Bezug: OP-1.01, OP-1.03, OP-3.02, OP-3.04, OP-4.02, US-E29-014/AK3

Kennzeichnung: **[F]** Fakt mit Quelle · **[A]** Annahme · **[E]** Empfehlung. Alle Schwellen in dieser Vorlage sind Empfehlungen der Studienleitung und vor der Feldphase durch die Produktleitung zu bestätigen.

## 1 Ablauf der Auswertung
1. Einzelprotokolle innerhalb von 24 Stunden (Abschnitte 2 und 3).
2. Codierung: Aussagen als Notizen mit Pseudonym, Persona, Zielgruppe, Bezug (PP-ID, Story-ID, H-ID oder „neu“).
3. Affinitätsanalyse je Persona, danach personaübergreifend. Zwei Personen codieren unabhängig; Abweichungen werden besprochen und dokumentiert.
4. Synthese in Abschnitt 4, Rückführung in Abschnitt 5 und 6.
5. Ergebnisbericht nach Gliederung in Abschnitt 7, anonymisiert in docs/ (US-E29-014/AK3).

## 2 Interviewprotokoll (je Sitzung)

```markdown
### Interview I-[Persona]-[laufende Nr.], z. B. I-P05-03
- Datum: JJJJ-MM-TT · Dauer: __ min · Format: online / vor Ort · Aufzeichnung: ja / nein
- Persona: P__ · Zielgruppe: Hochschule / Schule / Unternehmen / Verband / öffentliche Hand / andere
- Plattform heute: ______ (Version: ___) · Nutzung: täglich / wöchentlich / monatlich / seltener
- Assistive Technik: nein / ja (nur Kategorie, kein Gerätedetail)
- Passung Persona (1 passt nicht bis 5 passt genau): __ · Abweichungen: ______

| Nr. | Aussage oder Beobachtung (wörtlich, wenn Zitat) | Bezug (PP, US, H, neu) | Schwere (1 gering bis 3 hoch) |
|---|---|---|---|

| Hypothese | bestätigt / teilweise / widerlegt / keine Aussage | Beleg (Nr.) |
|---|---|---|

Story-Karten:
| Story-ID | unverzichtbar / wichtig / nett / brauche ich nicht | Kommentar |
|---|---|---|
Fehlende Bedürfnisse (neue Karten): ______

Nur P06 und P08: Punkteverteilung (100 Punkte)
| Story-ID | Punkte |
|---|---|
```

## 3 Testprotokoll (je Sitzung und Aufgabe)

```markdown
### Test T-[Persona]-[laufende Nr.] · Version: Standard-Moodle 5.3.1 / [PRODUKTNAME] x.y · Aufgabenkatalog-Version: 1.0
- Gerät, Browser, assistive Technik: ______
| Aufgabe | Erfolg (1/0) | Teilerfolg (Notiz) | Zeit (s) | Klicks | Referenzklicks | SEQ (1 bis 7) | Abbruchgrund | Beobachtung |
|---|---|---|---|---|---|---|---|---|
- SUS-Antworten 1 bis 10: _ _ _ _ _ _ _ _ _ _ · SUS-Wert: __
- Barrieren (Seite, Aufgabe, Beschreibung, WCAG 2.2 SC, Schwere): ______
```

## 4 Synthese

### 4.1 Persona-Validierung (OP-1.01)
| Persona | n | Mittlere Passung | Kontext bestätigt | Ziele bestätigt | Pain Points bestätigt | Erfolgsmaß bestätigt | Änderung Persona-Steckbrief |
|---|---|---|---|---|---|---|---|
| P01 | | | ja / teilweise / nein | | | | |
| ... | | | | | | | |
| P10 | | | | | | | |

Regel [E]: Ein Steckbrief-Feld wird geändert, wenn mindestens 3 von 5 Personen unabhängig davon abweichen. Die Kennzeichnung [A] im Steckbrief (phase-1/01-personas.md) wird zu [V] (validiert, mit n), wenn mindestens 4 von 5 das Feld bestätigen. Änderungen am Steckbrief erfolgen durch UX-Research mit neuer Stand-Zeile.

### 4.2 Pain-Point-Bestätigung (Phase 3)
| PP-ID | Persona(s) | Genannt von n / N | Mittlere Schwere | Neue Ursache oder Nuance | Folge für Gewichtung |
|---|---|---|---|---|---|
| PP-02 | P06, P08 | | | | |
| PP-03 | P06, P08, P10 | | | | |
| PP-23 | P06, P08, P10 | | | | |
| ... | | | | | |

Neue Pain Points (nicht in Top 30): Beschreibung, Persona, n / N, Schwere. Sie gehen als Kandidaten an UX-Research für die Fortschreibung von phase-3/01-pain-points-top30.md (Datenquelle: Interviews, getrennt von Online-Quellen gewichtet).

### 4.3 Hypothesen-Übersicht
| H-ID | bestätigt | teilweise | widerlegt | keine Aussage | Ergebnis | Folge |
|---|---|---|---|---|---|---|

Regel [E]: bestätigt bei mindestens 3 von 5 (60 %) unabhängigen Bestätigungen und höchstens 1 Widerspruch; widerlegt bei mindestens 3 Widersprüchen.

### 4.4 OP-1.03: Führungskraft (P05)
| Prüffrage | Ergebnis | Beleg |
|---|---|---|
| Genügen US-E10-003, US-E11-005, US-E11-006 und US-E16-014? | ja / nein | n von N ohne weitere Must-Bedürfnisse |
| Gewünschte Daten über die Statusmatrix hinaus | Liste | |
| Davon nach ADR-0007 ausgeschlossen | Liste | |
| Einstiegskanal (Dashboard, E-Mail, Kollaborationswerkzeug) | | H05-3 |
| Vertretung nötig? | | H05-5 |
| Fristvorschau nötig? | | H05-8 |
| Rolle von Betriebs- oder Personalrat | | H05-7 |

Entscheidungsvorschlag an die Produktleitung: OP-1.03 schließen / neue Stories anlegen (Abschnitt 5).

### 4.5 OP-3.02: Steuerkonsole und Betrieb (P06, P08)
| Story-ID | Punkte P06 (Summe) | Punkte P08 (Summe) | Rang gesamt | Aussagen zu PP-02, PP-03, PP-23 |
|---|---|---|---|---|
| US-E14-001 | | | | |
| US-E14-002 | | | | |
| US-E14-003 | | | | |
| US-E14-004 | | | | |
| US-E14-005 | | | | |
| US-E14-007 | | | | |
| US-E14-009 | | | | |
| US-E14-013 | | | | |
| US-E14-015 | | | | |
| US-E23-004 | | | | |
| US-E23-005 | | | | |
| US-E23-015 | | | | |
| US-E23-016 | | | | |

Ergebnis: empfohlene Reihenfolge der Steuerkonsolen-Funktionen im MVP. Sie geht als Vorschlag an Produktleitung und Architektur zur Planung der Steuerkonsole und der Aufwände (OP-1.02, OP-2.01); bestehende Phase-5-Dokumente und ADRs werden nicht durch das Research-Kit geändert, sondern über eine neue Fassung durch die Verantwortlichen.

### 4.6 Usability-Ausgangslage (OP-3.04)
| Persona | n | SUS Mittelwert | SD | 90-%-KI | Kernaufgaben mit Erfolg mindestens 80 % | Kernaufgaben mit Median-Klicks höchstens 3 | größte Hürde |
|---|---|---|---|---|---|---|---|
| P01 | | | | | _ von 5 | _ von 5 | |
| P02 | | | | | _ von 4 | _ von 4 | |
| P03 | | | | | _ von 1 | _ von 1 | |
| P04 | | | | | _ von 2 | _ von 2 | |
| P05 | | | | | _ von 3 (Lücke) | _ von 3 | |
| P06 | | | | | _ von 2 | _ von 2 | |
| P09 | | | | | _ von 2 | _ von 2 | |
| Gesamt | | | | | | | |

Teilgruppe assistive Technik (ab 2 Personen): SUS, Erfolgsquote, Zahl blockierender Barrieren.

Einordnung gegen veröffentlichte Werte (57,57 bis 76,98, phase-3) nur qualitativ, da Aufgaben und Stichproben abweichen.

## 5 Rückführung in Stories

### 5.1 Regeln für MoSCoW-Änderungen [E]
| Änderung | Bedingung (je Persona, mindestens 5 Interviews) |
|---|---|
| Should oder Could zu Must | mindestens 3 von 5 sortieren „unverzichtbar“ und das Bedürfnis ist in einer konkreten Situation belegt, oder eine Kernaufgabe im Test scheitert ohne die Story |
| Must zu Should | höchstens 1 von 5 sortiert „unverzichtbar“ und mindestens 3 sortieren „nett“ oder „brauche ich nicht“; nicht anwendbar auf Stories aus Rechtspflichten, Sicherheit, Barrierefreiheit oder Clean Core (z. B. E18, E19, E29) |
| Release vorziehen (R2 zu MVP) | Bedingung für Must erfüllt und Zielgruppe ist im ersten Vertriebsjahr vorgesehen (Abstimmung Produktleitung) |
| Won't bestätigen | Won't-Stories wegen ADR-0007 oder ADR-0003 bleiben Won't, unabhängig von Nachfrage; Nachfrage wird dokumentiert |
| Akzeptanzkriterium ändern | Testbeobachtung zeigt, dass ein AK am Nutzerbedarf vorbeigeht (z. B. falscher Einstieg, falsche Statuswerte) |

Jede Änderung wird von der Produktleitung entschieden. Der Aufwand (OP-1.02, OP-2.01) wird vor der Entscheidung von der Architektur neu geschätzt.

### 5.2 Änderungsliste (Vorlage)
| Nr. | Story-ID | Art (neu, MoSCoW, Release, AK, Persona) | alt | neu | Evidenz (n / N, Interview- oder Test-IDs) | Hypothese | Entscheidung Produktleitung | Datum |
|---|---|---|---|---|---|---|---|---|

### 5.3 Neue Stories (Vorlage nach Schema aus phase-1/02-epics-und-schema.md)
Die ID vergibt die Produktleitung (nächste freie Nummer im Epic; IDs werden nie neu vergeben, ADR-0002).

```markdown
### US-Exx-nnn: Kurztitel
- **Persona:** P__
- **Story:** Als ... möchte ich ..., damit ...
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul (vorläufig):** ______
- **Herkunft:** aus Nutzerstudie (Research-Kit, H-ID, n von N)
- **Akzeptanzkriterien:**
  - AK1: Given ... When ... Then ...
  - AK2: Given ... When ... Then ...
- **Hinweise:** Evidenz: Interview-IDs ...; Bezug zu PP-__ und US-__.
```

Vorbereitete Kandidaten aus den Leitfäden (nur anlegen, wenn die Regel in 4.3 erfüllt ist):
| Kandidat | Persona | Hypothese | Epic (Vorschlag) |
|---|---|---|---|
| Vertretung der Führungskraft (befristet) | P05, P06 | H05-5 | E16 oder E10 |
| Fristvorschau der nächsten 30 Tage für das Team | P05 | H05-8 | E11 |
| Status Teamschulungen als Export für das Mitarbeitergespräch (ohne Noten) | P05 | Karte im Leitfaden | E10 |
| Freiwillige Schulungen für das Team vorschlagen | P05 | H05-6 | E11 |
| Mitbestimmung des Upgrade-Zeitpunkts durch Kunden-Admins | P06 | H06-7 | E23 |

Nach Übernahme in die Story-Dateien: Validator `phase-1/tools/build_index.py` ausführen, 0 Fehler sicherstellen, Index und stories.csv neu erzeugen.

## 6 Rückführung in OP-4.02 (Wettbewerbsbewertung K01)
[F] K01 UX/UI ist für Standard-Moodle mit 2, für [PRODUKTNAME] MVP und R2 mit 4 (Zielbild) bewertet; Skala 1 bis 5, Wettbewerbsmittel 3,29 bei n = 7 (phase-4/01-wettbewerbsvergleich.md, Abschnitt 3). OP-4.02 verlangt, K01 erst nach SUS-Messung als belastbar zu behandeln.

Zuordnungsregel [E], gilt für Standard-Moodle (Ausgangslage) und [PRODUKTNAME] (Release-Kandidat) gleich:
| Messergebnis über alle getesteten Personas | K01 |
|---|---|
| SUS-Mittelwert mindestens 80 und mindestens 80 % der Kernaufgaben erfüllen Erfolg und Klickziel | 4 |
| SUS 68 bis unter 80 oder 50 bis unter 80 % der Kernaufgaben erfüllen die Ziele | 3 |
| SUS unter 68 oder unter 50 % der Kernaufgaben erfüllen die Ziele | 2 |
| SUS unter 50 | 1 |

- Wert 5 („Referenz im Vergleichsfeld“) wird nicht aus eigenen Messungen vergeben, weil Wettbewerber nicht mit demselben Protokoll gemessen wurden.
- Asymmetrie: Wettbewerber-Werte für K01 beruhen auf Bewertungsportalen und Herstellerangaben, die eigenen auf Tests. Der Bericht weist das aus.
- Ergebnis-Eintrag:

| Produkt | K01 bisher | Messgrundlage | K01 neu | Folge für Ø Produkt | Datum |
|---|---|---|---|---|---|
| Standard-Moodle 5.3 | 2 | Ausgangslage, n = __ | | | |
| [PRODUKTNAME] MVP | 4 (Zielbild) | Release-Kandidat, n = __ | | | |

Die Änderung in `phase-4/data/gap-matrix.json` und im Hauptdokument nimmt die Marktanalyse vor; danach Mittelwerte neu berechnen. Weitere Zielbild-Kriterien (z. B. K02 Autoring, K12 Barrierefreiheit) können mit den Aufgaben von P03 und dem Barrierenprotokoll ergänzend geprüft werden.

## 7 Gliederung des Ergebnisberichts
1. Zusammenfassung (eine Seite): wichtigste Befunde, Entscheidungsbedarf
2. Methode: Stichprobe je Persona und Zielgruppe, Zeitraum, Abweichungen vom Plan, SUS-Fassung
3. Personas: Validierung und Änderungen (4.1)
4. Pain Points: Bestätigung und neue Themen (4.2)
5. Schwerpunkte: Führungskraft OP-1.03 (4.4), Steuerkonsole und Betrieb OP-3.02 (4.5)
6. Usability-Ausgangslage OP-3.04 (4.6), Barrierenprotokoll
7. Rückführung: Story-Änderungen (5.2), neue Stories (5.3), K01 (6)
8. Grenzen: Stichprobengröße, Selbstauskunft, Rekrutierungsverzerrung (z. B. Bestandskunden), Testumgebung
9. Offene Punkte und nächste Schritte

## 8 Abschluss der offenen Punkte
| OP | Abschlusskriterium |
|---|---|
| OP-1.01 | je Persona mindestens 5 Interviews ausgewertet, Abschnitt 4.1 vollständig, Story-Änderungen entschieden |
| OP-1.03 | Abschnitt 4.4 ausgefüllt und Entscheidung der Produktleitung dokumentiert |
| OP-3.02 | Abschnitt 4.5 ausgefüllt, Reihenfolge an Produktleitung und Architektur übergeben |
| OP-3.04 | Abschnitt 4.6 mit mindestens 5 Personen je getesteter Persona |
| OP-4.02 | K01 für Standard-Moodle nach Ausgangslage aktualisiert; für [PRODUKTNAME] nach dem ersten Release-Test (Phase 7) |
