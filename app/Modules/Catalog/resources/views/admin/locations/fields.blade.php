@php
  use App\Modules\Catalog\Enums\LocationType;

  $selectedType = old('type', $location?->type?->value);
@endphp

<div class="form-grid">
  <x-form.input name="name" label="Nama kota/kabupaten" :value="$location?->name" required maxlength="100" placeholder="mis. Bandung (tanpa kata Kota/Kabupaten)" />
  <x-form.input name="province" label="Provinsi" :value="$location?->province" required maxlength="80" placeholder="Jawa Barat" />
  <fieldset class="fieldset-reset form-grid__full">
    <legend class="form-label">Jenis<span class="form-required" aria-hidden="true">*</span></legend>
    @foreach (LocationType::cases() as $type)
      <label class="radio-row">
        <input type="radio" name="type" value="{{ $type->value }}" @checked($selectedType === $type->value)>
        {{ $type->label() }}
      </label>
    @endforeach
    <x-form.error name="type" />
  </fieldset>
</div>
