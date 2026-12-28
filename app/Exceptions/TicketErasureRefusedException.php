<?php

namespace App\Exceptions;

use RuntimeException;

class TicketErasureRefusedException extends RuntimeException
{
    private const MESSAGES = [
        'moved' => 'Ticket wurde in ein anderes Team verschoben.',
        'source' => 'Nur per API angelegte Tickets lassen sich per API löschen.',
        'merged' => 'Ticket ist mit Tickets anderer Absender oder Teams zusammengeführt.',
        'time_entries' => 'Zum Ticket sind Arbeitszeiten erfasst.',
        'appointments' => 'Zum Ticket gibt es Einsatztermine.',
        'invoiced' => 'Das Ticket ist Teil einer Rechnung.',
    ];

    public function __construct(public readonly string $reason)
    {
        parent::__construct(self::MESSAGES[$reason].' Bitte von Hand prüfen.');
    }
}
