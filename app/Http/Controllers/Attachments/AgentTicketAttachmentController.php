<?php

namespace App\Http\Controllers\Attachments;

use App\Http\Controllers\Controller;
use App\Models\TicketAttachment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AgentTicketAttachmentController extends Controller
{
    public function __invoke(TicketAttachment $attachment): StreamedResponse
    {
        // Spam tickets are hidden by NotSpamScope, so the relation is null for them.
        $ticket = $attachment->message?->ticket;
        abort_unless($ticket && Gate::allows('view', $ticket), 404);

        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }
}
