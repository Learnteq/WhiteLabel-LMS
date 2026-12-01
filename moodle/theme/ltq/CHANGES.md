# Änderungen theme_ltq

## 0.1.2 (2026-12-02, Alpha)

Inkrement 4: Login-Slot für den Builder.

### Neu

- Slot `login` wird auf der Login-Seite ausgegeben: Inhalt des Slots um die Kernausgabe herum, die Kernausgabe (Formular, Identitätsanbieter, Meldungen) erscheint unverändert an der Marke `slot_content::CORE_MARKER`; ohne Marke steht der Slot vor der Kernausgabe, ohne Inhalt bleibt die Login-Seite unverändert. Kein weiteres Template-Override.
- Tests für den Login-Slot mit und ohne Marke.

### Behoben

- `.btn-outline-danger` und `blockquote` aus Tokens: Boost 5.1 und 5.2 kompilieren beide Farben statisch, im Dunkelmodus lag der Kontrast unter 4,5:1 (CI von Inkrement 4).

### Behoben nach dem Review

- Der Slot `login` erscheint nur auf der Login-Seite (Seitentyp `login-index`); Registrierung, Passwort vergessen, MFA, Altersprüfung und OAuth 2 mit dem Layout `login` bleiben unverändert (QA-B0.2.0-005).

## 0.1.1 (2026-12-01, Alpha)

Inkrement 3: Slot für den Builder.

### Neu

- Hook `\theme_ltq\hook\slot_content` mit den Slots `frontpage` (wirksam) und `login` (vorbereitet); der Renderer gibt den Slot `frontpage` im Hauptbereich der Startseite vor der Kernausgabe aus, ohne Inhalt bleibt die Kernausgabe unverändert, ein fehlerhafter Rückruf leert nur den Slot.
- Öffentliche Klasse `\theme_ltq\api\palette` für den Lesezugriff auf Farb-Tokens in Hell und Dunkel einschließlich Markenfarbe; `brand::compute()` liefert zusätzlich den Token-Satz.
- Tests für Slot mit und ohne Rückruf, Reihenfolge, Fehlergrenze und Palette.

## 0.1.0 (2026-11-30, Alpha)

Inkrement 2: Grundgerüst des Themes.

### Neu

- Boost-Child `theme_ltq` mit SCSS-Callbacks (pre, main, extra, precompiled), einem Renderer und Einstellungen in Stufen (Grundlagen, Farbmodus, Erweitert), über die Admin-Suche auffindbar.
- Design-Tokens als CSS Custom Properties `--ltq-*` (global, semantisch hell und dunkel, Komponente), generiert mit `cli/build_tokens.php` aus der DTCG-Datei des Design-Systems; Brücke auf Bootstrap (`--bs-*`, Grauskala, Kanalwerte) und ab 5.3 auf das Moodle Design System (`--mds-*`) per Feature Detection.
- Markenfarbe mit Kontrastprüfung beim Speichern: ungültige Werte werden abgelehnt, nicht konforme Farben auf die nächste konforme Stufe korrigiert, Eingabe und Variante werden angezeigt (US-E15-001 AK2).
- Zusätzliches SCSS mit Syntaxprüfung und Staging-Kompilierung; ungültiger Code wird nie live geschaltet, vorkompiliertes CSS als Rückfall (US-E12-015).
- Farbmodus nach US-E12-003: Kern-Farbmodus ab 5.3, eigene Schicht für 5.1 und 5.2; externes Startskript ohne Aufblitzen; Umschalter in Kopfleiste (1 Klick, auch auf der Login-Seite ohne Anmeldung), Benutzermenü und Einstellungsseite „Darstellung“; Kopfleisten-Umschalter abschaltbar; Übernahme der Wahl nach dem Login nur ohne vorhandene Präferenz; einmalige Migration der eigenen Präferenz nach einem Upgrade auf 5.3.
- Kompatibilitätsschicht `\theme_ltq\local\compat` (Kern-Farbmodus, React und Design System, Benutzermenü-Einträge).
- Template-Overrides T01 `theme_boost/navbar`, T03 `theme_boost/footer`, T04 `theme_boost/login`, T11 `core/full_header` und `theme_boost/admin_setting_tabs` (Reiter mit `role="presentation"`, `aria-controls`, `aria-labelledby`) mit Vertragstests gegen die Kern-Templates der Zweige 5.1 bis 5.3.
- Dunkelmodus auf 5.1 und 5.2 deckt alle Flächen ab, die Boost dort fest weiß kompiliert, einschließlich der Login-Seite; Button-Tokens gelten in beiden Modi.
- Schriften Inter Variable und Atkinson Hyperlegible lokal (SIL OFL 1.1) mit Lizenztexten und `thirdpartylibs.xml`.
- RTL ausschließlich über logische Eigenschaften, reduzierte Bewegung, unterstrichene Links im Fließtext.
- SVG-Logos werden von Skripten und externen Verweisen bereinigt; Alternativtext ist Pflicht, sobald ein Logo gesetzt ist.
- Privacy Provider für die Präferenz `theme_ltq_colourmode`.
- Recht `theme/ltq:editexpertscss` für das zusätzliche SCSS.
- PHPUnit- und Behat-Tests, CI-Einträge für Moodle 5.1, 5.2 und 5.3 mit PostgreSQL und MariaDB.

### Korrekturen aus dem QA-Review (Runde 2)

- Zusätzliches SCSS darf keine Farb-Tokens und Farb-Brücken (`--ltq-*`, `--bs-*`, `--mds-*`) setzen (QA-T0.1.0-001).
- Gespeichertes zusätzliches SCSS wird bei jeder Kompilierung erneut geprüft und bei einem Fehler weggelassen; Hinweis über Status-Check und Einstellungsseite (QA-T0.1.0-002).
- Kommentare am Zeilenende in den Partials als `/* */`, damit das vorkompilierte Ersatz-CSS gültig ist (QA-T0.1.0-003).
- Ab 5.3 wird der Kern-Farbmodus nur genutzt, wenn er eingeschaltet ist; sonst läuft die eigene Schicht weiter, mit Hinweis und Status-Check (QA-T0.1.0-004).
- Die Installation ändert die Konfiguration von `theme_boost` nicht mehr; `db/install.php` entfällt (QA-T0.1.0-005).
- Keine YUI-Reset- und Basis-Stylesheets mehr (`$THEME->yuicssmodules = []`, QA-T0.1.0-006).
- Fehlermeldungen der Einstellungen mit `role="alert"`, `aria-describedby` und `aria-invalid` (QA-T0.1.0-007), nur noch einfach maskiert (QA-T0.1.0-012).
- SVG-Bereinigung per Erlaubnisliste (QA-T0.1.0-008).
- Farbmodus-Modul auf jeder Seite, auch bei ausgeblendetem Umschalter (QA-T0.1.0-009).
- Vertragstests: ersetzte Partials beobachtet, alle Templates müssen zum selben Zweig passen (QA-T0.1.0-010).
- Alternativtext des Logos über `format_string()` (QA-T0.1.0-013).
- Kontrastprüfung der Markenfarbe auch im Hochkontrast-Modus wie im Token-Build (QA-T0.1.0-015).
- Kein zweites Startskript, wenn der Kern-Farbmodus sein eigenes einfügt (QA-T0.1.0-016).
- Schriftversionen in `thirdpartylibs.xml`, Kommentar im Footer-Override, Bezeichnung der Option Noto Sans (QA-T0.1.0-017).
