@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="mt-10 flex items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span class="btn btn-outline btn-sm pointer-events-none opacity-40" aria-disabled="true">
                <x-lucide-arrow-left class="size-4" aria-hidden="true" /> Previous
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-outline btn-sm">
                <x-lucide-arrow-left class="size-4" aria-hidden="true" /> Previous
            </a>
        @endif

        <ul class="hidden items-center gap-1 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-2 text-sm text-ink-3">{{ $element }}</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="grid size-9 place-items-center rounded-xl bg-brand-600 text-sm font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="grid size-9 place-items-center rounded-xl text-sm font-semibold text-ink-2 hover:bg-brand-50 hover:text-brand-700" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ul>
        <p class="text-sm text-ink-2 sm:hidden">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</p>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-outline btn-sm">
                Next <x-lucide-arrow-right class="size-4" aria-hidden="true" />
            </a>
        @else
            <span class="btn btn-outline btn-sm pointer-events-none opacity-40" aria-disabled="true">
                Next <x-lucide-arrow-right class="size-4" aria-hidden="true" />
            </span>
        @endif
    </nav>
@endif
