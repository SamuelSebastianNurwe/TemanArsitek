@extends('shared::layouts.admin')

@section('title', 'Lokasi')
@section('page_title', 'Lokasi')
@section('page_subtitle', 'Kota dan kabupaten untuk domisili arsitek dan filter pencarian')

@section('content')
  @if ($errors->has('location'))
    <x-alert type="error" class="page-flash">
      <x-icon name="alert" />
      <span>{{ $errors->first('location') }}</span>
    </x-alert>
  @endif

  <section class="card" aria-labelledby="add-location" style="margin-bottom: 24px">
    <h2 id="add-location" class="section-title" style="margin-bottom: 16px">Tambah lokasi</h2>
    <form method="POST" action="{{ route('catalog.admin.locations.store') }}" novalidate>
      @csrf
      @include('catalog::admin.locations.fields', ['location' => null])
      <div class="form-actions" style="margin-top: 16px">
        <button type="submit" class="btn btn-primary">Tambah Lokasi</button>
      </div>
    </form>
  </section>

  <div class="toolbar">
    <x-search-box placeholder="Cari nama kota atau kabupaten…" :keep="['province']" />
    <form method="GET" action="{{ url()->current() }}" class="search-box">
      <label for="province-filter" class="sr-only">Saring provinsi</label>
      @if (filled(request('search')))
        <input type="hidden" name="search" value="{{ request('search') }}">
      @endif
      <select id="province-filter" name="province" onchange="this.form.submit()">
        <option value="">Semua provinsi</option>
        @foreach ($provinces as $province)
          <option value="{{ $province }}" @selected(request('province') === $province)>{{ $province }}</option>
        @endforeach
      </select>
      <noscript><button type="submit" class="btn btn-secondary btn-sm">Terapkan</button></noscript>
    </form>
  </div>

  <div class="data-table-wrap">
    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="map-pin">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state :title="request()->hasAny(['search', 'province']) ? 'Tidak ada lokasi yang cocok.' : 'Belum ada lokasi.'" icon="map-pin" />
    @else
      <table class="data-table">
        <caption class="sr-only">Daftar lokasi</caption>
        <thead>
          <tr>
            <th scope="col">Lokasi</th>
            <th scope="col">Provinsi</th>
            <th scope="col">Dipakai</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $location)
            <tr>
              <td class="cell-primary" data-label="Lokasi"><span class="person__name">{{ $location->label() }}</span></td>
              <td data-label="Provinsi">{{ $location->province }}</td>
              <td data-label="Dipakai">{{ $location->architect_profiles_count }} arsitek</td>
              <td class="cell-action">
                <a href="{{ route('catalog.admin.locations.edit', $location) }}" class="btn btn-secondary btn-sm">Ubah<span class="sr-only"> {{ $location->label() }}</span></a>
                <form method="POST" action="{{ route('catalog.admin.locations.destroy', $location) }}" data-confirm="Hapus lokasi {{ $location->label() }}?">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-danger-outline btn-sm">Hapus<span class="sr-only"> {{ $location->label() }}</span></button>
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
