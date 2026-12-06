@props(['project'])

{{-- Publication status + visibility, shown to the team (My Projects, project page, edit form). --}}
@php
    $status = $project->status;
    $visibility = $project->visibility;
@endphp

<span {{ $attributes->class('inline-flex flex-wrap items-center gap-1.5') }}>
    @switch($status)
        @case(\App\Enums\ProjectStatus::Published)
            <span class="badge badge-success"><x-lucide-circle-check class="size-3.5" aria-hidden="true" /> Published</span>
            @break
        @case(\App\Enums\ProjectStatus::Archived)
            <span class="badge badge-neutral"><x-lucide-archive class="size-3.5" aria-hidden="true" /> Archived</span>
            @break
        @default
            <span class="badge badge-warning"><x-lucide-file-pen class="size-3.5" aria-hidden="true" /> Draft</span>
    @endswitch

    @switch($visibility)
        @case(\App\Enums\ProjectVisibility::Private)
            <span class="badge badge-neutral"><x-lucide-lock class="size-3.5" aria-hidden="true" /> Private</span>
            @break
        @case(\App\Enums\ProjectVisibility::Unlisted)
            <span class="badge badge-neutral"><x-lucide-eye-off class="size-3.5" aria-hidden="true" /> Unlisted</span>
            @break
        @default
            <span class="badge badge-neutral"><x-lucide-globe class="size-3.5" aria-hidden="true" /> Public</span>
    @endswitch
</span>
