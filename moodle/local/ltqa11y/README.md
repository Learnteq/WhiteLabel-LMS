# local_ltqa11y: Barrierefreiheitserklärung und Meldeformular

Lokales Plugin für Moodle 5.1 bis 5.3 (ADR-0029). Es erzeugt und veröffentlicht die Erklärung zur Barrierefreiheit der Instanz (US-E18-005) und stellt den Feedback-Mechanismus bereit: ein Formular zum Melden von Barrieren mit Vorgangsnummer, Eingangsbestätigung und Bearbeitungsliste (US-E18-006). Beide Seiten sind ohne Anmeldung erreichbar und am Ende des Inhalts jeder Seite verlinkt.

Version 0.1.0 (2026121100), MATURITY_ALPHA. Harte Abhängigkeit: `local_ltqconsole` (Feature-Schlüssel `local_ltqa11y`).

## Voraussetzungen und Installation

- Moodle 5.1, 5.2 oder 5.3 (`requires` 2025100600, `supported` [501, 503]).
- `local_ltqconsole` ab 2026113001.
- Ordner nach `local/ltqa11y` kopieren und das Upgrade ausführen. Die Installation legt die Tabellen `local_ltqa11y_statement` und `local_ltqa11y_report` an und erzeugt einen zufälligen Schlüssel für das Formular-Token (`local_ltqa11y/secret`, verlässt den Server nie).
- Nach der Installation ist der Feature-Schlüssel an; der Fußlink zur Erklärung erscheint erst, wenn eine Erklärung veröffentlicht ist. Der Link „Barriere melden“ erscheint sofort.

## Rechte und Einstiege

| Einstieg | Recht |
|---|---|
| Website-Administration > Plugins > Lokale Plugins > Barrierefreiheitserklärung und Rückmeldung > Erklärung zur Barrierefreiheit (`/local/ltqa11y/edit.php`) | `local/ltqa11y:managestatement` (Archetyp Manager) |
| … > Barrieremeldungen (`/local/ltqa11y/reports.php`, Einzelansicht `manage.php`) | `local/ltqa11y:managereports` (Archetyp Manager, Risiko personenbezogene Daten) |
| … > Einstellungen | Website-Konfiguration |
| Erklärung `/local/ltqa11y/statement.php`, auch als JSON (`?format=json`) | keines, ohne Anmeldung |
| Meldeformular `/local/ltqa11y/report.php` | keines, ohne Anmeldung |

Die Seiten rufen bewusst kein `require_login()` auf. Das gilt auch, wenn die Website die Anmeldung erzwingt (`forcelogin`): § 12b BGG und Art. 7 der Richtlinie (EU) 2016/2102 verlangen eine für alle erreichbare Erklärung und einen unmittelbar zugänglichen Feedback-Mechanismus. Die Seiten zeigen nur veröffentlichte Inhalte; Vorschauen von Entwürfen und früheren Versionen (`statement.php?edlang=…&version=…`) verlangen Anmeldung und `managestatement`.

## Erklärung (US-E18-005)

### Inhalt und Rechtsgrundlagen

Die Erklärung wird je Sprache und Version im Format `ltq-a11y-statement` 1.1.0 gespeichert (07, Abschnitte 4.10 und 10; Schema `schema/ltq-a11y-statement-1.1.0.schema.json`, JSON Schema 2020-12; die Schema-Datei 1.0.0 bleibt zum Nachweis erhalten, Dokumente 1.0.0 werden unverändert gelesen). Pflichtangaben vor der Veröffentlichung:

| Angabe | Feld | Quelle |
|---|---|---|
| Verantwortliche Stelle, Geltungsbereich | `entity`, `scope` | Mustererklärung, Durchführungsbeschluss (EU) 2018/1523 |
| Stand der Vereinbarkeit (vollständig, teilweise, nicht vereinbar) mit Maßstab | `conformance`, `standard` | Art. 7 Abs. 1 Richtlinie (EU) 2016/2102; § 7 BITV 2.0; Maßstab EN 301 549 V3.2.1 (enthält WCAG 2.1 AA) |
| Nicht barrierefreie Inhalte mit Begründung (unvereinbar, unverhältnismäßige Belastung, außerhalb des Anwendungsbereichs) und barrierefreier Alternative | `limitations[]` | Art. 7 Abs. 1 Buchst. a Richtlinie (EU) 2016/2102; § 12b Abs. 2 Nr. 1 BGG |
| Datum und Methode der Erstellung (Selbstbewertung, Prüfung durch Dritte), letzte Überprüfung | `prepared` | Mustererklärung (EU) 2018/1523; § 7 BITV 2.0 (Aktualisierung) |
| Feedback-Mechanismus mit Kontakt (Pflicht: E-Mail-Adresse), Antwortfrist, Link zum Meldeformular | `feedback` | Art. 7 Abs. 1 Buchst. b Richtlinie (EU) 2016/2102; § 12b Abs. 2 Nr. 2 BGG |
| Durchsetzungsverfahren bzw. Schlichtungsstelle mit Website, E-Mail oder Postanschrift | `enforcement` | Art. 7 Abs. 1 Buchst. b Richtlinie (EU) 2016/2102; § 12b Abs. 2 Nr. 3 und § 16 BGG; für private Anbieter § 34 BFSG |
| Nur Rechtsgrundlage BFSG (Pflicht): allgemeine Beschreibung der Dienstleistung, Erläuterungen zur Durchführung und dazu, wie die Barrierefreiheitsanforderungen erfüllt werden, Marktüberwachungsbehörde (Name, optional Website und Anschrift) | `service.description`, `service.compliance`, `enforcement.marketsurveillance*` (ab 1.1.0) | § 14 mit Anlage 3 BFSG (Wortlaut der Anlage durch die Rechtsabteilung zu prüfen) |
| Optional für öffentliche Stellen des Bundes: Seiten mit den wesentlichen Inhalten in Leichter Sprache und Deutscher Gebärdensprache, am Anfang der Erklärung verlinkt | `formats.easyread`, `formats.signlanguage` (ab 1.1.0) | § 4 BITV 2.0 (Pflicht der Startseite; das Plugin verlinkt nur, die Inhalte erstellt der Betreiber) |

Rechtsgrundlage je Erklärung wählbar: öffentliche Stelle des Bundes (BGG und BITV 2.0), privater Anbieter von Dienstleistungen (BFSG, Richtlinie (EU) 2019/882; Informationen nach § 14 und Anlage 3 BFSG), anderes Recht (zum Beispiel Landesrecht). Die Texte (Einleitung, Stand, Durchsetzung) folgen der Mustererklärung und passen sich der Rechtsgrundlage an. Voreinstellung der Schlichtungsstelle: Schlichtungsstelle nach § 16 BGG (https://www.schlichtungsstelle-bgg.de).

**Antwortfrist:** Öffentliche Stellen des Bundes müssen Rückmeldungen spätestens innerhalb eines Monats beantworten (§ 12b Abs. 4 BGG); die Richtlinie (EU) 2016/2102 verlangt eine Antwort in angemessener Frist, Landesrecht kann eigene Fristen setzen, das BFSG nennt keine Frist. Voreinstellung im Feld „Antwortfrist“: „so schnell wie möglich, spätestens innerhalb eines Monats“.

Die Textbausteine sind eine Vorlage und keine Rechtsberatung. Sie brauchen die Freigabe der Rechtsabteilung des Betreibers (Hinweis in US-E18-005); die rechtliche Prüfung durch Fachleute ist ein offener Punkt (OP-7.Y03).

### Editor, Vorschlag und Versionen

- Sprache wählen (installierte Sprachpakete), Felder ausfüllen, „Entwurf speichern“ oder „Speichern und veröffentlichen“. Entwürfe werden ohne Pflichtprüfung gespeichert; die Veröffentlichung prüft alle Pflichtangaben und zeigt Fehler am Feld.
- **Vorschlag einfügen** ergänzt die bekannten Einschränkungen der aktiven Komponenten (ohne Dubletten) und das heutige Datum. Nichts wird gespeichert, bevor die Admin den Entwurf speichert (US-E18-005 AK2). Quellen:
  - Hook `\local_ltqa11y\hook\known_limitations`: jedes Plugin kann eigene Einschränkungen in der Sprache der Erklärung melden (`add_limitation()`).
  - Eingebaute Abweichungen aus dem Register der offenen Punkte, nur wenn Komponente, Theme der Website und Kern-Stand passen (Feature Detection in `compat`, ADR-0012): Fehlermeldung der MFA-Anmeldung (OP-7.R03: Theme Boost, aktives `tool_mfa`, Kern mit `core\authentication`, also ab 5.3), Optionen senkrechter Abstimmungen (Theme Boost, `mod_choice`, Kern ohne `core\output\requirements\import_map`, also 5.1), abgeblendete verborgene Aktivitäten im Kursindex für Bearbeitende (OP-7.T09, Theme Boost). Maßgeblich ist das Theme der Website (`$CFG->theme`); Kurs- oder Nutzerthemes prüft die Admin selbst. Die Einschränkung von `theme_ltq` (Links in Hinweisen im dunklen Modus, OP-7.L04) meldet das Theme selbst über den Hook.
- Jede Speicherung nach einer Veröffentlichung legt die nächste Version als Entwurf an; „Speichern und veröffentlichen“ macht sie zur aktuellen Version und löst `statement_published` aus. Veröffentlichte Versionen bleiben unverändert in der Versionsliste (Vorschau je Version). „Entwurf verwerfen“ löscht nur den Entwurf.

### Öffentliche Seite

Überschrift der Ebene 1 „Erklärung zur Barrierefreiheit“, Abschnitte mit Überschriften der Ebene 2 (optional Leichte Sprache und Gebärdensprache, Geltungsbereich, bei BFSG Beschreibung der Dienstleistung, Stand der Vereinbarkeit, nicht barrierefreie Inhalte, Erstellung, Feedback und Kontakt, Durchsetzungsverfahren, weitere Informationen) und je Einschränkung eine Überschrift der Ebene 3. Sprache der Seite mit Rückfall auf die Standardsprache der Website und auf Englisch; `lang` am Container. Die maschinenlesbare Fassung (§ 7 Abs. 1 BITV 2.0: barrierefreies und maschinenlesbares Format) steht unter `statement.php?format=json` im Schema `ltq-a11y-statement` mit `version`, `published` und `url`.

## Link am Seitenende (US-E18-005 AK3, US-E18-006 AK1)

Der Callback zum Kern-Hook `core\hook\output\before_footer_html_generation` (in 5.1 bis 5.3 in `core_renderer::footer()`) fügt am Ende des Inhalts jeder Seite, vor dem Fußbereich des Themes, einen Navigationsbereich „Barrierefreiheit“ mit „Erklärung zur Barrierefreiheit“ (nur bei veröffentlichter Erklärung) und „Barriere melden“ hinzu. Der Link ist damit in Boost und `theme_ltq` bei jeder Breite ohne Öffnen des Fußbereich-Popovers sichtbar und mit einer Aktivierung erreichbar (QA-Y0.1.0-006). Der Hook `before_standard_footer_html_generation` aus 01, Abschnitt Hooks, wird nicht mehr genutzt, damit die Links nicht doppelt erscheinen. Der Link „Barriere melden“ trägt Adresse und Seitentyp der aktuellen Seite (`page`, `pagetype`), ohne Parameter mit Geheimnissen (`sesskey`, `token` usw.). Ausgelassen werden die Layouts `embedded`, `popup`, `print`, `redirect`, `maintenance`, `frametop`; mit ausgeschaltetem Feature erscheinen keine Links.

## Meldeformular (US-E18-006)

- **Felder:** Adresse der betroffenen Seite (aus dem Fußlink vorbelegt, änderbar), Beschreibung (Pflicht, höchstens 5000 Zeichen), für angemeldete Personen „Anonyme Meldung“, optional Name und E-Mail-Adresse mit Einwilligung (Pflicht, sobald Kontaktdaten angegeben sind; Löschung spätestens zwei Jahre nach Erledigung bzw. zwei Jahre nach Eingang einer nie erledigten Meldung).
- **Schutz vor offener Weiterleitung:** Es werden nur Adressen dieser Website gespeichert (Präfix `wwwroot`, `PARAM_LOCALURL`, keine Steuerzeichen, Backslashes, `//`-Adressen, fremden Hosts oder Benutzer-Teile); andere Adressen werden verworfen bzw. im Formular abgewiesen. Die Seite leitet nie auf die Adresse weiter; Liste und Bestätigung verlinken sie nur nach erneuter Prüfung.
- **Spam-Schutz ohne externe Dienste** (OP-5.DA-09, Story-Hinweis US-E18-006, bewusst ohne reCAPTCHA des Kerns): signiertes Formular-Token (HMAC-SHA256 mit Zeitstempel, Mindestzeit zum Ausfüllen 3 s, höchstens 2 Stunden alt, nur für eine Meldung gültig: die Zufallskomponente wird im Anwendungs-Cache als verbraucht markiert, auch beim Web Service), Honeypot-Feld (außerhalb des sichtbaren Bereichs, `aria-hidden`, `tabindex="-1"`), optionale Rechenaufgabe als Text (Standard aus), Ratenbegrenzung je Netzwerk (Standard 5 je Stunde; IPv4-Adresse bzw. /64-Präfix einer IPv6-Adresse, nur als Hash mit Schlüssel im Anwendungs-Cache; Prüfung und Zählung atomar unter einer Sperre des Kerns; die Fehlermeldung nennt die Feedback-E-Mail-Adresse der veröffentlichten Erklärung). Die Grenze je Website (Standard 100 Meldungen ohne Anmeldung je Stunde) weist keine Meldungen ab, weil der Feedback-Mechanismus gesetzlich verlangt ist: Sie schaltet für Personen ohne Anmeldung die Rechenaufgabe ein und bündelt die Benachrichtigungen (eine Mitteilung „Viele Meldungen“ statt je Meldung eine). Meldungen angemeldeter Personen zählen nicht und werden immer einzeln gemeldet. Schutz vor CSRF über den `sesskey` der Forms API, auch ohne Anmeldung.
- **Eingangsbestätigung:** sofort auf dem Bildschirm mit Vorgangsnummer (Format `A11Y-XXXX-XXXX`, 31 Zeichen ohne verwechselbare, eindeutig) per Post-Redirect-Get; zusätzlich per E-Mail an eine angegebene Adresse oder als Mitteilung in das Konto (US-E18-006 AK2, innerhalb von 5 Minuten: der Versand erfolgt in derselben Anfrage). Oberhalb der Grenze je Website (`ratelimitsite`) geht für Meldungen ohne Konto keine Bestätigung mehr hinaus, die Vorgangsnummer steht auf dem Bildschirm. An eine Adresse ohne Konto geht höchstens eine Eingangsbestätigung je Tag (Zähler je Hash der Adresse im Anwendungs-Cache), und der Kopf der E-Mail trägt keinen Namen: Der eingegebene Name steht nur in der Datenbank, damit das Formular nicht zum Versand fremder Texte an Dritte missbraucht werden kann (QA-Y0.1.0-002). Eine Bestätigung der Adresse per Opt-in-Link ist nicht umgesetzt (offener Punkt OP-7.Y07).
- **Benachrichtigungen:** an alle Personen mit `local/ltqa11y:managereports` (Messaging API, Anbieter `newreport`; ohne solche Person an die Hauptadmin) und an die zusätzliche Adresse der Einstellung `notifyemail` (AK1 „hinterlegte Adresse“). An Meldende gehen Bestätigung und Antwort ohne die Beschreibung.

## Bearbeitung

Die Liste zeigt Vorgangsnummer, Eingang, Seite, Status und „Antwort möglich“, gefiltert nach Offen, Status oder Alle, 50 je Seite. Die Einzelansicht zeigt alle Angaben; das Formular setzt Status (Neu, In Bearbeitung, Behoben, Abgelehnt) und Antwort und sendet beides auf Wunsch an die meldende Person. Erledigt setzt `timeresolved`; ein erneutes Öffnen setzt es zurück. Web Services nach 07, Abschnitt 6.2: `local_ltqa11y_submit_report` (ohne Anmeldung, gleicher Schutz wie das Formular, Token aus dem Formular nötig) und `local_ltqa11y_update_report` (`managereports`); beide prüfen den Feature-Schlüssel.

## Ereignisse

| Ereignis | crud, Ebene | `other` |
|---|---|---|
| `\local_ltqa11y\event\statement_published` | u, other | `version`, `lang` |
| `\local_ltqa11y\event\barrier_reported` | c, participating | `reference`, `pagetype`; bei anonymer Meldung `userid` 0 und `anonymous` 1 |
| `\local_ltqa11y\event\barrier_report_updated` | u, other | `reference`, `status` |

Alle implementieren `\local_ltqconsole\event\documented` (JSON Schema von `other`, keine personenbezogenen Daten).

## Datenschutz und Aufbewahrung

Muster P2 (05, Abschnitt 9.3; 07, Abschnitt 5). Privacy Provider mit Export (alle personenbezogenen Spalten einschließlich Sprache und Seitentyp) und Löschung: Meldungen einer Person werden über das Konto gefunden und, nur für Meldungen ohne Konto, über die E-Mail-Adresse eines bestätigten Kontos in den Kontaktdaten (QA-Y0.1.0-008). Restrisiko: Ändert eine Admin die Kontoadresse auf eine Adresse, die früher eine andere Person ohne Konto angegeben hat, ordnet die Auskunft deren Meldungen zu; die Bearbeitung prüft Auskünfte mit Treffern über die E-Mail-Adresse daher vor der Herausgabe. Eine Löschung löscht erledigte eigene Meldungen und entfernt bei offenen eigenen Meldungen Kontoverknüpfung, Kontaktdaten und Beschreibung (die Beschreibung nennt oft das Hilfsmittel und damit mittelbar Gesundheitsdaten nach Art. 9 DSGVO); Seite, Seitentyp und Status bleiben anonym zur Behebung der Barriere (QA-Y0.1.0-003). Bearbeitende und Editoren (`usermodified`) werden auf 0 gesetzt. Ein Beobachter auf `\core\event\user_deleted` tut dasselbe beim Löschen eines Kontos. Die geplante Aufgabe `delete_expired_reports` (täglich 3 Uhr) löscht erledigte Meldungen nach der Frist der Einstellung „Aufbewahrung“ ab Erledigung und nie erledigte Meldungen (neu, in Bearbeitung, etwa Spam) nach derselben Frist ab Eingang (Standard 730 Tage, mindestens 30 Tage). Meldungen von Personen ohne Konto, die nur eine E-Mail-Adresse angegeben haben, werden über die Frist gelöscht; Auskunftsersuchen solcher Personen beantwortet die Bearbeitung aus der Liste.

## Einstellungen

`notifyemail`, `ratelimitip` (5), `ratelimitsite` (100), `minfilltime` (3 s), `mathchallenge` (aus), `retention` (730 Tage). 0 schaltet eine Grenze oder die Zeitprüfung aus.

## Versionsunterschiede (ADR-0012)

Alle genutzten Kern-APIs sind in 5.1, 5.2 und 5.3 gleich (geprüft an `origin/MOODLE_501_STABLE` bis `MOODLE_503_STABLE`): Hook `before_footer_html_generation` (`add_html`, `renderer`), Sperren über `\core\lock\lock_config::get_lock_factory()`, Hooks API mit Attributen `label` und `tags`, `core\clock`, Messaging API (`core\message\message`, `message_send`), `email_to_user`, Forms API (`repeat_elements`, `date_selector`), `admin_setting_configduration::set_min_duration`, MUC-Anwendungscache, `core_external`, Privacy API, `\core\task\scheduled_task`. `classes/local/compat.php` kapselt Feature-Schlüssel, installierte Komponenten, MFA-Status, Theme der Website, Sperre, Sprachen und Uhr sowie die beiden Merkmale des Kern-Stands für den Vorschlag (`class_exists` von `core\authentication` ab 5.3 und `core\output\requirements\import_map` ab 5.2).

## Tests

- PHPUnit `local_ltqa11y_testsuite`: Versionierung, Pflichtangaben (auch BFSG), Normalisierung, Schema-Export gegen die Schema-Datei 1.1.0, Lesen von 1.0.0, Sprach-Rückfall, Vorschlag mit Hook und Bedingungen je Theme und Kern-Stand, Link am Seitenende (nur mit veröffentlichter Erklärung und Feature an, Layouts, keine Geheimnisse in der Adresse, nicht im Fußbereich-Hook), Meldung ohne Anmeldung, Weiterleitungsschutz, Benachrichtigungen und Bündelung, Bestätigung höchstens einmal je Adresse und Tag ohne Namen im Kopf, Ereignisse ohne personenbezogene Daten, Bearbeitung, Aufbewahrung auch offener Meldungen, Spam-Schutz mit Einmal-Token, IPv6-/64-Netzen, Sperre und Grenze je Website, Web Services mit Rechten und Einmal-Token, Privacy Provider mit Metadaten, Export, Löschung der Beschreibung und Zuordnung über die E-Mail-Adresse, Installation, Deinstallation, Beobachter, Sprachdateien.
- Behat ohne JavaScript (`statement.feature`, `report.feature`): Veröffentlichen mit Vorschlag, Fehler bei fehlenden Pflichtangaben, Versionen, Fußlink mit und ohne Erklärung bzw. Feature, Meldung ohne Konto mit Einwilligung, anonyme Meldung mit abgewiesener fremder Adresse, Honeypot und Ratenbegrenzung, Rechenaufgabe bei erreichter Grenze je Website nur für Personen ohne Anmeldung, Bearbeitung und Rechte. Schaltflächen-Schritte sind auf `region-main` eingeschränkt.
- Behat mit JavaScript (`accessibility.feature`, nur in der CI, OP-7.Y01): axe für Erklärung, Formular mit Fehlern, Bestätigung, Editor, Liste und Einzelansicht in Boost (auch 320 Pixel) und `theme_ltq` hell und dunkel, jeweils aus Sicht der nutzenden Rolle: Gast und Lernende für Erklärung und Formular, Admin für Liste und Einzelansicht.

## Abgrenzungen und offene Punkte

- **Ein Klick (US-E18-005 AK3):** behoben in Runde 2 (QA-Y0.1.0-006); der Link steht sichtbar am Ende des Inhalts jeder Seite. Ob Nutzende ihn dort erwarten, prüft der Nutzertest (OP-7.Y02).
- **Selbstmeldung der Plugins (US-E18-005 AK2):** Der Hook `known_limitations` steht allen Plugins offen; die Abweichungen von `theme_ltq` und des Kerns meldet vorerst dieses Plugin. Die Verlagerung in `theme_ltq` ist ein offener Punkt (OP-7.Y06).
- **Recht (BFSG, BITV 2.0):** Felder nach § 14 mit Anlage 3 BFSG und § 4 BITV 2.0 sind ab Schema 1.1.0 vorhanden; Wortlaut, Vollständigkeit und Vorbelegungen prüft die Rechtsabteilung (OP-7.Y03).
- **Prüfbericht des Releases (US-E18-005 AK1):** Der externe Konformitätsbericht ist US-E18-012 (R2); bis dahin trägt die Admin Stand, Maßstab und Methode selbst ein. Das Mapping WCAG zu EN 301 549 Kapitel 9 bis 11 als Datenbasis ist nicht enthalten (OP-7.Y04).
- **Rechtliche Freigabe:** Textbausteine sind nicht rechtlich geprüft (OP-7.Y03).
- **Kern-Protokoll:** Der Standard-Logstore speichert zu jedem Ereignis die IP-Adresse der Anfrage, auch bei anonymen Meldungen (Kernverhalten). Das Plugin selbst speichert keine Adresse (OP-7.Y05).
- **reCAPTCHA:** bewusst nicht genutzt (externer Dienst, OP-5.DA-09).
- **Usability:** Verständlichkeit von Formular, Bestätigung und Erklärung mit Screenreader und mit Menschen mit Behinderungen ist im Nutzertest zu prüfen (OP-7.Y02).
- Die JavaScript-Szenarien laufen nur in der CI; lokal ersetzt durch Playwright mit axe 4.13.0 und 4.10.3.
