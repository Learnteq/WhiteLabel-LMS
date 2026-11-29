# Vision: App-Ökosystem rund um [PRODUKTNAME]

Stand: 2026-11-18 · Verantwortlich: Produktleitung und Chefarchitektur · Status: Konzept mit Entscheidungen des Auftraggebers vom 2026-11-18 (Abschnitt 9.1); OE-03 und OE-06 bis OE-09 offen · Bezug: [ADR-0026](../adr/0026-app-oekosystem.md) (angenommen), Epic E30 im Backlog ([Story-Datei E30](../phase-1/stories-E30-oekosystem.md), Herkunft: [Backlog-Vorschlag E30](oekosystem-backlog-vorschlag.md)), Vision-Absatz und Schicht 6 in der [Zusammenfassung](../00-zusammenfassung.md)

## 0 Lesart

- **[F] Fakt:** belegt im Moodle-Kern (github.com/moodle/moodle, Kerninventar 5.3.1 in `phase-2/data/kern-plugins-moodle-5.3.1.txt`, Abruf 2026-11-14), in einer ADR oder in den Phasendokumenten mit deren Quellen.
- **[A] Annahme:** nicht belegt; Prüfweg steht in Abschnitt 10.
- **[E] Empfehlung:** Vorschlag von Produktleitung und Chefarchitektur.
- Personas P01 bis P10 nach [Personas](../phase-1/01-personas.md), Stories per ID aus [stories.csv](../phase-1/stories.csv), Anforderungen per `R-xx-nn` aus der [Anforderungs-Checkliste](../anforderungen-checkliste.md), Pain Points per `PP-nn` aus [Phase 3](../phase-3/01-pain-points-top30.md), Lücken per `L-Fnn` und Features per `Fnn` aus [Phase 4](../phase-4/01-wettbewerbsvergleich.md).
- Aufwände sind Schätzungen in Personentagen (PT) mit Spanne. Entscheidungen tragen die Kennung `OE-nn` (Abschnitt 9); erledigte stehen in 9.1, offene in 9.2.

## 1 Zusammenfassung

1. **Entscheidungen des Auftraggebers vom 2026-11-18 (Abschnitt 9.1, ADR-0026):** E30 im Backlog (OE-05); R2 nur Plattform-Fundament, alle eigenständigen Apps frühestens R3 (OE-04); gemeinsame White-Label-Store-App für alle Mandanten in R3, keine Store-App je Partner (OE-01); eigenständige Apps intern, Moodle-Plugins, Theme, SDKs und API-Beschreibung öffentlich (OE-02).
2. **Vorgabe des Auftraggebers:** „Build a complete ecosystem of apps around our LMS.“ Sie ist als Vision-Absatz und Schicht 6 in der Zusammenfassung verbindlich eingetragen: Jede App ist eigenständig nutzbar, gekoppelt wird nur über offene Standards, das LMS bleibt das Herzstück, der Moodle-Kern bleibt unverändert, KI bleibt im getrennten KI-Paket.
3. **Katalog:** 15 Apps in fünf Feldern (Lernen, Lehren und Gestalten, Verwalten und Steuern, Nachweisen und Prüfen, Verbinden und Entwickeln). 13 Apps beginnen in R3, 1 danach; A15 Live-Lernen besteht ab R1.5 als Integration aus bestehenden Stories, die eigenständige Nutzung folgt danach. Keine App beginnt in R2. Drei Apps (Live-Lernen, Dateien und Office, Lern-App) bauen auf Integrationen auf, die der Backlog bereits enthält; diese Stories behalten ihr Release.
4. **[E] Fundament:** ein OIDC-Anbieter je Mandant für alle Apps, eine versionierte API-Schicht nach ADR-0024, signierte Webhooks auf Basis des Ereigniskatalogs (EP-05), ein gemeinsames Design-System-Paket für Web und Mobile, eine App-Registrierung je Instanz und Betrieb jeder zustandsbehafteten App in der Zelle der Instanz (ADR-0018 Nr. 2).
5. **Release-Schnitt (entschieden, OE-04):** Der MVP-Kern nach ADR-0025 bleibt unverändert, ohne neue Stories. Die Grundlage im MVP: neutrale Erweiterungspunkte (E28), dokumentierte Web Services (US-E17-011), OIDC und SAML (US-E16-001, US-E16-002), Design-Tokens (US-E12-001), Vollexport (US-E20-001). R2 enthält nur das Plattform-Fundament (gemeinsame Identität über OIDC, `ltq_apps` mit Versionierung, signierte Webhooks, App-Registrierung je Instanz, `ltq-design`, Entwicklerdoku des Fundaments). Alle eigenständigen Apps beginnen frühestens in R3.
6. **Store-App (entschieden, OE-01):** US-E04-010 (eigene native App je Mandant) bleibt Won't. Grundlage bleiben installierbare Web-App und Kompatibilität mit der offiziellen Moodle-App (bereits geplant); in R3 folgt eine **gemeinsame** White-Label-Store-App für alle Mandanten mit einem Store-Eintrag, Organisation per Domain oder QR-Code und Branding zur Laufzeit. Eine Store-App je Partner wird nicht weiterverfolgt.
7. **Lizenz (entschieden, OE-02):** Eigenständige Apps sind intern wie das SaaS-Portal. Moodle-Plugins und Theme samt der darin genutzten Teile von `ltq-design` bleiben GPL-3.0-or-later und öffentlich, SDKs und API-Beschreibung Apache-2.0 und öffentlich. Selbsthosting und Datenexport funktionieren ohne die internen Apps.
8. **Aufwand (Schätzung):** R2 nur Fundament ca. 134 PT Entwicklung (93 bis 200), mit QA und Projektleitung ca. 195 PT (133 bis 299); R3 ca. 800 PT (547 bis 1.228), mit Zuschlägen ca. 1.165 PT (782 bis 1.836); danach unverändert 146 PT (93 bis 232). Das kommt zum Releaseplan aus Phase 5 hinzu (Abschnitt 7.2, Rechenweg in 7.2.2).

## 2 Zielbild

**[E] Was entsteht.** Um das LMS entsteht eine Familie von Apps, die Lernen, Lehren, Verwalten und Nachweisen auch dort abdecken, wo eine Moodle-Instanz allein nicht hinreicht: unterwegs und offline, im Autorenprozess vor dem Kurs, über viele Instanzen hinweg, nach dem Kurs als portabler Nachweis, im Austausch zwischen Lernenden und in Fremdsystemen wie HR- oder Schulverwaltung.

**Das LMS ist die Quelle der Wahrheit** für Lern- und Nachweisdaten: Einschreibungen, Abschlüsse, Bewertungen, Kompetenzen, Zertifikate und Badges entstehen und bleiben im LMS. Apps lesen sie über Schnittstellen, schreiben über dokumentierte Funktionen zurück und halten nur eigene Fachdaten (z. B. Chatverläufe, Entwürfe im Autoren-Studio, Wallet-Kopien der Lernenden).

**Jede App ist eigenständig nutzbar.** Ein Kunde kann das LMS ohne jede App betreiben, auch selbst gehostet ohne die internen Apps, und jede App funktioniert gegen ein Standard-Moodle oder ein anderes System mit denselben Standards, soweit ihr Zweck das erlaubt (z. B. Nachweis-App mit jedem Open-Badges-3.0-Aussteller, Kommunikation mit jedem Matrix-Homeserver).

**Was das Zielbild nicht ist.** Kein zweites LMS neben dem LMS; keine Kopie von Lerndaten in einen zentralen Datenspeicher von Learnteq; keine Store-App je Mandant (US-E04-010) und keine je Partner (OE-01); keine App, die den Moodle-Kern ändert oder voraussetzt, dass das LMS eine bestimmte App installiert hat; keine KI außerhalb des KI-Pakets.

## 3 Leitprinzipien

| Nr. | Prinzip | Bedeutung für jede App | Grundlage |
|---|---|---|---|
| LP-01 | Eigenständig nutzbar | App hat eigenen Nutzen, eigene Installation, eigene Deinstallation; das LMS bleibt ohne sie vollständig | R-CC-02, R-CC-03, Vision |
| LP-02 | Offene Standards | Kopplung nur über LTI 1.3, OIDC/SAML, xAPI, Open Badges 3.0, OneRoster, CalDAV/iCal, Web Services, Events | R-OS-03, ADR-0024 |
| LP-03 | LMS als Quelle der Wahrheit | Lern- und Nachweisdaten entstehen im LMS; Apps halten nur eigene Fachdaten und Kennungen | ADR-0024 Nr. 1 („Kerndaten werden gelesen, nicht kopiert“) |
| LP-04 | Gemeinsames Design-System | Alle Apps nutzen das Paket `ltq-design` mit denselben Tokens wie `theme_ltq` | R-DES-01, ADR-0014 |
| LP-05 | Gemeinsame Identität je Mandant | Eine Anmeldung für LMS und alle Apps eines Mandanten, kein mandantenübergreifender Kontenspeicher | R-SEC-01, ADR-0018 |
| LP-06 | Datenportabilität | Jede App exportiert ihre Daten in offenen Formaten mit Manifest; der Vollexport schließt gebuchte Apps ein | R-OS-04, US-E20-001, ADR-0024 Nr. 6 |
| LP-07 | Kein Lock-in | LMS und Fundament selbst hostbar mit öffentlichen Artefakten; Exit ohne die internen Apps vollständig, weil alle Lern- und Nachweisdaten im LMS liegen; kein Lizenzschlüssel im LMS, keine Sperre bei fehlender Verbindung zur SaaS-Schicht | R-OS-04, ADR-0024 Nr. 9, ADR-0026 Nr. 8 |
| LP-08 | Clean Core | Moodle-seitig nur Plugins nach ADR-0011 und Kern-Mechanismen; Apps greifen nie direkt auf die Datenbank der Instanz zu | R-CC-01, ADR-0016 Nr. 6 |
| LP-09 | KI nur über das KI-Paket | Apps enthalten keinen KI-Code; Beiträge des KI-Pakets erscheinen nur über neutrale Erweiterungspunkte | R-KI-01, R-KI-03, ADR-0004, ADR-0017 |
| LP-10 | DSGVO je App | Verzeichniseintrag, AVV-Anhang, Privacy-Vertrag für Export und Löschung, Hosting DE/EU | R-DS-01, R-DS-03 |
| LP-11 | Barrierefreiheit je App | WCAG 2.2 AA, für native Software zusätzlich EN 301 549; Erklärung je App | R-A11Y-01, R-A11Y-04 |
| LP-12 | White-Label je App | Name, Logo, Farben, Domain und Texte je Mandant und Partner aus denselben Branding-Daten wie das LMS | R-FX-01, R-PROD-02 |

## 4 App-Katalog

### 4.1 Übersicht

Release ist der früheste Beginn der App nach der Entscheidung vom 2026-11-18 (OE-04): R2 enthält nur das Fundament (Abschnitt 5), keine App. Bestehende Stories zu Integrationen behalten ihr Release (Spalte „bestehende Stories“); nur der Mehraufwand der App liegt im genannten Release. Lizenz nach OE-02 (Abschnitt 4.3): „intern“ heißt nicht öffentlich wie das SaaS-Portal; Moodle-seitige Teile sind immer GPL-3.0-or-later und öffentlich.

| ID | App | Feld | Personas | Release | bestehende Stories (Release unverändert) | Bauweise | Lizenz | Geschäftsmodell |
|---|---|---|---|---|---|---|---|---|
| A01 | Lern-App (mobil und offline) | Lernen | P01 | R3 (Web-App-Erweiterungen und gemeinsame Store-App, OE-01) | Web-App US-E04-008 R2, Moodle-App US-E04-003 R1.5 | eigene Entwicklung plus Kompatibilität zur offiziellen Moodle-App | Store-App intern; Web-App im Theme GPL-3.0-or-later | Basispaket |
| A02 | Autoren-Studio | Lehren und Gestalten | P03, P02 | R3 | keine | eigene Entwicklung auf H5P und Kernformaten | intern | Add-on |
| A03 | Flottenkonsole (Verwaltung vieler Instanzen) | Verwalten | P06, P07, P08 | R3 | Partner-Portal US-E24-002 R2 | eigene Entwicklung im Portal | intern (ADR-0020) | Partner: Basis; Kunden mit mehreren Instanzen: Add-on |
| A04 | Self-Service- und Partner-Portal mit App-Katalog | Verwalten | P06, P07 | R3 (App-Katalog) | Portal ab MVP | Erweiterung des bestehenden Portals | intern (ADR-0020) | Basispaket |
| A05 | Nachweis-App mit Wallet | Nachweisen | P01, P04, P09 | R3 (gemeinsame Prüfseite, Teilen, Wallet) | US-E08-002 R1.5, US-E08-004 R2 | eigene Entwicklung plus Upstream Open Badges 3.0 | intern; Prüfbibliothek Apache-2.0 | Basis (Prüfseite), Add-on (Wallet) |
| A06 | Prüfungs-App | Prüfen | P01, P02, P08 | R3 | US-E23-014 MVP | Integration Safe Exam Browser plus Planung aus US-E23-014 | intern; Moodle-Teile GPL-3.0-or-later | Add-on |
| A07 | Kommunikation und Community | Lernen | P01, P02 | R3 | keine | Integration Matrix | Matrix-Software Dritter; Charts Apache-2.0 | Add-on |
| A08 | Termine und Präsenz | Lehren und Verwalten | P02, P04, P01 | R3 | keine | eigene Entwicklung plus CalDAV und Kern-Plugins | intern; Moodle-Teile GPL-3.0-or-later | Add-on |
| A09 | Insights (Analytics) | Steuern | P04, P05, P09 | R3 | xAPI-Ausgang US-E28-007 R1.5 | Integration offenes LRS und BI-Werkzeug plus eigene Sichten | intern; LRS und BI Software Dritter | Add-on |
| A10 | Content-Bibliothek und Marktplatz | Lehren und Gestalten | P03, P04, P07 | danach | keine | eigene Entwicklung, Partner | intern; Inhalte unter eigener Lizenz | Basis (OER), Partner (Provision) |
| A11 | Integrations-Hub | Verbinden | P06, P10 | R3 | OneRoster US-E17-007 R2 | eigene Entwicklung plus offene Konnektoren | intern; Konnektor-SDK Apache-2.0 | Basis (Standards), Add-on (Fachkonnektoren), Partner |
| A12 | Entwicklerplattform (SDK, API-Portal, App-Verzeichnis) | Entwickeln | P10, P07 | R3 (SDKs, API-Portal, App-Verzeichnis); Entwicklerdoku des Fundaments R2 | US-E17-011 MVP | eigene Entwicklung | SDKs und API-Beschreibung Apache-2.0; Verzeichnis intern | Basis, Partnerprogramm |
| A13 | Barrierefreiheits-Werkzeuge | Querschnitt | P03, P06, P09 | R3 | Plugins aus E18 | eigene Entwicklung plus offene Prüfbibliotheken | eigenständige App intern; Plugins GPL-3.0-or-later | Basis im LMS, Add-on eigenständig |
| A14 | Dateien und Office | Lernen und Lehren | P01, P02 | R3 (Mehraufwand) | US-E17-009 R2 | Integration Nextcloud und Collabora | Software Dritter; Charts Apache-2.0 | Add-on |
| A15 | Live-Lernen | Lehren | P02, P01 | eigenständige Nutzung danach | US-E09-001, US-E09-002 R1.5 | Integration BigBlueButton | Software Dritter | Basis (Kontingent), Add-on (Aufzeichnungen, Kapazität) |

### 4.2 Steckbriefe

Gemeinsame Pflichten jeder App (Abschnitt 5.10) werden in den Steckbriefen nicht wiederholt. „Stories“ nennt nur bestehende IDs; neue Vorschläge stehen im [Backlog-Vorschlag E30](oekosystem-backlog-vorschlag.md).

#### A01 Lern-App (mobil und offline)
- **Zweck:** Lernen unterwegs und bei schwacher Verbindung mit derselben Marke wie im Web; die nächste Aufgabe in einem Klick.
- **Personas:** P01; P02 für Ankündigungen und Bewertungsstatus.
- **Kernfunktionen:** Als Nächstes und Fristen, Push mit dokumentiertem Datenfluss, Nachweise; Kursinhalte offline und Synchronisation über die offizielle Moodle-App (US-E04-005, US-E04-006), nicht über die Web-App (US-E04-008: nur gebrandete Offline-Seite); Organisation per Domain oder QR-Code erst in der gemeinsamen Store-App (Stufe 2, R3).
- **Kopplung:** Web Services über den Dienst `ltq_apps` (Abschnitt 5.3), Anmeldung über den OIDC-Anbieter des Mandanten, Branding aus den Tokens (ADR-0014); Funktionen der Suite über `db/mobile.php` (US-E04-004) für die offizielle Moodle-App; Erweiterungspunkte EP-05 (Ereignisse für Push) und EP-16 (Präferenzen).
- **Bauweise [E]:** Stufe 1 installierbare Web-App aus dem Theme (US-E04-008) plus offizielle Moodle-App mit Branding (US-E04-003, Apache-2.0 laut Phase 4 [F]); Stufe 2 (R3, entschieden OE-01) eine native Hülle um die Web-App mit einem gemeinsamen Store-Eintrag für alle Mandanten, ohne eigene Offline-Bearbeitung; Offline bleibt bei der offiziellen Moodle-App. Kein Fork der Moodle-App (L-F18).
- **Lizenz:** Web-App GPL-3.0-or-later und öffentlich (Teil von `theme_ltq`); native Hülle der Store-App intern (OE-02), sie lädt die Web-App zur Laufzeit und bündelt keinen GPL-Code [A, A-OE-11].
- **Daten und Datenschutz:** Offline-Daten nur auf dem Gerät, verschlüsselt durch das Betriebssystem [A]. Push: Eine Weiterleitung in DE/EU ist möglich, die Zustellung auf das Gerät läuft aber über die Push-Dienste der Plattformbetreiber (Apple, Google, bei Web-Push der Browserhersteller) [A, A-OE-10]. Deshalb enthält die Nachricht keinen Inhalt, nur Kennung und Abruf über die API. Der Kern-Ausgabekanal `message_airnotifier` sendet ab Werk Nachrichtentext, Betreff und Absendername im Klartext an den Weiterleitungsdienst; Inhaltsfreiheit erfordert die Einstellung `encryptnotifications` (Ende-zu-Ende-Verschlüsselung dieser Felder mit dem Geräteschlüssel) oder einen eigenen Ausgabekanal [F] ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 1.5). Die Plattformbetreiber werden im Verzeichnis und in der Liste der Unterauftragsverarbeiter mit Drittlandbezug geführt (US-E04-007, US-E19-017).
- **Release:** R3 (Mehraufwand Web-App mit Web-Push und App-Umschalter, gemeinsame Store-App); die Stories US-E04-003, US-E04-008 und weitere aus E04 behalten ihr Release.
- **Stories:** US-E04-001, US-E04-003, US-E04-004, US-E04-005, US-E04-006, US-E04-007, US-E04-008, US-E04-009, US-E04-011, US-E04-010 (Won't). **Pain Points:** PP-06, PP-24, PP-12.
- **Geschäftsmodell:** Basispaket; eine gemeinsame Store-App für alle Mandanten, auch für Mandanten von Partnern, mit Branding nach Wahl der Organisation. Der Store-Eintrag selbst trägt den neutralen App-Namen; wer gar keine Herstellerkennung im Store will, nutzt die Web-App. Keine Store-App je Partner (OE-01).

#### A02 Autoren-Studio
- **Zweck:** Kurse und Lerninhalte außerhalb einer laufenden Instanz entwerfen, im Team prüfen und in eine oder mehrere Instanzen ausliefern.
- **Personas:** P03; P02 als Mitautor.
- **Kernfunktionen:** Kursentwurf aus Vorlagen, H5P-Bearbeitung, Inhaltsbausteine, Qualitäts- und Barrierefreiheitsprüfung beim Schreiben, Review und Freigabe, Auslieferung per Web Services in eine Vorlage der Instanz, als IMS-CC- oder H5P-Paket oder per LTI Deep Linking, Metadaten mit Herkunftsfeld.
- **Kopplung:** LTI 1.3 Deep Linking (Kern `mod_lti` als Plattform), Web Services von `local_ltqtemplates` und `local_ltqcontent` (EP-06, EP-08), Builder-Format `ltq-page` (ADR-0015), Formate H5P, IMS CC, QTI (US-E17-006), später cmi5 (US-E17-005).
- **Bauweise [E]:** eigene Web-Anwendung; H5P-Inhalte über die offenen H5P-Bibliotheken [A]; kein eigenes Inhaltsformat, wo ein Kernformat existiert. Das Studio erzeugt keine MBZ-Dateien außerhalb von Moodle, weil das Backup-Format eine interne Schnittstelle des Kerns ist; MBZ entsteht nur durch Export aus einer Instanz (ADR-0024 Nr. 6). Ideen aus dem Learnteq-Vorhaben Page Builder dürfen einfließen, die App funktioniert ohne es (R-PROD-08).
- **Lizenz:** intern (OE-02).
- **Daten und Datenschutz:** Entwürfe und Kommentare der Autorinnen in der Zelle; keine Lerndaten.
- **Release:** R3.
- **Stories:** US-E05-001, US-E05-002, US-E05-006, US-E05-007, US-E05-010, US-E05-012, US-E05-013, US-E17-003, US-E17-005, US-E17-006, US-E28-005, US-E13-012. **Pain Points:** PP-07, PP-15, PP-27, PP-32.
- **Geschäftsmodell:** Add-on als betriebener Dienst; für Selbsthostende nur über einen Vertrag mit Learnteq. Inhalte entstehen in offenen Formaten und sind ohne das Studio nutzbar (LP-06, LP-07).

#### A03 Flottenkonsole (Verwaltung vieler Instanzen)
- **Zweck:** Viele Instanzen eines Partners oder eines großen Kunden (Schulträger, Konzern mit Tochtergesellschaften) gemeinsam überwachen und konfigurieren.
- **Personas:** P07, P06 bei Kunden mit mehreren Instanzen, P08.
- **Kernfunktionen:** Versionsmatrix, Preset-Vergleich und -Rollout über mehrere Instanzen, Paket- und Limitübersicht, App-Aktivierung je Instanz, Kennzahlen ohne Personenbezug.
- **Kopplung:** Kontroll-API (ADR-0020), `tool_ltqpresets` per CLI über den Operator, Metrik-Endpunkt `tool_ltqmetrics`; kein direkter Zugriff auf Lerndaten.
- **Bauweise [E]:** Erweiterung des Portals. Ideen aus dem Learnteq-Vorhaben Management Console dürfen einfließen; eine Anbindung ist optional über die Kontroll-API (Partner-API, US-E24-008).
- **Lizenz:** intern (ADR-0020, ADR-0021). Selbsthostende verwalten mehrere Instanzen über den öffentlichen Operator und die CLI.
- **Daten und Datenschutz:** nur Konfigurations-, Vertrags- und Betriebsdaten in der Kontrollebene.
- **Release:** R3 (Kundenansicht für mehrere Instanzen); das Partner-Portal aus E24 (US-E24-002, R2) bleibt eigene Story und ist nicht Teil der App.
- **Stories:** US-E14-007, US-E14-008, US-E14-012, US-E23-006, US-E24-002, US-E24-008, US-E24-009, US-E22-008. **Pain Points:** PP-02, PP-17, PP-23.
- **Geschäftsmodell:** für Partner im Partnervertrag enthalten; für Kunden ab mehreren Instanzen Add-on (OE-06).

#### A04 Self-Service- und Partner-Portal mit App-Katalog
- **Zweck:** Apps bestellen, je Instanz aktivieren, konfigurieren und kündigen, so wie heute Pakete.
- **Personas:** P06, P07.
- **Kernfunktionen:** App-Katalog mit Datenschutzangaben je App, Aktivierung mit Vorschau der Datenflüsse, Abrechnung als Add-on, Partnerpreise.
- **Kopplung:** Kontroll-API, Paketkatalog und Limit-Dienst (ADR-0020), CRD `LtqInstance` mit Liste der Apps (Abschnitt 5.9), App-Registrierung je Instanz (Abschnitt 5.7).
- **Bauweise [E]:** Erweiterung des Portals; Ideen aus dem Learnteq-Vorhaben Self-Service-Portal dürfen einfließen.
- **Lizenz:** intern (ADR-0020).
- **Daten und Datenschutz:** Vertragsdaten in der Kontrollebene; AVV-Anhang je App wird bei Aktivierung bestätigt.
- **Release:** R3 (mit den ersten Apps).
- **Stories:** US-E21-001, US-E21-009, US-E22-009, US-E22-010, US-E24-002, US-E24-006, US-E19-009. **Pain Points:** PP-17, PP-20.
- **Geschäftsmodell:** Basispaket (Vertriebskanal für Add-ons).

#### A05 Nachweis-App mit Wallet
- **Zweck:** Zertifikate und Badges als portable, prüfbare Nachweise, die Lernende teilen und durch Export auch nach Vertragsende des Arbeitgebers oder der Hochschule behalten.
- **Personas:** P01, P04, P09.
- **Kernfunktionen:** eine gemeinsame öffentliche Prüfseite für Zertifikate mit Prüfcode (besteht ab R1.5 in US-E08-002 AK2) und Open-Badges-3.0-Credentials (Signatur, Widerruf, Gültigkeit), Wallet der Lernenden mit Export, Teilen, Rezertifizierungshinweise, externe Nachweise erfassen; Annahme: Übergabe an eine EUDI-Wallet, sobald Ausgabe- und Prüfprotokolle festgelegt sind.
- **Kopplung:** Open Badges 3.0 aus den Kern-Badges (Upstream, US-E08-004), Zertifikate aus `mod_customcert` mit Prüfcode (US-E08-002), Web Services, Ereignisse aus `local_ltqcompliance` (EP-05).
- **Bauweise [E]:** Upstream-Beitrag Open Badges 3.0 im Kern statt eigener Badge-Engine; Prüfseite und Wallet als eigene App; Signaturschlüssel je Mandant in OpenBao (ADR-0019).
- **Lizenz:** intern (OE-02); Prüfbibliothek als Teil der SDKs öffentlich unter Apache-2.0, damit Dritte Nachweise prüfen können; Badge- und Zertifikatsfunktionen im LMS bleiben GPL-3.0-or-later.
- **Daten und Datenschutz:** Nachweise sind Personendaten; die Prüfseite zeigt nur, was die Lernende freigibt. Der Wallet-Dienst liegt in der Zelle der Instanz und wird mit ihr gelöscht (US-E20-008); dauerhaft bleiben Nachweise nur als Export der Lernenden (signierte Credentials) oder in einer Wallet ihrer Wahl. Die Lernende wird vor Vertragsende über den Export informiert.
- **Release:** R3 (gemeinsame Prüfseite, Teilen als Mehraufwand zu US-E08-002, US-E08-004, US-E08-009; Wallet); EUDI nach Prüfung OE-08. Die genannten Stories behalten ihr Release.
- **Stories:** US-E08-002, US-E08-004, US-E08-009, US-E07-010, US-E11-007, US-E11-010, US-E25-002. **Pain Points:** keiner der Top 30 direkt; Bezug Feature F30 (Phase 4).
- **Geschäftsmodell:** Prüfseite im Basispaket; Wallet und Wallet-Anbindungen als Add-on.

#### A06 Prüfungs-App
- **Zweck:** Prüfungen planen und stabil durchführen, ohne Überwachung von Personen.
- **Personas:** P01, P02, P08.
- **Kernfunktionen:** Prüfungsplanung mit Kapazitätsreservierung (bestehende Story US-E23-014, MVP; die App bündelt nur die Oberfläche), gesicherte Prüfungsumgebung über vorkonfigurierte Profile der Kern-Zugangsregel, sichtbare Speicherung, Nachteilsausgleich, Prüfungsbericht für das Prüfungsamt.
- **Kopplung:** Kern-Zugangsregel `quizaccess_seb` [F] (Kerninventar 5.3.1), Kapazitäts-API `ltq-capacity` v1 über `local_ltqplatform` (ADR-0020 Nr. 6), `local_ltqexam` (US-E06-016).
- **Bauweise [E]:** Integration des Safe Exam Browser (offene Software, Lizenz als Annahme) mit vorkonfigurierten Profilen; eigene Planungsoberfläche. Keine Proctoring-Funktion, keine Verhaltensanalyse (R-KI-07).
- **Lizenz:** Planungsoberfläche intern; Moodle-seitige Teile (`local_ltqexam`, Profile der Zugangsregel) GPL-3.0-or-later und öffentlich.
- **Daten und Datenschutz:** keine Kamera-, Mikrofon- oder Bildschirmaufzeichnung; Protokoll nur technischer Ereignisse.
- **Release:** R3.
- **Stories:** US-E06-014, US-E06-016, US-E06-017, US-E23-014, US-E23-010. **Pain Points:** PP-01, PP-18.
- **Geschäftsmodell:** Add-on „Prüfungen“ mit reservierter Kapazität.

#### A07 Kommunikation und Community
- **Zweck:** Austausch dort, wo Lernende ohnehin schreiben wollen, aber souverän gehostet und mit Kursbezug.
- **Personas:** P01, P02.
- **Kernfunktionen:** Räume je Kurs und Gruppe automatisch, Direktnachrichten mit Erreichbarkeitszeiten, Ankündigungen, Community-Räume über Kurse hinweg, Bridges nur nach Freigabe.
- **Kopplung:** Kern-Kommunikationsschnittstelle mit Provider `communication_matrix` [F] (Kerninventar 5.3.1), Anmeldung über OIDC, Ereignisse für Raumverwaltung. `communication_matrix` ist in 5.0 bis 5.3 als Alpha gekennzeichnet (`MATURITY_ALPHA`), das Subsystem liegt hinter der experimentellen Einstellung `enablecommunicationsubsystem`, und der Provider nutzt die Admin-API von Synapse [F] ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 1.4). A-OE-09 ist damit widerlegt; ohne Freigabe einer Alpha-Komponente gilt der Rückfallweg (Abschnitt 10).
- **Bauweise [E]:** Integration bestehender Open-Source-Software: Matrix-Homeserver und Web-Client (Lizenzen AGPL-3.0 als Annahme), unverändert als getrennte Dienste (ADR-0021 Nr. 3); eigene Konfiguration und Branding.
- **Lizenz:** Konfiguration und Charts Apache-2.0 als Teil des öffentlichen Helm-Charts, weil nur Software Dritter betrieben wird; Matrix-Software unverändert unter ihrer eigenen Lizenz.
- **Daten und Datenschutz:** Homeserver je Zelle (ADR-0018); Föderation ab Werk aus; Aufbewahrungsfristen über eine Aufbewahrungskategorie (EP-12).
- **Release:** R3.
- **Stories:** US-E09-005, US-E09-006, US-E09-008, US-E09-009, US-E02-011, US-E04-007, US-E09-011 (Won't, gilt auch hier). **Pain Points:** PP-11, PP-12.
- **Geschäftsmodell:** Add-on je Instanz mit Speicherkontingent.

#### A08 Termine und Präsenz
- **Zweck:** Präsenz- und Online-Termine, Sprechstunden, Räume und Anwesenheit in einer Oberfläche, auch für Bildungsanbieter mit Präsenzschulungen.
- **Personas:** P02, P04, P01.
- **Kernfunktionen:** Terminplanung mit Trainer- und Raumressourcen, Buchung und Warteliste, Check-in per QR-Code, Kalenderabo, Anwesenheitsnachweis.
- **Kopplung:** CalDAV und iCal (R-OS-03), `local_ltqcalendar`, `mod_attendance`, `mod_scheduler`, Web Services, Ereignisse.
- **Bauweise [E]:** eigene Web-App mit Kalenderstandards; Anwesenheit bleibt in `mod_attendance` (Quelle der Wahrheit).
- **Lizenz:** eigenständige App intern; `local_ltqcalendar` und weitere Moodle-Teile GPL-3.0-or-later.
- **Daten und Datenschutz:** Ressourcen- und Buchungsdaten in der Zelle; Anwesenheit nur im LMS.
- **Release:** R3.
- **Stories:** US-E09-003, US-E09-004, US-E09-007, US-E09-010, US-E16-009. **Lücke:** L-F26. **Pain Points:** PP-11.
- **Geschäftsmodell:** Add-on für Bildungsanbieter und Unternehmen.

#### A09 Insights (Analytics)
- **Zweck:** Auswertungen über Instanzen und Systeme hinweg, ohne die Mitbestimmungsregeln aufzuweichen.
- **Personas:** P04, P05, P09.
- **Kernfunktionen:** Programm- und Kompetenzsichten, Vergleich über Instanzen eines Kunden nur mit aggregierten Kennzahlen ohne Personenbezug (jede Instanz hat eine eigene Zelle, ADR-0018 Nr. 2; Lerndaten verlassen die Zelle nicht), aggregierte Dashboards mit Mindestgruppengröße, prüffähiger Export.
- **Kopplung:** xAPI-Ausgang (EP-10, US-E28-007) in ein offenes LRS, Berichts-API (US-E10-005), Report Builder (EP-11).
- **Bauweise [E]:** Integration eines offenen LRS und eines offenen BI-Werkzeugs (Auswahl im Spike, Lizenzen als Annahme) plus eigene, barrierefreie Sichten.
- **Lizenz:** eigene Sichten intern; LRS und BI-Werkzeug Software Dritter, unverändert.
- **Daten und Datenschutz:** Pseudonyme Actor-Kennungen (ADR-0024 Nr. 7); personenbezogene Sichten nur nach dokumentierter Freigabe (ADR-0007); keine Prognosemodelle (ADR-0008).
- **Release:** R3.
- **Stories:** US-E10-004, US-E10-005, US-E10-007, US-E10-008, US-E10-009, US-E17-004, US-E28-007, US-E19-015, US-E10-012 (Won't, gilt auch hier). **Pain Points:** PP-14.
- **Geschäftsmodell:** Add-on.

#### A10 Content-Bibliothek und Marktplatz
- **Zweck:** Vorlagen, Starter-Sites, Builder-Blöcke und Kurse zwischen Instanzen und Organisationen teilen; Partner können Inhalte verkaufen.
- **Personas:** P03, P04, P07.
- **Kernfunktionen:** Bibliothek mit Lizenzangabe und Metadaten, Import per Klick in eine Instanz, Bewertung und Prüfung (Barrierefreiheit, Lizenz), Verkauf durch Partner.
- **Kopplung:** Formate MBZ, H5P, `ltq-page`, `ltq-starter` (ADR-0024 Nr. 5), Metadaten nach EP-08, LTI 1.3 für Inhalte, die beim Anbieter bleiben.
- **Bauweise [E]:** eigene Bibliothek; Inhalte von Partnern; freie Inhalte unter CC0 oder CC BY.
- **Lizenz:** Bibliothekssoftware und Abrechnung intern; Inhalte unter ihrer jeweiligen Lizenz (z. B. CC0, CC BY).
- **Daten und Datenschutz:** keine Lerndaten; Käuferdaten in der Kontrollebene.
- **Release:** danach (nach R3).
- **Stories:** US-E05-002, US-E05-012, US-E12-008, US-E13-012, US-E21-009, US-E16-007. **Pain Points:** PP-07, PP-27.
- **Geschäftsmodell:** OER im Basispaket; Provision auf Partnerinhalte (OE-06).

#### A11 Integrations-Hub
- **Zweck:** Nutzer, Organisationseinheiten, Kurse und Nachweise mit HR-Systemen, Schulverwaltung und Identitätssystemen abgleichen, ohne Einzelskripte.
- **Personas:** P06, P10.
- **Kernfunktionen:** Konnektoren mit Zuordnungsregeln, Zeitpläne, Protokoll und Fehlerübersicht, Testlauf ohne Schreibzugriff.
- **Kopplung:** OneRoster (US-E17-007), SCIM 2.0 (US-E16-010), LDAP (US-E16-003), SAML und OIDC, Web Services mit Feldprofil (EP-07), Webhooks (Abschnitt 5.4); Konnektoren zu Learnteq-Vorhaben über `local_ltqconnect` (US-E17-014).
- **Bauweise [E]:** eigene schlanke Laufzeit mit Konnektoren als Plugins; Integrations-Frameworks nur mit OSI-Lizenz [A]. HR- und Schulverwaltungs-Konnektoren auch durch Partner.
- **Lizenz:** Laufzeit und Fachkonnektoren intern; Konnektor-SDK öffentlich unter Apache-2.0, damit Partner Konnektoren bauen können.
- **Daten und Datenschutz:** Durchleitung ohne dauerhafte Kopie; Protokolle ohne Personendaten nach ADR-0024 Nr. 4.
- **Release:** R3 (Laufzeit, OneRoster-Anbindung, Fachkonnektoren); US-E17-007 (R2) bleibt eigene Story.
- **Stories:** US-E17-007, US-E17-012, US-E17-014, US-E16-003, US-E16-010, US-E16-014, US-E11-010. **Pain Points:** PP-17, PP-23.
- **Geschäftsmodell:** Standards im Basispaket, Fachkonnektoren als Add-on, Partnerkonnektoren mit Umsatzbeteiligung.

#### A12 Entwicklerplattform (SDK, API-Portal, App-Verzeichnis)
- **Zweck:** Dritte, Partner und Kunden-IT bauen eigene Apps und Integrationen auf [PRODUKTNAME].
- **Personas:** P10, P07.
- **Kernfunktionen:** öffentliches API-Portal (OpenAPI 3.1, Ereigniskatalog, Formatregister), SDKs, Sandbox-Instanzen mit synthetischen Testdaten, App-Verzeichnis mit Prüfkriterien, Beispiel-App.
- **Kopplung:** `tool_ltqapidocs` (US-E17-011), Ereigniskatalog `ltq-events` (EP-05), Signaturdateien und Vertragstests (ADR-0016 Nr. 8), `ltq-testdata` (US-E29-007).
- **Bauweise [E]:** eigene Entwicklung; SDKs aus der OpenAPI-Beschreibung erzeugt; App-Verzeichnis mit Kriterien analog ADR-0010.
- **Lizenz:** SDKs, Beispiel-App und API-Beschreibung öffentlich unter Apache-2.0, Dokumentation CC-BY-SA-4.0 (ADR-0021); Portal-Software, App-Verzeichnis und Sandbox intern.
- **Daten und Datenschutz:** Sandbox nur mit synthetischen Daten.
- **Release:** R2 nur Entwicklerdoku der Fundament-Schnittstellen in `tool_ltqapidocs`; R3 SDKs, API-Portal, App-Verzeichnis, Sandbox.
- **Stories:** US-E17-011, US-E28-011, US-E29-013, US-E29-015, US-E12-012, US-E20-006. **Pain Points:** PP-13.
- **Geschäftsmodell:** frei; Partnerprogramm mit Zertifizierung (US-E24-010).

#### A13 Barrierefreiheits-Werkzeuge
- **Zweck:** Barrierefreiheit von Inhalten prüfen und nachweisen, im LMS und für Inhalte außerhalb (z. B. Websites eines Bildungsanbieters).
- **Personas:** P03, P06, P09.
- **Kernfunktionen:** Prüfung von Kursinhalten und PDF, Erklärungsgenerator, Feedbackkanal für Barrieren, Berichte für Audits.
- **Kopplung:** `local_ltqa11y`, `local_ltqpdfua`, `tiny_ltqa11yhint`, Berichtsquelle an EP-11, Inhalts-API EP-06.
- **Bauweise [E]:** eigene Entwicklung auf offenen Prüfbibliotheken (Auswahl und Lizenzen als Annahme); Leichte Sprache ohne KI (US-E18-011); KI-gestützte Vereinfachung nur im KI-Paket.
- **Lizenz:** eigenständige Prüfung externer Inhalte intern; `local_ltqa11y`, `local_ltqpdfua`, `tiny_ltqa11yhint` GPL-3.0-or-later.
- **Daten und Datenschutz:** Prüfergebnisse ohne Personenbezug.
- **Release:** R3.
- **Stories:** US-E18-005, US-E18-006, US-E18-009, US-E18-011, US-E18-012, US-E25-005, US-E05-006. **Pain Points:** PP-25, PP-32.
- **Geschäftsmodell:** im LMS Basispaket; eigenständige Prüfung externer Inhalte als Add-on.

#### A14 Dateien und Office
- **Zweck:** Gemeinsame Dateien und Online-Bearbeitung von Office-Dokumenten für Gruppenarbeit ohne US-Clouddienste.
- **Personas:** P01, P02.
- **Kernfunktionen:** Gruppenordner je Kurs, gemeinsame Bearbeitung, Abgabe aus der Dateiablage.
- **Kopplung:** Kern-Repository-Schnittstellen und WOPI (F76), Anmeldung über OIDC (US-E17-009).
- **Bauweise [E]:** Integration Nextcloud und Collabora (ADR-0019, Lizenzen als Annahme), unverändert.
- **Lizenz:** Software Dritter, unverändert; Charts Apache-2.0 im öffentlichen Helm-Chart.
- **Daten und Datenschutz:** Ablage in der Zelle; Collabora ohne Datenhaltung (ADR-0018 Nr. 3).
- **Release:** R3 (Mehraufwand); US-E17-009 (R2) bleibt eigene Story.
- **Stories:** US-E17-009, US-E09-009, US-E17-013 (Won't, US-Cloud-Speicher). **Pain Points:** PP-11.
- **Geschäftsmodell:** Add-on mit Speicherkontingent.

#### A15 Live-Lernen
- **Zweck:** Online-Sitzungen, auch ohne Kursbezug (Informationsabende, Sprechstunden), mit Aufzeichnung.
- **Personas:** P02, P01.
- **Kernfunktionen:** Räume, Aufzeichnungen mit Untertiteln, Anwesenheit, Termine.
- **Kopplung:** Kern-Aktivität `mod_bigbluebuttonbn`, Integrationsübersicht (US-E17-008).
- **Bauweise [E]:** Integration BigBlueButton mit Scalelite (ADR-0019), eigenes Branding.
- **Lizenz:** Software Dritter.
- **Daten und Datenschutz:** Pool mit Geheimnis je Instanz (ADR-0018 Nr. 3), Server in der EU (US-E09-002).
- **Release:** R1.5 als Integration (bestehende Stories), eigenständige Nutzung danach (Aufwand in Abschnitt 7.2, Zeile „danach“).
- **Stories:** US-E09-001, US-E09-002, US-E17-008, US-E17-010. **Pain Points:** PP-11.
- **Geschäftsmodell:** Kontingent im Basispaket, Aufzeichnungen und Zusatzkapazität als Add-on.

**[E] Bewusst nicht im Katalog:** eine eigenständige KI-App (KI bleibt im KI-Paket, ADR-0017), ein Prämienshop (US-E08-011 Won't), ein Mandanten-Portal innerhalb einer Instanz (ADR-0018), Proctoring (R-KI-07).

### 4.3 Lizenz je App (Entscheidung OE-02)

| Teil | Lizenz und Öffentlichkeit | Beispiele |
|---|---|---|
| Eigenständige Apps außerhalb von Moodle | intern, nicht öffentlich, wie das SaaS-Portal; Repositories in `ltq-intern` | A02, A05 (Prüfseite, Wallet), A06 Planungsoberfläche, A08, A09 Sichten, A10, A11 Laufzeit, A12 Verzeichnis und Sandbox, A13 eigenständig, Store-App aus A01, A03, A04 |
| Moodle-Plugins und Theme | GPL-3.0-or-later, öffentlich | `local_ltqapps` mit Webhooks, Begleit-Plugins `local_ltq<app>`, `theme_ltq` mit Web-App (US-E04-008), `local_ltqexam`, `local_ltqcalendar`, `local_ltqa11y` |
| `ltq-design` | öffentlich unter GPL-3.0-or-later in den Teilen, die `theme_ltq` nutzt (Token-Quelle, CSS Custom Properties, Web-Komponenten im Theme); Ergänzungen nur für interne Apps intern | Mobile-Werte für die native Hülle |
| SDKs und API-Beschreibung | öffentlich, Apache-2.0 | `ltq-sdk-<sprache>`, Beispiel-App, Konnektor-SDK (A11), Prüfbibliothek (A05), OpenAPI-Beschreibung aus `tool_ltqapidocs` |
| Betrieb | öffentlich, Apache-2.0 (ADR-0021 Nr. 3) | `ltq-operator`, Helm-Chart mit Unter-Charts für `ltq-identity` und Software Dritter; Charts interner Apps in `ltq-intern` |
| Software Dritter | unverändert unter eigener Lizenz, als getrennter Dienst | Matrix, Nextcloud, Collabora, BigBlueButton, LRS, BI-Werkzeug, Safe Exam Browser |

Bedingungen: Interne Apps enthalten keinen veränderten AGPL-Code. Selbsthosting und Datenexport (R-OS-04) funktionieren vollständig ohne die internen Apps; alle Lern- und Nachweisdaten liegen im LMS (LP-03). Interne Apps nutzen öffentliche GPL-Teile nur so, dass bei Auslieferung an Browser oder Geräte keine GPL-Pflicht für den App-Code entsteht (A-OE-11).

## 5 Plattform-Fundament

### 5.1 Überblick

```mermaid
flowchart TB
  subgraph APPS["Schicht 6: Apps (eigenständig, je App abschaltbar)"]
    a01["A01 Lern-App"]
    a02["A02 Autoren-Studio"]
    a05["A05 Nachweis-App"]
    a07["A07 Kommunikation (Matrix)"]
    a09["A09 Insights (LRS)"]
    a11["A11 Integrations-Hub"]
    aw["weitere Apps"]
  end
  subgraph FUND["Fundament je Mandant (Zelle nach ADR-0018)"]
    idp["OIDC-Anbieter des Mandanten: Kunden-IdP oder ltq-identity"]
    reg["App-Registrierung local_ltqapps"]
    hook["Webhooks in local_ltqapps"]
    api["Web Services: ltq_apps, ltq_integration"]
  end
  subgraph LMS["Schichten 1 bis 3: LMS (Quelle der Wahrheit)"]
    core["Moodle-Kern unverändert: Events, Web Services, LTI, Badges, communication_matrix, tool_mobile"]
    suite["Suite ltq: EP-01 bis EP-16, Ereigniskatalog, Feldprofile, xAPI-Ausgang"]
  end
  subgraph SAAS["Schicht 5: SaaS (Kontrollebene)"]
    portal["Portal mit App-Katalog und Flottenkonsole (intern)"]
    oper["ltq-operator, Helm-Chart (öffentlich)"]
  end
  subgraph SHARED["Gemeinsam für alle Apps"]
    design["ltq-design: Tokens, Komponenten Web und Mobile"]
    sdk["ltq-sdk und API-Portal"]
  end
  ki["KI-Paket ltqai (optional)"]
  a01 & a02 & a05 & a07 & a09 & a11 & aw -->|"OIDC"| idp
  a01 & a02 & a05 & a11 & aw -->|"REST, versioniert"| api
  hook -->|"signierte Ereignisse"| a01 & a07 & a09 & a11
  a09 -->|"xAPI"| suite
  a02 -->|"LTI 1.3 Deep Linking, MBZ"| core
  a05 -->|"Open Badges 3.0"| core
  a07 -->|"Kommunikations-API"| core
  api --> suite --> core
  reg --> suite
  hook --> suite
  core -->|"auth_oauth2"| idp
  portal --> oper -->|"CRD LtqInstance mit apps"| FUND
  design -.-> APPS
  sdk -.-> APPS
  ki -.->|"nur neutrale Erweiterungspunkte"| suite
```

Durchgezogen: Aufruf oder Datenfluss über einen offenen Standard; gestrichelt: Nutzung eines Pakets oder Registrierung ohne Installationszwang. Kein Pfeil führt von einer App direkt in die Datenbank der Instanz, keiner vom LMS zu einer bestimmten App.

### 5.2 Identität

- **[F]** Jeder Kunde hat mindestens eine eigene Instanz; jede Instanz hat eine eigene Zelle mit eigener Datenbank (ADR-0018 Nr. 1 und Nr. 2). OIDC und SAML für das LMS sind MVP (US-E16-001, US-E16-002); der Kern bringt `auth_oauth2` und `tool_oauth2` mit (Kerninventar 5.3.1). Keycloak ist in der SaaS-Schicht nur für Portal- und Betriebskonten gesetzt (ADR-0020 Nr. 1).
- **[E] Ein OIDC-Anbieter je Mandant für LMS und alle Apps:**
  1. Hat der Kunde einen eigenen Identitätsanbieter (Hochschule, Landesdienst, Unternehmens-IdP), melden sich LMS und alle Apps direkt dort an. [PRODUKTNAME] speichert dann keine Passwörter.
  2. Hat der Kunde keinen, stellt der Operator in der Zelle des Mandanten einen Identitätsdienst `ltq-identity` bereit (Keycloak mit genau einem Realm, eigene Datenbank in der Zelle). Das LMS wird OIDC-Client über `auth_oauth2`; bestehende Konten werden einmalig übernommen. Moodle speichert Passwörter als SHA-512-crypt mit optionalem Pepper, ältere als bcrypt; Keycloak bringt dafür keinen Hash-Provider mit [F] ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 1.1). Eine Übernahme ohne Zurücksetzen braucht einen eigenen Provider und ist offen [A, A-OE-01]; Rückfallweg ist eine Einladung zum Setzen eines Passworts vor der Aktivierung. Hat ein Kunde mehrere Instanzen, entsteht `ltq-identity` je Instanz; eine gemeinsame Anmeldung über mehrere Instanzen eines Kunden setzt den Identitätsanbieter des Kunden voraus.
  3. Es gibt keinen mandantenübergreifenden Kontenspeicher für Lernende und Lehrende. Ein geteilter Keycloak mit Realm je Mandant wäre günstiger, hielte aber Personendaten mehrerer Kunden in einem Dienst und widerspricht ADR-0018 Nr. 3 (Alternative in ADR-0026).
  4. `ltq-identity` wird erst aktiviert, wenn der Mandant die erste App bucht, die eine eigene Anmeldung braucht. Ohne App bleibt die Zelle wie im MVP; die Fixkosten kleiner Pakete steigen nicht (ADR-0018, Konsequenzen).
- **Kennungen:** Apps verknüpfen Konten über den OIDC-Claim `sub` des Mandanten-Anbieters und die `idnumber` oder `uuid` im LMS (ADR-0024 Nr. 1), nie über die E-Mail-Adresse.
- **Rechte:** Rollen und Capabilities bleiben im LMS. Apps fragen Rechte über Web Services ab; OIDC-Gruppen sind nur ein Hinweis, keine Rechtequelle.

### 5.3 API-Schicht und Versionierung

- **[F]** ADR-0024 Nr. 3 legt fest: Web Services `<komponente>_<verb>_<objekt>`, keine Versionsnummer im Namen, inkompatible Änderungen als neue Funktion mit Suffix `_v2`, Abkündigung über `execute_is_deprecated()` mit mindestens 6 Monaten Frist, Signaturdatei je Funktion, OpenAPI 3.1 aus `tool_ltqapidocs` mit `x-ltq-since` und `x-ltq-deprecated`. Dienste: `ltq_integration`, AJAX, `ltq_platform` (reserviert für R2). Der Kern-Router wird im MVP nicht genutzt (A-5.D03).
- **[E] Dienst `ltq_apps` (R2):** neuer Dienst für Apps im Namen einer Person. Er enthält nur Funktionen, die eine App laut Manifest anfordert und die der Instanz-Admin bei der Registrierung freigegeben hat (Abschnitt 5.7). Nutzerbezogene Token entstehen über den Kern-Mechanismus, den auch die offizielle Moodle-App nutzt (`tool_mobile`), nach Anmeldung beim OIDC-Anbieter. `launch.php` gibt Token für jeden aktivierten Dienst aus, für andere Dienste als `moodle_mobile_app` aber nur an Personen mit `moodle/webservice:createtoken` im Systemkontext und nicht an Site-Admins [F] ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 1.2); Rechtevergabe und `restrictedusers` für alle übrigen Dienste prüft der Spike. Server-zu-Server-Zugriffe einer App nutzen `ltq_integration` mit Dienstnutzer und Feldprofil (EP-07).
- **[E] Versionierung über die Ökosystem-Grenze:**
  - Instanz-API: Regeln aus ADR-0024 unverändert.
  - App-eigene APIs: REST mit OpenAPI 3.1 und Hauptversion im Pfad (`/v1/`), weil Apps außerhalb von Moodle keine Funktions-Abkündigung des Kerns haben; gleiche Mindestfrist von 6 Monaten.
  - Formate: `ltq-app-manifest` 1.0.0 und `ltq-webhook` 1.0.0 als neue Einträge im Formatregister (ADR-0024 Nr. 5, JSON Schema 2020-12, SemVer).
  - Kompatibilitätszusage: Eine App erklärt im Manifest die mindestens nötige Suite-Version und die genutzten Funktionen; die Registrierung lehnt eine App ab, deren Funktionen die Instanz nicht hat (Feature Detection statt Versionsvergleich, ADR-0012).
- **Bewertung für 6.0:** Fällt der Router-Spike (A-5.D03) positiv aus, kann `ltq_apps` als REST-Fassade über `<komponente>\route\api` angeboten werden; die Funktionsnamen bleiben.

### 5.4 Events und Webhooks

- **[F]** Jede schreibende Aktion der Suite löst ein dokumentiertes Ereignis mit JSON Schema für `other` aus; `other` enthält keine Namen, E-Mail-Adressen oder Freitexte (ADR-0024 Nr. 4, US-E28-002). Der Katalog `ltq-events` ist Vertragsbestandteil (EP-05).
- **[F]** Der Moodle-Kern liefert keine ausgehenden Webhooks (A-OE-03 bestätigt, [OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 1.3).
- **[E] Webhooks in `local_ltqapps` (R2, Feature-Schlüssel `webhooks`):** Kein eigenes Plugin, weil keine Schnittregel aus ADR-0011 Nr. 3 greift; Abonnenten sind nur registrierte Apps derselben fachlichen Domäne.
  1. Abonnements je registrierter App auf Ereignisklassen aus dem Katalog und auf ausgewählte Kern-Ereignisse (`user_deleted`, `course_deleted`, `course_completed`, Badges und Einschreibungen).
  2. Nutzlast `ltq-webhook` 1.0.0: Ereignisklasse, Zeitpunkt, Instanzkennung, Objekt- und Personenkennung als `uuid`, Feld `other` nach Katalog. Details holt die App über die API mit Feldprofil (Prinzip „dünne Ereignisse“).
  3. Zustellung asynchron über einen Ad-hoc-Task, Signatur per HMAC-SHA-256 mit Geheimnis je Abonnement, Zeitstempel gegen Wiederholungsangriffe, Wiederholung mit wachsendem Abstand bis 24 Stunden, danach Abonnement pausiert und Hinweis an den Admin.
  4. Zustellprotokoll ohne Nutzlast, Frist über eine Aufbewahrungskategorie (EP-12).
  5. Ziele nur über HTTPS und nur an registrierte Apps; im SaaS über den Egress-Proxy (ADR-0018 Nr. 3). Die Kontrollebene ist nie Ziel eines Webhooks; die einzige Verbindung der Instanz zur SaaS-Schicht bleibt die Kapazitäts-API (ADR-0024 Nr. 9).
- **xAPI** bleibt der Weg für Lernaktivitäten an ein LRS (EP-10); Webhooks sind für Zustandsänderungen gedacht, nicht für Lernanalytik.

### 5.5 Kopplung nach Standard

| Kopplung | Standard oder Schnittstelle | Erweiterungspunkt (ADR-0016) | Apps |
|---|---|---|---|
| Anmeldung | OIDC, SAML 2.0 | keiner (OIDC über Kern `auth_oauth2`; SAML über das kuratierte Drittplugin `auth_saml2` aus US-E16-001, nicht Kern) | alle |
| Daten lesen und schreiben | Web Services `ltq_apps`, `ltq_integration`, OpenAPI 3.1 | EP-06, EP-07, EP-09 | A01, A02, A05, A08, A11 |
| Zustandsänderungen | Webhooks `ltq-webhook` | EP-05 | A01, A07, A09, A11 |
| Lernaktivität | xAPI 1.0.3 | EP-10 | A09 |
| Werkzeuge einbetten, Inhalte liefern | LTI 1.3 mit Deep Linking, AGS, NRPS | keiner (Kern `mod_lti`, `enrol_lti`) | A02, A10, Partner-Apps |
| Nachweise | Open Badges 3.0 | EP-05 (Vergabe-Ereignisse) | A05 |
| Kommunikation | Kern-Kommunikationsschnittstelle, Matrix | keiner (Kern `communication_matrix`) | A07 |
| Termine | CalDAV, iCal | EP-05 | A08 |
| Rostering | OneRoster, SCIM 2.0, LDAP | EP-07 | A11 |
| Oberflächenbeiträge im LMS | Ausgaberegionen, Builder-Blöcke, Berichtsquellen | EP-01, EP-03, EP-11 | A05, A09, A13 |
| App-Übersicht für Admins | Erweiterungsübersicht | EP-14 | alle |

### 5.6 Gemeinsames Design-System

- **[F]** `theme_ltq` nutzt Tokens `--ltq-*` in drei Ebenen mit Brücke zu `--bs-*` und `--mds-*` (ADR-0014); DTCG-Austausch ist R2 (US-E12-002); Komponenten-Referenz für Entwickler R2 (US-E12-012).
- **[E] Paket `ltq-design` (R2):**
  - eine Quelle der Tokens im DTCG-Format, aus der CSS Custom Properties für Web, Theme-Werte für native Hüllen und Werte für E-Mail-Vorlagen erzeugt werden;
  - Web-Komponenten (Custom Elements ohne Framework-Bindung) für die 20 häufigsten Bausteine mit Barrierefreiheitstests; Moodle-seitig weiter Mustache und Kern-React, damit der Kern unberührt bleibt;
  - Mandanten-Branding als Laufzeitdaten (`ltq-branding`, ADR-0024 Nr. 5), nicht als Build-Schritt, damit eine App für viele Mandanten genügt;
  - Schriften und Icons lokal mit freier Lizenz (R-DES-02, ADR-0014 Nr. 9), Budgets nach ADR-0014 Nr. 8 je App.
- Ideen aus dem Learnteq-Vorhaben Page Builder und der White-Label-App dürfen in Komponenten einfließen; `ltq-design` hängt von keinem Learnteq-Vorhaben ab.

### 5.7 App-Registrierung je Instanz

- **[E] `local_ltqapps` (R2):** Register der Apps einer Instanz mit Manifest (`ltq-app-manifest`): Name, Herausgeber, Version, Redirect-URIs, angeforderte Funktionen und Feldprofil, Webhook-Abonnements, Datenschutzangaben (Zwecke, Datenarten, Speicherort, Fristen, Unterauftragsverarbeiter), Barrierefreiheitserklärung, Feature-Schlüssel nach ADR-0013.
- **Freigabe:** Der Instanz-Admin sieht vor der Aktivierung, welche Daten fließen, und bestätigt. Jede App ist einzeln schaltbar (Feature-Flag) und erscheint in der Erweiterungsübersicht (EP-14). Abschalten entzieht Token und pausiert Abonnements ohne Datenverlust im LMS (US-E14-005).
- **SaaS:** Ab R3 schreibt das Portal (A04) Registrierungen über den Operator per Preset; in R2 und im Selbsthosting registriert der Admin Apps über die Oberfläche oder die CLI.
- **Ohne Registrierung keine Sichtbarkeit:** Keine Region, kein Menü, kein Hinweis „App nicht installiert“ (ADR-0016 Nr. 3).

### 5.8 Mandantenfähigkeit und Datenhaltung

| App-Teil | Ort | Begründung |
|---|---|---|
| Zustandsbehaftete App-Dienste (Matrix-Homeserver, LRS, Autoren-Studio-Speicher, Wallet-Dienst, `ltq-identity`) | in der Zelle der Instanz, eigene Datenbank oder eigenes Schema in der Zelle | ADR-0018 Nr. 2: Daten je Instanz isoliert, Export und Löschung je Zelle |
| Zustandslose Oberflächen (Web-App, Prüfseite, Autoren-Studio-Frontend) | geteilt, Mandant aus Domain | ADR-0018 Nr. 3: geteilt nur ohne Kundendaten in Ruhe |
| Push-Weiterleitung | geteilt und zustandslos; Gerätekennungen bleiben in der Instanz (Kern `message_airnotifier` [F], Kerninventar 5.3.1); Zustellung über die Push-Dienste der Plattformbetreiber ohne Inhalte; dafür `encryptnotifications` oder eigener Ausgabekanal, weil der Kern ab Werk Inhalte sendet (A-OE-10) | ADR-0018 Nr. 3: keine Kundendaten in Ruhe im geteilten Dienst |
| Vertrags- und App-Buchungsdaten | Kontrollebene | ADR-0020, Konsequenzen |
| Content-Bibliothek | zentral, nur Inhalte ohne Lerndaten | keine Personendaten außer Herausgebern |

Partner sehen ihre Mandanten in der Flottenkonsole wie heute über die Hierarchie Partner, Kunde, Vertrag, Instanz (ADR-0018 Nr. 4).

### 5.9 Betrieb

- **[E]** Apps sind Unter-Charts (ADR-0020 Nr. 3): Charts für `ltq-identity` und für Software Dritter im öffentlichen Helm-Chart, Charts interner Apps in `ltq-intern`. Die CRD `LtqInstance` erhält in R3 additiv eine Liste `spec.apps` (Name, Version, Größe, Konfiguration); der Operator setzt sie in derselben Zelle um. Selbsthosting nutzt die öffentlichen Charts ohne Operator.
- Apps folgen den Update-Wellen der Instanz (ADR-0020 Nr. 5) mit eigenem Smoke-Test und Rollback; Backups je App-Datenbank im Backup-Plan der Zelle; Metriken mit Mandantenkennung, ohne Personenbezug.
- Plattform und Standort bleiben offen (ADR-0019, OP-4.05); alle Apps laufen auf jeder CNCF-konformen Distribution ohne anbieterspezifische Dienste.
- Jede App hat SBOM, Signatur, REUSE und Lizenzprüfung in CI (ADR-0021 Nr. 5 und Nr. 6, US-E29-001 bis US-E29-003).

### 5.10 Pflichtkriterien je App (Definition of Done im Ökosystem)

| Bereich | Kriterium |
|---|---|
| Datenschutz | Verzeichniseintrag, AVV-Anhang, Unterauftragsverarbeiter, Privacy-Vertrag: Export und Löschung je Person und je Mandant über Endpunkte, die `tool_dataprivacy`-Anfragen des LMS über Webhooks auslösen; Rundlauftest in CI |
| Portabilität | Export aller App-Daten in offenen Formaten mit `ltq-export-manifest`; Teil des Vollexports (US-E20-001) |
| Sicherheit | OWASP ASVS 5.0 L2 (ADR-0022), CSP ohne Inline-Skripte, Security-Review vor Release, Sicherheitsmeldungen über `ltq-advisories` |
| Barrierefreiheit | WCAG 2.2 AA für Web; EN 301 549 für native Software; automatische und manuelle Prüfung; Erklärung je App |
| White-Label | Branding aus `ltq-branding`, keine Herstellerkennung für Partner (US-E15-007), kein „Moodle“ im App-Namen (R-PROD-10) |
| Clean Core | keine Kernänderung, kein Datenbankzugriff an der API vorbei, Moodle-seitige Teile nach ADR-0011 mit Deinstallationstest |
| KI-Freiheit | keine Zeichenfolge `ltqai`, keine Modellaufrufe; statische Prüfung wie in ADR-0011 Nr. 2 |
| Usability | SUS mindestens 80 je Persona der App (US-E29-014) |
| Doku | Admin-, Nutzer- und Entwicklerdoku (US-E29-015) |

### 5.11 KI im Ökosystem

- **[E]** Apps enthalten keinen KI-Code und nennen das KI-Paket nicht. Apps bieten eigene neutrale Erweiterungspunkte (Regionen, Aktionen) nach den Regeln von ADR-0016; ohne Registrierung bleibt die Oberfläche unverändert.
- Beiträge des KI-Pakets zu Apps wären Teil des KI-Pakets, trügen das Präfix `ltqai` und liefen ausschließlich über das AI Subsystem des Kerns in der Instanz (ADR-0017 Nr. 2). Freischaltung, Kontingente und Audit gälten unverändert.
- **Nicht Teil dieses Konzepts:** ADR-0017 Nr. 1 legt das KI-Paket auf sieben Komponenten fest. Jeder KI-Beitrag zu einer App wäre eine achte Komponente und braucht eine eigene Änderung von ADR-0017 mit Namen nach ADR-0011 Nr. 2 und ADR-0021 Nr. 2; Epic E30 enthält keine KI-Story, und kein App-Aufwand in Abschnitt 7.2 enthält KI.

### 5.12 Learnteq-Vorhaben

| Vorhaben | Liefert Ideen für | Schnittstelle (optional) | Ohne das Vorhaben |
|---|---|---|---|
| Page Builder | A02 Autoren-Studio, `ltq-design` | Import und Export `ltq-page` (ADR-0015), `local_ltqconnect` (US-E17-014) | Builder und Autoren-Studio vollständig |
| Management Console | A03 Flottenkonsole | Partner-API (US-E24-008) | Flottenkonsole vollständig |
| White-Label-App | A01 Lern-App | Dienst `ltq_apps`, `ltq-branding` | Web-App und Moodle-App-Kompatibilität vollständig |
| Self-Service-Portal | A04 App-Katalog | Kontroll-API | Portal vollständig |

### 5.13 Was im MVP liegt

**[F]** Der MVP-Kern nach ADR-0025 bleibt unverändert; es gibt keine neue MVP-Story. Das Ökosystem baut auf diesen bestehenden MVP-Stories auf: US-E28-001, US-E28-002, US-E28-003, US-E28-004, US-E28-011 (Erweiterungspunkte, Ereignisse, Inhalts-API, Feldprofile, Vertragstests), US-E17-001 (LTI 1.3), US-E17-011 (dokumentierte Web Services), US-E16-001 und US-E16-002 (SAML, OIDC), US-E12-001 (Tokens), US-E20-001 (Vollexport), US-E29-004 (öffentliche Repositories). Mit R1.5 kommen US-E28-005 bis US-E28-010 hinzu. Das Plattform-Fundament folgt in R2, alle eigenständigen Apps frühestens in R3 (OE-04).

## 6 Konflikt: Store-App je Mandant

**Ausgangslage [F].**
- US-E04-010 „Eigene native App je Mandant“ ist Won't. Begründung: eigene Store-Konten, Review-Prozesse und Release-Pflege je Mandant, Widerspruch zu Wellen-Updates (E23); Hinweis: „Neu bewerten, falls Nachfrage aus E24 belegt ist.“
- Phase 4 führt L-F19 „Gebrandete App mit eigenem Store-Eintrag“ als „bewusst nicht“. F19 ist bei 360Learning, iSpring und Moodle Workplace ein Add-on, bei LearnWorlds enthalten; Moodle HQ bietet eine gebrandete Moodle-App gegen Aufpreis (Konditionen nicht verifiziert).
- PP-06: Die offizielle Moodle-App gilt als unzuverlässig (Login, Abstürze, Funktionslücken).

**Neubewertung im Licht der Vision [E].** Die Bewertung war Grundlage der Entscheidung OE-01 vom 2026-11-18. Die Vision verlangt eine Lern-App als Teil des Ökosystems, aber nicht je Mandant einen Store-Eintrag. Bewertet wurden vier Optionen (1 schlecht bis 5 gut):

| Kriterium | (a) Web-App plus offizielle Moodle-App | (b) gemeinsame White-Label-Lern-App, ein Store-Eintrag | (c) Store-App je Partner | (d) Store-App je Mandant |
|---|---|---|---|---|
| Markenerlebnis für Lernende | 3 | 4 (Branding nach Mandantenwahl) | 4 | 5 |
| Pflegeaufwand je Release | 5 | 4 (ein Build) | 2 (ein Build je Partner) | 1 (ein Build je Mandant) |
| Wellen-Updates (ADR-0009) | 5 | 4 | 3 | 1 |
| Abdeckung PP-06 | 3 (hängt an der Moodle-App) | 4 (eigene Qualität, eigene Tests) | 4 | 4 |
| Clean Core und Moodle-Kompatibilität | 5 | 5 (nur Web Services, kein Fork) | 5 | 5 |
| Store-Richtlinien | 5 | 4 [A] | 3 [A] | 2 [A] |
| Aufwand bis Verfügbarkeit | bereits geplant | ca. 90 PT (60 bis 140) | plus Build-Kette | nicht tragbar |

**Entscheidung des Auftraggebers vom 2026-11-18 (OE-01).** Gemeinsame White-Label-Store-App für alle Mandanten in R3 (Option b); eine Store-App je Partner (Option c) wird nicht weiterverfolgt; US-E04-010 (Option d) bleibt Won't mit Hinweis auf die gemeinsame App. Damit gilt:
1. **US-E04-010 bleibt Won't** in seiner Form „je Mandant“. Die Begründung (Pflege je Mandant, Wellen) gilt unverändert; die Story erhält einen Hinweis auf die gemeinsame App (US-E30-013).
2. **Stufe 1 (R1.5 und R2, bereits im Backlog):** installierbare Web-App (US-E04-008), Branding und Plugin-Unterstützung der offiziellen Moodle-App (US-E04-003, US-E04-004), Offline über die Moodle-App (US-E04-005, US-E04-006). Die Kompatibilität zur offiziellen Moodle-App bleibt dauerhaft erhalten.
3. **Stufe 2 (R3, US-E30-013, entschieden):** eine **gemeinsame** White-Label-Store-App für alle Mandanten mit einem Store-Eintrag unter neutraler Produktmarke, Organisation per Domain oder QR-Code und Branding zur Laufzeit aus `ltq-branding`. Technisch eine native Hülle um die Web-App mit Mandantenwahl, Push und gebrandeter Offline-Seite, ohne Fork der Moodle-App. Offline-Lernen und Offline-Bearbeitung bleiben bei der offiziellen Moodle-App (US-E04-005, US-E04-006); eine eigene Offline-Synchronisation wäre ein eigener nativer Client mit deutlich höherem Aufwand und ist nicht vorgeschlagen. Ob die Stores eine Hülle um eine Web-Anwendung zulassen, ist offen (A-OE-04). L-F19 wird damit teilweise geschlossen. Die App ist intern (OE-02); die Web-App, die sie umhüllt, bleibt Teil von `theme_ltq` und öffentlich.
4. **Keine Store-App je Partner:** Die frühere Stufe 3 (Build-Kette je Partner) wird nicht weiterverfolgt. Partner nutzen die gemeinsame App mit dem Branding ihrer Mandanten oder die Web-App.
5. **Geltung:** Die Phase-4-Entscheidung „bewusst nicht“ gilt weiter für Store-Apps je Mandant und je Partner. Der App-Name hängt am Produktnamen (OP-1.07).

**Begründung.** Stufe 2 liefert das Markenerlebnis, das die Vision verlangt, mit einem Build und einem Review je Release; sie greift PP-06 mit eigener Qualitätssicherung auf und bleibt über Web Services austauschbar. Stufe 1 bleibt die Grundlage, weil sie ohne Store-Abhängigkeit auskommt und für Selbsthostende ohne Learnteq-Konto funktioniert.

## 7 Roadmap

### 7.1 Stufen und Abhängigkeiten

```mermaid
flowchart LR
  subgraph MVP["MVP und R1.5 (unverändert)"]
    m1["E28 Erweiterungspunkte, Ereigniskatalog, Inhalts-API"]
    m2["US-E17-011 Web Services, US-E16-002 OIDC"]
    m3["US-E12-001 Tokens, US-E20-001 Vollexport"]
  end
  subgraph R2["R2: nur Plattform-Fundament (OE-04)"]
    f1["ltq-identity je Zelle"]
    f2["local_ltqapps, Dienst ltq_apps"]
    f3["Webhooks in local_ltqapps"]
    f4["ltq-design, Entwicklerdoku Fundament"]
  end
  subgraph R3["R3: Apps"]
    r3o["Operator spec.apps, Querschnitt Apps, SDKs, API-Portal"]
    r3a["A01 Web-App-Erweiterungen, A04 App-Katalog, A05 Prüfseite und Wallet, A07 Kommunikation, A11 Hub, A14 Dateien"]
    r3c["A02 Autoren-Studio, A03 Flottenkonsole, A06 Prüfung, A08 Termine, A09 Insights, A12 Verzeichnis, A13 A11y"]
    r3b["A01 gemeinsame Store-App (OE-01)"]
  end
  subgraph D["danach"]
    d1["A10 Content-Bibliothek und Marktplatz, A15 eigenständig"]
    d2["Partner-Apps im Verzeichnis (OE-07)"]
  end
  m1 --> f2 & f3
  m2 --> f1 & f2
  m3 --> f4
  f1 & f2 & f3 & f4 --> r3o
  r3o --> r3a & r3c
  f4 --> r3b
  r3a & r3c --> d1 & d2
```

Harte Abhängigkeiten: `local_ltqapps` vor jeder App mit Web-Service-Zugriff; `ltq-identity` vor A07, A02 und A01 bei Mandanten ohne eigenen IdP; Upstream Open Badges 3.0 (US-E08-004) vor A05; Partner-Portal (US-E24-002) vor A03 und A10; xAPI-Ausgang (US-E28-007, R1.5) vor A09; Router-Spike (A-5.D03) nur für eine spätere REST-Fassade.

### 7.2 Aufwand (Schätzung)

Rechenregeln wie [08 Aufwand und Releaseplan](../phase-5/08-aufwand-und-releaseplan.md), Abschnitt 2.2: QA-Zuschlag 30 %, Projektleitung 10 % (niedrig), 12 % (mittel), 15 % (hoch). Bereits im Backlog geschätzte Stories (z. B. US-E04-008, US-E17-009, US-E08-004) sind nicht doppelt gezählt; ausgewiesen ist nur der Mehraufwand. Stand nach der Entscheidung OE-04 vom 2026-11-18: R2 nur Fundament, Apps ab R3. Die Blöcke und ihre Einzelschätzungen sind unverändert; nur ihre Zuordnung zu R2 oder R3 hat sich geändert.

#### 7.2.1 Blöcke je Release

| Release | Block | PT mittel (Spanne) | bisher |
|---|---|---|---|
| R2 | `ltq-identity` je Zelle mit Spike und Kontenübernahme | 30 (20 bis 45) | R2 |
| R2 | `local_ltqapps` mit Manifest und Freigabe | 20 (15 bis 30) | R2 |
| R2 | Webhooks in `local_ltqapps` mit Zustellung, Signatur, Protokoll | 22 (15 bis 32) | R2 |
| R2 | Dienst `ltq_apps`, Token-Fluss, Signaturdateien, Versionierung | 12 (8 bis 18) | R2 |
| R2 | `ltq-design` (DTCG-Quelle, 20 Komponenten, Mobile-Werte) | 40 (28 bis 60) | R2 |
| R2 | Entwicklerdoku der Fundament-Schnittstellen (`ltq_apps`, `ltq-webhook`, `ltq-app-manifest`) in `tool_ltqapidocs`; Anteil aus dem bisherigen Block „SDKs und API-Portal“ | 10 (7 bis 15) | R2 (Teil) |
| **R2** | **Entwicklung, nur Fundament** | **134 (93 bis 200)** | |
| **R2** | **mit QA und Projektleitung** | **195 (133 bis 299)** | |
| R3 | SDKs und API-Portal (Rest des bisherigen Blocks „SDKs und API-Portal“) | 15 (11 bis 23) | R2 (Teil) |
| R3 | Operator und Helm: `spec.apps`, Unter-Charts, Wellen, Backups | 30 (22 bis 45) | R2 |
| R3 | Querschnitt Apps: Privacy-Vertrag, Exportmanifest, Vertragstests je App | 20 (14 bis 30) | R2 |
| R3 | A01 Web-App mit Web-Push und App-Umschalter (Mehraufwand zu US-E04-007, US-E04-008) | 15 (10 bis 25) | R2 |
| R3 | A04 App-Katalog im Portal | 25 (18 bis 40) | R2 |
| R3 | A05 gemeinsame Prüfseite für Zertifikate und Open Badges 3.0, Teilen (Mehraufwand zu US-E08-002, US-E08-004, US-E08-009) | 20 (12 bis 30) | R2 |
| R3 | A07 Kommunikation (Homeserver je Zelle, Branding, Räume) | 45 (30 bis 70) | R2 |
| R3 | A11 Hub-Laufzeit mit OneRoster-Anbindung | 40 (28 bis 60) | R2 |
| R3 | A14 Dateien und Office (Mehraufwand zu US-E17-009) | 10 (6 bis 15) | R2 |
| R3 | A01 gemeinsame Store-App (OE-01 entschieden; Hülle, Organisation per Domain oder QR-Code, Push-Weiterleitung, Store-Einrichtung, Prüfung nach EN 301 549) | 90 (60 bis 140) | R3 |
| R3 | A02 Autoren-Studio (H5P-Bearbeitung außerhalb von Moodle, Review, Auslieferung in mehrere Instanzen) | 150 (100 bis 230) | R3 |
| R3 | A03 Flottenkonsole für Kunden | 45 (30 bis 70) | R3 |
| R3 | A05 Wallet mit Export | 40 (25 bis 70) | R3 |
| R3 | A06 Prüfungs-App (Mehraufwand zu US-E23-014 und US-E06-016) | 35 (25 bis 55) | R3 |
| R3 | A08 Termine und Präsenz | 55 (40 bis 80) | R3 |
| R3 | A09 Insights | 70 (50 bis 100) | R3 |
| R3 | A12 App-Verzeichnis und Sandbox | 55 (38 bis 85) | R3 |
| R3 | A13 Barrierefreiheits-Werkzeuge | 40 (28 bis 60) | R3 |
| **R3** | **Entwicklung** | **800 (547 bis 1.228)** | |
| **R3** | **mit QA und Projektleitung** | **1.165 (782 bis 1.836)** | |
| danach | A10 Content-Bibliothek und Marktplatz, A15 eigenständig ausgebaut | 100 (65 bis 155), mit Zuschlägen 146 (93 bis 232) | danach |

#### 7.2.2 Rechenweg

1. **Ausgangspunkt (Stand 2026-11-17):** R2 354 PT Entwicklung (244 bis 538), mit Zuschlägen 515 (349 bis 804); R3 580 (396 bis 890), mit Zuschlägen 844 (566 bis 1.331).
2. **Fundament nach Entscheidung OE-04:** Die Entscheidung nennt Identität, App-API mit Versionierung, signierte Webhooks, App-Registrierung, Design-Paket und Entwicklerdoku, soweit das Fundament sie braucht. Das sind die Blöcke `ltq-identity` (30), `local_ltqapps` (20), Webhooks (22), `ltq_apps` (12) und `ltq-design` (40), zusammen 124 (86 bis 185).
3. **Aufteilung „SDKs und API-Portal“ (bisher 25, 18 bis 38) [E]:** Die Beschreibung der drei Fundament-Schnittstellen in `tool_ltqapidocs` bleibt in R2: 10 (7 bis 15). SDKs, Beispiel-App und API-Portal brauchen erst die Apps: 15 (11 bis 23) nach R3.
4. **Nicht Fundament:** Operator-Erweiterung `spec.apps` (30) und Querschnitt Apps (20) dienen dem Betrieb und den Pflichten gebuchter Apps; ohne App in R2 werden sie dort nicht gebraucht und wandern nach R3. `ltq-identity` wird in R2 als Unter-Chart im Rahmen seines eigenen Blocks bereitgestellt [A].
5. **R2 Entwicklung:** 124 + 10 = 134 (93 bis 200). Zuschläge: mittel 134 × 1,3 × 1,12 = 195; niedrig 93 × 1,3 × 1,10 = 133; hoch 200 × 1,3 × 1,15 = 299.
6. **Nach R3 verschoben:** 354 minus 134 = 220 (Spanne 244 minus 93 = 151 bis 538 minus 200 = 338): SDKs und API-Portal 15, Operator 30, Querschnitt 20, A01 Web-App 15, A04 25, A05 Prüfseite 20, A07 45, A11 40, A14 10.
7. **R3 Entwicklung:** 580 + 220 = 800 (396 + 151 = 547 bis 890 + 338 = 1.228). Zuschläge: mittel 800 × 1,3 × 1,12 = 1.165; niedrig 547 × 1,3 × 1,10 = 782; hoch 1.228 × 1,3 × 1,15 = 1.836.
8. **Kontrolle:** Summe R2 und R3 mit Zuschlägen vorher 515 + 844 = 1.359, jetzt 195 + 1.165 = 1.360; die Abweichung von 1 PT entsteht durch Rundung. Der Gesamtaufwand des Ökosystems ändert sich nicht, nur seine Verteilung.

**Einordnung.** Phase 5 plant R2 mit 968 PT und R3 mit 260 PT ohne KI-Paket. Das Fundament erhöht R2 um rund 20 % (vorher 53 %) und verlängert R2 bei 135 PT je Monat (10 Personen) um rund 1,4 Monate (1,0 bis 2,2) statt rund 4 Monate. R3 wächst auf rund 1.425 PT, etwa das 5,5-Fache der Phase-5-Planung; ohne Teamaufbau verlängert der Ökosystem-Anteil R3 um rund 8,6 Monate (5,8 bis 13,6). Die Planung von R3 (Teamgröße, Reihenfolge der Apps) ist vor Beginn von R3 neu festzulegen. Nicht enthalten: Store-Gebühren, laufender Betrieb, Infrastruktur je Zelle, externe Prüfungen.

### 7.3 Risiken

| Nr. | Risiko | Wirkung | Gegenmaßnahme |
|---|---|---|---|
| RS-01 | Ökosystem zieht Kapazität aus MVP, R1.5 und R2 | Verzögerung des ersten Release oder von R2 | MVP-Kern unverändert (ADR-0025); R2 nur Fundament (OE-04); Arbeit am Ökosystem erst nach MVP-Abnahme, nur Spikes vorher |
| RS-02 | Fixkosten je Zelle steigen durch App-Dienste (Identität, Homeserver, LRS) | kleine Pakete unwirtschaftlich | Dienste nur bei Buchung; Größenprofile je App; Kostenmodell in Phase 8 |
| RS-03 | Store-Richtlinien lehnen die gemeinsame App ab oder ändern sich | Stufe 2 nicht verfügbar | Web-App bleibt Grundlage; Vorabprüfung mit Store-Review [A] |
| RS-04 | Lizenzkonflikt: GPL-Teile (`theme_ltq`, `ltq-design`) in internen Apps, die an Browser oder Geräte ausgeliefert werden; GPL mit App-Store-Bedingungen | interne App müsste offengelegt werden oder ist nicht verteilbar | native Hülle intern ohne gebündelten GPL-Code, lädt die Web-App zur Laufzeit; interne Web-Oberflächen nutzen nur Token-Daten oder eigene Komponenten (A-OE-11); Rechtsprüfung im Rahmen von OP-1.04 |
| RS-05 | Upstream Open Badges 3.0 im Kern verzögert sich | A05 ohne Standard-Aussteller | Prüfseite zuerst für Zertifikate mit Prüfcode (US-E08-002); Beitrag upstream mit Zeitplan |
| RS-06 | Größere Angriffsfläche durch Token, Webhooks und neue Dienste | Sicherheitsvorfälle | ASVS L2 je App, Bedrohungsmodell je App, Egress nur zu registrierten Zielen, Penetrationstest (US-E19-011) |
| RS-07 | Datenflüsse zwischen Apps werden für Kunden undurchsichtig | DSGVO- und Mitbestimmungsrisiko | Datenflussanzeige vor Aktivierung, Feldprofile, dünne Ereignisse, Verzeichnis je App |
| RS-08 | Uneinheitliche Gestaltung über Apps | schwache Marke, SUS unter 80 | `ltq-design` Pflicht, Design-Review je App, SUS-Messung je App |
| RS-09 | Partner-Apps mit schwacher Qualität im Verzeichnis | Reputations- und Haftungsrisiko | Prüfkriterien analog ADR-0010, Kennzeichnung „geprüft“, Entzug bei Mängeln (OE-07) |
| RS-10 | Abhängigkeit von Projekten Dritter (Matrix, Nextcloud, BigBlueButton) mit Lizenzwechseln | Ersatz nötig | Lizenz-Allowlist (ADR-0021 Nr. 5), Kopplung nur über Standards, Austauschbarkeit je App dokumentiert |
| RS-11 | Markenrecht bei App-Namen | Store-Ablehnung, Abmahnung | kein „Moodle“ im Namen (R-PROD-10), Prüfung mit OP-1.07 |
| RS-12 | Interne Apps schwächen die Aussage „vollständig Open Source“ | Glaubwürdigkeit bei Kunden, Partnern und Community | Open-Source-Versprechen ausdrücklich auf LMS, Theme, Plugins, KI-Paket, Operator, Helm, SDKs und API-Beschreibung beziehen; Exit ohne Apps vollständig (LP-07); Formulierung in Phase 8 |

### 7.4 Kennzahlen

| Kennzahl | Definition | Ziel (Annahme, Festlegung in Phase 8) |
|---|---|---|
| Aktivierungsrate | Instanzen mit mindestens einer aktivierten App geteilt durch alle zahlenden Instanzen | 30 % 12 Monate nach R3 |
| Nutzung je App | aktive Personen der App in 30 Tagen geteilt durch aktive Personen der Instanz, gemessen ohne Personenbezug aus Metriken | je App eigener Zielwert; Lern-App 40 % |
| Zeit bis Aktivierung | Median von Buchung bis erster Nutzung einer App | unter 1 Tag |
| Partner-Apps | Anzahl geprüfter Apps Dritter im App-Verzeichnis | 5 nach R3, 15 danach |
| Partner mit eigener App oder eigenem Konnektor | Anteil der Partner | 20 % nach R3 |
| Webhook-Zustellung | erfolgreich zugestellte Ereignisse in 5 Minuten | mindestens 99,5 % |
| Bruchfreie API | inkompatible Änderungen ohne Abkündigungsfrist | 0 |
| Qualität je App | SUS je Persona, offene WCAG-Befunde der Stufe AA | SUS mindestens 80, 0 Befunde |
| Portabilität | App-Daten im Vollexport mit erfolgreichem Rundlauftest | 100 % der Apps |

## 8 Positionierung

**Belegt (Phase 4, Abruf 2026-11-14, Quellen dort):**
- Eine gebrandete App mit eigenem Store-Eintrag (F19) bieten 360Learning, iSpring und Moodle Workplace als Add-on an, LearnWorlds im Paket. Für die übrigen Wettbewerber ist sie nicht verifiziert.
- Portable Open Badges (F30) sind bei D2L, OpenOlat und Totara belegt, bei Blackboard teilweise, bei Canvas als Add-on.
- Eine dokumentierte REST-API (F75) ist bei iSpring, LearnWorlds und OpenOlat belegt, bei TalentLMS teilweise.
- OneRoster (F71) ist nur bei D2L belegt; Online-Bearbeitung von Office-Dateien über WOPI (F76) nur bei ILIAS; xAPI an ein externes LRS (F40) bei Docebo und TalentLMS.
- Open LMS setzt auf exklusive Plugins und AWS; Totara untersagt die Offenlegung des Codes seiner Enterprise Extensions; Workplace wird nur über zertifizierte Partner vertrieben (U11, U15).
- ILIAS: Die Pegasus-App war bei Abruf seit rund 990 Tagen ohne Aktualisierung; für OpenOlat ist keine native App belegt.
- 360Learning führt einen Partner-Marktplatz (Quelle im Phase-4-Verzeichnis zu K11).
- 9 von 15 Wettbewerbern veröffentlichen keine Preise.

**Bedeutung für [PRODUKTNAME] [E]:**
1. **Offene Schnittstellen statt exklusiver Erweiterungen.** LMS, Plugins, Theme, SDKs und API-Beschreibung sind öffentlich; jede App ist über Standards gekoppelt und austauschbar, und alle Lern- und Nachweisdaten bleiben im LMS. Die eigenständigen Apps selbst sind intern (OE-02) und nicht Teil des Open-Source-Versprechens. USP 3 (Clean Core, U11) und USP 4 (garantierter Exit, U14) gelten damit für Daten und Schnittstellen des Ökosystems, nicht für den Code der Apps; gegenüber Open LMS und Totara bleibt der Unterschied, dass kein Teil des LMS exklusiv ist.
2. **Souveräne Zusatzdienste.** Kommunikation und Dateien laufen in der Zelle der Instanz, Live-Lernen im BigBlueButton-Pool in der EU (USP 1, U09; ADR-0018 Nr. 3). Ausnahme ist die Zustellung von Push-Nachrichten über die Plattformbetreiber (A-OE-10). Gegenüber Anbietern mit Hosting in den USA (TalentLMS, Blackboard laut Phase 4) gilt das für die Datenhaltung aller Apps, nicht nur für das LMS.
3. **Nachweise, die den Lernenden gehören.** Open Badges 3.0 mit Prüfseite und Wallet schließen zu D2L, OpenOlat und Totara auf und verbinden das mit Datenportabilität.
4. **Mobile ohne Lock-in.** Web-App und offizielle Moodle-App bleiben Grundlage; die gemeinsame Store-App (R3, OE-01) schließt zu den Add-on-Angeboten von 360Learning, iSpring und Workplace auf, ohne Pflege je Mandant.
5. **Partner als Teil des Ökosystems.** Konnektoren, Apps und Inhalte von Partnern über ein offenes SDK und ein geprüftes Verzeichnis ergänzen das Partner-White-Label (U15).

**Nicht behauptet:** dass kein Wettbewerber ein vergleichbares Ökosystem hat; App-Kataloge und Marktplätze der Wettbewerber wurden in Phase 4 nicht systematisch erhoben (Annahme A-OE-07).

## 9 Entscheidungen

### 9.1 Entscheidungen 2026-11-18

Der Auftraggeber hat am 2026-11-18 vier der neun Entscheidungen getroffen (ADR-0026, Entscheidung Nr. 0):

| ID | Entscheidung des Auftraggebers | Folgen in diesem Konzept |
|---|---|---|
| OE-05 | Epic E30 „App-Ökosystem und Plattform-Fundament“ wird in den Backlog übernommen. | Stories US-E30-001 bis US-E30-015 im Backlog, IDs unverändert; ID-Schema reicht bis E30 |
| OE-04 | Apps nach R3. R2 enthält nur das Plattform-Fundament (gemeinsame Identität über OIDC, App-API `ltq_apps` und Versionierung, signierte Webhooks, App-Registrierung je Instanz, Design-Paket, Entwicklerdoku soweit für das Fundament nötig). Alle eigenständigen Apps A01 bis A15 frühestens R3; bereits geplante Integrationen in bestehenden Stories (z. B. BigBlueButton) bleiben unverändert. | Katalog 4.1, Steckbriefe, Roadmap 7.1, Aufwand 7.2: R2 ca. 195 PT, R3 ca. 1.165 PT mit Zuschlägen |
| OE-01 | Gemeinsame White-Label-Store-App für alle Mandanten in R3 (Organisation per Domain oder QR-Code, Branding zur Laufzeit, kein Fork der offiziellen Moodle-App). Store-App je Partner wird nicht weiterverfolgt. US-E04-010 bleibt Won't mit Hinweis auf die gemeinsame App. | A01, Abschnitt 6, US-E30-013 in R3 |
| OE-02 | Eigenständige Apps außerhalb von Moodle sind intern (nicht öffentlich), wie das SaaS-Portal. Moodle-Plugins und Theme samt genutzter Teile von `ltq-design` bleiben GPL-3.0-or-later und öffentlich; SDKs für Integrationen und die API-Beschreibung bleiben öffentlich (Apache-2.0); interne Apps ohne veränderten AGPL-Code; Selbsthosting und Datenexport (R-OS-04) vollständig ohne interne Apps. | Lizenz je App 4.3, LP-07, Abschnitt 8, ADR-0021 Nr. 3, Risiko RS-12 |

### 9.2 Offene Entscheidungen

| ID | Entscheidung | Empfehlung | Entscheidet |
|---|---|---|---|
| OE-03 | Identität für Mandanten ohne eigenen IdP | `ltq-identity` je Zelle, nur bei Buchung; Alternative geteilter Dienst mit Realm je Mandant. Vor R2 zu entscheiden, weil das Fundament in R2 liegt | Auftraggeber mit Datenschutz |
| OE-06 | Geschäftsmodell je App (Basis, Add-on, Partner) und Provision im Marktplatz | wie Katalog Abschnitt 4.1; Höhe mit OP-4.06 | Auftraggeber (Phase 8) |
| OE-07 | Öffnung des App-Verzeichnisses für Dritte, Prüfkriterien und Haftung | Öffnung ab R3 mit Prüfkriterien analog ADR-0010 | Auftraggeber |
| OE-08 | Anbindung an eine EUDI-Wallet | erst nach Rechtsprüfung (OP-1.04) und festgelegten Protokollen | Auftraggeber mit Rechtsprüfung |
| OE-09 | Kommunikation: Homeserver je Zelle oder gemeinsamer Homeserver je Partner | je Zelle (ADR-0018) | Auftraggeber mit Betrieb |

## 10 Annahmen

| ID | Annahme | Prüfung |
|---|---|---|
| A-OE-01 | Bestehende Moodle-Konten lassen sich in `ltq-identity` übernehmen, ohne dass alle Personen ein neues Passwort setzen (Keycloak kennt das Hash-Verfahren von Moodle nicht ohne Erweiterung). Stand 2026-11-23 teilweise geprüft: Klammerzusatz bestätigt (SHA-512-crypt mit Pepper, Keycloak nur PBKDF2 und Argon2); Übernahme nur mit eigenem Hash-Provider ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 1.1) | Spike R2 (5 PT, in 7.2 enthalten); Rückfallweg Einladung zum Setzen eines Passworts |
| A-OE-02 | bestätigt mit Bedingung (2026-11-23): Der Token-Mechanismus von `tool_mobile` lässt sich für den Dienst `ltq_apps` ohne Kernänderung nutzen, wenn die App-Nutzenden `moodle/webservice:createtoken` im Systemkontext erhalten; Site-Admins erhalten so kein Token ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 1.2) | Spike R2 (Sicherheitsprüfung der Rechtevergabe) |
| A-OE-03 | bestätigt (2026-11-23): Der Kern liefert keine ausgehenden Webhooks ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 1.3) | erledigt |
| A-OE-04 | Store-Richtlinien lassen eine gemeinsame App mit Mandantenwahl zu, nicht aber viele Vorlagen-Apps | Vorabprüfung vor OE-01 |
| A-OE-05 | Lizenzen der integrierten Software (Matrix-Homeserver und -Client, Safe Exam Browser, LRS, BI-Werkzeug, Prüfbibliotheken, H5P-Bibliotheken) sind OSI-konform und mit der Allowlist vereinbar | Lizenzprüfung in CI je App (ADR-0021 Nr. 5) |
| A-OE-06 | Die EU stellt EUDI-Wallets bereit, die Bildungsnachweise annehmen; Protokolle und Fristen sind festgelegt | Rechtsprüfung (OP-1.04), OE-08 |
| A-OE-07 | App-Kataloge und Marktplätze der Wettbewerber sind nicht systematisch erhoben | Nacherhebung in Phase 8 |
| A-OE-08 | Kennzahlenziele in 7.4 | Festlegung mit Preismodell (OP-4.06) |
| A-OE-09 | widerlegt (2026-11-23): `communication_matrix` ist in 5.0 bis 5.3 `MATURITY_ALPHA`, das Subsystem hinter einer experimentellen Einstellung, Nutzer- und Raumverwaltung über die Admin-API von Synapse ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 1.4) | Entscheidung vor R3: Alpha-Komponente zulassen oder A07 nur als eigenständiger Dienst ohne automatische Kursräume |
| A-OE-10 | Push auf Mobilgeräte und Web-Push lässt sich nur über die Dienste der Plattform- und Browserhersteller zustellen; ohne Inhalt in der Nachricht ist das mit R-DS-03 vereinbar. Stand 2026-11-23 teilweise geprüft: Zustellweg belegt; `message_airnotifier` sendet ab Werk Inhalte, ohne Inhalt nur mit `encryptnotifications` oder eigenem Ausgabekanal ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md), Abschnitt 1.5) | Datenschutzprüfung mit US-E04-007 vor R2 |
| A-OE-11 | Interne Apps können öffentliche GPL-Teile (`ltq-design`, Web-App aus `theme_ltq`) nutzen oder zur Laufzeit laden, ohne dass für den App-Code eine Pflicht zur Offenlegung entsteht; die native Hülle bündelt keinen GPL-Code | Rechtsprüfung im Rahmen von OP-1.04 vor R3 |

## 11 Nächster Schritt

1. OE-01, OE-02, OE-04 und OE-05 sind entschieden, ADR-0026 ist angenommen (Abschnitt 9.1). Vor R2 entscheidet der Auftraggeber OE-03 (Identität), weil `ltq-identity` Teil des Fundaments ist.
2. Phase 6 berücksichtigt `ltq-design` als gemeinsame Quelle für Theme und Apps; Hi-Fi-Screens für A01 und A04 als erste App-Oberflächen können bis R3 warten.
3. Vor R2: Spikes A-OE-01 und A-OE-02 (A-OE-03 am 2026-11-23 bestätigt). Vor R3: Rechtsprüfung A-OE-11, Kostenprofil je App für das Kostenmodell, Teamplanung für R3 (Abschnitt 7.2).

## 12 Prüfprotokoll

Datum: 2026-11-17 · Gegenstand: dieses Konzept, [Backlog-Vorschlag E30](oekosystem-backlog-vorschlag.md), [ADR-0026](../adr/0026-app-oekosystem.md) · Maßstab: ADR-0001 bis ADR-0025, [Anforderungs-Checkliste](../anforderungen-checkliste.md), Vision und Schicht 6 der [Zusammenfassung](../00-zusammenfassung.md), Kerninventar 5.3.1, [stories.csv](../phase-1/stories.csv)

**Ohne Befund geprüft.** Alle referenzierten Story-IDs existieren, Release und Priorität der als MVP genannten Stories (Abschnitt 5.13) stimmen mit `stories.csv` überein, der MVP-Kern nach ADR-0025 erhält keine Story. Portal, App-Katalog und Flottenkonsole bleiben intern, Operator und Charts öffentlich (ADR-0020 Nr. 10, ADR-0021 Nr. 3). Hosting bleibt offen (ADR-0019). Proctoring und Prognosen bleiben ausgeschlossen (R-KI-07, ADR-0008). Marktaussagen in Abschnitt 8 stimmen mit der Feature-Matrix von Phase 4 überein (F19, F30, F40, F71, F75, F76, U09, U11, U15). Aufwandssummen und Zuschläge folgen den Rechenregeln von Phase 5 (QA 30 %, Projektleitung 10, 12, 15 %).

**Korrekturen.**

| Nr. | Befund | Korrektur |
|---|---|---|
| K-01 | `auth_saml2` als Kern-Plugin bezeichnet; laut Kerninventar 5.3.1 gibt es kein SAML-Plugin im Kern | Tabelle 5.5 und ADR-0026 Nr. 3: SAML über das kuratierte Drittplugin aus US-E16-001 |
| K-02 | Push „über einen eigenen Dienst in DE“ versprochen; Zustellung auf Geräte läuft über Dienste der Plattform- und Browserhersteller | A01, Tabelle 5.8, Abschnitt 8 und ADR-0026 korrigiert; Gerätekennungen bleiben in der Instanz (`message_airnotifier`), neue Annahme A-OE-10 |
| K-03 | Web-App in R2 mit Offline-Kursinhalten und Mandantenwahl; US-E04-008 liefert nur eine Offline-Seite, die Domain bestimmt den Mandanten | A01: Offline über die offizielle Moodle-App (US-E04-005, US-E04-006), Mandantenwahl erst in Stufe 2; Aufwandszeile umbenannt |
| K-04 | Gemeinsame Store-App als Hülle „mit Offline-Speicher“ für 60 PT; eigene Offline-Synchronisation wäre ein eigener nativer Client | Stufe 2 ohne eigene Offline-Synchronisation, Aufwand 90 PT (60 bis 140); US-E30-013 AK2 ersetzt, AK5 ergänzt |
| K-05 | Wallet-Kopien „bleiben nach Löschung der Instanz erhalten“, obwohl der Wallet-Dienst in der Zelle liegt und mit ihr gelöscht wird (US-E20-008) | A05: Dauerhaftigkeit nur über Export der Lernenden oder eine Wallet ihrer Wahl |
| K-06 | A05-Prüfseite als neue R2-Leistung geschätzt, obwohl US-E08-002 AK2 sie ab R1.5 liefert und US-E08-004 Signatur und Widerruf enthält; Pain Points PP-19 und PP-14 falsch zugeordnet | A05 als Mehraufwand 20 PT (12 bis 30) statt 35; Pain-Point-Bezug durch F30 ersetzt |
| K-07 | A02 sollte MBZ außerhalb von Moodle erzeugen; das Backup-Format ist eine interne Schnittstelle des Kerns (ADR-0024 Nr. 6); Geschäftsmodell „Lizenzen“ widerspricht R-OS-09 und LP-07 | Auslieferung über Web Services, IMS CC, H5P und LTI Deep Linking; Add-on als betriebener Dienst; Aufwand 150 PT (100 bis 230) statt 120 |
| K-08 | A06 plante eine eigene Prüfungsplanung, die US-E23-014 (MVP) bereits liefert | A06 nutzt US-E23-014; Aufwand 35 PT (25 bis 55) statt 50 |
| K-09 | Eigenes Plugin `local_ltqwebhook` ohne Schnittregel nach ADR-0011 Nr. 3 | Webhooks als Feature-Schlüssel `webhooks` in `local_ltqapps` (Konzept, ADR-0026, E30) |
| K-10 | Webhook-Ziele nicht gegen die Kontrollebene abgegrenzt | Ausschluss nach ADR-0024 Nr. 9 in 5.4, ADR-0026 Nr. 3 und US-E30-004 AK4 |
| K-11 | „Zelle des Mandanten“; nach ADR-0018 hat jede Instanz eine Zelle, ein Kunde kann mehrere Instanzen haben | Begriff durchgängig „Zelle der Instanz“; `ltq-identity` je Instanz; A09 vergleicht Instanzen nur aggregiert ohne Personenbezug |
| K-12 | KI-Beiträge zu Apps als `ltqai-app-<name>` vorgesehen; ADR-0017 Nr. 1 legt das KI-Paket auf sieben Komponenten fest | 5.11 und ADR-0026 Nr. 7: nur mit eigener Änderung von ADR-0017, nicht Teil dieses Konzepts; E30 ohne KI |
| K-13 | A15 im Katalog und in der Roadmap R2, im Aufwand „danach“ | A15: Integration R1.5 aus bestehenden Stories, eigenständige Nutzung danach; Zählung in Abschnitt 1 auf 7 Apps in R2 korrigiert |
| K-14 | Reifegrad der Kern-Kommunikationsschnittstelle als Fakt behandelt | A07 verweist auf neue Annahme A-OE-09 mit Rückfallweg |
| K-15 | US-E30-002 AK3 (Abmeldung im LMS beendet App-Sitzungen) mit Bordmitteln nicht erfüllbar; AK1 verlangte Anmeldung ohne jeden Schritt | AK1 „ohne erneute Eingabe von Zugangsdaten“, AK3 auf Sperre im LMS umgestellt, Single Logout als Annahme |
| K-16 | US-E30-003 AK2 mit Zielwert 99 % ohne Passwort-Reset; Hash-Übernahme ist offen (A-OE-01) | AK2 und AK4 mit Einladung zum Setzen eines Passworts und Bestätigung durch den Admin |
| K-17 | US-E30-007 verlangte in R2 eine Sandbox, die erst R3 geschätzt ist, und eine zweite API-Beschreibung neben US-E17-011 | AK1 nutzt `tool_ltqapidocs`, AK2 eine lokale Testinstanz mit `ltq-testdata` |
| K-18 | Dopplungen in E30 mit US-E22-008, US-E22-010, US-E19-009, US-E19-017 | Vorschläge referenzieren diese Stories und decken nur den Mehrbedarf |
| K-19 | Aktivität „Verbinden“ existiert in der Story Map nicht; ID-Schema endet bei E29 | E30 unter „Verwalten“ wie E17; Erweiterung des Schemas als Teil von OE-05 |
| K-20 | Aufwand und Einordnung nach K-04, K-06, K-07, K-08 | R2 354 PT Entwicklung, 515 PT (349 bis 804) mit Zuschlägen; R3 580 PT, 844 PT (566 bis 1.331); Verlängerung R2 rund 4 Monate (2,6 bis 6,0) |

**Verbleibende Entscheidungen.** Stand 2026-11-17 waren OE-01 bis OE-09 offen.

**Fortschreibung 2026-11-18.** Der Auftraggeber hat OE-01, OE-02, OE-04 und OE-05 entschieden (Abschnitt 9.1). Angepasst wurden Zusammenfassung, Leitprinzip LP-07, Katalog mit Release- und Lizenzspalte, Steckbriefe, Lizenz je App (4.3), Betrieb (5.9), Abschnitt 6, Roadmap, Aufwand mit Rechenweg (7.2), Risiken RS-01, RS-04 und RS-12, Kennzahl Aktivierungsrate, Positionierung, Annahme A-OE-11. Offen bleiben OE-03 und OE-06 bis OE-09 (Abschnitt 9.2). Vor R2 zu klären: OE-03, A-OE-01, A-OE-02, A-OE-03, A-OE-10; vor R3: A-OE-04, A-OE-09, A-OE-11.

**Fortschreibung 2026-11-23.** Kernannahmen am Quellcode geprüft ([OP-5 Annahmen zum Kern](../offene-punkte/op-5-annahmen-kern.md)): A-OE-03 bestätigt, A-OE-02 bestätigt mit Bedingung, A-OE-01 und A-OE-10 teilweise, A-OE-09 widerlegt. Angepasst wurden A01 (Daten und Datenschutz), A07 (Kopplung), 5.2, 5.3, 5.4, Tabelle 5.8, Abschnitt 10 und Abschnitt 11.
