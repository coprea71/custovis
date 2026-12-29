<?php

namespace App\Livewire\Concerns;

use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Services\AttachmentService;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Throwable;

/**
 * Files of a ticket reply, shared by the agent workspace and the portal.
 */
trait AttachesReplyFiles
{
    use WithFileUploads;

    public const MAX_FILES = 5;

    public const MAX_FILE_KB = 10240;

    /** Mail servers commonly reject larger messages. */
    public const MAX_TOTAL_KB = 15360;

    /** Positive list: nothing a browser or desktop would execute, no macro formats. */
    public const EXTENSIONS = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'txt', 'log', 'csv', 'docx', 'xlsx', 'pptx', 'odt', 'ods', 'zip'];

    /**
     * Keyed by ticket id: an upload that finishes after the agent switched
     * tickets must not land in the other customer's reply.
     *
     * @var array<int, array<int, TemporaryUploadedFile>>
     */
    public array $replyFiles = [];

    /** Changes the file input's wire:key, the only way to empty it. */
    public int $replyFilesRound = 0;

    public static function maxFileKb(): int
    {
        // PHP's own upload limit may be lower than ours; the hint must not promise more.
        return (int) min(self::MAX_FILE_KB, UploadedFile::getMaxFilesize() / 1024);
    }

    public function removeReplyFile(int $ticketId, int $index): void
    {
        if (isset($this->replyFiles[$ticketId][$index])) {
            $this->deleteTemporary($this->replyFiles[$ticketId][$index]);
        }

        unset($this->replyFiles[$ticketId][$index]);
        $this->replyFiles[$ticketId] = array_values($this->replyFiles[$ticketId] ?? []);
        $this->replyFilesRound++;
    }

    private function clearReplyFiles(): void
    {
        // Livewire keeps its temporary copy otherwise, also after erasure of the ticket.
        foreach ($this->replyFiles as $files) {
            array_map($this->deleteTemporary(...), $files);
        }

        $this->reset('replyFiles');
        $this->resetErrorBag(['replyFiles', 'replyFiles.*']);
        $this->replyFilesRound++;
    }

    private function deleteTemporary(TemporaryUploadedFile $file): void
    {
        // Livewire's delete() keeps the .json next to it, which holds the original file name.
        FileUploadConfiguration::storage()->delete(FileUploadConfiguration::path($file->getFilename().'.json'));
        $file->delete();
    }

    /**
     * @return array<int, TemporaryUploadedFile>
     */
    private function filesFor(Ticket $ticket): array
    {
        return $this->replyFiles[$ticket->id] ?? [];
    }

    private function validateReplyFiles(Ticket $ticket): void
    {
        $key = "replyFiles.{$ticket->id}";
        $types = implode(',', self::EXTENSIONS);

        foreach ($this->filesFor($ticket) as $file) {
            if (! $file instanceof TemporaryUploadedFile || ! $file->exists()) {
                unset($this->replyFiles[$ticket->id]);
                $this->replyFilesRound++;
                throw ValidationException::withMessages([$key => 'Ein Anhang ist nicht mehr vorhanden. Bitte hängen Sie die Dateien neu an.']);
            }
        }

        $this->validate([
            $key => ['array', 'max:'.self::MAX_FILES, function (string $attribute, array $files, Closure $fail) {
                if (array_sum(array_map(fn (UploadedFile $file) => $file->getSize(), $files)) > self::MAX_TOTAL_KB * 1024) {
                    $fail('Alle Anhänge zusammen dürfen höchstens '.(self::MAX_TOTAL_KB / 1024).' MB groß sein.');
                }
            }],
            "$key.*" => ['file', 'max:'.self::maxFileKb(), "extensions:$types", "mimes:$types", function (string $attribute, UploadedFile $file, Closure $fail) {
                if (mb_strlen($file->getClientOriginalName()) > 200) {
                    $fail('Der Dateiname ist zu lang (höchstens 200 Zeichen).');
                }
            }],
        ], attributes: [$key => 'Anhänge', "$key.*" => 'Anhang']);
    }

    /**
     * Message and files together: nothing stays behind if one of them fails.
     *
     * @param  Closure(): TicketMessage  $create
     */
    private function createWithReplyFiles(Ticket $ticket, Closure $create): TicketMessage
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($ticket, $create, &$stored) {
                $message = $create();

                foreach ($this->filesFor($ticket) as $file) {
                    $stored[] = app(AttachmentService::class)->storeUploadedFile($message, $file);
                }

                return $message;
            });
        } catch (Throwable $e) {
            foreach ($stored as $attachment) {
                Storage::disk($attachment->disk)->delete($attachment->path);
            }

            throw $e;
        }
    }
}
