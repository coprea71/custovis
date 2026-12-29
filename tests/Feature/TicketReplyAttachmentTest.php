<?php

namespace Tests\Feature;

use App\Jobs\SendTicketReplyJob;
use App\Livewire\Agent\TicketWorkspace;
use App\Livewire\Portal\TicketDetail;
use App\Models\Customer;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use App\Models\User;
use App\Services\AttachmentService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\Livewire;
use ReflectionMethod;
use RuntimeException;
use Tests\TestCase;

class TicketReplyAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private User $agent;

    private Customer $customer;

    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        Queue::fake();
        $this->seed(RolesAndPermissionsSeeder::class);
        $team = Team::query()->create(['name' => 'Support', 'slug' => 'support']);
        $this->agent = User::factory()->create();
        $this->agent->assignRole('agent');
        $this->agent->teams()->attach($team, ['role_in_team' => 'agent']);
        $this->customer = Customer::factory()->create();
        $this->ticket = Ticket::query()->create([
            'team_id' => $team->id, 'source' => 'api', 'subject' => 'Drucker',
            'customer_id' => $this->customer->id, 'requester_email' => $this->customer->email,
        ]);
    }

    public function test_agent_reply_stores_the_files_with_the_message(): void
    {
        $this->workspace()->set('replyBody', 'Siehe Anhang')
            ->set($this->files(), [UploadedFile::fake()->image('bild.png'), UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->call('sendReply')->assertHasNoErrors()->assertSet('replyFiles', []);
        $this->assertSame([], FileUploadConfiguration::storage()->files(FileUploadConfiguration::path()));
        $attachments = TicketMessage::query()->sole()->attachments;
        $this->assertSame('image/png', $attachments->first()->mime_type);
        $this->assertSame(['bild.png', 'a.pdf'], $attachments->pluck('original_name')->all());
        Storage::disk('local')->assertExists($attachments->pluck('path')->all());
    }

    public function test_dangerous_types_and_too_many_files_are_rejected(): void
    {
        $this->workspace()->set('replyBody', 'x')
            ->set($this->files(), [UploadedFile::fake()->createWithContent('a.html', '<script></script>')])
            ->call('sendReply')->assertHasErrors($this->files().'.0');

        $this->portal()->set('reply', 'x')
            ->set($this->files(), array_map(fn (int $i) => UploadedFile::fake()->image("$i.png"), range(1, 6)))
            ->call('sendReply')->assertHasErrors($this->files());

        $this->assertSame([0, 0], [TicketMessage::query()->count(), TicketAttachment::query()->count()]);
    }

    public function test_files_do_not_follow_the_agent_to_another_ticket(): void
    {
        $other = Ticket::query()->create(['team_id' => $this->ticket->team_id, 'source' => 'api', 'subject' => 'Anderes']);

        $this->workspace()->set($this->files(), [UploadedFile::fake()->image('geheim.png')])
            ->call('selectTicket', $other->id)->assertSet('replyFiles', []);
    }

    public function test_whatsapp_replies_cannot_carry_files(): void
    {
        $this->ticket->update(['source' => 'whatsapp']);

        $this->workspace()->set('replyBody', 'x')->set($this->files(), [UploadedFile::fake()->image('a.png')])
            ->call('sendReply')->assertHasErrors($this->files());

        Queue::assertNotPushed(SendTicketReplyJob::class);
        $this->assertSame(0, TicketMessage::query()->count());
    }

    public function test_customer_can_add_files_to_a_reply_and_download_them(): void
    {
        $this->portal()->set('reply', 'Foto anbei')->set($this->files(), [UploadedFile::fake()->image('foto.jpg')])
            ->call('sendReply')->assertHasNoErrors()->assertSee('foto.jpg');

        $attachment = TicketAttachment::query()->sole();
        $this->actingAs($this->customer, 'customer')->get(route('portal.attachments.show', $attachment))->assertOk();
    }

    public function test_an_upload_finishing_after_a_ticket_switch_stays_with_its_ticket(): void
    {
        $other = Ticket::query()->create(['team_id' => $this->ticket->team_id, 'source' => 'api', 'subject' => 'Anderes']);

        $this->workspace()->call('selectTicket', $other->id)
            ->set($this->files(), [UploadedFile::fake()->image('geheim.png')])
            ->set('replyBody', 'Hallo')->call('sendReply')->assertHasNoErrors();

        $this->assertSame(0, TicketAttachment::query()->count());
    }

    /** Called directly: in tests Livewire recreates a deleted temporary file when it rebuilds the component. */
    public function test_an_expired_upload_is_reported_instead_of_failing(): void
    {
        FileUploadConfiguration::storage();
        $component = new TicketWorkspace;
        $file = TemporaryUploadedFile::createFromLivewire('weg.bin');
        FileUploadConfiguration::storage()->delete(FileUploadConfiguration::path('weg.bin'));
        $component->replyFiles = [$this->ticket->id => [$file]];

        $this->expectException(ValidationException::class);
        (new ReflectionMethod($component, 'validateReplyFiles'))->invoke($component, $this->ticket);
    }

    public function test_a_file_that_was_not_written_is_an_error(): void
    {
        $file = $this->createMock(UploadedFile::class);
        $file->method('store')->willReturn('ticket-attachments/1/nie.png');

        $this->expectException(RuntimeException::class);
        app(AttachmentService::class)->store($file, 'ticket-attachments/1');
    }

    public function test_temporary_uploads_are_limited(): void
    {
        $this->assertSame(['required', 'file', 'max:10240'], config('livewire.temporary_file_upload.rules'));
        $this->assertSame('throttle:uploads', config('livewire.temporary_file_upload.middleware'));

        // Customers behind one company address must not share a limit.
        $this->actingAs($this->customer, 'customer');
        $this->assertSame('customer:'.$this->customer->id, RateLimiter::limiter('uploads')(request())->key);
    }

    private function files(): string
    {
        return "replyFiles.{$this->ticket->id}";
    }

    private function workspace()
    {
        return Livewire::actingAs($this->agent)->test(TicketWorkspace::class)->call('selectTicket', $this->ticket->id);
    }

    private function portal()
    {
        return Livewire::actingAs($this->customer, 'customer')->test(TicketDetail::class, ['ticket' => $this->ticket]);
    }
}
