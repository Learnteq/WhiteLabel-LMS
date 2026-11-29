# Phase 1: User Stories App-Ökosystem (E30)

Stand: 2026-11-18 · Herkunft aller Stories: **abgeleitet aus Vision Ökosystem (ADR-0026)** · Schema: 02-epics-und-schema.md, ADR-0002, ADR-0003 · Grundlage: [Ökosystem-Konzept](../vision/oekosystem.md), [ADR-0026](../adr/0026-app-oekosystem.md)

Enthaltenes Epic: E30. Keine Story enthält eine KI-Funktion; Beiträge des KI-Pakets zu Apps bräuchten eine eigene Änderung von ADR-0017 (ADR-0026 Nr. 7).

Entscheidungen des Auftraggebers vom 2026-11-18, die für alle Stories dieses Epics gelten:
- OE-05: E30 ist Teil des Backlogs. Der MVP-Kern nach ADR-0025 bleibt unverändert.
- OE-04: R2 enthält nur das Plattform-Fundament (gemeinsame Identität über OIDC, App-API `ltq_apps` mit Versionierung, signierte Webhooks, App-Registrierung je Instanz, Design-Paket, Entwicklerdoku soweit für das Fundament nötig). Alle eigenständigen Apps (A01 bis A15) liegen frühestens in R3; Integrationen, die bereits in bestehenden Stories geplant sind (z. B. BigBlueButton), bleiben dort.
- OE-01: Eine gemeinsame White-Label-Store-App für alle Mandanten in R3 (US-E30-013). Eine Store-App je Partner wird nicht weiterverfolgt; US-E04-010 bleibt Won't.
- OE-02: Eigenständige Apps außerhalb von Moodle sind intern (nicht öffentlich), wie das SaaS-Portal. Öffentlich bleiben alles, was als Moodle-Plugin oder mit dem Theme ausgeliefert wird (z. B. `local_ltqapps`, `theme_ltq` und die darin genutzten Teile von `ltq-design`, GPL-3.0-or-later), sowie SDKs und die öffentliche API-Beschreibung (Apache-2.0). Interne Apps enthalten keinen veränderten AGPL-Code. Selbsthosting und Datenexport (R-OS-04) funktionieren vollständig ohne die internen Apps; alle Lern- und Nachweisdaten liegen im LMS.

Komponente: Nur die erlaubten Werte Theme, Plugin, KI-Paket, SaaS. Interne Apps laufen unter SaaS, Moodle-seitige Teile unter Plugin, `ltq-design` unter Theme. Neue Komponentennamen folgen ADR-0011 und ADR-0026 Nr. 7.

Gemeinsame Annahmen für alle AK:
- Eine Fehlermeldung gilt als verständlich, wenn sie (1) in der Sprache der Oberfläche ohne Fehlercodes, Klassennamen oder Stacktraces formuliert ist, (2) die Ursache in einem Satz nennt, (3) eine nächste Handlung oder einen Kontakt nennt und (4) als Live-Region angesagt sowie dem auslösenden Feld per aria-describedby zugeordnet ist.

## E30: App-Ökosystem und Plattform-Fundament

Ziel: Eigenständige Apps rund um das LMS lassen sich je Instanz sicher registrieren, mit einer gemeinsamen Anmeldung je Mandant nutzen und nur über offene, versionierte Schnittstellen koppeln. Das LMS bleibt Quelle der Wahrheit für Lern- und Nachweisdaten, der Moodle-Kern bleibt unverändert, und ohne registrierte App verhält sich die Instanz wie ohne Ökosystem. R2 liefert das Fundament, die Apps folgen ab R3.

### US-E30-001: App-Registrierung je Instanz mit Freigabe der Datenflüsse
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich jede App vor der Aktivierung mit ihren Datenflüssen sehen und freigeben, damit nur Apps auf Daten meiner Instanz zugreifen, die ich kenne.
- **Priorität:** Must | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqapps
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given ein gültiges Manifest `ltq-app-manifest` When der Admin die App registriert Then zeigt die Instanz vor dem Speichern angeforderte Funktionen, Feldprofil, Webhook-Abonnements, Speicherort und Fristen in verständlicher Sprache an.
  - AK2: Given eine App fordert eine Funktion an, die die Instanz nicht bietet When das Manifest geprüft wird Then wird die Registrierung mit einer Meldung abgelehnt, die die fehlende Funktion nennt.
  - AK3: Given eine aktive App When der Admin sie abschaltet Then sind ihre Token sofort ungültig, ihre Abonnements pausiert und im LMS gehen keine Daten verloren.
  - AK4: Given keine App ist registriert When eine Seite der Instanz gerendert wird Then unterscheidet sich das DOM nicht von einer Referenz ohne `local_ltqapps`.
- **Hinweise:** Grundlage ADR-0026 Nr. 5. Fundament-Story nach OE-04. Feature-Schlüssel je App nach ADR-0013, Anzeige in der Erweiterungsübersicht (US-E28-010). Öffentliches Moodle-Plugin, GPL-3.0-or-later (OE-02). Bezug: US-E14-005, US-E28-004. Anforderungen: R-CC-02, R-CC-03, R-DS-01, R-OS-03.

### US-E30-002: Eine Anmeldung für LMS und alle Apps des Mandanten
- **Persona:** P01
- **Story:** Als Lernende möchte ich mich einmal anmelden und dann LMS und alle Apps meiner Organisation nutzen, damit ich nicht mehrere Konten verwalten muss.
- **Priorität:** Must | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator (OIDC-Konfiguration je Zelle), Kern: auth_oauth2 (Konfiguration)
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given ein Mandant mit eigenem OIDC- oder SAML-Anbieter und eine bestehende Sitzung der Lernenden beim Anbieter When sie eine aktivierte App und danach das LMS öffnet Then gelangt sie in beide ohne erneute Eingabe von Zugangsdaten.
  - AK2: Given eine Person ist in zwei Mandanten bekannt When sie sich in Mandant A anmeldet Then erhält keine App von Mandant A Daten oder Sitzungen aus Mandant B.
  - AK3: Given eine Person wird im LMS gesperrt When eine App danach in ihrem Namen eine Web-Service-Funktion aufruft Then lehnt die Instanz den Aufruf ab.
- **Hinweise:** Grundlage ADR-0026 Nr. 4. Fundament-Story nach OE-04; in R2 nachweisbar mit registrierten Integrationen und der Referenz-Integration aus der Entwicklerdoku (US-E30-007). Verknüpfung über `sub` und `idnumber` oder `uuid`, nie über die E-Mail-Adresse. Abmeldung in allen Apps zugleich setzt Single Logout des Anbieters voraus (Annahme, Testfall wie in US-E16-001). Bezug: US-E16-001, US-E16-002, US-E19-008. Anforderungen: R-SEC-01, R-OS-03, R-DS-03.

### US-E30-003: Identitätsdienst in der Zelle für Mandanten ohne eigenen Anbieter
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich für Mandanten ohne eigenen Identitätsanbieter einen Identitätsdienst in ihrer Zelle bereitstellen, damit Apps eine gemeinsame Anmeldung haben, ohne Konten mehrerer Kunden in einem Dienst zu halten.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator, ltq-identity (Keycloak je Zelle)
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given ein Mandant ohne eigenen Anbieter registriert die erste App mit Anmeldung (US-E30-001) When der Operator die Zelle abgleicht Then entsteht `ltq-identity` mit eigener Datenbank im Namespace der Instanz und das LMS ist als OIDC-Client eingerichtet.
  - AK2: Given bestehende Konten im LMS When `ltq-identity` aktiviert wird Then ist jedes aktive Konto mit derselben `idnumber` oder `uuid` übernommen, und Personen, deren Passwort nicht übernommen werden kann, erhalten vor der Umstellung eine Einladung zum Setzen eines Passworts; die Umstellung erfolgt erst nach Bestätigung durch den Instanz-Admin.
  - AK3: Given ein Zugriff aus einer anderen Zelle When er auf `ltq-identity` zielt Then scheitert er an NetworkPolicy und Zugangsdaten.
  - AK4: Given der Mandant entfernt alle Apps mit Anmeldung When der Operator abgleicht Then wird `ltq-identity` erst nach Rückumstellung des LMS auf lokale Anmeldung mit Einladung zum Setzen eines Passworts entfernt und das Löschprotokoll ergänzt.
- **Hinweise:** Grundlage ADR-0026 Nr. 4 (je Zelle; geteilter Dienst mit Realm je Mandant bleibt Rückfalloption, OE-03). Fundament-Story nach OE-04. Spike A-OE-01 vor Umsetzung. Bezug: US-E19-008, US-E20-008, US-E16-006. Anforderungen: R-DS-03, R-SEC-01, R-OS-02.

### US-E30-004: Signierte Webhooks für dokumentierte Ereignisse
- **Persona:** P10
- **Story:** Als Integrator möchte ich Ereignisse der Instanz als signierte Webhooks empfangen, damit meine App ohne ständiges Abfragen auf Änderungen reagiert.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqapps (Feature-Schlüssel webhooks)
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given eine registrierte App abonniert eine Ereignisklasse aus dem Katalog `ltq-events` When das Ereignis eintritt Then erhält die App innerhalb von 5 Minuten eine Nachricht im Format `ltq-webhook` 1.0.0 mit HMAC-SHA-256-Signatur und Zeitstempel.
  - AK2: Given die Nutzlast When sie geprüft wird Then enthält sie nur Kennungen, Zustände und Felder nach dem Schema des Katalogs, keine Namen, E-Mail-Adressen oder Freitexte.
  - AK3: Given das Ziel antwortet nicht When 24 Stunden Wiederholungen mit wachsendem Abstand erfolglos sind Then wird das Abonnement pausiert und der Admin benachrichtigt.
  - AK4: Given ein Ziel ist keine registrierte App oder liegt in der Kontrollebene When ein Abonnement angelegt werden soll Then wird es abgewiesen.
- **Hinweise:** Grundlage ADR-0026 Nr. 3; kein eigenes Plugin nach ADR-0011 Nr. 3. Fundament-Story nach OE-04. Zustellprotokoll ohne Nutzlast mit Frist über eine Aufbewahrungskategorie (US-E25-008). Bezug: US-E28-002, US-E28-011. Anforderungen: R-OS-03, R-DS-01, R-SEC-01, R-KI-10.

### US-E30-005: Nutzerbezogener API-Zugriff für Apps mit Feldprofil
- **Persona:** P10
- **Story:** Als Entwickler einer App möchte ich im Namen der angemeldeten Person auf freigegebene Web Services zugreifen, damit meine App nur sieht, was die Person im LMS sehen darf.
- **Priorität:** Must | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqapps (Dienst ltq_apps)
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given eine angemeldete Person und eine registrierte App When die App eine freigegebene Funktion aufruft Then prüft die Instanz Capability und Feature-Flag der Person und liefert nur Felder des Feldprofils der App.
  - AK2: Given die App ruft eine nicht freigegebene Funktion auf When der Aufruf eintrifft Then antwortet die Instanz mit einem definierten Fehlercode und protokolliert den Versuch.
  - AK3: Given eine Funktion wird inkompatibel geändert When ein neues Release erscheint Then bleibt die alte Funktion mindestens 6 Monate mit Abkündigungshinweis in OpenAPI erhalten.
- **Hinweise:** Grundlage ADR-0026 Nr. 3 und ADR-0024 Nr. 3 (Versionierung). Fundament-Story nach OE-04. Token-Fluss über den Kern-Mechanismus von tool_mobile (Spike A-OE-02), kein Kernpatch. Bezug: US-E28-004, US-E17-011. Anforderungen: R-CC-01, R-SEC-01, R-DS-01, R-OS-03.

### US-E30-006: Gemeinsames Design-System-Paket für Web und Mobile
- **Persona:** P10
- **Story:** Als Entwickler einer App möchte ich Tokens und Komponenten aus einem gemeinsamen Paket nutzen, damit meine App ohne eigene Gestaltung wie das LMS des Mandanten aussieht.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Theme
- **Modul:** ltq-design, theme_ltq
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given die Tokens des Themes When `ltq-design` gebaut wird Then entstehen CSS Custom Properties für Web und Werte für native Hüllen aus derselben DTCG-Quelle ohne manuelle Nachpflege.
  - AK2: Given ein Mandanten-Branding `ltq-branding` When eine App es zur Laufzeit lädt Then zeigt sie Logo, Farben und Schrift des Mandanten ohne neuen Build.
  - AK3: Given jede Komponente des Pakets When die CI läuft Then besteht sie automatische Prüfungen nach WCAG 2.2 AA in Light und Dark.
- **Hinweise:** Grundlage ADR-0026 Nr. 7 und ADR-0014. Fundament-Story nach OE-04. Die in `theme_ltq` genutzten Teile von `ltq-design` bleiben GPL-3.0-or-later und öffentlich (OE-02). Keine externen Schriften oder Icons (US-E19-007). Bezug: US-E12-001, US-E12-002, US-E12-012. Anforderungen: R-DES-01, R-DES-02, R-FX-01, R-A11Y-01.

### US-E30-007: Öffentliche Entwicklerdoku und API-Beschreibung des Fundaments
- **Persona:** P10
- **Story:** Als Integrator möchte ich App-API, Webhooks, App-Manifest und Anmeldung an einem Ort beschrieben finden, damit ich eine Integration gegen das Plattform-Fundament von [PRODUKTNAME] bauen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_ltqapidocs (Fundament-Schnittstellen)
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given ein Release der Suite When die Pipeline läuft Then veröffentlicht sie die OpenAPI-Beschreibung aus `tool_ltqapidocs` (US-E17-011) mit dem Dienst `ltq_apps`, den Ereigniskatalog und die Formate `ltq-webhook` und `ltq-app-manifest` aus dem Formatregister mit gleicher Version, ohne eine zweite API-Beschreibung zu pflegen.
  - AK2: Given die Anleitung zur Referenz-Integration When ein Entwickler sie gegen eine lokale Testinstanz mit synthetischen Testdaten aus `ltq-testdata` umsetzt Then sind Registrierung, Anmeldung über OIDC, ein Aufruf von `ltq_apps` und der Empfang eines signierten Webhooks in unter 1 Stunde nachvollzogen.
  - AK3: Given eine abgekündigte Funktion When die Entwicklerdoku sie anzeigt Then nennt sie Ersatzfunktion und Entfernungsdatum.
- **Hinweise:** Grundlage Konzept A12 und ADR-0026 Nr. 6. Fundament-Story nach OE-04; R2 enthält nur die Entwicklerdoku, die für das Fundament nötig ist. SDKs, Beispiel-App, API-Portal und Anleitungen zu einzelnen Apps folgen in R3 mit den ersten eigenständigen Apps; gehostete Sandbox mit US-E30-014 (R3). Ergänzt US-E17-011 nur um die Fundament-Schnittstellen und ihre Veröffentlichung. Die öffentliche API-Beschreibung und später die SDKs bleiben öffentlich unter Apache-2.0, damit das Ökosystem für Partner und Selbsthoster offen ist (OE-02); Doku CC-BY-SA-4.0 (ADR-0021). Bezug: US-E17-011, US-E29-015, US-E29-007. Anforderungen: R-OS-08, R-DOD-05, R-OS-03.

### US-E30-008: Apps im Kundenportal buchen und je Instanz aktivieren
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Apps im Kundenportal buchen und für meine Instanz aktivieren, damit ich keine eigene Installation brauche.
- **Priorität:** Should | **Release:** R3 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: Kontroll-API (intern), SaaS: ltq-operator
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given ein Kunde bucht eine App When die Buchung bestätigt ist Then ist die App innerhalb von 15 Minuten in der Instanz registriert und betriebsbereit.
  - AK2: Given eine App mit eigener Abrechnung When sie gebucht oder gekündigt wird Then erscheint sie als Add-on taggenau auf der nächsten Rechnung.
  - AK3: Given ein Partner-Mandant When der Partner Apps freigibt Then sieht der Endkunde nur die freigegebenen Apps zu den Partnerpreisen.
- **Hinweise:** Grundlage Konzept A04. App-Story nach OE-04, daher R3 mit den ersten eigenständigen Apps. Kein zweiter Provisionierungsweg (ADR-0020); Abrechnung über die Add-on-Mechanik aus US-E22-010. Bezug: US-E21-001, US-E22-010, US-E24-006. Anforderungen: R-PROD-01, R-PROD-02, R-PROD-04.

### US-E30-009: Export und Löschung über alle gebuchten Apps
- **Persona:** P09
- **Story:** Als Auditorin möchte ich, dass Datenexport, Auskunft und Löschung alle gebuchten Apps einschließen, damit Betroffenenrechte und Exit für das ganze Ökosystem nachweisbar sind.
- **Priorität:** Must | **Release:** R3 | **Komponente:** SaaS
- **Modul:** tool_ltqexport, local_ltqapps, SaaS: ltq-operator
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given eine Auskunftsanfrage im LMS When sie bearbeitet wird Then enthält das Ergebnis die Daten der Person aus allen aktiven Apps oder eine begründete Fehlmeldung je App.
  - AK2: Given eine Löschanfrage When sie im LMS abgeschlossen ist Then bestätigt jede App die Löschung innerhalb von 30 Tagen und das Löschprotokoll führt jede App einzeln.
  - AK3: Given ein Vollexport der Instanz When er erzeugt wird Then enthält er die Daten aller gebuchten Apps mit Manifest `ltq-export-manifest` und besteht den Rundlauftest.
  - AK4: Given eine Selbsthosting-Installation ohne interne Apps When ein Vollexport erzeugt und wieder eingespielt wird Then sind alle Lern- und Nachweisdaten vollständig enthalten.
- **Hinweise:** Grundlage Prinzipien LP-06 und LP-10. App-Story nach OE-04, daher R3. Selbsthosting und Datenexport funktionieren vollständig ohne die internen Apps; alle Lern- und Nachweisdaten liegen im LMS, Apps liefern nur eigene Fachdaten zu (OE-02). Bezug: US-E20-001, US-E20-005, US-E20-008, US-E19-006, US-E25-004. Anforderungen: R-DS-01, R-OS-04, R-DS-03.

### US-E30-010: Datenschutz- und Barrierefreiheitsangaben je App
- **Persona:** P09
- **Story:** Als Auditorin möchte ich je App Verarbeitungszwecke, Unterauftragsverarbeiter und eine Barrierefreiheitserklärung abrufen, damit ich jede App prüfen kann wie das LMS.
- **Priorität:** Must | **Release:** R3 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), local_ltqapps
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given eine gebuchte App When die Auditorin das Kundenportal öffnet Then findet sie AVV-Anhang, Verzeichniseintrag, Speicherort und Unterauftragsverarbeiter der App mit Änderungshistorie.
  - AK2: Given eine App When ein Release erscheint Then liegt eine aktuelle Barrierefreiheitserklärung nach WCAG 2.2 AA vor, für native Software zusätzlich nach EN 301 549.
  - AK3: Given eine App ohne gültige Angaben When sie aktiviert werden soll Then verweigert die Registrierung die Aktivierung.
- **Hinweise:** Grundlage Prinzipien LP-10 und LP-11. App-Story nach OE-04, daher R3; die Felder für diese Angaben im Manifest gehören bereits zu US-E30-001. Ergänzt AVV und Unterauftragsverarbeiterliste (US-E19-009, US-E19-017) um Einträge je App, keine zweite Ablage. Bezug: US-E19-009, US-E19-017, US-E18-005, US-E18-012, US-E25-005. Anforderungen: R-DS-03, R-A11Y-01, R-A11Y-04.

### US-E30-011: Apps in der Instanzzelle mit Update-Wellen betreiben
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Apps als Teil der Instanzzelle mit denselben Wellen, Backups und Rollbacks betreiben, damit Apps den Betrieb nicht gefährden.
- **Priorität:** Should | **Release:** R3 | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator, SaaS: Helm-Chart
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given eine Instanz mit Einträgen in `spec.apps` When eine Update-Welle läuft Then werden Apps nach dem LMS aktualisiert, mit eigenem Smoke-Test und automatischem Rollback bei Fehlern.
  - AK2: Given eine App mit eigener Datenbank When der Backup-Plan der Zelle läuft Then ist sie enthalten und der Restore-Test prüft sie.
  - AK3: Given eine Selbsthosting-Installation über das öffentliche Helm-Chart ohne `spec.apps` When Installation, Update und Restore laufen Then funktioniert das LMS vollständig ohne interne Apps, Operator und Kontrollebene.
- **Hinweise:** Grundlage ADR-0026 Nr. 9. App-Story nach OE-04, daher R3 mit den ersten eigenständigen Apps. Additive Änderung der CRD-Schemata (öffentlich, Apache-2.0); Unter-Charts interner Apps sind nicht öffentlich (OE-02). Bezug: US-E23-002, US-E23-003, US-E23-004, US-E23-005, US-E20-006. Anforderungen: R-PROD-04, R-OS-04, R-OS-02.

### US-E30-012: Neutrale Erweiterungspunkte in Apps
- **Persona:** P10
- **Story:** Als Entwickler eines optionalen Pakets möchte ich Beiträge in Apps über neutrale Registrierungspunkte einbringen, damit Apps ohne mein Paket unverändert bleiben.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Plugin
- **Modul:** ltq-design (Registrierungspunkte), local_ltqapps
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given keine Registrierung When eine App gerendert wird Then entsteht keine leere Region und kein Hinweis auf ein fehlendes Paket.
  - AK2: Given eine Registrierung wirft einen Fehler When die App rendert Then wird der Fehler mit Komponentenname protokolliert und die App vollständig angezeigt.
  - AK3: Given das Repository einer App When die CI läuft Then findet die statische Prüfung keinen Bezug auf ein bestimmtes optionales Paket.
- **Hinweise:** Grundlage ADR-0016 und ADR-0026 Nr. 7. App-Story nach OE-04, daher R3. Die Story enthält keine KI. Beiträge des KI-Pakets zu Apps bräuchten eine eigene Änderung von ADR-0017 (ADR-0026 Nr. 7). Bezug: US-E28-001, US-E28-009, US-E28-011. Anforderungen: R-KI-03, R-KI-06, R-CC-01.

### US-E30-013: Gemeinsame White-Label-Lern-App mit Mandantenwahl
- **Persona:** P01
- **Story:** Als Lernende möchte ich eine App aus dem Store installieren, meine Organisation wählen und danach deren Marke sehen, damit ich unterwegs zuverlässig lerne.
- **Priorität:** Could | **Release:** R3 | **Komponente:** SaaS
- **Modul:** ltq-app-lernen (intern, native Hülle um die Web-App), ltq-design
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given die App ist installiert When die Lernende eine Domain eingibt oder einen QR-Code scannt Then verbindet sich die App mit der Instanz und zeigt Logo, Farben und Namen des Mandanten, geladen zur Laufzeit ohne eigenen Build je Mandant.
  - AK2: Given Push ist aktiv When eine Frist in 24 Stunden abläuft Then erhält die Lernende eine Nachricht ohne Kursinhalt im Benachrichtigungstext, und der Zustelldienst ist in der Unterauftragsverarbeiterliste geführt.
  - AK3: Given das Gerät ist offline When die App gestartet wird Then erscheint eine gebrandete Offline-Seite mit Hinweis statt eines Fehlers.
  - AK4: Given ein neues Release der App When es veröffentlicht wird Then gibt es genau einen Store-Eintrag je Plattform, unabhängig von der Zahl der Mandanten und Partner.
  - AK5: Given eine Instanz ohne die App When eine Lernende die offizielle Moodle-App nutzt Then funktioniert sie weiterhin mit Branding und Plugins der Suite.
- **Hinweise:** **Entscheidung Auftraggeber 2026-11-18 (OE-01):** eine gemeinsame White-Label-Store-App für alle Mandanten in R3, Organisation per Domain oder QR-Code, Branding zur Laufzeit. Kein Fork der offiziellen Moodle-App. Eine Store-App je Partner wird nicht weiterverfolgt; US-E04-010 bleibt Won't. Interne App nach OE-02 ohne veränderten AGPL-Code. Offline-Lernen bleibt bei der offiziellen Moodle-App (US-E04-005, US-E04-006). App-Name hängt an OP-1.07. Bezug: US-E04-003, US-E04-004, US-E04-006, US-E04-007, US-E04-008, US-E04-010. Anforderungen: R-FX-01, R-A11Y-01, R-DS-01, R-PROD-10.

### US-E30-014: App-Verzeichnis mit Prüfkriterien für Partner-Apps
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich eigene Apps und Konnektoren in einem geprüften Verzeichnis anbieten, damit meine Kunden sie sicher aktivieren können.
- **Priorität:** Could | **Release:** R3 | **Komponente:** SaaS
- **Modul:** ltq-app-verzeichnis (intern), SaaS: Portal (intern)
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given eine eingereichte App When die Prüfung läuft Then werden Lizenz, SBOM, Datenschutzangaben, Barrierefreiheitserklärung und Vertragstests gegen die genutzten Web Services geprüft und das Ergebnis veröffentlicht.
  - AK2: Given eine geprüfte App wird wegen einer Schwachstelle gesperrt When Kunden sie aktiviert haben Then werden sie benachrichtigt und die App kann ohne Datenverlust im LMS abgeschaltet werden.
  - AK3: Given eine App enthält „Moodle“ im Namen When sie eingereicht wird Then wird sie abgewiesen.
- **Hinweise:** Grundlage Konzept A12 und OE-07. App-Story nach OE-04; frühestens R3, Umsetzung je nach Nachfrage aus E24 auch später (dann weiter als R3 geführt). Prüfkriterien analog ADR-0010. SDKs, Beispiel-App, API-Portal und Sandbox entstehen in R3 mit dem Verzeichnis (ADR-0026 Nr. 6, Konzept A12); SDKs und API-Beschreibung öffentlich unter Apache-2.0, Verzeichnis intern. Bezug: US-E30-007, US-E24-010, US-E29-003, US-E29-017. Anforderungen: R-OS-06, R-SEC-03, R-PROD-02, R-PROD-10.

### US-E30-015: Kennzahlen zur App-Nutzung ohne Personenbezug
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Aktivierung und Nutzung je App ohne Personenbezug messen, damit wir das Ökosystem steuern können, ohne Lernende zu beobachten.
- **Priorität:** Could | **Release:** R3 | **Komponente:** SaaS
- **Modul:** tool_ltqmetrics, SaaS: Monitoring und Logs
- **Herkunft:** abgeleitet aus Vision Ökosystem (ADR-0026)
- **Akzeptanzkriterien:**
  - AK1: Given Apps sind aktiv When der Metrik-Endpunkt abgefragt wird Then liefert er je App aktive Personen in 30 Tagen nur als Zahl je Instanz, ohne Kennungen.
  - AK2: Given eine Instanz mit weniger aktiven Personen als die Mindestgruppengröße When die Kennzahl gebildet wird Then wird sie nicht ausgewiesen.
  - AK3: Given ein Kunde When er die Nutzungsübersicht im Kundenportal (US-E22-008) öffnet Then sieht er dieselben Kennzahlen für seine Instanzen.
- **Hinweise:** Grundlage Konzept Abschnitt 7.4. App-Story nach OE-04, daher R3. Mindestgruppengröße wie US-E10-004. Bezug: US-E23-001, US-E22-008. Anforderungen: R-DS-01, R-PROD-04.
