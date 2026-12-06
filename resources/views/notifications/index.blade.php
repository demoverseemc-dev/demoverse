<x-layouts.app title="Notifications">
    <div>
        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Inbox</p>
                <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Notifications</h1>
                <p class="mt-2 max-w-2xl text-[15px] leading-relaxed text-ink-2">
                    @if ($unreadCount)
                        You have <span class="font-semibold text-ink">{{ $unreadCount }} unread</span> {{ \Illuminate\Support\Str::plural('notification', $unreadCount) }}.
                    @else
                        You're all caught up.
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('settings.edit') }}" class="btn btn-ghost btn-sm">
                    <x-lucide-settings class="size-4" aria-hidden="true" /> Preferences
                </a>
                @if ($unreadCount)
                    <x-sk.button variant="secondary" size="sm" :action="route('notifications.read-all')" method="POST" data-reload>
                        Mark all as read
                    </x-sk.button>
                @endif
            </div>
        </header>

        <div class="mt-8">
            <x-sk.tabs
                group="notif"
                label="Filter notifications"
                :tabs="['all' => 'All', 'unread' => $unreadCount ? 'Unread ('.$unreadCount.')' : 'Unread']"
                :selected="$tab"
                sync-url
            />
        </div>

        @foreach (['all' => $all, 'unread' => $unread] as $key => $paginator)
            <section data-tab-panel="notif:{{ $key }}" @if ($tab !== $key) hidden @endif class="mt-6" aria-label="{{ $key === 'all' ? 'All notifications' : 'Unread notifications' }}">
                @if ($paginator->isEmpty())
                    @if ($key === 'all')
                        <x-ui.empty-state icon="bell" title="No notifications yet" description="When someone follows you, asks to collaborate, requests a commission or sends you a message, it will show up here.">
                            <a href="{{ route('artists.index') }}" class="btn btn-primary"><x-lucide-users class="size-4" aria-hidden="true" /> Discover artists</a>
                            <a href="{{ route('projects.index') }}" class="btn btn-outline">Browse projects</a>
                        </x-ui.empty-state>
                    @else
                        <x-ui.empty-state icon="circle-check" title="You're all caught up" description="There are no unread notifications. New activity will appear here as it happens.">
                            <a href="{{ route('notifications.index', ['tab' => 'all']) }}" class="btn btn-outline">See all notifications</a>
                        </x-ui.empty-state>
                    @endif
                @else
                    <ul class="card divide-y divide-line overflow-hidden" role="list">
                        @foreach ($paginator as $n)
                            @include('notifications.partials.item', ['n' => $n])
                        @endforeach
                    </ul>
                    {{ $paginator->appends(['tab' => $key])->links() }}
                @endif
            </section>
        @endforeach
    </div>
</x-layouts.app>
