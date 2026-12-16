@props([
    'src' => '',
    'alt' => '',
    'sizes' => 'full',
    'srcset' => '',
])

@php
    $presets = [
        'full' => '100vw',
        'half' => '(min-width: 1024px) 50vw, 100vw',
        'third' => '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw',
        'quarter' => '(min-width: 1024px) 25vw, (min-width: 640px) 50vw, 100vw',
        'avatar' => '56px',
        'logo' => '128px',
        'article' => '(min-width: 920px) 880px, 100vw',
    ];

    $srcsetAttr = $srcset !== '' ? $srcset : \App\Assets::srcsetFor((string) $src);
    $sizesAttr = $presets[$sizes] ?? $presets['full'];
    $classes = (string) $attributes->get('class', '');
@endphp

@if (trim((string) $src) === '')
  <span class="flex shrink-0 items-center justify-center bg-gray-200 text-gray-400 {{ $classes }}"
        aria-hidden="true">
    <x-icon name="image-off" class="h-1/3 w-1/3 max-h-10 max-w-10" />
  </span>
@else
  <img src="{{ $src }}"
       @if ($srcsetAttr)
         srcset="{{ $srcsetAttr }}"
         sizes="{{ $sizesAttr }}"
       @endif
       alt="{{ $alt }}"
       @if (($attributes->get('loading') ?? '') === 'lazy')
         decoding="async"
       @endif
       {{ $attributes->except(['srcset', 'sizes']) }}>
@endif
