@props([
    'conversations',
    'active' => null,
    'unreadTotal' => 0,
])

{{--
    Full-height two-pane chat layout. Desktop: list on the left + conversation pane.
    Mobile: the inbox shows only the list; an open conversation shows only the chat (with a back link).
    Height = viewport minus the top bar (and the mobile bottom nav); the negative margin cancels the
    shell's bottom padding so the page itself never scrolls.
--}}
<div class="flex h-[calc(100dvh-132px-env(safe-area-inset-bottom))] -mb-28 border-line lg:-mb-12 lg:h-[calc(100dvh-76px)]">
    <x-messages.conversation-list
        :conversations="$conversations"
        :active="$active"
        :unread-total="$unreadTotal"
        :class="\Illuminate\Support\Arr::toCssClasses([
            'w-full shrink-0 border-line lg:w-[340px] lg:border-r xl:w-[380px]',
            'hidden lg:flex' => $active,
            'flex' => ! $active,
        ])"
    />

    <section @class([
        'min-w-0 flex-1 flex-col bg-white',
        'flex' => $active,
        'hidden lg:flex' => ! $active,
    ]) aria-label="{{ $active ? 'Conversation' : 'No conversation selected' }}">
        {{ $slot }}
    </section>
</div>
