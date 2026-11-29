# Phase 1: User Stories Steuern, Prüfen, KI (E10, E11, E25, E26, E27, E28)

Stand: 2026-11-07 · Herkunft: **abgeleitet** · Schema und Regeln: 02-epics-und-schema.md, ADR-0002

Rechtliche Einstufungen (EU AI Act, DSGVO, BetrVG) in diesem Dokument sind **vorläufig** und werden in Phase 5 geprüft.
Grundsatz: [PRODUKTNAME] ist ohne KI vollständig nutzbar. KI-Funktionen liegen ausschließlich im KI-Paket (eigenes Präfix, nur Moodle AI Subsystem, standardmäßig aus).

Gemeinsame Annahmen für alle AK:
- Eine Fehlermeldung gilt als verständlich, wenn sie (1) in der Sprache der Oberfläche ohne Fehlercodes, Klassennamen oder Stacktraces formuliert ist, (2) die Ursache in einem Satz nennt, (3) eine nächste Handlung oder einen Kontakt nennt und (4) als Live-Region angesagt sowie dem auslösenden Feld per aria-describedby zugeordnet ist.
- „Referenzseiten“ und „Kernseiten“ meinen die versionierte Liste docs/qa/referenzseiten.md (KS-01 bis KS-30, davon 20 mit [R]).

## E10: Reporting und Analytics

Epic-Ziel: Bildungsmanagerinnen, Führungskräfte und Lehrende erhalten auf Basis des Moodle Report Builders aussagekräftige, datenschutzkonform aggregierte Berichte ohne Export-Zwang. Alle Daten bleiben über offene Formate und Schnittstellen exportierbar.

### US-E10-001: Berichtsvorlagen im Report Builder
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich vorkonfigurierte Berichtsvorlagen für Kursabschluss, Aktivität und Einschreibungen im Moodle Report Builder nutzen, damit ich ohne SQL-Kenntnisse in wenigen Minuten aussagekräftige Berichte erhalte.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqreports
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Modul Berichtsvorlagen ist aktiv When die Bildungsmanagerin „Benutzerdefinierte Berichte“ öffnet Then stehen mindestens 8 Vorlagen (u. a. Kursabschluss je Kurs, Abschluss je Kategorie, inaktive Teilnehmende 30 Tage, Einschreibungen je Zeitraum) zur Auswahl.
  - AK2: Given eine Vorlage wurde gewählt When der Bericht erstellt wird Then ist er als normaler Report-Builder-Bericht bearbeitbar (Spalten, Filter, Bedingungen) und das Original bleibt unverändert.
  - AK3: Given das Modul wird per Feature-Flag deaktiviert When die Seite „Benutzerdefinierte Berichte“ geladen wird Then sind keine Vorlagen-Schaltflächen sichtbar und bereits erstellte Berichte bleiben funktionsfähig.
- **Hinweise:** Nutzt ausschließlich Report-Builder-Datenquellen (core_reportbuilder), keine Core-Änderung. Eigene Datenquellen als Report-Builder-Entities. Anforderungen: R-UX-01, R-CC-01.

### US-E10-002: Kursfortschritt für Lehrende
- **Persona:** P02
- **Story:** Als Lehrender möchte ich in meinem Kurs eine Übersicht über Fortschritt, offene Abgaben und inaktive Teilnehmende sehen, damit ich gezielt unterstützen kann.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** report_ltqprogress
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs mit aktiviertem Aktivitätsabschluss und 25 Teilnehmenden When der Lehrende den Kursreport öffnet Then sieht er je Teilnehmendem Abschlussquote in Prozent, Anzahl offener Abgaben und Datum des letzten Zugriffs.
  - AK2: Given Teilnehmende ohne Zugriff seit mehr als 14 Tagen When der Filter „inaktiv“ gesetzt wird Then werden genau diese Teilnehmenden gelistet und können per Sammelaktion über die Moodle-Nachrichtenfunktion angeschrieben werden.
  - AK3: Given ein Nutzer ohne Capability moodle/course:viewparticipants When er die Report-URL aufruft Then erhält er eine Berechtigungsfehlermeldung.
  - AK4: Given der Report wird aufgerufen When ein Lehrender die Ansicht auf den Kurs öffnet Then ist der Report in höchstens 2 Klicks von der Kursseite erreichbar.
- **Hinweise:** Anforderungen: R-UX-01, R-SEC-01.

### US-E10-003: Team-Sicht für Führungskräfte
- **Persona:** P05
- **Story:** Als Führungskraft möchte ich den Status meiner direkten Mitarbeitenden bei dienstlich zugewiesenen Schulungen in einer Ansicht sehen, damit ich ohne Einarbeitung weiß, wer welche Pflicht- oder Auftragsschulungen abgeschlossen hat.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqteamview
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Führungskraft ist über das Profilfeld „Vorgesetzte(r)“ oder eine Rollenzuweisung im Nutzerkontext 6 Mitarbeitenden zugeordnet When sie das Dashboard öffnet Then zeigt ein Block genau diese 6 Personen mit Status je dienstlich zugewiesenem Kurs (Zuweisung über E11 oder durch das Bildungsmanagement; offen, in Bearbeitung, abgeschlossen, überfällig); selbst gewählte Kurse erscheinen nicht.
  - AK2: Given eine Person ist nicht zugeordnet When die Führungskraft deren Profil-ID in der Team-URL einsetzt Then werden keine Lerndaten dieser Person angezeigt.
  - AK3: Given die Team-Sicht When sie geladen wird Then enthält sie keine Bewertungsnoten, Einzelversuche oder Zugriffszeiten, nur Abschlussstatus und Fristen.
  - AK4: Given das Profilfeld „Vorgesetzte(r)“ When eine Person ihr eigenes Profil bearbeitet Then ist das Feld gesperrt und nur über die Synchronisation (E16) oder durch Admins änderbar; jede Änderung wird im Audit-Log protokolliert.
  - AK5: Given eine Person ist keinem Team als Führungskraft zugeordnet When sie das Dashboard öffnet Then wird der Block Team-Sicht nicht angezeigt.
- **Hinweise:** Datenminimierung nach Art. 5 Abs. 1 lit. c DSGVO; Inhalt der Team-Sicht ist mit Betriebsrat abstimmbar (§ 87 Abs. 1 Nr. 6 BetrVG, vorläufig). Gemeinsame Basis mit US-E11-006; Statuswerte einheitlich offen, in Bearbeitung, abgeschlossen, überfällig. Transparenz für Lernende in US-E10-013. Aktivierung im Unternehmenskontext nur nach US-E19-015. Anforderungen: R-DS-01, R-SEC-01.

### US-E10-004: Datenschutzkonforme Aggregation mit Mindestgruppengröße
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Auswertungen nach Abteilung, Standort oder Kohorte nur aggregiert ab einer Mindestgruppengröße sehen, damit keine Rückschlüsse auf Einzelpersonen möglich sind.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqreports
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Mindestgruppengröße ist auf 5 eingestellt (Standardwert, Bereich 3 bis 20) When ein aggregierter Bericht eine Gruppe mit 4 Personen enthält Then wird für diese Gruppe „< 5“ statt Kennzahlen angezeigt.
  - AK2: Given ein aggregierter Bericht When er exportiert oder per Web Service abgerufen wird Then gilt dieselbe Unterdrückung auch in CSV, XLSX, ODS, JSON und in der Antwort von core_reportbuilder_retrieve_report.
  - AK3: Given zwei Filterkombinationen, deren Differenz eine Gruppe kleiner 5 ergäbe When beide nacheinander abgefragt werden Then wird die zweite Abfrage mit dem Hinweis „Filter würde Einzelpersonen offenlegen“ abgewiesen.
- **Hinweise:** Differenzangriffe (AK3) zunächst für Ein-Filter-Differenzen; vollständige Lösung in Phase 5 bewerten. Anforderungen: R-DS-01.

### US-E10-005: Offener Export und Berichts-API
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich jeden Bericht in offenen Formaten exportieren und per Web Service abrufen, damit ich Daten in eigenen Werkzeugen weiterverarbeiten kann, ohne an [PRODUKTNAME] gebunden zu sein.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqreports
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Report-Builder-Bericht When der Export gewählt wird Then stehen CSV (UTF-8), ODS, XLSX und JSON zur Verfügung und der Export enthält dieselben Zeilen wie die Bildschirmansicht.
  - AK2: Given ein Web-Service-Token mit der Capability zum Berichtsabruf When core_reportbuilder_retrieve_report aufgerufen wird Then liefert der Dienst die Berichtsdaten paginiert als JSON.
  - AK3: Given ein Export When er erzeugt wird Then wird ein Log-Eintrag mit Nutzer, Zeitpunkt, Bericht und Format geschrieben.
  - AK4: Given ein Web-Service-Token ohne die Capability moodle/reportbuilder:view oder ohne Zugriff auf den angefragten Bericht When core_reportbuilder_retrieve_report aufgerufen wird Then antwortet der Dienst mit einer Berechtigungsausnahme und liefert keine Zeile.
- **Hinweise:** Bezug E20 Datenportabilität. Exportprotokoll fließt in E25. Mindestgruppengröße gilt auch für die API (US-E10-004/AK2). Anforderungen: R-SEC-01, R-DS-01, R-OS-04.

### US-E10-006: Geplanter Berichtsversand
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Berichte zeitgesteuert an definierte Empfängergruppen senden, damit Verantwortliche regelmäßig informiert sind; personenbezogene Inhalte erhalten sie nur nach Anmeldung.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqreports
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Bericht mit Zeitplan „wöchentlich montags 07:00“ und Empfänger-Kohorte When der Cron-Lauf ausgeführt wird Then erhält jedes Kohortenmitglied eine E-Mail; enthält der Bericht personenbezogene Spalten, enthält die E-Mail nur einen Link auf den Bericht, der eine Anmeldung erfordert; nur Berichte ohne Personenbezug oder mit Aggregation nach US-E10-004 werden als Anhang versendet.
  - AK2: Given ein Empfänger hat keine Leserechte für einzelne Zeilen When der Bericht versendet wird Then enthält sein Anhang nur die für ihn sichtbaren Zeilen.
  - AK3: Given ein Zeitplan When er deaktiviert wird Then erfolgt beim nächsten Cron-Lauf kein Versand.
  - AK4: Given ein Empfänger ist nicht mehr Mitglied der Kohorte oder hat die Leserechte für den Bericht verloren When der nächste Versand erfolgt oder er einen früher versendeten Link öffnet Then erhält er keine E-Mail mehr und der Link zeigt ihm keine Berichtsdaten an.
- **Hinweise:** Baut auf den Report-Builder-Zeitplänen des Kerns auf; Erweiterung nur für Empfängerregeln. Anforderungen: R-DS-01, R-SEC-01.

### US-E10-007: Programmstatus ohne Export
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich den Status eines Lernprogramms über alle zugehörigen Kurse und Kohorten in einer Ansicht sehen, damit ich Fortschritt und Engpässe ohne Tabellenkalkulation erkenne.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqreports
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Programm mit 4 Kursen und 2 Kohorten When die Programmübersicht geöffnet wird Then zeigt sie je Kohorte Abschlussquote je Kurs und Gesamtquote des Programms.
  - AK2: Given eine Kohorte liegt unter der eingestellten Zielquote When die Übersicht geladen wird Then ist die Zeile mit Text und Symbol (nicht nur Farbe) als „unter Ziel“ markiert.
  - AK3: Given ein Klick auf eine Kennzahl When die Detailansicht öffnet Then gilt die Mindestgruppengröße aus US-E10-004.
- **Hinweise:** Abhängig von E07 (Programme, R2). Anforderungen: R-UX-01, R-DS-01.

### US-E10-008: Barrierefreie Diagramme
- **Persona:** P04
- **Story:** Als Bildungsmanagerin mit Sehbeeinträchtigung möchte ich zu jedem Diagramm eine gleichwertige Datentabelle erhalten, damit ich Berichte mit Screenreader auswerten kann.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Bericht mit Balkendiagramm When die Seite geladen wird Then existiert eine per Tastatur erreichbare Umschaltung „Als Tabelle anzeigen“ mit identischen Werten.
  - AK2: Given das Diagramm When es mit axe-core geprüft wird Then treten 0 Verstöße der Stufen A und AA auf.
  - AK3: Given Datenreihen When sie dargestellt werden Then sind sie zusätzlich zur Farbe durch Muster oder Beschriftung unterscheidbar und erreichen Kontrast mindestens 3:1.
- **Hinweise:** WCAG 2.2 AA (1.1.1, 1.4.1, 1.4.11). Bezug E18. Anforderungen: R-A11Y-01, R-A11Y-02.

### US-E10-009: Kompetenzauswertung je Organisationseinheit
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich auswerten, wie viele Personen je Organisationseinheit eine Kompetenz eines Kompetenzrahmens nachgewiesen haben, damit ich Qualifizierungslücken planen kann.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqreports
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kompetenzrahmen mit 10 Kompetenzen und Nutzende mit Profilfeld Abteilung When der Bericht erstellt wird Then zeigt er je Abteilung und Kompetenz die Anzahl der Nachweise und den Anteil in Prozent.
  - AK2: Given eine Abteilung mit weniger Personen als die Mindestgruppengröße When der Bericht erstellt wird Then gilt die Unterdrückung aus US-E10-004.
- **Hinweise:** Nutzt Moodle-Kompetenzen (core_competency); Bezug E07, US-E28-006. Anforderungen: R-KI-10, R-DS-01.

### US-E10-010: Individuelles Verhaltensmonitoring durch Vorgesetzte
- **Persona:** P05
- **Story:** Als Führungskraft möchte ich Verweildauer, Klickverhalten und Einzelergebnisse meiner Mitarbeitenden im Detail einsehen und vergleichen, damit ich Leistung beurteilen kann.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Plugin
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Team-Sicht aus US-E10-003 When sie geladen wird Then enthält sie keine Verweildauern, Klickpfade oder Ranglisten einzelner Personen.
  - AK2: Given ein Report-Builder-Bericht mit Personenbezug und Logdaten When eine Person mit Rolle Führungskraft ihn öffnen will Then wird der Zugriff mangels Capability verweigert.
- **Hinweise:** Begründung: Leistungs- und Verhaltenskontrolle ist mitbestimmungspflichtig (§ 87 Abs. 1 Nr. 6 BetrVG) und widerspricht Datenminimierung (Art. 5 DSGVO); vorläufige Einstufung, Prüfung in Phase 5. Keine KI-Funktion.

### US-E10-011: Lernanalytics des Moodle-Kerns im Standard abgeschaltet
- **Persona:** P03
- **Story:** Als Plattform-Admin möchte ich, dass die Lernanalytics des Kerns mit ihren Prognosemodellen in jeder Instanz ab Werk deaktiviert ist, damit ohne ausdrückliche Freigabe keine automatisierte Bewertung einzelner Lernender stattfindet.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** tool_ltqpresets, SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine neu provisionierte Instanz When die Einstellungen zur Lernanalytics geprüft werden Then ist die Lernanalytics des Kerns deaktiviert und kein Prognosemodell ist aktiviert.
  - AK2: Given eine Instanz mit Standard-Preset When eine Admin versucht, die Lernanalytics oder ein Prognosemodell zu aktivieren Then verhindert die erzwungene Konfiguration die Aktivierung, unabhängig davon, ob das KI-Paket installiert ist.
  - AK3: Given ein Upgrade auf eine neue Moodle-Version When der Upgrade-Test läuft Then prüft er, dass die Lernanalytics weiterhin deaktiviert ist.
- **Hinweise:** Prognosemodelle wie "Students at risk of dropping out" bewerten einzelne Lernende automatisiert. Einstufung nach EU AI Act vorläufig: möglicher Hochrisikofall nach Anhang III Nr. 3 lit. b. Außerdem Profiling nach Art. 22 DSGVO und mitbestimmungspflichtig nach § 87 Abs. 1 Nr. 6 BetrVG. Eine Freischaltung ist nur nach Freigabe durch den Auftraggeber nach R-KI-08 zulässig. Siehe US-E10-012. Anforderungen: R-KI-01, R-KI-03, R-KI-07, R-KI-08.

### US-E10-012: Automatische Abbruch- und Risikoprognosen für Lernende
- **Persona:** P02
- **Story:** Als Lehrender möchte ich automatisch berechnete Prognosen erhalten, welche Lernenden voraussichtlich abbrechen oder scheitern, damit ich früh eingreifen kann.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** SaaS
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Instanz When die aktiven Funktionen geprüft werden Then gibt es keine Prognose, die einzelne Lernende als gefährdet einstuft.
- **Hinweise:** Begründung Won't: siehe US-E10-011. Regelbasierte, transparente Hinweise ohne Prognose bleiben möglich (US-E10-002). Anforderungen: R-KI-07, R-KI-08.

### US-E10-013: Transparenz über sichtbare Lerndaten
- **Persona:** P01
- **Story:** Als Lernende möchte ich in meinem Profil sehen, welche meiner Lerndaten meine Führungskraft und das Bildungsmanagement einsehen können, damit ich der Plattform vertraue und ohne Kontrolldruck lerne.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqteamview
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende ist einer Führungskraft zugeordnet When sie im Benutzermenü "Wer sieht meine Lerndaten" öffnet Then sieht sie den Namen der Führungskraft und die Datenarten der Team-Sicht (Abschlussstatus und Fristen) in Klartext.
  - AK2: Given die Admin ändert die Inhalte der Team-Sicht When die Änderung gespeichert ist Then wird die Erklärseite automatisch angepasst und die Lernenden erhalten einen Hinweis im Benachrichtigungszentrum.
  - AK3: Given keine Zuordnung zu einer Führungskraft When die Seite geöffnet wird Then steht dort "Keine Führungskraft sieht deine Lerndaten".
- **Hinweise:** Art. 13 DSGVO; Grundlage für Betriebsvereinbarungen (US-E10-003). Bezug US-E11-005, US-E11-006. Anforderungen: R-DS-01.

## E11: Compliance-Training und Pflichtschulungen

Epic-Ziel: Organisationen weisen Pflichtschulungen regelbasiert zu, überwachen Fristen und Wiederholungen und erhalten belastbare Nachweise. Führungskräfte werden bei Überfälligkeit gezielt eingebunden.

### US-E11-001: Regelbasierte Zuweisung nach Rolle und Abteilung
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Pflichtschulungen über Regeln auf Profilfelder (Abteilung, Standort, Funktion), Kohorten oder Systemrollen zuweisen, damit neue und wechselnde Mitarbeitende automatisch die richtigen Schulungen erhalten.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqcompliance
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Regel „Abteilung = Labor UND Standort = Stuttgart → Kurs Gefahrstoffe“ When ein Nutzer mit diesen Profilwerten angelegt oder per Synchronisation aktualisiert wird Then ist er spätestens nach dem nächsten Cron-Lauf in den Kurs eingeschrieben und die Zuweisung ist mit Regel-ID protokolliert.
  - AK2: Given ein Nutzer erfüllt die Regel nicht mehr When die Synchronisation läuft Then wird die Zuweisung als „entfallen“ markiert, bereits erworbene Nachweise bleiben erhalten.
  - AK3: Given eine neue Regel When sie gespeichert wird Then zeigt eine Vorschau vor Aktivierung die Anzahl betroffener Personen.
- **Hinweise:** Kohortensynchronisation und Einschreibung über Moodle-Einschreibemethoden, kein Core-Hack. Bezug E16 (Nutzerquellen). Anforderungen: R-CC-01, R-PROD-09.

### US-E11-002: Fristen je Zuweisung
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich je Pflichtschulung eine Frist relativ zur Zuweisung oder zum Eintrittsdatum oder als festes Datum festlegen, damit für jede Person ein eindeutiges Fälligkeitsdatum gilt.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqcompliance
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Frist „30 Tage nach Zuweisung“ und Zuweisung am 01.03. When die Lernende ihr Dashboard öffnet Then wird das Fälligkeitsdatum 31.03. angezeigt.
  - AK2: Given die Frist ist überschritten und die Schulung nicht abgeschlossen When der Status berechnet wird Then lautet er „überfällig“ und ist in Team-Sicht und Berichten filterbar.
  - AK3: Given eine individuelle Fristverlängerung mit Begründung When sie gespeichert wird Then gilt das neue Datum nur für diese Person und die Änderung ist mit Bearbeiter und Zeitpunkt protokolliert.
- **Hinweise:** Anforderungen: R-PROD-09.

### US-E11-003: Wiederholungszyklen und Rezertifizierung
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich für Pflichtschulungen einen Wiederholungszyklus festlegen, damit Nachweise nach Ablauf automatisch erneuert werden müssen.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqcompliance
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Zyklus „12 Monate ab Abschluss“ und Abschluss am 15.01.2027 When der 15.01.2028 erreicht ist Then wird der Status auf „erneut fällig“ gesetzt und eine neue Frist berechnet.
  - AK2: Given eine Rezertifizierung beginnt When der Kursfortschritt zurückgesetzt wird Then bleiben der vorherige Abschluss und das alte Zertifikat in der Nachweishistorie erhalten.
  - AK3: Given ein Zeitfenster „Wiederholung frühestens 60 Tage vor Ablauf“ When die Lernende den Kurs vorher erneut abschließt Then verlängert sich die Gültigkeit erst ab dem regulären Ablaufdatum.
- **Hinweise:** Anforderungen: R-PROD-09.

### US-E11-004: Erinnerungen an Lernende
- **Persona:** P01
- **Story:** Als Lernende möchte ich rechtzeitig vor Ablauf einer Pflichtschulung erinnert werden, damit ich die Frist einhalte.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqcompliance
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Erinnerungen sind auf 14, 7 und 1 Tag vor Fälligkeit konfiguriert When diese Zeitpunkte erreicht sind Then erhält die Lernende je eine Benachrichtigung über die Moodle Message API mit Kursname, Fälligkeitsdatum und Direktlink.
  - AK2: Given die Schulung ist abgeschlossen When ein weiterer Erinnerungszeitpunkt erreicht ist Then wird keine Erinnerung versendet.
  - AK3: Given die Lernende hat in den Benachrichtigungseinstellungen E-Mail abgewählt When eine Erinnerung fällig ist Then wird sie nur im Benachrichtigungszentrum zugestellt.
- **Hinweise:** Texte als Sprach-Strings je Mandant anpassbar (E15). Anforderungen: R-PROD-09, R-FX-01.

### US-E11-005: Eskalation an Führungskraft
- **Persona:** P05
- **Story:** Als Führungskraft möchte ich benachrichtigt werden, wenn eine Pflichtschulung in meinem Team überfällig ist, damit ich rechtzeitig nachsteuern kann.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqcompliance
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Eskalationsstufe 1 „3 Tage nach Fälligkeit an Führungskraft“ When eine zugeordnete Mitarbeitende überfällig ist Then erhält die Führungskraft eine gesammelte Benachrichtigung mit Name und Schulung aller betroffenen Personen.
  - AK2: Given Eskalationsstufe 2 „14 Tage nach Fälligkeit an Bildungsmanagement“ When die Schulung weiterhin offen ist Then wird die konfigurierte Rolle benachrichtigt.
  - AK3: Given für eine Person ist keine Führungskraft hinterlegt When die Eskalation fällig ist Then geht sie an die konfigurierte Ersatzrolle und der Fall erscheint im Bericht „Eskalation ohne Empfänger“.
- **Hinweise:** Zuordnung zur Führungskraft wie in US-E10-003. Aktivierung im Unternehmenskontext nur nach US-E19-015. Anforderungen: R-PROD-09, R-DS-01.

### US-E11-006: Team-Compliance-Status
- **Persona:** P05
- **Story:** Als Führungskraft möchte ich den Pflichtschulungsstatus meines Teams in einer Ansicht sehen und Erinnerungen auslösen, damit ich mit einem Blick handlungsfähig bin.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqcompliance
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Team mit 8 Personen und 3 Pflichtschulungen When die Führungskraft die Team-Sicht öffnet Then sieht sie eine Matrix Person mal Schulung mit Status als Text und Symbol (offen, in Bearbeitung, abgeschlossen, überfällig) und die Gesamtquote des Teams.
  - AK2: Given mindestens eine Person ist überfällig When die Führungskraft „Erinnern“ auswählt Then wird nur an überfällige und bald fällige Personen eine Erinnerung versendet und die Aktion protokolliert.
  - AK3: Given die Führungskraft meldet sich an When sie die Team-Sicht aufruft Then ist diese in höchstens 1 Klick vom Dashboard erreichbar.
  - AK4: Given die Matrix ist geladen When sie mit NVDA und Firefox im Tabellenmodus gelesen wird Then ist sie als Datentabelle mit Spaltenköpfen für die Schulungen und Zeilenköpfen für die Personen ausgezeichnet, jede Zelle wird als Person, Schulung und Status angesagt, und axe-core meldet 0 Verstöße der Stufen serious und critical.
  - AK5: Given eine Person ist der Führungskraft nicht zugeordnet When die Führungskraft deren Nutzer-ID in die URL der Matrix oder in den Web-Service-Aufruf der Aktion Erinnern einsetzt Then werden keine Daten dieser Person geliefert, es wird keine Erinnerung versendet und ein Ereignis Zugriff verweigert wird protokolliert.
  - AK6: Given eine angemeldete Person ohne Führungsrolle When sie die URL der Team-Compliance-Sicht direkt aufruft Then erhält sie eine Berechtigungsmeldung ohne PHP-Fehler und sieht keine Personendaten.
  - AK7: Given das Feature-Flag der Team-Compliance-Sicht ist aus When eine Führungskraft das Dashboard öffnet Then fehlt der Eintrag ohne Fehler und ohne Leerraum, und ein direkter Aufruf der URL zeigt einen Hinweis statt der Matrix.
- **Hinweise:** Teilt Zuordnungslogik und Statuswerte mit US-E10-003; Zuordnung über Profilfeld Vorgesetzte(r) oder Rollenzuweisung im Nutzerkontext. Aktivierung im Unternehmenskontext nur nach US-E19-015. Anforderungen: R-A11Y-02, R-SEC-01, R-DS-01.

### US-E11-007: Gültigkeitsdatum auf Pflichtschulungszertifikaten
- **Persona:** P01
- **Story:** Als Lernende möchte ich nach Abschluss einer Pflichtschulung ein Zertifikat mit Gültigkeitsdatum erhalten und herunterladen, damit ich die Teilnahme nachweisen kann.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqpdfua
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Pflichtschulung mit Wiederholungszyklus nach US-E11-003 When das Zertifikat nach US-E08-002 ausgestellt wird Then enthält es zusätzlich das Gültig-bis-Datum.
  - AK2: Given ein Prüfcode einer Pflichtschulung When er auf der Prüfseite aus US-E08-002 eingegeben wird Then zeigt sie zusätzlich das Gültig-bis-Datum und den Status gültig oder abgelaufen.
  - AK3: Given das Zertifikat-PDF When es mit einem PDF/UA-Prüfwerkzeug geprüft wird Then ist es getaggt und enthält eine Dokumentsprache.
- **Hinweise:** Optional zusätzlich Open Badges 3.0 (E08). Zertifikat, Prüfcode und öffentliche Prüfseite werden einmalig in US-E08-002 definiert und hier nur um die Gültigkeit erweitert. Rezertifizierungslogik einmalig in US-E11-003, wiederverwendet in US-E07-010. Anforderungen: R-PROD-09, R-A11Y-01.

### US-E11-008: Compliance-Matrix für das Bildungsmanagement
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich eine Compliance-Quote je Schulung und Organisationseinheit mit Stichtag sehen, damit ich Handlungsbedarf priorisieren kann.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqcompliance
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given 5 Pflichtschulungen und 4 Abteilungen When der Bericht zum Stichtag 31.12. erstellt wird Then zeigt er je Zelle Anteil gültiger Nachweise in Prozent und Anzahl überfälliger Personen.
  - AK2: Given eine Abteilung unter der Mindestgruppengröße When der Bericht erstellt wird Then gilt die Unterdrückung aus US-E10-004.
  - AK3: Given der Bericht When er exportiert wird Then enthält der Export Stichtag, Erstellungszeitpunkt und Ersteller.
- **Hinweise:** Anforderungen: R-PROD-09, R-DS-01.

### US-E11-009: Befreiungen und Ausnahmen
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Personen mit Begründung und Befristung von einer Pflichtschulung befreien, damit Sonderfälle (z. B. Elternzeit, gleichwertige Qualifikation) die Quote nicht verfälschen.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqcompliance
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Befreiung bis 30.06. mit Begründungskategorie When sie gespeichert wird Then erhält die Person bis dahin keine Erinnerungen und Eskalationen und erscheint im Bericht als „befreit“.
  - AK2: Given das Befreiungsende ist erreicht When der Cron-Lauf erfolgt Then wird die Zuweisung mit neuer Frist reaktiviert.
  - AK3: Given eine Befreiung ohne Begründung When gespeichert werden soll Then wird das Speichern mit Pflichtfeld-Hinweis verhindert.
- **Hinweise:** Anforderungen: R-PROD-09.

### US-E11-010: Externe Nachweise erfassen
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Präsenz- oder Fremdschulungen mit Beleg als Nachweis erfassen, damit alle Pflichtschulungen an einem Ort nachgewiesen sind.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqcompliance
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Pflichtschulung „Erste Hilfe“ When die Bildungsmanagerin einen externen Nachweis mit Datum, Anbieter und PDF-Beleg erfasst Then gilt die Schulung für die Person als erfüllt und der Zyklus beginnt ab dem erfassten Datum.
  - AK2: Given eine CSV-Datei mit 50 Nachweisen When sie importiert wird Then werden gültige Zeilen übernommen und fehlerhafte Zeilen mit Zeilennummer und Grund gemeldet.
  - AK3: Given ein externer Nachweis When er angezeigt wird Then ist er als „extern erfasst“ mit erfassender Person gekennzeichnet.
- **Hinweise:** Anforderungen: R-PROD-09.

### US-E11-011: Vorlagen für typische Pflichtschulungen
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Pflichtschulungen aus Vorlagen mit voreingestellten Zyklen, Fristen und Erinnerungen anlegen (z. B. Datenschutz, Arbeitsschutz, Informationssicherheit), damit die Einrichtung in unter 10 Minuten gelingt.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqcompliance
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Vorlage „Datenschutz jährlich“ When sie angewendet wird Then sind Zyklus 12 Monate, Frist 30 Tage und Erinnerungen 14/7/1 Tage vorbelegt und vor dem Speichern änderbar.
  - AK2: Given eine eigene Konfiguration When sie als Vorlage gespeichert wird Then steht sie im selben Mandanten zur Wiederverwendung bereit.
- **Hinweise:** Vorlagen enthalten Konfiguration, keine rechtsverbindlichen Lerninhalte. Anforderungen: R-UX-01, R-PROD-09.

### US-E11-012: Fortbildungspunkte mit Pflichtsoll je Zeitraum
- **Persona:** P01
- **Story:** Als Mitglied eines Verbands oder einer Kammer möchte ich meine Fortbildungspunkte aus Kursen und externen Veranstaltungen gegen mein Pflichtsoll im laufenden Zeitraum sehen, damit ich meine Fortbildungspflicht rechtzeitig erfülle und nachweisen kann.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqpdfua
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs hat 8 Fortbildungspunkte hinterlegt When die Lernende ihn abschließt Then werden die Punkte ihrem Konto mit Datum und Kurs gutgeschrieben.
  - AK2: Given ein Pflichtsoll von 50 Punkten in 5 Jahren When die Lernende ihr Punktekonto öffnet Then sieht sie erreichte Punkte, Restsoll und Ende des Zeitraums.
  - AK3: Given ein externer Nachweis wird nach US-E11-010 erfasst When er Punkte enthält Then werden diese nach Bestätigung durch das Bildungsmanagement gutgeschrieben.
  - AK4: Given das Punktekonto When die Lernende "Nachweis erzeugen" wählt Then erhält sie ein barrierefreies PDF (PDF/UA) mit allen Punkten des Zeitraums und Prüfcode.
- **Hinweise:** Punkte als Kurs-Metadatum (US-E28-005). Starter-Site Verband und Gesundheitsakademie (US-E12-008). Bezug US-E07-010. Anforderungen: R-PROD-09.

### US-E11-013: Pflichtschulungsereignisse als xAPI-Statements
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Zuweisung, Abschluss, Überfälligkeit und Ablauf von Pflichtschulungen als xAPI-Statements im angebundenen Learning Record Store erhalten, damit ich den Compliance-Status gemeinsam mit Daten aus anderen Systemen auswerten kann.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqcompliance, local_ltqxapi, logstore_xapi
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein konfiguriertes LRS nach US-E28-007 und das aktivierte Profil `ltq-compliance` When eine Zuweisung entsteht, abgeschlossen, überfällig oder abgelaufen ist Then sendet die Brücke spätestens 5 Minuten später ein gültiges xAPI-1.0.3-Statement mit dem Verb `assigned`, `completed`, `overdue` bzw. `expired`, der Regel (`idnumber`) als Objekt und dem Kurs als Kontextaktivität.
  - AK2: Given das Profil `ltq-compliance` When es ausgeliefert wird Then liegt seine Profilbeschreibung als JSON-LD mit Version nach SemVer im Schema-Register und jedes Compliance-Statement verweist im Kontext auf diese Profilversion.
  - AK3: Given Pseudonym und Feldfilter nach US-E28-007 AK2 und US-E28-004 When Compliance-Statements erzeugt werden Then gelten sie unverändert; Befreiungen (US-E11-009), Fristverlängerungen, Erinnerungen, Eskalationen und Team-Sicht erzeugen keine Statements.
  - AK4: Given das Profil ist nicht aktiviert (Standard) When Compliance-Ereignisse eintreten Then werden keine Compliance-Statements erzeugt.
- **Hinweise:** Quelle sind die Ereignisse `assignment_created`, `assignment_completed`, `assignment_overdue` und `assignment_expired` von `local_ltqcompliance`. Voraussetzung ist ein Registrierungsweg für externe Transformer in `logstore_xapi` (Upstream-Vorschlag OP-5.DA-05); ohne ihn wartet die Story, ein Fork ist ausgeschlossen (ADR-0010). IRIs unter der Basis-URI nach OP-5.DA-02. Pflichtnachweise, keine Verhaltensdaten (ADR-0007). Entschieden in OP-5.DA-06. Anforderungen: R-OS-03, R-KI-10, R-DS-01, R-PROD-09.

## E25: Audit und Nachweise

Epic-Ziel: Auditorinnen erstellen prüffähige Berichte zu Schulungen, Datenschutz, Barrierefreiheit, KI-Nutzung und Konfigurationsänderungen selbstständig und ohne IT-Unterstützung. Nachweise sind manipulationsgeschützt, datiert und exportierbar.

### US-E25-001: Prüferrolle mit befristetem Lesezugriff
- **Persona:** P09
- **Story:** Als Auditorin möchte ich eine befristete, rein lesende Prüferrolle erhalten, damit ich Nachweise selbstständig einsehen kann, ohne Daten zu verändern.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqaudit
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Instanz-Admin weist die Rolle „Prüferin“ mit Ablaufdatum zu When die Auditorin sich anmeldet Then sieht sie die Audit-Zentrale und kann keine Einstellung, Bewertung oder Nutzerdaten ändern.
  - AK2: Given das Ablaufdatum ist erreicht When die Auditorin die Audit-Zentrale aufruft Then wird der Zugriff verweigert.
  - AK3: Given die Prüferrolle When jede Aktion der Auditorin erfolgt Then wird sie mit Zeitpunkt protokolliert.
- **Hinweise:** Rollendefinition über Moodle-Capabilities, keine Sonderrechte am Kern vorbei. Anforderungen: R-SEC-01, R-CC-01.

### US-E25-002: Stichtagsbericht Schulungsnachweise
- **Persona:** P09
- **Story:** Als Auditorin möchte ich zu einem frei wählbaren Stichtag einen Bericht über Pflichtschulungsnachweise abrufen, damit ich die Erfüllung zu einem Prüfzeitpunkt belegen kann.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqaudit
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Nachweisdaten seit 2027 When die Auditorin Stichtag 30.06.2027 wählt Then zeigt der Bericht den Status jeder Zuweisung so, wie er an diesem Tag galt, einschließlich später abgelaufener Nachweise.
  - AK2: Given der Bericht When er erstellt wird Then enthält er Kopfangaben zu Mandant, Stichtag, Erstellungszeit, Erstellerin und Filtern.
  - AK3: Given ein Nachweis wurde nach dem Stichtag geändert When der Stichtagsbericht abgerufen wird Then zeigt er den Stand vor der Änderung und kennzeichnet die spätere Änderung.
  - AK4: Given eine angemeldete Person ohne die Berechtigung zum Abruf von Auditberichten, etwa eine Lehrende When sie die Adresse des Stichtagsberichts oder seines Exports direkt aufruft Then erhält sie eine Berechtigungsmeldung, und weder Bericht noch Export enthalten Daten.
  - AK5: Given die Historisierung der Nachweisdaten begann am 01.03.2027 When die Auditorin einen Stichtag vor diesem Datum oder nach dem heutigen Datum wählt Then wird kein Bericht erzeugt, und die Meldung nennt den frühesten und den spätesten zulässigen Stichtag.
- **Hinweise:** Setzt historisierte Statusdaten aus E11 voraus. Anforderungen: R-SEC-01, R-DS-01.

### US-E25-003: Änderungsprotokoll der Konfiguration
- **Persona:** P09
- **Story:** Als Auditorin möchte ich alle Änderungen an Einstellungen, Feature-Flags, Rollen und Plugins mit altem und neuem Wert nachvollziehen, damit ich Kontrollwirksamkeit prüfen kann.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqaudit
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Admin ändert ein Feature-Flag in der Steuerkonsole When die Auditorin das Änderungsprotokoll öffnet Then sieht sie Zeitpunkt, Person, Einstellung, alten Wert und neuen Wert.
  - AK2: Given eine Capability einer Rolle wird geändert oder ein Plugin installiert oder deinstalliert When das Protokoll gefiltert wird Then ist der Eintrag unter der jeweiligen Kategorie auffindbar.
  - AK3: Given Einstellungen mit Passwörtern oder Schlüsseln When sie geändert werden Then protokolliert das System nur „geändert“ ohne Klartextwerte.
- **Hinweise:** Nutzt config_log und Ereignisse des Kerns, ergänzt um Steuerkonsole und Rollen. Anforderungen: R-PROD-07, R-SEC-01.

### US-E25-004: Datenschutznachweise
- **Persona:** P09
- **Story:** Als Datenschutzauditorin möchte ich Betroffenenanfragen, Löschungen, Richtlinienversionen und Zustimmungen gebündelt auswerten, damit ich die Einhaltung der DSGVO prüfen kann.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqaudit
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Datenschutzanfragen im Moodle-Datenschutzwerkzeug When die Auditorin den Bericht öffnet Then sieht sie je Anfrage Typ, Eingang, Erledigung und Bearbeitungsdauer in Tagen und Anfragen über 30 Tagen sind markiert.
  - AK2: Given mehrere Versionen einer Richtlinie When der Bericht erstellt wird Then zeigt er je Version Gültigkeitszeitraum und Anzahl der Zustimmungen.
  - AK3: Given alle installierten Plugins When der Bericht „Privacy-Provider“ abgerufen wird Then listet er jedes Plugin mit Status „Privacy Provider vorhanden“ oder „fehlt“.
- **Hinweise:** Basis tool_dataprivacy, tool_policy, Privacy API. Anforderungen: R-DS-01, R-DOD-03.

### US-E25-005: Barrierefreiheitsnachweis
- **Persona:** P09
- **Story:** Als Auditorin möchte ich die Erklärung zur Barrierefreiheit und die automatisierten Prüfergebnisse je Release abrufen, damit ich die Konformität nach BITV 2.0 und BFSG prüfen kann.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** SaaS
- **Modul:** Release-Nachweise (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Release ist ausgerollt When die Auditorin den Barrierefreiheitsnachweis öffnet Then sieht sie Release-Version, Prüfdatum, Prüfumfang und Ergebnisse der axe-core- und Lighthouse-Läufe.
  - AK2: Given die Erklärung zur Barrierefreiheit When sie abgerufen wird Then enthält sie Stand, bekannte Einschränkungen und Feedback-Mechanismus.
  - AK3: Given eine Feedbackmeldung zu Barrieren When sie eingeht Then ist sie im Nachweis mit Eingang und Bearbeitungsstatus aufgeführt.
- **Hinweise:** Bezug E18, E29. Anforderungen: R-A11Y-04, R-DOD-02.

### US-E25-006: Prüffähiger Export mit Integritätsschutz
- **Persona:** P09
- **Story:** Als Auditorin möchte ich Prüfberichte als PDF und CSV mit Prüfsumme und Zeitstempel exportieren, damit Dritte die Unverändertheit nachvollziehen können.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqaudit
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Prüfbericht When er exportiert wird Then entsteht ein PDF/A-Dokument und eine CSV-Datei sowie eine SHA-256-Prüfsumme je Datei.
  - AK2: Given eine exportierte Datei When ihre Prüfsumme auf der Verifikationsseite eingegeben wird Then bestätigt das System Exportzeitpunkt, Erstellerin und Berichtstyp.
  - AK3: Given eine nachträglich veränderte Datei When ihre Prüfsumme verifiziert wird Then meldet das System „unbekannt“.
- **Hinweise:** Anforderungen: R-DS-03, R-OS-04.

### US-E25-007: KI-Nutzungsbericht
- **Persona:** P09
- **Story:** Als Auditorin möchte ich bei installiertem KI-Paket einen Bericht über alle KI-Nutzungen nach Funktion, Provider, Zeitraum und Rolle abrufen, damit ich Governance-Vorgaben und Transparenzpflichten prüfen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore, local_ltqaudit
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das KI-Paket ist installiert und registriert seine Datenquelle When die Auditorin den Bericht öffnet Then sieht sie je Nutzung Zeitpunkt, Rolle, Funktion, Provider, Modell und Freigabestatus. Personenkennungen erscheinen nur in der Einzelfallansicht. Diese verlangt die Angabe eines Prüfanlasses, der protokolliert wird.
  - AK2: Given der Bericht When er nach Funktion aggregiert wird Then zeigt er Anzahl Anfragen und verbrauchte Kontingente je Mandant. Aggregationen nach Rolle oder Organisationseinheit unterliegen der Mindestgruppengröße aus US-E10-004.
  - AK3: Given das KI-Paket ist nicht installiert oder deinstalliert When die Audit-Zentrale geladen wird Then existiert kein Menüpunkt, keine Kachel und kein leerer Bericht zur KI-Nutzung; die Komponentenliste führt ausschließlich installierte Komponenten.
- **Hinweise:** Bericht und Datenquelle liefert das KI-Paket über den neutralen Erweiterungspunkt US-E28-008; die Audit-Zentrale enthält keinen KI-Code und kennt das KI-Paket nicht (ADR-0004). Bezug US-E26-005. Anforderungen: R-KI-09, R-DS-01.

### US-E25-008: Aufbewahrung und Löschprotokoll für Protokolldaten
- **Persona:** P09
- **Story:** Als Datenschutzauditorin möchte ich Aufbewahrungsfristen für Protokolle je Kategorie festlegen und Löschläufe nachweisen, damit Protokolle nicht länger als erforderlich gespeichert werden.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqaudit
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Aufbewahrung „Standardlog 365 Tage, Audit-Protokoll 3 Jahre“ When der Löschlauf erfolgt Then werden ältere Einträge gelöscht und die Anzahl gelöschter Einträge je Kategorie protokolliert.
  - AK2: Given das Löschprotokoll When die Auditorin es öffnet Then sieht sie Zeitpunkt, Kategorie, Fristregel und Anzahl, ohne Inhalte der gelöschten Einträge.
- **Hinweise:** Anforderungen: R-DS-01, R-DS-03.

### US-E25-009: Betriebsnachweise der SaaS-Plattform
- **Persona:** P09
- **Story:** Als Auditorin möchte ich Nachweise zu Rechenzentrumsstandort, Backups, Wiederherstellungstests, Updates und Verfügbarkeit meines Mandanten abrufen, damit ich Auftragsverarbeitung und technische Maßnahmen prüfen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** Betriebsnachweise (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein SaaS-Mandant When die Auditorin den Betriebsnachweis für ein Quartal abruft Then enthält er Standort (Land, Rechenzentrum), Backup-Läufe mit Erfolg, letzten Wiederherstellungstest und Verfügbarkeit in Prozent.
  - AK2: Given eine Update-Welle When sie abgeschlossen ist Then erscheint sie mit Version, Zeitfenster und Ergebnis im Nachweis.
  - AK3: Given Unterauftragsverarbeiter When der Nachweis erstellt wird Then listet er alle mit Sitz und Zweck.
- **Hinweise:** Datenquelle E23 Monitoring. Anforderungen: R-DS-03, R-PROD-04.

### US-E25-010: Manipulationsgeschütztes Audit-Protokoll
- **Persona:** P09
- **Story:** Als Auditorin möchte ich, dass Audit-Protokolle verkettet und nur anfügbar gespeichert werden, damit nachträgliche Änderungen erkennbar sind.
- **Priorität:** Could | **Release:** R2 | **Komponente:** SaaS
- **Modul:** Audit-Speicher (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given jeder neue Audit-Eintrag When er gespeichert wird Then enthält er den Hash des Vorgängers.
  - AK2: Given ein Eintrag wird direkt in der Datenbank verändert When die Integritätsprüfung läuft Then meldet sie die erste ungültige Position und benachrichtigt Learnteq Ops.
- **Hinweise:** Anforderungen: R-DS-03, R-SEC-01.

## E26: KI-Paket: Aktivierung, Governance, Provider

Epic-Ziel: Das optionale KI-Paket wird kontrolliert, transparent und rückstandsfrei aktiviert und betrieben. Governance (Provider-Wahl, Datenminimierung, Audit, Limits, DSFA) ist erfüllt, bevor eine einzige KI-Funktion nutzbar ist.

### US-E26-001: Separates Paket, standardmäßig aus
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich, dass KI-Funktionen nur als separates Paket mit eigenem Präfix installiert werden und nach Installation vollständig deaktiviert sind, damit KI eine bewusste Entscheidung bleibt.
- **Priorität:** Must | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Neuinstallation von [PRODUKTNAME] When die Installation abgeschlossen ist Then ist kein Plugin mit dem Präfix des KI-Pakets installiert und keine Moodle-AI-Placement- oder Provider-Instanz aktiviert.
  - AK2: Given das KI-Paket wird nachinstalliert When die Installation abgeschlossen ist Then sind alle KI-Funktionen, Provider und Placements deaktiviert und keine Nutzeroberfläche zeigt KI-Elemente.
  - AK3: Given die Behat-Suite When sie ohne KI-Paket läuft Then sind alle Kernszenarien grün und keine Seite enthält Sparkle-Icons, Chat-Widgets oder Upsell-Hinweise zu KI.
- **Hinweise:** EU AI Act (vorläufig): minimales Risiko, Governance-Funktion ohne eigene KI-Ausgabe. Prüfung in Phase 5. Die KI-Funktionen des Moodle-Kerns bleiben ohne KI-Paket gesperrt (US-E19-014). Anforderungen: R-KI-01, R-KI-02, R-KI-03, R-KI-12.

### US-E26-002: Feingranulare Aktivierung
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich jede KI-Funktion einzeln pro Mandant und optional pro Kategorie, Kurs und Rolle freischalten, damit KI nur dort verfügbar ist, wo sie gewollt ist.
- **Priorität:** Must | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Funktion „Quizfragen-Entwurf“ ist für den Mandanten aktiv und nur für Kategorie „Weiterbildung“ freigegeben When eine Autorin einen Kurs in einer anderen Kategorie bearbeitet Then ist die Funktion dort nicht sichtbar.
  - AK2: Given eine Funktion ist auf Rolle „Kursautorin“ beschränkt When ein Lernender dieselbe Seite öffnet Then sieht er kein Bedienelement der Funktion.
  - AK3: Given eine Freischaltung auf Kursebene When die Lehrende sie im Kurs wieder abschaltet Then verschwinden alle Bedienelemente der Funktion im Kurs nach dem nächsten Seitenaufruf.
- **Hinweise:** Umsetzung über Moodle-Capabilities und Placement-Konfiguration des AI Subsystems. EU AI Act (vorläufig): minimales Risiko, Governance-Funktion. Anforderungen: R-KI-02.

### US-E26-003: Provider-Wahl mit EU-Voreinstellung
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich den Provider je Funktion über das Moodle AI Subsystem frei wählen, mit selbst gehosteten Open-Weight-Modellen in der Learnteq-Cloud als Voreinstellung, damit Daten in Deutschland oder der EU verarbeitet werden.
- **Priorität:** Must | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore, aiprovider_ltqaigateway
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das KI-Paket ist installiert When die Admin die Provider-Liste öffnet Then ist der Learnteq-Provider (Open-Weight, Region DE) als empfohlene Option vorausgewählt, aber nicht aktiv, und weitere Provider des AI Subsystems sind wählbar.
  - AK2: Given ein Provider mit Region außerhalb der EU When die Admin ihn aktivieren will Then muss sie einen Warnhinweis zu Drittlandübermittlung (Art. 44 ff. DSGVO) ausdrücklich bestätigen und die Bestätigung wird protokolliert.
  - AK3: Given eine beliebige KI-Funktion When sie eine Anfrage stellt Then läuft der Aufruf nachweislich über core_ai Actions und ein Code-Scan des Pakets findet keine direkten HTTP-Aufrufe an Modell-Endpunkte.
- **Hinweise:** EU AI Act (vorläufig): minimales Risiko, Konfiguration. Rolle als Betreiber (Art. 26) vs. Anbieter in Phase 5 klären. Anforderungen: R-KI-04, R-DS-03.

### US-E26-004: Datenminimierung und kein Training
- **Persona:** P09
- **Story:** Als Datenschutzauditorin möchte ich, dass jede KI-Anfrage nur die für die Funktion nötigen Daten ohne direkte Personenkennungen enthält und Provider kein Training mit Nutzerdaten durchführen, damit die Verarbeitung DSGVO-konform ist.
- **Priorität:** Must | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore, aiprovider_ltqaigateway
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Anfrage der Funktion „Kursgliederung-Entwurf“ When die Payload erzeugt wird Then enthält sie nur Kurstitel, Lernziele und Abschnittstitel und keine Namen, E-Mail-Adressen oder Nutzer-IDs (Prüfung per Unit-Test gegen definierte Feldliste).
  - AK2: Given ein Provider When er aktiviert werden soll Then ist die Aktivierung nur möglich, wenn im Provider-Datensatz „kein Training mit Kundendaten“ und ein AV-Vertrag als vorhanden bestätigt sind.
  - AK3: Given eine Anfrage When sie abgeschlossen ist Then speichert das KI-Paket Prompt und Antwort nur, wenn die Funktion dies für die menschliche Freigabe benötigt, und löscht sie nach der konfigurierten Frist (Standard 30 Tage).
- **Hinweise:** EU AI Act (vorläufig): minimales Risiko, Schutzmaßnahme. DSGVO Art. 5, 25, 28. Anforderungen: R-KI-09, R-DS-01.

### US-E26-005: Audit-Log jeder KI-Nutzung
- **Persona:** P09
- **Story:** Als Auditorin möchte ich, dass jede KI-Nutzung mit wer, wann, Provider, Modell und Funktion protokolliert wird, damit ich die Nutzung lückenlos prüfen kann.
- **Priorität:** Must | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Autorin nutzt eine KI-Funktion When die Antwort zurückkommt Then existiert genau ein Log-Eintrag mit Nutzer-ID, Zeitpunkt, Mandant, Kontext, Funktion, Provider, Modell, Token-Anzahl und Ergebnisstatus.
  - AK2: Given eine fehlgeschlagene oder wegen Limit abgelehnte Anfrage When sie auftritt Then wird sie ebenfalls mit Status „Fehler“ oder „Limit“ protokolliert.
  - AK3: Given das Audit-Log When das KI-Paket seine Datenquelle registriert Then ist es im KI-Nutzungsbericht (US-E25-007) auswertbar und der Privacy Provider exportiert und löscht die Einträge je Nutzer.
  - AK4: Given das KI-Audit-Log ist als eigene Kategorie in US-E25-008 registriert (Standardfrist 180 Tage, einstellbar von 30 bis 730 Tage) When die Frist abläuft Then werden die Einträge gelöscht und der Löschlauf erscheint im Löschprotokoll nach US-E25-008.
  - AK5: Given Lernende nutzen Funktionen der KI-Lernhilfe (US-E27-005, US-E27-006) When die Nutzung protokolliert wird Then speichert das Log statt der Nutzer-ID ein mandantenspezifisches Pseudonym. Nur die Rolle Datenschutzbeauftragte kann das Pseudonym einer Person zuordnen, und nur nach Angabe eines Anlasses, der protokolliert wird.
- **Hinweise:** Erweitert das Aktionsregister des Moodle AI Subsystems. EU AI Act (vorläufig): minimales Risiko; unterstützt Betreiberpflichten nach Art. 26. Das Log dient ausschließlich Governance, Sicherheit und Abrechnung. Leistungs- oder Verhaltenskontrolle ist ausgeschlossen. Im Unternehmenskontext ist eine Abstimmung mit dem Betriebsrat erforderlich (§ 87 Abs. 1 Nr. 6 BetrVG, vorläufig). Anforderungen: R-KI-09, R-DS-01.

### US-E26-006: Kosten- und Nutzungslimits pro Mandant
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich monatliche Kontingente je Mandant, Funktion und Nutzer festlegen, damit Kosten planbar bleiben.
- **Priorität:** Must | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore, aiprovider_ltqaigateway
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Mandantenkontingent von 100.000 Token pro Monat When 80 % erreicht sind Then erhalten die Admins eine Benachrichtigung.
  - AK2: Given das Kontingent ist ausgeschöpft When ein Nutzer eine KI-Funktion auslöst Then wird keine Anfrage an den Provider gesendet und der Nutzer erhält die Meldung „Kontingent erschöpft“ ohne Kauf- oder Upgrade-Angebot.
  - AK3: Given ein neuer Kalendermonat When der Cron-Lauf erfolgt Then ist das Kontingent zurückgesetzt.
- **Hinweise:** Abrechnung über E22. EU AI Act (vorläufig): minimales Risiko, Governance-Funktion. Anforderungen: R-KI-09.

### US-E26-007: Kennzeichnung KI-generierter Inhalte
- **Persona:** P01
- **Story:** Als Lernende möchte ich KI-generierte oder KI-bearbeitete Inhalte und KI-Interaktionen eindeutig erkennen, damit ich Herkunft und Verlässlichkeit einschätzen kann.
- **Priorität:** Must | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Inhalt wurde mit einer KI-Funktion erzeugt und übernommen When er Lernenden angezeigt wird Then trägt er den sichtbaren und per Screenreader auslesbaren Hinweis „Mit KI erstellt, von [Rolle] geprüft am [Datum]“.
  - AK2: Given ein KI-generierter Text When er gespeichert wird Then wird die Kennzeichnung als maschinenlesbares Metadatum am Inhalt abgelegt.
  - AK3: Given eine Autorin entfernt den übernommenen KI-Text vollständig When der Inhalt gespeichert wird Then entfällt die Kennzeichnung.
- **Hinweise:** EU AI Act (vorläufig): Umsetzung der Transparenzpflicht Art. 50. Kennzeichnungs-Metadatum über US-E28-005. Wortlaut der Kennzeichnung rechtlich zu prüfen (OP-5.K05). Anforderungen: R-KI-06.

### US-E26-008: Menschliche Freigabe bei Personenauswirkung
- **Persona:** P02
- **Story:** Als Lehrender möchte ich, dass jede KI-Ausgabe mit Auswirkung auf Personen erst nach meiner ausdrücklichen Prüfung und Freigabe wirksam wird, damit die Entscheidung bei mir bleibt.
- **Priorität:** Must | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine KI-Funktion erzeugt einen Feedback-Entwurf When der Entwurf erscheint Then ist er editierbar, als KI-Entwurf markiert und für Lernende erst nach Klick auf „Prüfen und freigeben“ sichtbar.
  - AK2: Given ein Entwurf wurde nicht freigegeben When 30 Tage vergehen Then wird er verworfen, ohne an Lernende zu gelangen.
  - AK3: Given eine Freigabe When sie erfolgt Then protokolliert das Audit-Log freigebende Person, Zeitpunkt und ob der Text verändert wurde.
- **Hinweise:** EU AI Act (vorläufig): minimales Risiko, Schutzmaßnahme; Grundlage dafür, dass E27-Funktionen vorbereitend bleiben (Art. 6 Abs. 3). Anforderungen: R-KI-07.

### US-E26-009: Rückstandsfreie Abschaltung und Deinstallation
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich das KI-Paket abschalten oder deinstallieren können, ohne dass Schaltflächen, Platzhalter, Einstellungen oder Daten zurückbleiben, damit die Plattform wieder exakt dem Zustand ohne KI entspricht.
- **Priorität:** Must | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das KI-Paket ist deinstalliert When die Behat-Suite „ohne KI“ läuft Then sind alle Szenarien grün und auf keiner Seite existieren Elemente mit KI-CSS-Klassen, Sparkle-Icons, leere Container oder KI-Menüeinträge.
  - AK2: Given die Deinstallation ist abgeschlossen When die Datenbank geprüft wird Then existieren keine Tabellen, config_plugins-Einträge, Capabilities, Aufgaben oder Dateien mit dem Paketpräfix.
  - AK3: Given vor der Deinstallation wird das Audit-Log benötigt When die Admin deinstallieren will Then bietet das System einen Export des KI-Audit-Logs an, bevor Daten gelöscht werden.
  - AK4: Given übernommene KI-Inhalte in Kursen When das Paket deinstalliert wird Then bleiben die Inhalte als normale, bearbeitbare Texte erhalten und das Kennzeichnungs-Metadatum bleibt als neutrales Feld bestehen.
- **Hinweise:** EU AI Act (vorläufig): minimales Risiko, Governance-Funktion. CI-Doppellauf ohne und mit KI-Paket laut 00-zusammenfassung.md. Anforderungen: R-KI-05, R-KI-12, R-CC-03.

### US-E26-010: DSFA-Vorlage und Verarbeitungsverzeichnis
- **Persona:** P09
- **Story:** Als Datenschutzauditorin möchte ich eine vorausgefüllte DSFA-Vorlage und einen Baustein für das Verarbeitungsverzeichnis je aktivierter KI-Funktion erhalten, damit ich die Datenschutzprüfung vor Aktivierung effizient durchführen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die aktiven Funktionen und Provider When die Auditorin „DSFA-Vorlage erzeugen“ wählt Then erhält sie ein bearbeitbares Dokument (ODT und DOCX) mit Funktionen, Datenkategorien, Provider, Standort, Speicherfristen und Schutzmaßnahmen.
  - AK2: Given eine Funktion wird neu aktiviert When die DSFA-Vorlage zuletzt vor dieser Aktivierung erzeugt wurde Then wird die Admin auf die veraltete Vorlage hingewiesen.
  - AK3: Given der Mandant verlangt eine DSFA-Bestätigung vor Aktivierung When keine Bestätigung hinterlegt ist Then lässt sich keine Funktion aktivieren.
- **Hinweise:** EU AI Act (vorläufig): minimales Risiko, Governance. DSGVO Art. 30, 35. Texte der Vorlage juristisch in Phase 5 prüfen. Anforderungen: R-KI-09, R-KI-08.

### US-E26-011: Nutzerbezogener Hinweis und Verzicht
- **Persona:** P01
- **Story:** Als Lernende möchte ich vor der ersten Nutzung einer KI-Funktion über Zweck, Provider und Datenverarbeitung informiert werden und KI-Funktionen für mich abwählen können, damit ich selbst entscheide.
- **Priorität:** Should | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende nutzt erstmals eine für sie freigegebene KI-Funktion When sie die Funktion öffnet Then wird der Hinweis des AI Subsystems mit Provider und Verarbeitungsort angezeigt und muss bestätigt werden.
  - AK2: Given die Lernende wählt in ihren Einstellungen „KI-Funktionen für mich ausblenden“ When sie eine Kursseite öffnet Then sieht sie keine KI-Bedienelemente und erleidet keinen Funktionsverlust bei Kernaufgaben.
- **Hinweise:** EU AI Act (vorläufig): Transparenzpflicht Art. 50 Abs. 1. Nutzt die AI-Richtlinienbestätigung des Kerns. Information Betroffener, deren Inhalte von KI-Funktionen anderer Personen verarbeitet werden, siehe US-E27-007/AK3 und US-E27-008/AK5; die Textbausteine für die Datenschutzerklärung liefert die DSFA-Vorlage (R-KI-09). Anforderungen: R-KI-09, R-DS-01.

### US-E26-012: Nachweis KI-Kompetenz der Nutzenden
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich KI-Funktionen für Rollen erst freigeben, wenn ein Kurs zur KI-Kompetenz abgeschlossen ist, damit die Organisation ihre Pflicht zur KI-Kompetenz belegen kann.
- **Priorität:** Could | **Release:** R3 | **Komponente:** KI-Paket
- **Modul:** local_ltqaicore
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Bedingung „Kurs KI-Kompetenz abgeschlossen“ für die Rolle Lehrende When ein Lehrender ohne Abschluss eine KI-Funktion öffnen will Then sieht er stattdessen den Hinweis auf den Kurs.
  - AK2: Given der Abschluss liegt vor When der Lehrende die Seite neu lädt Then ist die Funktion verfügbar und der Nachweis im KI-Nutzungsbericht sichtbar.
- **Hinweise:** EU AI Act (vorläufig): minimales Risiko; unterstützt Art. 4 (KI-Kompetenz). Nutzt Pflichtschulungen aus E11. Anforderungen: R-KI-02.

## E27: KI-Funktionen für Autoren, Lehrende, Lernende

Epic-Ziel: Optionale KI-Funktionen entlasten Autorinnen, Lehrende und Lernende bei vorbereitenden Aufgaben; jede Ausgabe ist gekennzeichnet, editierbar und wird von Menschen verantwortet. Funktionen, die nach EU AI Act hochriskant oder verboten wären, werden ausdrücklich nicht umgesetzt.

### US-E27-001: Entwurf einer Kursgliederung
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich aus Titel, Zielgruppe und Lernzielen einen Gliederungsentwurf erhalten, damit ich schneller zu einer ersten Kursstruktur komme.
- **Priorität:** Should | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** aiplacement_ltqaiauthor
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Funktion ist für die Autorin freigegeben When sie Titel und 3 Lernziele eingibt und „Entwurf erzeugen“ wählt Then erscheint ein Vorschlag mit Abschnittstiteln und Kurzbeschreibungen in einer als KI-Entwurf markierten Vorschau.
  - AK2: Given der Entwurf When die Autorin ihn bearbeitet und übernimmt Then werden Abschnitte angelegt und mit Kennzeichnung nach US-E26-007 versehen; ohne Übernahme wird nichts angelegt.
  - AK3: Given das KI-Paket ist deinstalliert When die Autorin den Kurseditor öffnet Then gibt es keine Schaltfläche, kein Icon und keinen leeren Bereich für den Gliederungsentwurf.
- **Hinweise:** EU AI Act (vorläufig): Transparenzpflicht Art. 50 (KI-generierte Inhalte), sonst minimales Risiko. Erweiterungspunkt US-E28-009. Anforderungen: R-KI-06, R-KI-05.

### US-E27-002: Entwurf von Quizfragen aus Kursmaterial
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich aus einem ausgewählten Textabschnitt Entwürfe für Quizfragen erzeugen, damit ich die Fragensammlung schneller aufbaue.
- **Priorität:** Should | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** aiplacement_ltqaiauthor
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Textabschnitt mit mindestens 200 Wörtern When die Autorin 5 Multiple-Choice-Entwürfe anfordert Then werden 5 Fragen im Status „Entwurf“ in der Fragensammlung angelegt und als KI-Entwurf markiert.
  - AK2: Given Fragen im Status „Entwurf“ When ein Test erstellt wird Then sind sie erst nach Statuswechsel auf „bereit“ durch einen Menschen in Tests verwendbar.
  - AK3: Given die Funktion When sie eine Anfrage sendet Then enthält die Payload nur den ausgewählten Text, keine Nutzer- oder Bewertungsdaten.
- **Hinweise:** EU AI Act (vorläufig): Transparenzpflicht Art. 50, minimales Risiko, da Fragenerstellung keine Bewertung von Lernergebnissen ist. Bewertung bleibt beim Menschen. Anforderungen: R-KI-06, R-KI-07, R-KI-09.

### US-E27-003: Vorschlag für Alternativtexte
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich für hochgeladene Bilder einen Alternativtext-Vorschlag erhalten, damit Kurse schneller barrierefrei werden.
- **Priorität:** Should | **Release:** R3 | **Komponente:** KI-Paket
- **Modul:** tiny_ltqaiassist
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Funktion ist aktiv When die Autorin im Editor ein Bild einfügt und „Alt-Text vorschlagen“ wählt Then wird ein Vorschlag mit höchstens 150 Zeichen ins Feld geschrieben und als Vorschlag markiert.
  - AK2: Given ein Vorschlag When die Autorin speichert, ohne das Feld bestätigt zu haben Then verhindert ein Hinweis das Speichern, bis sie den Text bestätigt, ändert oder das Bild als dekorativ markiert.
  - AK3: Given das KI-Paket ist deinstalliert When ein Bild eingefügt wird Then zeigt der Bilddialog nur die Standardfelder des Editors.
- **Hinweise:** EU AI Act (vorläufig): minimales Risiko. Umsetzung über tiny_ltqaiassist statt über das gesperrte Kern-Placement aiplacement_editor (ADR-0017). Blockiert bis zu einer Kern-Action mit Bildeingabe; abhängig von Upstream-Vorschlag describe_image (OP-5.K08). Bezug E18. Anforderungen: R-KI-06, R-A11Y-03.

### US-E27-004: Text vereinfachen und in Leichte Sprache übertragen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich markierte Texte in einfachere Sprache oder eine andere Sprache übertragen lassen, damit ich Inhalte für heterogene Zielgruppen bereitstellen kann.
- **Priorität:** Could | **Release:** R3 | **Komponente:** KI-Paket
- **Modul:** aiplacement_ltqaiauthor, tiny_ltqaiassist
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein markierter Absatz When die Autorin „Einfache Sprache“ wählt Then erscheint der Vorschlag neben dem Original und ersetzt es erst nach Bestätigung.
  - AK2: Given ein übernommener Text When er Lernenden angezeigt wird Then trägt er die Kennzeichnung nach US-E26-007.
- **Hinweise:** EU AI Act (vorläufig): Transparenzpflicht Art. 50. Zertifizierte Leichte Sprache erfordert menschliche Prüfung; Funktion liefert nur Entwurf. Anforderungen: R-KI-06.

### US-E27-005: Zusammenfassung von Lernmaterial für Lernende
- **Persona:** P01
- **Story:** Als Lernende möchte ich mir eine Zusammenfassung eines Lernmaterials anzeigen lassen, damit ich vor einer Prüfung schneller wiederholen kann.
- **Priorität:** Could | **Release:** R2 | **Komponente:** KI-Paket
- **Modul:** aiplacement_ltqailearn
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Funktion ist im Kurs für Lernende freigegeben When die Lernende auf einer Textseite „Zusammenfassen“ wählt Then erscheint die Zusammenfassung in einem als KI-generiert gekennzeichneten Bereich mit dem Hinweis, dass sie Fehler enthalten kann.
  - AK2: Given die Funktion ist im Kurs nicht freigegeben When die Lernende dieselbe Seite öffnet Then ist kein Bedienelement und kein leerer Bereich sichtbar.
  - AK3: Given die Zusammenfassung When sie erzeugt wurde Then wird sie nicht dauerhaft gespeichert und nicht an Lehrende gemeldet.
- **Hinweise:** EU AI Act (vorläufig): Transparenzpflicht Art. 50, minimales Risiko. Umsetzung über das eigene Placement aiplacement_ltqailearn (technisches Dienstkonto statt echter Nutzer-ID) statt über das Kern-Placement aiplacement_courseassist, das nach ADR-0006 und ADR-0017 auch mit KI-Paket gesperrt bleibt (OP-5.K07). Anforderungen: R-KI-06, R-KI-02.

### US-E27-006: Kursbezogener Lernbegleiter
- **Persona:** P01
- **Story:** Als Lernende möchte ich Fragen zum Kursmaterial in einem Dialog stellen, der nur auf freigegebenen Kursinhalten antwortet, damit ich auch außerhalb der Sprechzeiten Unterstützung erhalte.
- **Priorität:** Could | **Release:** R3 | **Komponente:** KI-Paket
- **Modul:** aiplacement_ltqailearn
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Lernbegleiter ist im Kurs freigegeben When die Lernende ihn öffnet Then wird vor der ersten Eingabe angezeigt, dass sie mit einem KI-System interagiert.
  - AK2: Given eine Frage When die Antwort erzeugt wird Then nennt sie die Kursressourcen, auf die sie sich stützt, mit Link.
  - AK3: Given der Dialog When er beendet wird Then werden Gesprächsinhalte nicht für Bewertung, Profilbildung oder Lehrendenberichte verwendet und nach der konfigurierten Frist gelöscht.
  - AK4: Given das KI-Paket ist deinstalliert When eine Kursseite geladen wird Then existiert kein Chat-Symbol, kein schwebender Knopf und kein leerer Container.
- **Hinweise:** EU AI Act (vorläufig): Transparenzpflicht Art. 50 Abs. 1 (Interaktion mit KI). Keine Lernpfadsteuerung, siehe US-E27-012. Anforderungen: R-KI-06, R-KI-09, R-KI-05.

### US-E27-007: Zusammenfassung von Forendiskussionen für Lehrende
- **Persona:** P02
- **Story:** Als Lehrender möchte ich eine thematische Zusammenfassung langer Forendiskussionen erhalten, damit ich offene Fragen schneller erkenne.
- **Priorität:** Could | **Release:** R3 | **Komponente:** KI-Paket
- **Modul:** aiplacement_ltqaiteach
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Forum mit mehr als 30 Beiträgen When der Lehrende „Diskussion zusammenfassen“ wählt Then erhält er eine Liste von Themen und offenen Fragen ohne Nennung oder Bewertung einzelner Personen.
  - AK2: Given die Anfrage When die Payload erzeugt wird Then sind Autorennamen entfernt.
  - AK3: Given die Funktion ist in einem Forum freigegeben When eine Lernende das Forum öffnet Then sieht sie einen Hinweis auf die mögliche KI-Zusammenfassung mit Provider, Verarbeitungsort und Link zur Datenschutzerklärung.
  - AK4: Given ein Beitragstext enthält den Vor- oder Nachnamen oder die E-Mail-Adresse eines eingeschriebenen Kursmitglieds When die Payload erzeugt wird Then sind diese Angaben durch einen neutralen Platzhalter ersetzt (Unit-Test mit Testbeiträgen).
- **Hinweise:** EU AI Act (vorläufig): minimales Risiko, da keine Bewertung von Personen. Keine Verhaltensanalyse. Anforderungen: R-KI-09, R-DS-01.

### US-E27-008: Feedback-Entwurf für Lehrende
- **Persona:** P02
- **Story:** Als Lehrender möchte ich zu einer Abgabe einen Entwurf für textuelles Feedback auf Basis meiner Bewertungskriterien erhalten, den ich bearbeite und selbst freigebe, damit ich schneller ausführliches Feedback geben kann.
- **Priorität:** Could | **Release:** R3 | **Komponente:** KI-Paket
- **Modul:** aiplacement_ltqaiteach
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Abgabe und ein Bewertungsraster When der Lehrende „Feedback-Entwurf“ wählt Then erscheint ein editierbarer, als KI-Entwurf markierter Text ohne Note, Punktzahl oder Bestanden-Vorschlag.
  - AK2: Given der Entwurf When der Lehrende ihn nicht freigibt Then ist er für die Lernende nicht sichtbar (US-E26-008).
  - AK3: Given das Bewertungsformular When der Entwurf eingefügt wird Then bleiben Noten- und Punktfelder unverändert leer bzw. auf dem vom Lehrenden gesetzten Wert.
  - AK4: Given eine Abgabe When die Payload erzeugt wird Then enthält sie nur den Abgabetext und die Kriterien des Bewertungsrasters; Name, E-Mail, Nutzer-ID, Matrikelnummer, Dateinamen und Dateimetadaten sind nicht enthalten (Unit-Test gegen definierte Feldliste wie US-E26-004/AK1).
  - AK5: Given die Funktion ist in einem Kurs freigegeben When eine Lernende die Aufgabe öffnet Then sieht sie einen Hinweis, dass ihre Abgabe zur Erstellung von Feedback-Entwürfen an den konfigurierten Provider mit Angabe des Verarbeitungsorts übermittelt werden kann, und einen Link zur Datenschutzerklärung.
- **Hinweise:** EU AI Act (vorläufig): Grenzfall Anhang III Nr. 3 lit. b; geplant als vorbereitende Aufgabe nach Art. 6 Abs. 3 ohne Einfluss auf die Note, zusätzlich Transparenzpflicht Art. 50. Die Ausnahme nach Art. 6 Abs. 3 entfällt, sobald die Funktion Profiling natürlicher Personen vornimmt; die Payload darf daher keine Daten früherer Abgaben oder Bewertungen derselben Person enthalten. Vor Umsetzung zwingend in Phase 5 prüfen; bei Einstufung Hochrisiko wird die Story Won't. Anforderungen: R-KI-08, R-KI-09, R-DS-01.

### US-E27-009: Automatische Benotung
- **Persona:** P02
- **Story:** Als Lehrender möchte ich Abgaben automatisch durch KI benoten lassen, damit ich Zeit spare.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** KI-Paket
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das KI-Paket ist installiert When ein Code-Review oder Behat-Test die Bewertungsformulare prüft Then schreibt keine KI-Funktion Werte in Noten-, Punkt- oder Bestanden-Felder.
  - AK2: Given eine KI-Funktion When sie eine Ausgabe liefert Then enthält die Ausgabe keine Note und keinen Notenvorschlag.
- **Hinweise:** EU AI Act (vorläufig): Hochrisiko Anhang III Nr. 3 lit. b (Bewertung von Lernergebnissen). Widerspricht dem Grundsatz „Mensch entscheidet“. Nicht umgesetzt.

### US-E27-010: KI-gestützte Prüfungsaufsicht
- **Persona:** P02
- **Story:** Als Lehrender möchte ich Online-Prüfungen per Kamera- und Bildschirmanalyse automatisch auf Täuschungsversuche überwachen lassen, damit ich Prüfungen ohne Aufsicht durchführen kann.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** KI-Paket
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das KI-Paket When seine Funktionsliste ausgelesen wird Then existiert keine Funktion mit Zugriff auf Kamera, Mikrofon, Bildschirmaufnahme oder Prüfungsereignisse zur Verhaltensbewertung.
  - AK2: Given ein Test im Moodle-Quiz When er durchgeführt wird Then sendet das KI-Paket keine Daten des Testversuchs an einen Provider.
- **Hinweise:** EU AI Act (vorläufig): Hochrisiko Anhang III Nr. 3 lit. d (Überwachung verbotenen Verhaltens bei Prüfungen); bei biometrischer Auswertung zusätzlich Nähe zu verbotenen Praktiken. Nicht umgesetzt.

### US-E27-011: Emotions- und Aufmerksamkeitserkennung
- **Persona:** P02
- **Story:** Als Lehrender möchte ich Emotionen, Aufmerksamkeit oder Motivation der Lernenden automatisch aus Kamera, Texten oder Interaktionsmustern erkennen lassen, damit ich Engagement messen kann.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** KI-Paket
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das KI-Paket When seine Funktionsliste und Payload-Definitionen geprüft werden Then gibt es keine Funktion, die Emotionen, Stimmungen oder Aufmerksamkeit von Personen ableitet.
  - AK2: Given Forenbeiträge oder Dialoge mit dem Lernbegleiter When sie verarbeitet werden Then erfolgt keine Stimmungs- oder Persönlichkeitsanalyse einzelner Personen.
- **Hinweise:** EU AI Act (vorläufig): Emotionserkennung auf Basis biometrischer Daten in Bildungseinrichtungen und am Arbeitsplatz verboten nach Art. 5 Abs. 1 lit. f. Ableitungen aus Texten oder Interaktionsmustern sind nicht verboten, werden aber wegen Profiling (Art. 22 DSGVO), Mitbestimmung (§ 87 Abs. 1 Nr. 6 BetrVG) und R-KI-07 ebenfalls nicht umgesetzt. Anforderungen: R-KI-07, R-KI-08.

### US-E27-012: Automatische Zulassung, Einstufung und Lernpfadsteuerung
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Zulassungen zu Programmen, Einstufungen in Niveaustufen und individuelle Lernpfade automatisch durch KI festlegen lassen, damit Entscheidungen schneller fallen.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** KI-Paket
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das KI-Paket When ein Code-Review Einschreibungen, Kohortenzuweisungen und Abschlussbedingungen prüft Then verändert keine KI-Funktion diese Daten.
  - AK2: Given eine KI-Funktion When sie Ausgaben erzeugt Then enthält sie keine Zulassungs-, Einstufungs- oder Lernpfadentscheidung für eine Person.
- **Hinweise:** EU AI Act (vorläufig): Hochrisiko nach Anhang III Nr. 3 lit. a (Zugang und Zulassung), lit. b (Bewertung von Lernergebnissen, auch wenn diese zur Steuerung des Lernprozesses dienen) und lit. c (Bewertung des angemessenen Bildungsniveaus). Nicht umgesetzt. Anforderungen: R-KI-07, R-KI-08.

### US-E27-013: Erkennung KI-generierter oder getäuschter Abgaben
- **Persona:** P02
- **Story:** Als Lehrender möchte ich Abgaben automatisch darauf prüfen lassen, ob sie mit KI erstellt wurden oder eine Täuschung vorliegt, damit ich Täuschungsversuche erkenne.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** KI-Paket
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das KI-Paket When seine Funktionsliste geprüft wird Then gibt es keine Funktion, die eine Wahrscheinlichkeit oder Aussage zur KI-Urheberschaft oder Täuschung einer Abgabe liefert.
  - AK2: Given eine Abgabe When eine KI-Funktion sie verarbeitet Then enthält die Ausgabe keine Täuschungs- oder Urheberschaftseinschätzung zur Person.
  - AK3: Given ein über die Plagiarism API angebundenes Plugin When es für die Standardauslieferung oder eine Kundeninstanz freigegeben wird Then ist eine KI-Urheberschaftserkennung darin deaktiviert, und die Freigabe dokumentiert das.
- **Hinweise:** EU AI Act (vorläufig): Nähe zu Hochrisiko Anhang III Nr. 3 lit. d (Erkennung verbotenen Verhaltens bei Prüfungen). Detektoren haben eine hohe Fehlerquote und benachteiligen Nicht-Muttersprachler. Ein reiner Textabgleich gegen Quellen über die Plagiarism API mit EU-Anbietern bleibt nach US-E06-012 möglich. Bezug US-E27-010. Nicht umgesetzt. Anforderungen: R-KI-07, R-KI-08.
### US-E27-014: Übersetzungsentwurf für Kursinhalte mit Prüfschritt
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich für Textseiten und Abschnittsbeschreibungen eines Kurses einen Übersetzungsentwurf in eine aktivierte Kurssprache erhalten, den ich prüfe und selbst freigebe, damit mehrsprachige Kurse ohne vollständige manuelle Übersetzung entstehen.
- **Priorität:** Should | **Release:** R3 | **Komponente:** KI-Paket
- **Modul:** aiplacement_ltqaiauthor
- **Herkunft:** abgeleitet aus Phase 4 (L-F49)
- **Akzeptanzkriterien:**
  - AK1: Given die Funktion ist für die Autorin freigegeben und der Kurs hat Deutsch und Englisch als Sprachen When sie auf einer deutschen Textseite „Übersetzungsentwurf erzeugen“ mit Zielsprache Englisch wählt Then wird der Entwurf über das Moodle AI Subsystem erzeugt, neben dem unveränderten Original als KI-Entwurf angezeigt und ist für Lernende nicht sichtbar; die Payload enthält nur den Seitentext und die Zielsprache, keine Namen, E-Mail-Adressen oder Nutzer-IDs (Unit-Test gegen definierte Feldliste wie US-E26-004/AK1).
  - AK2: Given ein Übersetzungsentwurf When die Autorin ihn bearbeitet und freigibt Then wird er als englische Sprachfassung über filter_multilang2 gespeichert, das Kern-Metadatum „Herkunft des Inhalts“ erhält den Wert „maschinell erstellt“ (ADR-0005), und Lernende mit Sprache Englisch sehen die Kennzeichnung nach US-E26-007 mit Rolle und Datum der Freigabe.
  - AK3: Given das KI-Paket ist deinstalliert oder die Funktion im Kurs nicht freigegeben When die Autorin eine Textseite bearbeitet Then gibt es keine Schaltfläche, kein Icon, keinen Menüeintrag und keinen leeren Bereich für Übersetzungsentwürfe, und bereits freigegebene Sprachfassungen bleiben mit ihrer Kennzeichnung erhalten.
  - AK4: Given die Ansicht mit Original und Entwurf When sie nur per Tastatur und mit Screenreader bedient wird Then sind beide Bereiche beschriftet und tragen das passende `lang`-Attribut, Bearbeiten, Freigeben und Verwerfen sind ohne Maus erreichbar, und axe-core meldet 0 Verstöße der Stufen serious und critical.
- **Hinweise:** Lücke L-F49. EU AI Act (vorläufig): Transparenzpflicht Art. 50 (KI-generierte Inhalte), sonst minimales Risiko, da keine Bewertung von Personen. Ergänzt US-E27-004 (Übertragung markierter Absätze) um ganze Inhalte als Sprachfassung; Ausgabe nach US-E15-008. Kern-KI nur über das Paket freigeschaltet (ADR-0006). Bezug US-E26-007, US-E26-008, US-E28-005. Anforderungen: R-KI-04, R-KI-06, R-KI-07, R-FX-02, R-A11Y-02.

### US-E27-015: Nur lesender Hilfeassistent für Instanz-Admins auf Basis der Dokumentation
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Fragen zu Einstellungen und Abläufen an einen Hilfeassistenten stellen, der nur aus der Produktdokumentation antwortet und Quellen nennt, damit ich die passende Einstellung schneller finde, ohne dass der Assistent etwas an der Instanz ändert.
- **Priorität:** Could | **Release:** R3 | **Komponente:** KI-Paket
- **Modul:** aiplacement_ltqaiadmin
- **Herkunft:** abgeleitet aus Phase 4 (L-F52)
- **Akzeptanzkriterien:**
  - AK1: Given der Hilfeassistent ist für die Rolle Instanz-Admin freigegeben When die Admin vor der ersten Eingabe den Assistenten öffnet und danach fragt „Wie aktiviere ich die Selbstregistrierung?“ Then sieht sie zuerst den Hinweis auf die Interaktion mit einem KI-System, und die über das Moodle AI Subsystem erzeugte Antwort nennt mindestens einen Abschnitt der Produktdokumentation der installierten Version mit Link; gibt es keinen passenden Abschnitt, lautet die Antwort „Dazu gibt es keinen Abschnitt in der Dokumentation“.
  - AK2: Given die Admin fordert „Aktiviere die Selbstregistrierung“ When der Assistent antwortet Then sind Konfigurationstabellen, Rollen, Capabilities und Plugin-Einstellungen vor und nach der Anfrage identisch (Behat-Test mit Vergleich), und das KI-Paket registriert für den Assistenten keine schreibende Funktion und keinen Web Service.
  - AK3: Given eine Anfrage an den Assistenten When die Payload erzeugt wird Then enthält sie nur Fragetext und Dokumentationsauszüge; Namen, E-Mail-Adressen, Nutzer-IDs, Konfigurationswerte und Log-Einträge sind nicht enthalten, und eine im Fragetext eingegebene E-Mail-Adresse ist durch einen neutralen Platzhalter ersetzt (Unit-Test gegen definierte Feldliste).
  - AK4: Given das KI-Paket ist deinstalliert When eine Seite der Website-Administration geladen wird Then existiert kein Hilfe-Symbol des Assistenten, kein schwebender Knopf und kein leerer Container; bei installiertem Paket ist der Assistent per Tastatur erreichbar, Antworten werden über eine Live-Region vorgelesen, und axe-core meldet 0 Verstöße der Stufen serious und critical.
- **Hinweise:** Lücke L-F52. EU AI Act (vorläufig): Transparenzpflicht Art. 50 Abs. 1 (Interaktion mit KI), sonst minimales Risiko. Ausführende Agenten, die Konfiguration ändern, werden wegen Clean Core und Audit-Pflichten nicht gebaut. Einbindung in Kernoberflächen nur über neutrale Registrierungspunkte (ADR-0004, US-E28-001); Kern-KI nur über das Paket freigeschaltet (ADR-0006). Wissensbasis ist die Dokumentation nach US-E29-015. Bezug US-E26-004, US-E26-005, US-E27-006. Anforderungen: R-KI-04, R-KI-06, R-KI-05, R-KI-09, R-A11Y-02.

## E28: KI-Readiness: neutrale Erweiterungspunkte im Kern

Epic-Ziel: Theme und Plugin-Suite bieten stabile, dokumentierte und neutrale Erweiterungspunkte (Hooks, Events, Web Services, strukturierte Daten, Metadaten, Kompetenzmodelle, xAPI): Theme-Hooks, Ereignisse, lesende Web Services, Feldfilter und Entwicklerdoku ab MVP, die übrigen ab R1.5. Sie sind ohne registrierte Erweiterung unsichtbar und vermeiden späteren Umbau.

### US-E28-001: Neutrale Ausgabe-Hooks im Theme
- **Persona:** P10
- **Story:** Als Entwickler möchte ich definierte Hook-Punkte im Theme (Kursseite, Aktivitätsseite, Editor-Werkzeugleiste, Dashboard), an denen Plugins Inhalte ergänzen können, damit Erweiterungen ohne Theme-Änderung möglich sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Test-Plugin registriert einen Callback über die Moodle Hooks API am Punkt „Kursseite nach Abschnittsliste“ When die Kursseite gerendert wird Then erscheint dessen Ausgabe an genau dieser Stelle.
  - AK2: Given kein Plugin ist an einem Hook-Punkt registriert When die Seite gerendert wird Then enthält das HTML an dieser Stelle kein Element, keinen Abstand und keinen Platzhalter (DOM-Vergleich gegen Referenz).
  - AK3: Given ein registrierter Callback wirft eine Ausnahme When die Seite gerendert wird Then wird die Seite ohne dessen Ausgabe vollständig ausgeliefert und der Fehler geloggt.
- **Hinweise:** Nur Hooks API und Output API, kein Core-Hack. Zweck: spätere Erweiterungen (siehe E26, E27) und Drittplugins. Anforderungen: R-KI-03, R-CC-01.

### US-E28-002: Ereignisse für alle Eigenentwicklungen
- **Persona:** P10
- **Story:** Als Entwickler möchte ich, dass alle Plugins der Suite relevante Aktionen als Moodle-Events mit dokumentierten Feldern auslösen, damit externe Systeme und Erweiterungen darauf reagieren können.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Plugin der Suite When eine schreibende Aktion (Erstellen, Ändern, Löschen, Zuweisen, Abschließen) erfolgt Then wird ein Event mit Kontext, Objekt-ID und Akteur ausgelöst (PHPUnit-Test je Aktion).
  - AK2: Given der Ereignis-Katalog When ein Entwickler ihn abruft Then listet er jedes Event mit Klasse, Feldern, Datenschutzrelevanz und ab welcher Version es existiert.
  - AK3: Given ein Event wird in einer neuen Version geändert When das Release gebaut wird Then schlägt der CI-Vertragstest fehl, solange keine Deprecation-Notiz vorhanden ist.
- **Hinweise:** Anforderungen: R-KI-10.

### US-E28-003: Lesende Web Services für Kursstruktur und Inhalte
- **Persona:** P10
- **Story:** Als Entwickler möchte ich Kursstruktur, Abschnitte, Aktivitäten und Textinhalte über Web Services mit Rechteprüfung lesen, damit Integrationen Inhalte ohne Datenbankzugriff verarbeiten können.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqcontent
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Token eines Dienstnutzers mit Leserechten im Kurs When der Web Service für Kursstruktur aufgerufen wird Then liefert er Abschnitte und Aktivitäten mit IDs, Titeln, Typ, Lernzielen und Sichtbarkeit als JSON.
  - AK2: Given ein Token ohne Rechte im Kurs When derselbe Aufruf erfolgt Then wird ein Berechtigungsfehler zurückgegeben und keine Daten.
  - AK3: Given ein Aufruf When er erfolgt Then wird er mit Dienstnutzer, Funktion und Zeitpunkt protokolliert.
- **Hinweise:** Ergänzt core_course_get_contents nur, wo Felder fehlen. Anforderungen: R-KI-10, R-SEC-01.

### US-E28-004: Feldfilter und Datenminimierung in Schnittstellen
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich je Dienstnutzer festlegen, welche Felder eine Schnittstelle ausliefert, damit angebundene Erweiterungen nur die nötigen Daten erhalten.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqcontent
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Dienstnutzer mit Feldprofil „nur Inhalte“ When er Kursdaten abruft Then enthält die Antwort keine Personennamen, E-Mail-Adressen, Nutzer-IDs oder Bewertungsdaten.
  - AK2: Given ein neues Feldprofil When es gespeichert wird Then zeigt die Vorschau eine Beispielantwort mit genau den gewählten Feldern.
- **Hinweise:** Grundlage für Minimierung pro Anfrage in späteren Erweiterungen (siehe US-E26-004). DSGVO Art. 25. Anforderungen: R-DS-01, R-KI-10.

### US-E28-005: Strukturierte Metadaten für Lernressourcen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich Lernressourcen mit strukturierten Metadaten (Lernziel, Niveau, Dauer, Sprache, Lizenz, Herkunft des Inhalts) versehen, damit Inhalte auffindbar, wiederverwendbar und maschinenlesbar sind.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqcontent
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Aktivität When die Autorin die Metadaten speichert Then sind sie über den Web Service aus US-E28-003 und im Backup der Aktivität enthalten.
  - AK2: Given das Feld „Herkunft des Inhalts“ When ein Wert aus der Werteliste (z. B. „manuell“, „importiert“, „maschinell erstellt“) gespeichert wird Then ist er als Filter in Report-Builder-Berichten nutzbar.
  - AK3: Given Metadaten einer Aktivität When der Kurs als IMS Common Cartridge oder per Backup exportiert wird Then bleiben sie nach Wiederherstellung erhalten.
- **Hinweise:** Feldmodell angelehnt an LOM und LRMI (Entscheidung Phase 5). Das Feld „Herkunft des Inhalts“ dient der späteren Kennzeichnung (siehe US-E26-007). Anforderungen: R-KI-10, R-OS-04.

### US-E28-006: Kompetenzkennungen in Schnittstellen
- **Persona:** P10
- **Story:** Als Entwickler möchte ich stabile Kennungen von Kompetenzen und deren Verknüpfungen über Web Services lesen, damit spätere Erweiterungen auf einem gemeinsamen Kompetenzmodell aufsetzen.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqcontent
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Aktivität mit verknüpfter Kompetenz When der Web Service für Kursstruktur aufgerufen wird Then enthält die Antwort die Kennung der Kompetenz.
  - AK2: Given eine Aktivität ohne verknüpfte Kompetenz When der Web Service für Kursstruktur aufgerufen wird Then enthält die Antwort eine leere Kompetenzliste ohne Fehler.
- **Hinweise:** Nutzt core_competency. Import in US-E07-001, Verknüpfung durch Autorinnen in US-E07-002 (R2). In R1.5 liefert AK1 nur Kennungen, die über die Core-Funktion gepflegt wurden. Der frühere Import-AK entfällt; das frühere AK2 ist jetzt AK1. Anforderungen: R-KI-10.

### US-E28-007: xAPI-Statements an ein Learning Record Store senden
- **Persona:** P10
- **Story:** Als Entwickler möchte ich Lernereignisse als xAPI-Statements an ein konfigurierbares Learning Record Store senden, damit Lernaktivitäten standardisiert außerhalb der Plattform auswertbar sind.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqxapi, logstore_xapi
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein konfiguriertes LRS und die Ereignisse „Aktivität abgeschlossen“ und „Kurs abgeschlossen“ When diese Ereignisse eintreten Then sendet die Brücke spätestens 5 Minuten später gültige xAPI-1.0.3-Statements (Validierung gegen das Schema).
  - AK2: Given ein neu konfiguriertes LRS When ein Statement erzeugt wird Then enthält der Actor standardmäßig nur eine mandantenspezifische Pseudonym-Kennung; Klarnamen oder E-Mail-Adressen werden nur übertragen, wenn die Admin dies ausdrücklich aktiviert, und diese Aktivierung wird im Audit-Log protokolliert.
  - AK3: Given das LRS ist nicht erreichbar When Statements anfallen Then werden sie gepuffert und bis zu 7 Tage nachgeliefert, ohne die Nutzung zu verzögern.
  - AK4: Given die Admin trägt einen LRS-Endpunkt ein When sie speichert Then muss sie Standort (EU oder Drittland) und das Vorliegen eines AV-Vertrags bestätigen; bei Drittland erscheint ein Warnhinweis nach Art. 44 ff. DSGVO, dessen Bestätigung protokolliert wird.
- **Hinweise:** Bezug E17 (offene Standards), cmi5; Konfiguration und Statusanzeige für die Bildungsmanagerin in US-E17-004, ohne zweite Implementierung. Feldfilter nach US-E28-004 gelten auch für xAPI-Statements. Anforderungen: R-DS-01, R-DS-03, R-KI-10.

### US-E28-008: Registrierbare Datenquellen für Berichte
- **Persona:** P10
- **Story:** Als Entwickler möchte ich eigene Datenquellen für den Report Builder und die Audit-Zentrale über einen dokumentierten Erweiterungspunkt registrieren, damit optionale Pakete ihre Daten prüffähig auswertbar machen.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqaudit
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Test-Plugin registriert eine Datenquelle When die Audit-Zentrale geladen wird Then erscheint der zugehörige Bericht mit dem Titel aus dem Plugin.
  - AK2: Given das Test-Plugin wird deinstalliert When die Audit-Zentrale geladen wird Then existieren weder Menüpunkt noch Bericht noch leere Kachel der Datenquelle.
  - AK3: Given ein Test-Plugin registriert eine Datenquelle ohne deklarierte Capability When die Registrierung geprüft wird Then wird die Datenquelle abgewiesen und nicht angezeigt, und im Entwicklerlog steht eine Warnung mit dem Namen des Plugins.
  - AK4: Given eine Datenquelle deklariert die Capability local_testsource:view When eine Person mit Prüferrolle ohne diese Capability die Audit-Zentrale lädt oder die Berichts-URL direkt aufruft Then sieht sie weder Menüpunkt noch Kachel, und der Direktaufruf liefert eine Berechtigungsmeldung ohne Daten.
  - AK5: Given die Datenquelle wirft beim Abruf einen Fehler When die Audit-Zentrale geladen wird Then werden alle übrigen Berichte vollständig angezeigt, für die fehlerhafte Quelle erscheint der Hinweis „Bericht derzeit nicht verfügbar“, und der Fehler wird mit dem Namen der Quelle protokolliert.
- **Hinweise:** Wird u. a. von US-E25-007 genutzt. Zweck: spätere Erweiterungen. Anforderungen: R-SEC-01, R-KI-03, R-KI-10.

### US-E28-009: Erweiterbare Builder- und Editor-Slots
- **Persona:** P10
- **Story:** Als Entwickler möchte ich zusätzliche Blocktypen im visuellen Builder und Aktionen in der Editor-Werkzeugleiste über eine dokumentierte Schnittstelle registrieren, damit Erweiterungen sich ohne Theme-Fork einfügen.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Test-Plugin registriert einen Blocktyp When die Kursautorin die Blockbibliothek des Builders öffnet Then erscheint der Blocktyp mit Name und Symbol aus dem Plugin.
  - AK2: Given kein Plugin ist registriert When Builder und Editor geöffnet werden Then zeigen sie ausschließlich Standardblöcke und Standardaktionen ohne leere Gruppen oder Trenner.
  - AK3: Given das Test-Plugin wird deinstalliert When eine Seite mit einem Block dieses Typs geladen wird Then wird der Block nicht dargestellt und der Builder meldet ihn der Autorin als „nicht verfügbarer Block“ zur Entfernung.
- **Hinweise:** Bezug E13. Editor-Aktionen über TinyMCE-Plugin-Mechanismus des Kerns. Anforderungen: R-KI-03, R-PROD-05.

### US-E28-010: Erweiterungsübersicht in der Steuerkonsole
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich in der Steuerkonsole sehen, welche Plugins an welchen Erweiterungspunkten registriert sind, damit ich nachvollziehe, welche Zusatzfunktionen wo wirken.
- **Priorität:** Could | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given zwei Plugins an drei Erweiterungspunkten registriert When die Admin die Erweiterungsübersicht öffnet Then listet sie je Erweiterungspunkt Plugin, Version und Status.
  - AK2: Given kein Plugin ist registriert When die Übersicht geöffnet wird Then zeigt sie alle Erweiterungspunkte mit „keine Registrierung“.
- **Hinweise:** Anforderungen: R-PROD-07.

### US-E28-011: Dokumentation und Vertragstests der Erweiterungspunkte
- **Persona:** P10
- **Story:** Als Entwickler möchte ich jeden Erweiterungspunkt mit Beispiel, Stabilitätszusage und automatisiertem Vertragstest dokumentiert vorfinden, damit Erweiterungen über die Versionen 5.0 bis 5.3 hinweg funktionieren.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqconsole, ltq-devkit
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Erweiterungspunkt (Hook, Event, Web Service, Datenquelle, Builder-Slot) When die Dokumentation erstellt wird Then enthält sie Signatur, Beispiel-Plugin, Datenschutzhinweis und Status (stabil, experimentell, veraltet).
  - AK2: Given die CI-Matrix für Moodle 5.0 bis 5.3 When ein Release gebaut wird Then laufen die Vertragstests aller stabilen Erweiterungspunkte auf jeder Version grün.
  - AK3: Given ein stabiler Erweiterungspunkt soll entfallen When er entfernt werden soll Then ist dies erst nach mindestens einem Release mit Deprecation-Hinweis möglich.
- **Hinweise:** Docs-as-Code in docs/. Bezug E29. Zweck: spätere Erweiterungen und Drittanbieter. Anforderungen: R-DOD-05, R-VK-04.
