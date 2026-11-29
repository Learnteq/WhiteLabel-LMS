# OP-2.05: Sicherheitshistorie der B-Plugins

Stand: 2026-11-14 · Status: erste Erhebung abgeschlossen, Prüfung der Moodle Security Advisories (MSA) offen · Verantwortlich: Security-Berater

Bezug: OP-2.05 in `phase-2/04-ergebnis-phase-2.md`, Entscheidungsmatrix `phase-2/data/entscheidungsmatrix.csv` (42 Komponenten mit Entscheidung B, davon 7 im MVP gebündelt), Evidenzdaten `phase-2/data/evidenz-*.json`, ADR-0010 (Maintainer-Kooperation statt Fork), Kontaktentwürfe `op-2.03-maintainer-kontakte.md`.

## Methode und Quellenlage

1. **GitHub Security Advisories:** Für alle 42 Repositories wurde die Seite `github.com/<owner>/<repo>/security/advisories` am 2026-11-14 abgerufen. Die GitHub-API war nicht nutzbar; ausgewertet wurde die öffentliche Seite.
2. **Commit-Historie:** Vollständige Historie aller Zweige (ohne Dateiinhalte) der 42 Repositories, durchsucht nach `security`, `CVE`, `XSS`, `MSA`, `CSRF`, `sesskey`, `injection`, `vulnerab` (Groß- und Kleinschreibung egal). Die Klone im Evidenz-Cache sind flach (ein Commit) und reichen dafür nicht.
3. **Änderungsprotokolle:** `CHANGES.md`, `CHANGELOG.md`, `changelog.md`, `changehistory.md` und `SECURITY.md` im Standardzweig, Stand 2026-11-14.
4. **Websuche** nach MSA und CVE zu den MVP-Plugins (2026-11-14). Sie fand nur Sekundärquellen zu CVE-2026-30884 (mod_customcert).
5. **Nicht geprüft:** moodle.org/security (Moodle Security Advisories, MSA), der Moodle-Tracker und die NVD waren für diese Erhebung gesperrt. Ob es zu einem der Plugins MSA-Einträge gibt, ist deshalb **offen** (siehe Offene Fragen).

**Grenzen:** Commit-Texte zeigen nur, was Maintainer als Sicherheitsthema benennen. Stille Fixes ohne Schlüsselwort werden nicht erfasst. Treffer, die nur ein Wort enthalten (z. B. „dependency injection“, Tags `{sesskey}` in FilterCodes), sind aussortiert. „Version behoben“ nennt die erste Version laut Advisory, Änderungsprotokoll oder Git-Tag; fehlt ein Tag, steht dort der Zweig.

**Bewertungsschlüssel**
- **unauffällig:** keine Advisory, keine Sicherheits-Commits gefunden.
- **gepflegt:** einzelne Sicherheitsfixes, zeitnah und nachvollziehbar behoben.
- **beobachten:** mehrere oder schwere Befunde in kurzer Zeit, oder Fix noch nicht im Standardzweig bzw. Release.
- **Auflage:** Bündelung nur mit Mindestversion oder Zusatzmaßnahme.

## Teil A: Die sieben im MVP gebündelten Plugins

| Plugin | Befund | Datum | Version behoben | Quelle | Bewertung |
|---|---|---|---|---|---|
| mod_customcert | GHSA-8pjr-j7r4-ccjx, CVE-2026-30884, kritisch (CVSS 9,6): Lehrende mit `mod/customcert:manage` in einem Kurs können Zertifikatselemente anderer Kurse lesen und ändern (CWE-639) | 2026-03-15 | 4.4.9, 5.0.3 | github.com/mdjnelson/moodle-mod_customcert/security/advisories/GHSA-8pjr-j7r4-ccjx | Auflage |
| mod_customcert | GHSA-r86f-x9v9-g8j7, mittel: Kursübergreifende Offenlegung von Vorlagen in `load_template.php` | 2026-08-02 | 5.2.4 | Advisory-Liste und CHANGES.md | Auflage |
| mod_customcert | GHSA-9wrp-7wwq-hghj (mittel), GHSA-qwq6-7rgx-6x8m (niedrig), GHSA-jqvj-6wpm-mv8w (niedrig): fehlende Rechteprüfungen, Existenz-Orakel ohne Login | 2026-08-10 | 5.2.5 | Advisory-Liste und CHANGES.md (#872) | Auflage |
| mod_customcert | ohne Advisory: zwei CSRF-Lücken (`ajax.php`, `view.php` downloadown), Signaturpasswörter im Klartext gespeichert und im Formular ausgegeben | 2026-08-15 bis 2026-08-23 | 5.2.6 | CHANGES.md, Commits #877, #878, #879 | Auflage |
| mod_customcert | ohne Advisory: Vorlagenverwaltung prüfte Rechte im falschen Kontext; verborgene Profilfelder sichtbar | 2026-09-15 | 5.2.7 | CHANGES.md | Auflage |
| mod_customcert | GHSA-4xmv-rv36-86m8, mittel: Rechteumgehung in `save_element()` | 2026-09-19 | 5.2.8 | Advisory-Liste und CHANGES.md | Auflage |
| mod_customcert | GHSA-q482-gjmc-jw88, hoch: Web-Service `save_element` umgeht Optionsprüfung (u. a. Passwort-Hash abgreifbar); GHSA-8qc7-g467-47v9, mittel: Mobile-Ausgabe ohne Verfügbarkeitsprüfung | 2026-10-06 | 5.3.1 | Advisory-Liste und CHANGES.md | Auflage |
| mod_customcert | GHSA-xrf9-973c-472v, mittel: Ausstellungsstatus vor Berechtigungsprüfung abgefragt | 2026-10-25 | 5.3.3 | Advisory-Liste und CHANGES.md | Auflage |
| mod_customcert | GHSA-v4rx-4222-4qf3: PDF-Download umgeht Gruppen-Sichtbarkeit. Im CHANGES.md für 5.3.5 eingetragen, Advisory-Seite liefert am 2026-11-14 HTTP 404 (vermutlich noch nicht veröffentlicht, Annahme) | 2026-11-14 | 5.3.5 (laut CHANGES.md; Release in der Evidenz noch 5.3.4) | CHANGES.md im Standardzweig | Auflage |
| mod_attendance | keine Advisory. Sicherheitsfixes: Zugriff auf Anwesenheit anderer (2013), sesskey-Prüfungen (2013, 2015), zusätzliche Statusprüfung (2023-02-14), sesskey aus Redirect-URLs entfernt (2025-04-16, #821) | 2013 bis 2025 | Zweige MOODLE_401_STABLE bis MOODLE_405_STABLE und Standardzweig MOODLE_503_STABLE (Fix #821 dort über PR #822 enthalten) | Commits e6d42e3, 0bf3596 | gepflegt |
| auth_saml2 | keine Advisory. CVE-2025-27773 betrifft die mitgelieferte Bibliothek simplesamlphp/saml2 (`HTTPRedirect.php`); Patch in den Zweigen MOODLE_401_STABLE, MOODLE_404_STABLE und TOTARA_13_STABLE, Release 2025033101 | 2025-03-21 | 2025033101 (ältere Zweige); Standardzweig MOODLE_500_STABLE nutzt simplesamlphp/saml2 v5.0.5 und SimpleSAMLphp 2.4.5 laut composer.lock; ob diese Stände den Fix enthalten, ist nicht verifiziert | Commits cf0ad15, aa8d3d0, 7745bf4; composer.lock | Auflage (Abhängigkeitsprüfung) |
| logstore_xapi | keine Advisory. Sicherheitsrelease 5.0.3: fehlende Rechteprüfung in `report.php` (Fehlerprotokoll für alle Angemeldeten lesbar), TLS-Prüfung zum LRS war abgeschaltet (Zugangsdaten und Lerndaten abhörbar), ungeschützte Ausgabe der LRS-Antwort (XSS). 5.1.1: weitere unescapte Ausgabe im Fehlerbericht | 2026-07-20, 2026-10-23 | 5.0.3, 5.1.1 | Commit 769f2e6, CHANGES.md, SECURITY.md (seit 2026-05-15) | Auflage |
| tiny_cloze | keine Advisory, keine Sicherheits-Commits | n/a | n/a | Advisory-Seite, Commit-Historie (216 Commits) | unauffällig |
| filter_multilang2 | keine Advisory. CHANGELOG nennt unter „Security“ MDL-77525 (Filter vor Textformatierung und Bereinigung anwenden) | ältere Version, im CHANGELOG ohne Datum | laut CHANGELOG in einer 2.0.x-Version, genaue Version nicht verifiziert | CHANGELOG.md (#39) | gepflegt |
| tiny_multilang2 | keine Advisory. Dependabot-Hinweis Nr. 15 betraf nur die JS-Testumgebung (`tests/js/package-lock.json`), nicht den ausgelieferten Code | 2026-09-02 | V1.10 | Commit 06d6237 | unauffällig |

**Zusammenfassung MVP:** Kritischster Fund ist mod_customcert mit neun veröffentlichten Advisories zwischen März und Oktober 2026 (eine kritisch, eine hoch) und einer zehnten in Vorbereitung. Der Maintainer reagiert schnell und veröffentlicht vorbildlich, die Häufung zeigt aber eine laufende Prüfwelle auf einer großen Angriffsfläche (395 PHP-Dateien). logstore_xapi hatte 2026 ein echtes Sicherheitsrelease (TLS-Prüfung aus, fehlende Rechteprüfung). auth_saml2 ist vor allem über die gebündelte SAML-Bibliothek verwundbar.

## Teil B: Übrige B-Plugins (nicht im MVP)

Für alle 35 Repositories lieferte die Advisory-Seite am 2026-11-14 „There aren't any published security advisories“. Die Befunde stammen deshalb aus Commits und Änderungsprotokollen.

| Plugin | Befund | Datum | Version behoben | Quelle | Bewertung |
|---|---|---|---|---|---|
| qtype_coderunner | SSRF über frei wählbaren Jobe-Server im Sandbox-Web-Service; Rechteprüfungen in `quiztrajectory.php`, `prototypeusage.php`, sesskey in `cachepurge.php`; `unserialize()` eingeschränkt (Objekt-Injektion); Prototyp samt Vorlagencode für jeden Angemeldeten abrufbar (gemeldet von Catalyst IT Europe); Twig-Updates; frühere Fixes 2021 (Twig-Sandbox) und 2022 | 2021 bis 2026-11-02 | 5.10.4, 5.10.5, 5.10.8 | changehistory.md, Commits bab106d, d3a5691, 4b16a73 | beobachten |
| qbehaviour_adaptive_adapted_for_coderunner | `unserialize()`-Fallback eingeschränkt (Objekt-Injektion über Sicherungsdateien) | 2026-09-29 | v1.4.8 | Commit c7d4df3 | gepflegt |
| qtype_stack | sesskey-Prüfungen für Fragetests und `adminui/caschat.php`, Validierung von Repeat-Eingaben; die beiden sesskey-Fixes liegen nur im Zweig `dev`, nicht im Standardzweig `master` | 2026-09-30 bis 2026-10-06 | noch nicht im Standardzweig | Commits 31a6fb25, e7c88a82, 71adbf55 | beobachten |
| qtype_gapfill | gespeichertes XSS über Feedback je Lücke; Escaping im XML-Export | 2026-08-12 bis 2026-11-13 | 2.32 laut changelog.md | changelog.md, Commits 78e7b36 (Zweig mdsh_renderer), f84ba28 | gepflegt |
| qtype_formulas | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (396) | unauffällig |
| filter_embedquestion | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (196) | unauffällig |
| filter_filtercodes | SSRF und LFI im Tag `{scrape}` (Issue #361); unsichere Attribute und Links in `{button}`, `{qrcode}`; Kurs-ID-Tags verrieten verborgene Kurse; Fix für `{menuwishlist}`; SECURITY.md vorhanden | 2026-05-02 bis 2026-10-12 | 3.0.0, 3.0.1, 3.1.0 | CHANGELOG.md, Commits 56e9d8d, 2b3dd34, 11cc52a | beobachten |
| filter_shortcodes | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (40) | unauffällig |
| tiny_c4l | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (98) | unauffällig |
| mod_unilabel | Farbwert-Prüfung im Formular (2023); Zugriffsprüfung für Kurse im Kurs-Teaser | 2023-10-31, 2026-10-09 | v5.3.3 | CHANGES.md, Commits 8f84950, 7b28640 | gepflegt |
| mod_interactivevideo | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (297) | unauffällig |
| mod_board | Sicherheitsfixes in 1.405.05 (2025, ohne Details); XSS durch unescapte Ausgabe (MBS-11086) | 2025-07-08, 2026-09-15 | 1.405.05, 1.405.06 | CHANGES.md, Commit 5839f2a | gepflegt |
| mod_kanban | XSS durch unescapte Ausgabe (MBS-11099) | 2026-09-14 | v0.3.10 | Commit 5c2b6b8 | gepflegt |
| mod_scheduler | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (695) | unauffällig |
| block_completion_progress | nur Entfernen einer unnötigen sesskey-Prüfung (kein Sicherheitsbefund) | 2023-01-31 | n/a | Commit 35e4f49 | unauffällig |
| block_xp, availability_xp | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (1117, 66) | unauffällig |
| block_rbreport | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (264) | unauffällig |
| report_coursesize | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (180) | unauffällig |
| report_transcript | keine Sicherheits-Commits; kleines Repository (28 Commits) | n/a | n/a | Commit-Historie | unauffällig (geringe Historie) |
| tool_muprog, tool_mucertify, tool_murelation | keine Sicherheitsfixes; SECURITY.md mit Meldeweg seit 2025-04-25 | n/a | n/a | Commits 90b077d, a2fffcf | unauffällig |
| local_bulkenrol | Self-XSS auf der Bestätigungsseite; sesskey an Kurs gebunden; Fähigkeit mit RISK_PERSONAL markiert | 2026-10-29 bis 2026-10-30 | v5.3-r2 | CHANGES.md | gepflegt |
| tool_mergeusers | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (641) | unauffällig |
| paygw_stripe | XSS-Fix; sesskey vor Abokündigung | 2026-08-22, 2026-10-27 | 2026082200, 2026102700 | Commits 570739b, 0845ec3 | gepflegt |
| paygw_novalnet | keine Sicherheits-Commits; kleines Repository (18 Commits) | n/a | n/a | Commit-Historie | unauffällig (geringe Historie) |
| local_shopping_cart | Sicherheitsprüfungen in Web-Services (2022) und Warenkorb-Verlauf (2025); Abhängigkeit local_wunderbyte_table wegen SQL-Injection-Hotfix angehoben | 2022-08-10 bis 2026-02-17 | v2.0.3-stable (SQL-Injection-Abhängigkeit) | CHANGES.md, Commits c134f2f, 81f5fa1 | beobachten (Abhängigkeit local_wunderbyte_table mitprüfen) |
| tool_lifecycle | zwei XSS-Fixes (MBS-11131, MBS-11132), sesskey für Workflow-Aktionen (MBS-11567) | 2026-10-01 bis 2026-10-05 | 5.2.2 | CHANGES.md | gepflegt |
| tool_objectfs | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (1102) | unauffällig |
| local_maintenance_livecheck | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (251) | unauffällig |
| mod_collabora | Korrektur der Sicherheitsprüfung `securityhelper` | 2026-05-26 | v5.0.3 (Annahme: im Release 2026081000 enthalten) | Commits ce948fc, f2bcfef | gepflegt |
| assignsubmission_collabora | keine Sicherheits-Commits | n/a | n/a | Commit-Historie (108) | unauffällig |
| local_accessibility | CSRF in `resetall.php` (#7); 2024 weitere „security flaws“ behoben | 2024-04-18, 2024-07-31 | v3.0.0 | Commits 3f78dae, 90b880d | gepflegt |
| aiprovider_openaicompatible | keine Sicherheits-Commits; kleines Repository (35 Commits) | n/a | n/a | Commit-Historie | unauffällig (geringe Historie) |

## Beobachtungen

- **Nur ein Repository nutzt GitHub Security Advisories** (mod_customcert). Bei allen anderen sind Sicherheitsfixes nur über Commits, Änderungsprotokolle oder Release-Texte erkennbar. Ein Monitoring, das nur Advisories liest, würde die meisten Fixes übersehen.
- **Nur 5 von 42 Repositories haben eine SECURITY.md** (filter_filtercodes, logstore_xapi, tool_muprog, tool_mucertify, tool_murelation). mod_customcert hat keine, nutzt aber die private Meldefunktion von GitHub.
- **Prüfwelle 2026:** Zwischen August und November 2026 häufen sich Fixes über viele Repositories (customcert, logstore_xapi, coderunner, gapfill, stack, filtercodes, board, kanban, lifecycle, bulkenrol, stripe). Commit-Texte nennen „MDL Shield“ bzw. „mdlshield“ und Meldungen von Catalyst IT Europe. Wir erwarten deshalb weitere Fixes in den kommenden Monaten (Annahme).
- **Fixes außerhalb des Standardzweigs:** Bei qtype_stack liegen sesskey-Fixes nur im Zweig `dev`. Bei auth_saml2 und mod_attendance wurden ältere Fixes zweigweise eingespielt. Bei Bündelung muss die Version je Moodle-Zweig (5.0 bis 5.3) geprüft werden, nicht nur der Standardzweig.
- **Mitgelieferte Bibliotheken:** auth_saml2 (SimpleSAMLphp, xmlseclibs), qtype_coderunner (Twig) und local_shopping_cart (über local_wunderbyte_table) erben Lücken aus Abhängigkeiten. Dafür reicht das Plugin-Monitoring nicht.

## Empfehlung

### 1. Auflagen für das MVP-Bündel
- **mod_customcert:** Mindestversion 5.3.5 oder neuer, sobald veröffentlicht (Fix GHSA-v4rx-4222-4qf3). Bis dahin 5.3.4 nur mit Auflage. Vor jedem Release der Distribution die Advisory-Liste prüfen. Rechte `mod/customcert:manage` im Rollenmodell nur für Kursverantwortliche vergeben.
- **logstore_xapi:** Mindestversion 5.1.1. Einstellung `sslverification` muss aktiv bleiben; der neue Eintrag im Sicherheitsbericht (Check API) gehört in die Betriebsüberwachung.
- **auth_saml2:** Vor Bündelung prüfen, ob simplesamlphp/saml2 v5.0.5 und SimpleSAMLphp 2.4.5 CVE-2025-27773 und spätere Lücken abdecken (z. B. per `composer audit` auf das composer.lock des Plugins). Matrix nennt für auth_saml2 nur 5.0 und 5.1 als freigegeben; Freigabe für 5.2 und 5.3 bleibt Teil von OP-2.03.
- **mod_attendance, tiny_cloze, filter_multilang2, tiny_multilang2:** keine Auflage, normales Monitoring.

### 2. Monitoring-Prozess für Advisories
1. **Abo der Repositories:** Ein GitHub-Organisationskonto der Learnteq UG (offene Frage F1 aus OP-2.03) beobachtet alle gebündelten Repositories mit „Watch, Custom: Releases, Security alerts“. Die Benachrichtigungen gehen an ein Team-Postfach, nicht an Einzelpersonen.
2. **Feeds automatisch auswerten:** Ein wöchentlicher CI-Job liest je Repository den Release-Feed (`/releases.atom`), den Tag-Feed (`/tags.atom`) und den Commit-Feed der relevanten Zweige (`/commits/<zweig>.atom`). Er markiert Einträge mit den Schlüsselwörtern dieser Erhebung und vergleicht die Advisory-Seite mit dem letzten Stand. Treffer werden zu Tickets.
3. **Moodle Security Advisories:** Die MSA-Seite und die Sicherheitsankündigungen von moodle.org abonnieren. MSA betreffen überwiegend den Kern, sind aber Pflicht für das Patch-Management des unveränderten Kerns (Annahme zum Plugin-Anteil, siehe Offene Fragen).
4. **Abhängigkeiten:** Für Plugins mit composer.lock oder package-lock.json (auth_saml2, qtype_coderunner, tiny_multilang2) läuft `composer audit` bzw. `npm audit` in der CI der Distribution. Für mitgelieferte Bibliotheken ohne Lockdatei gilt `thirdpartylibs.xml` als Inventar (siehe Evidenzdaten).
5. **Reaktionszeiten (Vorschlag):** kritisch und hoch: Bewertung in 1 Werktag, Update der Mandanten in 3 Werktagen; mittel: im nächsten Wartungsfenster, spätestens 14 Tage; niedrig: mit dem nächsten Release. Ohne verfügbaren Fix: Funktion per Rolle oder Einstellung abschalten.
6. **Versionsregister:** Je gebündeltem Plugin und Moodle-Zweig wird die eingesetzte Version mit dem Stand der letzten Prüfung geführt (Erweiterung der Entscheidungsmatrix um die Spalten „Mindestversion Sicherheit“ und „letzte Prüfung“).
7. **Eigene Meldungen:** Findet die Learnteq UG selbst eine Lücke, meldet sie diese privat über die GitHub-Meldefunktion oder die SECURITY.md des Plugins und veröffentlicht nichts vor dem Fix (Upstream first, ADR-0010).
8. **Rhythmus:** Diese Tabelle wird zu jedem Release der Distribution und mindestens quartalsweise fortgeschrieben.

### 3. Kontakt zu Maintainern
In den Kontaktentwürfen (OP-2.03) sollte die Bitte stehen, eine SECURITY.md anzulegen und Sicherheitsfixes als GitHub Security Advisory zu veröffentlichen. Für mod_customcert ist das bereits gelebte Praxis.

## Offene Fragen

1. **MSA-Abgleich:** Die Moodle Security Advisories auf moodle.org waren nicht erreichbar. Ob dort Einträge zu einem der 42 Plugins stehen, muss mit Freigabe von moodle.org (oder manuell) geprüft werden.
2. **CVE-Details:** Die NVD war gesperrt. CVE-2026-30884 stammt aus der Advisory selbst; CVE-2025-27773 nur aus Commit-Texten. Details und Schweregrad von CVE-2025-27773 sind nicht verifiziert.
3. **auth_saml2:** Abdeckung von CVE-2025-27773 im Standardzweig MOODLE_500_STABLE (Bibliotheksversionen siehe oben) prüfen.
4. **qtype_stack:** Wann gelangen die sesskey-Fixes aus `dev` in ein Release?
5. **GHSA-v4rx-4222-4qf3 (mod_customcert):** Veröffentlichung der Advisory und des Releases 5.3.5 abwarten und Schweregrad nachtragen.
6. **Organisationskonto GitHub:** Voraussetzung für Abo und Meldeweg (F1 aus OP-2.03).
