@props(['summary'])

<div class="rating-summary">
  <div class="rating-summary__total">
    <x-engagement::stars :value="$summary->average" />
    <p><strong>{{ $summary->averageLabel() }} dari 5</strong> · {{ $summary->count }} ulasan</p>
  </div>
  <ul class="rating-bars">
    @foreach ($summary->distribution as $rating => $count)
      <li class="rating-bars__row" aria-label="{{ $rating }} bintang: {{ $count }} ulasan">
        <span class="rating-bars__label" aria-hidden="true">{{ $rating }} ★</span>
        <span class="rating-bars__track" aria-hidden="true"><span class="rating-bars__fill" style="width: {{ $summary->share($rating) }}%"></span></span>
        <span class="rating-bars__count" aria-hidden="true">{{ $count }}</span>
      </li>
    @endforeach
  </ul>
</div>
