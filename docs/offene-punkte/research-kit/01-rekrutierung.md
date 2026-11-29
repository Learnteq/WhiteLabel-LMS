# Research-Kit 01: Rekrutierung

Stand: 2026-11-14 · Status: vorbereitet, Freigabe Datenschutz und Budget offen · Bezug: OP-1.01, OP-1.03, OP-3.02, OP-3.04

Kennzeichnung: **[F]** Fakt mit Quelle · **[A]** Annahme · **[E]** Empfehlung

## 1 Ziel und Grundlagen
- [F] Personas P01 bis P10 sind abgeleitet und nicht validiert; OP-1.01 fordert mindestens 5 Interviews je Persona (phase-1/01-personas.md, phase-1/04-ergebnis-phase-1.md).
- [F] US-E29-014/AK1 fordert für Usability-Tests mindestens 5 Personen je Persona mit Must-Stories im Release.
- [F] Phase 3 nennt Admins und Entwickler als unterbelegte Rollen, weil Foren und Tracker nicht auswertbar waren (phase-3/02-ergebnis-phase-3.md). Deshalb sind P06, P08 und P10 hier leicht überquotiert.
- [E] Je Persona werden 6 Personen rekrutiert (5 plus 1 Ersatz für Ausfälle). Eine Person kann an Interview und Baseline-Test teilnehmen.

## 2 Stichprobe je Persona

| Persona | Interviews (min.) | Rekrutierung (Ziel) | Baseline-Test Standard-Moodle 5.3 | Zielgruppen-Quote (mindestens) | Besondere Merkmale |
|---|---|---|---|---|---|
| P01 Lea, Lernende | 5 | 8 | ja, 8 | Hochschule 2, Schule (Oberstufe, volljährig) 1, Unternehmen (inkl. Azubis) 2, Verband 1, öffentliche Hand 1 | mindestens 2 Personen mit Screenreader, 1 Person mit Vergrößerung; Hälfte überwiegend mobil |
| P02 Tobias, Lehrender | 5 | 8 | ja, 8 | Hochschule 2, Schule 2, Unternehmen 1, Verband 1, öffentliche Hand 1 | mindestens 1 Person mit assistiver Technik; gemischte Technikaffinität |
| P03 Mira, Kursautorin | 5 | 6 | ja, 6 | Hochschule 2, Unternehmen 2, Verband oder Bildungsanbieter 1 | mindestens 1 Person mit Tastaturbedienung ohne Maus |
| P04 Dr. Kaya, Bildungsmanagerin | 5 | 6 | ja, 6 | Hochschule (Studiendekanat) 1, Schule (Schulleitung) 1, Unternehmen (L&D) 2, öffentliche Hand 1 | verantwortet Pflichtschulungen oder Programme |
| P05 Jens, Führungskraft | 5 | 8 | ja, 6 (Lückenmessung) | Unternehmen 4, öffentliche Hand 2, Verband 1 | Teamgröße 3 bis 30; mindestens 2 Personen aus Organisationen mit Betriebs- oder Personalrat |
| P06 Sandra, Instanz-Admin | 5 | 8 | ja, 6 | Hochschule 2, Schule (Schulträger, Landesplattform) 1, Unternehmen 2, Verband 1, öffentliche Hand 1 | mindestens 3 Personen haben ein Major-Upgrade (4.x auf 5.x) selbst begleitet |
| P07 Marco, Partner-Admin | 5 | 6 | nein (kein Gegenstück im Kern) | IT-Dienstleister 3, Bildungsanbieter mit Weiterverkauf 2 | betreut mindestens 3 Kundeninstanzen |
| P08 Plattformbetrieb | 5 | 7 | ja, 5 (Betriebsaufgaben) | Hochschulrechenzentrum 2, Hoster oder Moodle-Partner 3, Landesplattform oder öffentliche Hand 1 | betreibt mindestens 5 Instanzen oder eine Instanz mit über 10.000 Konten; davon mindestens 2 intern bei Learnteq als Kontrollgruppe, getrennt ausgewertet |
| P09 Frau Albers, Auditorin | 5 | 6 | ja, 5 | Datenschutz 2, interne Revision oder Compliance 2, Barrierefreiheit oder Prüfstelle 1 | hat in den letzten 24 Monaten eine Prüfung mit LMS-Nachweisen durchgeführt |
| P10 Deniz, Entwickler | 5 | 7 | ja, 5 (Selbsthosting und Web Services) | Kunden-IT 2, Partner 2, Community oder Open-Source-Beitragende 2 | hat mindestens ein Moodle-Plugin oder eine Integration gebaut |
| **Summe** | **50** | **70** | **55** (Überschneidung mit Interviews möglich) | | |

[A] Die Quote je Zielgruppe ist eine Annahme aus der Positionierung (DACH, Hochschule, Schule, Unternehmen, Verband, öffentliche Hand) und wird nach der Vertriebsplanung in Phase 8 nachgeschärft.

[E] Schule: In Runde 1 nur volljährige Lernende (Oberstufe ab 18, Berufsschule, Erwachsenenbildung). So entfällt die Einwilligung der Erziehungsberechtigten. Minderjährige erst in einer späteren Runde mit eigenem Einwilligungsverfahren und Freigabe der Schulleitung bzw. Schulaufsicht nach Landesrecht [A].

## 3 Rekrutierungswege [E]
- Bestandskontakte aus dem Moodle-Hosting der Learnteq (nur mit vorhandener Kontaktberechtigung).
- Nutzergruppen und Konferenzen der Moodle-Community im DACH-Raum, Hochschulnetzwerke für E-Learning, Verbände der Weiterbildung.
- Partner und IT-Dienstleister (P07, P08, P10) über direkte Ansprache.
- Teilnehmende mit Behinderung über Selbstvertretungsorganisationen und Beratungsstellen für barrierefreies Studieren; Vergütung und Termin werden hier besonders flexibel angeboten.
- Kein Kauf von Adressdaten, keine Panels mit Sitz außerhalb der EU [E].

## 4 Screener

Dauer etwa 5 Minuten, Online-Formular auf eigenem, EU-gehostetem Werkzeug (z. B. LimeSurvey selbst gehostet [A]). Antworten werden nach der Auswahl gelöscht, nur die Zuordnung zur Persona bleibt (pseudonym).

### 4.1 Für alle
| Nr. | Frage | Antwortoptionen | Zweck |
|---|---|---|---|
| S1 | In welcher Art von Organisation arbeiten oder lernen Sie? | Hochschule; Schule; Unternehmen; Verband oder Kammer; öffentliche Verwaltung; Bildungsanbieter; IT-Dienstleister; andere | Zielgruppen-Quote |
| S2 | Welche Rolle haben Sie bei der Lernplattform überwiegend? (Mehrfachauswahl, dann Hauptrolle) | lernen; unterrichten oder bewerten; Kurse gestalten; Programme oder Pflichtschulungen steuern; Team führen; Plattform administrieren; Instanzen für Kunden betreiben oder verkaufen; Infrastruktur betreiben; prüfen oder auditieren; entwickeln oder integrieren | Persona-Zuordnung |
| S3 | Welche Lernplattform nutzen Sie derzeit? | Moodle (Version, falls bekannt); ILIAS; OpenOlat; Canvas; andere; keine | Ausgangslage, Wechslerperspektive |
| S4 | Wie oft nutzen Sie die Plattform? | täglich; wöchentlich; monatlich; seltener | Erfahrung, P05 typischerweise selten |
| S5 | Auf welchen Geräten? | Laptop oder PC; Smartphone; Tablet; App | Mobilquote P01 |
| S6 | Nutzen Sie Hilfsmittel wie Screenreader, Vergrößerung, Spracheingabe oder reine Tastaturbedienung? (freiwillig) | nein; ja, und zwar ...; keine Angabe | Quote assistive Technik; Art. 9 DSGVO beachten, siehe 5.3 |
| S7 | Haben Sie in den letzten 12 Monaten an einer Studie zu Lernplattformen teilgenommen? | ja; nein | Ausschluss Vielteilnehmende |
| S8 | Arbeiten Sie für einen Anbieter von Lernplattformen oder eine Agentur, die solche Studien durchführt? | ja; nein | Ausschluss Wettbewerb |
| S9 | Sind Sie mindestens 18 Jahre alt? | ja; nein | Einwilligungsfähigkeit Runde 1 |

### 4.2 Persona-spezifisch
| Persona | Frage | Einschluss |
|---|---|---|
| P01 | Wie viele Kurse belegen Sie derzeit parallel? | 2 oder mehr |
| P02 | Wie viele Kurse betreuen Sie? Bewerten Sie Abgaben in der Plattform? | 3 oder mehr; ja |
| P03 | Erstellen Sie Kurse oder Vorlagen, die andere nutzen? | ja |
| P04 | Verantworten Sie Programme, Kompetenzen oder Pflichtschulungen für mehr als 50 Personen? | ja |
| P05 | Führen Sie ein Team mit Pflicht- oder Auftragsschulungen? Wie groß ist es? Gibt es einen Betriebs- oder Personalrat? | ja; 3 bis 30; Angabe für Quote |
| P06 | Welche Aufgaben übernehmen Sie an der Plattform (Einrichtung, Branding, Nutzeranbindung, Plugins, Updates)? Wie viel Arbeitszeit? Haben Sie ein Major-Upgrade begleitet? | mindestens 3 Aufgaben; Angabe; Quote |
| P07 | Wie viele Kundeninstanzen betreuen Sie unter eigener Marke? Wie rechnen Sie ab? | 3 oder mehr |
| P08 | Wie viele Instanzen oder Konten betreiben Sie? Wie spielen Sie Updates ein (manuell, Skript, Pipeline)? | 5 oder mehr Instanzen oder über 10.000 Konten |
| P09 | Welche Nachweise aus der Lernplattform haben Sie zuletzt geprüft? | mindestens eine Prüfung in 24 Monaten |
| P10 | Welche Schnittstellen oder Plugins haben Sie gebaut? Hosten Sie selbst? | mindestens eines |

## 5 Datenschutz und Einwilligung (Entwurf, Freigabe Datenschutz nötig)

### 5.1 Grundsätze [E]
- Rechtsgrundlage: Einwilligung nach Art. 6 Abs. 1 lit. a DSGVO, für freiwillige Angaben zu Hilfsmitteln oder Behinderung ausdrücklich nach Art. 9 Abs. 2 lit. a DSGVO [A, juristische Prüfung über OP-1.04].
- Datenminimierung: Es wird kein Klarname im Auswertungsmaterial geführt. Die Zuordnung Pseudonym zu Kontakt liegt getrennt, nur bei der Studienleitung.
- Aufzeichnung (Bild, Ton, Bildschirm) nur mit gesonderter, abwählbarer Einwilligung. Ohne Aufzeichnung wird mitgeschrieben.
- Werkzeuge: Videokonferenz, Umfrage und Speicher in der EU, bevorzugt selbst gehostet (BigBlueButton, LimeSurvey, Nextcloud) [A].
- Löschfristen: Rohaufnahmen 6 Monate nach Studienende, pseudonyme Notizen und Transkripte 24 Monate, Kontaktdaten nach Auszahlung der Entschädigung, spätestens 3 Monate nach Studienende [A].
- Beschäftigte von Kunden: Die Teilnahme ist freiwillig, der Arbeitgeber erfährt nicht, wer teilgenommen oder was gesagt wurde. Bei P05 kein Bezug auf benannte Mitarbeitende im Protokoll.
- Bei Teilnehmenden aus Organisationen mit Betriebs- oder Personalrat ist ein Hinweis an die Interessenvertretung nicht nötig, solange die Teilnahme privat und freiwillig ist [A, juristisch prüfen].

### 5.2 Einwilligungstext (Entwurf)
> **Einwilligung zur Teilnahme an einer Nutzerstudie**
>
> Verantwortlich: Learnteq UG (haftungsbeschränkt), [Anschrift], Datenschutzkontakt: [E-Mail].
>
> Zweck: Wir entwickeln eine Lernplattform und möchten verstehen, wie Sie heute mit Lernplattformen arbeiten. Dazu führen wir ein Gespräch von etwa 45 bis 60 Minuten und, falls vereinbart, einen Test mit Aufgaben (etwa 45 Minuten).
>
> Welche Daten: Ihre Antworten, Notizen der Moderation, Bearbeitungszeiten und Klickzahlen, ein Fragebogen. Name und Kontaktdaten nur zur Terminabstimmung und Auszahlung der Entschädigung.
>
> Auswertung: pseudonym. Zitate werden ohne Namen und ohne Rückschluss auf Ihre Organisation verwendet. Ergebnisse veröffentlichen wir nur zusammengefasst.
>
> Speicherung: in der EU. Löschung der Aufnahmen nach 6 Monaten, der Notizen nach 24 Monaten, der Kontaktdaten nach Auszahlung.
>
> Freiwilligkeit: Sie können Fragen auslassen, die Sitzung jederzeit beenden und die Einwilligung jederzeit mit Wirkung für die Zukunft widerrufen. Die Entschädigung erhalten Sie auch bei Abbruch.
>
> Ihre Rechte: Auskunft, Berichtigung, Löschung, Einschränkung, Widerspruch, Datenübertragbarkeit, Beschwerde bei einer Aufsichtsbehörde.
>
> Ich willige ein in:
> - [ ] die Teilnahme und pseudonyme Auswertung (erforderlich)
> - [ ] die Aufzeichnung von Ton und Bildschirm (freiwillig)
> - [ ] die Aufzeichnung meines Kamerabilds (freiwillig)
> - [ ] die Verarbeitung meiner freiwilligen Angaben zu Hilfsmitteln oder Behinderung, um die Barrierefreiheit zu prüfen (freiwillig)
> - [ ] die erneute Kontaktaufnahme für Folgestudien innerhalb von 24 Monaten (freiwillig)

Der Text wird zusätzlich in Leichter Sprache und als barrierefreies PDF oder HTML angeboten [E]. Die Einwilligung wird vor der Sitzung digital oder mündlich mit Protokollvermerk eingeholt.

### 5.3 Vorsicht bei Gesundheitsdaten
Angaben zur Nutzung von Screenreadern lassen Rückschlüsse auf eine Behinderung zu. Sie werden nur abgefragt, um Quoten zu erfüllen, getrennt gespeichert und in Berichten nur aggregiert ab 2 Personen ausgewiesen [E].

## 6 Aufwandsentschädigung [A]
Alle Beträge sind Annahmen und durch die Produktleitung freizugeben. Orientierung an üblichen Sätzen für Nutzerstudien im DACH-Raum; keine geprüfte Quelle.

| Gruppe | Interview 60 min | Interview plus Test 105 min | Form |
|---|---|---|---|
| P01 Lernende | 40 EUR | 60 EUR | Gutschein ohne Personenbezug oder Überweisung |
| P02, P03 | 60 EUR | 90 EUR | Überweisung oder Gutschein |
| P04, P05, P06, P09 | 80 EUR | 120 EUR | Überweisung, alternativ Spende an gemeinnützige Organisation nach Wahl |
| P07, P08, P10 | 100 EUR | 150 EUR | Überweisung, alternativ Spende |
| Teilnehmende mit assistiver Technik | Zuschlag 20 EUR | Zuschlag 30 EUR | Ausgleich für höheren Aufwand bei Einrichtung |

- [A] Beschäftigte im öffentlichen Dienst und an staatlichen Schulen dürfen Geldleistungen je nach Landes- oder Dienstrecht nicht ohne Weiteres annehmen. Für sie wird standardmäßig die Spendenoption angeboten oder die Teilnahme in der Arbeitszeit mit Zustimmung des Dienstherrn vereinbart.
- [A] Teilnehmende von Bestandskunden der Learnteq erhalten keine Vertragsvorteile, um Abhängigkeiten zu vermeiden.
- [A] Hinweis zur Steuerpflicht der Entschädigung in der Einladung; steuerliche Prüfung durch die Buchhaltung.
- Budget bei 70 Personen, davon 55 mit Test: rund 7.400 EUR plus Zuschläge und Reserve für Ersatzpersonen [A, überschlagen aus obigen Sätzen und der Quote in Abschnitt 2].

## 7 Einladung (Entwurf, nicht versenden)
> Betreff: Ihre Erfahrung mit Lernplattformen: 60 Minuten Gespräch, Entschädigung [Betrag]
>
> Guten Tag [Name],
>
> wir entwickeln eine offene, datenschutzfreundliche Lernplattform auf Basis von Open Source und möchten von Ihnen lernen, was im Alltag gut funktioniert und was nicht. Das Gespräch dauert etwa 60 Minuten, online oder vor Ort, zu einem Termin Ihrer Wahl. Als Dank erhalten Sie [Betrag] oder eine Spende in gleicher Höhe.
>
> Bitte beantworten Sie vorab fünf Minuten Fragen: [Link Screener]. Ihre Angaben verwenden wir nur zur Auswahl und löschen sie danach.
>
> Wenn Sie Hilfsmittel wie einen Screenreader nutzen, freuen wir uns besonders über Ihre Teilnahme. Sagen Sie uns gern, was Sie für die Sitzung brauchen.
>
> Freundliche Grüße, [Name], Learnteq UG

## 8 Zeitplan [A]
| Woche | Schritt |
|---|---|
| 1 | Freigaben Datenschutz, Budget, Testinstanz |
| 2 bis 3 | Rekrutierung P06 und P08 (vorgezogen, OP-3.02), parallel P05 |
| 3 bis 4 | Interviews P06, P08, P05 |
| 4 bis 7 | Interviews und Baseline-Tests übrige Personas |
| 8 | Synthese, Rückführung in Stories (04) |
