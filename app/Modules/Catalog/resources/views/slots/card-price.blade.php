@if ($profile->activeServices->isNotEmpty())
  <p class="public-card__price">Mulai dari {{ \App\Modules\Catalog\Support\Rupiah::format($profile->activeServices->min('price_min')) }}</p>
@endif
