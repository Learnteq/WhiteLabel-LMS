# Phase 1: User Stories E12 bis E15 und E17

Stand: 2026-11-07 · Herkunft: **abgeleitet** · Schema und Regeln: siehe 02-epics-und-schema.md

Messgrößen in Akzeptanzkriterien gelten als Testvorgaben für Behat, axe-core und Lighthouse (CI).
Versionsmatrix für alle Stories: Moodle 5.0, 5.1, 5.2, 5.3; Moodle 6.0 als nicht blockierender CI-Lauf.

Gemeinsame Annahmen für alle AK:
- Eine Fehlermeldung gilt als verständlich, wenn sie (1) in der Sprache der Oberfläche ohne Fehlercodes, Klassennamen oder Stacktraces formuliert ist, (2) die Ursache in einem Satz nennt, (3) eine nächste Handlung oder einen Kontakt nennt und (4) als Live-Region angesagt sowie dem auslösenden Feld per aria-describedby zugeordnet ist.
- „Referenzseiten“ und „Kernseiten“ meinen die versionierte Liste docs/qa/referenzseiten.md (30 Kernseiten KS-01 bis KS-30, davon 20 als Referenzseiten [R] markiert).

## E12: Design-System, Layouts, Starter-Sites

Epic-Ziel: Ein tokenbasiertes Design-System im Boost-Child-Theme liefert konsistente, barrierefreie und performante Oberflächen in Light, Dark und RTL. Starter-Sites machen eine Instanz für typische Organisationstypen in Minuten präsentationsfähig.

### US-E12-001: Design Tokens als Grundlage aller Komponenten
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich, dass Farben, Typografie, Abstände, Radien und Schatten zentral als Design Tokens definiert sind, damit eine Markenanpassung an einer Stelle wirkt und alle Seiten konsistent bleiben.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Theme ist aktiv When ein beliebiger Seitentyp (Startseite, Dashboard, Kurs, Aktivität, Admin) gerendert wird Then stammen 100 % der Farbwerte im Theme-eigenen CSS aus CSS Custom Properties (Stylelint-Regel ohne Hex-Literale außerhalb der Token-Datei, 0 Verstöße).
  - AK2: Given die Token-Namen sind auf die Benennung des Moodle Design Systems gemappt When ein Token-Wert geändert wird Then übernehmen Boost-Komponenten und eigene Komponenten den Wert ohne zusätzliche SCSS-Anpassung (visueller Regressionstest, 0 Abweichungen außerhalb der geänderten Tokens).
  - AK3: Given Moodle 5.0 und Moodle 5.3 When dieselbe Token-Konfiguration aktiv ist Then sind die gerenderten Screenshots der Referenzseiten [R] gemäß docs/qa/referenzseiten.md pixelgleich bis auf eine Toleranz von 0,1 %.
- **Hinweise:** Grundlage für E13, E15 und E18. Tokens dreistufig: Basis, semantisch, komponentenbezogen. Anforderungen: R-DES-01, R-FX-01.

### US-E12-002: Token-Sets im DTCG-Format mit Designwerkzeugen austauschen
- **Persona:** P10
- **Story:** Als Integrator möchte ich Token-Sets im Format der Design Tokens Community Group importieren und exportieren, damit Markenwerte direkt aus Designwerkzeugen übernommen werden.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein aktives Token-Set When der Export ausgelöst wird Then entsteht eine JSON-Datei, die gegen das veröffentlichte Schema validiert (0 Schemafehler).
  - AK2: Given eine JSON-Datei mit unbekannten oder fehlerhaften Tokens When sie importiert wird Then werden gültige Tokens übernommen, ungültige mit Name und Grund aufgelistet, und das vorherige Set bleibt bis zur Bestätigung aktiv.
- **Hinweise:** Der Token-Export zwischen Instanzen ist mit US-E14-007 (MVP) und US-E20-004 (R1.5) abgedeckt. Diese Story ergänzt in R2 nur das DTCG-Format und die Teilübernahme mit Fehlerliste. Datenportabilität E20. Anforderungen: R-OS-04.

### US-E12-003: Light- und Dark-Modus
- **Persona:** P01
- **Story:** Als Lernende möchte ich zwischen hellem und dunklem Erscheinungsbild wählen oder der Systemeinstellung folgen, damit ich bei jeder Umgebungshelligkeit angenehm lesen kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Betriebssystem meldet `prefers-color-scheme: dark` und ich habe keine Wahl getroffen When ich eine Seite lade Then wird der Dark-Modus ohne sichtbares Aufblitzen des Light-Modus angezeigt (kein Farbwechsel nach First Contentful Paint).
  - AK2: Given ich wähle im Benutzermenü einen Modus When ich mich auf einem anderen Gerät anmelde Then ist meine Wahl als Nutzerpräferenz gespeichert und aktiv.
  - AK3: Given Light- und Dark-Modus When axe-core auf den 20 Referenzseiten [R] gemäß docs/qa/referenzseiten.md läuft Then gibt es 0 Kontrastverstöße (Text 4.5:1, große Schrift und UI-Komponenten 3:1) in beiden Modi.
  - AK4: Given der Umschalter When er nur per Tastatur bedient wird Then ist er erreichbar, hat einen sichtbaren Fokus und einen zugänglichen Namen mit aktuellem Zustand.
  - AK5: Given eine angemeldete Person auf einer beliebigen Seite When sie den Umschalter in der Kopfleiste betätigt Then wechselt der Modus mit 1 Klick zwischen Hell und Dunkel ohne Neuladen der Seite, und die Wahl wird als Nutzerpräferenz gespeichert.
  - AK6: Given die Profilseite „Einstellungen“ When die Person den Bereich Darstellung öffnet Then kann sie zwischen „Hell“, „Dunkel“ und „Systemeinstellung folgen“ wählen; Kopfleisten-Umschalter, Benutzermenü und Profil zeigen stets denselben Zustand.
  - AK7: Given eine nicht angemeldete Person auf Login-, Start- oder Landingpage When sie den Umschalter betätigt Then wechselt der Modus sofort, bleibt im Browser bis zu 365 Tage erhalten (technisch notwendige Speicherung ohne Einwilligungspflicht, kein Tracking) und wird nach dem Login nur übernommen, wenn die Person noch keine eigene Präferenz hat.
  - AK8: Given die Admin hat in der Steuerkonsole den Kopfleisten-Umschalter ausgeblendet When eine Person die Seite lädt Then bleibt die Wahl über Benutzermenü und Profil möglich und die Systemeinstellung gilt weiterhin als Standard.
- **Hinweise:** Bringt der Core einen eigenen Farbmodus mit, wird er nach US-E12-010/AK6 übernommen, statt ihn zu doppeln. Umschalter als Mustache-Komponente mit ES-Modul, kein Inline-Skript (CSP, US-E19-002). Darstellungsmenü siehe US-E01-008. Anforderungen: R-VK-02, R-DES-01, R-A11Y-02, R-DS-02.

### US-E12-004: Reduzierte Bewegung respektieren
- **Persona:** P01
- **Story:** Als Lernende mit Bewegungsempfindlichkeit möchte ich, dass Animationen reduziert werden, wenn ich das im System oder Profil einstelle, damit mir bei der Nutzung nicht schwindelig wird.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given `prefers-reduced-motion: reduce` ist gesetzt When Seiten mit Übergängen, Karussells oder Parallax-Blöcken geladen werden Then dauern alle Transitionen und Animationen höchstens 0,01 s und Karussells starten nicht automatisch.
  - AK2: Given Motion-Tokens (Dauer, Easing) When ein Entwickler eine Animation ohne Motion-Token anlegt Then schlägt die Stylelint-Prüfung in der CI fehl.
  - AK3: Given ein Element bewegt sich länger als 5 s When reduzierte Bewegung nicht aktiv ist Then bietet es eine per Tastatur erreichbare Pause-Steuerung (WCAG 2.2.2).
- **Hinweise:** Anforderungen: R-A11Y-02, R-DES-01.

### US-E12-005: RTL-fähiges Layout über logische CSS-Eigenschaften
- **Persona:** P10
- **Story:** Als Integrator möchte ich, dass alle Theme-Komponenten logische CSS-Eigenschaften nutzen, damit rechts-nach-links-Sprachen ohne separates Stylesheet korrekt gespiegelt werden.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Theme-SCSS When die CI läuft Then enthält es 0 physische Richtungs-Eigenschaften (`margin-left`, `padding-right`, `left`, `right`, `text-align: left`) außerhalb einer dokumentierten Ausnahmeliste.
  - AK2: Given eine Sprache mit `dir="rtl"` When die 20 Referenzseiten [R] gemäß docs/qa/referenzseiten.md gerendert werden Then sind Navigation, Drawer, Breadcrumbs und Icons mit Richtungsbedeutung gespiegelt (visueller Regressionstest gegen RTL-Baseline).
- **Hinweise:** Sprachseitige RTL-Unterstützung in US-E15-009. Anforderungen: R-FX-02, R-A11Y-01.

### US-E12-006: Seitenlayouts für Kernseiten
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich aus definierten Layouts für Startseite, Dashboard, Kursseite, Fokusansicht und Login wählen, damit Seiten ohne Gestaltungskenntnisse aufgeräumt und einheitlich wirken.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given das Theme When ein Seitentyp aufgerufen wird Then nutzt er eines von mindestens 6 dokumentierten Layouts (Mustache-Templates, überschreibbar ohne Core-Änderung).
  - AK2: Given Viewport-Breiten 320, 768, 1280 und 1920 px When die Layouts gerendert werden Then entsteht kein horizontales Scrollen und Inhalte bleiben bei 400 % Zoom lesbar (WCAG 1.4.10).
  - AK3: Given die Fokusansicht in einer Aktivität When sie aktiv ist Then sind Navigation und Blöcke ausgeblendet und mit einem Klick bzw. einer Taste wieder einblendbar.
  - AK4: Given jedes Layout When Lighthouse mobil läuft Then liegen Performance, Accessibility und Best Practices jeweils bei mindestens 95.
- **Hinweise:** Anforderungen: R-PROD-05, R-A11Y-02, R-PERF-02.

### US-E12-007: Starter-Sites für fünf Kernzielgruppen
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich eine Starter-Site für meinen Organisationstyp installieren, damit meine Instanz mit passender Startseite, Navigation, Kategorien und Beispielinhalten sofort präsentationsfähig ist.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine leere Instanz When ich eine der Starter-Sites Hochschule, Schule, Corporate Academy, Kursanbieter oder Compliance-Akademie wähle Then sind Startseite, Menü, Kategoriestruktur, Token-Set und mindestens 2 Beispielkurse in höchstens 3 Klicks und unter 60 s eingerichtet.
  - AK2: Given eine installierte Starter-Site When axe-core und Lighthouse auf der Startseite und den Referenzseiten [R] gemäß docs/qa/referenzseiten.md laufen Then gibt es 0 axe-Verstöße der Stufen serious und critical und alle Lighthouse-Werte liegen bei mindestens 95.
  - AK3: Given eine installierte Starter-Site When ich die Beispielinhalte entferne Then werden nur die von der Starter-Site angelegten Objekte gelöscht und eigene Inhalte bleiben unverändert (Behat-Szenario).
- **Hinweise:** Starter-Sites sind Builder-Daten (E13) plus Preset (US-E14-007). Compliance-Akademie setzt Module aus E11 voraus. Anforderungen: R-PROD-06, R-PROD-09, R-UX-01.

### US-E12-008: Weitere Starter-Sites
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich zusätzliche Starter-Sites für Verband, Partner-Akademie, Volkshochschule, Gesundheitsakademie und öffentliche Verwaltung nutzen, damit ich weitere Kundensegmente ohne eigene Gestaltungsarbeit bedienen kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Release R2 When die Starter-Site-Auswahl geöffnet wird Then stehen mindestens 10 Starter-Sites zur Verfügung, jede mit Beschreibung der enthaltenen Module und Feature-Flags.
  - AK2: Given eine Starter-Site benötigt ein deaktiviertes Modul When sie installiert wird Then wird das benötigte Flag vorab angezeigt und erst nach Bestätigung aktiviert.
  - AK3: Given jede der 10 Starter-Sites When die Qualitätsprüfung aus US-E12-007/AK2 läuft Then besteht sie diese ohne Abweichung.
- **Hinweise:** Partner-Akademie benötigt E24 (Partner und Reseller). Anforderungen: R-PROD-06, R-PROD-09.

### US-E12-009: Performance-Budgets für CSS und JavaScript
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich verbindliche Performance-Budgets für Theme-CSS und JavaScript, damit Ladezeiten auch auf schwachen Geräten und bei hunderten Instanzen stabil bleiben.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Build des Themes When die CI läuft Then schlägt sie fehl, sobald das zusätzliche Theme-CSS 60 KB (gzip) oder das initial geladene Theme-JavaScript 40 KB (gzip) je Seite überschreitet.
  - AK2: Given die Referenzseiten [R] gemäß docs/qa/referenzseiten.md auf einem gedrosselten Mobilprofil (Lighthouse Standard) When gemessen wird Then gilt LCP ≤ 2,5 s, CLS ≤ 0,1 und INP ≤ 200 ms.
  - AK3: Given Builder-Blöcke When ein Block auf einer Seite nicht verwendet wird Then wird sein JavaScript nicht geladen (ES-Module mit Lazy Loading, nachweisbar im Netzwerkprotokoll).
  - AK4: Given Webfonts When eine Seite lädt Then werden höchstens 2 Schriftfamilien mit insgesamt höchstens 4 Schnitten als WOFF2 mit `font-display: swap` geladen.
- **Hinweise:** Anforderungen: R-PERF-03, R-PERF-01.

### US-E12-010: Versionskompatibilität über Feature Detection
- **Persona:** P10
- **Story:** Als Integrator möchte ich, dass das Theme Unterschiede zwischen Moodle-Versionen über Feature Detection statt über Versionsnummern behandelt, damit es von Moodle 5.0 bis 5.3 identisch funktioniert und auf 6.0 vorbereitet ist.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq, ltq-ci
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Theme-Code When die statische Analyse läuft Then enthält er 0 Vergleiche gegen `$CFG->version` oder `$CFG->release` außerhalb der Kompatibilitätsschicht; Abfragen erfolgen über `class_exists`, `method_exists` oder vorhandene Hooks.
  - AK2: Given Moodle 5.0 und Moodle 5.3 When die Behat-Suite des Themes läuft Then ist sie auf beiden Versionen mit identischen Ergebnissen grün.
  - AK3: Given eine Installation mit oder ohne `public`-Verzeichnisstruktur (ab Moodle 5.1) When Assets und Templates aufgelöst werden Then werden alle Pfade korrekt gefunden (0 HTTP-404 im Behat-Lauf).
  - AK4: Given ein Moodle-6.0-Testlauf When eine verwendete API als veraltet markiert ist Then meldet die CI die Fundstelle als Warnung, ohne den Build zu blockieren.
  - AK5: Given Theme-Templates, JavaScript und SCSS When die statische Analyse läuft Then gibt es 0 Verwendungen von Klassen oder Attributen der Bootstrap-4-Kompatibilitätsschicht (z. B. `data-toggle`, `ml-*`, `float-left`).
  - AK6: Given eine Moodle-Version der Matrix bringt einen eigenen Farbmodus in Boost mit (per Feature Detection erkannt) When das Theme aktiv ist Then nutzen Theme und Core dieselbe Nutzerpräferenz und denselben Umschalter, und es gibt keinen zweiten, konkurrierenden Modus (Behat auf jeder Version der Matrix).
  - AK7: Given Core-Oberflächen, die mit React oder mit Komponenten des Moodle Design Systems gerendert werden When ein Token geändert wird Then übernehmen sie den Wert (visueller Regressionstest auf jeder Version der Matrix).
  - AK8: Given eine Moodle-Version mit Composer-basierter Installation When Theme und Plugin-Suite darüber installiert werden Then läuft die Installation in der CI fehlerfrei.
- **Hinweise:** Farbmodus siehe US-E12-003. Anforderungen: R-VK-02, R-VK-03.

### US-E12-011: Vorschau einer Starter-Site vor Installation
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich eine Starter-Site vor der Installation in einer Vorschau ansehen, damit ich die passende Vorlage ohne Probeinstallation auswähle.
- **Priorität:** Could | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Starter-Site-Auswahl When ich eine Vorschau öffne Then sehe ich Startseite und Kursseite in Light und Dark, ohne dass Daten in der Instanz angelegt werden (0 neue Datensätze).
  - AK2: Given die Vorschau When ich sie per Tastatur schließe Then kehrt der Fokus auf die auslösende Schaltfläche zurück.
- **Hinweise:** Anforderungen: R-PROD-06, R-UX-02.

### US-E12-012: Komponenten-Referenz für Entwickler
- **Persona:** P10
- **Story:** Als Integrator möchte ich eine im Theme enthaltene Komponenten-Referenz mit allen Tokens, Zuständen und Codebeispielen, damit eigene Erweiterungen konsistent zum Design-System bleiben.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Komponenten-Referenz When sie für Admins aufgerufen wird Then zeigt sie jede Komponente in den Zuständen Standard, Hover, Fokus, Deaktiviert und Fehler in Light, Dark und RTL.
  - AK2: Given eine neue Komponente wird ohne Referenzeintrag eingecheckt When die CI läuft Then schlägt die Vollständigkeitsprüfung fehl.
- **Hinweise:** Anforderungen: R-DES-01, R-DOD-05.

### US-E12-013: Modus mit erhöhtem Kontrast
- **Persona:** P01
- **Story:** Als Lernende mit Sehbeeinträchtigung möchte ich einen Modus mit erhöhtem Kontrast wählen, damit ich Texte und Bedienelemente sicher unterscheiden kann.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Hochkontrastmodus ist aktiv When axe-core mit erweiterter Kontrastprüfung läuft Then erreichen alle Texte mindestens 7:1 und alle UI-Komponenten mindestens 4.5:1.
  - AK2: Given `prefers-contrast: more` oder Windows-Kontrastdesign (`forced-colors: active`) When eine Seite lädt Then bleiben Fokusindikatoren, Icons und Formulargrenzen sichtbar.
- **Hinweise:** Anforderungen: R-A11Y-02, R-A11Y-01.

### US-E12-014: Nutzerindividuelle Farbpaletten
- **Persona:** P01
- **Story:** Als Lernende möchte ich eigene Farben für die Oberfläche festlegen, damit die Plattform meinem Geschmack entspricht.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Story ist verworfen When das Backlog geprüft wird Then ist sie mit Begründung dokumentiert und wird nicht umgesetzt.
  - AK2: Given Bedarf an Anpassung When Nutzende ihre Präferenzen ändern Then stehen ausschließlich die geprüften Modi Light, Dark und Hochkontrast zur Verfügung.
- **Hinweise:** Begründung: Kontrastkonformität und Markenkonsistenz sind bei freien Farben nicht sicherstellbar; die Testmatrix wächst unbegrenzt. Barrierefreiheitsbedarf wird über US-E12-003 und US-E12-013 gedeckt.

### US-E12-015: SCSS- und Token-Validierung mit sicherem Fallback vor dem Kompilieren
- **Persona:** P10
- **Story:** Als Integrator möchte ich, dass eigenes SCSS und geänderte Token-Werte vor dem Kompilieren validiert werden und bei Fehlern das zuletzt gültige Theme aktiv bleibt, damit ein Tippfehler in Branding, Builder oder Theme-Einstellungen nie die Oberfläche einer Instanz lahmlegt.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet aus Phase 3 (außerhalb Top 30: Theme-Entwicklung fragil)
- **Akzeptanzkriterien:**
  - AK1: Given ein SCSS-Eintrag mit Syntaxfehler (z. B. fehlende schließende Klammer) oder ein Token mit ungültigem Wert (z. B. Farbwert `#12345G`, unbekannter Token-Verweis, Zirkelverweis) When ein Admin in Theme-Einstellungen, Branding (E15) oder Builder (E13) speichert Then wird die Änderung nicht live geschaltet, das zuletzt erfolgreich kompilierte CSS bleibt ausgeliefert, und die Referenzseiten [R] gemäß docs/qa/referenzseiten.md rendern unverändert (visueller Regressionstest, 0 Abweichungen; 0 HTTP-5xx im Behat-Lauf).
  - AK2: Given eine Validierung schlägt fehl When das Formular erneut angezeigt wird Then erscheint eine verständliche Fehlermeldung gemäß gemeinsamer Annahme mit Zeilennummer bzw. Token-Name, die eingegebenen Werte bleiben als Entwurf erhalten, und die Meldung wird als Live-Region angesagt und dem betroffenen Feld per aria-describedby zugeordnet (Behat und axe-core: 0 Verstöße WCAG 2.2 AA).
  - AK3: Given gültiges SCSS und gültige Tokens When gespeichert wird Then kompiliert das System zuerst in einen Staging-Cache und schaltet erst nach erfolgreicher Kompilierung und Kontrastprüfung der semantischen Text- und UI-Tokens (mindestens 4.5:1 bzw. 3:1) atomar um; schlägt die Kompilierung trotz bestandener Validierung fehl (z. B. Zeitüberschreitung nach 30 s), bleibt das letzte gültige CSS aktiv und der Vorgang wird mit Nutzer, Zeitpunkt und Ursache im Konfigurationsprotokoll vermerkt.
  - AK4: Given ein Theme-Cache wurde geleert oder die Instanz wird auf eine andere Moodle-Version der Matrix aktualisiert When das gespeicherte Kunden-SCSS dort nicht mehr kompiliert Then liefert das Theme das mitgelieferte Standard-CSS mit den Basis-Tokens aus, zeigt Admins einen Hinweis im Admin-Bereich, und Lernende sehen eine bedienbare Oberfläche (Behat auf Moodle 5.0 und 5.3: Login, Dashboard und Kursseite erreichbar).
- **Hinweise:** Bezug: Theme-Thema außerhalb der Top 30 "Theme-Entwicklung fragil: SCSS-Fehler legen Theme lahm" (tracker-13 bis tracker-16, Abschnitt 6 und 9 der Pain-Point-Analyse). Builder und Branding dürfen ungültiges SCSS oder ungültige Tokens nie live schalten; die Validierung ist gemeinsamer Dienst für E13 und E15. Verwandte Stories: US-E12-001, US-E12-002, US-E12-009, US-E12-010, US-E13-007, US-E13-010, US-E14-011, US-E15-001, US-E15-011. Anforderungen: R-DES-01, R-FX-01, R-VK-03, R-CC-02.

## E13: Visueller Builder

Epic-Ziel: Admins und Autorinnen gestalten Startseite, Landingpages, Dashboard, Kurs-Startseiten und Login per visuellem Builder, ohne Code. Seiten werden als strukturierte Daten gespeichert, über Mustache gerendert und können strukturell keine barrierefreiheitswidrigen Inhalte erzeugen.

### US-E13-001: Startseite visuell gestalten
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich die Startseite per Drag and Drop aus Blöcken zusammenstellen, damit ich sie ohne HTML-Kenntnisse attraktiv und aktuell halte.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ich habe Bearbeitungsrecht für die Startseite When ich einen Block aus der Bibliothek einfüge, verschiebe und speichere Then ist die Änderung nach dem Veröffentlichen für Gäste sichtbar, mit höchstens 3 Klicks vom Öffnen des Builders bis zum eingefügten Block.
  - AK2: Given eine gespeicherte Seite When sie in der Datenbank geprüft wird Then liegt sie als JSON gemäß versioniertem Schema vor und enthält kein gespeichertes HTML außer bereinigtem Rich-Text innerhalb von Textfeldern.
  - AK3: Given eine Seite mit 20 Blöcken When sie für Besucher gerendert wird Then erfolgt das Rendering serverseitig über Mustache-Templates und das Ergebnis wird im Moodle-Cache (MUC) zwischengespeichert, Serverzeit ≤ 150 ms bei warmem Cache.
- **Hinweise:** Schema-Versionierung mit Migrationsschritten ist Voraussetzung für Theme-Updates (E23). Anforderungen: R-PROD-05.

### US-E13-002: Blockbibliothek
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich eine Bibliothek fertiger Blöcke nutzen, damit ich typische Seitenelemente nicht selbst bauen muss.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Builder im MVP When die Bibliothek geöffnet wird Then stehen mindestens 15 Blöcke bereit, darunter Hero, Text, Bild, Bild mit Text, Kurskarten, Kategorie-Kacheln, Call to Action, FAQ (Akkordeon), Testimonial, Kennzahlen, Video, Termine, Logoleiste, Kontakt und Spalten.
  - AK2: Given die Bibliothek When ich einen Suchbegriff eingebe Then werden Blöcke nach Name und Kategorie gefiltert und das Ergebnis per Screenreader angekündigt (Live-Region).
  - AK3: Given jeder Block When er mit Beispielinhalt gerendert wird Then besteht er axe-core ohne Verstöße und nutzt ausschließlich Tokens aus E12.
  - AK4: Given ein Block zeigt Kursdaten (Kurskarten) When Nutzende keine Berechtigung für einen Kurs haben Then wird dieser Kurs nicht angezeigt.
- **Hinweise:** Anforderungen: R-PROD-05.

### US-E13-003: Landingpages mit eigener URL
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Landingpages für Programme und Kampagnen mit sprechender URL anlegen, damit ich Zielgruppen gezielt auf Angebote lenke.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ich lege eine Landingpage mit dem Pfad `/p/sommerakademie` an When ich sie veröffentliche Then ist sie unter dieser URL erreichbar und ein doppelter Pfad wird mit der Meldung „Der Pfad /p/sommerakademie ist bereits vergeben“ und einem freien Vorschlag (z. B. /p/sommerakademie-2) abgelehnt.
  - AK2: Given eine Landingpage When ich Sichtbarkeit „öffentlich“ oder „nur angemeldet“ wähle Then erhalten nicht berechtigte Besucher die Login-Seite bzw. die Seite (Behat für beide Fälle).
  - AK3: Given eine öffentliche Landingpage When sie gerendert wird Then enthält sie Titel, Meta-Beschreibung und Sprache als Metadaten und erreicht Lighthouse SEO ≥ 90.
- **Hinweise:** Anforderungen: R-PROD-05.

### US-E13-004: Dashboard je Rolle gestalten
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich die Rollenvorlagen aus US-E02-008 im Builder visuell gestalten, damit jede Gruppe zuerst sieht, was für sie relevant ist.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Rollenvorlage aus US-E02-008 When ich sie im Builder öffne Then stehen mir die Dashboard-Blöcke aus E02 und E10 zur Verfügung, und vor dem Veröffentlichen gelten die Prüfungen aus US-E13-009. Die Rangfolge bei Mehrfachrollen regelt US-E02-008/AK3.
  - AK2: Given eine im Builder geänderte Rollenvorlage When sie veröffentlicht wird Then bleiben bereits angepasste persönliche Dashboards erhalten, und die Admin erhält einen Hinweis auf die Aktion „Für alle zurücksetzen“ aus US-E02-008/AK2.
- **Hinweise:** Speicherung, Zuordnung und Rangfolge der Vorlagen liegen im Plugin aus US-E02-008, diese Story liefert nur die Gestaltung im Builder. Inhaltliche Dashboard-Blöcke aus E02 und E10. Anforderungen: R-PROD-05.

### US-E13-005: Vorlagen für Kurs-Startseiten
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich Kurs-Startseiten aus Builder-Vorlagen gestalten, damit Kurse einen einheitlichen Einstieg mit Willkommen, Lernzielen und nächsten Schritten haben.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Kurs When ich eine Kurs-Startseiten-Vorlage auswähle Then wird sie oberhalb der Kursabschnitte angezeigt, ohne das Kursformat oder Aktivitäten zu verändern.
  - AK2: Given eine Kurs-Startseite When der Kurs per Moodle-Backup gesichert und wiederhergestellt wird Then ist die Kurs-Startseite vollständig enthalten (Backup-API, Behat).
  - AK3: Given Platzhalter wie Kursname und Lehrende When die Seite gerendert wird Then werden sie aus Kursdaten befüllt.
- **Hinweise:** Abhängig von E05 (Kurseditor) und E03 (Kursseite). Anforderungen: R-PROD-05.

### US-E13-006: Login-Seite im Builder gestalten
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich die Login-Seite mit Builder-Blöcken um Begrüßung, Hinweise und Hilfekontakt ergänzen, damit Nutzende beim Anmelden Orientierung finden.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given der Builder für die Login-Seite When ich Blöcke hinzufüge Then bleiben Anmeldeformular und SSO-Schaltflächen als nicht entfernbarer Pflichtblock erhalten.
  - AK2: Given eine gestaltete Login-Seite When Lighthouse läuft Then liegen alle Werte bei mindestens 95 und das Formular ist ohne Maus in höchstens 4 Tabulatorschritten erreichbar.
- **Hinweise:** Branding-Grundwerte in US-E15-004; SSO-Optionen aus E16, Login-Ablauf aus E01. Anforderungen: R-PROD-05, R-FX-01.

### US-E13-007: Revisionen und Wiederherstellung
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich frühere Versionen einer Seite vergleichen und wiederherstellen, damit Fehler rückgängig gemacht werden können, ohne Arbeit zu verlieren.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Seite wird gespeichert When ich die Revisionsliste öffne Then sehe ich jede Revision mit Zeitpunkt, Person und Status (Entwurf, veröffentlicht).
  - AK2: Given zwei Revisionen When ich sie vergleiche Then werden hinzugefügte, entfernte und geänderte Blöcke gekennzeichnet, nicht nur farblich.
  - AK3: Given eine ältere Revision When ich sie wiederherstelle Then entsteht eine neue Revision, keine bestehende wird überschrieben, und der Vorgang wird im Moodle-Log protokolliert.
  - AK4: Given eine konfigurierbare Aufbewahrung (Standard 50 Revisionen je Seite) When sie überschritten wird Then werden die ältesten Entwürfe entfernt, veröffentlichte Revisionen der letzten 90 Tage bleiben erhalten.
- **Hinweise:** Anforderungen: R-PROD-05.

### US-E13-008: Rollenrechte im Builder
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich festlegen, wer Seiten bearbeiten, veröffentlichen oder Blöcke verwalten darf, damit Redaktionsprozesse mit Freigabe möglich sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Capabilities `edit`, `publish`, `managetemplates` des Builders When einer Rolle nur `edit` zugewiesen ist Then kann sie Entwürfe speichern, die Schaltfläche „Veröffentlichen“ ist nicht vorhanden und ein direkter Webservice-Aufruf wird mit `required_capability_exception` abgewiesen.
  - AK2: Given Kontexte System, Kategorie und Kurs When eine Capability auf Kategorieebene vergeben wird Then gilt sie nur für Seiten dieser Kategorie und ihrer Kurse.
  - AK3: Given zwei Personen bearbeiten dieselbe Seite When die zweite den Editor öffnet Then erhält sie einen Sperrhinweis mit Name der ersten Person und kann nur lesend öffnen.
- **Hinweise:** Anforderungen: R-PROD-05, R-SEC-01.

### US-E13-009: Barrierefreiheit durch den Builder erzwingen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich, dass der Builder fehlende Alternativtexte, unzureichende Kontraste und falsche Überschriftenhierarchien verhindert, damit alle veröffentlichten Seiten WCAG 2.2 AA erfüllen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Bildblock ohne Alternativtext und ohne Markierung „dekorativ“ When ich veröffentlichen will Then wird die Veröffentlichung blockiert und der Fokus springt auf das betroffene Feld mit Fehlermeldung.
  - AK2: Given eine Text- und Hintergrundkombination unter 4.5:1 (bzw. 3:1 bei großer Schrift) When ich sie wähle Then erscheint innerhalb von 500 ms nach der Auswahl eine Kontrastwarnung mit gemessenem Wert und Vorschlag eines konformen Tokens; Veröffentlichung ist erst nach Korrektur möglich.
  - AK3: Given die Überschriftenebenen der Seite When eine Ebene übersprungen wird oder mehr als eine H1 existiert Then zeigt die Prüfliste den Fehler, und Überschriftenebenen werden aus der Seitenstruktur vorgeschlagen.
  - AK4: Given eine veröffentlichte Builder-Seite When axe-core läuft Then gibt es 0 Verstöße der Stufen serious und critical.
- **Hinweise:** Querschnitt E18. Videoblöcke verlangen Untertitel-Datei oder Kennzeichnung „ohne Sprache“. Anforderungen: R-A11Y-03, R-A11Y-01.

### US-E13-010: Live-Vorschau
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich Änderungen sofort in einer Vorschau für Mobil, Tablet und Desktop sowie in Light, Dark und RTL sehen, damit ich das Ergebnis vor der Veröffentlichung beurteilen kann.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Änderung an einem Block When ich sie vornehme Then aktualisiert sich die Vorschau in höchstens 500 ms, ohne die Seite neu zu laden.
  - AK2: Given die Vorschau When ich Breakpoint oder Farbmodus wechsle Then entspricht die Darstellung dem späteren Live-Rendering (Screenshot-Vergleich Vorschau gegen veröffentlichte Seite, Abweichung ≤ 0,5 %).
  - AK3: Given die Vorschau einer Seite mit Rollenbezug When ich „Ansicht als Rolle“ wähle Then sehe ich nur Inhalte, die diese Rolle sehen darf.
- **Hinweise:** Anforderungen: R-UX-02, R-PROD-05.

### US-E13-011: Builder vollständig per Tastatur und Screenreader bedienbar
- **Persona:** P03
- **Story:** Als Kursautorin, die keine Maus nutzt, möchte ich alle Builder-Funktionen per Tastatur und Screenreader bedienen, damit ich gleichberechtigt Seiten gestalten kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein ausgewählter Block When ich die dokumentierten Tastenkürzel zum Verschieben nach oben und unten nutze Then wird der Block verschoben und die neue Position über eine Live-Region angesagt.
  - AK2: Given jede Drag-and-drop-Aktion When sie ohne Zeigegerät ausgeführt werden soll Then gibt es eine gleichwertige Alternative über Menü oder Schaltflächen (WCAG 2.5.7).
  - AK3: Given der Builder When axe-core und ein manueller Test mit NVDA und VoiceOver laufen Then gibt es 0 axe-Verstöße und alle Bedienelemente haben zugängliche Namen.
- **Hinweise:** Anforderungen: R-A11Y-02, R-A11Y-01.

### US-E13-012: Eigene Blockvorlagen speichern und teilen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich zusammengestellte Blockgruppen als Vorlage speichern und für andere freigeben, damit wiederkehrende Abschnitte nicht neu gebaut werden.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Auswahl von Blöcken When ich sie als Vorlage speichere Then erscheint sie in der Bibliothek unter „Eigene Vorlagen“ mit Name und Vorschaubild.
  - AK2: Given eine Vorlage mit Freigabe „Kategorie“ When eine Person mit Builder-Recht in dieser Kategorie die Bibliothek öffnet Then sieht sie die Vorlage; außerhalb der Kategorie nicht.
- **Hinweise:** Anforderungen: R-PROD-05.

### US-E13-013: Zeitgesteuerte Veröffentlichung
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich Seiten zu einem Zeitpunkt automatisch veröffentlichen und wieder zurückziehen, damit Kampagnen und Anmeldefristen ohne manuelles Eingreifen laufen.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Revision mit Veröffentlichungszeitpunkt When der Zeitpunkt erreicht ist Then veröffentlicht der geplante Task sie innerhalb von 5 Minuten, und die Änderung erscheint in der Revisionsliste.
  - AK2: Given ein Ablaufzeitpunkt When er erreicht ist Then wird die vorherige veröffentlichte Revision wiederhergestellt bzw. die Landingpage auf „nicht öffentlich“ gesetzt.
- **Hinweise:** Anforderungen: R-PROD-05.

### US-E13-014: Freier HTML- und JavaScript-Block
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich beliebiges HTML und JavaScript in einen Block einfügen, damit ich Drittinhalte ohne Entwicklung einbinden kann.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Theme
- **Modul:** local_ltqbuilder, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Story ist verworfen When das Backlog geprüft wird Then ist sie mit Begründung dokumentiert und wird nicht umgesetzt.
  - AK2: Given der Builder When ein Rich-Text-Feld `<script>`-Elemente oder Inline-Eventhandler enthält Then entfernt die Bereinigung sie vor dem Speichern.
- **Hinweise:** Begründung: unkontrolliertes Skript widerspricht OWASP ASVS L2 und Content Security Policy (E19), umgeht die Barrierefreiheitsprüfungen aus US-E13-009 und erschwert Updates. Einbettungen erfolgen über geprüfte Blöcke (Video, LTI, H5P).

## E14: Setup-Assistent, Einstellungen, Steuerkonsole, Presets

Epic-Ziel: Instanz-Admins richten eine Instanz per Assistent in unter einer Stunde ein, finden jede Einstellung schnell und schalten Module per Feature-Flag ohne Datenverlust. Konfigurationen sind als Presets reproduzierbar, versionierbar und automatisiert ausrollbar.

### US-E14-001: Setup-Assistent für die Ersteinrichtung
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich die Ersteinrichtung in einem geführten Assistenten erledigen, damit meine Instanz ohne Moodle-Fachwissen in unter einer Stunde nutzbar ist.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine neu provisionierte Instanz When ich mich erstmals als Admin anmelde Then startet der Assistent mit höchstens 7 Schritten: Organisationstyp, Branding, Sprache, Anmeldung, Module, Starter-Site, Zusammenfassung.
  - AK2: Given ein Usability-Test mit 5 Personen der Persona P06 When sie den Assistenten durchlaufen Then erreichen mindestens 4 von 5 eine funktionsfähige Instanz in unter 60 Minuten.
  - AK3: Given ich breche den Assistenten ab When ich ihn später erneut öffne Then setzt er beim letzten nicht abgeschlossenen Schritt fort und bereits gespeicherte Werte bleiben erhalten.
  - AK4: Given jeder Schritt When er per Tastatur bedient wird Then sind Fortschritt, aktueller Schritt und Fehler für Screenreader angekündigt.
- **Hinweise:** Nutzt Starter-Sites (US-E12-007), Branding (E15), Anmeldung (E16), Provisionierung (E21). Anforderungen: R-UX-02.

### US-E14-002: Durchsuchbare Einstellungen
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich alle Einstellungen über eine Suche mit Synonymen und Klartextbeschreibungen finden, damit ich nicht durch hunderte Einstellungsseiten navigieren muss.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Liste von 30 Referenzaufgaben (z. B. „Passwortregeln ändern“) When ich sie als Suchbegriff eingebe Then erscheint die passende Einstellung bei mindestens 27 von 30 unter den ersten 3 Treffern.
  - AK2: Given ein Treffer When ich ihn auswähle Then gelange ich mit 1 Klick zur Einstellung, die hervorgehoben und fokussiert ist.
  - AK3: Given eine Instanz mit allen MVP-Modulen When ich tippe Then erscheinen Ergebnisse in höchstens 300 ms.
  - AK4: Given ein Treffer zu einem deaktivierten Modul When er angezeigt wird Then ist er als „Modul aus“ gekennzeichnet mit Link zum Feature-Flag.
- **Hinweise:** Anforderungen: R-UX-02.

### US-E14-003: Einstellungen mit progressive Disclosure
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Einstellungen nach Aufgaben gegliedert und in den Stufen Basis, Erweitert und Experte sehen, damit ich zunächst nur das Wesentliche entscheide.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Stufe Basis When ich eine Aufgabengruppe öffne Then sehe ich höchstens 10 Einstellungen, jede mit Klartextbeschreibung und Standardwert.
  - AK2: Given ich wechsle auf Erweitert oder Experte When ich die Seite neu lade Then bleibt die gewählte Stufe als Nutzerpräferenz erhalten.
  - AK3: Given eine vom Standard abweichende Einstellung in einer ausgeblendeten Stufe When ich die Gruppe öffne Then wird ein Hinweis „n geänderte Einstellungen ausgeblendet“ angezeigt.
  - AK4: Given die klassische Moodle-Administration When sie aufgerufen wird Then bleibt sie unverändert erreichbar (keine Core-Änderung).
- **Hinweise:** Anforderungen: R-UX-01.

### US-E14-004: Feature-Flags pro Instanz
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich jedes Modul der Plugin-Suite in einer Steuerkonsole ein- und ausschalten, damit nur benötigte Funktionen sichtbar sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Steuerkonsole When ich sie öffne Then sehe ich alle Module mit Status, Kurzbeschreibung und Abhängigkeiten und kann jedes mit höchstens 2 Klicks schalten.
  - AK2: Given ein Modul wird deaktiviert When Seiten, Menüs, Blöcke, Webservices und geplante Tasks des Moduls aufgerufen werden Then erscheinen keine Einträge und es entstehen 0 PHP-Fehler, 0 JavaScript-Fehler und 0 Debug-Meldungen (Behat-Lauf mit `DEBUG_DEVELOPER`).
  - AK3: Given Moodle 5.0 und 5.3 When dieselbe Flag-Kombination gesetzt ist Then verhalten sich beide Versionen identisch (gleiche Behat-Ergebnisse).
  - AK4: Given eine Person ohne die Capability `local_[präfix]/featureflags:manage` When sie die URL der Steuerkonsole aufruft oder die Web-Service-Funktion zum Schalten eines Flags mit gültigem Token oder per AJAX mit gültigem `sesskey` ausführt Then erhält sie eine `required_capability_exception`, sieht keine Modulliste, und der Flag-Wert bleibt unverändert (Behat- und PHPUnit-Test).
- **Hinweise:** Jedes Plugin der Suite muss die Flag-Schnittstelle implementieren (Phase 2). Anforderungen: R-PROD-07, R-SEC-01, R-CC-02.

### US-E14-005: Deaktivieren ohne Datenverlust
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Module deaktivieren können, ohne dass deren Daten gelöscht werden, damit ich Funktionen gefahrlos testen und wieder einschalten kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Modul mit gespeicherten Daten When ich es deaktiviere und wieder aktiviere Then sind alle Datensätze unverändert vorhanden (Prüfsumme der Modultabellen vorher und nachher identisch).
  - AK2: Given ein deaktiviertes Modul When der Moodle Privacy API Datenexport oder eine Löschanfrage ausgeführt wird Then werden die Daten des Moduls dennoch korrekt exportiert bzw. gelöscht.
  - AK3: Given ich deaktiviere ein Modul When der Bestätigungsdialog erscheint Then nennt er die Anzahl betroffener Datensätze und stellt klar, dass nichts gelöscht wird.
- **Hinweise:** Anforderungen: R-CC-02.

### US-E14-006: Feature-Flags pro Kategorie und Kurs
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Module für einzelne Kategorien oder Kurse abweichend schalten, damit z. B. Gamification nur in der Schulsparte aktiv ist.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Flag ist instanzweit aktiv und in Kategorie A deaktiviert When ein Kurs in A oder einer Unterkategorie aufgerufen wird Then ist das Modul dort nicht verfügbar, in anderen Kategorien schon.
  - AK2: Given ein Kurs mit eigenem Flag-Wert When ich die Steuerkonsole öffne Then zeigt eine Übersicht alle Abweichungen von der Vererbung mit Kontext und Link.
  - AK3: Given ein Kurs wird in eine andere Kategorie verschoben When er danach aufgerufen wird Then gilt die Vererbung der neuen Kategorie, eigene Kurswerte bleiben erhalten.
  - AK4: Given eine Instanz mit 10.000 Kursen When ein Flag aufgelöst wird Then dauert die Prüfung je Seitenaufruf höchstens 2 ms (Cache).
- **Hinweise:** Anforderungen: R-CC-02, R-PROD-07.

### US-E14-007: Presets als JSON exportieren und importieren
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Flags, Einstellungen, Tokens und Builder-Seiten als Preset im JSON-Format exportieren und importieren, damit ich eine bewährte Konfiguration auf andere Instanzen übertrage.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine konfigurierte Instanz When ich ein Preset exportiere Then enthält die JSON-Datei Schema-Version, Quellversion, Flags, Einstellungen, Tokens und Builder-Seiten, aber keine Passwörter, Tokens von Webservices oder personenbezogenen Daten (automatisierte Prüfung gegen Sperrliste).
  - AK2: Given eine Preset-Datei When ich sie auf einer leeren Instanz importiere Then ist der Konfigurationsstand identisch zur Quelle (Vergleich der exportierten Presets beider Instanzen ohne Differenz).
  - AK3: Given ein Preset aus Moodle 5.0 When es in Moodle 5.3 importiert wird Then wird es ohne Fehler übernommen; nicht vorhandene Einstellungen werden als übersprungen gemeldet.
- **Hinweise:** Ergänzt das Moodle-Werkzeug Admin-Presets, ersetzt es nicht. Datenportabilität E20. Tokens werden in einem gemeinsamen, versionierten JSON-Schema exportiert. US-E20-004 nutzt dasselbe Token-Format wie US-E14-007; das DTCG-Format ergänzt US-E12-002 in R2. Anforderungen: R-OS-04.

### US-E14-008: Presets per CLI ausrollen
- **Persona:** P08
- **Story:** Als Plattformbetreiber möchte ich Presets per Kommandozeile auf viele Instanzen ausrollen, damit Konfigurationen ohne manuelle Klicks und ohne Drift verteilt werden.
- **Priorität:** Should | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein CLI-Skript mit den Optionen `--file`, `--dry-run` und `--json` When ich es mit `--dry-run` ausführe Then gibt es alle geplanten Änderungen aus und schreibt nichts in die Datenbank.
  - AK2: Given ein Import per CLI When ein Fehler auftritt Then endet das Skript mit Exit-Code ungleich 0 und die Instanz bleibt auf dem vorherigen Stand (transaktionaler Import).
  - AK3: Given dasselbe Preset wird zweimal angewendet When der zweite Lauf endet Then meldet er 0 Änderungen (idempotent).
- **Hinweise:** Grundlage für Wellen-Updates in E23. Anforderungen: R-FX-03, R-PROD-04.

### US-E14-009: Saubere Deinstallation
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich ein Modul vollständig deinstallieren können, damit keine Tabellen, Einstellungen, Dateien oder Tasks zurückbleiben.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Modul mit Daten When es über die Moodle-Plugin-Verwaltung oder `admin/cli/uninstall_plugins.php` deinstalliert wird Then verbleiben 0 Tabellen, 0 Konfigurationseinträge, 0 Dateien in der File API, 0 geplante Tasks und 0 Capabilities des Moduls (automatisierter Deinstallationstest je Plugin in der CI).
  - AK2: Given ich starte die Deinstallation When der Dialog erscheint Then wird ein Datenexport des Moduls angeboten und die Anzahl zu löschender Datensätze genannt.
  - AK3: Given andere Module hängen vom zu entfernenden Modul ab When ich deinstalliere Then wird der Vorgang mit Liste der Abhängigkeiten blockiert.
- **Hinweise:** Anforderungen: R-CC-03, R-DOD-04.

### US-E14-010: Abhängigkeiten zwischen Feature-Flags
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich beim Schalten eines Flags sehen, welche anderen Module betroffen sind, damit ich keine Funktionen unbeabsichtigt außer Betrieb setze.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Modul B setzt Modul A voraus When ich A deaktiviere Then listet ein Dialog B als betroffen und bietet „beide deaktivieren“ oder „abbrechen“.
  - AK2: Given ein Preset mit widersprüchlichen Flags When es importiert wird Then wird der Import vor dem Schreiben mit Benennung des Konflikts abgelehnt.
- **Hinweise:** Anforderungen: R-PROD-07, R-CC-02.

### US-E14-011: Änderungen aus Preset-Import und CLI im Konfigurationsprotokoll
- **Persona:** P09
- **Story:** Als Auditorin möchte ich, dass auch Änderungen durch Preset-Import und CLI im Änderungsprotokoll aus US-E25-003 mit Prozesskennung erscheinen und als CSV exportierbar sind, damit automatisierte Konfigurationsänderungen prüffähig sind.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Änderung per Preset-Import oder CLI When das Protokoll aus US-E25-003 geöffnet wird Then zeigt es Zeitpunkt, auslösenden Prozess, Kontext, alten und neuen Wert.
  - AK2: Given das Protokoll When ich nach Zeitraum und Modul filtere und exportiere Then erhalte ich eine CSV-Datei mit allen gefilterten Einträgen ohne IT-Hilfe.
- **Hinweise:** Basis ist US-E25-003 (R1.5). Liefert Nachweise für E25 (Audit). Anforderungen: R-FX-03, R-SEC-01.

### US-E14-012: Preset-Vergleich vor dem Import
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich vor dem Import eines Presets die Unterschiede zur aktuellen Konfiguration sehen und einzelne Bereiche abwählen, damit ich nur gewünschte Änderungen übernehme.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** tool_ltqpresets
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Preset-Datei When ich sie hochlade Then sehe ich eine nach Bereichen gegliederte Differenzliste mit Anzahl der Änderungen je Bereich.
  - AK2: Given ich wähle den Bereich „Builder-Seiten“ ab When ich importiere Then bleiben alle Builder-Seiten unverändert.
- **Hinweise:** Anforderungen: R-FX-03.

### US-E14-013: Standardwerte anzeigen und zurücksetzen
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich geänderte Einstellungen auf einen Blick erkennen und gruppenweise auf den Standard oder das Preset zurücksetzen, damit ich Fehlkonfigurationen schnell behebe.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given geänderte Einstellungen When ich den Filter „nur geändert“ aktiviere Then sehe ich ausschließlich vom Standard abweichende Werte mit Angabe des Standards.
  - AK2: Given ich setze eine Gruppe zurück When ich bestätige Then werden nur die Werte dieser Gruppe zurückgesetzt und die Änderung im Protokoll (US-E25-003) vermerkt.
- **Hinweise:** Anforderungen: R-UX-01, R-FX-03.

### US-E14-014: Drittplugins zur Laufzeit aus dem Plugin-Verzeichnis installieren
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich beliebige Plugins aus dem Moodle-Plugin-Verzeichnis direkt in der Steuerkonsole installieren, damit ich jede Zusatzfunktion selbst ergänzen kann.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Story ist verworfen When das Backlog geprüft wird Then ist sie mit Begründung dokumentiert und wird nicht umgesetzt.
  - AK2: Given eine SaaS-Instanz When ein Admin die Plugin-Installation über die Oberfläche aufruft Then ist sie deaktiviert (`$CFG->disableupdateautodeploy`) und verweist auf den Kuratierungsprozess.
- **Hinweise:** Begründung: nicht kuratierte Plugins gefährden Sicherheit (E19), Wellen-Updates ohne Drift (E23) und Lizenz-Compliance (E29). Erweiterungen erfolgen über die kuratierte Suite aus Phase 2.

### US-E14-015: Kontextuelle Hilfe in Steuerkonsole, Builder und Editor
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich auf jeder Konfigurations- und Gestaltungsseite eine Hilfe zur aktuellen Aufgabe öffnen, damit ich ohne Suche in externer Doku weiterarbeiten kann.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Seite der Steuerkonsole, des Setup-Assistenten, des Builders oder des Kurseditors When ich das Hilfesymbol aktiviere Then öffnet sich ein Hilfebereich mit Erklärung zur aktuellen Seite und einem Link zur passenden Doku-Seite der installierten Version, ohne die Seite zu verlassen.
  - AK2: Given der Hilfebereich When ich ihn per Tastatur öffne und mit Escape schließe Then kehrt der Fokus auf das auslösende Element zurück und der Inhalt ist für Screenreader angekündigt.
  - AK3: Given eine Instanz ohne Internetzugang When die Hilfe geöffnet wird Then werden alle Hilfetexte lokal ausgeliefert (0 externe Requests).
  - AK4: Given angepasste Terminologie (US-E15-006) When die Hilfe angezeigt wird Then verwendet sie die angepassten Begriffe.
- **Hinweise:** Ergänzt Setup-Assistent (US-E14-001) und Einstellungssuche (US-E14-002); die Einführungstour für Lernende (US-E01-005) ersetzt sie nicht. Anforderungen: R-UX-02.

## E15: White-Label und Mehrsprachigkeit

Epic-Ziel: Kunden und Partner betreiben die Plattform vollständig unter eigener Marke mit eigener Domain, eigenen Texten und E-Mails. Die Oberfläche ist mehrsprachig, einschließlich rechts-nach-links-Sprachen.

### US-E15-001: Logo, Favicon und Markenfarben
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Logo, Favicon und Markenfarben hochladen bzw. festlegen, damit die Plattform sofort im Erscheinungsbild meiner Organisation erscheint.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Logo als SVG oder PNG und eine Primärfarbe When ich speichere Then werden Kopfzeile, Login, E-Mails und Favicon in höchstens 3 Klicks aktualisiert und abgeleitete Farbstufen automatisch erzeugt.
  - AK2: Given eine Primärfarbe, die auf Weiß oder dem Dark-Hintergrund unter 4.5:1 liegt When ich sie wähle Then erzeugt das System eine konforme Variante für Text und Bedienelemente und zeigt beide Werte an.
  - AK3: Given ein hochgeladenes SVG When es gespeichert wird Then werden Skripte und externe Referenzen entfernt (Sicherheitsprüfung).
  - AK4: Given das Logo When es gerendert wird Then hat es einen konfigurierbaren Alternativtext, der Pflichtfeld ist.
- **Hinweise:** Anforderungen: R-FX-01, R-PROD-04.

### US-E15-002: Schriften lokal einbinden
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Hausschriften als Datei hochladen oder aus einer kuratierten Liste wählen, die lokal ausgeliefert werden, damit keine Daten an externe Schriftdienste fließen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine beliebige Seite When das Netzwerkprotokoll geprüft wird Then werden 0 Anfragen an Hosts außerhalb der Instanzdomain für Schriften gestellt.
  - AK2: Given eine hochgeladene WOFF2-Datei When ich sie als Überschriften- oder Fließtextschrift zuweise Then wird sie über Tokens angewendet und das Budget aus US-E12-009/AK4 geprüft, Überschreitungen werden vor dem Speichern gemeldet.
  - AK3: Given die kuratierte Schriftliste When sie angezeigt wird Then ist für jede Schrift die Lizenz (z. B. SIL OFL) angegeben.
- **Hinweise:** Lizenznachweise für SBOM und REUSE (E29). Anforderungen: R-DS-02, R-DES-02, R-FX-01.

### US-E15-003: Eigene Domain mit TLS
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich für jede Kundeninstanz eine eigene Domain hinterlegen, damit Nutzende die Plattform unter der Marke des Kunden erreichen.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), SaaS: ltq-operator
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Domain mit korrektem CNAME-Eintrag When ich sie im Kundenportal eintrage Then ist sie nach erfolgreicher DNS-Prüfung innerhalb von 15 Minuten mit gültigem TLS-Zertifikat (ACME) erreichbar.
  - AK2: Given die neue Domain ist aktiv When die alte Plattform-Subdomain aufgerufen wird Then leitet sie per HTTP 301 auf die neue Domain um und `$CFG->wwwroot` ist angepasst.
  - AK3: Given ein fehlerhafter DNS-Eintrag When die Prüfung läuft Then erhalte ich eine Fehlermeldung mit erwartetem und gefundenem Eintrag.
- **Hinweise:** Verworfen: doppelt zu US-E21-005 (Instanz-Admin, MVP), Partnerfunktionen sind erst ab R2 vorgesehen, ersetzt durch US-E21-005. Eigene Domains für Kundeninstanzen von Partnern werden über US-E24-003 (R2) umgesetzt.

### US-E15-004: Login-Seite branden
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Hintergrundbild, Begrüßungstext und Hinweise der Login-Seite festlegen, damit der erste Eindruck zur Marke passt.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Hintergrundbild When es hochgeladen wird Then wird es in WebP und Größenstufen für 3 Breakpoints ausgeliefert und die Login-Seite erreicht Lighthouse Performance ≥ 95.
  - AK2: Given Text auf einem Hintergrundbild When gerendert wird Then liegt der Kontrast durch automatische Abdunklung bzw. Fläche bei mindestens 4.5:1 (axe-core, 0 Verstöße).
  - AK3: Given die Login-Seite When sie aufgerufen wird Then nennt sie weder „Moodle“ noch den Anbieter, sofern nicht konfiguriert.
- **Hinweise:** Erweiterte Gestaltung per Builder in US-E13-006. Anforderungen: R-FX-01.

### US-E15-005: Gebrandete E-Mail-Templates
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich, dass System-E-Mails Logo, Farben, Absendername und Fußzeile meiner Organisation tragen, damit Nachrichten als vertrauenswürdig erkannt werden.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqterms, theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die E-Mail-Vorlage When Kernnachrichten (Passwort zurücksetzen, Kurseinschreibung, Forumsbenachrichtigung, Abgabebestätigung) versendet werden Then nutzen sie Logo, Primärfarbe und Fußzeile aus dem Branding.
  - AK2: Given jede gebrandete E-Mail When sie geprüft wird Then enthält sie einen gleichwertigen Text-Teil und das HTML erfüllt Kontrast 4.5:1 sowie semantische Überschriften.
  - AK3: Given ein Testversand When ich ihn auslöse Then erhalte ich die E-Mail in höchstens 2 Klicks an meine Adresse.
- **Hinweise:** Anforderungen: R-FX-01.

### US-E15-006: Terminologie und Texte anpassen
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Begriffe wie „Kurs“ in „Schulung“ oder „Teilnehmende“ in „Mitarbeitende“ zentral ändern, damit die Oberfläche die Sprache meiner Organisation spricht.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqterms
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Terminologie-Satz (z. B. „Corporate“) When ich ihn aktiviere Then werden die betroffenen Sprachstrings über die Moodle-Sprachanpassung überschrieben, ohne Sprachpaketdateien zu verändern.
  - AK2: Given eine Moodle-Aktualisierung mit neuen Sprachstrings When sie eingespielt wird Then bleiben die Anpassungen erhalten und neu hinzugekommene betroffene Strings werden in einer Liste gemeldet.
  - AK3: Given mindestens Deutsch und Englisch When ein Terminologie-Satz aktiv ist Then ist er für beide Sprachen gepflegt.
- **Hinweise:** Anforderungen: R-FX-01.

### US-E15-007: Partner-Branding ohne Anbieterkennung
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich meine Marke als Anbieter der Plattform zeigen und alle Learnteq-Hinweise ausblenden, damit ich das Produkt unter eigenem Namen verkaufe.
- **Priorität:** Should | **Release:** R2 | **Komponente:** SaaS
- **Modul:** SaaS: Portal (intern), tool_ltqpresets, theme_ltq, local_ltqterms
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Partner-Mandant When eine Kundeninstanz provisioniert wird Then erben Instanz, Statusseite, Kundenportal und Support-E-Mails das Partner-Branding.
  - AK2: Given eine Kundeninstanz eines Partners When alle Oberflächen und E-Mails nach „Learnteq“ durchsucht werden Then gibt es 0 Treffer außer in Lizenz- und Impressumsangaben, die rechtlich erforderlich sind.
- **Hinweise:** Abhängig von E24 (Partner und Reseller). GPL-Hinweise bleiben erhalten, siehe US-E15-012. Anforderungen: R-PROD-02, R-FX-01.

### US-E15-008: Mehrsprachige Oberfläche und Inhalte
- **Persona:** P01
- **Story:** Als Lernende möchte ich die Plattform in meiner Sprache nutzen und mehrsprachige Inhalte in meiner Sprache sehen, damit ich Inhalte ohne Sprachbarriere verstehe.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** filter_multilang2, tiny_multilang2
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Instanz im MVP When die Sprachauswahl geöffnet wird Then stehen mindestens Deutsch, Englisch, Französisch, Italienisch, Spanisch, Polnisch, Türkisch und Ukrainisch zur Verfügung, und alle Strings der eigenen Plugins sind auf Deutsch und Englisch zu 100 % übersetzt (CI-Prüfung).
  - AK2: Given ein Builder-Block mit Inhalten in zwei Sprachen When eine Nutzerin mit Sprache Englisch die Seite öffnet Then sieht sie die englische Fassung, bei fehlender Übersetzung die Standardsprache mit `lang`-Attribut.
  - AK3: Given die Sprachumschaltung When sie per Tastatur bedient wird Then wechselt die Sprache und das `lang`-Attribut des Dokuments ändert sich entsprechend.
- **Hinweise:** Anforderungen: R-FX-02.

### US-E15-009: Rechts-nach-links-Sprachen
- **Persona:** P01
- **Story:** Als Lernende mit Arabisch oder Hebräisch als Sprache möchte ich eine vollständig gespiegelte Oberfläche, damit ich die Plattform natürlich lesen kann.
- **Priorität:** Should | **Release:** R3 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Sprache Arabisch When die 20 Referenzseiten [R] gemäß docs/qa/referenzseiten.md, der Builder und die Starter-Sites gerendert werden Then sind Layout, Navigation und Richtungsicons gespiegelt und Behat-Tests der Kernaufgaben sind grün.
  - AK2: Given gemischte Inhalte (Arabisch mit lateinischen Kurscodes) When sie angezeigt werden Then ist die Textrichtung über `dir="auto"` bzw. Isolierung korrekt und Zahlen bleiben lesbar.
- **Hinweise:** Setzt US-E12-005 voraus. Anforderungen: R-FX-02.

### US-E15-010: Sprache beim ersten Besuch aus dem Browser übernehmen
- **Persona:** P01
- **Story:** Als Lernende möchte ich beim ersten Besuch automatisch die Sprache meines Browsers sehen, sofern verfügbar, damit ich nicht zuerst die Sprache suchen muss.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Theme
- **Modul:** Theme: Sprachen (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Gast mit `Accept-Language: fr` und installierter französischer Sprache When er die Startseite öffnet Then wird sie auf Französisch angezeigt.
  - AK2: Given eine angemeldete Person mit gespeicherter Profilsprache When sie die Plattform öffnet Then hat die Profilsprache Vorrang vor der Browsersprache.
- **Hinweise:** Anforderungen: R-FX-02.

### US-E15-011: Unterbranding je Kategorie
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich für eine Kategorie wie eine Tochtergesellschaft oder Fakultät ein eigenes Logo und eine Akzentfarbe festlegen, damit Bereiche erkennbar sind und die Dachmarke erhalten bleibt.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Kategorie mit Unterbranding When ein Kurs dieser Kategorie aufgerufen wird Then werden Kategorie-Logo und Akzentfarbe angezeigt, alle übrigen Tokens stammen aus der Instanz.
  - AK2: Given eine Akzentfarbe unter 4.5:1 When sie gespeichert werden soll Then wird sie wie in US-E15-001/AK2 korrigiert.
- **Hinweise:** Anforderungen: R-FX-01.

### US-E15-012: Entfernen von Lizenz- und Urheberhinweisen
- **Persona:** P07
- **Story:** Als Partner-Admin möchte ich sämtliche Lizenz- und Urheberhinweise der zugrunde liegenden Software aus Oberfläche und Quelltext entfernen, damit die Herkunft nicht erkennbar ist.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Theme
- **Modul:** theme_ltq
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Story ist verworfen When das Backlog geprüft wird Then ist sie mit Begründung dokumentiert und wird nicht umgesetzt.
  - AK2: Given eine Instanz mit vollständigem White-Label When der Quelltext und die Lizenzseite geprüft werden Then sind GPL-Lizenztexte und Urheberhinweise vollständig vorhanden.
- **Hinweise:** Begründung: Entfernen von Urheber- und Lizenzhinweisen verletzt die GPLv3 und gefährdet das Open-Source-Geschäftsmodell (E29). Sichtbares Branding der Oberfläche bleibt über US-E15-001 und US-E15-007 frei gestaltbar.

### US-E15-013: Markenrechtskonforme Produkt-, Paket- und Instanznamen
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich bei der Namensvergabe vor Markenverletzungen geschützt werden, damit weder mein Unternehmen noch Learnteq gegen die Markenrichtlinie von Moodle verstößt.
- **Priorität:** Must | **Release:** MVP | **Komponente:** SaaS
- **Modul:** ltq-ci, SaaS: Portal (intern)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given Produktname, Paketnamen, Sprachpakete, Portaltexte und Standard-Subdomains When die Release-Prüfung läuft Then enthalten sie das Wort „Moodle“ nur in freigegebenen beschreibenden Formulierungen (z. B. „basiert auf Moodle“, Kompatibilitätsangaben), und jeder andere Treffer blockiert das Release.
  - AK2: Given ein Kunde legt einen Marken- oder Instanznamen oder eine Subdomain an When der Name „moodle“ in beliebiger Schreibweise enthält Then wird die Eingabe mit einem Hinweis auf die Markenrichtlinie abgelehnt.
  - AK3: Given Oberflächen, Doku und Marketingseiten When die Marke Moodle genannt wird Then geschieht dies ohne Moodle-Logo und ohne den Anschein einer Partnerschaft oder Zertifizierung, und die Liste der freigegebenen Formulierungen ist vom Auftraggeber rechtlich geprüft.
  - AK4: entfällt im MVP; die Namensprüfung für Partnermarken, Pakete und Partnerinstanzen wird ab R2 in US-E24-003/AK4 und US-E24-006/AK3 geprüft.
- **Hinweise:** Gilt auch für das App-Branding (US-E04-003) und die Starter-Sites. AK4 verweist auf die R2-Prüfung in E24. Anforderungen: R-PROD-10, R-PROD-02.

## E17: Integrationen und offene Standards

Epic-Ziel: Die Plattform tauscht Inhalte, Ergebnisse und Nutzerdaten über offene Standards mit Drittsystemen aus und bindet souveräne Kollaborationswerkzeuge an. Jede Integration ist per Feature-Flag schaltbar und dokumentiert.

### US-E17-001: LTI 1.3 als Tool und Plattform
- **Persona:** P10
- **Story:** Als Integrator möchte ich externe Werkzeuge per LTI 1.3 Advantage einbinden und Kurse als LTI-Tool bereitstellen, damit Lernangebote systemübergreifend genutzt werden.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: mod_lti (Konfiguration), Kern: enrol_lti (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein LTI-1.3-Tool mit Dynamic Registration When ich die Registrierungs-URL eintrage Then ist das Tool in höchstens 3 Klicks registriert und im Kurs als Aktivität wählbar.
  - AK2: Given ein eingebundenes Tool mit Assignment and Grade Services When eine Bewertung zurückgemeldet wird Then erscheint sie im Moodle-Bewertungsbuch innerhalb von 60 s.
  - AK3: Given Moodle 5.0 und 5.3 When der IMS-Referenztest für LTI 1.3 Core, Deep Linking, AGS und NRPS läuft Then besteht er auf beiden Versionen.
  - AK4: Given ein LTI-1.3-Launch oder eine AGS-Score-Meldung mit ungültiger JWT-Signatur, abgelaufenem Token, falscher Audience oder von einer nicht registrierten Client-ID When sie bei der Plattform eingeht Then wird sie abgelehnt, im Bewertungsbuch wird kein Eintrag geändert, und es wird ein Ereignis mit Tool-ID und Ablehnungsgrund geloggt.
- **Hinweise:** Nutzt die Moodle-Kernkomponenten `mod_lti` und `enrol_lti`; Ergänzung nur in Konfigurationsführung. Anforderungen: R-OS-03, R-SEC-01.

### US-E17-002: SCORM-Pakete abspielen und auswerten
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich SCORM-1.2- und SCORM-2004-Pakete hochladen und Ergebnisse auswerten, damit bestehende Autorentool-Inhalte weiter nutzbar sind.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: mod_scorm (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein Referenzsatz von 10 SCORM-Paketen aus verbreiteten Autorentools When sie hochgeladen und durchlaufen werden Then werden Abschluss, Bestehensstatus und Punktzahl bei allen 10 korrekt gespeichert.
  - AK2: Given ein SCORM-Paket When es im Theme angezeigt wird Then läuft es in der Fokusansicht (US-E12-006) mit Vollbildoption und Rückkehr zur Kursseite mit 1 Klick.
  - AK3: Given eine fehlerhafte Paketdatei When sie hochgeladen wird Then nennt die Meldung die fehlende oder fehlerhafte Datei (z. B. imsmanifest.xml fehlt) und das erwartete SCORM-Format (SCORM 1.2 oder SCORM 2004), ohne Stacktrace, und das Paket wird nicht gespeichert.
- **Hinweise:** Anforderungen: R-OS-03.

### US-E17-003: H5P-Inhalte erstellen und nutzen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich interaktive H5P-Inhalte direkt in der Plattform erstellen und in Kursen und Builder-Seiten einbetten, damit Lernende aktiv lernen.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: mod_h5pactivity (Konfiguration), Kern: core_contentbank (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Inhaltsbank When ich einen H5P-Inhalt aus den kuratierten Inhaltstypen erstelle Then kann ich ihn in Kurs und Builder-Block einbetten.
  - AK2: Given ein H5P-Inhalt mit Bewertung When ein Lernender ihn abschließt Then wird das Ergebnis im Bewertungsbuch gespeichert.
  - AK3: Given die kuratierte Liste der H5P-Inhaltstypen When axe-core auf Referenzinhalten läuft Then sind nur Inhaltstypen ohne Verstöße der Stufen serious und critical standardmäßig freigeschaltet.
- **Hinweise:** Anforderungen: R-OS-03.

### US-E17-004: LRS-Anbindung im Admin konfigurieren und überwachen
- **Persona:** P04
- **Story:** Als Bildungsmanagerin möchte ich ein externes Learning Record Store ohne IT-Hilfe verbinden und den Übertragungsstatus sehen, damit ich Lernen systemübergreifend auswerten kann.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqxapi, logstore_xapi
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given LRS-URL und Zugangsdaten When ich die Verbindung teste Then erhalte ich innerhalb von 10 Sekunden eine Erfolgsmeldung oder eine Fehlermeldung mit Fehlerursache (nicht erreichbar, Authentifizierung fehlgeschlagen, ungültige URL).
  - AK2: Given gepufferte Statements When ich die Integrationsübersicht öffne Then sehe ich die Anzahl offener Statements und den Zeitpunkt der letzten erfolgreichen Übertragung.
  - AK3: Given ein neu konfiguriertes LRS When Statements gesendet werden Then enthalten sie standardmäßig keine Namen oder E-Mail-Adressen, nur eine mandantenspezifische Pseudonym-Kennung; Klarnamen werden nur nach ausdrücklicher Aktivierung durch die Admin übertragen (Audit-Log), und bei nicht erreichbarem LRS werden Statements bis zu 7 Tage gepuffert und nachgeliefert (gemäß US-E28-007).
- **Hinweise:** Übertragung, Pseudonymisierung und Pufferung über die xAPI-Brücke aus US-E28-007. Integrationsübersicht US-E17-012. Datenschutzprüfung E19; Auswertung E10. Anforderungen: R-OS-03, R-DS-01.

### US-E17-005: cmi5-Inhalte
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich cmi5-Pakete als Aktivität einbinden, damit moderne, standardkonforme Inhalte mit Ergebnisübermittlung laufen.
- **Priorität:** Could | **Release:** R3 | **Komponente:** Plugin
- **Modul:** Integrationen: cmi5 (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given ein cmi5-Paket aus der offiziellen Testsuite When es hochgeladen und durchlaufen wird Then werden Abschluss und Bestehen ins Bewertungsbuch übernommen.
  - AK2: Given die Integration ist per Flag deaktiviert When bestehende cmi5-Aktivitäten aufgerufen werden Then erscheint ein Hinweis statt eines Fehlers und Daten bleiben erhalten.
- **Hinweise:** Setzt US-E28-007 voraus. Anforderungen: R-OS-03.

### US-E17-006: QTI-Import und -Export für Fragen
- **Persona:** P03
- **Story:** Als Kursautorin möchte ich Fragensammlungen im QTI-Format importieren und exportieren, damit ich Prüfungsfragen mit anderen Systemen austausche.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** qformat_ltqqti
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine QTI-2.1- oder QTI-3.0-Datei mit Single Choice, Multiple Choice, Lückentext und Zuordnung When ich sie importiere Then werden alle Fragen dieser Typen mit Punkten und Feedback in die Fragensammlung übernommen.
  - AK2: Given nicht unterstützte Fragetypen When importiert wird Then werden sie mit Anzahl und Typ gemeldet, der Rest wird importiert.
  - AK3: Given ein Export und Re-Import When die Fragen verglichen werden Then sind Fragetext, Antworten und Punkte identisch.
- **Hinweise:** Anforderungen: R-OS-03.

### US-E17-007: OneRoster für Schulen
- **Persona:** P06
- **Story:** Als Instanz-Admin einer Schule möchte ich Klassen, Lehrkräfte und Schülerinnen per OneRoster 1.2 synchronisieren, damit Kurse und Einschreibungen nicht manuell gepflegt werden.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** enrol_oneroster
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine OneRoster-1.2-REST-Quelle When die Synchronisation läuft Then werden Nutzer, Klassen als Kurse und Einschreibungen angelegt bzw. aktualisiert, und ein Bericht nennt Anzahl angelegter, geänderter und fehlerhafter Datensätze.
  - AK2: Given eine Person wird in der Quelle entfernt When synchronisiert wird Then wird sie gemäß konfigurierter Regel suspendiert, nicht gelöscht.
- **Hinweise:** Starter-Site Schule (US-E12-007); Einschreibung E16. Anforderungen: R-OS-03.

### US-E17-008: BigBlueButton-Anbindung in der Integrationsübersicht nachweisen
- **Persona:** P02
- **Story:** Als Lehrender möchte ich nachweisbar sicher sein, dass meine BigBlueButton-Sitzungen auf einem in DE/EU gehosteten Server laufen, damit synchrone Lehre ohne externe US-Dienste möglich ist.
- **Priorität:** Must | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqconsole, Kern: mod_bigbluebuttonbn (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die SaaS-Instanz When eine Sitzung startet Then läuft sie auf einem in DE/EU gehosteten Server, nachweisbar in der Integrationsübersicht (US-E17-012).
  - AK2: Given der konfigurierte BigBlueButton-Server ist nicht erreichbar oder sein Standort liegt außerhalb DE/EU When die Statusprüfung aus US-E17-012 läuft Then zeigt die Übersicht den Status Fehler mit Serverstandort, und Instanz-Admins erhalten eine Benachrichtigung.
- **Hinweise:** Anlegen, Beitritt in 1 Klick und Aufzeichnung in US-E09-001, Server in US-E09-002. Nutzt `mod_bigbluebuttonbn` aus dem Kern. Die früheren AK zu Beitritt (höchstens 3 Klicks) und Aufzeichnungsrechten entfallen zugunsten von US-E09-001. Anforderungen: R-UX-01.

### US-E17-009: Nextcloud und Collabora anbinden
- **Persona:** P02
- **Story:** Als Lehrender möchte ich Dateien aus Nextcloud einbinden und Dokumente mit Collabora gemeinsam bearbeiten lassen, damit Zusammenarbeit in souveräner Infrastruktur stattfindet.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** Integrationen: Nextcloud/Collabora (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine per OAuth 2 verbundene Nextcloud When ich in der Dateiauswahl „Nextcloud“ wähle Then kann ich Dateien als Kopie oder als Verknüpfung einfügen.
  - AK2: Given eine Collabora-Aktivität When zwei Lernende dasselbe Dokument öffnen Then bearbeiten sie es gleichzeitig und Änderungen erscheinen beim jeweils anderen in höchstens 2 s.
  - AK3: Given die Integration ist per Flag deaktiviert When ein Kurs mit Nextcloud-Verknüpfungen aufgerufen wird Then erscheinen keine Fehler und bereits kopierte Dateien bleiben verfügbar.
- **Hinweise:** Anforderungen: R-OS-02.

### US-E17-010: Microsoft Teams und Zoom optional anbinden
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich bei Bedarf Teams- oder Zoom-Meetings aus Kursen planen können, damit Organisationen mit bestehender Lizenz diese weiter nutzen.
- **Priorität:** Could | **Release:** R2 | **Komponente:** Plugin
- **Modul:** Integrationen: Videokonferenz extern (Zuordnung offen)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine neue Instanz When ich die Steuerkonsole öffne Then sind Teams- und Zoom-Integration standardmäßig deaktiviert.
  - AK2: Given ich aktiviere die Integration When der Aktivierungsdialog erscheint Then weist er auf die Datenübermittlung an einen Anbieter außerhalb der souveränen Cloud hin und verlangt eine ausdrückliche Bestätigung, die protokolliert wird.
  - AK3: Given eine aktive Integration When ich ein Meeting im Kurs anlege Then erscheint der Termin im Moodle-Kalender und der Beitrittslink ist mit 1 Klick erreichbar.
- **Hinweise:** Anforderungen: R-DS-03.

### US-E17-011: Dokumentierte Web Services
- **Persona:** P10
- **Story:** Als Integrator möchte ich alle Funktionen der Plugin-Suite über dokumentierte, versionierte Web Services nutzen, damit ich Drittsysteme anbinden und automatisieren kann.
- **Priorität:** Must | **Release:** MVP | **Komponente:** Plugin
- **Modul:** tool_ltqapidocs
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given jedes Plugin der Suite When die CI läuft Then hat jede externe Funktion Parameter- und Rückgabebeschreibungen, und eine OpenAPI-Beschreibung wird automatisch erzeugt (0 undokumentierte Funktionen).
  - AK2: Given ein Token mit eingeschränktem Dienst When eine Funktion außerhalb des Dienstes aufgerufen wird Then wird der Aufruf mit Fehlercode abgelehnt und protokolliert.
  - AK3: Given eine geänderte Funktionssignatur When ein Release erstellt wird Then bleibt die Vorgängerversion mindestens ein LTS-Zyklus erreichbar und ist als veraltet markiert.
  - AK4: Given ein Modul ist per Flag deaktiviert When seine Web-Service-Funktion aufgerufen wird Then antwortet sie mit einer definierten Fehlermeldung „Modul deaktiviert“ statt eines Serverfehlers.
- **Hinweise:** Anforderungen: R-KI-10, R-OS-04.

### US-E17-012: Integrationsübersicht mit Statusprüfung
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich alle Integrationen in einer Übersicht mit Verbindungsstatus und Testfunktion sehen, damit ich Störungen erkenne, bevor Nutzende sie melden.
- **Priorität:** Should | **Release:** R1.5 | **Komponente:** Plugin
- **Modul:** local_ltqconsole
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given konfigurierte Integrationen When ich die Übersicht öffne Then zeigt sie je Integration Status (verbunden, Fehler, deaktiviert), Zeitpunkt der letzten erfolgreichen Verbindung und Serverstandort, Status nicht nur farblich.
  - AK2: Given ich löse „Verbindung testen“ aus When die Gegenstelle nicht antwortet Then erhalte ich innerhalb von 10 s eine Fehlermeldung mit Ursache und Handlungsempfehlung.
  - AK3: Given eine Integration fällt länger als 15 Minuten aus When der geplante Task prüft Then erhalten Instanz-Admins eine Benachrichtigung.
- **Hinweise:** Statusdaten fließen in das Monitoring aus E23. Anforderungen: R-PROD-04.

### US-E17-013: Vorkonfigurierte Anbindung von US-Cloud-Speicherdiensten
- **Persona:** P06
- **Story:** Als Instanz-Admin möchte ich Google Drive, Dropbox und OneDrive standardmäßig als Dateiquellen aktiviert vorfinden, damit Nutzende ihre gewohnten Speicher sofort verwenden.
- **Priorität:** Won't | **Release:** n/a | **Komponente:** Plugin
- **Modul:** tool_ltqpresets, Kern: repository_googledocs (Konfiguration), Kern: repository_dropbox (Konfiguration), Kern: repository_onedrive (Konfiguration)
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given die Story ist verworfen When das Backlog geprüft wird Then ist sie mit Begründung dokumentiert und wird nicht umgesetzt.
  - AK2: Given eine neue Instanz When die Repository-Einstellungen geprüft werden Then sind Repositories von Anbietern außerhalb DE/EU deaktiviert.
- **Hinweise:** Begründung: Voreinstellung widerspricht DSGVO by design und der Positionierung als souveräne Cloud. Kunden können die Moodle-Kern-Repositories bewusst selbst aktivieren; Standard ist Nextcloud (US-E17-009).

### US-E17-014: Optionale Konnektoren zu Learnteq-Vorhaben ohne Abhängigkeit
- **Persona:** P10
- **Story:** Als Integrator möchte ich die Plattform optional mit Learnteq Page Builder, Management Console, App und Portal verbinden, ohne dass die Plattform von diesen Diensten abhängt, damit Kunden die Vorhaben nutzen können, aber nicht müssen.
- **Priorität:** Should | **Release:** R2 | **Komponente:** Plugin
- **Modul:** local_ltqconnect
- **Herkunft:** abgeleitet
- **Akzeptanzkriterien:**
  - AK1: Given eine Instanz ohne installierte Learnteq-Konnektoren When die vollständige Testsuite über die Versionsmatrix läuft Then ist sie grün und eine statische Prüfung findet in Theme und Plugin-Suite 0 Referenzen auf Klassen, Endpunkte oder Strings der Konnektoren.
  - AK2: Given ein aktivierter Konnektor When der verbundene Learnteq-Dienst nicht erreichbar ist Then bleibt die Instanz voll nutzbar, der Ausfall erscheint in der Integrationsübersicht (US-E17-012) und kein Seitenaufruf verlängert sich um mehr als 100 ms.
  - AK3: Given jeder Konnektor When seine Schnittstelle dokumentiert wird Then nutzt er ausschließlich die dokumentierten Erweiterungspunkte aus E28 und die Web Services aus US-E17-011, sodass Dritte eine gleichwertige Integration ohne Learnteq-Code bauen können.
  - AK4: Given ein Konnektor wird deinstalliert When der Deinstallationstest (US-E29-010) läuft Then bleiben 0 Datenreste und alle übrigen Funktionen arbeiten unverändert.
- **Hinweise:** Je Konnektor ein Feature-Flag (US-E14-004). Die Vorhaben selbst sind nicht Gegenstand dieses Backlogs. Anforderungen: R-PROD-08, R-CC-02, R-OS-04.
