@props(['name', 'label', 'value' => null])

@php($id = $attributes->get('id', $name))

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="4"
              {{ $attributes->except('id')->merge([
                  'placeholder' => 'Write a description about this photo or video...',
                  'maxlength' => config('media.description_max_length'),
              ])->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
