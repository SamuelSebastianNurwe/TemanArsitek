<section class="card" aria-labelledby="reviews-title">
  <h2 id="reviews-title" class="section-title" style="margin-bottom: 14px">Ulasan dan Peringkat</h2>

  @if ($summary->count === 0)
    <x-empty-state title="Belum ada ulasan untuk arsitek ini." icon="star" />
  @else
    <x-engagement::rating-summary :summary="$summary" />
    <x-engagement::review-list :reviews="$reviews" />
    @if ($summary->count > $reviews->count())
      <p><a href="{{ route('engagement.reviews.index', $profile->id) }}">Lihat semua ulasan</a></p>
    @endif
  @endif

  @if ($canWrite)
    <p style="margin-top: 16px">
      <a href="{{ route('engagement.reviews.edit', $profile->id) }}" class="btn btn-secondary">{{ $ownReview ? 'Ubah ulasan Anda' : 'Tulis ulasan' }}</a>
    </p>
  @endif
</section>
