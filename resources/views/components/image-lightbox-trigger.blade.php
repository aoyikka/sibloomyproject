@props(['src', 'alt'])

<button type="button"
    x-on:click="$dispatch('open-image-lightbox', { src: @js($src), alt: @js($alt) })"
    aria-label="View {{ $alt }}"
    {{ $attributes }}>
    {{ $slot }}
</button>
