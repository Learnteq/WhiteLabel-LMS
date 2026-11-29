# Phase 3: Warum bewerten Nutzer Moodle negativ? Top 30 Pain Points

Projekt: White-Label-LMS [PRODUKTNAME] von Learnteq auf unverändertem Moodle 5.0 bis 5.3 (Clean Core). Stand der Konsolidierung: 2026-11-14 (Abrufdatum aller Quellen). Maschinenlesbare Fassung: `data/cluster.json`.

## 1. Methodik und Quellenlage

- Datenbasis: 469 Einträge aus sechs Recherche-Dateien (`data/quellen-betrieb.json`, `-community`, `-peer`, `-reviews`, `-studien`, `-tracker`), 301 unterschiedliche URLs (normalisiert). Arten: Reviews, Artikel, Kennzahlen, Studien, Forenbeiträge, Tracker-Issues, Talks.
- Davon fließen 411 Einträge in die Gewichtung ein. 45 reine Kennzahlen (Sternebewertungen, SUS-Werte, Store-Daten) stehen in Abschnitt 2, 13 Gegenbefunde in Abschnitt 7.
- Alle Einträge wurden gelesen und manuell genau einem von 45 Themen zugeordnet. Die Themen sind die Kandidaten für Pain Points; die 30 mit dem höchsten Gewicht bilden die Top 30. Nach der adversarialen Prüfung vom 2026-11-14 wurden PP-22 und PP-29 mangels zwei unabhängiger Quellen herabgestuft (Abschnitt 6a) und durch PP-31 und PP-32 ersetzt; Details im Prüfprotokoll am Ende.
- Dubletten: 74 URLs kommen in mehreren Einträgen vor (z. B. die G2-Review-Seite in 25 Einträgen, die Capterra-Review-Seite in 21). Mehrere Einträge mit derselben URL zählen innerhalb eines Themas oder Clusters als eine Quelle. Inhaltliche Dubletten mit unterschiedlicher URL (gleiche Studie auf Verlags- und Repositoriumsseite) wurden im selben Thema zusammengeführt.
- Aktualität: aus dem Feld `noch_aktuell` der Quellen. In Moodle 5.x gelöste Punkte bleiben dokumentiert (Abschnitt 8), werden aber mit Faktor 0,2 abgewertet.
- Zitate: Wörtliche Zitate stammen ausschließlich aus dem Feld `zitat` der Quellen-Dateien (Art Snippet, also Suchmaschinen-Snippet oder abgerufener Text). Alle übrigen Aussagen sind Paraphrasen der Recherche.
- Story-IDs wurden gegen `docs/phase-1/stories.csv` geprüft; es werden nur existierende IDs genannt.

**Gewichtungsformel**

`Gewicht = H x S x A`

- H: Häufigkeit = Anzahl unabhängiger Quellen (distinkte, normalisierte URLs).
- S: mittlere Schwere der Einträge (1 gering, 2 mittel, 3 hoch).
- A: mittlerer Aktualitätsfaktor der Einträge: aktuell 1,0; teilweise 0,6; unklar 0,6 (konservativ wie teilweise); gelöst 0,2.
- Die Formel gilt identisch für Cluster (Rolle x Kategorie, Abschnitt 3) und Pain Points (Themen, Abschnitt 4).

**Einschränkung der Quellenlage**

- moodle.org (Foren, Plugin-Seiten), tracker.moodle.org, moodledev.io und docs.moodle.org waren aus der Rechercheumgebung gesperrt und wurden nicht umgangen. Aussagen zu diesen Domains beruhen nur auf Suchmaschinen-Snippets und sind nicht im Volltext geprüft. Teilweise verweisen Snippets auf tracker-old.moodle.org.
- Folge: Die Stimme der Admin- und Entwickler-Community (Foren, Tracker-Diskussionen) ist unterrepräsentiert; Review-Plattformen (G2, Capterra-Familie, TrustRadius, Gartner, PeerSpot) und Hochschulquellen sind überrepräsentiert.
- Review-Plattformen der Gartner-Familie (Capterra, GetApp, Software Advice) teilen sich einen Review-Pool; ihre Werte sind nicht unabhängig.
- Viele Quellen sind undatiert; das Quelldatum ist dann als "undatiert" angegeben. Werte von Plattformen sind Snapshots zum Abrufdatum 2026-11-14 und schwanken zwischen Seiten.

## 2. Kennzahlen

Alle Werte laut Quelle bzw. Such-Snippet zum Abrufdatum 2026-11-14. Bewertungsdurchschnitte nur mit Quelle.

| Kennzahl (Paraphrase der Quelle) | Beleg | Quelle | Quelldatum |
|---|---|---|---|
| G2 Durchschnitt 4,1 von 5 Sternen bei 448 Reviews (Snapshot laut Suchsnippet; andere G2-Seiten nennen 446 oder 447). | [reviews-01](https://www.g2.com/products/moodle/reviews) | G2 / Moodle Reviews (Suchsnippet) | undatiert |
| G2-Teilwerte: Ease of Setup 7,5 (164 Reviews), Ease of Admin 7,8 (161 Reviews), Quality of Support 7,6 (302 Reviews); ältere Snapshots 7,5/7,8/7,6 bei 160/158/299. | [reviews-02](https://www.g2.com/compare/moodle-vs-thought-industries) | G2 / Vergleichsseite Moodle vs Thought Industries | undatiert |
| G2-Teilwert Tracking & Reporting 7,2 (12 Reviews); auf einer anderen Vergleichsseite Analytics 7,0, laut G2-Zusammenfassung weniger intuitiv als Wettbewerber. | [reviews-04](https://www.g2.com/compare/learnupon-lms-vs-moodle) | G2 / Vergleichsseite LearnUpon vs Moodle | undatiert |
| Capterra 4,3 von 5 Sternen bei ca. 3.374 bis 3.389 Reviews (je nach Seite); Sentiment 86 % positiv, 12 % neutral, 2 % negativ; Kundenservice 4,0. | [reviews-05](https://capterra.com/p/80691/Moodle/reviews/) | Capterra / Moodle Reviews | 2026 (Seitentitel) |
| Capterra-KI-Themenanalyse: 'Outdated and confusing interface' mit 52 % negativen Nennungen bei 286 Reviews zu diesem Thema; dagegen 'umfassende LMS-Funktionen' 93 % positiv bei 234. | [reviews-06](https://www.capterra.com/p/80691/Moodle/) | Capterra / Moodle Produktseite | 2026 (Seitentitel) |
| Capterra DE zeigt 4,3 von 5 bei 3.386 Bewertungen (gleicher Pool wie international). | [reviews-07](https://www.capterra.com.de/software/80691/moodle) | Capterra Deutschland / Moodle | undatiert |
| GetApp 4,3 von 5 bei 3.389 Reviews; Benutzerfreundlichkeit 4,1, Kundensupport 4,0. Andere GetApp-Seite: 3,3 Tsd. Reviews, 68 % positiv. | [reviews-08](https://www.getapp.com/education-childcare-software/a/moodle/reviews/) | GetApp / Moodle Reviews | undatiert |
| Software Advice 4,3 von 5 bei 3.390 Reviews; Ease of use 4,1, Customer support 4,0, Value for money 4,4, Functionality 4,3; 2 Sterne: 59 Reviews (2 %), 1 Stern: 14 Reviews. | [reviews-09](https://www.softwareadvice.com/lms/moodle-profile/reviews) | Software Advice / Moodle Reviews | undatiert |
| Software Advice UK: 4,3 von 5 bei 3.387 Reviews (gleicher Gartner-Pool wie Capterra/GetApp). | [reviews-10](https://www.softwareadvice.co.uk/software/4321/moodle) | Software Advice UK / Moodle | undatiert |
| TrustRadius Score 8,1 von 10 bei 245 Reviews (Ergänzungsquelle außerhalb der Gartner-Familie). | [reviews-11](https://www.trustradius.com/products/moodle) | TrustRadius / Moodle | undatiert |
| TrustRadius Teilwert Learning reporting & analytics 7,8 (22 Ratings) gegenüber Kategoriedurchschnitt 8,6. | [reviews-12](https://www.trustradius.com/products/moodle/reviews/all) | TrustRadius / Moodle Reviews | undatiert |
| Trustpilot TrustScore 2 von 5 bei 31 Reviews; negative Reviews unbeantwortet. Kleine Stichprobe, überwiegend Endnutzer, nicht repräsentativ. | [reviews-13](https://www.trustpilot.com/review/moodle.org) | Trustpilot / moodle.org | undatiert |
| PeerSpot Durchschnitt 8,0 von 10 bei 29 bis 30 Reviews (überwiegend IT-/Admin-Rollen). | [reviews-14](https://www.peerspot.com/products/comparisons/moodle_vs_talentlms) | PeerSpot / Moodle vs TalentLMS | undatiert |
| Durchschnitt 4,2 Sterne aus 108 Ratings im Markt Corporate Learning Technologies (Stand laut Such-Snippet). | [peer-01](https://www.gartner.com/reviews/market/corporate-learning-technologies/vendor/moodle) | Gartner Peer Insights, Corporate Learning Technologies, Moodle | undatiert |
| Hochschul-LMS: Moodle 4,0 Sterne aus 75 Reviews, Canvas LMS 4,5 Sterne aus 84 Reviews. Moodle liegt im direkten Vergleich hinten. | [peer-02](https://www.gartner.com/reviews/market/higher-education-learning-management-systems/compare/product/moodle-vs-canvas-lms) | Gartner Peer Insights, Higher Education LMS, Vergleich Moodle vs Canvas LMS | undatiert |
| Laut Such-Snippet 4,1 Sterne aus 32 Ratings (andere Marktsegmentierung als die Corporate-Seite; Zahlen zwischen Gartner-Seiten widerspruechlich). | [peer-03](https://www.gartner.com/reviews/product/moodle) | Gartner Peer Insights, Produktseite Moodle | undatiert |
| Moodle 4,4 Sterne aus 29 Reviews, 83 Prozent Weiterempfehlungsbereitschaft (laut Such-Snippet). | [peer-04](https://www.gartner.com/reviews/market/corporate-learning-technologies/compare/intellek-vs-moodle) | Gartner Peer Insights, Vergleich Intellek vs Moodle | 2025 (Seitentitel) |
| TrustRadius-Score laut Snippet 8,7 von 10 aus 246 Reviews und Ratings; ein anderer Snapshot zeigt 7,6 von 10. Werte nicht konsistent. | [peer-05](https://www.trustradius.com/products/moodle) | TrustRadius, Moodle Produktseite | undatiert |
| PeerSpot: Moodle Durchschnitt 8,0 aus 29 Reviews; Mindshare in der Kategorie im August 2025 bei 9,3 Prozent nach 15,8 Prozent im Vorjahr (laut Such-Snippet einer PeerSpot-Vergleichsseite; genaue Unterseite nicht eindeutig). | [peer-06](https://www.peerspot.com/products/comparisons/moodle_vs_talentlms) | PeerSpot, Vergleich Moodle vs TalentLMS | 2025-08 (Mindshare-Stand) |
| Capterra: Moodle 4,3 Sterne aus 3.389 Reviews; Ease of Use 4,1 (niedrigster Teilwert neben Kundenservice 4,0 aus 2.150 Bewertungen). | [peer-07](https://www.capterra.com/compare/80691-127214/Moodle-vs-CANVAS) | Capterra, Vergleich Moodle vs Canvas | 2026 (Seitentitel) |
| Software Advice: 4,3 von 5 aus rund 3.390 Reviews; Teilwerte Benutzerfreundlichkeit 4,1, Kundensupport 4,0, Preis-Leistung 4,4, Funktionalitaet 4,3. Bedienbarkeit und Support sind die schwaechsten Dimensionen. | [peer-08](https://www.softwareadvice.com/lms/moodle-profile/reviews) | Software Advice, Moodle Reviews | 2026 (Seitentitel) |
| Verteilung laut Snippet: 49 Prozent 5-Sterne-Bewertungen, 2 Prozent 2-Sterne-Bewertungen. | [peer-09](https://www.softwareadvice.de/software/4321/moodle) | Software Advice Deutschland, Moodle | undatiert |
| Artikel nennt fuer Moodle 4,1 von 5 auf G2 (Wert von Drittquelle zitiert, G2 selbst nicht abrufbar). Anderer Snapshot nennt 448 G2-Reviews. | [peer-10](https://freshlearn.com/blog/moodle-alternatives/) | FreshLearn Blog: Best Moodle Alternatives (Anbieterbias: Wettbewerber) | 2025 bis 2026 (laut Suchergebnis) |
| OMR Reviews (DACH): Moodle Workplace 3,8 von 5 aus nur 3 Bewertungen; keine Preisangaben. Keine eigene Seite fuer Moodle LMS gefunden. Stichprobe zu klein fuer Aussagen. | [peer-11](https://omr.com/de/reviews/product/moodle-workplace) | OMR Reviews, Moodle Workplace | undatiert |
| TrustScore 2,1 von 5 aus 31 Bewertungen; Unternehmen laedt nicht aktiv zu Bewertungen ein, daher nicht repraesentativ (eher Endnutzer-Frust). | [peer-12](https://www.trustpilot.com/review/moodle.net) | Trustpilot, moodle.net | undatiert |
| 31 Bewertungen; Such-Snapshots widersprechen sich (TrustScore 2 von 5 mit Hinweis, dass auf negative Bewertungen nicht geantwortet wird, versus 4 von 5). | [peer-13](https://www.trustpilot.com/review/moodle.org) | Trustpilot, moodle.org | undatiert |
| SUS-Bewertung einer Moodle-Instanz mit 120 Studierenden: Journalfassung nennt 71,52 (Kategorie C+); eine andere Fassung nennt 94,42. Werte widerspruechlich, nur mit Vorbehalt nutzbar. | [peer-15](https://journal-isi.org/index.php/isi/article/download/750/373) | Studie: A Statistical Analysis of SUS Evaluations in Online Learning Platform (Journal ISI) | 2024-06 |
| TrustScore 2 von 5 bei 31 Bewertungen; Unternehmen lädt keine Kunden ein, daher wenig repräsentativ. | [community-13](https://www.trustpilot.com/review/moodle.net) | Trustpilot moodle.com / moodle.net (TrustScore) | Stand bei Abruf |
| Gesamtbewertung 4,3 von 5 bei 3.391 Reviews. | [community-18](https://www.softwareadvice.com/lms/moodle-profile/reviews) | Software Advice: Moodle Gesamtbewertung | Stand bei Abruf |
| Gesamt 4,3 von 5, Ease of Use 4,1 bei 3.388 Reviews. | [community-21](https://capterra.com/p/80691/Moodle/reviews/) | Capterra: Moodle Reviews (USA) | 2026-11-09 (Seitenstand) |
| Canvas liegt bei 4,6 von 5 mit 4.308 Reviews und damit über Moodle. | [community-22](https://www.capterra.com/p/80691/Moodle/alternatives/) | Capterra: Vergleichswert Canvas | Stand bei Abruf |
| Durchschnitt 4,1 von 5 bei 448 Reviews. | [community-26](https://www.g2.com/products/Moodle/reviews) | G2: Moodle Reviews | Stand bei Abruf |
| Ease of Use 7,7 (384 Reviews) gegenüber 8,2 bei Learning Pool (120 Reviews). | [community-27](https://www.g2.com/compare/learning-pool-platform-vs-moodle) | G2: Vergleich Learning Pool vs Moodle | Stand bei Abruf |
| Google Play: 4,54 Sterne bei 196,1 Tsd. Bewertungen. | [community-32](https://appgoblin.info/apps/com.moodle.moodlemobile) | AppGoblin: Moodle App (com.moodle.moodlemobile) | 2026-01-09 (Store-Stand) |
| Workplace-App deutlich schwächer: 3,94 Sterne bei 320 Bewertungen. | [community-33](https://appgoblin.info/apps/com.moodle.workplace) | AppGoblin: Moodle Workplace App | 2025-07-25 (Store-Stand) |
| 600 Studierende: 68,4 % nutzen WhatsApp, nur 23,6 % Moodle für Austausch. | [community-55](https://scite.ai/authors/parmeswar-ramkissoon-RZNVVW) | Ramkissoon et al.: Studie Mauritius, WhatsApp vs. Moodle | undatiert |
| SUS-Mittelwert 71,52 (SD 16,18) bei 120 Studierenden, Note C+: akzeptabel, aber deutliche Verbesserung nötig. | [community-59](https://doaj.org/article/b8e1613ad77a443fb8c804bbb7844a2c) | Suria et al.: SUS Evaluation Online Learning Platform (JISI) | 2024-06 |
| MUA-Voting Cycle 3: Platz 1 Review Moodle User Experience mit 640 Votes, Platz 2 Improve the Calendar Interface mit 600 Votes. Zeigt, dass UX der Top-Wunsch der zahlenden Mitglieder war. MUA wurde Ende 2024 aufgelöst, Nachfolger ist die Product Advisory Group. | [tracker-31](https://indico.cern.ch/event/1257438/contributions/5727527/attachments/2802848/4890264/2024-Japan%20PAG%20presentation-0216-final.pdf) | Moodle Users Association: Cycle-3-Voting (Präsentation, Snippet) | 2024-02 (Präsentation; Voting älter) |
| 120 Studierende, mittlerer SUS 71,52, Kategorie C+: akzeptabel, aber deutlicher Verbesserungsbedarf. | [tracker-65](https://doaj.org/article/b8e1613ad77a443fb8c804bbb7844a2c) | Suria 2024 (JISI): SUS-Studie Universität Indonesien (Snippet) | 2024-06 |
| Gesamt-SUS 57,57 bei 2.267 Studierenden einer staatlichen Universität: niedriger Akzeptanzbereich, Note E, Adjektiv OK. | [tracker-66](https://journals.itb.ac.id/index.php/sostek/article/view/27162/7321) | ITB Journal 2026: SUS-Studie mit 2.267 Erstsemestern (Snippet) | 2026 |
| Über alle Märkte 108 Reviews mit Durchschnitt 4,2; Corporate Learning 4,3 bei 30 Reviews. | [tracker-73](https://www.gartner.com/reviews/vendor/moodle) | Gartner Peer Insights: Moodle (Snippet) | 2026 (Snapshot) |
| SUS-Mittelwert 71,52 bei 120 Studierenden für eine Moodle-basierte Hochschulplattform, Note C+ nach Sauro/Lewis: akzeptabel, aber mit deutlichem Verbesserungsbedarf. | [studien-01](https://doaj.org/article/b8e1613ad77a443fb8c804bbb7844a2c) | Suria, Journal of Information Systems and Informatics: Statistical Analysis of SUS Evaluations in Online Learning Platform | 2024-06 |
| SUS allein reicht nicht, um Akzeptanz und Zufriedenheit Lehrender mit Moodle zu messen; Ergebnisse der Lehrenden weichen von Studierendenstudien ab. | [studien-05](https://univ-soukahras.dz/storage/eprints/2016-1-6017f.pdf) | Harrati et al., SUS-Studie mit Hochschullehrenden zu Moodle (univ-soukahras.dz) | 2016 |
| Moodle erreichte im 320-Punkte-Bewertungsraster nur 53 % gesamt und 69 % der sehr wichtigen Kriterien; Canvas 88 %, Blackboard 86 %. Ergebnis führte zum Wechsel zu Canvas. | [studien-06](https://www.clarku.edu/information-technology-services/learn-about-its/projects/lms-evaluation-and-transition-project/) | Clark University ITS: Canvas at Clark (LMS Evaluation and Transition Project) | undatiert (Evaluation Herbst 2021, Wechsel Frühjahr 2023) |
| Gesamtzufriedenheit Lehrender mit dem LMS: 60 % (2014), 59 % (2015), 67 % (2017) zufrieden oder sehr zufrieden. LMS-übergreifend. | [studien-20](https://www.educause.edu/ecar/research-publications/ecar-study-of-faculty-and-information-technology/2017/lms) | EDUCAUSE ECAR Study of Faculty and IT 2017: LMS | 2017 |
| IT-Verantwortliche überschätzen die Zufriedenheit Lehrender deutlich; sie glaubten, 92 % seien zufrieden. | [studien-21](https://www.insidehighered.com/node/60944) | Inside Higher Ed: Bericht zu EDUCAUSE-Daten | undatiert (Daten 2014 bis 2017) |
| 15.398 Studierende an 30 UK-Anbietern: 86 % bewerten die digitale Lernumgebung überdurchschnittlich; nicht nach LMS-Produkt getrennt. | [studien-23](https://digitalinsights.jisc.ac.uk/reports-and-briefings/our-reports/2024-25-uk-higher-education-students-digital-experience-insights-survey-findings/) | Jisc: 2024/25 UK HE students digital experience insights survey | 2025 |
| Moodle LMS hat eine WCAG-2.2-AA-Konformitätserklärung (GrackleDocs, Oktober 2025) für 4.5, 5.0, 5.1; Akkreditierung läuft nach 12 Monaten ab und wird jährlich erneuert. | [studien-52](https://moodle.com/accessibility/lms-vpat) | moodle.com: Moodle LMS VPAT / Moodle Developer Accessibility Policy (moodledev.io, via Suche) | 2025-10-10 |
| Frühere Fassung auf Basis 4.2: WCAG 2.1 AA extern geprüft, WCAG-2.2-Kriterien nur intern in gutem Glauben bewertet. | [studien-54](https://docs.moodle.org/403/en/VPAT) | Moodle Docs VPAT (frühere Fassung), via Suche | 2024-02 |
| Moodle App am 7. April 2025 für WCAG 2.2 AA akkreditiert. | [studien-55](https://docs.moodle.org/503/en/Moodle_app_VPAT) | Moodle Docs: Moodle app VPAT, via Suche | 2025-04-07 |
| Moodle App laut Bericht September 2026: 4,51 von 5 bei 213.100 Bewertungen. | [studien-64](https://marlvel.ai/apps/moodle-1) | Marlvel.ai: Moodle App Report | 2026-09 |
| G2-Gesamtbewertung 4,1 von 5 bei rund 447 bis 448 Reviews (laut Such-Snippet, Seitentitel nennt 447). | [betrieb-63](https://www.g2.com/products/moodle/reviews_and_filters) | G2: Moodle Reviews (Kennzahl Bewertung) | undatiert |
| Anzahl Reviews auf Softwarefinder: 533 (Bewertungsdurchschnitt im Snippet nicht genannt). | [betrieb-64](https://softwarefinder.com/lms/moodle-software/reviews?page=16) | Softwarefinder: Moodle Software Reviews (Kennzahl) | undatiert |

Lesart: Die Gesamtsterne liegen auf den großen Plattformen im Bereich 4,1 bis 4,3 von 5 (G2, Capterra-Familie), die Teilwerte für Bedienbarkeit und Support sind jeweils die niedrigsten Teilwerte (Capterra/GetApp/Software Advice: Benutzerfreundlichkeit 4,1, Support 4,0). Endnutzernahe Kanäle (Trustpilot, 31 Bewertungen) liegen bei 2 von 5, sind aber nicht repräsentativ. Die negative Wahrnehmung konzentriert sich damit auf Bedienbarkeit, Optik und Betrieb, nicht auf den Funktionsumfang (reviews-06: umfassende LMS-Funktionen 93 % positiv).

## 3. Heatmap Rolle x Kategorie (Cluster-Gewichte)

Zellwert = Cluster-Gewicht (H x S x A). Leere Zelle: keine Quelle. Fett: Gewicht ab 10. Rolle "unbekannt" = Review-Zusammenfassungen ohne Rollenangabe.

| Rolle | Administration | Barrierefreiheit | Bewertung | Design | Integration | Kommunikation | Kurserstellung | Mobile | Navigation | Performance | Plugin-Wildwuchs | Reporting | Sonstiges | Support/Doku | Updates | Summe |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| Lernende |  | **10,20** | **18,20** | **14,36** |  | **22,94** | 5,40 | **24,35** | **19,80** | **16,08** |  |  | 1,00 | 4,00 | 4,40 | 140,73 |
| Lehrende | 1,00 |  | **22,04** | **11,02** | 4,40 | 5,60 | 6,51 | 2,00 | 5,13 | 9,12 |  | 3,00 | 1,20 |  | 1,80 | 72,82 |
| Kursautoren |  | 3,91 |  | 0,60 |  |  | **27,04** |  |  |  |  |  |  |  |  | 31,55 |
| Admin | **17,92** |  |  | 3,20 | 3,20 |  |  |  | 2,00 | 3,00 | **25,09** | 5,33 | 1,20 | 5,40 | **29,48** | 95,82 |
| Betreiber | 9,20 | 2,00 |  |  | 2,00 |  |  | 2,40 | 1,20 | **26,99** | **14,17** |  |  | 1,00 | **39,72** | 98,68 |
| Management | 5,20 |  | 3,00 | 3,20 | 2,00 |  | 4,00 | 1,80 |  | 1,80 | 1,00 | 6,43 | **26,71** | 2,00 |  | 57,14 |
| Entwickler | 1,20 |  |  | 6,00 |  |  |  |  | 1,20 |  | 6,62 |  | 2,00 | 2,40 | 4,90 | 24,32 |
| unbekannt | 4,00 |  | 1,20 | **18,67** |  | 0,60 |  | 3,00 | **10,50** | 9,77 | 2,00 | 0,60 | 2,40 | 6,00 | 1,00 | 59,74 |

Stärkste Cluster:

| Rang | Rolle | Kategorie | Quellen | Schwere | Aktualität | Gewicht |
|---|---|---|---|---|---|---|
| 1 | Betreiber | Updates | 20 | 2,17 | 0,92 | 39,72 |
| 2 | Admin | Updates | 15 | 2,31 | 0,85 | 29,48 |
| 3 | Kursautoren | Kurserstellung | 19 | 1,86 | 0,76 | 27,04 |
| 4 | Betreiber | Performance | 14 | 2,11 | 0,92 | 26,99 |
| 5 | Management | Sonstiges | 12 | 2,54 | 0,88 | 26,71 |
| 6 | Admin | Plugin-Wildwuchs | 12 | 2,38 | 0,88 | 25,09 |
| 7 | Lernende | Mobile | 15 | 2,00 | 0,81 | 24,35 |
| 8 | Lernende | Kommunikation | 15 | 2,00 | 0,76 | 22,94 |
| 9 | Lehrende | Bewertung | 17 | 1,89 | 0,68 | 22,04 |
| 10 | Lernende | Navigation | 14 | 1,95 | 0,73 | 19,80 |
| 11 | unbekannt | Design | 12 | 2,00 | 0,78 | 18,67 |
| 12 | Lernende | Bewertung | 9 | 2,33 | 0,87 | 18,20 |
| 13 | Admin | Administration | 10 | 2,13 | 0,84 | 17,92 |
| 14 | Lernende | Performance | 8 | 2,44 | 0,82 | 16,08 |
| 15 | Lernende | Design | 9 | 2,10 | 0,76 | 14,36 |

Alle Cluster mit Belegen stehen in `data/cluster.json` unter `cluster`.

## 4. Top 30 Pain Points

| Rang | ID | Titel | Rollen | Quellen | Gewicht | Lösungstyp | Story-IDs |
|---|---|---|---|---|---|---|---|
| 1 | PP-01 | Ausfälle und Abstürze bei Lastspitzen, besonders in Prüfungen | Lernende, Lehrende, Admin, Betreiber | 24 | 47,80 | SaaS-Betrieb, Default-Konfiguration, Doku | US-E23-010, US-E23-001, US-E23-007 |
| 2 | PP-02 | Upgrades sind manuell, riskant und personalintensiv | Lernende, Admin, Betreiber | 26 | 45,11 | SaaS-Betrieb, Doku | US-E23-004, US-E23-005, US-E23-006, US-E23-009, US-E23-002, US-E29-007, US-E20-006 |
| 3 | PP-03 | Drittanbieter-Plugins brechen oder blockieren Upgrades | Admin, Betreiber, Entwickler | 17 | 34,25 | Plugin, SaaS-Betrieb, Doku | US-E29-006, US-E29-007, US-E29-012, US-E29-016, US-E23-004, US-E23-005, US-E23-006, US-E14-005 |
| 4 | PP-04 | Veraltete, unattraktive Oberfläche | Lernende, Lehrende, Admin, Management, Entwickler | 21 | 29,47 | Theme-Einstellung, Default-Konfiguration | US-E12-001, US-E12-006, US-E12-007, US-E12-003, US-E29-014 |
| 5 | PP-05 | Institutionen wechseln, weil Moodle als nicht mehr zeitgemäß gilt | Betreiber, Management | 11 | 27,45 | SaaS-Betrieb, Doku | US-E29-014, US-E20-007, US-E12-007 |
| 6 | PP-06 | Mobile App unzuverlässig: Login, Abstürze, Funktionslücken | Lernende, Betreiber | 15 | 23,65 | Plugin, SaaS-Betrieb, Default-Konfiguration | US-E04-003, US-E04-004, US-E04-005, US-E04-006, US-E04-011, US-E04-008 |
| 7 | PP-07 | Kurserstellung ist aufwendig und entwicklerlastig | Lehrende, Kursautoren, Management | 14 | 22,38 | Theme-Einstellung, Plugin, Default-Konfiguration | US-E05-003, US-E05-004, US-E05-005, US-E05-009, US-E05-011, US-E05-001 |
| 8 | PP-08 | Bewertungsbuch ist verwirrend und fehleranfällig | Lehrende | 15 | 20,90 | Theme-Einstellung, Default-Konfiguration, Plugin | US-E06-010, US-E06-009, US-E02-006 |
| 9 | PP-09 | Verzeichnisumbau /public in 5.1 zerstört Installationen | Betreiber | 8 | 19,56 | SaaS-Betrieb, Doku | US-E20-006, US-E20-007, US-E23-012, US-E29-007 |
| 10 | PP-10 | Inhalte schwer auffindbar, zu viele Klicks | Lernende, Lehrende, Betreiber | 13 | 18,12 | Theme-Einstellung, Plugin | US-E02-001, US-E02-002, US-E02-004, US-E02-005, US-E02-009, US-E03-001, US-E03-009 |
| 11 | PP-11 | Kommunikation und Kollaboration finden außerhalb von Moodle statt | Lernende, Lehrende | 11 | 15,93 | Theme-Einstellung, Plugin | US-E09-006, US-E09-008, US-E09-009, US-E09-001, US-E17-010 |
| 12 | PP-12 | Benachrichtigungen kommen zu spät, zu viel oder gar nicht | Lernende, Lehrende, Betreiber | 10 | 15,20 | Theme-Einstellung, Plugin, SaaS-Betrieb, Default-Konfiguration | US-E02-011, US-E02-002, US-E04-007, US-E08-008, US-E11-004, US-E23-001 |
| 13 | PP-13 | Abhängigkeit von vielen, teils verwaisten Community-Plugins | Admin, Betreiber, Entwickler | 9 | 14,90 | Plugin, Default-Konfiguration, SaaS-Betrieb | US-E14-004, US-E14-005, US-E28-010, US-E18-010, US-E29-006, US-E29-009 |
| 14 | PP-14 | Siteweites Reporting schwach, Plugins nötig | Lehrende, Admin, Management | 13 | 13,67 | Plugin, Default-Konfiguration | US-E10-001, US-E10-002, US-E10-003, US-E10-005, US-E10-006, US-E10-007, US-E28-008 |
| 15 | PP-15 | Uneinheitliche Kursräume zwischen Lehrenden und Fachbereichen | Lernende, Management | 7 | 13,38 | Plugin, Theme-Einstellung, Default-Konfiguration | US-E05-001, US-E05-002, US-E13-005, US-E02-009, US-E12-006 |
| 16 | PP-16 | Steile Lernkurve und überwältigende Funktionsfülle | Lehrende, Management | 7 | 11,76 | Default-Konfiguration, Plugin, Onboarding | US-E14-004, US-E14-006, US-E12-007, US-E01-005, US-E14-003 |
| 17 | PP-17 | Ersteinrichtung und Hosting erfordern technisches Spezialwissen | Admin, Betreiber | 6 | 11,20 | SaaS-Betrieb, Onboarding | US-E21-001, US-E21-003, US-E21-006, US-E21-009, US-E14-001, US-E20-006 |
| 18 | PP-18 | Prüfungen: Session-Timeout, Timer und Verbindungsabbruch kosten Antworten | Lernende | 5 | 10,92 | Default-Konfiguration, Theme-Einstellung, Doku | US-E06-014, US-E23-010 |
| 19 | PP-19 | Lernende verstehen Abgabe- und Notenstatus nicht | Lernende | 5 | 10,12 | Theme-Einstellung, Plugin, Default-Konfiguration | US-E02-002, US-E03-003, US-E06-007 |
| 20 | PP-20 | Kostenlose Lizenz, aber hohe Gesamtkosten für Betrieb und Personal | Betreiber, Management | 5 | 10,00 | SaaS-Betrieb | US-E22-001, US-E22-002, US-E22-005, US-E22-008, US-E21-001 |
| 21 | PP-21 | Kein erreichbarer Hersteller-Support | Admin, Management | 5 | 10,00 | SaaS-Betrieb, Doku | US-E24-007, US-E23-007, US-E14-015 |
| 22 | PP-23 | Administration ist unübersichtlich: hunderte Einstellungen ohne Ordnung | Admin, Management, Entwickler | 6 | 9,60 | Plugin, Default-Konfiguration, Onboarding | US-E14-001, US-E14-002, US-E14-003, US-E14-013, US-E14-015, US-E14-007 |
| 23 | PP-24 | Träge Oberfläche bei schwacher Verbindung und hohem Datenverbrauch | Lernende, Lehrende | 7 | 9,29 | Theme-Einstellung, SaaS-Betrieb | US-E12-009, US-E04-009, US-E19-007, US-E23-001 |
| 24 | PP-25 | Barrieren für Screenreader- und Tastaturnutzende | Lernende, Betreiber | 7 | 9,20 | Theme-Einstellung, Plugin, Doku | US-E18-001, US-E18-002, US-E18-003, US-E18-005, US-E18-006, US-E18-010 |
| 25 | PP-26 | Performance hängt von Experten-Tuning ab | Admin, Betreiber | 6 | 8,83 | SaaS-Betrieb, Default-Konfiguration, Doku | US-E23-001, US-E23-010, US-E23-012, US-E20-006, US-E12-009 |
| 26 | PP-27 | Kursqualität hängt vom Können der Lehrenden ab | Lernende, Kursautoren | 5 | 8,33 | Plugin, Onboarding, Doku | US-E05-001, US-E05-007, US-E01-007, US-E05-008 |
| 27 | PP-28 | Keine Einführung für Lernende und Lehrende | Lernende, Lehrende | 4 | 7,00 | Onboarding, Plugin | US-E01-005, US-E01-007, US-E14-015, US-E18-011 |
| 28 | PP-30 | Sekundärnavigation und More-Menü verstecken Funktionen | Lernende, Lehrende, Admin, Entwickler | 5 | 6,80 | Theme-Einstellung, Default-Konfiguration | US-E02-004, US-E02-009, US-E05-004 |
| 29 | PP-31 | Lange Kursseiten und große Karten erzwingen Scrollen | Lernende, Kursautoren | 5 | 6,12 | Theme-Einstellung, Default-Konfiguration | US-E03-002, US-E03-009, US-E12-001, US-E12-006 |
| 30 | PP-32 | Autorenwerkzeuge nicht barrierefrei, Prüfung lückenhaft | Kursautoren, Lernende | 3 | 5,77 | Default-Konfiguration, Plugin, Theme-Einstellung | US-E05-006, US-E18-009, US-E13-009, US-E18-010 |

## 5. Pain Points im Detail

Legende Belege: Quellen-ID als Link, Quelle, Quelldatum, Aktualität laut Recherche; Abruf jeweils 2026-11-14.

### PP-01: Ausfälle und Abstürze bei Lastspitzen, besonders in Prüfungen

- Rang 1, Gewicht 47,80 (Quellen 24, mittlere Schwere 2,54)
- Rollen: Lernende, Lehrende, Admin, Betreiber; Kategorie: Performance
- Lösungstyp: SaaS-Betrieb, Default-Konfiguration, Doku
- Story-IDs: US-E23-010, US-E23-001, US-E23-007

**Beschreibung.** Zum Semesterstart, vor Abgabefristen und in Online-Prüfungen brechen Instanzen ein (z. B. Drosselung auf ca. 200 aktive Nutzende pro Minute, mehrtägige Störungen 2025, Prüfungen mussten neu terminiert werden); Hochschulen raten zu versetzten Startzeiten oder eigenen Prüfungsinstanzen; Nutzer berichten verlorene Eingaben.

> "Bei Teilnahmezahlen von deutlich über 300 Personen ist damit zu rechnen, dass Lastspitzen beim Prüfungsstart und -ende auftreten." (wörtlich laut Snippet, [betrieb-48](https://uni-due.de/zim/services/moodle-pruefung))

**Ursache in Moodle.** Fakt (betrieb-48, betrieb-51): Lastspitzen ab deutlich über 300 Prüfungsteilnehmenden, eigene Prüfungsinstanzen je Fakultät. Annahme: Ursache ist meist unterdimensionierte oder nicht elastische Infrastruktur beim Betreiber, nicht der Moodle-Code allein; die Wahrnehmung trifft aber das Produkt.

**Lösung in [PRODUKTNAME].** Automatische Skalierung bei Lastspitzen, Monitoring mit Alarmierung, öffentliche Statusseite; Hinweis an Lehrende im Testformular bei großen zeitgleichen Prüfungen (über offiziellen Formular-Callback eines Plugins, ohne Kernänderung); Lasttests als Teil der Release-Abnahme.

**Lücke im Backlog.** Neue Story: Prüfungstermine mit erwarteter Teilnehmerzahl anmelden, damit Kapazität vorab reserviert wird (Persona P02, Epic E23).

**Belege**

- [betrieb-48](https://uni-due.de/zim/services/moodle-pruefung): Bei Online-Klausuren mit deutlich über 300 Teilnehmenden treten Lastspitzen bei Start und Ende auf. (Universität Duisburg-Essen ZIM: Moodle-Prüfung, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-49](https://it.ajman.ac.ae/docs/guidelines-for-creating-final-exams-in-moodle): Hochschule rät, Prüfungen nicht exakt zur vollen Stunde zu starten, um gleichzeitige Serverlast zu senken. (Ajman University IT: Guidelines for Creating Midterm/Final Exams in Moodle, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-50](https://city-uk-ett.libguides.com/staff/moodle/quiz/performance-concurrent): Statt gleichzeitiger Prüfungen wird ein vier- bis sechsstündiges Zeitfenster empfohlen, damit Studierende zeitversetzt zugreifen; didaktischer Workaround für Lastgrenzen. (City, University of London LibGuide: Quiz performance concurrent, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-51](https://www.unifr.ch/it/de/assets/public/documents/EnseignementApprentissage/DIT_NTE_Moodle_Pruefungen-3.pdf): Die Universität betreibt pro Fakultät eigene Moodle-Prüfungsinstanzen; Prüfungslast wird über separate Instanzen abgefangen. (Universität Freiburg (CH) DIT: Moodle-Prüfungen, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-52](https://moodle.org/mod/forum/discuss.php?d=149959): Diskussion über größere Produktivinstanz, separate Quiz-Instanz oder getrennte DB-Server für Prüfungsphasen, ohne klare Empfehlung. ALTE QUELLE (Thread-ID deutet auf ca. 2010). (moodle.org Forum: Quizzes performance on exams period, undatiert, Abruf 2026-11-14, teilweise)
- [betrieb-53](https://door.donau-uni.ac.at/o:1393): Verweis auf einen fnma-Artikel "Too much to ask for" über einen während einer Prüfung überlasteten Moodle-Server; Inhalt nicht abrufbar. (Donau-Universität Krems Repositorium o:1393, undatiert, Abruf 2026-11-14, unklar)
- [betrieb-55](https://www.leuphana.de/lehre/pruefen/e-klausuren/e-klausuren-mit-moodle.html): E-Klausuren erfordern einen eigenen, beim Lehrservice zu beantragenden Prüfungskurs; organisatorischer Mehraufwand. (Leuphana Universität: E-Klausuren mit Moodle, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-67](https://uni-due.de/zim/services/moodle-pruefung): Kennzahl: ab deutlich über 300 gleichzeitigen Prüfungsteilnehmenden werden Lastspitzen erwartet. (Universität Duisburg-Essen ZIM (Kennzahl Lastschwelle), undatiert, Abruf 2026-11-14, unklar)
- [community-17](https://www.softwareadvice.com/lms/moodle-profile/reviews): Mehrere Reviews: Moodle stürzt beim Laden ab, Eingaben werden nicht gespeichert oder gehen verloren. (Software Advice: Moodle Reviews, undatiert, Abruf 2026-11-14, unklar)
- [community-23](https://www.capterra.com/p/80691/Moodle/reviews/5098519/): Laut Zusammenfassung stören Bugs den Arbeitsablauf: Abstürze, verlorene Arbeit, unzuverlässige Abgaben. (Capterra: KI-Zusammenfassung der Moodle-Reviews, Stand bei Abruf, Abruf 2026-11-14, unklar)
- [community-42](https://studies.helsinki.fi/instructions/news/problems-moodle-persist-we-apologise-challenging-start-academic-year): Semesterstart-Ausfall: Last begrenzt auf ca. 200 aktive Nutzende pro Minute, Lösung erst nach Clusterumbau am 17.09.2025. (University of Helsinki: Problems with Moodle persist, 2025-09, Abruf 2026-11-14, aktuell)
- [community-43](https://www.news4teachers.de/2021/01/schulplattform-bricht-zum-schulstart-zusammen-mal-wieder/): Moodle-Ausfälle in Baden-Württemberg zum Schulstart; Rektorin berichtet, Kinder konnten sich nicht anmelden. (news4teachers: Schulplattform bricht pünktlich zum Schulstart zusammen, 2021-01, Abruf 2026-11-14, teilweise)
- [community-44](https://www.news4teachers.de/2021/01/es-ruckelt-gewaltig-schulplattformen-gehen-unter-dem-ansturm-in-die-knie-millionen-von-lehrern-eltern-und-schueler-sind-genervt/): Moodle-basierte Plattform mebis (Bayern) war störanfällig und ging zu Stoßzeiten in die Knie. (news4teachers: Es ruckelt gewaltig, Schulplattformen gehen in die Knie, 2021-01, Abruf 2026-11-14, teilweise)
- [community-50](https://hilltopmonitor.jewell.edu/opinion-it-was-time-for-moodle-to-go/): Autor/in berichtet häufige Komplettabstürze und hält jede Alternative für besser. (Hilltop Monitor (William Jewell College): It was time for Moodle to go, undatiert, Abruf 2026-11-14, unklar)
- [peer-41](https://www.peerspot.com/products/moodle-pros-and-cons): Einschraenkungen bei der Skalierbarkeit beeintraechtigen die Leistungsfaehigkeit. Andere PeerSpot-Reviewer bewerten Skalierbarkeit dagegen gut. (PeerSpot, Moodle Pros and Cons, undatiert, Abruf 2026-11-14, teilweise)
- [peer-52](https://www.capterra.com/p/80691/Moodle/reviews/?page=17): Gelegentlich langsame Ladezeiten, besonders unter Spitzenlast vor Abgabefristen. (Capterra, Moodle Reviews Seite 17, undatiert, Abruf 2026-11-14, teilweise)
- [peer-74](https://softwarefinder.com/lms/moodle-software/reviews?page=16): Software verkrafte hohen Traffic nicht und stuerze ab und zu ab. (Software Finder, Moodle Reviews, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-47](https://capterra.com/p/80691/Moodle/reviews/): Gelegentlich langsame Ladezeiten, besonders zu Spitzenzeiten vor Abgabefristen. (Capterra / Moodle Reviews (Lernende), undatiert, Abruf 2026-11-14, aktuell)
- [reviews-48](https://www.capterra.com/p/80691/Moodle/reviews/?page=8): Bei vielen Nutzern hört der Server auf zu funktionieren, niemand kann Moodle öffnen, bis es repariert ist. (Capterra / Moodle Reviews S. 8, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-49](https://www.capterra.com/p/80691/Moodle/reviews/?page=8): Zeitweise Fehler oder Absturz der Seite. (Capterra / Moodle Reviews S. 8, undatiert, Abruf 2026-11-14, unklar)
- [reviews-50](https://www.g2.com/products/moodle/reviews): Moodle ist zeitweise langsam und unzuverlässig; häufige Ausfallzeiten. (G2 / Moodle Reviews (Suchsnippet), undatiert, Abruf 2026-11-14, unklar)
- [studien-65](https://helpdesk.it.helsinki.fi/en/news/moodle-service-disruption-status-update-9-september-2025): Länger andauernde Störung: Last wurde auf etwa 200 aktive Nutzende pro Minute und 2.000 pro 15 Minuten begrenzt; Fix am 17. September. (University of Helsinki Helpdesk: Moodle service disruption status update, 2025-09-09, Abruf 2026-11-14, aktuell)
- [studien-66](https://tc.pef.czu.cz/en/moodle-outage-in-early-june-2025-affected-testing/): Zwei Ausfälle während Prüfungszeiten beeinträchtigten Studierende in Tests erheblich. (Czech University of Life Sciences Prague: Moodle outage in early June 2025 affected testing, 2025-06, Abruf 2026-11-14, aktuell)
- [studien-67](https://its.inside.tru.ca/?p=1496): Laufende Störung beim Moodle-Zugang; Studierende mit Moodle-Prüfungen an diesem Tag mussten diese neu terminieren lassen. (Thompson Rivers University ITS: Moodle-Störung, 2025-11-20, Abruf 2026-11-14, aktuell)
- [studien-68](https://pingoru.io/providers/athabasca-university/incidents/1976995): Größerer Vorfall mit Moodle Marker und Studierendendiensten dauerte 5 Tage 5 Stunden (Status-Tracker). (Pingoru: Athabasca University incident, 2025-01, Abruf 2026-11-14, aktuell)
- [studien-69](https://uni-potsdam.de/en/zim/news/detail/2025-04-09-info-disruption-to-examup-openup-and-moodle-efp): Technische Störung mehrerer Moodle-Instanzen inklusive Prüfungs-Moodle. (Universität Potsdam ZIM: Störung Exam.UP, Open.UP und Moodle-EFP, 2025-04-09, Abruf 2026-11-14, aktuell)

### PP-02: Upgrades sind manuell, riskant und personalintensiv

- Rang 2, Gewicht 45,11 (Quellen 26, mittlere Schwere 2,03)
- Rollen: Lernende, Admin, Betreiber; Kategorie: Updates
- Lösungstyp: SaaS-Betrieb, Doku
- Story-IDs: US-E23-004, US-E23-005, US-E23-006, US-E23-009, US-E23-002, US-E29-007, US-E20-006

**Beschreibung.** Upgrades erfordern viele manuelle Schritte (Backup, Testkopie, Plugin-Abgleich, Zwischenversionen), scheitern bei Panel-Installern, müssen teils zurückgerollt werden und binden mehrere Abteilungen; der Halbjahreszyklus mit kurzen Supportfenstern erzwingt sie dennoch regelmäßig.

> "likely to be more reliable, particularly for large sites" (wörtlich laut Snippet, [betrieb-11](https://docs.moodle.org/405/en/How_to_upgrade))

**Ursache in Moodle.** Fakt (betrieb-16, betrieb-15, tracker-41, tracker-42): Empfehlung zur Testkopie, Mindestversionen als Zwischenschritte (5.1 ab 4.2.3, 5.3 ab 4.4), 12/18 Monate Support je Standard-Release. Annahme: Moodle liefert Software, keinen Betriebsprozess; Automatisierung bleibt Aufgabe jedes Betreibers.

**Lösung in [PRODUKTNAME].** In der SaaS übernimmt Learnteq Ops Upgrades als gestaffelte Wellen mit automatischem Rollback, Versionsmatrix aller Instanzen und kundenspezifischen Wartungsfenstern; Kunden-Admins müssen kein Upgrade selbst durchführen. Für Selbsthoster offizielle Deployment-Artefakte und dokumentierte Upgrade-Pfade.

**Belege**

- [betrieb-04](https://tracker-old.moodle.org/browse/MDL-80516): Vor einem Upgrade sollen ungenutzte Plugins deinstalliert und alle installierten Plugins manuell in den neuen Code-Baum kopiert werden; Upgrade ist also ein manueller Mehrschritt-Prozess. (Moodle Tracker MDL-80516, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-09](https://tracker-old.moodle.org/browse/MDL-83471): Upgrade von 4.2.5 auf 4.5 scheiterte an einer nicht änderbaren Datenbankspalte; Workaround war ein manuelles SQL-Statement, Issue wurde als "Not a bug" geschlossen. (Moodle Tracker MDL-83471, undatiert, Abruf 2026-11-14, unklar)
- [betrieb-11](https://docs.moodle.org/405/en/How_to_upgrade): Das Upgrade per Kommandozeile gilt als zuverlässiger, besonders für große Sites; das Web-Upgrade ist bei großen Installationen fehleranfällig. (Moodle Docs 4.5: Upgrade overview (CLI), undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-12](https://forum.cloudron.io/topic/12702/upgrading-to-4-5-is-not-working/3): Auch auf einer Hosting-Plattform mit paketierten Apps scheiterte das Upgrade auf 4.5. (Cloudron Forum: Upgrading to 4.5 is not working, undatiert, Abruf 2026-11-14, unklar)
- [betrieb-15](https://docs.moodle.org/en/Upgrade_overview): Upgrade auf 5.1 ist nur ab 4.2.3 möglich; ältere Installationen benötigen einen Zwischenschritt. (Moodle Docs: Upgrade overview (Mindestversion 5.1), undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-16](https://docs.moodle.org/en/Upgrade_overview): Offizielle Empfehlung, jedes Upgrade zuerst auf einer Kopie der Produktivsite zu testen; dies verdoppelt Infrastruktur und Aufwand je Upgrade. (Moodle Docs: Upgrade overview (Testkopie), undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-21](https://forum.virtualmin.com/t/moodle-v4-3-update-script-fails/123130): Mehrseitiger Thread (mindestens 4 Seiten) zu fehlschlagenden Update-Skripten für 4.3; wiederkehrendes Muster bei Panel-Installationen. (Virtualmin Forum: Moodle V4.3 update script fails, undatiert, Abruf 2026-11-14, teilweise)
- [betrieb-23](https://moodle.org/mod/forum/discuss.php?d=447546): Upgrade-Probleme wurden auf den Installer Softaculous zurückgeführt; Drittanbieter-Installer installieren oder aktualisieren Moodle teils nicht korrekt. (moodle.org Forum: Upgrade to Moodle 4.2 help, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-24](https://moodle.org/mod/forum/discuss.php?d=447142): Nach einem Upgrade über viele Versionen konnte sich der Admin nicht mehr anmelden; Lösungen erforderten CLI-Skript oder direkte Datenbankänderung. (moodle.org Forum: Admin-Login nach Upgrade 1.8.4 auf 4.2, undatiert, Abruf 2026-11-14, teilweise)
- [betrieb-25](https://sites.up.edu/techtalk/?p=3550): Hochschul-IT dokumentiert öffentlich, dass ein Moodle-Upgrade zurückgerollt werden musste. (University of Portland TechTalk: Moodle Upgrade Notes, undatiert, Abruf 2026-11-14, unklar)
- [betrieb-26](https://mguhlin.org/2008/12/06/moodle-learning-opportunity-disaster): Fehlermeldungen nach Upgrade verschwanden erst nach erneutem Download und erneutem Upgrade; Ursache war ein unvollständiges Upgrade. ALTE QUELLE. (Blog mguhlin.org: Moodle learning opportunity disaster, 2008-12-06, Abruf 2026-11-14, gelöst)
- [betrieb-28](https://blog.rwth-aachen.de/itc/2023/01/30/moodle-4-1/): Ein Upgrade bindet viele Abteilungen: Betrieb (Server), Entwicklung und UX-Fachleute, die die HQ-Version an die Hochschule anpassen. (RWTH Aachen IT Center Blog: Moodle 4.1 (Organisation), 2023-01-30, Abruf 2026-11-14, aktuell)
- [betrieb-29](https://blog.rwth-aachen.de/itc/2023/01/30/moodle-4-1/): Upgrade wurde durch Supportende von 3.11 (November 2023) erzwungen; nach größeren Upgrades sei Software oft noch nicht völlig fehlerfrei. (RWTH Aachen IT Center Blog: Moodle 4.1 (Supportende), 2023-01-30, Abruf 2026-11-14, aktuell)
- [betrieb-35](https://www.catalyst-au.net/blog/lessons-learned-upgrading-the-largest-moodle-in-the-southern-hemisphere-catalyst-it-australia): Upgrade einer sehr großen Site (ca. 5,5 TB) von 3.9 auf 4.1; große Upgrades tragen Risiken durch angesammelten Code, Inhalte und Datenbank-Ballast, nötig war ein Codebase-Audit. (Catalyst IT Australia / MoodleMoot Global 2023: Lessons learned upgrading the largest Moodle in the southern hemisphere, 2023, Abruf 2026-11-14, aktuell)
- [betrieb-36](https://moodle.org/mod/forum/discuss.php?d=455271): Moodle Academy bietet ein eigenes Webinar zum Upgrade großer Sites an; Großupgrades gelten als eigenes Fachthema. (moodle.org: Moodle Academy Webinar Upgrading a Large Moodle Site, 2024-02-21 (Termin, Jahr aus Wochentag abgeleitet), Abruf 2026-11-14, aktuell)
- [betrieb-38](https://docs.moodle.org/405/en/How_to_fix_just_one_bug_without_upgrading): Die Doku beschreibt eigens, wie man einzelne Bugs ohne Upgrade behebt; Admins scheuen Upgrades offenbar. (Moodle Docs 4.5: How to fix just one bug without upgrading, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-40](https://zh-tw.tenable.com/plugins/was/114892): Sicherheitsscanner führen Moodle-Minor-Versionen unterhalb 4.5.5 als verwundbar; Betreiber müssen auch Minor-Releases zügig einspielen. (Tenable: Moodle 4.5.x < 4.5.5 Multiple Vulnerabilities, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-66](https://www.catalyst-au.net/blog/lessons-learned-upgrading-the-largest-moodle-in-the-southern-hemisphere-catalyst-it-australia): Kennzahl: Datenvolumen der upgegradeten Site ca. 5,5 TB. (Catalyst IT Australia: Großupgrade (Kennzahl Datenvolumen), 2023, Abruf 2026-11-14, teilweise)
- [community-04](https://redlib.hbubli.cc/r/moodle/comments/13gcczr/upgrading_to_moodle_42_gives_500_error/jmf4mei): Admin meldet HTTP-500-Fehler nach Upgrade auf 4.2 bei git-basierter Installation. (Reddit r/moodle: Upgrading to Moodle 4.2 gives 500 error (via Redlib-Spiegel), 2023-05-13, Abruf 2026-11-14, teilweise)
- [community-71](https://support.openlms.net/hc/en-us/articles/25767173553180-Moodle-5-0-And-5-1-Essential-Release-Highlights): Open LMS überspringt 5.0; Kunden klagen über Major-Upgrades im Dezember. (Open LMS Support: Moodle 5.0 And 5.1 Essential Release Highlights, undatiert (2025), Abruf 2026-11-14, aktuell)
- [peer-46](https://www.peerspot.com/products/moodle-reviews): Zwischen Releases stabil, aber jedes Upgrade sei wegen sprunghafter Aenderungen und der Vielzahl an Releases recht instabil. (PeerSpot, Moodle Reviews, undatiert, Abruf 2026-11-14, aktuell)
- [peer-54](https://www.capterra.com/p/80691/Moodle/reviews/?page=9): Updates seien fuer normale Nutzer eine Herausforderung. (Capterra, Moodle Reviews Seite 9, undatiert, Abruf 2026-11-14, aktuell)
- [peer-55](https://www.capterra.com/p/80691/Moodle/reviews/?page=48): Wartungs- und Upgrade-Ausfaelle seien haeufig, wenn auch geplant. (Capterra, Moodle Reviews Seite 48, undatiert, Abruf 2026-11-14, teilweise)
- [peer-69](https://www.g2.com/products/moodle/reviews?page=2): Update-Prozess mit vielen manuellen Schritten (DB-Backup bis Plugin-Kompatibilitaetspruefung), besonders muehsam bei mehreren Instanzen; Software gratis, aber Hosting, Wartung und Updates kosten. (G2, Moodle Reviews Seite 2, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-52](https://www.capterra.com.de/software/80691/moodle): Wartungsfenster behindern zeitweise den Betrieb. (Capterra Deutschland / Moodle, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-58](https://www.g2.com/products/moodle/reviews): Update-Prozess könnte deutlich schlanker sein. (G2 / Moodle Reviews (Suchsnippet), undatiert, Abruf 2026-11-14, aktuell)
- [reviews-59](https://www.capterra.com/p/80691/Moodle/reviews/?page=9): Upgrades verursachen bei selbst gehosteten Instanzen viele Bugs; Gefahr, beim Upgrade alles zu verlieren. (Capterra / Moodle Reviews S. 9, undatiert, Abruf 2026-11-14, teilweise)
- [studien-70](https://support.openlms.net/hc/en-us/articles/21405723422876): Moodle 5.0 bringt neue Server-/DB-Anforderungen (u. a. PHP 8.2+, MariaDB 10.11+) und erfordert Plugin-Updates; verwaltete Kunden bleiben vorerst auf 4.5. (Open LMS Support: Moodle 5.0 und Plugin-Kompatibilität, via Suche, undatiert (2025), Abruf 2026-11-14, aktuell)
- [tracker-41](https://docs.moodle.org/503/en/Upgrading): Upgrade auf 5.3 nur ab 4.4 möglich; ältere Installationen benötigen Zwischenschritt. Erhöht Aufwand für lange nicht aktualisierte Sites. (Moodle Docs 5.3: Upgrade overview (Snippet), 2026, Abruf 2026-11-14, aktuell)
- [tracker-42](https://endoflife.date/moodle): Standard-Releases wie 5.0/5.1 haben 12 Monate General Support und 18 Monate Security Support; 4.5 LTS Security bis Oktober 2027, 5.3 LTS (Release 5.10.2026) Security bis ca. Oktober 2029 (Angaben variieren je Quelle). (endoflife.date: Moodle Support-Zeiträume (Snippet), 2026, Abruf 2026-11-14, aktuell)

### PP-03: Drittanbieter-Plugins brechen oder blockieren Upgrades

- Rang 3, Gewicht 34,25 (Quellen 17, mittlere Schwere 2,41)
- Rollen: Admin, Betreiber, Entwickler; Kategorie: Plugin-Wildwuchs
- Lösungstyp: Plugin, SaaS-Betrieb, Doku
- Story-IDs: US-E29-006, US-E29-007, US-E29-012, US-E29-016, US-E23-004, US-E23-005, US-E23-006, US-E14-005

**Beschreibung.** Bei Major-Upgrades (zuletzt 4.5, 5.0 mit Bootstrap 5, 5.1 mit /public) fallen Drittanbieter-Plugins aus, verschwinden scheinbar oder blockieren den Versionssprung; ein einzelnes verwaistes Plugin kann ganze Sites aufhalten (berichtet: rund 300 blockierte Kundensites durch mod_hvp).

> "Softacolous has upgraded the core Moodle code but has ignored the plugins" (wörtlich laut Snippet, [betrieb-02](https://moodle.org/mod/forum/discuss.php?d=390378))

**Ursache in Moodle.** Fakt (betrieb-33, betrieb-31, tracker-46): Plugins sind nur für den Build garantiert, für den sie gebaut wurden; mit jeder Major-Version ändern sich Kern-APIs, Hooks, PHP- und DB-Anforderungen. Fakt (tracker-44): Bootstrap-5-Umstieg in 5.0 mit Kompatibilitätsschicht. Annahme: Das dezentrale Plugin-Modell ohne verbindliche Kompatibilitätsfreigabe verlagert das Risiko vollständig auf Betreiber.

**Lösung in [PRODUKTNAME].** Kuratierte, von Learnteq gepflegte Plugin-Suite statt freiem Wildwuchs; jede Komponente in einer CI-Matrix über alle unterstützten Moodle-, PHP- und DB-Versionen getestet; Upgrade-Tests vor jeder Welle; Feature-Flags erlauben das Abschalten einer Komponente ohne Deinstallation; Clean-Core-Prüfung verhindert Kernänderungen. Wo der Kern eine Funktion selbst mitbringt, wird sie statt eines Drittplugins genutzt (z. B. H5P über contentbank/contenttype/h5p und filter/displayh5p statt mod_hvp; beide Kern-Komponenten in 5.3.1 enthalten).

**Belege**

- [betrieb-01](https://tracker-old.moodle.org/browse/MDL-72324): Die Prüfung auf inkompatible Plugin-Versionen verhielt sich im Upgrade-Code verkehrt herum und blockierte Upgrades; die Korrektur wurde nicht in die LTS-Versionen 3.9 und 3.10 übernommen. (Moodle Tracker MDL-72324, undatiert, Abruf 2026-11-14, gelöst)
- [betrieb-02](https://moodle.org/mod/forum/discuss.php?d=390378): Ein Installer (Softaculous) aktualisierte den Moodle-Kern, ignorierte aber die Plugins; Plugins, die nur Moodle 3.1 bzw. 3.4 unterstützten, blockierten das Upgrade. (moodle.org Forum: Upgrade mit Softaculous, undatiert, Abruf 2026-11-14, teilweise)
- [betrieb-03](https://tracker-old.moodle.org/browse/MDL-69061): Nach Upgrades erscheinen Fehler "Missing from disk" für Plugins, besonders bei Admin-Tools, teils mit Folgefehlern im Log-Manager. (Moodle Tracker MDL-69061, undatiert, Abruf 2026-11-14, unklar)
- [betrieb-05](https://tracker-old.moodle.org/browse/MDL-79922): Moodle schlägt keine Plugin-Updates vor, wenn die neuere Plugin-Version die Kompatibilität mit dem neuen Moodle-Release nicht deklariert; Admins sehen fällige Updates also nicht. (Moodle Tracker MDL-79922, undatiert, Abruf 2026-11-14, unklar)
- [betrieb-06](https://moodle.org/mod/forum/discuss.php?d=458490): Nach dem Upgrade von 4.3 auf 4.4 schienen alle Drittanbieter-Plugins entfernt worden zu sein. (moodle.org Forum: Upgrade 4.3 auf 4.4, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-07](https://docs.moodle.org/405/en/Upgrade_overview): Gibt es noch keine aktualisierte Plugin-Version, muss das Plugin vor dem Upgrade deinstalliert werden; Plugins blockieren damit faktisch den Versionssprung. (Moodle Docs 4.5: Upgrade overview, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-08](https://moodle.org/mod/forum/discuss.php?d=462961): Durch geänderte Filter-API in 4.5 bricht ein verbreitetes Filter-Plugin beim Upgrade ganze Sites mit einer Exception. (moodle.org Forum: multilang2 Filter bricht Sites bei Upgrade, undatiert, Abruf 2026-11-14, teilweise)
- [betrieb-10](https://docs.moodle.org/404/en/error/moodle/detectedbrokenplugin): Wird ein defektes Plugin erkannt, kann das Upgrade nur fortgesetzt werden, wenn das Plugin gelöscht wird. (Moodle Docs 4.4: detectedbrokenplugin, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-30](https://sebsoft.nl/en/moodle-plugin-rescue/): Ein einzelnes defektes oder nicht mehr gepflegtes Plugin kann das gesamte Upgrade aufhalten; der Dienstleister bietet dafür einen eigenen Rettungsservice. (Sebsoft: Moodle plugin rescue, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-31](https://sebsoft.nl/en/moodle-plugin-rescue/): Ursachen für Plugin-Brüche: entfernte Kern-APIs, Änderungen an Kern oder Theme, die beim Upgrade brechen, und nicht erfüllte PHP- oder Datenbankanforderungen der neuen Version. (Sebsoft: Moodle plugin rescue (Ursachen), undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-33](https://docs.moodle.org/403/en/Installing_contributed_modules_or_plugins): Ein Drittanbieter-Plugin ist nur für den exakten Build garantiert, für den es erstellt wurde, und übersteht ein Upgrade laut Doku sehr wahrscheinlich nicht. (Moodle Docs 4.3: Installing contributed modules or plugins, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-39](https://moodle.org/mod/forum/discuss.php?d=473355): Admin meldet verlorene Plugins nach einem Update. (moodle.org Forum: Plugins lost on update, undatiert, Abruf 2026-11-14, unklar)
- [community-72](https://sebsoft.nl/en/moodle-plugin-rescue/): Typische Ursachen kaputter Plugins nach Upgrade: entfernte Core-APIs, neue PHP-/DB-Anforderungen, verschwundene Autoren. (Sebsoft: Moodle plugin rescue, undatiert, Abruf 2026-11-14, aktuell)
- [peer-70](https://www.g2.com/survey_responses/moodle-review-3743907): Updates zerschiessen tendenziell Plugins, was viel Zeit fuer Fehlersuche kostet. (G2, Moodle Review 3743907, undatiert, Abruf 2026-11-14, aktuell)
- [peer-81](https://sebsoft.nl/en/moodle-plugin-rescue/): Ursachen kaputter Plugins: entfernte Core-APIs, Core- oder Theme-Aenderungen, nicht erfuellte PHP- oder DB-Anforderungen neuer Versionen. (Sebsoft: Moodle plugin rescue (Dienstleister), undatiert, Abruf 2026-11-14, aktuell)
- [studien-71](https://sebsoft.nl/en/moodle-plugin-rescue/): Ein einzelnes defektes oder nicht mehr gepflegtes Plugin kann das gesamte Upgrade blockieren (Dienstleisterquelle). (Sebsoft: Moodle plugin rescue, undatiert, Abruf 2026-11-14, aktuell)
- [studien-72](https://intercom.help/bdecent/en/articles/12412763-how-plugin-compatibility-is-handled-for-moodle-releases): Plugin-Anbieter gibt keine feste Garantie, wie schnell nach einem Moodle-Release Kompatibilität geprüft und freigegeben wird. (bdecent Help Center: How plugin compatibility is handled for Moodle releases, undatiert, Abruf 2026-11-14, aktuell)
- [tracker-21](https://tracker-old.moodle.org/browse/MDL-80274): Vorschlag, dass vor einem LTS-Release deprecated Features im Release danach entfernt werden dürfen; erhöht Planbarkeit, aber auch Bruchrisiko für Plugins. (Moodle Tracker MDL-80274: Deprecations an LTS-Zyklus koppeln (Snippet), undatiert (ca. 2023/2024), Abruf 2026-11-14, unklar)
- [tracker-43](https://support.openlms.net/hc/en-us/articles/25767173553180-Moodle-5-0-And-5-1-Essential-Release-Highlights): Hoster rät, alle Plugins auf Moodle-5.0- und Bootstrap-5-Kompatibilität zu prüfen; 5.0 ist Interim-Release mit 18 Monaten Supportfenster. Ein Hoster hält SaaS-Kunden auf 4.5 LTS bis Upgrade auf 5.1 Mitte 2026. (Open LMS Support: Moodle 5.0 und 5.1 Release Highlights (Snippet), 2025, Abruf 2026-11-14, aktuell)
- [tracker-44](https://moodledev.io/docs/guides/bs5migration): Moodle 5.0 wechselt auf Bootstrap 5 mit Rückwärtskompatibilitätsschicht für BS4-Syntax bis zur finalen Deprecation; ältere Themes/Plugins brechen häufig. (moodledev.io: Bootstrap 5 Migration Guide (Snippet), 2025, Abruf 2026-11-14, aktuell)
- [tracker-45](https://h5p.org/node/1528682): Plugin mod_hvp warf unter Moodle 5 einen jQuery-Fehler ohne kompatibles Release; ein Admin berichtet von rund 300 blockierten Kundensites. (H5P Forum: mod_hvp unter Moodle 5 (Snippet), 2025, Abruf 2026-11-14, unklar)
- [tracker-46](https://sebsoft.nl/en/moodle-plugin-rescue/): Dienstleister beschreibt, dass sich mit jeder Major-Version Hooks, APIs und Datenbankstrukturen ändern und nicht mitgepflegte Plugins brechen (kommerzielle Quelle). (Sebsoft: Moodle plugin rescue (Snippet), undatiert, Abruf 2026-11-14, aktuell)

### PP-04: Veraltete, unattraktive Oberfläche

- Rang 4, Gewicht 29,47 (Quellen 21, mittlere Schwere 1,96; peer-59 und reviews-20 geben denselben Review-Text wieder und zählen als eine Quelle)
- Rollen: Lernende, Lehrende, Admin, Management, Entwickler; Kategorie: Design
- Lösungstyp: Theme-Einstellung, Default-Konfiguration
- Story-IDs: US-E12-001, US-E12-006, US-E12-007, US-E12-003, US-E29-014

**Beschreibung.** Die Oberfläche wirkt veraltet, klobig und verwirrend (sinngemäß: wie eine Webseite von 2010); Capterra-Themenanalyse: 52 % negative Nennungen zum Thema Outdated and confusing interface; SUS-Werte teils nur 57,57 (Note E) bis 71,52 (C+).

> "On mobile, it's even slower and clunky." (wörtlich laut Snippet, [community-12](https://www.trustpilot.com/review/moodle.org))

**Ursache in Moodle.** Fakt (reviews-06, tracker-66): Themenanalyse und SUS-Studien. Annahme: Boost-Standardoptik und Bootstrap-Komponenten ohne eigenes Design-System; Open Source ohne Lizenzeinnahmen finanziert wenig UX-Design (community-79, Meinung).

**Lösung in [PRODUKTNAME].** Boost-Child-Theme mit Design Tokens, modernen Seitenlayouts für Kernseiten, Light- und Dark-Modus und Starter-Sites; Usability-Messung mit SUS je Persona als Abnahmekriterium.

**Belege**

- [community-06](https://news.ycombinator.com/item?id=29275470): Kommentar nennt Moodle überentwickelt mit schwacher Standardoberfläche; Empfehlung nur mangels Alternative. (Hacker News: Ask HN: Why is there no good open-source LMS?, undatiert (Item-ID deutet auf 2021), Abruf 2026-11-14, teilweise)
- [community-12](https://www.trustpilot.com/review/moodle.org): Oberfläche wirkt veraltet und verwirrend, besonders nach Updates; Routineaufgaben brauchen zu viele Klicks, mobil noch langsamer. (Trustpilot moodle.org, undatiert, Abruf 2026-11-14, teilweise)
- [community-79](https://jerz.setonhill.edu/blog/2013/07/23/overheard-at-quora-why-after-all-these-years-is/amp): Langjährige Kritik an Moodles Optik; Gegenargument: Open Source ohne Lizenzeinnahmen finanziert wenig UX-Design. (Jerz (Seton Hill): Overheard at Quora: Why after all these years is Moodle still so ugly?, 2013-07-23 (ältere Quelle), Abruf 2026-11-14, teilweise)
- [peer-19](https://disprz.ai/blog/best-moodle-alternatives): Artikel behauptet, 37 Prozent der Befragten sehen Moodle im Vergleich zu Canvas, Docebo und Brightspace als legacy. Quelle der Umfrage nicht genannt, daher nicht belastbar. (Disprz Blog: Best Moodle Alternatives (Anbieterbias: Wettbewerber), 2026 (Seitentitel), Abruf 2026-11-14, unklar)
- [peer-20](https://www.gartner.com/reviews/market/corporate-learning-technologies/vendor/moodle): Viele Funktionen, aber Verbesserungen der Oberflaeche mit Fokus auf Bedienbarkeit fuer Lehrende und Lernende seien wirklich noetig. (Gartner Peer Insights, Corporate Learning Technologies, undatiert, Abruf 2026-11-14, teilweise)
- [peer-21](https://www.gartner.com/reviews/market/k-12-education-learning-management-systems/vendor/moodle): K-12-Reviewer: insgesamt sehr veraltetes Aussehen, brauche einen kompletten Neubau. (Gartner Peer Insights, K-12 Education LMS, undatiert, Abruf 2026-11-14, teilweise)
- [peer-29](https://www.trustradius.com/products/moodle/reviews): Oberflaeche wirkt etwas in die Jahre gekommen; neue Releases bringen wenig sichtbare Verbesserung. (TrustRadius, Moodle Reviews, undatiert, Abruf 2026-11-14, teilweise)
- [peer-40](https://www.peerspot.com/products/comparisons/google-classroom_vs_moodle): Manager- und Admin-Bereich seien in Ordnung, fuer wenig technische Endnutzer brauche es Verbesserungen. (PeerSpot, Vergleich Google Classroom vs Moodle, undatiert, Abruf 2026-11-14, teilweise)
- [peer-49](https://capterra.com/p/80691/Moodle/reviews/): Capterra-Zusammenfassung: Oberflaeche wird als veraltet, unintuitiv und fuer neue Nutzer schwer navigierbar beschrieben. (Capterra, Moodle Reviews (Zusammenfassung), 2026 (Seitentitel), Abruf 2026-11-14, aktuell)
- [peer-59](https://www.capterra.com.de/software/80691/moodle): Oberflaeche wirke veraltet im Vergleich zu neueren Plattformen; Ersteinrichtung braucht ohne technische Unterstuetzung Zeit. (Capterra Deutschland, Moodle, undatiert, Abruf 2026-11-14, aktuell)
- [peer-62](https://www.softwareadvice.com/lms/moodle-profile/reviews): Oberflaeche mangele es an Benutzerfreundlichkeit und Aesthetik; Plattform laggt teilweise, eingebaute Tools wirken veraltet. (Software Advice, Moodle Reviews, 2026 (Seitentitel), Abruf 2026-11-14, aktuell)
- [peer-66](https://www.g2.com/products/moodle/reviews): Veraltete Oberflaeche wirke klobig und weniger intuitiv als moderne Plattformen. (G2, Moodle Reviews, 2026 (Seitentitel), Abruf 2026-11-14, aktuell)
- [reviews-06](https://www.capterra.com/p/80691/Moodle/): Capterra-KI-Themenanalyse: 'Outdated and confusing interface' mit 52 % negativen Nennungen bei 286 Reviews zu diesem Thema; dagegen 'umfassende LMS-Funktionen' 93 % positiv bei 234. (Capterra / Moodle Produktseite, 2026 (Seitentitel), Abruf 2026-11-14, teilweise)
- [reviews-15](https://capterra.com/p/80691/Moodle/reviews/): Funktionen arbeiten, aber das System wirkt visuell veraltet. (Capterra / Moodle Reviews (Lehrende Hochschule), undatiert, Abruf 2026-11-14, teilweise)
- [reviews-16](https://www.capterra.com/p/80691/Moodle/reviews/?page=2): Oberfläche wirkt veraltet und überfordernd, besonders für neue Nutzer; manche Funktionen ohne Schulung schwer zu finden. (Capterra / Moodle Reviews S. 2, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-18](https://www.getapp.de/software/10246/moodle): Webversion mit schwacher User Experience, wirkt wie eine Webseite von 2010. (GetApp Deutschland / Moodle, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-20](https://capterra.com/p/80691/Moodle/reviews/): Oberfläche im Vergleich zu neueren Plattformen veraltet; Ersteinrichtung ohne technischen Support zeitaufwendig. (Capterra / Moodle Reviews (Suchsnippet), undatiert, Abruf 2026-11-14, teilweise)
- [reviews-21](https://capterra.com/p/80691/Moodle/reviews/): Benutzeroberfläche ist der komplexeste Teil. (Capterra / Moodle Reviews (Suchsnippet), undatiert, Abruf 2026-11-14, teilweise)
- [reviews-23](https://capterra.com/p/80691/Moodle/reviews/): Moodle habe sich mit dem technischen Fortschritt kaum weiterentwickelt. (Capterra / Moodle Reviews (Suchsnippet), undatiert, Abruf 2026-11-14, teilweise)
- [reviews-24](https://www.g2.com/products/moodle-lms/reviews): UI ist für Lernende und Lehrende schwierig und schreckt Nutzer ab. (G2 / Moodle Reviews (Suchsnippet), undatiert, Abruf 2026-11-14, teilweise)
- [reviews-29](https://www.trustradius.com/products/moodle/reviews/all): Oberfläche wirkt schwerfällig, jüngere Zielgruppen verstehen die Konzepte der Plattform kaum. (TrustRadius / Moodle Reviews (Moodle Workplace), undatiert, Abruf 2026-11-14, teilweise)
- [studien-16](https://teaching.nmc.edu/the-early-canvas-student-reviews-are-in/): Im Pilot bevorzugten Studierende Canvas gegenüber Moodle; in 216 Kommentaren tauchte das Wort easy wiederholt auf. (Northwestern Michigan College: The early Canvas student reviews are in, undatiert, Abruf 2026-11-14, unklar)
- [studien-25](https://doaj.org/article/80b1d7b727fc4bf2bde4f3abf72e0fa5): Usability-Probleme bei Systemfunktionen und Qualität des Inhaltsdesigns beeinträchtigen die Erfahrung Studierender erheblich; Design/Layout als Faktor für Adoption oder Abkehr untersucht. (Al-Fraihat et al., Computers in Human Behavior Reports: Exploring students' perceptions of the design and use of the Moodle LMS, 2025-05, Abruf 2026-11-14, aktuell)
- [studien-38](https://azbuki.bg/en/?p=85437): 123 Befragte: Kritik an der Moodle-Oberfläche steigt mit der Nutzungsdauer; Autoren vermuten, dass erfahrene Nutzende anpassen und dabei auf mehr Schwierigkeiten stoßen. (Valkanova, Eftimova, Stoyanova, Karapenchev, Pedagogika (Sofia University), DOI 10.53656/ped2023-3.01, 2023, Abruf 2026-11-14, aktuell)
- [studien-80](https://komputasi-fmipa.unpak.ac.id/index.php/komputasi/article/download/25/12/240): Heuristische Verstöße gegen Nielsen-Heuristiken in drei Moodle-LMS gefunden; heuristikbasiertes Redesign verbesserte kognitive Effizienz. (Riona, Heuristische Evaluation von drei Moodle-basierten LMS mit NASA-TLX (Komputasi, Universitas Pakuan), undatiert, Abruf 2026-11-14, unklar)
- [tracker-66](https://journals.itb.ac.id/index.php/sostek/article/view/27162/7321): Gesamt-SUS 57,57 bei 2.267 Studierenden einer staatlichen Universität: niedriger Akzeptanzbereich, Note E, Adjektiv OK. (ITB Journal 2026: SUS-Studie mit 2.267 Erstsemestern (Snippet), 2026, Abruf 2026-11-14, unklar)
- [tracker-69](https://www.g2.com/products/Moodle/reviews): 4,1 von 5 bei 448 Reviews (anderer Snapshot 440). Häufigste Kritik: UI unübersichtlich, langsam, veraltet; steile Lernkurve; Admin-Komplexität. (G2: Moodle Reviews (Snippet), 2026 (Snapshot), Abruf 2026-11-14, aktuell)
- [tracker-70](https://capterra.com/p/80691/Moodle/reviews/): Gesamt 4,3 von 5 bei ca. 3.389 Reviews, Ease of Use ca. 4,1; Sentiment 86 Prozent positiv. Thema Outdated and confusing interface design mit 51 Prozent negativen Nennungen bei 282 Reviews. (Capterra: Moodle Reviews (Snippet), 2026 (Snapshot), Abruf 2026-11-14, aktuell)

### PP-05: Institutionen wechseln, weil Moodle als nicht mehr zeitgemäß gilt

- Rang 5, Gewicht 27,45 (Quellen 11, mittlere Schwere 2,85)
- Rollen: Betreiber, Management; Kategorie: Sonstiges
- Lösungstyp: SaaS-Betrieb, Doku
- Story-IDs: US-E29-014, US-E20-007, US-E12-007

**Beschreibung.** Mehrere Hochschulen (u. a. University of Alberta, Elon University) wechselten 2024 bis 2026 nach Reviews zu Canvas; Gründe: Gradebook, Analytics, Mobile, Ausfälle, Kosten; ein Bewertungsraster sah Moodle bei 53 % gegenüber Canvas 88 %; PeerSpot-Mindshare fiel von 15,8 % auf 9,3 %.

> "Moodle is just not comprehensively designed to meet emerging eLearning needs." (wörtlich laut Snippet, [peer-77](https://elearningindustry.com/5-reasons-look-moodle-alternatives))

**Ursache in Moodle.** Fakt (studien-06, studien-07, peer-06). Annahme: Wahrgenommene Rückständigkeit ist Summe aus Oberfläche, Mobile, Reporting und Betriebsproblemen, nicht fehlender Funktionstiefe.

**Lösung in [PRODUKTNAME].** Positionierung als modernes Moodle ohne Lock-in: messbare Usability (SUS je Persona), Migration bestehender Instanzen, gebündelte Lösung der Top-Wechselgründe.

**Belege**

- [peer-06](https://www.peerspot.com/products/comparisons/moodle_vs_talentlms): PeerSpot: Moodle Durchschnitt 8,0 aus 29 Reviews; Mindshare in der Kategorie im August 2025 bei 9,3 Prozent nach 15,8 Prozent im Vorjahr (laut Such-Snippet einer PeerSpot-Vergleichsseite; genaue Unterseite nicht eindeutig). (PeerSpot, Vergleich Moodle vs TalentLMS, 2025-08 (Mindshare-Stand), Abruf 2026-11-14, aktuell)
- [peer-77](https://elearningindustry.com/5-reasons-look-moodle-alternatives): Erfahrungsbericht nach zwei Jahren: hoher Zeitaufwand, Kernfunktionalitaet nicht aenderbar, Moodle nicht fuer neue E-Learning-Anforderungen ausgelegt. (eLearning Industry: 5 Reasons To Look For Moodle Alternatives (Autor: Gruender einer Softwareberatung), undatiert, Abruf 2026-11-14, unklar)
- [studien-06](https://www.clarku.edu/information-technology-services/learn-about-its/projects/lms-evaluation-and-transition-project/): Moodle erreichte im 320-Punkte-Bewertungsraster nur 53 % gesamt und 69 % der sehr wichtigen Kriterien; Canvas 88 %, Blackboard 86 %. Ergebnis führte zum Wechsel zu Canvas. (Clark University ITS: Canvas at Clark (LMS Evaluation and Transition Project), undatiert (Evaluation Herbst 2021, Wechsel Frühjahr 2023), Abruf 2026-11-14, teilweise)
- [studien-07](https://www.ualberta.ca/the-quad/2024/02/canvas-selected-as-the-university-of-albertas-next-learning-management-system.html): Zweijähriges Projekt LMS of the Future kam zum Schluss, dass Moodle (eClass) nicht mehr Industriestandard erfüllt; Ablösung durch Canvas bis Herbst 2025. (University of Alberta, The Quad: Canvas selected as the University of Alberta's next LMS, 2024-02, Abruf 2026-11-14, aktuell)
- [studien-08](https://ualberta.ca/provost/projects-initiatives/index.html): Als Gründe werden Systemausfälle und Kosten für Hosting, Support und Eigenentwicklung genannt; das bestehende LMS schaffe mehr Herausforderungen als positive Effekte. (University of Alberta Provost: Moving to a New Learning Management System, undatiert, Abruf 2026-11-14, aktuell)
- [studien-10](https://www.elonnewsnetwork.com/article/2026/02/elon-to-adopt-new-learning-management-system-following-fall-review-of-moodle-platform): Nach campusweiter Überprüfung Wechsel zu Canvas; Gradebook, Analytics und Mobile gehörten zu den Top-Prioritäten. (Elon News Network: Elon to adopt new LMS following fall review of Moodle platform, 2026-02, Abruf 2026-11-14, aktuell)
- [studien-11](https://www.elon.edu/u/news/?p=1038536): Befragung zu Moodle mit mehr als 125 Lehrenden/Mitarbeitenden und mehr als 400 Studierenden im Herbst 2025 ging der Entscheidung für Canvas voraus. (Elon University: Elon begins planning transition to Canvas, 2026-02, Abruf 2026-11-14, aktuell)
- [studien-12](https://www.southeastern.edu/admin/president/john-crain/messages/2023/05112023.html): Moodle sei in den letzten Jahren wiederholt hinter den Erwartungen zurückgeblieben; Fakultätskomitee bewertete Canvas als überlegen. (Southeastern Louisiana University, Präsident: Migration from Moodle to Canvas, 2023-05-11, Abruf 2026-11-14, aktuell)
- [studien-13](https://inside.lanecc.edu/node/1073822): 18-köpfiges Team empfahl nach Vergleich mit Moodle bei anderem Hoster den Wechsel zu Canvas ab Herbst 2026. (Lane Community College: LMS Advisory Team, 2025-05, Abruf 2026-11-14, aktuell)
- [studien-18](https://teaching.charlotte.edu/?p=2775): Empfehlung zum Wechsel weg von Moodle mit Gründen Erweiterbarkeit, Mobile-Tauglichkeit, Kundenservice, Integrationen und Skalierbarkeit. Ältere Quelle. (UNC Charlotte: LMS Evaluation Committee, 2016, Abruf 2026-11-14, teilweise)
- [tracker-76](https://mndaily.com/222321/uncategorized/stcanvas): IT-Vorschlag empfiehlt Canvas, da das bestehende Moodle-System für eine Institution dieser Größe nicht nachhaltig sei. (Minnesota Daily: Wechsel UMN zu Canvas (Snippet), undatiert, Abruf 2026-11-14, unklar)
- [tracker-77](https://www.elonnewsnetwork.com/article/2026/02/elon-to-adopt-new-learning-management-system-following-fall-review-of-moodle-platform): Elon University wechselt nach Review mit Fakultäts- und Studierenden-Input, Marktanalyse und Plattformvergleich von Moodle zu Canvas. (Elon News Network: Elon wechselt LMS nach Review von Moodle (Snippet), 2026-02, Abruf 2026-11-14, aktuell)
- [tracker-78](https://www.ualberta.ca/the-quad/2024/02/canvas-selected-as-the-university-of-albertas-next-learning-management-system.html): Nach zweijährigem Review ersetzt die University of Alberta ihr Moodle-basiertes eClass bis Herbst 2025 durch Canvas. (University of Alberta: Canvas ersetzt eClass (Moodle) (Snippet), 2024-02, Abruf 2026-11-14, aktuell)

### PP-06: Mobile App unzuverlässig: Login, Abstürze, Funktionslücken

- Rang 6, Gewicht 23,65 (Quellen 15, mittlere Schwere 2,00)
- Rollen: Lernende, Betreiber; Kategorie: Mobile
- Lösungstyp: Plugin, SaaS-Betrieb, Default-Konfiguration
- Story-IDs: US-E04-003, US-E04-004, US-E04-005, US-E04-006, US-E04-011, US-E04-008

**Beschreibung.** Trotz guter Store-Durchschnitte nennen Nutzer ständige Ladezustände, Abstürze, Login-Probleme bei SSO, fehlende Funktionen, Offline-Einschränkungen; eine Umfrage meldet, die App funktioniere für 18 von 25 Studierenden nicht; die Workplace-App liegt bei 3,94 Sternen.

> "3.94★ Ratings: 320" (wörtlich laut Snippet, [community-33](https://appgoblin.info/apps/com.moodle.workplace))

**Ursache in Moodle.** Fakt (tracker-51): App nur mit freigeschalteten Sites, SSO als Problemzone. Fakt (tracker-50): Offline-Aktionen mit Synchronisationszeit, iOS-Vordergrundpflicht. Annahme: Eigene Plugins und Themes werden in der App nicht automatisch unterstützt.

**Lösung in [PRODUKTNAME].** Branding der offiziellen App, Kernfunktionen der Lernenden in der App, App-Unterstützung aller eigenen Plugins, getestete SSO-Flows, Offline-Download, installierbare Web-App als Ergänzung. Eine eigene native App je Mandant ist bewusst nicht vorgesehen (US-E04-010 ist Won't).

**Belege**

- [community-33](https://appgoblin.info/apps/com.moodle.workplace): Workplace-App deutlich schwächer: 3,94 Sterne bei 320 Bewertungen. (AppGoblin: Moodle Workplace App, 2025-07-25 (Store-Stand), Abruf 2026-11-14, aktuell)
- [community-34](https://marlvel.ai/apps/moodle-1): Häufigste Beschwerden: ständige Ladezustände, Abstürze bei Navigation, Login-Probleme. (Marlvel.ai: Review-Analyse Moodle App (Aggregator), Stand bei Abruf, Abruf 2026-11-14, aktuell)
- [community-36](https://www.brookes.ac.uk/students/news/2024/03/your-feedback-on-the-new-moodle): Die Hochschule hält die Moodle-App für ihre Instanz weiterhin für ungeeignet. (Oxford Brookes University: Your feedback on the new Moodle, 2024-03-21, Abruf 2026-11-14, unklar)
- [community-48](https://qumedia.net/2024/11/20/frustration-at-quincy-university-as-moodle-issues-disrupt-student-learning/): Studentische Umfrage: Moodle-App funktioniert für 18 von 25 Studierenden nicht; mindestens 14 von 25 bevorzugen Canvas. (QU Media (Quincy University): Frustration as Moodle issues disrupt student learning, 2024-11-20, Abruf 2026-11-14, unklar)
- [peer-17](https://marlvel.ai/apps/moodle): Moodle App laut Aggregator etwa 4,5 von 5 aus rund 205.000 bis 213.000 Store-Reviews; Top-Beschwerden: Verbindungs- und Login-Fehler sowie Performance. Zwei Fassungen widersprechen sich in Sentiment (Excited vs Mixed). (marlvel.ai: Moodle App Review-Analyse (KI-Aggregator), 2026-04-17, Abruf 2026-11-14, teilweise)
- [peer-27](https://www.gartner.com/reviews/market/higher-education-learning-management-systems/vendor/moodle): Lernende und Lehrende wuerden besser lernen, wenn die Mobile App mehr Funktionen haette und ohne Probleme funktionierte. (Gartner Peer Insights, Higher Education LMS, 2025-01-22, Abruf 2026-11-14, aktuell)
- [peer-43](https://www.peerspot.com/products/moodle-pros-and-cons): Moodle Mobile sei ein klarer Verbesserungsbereich und nicht fuer alle Geraete verfuegbar. (PeerSpot, Moodle Pros and Cons, 2022 (aelter), Abruf 2026-11-14, teilweise)
- [reviews-39](https://capterra.com/p/80691/Moodle/reviews/): Die App funktioniert meistens nicht. (Capterra / Moodle Reviews, undatiert, Abruf 2026-11-14, unklar)
- [reviews-43](https://capterra.com/p/80691/Moodle/reviews/): App-Layout auf dem Smartphone weicht vom Laptop ab, daher Nutzung am Laptop bevorzugt. (Capterra / Moodle Reviews (Lernende), undatiert, Abruf 2026-11-14, aktuell)
- [reviews-44](https://www.capterra.com/p/80691/Moodle/reviews/?page=5): Mobile App mit weniger Funktionen und weniger zuverlässig als Desktop. (Capterra / Moodle Reviews S. 5, undatiert, Abruf 2026-11-14, teilweise)
- [studien-30](https://ojs.library.lancs.ac.uk/lue/article/download/18/22/65): Die mobile App wurde als schwer navigierbar kritisiert. (Lancaster University (Walkden, Owens), via Suche, 2024, Abruf 2026-11-14, unklar)
- [studien-35](https://revistas.usp.br/jistem/article/view/176952): Studierende identifizierten neun Usability-Probleme in Desktop- und Mobile-Oberfläche und vermissten 15 Funktionen; genutzt wurden häufig nur zwei Funktionen. (Hasan, JISTEM: The Usefulness and Usability of Moodle LMS as Employed by Zarqa University, 2019, Abruf 2026-11-14, unklar)
- [tracker-50](https://docs.moodle.org/501/en/Moodle_app_offline_features): Offline-Aktionen werden mit Synchronisationszeit statt Handlungszeit gespeichert; unter iOS muss die App im Vordergrund sein; Wiki-Bearbeitung offline nicht unterstützt. (Moodle Docs: Moodle app offline features (Snippet), 2025, Abruf 2026-11-14, aktuell)
- [tracker-51](https://docs.moodle.org/500/en/Moodle_app_FAQ): App funktioniert nur mit freigeschalteten Sites; SSO-Setups sind Problemzone; ab Android 14 ist die Berechtigung für Erinnerungen standardmäßig aus, sodass Kalendererinnerungen ausbleiben können. (Moodle Docs: Moodle app FAQ, Push-Benachrichtigungen (Snippet), 2025, Abruf 2026-11-14, aktuell)
- [tracker-59](https://uow.edu.au/student/learning-platform-review-survey/2023-report): Survey und Fokusgruppen: Studierende wünschen detaillierteres, zeitnahes Feedback, mögen die Moodle-Nutzung auf Mobilgeräten nicht und wünschen Dark Mode; Upgrade auf 4.1 im Dezember 2023 brachte modernere Optik und Navigation. (University of Wollongong: 2023 Learning Platform Review (Snippet), 2023, Abruf 2026-11-14, teilweise)
- [tracker-74](https://marlvel.ai/apps/moodle): Drittanbieter-Aggregator meldet 4,5 von 5 bei ca. 205.300 Reviews; wiederkehrende Beschwerden: institutioneller Login-Handshake, Abstürze, unzuverlässige Benachrichtigungen. Nicht offiziell verifiziert. (Moodle App: Bewertungsaggregatoren (marlvel.ai, Snippet), 2026-04-17, Abruf 2026-11-14, aktuell)
- [tracker-75](https://unitq.com/unitq-scorecards/moodle): Qualitätsscore 86 (good) aus öffentlichem iOS- und Android-Feedback; Hauptthemen Abstürze, Lag, Login-Probleme. (unitQ Scorecard: Moodle App (Snippet), 2025, Abruf 2026-11-14, aktuell)

### PP-07: Kurserstellung ist aufwendig und entwicklerlastig

- Rang 7, Gewicht 22,38 (Quellen 14, mittlere Schwere 2,06)
- Rollen: Lehrende, Kursautoren, Management; Kategorie: Kurserstellung
- Lösungstyp: Theme-Einstellung, Plugin, Default-Konfiguration
- Story-IDs: US-E05-003, US-E05-004, US-E05-005, US-E05-009, US-E05-011, US-E05-001

**Beschreibung.** Lehrende und Kursautoren brauchen viel Zeit für einen gut strukturierten Kurs; Formulare und Rechteverwaltung wirken entwicklerorientiert; Uploads umständlich; Komplexität ist zentrale Adoptionsbarriere.

> "the initial setup can eat up a lot of time unless I have tech support to help" (wörtlich laut Snippet, [community-30](https://softwarefinder.com/lms/moodle-software/reviews))

**Ursache in Moodle.** Fakt (studien-37): Komplexität als Adoptionsbarriere. Fakt (tracker-34): Activities overview in 5.0/5.1 reduziert Teile des Aufwands. Annahme: Aktivitätsformulare zeigen alle Optionen auf einmal.

**Lösung in [PRODUKTNAME].** Aktivitäten schnell hinzufügen, direkt auf der Kursseite bearbeiten, Massenbearbeitung, Kurz-Assistent für Kurseinstellungen, Kurse aus Vorlage, Umsortieren per Maus und Tastatur.

**KI-Bezug (nur Hinweis).** Optional im KI-Paket: Gliederungs- und Quizentwürfe (US-E27-001, US-E27-002).

**Belege**

- [community-25](https://www.capterra.com/p/80691/Moodle/reviews/4374015/): Admins, Kursdesigner und weniger technische Lehrende brauchen mehr Zeit für Setup, Anpassung und Navigation. (Capterra: KI-Zusammenfassung Setup, Stand bei Abruf, Abruf 2026-11-14, aktuell)
- [community-30](https://softwarefinder.com/lms/moodle-software/reviews): Oberfläche optisch unattraktiv, einfache Aufgaben brauchen zu viele Schritte; Ersteinrichtung frisst ohne Support viel Zeit. (SoftwareFinder: Moodle Reviews, undatiert, Abruf 2026-11-14, aktuell)
- [peer-31](https://www.trustradius.com/products/moodle/reviews): Technologieleiter einer Schule: Moodle sei fuer Lehrkraefte viel zu schwer zu erlernen. (TrustRadius, Moodle Reviews (Schul-Technologieleitung), undatiert, Abruf 2026-11-14, teilweise)
- [peer-32](https://www.trustradius.com/reviews/moodle-2018-12-05-10-10-45): Grosse Lernkurve beim Aufbau und Administrieren von Moodle-Kursen fuer Neulinge. (TrustRadius: Moodle LMS - online learning platform with a bit of a learning curve, 2018-12-05 (aelter), Abruf 2026-11-14, teilweise)
- [peer-57](https://www.capterra.com.de/software/80691/moodle): Dozent: Zeitaufwand fuer einen gut strukturierten Kurs sei erheblich. (Capterra Deutschland, Moodle, undatiert, Abruf 2026-11-14, aktuell)
- [peer-76](https://www.proprofstraining.com/blog/moodle-alternatives/): Kurseinrichtung und Rechteverwaltung wirken fuer nicht technische Kursersteller entwicklerorientiert. (ProProfs Training Blog: 11 Best Moodle Alternatives (Anbieterbias: Wettbewerber), 2026 (Seitentitel), Abruf 2026-11-14, teilweise)
- [reviews-19](https://softwareadvice.de/software/4321/moodle): Oberfläche nicht sehr modern; Zeitaufwand für Dozenten, einen gut strukturierten Kurs zu erstellen, ist erheblich. (Software Advice Deutschland / Moodle, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-32](https://capterra.com/p/80691/Moodle/reviews/): Oberfläche zur Inhaltserstellung ist aus Lehrendensicht kompliziert. (Capterra / Moodle Reviews (Lehrende), undatiert, Abruf 2026-11-14, aktuell)
- [reviews-33](https://www.softwareadvice.com/higher-education/moodle-profile/reviews/): Lernkurve für Administration und Kursaufbau ist für Erstnutzer höher. (Software Advice / Moodle Reviews, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-34](https://www.g2.com/products/moodle/reviews): Kurs-Setup nicht vollständig intuitiv; Upload-Prozesse teils umständlich. (G2 / Moodle Reviews (Suchsnippet), undatiert, Abruf 2026-11-14, teilweise)
- [studien-37](https://files.eric.ed.gov/fulltext/EJ1478923.pdf): Fokusgruppen und UEQ: Themen Usability, Kommunikation und Course Builder; Komplexität als zentrale Adoptionsbarriere, die zu geringer Nutzung und schlechter UX führt. (Llamas, Vilela-Malabanan, Dinawanao, Journal of Education and Learning (EduLearn): One Platform Two Experiences, 2025, Abruf 2026-11-14, aktuell)
- [studien-46](https://link.springer.com/chapter/10.1007/978-3-031-52667-1_9): Lehrende stoßen beim Entwerfen eines Kurses im LMS auf Barrieren; Pandemie machte dies sichtbarer; Vorschlag: Journey Mapping und heuristische Evaluation. (Springer Kapitel: Teacher experience in LMS course design (User Journey Mapping), 2023, Abruf 2026-11-14, aktuell)
- [studien-47](https://www.europeanproceedings.com/article/10.15405/epsbs.2019.12.04.304): 22 Lehrende: Zeitmangel und unzureichende technische Kenntnisse beeinträchtigen die Entwicklung von E-Kursen. Ältere Quelle. (European Proceedings: Using Moodle LMS in University's Educational Process: Teaching Experience (Minin University), 2019, Abruf 2026-11-14, teilweise)
- [tracker-34](https://www.catalyst-au.net/blog/improved-educators-experience-moodle-5-1): Moodle-Partner beschreibt 5.1 als Roadmap-Schritt, um Zeit zu sparen, Unordnung zu reduzieren und Bedienung zu vereinfachen; Activities overview umfasst nun alle großen Aktivitätstypen. (Catalyst AU: Moodle 5.1 Educator Experience (Snippet), 2025-10, Abruf 2026-11-14, gelöst)
- [tracker-55](https://files.eric.ed.gov/fulltext/EJ1478923.pdf): Fokusgruppen mit 6 Lehrenden und 6 Studierenden plus UEQ zu Moodle-basiertem LMS; sechs Themen u. a. Usability, Kommunikation, Course Builder. (ERIC EJ1478923: Needs and challenges of academics and students (Snippet), 2024-08, Abruf 2026-11-14, unklar)
- [tracker-56](https://link.springer.com/chapter/10.1007/978-3-031-52667-1_9): Studie mit User Journey Mapping und heuristischer Evaluation: Lehrende stoßen beim Kursdesign im LMS auf Barrieren. (Springer Chapter Cukierman 2024: UX-Methoden für Lehrende in Moodle (Snippet), 2024, Abruf 2026-11-14, unklar)

### PP-08: Bewertungsbuch ist verwirrend und fehleranfällig

- Rang 8, Gewicht 20,90 (Quellen 15, mittlere Schwere 1,94)
- Rollen: Lehrende; Kategorie: Bewertung
- Lösungstyp: Theme-Einstellung, Default-Konfiguration, Plugin
- Story-IDs: US-E06-010, US-E06-009, US-E02-006

**Beschreibung.** Aggregationstypen, Gewichtungen und Kategorien gelten als verwirrend (sinngemäß: ein kopfschmerzauslösendes Geflecht); Fehler bei Extra Credit und Nullwerten; Lehrende nutzen den Funktionsumfang deshalb kaum; Hochschulen nennen das Gradebook als Wechselgrund.

> "confusing, headache-inducing, tangle" (wörtlich laut Snippet, [community-64](https://staff.lawrence.edu/rexj/tag/gradebook/))

**Ursache in Moodle.** Fakt (studien-44): Moodle-Doku nannte das Gradebook einst das vielleicht größte Usability-Problem, Usability litt unter Backend-Entscheidungen. Fakt (tracker-33): 4.2 verbesserte den Grader Report. Annahme: Das Datenmodell bildet alle Bewertungsschemata ab und legt diese Komplexität offen.

**Lösung in [PRODUKTNAME].** Vereinfachte Bewertungsbuch-Ansicht als Default (Darstellung im Theme, Datenmodell des Kerns unverändert), Natural-Aggregation (bereits Moodle-Standard) beibehalten und alternative Schemata nur auf Wunsch zeigen, Bewertungsfortschritt sichtbar, Lehrenden-Dashboard mit offenen Bewertungen.

**Lücke im Backlog.** Neue Story: Assistent für Notenschema und Gewichtung mit Vorschau der Endnotenberechnung (Persona P02, Epic E06).

**Belege**

- [community-64](https://staff.lawrence.edu/rexj/tag/gradebook/): Hochschul-IT beschreibt das Bewertungsbuch als verwirrendes, kopfschmerzauslösendes Geflecht. (Lawrence University: Moodle: Demystifying the Gradebook, undatiert, Abruf 2026-11-14, aktuell)
- [community-65](https://stolafcarleton.teamdynamix.com/TDClient/1893/StOlaf/KB/Article/142474/Moodle-Gradebook-FAQs): Aggregationstypen gelten als verwirrend; Empfehlung, fast immer Natural zu nutzen. (St. Olaf/Carleton: Moodle Gradebook FAQs, undatiert, Abruf 2026-11-14, aktuell)
- [community-66](https://sites.up.edu/tl/?p=747): Bewertungsbuch anfangs verwirrend und frustrierend. (Hochschul-Tech-Tipp (sites.up.edu), undatiert, Abruf 2026-11-14, aktuell)
- [community-67](https://teaching.nmc.edu/circumventing-an-extra-credit-moodle-gradebook-bug/): Fehler bei Eingabe von Werten über 100 % im Grader Report (Extra Credit). (NMC Teaching: Circumventing an extra credit Moodle gradebook bug, undatiert, Abruf 2026-11-14, unklar)
- [community-68](https://facultysupport.lsu.edu/updates/moodle-45-known-issues/): Kategorie mit Wert null unter Natural-Aggregation erzeugt Division-durch-null-Fehler. (LSU Faculty Support: Moodle 4.5 known issues, 2025-06-12, Abruf 2026-11-14, unklar)
- [peer-48](https://www.peerspot.com/products/comparisons/litmos_vs_moodle): Zusammenfassung der Nutzerkritik: Komplexitaet, schwierige UI, Wunsch nach einfacherer Navigation, Multi-Tenancy, besserer Notenverwaltung und Login-Session-Handling; Gradebook-Formelprobleme genannt. (PeerSpot, Vergleich Litmos vs Moodle, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-36](https://www.capterra.com/p/80691/Moodle/reviews/?page=12): Navigationsmenü, Bewertungsübersicht (Gradebook) und Feedbacksystem schwer zu bedienen (gleicher Reviewer lobt Gradebook zugleich). (Capterra / Moodle Reviews S. 12, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-37](https://www.trustradius.com/products/moodle/reviews/all): Bei einfachen Bewertungsstrukturen gut, bei mehreren Gewichtungen frustrierende Lernkurve. (TrustRadius / Moodle Reviews, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-38](https://www.g2.com/products/moodle-lms/reviews): Wunsch nach anschaulicherer, visueller Berechnung der Endnoten. (G2 / Moodle Reviews (Suchsnippet), undatiert, Abruf 2026-11-14, aktuell)
- [studien-41](https://addi.ehu.eus/handle/10810/64709): Interviews mit 26 Lehrenden: Die Moodle-Bewertungsübersicht (Gradebook) ist schwer zu bedienen, daher wird ihr Funktionsumfang selten genutzt; externes Tool Forge erleichterte die Definition. (Universidad del País Vasco (ADDI): Facilitating complex assessment using Moodle, Interactive Learning Environments, 2022, Abruf 2026-11-14, teilweise)
- [studien-42](https://sites.google.com/u.boisestate.edu/kimberly-woodruff/projects/moodle-gradebook-uxr-design): Beobachtung Lehrender bei Bewertungsaufgaben: Gradebook-Setup wegen unintuitiver Dropdown-Platzierung schwer erreichbar; Lösung per Custom-CSS. (Boise State, Kimberly Woodruff: Moodle Gradebook UXR & Design, undatiert, Abruf 2026-11-14, teilweise)
- [studien-43](https://moodle.com/news/can-moodles-gradebook-improve-platforms-usability-teachers/): Hersteller selbst thematisiert Gradebook als Ansatzpunkt für bessere Usability für Lehrende. (Moodle News (moodle.com): How can Moodle's Gradebook improve the platform's usability for teachers?, undatiert, Abruf 2026-11-14, teilweise)
- [studien-44](https://docs.moodle.org/20/en/Student_projects/Usability_issues/T4): Moodle-Dokumentation bezeichnete das Gradebook als vielleicht größtes Usability-Problem; Usability habe unter Skalierbarkeitsentscheidungen im Backend gelitten. Sehr alte Quelle. (Moodle Docs (Talk: Grades FAQ / Usability issues T4), via Suche, undatiert (Moodle 1.9/2.0-Ära), Abruf 2026-11-14, teilweise)
- [tracker-09](https://tracker-old.moodle.org/browse/MDL-75968): Projektziel: Informationen im Grader Report entrümpeln und Styling überarbeiten, auch Gradebook setup. Belegt anerkannte Überladung der Bewertungsübersicht. (Moodle Tracker MDL-75968: Grader Report entrümpeln (Snippet), undatiert (4.2 Zyklus, ca. 2023), Abruf 2026-11-14, teilweise)
- [tracker-33](https://docs.moodle.org/402/en/Grader_report): 4.2 ersetzt die Einstellung Studierende pro Seite durch einen Records-per-page-Selector, ergänzt Suche, einklappbare Spalten und Feedback-Ansicht im Grader Report. (Moodle Docs 4.2 Grader report / New features (Snippet), 2023, Abruf 2026-11-14, gelöst)
- [tracker-57](https://sites.google.com/u.boisestate.edu/kimberly-woodruff/projects/moodle-gradebook-uxr-design): Beobachtung von Lehrenden bei Bewertungsaufgaben: Gradebook setup schwer erreichbar wegen unintuitiver Dropdown-Platzierung. (Boise State: Moodle Gradebook UXR Design (Snippet), undatiert, Abruf 2026-11-14, teilweise)
- [tracker-58](https://docs.moodle.org/20/en/Student_projects/Usability_issues/T4): Ältere Ranking-Liste nennt das Gradebook als möglicherweise größtes Usability-Problem von Moodle, da Lehrende sich in der Fülle von Optionen nicht zurechtfinden. (Moodle Docs: Student projects Usability issues T4 (Snippet), undatiert (Moodle 1.9/2.0 Ära), älter, Abruf 2026-11-14, teilweise)

### PP-09: Verzeichnisumbau /public in 5.1 zerstört Installationen

- Rang 9, Gewicht 19,56 (Quellen 8, mittlere Schwere 2,44)
- Rollen: Betreiber; Kategorie: Updates
- Lösungstyp: SaaS-Betrieb, Doku
- Story-IDs: US-E20-006, US-E20-007, US-E23-012, US-E29-007

**Beschreibung.** Seit 5.1 müssen Webserver auf /public zeigen und Drittplugins umziehen; Hosting-Panels und Shared Hosting kommen damit nicht zurecht, Updates bis 5.1.3 und 5.2 scheitern oder zerstören Installationen; Dienstleister schreiben eigene Anleitungen.

> "Moodle has introduces new "securities" that require the public HTML to be inside the Moodle folder" (wörtlich laut Snippet, [betrieb-18](https://forum.virtualmin.com/t/moodle-v5-1-and-moodle-v5-1-1-scripts-break-the-moodle-installation/135992))

**Ursache in Moodle.** Fakt (tracker-39, betrieb-14): Upgrade blockiert, bis der Webserver umkonfiguriert ist. Fakt (betrieb-18, tracker-40): Panel-Installer und Shared Hosting berücksichtigen die Struktur nicht. Annahme: Die Änderung ist sicherheitstechnisch sinnvoll, wurde aber ohne Migrationswerkzeug für Nicht-Profis ausgeliefert.

**Lösung in [PRODUKTNAME].** In der SaaS ist die /public-Struktur Teil der Container-Images und für Kunden unsichtbar; für Selbsthoster liefern offizielle Deployment-Artefakte (Container, Webserver-Konfiguration) die Struktur fertig mit; Migrationsservice für bestehende Instanzen.

**Belege**

- [betrieb-13](https://support.openlms.net/hc/en-us/articles/25767173553180-Moodle-5-0-And-5-1-Essential-Release-Highlights): Die Verzeichnis-Umstrukturierung verlangt ab 5.1, dass Webserver auf das neue Verzeichnis /public zeigen; die Quelle ordnet die Umstrukturierung 5.0 zu, die offiziellen Docs 5.1. (Open LMS Support: Moodle 5.0 and 5.1 Essential Release Highlights, undatiert (behandelt 5.1, daher frühestens 2025), Abruf 2026-11-14, aktuell)
- [betrieb-14](https://docs.moodle.org/500/en/Upgrading_Moodle): Beim Upgrade auf 5.1 muss der Webserver umkonfiguriert werden; im alten Pfad installierte Drittanbieter-Plugins müssen in die entsprechenden Pfade unter /public verschoben werden, sonst läuft das Upgrade nicht weiter. (Moodle Docs 5.0: Upgrading Moodle, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-17](https://docs.moodle.org/500/en/Upgrading_Moodle): Ohne Zugriff auf die Apache-Konfiguration (Shared Hosting) soll eine .htaccess-Datei im public-Ordner helfen, sofern FallbackResource-Overrides erlaubt sind; Hosting-Umgebungen ohne diese Rechte haben Probleme. (Moodle Docs 5.0: .htaccess-Alternative für /public, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-18](https://forum.virtualmin.com/t/moodle-v5-1-and-moodle-v5-1-1-scripts-break-the-moodle-installation/135992): Das Installationsskript des Hosting-Panels berücksichtigte die neue /public-Struktur nicht und zerstörte Installationen; das Umstellen der Document Root auf /public allein half laut einem Nutzer nicht. (Virtualmin Forum: Moodle V5.1 and V5.1.1 scripts break the Moodle installation, undatiert (nach Release 5.1, ca. Ende 2025), Abruf 2026-11-14, aktuell)
- [betrieb-19](https://forum.virtualmin.com/t/update-from-moodle-v5-1-and-moodle-v5-1-3-scripts-break-the-moodle-installation/136840): Auch das Update auf 5.1.3 über die Panel-App scheiterte erneut. (Virtualmin Forum: Update from Moodle V5.1 and V5.1.3 scripts break the Moodle installation, undatiert (2026), Abruf 2026-11-14, aktuell)
- [betrieb-20](https://forum.virtualmin.com/tag/bug-report/6): Thread meldet, dass ein Update von Moodle 5.0.2 auf 5.2 die Installation zerstört. (Virtualmin Forum: Bug-Report-Liste (Update 5.0.2 auf 5.2), 2026-06-10, Abruf 2026-11-14, aktuell)
- [betrieb-22](https://elearning.3rdwavemedia.com/?p=7321): Dienstleister veröffentlichen eigene Schritt-für-Schritt-Anleitungen zur neuen /public-Struktur, was auf Erklärungsbedarf bei Admins hinweist. (3rd Wave Media: How to Upgrade to Moodle 5.1 (Public Folder Structure Explained), undatiert, Abruf 2026-11-14, aktuell)
- [tracker-39](https://docs.moodle.org/501/en/Upgrading): Ab 5.1 liegen web-zugängliche Dateien im Ordner public; Upgrade blockiert, bis Webserver umkonfiguriert ist; Drittplugins müssen in public verschoben werden. (Moodle Docs 5.1: Upgrading, neuer /public Ordner (Snippet), 2025, Abruf 2026-11-14, aktuell)
- [tracker-40](https://moodle.org/mod/forum/discuss.php?d=472107): Shared-Hosting-Admin hat Probleme mit der /public-Struktur; Symlink außerhalb public_html nicht web-erreichbar, Lösung hängt vom Hoster ab. Keine definitive Antwort im Thread. (moodle.org Forum: 5.0 zu 5.1 Upgrade Pathing (Subdomain) (Snippet), 2025/2026, Abruf 2026-11-14, aktuell)

### PP-10: Inhalte schwer auffindbar, zu viele Klicks

- Rang 10, Gewicht 18,12 (Quellen 13, mittlere Schwere 2,05)
- Rollen: Lernende, Lehrende, Betreiber; Kategorie: Navigation
- Lösungstyp: Theme-Einstellung, Plugin
- Story-IDs: US-E02-001, US-E02-002, US-E02-004, US-E02-005, US-E02-009, US-E03-001, US-E03-009

**Beschreibung.** Kursseiten sind mit Links und Dokumenten überladen, Funktionen liegen in mehreren Ebenen, Wechsel zwischen Kursen und Aufgaben kostet Klicks; nur 57 % der Studierenden finden Dinge leicht im VLE; defekte Links verhindern Onboarding.

> "Moodle's structure is confusing, cluttered. Nothing is clearly headed or structured" (wörtlich laut Snippet, [community-10](https://se.trustpilot.com/review/moodle.com))

**Ursache in Moodle.** Fakt (community-24): Moodle räumt mehr Klicks als erwartet ein. Annahme: Navigation ist kursraumzentriert, ohne kursübergreifende Aufgabensicht und globale Suche.

**Lösung in [PRODUKTNAME].** Flache Primärnavigation, Dashboard mit "Als Nächstes" und Fristen, globale Suche, Vor- und Zurück zwischen Aktivitäten, "Weiter lernen"-Einstieg.

**Belege**

- [community-01](https://lr.eu.psf.lt/r/Monash/comments/1b2xn4x/where_to_complain_about_the_new_moodle): Studierende empfinden die neue Moodle-Oberfläche für Education-Units als schwer navigierbar. (Reddit r/Monash: Where to complain about the new Moodle (via Spiegel lr.eu.psf.lt), 2024-02-29, Abruf 2026-11-14, aktuell)
- [community-10](https://se.trustpilot.com/review/moodle.com): Studierende/r nennt Moodle schlechteste Plattform für College-Studierende, Struktur unübersichtlich und überladen. (Trustpilot moodle.com (Länderseite se.), undatiert, Abruf 2026-11-14, teilweise)
- [community-14](https://se.trustpilot.com/review/moodle.com): Links führen auf falsche Seiten, daher kein Onboarding von Studierenden möglich. (Trustpilot moodle.com, undatiert, Abruf 2026-11-14, unklar)
- [community-24](https://www.capterra.com/p/80691/Moodle/reviews/): Moodle räumt selbst ein, dass Wechsel zwischen Kursen und Aufgaben mehr Klicks erfordert als erwartet. (Capterra: Antwort von Moodle auf Review, undatiert, Abruf 2026-11-14, teilweise)
- [peer-30](https://www.trustradius.com/products/moodle/reviews/all): Oberflaeche nicht intuitiv; man muss wissen, wonach man sucht, um effektiv zu navigieren; manche Funktionen erfordern mehrere Ebenen Drill-down. (TrustRadius, Moodle Reviews, undatiert, Abruf 2026-11-14, teilweise)
- [peer-38](https://www.peerspot.com/products/moodle-pros-and-cons): Groesster Verbesserungsbereich sei die UI; Navigation solle einfacher werden. (PeerSpot, Moodle Pros and Cons, undatiert, Abruf 2026-11-14, teilweise)
- [peer-50](https://capterra.com/p/80691/Moodle/reviews/): Kursseiten schwer zu navigieren; oft zu viele Klicks, um bestimmte Dokumente zu finden. (Capterra, Moodle Reviews, 2026 (Seitentitel), Abruf 2026-11-14, aktuell)
- [peer-73](https://nl-be.trustpilot.com/review/moodle.com): Defekte Links fuehrten auf falsche Seiten; 1-Stern-Review eines Studierenden nennt Moodle das Schlechteste fuer College-Studierende. (Trustpilot, moodle.com, undatiert, Abruf 2026-11-14, unklar)
- [reviews-17](https://www.getapp.com/education-childcare-software/a/moodle/reviews/): Kursseiten sind mit Links und Dokumenten überladen, dadurch schwer zu verfolgen. (GetApp / Moodle Reviews, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-22](https://capterra.com/p/80691/Moodle/reviews/): Tab-Navigation nervt, nichts ist intuitiv, Benachrichtigungen fallen meist aus, externe Links oft kaputt. (Capterra / Moodle Reviews (Lernende), undatiert, Abruf 2026-11-14, teilweise)
- [reviews-28](https://www.trustradius.com/products/moodle): Oberfläche altert, manche Funktionen erfordern Klicks durch mehrere Ebenen. (TrustRadius / Moodle, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-31](https://capterra.com/p/80691/Moodle/reviews/): Teilnehmende bzw. deren Informationen werden in Kursen nicht angezeigt. (Capterra / Moodle Reviews (Spanisch), undatiert, Abruf 2026-11-14, unklar)
- [reviews-77](https://www.trustpilot.com/review/moodle.net): Struktur verwirrend und überladen, Zugriff auf Ressourcen und Materialien schlecht; Benachrichtigungen verzögert oder fehlend. (Trustpilot / moodle.net, undatiert, Abruf 2026-11-14, teilweise)
- [studien-17](https://www.brocku.ca/pedagogical-innovation/wp-content/uploads/sites/53/Mission-LMS-Sandbox-Feedback-Survey-Results.pdf): Überwiegend Studierende kritisierten das Moodle-Layout als unorganisiert und verwirrend; Brightspace wurde als intuitiv gelobt. (Brock University: Mission LMS Sandbox Feedback Survey Results, undatiert, Abruf 2026-11-14, unklar)
- [studien-24](https://www.jisc.ac.uk/blog/what-students-really-think-about-their-digital-experience-in-higher-education): Nur 57 % der HE-Studierenden stimmten zu, auf ihrem VLE Dinge leicht finden zu können. LMS-übergreifend, älter. (Jisc Blog: What students really think about their digital experience, 2019, Abruf 2026-11-14, unklar)
- [studien-33](https://blogs.kcl.ac.uk/digitaleducation/redesigning-keats/): UX-Forschung: Studierende hatten Schwierigkeiten, Schlüsselinformationen zu finden; das obere Menü nahm beim Scrollen zu viel Platz ein; Card-Sorting führte zu neuem Menü. (King's College London Digital Education Blog: Redesigning KEATS, undatiert (2024/2025), Abruf 2026-11-14, teilweise)
- [studien-45](https://eajess.ac.tz/index.php/eajess/en/article/download/440/390/773): Lehrende stießen auf Usability-Probleme bei Navigation, Inhalt, Layout, Interaktion, Feedback sowie Hilfe und Support; Empfehlung: nutzerfreundlichere Oberfläche und Schulungen. (East African Journal of Education and Social Sciences: Moodle usability from educators' perspectives (National Institute of Transport, Tansania), 2023, Abruf 2026-11-14, aktuell)
- [tracker-60](https://blogs.kcl.ac.uk/digitaleducation/redesigning-keats/): Studierende hatten Mühe, Schlüsselinformationen zu finden; die Top-Navigation nahm beim Scrollen zu viel Platz ein. Nach Card Sorting und Redesign vervierfachte sich positives Sentiment in Usability-Tests. (King's College London: Redesigning KEATS (Snippet), undatiert (Moodle 4 Ära), Abruf 2026-11-14, teilweise)
- [tracker-71](https://www.trustradius.com/products/moodle): Ca. 8,7/10 bei 246 Reviews (andere Seite 7,6/10 bei 65). Kritik: Interface in die Jahre gekommen, Funktionen erfordern Klicks über mehrere Ebenen, Kurskopie zwischen Semestern umständlich. (TrustRadius: Moodle (Snippet), 2026 (Snapshot), Abruf 2026-11-14, aktuell)
- [tracker-80](https://lr.eu.psf.lt/r/Monash/comments/1b2xn4x/where_to_complain_about_the_new_moodle): Studierender fragt nach Beschwerdeweg zum neuen Moodle der Monash University und bezeichnet es als Durcheinander. (Reddit r/Monash: Where to complain about the new Moodle (Snippet), 2024-02-29, Abruf 2026-11-14, unklar)

### PP-11: Kommunikation und Kollaboration finden außerhalb von Moodle statt

- Rang 11, Gewicht 15,93 (Quellen 11, mittlere Schwere 1,85)
- Rollen: Lernende, Lehrende; Kategorie: Kommunikation
- Lösungstyp: Theme-Einstellung, Plugin
- Story-IDs: US-E09-006, US-E09-008, US-E09-009, US-E09-001, US-E17-010

**Beschreibung.** 68,4 % von 600 Studierenden nutzen WhatsApp, nur 23,6 % Moodle für Austausch; HQ-Research: Messaging erfüllt Bedürfnisse nicht; SUS für Kollaborationsfunktionen nur 46,75; Videokonferenzen fehlen.

> "Moodle Messaging isn't meeting their needs" (wörtlich laut Snippet, [community-56](<https://moodle.org/theme/moodleorg/pix/ux/Messaging Research Report - External Summary.pdf>))

**Ursache in Moodle.** Fakt (tracker-23): HQ-Research zu Messaging. Annahme: Foren und Messaging folgen älteren Interaktionsmustern; Gruppenkommunikation ist durch Datenschutzvorgaben eingeschränkt.

**Lösung in [PRODUKTNAME].** Lesbare, moderne Foren, Direktnachrichten mit Erreichbarkeitszeiten (ohne Online-Status und Lesebestätigungen, ADR-0007), Gruppenbereich für Projektarbeit, BigBlueButton (Kern-Plugin mod_bigbluebuttonbn) und optionale Teams- und Zoom-Anbindung, die ab Werk aus ist und nur mit Hinweis auf die Datenübermittlung an Drittanbieter und protokollierter Bestätigung aktiviert wird (US-E17-010).

**KI-Bezug (nur Hinweis).** Optional im KI-Paket: Forenzusammenfassung für Lehrende (US-E27-007).

**Belege**

- [community-41](https://uow.edu.au/student/learning-platform-review-survey/2023-report): Kontakt zu Mitstudierenden über Moodle schwieriger als zum Lehrteam; Wünsche nach Dark Mode und Feedback nach Prüfungen. (University of Wollongong: Findings of the 2023 Learning Platform Review, 2023, Abruf 2026-11-14, teilweise)
- [community-55](https://scite.ai/authors/parmeswar-ramkissoon-RZNVVW): 600 Studierende: 68,4 % nutzen WhatsApp, nur 23,6 % Moodle für Austausch. (Ramkissoon et al.: Studie Mauritius, WhatsApp vs. Moodle, undatiert, Abruf 2026-11-14, aktuell)
- [community-56](<https://moodle.org/theme/moodleorg/pix/ux/Messaging Research Report - External Summary.pdf>): Moodles eigene Forschung: Messaging erfüllt Bedürfnisse der Studierenden nicht, Gruppennachrichten durch Datenschutz eingeschränkt. (Moodle HQ: Messaging Research Report, External Summary, undatiert, Abruf 2026-11-14, teilweise)
- [community-57](https://ajet.org.au/index.php/AJET/article/view/7633): LMS decken nicht alle Kommunikationsbedürfnisse; Discord/Teams fördern Peer-Austausch. (Heinrich/Thomas/Kahu: Course and cohort communication spaces in Discord, Teams, and Moodle (AJET), 2022, Abruf 2026-11-14, aktuell)
- [community-58](https://www.ijee.ie/1atestissues/Vol35-1B/10_ijee3729.pdf): Alltägliche Diskussionen finden nicht in Moodle statt, sondern in WhatsApp/Telegram-Gruppen. (IJEE Vol 35: Telegram-Gruppen vs. Moodle-Foren, undatiert (ältere Quelle), Abruf 2026-11-14, aktuell)
- [community-61](https://real.mtak.hu/218940): Mehrheit bewertet Usability als angemessen, Kollaborations- und Benachrichtigungsfunktionen aber entwicklungsbedürftig. (REAL MTAK: Ungarische Hochschulstudie zur Moodle-Usability, 2025, Abruf 2026-11-14, aktuell)
- [peer-56](https://www.capterra.com/p/80691/Moodle/reviews/?page=2): Funktionen wie Videoanrufe fehlen, man ist auf externe Software angewiesen. (Capterra, Moodle Reviews (Portugiesisch), undatiert, Abruf 2026-11-14, teilweise)
- [studien-03](https://real.mtak.hu/218940): SUS-basierte Befragung: Mehrheit bewertet Moodle als angemessen benutzbar, Kollaborations- und Benachrichtigungsfunktionen werden als verbesserungsbedürftig markiert. (Berényi, Studie zu Moodle-Usability bei ungarischen Studierenden (REAL MTAK), 2025, Abruf 2026-11-14, aktuell)
- [studien-04](https://eprints.bournemouth.ac.uk/34728/1/190920_vertesi_usabilityevaluation_v19_resubmitted.pdf): Zitierte Vergleichsstudie: SUS für Moodles Remote-Kollaborationsfunktionen nur 46,75 (ernste Usability-Probleme), mit Drittwerkzeug Drag&Share 89,5. (Vertesi, Dogan, Stefanidis: Usability evaluation of virtual learning environments (Bournemouth University), 2019-09 (Manuskript), Abruf 2026-11-14, unklar)
- [studien-19](https://www.educause.edu/ecar/research-publications/foundations-for-a-next-generation-digital-learning-environment-faculty-students-and-the-lms/satisfaction-with-lms-functionality): LMS-übergreifend: Zufriedenheit am höchsten bei Basisfunktionen, am niedrigsten bei Funktionen für Kollaboration und Engagement. Nicht Moodle-spezifisch, älter. (EDUCAUSE ECAR: Satisfaction with LMS Functionality, 2014, Abruf 2026-11-14, teilweise)
- [tracker-23](https://moodle.org/theme/moodleorg/pix/ux/Messaging%20Research%20Report%20-%20External%20Summary.pdf): HQ-Research: Moodle Messaging erfüllt Bedürfnisse der Studierenden nicht; Lücken bei Gruppen- und Privatnachrichten, Erwartungen geprägt durch WhatsApp. Stichprobe klein (8 Lehrende, 3 Admins, 6 Studierende) und nicht repräsentativ. (Moodle HQ UX Research: Messaging Research Report External Summary (Snippet), 2022-09, Abruf 2026-11-14, aktuell)
- [tracker-67](https://real.mtak.hu/id/eprint/218940): Mehrheit bewertet Moodle-Usability als angemessen; Kollaborations- und Benachrichtigungsfunktionen als verbesserungsbedürftig markiert. (Berényi 2025: SUS bei ungarischen Studierenden (Snippet), 2025, Abruf 2026-11-14, unklar)
- [tracker-68](https://core.ac.uk/download/186323787.pdf): Studierende bewerten die VLE-Usability im Mittel mit SUS 59,36, Mitarbeitende mit 53,15; ein früherer Wert für Moodle-Kollaborationsfunktionen von 46,75 deutet auf ernste Usability-Probleme. (Core.ac.uk: SUS Studierende vs. Personal (Snippet), undatiert, älter, Abruf 2026-11-14, unklar)

### PP-12: Benachrichtigungen kommen zu spät, zu viel oder gar nicht

- Rang 12, Gewicht 15,20 (Quellen 10, mittlere Schwere 2,00)
- Rollen: Lernende, Lehrende, Betreiber; Kategorie: Kommunikation
- Lösungstyp: Theme-Einstellung, Plugin, SaaS-Betrieb, Default-Konfiguration
- Story-IDs: US-E02-011, US-E02-002, US-E04-007, US-E08-008, US-E11-004, US-E23-001

**Beschreibung.** Fristerinnerungen kommen verspätet oder nach Fristende, wichtige Updates gehen unter, Staff mit Kategorie-Einschreibung erhält Hunderte E-Mails; Push ab Android 12/14 ohne Freigabe unzuverlässig; Forenbeiträge werden erst nach 5 Minuten versendet.

> "Notifications can be delayed or sometimes don't come at all. And if your internet is slow, Moodle gets sluggish." (wörtlich laut Snippet, [peer-72](https://nl-be.trustpilot.com/review/moodle.com))

**Ursache in Moodle.** Fakt (tracker-52): 5-Minuten-Bearbeitungsfrist und Digest-Optionen. Fakt (studien-62, tracker-51): Geräteberechtigungen. Annahme: Zustellung hängt von Cron-Intervallen und Mailkonfiguration des Betreibers ab.

**Lösung in [PRODUKTNAME].** Gebündelte Benachrichtigungen, Push mit dokumentiertem Datenfluss (Kern-Ausgabe über den Airnotifier-Dienst, Information der Nutzenden vor Aktivierung), Fristen-Widget, freundliche Erinnerungen, Monitoring der Cron- und Mailzustellung im Betrieb.

**Belege**

- [community-19](https://www.getapp.com/education-childcare-software/a/moodle/features/): Benachrichtigungen zu Abgabefristen kommen verspätet, E-Mails teils erst nach Fristende. (GetApp: Moodle Features/Reviews, undatiert, Abruf 2026-11-14, unklar)
- [community-77](https://city-uk-ett.libguides.com/staff/moodle/alerts-notifications/programme-admin): Personal mit Kategorie-Einschreibung kann Hunderte E-Mails pro Tag erhalten. (City University London: Programme admin alerts and notifications, undatiert, Abruf 2026-11-14, aktuell)
- [peer-60](https://www.getapp.de/software/10246/moodle): Nutzerin berichtet, dass Fristerinnerungen teils verspaetet oder gar nicht ankommen; Kursseiten mit vielen Links und Dokumenten erschweren die Orientierung; ein Review spricht von einem Look wie aus den 2010er-Jahren. (Software Advice / Capterra / GetApp DE (Suchzusammenfassung), undatiert, Abruf 2026-11-14, teilweise)
- [peer-72](https://nl-be.trustpilot.com/review/moodle.com): Benachrichtigungen kommen verspaetet oder gar nicht; bei langsamem Internet wird Moodle traege. (Trustpilot, moodle.com, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-41](https://www.getapp.com/education-childcare-software/a/moodle/reviews/432922e88e/): Benachrichtigungen zu Abgabefristen kommen stark verzögert, meist per E-Mail statt über die App. (GetApp / Moodle Review, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-42](https://capterra.com/p/80691/Moodle/reviews/): Benachrichtigungen schlecht organisiert, wichtige Updates gehen unter. (Capterra / Moodle Reviews (Lernende), undatiert, Abruf 2026-11-14, aktuell)
- [studien-61](https://support.isucomm.iastate.edu/?p=5120): Eigene Tests ergaben unzuverlässige Push-Benachrichtigungen der App; Empfehlung, Ankündigungsforen weiter per E-Mail zu versenden. (Iowa State University: Using Moodle Mobile (the mobile app), undatiert, Abruf 2026-11-14, unklar)
- [studien-62](https://docs.moodle.org/501/en/Moodle_app_FAQ): Ab Android 12 keine Kalendererinnerungen ohne Freigabe von Alarmen; Push setzt Geräteeinstellungen voraus, Fehlerquelle für Lernende. (Moodle Docs: Moodle app FAQ, via Suche, undatiert, Abruf 2026-11-14, aktuell)
- [studien-63](https://herdsa.org.au/node/5160): Studierende bearbeiteten Aufgaben nur nach Push-Benachrichtigung und fühlten sich zugleich durch Alerts abgelenkt; Moodle, Canvas, Blackboard gemeinsam betrachtet. (HERDSA: Projekt zu mobiler LMS-Nutzung, undatiert, Abruf 2026-11-14, unklar)
- [tracker-52](https://www.monash.edu/learning-teaching/TeachHQ/moodle/forum/FAQ): Forenbenachrichtigungen werden erst nach 5 Minuten Bearbeitungsfrist versendet; Studierende können Digests wählen, sodass Ankündigungen nicht zuverlässig am selben Tag ankommen. (Moodle Docs: Notifications / Forum-Benachrichtigungen (Monash FAQ, Snippet), undatiert, Abruf 2026-11-14, aktuell)

### PP-13: Abhängigkeit von vielen, teils verwaisten Community-Plugins

- Rang 13, Gewicht 14,90 (Quellen 9, mittlere Schwere 1,80)
- Rollen: Admin, Betreiber, Entwickler; Kategorie: Plugin-Wildwuchs
- Lösungstyp: Plugin, Default-Konfiguration, SaaS-Betrieb
- Story-IDs: US-E14-004, US-E14-005, US-E28-010, US-E18-010, US-E29-006, US-E29-009

**Beschreibung.** Institutionen betreiben bis zu rund 120 Plugins, viele aus der Community; Autoren geben Plugins auf, Qualität und Sicherheit schwanken, Barrierefreiheit von Drittplugins ist nicht durch die Moodle-Konformität gedeckt, Live-Einspielung ist schwierig.

> "Ob diese Plugins für Version 4.1 weiterentwickelt werden und wie gewohnt funktionieren" (wörtlich laut Snippet, [betrieb-27](https://blog.rwth-aachen.de/itc/2023/01/30/moodle-4-1/))

**Ursache in Moodle.** Fakt (betrieb-32, betrieb-34, studien-53): Jedes Plugin erhöht Aufwand und Fehlerquellen; es gibt einen formalen Adoptionsprozess für verwaiste Plugins; Konformität liegt beim Plugin-Anbieter. Annahme: Funktionslücken im Kern werden historisch über Plugins geschlossen, was zu Wildwuchs führt.

**Lösung in [PRODUKTNAME].** Eine integrierte, von einem Anbieter gepflegte Suite deckt die häufigsten Zusatzbedarfe ab (Reporting, Vorlagen, Zertifikate, Compliance); Feature-Flags statt Einzelinstallation; Erweiterungsübersicht in der Steuerkonsole zeigt Herkunft und Status; Barrierefreiheitstests für jedes Plugin in CI.

**Belege**

- [betrieb-27](https://blog.rwth-aachen.de/itc/2023/01/30/moodle-4-1/): Die RWTH betreibt rund 120 Plugins, viele aus der Community; vor dem Update musste geprüft werden, ob diese weiterentwickelt werden und weiter funktionieren. (RWTH Aachen IT Center Blog: Moodle 4.1, 2023-01-30, Abruf 2026-11-14, aktuell)
- [betrieb-32](https://docs.moodle.org/402/de/Plugins_installieren): Offizielle Doku warnt: Jedes zusätzliche Plugin bringt mehr Konfigurations- und Supportaufwand, Fehlerquellen und Upgrade-Aufwand. (Moodle Docs (de) 4.2: Plugins installieren, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-34](https://moodledev.io/general/community/plugincontribution/adoption): Für verwaiste Plugins existiert ein formaler Prozess zur erzwungenen Übernahme durch neue Maintainer; verwaiste Plugins sind also ein bekanntes Strukturproblem. (moodledev.io: Plugin adoption, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-65](https://blog.rwth-aachen.de/itc/2023/01/30/moodle-4-1/): Kennzahl: rund 120 Plugins in einer großen deutschen Hochschulinstallation. (RWTH Aachen IT Center Blog: Moodle 4.1 (Kennzahl Plugins), 2023-01-30, Abruf 2026-11-14, teilweise)
- [community-05](https://news.ycombinator.com/item?id=29275470): Benötigte Plugins sind oft für Jahre alte Moodle-Versionen gebaut und von Autoren aufgegeben. (Hacker News: Ask HN: Why is there no good open-source LMS?, undatiert (Item-ID deutet auf 2021), Abruf 2026-11-14, aktuell)
- [community-07](https://news.ycombinator.com/item?id=37939576): Code mit Altlasten (rohes HTML, direktes SQL); lockerer Plugin-Hub habe zu vielen Sicherheitslücken geführt. (Hacker News: Show HN: Modern Moodle learning platform open-source alternative, undatiert (Item-ID deutet auf 2023), Abruf 2026-11-14, teilweise)
- [peer-80](https://twostoryrobot.notion.site/Moodle-Plugins-5c17b0aac3ff4fcd8a7a50d1fe7cc018): Plugins bringen langfristiges Wartungs- und Betriebsrisiko; grosse Schulbezirke testen Upgrades zuerst auf einer separaten Kopie. (Two Story Robot: Moodle Plugins (Hosting-Dienstleister), undatiert, Abruf 2026-11-14, aktuell)
- [reviews-60](https://www.g2.com/products/moodle/reviews): Neue Plugins in ein Live-System einzuspielen ist schwierig. (G2 / Moodle Reviews (Suchsnippet), undatiert, Abruf 2026-11-14, aktuell)
- [studien-53](https://docs.moodle.org/405/en/VPAT): Für Drittanbieter-Plugins und Integrationen ist der jeweilige Anbieter für Konformität verantwortlich; die Moodle-Konformität deckt diese nicht ab. (Moodle Docs VPAT, via Suche, undatiert, Abruf 2026-11-14, aktuell)
- [tracker-47](https://docs.moodle.org/503/en/Plugin_FAQ): Plugins Directory wurde durch Moodle Marketplace ersetzt; einige Anbieter haben ihre Plugins nicht migriert. Für verwaiste Plugins gibt es ein Adoptionsprogramm. (Moodle Docs: Plugin FAQ, Marketplace-Migration (Snippet), 2026, Abruf 2026-11-14, aktuell)

### PP-14: Siteweites Reporting schwach, Plugins nötig

- Rang 14, Gewicht 13,67 (Quellen 13, mittlere Schwere 1,82)
- Rollen: Lehrende, Admin, Management; Kategorie: Reporting
- Lösungstyp: Plugin, Default-Konfiguration
- Story-IDs: US-E10-001, US-E10-002, US-E10-003, US-E10-005, US-E10-006, US-E10-007, US-E28-008

**Beschreibung.** Kursbezogenes Reporting gilt als gut, siteweites als sehr schwach; Report Builder kann Tabellen nicht flexibel kombinieren; Lehrende prüfen mehrere Berichte, um Fortschritt Einzelner zu sehen; G2-Teilwert Tracking und Reporting 7,2.

> "Default reporting in Moodle often lacks the flexibility and depth organizations need for meaningful learner insights." (wörtlich laut Snippet, [community-74](https://www.liberateglobal.com/blogs/get-depth-analytics-moodle-customised-external-reporting-solutions))

**Ursache in Moodle.** Fakt (tracker-18): Report Builder kombiniert Berichte aus mehreren Tabellen offenbar nicht. Fakt (tracker-35): Activities overview ab 5.1 verbessert den Kursüberblick. Annahme: Kein Datenmodell für Programme und Organisationseinheiten im Kern.

**Lösung in [PRODUKTNAME].** Berichtsvorlagen im Report Builder, Kursfortschritt für Lehrende, Programmstatus ohne Export, geplanter Versand, offene Export-API, registrierbare Datenquellen. Die Team-Sicht für Führungskräfte und andere personenbezogene Auswertungen für Dritte sind ab Werk aus und nur nach dokumentierter Freigabe aktivierbar (ADR-0007). Prognosemodelle der Kern-Lernanalytics (tool_analytics, report_insights) bleiben deaktiviert; angeboten werden nur deskriptive Berichte (ADR-0008).

**Belege**

- [community-74](https://www.liberateglobal.com/blogs/get-depth-analytics-moodle-customised-external-reporting-solutions): Standard-Reporting fehlt Tiefe und Flexibilität (kommerzielles Interesse des Anbieters). (Liberate Global: In-depth analytics for Moodle (Anbieterblog), undatiert, Abruf 2026-11-14, teilweise)
- [community-75](https://openedx.atlassian.net/wiki/spaces/OEPM/pages/3904274614/Moodle+-+Course-Level+Analytics+and+Reporting): Kursanalysen deutlich robuster als Site-Reporting; viele Drittanbieter-Tools nötig. (Open edX Wiki: Moodle Course-Level Analytics and Reporting, undatiert, Abruf 2026-11-14, teilweise)
- [peer-34](https://www.trustradius.com/products/moodle/reviews/all): Engagement-Tracking koennte verbessert werden. (TrustRadius, Moodle Reviews, undatiert, Abruf 2026-11-14, teilweise)
- [peer-36](https://www.trustradius.com/reviews/moodle-2014-06-03-08-49-45): Reporting-Werkzeuge spaerlich; fuer angemessene Berichte sind Drittanbieter-Plugins noetig. (TrustRadius: Moodle for Power User Institutions of Higher Education, 2014-06-03 (veraltet), Abruf 2026-11-14, teilweise)
- [peer-37](https://www.trustradius.com/products/moodle/reviews?f=50): Kursbezogenes Reporting gut, standortweites Reporting sehr schwach, Eigenentwicklungen noetig. (TrustRadius, Moodle Reviews, undatiert, Abruf 2026-11-14, teilweise)
- [peer-82](https://openedx.atlassian.net/wiki/spaces/OEPM/pages/3904208917/Moodle+-+Platform-Level+Analytics+and+Reporting): Kein erkennbares natives Analytics-Dashboard auf Plattformebene, nur auf Kursebene; vermutlich Grund fuer den grossen Markt an Analytics-Plugins. (Open edX Wiki: Moodle Platform-Level Analytics and Reporting (Wettbewerberanalyse), undatiert, Abruf 2026-11-14, teilweise)
- [peer-83](https://lambdasolutions.net/blog/moodle-reporting-features-whats-available-how-to-get-more): Begrenzte Standard-Berichtstypen (Logs, Aktivitaet, SCORM, konfigurierbare Berichte); Bias: verkauft eigene Reporting-Loesung. (Lambda Solutions Blog: Moodle Reporting Features (Anbieter von Reporting-Loesung), undatiert, Abruf 2026-11-14, teilweise)
- [reviews-04](https://www.g2.com/compare/learnupon-lms-vs-moodle): G2-Teilwert Tracking & Reporting 7,2 (12 Reviews); auf einer anderen Vergleichsseite Analytics 7,0, laut G2-Zusammenfassung weniger intuitiv als Wettbewerber. (G2 / Vergleichsseite LearnUpon vs Moodle, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-12](https://www.trustradius.com/products/moodle/reviews/all): TrustRadius Teilwert Learning reporting & analytics 7,8 (22 Ratings) gegenüber Kategoriedurchschnitt 8,6. (TrustRadius / Moodle Reviews, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-68](https://www.g2.com/compare/learnupon-lms-vs-moodle): Kursbezogenes Reporting gut, siteweites Reporting sehr schwach, eigene Tools mussten entwickelt werden. (G2 / Vergleichsseite LearnUpon vs Moodle, undatiert, Abruf 2026-11-14, teilweise)
- [reviews-69](https://www.trustradius.com/products/moodle/reviews/all): Reporting-Tools reichen nicht, umfassende Berichte nur über Drittplugins. (TrustRadius / Moodle Reviews, undatiert, Abruf 2026-11-14, teilweise)
- [studien-74](https://academic-publishing.org/index.php/ejel/article/download/2189/2052/4169): Eingebaute Moodle-Berichte auf Logdatenbasis sind überwiegend illustrativ und analytisch begrenzt. (Learning-Analytics-Studie zu Moodle-Berichten, via Suche (Electronic Journal of e-Learning), undatiert, Abruf 2026-11-14, teilweise)
- [studien-75](https://je-lks.org/ojs/index.php/Je-LKS_EN/article/download/1388/615): Lehrende müssen mehrere Bildschirme, Berichte oder Werkzeuge prüfen, um den Fortschritt einzelner Lernender zu sehen. (Je-LKS: Dashboard-Studie zu Moodle, via Suche, undatiert, Abruf 2026-11-14, aktuell)
- [tracker-17](https://tracker-old.moodle.org/browse/MDL-74720): Anfrage nach Option für Admins, die Zahl der Report-Builder-Berichte zu begrenzen; 4.4-Doku nennt inzwischen Limit- und Live-Editing-Einstellungen. (Moodle Tracker MDL-74720: Limit für Custom Reports (Snippet), undatiert (gegen 4.0.1, 2022), Abruf 2026-11-14, gelöst)
- [tracker-18](https://openedx.atlassian.net/wiki/spaces/OEPM/pages/3904208917/Moodle+-+Platform-Level+Analytics+and+Reporting): Externe Analyse: Im Moodle Report Builder können Berichte aus mehreren Tabellen offenbar nicht kombiniert werden. Daher verbreitete Nutzung des Plugins Configurable Reports mit SQL. (Open edX Wiki: Moodle Platform-Level Analytics and Reporting (Snippet), undatiert, Abruf 2026-11-14, teilweise)
- [tracker-19](https://tracker-old.moodle.org/browse/MDL-63233): Älteres Issue fordert vereinfachte Join-Logik im Report Builder bei gleichzeitigem Erhalt sicheren nativen SQL-Reportings für komplexe Fälle. (Moodle Tracker MDL-63233: Report Builder Join-Logik und SQL (Snippet), undatiert, älter, Abruf 2026-11-14, teilweise)
- [tracker-35](https://docs.moodle.org/501/en/course/overview): Activities overview zeigt Termine und Infos für 13 Aktivitätstypen, davon 9 neu in 5.1; anfangs in 5.0 nur Aufgabe voll unterstützt. Adressiert fehlenden Kurs-Überblick für Lehrende. (Moodle Docs 5.1: Activities overview (Snippet), 2025, Abruf 2026-11-14, gelöst)

### PP-15: Uneinheitliche Kursräume zwischen Lehrenden und Fachbereichen

- Rang 15, Gewicht 13,38 (Quellen 7, mittlere Schwere 2,00)
- Rollen: Lernende, Management; Kategorie: Navigation
- Lösungstyp: Plugin, Theme-Einstellung, Default-Konfiguration
- Story-IDs: US-E05-001, US-E05-002, US-E13-005, US-E02-009, US-E12-006

**Beschreibung.** Studierende wünschen einheitlichere Kursräume; Inkonsistenz zwischen Modulen ist frustrierend, besonders bei mehreren Lehrenden; Studie mit 8.622 Studierenden: klare, vorhersehbare Strukturen helfen.

> "confusing and needs time to adjust to" (wörtlich laut Snippet, [community-39](https://www.ucl.ac.uk/changemakers/student-perceptions-consistency-across-moodle-module-design-key-content-view-across-cpa))

**Ursache in Moodle.** Fakt (studien-32): Konsistenz ist die meistgesuchte Qualität. Annahme: Moodle gibt Lehrenden volle Gestaltungsfreiheit ohne institutionelle Vorlagen oder Leitplanken.

**Lösung in [PRODUKTNAME].** Kursvorlagen und Vorlagenbibliothek, Vorlagen für Kurs-Startseiten im Builder, Seitenlayouts für Kernseiten und konsistente Orientierungselemente.

**Belege**

- [community-38](https://wp.lancs.ac.uk/lu-digitaldigest/2023/06/26/user-experience-what-do-students-like-to-see-in-a-moodle-space/): Studierende wünschen einheitlichere Kursräume über Fachbereiche hinweg; einklappbare Abschnitte gelten als größter Hebel. (Lancaster University Digital Digest: What do students like to see in a Moodle space?, 2023-06-26, Abruf 2026-11-14, aktuell)
- [community-39](https://www.ucl.ac.uk/changemakers/student-perceptions-consistency-across-moodle-module-design-key-content-view-across-cpa): 16 Masterstudierende: inkonsistentes Moduldesign verwirrt und erfordert Eingewöhnung. (UCL ChangeMakers: Student Perceptions of Consistency Across Moodle Module Design, undatiert, Abruf 2026-11-14, aktuell)
- [community-40](https://info.lse.ac.uk/current-students/part-of-lse/assets/documents/Change-makers/research-archive/2019-20/31-Moodle.pdf): Studierende kritisieren unintuitive Dateiverwaltung und Kursvorlagen; Empfehlung: Struktur in allen Kursen standardisieren. (LSE Change Makers 2019-20: 31 Moodle, 2020 (ältere Quelle), Abruf 2026-11-14, teilweise)
- [reviews-67](https://www.getapp.com/education-childcare-software/a/moodle/reviews/): Flexibilität führt ohne Steuerung zu inkonsistentem Kursdesign und Navigation. (GetApp / Moodle Reviews, undatiert, Abruf 2026-11-14, aktuell)
- [studien-22](https://www.umass.edu/ideas/digest/access-flexibility-and-intention-what-students-really-need-2026): 8.622 Studierende an 41 Institutionen: Studierende profitieren von klaren, gut organisierten LMS-Strukturen mit vorhersehbaren Elementen. Sekundärquelle, LMS-übergreifend. (UMass IDEAS Digest: EDUCAUSE 2026 Students and Technology Report, 2026-05-26, Abruf 2026-11-14, aktuell)
- [studien-26](https://ojs.library.lancs.ac.uk/lue/article/view/18): Studierende wünschen mehr Konsistenz im Kursraum-Design über Fachbereiche hinweg; Inkonsistenz schlimmer bei Modulen mit mehreren Lehrenden. (Walkden, Owens: What students want: UX of Moodle at Lancaster University (Lancaster University Education Conference), 2024, Abruf 2026-11-14, aktuell)
- [studien-31](https://www.ucl.ac.uk/changemakers/student-perceptions-consistency-across-moodle-module-design-key-content-view-across-cpa): Fokusgruppen mit 16 Masterstudierenden: Inkonsistenz zwischen Modulen ist frustrierend und verwirrend. (UCL ChangeMakers: Student Perceptions of Consistency Across Moodle Module Design (CPA, IOE), 2021, Abruf 2026-11-14, aktuell)
- [studien-32](https://www.ucl.ac.uk/changemakers/student-perceptions-consistency-across-moodle-module-design-key-content-view-across-cpa): Konsistenz ist die meistgesuchte Qualität in der Erfahrung Studierender, nicht zwingend identische Elemente. (UCL ChangeMakers (Arts & Humanities), via Suche, undatiert, Abruf 2026-11-14, aktuell)
- [tracker-54](https://ojs.library.lancs.ac.uk/lue/article/download/18/22/65): Hauptthema: Studierende wünschen einheitlicheres Design der Moodle-Kursräume über Fachbereiche hinweg; Problem verschärft bei mehreren Lehrenden pro Modul; Vorschlag gemeinsamer Templates. (Lancaster University: What students want, UX von Moodle (Snippet), 2024, Abruf 2026-11-14, aktuell)

### PP-16: Steile Lernkurve und überwältigende Funktionsfülle

- Rang 16, Gewicht 11,76 (Quellen 7, mittlere Schwere 2,00)
- Rollen: Lehrende, Management; Kategorie: Administration
- Lösungstyp: Default-Konfiguration, Plugin, Onboarding
- Story-IDs: US-E14-004, US-E14-006, US-E12-007, US-E01-005, US-E14-003

**Beschreibung.** Häufigste Kritik in Review-Zusammenfassungen: nicht benutzerfreundlich, zu viele Optionen und versteckte Funktionen, steile Lernkurve; HQ nennt Einfachheit selbst als Priorität.

> "Moodle's interface not user-friendly, often overwhelmed by complex settings and a steep learning curve" (wörtlich laut Snippet, [betrieb-59](https://www.g2.com/products/moodle/reviews))

**Ursache in Moodle.** Fakt (reviews-26, tracker-29): G2-Zusammenfassung und HQ-Roadmap. Annahme: Moodle muss als Allzweck-LMS alle Szenarien bedienen und zeigt standardmäßig alle Funktionen allen Rollen.

**Lösung in [PRODUKTNAME].** Feature-Flags pro Instanz, Kategorie und Kurs blenden ungenutzte Funktionen aus; Starter-Sites mit zielgruppenspezifischen Presets; Einführungstour.

**Belege**

- [betrieb-59](https://www.g2.com/products/moodle/reviews): Häufigste Kritik: Oberfläche nicht benutzerfreundlich, überwältigende Einstellungen, steile Lernkurve. (G2: Moodle Reviews (Pros und Cons), undatiert, Abruf 2026-11-14, teilweise)
- [community-28](https://www.g2.com/products/Moodle/reviews): Häufigste Kritik: umständliche Oberfläche und steile Lernkurve für Einsteiger. (G2: Moodle Reviews (Dislikes-Zusammenfassung), Stand bei Abruf, Abruf 2026-11-14, teilweise)
- [community-80](https://blogs.ubc.ca/collaboration/?p=393): Hauptschwächen: Alter und zu viele Optionen. (UBC Blog: Moodle Collaboration, undatiert (ältere Quelle), Abruf 2026-11-14, teilweise)
- [peer-26](https://www.gartner.com/reviews/market/higher-education-learning-management-systems/vendor/moodle): Starkes, flexibles LMS, aber Funktionen und Plugins wirken ueberladen; die Mobile App braucht mehr Funktionen und muss problemlos laufen (Bewertung 3,0 bzw. 4,0). (Gartner Peer Insights, Higher Education LMS, 2025-01-22, Abruf 2026-11-14, aktuell)
- [peer-65](https://www.g2.com/products/moodle/reviews?qs=pros-and-cons): G2 fasst zusammen: nicht benutzerfreundlich wegen Komplexitaet und steiler Lernkurve; komplexe Administration und mangelnde Intuitivitaet als haeufige Beschwerden. (G2, Moodle Pros and Cons (G2-KI-Zusammenfassung), 2026 (Seitentitel), Abruf 2026-11-14, aktuell)
- [reviews-03](https://www.g2.com/compare/odoo-elearning): G2 Top-Cons: 'Not User-Friendly' (9 bzw. 11 Reviews), 'Lack of Intuitiveness' (7 Reviews), 'Limited Features' (11 Reviews), 'Cumbersome Interface' (4 Reviews). KI-generierte Zusammenfassung von G2. (G2 / Vergleichsseite Moodle vs Odoo eLearning, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-25](https://www.g2.com/products/moodle/reviews): So viele Optionen, Einstellungen und 'versteckte' Funktionen, dass das System überwältigend wirkt; manche Einstellungen schwer zu finden. (G2 / Moodle Reviews (Suchsnippet), undatiert, Abruf 2026-11-14, aktuell)
- [reviews-26](https://www.g2.com/products/moodle/reviews): G2-Zusammenfassung: Nutzer finden Moodle nicht nutzerfreundlich, steile Lernkurve und überfordernde Optionen beeinträchtigen die Zugänglichkeit. (G2 / Moodle Reviews (KI-Zusammenfassung), undatiert, Abruf 2026-11-14, aktuell)
- [studien-51](https://www.uni-weimar.de/fileadmin/user/uni/zentrale_einrichtungen/zue_universitaetsentwicklung/Professional.Bauhaus_Ergebnisse/eLab/MLL_Expert-Review_Lernplattformen.pdf): Die Struktur von Moodle müsse an die Bedürfnisse von Universität, Lehrenden und Studierenden angepasst werden; vielfältige Werkzeugnutzung kann Lehrende schnell überfordern. Ältere Quelle. (Bauhaus-Universität Weimar / eResult: Expert Review Lernplattformen (Professional.Bauhaus), 2014-10, Abruf 2026-11-14, teilweise)
- [tracker-29](https://moodle.org/product-vision): HQ nennt als Priorität, die Produkte einfacher bedienbar zu machen, damit Lehrende sich aufs Unterrichten konzentrieren; impliziertes Eingeständnis, dass Bedienbarkeit Hauptschwäche ist. (Moodle Product Vision (Snippet), undatiert (2024/2025), Abruf 2026-11-14, aktuell)

### PP-17: Ersteinrichtung und Hosting erfordern technisches Spezialwissen

- Rang 17, Gewicht 11,20 (Quellen 6, mittlere Schwere 2,33)
- Rollen: Admin, Betreiber; Kategorie: Administration
- Lösungstyp: SaaS-Betrieb, Onboarding
- Story-IDs: US-E21-001, US-E21-003, US-E21-006, US-E21-009, US-E14-001, US-E20-006

**Beschreibung.** Deployment, Konfiguration, Hosting und Wartung gelten als nicht einsteigerfreundlich und erfordern Kenntnisse in Webserver, PHP und SQL oder bezahlten Hosting-Support.

> "hard to deploy without technical or coding skills" (wörtlich laut Snippet, [peer-22](https://www.gartner.com/reviews/market/k-12-education-learning-management-systems/vendor/moodle))

**Ursache in Moodle.** Fakt (peer-63, reviews-57): Reviewer nennen technisches Wissen und Personal als Voraussetzung. Annahme: Moodle ist als selbst zu betreibende Software konzipiert; der Betrieb ist nicht Teil des Produkts.

**Lösung in [PRODUKTNAME].** Self-Service-Bestellung mit automatischer Provisionierung in unter 10 Minuten, Starter-Site-Wahl bei der Bestellung und Übergabe an den Setup-Assistenten; für Selbsthoster offizielle Deployment-Artefakte.

**Belege**

- [peer-22](https://www.gartner.com/reviews/market/k-12-education-learning-management-systems/vendor/moodle): Ohne technische oder Programmierkenntnisse schwer zu deployen. (Gartner Peer Insights, K-12 Education LMS, undatiert, Abruf 2026-11-14, aktuell)
- [peer-25](https://www.gartner.com/reviews/market/corporate-learning-technologies/compare/intellek-vs-moodle): Einzelreviewer: Sicherheit nicht optimal, da keine verschluesselte Kommunikation eingerichtet war. (Gartner Peer Insights, Vergleich Intellek vs Moodle, undatiert, Abruf 2026-11-14, gelöst)
- [peer-63](https://www.softwareadvice.com/lms/moodle-profile/reviews): Ersteinrichtung und Konfiguration erfordern solides technisches Wissen; Hosting, Installation und Wartung nicht einsteigerfreundlich. (Software Advice, Moodle Reviews, 2026 (Seitentitel), Abruf 2026-11-14, aktuell)
- [reviews-54](https://www.softwareadvice.com.au/software/4321/moodle): Ersteinrichtung und Konfiguration erfordern solides technisches Wissen (Bewertung 4,0/5). (Software Advice Australien / Moodle, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-57](https://www.capterra.com/p/80691/Moodle/): Setup, Wartung und Anpassung erfordern laut Teil der Reviews technisches Personal oder bezahlten Hosting-Support; Sicherheit hängt von Setup, Updates, Backups ab. (Capterra / Moodle (KI-Zusammenfassung), undatiert, Abruf 2026-11-14, aktuell)
- [reviews-75](https://www.trustradius.com/reviews/moodle-2014-06-03-08-49-45): Technische Administration erfordert Kenntnisse in Webservern, PHP, SQL; keine kommerzielle Instanz für Support (alt, 2014). (TrustRadius / Moodle for Power User Institutions, 2014-06-03, Abruf 2026-11-14, teilweise)

### PP-18: Prüfungen: Session-Timeout, Timer und Verbindungsabbruch kosten Antworten

- Rang 18, Gewicht 10,92 (Quellen 5, mittlere Schwere 2,60)
- Rollen: Lernende; Kategorie: Bewertung
- Lösungstyp: Default-Konfiguration, Theme-Einstellung, Doku
- Story-IDs: US-E06-014, US-E23-010

**Beschreibung.** Studierende verlieren in Tests Zeit und Antworten durch automatischen Logout nach 30 Minuten Inaktivität, weiterlaufende Timer bei Verbindungsverlust oder Einfrieren kurz vor Abgabe; Staff braucht Wiederherstellungsverfahren.

> "the Moodle exam automatically submits the current state of all exercises when the exam finishes" (wörtlich laut Snippet, [community-03](https://redlib.hbubli.cc/r/ethz/comments/1ieg4xm/moodle_froze_during_exam_couldnt_submit_on_time))

**Ursache in Moodle.** Fakt (community-45, community-47): Session-Timeout und weiterlaufender Timer führen zu Verlust. Annahme: Session-Timeout ist eine globale Einstellung und nicht prüfungsbewusst; Autosave-Intervalle sind Konfigurationssache und werden nicht immer genutzt (nicht gegen docs.moodle.org geprüft, da gesperrt).

**Lösung in [PRODUKTNAME].** Prüfungsfreundliche Default-Konfiguration (Autosave in Tests aktiv, Session-Dauer auf typische Prüfungslängen abgestimmt, ohne die Sitzungssicherheit global zu schwächen), Warnung vor Ablauf der Sitzung (Kern-Mechanismus nutzen, soweit vorhanden, sonst im Theme), Lehrenden-Doku für Wiederherstellung; kombiniert mit automatischer Skalierung. Zeitzuschläge für Nachteilsausgleich über US-E06-014.

**Lücke im Backlog.** Neue Story: Prüfungsmodus mit Sitzungsschutz, sichtbarer Autosave-Bestätigung und Warnung vor Sitzungsablauf (Persona P01, Epic E06).

**Belege**

- [community-03](https://redlib.hbubli.cc/r/ethz/comments/1ieg4xm/moodle_froze_during_exam_couldnt_submit_on_time): Moodle-Prüfung fror für alle Teilnehmenden kurz vor Abgabe ein; Kommentar verweist auf automatische Abgabe des aktuellen Stands bei Prüfungsende. (Reddit r/ethz: Moodle froze during exam, couldn't submit on time (via Redlib-Spiegel), 2025-01-31, Abruf 2026-11-14, aktuell)
- [community-45](https://help.kings.edu/hc/en-us/articles/1500003265001-Taking-an-Online-Exam): Studierende verloren Zeit und Arbeit in Prüfungen durch automatischen Logout nach 30 Minuten Inaktivität. (King's College: Taking an Online Exam (Hilfeseite), undatiert, Abruf 2026-11-14, aktuell)
- [community-46](https://chtl-bu.hkbu.edu.hk/elearning/self-help/selfhelp_staff_23/): Bekanntes Problem: Studierende können Quiz nach automatischem Logout nicht abgeben; Staff braucht Wiederherstellungsverfahren. (HKBU: Self-help Guide for Moodle Users, undatiert, Abruf 2026-11-14, unklar)
- [community-47](https://www.kent.ac.uk/guides/online-exams-technical-guidance-for-students/moodle-quizzes-for-exams): Timer läuft bei Verbindungsverlust weiter; je nach Zeitpunkt können Antworten verloren gehen. (University of Kent: Moodle quizzes for exams, undatiert, Abruf 2026-11-14, aktuell)
- [studien-79](https://ojs.lib.unideb.hu/tmcs/article/download/13559/12522/33034): Neben technischen Problemen wie fehlender Verbindung oder Gerät war die Teilnahme an Online-Prüfungen für internationale Studierende schwierig. (Teaching Mathematics and Computer Science (Universität Debrecen): Online-Quizze für internationale Studierende, undatiert, Abruf 2026-11-14, unklar)

### PP-19: Lernende verstehen Abgabe- und Notenstatus nicht

- Rang 19, Gewicht 10,12 (Quellen 5, mittlere Schwere 2,20)
- Rollen: Lernende; Kategorie: Bewertung
- Lösungstyp: Theme-Einstellung, Plugin, Default-Konfiguration
- Story-IDs: US-E02-002, US-E03-003, US-E06-007

**Beschreibung.** Fristen werden verpasst, weil ein Bestätigungsschritt vergessen wurde; Studierende wissen nicht, wann Noten freigegeben werden und kennen ihren Stand nicht.

> "assessment submission points are terrible" (wörtlich laut Snippet, [community-15](https://se.trustpilot.com/review/moodle.com))

**Ursache in Moodle.** Fakt (community-20): mehrstufiger Abgabeprozess. Fakt (studien-34): fehlende Übersicht zu Notenfreigaben. Annahme: Entwurfsmodus und Einreichungsbestätigung sind kursweise konfigurierbar und für Lernende nicht erkennbar.

**Lösung in [PRODUKTNAME].** Fristen der nächsten 7 Tage, verständlicher Aktivitätsabschluss, mein Feedback an einem Ort; Default-Konfiguration mit klarer Einreichung.

**Lücke im Backlog.** Neue Story: Eindeutiger Abgabestatus mit Eingangsbestätigung und Warnung bei nicht eingereichtem Entwurf (Persona P01, Epic E06).

**Belege**

- [community-15](https://se.trustpilot.com/review/moodle.com): Abgabepunkte für Prüfungsleistungen werden als sehr schlecht empfunden. (Trustpilot moodle.com, undatiert, Abruf 2026-11-14, unklar)
- [community-20](https://www.getapp.com/education-childcare-software/a/moodle/features/): Fristen verpasst, weil einer von fünf Bestätigungsschritten bei der Abgabe vergessen wurde. (GetApp: Review Melissa R., undatiert, Abruf 2026-11-14, aktuell)
- [community-51](https://hilltopmonitor.jewell.edu/opinion-it-was-time-for-moodle-to-go/): Bewertungsbuch unzuverlässig, weil Lehrende es nicht bedienen können; Studierende kennen ihren Stand nicht. (Hilltop Monitor (William Jewell College), undatiert, Abruf 2026-11-14, aktuell)
- [community-69](https://oakland.edu/cetl/teaching-resources/teaching-tips/2021/Clarity-and-Transparency-with-the-Moodle-Grade-Book): Studierendenumfrage: häufiger Wunsch, Lehrende sollen Noten aktuell und sichtbar halten. (Oakland University CETL: Clarity and Transparency with the Moodle Grade Book, 2021, Abruf 2026-11-14, aktuell)
- [studien-34](https://blogs.kcl.ac.uk/digitaleducation/redesigning-keats/): Einige Studierende fanden nicht, wann Noten freigegeben werden; eine Übersichtstabelle zu Prüfungen, Gewichtungen und Feedbackterminen wurde mit über 4,0 von 5 bewertet. (King's College London Digital Education Blog: Redesigning KEATS, undatiert (2024/2025), Abruf 2026-11-14, aktuell)

### PP-20: Kostenlose Lizenz, aber hohe Gesamtkosten für Betrieb und Personal

- Rang 20, Gewicht 10,00 (Quellen 5, mittlere Schwere 2,00)
- Rollen: Betreiber, Management; Kategorie: Administration
- Lösungstyp: SaaS-Betrieb
- Story-IDs: US-E22-001, US-E22-002, US-E22-005, US-E22-008, US-E21-001

**Beschreibung.** Hosting, Wartung, Updates und Eigenentwicklung verursachen erhebliche Kosten; MoodleCloud hat keinen dauerhaften Gratisplan mehr; benannte Personalzeit gilt als größte Barriere.

> "Moodle wird Sie Geld und Ressourcen kosten" (wörtlich laut Snippet, [peer-78](https://geekflare.com/de/open-source-lms-moodle-alternatives/))

**Ursache in Moodle.** Fakt (peer-18, reviews-56): Kosten für Hosting, Wartung, Updates. Annahme: Die Kosten verlagern sich von Lizenz zu Personal und Dienstleistern und sind vorab schwer kalkulierbar.

**Lösung in [PRODUKTNAME].** Transparente Pakete inklusive Betrieb, Updates und Backups; Nutzungsübersicht und Limits mit Warnstufen; Rechnungen im Portal.

**Belege**

- [betrieb-57](https://www.g2.com/products/moodle/reviews): Trotz kostenloser Software fallen Kosten für Hosting, Wartung und Updates an. (G2: Moodle Reviews (Kosten), undatiert, Abruf 2026-11-14, aktuell)
- [peer-18](https://freshlearn.com/blog/moodle-alternatives/): MoodleCloud-Preise laut Artikel etwa 170 USD pro Jahr fuer 50 Nutzer bis etwa 2.140 USD pro Jahr fuer 750 Nutzer, kein dauerhafter Gratisplan mehr. Self-Hosting, Upgrades, Plugin-Pflege und Admin-Zeit koennen die Kosten gehosteter Plattformen uebersteigen. (FreshLearn Blog: Best Moodle Alternatives (Anbieterbias: Wettbewerber), 2025 bis 2026 (laut Suchergebnis), Abruf 2026-11-14, aktuell)
- [peer-78](https://geekflare.com/de/open-source-lms-moodle-alternatives/): Moodle verursache trotz kostenloser Lizenz Kosten und Ressourcenaufwand; man muss Hosting einkaufen. (Geekflare DE: Open-Source-LMS Moodle-Alternativen, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-56](https://www.g2.com/products/moodle/reviews?page=2): Schwer zu administrieren für Einsteiger; obwohl Software kostenlos, fallen Kosten für Hosting, Wartung und Updates an. (G2 / Moodle Reviews S. 2, undatiert, Abruf 2026-11-14, aktuell)
- [studien-73](https://synergy-learning.com/blog/moving-beyond-the-plugin-trap-why-your-lms-needs-to-be-sustainable/): UK-weit: benannte Personalzeit für Entwicklung ist die größte Barriere des Sektors. Nicht Moodle-spezifisch, Sekundärquelle. (UCISA 2024 Digital Education Survey, via Suche (Synergy Learning), 2024, Abruf 2026-11-14, aktuell)

### PP-21: Kein erreichbarer Hersteller-Support

- Rang 21, Gewicht 10,00 (Quellen 5, mittlere Schwere 2,00)
- Rollen: Admin, Management; Kategorie: Support/Doku
- Lösungstyp: SaaS-Betrieb, Doku
- Story-IDs: US-E24-007, US-E23-007, US-E14-015

**Beschreibung.** Reviewer beklagen fehlenden oder langsamen Support außer den Foren; HQ verweist auf zertifizierte Partner; Support hängt von der eigenen Institution ab.

> "Great LMS, Non-existent customer service" (wörtlich laut Snippet, [peer-35](https://www.trustradius.com/reviews/moodle-2022-05-26-12-16-10))

**Ursache in Moodle.** Fakt (peer-61): Moodle verweist auf Partner. Annahme: Das Open-Source- und Partnermodell bietet Support nur über Dritte und gegen Bezahlung.

**Lösung in [PRODUKTNAME].** Support aus einer Hand als Teil des SaaS-Pakets, delegierter Support-Zugang für Partner, öffentliche Statusseite, kontextuelle Hilfe.

**Lücke im Backlog.** Neue Story: Supportanfragen im Kundenportal mit zugesagten Reaktionszeiten je Paket (Persona P06, Epic E23).

**Belege**

- [peer-35](https://www.trustradius.com/reviews/moodle-2022-05-26-12-16-10): Gutes LMS, aber kaum erreichbarer Kundenservice; viel Muehe bei der Kontaktaufnahme fuer die Einrichtung. (TrustRadius: Great LMS, Non-existent customer service, 2022-05-26 (aelter), Abruf 2026-11-14, aktuell)
- [peer-51](https://capterra.com/p/80691/Moodle/reviews/): Support haengt von der betreibenden Institution ab; technische Probleme zu loesen dauert gelegentlich. (Capterra, Moodle Reviews, 2026 (Seitentitel), Abruf 2026-11-14, aktuell)
- [peer-61](https://www.softwareadvice.com/lms/moodle-profile/reviews): Kundenservice reagiere langsam und brauche lange fuer Loesungen; Moodle verweist in Antworten auf zertifizierte Partner. (Software Advice, Moodle Reviews, 2026 (Seitentitel), Abruf 2026-11-14, aktuell)
- [reviews-70](https://capterra.com/p/80691/Moodle/reviews/): Mangel an Support außer den Foren. (Capterra / Moodle Reviews, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-71](https://www.capterra.com/p/80691/Moodle/): Gemischtes Bild: teils schnelle Hilfe, teils langsame Antworten, schwer erreichbarer Support und Abhängigkeit von internem Technikpersonal. (Capterra / Moodle (KI-Zusammenfassung), undatiert, Abruf 2026-11-14, aktuell)
- [reviews-72](https://www.peerspot.com/products/moodle-reviews/page-3): Faktisch kein Support, außer man zahlt sehr viel. (PeerSpot / Moodle Reviews, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-73](https://www.trustradius.com/reviews/moodle-2022-05-26-12-16-10): Titel des Reviews: gutes LMS, aber nicht existenter Kundenservice (älter als 2023). (TrustRadius / Great LMS, Non-existent customer service, 2022-05-26, Abruf 2026-11-14, aktuell)
- [tracker-72](https://www.trustradius.com/reviews/moodle-2022-05-26-12-16-10): Reviewer hatte große Probleme, Moodle für die Einrichtung zu kontaktieren; Titel bemängelt nicht vorhandenen Kundenservice. (TrustRadius Review: Great LMS, Non-existent customer service (Snippet), 2022-05-26, Abruf 2026-11-14, aktuell)

### PP-23: Administration ist unübersichtlich: hunderte Einstellungen ohne Ordnung

- Rang 22, Gewicht 9,60 (Quellen 6, mittlere Schwere 2,00)
- Rollen: Admin, Management, Entwickler; Kategorie: Administration
- Lösungstyp: Plugin, Default-Konfiguration, Onboarding
- Story-IDs: US-E14-001, US-E14-002, US-E14-003, US-E14-013, US-E14-015, US-E14-007

**Beschreibung.** Admins verlieren sich in tief verschachtelten, nicht logisch organisierten Einstellungen; Datenschutz- und Gruppeneinstellungen sind für Erstnutzer schwer verständlich; HQ bestätigt Navigationsprobleme im Admin-Bereich, ein Issue zur Neuordnung wurde als Won't Do geschlossen.

> "the complexity of Moodle's administration challenging, particularly for newcomers, requiring considerable technical expertise" (wörtlich laut Snippet, [betrieb-56](https://www.g2.com/products/moodle/reviews))

**Ursache in Moodle.** Fakt (tracker-05, betrieb-60): Organisation der Einstellungen hält mit ihrem Wachstum nicht Schritt. Fakt (tracker-06): HQ-Idee zur Trennung technischer und didaktischer Admins ist offen. Annahme: Jede neue Funktion bringt eigene Einstellungen ohne übergreifende Informationsarchitektur. Fakt (Kern-Plugin-Liste 5.3.1): tool_admin_presets ist im Kern enthalten, löst aber die Informationsarchitektur nicht.

**Lösung in [PRODUKTNAME].** Steuerkonsole mit Setup-Assistent, durchsuchbaren Einstellungen, progressive Disclosure, Anzeige und Zurücksetzen von Standardwerten, kontextueller Hilfe und exportierbaren Presets; die Presets bauen auf dem Kern-Werkzeug tool_admin_presets auf (in Moodle 5.3.1 enthalten) statt es zu ersetzen; der Moodle-Admin-Baum bleibt für Experten unverändert erreichbar (Clean Core).

**KI-Bezug (nur Hinweis).** Optional im KI-Paket: Einstellungen in natürlicher Sprache finden; Kernlösung ist die Suche ohne KI.

**Belege**

- [betrieb-56](https://www.g2.com/products/moodle/reviews): Nutzer empfinden die Administration als komplex, besonders für Einsteiger, mit hohem Bedarf an technischer Expertise. (G2: Moodle Reviews (Zusammenfassung Administration), undatiert, Abruf 2026-11-14, teilweise)
- [betrieb-58](https://www.g2.com/products/moodle/reviews): Weniger erfahrene Admins konfigurieren falsch oder verlieren sich in tief verschachtelten Einstellungen. (G2: Moodle Reviews (verschachtelte Einstellungen), undatiert, Abruf 2026-11-14, teilweise)
- [betrieb-60](https://tracker-old.moodle.org/browse/MDL-38881): Es gibt sehr viele Einstellungen, deren Organisation mit dem Wachstum neuer Einstellungen nicht Schritt hält. (Moodle Tracker MDL-38881, undatiert, Abruf 2026-11-14, teilweise)
- [betrieb-61](https://tracker-old.moodle.org/browse/IDEA-190): Moodle HQ bestätigt aus eigener Forschung wiederkehrende Navigationsprobleme und will Einstellungen leichter auffindbar machen. (Moodle Tracker IDEA-190, undatiert, Abruf 2026-11-14, unklar)
- [peer-44](https://www.peerspot.com/products/moodle-pros-and-cons): Umgang mit Datenschutzeinstellungen und Gruppenzuordnung sei kompliziert; fuer nicht technische Erstnutzer schwer verstaendlich, sie brauchen oft Hilfe. (PeerSpot, Moodle Pros and Cons, undatiert, Abruf 2026-11-14, teilweise)
- [peer-64](https://www.softwareadvice.com/lms/moodle-profile/reviews): Modulkonfiguration werde mit der Zeit komplizierter. (Software Advice, Moodle Reviews (Suchergebnis), undatiert, Abruf 2026-11-14, unklar)
- [peer-67](https://www.g2.com/products/moodle/reviews): Konfigurationsoptionen umfangreich und nicht immer logisch organisiert. (G2, Moodle Reviews, 2026 (Seitentitel), Abruf 2026-11-14, aktuell)
- [peer-75](https://www.docebo.com/learning-network/blog/moodle-alternatives/): Moodle schwer zu erlernen, besonders fuer Admins; Nutzer verlieren sich in der Funktionsfuelle. (Docebo Blog: Top 10 Moodle Alternatives (Anbieterbias: Wettbewerber), 2026-03, Abruf 2026-11-14, aktuell)
- [reviews-53](https://www.softwareadvice.com/lms/moodle-profile/reviews): Hauptnachteil ist die Komplexität der Oberfläche für Systemadministration. (Software Advice / Moodle Reviews, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-55](https://www.g2.com/products/moodle/reviews): Administration ist komplex, erfordert erhebliche technische Expertise und Zeit. (G2 / Moodle Reviews (KI-Zusammenfassung), undatiert, Abruf 2026-11-14, aktuell)
- [tracker-05](https://tracker-old.moodle.org/browse/MDL-38881): Issue argumentiert, Moodle habe zu viele Einstellungen und die Organisation der Settings sei mit dem Zuwachs nicht mitgewachsen. Als Won't Do geschlossen. (Moodle Tracker MDL-38881: Too many settings (Snippet), undatiert (Moodle 2.5 Ära, ca. 2013), älter, Abruf 2026-11-14, aktuell)
- [tracker-06](https://tracker-old.moodle.org/browse/IDEA-190): Produktidee von HQ: Admin-Menüarchitektur untersuchen, technische Admins von Learning-Design-Admins trennen, Reorganisation mit Community testen. Zeigt, dass HQ die Admin-Komplexität als Problem anerkennt. (Moodle Tracker IDEA-190: Architektur der Admin-Menüs überprüfen (Snippet), undatiert (IDEA-Projekt ab ca. 2023), Abruf 2026-11-14, aktuell)

### PP-24: Träge Oberfläche bei schwacher Verbindung und hohem Datenverbrauch

- Rang 23, Gewicht 9,29 (Quellen 7, mittlere Schwere 1,86)
- Rollen: Lernende, Lehrende; Kategorie: Performance
- Lösungstyp: Theme-Einstellung, SaaS-Betrieb
- Story-IDs: US-E12-009, US-E04-009, US-E19-007, US-E23-001

**Beschreibung.** Moodle wird bei langsamer Verbindung träge, verbraucht viele Ressourcen auf Gerät und PC; Daten- und Speicherkosten erschweren die Nutzung in Regionen mit teurem Netz; jede vierte Lehrkraft in einer Befragung berichtet Probleme, darunter Performance.

> "if your internet is slow, Moodle gets sluggish" (wörtlich laut Snippet, [community-11](https://nz.trustpilot.com/review/moodle.com))

**Ursache in Moodle.** Annahme: Seitengewicht durch Boost, viele Blöcke und JavaScript-Module; Fakt (tracker-26): HQ-Interviews nennen Daten- und Speicherkosten als Hürde.

**Lösung in [PRODUKTNAME].** Performance-Budgets für CSS und JavaScript im Theme, Datensparmodus, keine externen CDNs und Tracker, Monitoring der Ladezeiten im Betrieb.

**Belege**

- [community-11](https://nz.trustpilot.com/review/moodle.com): Bei langsamer Internetverbindung wird Moodle träge. (Trustpilot moodle.com (Länderseiten se./nz., exakte Seite nicht verifiziert), undatiert, Abruf 2026-11-14, aktuell)
- [peer-53](https://www.capterra.com/p/80691/Moodle/reviews/?page=8): Moodle sei etwas langsam und brauche teils lange zum Laden; braucht schnelle Verbindung. (Capterra, Moodle Reviews, undatiert, Abruf 2026-11-14, unklar)
- [reviews-27](https://www.g2.com/products/moodle/reviews): G2-Zusammenfassung: Oberfläche überladen und langsam, Navigation in Stoßzeiten schwierig. (G2 / Moodle Reviews (KI-Zusammenfassung), undatiert, Abruf 2026-11-14, teilweise)
- [reviews-40](https://capterra.com/p/80691/Moodle/reviews/): Moodle verbraucht auf Mobilgerät und PC viele Ressourcen. (Capterra / Moodle Reviews, undatiert, Abruf 2026-11-14, unklar)
- [reviews-51](https://www.getapp.ca/software/10246/moodle): GetApp-Themenanalyse nennt häufige Verlangsamungen und Verzögerungen. (GetApp / Moodle (KI-Zusammenfassung), undatiert, Abruf 2026-11-14, unklar)
- [studien-50](https://uni-jena.de/unijenamedia/244695/auswertung-it-dienste-befragung.pdf): Moodle gehört zu den bestbewerteten Diensten, dennoch berichtet jede vierte Lehrkraft (25 %) von Problemen; kritisiert werden Performance, Usability und funktionale Lücken. (Universität Jena: Auswertung IT-Dienste-Befragung (Lehrende, WS 2021/22), 2022, Abruf 2026-11-14, teilweise)
- [tracker-26](https://moodle.org/theme/moodleorg/pix/ux/Continuous%20Discovery%20Research%20Insights_%20Round%201.pdf): Interviews mit 6 Lehrenden in Schwellen- und Entwicklungsländern: Armut, Technikzugang, geringe digitale Kompetenz sowie Daten- und Speicherkosten erschweren die Einbindung der Lernenden. (Moodle HQ UX Research: Continuous Discovery Research Insights Round 1 (Snippet), 2024, Abruf 2026-11-14, aktuell)

### PP-25: Barrieren für Screenreader- und Tastaturnutzende

- Rang 24, Gewicht 9,20 (Quellen 7, mittlere Schwere 2,00)
- Rollen: Lernende, Betreiber; Kategorie: Barrierefreiheit
- Lösungstyp: Theme-Einstellung, Plugin, Doku
- Story-IDs: US-E18-001, US-E18-002, US-E18-003, US-E18-005, US-E18-006, US-E18-010

**Beschreibung.** Fehlende Labels, Autocomplete-Widget nur visuell, keine Screenreader-Meldung neuer Nachrichten; Betreiber müssen eigene Erklärungen zur Barrierefreiheit veröffentlichen.

> "provides no new message notifications" (wörtlich laut Snippet, [peer-85](https://lse.atlassian.net/wiki/spaces/ACCESS/pages/1113391109))

**Ursache in Moodle.** Fakt (studien-52, tracker-49): Kern hat WCAG-2.2-AA-Konformität für 4.5 bis 5.1, der VPAT nennt aber Restprobleme. Annahme: Drittplugins und Inhalte sind nicht abgedeckt.

**Lösung in [PRODUKTNAME].** WCAG 2.2 AA im Theme, vollständige Tastaturbedienung, Screenreader-Kompatibilität, generierbare Barrierefreiheitserklärung, Feedbackkanal, A11y-Tests in CI.

**Belege**

- [community-63](https://core.ac.uk/download/302159745.pdf): Vier sehbehinderte Personen stießen in mehreren Aufgaben auf Probleme, keine verhinderte die Erledigung vollständig. (Politecnico di Torino: Moodle 2 Test mit sehbehinderten Personen, undatiert (ältere Quelle), Abruf 2026-11-14, unklar)
- [peer-85](https://lse.atlassian.net/wiki/spaces/ACCESS/pages/1113391109): Moodle Messages liefert keine Benachrichtigung ueber neue Nachrichten fuer Screenreader, was die Nutzbarkeit beeintraechtigt. (LSE Digital Education Wiki: Accessibility, undatiert, Abruf 2026-11-14, unklar)
- [studien-40](https://arxiv.org/html/2403.10484v3): Moodle 2.x/3.x muss u. a. Kontraste und Alternativtexte verbessern; Assistive Technologien kaum integriert; einige Usability-Testaufgaben besonders schwierig. (Montes, Herrera, Crisol: Moodle Usability Assessment Methodology using the UDL perspective (arXiv 2403.10484, TOJDE 2025), 2025-07-14, Abruf 2026-11-14, teilweise)
- [studien-57](https://iris.polito.it/retrieve/handle/11583/2719240/218869/paperipoREVISED5.pdf): Vier sehbehinderte Teilnehmende konnten alle Aufgaben lösen, es gab aber Bugs und Barrierefreiheitsprobleme trotz Herstelleraussagen. (Armano et al., Moodle 2.7 mit sehbehinderten Nutzenden (Politecnico di Torino), undatiert (Moodle 2.7-Ära, etwa 2015 bis 2018), Abruf 2026-11-14, unklar)
- [studien-58](https://bdtd.ufcg.edu.br/jspui/bitstream/riufcg/40124/1/SILVIO%20BERNARDINO%20DE%20OLIVEIRA%20-%20DISSERTAC%cc%a7A%cc%83O%20%28PPGDesign%29%202024.pdf): Mit blinden Teilnehmenden: fehlende Labels an Eingabefeldern behindern die Navigation. (Oliveira, Dissertation PPGDesign UFCG: Interaktion blinder Studierender mit Moodle, 2024, Abruf 2026-11-14, teilweise)
- [studien-60](https://handreichungen.bfit-bund.de/leitfaden-vergabeprozess/1.1/docs/infos-zur-barrierefreiheit-von-lernplattformen.pdf): Öffentliche Hochschulen, die Moodle betreiben, müssen eine an lokale Installation und Gesetzgebung angepasste Erklärung zur Barrierefreiheit veröffentlichen; Pflicht liegt beim Betreiber. (BFIT-Bund: Infos zur Barrierefreiheit von Lernplattformen (Leitfaden Vergabeprozess), undatiert, Abruf 2026-11-14, aktuell)
- [tracker-49](https://docs.moodle.org/503/en/VPAT): Moodle 4.5.7+ hat WCAG 2.2 AA Akkreditierung; aktueller 5.x VPAT nennt aber Problem im Autocomplete-Widget: Entfernen von Einträgen wird nur visuell vermittelt. (Moodle Docs: VPAT (Snippet), 2025/2026, Abruf 2026-11-14, teilweise)

### PP-26: Performance hängt von Experten-Tuning ab

- Rang 25, Gewicht 8,83 (Quellen 6, mittlere Schwere 1,60)
- Rollen: Admin, Betreiber; Kategorie: Performance
- Lösungstyp: SaaS-Betrieb, Default-Konfiguration, Doku
- Story-IDs: US-E23-001, US-E23-010, US-E23-012, US-E20-006, US-E12-009

**Beschreibung.** Standard-Caches auf Festplatte, PHP-memory_limit, Cron, Filterlast, Redis bei Lastverteilung: gute Performance erfordert Betriebs-Know-how, das die Standardinstallation nicht mitbringt; ein Standard-Benchmark fehlt.

> "If your 'moodledata' area is going to be on relatively slow storage (e.g. NFS mount on to a NAS device) you will have performance issues with the default cache configuration." (wörtlich laut Snippet, [betrieb-41](https://docs.moodle.org/503/en/Performance_recommendations))

**Ursache in Moodle.** Fakt (betrieb-41, betrieb-47, tracker-48): Standard-Cache-Konfiguration verursacht auf langsamem Speicher Probleme, Redis wird empfohlen; Moodle-Prozesse bis 100 MB. Annahme: Defaults sind auf kleinste Installationen und maximale Kompatibilität ausgelegt.

**Lösung in [PRODUKTNAME].** SaaS mit vorkonfiguriertem Redis-Cache, getunten PHP- und Cron-Einstellungen und Monitoring; für Selbsthoster werden dieselben Defaults als Deployment-Artefakt ausgeliefert; Performance-Budgets für eigenes CSS und JavaScript.

**Belege**

- [betrieb-41](https://docs.moodle.org/503/en/Performance_recommendations): Liegt moodledata auf langsamem Speicher wie NFS, verursacht die Standard-Cache-Konfiguration Performanceprobleme; Redis oder Memcached müssen nachgerüstet werden. (Moodle Docs 5.3: Performance recommendations (Cache), undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-42](https://docs.moodle.org/en/Performance_recommendations): Ein Apache-Prozess braucht laut Doku meist ca. 10 MB, Moodle aber bis zu 100 MB je Prozess; Worker-Limits müssen nach RAM berechnet werden. (Moodle Docs: Performance recommendations (Speicher je Prozess), undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-43](https://docs.moodle.org/en/Performance_recommendations): Cron über HTTP kann bei großen Installationen viel Speicher verbrauchen; lang laufende Scheduled Tasks müssen identifiziert und aufgeteilt werden. (Moodle Docs: Performance recommendations (Cron), undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-44](https://docs.moodle.org/en/Performance_recommendations): Zu viele aktive Filter können die Serverlast erheblich erhöhen. (Moodle Docs: Performance recommendations (Filter), undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-45](https://docs.moodle.org/en/Performance_recommendations): Bei Lastverteilung über mehrere Webserver werden geteilte Dateibereiche und Cache kritisch; Redis wird dringend empfohlen. (Moodle Docs: Performance recommendations (Cluster), undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-46](https://docs.moodle.org/en/Performance_recommendations): Der PHP-Standardwert memory_limit von 128M ist für Vorgänge wie Backups zu niedrig. (Moodle Docs: Performance recommendations (PHP memory_limit), undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-47](https://suite.edu-labs.co/knowledge-base/article/performance-tuning): Viele Moodle-Caches liegen standardmäßig auf der Festplatte, was insgesamt langsam ist. (edu-labs Suite Knowledge Base: Performance Tuning, undatiert, Abruf 2026-11-14, aktuell)
- [betrieb-54](https://moodle.org/mod/forum/discuss.php?d=370934): Admins suchen nach einem standardisierten Benchmark für Moodle-Installationen; Lasttest-Werkzeuge fehlen im Standard. (moodle.org Forum: A standardized quiz to benchmark a Moodle installation?, undatiert, Abruf 2026-11-14, unklar)
- [community-08](https://news.ycombinator.com/item?id=37939576): Moodle brauche viel Speicher und gehe von einem Einzelserver aus; andere Kommentatoren widersprechen und berichten stabilen Betrieb. (Hacker News: Show HN: Modern Moodle learning platform open-source alternative, undatiert (Item-ID deutet auf 2023), Abruf 2026-11-14, unklar)
- [tracker-48](https://docs.moodle.org/500/en/Performance_recommendations): Offizielle Doku: Standard-Cache-Konfiguration verursacht Performanceprobleme, wenn dataroot auf langsamem Speicher wie NFS liegt; Redis empfohlen, Moodle-Prozesse bis 100 MB. (Moodle Docs: Performance recommendations (Snippet), 2025, Abruf 2026-11-14, aktuell)

### PP-27: Kursqualität hängt vom Können der Lehrenden ab

- Rang 26, Gewicht 8,33 (Quellen 5, mittlere Schwere 1,67)
- Rollen: Lernende, Kursautoren; Kategorie: Kurserstellung
- Lösungstyp: Plugin, Onboarding, Doku
- Story-IDs: US-E05-001, US-E05-007, US-E01-007, US-E05-008

**Beschreibung.** Studierende führen Frust oft auf schlecht gestaltete Kurse zurück; Stichprobe aus rund 5.300 Kursen zeigt strukturelle Mängel; Plattformmöglichkeiten werden kaum genutzt.

> "Moodle is not used correctly by professors" (wörtlich laut Snippet, [community-49](https://qumedia.net/2024/11/20/frustration-at-quincy-university-as-moodle-issues-disrupt-student-learning/))

**Ursache in Moodle.** Fakt (studien-48): strukturelle Mängel in Kursräumen. Annahme: Ohne didaktische Bausteine und Qualitätsprüfung entsteht Qualität nur durch Schulung einzelner Lehrender.

**Lösung in [PRODUKTNAME].** Kurse aus Vorlage, didaktische Inhaltsbausteine, Startcheckliste für Lehrende, Kursvorschau aus Sicht der Lernenden.

**Lücke im Backlog.** Neue Story: Qualitätscheckliste für Kursräume vor Freigabe mit Hinweisen zu Struktur, Fristen und Barrierefreiheit (Persona P03, Epic E05).

**KI-Bezug (nur Hinweis).** Optional im KI-Paket: Gliederungsentwurf (US-E27-001); Kernlösung bleiben Vorlagen und Checkliste.

**Belege**

- [community-02](https://lr.eu.psf.lt/r/Monash/comments/1b2xn4x/where_to_complain_about_the_new_moodle): Mitstudierende entgegnen, das Problem liege oft an der Kursgestaltung einzelner Lehrender, nicht an der Software. (Reddit r/Monash: Where to complain about the new Moodle (Antwort im Thread), 2024-02-29, Abruf 2026-11-14, aktuell)
- [community-49](https://qumedia.net/2024/11/20/frustration-at-quincy-university-as-moodle-issues-disrupt-student-learning/): Studierende frustriert, weil Lehrende Moodle nicht korrekt nutzen; Ausfall verschärfte Unmut. (QU Media (Quincy University), 2024-11-20, Abruf 2026-11-14, aktuell)
- [community-54](https://www.excal.on.ca/?p=37284): Erfahrung variiert stark je nach Lehrperson; einige nutzen Bewertungswerkzeuge gar nicht. (Excalibur (York University), undatiert, Abruf 2026-11-14, aktuell)
- [community-76](https://opus4.kobv.de/opus4-haw/files/4432/MINTSymposium_2023_Romero.pdf): Moodle-Kursräume weisen oft strukturelle Mängel auf, unklare Formulierungen frustrieren Studierende. (TH Augsburg: MINT-Symposium 2023 (Romero), 2023, Abruf 2026-11-14, aktuell)
- [studien-48](https://opus4.kobv.de/opus4-haw/files/4432/MINTSymposium_2023_Romero.pdf): Stichprobe aus rund 5.300 Kursen: Kursräume zeigen oft strukturelle Mängel, Möglichkeiten der Plattform werden meist unzureichend genutzt; Verbesserungsbedarf v. a. bei Struktur und Layout. (Romero, TH Augsburg: Vom Standard zur Exzellenz, Tagungsband 5. MINT Symposium 2023, 2023, Abruf 2026-11-14, aktuell)
- [studien-49](https://cloud.hs-augsburg.de/index.php/s/LK2wxcnaJYdtoYT/download/Pimp-my-Moodle.pdf): Rund 5.835 Kurse und 13.062 Nutzende (2023); Fazit: nicht alles schlecht, aber großes Entwicklungspotenzial. (Romero, TH Augsburg: Pimp my Moodle (Vortragsfolien), 2023, Abruf 2026-11-14, aktuell)

### PP-28: Keine Einführung für Lernende und Lehrende

- Rang 27, Gewicht 7,00 (Quellen 4, mittlere Schwere 1,75)
- Rollen: Lernende, Lehrende; Kategorie: Support/Doku
- Lösungstyp: Onboarding, Plugin
- Story-IDs: US-E01-005, US-E01-007, US-E14-015, US-E18-011

**Beschreibung.** Studierende vermissen eine Einführung beim Plattformwechsel; fehlende Schulung beeinträchtigt die Nutzung; Einarbeitungsaufwand ist ungleich verteilt.

> "We need a student-training seminar" (wörtlich laut Snippet, [community-52](https://thenichollsworth.com/104699/opinions/switches-bring-unforeseen-confusion))

**Ursache in Moodle.** Annahme: Moodle bietet im Kern nur eine optionale User-Tour-Funktion; Einführung wird an Institutionen delegiert.

**Lösung in [PRODUKTNAME].** Einführungstour beim ersten Login, Startcheckliste für Lehrende, Systemtexte in Leichter Sprache, kontextuelle Hilfe.

**Belege**

- [community-52](https://thenichollsworth.com/104699/opinions/switches-bring-unforeseen-confusion): Fehlende Einführung für Studierende beim Plattformwechsel. (The Nicholls Worth (Nicholls State University): Switches bring unforeseen confusion, undatiert, Abruf 2026-11-14, aktuell)
- [community-78](https://researchspace.ukzn.ac.za/handle/10413/20108): Nutzung wird durch fehlende Schulung beeinträchtigt, trotz Zeitersparnis und besserer Kommunikation. (UKZN: Studie zu Moodle-Nutzung von Studierenden, undatiert, Abruf 2026-11-14, aktuell)
- [studien-36](https://link.springer.com/article/10.1007/s10758-024-09734-5): 82 Interviews (41 Lehrende, 41 Studierende) in Hongkong: Bedarf an Vertrautheit, Schulung und einer visuell und funktional verbesserten Oberfläche. (Simon, Jiang, Fryer, King, Frondozo, Technology Knowledge and Learning: An Assessment of LMS Use in Higher Education (DOI 10.1007/s10758-024-09734-5), 2024-05, Abruf 2026-11-14, aktuell)
- [studien-39](https://mdpi.com/2079-8954/13/6/412): 487 Studierende: Adoptionspfade unterscheiden sich nach Geschlecht, Alter und Moodle-Vorerfahrung; Einarbeitungsaufwand ist nicht gleich verteilt. (MDPI Systems: Moodle-Adoption bei Studierenden (SEM-Studie), 2025, Abruf 2026-11-14, aktuell)

### PP-30: Sekundärnavigation und More-Menü verstecken Funktionen

- Rang 28, Gewicht 6,80 (Quellen 5, mittlere Schwere 2,00)
- Rollen: Lernende, Lehrende, Admin, Entwickler; Kategorie: Navigation
- Lösungstyp: Theme-Einstellung, Default-Konfiguration
- Story-IDs: US-E02-004, US-E02-009, US-E05-004

**Beschreibung.** Seit 4.0 wandern Menüpunkte je nach Features, Theme und Bildschirmgröße ins More-Dropdown; Lehrende finden z. B. kursbezogene Rechte nicht mehr.

> "people just don't find certain pages they need, like the course-level permission settings for instance" (wörtlich laut Snippet, [tracker-03](https://tracker-old.moodle.org/browse/MDL-74921))

**Ursache in Moodle.** Fakt (tracker-04, tracker-28): Maximal 5 Tabs, Rest im More-Menü, Ort abhängig von Bildschirmgröße. Fakt (studien-76): HQ stellte fest, dass ein einzelnes Menü die Führung nicht leisten kann.

**Lösung in [PRODUKTNAME].** Theme legt feste, rollenbezogene Reihenfolge der Sekundärnavigation fest und priorisiert häufige Lehrendenfunktionen; Bearbeitung direkt auf der Kursseite.

**Lücke im Backlog.** Neue Story: Konfigurierbare, stabile Reihenfolge der Kurs-Sekundärnavigation je Rolle (Persona P02, Epic E02).

**Belege**

- [studien-76](https://moodle.com/news/road-moodle-4-0-new-navigation): Moodle HQ stellte nach Nutzerforschung fest, dass ein einzelnes Menü nicht die Führung zu Inhalten leisten könne; Navigation in 4.0 neu strukturiert. (moodle.com News: The road to Moodle 4.0: new navigation, 2021-03, Abruf 2026-11-14, teilweise)
- [tracker-03](https://tracker-old.moodle.org/browse/MDL-74921): Nutzer kritisiert die neue Sekundärnavigation (Course, Participants, Grades, Reports, More): Wichtige Seiten wie kursbezogene Rechteeinstellungen werden nicht gefunden, weil sie im More-Menü verschwinden. (Moodle Tracker MDL-74921: Kritik an Moodle-4-Sekundärnavigation (Snippet), undatiert (Moodle 4.0 Zyklus, ca. 2022), Abruf 2026-11-14, teilweise)
- [tracker-04](https://docs.moodle.org/400/en/Navigation): Offizielle Doku räumt ein, dass je nach aktivierten Features, Theme und Bildschirmgröße Admin-Menüpunkte ins More-Dropdown wandern. Folge: Ort von Funktionen ist nicht stabil vorhersagbar. (Moodle Docs: Navigation 4.0 (Snippet), undatiert (Doku 4.0), Abruf 2026-11-14, aktuell)
- [tracker-27](https://moodle.com/news/road-to-moodle-4-0-a-journey-with-our-community): Qualitative Community-Sessions Juli/August 2020 führten zu drei 4.0-Zielen: UX für Kernaufgaben optimieren, neue Designsprache, nutzerzentriertes Design. Ausgangspunkt war die als komplex empfundene 3.x-UX. Ältere Quelle. (Moodle News: The Road to Moodle 4.0 (Snippet), 2020/2021, Abruf 2026-11-14, teilweise)
- [tracker-28](https://docs.moodle.org/dev/Moodle_4.0_navigation_improvements): Ziel der 4.0-Navigation war es, die kognitive Last beim Navigieren zu senken, mit Fokus auf Lernende und Lehrende; max. 5 Tabs, Rest im More-Menü. (Moodle Developer Docs: Moodle 4.0 navigation improvements (Snippet), undatiert (ca. 2021), Abruf 2026-11-14, teilweise)

### PP-31: Lange Kursseiten und große Karten erzwingen Scrollen

- Rang 29, Gewicht 6,12 (Quellen 5, mittlere Schwere 1,80)
- Rollen: Lernende, Kursautoren; Kategorie: Design
- Lösungstyp: Theme-Einstellung, Default-Konfiguration
- Story-IDs: US-E03-002, US-E03-009, US-E12-001, US-E12-006

**Beschreibung.** Nach der Umstellung auf die Oberfläche ab Moodle 4 berichten Studierende mehr Scrollen; größere Aktivitätskarten verlängern ohnehin lange Kursseiten, besonders auf Smartphone und Tablet; Inhalte ohne klare Abschnitte sind schwer auffindbar.

**Hinweis Prüfung.** Nachgerückt bei der Prüfung am 2026-11-14 (vorher Abschnitt 6). Hinweis: community-37 und studien-28 sind dieselbe Lancaster-Publikation (Artikelseite und PDF); nach der Methodik zählen sie je URL, inhaltlich ist es eine Studie.

**Ursache in Moodle.** Fakt (community-37, studien-28): größere Aktivitätskarten der neuen Oberfläche verstärkten das Scrollen. Fakt (tracker-37): Subsections ab 5.0 nur eine Ebene tief; mod_subsection ist in 5.3.1 Kern-Plugin. Annahme: Boost-Standarddarstellung ist platzintensiv und für lange Kurse nicht verdichtet.

**Lösung in [PRODUKTNAME].** Kompakte Darstellung von Aktivitäten im Theme (Dichte über Design Tokens), einklappbare Abschnitte mit gemerktem Zustand auf Basis des Kern-Kursformats, Nutzung der Kern-Subsections für Gliederung, Vor und Zurück zwischen Aktivitäten, Seitenlayouts für Kernseiten; Tastaturbedienung und aria-expanded bleiben erhalten.

**Belege**

- [community-35](https://www.brookes.ac.uk/students/news/2024/03/your-feedback-on-the-new-moodle): Umfrage nach Moodle-4-Einführung (365 Teilnehmende, davon 281 Studierende): mehr Scrollen in Modulen als Kritikpunkt. (Oxford Brookes University: Your feedback on the new Moodle, 2024-03-21, Abruf 2026-11-14, teilweise)
- [community-37](https://ojs.library.lancs.ac.uk/lue/article/view/18): Größere Aktivitätskarten der neuen Oberfläche verstärkten Scrollen; Verkleinerung reduzierte Scrollen um ca. 50 %. (Walkden/Owens: What students want (Lancaster University Education Conference 2024), 2024, Abruf 2026-11-14, teilweise)
- [studien-28](https://ojs.library.lancs.ac.uk/lue/article/download/18/22/65): Größere Aktivitätskarten der neuen Moodle-Oberfläche verstärkten das Scrollen auf ohnehin langen Kursseiten. (Walkden, Owens: What students want (Lancaster University), 2024, Abruf 2026-11-14, aktuell)
- [studien-29](https://wp.lancs.ac.uk/lu-digitaldigest/2023/06/26/user-experience-what-do-students-like-to-see-in-a-moodle-space/): 273 Antworten: Scrollen durch lange Kursseiten auf Smartphone/Tablet schwierig; ohne klare Abschnitte Inhalte auch am Desktop schwer auffindbar; einklappbare Themen gewünscht. (Lancaster University Digital Digest: User Experience: What do students like to see in a Moodle space?, 2023-06-26, Abruf 2026-11-14, teilweise)
- [tracker-37](https://docs.moodle.org/500/en/Course_sections): Subsections sind ab 5.0 standardmäßig aktiv (Ersatz für Drittformate wie Flexible sections), aber nicht verschachtelbar und zählen zur Maximalzahl der Abschnitte; in 5.2 entfällt die Beschreibung der Subsections. (Moodle Docs 5.0: Course sections / Subsections (Snippet), 2025, Abruf 2026-11-14, teilweise)

### PP-32: Autorenwerkzeuge nicht barrierefrei, Prüfung lückenhaft

- Rang 30, Gewicht 5,77 (Quellen 3, mittlere Schwere 2,75)
- Rollen: Kursautoren, Lernende; Kategorie: Barrierefreiheit
- Lösungstyp: Default-Konfiguration, Plugin, Theme-Einstellung
- Story-IDs: US-E05-006, US-E18-009, US-E13-009, US-E18-010

**Beschreibung.** Blinde Lehrende mit Screenreader konnten Inhalte im Moodle-Autorenwerkzeug häufig nicht ohne Hilfe veröffentlichen (ältere Studie, Moodle 2.x); die Barrierefreiheitsprüfung im Kern (Brickfield) muss erst aktiviert werden und kann laut Hochschulleitfaden keine vollständige Prüfung leisten.

**Hinweis Prüfung.** Nachgerückt bei der Prüfung am 2026-11-14 (vorher Abschnitt 6). Das nach Gewicht davor liegende Thema "Stark gewünschte Verbesserungen bleiben lange liegen" (5,88) fiel nach Entfernen des nicht deckenden Belegs tracker-30 auf 4,80 zurück. Hauptbelege sind älter (2014); peer-84 und studien-56 betreffen vermutlich dieselbe Studie.

**Ursache in Moodle.** Fakt (studien-56, peer-84): Barrieren für Screenreader im Autorenwerkzeug, Stand Moodle 2.x. Fakt (studien-59): Prüfwerkzeug deckt nicht alles ab. Fakt (Kern-Plugin-Liste 5.3.1): tool_brickfield ist Kern-Plugin. Annahme: Autorenseite (Editor, Formulare) wird bei Konformitätserklärungen weniger geprüft als die Lernendenseite.

**Lösung in [PRODUKTNAME].** Kern-Barrierefreiheitsprüfung (tool_brickfield, TinyMCE-Accessibility-Checker) im Preset aktiv, Alternativtext-Pflicht oder Markierung dekorativ im Editor, kursweiter Barrierefreiheitsbericht, Builder erzwingt barrierefreie Blöcke, A11y-Tests aller eigenen Autorenoberflächen in CI. Kernlösung ohne KI.

**KI-Bezug (nur Hinweis).** Optional im KI-Paket: Vorschläge für Alternativtexte (US-E27-003); Kernlösung bleibt Pflichtfeld und Prüfung ohne KI.

**Belege**

- [community-62](https://researchportal.uc3m.es/display/act386503): Screenreader-Nutzende stoßen auf Barrieren, sehbehinderte Lehrende können Inhalte oft nicht ohne Hilfe veröffentlichen. (Calvo/Iglesias/Moreno: Accessibility barriers for screen reader users in Moodle (UAIS), 2013/2014 (ältere Quelle), Abruf 2026-11-14, teilweise)
- [peer-84](https://core.ac.uk/download/29406408.pdf): Moodle stelle Barrieren fuer Screenreader-Nutzende dar; sehbehinderte Nutzende koennen ohne Hilfe oft keine Lerninhalte veroeffentlichen. (Studie: Accessibility of Moodle for screen reader users (CORE), undatiert, Abruf 2026-11-14, teilweise)
- [studien-56](https://researchportal.uc3m.es/display/act386503): Blinde Nutzende mit Screenreader konnten Lerninhalte im Moodle-Autorenwerkzeug häufig nicht ohne Hilfe veröffentlichen. Ältere Quelle. (Calvo, Iglesias, Moreno, Universal Access in the Information Society: Accessibility barriers for users of screen readers in the Moodle LCMS, 2014, Abruf 2026-11-14, teilweise)
- [studien-59](https://openmoodle.uni-bielefeld.de/mod/resource/view.php?id=1985): Brickfield-Barrierefreiheitsprüfung (ab 3.11) muss aktiviert und eingerichtet sein und kann keine vollständige Prüfung leisten; Kursautoren tragen Verantwortung. Korrektur bei Prüfung: tool_brickfield ist Kern-Plugin (in 5.3.1 enthalten), keine separate Installation. (Universität Bielefeld OpenMoodle: Checkliste barrierefreie Moodle-Kurse, via Suche, undatiert, Abruf 2026-11-14, aktuell)

## 6. Weitere Themen außerhalb der Top 30

| Thema | Quellen | Gewicht | Belege |
|---|---|---|---|
| Herabgestuft: PP-22 Keine Mandantenfähigkeit im Moodle-LMS (siehe 6a) | 3 | 10,00 (vor Prüfung) | [peer-42](https://www.peerspot.com/products/moodle-pros-and-cons), [reviews-62](https://www.peerspot.com/questions/what-needs-improvement-with-moodle), [reviews-63](https://www.peerspot.com/products/moodle-reviews/page-3), [betrieb-37](https://catalyst.net.nz/our-work/navitas-global-education-provider) |
| Herabgestuft: PP-29 Branding begrenzt: es sieht immer nach Moodle aus (siehe 6a) | 2 | 7,00 (vor Prüfung) | [peer-39](https://www.peerspot.com/products/moodle-pros-and-cons), [reviews-30](https://www.peerspot.com/questions/what-needs-improvement-with-moodle) |
| Updates ändern die Oberfläche unangekündigt | 5 | 5,40 | [community-16](https://se.trustpilot.com/review/moodle.com), [community-53](https://www.castletonspartan.com/?p=718), [tracker-12](https://tracker-old.moodle.org/browse/MDL-85699), [tracker-38](https://docs.moodle.org/en/Question_banks_in_upgraded_sites), [tracker-61](https://sites.tuni.fi/digitaltoolkit/moodle/new-features-of-the-new-moodle-version/) |
| Integrationen schwer einzurichten und nach Upgrade erneut nötig | 4 | 4,90 | [community-70](https://news.delta.ncsu.edu/?p=32085), [peer-23](https://www.gartner.com/reviews/market/k-12-education-learning-management-systems/vendor/moodle), [reviews-64](https://www.peerspot.com/products/moodle-reviews/page-3), [studien-15](https://online-journals.org/index.php/i-jet/article/view/30999) |
| Stark gewünschte Verbesserungen bleiben lange liegen | 4 | 4,80 | [reviews-66](https://www.g2.com/products/moodle/reviews), [tracker-01](https://moodle.org/mod/forum/discuss.php?d=329903), [tracker-02](https://docs.moodle.org/dev/New_feature_ideas), [tracker-32](https://moodle.org/course/cms/8205/previous) |
| Theme-Entwicklung fragil: SCSS-Fehler legen Theme lahm | 4 | 4,80 | [tracker-13](https://tracker-old.moodle.org/browse/MDL-69710), [tracker-14](https://tracker-old.moodle.org/browse/MDL-56488), [tracker-15](https://tracker-old.moodle.org/browse/MDL-65299), [tracker-16](https://tracker-old.moodle.org/browse/MDL-79802) |
| Corporate- und Kompetenzfunktionen fehlen | 4 | 4,80 | [peer-24](https://www.gartner.com/reviews/market/k-12-education-learning-management-systems/vendor/moodle), [peer-47](https://www.peerspot.com/products/moodle-reviews), [peer-71](https://www.g2.com/survey_responses/moodle-review-8885972), [reviews-65](https://www.g2.com/products/moodle/reviews) |
| Editor klobig, Probleme mit MINT-Inhalten | 5 | 4,68 | [community-31](https://www.trustradius.com/reviews/moodle-2018-05-16-11-23-28), [peer-58](https://www.capterra.com.de/software/80691/moodle), [tracker-11](https://tracker-old.moodle.org/browse/MDL-82672), [tracker-62](https://moodle.tuni.fi/mod/forum/discuss.php?d=804139), [tracker-63](https://moodle.org/mod/forum/discuss.php?d=457884) |
| Gehostete Angebote erlauben keine eigenen Plugins | 2 | 4,00 | [community-29](https://www.g2.com/products/Moodle/reviews), [peer-68](https://www.g2.com/products/moodle/reviews), [reviews-61](https://www.g2.com/products/moodle/reviews), [tracker-53](https://moodle.org/mod/forum/discuss.php?d=416970) |
| Inhalte schwer wiederverwendbar, wenige Vorlagen | 2 | 4,00 | [reviews-35](https://www.g2.com/products/moodle/reviews), [tracker-22](https://moodle.org/theme/moodleorg/pix/ux/Course%20Creation%20journeys.pdf) |
| Bewertungsablauf für Abgaben umständlich | 4 | 3,50 | [peer-33](https://www.trustradius.com/products/moodle/reviews/all), [tracker-10](https://tracker-old.moodle.org/browse/MDL-82683), [tracker-24](https://moodle.org/theme/moodleorg/pix/ux/Assignment%20Grader%20Improvements.pdf), [tracker-36](https://www.enovation.ie/moodle-5-1-refining-the-moodle-5-experience/) |
| Web-Oberfläche nicht mobilfreundlich | 3 | 3,00 | [peer-28](https://www.trustradius.com/products/moodle/reviews), [reviews-45](https://www.g2.com/products/moodle/reviews), [reviews-46](https://www.capterra.com/p/80691/Moodle/reviews/?page=2) |
| Dokumentation lückenhaft und schwer auffindbar | 3 | 2,93 | [community-73](https://prog.world/5-practical-tips-for-creating-a-plugin-for-moodle-lms), [peer-45](https://www.peerspot.com/products/moodle-pros-and-cons), [reviews-74](https://capterra.com/p/80691/Moodle/reviews/) |
| Massenaktionen fehlen | 2 | 1,60 | [tracker-07](https://tracker-old.moodle.org/browse/MDL-38501), [tracker-08](https://moodle.com/news/announcing-moodle-lms-4-2-new-and-improved-features) |
| Aktivitätsauswahl schwer verständlich | 2 | 1,24 | [studien-77](https://moodle.org/theme/moodleorg/pix/ux/activity_categories.pdf), [tracker-20](https://tracker-old.moodle.org/browse/IDEA-234), [tracker-25](https://moodle.org/theme/moodleorg/pix/ux/activity_categories.pdf) |

## 6a. Herabgestufte Pain Points

Bei der Prüfung am 2026-11-14 aus den Top 30 genommen, weil weniger als 2 unabhängige Quellen vorliegen. Dokumentation bleibt erhalten; die Lösungen bleiben als Anforderungen aus Phase 1 gültig.

### PP-22 (herabgestuft): Keine Mandantenfähigkeit im Moodle-LMS

- Ehemals Rang 22, Gewicht 10,00 (Quellen 4, mittlere Schwere 2,50)
- Rollen: Admin, Betreiber, Management; Kategorie: Integration
- Lösungstyp: SaaS-Betrieb, Theme-Einstellung
- Story-IDs: US-E24-001, US-E24-003, US-E19-008, US-E15-011

**Grund der Herabstufung.** peer-42 und reviews-62 geben wörtlich denselben PeerSpot-Review wieder ("IOMAD is what makes the multi-tenancy possible but this comes with many issues"); reviews-63 stammt von derselben Plattform und ist nur Paraphrase; betrieb-37 belegt Aufwand mit vielen Einzelinstanzen, nicht fehlende Mandantenfähigkeit. Damit liegt weniger als eine zweite unabhängige Quelle vor. Das Thema bleibt als Anforderung aus Phase 1 (Partner- und Mandantenmodell) relevant, ist aber kein belegter Grund für negative Bewertungen.

**Beschreibung.** Mandantenfähigkeit gibt es nur über IOMAD, was viele Probleme bringt und Upgrades verzögert; Bildungsanbieter kämpfen mit vielen angepassten Einzelinstanzen.

> "Challenge - maintaining a growing number of customised LMS sites" (wörtlich laut Snippet, [betrieb-37](https://catalyst.net.nz/our-work/navitas-global-education-provider))

**Ursache in Moodle.** Fakt (peer-42, reviews-62): Multi-Tenancy nur über Drittplugin IOMAD. Annahme: Moodle LMS ist auf eine Organisation pro Instanz ausgelegt; Mandanten gibt es nur in Moodle Workplace.

**Lösung in [PRODUKTNAME].** Mandantentrennung auf Instanzebene in der SaaS mit Partner- und Mandantenmodell, Versionsmatrix und Unterbranding je Kategorie für einfache Untermandanten innerhalb einer Instanz.

**Belege**

- [betrieb-37](https://catalyst.net.nz/our-work/navitas-global-education-provider): Ein Bildungsanbieter hatte die Herausforderung, eine wachsende Zahl angepasster Moodle-Sites zu pflegen (Multi-Instanz-Betrieb). (Catalyst: Navitas Case Study, undatiert, Abruf 2026-11-14, aktuell)
- [peer-42](https://www.peerspot.com/products/moodle-pros-and-cons): Mandantenfaehigkeit nur ueber IOMAD moeglich, was viele Probleme mit sich bringe. (PeerSpot, Moodle Pros and Cons, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-62](https://www.peerspot.com/questions/what-needs-improvement-with-moodle): Mandantenfähigkeit nur über Drittplugin IOMAD, das mit vielen Problemen einhergeht; Upgrade musste auf kompatible IOMAD-Version warten. (PeerSpot / What needs improvement with Moodle, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-63](https://www.peerspot.com/products/moodle-reviews/page-3): Mandantenfähigkeit sollte integraler Bestandteil sein, da Nachrüstung teuer ist. (PeerSpot / Moodle Reviews, undatiert, Abruf 2026-11-14, aktuell)

### PP-29 (herabgestuft): Branding begrenzt: es sieht immer nach Moodle aus

- Ehemals Rang 29, Gewicht 7,00 (Quellen 3, mittlere Schwere 2,33)
- Rollen: Admin, Management; Kategorie: Design
- Lösungstyp: Theme-Einstellung
- Story-IDs: US-E13-001, US-E13-002, US-E13-003, US-E13-004, US-E15-001, US-E12-001

**Grund der Herabstufung.** peer-39 und reviews-30 geben denselben PeerSpot-Review wieder (eine Quelle); peer-79 ist eine Suchzusammenfassung mehrerer Artikel, deren Zuordnung laut Recherche nicht eindeutig ist, und wurde als Beleg entfernt. Es bleibt eine Quelle. Für die White-Label-Positionierung bleibt das Thema als Annahme relevant (Validierung in Kundeninterviews).

**Beschreibung.** Themes lassen sich wechseln, aber das Ergebnis sieht immer nach Moodle aus; Farben und Bilder sind anpassbar, Layout von Dashboard und Kurskatalog nur mit Entwickler.

> "it still always looks like Moodle" (wörtlich laut Snippet, [peer-39](https://www.peerspot.com/products/moodle-pros-and-cons))

**Ursache in Moodle.** Annahme (Beleg peer-79 entfernt, Zuordnung unklar): Boost-Children erben die Seitenstruktur; Layoutänderungen erfordern Template-Overrides.

**Lösung in [PRODUKTNAME].** Visueller Builder für Startseite, Dashboard je Rolle, Landingpages und Login-Seite; Blockbibliothek; Design Tokens und Markenfarben ohne Code.

**Belege**

- [peer-39](https://www.peerspot.com/products/moodle-pros-and-cons): Anpassung der Oberflaeche koennte besser sein: Themes lassen sich laden und wechseln, aber es sieht immer nach Moodle aus. (PeerSpot, Moodle Pros and Cons, undatiert, Abruf 2026-11-14, aktuell)
- [reviews-30](https://www.peerspot.com/questions/what-needs-improvement-with-moodle): Themes lassen sich wechseln, dennoch sieht es immer nach Moodle aus; neue Navigationsoptionen ähneln sich stark. (PeerSpot / What needs improvement with Moodle, undatiert, Abruf 2026-11-14, aktuell)

## 7. Gegenbefunde

Diese Einträge widersprechen dem negativen Bild oder relativieren es; sie wurden nicht gewichtet.

- [betrieb-62](https://trustradius.com/products/moodle/reviews): Gegenstimme: Reviewer berichten, der Admin-Bereich reduziere den Aufwand für L&D-Teams um mindestens 50 Prozent gegenüber anderen Systemen. (TrustRadius: Moodle Reviews (Gegenposition), undatiert)
- [community-09](https://news.ycombinator.com/item?id=36753363): Gemischte Diskussion: einige loben Stabilität und Kostenfreiheit, andere sehen Moodle als von Beratern mit Custom-Plugins am Leben gehaltene Software. (Hacker News: Moodle: Open-Source LMS, undatiert (Item-ID deutet auf 2023))
- [community-60](https://erudit.org/en/journals/irrodl/2015-v16-n2-irrodl04979/1065952ar): Elf Studien, 769 Studierende: mittlerer SUS 76,27, zufriedenstellend. (IRRODL 2015: SUS-Meta-Analyse eClass und Moodle, 2015 (ältere Quelle))
- [peer-14](https://www.researchgate.net/publication/369097434_Evaluating_the_User_Experience_of_a_Gamification-Based_Moodle_LMS): SUS-Mittelwert 76,98 bei 48 Informatik-Studierenden fuer ein gamifiziertes Moodle, Kategorie akzeptable Usability. (Studie: Evaluating the User Experience of a Gamification-Based Moodle LMS (ResearchGate), 2023)
- [peer-16](https://arxiv.org/html/2403.10484v1): Usability aus UDL-Sicht mit SUS als Eingangsgroesse: laut Studierenden auf zufriedenstellendem Niveau, also kein Spitzenwert. (Studie: Moodle Usability Assessment Methodology using the Universal Design for Learning perspective (arXiv), 2024-03)
- [reviews-76](https://www.trustradius.com/reviews/moodle-2024-06-05-11-11-07): Gegenstimme: Funktionalität und Barrierefreiheit (Section 508) haben sich über die Jahre stark verbessert. (TrustRadius / Moodle More Than Gets the Job Done, 2024-06-05)
- [studien-02](https://erudit.org/en/journals/irrodl/2015-v16-n2-irrodl04979/1065952ar): Elf Studien mit 769 Studierenden zu eClass und Moodle ergaben einen mittleren SUS von 76,27; Moodle damit überdurchschnittlich (Benchmark etwa 68). Ältere Quelle. (Orfanou, Tselios, Katsanos, IRRODL: Perceived Usability Evaluation of LMS (SUS), 2015)
- [studien-09](https://www2.su.ualberta.ca/media/uploads/1143/eClass%20vs%20Canvas%20Survey%20Report.pdf): Gegenbefund: 1.000 Studierende, 65 % bevorzugen eClass (Moodle), 8 % Canvas; 71 % finden Abgaben in eClass leichter. Begründet vor allem mit Gewohnheit. (University of Alberta Students' Union: eClass vs Canvas Survey Report, 2025-02)
- [studien-14](https://lehigh.atlassian.net/wiki/x/FgDBFQ): Gegenbefund: Moodle erreichte die höchste Gesamtbewertung vor Brightspace und Canvas; Canvas-Gradebook einfacher, aber weniger detailliertes Tracking. (Lehigh University: LMS Benchmarking Project, 2023)
- [studien-27](https://ojs.library.lancs.ac.uk/lue/article/download/18/22/65): 83 % der Befragten fanden Moodle selbst leicht oder neutral; Probleme liegen eher in der Nutzung durch Lehrende. (Walkden, Owens: What students want (Lancaster University), 2024)
- [studien-78](https://www.informingscience.org/Publications/4491): 815 Studierende: Moodle-Quiz als fair wahrgenommen, Präferenz schwankt über die Jahre; Ergänzung durch andere Formate empfohlen. (Babo et al., Informing Science: E-Assessment with Multiple-Choice Questions: 5 Year Study, undatiert)
- [tracker-64](https://www.fyysika.ee/?p=81733): Auswertung von 11 Studien mit 769 Studierenden: mittlerer SUS 76,27 für eClass und Moodle, also zufriedenstellend. (Reivelt 2015: SUS-Meta-Auswertung eClass und Moodle (Snippet), 2015, älter)
- [tracker-79](https://jerz.setonhill.edu/blog/2013/07/23/overheard-at-quora-why-after-all-these-years-is/amp): Quora-Frage, warum Moodle nach all den Jahren immer noch so hässlich sei; ein Langzeitnutzer kontert, Clunky heiße meist, dass man es nicht in 5 Minuten schaffe. (Seton Hill Blog: Why after all these years is Moodle still so ugly (Snippet), 2013-07-23, älter)

## 8. Bereits in Moodle 5.x gelöst

Einträge mit Aktualität "gelöst" (Faktor 0,2). Sie bleiben in den Themen dokumentiert, tragen aber kaum zum Gewicht bei. Lesart der Zusätze: "Noch aktuell laut Recherche: nein" bedeutet, dass das berichtete Problem in der heutigen Form nicht mehr besteht. Prüfhinweis 2026-11-14: Nicht alle Einträge sind im engeren Sinn in 5.x gelöst. betrieb-01 und betrieb-26 betreffen Altversionen (Mechanismus bzw. Risiko bestehen fort), peer-25 ist Betreiberkonfiguration (HTTPS), tracker-08, tracker-11, tracker-17 und tracker-33 wurden bereits in 4.x behoben. Die Angaben zu 5.0 und 5.1 (Activities overview, gruppierter Activity Chooser) stammen aus Partnerblogs und Doku-Snippets und sind nicht gegen die Release Notes geprüft, da moodledev.io und docs.moodle.org gesperrt sind. Gegen die Kern-Plugin-Liste 5.3.1 bestätigt: mod_subsection, tool_brickfield, tool_usertours, tool_admin_presets, cache/stores/redis, mod_bigbluebuttonbn, H5P im Kern; kein Mandanten-Plugin im Kern.

- [betrieb-01](https://tracker-old.moodle.org/browse/MDL-72324): Die Prüfung auf inkompatible Plugin-Versionen verhielt sich im Upgrade-Code verkehrt herum und blockierte Upgrades; die Korrektur wurde nicht in die LTS-Versionen 3.9 und 3.10 übernommen. Noch aktuell laut Recherche: nein, betrifft Altversionen 3.9/3.10; Mechanismus der Inkompatibilitätsprüfung existiert in 4.x/5.x weiter.
- [betrieb-26](https://mguhlin.org/2008/12/06/moodle-learning-opportunity-disaster): Fehlermeldungen nach Upgrade verschwanden erst nach erneutem Download und erneutem Upgrade; Ursache war ein unvollständiges Upgrade. ALTE QUELLE. Noch aktuell laut Recherche: nein, sehr alt, nur als Hinweis auf Langlebigkeit des Problems.
- [peer-25](https://www.gartner.com/reviews/market/corporate-learning-technologies/compare/intellek-vs-moodle): Einzelreviewer: Sicherheit nicht optimal, da keine verschluesselte Kommunikation eingerichtet war. Noch aktuell laut Recherche: nein, betrifft Betreiberkonfiguration (HTTPS), kein Kernproblem aktueller Versionen.
- [tracker-08](https://moodle.com/news/announcing-moodle-lms-4-2-new-and-improved-features): Moodle 4.2 führt Massenbearbeitung im Kurs ein (Aktivitäten/Abschnitte duplizieren, löschen, verschieben, Verfügbarkeit ändern), finanziert über die MUA. Lange gewünschte Funktion. Noch aktuell laut Recherche: nein, in Moodle 4.2 gelöst.
- [tracker-11](https://tracker-old.moodle.org/browse/MDL-82672): In Moodle 4.3 lädt TinyMCE nicht in Datei- und URL-Beschreibungen sowie in Quiz- und Fragenfeldern; Reporter gibt an, dass es in 4.4.1 nicht auftritt. Noch aktuell laut Recherche: nein, laut Reporter in 4.4.1 nicht reproduzierbar.
- [tracker-17](https://tracker-old.moodle.org/browse/MDL-74720): Anfrage nach Option für Admins, die Zahl der Report-Builder-Berichte zu begrenzen; 4.4-Doku nennt inzwischen Limit- und Live-Editing-Einstellungen. Noch aktuell laut Recherche: nein, in späteren 4.x Versionen Einstellung vorhanden.
- [tracker-25](https://moodle.org/theme/moodleorg/pix/ux/activity_categories.pdf): Card Sorting mit 21 Community- und 24 HQ-Teilnehmenden, um das mentale Modell der Aktivitätsgruppierung zu verstehen; Grundlage für neuen Activity Chooser. Noch aktuell laut Recherche: nein, in 5.1 Activity Chooser nach Zweck gruppiert.
- [tracker-33](https://docs.moodle.org/402/en/Grader_report): 4.2 ersetzt die Einstellung Studierende pro Seite durch einen Records-per-page-Selector, ergänzt Suche, einklappbare Spalten und Feedback-Ansicht im Grader Report. Noch aktuell laut Recherche: nein, in 4.2 umgesetzt.
- [tracker-34](https://www.catalyst-au.net/blog/improved-educators-experience-moodle-5-1): Moodle-Partner beschreibt 5.1 als Roadmap-Schritt, um Zeit zu sparen, Unordnung zu reduzieren und Bedienung zu vereinfachen; Activities overview umfasst nun alle großen Aktivitätstypen. Noch aktuell laut Recherche: nein, Activities overview in 5.0 eingeführt und 5.1 erweitert.
- [tracker-35](https://docs.moodle.org/501/en/course/overview): Activities overview zeigt Termine und Infos für 13 Aktivitätstypen, davon 9 neu in 5.1; anfangs in 5.0 nur Aufgabe voll unterstützt. Adressiert fehlenden Kurs-Überblick für Lehrende. Noch aktuell laut Recherche: nein, weitgehend gelöst ab 5.1.
- [tracker-36](https://www.enovation.ie/moodle-5-1-refining-the-moodle-5-experience/): Partner beschreibt 5.1 mit feinerer KI-Steuerung, verbessertem Editor, resizable Grading Panel und besserem Feedback-Tracking als glatteren Bewertungsablauf. Noch aktuell laut Recherche: nein, in 5.1 verbessert.
- [tracker-61](https://sites.tuni.fi/digitaltoolkit/moodle/new-features-of-the-new-moodle-version/): Beim Upgrade wurde der alte Kursliste-Block entfernt und jedes Dashboard auf Standard zurückgesetzt; Ursache vieler Meldungen, My Courses sei verschwunden. Noch aktuell laut Recherche: nein, einmaliger Upgrade-Effekt, My Courses existiert als Seite.

Zusätzlich weitgehend entschärft (Thema mit überwiegend gelösten oder teilweise gelösten Belegen): Aktivitätsauswahl (5.1 gruppiert den Activity Chooser nach Zweck), Massenbearbeitung im Kurs (seit 4.2), Kurs-Überblick für Lehrende (Activities overview in 5.0/5.1), WCAG 2.2 AA-Konformität des Kerns (Erklärung für 4.5, 5.0, 5.1 laut studien-52). Diese Punkte sind für die Positionierung kein Differenzierungsmerkmal mehr, wohl aber deren Bedienqualität.

## 9. Lücken im Backlog

Für folgende Pain Points deckt keine bestehende Story die Kernlösung ab. Vorschläge für neue Stories (Titel, Persona, Epic). Stand 2026-11-14: alle 10 als Stories angelegt; PP-09 zusätzlich als US-E29-007/AK4 (Upgrade-Test über den public-Ordner).

| Pain Point | Vorschlag |
|---|---|
| PP-01 Ausfälle und Abstürze bei Lastspitzen, besonders in Prüfungen | Neue Story: **US-E23-014 angelegt:** Prüfungstermine mit erwarteter Teilnehmerzahl anmelden, damit Kapazität vorab reserviert wird (Persona P02, Epic E23). |
| PP-08 Bewertungsbuch ist verwirrend und fehleranfällig | Neue Story: **US-E06-015 angelegt:** Assistent für Notenschema und Gewichtung mit Vorschau der Endnotenberechnung (Persona P02, Epic E06). |
| PP-18 Prüfungen: Session-Timeout, Timer und Verbindungsabbruch kosten Antworten | Neue Story: **US-E06-016 angelegt:** Prüfungsmodus mit Sitzungsschutz, sichtbarer Autosave-Bestätigung und Warnung vor Sitzungsablauf (Persona P01, Epic E06). |
| PP-19 Lernende verstehen Abgabe- und Notenstatus nicht | Neue Story: **US-E06-017 angelegt:** Eindeutiger Abgabestatus mit Eingangsbestätigung und Warnung bei nicht eingereichtem Entwurf (Persona P01, Epic E06). |
| PP-21 Kein erreichbarer Hersteller-Support | Neue Story: **US-E23-015 angelegt:** Supportanfragen im Kundenportal mit zugesagten Reaktionszeiten je Paket (Persona P06, Epic E23). |
| PP-27 Kursqualität hängt vom Können der Lehrenden ab | Neue Story: **US-E05-013 angelegt:** Qualitätscheckliste für Kursräume vor Freigabe mit Hinweisen zu Struktur, Fristen und Barrierefreiheit (Persona P03, Epic E05). |
| PP-30 Sekundärnavigation und More-Menü verstecken Funktionen | Neue Story: **US-E02-012 angelegt:** Konfigurierbare, stabile Reihenfolge der Kurs-Sekundärnavigation je Rolle (Persona P02, Epic E02). |
| außerhalb Top 30: Updates ändern die Oberfläche unangekündigt | Neue Story: **US-E23-016 angelegt:** Hinweise zu Neuerungen für Endnutzer nach einem Update und Vorschau-Instanz für Admins vor der Welle (Persona P06, Epic E23). |
| außerhalb Top 30: Theme-Entwicklung fragil: SCSS-Fehler legen Theme lahm | Neue Story: **US-E12-015 angelegt:** SCSS- und Token-Validierung mit sicherem Fallback vor dem Kompilieren (Persona P10, Epic E12). |
| außerhalb Top 30: Editor klobig, Probleme mit MINT-Inhalten | Neue Story: **US-E05-014 angelegt:** Editor-Profil für MINT-Inhalte (TeX, Code, STACK) mit Kompatibilitätsprüfung vor dem Speichern (Persona P03, Epic E05). |

## 10. Erkenntnisse für Positionierung

- Betrieb vor Oberfläche: Die drei gewichtigsten Pain Points (Lastausfälle, riskante Upgrades, Plugin-Brüche) und der /public-Umbau sind Betriebsprobleme. [PRODUKTNAME] sollte als "Moodle ohne Upgrade- und Ausfallrisiko" positioniert werden: gestaffelte Update-Wellen, automatischer Rollback, automatische Skalierung, Statusseite.
- Funktionstiefe behalten, Bedienung erneuern: Kritisiert werden Optik, Lernkurve und Navigation, nicht der Funktionsumfang (Capterra-Themenanalyse: umfassende LMS-Funktionen 93 % positiv, veraltete Oberfläche 52 % negativ, reviews-06). Botschaft: volle Moodle-Funktionalität mit moderner, reduzierter Oberfläche.
- Gezielte Antwort auf Wechselgründe: Hochschulen, die zu Canvas wechseln, nennen Gradebook, Analytics und Mobile als Prioritäten (studien-10) sowie Ausfälle und Kosten (studien-08). Diese vier Felder sollten in Demo und Vertrieb zuerst gezeigt werden.
- Clean Core plus kuratierte Suite als Mittelweg: Nutzer erleben entweder Plugin-Wildwuchs mit Upgrade-Risiko (Selbstbetrieb) oder keine Erweiterbarkeit (MoodleCloud). Feature-Flags über eine getestete Suite lösen dieses Dilemma und sind ein klares Differenzierungsmerkmal.
- Konsistenz als institutionelles Versprechen: Studierende führen Frust häufig auf uneinheitliche, schwach gestaltete Kursräume zurück. Vorlagen, Starter-Sites und Leitplanken im Builder adressieren Lernende und Bildungsmanagement zugleich.
- Usability messbar machen: Veröffentlichte SUS-Gesamtwerte für Moodle-Instanzen liegen in den Quellen u. a. bei 57,57 (tracker-66), 71,52 (studien-01) und 76,27 (studien-02, ältere Metaanalyse). Ein öffentlich dokumentierter SUS je Persona (Ziel aus Phase 1: SUS mindestens 80 für Lernende) wäre ein belastbares Verkaufsargument.
- Support und Kostentransparenz: Fehlender Hersteller-Support und versteckte Gesamtkosten sind wiederkehrende Kritik. Pakete mit Betrieb, Support und klaren Limits adressieren Management und Admins direkt.
- KI ist kein Kernhebel: Keiner der Top 30 Pain Points erfordert KI für die Lösung. Das optionale KI-Paket bleibt Zusatznutzen (z. B. Feedback-Entwürfe, Alternativtexte) und sollte nicht im Zentrum der Positionierung stehen.
- Validierungsbedarf: Weil moodle.org-Foren und der Tracker gesperrt waren, ist die Admin- und Entwicklerperspektive unterbelegt. Empfehlung: Admin-Interviews (Persona P06, P08) vor der Priorisierung der Steuerkonsole.

## 11. Prüfprotokoll

- Geprüft am: 2026-11-14 (adversariale Prüfung von `01-pain-points-top30.md` und `data/cluster.json`).
- Anzahl geprüfter Belege: 57. Davon 29 wörtliche Zitate (alle mit "wörtlich laut Snippet" markierten Zitate) und 28 Belege inhaltlich (Aussage im Bericht gegen Feld `aussage` und `zitat` der Quellen-Dateien sowie Unabhängigkeit der Quellen). Zusätzlich alle 523 Beleg-Links im Bericht maschinell gegen die URLs der Quellen-Dateien abgeglichen: keine Abweichung.
- Einschränkung der Online-Prüfung: Der Abruf per WebFetch scheiterte bei allen sechs versuchten Hosts an der Netzwerkfreigabe dieser Umgebung (uni-due.de für betrieb-48, studies.helsinki.fi für community-42, tc.pef.czu.cz für studien-66, its.inside.tru.ca für studien-67, uni-potsdam.de für studien-69, sebsoft.nl für betrieb-30, betrieb-31, studien-71, tracker-46). Das Kontingent für WebSearch war bei Prüfbeginn bereits ausgeschöpft. Kein Beleg konnte daher in dieser Prüfung online erneut abgerufen werden. Diese Fehlschläge sind kein Hinweis auf fehlerhafte URLs; deshalb wurde kein Beleg allein deswegen entfernt. Empfehlung: Online-Stichprobe mit freigegebenen Hosts nachholen.
- Ergebnis Zitate: Alle 29 wörtlichen Zitate stehen wortgleich im Feld `zitat` des jeweiligen Quelleintrags; die URL stimmt jeweils überein.
- Entfernte Belege: peer-79 aus PP-29 (Suchzusammenfassung mehrerer Artikel, Zuordnung laut Recherche nicht eindeutig); tracker-30 aus dem Thema "Stark gewünschte Verbesserungen bleiben lange liegen" (HQ-Roadmap, deckt die Aussage nicht; Gewicht neu 4,80).
- Korrigierter Beleg: studien-59 behauptete, Brickfield müsse "als Plugin installiert" werden; laut Kern-Plugin-Liste 5.3.1 ist tool_brickfield Kern-Plugin. Aussage im Bericht angepasst.
- Unabhängigkeit: peer-42 und reviews-62 (PP-22), peer-39 und reviews-30 (PP-29) sowie peer-59 und reviews-20 (PP-04) geben jeweils denselben Review-Text auf zwei Seiten wieder. PP-04: Quellen 22 auf 21, Gewicht 30,87 auf 29,47, Rang unverändert.
- Herabgestuft: PP-22 "Keine Mandantenfähigkeit im Moodle-LMS" und PP-29 "Branding begrenzt" (je weniger als 2 unabhängige Quellen), verschoben nach Abschnitt 6a. Ersetzt durch die nächsten Themen nach Gewicht mit mindestens 2 unabhängigen Quellen: PP-31 "Lange Kursseiten und große Karten erzwingen Scrollen" (6,12) und PP-32 "Autorenwerkzeuge nicht barrierefrei, Prüfung lückenhaft" (5,77). Ränge ab PP-23 neu vergeben. PP-30 knapp bestätigt: ein Nutzerbeleg (tracker-03) und HQ-Dokumentation (tracker-04, tracker-28), alle nur als Snippet.
- Lösungen korrigiert: PP-06 versprach eine eigene App je Mandant, die Story US-E04-010 ist aber Won't (ersetzt durch installierbare Web-App US-E04-008). PP-14 nannte die Team-Sicht ohne Freigabevorbehalt; ergänzt um ADR-0007 (ab Werk aus, dokumentierte Freigabe) und ADR-0008 (Prognosemodelle aus, nur deskriptive Berichte). PP-11: Direktnachrichten ohne Online-Status und Lesebestätigungen (ADR-0007), Teams und Zoom ab Werk aus mit Hinweis auf Drittlandübermittlung (Datenschutz). PP-12: Datenfluss der Push-Zustellung über Airnotifier benannt. PP-18: Session-Verlängerung nicht global, damit die Sitzungssicherheit nicht leidet. PP-01: Hinweis im Testformular ausdrücklich über Plugin-Callback ohne Kernänderung (Clean Core). PP-03 und PP-23: Kernfunktionen statt Drittplugins bzw. Parallelbau (H5P im Kern statt mod_hvp, tool_admin_presets als Basis). PP-08: Natural-Aggregation ist bereits Moodle-Standard, Formulierung korrigiert.
- KI-Trennung: Alle Kernlösungen kommen ohne KI aus; KI erscheint nur als optionaler Hinweis auf das KI-Paket (PP-07, PP-11, PP-23, PP-27, PP-32). Keine Änderung nötig.
- Barrierefreiheit: Keine Lösung verschlechtert WCAG 2.2 AA; neue Lösungen in PP-31 und PP-32 fordern Tastaturbedienung bzw. A11y-Prüfung ausdrücklich.
- Story-IDs: Alle genannten IDs existieren in `docs/phase-1/stories.csv`. Fachlich unpassend und entfernt: US-E12-009 (Frontend-Performance-Budget) aus PP-01, US-E04-010 (Won't) aus PP-06, US-E23-006 (Versionsmatrix) aus PP-22. Neu: US-E04-008 (PP-06); PP-31: US-E03-002, US-E03-009, US-E12-001, US-E12-006; PP-32: US-E05-006, US-E18-009, US-E13-009, US-E18-010 (KI-Hinweis US-E27-003).
- Behauptungen "in 5.x gelöst" bzw. "noch aktuell": Abschnitt 8 präzisiert. Mehrere Einträge sind in 4.x behoben oder betreffen Altversionen bzw. Betreiberkonfiguration, nicht 5.x. Gegen die Kern-Plugin-Liste 5.3.1 plausibel bestätigt: mod_subsection, tool_brickfield, tool_usertours, tool_admin_presets, cache/stores/redis, mod_bigbluebuttonbn, H5P (contentbank, filter), tool_analytics und report_insights; kein Mandanten-Plugin im Kern (stützt die Aussage zu PP-22 inhaltlich). Angaben zu UI-Änderungen in 5.0 und 5.1 (Activities overview, Activity Chooser) lassen sich mit der Plugin-Liste nicht prüfen und bleiben als Snippet-Aussagen gekennzeichnet.
- Offener Methodikpunkt: Abschnitt 1 sagt, inhaltliche Dubletten mit unterschiedlicher URL würden zusammengeführt; die Gewichte zählen sie laut `data/cluster.json` aber je URL (z. B. community-37 und studien-28, dieselbe Lancaster-Publikation). Die Gewichte wurden nicht global neu berechnet; betroffene Fälle sind bei PP-31 und PP-32 vermerkt.
- Formales: Keine Gedankenstriche (Halbgeviert- oder Geviertstrich) in beiden Dateien; `data/cluster.json` ist gültiges JSON (neue Felder: `herabgestuft`, `pruefprotokoll`, `pruefhinweis`).
