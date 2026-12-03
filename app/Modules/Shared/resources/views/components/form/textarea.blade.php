@props(['name', 'label', 'value' => null, 'hint' => null, 'required' => false, 'rows' => 5])

<div class="form-group">
  <label for="{{ $name }}">{{ $label }}@if ($required)<span class="form-required" aria-hidden="true">*</span>@endif</label>
  <textarea
    id="{{ $name }}"
    name="{{ $name }}"
    rows="{{ $rows }}"
    @if ($hint) aria-describedby="{{ $name }}-hint" @endif
    @error($name) aria-invalid="true" @enderror
    {{ $attributes->class(['is-invalid' => $errors->has($name)]) }}
  >{{ old($name, $value) }}</textarea>
  @if ($hint)
    <p id="{{ $name }}-hint" class="form-hint">{{ $hint }}</p>
  @endif
  <x-form.error :name="$name" />
</div>
