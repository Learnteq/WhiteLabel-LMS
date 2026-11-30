// SPDX-FileCopyrightText: 2026 Learnteq UG (haftungsbeschränkt)
// SPDX-License-Identifier: GPL-3.0-or-later
//
// Icon-Liste der Prototypen: genau die Symbole, die Screens oder Skripte referenzieren.
// Gemeinsame Quelle für build-icons.mjs (Sprite) und copy-assets.mjs (nur diese SVGs werden kopiert).
// Neues Icon: hier eintragen, dann node tools/copy-assets.mjs und node tools/build-icons.mjs.

/* Name im Sprite: [Satz, Font-Awesome-Name]. "solid" für Aktionen, "regular" für ruhige Statusanzeigen. */
export const ICONS = {
  house: ['solid', 'house'], 'book-open': ['solid', 'book-open'], 'graduation-cap': ['solid', 'graduation-cap'],
  calendar: ['regular', 'calendar'], 'calendar-days': ['regular', 'calendar-days'], bell: ['regular', 'bell'],
  envelope: ['regular', 'envelope'], search: ['solid', 'magnifying-glass'], user: ['regular', 'user'],
  'circle-user': ['regular', 'circle-user'], gear: ['solid', 'gear'], logout: ['solid', 'right-from-bracket'],
  sun: ['regular', 'sun'], moon: ['regular', 'moon'],
  'chevron-down': ['solid', 'chevron-down'], 'chevron-right': ['solid', 'chevron-right'], 'chevron-left': ['solid', 'chevron-left'], 'arrow-right': ['solid', 'arrow-right'], 'arrow-left': ['solid', 'arrow-left'],
  xmark: ['solid', 'xmark'], check: ['solid', 'check'], 'circle-check': ['solid', 'circle-check'],
  'circle-check-r': ['regular', 'circle-check'], 'circle-exclamation': ['solid', 'circle-exclamation'],
  'triangle-exclamation': ['solid', 'triangle-exclamation'], 'circle-info': ['solid', 'circle-info'],
  'circle-xmark': ['solid', 'circle-xmark'], plus: ['solid', 'plus'], pen: ['solid', 'pen'], trash: ['solid', 'trash'], 'ellipsis-vertical': ['solid', 'ellipsis-vertical'], bars: ['solid', 'bars'],
  filter: ['solid', 'filter'], sort: ['solid', 'sort'], download: ['solid', 'download'], upload: ['solid', 'upload'],
  'file-lines': ['regular', 'file-lines'], 'clipboard-check': ['solid', 'clipboard-check'], 'list-check': ['solid', 'list-check'],
  folder: ['regular', 'folder'], lock: ['solid', 'lock'], play: ['solid', 'play'], clock: ['regular', 'clock'],
  award: ['solid', 'award'], 'chart-simple': ['solid', 'chart-simple'], users: ['solid', 'users'], comment: ['regular', 'comment'],
  star: ['regular', 'star'], bookmark: ['regular', 'bookmark'], eye: ['regular', 'eye'], link: ['solid', 'link'],
  external: ['solid', 'arrow-up-right-from-square'], 'circle-question': ['regular', 'circle-question'], inbox: ['solid', 'inbox'],
  'universal-access': ['solid', 'universal-access'], 'circle-play': ['regular', 'circle-play'], grip: ['solid', 'grip-vertical'],
  'layer-group': ['solid', 'layer-group'], compass: ['regular', 'compass'], 'circle-dot': ['regular', 'circle-dot'], desktop: ['solid', 'desktop'], certificate: ['solid', 'certificate'],
  paperclip: ['solid', 'paperclip'], bolt: ['solid', 'bolt'], copy: ['regular', 'copy'], circle: ['regular', 'circle'],
  /* Lehren und Builder (Kurseditor, Bewertung, Builder) */
  'rotate-left': ['solid', 'rotate-left'], 'rotate-right': ['solid', 'rotate-right'], image: ['regular', 'image'],
  heading: ['solid', 'heading'], 'align-left': ['solid', 'align-left'], 'table-columns': ['solid', 'table-columns'],
  'table-cells-large': ['solid', 'table-cells-large'], bullhorn: ['solid', 'bullhorn'], 'quote-left': ['solid', 'quote-left'],
  building: ['regular', 'building'], 'address-card': ['regular', 'address-card'], video: ['solid', 'video'],
  'eye-slash': ['regular', 'eye-slash'], history: ['solid', 'clock-rotate-left'], 'arrow-up': ['solid', 'arrow-up'],
  'arrow-down': ['solid', 'arrow-down'], 'zoom-in': ['solid', 'magnifying-glass-plus'], 'zoom-out': ['solid', 'magnifying-glass-minus'], keyboard: ['regular', 'keyboard'], clone: ['regular', 'clone'], 'paper-plane': ['regular', 'paper-plane'],
  /* Verwalten (Steuerkonsole, Setup-Assistent) */
  sliders: ['solid', 'sliders'], shield: ['solid', 'shield-halved'], key: ['solid', 'key'],
  language: ['solid', 'language'], server: ['solid', 'server'], database: ['solid', 'database'], sitemap: ['solid', 'sitemap'],
  palette: ['solid', 'palette'], rocket: ['solid', 'rocket'],
  'file-export': ['solid', 'file-export'], 'file-import': ['solid', 'file-import'], 'building-columns': ['solid', 'building-columns'], microchip: ['solid', 'microchip'], gauge: ['solid', 'gauge-high'],
  'puzzle-piece': ['solid', 'puzzle-piece'], 'earth-europe': ['solid', 'earth-europe'], scale: ['solid', 'scale-balanced'], briefcase: ['solid', 'briefcase'], 'power-off': ['solid', 'power-off'], 'id-card': ['solid', 'id-card'], 'toggle-on': ['solid', 'toggle-on'],
};
