@foreach (['status' => 'success', 'success' => 'success', 'error' => 'danger'] as $key => $variant)
    @if (session($key))
        <x-alert :variant="$variant">{{ session($key) }}</x-alert>
    @endif
@endforeach

@if ($errors->any())
    <x-alert variant="danger">Please correct the errors below and try again.</x-alert>
@endif
