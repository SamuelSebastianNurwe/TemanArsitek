@props(['paginator'])

@if ($paginator->total() > 0 && $paginator->lastPage() > 1)
  <nav class="pagination" aria-label="Navigasi halaman">
    <p>
      @if ($paginator->count() > 0)
        Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
      @else
        Halaman {{ $paginator->currentPage() }} kosong
      @endif
    </p>
    <div class="pagination__pages">
      @if ($paginator->onFirstPage())
        <span class="btn btn-secondary btn-sm" aria-disabled="true"><x-icon name="chevron-left" size="sm" /> Sebelumnya</span>
      @else
        <a class="btn btn-secondary btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev"><x-icon name="chevron-left" size="sm" /> Sebelumnya</a>
      @endif
      @if ($paginator->hasMorePages())
        <a class="btn btn-secondary btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya <x-icon name="chevron-right" size="sm" /></a>
      @else
        <span class="btn btn-secondary btn-sm" aria-disabled="true">Berikutnya <x-icon name="chevron-right" size="sm" /></span>
      @endif
    </div>
  </nav>
@endif
