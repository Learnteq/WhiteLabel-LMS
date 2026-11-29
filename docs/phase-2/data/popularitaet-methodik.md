# Methodik: Popularität von Moodle-Plugins (Phase 2)

Abruf: 2026-11-14. Ergebnisdatei: `popularitaet.json` (193 Einträge, alle mit Zahl).

## Quellen

1. **Moodle Marketplace, Sortierung "Most installed plugins"** (Hauptquelle, 192 Einträge)
   - URL: `https://marketplace.moodle.com/?s=aggsites&p=1` bis `&p=8` (je 24 Plugins), per curl abgerufen und mit einem Parser ausgewertet.
   - Fakt: Der Marketplace ist das neue offizielle Plugin-Verzeichnis von Moodle (Nachfolger von moodle.org/plugins). Er zeigt je Plugin "Sites this plugin is installed on". Die Domain marketplace.moodle.com ist aus dieser Umgebung direkt erreichbar und gehört nicht zu den gesperrten Domains. Es wurde nichts umgangen (kein Headless-Browser, kein Proxy, kein Archiv).
   - Datenstand: Die Detail-Statistikseite (Stichprobe `https://marketplace.moodle.com/plugins/mod_customcert/stats`) zeigt als letzten Datenpunkt 2026-10; Abrufdatum 2026-11-14. Die Zahl auf der Kachel (34281) stimmt mit der Detailseite überein.
   - Das Feld `art` lautet hier "Primärquelle Moodle Marketplace", weil es sich nicht um eine Sekundärquelle handelt.
2. **Mynaparrot-Blog "Top 10 Moodle Plugins by Active Sites Installation"** (Sekundärquelle, nur zum Vergleich)
   - URL: https://www.mynaparrot.com/blog/191-top-10-moodle-plugins-by-active-sites-installation
   - Seite selbst nicht abrufbar (DNS in dieser Umgebung gesperrt); Zahlen nur aus WebSearch-Snippets. Undatiert, laut Suchmaschinen-Metadaten ca. 5 Jahre alt (nicht verifiziert).
   - Verwendet als Feld `vergleich_sekundaerquelle` bei 8 Plugins und als eigener Eintrag für `theme_fordson` (nicht in der Marketplace-Top-192).
3. Weitere WebSearch-Treffer (eLearning Industry, Lambda Solutions, iSpring, AcademySmart, VCC-Knowledgebase) enthalten nur kuratierte Listen ohne belastbare Zahlen; sie bestätigen qualitativ H5P, Attendance, Custom certificate, Level Up XP, Quickmail, Scheduler, Completion Progress, PDF Annotator. Nicht als eigene Einträge aufgenommen, weil alle genannten Plugins bereits mit Marketplace-Zahl enthalten sind.

## Verifikation

- Alle 193 Komponentennamen per Abgleich gegen `plugin-verzeichnis.tsv` (API 2026-11-14) gefunden.
- Ergänzte Felder je Eintrag: `kostenpflichtig_api`, `moodle_5x_api` (aus der TSV), `preis_marketplace` (Kachel), `im_kern_5_3_1` (Abgleich gegen `kern-plugins-moodle-5.3.1.txt`).
- `theme_adaptable` (Mynaparrot: 19020 Sites) ist in der API-Liste nicht vorhanden und wurde deshalb nicht aufgenommen.

## Grenzen

- Fakt: Die Zahlen beruhen auf registrierten Moodle-Sites, die ihre Plugin-Liste an moodle.org melden. Nicht registrierte Installationen fehlen; die tatsächliche Verbreitung liegt vermutlich höher (Annahme).
- Fakt: Die Liste umfasst nur die ersten 8 Seiten (192 von 2038 Marketplace-Einträgen, Untergrenze 1309 Sites). Plugins mit weniger Installationen fehlen.
- Fakt: 9 Einträge sind laut API bzw. Marketplace kostenpflichtig oder haben ein Bezahlmodell (z. B. theme_remui, theme_mb2nl, local_mb2builder, theme_lambda2, tiny_fontsize, tiny_fontfamily, local_recompletion, local_edwiserpagebuilder, mod_booking). 15 Einträge unterstützen laut API keine 5.x-Version.
- `mod_bigbluebuttonbn` ist seit Moodle 4.0 im Kern; die Marketplace-Zahl betrifft das alte Drittplugin.
- Die Sortierung des Marketplace wurde nicht unabhängig geprüft; Rang entspricht der dort ausgelieferten Reihenfolge (absteigend nach Sites, Stichprobe konsistent).
- Sicherheitshistorie und Installationszahlen von moodle.org/plugins/stats.php wurden nicht abgerufen (gesperrt).
- Nicht erreichbar (DNS gesperrt): mynaparrot.com, blogs.nottingham.ac.uk, blog.moodiycloud.com, edzlms.com, rm.coe.int.
