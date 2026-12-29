Unter **Administration → Datenschutz** bearbeiten Sie Anfragen betroffener Personen nach DSGVO und legen fest, wie lange Daten aufbewahrt werden.

## Auskunft erteilen (Art. 15 DSGVO)

1. Öffnen Sie **Administration → Datenschutz**.
2. Tragen Sie unter **Kennung** die Kunden-ID, E-Mail-Adresse oder Telefonnummer der Person ein, genau so, wie sie im Ticket gespeichert ist.
3. Klicken Sie auf **Auskunft exportieren (JSON)**. Die Datei enthält alle zu dieser Person gespeicherten Daten: Kundenkonto mit Kontakt- und Rechnungsdaten, Tickets mit öffentlichen Nachrichten und ausgestellte Rechnungen.
4. Senden Sie die Datei auf sicherem Weg an die Person.

## Personenbezogene Daten löschen (Art. 17 DSGVO)

1. Prüfen Sie, ob gesetzliche Aufbewahrungspflichten der Löschung entgegenstehen.
2. Tragen Sie unter **Kennung** die Kennung der Person ein.
3. Wiederholen Sie die Kennung im Feld **Kennung zur Bestätigung wiederholen**.
4. Klicken Sie auf **Anonymisieren** und bestätigen Sie.
5. Name, E-Mail, Telefonnummer, Adresse, Rechnungsdaten, interne Notizen, die Betreffzeilen ihrer Tickets, Unterschriften aus Checklisten und die eingehenden Nachrichten der Person werden ersetzt bzw. geleert, ihre Anhänge gelöscht. Auch Dateien, die der Support an Antworten oder Notizen dieser Tickets gehängt hat, werden gelöscht; Lieferscheine samt Unterschrift des Empfängers bleiben als Nachweis erhalten. Wurden Tickets verschiedener Personen zusammengeführt, trifft die Anonymisierung nur diese Person. Bei Zusammenführungen aus früheren Versionen ist die Herkunft einzelner Nachrichten unbekannt; die betroffenen Ticketnummern werden dann zur Prüfung von Hand angezeigt. **Das lässt sich nicht rückgängig machen.**
6. Ausgestellte Rechnungen bleiben unverändert erhalten. Für sie gilt die gesetzliche Aufbewahrungspflicht von 8 Jahren (§ 14b UStG), die Löschung ist daher nach Art. 17 Abs. 3 lit. b DSGVO ausgeschlossen.

## Aufbewahrungsfristen festlegen

1. Tragen Sie unter **Aufbewahrungsfristen** die Tage ein:
   - **Team-Chat-Nachrichten löschen nach**
   - **Audit-Log-Einträge löschen nach**
   - **Geschlossene Tickets anonymisieren nach**
2. `0` bedeutet unbegrenzt aufbewahren.
3. Klicken Sie auf **Speichern**. Die Fristen werden täglich automatisch angewendet.

## Gut zu wissen

- Stimmen Sie die Fristen mit Ihrer bzw. Ihrem Datenschutzbeauftragten ab und dokumentieren Sie sie im Verzeichnis der Verarbeitungstätigkeiten.
- Die Frist für Techniker-Standortdaten ist fest konfiguriert und wird auf dieser Seite angezeigt.
- Auskünfte und Anonymisierungen werden im Audit-Log protokolliert.
