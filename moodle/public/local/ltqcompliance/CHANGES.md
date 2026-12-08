# Änderungen local_ltqcompliance

## 0.1.0 (unveröffentlicht)

Erste Vorabversion (Version 2026121700, MATURITY_ALPHA), Inkrement 17 der Phase 7.

- Regeln mit Bedingungsgruppen über Konto- und Profilfelder, globale Gruppen und Systemrollen, Vorschau, Ereignisse und Web Services (US-E11-001).
- Idempotente Zuweisung, Einschreibung und Rücknahme durch stündliche Neuberechnung und sofortige Neuberechnung je Person über Adhoc-Aufgaben.
- Fristen nach Zuweisung, Einstellungsdatum oder fest, Statusübergänge mit Historie und Stichtag, individuelle Fristverlängerung mit Begründung (US-E11-002).
- Rezertifizierungszyklen mit Gültigkeit, Erneuerungsfenster, Zurücksetzen des Kursfortschritts und Erhalt früherer Nachweise (US-E11-003).
- Erinnerungen 14, 7 und 1 Tag vor der Frist ohne Doppelversand (US-E11-004).
- Eskalation an Führungskraft und Rolle mit gesammelter Nachricht und Rückfallrolle, nur mit freigegebenem Feature-Schlüssel (US-E11-005).
- Team-Compliance-Status mit Mindestgruppengröße, Erinnern und Protokoll unberechtigter Zugriffe, nur mit freigegebenem Feature-Schlüssel (US-E11-006).
- Compliance-Matrix je Organisationseinheit zum Stichtag mit Unterdrückung kleiner Gruppen und CSV-Export (US-E11-008).
- Schnittstelle `api::get_validity()` für Zertifikate mit Gültigkeit (US-E11-007, vorbereitet).
- Privacy Provider, Löschung beim Löschen des Kontos, Aufbewahrungsfrist mit geplanter Aufgabe, Deinstallation entfernt Konsolendaten und Adhoc-Aufgaben.
- Nachbesserung nach der Qualitätssicherung: Führungskraft nur aus gesperrten Quellen (QA-K0.1.0-001), Regeln nur mit gesperrten Feldern und Kennzeichnung von Zurücknahmen nach Profiländerungen (002), Sperre je Regel und idempotente Anlage von Zyklen (003), Aufbewahrungsende für Nachweise ohne Gültigkeit (004), Eskalationen im Datenexport (005), Fristen als ganze Tage über Sommerzeit und Zeitzonen (006), fester Kurs bei Regeln mit Zuweisungen (007), Kurslöschung deaktiviert Regeln (008), Zurücksetzen alter Kursabschlüsse bei neuem Zyklus durch die Neuberechnung (009), axe-Szenarien für alle Seiten (010), Freigabe nicht zugestellter Benachrichtigungen (011), Eskalationsnachricht ohne Namen (012), CSV ohne Formeln (013), eingeschränkte Behat-Schritte (014), Tests in mehreren Zeitzonen und Monatsende bei Zyklen (015), Überschriftenebene auf „Meine Pflichtschulungen“ (016), Filter nach angezeigtem Status (017).
