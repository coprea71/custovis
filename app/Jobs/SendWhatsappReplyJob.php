<?php

namespace App\Jobs;

use App\Jobs\Middleware\ScrubDatabaseErrors;
use App\Models\TicketMessage;
use App\Services\WhatsappMessageSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsappReplyJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public TicketMessage $message)
    {
        $this->onQueue('whatsapp');
    }

    /** @return array<int, object> */
    public function middleware(): array
    {
        return [new ScrubDatabaseErrors];
    }

    public function handle(WhatsappMessageSender $sender): void
    {
        $sender->sendFreeText($this->message);
    }
}
