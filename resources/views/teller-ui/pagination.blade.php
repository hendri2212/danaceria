@if ($paginator->total())
    <div class="pagination-footer">
        <span>Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
            data</span>
        <nav class="pagination" aria-label="Halaman data">
            @if ($paginator->previousPageUrl())
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya">←</a>
            @endif
            <span>
                {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
            @if ($paginator->nextPageUrl())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya">→</a>
            @endif
        </nav>
    </div>
@endif
