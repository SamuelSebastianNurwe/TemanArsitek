@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false])

<div class="form-group">
  <label for="{{ $name }}">{{ $label }}@if ($required)<span class="form-required" aria-hidden="true">*</span>@endif</label>
  <input
    id="{{ $name }}"
    name="{{ $name }}"
    type="{{ $type }}"
    @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
    @if ($hint) aria-describedby="{{ $name }}-hint" @endif
    @error($name) aria-invalid="true" @enderror
    {{ $attributes->class(['is-invalid' => $errors->has($name)]) }}
  />
  @if ($hint)
    <p id="{{ $name }}-hint" class="form-hint">{{ $hint }}</p>
  @endif
  <x-form.error :name="$name" />
</div>
