<section class="card" aria-labelledby="services-title">
  <h2 id="services-title" class="section-title" style="margin-bottom: 14px">Layanan dan Harga</h2>
  @if ($profile->activeServices->isEmpty())
    <x-empty-state title="Arsitek ini belum menambahkan layanan." icon="image" />
  @else
    <ul class="service-list">
      @foreach ($profile->activeServices as $package)
        <li class="service-list__item">
          <div class="service-list__head">
            <h3 class="service-list__name">{{ $package->name }}</h3>
            <span class="badge badge--neutral">{{ $package->type->label() }}</span>
          </div>
          <p class="service-list__price">{{ $package->priceLabel() }}</p>
          @if ($package->description)
            <p class="text-muted">{{ $package->description }}</p>
          @endif
        </li>
      @endforeach
    </ul>
    <p class="text-muted text-small">Harga paket proyek adalah acuan. Nilai akhir disepakati lewat penawaran arsitek.</p>
  @endif
</section>
