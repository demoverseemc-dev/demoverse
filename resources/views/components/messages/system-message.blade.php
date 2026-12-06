@props(['item' => null])

{{-- A group membership notice ("Mika added Rin"). Plain text only. Empty version is a JS clone source. --}}
<div @if ($item) id="m-{{ $item['id'] }}" data-message-id="{{ $item['id'] }}" data-day="{{ $item['day_key'] }}" @endif
    data-kind="system" data-sender=""
    class="dv-msg-system mt-4 flex flex-col items-center gap-1 px-4 text-center">
    <p data-body class="max-w-[92%] rounded-full bg-surface-2 px-3.5 py-1.5 text-xs font-medium leading-relaxed text-ink-2 ring-1 ring-line">{{ $item['body'] ?? '' }}</p>
    <time data-time datetime="{{ $item['time_iso'] ?? '' }}" class="text-[11px] font-medium text-ink-2">{{ $item['time_human'] ?? '' }}</time>
</div>
