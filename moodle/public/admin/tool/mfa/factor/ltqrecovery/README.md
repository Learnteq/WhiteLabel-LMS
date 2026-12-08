# factor_ltqrecovery: Wiederherstellungscodes für die Mehr-Faktor-Authentifizierung

Unterplugin von `tool_mfa` (Plugintyp `factor`, Pfad `admin/tool/mfa/factor/ltqrecovery`). Es ergänzt die Mehr-Faktor-Authentifizierung des Kerns um einmalige Wiederherstellungscodes für den Fall, dass die Authenticator-App, der Sicherheitsschlüssel oder ein anderer Faktor verloren geht (US-E16-006 AK2, 01 Zeile 120). MFA selbst, das Erzwingen für privilegierte Rollen (AK1) und die Anerkennung eines vom IdP nachgewiesenen Faktors (AK3) sind Kern (`tool_mfa`) bzw. `local_ltqsso`.

Version 0.1.0 (2026121100, MATURITY_ALPHA), Moodle 5.1 bis 5.3 (ADR-0029). Abhängigkeiten: `local_ltqconsole` (hart, Feature-Schlüssel), `tool_mfa` (Kern).

## Voraussetzungen und Installation

1. Plugin nach `admin/tool/mfa/factor/ltqrecovery` kopieren und die Aktualisierung ausführen.
2. Website-Administration > Plugins > Admin-Tools > Mehr-Faktor-Authentifizierung > Mehr-Faktor-Authentifizierung verwalten: „Wiederherstellungscodes“ aktivieren. Der Kern hängt den Faktor dabei an das Ende der Reihenfolge (`factor_order`), damit bei der Anmeldung zuerst die anderen Faktoren angeboten werden; die Reihenfolge so lassen.
3. Feature-Schlüssel `factor_ltqrecovery` in der Steuerkonsole (Instanzebene, ab Werk an). Der Faktor wirkt nur, wenn Kernschalter und Feature-Schlüssel an sind.

## Einstellungen

| Einstellung | Standard | Wirkung |
|---|---|---|
| `enabled` | aus | Kernschalter des Faktors (wie bei allen Faktoren) |
| `weight` | 100 | Gewicht eines Codes. Mit 100 genügt ein Code allein für die Anmeldung, auch für privilegierte Rollen (Ersatz für den verlorenen Faktor). Mit weniger als 100 muss ein Code mit anderen Faktoren kombiniert werden. |
| `codecount` | 10 | Anzahl der Codes je Satz (5 bis 20) |
| `warnthreshold` | 3 | Ab dieser Zahl verbleibender Codes erscheinen Warnung und Link zur Erneuerung |
| `reauthwindow` | 5 Minuten | Zeitfenster der frischen Anmeldung für Konten ohne Kennwort in Moodle (1 bis 60 Minuten) |

Die Sperre nach falschen Eingaben ist die des Kerns (`tool_mfa/lockout`, Standard 10): `auth.php` zählt jeden fehlgeschlagenen Code, der gesperrte Faktor wird nicht mehr angeboten und prüft auch bei direkt abgeschickten Formularen keinen Code mehr. Nach einer vollständigen MFA-Anmeldung setzt der Kern den Zähler zurück.

## Nutzersicht

- **Erzeugen:** Profil > Einstellungen > Einstellungen der Mehr-Faktor-Authentifizierung > Karte „Wiederherstellungscodes“ > „Wiederherstellungscodes erzeugen“. Die Seite `codes.php` verlangt eine erneute Bestätigung (siehe Sicherheit) und zeigt danach die Codes **einmal**: nummerierte Liste in Festbreitenschrift, Schaltflächen „Codes kopieren“, „Als Textdatei herunterladen“ und „Drucken“. Kopieren, Herunterladen und Drucken laufen nur im Browser. Danach sind die Codes nie wieder im Klartext abrufbar.
- **Voraussetzung:** Codes sind Ersatz. Erzeugen geht nur mit einem weiteren aktiven Faktor mit Eingabe (zum Beispiel Authenticator-App, Sicherheitsschlüssel oder E-Mail-Faktor), und nur nach vollständiger MFA-Anmeldung, weil `codes.php` hinter `require_login()` und damit hinter der Weiterleitung von `tool_mfa` liegt. Während „Anmelden als“ lassen sich keine Codes erzeugen (die Person selbst hat nicht bestätigt, QA-R0.1.0-010).
- **Anmelden:** Auf der MFA-Seite „Wiederherstellungscode verwenden“ wählen, Code eingeben (Groß- und Kleinschreibung, Leerzeichen und Bindestriche egal), „Code prüfen“. Der Code ist danach verbraucht. Auch der letzte Code meldet an: Der Zustand der Sitzung hat Vorrang, und die in dieser Anmeldung verbrauchte Zeile zählt für `tool_mfa` bis zum Ende der Sitzung als aktiv (QA-R0.1.0-005). Bei wenigen verbleibenden Codes erscheint auf der nächsten Seite eine Warnung mit Link zur Erneuerung (bei 1 Code in der Einzahl, beim letzten Code „Sie haben Ihren letzten Wiederherstellungscode verwendet“); die Karte in den MFA-Einstellungen zeigt „n von m übrig“.
- **Erneuern:** „Verwalten“ auf der Karte > „Neue Wiederherstellungscodes erzeugen“. Ein neuer Satz entfernt alle Codes des alten Satzes sofort. Einzelne Codes lassen sich auf der Verwaltungsseite des Kerns entfernen (zum Beispiel wenn ein Ausdruck verloren ging).
- **Benachrichtigungen:** Bei jedem verwendeten Code und bei jedem neuen Satz erhält die Person eine Mitteilung (Messaging API: E-Mail erzwungen, Pop-up abschaltbar) mit Zeit, Adresse und verbleibender Anzahl, nie mit einem Code. Die E-Mail ist nicht abschaltbar, damit eine Person, die ein Konto übernommen hat, die Sicherheitsmitteilung nicht vorher ausschalten kann (QA-R0.1.0-009).

## Notfallweg

1. Person hat Faktor verloren, aber Codes: mit einem Code anmelden, alten Faktor auf der MFA-Seite entfernen, neuen Faktor einrichten, neue Codes erzeugen.
2. Person hat Faktor und Codes verloren: Admin setzt die Faktoren der Person über Website-Administration > Plugins > Admin-Tools > Mehr-Faktor-Authentifizierung > „Faktor zurücksetzen“ (`admin/tool/mfa/reset_factor.php`, Kern) zurück, nach Identitätsprüfung außerhalb von Moodle. Danach richtet die Person Faktor und Codes neu ein.
3. Admin selbst ohne Zugang: zweites Admin-Konto oder über die Kommandozeile `tool_mfa` vorübergehend ausschalten (`php admin/cli/cfg.php --component=tool_mfa --name=enabled --set=0`), anmelden, Faktoren zurücksetzen, wieder einschalten.

## Sicherheit

- **Entropie und Format:** 12 Zeichen aus 31 Zeichen (Ziffern 2 bis 9, Großbuchstaben ohne I, L und O), also rund 59,4 Bit je Code; Anzeige in Gruppen zu vier (`7KQM-2WXR-H9TD`). Quelle ist `random_int()` (kryptografisch sicher).
- **Speicherung:** je Code eine Zeile in der Kerntabelle `tool_mfa` (F-D17, A-5.D04): `secret` enthält nur den bcrypt-Hash (`password_hash()`, Kosten 10, eigenes Salz je Code) des normalisierten Codes, `label` eine Nummer, `revoked` markiert verbrauchte oder entfernte Codes. Keine eigene Tabelle, kein Web Service, keine Speicherung im Klartext, auch nicht in der Sitzung.
- **Erneute Bestätigung:** Der Kern 5.1 bis 5.3 hat keinen allgemeinen Mechanismus für sensible Aktionen. Konten mit Kennwort in Moodle (`is_internal()`, zum Beispiel manuell) geben ihr aktuelles Kennwort ein, geprüft mit `validate_internal_user_password()` des Kerns; nach fünf falschen Kennwörtern hilft nur eine neue Anmeldung. Konten ohne Kennwort in Moodle (SSO, LDAP) brauchen eine Anmeldung innerhalb des Zeitfensters, sonst bietet die Seite „Abmelden und erneut anmelden“ an und führt danach zurück. Die Bestätigung gilt zwei Minuten für genau eine Erzeugung; ein Einmal-Token verhindert, dass Neuladen der Ergebnisseite neue Codes erzeugt.
- **Prüfung in konstanter Zeit:** Jede Eingabe wird gegen alle unverbrauchten Hashes der Person und bis zur konfigurierten Anzahl gegen einen Hash ohne Treffer geprüft; die Schleife bricht nie ab. Dauer und Anzahl der Prüfungen verraten weder den passenden Code noch die Zahl der verbleibenden Codes. Eine Sperre des Kerns (Lock-API) je Person verhindert, dass parallele Anfragen denselben Code zweimal verwenden.
- **Einmaligkeit und Erneuerung:** Ein passender Code wird sofort und nur bedingt (`revoked = 0` in der Bedingung) auf `revoked = 1` gesetzt. Ein neuer Satz löscht alle Zeilen des alten Satzes unter derselben Sperre des Kerns je Person wie die Prüfung, so dass eine parallele Anmeldung keinen alten Code mehr verwenden kann (QA-R0.1.0-008); der Sperrzähler wird übernommen, damit ein neuer Satz keine Sperre aufhebt.
- **Protokoll:** Ereignisse `\factor_ltqrecovery\event\codes_generated` (`count`) und `\factor_ltqrecovery\event\code_used` (`remaining`), Audit-Kategorie `auth`, mit `relateduserid`, ohne Code und ohne Hash (07, Abschnitt 7.2).

## Datenschutz

Muster P2 über den Kern (05 Zeile 673, A-5.D04): Das Plugin speichert selbst nichts (`null_provider`). Die Zeilen in `tool_mfa` exportiert und löscht der Privacy Provider von `tool_mfa` je Person, unabhängig vom Faktor; Mitteilungen gehören zum Messaging des Kerns. Aufbewahrung: bis zur Erneuerung oder Kontolöschung. Die Deinstallation löscht alle Zeilen des Faktors in `tool_mfa` und `tool_mfa_secrets` (zusätzlich zur Aufräumfunktion des Kerns) und die Flags der Steuerkonsole.

## Barrierefreiheit

Codes als geordnete Liste in Festbreitenschrift mit Farbe des umgebenden Textes; für Screenreader liest eine versteckte Fassung jeden Code Zeichen für Zeichen („7 K Q M, 2 W X R, H 9 T D“). Ergebnisse von Kopieren und Herunterladen über eine Live-Region. Bedienung vollständig per Tastatur, Darstellung ab 320 px ohne waagrechtes Scrollen (Rasterliste mit einer Spalte). Ohne JavaScript bleiben die Codes lesbar; die drei Schaltflächen erscheinen erst mit JavaScript. Eingabefeld bei der Anmeldung mit `autocomplete="one-time-code"` und Formathinweis über `aria-describedby`.

## Versionsunterschiede (ADR-0012)

Die genutzte Faktor-API (`object_factor_base`, `plugininfo\factor`, `auth.php`, `action.php`, `login_form`, Tabellen `tool_mfa` und `tool_mfa_secrets`, Einstellungen `lockout` und `factor_order`) ist in 5.1, 5.2 und 5.3 gleich (Diff der Zweige MOODLE_501_STABLE bis MOODLE_503_STABLE). Für 5.1 liefert das Plugin zusätzlich den dort noch gelesenen String `logintitle`. `classes/local/compat.php` prüft nur Steuerkonsole, MFA-Schalter und Lock-Fabrik des Kerns.

## Tests

- PHPUnit (`factor_ltqrecovery_testsuite`): Erzeugung nur nach Bestätigung und nur mit weiterem Faktor, Entropie und Format, nur Hashes gespeichert, Erneuerung widerruft, Code nur einmal gültig, falsche Codes und Sperre, konstante Zahl der Prüfungen, Ereignisse ohne Codes, Mitteilungen mit erzwungener E-Mail, Gewichtung, Anmeldung mit dem letzten Code (Gewicht, Status, Warnung), Warnung in der Einzahl, keine Erzeugung bei „Anmelden als“, Erneuerung nur mit Sperre, Flag aus, Privacy über `tool_mfa`, Installation und Deinstallation.
- Behat ohne JavaScript: Anmeldung mit Code über die MFA-Seite des Kerns, Warnung, Wiederverwendung abgelehnt, Anmeldung mit dem letzten Code bis zur Startseite; Erzeugung mit Kennwort, einmalige Anzeige, Erneuerung macht alte Codes ungültig, Anmeldung mit neuem Code; ohne weiteren Faktor; Flag aus.
- Behat `@javascript @accessibility`: Seite der Codes, Anzeige, MFA-Seite mit Code-Feld in Boost und `theme_ltq` hell und dunkel, auch bei 320 px (nur in der CI).

## Abgrenzungen und offene Punkte

- Kein Web Service für Codes (07, Abschnitt 6.2), keine Verwaltung fremder Codes durch Admins außer über „Faktor zurücksetzen“ des Kerns.
- Die Reihenfolge der Faktoren bestimmt der Kern; wird der Faktor vor andere geschoben, fragt die MFA-Seite zuerst nach einem Code.
- Die Steuerkonsole schaltet den Kernschalter des Faktors nicht mit (ADR-0013 Nr. 6, Aufgabe des Flag-Dienstes); bis dahin müssen beide Schalter an sein.
- Usability (Verständlichkeit von Anzeige und Notfallweg, Screenreader-Ausgabe der Codes mit NVDA und VoiceOver) als offener Punkt für den Nutzertest.
- Upstream: Vorschlag als Kern-Faktor an Moodle HQ (Backlog Phase 2, „Upstream first“) ist offen.
