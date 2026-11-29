# OP-5.MA-04, OP-5.MA-05, OP-5.DA-03, OP-5.DA-06, OP-5.DA-09: technische Produktentscheidungen

Stand: 2026-11-23 · Status: entschieden (technisch); OP-5.MA-04 enthält eine Empfehlung, die R-VK-01 berührt und deshalb die Freigabe des Auftraggebers braucht · Bezug: ADR-0007, ADR-0010, ADR-0012, ADR-0021, ADR-0023, ADR-0024, ADR-0026, [Gesamtarchitektur](../phase-5/01-gesamtarchitektur.md) Abschnitt 13, [Datenmodell und Schnittstellen](../phase-5/07-datenmodell-und-schnittstellen.md) Abschnitte 10, 11 und 14, US-E16-009, US-E18-006, US-E11-013, US-E28-007

## Methode und Quellenlage

- **Plugins:** offizielle Plugin-API (download.moodle.org/api/1.3/pluglist.php, Stand 2026-11-14) über das Phase-2-Werkzeug `plugin_evidence.py`, Suche nach „waitlist“, „waiting“ und „warteliste“ in Komponentenname und Name der API; Quellcode der Kandidaten (flacher Klon des Standardzweigs, Phase-2-Zwischenspeicher, Stand 2026-11-14).
- **Moodle-Kern:** github.com/moodle/moodle, Zweige MOODLE_500_STABLE und MOODLE_503_STABLE.
- **Pflegezeiträume:** Repository der Entwicklerdokumentation github.com/moodle/devdocs, Standardzweig (letzter Commit 2026-11-20), Dateien `data/versions.json` (Datenquelle der Release-Tabelle auf moodledev.io), `general/releases.md` und `general/releases/5.0/5.0.12.md`. moodledev.io und moodle.org selbst sind gesperrt; die Dateien sind die Quelle dieser Seiten. Gegenprobe über die Websuche (endoflife.date/moodle, Abruf 2026-11-23).
- Aufwände sind Schätzungen und als solche markiert.

## Ergebnis in Kürze

| ID | Entscheidung | Geänderte Stelle |
|---|---|---|
| OP-5.MA-05 | **C, Eigenentwicklung `enrol_ltqwaitlist`**, 12 PT (Spanne 9 bis 18, Schätzung), R2. Kein Drittplugin erfüllt ADR-0010; `enrol_bycategory` fehlt die Freigabe für 5.3 und es kennt kein automatisches Nachrücken (US-E16-009 AK2). | US-E16-009, Feld „Modul:“ |
| OP-5.DA-09 | Spam-Schutz der anonymen Barrieremeldung ohne externe Dienste: Ratenbegrenzung, Honeypot, signierter Zeitstempel als Pflichtparameter, optionale textbasierte Rechenaufgabe (Standard aus). Kein reCAPTCHA. 3 PT (2 bis 5, Schätzung) in `local_ltqa11y`. | US-E18-006, Hinweise |
| OP-5.DA-03 | Schemadateien unter `GPL-3.0-or-later OR CC0-1.0` statt nur CC0-1.0, gleiche Regel wie das Builder-Schema; OpenAPI-Ausgabe bleibt Apache-2.0. | ADR-0024, Entscheidung 5 und Konsequenzen |
| OP-5.DA-06 | Profil `ltq-compliance` bleibt; neue Story **US-E11-013** (Could, R2), abhängig vom Upstream-Vorschlag OP-5.DA-05. | US-E11-013 neu; ADR-0024, Konsequenzen |
| OP-5.MA-04 | Fakt: Sicherheitspflege von 5.0 endete am 5. Oktober 2026; 5.3 ist LTS mit Sicherheitspflege bis 1. Oktober 2029. Empfehlung: keine zweite Wartungslinie vor dem ersten Release; Zielmatrix zum MVP 5.3 LTS plus 6.x; zweite Linie erst, wenn nach dem ersten Release eine Kern-API von 6.x die gemeinsame Abdeckung mit 5.3 verhindert. | nur dieses Dokument (Freigabe R-VK-01 beim Auftraggeber) |

## 1 OP-5.MA-05: Warteliste US-E16-009

### 1.1 Kandidaten

Die API kennt zwei Komponenten mit Warteliste im Namen. Weitere Treffer gibt es nicht (Suche in `pluglist.json`, Felder `component` und `name`; die API liefert keine Beschreibungstexte).

| Kriterium ADR-0010, Nr. 1 | `enrol_bycategory` 1.4.2 | `enrol_waitlist` „4.5-b“ |
|---|---|---|
| kostenlos, GPL-kompatibel | ja; Lizenzdatei GPL-3.0, GPL-Kopf in 44 von 44 PHP-Dateien | kostenlos; keine Lizenzdatei, GPL-Kopf in 39 von 43 PHP-Dateien |
| Freigabe 5.0 bis 5.3 laut API | **nein**, nur 5.0, 5.1, 5.2 | **nein**, höchstens 4.5 |
| aktive Pflege | ja, Release 2026-07-27, letzter Commit 2026-07-23 | Release 2026-07-09, Commit 2026-05-12; Bugtracker außerhalb von GitHub |
| Privacy Provider | vorhanden und vollständig (`metadata\provider`, `plugin\provider`, `core_userlist_provider`, Export und Löschung für `enrol_bycategory_waitlist`); Tabelle `enrol_bycategory_token` nicht in den Metadaten | Metadaten vorhanden |
| keine CDNs oder Tracker | ja | ja |
| CI oder Tests | GitHub Actions, 6 PHPUnit-Dateien, kein Behat | weder CI noch Tests |
| Story-Bezug | teilweise, siehe 1.2 | teilweise |
| eigene Barrierefreiheitsprüfung | nicht durchgeführt | nicht durchgeführt |

Hinweis zur Datenlage: `plugin_evidence.py` meldet für `enrol_bycategory` „null_provider“, weil das Werkzeug nur nach dieser Zeichenkette sucht und sie im Docblock der Klasse steht („implementing null_provider“). Der Code in `classes/privacy/provider.php` implementiert dagegen den vollständigen Provider. Die Aussage in der Phase-2-Entscheidungsmatrix, der Provider erkläre fälschlich, es würden keine Daten gespeichert, trifft auf Version 1.4.2 nicht zu. Die Matrix ist nicht Teil dieses Pakets; die Korrektur ist als offene Frage F1 vermerkt.

### 1.2 Fachliche Passung von `enrol_bycategory`

- AK1 (Position auf der Warteliste): erfüllt; `waitlist::get_user_position()` und Sprachstring mit `waitlistposition`.
- AK2 (erste Person rückt automatisch nach, Benachrichtigung binnen 15 Minuten): **nicht erfüllt**. Das Plugin lädt bis zu 5 Personen (Einstellung `waitlistnotifycount`) per E-Mail ein; wer zuerst reagiert, erhält den Platz. Die Aufgabe `send_waitlist_notifications` läuft standardmäßig täglich um 14 Uhr (`db/tasks.php`). Der Zeitplan ist im Kern änderbar, das Einladungsmodell nicht.
- Zusätzlich bringt das Plugin eine Kategoriebedingung (Abschluss eines Kurses in einer Kategorie) und Gruppenschlüssel mit, die keine Story verlangt und die den Prüfumfang (Barrierefreiheit, Sicherheit) vergrößern.

### 1.3 Entscheidung

**C, Eigenentwicklung** als Einschreibe-Plugin `enrol_ltqwaitlist` (Namensschema ADR-0011, Nr. 1): Selbsteinschreibung mit Platzlimit, Warteliste mit Position, Nachrücken der ersten Person per Cron (AK2), Benachrichtigung über die Messaging API, Privacy Provider für Warteliste und Benachrichtigungsstand, Behat- und Barrierefreiheitstests nach US-E18-010.

Begründung: Beide Kandidaten verfehlen die Freigabe für 5.3 (ADR-0010, Nr. 1). Bei `enrol_bycategory` käme selbst nach einer 5.3-Freigabe ein abweichendes Nachrückmodell hinzu; es durch einen Beitrag zu ändern, wäre kein Fehlerbeitrag im Sinne von ADR-0010, Nr. 2, sondern ein Umbau der Kernidee des Plugins. Die Neubewertungsregel aus ADR-0010, Nr. 3 gilt für verbreitete Plugins; `enrol_bycategory` hat laut Marketplace 100 Installationen (Phase-2-Matrix).

**Aufwand (Schätzung):** 12 PT (Spanne 9 bis 18): Einschreibemethode mit Formular und Platzlimit 3, Warteliste und Nachrück-Task 3, Benachrichtigungen 1, Privacy Provider 1, Tests (PHPUnit, Behat) 2, Barrierefreiheit und Review 2. Release R2 wie die Story.

**Folgearbeit außerhalb dieses Pakets:** `enrol_ltqwaitlist` vor der ersten Zeile Code ins Namensregister der Gesamtarchitektur eintragen (ADR-0011, Konsequenzen) und den Hinweis zur offenen Komponentenzuordnung in der Gesamtarchitektur, Abschnitt 4, schließen.

## 2 OP-5.DA-09: Spam-Schutz der anonymen Barrieremeldung

### 2.1 Befund im Kern

- Das Formularelement `recaptcha` und `recaptchalib_v2.php` binden Google reCAPTCHA ein: `RECAPTCHA_API_URL` = `https://www.recaptcha.net/recaptcha/api.js`, `RECAPTCHA_VERIFY_URL` = `https://www.recaptcha.net/recaptcha/api/siteverify` (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade public/lib/recaptchalib_v2.php und public/lib/form/recaptcha.php; in MOODLE_500_STABLE unter lib/). Auch das Captcha-Element von `mod_feedback` nutzt dieses reCAPTCHA (Pfad public/mod/feedback/item/captcha/lib.php). Damit ist es nach ADR-0010 (keine externen Tracker) und dem Hosting ohne US-Dienste nicht zulässig.
- Eine allgemeine Ratenbegrenzung hat der Kern nicht. Es gibt nur `core_ai\rate_limiter` mit Zeitfenster von einer Stunde auf dem MUC-Cache `core/ai_ratelimit` (Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad ai/classes/rate_limiter.php bzw. public/ai/classes/rate_limiter.php). Die Klasse gehört zum KI-Subsystem; eine fremde Nutzung wäre eine Abhängigkeit auf internes Verhalten. Das Muster (Zähler je Schlüssel im Anwendungscache) übernehmen wir in `local_ltqa11y` mit eigener Cache-Definition.
- `getremoteaddr()` liefert die Client-Adresse unter Beachtung der Reverse-Proxy-Einstellungen (Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfad lib/moodlelib.php bzw. public/lib/moodlelib.php).
- **A-5.D07, anonymer Aufruf bestätigt (Code; Gesamtergebnis „teilweise“, weil der Kern keine Ratenbegrenzung hat, siehe [OP-5 Annahmen zum Kern](op-5-annahmen-kern.md), Abschnitt 3.7):** `lib/ajax/service-nologin.php` setzt `NO_MOODLE_COOKIES` und ruft `service.php` auf. `external_api::call_external_function()` weist bei `NO_MOODLE_COOKIES` nur Funktionen mit `loginrequired` ab; Funktionen mit `loginrequired = false` laufen ohne Sitzung und ohne Sesskey (Zweige MOODLE_500_STABLE und MOODLE_503_STABLE, Pfade lib/ajax/service-nologin.php, lib/external/classes/external_api.php bzw. unter public/). Folge: Die Funktion `local_ltqa11y_submit_report` ist ohne Formular direkt aufrufbar. Der Schutz muss deshalb serverseitig in der Funktion liegen, nicht nur im Formular. Ob die Ratenbegrenzung unter Last trägt, bleibt Teil des Security-Reviews in Phase 7.

### 2.2 Entscheidung

Alle Maßnahmen gelten nur für Meldungen ohne Anmeldung. Angemeldete Nutzer melden über die Sitzung (mit Sesskey) und unterliegen nur der Grenze je Nutzer.

| Maßnahme | Festlegung | Begründung |
|---|---|---|
| Ratenbegrenzung | Zähler im eigenen MUC-Anwendungscache, Zeitfenster 1 Stunde: höchstens 5 Meldungen je IP-Adresse (Schlüssel ist ein HMAC der Adresse, keine Klartext-IP im Cache), höchstens 50 anonyme Meldungen je Instanz; angemeldete Nutzer 10 je Stunde. Werte als Einstellung, Standardwerte sind Annahmen und werden in Phase 7 überprüft. | wirkt auch bei direktem Aufruf der Funktion; Instanzgrenze begrenzt verteilte Angriffe |
| Signierter Zeitstempel | Das Formular erhält beim Rendern ein Token aus Zeitpunkt, Zufallswert und HMAC mit einem Instanzgeheimnis. Die Funktion verlangt es als Pflichtparameter, weist es ab bei weniger als 3 Sekunden oder mehr als 2 Stunden Alter und nimmt es nur einmal an (verbrauchte Tokens im Cache bis Ablauf). | ohne Sitzung (`NO_MOODLE_COOKIES`) ist kein Sesskey verfügbar; das Token ersetzt ihn für diesen Zweck |
| Honeypot | ein zusätzliches Textfeld, per CSS verborgen, `aria-hidden="true"`, `tabindex="-1"`, `autocomplete="off"`. Ist es gefüllt, antwortet die Funktion wie bei Erfolg, speichert aber nichts. | für Menschen und Screenreader unsichtbar, keine zusätzliche Hürde |
| Rechenaufgabe | optional, Standard aus; als Text („Wie viel ist drei plus vier?“) mit beschriftetem Eingabefeld, keine Grafik. Einschalten nur bei nachgewiesenem Spam trotz der drei anderen Maßnahmen. | ein Rätsel ist selbst eine Barriere (kognitive Last; WCAG 2.2 lässt kognitive Tests mit Erfolgskriterium 3.3.8 schon bei der Anmeldung nur mit Alternative zu); der Kanal dient gerade Menschen, die auf Barrieren stoßen |
| Inhalt | Beschreibung höchstens 5.000 Zeichen, URL nur aus der eigenen `wwwroot`, keine Links im Text als anklickbare Ausgabe in der Benachrichtigung | verringert Nutzen für Linkspam |
| Protokoll | abgewiesene Versuche als Zähler im Metrik-Endpunkt (`tool_ltqmetrics`), ohne IP-Adresse | Alarm bei Angriffen ohne zusätzliche personenbezogene Daten |

**Aufwand (Schätzung):** 3 PT (Spanne 2 bis 5) in `local_ltqa11y`, innerhalb des MVP-Umfangs von US-E18-006.

## 3 OP-5.DA-03: Lizenz der Schemadateien

**Ausgangslage:** Empfehlung in 07, Abschnitt 14: CC0-1.0 wie Manifeste und Referenzdaten. ADR-0021, Punkt 3 legt für das Builder-Schema bereits `GPL-3.0-or-later OR CC0-1.0` fest und für die öffentliche API-Beschreibung Apache-2.0 (bestätigt in ADR-0026).

**Entscheidung:** Die Schemadateien des Registers (07, Abschnitt 10), der Ereigniskatalog `ltq-events` und die Profilbeschreibung `ltq-compliance` stehen unter **`GPL-3.0-or-later OR CC0-1.0`**. Die OpenAPI-Ausgabe von `tool_ltqapidocs` und darin eingebettete Schemata bleiben Apache-2.0 als öffentliche API-Beschreibung. Eintrag in ADR-0024, Entscheidung 5.

**Begründung für die Änderung gegenüber reinem CC0-1.0:**
- Die Schemata liegen in Moodle-Plugins, die unter GPL-3.0-or-later stehen und über das Plugin-Verzeichnis verteilt werden. Mit der Doppellizenz ist jede Datei im Plugin auch GPL-lizenziert; ob das Plugin-Verzeichnis reine CC0-Dateien in Plugins annimmt, ist nicht geprüft (Annahme, Richtlinien auf moodle.org gesperrt).
- Für Dritte ändert sich nichts gegenüber CC0-1.0: Sie wählen CC0-1.0 und bauen Importe und Exporte ohne Lizenzpflichten.
- Eine Regel für alle Schemata statt zweier Regeln (Builder-Schema und übrige) vereinfacht die REUSE-Kennzeichnung (05, Abschnitt 6).

## 4 OP-5.DA-06: xAPI-Statements aus Pflichtschulungen

**Entscheidung:** Das Profil `ltq-compliance` bleibt. Neue Story **US-E11-013 „Pflichtschulungsereignisse als xAPI-Statements“** (P04, Could, R2, Plugin) in E11; nächste freie ID nach US-E11-012.

**Begründung:**
- R-OS-03 nennt xAPI als offenen Standard, R-KI-10 Ereignisse und xAPI als Teil der KI-Readiness. Pflichtschulungsnachweise sind der Fall, in dem Organisationen Lerndaten neben Daten anderer Systeme auswerten (Bezug A09 Insights im Ökosystem).
- Die Quellereignisse existieren bereits im Ereigniskatalog: `assignment_created`, `assignment_completed`, `assignment_overdue`, `assignment_expired` von `local_ltqcompliance` (07, Abschnitt 7).
- R2 statt R1.5: Der Weg, eigene Transformer in `logstore_xapi` zu registrieren, ist ein Upstream-Vorschlag (OP-5.DA-05, Entwurf Nr. 8 in [Upstream-Vorschläge](op-5-upstream-vorschlaege.md); Release 5.4.0 von `logstore_xapi` enthält ihn nicht, Ansatzpunkt ist die für 6.0 geplante Umstellung laut Issue #911); ohne ihn wäre ein Fork nötig, den ADR-0010 ausschließt. Priorität Could, weil kein Must- oder Should-Ziel daran hängt.
- Verwerfen wurde geprüft: Das Profil verursacht nur Transformer und eine JSON-LD-Beschreibung; der Nutzen für Kunden mit LRS überwiegt. Erinnerungen, Eskalationen, Befreiungen und Team-Sicht bleiben ausgeschlossen (ADR-0007, ADR-0024, Entscheidung 7).

**Aufwand:** keine neue Schätzung in diesem Dokument; Transformer und Profilbeschreibung gehören zum R2-Umfang von `local_ltqxapi`. Annahme: unter 5 PT, Bestätigung in der R2-Planung.

## 5 OP-5.MA-04: Ende der Pflege von 5.0 und zweite Wartungslinie

### 5.1 Fakten

Quelle: github.com/moodle/devdocs, Standardzweig, Datei `data/versions.json` (Felder `releaseDate`, `generalEndDate`, `securityEndDate`, `isLTS`) und `general/releases.md`.

| Version | Veröffentlichung | Fehlerbehebungen bis | Sicherheitsfixes bis | LTS |
|---|---|---|---|---|
| 4.5 | 7. Oktober 2024 | 6. Oktober 2025 | 4. Oktober 2027 | ja |
| 5.0 | 14. April 2025 | 20. April 2026 | **5. Oktober 2026 (beendet)** | nein |
| 5.1 | 6. Oktober 2025 | 5. Oktober 2026 | 19. April 2027 | nein |
| 5.2 | 20. April 2026 | 19. April 2027 | 4. Oktober 2027 | nein |
| 5.3 | 5. Oktober 2026 | 4. Oktober 2027 | **1. Oktober 2029** | **ja** (`isLTS: true`) |
| 6.0 (geplant) | 19. April 2027 | 18. April 2028 | 18. Oktober 2028 | nein |
| 6.1 (geplant) | 4. Oktober 2027 | 3. Oktober 2028 | 3. April 2029 | nein |

- Die Release Notes zu 5.0.12 (12. November 2026, außerplanmäßig) enthalten nur eine Regressionskorrektur und stellen fest: „Security fixes are not applied to this version, as security support for 5.0.x ended on 5 October 2026“ (Datei `general/releases/5.0/5.0.12.md`). Der Zweig MOODLE_500_STABLE endet mit dem Commit „Moodle release 5.0.12“ vom 12. November 2026; MOODLE_503_STABLE steht auf 5.3.1 (Build 20261112) (github.com/moodle/moodle, Pfade version.php bzw. public/version.php).
- `general/releases.md` enthält noch den älteren Satz „The next LTS version will be Moodle 5.3“; maßgeblich ist der Datensatz `isLTS: true` für 5.3. endoflife.date nennt ebenfalls den 1. Oktober 2029 als Ende der Sicherheitspflege von 5.3.

### 5.2 Bewertung

- 5.0 erhält seit dem 5. Oktober 2026 keine Sicherheitsfixes mehr. Ein Betrieb von Kundeninstanzen auf 5.0 ist damit aus Sicherheitssicht nicht mehr vertretbar (Bewertung; gilt für jede Version ohne Sicherheitspflege).
- Der Releaseplan setzt den Start beispielhaft auf 2027-01-04 und das erste Release (Option B, 10 Personen) bei rund 16 Monaten, also etwa Mai 2028 (08, Abschnitte 6 und 7, Annahme A-8.09). Zu diesem Zeitpunkt haben 5.0, 5.1, 5.2 und 4.5 keine Sicherheitspflege mehr und 6.0 läuft im Oktober 2028 aus. Gepflegt sind dann 5.3 LTS, 6.1 und die Folgeversionen.
- ADR-0012, Punkt 2 spaltet eine zweite Linie ab, wenn eine Version nicht mehr per Feature Detection abdeckbar ist, spätestens wenn 5.0 die Matrix verlässt oder 6.0 eine inkompatible API erzwingt. Eine Wartungslinie dient installierten Kunden. Vor dem ersten Release gibt es keine Installation, die eine zweite Linie bräuchte.

### 5.3 Empfehlung

1. **Keine zweite Wartungslinie vor dem ersten Release.** Bis dahin bleibt es bei einem Code-Stand je Komponente (ADR-0012, Punkt 1).
2. **Zielmatrix zum ersten Release: 5.3 LTS und die dann gepflegten 6.x-Versionen.** 5.0 verlässt Ring 1 der CI sofort nach Freigabe durch den Auftraggeber (ADR-0023: Ring 1 schrumpft auf 18 Jobs; ADR-0012, Punkt 9: PHP-Sprachstand über 8.2 möglich, Punkt 4 und 7: 5.0-Weichen entfallen). 5.1 und 5.2 verlassen die Matrix spätestens mit dem Ende ihrer Sicherheitspflege (19. April 2027 bzw. 4. Oktober 2027). Das berührt R-VK-01 („Moodle 5.0, 5.1, 5.2, 5.3 LTS“) und braucht deshalb die Entscheidung des Auftraggebers (offene Frage F2).
3. **Zweite Wartungslinie erst nach dem ersten Release**, und zwar für 5.3 LTS, sobald eine 6.x-Version eine Kern-API ändert, die die Kompatibilitätsschicht nicht mehr überbrückt. Frühwarnung ist der nicht blockierende Lauf gegen main (ADR-0012, Punkt 10; US-E29-012). Die 5.3-Linie endet mit der Sicherheitspflege von 5.3 am 1. Oktober 2029. Höchstens zwei aktive Linien bleiben die Regel.
4. Wird R-VK-01 unverändert beibehalten, bleibt 5.0 in der Matrix, und die zweite Linie ist nach ADR-0012, Punkt 2 nicht ausgelöst; dann gilt für Instanzen auf 5.0 bis 5.2 ein Hinweis im Vertrag, dass der Kern keine Sicherheitsfixes mehr erhält.

## 6 Verbleibende offene Fragen

| Nr. | Frage | Zuständig |
|---|---|---|
| F1 | Phase-2-Entscheidungsmatrix: Prüferkorrektur zu `enrol_bycategory` („null_provider“) richtigstellen und `plugin_evidence.py` so ändern, dass es den Provider an implementierten Schnittstellen statt an der Zeichenkette erkennt | Pflege Phase 2 |
| F2 | R-VK-01: 5.0 (und mit Ablauf 5.1, 5.2) aus der unterstützten Matrix nehmen, Zielmatrix 5.3 LTS plus 6.x | Auftraggeber |
| F3 | Namensregister und Abschnitt 4 der Gesamtarchitektur um `enrol_ltqwaitlist` ergänzen | Moodle-Architekt |
| F4 | Grenzwerte der Ratenbegrenzung (5 je IP, 50 je Instanz, 10 je Nutzer und Stunde) im Security-Review und Lasttest bestätigen | Security-Lead, Phase 7 |
| F5 | Aufnahme reiner CC0-Dateien in Plugins des Plugin-Verzeichnisses klären, sobald moodle.org erreichbar ist (betrifft nur die Begründung, nicht die Doppellizenz) | Lizenz |
