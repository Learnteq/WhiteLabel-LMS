# Research-Kit 02: Interviewleitfäden je Persona

Stand: 2026-11-14 · Status: vorbereitet · Bezug: OP-1.01, OP-1.03 (Schwerpunkt P05), OP-3.02 (Schwerpunkt P06 und P08 zu PP-02, PP-03, PP-23)

Kennzeichnung: **[F]** Fakt mit Quelle · **[A]** Annahme · **[E]** Empfehlung

## 1 Gemeinsamer Rahmen

### 1.1 Format
- Halbstrukturiertes Einzelinterview, 45 bis 60 Minuten, online (EU-gehostete Videokonferenz) oder vor Ort.
- Rollen: Moderation und Protokoll getrennt. Protokoll nach Vorlage in 04-auswertung-vorlage.md, Abschnitt 2.
- Methode: Erzählen lassen statt abfragen („Erzählen Sie vom letzten Mal, als ...“). Konkrete, kürzlich erlebte Situationen haben Vorrang vor Meinungen. Keine Lösungsideen von [PRODUKTNAME] zeigen, bevor die Pain Points erhoben sind.
- Story-Karten: Im letzten Block werden die Must-Stories der Persona als kurze Karten (Titel und ein Satz Nutzen) gezeigt. Die Person sortiert sie in „unverzichtbar“, „wichtig“, „nett“, „brauche ich nicht“ und ergänzt Fehlendes. Die Karten werden aus phase-1/stories.csv erzeugt (Spalten ID, Titel, Persona, Priorität).
- Barrierefreiheit: Story-Karten auch als nummerierte Liste zum Vorlesen; Sortierung mündlich möglich.

### 1.2 Zeitraster (Standard)
| Block | Minuten | Inhalt |
|---|---|---|
| A Einstieg | 5 | Begrüßung, Einwilligung bestätigen, Aufzeichnung klären, Rolle und Organisation |
| B Kontext und Alltag | 10 | typische Woche, Werkzeuge, Häufigkeit, Geräte |
| C Pain Points | 15 bis 20 | gezielte Vertiefung der Top-Pain-Points der Persona (PP-IDs) |
| D Ziele und Erfolgsmaß | 5 | Prüfung der Persona-Ziele und des Erfolgsmaßes aus phase-1/01-personas.md |
| E Story-Validierung | 10 bis 15 | Karten sortieren, fehlende Bedürfnisse |
| F Abschluss | 5 | wichtigster Wunsch, Weiterempfehlung von Teilnehmenden, Dank |

### 1.3 Pflichtfragen für alle Personas
- B1: Welche Lernplattform nutzen Sie und seit wann? Welche Version, falls bekannt?
- D1: „[Ziel aus Persona]“: Trifft das Ihre Arbeit? Was fehlt, was ist falsch?
- D2: Woran merken Sie, dass die Plattform Ihnen Zeit spart oder kostet?
- F1: Wenn Sie eine Sache an Ihrer heutigen Plattform ändern könnten, welche wäre es?
- F2: Wie stehen Sie zu KI-Funktionen in einer Lernplattform: erwünscht, egal, abschreckend? (Prüft ADR-0003 und ADR-0006: KI nur optional; die Antwort wird nicht als Pain Point gezählt.)

### 1.4 Hypothesen-Register
Jede Persona hat Hypothesen (H-IDs). Das Protokoll hält je Hypothese fest: bestätigt, teilweise, widerlegt, keine Aussage. Eine Hypothese gilt als bestätigt, wenn mindestens 3 von 5 Personen einer Persona sie unabhängig stützen [E].

## 2 P01 Lea, Lernende (45 Minuten)
**Top-Pain-Points:** PP-10 (Inhalte schwer auffindbar), PP-19 (Abgabe- und Notenstatus unklar), PP-12 (Benachrichtigungen), PP-31 (lange Kursseiten), PP-06 (Mobile App), PP-18 (Prüfungsabbrüche), PP-24 (träge Oberfläche), PP-25 (Barrieren für Screenreader und Tastatur), PP-28 (keine Einführung).
**Must-Stories (Auswahl für Karten):** US-E02-001, US-E02-002, US-E02-003, US-E02-004, US-E03-001, US-E03-002, US-E03-003, US-E03-009, US-E04-001, US-E04-011, US-E06-007, US-E06-016, US-E06-017, US-E08-005, US-E09-003, US-E11-004, US-E18-002, US-E18-003, US-E01-005.

| Hypothese | Inhalt |
|---|---|
| H01-1 | Lernende verlieren Zeit beim Finden der nächsten fälligen Aufgabe (PP-10, US-E02-001). |
| H01-2 | Lernende sind unsicher, ob eine Abgabe angekommen ist (PP-19, US-E06-017). |
| H01-3 | Mehr als die Hälfte nutzt die Plattform überwiegend mobil (PP-06, US-E04-001). |
| H01-4 | Benachrichtigungen werden als zu viele und zu unspezifisch erlebt (PP-12). |

Fragen:
- B2: Wie sieht ein typischer Tag aus, an dem Sie die Plattform öffnen? Was ist das Erste, was Sie suchen?
- C1: Erzählen Sie von der letzten Abgabe. Woher wussten Sie von der Frist? Woher wussten Sie, dass die Abgabe angekommen ist?
- C2: Wann haben Sie zuletzt etwas im Kurs nicht gefunden? Wie haben Sie es gelöst?
- C3: Welche Benachrichtigungen lesen Sie, welche ignorieren Sie? Wo hätten Sie eine gebraucht und keine bekommen?
- C4: Nutzen Sie die App oder den Browser auf dem Smartphone? Was klappt dort nicht?
- C5: Haben Sie in einem Online-Test schon einmal Antworten verloren oder Angst davor gehabt?
- C6 (bei assistiver Technik): Welche Stellen der Plattform sind mit Ihrem Hilfsmittel mühsam? Gibt es Stellen, die Sie meiden?
- C7: Wie verstehen Sie Ihren Fortschritt im Kurs? Was bedeutet für Sie „abgeschlossen“?
- E: Kartensortierung; Nachfrage zu US-E08-005 „Persönlicher Fortschritt statt Vergleich“: Wünschen Sie Ranglisten? (prüft ADR-0007)

## 3 P02 Tobias, Lehrender (50 Minuten)
**Top-Pain-Points:** PP-08 (Bewertungsbuch), PP-10, PP-12, PP-16 (Lernkurve), PP-11 (Kommunikation außerhalb), PP-07 (Kurserstellung), PP-28, PP-30 (versteckte Funktionen).
**Must-Stories:** US-E02-006, US-E05-004, US-E06-001, US-E06-003, US-E06-009, US-E06-015, US-E09-001, US-E09-005, US-E10-002.

| Hypothese | Inhalt |
|---|---|
| H02-1 | Bewerten einer einzelnen Abgabe braucht heute deutlich mehr als 3 Klicks (PP-08, US-E06-001). |
| H02-2 | Lehrende wissen nicht, wie viele Abgaben noch offen sind, ohne mehrere Kurse zu öffnen (US-E02-006, US-E06-009). |
| H02-3 | Gewichtungen im Bewertungsbuch werden aus Unsicherheit außerhalb der Plattform berechnet (PP-08, US-E06-015). |
| H02-4 | Kommunikation läuft überwiegend über andere Kanäle (PP-11). |

Fragen:
- B2: Wie viele Kurse betreuen Sie? Wie viel Zeit pro Woche verbringen Sie in der Plattform und womit?
- C1: Zeigen oder erzählen Sie, wie Sie die letzte Abgabe bewertet haben, Schritt für Schritt.
- C2: Woher wissen Sie, welche Bewertungen noch offen sind?
- C3: Haben Sie schon einmal eine Note korrigieren müssen, weil das Bewertungsbuch anders rechnete als erwartet?
- C4: Über welche Kanäle erreichen Sie Ihre Teilnehmenden? Warum diese?
- C5: Welche Einstellungen oder Funktionen haben Sie gesucht und nicht gefunden?
- C6: Wie schnell finden Sie heraus, wer im Kurs zurückliegt?
- E: Kartensortierung; Nachfrage zu BigBlueButton (US-E09-001): Welches Videowerkzeug nutzen Sie heute und dürfen Sie es nutzen?

## 4 P03 Mira, Kursautorin (50 Minuten)
**Top-Pain-Points:** PP-07 (Kurserstellung aufwendig), PP-15 (uneinheitliche Kursräume), PP-27 (Kursqualität), PP-31 (lange Kursseiten), PP-32 (Autorenwerkzeuge nicht barrierefrei).
**Must-Stories:** US-E05-001, US-E05-002, US-E05-003, US-E05-005, US-E05-006, US-E06-005, US-E07-004, US-E12-006, US-E13-001, US-E13-002, US-E13-007, US-E13-009, US-E13-011, US-E17-002, US-E17-003, US-E20-002.

| Hypothese | Inhalt |
|---|---|
| H03-1 | Vorlagen werden heute über Sicherung und Wiederherstellung oder Kopieren improvisiert (PP-07, US-E05-001). |
| H03-2 | Barrierefreiheit wird erst am Ende oder gar nicht geprüft (PP-32, US-E05-006, US-E13-009). |
| H03-3 | Autorinnen wünschen Gestaltungsfreiheit, aber innerhalb eines Rahmens (PP-15, US-E13-002). |

Fragen:
- C1: Erzählen Sie, wie Sie den letzten neuen Kurs aufgebaut haben. Wie lange hat es gedauert? Was hat am meisten Zeit gekostet?
- C2: Wie sorgen Sie dafür, dass Kurse verschiedener Lehrender ähnlich aussehen?
- C3: Wie prüfen Sie Barrierefreiheit (Alternativtexte, Kontraste, Überschriften)?
- C4: Welche Inhaltsformate nutzen Sie (H5P, SCORM, Video)? Wo hakt es?
- C5: Wenn Sie eine Startseite gestalten: Wer darf was ändern? Wie stellen Sie alte Stände wieder her?
- E: Kartensortierung; Nachfrage: Ist „Kurs aus Vorlage in unter 15 Minuten“ ein realistisches und relevantes Ziel?

## 5 P04 Dr. Kaya, Bildungsmanagerin (50 Minuten)
**Top-Pain-Points:** PP-14 (Reporting schwach), PP-15, PP-16, PP-20 (Gesamtkosten), PP-04, PP-05.
**Must-Stories:** US-E07-005 (R2), US-E08-002, US-E10-001, US-E10-004, US-E10-005, US-E11-001, US-E11-002, US-E11-003.

| Hypothese | Inhalt |
|---|---|
| H04-1 | Programmstatus wird heute über Exporte und Tabellenkalkulation ermittelt (PP-14, US-E10-001, US-E10-005). |
| H04-2 | Pflichtschulungen brauchen regelbasierte Zuweisung nach Abteilung oder Rolle und Wiederholungszyklen (US-E11-001, US-E11-003). |
| H04-3 | Aggregierte Berichte mit Mindestgruppengröße genügen für Steuerungsentscheidungen (US-E10-004, ADR-0007). |

Fragen:
- C1: Wie haben Sie zuletzt den Stand eines Programms oder einer Pflichtschulung ermittelt? Wie lange hat das gedauert, wer war beteiligt?
- C2: Wie werden Personen heute Pflichtschulungen zugewiesen? Was passiert bei Abteilungswechsel?
- C3: Welche Zahlen brauchen Sie für Leitung, Prüfung oder Förderer? Brauchen Sie dabei Namen oder reichen Gruppenwerte?
- C4: Was kostet Sie der Betrieb der Plattform an Personal und Dienstleistern (Größenordnung)?
- E: Kartensortierung; Nachfrage zu Programmen über mehrere Kurse (US-E07-005, R2): Brauchen Sie das schon im ersten Jahr?

## 6 P05 Jens, Führungskraft (45 Minuten, Schwerpunkt OP-1.03)

### 6.1 Ausgangslage
- [F] P05 ist Hauptpersona von 3 Must-Stories (US-E10-003, US-E11-005, US-E11-006) und 2 Won't-Stories (US-E02-007, US-E10-010); die Zuordnung zur Führungskraft liefert US-E16-014 (Persona P06) (phase-1/stories.csv).
- [F] In den Top 30 Pain Points ist keine Rolle „Führungskraft“ ausgewiesen; die nächsten Themen sind PP-14 (Reporting) und PP-12 (Benachrichtigungen) (phase-3/01-pain-points-top30.md). Der Pain Point „kein Teambezug in Standard-Moodle“ ist eine Annahme.
- [F] Der Kern von Moodle 5.3 enthält den Block `block_mentees`, der Personen anzeigt, auf die man über eine Rolle im Nutzerkontext Zugriff hat (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/blocks/mentees, abgerufen 2026-11-14). Eine Statusmatrix für Pflichtschulungen gibt es im Kern nicht [A, gestützt auf die Kerninventar-Liste in phase-2].
- [F] ADR-0007: Team-Sichten sind ab Werk aus und brauchen eine dokumentierte Freigabe; Verhaltensmonitoring wird nicht gebaut.
- Leitfrage OP-1.03: Genügen E10 (Team-Sicht) und E11 (Pflichtschulungen) für die Führungskraft, oder fehlen Bedürfnisse, die eigene Stories brauchen?

### 6.2 Hypothesen
| Hypothese | Inhalt | Story |
|---|---|---|
| H05-1 | Führungskräfte öffnen die Plattform nur anlassbezogen (Erinnerung, Prüfung, Mitarbeitergespräch), höchstens monatlich. | Erfolgsmaß „Teamstatus in 1 Ansicht“ |
| H05-2 | Sie wollen den Status Pflichtschulungen sehen, nicht Lernverhalten oder Noten. | US-E10-003/AK3, US-E10-010 (Won't) |
| H05-3 | Eine gesammelte Benachrichtigung bei Überfälligkeit wird dem Selbstnachsehen vorgezogen; der Einstieg kommt über E-Mail oder Kollaborationswerkzeug, nicht über das Dashboard. | US-E11-005 |
| H05-4 | „Erinnern“ in 1 Klick wird genutzt, sofern der Text vorgegeben und neutral ist. | US-E11-006/AK2 |
| H05-5 | Vertretungen (Urlaub, Elternzeit, Matrixorganisation) sind häufig und ohne Vertretungsregel entsteht Handpflege. | US-E16-014 kündigt eine Vertretungs-Story (Should, R2) an; im Backlog (stories.csv) ist sie noch nicht angelegt |
| H05-6 | Führungskräfte wollen auch freiwillige oder Entwicklungsschulungen ihres Teams sehen und vorschlagen. | keine Story, Kandidat |
| H05-7 | Betriebs- oder Personalrat verlangen eine abgestimmte, begrenzte Sicht; ohne sie wird die Funktion nicht eingeführt. | ADR-0007, US-E19-015 |
| H05-8 | Führungskräfte brauchen eine Übersicht über anstehende Fristen (nächste 30 Tage), nicht nur Überfälliges. | US-E11-006/AK2 „bald fällig“ |

### 6.3 Ablauf
| Block | Min. | Fragen |
|---|---|---|
| A | 5 | Rolle, Teamgröße, Art der Pflichtschulungen (Arbeitsschutz, Datenschutz, Compliance, Fachzulassungen) |
| B | 8 | B2: Wann waren Sie zuletzt in der Lernplattform? Was war der Anlass? B3: Woher erfahren Sie heute, dass jemand im Team eine Schulung offen hat? (Liste per E-Mail, HR, Bildungsmanagement, gar nicht) |
| C | 15 | C1: Erzählen Sie vom letzten Fall, in dem eine Pflichtschulung im Team überfällig war. Wer hat es bemerkt, was haben Sie getan, wie lange hat es gedauert? C2: Was würden Sie in einer Teamübersicht sehen wollen? Was auf keinen Fall? (Antworten notieren, dann Liste vorlesen: Abschlussstatus, Frist, Note, Versuche, Verweildauer, letzter Login; je „brauche ich, nicht nötig, darf ich nicht sehen“) C3: Wie möchten Sie erinnert werden: Mail, Sammelmail, Kalender, Chat, Dashboard? Wie oft maximal? C4: Wer vertritt Sie, wenn Sie abwesend sind? Wie wird das heute gelöst? C5: Gibt es in Ihrer Organisation eine Betriebs- oder Dienstvereinbarung zur Lernplattform? Was regelt sie? C6: Sehen Sie Schulungen Ihres Teams auch in anderen Systemen (HR-System, Personalentwicklung)? Was davon müsste hier stehen? |
| D | 5 | Erfolgsmaß „Teamstatus in 1 Ansicht“: Reicht das? Was würden Sie nach dem Anschauen tun? |
| E | 10 | Karten: US-E10-003, US-E11-005, US-E11-006, US-E16-014 (umformuliert aus Sicht der Führungskraft), dazu als Kandidaten: „Vertretung“, „Fristen der nächsten 30 Tage“, „freiwillige Schulungen vorschlagen“, „Status im Mitarbeitergespräch exportieren“. Zum Abschluss Gegenprobe Won't: US-E10-010 (Verhaltensmonitoring) zeigen und Reaktion notieren. |
| F | 2 | F1, F2 |

### 6.4 Auswertungsregel für OP-1.03 [E]
- E10 und E11 genügen, wenn mindestens 4 von 5 Führungskräften keine Must-Bedürfnisse außerhalb der drei Stories und US-E16-014 nennen.
- Neue Story-Kandidaten, wenn 3 oder mehr Personen dasselbe Bedürfnis nennen (z. B. Vertretung, Fristvorschau). Die Kandidaten gehen mit Persona P05 und Verweis auf diesen Leitfaden in 04-auswertung-vorlage.md, Abschnitt 4.
- Jede Forderung nach personenbezogenen Leistungs- oder Verhaltensdaten wird notiert, aber nicht in Stories überführt (ADR-0007), sondern als Argument für das Mitbestimmungs-Paket genutzt.

## 7 P06 Sandra, Instanz-Admin (60 Minuten, Schwerpunkt OP-3.02)

### 7.1 Ausgangslage
- [F] PP-02 (Upgrades manuell und riskant, Rang 2), PP-03 (Plugins brechen Upgrades, Rang 3) und PP-23 (Administration unübersichtlich, Rang 22) stammen überwiegend aus Bewertungsportalen und Sekundärquellen; Foren und Tracker waren nicht direkt prüfbar (phase-3/02-ergebnis-phase-3.md).
- [F] Die Lösung für PP-23 ist die Steuerkonsole (local_ltqconsole) mit Setup-Assistent, Einstellungssuche, progressive Disclosure und Presets auf Basis des Kernwerkzeugs tool_admin_presets (phase-3/01-pain-points-top30.md; Kernwerkzeug vorhanden in github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/admin/tool/admin_presets, abgerufen 2026-11-14).
- Leitfrage OP-3.02: Welche Steuerkonsolen-Funktionen sind für Admins wirklich vorrangig, und welche Rolle spielen Upgrades und Plugins für Admins, wenn der Betrieb in der SaaS bei Learnteq liegt?

### 7.2 Hypothesen
| Hypothese | Inhalt | PP | Story |
|---|---|---|---|
| H06-1 | Upgrades werden aufgeschoben, weil Plugin-Kompatibilität unklar ist. | PP-02, PP-03 | US-E23-004, US-E29-007 |
| H06-2 | Admins wollen vor einem Update wissen, was sich für Lehrende und Lernende ändert (Neuerungshinweise). | PP-02 | US-E23-016 |
| H06-3 | Die häufigste Admin-Tätigkeit ist das Finden einzelner Einstellungen, nicht die Ersteinrichtung. | PP-23 | US-E14-002 vor US-E14-001 |
| H06-4 | Funktionen werden lieber abgeschaltet als deinstalliert, um Datenverlust zu vermeiden. | PP-03, PP-13 | US-E14-004, US-E14-005 |
| H06-5 | Presets (Konfiguration exportieren und übertragen) werden für Test- und Produktivinstanz gebraucht. | PP-23 | US-E14-007 |
| H06-6 | Ohne erreichbaren Support werden Einstellungen aus Angst nicht geändert. | PP-21 | US-E23-015 |
| H06-7 | Admins wollen im SaaS-Betrieb den Zeitpunkt eines Upgrades mitbestimmen (Wartungsfenster, Aufschub). | PP-02 | US-E23-004 |

### 7.3 Ablauf
| Block | Min. | Fragen |
|---|---|---|
| A | 5 | Rolle, Anteil der Arbeitszeit für die Plattform, Größe der Instanz, Hosting (selbst, Dienstleister, SaaS) |
| B | 8 | B2: Was haben Sie in der letzten Woche an der Plattform gemacht? Bitte die drei häufigsten Tätigkeiten. B3: Welche Plugins sind installiert, wer hat sie ausgewählt? |
| C1 Upgrades (PP-02) | 12 | Erzählen Sie vom letzten Major-Upgrade (z. B. 4.x auf 5.x): Planung, Testkopie, Dauer, wer beteiligt, was ging schief? Wie lange haben Sie es aufgeschoben und warum? Ist der Wechsel auf den public-Ordner in 5.1 (PP-09) für Sie ein Thema gewesen? Was würden Sie abgeben, wenn jemand anderes Upgrades übernimmt, und was wollen Sie behalten (Termin, Freigabe, Test)? |
| C2 Plugins (PP-03) | 10 | Welches Plugin hat zuletzt Probleme gemacht? Wie haben Sie die Kompatibilität geprüft? Haben Sie ein Plugin wegen eines Upgrades entfernen müssen? Was ist Ihnen bei der Auswahl wichtig (Pflege, Datenschutz, Barrierefreiheit)? Würden Sie eine kuratierte Auswahl akzeptieren, auch wenn ein gewohntes Plugin fehlt? (prüft ADR-0010) |
| C3 Administration (PP-23) | 10 | Wann haben Sie zuletzt eine Einstellung gesucht? Wie lange hat es gedauert, wie haben Sie sie gefunden (Suche, Lesezeichen, Doku, Kollegin)? Welche Einstellungen fassen Sie nicht an und warum? Wie übertragen Sie Einstellungen zwischen Test und Produktion? Kennen oder nutzen Sie Admin-Voreinstellungen (Admin presets)? |
| D | 5 | Erfolgsmaß „Ersteinrichtung in unter 1 Stunde per Assistent“: Wie oft richten Sie überhaupt etwas neu ein? |
| E | 8 | Priorisierung Steuerkonsole (Must- und Should-Stories gemischt, Priorität nicht zeigen): Karten US-E14-001, US-E14-002, US-E14-003, US-E14-004, US-E14-005, US-E14-007, US-E14-009, US-E14-013, US-E14-015, US-E23-015, US-E23-016. Methode: 100 Punkte verteilen, danach Begründung für die Top 3 und die letzten 3. |
| F | 2 | F1, F2 |

## 8 P07 Marco, Partner- oder Reseller-Admin (50 Minuten)
**Top-Pain-Points:** PP-17 (Einrichtung und Hosting erfordern Spezialwissen), PP-20 (Gesamtkosten), PP-05 (Wechsel wegen Altbackenheit), PP-21 (kein Herstellersupport).
**Must-Stories (alle R2):** US-E24-002, US-E24-003, US-E24-004, US-E24-005.

| Hypothese | Inhalt |
|---|---|
| H07-1 | Partner verkaufen heute Betrieb und Anpassung und scheuen White-Label wegen Hosting-Aufwand (PP-17). |
| H07-2 | Eine neue Kundeninstanz in unter 10 Minuten ist ein Verkaufsargument (US-E24-003). |
| H07-3 | Partner wollen nach aktiven Nutzern abrechnen (OP-4.06, offen). |

Fragen: Geschäftsmodell und Kundenzahl; Ablauf der letzten Kundenanlage; Abrechnung gegenüber Kunden; Markenführung (Absenderdomain, Logo, App); Support-Aufteilung zwischen Partner und Betreiber; Ausstiegsszenario des Kunden. Karten: vier R2-Stories plus Kandidaten „Kundenvorlagen je Partner“, „Mandantenübergreifender Bericht“.

Hinweis: Fragen zu Preisen dienen nur dem Verständnis; Preisentscheidungen liegen beim Auftraggeber (OP-4.06).

## 9 P08 Plattformbetrieb (60 Minuten, Schwerpunkt OP-3.02)

### 9.1 Ausgangslage
- [F] Die vier gewichtigsten Pain Points sind Betriebsthemen: PP-01, PP-02, PP-03, PP-09 (phase-3/02-ergebnis-phase-3.md). ADR-0009 macht Betriebsstabilität zum MVP-Kern.
- [F] Upgrade auf 5.3 ist laut Sekundärquelle nur ab 4.4 möglich (phase-3, Beleg tracker-41, Snippet).
- Interne Learnteq-Ops-Personen werden getrennt ausgewertet (Kontrollgruppe), um Betriebsblindheit zu erkennen.

### 9.2 Hypothesen
| Hypothese | Inhalt | PP | Story |
|---|---|---|---|
| H08-1 | Der größte Aufwand je Upgrade liegt im Plugin-Abgleich, nicht im Kern-Upgrade. | PP-03 | US-E29-007, US-E29-016 |
| H08-2 | Gestaffelte Wellen mit Canary-Instanzen sind bei Mehrinstanzbetrieb Standard oder Wunsch. | PP-02 | US-E23-004 |
| H08-3 | Rollback ist heute ein Restore aus Backup mit Datenverlust seit dem Backup. | PP-02 | US-E23-005, US-E23-002 |
| H08-4 | Konfigurationsdrift zwischen Instanzen ist ein häufiger Fehlergrund. | PP-23, PP-13 | US-E14-007, US-E22-001 |
| H08-5 | Prüfungsspitzen werden heute durch Überprovisionierung abgefangen. | PP-01 | US-E23-010, US-E23-014 |
| H08-6 | Der Umbau auf den public-Ordner (5.1) hat Deployments und Webserver-Konfiguration gebrochen. | PP-09 | US-E20-006, US-E29-007/AK4 |

### 9.3 Ablauf
| Block | Min. | Fragen |
|---|---|---|
| A | 5 | Umgebung (Kubernetes, VMs, Panel), Zahl der Instanzen, Teamgröße, Bereitschaft |
| B | 5 | Wie sieht ein Release-Zyklus bei Ihnen aus? Welche Moodle-Versionen laufen gerade parallel? |
| C1 Upgrades (PP-02, PP-09) | 15 | Erzählen Sie vom letzten Upgrade-Lauf über mehrere Instanzen: Reihenfolge, Tests, Dauer, Abbrüche, manuelle Eingriffe. Wie testen Sie (Behat, Smoke-Tests, manuell)? Wie lief der Übergang auf 5.1 mit public-Ordner? Wie würden Sie einen automatischen Rollback definieren? Was ist ein akzeptables Wartungsfenster? |
| C2 Plugins (PP-03, PP-13) | 12 | Wie viele unterschiedliche Plugins betreiben Sie über alle Instanzen? Wie stellen Sie Kompatibilität vor einem Upgrade fest? Welche Plugins haben Upgrades blockiert? Pinnen Sie Plugin-Versionen? Wie gehen Sie mit verwaisten Plugins um (Fork, Ersatz, Entfernen)? |
| C3 Konfiguration (PP-23) | 8 | Wie halten Sie Einstellungen über Instanzen konsistent (Skripte, config.php, Presets)? Welche Einstellungen dürfen Kunden-Admins ändern, welche nicht? Wie erkennen Sie Drift? |
| C4 Last (PP-01, PP-26) | 5 | Welche Lastspitzen kennen Sie (Prüfungen, Semesterstart)? Wie skalieren Sie? Welche Kennzahl nutzen Sie für gleichzeitige Testteilnahmen? (Zulieferung zu OP-3.03) |
| E | 8 | Karten: US-E23-001, US-E23-004, US-E23-005, US-E23-010, US-E29-007, US-E29-016, US-E22-001, US-E14-007, US-E23-014. 100 Punkte verteilen. |
| F | 2 | F1, F2 |

## 10 P09 Frau Albers, Auditorin (45 Minuten)
**Top-Pain-Points:** Persona-Pain „Nachweise verstreut, nicht prüffähig“ [A]; verwandt PP-14 (Reporting), PP-25 (Barrierefreiheit als Prüfthema).
**Must-Stories:** US-E25-001, US-E25-002, US-E25-003, US-E25-004, US-E19-006, US-E19-007, US-E20-008, US-E23-003, R2: US-E26-004, US-E26-005.

| Hypothese | Inhalt |
|---|---|
| H09-1 | Prüfende brauchen Stichtagsberichte, die sich nachträglich nicht ändern (US-E25-002). |
| H09-2 | Konfigurationsänderungen mit Person und Zeitpunkt sind prüfrelevant (US-E25-003). |
| H09-3 | Eigener, befristeter Lesezugriff wird einer Lieferung durch die IT vorgezogen (US-E25-001). |

Fragen: letzte Prüfung mit LMS-Bezug und benötigte Nachweise; Formate (PDF, CSV, signiert); Aufbewahrungsfristen; Barrierefreiheitserklärung und deren Prüfung; Nachweise zu Unterauftragsverarbeitern; Erwartungen an KI-Protokolle (nur wenn KI-Paket genutzt würde). Karten: Must-Stories oben.

## 11 P10 Deniz, Entwickler und Integrator (50 Minuten)
**Top-Pain-Points:** PP-03, PP-13 (verwaiste Plugins), PP-23, PP-04, PP-30.
**Must-Stories:** US-E28-001, US-E28-002, US-E28-003, US-E28-008, US-E28-011, US-E12-010, US-E12-015, US-E17-001, US-E17-011, US-E18-010, US-E19-004, US-E20-005, US-E29-001, US-E29-003, US-E29-004, US-E29-006, US-E29-009.

| Hypothese | Inhalt |
|---|---|
| H10-1 | Integratoren nutzen vor allem Web Services und LTI 1.3; fehlende Doku kostet mehr Zeit als fehlende Endpunkte (US-E17-011, US-E28-011). |
| H10-2 | Themes brechen bei Major-Upgrades; neutrale Ausgabe-Hooks würden helfen (US-E28-001, US-E12-010). |
| H10-3 | Selbsthosting nach Doku in unter 1 Tag ist realistisch nur mit Container-Artefakten (Erfolgsmaß P10). |

Fragen: letzte Integration oder letztes Plugin; Doku-Quellen und deren Lücken (moodledev.io und Tracker sind für diese Studie nicht geprüft); Erfahrung mit Upgrades eigener Plugins (Bootstrap 5 in 5.0, public-Ordner in 5.1); Beitrag upstream; Erwartungen an Lizenz und REUSE; Exit und Betreiberwechsel. Karten: Must-Stories oben.

## 12 Nach jedem Interview
- Protokoll innerhalb von 24 Stunden in die Vorlage übertragen (04, Abschnitt 2).
- Zitate wörtlich, aber ohne Namen, Organisation oder Kolleginnen und Kollegen.
- Hypothesenstatus je H-ID eintragen.
