# OP-4.07: Eigentümer von Open LMS

Stand: 2026-11-14 · Status: geklärt (Restprüfung zur Eigentümerstruktur der Muttergesellschaft offen) · Verantwortlich: Marktanalyse

Bezug: OP-4.07 in `phase-4/02-ergebnis-phase-4.md` und `phase-4/01-wettbewerbsvergleich.md` (Abschnitt 8), Datensatz `phase-4/data/wettbewerber-openlms.json`.

## Frage
Der Auftrag ordnet Open LMS der Learning Pool zu. Der Wettbewerbsdatensatz nennt laut Accessibility Conformance Report (ACR, 2026-07-08) die Learning Technologies Group. Welche Zuordnung stimmt?

## Ergebnis
**Open LMS gehört zur Learning Technologies Group (LTG), nicht zu Learning Pool.** Die Zuordnung im Auftrag ist nicht belegt und sollte korrigiert werden.

| Aussage | Einstufung | Quelle (Abruf 2026-11-14) |
|---|---|---|
| LTG kaufte Open LMS 2020 von Blackboard für 31,7 Mio. USD; Open LMS wird als eigenständige Marke innerhalb von LTG geführt. | Fakt | https://trainingindustry.com/press-release/learning-technologies/learning-technologies-group-to-acquire-blackboards-open-lms-for-31-7-million/; https://peoplefluent.com/newsroom/ltg-to-acquire-blackboards-open-lms |
| LTG übernahm Ende 2020 eThink Education und führte es mit Open LMS zusammen. | Fakt | https://trainingindustry.com/press-release/learning-technologies/open-lms-expands-global-moodle-offering-with-acquisition-of-ethink-education/; https://campustechnology.com/articles/2020/12/08/learning-technologies-group-acquires-ethink-education.aspx |
| Open LMS beschreibt sich im Juli 2026 als „part of Learning Technologies Group (LTG)“ (Pressemitteilung zur vereinheitlichten Plattform, Version 5.1). | Fakt, nur über Suchergebnis-Auszug belegt; openlms.net war nicht direkt abrufbar | https://www.openlms.net/blog/news/open-lms-unveils-unified-platform-redefining-learning-technology/; https://elearningindustry.com/press-releases/open-lms-unifies-platform-redefines-its-learning-technology-delivery (veröffentlicht 2026-07-27) |
| Der ACR vom 2026-07-08 weist Learning Technologies Group Inc. als Hersteller aus. | Fakt (aus dem bestehenden Datensatz) | `phase-4/data/wettbewerber-openlms.json` |
| Learning Pool ist ein eigenständiges Unternehmen. Es übernahm u. a. Remote Learner (Dezember 2020) und WorkRamp (2025). Eine Übernahme von Open LMS durch Learning Pool fand sich in keiner Quelle. | Fakt (Negativbefund aus Recherche) | https://learningpool.com/learning-pool-acquires-remote-learner-as-part-of-ambitious-us-expansion-plan-2; https://elearningindustry.com/press-releases/learning-pool-strengthens-us-footprint-and-market-reach-with-workramp-acquisition |
| LTG selbst ist Ziel einer Übernahme durch Leopard UK Bidco, eine Gesellschaft von Fonds unter Verwaltung von General Atlantic (100 Pence je Aktie, Scheme of Arrangement). Aktionäre stimmten im Februar 2025 zu, die Regulierungsbedingungen waren laut Bericht vom 13.02.2025 erfüllt, Delisting war für den 1. April 2025 geplant. | Fakt zum Angebot; **Vollzug und Delisting nicht verifiziert** | https://sharecast.com/news/news-and-announcements/general-atlantic-managed-bid-for-learning-technologies-declared-final--18690246.html; https://www.verdict.co.uk/general-atlantic-acquire-ltg/; https://ltgplc.com/wp-content/uploads/2025/01/RNS-Adjournment-of-Court-Meeting-and-General-Meeting.pdf |

## Einordnung für den Wettbewerbsvergleich
- Hersteller: Open LMS, Teil der Learning Technologies Group (LTG).
- Eigentümer der LTG: Annahme, dass die Übernahme durch General Atlantic 2025 vollzogen wurde und LTG seitdem nicht mehr börsennotiert ist. Für Aussagen zur Finanzierung (Private Equity wie bei Absorb) muss das noch belegt werden.
- Learning Pool bleibt ein eigener Wettbewerber im Corporate-Segment, der in Phase 4 nicht bewertet wurde. Seine Moodle-Nähe ergibt sich aus der Übernahme von Remote Learner (Annahme: Moodle-Dienstleister in den USA, laut Pressemitteilung „LMS specialist“).

## Durchgeführte Korrekturen
- `phase-4/data/wettbewerber-openlms.json`, Feld `hersteller`: Zuordnung zu LTG als belegt eingetragen, Learning Pool als nicht zutreffend gekennzeichnet, Quellen ergänzt.
- `phase-4/01-wettbewerbsvergleich.md`, Abschnitt 2 (Kurzprofile): Spalte Hersteller der Zeile OLMS auf „Open LMS (Teil der Learning Technologies Group)“ gesetzt, Spalte Sitz bleibt „nicht verifiziert“; Kurzbewertung ergänzt.

## Offene Fragen
1. Vollzug der LTG-Übernahme durch General Atlantic belegen (finale Börsenmitteilung von LTG oder Handelsregister in England und Wales). Die Seiten lse.co.uk und openlms.net waren nicht erreichbar.
2. Firmensitz von Open LMS aus einer Herstellerquelle belegen (openlms.net, Impressum bzw. „About us“).
3. Soll Learning Pool als zusätzlicher Wettbewerber in den Vergleich aufgenommen werden? Entscheidung Marktanalyse bzw. Produktleitung.
