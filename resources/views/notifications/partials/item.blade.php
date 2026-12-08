{{--
    One notification row. Clicking it POSTs notifications.read (marks it read on the server)
    and the response redirects to the notification's link. $n = NotificationController::present().
--}}
<li>
    <form method="POST" action="{{ route('notifications.read', $n['id']) }}">
        @csrf
        <button type="submit" @class([
            'group relative flex w-full items-start gap-4 px-4 py-4 text-left transition-colors sm:px-6 sm:py-5',
            'bg-brand-50/60 hover:bg-brand-50' => ! $n['read'],
            'hover:bg-surface-2' => $n['read'],
        ])>
            @unless ($n['read'])
                <span class="absolute inset-y-3 left-0 w-1 rounded-r-full bg-brand-500" aria-hidden="true"></span>
            @endunless

            <span class="relative shrink-0">
                @if ($n['actor'])
                    @if ($n['actor']['avatar'])
                        <img src="{{ $n['actor']['avatar'] }}" alt="" class="size-11 rounded-full object-cover" loading="lazy" decoding="async">
                    @else
                        <span class="grid size-11 place-items-center rounded-full bg-gradient-to-br from-brand-300 to-brand-600 font-display text-sm font-bold text-white" aria-hidden="true">{{ $n['actor']['initials'] }}</span>
                    @endif
                    <span class="absolute -bottom-1 -right-1 grid size-6 place-items-center rounded-full bg-white text-brand-700 shadow-soft ring-2 ring-white">
                        <x-dynamic-component :component="'lucide-'.$n['icon']" class="size-3.5" aria-hidden="true" />
                    </span>
                @else
                    <span class="grid size-11 place-items-center rounded-2xl bg-brand-100 text-brand-700">
                        <x-dynamic-component :component="'lucide-'.$n['icon']" class="size-5" aria-hidden="true" />
                    </span>
                @endif
            </span>

            <span class="block min-w-0 flex-1">
                <span class="flex flex-col gap-0.5 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                    <span @class(['block text-[15px] leading-snug text-ink', 'font-bold' => ! $n['read'], 'font-semibold' => $n['read']])>{{ $n['title'] }}</span>
                    <time datetime="{{ $n['time_iso'] }}" class="shrink-0 text-xs font-medium text-ink-2 sm:pt-0.5">{{ $n['time_human'] }}</time>
                </span>
                @if ($n['body'] !== '')
                    <span class="mt-1 line-clamp-2 block text-sm leading-relaxed text-ink-2">{{ $n['body'] }}</span>
                @endif
                @if ($n['actor'] && $n['actor']['username'])
                    <span class="mt-1.5 flex items-center gap-1 text-xs font-medium text-ink-2">{{ $n['actor']['name'] }}@if ($n['actor']['premium'] ?? false)<x-ui.premium-badge force :interactive="false" class="!size-4" />@endif · {{ '@'.$n['actor']['username'] }}</span>
                @endif
            </span>

            <span class="mt-1 flex shrink-0 items-center gap-2 self-center">
                @unless ($n['read'])
                    <span class="size-2.5 rounded-full bg-brand-600"><span class="sr-only">Unread</span></span>
                @endunless
                <x-lucide-chevron-right class="size-4 text-ink-3 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
            </span>
        </button>
    </form>
</li>
