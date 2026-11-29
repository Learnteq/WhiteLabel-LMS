# ADR-0007: Personenbezogene Auswertungen nur nach dokumentierter Freigabe

- Status: angenommen · Datum: 2026-11-14 · Stories: US-E19-015, US-E10-003, US-E10-013, US-E11-005, US-E11-006, US-E08-007, US-E10-010 (Won't), US-E09-011 (Won't) · Anforderungen: R-DS-01
- Kontext: Team-Sichten für Führungskräfte, Ranglisten und Aktivitätsberichte sind technische Einrichtungen zur Leistungs- und Verhaltenskontrolle (§ 87 Abs. 1 Nr. 6 BetrVG). Im Bildungsbereich gelten Landesrecht und Satzungen. Rechtslage vorläufig, juristische Prüfung in Phase 5.
- Entscheidung: Alle personenbezogenen Auswertungen für Dritte (Führungskraft, Rangliste, Team-Matrix) sind ab Werk aus. Die Aktivierung verlangt eine dokumentierte Freigabe mit Rechtsgrundlage, Datum und Verantwortlichem. Lernende sehen, welche Daten über sie sichtbar sind (US-E10-013). Verhaltensmonitoring, Online-Status und Lesebestätigungen werden nicht gebaut.
- Alternativen: Freie Aktivierung durch den Admin (hohes Rechtsrisiko für Kunden, Vertriebshindernis bei Betriebsräten).
- Konsequenzen: Ein Mitbestimmungs-Paket (Funktionsbeschreibung, Muster-Betriebsvereinbarung) wird Teil der Doku. Positiv für den Vertrieb an Konzerne und die öffentliche Hand.
