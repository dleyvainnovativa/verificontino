@if ($paginator->total() > 0)
<nav class="vg-pager" role="navigation" aria-label="Paginación">
    <div class="vg-pager__info">
        Mostrando <b>{{ $paginator->firstItem() }}</b>–<b>{{ $paginator->lastItem() }}</b>
        de <b>{{ $paginator->total() }}</b> sesiones
    </div>

    @if ($paginator->hasPages())
    <div class="vg-pager__nav">
        @if ($paginator->onFirstPage())
            <span class="vg-pager__btn" aria-disabled="true">
                <i class="bi bi-chevron-left"></i> Anterior
            </span>
        @else
            <a class="vg-pager__btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                <i class="bi bi-chevron-left"></i> Anterior
            </a>
        @endif

        <span class="vg-pager__info d-none d-sm-inline" style="align-self:center">
            Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}
        </span>

        @if ($paginator->hasMorePages())
            <a class="vg-pager__btn" href="{{ $paginator->nextPageUrl() }}" rel="next">
                Siguiente <i class="bi bi-chevron-right"></i>
            </a>
        @else
            <span class="vg-pager__btn" aria-disabled="true">
                Siguiente <i class="bi bi-chevron-right"></i>
            </span>
        @endif
    </div>
    @endif
</nav>
@endif
