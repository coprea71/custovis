<?php

namespace App\Support;

use App\Models\Mailbox;
use App\Models\Setting;
use App\Models\Team;
use App\Services\Backup\BackupService;
use Illuminate\Support\Carbon;

class SetupChecklist
{
    /** Written by the scheduler itself (routes/console.php), so only a running cron sets it. */
    public const HEARTBEAT_KEY = 'scheduler.heartbeat';

    /**
     * @return array<string, string> admin route => what is still to do
     */
    public static function openSteps(): array
    {
        $hasMailbox = Mailbox::query()->exists();
        $heartbeat = Setting::read(self::HEARTBEAT_KEY);

        return array_filter([
            'admin.teams' => Team::query()->exists() ? null : 'Ein Team anlegen',
            'admin.mailboxes.index' => $hasMailbox ? null : 'Ein E-Mail-Postfach verbinden',
            'admin.system.migrate' => $heartbeat !== null && Carbon::parse($heartbeat)->isAfter(now()->subDay())
                ? null : 'Cronjob einrichten (Mails und Fristen laufen sonst nicht automatisch)',
            'admin.backup' => app(BackupService::class)->isOverdue() ? 'Eine Datensicherung erstellen' : null,
        ]);
    }
}
