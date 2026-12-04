@extends('shared::layouts.admin')

@section('title', 'Moderasi Ulasan')
@section('page_title', 'Moderasi Ulasan')
@section('page_subtitle', 'Ulasan yang melanggar aturan bisa disembunyikan dari publik')

@php
  use App\Modules\Engagement\Enums\ReviewStatus;
  use App\Modules\Engagement\Http\Requests\AdminReviewIndexRequest;

  $tabs = [
      ['value' => ReviewStatus::Published->value, 'label' => 'Tampil', 'count' => $counts['published']],
      ['value' => ReviewStatus::Hidden->value, 'label' => 'Disembunyikan', 'count' => $counts['hidden']],
      ['value' => AdminReviewIndexRequest::ALL_STATUSES, 'label' => 'Semua', 'count' => $counts['all']],
  ];

  $emptyMessage = match ($currentStatus) {
      ReviewStatus::Published->value => 'Belum ada ulasan yang tampil.',
      ReviewStatus::Hidden->value => 'Tidak ada ulasan yang disembunyikan.',
      default => 'Belum ada ulasan.',
  };
  $hasFilter = request('search') || request('rating');
  $maxLength = config('teman_arsitek.engagement.review_max_length');
@endphp

@section('content')
  @error('status')
    <x-alert type="danger"><x-icon name="info" /><span>{{ $message }}</span></x-alert>
  @enderror

  <div class="toolbar">
    <x-search-box placeholder="Cari isi ulasan, nama klien, atau arsitek…" :keep="['status', 'rating']" />
    <form method="GET" action="{{ route('engagement.admin.reviews.index') }}" class="toolbar__filter">
      @if (filled(request('search')))
        <input type="hidden" name="search" value="{{ request('search') }}">
      @endif
      <input type="hidden" name="status" value="{{ $currentStatus }}">
      <label for="rating-filter" class="sr-only">Saring peringkat</label>
      <select id="rating-filter" name="rating" onchange="this.form.submit()">
        <option value="">Semua peringkat</option>
        @foreach (range(5, 1) as $star)
          <option value="{{ $star }}" @selected((string) request('rating') === (string) $star)>{{ $star }} bintang</option>
        @endforeach
      </select>
      <noscript><button type="submit" class="btn btn-secondary btn-sm">Terapkan</button></noscript>
    </form>
    <x-filter-tabs param="status" :current="$currentStatus" :tabs="$tabs" label="Saring status ulasan" />
  </div>

  <div class="data-table-wrap">
    @if ($items->isEmpty() && $items->total() > 0)
      <x-empty-state title="Halaman ini kosong." icon="star">
        <a href="{{ $items->url(1) }}">Kembali ke halaman 1</a>
      </x-empty-state>
    @elseif ($items->isEmpty())
      <x-empty-state :title="$hasFilter ? 'Tidak ada ulasan yang cocok dengan pencarian.' : $emptyMessage" icon="star">
        @if ($hasFilter)
          Coba kata kunci lain atau pilih tab Semua.
        @endif
      </x-empty-state>
    @else
      <table class="data-table">
        <caption class="sr-only">Daftar ulasan</caption>
        <thead>
          <tr>
            <th scope="col">Ulasan</th>
            <th scope="col">Klien</th>
            <th scope="col">Arsitek</th>
            <th scope="col" class="cell-hide-mobile">Tanggal</th>
            <th scope="col">Status</th>
            <th scope="col"><span class="sr-only">Aksi</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $review)
            @php $isHidden = $review->status === ReviewStatus::Hidden; @endphp
            <tr>
              <td class="cell-primary" data-label="Ulasan">
                <x-engagement::stars :value="$review->rating" size="sm" />
                <p style="margin: 4px 0 0; white-space: pre-line">{{ $review->comment }}</p>
              </td>
              <td data-label="Klien">{{ $review->client->name }}</td>
              <td data-label="Arsitek">
                <a href="{{ route('admin.architects.show', $review->architect_id) }}">{{ $review->architectProfile->user->name }}</a>
              </td>
              <td data-label="Tanggal" class="cell-hide-mobile text-muted">{{ $review->created_at->translatedFormat('d M Y') }}</td>
              <td data-label="Status">
                <x-status-badge :status="$review->status" />
                @if ($isHidden)
                  <p class="text-muted text-small" style="margin: 6px 0 0">
                    {{ $review->hidden_reason }}
                    @if ($review->hidden_at)
                      <br>{{ $review->hidden_at->translatedFormat('d M Y H:i') }}@if ($review->hider) oleh {{ $review->hider->name }}@endif
                    @endif
                  </p>
                @endif
              </td>
              <td class="cell-action">
                @if ($isHidden)
                  <form method="POST" action="{{ route('engagement.admin.reviews.restore', $review->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-sm">Pulihkan<span class="sr-only"> ulasan dari {{ $review->client->name }}</span></button>
                  </form>
                @else
                  <button type="button" class="btn btn-danger-outline btn-sm" data-modal-open="modal-hide-{{ $review->id }}">
                    Sembunyikan<span class="sr-only"> ulasan dari {{ $review->client->name }}</span>
                  </button>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>

  <x-pagination :paginator="$items" />

  @foreach ($items as $review)
    @if ($review->status === ReviewStatus::Published)
      @php $reopen = (string) old('review_id') === (string) $review->id; @endphp
      <x-modal :id="'modal-hide-'.$review->id" :title="'Sembunyikan ulasan dari '.$review->client->name.'?'" :open="$reopen && $errors->has('reason')">
        <form method="POST" action="{{ route('engagement.admin.reviews.hide', $review->id) }}" novalidate>
          @csrf
          <input type="hidden" name="review_id" value="{{ $review->id }}">
          <p class="text-muted" style="margin: 8px 0 18px">Ulasan tidak lagi tampil ke publik dan tidak dihitung dalam rating. Alasan ini terlihat oleh penulisnya.</p>
          <div class="form-group">
            <label for="reason-{{ $review->id }}">Alasan disembunyikan<span class="form-required" aria-hidden="true">*</span></label>
            <textarea id="reason-{{ $review->id }}" name="reason" rows="4" maxlength="{{ $maxLength }}" placeholder="mis. Mengandung kata kasar." @class(['is-invalid' => $reopen && $errors->has('reason')])>{{ $reopen ? old('reason') : '' }}</textarea>
            @if ($reopen)
              <x-form.error name="reason" />
            @endif
          </div>
          <div class="modal__actions">
            <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
            <button type="submit" class="btn btn-danger">Sembunyikan Ulasan</button>
          </div>
        </form>
      </x-modal>
    @endif
  @endforeach
@endsection
