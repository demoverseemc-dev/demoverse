@props(['count' => 0])

{{--
    Live notification bell (dvBell in resources/js/components/notifications.js).
    Opens a dropdown with the latest notifications (fetched from notifications.feed), polls the unread
    count while the tab is visible, and toasts when something new arrives. All text is rendered with x-text.
--}}
@php
    $icons = \App\Http\Controllers\NotificationController::ICONS;
@endphp

<div
    class="relative"
    x-data="dvBell({
        feedUrl: @js(route('notifications.feed')),
        readAllUrl: @js(route('notifications.read-all')),
        readUrl: @js(route('notifications.read', '__ID__')),
        count: {{ (int) $count }},
        intervalMs: {{ (int) config('demoverse.polling.notifications_ms') }},
    })"
    x-on:keydown.escape.window="open && close()"
    x-on:click.outside="close(false)"
>
    <button
        type="button"
        x-ref="button"
        x-on:click="toggle()"
        class="icon-btn relative"
        aria-haspopup="dialog"
        aria-controls="dv-bell-panel"
        :aria-expanded="open.toString()"
        aria-expanded="false"
        :aria-label="buttonLabel"
        aria-label="Notifications{{ $count ? ' ('.$count.' unread)' : '' }}"
    >
        <x-lucide-bell class="size-5" aria-hidden="true" />
        <span
            x-show="count > 0"
            x-text="badge"
            @if (! $count) x-cloak @endif
            class="absolute right-1 top-1 grid min-w-[18px] place-items-center rounded-full bg-brand-600 px-1 text-[10px] font-bold leading-[18px] text-white ring-2 ring-white"
            aria-hidden="true"
        >{{ $count > 9 ? '9+' : $count }}</span>
    </button>
    <span class="sr-only" aria-live="polite" x-text="live"></span>

    <div
        id="dv-bell-panel"
        x-ref="panel"
        x-show="open"
        x-cloak
        x-transition.origin.top.right
        role="dialog"
        aria-label="Notifications"
        tabindex="-1"
        class="fixed inset-x-3 top-[68px] z-50 flex max-h-[calc(100dvh-160px)] flex-col rounded-2xl border border-line bg-white shadow-lift outline-none sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-2 sm:max-h-[min(560px,calc(100dvh-120px))] sm:w-[400px]"
    >
        <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3.5">
            <p class="flex items-center gap-2 font-display text-base font-bold text-ink">
                Notifications
                <span x-show="count > 0" x-cloak class="badge badge-brand !px-2 !py-0 !text-[11px]" x-text="count + ' new'"></span>
            </p>
            <button
                type="button"
                x-on:click="markAllRead()"
                :disabled="busy || count === 0"
                class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-[13px] font-semibold text-brand-700 hover:bg-brand-50 disabled:cursor-default disabled:text-ink-3 disabled:hover:bg-transparent"
            >
                <x-lucide-check-check class="size-4" aria-hidden="true" /> Mark all as read
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
            {{-- Loading --}}
            <div x-show="status === 'loading'" class="space-y-1 p-2" aria-hidden="true">
                @for ($i = 0; $i < 3; $i++)
                    <div class="flex gap-3 p-2.5">
                        <div class="skeleton size-10 shrink-0 !rounded-full"></div>
                        <div class="flex-1 space-y-2 pt-1">
                            <div class="skeleton h-3 w-3/4"></div>
                            <div class="skeleton h-3 w-1/2"></div>
                        </div>
                    </div>
                @endfor
            </div>
            <p x-show="status === 'loading'" class="sr-only" role="status">Loading notifications…</p>

            {{-- Error --}}
            <div x-show="status === 'error'" x-cloak class="px-6 py-10 text-center" role="alert">
                <x-lucide-triangle-alert class="mx-auto size-6 text-warning-ink" aria-hidden="true" />
                <p class="mt-2 text-sm font-semibold text-ink">Couldn't load notifications</p>
                <button type="button" x-on:click="load()" class="btn btn-outline btn-sm mt-3">Try again</button>
            </div>

            {{-- Empty --}}
            <div x-show="status === 'ready' && items.length === 0" x-cloak class="px-6 py-10 text-center">
                <span class="mx-auto grid size-12 place-items-center rounded-2xl bg-brand-50 text-brand-600">
                    <x-lucide-bell class="size-5" aria-hidden="true" />
                </span>
                <p class="mt-3 font-display text-[15px] font-bold text-ink">No notifications yet</p>
                <p class="mt-1 text-sm text-ink-2">New followers, collaboration requests, commissions and messages show up here.</p>
            </div>

            {{-- Items --}}
            <ul x-show="status === 'ready' && items.length > 0" x-cloak class="space-y-0.5 p-2">
                <template x-for="item in items" :key="item.id">
                    <li>
                        <a
                            :href="item.url"
                            x-on:click="visit(item, $event)"
                            class="relative flex gap-3 rounded-xl p-2.5 pr-7 transition-colors hover:bg-surface-2"
                            :class="item.read ? '' : 'bg-brand-50/70 hover:!bg-brand-50'"
                        >
                            <span class="relative shrink-0">
                                <template x-if="item.actor && item.actor.avatar">
                                    <img :src="item.actor.avatar" :alt="item.actor.name" class="size-10 rounded-full object-cover" loading="lazy">
                                </template>
                                <template x-if="item.actor && !item.actor.avatar">
                                    <span class="grid size-10 place-items-center rounded-full bg-gradient-to-br from-brand-300 to-brand-600 font-display text-xs font-bold text-white" x-text="item.actor.initials"></span>
                                </template>
                                <span
                                    class="grid place-items-center rounded-full text-brand-700"
                                    :class="item.actor ? 'absolute -bottom-1 -right-1 size-5 bg-white ring-2 ring-white shadow-soft' : 'size-10 bg-brand-100'"
                                >
                                    @foreach ($icons as $icon)
                                        <x-dynamic-component :component="'lucide-'.$icon" x-show="item.icon === '{{ $icon }}'" class="size-[60%]" aria-hidden="true" />
                                    @endforeach
                                </span>
                            </span>
                            <span class="block min-w-0 flex-1">
                                <span class="block text-sm leading-snug text-ink" :class="item.read ? 'font-medium' : 'font-semibold'" x-text="item.title"></span>
                                <span class="mt-0.5 line-clamp-2 block text-[13px] leading-snug text-ink-2" x-show="item.body" x-text="item.body"></span>
                                <time class="mt-1 block text-xs text-ink-2" :datetime="item.time_iso" x-text="item.time_human"></time>
                            </span>
                            <span x-show="!item.read" class="absolute right-3 top-4 size-2 rounded-full bg-brand-600">
                                <span class="sr-only">Unread</span>
                            </span>
                        </a>
                    </li>
                </template>
            </ul>
        </div>

        <div class="border-t border-line p-2">
            <a href="{{ route('notifications.index') }}" x-on:click="leave()" class="flex items-center justify-center gap-1.5 rounded-xl px-3 py-2.5 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                View all notifications <x-lucide-arrow-right class="size-4" aria-hidden="true" />
            </a>
        </div>
    </div>
</div>
