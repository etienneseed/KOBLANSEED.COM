@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null])

@php($id = $attributes->get('id', $name))

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" value="{{ old($name, $value) }}"
           {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $errors->has($name)]) }}
           @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @error($name)
        <div class="invalid-feedback" id="{{ $id }}-error">{{ $message }}</div>
    @enderror
    @if ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
</div>
