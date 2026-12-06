{{--
    "Create group": name, optional description and avatar, and searchable member selection.
    Submitted with the bridge (<form data-dv-ajax>); the server validates every member again.
--}}
@php
    $maxMembers = (int) config('demoverse.messaging.group_max_members', 32);
@endphp

<dialog {{ $attributes->merge(['class' => 'dv-dialog m-auto w-[min(540px,calc(100vw-24px))] max-h-[calc(100dvh-32px)] overflow-hidden rounded-[var(--radius-modal)] border border-line bg-white p-0 shadow-lift backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]']) }}
    aria-labelledby="dv-create-group-title">
    <form method="POST" action="{{ route('messages.groups.store') }}" enctype="multipart/form-data" data-dv-ajax
        class="flex max-h-[calc(100dvh-32px)] flex-col"
        x-data="dvPeoplePicker({ url: @js(route('messages.people')), multiple: true, limit: {{ $maxMembers - 1 }} })"
        x-on:dv:success="$el.closest('dialog').close()">
        @csrf

        <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4 sm:px-6">
            <div>
                <h2 id="dv-create-group-title" class="font-display text-xl font-bold text-ink">Create a group</h2>
                <p class="mt-1 text-sm text-ink-2">Bring your team together — animators, devs and artists in one chat.</p>
            </div>
            <button type="button" class="icon-btn -m-1.5" aria-label="Close" x-on:click="$el.closest('dialog').close()"><x-lucide-x class="size-5" aria-hidden="true" /></button>
        </div>

        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
            <div class="flex items-center gap-4" x-data="dvAvatarInput({ maxEdge: {{ (int) config('demoverse.messaging.group_avatar_max_edge', 512) }} })">
                <button type="button" x-on:click="$refs.avatarFile.click()" class="group relative grid size-16 shrink-0 place-items-center overflow-hidden rounded-2xl border-2 border-dashed border-line-strong bg-surface-2 text-brand-600 transition-colors hover:border-brand-300" aria-label="Choose a group photo (optional)">
                    <template x-if="preview"><img :src="preview" alt="Selected group photo" class="absolute inset-0 size-full object-cover"></template>
                    <x-lucide-image-plus x-show="!preview" class="size-6" aria-hidden="true" />
                </button>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-ink">Group photo <span class="font-normal text-ink-2">(optional)</span></p>
                    <p class="text-xs text-ink-2">JPG, PNG, WebP or GIF. Only members can see it.</p>
                    <button type="button" x-show="preview" x-cloak x-on:click="clear()" class="mt-1 text-xs font-semibold text-brand-700 hover:underline">Remove photo</button>
                    <p class="field-error" data-error-for="avatar" role="alert"></p>
                </div>
                <input type="file" name="avatar" x-ref="avatarFile" class="sr-only" accept="image/jpeg,image/png,image/webp,image/gif" tabindex="-1" aria-hidden="true" x-on:change="pick($event)">
            </div>

            <div>
                <label for="dv-group-name" class="field-label">Group name <span class="text-brand-600" aria-hidden="true">*</span></label>
                <input id="dv-group-name" name="name" type="text" class="control" maxlength="80" required placeholder="e.g. Neon City animation team" autocomplete="off">
                <p class="field-error" data-error-for="name" role="alert"></p>
            </div>

            <div>
                <label for="dv-group-description" class="field-label">Description <span class="font-normal text-ink-2">(optional)</span></label>
                <textarea id="dv-group-description" name="description" rows="2" maxlength="500" class="control resize-y" placeholder="What is this group working on?"></textarea>
                <p class="field-error" data-error-for="description" role="alert"></p>
            </div>

            <div>
                <label for="dv-group-members" class="field-label">Members <span class="text-brand-600" aria-hidden="true">*</span></label>
                <div x-show="selected.length" x-cloak class="mb-2 flex flex-wrap gap-1.5" aria-label="Selected members">
                    <template x-for="person in selected" :key="person.id">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 py-1 pl-1 pr-1.5 text-sm font-semibold text-brand-800 ring-1 ring-brand-100">
                            <x-messages.alpine-avatar expr="person" size="xs" class="!size-6" />
                            <span x-text="person.name"></span>
                            <button type="button" class="grid size-5 place-items-center rounded-full hover:bg-brand-100" x-on:click="unselect(person)" :aria-label="'Remove ' + person.name">
                                <x-lucide-x class="size-3.5" aria-hidden="true" />
                            </button>
                            <input type="hidden" name="member_ids[]" :value="person.id">
                        </span>
                    </template>
                </div>
                <input id="dv-group-members" x-ref="query" type="search" class="control" placeholder="Search by name or @username" autocomplete="off"
                    role="combobox" aria-autocomplete="list" aria-controls="dv-group-member-results" :aria-expanded="results.length ? 'true' : 'false'"
                    :aria-activedescendant="active >= 0 && results[active] ? 'dv-group-member-results-' + results[active].id : null"
                    aria-describedby="dv-group-members-hint"
                    x-model="q" x-on:input="search()" x-on:keydown="keys($event)" x-on:keydown.enter.prevent>
                <p id="dv-group-members-hint" class="field-hint"><span x-text="selected.length"></span> selected · up to {{ $maxMembers }} members including you</p>
                <p class="field-error" data-error-for="member_ids" role="alert"></p>

                <x-messages.people-results id="dv-group-member-results">
                    <span x-show="isSelected(person)" class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-600 text-white"><x-lucide-check class="size-3.5" aria-hidden="true" /></span>
                    <span x-show="!isSelected(person)" class="grid size-6 shrink-0 place-items-center rounded-full border border-line-strong text-ink-2"><x-lucide-plus class="size-3.5" aria-hidden="true" /></span>
                </x-messages.people-results>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
            <button type="button" class="btn btn-outline" x-on:click="$el.closest('dialog').close()">Cancel</button>
            <button type="submit" class="btn btn-primary disabled:cursor-not-allowed disabled:opacity-50" :disabled="!selected.length"><x-lucide-users-round class="size-4" aria-hidden="true" /> Create group</button>
        </div>
    </form>
</dialog>
