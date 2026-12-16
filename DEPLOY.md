# Deployment: WhiteLabel-LMS

Stand: 15.12.2026, geprüft am Repository und am Server. Bei jeder Änderung am Ablauf diese Datei im selben Pull Request anpassen.

## Kurz

| Was | Befehl |
|---|---|
| Nur prüfen (ändert nichts) | `gh workflow run deploy.yml -R Learnteq/WhiteLabel-LMS -f aktion=pruefen -f ref=main` |
| Zustand der Testinstanz | `gh workflow run deploy.yml -R Learnteq/WhiteLabel-LMS -f aktion=status` |
| **Testinstanz aktualisieren** | `gh workflow run deploy.yml -R Learnteq/WhiteLabel-LMS -f aktion=ausliefern -f ref=main` |
| Lauf verfolgen | `gh run watch -R Learnteq/WhiteLabel-LMS` |

Dasselbe geht im Browser: Actions, `deploy`, Run workflow. `ref` ist ein Branch oder Tag.

## Was läuft wo

| Umgebung | Adresse | Stand |
|---|---|---|
| Testinstanz | <https://lms-test.learnteq.de> | Moodle 5.3 mit den Plugins aus `moodle/`, nur Testdaten ohne Personenbezug |
| Produktion | keine | nicht eingerichtet |

## Ablauf

1. `pruefen` starten. Der Lauf muss grün sein (`PROVJERA OK` im Log heißt: Branch oder Tag gefunden, Zugriff auf GitHub in Ordnung).
2. `ausliefern` starten. Der Server holt den Code, sichert die Datenbank, schaltet den Wartungsmodus ein, tauscht den Kern, führt das Moodle-Upgrade aus und schaltet den Wartungsmodus aus. Einzelheiten: [deploy/testinstanz/README.md](deploy/testinstanz/README.md#aktualisieren).
3. Prüfen: Lauf grün, im Schritt `Status` der erwartete Commit und `web: 200`, danach Anmeldung auf der Testinstanz.

Ein Abbruch der Verbindung stoppt die Aktualisierung nicht; sie läuft auf dem Server weiter. Zustand danach mit `aktion=status` ansehen.

## Zurück auf einen früheren Stand

- Scheitert ein Lauf, nennt das Log den Grund und ob der Wartungsmodus noch aktiv ist. Ursache beheben und den Lauf wiederholen.
- Ein älterer `ref` ersetzt nur den Code. Hat das Upgrade die Datenbank geändert, muss der Serververantwortliche die Sicherung `ltq-vor-upgrade-<datum>.dump` einspielen (siehe [README](deploy/testinstanz/README.md#sicherung)).

## Nur durch den Serververantwortlichen

- Eine neue Fassung von `deploy/testinstanz/install.sh`. Der Server benutzt eine feste Kopie und übernimmt Änderungen daran nicht automatisch.
- Proxy, Firewall, Benutzer und Schlüssel.

## Einmalige Einrichtung in GitHub

1. Settings, Deploy keys: öffentlicher Schlüssel `ltq-testinstanz@dev-4gb-hel1-2`, **ohne** Schreibrecht. Damit liest der Server dieses Repository.
2. Settings, Secrets and variables, Actions: Secret `DEPLOY_SSH_KEY` mit dem privaten Schlüssel des Benutzers `deploy-learnteq`.

## Regeln

- Ausliefern nur auf ausdrückliche Anweisung. Merge, Tag und Release sind keine Anweisung zum Ausliefern auf einen Server.
- Vor jeder Produktivsetzung laufen auf genau diesem Commit Unit-, Integrations-, End-to-End-, Performance- und Sicherheitstests. Kein offener kritischer, hoher oder mittlerer Befund.
- Keine Passwörter, Schlüssel oder Tokens in dieses Repository, in Issues oder in Chats.
- Auf einem neuen Rechner genügt `gh auth login` mit einem Konto, das Zugriff auf die Organisation Learnteq hat.
