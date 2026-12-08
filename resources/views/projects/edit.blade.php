<x-layouts.app :title="'Edit '.$project->title">
    <div class="space-y-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <a href="{{ route('projects.show', $project) }}" class="link-arrow"><x-lucide-arrow-left class="size-4" aria-hidden="true" /> Back to project</a>
                <h1 class="mt-4 break-words font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Edit project</h1>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <p class="text-[15px] font-semibold text-ink-2">{{ $project->title }}</p>
                    <x-projects.status-badges :project="$project" />
                </div>
            </div>
            @if ($managesSettings)
                <a href="{{ route('projects.manage', $project) }}" class="btn btn-outline shrink-0"><x-lucide-users class="size-4" aria-hidden="true" /> Manage Team</a>
            @endif
        </header>

        @include('projects.form')

        @include('projects.partials.media-manager')

        @can('delete', $project)
            <section class="card flex flex-col gap-4 border-red-100 p-6 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="danger-heading">
                <div>
                    <h2 id="danger-heading" class="font-display text-lg font-bold text-ink">Delete project</h2>
                    <p class="mt-1 text-sm text-ink-2">Removes the project, its team and all requests. This can't be undone.</p>
                </div>
                <form method="POST" action="{{ route('projects.destroy', $project) }}" data-dv-ajax data-dv-confirm="Delete “{{ $project->title }}”?" data-dv-confirm-body="The project, its team and all collaboration requests will be removed. This can't be undone." data-dv-confirm-label="Delete project">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger"><x-lucide-trash-2 class="size-4" aria-hidden="true" /> Delete Project</button>
                </form>
            </section>
        @endcan
    </div>
</x-layouts.app>
