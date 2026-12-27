@props(['media', 'empty' => null])

@if ($media->description)
    <p {{ $attributes->class(['media-description-preview small mb-1']) }}>{{ \Illuminate\Support\Str::limit($media->description, 140) }}</p>
@elseif ($empty)
    <p {{ $attributes->class(['small text-muted fst-italic mb-1']) }}>{{ $empty }}</p>
@endif
