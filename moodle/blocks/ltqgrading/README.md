# block_ltqgrading: Zu bewerten

Block der Suite für Lehrende: auf dem Dashboard die Aktivitäten mit offenen Bewertungen über alle Kurse, in denen die Person bewerten darf („Lehrenden-Dashboard mit offenen Bewertungen“, US-E02-006). Je Aktivität stehen die Zahl offener Abgaben, die älteste offene Abgabe und die Frist; ein Klick öffnet bei Aufgaben und Tests die Bewertungsansicht der ersten offenen Abgabe. Foren öffnen die Forumsseite mit dem Bewerter des Kerns, die Bewertung braucht dort einen zweiten Klick (Abweichung von AK2, Risikoakzeptanz ausstehend, OP-7.G02). Der Block liest nur Kerndaten und legt keine Tabellen an.

Stand: Version 0.1.0, Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für den Feature-Schlüssel `block_ltqgrading`.
- Ordner nach `public/blocks/ltqgrading` kopieren und `php admin/cli/upgrade.php` ausführen.
- Den Block auf dem Dashboard hinzufügen (für alle über „Website-Administration > Darstellung > Standard-Dashboard“, Bereich Inhalt). Er ist nur auf dem Dashboard erlaubt, je Seite einmal, und hat keine eigenen Einstellungen (`has_config` falsch, kein `settings.php`, kein `edit_form.php`).

## Was als offen zählt (Quellen)

| Aktivität | Recht | Offen ist | Zählung | Bewertungsansicht (AK2) |
|---|---|---|---|---|
| Aufgabe (`mod_assign`) | `mod/assign:grade` | letzter Versuch mit Status „eingereicht“ und ohne Bewertung, mit Bewertung, die älter ist als die Abgabe, oder bei Bewertung mit Skala mit nicht gesetzter Bewertung (-1); wie `assign::count_submissions_need_grading_with_groups()` des Kerns, also auch weitere Versuche nach Wiedereröffnung. Bei Bewertung mit Punkten gilt eine Abgabe mit Feedback ohne Note wie im Kern als bewertet | Abgaben; Teamabgaben einmal je Team, offen bis ein Mitglied eine aktuelle Bewertung hat und nur, solange mindestens ein Mitglied aktiv eingeschrieben und nicht gesperrt ist | Bewerter der Aufgabe (`action=grader`) mit der ältesten offenen Abgabe; bei anonymer Bewertung mit Teilnehmernummer (`blindid`), bei Teamabgaben mit einem Mitglied des Teams |
| Test (`mod_quiz`) | `mod/quiz:grade` | beendeter Versuch, dessen Summe fehlt, weil eine Frage von Hand zu bewerten ist (`quiz_attempts.sumgrades` leer); Vorschauen zählen nicht | Versuche | manuelle Bewertung des Tests mit der ersten zu bewertenden Frage des ältesten Versuchs, älteste zuerst (`mode=grading`, `slot`, `qid`, `grade=needsgrading`, `order=date`) |
| Forum mit Bewertung des ganzen Forums (`mod_forum`, `grade_forum`) | `mod/forum:grade` | Person mit Beiträgen ohne Forumsbewertung, mit leerer Bewertung oder mit einem Beitrag nach der letzten Bewertung | Teilnehmende | Forumsseite; der Bewerter des Kerns („Bewerten“) öffnet sich nur von dort (siehe Abgrenzungen) |

Für alle Quellen gilt:

- nur Kurse mit aktiver Einschreibung der Person, die sie sehen darf, und in denen das Flag an ist;
- nur Aktivitäten, die die Person bewerten darf (Recht im Kontext der Aktivität, Überschreibungen wirken) und sieht: sichtbar in einem sichtbaren Abschnitt, verborgene nur mit `moodle/course:viewhiddenactivities`; verborgene Aktivitäten tragen den Hinweis „Für Teilnehmende verborgen“;
- nur Teilnehmende mit aktiver Einschreibung im Kurs und einem Konto, das weder gelöscht noch gesperrt ist; Personen mit einer Rolle im Kurs, die selbst bewerten darf (z. B. Lehrende, die im Forum schreiben), zählen nicht;
- getrennte Gruppen (auch erzwungen über den Kurs): ohne `moodle/site:accessallgroups` nur Teilnehmende bzw. Teamabgaben der eigenen Gruppen, innerhalb der Gruppierung der Aktivität;
- Sortierung nach der ältesten offenen Abgabe (AK1), dann nach Frist (ohne Frist zuletzt), Kurs und Name.

**Zustände:** Einträge mit Zusammenfassung („5 zu bewerten in 3 Aktivitäten“); „Alles bewertet“ für Lehrende ohne offene Bewertung; kein Inhalt und damit kein Block für Personen, die in keinem Kurs bewerten dürfen (AK3), für Gäste und bei ausgeschaltetem Flag (AK4).

## Weitere Quellen über den Hook

Weitere Aktivitätsmodule binden sich über den Hook `block_ltqgrading\hook\source_registration` an (neutraler Erweiterungspunkt, ohne Änderung des Blocks). Eine Quelle erweitert `block_ltqgrading\local\source\source` und liefert Modulname, Recht, Einheit der Zählung, eine Zählung für viele Aktivitäten in einer Abfrage (`count_open()`) und den Link zur ersten offenen Abgabe (`get_grading_url()`). Die Basisklasse bietet die SQL-Bausteine für aktive Einschreibung, Ausschluss von Bewertenden und getrennte Gruppen. Beispiel in `db/hooks.php` eines Plugins:

```php
$callbacks = [
    [
        'hook' => \block_ltqgrading\hook\source_registration::class,
        'callback' => [\mod_example\local\hook_callbacks::class, 'grading_sources'],
    ],
];
```

Der Block registriert seine eigenen Quellen mit Vorrang; eine zweite Quelle für dasselbe Modul wird übersprungen. Jeder Rückruf läuft in einer eigenen Fehlergrenze. Quellen deaktivierter Module entfallen.

## Darstellung und Barrierefreiheit

- Blocktitel H3 (Kern), Zusammenfassung als Text, Aktivitäten als geordnete Liste.
- Jeder Eintrag ist ein Link mit mindestens 44 Pixel Höhe; der zugängliche Name enthält Aktivität, Zahl offener Abgaben, Kurs, Typ, Hinweis auf Verbergen, älteste Abgabe und Frist. Zahlen und Daten stehen als Text, Farbe und Schriftstärke ergänzen nur.
- Die ersten fünf Einträge sind sichtbar, weitere liegen in einem `details`-Element („N weitere Aktivitäten anzeigen“), das mit Enter und Leertaste und ohne JavaScript funktioniert. Der Block braucht kein JavaScript.
- Keine Namen von Teilnehmenden in der Liste; auch der Web Service liefert keine.
- Bis 320 Pixel ohne waagerechtes Scrollen.
- Farben aus den Tokens von `theme_ltq` (hell und dunkel), sonst aus den Bootstrap-Variablen von Boost, zuletzt statische Werte.

## Web Service

`block_ltqgrading_get_items` (AJAX, lesend, Anmeldung nötig, ohne Dienst):

| Parameter | Bedeutung |
|---|---|
| `page`, `perpage` | Paginierung ab 0, Standard 50, 1 bis 500 Einträge je Seite (07, Abschnitt 6.3) |

Rückgabe: `state` (`items`, `empty`, `notgrader`), `total` (offene Abgaben, Versuche und Teilnehmende zusammen), `activities` und `items` (Aktivität, Kurs, Name und Kursname als Text, Modul, Einheit, Zahl, älteste Abgabe und Frist in Unix-Zeit, Sichtbarkeit, Link zur ersten offenen Abgabe über `open.php`). Es gibt keinen Parameter für eine andere Person; geliefert werden immer die Daten der aufrufenden Person. Bei ausgeschaltetem Flag Fehler `featuredisabled`, bei ungültiger Seite oder Seitengröße `invalid_parameter_exception`, für Gäste `require_login_exception`.

## Bewertungsansicht in 1 Klick (`open.php`)

Die Einträge verlinken auf `blocks/ltqgrading/open.php?cmid=…`. Die Seite prüft Anmeldung und Zugriff auf die Aktivität (`require_login()`), Flag und Bewertungsrecht, ermittelt die erste offene Abgabe zum Zeitpunkt des Klicks (auch wenn die Liste aus dem Cache kommt) und leitet in die Bewertungsansicht weiter. Ist inzwischen nichts mehr offen, öffnet sich die Übersicht der Abgaben bzw. die manuelle Bewertung.

## Cache und Leistung

MUC-Definitionen (Anwendung):

- `block_ltqgrading/items`: ein Eintrag je Person mit dem Ergebnis, der Signatur der Kurse und den Stempeln der Kurse.
- `block_ltqgrading/courses`: ein Stempel je Kurs.

Invalidierung:

- **Stempel je Kurs:** Ereignisse von Abgaben, Versuchen, Beiträgen und Bewertungen setzen einen neuen Stempel für ihren Kurs: `assessable_submitted`, `assessable_uploaded` (auch neue Forumsbeiträge), `submission_status_updated`, `submission_removed`, `submission_graded`, `user_graded`, `attempt_submitted`, `attempt_deleted`, `question_manually_graded`, `attempt_regraded`, `post_deleted`, `discussion_deleted`. Alle Bewertenden des Kurses erhalten so beim nächsten Aufruf eine neue Liste, ohne Schleife über sie.
- **Teilnehmende und Gruppen:** `user_enrolment_created`, `_updated`, `_deleted`, `role_assigned`, `role_unassigned`, `group_member_added`, `group_member_removed` setzen den Stempel des Kurses und löschen den Eintrag der betroffenen Person; `user_deleted` löscht ihren Eintrag.
- **Konten:** `user_updated` (z. B. Sperrung) setzt die Stempel aller Kurse der Person (eine Abfrage für die Kurse) und löscht ihren Eintrag.
- **Rechte und Gruppen ohne betroffene Einzelperson:** `capability_assigned`, `capability_unassigned` (Overrides; Rollendefinitionen lösen diese Ereignisse im Systemkontext aus), `group_deleted`, `grouping_group_assigned`, `grouping_group_unassigned` setzen den Stempel des Kurses; liegt der Kontext über der Kursebene (System, Kursbereich), werden alle Einträge und Stempel geleert.
- **Signatur:** Kurs-ID, Cache-Revision (ändert sich bei jeder Änderung an Kurs, Abschnitten und Aktivitäten, z. B. Verbergen oder Gruppenmodus), Sichtbarkeit, Zustand des Feature-Flags je Kurs (auch über Kursbereich und Instanz) und Sprache.
- **Höchstalter:** 5 Minuten, damit Einschreibezeiträume und Änderungen ohne Ereignis nachziehen.

Abfragen ohne Block-Cache (Leistungstest, PostgreSQL 17): Kurse der Person (1), Kontexte aller Kandidaten (1) und je Quelle eine Zählabfrage über alle Aktivitäten (Aufgaben, Tests, Foren: 3), zusammen 5; die aktivierten Module und die Kursstruktur kommen aus Caches des Kerns. Bis zur Reparaturrunde lud der Block die Kontexte als Record-Set, das auf PostgreSQL als drei Anweisungen (Cursor) zählte; daher die früher gemessenen 7 Abfragen. Dynamische Daten der Aktivitäten (`cm_info::$uservisible`, `get_name()`) werden nicht gelesen, weil `mod_assign` dafür je Aktivität den Kurs liest; den Namen liefert die Zählabfrage. Mit Cache bleibt 1 Abfrage (Kurse der Person für die Signatur). Der Leistungstest `tests/performance_test.php` prüft, dass eine Person in 50 Kursen mit 200 bewertbaren Aktivitäten nicht mehr Abfragen braucht als in 5 Kursen.

Datenvolumen: Die Forenquelle fasst die Beiträge zuerst je Forum und Person zusammen (nur Beiträge nach der letzten Bewertung) und prüft Einschreibung, Rolle und Gruppen danach einmal je Person und Forum statt je Beitrag. Gemessen auf PostgreSQL 17 mit einem Kurs, 300 Teilnehmenden, 3 Aufgaben mit je 300 Abgaben und 5 Foren mit je 5.000 Beiträgen: 5 Abfragen, 29 ms ohne Block-Cache (Aufgaben 6 ms, Foren 21 ms). MariaDB ist lokal nicht verfügbar; der Nachweis dort folgt mit dem CI-Lauf (OP-7.G03).

## Feature-Flag

Schlüssel `block_ltqgrading` (ADR-0013), ab Werk an, schaltbar auf Instanz-, Kursbereichs- und Kursebene. Aus auf Instanzebene: Der Block hat keinen Inhalt und erscheint ohne Fehler nicht (AK4), der Web Service meldet `featuredisabled`. Aus in einem Kurs oder Kursbereich: Dessen Aktivitäten fehlen in der Liste; `open.php` meldet `featuredisabled`.

## Datenschutz (Muster P0)

`null_provider`: keine Tabellen, keine Nutzerpräferenzen. Der Block liest Abgaben, Versuche, Beiträge und Bewertungen des Kerns und hält höchstens 5 Minuten je bewertender Person nur Zahlen je Aktivität im Anwendungs-Cache, ohne Namen oder Kennungen von Teilnehmenden. Deinstallation entfernt die Flags der Steuerkonsole; Blockinstanzen, Recht, Cache-Definitionen, Beobachter, Hook-Rückrufe und Web Service entfernt der Kern.

## Versionsunterschiede (ADR-0012)

`classes/local/compat.php`: Hook-Rückrufe über `get_callbacks_for_hook()`, Uhr aus dem DI-Container, Löschen von Aktivitäten in Tests (`cmactions::delete()` ab 5.2, sonst `course_delete_module()`), Ändern von Konten in Tests (`\core\user::update_user()` ab 5.3, sonst `user_update_user()`). Alle genutzten Tabellen, Spalten, Ereignisse und Methoden des Kerns sind in 5.1, 5.2 und 5.3 gleich.

## Abgrenzungen

- **Forum (AK2):** Der Bewerter des ganzen Forums ist im Kern ein Dialog, der sich nur über die Schaltfläche „Bewerten“ der Forumsseite öffnet; es gibt keine URL dafür. Der Eintrag öffnet die Forumsseite, die Bewertung braucht dort einen zweiten Klick. Das ist eine Abweichung von AK2; die Risikoakzeptanz der Produktleitung steht aus (OP-7.G02). Bewertungen einzelner Beiträge (Ratings) zählen nicht als offene Bewertung.
- **Test (AK2):** Der Eintrag öffnet die manuelle Bewertung der ersten offenen Frage, gefiltert auf „zu bewerten“, älteste Versuche zuerst; dort stehen alle offenen Versuche dieser Frage.
- **Teamabgaben:** Ein Team zählt als offen, solange kein Mitglied eine aktuelle Bewertung hat (Bewertung für alle Teammitglieder ist der Standard des Kerns). Teilnehmende ohne Gruppe bilden das Standardteam; für sie gilt die Gruppenzugehörigkeit im Kurs, nicht nur in der Gruppierung der Teamabgabe.
- **Bewertende ohne Einschreibung** (z. B. Rolle nur im Kursbereich) sehen nur Kurse, in die sie eingeschrieben sind.
- **Ausschluss von Bewertenden:** maßgeblich sind Rollen im Kurskontext, deren Definition das Bewertungsrecht erlaubt; Überschreibungen auf Aktivitätsebene werden dafür nicht ausgewertet.
- **Zugangsvoraussetzungen** einer Aktivität wirken für Teilnehmende; Bewertende sehen eingeschränkte Aktivitäten wie auf der Kursseite des Kerns.
- **Auslösen des Hooks `source_registration`:** Der Block liest die Rückrufe über `get_callbacks_for_hook()` des Hook-Managers und ruft jeden in einer eigenen Fehlergrenze auf, damit eine fehlerhafte Quelle die übrigen nicht verhindert; `local_ltqconsole` löst `feature_registration` ebenso aus. `\core\hook\manager::dispatch()` bricht beim ersten Fehler ab. Die Umstellung auf `dispatch()` mit Fehlerbehandlung je Quelle ist offen (OP-7.G04).
- App-Unterstützung über `db/mobile.php` folgt mit US-E04-011 (R1.5); der Web Service ist vorbereitet.

## Tests

- PHPUnit: `vendor/bin/phpunit --testsuite block_ltqgrading_testsuite` (Quellen, Rechte, Sichtbarkeit, Gruppen, Teamabgaben, Tests, Foren, Sortierung, Zustände, Hook, Cache und Invalidierung, Web Service, Ausgabe, Leistung, Privacy, Lebenszyklus).
- Behat ohne JavaScript: `dashboard.feature`; mit JavaScript und axe: `accessibility.feature` (Boost auch bei 320 Pixel, Tastatur, `theme_ltq` hell und dunkel, ohne `theme_ltq` übersprungen).
