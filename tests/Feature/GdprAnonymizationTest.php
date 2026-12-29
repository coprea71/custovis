<?php

namespace Tests\Feature;

use App\Models\ServiceAppointment;
use App\Models\Setting;
use App\Models\Team;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Services\Compliance\GdprService;
use App\Services\TicketMergeService;
use App\Support\ScrubbedException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PDOException;
use Tests\TestCase;

class GdprAnonymizationTest extends TestCase
{
    use RefreshDatabase;

    private Team $team;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->team = Team::query()->create(['name' => 'Support', 'slug' => 'support']);
    }

    public function test_subject_and_checklist_signatures_go_but_the_delivery_proof_stays(): void
    {
        $ticket = $this->ticket('a@example.com', 'Heizung bei Familie Muster');
        $appointment = ServiceAppointment::query()->create([
            'ticket_id' => $ticket->id, 'address' => 'Testweg 1', 'scheduled_start' => now(), 'scheduled_end' => now()->addHour(),
        ]);
        foreach (['checklist', 'delivery'] as $context) {
            Storage::disk('local')->put("sig/$context.png", 'x');
            $appointment->signatures()->create(['context' => $context, 'signer_name' => 'Erika Muster', 'disk' => 'local', 'path' => "sig/$context.png", 'signed_at' => now()]);
        }

        app(GdprService::class)->anonymizeTicket($ticket);

        $this->assertSame(GdprService::PLACEHOLDER, $ticket->refresh()->subject);
        $this->assertSame(['delivery'], $appointment->signatures()->pluck('context')->all());
        Storage::disk('local')->assertMissing('sig/checklist.png');
        Storage::disk('local')->assertExists('sig/delivery.png');
    }

    public function test_after_a_merge_only_the_data_subject_is_anonymised(): void
    {
        [$anna, $bert] = [$this->ticket('anna@example.com'), $this->ticket('bert@example.com')];
        $this->say($anna, 'anna@example.com', 'von Anna');
        $this->say($bert, 'bert@example.com', 'von Bert');
        app(TicketMergeService::class)->merge($anna, collect([$bert]), User::factory()->create());
        $this->say($anna, 'bert@example.com', 'Bert antwortet später');
        $gdpr = app(GdprService::class);

        $exported = json_encode($gdpr->export($gdpr->subject('bert@example.com')));
        $this->assertStringContainsString('von Bert', $exported);
        $this->assertStringNotContainsString('von Anna', $exported);

        $gdpr->anonymize($gdpr->subject('bert@example.com'), null);

        $this->assertSame(['von Anna'], $this->incomingTexts());
        $this->assertSame('anna@example.com', $anna->refresh()->requester_email);
        $this->assertNull($bert->refresh()->requester_email);
        $this->assertSame([], $gdpr->manualReview);
    }

    public function test_anonymising_the_target_keeps_the_merged_in_person(): void
    {
        [$anna, $bert] = [$this->ticket('anna@example.com'), $this->ticket('bert@example.com')];
        $this->say($anna, 'anna@example.com', 'von Anna');
        $this->say($bert, 'bert@example.com', 'von Bert');
        app(TicketMergeService::class)->merge($anna, collect([$bert]), User::factory()->create());

        $gdpr = app(GdprService::class);
        $gdpr->anonymize($gdpr->subject('anna@example.com'), null);

        $this->assertSame(['von Bert'], $this->incomingTexts());
    }

    public function test_an_old_mixed_merge_is_reported_and_foreign_messages_stay(): void
    {
        [$anna, $bert] = [$this->ticket('anna@example.com'), $this->ticket('bert@example.com')];
        $this->say($anna, 'anna@example.com', 'von Anna');
        $this->say($anna, null, 'Herkunft unklar');
        $bert->update(['merged_into_id' => $anna->id, 'status' => 'closed']);
        // What the migration marks on tickets merged before origins were recorded.
        TicketMessage::query()->where('ticket_id', $anna->id)->update(['original_ticket_id' => 0]);

        $gdpr = app(GdprService::class);
        $gdpr->anonymize($gdpr->subject('anna@example.com'), null);

        $this->assertSame(['Herkunft unklar'], $this->incomingTexts());
        $this->assertSame([$anna->id], $gdpr->manualReview);
    }

    public function test_retention_anonymises_a_merged_group_with_its_target(): void
    {
        [$anna, $bert] = [$this->ticket('anna@example.com'), $this->ticket('bert@example.com')];
        $this->say($bert, 'bert@example.com', 'von Bert');
        app(TicketMergeService::class)->merge($anna, collect([$bert]), User::factory()->create());
        Setting::write('retention.closed_ticket_days', '30');
        $bert->forceFill(['closed_at' => now()->subDays(60)])->saveQuietly();

        $this->artisan('retention:apply');
        $this->assertSame(['von Bert'], $this->incomingTexts());

        $anna->forceFill(['status' => 'closed', 'closed_at' => now()->subDays(60)])->saveQuietly();
        $this->artisan('retention:apply');

        $this->assertSame([], $this->incomingTexts());
        $this->assertNull($bert->refresh()->requester_email);
    }

    public function test_a_shared_phone_number_does_not_make_two_persons_one(): void
    {
        [$anna, $bert] = [$this->ticket('anna@example.com'), $this->ticket('bert@example.com')];
        $anna->update(['requester_phone' => '0711 1000']);
        $bert->update(['requester_phone' => '0711 1000']);
        $this->say($anna, 'anna@example.com', 'von Anna');
        $this->say($bert, 'bert@example.com', 'von Bert');
        app(TicketMergeService::class)->merge($anna, collect([$bert]), User::factory()->create());
        $gdpr = app(GdprService::class);

        $gdpr->anonymize(['customer' => null, 'email' => 'anna@example.com', 'phone' => null], null);

        $this->assertSame(['von Bert'], $this->incomingTexts());
        $this->assertSame([$anna->id], $gdpr->manualReview);
    }

    public function test_an_old_merge_with_a_deleted_stub_is_reported_in_export_and_anonymisation(): void
    {
        $anna = $this->ticket('anna@example.com');
        $this->say($anna, null, 'Herkunft unklar');
        TicketMessage::query()->update(['original_ticket_id' => 0]);
        $gdpr = app(GdprService::class);

        $this->assertSame([$anna->id], $gdpr->export($gdpr->subject('anna@example.com'))['manual_review']);
        $gdpr->anonymize($gdpr->subject('anna@example.com'), null);

        $this->assertSame(['Herkunft unklar'], $this->incomingTexts());
        $this->assertSame([$anna->id], $gdpr->manualReview);
    }

    public function test_retention_waits_while_a_merged_ticket_was_reopened(): void
    {
        [$anna, $bert] = [$this->ticket('anna@example.com'), $this->ticket('bert@example.com')];
        app(TicketMergeService::class)->merge($anna, collect([$bert]), User::factory()->create());
        Setting::write('retention.closed_ticket_days', '30');
        $anna->forceFill(['status' => 'closed', 'closed_at' => now()->subDays(60)])->saveQuietly();
        $bert->forceFill(['status' => 'open', 'closed_at' => null])->saveQuietly();
        $this->say($bert, 'bert@example.com', 'neu von heute');

        $this->artisan('retention:apply');

        $this->assertSame(['neu von heute'], $this->incomingTexts());
    }

    public function test_database_errors_lose_their_values_before_they_are_logged(): void
    {
        $error = new QueryException('sqlite', 'insert into x (body) values (?)', ['geheimer Inhalt'], new PDOException('Duplicate entry geheimer Inhalt'));

        $scrubbed = ScrubbedException::from($error);

        $this->assertStringNotContainsString('geheim', (string) $scrubbed);
        $this->assertNull($scrubbed->getPrevious());
    }

    private function ticket(string $email, string $subject = 'X'): Ticket
    {
        return Ticket::query()->create(['team_id' => $this->team->id, 'source' => 'api', 'subject' => $subject, 'requester_email' => $email]);
    }

    private function say(Ticket $ticket, ?string $email, string $text): void
    {
        $ticket->messages()->create(['visibility' => 'public', 'direction' => 'incoming', 'external_author_email' => $email, 'body_text' => $text]);
    }

    /** @return list<string> incoming texts that still are readable */
    private function incomingTexts(): array
    {
        return TicketMessage::query()->where('direction', 'incoming')->where('body_text', '!=', GdprService::PLACEHOLDER)
            ->orderBy('id')->pluck('body_text')->all();
    }
}
