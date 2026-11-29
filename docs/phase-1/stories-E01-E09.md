# Phase 1: User Stories E01 bis E09

Stand: 2026-11-07 · Herkunft: **abgeleitet** (aus Personas 01-personas.md und Story Map 02-epics-und-schema.md) · Status: Entwurf zur Validierung

Geltende Regeln: Schema und Release-Schnitte aus 02-epics-und-schema.md. Alle Stories dieser Datei sind ohne KI umsetzbar. Clean Core: Umsetzung ausschließlich über offizielle Moodle-Erweiterungspunkte (Output API, Mustache, SCSS, ES-Module, Hooks API, Callbacks, Web Services, Plugin-Typen); wo Moodle die Funktion bereits mitbringt, steht „Core-Funktion konfigurieren“.

Gemeinsame Annahmen für alle AK:
- „Feature-Flag“ meint den Schalter in der Steuerkonsole (E14). Ist ein Flag aus, erscheinen keine Fehlermeldungen, keine leeren Container und keine toten Links; bereits gespeicherte Daten bleiben erhalten.
- „Mobile“ meint Viewport 360 x 800 px; „Desktop“ meint 1280 x 800 px.
- Klickzahlen zählen ab der jeweils genannten Startseite, ohne Login.
- Screenreader-Prüfung mit NVDA (Firefox) und VoiceOver (iOS Safari).
- Eine Fehlermeldung gilt als verständlich, wenn sie (1) in der Sprache der Oberfläche ohne Fehlercodes, Klassennamen oder Stacktraces formuliert ist, (2) die Ursache in einem Satz nennt, (3) eine nächste Handlung oder einen Kontakt nennt und (4) als Live-Region angesagt sowie dem auslösenden Feld per aria-describedby zugeordnet ist.
- „Referenzseiten“ und „Kernseiten“ meinen die versionierte Liste docs/qa/referenzseiten.md (KS-01 bis KS-30, davon 20 mit [R]).

---

## E01: Login, Registrierung, Onboarding

Epic-Ziel: Lernende und Lehrende gelangen ohne Hürden auf die Plattform und verstehen in den ersten fünf Minuten, wo sie anfangen. Anmeldung, Registrierung und Erstorientierung sind gebrandet, barrierefrei und datensparsam.

### US-E01-001: Gebrandete, barrierefreie Login-Seite
- **Persona:** P01
- **Story:** Als Lernende möchte ich eine klare Login-Seite im Erscheinungsbild meiner Organisation sehen, damit ich sicher bin, am richtigen Ort zu sein, und mich schnell anmelden kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Mandant hat Logo, Primärfarbe und Hintergrundbild hinterlegt When eine nicht angemeldete Person die Login-Seite aufruft Then werden Logo, Farbe und Bild des Mandanten angezeigt und der Kontrast aller Texte beträgt mindestens 4,5:1.
  - AK2: Given die Login-Seite ist geladen When die Person nur die Tastatur nutzt Then erreicht sie Benutzername, Passwort, „Passwort vergessen“ und „Anmelden“ in logischer Reihenfolge mit sichtbarem Fokus und kann sich ohne Maus anmelden.
  - AK3: Given ein Screenreader ist aktiv When eine Anmeldung mit falschem Passwort scheitert Then wird die Fehlermeldung als Live-Region angesagt, ist dem Feld per aria-describedby zugeordnet und der Fokus springt auf das erste fehlerhafte Feld.
  - AK4: Given Mobile When die Login-Seite geladen wird Then gibt es kein horizontales Scrollen und die Seite erreicht Lighthouse Accessibility mindestens 95.
- **Hinweise:** Design-Tokens aus E12, Branding-Daten aus E15. Login-Template über Theme-Override von core/loginform. Anforderungen: R-FX-01, R-A11Y-01, R-PERF-02.

### US-E01-002: Single Sign-on als Hauptweg
- **Persona:** P01
- **Story:** Als Lernende möchte ich mich mit dem Konto meiner Hochschule oder meines Unternehmens per Klick anmelden, damit ich mir kein weiteres Passwort merken muss.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq, local_ltqsso
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein SAML2- oder OIDC-Identitätsanbieter ist konfiguriert When die Login-Seite geladen wird Then erscheint der SSO-Button oberhalb des lokalen Logins mit dem vom Admin vergebenen Namen und Logo.
  - AK2: Given der Admin hat „nur SSO“ gewählt When die Login-Seite geladen wird Then ist das lokale Login-Formular ausgeblendet und über einen Admin-Notfallpfad weiterhin erreichbar.
  - AK3: Given eine Person klickt den SSO-Button When der Identitätsanbieter die Anmeldung bestätigt Then landet sie nach höchstens 1 Klick auf der Plattform auf der ursprünglich angeforderten Seite.
  - AK4: Given der Identitätsanbieter ist nicht erreichbar When die Person den SSO-Button nutzt Then erscheint die Meldung „Die Anmeldung über [IdP-Name] ist gerade nicht erreichbar. Bitte versuchen Sie es später oder wenden Sie sich an [Kontakt des Mandanten].“ als Live-Region, und die Antwort enthält keinen Stacktrace.
- **Hinweise:** Konfiguration der Authentifizierungs-Plugins in E16. Darstellung über Core-Callback für Identitätsanbieter (loginpage_idp_list). Anforderungen: R-OS-03, R-UX-01, R-A11Y-02.

### US-E01-003: Passwort zurücksetzen ohne Hürden
- **Persona:** P01
- **Story:** Als Lernende möchte ich mein Passwort selbst zurücksetzen, damit ich nicht auf den Support warten muss.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Login-Seite When die Person „Passwort vergessen“ wählt und ihre E-Mail-Adresse absendet Then erhält sie innerhalb von 2 Minuten eine gebrandete E-Mail mit einem zeitlich begrenzten Link (Core-Funktion konfigurieren, Gültigkeit Standard 30 Minuten).
  - AK2: Given eine nicht registrierte E-Mail-Adresse wird eingegeben When das Formular abgesendet wird Then zeigt die Plattform dieselbe neutrale Bestätigung wie bei registrierten Adressen (keine Kontoaufzählung).
  - AK3: Given die Passwortrichtlinie verlangt 12 Zeichen When die Person ein neues Passwort eingibt Then werden die Regeln vor der Eingabe angezeigt und Verstöße per Screenreader angesagt.
- **Hinweise:** Core-Funktion konfigurieren; Theme liefert nur Templates und Texte. OWASP ASVS 5.0.0, Kapitel V6 Authentication (Authentifizierung; Repository OWASP/ASVS, Pfad 5.0/en/0x15-V6-Authentication.md) (E19). Anforderungen: R-SEC-01, R-A11Y-02.

### US-E01-004: Einwilligungen bei der Selbstregistrierung
- **Persona:** P01
- **Story:** Als Interessentin eines Bildungsanbieters möchte ich mich selbst registrieren und die Nutzungsbedingungen verständlich bestätigen, damit ich ohne Wartezeit starten kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: auth_email (Konfiguration), Kern: tool_policy (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK2: Given Richtlinien sind im Core-Richtlinienwerkzeug (tool_policy) hinterlegt When die Person die Registrierung bestätigt Then muss sie jede Pflichtrichtlinie einzeln aktiv zustimmen, optionale Einwilligungen sind standardmäßig nicht angehakt.
  - AK3: Given das Feature-Flag „Selbstregistrierung“ ist aus When jemand die Registrierungs-URL direkt aufruft Then erscheint ein Hinweis „Registrierung nicht möglich“ ohne PHP-Fehler.
- **Hinweise:** Core-Funktion konfigurieren (auth_email, tool_policy). Keine vorab angehakten Einwilligungen (DSGVO Art. 7, kein Dark Pattern). Registrierungsablauf, Double-Opt-in, Domain-Regeln und Rate-Limiting regelt US-E16-004. AK1 entfallen (Formularfelder in US-E16-004). Anforderungen: R-DS-01, R-CC-02.
### US-E01-005: Einführungstour beim ersten Login
- **Persona:** P01
- **Story:** Als neue Lernende möchte ich beim ersten Login eine kurze Tour durch die wichtigsten Bereiche, damit ich weiß, wo ich Kurse, Fristen und Hilfe finde.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: tool_usertours (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Person meldet sich zum ersten Mal an When das Dashboard lädt Then startet eine Tour mit höchstens 5 Schritten, die mit „Überspringen“ in 1 Klick beendet werden kann.
  - AK2: Given die Tour wurde beendet oder übersprungen When die Person sich erneut anmeldet Then startet die Tour nicht noch einmal und ist über das Hilfemenü jederzeit erneut aufrufbar.
  - AK3: Given die Tour läuft When die Person nur Tastatur oder Screenreader nutzt Then ist jeder Schritt per Tab und Escape bedienbar und der Schritttext wird vorgelesen.
  - AK4: Given das Feature-Flag „Onboarding-Touren“ ist aus When eine neue Person sich anmeldet Then erscheint keine Tour und kein Fehler.
- **Hinweise:** Core-Funktion konfigurieren (User Tours, tool_usertours); Plugin liefert vorkonfigurierte, übersetzte Touren je Rolle. Anforderungen: R-UX-02, R-A11Y-02, R-CC-02.

### US-E01-006: Minimale Profilvervollständigung
- **Persona:** P01
- **Story:** Als Lernende möchte ich beim ersten Login nur Sprache, Zeitzone und Benachrichtigungskanal festlegen, damit Fristen und Nachrichten für mich korrekt ankommen.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqonboarding
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein erster Login When der Assistent erscheint Then enthält er genau 3 Felder mit vorausgefüllten Werten aus Browser-Sprache und Browser-Zeitzone.
  - AK2: Given die Person klickt „Später“ When sie weiterarbeitet Then werden die Standardwerte gespeichert und der Assistent erscheint nicht erneut.
  - AK3: Given Mobile When der Assistent angezeigt wird Then ist er als Vollbild-Dialog ohne horizontales Scrollen bedienbar.
- **Hinweise:** Speichert über Core-Benutzereinstellungen (user preferences), keine eigene Tabelle. Anforderungen: R-UX-01, R-DS-01.

### US-E01-007: Startcheckliste für Lehrende
- **Persona:** P02
- **Story:** Als Lehrender möchte ich beim ersten Login eine Checkliste mit den nächsten Schritten (Kurs öffnen, Ankündigung schreiben, Teilnehmende prüfen), damit ich ohne Schulung loslegen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqonboarding
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Person hat in mindestens einem Kurs die Rolle Lehrende When sie das Dashboard öffnet Then sieht sie eine Checkliste mit höchstens 5 Punkten, jeder Punkt führt in 1 Klick zur Zielseite.
  - AK2: Given ein Punkt ist erledigt (z. B. erste Ankündigung gepostet) When die Person zurückkehrt Then ist der Punkt automatisch abgehakt.
  - AK3: Given die Person blendet die Checkliste aus When sie sich erneut anmeldet Then bleibt sie ausgeblendet und ist im Hilfemenü wieder einblendbar.
- **Hinweise:** Abhängig von E02-006 (Lehrenden-Dashboard). Erkennung erledigter Punkte über Core-Events. Anforderungen: R-UX-02, R-UX-03.

### US-E01-008: Darstellungsvorlieben beim Einstieg
- **Persona:** P01
- **Story:** Als Lernende mit Sehbeeinträchtigung möchte ich Schriftgröße, Kontrastmodus und reduzierte Bewegung früh einstellen, damit ich die Plattform von Anfang an gut nutzen kann.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine angemeldete Person When sie das Darstellungsmenü im Benutzermenü öffnet Then kann sie Schriftgröße (100, 125, 150 %), Hell/Dunkel (ab R2 zusätzlich hoher Kontrast nach US-E12-013), leseerleichternde Schrift (US-E18-008) und reduzierte Bewegung in höchstens 2 Klicks ändern.
  - AK2: Given das Betriebssystem meldet prefers-reduced-motion oder prefers-color-scheme When eine Person sich zum ersten Mal anmeldet Then übernimmt die Plattform diese Werte als Voreinstellung.
  - AK3: Given eine Einstellung wurde geändert When die Person sich auf einem anderen Gerät anmeldet Then gilt die Einstellung dort ebenfalls.
- **Hinweise:** Tokens und Modi aus E12, Prüfung in E18. Speicherung als Core-Benutzereinstellung. Diese Story liefert Menü und geräteübergreifende Synchronisation; die Werte richten sich nach den Fachstories: leseerleichternde Schrift in US-E18-008, reduzierte Bewegung in US-E12-004 (höchstens 0,01 s), hoher Kontrast in US-E12-013 (R2). Anforderungen: R-A11Y-02, R-DES-01.

### US-E01-009: Anmeldung per Einmal-Link
- **Persona:** P01
- **Story:** Als gelegentliche Teilnehmerin einer Verbandsschulung möchte ich mich per Einmal-Link aus meiner E-Mail anmelden, damit ich kein Passwort verwalten muss.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Plugin
- **Modul:** auth_ltqmagiclink (nur falls auth_magic nicht portiert wird)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Feature-Flag „Einmal-Link“ ist an When eine Person ihre E-Mail-Adresse eingibt Then erhält sie einen Link, der höchstens 15 Minuten und genau einmal gültig ist.
  - AK2: Given ein Link wurde bereits genutzt When er erneut aufgerufen wird Then erscheint ein neutraler Hinweis mit Option, einen neuen Link anzufordern.
  - AK3: Given das Flag ist aus When jemand einen alten Link aufruft Then erscheint die normale Login-Seite ohne Fehler.
- **Hinweise:** Eigener Plugin-Typ auth_; Sicherheitsprüfung in E19. Für Rollen mit Bewertungsrechten standardmäßig gesperrt. Anforderungen: R-SEC-01, R-CC-02.

### US-E01-010: Gastzugang für Schnupperkurse
- **Persona:** P01
- **Story:** Als Interessentin möchte ich einen Schnupperkurs ohne Konto ansehen, damit ich vor einer Buchung den Stil des Angebots kenne.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: enrol_guest (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs ist für Gastzugang freigegeben When eine nicht angemeldete Person die Startseite öffnet Then erreicht sie den Kurs in höchstens 2 Klicks ohne Login.
  - AK2: Given eine Gastsitzung When die Person versucht, eine Abgabe oder einen Forenbeitrag zu speichern Then erscheint ein Hinweis mit Link zur Registrierung und es werden keine personenbezogenen Daten gespeichert.
- **Hinweise:** Core-Funktion konfigurieren (Gastzugang, enrol_guest). Verknüpfung mit E16 (E-Commerce). Anforderungen: R-UX-01, R-DS-01.

### US-E01-011: Tracking-Dienste Dritter auf Login- und Registrierungsseiten
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Analyse-Pixel externer Werbe- oder Analyseanbieter auf der Login-Seite einbinden, damit ich Conversion messen kann.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Login-Seite When sie geladen wird Then werden keine Anfragen an Hosts außerhalb der Mandanten-Domain und der freigegebenen EU-Dienste gesendet (geprüft per Content Security Policy).
- **Hinweise:** Begründung Won't: widerspricht DSGVO by design und Positionierung (souverän, EU). Datensparsame Nutzungsmessung ohne Drittanbieter erfolgt in E10.

---

## E02: Dashboard und Navigation

Epic-Ziel: Jede Person sieht nach dem Login sofort, was als Nächstes zu tun ist, und erreicht jede Kernaufgabe in höchstens 3 Klicks. Die Navigation ist flach, konsistent und vollständig per Tastatur und Screenreader nutzbar.

### US-E02-001: „Als Nächstes“ auf dem Dashboard
- **Persona:** P01
- **Story:** Als Lernende möchte ich auf dem Dashboard die eine nächste Aufgabe über alle Kurse sehen, damit ich ohne Suchen weiterlernen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** block_ltqnext
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende ist in mindestens einem Kurs mit Aktivitätsabschluss eingeschrieben When sie das Dashboard öffnet Then zeigt der Block die nächste offene Aktivität nach Frist, sonst nach Kursreihenfolge, und öffnet sie in 1 Klick.
  - AK2: Given alle Aktivitäten sind abgeschlossen When das Dashboard lädt Then zeigt der Block „Alles erledigt“ und einen Link zum Kurskatalog statt eines leeren Bereichs.
  - AK3: Given ein Screenreader When der Block fokussiert wird Then werden Aktivitätsname, Kurs und Frist als eine zusammenhängende Linkbeschriftung vorgelesen.
  - AK4: Given das Feature-Flag „Als Nächstes“ ist aus When das Dashboard lädt Then fehlt der Block ohne Fehler und ohne Leerraum.
- **Hinweise:** Nutzt Core Completion API und Kalender-API. Mobile-Unterstützung siehe E04-004. Anforderungen: R-UX-01, R-A11Y-02, R-CC-02.

### US-E02-002: Fristen der nächsten 7 Tage
- **Persona:** P01
- **Story:** Als Lernende möchte ich alle Fristen der nächsten 7 Tage auf einen Blick sehen, damit ich keine Abgabe verpasse.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq, Kern: block_timeline (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende hat Fristen in mehreren Kursen When sie das Dashboard öffnet Then zeigt der Zeitleisten-Block die Fristen der nächsten 7 Tage chronologisch, überfällige Einträge oben und farbunabhängig mit Text „überfällig“ markiert.
  - AK2: Given eine Frist wird angezeigt When die Lernende darauf klickt Then öffnet sich die Aktivität in 1 Klick.
  - AK3: Given Mobile When das Dashboard lädt Then steht der Fristenbereich direkt unter „Als Nächstes“ und vor der Kursübersicht.
- **Hinweise:** Core-Funktion konfigurieren (block_timeline); Theme liefert Anordnung und Darstellung. Anforderungen: R-UX-01, R-A11Y-01.

### US-E02-003: Kursübersicht mit Fortschritt
- **Persona:** P01
- **Story:** Als Lernende möchte ich meine Kurse als Karten mit Fortschritt sehen, damit ich erkenne, wo ich stehe.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq, Kern: block_myoverview (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Kurse mit aktiviertem Abschluss When die Kursübersicht lädt Then zeigt jede Karte Kursbild, Titel und Fortschritt in Prozent als Zahl und als Balken mit Textalternative.
  - AK2: Given mehr als 12 Kurse When die Übersicht lädt Then sind Filter (laufend, zukünftig, abgeschlossen, favorisiert) und Suche ohne Neuladen der Seite verfügbar.
  - AK3: Given ein Kurs ohne Bild When die Karte gerendert wird Then erscheint ein aus der Primärfarbe generiertes Muster statt eines Platzhalterbilds.
- **Hinweise:** Core-Funktion konfigurieren (block_myoverview); Mustache-Override im Theme. Anforderungen: R-UX-01, R-A11Y-01.

### US-E02-004: Flache Primärnavigation
- **Persona:** P01
- **Story:** Als Lernende möchte ich eine Hauptnavigation mit wenigen eindeutigen Einträgen, damit ich mich nicht in Menüs verliere.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende ist angemeldet When eine beliebige Seite lädt Then enthält die im Browser angezeigte Primärnavigation höchstens 5 Einträge (Start, Meine Kurse, Kalender, Nachrichten, Hilfe), Admins können Einträge über die Core-Einstellung custommenuitems ergänzen; das Ergebnis ist auf jeder unterstützten Moodle-Version gleich, unabhängig von der Rendertechnik der Navigation.
  - AK2: Given Mobile When die Person das Menü öffnet Then erscheint eine Navigationsleiste oder ein Menü, das per Escape schließt und den Fokus an den Auslöser zurückgibt.
  - AK3: Given die aktuelle Seite gehört zu einem Navigationseintrag When die Seite lädt Then ist der Eintrag visuell und mit aria-current markiert.
- **Hinweise:** Umsetzung über Primärnavigations-API des Boost-Parents; keine Core-Änderung. Ab Moodle 5.3 werden Primär- und Sekundärnavigation in React gerendert; ein Mustache-Override wirkt dort nur auf die Darstellung ohne JavaScript. Die Umsetzung erfolgt ab 5.3 daher über Design-Tokens und den Hook primary_extend, bis 5.2 zusätzlich über Template-Overrides (OP-5.FP01). Die AK werden auf allen unterstützten Versionen gleich geprüft. Anforderungen: R-UX-01, R-A11Y-02, R-CC-01.

### US-E02-005: Globale Suche über Kurse und Inhalte
- **Persona:** P01
- **Story:** Als Lernende möchte ich über alle meine Kurse hinweg nach Inhalten suchen, damit ich Material schnell wiederfinde.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** Kern: search_solr (Konfiguration), Suchdienst (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Core-Volltextsuche ist mit einem EU-gehosteten Suchserver verbunden When eine Lernende einen Begriff eingibt Then erscheinen Treffer nur aus Kursen, auf die sie Zugriff hat, innerhalb von 2 Sekunden.
  - AK2: Given ein neues Dokument wird in einem Kurs hochgeladen When der Index-Task gelaufen ist (höchstens 15 Minuten) Then ist es auffindbar.
  - AK3: Given der Suchserver ist nicht erreichbar When gesucht wird Then erscheint ein Hinweis und die Plattform bleibt bedienbar.
- **Hinweise:** Core-Funktion konfigurieren (Global Search, search_solr); SaaS stellt Solr je Mandant bereit (E23). Anforderungen: R-UX-01, R-DS-03.

### US-E02-006: Lehrenden-Dashboard mit offenen Bewertungen
- **Persona:** P02
- **Story:** Als Lehrender möchte ich auf dem Dashboard alle unbewerteten Abgaben über alle meine Kurse sehen, damit ich ohne Kurs-für-Kurs-Suche bewerten kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** block_ltqgrading
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Lehrender hat unbewertete Abgaben in 3 Kursen When er das Dashboard öffnet Then zeigt der Block die Anzahl je Aktivität, sortiert nach ältester Abgabe.
  - AK2: Given ein Eintrag im Block When der Lehrende ihn anklickt Then öffnet sich die Bewertungsansicht der ersten unbewerteten Abgabe in 1 Klick.
  - AK3: Given eine Person hat keine Lehrrolle When das Dashboard lädt Then wird der Block nicht angezeigt.
  - AK4: Given das Feature-Flag ist aus When das Dashboard lädt Then fehlt der Block ohne Fehler.
- **Hinweise:** Unterstützt mindestens mod_assign, mod_quiz (manuell zu bewertende Fragen), mod_forum (bewertete Foren). Verknüpft mit E06-001. Anforderungen: R-UX-01, R-CC-02.

### US-E02-007: Teamstatus für Führungskräfte
- **Persona:** P05
- **Story:** Als Führungskraft möchte ich in einer Ansicht sehen, welche Teammitglieder Pflichtschulungen offen oder überfällig haben, damit ich gezielt erinnern kann.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Plugin
- **Modul:** n/a (verworfen; Team-Sicht in local_ltqteamview)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Führungskraft ist über die Core-Rolle im Benutzerkontext ihren Teammitgliedern zugeordnet When sie das Dashboard öffnet Then sieht sie je Person Status „erledigt, offen, überfällig“ als Text und Symbol.
  - AK2: Given ein Teammitglied ist überfällig When die Führungskraft „Erinnern“ wählt Then wird in 1 Klick eine vordefinierte Nachricht über die Core-Messaging-API gesendet und der Versand protokolliert.
  - AK3: Given eine Person ohne Teamzuordnung When das Dashboard lädt Then wird der Block nicht angezeigt.
- **Hinweise:** Verworfen: doppelt zu US-E10-003 (Team-Sicht) und US-E11-006 (Team-Compliance-Status mit Erinnern-Aktion); die Erreichbarkeit vom Dashboard ist mit US-E11-006/AK3 abgedeckt, ersetzt durch US-E10-003 und US-E11-006. Ursprünglicher Hinweis: Abhängigkeit E10 (Reporting) und E11 (Pflichtschulungen). Sichtbarkeit nur nach Betriebsvereinbarung konfigurieren (E19).
### US-E02-008: Dashboard-Vorlagen je Rolle
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich je Rolle ein Standard-Dashboard festlegen, damit Lernende, Lehrende und Führungskräfte passende Startseiten erhalten.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqbuilder
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Admin hat für die Rolle Lehrende eine Vorlage gespeichert When ein Lehrender sich erstmals anmeldet Then erhält er die Blöcke der Vorlage.
  - AK2: Given der Admin ändert eine Vorlage und wählt „Für alle zurücksetzen“ When die Aktion bestätigt wird Then werden die Dashboards der Rolle zurückgesetzt und der Admin sieht vorab die Anzahl betroffener Personen.
  - AK3: Given eine Person gehört mehreren Rollen an When sie sich anmeldet Then gilt die Vorlage der höchsten konfigurierten Priorität.
- **Hinweise:** Baut auf Core-Funktion „Standard-Dashboard zurücksetzen“ auf. Abhängigkeit E13 (Builder) und E14 (Presets). Anforderungen: R-PROD-05, R-UX-01.

### US-E02-009: Konsistente Orientierung und Sprunglinks
- **Persona:** P01
- **Story:** Als Lernende, die mit Tastatur oder Screenreader arbeitet, möchte ich auf jeder Seite Sprunglinks, eine Brotkrumennavigation und eindeutige Seitentitel, damit ich mich schnell orientiere.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine beliebige Seite When die erste Tab-Taste gedrückt wird Then erscheint der Link „Zum Inhalt springen“ und setzt den Fokus auf die Hauptüberschrift.
  - AK2: Given eine Seite innerhalb eines Kurses When sie lädt Then hat sie genau eine h1, einen Seitentitel nach Muster „Seite | Kurs | Mandant“ und eine Brotkrumennavigation mit nav-Landmarke.
  - AK3: Given ein automatisierter Test mit axe-core When er auf 20 Referenzseiten läuft Then meldet er 0 Verstöße der Stufen kritisch und schwerwiegend.
- **Hinweise:** Querschnitt E18. Anforderungen: R-A11Y-01, R-A11Y-02.

### US-E02-010: Dashboard persönlich anordnen
- **Persona:** P01
- **Story:** Als Lernende möchte ich Bereiche meines Dashboards ein- und ausblenden und umsortieren, damit es zu meiner Arbeitsweise passt.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Admin erlaubt persönliche Anpassung When die Lernende „Dashboard anpassen“ wählt Then kann sie Bereiche per Ziehen oder per Tastatur (Schaltflächen „nach oben“, „nach unten“) umsortieren.
  - AK2: Given eine Anpassung wurde gespeichert When die Lernende „Zurücksetzen“ wählt Then gilt wieder die Rollenvorlage aus US-E02-008.
- **Hinweise:** Core-Bearbeitungsmodus für Dashboard-Blöcke nutzen, Theme vereinfacht die Bedienung. Anforderungen: R-PROD-05, R-A11Y-02.

### US-E02-011: Gebündelte Benachrichtigungen
- **Persona:** P01
- **Story:** Als Lernende möchte ich Benachrichtigungen gebündelt und nach Kurs gruppiert sehen, damit mich nicht jede Kleinigkeit unterbricht.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende hat 10 ungelesene Benachrichtigungen aus 3 Kursen When sie die Glocke öffnet Then sieht sie die Einträge nach Kurs gruppiert und kann alle in 1 Klick als gelesen markieren.
  - AK2: Given eine neue Benachrichtigung trifft ein When ein Screenreader aktiv ist Then wird die Zahl ungelesener Benachrichtigungen höflich (aria-live polite) angesagt, ohne den Fokus zu verschieben.
  - AK3: Given die Lernende öffnet die Benachrichtigungseinstellungen When sie E-Mail für Foren deaktiviert Then werden ab dem Speichern keine Forums-E-Mails mehr an sie versendet (nächster Versandlauf; Core-Funktion konfigurieren).
- **Hinweise:** Core Messaging/Notification API; Darstellung im Theme. E-Mail-Zusammenfassung (Digest) über Core-Forumseinstellung. Anforderungen: R-UX-01, R-A11Y-02.

### US-E02-012: Stabile Reihenfolge der Kurs-Sekundärnavigation je Rolle
- **Persona:** P02
- **Story:** Als Lehrender möchte ich die Kursfunktionen in der Sekundärnavigation immer in derselben, für meine Rolle festgelegten Reihenfolge finden, damit ich häufige Seiten wie Teilnehmende, Bewertungen und Rechte nicht im Menü „Mehr“ suchen muss.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet aus Phase 3 (PP-30)
- **Akzeptanzkriterien:**
  - AK1: Given der Admin hat in den Theme-Einstellungen für die Rolle Lehrende die Reihenfolge „Kurs, Teilnehmende, Bewertungen, Berichte, Fragensammlung“ festgelegt und die ersten 3 Einträge angeheftet When ein Lehrender in 3 verschiedenen Kursen die Kursseite öffnet Then zeigt die Sekundärnavigation in allen 3 Kursen dieselbe Reihenfolge und die angehefteten Einträge stehen außerhalb von „Mehr“.
  - AK2: Given dieselbe Konfiguration When die Seite auf Desktop und auf Mobile geladen wird Then sind die 3 angehefteten Einträge bei beiden Breiten direkt sichtbar und die Reihenfolge der Einträge in „Mehr“ ist bei beiden Breiten identisch.
  - AK3: Given ein konfigurierter Eintrag ist nicht verfügbar (Plugin deaktiviert oder fehlende Capability) oder ein Plugin ergänzt einen nicht konfigurierten Eintrag When die Seite lädt Then entfällt der nicht verfügbare Eintrag ohne Lücke und ohne Fehler, der ergänzte Eintrag erscheint am Ende von „Mehr“, und kein Eintrag wird ohne die zugehörige Capability angezeigt; ist das Feature-Flag aus, gilt die Core-Reihenfolge.
  - AK4: Given Tastaturbedienung und Screenreader When der Lehrende die Sekundärnavigation nutzt Then ist der aktive Eintrag mit aria-current markiert, „Mehr“ wird mit Rolle und Anzahl der Einträge angesagt und schließt per Escape mit Fokusrückgabe an den Auslöser.
- **Hinweise:** Bezug PP-30 (Einträge wandern je nach Features und Bildschirmgröße ins Menü „Mehr“). Umsetzung im Theme durch Sortieren der Knoten der Core-Sekundärnavigation vor dem Rendern, keine Core-Änderung; bis Moodle 5.2 über Layout und Mustache-Override, ab 5.3 wird die Sekundärnavigation in React gerendert, dort über die Knotenreihenfolge vor dem Rendern und Tokens (OP-5.FP01); Rechteprüfung bleibt beim Core. Konfiguration als Teil des Presets exportierbar (E14). Verwandt: US-E02-004, US-E02-009, US-E05-004. Anforderungen: R-UX-01, R-A11Y-02, R-CC-01, R-CC-02, R-VK-03, R-FX-03.

### US-E02-013: Lernkatalog mit Filtern und Selbstbuchung
- **Persona:** P01
- **Story:** Als Lernende möchte ich in einem Katalog aller für mich buchbaren Kurse nach Thema, Sprache, Dauer, Format und Kompetenz filtern und einen passenden Kurs direkt selbst buchen, damit ich ohne Anfrage bei der Weiterbildungsverwaltung das richtige Angebot finde und starte.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqcatalog
- **Herkunft:** abgeleitet aus Phase 4 (L-F01)
- **Akzeptanzkriterien:**
  - AK1: Given der Katalog enthält 200 sichtbare Kurse mit gepflegten Metadaten (Thema, Sprache, Dauer in Stunden, Format, Kompetenz) When die Lernende die Filter Sprache „Deutsch“ und Format „Online im Selbststudium“ setzt Then zeigt die Ergebnisliste ohne Neuladen der Seite innerhalb von 2 Sekunden nur Kurse, die beide Kriterien erfüllen, nennt die Trefferzahl als Text und überträgt die gesetzten Filter in die URL, sodass ein kopierter Link dieselbe Ergebnisliste öffnet.
  - AK2: Given ein Kurs hat eine aktive, vom Admin für den Katalog freigegebene Einschreibemethode (Selbsteinschreibung ohne Schlüssel) When die Lernende auf der Kurskarte „Jetzt buchen“ wählt und bestätigt Then ist sie in höchstens 2 Klicks ab Katalogseite im Kurs eingeschrieben, die Einschreibung erscheint in den Core-Einschreibemethoden des Kurses und der Kurs steht danach in ihrer Kursübersicht.
  - AK3: Given ein Kurs hat keine freigegebene Einschreibemethode, die Methode ist abgelaufen oder die Höchstzahl an Teilnehmenden ist erreicht When die Lernende die Kurskarte öffnet Then wird keine Schaltfläche „Jetzt buchen“ angezeigt, stattdessen erscheint ein verständlicher Hinweis mit Grund und Kontakt, und ein direkter Aufruf der Buchungs-URL legt keine Einschreibung an; Kurse ohne Sichtbarkeit für die Person erscheinen weder in Treffern noch in Trefferzahlen.
  - AK4: Given Tastaturbedienung und Screenreader When die Lernende Filter setzt und entfernt Then sind alle Filter als beschriftete Formularelemente in einer Gruppe mit Überschrift erreichbar, die geänderte Trefferzahl wird höflich (aria-live polite) angesagt, ohne den Fokus zu verschieben, und „Alle Filter zurücksetzen“ setzt den Fokus auf die Überschrift der Ergebnisliste; ist das Feature-Flag aus, verweist der Katalog-Link ohne Fehler auf die Core-Kursübersicht.
- **Hinweise:** Lücke L-F01 (Feature F01). Katalog ohne KI-Empfehlungen; Reihenfolge der Treffer nach Titel oder Startdatum, nicht personalisiert. Filterwerte aus Core-Kursfeldern (Custom Course Fields) und Kompetenzrahmen des Core, Buchung ausschließlich über Core-Enrol-Plugins, deren Freigabe für den Katalog im Einschreibe-Assistenten erfolgt (E16); Deinstallation lässt alle Einschreibungen unverändert. Filterbezeichnungen übersetzbar, Metadaten je Sprache pflegbar. Verwandt: US-E02-003, US-E02-005, US-E16-005, US-E01-010. Anforderungen: R-UX-01, R-A11Y-01, R-A11Y-02, R-CC-01, R-CC-02, R-CC-03, R-KI-01, R-FX-02, R-PROD-09.

---

## E03: Kursseite und Aktivitäten erleben

Epic-Ziel: Lernende verstehen auf jeder Kursseite Aufbau, Fortschritt und nächsten Schritt und können Inhalte aller unterstützten Formate barrierefrei nutzen. Lange, unübersichtliche Kursseiten werden durch Struktur und Fokus ersetzt.

### US-E03-001: Kursstart mit „Weiter lernen“
- **Persona:** P01
- **Story:** Als Lernende möchte ich beim Öffnen eines Kurses sofort meinen Fortschritt und einen Button „Weiter lernen“ sehen, damit ich dort weitermache, wo ich aufgehört habe.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** block_ltqnext, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs mit Aktivitätsabschluss When eine Lernende die Kursseite öffnet Then zeigt der Kurs-Header Fortschritt in Prozent und „Weiter lernen“, der zur zuletzt besuchten offenen Aktivität führt (1 Klick).
  - AK2: Given die Lernende hat den Kurs noch nie betreten When die Seite lädt Then lautet der Button „Kurs starten“ und führt zur ersten Aktivität.
  - AK3: Given der Kurs hat keinen Aktivitätsabschluss When die Seite lädt Then entfällt die Fortschrittsanzeige ohne Leerraum.
- **Hinweise:** Core Completion API und Log-Store für zuletzt besuchte Aktivität; nur Lesezugriff. Anforderungen: R-UX-01.

### US-E03-002: Einklappbare Abschnitte mit gemerktem Zustand
- **Persona:** P01
- **Story:** Als Lernende möchte ich Kursabschnitte ein- und ausklappen und den Zustand behalten, damit lange Kurse übersichtlich bleiben.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs mit 10 Abschnitten When die Lernende ihn erstmals öffnet Then ist der aktuelle Abschnitt aufgeklappt, alle anderen sind eingeklappt.
  - AK2: Given die Lernende klappt Abschnitte um When sie den Kurs später auf einem anderen Gerät öffnet Then ist derselbe Zustand hergestellt.
  - AK3: Given Tastaturbedienung When ein Abschnittskopf fokussiert ist Then schalten Enter und Leertaste den Zustand und aria-expanded wird korrekt gesetzt.
- **Hinweise:** Core-Funktion konfigurieren (Kursformat Themen, Core-Zustandsspeicherung); Theme ergänzt Darstellung. Anforderungen: R-UX-01, R-A11Y-02.

### US-E03-003: Aktivitätsabschluss verständlich anzeigen
- **Persona:** P01
- **Story:** Als Lernende möchte ich bei jeder Aktivität sehen, was für den Abschluss nötig ist und ob ich es erfüllt habe, damit ich meinen Fortschritt steuern kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Aktivität mit Abschlussbedingungen When die Kursseite lädt Then zeigt die Aktivität jede Bedingung als Text mit Status „erledigt“ oder „offen“, nicht nur als Farbe.
  - AK2: Given manuelle Abschlussmarkierung ist aktiv When die Lernende „Als erledigt markieren“ klickt Then ändert sich der Status ohne Neuladen und der Gesamtfortschritt im Kurs-Header aktualisiert sich.
  - AK3: Given ein Screenreader When der Abschluss-Button fokussiert wird Then wird Aktivitätsname und aktueller Status vorgelesen.
- **Hinweise:** Core-Funktion konfigurieren (Core Completion, activity_information Template-Override). Anforderungen: R-A11Y-01, R-UX-01.

### US-E03-004: Fokusmodus für Aktivitäten
- **Persona:** P01
- **Story:** Als Lernende möchte ich eine Aktivität ohne Seitenleisten und Blöcke im Fokusmodus bearbeiten, damit ich konzentriert lernen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine geöffnete Aktivität When die Lernende „Fokusmodus“ wählt Then werden Kursindex und Blockleiste ausgeblendet und die Inhaltsbreite auf höchstens 80 Zeichen je Zeile begrenzt.
  - AK2: Given der Fokusmodus ist aktiv When die Lernende Escape drückt oder den Schalter erneut betätigt Then kehrt die normale Ansicht zurück und der Fokus bleibt auf dem Schalter.
  - AK3: Given der Modus wurde aktiviert When die Lernende die nächste Aktivität öffnet Then bleibt er aktiv bis zum Abschalten.
- **Hinweise:** Rein im Theme (ES-Modul, Benutzereinstellung). Anforderungen: R-UX-01, R-A11Y-02.

### US-E03-005: H5P-Inhalte responsiv und barrierefrei
- **Persona:** P01
- **Story:** Als Lernende möchte ich interaktive H5P-Inhalte auf jedem Gerät und mit Tastatur nutzen, damit ich nicht ausgeschlossen werde.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: mod_h5pactivity (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine H5P-Aktivität (mod_h5pactivity) When sie auf Mobile geöffnet wird Then passt sich der Inhalt an die Breite an ohne horizontales Scrollen der Seite.
  - AK2: Given eine Auswahl der im Preset freigegebenen H5P-Inhaltstypen When eine Person sie nur per Tastatur bedient Then ist jede Interaktion ohne Maus abschließbar.
  - AK3: Given eine bewertete H5P-Aktivität When die Lernende sie abschließt Then wird das Ergebnis per xAPI an das Bewertungsbuch übertragen und Abschluss gesetzt.
- **Hinweise:** Core-Funktion konfigurieren (mod_h5pactivity, Inhaltsspeicher). Preset enthält eine Positivliste geprüfter Inhaltstypen (A11y-Prüfung in E18). Theme-Styles für H5P über Core-Callback. Anforderungen: R-OS-03, R-A11Y-01.

### US-E03-006: SCORM-Pakete abspielen und fortsetzen
- **Persona:** P01
- **Story:** Als Mitarbeitende möchte ich zugekaufte SCORM-Lernmodule direkt im Kurs abspielen und später fortsetzen, damit ich Pflichtschulungen ohne externes Portal absolviere.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: mod_scorm (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein SCORM-1.2- oder SCORM-2004-Paket When die Lernende es startet und unterbricht Then wird der Lernstand gespeichert und beim nächsten Start fortgesetzt.
  - AK3: Given Mobile When ein SCORM-Paket startet Then öffnet es in der Fokusansicht (US-E12-006) im selben Fenster mit sichtbarem „Zurück zum Kurs“, nicht in einem Pop-up.
- **Hinweise:** SCORM über mod_scorm aus dem Kern. Upload, Referenzpakete und Auswertung in US-E17-002. cmi5 einschließlich Flag-Verhalten ausschließlich in US-E17-005 (R3, setzt US-E17-004 voraus). AK2 und AK4 (cmi5) entfallen. Anforderungen: R-OS-03.
### US-E03-007: Verständliche Zugangsvoraussetzungen
- **Persona:** P01
- **Story:** Als Lernende möchte ich bei gesperrten Aktivitäten in Klartext sehen, was ich vorher erledigen muss, damit ich den Weg dorthin kenne.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Aktivität ist durch eine Voraussetzung gesperrt When die Kursseite lädt Then erscheint der Satz „Verfügbar, sobald du X abgeschlossen hast“ mit Link auf X.
  - AK2: Given eine Voraussetzung ist ein Datum When die Kursseite lädt Then wird das Datum im Format der Benutzersprache und Zeitzone angezeigt.
  - AK3: Given ein Screenreader When eine gesperrte Aktivität fokussiert wird Then wird „gesperrt“ und die Voraussetzung vorgelesen.
- **Hinweise:** Core-Funktion konfigurieren (Core Availability API); Theme passt Darstellung an. Lernpfade siehe E07-003. Anforderungen: R-UX-01, R-A11Y-01.

### US-E03-008: Videos mit Untertiteln und Transkript
- **Persona:** P01
- **Story:** Als Lernende mit Hörbeeinträchtigung möchte ich Videos mit Untertiteln und einem Transkript ansehen, damit ich die Inhalte vollständig verstehe.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq, tiny_ltqa11yhint
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Video mit hinterlegter WebVTT-Datei When es abgespielt wird Then lassen sich Untertitel per Tastatur ein- und ausschalten und die Einstellung bleibt für weitere Videos erhalten.
  - AK2: Given ein Transkript ist hinterlegt When die Seite lädt Then steht ein Link „Transkript anzeigen“ direkt unter dem Video.
  - AK3: Given ein Video ohne Untertitel When eine Lehrende es einbettet Then erhält sie im Editor einen Hinweis auf fehlende Untertitel (siehe US-E05-006).
- **Hinweise:** Core-Funktion konfigurieren (media_videojs); Theme stylt Player-Steuerung mit ausreichendem Kontrast. Anforderungen: R-A11Y-01, R-A11Y-02, R-DS-02.

### US-E03-009: Vor und zurück zwischen Aktivitäten
- **Persona:** P01
- **Story:** Als Lernende möchte ich am Ende jeder Aktivität zur vorherigen oder nächsten Aktivität springen, damit ich nicht zur Kursseite zurück muss.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Aktivität ist geöffnet When die Lernende ans Seitenende scrollt Then sieht sie „Zurück: Name“ und „Weiter: Name“ und erreicht die nächste Aktivität in 1 Klick.
  - AK2: Given die nächste Aktivität ist gesperrt When die Navigation gerendert wird Then wird die nächste verfügbare Aktivität verlinkt und die gesperrte mit Grund genannt.
  - AK3: Given Mobile When die Navigation angezeigt wird Then sind beide Ziele mindestens 44 x 44 px groß.
- **Hinweise:** Core-Funktion konfigurieren (Aktivitätsnavigation); Theme-Override der Darstellung. Anforderungen: R-UX-01, R-A11Y-02.

### US-E03-010: Persönliche Notizen zu Aktivitäten
- **Persona:** P01
- **Story:** Als Lernende möchte ich zu jeder Aktivität private Notizen anlegen, damit ich Gedanken beim Lernen festhalte.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Plugin
- **Modul:** local_ltqnotes
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine geöffnete Aktivität When die Lernende „Notiz“ wählt und Text eingibt Then wird die Notiz automatisch alle 10 Sekunden gespeichert und ist nur für sie sichtbar.
  - AK2: Given die Lernende fordert ihren Datenexport an When der Export erstellt wird Then enthält er alle Notizen (Privacy API).
  - AK3: Given das Feature-Flag ist aus When die Aktivität geöffnet wird Then fehlt der Notiz-Schalter, gespeicherte Notizen bleiben erhalten.
- **Hinweise:** Core-Notizen (notes) sind für Lehrende gedacht, daher eigenes Plugin mit Privacy Provider. Anforderungen: R-DS-01.

### US-E03-011: Geschätzte Bearbeitungszeit
- **Persona:** P01
- **Story:** Als berufsbegleitend Lernende möchte ich bei jeder Aktivität die geschätzte Bearbeitungszeit sehen, damit ich meine Lernzeit planen kann.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqworktime
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Kursautorin hat bei einer Aktivität „15 Minuten“ eingetragen When die Kursseite lädt Then erscheint „ca. 15 Min.“ an der Aktivität und die Summe offener Zeit im Abschnittskopf.
  - AK2: Given keine Zeit ist eingetragen When die Seite lädt Then entfällt die Angabe ohne Platzhalter.
- **Hinweise:** Eingabefeld über Core-Callback coursemodule_standard_elements. Abhängigkeit E05. Anforderungen: R-UX-01.

### US-E03-012: Automatischer Countdown zur nächsten Aktivität
- **Persona:** P01
- **Story:** Als Lernende möchte ich nach einer Aktivität per Countdown automatisch zur nächsten weitergeleitet werden, damit ich im Lernfluss bleibe.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Aktivität ist abgeschlossen When die Lernende auf der Seite bleibt Then erfolgt keine automatische Weiterleitung.
- **Hinweise:** Begründung Won't: zeitgesteuerte Weiterleitung verletzt WCAG 2.2.1 und 2.2.2, erzeugt Druck (Autoplay-Muster). Ersatz: US-E03-009.

---

## E04: Mobile Nutzung und Offline

Epic-Ziel: Lernende nutzen die Plattform auf dem Smartphone so gut wie am Laptop, im Browser und in der offiziellen Moodle-App, und können ausgewählte Inhalte offline bearbeiten, ohne dass Daten verloren gehen.

### US-E04-001: Vollständig responsive Oberfläche
- **Persona:** P01
- **Story:** Als Lernende möchte ich jede Seite auf meinem Smartphone ohne Zoomen und seitliches Scrollen nutzen, damit ich unterwegs lernen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Viewport-Breite von 320 px When eine der 20 Referenzseiten (Dashboard, Kursseite, Aufgabe, Test, Forum, Profil u. a.) lädt Then gibt es kein horizontales Scrollen der Seite (WCAG 1.4.10).
  - AK2: Given Text wird im Browser auf 200 % vergrößert When die Referenzseiten geladen werden Then gehen keine Inhalte oder Funktionen verloren.
  - AK3: Given Mobile über simuliertes 4G When das Dashboard lädt Then ist Largest Contentful Paint unter 2,5 Sekunden.
  - AK4: Given breite Tabellen (z. B. Bewertungsbuch) When sie auf Mobile angezeigt werden Then scrollt nur die Tabelle in einem beschrifteten, per Tastatur fokussierbaren Container.
- **Hinweise:** Querschnitt E12 und E18. Anforderungen: R-A11Y-02, R-PERF-01.

### US-E04-002: Ausreichend große Bedienelemente
- **Persona:** P01
- **Story:** Als Lernende mit eingeschränkter Feinmotorik möchte ich große, gut getrennte Touch-Ziele, damit ich nicht danebentippe.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Mobile (360 x 800 CSS-px) When ein automatisierter Test alle interaktiven Elemente der Referenzseiten misst Then ist jedes Element mindestens 24 x 24 CSS-px groß, oder ein Kreis mit 24 CSS-px Durchmesser, zentriert auf dem Element, schneidet weder ein anderes Ziel noch den Kreis eines anderen zu kleinen Ziels (WCAG 2.5.8).
  - AK2: Given Drag-and-drop-Interaktionen When sie auf Mobile verwendet werden Then gibt es für jede eine Alternative per Einzeltipp (WCAG 2.5.7).
  - AK3: Given Mobile When der Test die primären Aktionen misst, also Anmelden, Weiter lernen, Abgeben sowie Speichern und weiter, Then ist jede mindestens 44 x 44 CSS-px groß. Die Liste der primären Aktionen wird im Theme als Token oder Markierung gepflegt, auf die der Test zugreift.
- **Hinweise:** Tokens für Mindestgrößen in E12. Anforderungen: R-A11Y-01.

### US-E04-003: Branding der offiziellen Moodle-App
- **Persona:** P01
- **Story:** Als Lernende möchte ich in der offiziellen Moodle-App die Farben und das Logo meiner Organisation sehen, damit App und Web als ein Produkt erscheinen.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Mandant hat Branding gesetzt When eine Lernende sich in der Moodle-App mit der Instanz verbindet Then lädt die App ein aus den Tokens erzeugtes Stylesheet mit Primärfarbe und Logo.
  - AK2: Given das Branding wird im Theme geändert When die App neu gestartet wird Then ist die Änderung innerhalb von 1 Stunde sichtbar.
  - AK3: Given Dunkelmodus ist am Gerät aktiv When die App startet Then sind alle Kontraste mindestens 4,5:1.
- **Hinweise:** Core-Funktion konfigurieren (mobilecssurl, Web Service für Mobile). Keine eigene App, siehe US-E04-010. Anforderungen: R-FX-01.

### US-E04-004: Eigene Plugins in der App nutzbar
- **Persona:** P01
- **Story:** Als Lernende möchte ich Funktionen der Plugin-Suite (z. B. „Als Nächstes“, Zertifikate) auch in der Moodle-App sehen, damit ich nicht zwischen App und Browser wechseln muss.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** Mobile-Unterstützung je Plugin der Suite (db/mobile.php)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Eigenplugin mit Mobile-Unterstützung When die Lernende die App öffnet Then wird die Funktion mit gleichem Inhalt wie im Web angezeigt.
  - AK2: Given ein Plugin ohne Mobile-Unterstützung When eine Aktivität in der App geöffnet wird Then erscheint „Im Browser öffnen“ mit automatischer Anmeldung statt eines Fehlers.
  - AK3: Given ein Feature-Flag ist aus When die App die Instanz abfragt Then liefert die Instanz die Funktion nicht aus und die App zeigt keinen Fehler.
- **Hinweise:** Umsetzung über db/mobile.php (offizieller Erweiterungspunkt der Moodle-App). Gilt ab R2 für alle weiteren Eigenentwicklungen. Als Nächstes und Mein Feedback sind über US-E04-011 bereits in R1.5 abgedeckt. Anforderungen: R-CC-01, R-UX-01.

### US-E04-005: Kursinhalte für offline herunterladen
- **Persona:** P01
- **Story:** Als Azubi im Außendienst möchte ich einen Kurs vor einer Reise herunterladen, damit ich ohne Netz weiterlernen kann.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Admin hat Kursdownload im Preset aktiviert When die Lernende in der App „Kurs herunterladen“ wählt Then werden Dateien, Seiten, Textmedien und H5P-Inhalte gespeichert und die Größe vorab angezeigt.
  - AK2: Given das Gerät ist offline When die Lernende heruntergeladene Inhalte öffnet Then sind sie lesbar und als offline verfügbar markiert.
  - AK3: Given der Admin hat Kursdownload deaktiviert When die App geöffnet wird Then fehlt die Option ohne Fehler.
- **Hinweise:** Core-Funktion konfigurieren (Download-Einstellungen der Moodle-App, Kursdownload). Anforderungen: R-UX-01, R-CC-02.

### US-E04-006: Offline bearbeiten ohne Datenverlust
- **Persona:** P01
- **Story:** Als Lernende möchte ich Tests und Forenbeiträge offline bearbeiten und später synchronisieren, damit keine Arbeit verloren geht.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Test ist für Offline-Bearbeitung freigegeben When die Lernende ihn offline beantwortet und das Gerät wieder online geht Then werden die Antworten innerhalb von 5 Minuten synchronisiert und die Lernende erhält eine Bestätigung.
  - AK2: Given die Frist ist während der Offline-Zeit abgelaufen When synchronisiert wird Then werden die Antworten nicht verworfen, sondern als verspätet markiert und der Lehrende sieht den Offline-Zeitstempel.
  - AK3: Given ein Synchronisationskonflikt (gleicher Forenbeitrag online geändert) When synchronisiert wird Then bleiben beide Fassungen erhalten und die Lernende wählt.
- **Hinweise:** Core-Funktion konfigurieren (Offline-Modus Quiz, Forum in der Moodle-App). Verhalten bei Fristen mit E06 abstimmen. Anforderungen: R-UX-01.

### US-E04-007: Push-Benachrichtigungen mit dokumentiertem Datenfluss
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Push-Benachrichtigungen für die App aktivieren und den Datenfluss dokumentiert sehen, damit ich Lernende informieren und die Datenschutzbeauftragte überzeugen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** Push-Konfiguration (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Admin aktiviert Push in der Steuerkonsole When er die Einstellung speichert Then zeigt die Konsole, welche Daten an welchen Dienst übertragen werden, und verlinkt die Auftragsverarbeitungsunterlagen.
  - AK2: Given Push ist aktiv When eine Frist in 24 Stunden abläuft Then erhält die Lernende eine Push-Nachricht ohne Kursinhalt im Benachrichtigungstext, nur Titel und Frist.
  - AK3: Given die Lernende deaktiviert Push in ihren Einstellungen When neue Ereignisse auftreten Then erhält sie keine Push-Nachricht mehr.
- **Hinweise:** Annahme: offizielle App nutzt Push-Dienst des Moodle-Projekts; Datenschutzbewertung in E19 offen. Abhängigkeit E14. Anforderungen: R-DS-01, R-DS-03.

### US-E04-008: Installierbare Web-App
- **Persona:** P01
- **Story:** Als Lernende ohne Moodle-App möchte ich die Plattform als Web-App auf meinem Startbildschirm ablegen, damit ich sie wie eine App öffnen kann.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Mandant mit Logo When die Seite in einem Chromium- oder Safari-Browser geladen wird Then liefert das Theme ein gültiges Web-App-Manifest mit Mandantenname, Icons in 192 und 512 px und Primärfarbe.
  - AK2: Given die Web-App ist installiert und offline When sie gestartet wird Then erscheint eine gebrandete Offline-Seite mit Hinweis statt eines Browserfehlers.
- **Hinweise:** Einbindung über Core Hooks API (before_standard_head_html_generation). Keine Offline-Bearbeitung im Browser, dafür US-E04-006. Anforderungen: R-PERF-01, R-FX-01.

### US-E04-009: Datensparmodus
- **Persona:** P01
- **Story:** Als Lernende mit begrenztem Datenvolumen möchte ich einen Datensparmodus, damit große Bilder und Videos nur auf Wunsch laden.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Datensparmodus ist aktiv oder der Browser meldet Save-Data When eine Kursseite lädt Then werden Bilder über 200 KB erst nach Antippen geladen und Videos nicht vorgeladen.
  - AK2: Given der Modus ist aktiv When ein Bild nicht geladen ist Then ist der Alternativtext sichtbar und der Platz reserviert (kein Layoutsprung, CLS unter 0,1).
- **Hinweise:** Lazy Loading für alle Bilder gilt unabhängig davon bereits im MVP (E12). Anforderungen: R-PERF-01, R-PERF-03.

### US-E04-010: Eigene native App je Mandant
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich für jeden Kunden eine eigene native App in den App-Stores veröffentlichen, damit Kunden ihre Marke im Store sehen.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** SaaS
- **Modul:** n/a
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Mandant fragt eine native Marken-App an When der Partner das Paket prüft Then verweist die Produktdokumentation auf offizielle Moodle-App mit Branding (US-E04-003) und Web-App (US-E04-008).
- **Hinweise:** Begründung Won't: je Mandant eigene Store-Konten, Review-Prozesse und Release-Pflege; widerspricht Wellen-Updates (E23). Neu bewerten, falls Nachfrage aus E24 belegt ist. Stattdessen gemeinsame White-Label-Store-App für alle Mandanten in R3 (US-E30-013, ADR-0026).


### US-E04-011: Kernfunktionen der Lernenden in der App
- **Persona:** P01
- **Story:** Als Lernende möchte ich in der offiziellen Moodle-App meine nächste Aufgabe und mein Feedback sehen, damit ich auf dem Smartphone nicht in den Browser wechseln muss.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** block_ltqnext, local_ltqfeedback
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende nutzt die offizielle Moodle-App When sie die Startseite der App öffnet Then sieht sie den Block Als Nächstes mit der nächsten offenen Aktivität samt Kurs und Frist und öffnet sie mit 1 Tipp.
  - AK2: Given eine Lernende öffnet in der App Mein Feedback When Rückmeldungen vorhanden sind Then werden sie mit gleichem Inhalt wie im Web angezeigt.
  - AK3: Given ein Feature-Flag ist aus When die App die Instanz abfragt Then liefert die Instanz die Funktion nicht aus und die App zeigt keinen Fehler.
- **Hinweise:** Umsetzung über db/mobile.php für die Plugins Block Als Nächstes (US-E02-001) und Feedback-Übersicht (US-E06-007). Aus US-E04-004 vorgezogen; weitere Eigenplugins folgen ab R2 über US-E04-004. Anforderungen: R-UX-01.
---

## E05: Kurserstellung und Kurseditor

Epic-Ziel: Kursautorinnen und Lehrende bauen attraktive, barrierefreie Kurse schnell aus Vorlagen und bearbeiten sie direkt auf der Kursseite, ohne sich durch Einstellungsseiten zu kämpfen. Ziel: Kurs aus Vorlage in unter 15 Minuten.

### US-E05-001: Kurs aus Vorlage erstellen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich einen neuen Kurs aus einer Vorlage erzeugen, damit Struktur, Gestaltung und Standardaktivitäten sofort vorhanden sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqtemplates
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given mindestens eine freigegebene Vorlage When die Kursautorin „Neuer Kurs“ wählt Then wählt sie Vorlage, Titel und Kategorie in einem Dialog und der Kurs ist nach höchstens 3 Klicks angelegt.
  - AK2: Given eine Vorlage mit 8 Abschnitten und 12 Aktivitäten When ein Kurs daraus erzeugt wird Then enthält er alle Abschnitte, Aktivitäten, Abschlusseinstellungen und Kursbild, aber keine Nutzerdaten.
  - AK3: Given eine Testperson ohne Vorkenntnisse When sie im Usability-Test einen Kurs aus Vorlage anlegt und mit eigenen Texten füllt Then gelingt dies in unter 15 Minuten (Median über 5 Personen).
  - AK4: Given das Feature-Flag „Kursvorlagen“ ist aus When „Neuer Kurs“ gewählt wird Then öffnet sich das Core-Formular ohne Fehler.
- **Hinweise:** Nutzt Core Backup/Restore API (ohne Nutzerdaten) im Hintergrund, kein eigenes Kopierverfahren. Anforderungen: R-UX-01, R-UX-02.

### US-E05-002: Vorlagenbibliothek pflegen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich bestehende Kurse als Vorlagen veröffentlichen, beschreiben und für Kategorien freigeben, damit Lehrende einheitliche Kurse bauen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqtemplates
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs When die Kursautorin „Als Vorlage veröffentlichen“ wählt Then legt sie Name, Beschreibung, Vorschaubild und Zielkategorien fest und die Vorlage erscheint in der Auswahl der berechtigten Personen.
  - AK2: Given eine Vorlage wird aktualisiert When bereits erzeugte Kurse existieren Then bleiben diese unverändert und die Vorlage erhält eine neue Versionsnummer.
  - AK3: Given eine Instanz wird neu bereitgestellt When der Admin die Vorlagenbibliothek öffnet Then sind mindestens 5 Startvorlagen (Seminar, Selbstlernkurs, Pflichtschulung, Schulfach, Blended Learning) enthalten, und für einen daraus erzeugten Kurs meldet axe-core auf der Kursseite und allen enthaltenen Aktivitäten 0 Verstöße der Stufen serious und critical; alle Bilder haben einen Alternativtext oder sind als dekorativ markiert.
  - AK4: Given eine Vorlage ist nur für Kategorie A freigegeben When eine Lehrende ohne Recht zur Kurserstellung in A die Vorlagenauswahl öffnet oder eine Person ohne die Capability zum Veröffentlichen von Vorlagen die Aktion „Als Vorlage veröffentlichen“ aufruft Then ist die Vorlage für sie nicht sichtbar oder die Aktion ist nicht vorhanden, und ein direkter Aufruf über die URL wird mit einer Berechtigungsmeldung abgewiesen.
- **Hinweise:** Berechtigung über eigene Capability. Startvorlagen didaktisch begründet (Lernziele, formative Checks, Feedback), Abstimmung mit E12 Starter-Sites. Anforderungen: R-A11Y-01, R-SEC-01.

### US-E05-003: Aktivitäten schnell hinzufügen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich Aktivitäten über eine durchsuchbare Auswahl mit Favoriten und Empfehlungen hinzufügen, damit ich nicht jedes Mal suche.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Bearbeitungsmodus ist aktiv When die Kursautorin „Hinzufügen“ in einem Abschnitt wählt Then öffnet sich die Aktivitätsauswahl mit Tabs Favoriten, Empfohlen, Alle und einer Suche, die nach jedem Tastendruck filtert.
  - AK2: Given ein Admin hat Aktivitäten als empfohlen markiert When die Auswahl geöffnet wird Then stehen diese mit einer einzeiligen didaktischen Beschreibung zuerst.
  - AK3: Given Tastaturbedienung When die Auswahl offen ist Then ist sie als modaler Dialog mit Fokusfalle umgesetzt und per Escape schließbar.
- **Hinweise:** Core-Funktion konfigurieren (Aktivitätsauswahl, Empfehlungen); Theme verbessert Darstellung und Texte. Anforderungen: R-UX-01.

### US-E05-004: Direkt auf der Kursseite bearbeiten
- **Persona:** P02
- **Story:** Als Lehrender möchte ich Titel, Sichtbarkeit und Reihenfolge direkt auf der Kursseite ändern, damit ich nicht für jede Kleinigkeit ein Formular öffne.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Bearbeitungsmodus ist aktiv When der Lehrende auf den Stift neben einem Titel klickt Then kann er ihn direkt ändern und mit Enter speichern (2 Klicks inklusive Speichern).
  - AK2: Given eine Aktivität When der Lehrende die Sichtbarkeit umschaltet Then ändert sich der Status ohne Neuladen und die Aktivität ist textlich als „verborgen“ markiert.
  - AK3: Given ein Speichern schlägt fehl (z. B. Sitzung abgelaufen) When der Lehrende speichert Then bleibt die Eingabe im Feld erhalten und eine Fehlermeldung erscheint.
- **Hinweise:** Core-Funktion konfigurieren (inplace_editable, reaktiver Kurseditor ab Moodle 4.x). Anforderungen: R-UX-01.

### US-E05-005: Umsortieren per Maus und Tastatur
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich Abschnitte und Aktivitäten per Ziehen oder per Tastatur verschieben, damit ich Kurse schnell umstrukturiere.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Bearbeitungsmodus ist aktiv When die Kursautorin eine Aktivität zieht und ablegt Then ist die neue Position innerhalb von 1 Sekunde ohne Neuladen gespeichert und über eine Live-Region angesagt; schlägt das Speichern fehl, kehrt die Aktivität an die alte Position zurück und eine Fehlermeldung wird angesagt.
  - AK2: Given Tastaturbedienung When sie „Verschieben“ wählt Then erscheint ein Dialog mit Zielauswahl und die Aktion ist ohne Maus abschließbar.
  - AK3: Given Mobile When verschoben wird Then steht der Dialog „Verschieben nach“ als Alternative zum Ziehen bereit (WCAG 2.5.7).
- **Hinweise:** Core-Funktion konfigurieren (Kurseditor-Verschieben); Theme sorgt für sichtbare Ziele und Fokus. Anforderungen: R-UX-01.

### US-E05-006: Barrierefreiheitsprüfung beim Schreiben
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich im Editor auf Barrieren wie fehlende Alternativtexte und schwache Kontraste hingewiesen werden, damit meine Kurse WCAG-konform sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tiny_ltqa11yhint, tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given TinyMCE ist der Standardeditor When eine Kursautorin ein Bild ohne Alternativtext einfügt Then verlangt der Dialog einen Alternativtext oder die ausdrückliche Markierung „dekorativ“.
  - AK2: Given ein Text mit übersprungener Überschriftenebene und Kontrast unter 4,5:1 When die Kursautorin die Barrierefreiheitsprüfung startet Then werden beide Probleme mit Fundstelle und Behebungshinweis gelistet.
  - AK3: Given die Prüfung ist im Preset aktiv When ein Inhalt mit Fehlern gespeichert wird Then wird gespeichert (kein Blockieren) und ein Hinweis bleibt sichtbar.
- **Hinweise:** Core-Funktion konfigurieren (TinyMCE Accessibility Checker, Alternativtext-Pflicht). Kursweiter Bericht in E18. Anforderungen: R-A11Y-03.

### US-E05-007: Didaktische Inhaltsbausteine
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich im Editor fertige Bausteine wie Lernziele, Hinweisbox, Akkordeon und Reflexionsfrage einfügen, damit Inhalte einheitlich und ansprechend aussehen.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tiny_c4l
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Editor-Plugin ist aktiv When die Kursautorin „Baustein einfügen“ wählt Then stehen mindestens 8 Bausteine zur Auswahl und werden in höchstens 2 Klicks eingefügt.
  - AK2: Given ein eingefügtes Akkordeon When es von Lernenden genutzt wird Then ist es per Tastatur bedienbar und nutzt korrekte ARIA-Attribute.
  - AK3: Given das Feature-Flag ist aus When ein bestehender Inhalt mit Bausteinen angezeigt wird Then bleibt er lesbar (semantisches HTML ohne Abhängigkeit vom Plugin).
- **Hinweise:** Plugin-Typ tiny_. Farben aus Theme-Tokens (E12). Anforderungen: R-A11Y-03, R-DES-01.

### US-E05-008: Kurs aus Sicht der Lernenden prüfen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich mit 1 Klick in die Lernenden-Ansicht wechseln, damit ich Sichtbarkeit und Voraussetzungen prüfen kann.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Kursautorin im Kurs When sie „Als Lernende ansehen“ im Kurs-Header klickt Then wechselt die Rolle in 1 Klick und ein deutlicher Balken zeigt den Vorschaumodus.
  - AK2: Given der Vorschaumodus When sie „Zurück zur Bearbeitung“ klickt Then ist sie in 1 Klick zurück auf derselben Seite.
- **Hinweise:** Core-Funktion konfigurieren (Rolle wechseln); Theme macht sie sichtbar. Anforderungen: R-UX-01.

### US-E05-009: Mehrere Aktivitäten auf einmal bearbeiten
- **Persona:** P02
- **Story:** Als Lehrender möchte ich mehrere Aktivitäten gleichzeitig verbergen, verschieben oder löschen, damit ich Semesterwechsel schnell erledige.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Massenbearbeitungsmodus ist aktiv When der Lehrende 5 Aktivitäten markiert und „Verbergen“ wählt Then sind alle 5 in einem Schritt verborgen.
  - AK2: Given „Löschen“ wird für markierte Aktivitäten gewählt When der Lehrende bestätigt Then nennt der Bestätigungsdialog Anzahl und Namen und die Aktivitäten landen im Papierkorb (wiederherstellbar).
- **Hinweise:** Core-Funktion konfigurieren (Massenbearbeitung ab Moodle 4.4, Papierkorb tool_recyclebin). Anforderungen: R-UX-01.

### US-E05-010: H5P-Inhalte im Inhaltsspeicher erstellen und wiederverwenden
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich H5P-Inhalte zentral erstellen und in mehreren Kursen nutzen, damit ich sie nur einmal pflegen muss.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: core_contentbank (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Inhaltsspeicher einer Kategorie When die Kursautorin einen H5P-Inhalt anlegt Then steht er in allen Kursen der Kategorie zur Auswahl.
  - AK2: Given ein Inhalt wird als Verknüpfung eingebunden When die Kursautorin ihn aktualisiert Then zeigen alle verknüpften Aktivitäten die neue Fassung, Ergebnisse der Lernenden bleiben erhalten.
- **Hinweise:** Core-Funktion konfigurieren (Content Bank, H5P-Editor). Freigegebene Inhaltstypen wie US-E03-005. Anforderungen: R-OS-03.

### US-E05-011: Kurz-Assistent für Kurseinstellungen
- **Persona:** P02
- **Story:** Als Lehrender möchte ich die wichtigsten Kurseinstellungen in einem kurzen Assistenten festlegen, damit ich nicht durch das vollständige Einstellungsformular muss.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqcoursewizard
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs When der Lehrende „Schnelleinstellungen“ öffnet Then sieht er höchstens 6 Felder (Titel, Kurzname, Beginn, Ende, Sichtbarkeit, Abschluss) und einen Link „Alle Einstellungen“.
  - AK2: Given die Felder werden gespeichert When der Lehrende das vollständige Core-Formular öffnet Then sind dieselben Werte gesetzt (Speichern über Core-API update_course, keine eigene Datenhaltung).
  - AK3: Given das Feature-Flag ist aus When ein Lehrender den Kurs öffnet Then fehlt der Einstieg ohne Fehler.
- **Hinweise:** Kein Umbau oder Verstecken von Core-Formularen (Clean Core). Anforderungen: R-UX-01, R-CC-01.

### US-E05-012: Vorlagen über MoodleNet teilen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich Aktivitäten und Kurse als offene Bildungsressourcen teilen, damit andere Einrichtungen sie nachnutzen.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: core_moodlenet (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine MoodleNet-Instanz ist verbunden When die Kursautorin „Teilen“ an einer Aktivität wählt Then wird sie mit gewählter CC-Lizenz übertragen und der Link angezeigt.
  - AK2: Given keine Lizenz gewählt When geteilt werden soll Then verhindert der Dialog das Teilen mit Hinweis.
- **Hinweise:** Core-Funktion konfigurieren (MoodleNet-Integration). Lizenzprüfung in E29. Anforderungen: R-PROD-09.

### US-E05-013: Qualitätscheckliste vor der Kursfreigabe
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich vor der Freigabe eines Kurses eine Checkliste mit Hinweisen zu Struktur, Fristen und Barrierefreiheit erhalten, damit Kursräume unabhängig von der Erfahrung einzelner Lehrender einen gemeinsamen Mindeststandard erreichen.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqquality
- **Herkunft:** abgeleitet aus Phase 3 (PP-27)
- **Akzeptanzkriterien:**
  - AK1: Given ein verborgener Kurs mit einem leeren Abschnitt, einem Abschnitt ohne Titel, einer Aufgabe ohne Abgabefrist und einem Bild ohne Alternativtext When die Kursautorin „Kurs freigeben“ oder „Qualität prüfen“ wählt Then listet die Checkliste genau diese 4 Befunde, gruppiert nach Struktur, Fristen und Barrierefreiheit, jeweils mit Behebungshinweis und einem Link, der die betroffene Stelle in 1 Klick öffnet.
  - AK2: Given die Checkliste enthält Befunde When die Kursautorin „Trotzdem freigeben“ wählt Then wird der Kurs sichtbar geschaltet (kein Blockieren), und beim erneuten Prüfen nach Behebung eines Befunds ist dieser als „erledigt“ markiert.
  - AK3: Given die Barrierefreiheitsprüfung aus US-E18-009 ist deaktiviert oder liefert keinen Wert When die Checkliste läuft Then zeigt der Bereich Barrierefreiheit „nicht geprüft“ mit Begründung statt „keine Befunde“, und eine Person ohne Bearbeitungsrecht im Kurs, die die Checkliste per URL aufruft, wird mit einer Berechtigungsmeldung abgewiesen.
  - AK4: Given Tastatur und Screenreader When die Checkliste geöffnet wird Then ist sie als Dialog mit Fokusfalle umgesetzt, jeder Befund ist mit Kategorie und Status („offen“ oder „erledigt“) als Text vorlesbar, und die Anzahl offener Befunde wird über eine Live-Region angesagt.
- **Hinweise:** Bezug PP-27 (strukturelle Mängel in Kursräumen, Qualität hängt von einzelnen Lehrenden ab). Prüfregeln je Mandant als Preset konfigurierbar (E14). Ergebnisse gelten dem Kurs, nicht der Person: keine Auswertung oder Rangfolge je Lehrender für Dritte (ADR-0007). Ergänzt Vorlagen und Startcheckliste, ersetzt keine Schulung. Verwandt: US-E05-001, US-E05-006, US-E05-007, US-E05-008, US-E01-007, US-E18-009. Anforderungen: R-UX-01, R-UX-02, R-A11Y-03, R-CC-02, R-DS-01.

### US-E05-014: Editor-Profil für MINT-Inhalte
- **Persona:** P03
- **Story:** Als Kursautorin in einem MINT-Fach möchte ich ein Editor-Profil mit Formeleingabe (TeX), Codeblöcken und Einbindung von STACK-Fragen, das Inhalte vor dem Speichern auf Kompatibilität prüft, damit Formeln und Code bei Lernenden korrekt und barrierefrei ankommen.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets
- **Herkunft:** abgeleitet aus Phase 3 (außerhalb Top 30: Editor klobig, Probleme mit MINT-Inhalten)
- **Akzeptanzkriterien:**
  - AK1: Given das Editor-Profil „MINT“ ist für eine Kategorie aktiv When die Kursautorin im Editor eine Formel oder einen Codeblock einfügen will Then stehen Formeleditor und Codeblock mit Sprachauswahl in höchstens 2 Klicks bereit, und ein Codeblock mit Einrückungen und den Zeichen < > & bleibt nach Speichern und erneutem Öffnen zeichengenau erhalten.
  - AK2: Given ein Text mit einer unvollständigen Formel (z. B. \frac{a}{ ohne schließende Klammer) oder einem in diesem Kontext deaktivierten Filter When die Kursautorin speichert Then nennt die Kompatibilitätsprüfung Fundstelle und Ursache in einer verständlichen Fehlermeldung, der Inhalt wird trotzdem gespeichert (kein Blockieren), und der Hinweis bleibt bis zur Behebung sichtbar.
  - AK3: Given eine Seite mit Formeln wird von Lernenden geöffnet When die Netzwerkanfragen protokolliert werden Then wird die Formeldarstellung ausschließlich aus der Instanz geladen (0 Anfragen an externe Hosts oder CDNs).
  - AK4: Given Screenreader und Zoom 400 % When Lernende eine Seite mit Formeln und Codeblöcken lesen Then werden Formeln als MathML oder Sprachausgabe vorgelesen, Codeblöcke sind als solche ausgezeichnet und ohne horizontales Scrollen der gesamten Seite lesbar.
- **Hinweise:** Bezug Phase 3, Abschnitt 6 und 9 (außerhalb Top 30). Core-Funktion konfigurieren (TinyMCE, tiny_equation, filter_tex, filter_mathjaxloader mit lokaler MathJax-Kopie). STACK (qtype_stack, GPL) nur nach Bewertung in Phase 2 einbinden; Maxima-Betrieb als SaaS-Thema (E23). Verwandt: US-E05-006, US-E05-007, US-E06-005, US-E18-009. Anforderungen: R-OS-01, R-DS-02, R-A11Y-02, R-A11Y-03, R-CC-01, R-CC-02.

---

## E06: Bewertung und Feedback

Epic-Ziel: Lehrende bewerten Abgaben in höchstens 3 Klicks und geben lernwirksames Feedback; Lernende erhalten formative Rückmeldungen schnell und finden ihr gesamtes Feedback an einem Ort.

### US-E06-001: Abgabe in höchstens 3 Klicks bewerten
- **Persona:** P02
- **Story:** Als Lehrender möchte ich vom Dashboard aus eine Abgabe öffnen, bewerten und zur nächsten springen, damit ich Bewertungen zügig erledige.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine unbewertete Abgabe in mod_assign When der Lehrende auf dem Dashboard den Eintrag wählt (Klick 1), die Note eingibt und „Speichern und nächste“ wählt (Klick 2) Then ist die Abgabe bewertet und die nächste unbewertete Abgabe geöffnet.
  - AK2: Given die Bewertungsansicht auf einem 13-Zoll-Laptop When eine PDF-Abgabe geöffnet ist Then sind Dokument und Bewertungsfeld ohne Scrollen gleichzeitig sichtbar.
  - AK3: Given Tastaturbedienung When der Lehrende bewertet Then sind Notenfeld, Feedbackfeld und „Speichern und nächste“ per Tab in dieser Reihenfolge erreichbar.
  - AK4: Given ungespeicherte Eingaben When der Lehrende zur nächsten Abgabe wechseln will Then fragt die Plattform nach und verwirft nichts ohne Bestätigung.
- **Hinweise:** Core-Funktion konfigurieren (Assign-Bewertungsansicht); Theme-Overrides der Templates. Startpunkt US-E02-006. Anforderungen: R-UX-01.

### US-E06-002: Wiederverwendbare Feedback-Bausteine
- **Persona:** P02
- **Story:** Als Lehrender möchte ich häufige Rückmeldungen als Bausteine speichern und einfügen, damit ich konsistent und schneller Feedback gebe.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tiny_ltqfeedback (nur falls tiny_snippet die Erweiterung ablehnt)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Lehrender hat Bausteine angelegt When er im Feedbackfeld „Baustein“ wählt Then fügt er einen Baustein in höchstens 2 Klicks ein und kann ihn danach frei anpassen.
  - AK2: Given Bausteine gehören einem Lehrenden When er sie für den Kurs freigibt Then können Ko-Lehrende sie nutzen, aber nicht ändern.
  - AK3: Given das Feature-Flag ist aus When Feedback geschrieben wird Then funktioniert das Feedbackfeld unverändert.
- **Hinweise:** Didaktik: Bausteine nach Muster „Stärke, nächster Schritt, Ressource“ vorbefüllt. Umsetzung als tiny_-Plugin. Anforderungen: R-UX-01.

### US-E06-003: Bewertungsraster mit Vorlagen
- **Persona:** P02
- **Story:** Als Lehrender möchte ich Abgaben mit einem Bewertungsraster bewerten und Raster aus einer Vorlage übernehmen, damit Bewertungen transparent und vergleichbar sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqassessment
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Aufgabe mit Bewertungsraster When der Lehrende bewertet Then wählt er je Kriterium eine Stufe per Klick oder Tastatur und die Gesamtnote wird automatisch berechnet.
  - AK2: Given das Raster ist für Lernende sichtbar geschaltet When Lernende die Aufgabe vor Abgabe öffnen Then sehen sie Kriterien und Stufen.
  - AK3: Given die Instanz ist neu When ein Lehrender ein Raster anlegt Then stehen mindestens 3 geteilte Rastervorlagen (Hausarbeit, Präsentation, Projekt) zur Übernahme bereit.
- **Hinweise:** Core-Funktion konfigurieren (Advanced Grading, gradingform_rubric, Vorlagen teilen). Anforderungen: R-UX-01.

### US-E06-004: Feedback per Audio oder Video
- **Persona:** P02
- **Story:** Als Lehrender möchte ich kurzes Audio- oder Video-Feedback direkt in der Bewertungsansicht aufnehmen, damit meine Rückmeldung persönlicher und schneller ist.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: tiny_recordrtc (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Aufnahmefunktion ist im Preset aktiv When der Lehrende im Feedbackfeld „Audio aufnehmen“ wählt Then kann er bis zu 2 Minuten aufnehmen und die Aufnahme vor dem Speichern anhören.
  - AK2: Given ein Lernender erhält Audio-Feedback When er die Rückmeldung öffnet Then ist ein Player mit Tastaturbedienung vorhanden und der Lehrende wurde beim Speichern auf die Möglichkeit eines Texttranskripts hingewiesen.
  - AK3: Given der Browser verweigert Mikrofonzugriff When aufgenommen werden soll Then erscheint eine Anleitung mit den Schritten zur Freigabe des Mikrofons für den erkannten Browser.
- **Hinweise:** Core-Funktion konfigurieren (tiny_recordrtc). Speicherung in der Instanz, keine externen Dienste. Anforderungen: R-UX-01, R-A11Y-02.

### US-E06-005: Formative Selbsttests mit sofortigem Feedback
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich kurze Selbsttests mit sofortigem, erklärendem Feedback und mehreren Versuchen anlegen, damit Lernende ihren Stand ohne Notendruck prüfen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqassessment, tiny_cloze
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Kursautorin wählt in der Aktivitätsauswahl „Selbsttest“ When sie ihn anlegt Then ist ein Test mit Verhalten „Sofortige Rückmeldung“, unbegrenzten Versuchen und Gewichtung 0 im Bewertungsbuch vorkonfiguriert.
  - AK2: Given eine Lernende beantwortet eine Frage falsch When sie „Prüfen“ wählt Then sieht sie sofort das spezifische Feedback zur gewählten Antwort und kann es erneut versuchen.
  - AK3: Given Screenreader und Mobile When der Selbsttest bearbeitet wird Then sind Frage, Antwortoptionen und Feedback vollständig vorlesbar und ohne horizontales Scrollen nutzbar.
- **Hinweise:** Core-Funktion konfigurieren (mod_quiz, Fragenverhalten). Preset ist eine Aktivitätsvorlage, kein neues Modul. Anforderungen: R-UX-01.

### US-E06-006: Peer-Feedback einfach einrichten
- **Persona:** P02
- **Story:** Als Lehrender möchte ich Peer-Feedback mit einem einfachen Ablauf einrichten, damit Lernende voneinander lernen, ohne dass ich fünf Phasen konfigurieren muss.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqassessment
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Aktivitätsvorlage „Peer-Feedback“ When der Lehrende Abgabefrist, Feedbackfrist und Anzahl Reviews (Standard 2) festlegt Then ist die Workshop-Aktivität vollständig konfiguriert und die Phasen wechseln automatisch zu den Fristen.
  - AK2: Given die Feedbackphase When eine Lernende Reviews schreibt Then sind die Abgaben standardmäßig anonymisiert.
- **Hinweise:** Core-Funktion konfigurieren (mod_workshop, geplante Phasenwechsel). Anforderungen: R-UX-01.

### US-E06-007: Mein Feedback an einem Ort
- **Persona:** P01
- **Story:** Als Lernende möchte ich alle Noten und Rückmeldungen über alle Kurse in einer Übersicht sehen, damit ich aus Feedback lerne und nichts übersehe.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqfeedback
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende hat Feedback in 3 Kursen When sie „Mein Feedback“ im Benutzermenü öffnet (1 Klick) Then sieht sie alle Rückmeldungen chronologisch mit Kurs, Aktivität, Note und Feedbacktext.
  - AK2: Given neues Feedback ist eingegangen When die Übersicht lädt Then sind ungelesene Einträge als „neu“ markiert (Text, nicht nur Farbe).
  - AK3: Given eine Bewertung ist im Bewertungsbuch noch verborgen When die Übersicht lädt Then wird sie nicht angezeigt.
  - AK4: Given das Feature-Flag ist aus When die Lernende das Benutzermenü öffnet Then fehlt der Eintrag ohne Fehler.
- **Hinweise:** Liest über Core Grades API und Assign-API; keine Kopie der Daten. Anforderungen: R-UX-01, R-DS-01.

### US-E06-008: Anonyme Bewertung
- **Persona:** P02
- **Story:** Als Lehrender an einer Hochschule möchte ich Abgaben anonym bewerten, damit Bewertungen fair und prüfungsrechtlich sauber sind.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqassessment
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given anonyme Bewertung ist für eine Aufgabe aktiv When der Lehrende bewertet Then sieht er nur Teilnehmernummern statt Namen.
  - AK2: Given alle Abgaben sind bewertet When eine berechtigte Person „Identitäten aufdecken“ wählt Then wird dies mit Zeitpunkt und Person protokolliert und kann nicht rückgängig gemacht werden (Hinweis vorab).
- **Hinweise:** Core-Funktion konfigurieren (Blind Marking, Bewertungsworkflow, Zweitkorrektur über Marker Allocation). Anforderungen: R-DS-01.

### US-E06-009: Bewertungsfortschritt sichtbar
- **Persona:** P02
- **Story:** Als Lehrender möchte ich je Aufgabe sehen, wie viele Abgaben bewertet, offen oder verspätet sind, damit ich meinen Aufwand planen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Aufgabe mit 30 Teilnehmenden When der Lehrende die Aufgabe öffnet Then sieht er oben „x von y bewertet, z verspätet, n ohne Abgabe“ mit Links auf gefilterte Listen.
  - AK2: Given er klickt auf „z verspätet“ When die Liste lädt Then ist sie in 1 Klick auf verspätete Abgaben gefiltert.
- **Hinweise:** Core-Funktion konfigurieren (Assign-Zusammenfassung, Filter); Theme-Darstellung. Anforderungen: R-UX-01.

### US-E06-010: Vereinfachte Bewertungsbuch-Ansicht
- **Persona:** P02
- **Story:** Als Lehrender möchte ich eine aufgeräumte Bewertungsbuch-Ansicht mit Fokus auf Teilnehmende und Aktivitäten, damit ich Noten schnell erfasse und exportiere.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs mit 100 Teilnehmenden und 20 Aktivitäten When der Lehrende den Bewerterbericht öffnet Then bleiben Namensspalte und Kopfzeile beim Scrollen fixiert und die Seite lädt in unter 3 Sekunden.
  - AK2: Given der Lehrende wählt „Exportieren“ When er CSV oder XLSX wählt Then ist der Export in höchstens 3 Klicks erstellt.
  - AK3: Given Screenreader When eine Zelle fokussiert wird Then werden Name, Aktivität und Note vorgelesen.
- **Hinweise:** Core-Funktion konfigurieren (gradereport_grader, Export); Theme-Overrides. Anforderungen: R-UX-01, R-A11Y-02.

### US-E06-011: Fragen im QTI-Format importieren
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich Fragensammlungen aus anderen Systemen im QTI-Format importieren, damit ich bestehende Prüfungsfragen weiter nutze.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** qformat_ltqqti
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine QTI-2.1-Datei mit Single-Choice-, Multiple-Choice- und Lückentextfragen When sie importiert wird Then werden die Fragen in die Fragensammlung übernommen und der Bericht nennt Anzahl importierter und übersprungener Fragen mit Grund.
  - AK2: Given ein Import enthält nicht unterstützte Fragetypen When importiert wird Then werden die übrigen Fragen trotzdem importiert, ohne Abbruch.
- **Hinweise:** Plugin-Typ qformat_. Bewertung vorhandener Drittplugins in Phase 2, Standard in E17. Anforderungen: R-OS-03.

### US-E06-012: Automatische Plagiatsprüfung bei Anbietern außerhalb der EU
- **Persona:** P02
- **Story:** Als Lehrender möchte ich jede Abgabe automatisch an einen außereuropäischen Plagiatsdienst senden, damit ich Täuschungen erkenne.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Plugin
- **Modul:** n/a
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Standardinstallation When eine Abgabe gespeichert wird Then wird sie an keinen Dienst außerhalb der Instanz übertragen.
- **Hinweise:** Begründung Won't: Drittlandtransfer von Prüfungsleistungen, Konflikt mit Souveränitätsversprechen. Die Core Plagiarism API bleibt für kundenseitig beauftragte EU-Anbieter offen; Bewertung in Phase 2.

### US-E06-013: Anonyme Kursevaluation aus Vorlage
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich, dass Lehrende am Kursende eine anonyme Evaluation aus einer zentral gepflegten Vorlage bereitstellen können, damit ich die Qualität und Wirkung von Kursen belegen und verbessern kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqassessment
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine von der Bildungsmanagerin freigegebene Vorlage When eine Lehrende in der Aktivitätsauswahl „Kursevaluation“ wählt Then wird eine anonyme Feedback-Aktivität mit höchstens 8 Fragen (Zufriedenheit, Verständlichkeit, Praxisnutzen, Freitext) angelegt.
  - AK2: Given weniger Antworten als die Mindestgruppengröße aus US-E10-004 When Lehrende oder die Bildungsmanagerin die Auswertung öffnen Then werden keine Ergebnisse angezeigt und ein Hinweis nennt die fehlende Anzahl.
  - AK3: Given mehrere Kurse mit derselben Vorlage When die Bildungsmanagerin die Berichtsvorlage „Kursevaluation“ (Erweiterung von US-E10-001) öffnet Then sieht sie die Ergebnisse je Kurs aggregiert.
  - AK4: Given eine Person ohne Berechtigung zur Auswertung When sie die Ergebnisse aufruft Then wird der Zugriff verweigert.
  - AK5: Given die Evaluation When sie mit Screenreader und auf einem Mobilgerät ausgefüllt wird Then ist sie vollständig bedienbar.
- **Hinweise:** Core-Funktion konfigurieren (mod_feedback, anonym). Vorlagen je Starter-Site (Hochschule: Lehrevaluation, Corporate und Verband: Teilnehmendenzufriedenheit). Anforderungen: R-PROD-09.

### US-E06-014: Nachteilsausgleich für Tests und Abgaben
- **Persona:** P02
- **Story:** Als Lehrender möchte ich einen genehmigten Nachteilsausgleich (Zeitverlängerung, Fristverlängerung) für eine Lernende einmal im Kurs hinterlegen, damit er in allen Tests und Aufgaben dieses Kurses automatisch gilt.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqcompensation
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende hat im Kurs den Nachteilsausgleich „Zeitverlängerung 25 Prozent“ When ein Test mit 60 Minuten Zeitbegrenzung angelegt oder geändert wird Then wird für sie automatisch eine Nutzer-Überschreibung mit 75 Minuten gesetzt.
  - AK2: Given der Nachteilsausgleich „Fristverlängerung 3 Tage“ When eine Aufgabe eine Abgabefrist erhält oder diese geändert wird Then wird für die Lernende automatisch eine Nutzer-Überschreibung mit einer um 3 Tage späteren Frist gesetzt.
  - AK3: Given für die Lernende besteht bereits eine manuell gesetzte Überschreibung When der Nachteilsausgleich angewendet wird Then bleibt die manuelle Überschreibung unverändert und der Lehrende erhält einen Hinweis zur Prüfung.
  - AK4: Given eine Person ohne Bewertungsrecht im Kurs When sie den Kurs oder die Teilnehmerliste ansieht Then ist der Nachteilsausgleich für sie nicht sichtbar und nicht bearbeitbar.
  - AK5: Given das Plugin wird deinstalliert When die Kurse geöffnet werden Then bleiben die bereits gesetzten Core-Überschreibungen erhalten.
- **Hinweise:** Schreibt ausschließlich Core-Überschreibungen in mod_quiz und mod_assign. Die Begründung des Ausgleichs wird nicht gespeichert (Gesundheitsdaten, Art. 9 DSGVO). Bis R2 reichen manuelle Core-Überschreibungen als Notlösung. Anforderungen: R-A11Y-01, R-PROD-09.

### US-E06-015: Assistent für Notenschema und Gewichtung
- **Persona:** P02
- **Story:** Als Lehrender möchte ich Notenschema und Gewichtung in einem geführten Assistenten mit Vorschau der Endnotenberechnung festlegen, damit ich das Bewertungsbuch ohne Kenntnis von Aggregationstypen korrekt einrichte und die Endnote nachvollziehen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqassessment
- **Herkunft:** abgeleitet aus Phase 3 (PP-08)
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs mit 5 bewerteten Aktivitäten When der Lehrende „Notenschema einrichten“ öffnet Then legt er in höchstens 4 Schritten Schema (Summe der Punkte, gewichtete Kategorien, bestanden oder nicht bestanden), Zuordnung der Aktivitäten zu Kategorien und Gewichte in Prozent fest, und nach dem Speichern zeigt die Core-Ansicht „Bewertungsbuch einrichten“ dieselben Kategorien, Aggregationen und Gewichte.
  - AK2: Given Gewichte 40 und 60 Prozent für 2 Kategorien When der Lehrende die Vorschau öffnet Then zeigt sie für 3 fiktive Beispielergebnisse die Rechenschritte als Text und die Endnote, die nach dem Speichern um höchstens 0,01 Punkte von der Berechnung des Core-Bewertungsbuchs abweicht; sind bereits Noten erfasst, nennt die Vorschau die Anzahl der Teilnehmenden, deren Endnote sich ändern würde, und gespeichert wird erst nach Bestätigung.
  - AK3: Given die Gewichte ergeben nicht 100 Prozent oder eine Kategorie hat eine Höchstpunktzahl von 0 When der Lehrende speichern will Then verhindert der Assistent das Speichern mit einer verständlichen Fehlermeldung, die die betroffene Kategorie nennt, und am Bewertungsbuch wird nichts geändert.
  - AK4: Given Tastatur und Screenreader When der Lehrende den Assistenten nutzt Then sind alle Schritte ohne Maus abschließbar, der aktuelle Schritt wird als „Schritt x von y“ angesagt, und die Vorschautabelle hat Spalten- und Zeilenüberschriften.
- **Hinweise:** Bezug PP-08 (Aggregation und Gewichtung verwirrend, Fehler bei Nullwerten, Wunsch nach anschaulicher Endnotenberechnung). Schreibt ausschließlich über die Core Grades API (Kategorien, Aggregation, Gewichte), keine eigene Datenhaltung; Natural bleibt Default, alternative Schemata nur auf Wunsch. Vorschau nutzt fiktive Werte. Bei abgeschaltetem Feature-Flag bleibt das gespeicherte Schema unverändert wirksam. Verwandt: US-E06-003, US-E06-009, US-E06-010, US-E02-006. Anforderungen: R-UX-01, R-UX-02, R-A11Y-02, R-CC-01, R-CC-02.

### US-E06-016: Prüfungsmodus mit Sitzungsschutz und sichtbarer Speicherung
- **Persona:** P01
- **Story:** Als Lernende möchte ich während eines Online-Tests sehen, dass meine Antworten gespeichert sind, und rechtzeitig vor einem Sitzungsablauf gewarnt werden, damit ich durch Timeout oder Verbindungsabbruch keine Antworten verliere.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqexam
- **Herkunft:** abgeleitet aus Phase 3 (PP-18)
- **Akzeptanzkriterien:**
  - AK1: Given ein Test mit aktivem Prüfungsmodus und automatischer Speicherung When die Lernende eine Antwort ändert Then erscheint spätestens nach dem konfigurierten Speicherintervall (Standard 60 Sekunden) der Text „Gespeichert um hh:mm“, der über eine Live-Region (polite) angesagt wird, ohne den Fokus zu verschieben.
  - AK2: Given ein laufender Testversuch mit 90 Minuten Zeitbegrenzung und ein globales Sitzungs-Timeout von 30 Minuten When die Lernende 45 Minuten keine Seite wechselt Then bleibt ihre Sitzung bis zum Ende der Versuchszeit plus 10 Minuten gültig, während für andere Seiten das globale Timeout unverändert gilt; 5 Minuten vor Ablauf einer Sitzung erscheint eine Warnung mit der per Tastatur erreichbaren Schaltfläche „Sitzung verlängern“.
  - AK3: Given die Verbindung bricht während des Versuchs ab When eine Speicherung fehlschlägt Then zeigt die Seite innerhalb von 5 Sekunden „Nicht gespeichert: Verbindung unterbrochen“ als Text und Live-Region, die Eingaben bleiben im Formular erhalten und werden nach Wiederverbindung automatisch gespeichert, was mit „Gespeichert um hh:mm“ bestätigt wird.
  - AK4: Given der Prüfungsmodus ist aktiv When ein Versuch läuft Then werden keine Daten zu Tabwechsel, Fokusverlust, Kamera, Mikrofon oder Tastenanschlägen erhoben oder übertragen, und der Privacy Provider weist außer den Core-Versuchsdaten keine weiteren personenbezogenen Daten aus.
- **Hinweise:** Bezug PP-18 (Logout nach Inaktivität, weiterlaufender Timer, verlorene Antworten). Kein Proctoring, keine Verhaltensüberwachung (ADR-0007). Core-Funktion konfigurieren (Autosave in mod_quiz, Keepalive und Sitzungswarnung des Core, soweit vorhanden, per Feature Detection), Einbindung über Hooks API; Sitzungssicherheit wird nicht global geschwächt. Doku für Lehrende zur Wiederherstellung von Versuchen. Verwandt: US-E06-014, US-E06-005, US-E23-010. Anforderungen: R-UX-01, R-A11Y-02, R-SEC-01, R-DS-01, R-CC-01, R-VK-03.

### US-E06-017: Eindeutiger Abgabestatus mit Eingangsbestätigung
- **Persona:** P01
- **Story:** Als Lernende möchte ich eindeutig sehen, ob meine Abgabe nur als Entwurf gespeichert oder tatsächlich eingereicht ist, und eine Eingangsbestätigung erhalten, damit ich keine Frist wegen eines vergessenen Bestätigungsschritts verpasse.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet aus Phase 3 (PP-19)
- **Akzeptanzkriterien:**
  - AK1: Given eine Aufgabe mit Einreichungsschritt und eine hochgeladene, nicht eingereichte Datei When die Lernende die Aufgabe, die Kursseite oder die Fristenübersicht öffnet Then steht an allen 3 Stellen der Status „Entwurf, noch nicht eingereicht“ als Text, und auf der Aufgabenseite ist „Jetzt einreichen“ ohne Scrollen sichtbar und in 1 Klick erreichbar.
  - AK2: Given die Lernende reicht ein When die Einreichung gespeichert ist Then zeigt die Seite „Eingereicht am TT.MM.JJJJ um hh:mm“ mit den Dateinamen, und sie erhält eine Eingangsbestätigung über die Core-Benachrichtigung zur Abgabe.
  - AK3: Given die Frist ist abgelaufen und die Abgabe ist nur Entwurf When die Lernende die Aufgabe öffnet Then lautet der Status „Nicht eingereicht: Frist abgelaufen am TT.MM.JJJJ“ mit dem nächsten Schritt (Kontakt zur Lehrperson), und an keiner Stelle erscheint „eingereicht“ oder ein Häkchen.
  - AK4: Given Screenreader und Graustufendarstellung When der Abgabestatus fokussiert oder angezeigt wird Then werden Aktivitätsname und Status zusammen vorgelesen, und der Status ist ohne Farbe allein am Text erkennbar.
- **Hinweise:** Bezug PP-19 (vergessener Bestätigungsschritt, unklarer Abgabe- und Notenstatus). Core-Funktion konfigurieren (mod_assign: Einreichungsschritt, Eingangsbestätigung per Benachrichtigung); Theme-Overrides der Statusanzeige, keine eigene Datenhaltung. Default-Empfehlung im Preset: Einreichungsschritt nur, wo Entwürfe didaktisch nötig sind. Verwandt: US-E02-002, US-E03-003, US-E06-007, US-E06-009. Anforderungen: R-UX-01, R-A11Y-01, R-A11Y-02, R-CC-01.

---

## E07: Kompetenzen, Lernpfade, Programme

Epic-Ziel: Bildungsmanagerinnen steuern Lernen über Kompetenzen, Lernpfade und kursübergreifende Programme; Lernende sehen, welche Kompetenzen sie erworben haben und welcher Schritt als Nächstes kommt.

### US-E07-001: Kompetenzrahmen importieren und pflegen
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich einen bestehenden Kompetenzrahmen per Datei importieren, damit ich ihn nicht von Hand anlegen muss.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: tool_lp (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine CSV-Datei mit 3 Ebenen und 120 Kompetenzen When die Bildungsmanagerin sie importiert Then ist der Rahmen mit Hierarchie und Skalen vollständig angelegt und ein Bericht nennt fehlerhafte Zeilen.
  - AK2: Given der Rahmen wird erneut mit geänderten Beschreibungen importiert When die IDs gleich sind Then werden Beschreibungen aktualisiert und bestehende Bewertungen bleiben erhalten.
  - AK3: Given Kompetenzen sind im Preset deaktiviert When die Instanz genutzt wird Then sind keine Kompetenzmenüs sichtbar und keine Fehler sichtbar.
- **Hinweise:** Core-Funktion konfigurieren (Core Competencies, tool_lpimportcsv). Keine eigene Kompetenz-Datenhaltung. Der Import liegt ausschließlich hier; US-E28-006 stellt nur Kennungen und Verknüpfungen über Web Services bereit. Import im Format 1EdTech CASE optional ab R2, Entscheidung in Phase 2. Anforderungen: R-KI-10, R-CC-02.

### US-E07-002: Kompetenzen mit Aktivitäten verknüpfen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich Kompetenzen an Aktivitäten knüpfen und bei Abschluss automatisch nachweisen, damit Kompetenzerwerb ohne Zusatzaufwand dokumentiert wird.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: tool_lp (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs mit verknüpftem Kompetenzrahmen When die Kursautorin eine Aktivität bearbeitet Then wählt sie Kompetenzen über ein durchsuchbares Feld und legt „bei Abschluss nachweisen“ fest.
  - AK2: Given eine Lernende schließt die Aktivität ab When die Abschlussregel greift Then wird ein Nachweis zur Kompetenz erzeugt und im Kompetenzprofil angezeigt.
- **Hinweise:** Core-Funktion konfigurieren (Kompetenzen an Aktivitäten, Regel bei Abschluss). Anforderungen: R-KI-10.

### US-E07-003: Lernpfad im Kurs sichtbar
- **Persona:** P01
- **Story:** Als Lernende möchte ich den Lernpfad eines Kurses als Abfolge von Stationen mit meinem Standort sehen, damit ich den Weg zum Ziel verstehe.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs mit aktiviertem Lernpfad-Layout When die Lernende ihn öffnet Then sieht sie Stationen mit Status „abgeschlossen, aktuell, gesperrt“ als Text und Symbol und die aktuelle Station ist hervorgehoben.
  - AK2: Given Screenreader When der Pfad gelesen wird Then ist er als geordnete Liste mit „Schritt n von m“ ausgezeichnet.
  - AK3: Given Mobile When der Pfad angezeigt wird Then wird er vertikal ohne horizontales Scrollen dargestellt.
- **Hinweise:** Darstellung von Core Completion und Availability; keine eigene Logik. Abhängigkeit E12 (Layouts). Anforderungen: R-UX-01, R-A11Y-01.

### US-E07-004: Lernpfad per Assistent konfigurieren
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich einen linearen Lernpfad in einem Schritt einrichten, damit ich nicht bei jeder Aktivität einzeln Voraussetzungen setzen muss.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqpaths
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs mit 10 Aktivitäten When die Kursautorin im Assistenten „Linear freischalten“ wählt und bestätigt Then setzt das Plugin bei jeder Aktivität die Voraussetzung „vorherige abgeschlossen“ (höchstens 3 Klicks).
  - AK2: Given einzelne Aktivitäten haben bereits Voraussetzungen When der Assistent läuft Then zeigt er diese vorab an und überschreibt sie nur nach ausdrücklicher Bestätigung.
  - AK3: Given der Assistent wurde angewendet When das Plugin deinstalliert wird Then bleiben die gesetzten Core-Voraussetzungen funktionsfähig erhalten.
- **Hinweise:** Schreibt ausschließlich Core-Availability-Bedingungen über offizielle APIs. Anforderungen: R-UX-02, R-CC-01.

### US-E07-005: Programme über mehrere Kurse
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich mehrere Kurse zu einem Programm mit Reihenfolge und Fristen bündeln und Kohorten zuweisen, damit Qualifizierungen gesteuert ablaufen.
- **Priorität:** Must | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_muprog
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given 4 Kurse When die Bildungsmanagerin ein Programm mit Reihenfolge, Gesamtfrist und Kohorte anlegt Then werden alle Mitglieder der Kohorte in den ersten Kurs eingeschrieben und folgende Kurse nach Abschluss freigegeben.
  - AK2: Given eine Person tritt der Kohorte später bei When der nächste Synchronisationslauf (höchstens 1 Stunde) erfolgt Then wird sie dem Programm zugewiesen.
  - AK3: Given die Bildungsmanagerin öffnet das Programm When sie die Übersicht ansieht Then sieht sie Status je Person ohne Export (Erfolgsmaß P04).
  - AK4: Given das Feature-Flag ist aus When Lernende ihr Dashboard öffnen Then fehlen Programmbereiche, bestehende Kurseinschreibungen bleiben unverändert.
- **Hinweise:** Nutzt Core-Kohorten und Einschreibungs-API. Drittplugin oder Eigenentwicklung: Entscheidung Phase 2. Reporting in E10. Anforderungen: R-PROD-09, R-CC-02.

### US-E07-006: Mein Kompetenzprofil
- **Persona:** P01
- **Story:** Als Lernende möchte ich meine erworbenen Kompetenzen mit Nachweisen übersichtlich sehen, damit ich meinen Lernstand belegen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** Kern: tool_lp (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende hat Nachweise zu 8 Kompetenzen When sie ihr Profil öffnet Then sieht sie Kompetenzen gruppiert nach Rahmen mit Stufe, Datum und Quelle des Nachweises.
  - AK2: Given sie wählt „Als PDF exportieren“ When der Export erstellt wird Then enthält er alle sichtbaren Kompetenzen und ist ein getaggtes, barrierefreies PDF.
- **Hinweise:** Liest Core Competency API. Verbindung zu Open Badges 3.0 in E08-004. Anforderungen: R-KI-10.

### US-E07-007: Lernplan-Vorlagen für Kohorten
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Lernplan-Vorlagen an Kohorten zuweisen, damit Gruppen dieselben Entwicklungsziele erhalten.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: tool_lp (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernplan-Vorlage mit 6 Kompetenzen When sie einer Kohorte mit 50 Personen zugewiesen wird Then hat jede Person einen eigenen Lernplan.
  - AK2: Given eine Person verlässt die Kohorte When synchronisiert wird Then bleibt ihr Lernplan mit Nachweisen erhalten und wird als „nicht mehr zugewiesen“ markiert.
- **Hinweise:** Core-Funktion konfigurieren (Lernpläne, Kohortensynchronisation). Anforderungen: R-KI-10, R-PROD-09.

### US-E07-008: Adaptive Pfade nach Eingangstest
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich Lernende nach einem Eingangstest auf passende Pfade leiten, damit Vorwissende nicht alles wiederholen müssen.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqpaths
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Eingangstest und zwei Pfade When die Kursautorin im Assistenten Schwellwerte (z. B. ab 80 % Pfad B) festlegt Then werden entsprechende Core-Voraussetzungen nach Note gesetzt.
  - AK2: Given eine Lernende erreicht 85 % When sie die Kursseite öffnet Then sieht sie Pfad B freigeschaltet und eine Erklärung, warum.
  - AK3: Given eine Lernende möchte trotzdem Pfad A When die Kursautorin „freie Wahl erlauben“ gesetzt hat Then kann sie Pfad A ebenfalls öffnen.
- **Hinweise:** Regelbasiert, transparent, ohne Profiling; nur Core-Availability nach Note. Anforderungen: R-DS-01.

### US-E07-009: Vorinstallierte Referenzrahmen
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich etablierte Referenzrahmen wie DigComp 2.2 oder ESCO-Ausschnitte in 1 Schritt übernehmen, damit ich auf anerkannte Standards aufbaue.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Rahmenbibliothek When die Bildungsmanagerin DigComp 2.2 (deutsch) wählt Then wird der Rahmen mit Quellen- und Lizenzangabe importiert.
  - AK2: Given ein Rahmen wird importiert When bereits ein Rahmen mit gleicher ID existiert Then bricht der Import mit Hinweis ab, ohne Daten zu überschreiben.
- **Hinweise:** Lizenzprüfung der Rahmen in E29. Anforderungen: R-KI-10.

### US-E07-010: Zertifizierung mit Gültigkeit und Rezertifizierung
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich für Programme eine Gültigkeitsdauer festlegen und Personen rechtzeitig zur Rezertifizierung einladen, damit Qualifikationen aktuell bleiben.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_muprog, tool_mucertify
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Programm mit Gültigkeit 12 Monate When eine Person es abschließt Then wird das Ablaufdatum gesetzt und im Profil angezeigt.
  - AK2: Given ein Programm mit Gültigkeit When der tägliche Task das Erreichen des Wiederholungszeitfensters feststellt Then gilt dieselbe Logik wie in US-E11-003: Die Person erhält zu Beginn des konfigurierten Zeitfensters (Standard 60 Tage vor Ablauf) eine Einladung und wird erneut eingeschrieben, frühere Ergebnisse und Zertifikate bleiben archiviert.
- **Hinweise:** Abhängigkeit E11 (Pflichtschulungen) und US-E08-002 (Zertifikate). Rezertifizierungslogik wird in US-E11-003 einmalig definiert und hier wiederverwendet; Zertifikat und Prüfseite aus US-E08-002, Gültig-bis-Datum nach US-E11-007. Anforderungen: R-PROD-09.

### US-E07-011: Automatische Leistungsrangfolge für Personalentscheidungen
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich eine automatische Rangfolge der Mitarbeitenden nach Lernleistung erhalten, damit ich Beförderungen begründen kann.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Plugin
- **Modul:** n/a
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Standardinstallation When Berichte erzeugt werden Then gibt es keine personenbezogene Rangfolge zur Leistungsbewertung.
- **Hinweise:** Begründung Won't: Leistungs- und Verhaltenskontrolle (Mitbestimmung nach § 87 Abs. 1 Nr. 6 BetrVG), automatisierte Einzelentscheidung nach Art. 22 DSGVO, demotivierend. Aggregierte Programmstatistik in E10.

### US-E07-012: Selbsteinschätzung und Reflexion zu Lernzielen
- **Persona:** P01
- **Story:** Als Lernende möchte ich meinen Stand zu jedem Lernziel selbst einschätzen und eine kurze Reflexion notieren, damit ich erkenne, wo ich nacharbeiten muss, und mein Lernen selbst steuere.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** Selbsteinschätzung (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Abschnitt, dessen Lernressourcen Lernziele als Metadaten haben (US-E28-005), When die Lernende „Selbst einschätzen“ wählt, Then kann sie je Lernziel eine von 4 Stufen von „noch unsicher“ bis „sicher“ wählen und optional eine Notiz mit höchstens 1000 Zeichen speichern.
  - AK2: Given ein Selbsttest (US-E06-005) ist demselben Lernziel zugeordnet, When die Lernende ihre Einschätzung ansieht, Then sieht sie ihr letztes Selbsttestergebnis daneben. Weicht es um mindestens eine Stufe ab, bekommt sie einen Link zur zugeordneten Lernressource.
  - AK3: Given Selbsteinschätzungen und Notizen liegen vor, When Lehrende oder Führungskräfte Berichte oder die Team-Sicht öffnen, Then sind die Einträge dort nicht sichtbar, außer die Lernende hat sie ausdrücklich freigegeben (Negativtest mit der Rolle Lehrende ohne Freigabe).
  - AK4: Given das Feature-Flag ist aus, When die Kursseite lädt, Then fehlen alle Elemente der Selbsteinschätzung, es tritt kein Fehler auf, und gespeicherte Einträge bleiben erhalten.
  - AK5: Given die Bedienung nur mit Tastatur und Screenreader, When die Lernende eine Stufe wählt, Then ist die Auswahl als Radiogruppe mit sichtbarem Fokus und Beschriftung je Lernziel nach WCAG 2.2 AA umgesetzt.
- **Hinweise:** Als Basis kommen die Core-Lernpläne und Kompetenz-Bewertungsanfragen (tool_lp) in Frage, die Bewertung erfolgt in Phase 2. Ein Privacy Provider mit Export und Löschung ist nötig (R-DS-01). Ergänzt US-E07-006, US-E08-008 und US-E05-007. Anforderungen: R-DS-01, R-KI-10.

---

## E08: Engagement: Gamification, Badges, Zertifikate

Epic-Ziel: Lernende erhalten überprüfbare, portable Nachweise und motivierende Rückmeldung zu ihrem eigenen Fortschritt. Spielerische Elemente sind freiwillig, transparent und frei von manipulativen Mustern.

### US-E08-001: Badges automatisch bei Abschluss vergeben
- **Persona:** P01
- **Story:** Als Lernende möchte ich beim Abschluss eines Kurses oder Moduls automatisch ein Badge erhalten, damit mein Lernerfolg sichtbar wird.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: core_badges (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs-Badge mit Kriterium „Kursabschluss“ When eine Lernende den Kurs abschließt Then erhält sie das Badge innerhalb von 15 Minuten und eine Benachrichtigung.
  - AK2: Given die Lernende öffnet ihr Profil When sie „Meine Badges“ wählt (höchstens 2 Klicks ab Dashboard) Then sieht sie alle Badges mit Bild, Alternativtext, Kriterien und Ausstellungsdatum.
  - AK3: Given eine Kursautorin legt ein Badge an When sie kein Bild hochlädt Then erzeugt das Preset ein Standardbild im Mandanten-Design.
- **Hinweise:** Core-Funktion konfigurieren (Core Badges, Open Badges 2.x). Open Badges 3.0 siehe US-E08-004. Anforderungen: R-OS-03.

### US-E08-002: Zertifikat als PDF mit Prüfcode
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Teilnehmenden nach Abschluss ein PDF-Zertifikat mit eindeutigem Prüfcode ausstellen, damit Dritte die Echtheit prüfen können.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** mod_customcert, local_ltqpdfua
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Zertifikatsaktivität mit Voraussetzung Kursabschluss When eine Lernende den Kurs abschließt Then kann sie das PDF in 1 Klick herunterladen und es enthält Name, Kurs, Datum, Umfang sowie das Gültig-bis-Datum, sofern eine Gültigkeit festgelegt ist, und Prüfcode.
  - AK2: Given ein Prüfcode When eine nicht angemeldete Person ihn auf der öffentlichen Prüfseite eingibt Then sieht sie Gültigkeit, Kurs und Ausstellungsdatum, aber keine weiteren personenbezogenen Daten.
  - AK3: Given ein Zertifikat wurde ausgestellt When die Vorlage später geändert wird Then bleibt das ausgestellte Zertifikat unverändert abrufbar.
  - AK4: Given das Feature-Flag ist aus When eine Lernende den Kurs öffnet Then ist die Aktivität verborgen und ausgestellte Zertifikate bleiben über die Prüfseite verifizierbar.
- **Hinweise:** Kandidat Drittplugin mod_customcert, Bewertung Phase 2. Barrierefreies PDF (PDF/UA) als Ziel, Nachweis in E18. Audit-Nachweise E25. Zertifikat, Prüfcode und öffentliche Prüfseite werden einmalig hier definiert; Rezertifizierung in US-E11-003, Gültigkeitsdatum für Pflichtschulungen in US-E11-007. Anforderungen: R-A11Y-01, R-DS-01, R-CC-02.

### US-E08-003: Zertifikatsvorlagen im Corporate Design
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Zertifikatsvorlagen mit Logo, Farben und Unterschrift zentral pflegen, damit alle Zertifikate einheitlich aussehen.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** mod_customcert
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Vorlagenverwaltung When die Bildungsmanagerin eine Vorlage anlegt Then übernimmt sie Logo und Farben aus dem Mandanten-Branding als Voreinstellung.
  - AK2: Given eine Vorlage wird gespeichert When eine Kursautorin eine Zertifikatsaktivität anlegt Then wählt sie die Vorlage in 1 Klick.
  - AK3: Given eine Vorschau When sie erzeugt wird Then wird sie mit Beispieldaten ohne echte Personendaten angezeigt.
- **Hinweise:** Abhängigkeit E15 (Branding). Anforderungen: R-FX-01.

### US-E08-004: Open Badges 3.0 als portable Nachweise
- **Persona:** P01
- **Story:** Als Lernende möchte ich meine Badges als Open Badges 3.0 (Verifiable Credentials) exportieren, damit ich sie in einer digitalen Brieftasche speichern und unabhängig von der Plattform nachweisen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** Kern: core_badges (Upstream-Beitrag Open Badges 3.0)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende hat ein Badge When sie „Als Open Badge 3.0 exportieren“ wählt Then erhält sie ein signiertes Credential, das mit dem offiziellen 1EdTech-Validator gültig ist.
  - AK2: Given ein Badge ist mit Kompetenzen verknüpft When das Credential erzeugt wird Then enthält es die Kompetenzen als Alignment.
  - AK3: Given ein Badge wird widerrufen When die Prüfung erfolgt Then meldet die Statusliste den Widerruf.
- **Hinweise:** Core unterstützt Open Badges 2.x; 3.0 als Plugin über Core-Events. Schlüsselverwaltung je Mandant in E19, Standard in E17. Anforderungen: R-OS-03, R-OS-04.

### US-E08-005: Persönlicher Fortschritt statt Vergleich
- **Persona:** P01
- **Story:** Als Lernende möchte ich meinen Fortschritt im Vergleich zu meinem eigenen bisherigen Stand und, falls gesetzt, zu meinem eigenen Zieldatum sehen, damit ich motiviert bleibe, ohne mich mit anderen messen zu müssen.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende erreicht 25, 50, 75 und 100 % eines Kurses When sie die Kursseite öffnet Then erscheint einmalig eine kurze, nicht modale Rückmeldung zum Meilenstein.
  - AK2: Given die Fortschrittsanzeige When sie dargestellt wird Then enthält sie keine Vergleichswerte zu anderen Personen.
  - AK3: Given reduzierte Bewegung ist aktiv When ein Meilenstein erreicht wird Then erscheint die Rückmeldung ohne Animation.
  - AK4: Given eine Lernende setzt für einen Kurs freiwillig ein eigenes Zieldatum When sie die Kursseite öffnet Then sieht sie als Text „im Plan“ oder „x Aktivitäten hinter deinem Plan“. Der Wert wird aus den verbleibenden Aktivitäten und den Tagen bis zum Zieldatum berechnet, ohne Vergleich mit anderen Personen.
  - AK5: Given die Lernende hat kein eigenes Zieldatum gesetzt When die Fortschrittsanzeige lädt Then erscheint nur der Kursfortschritt, und es wird kein Ziel erzwungen.
  - AK6: Given ein eigenes Zieldatum ist gesetzt When Lehrende, Führungskräfte oder Berichte auf Daten zugreifen Then ist das Zieldatum für sie nicht sichtbar.
- **Hinweise:** Didaktik: kompetenzorientierte Rückmeldung, intrinsische Motivation. Datenbasis Core Completion. Anforderungen: R-UX-01, R-A11Y-02, R-DS-01.

### US-E08-006: Punkte und Level als freiwillige Option
- **Persona:** P01
- **Story:** Als Lernende in einem Kurs mit Gamification möchte ich Punkte und Level sammeln und die Anzeige abschalten können, damit Spielelemente mich motivieren, aber nicht stören.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** block_xp, availability_xp
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Lehrender hat Gamification im Kurs aktiviert When eine Lernende Aktivitäten abschließt Then erhält sie Punkte nach einer im Kurs einsehbaren Regel.
  - AK2: Given die Lernende wählt „Punkte ausblenden“ When sie den Kurs öffnet Then sieht sie keine Punkte und Level mehr.
  - AK3: Given Gamification ist im Kurs aus When die Kursseite lädt Then fehlen alle Elemente ohne Fehler und gesammelte Punkte bleiben erhalten.
  - AK4: Given Gamification ist im Kurs aktiv When die Kursseite geladen wird Then ist keine Rangliste sichtbar; eine Rangliste ist nur über US-E08-007 möglich.
  - AK5: Given Punkte einer Lernenden When Berichte, Team-Sicht oder Exporte für Lehrende, Bildungsmanagement oder Führungskräfte erzeugt werden Then enthalten sie keine Punkte oder Level je Person.
- **Hinweise:** Kandidat Drittplugin block_xp, Bewertung Phase 2. Punkte nur für Lernhandlungen, nicht für Verweildauer. Anforderungen: R-DS-01, R-CC-02.

### US-E08-007: Freiwillige, pseudonyme Rangliste
- **Persona:** P01
- **Story:** Als Lernende möchte ich einer Kursrangliste freiwillig und unter Pseudonym beitreten, damit ich mich spielerisch messen kann, wenn ich das möchte.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Plugin
- **Modul:** block_xp (Upstream-Beitrag pseudonyme Rangliste)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Rangliste ist im Kurs aktiv When eine Lernende den Kurs betritt Then ist sie standardmäßig nicht in der Rangliste und kann per Opt-in beitreten.
  - AK2: Given eine Lernende ist beigetreten When andere die Rangliste sehen Then erscheint nur ihr selbst gewähltes Pseudonym.
  - AK3: Given eine Lernende tritt aus When die Rangliste geladen wird Then fehlt sie beim nächsten Laden der Rangliste, spätestens nach 5 Minuten (Cache).
  - AK4: Given eine Rangliste mit Pseudonymen When Lehrende, Admins oder Führungskräfte Berichte oder Exporte öffnen Then ist keine Zuordnung von Pseudonym zu Person sichtbar.
  - AK5: Given ein Kurs mit weniger als 5 Teilnehmenden in der Rangliste When die Rangliste geladen wird Then wird sie nicht angezeigt.
- **Hinweise:** In Unternehmenskontexten Mitbestimmung beachten; Aktivierung im Unternehmenskontext nur nach US-E19-015. Anforderungen: R-DS-01, R-UX-01.

### US-E08-008: Lernrhythmus mit freundlicher Erinnerung
- **Persona:** P01
- **Story:** Als Lernende möchte ich mir einen Wochenrhythmus setzen und eine freundliche Erinnerung erhalten, damit ich regelmäßig lerne.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Plugin
- **Modul:** local_ltqrhythm
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende setzt „2 Lerneinheiten pro Woche“ When eine Woche ohne Einheit vergeht Then erhält sie höchstens 1 Erinnerung, neutral formuliert und ohne Verlustandrohung.
  - AK2: Given die Lernende deaktiviert Erinnerungen When neue Wochen beginnen Then erhält sie keine Erinnerung mehr.
- **Hinweise:** Keine Serien-Zähler mit Verlust („Streak verloren“). Versand über Core Messaging API. Anforderungen: R-UX-01.

### US-E08-009: Badges und Zertifikate teilen
- **Persona:** P01
- **Story:** Als Lernende möchte ich Badges und Zertifikate per Link teilen, damit ich sie in Bewerbungen und beruflichen Netzwerken nutzen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: core_badges (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Badge When die Lernende „Teilen“ wählt Then erhält sie einen öffentlichen Prüflink und kann ihn in 1 Klick kopieren.
  - AK2: Given ein Nachweis ist nicht freigegeben When eine nicht angemeldete Person den Link aufruft Then sieht sie keine Daten.
  - AK3: Given die Lernende zieht die Freigabe zurück When der Link danach aufgerufen wird Then zeigt er „nicht mehr öffentlich“.
- **Hinweise:** Core-Funktion konfigurieren (Badge-Sichtbarkeit, Backpack-Verbindung). Keine Social-Media-Skripte auf der Seite (US-E01-011). Anforderungen: R-OS-03, R-DS-02.

### US-E08-010: Kursabschluss würdigen
- **Persona:** P01
- **Story:** Als Lernende möchte ich beim Abschluss eines Kurses eine Abschlussseite mit meinen Nachweisen und nächsten Angeboten sehen, damit ich den Erfolg wahrnehme und weiß, wie es weitergeht.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Lernende schließt einen Kurs ab When sie die Kursseite öffnet Then erscheint einmalig eine Abschlussseite mit Badge, Zertifikat (falls vorhanden) und bis zu 3 verknüpften Folgekursen.
  - AK2: Given reduzierte Bewegung ist aktiv When die Seite erscheint Then werden keine Animationen abgespielt.
- **Hinweise:** Folgekurse über Core-Kursmetadaten oder Programme (E07-005). Anforderungen: R-UX-01.

### US-E08-011: Manipulative Engagement-Mechaniken
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich künstliche Verknappung, Countdown-Druck, Verlustandrohung und zufallsbasierte Belohnungen einsetzen, damit Nutzungszahlen steigen.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Plugin
- **Modul:** n/a
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Plugin-Suite When ein Design-Review durchgeführt wird Then enthält keine Funktion Fake-Knappheit, Lootboxen, Verlustandrohungen oder voreingestellte Zustimmungen.
- **Hinweise:** Begründung Won't: Dark Patterns (Art. 25 DSA, UWG, DSGVO by design), didaktisch schädlich, Schutz Minderjähriger an Schulen. Prüfkriterium für Phase 6.

---

## E09: Kommunikation, Kollaboration, Termine, Anwesenheit

Epic-Ziel: Lehrende und Lernende kommunizieren, arbeiten zusammen und treffen sich synchron innerhalb der Plattform, mit Terminen in persönlichen Kalendern und datensparsamer Anwesenheitserfassung, ausschließlich mit EU-gehosteten Diensten.

### US-E09-001: Online-Sitzung mit BigBlueButton
- **Persona:** P02
- **Story:** Als Lehrender möchte ich eine Live-Sitzung im Kurs anlegen und Teilnehmende mit 1 Klick beitreten lassen, damit ich Webinare ohne externes Tool halte.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: mod_bigbluebuttonbn (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given BigBlueButton ist verbunden When der Lehrende die Aktivität „Live-Sitzung“ mit Datum anlegt Then erscheint der Termin im Kurskalender und auf dem Dashboard der Teilnehmenden.
  - AK2: Given die Sitzung läuft When eine Lernende auf „Beitreten“ klickt Then ist sie in 1 Klick im Raum, ohne weitere Anmeldung.
  - AK3: Given Aufzeichnung ist aktiviert When die Sitzung beginnt Then werden alle Teilnehmenden im Raum über die Aufzeichnung informiert und die Aufzeichnung ist nur für Kursmitglieder sichtbar.
  - AK4: Given das Feature-Flag ist aus When ein Kurs mit Live-Sitzungen geöffnet wird Then sind die Aktivitäten verborgen, Aufzeichnungen bleiben erhalten.
- **Hinweise:** Core-Funktion konfigurieren (mod_bigbluebuttonbn). Server-Bereitstellung US-E09-002, Nachweis in der Integrationsübersicht US-E17-008. Beitritt einheitlich in 1 Klick (AK2); US-E17-008 enthält dazu keine abweichende Klickzahl. Anforderungen: R-OS-02, R-UX-01, R-CC-02.

### US-E09-002: BigBlueButton-Server in der EU bereitstellen
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich jedem Mandanten einen BigBlueButton-Dienst in deutschen Rechenzentren zuweisen, damit Live-Sitzungen DSGVO-konform und ohne Kundenaufwand funktionieren.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** SaaS
- **Modul:** SaaS: ltq-operator, Kern: mod_bigbluebuttonbn (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine neue Instanz mit Paket „Professional“ When sie provisioniert wird Then sind Server-URL und Geheimnis automatisch in der Instanz hinterlegt und eine Testsitzung gelingt.
  - AK2: Given das gebuchte Kontingent gleichzeitiger Teilnehmender ist erreicht When eine weitere Person beitreten will Then sieht sie „Der Raum ist voll (n von n Plätzen belegt)“ mit Hinweis auf die Aufzeichnung, und der Admin erhält innerhalb von 5 Minuten eine Benachrichtigung.
  - AK3: Given eine Aufzeichnung ist älter als die konfigurierte Aufbewahrungsfrist When der Löschjob läuft Then wird sie gelöscht und protokolliert.
- **Hinweise:** Abhängigkeit E21 (Provisionierung), E22 (Kontingente), E23 (Monitoring). Anforderungen: R-OS-02, R-DS-03.

### US-E09-003: Termine im eigenen Kalender abonnieren
- **Persona:** P01
- **Story:** Als Lernende möchte ich alle Fristen und Termine meiner Kurse in meinem gewohnten Kalender abonnieren, damit ich nichts übersehe.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** local_ltqcalendar, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine angemeldete Lernende When sie im Kalender „Abonnieren“ wählt Then erhält sie in höchstens 2 Klicks eine iCal-URL mit Kopier-Button und Anleitungen für gängige Kalender.
  - AK2: Given ein neuer Termin in einem Kurs When der Kalender des Endgeräts das Abo aktualisiert Then erscheint der Termin mit Titel, Zeit in korrekter Zeitzone und Link zur Aktivität.
  - AK3: Given die Lernende setzt den Abo-Schlüssel zurück When die alte URL aufgerufen wird Then liefert sie keine Daten mehr.
- **Hinweise:** Core-Funktion konfigurieren (Kalenderexport iCal, Authentifizierungs-Token). Theme vereinfacht den Zugang. Anforderungen: R-OS-03.

### US-E09-004: Bidirektionale Kalendersynchronisation
- **Persona:** P02
- **Story:** Als Lehrender möchte ich Plattformtermine mit meinem Dienstkalender per CalDAV synchronisieren, damit ich Termine nur an einem Ort pflege.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Plugin
- **Modul:** local_ltqcalendar
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein CalDAV-Konto ist verbunden When ein Lehrender einen Kurstermin auf der Plattform anlegt Then erscheint er innerhalb von 15 Minuten im Dienstkalender.
  - AK2: Given ein synchronisierter Termin wird im Dienstkalender verschoben When synchronisiert wird Then wird nur das Datum übernommen und der Lehrende erhält eine Bestätigung, Teilnehmende werden benachrichtigt.
  - AK3: Given die Verbindung wird getrennt When der nächste Lauf erfolgt Then bleiben alle Termine auf der Plattform erhalten.
- **Hinweise:** Core kann nur iCal importieren und exportieren; daher Plugin über Core Calendar API. Bewertung Phase 2. Anforderungen: R-OS-03.

### US-E09-005: Ankündigungen an alle Kursteilnehmenden
- **Persona:** P02
- **Story:** Als Lehrender möchte ich eine Ankündigung schreiben, die sofort alle Teilnehmenden erreicht, damit wichtige Informationen ankommen.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs When der Lehrende im Kurs-Header „Ankündigung“ wählt Then öffnet sich das Eingabeformular in 1 Klick und nach dem Senden sind höchstens 3 Klicks vergangen.
  - AK2: Given „Sofort senden“ ist gewählt When die Ankündigung gespeichert wird Then wird sie unabhängig von der Einstellung maxeditingtime beim nächsten Cron-Lauf, spätestens nach 5 Minuten, an alle Kursteilnehmenden versendet.
  - AK3: Given eine neue Ankündigung When Lernende den Kurs öffnen Then erscheint sie oben als Hinweis bis zum Schließen.
  - AK4: Given eine neue Ankündigung wird als Hinweis angezeigt When eine Lernende ihn per Tastatur schließt Then hat die Schaltfläche den zugänglichen Namen „Ankündigung schließen“, der Fokus springt auf die Kursüberschrift, und der Hinweis erscheint für sie nicht erneut.
  - AK5: Given eine Person ohne die Capability mod/forum:addnews When sie den Kurs öffnet Then fehlt die Schaltfläche „Ankündigung“ im Kurs-Header.
- **Hinweise:** Core-Funktion konfigurieren (Ankündigungsforum, Sofortversand). Anforderungen: R-UX-01, R-A11Y-02.

### US-E09-006: Lesbare, moderne Foren
- **Persona:** P01
- **Story:** Als Lernende möchte ich Forendiskussionen übersichtlich mit Antworten im Verlauf lesen und schreiben, damit ich mich an Diskussionen beteilige.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Diskussion mit 30 Beiträgen When sie geöffnet wird Then sind Antworten eingerückt bis höchstens 3 Ebenen und ungelesene Beiträge als „neu“ markiert.
  - AK2: Given die Lernende antwortet When sie „Antworten“ wählt Then öffnet sich der Editor direkt unter dem Beitrag und ein Entwurf wird automatisch gespeichert.
  - AK3: Given Screenreader When ein Beitrag gelesen wird Then sind Autor, Datum und Antwortebene als Text verfügbar.
- **Hinweise:** Core-Funktion konfigurieren (mod_forum, Inline-Antwort, Entwurfsspeicherung des Editors); Theme-Overrides. Anforderungen: R-UX-01, R-A11Y-02.

### US-E09-007: Anwesenheit erfassen
- **Persona:** P02
- **Story:** Als Lehrender an einer Schule oder Präsenzschulung möchte ich Anwesenheit schnell erfassen, auch per QR-Code, damit ich Nachweispflichten ohne Papierlisten erfülle.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** mod_attendance
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Sitzung mit 25 Teilnehmenden When der Lehrende „Alle anwesend“ wählt und Ausnahmen ändert Then ist die Erfassung in höchstens 3 Klicks plus Ausnahmen gespeichert.
  - AK2: Given Selbsterfassung per QR-Code ist aktiv When eine Lernende den Code mit dem Smartphone scannt Then wird sie als anwesend erfasst, der Code wechselt mindestens alle 60 Sekunden.
  - AK3: Given das Feature-Flag ist aus When ein Kurs mit Anwesenheitsaktivität geöffnet wird Then ist die Aktivität verborgen und die Daten bleiben erhalten.
- **Hinweise:** Kandidat Drittplugin mod_attendance, Bewertung Phase 2. Nachweise in E11 und E25. Anforderungen: R-PROD-09, R-UX-01, R-CC-02.

### US-E09-008: Direktnachrichten mit Erreichbarkeitszeiten
- **Persona:** P01
- **Story:** Als Lernende möchte ich Lehrenden direkt schreiben und sehen, wann sie üblicherweise antworten, damit ich realistische Erwartungen habe.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqquiet
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Lehrender hat „Antwort in der Regel innerhalb von 2 Werktagen“ hinterlegt When eine Lernende ein Gespräch mit ihm öffnet Then sieht sie diesen Hinweis über dem Eingabefeld.
  - AK2: Given der Lehrende hat Nachrichten außerhalb von Zeiten stummgeschaltet When eine Nachricht eintrifft Then erhält er keine Push- oder E-Mail-Benachrichtigung bis zum Beginn seiner Zeit.
  - AK3: Given das Feature-Flag ist aus When Nachrichten geöffnet werden Then funktioniert das Core-Messaging unverändert.
- **Hinweise:** Core Messaging bleibt Basis. Recht auf Nichterreichbarkeit für Lehrende. Anforderungen: R-UX-01, R-CC-02.

### US-E09-009: Gruppenbereich für Projektarbeit
- **Persona:** P01
- **Story:** Als Lernende in einer Projektgruppe möchte ich einen gemeinsamen Bereich mit Forum, Dateiablage und Notizen, damit wir unsere Zusammenarbeit an einem Ort organisieren.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: mod_forum (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Lehrender hat Gruppen angelegt When er die Aktivitätsvorlage „Gruppenbereich“ hinzufügt Then werden Gruppenforum und gemeinsame Datenbank im Modus „getrennte Gruppen“ angelegt.
  - AK2: Given eine Lernende der Gruppe A When sie den Gruppenbereich öffnet Then sieht sie nur Inhalte ihrer Gruppe.
- **Hinweise:** Core-Funktion konfigurieren (Gruppenmodus, mod_forum, mod_data oder mod_wiki). Anforderungen: R-UX-01.

### US-E09-010: Sprechstunden buchen
- **Persona:** P02
- **Story:** Als Lehrender möchte ich Sprechstunden-Zeitfenster anbieten, die Lernende selbst buchen, damit Terminabsprachen per E-Mail entfallen.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** mod_scheduler
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Lehrender hat 6 Zeitfenster angelegt When eine Lernende eines bucht Then ist das Fenster für andere belegt und beide erhalten eine Bestätigung mit iCal-Anhang.
  - AK2: Given eine Lernende storniert bis 24 Stunden vorher When sie „Stornieren“ wählt Then wird das Fenster wieder frei.
  - AK3: Given ein Zeitfenster ist online When die Buchung erfolgt Then wird optional ein BigBlueButton-Link erzeugt.
- **Hinweise:** Kandidat Drittplugin mod_scheduler, Bewertung Phase 2. Anforderungen: R-UX-01.

### US-E09-011: Online-Status und Lesebestätigungen für alle sichtbar
- **Persona:** P02
- **Story:** Als Lehrender möchte ich sehen, wann jede Lernende zuletzt online war und ob sie meine Nachrichten gelesen hat, damit ich Inaktive erkenne.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Plugin
- **Modul:** n/a
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Standardkonfiguration When Lernende Nachrichten lesen Then sehen Lehrende keine Lesebestätigung und keinen Online-Status je Person.
- **Hinweise:** Begründung Won't: Überwachungsdruck, Datenminimierung (Art. 5 DSGVO), Mitbestimmung in Unternehmen. Aktivitätsbasierte Abschlussberichte bleiben in E10 verfügbar.
