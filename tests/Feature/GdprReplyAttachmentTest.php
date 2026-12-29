<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use App\Models\User;
use App\Services\AttachmentService;
use App\Services\Compliance\GdprService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class GdprReplyAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_file_that_cannot_be_deleted_keeps_its_record(): void
    {
        $team = Team::query()->create(['name' => 'Support', 'slug' => 'support']);
        $ticket = Ticket::query()->create(['team_id' => $team->id, 'source' => 'api', 'subject' => 'X']);
        $message = $ticket->messages()->create(['visibility' => 'public', 'direction' => 'incoming', 'body_text' => 'x']);
        $message->attachments()->create(['disk' => 'local', 'path' => 'a/b.png', 'original_name' => 'b.png', 'size_bytes' => 1]);
        Storage::shouldReceive('disk->delete')->andReturn(false);

        try {
            app(GdprService::class)->anonymizeTicket($ticket);
            $this->fail('A failed deletion must not look like success.');
        } catch (RuntimeException) {
            $this->assertSame(1, TicketAttachment::query()->count());
        }
    }

    public function test_anonymising_deletes_files_the_support_attached(): void
    {
        Storage::fake('local');
        $team = Team::query()->create(['name' => 'Support', 'slug' => 'support']);
        $ticket = Ticket::query()->create(['team_id' => $team->id, 'source' => 'api', 'subject' => 'X', 'requester_email' => 'a@example.com']);
        $agent = User::factory()->create();
        foreach ([TicketMessage::VISIBILITY_PUBLIC, TicketMessage::VISIBILITY_INTERNAL_NOTE] as $visibility) {
            $message = $ticket->messages()->create(['visibility' => $visibility, 'direction' => 'outgoing', 'author_user_id' => $agent->id, 'body_text' => 'Text bleibt']);
            app(AttachmentService::class)->storeUploadedFile($message, UploadedFile::fake()->image("$visibility.png"));
        }
        $paths = TicketAttachment::query()->pluck('path')->all();

        app(GdprService::class)->anonymizeTicket($ticket);

        $this->assertSame(0, TicketAttachment::query()->count());
        Storage::disk('local')->assertMissing($paths);
        $this->assertSame(['Text bleibt', 'Text bleibt'], $ticket->messages()->pluck('body_text')->all());
    }
}
