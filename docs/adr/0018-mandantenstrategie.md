# ADR-0018: Mandantenstrategie: eine Instanz je Kunde in eigener Zelle

- Status: angenommen · Datum: 2026-11-14 · Stories: US-E19-008, US-E23-013, US-E24-001, US-E24-003, US-E24-011, US-E20-005, US-E20-008, US-E23-004, US-E22-004 · Anforderungen: R-DS-03, R-SEC-01, R-OS-04, R-CC-01, R-PROD-02, R-PROD-03, R-PROD-04 · Grundlage: [SaaS und Betrieb](../phase-5/04-saas-und-betrieb.md) Abschnitte 3, 4 und 14, Phase 4 (Lücke „Mandanten innerhalb einer Instanz“ bewusst nicht geschlossen)
- Kontext:
  - US-E19-008 verlangt je Instanz eigene Datenbank, eigenen Speicher und eigenen Namespace, und ein Zugriff aus Instanz A auf Datenbank, Redis oder Speicher von Instanz B muss durch NetworkPolicy und eigene Zugangsdaten scheitern (AK1).
  - Der Moodle-Kern hat keine Mandantenfunktion innerhalb einer Instanz. Die Kernwerkzeuge unter public/admin/tool/ enthalten kein Mandantenwerkzeug (github.com/moodle/moodle, Zweig MOODLE_503_STABLE). Mandanten in einer Instanz gäbe es nur über Kategorien und Rollen, über Drittplugins oder über proprietäre Produkte; Letzteres widerspricht R-OS-06.
  - Der Kern verlangt für Clusterbetrieb geteilte Verzeichnisse `tempdir`, `cachedir` und `backuptempdir` und erlaubt ein knotenlokales `localcachedir` (Zweig MOODLE_503_STABLE, Pfad config-dist.php). Ein Code-Stand kann viele Instanzen bedienen, eine Datenbank aber nur eine Instanz.
  - Partner brauchen eine Hierarchie Partner, Kunde, Instanz mit genau einer Partnerebene (US-E24-001, US-E24-011). Enterprise-Kunden brauchen Instanzen ohne geteilte Laufzeitkomponenten (US-E23-013 AK1).
  - Bewertung der Optionen (1 schlecht bis 5 gut; Kosten als Schätzung je kleiner Instanz und Monat, siehe Kostenmodell):

| Kriterium | (A) Zelle je Instanz | (B) Instanz je Kunde, geteilter Datenbankcluster | (C) Mandanten in einer Instanz | (D) Cluster je Kunde |
|---|---|---|---|---|
| Kosten | 3 (S ca. 70 Euro Infrastruktur) | 4 (ca. 15 bis 20 % weniger) | 5 | 1 (Steuerungsebene je Kunde) |
| Isolation | 4 (eigene Datenbank, eigener Cache, eigenes Volume, NetworkPolicy) | 3 (nur Zugangsdaten trennen auf Datenbankebene) | 1 (Rechtefehler legen Daten anderer Kunden offen) | 5 |
| Updates | 4 (je Instanz in Wellen, Rollback je Instanz) | 3 (Datenbank-Wartung trifft viele Kunden) | 1 (alle Kunden gleichzeitig, kein Rollback je Kunde) | 4 |
| Datenschutz | 5 (Löschung, Export, Auskunft je Instanz vollständig) | 4 | 2 (Löschung und Export nur über Filter) | 5 |
| Partnerfall | 5 (Branding je Instanz, Partner in der Kontrollebene) | 5 | 2 (Branding je Kategorie begrenzt, kein eigenes Login je Marke ohne Eigenbau) | 4 |
| Exit und Clean Core | 5 (eine Instanz ist ein Standard-Moodle) | 4 | 1 (Herauslösen eines Mandanten ist Migration) | 5 |

- Entscheidung:
  1. **Instanz gleich Mandant.** Jeder Kunde erhält mindestens eine eigene Moodle-Instanz. Mandanten innerhalb einer Instanz werden nicht angeboten. Untergliederungen eines Kunden (Standorte, Tochterfirmen) laufen über Kategorien, Kohorten und Kategorie-Unterbranding (US-E15-011, R2).
  2. **Zelle je Instanz:** eigener Namespace mit Quoten und NetworkPolicy „deny all“ plus Freigaben, eigener PostgreSQL-Cluster (CloudNativePG), eigener Valkey, eigenes CephFS-Volume für moodledata mit Quote, eigene Zugangsdaten für Datenbank, Valkey und Backup-Bucket aus OpenBao. Gleiche Images für alle Instanzen derselben Version.
  3. **Geteilt** werden nur Dienste ohne Kundendaten in Ruhe (Gateway, Operator, Argo CD, Monitoring mit Mandantenkennung, Mail-Relay, Egress-Proxy) und optionale Dienste mit eigener Mandantentrennung (BigBlueButton-Pool mit Geheimnis je Instanz, Collabora ohne Datenhaltung).
  4. **Hierarchie in der Kontrollebene:** Partner, Kunde, Vertrag, Instanz. Eine Partnerzuordnung ist ein Attribut des Kunden und ändert weder Daten noch URL der Instanz.
  5. **Enterprise:** Stufe 1 mit eigenen Knoten, eigenem Gateway und Datenbank mit 3 Knoten; Stufe 2 mit eigenem Cluster. Beide nutzen denselben Provisionierungsweg.
  6. **Testphasen** nutzen dieselbe Zelle in Größe XS, damit die Umwandlung in ein Bezahlpaket nur eine Größenänderung ist (US-E21-002 AK3).
- Alternativen:
  - (B) Instanz je Kunde mit geteiltem Datenbankcluster je Gruppe: geringere Fixkosten je Instanz, aber Isolation nur über Zugangsdaten, Wartung und Lastspitzen einer Datenbank treffen viele Kunden, Restore auf Zeitpunkt nur über logische Dumps. Bleibt als Option für Testphasen, falls die Kosten von XS-Zellen das erzwingen.
  - (C) Mandanten in einer Instanz über Kategorien oder Drittplugins: günstigster Betrieb, widerspricht aber US-E19-008, verhindert Rollback und Wellen je Kunde, erschwert Export und Löschung und schafft eine eigene Mandantenlogik außerhalb des Clean Core.
  - (D) Kubernetes-Cluster je Kunde: stärkste Isolation, für Standardpakete wirtschaftlich nicht tragbar; nur als Enterprise-Stufe 2.
  - (E) Mehrere Instanzen aus einem geteilten PHP-FPM-Pool (Auswahl der Konfiguration über den Hostnamen): spart Speicher, aber Lastspitzen einer Instanz verdrängen andere, und Prüfungsreservierungen je Instanz sind nicht steuerbar.
- Konsequenzen:
  - Fixkosten je Instanz (Datenbank, Valkey, Mindest-Pods) bestimmen den Preis kleiner Pakete; Selbstkosten nach Kostenmodell ca. 40 Euro (XS) bis ca. 150 Euro (S) im Monat inklusive Betrieb.
  - Betrieb ohne Automatisierung ist nicht möglich: Provisionierung, Wellen, Backups und Restore-Tests laufen über den Operator.
  - Der Isolationstest aus US-E19-008 AK1 läuft in jeder Update-Welle.
  - Exit, Export und Löschung gelten immer für genau eine Zelle und sind dadurch vollständig nachweisbar.
  - Die Lücke „Mandanten innerhalb einer Instanz“ aus Phase 4 bleibt bewusst offen und wird im Vertrieb als Isolationsvorteil erklärt.
