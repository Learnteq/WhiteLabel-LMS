# Phase 1: User Stories E16 bis E29 (Verwalten, Querschnitt, Betreiben, Prüfen)

Stand: 2026-11-07 · Herkunft aller Stories: **abgeleitet** (Validierung offen, OP-1.01) · Schema: 02-epics-und-schema.md, ADR-0002, ADR-0003

Enthaltene Epics: E16, E18, E19, E20, E21, E22, E23, E24, E29. In E16 bis E20 und E29 keine KI-Funktionen; E19 regelt lediglich die Sperre der Kern-KI ohne KI-Paket (US-E19-014). KI erscheint nur in E22 als separat buchbares Add-on und in E29 als zweiter Testlauf mit KI-Paket.

Gemeinsame Annahmen für alle AK:
- Eine Fehlermeldung gilt als verständlich, wenn sie (1) in der Sprache der Oberfläche ohne Fehlercodes, Klassennamen oder Stacktraces formuliert ist, (2) die Ursache in einem Satz nennt, (3) eine nächste Handlung oder einen Kontakt nennt und (4) als Live-Region angesagt sowie dem auslösenden Feld per aria-describedby zugeordnet ist.
- „Kernseiten“ und „Referenzseiten“ meinen die versionierte Liste docs/qa/referenzseiten.md (siehe US-E18-001/AK5).

## E16: Authentifizierung, Einschreibung, E-Commerce

Ziel: Kundeninstanzen binden ihre Identitätsquellen ohne Programmierung an und bringen Lernende über Registrierung, Einschreibung oder Kauf in höchstens 3 Schritten in den Kurs. Alle Wege nutzen Moodle-Standard-Subsysteme (Auth-, Enrol- und Payment-Plugins).

### US-E16-001: Single Sign-on über SAML2
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich die Instanz per SAML2 an den Identity Provider meiner Organisation (z. B. Shibboleth/DFN-AAI, ADFS, Keycloak) anbinden, damit Nutzende sich mit ihrem bestehenden Konto anmelden.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqsso, auth_saml2
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine gültige IdP-Metadaten-URL, When die Admin sie im Assistenten einträgt und speichert, Then sind SP-Metadaten unter einer festen URL abrufbar und ein Testlogin gelingt in höchstens 5 Minuten Einrichtungszeit.
  - AK2: Given ein Attribut-Mapping für E-Mail, Vorname, Nachname und eine Gruppenzugehörigkeit, When sich ein neuer Nutzer erstmals anmeldet, Then wird das Konto mit genau diesen Werten angelegt und die Gruppe einer Kohorte zugeordnet.
  - AK3: Given SAML2 ist aktiv, When eine Assertion unsigniert, abgelaufen oder für eine fremde Audience ausgestellt ist, Then wird die Anmeldung abgelehnt und ein Ereignis im Log geschrieben (ASVS 5.0, Kapitel V6 und V7).
- **Hinweise:** DFN-AAI-Föderationsmetadaten für Hochschulkunden; Single Logout als eigener Testfall. Anforderungen: R-OS-03, R-SEC-01.

### US-E16-002: Single Sign-on über OpenID Connect
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich OIDC-Provider (z. B. Keycloak, Entra ID, Nextcloud) konfigurieren, damit auch Organisationen ohne SAML-Infrastruktur SSO nutzen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqsso, Kern: auth_oauth2 (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Discovery-URL, Client-ID und Client-Secret, When die Admin den Provider speichert, Then werden Endpunkte automatisch übernommen und der Login-Button erscheint auf der Anmeldeseite.
  - AK2: Given ein Login-Flow, When der Provider antwortet, Then nutzt der Flow Authorization Code mit PKCE und validiert state, nonce und Token-Signatur; manipulierte Werte führen zur Ablehnung.
  - AK3: Given ein Nutzer ist per OIDC angemeldet, When er sich in der Instanz abmeldet, Then wird die Sitzung serverseitig beendet und optional RP-initiated Logout beim Provider ausgelöst.
- **Hinweise:** Anforderungen: R-OS-03, R-SEC-01.

### US-E16-003: LDAP- und Active-Directory-Synchronisation
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Nutzerkonten und Gruppen aus LDAP oder Active Directory synchronisieren, damit Ein- und Austritte ohne Handarbeit abgebildet werden.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** Kern: auth_ldap (Konfiguration), Kohorten-Sync (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine LDAPS-Verbindung (Port 636 oder StartTLS), When die Admin den Verbindungstest ausführt, Then zeigt das System Erfolg oder eine konkrete Fehlermeldung (Zertifikat, Bind, Suchbasis); unverschlüsselte Verbindungen sind nicht speicherbar.
  - AK2: Given 10.000 Verzeichniseinträge, When der nächtliche Sync läuft, Then ist er in unter 15 Minuten abgeschlossen und neue, geänderte und deaktivierte Konten sind im Bericht ausgewiesen.
  - AK3: Given ein Konto ist im Verzeichnis entfernt, When der Sync läuft, Then wird das Konto gesperrt, nicht gelöscht, und Bewertungsdaten bleiben erhalten.
- **Hinweise:** Für SaaS nur, wenn das Verzeichnis aus dem Rechenzentrum erreichbar ist; sonst SAML2/OIDC empfehlen. Anforderungen: R-SEC-01, R-UX-01.

### US-E16-004: Selbstregistrierung mit Double-Opt-in und Domain-Regeln
- **Persona:** P01
- **Story:** Als Lernende möchte ich mich selbst registrieren können, wenn die Instanz das erlaubt, damit ich ohne Wartezeit auf eine Admin starten kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, theme_ltq, Kern: auth_email (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Selbstregistrierung ist aktiv, When eine Person das Formular absendet, Then erhält sie eine Bestätigungsmail und das Konto ist erst nach Klick auf den Link (gültig 24 h) nutzbar.
  - AK2: Given eine Domain-Allowlist (z. B. firma.de), When eine Adresse einer anderen Domain registriert wird, Then wird die Registrierung abgelehnt; die Meldung nennt die zulässigen Domains und ist dem E-Mail-Feld per aria-describedby zugeordnet.
  - AK3: Given das Registrierungsformular, When 20 Anfragen pro Minute von einer IP eingehen, Then greift Rate-Limiting und ein datenschutzfreundliches Captcha ohne externen Dienst.
  - AK4: Given das Formular, When es mit axe geprüft wird, Then gibt es 0 Verstöße und alle Pflichtfelder haben programmatisch verknüpfte Fehlermeldungen.
  - AK5: Given das Registrierungsformular, When es angezeigt wird, Then fragt es höchstens Vorname, Nachname, E-Mail und Passwort ab.
- **Hinweise:** Einwilligungen bei der Selbstregistrierung (tool_policy) regelt US-E01-004; Altersgrenze US-E16-012. Anforderungen: R-DS-01, R-SEC-01, R-DS-02, R-A11Y-01.

### US-E16-005: Vereinfachte Einschreibemethoden
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Selbsteinschreibung mit Schlüssel, Kohorten-, Meta- und Gasteinschreibung über eine gemeinsame Oberfläche einrichten, damit ich nicht zwischen Einzelseiten je Methode wechseln muss.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqenrol
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs, When die Admin eine Methode im Assistenten wählt, Then ist sie in höchstens 3 Klicks aktiv und in den Core-Einschreibemethoden des Kurses identisch sichtbar.
  - AK2: Given eine Kohorteneinschreibung, When ein Nutzer der Kohorte hinzugefügt wird, Then ist er innerhalb von 5 Minuten im Kurs eingeschrieben.
  - AK3: Given das Plugin wird deinstalliert, When die Kurse geprüft werden, Then bleiben alle Einschreibungen unverändert erhalten, weil nur Core-Methoden genutzt wurden.
- **Hinweise:** Anforderungen: R-UX-01, R-CC-03.

### US-E16-006: Mehr-Faktor-Authentifizierung für privilegierte Rollen
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich MFA für Admins und Managerrollen erzwingen und für alle anderen anbieten, damit kompromittierte Passwörter keinen Vollzugriff ermöglichen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** factor_ltqrecovery, local_ltqsso, tool_ltqpresets, Kern: tool_mfa (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Sicherheits-Preset ist aktiv, When sich ein Admin ohne zweiten Faktor anmeldet, Then wird er zur Einrichtung von TOTP oder WebAuthn gezwungen, bevor er eine Admin-Seite erreicht.
  - AK2: Given ein Nutzer verliert seinen Faktor, When er Wiederherstellungscodes nutzt, Then ist jeder Code genau einmal gültig und die Nutzung wird protokolliert.
  - AK3: Given SSO per SAML2/OIDC, When der IdP MFA bereits nachweist (AuthnContext/acr), Then wird kein zweiter lokaler Faktor verlangt.
- **Hinweise:** Anforderungen: R-SEC-01.

### US-E16-007: Kursverkauf mit EU-Zahlungsanbietern
- **Persona:** P01
- **Story:** Als Lernende möchte ich einen kostenpflichtigen Kurs mit SEPA, Kreditkarte oder lokalen Verfahren bezahlen und sofort eingeschrieben werden, damit ich ohne Medienbruch starte.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqshop (nur falls Upstream-Beitrag scheitert), local_shopping_cart, Kern: core_payment (Konfiguration), paygw-Plugins (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs mit Preis und aktivem Zahlungsgateway, When die Zahlung erfolgreich bestätigt ist (Webhook), Then ist die Lernende innerhalb von 60 Sekunden eingeschrieben.
  - AK2: Given eine abgebrochene oder fehlgeschlagene Zahlung, When die Lernende zurückkehrt, Then erfolgt keine Einschreibung und eine erneute Zahlung ist möglich.
  - AK3: Given der Checkout, When er geprüft wird, Then werden keine Kartendaten in der Instanz verarbeitet (Weiterleitung oder gehostetes Feld beim PSP) und der PSP hat Sitz und Verarbeitung in der EU.
- **Hinweise:** Auswahl der PSP ist geschäftsstrategisch (Gebühren, Vertragspartner, Partnermodell E24). Anforderungen: R-CC-01, R-SEC-01.

### US-E16-008: Rechnungen, Gutscheine und Steuersätze im Kursverkauf
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Gutscheincodes, Steuersätze nach Land und automatische Rechnungen für Kurskäufe einstellen, damit der Kursverkauf buchhalterisch sauber ist.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqshop (nur falls Upstream-Beitrag scheitert), local_shopping_cart
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Gutschein mit 20 % und Ablaufdatum, When er vor Ablauf eingelöst wird, Then reduziert sich der Preis korrekt und nach Ablauf wird er abgelehnt.
  - AK2: Given ein Kauf durch eine Privatperson aus Österreich, When die Rechnung erzeugt wird, Then enthält sie den österreichischen Steuersatz (OSS) und eine fortlaufende Rechnungsnummer.
  - AK3: Given ein Kauf, When die Rechnung erzeugt ist, Then ist sie als PDF/A im Nutzerprofil abrufbar und im Privacy-Export enthalten.
- **Hinweise:** Anforderungen: R-CC-01, R-DS-01.

### US-E16-009: Warteliste bei begrenzten Plätzen
- **Persona:** P01
- **Story:** Als Lernende möchte ich mich bei vollem Kurs auf eine Warteliste setzen, damit ich bei frei werdenden Plätzen automatisch nachrücke.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** enrol_ltqwaitlist (Eigenentwicklung, entschieden in OP-5.MA-05)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs mit 20 Plätzen ist voll, When eine weitere Person sich einschreiben will, Then wird sie mit Position auf die Warteliste gesetzt.
  - AK2: Given ein Platz wird frei, When der Cron-Lauf erfolgt, Then rückt die erste Person nach und erhält innerhalb von 15 Minuten eine Benachrichtigung.
- **Hinweise:** Anforderungen: R-UX-01.

### US-E16-010: Automatische Nutzerbereitstellung über SCIM 2.0
- **Persona:** P10
- **Story:** Als Integrator möchte ich Nutzer und Gruppen per SCIM 2.0 aus dem Identity Provider bereitstellen, damit Konten vor dem ersten Login existieren und Austritte sofort wirken.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Plugin
- **Modul:** tool_ltqscim
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein SCIM-Client mit Bearer-Token, When er einen User per POST anlegt, Then existiert das Konto und die Antwort entspricht RFC 7643/7644.
  - AK2: Given ein User wird per PATCH auf active=false gesetzt, When er sich anmelden will, Then wird der Login abgelehnt und laufende Sitzungen sind beendet.
- **Hinweise:** Anforderungen: R-OS-03, R-SEC-01.

### US-E16-011: Login über Social-Media-Konten großer US-Plattformen
- **Persona:** P01
- **Story:** Als Lernende möchte ich mich mit Google-, Facebook- oder Apple-Konto anmelden, damit ich kein eigenes Passwort brauche.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Plugin
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Standard-Presets, When sie ausgeliefert werden, Then ist kein Social-Login vorkonfiguriert.
- **Hinweise:** Begründung: widerspricht der Souveränitäts-Positionierung (Drittlandtransfer, Tracking). Technisch bleibt jeder OIDC-Provider über US-E16-002 konfigurierbar, wenn ein Kunde das eigenverantwortlich will.

### US-E16-012: Altersgrenze für die digitale Einwilligung
- **Persona:** P06
- **Story:** Als Instanz-Admin einer Schule oder eines Jugendbildungsträgers möchte ich bei der Selbstregistrierung eine Altersgrenze für die digitale Einwilligung durchsetzen, damit Minderjährige nur mit Zustimmung ihrer Erziehungsberechtigten ein Konto erhalten.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: auth_email (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Starter-Site Schule ist installiert, When die Instanz bereitgestellt wird, Then ist die Selbstregistrierung standardmäßig ausgeschaltet.
  - AK2: Given die Starter-Site Schule ist installiert, When die Selbstregistrierung aktiviert wird, Then ist die Core-Prüfung der digitalen Volljährigkeit eingeschaltet. Die Altersgrenze ist für DE auf 16 Jahre und für AT auf 14 Jahre voreingestellt und je Land änderbar.
  - AK3: Given eine Person gibt ein Alter unter der Grenze an, When sie die Registrierung fortsetzen will, Then wird kein Konto angelegt. Sie sieht den Hinweistext aus der Konfiguration mit dem in der Instanz hinterlegten Kontaktweg für die Zustimmung der Erziehungsberechtigten.
  - AK4: Given die Altersangabe, When sie verarbeitet wird, Then wird kein Geburtsdatum im Nutzerprofil gespeichert.
- **Hinweise:** Reine Konfiguration als Preset, keine Core-Änderung. Bezug US-E01-004, US-E16-004, US-E12-007. In Schulen ist die Kontoanlage über die Schulverwaltung oder OneRoster (US-E17-007) der Regelweg. Art. 8 DSGVO. Anforderungen: R-PROD-09, R-DS-01.

### US-E16-013: Lesender Zugang für Erziehungsberechtigte
- **Persona:** P06
- **Story:** Als Instanz-Admin einer Schule möchte ich Erziehungsberechtigten einen lesenden Zugang zu Fristen, Abgabestatus und freigegebenen Rückmeldungen ihres Kindes geben, damit sie ihr Kind unterstützen können, ohne Kursinhalte oder Daten anderer Lernender zu sehen.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Person ist über die Core-Rollenzuweisung im Nutzerkontext als erziehungsberechtigt für eine Lernende eingetragen, When sie sich anmeldet, Then sieht sie für dieses Kind Fristen, Abgabestatus und freigegebene Noten, aber keine Forenbeiträge und keine Daten anderer Lernender.
  - AK2: Given eine Person ohne Zuordnung ruft die Seite des Kindes direkt per URL auf, When die Seite lädt, Then wird der Zugriff verweigert und im Log protokolliert.
  - AK3: Given OneRoster (US-E17-007) ist aktiv und liefert eine Elternbeziehung, When die Synchronisation läuft, Then wird die Zuordnung angelegt und bei Wegfall der Beziehung entfernt; ohne OneRoster erfolgt die Zuordnung manuell oder per CSV.
  - AK4: Given die Lernende wird laut Geburtsdatum aus der Nutzerquelle volljährig, When der nächtliche Task läuft, Then wird die Zuordnung beendet und die Lernende benachrichtigt.
  - AK5: Given das Feature-Flag ist aus, When die Rolle zugewiesen ist, Then hat sie keine Rechte und es entsteht kein Fehler.
- **Hinweise:** Core-Funktion konfigurieren (Rollenzuweisung im Nutzerkontext, Block Mentees). In 01-personas.md die Nebenpersona "Erziehungsberechtigte" ergänzen. Bezug US-E12-007. Anforderungen: R-PROD-09.

### US-E16-014: Führungsbeziehung aus der Nutzerquelle übernehmen
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich die Zuordnung von Mitarbeitenden zu ihrer Führungskraft automatisch aus SSO, Verzeichnis oder CSV übernehmen, damit Team-Sicht und Eskalationen ohne Handpflege stimmen.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqsso, local_ltqteamview, auth_saml2
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Attribut-Mapping für das Vorgesetzten-Attribut (z. B. manager aus LDAP oder ein SAML- oder OIDC-Claim), When der Sync läuft oder sich jemand anmeldet, Then wird das Profilfeld "Vorgesetzte(r)" gesetzt, daraus die Rollenzuweisung der Führungskraft im Nutzerkontext abgeleitet, und eine geänderte Zuordnung ersetzt die alte im selben Lauf.
  - AK2: Given eine CSV-Datei mit Personalnummer und Personalnummer der Führungskraft, When sie importiert wird, Then werden die Zuordnungen angelegt und fehlerhafte Zeilen mit Zeilennummer und Grund gemeldet.
  - AK3: Given das Konto einer Führungskraft wird gesperrt, When der Sync läuft, Then werden ihre Rollenzuweisungen entfernt und ihre bisherigen Mitarbeitenden erscheinen im Bericht "Eskalation ohne Empfänger" (US-E11-005/AK3).
  - AK4: Given eine Person ohne Recht zur Nutzerverwaltung, When sie die Zuordnung ändern will, Then wird der Zugriff mangels Capability verweigert.
- **Hinweise:** Gemeinsame Zuordnungslogik für US-E10-003, US-E11-005 und US-E11-006; ergänzt US-E16-001/AK2 und US-E16-003. Es werden nur Core-Profilfelder und Core-Rollenzuweisungen genutzt, ein eigenes Organigramm-Datenmodell gibt es weder im MVP noch in R1.5 (Release dieser Story und von US-E10-003, US-E11-005, US-E11-006). Eine befristete Vertretung der Führungskraft ist als eigene Story für R2 vorgesehen und noch nicht erfasst. Anforderungen: R-PROD-09.

## E18: Barrierefreiheit

Ziel: Jede ausgelieferte Oberfläche erfüllt WCAG 2.2 AA, EN 301 549 und BITV 2.0, damit Kunden die Anforderungen aus BFSG und Landesrecht ohne Zusatzaufwand erfüllen. Barrierefreiheit wird automatisiert geprüft und als Erklärung nachweisbar.

### US-E18-001: WCAG 2.2 AA im Theme
- **Persona:** P01
- **Story:** Als Lernende möchte ich, dass alle Seiten des Themes WCAG 2.2 AA erfüllen, damit ich die Plattform unabhängig von Einschränkungen nutzen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die 30 Kernseiten gemäß docs/qa/referenzseiten.md (u. a. Dashboard, Kursseite, Aktivitäten, Bewertung, Profil, Admin), When axe-core in CI läuft, Then gibt es 0 Verstöße der Stufen critical und serious.
  - AK2: Given dieselben Seiten, When Lighthouse läuft, Then ist der Accessibility-Score mindestens 95 in Light und Dark Mode.
  - AK3: Given alle Farb-Tokens, When der Kontrast geprüft wird, Then erreichen Text 4,5:1, großer Text und UI-Komponenten 3:1.
  - AK4: Given die manuelle Prüfung nach BITV-Test-Prüfschritten, When ein externer Prüfer testet, Then sind alle Prüfschritte der Stufe AA erfüllt oder als begründete Ausnahme in der Erklärung (US-E18-005) dokumentiert.
  - AK5: Given die versionierte Liste docs/qa/referenzseiten.md mit den Kernseiten KS-01 bis KS-30 (je Seite URL-Muster, Rolle des Testnutzers und Testdatensatz), davon 20 als Referenzseiten [R] und 10 für den Screenshot-Vergleich [T] markiert, When axe-core, Lighthouse, Screenshot-Vergleich oder der Headless-Request-Test laufen, Then lesen sie die zu prüfenden Seiten ausschließlich aus dieser Liste, und jede Änderung der Liste erfolgt per Merge Request mit Begründung.
- **Hinweise:** Alle Stories, die von „Kernseiten“ oder „Referenzseiten“ sprechen, verweisen auf docs/qa/referenzseiten.md (30 Kernseiten KS-01 bis KS-30, davon 20 [R], 10 [T]). Plugin-Seiten mit eigener Oberfläche prüft US-E18-010. Anforderungen: R-A11Y-01, R-A11Y-02, R-DOD-02, R-DS-02, R-PERF-02.

### US-E18-002: Vollständige Tastaturbedienung
- **Persona:** P01
- **Story:** Als Lernende ohne Maus möchte ich alle Funktionen per Tastatur erreichen und den Fokus immer sehen, damit ich ohne Zeigegerät arbeiten kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given jede Kernseite gemäß docs/qa/referenzseiten.md, When sie nur mit Tab, Shift+Tab, Enter, Leertaste, Pfeiltasten und Esc bedient wird, Then sind alle Funktionen erreichbar und es gibt keine Tastaturfalle.
  - AK2: Given ein fokussiertes Element, When es den Fokus erhält, Then ist ein Fokusindikator mit mindestens 3:1 Kontrast sichtbar und wird nicht durch Sticky-Header oder Drawer verdeckt (WCAG 2.4.11).
  - AK3: Given jede Seite, When der erste Tab gedrückt wird, Then erscheint ein Sprunglink zum Hauptinhalt.
  - AK4: Given ein modaler Dialog wird geschlossen, When der Fokus zurückkehrt, Then liegt er auf dem auslösenden Element.
- **Hinweise:** Anforderungen: R-A11Y-02, R-A11Y-01.

### US-E18-003: Screenreader-Kompatibilität
- **Persona:** P01
- **Story:** Als blinde Lernende möchte ich die Plattform mit NVDA, JAWS, VoiceOver und TalkBack bedienen, damit ich Kurse selbstständig absolvieren kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die 10 Kernaufgaben (Login, Kurs öffnen, Aktivität abschließen, Abgabe hochladen, Test absolvieren, Nachricht senden, Bewertung ansehen, Zertifikat laden, Einstellungen ändern, Logout), When sie mit NVDA/Firefox, JAWS/Chrome, VoiceOver/Safari (macOS, iOS) und TalkBack/Chrome getestet werden, Then sind alle ohne sehende Hilfe lösbar.
  - AK2: Given dynamische Änderungen (Speichern, Fehler, Benachrichtigungen), When sie eintreten, Then werden sie über Live-Regionen angesagt.
  - AK3: Given jede Seite, When die Struktur geprüft wird, Then gibt es genau eine h1, eine lückenlose Überschriftenhierarchie und Landmarks für Kopf, Navigation, Hauptinhalt und Fuß.
- **Hinweise:** Testprotokoll je Release als Nachweis für E25. Anforderungen: R-A11Y-02, R-A11Y-01.

### US-E18-004: Zoom 400 % und Reflow
- **Persona:** P01
- **Story:** Als sehbehinderte Lernende möchte ich die Seite auf 400 % vergrößern, ohne horizontal scrollen zu müssen, damit ich Inhalte lesen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Viewport von 1280 px bei 400 % Zoom (entspricht 320 CSS px), When eine Kernseite gemäß docs/qa/referenzseiten.md angezeigt wird, Then gibt es kein horizontales Scrollen außer bei Datentabellen und Inhalten mit zweidimensionalem Layout (WCAG 1.4.10).
  - AK2: Given Textabstände nach WCAG 1.4.12 per Bookmarklet, When sie angewendet werden, Then wird kein Text abgeschnitten oder überlappt.
  - AK3: Given Browser-Textvergrößerung auf 200 %, When die Seite neu geladen ist, Then bleiben alle Bedienelemente nutzbar.
- **Hinweise:** Anforderungen: R-A11Y-02, R-A11Y-01.

### US-E18-005: Generierbare Barrierefreiheitserklärung
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich eine Barrierefreiheitserklärung nach BITV 2.0 und BFSG aus dem Prüfstand der Instanz erzeugen, damit ich die gesetzliche Pflicht ohne externe Hilfe erfülle.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqa11y
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die aktiven Plugins und der hinterlegte Prüfbericht des Releases, When die Admin die Erklärung erzeugt, Then enthält sie Konformitätsstatus, bekannte Einschränkungen je Komponente, Datum der Bewertung, Feedbackkontakt und Durchsetzungsverfahren (Schlichtungsstelle).
  - AK2: Given ein Plugin mit bekannter Einschränkung wird aktiviert, When die Erklärung neu erzeugt wird, Then erscheint die Einschränkung automatisch.
  - AK3: Given die Erklärung, When sie veröffentlicht ist, Then ist sie von jeder Seite über den Fußbereich in höchstens 1 Klick erreichbar und selbst WCAG-2.2-AA-konform.
- **Hinweise:** Mapping WCAG zu EN 301 549 Kapitel 9 bis 11 als Datenbasis; rechtliche Freigabe der Textbausteine durch Auftraggeber. Anforderungen: R-A11Y-04.

### US-E18-006: Feedbackkanal für Barrieren
- **Persona:** P01
- **Story:** Als Lernende möchte ich eine Barriere direkt von der betroffenen Seite melden, damit sie behoben wird und ich eine Antwort erhalte.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqa11y
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine beliebige Seite, When die Lernende „Barriere melden“ wählt, Then wird die URL automatisch übernommen und die Meldung an die hinterlegte Adresse gesendet.
  - AK2: Given eine Meldung, When sie eingeht, Then erhält die Meldende eine Eingangsbestätigung mit Vorgangsnummer innerhalb von 5 Minuten.
- **Hinweise:** Spam-Schutz für anonyme Meldungen ohne externe Dienste und ohne das reCAPTCHA des Kerns (OP-5.DA-09): Ratenbegrenzung je IP-Adresse und je Instanz, Honeypot-Feld, Zeitprüfung über signierten Zeitstempel, optional eine textbasierte Rechenaufgabe (Standard aus). Anforderungen: R-A11Y-04, R-A11Y-01.

### US-E18-007: Kontrastschutz im Builder
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich, dass der Builder unzureichende Farbkontraste verhindert, damit mein Branding barrierefrei bleibt.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Markenfarbe mit Kontrast unter 4,5:1 zum Hintergrund, When sie als Textfarbe gewählt wird, Then zeigt der Builder eine Warnung und schlägt die nächste konforme Abstufung vor.
  - AK2: Given eine nicht konforme Kombination aus Markenfarbe und Hintergrund, When die veröffentlichende Person veröffentlichen will, Then ist die Veröffentlichung blockiert, bis die Kombination korrigiert ist. Eine Ausnahme per Bestätigung gibt es nicht (siehe US-E13-009/AK2).
- **Hinweise:** Erweitert US-E13-009/AK2 um Markenfarben aus E15. Die Blockierregel aus US-E13-009 gilt unverändert. Anforderungen: R-A11Y-03, R-DES-01.

### US-E18-008: Leseerleichternde Schrift
- **Persona:** P01
- **Story:** Als Lernende möchte ich eine leseerleichternde Schrift einstellen, damit ich Texte leichter lesen kann.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Darstellungsmenü aus US-E01-008, When die Lernende eine leseerleichternde Schrift wählt, Then wird sie über Tokens auf allen Seiten angewendet.
  - AK2: Given alle Schriften, When sie geladen werden, Then stammen sie aus der Instanz selbst (kein externer Font-Dienst).
- **Hinweise:** Menü und Synchronisation in US-E01-008, reduzierte Bewegung in US-E12-004 (höchstens 0,01 s). Anforderungen: R-A11Y-02, R-DS-02, R-DES-02.

### US-E18-009: Barrierefreiheitsprüfung für Kursinhalte
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich vor der Veröffentlichung eine Prüfung meiner Inhalte auf fehlende Alternativtexte, falsche Überschriftenebenen und Videos ohne Untertitel erhalten, damit auch redaktionelle Inhalte konform sind.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** Content-A11y-Check (Erweiterung des TinyMCE-Accessibility-Checkers, Kursbericht) (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs mit 3 Bildern ohne Alternativtext, When die Autorin den Kursbericht öffnet, Then werden alle 3 mit direktem Link zur Bearbeitung aufgeführt.
  - AK2: Given ein Kurs ohne Befunde, When der Bericht läuft, Then zeigt er den Status „keine automatisch erkennbaren Barrieren“ mit Zeitstempel.
- **Hinweise:** Anforderungen: R-A11Y-03.

### US-E18-010: Barrierefreiheitstests für jedes Plugin in CI
- **Persona:** P10
- **Story:** Als Entwickler möchte ich, dass jedes Eigen-Plugin automatisierte axe- und Tastaturtests in der CI-Pipeline durchläuft, damit Regressionen nicht ausgeliefert werden.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Merge Request, When ein Plugin eine neue Seite oder Komponente einführt, Then schlägt die Pipeline fehl, wenn axe einen Verstoß critical oder serious meldet.
  - AK2: Given die Behat-Suite, When sie läuft, Then enthält jedes Plugin mindestens ein Szenario, das die Hauptfunktion nur per Tastatur bedient.
  - AK3: Given ein Plugin der Suite mit eigener Oberfläche, When die Pipeline läuft, Then prüft axe-core jede Seite des Plugins im Light Mode und im Dark Mode, meldet keinen Verstoß der Stufen serious oder critical, und eine Plugin-Seite ohne axe-Prüfung lässt den Merge Request fehlschlagen.
  - AK4: Given ein Release-Kandidat, When für jede neue oder geänderte Plugin-Seite die manuelle Prüfung nach BITV-Test durchgeführt wurde, Then liegt je Seite ein Prüfprotokoll mit dem Ergebnis jedes Prüfschritts vor; fehlt ein Protokoll, ist das Release blockiert.
- **Hinweise:** Teil der CI-Matrix aus US-E29-006. Gilt u. a. für Steuerkonsole, Einstellungsseiten, Kursreport, Team-Sicht, Audit-Zentrale, Lehrenden-Dashboard-Block und Regel-Editor. Anforderungen: R-DOD-02, R-A11Y-01, R-A11Y-02.

### US-E18-011: Systemtexte in Leichter Sprache
- **Persona:** P01
- **Story:** Als Lernende mit kognitiver Einschränkung möchte ich zentrale Systemtexte (Anmeldung, Navigation, Hilfe) in Leichter Sprache umschalten, damit ich die Plattform verstehe.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Plugin
- **Modul:** Sprachpaket de_ls über AMOS (keine eigene Komponente)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Sprachpaket ist installiert, When die Lernende „Leichte Sprache“ wählt, Then sind mindestens die 200 häufigsten Systemstrings übersetzt.
  - AK2: Given die Übersetzungen, When sie geprüft werden, Then sind sie von einer Prüfgruppe der Zielgruppe freigegeben und als geprüft markiert.
- **Hinweise:** Anforderungen: R-A11Y-01, R-FX-02.

### US-E18-012: Extern geprüfter Konformitätsbericht nach VPAT INT mit EN 301 549 je Hauptrelease
- **Persona:** P09
- **Story:** Als Auditorin möchte ich zu jedem Hauptrelease einen von einer unabhängigen Prüfstelle geprüften Konformitätsbericht im Format VPAT INT mit den Abschnitten EN 301 549 und WCAG 2.2 abrufen, damit ich die Barrierefreiheit für Vergaben öffentlicher Auftraggeber ohne eigene Prüfung belegen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** Release-Nachweise, Konformitätsbericht (Zuordnung offen)
- **Herkunft:** abgeleitet aus Phase 4 (L-F91)
- **Akzeptanzkriterien:**
  - AK1: Given ein Hauptrelease ist allgemein verfügbar, When 60 Kalendertage seit Verfügbarkeit vergangen sind, Then liegt ein Bericht im Format VPAT INT vor, der jedes Kriterium von WCAG 2.2 Stufe A und AA sowie jede anwendbare Anforderung von EN 301 549 Kapitel 9 bis 12 mit einer der Stufen „unterstützt“, „teilweise unterstützt“, „nicht unterstützt“ oder „nicht anwendbar“ und einer Begründung bewertet, und Release-Version, Prüfdatum, Prüfumfang (Kernseiten gemäß docs/qa/referenzseiten.md und aktive Eigen-Plugins) sowie Name der Prüfstelle nennt.
  - AK2: Given die beauftragte Prüfstelle, When der Bericht freigegeben wird, Then ist sie weder an Entwicklung noch an Betrieb von [PRODUKTNAME] beteiligt, ihre Unabhängigkeit ist im Bericht erklärt, und ein Bericht, der nur auf eigenen oder automatisierten Prüfungen beruht, wird nicht als extern geprüft veröffentlicht.
  - AK3: Given ein freigegebener Bericht, When er veröffentlicht wird, Then steht er als barrierefreies PDF (PDF/UA) und als HTML-Seite im Kundenportal und ohne Anmeldung auf der öffentlichen Website bereit, frühere Berichte bleiben je Release abrufbar, und die HTML-Seite erfüllt WCAG 2.2 AA (0 Verstöße critical oder serious in axe-core, vollständig per Tastatur und Screenreader bedienbar).
  - AK4: Given ein Kriterium ist mit „teilweise unterstützt“ oder „nicht unterstützt“ bewertet, When der Bericht veröffentlicht wird, Then enthält er je Abweichung einen Behebungsplan mit Maßnahme, Zielrelease und Termin, und die Abweichung erscheint als bekannte Einschränkung in der generierbaren Barrierefreiheitserklärung (US-E18-005); fehlt für eine Abweichung der Behebungsplan, wird der Bericht nicht veröffentlicht.
- **Hinweise:** Lücke L-F91 (Feature F91), deckt die regelmäßige externe Prüfung je Release (F92) mit ab. Der Bericht ergänzt die automatisierten Nachweise je Release aus US-E25-005 und liefert den hinterlegten Prüfbericht für US-E18-005/AK1; die manuelle Prüfung nach BITV-Test aus US-E18-001/AK4 und US-E18-010/AK4 dient als Vorarbeit. Hauptrelease im Sinne der Versionierung aus US-E29-005. Verwandt: US-E25-005, US-E18-005, US-E18-001, US-E18-010, US-E19-011, US-E29-005. Anforderungen: R-A11Y-01, R-A11Y-04, R-DOD-02.

## E19: Sicherheit und Datenschutz

Ziel: Plattform und Plugin-Suite erfüllen OWASP ASVS Level 2 und DSGVO by design, nachweisbar für Kunden und Auditoren. Es fließen keine Daten an Dritte, die nicht im AVV benannt sind.

### US-E19-001: OWASP ASVS Level 2 als Abnahmekriterium
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich jede Eigenentwicklung und die SaaS-Schicht gegen OWASP ASVS Level 2 prüfen, damit das Sicherheitsniveau messbar und vergleichbar ist.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** ltq-ci (Security-Prüfkatalog, ASVS-Matrix), Prozess Security-Review (US-E19-013)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die ASVS-L2-Kontrollen, When ein Release freigegeben wird, Then liegt eine Matrix mit Status je Kontrolle (erfüllt, nicht anwendbar mit Begründung, offen mit Ticket) vor.
  - AK2: Given eine offene L2-Kontrolle nach OWASP ASVS 5.0 aus V1 (Kodierung und Bereinigung), V2 (Validierung und Geschäftslogik), V6 (Authentifizierung), V7 (Sitzungen) oder V8 (Autorisierung), When das Release ansteht, Then wird es blockiert.
  - AK3: Given die Matrix, When ein Kunde sie anfordert, Then ist sie als PDF aus dem Kundenportal abrufbar.
- **Hinweise:** Maßstab ist OWASP ASVS 5.0 Level 2; die release-blockierenden Kapitel folgen ADR-0022 (OP-5.SP-10). Anforderungen: R-SEC-01.

### US-E19-002: Content Security Policy ohne Inline-Skripte im Eigencode
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich, dass Theme und Plugins keine Inline-Skripte und Inline-Event-Handler erzeugen und eine restriktive CSP ausgeliefert wird, damit XSS-Angriffe wirkungslos werden.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq, SaaS: Plattform-Grundlage
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Quellcode von Theme und Eigen-Plugins, When der CI-Linter läuft, Then findet er 0 Vorkommen von script-Tags mit Inhalt, on*-Attributen und javascript:-URLs.
  - AK2: Given eine Instanz, When ein Aufruf einer Kernseite gemäß docs/qa/referenzseiten.md erfolgt, Then enthält die Antwort eine CSP mit default-src 'self', object-src 'none', frame-ancestors gemäß Mandantenkonfiguration und ohne externe Script-Quellen.
  - AK3: Given CSP-Verstöße im Report-Endpunkt, When sie ausgewertet werden, Then ist jeder verbleibende Verstoß einer Core-Ursache zugeordnet und in einer versionierten Ausnahmeliste mit Begründung dokumentiert.
- **Hinweise:** Moodle-Core erzeugt selbst Inline-Skripte (z. B. Konfigurationsobjekt, js_call_amd). Ohne Core-Änderung ist script-src ohne 'unsafe-inline' für Core-Seiten nicht vollständig erreichbar; Zielbild wird mit Upstream-Beiträgen verfolgt. Die Meldung der Core-Ursachen an Moodle upstream erfolgt über US-E29-009; die Abnahme dieser Story hängt davon nicht ab. Anforderungen: R-SEC-02, R-OS-07.

### US-E19-003: sesskey und Capability-Prüfung in allen Plugins
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich, dass jede zustandsändernde Aktion in Plugins sesskey und Capabilities prüft, damit CSRF und Rechteausweitung ausgeschlossen sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given jeder Endpunkt, der Daten ändert, When er ohne gültigen sesskey aufgerufen wird, Then lehnt er ab und ändert nichts (automatisierter Test je Endpunkt).
  - AK2: Given jede externe Funktion (Webservice), When ein Nutzer ohne die deklarierte Capability sie aufruft, Then wird eine Ausnahme ausgelöst und kein Datensatz geliefert.
  - AK3: Given jeder Datenbankzugriff, When die statische Analyse läuft, Then werden ausschließlich parametrisierte Moodle-DML-Aufrufe gefunden.
- **Hinweise:** Anforderungen: R-SEC-01.

### US-E19-004: security.txt und Responsible Disclosure
- **Persona:** P10
- **Story:** Als Sicherheitsforscher möchte ich einen klaren Meldeweg mit Reaktionszusagen finden, damit ich Schwachstellen vertraulich melden kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** ltq-advisories, SaaS: Plattform-Grundlage
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given jede Instanz und die Produktwebsite, When /.well-known/security.txt abgerufen wird, Then liefert sie Contact, Expires, Policy, Preferred-Languages und einen OpenPGP-Schlüssel gemäß RFC 9116.
  - AK2: Given eine Meldung, When sie eingeht, Then erhält der Melder eine Bestätigung in höchstens 2 Werktagen und eine Ersteinschätzung in höchstens 5 Werktagen.
  - AK3: Given eine bestätigte kritische Schwachstelle (CVSS ab 9,0), When sie behoben wird, Then ist der Fix in höchstens 7 Tagen in allen SaaS-Instanzen ausgerollt und ein Advisory veröffentlicht.
- **Hinweise:** Meldepflichten nach Cyber Resilience Act ab 2026 einplanen; Moodle-Core-Lücken an Moodle HQ melden. Anforderungen: R-SEC-04.

### US-E19-005: Kontinuierliche Schwachstellenscans
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Code, Abhängigkeiten, Container-Images und laufende Instanzen automatisch scannen, damit bekannte Schwachstellen vor Angreifern gefunden werden.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** ltq-ci, SaaS: Sicherheitsbetrieb
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given jeder Merge Request, When die Pipeline läuft, Then blockieren Befunde mit CVSS ab 7,0 in Abhängigkeiten oder Images den Merge.
  - AK2: Given die Produktions-Images, When täglich neu gescannt wird, Then entsteht für jeden neuen kritischen Befund innerhalb von 24 h ein Ticket mit Verantwortlichem.
  - AK3: Given eine Staging-Instanz je Release, When der wöchentliche DAST-Scan läuft, Then gibt es 0 Befunde der Stufe High ohne dokumentierte Risikoakzeptanz.
- **Hinweise:** Anforderungen: R-SEC-03.

### US-E19-006: Privacy Provider in jedem Plugin
- **Persona:** P09
- **Story:** Als Auditorin möchte ich, dass jedes Plugin seine personenbezogenen Daten über die Moodle Privacy API deklariert, exportiert und löscht, damit Betroffenenrechte vollständig erfüllt werden.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** ltq-devkit, Kern: tool_dataprivacy (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given jedes Eigen- und kuratierte Plugin, When der Privacy-Compliance-Check in CI läuft, Then implementiert es einen Provider (metadata und request oder null_provider mit Begründung).
  - AK2: Given ein Testnutzer mit Daten in allen Plugins, When ein Datenexport angefordert wird, Then enthält das Archiv Daten aus jedem Plugin mit Daten und wird in höchstens 24 h bereitgestellt.
  - AK3: Given eine Löschanfrage, When sie ausgeführt ist, Then findet eine Datenbanksuche nach Nutzer-ID und E-Mail in Plugin-Tabellen 0 Treffer außer gesetzlich begründeten, im Provider deklarierten Aufbewahrungen.
- **Hinweise:** Anforderungen: R-DS-01, R-DOD-03.

### US-E19-007: Keine externen CDNs, Fonts und Tracker
- **Persona:** P09
- **Story:** Als Auditorin möchte ich nachweisen, dass beim Seitenaufruf keine Verbindung zu Drittservern entsteht, damit keine personenbezogenen Daten ohne Rechtsgrundlage abfließen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq, tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Instanz mit Standard-Preset, When die 30 Kernseiten gemäß docs/qa/referenzseiten.md in einem Headless-Browser geladen werden, Then gehen 0 Requests an Hosts außerhalb der Instanzdomain und der im AVV benannten Dienste (z. B. BBB, Nextcloud des Betreibers).
  - AK2: Given das Theme, When es ausgeliefert wird, Then sind alle Fonts, Icons und Bibliotheken lokal gebündelt.
  - AK3: Given Core-Komponenten mit externer Standardquelle (z. B. MathJax), When das Preset angewendet wird, Then ist eine lokale Quelle konfiguriert.
- **Hinweise:** Eingebettete Fremdinhalte (z. B. Videoplattformen) nur über Zwei-Klick-Lösung; geprüft in demselben Test. Anforderungen: R-DS-02.

### US-E19-008: Mandantentrennung und Verschlüsselung
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich jede Instanz in eigener Datenbank, eigenem Speicher und eigenem Namespace mit Verschlüsselung in Transit und at rest betreiben, damit kein Mandant auf Daten eines anderen zugreifen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator, SaaS: Plattform-Grundlage
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given zwei Instanzen, When aus einem Pod von Instanz A eine Verbindung zu Datenbank, Redis oder Speicher von Instanz B versucht wird, Then wird sie durch NetworkPolicy und eigene Zugangsdaten abgewiesen (automatisierter Test je Welle).
  - AK2: Given jeder externe Endpunkt, When er geprüft wird, Then akzeptiert er nur TLS 1.2 oder höher und erreicht mindestens Note A im TLS-Test.
  - AK3: Given Datenbank-Volumes, moodledata und Backups, When die Konfiguration geprüft wird, Then sind sie mit AES-256 verschlüsselt und Schlüssel liegen getrennt von den Daten.
- **Hinweise:** Anforderungen: R-DS-03, R-SEC-01.

### US-E19-009: AVV und TOM im Kundenportal
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich AVV, TOM und die aktuelle Unterauftragsverarbeiterliste im Kundenportal abrufen und den AVV elektronisch abschließen, damit meine Organisation ohne Papierprozess datenschutzkonform startet.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Bestellung, When die Admin den AVV im Portal annimmt, Then wird eine PDF-Ausfertigung mit Zeitstempel und Version gespeichert und per E-Mail versandt.
  - AK2: Given eine Änderung der Unterauftragsverarbeiter, When sie veröffentlicht wird, Then werden alle Kunden mindestens 30 Tage vorher benachrichtigt und die Liste zeigt das Gültigkeitsdatum.
  - AK3: Given die TOM, When sie abgerufen werden, Then verweisen sie auf ASVS-Matrix (US-E19-001) und Backup-Konzept (US-E23-002) mit Stand des letzten Releases.
- **Hinweise:** AVV-Text und Unterauftragsverarbeiter-Strategie sind Auftraggeber-Entscheidung (rechtlich, geschäftsstrategisch). Voraussetzung für US-E21-001/AK4. Ohne abgeschlossenen AVV wird keine Instanz für personenbezogene Echtdaten freigegeben. Anforderungen: R-DS-03, R-PROD-01.

### US-E19-010: Sicherheitsrelevantes Audit-Log
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Anmeldungen, Rollenänderungen, Konfigurationsänderungen und Datenexporte in einem Log sehen, dessen Einträge Admins nicht löschen oder ändern können, damit ich Vorfälle nachvollziehen kann.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqaudit
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Rollenzuweisung als Manager, When sie erfolgt, Then erscheint innerhalb von 1 Minute ein Eintrag mit Akteur, Ziel, Zeit und IP.
  - AK2: Given das Log, When ein Admin versucht, Einträge über die Oberfläche oder Webservices zu löschen oder zu ändern, Then ist das nicht möglich; die Aufbewahrung folgt der Fristregel der Kategorie Audit-Protokoll aus US-E25-008 (Standard 3 Jahre).
- **Hinweise:** Kryptografischer Manipulationsschutz durch Hash-Verkettung folgt in US-E25-010 (R2). Plattformlogs aus US-E23-008 sind eine eigene Kategorie mit eigener Frist. Anforderungen: R-SEC-01.

### US-E19-011: Externer Penetrationstest
- **Persona:** P09
- **Story:** Als Auditorin möchte ich einen jährlichen Penetrationstest durch einen unabhängigen Dienstleister mit Management-Summary einsehen, damit ich die Sicherheit ohne eigene Tests bewerten kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** Security-Programm (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kalenderjahr, When der Test abgeschlossen ist, Then liegt eine Summary mit Befundzahl je Schweregrad und Behebungsstatus im Kundenportal.
  - AK2: Given Befunde der Stufe High oder Critical, When der Bericht übergeben wird, Then sind sie innerhalb von 30 Tagen behoben und nachgetestet.
- **Hinweise:** Anforderungen: R-SEC-01, R-SEC-03.

### US-E19-012: Kundeneigene Schlüssel
- **Persona:** P06
- **Story:** Als Instanz-Admin eines Enterprise-Kunden möchte ich die Speicherverschlüsselung mit einem eigenen Schlüssel aus meinem KMS betreiben, damit ich den Zugriff jederzeit entziehen kann.
- **Priorität:** Could | **Release:** R3 | **Komponente:** SaaS
- **Modul:** SaaS: Plattform-Grundlage
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein hinterlegter Kundenschlüssel, When der Kunde ihn widerruft, Then ist die Instanz innerhalb von 15 Minuten nicht mehr lesbar und der Vorgang protokolliert.
  - AK2: Given eine Schlüsselrotation, When sie ausgelöst wird, Then läuft die Instanz ohne Ausfallzeit weiter.
- **Hinweise:** Anforderungen: R-DS-03, R-PROD-03.

### US-E19-013: Security-Review vor jedem Release
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich jedes Release vor der Freigabe durch ein dokumentiertes Security-Review prüfen lassen, damit Schwachstellen, die Scanner nicht finden, vor der Auslieferung erkannt werden.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Release-Kandidat, When die Freigabe beantragt wird, Then liegt ein Review-Protokoll vor mit Prüfer, der nicht Autor der Änderungen ist, geprüftem Diff seit dem letzten Release, Ergebnis der Moodle-Security-Checkliste (Capability-Prüfung, sesskey, Parametertypen, Ausgabe-Escaping, SQL-Platzhalter) und Verweis auf die ASVS-Matrix (US-E19-001).
  - AK2: Given ein offener Befund der Stufe hoch oder kritisch, When das Release ansteht, Then blockiert die Release-Pipeline die Freigabe.
  - AK3: Given eine Änderung an Authentifizierung, Rechteprüfung, Datei-Upload oder Web Services, When sie zusammengeführt werden soll, Then ist die Freigabe durch eine benannte Security-Reviewerin per Branch-Regel Pflicht.
  - AK4: Given ein Release, When die Auditorin (US-E25-001) Nachweise abruft, Then ist das Review-Protokoll abrufbar.
- **Hinweise:** Ergänzt US-E19-001 und US-E19-005 um die manuelle Prüfung. Anforderungen: R-SEC-03, R-DOD-03, R-SEC-01.

### US-E19-014: Kern-KI ohne KI-Paket deaktiviert und gesperrt
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich, dass die Provider und Placements des AI Subsystems im Moodle-Kern ohne gebuchtes Zusatzpaket deaktiviert und gegen Aktivierung gesperrt sind, damit niemand Funktionen künstlicher Intelligenz an der Governance vorbei nutzen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqconsole, tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine neu bereitgestellte Instanz ohne KI-Paket, When die Plugin-Übersicht geprüft wird, Then sind alle Plugins der Typen aiprovider und aiplacement deaktiviert und es ist keine Provider-Instanz angelegt.
  - AK2: Given eine Instanz ohne KI-Paket, When eine Admin versucht, einen KI-Provider oder ein KI-Placement des Kerns zu aktivieren, Then verhindert die erzwungene Konfiguration (forced_plugin_settings im Instanz-Deployment) die Aktivierung und die Einstellung bleibt unverändert, ohne einen Hinweis auf KI-Produkte anzuzeigen.
  - AK3: Given die Behat-Suite ohne KI-Paket, When alle Kernseiten geladen werden, Then erscheint kein KI-Bedienelement des Kerns und auch keine Richtlinienbestätigung des AI Subsystems.
  - AK4: Given eine Instanz ab Moodle 5.3 ohne KI-Paket, When eine Person mit der Rolle Lehrende den Kurs aufruft, Then ist der Kursbericht zur KI-Nutzung (report_aiusage) nicht erreichbar, weil das Rollenpreset die Capability report/aiusage:view entzieht; mit KI-Paket wird sie nur nach dokumentierter Freigabe nach US-E19-015 vergeben.
  - AK5: Given eine Instanz ohne KI-Paket, When die tägliche Betriebsprüfung läuft, Then meldet sie jede in der Tabelle ai_providers angelegte Provider-Instanz innerhalb von 24 Stunden an den Plattformbetrieb, weil Provider-Instanzen nicht per Konfiguration sperrbar sind.
- **Hinweise:** Verifiziert gegen den Kern 5.0 bis 5.3 in `docs/offene-punkte/op-1.05-kern-ki-und-analytics.md`: Sperre über Placements per forced_plugin_settings, Provider-Instanzen in der Datenbank, ab 5.1 Schalter je Kurs und Aktivität (enableaitools), ab 5.3 report_aiusage. Keine Core-Änderung, nur Konfiguration. Self-Hosting-Kunden erhalten dieselbe Sperre als Preset. Wer sie abschaltet, tut das laut Dokumentation in eigener Verantwortung. Bezug US-E22-009/AK1, US-E26-001, US-E29-008. Anforderungen: R-KI-01, R-KI-02, R-KI-03, R-KI-04, R-KI-06, R-DS-03.

### US-E19-015: Personenbezogene Auswertungen erst nach dokumentierter Freigabe
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Funktionen, die Lerndaten von Beschäftigten an Vorgesetzte oder Dritte zeigen, erst nach Hinterlegung einer Rechtsgrundlage oder Betriebsvereinbarung aktivieren können, damit Mitbestimmung und Datenschutz vor der ersten Nutzung erfüllt sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqconsole, local_ltqteamview
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine neue Instanz, When die Module Team-Sicht, Eskalation an Führungskraft und Rangliste geprüft werden, Then sind sie deaktiviert.
  - AK2: Given die Admin will eines dieser Module aktivieren, When kein Freigabedatensatz (Art der Grundlage, Datum, Dokumentverweis, Umfang der sichtbaren Felder) hinterlegt ist, Then ist die Aktivierung nicht möglich, und die Aktivierung wird im Änderungsprotokoll (US-E25-003) erfasst.
  - AK3: Given eine Mitarbeitende ist einer Führungskraft zugeordnet, When sie ihr Profil öffnet, Then sieht sie, welche Personen in welcher Rolle welche ihrer Lerndaten einsehen können.
  - AK4: Given der Freigabedatensatz legt sichtbare Felder fest, When die Team-Sicht geladen wird, Then zeigt sie keine anderen Felder.
- **Hinweise:** § 87 Abs. 1 Nr. 6 BetrVG, Art. 5, 13, 88 DSGVO, vorläufig, Prüfung in Phase 5. Für Schulen und Hochschulen gilt dieselbe Freigabe mit der Grundlage „Landesrecht oder Satzung“. Betrifft US-E08-007, US-E10-003, US-E11-005 und US-E11-006 (dort jeweils Aktivierung nur nach US-E19-015). Anforderungen: R-DS-01, R-CC-02.

### US-E19-016: Jugendschutz-Preset für Instanzen mit Minderjährigen
- **Persona:** P06
- **Story:** Als Instanz-Admin einer Schule möchte ich ein Jugendschutz-Preset mit sicheren Voreinstellungen aktivieren, damit minderjährige Lernende vor ungewollter Kontaktaufnahme, Bloßstellung und Veröffentlichung ihrer Daten geschützt sind.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Preset ist aktiv, When eine Lernende eine Direktnachricht schreiben will, Then kann sie nur Lehrenden ihrer Kurse und Mitgliedern ihrer Kursgruppen schreiben. Kursfremde Personen sind nicht als Empfänger auswählbar.
  - AK2: Given das Preset ist aktiv und die Funktion aus US-E08-009 ist installiert, When eine Lernende ein Badge oder Zertifikat öffentlich teilen will, Then ist die öffentliche Freigabe deaktiviert, bis eine Admin sie pro Kategorie freischaltet.
  - AK3: Given das Preset ist aktiv und die Rangliste aus US-E08-007 ist installiert, When eine Lehrkraft die Rangliste in einem Kurs aktivieren will, Then ist die Option nicht verfügbar.
  - AK4: Given das Preset ist aktiv, When eine kursfremde Person das Profil einer Lernenden aufruft, Then wird außer dem Namen kein Profilfeld angezeigt.
  - AK5: Given das Preset ist aktiv, When eine Lernende einen Forenbeitrag oder eine Nachricht als unangemessen meldet, Then erhalten die Lehrenden des Kurses eine Benachrichtigung mit Link, und die Meldung wird protokolliert.
  - AK6: Given das Preset wird deaktiviert, When die Admin die Einstellungen prüft, Then sind alle vorherigen Core-Einstellungen wiederhergestellt.
- **Hinweise:** Wird bei der Starter-Site Schule (US-E12-007) automatisch vorgeschlagen. Nur Core-Einstellungen und Capabilities (Messaging, Badge-Sichtbarkeit, Profilsichtbarkeit, Rollenrechte). Die technische Umsetzung von AK5 wird in Phase 2 bewertet. Bis dahin kann AK5 auf R2 verschoben werden, ohne dass AK1 bis AK4 entfallen. Bezug US-E08-011, US-E09-006, US-E09-008. Anforderungen: R-PROD-09, R-DS-01.

### US-E19-017: Öffentliche Unterauftragsverarbeiterliste mit Änderungshistorie
- **Persona:** P09
- **Story:** Als Auditorin oder Beschaffungsstelle möchte ich die Liste aller Unterauftragsverarbeiter vor Vertragsschluss öffentlich einsehen und Änderungen nachvollziehen, damit ich Datenschutz und Souveränität ohne Anfrage prüfen kann.
- **Priorität:** Should | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern)
- **Herkunft:** abgeleitet aus Phase 4 (L-F99)
- **Akzeptanzkriterien:**
  - AK1: Given die öffentliche Trust-Seite When sie ohne Anmeldung aufgerufen wird Then nennt sie je Unterauftragsverarbeiter Name, Sitz, Verarbeitungsort, Zweck, betroffene Leistungen und Rechtsgrundlage eines etwaigen Drittlandtransfers.
  - AK2: Given eine geplante Änderung der Liste When sie veröffentlicht wird Then steht sie mindestens 30 Tage vor Wirksamkeit mit Datum in der Änderungshistorie, und Bestandskunden erhalten eine Benachrichtigung entsprechend AVV.
  - AK3: Given ein Unterauftragsverarbeiter ist im KI-Add-on oder in optionalen Integrationen eingesetzt When die Liste angezeigt wird Then ist er dieser Leistung zugeordnet und nicht als Teil der Basispakete ausgewiesen.
  - AK4: Given die Seite When sie mit axe-core und per Tastatur geprüft wird Then gibt es 0 Verstöße der Stufen critical oder serious, und die Tabelle hat Spaltenüberschriften mit korrekter Zuordnung.
- **Hinweise:** Lücke L-F99. Ergänzt US-E19-009 (AVV im Kundenportal). Inhalt der Liste hängt an der Hosting-Entscheidung OP-4.05 und ADR-0019. Anforderungen: R-DS-03, R-OS-08, R-A11Y-01.

## E20: Datenportabilität und Exit

Ziel: Kunden können alle Daten (Kurse, Nutzer, Bewertungen, Konfiguration, Branding) jederzeit in offenen Formaten exportieren und bei jedem anderen Moodle-Betreiber oder selbst weiterbetreiben. Exit-Fähigkeit ist ein Verkaufsargument und wird regelmäßig getestet.

### US-E20-001: Vollexport der Instanz per Self-Service
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich einen vollständigen Export (Datenbank-Dump, moodledata, Plugin-Liste mit Versionen, Konfiguration, Branding) anstoßen, damit ich jederzeit über alle Daten verfüge.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** tool_ltqexport, SaaS: Portal (intern), SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Instanz bis 50 GB, When die Admin den Export anstößt, Then steht er innerhalb von 4 h als verschlüsselter Download mit Prüfsumme (SHA-256) bereit.
  - AK2: Given der Export, When er geöffnet wird, Then enthält er ein Manifest mit Moodle-Version, PHP-Version, Datenbanktyp, Plugin-Liste mit Versionen und Lizenz je Plugin.
  - AK3: Given ein Exportlink, When 7 Tage vergangen sind oder er einmal vollständig geladen wurde (konfigurierbar), Then ist er ungültig und die Datei gelöscht.
- **Hinweise:** Anforderungen: R-OS-04.

### US-E20-002: Massenexport von Kursen als Moodle-Backup
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich ausgewählte oder alle Kurse als Standard-Moodle-Backup (.mbz) exportieren, damit ich sie in jeder Moodle-Instanz wiederherstellen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqexport
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given 100 ausgewählte Kurse, When der Massenexport läuft, Then wird je Kurs eine .mbz-Datei erzeugt und der Fortschritt angezeigt, ohne dass die Oberfläche blockiert.
  - AK2: Given ein exportierter Kurs, When er in einer unveränderten Moodle-Instanz gleicher Version ohne Eigen-Plugins wiederhergestellt wird, Then sind alle Core-Aktivitäten, Inhalte und Dateien vollständig.
  - AK3: Given Aktivitäten aus Eigen-Plugins, When sie in einer Instanz ohne diese Plugins wiederhergestellt werden, Then bricht die Wiederherstellung nicht ab und das Protokoll listet die übersprungenen Elemente.
- **Hinweise:** Anforderungen: R-OS-04.

### US-E20-003: Export von Nutzern, Bewertungen und Nachweisen in offenen Formaten
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Nutzer, Einschreibungen, Bewertungen, Abschlüsse und Zertifikate als CSV und JSON exportieren, damit ich Nachweise unabhängig vom System archivieren kann.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** tool_ltqexport
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Instanz mit 5.000 Nutzern, When der Export gestartet wird, Then liegen getrennte Dateien für Nutzer, Einschreibungen, Bewertungen, Abschlüsse und Zertifikate mit dokumentiertem Schema innerhalb von 30 Minuten vor.
  - AK2: Given der Export, When er mit den Daten der Instanz verglichen wird, Then stimmen Datensatzzahlen und Endnoten zu 100 % überein.
  - AK3: Given ausgestellte Open Badges, When sie exportiert werden, Then sind sie als verifizierbare Open-Badges-3.0-Credentials enthalten.
- **Hinweise:** Anforderungen: R-OS-04, R-OS-03.

### US-E20-004: Branding und Theme-Konfiguration als portables Paket
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Branding, Tokens, Builder-Layouts und Starter-Site-Einstellungen als Paket exportieren und importieren, damit mein Erscheinungsbild bei jedem Betreiber mit dem GPL-Theme wiederherstellbar ist.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine gebrandete Instanz, When die Admin das Paket exportiert, Then enthält es Tokens als JSON, Logos und Bilder sowie Layouts in einem versionierten Schema.
  - AK2: Given das Paket, When es in eine frisch installierte Instanz mit demselben Theme (aus dem öffentlichen Repository) importiert wird, Then ist die visuelle Abweichung in einem Screenshot-Vergleich der 10 mit [T] markierten Kernseiten gemäß docs/qa/referenzseiten.md unter 1 %.
- **Hinweise:** Tokens werden in einem gemeinsamen, versionierten JSON-Schema exportiert. US-E20-004 nutzt dasselbe Token-Format wie US-E14-007; das DTCG-Format ergänzt US-E12-002 in R2. Anforderungen: R-OS-04, R-FX-03, R-FX-01.

### US-E20-005: Betreiberwechsel mit getestetem Exit-Pfad
- **Persona:** P10
- **Story:** Als Integrator möchte ich einen dokumentierten und getesteten Weg, eine Instanz bei einem anderen Moodle-Hoster oder im eigenen Rechenzentrum weiterzubetreiben, damit kein Lock-in entsteht.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** ltq-docs, ltq-ci, SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Vollexport (US-E20-001), When er nach Exit-Handbuch auf einer Standard-Linux-Umgebung mit offiziellen Moodle- und Plugin-Paketen eingespielt wird, Then läuft die Instanz mit allen Nutzern, Kursen und Bewertungen ohne Learnteq-Komponenten aus der SaaS-Schicht.
  - AK2: Given jedes Release, When der automatisierte Exit-Test läuft, Then besteht er; sonst ist das Release blockiert.
  - AK3: Given das Exit-Handbuch, When ein Integrator ohne Vorwissen es befolgt, Then ist der Umzug einer Instanz bis 10 GB an einem Arbeitstag abgeschlossen (Usability-Test mit 3 Personen).
- **Hinweise:** Voraussetzung: alle Eigen-Plugins und das Theme öffentlich unter GPL (US-E29-004). Anforderungen: R-OS-04.

### US-E20-006: Selbsthosting mit offiziellen Deployment-Artefakten
- **Persona:** P10
- **Story:** Als Integrator möchte ich die Plattform mit veröffentlichten Container-Images, Helm-Chart und Docker-Compose-Datei selbst betreiben, damit Enterprise- und On-Premise-Kunden denselben Stack nutzen.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Helm-Chart
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Server mit Docker, When der Integrator die Compose-Anleitung ausführt, Then läuft eine Instanz mit Theme und Plugin-Suite in unter 30 Minuten.
  - AK2: Given ein Kubernetes-Cluster, When das Helm-Chart installiert wird, Then sind Datenbank, Redis, Cron und Ingress konfigurierbar und alle Images stammen aus einer öffentlichen Registry mit SBOM.
  - AK3: Given die Doku, When ein Integrator sie befolgt, Then ist das Selbsthosting inklusive TLS und Backup in unter 1 Arbeitstag erreicht (Persona-Ziel P10).
- **Hinweise:** Anforderungen: R-OS-04, R-PROD-03, R-OS-02.

### US-E20-007: Migration einer bestehenden Moodle-Instanz in die SaaS
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich meine bestehende Moodle-Instanz (ab 4.1) in die SaaS übernehmen, damit ich ohne Neuanfang wechseln kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** Import-Assistent, Migrationsservice (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein hochgeladener Dump mit moodledata, When die Vorprüfung läuft, Then erhält die Admin innerhalb von 1 h einen Bericht zu Version, inkompatiblen Plugins und Upgrade-Pfad.
  - AK2: Given eine erfolgreiche Vorprüfung, When die Migration läuft, Then sind Nutzerzahl, Kurszahl und Bewertungsanzahl nach Migration identisch mit der Quelle.
- **Hinweise:** Anforderungen: R-PROD-01, R-OS-09.

### US-E20-008: Löschung nach Vertragsende mit Löschprotokoll
- **Persona:** P09
- **Story:** Als Auditorin möchte ich nach Vertragsende eine fristgerechte, vollständige Löschung aller Kundendaten einschließlich Backups mit Protokoll erhalten, damit die AVV-Pflichten nachweisbar erfüllt sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator, local_ltqplatform
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Kündigung, When das Vertragsende erreicht ist, Then bleibt die Instanz 30 Tage für den Export im Nur-Lese-Modus verfügbar und wird danach gelöscht.
  - AK2: Given die Löschung, When sie abgeschlossen ist, Then sind Namespace, Datenbank, Speicher, DNS-Einträge und Zertifikate entfernt und Backups spätestens nach Ablauf der dokumentierten Backup-Aufbewahrung (Standard 35 Tage) gelöscht.
  - AK3: Given die Löschung, When sie abgeschlossen ist, Then erhält der Kunde ein Löschprotokoll mit Zeitstempeln je Datenkategorie.
  - AK4: Given ein Löschschritt (Namespace, Datenbank, Speicher, DNS, Zertifikat oder Backup) schlägt fehl, When der Löschjob läuft, Then wird der Schritt bis zu 3-mal wiederholt, danach Ops alarmiert, und das Löschprotokoll weist die betroffene Datenkategorie als „nicht gelöscht“ mit Fehlergrund aus; ein Protokoll mit Status „vollständig“ wird erst nach erfolgreichem Abschluss aller Schritte erzeugt.
  - AK5: Given die Instanz ist im 30-tägigen Nur-Lese-Modus, When eine Admin oder Lernende eine schreibende Aktion (Abgabe, Forumsbeitrag, Einstellung, Nutzeranlage) ausführt, Then wird sie mit dem Hinweis „Instanz im Nur-Lese-Modus bis [Datum]“ abgelehnt, und der Vollexport aus US-E20-001 bleibt startbar.
- **Hinweise:** Anforderungen: R-OS-04, R-DS-01, R-DS-03.

### US-E20-009: Regelmäßiger Export in kundeneigenen Speicher
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich einen automatischen Export nach Zeitplan in meinen eigenen S3-kompatiblen Speicher oder meine Nextcloud einrichten, damit ich stets eine aktuelle Kopie besitze.
- **Priorität:** Could | **Release:** R3 | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator, SaaS: Portal (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein wöchentlicher Zeitplan und gültige Zugangsdaten, When der Termin erreicht ist, Then liegt der Export innerhalb von 6 h im Zielspeicher und die Admin erhält eine Bestätigung.
  - AK2: Given ungültige Zugangsdaten, When der Export fehlschlägt, Then wird die Admin innerhalb von 1 h benachrichtigt.
- **Hinweise:** Anforderungen: R-OS-04.

### US-E20-010: Konvertierung in Formate anderer LMS
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Kurse direkt in Formate anderer LMS (z. B. ILIAS, Canvas) konvertieren, damit ich auch zu Nicht-Moodle-Systemen wechseln kann.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Plugin
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Exportfunktionen, When sie dokumentiert werden, Then verweist die Doku auf offene Austauschformate (IMS Common Cartridge, SCORM, QTI, CSV/JSON) statt systemspezifischer Konverter.
- **Hinweise:** Begründung: hoher Pflegeaufwand je Zielsystem, geringe Nachfrage erwartet. Portabilität ist über offene Standards und Moodle-Kompatibilität gesichert.

### US-E20-011: Plugin-Mapping bei Migration einer bestehenden Moodle-Instanz
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich vor der Migration meiner bestehenden Moodle-Instanz sehen, welche installierten Plugins nicht zur Suite gehören und worauf sie abgebildet werden, damit ich ohne Datenverlust und ohne Überraschungen wechseln kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern, Vorabanalyse und Bericht), ltq-operator (Migrationsjob); Mapping-Tabelle in ltq-distribution
- **Herkunft:** abgeleitet aus Phase 2 (ADR-0010)
- **Akzeptanzkriterien:**
  - AK1: Given ein hochgeladenes Kurs- oder Site-Backup einer Moodle-Instanz ab 4.1, When die Vorabanalyse läuft, Then listet der Bericht innerhalb von 15 Minuten jedes verwendete Plugin mit Status „in der Suite“, „Kernfunktion“, „Mapping verfügbar“ oder „kein Mapping“ und der Anzahl betroffener Aktivitäten je Kurs.
  - AK2: Given ein Plugin mit Mapping (z. B. mod_hvp nach mod_h5pactivity), When die Migration ausgeführt wird, Then sind Inhalte und Bewertungen in der Zielaktivität vorhanden und die Abweichungen stehen im Migrationsbericht.
  - AK3: Given ein Plugin mit Status „kein Mapping“, When die Migration ausgeführt wird, Then bricht sie nicht ab, die betroffenen Aktivitäten werden im Bericht mit Kurs und Abschnitt aufgeführt, und die Originaldaten bleiben im Backup-Archiv 90 Tage abrufbar.
  - AK4: Given der Bericht, When er mit Screenreader (NVDA) bedient wird, Then sind Tabelle, Filter und Statusangaben vollständig ansagbar und der Bericht ist als CSV exportierbar.
  - AK5: Given SCORM-2004-Pakete mit Sequenzierungsregeln oder Shared Data (adl.data), When die Vorabanalyse läuft, Then markiert der Bericht diese Pakete als „eingeschränkt lauffähig“ mit Kurs und Aktivität und empfiehlt einen Test vor der Umstellung.
- **Hinweise:** Mapping-Tabelle wird aus `docs/phase-2/data/entscheidungsmatrix.csv` gepflegt (Entscheidungen A und B als Ziele). Bezug US-E20-006, US-E20-007, ADR-0010, PP-03. Anforderungen: R-OS-04, R-PROD-01, R-CC-03.

## E21: SaaS: Bestellung und Provisionierung

Ziel: Neukunden bestellen, testen und erhalten eine einsatzbereite, gebrandete Instanz vollautomatisch in unter 10 Minuten. Domain, TLS und Admin-Zugang entstehen ohne manuellen Eingriff.

### US-E21-001: Self-Service-Bestellung
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Paket, Laufzeit und Instanzname online wählen und bestellen, damit ich ohne Vertriebsgespräch starte.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: Kontroll-API (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Bestellseite, When eine Organisation Paket, Laufzeit, Rechnungsdaten und Subdomain angibt, Then ist die Bestellung in höchstens 5 Schritten abgeschlossen und bestätigt.
  - AK2: Given eine Subdomain, When sie bereits vergeben oder reserviert ist, Then wird das während der Eingabe angezeigt und ein freier Vorschlag gemacht.
  - AK3: Given die Bestellstrecke, When sie mit axe und Lighthouse geprüft wird, Then gibt es 0 axe-Verstöße und Accessibility mindestens 95.
  - AK4: Given eine Bestellung, When sie abgeschlossen ist, Then wurden AGB, AVV (US-E19-009) und Datenschutzhinweise ausdrücklich akzeptiert und versioniert gespeichert.
- **Hinweise:** Anforderungen: R-PROD-01.

### US-E21-002: Testphase ohne Zahlungsdaten
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich die Plattform 30 Tage kostenlos ohne Zahlungsdaten testen und anschließend nahtlos übernehmen, damit ich vor dem Kauf mit echten Inhalten prüfen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine bestätigte E-Mail-Adresse, When die Testphase gestartet wird, Then wird ohne Zahlungsdaten eine Instanz im Paket Professional mit Limit 50 Nutzer bereitgestellt.
  - AK2: Given eine laufende Testphase, When 7 Tage und 1 Tag vor Ablauf erreicht sind, Then erhält die Admin je eine Erinnerung mit Link zur Umwandlung.
  - AK3: Given die Umwandlung in ein Bezahlpaket, When sie abgeschlossen ist, Then bleiben alle Kurse, Nutzer und Einstellungen erhalten und die Instanz ist ohne Unterbrechung erreichbar.
  - AK4: Given eine nicht umgewandelte Testphase, When sie abläuft, Then wird die Instanz gesperrt und 30 Tage später vollständig gelöscht (US-E20-008).
- **Hinweise:** Dauer und Limits der Testphase sind geschäftsstrategisch. Umwandlung und Wahl der Zahlungsart siehe US-E22-007. Anforderungen: R-PROD-01.

### US-E21-003: Automatische Provisionierung in unter 10 Minuten
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich, dass eine Bestellung ohne manuellen Eingriff eine vollständige Instanz auf Kubernetes erzeugt, damit Neukunden sofort arbeiten und der Betrieb skaliert.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine bezahlte oder Test-Bestellung, When sie bestätigt ist, Then ist die Instanz im 95. Perzentil in unter 10 Minuten mit Datenbank, Redis, Speicher, Cron und Ingress erreichbar.
  - AK2: Given ein Fehler in einem Provisionierungsschritt, When er auftritt, Then wird der Schritt bis zu 3-mal wiederholt, danach zurückgerollt, Ops alarmiert und der Kunde informiert; es bleiben keine verwaisten Ressourcen.
  - AK3: Given eine erzeugte Instanz, When ihre Definition mit dem Git-Repository verglichen wird, Then gibt es keinen Drift.
  - AK4: Given 50 gleichzeitige Bestellungen, When sie verarbeitet werden, Then halten alle das 10-Minuten-Ziel.
- **Hinweise:** Anforderungen: R-PROD-01, R-OS-02.

### US-E21-004: Subdomain mit automatischem TLS
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich unter einer Subdomain des Anbieters sofort per HTTPS erreichbar sein, damit ich ohne eigene DNS-Arbeit starte.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Plattform-Grundlage
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine neue Instanz, When die Provisionierung abgeschlossen ist, Then liefert die Subdomain ein gültiges Zertifikat und HTTP leitet auf HTTPS um; HSTS ist gesetzt.
  - AK2: Given ein Zertifikat, When es 30 Tage vor Ablauf steht, Then wird es automatisch erneuert; ein Fehlschlag löst einen Alarm aus (US-E23-001).
- **Hinweise:** Wahl der ACME-CA (z. B. Let's Encrypt oder eine EU-CA) ist im Architektur-ADR zu entscheiden. Anforderungen: R-PROD-01, R-SEC-01.

### US-E21-005: Eigene Domain mit Validierung
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich meine eigene Domain (z. B. lernen.firma.de) verbinden, damit Nutzende die Plattform unter unserer Marke erreichen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine eingetragene Domain, When die Admin den angezeigten CNAME- oder TXT-Eintrag setzt, Then erkennt das System ihn innerhalb von 15 Minuten nach DNS-Propagation und stellt ein Zertifikat aus.
  - AK2: Given eine verbundene Domain, When sie aktiv ist, Then werden wwwroot, Cookies, E-Mail-Links und SAML-/OIDC-Rückrufadressen umgestellt und die Subdomain leitet per 301 weiter.
  - AK3: Given ein DNS-Eintrag wird entfernt, When die tägliche Prüfung läuft, Then erhält die Admin eine Warnung, bevor das Zertifikat ungültig wird.
  - AK4: Given ein fehlerhafter DNS-Eintrag, When die Prüfung läuft, Then erhält die Admin eine Fehlermeldung mit dem erwarteten und dem gefundenen Eintrag.
- **Hinweise:** Einzige Story für eigene Domains im MVP; US-E15-003 ist als doppelt verworfen. Partnerinstanzen nutzen dieselbe Domainverbindung (US-E24-003). Anforderungen: R-FX-01, R-PROD-04.

### US-E21-006: Übergabe an den Setup-Assistenten
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich nach der Provisionierung einen persönlichen Admin-Zugang und direkt den Setup-Assistenten erhalten, damit ich die Ersteinrichtung in unter 1 Stunde abschließe.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** local_ltqconsole, local_ltqplatform
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine fertige Instanz, When die Provisionierung abgeschlossen ist, Then erhält die Admin eine E-Mail mit Einmal-Link (gültig 24 h) zur Passwortvergabe; es werden keine Passwörter im Klartext versendet.
  - AK2: Given die erste Anmeldung, When sie erfolgt, Then startet der Setup-Assistent (E14) mit den bei der Bestellung gewählten Angaben vorausgefüllt.
- **Hinweise:** Falls die Vorbefüllung im MVP nicht fertig wird, startet der Setup-Assistent leer. AK1 ist nicht verhandelbar. Anforderungen: R-PROD-01, R-UX-02.

### US-E21-007: Kündigung im Self-Service
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich meinen Vertrag im Kundenportal kündigen und den Exportweg angezeigt bekommen, damit der Ausstieg ohne Hürden möglich ist.
- **Priorität:** Should | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein aktiver Vertrag, When die Admin „Vertrag kündigen“ wählt, Then ist die Kündigung in höchstens 3 Schritten erklärt und eine Bestätigung mit Vertragsende wird innerhalb von 5 Minuten per E-Mail versandt.
  - AK2: Given eine Kündigung, When sie bestätigt ist, Then zeigt das Portal den Vollexport (US-E20-001) und das Löschdatum (US-E20-008).
- **Hinweise:** Anforderungen: R-PROD-01, R-OS-04.

### US-E21-008: Wahl des Rechenzentrumsstandorts
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich bei der Bestellung zwischen Standorten in Deutschland und anderen EU-Ländern wählen, damit ich interne Vorgaben zur Datenlokalisierung erfülle.
- **Priorität:** Could | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Standortwahl DE, When die Instanz provisioniert wird, Then liegen Anwendung, Datenbank, Speicher und Backups ausschließlich in deutschen Rechenzentren.
  - AK2: Given das Kundenportal, When die Admin den Standort ansieht, Then sind Primär- und Backup-Standort mit Betreiber angegeben.
- **Hinweise:** Weitere Standorte sind geschäftsstrategisch (Kosten, Partner-Rechenzentren). Anforderungen: R-DS-03.

### US-E21-009: Starter-Site bei der Bestellung wählen
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich schon bei der Bestellung eine Starter-Site (z. B. Hochschule, Unternehmen, Schule) wählen, damit die Instanz branchengerecht vorkonfiguriert startet.
- **Priorität:** Could | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine gewählte Starter-Site, When die Instanz provisioniert ist, Then sind Layout, Preset und Beispielinhalte angewendet, ohne das 10-Minuten-Ziel zu überschreiten.
  - AK2: Given Beispielinhalte, When die Admin sie entfernt, Then werden sie in 1 Schritt vollständig gelöscht.
- **Hinweise:** Anforderungen: R-PROD-06, R-PROD-01.

### US-E21-010: Self-Service-Bestellung von On-Premise-Lizenzen
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich ein On-Premise-Paket mit Supportvertrag online bestellen, damit ich ohne Vertrieb selbst hoste.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** SaaS
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Bestellseite, When eine Organisation On-Premise wählt, Then wird sie an ein Kontaktformular für Enterprise weitergeleitet.
- **Hinweise:** Begründung: Software ist GPL und frei verfügbar (US-E20-006); Managed/On-Premise-Leistungen erfordern individuelle Verträge (SLA, Haftung). Geschäftsstrategische Entscheidung beim Auftraggeber.

## E22: SaaS: Pakete, Billing, Limits

Ziel: Pakete nach Nutzerzahl, Kurszahl und Funktionsumfang werden über Feature-Flags technisch durchgesetzt, transparent abgerechnet und ohne Datenverlust gewechselt. KI ist ausschließlich ein separat buchbares Add-on und nie Teil der Basispakete.

### US-E22-001: Paketdefinition über Feature-Flags
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Pakete (z. B. Starter, Professional, Enterprise) als deklarative Kombination aus Limits und Feature-Flags der Steuerkonsole definieren, damit neue Pakete ohne Codeänderung entstehen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Paketkatalog und Limit-Dienst, local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Paketdefinition als versionierte Datei, When sie veröffentlicht wird, Then gilt sie für neue Bestellungen und ändert bestehende Verträge nur nach expliziter Migration.
  - AK2: Given eine Instanz im Paket Starter, When die Admin eine nicht enthaltene Funktion in der Steuerkonsole sieht, Then ist sie als „im Paket Professional enthalten“ gekennzeichnet und nicht aktivierbar.
  - AK3: Given jede Basispaketdefinition, When sie validiert wird, Then enthält sie kein Feature-Flag des KI-Pakets.
- **Hinweise:** Paketzuschnitt und Preise sind geschäftsstrategisch (Phase 8). Anforderungen: R-PROD-01, R-PROD-07, R-KI-11.

### US-E22-002: Limits mit Warnstufen durchsetzen
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich vor Erreichen der Paketgrenzen (aktive Nutzer, Kurse, Speicher) gewarnt werden, damit ich rechtzeitig upgraden oder aufräumen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** local_ltqplatform, SaaS: Paketkatalog und Limit-Dienst
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Limit von 500 aktiven Nutzern, When 80 % und 100 % erreicht sind, Then erhält die Admin je eine Benachrichtigung im System und per E-Mail.
  - AK2: Given 100 % sind erreicht, When ein weiterer Nutzer angelegt werden soll, Then wird das Anlegen mit Hinweis verhindert, bestehende Nutzer können sich aber weiterhin anmelden und lernen.
  - AK3: Given die Definition „aktiver Nutzer“, When abgerechnet wird, Then zählt nur, wer sich im Abrechnungsmonat mindestens einmal angemeldet hat; die Zählung ist im Portal nachvollziehbar.
- **Hinweise:** Zählweise (aktiv vs. angelegt) ist geschäftsstrategisch. Anforderungen: R-PROD-01.

### US-E22-003: Upgrade sofort und ohne Unterbrechung
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich mein Paket im Portal sofort upgraden, damit zusätzliche Funktionen und Kapazitäten unmittelbar verfügbar sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: Billing-Adapter (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Upgrade von Starter auf Professional, When es bestätigt ist, Then sind neue Limits und Flags in unter 5 Minuten aktiv ohne Ausfallzeit.
  - AK2: Given ein Upgrade mitten im Abrechnungszeitraum, When die Rechnung erstellt wird, Then wird anteilig taggenau berechnet.
- **Hinweise:** Anforderungen: R-PROD-01, R-PROD-04.

### US-E22-004: Downgrade ohne Datenverlust
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich in ein kleineres Paket wechseln, ohne dass Daten aus nicht mehr enthaltenen Funktionen verloren gehen, damit ich später wieder upgraden kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** local_ltqconsole, local_ltqplatform, SaaS: Portal (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Downgrade, When es vorbereitet wird, Then zeigt das Portal vorher, welche Funktionen deaktiviert werden und ob Limits überschritten sind.
  - AK2: Given ein Downgrade wird wirksam, When eine Funktion deaktiviert wird, Then bleiben ihre Daten in der Datenbank erhalten, sind über Privacy-Export exportierbar und nach einem erneuten Upgrade unverändert sichtbar.
  - AK3: Given die Nutzerzahl überschreitet das neue Limit, When das Downgrade wirksam werden soll, Then wird es erst nach Reduzierung oder mit Bestätigung des schreibgeschützten Überhangs ausgeführt; kein Konto wird automatisch gelöscht.
- **Hinweise:** Anforderungen: R-CC-02, R-PROD-01.

### US-E22-005: Abrechnung mit Rechnungen im Portal
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich monatlich oder jährlich bezahlen und alle Rechnungen im Portal finden, damit unsere Buchhaltung ohne Rückfragen arbeitet.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Billing-Adapter (intern), local_ltqplatform
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Vertrag, When der Abrechnungszeitpunkt erreicht ist, Then wird innerhalb von 24 h eine Rechnung mit Leistungszeitraum, Paket, Menge und Steuerausweis erzeugt und per E-Mail versandt.
  - AK2: Given eine Organisation mit USt-IdNr. aus einem anderen EU-Land, When sie die Nummer angibt, Then wird diese per VIES geprüft und das Reverse-Charge-Verfahren angewendet.
  - AK3: Given eine fehlgeschlagene Zahlung, When sie erkannt wird, Then folgen Erinnerungen nach 3, 10 und 20 Tagen; die Instanz wird frühestens nach 30 Tagen auf Nur-Lesen gesetzt, nie gelöscht.
- **Hinweise:** Anforderungen: R-PROD-04.

### US-E22-006: E-Rechnung im XRechnung- und ZUGFeRD-Format
- **Persona:** P06
- **Story:** Als Instanz-Admin einer Behörde oder eines Unternehmens möchte ich Rechnungen als XRechnung oder ZUGFeRD erhalten, damit sie automatisch verarbeitet werden.
- **Priorität:** Should | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: E-Rechnungsdienst (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine hinterlegte Leitweg-ID, When eine Rechnung erzeugt wird, Then ist sie eine valide XRechnung (geprüft mit dem KoSIT-Validator).
  - AK2: Given ein Unternehmenskunde, When er ZUGFeRD wählt, Then erhält er ein PDF/A-3 mit eingebettetem XML im Profil EN 16931.
- **Hinweise:** Anforderungen: R-PROD-04.

### US-E22-007: Zahlung über EU-Zahlungsanbieter
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich per SEPA-Lastschrift, Rechnung/Überweisung oder Kreditkarte über einen EU-Zahlungsanbieter bezahlen, damit die Zahlung zu unseren Prozessen passt.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Billing-Adapter (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Zahlungsauswahl, When die Admin SEPA wählt, Then wird ein SEPA-Mandat elektronisch erteilt und gespeichert.
  - AK2: Given jede Zahlungsart, When sie verarbeitet wird, Then speichert die SaaS-Schicht keine Kartendaten (Tokenisierung beim PSP).
  - AK3: Given eine Testphase oder ein Vertrag ohne hinterlegte Zahlungsart, When die Admin die Umwandlung in ein Bezahlpaket startet, Then wählt sie eine Zahlungsart (SEPA-Lastschrift, Rechnung/Überweisung oder Kreditkarte) und schließt die Umwandlung in höchstens 3 Schritten ab.
  - AK4: Given eine Zahlung wird beim Zahlungsanbieter als erfolgreich oder fehlgeschlagen gemeldet, When die Meldung (Webhook) eingeht, Then wird der Status innerhalb von 15 Minuten der zugehörigen Rechnung zugeordnet und im Kundenportal angezeigt; fehlgeschlagene Zahlungen lösen das Mahnverfahren aus US-E22-005/AK3 aus.
- **Hinweise:** Voraussetzung für US-E21-002/AK2 und AK3 sowie US-E22-005/AK3. Anforderungen: R-PROD-01, R-PROD-04.

### US-E22-008: Nutzungsübersicht für Kunden
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich aktuelle Nutzung (aktive Nutzer, Kurse, Speicher, Videokonferenzminuten) gegenüber den Limits sehen, damit ich Kosten und Bedarf planen kann.
- **Priorität:** Should | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Portal, When die Admin die Nutzungsübersicht öffnet, Then sind die Werte höchstens 1 h alt und als Verlauf der letzten 12 Monate verfügbar.
  - AK2: Given die Übersicht, When sie exportiert wird, Then liegt sie als CSV vor.
- **Hinweise:** Anforderungen: R-PROD-04, R-PROD-01.

### US-E22-009: KI-Paket als separat buchbares Add-on
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich das KI-Paket als Add-on gesondert buchen und jederzeit kündigen, damit KI nur genutzt wird, wenn meine Organisation das ausdrücklich entscheidet.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: Billing-Adapter (intern), local_ltqaicore
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Basispaket, When das KI-Add-on nicht gebucht ist, Then ist kein Plugin mit dem Präfix des KI-Pakets installiert und die KI-Funktionen des Moodle-Kerns sind nach US-E19-014 deaktiviert und gesperrt.
  - AK2: Given die Buchung des Add-ons, When sie bestätigt ist, Then wird das KI-Paket installiert, bleibt aber deaktiviert, bis die Admin es in der KI-Governance (E26) aktiviert.
  - AK3: Given eine Kündigung des Add-ons, When sie wirksam wird, Then wird das KI-Paket deinstalliert und es verbleiben keine Daten des KI-Pakets in Datenbank und Speicher (Deinstallationstest US-E29-010).
- **Hinweise:** Preisgestaltung (pauschal oder nutzungsbasiert) ist geschäftsstrategisch. Anforderungen: R-KI-11, R-KI-02, R-KI-05.

### US-E22-010: Zusatzkontingente als Add-ons
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich zusätzlichen Speicher, Videokonferenz-Kontingent oder Nutzerblöcke einzeln dazubuchen, damit ich nicht für einen Sprung ins nächste Paket zahlen muss.
- **Priorität:** Could | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: Billing-Adapter (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Add-on „+100 GB Speicher“, When es gebucht wird, Then erhöht sich das Speicherlimit in unter 5 Minuten.
  - AK2: Given ein gekündigtes Add-on, When der Speicherverbrauch über dem Basislimit liegt, Then werden keine Dateien gelöscht, nur neue Uploads blockiert.
- **Hinweise:** Anforderungen: R-PROD-01.

### US-E22-011: Nutzungsbasierte Abrechnung des KI-Add-ons
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich KI-Nutzung je Instanz nach verbrauchten Token mit Kostenobergrenze abrechnen, damit Kosten verursachungsgerecht und für Kunden planbar sind.
- **Priorität:** Could | **Release:** R3 | **Komponente:** SaaS
- **Modul:** SaaS: Billing-Adapter (intern), local_ltqaicore
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kostenlimit von 100 Euro pro Monat, When es erreicht ist, Then werden KI-Anfragen bis zum Monatsende abgelehnt und die Admin benachrichtigt.
  - AK2: Given die Monatsrechnung, When sie erstellt wird, Then weist sie verbrauchte Token je Provider und Funktion aus.
- **Hinweise:** Anforderungen: R-KI-11, R-KI-09.

### US-E22-012: Hartes Aussperren bei Limitüberschreitung
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich bei Überschreitung des Nutzerlimits Anmeldungen sperren, damit Kunden zum Upgrade gezwungen werden.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** SaaS
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Limitüberschreitung, When Lernende sich anmelden, Then ist die Anmeldung weiterhin möglich (siehe US-E22-002).
- **Hinweise:** Begründung: Aussperren von Lernenden (z. B. vor Prüfungen) schadet Vertrauen und kann Pflichtschulungen gefährden; weiche Limits genügen.

## E23: SaaS: Betrieb, Monitoring, Backups, Wellen-Updates

Ziel: Hunderte Instanzen laufen mit definierten SLAs, werden lückenlos überwacht, gesichert, regelmäßig wiederhergestellt und in gestaffelten Wellen mit automatischem Rollback aktualisiert. Ausschließlich offene Werkzeuge.

### US-E23-001: Monitoring und Alarmierung
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Verfügbarkeit, Antwortzeiten, Fehlerraten, Cron-Status und Ressourcen jeder Instanz überwachen, damit Störungen erkannt werden, bevor Kunden sie melden.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Monitoring und Logs, tool_ltqmetrics
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Instanz ist von außen nicht erreichbar, When 2 aufeinanderfolgende Checks im Abstand von 30 Sekunden fehlschlagen, Then wird die Bereitschaft innerhalb von 2 Minuten alarmiert.
  - AK2: Given der Moodle-Cron einer Instanz, When er länger als 15 Minuten nicht erfolgreich lief, Then wird ein Alarm ausgelöst.
  - AK3: Given jede neue Instanz, When sie provisioniert ist, Then ist sie ohne manuellen Schritt im Monitoring mit Standard-Dashboards enthalten.
  - AK4: Given die Monitoring-Daten, When sie gespeichert werden, Then verbleiben sie in DE/EU und enthalten keine Klarnamen oder E-Mail-Adressen.
- **Hinweise:** Anforderungen: R-PROD-04, R-OS-02.

### US-E23-002: Backups mit definiertem RPO und RTO
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich mich auf automatische Backups mit zugesicherten Wiederherstellungszeiten verlassen, damit Datenverlust bei Fehlern oder Angriffen begrenzt ist.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Backup und Restore-Test
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Instanz mit Point-in-Time-Recovery der Datenbank (PostgreSQL oder MariaDB) und mindestens täglichem Backup von moodledata, When im Restore-Test aus US-E23-003 eine Wiederherstellung auf einen zufällig gewählten Zeitpunkt T der letzten 7 Tage angefordert wird, Then enthält die Datenbank alle bestätigten Transaktionen bis mindestens T minus 60 Minuten und moodledata alle Dateien bis mindestens T minus 24 Stunden, nachgewiesen durch Abgleich mit zeitgestempelten Testdatensätzen (RPO).
  - AK2: Given eine Instanz bis 50 GB, When Ops eine vollständige Wiederherstellung startet, Then liefert der externe Verfügbarkeitscheck spätestens 4 Stunden nach Start des Restore-Jobs HTTP 200 für die Login-Seite und eine Kursseite; gemessen wird vom Startzeitpunkt des Jobs bis zum ersten erfolgreichen Check, und das Ergebnis wird im Protokoll des Restore-Tests festgehalten (RTO).
  - AK3: Given die Backups, When sie gespeichert werden, Then liegen sie verschlüsselt in einem zweiten Rechenzentrum mindestens 5 km entfernt, unveränderlich (Object Lock) für 35 Tage.
- **Hinweise:** RPO/RTO je Paket (z. B. strengere Werte für Enterprise) sind geschäftsstrategisch. Anforderungen: R-PROD-04, R-OS-02.

### US-E23-003: Automatisierter Restore-Test
- **Persona:** P09
- **Story:** Als Auditorin möchte ich Nachweise, dass Backups regelmäßig erfolgreich wiederhergestellt werden, damit die Backup-Zusage belastbar ist.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Backup und Restore-Test
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given alle Instanzen, When die Woche vergeht, Then wird für eine Stichprobe von mindestens 5 % (mindestens 3 Instanzen) ein vollständiger Restore in eine isolierte Umgebung durchgeführt; jede Instanz ist mindestens einmal pro Quartal dabei.
  - AK2: Given ein Restore-Test, When er läuft, Then prüft er Login, Kursaufruf, Dateiabruf und Datensatzzahlen gegen die Quelle und misst die Dauer gegen das RTO.
  - AK3: Given ein fehlgeschlagener Restore-Test, When er erkannt wird, Then wird ein Vorfall mit Priorität hoch eröffnet; das Ergebnisprotokoll ist für E25 abrufbar.
- **Hinweise:** Anforderungen: R-PROD-04.

### US-E23-004: Gestaffelte Update-Wellen
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Moodle-, Plugin- und Theme-Updates in Wellen (intern, Canary, früh, breit) ausrollen, damit Fehler nur wenige Instanzen treffen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein freigegebenes Release, When die Welle startet, Then wird es zuerst auf interne Instanzen, dann auf 5 %, 25 % und 100 % ausgerollt, mit jeweils mindestens 24 h Beobachtung.
  - AK2: Given eine Welle, When die Fehlerrate oder das 95. Perzentil der Antwortzeit um mehr als 20 % gegenüber dem Vortag steigt, Then wird die Welle automatisch angehalten.
  - AK3: Given eine Welle mit 300 Instanzen, When sie läuft, Then ist kein manueller Eingriff nötig und die Wartungszeit je Instanz liegt unter 10 Minuten.
  - AK4: Given ein Sicherheitsupdate der Stufe kritisch, When es ausgerollt wird, Then kann die Beobachtungszeit auf 2 h je Welle verkürzt werden.
- **Hinweise:** Anforderungen: R-PROD-04.

### US-E23-005: Automatischer Rollback
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich, dass ein fehlgeschlagenes Update automatisch auf den vorherigen Stand zurückgesetzt wird, damit Kunden nicht auf einer defekten Version arbeiten.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Update, When es startet, Then wird zuvor ein konsistenter Snapshot von Datenbank und Code erstellt.
  - AK2: Given ein Fehler im Upgrade-Skript oder fehlgeschlagene Smoke-Tests nach dem Update, When er erkannt wird, Then ist die Instanz innerhalb von 30 Minuten auf Snapshot-Stand zurückgesetzt und erreichbar.
  - AK3: Given ein Rollback, When er abgeschlossen ist, Then werden Ops und die Instanz-Admin informiert und der Datenverlust seit Snapshot ist im Bericht ausgewiesen (Ziel: 0 durch Wartungsmodus während des Updates).
- **Hinweise:** Anforderungen: R-PROD-04.

### US-E23-006: Versionsmatrix aller Instanzen
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich je Instanz Moodle-, PHP-, Datenbank-, Theme- und Plugin-Versionen sehen, damit ich Drift erkenne und Wellen plane.
- **Priorität:** Should | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Monitoring und Logs, tool_ltqmetrics
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given alle Instanzen, When die Matrix geöffnet wird, Then zeigt sie Versionen höchstens 1 h alt und ist nach jeder Spalte filterbar.
  - AK2: Given eine Instanz weicht vom Sollstand ihrer Welle ab, When die Prüfung läuft, Then wird sie als Drift markiert.
  - AK3: Given eine CVE zu einer Plugin-Version, When sie im Inventar erfasst wird, Then listet die Matrix alle betroffenen Instanzen.
- **Hinweise:** Anforderungen: R-PROD-04, R-SEC-03.

### US-E23-007: Öffentliche Statusseite
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich auf einer Statusseite aktuelle Störungen, geplante Wartungen und die Verfügbarkeit der letzten 90 Tage sehen, damit ich meine Nutzenden informieren kann.
- **Priorität:** Should | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Statusseite
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Störung mit Kundenauswirkung, When sie bestätigt ist, Then erscheint sie innerhalb von 15 Minuten auf der Statusseite.
  - AK2: Given eine geplante Wartung, When sie angekündigt wird, Then geschieht das mindestens 5 Werktage vorher mit Abo-Möglichkeit per E-Mail und RSS.
- **Hinweise:** Anforderungen: R-PROD-04.

### US-E23-008: Zentrale Logs mit Aufbewahrungsfristen
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Anwendungs-, Webserver- und Plattformlogs zentral durchsuchen, damit ich Fehler mandantenübergreifend schnell finde.
- **Priorität:** Should | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Monitoring und Logs
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Fehler in einer Instanz, When Ops nach Request-ID sucht, Then findet er alle zugehörigen Logzeilen in unter 10 Sekunden.
  - AK2: Given die Logs, When sie gespeichert werden, Then sind IP-Adressen nach 7 Tagen gekürzt und Logs nach 30 Tagen gelöscht (konfigurierbar je Vertrag).
- **Hinweise:** Anforderungen: R-PROD-04, R-DS-01.

### US-E23-009: Wartungsfenster je Kunde
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich ein bevorzugtes Wartungsfenster und Sperrzeiten (z. B. Prüfungsphasen) festlegen, damit Updates meine Nutzung nicht stören.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Wartungsfenster Dienstag 22 bis 2 Uhr, When die Instanz in ihre Welle kommt, Then wird sie nur in diesem Fenster aktualisiert.
  - AK2: Given eine Sperrzeit von höchstens 14 Tagen, When sie aktiv ist, Then erfolgen nur kritische Sicherheitsupdates nach vorheriger Information.
- **Hinweise:** Anforderungen: R-PROD-04.

### US-E23-010: Automatische Skalierung bei Lastspitzen
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Web- und Worker-Pods nach Last automatisch skalieren, damit Prüfungen mit vielen gleichzeitigen Nutzenden stabil laufen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Lasttest mit 1.000 gleichzeitigen Testteilnahmen, When er läuft, Then bleibt das 95. Perzentil der Antwortzeit unter 1,5 Sekunden.
  - AK2: Given die Last sinkt, When 15 Minuten vergehen, Then wird auf die Mindestzahl Pods zurückskaliert.
- **Hinweise:** Hochgestuft am 2026-11-14 von Could/R2 auf Must/MVP: Lastausfälle sind Pain Point Nr. 1 (PP-01, Phase 3) und ADR-0009. Ergänzt durch US-E23-014 (Kapazität vorab reservieren). Anforderungen: R-PROD-04, R-OS-02, R-PERF-01.

### US-E23-011: Kursrestore durch Kunden-Admin
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich einen versehentlich gelöschten Kurs aus dem Backup der letzten 14 Tage selbst wiederherstellen, damit ich nicht auf den Support warten muss.
- **Priorität:** Could | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein gelöschter Kurs, When die Admin einen Zeitpunkt wählt, Then wird der Kurs innerhalb von 1 h als neuer Kurs wiederhergestellt, ohne andere Daten zu verändern.
  - AK2: Given der Restore, When er abgeschlossen ist, Then wird er im Audit-Log (US-E19-010) protokolliert.
- **Hinweise:** Moodle-Papierkorb (tool_recyclebin) deckt kurze Fristen bereits ab. Anforderungen: R-PROD-04.

### US-E23-012: Gleiches Betriebstooling für Managed und On-Premise
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Managed-Instanzen in Kundenrechenzentren mit demselben Monitoring, Backup und Wellen-Update betreiben, damit Enterprise-Betrieb ohne Sonderprozesse möglich ist.
- **Priorität:** Could | **Release:** R3 | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator, SaaS: Helm-Chart, Agent (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kundencluster mit ausgehender Verbindung, When der Agent installiert ist, Then erscheint die Instanz in Monitoring, Versionsmatrix und Wellenplanung.
  - AK2: Given ein Kundencluster ohne Internetzugang, When ein Update ansteht, Then ist ein Offline-Paket mit Signatur und SBOM verfügbar.
- **Hinweise:** Anforderungen: R-PROD-03, R-PROD-04.

### US-E23-013: Dedizierte Managed-Instanz für Enterprise
- **Persona:** P06
- **Story:** Als Instanz-Admin eines Enterprise-Kunden möchte ich eine von Learnteq dediziert betriebene Instanz mit nachweisbarer Isolation und monatlichem SLA-Bericht erhalten, damit interne Vorgaben zu Isolation und Änderungsmanagement erfüllt sind.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator, SaaS: Portal (intern), SaaS: Monitoring und Logs
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Enterprise-Vertrag, When Learnteq Ops die Instanz anlegt, Then wird sie über denselben Provisionierungsweg wie US-E21-003 mit eigener Datenbank, eigenem Speicher und eigenem Namespace ohne geteilte Laufzeitkomponenten mit anderen Mandanten bereitgestellt, und ein automatischer Test weist die Isolation nach.
  - AK2: Given die dedizierte Instanz, When Updates geplant werden, Then gelten Wartungsfenster und Wellenzuordnung nach US-E23-009, und Sicherheitsupdates lassen sich nicht zurückstellen.
  - AK3: Given ein abgelaufener Kalendermonat, When der Kunde das Kundenportal öffnet, Then zeigt es Verfügbarkeit, Reaktionszeiten und Backup-Status im Vergleich zu den im Vertrag hinterlegten SLA-Werten, und ein Nutzer ohne Kunden-Admin-Rolle erhält keinen Zugriff.
  - AK4: Given der Kunde will in sein eigenes Rechenzentrum wechseln, When er die Artefakte aus US-E20-006 und das Exit-Handbuch aus US-E20-005 nutzt, Then ist kein proprietärer Bestandteil nötig.
- **Hinweise:** Konkrete SLA-Werte, Bereitstellungsfristen und Preise legt der Auftraggeber fest (vgl. US-E21-010, US-E23-002). Ergänzt US-E23-012. Anforderungen: R-PROD-03, R-OS-09.

### US-E23-014: Prüfungstermine mit erwarteter Teilnehmerzahl anmelden
- **Persona:** P02
- **Story:** Als Lehrender möchte ich einen Online-Prüfungstermin mit Startzeit, Dauer und erwarteter Teilnehmerzahl anmelden, damit der Betrieb die nötige Kapazität vorab reserviert und die Prüfung nicht unter Last abbricht.
- **Priorität:** Should | **Release:** MVP | **Komponente:** SaaS
- **Modul:** local_ltqplatform, SaaS: ltq-operator
- **Herkunft:** abgeleitet aus Phase 3 (PP-01)
- **Akzeptanzkriterien:**
  - AK1: Given ein Test mit Startzeit, Dauer und erwarteter Teilnehmerzahl ab dem Schwellwert (Standard 300), When der Termin mindestens 48 h vor Start angemeldet wird, Then sind ab 30 Minuten vor Start bis 30 Minuten nach Ende mindestens so viele Web- und Worker-Pods aktiv, wie das Kapazitätsprofil für die Summe aller angemeldeten Teilnehmenden der Instanz im Zeitfenster vorsieht, nachgewiesen im Monitoring (US-E23-001), und ein Lasttest mit dieser Teilnehmerzahl hält das 95. Perzentil der Antwortzeit unter 1,5 Sekunden.
  - AK2: Given eine Anmeldung weniger als 48 h vor Start oder eine Teilnehmerzahl über dem Paketkontingent bzw. der freien Clusterkapazität im Zeitfenster, When gespeichert wird, Then wird keine Teilreservierung stillschweigend angelegt, sondern eine verständliche Fehlermeldung nennt die maximal reservierbare Zahl und den frühesten reservierbaren Zeitpunkt, der Test selbst bleibt speicherbar und die Instanz-Admin erhält eine Benachrichtigung.
  - AK3: Given ein angemeldeter Prüfungstermin, When eine Update-Welle (US-E23-004) oder ein Wartungsfenster (US-E23-009) das reservierte Zeitfenster berührt, Then wird die Instanz in diesem Zeitfenster nicht aktualisiert; ausgenommen sind nur kritische Sicherheitsupdates nach vorheriger Information der Instanz-Admin.
  - AK4: Given das Anmeldeformular und die Fehlermeldung aus AK2, When axe-core und ein Behat-Lauf nur mit Tastatur ausgeführt werden, Then gibt es 0 Verstöße der Stufen serious und critical, alle Felder sind per Tastatur erreichbar und beschriftet, und die Fehlermeldung erfüllt die gemeinsame Annahme (Live-Region, aria-describedby).
- **Hinweise:** Bezug PP-01 (Rang 1: Lastspitzen ab deutlich über 300 Prüfungsteilnehmenden, betrieb-48, betrieb-67; Abschnitt 9 der Pain-Point-Analyse). Ergänzt die reaktive Skalierung aus US-E23-010 (Must, MVP) um eine zeitgesteuerte Vorab-Reservierung über erhöhte Mindestreplikate, die schon im MVP wirkt. Erfasst wird nur die Anzahl, kein Bezug zu einzelnen Teilnehmenden. Schwellwert, Vorlaufzeit und Kontingent je Paket legt der Auftraggeber fest. Bei Selbsthosting ohne SaaS zeigt das Formular nur den Hinweis auf erwartete Lastspitzen. Verwandte Stories: US-E23-001, US-E23-004, US-E23-007, US-E23-009, US-E23-010, US-E22-001. Anforderungen: R-PROD-04, R-OS-02, R-CC-01, R-A11Y-01.

### US-E23-015: Supportanfragen im Kundenportal mit zugesagten Reaktionszeiten je Paket
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Supportanfragen im Kundenportal stellen und verfolgen, mit den in meinem Paket zugesagten Reaktionszeiten, damit ich bei Problemen einen erreichbaren Ansprechpartner mit verbindlicher Antwortzeit habe.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: Support-Anbindung
- **Herkunft:** abgeleitet aus Phase 3 (PP-21)
- **Akzeptanzkriterien:**
  - AK1: Given eine Instanz-Admin im Kundenportal, When sie eine Anfrage mit Instanz, Kategorie, Dringlichkeit (kritisch, hoch, normal) und Beschreibung absendet, Then erhält sie innerhalb von 1 Minute eine Vorgangsnummer und eine Bestätigung per E-Mail mit der Zielzeit für die Erstreaktion laut ihrem Paket, und die Anfrage erscheint mit Status in ihrer Vorgangsliste.
  - AK2: Given eine offene Anfrage, When 80 % der zugesagten Reaktionszeit ohne Erstreaktion verstrichen sind, Then wird sie automatisch an die Bereitschaft (P08) eskaliert; nach Ablauf des Kalendermonats zeigt das Portal je Dringlichkeit den Anteil fristgerecht beantworteter Anfragen im Vergleich zu den Paketwerten.
  - AK3: Given ein Nutzer ohne Kunden-Admin-Rolle oder ein Kontakt eines anderen Mandanten, When er die Vorgangsliste oder eine fremde Vorgangsnummer aufruft, Then erhält er HTTP 403 ohne Inhalte; ein Anhang mit unzulässigem Dateityp oder über 20 MB wird mit verständlicher Fehlermeldung abgelehnt, und die übrigen Eingaben bleiben erhalten.
  - AK4: Given Anfrageformular und Vorgangsliste, When axe-core und ein Behat-Lauf nur mit Tastatur ausgeführt werden, Then gibt es 0 Verstöße der Stufen serious und critical, und Statusänderungen werden als Live-Region angesagt.
- **Hinweise:** Bezug PP-21 (kein erreichbarer Hersteller-Support, peer-35, peer-61, reviews-70; Abschnitt 9 der Pain-Point-Analyse): Support aus einer Hand als Teil des SaaS-Pakets. Konkrete Reaktionszeiten, Servicezeiten und Kanäle je Paket legt der Auftraggeber fest (vgl. US-E23-013/AK3, US-E22-001). Zugriff des Supports auf die Instanz nur nach Zustimmung der Kundin, analog US-E24-007. Kennzahlen nur aggregiert je Mandant, keine Auswertung einzelner Mitarbeitender (ADR-0007). Verwandte Stories: US-E23-007, US-E23-013, US-E24-007, US-E14-015, US-E19-009. Anforderungen: R-OS-09, R-PROD-04, R-DS-03, R-OS-02, R-A11Y-01.

### US-E23-016: Neuerungshinweise nach Updates und Vorschau-Instanz vor der Update-Welle
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich vor der Update-Welle eine Vorschau-Instanz mit meiner Konfiguration testen und meinen Nutzenden nach dem Update kurze Hinweise zu Neuerungen zeigen, damit Oberflächenänderungen nicht unangekündigt kommen und ich Schulung und Kommunikation vorbereiten kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** local_ltqplatform, SaaS: Portal (intern), SaaS: ltq-operator, Kern: tool_usertours (Konfiguration)
- **Herkunft:** abgeleitet aus Phase 3 (außerhalb Top 30: Updates ändern die Oberfläche unangekündigt)
- **Akzeptanzkriterien:**
  - AK1: Given ein Release mit sichtbaren Oberflächenänderungen und die geplante Welle der Instanz (US-E23-004), When 10 Werktage vor dem Termin erreicht sind, Then steht im Kundenportal eine Vorschau-Instanz mit der neuen Version, Konfiguration, Branding und Feature-Flags der Instanz und Demo-Inhalten bereit, enthält keine Nutzerdaten der Produktivinstanz und wird spätestens 7 Tage nach dem Update gelöscht.
  - AK2: Given das Update ist eingespielt, When sich Nutzende einer Rolle erstmals danach anmelden, Then sehen sie einen schließbaren Hinweis mit höchstens 5 Neuerungen für ihre Rolle in der Sprache der Oberfläche, den die Admin vorher bearbeiten oder abschalten kann; nach dem Schließen erscheint er nicht erneut, und der Status wird nur als Nutzerpräferenz gespeichert, ohne Bericht über einzelne Nutzende.
  - AK3: Given die Vorschau-Instanz kann nicht bereitgestellt werden oder die Admin meldet im Portal einen blockierenden Fehler, When der Wellentermin naht, Then rückt die Instanz automatisch in eine spätere Welle und die Admin wird informiert; kritische Sicherheitsupdates sind ausgenommen. Bei einem Release ohne Oberflächenänderung oder bei abgeschalteten Hinweisen erscheint kein Hinweis.
  - AK4: Given der Neuerungshinweis, When axe-core und ein Behat-Lauf nur mit Tastatur ausgeführt werden, Then gibt es 0 Verstöße der Stufen serious und critical, der Hinweis ist per Escape schließbar, der Fokus kehrt danach an den Ausgangspunkt zurück, und der Hinweis verdeckt kein fokussiertes Element (WCAG 2.2, 2.4.11).
- **Hinweise:** Bezug Phase 3 außerhalb der Top 30 "Updates ändern die Oberfläche unangekündigt" (community-16, tracker-12, tracker-61; Abschnitt 6 und 9 der Pain-Point-Analyse); berührt PP-02 (riskante Upgrades). Inhalte der Hinweise entstehen redaktionell aus dem Changelog (US-E29-005). Neuerungshinweise über Kernfunktion Nutzer-Touren oder ein Plugin, ohne Kernänderung (Clean Core). Keine Lesebestätigungen oder Auswertungen, wer Hinweise gelesen hat (ADR-0007). Verwandte Stories: US-E23-004, US-E23-009, US-E23-007, US-E29-005, US-E21-003. Anforderungen: R-PROD-04, R-UX-02, R-A11Y-01, R-CC-01.

## E24: Partner und Reseller

Ziel: Partner verkaufen, provisionieren und betreuen Instanzen unter eigener Marke ohne eigenes Hosting-Know-how und rechnen transparent mit Learnteq ab. Ausbau überwiegend in R2; das MVP legt nur das Datenmodell.

### US-E24-001: Partnerzuordnung im Mandantenmodell
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich jede Instanz schon im MVP optional einem Partner zuordnen können, damit das Partnergeschäft in R2 ohne Datenmigration startet.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** SaaS
- **Modul:** SaaS: Kontroll-API (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Mandantenmodell, When eine Instanz angelegt wird, Then gibt es ein optionales Partner-Feld und eine Hierarchie Partner, Kunde, Instanz.
  - AK2: Given eine Instanz ohne Partner, When später ein Partner zugeordnet wird, Then bleiben Vertrag, Daten und URL unverändert.
- **Hinweise:** Anforderungen: R-PROD-02.

### US-E24-002: Partner-Portal
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich in einem Portal alle meine Kunden, Instanzen, Pakete und Vertragsstände sehen, damit ich mein Geschäft an einer Stelle steuere.
- **Priorität:** Must | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Partner mit 50 Kunden, When er das Portal öffnet, Then sieht er alle Instanzen mit Paket, Nutzung, Status und Vertragsende in unter 2 Sekunden Ladezeit.
  - AK2: Given ein Partner, When er auf Daten eines fremden Partners zugreifen will, Then wird der Zugriff verweigert (automatisierter Autorisierungstest, ASVS 5.0, Kapitel V8).
  - AK3: Given das Portal, When es mit axe geprüft wird, Then gibt es 0 Verstöße der Stufen critical und serious.
- **Hinweise:** Anforderungen: R-PROD-02.

### US-E24-003: Kundeninstanz unter Partnermarke in unter 10 Minuten
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich für einen Kunden eine Instanz mit meinem Branding und meiner Domain anlegen, damit ich sie als eigenes Produkt verkaufe.
- **Priorität:** Must | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: ltq-operator, tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Partner mit hinterlegtem Branding-Paket, When er eine Instanz bestellt, Then ist sie in unter 10 Minuten unter einer Subdomain seiner Partnerdomain mit gültigem TLS erreichbar.
  - AK2: Given eine Partnerinstanz, When Lernende sie nutzen, Then erscheint weder „Learnteq“ noch der Anbietername in Oberfläche, E-Mails, Zertifikaten oder HTTP-Headern; Impressum und Erklärungen zeigen den Partner.
  - AK3: Given eine Partnerinstanz, When der Partner das Branding ändert, Then wirkt die Änderung in allen seinen Instanzen innerhalb von 15 Minuten, sofern die Instanz kein eigenes Branding hat.
  - AK4: Given ein Partner-Admin legt einen Partnermarken- oder Instanznamen oder eine Subdomain an, When der Name „moodle“ in beliebiger Schreibweise enthält, Then wird die Eingabe mit einem Hinweis auf die Markenrichtlinie abgelehnt (US-E15-013/AK4).
- **Hinweise:** Domainverbindung nutzt US-E21-005. Namensprüfung nach US-E15-013. Anforderungen: R-PROD-02, R-FX-01, R-PROD-10.

### US-E24-004: Partnerabrechnung
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich eine monatliche Sammelrechnung mit Einkaufspreisen je Kundeninstanz erhalten, damit ich meinen Kunden eigene Preise stellen kann.
- **Priorität:** Must | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Billing-Adapter (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Partner mit 20 Instanzen, When der Monat endet, Then erhält er bis zum 3. Werktag eine Sammelrechnung mit Positionen je Instanz, Paket, Nutzung und Partnerrabatt.
  - AK2: Given eine Instanz wurde im Monat geändert, When abgerechnet wird, Then ist die Änderung taggenau anteilig berechnet.
  - AK3: Given die Rechnung, When sie als CSV exportiert wird, Then stimmen Summen mit der PDF-Rechnung zu 100 % überein.
- **Hinweise:** Rabattstaffeln und Mindestabnahmen sind geschäftsstrategisch. Anforderungen: R-PROD-02, R-PROD-04.

### US-E24-005: Partner-E-Mails und Absenderdomain
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich, dass Systemmails meiner Kundeninstanzen von meiner Domain kommen, damit die Marke durchgängig ist.
- **Priorität:** Must | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Mail-Relay, SaaS: Portal (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Partnerdomain, When der Partner SPF-, DKIM- und DMARC-Einträge nach Anleitung setzt, Then validiert das Portal sie und aktiviert den Versand innerhalb von 15 Minuten.
  - AK2: Given eine Testmail, When sie bei gängigen Postfächern ankommt, Then besteht sie SPF, DKIM und DMARC.
- **Hinweise:** Anforderungen: R-PROD-02, R-FX-01.

### US-E24-006: Endkundenpreise und Pakete des Partners
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich eigene Paketnamen und Endkundenpreise auf Basis der Learnteq-Pakete definieren, damit ich mein Angebot selbst gestalte.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Paketkatalog und Limit-Dienst, SaaS: Portal (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Basispaket Professional, When der Partner es als „Akademie Plus“ mit eigenem Preis anlegt, Then sieht sein Kunde nur Name und Preis des Partners.
  - AK2: Given ein Partnerpaket, When es mehr Funktionen enthalten soll als das zugrunde liegende Basispaket, Then verhindert das System das.
  - AK3: Given ein Partner-Admin legt einen Paketnamen an, When der Name „moodle“ in beliebiger Schreibweise enthält, Then wird die Eingabe mit einem Hinweis auf die Markenrichtlinie abgelehnt (US-E15-013/AK4).
- **Hinweise:** Namensprüfung nach US-E15-013. Anforderungen: R-PROD-02, R-PROD-10.

### US-E24-007: Delegierter Support-Zugang
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich mit Zustimmung meines Kunden zeitlich begrenzt als Admin auf dessen Instanz zugreifen, damit ich Support leisten kann, ohne Zugangsdaten auszutauschen.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), local_ltqplatform
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Kunden-Admin erteilt Zugang für 48 h, When der Partner ihn nutzt, Then meldet er sich mit eigenem, MFA-geschütztem Konto an und jede Aktion wird im Audit-Log mit Partnerkennung protokolliert.
  - AK2: Given der Zeitraum läuft ab oder die Kunden-Admin widerruft, When der Partner die Instanz aufruft, Then werden spätestens 60 Sekunden nach Ablauf oder Widerruf alle Sitzungen des Partnerkontos in dieser Instanz beendet, neue Anmeldungen abgelehnt und der Vorgang im Audit-Log protokolliert.
- **Hinweise:** Anforderungen: R-PROD-02, R-SEC-01.

### US-E24-008: Partner-API für Provisionierung und Abrechnung
- **Persona:** P10
- **Story:** Als Integrator eines Partners möchte ich Instanzen per REST-API anlegen, ändern, kündigen und Nutzungsdaten abrufen, damit ich das Angebot in unseren eigenen Shop und unser ERP einbinde.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Kontroll-API (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein API-Token mit Scope „instances:write“, When eine Instanz per POST angelegt wird, Then gelten dieselben Regeln und Zeiten wie im Portal (unter 10 Minuten).
  - AK2: Given die API, When sie veröffentlicht wird, Then liegt eine OpenAPI-Spezifikation vor und Änderungen sind versioniert mit mindestens 6 Monaten Übergangsfrist für Breaking Changes.
- **Hinweise:** Anforderungen: R-PROD-02.

### US-E24-009: Partner-Dashboard mit Kennzahlen
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich Umsatz, aktive Nutzer, Testphasen und Kündigungen meiner Kunden als Kennzahlen sehen, damit ich Vertrieb und Betreuung steuere.
- **Priorität:** Could | **Release:** R3 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Dashboard, When es geöffnet wird, Then zeigt es Kennzahlen der letzten 12 Monate mit Monatsauflösung.
  - AK2: Given die Kennzahlen, When sie angezeigt werden, Then enthalten sie nur aggregierte Werte ohne personenbezogene Daten der Endnutzenden.
- **Hinweise:** Anforderungen: R-PROD-02.

### US-E24-010: Partner-Onboarding und Zertifizierung
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich einen Onboarding-Kurs mit Zertifikat absolvieren, damit ich das Produkt sicher verkaufe und betreue.
- **Priorität:** Could | **Release:** R2 | **Komponente:** SaaS
- **Modul:** Partner-Akademie (eigene Instanz der Plattform) (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein neuer Partner, When er freigeschaltet wird, Then erhält er automatisch Zugang zum Onboarding-Kurs.
  - AK2: Given der Kurs ist abgeschlossen, When das Zertifikat ausgestellt wird, Then erscheint der Status „zertifiziert“ im Partner-Portal.
- **Hinweise:** Anforderungen: R-PROD-02.

### US-E24-011: Mehrstufige Reseller-Hierarchie
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich eigene Unter-Reseller anlegen, die wiederum Kunden verwalten, damit ich ein Vertriebsnetz aufbaue.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** SaaS
- **Modul:** keines
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Datenmodell, When ein Partner angelegt wird, Then ist genau eine Partnerebene zwischen Learnteq und Kunde möglich.
- **Hinweise:** Begründung: komplexe Haftungs-, AVV- und Abrechnungsketten; Bedarf nicht belegt. Neubewertung nach 12 Monaten Partnerbetrieb. Geschäftsstrategische Entscheidung.

## E29: Open-Source-Compliance, Releases, Community

Ziel: Jeder Release ist lizenzrechtlich sauber, reproduzierbar dokumentiert, über die volle Versionsmatrix getestet und öffentlich verfügbar. Beiträge fließen nach upstream, damit kein Fork entsteht.

### US-E29-001: REUSE-Konformität aller Repositories
- **Persona:** P10
- **Story:** Als Entwickler möchte ich, dass jede Datei maschinenlesbare Copyright- und Lizenzangaben trägt, damit Wiederverwendung rechtssicher ist.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given jedes Repository (Theme, Plugins, SaaS-Schicht), When `reuse lint` in CI läuft, Then ist das Ergebnis konform; sonst wird der Merge blockiert.
  - AK2: Given Binär- und Bilddateien, When sie geprüft werden, Then sind Lizenzangaben in REUSE.toml oder .license-Dateien hinterlegt.
- **Hinweise:** Anforderungen: R-OS-05.

### US-E29-002: SBOM je Release
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich zu jedem Release eine vollständige SBOM für Plugins, Theme und Container-Images veröffentlichen, damit Abhängigkeiten und Schwachstellen nachvollziehbar sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** ltq-distribution
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Release-Tag, When die Pipeline läuft, Then entsteht je Artefakt eine SBOM im Format CycloneDX 1.5 oder SPDX 2.3 und wird mit dem Release veröffentlicht.
  - AK2: Given die SBOM, When sie geprüft wird, Then enthält sie alle PHP- (Composer), JavaScript- (npm) und Betriebssystempakete mit Version und Lizenz.
  - AK3: Given eine neue CVE, When die SBOMs der ausgerollten Releases abgeglichen werden, Then sind betroffene Releases innerhalb von 24 h identifiziert (Verbindung US-E23-006).
- **Hinweise:** Anforderungen: R-OS-05, R-SEC-03.

### US-E29-003: Lizenzprüfung von Abhängigkeiten in CI
- **Persona:** P10
- **Story:** Als Entwickler möchte ich, dass die CI jede neue Abhängigkeit auf GPL-Kompatibilität prüft, damit keine inkompatible Lizenz in ein Release gelangt.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Abhängigkeit mit Lizenz außerhalb der Allowlist (GPLv3-kompatibel), When ein Merge Request sie hinzufügt, Then schlägt die Pipeline mit Lizenzname und Paket fehl.
  - AK2: Given eine Ausnahme, When sie genehmigt wird, Then ist sie mit Begründung und Prüfer im Repository dokumentiert.
  - AK3: Given ein Release-Tag, When die Pipeline läuft, Then wird aus der SBOM (US-E29-002) eine Datei THIRD-PARTY-NOTICES mit Paket, Version, Lizenz und Copyright-Inhaber erzeugt, dem Release-Artefakt beigelegt und in der Administration verlinkt.
  - AK4: Given ein Drittplugin soll in die Distribution aufgenommen werden, When die Distributionsprüfung läuft, Then schlägt sie fehl, sofern das Plugin nicht GPL-kompatibel lizenziert ist, einen Lizenzschlüssel benötigt oder einen proprietären externen Dienst als Pflichtvoraussetzung aufruft.
- **Hinweise:** Anforderungen: R-OS-05, R-OS-06, R-OS-01.

### US-E29-004: Öffentliche Repositories
- **Persona:** P10
- **Story:** Als Entwickler möchte ich Theme, alle Eigen-Plugins und die Deployment-Artefakte in öffentlichen Repositories auf einer europäischen Plattform finden, damit ich Code prüfen, selbst hosten und beitragen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** Repository-Organisation ltq auf Forgejo mit Spiegel nach Codeberg (ADR-0021, keine eigene Komponente)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Release, When es ausgeliefert wird, Then ist der exakte Quellstand als signierter Tag öffentlich verfügbar.
  - AK2: Given jedes Repository, When es aufgerufen wird, Then enthält es README, LICENSE, CONTRIBUTING, SECURITY (Verweis auf US-E19-004) und CHANGELOG.
  - AK3: Given jedes Moodle-Plugin, When es veröffentlicht wird, Then ist es zusätzlich im Moodle-Plugin-Verzeichnis eingereicht.
- **Hinweise:** Ob auch die SaaS-Steuerungsschicht (Portal, Billing, Operator) öffentlich wird, ist geschäftsstrategisch zu entscheiden. Anforderungen: R-OS-08, R-OS-04.

### US-E29-005: Changelogs und semantische Versionierung
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich zu jedem Release einen verständlichen Changelog mit Hinweisen zu Breaking Changes lesen, damit ich Auswirkungen auf meine Instanz einschätze.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Plugin
- **Modul:** ltq-distribution, ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Release, When es veröffentlicht wird, Then enthält CHANGELOG.md Abschnitte Added, Changed, Deprecated, Removed, Fixed, Security nach Keep a Changelog.
  - AK2: Given eine inkompatible Änderung, When sie released wird, Then erhöht sich die Major-Version und der Changelog nennt Migrationsschritte.
- **Hinweise:** Anforderungen: R-OS-08.

### US-E29-006: CI-Matrix über Moodle, PHP und Datenbanken
- **Persona:** P10
- **Story:** Als Entwickler möchte ich jedes Plugin und das Theme gegen Moodle 5.0 bis 5.3, alle jeweils unterstützten PHP-Versionen und PostgreSQL, MariaDB und MySQL testen, damit Kunden und Selbsthoster jede unterstützte Kombination nutzen können.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Merge Request, When die Pipeline läuft, Then laufen PHPUnit, Behat, PHPCS (Moodle-Standard), PHPDoc, Mustache-Lint, Grunt und Savepoint-Check für jede Kombination der Matrix.
  - AK2: Given die Matrix, When sie definiert ist, Then leitet sie sich aus den offiziellen Anforderungen je Moodle-Version ab und wird bei jedem neuen Moodle-Release innerhalb von 14 Tagen aktualisiert.
  - AK3: Given eine fehlschlagende Kombination, When der Merge angefragt wird, Then ist er blockiert.
  - AK4: Given die Matrix, When sie vollständig läuft, Then dauert ein Lauf höchstens 60 Minuten durch Parallelisierung.
- **Hinweise:** Anforderungen: R-VK-04, R-VK-01.

### US-E29-007: Upgrade-Tests
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Upgrades von Plugin-Version n-1 auf n und von Moodle-Version x auf jede höhere unterstützte Version automatisiert mit realistischen Daten testen, damit Wellen-Updates (US-E23-004) nicht an Datenmigrationen scheitern.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** ltq-ci, ltq-testdata
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein synthetischer Referenzdatensatz mit 1.000 Nutzern und 100 Kursen auf Version n-1, When das Upgrade auf n läuft, Then ist es fehlerfrei und Datensatzzahlen aller Plugin-Tabellen sind unverändert oder erwartungsgemäß migriert.
  - AK2: Given jedes Paar aus Quell- und Zielversion innerhalb 5.0 bis 5.3 (5.0 nach 5.1, 5.2 und 5.3; 5.1 nach 5.2 und 5.3; 5.2 nach 5.3) sowie jedes Minor-Upgrade vom vorletzten auf den letzten Patchstand, When der Upgrade-Test läuft, Then besteht er für PostgreSQL, MariaDB und MySQL.
  - AK3: Given ein Upgrade, When es auf der Referenzinstanz läuft, Then dauert es unter 10 Minuten (Vorgabe aus US-E23-004).
  - AK4: Given eine Referenzinstanz auf Moodle 5.0 mit Webserver-Docroot auf dem Moodle-Wurzelverzeichnis, mindestens einem gebündelten Drittplugin und einer config.php aus der 5.0-Installation, When der Upgrade-Test auf 5.1 und direkt auf 5.2 und 5.3 mit den offiziellen Deployment-Artefakten (US-E20-006) läuft, Then zeigt der Webserver-Docroot danach auf das Verzeichnis public, alle Plugins liegen in den Pfaden der neuen Struktur, config.php verweist auf keine Pfade der alten Struktur, Login, Kursseite und ein Plugin-Endpunkt liefern HTTP 200 und config.php sowie Dateien außerhalb von public sind per HTTP nicht abrufbar (HTTP 403 oder 404); fehlt die Docroot-Umstellung oder liegt ein Plugin noch im alten Pfad, schlägt der Test mit einer Meldung fehl, die den fehlenden Schritt nennt.
- **Hinweise:** Datenbanken wie in der CI-Matrix US-E29-006. Der Referenzdatensatz ist synthetisch statt anonymisiert, in gleicher Größe und Struktur (OP-5.QA-03). AK4 bezieht sich auf PP-09 aus Phase 3 (Verzeichnisumbau /public in Moodle 5.1, betrieb-14, tracker-39) und gilt auch für die Migration bestehender Instanzen (US-E20-007) und Managed-Instanzen (US-E23-012). Anforderungen: R-VK-04, R-VK-01, R-VK-02.

### US-E29-008: Doppelte Testsuite ohne und mit KI-Paket
- **Persona:** P10
- **Story:** Als Entwickler möchte ich die vollständige Testsuite in zwei Läufen ausführen, einmal ohne und einmal mit installiertem KI-Paket, damit nachgewiesen ist, dass die Plattform ohne KI vollständig funktioniert und das KI-Paket nichts bricht.
- **Priorität:** Must | **Release:** R2 | **Komponente:** Plugin
- **Modul:** ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die volle Versionsmatrix, When die Pipeline läuft, Then laufen alle Tests von Theme und Plugin-Suite einmal ohne und einmal mit KI-Paket und beide Läufe müssen grün sein.
  - AK2: Given der Lauf ohne KI-Paket, When der Code durchsucht wird, Then enthalten Theme und Plugin-Suite keine Referenz auf Klassen oder Strings des KI-Pakets.
  - AK3: Given der Lauf mit KI-Paket, When es anschließend deinstalliert wird, Then ist die Suite erneut grün und es bleiben keine Tabellen, Konfigurationswerte oder Dateien des KI-Pakets zurück.
- **Hinweise:** Release R2, weil das KI-Paket erst ab R2 existiert; die Pipeline-Struktur wird im MVP vorbereitet (E28). Anforderungen: R-KI-12, R-KI-05.

### US-E29-009: Beiträge an Moodle und gebündelte Drittplugins upstream
- **Persona:** P10
- **Story:** Als Entwickler möchte ich Fehlerkorrekturen und Erweiterungspunkte an Moodle HQ und an die Maintainer gebündelter Drittplugins einreichen statt lokale Patches dauerhaft zu pflegen, damit Core und Drittplugins unverändert bleiben und die Community profitiert.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** Upstream-Beiträge ohne eigene Komponente (ADR-0011)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Core-Problem, das ein Plugin oder Theme nur mit Workaround lösen kann, When es identifiziert ist, Then existiert innerhalb von 30 Tagen ein Issue im Moodle-Tracker mit Verlinkung im eigenen Repository.
  - AK2: Given ein Kalenderjahr ab R2, When Bilanz gezogen wird, Then sind mindestens 6 Patches eingereicht und ihr Status öffentlich dokumentiert.
  - AK3: Given ein lokaler Patch an einem gebündelten Drittplugin, When er ausgeliefert wird, Then steht er im öffentlichen Patch-Register mit Begründung, Link zum Upstream-Merge-Request und Status, und der Merge Request ist spätestens 30 Tage nach der Auslieferung eingereicht.
  - AK4: Given ein gebündeltes Drittplugin, When die CI läuft, Then weicht sein Code nur durch Patches, die im Patch-Register geführt sind, vom Upstream-Tag ab, sonst schlägt der Build fehl.
  - AK5: Given ein lokaler Patch ist 6 Monate nach der Einreichung upstream nicht angenommen, When die Quartalsprüfung läuft, Then liegt eine dokumentierte Entscheidung vor: Plugin ersetzen, Patch verwerfen oder Wartung dauerhaft übernehmen.
- **Hinweise:** AK2 gilt als Ziel erst ab R2; AK1, AK3, AK4 und AK5 gelten ab MVP. Anforderungen: R-OS-07, R-CC-01, R-OS-06.

### US-E29-010: Deinstallationstest ohne Datenreste
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich jedes Plugin rückstandslos deinstallieren können, damit ausprobierte Funktionen keine Altlasten hinterlassen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Plugin mit erzeugten Testdaten, When es über die Moodle-Plugin-Verwaltung deinstalliert wird, Then enthält die Datenbank 0 Tabellen, 0 config_plugins-Einträge, 0 Capabilities, 0 Tasks und 0 Events des Plugins.
  - AK2: Given dieselbe Deinstallation, When moodledata und Caches geprüft werden, Then existieren keine Dateien mit der Komponente des Plugins.
  - AK3: Given eine Neuinstallation nach Deinstallation, When das Plugin wieder installiert wird, Then gelingt die Installation ohne Fehler.
- **Hinweise:** Anforderungen: R-CC-03, R-DOD-04.

### US-E29-011: Signierte und reproduzierbare Releases
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Release-Artefakte und Container-Images signieren und reproduzierbar bauen, damit Manipulationen in der Lieferkette erkennbar sind.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** ltq-distribution, ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Container-Image ohne gültige Signatur, When es im Cluster gestartet werden soll, Then verweigert die Admission-Policy den Start.
  - AK2: Given ein Release-Tag, When das Plugin-ZIP zweimal unabhängig gebaut wird, Then sind die Prüfsummen identisch.
- **Hinweise:** Anforderungen: R-SEC-03, R-OS-05.

### US-E29-012: Vorab-Kompatibilität mit Moodle 6.0
- **Persona:** P10
- **Story:** Als Entwickler möchte ich einen nicht blockierenden CI-Lauf gegen den Moodle-Hauptzweig, damit Anpassungen für Moodle 6.0 früh sichtbar werden.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Moodle-Hauptzweig, When der nächtliche Lauf erfolgt, Then werden Ergebnisse und Deprecation-Warnungen je Plugin in einem Dashboard angezeigt.
  - AK2: Given eine neue Deprecation, When sie erstmals auftritt, Then entsteht automatisch ein Ticket im betroffenen Repository.
- **Hinweise:** Anforderungen: R-VK-01.

### US-E29-013: Beitragsleitfaden und Community-Prozess
- **Persona:** P10
- **Story:** Als externer Entwickler möchte ich einen klaren Beitragsweg mit DCO, Review-Zusagen und Verhaltenskodex, damit meine Beiträge angenommen werden können.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** CONTRIBUTING, Community-Prozess (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein externer Merge Request, When er eingereicht wird, Then erhält er innerhalb von 10 Werktagen ein erstes Review.
  - AK2: Given jeder Commit, When er gemergt werden soll, Then trägt er eine DCO-Signatur; sonst blockiert die CI.
- **Hinweise:** Anforderungen: R-OS-08, R-OS-07.

### US-E29-014: Usability-Messung mit SUS und Task-Success je Persona
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich, dass jedes Release nachweislich die Usability-Ziele je Persona erreicht, damit Kernaufgaben ohne Schulung gelingen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** Prozess Release-Management (keine Komponente), Behat-Szenarien in ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Release-Kandidat, When moderierte Usability-Tests mit mindestens 5 Personen je Persona durchgeführt werden, die in diesem Release Stories mit Priorität Must haben, Then liegt der SUS-Mittelwert je Persona bei mindestens 80; ein niedrigerer Wert blockiert die Freigabe, sofern der Auftraggeber keine dokumentierte Ausnahme erteilt.
  - AK2: Given ein versionierter Aufgabenkatalog mit mindestens 5 Kernaufgaben je getesteter Persona, When die Tests laufen, Then werden Task-Success-Rate, Bearbeitungszeit und Klickzahl je Aufgabe erfasst und erreichen mindestens 80 % Erfolg sowie höchstens 3 Klicks bei als Kernaufgabe markierten Aufgaben.
  - AK3: Given die Ergebnisse, When das Release veröffentlicht wird, Then liegen sie anonymisiert in docs/ und jede Zielverfehlung ist als Story oder Fehler mit Persona-Bezug erfasst.
  - AK4: Given ein Folge-Release mit Änderungen an einer Kernaufgabe, When es freigegeben wird, Then wurde diese Aufgabe mit mindestens 3 Personen der betroffenen Persona erneut getestet.
- **Hinweise:** Klickzahlen zusätzlich automatisiert als Behat-Szenarien. Ergänzt den Einzeltest des Setup-Assistenten in US-E14-001/AK2. Anforderungen: R-UX-03, R-UX-01.

### US-E29-015: Dokumentation für Admins, Lehrende und Entwickler je Komponente
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich zu jeder Komponente aktuelle Dokumentation für Admins, Lehrende und Entwickler finden, damit Einrichtung, Nutzung und Erweiterung ohne Support gelingen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** ltq-docs, ltq-devkit
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Theme-, Plugin- oder Starter-Site-Release, When die Release-Prüfung läuft, Then gibt es Admin-Doku (Installation, Einstellungen, Feature-Flag, Deinstallation, Datenschutz), aufgabenorientierte Anwenderdoku für Lehrende und Autorinnen sowie Entwicklerdoku. Fehlt ein Teil, schlägt die Prüfung fehl.
  - AK2: Given die Doku, When sie veröffentlicht wird, Then ist sie je Release versioniert, öffentlich, auf Deutsch und Englisch verfügbar und lädt keine externen Ressourcen.
  - AK3: Given die Doku-Website, When axe-core läuft, Then gibt es 0 Verstöße der Stufen serious und critical.
  - AK4: Given 5 Personen der Persona P02 vor dem ersten MVP-Release, When sie eine Kernaufgabe nur mit der Lehrenden-Doku lösen sollen, Then gelingt dies mindestens 4 von 5.
- **Hinweise:** ADR-0001. Ergänzt US-E28-011 (Entwicklerdoku der Erweiterungspunkte) und US-E12-012. Anforderungen: R-DOD-05, R-OS-08.

### US-E29-016: Clean-Core-Prüfung in CI und Betrieb
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich automatisch nachweisen, dass Moodle Core in jedem Artefakt und jeder Instanz unverändert ist, damit Updates ohne Konflikte möglich bleiben.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** ltq-ci, SaaS: Helm-Chart
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Container-Image oder Release-Artefakt, When die Pipeline läuft, Then wird der Core-Code gegen den offiziellen Moodle-Tag verglichen und jede Abweichung außerhalb der Plugin-Verzeichnisse und der config.php blockiert den Build.
  - AK2: Given laufende Instanzen, When die tägliche Integritätsprüfung läuft, Then lösen geänderte Core-Dateien einen Alarm im Monitoring (US-E23-001) aus.
  - AK3: Given Theme und Eigen-Plugins, When die statische Analyse läuft, Then gibt es 0 Composer-Patches oder Dateiüberschreibungen auf Core-Pfade und 0 Aufrufe als intern markierter Core-APIs ohne dokumentierte Ausnahme.
- **Hinweise:** Ergänzt US-E29-009 und US-E29-010. Anforderungen: R-CC-01, R-CC-03, R-DOD-01.

### US-E29-017: Sicherheitsmeldungen gebündelter Plugins überwachen und Mindestversionen erzwingen
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Sicherheitsmeldungen aller gebündelten Drittplugins automatisch überwachen und Mindestversionen in der Distribution erzwingen, damit keine Instanz eine bekannte Schwachstelle ausliefert.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** ltq-distribution, ltq-advisories
- **Herkunft:** abgeleitet aus OP-2.05 (Sicherheitshistorie)
- **Akzeptanzkriterien:**
  - AK1: Given ein gebündeltes Plugin, When in dessen Repository eine Security Advisory oder ein als Sicherheitsrelease gekennzeichneter Eintrag erscheint, Then entsteht innerhalb von 24 Stunden ein Ticket mit Schweregrad, betroffenen Versionen und Instanzen.
  - AK2: Given eine in der Distribution hinterlegte Mindestversion je Plugin (z. B. mod_customcert ab dem Release mit dem jüngsten Fix), When ein Build eine ältere Version enthält, Then bricht die Pipeline mit einer Meldung ab, die Plugin, Version und Advisory nennt.
  - AK3: Given eine kritische Schwachstelle (CVSS ab 9,0) in einem gebündelten Plugin, When kein Fix verfügbar ist, Then kann der Betrieb das Plugin über das Feature-Flag instanzübergreifend abschalten, ohne Daten zu löschen, und der Vorgang wird im Audit-Log festgehalten.
  - AK4: Given der Release-Prozess, When ein Hauptrelease freigegeben wird, Then liegt für jedes gebündelte Plugin ein dokumentierter Abgleich mit den Advisories vor (Security-Review nach US-E19-013).
- **Hinweise:** Grundlage `docs/offene-punkte/op-2.05-sicherheitshistorie.md`: mod_customcert mit mehr als zehn Advisories 2026, darunter CVE-2026-30884 (kritisch); Auflagen auch für logstore_xapi und auth_saml2. Bezug ADR-0010, US-E19-005, US-E19-013, US-E14-004. Anforderungen: R-SEC-03, R-OS-07, R-CC-02.

