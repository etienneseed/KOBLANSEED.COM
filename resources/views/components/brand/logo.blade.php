@props(['variant' => 'header', 'link' => true, 'eager' => false])

@php
    // How wide the logo is drawn in each place, so the browser picks the smallest sufficient file.
    $sizes = [
        'header' => '(max-width: 575.98px) 72px, 96px',
        'topbar' => '66px',
        'sidebar' => '200px',
        'auth' => '260px',
        'hero' => '(max-width: 575.98px) 80vw, 420px',
        'footer' => '90px',
    ][$variant] ?? '200px';
@endphp

<{{ $link ? 'a' : 'span' }} @if ($link) href="{{ route('home') }}" @endif
    {{ $attributes->class(['brand-logo-link', "brand-logo-{$variant}"]) }}>
    <picture>
        <source type="image/webp" sizes="{{ $sizes }}"
                srcset="{{ asset('images/branding/koblanseed-logo-240.webp') }} 240w, {{ asset('images/branding/koblanseed-logo-480.webp') }} 480w, {{ asset('images/branding/koblanseed-logo-960.webp') }} 960w">
        <img src="{{ asset('images/branding/koblanseed-logo-480.png') }}" width="1536" height="1024"
             alt="Koblanseed.com – Real Estate and Property Platform" class="brand-logo"
             decoding="async" @unless ($eager) loading="lazy" @endunless>
    </picture>
</{{ $link ? 'a' : 'span' }}>
