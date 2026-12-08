# local_ltqcontent: Inhalte und Metadaten

Metadaten-Modul der Suite mit dem neutralen Feld „Herkunft des Inhalts“ (ADR-0005) und lesende Inhaltsschnittstelle für Integrationen: strukturierte Metadaten an Kursen und Aktivitäten (EP-08, US-E28-005), Web Services für Kursstruktur und Inhaltstexte (EP-06, US-E28-003), Feldprofile als Positivliste je Dienst, Dienstnutzer oder aufrufender Komponente (EP-07, US-E28-004) und Kompetenzkennungen aus `core_competency` (EP-09, US-E28-006). Das Plugin kennt keine anderen Pakete der Suite; andere Plugins setzen Werte nur über die öffentliche PHP-API, den Web Service oder den Hook für weitere Herkunftswerte.

Stand: Version 0.1.0 (Inkrement 8, Schritt 3a), Reifegrad Alpha.

## Voraussetzungen und Installation

- Moodle 5.1 bis 5.3 (`$plugin->requires = 2025100600`, `$plugin->supported = [501, 503]`, ADR-0029).
- **Harte Abhängigkeit:** `local_ltqconsole` (ab 2026113001), siehe Abschnitt Abhängigkeiten.
- Ordner nach `public/local/ltqcontent` kopieren und `php admin/cli/upgrade.php` ausführen.

Die Installation legt drei Tabellen, die Feldprofile „Nur Inhalte“ (Standard) und „Nur Struktur“ sowie den Dienst `ltq_integration` an. Der Dienst ist nach der Installation aus.

## Metadaten (EP-08, US-E28-005)

| Feld | Speicherung | Prüfung |
|---|---|---|
| Lernziele | Text, ein Lernziel je Zeile | höchstens 2.000 Zeichen, ohne Markup |
| Niveau | `introductory`, `intermediate`, `advanced` | Werteliste |
| Lernzeit | Minuten | 1 bis 99.999 |
| Sprache | Sprachcode des Kerns (alle Sprachen, nicht nur installierte Sprachpakete) | Liste des Kerns |
| Lizenz | Kurzname aus der Lizenzliste des Kerns (auch deaktivierte) | Liste des Kerns |
| Herkunft des Inhalts | registrierter Wert, siehe unten | Werteliste |
| Verfahren | Freitext ohne Personenbezug | höchstens 255 Zeichen, nur mit Herkunft |
| Geprüft von (Rolle) | Kurzname einer Rolle, nie eine Person | Rollen der Website |
| Prüfdatum | Datum | nicht in der Zukunft (Toleranz ein Tag wegen Zeitzonen) |

Adressiert wird über `contextid`, `component` (`core_course`), `itemtype` (`course` oder `module`) und `itemid` (Kurs-ID oder Kursmodul-ID).

- **Kursformular:** Abschnitt „Inhaltsmetadaten“ über die Hooks `core_course\hook\after_form_definition`, `after_form_validation` und `after_form_submission`. Für einen neuen Kurs wird das Recht im Kursbereich geprüft, weil die erstellende Person zu diesem Zeitpunkt noch nicht eingeschrieben sein muss.
- **Aktivitätsformular:** gleicher Abschnitt über die Callbacks `coursemodule_standard_elements`, `coursemodule_validation` und `coursemodule_edit_post_actions`. Namen und Signaturen sind in 5.1, 5.2 und 5.3 gleich.
- Der Abschnitt erscheint mit `local/ltqcontent:editmetadata` und eingeschaltetem Flag `local_ltqcontent:metadata` im Kurs. Leere Felder werden nicht gespeichert; ein Speichern ohne Abschnitt (etwa aus einem anderen Formular) lässt die Metadaten unverändert.
- Gespeicherte Werte, die die Listen der Website nicht kennen (etwa Rolle, Lizenz oder Sprache nach einem Restore von einer anderen Website, Herkunft eines entfernten Plugins), bleiben im Formular wählbar und blockieren das Speichern der Aktivität nicht.
- **Anzeige:** Am Ende des Hauptinhalts der Kurs- und Aktivitätsseite, nur mit gespeicherten Werten und ohne leeres Element. Die Herkunft steht als Text mit der Screenreader-Beschriftung „Herkunft des Inhalts:“, die übrigen Werte als Beschreibungsliste; mehrere Lernziele bilden darin eine Liste. Lernende sehen die Herkunft nur bei `imported`, `machine` und `machine_edited` (03 Abschnitt 3.4), zum Beispiel „Maschinell erstellt (Textgenerierung), geprüft von Trainer/in am 30. November 2026“. Die Ausgabe nutzt den Hook `before_footer_html_generation`, den 03 Abschnitt 3.2 als Ersatz für die Ausgaberegionen von EP-01 nennt (OP-7.C02). Die Einstellung „Metadaten auf Seiten anzeigen“ schaltet nur die Anzeige ab.
- **Löschen:** mit dem Kurs über `core_course\hook\before_course_deleted`, mit der Aktivität über das Ereignis `course_module_deleted`.
- **Backup und Restore:** `backup_local_ltqcontent_plugin` und `restore_local_ltqcontent_plugin` schreiben die Metadaten in den Kurs- und den Aktivitätsteil einer Sicherung, ohne die ändernde Person. Beim Restore werden Kurs- und Kursmodul-ID neu abgebildet, auch beim Import einer Aktivität in einen anderen Kurs. Wird eine Kurssicherung einem bestehenden Kurs hinzugefügt, bleiben dessen eigene Kursmetadaten erhalten. Die Werte der Sicherung sind Inhalt wie die wiederhergestellten Aktivitäten selbst und werden für neue Elemente übernommen, damit eine Kennzeichnung der Herkunft beim Kopieren nicht verloren geht. Sie werden dabei wie Formulareingaben bereinigt: Lernziele und Verfahren ohne Markup und auf die Spaltenlänge gekürzt, ein Niveau außerhalb der Liste, Zahlen außerhalb des Bereichs und Werte ungültiger Form entfallen. Herkunft, Rolle, Sprache und Lizenz in gültiger Form bleiben auch dann, wenn die Zielseite sie nicht kennt (ADR-0005). Bestehende Kursmetadaten ersetzt ein Restore nur, wenn die wiederherstellende Person dort `local/ltqcontent:editmetadata` hat und das Flag an ist; ohne dieses Recht kann ein Restore eine vorhandene Kennzeichnung also weder entfernen noch ändern.
- **Report Builder:** Berichtsquelle „Inhaltsmetadaten“ (`\local_ltqcontent\reportbuilder\datasource\content_metadata`) mit der Entität `metadata` (Art, Aktivitätsname und -typ, alle Felder, letzte Änderung) sowie Kurs und Kursbereich. Jedes Feld ist auch Filter und Bedingung, die Herkunft eingeschlossen (US-E28-005 AK2). Wie bei den Berichtsquellen des Kerns sehen die Zielgruppen eines Berichts alle Zeilen der Quelle, auch Metadaten und Namen verborgener Kurse und Aktivitäten; wer Berichte auf dieser Quelle freigibt, wählt Zielgruppen und Bedingungen (etwa Sichtbarkeit des Kurses) entsprechend.

## Herkunft des Inhalts (ADR-0005)

Feste Werte: `manual` (von Menschen erstellt), `imported`, `template`, `machine` (maschinell erstellt und von Menschen geprüft) und `machine_edited`. Für `machine` und `machine_edited` sind prüfende Rolle und Prüfdatum Pflicht.

Weitere Werte steuern Plugins über den Hook `\local_ltqcontent\hook\provenance_values` bei. Jeder Callback läuft in einer eigenen Fehlergrenze; ungültige, doppelte und feste Werte werden mit Debugging-Meldung übergangen.

```php
// db/hooks.php des beitragenden Plugins.
$callbacks = [[
    'hook' => \local_ltqcontent\hook\provenance_values::class,
    'callback' => [\local_example\local\hooks::class, 'provenance_values'],
]];

// classes/local/hooks.php.
public static function provenance_values(\local_ltqcontent\hook\provenance_values $hook): void {
    $hook->add_value('converted', 'provenance_converted', displayed: true);
}
```

Werte sind Inhalt: Wird das beitragende Plugin entfernt, bleibt der gespeicherte Wert erhalten, wird als „Andere Herkunft (Wert)“ angezeigt und bleibt bei späteren Änderungen anderer Felder gültig. Erst die Deinstallation von `local_ltqcontent` entfernt die Werte (01, Abschnitt Deinstallation).

## PHP-API für andere Plugins

| Aufruf | Zweck |
|---|---|
| `\local_ltqcontent\api\metadata::get(\context $context)` | Metadaten eines Kurses oder einer Aktivität, `null` ohne Werte |
| `\local_ltqcontent\api\metadata::set(\context $context, array $data, ?int $userid = null)` | Felder setzen; fehlende Felder bleiben, leere werden gelöscht; Prüfung wie im Formular; Ereignis `metadata_updated` |
| `\local_ltqcontent\api\metadata::set_provenance(\context $context, string $value, string $method = '', string $reviewerrole = '', int $timereviewed = 0)` | nur die Herkunft setzen |
| `\local_ltqcontent\api\provenance::values()`, `title()`, `is_registered()` | Werteliste |
| `\local_ltqcontent\api\content::get_course_structure($courseid, $page, $perpage, $component)` | Kursstruktur mit dem Feldprofil der aufrufenden Komponente; ohne zugeordnetes Profil nur Kennungen |
| `\local_ltqcontent\api\content::get_content_text($courseid, $cmids, $page, $perpage, $component)` | Inhaltstexte mit dem Feldprofil der aufrufenden Komponente; ohne zugeordnetes Profil nur Kennungen |
| `\local_ltqcontent\api\fieldprofile::apply($profile, array $data)` | alle nicht gelisteten Felder entfernen (EP-07) |

Die Inhaltsschnittstelle prüft für die aktuelle Person Recht und Sichtbarkeit und protokolliert jeden Aufruf.

## Web Services (07, Abschnitt 6.2)

| Funktion | Typ | Recht (Kontext) | Dienst |
|---|---|---|---|
| `local_ltqcontent_get_course_structure` | lesen | `local/ltqcontent:read` (Kurs) und Kurszugang | AJAX, `ltq_integration` |
| `local_ltqcontent_get_content_text` | lesen | wie oben | AJAX, `ltq_integration` |
| `local_ltqcontent_get_metadata` | lesen | `local/ltqcontent:read` (Kurs, Aktivität) | AJAX, `ltq_integration` |
| `local_ltqcontent_set_metadata` | schreiben | `local/ltqcontent:editmetadata` (Kurs, Aktivität) | AJAX, `ltq_integration` |
| `local_ltqcontent_save_fieldprofile` | schreiben | `local/ltqcontent:managefieldprofiles` (System) | AJAX |

- **Rechte und Sichtbarkeit:** Ohne Kurszugang oder ohne `local/ltqcontent:read` kommt ein Berechtigungsfehler ohne Daten (US-E28-003 AK2). Abschnitte und Aktivitäten erscheinen nur, wenn die aufrufende Person sie sehen und öffnen darf: verborgene Abschnitte und Aktivitäten nur mit dem Recht, sie zu sehen; Aktivitäten mit nicht erfüllten Voraussetzungen nicht. Die Beschreibung einer Aufgabe, die erst ab Beginn der Abgabe sichtbar ist („Beschreibung immer anzeigen“ aus), fehlt bis dahin für Personen, die die Aktivität nicht verwalten dürfen.
- **Kursstruktur:** Kurs, alle sichtbaren Abschnitte und eine Seite der Aktivitäten mit ID, Abschnitt, Titel, Typ, Sichtbarkeit, Adresse, Metadaten und Kompetenzkennungen; `total`, `page`, `perpage`. Abschnitte und Aktivitäten stehen in der Reihenfolge der Kursseite; ein Unterabschnitt (`mod_subsection`) folgt seinem Elternabschnitt und trägt dessen ID in `parent` (sonst 0), seine Aktivitäten folgen der Aktivität des Unterabschnitts. Die Abschnitte stehen auf jeder Seite der Antwort.
- **Inhaltstext:** Beschreibung jeder Aktivität und, bei Textseiten (`mod_page`, Positivliste), deren Inhalt; als reiner Text ohne Markup, Links und Bilder, nach Filtern des Kerns.
- **Reiner Text, nicht HTML:** `text` und `summary` sind Klartext; Entitäten des gespeicherten Texts werden dekodiert, auch spitze Klammern. Wer den Text in HTML ausgibt, muss ihn maskieren (so steht es auch in der Beschreibung der Rückgabewerte).
- **Größenbegrenzung:** Texte über der Höchstlänge (Einstellung, 1.000 bis 100.000, Standard 20.000 Zeichen) werden gekürzt und mit `truncated` markiert, Beschreibungen von Kurs und Abschnitten ebenso mit `summarytruncated`. Eine Antwort von `get_content_text` enthält höchstens 2.000.000 Zeichen Text; weitere Texte entfallen und sind mit `truncated` markiert.
- **Paginierung:** `page` ab 0, `perpage` 1 bis 500, Standard 50 (07 Abschnitt 6.3); `cmids` höchstens 500 Einträge. Andere Werte ergeben `invalid_parameter_exception`.
- **Protokoll:** Ereignis `content_retrieved` mit Dienstnutzer (Person des Ereignisses), Zeitpunkt, Funktion, Dienst und Anzahl (US-E28-003 AK3).
- **Kein Personenbezug:** Antworten enthalten keine Namen, E-Mail-Adressen, Nutzer-IDs oder Bewertungen, unabhängig vom Feldprofil (US-E28-004 AK1).
- Fehlercode `featuredisabled` der Konsole, wenn das Flag aus ist.

## Feldprofile (EP-07, US-E28-004)

Verwaltung unter Website-Administration > Plugins > Lokale Plugins > Inhalte und Metadaten > Feldprofile. Ein Profil ist eine Positivliste aus Titel, Aktivitätstyp, Sichtbarkeit, Adresse, Beschreibung, Inhaltstext, den Metadatenfeldern, Kompetenzkennungen und letzter Änderung. Kennungen der Struktur (`id`, `section`, `number`, `parent`) bleiben immer erhalten. Zuordnung an Dienste, Dienstnutzer und aufrufende Komponenten. Die Auswahl der Dienstnutzer zeigt Personen mit einem Token eines Dienstes mit Funktionen dieses Plugins oder mit Liste zugelassener Personen sowie bereits zugeordnete Personen, nicht die Nutzenden der Mobil-App.

Die Positivliste schließt bei fehlender Zuordnung („fail closed“):

| Aufruf | Profil |
|---|---|
| Web Service (Token oder Name und Passwort des Dienstnutzers) | Profil des Dienstnutzers, sonst des Dienstes, sonst das leere Profil (nur Kennungen) |
| PHP-API mit Komponente | Profil der Komponente, sonst das leere Profil |
| AJAX in einer Sitzung der Website | Standardprofil („Nur Inhalte“ nach der Installation) |

Die Zuordnung des Dienstnutzers gilt auch, wenn der Dienst der Anfrage nicht ermittelt werden kann. Nach dem Speichern zeigt die Seite eine Beispielantwort mit genau den gewählten Feldern (AK2). Das Standardprofil kann nicht gelöscht werden und behält seine Kennzeichnung, bis ein anderes Profil Standard wird.

## Kompetenzkennungen (EP-09, US-E28-006)

Kurs und Aktivitäten liefern die verknüpften Kompetenzen des Kerns als Liste aus `idnumber` der Kompetenz und Kurzname des Rahmens, in der Reihenfolge des Kerns. Ohne Verknüpfung oder bei abgeschalteten Kompetenzen ist die Liste leer, ohne Fehler (AK2). Gepflegt werden die Verknüpfungen mit den Funktionen des Kerns; freie Kennungen gibt es nicht (Hinweis der Story für R1.5).

## Einstellungen

| Einstellung | Standard | Wirkung |
|---|---|---|
| `local_ltqcontent/display` | an | Anzeige auf Kurs- und Aktivitätsseiten |
| `local_ltqcontent/maxtextlength` | 20000 | Höchstlänge eines Texts in Zeichen, 1000 bis 100000 |

## Feature-Flags (ADR-0013)

| Schlüssel | Ebenen | Standard |
|---|---|---|
| `local_ltqcontent:metadata` | System, Kategorie, Kurs | an |
| `local_ltqcontent:contentapi` | System | an |

Ein ausgeschaltetes Flag blendet Formularabschnitt und Anzeige aus bzw. sperrt die Web Services; gespeicherte Werte bleiben.

## Ereignisse (07, Abschnitt 7)

| Klasse | CRUD | Ebene | `other` |
|---|---|---|---|
| `\local_ltqcontent\event\metadata_updated` | u | Lehren | `component`, `itemtype`, `provenance`, `previousprovenance` |
| `\local_ltqcontent\event\content_retrieved` | r | Sonstiges | `function`, `serviceid`, `itemcount` |
| `\local_ltqcontent\event\fieldprofile_updated` | u | Sonstiges | `shortname` |
| `\local_ltqcontent\event\fieldprofile_deleted` | d | Sonstiges | `shortname` |

Alle Klassen implementieren `\local_ltqconsole\event\documented` mit JSON Schema für `other`.

## Abhängigkeiten

Die Gesamtarchitektur nennt die Abhängigkeit zu `local_ltqconsole` hart; sie bleibt hart. Geprüft wurde, ob Inhalte und Herkunftsfeld beim Selbsthosting ohne Konsole funktionieren müssen: `local_ltqconsole` ist Teil des MVP-Kerns und wird auch beim Selbsthosting installiert, die Kopplung verhindert dort also nichts. Nach ADR-0013 muss jede Funktion über den Flag-Dienst schaltbar sein, die Web Services melden `featuredisabled` der Konsole (ADR-0024), die Ereignisse implementieren die Katalog-Schnittstelle der Konsole und die Deinstallation räumt Flags über `\local_ltqconsole\api\lifecycle::purge()` auf. Eine weiche Kopplung bräuchte zweite Code-Pfade für Flags und Ereigniskatalog ohne Einsatzfall. Fehlen die Klassen der Konsole während Installation oder Deinstallation, gelten Formularabschnitt, Anzeige und Web Services als ausgeschaltet; gespeicherte Werte bleiben unberührt.

## Datenschutz

- Metadaten und Herkunft sind Inhalt; die prüfende Partei ist eine Rolle. Personenbezug haben nur `usermodified` (letzte ändernde Person) in `local_ltqcontent_meta` und `local_ltqcontent_profile` sowie Zuordnungen eines Feldprofils an einen Dienstnutzer in `local_ltqcontent_profmap`.
- Export: im Kontext von Kurs oder Aktivität die Metadaten, die die Person zuletzt geändert hat; im Systemkontext geänderte und zugeordnete Feldprofile.
- Löschung über die Privacy API: `usermodified` wird 0, die Metadaten bleiben beim Inhalt. Die Zuordnung eines Feldprofils an einen Dienstnutzer wird exportiert, aber nicht gelöscht: Sie ist die Zugriffskonfiguration eines Dienstkontos (berechtigtes Interesse an der Datenminimierung), und ihr Entfernen würde dem Konto ein weiteres Profil geben. Erst das Löschen des Kontos (`user_deleted`) entfernt sie; `webservice_service_deleted` entfernt Zuordnungen des Dienstes.
- Abweichung von 07 Abschnitt 4.9 und 5: Die Tabelle trägt nach ADR-0024 Entscheidung 1 `usermodified`; `local_ltqcontent_profile` hat zusätzlich `usermodified` und `timecreated`, und `local_ltqcontent_profmap` kennt neben `service` und `component` den Typ `user` mit `subjectid` = `user.id` (OP-7.C04).
- Die Sicherung enthält keine Person aus diesem Plugin. Aufrufe der Inhaltsschnittstelle liegen als Ereignis im Log des Kerns mit dessen Provider.

## Deinstallation

Die Deinstallation entfernt Tabellen, Rechte, Einstellungen, externe Funktionen und den Dienst (Kern) sowie eigene Berichte auf der Berichtsquelle und die Flags der Konsole (`db/uninstall.php`). Damit verschwinden auch die Werte der Herkunft; die Deinstallation eines Plugins, das Werte gesetzt hat, lässt sie dagegen stehen.

## Tests

```bash
vendor/bin/phpunit --testsuite local_ltqcontent_testsuite
vendor/bin/behat --config <behat.yml> --tags="@local_ltqcontent&&~@javascript"
```

PHPUnit deckt Metadaten-API (setzen, lesen, Validierung, Löschen mit Kurs und Aktivität, Ereignis mit vorheriger Herkunft), Herkunft und Registrierung über den Hook, Formular-Callbacks von Kurs und Aktivität (auch mit unbekannter Rolle und Lizenz), Web Services (Rechte, verborgene Abschnitte und Aktivitäten, Zugangsvoraussetzungen, Reihenfolge mit Unterabschnitt, Feldprofile mit „fail closed“, Paginierung, Größengrenzen, ungültige Eingaben, Kompetenzen, Protokoll), Backup und Restore (Kurs, Aktivität in einen anderen Kurs, Hinzufügen zu einem bestehenden Kurs, präparierte Sicherung, Ersetzen nur mit Recht, Duplizieren), Berichtsquelle (mit den Belastungstests des Kerns), Anzeige, Deinstallation mit Flags und Privacy ab. Die Tests setzen weder `theme_ltq` noch feste Zahlen einer Moodle-Version voraus; zum Löschen und Duplizieren einer Aktivität nutzen sie ab 5.2 `cmactions` und in 5.1 die Bibliotheksfunktionen. Die Szenarien mit `@javascript @accessibility` laufen in der CI.

## Bekannte Grenzen in 0.1.0

- Die Anzeige nutzt den Ersatz-Hook am Ende des Hauptinhalts, bis `theme_ltq` die Ausgaberegionen von EP-01 bietet (OP-7.C02).
- US-E28-005 AK3: Der Kern exportiert kein IMS Common Cartridge (nur Import, ADR-0024 Entscheidung 6). Die Metadaten bleiben über Backup und Restore erhalten; eine Abbildung auf LOM, LRMI und IPTC Digital Source Type (03 Abschnitt 3.4) ist dokumentiert, aber nicht als Exportformat umgesetzt.
- Keine eigene Änderungshistorie der Herkunft: Die Stories verlangen keine; jede Änderung steht als Ereignis `metadata_updated` mit vorherigem und neuem Herkunftswert im Log. Ein eigenes Recht zum Entfernen einer Kennzeichnung gibt es nicht; wer Metadaten bearbeiten darf, darf auch die Herkunft ändern (OP-7.C05).
- Metadaten von Abschnitten und einzelnen Inhalten unterhalb einer Aktivität (etwa Buchkapitel) sind nicht Teil von 0.1.0; der Inhaltstext umfasst die Beschreibung jeder Aktivität und den Textinhalt von Textseiten.
- Der Dienst `ltq_integration` ist hier deklariert; sein Eigentum bei weiteren Funktionen anderer Plugins ist offen (OP-7.C03). Signaturdateien je Funktion und die OpenAPI-Ausgabe kommen mit `tool_ltqapidocs`.
- Die prüfende Rolle wird als Kurzname gespeichert; eine auf der Zielseite einer Wiederherstellung fehlende Rolle wird mit dem Kurznamen angezeigt und bleibt im Formular gewählt.
