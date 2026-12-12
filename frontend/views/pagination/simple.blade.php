@if($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="{{ __('Páginas') }}">
        <span>
            @if($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} {{ __('de') }} {{ $paginator->total() }}
            @else
                {{ __('Página') }} {{ $paginator->currentPage() }}
            @endif
        </span>
        <div>
            @if($paginator->onFirstPage())
                <span class="page-disabled">{{ __('Anterior') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('Anterior') }}</a>
            @endif
            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Siguiente') }}</a>
            @else
                <span class="page-disabled">{{ __('Siguiente') }}</span>
            @endif
        </div>
    </nav>
@endif
