<?php

namespace App\Services;

use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Shared attachment storage used by every channel that produces ticket
 * attachments (mailbox, external API, WhatsApp, team chat) — one storage
 * path/naming convention instead of duplicating it per channel.
 */
class AttachmentService
{
    public const DISK = 'local';

    public function storeUploadedFile(TicketMessage $message, UploadedFile $file): TicketAttachment
    {
        $data = $this->store($file, $this->directoryFor($message));

        try {
            return $message->attachments()->create($data);
        } catch (Throwable $e) {
            Storage::disk($data['disk'])->delete($data['path']);

            throw $e;
        }
    }

    /**
     * @return array{disk: string, path: string, original_name: string, mime_type: string|null, size_bytes: int|false}
     */
    public function store(UploadedFile $file, string $directory): array
    {
        $path = $file->store($directory, self::DISK);

        // The disk does not throw, and Livewire returns a path even if the write failed.
        if (! $path || ! Storage::disk(self::DISK)->exists($path)) {
            throw new RuntimeException('Der Anhang konnte nicht gespeichert werden.');
        }

        return [
            'disk' => self::DISK,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            // Detected from the content: Livewire uploads carry no client type.
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ];
    }

    public function storeRawContent(TicketMessage $message, string $content, string $originalName, ?string $mimeType): TicketAttachment
    {
        $path = $this->directoryFor($message).'/'.Str::random(20).'_'.$originalName;

        Storage::disk(self::DISK)->put($path, $content);

        return $message->attachments()->create([
            'disk' => self::DISK,
            'path' => $path,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'size_bytes' => strlen($content),
        ]);
    }

    private function directoryFor(TicketMessage $message): string
    {
        return "ticket-attachments/{$message->ticket_id}";
    }
}
