# local_ltqexam: Prüfungsmodus mit Sitzungsschutz und sichtbarer Speicherung

Plugin der Suite für Online-Tests (`mod_quiz`) nach US-E06-016. Im Prüfungsmodus sehen Lernende auf der Versuchsseite, wann ihre Antworten gespeichert wurden und wann das Speichern wegen einer unterbrochenen Verbindung fehlschlägt. Die Sitzung bleibt während eines laufenden Versuchs bis zum Ende der Versuchszeit plus 10 Minuten gültig, ohne dass das Sitzungs-Timeout der Website geändert wird; 5 Minuten vor Ablauf einer Sitzung erscheint eine Warnung mit der Schaltfläche „Sitzung verlängern“.

Das Plugin speichert keine Antworten. Es nutzt die automatische Speicherung von `mod_quiz` und den Sitzungsmechanismus des Kerns. Es ist kein Proctoring: Es erhebt und überträgt keine Daten zu Tabwechsel, Fokusverlust, Kamera, Mikrofon oder Tastenanschlägen (ADR-0007).

Stand: Version 0.1.0, Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für den Feature-Schlüssel `local_ltqexam`.
- Ordner nach `public/local/ltqexam` kopieren und `php admin/cli/upgrade.php` ausführen. Die Installation legt die Tabellen `local_ltqexam_quiz` und `local_ltqexam_log` an.
- Die automatische Speicherung des Tests muss auf der Website eingeschaltet sein (Website-Administration > Plugins > Aktivitäten > Test > „Häufigkeit der automatischen Speicherung“, Einstellung `quiz/autosaveperiod`, Standard 60 Sekunden). Ist sie aus, speichert der Kern nur beim Seitenwechsel; das Einstellungsformular des Tests weist darauf hin, und der Status sagt „Ihre Antworten werden beim Seitenwechsel gespeichert.“

## Rechte und Einstellungen

| Recht | Kontext | Archetypen | Zweck |
|---|---|---|---|
| `local/ltqexam:configure` | Aktivität | Lehrende mit Bearbeitungsrecht, Manager | Prüfungsmodus im Einstellungsformular eines Tests einstellen |

Der Sitzungsschutz selbst prüft die Rechte des Kerns `mod/quiz:attempt` (bei Vorschauversuchen `mod/quiz:preview`).

Website-Administration > Plugins > Lokale Plugins > Prüfungsmodus: „Aufbewahrung des Sitzungsprotokolls (Tage)“ (`local_ltqexam/retentiondays`, Standard 365).

Feature-Schlüssel `local_ltqexam` in der Steuerkonsole: ab Werk an, schaltbar für Website, Kursbereich und Kurs. Ohne Flag fehlt der Abschnitt im Formular, Versuchsseiten bleiben unverändert und der Web Service lehnt ab; gespeicherte Einstellungen bleiben erhalten.

## Einstellung je Test

Im Einstellungsformular eines Tests steht der Abschnitt „Prüfungsmodus“ (Rückrufe `coursemodule_standard_elements` und `coursemodule_edit_post_actions`):

| Feld | Werte | Standard |
|---|---|---|
| Prüfungsmodus | an, aus | aus |
| Speicherintervall | 15, 30, 60, 120 Sekunden | 60 Sekunden |
| Sitzungsschutz nach Ende des Versuchs | 5, 10 Minuten (höchstens 10, US-E06-016 AK2) | 10 Minuten |

Das Schutzfenster ist auf höchstens 10 Minuten begrenzt, wie es AK2 nennt (QA-E0.1.0-004); größere Werte aus älteren Sicherungen gelten als 10 Minuten bzw. werden beim Wiederherstellen auf den Standard gesetzt.

Gespeichert wird in `local_ltqexam_quiz` (eine Zeile je Kursmodul). Beim Duplizieren, Sichern und Wiederherstellen eines Tests kopiert die Backup API die Einstellungen mit (Verbindungspunkt Modul); das Sitzungsprotokoll wird nicht gesichert. Beim Löschen des Tests entfernt ein Beobachter die Einstellungen; Reste aus gelöschten Kursen entfernt die geplante Aufgabe.

## Speicherstatus (AK1, AK3)

Auf der Versuchsseite und der Zusammenfassung eines laufenden Versuchs im Prüfungsmodus fügt der Hook `core\hook\output\before_footer_html_generation` einen Kasten „Prüfungsmodus“ ein; das AMD-Modul `local_ltqexam/exam` setzt ihn über die Fragen.

- Die Statuszeile ist eine Live-Region (`role="status"`, `aria-live="polite"`); der Fokus bleibt, wo er ist.
- Ohne JavaScript nennt der Kasten das Speicherintervall und das Ende des Sitzungsschutzes.
- Das Modul speichert nichts selbst. Es folgt der automatischen Speicherung des Kerns über die Elemente, die `mod_quiz` in 5.1 bis 5.3 rendert und aktualisiert: `.autosave_info` erhält nach jeder erfolgreichen Speicherung die Uhrzeit, `#connection-error` wird nach einer fehlgeschlagenen Speicherung sichtbar. Daraus wird „Gespeichert um hh:mm“ bzw. „Nicht gespeichert: Verbindung unterbrochen“.
- Ist der Browser offline, zeigt der Status sofort „Nicht gespeichert: Verbindung unterbrochen“, sobald sich eine Antwort ändert oder bereits ungespeicherte Änderungen vorliegen (Ereignis `offline` des Browsers), sonst „Verbindung unterbrochen. Neue Antworten werden gespeichert, sobald die Verbindung wieder besteht.“ Die Eingaben bleiben im Formular; solange sie offline nicht gespeichert sind, fragt der Browser vor dem Verlassen der Seite nach.
- Nach der Wiederverbindung speichert der Kern von selbst erneut (Wiederholung im Speicherintervall); der Status zeigt dann wieder „Gespeichert um hh:mm“.
- Das Speicherintervall des Tests setzt das Modul auf das Autosave-Objekt des Kerns (`M.mod_quiz.autosave.delay`), sobald der Kern es eingerichtet hat (Feature Detection; ohne das Objekt gilt das Intervall der Website).
- Uhrzeiten erscheinen im Format hh:mm in der Zeitzone der Person. Alle Texte liegen als Datenattribute im Kasten und sind ohne Verbindung verfügbar.

## Sitzungsschutz (AK2)

**Ziel:** Während eines laufenden Versuchs bleibt die Sitzung bis Versuchsende plus der eingestellten Minuten (Standard 10) gültig, auch ohne Seitenwechsel. Für andere Seiten gilt das Timeout der Website unverändert.

**Ablauf im Browser:**

1. Das Modul fragt den Kern nach der Restzeit der Sitzung (`core_session_time_remaining`, mit `nosessionupdate`, verlängert also nichts).
2. Im Schutzfenster prüft es kurz vor 6 Minuten Restzeit wieder (höchstens alle 10 Minuten) und ruft bei höchstens 6 Minuten Restzeit `local_ltqexam_extend_session` mit `reason=auto` auf. Die Warnung erscheint dann nicht.
3. Außerhalb des Schutzfensters (Versuch ohne Ende oder nach Versuchsende plus Minuten) zeigt es bei höchstens 5 Minuten Restzeit die Warnung „Ihre Sitzung läuft in 5 Minuten ab. Wählen Sie „Sitzung verlängern“, um weiterzuarbeiten.“ mit der Schaltfläche „Sitzung verlängern“ (Tab-Reihenfolge, Enter und Leertaste) und meldet die Warnung dem Server (`reason=warning`). Die Schaltfläche ruft `reason=manual` auf (QA-E0.1.0-007).
4. Die Minutenzahl der Warnung ist die aufgerundete Restzeit, beim ersten Erscheinen also 5.
5. Nach Ablauf zeigt der Kasten „Ihre Sitzung ist abgelaufen. Bisher gespeicherte Antworten bleiben im Versuch erhalten.“
6. Nach einem Verbindungsabbruch prüft das Modul alle 15 Sekunden und sofort beim Ereignis `online`; ist die Sitzung dann im Schutzfenster knapp, verlängert es sie.

**Prüfungen auf dem Server** (`local\session_guard`), in dieser Reihenfolge: Versuch existiert und gehört der angemeldeten Person (fremde und unbekannte Versuche erhalten dieselbe Meldung `invalidattempt`, QA-E0.1.0-005); `validate_context()` des Moduls (Anmeldung, Sichtbarkeit, Einschreibung); `mod/quiz:attempt` (Vorschau: `mod/quiz:preview`); Status „in Bearbeitung“ oder „überfällig“ (Nachfrist); Test im Prüfungsmodus und Flag im Kurs an; für Verlängerungen: Ende des Versuchs aus den Zugangsregeln des Kerns (Zeitbegrenzung, Testschluss, Überschreibungen; `access_manager::get_end_time()`) plus Minuten noch nicht überschritten. Versuche ohne Ende verlängert nur die Person selbst mit der Schaltfläche. Zuletzt fragt der Server die Restzeit der Sitzung beim Kern ab (`\core\session\manager::time_remaining()`): Eine Verlängerung wirkt nur, wenn die Sitzung in höchstens 7 Minuten endet (5 Minuten Warnzeit, 1 Minute Vorlauf, 1 Minute Toleranz), sonst lautet die Antwort `notneeded` ohne Änderung, Protokoll und Ereignis (QA-E0.1.0-001). Eine Warnung wird nur protokolliert, wenn die Sitzung in höchstens 6 Minuten endet (QA-E0.1.0-003). Erst wenn alle Prüfungen bestanden sind, ruft der Dienst `\core\session\manager::touch_session()` auf, dieselbe Funktion wie `core_session_touch`. Der Dienst lädt den Versuch als Datensatz und den Test über `mod_quiz\quiz_settings`, ohne die Fragennutzung des Versuchs (QA-E0.1.0-006).

**Warum die Sitzungssicherheit nicht sinkt:**

- `sessiontimeout` und `sessiontimeoutwarning` der Website bleiben unverändert; es gibt keinen eigenen Sitzungsspeicher und keine eigenen Cookies.
- Verlängert wird nur die eigene, bereits angemeldete Sitzung eines laufenden eigenen Versuchs, nur aus einer geöffneten Versuchsseite heraus (AJAX mit `sesskey`) und nur, wenn die Sitzung bald endet. Die Anfrage selbst verlängert nichts (`nosessionupdate`); nur eine bestandene Prüfung tut es.
- Für Versuche mit Ende (Zeitbegrenzung oder Testschluss) verlängert das Plugin höchstens bis Versuchsende plus Minuten (höchstens 10); danach lehnt der Dienst ab, auch auf Knopfdruck. Die längste Sitzungsdauer durch das Plugin ist damit Versuchsende plus Minuten plus Timeout der Website.
- Für Versuche ohne Ende verlängert das Plugin nie von selbst, nur die Person mit der Schaltfläche in der Warnung, wie es die Sitzungswarnung des Kerns auf anderen Seiten erlaubt. Solange die Person die Warnung beantwortet, bleibt die Sitzung offen; das gilt im Kern ebenso.
- Unabhängig vom Plugin hält der Kern auf `mod/quiz/attempt.php` und `summary.php` die Sitzung selbst offen (`\core\session\manager::keepalive()`, Abfrage im Abstand von `sessiontimeout`/10, solange die Seite geöffnet und verbunden ist). Das Plugin greift daher praktisch erst, wenn dieses Keepalive nach Fehlern stehen bleibt (in 5.1 nach einem Fehler, in 5.2 und 5.3 nach zwei Fehlern); es ergänzt das begrenzte, protokollierte Nachfassen nach Verbindungsabbrüchen und die Warnung und weitet den Kern nicht aus (QA-E0.1.0-008).
- `Cache-Control: no-store`: Für Ansicht, Start, Versuch, Zusammenfassung und Überprüfung eines Tests im Prüfungsmodus setzt der Hook `core\hook\output\before_http_headers` `$PAGE->set_cacheable(false)`; der Kern sendet dann `Cache-Control: no-store, no-cache, must-revalidate`. Die Überprüfungsseite ist im Kern sonst zwischenspeicherbar.

## Protokoll und Datenschutz (AK4)

- `local_ltqexam_log` enthält nur zwei Arten von Einträgen: `warned` (Warnung angezeigt) und `extended` (Sitzung verlängert), je höchstens einer je Art und Versuch in 5 Minuten, mit Versuch, Person und Zeit. Das Ereignis `session_extended` wird nur mit einem neuen Eintrag `extended` ausgelöst (QA-E0.1.0-001). Keine Speichervorgänge, keine Antworten, keine Verhaltensdaten. Den Speicherstand liefert der Versuch des Kerns.
- Ereignis `\local_ltqexam\event\session_extended` (crud `u`, Teilnehmen, Objekt `quiz_attempts`, `relateduserid`, `other`: `attemptid`, `minutes`), mit Schnittstelle `\local_ltqconsole\event\documented`.
- Privacy Provider nach Muster P2: Export je Test, Löschung je Person, Personenliste und Kontext; `usermodified` der Einstellungen wird auf 0 gesetzt.
- Aufbewahrung: Die geplante Aufgabe „Sitzungsprotokoll des Prüfungsmodus bereinigen“ löscht Einträge nach 365 Tagen (einstellbar) und Einträge gelöschter Versuche. Löscht der Kern einen Versuch, entfernt der Hook `mod_quiz\hook\attempt_state_changed` die Einträge sofort.
- Das Modul im Browser merkt sich nur, ob das Formular seit der letzten Speicherung geändert wurde. Es sendet nichts davon.

## Web Service

`local_ltqexam_extend_session` (AJAX, schreibend, Anmeldung nötig, schreibgeschützte Sitzung; 07, Abschnitt 6.2).

| Parameter | Bedeutung |
|---|---|
| `attemptid` | eigener laufender Versuch |
| `reason` | `auto` (Seite im Schutzfenster), `manual` (Schaltfläche, Standard) oder `warning` (Warnung protokollieren, ohne zu verlängern) |

Rückgabe: `status` (`extended`, `notneeded` wenn die Sitzung nicht bald endet, oder `recorded` für eine Warnung), `protecteduntil`, `attemptend`, `sessionexpires` (Unix-Zeit, 0 bei einer Warnung). Fehlercodes (`moodle_exception`, Komponente `local_ltqexam`): `invalidattempt` (auch für fremde Versuche), `attemptnotrunning`, `notexammode`, `noautoextension`, `protectionended`, außerdem `featuredisabled` (Komponente `local_ltqconsole`) bei ausgeschaltetem Feature-Schlüssel; dazu die Ausnahmen des Kerns für Rechte, Kontext und ungültige Parameter.

## Für Lehrende: Versuche wiederherstellen

Antworten liegen immer im Versuch des Kerns. Was die automatische Speicherung oder ein Seitenwechsel gespeichert hat, bleibt erhalten, auch wenn die Sitzung abläuft oder die Verbindung abbricht.

1. **Antworten einsehen:** Test > Ergebnisse > Bewertung bzw. Antworten; über „Überprüfung“ des Versuchs sehen Sie jede gespeicherte Antwort mit Zeitpunkt im Verlauf der Frage.
2. **Lernende setzen fort:** Ein Versuch, der noch läuft, lässt sich nach erneuter Anmeldung über „Versuch fortsetzen“ fortführen; gespeicherte Antworten sind vorhanden.
3. **Mehr Zeit geben:** In der Sekundärnavigation des Tests „Überschreibungen“ (englisch „Overrides“) wählen, dann „Nutzerüberschreibung hinzufügen“ bzw. „Gruppenüberschreibung hinzufügen“ (englisch „Add user override“, „Add group override“) und Zeitbegrenzung oder Testschluss ändern. Der Sitzungsschutz folgt dem neuen Ende automatisch (QA-E0.1.0-009).
4. **Abgelaufenen Versuch wieder öffnen:** Ist ein Versuch als „Nie abgegeben“ beendet, kann er in der Ergebnisübersicht mit „Wieder öffnen“ erneut geöffnet werden (Funktion des Kerns, Recht `mod/quiz:reopenattempts`); danach kann er abgegeben oder mit einer Überschreibung fortgesetzt werden.
5. **Abgabeverhalten:** Unter „Zeitlimit > Wenn die Zeit abgelaufen ist“ empfiehlt sich „Offene Versuche werden automatisch abgegeben“, damit gespeicherte Antworten ohne Zutun gewertet werden.
6. **Nachweis:** Verlängerungen erscheinen als Ereignis „Sitzung während eines Testversuchs verlängert“ in den Protokollen des Kurses. Warnungen lösen kein Ereignis aus; sie stehen nur im Sitzungsprotokoll `local_ltqexam_log`, das über den Datenexport der Datenschutzanfrage einsehbar ist (QA-E0.1.0-009).

## Darstellung und Barrierefreiheit

- Farben aus den Design-Tokens von `theme_ltq` (hell und dunkel), in Boost aus den Variablen von Bootstrap; Kontrast mindestens 4,5:1. Jeder Zustand ist Text; Farbe und Markierung ergänzen nur.
- Schaltfläche mindestens 44 Pixel hoch; der Kasten selbst bricht bis 320 Pixel ohne waagerechtes Scrollen um. Die Versuchsseite des Kerns scrollt bei 320 Pixel um wenige Pixel waagerecht (Elemente `.row` und Navigation des Kerns), auch ohne Prüfungsmodus.
- Die Warnung hat eine eigene Alert-Region; der Fokus wird nicht verschoben.

## Abgrenzungen und offene Punkte

- **US-E06-016 AK4 (OP-7.E02):** Das AK verlangt, dass der Privacy Provider außer den Versuchsdaten des Kerns keine weiteren personenbezogenen Daten ausweist. Umgesetzt ist das Datenmodell aus 07 (Abschnitt 4.10): `local_ltqexam_log` mit `userid` (Muster P2) als Nachweis des Sitzungsschutzes; der Privacy Provider weist es aus. 05 Abschnitt 9.3 nennt zusätzlich „Speicherbestätigungen“, die 07 ausschließt und die das Plugin nicht speichert. Beides ist eine Abweichung vom AK bzw. ein Widerspruch zwischen 05 und 07 und braucht die Entscheidung bzw. Risikoakzeptanz der Produktleitung (Register OP-7.E02).
- **CI-Lauf (OP-7.E01):** Die Szenarien mit JavaScript laufen nur in der CI; ihr erster grüner Lauf steht aus.
- **Zeitlogik im Browser:** Zeitpunkt der Warnung (5 Minuten), automatische Verlängerung im Schutzfenster statt Warnung und Verhalten nach dem Stopp des Keepalive des Kerns sind mit Playwright gegen die Entwicklungs-Site geprüft (QA-Bericht), aber nicht als Behat-Szenario automatisiert; ein Szenario müsste mehrere Minuten warten (QA-E0.1.0-010, zurückgestellt).

## Grenzen

- Der Kern zeigt eigene Meldungen, auf die das Plugin keinen Einfluss hat: In 5.1 meldet das Keepalive des Kerns bei einem Fehler einmal „Sitzung abgelaufen“ und hört dann auf; in 5.2 und 5.3 bietet es nach zwei Fehlern nur „Aktualisieren“ an. Die Meldung `#connection-error` von `mod_quiz` erscheint zusätzlich zum Status.
- Ohne JavaScript gibt es keinen laufenden Status und keine Warnung; die Speicherung beim Seitenwechsel und das Keepalive des Kerns bleiben.
- Das Speicherintervall wirkt über das Autosave-Objekt des Kerns im Browser; ohne dieses Objekt gilt das Intervall der Website.
- Die Warnung erscheint auf Versuchsseiten des Plugins, nicht auf anderen Seiten; dort gilt die Sitzungswarnung des Kerns.

## Tests

- PHPUnit (`local_ltqexam_testsuite`): Sitzungsschutz (Schutzfenster, Rechte, Kontexte, fremde Versuche, Status, Flag, Vorschau, Ereignis, Begrenzung wiederholter Verlängerungen und Warnungen, Höchstwert des Schutzfensters), Web Service, Ausgabe-Hooks und Header, Formular, Privacy, Aufgabe, Hook bei Löschung, Duplizieren über die Backup API, Installation und Deinstallation, Leistungstest mit Abfragezählung.
- Behat ohne JavaScript (`exam_mode.feature`): Einstellung im Formular, Status auf Versuchs- und Zusammenfassungsseite, `Cache-Control`, ohne Prüfungsmodus, ohne Flag.
- Behat mit JavaScript und axe (`accessibility.feature`, nur in der CI): Live-Region, Speicherung ohne Fokuswechsel, Warnung mit Tastatur, Formular, `theme_ltq` hell und dunkel, 320 Pixel.
