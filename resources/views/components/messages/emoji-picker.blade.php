{{--
    Compact emoji picker (dvEmojiPicker). Dispatches `dv-emoji` with the chosen character; the composer inserts
    it at the caret. Closes on Escape or an outside click. The panel is positioned against the composer row.
--}}
<div x-data="dvEmojiPicker()" x-on:keydown.escape.window="open && close($el.contains($event.target))" x-on:click.outside="close(false)">
    <button type="button" x-ref="toggle" x-on:click="toggle()" class="icon-btn size-11 text-ink-2 hover:text-brand-700"
        :aria-expanded="open ? 'true' : 'false'" aria-expanded="false" aria-haspopup="dialog" aria-controls="dv-emoji-panel" aria-label="Insert emoji" title="Emoji">
        <x-lucide-smile class="size-5" aria-hidden="true" />
    </button>

    <div id="dv-emoji-panel" x-show="open" x-cloak
        x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="translate-y-1 opacity-0"
        x-transition:leave="transition duration-100 ease-in" x-transition:leave-end="opacity-0"
        role="dialog" aria-label="Emoji picker"
        class="absolute bottom-full left-0 z-40 mb-2 w-[min(344px,100%)] rounded-2xl border border-line bg-white p-2.5 shadow-lift">
        <label for="dv-emoji-search" class="sr-only">Search emoji</label>
        <input id="dv-emoji-search" x-ref="search" type="search" class="control !rounded-xl !py-2 !text-sm" placeholder="Search emoji" autocomplete="off"
            x-model="q" x-on:keydown="searchKeys($event)">

        <div x-show="!q.trim()" class="mt-2 flex gap-0.5 overflow-x-auto" role="tablist" aria-label="Emoji categories">
            <template x-for="tab in tabs" :key="tab.id">
                <button type="button" role="tab" :aria-selected="category === tab.id ? 'true' : 'false'" :aria-label="tab.label" :title="tab.label"
                    x-on:click="category = tab.id"
                    class="grid size-9 shrink-0 place-items-center rounded-lg text-lg transition-colors hover:bg-surface-2 aria-selected:bg-brand-50 aria-selected:ring-1 aria-selected:ring-brand-200"
                    x-text="tab.icon"></button>
            </template>
        </div>

        <p class="mt-2 px-1 text-xs font-semibold text-ink-2" x-text="heading" aria-live="polite"></p>
        <div x-ref="grid" class="mt-1 grid max-h-52 grid-cols-8 gap-0.5 overflow-y-auto overscroll-contain" x-on:keydown="gridKeys($event)">
            <template x-for="entry in visible" :key="entry[0]">
                <button type="button" x-on:click="choose(entry[0])" :aria-label="nameOf(entry[1])" :title="nameOf(entry[1])"
                    class="grid aspect-square place-items-center rounded-lg text-[22px] leading-none transition-transform hover:scale-110 hover:bg-brand-50 focus-visible:bg-brand-50 focus-visible:outline-2 focus-visible:outline-brand-500"
                    x-text="entry[0]"></button>
            </template>
        </div>
    </div>
</div>
