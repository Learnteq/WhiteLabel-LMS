# Screen 01: Login

Stand: 2026-11-30 · Datei: `design/screens/01-login.html` · Mandant im Beispiel: Hochschule Lindenau (`data-ltq-brand="lindenau"`) · Kernseite KS-01 [R]
Kennzeichnung: **[F]** Fakt (im Prototyp gemessen bzw. im Repository belegt), **[A]** Annahme, im Theme-Spike zu prüfen, **[E]** Empfehlung bzw. Entscheidung dieses Dokuments.

## 1 Zweck

Erster Kontakt mit der Plattform. Die Seite soll in einer Sekunde klarmachen: „Ich bin bei meiner Hochschule richtig, und ich melde mich mit meinem Hochschulkonto an.“ SSO ist der Hauptweg, das lokale Konto der zweite. Farbmodus und Sprache sind ohne Anmeldung wählbar.

## 2 Personas

- **P01 Lea, Lernende** (Hauptpersona): mobil und am Laptop, will schnell und ohne zweites Passwort hinein.
- **P06 Sandra, Instanz-Admin**: brandet die Seite (Logo, Farbe, Hintergrund, Hinweistext) und konfiguriert die Identitätsanbieter.

## 3 Stories

| Story | Titel | Release | Umsetzung im Screen |
|---|---|---|---|
| US-E01-001 | Gebrandete, barrierefreie Login-Seite | MVP | Logo, Name und Primärfarbe des Mandanten; Markenfläche als Platzhalter für das Hintergrundbild; AK2 Reihenfolge Benutzername, Passwort, „Passwort vergessen?“, „Anmelden“; AK3 Fehler als Live-Region, per `aria-describedby` am Feld, Fokus auf erstes fehlerhaftes Feld; AK4 kein horizontales Scrollen |
| US-E01-002 | Single Sign-on als Hauptweg | MVP | AK1 SSO oberhalb des lokalen Logins mit Name und Logo des Anbieters; AK4 Fehlertext „nicht erreichbar“ mit Kontakt des Mandanten als Live-Region (Zustand „SSO nicht erreichbar“) |
| US-E01-003 | Passwort zurücksetzen ohne Hürden | MVP | Link „Passwort vergessen?“ direkt unter dem Passwortfeld |
| US-E01-010 | Gastzugang für Schnupperkurse | R2 | Link „Schnupperkurse ohne Konto ansehen“ im Hilfebereich, nur bei aktivem Gastzugang |
| US-E01-011 | Tracking-Dienste Dritter auf Login-Seiten (Won't) | n/a | keine fremden Anfragen, geprüft mit strenger CSP [F] |
| US-E12-003 | Light- und Dark-Modus | MVP | AK7: Umschalter für nicht Angemeldete in der Kopfzeile; AK4 Name „Dunkelmodus“ mit `aria-pressed` |
| US-E15-001 | Logo, Favicon und Markenfarben | MVP | AK4 Logo mit Alternativtext (Linkname „Hochschule Lindenau“) |
| US-E15-004 | Login-Seite branden | MVP | Markenfläche mit Begrüßung und Hinweis; AK2 Text auf abgedunkelter Fläche; AK3 kein Herstellername außer abschaltbarem Hinweis „Bereitgestellt mit [PRODUKTNAME]“ |
| US-E18-002, US-E18-003, US-E18-004 | Tastatur, Screenreader, Zoom 400 % | MVP | siehe Abschnitt 7 |
| US-E19-002 | CSP ohne Inline-Skripte im Eigencode | MVP | alle Skripte als Moduldateien, keine `style`-Attribute [F] |

## 4 Adressierte Pain Points

- **PP-04** Veraltete, unattraktive Oberfläche: ruhige Zweiteilung aus Formular und Markenfläche, eine Primäraktion.
- **PP-06** Mobile Login-Probleme: SSO-Schaltflächen 48 px hoch, Formular ohne Seitwärtsscrollen ab 320 px.
- **PP-25** Barrieren für Screenreader und Tastatur: Fehlerführung nach AK3, sichtbare Labels, Passwort anzeigen als Schalter.
- **PP-28** Keine Einführung: Hilfebereich mit Servicedesk und Gastzugang statt leerer Seite.

## 5 Aufbau

Raster ab 992 px zweispaltig (Formular 1 Teil, Markenfläche 1,15 Teile), darunter einspaltig in Quellreihenfolge.

1. **Kopfzeile** (`header`): Logo mit Mandantenname, Sprachwahl (natives `select`), Farbmodus-Umschalter mit Tooltip „Hell oder dunkel, ohne Anmeldung“.
2. **Hauptbereich** (`main#anmeldung`): Eyebrow „Lernplattform“, H1 „Willkommen zurück“, Einleitung; Meldungsbereich; SSO-Gruppe mit „Mit Lindenau ID anmelden“ (primär, mit Logo-Kachel und Zielgruppe) und „Über eduGAIN anmelden“ (sekundär); Trenner „oder mit lokalem Konto“; Formular mit Benutzername, Passwort (Anzeigen-Schalter), „Benutzernamen merken“, „Passwort vergessen?“, „Anmelden“ (sekundär, weil SSO der Hauptweg ist); Hilfebereich mit Servicedesk.
3. **Markenfläche** (`section` mit Namen): Eyebrow, H2 „Ihr Studium. Alles an einem Ort.“, drei Merkmale, Wartungshinweis.
4. **Fußzeile** (`footer`): Impressum, Datenschutz, Barrierefreiheit, Barriere melden, Herstellerhinweis, Hinweis auf technisch notwendige Speicherung.
5. **Prototyp-Steuerung** (`aside`, nicht Teil des Themes): Zustände vorführen.

Mikrotexte: Fehlermeldungen nennen Ursache und nächsten Schritt („Bitte prüfen Sie die Großschreibung. Nach 5 Fehlversuchen ist das Konto 15 Minuten gesperrt.“). Die Meldung verrät nicht, ob der Benutzername existiert.

## 6 Zustände

Umschaltbar über die Prototyp-Steuerung oder `01-login.html?zustand=<wert>`.

| Zustand | Wert | Darstellung |
|---|---|---|
| Standard | `standard` | wie oben |
| Laden (Weiterleitung) | `laden` | SSO-Schaltfläche mit `aria-busy="true"` und Spinner; ein Klick auf SSO setzt denselben Zustand und sagt „Sie werden zu Lindenau ID weitergeleitet“ an |
| Fehler | `fehler` | Alert „Anmeldung fehlgeschlagen“ (`role="alert"`), Passwortfeld `aria-invalid="true"` mit Feldfehler; im Prototyp löst jedes Passwort außer `lindenau2026` den Zustand aus, Fokus springt ins Passwortfeld [F] |
| Leere Pflichtfelder | ohne Wert | Feldfehler an Benutzername bzw. Passwort, Fokus auf das erste fehlerhafte Feld, Ansage im Live-Bereich [F] |
| SSO nicht erreichbar | `sso-fehler` | Alert mit dem Wortlaut aus US-E01-002 AK4 und Telefonnummer des Servicedesks |
| Abgemeldet (Erfolg) | `abgemeldet` | Erfolgsmeldung `role="status"` mit Hinweis für gemeinsam genutzte Geräte; Ziel des Menüpunkts „Abmelden“ der anderen Screens |
| Anmeldung erfolgreich | `erfolg` | Statusmeldung mit Link zum Dashboard |

## 7 Barrierefreiheit

**Landmarks:** `header` (banner), `main` „anmeldung“, `section` „Ihr Studium. Alles an einem Ort.“ (region), `footer` (contentinfo), `aside` „Prototyp: Zustände vorführen“ (nur Prototyp).

**Überschriften:** H1 „Willkommen zurück“; H2 „Mit Organisationskonto anmelden“ und „Mit lokalem Konto anmelden“ (visuell verborgen, für die Navigation per Überschrift); H2 „Ihr Studium. Alles an einem Ort.“.

**Fokusreihenfolge:**
1. Sprunglink „Zur Anmeldung springen“
2. Logo-Link
3. Sprachwahl
4. Farbmodus-Umschalter
5. Meldungslinks (nur in Zuständen mit Meldung, z. B. Telefonnummer)
6. „Mit Lindenau ID anmelden“
7. „Über eduGAIN anmelden“
8. Benutzername
9. Passwort
10. Passwort anzeigen
11. Benutzernamen merken
12. Passwort vergessen?
13. Anmelden
14. Servicedesk Telefon, E-Mail, Schnupperkurse
15. Links der Fußzeile

**Tastatur:** Enter sendet das Formular aus jedem Feld; Leertaste schaltet „Passwort anzeigen“ und die Checkbox; Esc blendet den Tooltip des Umschalters aus (WCAG 1.4.13). Keine Tastaturfalle.

**Screenreader und Live-Regionen:** Fehler-Alerts haben `role="alert"` und werden beim Einblenden angesagt; Erfolg und Abmeldung `role="status"`. Feldfehler sind per `aria-describedby` verbunden. Ein zusätzlicher höflicher Live-Bereich (`data-ltq-announce`) sagt Weiterleitung und Formularfehler an. Der Passwort-Schalter ist ein `button` mit festem Namen „Passwort anzeigen“ und `aria-pressed`. Das Logo der Kopfzeile ist dekorativ, der Link trägt den Mandantennamen.

**Kontraste [F]:** alle Paare aus Tokens, axe-core 0 Verstöße in Hell, Dunkel und Hochkontrast. Primäraktion Lindenau Hell `primary-700` `#0b5cad` mit Weiß; Dunkel `primary-400` mit `neutral-950`. Text der Markenfläche Weiß auf `primary-800` bis `-950`; der Wartungshinweis liegt auf einer zusätzlich abgedunkelten Fläche (US-E15-004 AK2).

**Zielgrößen:** SSO-Schaltflächen und „Anmelden“ 48 px (US-E04-002 AK3), Eingabefelder 40 px, Icon-Buttons 40 px, Textlinks mindestens 24 px Zeilenziel in der Fußzeile.

**Zoom 400 % und Reflow [F]:** kein horizontales Scrollen bei 320 px in allen Zuständen und Modi (Prüflauf mit 320 px Breite). Mandantenname bleibt auch schmal sichtbar.

**Reduzierte Bewegung:** Spinner und Tooltip-Einblendung folgen den Motion-Tokens und enden bei `prefers-reduced-motion` nach 0,01 s; die Markenfläche ist statisch.

## 8 Dunkelmodus und RTL

- Dunkel: Formularspalte `surface-default` der Dunkelpalette, Primärschaltfläche hell mit dunkler Schrift. Die Markenfläche bleibt dunkel, weil sie ein Bild vertritt; Bilder ändern ihre Farbe beim Moduswechsel nicht.
- Hochkontrast: Rahmen statt Schatten, Links unterstrichen; die Markenfläche entfällt in `forced-colors` zugunsten der Systemfarben.
- RTL: Raster spiegelt sich (Formular rechts), Pfeile der SSO-Schaltflächen tragen `ltq-icon--dir`, Sprachoption Arabisch mit `lang="ar" dir="rtl"`. Nur logische Eigenschaften.

## 9 Umsetzung in Moodle

| Teil | Kern | Umsetzung |
|---|---|---|
| Seite | `/login/index.php`, Layout `login` | Layout `layout_login` mit Slot `login` (Phase 5, 3.3) |
| Rahmen, Branding | T04 `theme_boost/login` | Override: Zweiteilung, Markenfläche aus Theme-Einstellungen (Bild in WebP mit 3 Größen, US-E15-004 AK1) |
| Formular, SSO | T05 `core/loginform` | Override: SSO zuerst aus `loginpage_idp_list` (Kern-Callback), Fehlerdarstellung nach AK3, Reihenfolge nach AK2; sicherheitsrelevant, Vertragstest je Zweig |
| Farbmodus | T06 `theme_boost/colour_mode_menu` (5.3) bzw. eigene Komponente (5.0 bis 5.2) | Kern zeigt Gästen keinen Umschalter [F, Phase 5]; der Override tut es, Speicherung als Cookie 365 Tage |
| Fußzeile | T03 `theme_boost/footer` | Herstellerhinweis per Einstellung abschaltbar |
| Hooks | `before_html_attributes`, `before_standard_head_html_generation` | `data-bs-theme`, `dir`, Mandant; externes Startskript statt Inline-Skript |
| Builder | Slot `login` | Begrüßung und Hinweise als Blöcke; Pflichtblock Anmeldeformular bleibt fix (Phase 5) |

Ab 5.3: Die Login-Seite nutzt keine React-Navigation; OP-5.FP01 betrifft sie nicht [A].

## 10 Offene Designfragen

1. Reihenfolge bei mehreren Identitätsanbietern: Sortiert der Admin, oder gilt „zuletzt genutzt zuerst“ (Cookie)? Vorschlag: Admin-Reihenfolge, zuletzt genutzter Anbieter hervorgehoben.
2. Lokale Anmeldung einklappen, wenn SSO aktiv ist? Spart Höhe auf Mobilgeräten, versteckt aber Gastkonten. Nutzertest mit P01.
3. Sprachwahl vor oder nach dem Farbmodus? Aktuell Sprache zuerst, weil sie den Inhalt ändert.
4. Text des Herstellerhinweises und ob er bei Partnern (P07) standardmäßig aus ist.
5. Bildregeln für die Markenfläche: Fokuspunkt, Mindestgröße, automatische Abdunklung je Bildhelligkeit.
