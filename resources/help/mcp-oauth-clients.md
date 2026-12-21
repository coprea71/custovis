MCP-Clients erlauben einzelnen Nutzern, sich mit ihrem eigenen Custovis-Konto per OAuth an `/mcp/user` anzumelden — zum Beispiel um Claude Desktop oder einen anderen KI-Client mit den eigenen Rechten zu verbinden. Das ist unabhängig vom team-weiten API-Key für Telefonassistenten (siehe „API-Keys & MCP“): dort meldet sich kein einzelner Nutzer an, sondern ein fest hinterlegter Schlüssel.

Es gibt bewusst keine offene Selbstregistrierung: ein Client muss hier erst angelegt werden, bevor sich jemand damit anmelden kann.

## Client anlegen

1. Klicken Sie unter **Administration** auf **MCP-Clients**.
2. Geben Sie unter **Name des Clients** eine Bezeichnung ein, die erkennen lässt, wer ihn nutzt, z. B. „Claude Desktop — Team Support“.
3. Tragen Sie unter **Redirect-URIs** die vom KI-Client vorgegebene Adresse ein (eine pro Zeile, bei mehreren Umgebungen auch mehrere).
4. Klicken Sie auf **Anlegen**.
5. Kopieren Sie die angezeigte **Client-ID** und tragen Sie sie im KI-Client ein. Ein Client-Secret gibt es nicht — der Client authentifiziert sich über PKCE, nichts davon muss geheim gehalten werden.

## Mit einem Nutzerkonto verbinden

1. Der Nutzer trägt im KI-Client die Adresse `/mcp/user` sowie die Client-ID ein.
2. Der KI-Client öffnet die Anmeldeseite von Custovis; der Nutzer meldet sich mit seinem eigenen Konto an (Zwei-Faktor-Authentifizierung muss bestätigt sein).
3. Nach der Zustimmung sieht der Nutzer die Verbindung unter **Kontosicherheit → Verbundene Apps** und kann sie dort jederzeit selbst widerrufen.

## Client widerrufen

1. Klicken Sie unter **MCP-Clients** bei dem betreffenden Client auf **Widerrufen**.
2. Alle damit verbundenen Anmeldungen enden sofort, unabhängig davon, wie viele Nutzer den Client verwendet haben.

## Gut zu wissen

- Zugriff über `/mcp/user` ist auf Funktionen ohne personenbezogene Kundendaten beschränkt (keine Tickets, keine Kontaktdaten) — dafür bleibt der team-weite API-Key zuständig.
- Welche konkrete Funktion ein Nutzer nutzen darf, hängt zusätzlich von seinen Rollen/Berechtigungen ab (siehe „Rollen & Berechtigungen“).
