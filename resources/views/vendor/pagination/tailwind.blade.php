{{-- Pagination bergaya token Rendara (kapsul, hitam untuk halaman aktif); aman hingga lebar 320 px. --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col items-center gap-4 sm:flex-row sm:justify-between">
        <p class="text-sm text-gray-600">
            Menampilkan <span class="font-medium text-gray-900">{{ $paginator->firstItem() }}</span>–<span class="font-medium text-gray-900">{{ $paginator->lastItem() }}</span>
            dari <span class="font-medium text-gray-900">{{ $paginator->total() }}</span>
        </p>

        <div class="flex flex-wrap items-center justify-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 text-gray-300" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                    <x-lucide name="arrow-left" class="size-4" />
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 text-gray-700 transition-all hover:bg-gray-100" aria-label="{{ __('pagination.previous') }}">
                    <x-lucide name="arrow-left" class="size-4" />
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="inline-flex h-9 min-w-9 items-center justify-center px-1 text-sm text-gray-500" aria-disabled="true">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex h-9 min-w-9 items-center justify-center rounded-full bg-black px-3 text-sm font-medium text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex h-9 min-w-9 items-center justify-center rounded-full px-3 text-sm text-gray-700 transition-all hover:bg-gray-100" aria-label="Halaman {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 text-gray-700 transition-all hover:bg-gray-100" aria-label="{{ __('pagination.next') }}">
                    <x-lucide name="arrow-right" class="size-4" />
                </a>
            @else
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 text-gray-300" aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                    <x-lucide name="arrow-right" class="size-4" />
                </span>
            @endif
        </div>
    </nav>
@endif
