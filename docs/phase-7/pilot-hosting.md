# Entscheidungsvorlage: Hosting für Pilot und Installationstests

Stand: 2026-12-07 · Bezug: [ADR-0019](../adr/0019-hosting-und-plattform.md) (Entscheidungen 1 bis 3, Alternative b), [Register offener Punkte](../offene-punkte/README.md) OP-4.05 und OP-7.U01, [OP-5 Annahmen des Betriebs](../offene-punkte/op-5-annahmen-betrieb.md) · Anlass: Hinweis des Auftraggebers auf das Softwareverzeichnis von F6S (www.f6s.com/software) für kostenloses Hosting
Kennzeichnung: **[F]** Fakt mit Quelle, **[A]** Annahme oder Schätzung, **[E]** Empfehlung. Quellen in Abschnitt 10, im Text als [Qn].

Diese Vorlage ersetzt nicht die Hosting-Entscheidung OP-4.05. Sie klärt nur, wo Learnteq den Pilotbetrieb mit echten Testpersonen und die Installationstests betreibt, bis OP-4.05 entschieden ist. Ich lege keine Konten an, sende keine Formulare ab und stelle keine Anträge; alle Schritte in Abschnitt 6 erledigt der Auftraggeber selbst.

Prüfgrenze: Die Seiten der Anbieter (startup.ovhcloud.com, us.ovhcloud.com, cloud.ionos.com, docs.ionos.com, stackit.com, t-cloud-public.com, scaleway.com, hetzner.com) waren aus der Arbeitsumgebung nicht direkt abrufbar. Die Angaben stammen aus Suchergebnissen mit den Adressen der Primärseiten und sind vor einem Antrag auf den Anbieterseiten zu bestätigen. f6s.com prüft Abrufe mit einer Browser-Prüfung; diese Sperre wurde nicht umgangen, F6S ist nur über Suchergebnisse und Drittquellen erfasst.

## 1 Ergebnis

**[E] Hauptoption: IONOS Cloud, Start-up-Programm Stufe SPARK** (bis 5.000 EUR für 12 Monate, Rechenzentren Frankfurt und Berlin, deutscher Konzern, Managed Kubernetes ohne Gebühr für die Kontrollebene) [Q20, Q21, Q22, Q28]. Das Guthaben deckt einen kleinen Pilot (grob 130 bis 200 EUR im Monat [A]) für die volle Laufzeit und erfüllt die Kriterien aus ADR-0019 am besten unter den Programmen mit Guthaben.

**[E] Ausweichoption: OVHcloud Startup Program Stufe START** (bis 10.000 EUR für 12 Monate, Region DE1 Frankfurt bzw. Limburg mit Managed Kubernetes „Free“ und PostgreSQL 17) [Q1, Q3, Q7, Q9]. Mehr Guthaben, aber europäischer Konzern mit Töchtern in den USA und Kanada und einem laufenden kanadischen Herausgabeverfahren gegen die französische Muttergesellschaft [Q16, Q17].

**[E] Installationstests ohne Startup-Programm:** Neuinstallation, Upgrade 5.1 auf 5.3 und Plugin-Installation auf Hetzner Cloud in Falkenstein oder Nürnberg (Eigenbetrieb, grob 20 bis 70 EUR im Monat [A]) [Q48, Q51]. So bleibt das nur einmal nutzbare Startup-Programm für den Pilot erhalten.

**F6S bringt keinen Vorteil:** Für keinen der geprüften Anbieter ist ein eigenes F6S-Angebot, ein Partnercode oder ein höherer Betrag über F6S belegt. Die bei F6S genannten Beträge („bis 100.000“ bei OVHcloud, „bis 42.000 EUR“ bei Scaleway) entsprechen Stufen, die für Learnteq nicht realistisch sind (Abschnitt 3.6). Alle Programme werden direkt beim Anbieter beantragt.

## 2 Ziel und Bedarf

| Umgebung | Zweck | Mindestumfang | Daten |
|---|---|---|---|
| Pilot | Betrieb mit echten Testpersonen (Lernende, Lehrende, Admins von Pilotkunden, OP-5.PL-02) über mehrere Monate | 1 Kubernetes-Cluster mit 2 bis 3 Worker-Knoten oder alternativ 1 bis 2 VMs; PostgreSQL 17; Valkey für Sitzungen und MUC; S3-kompatibler Objektspeicher für Sicherungen und optional moodledata; tägliches Backup außerhalb des Clusters; Cron | personenbezogene Daten echter Personen, daher AVV nach Art. 28 DSGVO vor dem ersten Login |
| Installationstest | Neuinstallation 5.1, 5.2 und 5.3; Upgrade 5.1 auf 5.3; Installation und Deinstallation der Suite-Plugins; Helm-Chart und Operator aus ADR-0020 | 1 VM oder 1 kleiner Cluster, kurzlebig, nach jedem Lauf neu aufgebaut | nur Testdaten ohne Personenbezug |

Technischer Rahmen: unverändertes Moodle 5.1 bis 5.3 mit PHP 8.2 bis 8.4, PostgreSQL 17 (MariaDB 11.4 nur für die Matrix), Redis-Protokoll über Valkey, Cron. Der Pilot soll so nah wie möglich am Zielstack aus ADR-0019 Entscheidung 5 laufen (CloudNativePG, Valkey im Cluster, Standard-Kubernetes), damit seine Ergebnisse für die Produktion zählen.

## 3 Kriterien aus ADR-0019

| Kriterium | Quelle in ADR-0019 | Anwendung auf den Pilot |
|---|---|---|
| K1 Rechenzentrum in Deutschland | Entscheidung 2 | Pflicht für Pilotdaten; für reine Installationstests ohne Personenbezug wünschenswert |
| K2 AVV nach Art. 28 DSGVO | Entscheidung 3 | Pflicht vor dem ersten Login einer Testperson |
| K3 Sitz und Konzernmutter in der EU, kein US-Konzern | Entscheidung 3, Kontext (CLOUD Act, OP-5.SD-11) | Pflicht; Töchter in Drittstaaten als Risiko bewerten |
| K4 keine Anbieterbindung | Entscheidung 1, Alternative b | Standard-Kubernetes, S3-API; verwaltete Datenbank nur als bewusste Ausnahme für den Pilot |
| K5 Nachweise ISO 27001, BSI C5 | Entscheidung 3 | wünschenswert, für den Pilot kein Ausschluss |
| K6 Kosten | Anlass dieser Vorlage | Guthaben deckt mindestens 12 Monate Pilot; Kosten danach planbar |

## 4 Vergleich der Anbieter

### 4.1 Übersicht

| Anbieter | Programm und Guthaben | Laufzeit | RZ in DE (K1) | AVV (K2) | Konzern (K3) | Kubernetes, PostgreSQL 17, Valkey, S3 (K4) | Kosten danach, grob [A] |
|---|---|---|---|---|---|---|---|
| IONOS Cloud | SPARK bis 5.000 EUR; ACCELERATE bis 100.000 EUR, nach den ersten 10.000 EUR nur 50 % je Rechnung [Q20, Q21] | 12 Monate plus 12 Monate Alumni-Rabatt (SPARK); bis 24 Monate (ACCELERATE) [Q21, Q22] | ja, Frankfurt und Berlin [Q28, Q29] | ja [Q44] | deutsch, Mehrheit United Internet; US-Tochter für den US-Markt [Q46, Q47] | Managed Kubernetes ohne Gebühr für die Kontrollebene [Q31]; PostgreSQL 14 bis 18 [Q34]; In-Memory DB auf Valkey [Q36]; S3 [Q38] | 130 bis 200 EUR im Monat |
| OVHcloud | START bis 10.000 EUR; SCALE bis 100.000 EUR (meist nach Series A) [Q1, Q3, Q5] | 12 Monate ab Unterzeichnung [Q2, Q5] | ja, DE1 Frankfurt bzw. Limburg, 1 Zone; Berlin mit 3 Zonen nur angekündigt [Q10, Q14, Q15] | ja, DPA [Q16a] | französisch (OVH Groupe SA); Töchter in USA und Kanada [Q16, Q17] | MKS „Free“ in DE1 [Q9, Q10]; PostgreSQL 14 bis 18 [Q12]; Valkey verwaltet, in DE nicht einzeln geprüft [Q13]; S3 ohne Egress-Gebühren seit 1.1.2026 [Q11] | 100 bis 200 EUR im Monat |
| STACKIT | Start-up-Programm seit Juni 2026, Betrag nicht veröffentlicht [Q40, Q41] | nicht veröffentlicht | ja, eu01 Neckarsulm/Ellhofen [Q42] | ja, AV-Vertrag [Q45] | deutsch (Schwarz Gruppe) [Q43] | SKE (Gardener), Kontrollebene ca. 72 EUR im Monat [Q43a]; PostgreSQL Flex, Version 17 nicht belegt [Q43b]; S3 [Q42] | 260 bis 360 EUR im Monat |
| T Cloud Public (Telekom) | TechBoost bis 100.000 EUR, Bedingungen 2026 nicht gefunden; Testguthaben 250 EUR [Q55, Q56] | 12 Monate (nur Community-Beitrag und Drittquelle) | ja, Magdeburg und Biere [Q57] | ja, ErgB-AV [Q58] | deutsch, aber Mehrheit der Stimmrechte an T-Mobile US [Q59] | CCE ohne HA ohne Gebühr für die Kontrollebene [Q57a]; RDS PostgreSQL, Version 17 nicht belegt; OBS (S3) | 200 bis 400 EUR im Monat |
| Scaleway | Founders 1.000 EUR; Early Stage 9.000 EUR (Verbrauch ca. 500 EUR im Monat erwartet); Growth 36.000 EUR; NVIDIA Inception bis 42.000 EUR [Q60, Q61, Q62] | 6 bzw. 12 Monate | **nein**, Frankfurt erst angekündigt (Ausbau 2027) [Q63, Q64] | ja, DPA [Q65] | französisch (iliad) | Kapsule, PostgreSQL 12 bis 17, Redis, S3 [Q66, Q67] | 60 bis 120 EUR im Monat |
| Hetzner | kein Startup-Programm; Promo-Code ca. 50 EUR, Empfehlungsguthaben [Q50, Q52] | Empfehlungsguthaben verfällt nach 12 Monaten ohne Rechnung | ja, Falkenstein und Nürnberg [Q48] | ja, Standardvertrag im Kundenkonto [Q49] | deutsch, privat gehalten [Q53] | kein Managed Kubernetes und keine verwaltete Datenbank; k3s, CloudNativePG, Valkey selbst betreiben [Q54]; Object Storage (S3) in FSN1 und NBG1 [Q51] | 20 bis 35 EUR (1 VM) bzw. 40 bis 70 EUR (k3s mit 3 Knoten) im Monat |

Alle Kostenwerte sind eigene Schätzungen aus Preislisten und Vergleichsseiten ohne Gewähr und vor einer Entscheidung im Preisrechner des Anbieters zu prüfen.

### 4.2 IONOS Cloud

- [F] Zwei Stufen, IONOS legt die Stufe fest, ohne Anspruch auf eine bestimmte Stufe oder einen späteren Wechsel [Q20, Q21].
- [F] Bedingungen: eingetragenes Unternehmen, Gründung vor weniger als 5 Jahren, Firmenwebsite, noch kein Kunde von IONOS CLOUD, Teilnahme nur einmal, Zahlungsdaten zur Aktivierung, Guthaben gilt nur für die Kundennummer der Bewerbung, gilt für das Public-Cloud-Portfolio ohne Private Cloud powered by VMware [Q20, Q23, Q24, Q25].
- [F] ACCELERATE: Die ersten 10.000 EUR werden voll angerechnet, danach übernimmt IONOS 50 % jeder Rechnung [Q21, Q22]. Die 100.000 EUR sind also kein reines Freiguthaben.
- [F] Alumni-Phase SPARK: Rabatt bis 10 % auf ausgewählte Preisgruppen laut US- und AT-Seite, die UK-Seite nennt bis 30 % [Q22, Q26]. Für DE maßgeblich: nicht belegt.
- [F] PostgreSQL 14 bis 18, MariaDB bis 11.8, In-Memory DB v2 auf Valkey 8, 8.1 und 9 [Q34, Q35, Q36].
- [F] BSI C5 Typ 1 (November 2023) für Compute Engine, Cloud Cubes und S3 Object Storage; Managed Kubernetes und DBaaS sind in der Ankündigung nicht genannt [Q39]. IT-Grundschutz-Zertifikat BSI-IGZ-0543-2022 [Q39a].
- [F] MVP als Voraussetzung, LinkedIn-Seite und Handelsregisternachweis: auf den IONOS-Seiten für DE nicht belegt.

### 4.3 OVHcloud

- [F] START für ausgewählte Pre-Seed- und Seed-Startups, SCALE in der Regel nach Series A mit Cloudausgaben im vierstelligen Bereich im Monat [Q1, Q5]. Kostenlos, ohne Firmenanteile, ohne Exklusivität; Antwort laut Programmseite innerhalb einer Woche [Q1, Q2].
- [F] Ausgeschlossen: NGOs und Vereine, frühere Teilnehmer auch des Vorgängerprogramms „Digital Launch Pad“ [Q2].
- [F] Guthaben gilt vor allem für Public Cloud und Hosted Private Cloud [Q8]; Bare Metal, Web- und Telecom-Produkte sind laut Drittquelle ausgeschlossen [Q70].
- [F] MKS „Free“: Kontrollebene ohne Gebühr, bis 100 Knoten, SLO 99,5 %, nur in Regionen mit 1 Zone; DE1 ist laut Dokumentation (Stand Februar 2026) Free-Region, „Standard“ dort nicht verfügbar [Q9, Q10].
- [F] Das CLOUD-Act-FAQ von OVH US schließt Daten außerhalb der USA nicht aus [Q18]. Ein Gericht in Ontario hat am 19.9.2025 eine Herausgabeanordnung gegen OVH Canada und die französische Muttergesellschaft für Daten in Frankreich, Großbritannien und Australien bestätigt; OVHcloud wehrt sich gegen die Anklage [Q17, Q71].
- [F] Unternehmensalter, Beschäftigtenzahl und Umsatzgrenzen nennt nur eine Drittquelle [Q70].

### 4.4 STACKIT und T Cloud Public

- [F] STACKIT: Sitz in der EU als Bedingung, Auswahlverfahren, Höhe nach Phase und Komplexität; die oft genannten 40.000 EUR sind nicht belegt [Q40, Q41]. Der ältere Weg über D11Z Ventures gilt nur für deren Portfolio [Q40a].
- [F] Telekom TechBoost nur für Startups in Deutschland [Q56]. Die Deutsche Telekom AG verfügt über mehr als 54,5 % der Stimmrechte an T-Mobile US [Q59]. Teile der Plattform, etwa CCE, stammen historisch von Huawei [Q57b].

### 4.5 Scaleway und Hetzner

- [F] Scaleway hat heute keine Region in Deutschland (Paris, Amsterdam, Warschau, Mailand); drei Zonen in Frankfurt sind für den Ausbau 2027 angekündigt [Q63, Q64]. Early Stage schließt bestehende Kunden aus und erwartet ca. 500 EUR Verbrauch im Monat [Q61].
- [F] Hetzner bietet kein Startup-Programm, kein Managed Kubernetes und keine verwaltete Datenbank [Q54]; ein Managed-Kubernetes-Produkt ist laut Stellenanzeige in Entwicklung, ohne Termin [Q54a].

### 4.6 Was F6S beiträgt

- [F] Laut Suchergebnissen listet F6S Cloud-Angebote von AWS, OVHcloud, Scaleway, IBM Cloud, DigitalOcean, Fly.io, Render und Cloudflare [Q72, Q73]. Für IONOS, STACKIT, Telekom und Hetzner ist kein F6S-Eintrag belegt.
- [F] „Bis 100.000“ bei OVHcloud entspricht der Stufe SCALE [Q3, Q5]; „bis 42.000 EUR“ bei Scaleway entspricht dem Angebot für Mitglieder von NVIDIA Inception [Q62].
- [E] US-Anbieter aus der F6S-Liste (AWS, IBM, DigitalOcean, Fly.io, Render, Cloudflare) scheiden nach K3 für personenbezogene Pilotdaten aus.

## 5 Bewertung

Bewertung: ++ erfüllt, + weitgehend, o eingeschränkt, x nicht erfüllt.

| Kriterium | IONOS SPARK | OVHcloud START | STACKIT | Telekom | Scaleway | Hetzner |
|---|---|---|---|---|---|---|
| K1 RZ in DE | ++ (zwei Standorte) | + (1 Zone) | ++ | ++ | x | ++ (zwei Standorte) |
| K2 AVV | ++ | ++ | ++ | ++ | ++ | + (nur Standard) |
| K3 EU-Konzern | + (US-Tochter) | o (US- und Kanada-Tochter, laufendes Verfahren) | ++ | o (T-Mobile US) | ++ | ++ |
| K4 keine Bindung | + | + | + | o | + | ++ (alles selbst betrieben) |
| K5 Nachweise | + (C5 Typ 1, Teilumfang) | o (nicht geprüft) | o (nicht geprüft) | o (nicht geprüft) | o | o (nicht geprüft) |
| K6 Guthaben deckt 12 Monate Pilot | ++ (5.000 EUR gegen ca. 2.400 EUR Bedarf) | ++ (10.000 EUR) | o (Betrag offen) | o (Bedingungen offen) | o (Founders 1.000 EUR) | x (kein Guthaben, aber niedrige Kosten) |
| K6 Kosten danach | o | o | x | x | + | ++ |

**[E] Begründung der Hauptoption IONOS SPARK:** IONOS erfüllt K1 bis K3 besser als OVHcloud (deutscher Konzern, zwei Standorte in Deutschland, damit auch die Trennung von Pilot und Backup nach US-E23-002 AK3 möglich), das Guthaben reicht für 12 Monate Pilot mit Reserve, PostgreSQL 17 und Valkey sind verfügbar, und Managed Kubernetes ist Standard-Kubernetes ohne Gebühr für die Kontrollebene. Für die Zielplattform (OP-4.05) liefert der Pilot zugleich Erfahrung mit einem Kandidaten nach ADR-0019 Entscheidung 2.

**[E] Begründung der Ausweichoption OVHcloud START:** doppelt so viel Guthaben, Managed Kubernetes und PostgreSQL 17 in DE1, Egress ohne Gebühren. Nur Ausweichoption wegen der Drittstaatsrisiken (K3) und weil Deutschland nur eine Zone hat.

**[E] Nicht empfohlen:** Scaleway (kein RZ in Deutschland, K1); Telekom (US-Bezug über T-Mobile US, offene Bedingungen); STACKIT als Programm ist souverän am stärksten, aber Betrag und Laufzeit sind nicht veröffentlicht und die Kosten danach am höchsten. Eine Bewerbung bei STACKIT parallel zu IONOS ist möglich, wenn der Auftraggeber die höheren Folgekosten tragen will (Abschnitt 8, Frage 3).

**[E] Betrieb im Pilot nach ADR-0019:** Das Guthaben für Knoten, Block Storage, Load Balancer und S3 nutzen; PostgreSQL mit CloudNativePG und Valkey im Cluster betreiben wie in ADR-0019 Entscheidung 5. Verwaltete Datenbanken des Anbieters nur als dokumentierte Ausnahme für den Pilot (ADR-0019 Alternative b), wenn das Team den Betriebsaufwand im Pilot noch nicht tragen kann.

## 6 Schritte zur Beantragung

Alle Schritte führt der Auftraggeber selbst aus. Ich lege keine Konten an, sende keine Formulare ab und gebe keine Daten der Learnteq UG an Anbieter weiter.

1. **Kein Konto vorab anlegen.** IONOS schließt Bestandskunden von IONOS CLOUD aus, Scaleway Early Stage bestehende Kunden [Q20, Q61]. Erst bewerben, dann Konto aus der Zusage heraus anlegen.
2. **Bedingungen auf der deutschen Programmseite prüfen** (cloud.ionos.de/startup-programm und FAQ [Q20, Q21]): Laufzeit, Alumni-Rabatt, MVP-Anforderung, Nachweise. Abweichungen zu dieser Vorlage im Register unter OP-7.U01 notieren.
3. **Nachweise bereitlegen:** Handelsregisterauszug der Learnteq UG (haftungsbeschränkt) mit Gründungsdatum, Firmenwebsite, kurze Produktbeschreibung (White-Label-LMS auf Moodle, Pilot mit Testpersonen), geschätzter Verbrauch (ca. 150 EUR im Monat), Ansprechperson, Zahlungsmittel des Unternehmens (wird zur Aktivierung verlangt [Q24]).
4. **Antrag stellen** über das Antragsformular von IONOS [Q25]. Bei Ablehnung oder ohne Antwort nach 2 Wochen: Bewerbung bei OVHcloud START über startup.ovhcloud.com [Q1]; Vertragspartner (OVH SAS oder andere europäische Gesellschaft) vor Unterzeichnung prüfen.
5. **Vor dem ersten Login einer Testperson:** AVV des Anbieters abschließen und ablegen, Unterauftragsverarbeiter prüfen, Region Deutschland fest einstellen, Datenschutzhinweise für Testpersonen und Einwilligung bzw. Rechtsgrundlage mit dem Datenschutz klären.
6. **Kostenschutz einrichten:** Budgetalarme bei 50 %, 80 % und 100 % des Monatsbudgets, Ablaufdatum des Guthabens im Kalender mit Vorlauf von 2 Monaten.
7. **Installationstests getrennt beauftragen:** Hetzner-Konto (FSN1 oder NBG1) für kurzlebige Testumgebungen, AVV im Kundenkonto abschließen, obwohl nur Testdaten verarbeitet werden [Q49].

## 7 Risiken

| Risiko | Wirkung | Gegenmaßnahme |
|---|---|---|
| Ablauf des Guthabens nach 12 Monaten | Pilot läuft danach zu Listenpreisen (grob 130 bis 200 EUR im Monat [A]) | Ende des Pilots oder Übergang in OP-4.05 vor Ablauf festlegen; Exit-Plan aus Abschnitt 8 |
| Kostenfalle: Zahlungsdaten hinterlegt, Kosten bei Überschreitung oder nach Ablauf automatisch [Q24] | unerwartete Rechnungen | Budgetalarme, Quoten im Projekt, monatliche Kontrolle, Ressourcen der Installationstests nach jedem Lauf löschen |
| ACCELERATE statt SPARK zugeteilt | ab 10.000 EUR Eigenanteil 50 % je Rechnung [Q21] | Verbrauch klein halten; Stufe ist für einen Pilot ohnehin nicht nötig |
| Programm nur einmal je Unternehmen [Q2, Q23] | frühe Nutzung für Tests fehlt später | Installationstests auf Hetzner, Programm nur für den Pilot |
| Ablehnung oder Verzögerung | Pilot startet später | Ausweichoption OVHcloud START, sonst Pilot auf Hetzner im Eigenbetrieb |
| Bindung an verwaltete Dienste | Wechsel nach OP-4.05 aufwendig | Standard-Kubernetes, Helm, CloudNativePG, Valkey im Cluster, S3-API; keine anbieterspezifischen Load-Balancer-Annotationen im Helm-Chart ohne Schalter |
| Zugriff aus Drittstaaten (CLOUD Act, kanadisches Verfahren gegen OVH) [Q17, Q18] | rechtliche Restunsicherheit bei Pilotdaten | IONOS als Hauptoption; Bewertung in OP-5.SD-11; Pilotdaten sparsam |
| Angaben nur aus Suchergebnissen | Bedingungen können abweichen | Schritt 2 in Abschnitt 6; schriftliche Bestätigung des Anbieters einholen |
| PostgreSQL 14 seit 12.11.2026 ohne Support [Q54b] | veraltete Versionen bei Testläufen | nur PostgreSQL 17 verwenden |

## 8 Offene Entscheidungen für den Auftraggeber (OP-7.U01)

1. Hauptoption IONOS SPARK und Ausweichoption OVHcloud START bestätigen oder eine andere Reihenfolge wählen.
2. Installationstests auf Hetzner außerhalb der Startup-Programme freigeben (Budget grob 20 bis 70 EUR im Monat [A]).
3. Parallele Bewerbung bei STACKIT ja oder nein (souveräner, aber Betrag offen und Folgekosten höher).
4. Verwaltete Datenbank im Pilot als Ausnahme von ADR-0019 zulassen oder PostgreSQL mit CloudNativePG im Cluster verlangen (Empfehlung: im Cluster).
5. Budget und Dauer des Pilots nach Ablauf des Guthabens sowie Exit-Plan (Datenexport, Löschung der Pilotdaten, Löschbestätigung des Anbieters).
6. Wer die Anträge stellt und die Nachweise aus Abschnitt 6 bereitstellt.

## 9 Folgen für andere Dokumente

- OP-4.05 bleibt offen; die Pilotumgebung präjudiziert die Entscheidung nicht.
- [ADR-0019](../adr/0019-hosting-und-plattform.md) verweist im Nachtrag „Pilot- und Testumgebung“ auf diese Vorlage; der Status bleibt.
- Die Unterauftragsverarbeiterliste (US-E19-017) nennt im Pilot den gewählten Anbieter.

## 10 Quellen

Abruf bzw. Suchstand 2026-12-07. Primärquellen der Anbieter zuerst, Drittquellen und Aggregatoren als Zusatz gekennzeichnet.

OVHcloud

- [Q1] https://startup.ovhcloud.com/en/startups/ (nur über Suchergebnis)
- [Q2] https://startup.ovhcloud.com/en/node/3163/ (FAQ, nur über Suchergebnis)
- [Q3] https://startup.ovhcloud.com/en/scaleups/ (nur über Suchergebnis)
- [Q4] https://startup.ovhcloud.com/en/enablers/ (nur über Suchergebnis)
- [Q5] https://us.ovhcloud.com/startup-program/faq-support/ (nur über Suchergebnis)
- [Q6] https://us.ovhcloud.com/startup-program/program-benefits/ (nur über Suchergebnis)
- [Q7] https://docs.ovhcloud.com/en/guides/account-and-service-management/startup-program/landing-page-startup-program
- [Q8] https://docs.ovhcloud.com/en/guides/account-and-service-management/startup-program/available-products
- [Q9] https://docs.ovhcloud.com/en/guides/public-cloud/containers-orchestration/managed-kubernetes/mks-plans
- [Q10] https://docs.ovhcloud.com/en/guides/public-cloud/containers-orchestration/managed-kubernetes/datacenters-nodes-storage-flavors
- [Q10a] https://corporate.ovhcloud.com/en/newsroom/news/ovhcloud-managed-kubernetes-service-standard-3az/
- [Q11] https://us.ovhcloud.com/products/public-cloud/object-storage und https://docs.ovhcloud.com/de/guides/storage-and-backup/object-storage/s3-faq
- [Q12] https://docs.ovhcloud.com/en/guides/public-cloud/databases/postgresql-capabilities
- [Q13] https://docs.ovhcloud.com/en/guides/public-cloud/databases/capabilities
- [Q14] https://www.ovhcloud.com/de/public-cloud/regions-availability/ und https://www.ovhcloud.com/de/about-us/global-infrastructure/regions-new/
- [Q15] https://corporate.ovhcloud.com/en/newsroom/news/3az-berlin/
- [Q16] https://blog.ovhcloud.com/cloud-data-act/
- [Q16a] https://www.ovhcloud.com/en-ie/personal-data-protection/faq/ und https://us.ovhcloud.com/legal/data-processing-agreement/
- [Q17] https://blog.ovhcloud.com/en/posts/ovhcloud-contests-canadian-production-order-charges/
- [Q18] https://us.ovhcloud.com/legal/faqs/cloud-act/
- [Q19] https://www.ovhcloud.com/en-ie/public-cloud/free-trial/

IONOS

- [Q20] https://cloud.ionos.de/startup-programm
- [Q21] https://cloud.ionos.com/startup-programm/faq
- [Q22] https://cloud.ionos.at/startup-programm/en
- [Q23] https://cloud.ionos.ca/startup-program-canada und https://cloud.ionos.ca/startup-programm/faq
- [Q24] https://cloud.ionos.com/startup-program
- [Q25] https://cloud.ionos.com/startup-program/application-form
- [Q26] https://cloud.ionos.co.uk/startup-program
- [Q27] https://www.ionos.de/newsroom/news/ionos-ruft-start-up-initiative-ins-leben/ (2021, überholt)
- [Q28] https://cloud.ionos.com/data-centers
- [Q29] https://www.ionos.de/newsroom/news/neues-cloud-rechenzentrum-in-frankfurt-ionos-setzt-signal-fuer-digitale-souveraenitaet-in-europa/
- [Q30] https://www.ionos.de/newsroom/news/ionos-baut-neue-cloud-rechenzentren-in-europa/
- [Q31] https://cloud.ionos.com/managed/kubernetes und https://docs.ionos.com/cloud/containers/managed-kubernetes/kubernetes-faq
- [Q32] https://docs.ionos.com/cloud/support/general-information/price-list/ionos-cloud-eur-en
- [Q33] https://docs.ionos.com/cloud/support/general-information/price-list/ionos-cloud-gmbh-de
- [Q34] https://docs.ionos.com/cloud/databases/postgresql/overview und https://docs.ionos.com/cloud/api-reference/databases/postgresql-v2/versions
- [Q35] https://docs.ionos.com/cloud/databases/mariadb/overview
- [Q36] https://docs.ionos.com/cloud/databases/in-memory-db/overview
- [Q38] https://cloud.ionos.co.uk/object-storage und https://docs.ionos.com/cloud/backup-and-storage/ionos-object-storage/overview/pricing
- [Q39] https://ionos-group.com/investor-relations/publications/announcements/ionos-receives-c5-certification-for-compute-engine-cloud-cubes-and-s3-object-storage.html
- [Q39a] https://www.bsi.bund.de/SharedDocs/Zertifikate_GS_ISO27001/Abgeschlossen/BSI-IGZ-0543-2022.html
- [Q44] AVV IONOS SE 2022, nur als Drittquelle gefunden: https://vacos.de/files/cto_layout/PDFs/AVV%20IONOS%20SE_2022.pdf (aktuelle Fassung bei IONOS anfordern)
- [Q46] https://www.ionos-group.com/company/business-model.html und https://report.united-internet.de/annual-report/2024.html
- [Q47] https://docs.ionos.com/support/general-information/price-list/ionos-cloud-inc; Zusatz: https://www.investmentweek.com/warburg-pincus-verabschiedet-sich-von-ionos-restliche-anteile-verkauft/

STACKIT und Telekom

- [Q40] https://stackit.com/en/why-stackit/benefits/startup-program
- [Q40a] https://stackit.com/en/why-stackit/benefits/start-ups
- [Q41] https://schwarz-digits.de/en/presse/archive/2026/tech-2026-schwarz-digits-expands-partner-ecosystem-and-supports-startups; Zusatz: https://github.com/sourcey/startup-credits/pull/812
- [Q42] https://docs.stackit.cloud/platform/regions/
- [Q43] https://stackit.com/en/facts
- [Q43a] https://stackit.com/en/products/runtime/stackit-kubernetes-engine und https://stackit.com/en/asset/download/37788/file/STACKIT_price_list.pdf?version=30
- [Q43b] https://stackit.com/en/products/database
- [Q45] https://stackit.com/de/asset/download/34534/file/STACKIT_Auftragsverarbeitungsvertrag.pdf?version=12
- [Q55] https://www.t-cloud-public.com/en/prices/price-calculator
- [Q56] https://techboost.telekom.com/public/startups?lang=en und https://www.t-cloud-public.com/en/partner-programs
- [Q57] https://www.t-cloud-public.com/en/facts
- [Q57a] https://www.t-cloud-public.com/en/prices/pricing-models/computing-container
- [Q57b] Zusatz: https://www.qovery.com/blog/kubernetes-platform-stackit-ionos-open-telekom-cloud-comparison
- [Q58] https://geschaeftskunden.telekom.de/hilfe-und-service/dsgvo/otc-deutsch
- [Q59] https://www.telekom.com/en/newsroom/latest-updates/media-information/2026/2/deutsche-telekom-welcomes-t-mobiles-growth-outlook und https://report.telekom.com/interim-report-q1-2026/financial-statements/significant-events-and-transactions/other-transactions-that-had-no-effect-on-the-composition-of-the-group.html

Scaleway

- [Q60] https://www.scaleway.com/en/startup-program/ und https://www.scaleway.com/en/startup-program/founders-program/
- [Q61] https://www.scaleway.com/en/startup-program/early-stage-program/
- [Q62] https://www.scaleway.com/en/scaleway-startup-program-for-nvidia-inception-members/
- [Q63] https://scaleway.com/en/docs/account/reference-content/products-availability
- [Q64] https://www.scaleway.com/en/news/scaleway-scales-up-to-power-europes-ai-ambitions/
- [Q65] https://www.scaleway.com/en/contracts/ und https://www.scaleway.com/en/subprocessorlist/
- [Q66] https://scaleway.com/en/pricing/containers
- [Q67] https://www.scaleway.com/en/managed-postgresql-mysql/

Hetzner

- [Q48] https://docs.hetzner.com/de/cloud/general/locations/
- [Q49] https://docs.hetzner.com/de/general/company-and-policy/data-protection-at-hetzner/ und https://www.hetzner.com/AV/subunternehmer.pdf
- [Q50] https://www.hetzner.com/de/promo-code/ (nicht erreichbar) und https://docs.hetzner.com/accounts-panel/accounts/promo-code/
- [Q51] https://www.hetzner.com/de/storage/object-storage/ und https://docs.hetzner.com/de/storage/object-storage/overview
- [Q52] https://www.hetzner.com/legal/referrals
- [Q53] https://en.wikipedia.org/wiki/Hetzner (Zusatz)
- [Q54] https://www.hetzner.com/de/blog/production-ready-kubernetes-auf-hetzner-cloud-ccm-csi-und-das-open-source-oekosystem-richtig-nutzen/
- [Q54a] https://hetznercloudgmbh.recruitee.com/o/senior-kubernetes-platform-engineer-mwd-managed-services?lang=en
- [Q54b] https://www.postgresql.org/support/versioning/

Drittquellen und Aggregatoren (Zusatz)

- [Q70] https://betterstack.com/community/comparisons/ovhcloud-vs-cloudflare-startups/ und https://betterstack.com/community/comparisons/scaleway-vs-ovhcloud-startups/
- [Q71] https://heise.de/-11092029 und https://www.theregister.com/2025/11/27/canada_court_ovh
- [Q72] https://www.f6s.com/software (nur über Suchergebnis, nicht abgerufen)
- [Q73] https://superscout.co/perks/f6s, https://findstack.com/products/scaleway/deals, https://startupoffers.enterprise-ireland.com/vendor/ovhcloud
- Kosten Hetzner nach den Anpassungen 2026: https://agentdeals.dev/hetzner-pricing-2026 und https://trackvps.com/hetzner-cloud-pricing
- Gegenposition zum CLOUD Act: https://aws.amazon.com/blogs/security/five-facts-about-how-the-cloud-act-actually-works
