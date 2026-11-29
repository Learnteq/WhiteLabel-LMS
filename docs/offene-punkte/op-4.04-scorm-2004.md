# OP-4.04: Umfang von SCORM 1.2 und 2004 in mod_scorm 5.0 bis 5.3

Stand: 2026-11-14 · Status: verifiziert am Quellcode, Test mit Referenzpaketen offen · Bezug: Lücke L-F66, US-E17-002, US-E17-005, US-E20-011, US-E29-009

## Methode und Quellenlage
- Primärquelle ist der Quellcode von `mod_scorm` im Repository github.com/moodle/moodle, Zweige MOODLE_500_STABLE bis MOODLE_503_STABLE (Build 20261112) und `main`, abgerufen am 2026-11-14. Ab 5.1 liegt das Modul unter `public/mod/scorm`, in 5.0 unter `mod/scorm`.
- Nutzerdokumentation und Tracker von Moodle waren nicht erreichbar. Aussagen zu Tracker-Vorgängen (z. B. MDL-51757) stammen nur aus Code-Kommentaren.
- Was SCORM 2004 inhaltlich fordert (Editionen, Shared Data), ist Fachwissen aus der ADL-Spezifikation und als Annahme gekennzeichnet.

## Ergebnis
1. **Unterstützte Formate:** `mod_scorm` hat drei Laufzeit-Datenmodelle: SCORM 1.2 (`scorm_12.js`), SCORM 2004 (intern „SCORM_1.3“, `scorm_13.js`, `scorm_13lib.php`, `sequencinglib.php`) und AICC einschließlich HACP (`aicc.js`, `aicclib.php`). Das gilt unverändert für 5.0 bis 5.3.
2. **Kein Fortschritt zwischen den Versionen:** Die Datenmodelle und die Sequenzierung sind in 5.0 bis 5.3 byte-identisch. Einzige Änderung ist in 5.3 das Entfernen eines `xml_parser_free()`-Aufrufs in `scormlib.php`. Die Einstellungen (`settings.php`) sind in allen Zweigen gleich.
3. **SCORM 2004 nur teilweise:** Das Laufzeit-Datenmodell `cmi.*` von SCORM 2004 ist weitgehend vorhanden, ebenso `adl.nav.request`. **Simple Sequencing and Navigation ist unvollständig:** `sequencinglib.php` enthält fünf Stellen mit dem Kommentar „MDL-51757 - this part of the SCORM 2004 sequencing and navigation was not completed“, die mit einer Ausnahme abbrechen. Der Sequenzierungs-Handler bedient nur Vor und Zurück. Das Datenmodell `adl.data` (Shared Data, nach Fachwissen Teil der 4th Edition, Annahme) fehlt.
4. **Versionserkennung:** Pakete gelten als SCORM 2004, wenn `schemaversion` „1.3“, „CAM 1.3“, „2004 3rd Edition“ oder „2004 4th Edition“ lautet. Jeder andere oder fehlende Wert fällt still auf SCORM 1.2 zurück.
5. **cmi5:** Weder 5.0 bis 5.3 noch `main` enthalten eine Datei mit „cmi5“ im Pfad. cmi5 gibt es im Kern nicht. Der Kern hat eine xAPI-Bibliothek (`lib/xapi`), aber keinen cmi5-Launch.

## SCORM 2004 im Detail

| Bereich | Stand im Kern | Beleg |
|---|---|---|
| Datenmodell `cmi.*` | vorhanden: completion_status, success_status, score, progress_measure, scaled_passing_score, objectives, interactions, suspend_data, learner_preference, location, session_time, total_time, comments_from_learner, comments_from_lms, launch_data, max_time_allowed, time_limit_action u. a.; `cmi._version` = „1.0“ | scorm_13.js |
| Navigation `adl.nav.request`, `adl.nav.request_valid` | vorhanden, inkl. choice und jump im Muster | scorm_13.js |
| Shared Data `adl.data` | keine Fundstelle | scorm_13.js, scorm_13lib.php |
| Manifest-Elemente ADLCP und ADLNAV | geparst: prerequisites, maxtimeallowed, timelimitaction, datafromlms, masteryscore, completionthreshold, hideLMSUI, constrainedChoiceConsiderations | datamodels/scormlib.php |
| Sequenzierung (Rollup, Regeln, Flow) | teilweise; fünf Abbruchstellen (MDL-51757), offene TODOs (u. a. „$PREVDIRECTION NOT DEFINED YET“, Fall success_status ohne normalisierte Messung) | sequencinglib.php, scorm_13lib.php |
| Sequenzierungs-Anfragen per AJAX | nur `scorm_seq_flow` für forward und backward | sequencinghandler.php |
| Meldung „Unsupported Navigation Request“ | als Fehlerausgabe vorgesehen | sequencinglib.php |
| Begrenzung der Versuche | laut Hilfetext nur für SCORM 1.2 und AICC | lang/en/scorm.php `maximumattempts_help` |
| „Status erzwingen: abgeschlossen“ | laut Hilfetext nur SCORM 1.2 | lang/en/scorm.php `forcecompleted_help` |

**Fachliche Einordnung (Annahme, nicht im Kern belegt):** Pakete, die nur das Datenmodell von SCORM 2004 nutzen und linear oder mit freier Wahl navigieren, laufen voraussichtlich. Pakete mit komplexen Sequenzierungsregeln (Vorbedingungen über Lernziele, Rollup über mehrere Ebenen, eingeschränkte Wahl) oder mit Shared Data der 4th Edition können abbrechen oder falsch bewerten.

## Belegtabelle

Alle Pfade: github.com/moodle/moodle, abgerufen 2026-11-14. Für 5.1 bis 5.3 mit Präfix `public/`.

| Aussage | Zweig | Pfad |
|---|---|---|
| Datenmodelle 1.2, 2004, AICC | 500 bis 503 | mod/scorm/datamodels/{scorm_12.js, scorm_13.js, aicc.js, scorm_12lib.php, scorm_13lib.php, aicclib.php} |
| Versionserkennung und Rückfall auf 1.2 | 500 bis 503 | mod/scorm/datamodels/scormlib.php, Funktionen `scorm_get_manifest()` und `scorm_parse_scorm()` |
| Datenmodelle und Sequenzierung identisch 5.0 bis 5.3 | 500 bis 503 | mod/scorm/datamodels/ (Vergleich der Zweige) |
| Einzige Änderung: `xml_parser_free()` entfernt | 503 | public/mod/scorm/datamodels/scormlib.php |
| Fünf Stellen MDL-51757 „not completed“ | 500 bis 503 | mod/scorm/datamodels/sequencinglib.php (in 5.0 Zeilen 424, 455, 483, 510, 596) |
| TODO $PREVDIRECTION, TODO success_status | 503 | public/mod/scorm/datamodels/scorm_13lib.php |
| Handler nur forward und backward | 503 | public/mod/scorm/datamodels/sequencinghandler.php |
| Kein `adl.data` | 503 | public/mod/scorm/datamodels/scorm_13.js |
| Versuchsbegrenzung nur 1.2 und AICC; Status erzwingen nur 1.2 | 503 | public/mod/scorm/lang/en/scorm.php |
| Admin-Einstellungen und Defaults | 500 bis 503 | mod/scorm/settings.php |
| Modulversionen 2025041400, 2025100601, 2026042000, 2026100500 | 500 bis 503 | mod/scorm/version.php |
| Berichts-Unterplugins basic, graphs, interactions, objectives | 500 bis 503 | mod/scorm/report/*/version.php |
| Kein cmi5 | 500 bis 503, main | gesamter Dateibaum (Dateinamen) |
| xAPI-Bibliothek vorhanden | 500 bis 503 | lib/xapi/classes/api.php |

## Folgen für Lücke L-F66 (SCORM 1.2 und 2004 vollständig)
- Die Bewertung „teilweise“ für Standard-Moodle ist bestätigt. Für SCORM 1.2 zeigt der Code keine kommentierten Lücken im Laufzeitmodell. SCORM 2004 ist bei Sequencing and Navigation und Shared Data nachweislich unvollständig.
- Die Entscheidung „bewusst nicht schließen“ bleibt richtig: Seit 5.0 gibt es im Kern keinen Fortschritt bei SCORM 2004. Eine eigene Laufzeit neben `mod_scorm` widerspräche Clean Core.
- US-E29-009 (Beitrag an den Kern) erhält ein konkretes Ziel: die fünf Abbruchstellen aus MDL-51757 in `sequencinglib.php`. Aufwand und Annahmechance beim Kern sind offen.
- US-E20-011 (Migrationsbericht) prüft je Paket: (1) `schemaversion` außerhalb der erkannten Werte, (2) `imsss:sequencing` mit Regeln über Vorwärts- und Rückwärtsnavigation hinaus, (3) Nutzung von `adl.data` bzw. `adlcp:data` im Manifest. Treffer werden als „eingeschränkt lauffähig“ ausgewiesen.
- cmi5 (US-E17-005, R3) bleibt strategischer Pfad, braucht aber ein Plugin, weil der Kern kein cmi5 enthält. Ein geeignetes Plugin ist nicht ausgewählt (Phase-2-Kriterien nach ADR-0010).
- Der Wettbewerbsvergleich (Phase 4) kann den Hinweis „Umfang der Kernunterstützung ist nicht verifiziert (OP-4.04)“ durch einen Verweis auf dieses Dokument ersetzen. Das ist eine Folgeänderung außerhalb dieses Arbeitspakets.

## Konfigurationswerte für das Default-Preset

Die Kern-Defaults sind bereits restriktiv. Das Preset erzwingt sie, damit Kunden-Admins keine externen Pakete oder AICC-HACP freischalten (HACP überträgt Daten ohne Anmeldung an externe Pakete):

```php
$CFG->forced_plugin_settings['scorm'] = [
    'allowtypeexternal' => 0,     // keine extern gehosteten imsmanifest.xml
    'allowtypelocalsync' => 0,    // kein automatisches Nachladen von Paketen
    'allowtypeexternalaicc' => 0, // keine direkten AICC-URLs
    'allowaicchacp' => 0,         // kein AICC HACP ohne Anmeldung
];
```

Nicht erzwungen, nur als Default empfohlen:
- `scorm/scormstandard` = 0 (Kern-Default). Der Standardmodus würde SCORM-1.2-Pakete, die mehr Daten speichern als die Spezifikation erlaubt, abschneiden. Für die Migration aus anderen Systemen ist Kompatibilität wichtiger.
- Die übrigen Aktivitätsdefaults (Navigation, Versuche, Bewertung) bleiben Kern-Default und sind je Aktivität änderbar.

## Offene Fragen
1. Test mit Referenzpaketen: Welche Pakete der ADL-Testsuite für SCORM 2004 3rd und 4th Edition laufen auf 5.0 und 5.3? Ohne Test bleibt die fachliche Einordnung oben eine Annahme.
2. Wie viele Pakete in typischen Kundenbeständen nutzen komplexe Sequenzierung? Das bestimmt, ob US-E29-009 Priorität bekommt.
3. Stand von MDL-51757 im Moodle-Tracker (offen, zugewiesen, geplant) ist nicht prüfbar, weil der Tracker nicht erreichbar ist.
4. Welches cmi5-Plugin erfüllt die Kuratierungskriterien aus ADR-0010? Nicht Teil dieses Arbeitspakets.
