@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 text-sm" aria-label="Paginação">
        @if ($paginator->onFirstPage())
            <span class="adm-btn-ghost opacity-40">← Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="adm-btn-ghost" rel="prev">← Anterior</a>
        @endif

        <span class="text-davi-silver">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="adm-btn-ghost" rel="next">Próxima →</a>
        @else
            <span class="adm-btn-ghost opacity-40">Próxima →</span>
        @endif
    </nav>
@endif
