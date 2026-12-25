# Änderungen local_ltqa11y

## 0.1.0 (unveröffentlicht)

Erste Vorabversion (Version 2026121100, MATURITY_ALPHA), Inkrement 13 der Phase 7.

- Die Einschränkung zu `theme_ltq` meldet das Theme selbst über den Hook `known_limitations` (OP-7.Y06).
- Erklärung zur Barrierefreiheit je Sprache und Version im Format `ltq-a11y-statement` 1.1.0 mit Schema-Datei (1.0.0 bleibt lesbar; 1.1.0 ergänzt Beschreibung der Dienstleistung, Erfüllung der Anforderungen und Marktüberwachungsbehörde nach BFSG sowie Links zu Leichter Sprache und Gebärdensprache nach § 4 BITV 2.0); Pflichtangaben nach Richtlinie (EU) 2016/2102, Durchführungsbeschluss (EU) 2018/1523, § 12b BGG mit § 7 BITV 2.0 bzw. § 14 und Anlage 3 BFSG; Rechtsgrundlage wählbar.
- Editor mit Entwurf, Vorschau, Veröffentlichung als neue Version (Ereignis `statement_published`), Versionsliste und Vorschlag aus bekannten Einschränkungen über den Hook `known_limitations` und die bekannten Abweichungen der Suite.
- Öffentliche Seite ohne Anmeldung mit Überschriftenstruktur und maschinenlesbarer Fassung (JSON).
- Links „Erklärung zur Barrierefreiheit“ und „Barriere melden“ sichtbar am Ende des Inhalts jeder Seite über `before_footer_html_generation` (ein Klick auch in Boost und `theme_ltq`).
- Meldeformular ohne Anmeldung mit vorbelegter Seitenadresse (nur Adressen dieser Website), anonymer Meldung, optionalen Kontaktdaten mit Einwilligung, Spam-Schutz (signiertes Einmal-Token mit Mindestzeit, Honeypot, optionale Rechenaufgabe, atomare Ratenbegrenzung je Netzwerk mit IPv6-/64-Präfix; Grenze je Website schaltet Rechenaufgabe und gebündelte Benachrichtigung ein statt abzuweisen), Vorgangsnummer und Eingangsbestätigung (an Adressen ohne Konto höchstens eine je Tag, ohne Namen im Kopf der E-Mail).
- Bearbeitungsliste mit Status und Antwort, Benachrichtigungen über die Messaging API und die zusätzliche Adresse, Ereignisse `barrier_reported` und `barrier_report_updated` ohne personenbezogene Daten.
- Web Services `local_ltqa11y_submit_report` (ohne Anmeldung) und `local_ltqa11y_update_report`.
- Privacy Provider (P2; Löschung entfernt auch die Beschreibung offener eigener Meldungen und löscht erledigte), Beobachter für gelöschte Konten, geplante Aufgabe zur Löschung erledigter Meldungen zwei Jahre nach Erledigung und nie erledigter Meldungen zwei Jahre nach Eingang, Feature-Schlüssel `local_ltqa11y`.
- Vorschlag bekannter Einschränkungen abhängig von Theme der Website und Kern-Stand (Feature Detection).
