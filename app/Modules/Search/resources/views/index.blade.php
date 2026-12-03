@extends('shared::layouts.public')

@section('title', 'Cari Desain dan Arsitek')

@use('App\Modules\Search\Enums\SearchType')

@php
  $selectedLocation = (string) old('location', $criteria->locationId);
  $selectedCategory = (string) old('category', $criteria->categorySlug);
  $selectedSort = (string) old('sort', $criteria->sort->value);
@endphp

@section('content')
  <div class="page-head">
    <div>
      <h1 class="page-title">Cari Desain dan Arsitek</h1>
      <p class="page-subtitle">Temukan desain rumah berdasarkan kata kunci, lokasi arsitek, kategori, dan rentang harga.</p>
    </div>
  </div>

  <div class="page-stack">
    @if ($errors->any())
      <x-alert type="danger">
        <x-icon name="alert" />
        <ul class="search-errors">
          @foreach ($errors->all() as $message)
            <li>{{ $message }}</li>
          @endforeach
        </ul>
      </x-alert>
    @endif

    <form method="GET" action="{{ route('search.index') }}" class="search-form" role="search">
      <input type="hidden" name="type" value="{{ $criteria->type->value }}">

      <div class="form-group search-form__keyword">
        <label for="q">Kata kunci</label>
        <input id="q" type="search" name="q" value="{{ old('q', $criteria->keyword) }}" placeholder="Cari judul desain atau nama arsitek…" maxlength="{{ config('teman_arsitek.search.keyword_max_length') }}" autocomplete="off">
      </div>

      <div class="search-form__grid">
        <div class="form-group">
          <label for="location">Lokasi</label>
          <select id="location" name="location">
            <option value="">Semua lokasi</option>
            @foreach ($locationsByProvince as $province => $locations)
              <optgroup label="{{ $province }}">
                @foreach ($locations as $location)
                  <option value="{{ $location->id }}" @selected($selectedLocation === (string) $location->id)>{{ $location->label() }}</option>
                @endforeach
              </optgroup>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label for="category">Kategori</label>
          <select id="category" name="category">
            <option value="">Semua kategori</option>
            @foreach ($categories as $category)
              <option value="{{ $category->slug }}" @selected($selectedCategory === $category->slug)>{{ $category->name }}</option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label for="min_price">Harga minimum</label>
          <input id="min_price" type="text" inputmode="numeric" name="min_price" value="{{ old('min_price', $criteria->minPrice) }}" placeholder="Rp 0" @error('min_price') aria-invalid="true" @enderror>
        </div>

        <div class="form-group">
          <label for="max_price">Harga maksimum</label>
          <input id="max_price" type="text" inputmode="numeric" name="max_price" value="{{ old('max_price', $criteria->maxPrice) }}" placeholder="Rp 100.000.000" @error('max_price') aria-invalid="true" @enderror>
        </div>

        <div class="form-group">
          <label for="sort">Urutkan</label>
          <select id="sort" name="sort">
            @foreach ($sorts as $sort)
              <option value="{{ $sort->value }}" @selected($selectedSort === $sort->value)>{{ $sort->label() }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="search-form__actions">
        <button type="submit" class="btn btn-primary"><x-icon name="search" size="sm" /> Terapkan</button>
        <a href="{{ route('search.index') }}" class="btn btn-secondary">Reset filter</a>
      </div>
    </form>

    <nav class="filter-tabs" aria-label="Jenis pencarian">
      @foreach ($types as $type)
        @php $isActive = $criteria->type === $type; @endphp
        <a href="{{ request()->fullUrlWithQuery(['type' => $type->value, 'page' => null]) }}" @class(['filter-tab', 'is-active' => $isActive]) @if ($isActive) aria-current="page" @endif>{{ $type->label() }}</a>
      @endforeach
    </nav>

    @if ($results->isEmpty() && $results->total() > 0)
      <x-empty-state title="Halaman ini kosong.">
        <a href="{{ request()->fullUrlWithQuery(['page' => 1]) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($results->isEmpty())
      <x-empty-state title="Tidak ada hasil yang cocok." icon="search">
        Coba longgarkan filter: hapus batas harga, pilih lokasi lain, atau gunakan kata kunci yang lebih umum.
      </x-empty-state>
    @else
      <p class="text-muted" aria-live="polite">{{ $results->total() }} {{ $criteria->type === SearchType::Architects ? 'arsitek' : 'desain' }} ditemukan</p>

      <div class="public-grid">
        @foreach ($results as $result)
          @if ($criteria->type === SearchType::Architects)
            <x-architect::architect-card :profile="$result" />
          @else
            <x-catalog::design-card :design="$result" />
          @endif
        @endforeach
      </div>

      <x-pagination :paginator="$results" />
    @endif
  </div>
@endsection
