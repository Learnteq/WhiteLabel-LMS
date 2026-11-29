# Phase 4: Wettbewerbsvergleich

Stand: 2026-11-14 · Rolle: Marktanalyse und Didaktik · Datengrundlage: `data/wettbewerber-*.json` (15 Produkte), `data/gap-matrix.json`

## Inhalt
1. Methodik und Quellenlage
2. Kurzprofile
3. Bewertungsmatrix K01 bis K15
4. Feature-Gap-Matrix
5. Lückenliste mit Entscheidungen
6. USP-Liste
7. Positionierung
8. Offene Punkte
9. Anhang: Quellenverzeichnis je Produkt
10. Prüfprotokoll

## 1. Methodik und Quellenlage

**Untersuchungsgegenstand.** 15 Lernplattformen, ausgewählt nach Zielgruppenüberschneidung mit [PRODUKTNAME]: internationale Corporate-LMS (360Learning, Absorb, Docebo, iSpring, TalentLMS, LearnWorlds), Hochschul-LMS (Blackboard, Canvas, D2L Brightspace), Moodle-Varianten (MoodleCloud, Moodle Workplace, Open LMS, Totara) und DACH-Open-Source (ILIAS, OpenOlat). Dazu kommen Standard-Moodle 5.3 als Ausgangslage und [PRODUKTNAME] als Zielbild in zwei Stufen (MVP, R2).

**Skala.** Je Kriterium 1 bis 5, für alle Produkte gleich:

| Wert | Bedeutung |
|---|---|
| 1 | nicht vorhanden oder nur rudimentär |
| 2 | Grundfunktion mit deutlichen Lücken |
| 3 | solide, marktüblich |
| 4 | stark, über dem Marktdurchschnitt |
| 5 | Referenz im Vergleichsfeld |
| n. b. | nicht bewertet, weil keine belastbare Quelle vorlag |

**Fakten, Annahmen, Bewertungen.** Die Befunde je Wettbewerber und Kriterium trennen in den Datensätzen ausdrücklich zwischen Fakt (mit URL und Abrufdatum), Annahme und nicht verifiziert. Dieses Dokument übernimmt die Bewertungen der Datensätze unverändert, mit einer Ausnahme: LearnWorlds K15 steht auf n. b., weil der Befund nur nicht verifizierte Drittquellen nennt (siehe Abschnitt 10). Die Werte für Standard-Moodle 5.3 stützen sich auf das Kerninventar Moodle 5.3.1 (github.com/moodle/moodle, Branch MOODLE_503_STABLE, Abruf 2026-11-14, siehe `phase-2/data/kern-plugins-moodle-5.3.1.txt`), auf Seitenauszüge von MoodleDocs aus den Datensätzen sowie auf die Pain Points aus Phase 3. Die Werte für [PRODUKTNAME] sind **Zielbild** und gelten als Annahme, bis die referenzierten Stories umgesetzt und geprüft sind. Jede Zielbild-Bewertung nennt Story-IDs aus `phase-1/stories.csv`; alle IDs sind gegen den Backlog geprüft (370 Stories).

**Feature-Gap-Matrix.** Werte: ja, teilweise, nein, Add-on (kostenpflichtiges Zusatzprodukt oder höherer Tarif), n. v. (nicht verifiziert). Die Werte der Wettbewerber leiten sich aus den Befunden des jeweiligen Kriteriums ab; wo ein Befund eine Funktion nicht erwähnt oder nur als Annahme führt, steht n. v. Abwesenheit eines Belegs ist damit keine Aussage über das Produkt.

**Lückendefinition.** Eine Lücke liegt vor, wenn mindestens 3 Wettbewerber ein Feature mit ja oder Add-on belegen und [PRODUKTNAME] im MVP oder in R2 nur teilweise, nein oder n. v. erreicht. Lücken, die erst R2 schließt, sind als „nur MVP“ markiert.

**Quellenlage.**

- 421 unterschiedliche Quellen-URLs je Produkt, alle mit Abrufdatum 2026-11-14, vollständig im Anhang.
- 56 Seiten waren nicht oder nur als Seitenauszug erreichbar; sie sind je Produkt im Anhang aufgeführt und wurden nicht umgangen.
- 40 von 225 Kriterienbewertungen der Wettbewerber sind n. b., vor allem bei MoodleCloud (11), D2L (6), Canvas, LearnWorlds, Workplace und Open LMS (je 4).
- moodle.org, docs.moodle.org und tracker.moodle.org sind gesperrt. MoodleDocs-Inhalte stammen nur aus Seitenauszügen, Aussagen zum Funktionsumfang des Moodle-Kerns ohne Inventarbeleg sind als Annahme gekennzeichnet.
- Bewertungsportale (G2, Capterra, Software Advice) sind teils nur über Seitenauszüge belegt; Werte können je Snapshot abweichen.
- Preise: Es werden nur Beträge genannt, die in den Datensätzen mit Quelle stehen; Drittquellen sind als solche markiert.

## 2. Kurzprofile

| Kürzel | Produkt | Hersteller | Sitz | Zielmarkt | Lizenz | Hosting |
|---|---|---|---|---|---|---|
| 360L | 360Learning | 360Learning SA | Paris, Frankreich (laut Unternehmensverzeichnissen) | Unternehmen, externe Akademien | proprietär (SaaS) | Microsoft Azure, EU-Plattformen Schweden und Frankreich |
| ABS | Absorb LMS | Absorb Software Inc. | Calgary, Kanada; Eigentümer Private Equity (WCAS) | Corporate Learning, Extended Enterprise | proprietär (SaaS) | AWS, Region wählbar (u. a. Irland) |
| BB | Blackboard Learn Ultra | Blackboard (bis 2026 unter dem Dach von Anthology Inc.) | nicht verifiziert (nach Chapter 11 von Anthology eigenständig seit 27.02.2026) | Hochschulen weltweit | proprietär (SaaS) | AWS und Azure laut Subprozessorliste mit Standort USA; EU-Region für Learn SaaS nicht verifiziert |
| CAN | Canvas LMS | Instructure, Inc. (Instructure Holdings) | Salt Lake City, USA (nicht verifiziert) | Hochschulen, Schulen (K-12), Weiterbildung | Kern AGPLv3, Zusatzprodukte proprietär (Annahme) | AWS, EU-Regionen Irland und Frankfurt (Architekturdokument 2022) |
| D2L | D2L Brightspace | D2L Corporation (D2L Inc.) | Kitchener, Kanada (nicht verifiziert) | Hochschulen, Schulen, Unternehmen | proprietär (SaaS) | AWS kundenstandortabhängig (u. a. Dublin, London) |
| DOC | Docebo | Docebo Inc. | Toronto, Kanada; börsennotiert | Unternehmen, Extended Enterprise | proprietär (SaaS) | AWS, Verarbeitungsort für Enterprise wählbar (u. a. Frankfurt) |
| ILI | ILIAS | ILIAS open source e-Learning e.V. (Trägerverein) | Köln, Deutschland (Trägerverein) | Hochschulen, Schulen, Verwaltung, Unternehmen | GPL (Version nicht aus Primärquelle verifiziert) | Selbstbetrieb oder Dienstleister (z. B. Leifos, Databay) |
| ISP | iSpring LMS | iSpring Solutions, Inc. | Alexandria, USA (nicht verifiziert) | Corporate Learning, Extended Enterprise | proprietär (SaaS) | Irland und Deutschland für EWR-Daten laut Datenschutzerklärung |
| LW | LearnWorlds | LearnWorlds (CY) Ltd | Limassol, Zypern (EU) | Kursverkauf, Akademien, Kundenschulung | proprietär (SaaS) | nicht verifiziert |
| MWP | Moodle Workplace | Moodle Pty Ltd (Moodle HQ) | Perth, Australien (nicht verifiziert) | Unternehmen mit Compliance und Mehrmandantenbetrieb | lizenzierte Erweiterung auf GPL-Basis, Vertrieb nur über Partner | Partner-Rechenzentrum oder On-Premise |
| MC | MoodleCloud | Moodle Pty Ltd (Moodle HQ) | Perth, Australien (nicht verifiziert) | kleine Organisationen bis 750 Nutzer | GPLv3-Basis, gehostetes Paket | Regionen AU, EU (Irland), US laut Drittquelle (nicht verifiziert) |
| OLMS | Open LMS | Open LMS, Teil der Learning Technologies Group (LTG; Kauf von Blackboard 2020, Pressemitteilung Juli 2026); nicht Learning Pool (OP-4.07) | nicht verifiziert | Unternehmen (WORK), Bildung (EDU) | Moodle-Basis plus exklusive Plugins | AWS, gewählte Region |
| OO | OpenOlat | frentix GmbH | Zürich, Schweiz (Sekundärquelle) | Hochschulen, Berufsschulen, Verwaltung, Unternehmen | Apache License 2.0 | eigene Server von frentix in der Schweiz |
| TAL | TalentLMS | Epignosis (Epignosis LLC, Epignosis UK Ltd, F&E-Zentrum Athen) | San Francisco, USA (nicht verifiziert); Entwicklung Athen | KMU, Extended Enterprise, Kursverkauf | proprietär (SaaS) | AWS N. Virginia (USA) laut Subprozessorliste |
| TOT | Totara | Totara Learning Solutions Ltd | nicht verifiziert (Brighton, London oder Wellington) | Unternehmen, öffentlicher Sektor, Extended Enterprise | Core teils GPLv3, Enterprise Extensions proprietär | Partner-Hosting oder Selbstbetrieb |
| MDL | Standard-Moodle 5.3 | Moodle Pty Ltd und Community | Perth, Australien (nicht verifiziert) | alle Bildungssektoren | GPLv3 | Selbstbetrieb oder Dienstleister |
| PN | [PRODUKTNAME] | Learnteq UG | Stuttgart, Deutschland | Hochschulen, Schulen, Unternehmen, Verbände, Bildungsanbieter, öffentliche Hand; DACH zuerst | GPLv3 (unverändertes Moodle plus Eigenentwicklungen) | SaaS DE/EU, White-Label für Partner, Managed und On-Premise |

Kurzbewertung je Produkt (aus den Datensätzen, gekürzt):

- **360Learning:** direktester europäischer Wettbewerber im Unternehmenssegment mit starker UX und Kollaboration; schwächer bei Bildungsstandards, E-Commerce und Offenheit.
- **Absorb LMS:** starker Wettbewerber im Unternehmens- und Extended-Enterprise-Segment mit hoher Automatisierung und Vertriebsfunktionen; proprietär, PE-finanziert, nur Angebotspreise.
- **Blackboard Learn Ultra:** technisch ausgereiftes Hochschul-LMS mit starkem KI-Autoring, aber unsicherer Unternehmenshistorie, US-zentriertem Hosting laut Subprozessorliste und intransparenten Preisen.
- **Canvas LMS:** Starker Hochschul- und Schulwettbewerber mit offenem Kern, aber die differenzierenden Funktionen (KI, Analytics, Kommunikation, Marktplatz) liegen in kostenpflichtigen, proprietären Zusatzprodukten außerhalb des Open-Source-Kerns (Annahme, im Quellcode nicht geprüft).
- **D2L Brightspace:** Der funktional und regulatorisch am besten dokumentierte proprietäre Wettbewerber im Hochschul- und Unternehmensmarkt; Schwächen liegen bei Lizenz (kein Open Source), Preistransparenz und Partner-White-Label.
- **Docebo:** technologisch starker, KI-orientierter Wettbewerber im Unternehmens- und Extended-Enterprise-Segment; proprietär, nur Angebotspreise, Lock-in-Risiko.
- **ILIAS:** stärkster Open-Source-Wettbewerber im deutschen Hochschul- und Behördenumfeld, aber ohne SaaS-Produkt aus einer Hand und mit schwachem White-Label.
- **iSpring LMS:** starker Wettbewerber im Unternehmenssegment mit hoher Release-Frequenz und EU-Hosting, schwach bei Bildungsstandards, E-Commerce, Barrierefreiheitsnachweisen und Offenheit.
- **LearnWorlds:** stärkster Wettbewerber im Segment Bildungsanbieter mit Kursverkauf; schwach bei Hochschulstandards, Compliance-Automatisierung, Barrierefreiheit und Datensouveränität.
- **Moodle Workplace:** funktional der direkteste Vergleich zu [PRODUKTNAME], da gleiche Moodle-Basis; Unterschied liegt im proprietären, partnergebundenen Lizenzmodell.
- **MoodleCloud:** Einstiegsangebot ohne Mandantenfähigkeit und mit eingeschränkter Plugin-Freiheit (laut Wettbewerberangabe, nicht verifiziert); Konkurrenz für [PRODUKTNAME] nur im Kleinstsegment und als Preisanker.
- **Open LMS:** Teil der Learning Technologies Group; technisch naher Wettbewerber mit Moodle-Basis und eigenen Komfortschichten, aber ohne belegte EU- bzw. DACH-Ausrichtung.
- **OpenOlat:** technisch moderner, aktiv weiterentwickelter Open-Source-Wettbewerber mit eingebauter KI und Buchungslogik, aber Hosting nur in der Schweiz, intransparente Preise und keine belegte mobile App.
- **TalentLMS:** einfacher, preislich transparenter Wettbewerber für Unternehmen und Bildungsanbieter mit Kursverkauf; schwach bei EU-Datenhaltung, Hochschul-Standards und Datensouveränität.
- **Totara:** direktester Wettbewerber für Moodle-basierte Unternehmens- und Mandantenangebote, aber mit eingeschränkter Offenheit und intransparenten Partnerpreisen.

## 3. Bewertungsmatrix K01 bis K15

| Kriterium | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | Ø Wettbewerber |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| K01 UX/UI | 4 | 4 | 3 | n. b. | n. b. | 3 | 3 | n. b. | n. b. | 3 | n. b. | n. b. | 3 | n. b. | n. b. | 2 | 4 | 4 | 3,29 (n=7) |
| K02 Kurserstellung/Autoring | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 4 | 4 | n. b. | n. b. | 3 | 4 | 4 | 3 | 3 | 4 | 4 | 3,77 (n=13) |
| K03 Mobile (App/Offline) | 4 | 4 | 3 | 4 | 3 | 4 | 2 | 4 | 4 | 3 | n. b. | 3 | n. b. | 4 | 3 | 3 | 3 | 4 | 3,46 (n=13) |
| K04 Collaboration/Kommunikation | 5 | 3 | 3 | 3 | n. b. | 3 | 3 | 3 | n. b. | n. b. | n. b. | n. b. | 3 | 3 | 4 | 4 | 4 | 4 | 3,30 (n=10) |
| K05 Gamification | 3 | 4 | 2 | 2 | 4 | 4 | 3 | 3 | n. b. | n. b. | n. b. | n. b. | 3 | 4 | 3 | 2 | 2 | 3 | 3,18 (n=11) |
| K06 Analytics/Reporting | 3 | 4 | 3 | 3 | n. b. | 4 | 3 | 3 | 4 | 4 | n. b. | n. b. | n. b. | 3 | 4 | 3 | 3 | 4 | 3,45 (n=11) |
| K07 KI-Funktionen | 4 | 4 | 4 | 4 | 4 | 5 | 2 | 4 | 4 | 2 | n. b. | 3 | 4 | 4 | 3 | 2 | 1 | 3 | 3,64 (n=14) |
| K08 Automatisierung | 4 | 4 | 3 | n. b. | 4 | 4 | 3 | 4 | 3 | 5 | n. b. | 4 | 3 | 4 | 5 | 2 | 4 | 5 | 3,85 (n=13) |
| K09 Integrationen und Standards | 4 | 3 | 4 | n. b. | 4 | 4 | 4 | 2 | 3 | n. b. | 2 | 3 | 4 | 3 | 4 | 4 | 4 | 5 | 3,38 (n=13) |
| K10 Mandantenfähigkeit/White-Label | 4 | 4 | n. b. | 2 | n. b. | 4 | 2 | 3 | 3 | 5 | n. b. | 4 | 4 | 4 | 4 | 2 | 3 | 4 | 3,58 (n=12) |
| K11 E-Commerce | 2 | 4 | n. b. | 3 | n. b. | 4 | 1 | 2 | 5 | 3 | 2 | 3 | 3 | 4 | 2 | 2 | 2 | 3 | 2,92 (n=13) |
| K12 Barrierefreiheit | 3 | 3 | 4 | 4 | 5 | 3 | 3 | 2 | 2 | 3 | n. b. | 3 | 3 | 3 | 4 | 4 | 5 | 5 | 3,21 (n=14) |
| K13 Datenschutz/Hosting | 4 | 3 | 2 | 3 | 4 | 3 | 4 | 3 | 3 | 4 | n. b. | 3 | 4 | 2 | 3 | 4 | 5 | 5 | 3,21 (n=14) |
| K14 Lizenzmodell | 2 | 2 | 2 | 3 | 2 | 2 | 5 | 2 | 2 | 2 | 3 | 3 | 5 | 2 | 3 | 5 | 5 | 5 | 2,67 (n=15) |
| K15 Preismodell | 3 | 2 | 2 | n. b. | n. b. | 2 | 3 | 3 | n. b. | 2 | 4 | 2 | 2 | 4 | 2 | 3 | 4 | 4 | 2,58 (n=12) |
| **Ø Produkt** | 3,53 | 3,47 | 3,00 | 3,09 | 3,78 | 3,53 | 3,00 | 3,00 | 3,36 | 3,27 | 2,75 | 3,09 | 3,46 | 3,43 | 3,36 | 3,00 | 3,53 | 4,13 | |

Lesart: Ø Produkt ist der Mittelwert über die bewerteten Kriterien; Produkte mit vielen n. b. (MoodleCloud mit 4 bewerteten Kriterien) sind nur eingeschränkt vergleichbar. PN-Werte sind Zielbild.

**Auffälligkeiten (Bewertung).**

- Höchste Wettbewerber-Mittelwerte: K08 (3,85), K02 (3,77), K07 (3,64); niedrigste: K11 (2,92), K14 (2,67), K15 (2,58).
- Standard-Moodle 5.3 liegt unter dem Wettbewerbsmittel bei K01, K02, K03, K05, K06, K07, K08, K10, K11 und darüber bei K04, K09, K12, K13, K14, K15. Die Schwächen liegen in Bedienung, Automatisierung, White-Label und Komfortfunktionen, die Stärken in Offenheit, Standards, Barrierefreiheit und Kommunikation.
- [PRODUKTNAME] MVP (Zielbild) liegt unter dem Wettbewerbsmittel bei K03, K05, K06, K07, K10, K11 und darüber bei K01, K02, K04, K08, K09, K12, K13, K14, K15. K07 ist im MVP bewusst 1 (ADR-0003).
- [PRODUKTNAME] R2 (Zielbild) liegt nur noch bei K05, K07 unter dem Wettbewerbsmittel; K07 erreicht über das KI-Paket 3.
- K11 E-Commerce und K05 Gamification bleiben auch in R2 unter dem Niveau der Spezialisten (LearnWorlds, Absorb, Docebo, TalentLMS); das ist für K05 eine didaktische Entscheidung (ADR-0007), für K11 eine Priorisierung.

### Begründung Standard-Moodle 5.3 und [PRODUKTNAME]

| Kriterium | MDL | PN-MVP | PN-R2 | Begründung Moodle 5.3 | Begründung MVP | Begründung R2 |
|---|---|---|---|---|---|---|
| K01 UX/UI | 2 | 4 | 4 | Moodle: Oberfläche gilt als veraltet, Benutzerfreundlichkeit ist der schwächste Teilwert (Phase 3, PP-04, PP-16, PP-30). Farbmodi nur in 5.3 (Phase 2). | MVP: Dashboard und Navigation neu (US-E02-001, US-E02-003, US-E02-004, US-E02-012), Kursseite (US-E03-001, US-E03-009), Design-System und Farbmodi (US-E12-001, US-E12-003), Builder (US-E13-001), Einführung (US-E01-005). Messung per SUS (US-E29-014). | R2: Rollen-Dashboards (US-E02-008, US-E13-004), globale Suche (US-E02-005), Fokusmodus (US-E03-004). Annahme: Zielwert erst nach SUS-Messung belegbar (OP-3.04). |
| K02 Kurserstellung/Autoring | 3 | 4 | 4 | Moodle: H5P-Inhaltsspeicher, Book, Lesson, 16 Kern-Fragetypen (Kerninventar 5.3.1); Kurserstellung gilt als aufwendig (PP-07). | MVP: Kurs aus Vorlage (US-E05-001, US-E05-002), Inline-Bearbeitung (US-E05-003, US-E05-004, US-E05-005), A11y-Prüfung beim Schreiben (US-E05-006), H5P (US-E05-010), Rubrics und Notenschema (US-E06-003, US-E06-015). | R2: didaktische Bausteine (US-E05-007), Qualitätscheckliste (US-E05-013), MINT-Profil (US-E05-014), QTI (US-E06-011). Integrierte Kursgenerierung nur im KI-Paket (US-E27-001). |
| K03 Mobile (App/Offline) | 3 | 3 | 4 | Moodle: offizielle Moodle App (Apache 2.0) mit Download einzelner Inhalte, ganze Kurse planabhängig (https://github.com/moodlehq/moodleapp, https://docs.moodle.org/503/en/Moodle_app_plans, Seitenauszug, 2026-11-14); App gilt als unzuverlässig (PP-06). | MVP: responsiv (US-E04-001, US-E04-002), App-Branding (US-E04-003), Offline-Download (US-E04-005), Kernfunktionen in der App (US-E04-011). | R2: Offline bearbeiten (US-E04-006), Push mit Datenfluss (US-E04-007), PWA (US-E04-008), eigene Plugins in der App (US-E04-004). Eigene native App je Mandant bewusst nicht (US-E04-010). |
| K04 Collaboration/Kommunikation | 4 | 4 | 4 | Moodle: Forum, Wiki, Glossar, Datenbank, Workshop, BigBlueButton, Mitteilungen, Matrix-Kommunikation im Kern (Kerninventar 5.3.1). Nutzung findet trotzdem oft außerhalb statt (PP-11). | MVP: BigBlueButton mit EU-Server (US-E09-001, US-E09-002), moderne Foren (US-E09-006), Ankündigungen (US-E09-005), Anwesenheit (US-E09-007), Kalender-Abo (US-E09-003). | R2: Direktnachrichten mit Erreichbarkeitszeiten (US-E09-008), Gruppenbereich (US-E09-009), Sprechstunden (US-E09-010), Nextcloud/Collabora (US-E17-009). Online-Status bewusst nicht (US-E09-011). |
| K05 Gamification | 2 | 2 | 3 | Moodle: Badges und Abschlussverfolgung im Kern, keine Punkte, Level oder Ranglisten (Kerninventar 5.3.1). | MVP: Badges automatisch (US-E08-001), Zertifikat mit Prüfcode (US-E08-002, US-E08-003), persönlicher Fortschritt statt Vergleich (US-E08-005). Bewusst zurückhaltend (ADR-0007, US-E08-011). | R2: Open Badges 3.0 (US-E08-004), Punkte und Level freiwillig (US-E08-006), Teilen (US-E08-009), Abschluss würdigen (US-E08-010). |
| K06 Analytics/Reporting | 3 | 3 | 4 | Moodle: Report Builder im Kern, siteweites Reporting gilt als schwach (PP-14). Prognosemodelle im Kern (tool_analytics). | MVP: Berichtsvorlagen (US-E10-001), Kursfortschritt (US-E10-002), Aggregation mit Mindestgruppengröße (US-E10-004), offener Export und API (US-E10-005), geplanter Versand (US-E10-006), barrierefreie Diagramme (US-E10-008), xAPI an LRS (US-E28-007). | R2: Programmstatus (US-E10-007), Kompetenzauswertung je Organisationseinheit (US-E10-009), LRS-Konfiguration (US-E17-004). |
| K07 KI-Funktionen | 2 | 1 | 3 | Moodle: KI-Subsystem mit 7 Providern (u. a. Ollama) und Placements Course Assist und Editor, standardmäßig aus (Kerninventar 5.3.1; https://eledia.de/en/ki-moodle-was-das-lms-mitbringt/, 2026-11-14). | MVP: bewusst ohne KI (ADR-0003); Kern-KI gesperrt (US-E19-014, ADR-0006); neutrale Erweiterungspunkte (US-E28-001, US-E28-008, US-E28-009). | R2 (nur KI-Paket): Aktivierung und Governance (US-E26-001 bis US-E26-011), Gliederungsentwurf (US-E27-001), Quizfragen (US-E27-002), Alternativtexte (US-E27-003), Zusammenfassung (US-E27-005). |
| K08 Automatisierung | 2 | 4 | 5 | Moodle: Zugangsvoraussetzungen, Kohorten-Einschreibung, Lernpläne; keine Regel-Engine, keine Rezertifizierung im LMS-Kern (Workplace-Funktionen Dynamic Rules und Certifications sind lizenziert). | MVP: regelbasierte Zuweisung (US-E11-001), Fristen (US-E11-002), Rezertifizierung (US-E11-003), Erinnerungen und Eskalation (US-E11-004, US-E11-005), Compliance-Matrix (US-E11-008), Lernpfad-Assistent (US-E07-004). | R2: Programme (US-E07-005), Zertifizierung mit Gültigkeit (US-E07-010), Ausnahmen (US-E11-009), externe Nachweise (US-E11-010), adaptive Pfade (US-E07-008). |
| K09 Integrationen und Standards | 4 | 4 | 5 | Moodle: LTI 1.3 mit Diensten, SCORM, H5P, OAuth2/OIDC, Shibboleth, LDAP, Web Services im Kern (Kerninventar 5.3.1); kein QTI, kein cmi5, kein OneRoster. | MVP: LTI 1.3 (US-E17-001), SCORM (US-E17-002), H5P (US-E17-003), SAML2 und OIDC (US-E16-001, US-E16-002), LDAP (US-E16-003), xAPI an LRS (US-E28-007), dokumentierte Web Services (US-E17-011). | R2: QTI (US-E17-006), OneRoster (US-E17-007), Open Badges 3.0 (US-E08-004), LRS-Monitoring (US-E17-004), Nextcloud (US-E17-009). cmi5 und SCIM erst R3 (US-E17-005, US-E16-010). |
| K10 Mandantenfähigkeit/White-Label | 2 | 3 | 4 | Moodle: Theme-Einstellungen für Logo und Farben, kein Mandantenmodell im LMS (PP-22, PP-29, beide in Phase 3 herabgestuft). | MVP: Logo, Farben, lokale Schriften (US-E15-001, US-E15-002), Login-Branding (US-E15-004), E-Mail-Vorlagen (US-E15-005), Terminologie (US-E15-006), eigene Domain (US-E21-005), Instanzisolation (US-E19-008), Partnerzuordnung (US-E24-001). | R2: Partner-Branding ohne Anbieterkennung (US-E15-007), Unterbranding je Kategorie (US-E15-011), Partner-Portal und Instanz unter Partnermarke (US-E24-002, US-E24-003, US-E24-005). |
| K11 E-Commerce | 2 | 2 | 3 | Moodle: Zahlungs-Subsystem mit enrol_fee und PayPal im Kern (Kerninventar 5.3.1), kein Shop. | MVP: Kern-Zahlungseinschreibung, keine eigene Shop-Story im MVP (Annahme: Kernfunktion konfiguriert). | R2: EU-Zahlungsanbieter (US-E16-007), Rechnungen, Gutscheine, Steuersätze (US-E16-008), Warteliste (US-E16-009). |
| K12 Barrierefreiheit | 4 | 5 | 5 | Moodle: Konformitätserklärung nach WCAG 2.2 AA vom Oktober 2025 mit externem Audit (https://docs.moodle.org/503/en/VPAT, Seitenauszug, 2026-11-14); Barrieren in Autorenwerkzeugen bleiben (PP-25, PP-32). | MVP (Zielbild): WCAG 2.2 AA im Theme (US-E18-001 bis US-E18-004), generierbare Erklärung (US-E18-005), A11y-Tests je Plugin in CI (US-E18-010), Builder erzwingt Barrierefreiheit (US-E13-009, US-E13-011), Nachweis je Release (US-E25-005). | R2: Prüfung von Kursinhalten (US-E18-009), erhöhter Kontrast (US-E12-013). Annahme: Bewertung 5 setzt externen Bericht voraus (siehe Lücke L-F94). |
| K13 Datenschutz/Hosting | 4 | 5 | 5 | Moodle: Selbstbetrieb gibt volle Datenhoheit; tool_dataprivacy und tool_policy im Kern (Kerninventar 5.3.1). AVV und Hosting hängen vom Betreiber ab. | MVP: Instanzisolation (US-E19-008), AVV, TOM und Subprozessorliste im Portal (US-E19-009), keine CDNs und Tracker (US-E19-007), BBB in der EU (US-E09-002), Freigabe personenbezogener Auswertungen (US-E19-015), Lernanalytics aus (US-E10-011). | R2: Wahl des Rechenzentrumsstandorts DE/EU (US-E21-008), Betriebsnachweise (US-E25-009), Pentest (US-E19-011). Annahme: Hosting-Anbieter ohne US-Konzernbezug, Entscheidung Phase 5. |
| K14 Lizenzmodell | 5 | 5 | 5 | Moodle: GPLv3, vollständige Kontrolle über Code und Daten, Kurs-Backups im offenen Format. | MVP: Vollexport per Self-Service (US-E20-001), Massenexport (US-E20-002), offene Formate (US-E20-003), getesteter Exit (US-E20-005), Löschprotokoll (US-E20-008), öffentliche Repositories (US-E29-004), REUSE (US-E29-001). | R2: Selbsthosting mit offiziellen Artefakten (US-E20-006), Migration in die SaaS (US-E20-007). |
| K15 Preismodell | 3 | 4 | 4 | Moodle: lizenzkostenfrei, aber hohe Gesamtkosten für Betrieb und Personal (PP-20). | MVP: Self-Service-Bestellung (US-E21-001), Testphase ohne Zahlungsdaten (US-E21-002), Pakete über Feature-Flags (US-E22-001), Limits mit Warnstufen (US-E22-002), E-Rechnung (US-E22-006). Annahme: öffentliche Paketpreise, Höhe offen (Entscheidung Auftraggeber). | R2: Zusatzkontingente (US-E22-010), KI-Paket separat (US-E22-009), Endkundenpreise der Partner (US-E24-006). |

## 4. Feature-Gap-Matrix

111 Features in 15 Gruppen. Spalten: 360L = 360Learning, ABS = Absorb LMS, BB = Blackboard Learn Ultra, CAN = Canvas LMS, D2L = D2L Brightspace, DOC = Docebo, ILI = ILIAS, ISP = iSpring LMS, LW = LearnWorlds, MWP = Moodle Workplace, MC = MoodleCloud, OLMS = Open LMS, OO = OpenOlat, TAL = TalentLMS, TOT = Totara, MDL = Standard-Moodle 5.3, PN-MVP = [PRODUKTNAME] MVP, PN-R2 = [PRODUKTNAME] R2.

### K01 UX/UI

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F01 | Lernkatalog mit Filtern und Selbstbuchung | n. v. | n. v. | n. v. | Add-on | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | ja | n. v. | n. v. | teilweise | teilweise | teilweise | US-E02-005, US-E16-005 |
| F02 | Hell- und Dunkelmodus | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | ja | ja | US-E12-003 |
| F03 | Responsive Oberfläche für Smartphones | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | US-E04-001, US-E04-002 |
| F04 | Rollenbasierte Dashboards | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | teilweise | ja | US-E02-001, US-E02-006, US-E02-008, US-E13-004 |
| F05 | Einführungstour und kontextuelle Hilfe | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | ja | ja | US-E01-005, US-E14-015 |
| F06 | Visueller Seitenbaukasten für Start- und Landingpages | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | ja | ja | US-E13-001, US-E13-002, US-E13-003 |

Hinweise: F01: MDL: Kurssuche und Kategorien, kein Katalog (Annahme). · F02: MDL: Farbmodi nur in 5.3 (Phase 2, R-VK-03). · F03: MDL: Theme Boost responsiv (Annahme). · F04: MDL: ein Dashboard mit Blöcken. · F05: MDL: tool_usertours im Kerninventar. · F06: LW: Seitenbaukasten nur als Annahme im Datensatz.

### K02 Kurserstellung/Autoring

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F07 | Integriertes Werkzeug für interaktive Inhalte | ja | ja | n. v. | teilweise | ja | ja | ja | Add-on | ja | n. v. | n. v. | n. v. | ja | ja | teilweise | ja | ja | ja | US-E05-010, US-E17-003 |
| F08 | Kurs aus Vorlage und Vorlagenbibliothek | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | ja | ja | US-E05-001, US-E05-002 |
| F09 | Import von Office-Dokumenten in Kursinhalte (ohne KI) | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | n. v. | teilweise | teilweise | teilweise | keine |
| F10 | Kollaboratives Co-Autoring mit Freigabeschritt | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | teilweise | teilweise | US-E05-013 |
| F11 | Fragenbank mit vielen Fragetypen | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | n. v. | n. v. | ja | ja | ja | US-E06-005 |
| F12 | Bewertungsraster (Rubrics) | n. v. | n. v. | ja | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | US-E06-003 |
| F13 | Anonyme Bewertung | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | US-E06-008 |
| F14 | Barrierefreiheitsprüfung beim Erstellen | n. v. | n. v. | Add-on | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | US-E05-006, US-E18-009 |
| F15 | Kursversionierung | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | nein | keine |

Hinweise: F07: MDL: H5P-Inhaltsspeicher, Book, Lesson (Kerninventar). · F08: MDL: nur Import oder Wiederherstellung von Kursen. · F09: MDL: Book-HTML-Import (Kerninventar). Kein eigener Story-Bezug. · F10: MDL: mehrere Lehrende je Kurs, kein Freigabeschritt. 360L: Co-Autoring belegt, Freigabeschritt nicht belegt. · F11: MDL: 16 Kern-Fragetypen (ohne die Hilfstypen description und missingtype) inkl. berechneter, Drag-and-drop- und Lückentextfragen (Kerninventar). BB: nur KI-Erzeugung von Testfragen belegt, Fragenbank und Typenvielfalt nicht. OO: Fragenpool belegt, Typenvielfalt nicht. · F12: MDL: Bewertungsraster in Aufgabe und Workshop (Kerninventar). · F13: MDL: anonyme Bewertung in der Aufgabe (Annahme). · F14: MDL: Brickfield und Tiny Accessibility Checker (Kerninventar). · F15: Kein Story-Bezug; nur 1 Wettbewerber belegt.

### K03 Mobile (App/Offline)

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F16 | Native App für iOS und Android | ja | ja | ja | ja | ja | ja | teilweise | ja | ja | ja | n. v. | n. v. | n. v. | ja | ja | ja | ja | ja | US-E04-011, US-E04-003 |
| F17 | Offline-Nutzung von Kursinhalten | ja | ja | teilweise | teilweise | teilweise | ja | teilweise | ja | teilweise | teilweise | n. v. | n. v. | n. v. | ja | n. v. | teilweise | teilweise | ja | US-E04-005, US-E04-006 |
| F18 | Offline-Fortschritt mit Synchronisation | ja | ja | nein | nein | nein | ja | n. v. | ja | nein | n. v. | n. v. | n. v. | n. v. | ja | n. v. | teilweise | teilweise | ja | US-E04-006 |
| F19 | Gebrandete App mit eigenem Store-Eintrag | Add-on | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | Add-on | ja | Add-on | n. v. | n. v. | n. v. | n. v. | n. v. | Add-on | teilweise | teilweise | US-E04-003 |
| F20 | Push-Benachrichtigungen mit dokumentiertem Datenfluss | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | nein | ja | US-E04-007 |

Hinweise: F16: MDL: offizielle Moodle App. · F17: MDL: Download einzelner Inhalte, ganze Kurse planabhängig. · F18: MDL: Zugangsregel offlineattempts im Kerninventar. · F19: MDL: Branded Moodle App gegen Aufpreis (Datensatz Workplace K03). DOC: gebrandete App nur laut Drittquelle, nicht vom Hersteller verifiziert. · F20: MDL: Push über die Moodle App (Annahme).

### K04 Collaboration/Kommunikation

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F21 | Foren und Diskussionen | n. v. | n. v. | ja | n. v. | n. v. | Add-on | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | ja | US-E09-006 |
| F22 | Integrierte, selbst hostbare Webkonferenz | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | ja | ja | ja | US-E09-001, US-E09-002 |
| F23 | Anbindung Zoom oder Microsoft Teams | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | nein | nein | teilweise | US-E17-010 |
| F24 | Feedback-Kreislauf Lernende an Autoren | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | teilweise | teilweise | US-E06-013 |
| F25 | Gruppenbereiche für Projektarbeit | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | teilweise | teilweise | ja | US-E09-009 |
| F26 | Präsenzschulung, Terminbuchung und Anwesenheit | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | ja | n. v. | n. v. | ja | ja | n. v. | teilweise | teilweise | ja | US-E09-007, US-E09-010 |
| F27 | Mentoring zwischen Personen | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | nein | keine |
| F28 | Direktnachrichten | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | US-E09-008 |

Hinweise: F21: MDL: mod_forum. LW: Community-Bereich belegt, Foren nicht verifiziert. · F22: MDL: mod_bigbluebuttonbn. · F23: MDL: nur über Drittplugins (Phase 2: D). · F24: MDL: Feedback-Aktivität, Kommentare. · F25: MDL: Gruppen, Wiki, Datenbank. DOC: Gruppenarbeit laut Datensatz nicht verifiziert. · F26: MDL: Anwesenheit nur per Plugin. · F27: Nur 1 Wettbewerber belegt. · F28: MDL: Mitteilungen im Kern.

### K05 Gamification

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F29 | Badges automatisch nach Kriterien | ja | ja | teilweise | Add-on | ja | ja | ja | ja | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | ja | ja | ja | US-E08-001 |
| F30 | Open Badges portabel (Backpack, Verifikation) | n. v. | n. v. | teilweise | Add-on | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | ja | ja | ja | ja | US-E08-004, US-E08-009 |
| F31 | Punkte und Level | n. v. | ja | n. v. | n. v. | n. v. | ja | n. v. | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | ja | teilweise | nein | nein | ja | US-E08-006 |
| F32 | Ranglisten | ja | ja | n. v. | n. v. | ja | ja | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | nein | nein | nein | US-E08-005, US-E08-007 |
| F33 | Prämien oder Belohnungsshop | n. v. | ja | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | nein | nein | nein | US-E08-011 |
| F34 | Zertifikate mit Prüfcode und Gültigkeit | ja | n. v. | nein | n. v. | ja | n. v. | n. v. | ja | n. v. | ja | n. v. | n. v. | teilweise | ja | ja | nein | ja | ja | US-E08-002, US-E11-007, US-E07-010 |
| F35 | Zeitlich begrenzte Wettbewerbe | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | nein | keine |

Hinweise: F29: MDL: core_badges. · F30: MDL: Badges teilen über Backpack (Phase 2, core_badges A). · F31: PN-R2: block_xp (Phase 2: B), freiwillig. · F32: PN: pseudonyme Opt-in-Rangliste erst R3. · F33: Won't-Story. · F34: MDL: kein Zertifikatsmodul im Kern. OO: Zertifikate belegt, Prüfcode und Gültigkeit nicht. · F35: Nur 2 Wettbewerber belegt. 360L: Challenge-Modus ist kein belegter zeitlich begrenzter Wettbewerb.

### K06 Analytics/Reporting

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F36 | Berichtsgenerator mit eigenen Berichten | ja | ja | n. v. | n. v. | n. v. | ja | n. v. | teilweise | ja | ja | n. v. | n. v. | n. v. | ja | ja | ja | ja | ja | US-E10-001 |
| F37 | Geplanter Berichtsversand | ja | ja | n. v. | n. v. | n. v. | ja | n. v. | ja | ja | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | ja | ja | US-E10-006 |
| F38 | Dashboards und Visualisierung | teilweise | ja | Add-on | Add-on | n. v. | ja | teilweise | n. v. | ja | ja | n. v. | n. v. | n. v. | teilweise | ja | teilweise | teilweise | ja | US-E10-008, US-E10-007, US-E10-009 |
| F39 | Anbindung an BI-Werkzeuge | n. v. | ja | n. v. | n. v. | n. v. | Add-on | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | ja | ja | US-E10-005 |
| F40 | xAPI-Statements an externes LRS | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | nein | ja | ja | US-E28-007, US-E17-004 |
| F41 | Team-Sicht für Führungskräfte | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | nein | ja | ja | US-E10-003, US-E11-006 |
| F42 | Prognosemodelle zu Lernenden | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | nein | nein | US-E10-011, US-E10-012 |
| F43 | Aggregation mit Mindestgruppengröße | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | ja | ja | US-E10-004 |
| F44 | Transparenz für Lernende über sichtbare Lerndaten | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | ja | ja | US-E10-013 |
| F45 | Revisionssichere Nachweise und Stichtagsberichte | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | teilweise | ja | ja | US-E25-002, US-E25-006 |

Hinweise: F36: MDL: Report Builder. · F37: MDL: Zeitpläne im Report Builder (Annahme). · F38: MDL: Diagramme begrenzt. · F39: MDL: CSV-Export, Web Services. · F40: PN: logstore_xapi mit Pseudonymisierung (Phase 2). · F41: PN: ab Werk aus, Freigabe nach ADR-0007. · F42: MDL: tool_analytics; PN bewusst aus (ADR-0008). · F43: Kein Wettbewerber belegt. · F44: MDL: Datenauskunft über tool_dataprivacy. · F45: MDL: Logs, keine Stichtagsberichte.

### K07 KI-Funktionen

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F46 | KI-Kurserstellung aus Prompt oder Dokument | ja | ja | ja | n. v. | ja | ja | n. v. | ja | ja | n. v. | n. v. | teilweise | n. v. | ja | teilweise | nein | nein | teilweise | US-E27-001 |
| F47 | KI-Fragengenerierung | n. v. | ja | ja | ja | ja | ja | n. v. | ja | ja | n. v. | n. v. | n. v. | ja | ja | ja | nein | nein | ja | US-E27-002 |
| F48 | KI-Lernbegleiter für Lernende | ja | ja | teilweise | n. v. | ja | ja | Add-on | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | n. v. | n. v. | teilweise | nein | teilweise | US-E27-005, US-E27-006 |
| F49 | KI-Übersetzung von Kursinhalten | ja | n. v. | n. v. | ja | ja | ja | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | nein | nein | nein | keine |
| F50 | KI-Sprachausgabe, KI-Video oder Avatar | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | nein | nein | nein | keine |
| F51 | KI-Unterstützung beim Bewerten und Feedback | n. v. | n. v. | n. v. | Add-on | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | nein | nein | nein | US-E27-008, US-E27-009 |
| F52 | KI-Assistent für die Administration | n. v. | ja | n. v. | Add-on | teilweise | ja | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | nein | keine |
| F53 | KI-Alternativtexte und Barrierefreiheitskorrektur | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | ja | US-E27-003 |
| F54 | Wahl des KI-Anbieters inkl. selbst gehosteter Modelle | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | n. v. | n. v. | teilweise | n. v. | n. v. | n. v. | n. v. | teilweise | ja | nein | ja | US-E26-003 |
| F55 | KI-Nutzungsprotokoll mit Kosten | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | nein | ja | US-E26-005, US-E26-006 |
| F56 | KI standardmäßig aus und getrennt buchbar | n. v. | n. v. | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | US-E19-014, US-E26-001, US-E22-009 |

Hinweise: F46: Nur KI-Paket. · F47: Nur KI-Paket. · F48: MDL: Course Assist (Zusammenfassen, Erklären). BB: AI Conversation als Lernaktivität; laut Hersteller keine studierendenseitigen KI-Assistenten. · F49: Keine Story vorhanden. · F50: Keine Story vorhanden. · F51: Automatische Benotung ist Won't. · F52: Keine Story vorhanden. 360L: Action Mode laut Datensatz Roadmap, Status nicht verifiziert. · F53: Nur KI-Paket. · F54: MDL: 7 Provider inkl. Ollama (Kerninventar). MWP: anbieterneutrales KI-Subsystem belegt, selbst gehostete Modelle im Datensatz nicht. · F55: Nur KI-Paket. · F56: MDL: KI-Subsystem standardmäßig deaktiviert (Datensatz Workplace K07). MWP: KI-Subsystem standardmäßig deaktiviert, nicht getrennt buchbar.

### K08 Automatisierung

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F57 | Regelbasierte Zuweisung nach Rolle und Abteilung | ja | ja | n. v. | n. v. | teilweise | ja | n. v. | ja | teilweise | ja | n. v. | ja | teilweise | ja | ja | teilweise | ja | ja | US-E11-001 |
| F58 | Fristen, Wiederholungszyklen, Rezertifizierung | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | ja | n. v. | n. v. | n. v. | ja | ja | nein | ja | ja | US-E11-002, US-E11-003, US-E07-010 |
| F59 | Erinnerungen und Eskalation an Führungskraft | n. v. | teilweise | n. v. | n. v. | teilweise | n. v. | n. v. | teilweise | n. v. | teilweise | n. v. | n. v. | n. v. | teilweise | ja | nein | ja | ja | US-E11-004, US-E11-005 |
| F60 | Programme und Lernpfade über mehrere Kurse | ja | n. v. | n. v. | n. v. | n. v. | ja | n. v. | ja | n. v. | ja | n. v. | ja | ja | n. v. | ja | teilweise | teilweise | ja | US-E07-003, US-E07-004, US-E07-005 |
| F61 | Verzweigte Lernwege nach Leistung | n. v. | n. v. | ja | n. v. | ja | n. v. | ja | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | ja | ja | ja | US-E03-007, US-E07-004, US-E07-008 |
| F62 | Workflow-Anbindung über Webhooks oder iPaaS | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | teilweise | teilweise | US-E28-002, US-E17-011 |
| F63 | HR-Import und Synchronisation der Nutzerquelle | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | n. v. | ja | n. v. | teilweise | ja | teilweise | ja | ja | US-E16-003, US-E16-014 |
| F64 | Befreiungen und externe Nachweise | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | ja | US-E11-009, US-E11-010 |

Hinweise: F57: MDL: Kohorten- und Meta-Einschreibung. · F58: MDL: nicht im LMS-Kern. · F59: MDL: nicht im LMS-Kern. · F60: MDL: Lernpläne (tool_lp). · F61: MDL: Voraussetzungen, Lektion. · F62: Nur 2 Wettbewerber belegt. ABS: automatisierte Workflows belegt, Webhooks oder iPaaS nicht. · F63: MDL: LDAP, CSV, externe Datenbank. · F64: Kein Wettbewerber belegt.

### K09 Integrationen und Standards

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F65 | LTI 1.3 (Advantage) | teilweise | teilweise | ja | n. v. | ja | teilweise | teilweise | n. v. | teilweise | n. v. | n. v. | n. v. | ja | teilweise | teilweise | ja | ja | ja | US-E17-001 |
| F66 | SCORM 1.2 und 2004 vollständig | ja | ja | ja | n. v. | teilweise | ja | ja | teilweise | teilweise | n. v. | n. v. | n. v. | teilweise | teilweise | ja | teilweise | teilweise | teilweise | US-E17-002, US-E03-006 |
| F67 | cmi5 | ja | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | nein | nein | nein | US-E17-005 |
| F68 | xAPI | ja | ja | ja | n. v. | teilweise | ja | teilweise | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | teilweise | ja | ja | US-E28-007, US-E17-004 |
| F69 | H5P nativ | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | ja | ja | ja | US-E17-003 |
| F70 | QTI-Import und -Export | n. v. | n. v. | teilweise | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | ja | US-E17-006, US-E06-011 |
| F71 | OneRoster | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | ja | US-E17-007 |
| F72 | SAML 2.0 | ja | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | teilweise | ja | n. v. | n. v. | ja | ja | ja | teilweise | ja | ja | US-E16-001 |
| F73 | OpenID Connect | ja | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | n. v. | n. v. | n. v. | n. v. | ja | ja | teilweise | ja | ja | ja | US-E16-002 |
| F74 | SCIM-Provisionierung | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | nein | US-E16-010 |
| F75 | Dokumentierte REST-API | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | n. v. | n. v. | n. v. | ja | teilweise | n. v. | ja | ja | ja | US-E17-011, US-E28-003 |
| F76 | Online-Bearbeitung von Office-Dateien (WOPI, Collabora) | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | ja | US-E17-009 |

Hinweise: F65: MDL: mod_lti mit Diensten (Kerninventar). CAN: LTI nur in nicht verifiziertem Befund (K09 n. b.). · F66: MDL: SCORM 2004 nicht vollständig (Annahme, docs.moodle.org gesperrt). · F67: PN: erst R3. ABS: cmi5 nur laut Drittquelle, nicht vom Hersteller bestätigt. · F68: MDL: xAPI intern für H5P. · F69: MDL: mod_h5pactivity. · F70: MDL: kein QTI im Kern. · F71: Nur D2L belegt. · F72: MDL: Shibboleth im Kern, auth_saml2 als Plugin. · F73: MDL: auth_oauth2. · F74: PN: erst R3. · F75: MDL: Web Services. · F76: Nur ILIAS belegt.

### K10 Mandantenfähigkeit/White-Label

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F77 | Mehrere Mandanten oder Portale in einer Instanz | ja | ja | n. v. | n. v. | n. v. | ja | n. v. | teilweise | n. v. | ja | n. v. | ja | ja | ja | ja | nein | nein | teilweise | US-E19-008, US-E15-011 |
| F78 | Eigene Domain | ja | n. v. | n. v. | n. v. | n. v. | ja | n. v. | ja | ja | n. v. | n. v. | n. v. | n. v. | ja | n. v. | ja | ja | ja | US-E21-005 |
| F79 | Herstellerkennung entfernbar (White-Label) | n. v. | nein | n. v. | n. v. | n. v. | n. v. | n. v. | Add-on | teilweise | n. v. | n. v. | n. v. | n. v. | ja | n. v. | ja | teilweise | ja | US-E15-007, US-E24-003 |
| F80 | Partnerprogramm mit Partnerportal und Abrechnung | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | n. v. | n. v. | n. v. | n. v. | teilweise | nein | teilweise | ja | US-E24-001, US-E24-002, US-E24-004 |
| F81 | Branding je Untereinheit | ja | ja | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | teilweise | n. v. | n. v. | n. v. | ja | n. v. | nein | nein | ja | US-E15-011 |
| F82 | Gebrandete E-Mail-Vorlagen | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | ja | ja | US-E15-005 |
| F83 | Mehrsprachige Oberfläche und Inhalte | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | ja | ja | ja | US-E15-008 |

Hinweise: F77: PN: Isolation je Instanz. · F78: MDL: Selbstbetrieb. · F79: MDL: Selbstbetrieb (Annahme). · F80: MWP und TOT: Partnervertrieb ohne belegtes Partnerportal. · F81: MDL: Kategorie-Themes (Annahme). · F82: MDL: Sprachanpassung der Texte. · F83: MDL: Sprachpakete; PN: filter_multilang2.

### K11 E-Commerce

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F84 | Kursverkauf mit Online-Zahlung | teilweise | ja | n. v. | Add-on | n. v. | Add-on | nein | teilweise | ja | ja | teilweise | Add-on | teilweise | ja | Add-on | teilweise | teilweise | ja | US-E16-007 |
| F85 | Rechnungen, Gutscheine, Steuersätze | n. v. | teilweise | n. v. | n. v. | n. v. | teilweise | n. v. | n. v. | teilweise | n. v. | n. v. | n. v. | teilweise | n. v. | n. v. | nein | nein | ja | US-E16-008 |
| F86 | Abonnements | n. v. | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | ja | n. v. | nein | nein | nein | keine |
| F87 | EU-Zahlungsverfahren (SEPA, lokale Anbieter) | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | n. v. | n. v. | teilweise | n. v. | n. v. | n. v. | n. v. | teilweise | n. v. | nein | nein | ja | US-E16-007 |
| F88 | Verkaufsanalytik mit Umsatz und Provisionen | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | nein | keine |

Hinweise: F84: MDL: enrol_fee mit PayPal. · F85: Nur 2 Wettbewerber vollständig belegt. DOC: Steuerberechnung über Stripe Tax belegt, Rechnungen und Gutscheine nicht. LW: Steuerbehandlung belegt, Rechnungen und Gutscheine nicht. · F86: Nur 2 Wettbewerber belegt. · F87: Kein Wettbewerber vollständig belegt. · F88: Nur LearnWorlds belegt.

### K12 Barrierefreiheit

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F89 | Aktueller Konformitätsbericht (ACR/VPAT) öffentlich | nein | teilweise | ja | teilweise | ja | ja | teilweise | nein | nein | n. v. | n. v. | ja | n. v. | ja | ja | ja | ja | ja | US-E25-005, US-E18-005 |
| F90 | WCAG 2.2 AA ohne Teilkonformität erklärt | teilweise | teilweise | teilweise | teilweise | n. v. | teilweise | n. v. | teilweise | teilweise | n. v. | n. v. | teilweise | teilweise | teilweise | teilweise | ja | ja | ja | US-E18-001 |
| F91 | EN 301 549 im Konformitätsbericht | n. v. | ja | ja | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | teilweise | US-E25-005 |
| F92 | Regelmäßige externe Prüfung je Release | n. v. | teilweise | teilweise | n. v. | ja | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | teilweise | teilweise | teilweise | teilweise | US-E25-005 |
| F93 | Barrierefreiheitserklärung generierbar | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | ja | ja | US-E18-005 |
| F94 | Barrierefreiheitstests je Erweiterung in CI | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | US-E18-010 |

Hinweise: F89: MDL: Konformitätserklärung WCAG 2.2 AA, 10/2025. · F90: PN: Zielbild, Nachweis offen. ILI: formale WCAG-Konformitätsstufe nicht verifiziert. D2L: ACR deckt WCAG 2.2 ab, kriterienweise Ergebnisse nicht geprüft. · F91: PN: BITV 2.0 und BFSG genannt, EN 301 549 nicht ausdrücklich. · F92: MDL: externes Audit 2025. BB: externe Audits 2022 und 2025 belegt, nicht je Release. TOT: ACR je Release belegt, externe Prüfung nicht (Hersteller empfiehlt unabhängiges Audit). Damit nur 2 Wettbewerber mit ja, keine Lücke nach Definition. · F93: ILIAS: Vorlage. · F94: Kein Wettbewerber belegt.

### K13 Datenschutz/Hosting

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F95 | Hosting in EU/EWR oder angemessenem Drittstaat | ja | ja | n. v. | ja | ja | teilweise | teilweise | ja | n. v. | n. v. | n. v. | n. v. | ja | nein | teilweise | ja | ja | ja | US-E09-002, US-E19-008, US-E21-008 |
| F96 | Rechenzentrum in Deutschland wählbar | n. v. | n. v. | n. v. | ja | n. v. | teilweise | n. v. | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | teilweise | ja | US-E21-008 |
| F97 | Hosting ohne US-Hyperscaler | nein | nein | nein | nein | nein | nein | ja | n. v. | n. v. | teilweise | n. v. | nein | ja | nein | teilweise | ja | n. v. | n. v. | US-E19-007, US-E09-002 |
| F98 | AVV/DPA standardisiert verfügbar | ja | ja | ja | n. v. | n. v. | ja | n. v. | ja | ja | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | ja | ja | US-E19-009 |
| F99 | Öffentliche Subprozessorliste | n. v. | ja | ja | teilweise | ja | teilweise | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | teilweise | teilweise | US-E19-009 |
| F100 | Personenbezogene Auswertungen erst nach dokumentierter Freigabe | n. v. | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | ja | ja | US-E19-015 |
| F101 | Keine externen CDNs, Fonts und Tracker | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | ja | ja | US-E19-007, US-E15-002 |
| F102 | ISO 27001 oder SOC 2 nachgewiesen | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | nein | nein | keine |

Hinweise: F95: MDL: Selbstbetrieb. MWP: EU-Hosting über Partner nur Annahme im Datensatz. MC: Regionswahl nur laut nicht verifizierter Drittquelle. OLMS: konkrete EU-Region nicht verifiziert. · F96: PN-MVP: Annahme, Standort Phase 5. ISP: Speicherung in Irland und Deutschland belegt, Wahl des Standorts nicht. · F97: PN: Zielbild, Anbieterwahl Phase 5 (Annahme). PN: kein Story-Bezug; Hosting-Anbieter offen (OP-4.05), daher n. v. statt Zielbild ja. · F98: MDL: betreiberabhängig. D2L: Standardvertragsklauseln belegt, AVV/DPA nicht. OO: AVV-Muster laut Datensatz nicht verifiziert. · F99: MDL: betreiberabhängig. PN: Liste laut US-E19-009 im Kundenportal, nicht öffentlich. · F100: ABS: Spielelemente abschaltbar (teilweise). · F101: MDL: abhängig von Theme und Plugins (Phase 2). · F102: Belegt bei 360Learning und iSpring; offener Punkt. ISP: ISO 27001 laut Hersteller, SOC 2 nur beworben.

### K14 Lizenzmodell

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F103 | Quellcode unter OSI-Lizenz | nein | nein | nein | teilweise | nein | nein | ja | nein | nein | nein | teilweise | teilweise | ja | nein | teilweise | ja | ja | ja | US-E29-004, US-E29-001 |
| F104 | Selbsthosting oder On-Premise | nein | n. v. | n. v. | teilweise | nein | nein | ja | nein | nein | ja | nein | n. v. | ja | n. v. | ja | ja | teilweise | ja | US-E20-006 |
| F105 | Vollexport der Instanz im Self-Service | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | n. v. | teilweise | n. v. | n. v. | teilweise | n. v. | ja | ja | ja | US-E20-001 |
| F106 | Getesteter Betreiberwechsel | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | teilweise | n. v. | n. v. | n. v. | teilweise | n. v. | teilweise | n. v. | n. v. | teilweise | ja | ja | US-E20-005 |
| F107 | Kurse in offenem Austauschformat exportierbar | teilweise | n. v. | n. v. | n. v. | teilweise | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | ja | ja | US-E20-002, US-E20-003 |

Hinweise: F103: MDL: GPLv3. · F104: PN-MVP: Code öffentlich, offizielle Artefakte erst R2. ABS: Self-Hosting nicht belegt, aber auch nicht ausdrücklich ausgeschlossen. TAL: On-Premise laut Datensatz nicht verifiziert. · F105: MDL: Selbstbetrieb. · F106: ILI, OO: offener Code, Exit nicht getestet belegt. · F107: MDL: Moodle-Backup. CAN: Common Cartridge nur in nicht verifiziertem Befund.

### K15 Preismodell

| ID | Feature | 360L | ABS | BB | CAN | D2L | DOC | ILI | ISP | LW | MWP | MC | OLMS | OO | TAL | TOT | MDL | PN-MVP | PN-R2 | PN-Stories |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| F108 | Öffentliche Preisliste | teilweise | nein | nein | nein | nein | nein | teilweise | ja | n. v. | nein | ja | nein | nein | ja | nein | ja | ja | ja | US-E21-001 |
| F109 | Kostenlose Testphase | ja | n. v. | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | n. v. | ja | n. v. | n. v. | ja | n. v. | n. v. | ja | ja | US-E21-002 |
| F110 | Abrechnung nach aktiven Nutzern | n. v. | n. v. | n. v. | n. v. | n. v. | ja | n. v. | ja | n. v. | n. v. | n. v. | ja | n. v. | n. v. | n. v. | n. v. | nein | nein | US-E22-001, US-E22-002 |
| F111 | Lizenzkostenfreie Software | nein | nein | nein | teilweise | nein | nein | ja | nein | nein | nein | teilweise | teilweise | ja | nein | nein | ja | ja | ja | US-E29-004 |

Hinweise: F108: PN: Annahme, Preise offen. LW: Preise nur aus nicht verifizierten Drittquellen. · F109: MDL: nicht anwendbar. · F110: PN: Paketmodell mit Limits. · F111: PN: Code GPL; SaaS kostenpflichtig.

## 5. Lückenliste mit Entscheidungen

26 Lücken gegenüber mindestens 3 Wettbewerbern: **19 schließen**, **7 bewusst nicht**. Davon bestehen 16 auch im Zielbild R2, 10 nur im MVP. KI-Lücken werden ausschließlich im KI-Paket geschlossen, nie in Kern oder Theme.

| Lücke | Feature | Art | Wettbewerber mit Feature | PN MVP / R2 | Entscheidung | Umsetzung | Stories | Priorität | Begründung |
|---|---|---|---|---|---|---|---|---|---|
| L-F01 | Lernkatalog mit Filtern und Selbstbuchung (K01) | Zielbild R2 | CAN, MWP, OO | teilweise / teilweise | schließen | Plugin | US-E02-005, US-E16-005, US-E02-013 (neu) | mittel | Hochschulweiterbildung, Verbände und Bildungsanbieter brauchen einen buchbaren Katalog; Workplace, OpenOlat und Canvas Catalog belegen den Bedarf. Bestehende Stories decken nur Suche und Einschreibung ab. |
| L-F17 | Offline-Nutzung von Kursinhalten (K03) | nur MVP (in R2 geschlossen) | 360L, ABS, DOC, ISP, TAL | teilweise / ja | schließen | Plugin | US-E04-006 | mittel | Im MVP nur Download; R2 schließt die Lücke mit Offline-Bearbeitung ohne Datenverlust. Relevanz für Frontline und Schulen mit schwacher Verbindung (PP-24). |
| L-F18 | Offline-Fortschritt mit Synchronisation (K03) | nur MVP (in R2 geschlossen) | 360L, ABS, DOC, ISP, TAL | teilweise / ja | schließen | Plugin | US-E04-006 | mittel | Synchronisation offline erfasster Ergebnisse ist Teil von US-E04-006; Grundlage ist die offizielle Moodle App, kein eigener App-Fork. |
| L-F19 | Gebrandete App mit eigenem Store-Eintrag (K03) | Zielbild R2 | 360L, ISP, LW, MWP | teilweise / teilweise | bewusst nicht | entfällt | US-E04-010, US-E04-003 | entfällt | Won't-Story US-E04-010: eigene Store-Apps je Mandant erzeugen Pflege- und Freigabeaufwand je Release und gefährden Wellen-Updates (ADR-0009). Stattdessen Branding der offiziellen App (US-E04-003). Eine gebrandete Moodle App von Moodle HQ bleibt als vermittelte Option (Annahme, Konditionen nicht verifiziert). |
| L-F23 | Anbindung Zoom oder Microsoft Teams (K04) | Zielbild R2 | DOC, ISP, TAL | nein / teilweise | schließen | Plugin | US-E17-010 | niedrig | Für Unternehmen mit bestehender Lizenz relevant. mod_zoom und local_o365 sind aus Souveränitätsgründen ausgeschlossen (Phase 2: D); Umsetzung als schlanke, standardmäßig deaktivierte Eigenentwicklung, die nur Termine und Links erzeugt. |
| L-F26 | Präsenzschulung, Terminbuchung und Anwesenheit (K04) | nur MVP (in R2 geschlossen) | ISP, MWP, OO, TAL | teilweise / ja | schließen | Plugin | US-E09-010, US-E09-007 | niedrig | Anwesenheit ist im MVP über mod_attendance abgedeckt; Terminbuchung folgt mit Sprechstunden in R2. Präsenzschulungen sind für Unternehmen und Verbände Standard (Workplace Appointments, OpenOlat Course Planner). |
| L-F31 | Punkte und Level (K05) | nur MVP (in R2 geschlossen) | ABS, DOC, TAL | nein / ja | schließen | Plugin | US-E08-006 | niedrig | block_xp ist geprüft und bündelbar (Phase 2: B). Nur freiwillig und ohne Vergleich mit anderen (US-E08-005), daher Could in R2. |
| L-F32 | Ranglisten (K05) | Zielbild R2 | 360L, ABS, D2L, DOC, ISP, TAL, TOT | nein / nein | bewusst nicht | entfällt | US-E08-005, US-E08-007 | entfällt | Ranglisten sind Leistungsvergleiche im Sinne von ADR-0007 und widersprechen dem didaktischen Leitbild Fortschritt statt Vergleich (US-E08-005). Einzige Ausnahme ist die freiwillige, pseudonyme Rangliste in R3 (US-E08-007). |
| L-F33 | Prämien oder Belohnungsshop (K05) | Zielbild R2 | ABS, DOC, TAL | nein / nein | bewusst nicht | entfällt | US-E08-011 | entfällt | Won't-Story US-E08-011: extrinsische Belohnungen gelten als manipulative Engagement-Mechanik; geringe Lernwirksamkeit und Konflikt mit Mitbestimmung. |
| L-F38 | Dashboards und Visualisierung (K06) | nur MVP (in R2 geschlossen) | ABS, BB, CAN, DOC, LW, MWP, TOT | teilweise / ja | schließen | Plugin | US-E10-007, US-E10-009, US-E10-008 | mittel | MVP liefert barrierefreie Diagramme; Programm- und Organisationssichten folgen in R2. Personenbezug nur nach ADR-0007. |
| L-F46 | KI-Kurserstellung aus Prompt oder Dokument (K07) | Zielbild R2 | 360L, ABS, BB, D2L, DOC, ISP, LW, TAL | nein / teilweise | schließen | KI-Paket | US-E27-001 | mittel | Nur als Gliederungsentwurf mit menschlicher Freigabe (US-E26-008) und Kennzeichnung (US-E26-007). Vollständig automatische Kursgenerierung ohne Prüfung wird nicht angeboten. |
| L-F47 | KI-Fragengenerierung (K07) | nur MVP (in R2 geschlossen) | ABS, BB, CAN, D2L, DOC, ISP, LW, OO, TAL, TOT | nein / ja | schließen | KI-Paket | US-E27-002 | hoch | Häufigste KI-Funktion im Wettbewerb (u. a. Blackboard, D2L, Docebo, OpenOlat); als Entwurf aus Kursmaterial im KI-Paket R2. |
| L-F48 | KI-Lernbegleiter für Lernende (K07) | Zielbild R2 | 360L, ABS, D2L, DOC, ILI | nein / teilweise | schließen | KI-Paket | US-E27-005, US-E27-006 | niedrig | R2 liefert Zusammenfassungen, der kursbezogene Lernbegleiter folgt in R3 (Could). Keine automatische Einstufung oder Steuerung (US-E27-012 Won't). |
| L-F49 | KI-Übersetzung von Kursinhalten (K07) | Zielbild R2 | 360L, CAN, D2L, DOC, ISP, TAL | nein / nein | schließen | KI-Paket | US-E27-014 (neu) | mittel | Mehrsprachigkeit ist in der Schweiz und bei Verbänden Pflicht; 6 Wettbewerber bieten KI-Übersetzung. Als Entwurf mit Prüfung durch Autorin, Ausgabe über filter_multilang2, Kennzeichnung nach US-E26-007 und ADR-0005. |
| L-F50 | KI-Sprachausgabe, KI-Video oder Avatar (K07) | Zielbild R2 | DOC, ISP, TAL | nein / nein | bewusst nicht | entfällt | keine | entfällt | Synthetische Stimmen und Avatare lösen Kennzeichnungspflichten aus (Art. 50 EU AI Act, vorläufig), verursachen hohe Modellkosten und adressieren keinen der Top-30-Pain-Points (Phase 3). Videos mit Untertiteln und Transkript (US-E03-008) bleiben Kernfunktion. |
| L-F51 | KI-Unterstützung beim Bewerten und Feedback (K07) | Zielbild R2 | CAN, D2L, OO | nein / nein | schließen | KI-Paket | US-E27-008 | niedrig | Nur als Feedback-Entwurf für Lehrende (R3); automatische Benotung bleibt Won't (US-E27-009), da Hochrisiko nach Anhang III EU AI Act (vorläufig). |
| L-F52 | KI-Assistent für die Administration (K07) | Zielbild R2 | ABS, CAN, DOC, ISP | nein / nein | schließen | KI-Paket | US-E27-015 (neu) | niedrig | Admins kämpfen mit hunderten Einstellungen (PP-23). Ein nur lesender Hilfeassistent auf Basis der Dokumentation ist vertretbar; ausführende Agenten, die Konfiguration ändern, werden wegen Clean Core und Audit-Pflichten nicht gebaut. Einbindung in Kernoberflächen nur über neutrale Registrierungspunkte (ADR-0004). |
| L-F60 | Programme und Lernpfade über mehrere Kurse (K08) | nur MVP (in R2 geschlossen) | 360L, DOC, ISP, MWP, OLMS, OO, TOT | teilweise / ja | schließen | Plugin | US-E07-005 | hoch | Programme sind Must in R2; 7 Wettbewerber belegen sie, darunter Workplace und Totara im Moodle-Umfeld. |
| L-F66 | SCORM 1.2 und 2004 vollständig (K09) | Zielbild R2 | 360L, ABS, BB, DOC, ILI, TOT | teilweise / teilweise | bewusst nicht | entfällt | US-E17-002, US-E29-009, US-E20-011 | entfällt | Eine eigene SCORM-2004-Laufzeit neben mod_scorm widerspricht Clean Core. Fehler gehen als Beitrag an den Kern (US-E29-009); nicht unterstützte Pakete weist der Migrationsbericht aus (US-E20-011). Strategischer Pfad ist cmi5 (US-E17-005, R3). Umfang der Kernunterstützung ist nicht verifiziert (OP-4.04). |
| L-F77 | Mehrere Mandanten oder Portale in einer Instanz (K10) | Zielbild R2 | 360L, ABS, DOC, MWP, OLMS, OO, TAL, TOT | nein / teilweise | bewusst nicht | entfällt | US-E19-008, US-E15-011, US-E24-002 | entfällt | Mandanten innerhalb einer Moodle-Instanz erfordern Kerneingriffe oder proprietäre Erweiterungen (Workplace, Totara). [PRODUKTNAME] trennt Mandanten je Instanz (US-E19-008) und bedient Untereinheiten über Unterbranding (US-E15-011) sowie Partner über das Partner-Portal (US-E24-002). |
| L-F81 | Branding je Untereinheit (K10) | nur MVP (in R2 geschlossen) | 360L, ABS, DOC, TAL | nein / ja | schließen | Theme-Einstellung | US-E15-011 | mittel | Unterbranding je Kategorie in R2 deckt Fakultäten und Tochtergesellschaften ab, ohne Mandantenmodell. |
| L-F84 | Kursverkauf mit Online-Zahlung (K11) | nur MVP (in R2 geschlossen) | ABS, CAN, DOC, LW, MWP, OLMS, TAL, TOT | teilweise / ja | schließen | Plugin | US-E16-007, US-E16-008 | hoch | Bildungsanbieter und Verbände sind Kernzielgruppe; 8 Wettbewerber bieten Kursverkauf. Umsetzung mit EU-Zahlungsanbietern (paygw_stripe und paygw_novalnet in Phase 2: B). |
| L-F91 | EN 301 549 im Konformitätsbericht (K12) | Zielbild R2 | ABS, BB, D2L | teilweise / teilweise | schließen | SaaS | US-E25-005, US-E18-005, US-E18-012 (neu) | hoch | Öffentliche Auftraggeber fordern Berichte nach EN 301 549; Blackboard, D2L und Absorb liefern sie. Ergänzung um einen extern geprüften Bericht je Hauptrelease. Die regelmäßige externe Prüfung je Release (F92) wird mit abgedeckt; sie ist nach der Prüfung keine eigene Lücke mehr. |
| L-F99 | Öffentliche Subprozessorliste (K13) | Zielbild R2 | ABS, BB, D2L, ISP, TAL | teilweise / teilweise | schließen | SaaS | US-E19-009, US-E19-017 (neu) | mittel | US-E19-009 stellt die Unterauftragsverarbeiterliste nur angemeldeten Kunden im Kundenportal bereit. Öffentliche Auftraggeber und Hochschulen prüfen Subprozessoren vor Vertragsschluss; Absorb, Blackboard, D2L, iSpring und TalentLMS veröffentlichen ihre Listen. Inhalt und Strategie der Liste bleiben Auftraggeber-Entscheidung (US-E19-009, Hinweise). |
| L-F104 | Selbsthosting oder On-Premise (K14) | nur MVP (in R2 geschlossen) | ILI, MWP, OO, TOT | teilweise / ja | schließen | SaaS (Deployment-Artefakte, keine Produktkomponente) | US-E20-006 | mittel | Offizielle Deployment-Artefakte in R2 für Managed und On-Premise (Geschäftsmodell). |
| L-F110 | Abrechnung nach aktiven Nutzern (K15) | Zielbild R2 | DOC, ISP, OLMS | nein / nein | bewusst nicht | entfällt | US-E22-001, US-E22-002 | entfällt | Pakete mit festen Limits und Warnstufen sind für öffentliche Haushalte planbarer (US-E22-002, kein hartes Aussperren nach US-E22-012). Abrechnung nach aktiven Nutzern bleibt als Option für Partner offen (OP-4.06). |

### Vorschläge für neue Stories

| Vorgeschlagene ID | Titel | Persona | Epic | MoSCoW | Release | Komponente | schließt |
|---|---|---|---|---|---|---|---|
| US-E02-013 | Lernkatalog mit Filtern und Selbstbuchung | P01 | E02 | Should | R2 | Plugin | L-F01 |
| US-E27-014 | Übersetzungsentwurf für Kursinhalte mit Prüfschritt | P03 | E27 | Should | R3 | KI-Paket | L-F49 |
| US-E27-015 | Nur lesender Hilfeassistent für Instanz-Admins auf Basis der Dokumentation | P06 | E27 | Could | R3 | KI-Paket | L-F52 |
| US-E18-012 | Extern geprüfter Konformitätsbericht nach VPAT INT mit EN 301 549 je Hauptrelease | P09 | E18 | Should | R2 | SaaS | L-F91 (deckt F92 mit ab) |
| US-E19-017 | Öffentliche Unterauftragsverarbeiterliste mit Änderungshistorie | P09 | E19 | Should | MVP | SaaS | L-F99 |

Die IDs sind die nächsten freien Nummern im jeweiligen Epic und noch nicht im Backlog (OP-4.03). Akzeptanzkriterien folgen bei Übernahme nach ADR-0002.

### Beobachtete Features ohne Lückenstatus

Features, die nur 1 oder 2 Wettbewerber belegen, sind keine Lücke im Sinne der Definition, werden aber beobachtet: Kursversionierung (F15), Mentoring (F27), Wettbewerbe (F35), regelmäßige externe Barrierefreiheitsprüfung je Release (F92, nach Prüfung nur D2L und ILIAS mit ja; über US-E18-012 mit abgedeckt), Webhooks und iPaaS (F62), cmi5 (F67, Story US-E17-005 in R3), Abonnements (F86), Verkaufsanalytik (F88), ISO 27001 oder SOC 2 (F102, OP-4.05). Prognosemodelle (F42) belegt nur Absorb; [PRODUKTNAME] schaltet sie bewusst ab (ADR-0008).

## 6. USP-Liste

### Wo Moodle und der Open-Source-Ansatz bereits überlegen sind

| ID | USP | Beschreibung | Beleg |
|---|---|---|---|
| U01 | Breite Abdeckung offener Bildungsstandards im Kern | LTI 1.3 als Tool und Plattform, H5P nativ, SCORM, OIDC, Shibboleth, LDAP, Open Badges und Web Services sind Kernbestandteil. Native H5P-Unterstützung ist im Wettbewerb nur bei D2L vollständig belegt (Totara teilweise). Der Kern hat kein QTI, kein cmi5 und kein OneRoster; ILIAS belegt QTI, D2L OneRoster. QTI und OneRoster folgen in R2. | Kerninventar Moodle 5.3.1, github.com/moodle/moodle, Abruf 2026-11-14 (phase-2/data/kern-plugins-moodle-5.3.1.txt); Feature-Gap-Matrix F65 bis F75; US-E17-001, US-E17-003, US-E17-006, US-E17-007 |
| U02 | Datenportabilität ohne Lock-in | GPLv3-Code und Kurs-Backups im offenen Format; Wettbewerber binden über proprietäre Formate und lange Laufzeiten, z. B. 36 Monate Anfangslaufzeit und Datenverlust nach Vertragsende ohne kostenpflichtige Rückgabe bei 360Learning. | https://360learning.com/legal/092026usmsa/ (2026-11-14); https://360learning.com/fr/legal/terms-of-use-free-trial-and-team/ (2026-11-14); US-E20-001, US-E20-002, US-E20-005 |
| U03 | Selbsthosting und freie Betreiberwahl | 4 von 15 Wettbewerbern belegen Selbstbetrieb (ILIAS, OpenOlat, Totara, Workplace), Canvas teilweise über den offenen Kern. LearnWorlds schließt ihn laut Datensatz aus; 360Learning, D2L, Docebo und iSpring werden als proprietäre SaaS vertrieben; für Absorb und TalentLMS ist Selbstbetrieb nicht belegt. | Feature-Gap-Matrix F104; Datensätze K14 (wettbewerber-*.json, 2026-11-14); US-E20-006 |
| U04 | Keine Lizenzkosten für die Software | Die Software ist lizenzkostenfrei; proprietäre Anbieter verlangen Lizenzen pro Nutzer, z. B. laut Drittquelle Median 19.998 USD pro Jahr bei Absorb (nicht vom Hersteller bestätigt). Gesamtkosten des Betriebs bleiben ein Pain Point (PP-20) und werden durch die SaaS adressiert. | https://www.vendr.com/marketplace/absorb-lms (Drittquelle, 2026-11-14); phase-3/01-pain-points-top30.md (PP-20) |
| U05 | Prüfungs- und Fragetypentiefe | 16 Kern-Fragetypen, darunter berechnete, Drag-and-drop- und Lückentextfragen, Fragenbank, Zugangsregeln inkl. Safe Exam Browser. Bei Corporate-LMS ist die Fragetypentiefe nicht belegt (z. B. 360Learning: tiefe Didaktik nicht verifiziert). | Kerninventar Moodle 5.3.1 (question/type, mod/quiz/accessrule/seb), Abruf 2026-11-14; Datensatz 360Learning K02; US-E06-005, US-E06-016 |
| U06 | Didaktische Aktivitätsbreite | Workshop mit Peer-Bewertung, Wiki, Glossar, Datenbank, Lektion und Buch im Kern; Corporate-LMS fokussieren auf Kurs-Konsum und Autoring. | Kerninventar Moodle 5.3.1 (mod/workshop, mod/wiki, mod/glossary, mod/data, mod/lesson, mod/book) |
| U07 | Anbieterneutrale KI mit Selbsthosting-Option | Der Kern bringt 7 KI-Provider mit, darunter Ollama für selbst gehostete Modelle, standardmäßig aus. In [PRODUKTNAME] bleibt die Kern-KI ohne gebuchtes KI-Paket gesperrt (ADR-0006); die Anbieterwahl ist Teil des KI-Pakets (US-E26-003). Totara ist auf ein OpenAI-Konto ausgelegt (andere Anbieter nur per Partneranpassung), Blackboard nutzt Azure OpenAI, Absorb Create Google Gemini mit Datenhaltung in den USA. | Kerninventar Moodle 5.3.1 (ai/provider/*); Datensätze Totara, Blackboard, Absorb K07/K13 (2026-11-14); US-E26-003 |
| U08 | Community und Ökosystem | 3288 Plugins in der offiziellen Plugin-API und Installationszahlen für 193 meistinstallierte Plugins; keine andere Plattform im Vergleich hat ein Ökosystem dieser Größe belegt. | phase-2/data/plugin-verzeichnis.tsv und popularitaet.json (Abruf 2026-11-14); US-E29-009, US-E29-013 |

### Wo [PRODUKTNAME] darüber hinaus differenziert

| ID | USP | Beschreibung | Beleg |
|---|---|---|---|
| U09 | Digitale Souveränität ab Werk | Hosting in DE/EU (Hosting-Anbieter und Verzicht auf US-Hyperscaler noch offen, OP-4.05), keine CDNs und Tracker, BigBlueButton in der EU, AVV und Subprozessorliste im Kundenportal, Kern-KI gesperrt bis zur Buchung. TalentLMS hostet in N. Virginia, Blackboard nennt AWS und Azure mit Standort USA. | US-E19-007, US-E09-002, US-E19-009, US-E19-014, ADR-0006; Datensätze TalentLMS und Blackboard K13 (2026-11-14) |
| U10 | Mitbestimmungsfeste Auswertungen | Personenbezogene Auswertungen für Dritte erst nach dokumentierter Freigabe, Aggregation mit Mindestgruppengröße, keine Prognosemodelle, Transparenz für Lernende. Kein Wettbewerber belegt eine vergleichbare Voreinstellung; Absorb lässt Lernende Spielelemente abschalten, 360Learning aktualisiert Bestenlisten je Gruppe nächtlich. | ADR-0007, ADR-0008, US-E19-015, US-E10-004, US-E10-013; Datensätze 360Learning K05 und Absorb K05 (2026-11-14) |
| U11 | Clean Core mit kuratierter Suite | Unverändertes Moodle 5.0 bis 5.3, Clean-Core-Prüfung in CI und Betrieb, nur gebündelte Plugins mit Freigabe 5.0 bis 5.3, Privacy Provider und A11y-Prüfung. Workplace, Totara und Open LMS setzen dagegen auf proprietäre oder exklusive Erweiterungen; Totara untersagt die Offenlegung des Codes der Enterprise Extensions. | ADR-0010, US-E29-016, US-E29-006; Datensätze Totara K14, Open LMS K14, Workplace K14 (2026-11-14) |
| U12 | Betrieb ohne Upgrade- und Ausfallrisiko | Automatische Skalierung, reservierbare Prüfungskapazität, gestaffelte Update-Wellen mit Rollback und Support mit Reaktionszeiten beantworten die vier gewichtigsten Moodle-Pain-Points. | ADR-0009, US-E23-010, US-E23-014, US-E23-004, US-E23-005, US-E23-015; PP-01, PP-02, PP-03, PP-09, PP-21 (phase-3) |
| U13 | Barrierefreiheit mit Nachweis | WCAG 2.2 AA als Abnahmekriterium, Builder erzwingt Barrierefreiheit, Tests je Plugin in CI, generierbare Barrierefreiheitserklärung und Nachweis je Release. LearnWorlds und 360Learning erklären nur Teilkonformität, iSpring hat keinen aktuellen ACR für das LMS. | US-E18-001, US-E13-009, US-E18-010, US-E18-005, US-E25-005; Datensätze LearnWorlds, 360Learning, iSpring K12 (2026-11-14) |
| U14 | Garantierter Exit | Vollexport im Self-Service, getesteter Betreiberwechsel und Löschprotokoll sind Must im MVP; MoodleCloud ermöglicht den Umzug laut Drittquelle nur über den Support. | US-E20-001, US-E20-005, US-E20-008; https://www.e-learndesign.scot/moodle-quick-guides/moodlecloud-to-moodle/ (2026-11-14) |
| U15 | White-Label für Partner auf offenem Kern | Partner-Portal, Instanz unter Partnermarke in unter 10 Minuten und Partnerabrechnung. Absorb bietet laut eigener FAQ kein vollständiges White-Labeling, Workplace wird nur über zertifizierte Partner vertrieben. | US-E24-002, US-E24-003, US-E24-004, US-E15-007; Datensätze Absorb K10, Workplace K14 (2026-11-14) |
| U16 | Transparente Pakete mit Self-Service und E-Rechnung | Self-Service-Bestellung, Testphase ohne Zahlungsdaten, E-Rechnung in XRechnung und ZUGFeRD. 9 von 15 Wettbewerbern veröffentlichen keine Preisliste. Die Höhe der eigenen Paketpreise ist noch offen (OP-4.06). | US-E21-001, US-E21-002, US-E22-006; Feature-Gap-Matrix F108 |

**Top 5 für Vertrieb und Ausschreibungen (Bewertung):** U09 Digitale Souveränität ab Werk, U12 Betrieb ohne Upgrade- und Ausfallrisiko, U11 Clean Core mit kuratierter Suite, U14 Garantierter Exit, U10 Mitbestimmungsfeste Auswertungen.

## 7. Positionierung

**Gegenüber MoodleCloud.** MoodleCloud ist das Einstiegsangebot von Moodle HQ mit festen Paketen bis 750 Nutzer und erlaubt laut älterer Quelle nur Kern-Plugins und Kern-Themes. [PRODUKTNAME] richtet sich an Organisationen, die über diese Grenzen hinauswachsen oder kuratierte Plugins, Pflichtschulungen, SSO über SAML und Barrierefreiheitsnachweise brauchen. Beide teilen die offene Moodle-Basis, sodass ein Wechsel von MoodleCloud über die Migration (US-E20-007, US-E20-011) ohne Formatbruch möglich ist. Gegenüber MoodleCloud bietet [PRODUKTNAME] zusätzlich Support mit Reaktionszeiten (US-E23-015), Update-Wellen (US-E23-004) und vertraglich festgelegtes Hosting in DE/EU; eine EU-Region von MoodleCloud ist nur über eine nicht verifizierte Drittquelle belegt. Preislich ist MoodleCloud der Anker im Kleinstsegment; dort konkurriert [PRODUKTNAME] nicht über den Preis.

**Gegenüber Moodle Workplace.** Workplace ist die lizenzierte Unternehmensvariante mit Dynamic Rules, Certifications, Programmen und Multi-Tenancy, vertrieben ausschließlich über Partner und ohne öffentliche Preise. [PRODUKTNAME] deckt Regeln, Rezertifizierung und Programme mit offenen Eigenentwicklungen auf unverändertem Moodle ab (US-E11-001, US-E11-003, US-E07-005) und bleibt damit vollständig GPL. Mandanten innerhalb einer Instanz bietet [PRODUKTNAME] bewusst nicht; Isolation erfolgt je Instanz, Untereinheiten über Unterbranding. Für Kunden bedeutet das: kein Partnerzwang beim Bezug und kein Lizenzende für Regeln, Rezertifizierung und Programme; dass Workplace-Funktionen bei Lizenzende entfallen, ist im Datensatz nur als Annahme geführt.

**Gegenüber Open LMS.** Open LMS bietet Moodle-basiertes Hosting für Unternehmen (WORK) und Bildung (EDU) mit exklusiven Plugins wie Personalized Learning Designer und Conduit auf AWS. [PRODUKTNAME] verzichtet auf exklusive Erweiterungen und veröffentlicht alle Eigenentwicklungen (US-E29-004), was den Wechsel zwischen Betreibern sichert. Der wichtigste Unterschied für DACH ist die Souveränität: Hosting in DE/EU (Verzicht auf US-Hyperscaler offen, OP-4.05) und AVV mit Subprozessorliste im Portal, während EU-Rechenzentren bei Open LMS nicht belegt sind. Bei Barrierefreiheit legt Open LMS einen aktuellen ACR vor; [PRODUKTNAME] muss hier mit einem extern geprüften Bericht nachziehen (US-E18-012, Vorschlag).

**Gegenüber ILIAS.** ILIAS ist im deutschen Hochschul- und Verwaltungsumfeld etabliert, vereinsgetragen, GPL-lizenziert und laut Projektdokumentation mit jährlichem BITV-Test der Hauptreleases. Schwächen liegen bei Mobile (Pegasus-App seit rund 990 Tagen ohne Aktualisierung), E-Commerce (im Kern aufgegeben) und White-Label (Skin-Verwaltung in ILIAS 10 entfernt). [PRODUKTNAME] adressiert genau diese Lücken mit offizieller App, Kursverkauf, Builder und Partner-White-Label, bei gleicher Open-Source-Haltung. Für Ausschreibungen muss [PRODUKTNAME] den externen Prüfprozess je Release ebenso belegen können wie ILIAS.

**Gegenüber OpenOlat.** OpenOlat ist unter Apache 2.0 lizenziert, wird von frentix auf eigenen Servern in der Schweiz betrieben und hat ein Organisationsmodul mit Mandantentrennung sowie KI-Bewertung von Freitextfragen in Release 21.0. Eine native App und ein öffentlicher Konformitätsbericht sind nicht belegt, Preise nur auf Anfrage. [PRODUKTNAME] positioniert sich mit Moodle-Ökosystem, offizieller App, Self-Service-Bestellung mit öffentlichen Paketpreisen (Annahme, Preishöhe offen, OP-4.06) und Barrierefreiheitsnachweis je Release. Im Schweizer Markt ist OpenOlat mit Hosting in der Schweiz stark; [PRODUKTNAME] braucht dafür einen Standort CH oder eine klare Angemessenheitsargumentation (OP-4.05).

## 8. Offene Punkte

| ID | Punkt | Verantwortlich |
|---|---|---|
| OP-4.01 | Belege für Wettbewerber mit vielen Lücken nachziehen (Canvas, D2L, LearnWorlds, MoodleCloud, Open LMS: zusammen 29 nicht bewertete Kriterien). Herstellerseiten waren teils nur als Seitenauszug abrufbar. | Marktanalyse |
| OP-4.02 | Zielbild-Bewertungen von [PRODUKTNAME] sind Annahmen bis zur Umsetzung; K01 erst nach SUS-Messung (US-E29-014, OP-3.04) belastbar. | UX-Research |
| OP-4.03 | Fünf neue Story-Vorschläge (US-E02-013, US-E27-014, US-E27-015, US-E18-012, US-E19-017) in den Backlog übernehmen und Validator laufen lassen. | Produktleitung |
| OP-4.04 | erledigt 2026-11-14: SCORM-2004-Datenmodell weitgehend vorhanden, Sequenzierung unvollständig (MDL-51757), adl.data fehlt, cmi5 nicht im Kern; siehe `docs/offene-punkte/op-4.04-scorm-2004.md`. Entscheidung L-F66 „bewusst nicht“ bestätigt, Migrationsanalyse ergänzt (US-E20-011/AK5). | Moodle-Architekt |
| OP-4.05 | Hosting-Anbieter, Standort DE und ggf. CH sowie Nachweise (ISO 27001 oder BSI C5) entscheiden; 360Learning belegt ISO 27001 und SOC 2, iSpring ISO 27001 laut Hersteller. | Auftraggeber, Phase 5 |
| OP-4.06 | Preismodell: Höhe der Paketpreise und ob Partner nach aktiven Nutzern abrechnen dürfen. | Auftraggeber |
| OP-4.07 | Zuordnung Open LMS zu Learning Pool laut Auftrag ist nicht belegt (Datensatz nennt Learning Technologies Group). | Marktanalyse |
| OP-4.08 | Positionierung gegenüber Wettbewerbern mit KI-Schwerpunkt (Docebo, Canvas Next) für R2-Vertrieb schärfen, ohne KI im Basispaket. | Produktmarketing, Phase 8 |
| OP-4.09 | Stichprobe von mindestens 10 Quellen erneut abrufen (u. a. die unter P13 in Abschnitt 10 genannten); bis dahin gelten Befunde mit Seitenauszug als eingeschränkt verifiziert. | Marktanalyse |

## 9. Anhang: Quellenverzeichnis je Produkt

Alle Quellen mit Abrufdatum 2026-11-14. In Klammern die Kriterien, für die die Quelle genutzt wurde.

### 360L 360Learning

- https://www.softwareadvice.com/lms/360learning-profile/reviews/ (K01; 2026-11-14)
- https://www.capterra.com/p/230567/360Learning/reviews/?page=5 (K01; 2026-11-14)
- https://www.g2.com/products/360learning/ (K01; 2026-11-14)
- https://360learning.com/product/authoring-tool/ (K02; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/36368237265300-Create-a-new-version-of-a-course (K02; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/38322663301268-Create-a-course-by-importing-an-eLearning-file (K02, K09; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/115004610006-Download-courses-and-paths-on-the-mobile-app-to-play-them-offline (K03; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/360060441032-Go-further-with-the-360Learning-Suite (K03; 2026-11-14)
- https://360learning.com/solution/mobile-learning/ (K03; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/115002193943--Gamification-Badges-and-Challenge-mode (K04, K05; 2026-11-14)
- https://360learning.com/blog/relevance-score-common-training-problems/ (K04; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/4408091435412-Track-course-statistics (K04; 2026-11-14)
- https://360learning.com/blog/lxp-features/ (K05; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/15114920579348-Available-columns-and-filters-for-custom-reports (K06; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/360024018232-Web-Release-Notes-2026 (K06, K08, K09; 2026-11-14)
- https://www.capterra.ca/reviews/211429/360learning (K06; 2026-11-14)
- https://www.businesswire.com/news/home/20251001382117/en (K07; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/17562881836564-AI-data-usage-protection-and-privacy (K07, K13; 2026-11-14)
- https://brandonhall.com/collaborative-learning-has-grown-up-and-360learning-is-proof/ (K07; 2026-11-14)
- https://360learning.com/blog/product-update-audience-builder/ (K08; 2026-11-14)
- https://360learning.com/blog/product-update-q3-2023/ (K08; 2026-11-14)
- https://360learning.com/blog/partners-platforms-integrations/ (K09; 2026-11-14)
- https://www.businesswire.com/news/home/20251113372917/en (K09; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/21365250182036-Customize-the-URL-of-a-private-group (K10; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/8851680338452-Customize-the-colors-of-your-platform (K10; 2026-11-14)
- https://360learning.com/lp/announcing-extended-academies/ (K10; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/25528673179668-Sell-your-360Learning-content-with-the-eCommerce-solution (K11; 2026-11-14)
- https://360learning.com/partner-marketplace/bigcommerce/ (K11; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/32777063382292-Accessibility-conformance (K12; 2026-11-14)
- https://360learning.com/blog/wcag-2-1-level-aa-conformance/ (K12; 2026-11-14)
- https://levelaccess.com/a/360learning (K12; 2026-11-14)
- https://360learning.com/privacy-and-security/ (K13; 2026-11-14)
- https://support.360learning.com/hc/en-us/articles/360020875591-360Learning-Compliance-with-GDPR (K13; 2026-11-14)
- https://www.sympa.com/hubfs/2026%20Website/Trust%20Centre/Subprocessor_list_2026_v2.pdf (K13; 2026-11-14)
- https://360learning.com/legal/092026usmsa/ (K14; 2026-11-14)
- https://360learning.com/fr/legal/terms-of-use-free-trial-and-team/ (K14; 2026-11-14)
- https://www.capterra.com/p/230567/360Learning/pricing/ (K15; 2026-11-14)
- https://www.educate-me.co/blog/360learning-pricing (K15; 2026-11-14)
- https://www.trustradius.com/products/360learning/pricing (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://360learning.com/pricing/

### ABS Absorb LMS

- https://www.absorblms.com/lp/explore-more (K01; 2026-11-14)
- https://www.apps365.com/blog/absorb-lms-alternatives/ (K01; 2026-11-14)
- https://www.absorblms.com/lp/gamification-lms (K01, K05; 2026-11-14)
- https://www.absorblms.com/lp/create-and-sell-courses (K02; 2026-11-14)
- https://support.absorblms.com/hc/en-us/articles/51080985313171-Absorb-AI-Program-Overview (K02, K07; 2026-11-14)
- https://absorblms.com/features/scorm-compliant-lms (K02, K09; 2026-11-14)
- https://elearningindustry.com/directory/elearning-software/absorb-lms/our-take (K03; 2026-11-14)
- https://www.absorblms.com/lp/lms (K03, K08; 2026-11-14)
- https://betakit.com/absorb-to-acquire-together-in-bid-to-bring-mentorship-to-its-learning-software/ (K04; 2026-11-14)
- https://www.fasken.com/en/experience/2024/12/absorb-software-inc-acquires-together-inc (K04; 2026-11-14)
- https://www.absorblms.com/blog/why-you-should-gamify-your-lms-improved-employee-learning-and-training (K05; 2026-11-14)
- https://www.absorblms.com/lp/enterprise-learn-more (K06; 2026-11-14)
- https://support.absorblms.com/hc/en-us/articles/115015958127-Absorb-Sub-Processors (K06, K13; 2026-11-14)
- https://absorblms.com/company/newsroom/absorb-launches-nextgen-ai-suite-absorb-intelligence (K07; 2026-11-14)
- https://absorblms.com/features/lms-ai (K07; 2026-11-14)
- https://www.absorblms.com/blog/what-makes-absorb-an-ai-powered-lms (K07; 2026-11-14)
- https://elearningindustry.com/directory/elearning-software/absorb-lms/features (K08; 2026-11-14)
- https://www.ispringsolutions.com/supported-lms/absorb (K09; 2026-11-14)
- https://elearningindustry.com/directory/elearning-software/absorb-lms (K09; 2026-11-14)
- https://www.absorblms.com/solutions/extended-enterprise-lms (K10; 2026-11-14)
- https://www.absorblms.com/lp/extended-enterprise (K10, K11; 2026-11-14)
- https://talentedlearning.com/lms/absorb-lms/ (K11; 2026-11-14)
- https://support.absorblms.com/hc/en-us/articles/37657647133459-Absorb-VPAT-WCAG-2-1 (K12; 2026-11-14)
- https://support.absorblms.com/hc/en-us/article_attachments/37689418059539 (K12; 2026-11-14)
- https://www.absorblms.com/support/compliance/wcag (K12; 2026-11-14)
- https://support.absorblms.com/hc/en-us/articles/53677872546323-Data-Hosting-Locations-and-AWS-Regions (K13; 2026-11-14)
- https://absorblms.com/support/compliance/gdpr (K13, K14; 2026-11-14)
- https://www.businesswire.com/news/home/20210526005175/en (K14; 2026-11-14)
- https://pe-insights.com/absorb-software-to-be-acquired-by-us-pe-firm-at-500-million-valuation (K14; 2026-11-14)
- https://www.vendr.com/marketplace/absorb-lms (K15; 2026-11-14)
- https://www.costbench.com/software/learning-management/absorb-lms/ (K15; 2026-11-14)
- https://www.absorblms.com/blog/the-essential-guide-to-lms-pricing (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.absorblms.com/; https://support.absorblms.com/

### BB Blackboard Learn Ultra

- https://help.anthology.com/blackboard/administrator/en/whats-new/april-2026-release-notes--4000-12-.html (K01, K04; 2026-11-14)
- https://help.anthology.com/blackboard/administrator/fr/whats-new/july-2026-release-notes--4000-19-.html (K01, K04; 2026-11-14)
- https://costbench.com/software/learning-management/blackboard-learn/hidden-costs/ (K01; 2026-11-14)
- https://community.anthology.com/blogs/167/1297 (K02, K07; 2026-11-14)
- https://www.anthology.com/news/anthology-unveils-ai-authentic-assessment-feature-for-blackboard-learn-ultra (K02; 2026-11-14)
- https://nationalcentreforai.jiscinvolve.org/wp/2024/06/19/product-notes-blackboard-learn-ultra-ai-design-assistant/ (K02; 2026-11-14)
- https://uca.edu/lmsreview/test-page-blackboard/ (K02, K09; 2026-11-14)
- https://help.anthology.com/blackboard/student/en/blackboard-app.html (K03; 2026-11-14)
- https://help.anthology.com/blackboard/administrator/en/tools-management/blackboard-app/blackboard-app-release-notes-2025.html (K03; 2026-11-14)
- https://apps.apple.com/app/blackboard/id950424861 (K03; 2026-11-14)
- https://thejournal.com/articles/2015/10/28/blackboard-collaborate-ultra-highlights-assistive-tech-adherence.aspx (K04; 2026-11-14)
- https://answers.atlassian.syr.edu/wiki/spaces/blackboard01/pages/597557492/Achievements+and+Badges (K05; 2026-11-14)
- https://www.niu.edu/BlackBoard/ultra/feature-guide.shtml (K05; 2026-11-14)
- https://www.bu.edu/tech/services/teaching/lms/blackboard/instructors/guides/progress-tracking-ultra/ (K06; 2026-11-14)
- https://tech.rochester.edu/blackboard-ultra-features/ (K06; 2026-11-14)
- https://cdn.bcm.edu/education/academic-faculty-affairs/faculty-resources/faculty-ed-tech/ed-tech-news/transitioning-to-blackboard-learn-ultra-courses (K06; 2026-11-14)
- https://help.anthology.com/illuminate/en/data-privacy-information-for-anthology-illuminate.html (K06, K13; 2026-11-14)
- https://online.shsu.edu/publications/news/2023/fall/anthology-microsoft-partnership.html (K07; 2026-11-14)
- https://community.anthology.com/blogs/167/1405 (K07; 2026-11-14)
- https://bama.atlassian.net/wiki/spaces/CIT/pages/3655696397/Blackboard+AI+Design+Assistant (K07; 2026-11-14)
- https://answers.atlassian.syr.edu/wiki/spaces/blackboard01/pages/154381077/Updates+and+System+Changes (K08; 2026-11-14)
- https://prnewswire.com/news-releases/blackboard-learn-achieves-lti-advantage-certification-300789917.html (K09; 2026-11-14)
- https://docs.anthology.com/docs/blackboard/lti/welcome (K09; 2026-11-14)
- https://www.forasoft.com/learn/elearning-video/articles-elearning/integrating-with-canvas-and-blackboard (K09; 2026-11-14)
- https://help.anthology.com/blackboard/attachments/anthology blackboard acr 2025.docx (K12; 2026-11-14)
- https://www.bathspa.ac.uk/media/bathspaacuk/about-us/policies/accessibility/Blackboard_Learn_Ultra_VPAT_2022-08.docx (K12; 2026-11-14)
- https://www.southwales.ac.uk/accessibility/accessibility-statement-blackboard-ultra/ (K12; 2026-11-14)
- https://www.d2l.com/wp-content/uploads/2024/06/D2L-Sub-processor-List-V1.0-May-2025.pdf (K12; 2026-11-14)
- https://www.anthology.com/trust-center/sub-processors (K13; 2026-11-14)
- https://www.blackboard.com/trust-center/sub-processors (K13; 2026-11-14)
- https://www.anthology.com/trust-center/compliance (K13; 2026-11-14)
- https://www.anthology.com/trust-center/data-privacy-framework-statement (K13; 2026-11-14)
- https://agreements.blackboard.com/media/3437/4.0_-_anthology_data_processing_addendum__122822_-_present_-new.pdf (K13; 2026-11-14)
- https://www.anthology.com/news/anthology-receives-approval-for-sale-transactions (K14; 2026-11-14)
- https://www.businesswire.com/news/home/20260302102185/en (K14; 2026-11-14)
- https://onedtech.philhillaa.com/p/anthology-declares-bankruptcy-blackboard-to-remain-as-the-core (K14; 2026-11-14)
- https://assets.applytosupply.digitalmarketplace.service.gov.uk/g-cloud-13/documents/716745/179520970011548-pricing-document-2022-05-13-1214.pdf (K15; 2026-11-14)
- https://costbench.com/software/learning-management/blackboard-learn/ (K15; 2026-11-14)
- https://www.softwareadvice.com/lms/blackboard-learn-profile/ (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.anthology.com/products/teaching-and-learning/learning-effectiveness/blackboard; https://www.blackboard.com/; https://help.blackboard.com/Learn/Administrator/SaaS

### CAN Canvas LMS

- https://www.instructure.com/resources/blog/what-we-shared-april-2026-new-next-showcase (K02, K04, K06, K07, K15; 2026-11-14)
- https://community.instructure.com/en/discussion/664514/feature-overview-igniteai-agent-for-canvas (K02, K07; 2026-11-14)
- https://www.nasdaq.com/press-release/instructure-introduces-simplified-canvas-tiers-and-ecosystem-updates-new-next (K02, K04, K15; 2026-11-14)
- https://github.com/instructure/canvas-android (K03, K14; 2026-11-14)
- https://community.canvaslms.com/t5/The-Product-Blog/Offline-Support-in-Canvas-Mobile-apps/ba-p/579634 (K03; 2026-11-14)
- https://vendordirectory.shrm.org/company/937402/news/3460188/instructure-launches-offline-feature-for-canvas-student-app-furthering-equitable-access-to-learning (K03; 2026-11-14)
- https://instructure.com/accessibility/canvas/student-teacher-app-vpat (K03, K12; 2026-11-14)
- https://www.nasdaq.com/press-release/instructure-delivers-safe-simple-ai-promise-igniteai-and-major-ecosystem-updates-2025 (K04, K07; 2026-11-14)
- https://community.canvaslms.com/t5/The-Product-Blog/Canvas-Catalog-x-Credentials-Linking-Badges-to-Real-Course/ba-p/651141 (K05, K10, K11; 2026-11-14)
- https://community.canvaslms.com/t5/Canvas-Catalog-Releases/tkb-p/catalog-release (K05, K10, K11; 2026-11-14)
- https://www.listedtech.com/blog/canvas-reimagined-tiered-platforms-and-ai-strategy/ (K06; 2026-11-14)
- https://community.instructure.com/en/discussion/664480/igniteai-agent-release-notes-2026-01-17 (K07; 2026-11-14)
- https://www.forasoft.com/learn/elearning-video/articles-elearning/integrating-with-canvas-and-blackboard (K09; 2026-11-14)
- https://answers.uillinois.edu/124271 (K11; 2026-11-14)
- https://canvaslms.com/accessibility (K12; 2026-11-14)
- https://webaim.org/services/certification/canvas (K12; 2026-11-14)
- https://community.canvaslms.com/t5/RELEASED-Items-Roadmap/VPAT-updated-for-full-WCAG-2-1-AA-conformance/ta-p/617531 (K12; 2026-11-14)
- https://www.instructure.com/sites/default/files/file/2022-03/Canvas%20Architecture%20%282022%29.pdf (K13; 2026-11-14)
- https://community.canvaslms.com/t5/Archived-Questions/ARCHIVED-Where-is-the-Canvas-server-for-Germany/m-p/227309 (K13; 2026-11-14)
- https://community.canvaslms.com/xjnht99997/attachments/xjnht99997/privacy_articles/9/7/Third-party%20Service%20Provider%20Guide%20(2).pdf (K13; 2026-11-14)
- https://www.uio.no/english/services/it/education/canvas/privacy/index.html (K13; 2026-11-14)
- https://luxgap.com/articles/instructure-canvas-275m-fuite-donnees-dlp-rgpd/?lang=en (K13; 2026-11-14)
- https://github.com/instructure/canvas-lms (K14; 2026-11-14)
- https://raw.githubusercontent.com/instructure/canvas-lms/master/README.md (K14; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.instructure.com/canvas; https://www.instructure.com/accessibility; https://instructure.com/; https://community.canvaslms.com/; https://community.instructure.com/; https://canvas.instructure.com/; https://developerdocs.instructure.com/; https://status.instructure.com/; https://www.canvaslms.com/; https://api.github.com/repos/instructure/canvas-lms

### D2L D2L Brightspace

- https://www.d2l.com/newsroom/d2l-announces-new-ai-enhanced-content-creation-and-personalized-learning-at-fusion-2026/ (K02, K07; 2026-11-14)
- https://www.d2l.com/blog/in-case-you-missed-it-product-highlights-from-fusion-2026/ (K02; 2026-11-14)
- https://onedtech.philhillaa.com/p/d2l-fusion-conference-notes-2026 (K02; 2026-11-14)
- https://www.d2l.com/wp-content/uploads/2024/06/Brightspace-Creator-WCAG-2.2-AAA-May-2026-Accessibiilty-Conformance-Report.pdf (K02, K12; 2026-11-14)
- https://community.d2l.com/brightspace/kb/articles/1780-view-courses-and-course-content-in-brightspace-pulse (K03; 2026-11-14)
- https://apps.apple.com/app/brightspace-pulse/id1001688546 (K03; 2026-11-14)
- https://tcuonline.tcu.edu/kb/view-courses-and-course-content-in-brightspace-pulse/ (K03; 2026-11-14)
- https://cte.tcu.edu/d2l-lumi-ai-tools/ (K04, K07; 2026-11-14)
- https://mediatech.rwu.edu/support/solutions/articles/18000073698 (K05, K08; 2026-11-14)
- https://blog.citl.mun.ca/technologyresources/assessment/awards-tool/ (K05; 2026-11-14)
- https://www.msun.edu/otle/docs/TechSnacks_IntelligentAgentsAwards.pdf (K05, K06, K08; 2026-11-14)
- https://www.d2l.com/wp-content/uploads/2026/04/Achievement-ACR-March-31-2026.pdf (K05; 2026-11-14)
- https://www.d2l.com/newsroom/new-d2l-lumi-features-enhance-personalized-learning-and-language-capabilities/ (K07; 2026-11-14)
- https://www.d2l.com/product-roadmap/ (K07; 2026-11-14)
- https://www.d2l.com/wp-content/uploads/2026/04/Customer-Sub-processor-List-FINAL-V1.4-April-2026.pdf (K07, K13; 2026-11-14)
- https://www.d2l.com/wp-content/uploads/2025/07/Lumi-Pro-for-Brightspace-ACR.pdf (K07; 2026-11-14)
- https://www.d2l.com/blog/migrating-from-lti-1-1-to-lti-1-3-with-d2l-brightspace/ (K09, K14; 2026-11-14)
- https://www.d2l.com/newsroom/d2l-announces-security-enhancements-with-retirement-of-lti-1-1-support/ (K09; 2026-11-14)
- https://site.imsglobal.org/certifications/d2l-corporation/d2l-brightspace (K09; 2026-11-14)
- https://www.d2l.com/newsroom/d2l-and-1edtech-partner-to-streamline-certification-access-and-expand-availability-of-trusted-solutions-for-institutions/ (K09; 2026-11-14)
- https://www.d2l.com/en-eu/resources/assets/lms-integration-map/ (K09; 2026-11-14)
- https://community.d2l.com/brightspace/kb/articles/1371-preferred-partner-hosting (K10; 2026-11-14)
- https://www.d2l.com/wp-content/uploads/2026/07/Course-Merchant-ACR-July-2026-1.pdf (K11, K12; 2026-11-14)
- https://www.d2l.com/wp-content/uploads/2026/04/Auditor-verified-Brightspace-Core-ACR-March-31-2026.pdf (K12; 2026-11-14)
- https://www.d2l.com/accessibility/standards (K12; 2026-11-14)
- https://www.d2l.com/legal/d2ls-third-party-subprocessors/ (K13; 2026-11-14)
- https://www.d2l.com/wp-content/uploads/2026/08/Customer-Sub-processor-List-FINAL-V1.8-August-2026.pdf (K13; 2026-11-14)
- https://www.d2l.com/en-eu/legal/gdpr/ (K13; 2026-11-14)
- https://www.d2l.com/legal/privacy-notice/ (K13; 2026-11-14)
- https://www.d2l.com/contact-sales/pricing/ (K14, K15; 2026-11-14)
- https://www.itqlick.com/d2l-brightspace (K15; 2026-11-14)
- https://www.procurement.sc.gov/files/attach/D2L_Price_List_Lot_3.pdf (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.d2l.com/brightspace/; https://www.d2l.com/accessibility/; https://d2l.com/; https://community.d2l.com/; https://docs.valence.desire2learn.com/; https://www.g2.com/

### DOC Docebo

- https://capterra.com/p/127213/Docebo/reviews/ (K01; 2026-11-14)
- https://www.softwareadvice.com/lms/docebo-lms-profile/reviews (K01; 2026-11-14)
- https://g2.com/products/docebo/reviews?page=4 (K01; 2026-11-14)
- https://www.businesswire.com/news/home/20250408521985/en (K02, K07; 2026-11-14)
- https://www.docebo.com/shape/ (K02; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/11882173863826-Managing-lessons (K02; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020080020 (K03; 2026-11-14)
- https://apps.apple.com/app/id1362542319 (K03; 2026-11-14)
- https://costbench.com/software/learning-management/docebo/ (K03, K15; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020081000-Discover-Coach-Share-Reports (K04; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/14042192965266-Creating-dashboards-in-Docebo-for-Microsoft-Teams (K04; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020083520-Activating-and-managing-the-Gamification-app (K05; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020082920-Managing-the-Rewards-shop (K05; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020079660-Creating-and-managing-leaderboards (K05; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020125499-Available-custom-reports-types (K06; 2026-11-14)
- https://www.docebo.com/products/learning-intelligence/ (K06; 2026-11-14)
- https://www.getapp.com/hr-employee-management-software/a/docebo-e-learning/reviews/?page=3 (K06; 2026-11-14)
- https://trainingindustry.com/press-release/artificial-intelligence/docebo-expands-workforce-readiness-platform-with-launch-of-knowledge-and-agents/ (K07; 2026-11-14)
- https://docebo.com/ai-info (K07; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020082520-Creating-a-rule-for-the-Automation-app (K08; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020128579-Activating-and-managing-the-Enrollment-rules-app (K08; 2026-11-14)
- https://developer.docebo.com/docs/docebo-connect-1 (K08; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360021001819-Docebo-system-requirements (K09; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020082660-Managing-LTI-training-material (K09; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020125299-Docebo-for-OpenID-Connect (K09; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020125199-Docebo-for-SAML-Smart-and-Standard-configuration (K09; 2026-11-14)
- https://www.docebo.com/lms/ (K10; 2026-11-14)
- https://www.docebo.com/products/extended-enterprise/ (K10; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/14653808169234 (K10; 2026-11-14)
- https://community.docebo.com/product-q-a-7/setting-up-separate-docebo-platforms-1588 (K10; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020124559-Selling-content-online-with-e-commerce (K11; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/360020082580-Configuring-PayPal-for-the-E-Commerce-App (K11; 2026-11-14)
- https://www.docebo.com/products/ecommerce/ (K11; 2026-11-14)
- https://www.docebo.com/company/accessibility/ (K12; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/11058973726994-Docebo-Learn-Accessibility-Conformance-Report-Core-Experience-with-the-New-Course-Page-Based-on-VPAT-Version-2-4 (K12; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/5015523990034-Accessibility-release-notes (K12; 2026-11-14)
- https://www.docebo.com/wp-content/uploads/2025/02/WP-Docebo-Regional-Cloud-ESP.pdf (K13; 2026-11-14)
- https://www.docebo.com/tos/Docebo_DPA_Annex_A_EN.pdf (K13; 2026-11-14)
- https://tos.docebo.com/365Talents-sub-processors-list.pdf (K13; 2026-11-14)
- https://community.docebo.com/news-announcements-40/heads-up-updated-sub-processors-for-your-docebo-platform-9181 (K13; 2026-11-14)
- https://europeanpurpose.com/alternative-to/docebo (K13; 2026-11-14)
- https://help.docebo.com/hc/en-us/articles/22555918129810-Migrating-to-Docebo-General-guide (K14; 2026-11-14)
- https://www.educate-me.co/blog/docebo-pricing (K14, K15; 2026-11-14)
- https://www.docebo.com/learning-network/blog/lms-pricing/ (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.docebo.com/pricing/; https://www.docebo.com/company/about-us/; https://www.docebo.com/trust/; https://help.docebo.com/hc/en-us

### ILI ILIAS

- https://docu.ilias.de/goto.php?lang=de&target=wiki_1357_Responsive_Design (K01; 2026-11-14)
- https://docu.ilias.de/ilias.php?baseClass=ilrepositorygui&blpg=798&bmn=2024-09&cmd=previewFullscreen&cmdClass=ilblogpostinggui&cmdNode=xw%3Ale%3A5b&ref_id=3439 (K01; 2026-11-14)
- https://www.ilias.de/en/?p=3900 (K01, K02, K10; 2026-11-14)
- https://www.ilias.de/en/download-ilias/ (K02, K04, K06, K08; 2026-11-14)
- https://www.ilias.de/en/about-ilias/ (K02, K09; 2026-11-14)
- https://github.com/fluxapps/ILIAS-Pegasus (K03; 2026-11-14)
- https://docu.ilias.de/ilias.php?_Assessment=&baseClass=ilwikihandlergui&cmd=preview&cmdClass=ilWikiPageGUI&cmdNode=14j%3As3%3A14m&page=Test_&ref_id=1357&wpg_id=26 (K03; 2026-11-14)
- https://docu.ilias.de/ilias.php?baseClass=ilrepositorygui&cmd=viewThread&cmdClass=ilObjForumGUI&cmdNode=x7%3An8&pos_pk=0&ref_id=1875&thr_pk=3270 (K04; 2026-11-14)
- https://docu.ilias.de/go/blog/3439/518 (K05, K08; 2026-11-14)
- https://docu.ilias.de/ilias.php?baseClass=ilwikihandlergui&cmd=preview&cmdClass=ilWikiPageGUI&cmdNode=14a%3Aru%3A14d&page=Open_Badges&ref_id=1357&wpg_id=3347 (K05; 2026-11-14)
- https://docu.ilias.de/goto_docu_blog_3439_163.html (K06; 2026-11-14)
- https://docu.ilias.de/ilias.php?baseClass=ilrepositorygui&blpg=823&cmd=previewFullscreen&cmdClass=ilBlogPostingGUI&cmdNode=xv%3Alf%3A5b&ref_id=3439 (K07; 2026-11-14)
- https://docu.ilias.de/ilias.php?baseClass=ilrepositorygui&cmd=listRecords&cmdClass=ilDclRecordListGUI&cmdNode=x7%3Amf%3Aas&ref_id=3342 (K07; 2026-11-14)
- https://docu.ilias.de/go/wiki/wpage_7920_1357 (K09; 2026-11-14)
- https://docu.ilias.de/goto_docu_wiki_wpage_3775_1357.html (K09; 2026-11-14)
- https://docu.ilias.de/goto_docu_wiki_wpage_4658_1357.html (K09; 2026-11-14)
- https://docu.ilias.de/ilias.php?baseClass=ilwikihandlergui&cmd=viewPage&cmdClass=ilobjwikigui&cmdNode=16g%3Arq&ref_id=1357&wpg_id=4827 (K09; 2026-11-14)
- https://docu.ilias.de/go/wiki/wpage_7600_1357 (K10; 2026-11-14)
- https://docu.ilias.de/ilias.php?baseClass=ilwikihandlergui&cmd=preview&cmdClass=ilWikiPageGUI&cmdNode=14x%3Arn%3A150&page=Payment_and_Shop&ref_id=1357 (K11; 2026-11-14)
- https://help.ilias.de/ilias.php?baseClass=ilstartupgui&cmdClass=ilaccessibilitycontrolconceptgui&cmdNode=106%3A20&lang=en (K12; 2026-11-14)
- https://docu.ilias.de/goto_docu_wiki_wpage_6173_1357.html (K12; 2026-11-14)
- https://www.ilias.de/en/ (K13, K14, K15; 2026-11-14)
- https://www.ilias.de/en/lms-ilias-professional-support/ (K13; 2026-11-14)
- https://docu.ilias.de/ilias.php?baseClass=ilrepositorygui&blpg=831&cmd=previewFullscreen&cmdClass=ilBlogPostingGUI&cmdNode=xv%3Alf%3A5b&ref_id=3439 (K13; 2026-11-14)
- https://en.wikipedia.org/wiki/ILIAS (K14; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.ilias.de/; https://docu.ilias.de/go/lm/35

### ISP iSpring LMS

- https://www.ispring.com/whats-new (K01, K02, K06, K07, K08; 2026-11-14)
- https://www.ispringsolutions.com/ai-course-creator (K02; 2026-11-14)
- https://www.ispringsolutions.com/supported-lms (K02, K09; 2026-11-14)
- https://www.ispring.com/features (K03, K12; 2026-11-14)
- https://www.ispring.com/solutions/white-label-lms (K03, K10; 2026-11-14)
- https://www.ispringsolutions.com/articles/zoom-integration (K04; 2026-11-14)
- https://www.ispringsolutions.com/docs/display/ispringlearn/Connecting+to+Microsoft+Teams (K04; 2026-11-14)
- https://www.ispring.com/solutions/social-learning-lms (K04; 2026-11-14)
- https://www.ispring.com/solutions/gamification-lms (K05; 2026-11-14)
- https://www.ispringsolutions.com/docs/display/ispringlearn/Gamification (K05; 2026-11-14)
- https://www.ispring.com/knowledge-hub/lms-reports (K06; 2026-11-14)
- https://www.ispring.com/knowledge-hub/automated-training (K06, K08; 2026-11-14)
- https://www.ispring.com/solutions/lms-with-ai (K07; 2026-11-14)
- https://www.ispringsolutions.com/legal/ai_usage_policy (K07; 2026-11-14)
- https://www.ispringsolutions.com/legal/ai_features_disclaimer (K07; 2026-11-14)
- https://www.ispring.com/solutions/compliance-training-lms (K08; 2026-11-14)
- https://www.ispring.com/integrations (K09, K11; 2026-11-14)
- https://www.ispringsolutions.com/articles/integration-of-ispring-learn-with-your-system (K09; 2026-11-14)
- https://www.ispring.com/knowledge-hub/white-label-lms-platforms (K09, K10; 2026-11-14)
- https://www.ispringsolutions.com/articles/how-to-setup-domain-alias-for-ispring-learn (K10; 2026-11-14)
- https://www.ispring.com/solutions/extended-enterprise-lms (K10; 2026-11-14)
- https://www.ispringsolutions.com/articles/ispring-presenter-section-508-vpat (K12; 2026-11-14)
- https://docs.ispringsolutions.com/isuite9/section-508-compliant-courses-22614421.html (K12; 2026-11-14)
- https://www.ispringsolutions.com/company/policy/privacy (K13, K14; 2026-11-14)
- https://www.ispring.com/legal/data-transfer-impact-assessment (K13; 2026-11-14)
- https://www.ispring.com/legal/data-processing-agreement (K13; 2026-11-14)
- https://www.ispringsolutions.com/data-security-guarantee (K13; 2026-11-14)
- https://www.ispringsolutions.com/download/docs/ispring-online-courses-agreement.pdf (K13; 2026-11-14)
- https://www.ispringsolutions.com/docs/display/ispringlearn/SOAP+API (K14; 2026-11-14)
- https://www.ispringsolutions.com/docs/display/ispringlearn/Deleting+Users (K14; 2026-11-14)
- https://www.ispring.com/pricing (K15; 2026-11-14)
- https://www.ispring.com/knowledge-hub/lms-pricing-guide (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.ispring.com/ispring-learn/pricing

### LW LearnWorlds

- https://www.learnworlds.com/ai-course-creator (K02, K07; 2026-11-14)
- https://www.learnworlds.com/?p=25059 (K02; 2026-11-14)
- https://www.learnworlds.com/?p=38927 (K02, K08, K09, K11, K14; 2026-11-14)
- https://www.learnworlds.com/no-code-lms-app-builders (K03; 2026-11-14)
- https://support.learnworlds.com/support/solutions/articles/12000089188 (K03; 2026-11-14)
- https://apps.apple.com/us/app/learnworlds-mobile-app-builder/id6449358328 (K03; 2026-11-14)
- https://www.learnworlds.com/?p=25219 (K04, K07; 2026-11-14)
- https://geekflare.com/reviews/learnworlds-review/ (K05; 2026-11-14)
- https://www.learnworlds.com/reports-center/ (K06, K14; 2026-11-14)
- https://www.learnworlds.com/analytics-and-reports/ (K06, K11; 2026-11-14)
- https://www.learnworlds.com/?p=41942 (K08; 2026-11-14)
- https://learnworlds.com/enterprise-lms (K09; 2026-11-14)
- https://www.learnworlds.com/white-label-schools/ (K10; 2026-11-14)
- https://support.learnworlds.com/support/solutions/articles/12000109548-creating-accessible-learning-experiences-in-learnworlds (K12; 2026-11-14)
- https://www.learnworlds.com/?p=48410 (K12; 2026-11-14)
- https://www.learnworlds.com/dpa/ (K13; 2026-11-14)
- https://support.learnworlds.com/support/solutions/articles/12000075670-how-to-get-a-data-processing-agreement-dpa-from-us (K13; 2026-11-14)
- https://www.learnworlds.com/?p=178 (K13; 2026-11-14)
- https://www.learnworlds.com/pricing/ (K15; 2026-11-14)
- https://www.capterra.com/p/143513/LearnWorlds/pricing/ (K15; 2026-11-14)
- https://schoolmaker.com/blog/learnworlds-pricing (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.learnworlds.com/pricing/; https://www.learnworlds.com/features/; https://www.learnworlds.com/about-us/; https://www.learnworlds.com/accessibility/; https://support.learnworlds.com/

### MWP Moodle Workplace

- https://docs.moodle.org/404/en/Workplace_release_notes (K01, K04; 2026-11-14)
- https://docs.moodle.org/502/en/Moodle_Workplace_new_features (K01, K07, K11; 2026-11-14)
- https://github.com/moodlehq/moodleapp (K03; 2026-11-14)
- https://docs.moodle.org/503/en/Moodle_app_offline_features (K03; 2026-11-14)
- https://docs.moodle.org/503/en/Moodle_app_plans (K03; 2026-11-14)
- https://docs.moodle.org/501/en/Moodle_Workplace_new_features (K03, K10; 2026-11-14)
- https://www.catalyst-ca.net/solutions/moodle-workplace (K04; 2026-11-14)
- https://docs.moodle.org/en/Moodle_Workplace (K06, K08, K10; 2026-11-14)
- https://docs.moodle.org/500/en/Moodle_Workplace_new_features (K06, K08, K11; 2026-11-14)
- https://docs.moodle.org/500/en/Moodle_Workplace_release_notes (K06, K10; 2026-11-14)
- https://subscription-non-live.prod.packtpub.com/book/web-development/9781800205345/1/ch01lvl1sec05/understanding-the-moodle-workplace-business-model (K06, K15; 2026-11-14)
- https://eledia.de/en/ki-moodle-was-das-lms-mitbringt/ (K07; 2026-11-14)
- https://docs.moodle.org/311/en/Moodle_Workplace_3.8.2_new_features_page (K09; 2026-11-14)
- https://subscription.packtpub.com/book/web-development/9781800205345/1/ch01lvl1sec03/comparing-moodle-workplace-and-standard-moodle (K09; 2026-11-14)
- https://docs.moodle.org/503/en/Moodle_Workplace_rolling_new_features (K11; 2026-11-14)
- https://docs.moodle.org/503/en/VPAT (K12; 2026-11-14)
- https://moodle.com/products/workplace/ (K13, K14, K15; 2026-11-14)
- https://synergy-learning.com/blog/moodlecloud-vs-moodle-workplace-what-are-the-differences/ (K13; 2026-11-14)
- https://docs.moodle.org/en/GDPR (K13; 2026-11-14)
- https://moodle.com/news/how-will-moodle-workplace-help-improve-moodle-lms-a-message-from-our-ceo/ (K14; 2026-11-14)
- https://aws.amazon.com/marketplace/pp/prodview-jn4ttp766gzne (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://moodle.com/solutions/workplace/ (Volltext nicht abrufbar); https://moodle.com/products/workplace/ (Volltext nicht abrufbar, nur Seitenauszug genutzt); https://docs.moodle.org/ (Domain gesperrt; zitierte MoodleDocs-Seiten nur als Seitenauszug genutzt); https://synergy-learning.com/blog/moodlecloud-vs-moodle-workplace-what-are-the-differences/ (Volltext nicht abrufbar, nur Seitenauszug genutzt); https://www.catalyst-ca.net/solutions/moodle-workplace (Volltext nicht abrufbar, nur Seitenauszug genutzt)

### MC MoodleCloud

- https://packtpub.com/en-dk/product/moodle-theme-development-9781786463210/chapter/1-an-introduction-to-moodle-3-and-moodlecloud-1/section/learning-moodle-and-moodlecloud-ch01lvl1sec04 (K09; 2026-11-14)
- https://www.moodlecloud.com/pricing/ (K11, K15; 2026-11-14)
- https://www.moodlecloud.com/?p=857 (K11, K15; 2026-11-14)
- https://edit.tosdr.org/points/29197 (K13; 2026-11-14)
- https://www.e-learndesign.scot/moodle-quick-guides/moodlecloud-to-moodle/ (K14; 2026-11-14)
- https://moodle.com/news/new-moodlecloud-plans-1000-users (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://moodle.com/solutions/moodlecloud/; https://moodlecloud.com/; https://www.moodlecloud.com/pricing/ (Volltext nicht abrufbar, nur Seitenauszug genutzt); https://moodle.org/mod/forum/discuss.php?d=428084 (Domain gesperrt, nicht verwendet)

### OLMS Open LMS

- https://www.prweb.com/releases/open-lms-introduces-ai-assisted-editor-for-tinymce-empowering-educators-with-enhanced-content-creation-302305574.html (K02, K07; 2026-11-14)
- https://www.openlms.net/blog/news/expands-access-to-conduit-enhancing-back-end-lms-capabilities/ (K03, K08, K09, K14; 2026-11-14)
- https://www.openlms.net/ai-powered-tools/ (K07; 2026-11-14)
- https://openlms.net/blog/products/ai-open-lms-redefining-future-education-training (K07; 2026-11-14)
- https://trainingindustry.com/?p=145165 (K07, K08; 2026-11-14)
- https://www.openlms.net/blog/education/open-lms-open-roadmap-what-to-expect (K07; 2026-11-14)
- https://www.openlms.net/multi-tenancy/ (K10, K15; 2026-11-14)
- https://www.openlms.net/blog/corporate/4-reasons-why-your-organization-needs-multi-tenancy-lms/ (K10; 2026-11-14)
- https://support.openlms.net/hc/en-us/articles/4911649566877-Release-notes-for-WORK-1-0-2 (K10; 2026-11-14)
- https://trainingindustry.com/press-release/learning-technologies/open-lms-launches-new-ecommerce-suite-to-enhance-training-profitability/ (K11; 2026-11-14)
- https://www.openlms.net/pricing/ (K11, K15; 2026-11-14)
- https://support.openlms.net/hc/article_attachments/29381004266140 (K12; 2026-11-14)
- https://support.openlms.net/hc/en-us/articles/360013676158-Accessibility-Compliance-and-Open-LMS (K12; 2026-11-14)
- https://www.openlms.net/au/security/ (K13; 2026-11-14)
- https://campustechnology.com/articles/2021/03/02/open-lms-to-go-fully-open-source-by-the-end-of-2021.aspx?p=1 (K14; 2026-11-14)
- https://www.openlms.net/open-source-lms/ (K14; 2026-11-14)
- https://www.g2.com/products/open-lms-work/pricing (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.openlms.net/ (Volltext nicht abrufbar; zitierte openlms.net-Seiten nur als Seitenauszug genutzt); https://support.openlms.net/ (Volltext nicht abrufbar; zitierte Support-Seiten nur als Seitenauszug genutzt); https://learningpool.com/; https://trainingindustry.com/magazine/winter-2026/learning-pools-acquisitions-support-vision-for-end-to-end-learning-ecosystem/ (Volltext nicht abrufbar)

### OO OpenOlat

- https://docs.openolat.org/en/manual_user/basic_concepts/Accessibility_Principals/ (K01, K12; 2026-11-14)
- https://docs.openolat.org/manual_user/basic_concepts/Accessibility_Colors/ (K01; 2026-11-14)
- https://docs.openolat.org/release_notes/Release_notes_21.0/ (K02, K04, K06, K07, K08, K11; 2026-11-14)
- https://europeanstack.pages.dev/software/openolat (K02, K04; 2026-11-14)
- https://docs.openolat.org/manual_user/learningresources/Course_Elements/ (K02; 2026-11-14)
- https://www.openolat.com/fileadmin/documents/openolat/OpenOLAT_9.3_User_Manual_DE.pdf (K03; 2026-11-14)
- https://docs.openolat.org/en/release_notes/Release_notes_20.1/ (K05, K09; 2026-11-14)
- https://docs.openolat.org/manual_admin/administration/Modules_Organisations/ (K08, K10; 2026-11-14)
- https://docs.openolat.org/release_notes/Release_notes_20.2/ (K09; 2026-11-14)
- https://docs.openolat.org/de/manual_user/learningresources/LTI_Share_courses/ (K09; 2026-11-14)
- https://www.openolat.com/integrationen-und-schnittstellen/ (K09; 2026-11-14)
- https://docs.openolat.org/en/manual_admin/administration/Login/ (K09; 2026-11-14)
- https://www.openolat.com/branchen/institutionen/ (K10; 2026-11-14)
- https://docs.openolat.org/reference_glossary/alphabetical/glossary_alphabetical/ (K12; 2026-11-14)
- https://openolat.com/datenschutzerklaerung (K13; 2026-11-14)
- https://www.openolat.com/unternehmen/rechtliches/dsg_dsgvo/ (K13; 2026-11-14)
- https://www.openolat.com/services/support/open-source/ (K14; 2026-11-14)
- https://en.wikipedia.org/wiki/OpenOLAT (K14; 2026-11-14)
- https://openolat.com/hosting (K15; 2026-11-14)
- https://www.frentix.com/wp-content/uploads/2021/02/AGB_frentix_1.5.pdf (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.frentix.com/; https://www.openolat.com/

### TAL TalentLMS

- https://help.talentlms.com/hc/en-us/articles/9652249770780-How-to-map-a-custom-domain-to-TalentLMS (K01, K10; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/360014659713-How-to-map-a-custom-domain-to-TalentLMS (K01; 2026-11-14)
- https://www.talentlms.com/talentcraft (K02, K07; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/10927713481884-Getting-to-know-TalentCraft (K02; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/12618676903068-How-to-generate-AI-content-from-your-documents (K02; 2026-11-14)
- https://www.talentlms.com/mobile (K03, K05; 2026-11-14)
- https://talentlms.com/blog/talentlms-goes-mobile-and-offline-with-our-new-free-ios-app (K03; 2026-11-14)
- https://www.talentlms.com/integrations (K04; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/360014658653-How-to-integrate-TalentLMS-with-Zoom-in-the-Legacy-interface (K04; 2026-11-14)
- https://www.talentlms.com/blog/talentlms-vs-absorb-lms/ (K04; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/9651488201628-A-guide-to-the-TalentLMS-gamification-features (K05; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/9652241948828-How-to-work-with-custom-reports-in-TalentLMS (K06; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/9652244276892-How-to-generate-reports-on-your-SCORM-xAPI-and-cmi5-content (K06; 2026-11-14)
- https://www.talentlms.com/features/scorm-lms (K06, K09; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/14177334322588-Understanding-AI-credits-in-TalentLMS (K07; 2026-11-14)
- https://www.talentlms.com/blog/talentlms-july-2026-release/ (K07; 2026-11-14)
- https://www.talentlms.com/blog/talentlms-september-2026-release/ (K07; 2026-11-14)
- https://www.talentlms.com/subprocessors (K07, K13; 2026-11-14)
- https://www.talentlms.com/blog/talentlms-automations/ (K08; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/9651339325340-How-to-re-assign-courses-to-users-before-a-certification-expires-in-TalentLMS (K08; 2026-11-14)
- https://www.talentlms.com/wp-content/uploads/documents/TalentLMS_Features_September-2025.pdf (K08; 2026-11-14)
- https://www.talentlms.com/prices (K09, K15; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/9652261417628-How-to-configure-SSO-with-OpenID-Connect-in-TalentLMS (K09; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/13706151446428-What-are-the-available-TalentLMS-integrations (K09, K14; 2026-11-14)
- https://market.talentlms.com/pages/docs/TalentLMS-API-Documentation.pdf (K09, K14; 2026-11-14)
- https://www.talentlms.com/features/branches (K10; 2026-11-14)
- https://www.talentlms.com/features/white-label-lms (K10; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/9651815458844-How-to-work-with-subscriptions-in-TalentLMS (K11; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/20296373763100-How-can-a-user-purchase-a-course-or-a-subscription-in-TalentLMS (K11; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/9651763633180-How-to-handle-off-site-payments-in-TalentLMS (K11; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/360013281839-How-to-submit-your-courses-to-our-course-store-in-the-Legacy-interface (K11; 2026-11-14)
- https://www.talentlms.com/accessibility (K12; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/21353958088348-TalentLMS-Accessibility-and-compliance-with-WCAG-2-2 (K12; 2026-11-14)
- https://www.talentlms.com/wp-content/uploads/documents/Accessibility-Statement-TalentLMS.pdf (K12; 2026-11-14)
- https://www.talentlms.com/security (K13; 2026-11-14)
- https://www.talentlms.com/wp-content/uploads/documents/TalentLMS_DPA.pdf (K13; 2026-11-14)
- https://www.talentlms.com/gdpr (K13; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/9652244802204-How-to-export-user-reports-in-TalentLMS (K14; 2026-11-14)
- https://images.www.talentlms.com/prices (K15; 2026-11-14)
- https://help.talentlms.com/hc/en-us/articles/9652387048732-How-to-calculate-your-monthly-fees-when-upgrading-or-downgrading (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.talentlms.com/pricing; https://www.talentlms.com/features; https://www.talentlms.com/security; https://help.talentlms.com/hc/en-us; https://www.epignosishq.com/; https://www.teachfloor.com/blog/talentlms-pricing

### TOT Totara

- https://totara.com/articles/whats-new-totara-version-20/ (K02, K07, K08; 2026-11-14)
- https://www.totara.com/wp-content/uploads/2026/04/Totara-Functionality-Overview-Learn-Sheet-V20.pdf (K02, K05, K06, K08; 2026-11-14)
- https://totara.atlassian.net/wiki/spaces/DEV/pages/132808783/ACR+for+Totara+Mobile (K03; 2026-11-14)
- https://www.applytosupply.digitalmarketplace.service.gov.uk/g-cloud/services/382732520717814 (K03; 2026-11-14)
- https://totara.com/articles/totara-unveils-latest-product-updates-v19-press-release/ (K04; 2026-11-14)
- https://trainingindustry.com/press-release/learning-technologies/totara-unveils-latest-product-updates-collaborative-learning-features-now-standard-in-core-lms/ (K04; 2026-11-14)
- https://totara.help/docs/gamification-in-totara (K05; 2026-11-14)
- https://totara.community/mod/forum/discuss.php?d=16629 (K05; 2026-11-14)
- https://www.totara.com/resources/talent-experience-platform-functionality-overview/totara-txp-functionality-overview (K06; 2026-11-14)
- https://totara.com/articles/totara-unveils-compliance-skills-ai-features-product-update/ (K07; 2026-11-14)
- https://catalyst.net.nz/assets/Documents/Totara-Functionality-Overview-Learn-Sheet.pdf (K09; 2026-11-14)
- https://totara.help/18/docs/ (K09; 2026-11-14)
- https://elearningindustry.com/directory/elearning-software/totara-lms (K09; 2026-11-14)
- https://totara.help/docs/multitenancy-in-totara-learn (K10; 2026-11-14)
- https://totara.help/docs/what-is-multitenancy (K10; 2026-11-14)
- https://www.casestudies.com/company/totara/case-study/shift-supports-220-clients-with-their-multitenant-lms (K10; 2026-11-14)
- https://www.applytosupply.digitalmarketplace.service.gov.uk/g-cloud/services/224071785663376 (K11; 2026-11-14)
- https://totara.atlassian.net/wiki/spaces/DEV/pages/1483210753/ACR+for+Totara+20 (K12; 2026-11-14)
- https://totara.atlassian.net/wiki/spaces/DEV/pages/910491649/ACR+for+Totara+19 (K12; 2026-11-14)
- https://totara.atlassian.net/wiki/spaces/DEV/pages/132579465/Accessibility+at+Totara (K12; 2026-11-14)
- https://totara.atlassian.net/wiki/spaces/DEV/pages/137167313/GDPR (K13; 2026-11-14)
- https://totara.com/articles/does-your-lms-support-gdpr/ (K13; 2026-11-14)
- https://www.applytosupply.digitalmarketplace.service.gov.uk/g-cloud/services/167046980823183 (K13; 2026-11-14)
- https://totara.com/license/ (K14; 2026-11-14)
- https://totara.help/docs/available-file-licences (K14; 2026-11-14)
- https://totara.community/mod/forum/discuss.php?d=24620 (K14; 2026-11-14)
- https://www.featuredcustomers.com/vendor/totara/faq (K15; 2026-11-14)
- https://catalyst.net.nz/totara (K15; 2026-11-14)
- https://www.educate-me.co/blog/totara-lms-pricing (K15; 2026-11-14)

Nicht erreichbar oder nur Seitenauszug: https://www.totara.com/

### MDL Standard-Moodle 5.3

- https://github.com/moodle/moodle (Kerninventar 5.3.1, Branch MOODLE_503_STABLE; 2026-11-14)
- https://github.com/moodlehq/moodleapp (K03; 2026-11-14)
- https://docs.moodle.org/503/en/Moodle_app_plans (K03, Seitenauszug; 2026-11-14)
- https://docs.moodle.org/503/en/VPAT (K12, Seitenauszug; 2026-11-14)
- https://eledia.de/en/ki-moodle-was-das-lms-mitbringt/ (K07; 2026-11-14)
- Pain Points PP-xx: `phase-3/01-pain-points-top30.md`


## 10. Prüfprotokoll

Datum: 2026-11-14 · Rolle: Marktanalyse (adversariale Prüfung) · Prüfgegenstand: dieses Dokument und `data/gap-matrix.json` gegen `data/wettbewerber-*.json`, `phase-1/stories.csv`, ADR-0003 bis ADR-0010 und `phase-3/01-pain-points-top30.md`.

### Geprüfte Punkte und Ergebnis

| Nr. | Prüfpunkt | Ergebnis |
|---|---|---|
| P1 | Bewertungen K01 bis K15 der 15 Wettbewerber gleich den Datensätzen | 225 von 225 übereinstimmend; Mittelwerte je Kriterium und Produkt nachgerechnet, korrekt. |
| P2 | Jede Bewertung durch Befund mit Quelle gedeckt | 224 gedeckt. LearnWorlds K15 (3) stützte sich nur auf nicht verifizierte Drittquellen: auf n. b. gesetzt. |
| P3 | Matrixwerte der Wettbewerber durch Befund gedeckt (alle 516 Zellen mit ja, teilweise, nein oder Add-on gegen den Befundtext des jeweiligen Datensatzes geprüft) | 31 Zellen korrigiert: 19 auf n. v. (Befund nennt die Funktion nicht, nur als Annahme oder ausdrücklich nicht verifiziert), 9 von ja oder Add-on auf teilweise, 3 aus dem Befund ergänzt (iSpring ISO 27001; Workplace KI standardmäßig aus und anbieterneutral). Einzelheiten unten. |
| P4 | Matrixwerte [PRODUKTNAME] durch Story gedeckt | F97 ohne Story-Bezug: MVP und R2 auf n. v.; F99 laut US-E19-009 nur im Kundenportal: MVP und R2 auf teilweise. |
| P5 | Lückenliste nach Definition neu berechnet | L-F92 entfällt (nur noch D2L und ILIAS mit ja), L-F99 kommt hinzu. Wettbewerberlisten L-F19 (ohne DOC) und L-F48 (ohne BB) angepasst. Summen bleiben 26 Lücken, 19 schließen, 7 bewusst nicht, 16 Zielbild R2, 10 nur MVP. |
| P6 | KI-Lücken nur im KI-Paket | Erfüllt (L-F46 bis L-F52 mit Umsetzung KI-Paket oder bewusst nicht). L-F52 um Einbindung über neutrale Registrierungspunkte (ADR-0004) ergänzt; L-F49 verweist auf Kennzeichnung nach US-E26-007 und ADR-0005. U07 stellt klar, dass die Kern-KI ohne KI-Paket gesperrt bleibt (ADR-0006). |
| P7 | Lösungen gegen Clean Core, ADR-0003, 0004, 0006 bis 0010, Won't-Stories und Barrierefreiheit | Kein Widerspruch gefunden: keine KI im MVP, kein Kerneingriff (L-F66, L-F77 bewusst nicht), Ranglisten und Prämienshop bewusst nicht (US-E08-011 Won't, ADR-0007), keine eigene Store-App je Mandant (US-E04-010 Won't), Zoom und Teams standardmäßig aus (US-E17-010), automatische Benotung bleibt Won't (US-E27-009), keine Prognosemodelle (ADR-0008). |
| P8 | Story-IDs vorhanden und fachlich passend | 201 referenzierte IDs, alle in `phase-1/stories.csv`. Vorschlags-IDs sind frei. Komponente von US-E18-012 von Plugin auf SaaS korrigiert (Prüf- und Veröffentlichungsprozess wie US-E25-005). |
| P9 | Preise und Zahlen nur mit Quelle | Alle Beträge stammen aus den Datensätzen, Drittquellen sind gekennzeichnet. Korrigiert: Moodle 5.3.1 hat 18 Plugins unter question/type, davon 16 Fragetypen (ohne die Hilfstypen description und missingtype), bisher „18 Kern-Fragetypen“. n. b.-Zählung von 39 auf 40 angepasst. |
| P10 | USPs belegt, keine Übertreibung | U01 ohne Superlativ („Breite“ statt „Breiteste“) und mit Lücken des Kerns; U03 nennt nur belegte Ausschlüsse (Absorb, TalentLMS nicht belegt); U09 und Positionierung ohne Zusage „ohne US-Hyperscaler“ (offen, OP-4.05); U10 nennt Opt-out bei Absorb; U16 und OpenOlat-Positionierung mit Hinweis auf offene Preishöhe; Workplace-Positionierung kennzeichnet den Funktionsverlust bei Lizenzende als Annahme. |
| P11 | Pain-Point-Bezüge | PP-22 und PP-29 als in Phase 3 herabgestuft gekennzeichnet. |
| P12 | Quellen-URLs | Alle 471 URLs dieses Dokuments stehen in den Datensätzen, außer github.com/moodle/moodle (Kerninventar, Phase 2). |
| P13 | Stichprobe von Quellen per Abruf | Abgerufen werden sollten 360learning.com/legal/092026usmsa/, totara.com/license/, www.talentlms.com/subprocessors, docs.openolat.org/release_notes/Release_notes_21.0/, die D2L-ACR-PDF vom 31.03.2026 und www.vendr.com/marketplace/absorb-lms. Keine dieser Seiten war am 2026-11-14 abrufbar (Host nicht auflösbar); weitere Abrufe wurden nicht versucht. Die Stichprobe ist nachzuholen (OP-4.09). |
| P14 | Form | Keine Gedankenstriche, gültiges JSON, Rolle „Marktanalyse“. |

### Korrigierte Matrixwerte

| Feature | Produkt | vorher | nachher | Grund |
|---|---|---|---|---|
| F10 | 360L | ja | teilweise | Co-Autoring belegt, Freigabeschritt nicht |
| F11 | BB | teilweise | n. v. | nur KI-Erzeugung von Testfragen belegt |
| F11 | OO | ja | teilweise | Fragenpool belegt, Typenvielfalt nicht |
| F19 | DOC | Add-on | n. v. | gebrandete App nur laut Drittquelle, nicht vom Hersteller verifiziert |
| F21 | LW | teilweise | n. v. | Foren nicht verifiziert |
| F25 | DOC | Add-on | n. v. | Gruppenarbeit nicht verifiziert |
| F34 | OO | ja | teilweise | Prüfcode und Gültigkeit nicht belegt |
| F35 | 360L | ja | n. v. | Challenge-Modus ist kein belegter zeitlich begrenzter Wettbewerb |
| F48 | BB | ja | teilweise | laut Hersteller keine studierendenseitigen KI-Assistenten |
| F52 | 360L | teilweise | n. v. | Action Mode laut Datensatz Roadmap, Status nicht verifiziert |
| F54 | MWP | n. v. | teilweise | anbieterneutrales KI-Subsystem im Datensatz belegt |
| F56 | MWP | n. v. | teilweise | KI-Subsystem standardmäßig aus, nicht getrennt buchbar |
| F62 | ABS | teilweise | n. v. | Webhooks oder iPaaS nicht belegt |
| F65 | CAN | teilweise | n. v. | Befund K09 nicht verifiziert |
| F67 | ABS | teilweise | n. v. | cmi5 nicht vom Hersteller bestätigt |
| F85 | DOC | ja | teilweise | nur Steuerberechnung belegt |
| F85 | LW | ja | teilweise | nur Steuerbehandlung belegt |
| F90 | ILI | teilweise | n. v. | WCAG-Konformitätsstufe nicht verifiziert |
| F90 | D2L | teilweise | n. v. | kriterienweise Ergebnisse nicht geprüft |
| F92 | BB | ja | teilweise | externe Audits 2022 und 2025, nicht je Release |
| F92 | TOT | ja | teilweise | ACR je Release, externe Prüfung nicht belegt |
| F95 | MWP | teilweise | n. v. | EU-Hosting über Partner nur Annahme |
| F95 | MC | teilweise | n. v. | Regionswahl nur laut nicht verifizierter Drittquelle |
| F95 | OLMS | teilweise | n. v. | EU-Region nicht verifiziert |
| F96 | ISP | ja | teilweise | Standort Deutschland belegt, Wählbarkeit nicht |
| F97 | PN-MVP, PN-R2 | ja | n. v. | kein Story-Bezug, Anbieterwahl offen |
| F98 | D2L | ja | n. v. | AVV/DPA im Befund nicht genannt |
| F98 | OO | teilweise | n. v. | AVV-Muster nicht verifiziert |
| F99 | PN-MVP, PN-R2 | ja | teilweise | Liste nur im Kundenportal (US-E19-009) |
| F102 | ISP | n. v. | ja | ISO 27001 laut Hersteller |
| F104 | ABS | nein | n. v. | Ausschluss nicht belegt |
| F107 | CAN | teilweise | n. v. | Befund K09 nicht verifiziert |
| F108 | LW | teilweise | n. v. | Preise nur aus nicht verifizierten Drittquellen |

Ergänzter offener Punkt: OP-4.09 (Abschnitt 8).
