@props([
    'conversations',
    'active' => null,      // the open conversation (highlighted with aria-current)
    'unreadTotal' => 0,    // conversations with unread messages
])

{{--
    Inbox list (dvConversationList in resources/js/components/messages.js): All / Direct / Groups filters,
    client-side search by name, @username or group name, and live previews / unread badges. With no chat open
    it polls messages.inbox itself; with a chat open, the chat's poll feeds it (dv:inbox events).
--}}
@php
    $me = auth()->user();
    $groupCount = $conversations->filter->isGroup()->count();
    $directCount = $conversations->count() - $groupCount;
@endphp

<div
    x-data="dvConversationList({
        unread: {{ (int) $unreadTotal }},
        total: {{ $conversations->count() }},
        inboxUrl: @js(route('messages.inbox')),
        serverTime: @js(now()->toIso8601String()),
        intervalMs: {{ (int) config('demoverse.polling.inbox_ms', 15000) }},
        pollInbox: {{ $active ? 'false' : 'true' }},
    })"
    {{ $attributes->class('min-h-0 flex-col bg-white') }}
>
    <div class="border-b border-line px-5 pb-4 pt-6 sm:px-6">
        <div class="flex items-end justify-between gap-3">
            <div class="min-w-0">
                <h1 class="font-display text-2xl font-extrabold tracking-tight text-ink">Messages</h1>
                <p class="mt-1 text-sm text-ink-2" aria-live="polite">
                    <span x-text="unreadLabel">{{ $unreadTotal ? $unreadTotal.' unread '.\Illuminate\Support\Str::plural('conversation', $unreadTotal) : 'You’re all caught up' }}</span>
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <button type="button" x-on:click="$refs.newMessage.showModal()" class="icon-btn border border-line bg-white shadow-soft" aria-label="New message" title="New message">
                    <x-lucide-square-pen class="size-[18px]" aria-hidden="true" />
                </button>
                <button type="button" x-on:click="$refs.createGroup.showModal()" class="icon-btn border border-line bg-white shadow-soft" aria-label="Create group" title="Create group">
                    <x-lucide-users-round class="size-[18px]" aria-hidden="true" />
                </button>
            </div>
        </div>

        @if ($conversations->isNotEmpty())
            <div class="relative mt-5" x-on:input="filter($event.target.value ?? '')">
                <x-lucide-search class="pointer-events-none absolute left-3.5 top-[25px] z-10 size-[18px] -translate-y-1/2 text-ink-3" aria-hidden="true" />
                <x-sk.input name="conversation_search" type="search" label="Search conversations" placeholder="Search by name, @username or group" hide-label input-class="sk-search" class="[&_.field-error]:hidden" />
            </div>

            <div class="mt-3 flex gap-1.5" role="group" aria-label="Show conversations">
                @foreach (['all' => ['All', $conversations->count(), 'messages-square'], 'direct' => ['Direct', $directCount, 'message-circle'], 'group' => ['Groups', $groupCount, 'users']] as $value => [$label, $count, $icon])
                    <button type="button" x-on:click="setType(@js($value))" :aria-pressed="type === @js($value) ? 'true' : 'false'" aria-pressed="{{ $value === 'all' ? 'true' : 'false' }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-full border border-line bg-white px-3.5 text-sm font-semibold text-ink-2 transition-colors hover:border-brand-200 hover:text-ink aria-pressed:border-brand-600 aria-pressed:bg-brand-600 aria-pressed:text-white">
                        <x-dynamic-component :component="'lucide-'.$icon" class="size-4" aria-hidden="true" />
                        {{ $label }}
                        <span class="tabular-nums opacity-75">{{ $count }}</span>
                    </button>
                @endforeach
            </div>
            <p class="sr-only" aria-live="polite" x-text="resultLabel"></p>
        @endif
    </div>

    @if ($conversations->isEmpty())
        <div class="flex-1 overflow-y-auto p-5 sm:p-6">
            <x-ui.empty-state icon="messages-square" title="No conversations yet" description="No conversations yet — visit an artist's profile and press Message, or start a group with your team." compact>
                <div class="flex flex-wrap justify-center gap-2">
                    <button type="button" x-on:click="$refs.createGroup.showModal()" class="btn btn-primary btn-sm"><x-lucide-users-round class="size-4" aria-hidden="true" /> Create group</button>
                    <a href="{{ route('artists.index') }}" class="btn btn-outline btn-sm"><x-lucide-users class="size-4" aria-hidden="true" /> Browse artists</a>
                </div>
            </x-ui.empty-state>
        </div>
    @else
        <nav class="min-h-0 flex-1 overflow-y-auto px-3 py-3" aria-label="Conversations">
            <div x-show="hasNew" x-cloak class="mb-2 flex items-center justify-between gap-2 rounded-2xl bg-brand-50 px-3.5 py-2.5 text-sm text-brand-800 ring-1 ring-brand-100" role="status">
                <span class="font-semibold">New conversations are waiting</span>
                <a href="{{ request()->fullUrl() }}" class="font-semibold underline underline-offset-2 hover:text-brand-900">Refresh</a>
            </div>
            <ul class="space-y-1" data-conversation-items>
                @foreach ($conversations as $conversation)
                    @php
                        $isGroup = $conversation->isGroup();
                        $other = $isGroup ? null : $conversation->otherParticipant($me);
                        $title = $conversation->titleFor($me);
                        $unread = (int) $conversation->unread_count;
                        $isActive = $active && $active->is($conversation);
                        $showUnread = $unread > 0 && ! $isActive;
                        $preview = \App\Support\MessagePresenter::preview($conversation->latestMessage, $me, $conversation);
                        $search = $isGroup
                            ? $title.' '.$conversation->participants->whereNull('pivot.left_at')->pluck('name')->implode(' ')
                            : ($other?->name ?? '').' '.($other?->username ?? '');
                    @endphp
                    <li data-conversation-item="{{ $conversation->id }}" data-type="{{ $isGroup ? 'group' : 'direct' }}" data-search="{{ \Illuminate\Support\Str::lower($search) }}" @if ($isActive) data-active @endif>
                        <a href="{{ route('messages.show', $conversation) }}"
                            @if ($isActive) aria-current="page" @endif
                            @class([
                                'group flex items-center gap-3 rounded-2xl px-3 py-3 transition-colors',
                                'bg-brand-50 ring-1 ring-brand-200' => $isActive,
                                'hover:bg-surface-2' => ! $isActive,
                            ])>
                            <span class="relative shrink-0">
                                <x-messages.conversation-avatar :conversation="$conversation" :viewer="$me" size="md" />
                                @if ($isGroup)
                                    <span class="absolute -bottom-1 -right-1 grid size-5 place-items-center rounded-full bg-white text-brand-700 shadow-soft ring-2 ring-white" aria-hidden="true">
                                        <x-lucide-users class="size-3" />
                                    </span>
                                @endif
                                <span data-unread-dot class="absolute -right-0.5 -top-0.5 size-3.5 rounded-full bg-brand-600 ring-2 ring-white" aria-hidden="true" @unless ($showUnread) hidden @endunless></span>
                            </span>
                            <span class="block min-w-0 flex-1">
                                <span class="flex items-center gap-1.5">
                                    <span data-title @class(['truncate text-[15px] text-ink', 'font-bold' => $showUnread, 'font-semibold' => ! $showUnread])>{{ $title }}</span>
                                    @if ($other)
                                        <x-ui.verified-badge :user="$other" class="text-[15px]" />
                                        <x-ui.premium-badge :user="$other" />
                                        <x-ui.demo-badge :user="$other" />
                                    @endif
                                    @if ($isGroup)
                                        <span class="sr-only">(group)</span>
                                    @endif
                                    @if ($conversation->last_message_at)
                                        <time data-time datetime="{{ $conversation->last_message_at->toIso8601String() }}" class="ml-auto shrink-0 pl-2 text-xs text-ink-2">{{ $conversation->last_message_at->diffForHumans(short: true) }}</time>
                                    @endif
                                </span>
                                <span class="mt-0.5 flex items-center gap-2">
                                    <span data-preview @class(['truncate text-sm', 'font-semibold text-ink' => $showUnread, 'text-ink-2' => ! $showUnread])>{{ $preview }}</span>
                                    <span data-unread-count class="ml-auto grid min-w-5 shrink-0 place-items-center rounded-full bg-brand-600 px-1.5 text-[11px] font-bold leading-5 text-white" @unless ($showUnread) hidden @endunless>
                                        <span data-unread-number>{{ $unread > 99 ? '99+' : $unread }}</span><span class="sr-only"> unread</span>
                                    </span>
                                </span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div x-show="visible === 0" x-cloak class="px-3 py-10 text-center">
                <x-lucide-search class="mx-auto size-6 text-ink-3" aria-hidden="true" />
                <p class="mt-2 text-sm font-semibold text-ink" x-text="emptyTitle"></p>
                <p class="mt-1 text-sm text-ink-2" x-show="q">No conversation matches “<span x-text="q"></span>”.</p>
                <button type="button" x-show="!q && type === 'group'" x-on:click="$refs.createGroup.showModal()" class="btn btn-outline btn-sm mt-4"><x-lucide-users-round class="size-4" aria-hidden="true" /> Create a group</button>
            </div>
        </nav>
    @endif

    <x-messages.new-message-dialog x-ref="newMessage" />
    <x-messages.create-group-dialog x-ref="createGroup" />
</div>
