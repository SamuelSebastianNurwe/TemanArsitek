@props(['name', 'label', 'type' => 'text'])

<div class="form-group">
  <label for="{{ $name }}">{{ $label }}</label>
  <input
    id="{{ $name }}"
    name="{{ $name }}"
    type="{{ $type }}"
    @if ($type !== 'password') value="{{ old($name) }}" @endif
    {{ $attributes->class(['is-invalid' => $errors->has($name)]) }}
  />
  <x-form.error :name="$name" />
</div>
