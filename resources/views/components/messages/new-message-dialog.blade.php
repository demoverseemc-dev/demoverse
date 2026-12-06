{{-- "New message": search people you can message and open (or create) the direct conversation. --}}
<dialog {{ $attributes->merge(['class' => 'dv-dialog m-auto w-[min(480px,calc(100vw-24px))] max-h-[calc(100dvh-32px)] overflow-y-auto rounded-[var(--radius-modal)] border border-line bg-white p-0 shadow-lift backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]']) }}
    aria-labelledby="dv-new-message-title">
    <div class="p-5 sm:p-6" x-data="dvPeoplePicker({ url: @js(route('messages.people')), multiple: false })" x-init="$el.closest('dialog').addEventListener('close', () => reset())">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="dv-new-message-title" class="font-display text-xl font-bold text-ink">New message</h2>
                <p class="mt-1 text-sm text-ink-2">Find an artist or collaborator by name or @username.</p>
            </div>
            <form method="dialog"><button class="icon-btn -m-1.5" aria-label="Close"><x-lucide-x class="size-5" aria-hidden="true" /></button></form>
        </div>

        <label for="dv-new-message-search" class="field-label mt-5">Search people</label>
        <input id="dv-new-message-search" x-ref="query" type="search" class="control" placeholder="Name or @username" autocomplete="off"
            role="combobox" aria-autocomplete="list" aria-controls="dv-new-message-results" :aria-expanded="results.length ? 'true' : 'false'"
            :aria-activedescendant="active >= 0 && results[active] ? 'dv-new-message-results-' + results[active].id : null"
            x-model="q" x-on:input="search()" x-on:keydown="keys($event)" x-on:keydown.enter.prevent>

        <x-messages.people-results id="dv-new-message-results">
            <x-lucide-message-square class="size-4 shrink-0 text-brand-600" aria-hidden="true" />
        </x-messages.people-results>
    </div>
</dialog>
