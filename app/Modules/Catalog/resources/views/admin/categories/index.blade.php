@extends('shared::layouts.admin')

@section('title', 'Kategori Desain')
@section('page_title', 'Kategori Desain')
@section('page_subtitle', 'Kategori dipakai arsitek saat menambah desain dan klien saat mencari')

@section('content')
  @if ($errors->has('category'))
    <x-alert type="error" class="page-flash">
      <x-icon name="alert" />
      <span>{{ $errors->first('category') }}</span>
    </x-alert>
  @endif

  <section class="card" aria-labelledby="add-category" style="margin-bottom: 24px">
    <h2 id="add-category" class="section-title" style="margin-bottom: 16px">Tambah kategori</h2>
    <form method="POST" action="{{ route('catalog.admin.categories.store') }}" novalidate>
      @csrf
      <div class="form-grid">
        <x-form.input name="name" label="Nama kategori" required maxlength="60" placeholder="mis. Rumah Minimalis" />
        <x-form.input name="description" label="Deskripsi (opsional)" maxlength="255" />
      </div>
      <div class="form-actions" style="margin-top: 16px">
        <button type="submit" class="btn btn-primary">Tambah Kategori</button>
      </div>
    </form>
  </section>

  <div class="toolbar">
    <x-search-box placeholder="Cari nama kategori…" />
  </div>

  <div class="data-table-wrap">
    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="tag">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state :title="request('search') ? 'Tidak ada kategori yang cocok dengan pencarian.' : 'Belum ada kategori.'" icon="tag" />
    @else
      <table class="data-table">
        <caption class="sr-only">Daftar kategori</caption>
        <thead>
          <tr>
            <th scope="col">Kategori</th>
            <th scope="col" class="cell-hide-mobile">Slug</th>
            <th scope="col">Dipakai</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $category)
            <tr>
              <td class="cell-primary" data-label="Kategori">
                <span class="person__name">{{ $category->name }}</span>
                @if ($category->description)
                  <span class="person__email">{{ $category->description }}</span>
                @endif
              </td>
              <td data-label="Slug" class="cell-hide-mobile text-muted">{{ $category->slug }}</td>
              <td data-label="Dipakai">{{ $category->designs_count }} desain</td>
              <td class="cell-action">
                <a href="{{ route('catalog.admin.categories.edit', $category) }}" class="btn btn-secondary btn-sm">Ubah<span class="sr-only"> {{ $category->name }}</span></a>
                <form method="POST" action="{{ route('catalog.admin.categories.destroy', $category) }}" data-confirm="Hapus kategori {{ $category->name }}?">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-danger-outline btn-sm">Hapus<span class="sr-only"> {{ $category->name }}</span></button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>

  <x-pagination :paginator="$items" />
@endsection
