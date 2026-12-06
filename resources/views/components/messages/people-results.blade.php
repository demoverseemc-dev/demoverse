@props(['id', 'emptyText' => 'No one found. People appear here when they accept messages from you.'])

{{-- Result list for dvPeoplePicker (keyboard: ↑/↓ to move, Enter to choose). All text via x-text. --}}
<div class="mt-2" aria-live="polite">
    <p x-show="loading" x-cloak class="flex items-center gap-2 px-1 py-2 text-sm text-ink-2" role="status">
        <span class="size-4 animate-spin rounded-full border-2 border-brand-200 border-t-brand-600" aria-hidden="true"></span> Searching…
    </p>
    <p x-show="!loading && searched && !results.length" x-cloak class="px-1 py-2 text-sm text-ink-2">{{ $emptyText }}</p>
</div>
<ul id="{{ $id }}" role="listbox" x-show="results.length" x-cloak class="max-h-60 space-y-0.5 overflow-y-auto rounded-2xl border border-line p-1" aria-label="People">
    <template x-for="(person, index) in results" :key="person.id">
        <li role="option" :aria-selected="isSelected(person) ? 'true' : 'false'" :id="'{{ $id }}-' + person.id">
            <button type="button" x-on:click="choose(person)" x-on:mouseenter="active = index"
                :class="active === index ? 'bg-brand-50' : 'hover:bg-surface-2'"
                class="flex w-full items-center gap-3 rounded-xl px-2.5 py-2 text-left transition-colors">
                <x-messages.alpine-avatar expr="person" size="sm" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[15px] font-semibold text-ink" x-text="person.name"></span>
                    <span class="block truncate text-xs text-ink-2" x-text="'@' + person.username"></span>
                </span>
                {{ $slot }}
            </button>
        </li>
    </template>
</ul>
