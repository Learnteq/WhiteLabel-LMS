# Kontrastmatrix

Erzeugt aus `design/tokens/ltq.tokens.json` durch `design/tools/build-tokens.mjs`. Nicht von Hand bearbeiten.

Schwellen: Text 4,5:1, große Schrift und UI-Komponenten 3:1 (WCAG 2.2 AA, 1.4.3 und 1.4.11); Hochkontrast Text 7:1 und UI 4,5:1 (US-E12-013 AK1). Transparente Farben werden über dem Seitenhintergrund verrechnet.

## Übersicht Standardpalette

| Modus | Schwelle Text / UI | Paare | bestanden | kleinster Wert (Paar) |
|---|---|---|---|---|
| Hell | 4,50 / 3,00 | 92 | 92 | 4,92:1 (`action.primary.fg` auf `action.primary.bg`, Text) |
| Dunkel | 4,50 / 3,00 | 92 | 92 | 4,83:1 (`text.muted` auf `surface.hover`, Text) |
| Hochkontrast | 7,00 / 4,50 | 92 | 92 | 8,12:1 (`text.placeholder` auf `field.bg`, Text) |

## Alle Paare der Standardpalette

| Vordergrund | Hintergrund | Art | Hell | Dunkel | Hochkontrast |
|---|---|---|---|---|---|
| `text.default` | `surface.page` | Text | 15,85 | 16,61 | 21,00 |
| `text.heading` | `surface.page` | Text | 17,53 | 17,53 | 21,00 |
| `text.muted` | `surface.page` | Text | 5,47 | 7,47 | 11,96 |
| `text.link` | `surface.page` | Text | 6,25 | 10,88 | 11,28 |
| `text.default` | `surface.default` | Text | 16,70 | 15,02 | 21,00 |
| `text.heading` | `surface.default` | Text | 18,47 | 15,85 | 21,00 |
| `text.muted` | `surface.default` | Text | 5,76 | 6,75 | 11,96 |
| `text.link` | `surface.default` | Text | 6,58 | 9,83 | 11,28 |
| `text.default` | `surface.raised` | Text | 16,70 | 12,93 | 21,00 |
| `text.heading` | `surface.raised` | Text | 18,47 | 13,64 | 21,00 |
| `text.muted` | `surface.raised` | Text | 5,76 | 5,81 | 11,96 |
| `text.link` | `surface.raised` | Text | 6,58 | 8,46 | 11,28 |
| `text.default` | `surface.sunken` | Text | 15,02 | 16,61 | 19,93 |
| `text.heading` | `surface.sunken` | Text | 16,61 | 17,53 | 19,93 |
| `text.muted` | `surface.sunken` | Text | 5,19 | 7,47 | 11,35 |
| `text.link` | `surface.sunken` | Text | 5,92 | 10,88 | 10,71 |
| `text.default` | `surface.overlay` | Text | 16,70 | 12,93 | 21,00 |
| `text.heading` | `surface.overlay` | Text | 18,47 | 13,64 | 21,00 |
| `text.muted` | `surface.overlay` | Text | 5,76 | 5,81 | 11,96 |
| `text.link` | `surface.overlay` | Text | 6,58 | 8,46 | 11,28 |
| `text.default` | `surface.hover` | Text | 15,02 | 10,76 | 18,89 |
| `text.heading` | `surface.hover` | Text | 16,61 | 11,35 | 18,89 |
| `text.muted` | `surface.hover` | Text | 5,19 | 4,83 | 10,76 |
| `text.link` | `surface.hover` | Text | 5,92 | 7,04 | 10,15 |
| `text.default` | `surface.selected` | Text | 15,55 | 13,45 | 19,56 |
| `text.heading` | `surface.selected` | Text | 17,20 | 14,19 | 19,56 |
| `text.muted` | `surface.selected` | Text | 5,37 | 6,04 | 11,14 |
| `text.link` | `surface.selected` | Text | 6,13 | 8,80 | 10,51 |
| `text.link-hover` | `surface.page` | Text | 8,38 | 13,70 | 14,95 |
| `text.accent` | `surface.page` | Text | 5,70 | 11,28 | 10,57 |
| `text.link-hover` | `surface.default` | Text | 8,83 | 12,38 | 14,95 |
| `text.accent` | `surface.default` | Text | 6,01 | 10,20 | 10,57 |
| `text.link-hover` | `surface.raised` | Text | 8,83 | 10,66 | 14,95 |
| `text.accent` | `surface.raised` | Text | 6,01 | 8,78 | 10,57 |
| `text.placeholder` | `field.bg` | Text | 5,76 | 7,47 | 8,12 |
| `text.default` | `field.bg` | Text | 16,70 | 16,61 | 21,00 |
| `text.inverse` | `surface.inverse` | Text | 16,70 | 17,53 | 21,00 |
| `action.primary.fg` | `action.primary.bg` | Text | 4,92 | 7,75 | 11,28 |
| `action.secondary.fg` | `action.secondary.bg` | Text | 16,70 | 13,64 | 21,00 |
| `action.danger.fg` | `action.danger.bg` | Text | 5,18 | 7,33 | 11,61 |
| `action.primary.fg` | `action.primary.bg-hover` | Text | 6,58 | 10,88 | 14,95 |
| `action.secondary.fg` | `action.secondary.bg-hover` | Text | 15,02 | 11,35 | 18,89 |
| `action.danger.fg` | `action.danger.bg-hover` | Text | 6,91 | 10,58 | 15,22 |
| `action.primary.fg` | `action.primary.bg-active` | Text | 8,83 | 13,70 | 21,00 |
| `action.secondary.fg` | `action.secondary.bg-active` | Text | 14,00 | 7,71 | 16,03 |
| `action.danger.fg` | `action.danger.bg-active` | Text | 9,25 | 13,42 | 21,00 |
| `action.ghost.fg` | `action.ghost.bg-hover` | Text | 10,76 | 10,76 | 18,89 |
| `action.ghost.fg` | `action.ghost.bg-active` | Text | 10,03 | 7,30 | 16,03 |
| `action.ghost.fg` | `surface.default` | Text | 11,96 | 15,02 | 21,00 |
| `feedback.success.text` | `feedback.success.bg` | Text | 7,53 | 10,79 | 9,66 |
| `feedback.success.text` | `surface.default` | Text | 8,07 | 12,74 | 10,35 |
| `feedback.success.on-solid` | `feedback.success.solid` | Text | 5,90 | 8,30 | 10,35 |
| `feedback.success.icon` | `surface.default` | UI | 4,34 | 7,51 | 10,35 |
| `feedback.success.icon` | `feedback.success.bg` | UI | 4,05 | 6,36 | 9,66 |
| `feedback.warning.text` | `feedback.warning.bg` | Text | 7,99 | 10,83 | 10,28 |
| `feedback.warning.text` | `surface.default` | Text | 8,60 | 12,23 | 11,07 |
| `feedback.warning.on-solid` | `feedback.warning.solid` | Text | 6,11 | 7,64 | 11,07 |
| `feedback.warning.icon` | `surface.default` | UI | 6,40 | 6,91 | 11,07 |
| `feedback.warning.icon` | `feedback.warning.bg` | UI | 5,94 | 6,11 | 10,28 |
| `feedback.danger.text` | `feedback.danger.bg` | Text | 8,59 | 11,05 | 10,77 |
| `feedback.danger.text` | `surface.default` | Text | 9,25 | 12,13 | 11,61 |
| `feedback.danger.on-solid` | `feedback.danger.solid` | Text | 6,91 | 7,33 | 11,61 |
| `feedback.danger.icon` | `surface.default` | UI | 5,18 | 6,63 | 11,61 |
| `feedback.danger.icon` | `feedback.danger.bg` | UI | 4,81 | 6,04 | 10,77 |
| `feedback.info.text` | `feedback.info.bg` | Text | 7,73 | 10,88 | 9,95 |
| `feedback.info.text` | `surface.default` | Text | 8,31 | 12,51 | 10,70 |
| `feedback.info.on-solid` | `feedback.info.solid` | Text | 6,18 | 8,00 | 10,70 |
| `feedback.info.icon` | `surface.default` | UI | 4,60 | 7,24 | 10,70 |
| `feedback.info.icon` | `feedback.info.bg` | UI | 4,28 | 6,29 | 9,95 |
| `accent.on-solid` | `accent.solid` | Text | 6,01 | 8,28 | 10,57 |
| `text.accent` | `accent.bg` | Text | 5,63 | 8,76 | 9,90 |
| `mark.fg` | `mark.bg` | Text | 14,28 | 10,51 | 15,38 |
| `border.control` | `surface.page` | UI | 3,76 | 4,66 | 21,00 |
| `focus.ring` | `surface.page` | UI | 4,67 | 10,88 | 21,00 |
| `border.selected` | `surface.page` | UI | 4,67 | 7,75 | 11,28 |
| `border.control` | `surface.default` | UI | 3,96 | 4,21 | 21,00 |
| `focus.ring` | `surface.default` | UI | 4,92 | 9,83 | 21,00 |
| `border.selected` | `surface.default` | UI | 4,92 | 7,00 | 11,28 |
| `border.control` | `surface.raised` | UI | 3,96 | 3,62 | 21,00 |
| `focus.ring` | `surface.raised` | UI | 4,92 | 8,46 | 21,00 |
| `border.selected` | `surface.raised` | UI | 4,92 | 6,03 | 11,28 |
| `border.control` | `surface.overlay` | UI | 3,96 | 3,62 | 21,00 |
| `focus.ring` | `surface.overlay` | UI | 4,92 | 8,46 | 21,00 |
| `border.selected` | `surface.overlay` | UI | 4,92 | 6,03 | 11,28 |
| `border.control` | `field.bg` | UI | 3,96 | 4,66 | 21,00 |
| `field.invalid` | `field.bg` | UI | 5,18 | 7,33 | 11,61 |
| `field.invalid` | `surface.default` | UI | 5,18 | 6,63 | 11,61 |
| `focus.ring` | `surface.sunken` | UI | 4,42 | 10,88 | 19,93 |
| `action.primary.bg` | `surface.default` | UI | 4,92 | 7,00 | 11,28 |
| `action.primary.bg` | `surface.page` | UI | 4,67 | 7,75 | 11,28 |
| `progress.fill` | `progress.track` | UI | 4,12 | 5,02 | 8,61 |
| `progress.fill` | `surface.default` | UI | 4,92 | 7,00 | 11,28 |

## Mandant: Corvana Academy

Eingabe Primärfarbe `#f06418` (Stufe 500), Akzentfarbe `#2a7d6f` (Stufe 600).

| Modus | Schwelle Text / UI | Paare | bestanden | kleinster Wert (Paar) |
|---|---|---|---|---|
| Hell | 4,50 / 3,00 | 92 | 92 | 5,01:1 (`action.primary.fg` auf `action.primary.bg`, Text) |
| Dunkel | 4,50 / 3,00 | 92 | 92 | 4,83:1 (`text.muted` auf `surface.hover`, Text) |
| Hochkontrast | 7,00 / 4,50 | 92 | 92 | 8,12:1 (`text.placeholder` auf `field.bg`, Text) |

Automatisch angepasste Stufen (konforme Variante nach US-E15-001 AK2):

| Modus | Token | von | nach | Anlass |
|---|---|---|---|---|
| Hell | `action.primary.bg` | primary-500 | primary-600 | action.primary.fg auf action.primary.bg 3,21:1 < 4,50:1 |
| Hell | `action.primary.bg-hover` | primary-600 | primary-700 | action.primary.fg auf action.primary.bg 3,21:1 < 4,50:1 |
| Hell | `action.primary.bg-active` | primary-700 | primary-800 | action.primary.fg auf action.primary.bg 3,21:1 < 4,50:1 |

## Mandant: Hochschule Lindenau

Eingabe Primärfarbe `#0b5cad` (Stufe 700), Akzentfarbe `#b3721b` (Stufe 500).

| Modus | Schwelle Text / UI | Paare | bestanden | kleinster Wert (Paar) |
|---|---|---|---|---|
| Hell | 4,50 / 3,00 | 92 | 92 | 5,18:1 (`action.danger.fg` auf `action.danger.bg`, Text) |
| Dunkel | 4,50 / 3,00 | 92 | 92 | 4,83:1 (`text.muted` auf `surface.hover`, Text) |
| Hochkontrast | 7,00 / 4,50 | 92 | 92 | 8,12:1 (`text.placeholder` auf `field.bg`, Text) |

Keine Anpassung nötig, alle Paare bestehen mit den Standardstufen.
