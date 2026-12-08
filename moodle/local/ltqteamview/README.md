# local_ltqteamview: Team-Sicht für Führungskräfte

Lokales Plugin für Moodle 5.1 bis 5.3. Es zeigt Führungskräften Abschlussstatus und Fristen der dienstlich zugewiesenen Schulungen ihrer direkten Mitarbeitenden, zeigt allen Personen, wer welche ihrer Lerndaten sieht, und ist die eine Quelle für die Frage „wer ist wessen Führungskraft“: eine Rollenzuweisung des Kerns im Nutzerkontext der mitarbeitenden Person, abgeleitet aus einem gesperrten Profilfeld, gepflegt per CSV-Import und entzogen bei Sperrung. Ab Werk aus; die Team-Sicht läuft nur mit dokumentierter Freigabe in der Steuerkonsole (ADR-0007).

Version 0.1.1 (2026122001), MATURITY_ALPHA. Harte Abhängigkeit: `local_ltqconsole` ab 2026113001. Schwache Abhängigkeit nur über Feature Detection in `classes/local/compat.php`: `local_ltqcompliance` (Pflichtschulungen mit Frist über `api::get_team_assignments()` ab Compliance 0.1.1, Link zur Team-Compliance, Mindestgruppengröße, Sichten auf der Transparenzseite, Quelle der Führungskräfte auf der Statusseite).

Umfang: US-E10-003 (Team-Sicht), US-E10-013 (Transparenz), US-E16-014 AK1 bis AK4 (Führungsbeziehung aus der Nutzerquelle; das Mapping der Claims auf das Profilfeld bleibt in `local_ltqsso`), US-E19-015 AK1, AK3 und AK4 für die Team-Sicht (AK2 liefert `local_ltqconsole`), US-E10-010 AK1 als Negativtest. Nicht enthalten: Erinnern und Quote je Schulung (bleibt US-E11-006 in `local_ltqcompliance`), Eskalation (US-E11-005), Vertretung, mehrstufige Hierarchie, Organigramm, Report-Builder-Quelle, xAPI.

## Voraussetzungen und Installation

- Moodle 5.1, 5.2 oder 5.3 (`requires` 2025100600, `supported` [501, 503]), Abschlussverfolgung der Website eingeschaltet.
- Ordner nach `local/ltqteamview` kopieren und das Upgrade ausführen. Die Installation legt keine Tabellen an. Sie legt die Rolle mit dem Kurznamen `ltqlinemanager` an, benannt in der Sprache der Installation („Führungskraft“ oder „Line manager“, umbenennbar unter Rollen verwalten; ohne Archetyp, nur Kontextebene Nutzer, einziges Recht `local/ltqteamview:viewmember`) an oder übernimmt eine vorhandene Rolle mit diesem Kurznamen, erlaubt Managerrollen ihre Zuweisung und stellt `managerroleid` darauf. Dazu kommen eine geplante Aufgabe (`sync_relations`, stündlich), zwei Adhoc-Aufgaben, ein Nachrichtenanbieter (`visibilitychanged`, Benachrichtigungszentrum, E-Mail erlaubt), zwei Web Services (nur AJAX) und der Anwendungs-Cache `hasteam` (5 Minuten).
- Danach in Website-Administration > Plugins > Lokale Plugins > Team-Sicht ein gesperrtes Profilfeld „Führungskraft“ wählen und in der Steuerkonsole die Schlüssel schalten.

### Feature-Schlüssel (Hook `feature_registration`, ADR-0013)

| Schlüssel | Standard | Freigabe | Wirkung |
|---|---|---|---|
| `local_ltqteamview` | aus | ja | Team-Sicht, Web Service `get_team_status`, Eintrag „Mein Team“ in der Hauptnavigation |
| `local_ltqteamview:relations` | aus | nein (D2) | Ableitung aus dem Profilfeld, `sync_relations`, CSV-Import; Datenzähler: Zahl der abgeleiteten Zuweisungen. Das Ausschalten entfernt alle abgeleiteten Zuweisungen sofort (Beobachter auf `feature_state_updated`) und spätestens mit `sync_relations`; manuelle Zuweisungen bleiben (QA-TV0.1.0-002) |
| `local_ltqteamview:transparency` | an | nein | Seite „Wer sieht meine Lerndaten“, Benutzermenü, Profilknoten, Hinweis bei Änderung |

`relations` hängt bewusst nicht am Hauptschlüssel, weil die Eskalation von `local_ltqcompliance` (eigene Freigabe) die Zuordnung auch ohne Team-Sicht braucht. Die Konsole lässt den Hauptschlüssel ohne Freigabe nicht einschalten; das Plugin prüft vor jeder Anzeige und in jedem Web Service zusätzlich (Fehler `featuredisabled`).

### Sichtbare Felder der Freigabe (US-E19-015 AK4)

Die Team-Sicht zeigt nur die Felder aus dem Feld „Umfang“ (`scope`) der ersten aktiven Freigabe im Systemkontext: `completionstate` (Status je Schulung) und `duedate` (Frist). Andere Kennungen werden ignoriert. Ohne `completionstate` listet die Team-Sicht nur die Personen mit dem Hinweis, dass die Freigabe keine Lerndaten sichtbar macht; ohne `duedate` fehlt die Spalte Frist, der Web Service liefert `timedue` = 0.

## Eine Quelle der Wahrheit

- **Wahrheit ist die Kern-Rollenzuweisung** der Rolle `ltqlinemanager` (oder der in `managerroleid` gewählten Rolle mit Kontextebene Nutzer) im Nutzerkontext der mitarbeitenden Person. Keine eigene Tabelle, kein Organigramm.
- **Das gesperrte Profilfeld ist nur Eingang.** Das Plugin leitet daraus Zuweisungen mit `component = 'local_ltqteamview'` ab. Manuelle Zuweisungen von Admins (`component = ''`) bleiben daneben gültig und werden von der Ableitung nie verändert. Eingänge des Profilfelds: `local_ltqsso` (Claim auf Profilfeld), LDAP- oder SAML-Synchronisation, CSV-Import dieses Plugins, Admin im Profil.
- **`local_ltqcompliance` ab 0.1.1 delegiert:** Ist der Schlüssel `relations` eingeschaltet, die Quelle sicher (`relations::source_safe()`) oder nur die Rolle ohne Profilfeld konfiguriert (`source_problem()` = `nofield`) und hat die Rolle mindestens eine Zuweisung, liest Compliance die Führungskräfte über `relations::visible_managers_of()` und `relations::visible_members_of()`, unabhängig von seinen eigenen Einstellungen (OP-7.Z02, QA-K0.1.1-001 bis -003). Eine Person, deren Nutzerkontext `viewmember` verbietet, fehlt dann in beiden Plugins.
- **`local_ltqcompliance` 0.1.0 bleibt unverändert lauffähig:** In dessen Einstellungen die Quelle der Führungskräfte auf `role` und die Rolle auf `ltqlinemanager` („Führungskraft“ bzw. „Line manager“) stellen. Compliance liest dann genau diese Zuweisungen; nach dem Entzug bei Sperrung erscheinen die Mitarbeitenden dort als „Eskalation ohne Empfänger“ (US-E11-005 AK3). Die Statusseite dieses Plugins warnt, solange Compliance weder delegiert noch dieselbe Rolle nutzt.

### Sperrpflicht und Abgleich (fail closed)

Gleiche Regeln wie in `local_ltqcompliance` nach QA-K0.1.0-001: Als Profilfeld werden nur gesperrte Profilfelder angeboten und ausgewertet. Der Wert wird ohne Groß- und Kleinschreibung mit dem Anmeldenamen (nur ohne Selbstregistrierung, `registerauth` leer), der ID-Nummer (nur wenn jede aktive Authentifizierungsart sie sperrt) oder der E-Mail-Adresse (nur mit ausgeschaltetem `allowaccountssameemail`) verglichen und muss genau einem aktiven, nicht gesperrten Konto gehören, nie der Person selbst. Ist eine Bedingung nicht erfüllt (keine Rolle, kein Feld, Feld ungesperrt, Abgleichsspalte unsicher), entsteht keine neue Zuweisung und vorhandene abgeleitete Zuweisungen werden beim nächsten Lauf entfernt.

### Ableitung (US-E16-014 AK1)

- Je Person vergleicht `relations::derive()` die abgeleiteten Zuweisungen mit dem Ziel aus dem Profilfeld und entfernt bzw. legt im selben Lauf an; eine geänderte Zuordnung ersetzt die alte. Ohne Abweichung wird nichts geschrieben (idempotent).
- Auslöser: Die Ereignisse `user_created`, `user_updated` und `user_loggedin` legen eine Adhoc-Aufgabe `derive_user` an. Eine wartende Aufgabe derselben Person wird nicht verdoppelt; läuft sie gerade oder ist sie fehlgeschlagen, entsteht eine neue, damit keine Änderung bis zum stündlichen Lauf liegen bleibt (QA-TV0.1.0-012). Nicht im Beobachter rechnen, weil `auth_oauth2` `user_updated` vor dem Speichern der Profilfelder auslöst. Die geplante Aufgabe `sync_relations` (stündlich, Zeitgrenze 30 Minuten) holt alle Wege ohne Ereignis nach (LDAP-Synchronisation, direkte Schreibzugriffe, Änderung der Kennung einer Führungskraft). Bricht ein Lauf an der Zeitgrenze ab, merkt er sich die letzte Person (`synccursor`) und der nächste Lauf setzt danach fort (QA-TV0.1.0-014). Für den ersten Lauf auf großen Websites: `php local/ltqteamview/cli/sync.php` (ohne Zeitgrenze, Fortschritt alle 500 Personen).
- Leistung: Der eingeschwungene Lauf liest alle Profilwerte, alle abgeleiteten Zuweisungen und die Zielkonten mit einer festen Zahl von Abfragen und schreibt nichts (PHPUnit mit 1000 Personen und 50 Führungskräften: höchstens 20 Lesezugriffe, gemessen 14, 0 Schreibzugriffe).

### Entzug bei Sperrung und Löschung (US-E16-014 AK3)

- Wird ein Konto gesperrt (Ereignis `user_updated`), entfernt der Beobachter sofort alle abgeleiteten Zuweisungen, die dieses Konto als Führungskraft hält, und mit der Einstellung `revokemanual` (Standard an, Wortlaut von AK3 „ihre Rollenzuweisungen“) auch die manuellen Zuweisungen der Rolle in Nutzerkontexten. `sync_relations` holt Sperrungen ohne Ereignis nach.
- Der Entzug läuft auch bei ausgeschalteten Schlüsseln, weil er nur Zugriff entzieht (Entscheidung D4, Ausnahme „Datenpflege“ zu ADR-0013 Punkt 6).
- Reaktivierung: Abgeleitete Zuweisungen entstehen im nächsten Lauf neu, manuelle nicht.
- Löschung: Der Kern entfernt beim Löschen eines Kontos alle Rollenzuweisungen im Nutzerkontext und die des Kontos selbst. `delete_user()` gibt Anmeldename, E-Mail-Adresse und ID-Nummer frei, die Profilfelder der Mitarbeitenden behalten den Wert. Damit ein später angelegtes Konto mit demselben Wert (Namensgleichheit, Anlage per SSO) das Team nicht erbt, merkt sich der Beobachter von `user_deleted` den Wert der Abgleichsspalte, sobald ein Profilfeld ihn nennt (Einstellung `retiredvalues`, Wert und Zeitpunkt). Ein Konto, das zu oder nach diesem Zeitpunkt angelegt wurde, wird mit diesem Wert nicht automatisch gebunden; die Personen erscheinen auf der Statusseite als ungeklärt, die Zahl der gemerkten Werte steht dort ebenfalls. Klärung über den CSV-Import, der die Führungskraft ausdrücklich über die ID-Nummer nennt und den Wert damit freigibt. Nennt kein Profilfeld den Wert mehr, entfernt `sync_relations` ihn (QA-TV0.1.0-001).

### CSV-Import (US-E16-014 AK2, AK4)

- Website-Administration > Nutzer > Konten > „Führungskräfte importieren“ (`import.php`). Recht `local/ltqteamview:managerelations` (Manager) und zusätzlich `moodle/user:update` im Systemkontext; ohne eines davon keine Änderung der Zuordnung (auch nicht über die API `importer::process()`).
- Spalten `personalnummer` und `personalnummer_fuehrungskraft` (Aliase `idnumber`, `manageridnumber`), Kodierung und Trenner wählbar, höchstens 5 MB. Voraussetzung: ID-Nummer in jeder aktiven Authentifizierungsart gesperrt, sonst Abbruch mit Hinweis.
- „Prüfen ohne Import“ prüft ohne zu schreiben, „Importieren“ schreibt das Profilfeld (Wert der Abgleichsspalte der Führungskraft), löst je Person `user_updated` aus (für das Protokoll und die Beobachter von `local_ltqcompliance` und `local_ltqaudit`, QA-TV0.1.0-013) und leitet sofort ab, in einer Transaktion je 500 Zeilen. Eine leere Spalte der Führungskraft entfernt die Zuordnung (D5); fehlt in einer Zeile die zweite Spalte ganz (zum Beispiel `E-5` ohne Trenner), gilt sie als leer.
- Das Plugin liest die Datei zeilengenau selbst (Kodierung, Byte-Order-Mark und Trenner wie im Kern): Eine Zeile mit abweichender Spaltenzahl verwirft nicht mehr die ganze Datei, und die Zeilennummer ist die Zeile in der Datei, leere Zeilen mitgezählt (QA-TV0.1.0-006). Erste nicht leere Zeile = Kopfzeile.
- Fehlerbericht mit Zeilennummer und Grund: `columncount` (mehr Spalten als die Kopfzeile), `emptyperson`, `unknownperson`, `ambiguousperson`, `unknownmanager`, `ambiguousmanager`, `managernovalue` (Konto der Führungskraft ohne Wert in der Abgleichsspalte, QA-TV0.1.0-017), `managersuspended`, `selfassignment`, `duplicaterow`. Download der fehlerhaften Zeilen als CSV; Werte, die mit =, +, -, @, Tabulator oder Wagenrücklauf beginnen, erhalten einen vorangestellten Apostroph. Der Bericht liegt nur in der Sitzung.
- Ereignis `relations_imported` mit Zahlen (Zeilen, angelegt, geändert, entfernt, Fehler); einzelne Zuweisungen protokolliert der Kern mit `role_assigned` und `role_unassigned`.

## Rechte und Einstiege

| Einstieg | Recht |
|---|---|
| Hauptnavigation „Mein Team“ (`index.php`), nur mit wirksamem Hauptschlüssel und mindestens einem Teammitglied | `local/ltqteamview:view` (Nutzer) im System und je Person `local/ltqteamview:viewmember` im Nutzerkontext (nur Rolle `ltqlinemanager`) |
| Benutzermenü und eigenes Profil „Wer sieht meine Lerndaten“ (`visibility.php`) | `local/ltqteamview:viewvisibility` (Nutzer) |
| Website-Administration > Nutzer > Konten > Führungskräfte importieren (`import.php`) | `local/ltqteamview:managerelations` (Manager) und `moodle/user:update` |
| Website-Administration > Nutzer > Konten > Führungskräfte: Status (`status.php`) | `local/ltqteamview:managerelations` (Manager) |

Teammitglieder einer Führungskraft sind die Nutzerkontexte, in denen sie die konfigurierte Rolle hält, mit nicht gelöschten und nicht gesperrten Konten, ohne sie selbst.

## Team-Sicht (US-E10-003)

- Eine Zeile je Person und dienstlich zugewiesener Schulung mit Person (Zeilenkopf), Schulung, Herkunft, Status als Text mit Symbol und, wenn freigegeben, Frist. Überfällig zuerst, Filter nach Status als Formular ohne JavaScript. Keine Noten, Versuche, Zugriffszeiten, letzte Anmeldung, Profilbilder oder Profillinks (AK3, US-E10-010 AK1).
- Dienstlich zugewiesen sind Pflichtschulungen aus `local_ltqcompliance` (ab Compliance 0.1.1 über `api::get_team_assignments()`, mit Status und Frist; abgelaufene Nachweise erscheinen als überfällig mit dem Gültigkeitsende als Frist, QA-K0.1.1-005; die Freigabe der Team-Sicht mit `completionstate` bzw. `duedate` muss diese Pflichtschulungen ausdrücklich umfassen, QA-K0.1.1-004; hat ein Kurs mehrere Regeln, zeigt die Team-Sicht ab 0.1.1 die dringendste: überfällig vor offen, in Bearbeitung und abgeschlossen, dann die frühere Frist; mit Compliance 0.1.0 erscheinen sie als Einschreibung ohne Frist) und aktive, bereits begonnene Einschreibungen über die Methoden aus `dutyenrolmethods` (Standard manuell und globale Gruppe; Selbsteinschreibung, Gast und Bezahlung nie) in Kursen mit Abschlussverfolgung, nur wenn die Person dort eine Rolle mit `moodle/course:isincompletionreports` im Kurskontext hat (wie `completion_info::is_tracked_user()` des Kerns; im Kern nur der Archetyp Teilnehmer/in). Kurse, die eine Person als Trainer/in leitet, und Einschreibungen mit Beginn in der Zukunft erscheinen nicht (QA-TV0.1.0-005). Status: abgeschlossen mit Kursabschluss, in Bearbeitung mit einem Aktivitätsabschluss oder Kursbeginn, sonst offen; Einschreibungen haben keine Frist und werden nie überfällig (D3). Ein Kurs mit Pflichtschulung erscheint einmal, die Pflichtschulung gewinnt.
- Zählung je Status („Team im Überblick“) nur ab der Mindestgruppengröße (Wert `mingroupsize` von `local_ltqcompliance` im Bereich 3 bis 20, sonst 5) und nicht in der Einzelansicht einer Person (D6).
- Parameter `userid` einer Person außerhalb des Teams: Meldung ohne Daten und Ereignis `member_access_denied` (AK2). Ohne Team: Hinweis ohne Daten und kein Eintrag in der Navigation (AK5). Schlüssel aus: Hinweisseite.
- Link „Team an Pflichtschulungen erinnern (Team-Compliance)“ auf `local/ltqcompliance/team.php`, nur wenn dort `local_ltqcompliance:team` wirksam ist. Ab Compliance 0.1.1 ist das der Einstieg in die Team-Compliance, solange die Team-Sicht wirksam ist: Compliance blendet seinen Eintrag in der Hauptnavigation dann aus (D10, OP-7.Z12).
- Namen sortiert nach den Regeln der Sprache (`core_collator`), „Ärger“ steht vor „Berg“ (QA-TV0.1.0-018).
- Ereignis `team_status_viewed` bei jedem Aufruf der Seite und des Web Service mit `teamsize` und `via` (`view` oder `ws`), in der Einzelansicht mit der angesehenen Person als `relateduserid`; keine Namen (QA-TV0.1.0-004).

## Transparenz (US-E10-013, US-E19-015 AK3)

- Namen der Führungskräfte, nur wenn mindestens eine Sicht wirksam ist, je Sicht aus deren eigener Quelle: für die Team-Sicht die Rolle dieses Plugins (abgeleitet und manuell), für Team-Compliance und Eskalation die Quelle von `local_ltqcompliance` (Profilfeld oder Rolle, über `\local_ltqcompliance\local\team::managers_of()` per Feature Detection, QA-TV0.1.0-003). Je Sicht die Datenarten in Klartext (Team-Sicht nach den Feldern der Freigabe; Team-Compliance ab 0.1.1 nach dem Umfang der Freigabe von `local_ltqcompliance:team`: Status und Frist, nur Status oder nur der Name in der Liste, über `\local_ltqcompliance\local\compat::team_fields()` per Feature Detection, QA-TV0.1.1-001), Rechtsgrundlage und Datum der Freigabe der Team-Sicht ohne verantwortliche Person. Rollen mit `local/ltqcompliance:viewall` erscheinen als „Bildungsmanagement“ mit Rollenname und Zahl der Personen, ohne Namen (D9); die Zahl der aktiven Website-Administratorinnen und -Administratoren steht unter „Administration“ (QA-TV0.1.0-008). Ohne Zuordnung oder ohne wirksame Sicht: „Keine Führungskraft sieht deine Lerndaten“ (AK3). Ist eine Sicht von `local_ltqcompliance` wirksam, deren Quelle aber nicht lesbar, steht statt dessen ein neutraler Hinweis mit Verweis auf das Bildungsmanagement.
- Die Seite rechnet bei jedem Aufruf. Nach jeder Freigabe, jedem Widerruf, jedem Schalten der Schlüssel `local_ltqteamview`, `local_ltqcompliance`, `local_ltqcompliance:team` und `local_ltqcompliance:escalation` und nach jeder Änderung der Einstellungen `dutyenrolmethods` und `managerroleid` (QA-TV0.1.0-016) erhält jede aktive Person mit Führungskraft genau einen Hinweis im Benachrichtigungszentrum in ihrer Sprache (AK2, Adhoc-Aufgabe `notify_visibility_change`, nur mit wirksamem Schlüssel `transparency`).

## Web Services

| Funktion | Art | Prüfung |
|---|---|---|
| `local_ltqteamview_get_team_status(userid = 0)` | lesen, nur AJAX | `view`, wirksamer Hauptschlüssel (`featuredisabled`), Person im Team (`notinteam` mit Ereignis); Ereignis `team_status_viewed` bei jedem Aufruf; Rückgabe `members[]` (`userid`, `fullname`, `courses[]` mit `courseid`, `coursename`, `origin`, `status`, `timedue`) und `visiblefields[]` |
| `local_ltqteamview_get_visibility()` | lesen, nur AJAX | `viewvisibility`, wirksamer Schlüssel `transparency`; Rückgabe zusätzlich `admins` (Zahl) |

Beide Funktionen sind nicht im offiziellen Mobil-Dienst (`MOODLE_OFFICIAL_MOBILE_SERVICE`), sondern nur für AJAX mit Sitzungsschlüssel, wie in `docs/phase-5/07-datenmodell-und-schnittstellen.md` Abschnitt 6.2 vorgesehen (QA-TV0.1.0-007). Eine Nutzung in der Moodle App wäre ein eigener Übertragungsweg und braucht eine Entscheidung im Rahmen von OP-7.Z14. Kein schreibender Web Service für die Zuordnung in 0.1.0 (D5).

## Öffentliche Schnittstelle

`\local_ltqteamview\api\relations` (stabil ab 0.1.0, `@since` im PHPDoc): `role_id()`, `source_safe()`, `source_problem()`, `managers_of()`, `members_of()`, `is_member()`, `resolve()`, `derive()`, `derive_all()`, `remove_derived()`, `retired_values()`, `release_value()`, `revoke_manager()`, `revoke_suspended()`, `count_assignments()`; ab 0.1.1 zusätzlich `can_view_member()`, `visible_members_of()` und `visible_managers_of()` (Mitglieder und Führungskräfte nur mit `local/ltqteamview:viewmember` im Nutzerkontext der Person, wie die Team-Sicht; `local_ltqcompliance` 0.1.1 delegiert an diese Methoden, QA-K0.1.1-001). Die Methoden prüfen keinen Feature-Schlüssel: Die Zuordnung ist Datengrundlage; Anzeige und Eskalation prüfen ihre eigenen Schlüssel.

## Datenschutz

Keine eigenen Tabellen. Der Privacy Provider (Muster P3 mit Verknüpfungen, Anfrage-Schnittstellen ohne eigene Daten) beschreibt die Verknüpfungen zu `core_role` (abgeleitete Zuweisungen), `core_user` (Anmeldename, ID-Nummer oder E-Mail-Adresse der Führungskraft als Abgleichswert), den Profilfeld-Plugins `profilefield_*` (Werte des Profilfelds, Export und Löschung durch deren Provider) und `core_message` (Hinweise) und meldet für die Anfragen des Privacy-Subsystems keine eigenen Kontexte; Export und Löschung übernehmen die Provider des Kerns (Quelle: Moodle Privacy API, https://moodledev.io/docs/apis/subsystems/privacy). Die Zuordnung endet mit Sperrung oder Löschung. Die Einstellung `retiredvalues` enthält den Abgleichswert gelöschter Führungskräfte nur so lange, wie ein Profilfeld ihn noch nennt. Freigabenachweise liegen in `local_ltqconsole`; ab dessen Version 0.1.1 bleiben sie bei der Deinstallation als Nachweis erhalten und werden als widerrufen markiert (OP-7.Z18). Verweigerte Zugriffe protokolliert `member_access_denied` mit `relateduserid`. Mitbestimmung nach § 87 Abs. 1 Nr. 6 BetrVG und Datenschutz-Folgenabschätzung siehe OP-7.K05 und OP-7.Z14.

## Deinstallation

Entfernt die abgeleiteten Zuweisungen (`component = 'local_ltqteamview'`), die Einstellungen (auch `retiredvalues` und `synccursor`), die Flags in der Steuerkonsole und offene Adhoc-Aufgaben. Die Freigaben bleiben ab `local_ltqconsole` 0.1.1 als Nachweis erhalten; noch gültige werden zum Zeitpunkt der Deinstallation widerrufen, eine erneute Installation braucht eine neue Freigabe (OP-7.Z18, Muster P5). Die Rolle `ltqlinemanager`, manuelle Zuweisungen und das Profilfeld bleiben (D7); eine erneute Installation übernimmt die Rolle.

## Entscheidungen

Die Umsetzungsvorgabe ist nicht Teil des Repositorys; ihre tragenden Festlegungen stehen oben. Die offenen Entscheidungen D1 bis D10 sind mit dem jeweils vorgeschlagenen Standard umgesetzt und im [Register offener Punkte](../../../docs/offene-punkte/README.md) als OP-7.Z03 bis OP-7.Z12 zur Bestätigung durch die Produktleitung geführt:

| ID | Frage | Umsetzung in 0.1.0 |
|---|---|---|
| D1 | Dashboard-Block (US-E10-003 AK1, AK5) mit einem `local`-Plugin nicht möglich | Hauptnavigation „Mein Team“, nur mit Team |
| D2 | Eigene Freigabe für die Ableitung | nein, `relations` zeigt niemandem Daten |
| D3 | Frist für Kurse ohne Pflichtschulungsregel | keine Frist, nie überfällig (`timeend` ist Zugangsende, keine Lernfrist) |
| D4 | Entzug bei Sperrung auch mit Schlüssel aus | ja, nur entziehend |
| D5 | Leere Spalte im CSV; Web Service für die Zuordnung | leere Spalte entfernt; kein Web Service |
| D6 | Mindestgruppengröße | Zählung je Status erst ab dem Wert von Compliance (sonst 5), keine eigene Einstellung |
| D7 | Rolle bei Deinstallation löschen | behalten |
| D8 | Kein Screen aus Phase 6 | Kernkomponenten, Abnahme durch Design vor Alpha anhand `design/screenshots/teamview-*.png` |
| D9 | Bildungsmanagement auf der Transparenzseite | Rollennamen und Zahl der Personen |
| D10 | Doppelte Einstiege „Mein Team“ und „Team-Compliance“ | umgesetzt in Compliance 0.1.1: Eintrag „Team-Compliance“ fehlt, wenn die Team-Sicht für die Person wirksam ist und Compliance an sie delegiert (dasselbe Team, QA-K0.1.1-002), erreichbar über den Link der Team-Sicht; Compliance 0.1.0 zeigt beide. Bestätigung der Produktleitung offen (OP-7.Z12) |

## Bekannte Grenzen

- Mit `local_ltqcompliance` 0.1.0 (ohne `api::get_team_assignments()`) erscheinen Pflichtschulungen als Einschreibung ohne Frist; ab 0.1.1 mit Frist (OP-7.Z02).
- Der Eintrag in der Hauptnavigation wird fünf Minuten zwischengespeichert; Rollenänderungen im Nutzerkontext, Änderung, Sperrung und Reaktivierung eines Mitglieds leeren den Eintrag der Führungskraft sofort, eine Löschung leert den ganzen Cache (QA-TV0.1.0-015).
- Rollen mit `moodle/course:isincompletionreports` werden aus der Rollendefinition gelesen und nur im Kurskontext ausgewertet; Überschreibungen in einzelnen Kursen und Zuweisungen im Kursbereich bleiben unberücksichtigt.
- Das Profil-Muster von `local_ltqcompliance` 0.1.0 (Quelle `profile`) kennt die gemerkten Werte gelöschter Führungskräfte nicht; ab 0.1.1 merkt Compliance sie selbst und delegiert mit sicherer Quelle an dieses Plugin (OP-7.Z02).
- Barrierefreiheit: axe-core 4.10 ohne Verstöße in Boost und `theme_ltq` hell und dunkel bei 1280 und 320 Pixeln; die Unterstreichung des Dateinamens im Dateiauswahlfeld der Importseite liegt ab 0.1.1 in `theme_ltq` 0.3.1 (OP-7.Z17), die Umgehung in `styles.css` ist entfernt; Screenreader-Prüfung (NVDA mit Firefox im Tabellenmodus) steht aus (OP-7.Z13).

## Quellen

- Stories: `docs/phase-1/stories-E10-E28-steuern-ki.md` (US-E10-003, US-E10-010, US-E10-013), `docs/phase-1/stories-E16-E29-betrieb.md` (US-E16-014, US-E19-015).
- Architektur: `docs/phase-5/01-gesamtarchitektur.md` Abschnitt 4.2, `docs/phase-5/07-datenmodell-und-schnittstellen.md` Abschnitt 4.1, 6.2 und 7.2, `docs/phase-5/05-open-source-security-privacy.md` Abschnitt 9.3; ADR-0007, ADR-0012, ADR-0013, ADR-0029.
- Kern (geprüft in `MOODLE_501_STABLE`, `MOODLE_502_STABLE`, `MOODLE_503_STABLE`): `lib/accesslib.php` (`role_assign()`, `role_unassign_all()`), `lib/classes/hook/access/after_role_assigned.php`, `user/classes/hook/extend_user_menu.php` (`add_menu_item()` ab 5.3), `user/classes/output/myprofile/manager.php`, `auth/oauth2/classes/auth.php` (Reihenfolge Ereignis und Profilfelder), `lib/csvlib.class.php` (`load_csv_content()`), `lib/moodlelib.php` (`delete_user()`, Ereignis `user_deleted` mit `username`, `email`, `idnumber`), `lib/classes/task/manager.php` (`get_queued_adhoc_task_record()`), `lib/completionlib.php` (`is_tracked_user()`), `admin/roles/classes/privacy/provider.php`.
- Recht: § 87 Abs. 1 Nr. 6 BetrVG (Mitbestimmung bei technischen Einrichtungen zur Leistungs- und Verhaltenskontrolle), Art. 5 Abs. 1 Buchst. c und Art. 25 DSGVO (Datenminimierung, Voreinstellung aus), Art. 35 DSGVO (Folgenabschätzung).
- Barrierefreiheit: WCAG 2.2 Stufe AA (1.3.1, 1.4.1, 2.1.1, 2.4.3, 4.1.2), axe-core aus `lib/behat/axe` des Kerns.
