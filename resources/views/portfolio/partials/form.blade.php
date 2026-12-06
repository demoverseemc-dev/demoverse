{{-- Shared create/edit fields for a portfolio item. Expects $item, $categories. --}}
@php
    $categoryOptions = $categories->pluck('name', 'id')->all();
@endphp

<div class="grid gap-6 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">
    <section class="card p-6 sm:p-8" aria-labelledby="artwork-image-heading">
        <h2 id="artwork-image-heading" class="font-display text-lg font-bold text-ink">Artwork</h2>
        <p class="mt-1 text-sm text-ink-2">Upload the finished piece. We keep its original proportions on the detail page.</p>
        <x-form.upload name="image_upload_id" kind="portfolio" label="Artwork image" :current="$item->exists ? $item->imageUrl() : null" aspect="aspect-[4/3]" required class="mt-6" />
    </section>

    <section class="card space-y-6 p-6 sm:p-8" aria-labelledby="artwork-details-heading">
        <h2 id="artwork-details-heading" class="font-display text-lg font-bold text-ink">Details</h2>
        <x-sk.input name="title" label="Title" :value="$item->title" placeholder="e.g. Neon Skyline at Dusk" required />
        <x-form.textarea name="description" label="Description" :value="$item->description" rows="5" maxlength="2000" placeholder="Process, tools, or the story behind the piece." />
        <x-form.select name="category_id" label="Category" :options="$categoryOptions" :value="$item->category_id" placeholder="No category" />

        <div>
            <label for="created_on" class="field-label">Date created</label>
            <input
                type="date"
                id="created_on"
                name="created_on"
                class="control"
                value="{{ old('created_on', $item->created_on?->format('Y-m-d')) }}"
                max="{{ now()->format('Y-m-d') }}"
                aria-describedby="created_on-hint"
            >
            <p id="created_on-hint" class="field-hint">Optional. When you made this piece (can't be in the future).</p>
            <p class="field-error" data-error-for="created_on" role="alert">{{ $errors->first('created_on') }}</p>
        </div>

        <x-sk.toggle name="is_public" label="Public" class="border-t border-line pt-24"
            description="Public artwork appears on your profile and in discovery. Private artwork is only visible to you."
            :checked="(bool) $item->is_public" />
    </section>
</div>
