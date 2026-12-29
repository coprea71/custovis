<?php

namespace App\Jobs;

use App\Jobs\Middleware\ScrubDatabaseErrors;
use App\Models\TicketMessage;
use App\Services\MailSenderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendTicketReplyJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public TicketMessage $message)
    {
        $this->onQueue('mail-send');
    }

    /** @return array<int, object> */
    public function middleware(): array
    {
        return [new ScrubDatabaseErrors];
    }

    public function handle(MailSenderService $mailSender): void
    {
        $mailSender->sendTicketReply($this->message);
    }
}
