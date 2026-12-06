@props([
    'item' => null,        // presented message (App\Support\MessagePresenter::message) — null renders an empty <template> clone source
    'mine' => false,
    'group' => false,      // group chats show the sender's name above their first message in a run
    'continued' => false,  // same sender as the previous message on the same day
])

{{--
    One chat message. Mine: right, brand purple, white text. Theirs: left on surface-2 with the sender's avatar.
    Holds optional image thumbnails, the text, a reaction button (hover / focus; always visible on touch) and
    reaction chips. resources/js/components/messages.js clones the empty version and fills it with textContent.
--}}
@php
    $mine = (bool) ($item['mine'] ?? $mine);
    $sender = $item['sender'] ?? null;
    $senderName = $sender['name'] ?? null;
    $attachments = $item['attachments'] ?? [];
    $reactions = $item['reactions'] ?? [];
    $body = (string) ($item['body'] ?? '');
@endphp

<div
    @if ($item)
        id="m-{{ $item['id'] }}" data-message-id="{{ $item['id'] }}" data-day="{{ $item['day_key'] }}"
        @if ($item['reactions_url']) data-reactions-url="{{ $item['reactions_url'] }}" @endif
    @endif
    data-sender="{{ $sender['id'] ?? '' }}"
    data-mine="{{ $mine ? '1' : '0' }}"
    data-kind="text"
    @class([
        'dv-msg flex items-end gap-2.5',
        'justify-end' => $mine,
        'mt-1' => $continued,
        'mt-4' => ! $continued,
    ])
>
    @unless ($mine)
        <span data-avatar @class(['mb-5 shrink-0', 'invisible' => $continued]) aria-hidden="true">
            <x-messages.person-avatar :person="$sender" size="xs" />
        </span>
    @endunless

    <div @class(['flex min-w-0 max-w-[85%] flex-col sm:max-w-[70%]', 'items-end' => $mine, 'items-start' => ! $mine])>
        @if ($group && ! $mine)
            <span data-sender-name class="mb-1 px-1.5 text-xs font-semibold text-ink-2" @if ($continued) hidden @endif>{{ $senderName }}</span>
        @endif
        <span class="sr-only" data-sr-label>{{ $mine ? 'You' : ($senderName ?? 'They') }} said:</span>

        <div @class(['flex max-w-full items-center gap-1', 'flex-row-reverse' => $mine])>
            <div @class(['flex min-w-0 flex-col gap-1', 'items-end' => $mine, 'items-start' => ! $mine])>
                <div data-attachments class="dv-media" data-count="{{ count($attachments) }}" @if (! $attachments) hidden @endif>
                    @foreach ($attachments as $index => $attachment)
                        <x-messages.attachment :attachment="$attachment" :index="$index" :total="count($attachments)" :who="$mine ? 'you' : ($senderName ?? 'them')" />
                    @endforeach
                </div>
                <p data-body @if ($item && $body === '') hidden @endif @class([
                    'whitespace-pre-line break-words rounded-[20px] px-4 py-2.5 text-[15px] leading-relaxed [overflow-wrap:anywhere]',
                    'rounded-br-md bg-brand-600 text-white shadow-[0_10px_24px_-16px_rgb(109_40_217/0.8)]' => $mine,
                    'rounded-bl-md bg-surface-2 text-ink ring-1 ring-line' => ! $mine,
                ])>{{ $body }}</p>
            </div>
            <button type="button" data-react-open class="dv-react-trigger icon-btn size-8 shrink-0 text-ink-2" aria-label="Add a reaction" aria-haspopup="menu" title="React">
                <x-lucide-smile-plus class="size-[18px]" aria-hidden="true" />
            </button>
        </div>

        <div data-reactions @class(['mt-1 flex flex-wrap gap-1 empty:hidden', 'justify-end' => $mine])
            data-key="{{ json_encode($reactions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">@foreach ($reactions as $reaction)<x-messages.reaction-chip :reaction="$reaction" />@endforeach</div>

        <time data-time datetime="{{ $item['time_iso'] ?? '' }}" class="mt-1 px-1.5 text-[11px] font-medium text-ink-2">{{ $item['time_human'] ?? '' }}</time>
    </div>
</div>
