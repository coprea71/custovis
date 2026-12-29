<?php

use App\Jobs\FetchMailboxJob;
use App\Jobs\SyncGitIssuesJob;
use App\Models\GitIssueConnection;
use App\Models\Mailbox;
use App\Models\Setting;
use App\Services\Backup\ScheduledBackup;
use App\Services\Update\UpdateChecker;
use App\Support\SetupChecklist;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => Setting::write(SetupChecklist::HEARTBEAT_KEY, now()->toIso8601String()))
    ->everyMinute()->name('scheduler:heartbeat');

Schedule::call(function () {
    Mailbox::query()->where('active', true)->each(
        fn (Mailbox $mailbox) => FetchMailboxJob::dispatch($mailbox)
    );
})->everyMinute()->name('mailboxes:fetch');

// Every minute because a web cron may call at any minute; runIfDue() applies the daily interval.
Schedule::call(fn () => app(ScheduledBackup::class)->runIfDue())->everyMinute()->name('backup:scheduled');

Schedule::command('sla:check-breaches')->everyFiveMinutes()->name('sla:check-breaches');

Schedule::call(function () {
    GitIssueConnection::query()
        ->where('sync_mode', GitIssueConnection::SYNC_POLL)
        ->whereNull('revoked_at')
        ->each(fn (GitIssueConnection $connection) => SyncGitIssuesJob::dispatch($connection));
})->everyFiveMinutes()->name('git-issues:sync');

// Livewire only tidies up after a later upload; abandoned files must not stay on quiet installations.
Schedule::call(function () {
    $disk = FileUploadConfiguration::storage();

    foreach ($disk->allFiles(FileUploadConfiguration::path()) as $file) {
        if ($disk->lastModified($file) < now()->subDay()->getTimestamp()) {
            $disk->delete($file);
        }
    }
})->daily()->name('uploads:prune-temporary');

Schedule::command('chat:prune')->daily()->name('chat:prune');

Schedule::command('field:prune-locations')->daily()->name('field:prune-locations');

Schedule::command('retention:apply')->daily()->name('retention:apply');

Schedule::command('spam:prune')->daily()->name('spam:prune');

Schedule::command('dashboards:refresh-snapshots')->hourly()->name('dashboards:refresh-snapshots');

Schedule::call(fn () => app(UpdateChecker::class)->check())->daily()->name('custovis:check-update');
