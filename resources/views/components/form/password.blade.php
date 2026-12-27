@props(['name', 'label', 'help' => null])

@php($id = $attributes->get('id', $name))

<div class="mb-3">
    <div class="d-flex justify-content-between align-items-baseline">
        <label for="{{ $id }}" class="form-label">{{ $label }}</label>
        {{ $labelAction ?? '' }}
    </div>
    <div class="input-group has-validation">
        <input type="password" id="{{ $id }}" name="{{ $name }}"
               {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $errors->has($name)]) }}
               @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        <button type="button" class="btn btn-password-toggle" data-password-toggle="{{ $id }}"
                aria-controls="{{ $id }}" aria-label="Show password" aria-pressed="false">
            <i class="bi bi-eye" aria-hidden="true"></i>
        </button>
        @error($name)
            <div class="invalid-feedback" id="{{ $id }}-error">{{ $message }}</div>
        @enderror
    </div>
    @if ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
</div>
