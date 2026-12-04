@props(['reviews'])

<ul class="review-list">
  @foreach ($reviews as $review)
    <li class="review-list__item">
      <div class="review-list__head">
        <strong>{{ \App\Modules\Engagement\Support\ReviewerName::short($review->client->name) }}</strong>
        <x-engagement::stars :value="$review->rating" size="sm" />
        <time class="text-muted text-small" datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->locale('id')->translatedFormat('j F Y') }}</time>
      </div>
      <p class="review-list__comment">{{ $review->comment }}</p>
    </li>
  @endforeach
</ul>
