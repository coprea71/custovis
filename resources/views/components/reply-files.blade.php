@props(['files', 'round', 'component', 'ticketId'])

<div class="text-xs text-slate-500">
    <input
        type="file"
        multiple
        wire:model="replyFiles.{{ $ticketId }}"
        wire:key="reply-files-{{ $ticketId }}-{{ $round }}"
        aria-label="Dateien anhängen"
        accept="{{ collect($component::EXTENSIONS)->map(fn (string $extension) => '.'.$extension)->implode(',') }}"
        class="block w-full text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-slatecalm-100 file:text-slate-700 file:font-medium"
    >
    <p class="mt-1">Bis zu {{ $component::MAX_FILES }} Dateien, je {{ round($component::maxFileKb() / 1024, 1) }} MB: Bilder, PDF, Text, Office, ZIP.</p>
    <p wire:loading wire:target="replyFiles.{{ $ticketId }}" role="status">Wird hochgeladen …</p>
    @foreach ($files as $index => $file)
        <p wire:key="reply-file-{{ $round }}-{{ $index }}" class="flex items-center gap-2 text-slate-700">
            <span class="truncate">{{ $file->getClientOriginalName() }}</span>
            {{-- Removing replaces the file input, which would swallow the end of a running upload. --}}
            <button type="button" wire:click="removeReplyFile({{ $ticketId }}, {{ $index }})" :disabled="uploading" class="underline py-1 disabled:opacity-50">Entfernen</button>
        </p>
    @endforeach
    @foreach ($errors->get('replyFiles*') as $messages)
        <p class="text-red-600">{{ $messages[0] }}</p>
    @endforeach
</div>
