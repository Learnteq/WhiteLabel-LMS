# OP-1.04: Briefing für die juristische Prüfung

Stand: 2026-11-15 · Status: vorbereitet (Fragenkatalog fertig, Beauftragung und Prüfung durch Kanzlei bzw. Datenschutzbeauftragte stehen aus) · Verantwortlich: Produktleitung, Compliance

Bezug: OP-1.04 in `phase-1/04-ergebnis-phase-1.md`, OP-1.07 (Produktname), OP-5.FP02, OP-5.K05, OP-5.QA-03, ADR-0003, ADR-0005, ADR-0006, ADR-0007, ADR-0008, ADR-0010, ADR-0013, ADR-0014, ADR-0017, ADR-0020, ADR-0021, ADR-0025, Stories in `phase-1/stories-*.md`, Anforderungen R-OS, R-DS, R-KI in `anforderungen-checkliste.md`.

> **Wichtiger Hinweis:** Dieses Dokument ist **keine Rechtsberatung** und enthält keine rechtliche Bewertung. Es ist ein Fragenkatalog an die beauftragte Kanzlei bzw. an die Datenschutzbeauftragte. Alle Einstufungen darin sind **vorläufige Arbeitsannahmen des Produktteams** und ausdrücklich zur Prüfung vorgelegt. Rechtsquellen und Stichtage sind mit Abrufdatum belegt oder als Annahme gekennzeichnet; die Primärtexte (EUR-Lex, gesetze-im-internet.de, RIS) waren am 2026-11-14 aus der Arbeitsumgebung nicht abrufbar und sind von der Kanzlei gegen den geltenden Wortlaut zu prüfen.

Kennzeichnung: **[F]** Fakt mit Quelle · **[A]** Annahme des Produktteams · **[E]** Einschätzung (vorläufig, zur Prüfung) · **[?]** Prüffrage an die Kanzlei.

## 1. Ausgangslage

### 1.1 Produkt und Geschäftsmodell
- [PRODUKTNAME] ist ein White-Label-Lernmanagementsystem der Learnteq UG (haftungsbeschränkt) auf **unverändertem Moodle 5.0 bis 5.3** (Clean Core, kein Eingriff in den Kern). Mehrwert entsteht durch Theme, kuratierte Plugin-Suite, Betrieb und Service (`00-zusammenfassung.md`).
- Vertrieb als **SaaS** mit Self-Service-Bestellung (US-E21-001), Betrieb ausschließlich in DE/EU (R-DS-03), Hosting-Anbieter noch offen (OP-4.05, ADR-0019 vorgeschlagen).
- **Partner und Reseller** verkaufen Instanzen unter eigener Marke (E24, ab R2; mehrstufige Reseller-Hierarchie ist Won't, US-E24-011).
- Theme und eigene Plugins unter **GPLv3**, Abhängigkeiten nur GPL-kompatibel (R-OS-01); Software bleibt frei verfügbar und selbst hostbar (R-OS-04, US-E21-010).
- **KI** nur als optional getrenntes Paket mit eigenem Präfix, nur über das Moodle AI Subsystem, ab Werk aus, frühestens ab Release R2 (ADR-0003, ADR-0006, R-KI-01 bis R-KI-12). Das MVP und das nachfolgende Release R1.5 (ADR-0025) enthalten **keine KI-Funktion**.

### 1.2 Kundengruppen (aus den Personas P01 bis P10)
Unternehmen (Weiterbildung, Pflichtschulungen, Führungskräfte mit Team-Sicht), Hochschulen, Schulen und Jugendbildungsträger (Minderjährige), Behörden (E-Rechnung, Barrierefreiheit), Partner und Reseller, Auditorinnen (Datenschutz, Compliance). Daraus folgen unterschiedliche Rechtsregime: BetrVG im Unternehmen, Personalvertretungsrecht im öffentlichen Dienst, Landesschul- und Hochschulrecht in Bildungseinrichtungen.

### 1.3 Bereits getroffene Produktentscheidungen mit Rechtsbezug
Diese Entscheidungen sind angenommen. Die Kanzlei soll prüfen, ob sie ausreichen oder ob sie zu streng sind.

| Entscheidung | Inhalt | Rechtsbezug laut Entscheidung |
|---|---|---|
| ADR-0003 | KI nie im MVP; Funktionen mit Hochrisiko- oder Verbotseinstufung nach EU AI Act sind Won't, bis der Auftraggeber freigibt | EU AI Act |
| ADR-0005 | Neutrales Kern-Metadatum „Herkunft des Inhalts“ für die Kennzeichnung | Art. 50 EU AI Act (vorläufig) |
| ADR-0006 | KI-Funktionen des Moodle-Kerns ohne KI-Paket deaktiviert und gesperrt | EU AI Act, DSGVO |
| ADR-0007 | Personenbezogene Auswertungen für Dritte ab Werk aus; Aktivierung nur mit dokumentierter Freigabe (Rechtsgrundlage, Datum, Verantwortliche) | § 87 Abs. 1 Nr. 6 BetrVG, Landesrecht, Satzungen (vorläufig) |
| ADR-0008 | Prognosemodelle der Moodle-Lernanalytics ab Werk aus | Anhang III Nr. 3 EU AI Act (vorläufig) |
| ADR-0010 | Nur GPL-kompatible, kostenfreie Drittplugins in der Suite | GPLv3 |
| ADR-0013 | Presets „souverän“ und „Jugendschutz“; Freigaben nach ADR-0007 als Datensatz mit Rechtsgrundlage, Datum, verantwortlicher Person, Dokumentverweis | DSGVO, BetrVG |
| ADR-0014 | Schriften und Icons lokal, nur freie Lizenzen (SIL OFL 1.1, MIT, ISC), keine externen Hosts | DSGVO, Urheberrecht |
| ADR-0017 (vorgeschlagen) | KI-Paket nur über das AI Subsystem; eigener Gateway-Provider ohne Nutzerkennung als Voreinstellung; Kern-Provider wählbar, außerhalb der EU nur nach protokollierter Drittlandbestätigung | EU AI Act, Art. 44 ff. DSGVO |
| ADR-0020, ADR-0021 | SaaS-Portal, Kontroll-API, Billing und E-Rechnung bleiben intern; `ltq-operator`, Helm-Chart, Compose-Dateien und CRD-Schemata öffentlich unter Apache-2.0; Theme und Plugins GPL-3.0-or-later (Entscheidung Auftraggeber 2026-11-14) | GPLv3, AGPLv3, Apache-2.0 |

### 1.4 Rechtlicher Rahmen und Stichtage (Stand der Recherche 2026-11-14)
Die folgenden Angaben stammen aus Sekundärquellen (Kanzlei-Mitteilungen, Kammern, Fachportale) und müssen gegen die Primärtexte geprüft werden.

| Thema | Stand laut Sekundärquellen | Quelle (Abruf 2026-11-14) |
|---|---|---|
| EU AI Act, Verordnung (EU) 2024/1689, geändert durch den „Digital Omnibus on AI“ | Hochrisikopflichten für eigenständige Systeme nach Anhang III gelten ab **2. Dezember 2027** statt 2. August 2026; Anhang I ab 2. August 2028. Annahme durch Parlament (16.06.2026) und Rat (29.06.2026), Veröffentlichung im Amtsblatt laut FPF am 24.07.2026 | Q1, Q2, Q3 |
| EU AI Act Art. 4 (KI-Kompetenz) | Laut Kanzleiberichten im Omnibus abgeschwächt: statt Pflicht zur Sicherstellung ausreichender KI-Kompetenz eine Pflicht zur Förderung bzw. Unterstützung. Wortlaut nicht geprüft | Q4, Q5 |
| EU AI Act Art. 50 | Art. 50 Abs. 1, 3, 4 unverändert; für Abs. 2 (maschinenlesbare Kennzeichnung) Übergang bis 2. Dezember 2026 nur für Systeme, die vor dem 2. August 2026 in Verkehr gebracht wurden | Q6, Q7 |
| BFSG | In Kraft seit 28. Juni 2025; Ausnahme für Kleinstunternehmen (weniger als 10 Beschäftigte und höchstens 2 Mio. Euro Jahresumsatz) gilt nur für Dienstleistungen; Bezug auf Verbraucher (B2C); E-Learning-Plattformen nicht ausdrücklich genannt | Q8, Q9 |
| E-Rechnung B2B (Inland) | Empfangspflicht seit 1. Januar 2025; Ausstellungspflicht ab 1. Januar 2027 bei Vorjahresumsatz über 800.000 Euro, ab 1. Januar 2028 für alle | Q10, Q11 |
| Art. 8 DSGVO | Altersgrenze DE 16 Jahre (keine Öffnungsklausel genutzt), AT 14 Jahre (§ 4 Abs. 4 DSG); Untergrenze 13 Jahre | Q12, Q13 |
| TDDDG § 25 | Speicherung und Zugriff auf Endeinrichtungen grundsätzlich nur mit Einwilligung, Ausnahme bei unbedingter Erforderlichkeit für den ausdrücklich gewünschten Dienst; Bezeichnung TDDDG seit 14. Mai 2024 (vorher TTDSG) | Q14, Q15 |
| BetrVG und KI | Seit dem Betriebsrätemodernisierungsgesetz 2021: § 90 Abs. 1 Nr. 3 (Unterrichtung über KI-Einsatz), § 80 Abs. 3 Satz 2 (Sachverständiger bei KI gilt als erforderlich), § 95 Abs. 2a (Auswahlrichtlinien mit KI) | Q16, Q17 |
| Personalvertretungsrecht und KI | Laut einer Veröffentlichung keine entsprechenden KI-Regeln in den Personalvertretungsgesetzen; konkrete Normen des BPersVG zu technischen Überwachungseinrichtungen in der Recherche **nicht belegt** | Q18 |

## 2. Liste der vorläufigen Rechtseinstufungen

Grundlage: Durchsicht aller Story-Dateien `phase-1/stories-*.md` nach „vorläufig“, „EU AI Act“, „BetrVG“, „Jugendschutz“, „Landesrecht“, „Art. “, „BFSG“ sowie nach AVV, Drittland, Aufbewahrung, Marke, Lizenz und E-Rechnung; zusätzlich ADR-0001 bis ADR-0015. Treffer, die nur „Modul (vorläufig)“ betreffen, sind keine Rechtseinstufung und fehlen hier. Die Story-Datei E10/E11/E25 bis E28 erklärt pauschal: „Rechtliche Einstufungen (EU AI Act, DSGVO, BetrVG) in diesem Dokument sind vorläufig“.

Spalte „MVP“: Priorität und Release laut Story. Spalte „blockiert MVP“ siehe Abschnitt 4.

### 2.1 EU AI Act (alle Funktionen Komponente KI-Paket, frühestens R2)

| Nr. | Story/ADR | Funktion | Priorität, Release | Unsere Einschätzung [E] | Prüffrage [?] |
|---|---|---|---|---|---|
| RP-01 | US-E26-001, ADR-0006 | Separates KI-Paket, ab Werk aus | Must, R2 | minimales Risiko, Governance ohne KI-Ausgabe | Ist ein Paket, das nur Konfiguration und Sperren liefert, selbst ein KI-System im Sinne von Art. 3 Nr. 1? |
| RP-02 | US-E26-002 | Feingranulare Aktivierung | Must, R2 | minimales Risiko, Governance | wie RP-01 |
| RP-03 | US-E26-003 | Provider-Wahl mit EU-Voreinstellung, Drittland-Warnung | Must, R2 | minimales Risiko; Rolle Betreiber (Art. 26) oder Anbieter offen | Siehe Block A.4 (Rollen). Reicht eine protokollierte Bestätigung des Admins bei Drittland-Providern (Art. 44 ff. DSGVO)? |
| RP-04 | US-E26-004 | Datenminimierung, kein Training, AVV-Bestätigung vor Aktivierung | Must, R2 | minimales Risiko, Schutzmaßnahme; DSGVO Art. 5, 25, 28 | Genügt die Bestätigung „AV-Vertrag vorhanden“ im Provider-Datensatz, oder muss der AVV hinterlegt werden? |
| RP-05 | US-E26-005 | Audit-Log jeder KI-Nutzung | Must, R2 | minimales Risiko; unterstützt Art. 26; im Unternehmen Abstimmung mit Betriebsrat (§ 87 Abs. 1 Nr. 6 BetrVG, vorläufig) | Ist das Log eine technische Einrichtung zur Leistungs- und Verhaltenskontrolle, obwohl der Zweck auf Governance, Sicherheit und Abrechnung beschränkt ist? Welche Aufbewahrungsfrist ist zulässig? |
| RP-06 | US-E26-006 | Kosten- und Nutzungslimits | Must, R2 | minimales Risiko | keine eigene Frage, nur Bestätigung |
| RP-07 | US-E26-007, ADR-0005 | Kennzeichnung KI-generierter Inhalte | Must, R2 | Umsetzung Art. 50 | Reicht das Metadatum plus sichtbare Kennzeichnung für Art. 50 Abs. 2 (maschinenlesbar) und Abs. 4? Wer ist bei Lehrinhalten Anbieter, wer Betreiber? |
| RP-08 | US-E26-008 | Menschliche Freigabe bei Personenauswirkung | Must, R2 | Grundlage dafür, dass E27-Funktionen „vorbereitend“ nach Art. 6 Abs. 3 bleiben | Trägt die Freigabepflicht die Ausnahme nach Art. 6 Abs. 3 für US-E27-008? |
| RP-09 | US-E26-009 | Rückstandsfreie Deinstallation | Must, R2 | minimales Risiko | keine eigene Frage |
| RP-10 | US-E26-010 | DSFA-Vorlage und Baustein Verarbeitungsverzeichnis | Should, R2 | Governance; DSGVO Art. 30, 35; „Texte der Vorlage juristisch prüfen“ | Inhalt und Haftung für die Vorlagentexte; Ist eine DSFA je KI-Funktion bei Kunden in der Regel erforderlich? |
| RP-11 | US-E26-011 | Nutzerbezogener Hinweis und Verzicht | Should, R2 | Art. 50 Abs. 1 | Reicht die Richtlinienbestätigung des Moodle-Kerns als Information nach Art. 50 Abs. 1 und Art. 13 DSGVO? Information Dritter, deren Inhalte verarbeitet werden (US-E27-007/AK3, US-E27-008/AK5)? |
| RP-12 | US-E26-012 | Nachweis KI-Kompetenz | Could, R3 | unterstützt Art. 4 | Welche Pflicht ergibt sich aus Art. 4 nach dem Omnibus für Kunden und für Learnteq? Hat der Nachweis noch Verkaufswert? |
| RP-13 | US-E27-001 | Entwurf Kursgliederung | Should, R2 | Art. 50 (KI-generierte Inhalte), sonst minimales Risiko | Bestätigung |
| RP-14 | US-E27-002 | Entwurf Quizfragen | Should, R2 | Art. 50, minimales Risiko, da Fragenerstellung keine Bewertung von Lernergebnissen | Fällt Fragenerstellung für spätere Prüfungen unter Anhang III Nr. 3 lit. b? |
| RP-15 | US-E27-003 | Vorschlag Alternativtexte | Should, R2 | minimales Risiko | Bestätigung |
| RP-16 | US-E27-004 | Leichte Sprache, Vereinfachung | Could, R3 | Art. 50; Ergebnis nur Entwurf | Bestätigung |
| RP-17 | US-E27-005 | Zusammenfassung für Lernende | Could, R2 | Art. 50, minimales Risiko | Bestätigung |
| RP-18 | US-E27-006 | Kursbezogener Lernbegleiter (Chat) | Could, R3 | Art. 50 Abs. 1 (Interaktion mit KI) | Wird ein Lernbegleiter zum Hochrisikosystem, wenn er Lernenden Empfehlungen zum weiteren Lernen gibt (Anhang III Nr. 3 lit. b oder c)? Grenze zu US-E27-012? |
| RP-19 | US-E27-007 | Zusammenfassung von Forendiskussionen für Lehrende | Could, R3 | minimales Risiko, keine Bewertung von Personen | Entsteht durch Zusammenfassung namentlicher Beiträge eine Bewertung oder Profilbildung? Information der Forenmitglieder? |
| RP-20 | US-E27-008 | Feedback-Entwurf für Lehrende | Could, R3 | **Grenzfall** Anhang III Nr. 3 lit. b; geplant als vorbereitende Aufgabe nach Art. 6 Abs. 3 ohne Einfluss auf die Note; Payload ohne frühere Abgaben derselben Person; bei Einstufung Hochrisiko wird die Story Won't | **Kernfrage:** Greift Art. 6 Abs. 3 (vorbereitende Aufgabe, kein Profiling)? Welche Dokumentation nach Art. 6 Abs. 4 ist nötig? |
| RP-21 | US-E27-009 (Won't) | Automatische Benotung | Won't | Hochrisiko Anhang III Nr. 3 lit. b | Bestätigung, dass Won't richtig ist |
| RP-22 | US-E27-010 (Won't) | KI-Prüfungsaufsicht | Won't | Hochrisiko Anhang III Nr. 3 lit. d; bei Biometrie Nähe zu verbotenen Praktiken | Bestätigung |
| RP-23 | US-E27-011 (Won't) | Emotions- und Aufmerksamkeitserkennung | Won't | verboten nach Art. 5 Abs. 1 lit. f (biometrisch, Bildung und Arbeitsplatz); textbasiert nicht verboten, aber wegen Art. 22 DSGVO und § 87 BetrVG nicht umgesetzt | Bestätigung der Abgrenzung biometrisch und textbasiert |
| RP-24 | US-E27-012 (Won't) | Automatische Zulassung, Einstufung, Lernpfadsteuerung | Won't | Hochrisiko Anhang III Nr. 3 lit. a, b, c | Bestätigung; Wo endet „Empfehlung“ und beginnt „Steuerung“ (Abgrenzung zu RP-18)? |
| RP-25 | US-E27-013 (Won't) | Erkennung KI-generierter Abgaben | Won't | Nähe zu Anhang III Nr. 3 lit. d | Fällt reiner Textabgleich gegen Quellen über die Plagiarism API (US-E06-012) aus dem Anwendungsbereich? |
| RP-26 | US-E27-014 | Übersetzungsentwurf für Kursinhalte | Should, R3 | Art. 50, sonst minimales Risiko | Bestätigung |
| RP-27 | US-E27-015 | Nur lesender Hilfeassistent für Admins | Could, R3 | Art. 50 Abs. 1, sonst minimales Risiko | Bestätigung |
| RP-28 | US-E10-011, ADR-0008 | Prognosemodelle der Moodle-Lernanalytics ab Werk aus | Must, MVP | möglicher Hochrisikofall Anhang III Nr. 3 lit. b; Profiling nach Art. 22 DSGVO; § 87 Abs. 1 Nr. 6 BetrVG; Freischaltung nur nach Freigabe (R-KI-08) | Ist das Kernmodell „Students at risk of dropping out“ ein KI-System nach Art. 3 Nr. 1? Wer wäre bei Freischaltung durch den Kunden Anbieter? |
| RP-65 | US-E26-007/AK1, ADR-0005, OP-5.K05 | Wortlaut der sichtbaren Kennzeichnung | Must, R2 | Der neutrale Kernwert des Herkunftsfelds lautet „Maschinell erstellt“, weil der Kern ohne KI-Paket keinen KI-Bezug enthalten darf (ADR-0005); US-E26-007/AK1 verlangt „Mit KI erstellt“. Wir halten „Maschinell erstellt“ plus Verfahrensangabe des KI-Pakets (z. B. „KI-System, Modell [Name]“) für ausreichend [E] | Genügt „Maschinell erstellt“ mit Verfahrensangabe den Anforderungen aus Art. 50 Abs. 2 und 4 EU AI Act, oder muss der sichtbare Text ausdrücklich „KI“ nennen? Siehe Block A.3 Frage 4 |

### 2.2 DSGVO, BetrVG und Mitbestimmung

| Nr. | Story/ADR | Thema | Priorität, Release | Unsere Einschätzung [E] | Prüffrage [?] |
|---|---|---|---|---|---|
| RP-29 | US-E19-015, ADR-0007, ADR-0013 | Personenbezogene Auswertungen erst nach dokumentierter Freigabe | Must, MVP | § 87 Abs. 1 Nr. 6 BetrVG, Art. 5, 13, 88 DSGVO, vorläufig; in Schulen und Hochschulen Grundlage „Landesrecht oder Satzung“ | Welche Pflichtfelder braucht der Freigabedatensatz (Art der Grundlage, Datum, Dokumentverweis, sichtbare Felder)? Reicht eine Selbsterklärung des Kunden-Admins? |
| RP-30 | US-E10-003 | Team-Sicht für Führungskräfte (nur Abschlussstatus und Fristen) | Must, MVP | Datenminimierung Art. 5 Abs. 1 lit. c; Inhalt mit Betriebsrat abstimmbar (vorläufig) | Ist die Team-Sicht mitbestimmungspflichtig, obwohl sie keine Noten, Versuche oder Zugriffszeiten zeigt? |
| RP-31 | US-E11-005, US-E11-006 | Eskalation an Führungskraft, Team-Compliance-Matrix | Must, MVP | Aktivierung nur nach RP-29 | wie RP-30; zusätzlich: Ist die Eskalation an das Bildungsmanagement nach 14 Tagen zulässig? |
| RP-32 | US-E10-013 | Transparenz über sichtbare Lerndaten | Should, MVP | Art. 13 DSGVO; Grundlage für Betriebsvereinbarungen | Erfüllt die Profilanzeige Informationspflichten oder ist zusätzlich ein Text in der Datenschutzerklärung nötig? |
| RP-33 | US-E08-007 | Freiwillige pseudonyme Rangliste | Could, R3 | im Unternehmen Mitbestimmung beachten; Aktivierung nach RP-29 | Ändert Opt-in plus Pseudonym die Mitbestimmungspflicht? |
| RP-34 | US-E10-010 (Won't) | Verhaltensmonitoring durch Vorgesetzte | Won't | mitbestimmungspflichtig, widerspricht Art. 5; vorläufig | Bestätigung |
| RP-35 | US-E07-011 (Won't) | Automatische Leistungsrangfolge für Personalentscheidungen | Won't | § 87 Abs. 1 Nr. 6 BetrVG, Art. 22 DSGVO | Bestätigung |
| RP-36 | US-E09-011 (Won't) | Online-Status, Lesebestätigungen für alle | Won't | Art. 5 DSGVO, Mitbestimmung | Bestätigung; Hinweis: Der Moodle-Kern hat eigene Messaging-Funktionen, siehe Block C |
| RP-37 | US-E06-014 | Nachteilsausgleich ohne Speicherung der Begründung | Should, R2 | Gesundheitsdaten Art. 9 DSGVO | Ist schon die Tatsache eines Nachteilsausgleichs ein Gesundheitsdatum? |
| RP-38 | US-E01-004 | Einwilligungen bei Selbstregistrierung ohne vorab angehakte Felder | Must, MVP | Art. 7 DSGVO | Welche Einwilligungen sind überhaupt nötig, welche Verarbeitungen stützen sich auf Vertrag? |
| RP-39 | US-E28-004 | Feldfilter in Schnittstellen | Must, MVP | Art. 25 DSGVO | Bestätigung |
| RP-40 | US-E28-007 | xAPI an LRS, AVV- und Standortbestätigung, Drittland-Warnung | Should, MVP | Art. 44 ff. DSGVO | Reicht die protokollierte Bestätigung? Wer ist Verantwortlicher für den LRS-Export? |
| RP-41 | US-E04-007 | Push-Benachrichtigungen mit dokumentiertem Datenfluss | Should, R2 | AVV-Unterlagen verlinkt | **[F]** Der Kern verwendet als Standard-Push-Server `https://messages.moodle.net` (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfad public/message/output/airnotifier/classes/manager.php, Konstante AIRNOTIFIER_PUBLICURL; gleich in MOODLE_500_STABLE, Pfad message/output/airnotifier/classes/manager.php; Abruf 2026-11-14). [?] Ist Moodle Pty Ltd dafür Auftragsverarbeiter, und liegt ein Drittlandtransfer vor? |
| RP-42 | US-E06-012 (Won't), US-E16-011 (Won't) | Plagiatsprüfung außerhalb der EU, Social Login großer US-Plattformen | Won't | Drittlandtransfer, Souveränität | Bestätigung; Haftung, wenn Kunden diese Dienste selbst konfigurieren |
| RP-43 | US-E08-011 (Won't) | Manipulative Engagement-Mechaniken | Won't | Art. 25 DSA, UWG, DSGVO by design, Schutz Minderjähriger | Gilt Art. 25 DSA überhaupt für ein LMS (Online-Plattform im Sinne des DSA)? |
| RP-66 | US-E26-003, US-E26-004, ADR-0017, OP-5.FP02 | Pseudonymwert der Kern-KI-Provider | Must, R2 | **[F]** Die KI-Provider des Moodle-Kerns senden je Nutzer und Site einen stabilen SHA-256-Pseudonymwert an den Modellanbieter (`provider::generate_userid()`, als `user` bzw. `metadata.user_id`); der Gateway-Provider des KI-Pakets (`aiprovider_ltqaigateway`) sendet keinen. Personenbezogenes Datum (pseudonym), Übermittlung an Drittland je nach Anbieter [E] | Siehe Block B.8: Drittlandbewertung, Eintrag im Verarbeitungsverzeichnis, Information der Betroffenen |

### 2.3 Löschfristen, Audit-Logs, Auftragsverarbeitung

| Nr. | Story | Thema | Priorität, Release | Unsere Einschätzung [E] | Prüffrage [?] |
|---|---|---|---|---|---|
| RP-44 | US-E19-009 | AVV und TOM im Kundenportal, elektronischer Abschluss; ohne AVV keine Instanz mit Echtdaten | Must, MVP | AVV-Text und Unterauftragsverarbeiter-Strategie sind Auftraggeber-Entscheidung | Siehe Block B.2 |
| RP-45 | US-E21-001/AK4 | AGB, AVV, Datenschutzhinweise versioniert akzeptiert | Must, MVP | Klick-Annahme genügt | Wirksamkeit des AVV per Klick (Art. 28 Abs. 9 DSGVO, elektronisches Format)? |
| RP-46 | US-E19-017 | Öffentliche Unterauftragsverarbeiterliste, 30 Tage Vorlauf bei Änderungen | Should, MVP | 30 Tage [A] | Ist die Frist angemessen; Widerspruchsrecht des Kunden? |
| RP-47 | US-E20-008 | Löschung nach Vertragsende, Backups nach 35 Tagen | Must, MVP | 35 Tage Backup-Aufbewahrung [A] | Zulässigkeit der verzögerten Löschung in Backups; Nachweisform |
| RP-48 | US-E25-008 | Aufbewahrung Protokolle: Standardlog 365 Tage, Audit-Protokoll 3 Jahre | Should, MVP | Werte als Voreinstellung [A] | Rechtfertigung der Fristen; Unterschied Kunde (Verantwortlicher) und Learnteq (Betreiber) |
| RP-49 | US-E19-010 | Unveränderliches Sicherheits-Audit-Log, 3 Jahre | Should, MVP | Fristregel aus RP-48 | Darf ein Kunde die Löschung personenbezogener Einträge nicht verlangen können (Art. 17 Abs. 3)? |
| RP-50 | US-E23-008 | Plattformlogs: IP nach 7 Tagen gekürzt, Löschung nach 30 Tagen | Should, MVP | Werte als Voreinstellung [A] | Bestätigung; Rechtsgrundlage für Learnteq als Betreiber (eigene Zwecke oder Auftrag?) |
| RP-51 | US-E09-002 | BigBlueButton-Aufzeichnungen mit Aufbewahrungsfrist | Must, MVP | Frist konfigurierbar | Einwilligung der Aufgezeichneten, Mitbestimmung bei Aufzeichnung von Beschäftigten |
| RP-52 | US-E13-007 | Builder-Revisionen (50 je Seite, 90 Tage) | Must, MVP | keine Personendaten außer Autor [A] | Bestätigung |
| RP-53 | US-E19-006, US-E19-007 | Privacy Provider je Plugin; keine externen CDNs, Fonts, Tracker | Must, MVP | nur im Provider deklarierte gesetzliche Aufbewahrung bleibt | Welche gesetzlichen Aufbewahrungen sind typisch (z. B. Prüfungsunterlagen, Zertifikate)? |
| RP-67 | US-E29-007/AK1, OP-5.QA-03 | Synthetischer statt anonymisierter Referenzdatensatz für Upgrade-Tests | Must, MVP | Synthetische Daten ohne Bezug zu realen Personen sind keine personenbezogenen Daten; ein aus Kundendaten anonymisierter Datensatz wäre eine Verarbeitung mit eigener Rechtsgrundlage [E] | Siehe Block B.9: Bestätigung, dass synthetische Testdaten in CI und Staging keine DSGVO-Pflichten auslösen |

### 2.4 Schulrecht, Jugendschutz, Barrierefreiheit, Marke, Lizenzen, Rechnung

| Nr. | Story/ADR | Thema | Priorität, Release | Unsere Einschätzung [E] | Prüffrage [?] |
|---|---|---|---|---|---|
| RP-54 | US-E16-012 | Altersgrenze digitale Einwilligung (DE 16, AT 14, änderbar); kein Geburtsdatum gespeichert | Must, MVP | Art. 8 DSGVO | Siehe Block D |
| RP-55 | US-E19-016, ADR-0013 | Jugendschutz-Preset (Direktnachrichten nur im Kurs, keine öffentliche Badge-Freigabe, keine Rangliste, minimale Profile, Meldefunktion) | Should, MVP | Schutzmaßnahme ohne konkrete Rechtsnorm | Siehe Block D |
| RP-56 | US-E18-005, US-E25-005, US-E18-001, US-E18-010, US-E18-012 | Barrierefreiheitserklärung nach BITV 2.0 und BFSG, Nachweise je Release | Must bzw. Should, MVP; US-E18-012 R2 | Kunden sollen BFSG und Landesrecht ohne Zusatzaufwand erfüllen | Siehe Block E |
| RP-57 | US-E15-013, US-E24-003/AK4, US-E24-006/AK3, US-E04-010 (Won't), OP-1.07 | Kein „Moodle“ in Produkt-, Paket-, Instanz- und Subdomainnamen; freigegebene beschreibende Formulierungen | Must, MVP | AK3 verlangt eine rechtlich geprüfte Formulierungsliste | Siehe Block F |
| RP-58 | US-E15-012 (Won't), US-E15-007/AK2 | Lizenz- und Urheberhinweise bleiben; Partner-Branding ohne Learnteq-Hinweise außer rechtlich nötigen | Won't bzw. Should, R2 | Entfernen verletzt GPLv3 | Siehe Block G |
| RP-59 | US-E29-001, US-E29-002, US-E29-003, ADR-0010 | REUSE, SBOM, Lizenz-Allowlist, THIRD-PARTY-NOTICES | Must, MVP | Allowlist „GPLv3-kompatibel“ | Siehe Block G |
| RP-60 | US-E15-002, ADR-0014 | Schriften lokal mit Lizenzangabe (SIL OFL 1.1) | Must, MVP | OFL als separate Fonts GPL-kompatibel (Phase-2-Backlog) | Siehe Block G |
| RP-61 | Phase 2, Entscheidungsmatrix, `block_ungraded_assignments` | Lizenzdatei AGPLv3, PHP-Köpfe GPL | Entscheidung D | „AGPLv3 mit GPLv3 kombinierbar, aber Netzwerk-Offenlegungspflichten für SaaS (Rechtsprüfung nötig)“ | Siehe Block G |
| RP-62 | US-E22-006 | E-Rechnung XRechnung (Leitweg-ID) und ZUGFeRD (EN 16931) | Should, MVP | technische Pflicht für B2G und ab 2027/2028 B2B | Siehe Block H |
| RP-63 | US-E21-010 (Won't), US-E24-011 (Won't) | On-Premise-Lizenzbestellung, mehrstufige Reseller | Won't | Haftungs-, AVV- und Abrechnungsketten | Bestätigung; Vertragsmuster für Partner |
| RP-64 | ADR-0001 | Lizenz der Dokumentation CC BY-SA 4.0 (vorläufig) | angenommen | final in ADR zur Open-Source-Strategie | Verträglichkeit mit Zitaten aus GPL-Code und mit Markenhinweisen |

## 3. Themenblöcke mit Prüffragen

### Block A: EU AI Act

**A.1 Einstufung je KI-Funktion.** Bitte die Einstufungen RP-01 bis RP-28 sowie RP-65 bestätigen oder korrigieren. Kategorien: verboten (Art. 5), Hochrisiko (Art. 6 mit Anhang III Nr. 3 allgemeine und berufliche Bildung), Transparenzpflicht (Art. 50), minimales Risiko.

**A.2 Anhang III Nr. 3 und Art. 6 Abs. 3.**
1. Trägt die Ausnahme nach Art. 6 Abs. 3 für den Feedback-Entwurf (RP-20), wenn Payload und Oberfläche wie in US-E27-008 beschrieben sind (keine Note, keine früheren Abgaben, Freigabe durch Lehrende)?
2. Welche Dokumentation verlangt die Ausnahme (Art. 6 Abs. 4, Registrierung)? Gilt sie für Learnteq oder für den Kunden?
3. Wo liegt die Grenze zwischen Lernbegleiter (RP-18) und Lernpfadsteuerung (RP-24)?
4. Ab wann gelten die Hochrisikopflichten für unsere Funktionen tatsächlich (laut Sekundärquellen 2. Dezember 2027, Abschnitt 1.4)? Hat das Auswirkungen auf den Zeitplan R2/R3?

**A.3 Art. 4 und Art. 50.**
1. Welche Pflicht aus Art. 4 bleibt nach dem Omnibus für Kunden (Betreiber) und für Learnteq? Ist US-E26-012 dann noch sinnvoll?
2. Genügen die Kennzeichnung (US-E26-007, ADR-0005), der Nutzerhinweis (US-E26-011) und die Richtlinienbestätigung des Moodle-Kerns für Art. 50 Abs. 1, 2 und 4?
3. Verliert ein Inhalt die Kennzeichnungspflicht, wenn eine Lehrkraft den Entwurf redaktionell überarbeitet und freigibt?
4. **Wortlaut der Kennzeichnung (RP-65, OP-5.K05):** Das neutrale Herkunftsfeld des Kerns zeigt „Maschinell erstellt“ (Werte `machine` und `machine_edited`), ergänzt um die Verfahrensangabe, die das KI-Paket setzt. US-E26-007/AK1 sieht den Wortlaut „Mit KI erstellt“ vor. Erfüllt „Maschinell erstellt“ mit Verfahrensangabe die Transparenzpflichten nach Art. 50 EU AI Act (insbesondere Abs. 2 und 4), oder ist „Mit KI erstellt“ bzw. ein anderer Wortlaut mit ausdrücklichem KI-Bezug nötig? Bis zur Antwort bleibt US-E26-007 unverändert.

**A.4 Rolle Anbieter oder Betreiber (Kernfrage).**
Konstellationen, die wir unterscheiden müssen [A]:
- (a) Kunde wählt einen eigenen Provider, Learnteq liefert nur das Paket (Open Source, GPL).
- (b) Learnteq betreibt ein Open-Weight-Modell in der eigenen Cloud und bietet es als Add-on an (R-KI-11, Phase-2-Matrix „Learnteq-Provider“).
- (c) Partner bietet das Add-on unter eigener Marke an (E24).
- (d) Kunde schaltet Prognosemodelle des Moodle-Kerns frei (RP-28).

Fragen: Wer ist in (a) bis (d) Anbieter, Betreiber, Händler oder Einführer? Wird Learnteq durch das Anbringen der eigenen bzw. der Partnermarke an einem fremden Modell oder System zum Anbieter (Art. 25)? Welche Rolle hat Moodle Pty Ltd für die KI-Funktionen des Kerns? Welche Ausnahme gilt für frei lizenzierte Open-Source-Komponenten?

### Block B: DSGVO

**B.1 Rollen.** Bitte für jede Verarbeitung die Rolle bestätigen [A]:

| Verarbeitung | Kunde | Learnteq | Partner | Weitere |
|---|---|---|---|---|
| Lerndaten in der Instanz | Verantwortlicher | Auftragsverarbeiter | Auftragsverarbeiter oder Unterauftragsverarbeiter? | Hosting-Anbieter als Unterauftragsverarbeiter (OP-4.05) |
| Bestellung, Vertrag, Rechnung, Kundenportal | Betroffener bzw. Vertragspartner | Verantwortlicher | bei Partnervertrieb? | Zahlungsdienstleister |
| Plattformlogs, Monitoring, Sicherheit (US-E23-008) | ? | Verantwortlicher oder Auftragsverarbeiter? | ? | |
| KI-Provider (US-E26-003) | Verantwortlicher | Auftragsverarbeiter, wenn Learnteq-Provider | ? | externer Provider |
| Push über messages.moodle.net (RP-41) | Verantwortlicher | ? | ? | Moodle Pty Ltd |

**B.2 AVV.** Anforderungen an den elektronischen Abschluss (US-E19-009, RP-45), an die Unterauftragsverarbeiterliste (US-E19-017), an Weisungen und Kontrollrechte; Kette Kunde, Partner, Learnteq, Hosting (RP-63). Liefert die Kanzlei einen Muster-AVV mit TOM-Anlage?

**B.3 Drittland.** Plattform nur DE/EU (R-DS-03). Prüfung nötig für: Kunden-konfigurierte KI-Provider und LRS außerhalb der EU (RP-03, RP-40), Push-Server (RP-41), Social Login und Plagiatsdienste, wenn Kunden sie selbst konfigurieren (RP-42), Hosting in CH (OP-4.05 nennt „ggf. CH“). Reichen protokollierte Warnhinweise, um die Verantwortung beim Kunden zu belassen? Zum Pseudonymwert der Kern-KI-Provider siehe B.8.

**B.4 Löschfristen und Audit-Logs.** Bitte die Voreinstellungen RP-47 bis RP-52 bewerten. Zusätzlich [F]: Im Moodle-Kern liegt für das AI Subsystem in Zweig MOODLE_503_STABLE unter public/ai/classes/task nur die Aufgabe backfill_action_courseid.php, in MOODLE_500_STABLE gibt es unter ai/classes kein task-Verzeichnis (github.com/moodle/moodle, Abruf 2026-11-14). Eine zeitgesteuerte Löschung der KI-Aktionsdaten des Kerns haben wir dort nicht gefunden; der Kern bietet einen Privacy Provider (ai/classes/privacy/provider.php bzw. public/ai/classes/privacy/provider.php). [?] Muss das KI-Paket eine eigene Fristlöschung für diese Daten mitbringen?

**B.5 DSFA.** Ist für Team-Sicht, Eskalation (RP-30, RP-31), Prognosemodelle (RP-28) und KI-Funktionen typischerweise eine DSFA nach Art. 35 nötig? Wer erstellt sie, und wie weit darf die Vorlage (US-E26-010) vorformulieren?

**B.6 Beschäftigtendaten.** Bedeutung von Art. 88 DSGVO und § 26 BDSG für Pflichtschulungen und Team-Sicht (in US-E19-015 nur Art. 88 genannt; § 26 BDSG ist unsere Annahme und zu prüfen).

**B.7 TDDDG.** Nach § 25 TDDDG (Abschnitt 1.4) [?]: Sind Sitzungs-Cookies des Moodle-Kerns und lokal gespeicherte Einstellungen (Darstellungsmenü, Light/Dark) unbedingt erforderlich? Braucht eine Instanz im Preset „souverän“ (US-E19-007) überhaupt ein Einwilligungsbanner? Weitere Normen des TDDDG (etwa zu Minderjährigen) sind in unserer Recherche nicht belegt und werden nur geprüft, wenn die Kanzlei sie für einschlägig hält.

**B.8 Pseudonymwert der Kern-KI-Provider (RP-66, OP-5.FP02).** [F] Die KI-Provider des Moodle-Kerns (u. a. openai, ollama, anthropic) übergeben dem Modell-Endpunkt je Nutzer und Site einen stabilen SHA-256-Pseudonymwert aus Site-Kennung und Nutzer-ID (`provider::generate_userid()`), bei openai und ollama als `user`, bei anthropic als `metadata.user_id` (github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade public/ai/classes/provider.php, public/ai/provider/openai/classes/abstract_processor.php; Abruf 2026-11-14). Der Gateway-Provider des KI-Pakets (`aiprovider_ltqaigateway`, ADR-0017) überträgt keine Nutzerkennung und ist Voreinstellung. [?]
1. Ist der Pseudonymwert beim Modellanbieter ein personenbezogenes Datum, obwohl der Anbieter ihn ohne die Site nicht auflösen kann (Wiederholbarkeit über alle Anfragen derselben Person)?
2. Drittlandbewertung: Welche Anforderungen gelten, wenn ein Kunde einen Kern-Provider mit Sitz oder Verarbeitung außerhalb der EU wählt (Art. 44 ff. DSGVO, Transfer Impact Assessment)? Reicht der protokollierte Hinweis bei der Freischaltung?
3. Verarbeitungsverzeichnis (Art. 30 DSGVO): Wie ist der Pseudonymwert im Baustein Verarbeitungsverzeichnis und in der DSFA-Vorlage (US-E26-010) zu beschreiben, und wer trägt den Eintrag (Kunde, Learnteq als Auftragsverarbeiter)?
4. Müssen Betroffene nach Art. 13 DSGVO gesondert darüber informiert werden, dass ein Kern-Provider einen Pseudonymwert überträgt?

**B.9 Referenzdatensatz für Upgrade-Tests (RP-67, OP-5.QA-03).** US-E29-007/AK1 verwendet einen synthetischen Referenzdatensatz mit 1.000 Nutzern und 100 Kursen. Ursprünglich war ein „anonymisierter Referenzdatensatz“ vorgesehen. [?] Bestätigung, dass rein synthetische Testdaten keine personenbezogenen Daten sind, und dass die Herstellung eines anonymisierten Datensatzes aus Kundendaten eine eigene Verarbeitung mit Rechtsgrundlage (Art. 6 DSGVO) und Zweckänderungsprüfung (Art. 6 Abs. 4) wäre.

### Block C: BetrVG und Personalvertretungsrecht

1. Sind Team-Sicht, Eskalation, Team-Matrix, Rangliste, KI-Audit-Log und die Protokolle des Moodle-Kerns (Standardlog, Aktivitätsberichte, Abschlussverfolgung) technische Einrichtungen nach § 87 Abs. 1 Nr. 6 BetrVG? Reicht dafür die objektive Eignung zur Überwachung?
2. Reicht das Freigabemodell aus ADR-0007 und US-E19-015 (Modul ab Werk aus, Aktivierung nur mit Freigabedatensatz), um Kunden vor Verstößen zu schützen? Welche Pflichtangaben gehören in den Datensatz?
3. Wie wirken §§ 80 Abs. 3 Satz 2, 90 Abs. 1 Nr. 3 und 95 Abs. 2a BetrVG (Abschnitt 1.4) auf die Einführung des KI-Pakets beim Kunden? Können wir eine Muster-Betriebsvereinbarung oder eine Checkliste für Kunden bereitstellen, ohne Rechtsberatung zu leisten?
4. Welche Normen des BPersVG und der Landespersonalvertretungsgesetze sind für Behörden und öffentliche Hochschulen einschlägig? (In unserer Recherche nicht belegt.)
5. Gilt für Schulen und Hochschulen „Landesrecht oder Satzung“ als Grundlage, wie in US-E19-015 angenommen? Gibt es Länder, in denen Lernplattformen landesrechtlich genehmigt oder zertifiziert werden müssen?
6. Moodle-Kernfunktionen wie Online-Anzeige und Lesebestätigungen im Messaging: Müssen sie im Unternehmens-Preset abgeschaltet werden, damit RP-36 konsistent ist?

### Block D: Schulrecht und Jugendschutz

1. Art. 8 DSGVO gilt nur für Einwilligungen bei Diensten der Informationsgesellschaft, die einem Kind direkt angeboten werden (Abschnitt 1.4). Ist Art. 8 für Schulen überhaupt einschlägig, wenn die Verarbeitung auf einer gesetzlichen Aufgabe nach Landesschulrecht beruht? Ist die Selbstregistrierung mit Altersprüfung (US-E16-012) dann der richtige Weg oder nur für Jugendbildungsträger und freie Anbieter?
2. Ist die Voreinstellung DE 16 und AT 14 Jahre korrekt (laut Sekundärquellen ja, Q12, Q13)? Welche Grenzen gelten für weitere Zielmärkte (CH, andere EU-Staaten)?
3. Genügt eine Selbstauskunft zum Alter ohne Speicherung des Geburtsdatums (US-E16-012/AK4)? Welche „angemessenen Anstrengungen“ zur Prüfung der elterlichen Zustimmung (Art. 8 Abs. 2) sind zu erwarten?
4. Jugendschutz-Preset (RP-55): Gibt es Pflichten aus JuSchG, JMStV oder Landesschulrecht, die über das Preset hinaus erfüllt werden müssen (z. B. Meldewege, Altersbewertung von Inhalten)? Ist die Meldefunktion (AK5) rechtlich geboten oder nur empfohlen?
5. Gibt es in Ländern Zulassungs- oder Whitelist-Verfahren für digitale Lernplattformen an Schulen, die vor dem Vertrieb an Schulen erfüllt sein müssen?

### Block E: BFSG und BITV

1. Fällt [PRODUKTNAME] unter das BFSG? Die Sekundärquellen sprechen von Dienstleistungen gegenüber Verbrauchern; E-Learning-Plattformen sind dort nicht ausdrücklich genannt (Q8, Q9). Konstellationen: (a) B2B-SaaS an Unternehmen, (b) Kunde verkauft Kurse an Verbraucher über die Plattform (Shop, Bezahlung), (c) Self-Service-Bestellung durch Verbraucher.
2. Gilt die Kleinstunternehmen-Ausnahme für Learnteq selbst, für Kunden oder für Partner? Welche Pflichten bleiben dennoch (z. B. weil Kunden die Pflicht vertraglich weitergeben)?
3. Für öffentliche Stellen gilt BITV 2.0 bzw. Landesrecht. Welche Anforderungen an die Erklärung zur Barrierefreiheit (US-E18-005) und an Feedback- und Durchsetzungsverfahren muss die generierte Erklärung abdecken?
4. Darf die Erklärung Kernseiten von Moodle einschließen, deren Barrierefreiheit wir nicht beeinflussen (Clean Core)? Wie sind „begründete Ausnahmen“ (US-E18-001/AK4) zu formulieren?
5. Übergangsregeln für bestehende Dienstleistungsverträge (laut IHK-Merkblättern Übergang bis 2030 für bestimmte Fälle): Gilt das für Bestandskunden migrierter Moodle-Instanzen (E20)?

### Block F: Markenrecht

**[F] TRADEMARK.txt im Kern:** github.com/moodle/moodle, Zweige MOODLE_500_STABLE, MOODLE_503_STABLE und main, Pfad TRADEMARK.txt, inhaltlich identisch (Abruf 2026-11-14). Kernaussagen:
- Die Marke „Moodle“ gehört Moodle Pty Ltd oder verbundenen Unternehmen; die GNU GPL enthält kein Recht zur Nutzung der Marken.
- Ohne Erlaubnis zulässig: Bezeichnung als „Moodle™ software“ oder „Moodle™ project“, Beschreibung der eigenen Implementierung, Beschreibung von Software, die mit Moodle integriert.
- Ohne schriftliche Erlaubnis untersagt: Nutzung von „Moodle“ oder Logos für kommerzielle Zwecke, im Software- und App-Namen, im Firmennamen, im Domainnamen, in Werbe-Keywords, sowie zur Beschreibung von Dienstleistungen (Hosting, Schulung, Support, Beratung, Theme-Entwicklung u. a.), die den Eindruck einer Verbindung zu Moodle HQ erwecken; „usually only Moodle Partners have this permission“.
- Die Datei verweist auf ausführliche Trademark Guidelines unter moodle.com (PDF 2023). **Nicht abrufbar** aus der Arbeitsumgebung (Host gesperrt, 2026-11-14); die Kanzlei muss die aktuelle Fassung beschaffen.

Prüffragen:
1. Welche Formulierungen sind zulässig, um Kompatibilität und Herkunft wahrheitsgemäß zu nennen („basiert auf Moodle“, „kompatibel mit Moodle 5.0 bis 5.3“, Nennung in Changelogs und Lizenzhinweisen)? Bitte eine freigegebene Formulierungsliste für US-E15-013/AK3 liefern.
2. Wie verhält sich „Allowed: Describing your own implementation“ zum Verbot „services around Moodle such as hosting“? Ist eine Erwähnung in Vertriebsunterlagen, SEO und Ausschreibungen zulässig?
3. Ist die Verwendung von Moodle-Plugin-Typen und Komponentennamen (z. B. `theme_*`, `local_*`, Präfix „ltq“ nach ADR-0011) markenrechtlich unkritisch?
4. Partner dürfen ihre Marke zeigen (US-E15-007): Haftet Learnteq für markenverletzende Partner- oder Instanznamen trotz Filter (US-E24-003/AK4)?
5. Offizielle Moodle-App mit Branding (US-E04-003, Must, MVP; US-E04-010, Won't): Darf ein Nicht-Partner die gebrandete offizielle App in Vertrieb und Doku nennen, und welche Bedingungen setzt Moodle Pty Ltd dafür?
6. Vor Festlegung des Produktnamens (OP-1.07): Recherche auf Verwechslungsgefahr und Kollisionen mit eingetragenen Marken in DE, EU und CH.

### Block G: Open-Source-Lizenzen

1. **GPLv3 und SaaS:** Learnteq verteilt Theme und Plugins öffentlich (R-OS-08). Welche Pflichten entstehen beim SaaS-Betrieb ohne Weitergabe, und welche bei Self-Hosting-Paketen, Partnern und Exporten (US-E20-006)?
2. **Lizenzhinweise und White-Label:** Welche Hinweise müssen in Oberfläche, Quelltext und Dokumentation bleiben (US-E15-012/AK2, US-E15-007/AK2)? Ist eine Seite „Lizenzen“ in der Administration ausreichend? Welche Impressumspflichten hat ein Partner, der Learnteq nicht nennen will?
3. **Lizenz der SaaS-Schicht:** Der Auftraggeber hat am 2026-11-14 entschieden (ADR-0020, ADR-0021, OP-5.SD-07): Kunden- und Partner-Portal, Kontroll-API, Billing-Adapter und E-Rechnungsdienst bleiben intern; `ltq-operator`, Helm-Chart, Compose-Dateien und CRD-Schemata sind öffentlich unter Apache-2.0. Bedingung laut ADR-0021: kein veränderter AGPL-Code im Portal, unveränderte AGPL-Dienste nur als getrennte Dienste. Fragen: Trägt diese Trennung (insbesondere bei AGPL-Komponenten des Betriebs-Stacks wie Grafana, Loki, Scalelite), oder entstehen Offenlegungspflichten für das Portal? Verträglichkeit der eingebundenen Bibliotheken mit einem internen Portal; Folgen für Partner, die das Portal nutzen.
4. **AGPL-Plugins in der Suite:** Für `block_ungraded_assignments` widersprechen sich Lizenzdatei (AGPLv3) und PHP-Köpfe (GPL) (RP-61). Welche Lizenz gilt, und welche Pflichten löst ein AGPL-Plugin in einer GPL-Distribution im SaaS-Betrieb aus? Soll die Distributionsprüfung (US-E29-003/AK4) AGPL ausschließen?
5. **Schriften und Icons:** Noto Sans, Atkinson Hyperlegible, Lexend (SIL OFL 1.1); Kern-Icons Font Awesome Free 6.7.2; eigene Icons MIT oder ISC (ADR-0014). Sind OFL-Schriften in einem GPL-Theme mit separater Lizenzdatei korrekt eingebunden? Gilt die OFL-Bedingung zu „Reserved Font Names“ bei Subsetting oder Umbenennung?
6. **Lizenz-Allowlist:** Bitte die Liste GPLv3-kompatibler Lizenzen für die CI (US-E29-003) bestätigen (u. a. MIT, BSD-2/3-Clause, Apache-2.0, LGPL, MPL-2.0, ISC, OFL für Schriften) und Grenzfälle benennen (CC BY-SA für Grafiken, Bitstream-Vera-Lizenz, GrapesJS BSD-3-Clause nach ADR-0015).
7. **Dokumentationslizenz** CC BY-SA 4.0 (ADR-0001, vorläufig): Bestätigung.
8. **Beiträge an Drittprojekte** (ADR-0010, OP-2.03): Braucht Learnteq für Pull Requests an Maintainer ein Contributor-Agreement oder eine Freigabe der Rechte der Beschäftigten?

### Block H: E-Rechnung

1. Ab wann muss Learnteq E-Rechnungen ausstellen (Schwelle 800.000 Euro Vorjahresumsatz ab 2027, alle ab 2028 laut Q10, Q11)? Gilt das auch für Rechnungen von Partnern an deren Endkunden?
2. Für öffentliche Auftraggeber: Pflicht zu XRechnung mit Leitweg-ID je Bund und Land [A, nicht recherchiert]. Welche Länder verlangen welche Formate und Portale?
3. Sind ZUGFeRD-Profile unterhalb EN 16931 (z. B. Basic WL) als E-Rechnung zulässig? US-E22-006 sieht EN 16931 vor.
4. Aufbewahrung der Rechnungen im strukturierten Format (GoBD) und Verhältnis zur Löschung nach Vertragsende (US-E20-008).
5. Grenzüberschreitende Rechnungen an AT und CH (Reverse Charge, Formate): Bedarf vorhanden?

## 4. Priorisierung

„Blockiert MVP“ heißt: Ohne Antwort kann die betroffene MVP-Story nicht abgenommen oder die Instanz nicht für Echtdaten freigegeben werden.

| Prio | Block | Themen | Blockiert MVP | Begründung |
|---|---|---|---|---|
| 1 | B.1, B.2 | Rollen, Muster-AVV, TOM, Unterauftragsverarbeiter | **ja** | US-E19-009: ohne AVV keine Instanz mit Echtdaten; US-E21-001/AK4 |
| 1 | F | Markenrecht, Formulierungsliste, Produktname, App-Branding | **ja** | US-E15-013 und US-E04-003 (Must, MVP), US-E15-013/AK3 verlangt geprüfte Liste; OP-1.07 |
| 1 | G.1 bis G.3 | GPL-Pflichten im SaaS, Lizenzhinweise, Lizenz der SaaS-Schicht | **ja** | Release-Freigabe, US-E29-003 (Allowlist), Portal US-E21-001 im MVP |
| 1 | C.1, C.2 | Mitbestimmung, Freigabedatensatz nach ADR-0007 | **ja** | US-E19-015, US-E10-003, US-E11-005, US-E11-006 sind Must, MVP |
| 2 | B.4 | Löschfristen, Audit-Logs | **ja** (Voreinstellungen) | US-E20-008 Must, MVP; US-E25-008, US-E19-010, US-E23-008 Should, MVP |
| 2 | D.1 bis D.3 | Art. 8 DSGVO, Schulkontext | **ja** für die Starter-Site Schule | US-E16-012 Must, MVP |
| 2 | E | BFSG, BITV, Erklärung | **ja** | US-E18-005 Must, MVP (Erklärungstext) |
| 2 | G.4 bis G.6 | AGPL-Plugins, OFL, Allowlist | **ja** (für Suite-Freigabe) | ADR-0010, US-E15-002 |
| 3 | B.3, B.7 | Drittland, TDDDG | teilweise | Warnhinweise in US-E28-007 (Should, MVP); Cookie-Frage betrifft jede Instanz |
| 3 | B.9 | Synthetischer Referenzdatensatz | nein | US-E29-007 (Must, MVP) nutzt bereits synthetische Daten; nur Bestätigung |
| 3 | D.4, D.5 | Jugendschutz-Preset, Länderverfahren | nein (Should) | US-E19-016 Should, MVP; Vertrieb an Schulen kann warten |
| 3 | H | E-Rechnung | nein | US-E22-006 Should, MVP; Pflicht für Learnteq abhängig von Umsatz und Kundengruppe |
| 4 | A | EU AI Act (inkl. Rollen A.4, Wortlaut der Kennzeichnung A.3 Frage 4) | nein, aber vor R2 | KI nie im MVP und nicht in R1.5 (ADR-0003, ADR-0025); Ausnahme RP-28: nur Bestätigung, dass „ab Werk aus“ genügt; RP-65 vor Umsetzung von US-E26-007 |
| 4 | B.8 | Pseudonymwert der Kern-KI-Provider, Drittlandbewertung, Verarbeitungsverzeichnis | nein, aber vor R2 | betrifft die Freischaltung von Kern-Providern im KI-Paket (US-E26-003, ADR-0017) |
| 4 | B.5, B.6, C.3 bis C.6 | DSFA, Beschäftigtendaten, KI und Betriebsrat, Personalvertretung | nein, aber vor R2 bzw. vor Vertrieb an Behörden | betrifft KI-Paket und öffentliche Kunden |

## 5. Unterlagenliste für die Kanzlei

| Unterlage | Status | Ablage |
|---|---|---|
| Diese Fragenliste | vorhanden | `offene-punkte/op-1.04-rechtspruefung-briefing.md` |
| Vision und Schichtenmodell | vorhanden | `00-zusammenfassung.md` |
| Personas | vorhanden | `phase-1/01-personas.md` |
| Stories mit Akzeptanzkriterien (insbesondere E10, E11, E15, E16, E18, E19, E20, E21, E22, E24, E25 bis E29) | vorhanden | `phase-1/stories-*.md`, Index `phase-1/stories.csv` |
| ADR-0003 bis ADR-0008, ADR-0010, ADR-0013, ADR-0014, ADR-0017, ADR-0019 bis ADR-0022, ADR-0025 | vorhanden | `adr/` |
| Anforderungs-Checkliste R-OS, R-DS, R-KI | vorhanden | `anforderungen-checkliste.md` |
| Plugin-Entscheidungsmatrix mit Lizenzangaben | vorhanden | `phase-2/01-entscheidungsmatrix.md` |
| TRADEMARK.txt und COPYING.txt (GPLv3) des Moodle-Kerns | öffentlich | github.com/moodle/moodle, Zweig MOODLE_503_STABLE, Pfade TRADEMARK.txt und COPYING.txt |
| Moodle Trademark Guidelines (PDF) | **fehlt** | über moodle.com zu beschaffen (aus der Arbeitsumgebung gesperrt) |
| Entwurf AGB, AVV, TOM, Unterauftragsverarbeiterliste | **fehlt** | Auftraggeber (hängt an OP-4.05) |
| Hosting-Entscheidung und Rechenzentrumsnachweise | **fehlt** | OP-4.05, ADR-0019 (vorgeschlagen) |
| Datenflussdiagramm je Instanz (Moodle, BBB, Nextcloud, Collabora, Push, Mail, Monitoring, Backup) | **fehlt** | Phase 5, Architektur |
| Liste der Protokolle mit Feldern und Fristen (Moodle-Standardlog, Audit-Log, Plattformlogs, KI-Aktionen) | **fehlt** | Phase 5, aus US-E25-008, US-E19-010, US-E23-008, US-E26-005 zu erstellen |
| Muster Freigabedatensatz nach ADR-0007 | teilweise | Felder in ADR-0013 und US-E19-015/AK2 |
| Partnervertrag und Preismodell | **fehlt** | OP-4.06, Phase 8 |
| SBOM-Muster und THIRD-PARTY-NOTICES | **fehlt** | erst mit erstem Release (US-E29-002, US-E29-003) |
| Kennzahlen der Learnteq UG (Beschäftigte, Umsatz) für BFSG- und E-Rechnungs-Schwellen | **fehlt** | Geschäftsführung |

## 6. Offene Fragen an den Auftraggeber (vor Beauftragung)

1. **Wer wird beauftragt:** Kanzlei mit Schwerpunkt IT-, Datenschutz- und Arbeitsrecht, zusätzlich Markenrecht? Interne oder externe Datenschutzbeauftragte für Block B?
2. **Budget und Reihenfolge:** Freigabe der Priorisierung in Abschnitt 4 (Prio 1 vor MVP-Abnahme, Block A vor R2).
3. **Zielmärkte:** Nur DE oder DE, AT, CH? Davon hängen Art. 8 (Altersgrenzen), BFSG-Entsprechungen und E-Rechnung ab.
4. **Lizenz der SaaS-Schicht:** entschieden am 2026-11-14 (Portal intern, Operator und Helm-Chart öffentlich unter Apache-2.0, ADR-0020, ADR-0021); die Kanzlei bewertet nur die Folgen (Block G.3).
5. **Learnteq als KI-Provider:** Soll Learnteq ein eigenes Modell als Add-on betreiben (Konstellation A.4 b)? Das verändert die Rolle nach EU AI Act.
6. **Partnermodell:** Verkaufen Partner im eigenen Namen (Partner ist Vertragspartner des Kunden) oder vermitteln sie? Das bestimmt AVV-Kette und Rechnungsstellung.
7. **Produktname (OP-1.07):** Kandidatenliste für die Markenrecherche.
8. **Bezug der Trademark Guidelines** und gegebenenfalls Kontaktaufnahme mit Moodle Pty Ltd (trademarks@moodle.com laut TRADEMARK.txt). Kein Kontakt ohne Freigabe; dieses Dokument ist keine Anfrage.

## 7. Grenzen dieses Briefings

- Nur Sekundärquellen zu Gesetzesständen; Primärtexte nicht geprüft (Hosts gesperrt).
- Moodle-Dokumentation, Tracker und moodle.com waren nicht abrufbar; Aussagen zum Kern stützen sich allein auf den Quelltext.
- Die Liste in Abschnitt 2 erfasst Stories, die eine Rechtsnorm oder einen Rechtsbegriff nennen. Stories ohne solchen Hinweis können trotzdem rechtlich relevant sein (z. B. Zertifikate, Prüfungen, Video-Aufzeichnungen); die Kanzlei sollte die Story-Index-Datei auf weitere Themen durchsehen.

## Quellen (alle Abruf 2026-11-14)

- Q1: Future of Privacy Forum, „The AI Act Implementation Timeline: What Changes Under the AI Omnibus?“, https://fpf.org/blog/the-ai-act-implementation-timeline-what-changes-under-the-ai-omnibus
- Q2: AKOS (Slowenien), FAQ „Digital omnibus on artificial intelligence“, https://www.akos-rs.si/en/umetna-inteligenca/explore/frequently-asked-questions-and-answers/digital-omnibus-on-artificial-intelligence
- Q3: SRD Rechtsanwälte, „Digital Omnibus AI: what is changing in the AI Act?“, https://www.srd-rechtsanwaelte.de/en/blog/digital-omnibus-ai-what-is-changing-in-the-ai-act
- Q4: Cuatrecasas, „Digital Omnibus on AI has been published“, https://www.cuatrecasas.com/en/spain/intellectual-property/art/digital-omnibus-ai-has-been-published
- Q5: Simmons & Simmons, „AI Omnibus update“, https://www.simmons-simmons.com/en/publications/cmoveo6ke00icuxskpgueb0od/ai-omnibus-update
- Q6: White & Case, „EU AI Omnibus enters into force, amending the AI Act“, https://www.whitecase.com/insight-alert/eu-ai-omnibus-enters-force-amending-ai-act
- Q7: CASRAI, Schlagwort „AI Act watermarking“, https://casrai.org/wp/tag/ai-act-watermarking/
- Q8: IHK Berlin, Informationsseite BFSG, https://www.ihk.de/berlin/service-und-beratung/recht-und-steuern/informationsseite-bfsg-6451846
- Q9: IHK München, Barrierefreiheitsstärkungsgesetz, https://www.ihk-muenchen.de/ratgeber/recht/werbung-fairer-wettbewerb/barrierefreiheitsstaerkungsgesetz/
- Q10: IHK Stuttgart, „Ende der Übergangsfrist für Unternehmen mit mehr als 800.000 Euro Umsatz“, https://www.ihk.de/stuttgart/fuer-unternehmen/recht-und-steuern/steuerrecht/steuermeldungen/e-rechnungen-5864496
- Q11: Grant Thornton, „E-Rechnungspflicht 2027: Die wichtigsten Fragen und Antworten“, https://www.grantthornton.de/themen/2026/e-rechnungspflicht-2027-die-wichtigsten-fragen-und-antworten-zur-e-rechnung/
- Q12: WKO, „Einwilligung als Basis zur Verarbeitung personenbezogener Daten“, https://www.wko.at/einwilligung-verarbeitung-personenbezogener-daten
- Q13: e-recht24, „Art. 8 DSGVO“, https://www.e-recht24.de/dsgvo/12862-dsgvo-art8.html
- Q14: buzer.de, „§ 25 TDDDG“, https://www.buzer.de/25_TDDDG.htm
- Q15: e-recht24, „TDDDG (ehemals TTDSG)“, https://www.e-recht24.de/datenschutz/12834-tdddg.html
- Q16: CMS, „Einführung von KI im Unternehmen: Einbindung des Betriebsrats“, https://cms.law/de/deu/legal-updates/einfuehrung-von-ki-im-unternehmen-einbindung-des-betriebsrats
- Q17: betriebsrat.de, „Künstliche Intelligenz: Neue Rechte für den Betriebsrat“, https://www.betriebsrat.de/fachartikel/kuenstliche-intelligenz/kuenstliche-intelligenz-neue-rechte-fuer-den-betriebsrat-3133662
- Q18: Zöllner, Ordnung der Wissenschaft 2024, https://ordnungderwissenschaft.de/wp-content/uploads/2024/12/Zoellner4.pdf
- Moodle-Kern: github.com/moodle/moodle, Zweige MOODLE_500_STABLE, MOODLE_503_STABLE, main; Pfade TRADEMARK.txt, COPYING.txt, README.md, public/message/output/airnotifier/classes/manager.php (5.3) bzw. message/output/airnotifier/classes/manager.php (5.0), public/ai/classes (5.3) bzw. ai/classes (5.0)
