# OP-2.03: Kontaktentwürfe für Plugin-Maintainer

Stand: 2026-11-14 · Status: vorbereitet (Entwürfe fertig, Versand erst nach Freigabe durch die Produktleitung) · Verantwortlich: Produktleitung

Bezug: OP-2.03 in `phase-2/04-ergebnis-phase-2.md`, ADR-0010 (Maintainer-Kooperation statt Fork), ADR-0007 (personenbezogene Auswertungen), Bewertungen in `phase-2/data/kategorie-*.json` und `phase-2/data/evidenz-*.json`.

Nichts aus diesem Dokument wurde versendet oder veröffentlicht. Alle Entwürfe sind Vorlagen.

## Grundsätze für alle Kontakte

- **Upstream first:** Wir bitten nicht um Arbeit, sondern bieten Mitarbeit an (Pull Requests, Tests, CI). Kein Fork, solange der Maintainer einen gemeinsamen Weg sieht (ADR-0010).
- **Absender:** „Learnteq UG“, ohne Personennamen. Für GitHub braucht es ein Organisationskonto der Learnteq UG (offene Frage F1).
- **Keine Werbung:** Kein Produktname, keine Kundenzahlen, keine Links auf eigene Angebote. Kontext nur: „Wir paketieren eine Open-Source-Distribution auf unverändertem Moodle 5.0 bis 5.3 und wollen das Plugin dort mitliefern.“
- **Doppelte Anfragen vermeiden:** Für jedes Plugin wurden am 2026-11-14 die Issue- und PR-Listen auf GitHub durchsucht. Gibt es ein passendes offenes Issue, kommentieren wir dort, statt ein neues anzulegen.
- **Lizenz:** Alle Beiträge unter der Lizenz des Plugins (GPL-3.0-or-later).
- **Aufwände:** Personentage (PT) stammen aus den Phase-2-Bewertungen und sind Schätzungen. Wo Phase 2 keine Zahl nennt, ist der Wert als Vorschlag markiert und braucht die Freigabe der Produktleitung.
- **Reihenfolge:** Erst die Plugins mit Entscheidung B und MVP-Bezug, dann die mit D (nur Beobachtung oder Ausweichoption).

## Übersicht

| Prio | Plugin | Entscheidung Phase 2 | Kanal | Bestehende Issues (Abruf 2026-11-14) | Ziel | Angebot |
|---|---|---|---|---|---|---|
| 1 | auth_saml2 | B, Must-MVP US-E16-001 | GitHub-Issues catalyst/moodle-auth_saml2 | kein Issue zur 5.2/5.3-Freigabe; verwandt #984 (geschlossen), #993 (offen) | Freigabe 5.2 und 5.3 | Portierung als PR, CI-Matrix, 4 PT; Privacy-Provider für kvstore 2 PT |
| 2 | mod_customcert | B | GitHub-Issues mdjnelson/moodle-mod_customcert | Archiv: #38 (offen, seit 2016); Prüfseite: #424, #430 (geschlossen, Gegenrichtung); Branding: keins | Archiv-PDF, Datenminimierung Prüfseite, Branding-Hook | PRs mit Tests, 12 PT gesamt |
| 3 | logstore_xapi | B, MVP | GitHub-Issues davidpesce/moodle-logstore_xapi | #835 (PR, 2023 vom Autor geschlossen), #952 und #997 (verwandt, erledigt); keins zum Pseudonym | Pseudonymer Akteur als Option | PR mit Tests, ca. 3 PT |
| 4 | mod_attendance | B, MVP | GitHub-Issues danmarsden/moodle-mod_attendance; Übersetzung über AMOS | Barrierefreiheit: nur #740, #801 (geschlossen) | Befunde und Fixes zur Barrierefreiheit, deutsche Strings, Pflege 5.0-Zweig | Befunde mit Fix-PRs nach dem Audit (Phase 7), Strings über AMOS |
| 5 | tool_certificate, mod_coursecertificate | D (Ausweichoption) | Bugtracker laut Plugin-API: tracker.moodle.org Projekt WPOS; GitHub-Issues aktiviert, 0 offen | WPOS nicht prüfbar (gesperrt); GitHub: keine | Plan für 5.3 erfahren | Tests auf 5.3, Vorschlag bis 2 PT |
| 6 | format_onetopic | D | GitHub-Issues davidherney/moodle-format_onetopic | #263, #265 (5.3, geschlossen); Projekt „Moodle 5.3“ erwähnt | Release für 5.2 und 5.3 | Tests auf 5.2/5.3, Vorschlag bis 2 PT |
| 7 | format_tiles | D | Bitbucket dw8/moodle-format_tiles oder Kontaktformular evolutioncode.uk/contact | nicht prüfbar (Bitbucket-Issues ohne Anmeldung 404) | Plan für 5.2 und 5.3 | Tests auf 5.2/5.3, Vorschlag bis 2 PT |

Bei Prio 5 bis 7 empfiehlt Phase 2 den Kontakt nur bei konkretem Kundenbedarf (Upstream-Option in `phase-2/data/kategorie-k01-*.json` und `phase-2/data/kategorie-k02-*.json`). Die Entwürfe liegen trotzdem bereit, damit der Kontakt ohne Vorlauf möglich ist.

## 1. auth_saml2 (SAML2 Single sign on)

**Kanal und Maintainer**
- Repository: https://github.com/catalyst/moodle-auth_saml2 (Standardzweig MOODLE_500_STABLE, git ls-remote 2026-11-14)
- Issue-Tracker: https://github.com/catalyst/moodle-auth_saml2/issues (Plugin-API, Abruf 2026-11-14)
- Maintainer: Catalyst IT (Brendan Heywood, Rossco Hellmans) laut marketplace.moodle.com/plugins/auth_saml2, Abruf 2026-11-14

**Stand (Fakt, 2026-11-14)**
- version.php im Zweig MOODLE_500_STABLE: `$plugin->supported = [500, 501]`, `requires 2025040400`, Version 2026040204 (raw.githubusercontent.com).
- Kein Zweig für 5.2 oder 5.3 auf GitHub (git ls-remote).
- Plugin-API listet nur 5.0 und 5.1.

**Bestehende Issues und PRs**
- Suche „5.2“: 0 Treffer. Suche „moodle 5“: kein Issue, das eine Freigabe für 5.2 oder 5.3 anfragt.
- #984 „Adding auth_saml2 to a 5.3 (latest) causes composer issues“, geschlossen 2026-10-13: Fehler beim Upgrade von 5.2.3+ auf 5.3; laut Thread durch ein Problem im Upgrade beim Melder verursacht. Zeigt, dass das Plugin auf 5.2 und 5.3 bereits eingesetzt wird.
- #993 „Changes in Moodle 5.3 login button“, offen seit 2026-11-06, ohne Antwort: Beschriftung der Login-Schaltfläche nach Kernänderung in 5.3.
- Privacy: #808 (offen, große Einträge in auth_saml2_kvstore), #515 (offen, Index für kvstore), #271 (2018, GDPR). Kein Issue zum Privacy Provider des kvstore.

**Ziel:** Offizielle Freigabe für 5.2 und 5.3 (supported-Bereich, Release im Plugin-Verzeichnis). Danach getrennt: Privacy-Bewertung des kvstore.

**Angebot:** Portierung und Tests als Pull Request gegen den vom Maintainer gewünschten Zweig, PHPUnit und Behat in der GitHub-Actions-Matrix für 5.2 und 5.3, Behebung von #993 falls gewünscht. Aufwand 4 PT (Schätzung Phase 2), Privacy-Provider 2 PT (Schätzung Phase 2).

**Entwurf GitHub-Issue (Englisch)**

> **Title:** Moodle 5.2 and 5.3 support: offer to help with porting, tests and CI
>
> Hello Catalyst team,
>
> thank you for maintaining auth_saml2. We are Learnteq UG, a small company in Germany. We package an open-source (GPL-3.0) distribution on unmodified Moodle 5.0 to 5.3 and would like to ship auth_saml2 as our SAML2 SSO plugin.
>
> As of today, `version.php` on MOODLE_500_STABLE declares `$plugin->supported = [500, 501]`, and we could not find a branch or an open issue about 5.2 or 5.3 support. Issues #984 and #993 suggest that people already run the plugin on 5.3.
>
> Questions:
> 1. Is 5.2/5.3 support planned, and is there a preferred approach (extend the supported range on MOODLE_500_STABLE, or a new branch)?
> 2. Would you accept a pull request from us?
>
> What we can contribute:
> - a PR that extends support to 5.2 and 5.3, including any fixes the test runs reveal (and #993 if you like)
> - GitHub Actions matrix entries for 5.2 and 5.3 (PHPUnit and Behat)
> - our own test results on PostgreSQL and MariaDB
> - roughly four person-days of work, and follow-up on review comments
>
> We are happy to follow your branching and coding conventions. If you prefer a different channel, please let us know.
>
> Kind regards,
> Learnteq UG

**Folge-Issue (erst nach Antwort auf das erste, Englisch, Kurzentwurf)**

> **Title:** Privacy provider: auth_saml2_kvstore stores session data
>
> The plugin implements `null_provider`, while the table `auth_saml2_kvstore` (fields type, k, value, expire) can hold SimpleSAMLphp session and assertion data. Would you agree to a metadata provider that declares this table and documents its retention via `expire`? We can prepare a PR with tests (about two person-days). Related: #808, #515.
>
> Kind regards,
> Learnteq UG

**Kurzfassung (Deutsch):** Wir fragen Catalyst nach dem Plan für die Freigabe 5.2 und 5.3 und bieten einen PR mit Portierung, CI-Matrix und eigenen Testläufen an (ca. 4 PT). Bezug auf #984 und #993, damit klar ist, dass wir die vorhandenen Meldungen kennen. Die Privacy-Frage zum kvstore folgt getrennt (ca. 2 PT), um das erste Anliegen nicht zu überfrachten.

## 2. mod_customcert (Custom certificate)

**Kanal und Maintainer**
- Repository: https://github.com/mdjnelson/moodle-mod_customcert (Standardzweig main; Zweige MOODLE_502_STABLE und MOODLE_503_STABLE vorhanden, git ls-remote 2026-11-14)
- Issue-Tracker: https://github.com/mdjnelson/moodle-mod_customcert/issues (marketplace.moodle.com, Abruf 2026-11-14)
- Maintainer: Mark Nelson (mdjnelson), laut Marketplace „currently supported: 5.2 and 5.3“
- Konvention im Tracker (Beobachtung): Issues tragen Zweigangaben im Titel, z. B. „[5.2 + 5.3 + main]“, PRs werden je Zweig eingereicht.

**Stand (Fakt, 2026-11-14)**
- Prüfseite: Template `templates/verify_certificate_result.mustache` (Zweig MOODLE_503_STABLE) zeigt vollen Namen mit Link auf das Nutzerprofil, Kursname mit Link, Zertifikatsname, Ablaufdatum, Ausstellungsdatum.
- Das Plugin hat bereits `db/hooks.php` (Zweige 502 und 503); der Kern bietet die Hook-API (github.com/moodle/moodle, Zweig MOODLE_500_STABLE, Pfad lib/classes/hook/).
- PDF-Archiv: Phase 2 nimmt nach Code-Durchsicht an, dass das PDF bei jedem Abruf neu erzeugt wird (Annahme, nicht getestet). Issue #38 bestätigt das Fehlen einer Server-Ablage indirekt.

**Bestehende Issues und PRs**
- **Archiv:** #38 „Add ability to save certificates on the server“, offen seit 2016-09-12, Label enhancement. Inhalt: Kopie je Ausstellung speichern, damit sich Zertifikate durch dynamische Inhalte nicht nachträglich ändern. Genau unser Thema. #765 (geschlossen 2026-02-14) verweist darauf.
- **Prüfseite:** #424 und #430 (geschlossen) wünschen **mehr** Angaben auf der Prüfseite. Unser Wunsch geht in die Gegenrichtung; deshalb als Einstellung mit unverändertem Standard formulieren. #643 (Verifikations-API, geschlossen).
- **Branding:** Suche nach brand, branding, hook, theme ohne passenden Treffer auf der ersten Ergebnisseite (80 Treffer gesamt, nur Seite 1 gesichtet).

**Ziel**
1. Ausgestelltes PDF bei Ausstellung archivieren und bei späterem Abruf ausliefern (US-E08-002 AK3).
2. Einstellung zur Datenminimierung der öffentlichen Prüfseite: z. B. Name abgekürzt oder ausgeblendet, kein Profil-Link (US-E08-002 AK2).
3. Hook für Branding-Voreinstellungen neuer Vorlagen (Logo, Farben, Schrift aus Theme oder Mandant, US-E08-003 AK1).

**Angebot:** Drei getrennte PRs mit PHPUnit- und Behat-Tests, Backports nach Wunsch des Maintainers, Privacy-Provider-Ergänzung für die Archivdateien. Aufwand 12 PT gesamt (Schätzung Phase 2, neu:customcert_upstream). Fallback bei Ablehnung: eigene customcertelement_*- oder local-Ergänzung bzw. Theme-Template-Override der Prüfseite (Phase 2).

**Entwurf 1: Kommentar in Issue #38 (Englisch)**

> Hello Mark,
>
> we are Learnteq UG. We package an open-source (GPL-3.0) Moodle distribution and ship mod_customcert in it. Keeping an immutable copy of the issued PDF is a requirement for several of our users (audit trail for mandatory training), so we would like to help with this issue rather than build something on the side.
>
> A possible approach, for discussion:
> - an optional setting per template or site: "Store the PDF when the certificate is issued"
> - the PDF is saved in the module file area, keyed by the issue id; later downloads serve the stored file, with a fallback to on-the-fly generation for older issues
> - the privacy provider exports and deletes the stored files; backup/restore handles them
> - PHPUnit and Behat coverage
>
> Would you accept a PR along these lines? Which branches should it target (main first, then 5.3 and 5.2)? We can dedicate several person-days and will follow up on review comments.
>
> Kind regards,
> Learnteq UG

**Entwurf 2: neues Issue Prüfseite (Englisch)**

> **Title:** [main] Optional data minimisation on the public verification page
>
> Hello Mark,
>
> `verify_certificate_result.mustache` shows the full name with a link to the user profile, plus course name, certificate name and dates. For some sites (for example in the EU under GDPR data minimisation) a public page should reveal less. We have seen #424 and #430, which ask for more information, so we suggest a setting rather than a change of the default:
>
> - setting "Information shown on the verification page": full name (default, current behaviour) / initials only / no name
> - setting to hide the profile link
> - tests for each option
>
> If you agree, we would prepare the PR including backports to the branches you choose. If you prefer that sites solve this with a theme template override, we are fine with that too and would appreciate a short statement so we do not duplicate work.
>
> Kind regards,
> Learnteq UG

**Entwurf 3: neues Issue Branding-Hook (Englisch)**

> **Title:** [main] Hook to provide default branding for new templates
>
> Hello Mark,
>
> we run several branded sites from one codebase. New certificate templates should start with the site's or tenant's logo, colours and font, without patching the plugin. Since mod_customcert already uses `db/hooks.php`, we would propose a hook (core hook API) that is dispatched when a template is created, so that a theme or a local plugin can supply default element values. No behaviour change when nothing listens to the hook.
>
> Would this fit your plans for the element system? We can contribute the hook, documentation in the element authoring guide and tests.
>
> Kind regards,
> Learnteq UG

**Kurzfassung (Deutsch):** Zur PDF-Archivierung kommentieren wir das seit 2016 offene Issue #38 und schlagen eine optionale Ablage mit Privacy- und Backup-Unterstützung vor. Für die Prüfseite schlagen wir eine Einstellung mit unverändertem Standard vor, weil andere Nutzer (#424, #430) mehr statt weniger Angaben wollen. Für Branding schlagen wir einen Hook bei Vorlagenerstellung vor. Wir bieten drei PRs mit Tests an (12 PT gesamt) und richten uns nach den Zweigvorgaben des Maintainers. Hinweis: Wegen der Sicherheitshistorie (9 Advisories 2026, siehe Phase 2) gilt unabhängig davon der Patch-Prozess aus OP-2.05.

## 3. logstore_xapi (Logstore xAPI)

**Kanal und Maintainer**
- Repository: https://github.com/davidpesce/moodle-logstore_xapi (Standardzweig master, git ls-remote 2026-11-14)
- Issue-Tracker: https://github.com/davidpesce/moodle-logstore_xapi/issues
- Maintainer: David Pesce; als Developer genannt jerrett fowler und Ryan Smith (marketplace.moodle.com/plugins/logstore_xapi, Abruf 2026-11-14). 976 Installationen laut Marketplace.

**Stand (Fakt, settings.php und lang/en, Zweig master, 2026-11-14)**
- Abschnitt „Actor identification“ mit den Einstellungen mbox (E-Mail), send_username, send_name, account_homepage, anonymousevents, sendcontent, sendidnumber.
- Ohne mbox und send_username wird der Akteur als account mit Moodle-Nutzer-ID übermittelt (Phase 2, K10). Eine pseudonyme Kennung gibt es nicht.
- Sehr aktive Pflege: Releases 5.2.0 bis 5.4.0 im Oktober 2026 mit mehreren Datenschutzänderungen.

**Bestehende Issues und PRs**
- #835 „File for pseudonymisation“ (PR, 2023-02-18 vom Autor geschlossen, ohne Review und ohne Kommentar des Maintainers).
- #952 „send anonymous events without the hidden user's identity“ (gemergt 2026-10-26), #997 „Personal content in statements can't be left out“ (geschlossen 2026-10-29, gelöst durch Einstellung sendcontent in #1007), #914 (Privacy-Voreinstellungen, gemergt 2026-10-24).
- Kein offenes Issue zu einem pseudonymen Akteur. Gesichtet wurde Seite 1 von 3 der Suche „actor OR anonymise OR anonymize OR privacy OR hash“ (71 Treffer) sowie die Suche „pseudonym“.

**Ziel:** Option „Pseudonymous account name“: account.name = HMAC-SHA256 über die Nutzer-ID mit einem Site-Schlüssel, stabil je Site, nicht umkehrbar ohne Schlüssel. Damit erfüllbar: US-E28-007 AK2 (mandantenspezifisches Pseudonym). Bestätigungsdialog, Audit und ADR-0007-Freigabe bleiben im eigenen dünnen Plugin (neu:xapi_lrs_datenschutz).

**Angebot:** PR mit Einstellung, Schlüsselverwaltung, PHPUnit-Tests und Doku. Aufwand ca. 3 PT (Schätzung Phase 2, K10).

**Entwurf GitHub-Issue (Englisch)**

> **Title:** Option: pseudonymous actor identifier (keyed hash of the user id)
>
> Hello David,
>
> thank you for the recent privacy work (#914, #952, #997 and the "Send content" setting). We are Learnteq UG and package an open-source (GPL-3.0) Moodle distribution; logstore_xapi is part of it, switched off by default.
>
> Under "Actor identification" a site can choose email, username or the Moodle user id. Some of our users must send learning records to an external LRS without any directly identifying value, while still being able to link statements of the same person. We could not find an open issue for this; #835 (2023) touched the topic but was closed without review.
>
> Proposal:
> - new option for the account name: "pseudonymous id", computed as HMAC-SHA256(site key, user id)
> - the site key is generated on first use and stored in plugin config; regenerating it is an explicit admin action with a warning
> - name, email and username are never sent while the option is on
> - PHPUnit tests for all transformers that build an actor; documentation in the README
>
> Would you accept such a PR, and do you have a preference for naming or for where the key lives? We would plan about three person-days and follow your review.
>
> Kind regards,
> Learnteq UG

**Kurzfassung (Deutsch):** Wir knüpfen an die Datenschutzarbeit des Maintainers im Oktober 2026 an und schlagen eine Option für einen pseudonymen Akteur (HMAC der Nutzer-ID mit Site-Schlüssel) vor. Wir verweisen auf #835, damit klar ist, dass wir den früheren, nicht weiterverfolgten Versuch kennen. Angebot: PR mit Tests, ca. 3 PT. Freigabe-Dialog und Audit bleiben bei uns.

## 4. mod_attendance (Attendance)

**Kanal und Maintainer**
- Repository: https://github.com/danmarsden/moodle-mod_attendance (Standardzweig MOODLE_503_STABLE; weitere Zweige MOODLE_501_STABLE, MOODLE_500_STABLE, MOODLE_405_STABLE, git ls-remote 2026-11-14)
- Issue-Tracker: https://github.com/danmarsden/moodle-mod_attendance/issues (Plugin-API, Abruf 2026-11-14)
- Maintainer: Dan Marsden (lead maintainer laut marketplace.moodle.com/plugins/mod_attendance, Abruf 2026-11-14); Phase 2 ordnet ihn Catalyst IT zu.
- Übersetzungen: über AMOS auf lang.moodle.org, nicht über das Repository (Annahme auf Basis des üblichen Moodle-Verfahrens; lang.moodle.org ist aus der Arbeitsumgebung gesperrt, nicht verifiziert).

**Bestehende Issues und PRs**
- Suche „accessibility OR a11y OR wcag OR screen reader“: nur #740 „Only profile picture linked to profile“ und #801 „QR code issue on black monitors“, beide geschlossen. 122 offene Issues insgesamt.

**Stand der eigenen Befunde:** Es gibt noch **keine** Befunde. Die Barrierefreiheitsprüfung der B-Plugins (OP-2.04) ist für Phase 7 geplant. Phase 2 nennt nur Prüfannahmen: Erfassungstabelle mit Radiobuttons je Person und Status (Tastatur, Tabellenbeschriftung), Alternative zur QR-Selbsterfassung (Passwort-Variante vorhanden). Der Entwurf wird deshalb erst nach dem Audit mit konkreten Befunden gefüllt.

**Ziel:** (1) Barrierefreiheitsbefunde mit Fix-PRs einbringen, (2) fehlende oder unpassende deutsche Strings über AMOS beisteuern, (3) Pflegeplan des Zweigs MOODLE_500_STABLE erfragen (OP aus Phase 2, K03: letztes Release dort Dezember 2025).

**Angebot:** Befundbericht mit Schritten zur Reproduktion, Fix-PRs mit Behat-Test je Befund, Übersetzungen über AMOS. Aufwand nach Audit festlegen; Phase 2 enthält nur 5 PT für Preset, Branch-Pinning, Prüfung und eigenen Behat-Test.

**Entwurf GitHub-Issue (Englisch, nach dem Audit zu füllen)**

> **Title:** Accessibility findings (WCAG 2.2 AA) on [page], with fixes offered
>
> Hello Dan,
>
> we are Learnteq UG and package an open-source (GPL-3.0) Moodle distribution that includes mod_attendance. We audited the plugin against WCAG 2.2 AA (axe, NVDA, VoiceOver) on Moodle [version] with plugin version [version]. We did not find existing issues for these points (searched for accessibility, a11y, WCAG, screen reader; only #740 and #801 came up).
>
> Findings:
> 1. [page / component]: [observed behaviour], WCAG [criterion]. Steps to reproduce: [...]
> 2. [...]
>
> We would like to submit pull requests with Behat coverage for each finding. Please tell us which branches to target (MOODLE_503_STABLE first?).
>
> One more question: is MOODLE_500_STABLE still maintained, and until when? This helps us pin the right branch for sites on Moodle 5.0.
>
> German strings: we will contribute missing or improved German translations through AMOS, so no action is needed in the repository.
>
> Kind regards,
> Learnteq UG

**Kurzfassung (Deutsch):** Das Issue wird erst nach dem Audit (OP-2.04, Phase 7) versendet und enthält dann konkrete Befunde mit WCAG-Kriterium und Reproduktionsschritten. Wir bieten Fix-PRs mit Behat-Tests an, fragen nach der Pflege des 5.0-Zweigs und liefern deutsche Strings über AMOS, nicht über das Repository.

## 5. tool_certificate und mod_coursecertificate (Workplace certificate manager, Workplace course certificate)

**Kanal und Maintainer**
- Repositories: https://github.com/moodleworkplace/moodle-tool_certificate und https://github.com/moodleworkplace/moodle-mod_coursecertificate (Standardzweig je MOODLE_500_STABLE, git ls-remote 2026-11-14)
- Bugtracker laut Plugin-API: tracker.moodle.org, Projekt WPOS, Komponente Certificates. tracker.moodle.org ist aus der Arbeitsumgebung gesperrt; bestehende Tickets dort sind **nicht geprüft**.
- GitHub-Issues sind für tool_certificate aktiviert, 0 offene Issues (Abruf 2026-11-14).
- Maintainer: „Moodle Workplace plugins“, laut Marketplace „maintained by the Moodle Workplace team“ (marketplace.moodle.com/plugins/tool_certificate, Abruf 2026-11-14).

**Stand (Fakt, 2026-11-14)**
- version.php beider Plugins im Zweig MOODLE_500_STABLE: `$plugin->supported = [500, 502]`, Release 5.0.11, Version 2026100600. Kein Zweig und keine Freigabe für 5.3.

**Ziel:** Plan für 5.3 erfahren. Phase 2 führt beide als Ausweichoption, falls die Beiträge zu mod_customcert scheitern.

**Angebot:** Testläufe auf 5.3 mit Ergebnisbericht, auf Wunsch PR für den supported-Bereich. Aufwand: Vorschlag bis 2 PT für beide zusammen (keine Schätzung in Phase 2, Freigabe Produktleitung).

**Vorgehen:** Vor dem Versand manuell im Tracker (WPOS) nach „5.3“ suchen. Liegt dort nichts vor, Ticket im WPOS-Projekt; nur wenn das Team auf GitHub verweist, dort ein Issue.

**Entwurf (Englisch, für WPOS-Ticket oder GitHub-Issue)**

> **Title:** tool_certificate and mod_coursecertificate: plans for Moodle 5.3
>
> Hello Moodle Workplace team,
>
> we are Learnteq UG and package an open-source (GPL-3.0) Moodle distribution for 5.0 to 5.3. Both plugins currently declare `supported = [500, 502]` on MOODLE_500_STABLE. Is 5.3 support planned, and is there a timeline?
>
> If it helps, we can run the PHPUnit and Behat suites of both plugins on 5.3 and report the results, or open a pull request for the supported range if the tests pass. Please let us know whether you prefer reports here or on GitHub.
>
> Kind regards,
> Learnteq UG

**Kurzfassung (Deutsch):** Kurze Anfrage nach dem 5.3-Plan für beide Plugins, mit dem Angebot, die Testsuiten auf 5.3 laufen zu lassen. Niedrige Priorität, weil Entscheidung D; dient der Absicherung der Ausweichoption. Vorher Tracker WPOS manuell prüfen.

## 6. format_onetopic (Onetopic format)

**Kanal und Maintainer**
- Repository: https://github.com/davidherney/moodle-format_onetopic (Standardzweig master; Zweige bis MOODLE_501_STABLE, git ls-remote 2026-11-14)
- Issue-Tracker: https://github.com/davidherney/moodle-format_onetopic/issues (Plugin-API)
- Maintainer: David Herney (lead maintainer laut marketplace.moodle.com/plugins/format_onetopic, Abruf 2026-11-14)

**Stand (Fakt, 2026-11-14)**
- version.php im Zweig master: `$plugin->supported = [501, 502]`, Version 2026102700, Release „5.1.1(Minitas)“. Im Plugin-Verzeichnis ist dagegen das Release vom 2026-04-06 mit 5.0 und 5.1 gelistet. Die 5.2-Angabe ist also im Code, aber noch nicht veröffentlicht.
- Kein Zweig und keine Angabe für 5.3.

**Bestehende Issues und PRs**
- #263 „5.3 - core hiddensections_help string deprecated“ und #265 „5.3 - fatal error“, beide geschlossen am 2026-08-06; #265 lag laut Seite auf einem Projekt-Board „Moodle 5.3“. 16 offene Issues insgesamt.
- Kein offenes Issue zur Veröffentlichung für 5.2 oder 5.3.

**Ziel:** Veröffentlichung für 5.2 und Freigabe für 5.3.

**Angebot:** Testläufe der PHPUnit- und Behat-Suiten auf 5.2 und 5.3, Ergänzung der CI-Matrix per PR. Aufwand: Vorschlag bis 2 PT (keine Schätzung in Phase 2, Freigabe Produktleitung).

**Entwurf GitHub-Issue (Englisch)**

> **Title:** Release for Moodle 5.2 and support for 5.3: offer to help with tests and CI
>
> Hello David,
>
> thank you for maintaining Onetopic. We are Learnteq UG and package an open-source (GPL-3.0) Moodle distribution for 5.0 to 5.3.
>
> We noticed that `version.php` on master already declares `supported = [501, 502]`, while the plugins directory still lists the April 2026 release for 5.0 and 5.1. We also saw #263 and #265 for 5.3. Are a 5.2 release and 5.3 support planned?
>
> We can help with:
> - running the PHPUnit and Behat suites on 5.2 and 5.3 and reporting results
> - a pull request adding 5.2 and 5.3 to the GitHub Actions matrix
> - fixes for anything the test runs reveal
>
> Kind regards,
> Learnteq UG

**Kurzfassung (Deutsch):** Der Maintainer arbeitet erkennbar an 5.3 (#263, #265) und hat 5.2 im Code bereits deklariert. Wir fragen nur nach dem Release-Plan und bieten Tests und CI-Matrix an. Niedrige Priorität (Entscheidung D), Versand bei Kundenbedarf.

## 7. format_tiles (Tiles format)

**Kanal und Maintainer**
- Repository: https://bitbucket.org/dw8/moodle-format_tiles/ (Plugin-API, Abruf 2026-11-14); Zweige moodle43 bis moodle51, kein Zweig für 5.2 oder 5.3 (git ls-remote 2026-11-14). Kein GitHub-Repository gefunden.
- Bugtracker laut Plugin-API: https://bitbucket.org/dw8/moodle-format_tiles/issues. Ohne Anmeldung lieferte die Seite am 2026-11-14 HTTP 404; bestehende Issues sind **nicht geprüft**.
- Weitere Kontakte laut Marketplace (Abruf 2026-11-14): Kontaktformular https://evolutioncode.uk/contact, Doku https://evolutioncode.uk/tiles.
- Maintainer: David Watson (lead maintainer laut marketplace.moodle.com/plugins/format_tiles, Abruf 2026-11-14).

**Stand (Fakt, 2026-11-14)**
- version.php im Zweig moodle51: `$plugin->supported = [501, 501]`, Release 5.1.0.2, Version 2026012570. Marketplace: „Supports Moodle 3.3-5.1“, letztes Release 2026-01-25.

**Ziel:** Plan für 5.2 und 5.3 erfahren.

**Angebot:** Testläufe auf 5.2 und 5.3 mit Bericht; auf Wunsch Patches. Aufwand: Vorschlag bis 2 PT (keine Schätzung in Phase 2, Freigabe Produktleitung).

**Vorgehen:** Mit angemeldetem Bitbucket-Konto prüfen, ob die Issue-Liste öffentlich ist und ob es bereits ein Ticket zu 5.2/5.3 gibt. Falls nicht nutzbar: Kontaktformular.

**Entwurf (Englisch, für Bitbucket-Issue oder Kontaktformular)**

> **Title:** Plans for Moodle 5.2 and 5.3: offer to help with testing
>
> Hello David,
>
> thank you for maintaining Tiles. We are Learnteq UG and package an open-source (GPL-3.0) Moodle distribution for 5.0 to 5.3. The latest branch we can see is moodle51 with `supported = [501, 501]`.
>
> Are releases for 5.2 and 5.3 planned? If useful, we can run the plugin's PHPUnit and Behat suites on 5.2 and 5.3 and send you the results, or contribute patches for issues we find. Please let us know which channel you prefer for this.
>
> Kind regards,
> Learnteq UG

**Kurzfassung (Deutsch):** Kurze Anfrage zum 5.2/5.3-Plan mit dem Angebot von Testläufen und Patches. Niedrige Priorität (Entscheidung D, Kachel-Optik ist laut Phase 2 Sache des eigenen Themes), Versand nur bei Kundenbedarf.

## Ablauf nach Freigabe

1. Produktleitung gibt Entwürfe, PT-Rahmen und Absenderkonto frei (F1, F2).
2. Unmittelbar vor dem Versand die Issue-Suche wiederholen (Stand kann sich seit 2026-11-14 geändert haben).
3. Versand in der Reihenfolge der Prio-Spalte; Prio 4 erst nach dem Audit (OP-2.04), Prio 5 bis 7 nur bei Kundenbedarf.
4. Links zu den angelegten Issues und Antworten in diesem Dokument nachtragen; Status von OP-2.03 im Register fortschreiben.
5. Keine Antwort nach 21 Tagen (Vorschlag): einmal freundlich nachfragen. Danach greift der in Phase 2 dokumentierte Fallback je Plugin.

## Offene Fragen

| Nr. | Frage | Zuständig |
|---|---|---|
| F1 | Welches GitHub- und Bitbucket-Konto nutzt die Learnteq UG als Absender (Organisationskonto ohne Personennamen)? | Produktleitung |
| F2 | Freigabe der PT-Rahmen, insbesondere der Vorschläge ohne Phase-2-Schätzung (je bis 2 PT für tool_certificate/mod_coursecertificate, format_onetopic, format_tiles) | Produktleitung |
| F3 | tracker.moodle.org (WPOS) und lang.moodle.org (AMOS) sind gesperrt: bestehende WPOS-Tickets und den Stand der deutschen Strings von mod_attendance manuell prüfen | Produktleitung oder Freigabe Netzwerk |
| F4 | Bitbucket-Issues von format_tiles nur mit Anmeldung prüfbar | Produktleitung |
| F5 | mod_customcert: Annahme „PDF wird bei Abruf neu erzeugt“ vor dem Kommentar in #38 per Test bestätigen | Moodle-Entwicklung |
| F6 | mod_attendance: Befunde aus OP-2.04 (Phase 7) abwarten, erst dann versenden | A11y-Experte |
| F7 | Schlüsselverwaltung für das xAPI-Pseudonym: ein Schlüssel je Site oder je Mandant? Für SaaS mit einer Instanz je Mandant (Annahme) genügt je Site | Moodle-Architekt |

## Quellen (Abruf 2026-11-14)

- Plugin-API: download.moodle.org/api/1.3/pluglist.php, ausgewertet in `phase-2/data/plugin-verzeichnis.tsv` und `phase-2/data/evidenz-*.json`
- Marketplace-Seiten: marketplace.moodle.com/plugins/format_tiles, /format_onetopic, /tool_certificate, /mod_customcert, /logstore_xapi, /mod_attendance; auth_saml2 aus `phase-2/data/kategorie-k07-auth-einschreibung-commerce.json`
- GitHub-Issues und -PRs: catalyst/moodle-auth_saml2 #515, #808, #984, #993; mdjnelson/moodle-mod_customcert #38, #424, #430, #643, #765; davidpesce/moodle-logstore_xapi #835, #914, #952, #997, #1007; danmarsden/moodle-mod_attendance #740, #801; davidherney/moodle-format_onetopic #263, #265
- version.php, settings.php, lang/en und Templates über raw.githubusercontent.com in den genannten Zweigen; Zweiglisten per git ls-remote auf github.com und bitbucket.org
- Moodle-Kern: github.com/moodle/moodle, Zweig MOODLE_500_STABLE, Pfad lib/classes/hook/
