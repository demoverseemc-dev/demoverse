@php
    $isGroup = $conversation->isGroup();
    $me = auth()->user();
    $title = $conversation->titleFor($me);
    $reactions = config('demoverse.messaging.reactions');
@endphp

<x-layouts.app :title="'Messages · '.$title" wide>
    <x-messages.shell :conversations="$conversations" :active="$conversation" :unread-total="$unreadTotal">
        <div
            class="relative flex min-h-0 flex-1 flex-col"
            x-data="dvChat({
                pollUrl: @js(route('messages.poll', $conversation)),
                lastId: {{ $lastId }},
                intervalMs: {{ (int) config('demoverse.polling.messages_ms') }},
                conversationId: {{ $conversation->id }},
                anchorId: @js($anchorId),
                isGroup: @js($isGroup),
                membersVersion: @js($membersVersion),
                serverTime: @js(now()->toIso8601String()),
            })"
            x-on:dv-chat-removed.window="removed = true"
        >
            {{-- Conversation header --}}
            <header class="flex items-center gap-3 border-b border-line bg-white/95 px-3 py-3 sm:px-6 lg:h-[84px] lg:px-8">
                <a href="{{ route('messages.index') }}" class="icon-btn shrink-0 lg:hidden" aria-label="Back to conversations">
                    <x-lucide-arrow-left class="size-5" aria-hidden="true" />
                </a>

                @if ($isGroup)
                    <button type="button" data-group-info-toggle x-on:click="$dispatch('dv-group-open')"
                        class="-m-1 flex min-w-0 flex-1 items-center gap-3 rounded-2xl p-1 text-left transition-colors hover:bg-surface-2"
                        aria-label="Open group info for {{ $title }}">
                        <span class="relative shrink-0">
                            <span class="relative inline-grid size-11 place-items-center overflow-hidden rounded-2xl bg-gradient-to-br from-brand-300 to-brand-700 font-display text-sm font-bold text-white">
                                <template x-if="$store.dvGroup.avatar"><img :src="$store.dvGroup.avatar" alt="" class="absolute inset-0 size-full object-cover"></template>
                                @if ($conversation->avatarUrl())
                                    <img x-show="!$store.dvGroup.name" src="{{ $conversation->avatarUrl() }}" alt="" class="absolute inset-0 size-full object-cover" loading="eager" decoding="sync">
                                @endif
                                <span x-show="!$store.dvGroup.avatar" x-text="$store.dvGroup.initials || @js($conversation->initials())" aria-hidden="true">{{ $conversation->initials() }}</span>
                            </span>
                            <span class="absolute -bottom-1 -right-1 grid size-5 place-items-center rounded-full bg-white text-brand-700 shadow-soft ring-2 ring-white" aria-hidden="true"><x-lucide-users class="size-3" /></span>
                        </span>
                        <span class="block min-w-0">
                            <span class="block truncate font-display text-[17px] font-bold text-ink" x-text="$store.dvGroup.name || @js($title)">{{ $title }}</span>
                            <span class="block truncate text-sm text-ink-2">
                                <span x-text="$store.dvGroup.count || {{ count($members) }}">{{ count($members) }}</span> members · Group chat
                            </span>
                        </span>
                    </button>
                    <button type="button" x-on:click="$dispatch('dv-group-open')" class="btn btn-outline btn-sm shrink-0" aria-label="Group info">
                        <x-lucide-info class="size-4" aria-hidden="true" /><span class="hidden sm:inline">Group info</span>
                    </button>
                @else
                    <x-ui.avatar :user="$other" size="md" />
                    <div class="min-w-0 flex-1">
                        <h2 class="flex items-center gap-1.5 font-display text-[17px] font-bold text-ink">
                            <span class="truncate">{{ $title }}</span>
                            @if ($other)
                                <x-ui.verified-badge :user="$other" />
                                <x-ui.premium-badge :user="$other" />
                                <x-ui.demo-badge :user="$other" />
                            @endif
                        </h2>
                        @if ($other)
                            <p class="truncate text-sm text-ink-2">
                                {{ '@'.$other->username }}
                                @if ($other->profile->roleNames())
                                    <span aria-hidden="true">·</span> {{ implode(' · ', array_slice($other->profile->roleNames(), 0, 2)) }}
                                @endif
                            </p>
                        @endif
                    </div>
                    @if ($canViewProfile)
                        <a href="{{ $other->profileUrl() }}" class="btn btn-outline btn-sm shrink-0">
                            <x-lucide-user-round class="size-4" aria-hidden="true" />
                            <span class="hidden sm:inline">View profile</span>
                            <span class="sr-only sm:hidden">View {{ $title }}'s profile</span>
                        </a>
                    @endif
                @endif
            </header>

            {{-- Message history (the only scrolling element; the composer stays outside it) --}}
            <div class="relative min-h-0 flex-1">
                <div
                    x-ref="scroller"
                    x-on:scroll.passive="onScroll()"
                    class="absolute inset-0 overflow-y-auto overscroll-contain bg-gradient-to-b from-white via-white to-lavender/50 px-3 pb-6 sm:px-6 lg:px-10"
                >
                    <div class="mx-auto w-full max-w-3xl">
                        @if ($hasEarlier)
                            <div class="flex justify-center pt-5">
                                <a href="{{ route('messages.show', ['conversation' => $conversation, 'before' => $earliestId]) }}" class="btn btn-outline btn-sm">
                                    <x-lucide-chevron-up class="size-4" aria-hidden="true" /> Load earlier messages
                                </a>
                            </div>
                        @endif

                        <div x-ref="list" x-on:click="onListClick($event)" role="log" aria-live="polite" aria-relevant="additions" aria-label="Messages in {{ $title }}">
                            @php
                                $previous = null;
                            @endphp
                            @foreach ($messages as $item)
                                @if ($previous === null || $previous['day_key'] !== $item['day_key'])
                                    <x-messages.day-separator :key="$item['day_key']" :label="$item['day_label']" />
                                @endif
                                @if ($item['kind'] === 'system')
                                    <x-messages.system-message :item="$item" />
                                @else
                                    <x-messages.bubble
                                        :item="$item"
                                        :group="$isGroup"
                                        :continued="$previous !== null && $previous['kind'] !== 'system' && $previous['day_key'] === $item['day_key'] && ($previous['sender']['id'] ?? null) === ($item['sender']['id'] ?? null)"
                                    />
                                @endif
                                @php
                                    $previous = $item;
                                @endphp
                            @endforeach
                        </div>

                        @if ($messages->isEmpty())
                            <div x-ref="empty" class="flex flex-col items-center px-4 py-16 text-center">
                                @if ($isGroup)
                                    <x-messages.conversation-avatar :conversation="$conversation" :viewer="$me" size="lg" />
                                    <h3 class="mt-4 font-display text-lg font-bold text-ink">Welcome to {{ $title }}</h3>
                                    <p class="mt-1.5 max-w-sm text-[15px] leading-relaxed text-ink-2">Share ideas, references and work in progress. Only members of this group can see its messages and images.</p>
                                @else
                                    <x-ui.avatar :user="$other" size="lg" ring />
                                    <h3 class="mt-4 font-display text-lg font-bold text-ink">Say hello to {{ $title }}</h3>
                                    <p class="mt-1.5 max-w-sm text-[15px] leading-relaxed text-ink-2">
                                        Introduce yourself and share what you'd like to work on together. Only the two of you can see this conversation.
                                    </p>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <button
                    type="button"
                    x-show="showNewPill"
                    x-cloak
                    x-transition.opacity
                    x-on:click="scrollToBottom()"
                    class="absolute bottom-4 left-1/2 z-10 inline-flex -translate-x-1/2 items-center gap-1.5 rounded-full bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-lift hover:bg-brand-700"
                >
                    <x-lucide-arrow-down class="size-4" aria-hidden="true" /> New messages
                </button>
            </div>

            {{-- Composer --}}
            <div class="border-t border-line bg-white px-3 pb-3 pt-3 sm:px-6 lg:px-10 lg:pb-5 lg:pt-4">
                <p x-show="removed" x-cloak class="mx-auto flex max-w-3xl items-center gap-2 rounded-2xl bg-surface-2 px-4 py-3 text-sm text-ink-2" role="status">
                    <x-lucide-lock class="size-4 shrink-0" aria-hidden="true" />
                    You're no longer part of this conversation, so new messages aren't shown and you can't reply.
                </p>
                @if ($canSend)
                    <div x-show="!removed">
                        <x-messages.composer :conversation="$conversation" :placeholder-name="$isGroup ? null : $title" />
                    </div>
                @elseif (! $isGroup && ! $other)
                    <p class="mx-auto flex max-w-3xl items-center gap-2 rounded-2xl bg-surface-2 px-4 py-3 text-sm text-ink-2">
                        <x-lucide-lock class="size-4 shrink-0" aria-hidden="true" />
                        This account no longer exists, so you can't reply to this conversation.
                    </p>
                @else
                    <p class="mx-auto flex max-w-3xl items-center gap-2 rounded-2xl bg-surface-2 px-4 py-3 text-sm text-ink-2">
                        <x-lucide-lock class="size-4 shrink-0" aria-hidden="true" />
                        Verify your email address to send messages.
                    </p>
                @endif
            </div>

            @if ($isGroup)
                <x-messages.group-panel :conversation="$conversation" :members="$members" :my-role="$myRole" />
            @endif

            {{-- Quick reactions (one shared popover, positioned next to the message's reaction button) --}}
            <div x-ref="reactionMenu" x-show="reactionMenu.open" x-cloak x-transition.opacity.duration.120ms
                role="menu" aria-label="Choose a reaction"
                class="fixed z-50 flex gap-1 rounded-full border border-line bg-white p-1.5 shadow-lift"
                :style="{ top: `${reactionMenu.top}px`, left: `${reactionMenu.left}px` }"
                x-on:click.outside="if (!$event.target.closest('[data-react-open]')) closeReactionMenu(false)"
                x-on:keydown.escape.prevent.stop="closeReactionMenu()"
                x-on:keydown="reactionMenuKeys($event)">
                @foreach ($reactions as $emoji)
                    <button type="button" role="menuitem" x-on:click="pickReaction(@js($emoji))" aria-label="React with {{ $emoji }}"
                        class="grid size-10 place-items-center rounded-full text-[22px] leading-none transition-transform hover:scale-110 hover:bg-brand-50 focus-visible:bg-brand-50 focus-visible:outline-2 focus-visible:outline-brand-500">{{ $emoji }}</button>
                @endforeach
            </div>

            {{-- Accessible image viewer (native modal dialog: focus is contained, Escape closes) --}}
            <dialog x-ref="viewer" aria-label="Image viewer"
                class="m-auto h-[min(92dvh,920px)] max-h-none w-[min(96vw,1100px)] max-w-none overflow-hidden rounded-[var(--radius-modal)] bg-[#141020] p-0 text-white backdrop:bg-ink/80 backdrop:backdrop-blur-[2px]"
                x-on:close="onViewerClosed()"
                x-on:keydown.left.prevent="step(-1)" x-on:keydown.right.prevent="step(1)"
                x-on:click.self="closeViewer()">
                <div class="flex h-full flex-col">
                    <div class="flex items-center gap-2 px-3 py-3 sm:px-4">
                        <p class="min-w-0 flex-1 truncate text-sm text-white/80">
                            <span class="font-semibold text-white" x-text="viewer.sender"></span>
                            <span x-show="viewer.time"> · <span x-text="viewer.time"></span></span>
                            <span x-show="viewer.items.length > 1"> · <span x-text="(viewer.index + 1) + ' of ' + viewer.items.length"></span></span>
                        </p>
                        <a :href="current?.download" class="inline-flex h-10 items-center gap-2 rounded-xl bg-white/10 px-3.5 text-sm font-semibold text-white transition-colors hover:bg-white/20">
                            <x-lucide-download class="size-4" aria-hidden="true" /><span class="hidden sm:inline">Download</span><span class="sr-only sm:hidden">Download image</span>
                        </a>
                        <button type="button" x-on:click="closeViewer()" class="grid size-10 place-items-center rounded-xl text-white transition-colors hover:bg-white/15" aria-label="Close image viewer" autofocus>
                            <x-lucide-x class="size-5" aria-hidden="true" />
                        </button>
                    </div>
                    <div class="relative grid min-h-0 flex-1 place-items-center px-2 pb-3 sm:px-14">
                        <img :src="current?.url" :alt="current?.alt ?? ''" class="max-h-full max-w-full rounded-lg object-contain">
                        <button type="button" x-show="viewer.items.length > 1" x-on:click="step(-1)" class="absolute left-2 top-1/2 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Previous image">
                            <x-lucide-chevron-left class="size-6" aria-hidden="true" />
                        </button>
                        <button type="button" x-show="viewer.items.length > 1" x-on:click="step(1)" class="absolute right-2 top-1/2 grid size-11 -translate-y-1/2 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" aria-label="Next image">
                            <x-lucide-chevron-right class="size-6" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            </dialog>

            {{-- Clone sources for messages that arrive after page load (filled with textContent only). --}}
            <template x-ref="tplMine"><x-messages.bubble :mine="true" :group="$isGroup" /></template>
            <template x-ref="tplTheirs"><x-messages.bubble :mine="false" :group="$isGroup" /></template>
            <template x-ref="tplSystem"><x-messages.system-message /></template>
            <template x-ref="tplDay"><x-messages.day-separator /></template>
            <template x-ref="tplAttachment"><x-messages.attachment /></template>
            <template x-ref="tplReaction"><x-messages.reaction-chip /></template>
        </div>
    </x-messages.shell>
</x-layouts.app>
