@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between gap-4">
        <div class="flex justify-between flex-1 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="px-3.5 py-2 text-xs font-semibold text-slate-400 bg-sand-100 border border-sand-300 rounded-lg cursor-not-allowed">
                    ← Previous
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn-outline !py-2 !px-3.5 !text-xs">
                    ← Previous
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn-outline !py-2 !px-3.5 !text-xs">
                    Next →
                </a>
            @else
                <span class="px-3.5 py-2 text-xs font-semibold text-slate-400 bg-sand-100 border border-sand-300 rounded-lg cursor-not-allowed">
                    Next →
                </span>
            @endif
        </div>

        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <p class="text-xs font-medium text-slate-600">
                Showing
                <span class="font-mono font-bold text-navy-900">{{ $paginator->firstItem() }}</span>
                to
                <span class="font-mono font-bold text-navy-900">{{ $paginator->lastItem() }}</span>
                of
                <span class="font-mono font-bold text-navy-900">{{ $paginator->total() }}</span>
                results
            </p>

            <div class="inline-flex items-center gap-1">
                {{-- Previous Page Link --}}
                @if ($paginator->onFirstPage())
                    <span class="px-2.5 py-1.5 text-xs font-semibold text-slate-400 bg-sand-100 border border-sand-300 rounded-md cursor-not-allowed" aria-disabled="true">
                        ←
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                       class="px-2.5 py-1.5 text-xs font-bold text-navy-800 bg-white border border-sand-300 rounded-md hover:border-navy-800 hover:bg-sand-50 transition-colors">
                        ←
                    </a>
                @endif

                {{-- Pagination Elements --}}
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2.5 py-1.5 text-xs font-semibold text-slate-500">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page"
                                      class="px-3 py-1.5 font-mono text-xs font-bold text-white bg-navy-800 border border-navy-900 rounded-md">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}"
                                   class="px-3 py-1.5 font-mono text-xs font-semibold text-navy-800 bg-white border border-sand-300 rounded-md hover:border-navy-800 hover:bg-sand-50 transition-colors">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                {{-- Next Page Link --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                       class="px-2.5 py-1.5 text-xs font-bold text-navy-800 bg-white border border-sand-300 rounded-md hover:border-navy-800 hover:bg-sand-50 transition-colors">
                        →
                    </a>
                @else
                    <span class="px-2.5 py-1.5 text-xs font-semibold text-slate-400 bg-sand-100 border border-sand-300 rounded-md cursor-not-allowed" aria-disabled="true">
                        →
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
