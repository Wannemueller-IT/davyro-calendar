# Upstream-Strategie

## AgenDAV

- Upstream: <https://github.com/agendav/agendav>
- Git-Remote: `upstream`
- Davyro-Fork: <https://github.com/wannemuellerit/davyro-calendar>
- Ausgangscommit: `9b446df07c44a223693212c153e61edd46367980`
- Lizenz: GPL-3.0-or-later

Upstream-Änderungen werden niemals direkt auf Davyro `main` gezogen. Ein
Sync-Branch wird gegen `upstream/main` aktualisiert und durchläuft Build,
Migrationen, Kalender-E2E, Navigation und Security-Smokes in einem Pull Request.

## Selektive Übernahme aus AgenDAV 3.4.0 (30. November 2026)

Verglichen wurden Davyro `8758a52b` und AgenDAV `b7563c70`. Statt eines
vollständigen Merges werden folgende Upstream-Korrekturen übernommen:

- `b3e4983f`: Wechsel von Wochenkopf zur Tagesansicht in der Legacy-Oberfläche.
- `da823895`: breitere `sessions.sess_lifetime`-Spalte für alte MySQL-/MariaDB-Installationen.
- `bb849fb1`: DBAL-Mindestanforderung 4.3; unser Lockfile bleibt bei 4.4.3.
- `8e781e01`, `180b6738`: CSS3-Farbnamen für Termine und Kalender.
- `7b5429fb`: Darstellung von Terminen mit identischem Beginn und Ende.
- `aae17c05`: abgesagte und vorläufige Termine anhand von `STATUS` kennzeichnen.

Die native API ergänzt `status` und `color` im Termin-DTO und normalisiert
WebCal-Kalenderfarben. Der zugehörige Davyro-Mail-PR stellt diese Informationen
auch in der Vue-Oberfläche dar. Die API-Felder sind additive, rückwärtskompatible
Erweiterungen. Terminstatus und Teilnehmerantwort (`PARTSTAT`) bleiben getrennt.

Nicht übernommen werden Autologin, Kiosk-Modus, der globale Legacy-Schreibschutz,
das separate AgenDAV-Dark-Theme und die initial versteckte Kalenderliste. Diese
Funktionen sind für den aktuellen Produktfluss nicht erforderlich oder müssten
zuerst durchgängig in unsere native API und das gemeinsame UI integriert werden.
Ticketlogin, Sitzungswiderruf, Postfach-/Mandantengrenzen und Navigation bleiben
unverändert. Baïkal und unsere gepinnten PHP-/Container-Versionen bleiben erhalten.

Upstream-Lockfiles werden nicht übernommen: Unser bereinigter npm-Stand bleibt
erhalten. `symfony/security-core` wird auf 7.4.25 und `twig/twig` auf 3.31.1
aktualisiert; Composer- und npm-Audit müssen ohne Befunde bestehen.

Die neue Sitzungsmigration wird gegen eine isolierte MariaDB geprüft: schmale
Altspalten, bereits sichere Spalten, vorhandene Indizes, Erhalt der Sitzungsdaten
und wiederholtes Ausführen. Die bestehenden Baïkal-, API-, Mandanten- und
Sitzungstests bleiben Teil der Abnahme. Es erfolgt keine automatische Rückstufung
der Spalte bei einem Rollback, weil dies den Überlauf erneut ermöglichen würde.

Da dies eine selektive Übernahme ist, werden weder die komplette AgenDAV-Version
auf 3.4.0 angehoben noch die verbleibenden Upstream-Commits als gemergt markiert.

## Baïkal

- Release: 0.12.1
- Artefakt: <https://github.com/sabre-io/Baikal/releases/download/0.12.1/baikal-0.12.1.zip>
- SHA-256: `0449abb72b151d39d9c08c63cb83a05d9e9adb065b1165ef6786b0b6a13d203c`
- Lizenz: GPL-3.0-only

Das bewegliche Community-Image aus AgenDAVs Development-Compose wird für den
Davyro-Standalone-Stack nicht verwendet. Das Releaseartefakt wird im eigenen
Dockerfile heruntergeladen und vor dem Entpacken gegen die feste Prüfsumme
verifiziert.

## Container-Basis

- AgenDAV Builder: `php:8.5.10-cli-bookworm@sha256:b80dfc7d2bc0fc97755620a0dfb3d5e8e9cbf70a2970ea2d5c9dc64154b31422`
- AgenDAV Runtime: `php:8.5.10-apache-bookworm@sha256:824adc2ce556dd5e05e816b1597cad90948e44b0b36ac2642f7449b801fb8dbd`
- Baïkal Runtime: `php:8.4.25-apache-bookworm@sha256:25d70665acee86d7231af7bc5464794abd14585f80210f85f22dfb0713ac8ec7`
- MariaDB: `mariadb:11.8.9@sha256:2439dcd7d14010ecd1ff7a4e1c5abe8e208c34fe35290744deeeaac3569043c3`
