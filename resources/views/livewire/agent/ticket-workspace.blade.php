{{-- Polling instead of Reverb: web-cron-only hosts cannot run a websocket server. --}}
<div class="flex flex-1 h-full overflow-hidden" wire:poll.30s
    x-data x-on:focus-reply.window="$nextTick(() => $el.querySelector('[data-reply-body]')?.focus())">

    {{-- Ticket list (master) --}}
    {{-- Below md only one pane fits: the list hides while a ticket is open. --}}
    <div class="w-full md:w-5/12 lg:w-4/12 border-r border-slatecalm-200 bg-white {{ $ticket ? 'hidden md:flex' : 'flex' }} flex-col h-full overflow-hidden">
        <div class="p-4 border-b border-slatecalm-200 bg-slatecalm-50/50 space-y-3">
            <a href="{{ route('agent.tickets.create') }}" class="block w-full text-center py-2 bg-calm-600 hover:bg-calm-700 text-white rounded-xl text-sm font-medium">+ Neues Ticket</a>
            <input
                type="text"
                wire:model.live.debounce.400ms="search"
                placeholder="Tickets oder E-Mail suchen..."
                aria-label="Tickets oder E-Mail suchen"
                class="w-full pl-3 pr-4 py-1.5 bg-white border border-slatecalm-200 text-slate-700 text-sm rounded-xl focus:outline-none focus:ring-2 focus:ring-calm-400 transition placeholder-slate-500"
            >

            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                @foreach (['all' => 'Alle Bearbeiter', 'mine' => 'Mir zugewiesen'] as $value => $label)
                    <button
                        type="button"
                        wire:click="setAssigneeFilter('{{ $value }}')"
                        aria-pressed="{{ $assigneeFilter === $value ? 'true' : 'false' }}"
                        class="px-3 py-1 rounded-lg font-medium shrink-0 transition {{ $assigneeFilter === $value ? 'bg-calm-600 text-white' : 'bg-slatecalm-100 text-slate-600 hover:bg-slatecalm-200' }}"
                    >{{ $label }} ({{ $assigneeCounts[$value] }})</button>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                @foreach (['unresolved' => 'Unerledigt', ...\App\Models\Ticket::STATUS_LABELS] as $value => $label)
                    <button
                        type="button"
                        wire:click="setStatusFilter('{{ $value }}')"
                        aria-pressed="{{ $statusFilter === $value ? 'true' : 'false' }}"
                        class="px-3 py-1 rounded-lg font-medium shrink-0 transition {{ $statusFilter === $value ? 'bg-calm-600 text-white' : 'bg-slatecalm-100 text-slate-600 hover:bg-slatecalm-200' }}"
                    >{{ $label }}</button>
                @endforeach
            </div>

            @if ($filterTeam)
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-3 py-1 rounded-lg bg-calm-100 text-calm-800 font-medium">Team: {{ $filterTeam->name }}</span>
                    <button type="button" wire:click="clearTeamFilter" class="text-calm-700 hover:underline font-medium">Alle Teams anzeigen</button>
                </div>
            @endif

            @if ($errorMailsOnly)
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-3 py-1 rounded-lg bg-amber-100 text-amber-800 font-medium">Nur HTTP-Fehlermails</span>
                    <button type="button" wire:click="clearErrorMailFilter" class="text-calm-700 hover:underline font-medium">Alle Tickets anzeigen</button>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                <button
                    type="button"
                    wire:click="toggleUnreadOnly"
                    aria-pressed="{{ $unreadOnly ? 'true' : 'false' }}"
                    class="px-3 py-1 rounded-lg font-medium shrink-0 transition {{ $unreadOnly ? 'bg-calm-600 text-white' : 'bg-slatecalm-100 text-slate-600 hover:bg-slatecalm-200' }}"
                >Nur ungelesene ({{ $unreadCount }})</button>
                @if ($unreadCount > 0)
                    <button type="button" wire:click="markAllRead" title="Alle Tickets dieser Ansicht als gelesen markieren" class="text-calm-700 hover:underline font-medium">Alle als gelesen markieren</button>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="text-slate-500">Sortieren:</span>
                @foreach (['priority' => 'Priorität', 'created_at' => 'Datum', 'id' => 'ID'] as $value => $label)
                    <button
                        type="button"
                        wire:click="sortTickets('{{ $value }}')"
                        class="px-3 py-1 rounded-lg font-medium shrink-0 transition {{ $sortField === $value ? 'bg-calm-600 text-white' : 'bg-slatecalm-100 text-slate-600 hover:bg-slatecalm-200' }}"
                    >{{ $label }}@if ($sortField === $value) {{ $sortDirection === 'asc' ? '↑' : '↓' }}@endif</button>
                @endforeach
                <button type="button" wire:click="toggleMergeMode" aria-pressed="{{ $mergeMode ? 'true' : 'false' }}"
                    class="ml-auto px-3 py-1 rounded-lg font-medium shrink-0 transition {{ $mergeMode ? 'bg-calm-600 text-white' : 'bg-slatecalm-100 text-slate-600 hover:bg-slatecalm-200' }}"
                >{{ $mergeMode ? 'Abbrechen' : 'Zusammenführen' }}</button>
            </div>

            @if ($mergeMode)
                <div class="rounded-xl border border-calm-200 bg-calm-50 p-3 space-y-2 text-xs">
                    <p class="text-slate-600">Tickets desselben Teams ankreuzen. Nachrichten, Anhänge und Zeiteinträge wandern ins Zielticket, die übrigen Tickets werden ohne Kundenmail geschlossen.</p>
                    @if (count($mergeSelection) >= 2)
                        <div class="flex flex-wrap items-center gap-2">
                            <label for="merge-target" class="text-slate-600">Zielticket:</label>
                            <select id="merge-target" wire:model="mergeTargetId" class="border border-slatecalm-200 rounded-lg px-2 py-1">
                                @foreach (collect($mergeSelection)->map(fn ($id) => (int) $id)->unique()->sort() as $id)
                                    <option value="{{ $id }}">#{{ $id }}</option>
                                @endforeach
                            </select>
                            <button type="button" wire:click="mergeTickets" data-confirm-label="Zusammenführen" data-confirm-danger wire:confirm="{{ count($mergeSelection) }} Tickets wirklich zusammenführen? Das lässt sich nicht rückgängig machen.{{ $this->mixesRequesters() ? ' Achtung: Die Tickets stammen von verschiedenen Personen. Der Kunde des Zieltickets sieht danach auch die Nachrichten und Anhänge der anderen.' : '' }}"
                                class="px-3 py-1 rounded-lg bg-calm-600 hover:bg-calm-700 text-white font-medium">{{ count($mergeSelection) }} Tickets zusammenführen</button>
                        </div>
                    @endif
                    @error('merge') <p class="text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif

            @if ($mergeStatus)
                <p class="text-xs text-calm-800 bg-calm-50 rounded-xl px-3 py-2" role="status">{{ $mergeStatus }}</p>
            @endif
        </div>

        <div class="flex-1 overflow-y-auto divide-y divide-slatecalm-200">
            @forelse ($tickets as $item)
                <div
                    wire:click="selectTicket({{ $item->id }})"
                    wire:keydown.enter.self="selectTicket({{ $item->id }})"
                    wire:keydown.space.prevent.self="selectTicket({{ $item->id }})"
                    tabindex="0" role="button" aria-label="Ticket #{{ $item->id }} öffnen: {{ $item->subject }}"
                    title="Priorität: {{ \App\Models\Ticket::PRIORITY_LABELS[$item->priority] ?? $item->priority }}"
                    class="p-4 cursor-pointer focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-calm-600 hover:bg-calm-50/60 transition border-l-4 {{ \App\Models\Ticket::PRIORITY_STRIPES[$item->priority] ?? 'border-l-slate-300' }} {{ $ticketId === $item->id ? 'bg-calm-50/90' : '' }}"
                >
                    <div class="flex items-center justify-between mb-1">
                        @if ($mergeMode)
                            <input type="checkbox" wire:model.live="mergeSelection" value="{{ $item->id }}" @click.stop
                                aria-label="Ticket #{{ $item->id }} zum Zusammenführen auswählen" class="mr-2 rounded border-slatecalm-300 text-calm-600">
                        @endif
                        {{-- Dot + bold subject + screen-reader text: unread is never signalled by colour alone. --}}
                        <span class="flex items-center gap-1.5">
                            @if ($item->has_unread)
                                <span class="w-2.5 h-2.5 rounded-full bg-calm-600" aria-hidden="true" data-unread-dot></span>
                                <span class="sr-only">Ungelesene Nachrichten</span>
                            @endif
                            <span class="text-xs font-mono font-semibold text-calm-700 bg-calm-100 px-2 py-0.5 rounded">#{{ $item->id }}</span>
                        </span>
                        <span class="sr-only">Priorität: {{ \App\Models\Ticket::PRIORITY_LABELS[$item->priority] ?? $item->priority }}</span>
                        <span class="flex items-center gap-1.5 text-[11px] text-slate-500">
                            {{ $item->created_at->diffForHumans() }}
                            @if ($item->priority === 'emergency')
                                <svg class="w-4 h-4 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" data-emergency-alert>
                                    <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 6a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 6zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
                                </svg>
                            @endif
                        </span>
                    </div>
                    <p class="text-sm {{ $item->has_unread ? 'font-bold' : 'font-medium' }} text-slatecalm-900 truncate">{{ $item->subject }}</p>
                    <p class="text-xs text-slate-500 truncate">{{ $item->requester_name ?: $item->requester_email }}</p>
                </div>
            @empty
                <p class="p-4 text-sm text-slate-500">Keine Tickets gefunden.</p>
            @endforelse
        </div>

        <div class="p-3 border-t border-slatecalm-200">
            {{ $tickets->links() }}
        </div>
    </div>

    {{-- Ticket detail --}}
    <div class="flex-1 {{ $ticket ? 'flex' : 'hidden md:flex' }} flex-col h-full overflow-hidden bg-slatecalm-50/30">
        @if ($ticket)
            <div
                wire:key="ticket-detail-{{ $ticket->id }}"
                x-data="ticketCollision({{ $ticket->id }}, @js(['id' => auth()->id(), 'name' => auth()->user()->name]))"
                x-init="join()"
                class="h-full"
            >
              <div x-data="{ details: false }" class="flex h-full overflow-hidden">
                <div class="flex flex-col h-full flex-1 min-w-0">
                    <div class="bg-white border-b border-slatecalm-200 px-4 md:px-6 py-2 md:py-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 shrink-0">
                        <div class="w-full flex items-center justify-between gap-2 md:hidden">
                            <button type="button" wire:click="$set('ticketId', null)" class="px-3 py-2 -ml-3 text-sm text-calm-700 font-medium">&larr; Tickets</button>
                            <button type="button" @click="details = true" class="lg:hidden px-3 py-2 rounded-lg bg-slatecalm-100 text-slate-700 text-sm font-medium">Details</button>
                        </div>
                        <div class="w-full md:w-auto md:flex-1 min-w-0">
                            <div class="flex items-center justify-between md:justify-start gap-2">
                                <span class="text-xs font-mono font-bold text-calm-700 bg-calm-100 px-2.5 py-1 rounded-md">#{{ $ticket->id }}</span>
                                <span class="text-xs font-medium text-slate-600">
                                    {{ \App\Models\Ticket::PRIORITY_LABELS[$ticket->priority] ?? $ticket->priority }} | {{ \App\Models\Ticket::STATUS_LABELS[$ticket->status] ?? $ticket->status }}
                                </span>
                            </div>
                            <h2 class="text-base md:text-lg font-semibold text-slatecalm-900 mt-1">{{ $ticket->subject }}</h2>
                            @if ($ticket->merged_into_id)
                                <p class="mt-1 text-xs text-slate-600">Zusammengeführt in <button type="button" wire:click="selectTicket({{ $ticket->merged_into_id }})" class="font-medium text-calm-700 hover:underline">#{{ $ticket->merged_into_id }}</button></p>
                            @endif
                            @if ($ticket->error_mail_status)
                                <p class="mt-1 inline-block text-xs font-medium text-amber-800 bg-amber-100 rounded-md px-2 py-0.5">HTTP-Fehlermail {{ $ticket->error_mail_status }} – keine E-Mails an den Absender</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-3">
                            <button type="button" wire:click="markUnread" class="px-3 py-1.5 rounded-lg bg-slatecalm-100 text-slate-700 text-xs font-medium hover:bg-slatecalm-200">Als ungelesen markieren</button>
                            @if ($ticket->source === 'mailbox' && $ticket->requester_email)
                                <div x-data="{ spamAsk: false }" class="relative">
                                    <button type="button" @click="spamAsk = ! spamAsk" class="px-3 py-1.5 rounded-lg bg-red-50 text-red-700 text-xs font-medium hover:bg-red-100">Spam</button>
                                    <div x-show="spamAsk" x-cloak @click.outside="spamAsk = false" class="absolute right-0 z-20 mt-2 w-72 rounded-xl border border-slatecalm-200 bg-white p-4 shadow-lg text-sm">
                                        <p class="font-medium text-slatecalm-900">Künftige Mails als Spam archivieren von:</p>
                                        <div class="mt-3 space-y-2">
                                            <button type="button" wire:click="markSpam('{{ \App\Models\SpamRule::TYPE_EMAIL }}')" class="w-full text-left px-3 py-2 rounded-lg bg-slatecalm-100 hover:bg-slatecalm-200 text-slate-800">
                                                Nur dieser Adresse<br><span class="text-xs text-slate-500 break-all">{{ $ticket->requester_email }}</span>
                                            </button>
                                            <button type="button" wire:click="markSpam('{{ \App\Models\SpamRule::TYPE_DOMAIN }}')" class="w-full text-left px-3 py-2 rounded-lg bg-slatecalm-100 hover:bg-slatecalm-200 text-slate-800">
                                                Der ganzen Domain<br><span class="text-xs text-slate-500 break-all">{{ '@'.\App\Models\SpamRule::valueFor(\App\Models\SpamRule::TYPE_DOMAIN, $ticket->requester_email) }}</span>
                                            </button>
                                        </div>
                                        <p class="mt-3 text-xs text-slate-500">Dieses Ticket wandert ebenfalls in den Spam-Ordner der Administration und wird nach {{ \App\Services\SpamFilterService::RETENTION_DAYS }} Tagen gelöscht.</p>
                                        <button type="button" @click="spamAsk = false" class="mt-2 text-xs text-calm-700 hover:underline">Abbrechen</button>
                                    </div>
                                </div>
                            @endif
                            <button type="button" @click="details = true" class="hidden md:inline-flex lg:hidden px-3 py-1.5 rounded-lg bg-slatecalm-100 text-slate-700 text-xs font-medium">Details</button>
                            @if ($ticket->source === 'whatsapp')
                                <span class="text-xs px-2.5 py-1 rounded-full font-medium {{ $whatsappSessionOpen ? 'bg-calm-100 text-calm-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $whatsappSessionOpen ? '24-Std.-Fenster offen' : '24-Std.-Fenster abgelaufen — nur Vorlagen' }}
                                </span>
                            @endif

                            @if (\App\Support\Realtime::enabled())
                                <div class="flex items-center gap-2 text-xs text-calm-700" x-show="others.length > 0" x-cloak>
                                    <span class="w-2 h-2 rounded-full bg-calm-500"></span>
                                    <span x-text="collisionLabel()"></span>
                                </div>
                            @else
                                <livewire:agent.ticket-presence :ticket-id="$ticket->id" :key="'presence-'.$ticket->id" />
                            @endif
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto p-3 md:p-6 space-y-3 md:space-y-4">
                        <div class="flex justify-end">
                            <button type="button" wire:click="toggleMessageOrder" class="px-3 py-1.5 rounded-lg bg-slatecalm-100 text-slate-700 text-xs font-medium hover:bg-slatecalm-200">
                                ⇅ {{ $newestMessagesFirst ? 'Neueste oben' : 'Neueste unten' }}
                            </button>
                        </div>
                        @foreach ($newestMessagesFirst ? $ticket->messages->reverse() : $ticket->messages as $message)
                            @php($isNew = $message->id > $newSinceMessageId && $message->author_user_id !== auth()->id())
                            <div class="rounded-2xl p-4 border {{ $message->isInternalNote() ? 'bg-ocean-50 border-ocean-100' : 'bg-white border-slatecalm-200' }} {{ $isNew ? 'ring-2 ring-calm-400' : '' }}">
                                <div class="flex items-center justify-between mb-2 text-xs text-slate-500">
                                    <span class="font-medium text-slatecalm-800">
                                        {{ $message->authorUser?->name ?? $message->authorCustomer?->name ?? $message->external_author_name ?? $message->external_author_email }}
                                    </span>
                                    <span>
                                        @if ($isNew)
                                            <span class="text-calm-700 font-semibold" data-new-message>Neu</span> ·
                                        @endif
                                        @if ($message->isInternalNote())
                                            <span class="text-ocean-700 font-semibold">Interne Notiz</span> ·
                                        @endif
                                        @if ($message->automatic)
                                            <span class="text-slate-600 font-semibold">Automatische E-Mail</span> ·
                                        @endif
                                        {{ $message->created_at->format('d.m.Y H:i') }}
                                    </span>
                                </div>
                                {{-- HTML carries its own line breaks; whitespace-pre-line on top would double them. --}}
                                @if ($message->body_html !== null)
                                    <div class="text-sm text-slate-700 break-words [overflow-wrap:anywhere] [&_p]:my-1 [&_ul]:list-disc [&_ul]:pl-5 [&_ol]:list-decimal [&_ol]:pl-5 [&_a]:underline">{!! \App\Support\SafeHtml::sanitize($message->body_html) !!}</div>
                                @else
                                    <div class="text-sm text-slate-700 whitespace-pre-line break-words [overflow-wrap:anywhere]">{{ $message->body_text }}</div>
                                @endif

                                @if ($message->attachments->isNotEmpty())
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        @foreach ($message->attachments as $attachment)
                                            <a href="{{ route('agent.attachments.show', $attachment) }}" class="text-xs px-2 py-1 rounded-md bg-slatecalm-100 text-calm-700 underline">{{ $attachment->original_name }}</a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="border-t border-slatecalm-200 bg-white p-3 md:p-4 shrink-0">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2 text-xs">
                            <div class="flex items-center gap-2">
                                @if ($ticket->blocksMailReplies())
                                    <span class="text-slate-500">Keine Antwort an den Absender (HTTP-Fehlermail)</span>
                                @else
                                    <button
                                        type="button"
                                        wire:click="$set('replyVisibility', '{{ \App\Models\TicketMessage::VISIBILITY_PUBLIC }}')"
                                        class="px-3 py-1.5 rounded-lg font-medium transition {{ $replyVisibility === 'public' ? 'bg-calm-600 text-white' : 'bg-slatecalm-100 text-slate-600' }}"
                                    >Öffentliche Antwort</button>
                                @endif
                                <button
                                    type="button"
                                    wire:click="$set('replyVisibility', '{{ \App\Models\TicketMessage::VISIBILITY_INTERNAL_NOTE }}')"
                                    class="px-3 py-1.5 rounded-lg font-medium transition {{ $replyVisibility === 'internal_note' ? 'bg-ocean-500 text-white' : 'bg-slatecalm-100 text-slate-600' }}"
                                >Interne Notiz</button>
                            </div>

                            @if ($cannedResponses->isNotEmpty())
                                <select
                                    onchange="if(this.value){ @this.call('insertCannedResponse', this.value); this.value=''; }"
                                    class="border border-slatecalm-200 rounded-lg px-2 py-1 text-slate-600"
                                >
                                    <option value="">Textbaustein einfügen...</option>
                                    @foreach ($cannedResponses as $canned)
                                        <option value="{{ $canned->id }}">{{ $canned->title }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        @if ($ticket->source === 'whatsapp' && ! $whatsappSessionOpen && $replyVisibility === 'public')
                            <div class="flex gap-2">
                                <select id="whatsappTemplateSelect" class="flex-1 border border-slatecalm-200 rounded-xl px-3 py-2 text-sm">
                                    <option value="">Genehmigte Vorlage wählen...</option>
                                    @foreach ($whatsappTemplates as $template)
                                        <option value="{{ $template->id }}">{{ $template->name }}</option>
                                    @endforeach
                                </select>
                                <button
                                    type="button"
                                    onclick="const v=document.getElementById('whatsappTemplateSelect').value; if(v){ @this.call('sendWhatsappTemplate', v); }"
                                    class="py-2 px-5 bg-calm-600 hover:bg-calm-700 text-white font-medium rounded-xl shadow-sm text-sm"
                                >Vorlage senden</button>
                            </div>
                        @else
                            <div x-data="{ uploading: false }" x-on:livewire-upload-start="uploading = true" x-on:livewire-upload-finish="uploading = false" x-on:livewire-upload-error="uploading = false" x-on:livewire-upload-cancel="uploading = false">
                            <textarea
                                wire:model="replyBody"
                                data-reply-body
                                rows="2"
                                placeholder="{{ $replyVisibility === 'internal_note' ? 'Interne Notiz verfassen...' : 'Antwort verfassen...' }}"
                                aria-label="{{ $replyVisibility === 'internal_note' ? 'Interne Notiz' : 'Antwort an den Kunden' }}"
                                class="w-full md:min-h-20 {{ $replyVisibility === 'internal_note' ? 'bg-ocean-50' : 'bg-white' }} border border-slatecalm-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-calm-400"
                            ></textarea>
                            @error('replyBody') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            <div class="mt-2">
                                <x-reply-files :ticket-id="$ticket->id" :files="$replyFiles[$ticket->id] ?? []" :round="$replyFilesRound" :component="\App\Livewire\Agent\TicketWorkspace::class" />
                            </div>
                            <div class="flex items-start justify-between gap-2 mt-2">
                                <details class="text-xs text-slate-500">
                                    <summary class="cursor-pointer py-1">Platzhalter anzeigen</summary>
                                    <p>@foreach (\App\Models\TeamMailLayout::PLACEHOLDERS as $placeholder => $description)<code class="bg-slatecalm-100 rounded px-1" title="{{ $description }}">{{ $placeholder }}</code> @endforeach</p>
                                </details>
                                <button
                                    type="button"
                                    wire:click="sendReply"
                                    :disabled="uploading"
                                    class="disabled:opacity-50 shrink-0 py-2 px-5 bg-calm-600 hover:bg-calm-700 text-white font-medium rounded-xl shadow-sm text-sm"
                                >{{ $replyVisibility === 'internal_note' ? 'Notiz speichern' : 'An Kunden senden' }}</button>
                            </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Kunden-/Metadaten-Sidebar --}}
                {{-- Below lg the sidebar opens as a full-screen panel via the "Details" button. --}}
                <aside
                    class="hidden lg:block lg:w-72 shrink-0 border-l border-slatecalm-200 bg-white p-5 overflow-y-auto"
                    :class="details && 'block! fixed inset-0 z-40 w-full'"
                >
                    <div class="flex items-center justify-between mb-4 lg:hidden">
                        <span class="font-semibold text-slatecalm-900">Ticket-Details</span>
                        <button type="button" @click="details = false" class="px-3 py-2 rounded-lg bg-slatecalm-100 text-slate-700 text-sm font-medium">Schließen</button>
                    </div>
                    <div x-data="{ customerInfo: false }" wire:key="customer-info-{{ $ticket->id }}">
                        <div class="flex items-center justify-between mb-2">
                            <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wide">Kunde</h3>
                            @if ($ticket->customer)
                                <button type="button" @click="customerInfo = ! customerInfo" :aria-expanded="customerInfo"
                                        title="Kontaktdaten anzeigen" aria-label="Kontaktdaten anzeigen"
                                        class="w-6 h-6 inline-flex items-center justify-center rounded-full text-xs font-semibold border border-slatecalm-200 text-slate-500 hover:bg-slatecalm-100"
                                        :class="customerInfo && 'bg-calm-100 text-calm-800 border-calm-200'">i</button>
                            @endif
                        </div>
                        <p class="text-sm font-medium text-slatecalm-900">{{ $ticket->requester_name ?: '—' }}</p>
                        <p class="text-sm text-slate-500 mb-4">{{ $ticket->requester_email ?: $ticket->requester_phone ?: '—' }}</p>
                        @if ($ticket->customer)
                            {{-- Contact details stay collapsed so the sidebar keeps its compact default view. --}}
                            <div x-show="customerInfo" x-cloak>
                                <livewire:agent.ticket-customer-contact :ticket-id="$ticket->id" :key="'customer-contact-'.$ticket->id" />
                            </div>
                        @endif
                    </div>

                    @if (\App\Livewire\Agent\TicketErpPanel::availableFor($ticket, auth()->user()))
                        <div class="mb-4">
                            <livewire:agent.ticket-erp-panel :ticket-id="$ticket->id" :key="'erp-panel-'.$ticket->id" />
                        </div>
                    @elseif ($ticket->customer_id === null)
                        @can('customers.manage')
                            <div class="mb-4">
                                <livewire:agent.ticket-customer-create :ticket-id="$ticket->id" :key="'customer-create-'.$ticket->id" />
                            </div>
                        @endcan
                    @endif

                    @if (\App\Livewire\Agent\TicketTimeTracking::availableFor(auth()->user()))
                        <livewire:agent.ticket-time-tracking :ticket-id="$ticket->id" :key="'time-'.$ticket->id" />
                    @endif

                    <livewire:agent.ticket-properties-panel :ticket-id="$ticket->id" :key="'props-'.$ticket->id" />
                    <livewire:agent.ticket-itil-panel :ticket-id="$ticket->id" :key="'itil-'.$ticket->id" />

                    <h3 class="text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Tags</h3>
                    <div class="flex flex-wrap gap-1.5 mb-3">
                        @forelse ($ticket->tags ?? [] as $tag)
                            <span class="inline-flex items-center gap-1 text-[11px] px-2 py-1 rounded-md bg-calm-100 text-calm-800">
                                {{ $tag }}
                                <button type="button" wire:click="removeTag('{{ $tag }}')" class="text-calm-500 hover:text-calm-800">&times;</button>
                            </span>
                        @empty
                            <span class="text-xs text-slate-500">Keine Tags</span>
                        @endforelse
                    </div>
                    <div class="flex gap-1.5">
                        <input
                            type="text"
                            wire:model="newTag"
                            wire:keydown.enter="addTag"
                            placeholder="Tag hinzufügen..."
                            class="flex-1 border border-slatecalm-200 rounded-lg px-2 py-1 text-xs"
                        >
                        <button type="button" wire:click="addTag" class="text-xs px-2.5 py-1 rounded-lg bg-slatecalm-100 text-slate-700">+</button>
                    </div>

                    @module('team-chat')
                        @can('chat.channels.view')
                            <a href="{{ route('agent.chat.ticket', $ticket) }}" class="mt-5 block text-center text-xs px-3 py-2 rounded-lg bg-ocean-50 text-ocean-700 font-medium">Ticket-Chat mit Kollegen</a>
                        @endcan
                    @endmodule

                    @module('field-service')
                        @can('appointments.view.team')
                            @if ($ticket->appointments->isNotEmpty())
                                <h3 class="mt-5 text-xs font-semibold text-slate-500 uppercase tracking-wide mb-2">Vor-Ort-Einsätze</h3>
                                <ul class="space-y-1.5">
                                    @foreach ($ticket->appointments as $appointment)
                                        <li class="text-xs text-slate-600">
                                            {{ $appointment->scheduled_start->format('d.m. H:i') }} · {{ $appointment->state->label() }}
                                            · {{ $appointment->technician?->user->name ?? 'nicht zugewiesen' }}
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        @endcan
                    @endmodule

                    @module('knowledge-base')
                        @can('kb.articles.view')
                            <div class="mt-5">
                                <livewire:agent.ticket-knowledge-panel :ticket-id="$ticket->id" :key="'kb-panel-'.$ticket->id" />
                            </div>
                        @endcan
                    @endmodule

                    @if (\App\Livewire\Agent\TicketAiPanel::availableFor($ticket, auth()->user()))
                        <livewire:agent.ticket-ai-panel :ticket-id="$ticket->id" :key="'ai-panel-'.$ticket->id" />
                    @endif
                </aside>
              </div>
            </div>
        @else
            <div class="flex-1 flex items-center justify-center text-slate-500 text-sm">
                Ticket auswählen, um die Konversation anzuzeigen.
            </div>
        @endif
    </div>
</div>
