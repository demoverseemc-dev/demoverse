@props(['conversation', 'members' => [], 'myRole' => null])

{{--
    Group info side panel (dvGroupPanel). Every button here maps to an endpoint that is authorized again on the
    server (ConversationPolicy); hiding a button is only a convenience. Member data is rendered with x-text.
--}}
@php
    $groupData = [
        'name' => $conversation->name,
        'description' => $conversation->description,
        'avatar' => $conversation->avatarUrl(),
        'initials' => $conversation->initials(),
        'my_role' => $myRole,
        'members' => $members,
    ];
    $maxMembers = (int) config('demoverse.messaging.group_max_members', 32);
@endphp

<div
    x-data="dvGroupPanel({
        group: @js($groupData),
        addUrl: @js(route('messages.groups.members.add', $conversation)),
        leaveUrl: @js(route('messages.groups.leave', $conversation)),
        maxMembers: {{ $maxMembers }},
        avatarMaxEdge: {{ (int) config('demoverse.messaging.group_avatar_max_edge', 512) }},
    })"
    x-on:dv-group-open.window="show()"
    x-on:keydown.escape.window="open && close()"
>
    <div x-show="open" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-ink/30 sm:bg-ink/10" x-on:click="close()" aria-hidden="true"></div>

    <aside x-show="open" x-cloak x-trap.inert="open"
        x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-x-6 opacity-0"
        x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="translate-x-6 opacity-0"
        role="dialog" aria-modal="true" aria-labelledby="dv-group-panel-title"
        class="absolute inset-y-0 right-0 z-30 flex w-full flex-col border-l border-line bg-white shadow-lift sm:w-[384px]">
        <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4">
            <h2 id="dv-group-panel-title" class="font-display text-lg font-bold text-ink">Group info</h2>
            <button type="button" class="icon-btn -mr-1.5" x-on:click="close()" aria-label="Close group info"><x-lucide-x class="size-5" aria-hidden="true" /></button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain">
            {{-- Details --}}
            <section class="border-b border-line px-5 py-6 text-center" x-show="!editing">
                <x-messages.alpine-avatar expr="group" size="xl" square class="mx-auto shadow-lift" />
                <p class="mt-4 break-words font-display text-xl font-bold text-ink" x-text="group.name"></p>
                <p class="mt-1 text-sm text-ink-2"><span x-text="memberCount"></span> <span x-text="memberCount === 1 ? 'member' : 'members'"></span><template x-if="roleLabel"><span> · <span x-text="roleLabel"></span></span></template></p>
                <p x-show="group.description" class="mx-auto mt-3 max-w-xs whitespace-pre-line break-words text-[15px] leading-relaxed text-ink-2" x-text="group.description"></p>
                <button type="button" x-show="canManage" x-on:click="startEditing()" class="btn btn-outline btn-sm mt-4">
                    <x-lucide-pencil class="size-4" aria-hidden="true" /> Edit group
                </button>
            </section>

            {{-- Edit (owners and admins) --}}
            <section x-show="editing" x-cloak class="border-b border-line px-5 py-5">
                <form method="POST" action="{{ route('messages.groups.update', $conversation) }}" enctype="multipart/form-data" data-dv-ajax
                    x-on:dv:success="saved($event)" class="space-y-4">
                    @csrf
                    <div class="flex items-center gap-4">
                        <span class="relative grid size-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-gradient-to-br from-brand-300 to-brand-700 font-display text-lg font-bold text-white">
                            <template x-if="avatarPreview || (group.avatar && !removeAvatar)">
                                <img :src="avatarPreview || group.avatar" alt="Group photo" class="absolute inset-0 size-full object-cover">
                            </template>
                            <span x-show="!(avatarPreview || (group.avatar && !removeAvatar))" x-text="group.initials" aria-hidden="true"></span>
                        </span>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline btn-sm" x-on:click="$refs.avatarFile.click()"><x-lucide-image-plus class="size-4" aria-hidden="true" /> Change photo</button>
                            <button type="button" class="btn btn-ghost btn-sm" x-show="avatarPreview || (group.avatar && !removeAvatar)"
                                x-on:click="removeAvatar = true; avatarPreview = null; $refs.avatarFile.value = ''">Remove</button>
                        </div>
                        <input type="file" name="avatar" x-ref="avatarFile" class="sr-only" accept="image/jpeg,image/png,image/webp,image/gif" tabindex="-1" aria-hidden="true" x-on:change="pickAvatar($event)">
                        <input type="hidden" name="remove_avatar" :value="removeAvatar ? 1 : 0">
                    </div>
                    <p class="field-error" data-error-for="avatar" role="alert"></p>

                    <div>
                        <label for="dv-edit-group-name" class="field-label">Group name</label>
                        <input id="dv-edit-group-name" x-ref="editName" name="name" type="text" maxlength="80" required class="control" :value="group.name">
                        <p class="field-error" data-error-for="name" role="alert"></p>
                    </div>
                    <div>
                        <label for="dv-edit-group-description" class="field-label">Description</label>
                        <textarea id="dv-edit-group-description" name="description" rows="3" maxlength="500" class="control resize-y" x-bind:value="group.description ?? ''"></textarea>
                        <p class="field-error" data-error-for="description" role="alert"></p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="btn btn-ghost btn-sm" x-on:click="editing = false; avatarPreview = null; removeAvatar = false">Cancel</button>
                        <x-sk.button type="submit" size="sm">Save changes</x-sk.button>
                    </div>
                </form>
            </section>

            {{-- Members --}}
            <section class="px-5 py-5">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-display text-[15px] font-bold text-ink">Members <span class="font-sans text-sm font-medium text-ink-2">(<span x-text="memberCount"></span>/{{ $maxMembers }})</span></h3>
                    <button type="button" x-show="canManage && !adding && memberCount < maxMembers" x-on:click="adding = true; editing = false; $nextTick(() => $root.querySelector('#dv-add-members-search')?.focus())" class="btn btn-outline btn-sm">
                        <x-lucide-user-plus class="size-4" aria-hidden="true" /> Add
                    </button>
                </div>

                <div x-show="adding" x-cloak class="mt-4 rounded-2xl bg-surface-2 p-3 ring-1 ring-line"
                    x-data="dvPeoplePicker({ url: @js(route('messages.people')), conversationId: {{ $conversation->id }}, multiple: true, limit: {{ $maxMembers }} })">
                    <label for="dv-add-members-search" class="field-label">Add people</label>
                    <input id="dv-add-members-search" x-ref="query" type="search" class="control bg-white" placeholder="Search by name or @username" autocomplete="off"
                        role="combobox" aria-autocomplete="list" aria-controls="dv-add-members-results" :aria-expanded="results.length ? 'true' : 'false'"
                        :aria-activedescendant="active >= 0 && results[active] ? 'dv-add-members-results-' + results[active].id : null"
                        x-model="q" x-on:input="search()" x-on:keydown="keys($event)" x-on:keydown.enter.prevent>
                    <div x-show="selected.length" class="mt-2 flex flex-wrap gap-1.5" aria-label="People to add">
                        <template x-for="person in selected" :key="person.id">
                            <span class="inline-flex items-center gap-1 rounded-full bg-white py-1 pl-2.5 pr-1 text-sm font-semibold text-brand-800 ring-1 ring-brand-100">
                                <span x-text="person.name"></span>
                                <button type="button" class="grid size-5 place-items-center rounded-full hover:bg-brand-50" x-on:click="unselect(person)" :aria-label="'Remove ' + person.name"><x-lucide-x class="size-3.5" aria-hidden="true" /></button>
                            </span>
                        </template>
                    </div>
                    <x-messages.people-results id="dv-add-members-results" empty-text="No one found. People already in the group, or who don’t accept messages from you, are not listed.">
                        <span x-show="isSelected(person)" class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-600 text-white"><x-lucide-check class="size-3.5" aria-hidden="true" /></span>
                        <span x-show="!isSelected(person)" class="grid size-6 shrink-0 place-items-center rounded-full border border-line-strong text-ink-2"><x-lucide-plus class="size-3.5" aria-hidden="true" /></span>
                    </x-messages.people-results>
                    <div class="mt-3 flex justify-end gap-2">
                        <button type="button" class="btn btn-ghost btn-sm" x-on:click="reset(); adding = false">Cancel</button>
                        <button type="button" class="btn btn-primary btn-sm disabled:cursor-not-allowed disabled:opacity-50" :disabled="!selected.length" x-on:click="addSelected($data)">
                            Add <span x-text="selected.length || ''"></span>
                        </button>
                    </div>
                </div>

                <ul class="mt-3 divide-y divide-line" aria-label="Group members">
                    <template x-for="member in group.members" :key="member.id">
                        <li class="flex items-center gap-3 py-3">
                            <x-messages.alpine-avatar expr="member" size="sm" />
                            <div class="min-w-0 flex-1">
                                <p class="flex min-w-0 items-center gap-1.5 text-[15px] font-semibold text-ink">
                                    <template x-if="member.profile_url"><a :href="member.profile_url" class="truncate hover:text-brand-700" x-text="member.name"></a></template>
                                    <template x-if="!member.profile_url"><span class="truncate" x-text="member.name"></span></template>
                                    <span x-show="member.is_me" class="shrink-0 text-sm font-medium text-ink-2">(you)</span>
                                </p>
                                <p class="truncate text-xs text-ink-2" x-text="'@' + member.username"></p>
                            </div>
                            <span x-show="member.role === 'owner'" class="badge badge-brand shrink-0"><x-lucide-crown class="size-3.5" aria-hidden="true" /> Owner</span>
                            <span x-show="member.role === 'admin'" class="badge badge-neutral shrink-0"><x-lucide-shield-check class="size-3.5" aria-hidden="true" /> Admin</span>
                            <div x-show="member.role_url || member.remove_url" class="relative shrink-0" x-data="{ menu: false }"
                                x-on:click.outside="menu = false" x-on:keydown.escape.stop="menu = false; $refs.menuButton.focus()">
                                <button type="button" x-ref="menuButton" class="icon-btn size-9" x-on:click="menu = !menu" :aria-expanded="menu ? 'true' : 'false'" aria-haspopup="menu" :aria-label="'Manage ' + member.name">
                                    <x-lucide-ellipsis class="size-[18px]" aria-hidden="true" />
                                </button>
                                <div x-show="menu" x-cloak x-transition:enter="transition-opacity duration-100" x-transition:enter-start="opacity-0" role="menu" class="absolute right-0 top-full z-10 mt-1 w-52 rounded-xl border border-line bg-white p-1 shadow-lift">
                                    <button type="button" role="menuitem" x-show="member.role_url && member.role === 'member'" x-on:click="menu = false; setRole(member, 'admin')" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-ink hover:bg-surface-2">
                                        <x-lucide-shield-check class="size-4 text-brand-600" aria-hidden="true" /> Make admin
                                    </button>
                                    <button type="button" role="menuitem" x-show="member.role_url && member.role === 'admin'" x-on:click="menu = false; setRole(member, 'member')" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-ink hover:bg-surface-2">
                                        <x-lucide-shield-check class="size-4 text-ink-2" aria-hidden="true" /> Remove admin role
                                    </button>
                                    <button type="button" role="menuitem" x-show="member.remove_url" x-on:click="menu = false; removeMember(member)" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-sm font-medium text-danger-ink hover:bg-red-50">
                                        <x-lucide-user-minus class="size-4" aria-hidden="true" /> Remove from group
                                    </button>
                                </div>
                            </div>
                        </li>
                    </template>
                </ul>
            </section>
        </div>

        <div class="border-t border-line px-5 py-4">
            <button type="button" x-on:click="leave()" class="btn btn-danger-ghost w-full justify-center">
                <x-lucide-log-out class="size-4" aria-hidden="true" /> Leave group
            </button>
        </div>
    </aside>
</div>
