# Plan bis zur Freigabe der Vorabversion

Stand: 24.12.2026, `main` bei `28fa08b` (Pull Request 76). Kennungen `OP-7.…` stehen im [Register](../offene-punkte/README.md). Dieser Plan ordnet die Punkte, er ersetzt das Register nicht.

## Start in einer neuen Sitzung

Diesen Text einfügen:

```text
Arbeite docs/phase-7/release-plan.md ab, beginne mit Paket 0: baue die Installationspakete aus dem aktuellen main,
liefere main auf die Testinstanz lms-test.learnteq.de aus und gib mir die Testliste. Frage vorher, mit welchen
Werkzeugen und Skills du arbeiten sollst.
```

## Ausgangslage

| Prüfung | Ergebnis auf `2995bde` (Inhalt von `28fa08b`) |
|---|---|
| Gesamtlauf (Lint, Unit, Integration, Behat, Upgrade, Deinstallation, Gitleaks, Semgrep, Trivy) | 190 Jobs bestanden, 0 fehlgeschlagen |
| Performance (k6), DAST (ZAP) | nicht gelaufen: Variable `STAGING_URL` fehlt |
| CodeQL | nicht gelaufen: Variable `ENABLE_CODEQL` fehlt |
| Manuelle QA, Screenreader, Usability | nicht gelaufen |

Vom Auftraggeber für den Merge akzeptiert: Kurssuche im Einschreibeassistenten (OP-7.T14).

## Pakete in dieser Reihenfolge

| Nr. | Paket | Inhalt | Wer | Fertig, wenn |
|---|---|---|---|---|
| 0 | Pakete und Testinstanz | ZIPs je Plugin und ein Gesamtpaket aus `main`; Auslieferung nach [DEPLOY.md](../../DEPLOY.md) (`pruefen`, dann `ausliefern`) | Claude, auf Anweisung | `web: 200`, Anmeldung möglich, alle 28 Plugins ohne Warnung |
| 1 | Test auf der Testinstanz | [QA-Checkliste](../../QA-RELEASE-CHECKLIST.md): wichtigste Abläufe je Rolle, Design `LTQ`, Handy | Auftraggeber; Claude repariert Befunde mit Test | kein offener kritischer, hoher oder mittlerer Befund |
| 2 | Fehlende Prüfungen | `STAGING_URL` setzen, k6 und ZAP laufen lassen; k6-Test um angemeldete Abläufe erweitern (heute nur Startseite); CodeQL aktivieren oder begründet streichen (prüft kein PHP); Lasttests OP-7.N04, G03, N23-04, W02 | Claude; Freigabe Auftraggeber für Lasttest | Gesamtlauf ohne übersprungene Jobs |
| 3 | Register bereinigen | Erledigte Vermerke „CI-Lauf“ und „CI startet nicht“ gegen den Lauf prüfen und schließen (OP-7.N22-CI bis N32-CI, N22-02, N23-02, N33-01, N33-03, N34-01, D04, D07, PL-02, CI-01); Branch Protection mit Pflicht-Check `gate` (PL-03) | Claude; Inhaber des Repositorys | Register zeigt nur echte offene Punkte |
| 4 | Entscheidungen Produktleitung | Abweichungen und Grenzen: OP-7.A02, G02, E02, H05, L03, P04, S09, S11, T11, V14, K06, Q03, X09, D05, Z03 bis Z12, Z16, N23-03, N24-02, N25-03, N26-02, N27-02, N28-02, N29-02, N30-02, N31-02, N34-02 | Auftraggeber; Claude bereitet eine Entscheidungsvorlage | je Punkt „akzeptiert“ oder „umsetzen“ |
| 5 | Datenschutz, Recht, Betriebsrat | OP-7.K03, K05, Q04, T07, Y03, Y05, Y07, Z14, N20-01, OP-5.K05 | Auftraggeber | schriftliche Rückmeldung je Punkt |
| 6 | Nachweise von Hand | Screenreader und Usability: OP-7.F04, R02, Y02, Z13, H04, S07, K04, X07, D09, T13; Nachweise ohne CI: N22-04, N23-04, N24-03, N25-04, N26-03, N27-03, N28-03, N29-03, N30-03, N31-03 | Auftraggeber oder QA | Ergebnis mit Datum im QA-Bericht |
| 7 | QA-Bericht und Version | QA-Bericht zum Release nach [Vorlage](../qa/qa-bericht-vorlage.md); Tag `v0.x.0-rc.1` nur auf Anweisung | Claude | Freigabe durch den Auftraggeber |

Die übrigen offenen Einträge (vor allem R1.5 und R2, Plattform und SaaS, Upstream-Meldungen an Moodle, Premium-Design OP-7.DESIGN) sind hier noch nicht eingeordnet. Paket 3 ordnet jeden zu und prüft dabei, ob er die Vorabversion blockiert.

## Pakete selbst bauen

Je Plugin aus dem Repository, Beispiel Steuerkonsole:

```powershell
git archive --format=zip --prefix=ltqconsole/ -o local_ltqconsole.zip main:moodle/local/ltqconsole
```

Alle zusammen, zum Entpacken in `public/`:

```powershell
git archive --format=zip -o ltq-alle-plugins.zip main:moodle
```

## Stand der Vorbereitung (24.12.2026)

| Paket | Stand |
|---|---|
| 0 | Pakete gebaut. Ausgeliefert am 25.12.2026: `main`, Commit `4d5d29d` (PR 81 bis 88), auf lms-test.learnteq.de (Lauf `deploy` `pruefen` 51854711289, danach `ausliefern` 51854759027); `web: 200`, Anmeldung möglich. Plugin-Übersicht der Instanz: alle 28 Plugins der Suite aktuell, keine Warnung; `factor_ltqrecovery` ist ausgeschaltet |
| 2 | Lasttest für angemeldete Abläufe vorbereitet (`tests/perf/angemeldet.js`, Zweig `test/lasttest-anmeldung`), noch nie gelaufen: braucht `STAGING_URL`, `PERF_LOGIN_USER`, `PERF_LOGIN_PASSWORD`. Ohne Testkonto meldet der Job Erfolg, ohne etwas Angemeldetes zu prüfen |
| 3 | Veraltete CI-Einträge im Register geschlossen; [Zuordnung](#zuordnung-der-übrigen-offenen-einträge-vorschlag) als Vorschlag |
| 4 | [Entscheidungsvorlage](entscheidungen-vorabversion.md) liegt vor |
| 7 | [QA-Bericht](../qa/berichte/vorabversion-phase-7-qa-bericht.md) und [Release-Notizen](release-notes-vorabversion.md) als Entwurf |

Entscheidung nötig (OP-7.H03): ADR-0013 Nr. 6 verlangt, dass die Konsole bei `block`, `tiny` und MFA-Faktoren den Kernschalter mitsetzt. Blöcke und `tiny_ltqa11yhint` erlauben aber Ausnahmen je Kurs; bei ausgeschaltetem Kernschalter wirkt eine Ausnahme „an“ nicht. OP-7.R04 (`factor_ltqrecovery`, nur Instanzebene): Der Kernschalter ist ab Werk aus, der Feature-Schlüssel an; zu entscheiden ist, ob das Einschalten in der Konsole den MFA-Faktor scharf schalten darf (Security-Review OP-7.R05 offen).

Seit Pull Request 79 läuft beim Push auf `main` keine CI mehr, der Gesamtlauf läuft monatlich.

## Zuordnung der übrigen offenen Einträge (Vorschlag)

Nach dem Statustext im Register eingeordnet, nicht am Code nachgeprüft. Kennungen ohne `OP-7.`.

| Gruppe | Einträge |
|---|---|
| Vor der Vorabversion: Nachweis oder Review | B07, B08, R05 |
| Vor der Vorabversion: Entscheidung (in der Entscheidungsvorlage) | B09, F02, N22-03, N22-05, N32-01, P05, S02, T06, V15, V16, W03, X08 |
| Entwicklung offen, Zeitpunkt zu entscheiden | N25-02, N33-02 |
| Spätere Releases und Folgeinkremente | A03, B04, C02, C03, C05, D08, F03, G04, H03, H06, K02, M04, N28-04, P01, P03, P07, P08, PL-01, R04, S03, S04, S10, T05, T08, V09, V11, V12, X02, Y04, Y06 |
| Plattform, SaaS und Betrieb | L02, M01, P06, X03, X04, X05 |
| Moodle-Kern, upstream melden | R03, R06, S08, T09, V17, W01 |
| Arbeitsumgebung | Q05 |
