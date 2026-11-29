# ADR-0004: KI-Beiträge zu Kernmodulen nur über neutrale Registrierung

- Status: angenommen · Datum: 2026-11-09 · Stories: US-E25-007, US-E28-008, US-E26-009 · Anforderungen: R-KI-03, R-KI-05, R-KI-06
- Kontext: Die Auditorin (P09) braucht einen Nachweis der KI-Nutzung. Würde die Audit-Zentrale (Kern-Plugin) diesen Bericht selbst enthalten oder „KI-Paket: nicht installiert“ anzeigen, kennt der Kern KI und zeigt ohne KI-Paket einen KI-Hinweis.
- Entscheidung: Kernmodule bieten generische Registrierungspunkte (Berichtsquellen, Builder-Slots, Editor-Slots, Event-Konsumenten). Das KI-Paket registriert dort seine Beiträge (z. B. KI-Nutzungsbericht als Komponente KI-Paket). Kernmodule listen nur, was registriert ist; ohne KI-Paket existiert kein KI-Element, auch kein „nicht installiert“-Hinweis. Fehlende KI-Nutzung ist für Audits durch die Liste installierter Komponenten belegt.
- Alternativen: (a) KI-Bericht im Kern mit Feature-Flag: verletzt R-KI-03. (b) Statuszeile „nicht installiert“: verletzt R-KI-06.
- Konsequenzen: Stories, die Inhalte des KI-Pakets in Kernoberflächen zeigen, gehören zur Komponente KI-Paket (auch außerhalb E26/E27). Validator erlaubt KI-Paket in E25 bis E27. Testpflicht: Registrierungspunkte mit Test-Plugin ohne KI geprüft (US-E28-008).
