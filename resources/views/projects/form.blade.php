{{--
    Shared create/edit form (AJAX via data-dv-ajax). Expects: $project, $categories, $popularSkills,
    $selectedSkillSlugs, $otherSkills, $managesSettings, $teamSize.
--}}
@php
    $editing = $project->exists;
    $links = array_values($project->external_links ?? []);
    $categoryOptions = $categories->pluck('name', 'id')->all();
    $isPublished = $project->isPublished();
@endphp

<form method="POST" action="{{ $editing ? route('projects.update', $project) : route('projects.store') }}" data-dv-ajax class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start" novalidate>
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="min-w-0 space-y-6">
        <section class="card space-y-6 p-6 sm:p-8" aria-labelledby="basics-heading">
            <div>
                <h2 id="basics-heading" class="font-display text-lg font-bold text-ink">The basics</h2>
                <p class="mt-1 text-sm text-ink-2">A clear title and pitch help the right people find your project.</p>
            </div>
            <x-sk.input name="title" label="Project title" :value="$project->title" placeholder="e.g. Lanterns of Akari — a 2D action RPG" required />
            <x-sk.input name="summary" label="Summary" :value="$project->summary" placeholder="One sentence that sells your idea" hint="One-line pitch shown on cards (180 characters max)." />
            <x-form.textarea name="description" label="Description" :value="$project->description" rows="9" maxlength="5000" required
                placeholder="What are you making, what's the vision, where are you now and what kind of help do you need?"
                hint="At least 30 characters. Line breaks are kept." />
            <x-sk.radio name="category_id" label="Category" :options="$categoryOptions" :value="$project->category_id" />
        </section>

        <section class="card space-y-5 p-6 sm:p-8" aria-labelledby="skills-heading">
            <div>
                <h2 id="skills-heading" class="font-display text-lg font-bold text-ink">Skills you're looking for</h2>
                <p class="mt-1 text-sm text-ink-2">Pick up to 15. Artists filter projects by these skills.</p>
            </div>
            @if ($popularSkills !== [])
                <fieldset>
                    <legend class="sr-only">Popular skills</legend>
                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($popularSkills as $skillName)
                            <x-sk.checkbox name="skills[]" :value="$skillName" :checked="in_array(\Illuminate\Support\Str::slug($skillName), $selectedSkillSlugs, true)">{{ $skillName }}</x-sk.checkbox>
                        @endforeach
                    </div>
                </fieldset>
            @endif
            <p class="field-error" data-error-for="skills" role="alert">{{ $errors->first('skills') }}</p>
            <x-sk.input name="other_skills" :label="$popularSkills === [] ? 'Skills (comma separated)' : 'Other skills (comma separated)'" :value="$otherSkills" placeholder="e.g. Spine 2D, Pixel Art, Sound Design" />
        </section>

        <section class="card space-y-5 p-6 sm:p-8" aria-labelledby="links-heading">
            <div>
                <h2 id="links-heading" class="font-display text-lg font-bold text-ink">Links</h2>
                <p class="mt-1 text-sm text-ink-2">Up to 3 secure (https://) links — a pitch deck, devlog, trailer or repository.</p>
            </div>
            @for ($i = 0; $i < 3; $i++)
                <x-sk.input :name="'external_links['.$i.']'" type="url" :label="'Link '.($i + 1)" :value="$links[$i] ?? ''" placeholder="https://" />
            @endfor
        </section>
    </div>

    <div class="min-w-0 space-y-6">
        <section class="card space-y-5 p-6" aria-labelledby="cover-heading">
            <h2 id="cover-heading" class="font-display text-lg font-bold text-ink">Cover</h2>
            <x-form.upload name="cover_upload_id" kind="project" label="Cover image" :current="$project->coverUrl()" aspect="aspect-[16/10]" hint="16:10 works best. JPG, PNG, WebP or GIF." />
        </section>

        <section class="card space-y-6 p-6" aria-labelledby="progress-heading">
            <h2 id="progress-heading" class="font-display text-lg font-bold text-ink">Progress</h2>
            <x-sk.radio name="stage" label="Stage" :options="\App\Enums\ProjectStage::options()" :value="$project->stage ?? \App\Enums\ProjectStage::Concept" />
            <x-sk.slider name="progress" label="Progress" :value="$project->progress ?? 0" min="0" max="100" step="5" unit="%" hint="A rough estimate is fine." />
        </section>

        @if ($managesSettings)
            <section class="card space-y-6 p-6" aria-labelledby="team-heading">
                <h2 id="team-heading" class="font-display text-lg font-bold text-ink">Team & visibility</h2>
                <x-sk.slider name="max_team_size" label="Maximum team size" :value="max($project->max_team_size ?? 4, $teamSize, 2)" :min="max(2, $teamSize)" max="20" hint="Includes you. {{ $editing ? 'Cannot be lower than your current team ('.$teamSize.').' : '' }}" />
                <div class="pt-6">
                    <x-sk.toggle name="collaboration_open" label="Open to collaborators" description="Let artists send requests to join." :checked="! $editing || $project->collaboration_status === \App\Enums\CollaborationStatus::Open" />
                </div>
                <x-sk.radio name="visibility" label="Visibility" :options="[
                    'public' => 'Public — listed in Explore',
                    'unlisted' => 'Unlisted — anyone with the link',
                    'private' => 'Private — team only',
                ]" :value="$project->visibility ?? \App\Enums\ProjectVisibility::Public" tooltip="Choose who can view your project. Drafts are always visible to your team only." />
            </section>
        @else
            <section class="rounded-[var(--radius-card)] border border-line bg-surface-2 p-5 text-sm text-ink-2" aria-label="Owner-only settings">
                <p class="flex items-start gap-2"><x-lucide-lock class="mt-0.5 size-4 shrink-0 text-ink-3" aria-hidden="true" /> Team size, visibility, recruiting and publishing are managed by the project owner.</p>
            </section>
        @endif

        <div class="card space-y-3 p-6 lg:sticky lg:top-24">
            @if (! $managesSettings || $isPublished)
                <x-sk.button type="submit" name="intent" value="save" block>Save Changes</x-sk.button>
            @else
                <x-sk.button type="submit" name="intent" value="publish" block>Publish Project</x-sk.button>
                <x-sk.button variant="secondary" type="submit" name="intent" value="draft" block>Save Draft</x-sk.button>
                <p class="field-hint text-center">Drafts are only visible to you and your team.</p>
            @endif
            <a href="{{ $editing ? route('projects.show', $project) : route('projects.mine') }}" class="btn btn-ghost w-full justify-center">Cancel</a>
        </div>
    </div>
</form>
