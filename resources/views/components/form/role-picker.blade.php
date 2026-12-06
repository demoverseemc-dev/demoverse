@props([
    'name' => 'creative_roles',
    'label' => 'Creative roles',
    'roles' => null,          // Collection of App\Models\CreativeRole (defaults to all, ordered)
    'selected' => [],         // array of selected role ids
    'hint' => 'Pick every role that describes you — you can choose more than one.',
    'required' => true,
])

{{--
    Multi-select creative roles: purple chips, each one an original <sakuga-checkbox> (form-associated,
    sends name[]=id only when ticked). Keyboard: Tab between chips, Space toggles. The server validates the ids.
--}}
@php
    app(\App\Support\Sakuga::class)->use('checkbox');
    $roles ??= \App\Models\CreativeRole::allOrdered();
    $chosen = array_map('intval', session()->hasOldInput() ? (array) old($name, []) : (array) $selected);
    $error = ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($name) ?: ($errors ?? new \Illuminate\Support\ViewErrorBag)->first($name.'.*');
    $id = 'roles-'.$name;
@endphp

<fieldset {{ $attributes->class('min-w-0') }} aria-describedby="{{ $id }}-hint">
    <legend class="field-label">
        {{ $label }}
        @if ($required)
            <span class="text-brand-600" aria-hidden="true">*</span>
        @endif
    </legend>
    <p id="{{ $id }}-hint" class="-mt-1 mb-3 text-[13px] text-ink-2">{{ $hint }}</p>

    <div class="flex flex-wrap gap-2.5" x-data="{ count: {{ count($chosen) }} }" x-on:change="count = [...$el.querySelectorAll('sakuga-checkbox')].filter(c => c.checked).length">
        @foreach ($roles as $role)
            @php($isOn = in_array($role->id, $chosen, true))
            <div
                x-data="{ on: @js($isOn) }"
                x-on:change="on = $event.target.checked"
                :class="on ? 'border-brand-400 bg-brand-50 text-brand-900 shadow-[0_6px_16px_-10px_rgb(109_40_217/0.6)]' : 'border-line-strong bg-white text-ink hover:border-brand-300'"
                @class([
                    'rounded-full border py-1.5 pl-2 pr-4 transition-colors',
                    'border-brand-400 bg-brand-50 text-brand-900' => $isOn,
                    'border-line-strong bg-white text-ink' => ! $isOn,
                ])
            >
                <sakuga-checkbox name="{{ $name }}[]" value="{{ $role->id }}" @if ($isOn) checked @endif class="dv-role-chip">{{ $role->name }}</sakuga-checkbox>
            </div>
        @endforeach
        <p class="sr-only" aria-live="polite" x-text="count + (count === 1 ? ' role selected' : ' roles selected')"></p>
    </div>
    <p class="field-error" data-error-for="{{ $name }}" role="alert">{{ $error }}</p>
</fieldset>
