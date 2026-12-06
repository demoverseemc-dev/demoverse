@props(['title', 'href' => null, 'linkLabel' => 'View All', 'as' => 'h2', 'id' => null])

<div {{ $attributes->class('mb-5 flex items-end justify-between gap-4') }}>
    <{{ $as }} class="section-title" @if ($id) id="{{ $id }}" @endif>{{ $title }}</{{ $as }}>
    @if ($href)
        <a href="{{ $href }}" class="link-arrow shrink-0">
            {{ $linkLabel }}
            <x-lucide-arrow-right class="size-4" aria-hidden="true" />
        </a>
    @endif
    {{ $slot }}
</div>
