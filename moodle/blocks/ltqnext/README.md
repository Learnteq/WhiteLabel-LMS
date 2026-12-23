# block_ltqnext: Als Nächstes und Weiter lernen

Block der Suite für Lernende: auf dem Dashboard die nächsten offenen Aktivitäten über alle Kurse („Als Nächstes“, US-E02-001), auf der Kursseite der Fortschritt und die Schaltfläche „Weiter lernen“ bzw. „Kurs starten“ (US-E03-001). Der Block liest nur Kerndaten (Completion API, Kalender-API, Log-Store) und legt keine Tabellen an.

Stand: Version 0.1.0, Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001) für den Feature-Schlüssel `block_ltqnext`.
- Ordner nach `public/blocks/ltqnext` kopieren und `php admin/cli/upgrade.php` ausführen.
- Den Block auf dem Dashboard (Standard-Dashboard unter „Website-Administration > Darstellung > Standard-Dashboard“, Bereich Inhalt) und in Kursen hinzufügen. Er ist je Seite einmal erlaubt und hat keine eigenen Einstellungen (`has_config` falsch, kein `edit_form.php`).

## Regeln

**Dashboard (US-E02-001 AK1):**

1. Zuerst offene Aktivitäten mit Frist aus den Aktionsereignissen des Kalenders (`core_calendar\local\api::get_action_events_by_timesort()`), sortiert nach Frist. Überfällige Fristen stehen damit oben und bleiben 7 Tage nach Fristende in der Liste (offene Designfrage 2 aus Screen 02). Höchstens 12 Fristen werden übernommen (`finder::EVENT_LIMIT`). Verwirft der Block Ereignisse (z. B. aus Kursen, in denen die Person lehrt, oder von Aktivitäten, die auf der Kursseite verborgen sind), liest er weitere Seiten zu je 12 Ereignissen, höchstens 3 (`finder::EVENT_PAGES`), damit spätere eigene Fristen nicht verdrängt werden und die Zahl der Abfragen nicht mit der Kursanzahl wächst.
2. Danach je Kurs die Aktivität, an der die Person weitermacht, in der Reihenfolge der Kurse auf „Meine Kurse“ (Einstellung `navsortmycoursessort`): in Kursen mit Aktivitätsabschluss die nächste offene Aktivität, in Kursen ohne Abschluss die zuletzt besuchte bzw. die erste Aktivität. Jede Aktivität erscheint nur einmal.
3. Nur aktive Einschreibungen in sichtbaren Kursen, nur Kurse, in denen die Person Lernende ist (`moodle/course:isincompletionreports`, wie der Kern für verfolgte Personen) und in denen das Feature-Flag an ist (Kurs, Kursbereich, Instanz), nur Aktivitäten, die sichtbar, verfügbar (Voraussetzungen, Gruppen) und auf der Kursseite angezeigt sind; abgeschlossene Aktivitäten (Zustand abgeschlossen oder bestanden) fallen weg.

**Weiter lernen (US-E03-001):**

- Zuletzt besuchte offene Aktivität aus dem Log-Store (nur lesend, AK1), Quelle `continue` („Weiter, wo Sie aufgehört haben“). Ist sie abgeschlossen oder nicht mehr verfügbar, oder gibt es keinen Besuch, aber abgeschlossene Aktivitäten, die nächste offene Aktivität danach in der Reihenfolge der Kursseite (Unterabschnitte stehen an der Stelle ihres Moduls), danach wieder vom Anfang; Quelle `next` („Nächste offene Aktivität“), weil die Person sie noch nicht besucht hat.
- Ohne Besuch und ohne abgeschlossene Aktivität: „Kurs starten“ mit der ersten Aktivität des Kurses (AK2).
- Ohne Aktivitätsabschluss: kein Fortschritt und kein Leerraum, „Weiter lernen“ zur zuletzt besuchten Aktivität bzw. „Kurs starten“ (AK3).
- Fortschritt: abgeschlossene von allen Aktivitäten mit Abschluss, die die Person auf der Kursseite sieht, wie `completion_info::get_user_activities_with_completion()` des Kerns, abgerundet in Prozent. Voraussetzungen ohne Bedingungen auf Personenlisten (z. B. Abschluss einer anderen Aktivität, Datum) schließen niemanden aus; nur für Bedingungen auf Gruppen, Gruppierungen oder Profilfelder wird die Prüfung des Kerns (`info_module::filter_user_list()`) aufgerufen.
- Ohne aktivierten Log-Store mit SQL-Zugriff gilt die Reihenfolge der Kursseite.

**Zustände:** Einträge (`items`); „Alles erledigt“ mit Link zum Kurskatalog (`alldone`, AK2), nur wenn die Person in mindestens einem Kurs mit Aktivitätsabschluss lernt und nichts offen ist; „Noch keine Kurse“ mit Link zum Kurskatalog (`nocourses`). Ohne Kurs, in dem die Person lernt (z. B. nur Lehrende, oder das Flag ist in allen ihren Kursen aus), `nolearning`; ohne Aktivität, die sich öffnen lässt, `empty`. In beiden Fällen bleibt der Block leer und wird nicht angezeigt. Gäste sehen nichts.

## Darstellung und Barrierefreiheit (Screens 02, 03, 10)

- Blocktitel H3 (Kern), Aktivität des ersten Eintrags H4, Überschrift „Weitere Aktivitäten“ H4.
- Hauptaktion „Weiter lernen“ bzw. „Kurs starten“ mit 48 px Höhe; der zugängliche Name beginnt mit dem sichtbaren Text und nennt danach Aktivität, Kurs und Frist (AK3, WCAG 2.5.3).
- Weitere Einträge als geordnete Liste; jeder Link enthält Aktivität, Kurs, Typ und Frist. Fristen stehen als Text („Frist …“, „Überfällig seit …“), Farbe ergänzt nur.
- Fortschritt als Text, der Balken ist für Hilfsmittel ausgeblendet.
- „Weitere Aktivitäten“ ist eine Schaltfläche mit `aria-expanded` (Enter und Leertaste); ohne JavaScript speichern Formulare die Präferenz (`preferences.php`, mit `sesskey`). Bis 320 px ohne horizontales Scrollen, Hauptaktion dann in voller Breite.
- Farben aus den Tokens von `theme_ltq` (hell und dunkel), sonst aus den Bootstrap-Variablen von Boost.

## Kursseite und Kurs-Header

US-E03-001 AK1 (Must, MVP) verlangt Fortschritt und „Weiter lernen“ im Kurs-Header. Screen 03, Abschnitt 9, ordnet den Kurs-Header (T11 `core/full_header` über `theme_ltq\output\core_renderer`) dem MVP zu; nur der Slot `coursehome` oberhalb der Abschnitte ist R2. Seit `theme_ltq` 0.2.0 (Inkrement 15, OP-7.N02 erledigt) zeigt das Theme Fortschritt und „Weiter lernen“ bzw. „Kurs starten“ im Kurs-Header für Lernende; die Daten kommen aus `\block_ltqnext\local\store::course($course)`, also dieselben wie im Block, die Darstellung aus dem Template `theme_ltq/course_header`. Das Theme prüft dabei das Feature `block_ltqnext` und ob der Block aktiviert ist; der Block muss dafür nicht im Kurs stehen.

Mit Boost oder einem anderen Theme bleibt der Block der Weg zu „Weiter lernen“ auf der Kursseite:

- Der Block muss dann in jedem Kurs vorhanden sein. Für neue Kurse über die Standardblöcke des Kerns, z. B. in `config.php`: `$CFG->defaultblocks_override = 'ltqnext';` (gilt für alle Kursformate und ersetzt die übrigen Standardblöcke; die Liste vor dem Doppelpunkt gilt für die Region `side-pre`, die Blockleiste von Boost); für bestehende Kurse über das Hinzufügen des Blocks in der Kursvorlage oder je Kurs.
- In Boost ist die Blockleiste beim ersten Aufruf geschlossen; der Block ist dann erst nach dem Öffnen sichtbar. Boost merkt sich den Zustand je Person (Kern-Präferenz `drawer-open-block`).
- Mit `theme_ltq` ist der Block auf der Kursseite nicht mehr nötig; steht er dort, zeigt er zusätzlich die weiteren offenen Aktivitäten und die nächste Frist.

## Persönlicher Fortschritt (US-E08-005)

- **Meilensteine (AK1 bis AK3):** Beim Öffnen der Kursseite meldet eine Mitteilung des Kerns einmalig 25, 50, 75 oder 100 %, auch ohne Block im Kurs (Hook `before_http_headers`, gleiches Feature-Flag). Übersprungene Meilensteine werden nicht nachgeholt. Bei reduzierter Bewegung schaltet Bootstrap die Einblendung ab.
- **Eigenes Zieldatum (AK4 bis AK6):** Der Block auf der Kursseite zeigt „Im Plan“ oder „x Aktivitäten hinter Ihrem Plan“; Festlegen, Ändern und Entfernen über ein Formular ohne JavaScript. Ohne Zieldatum erscheint nur das eingeklappte Angebot. Anders als Fortschritt und „Weiter lernen“ steht das Zieldatum nicht im Kurs-Header von `theme_ltq`: Dafür muss der Block im Kurs stehen.
- **Rechenregel:** Die beim Festlegen offenen Aktivitäten werden gleichmäßig auf die Zeit bis zum Ende des Zieltags verteilt. Rückstand = jetzt offene Aktivitäten minus der nach Plan noch zulässigen (aufgerundet). Später hinzugefügte Aktivitäten zählen zum Rückstand.
- **Sichtbarkeit:** private Nutzerpräferenzen, nicht per Web Service änderbar, nicht in Berichten und im Cache; bei „Anmelden als“ in der Oberfläche weder sichtbar noch änderbar. Lesbar bleiben sie dabei, wie alle Nutzerpräferenzen, über den Kern-Web-Service `core_user_get_user_preferences` (ebenso für die Website-Administration). Kurssicherungen **mit Nutzerdaten** (Recht `moodle/backup:userinfo`) enthalten wie alle Nutzerpräferenzen des Kerns auch diese.

## Web Service

`block_ltqnext_get_items` (AJAX, lesend, Anmeldung nötig, ohne Dienst):

| Parameter | Bedeutung |
|---|---|
| `courseid` | 0 für das Dashboard, sonst ein Kurs (Zugriff wird mit `validate_context()` geprüft) |
| `page`, `perpage` | Paginierung ab 0, Standard 50, 1 bis 500 Einträge je Seite (07, Abschnitt 6.3) |

Rückgabe: `mode`, `state` (`items`, `alldone`, `nocourses`, `nolearning` oder `empty`), `total`, `items` (Aktivität, Kurs, Name als Text, Link, Frist in Unix-Zeit, `overdue`, nächster Schritt, Quelle `deadline`, `continue`, `start` oder `next`), `courses` (Fortschritt) sowie `nextdue` und `nextduetime` für die Kursseite. Es gibt keinen Parameter für eine andere Person; geliefert werden immer die Daten der aufrufenden Person. Gäste werden abgewiesen (`require_login_exception`), auch in Kursen mit Gastzugang, weil sich alle Gäste ein Konto teilen. Bei ausgeschaltetem Flag Fehler `featuredisabled` (Dashboard: Instanzebene; Kurse mit ausgeschaltetem Flag fehlen in der Liste; Kursseite: Kursebene).

## Cache und Leistung

MUC-Definitionen `block_ltqnext/items` (Anwendung, ein Eintrag je Person) mit drei Teilen: Fristen, Dashboard, die letzten 20 Kursseiten; `block_ltqnext/courses` (Anwendung, ein Stempel je Kurs).

- **Signatur:** Kurs-ID, Cache-Revision des Kurses (ändert sich bei jeder Änderung an Kurs, Abschnitten und Aktivitäten), Abschlusseinstellung, Sichtbarkeit, Zustand des Feature-Flags je Kurs, Stempel des Kurses und Sprache. Kursänderungen wirken so für alle Teilnehmenden, ohne deren Einträge einzeln zu löschen.
- **Invalidierung je Person:** Hook `core_completion\hook\after_cm_completion_updated`; Ereignisse `user_enrolment_created`, `_updated`, `_deleted`, `role_assigned`, `role_unassigned`, `group_member_added`, `group_member_removed`, `user_graded`, `assessable_submitted` (alle Teile), `course_module_viewed` (nur Teile mit dem Punkt zum Weitermachen, die Fristen bleiben), `user_deleted`.
- **Invalidierung je Kurs:** Rechte und Gruppen ohne betroffene Einzelperson, `capability_assigned`, `capability_unassigned` (Overrides; Rollendefinitionen lösen diese Ereignisse im Systemkontext aus), `group_deleted`, `grouping_group_assigned`, `grouping_group_unassigned`: neuer Stempel für den Kurs des Ereignisses; liegt der Kontext über der Kursebene (System, Kursbereich), werden alle Einträge geleert.
- **Höchstalter:** 10 Minuten, damit Fristen und Verfügbarkeit nach Datum ohne Ereignis nachziehen.
- **Gäste:** keine Einträge, nichts wird im Cache abgelegt.
- **Abfragen:** Kurse, Abschlusszustände, letzte Besuche und Aktionsereignisse (höchstens 3 Seiten) je einmal über alle Kurse; die Kursstruktur kommt aus dem Kurs-Cache des Kerns. Dynamische Daten einzelner Aktivitäten werden nur für Kandidaten gelesen. Voraussetzungen auf Abschluss oder Datum kosten keine Abfrage; nur Aktivitäten mit Voraussetzungen auf Gruppen, Gruppierungen oder Profilfelder brauchen die Prüfung des Kerns mit Abfragen je Aktivität (wie die Fortschrittsanzeige des Kerns).
- **Letzte Besuche:** eine Abfrage über die Aktivitäten der Kurse, ausgerichtet auf den Index `user-module` des Standard-Log-Stores (Person, Kontextebene, Aktivität). Die Kosten hängen nur von den Log-Einträgen der Person ab, nicht von denen der anderen Teilnehmenden. Gemessen auf PostgreSQL 17 mit 20.000 eigenen und 400.000 fremden Log-Zeilen in 20 Kursen: 22 ms für alle Kurse, 1,9 ms für einen Kurs; EXPLAIN zeigt einen Bitmap Index Scan auf `user-module` je Aktivität ohne fremde Zeilen.
- **Offen (OP-7.N04):** Aktivitäten mit Voraussetzungen auf Gruppen, Gruppierungen oder Profilfelder kosten weiter Abfragen je Aktivität; ein Leistungsnachweis der letzten Besuche mit einer Million Log-Zeilen und EXPLAIN auf MariaDB steht aus.
- **Leistungstest** `tests/performance_test.php`: eine Person in 50 Kursen mit 500 Aktivitäten (Lernpfad mit Voraussetzungen auf Abschluss und Datum) braucht nicht mehr Abfragen als eine Person in 5 Kursen; 20.000 fremde Log-Zeilen ändern weder Ergebnis noch Abfragezahl der letzten Besuche.

## Feature-Flag

Schlüssel `block_ltqnext` (ADR-0013), ab Werk an, schaltbar auf Instanz-, Kursbereichs- und Kursebene. Auf Instanzebene aus: Der Block hat keinen Inhalt und erscheint ohne Fehler und ohne Leerraum nicht (AK4); der Web Service meldet `featuredisabled`. Auf Kurs- oder Kursbereichsebene aus: Der Block fehlt auf der Kursseite, und Fristen und „Weiter lernen“ dieser Kurse erscheinen weder auf dem Dashboard noch im Web Service; die übrigen Kurse bleiben. Das Flag eignet sich damit als Gegenmaßnahme je Kurs.

## Datenschutz (Muster P1)

- Nutzerpräferenzen je Kurs `block_ltqnext_target_<Kurs-ID>` (eigenes Zieldatum) und `block_ltqnext_milestone_<Kurs-ID>` (höchster gemeldeter Meilenstein): Export, Löschung und Deinstallation wie die übrigen Präferenzen.
- Nutzerpräferenzen `block_ltqnext_collapsed` (weitere Aktivitäten eingeklappt) und `block_ltqnext_count` (Anzahl 1, 3, 5 oder 10); Export über `user_preference_provider`, Löschung im Nutzerkontext über den Privacy Provider und bei Kontolöschung.
- Die berechneten Listen liegen höchstens 10 Minuten im Anwendungs-Cache (`core_cache`), für Gäste gar nicht. Gelesen werden Abschluss (`core_completion`), Kalender (`core_calendar`) und Log-Store; es entsteht keine Kopie in eigenen Tabellen.
- Deinstallation entfernt die Präferenzen und die Flags der Steuerkonsole; Blockinstanzen, Rechte, Cache-Definition und Web Service entfernt der Kern.

## Versionsunterschiede (ADR-0012)

`classes/local/compat.php`: delegierte Abschnitte (`is_delegated()`, `get_delegated_section_info()`), Log-Store über `get_log_manager()->get_readers()`, Löschen von Aktivitäten in Tests (`cmactions::delete()` ab 5.2, sonst `course_delete_module()`), Uhr aus dem DI-Container.

## Abgrenzungen

- App-Unterstützung über `db/mobile.php` folgt mit US-E04-011 (R1.5); der Web Service ist dafür vorbereitet.
- Kurs-Header: umgesetzt in `theme_ltq` 0.2.0 (OP-7.N02 erledigt, siehe oben); mit Boost bleibt es beim Block. Slot `coursehome` ist R2.
- Status „Entwurf, noch nicht eingereicht“ (US-E06-017) liefert das Theme; der Block zeigt den nächsten Schritt aus dem Kalender (z. B. „Abgabe hinzufügen“).
- Lehrende erhalten keine Einträge; offene Bewertungen zeigt `block_ltqgrading` (US-E02-006).

## Tests

- PHPUnit: `vendor/bin/phpunit --testsuite block_ltqnext_testsuite` (Ermittlung, Cache und Invalidierung, Web Service, Leistung, Privacy, Lebenszyklus, Ausgabe).
- Behat ohne JavaScript: `dashboard.feature`, `course_page.feature`; mit JavaScript und axe: `accessibility.feature` (Boost sowie `theme_ltq` hell und dunkel, ohne `theme_ltq` übersprungen).
