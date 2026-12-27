@props(['visibilities', 'selected' => 'public', 'id' => 'visibility'])

<div class="mb-3">
    <label for="{{ $id }}" class="form-label">Visibility</label>
    <select id="{{ $id }}" name="visibility" @class(['form-select', 'is-invalid' => $errors->has('visibility')])>
        @foreach ($visibilities as $visibility)
            <option value="{{ $visibility->value }}" @selected(old('visibility', $selected) === $visibility->value)>
                {{ $visibility->label() }}{{ $visibility === \App\Enums\MediaVisibility::Public ? ' (shown in the gallery after approval)' : ' (only you can see it)' }}
            </option>
        @endforeach
    </select>
    @error('visibility')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
