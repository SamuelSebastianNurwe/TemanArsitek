@if ($designs->isNotEmpty())
  <section class="card" aria-labelledby="designs-title">
    <h2 id="designs-title" class="section-title" style="margin-bottom: 14px">Desain Rumah</h2>
    <div class="public-grid public-grid--wide">
      @foreach ($designs as $design)
        <x-catalog::design-card :design="$design" />
      @endforeach
    </div>
  </section>
@endif
