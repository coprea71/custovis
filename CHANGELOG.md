# Changelog

Alle nennenswerten Änderungen an diesem Projekt werden in dieser Datei
dokumentiert.

Das Format orientiert sich an [Keep a Changelog](https://keepachangelog.com/de/1.1.0/),
dieses Projekt folgt [Semantic Versioning](https://semver.org/lang/de/).

## [Unreleased]

### Sicherheit

- `spomky-labs/cbor-php` sowie JavaScript-Pakete aus der Build-Umgebung (unter anderem Vite und Axios) aktualisiert.

## [0.19.0] - 2026-12-29

### Sicherheit

- **Bitte zeitnah aktualisieren:** Livewire behebt eine kritische Lücke, über die sich bei Listen mit Seitenblättern fremder Code ausführen lässt. Sie betrifft auch Version 0.18.0.
- Außerdem aktualisiert: `egulias/email-validator`, `league/commonmark`, `masterminds/html5` und `nette/utils`.

### Hinzugefügt

- **Dateianhänge an Antworten:** Agenten und Portalkunden hängen bis zu 5 Dateien an (zusammen höchstens 15 MB). Bei E-Mail-Tickets gehen sie mit der Mail raus. Anhänge lassen sich in der Ticketansicht und im Portal herunterladen.
- **Freie Anfragen im Kundenportal:** Ist unter **Administration → Service-Katalog** ein Team gewählt, können Kunden über **Etwas anderes** ein Anliegen ohne Katalogeintrag melden.
- **Einrichtungs-Checkliste** mit den noch offenen Schritten.
- Eigene deutsche Fehlerseiten sowie deutsche Meldungen bei Eingaben und Anmeldung.

### Geändert

- Der Code der Zwei-Faktor-Anmeldung wird nach der sechsten Ziffer automatisch gesendet.
- Das Admin-Menü ist in Gruppen gegliedert.
- Die Ticketliste zeigt beim Öffnen alle unerledigten Tickets und ist per Tastatur bedienbar.
- Techniker-App: deutlichere Schaltflächen, Rückfrage vor dem Stornieren, erfasste und noch nicht übertragene Einträge sind sichtbar.
- Migration ergänzt `ticket_messages.original_ticket_id` (**Administration → System** nach dem Update ausführen).

### Behoben

- Die Anonymisierung erfasst auch Betreffzeilen, Unterschriften aus Checklisten und vom Support angehängte Dateien. Bei zusammengeführten Tickets verschiedener Personen trifft sie nur die gewählte Person. Bei Zusammenführungen aus früheren Versionen zeigt sie die Ticketnummern zur Prüfung von Hand an.
- Fehlerprotokolle von Hintergrundaufgaben enthalten keine Dateninhalte aus Datenbankfehlern mehr.
- Techniker-App: Auf gemeinsam genutzten Geräten sieht und sendet niemand die Daten der vorherigen Person.

## [0.18.0] - 2026-12-28

### Hinzugefügt

- **Tickets per REST-API löschen:** `DELETE /api/v1/tickets/{id}` löscht ein
  per API angelegtes Ticket endgültig, samt Nachrichten, Anhängen und
  Ticket-Chat. Dafür braucht der API-Key das neue, standardmäßig
  abgeschaltete Recht zum Löschen (neuen Schlüssel anlegen). Antworten:
  204 gelöscht, 404 nicht vorhanden, 409 von Hand prüfen (verschoben, nicht
  per API angelegt, mit fremden Tickets zusammengeführt, mit Arbeitszeiten,
  Einsatzterminen oder Rechnung). Der Kundendatensatz bleibt erhalten.
  Nicht erfasst: verschlüsselte Datensicherungen, versendete Mails, die
  empfangenen Mails im Postfach (als ungelesen markiert werden sie erneut
  importiert), Einträge in der Spam-Sperrliste und aus Tickets erstellte
  Wissensartikel.

### Behoben

- Auf MySQL/MariaDB ließ sich kein OAuth-Client anlegen: Seine ID passte nicht
  ins Audit-Log. Die Migration verbreitert die Spalte.

### Geändert

- Sicherheitsupdate der Abhängigkeiten `league/commonmark`, `nesbot/carbon`
  und `spomky-labs/pki-framework`.
- Migration ergänzt `tickets.api_client_id` (**Administration → System**
  nach dem Update ausführen). Bei älteren Tickets bleibt das Feld leer.

## [0.17.0] - 2026-12-21

### Hinzugefügt

- **OAuth-Anmeldung für MCP:** Eigener Zugang `/mcp/user`, über den sich
  bestehende Nutzerkonten per OAuth 2.1 (Authorization Code + PKCE) mit
  einem eigenen KI-Client verbinden können — unabhängig vom team-weiten
  API-Key für Telefonassistenten (`/mcp`). Neue Clients werden ausschließlich
  von einem Admin unter **Administration → MCP-Clients** angelegt (keine
  offene Selbstregistrierung); Nutzer sehen und widerrufen ihre eigenen
  Autorisierungen unter **Kontosicherheit → Verbundene Apps**. Werkzeuge auf
  diesem Weg liefern keine personenbezogenen Kundendaten.

### Geändert

- Migration ergänzt die Tabellen für die OAuth-Anmeldung
  (`/admin/system/migrate` nach dem Update ausführen). Zusätzlich einmalig
  `php artisan passport:keys` auf dem Server ausführen, bevor `/mcp/user`
  nutzbar ist.

## [0.16.1] - 2026-11-20

### Sicherheit

- Laravel (12.73.0) und Symfony-Komponenten (7.4.22/7.4.23) aktualisiert:
  behebt 16 Sicherheitswarnungen, u. a. Umgehungen im HTML-Sanitizer
  (srcset, Link-Hosts), vom Client wählbare Hosts in erzeugten URLs und
  Header-Injection in Mails.
- Security-Header für alle Antworten: `Strict-Transport-Security` (nur HTTPS),
  `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`,
  `Referrer-Policy` und `Permissions-Policy`. Eine Content-Security-Policy ist
  zunächst nur im Report-Only-Modus aktiv.

## [0.16.0] - 2026-10-25

### Hinzugefügt

- **Tickets zusammenführen:** In der Ticketliste lassen sich doppelte Tickets
  desselben Teams ankreuzen und zu einem Zielticket (vorbelegt: das älteste)
  zusammenführen. Nachrichten, Anhänge, Zeiteinträge, Tags und die höchste
  Priorität gehen ins Zielticket; die übrigen Tickets werden ohne Kundenmail
  geschlossen und verweisen auf das Zielticket. Kundenantworten auf alte Mails
  oder alte Ticketnummern landen automatisch im Zielticket.

### Geändert

- Migration ergänzt `tickets.merged_into_id` (`/admin/system/migrate` nach dem
  Update ausführen).

## [0.15.1] - 2026-10-25

### Sicherheit

- Livewire auf 4.4.8 aktualisiert (GHSA-mhf7-xp6r-6qrc: Umgehung von
  `#[Authorize]`), dazu kleinere Symfony-Updates.

## [0.15.0] - 2026-10-25

### Hinzugefügt

- **Filter für HTTP-Fehlermails (4xx/5xx) je Team:** Unter „Automatische
  E-Mails“ einschaltbar, optional beschränkt auf bestimmte Absender oder
  Domains. Erkannt wird ein HTTP-Statuscode im Betreff (z. B. „Error 500“,
  „502 Bad Gateway“). Aus solchen Mails entstehen Tickets, zu denen weder
  automatische Mails noch Agenten-Antworten an den Absender gehen, nur interne
  Notizen.
- **Auswertung der HTTP-Fehlermails:** Team- und Management-Dashboard zeigen
  die Fehlermails der letzten 30 Tage nach 4xx/5xx, offenen Tickets und
  Statuscode; die Kachel öffnet die gefilterte Ticketliste.

### Geändert

- Migration ergänzt die Filtereinstellungen je Team und den Statuscode am
  Ticket (`/admin/system/migrate` nach dem Update ausführen).

## [0.14.0] - 2026-10-17

### Hinzugefügt

- **Kundenmails für API-Tickets:** Je API-Key lässt sich eine Mailbox des Teams
  wählen (Standard: erste aktive Mailbox). Per REST-API angelegte Tickets
  erhalten darüber Eingangsbestätigung, „Problem behoben“, Statusmails und die
  Antworten der Agenten; Kundenantworten landen im Ticket.
- **Statusabfrage per REST-API:** `GET /api/v1/tickets/{id}` liefert Status,
  Statustext und Zeitstempel eines Tickets des eigenen Teams.

### Geändert

- Bestehende API-Keys erhalten per Migration die erste aktive Mailbox ihres
  Teams und – bei freigeschalteter REST-API – das Recht zur Statusabfrage.

## [0.13.1] - 2026-10-17

### Behoben

- In der Ticketansicht erschienen Zeilenumbrüche doppelt (besonders bei
  API-Tickets, aber auch bei Antworten und E-Mails).

### Sicherheit

- Das HTML eingehender E-Mails wird vor der Anzeige gefiltert: Skripte,
  Event-Handler, `javascript:`-Links und externe Bilder werden entfernt.
  Zuvor konnte eine präparierte E-Mail Skriptcode im Browser von Agenten
  ausführen. Bitte zeitnah aktualisieren.

## [0.13.0] - 2026-10-17

### Hinzugefügt

- Neues Recht `team.auto_mails.manage`: Administratoren bearbeiten die
  automatischen E-Mails jedes Teams zentral und legen je Team fest, ob dessen
  Team-Admins die Seite sehen und bearbeiten dürfen (Standard: ja).

### Geändert

- Ist der Zugriff für Team-Admins abgeschaltet, verschwindet die Seite
  „Automatische E-Mails“ aus ihren Team-Einstellungen. Die bisherige
  Nur-Lese-Ansicht über `team.manage` entfällt.

## [0.12.1] - 2026-10-17

### Geändert

- Nach jedem Speichern, Anlegen oder Hinzufügen erscheint oben kurz der Hinweis
  „Daten gespeichert“ bzw. bei Eingabe-, Rechte- oder Serverfehlern ein roter
  Hinweis „Nicht gespeichert“. Der Hinweis nimmt keinen Fokus, man kann
  weitertippen.

## [0.12.0] - 2026-10-17

### Hinzugefügt

- **Automatische Kundenmails** für E-Mail-Tickets, Texte je Team unter
  Einstellungen → Automatische E-Mails anpassbar:
  - Eingangsbestätigung, sobald aus einer Kundenmail ein neues Ticket entsteht
    (standardmäßig an),
  - „Problem behoben“, sobald ein Ticket geschlossen wird (standardmäßig an),
  - Mail bei jedem Statuswechsel – nur wenn Team und Kunde sie aktiviert haben
    (standardmäßig aus).
- Je Kunde lassen sich die automatischen Mails in der Kundenverwaltung einzeln
  an- und abhaken, je Ticket in der Seitenleiste ganz abschalten.
- Neue Platzhalter `{requester_name}`, `{ticket_subject}` und `{ticket_status}`.

### Geändert

- Automatische Mails erscheinen im Ticketverlauf und sind gegen
  Abwesenheitsnotizen gekennzeichnet (`Auto-Submitted`); Absender wie
  `noreply@` erhalten keine Eingangsbestätigung.
- Die DSGVO-Anonymisierung entfernt auch die automatischen Mails eines Tickets.

## [0.11.0] - 2026-10-16

### Hinzugefügt

- **E-Mail-Layout:** Mailvorschau als Modal mit Absender, Empfänger und Betreff
  sowie Umschalter zwischen Desktop- und Mobilansicht.
- Platzhalter (`{agent_name}`, `{team_name}`, `{mailbox_email}`, `{ticket_id}`)
  funktionieren jetzt auch in Kopf- und Fußzeile des E-Mail-Layouts.
- Platzhalter lassen sich auch im Text einzelner Antworten verwenden; sie werden
  beim Senden ersetzt und so gespeichert, wie der Kunde sie erhält.

### Behoben

- Das Dashboard zeigt geschlossene Tickets nicht mehr bis zum nächsten
  stündlichen Lauf als offen an.

## [0.10.2] - 2026-10-15

### Geändert

- In der Ticketliste steht hinter „Alle“ und „Mir zugewiesen“ die Anzahl der
  Tickets, passend zum gewählten Status- und Teamfilter.

## [0.10.1] - 2026-10-15

### Behoben

- Der Hinweis „Datensicherung fällig“ erscheint nach einer erstellten Sicherung
  erst im nächsten 7-Tage-Intervall wieder, auch wenn die Sicherung danach vom
  Server gelöscht wurde.

## [0.10.0] - 2026-10-15

### Hinzugefügt

- Neue Seite **Administration → Datensicherung**: Datenbank als AES-256-
  verschlüsselte ZIP-Datei mit separater Passwort-Datei herunterladen und aus
  beiden Dateien wieder zurückspielen (ohne Shell, ohne mysqldump).
- Zeitstempel der letzten Sicherung; Administratoren sehen oben auf jeder Seite
  einen Hinweis, wenn die letzte Sicherung älter als 7 Tage ist oder fehlt.
- Optionale tägliche Sicherung per Cron oder Web-Cron in ein einstellbares
  Server-Verzeichnis, ältere Sicherungen werden nach einstellbarer Anzahl gelöscht.

## [0.9.7] - 2026-10-15

### Hinzugefügt

- Wurde ein Postfach länger als 5 Minuten nicht abgerufen (etwa weil der Cron
  ausbleibt), ruft das Öffnen der Ticketliste es im Hintergrund ab – höchstens
  alle 5 Minuten je Postfach.

## [0.9.6] - 2026-10-15

### Hinzugefügt

- Mitarbeiter legen Wissensartikel direkt aus dem Ticket an („+ Artikel“ in der
  Seitenleiste, Dialog mit „Speichern“ und „Abbrechen“). Neues Recht
  `kb.articles.create`, für die Rolle „agent“ voreingestellt; ohne
  `kb.articles.manage` werden Artikel intern angelegt. Nach dem Update unter
  Administration → System die ausstehende Migration ausführen.

### Geändert

- Der Bereich „KI-Assistent“ im Ticket wird ausgeblendet, solange kein
  KI-Provider eingerichtet oder das Monatsbudget aufgebraucht ist.

## [0.9.5] - 2026-10-15

### Geändert

- Die Ticketliste lässt sich nach Zuweisung („Alle“, „Mir zugewiesen“) und
  zusätzlich nach Status („Unerledigt“, „Offen“, „In Bearbeitung“, „Wartend“,
  „Geschlossen“) filtern; beide Filter sind kombinierbar und werden pro Nutzer
  gespeichert.

## [0.9.4] - 2026-10-15

### Hinzugefügt

- Neuer Ticketstatus „In Bearbeitung“ zwischen „Offen“ und „Wartend“, auch als
  Filter in der Ticketliste. WhatsApp-Nachrichten werden solchen Tickets weiter
  zugeordnet.

### Geändert

- Kontaktdaten des Kunden werden im Ticket in einem Dialog mit „Speichern“ und
  „Abbrechen“ bearbeitet statt direkt in der Seitenleiste.

## [0.9.3] - 2026-10-06

### Geändert

- Beim Öffnen eines Tickets steht der Cursor direkt im Antwortfeld.
- Status, Priorität, Team und Bearbeiter in der Ticket-Seitenleiste werden
  sofort gespeichert; der Button „Übernehmen“ entfällt. Beim Teamwechsel wird
  ein Bearbeiter, der nicht zum neuen Team gehört, entfernt.

## [0.9.2] - 2026-10-01

### Behoben

- Die Filter- und Sortier-Schaltflächen der Ticketliste brechen bei schmaler
  Spalte in die nächste Zeile um, statt horizontal zu scrollen.

## [0.9.1] - 2026-09-30

### Geändert

- Sicherheitsabfragen (z. B. Löschen, Stornieren, Update installieren,
  Datenbank-Migrationen ausführen) erscheinen als Dialog im Seitendesign
  statt als Browser-Popup.
- Die Techniker-App meldet fehlende Angaben bei Unterschrift und Lieferschein
  per Hinweis-Dialog statt Browser-Popup.

## [0.9.0] - 2026-09-30

### Hinzugefügt

- Tickets beim Öffnen automatisch zuweisen: Ist die Option in den
  Team-Einstellungen eingeschaltet, wird ein offenes, noch niemandem
  zugewiesenes Ticket dem Teammitglied zugewiesen, das es öffnet. Bereits
  zugewiesene und geschlossene Tickets bleiben unverändert. Nur Team-Admins
  können die Option ändern.

### Behoben

- Die Aktionen der Einsatzkarten im Dispatcher-Board laufen in schmalen
  Spalten nicht mehr über den Rand.

## [0.8.0] - 2026-09-29

### Hinzugefügt

- Ohne Reverb-Server (z. B. auf Webhosting ohne Shell) aktualisiert sich der
  Team-Chat alle 5 Sekunden, und im Ticket ist per Polling sichtbar, wer es
  gerade ebenfalls geöffnet hat.

### Geändert

- Die Reverb-Zugangsdaten werden zur Laufzeit aus der `.env` gelesen statt
  beim Frontend-Build eingebaut. Echtzeit funktioniert damit auch mit dem
  Release-Archiv; die Variablen `VITE_REVERB_*` entfallen.

### Behoben

- Ohne konfigurierten Reverb-Server schlug jede Chat-Nachricht als
  Hintergrund-Job fehl (Broadcast an einen nicht vorhandenen Server) und
  landete in den fehlgeschlagenen Jobs.

## [0.7.4] - 2026-09-29

### Behoben

- Custovis lief intern in UTC. Dadurch zeigte die Techniker-App Einsätze
  ein bis zwei Stunden später an als das Dispatcher-Board, und Zeitangaben,
  Geschäftszeiten und SLA-Fristen waren gegenüber der Ortszeit verschoben.
  Die Zeitzone ist jetzt über `APP_TIMEZONE` einstellbar (Standard
  `Europe/Berlin`). Bestehende Zeitstempel werden beim Datenbank-Update
  sommerzeitgenau umgerechnet, von Hand eingegebene Einsatz- und
  Change-Zeitfenster bleiben unverändert.

## [0.7.3] - 2026-09-29

### Behoben

- Die Karte in der Einsatzplanung wurde nicht angezeigt, wenn kein
  Reverb-Key konfiguriert war (so auch im Release-Archiv). Ohne Key
  startet Custovis jetzt einfach ohne Echtzeit-Verbindung, statt das
  gesamte Frontend-Skript abzubrechen.

## [0.7.2] - 2026-09-29

### Geändert

- Interne Dokumentation (`docs/`) ist nicht mehr Teil des Repositorys und
  des Release-Archivs. Die README verweist nicht mehr darauf.

## [0.7.1] - 2026-09-29

### Sicherheit

- Server-URLs von ERP-Connector und eigener GitLab-Instanz dürfen nicht mehr
  auf interne Adressen zeigen (Loopback, private Netze, Cloud-Metadaten,
  IPv4 und IPv6). Geprüft wird bei der Eingabe und erneut vor jeder Anfrage.
  ERP- und GitLab-Anfragen folgen keinen Weiterleitungen mehr; eine
  ERP-URL muss daher direkt auf die API zeigen.

## [0.7.0] - 2026-09-29

### Hinzugefügt

- GitLab-Issue-Import mit eigener GitLab-Instanz: Je Verbindung lässt sich
  optional eine GitLab-Server-URL hinterlegen (leer = gitlab.com). Die
  Abfragen folgen keinen Weiterleitungen, damit das Token nicht an fremde
  Hosts gelangt. Schema-Update: Spalte `git_issue_connections.base_url`.
- KI-Jobs werden jetzt ausgelöst: Triage und ähnliche Tickets laufen bei
  neuen Tickets, Zusammenfassung und Antwortvorschlag auf Knopfdruck im
  Ticket.
- Die Team-Einstellungen zeigen je WhatsApp-Konto die Callback-URL für den
  Webhook.
- Die Kachel „Offene Tickets“ im Team-Dashboard führt zur gefilterten
  Ticketliste. Das Management-Dashboard verlinkt auf die unerledigten
  Tickets und auf die einzelnen Teams.

### Behoben

- Der Polling-Modus des Git-Issue-Imports brach mit einem Fatal Error ab
  (Namenskonflikt mit dem Queue-Trait) und hat deshalb nie Issues abgerufen.
- Die KI-Triage hebt die Priorität nur noch an, statt sie zu überschreiben.
- Ähnliche Tickets werden nur noch innerhalb des eigenen Teams gesucht.

### Geändert

- Die Hilfe beschreibt KI-Assistent und WhatsApp-Webhook als
  Schritt-für-Schritt-Anleitung.

## [0.6.0] - 2026-09-28

### Hinzugefügt

- Die Filtereinstellungen der Ticketliste (Status-Filter, „Nur ungelesene“,
  Sortierfeld und -richtung) werden je Nutzer gespeichert, sobald sie sich
  ändern, und beim nächsten Öffnen wiederhergestellt. Schema-Update: Spalte
  `users.ticket_filters`.
- Beim Installieren eines Programm-Updates unter „Administration → System“
  zeigt die Schaltfläche einen Lade-Spinner, bis das Update abgeschlossen ist.

## [0.5.0] - 2026-09-28

### Hinzugefügt

- Spamfilter: Die Schaltfläche „Spam“ in E-Mail-Tickets sperrt wahlweise die
  Absenderadresse oder die ganze Domain (inkl. Subdomains) für das Team. Das
  Ticket und künftige Mails dieses Absenders landen ohne Benachrichtigung im
  neuen Spam-Ordner unter „Administration → Spam“ (Berechtigung
  `spam.manage`). Dort lassen sich Tickets freigeben oder löschen und Sperren
  aufheben; Spam wird nach 30 Tagen automatisch gelöscht (`spam:prune`,
  täglich). Schema-Update: Spalte `tickets.spam_at`, Tabelle `spam_rules`.

## [0.4.1] - 2026-09-28

### Geändert

- Die Hilfe beschreibt die neue Dashboard-Startseite des Agent-Bereichs
  (Themen „Erste Schritte“ und „Team-Dashboard“).

## [0.4.0] - 2026-09-28

### Hinzugefügt

- Ungelesene Nachrichten werden je Agent gekennzeichnet (Punkt und fetter
  Betreff in der Ticketliste, „Neu“ im Verlauf). Dazu kommen der Filter
  „Nur ungelesene“ sowie „Als ungelesen markieren“ und „Alle als gelesen
  markieren“. Schema-Update: neue Tabelle `ticket_read_states`.
- Die Reihenfolge des Ticketverlaufs lässt sich umschalten. Standardmäßig
  steht die neueste Nachricht oben, per Schaltfläche geht es auf „neueste
  unten“.

### Geändert

- Der Agent-Bereich startet mit dem Dashboard: Unter `/agent` stehen die
  Dashboards aller eigenen Teams untereinander. Die Ticketliste liegt jetzt
  unter `/agent/tickets`. Ohne Team oder ohne Reporting-Modul geht es direkt
  zur Ticketliste.

### Behoben

- Ticket-Antworten senden die gespeicherte Message-ID samt `References` und
  `In-Reply-To`, sodass Kundenantworten wieder im richtigen Ticket landen.
  Die Zuordnung über `[Ticket #N]` im Betreff greift nur noch für den
  Anfragenden, fremde Ticketnummern erscheinen nicht mehr im Betreff.

## [0.3.1] - 2026-09-28

### Geändert

- Keine funktionalen Änderungen gegenüber 0.3.0; Release zum Prüfen der
  Update-Funktion (Hinweis und Ein-Klick-Update).

## [0.3.0] - 2026-09-28

### Hinzugefügt

- Rechnungsmodul (Modul `invoicing`, Permission `invoices.manage`):
  Einzel- und Sammelrechnungen aus erfassten Ticket-Zeiten und freien
  Positionen, fortlaufende Nummern je Jahr, E-Rechnung als XRechnung 3.0 und
  ZUGFeRD-PDF/A-3 (EN 16931), Storno per Stornorechnung, Versand per E-Mail.
  Rechnungseinstellungen unter „Administration“; Kunden erhalten Firma, Land,
  USt-IdNr. und Leitweg-ID. Die DSGVO-Auskunft enthält Rechnungen.
- Zeiterfassung an Tickets (Modul `time-tracking`, Permission `time.track`):
  manuelle Buchung oder Start/Stopp-Timer, abrechenbar oder intern.
- SLA je Kunde mit Vorrang vor der Team-SLA (Administration → SLA).
- Priorität „Notfall“ mit rot umrahmter Kennzeichnung und Prioritätsstreifen
  in der Ticketliste.
- Priorität aus eingehenden Mails (`X-Priority`, `Importance`,
  `Priority: urgent`) wird übernommen.
- Telefon, Mobil, Adresse und interne Notizen für Kunden; Anzeige und Pflege
  fehlender Kontaktdaten direkt im Ticket über den Info-Knopf.
- E-Mail-Layout und Signatur je Team (Akzentfarbe, Schrift, Logo, Kopf- und
  Fußzeile) mit Live-Vorschau.
- Versionsnummer unten links in allen Bereichen.

### Geändert

- Tickets derselben E-Mail-Adresse werden immer demselben Kunden zugeordnet
  (Adresse normalisiert, Alt-Tickets per Migration nachträglich zugeordnet).
- Der Hinweis auf eine neue Version erscheint für Admins mit
  `system.maintain` auf allen internen Seiten, nicht nur im Adminbereich.

### Behoben

- Ticket-Antworten werden zuverlässig über die Team-Mailbox versendet.
- Der Web-Cron-Worker stoppt nicht mehr vor dem ersten Job am Speicherlimit.

## [0.2.0] - 2026-09-26

### Hinzugefügt

- Hilfebereich unter `/agent/help` (Link „Hilfe“ im Konto-Menü) mit einer
  Schritt-für-Schritt-Anleitung je Funktionsbereich. Angezeigt werden nur
  Themen, deren Modul und Berechtigung der Nutzer hat.
- Anleitungen zur Bedienung des Kundenportals unter `/portal/help` (auch ohne
  Anmeldung erreichbar, verlinkt in der Portal-Navigation und auf der
  Anmeldeseite).
- E-Mail-Benachrichtigung bei neuen Tickets, von jedem Nutzer selbst unter
  „Kontosicherheit → Benachrichtigungen“ ein- und ausschaltbar (standardmäßig
  aus). Benachrichtigt werden aktive Mitglieder des Ticket-Teams; die Mail
  enthält nur Betreff, Priorität und Link, keine Kundendaten. Versand über den
  Standard-Mailer (`MAIL_*` in der `.env`) und die Queue `notifications`.
- Update-Prüfung: Custovis fragt täglich (Web-Cron) bzw. per Button unter
  „Administration → System“ das neueste GitHub-Release ab und zeigt Admins mit
  `system.maintain` im Adminbereich einen Hinweis. Das Update lässt sich mit
  einem Klick installieren: Release-Archiv laden, SHA-256-Prüfsumme prüfen,
  Programmdateien ersetzen (ohne `.env` und `storage/`), Migrationen ausführen.
  Repository über `CUSTOVIS_UPDATE_REPOSITORY` änderbar.

## [0.1.0] - 2026-09-25

Erste öffentliche Version.

### Hinzugefügt

- Betrieb einer Installation unter mehreren Domains: zusätzliche Hosts in
  `APP_HOSTS`, Host-Prüfung gegen Host-Header-Injection, Passkeys werden je
  Domain gebunden, Canonical-Links zeigen auf `APP_URL`; `.htaccess` im
  Projektordner für Hoster, die das Document-Root nicht auf `public/`
  setzen lassen.
- Issue-Vorlage für Fehlermeldungen und vertraulicher Meldeweg für
  Sicherheitslücken (`SECURITY.md`).
- Modulverwaltung unter `/admin/modules` (Permission `modules.manage`):
  Module global an-/abschalten und optional auf Rollen oder einzelne
  Nutzer beschränken; abgeschaltete Module verschwinden aus Navigation,
  Ticket-Sidebar und Portal und liefern 404 (Middleware `module:<slug>`,
  Blade-Direktive `@module`). Neue Module WhatsApp und ERP im Katalog.
  Bestandsschutz: beim Update werden alle bekannten Module aktiviert.
- ITIL-Oberflächen: Ticket-Panel mit Zustandsübergängen aus der
  State-Machine (CAB-Zustände nur über den Freigabe-Workflow),
  Incident-Auswirkung/-Dringlichkeit, Problem-Ursache, Change-Typ/-Risiko/
  -Zeitfenster, CAB-Anfrage und CI-Zuordnung; Freigabe-Eingang
  `/agent/approvals` mit Kommentar; SLA-Ziele und Geschäftszeiten je Team
  unter `/admin/sla` (Fristen laufen jetzt in Geschäftszeiten, ohne
  Einträge weiter 24/7); CMDB-Verwaltung unter `/admin/cmdb`; Permissions
  `changes.approve`, `sla.manage`, `cmdb.manage`.
- Kundenverwaltung unter `/admin/customers` (Permission
  `customers.manage`): Suche, Anlage, Bearbeitung, Portal-Zugang sperren
  (laufende Sitzungen enden), Einladungslink zum Setzen des Passworts,
  automatische Zuordnung bestehender Tickets gleicher E-Mail; im Portal
  „Passwort vergessen“ mit neutraler Antwort und Rate-Limit; Audit-Log
  ohne personenbezogene Daten.
- Ticket-Workspace: Status, Priorität, Team und Bearbeiter direkt in der
  Sidebar ändern (nur eigene Teams, Bearbeiter nur aus dem Ticket-Team,
  auditiert), „Neues Ticket“ für telefonische/persönliche Anfragen
  (Quelle `manual`, ITIL-Typen mit Startzustand), Filter „Mir
  zugewiesen“, Textbaustein-Verwaltung je Team unter
  `/agent/team/{team}/settings/canned-responses`.
- Nutzer-, Team- und Rollenverwaltung unter `/admin/users`, `/admin/teams`,
  `/admin/roles`: Nutzer anlegen mit Einladungslink (Passwort setzt der
  Nutzer selbst), bearbeiten, deaktivieren statt löschen (Sitzungen und
  API-Tokens enden sofort), 2FA-Notfall-Reset; Teams mit Mitgliedern und
  Team-Rollen; Rollen-/Berechtigungsmatrix (`system_admin` geschützt);
  Schutz vor Aussperren des letzten System-Admins; „Passwort vergessen“
  für Agenten; alle Änderungen im Audit-Log.
- Startseite `/` mit Einstieg in Kundenportal, Hilfe-Artikel und
  Mitarbeiter-Login (Meta-Description, JSON-LD, Weiterleitung
  angemeldeter Nutzer), Konto-Menü mit Kontosicherheit, Bereichswechsel
  und Abmelden in Agenten- und Admin-Bereich, rechteabhängige
  Admin-Navigation (`AdminNavigation`), mobile Navigation im
  Agenten-Bereich, Team-Einstellungsübersicht
  `/agent/team/{team}/settings` für Team-Admins.
- Veröffentlichung: Web-Installer unter `/install` für FTP/SFTP-Hosting
  (läuft ohne `APP_KEY`/Session, prüft Systemvoraussetzungen und
  Datenbank, schreibt `.env` mit Schutz gegen Zeilen-Injection, legt den
  ersten Admin an, optional Demo-Daten; danach durch
  `storage/installed.lock` gesperrt und auf Systemen mit vorhandenen
  Benutzern nie erreichbar), `php artisan custovis:install` für Hosts mit
  Shell, Schema-Updates ohne Shell unter `/admin/system/migrate`
  (Permission `system.maintain`), `DemoSeeder` für ein vorführbares
  System, GitHub-Actions-CI (Tests auf PHP 8.2–8.4, Pint, `composer
  audit`) und Release-Workflow mit upload-fertigem Archiv.
- Compliance-Härtung: 2FA-Pflicht für Agenten/Admins in Produktion
  (Einrichtung unter `/account/security`, Abschalten gesperrt, optional nur
  lokal/Test oder mit `CUSTOVIS_DEV_MODE`), `Auditable`-Trait mit
  Feld-Whitelist auf sicherheitsrelevanten Modellen (Secrets nur als
  „geändert"), DSGVO-Auskunft und -Anonymisierung
  (`gdpr:export-customer-data`, `gdpr:anonymize-customer`, bedienbar unter
  `/admin/compliance`), konfigurierbare Aufbewahrungsfristen für
  Team-Chat, Audit-Log und geschlossene Tickets (`retention:apply`),
  Compliance-Dokumentation unter `docs/compliance/`.
- ERP-Kundendaten-Anbindung (read-only): Agenten mit `erp.customer.view`
  laden in der Ticket-Sidebar per Klick Kundendaten aus Odoo (JSON-RPC)
  oder Shopware 6 (Admin-API, OAuth2) – nur für Mitglieder des
  Ticket-Teams, nur die je Verbindung freigegebenen Felder, kein Import
  (5 Minuten Cache). Team-Admins verwalten Verbindungen unter
  `/agent/team/{team}/settings/erp` (verschlüsselte Zugangsdaten,
  Rotation, nur HTTPS). 5 s Timeout und Circuit-Breaker (nach 3 Fehlern
  5 Minuten Pause), Audit-Log je Abruf ohne Kundendaten, Permissions
  `erp.customer.view`/`team.erp.manage`, AVV-/TOM-Hinweise unter
  `docs/compliance/erp-integration.md`.
- Techniker-Einsatzplanung: Technikerverwaltung unter `/admin/technicians`
  (Profile mit Heimatstandort, Skills mit Level, Schichten, Abwesenheiten,
  Einwilligung zur Standortübermittlung), Checklisten-Vorlagen unter
  `/admin/checklists`, Einsatztermine (`service_appointments`, State-Machine
  Vorgeschlagen → Geplant → Unterwegs → Vor Ort → Abgeschlossen/Storniert),
  Dispatcher-Board `/agent/dispatch` mit Drag & Drop, Karte (Leaflet, über
  Vite gebündelt) und regelbasierter Zuweisungs-Engine (Skill, Team,
  Distanz, Verfügbarkeit, SLA-Risiko-Hinweis), `RoutingService` für
  selbst gehostetes OSRM/Nominatim mit plausibilisierten Antworten und
  Luftlinien-Fallback, Offline-fähige Techniker-PWA `/field` (Service
  Worker, IndexedDB-Warteschlange, Sync über `field-sync`-Queue,
  idempotent, Server gewinnt bei Statuskonflikten) mit Checkliste,
  Unterschrift, Materialerfassung und Warenauslieferung inkl.
  Empfangsbestätigung und Lieferschein-PDF am Ticket, opt-in GPS-Log mit
  Löschfrist (`field:prune-locations`). Neue Rolle `technician`.
- Globale MCP-API für KI-Telefonassistenten (`POST /mcp`, offizielles
  `laravel/mcp`, Streamable HTTP): Tools `create_ticket` (Idempotenz über
  Call-ID), `search_tickets` (Cursor-Paginierung), `get_ticket_status`,
  `add_call_note`, `search_knowledge_base` (nur freigegebene Kategorien
  inkl. Unterkategorien, fail-closed über `api_client_kb_categories`).
  Team immer aus dem API-Key, Autorisierung bei jedem Tool-Aufruf,
  strukturierte Fehlerklassen, Audit-Log je Aufruf, 60 Aufrufe/Minute je
  Key über alle Tools, Health-Check `GET /mcp/health`. API-Keys erhalten
  getrennte Abilities für REST (`tickets.create`) und MCP
  (`mcp.tools.use`). Doku: `docs/mcp-integration.md`.
- Self-Service-Portal unter `/portal` (Guard `customer`, eigener
  rate-limitierter Login): `CustomerOwnedScope` (per Middleware, auch für
  Livewire-Updates, vor dem Route-Model-Binding) zeigt nur eigene Tickets,
  `TicketPolicy` als zweite Absicherung, Status-Timeline ohne interne
  Notizen, Antworten öffnen geschlossene Tickets wieder, neue Anfragen aus
  dem Service-Katalog (nur aktive Einträge), Suche in öffentlichen
  KB-Artikeln mit Feedback-Widget.
- Interner Team-Chat: Kanaltypen Team/Global/Ticket (`chat_channels`)
  plus 1:1-Direktnachrichten (`chat_direct_threads`), Zugriff zentral
  über `ChatAccess` (abgeleitet aus Teamzugehörigkeit/Ticket-Team, kein
  kopierter Mitglieder-Stand), Echtzeit über Reverb (Private Channels,
  nur IDs im Payload) mit Polling-Fallback, Ungelesen-Zähler
  (`chat_read_states`) mit Badge in der Navigation, Dateianhänge über den
  `AttachmentService`, Ticket-Chat getrennt von der Ticket-Historie,
  `chat.global.post` für Schreibrecht im Firmen-Chat, opt-in
  Aufbewahrungsfrist (`chat:prune`, Setting `chat.retention_days`).
- Knowledge Base: Kategorien-Baum (`knowledge_base_categories`),
  Markdown-Artikel mit Sichtbarkeit intern/öffentlich, Versionierung
  (`knowledge_base_article_versions`, jede Veröffentlichung = neue
  Version, Diff-Ansicht und Rollback als neue Version), MySQL-Volltextsuche
  (LIKE-Fallback auf SQLite), anonymes Feedback-Widget
  (`knowledge_base_article_feedback`, Aggregat im Management-Dashboard),
  Ticket-Verknüpfung (Artikel in Antwort einfügen, „gelöst mit Artikel"
  über `tickets.resolved_with_article_id`), Admin-UI unter
  `/admin/knowledge-base`, Agenten-Ansicht unter `/agent/kb`,
  Permissions `kb.articles.view`/`kb.articles.manage`/`kb.categories.manage`.
- Dashboards: `dashboard_snapshots` (stündlich per
  `dashboards:refresh-snapshots` aktualisiert), Management-Dashboard
  unter `/admin/dashboard` (Permission `dashboard.management.view`,
  KPIs über alle Teams), Team-Dashboard unter
  `/agent/team/{team}/dashboard` (`TeamPolicy::viewDashboard`, nur
  eigenes Team) mit gemeinsamen Kachel-Komponenten.
- Theme-System: `themes`-Registry (`ThemeServiceProvider` scannt
  `resources/themes/<slug>/theme.json`, Whitelist-Validierung der
  CSS-Variablen, fehlerhafte Themes werden geloggt und übersprungen),
  Default-Theme „Musterlayout", gemeinsames Basis-Layout
  (`<x-layouts.app>`) mit `data-theme` für `/agent`, `/admin` und
  `/portal`, Admin-UI unter `/admin/settings/theme` (Permission
  `system.settings.manage`, Audit-Log je Wechsel), Key-Value-Tabelle
  `settings`.
- KI-Layer: austauschbare Provider-Architektur (`AiProviderInterface`,
  OpenAI/Anthropic/Ollama/Custom-Endpoint-Adapter), `ai_settings`
  (Provider je Team+Anwendungsfall, `.env`-Fallback, PII-Redaction-
  Option), Queue-Jobs in `ai-processing` (`AutoTriageJob`,
  `SummarizeTicketJob`, `SuggestReplyJob`, `FindSimilarTicketsJob` mit
  Kosinus-Ähnlichkeit über `ticket_embeddings`, keine Vektor-DB nötig),
  Kostenkontrolle (`ai_usage_logs`, `ai_budgets` je Team), Team-Admin-UI
  unter `/agent/team/{team}/settings/ai`.
- ITIL-Erweiterung: Typ-Erweiterungstabellen (`ticket_incidents`,
  `ticket_problems`, `ticket_changes`, `ticket_service_requests`) mit
  State-Machines (`spatie/laravel-model-states`), CAB-Workflow
  (`cab_approvals`, `ChangeApprovalService`, Regel: Einstimmigkeit),
  SLA-Engine (`sla_policies`, `business_hours`, `TicketObserver`
  berechnet Deadlines bei Ticket-Erstellung, `sla:check-breaches`
  alle 5 Minuten), Service-Katalog (`service_catalog_items`,
  Admin-UI, `ServiceCatalogService` erzeugt typisierte Tickets),
  minimale CMDB (`cmdb_configuration_items`, `cmdb_ci_relations`,
  `ticket_configuration_items`-Zuordnung).
- WhatsApp-Business-Anbindung (Meta Cloud API direkt, kein BSP):
  `whatsapp_accounts`/`whatsapp_templates`, Webhook mit Verify-Handshake
  und `X-Hub-Signature-256`-Prüfung, „ein Chat = ein Ticket"
  (Zuordnung über `whatsapp_account_id`+Telefonnummer, automatisches
  Reopen statt neuem Ticket), 24-Stunden-Regel (Freitext nur innerhalb
  des Fensters, danach Pflicht zu genehmigten Templates), Team-Admin-UI
  unter `/agent/team/{team}/settings/whatsapp` inkl. Verbindungstest.
- Externe Ticket-Anlage-API (`POST /api/v1/tickets`, Sanctum-Guard,
  Ability `tickets.create`, 60 Anfragen/Minute je Token), teamverwaltete
  API-Keys (`api_clients`) mit Team-Admin-UI unter
  `/agent/team/{team}/settings/api-keys` (System-Admin sieht nur lesend).
- GitHub-/GitLab-Issue-Import (`git_issue_connections`): Webhook-Endpunkte
  mit Signaturprüfung (HMAC-SHA256 bzw. Shared-Token) und
  Polling-Fallback (`SyncGitIssuesJob`, Queue `git-sync`, alle 5 Minuten),
  Dedup über `tickets.external_ref` bzw. `ticket_messages.message_id`,
  Team-Admin-UI unter `/agent/team/{team}/settings/git-issues`.
- `audit_logs` (polymorph) für API-Key- und Git-Issue-Connection-
  Erstellung/-Widerruf.
- Ticket-Kern: `tickets`/`ticket_messages`/`ticket_attachments`, Mailbox-
  Verwaltung (`mailboxes`, Admin-UI unter `/admin/mailboxes`), IMAP-Abruf
  (`FetchMailboxJob`, `webklex/laravel-imap`, minütlicher Scheduler je
  aktiver Mailbox), Mail-Versand (`MailSenderService`,
  `SendTicketReplyJob`), gemeinsamer `AttachmentService`.
- Agenten-Arbeitsbereich unter `/agent` (Livewire, Master-Detail-Split,
  öffentliche Antwort vs. interne Notiz, Textbausteine (`canned_responses`),
  Kunden-/Metadaten-Sidebar mit Tags, Farbpalette/Font aus der
  UI-Layoutvorlage übernommen), Login-View für den `web`-Guard.
- Collision Detection über Laravel Reverb (Presence-Channel je Ticket).
- Laravel-12-Projekt-Grundgerüst.
- Auth-Grundgerüst: Fortify + Sanctum, Guards `web`/`customer`/`sanctum`.
- Team-/Rechte-Grundgerüst (`teams`, `team_user`, `spatie/laravel-permission`).
- Modul-Registry (`modules`, `module_user`, `module_role`, `ModuleServiceProvider`)
  mit Platzhaltern für alle geplanten Module.
- Repo-Grundgerüst (README, CHANGELOG, LICENSE, `.env.example`).

### Sicherheit

- Öffentliche Selbstregistrierung (`POST /register`) deaktiviert – bisher
  konnte sich jeder ein Agenten-Konto anlegen.
- Agenten sehen und bearbeiten nur noch Tickets ihrer Teams bzw. ihnen
  zugewiesene Tickets (`TicketPolicy`, `Ticket::visibleTo`); Vollzugriff
  nur mit `tickets.view.all`. Gilt auch für Collision-Presence-Channel und
  KB-Panel.
- Zugangsdaten-Felder zusätzlich per `$hidden` von jeder Serialisierung
  ausgeschlossen; Berechtigungsprüfung im Service-Katalog auch je Aktion.
