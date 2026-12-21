<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\SearchKnowledgeBaseUserTool;
use Laravel\Mcp\Server;

/**
 * MCP-Endpunkt für Custovis-Nutzer, die sich per OAuth (bestehendes Konto)
 * mit eigenen KI-Clients verbinden (/mcp/user). Gegenstück zu
 * CustovisServer (/mcp, Team-API-Key für Telefonassistenten): hier wirkt
 * ein eingeloggter Nutzer mit seinen eigenen Rechten, nie ein Team-weiter
 * Schlüssel. Werkzeuge hier dürfen keine personenbezogenen Kundendaten
 * liefern (Tickets, Kontaktdaten) — das bleibt dem /mcp-Pfad vorbehalten.
 */
class CustovisUserServer extends Server
{
    protected string $name = 'Custovis (persönliches Konto)';

    protected string $version = '1.0.0';

    protected string $instructions = <<<'MARKDOWN'
        Zugriff mit den Rechten des angemeldeten Nutzers. Enthält keine
        personenbezogenen Kundendaten (keine Tickets, keine Kontaktdaten).
    MARKDOWN;

    protected array $capabilities = [
        self::CAPABILITY_TOOLS => ['listChanged' => false],
    ];

    protected array $tools = [
        SearchKnowledgeBaseUserTool::class,
    ];
}
