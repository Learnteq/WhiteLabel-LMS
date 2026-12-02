# Änderungen theme_ltq

## 0.1.3 (2026-12-02, Alpha)

Behebung OP-7.T03: Kontrast der Status-, Badge- und Feedbackfarben des Kerns im Dunkelmodus.

### Behoben

- Ursache: Boost und die Plugin-Stylesheets des Kerns schreiben Status- und Ergebnisfarben als feste Werte zur Build-Zeit (`$success` #357a32 und `$danger` #ca3120 in `theme/boost/scss/moodle/modules.scss`, `color: black` und helle Flächen in `mod/assign/styles.css`, `mod/quiz/styles.css` und `grade/report/user/styles.css`, weißer Text von `.badge` und `.text-bg-*`, weiße Hover-Schrift der Subtle-Schaltflächen). Sie folgen weder `data-bs-theme` noch der Token-Brücke; im Dunkelmodus des Themes lagen „Erledigt“ bei 3,5:1 und „Nicht bewertet“ bei 1,1:1.
- Neues Partial `scss/ltq/_status.scss` (alle Zweige, Dunkelmodus): Bedingungen des automatischen Abschlusses (5.2, 5.3) und Abschlussstatus im Kursindex, Abgabe- und Bewertungsstatus sowie Bewertungstabelle von `mod_assign`, bewerteter Versuch in `mod_quiz`, bestanden und nicht bestanden, Nutzerbericht der Bewertungen und Textlinks in Hinweisen (5.3) an Feedback- und Flächen-Tokens gebunden. In beiden Modi: die Hervorhebung im Testbericht (`#page-mod-quiz-report .highlight`, auch hell nur 3,8:1, wie in Boost) und Schaltflächen in Hinweisen.
- Schaltflächen in Hinweisen (QA-TH0.1.3-003): Die Linkregel des Kerns (`.alert-<farbe> a`) übersteuert die Schriftfarbe von `.btn`. Die Linkregel des Themes gilt nur noch für Textlinks (`a:not(.btn)`), Schaltflächen in Hinweisen nutzen wieder ihre eigenen Variablen (dunkel vorher 1,4:1, beim Hover 1,0:1; hell vorher 3,4:1 bzw. 1,6:1 für eine Primärschaltfläche in einem Info- bzw. Warnhinweis, jetzt 4,9:1).
- `_boost.scss`: Badges und `.text-bg-*` in Primär, Erfolg, Gefahr, Warnung und Info mit Solid- und On-Solid-Token (auch die Abschluss-Badges von 5.1; vorher 2,2:1 bis 2,5:1 im Dunkelmodus, Warnung ohne Textklasse 2,4:1 auch hell), Umriss-Schaltflächen Erfolg, Warnung und Info aus Feedback-Tokens, aktuelle Seite im Kursindex aus den Primär-Tokens (verborgene geöffnete Aktivität vorher 1,2:1 hell und 2,0:1 dunkel).
- Abschlussknöpfe im Hover und Fokus (QA-TH0.1.3-001): Die Subtle-Schaltflächen des Kerns („Erledigt“ ist `.btn-subtle-success`, „Als erledigt markieren“ und „Zu erledigen“ sind `.btn-subtle-body`) folgen im Dunkelmodus beim Hover und bei `:focus-visible` den Solid- und On-Solid-Tokens bzw. den neutralen Aktions-Tokens, ebenso Primär, Sekundär, Gefahr, Warnung und Info. Vorher „Erledigt“ 2,2:1 (alle Zweige) und „Als erledigt markieren“ 2,5:1 (5.1, 5.2), jetzt 8,3:1 und 11,4:1.
- `_boost-dark.scss` (5.1, 5.2): Aktivitätskopf mit Abschluss, Daten und Beschreibung, in 5.1 `.activity-header` selbst und in 5.2 `.activity-details` (QA-TH0.1.3-002, 5.1 vorher 1,05:1), verborgene Aktivität auf der Kursseite (feste helle Fläche, Symbol und Badges mit `mix-blend-mode: multiply`, auch beim Hover im Bearbeitungsmodus), Fragenkästen, Testauswertung und feste Spalten in `mod_quiz` aus Tokens; Abschluss-Badges von 5.1 ohne `mix-blend-mode: multiply`, das Text und Fläche auf dunkler Seite fast schwarz machte.
- Die Werte der Tokens bleiben unverändert: Die Paare erreichen 4,5:1 (Text) bzw. 3:1 (Symbole), es fehlte die Bindung der Kern-Selektoren.

### Abwägungen im hellen Modus

- Warnung (QA-TH0.1.3-008): `.text-bg-warning` und `.badge.bg-warning.text-dark` behalten hell die dunklere Schrift des Kerns (8,7:1 und 6,7:1); nur `.badge.bg-warning` ohne Textklasse nimmt hell die On-Solid-Farbe (vorher 2,4:1, jetzt 6,1:1). Im Dunkelmodus gilt für alle drei die On-Solid-Farbe (7,6:1).
- Schaltflächen in Hinweisen zeigen hell wieder ihre eigenen Farben statt der Linkfarbe des Hinweises. Dadurch sinkt der Kontrast einer Umriss-Schaltfläche Gefahr in einem Info-Hinweis von 15,7:1 auf 8,6:1 und einer Sekundärschaltfläche von 16,8:1 auf 16,7:1; beide bleiben über 7:1. Bewusste Abwägung: Die Linkfarbe des Hinweises machte Primärschaltflächen unlesbar (3,4:1 und 1,6:1).

### Tests

- PHPUnit `tests/local/status_contrast_test.php`: Kontrast aller verwendeten Token-Paare im Dunkelmodus (und in beiden Modi für Badges, Umriss-Schaltflächen, Schaltflächen in Hinweisen und Kursindex) aus `_tokens.scss`, darunter Hover der Subtle-Schaltflächen, Aktivitätskopf 5.1 und verborgene Aktivität; Bindung der Kern-Selektoren an diese Tokens; Partial in allen Zweigen; Rücksetzen der Feature Detection in `tearDown()`.
- PHPUnit `tests/local/status_cascade_test.php` (neu, QA-TH0.1.3-004): kompiliert das Theme mit Boost des laufenden Zweigs und den Stylesheets von `mod_assign`, `mod_quiz` und Nutzerbericht und prüft, dass jede Bindung die Kaskade (Wichtigkeit, Spezifität, Reihenfolge) gegen die Regeln des Kerns für dieselbe Eigenschaft gewinnt; die CI-Matrix führt das auf 5.1, 5.2 und 5.3 aus.
- Behat `@javascript @accessibility` `tests/behat/status_colours.feature`: Lernende mit erledigtem Abschluss und eingereichter Aufgabe, axe auf Abschlussbedingungen und Abgabestatus sowie auf den manuellen Abschlussknopf „Erledigt“ im Hover, in Hell und Dunkel.
- `local_ltqtemplates`: Die Szenarien der Startvorlagen-Kurse in `tests/behat/accessibility.feature` laufen zusätzlich in `theme_ltq` hell und dunkel (vorher nur Boost, Vermerk im QA-Bericht `local_ltqtemplates` 0.1.0).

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
