# ADR-0005: „Herkunft des Inhalts“ als neutrales Kern-Metadatum

- Status: angenommen · Datum: 2026-11-09 · Stories: US-E28-005, US-E26-007, US-E26-009/AK4 · Anforderungen: R-KI-05, R-KI-06, R-KI-10
- Kontext: KI-generierte Inhalte müssen markiert sein (Art. 50 EU AI Act, vorläufig). Nach Deinstallation des KI-Pakets dürfen keine Datenreste des Pakets bleiben, übernommene Inhalte gehören aber dem Kunden.
- Entscheidung: Das Feld „Herkunft des Inhalts“ (Werte u. a. manuell, importiert, aus Vorlage, maschinell erstellt) gehört zum Metadaten-Modul des Kerns und dient auch Import, Vorlagen und Migration. Das KI-Paket setzt nur den Wert. Nach Deinstallation bleibt der Wert als Inhaltsmetadatum erhalten; das ist kein Rest des Pakets.
- Alternativen: Markierung im KI-Paket speichern (Kennzeichnung ginge bei Deinstallation verloren, Transparenz für bereits veröffentlichte Inhalte bricht).
- Konsequenzen: Werteliste wird in Phase 5 mit LOM/LRMI abgeglichen. Anzeige des Werts ist neutral formuliert und nur bei gesetztem Wert sichtbar.
