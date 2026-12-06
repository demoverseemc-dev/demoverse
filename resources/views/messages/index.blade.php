<x-layouts.app title="Messages" wide>
    <x-messages.shell :conversations="$conversations" :unread-total="$unreadTotal">
        <div class="relative flex flex-1 items-center justify-center overflow-y-auto bg-gradient-to-b from-white to-lavender/60 p-8">
            <x-ui.decor-mark position="right-6 top-6" class="!text-brand-100 lg:!size-24" />
            <div class="relative max-w-sm text-center">
                <span class="mx-auto grid size-16 place-items-center rounded-3xl bg-white text-brand-600 shadow-lift ring-1 ring-brand-100">
                    <x-lucide-messages-square class="size-7" aria-hidden="true" />
                </span>
                @if ($conversations->isEmpty())
                    <h2 class="mt-5 font-display text-xl font-bold text-ink">Start your first conversation</h2>
                    <p class="mt-2 text-[15px] leading-relaxed text-ink-2">Find an artist whose work you love, open their profile and press <span class="font-semibold text-ink">Message</span>. Your conversations will appear here.</p>
                    <a href="{{ route('artists.index') }}" class="btn btn-primary mt-6"><x-lucide-users class="size-4" aria-hidden="true" /> Browse artists</a>
                @else
                    <h2 class="mt-5 font-display text-xl font-bold text-ink">Select a conversation</h2>
                    <p class="mt-2 text-[15px] leading-relaxed text-ink-2">Pick a conversation from the list to read and reply. Direct messages are private between the two of you; group chats are visible to members only.</p>
                @endif
            </div>
        </div>
    </x-messages.shell>
</x-layouts.app>
