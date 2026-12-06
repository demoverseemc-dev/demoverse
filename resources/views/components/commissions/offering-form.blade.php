@props(['offering', 'categories'])

{{-- Create / edit form for a commission offering (AJAX via data-dv-ajax; validation errors land in [data-error-for]). --}}
@php
    $editing = $offering->exists;
    $priceMin = old('price_min', $offering->price_min_cents ? intdiv($offering->price_min_cents, 100) : '');
    $priceMax = old('price_max', $offering->price_max_cents ? intdiv($offering->price_max_cents, 100) : '');
    $currency = old('currency', $offering->currency ?? 'USD');
@endphp

<form method="POST" action="{{ $editing ? route('commissions.update', $offering) : route('commissions.store') }}" data-dv-ajax class="space-y-6" novalidate>
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <section class="card p-6 sm:p-8" aria-labelledby="offering-basics">
        <h2 id="offering-basics" class="font-display text-lg font-bold text-ink">What you offer</h2>
        <p class="mt-1 text-sm text-ink-2">A clear title and description help clients know exactly what to expect.</p>

        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,320px)]">
            <div class="space-y-6">
                <x-sk.input name="title" label="Title" :value="$offering->title" placeholder="e.g. Full-body character illustration" required />
                <x-form.select name="category_id" label="Category" :options="$categories->pluck('name', 'id')->all()" :value="$offering->category_id" placeholder="Choose a category" required />
                <x-form.textarea name="description" label="Description" :value="$offering->description" rows="9" maxlength="4000" required
                    placeholder="What's included, your process, number of revisions, what you need from the client…"
                    hint="At least 30 characters. Line breaks are kept." />
            </div>
            <x-form.upload name="sample_upload_id" kind="commission" label="Sample image" :current="$offering->sampleImageUrl()" aspect="aspect-[4/3]"
                hint="Show an example of this kind of work. JPG, PNG, WebP or GIF." />
        </div>
    </section>

    <section class="card p-6 sm:p-8" aria-labelledby="offering-pricing">
        <h2 id="offering-pricing" class="font-display text-lg font-bold text-ink">Pricing &amp; delivery</h2>
        <p class="mt-1 text-sm text-ink-2">Indicative prices in whole units. You agree on the final price and payment directly with each client.</p>

        <div class="mt-6 grid gap-6 sm:grid-cols-3">
            <div>
                <label for="f-price_min" class="field-label">Starting price <span class="text-brand-600" aria-hidden="true">*</span></label>
                <input id="f-price_min" name="price_min" type="number" inputmode="numeric" min="1" max="{{ \App\Http\Requests\CommissionOfferingRequest::MAX_PRICE }}" step="1"
                    value="{{ $priceMin }}" class="control" required placeholder="40" @error('price_min') aria-invalid="true" @enderror>
                <p class="field-error" data-error-for="price_min" role="alert">@error('price_min'){{ $message }}@enderror</p>
            </div>
            <div>
                <label for="f-price_max" class="field-label">Maximum price <span class="font-normal text-ink-2">(optional)</span></label>
                <input id="f-price_max" name="price_max" type="number" inputmode="numeric" min="1" max="{{ \App\Http\Requests\CommissionOfferingRequest::MAX_PRICE }}" step="1"
                    value="{{ $priceMax }}" class="control" placeholder="120" aria-describedby="f-price_max-hint" @error('price_max') aria-invalid="true" @enderror>
                <p id="f-price_max-hint" class="field-hint">Leave empty to show “From …”.</p>
                <p class="field-error" data-error-for="price_max" role="alert">@error('price_max'){{ $message }}@enderror</p>
            </div>
            <x-form.select name="currency" label="Currency" :options="\App\Http\Requests\CommissionOfferingRequest::CURRENCIES" :value="$currency" required />
        </div>

        <x-sk.slider class="mt-8 max-w-xl" name="delivery_days" label="Typical delivery time" :value="$offering->delivery_days ?? 14" min="1" max="90" step="1" unit=" days"
            hint="An estimate from the moment you start work." />
    </section>

    <section class="card p-6 sm:p-8" aria-labelledby="offering-status">
        <h2 id="offering-status" class="font-display text-lg font-bold text-ink">Availability</h2>
        <p class="mt-1 text-sm text-ink-2">Open offers accept new requests. Paused offers stay visible but don't accept new requests. Closed offers are hidden from the marketplace.</p>
        <x-sk.radio class="mt-5" name="status" label="Status" :options="\App\Enums\OfferingStatus::options()" :value="$offering->status ?? \App\Enums\OfferingStatus::Open" inline
            tooltip="Paused offers stay visible but don't accept new requests" />
    </section>

    <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ $editing ? route('commissions.show', $offering) : route('commissions.manage', ['tab' => 'offerings']) }}" class="btn btn-ghost justify-center">Cancel</a>
        <x-sk.button type="submit">{{ $editing ? 'Save Changes' : 'Create Offering' }}</x-sk.button>
    </div>
</form>
