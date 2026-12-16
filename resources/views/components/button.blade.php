@props([
  'href' => '#',
  'type' => null, // set to "submit" (etc.) to render a <button> instead of a link
  'variant' => 'header', // 'header' (accent -> primary) or 'hero' (accent -> white)
  'icon' => true, // pass :icon="false" for the plain text-only variation
])

@php
  $isHero = $variant === 'hero';
  $tag = $type ? 'button' : 'a';

  $baseClasses = 'group relative inline-flex items-center gap-3.5 sm:gap-4 rounded-full font-sans font-semibold text-base leading-none overflow-hidden transition-colors duration-300 isolate';
  // With the arrow the right side is padded by the circle itself, so the padding
  // is lopsided on purpose; the plain variation needs symmetric padding instead.
  //
  // The circle is also what sets the bar height: py-2 (8px + 8px) around a 32px
  // circle gives 48px, and around the sm: 36px circle gives 52px. Without it the
  // label alone would collapse the button to 32px, so the plain variation pins
  // those same heights with min-height and lines the label up in the middle.
  $paddingClasses = $icon
    ? 'py-2 pl-6 pr-2 sm:py-2 sm:pl-7 sm:pr-2.5'
    : 'min-h-12 px-6 py-2 sm:min-h-[52px] sm:px-7 sm:py-2';

  // Resting state: brand orange with the deep-purple label (5.9:1). White on
  // #F38F00 would only be 2.4:1, so the label is the brand purple.
  $colorClasses = $isHero
    ? 'bg-accent text-primary'
    : 'bg-accent text-primary hover:text-white';

  // Hover bubble: white on the dark `bg-primary` panels (hero variant), deep
  // purple on the light page surfaces.
  $bubbleBg = $isHero
    ? 'bg-white'
    : 'bg-primary';

  $circleClasses = $isHero
    ? 'bg-primary/15 text-primary group-hover:bg-primary/10 group-hover:text-primary'
    : 'bg-primary/15 text-primary group-hover:bg-white/20 group-hover:text-white';
@endphp

<{{ $tag }}
   @if ($type) type="{{ $type }}" @else href="{{ $href }}" @endif
   x-data="{
     x: 0,
     y: 0,
     setCoords(e) {
       const rect = $el.getBoundingClientRect();
       this.x = e.clientX - rect.left;
       this.y = e.clientY - rect.top;
     }
   }"
   @mouseenter="setCoords($event)"
   @mouseleave="setCoords($event)"
   {{ $attributes->merge(['class' => "{$baseClasses} {$paddingClasses} {$colorClasses}"]) }}>

  {{-- Position-Aware Expanding Background Bubble --}}
  <span class="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2 rounded-full transition-all duration-500 ease-out z-0 w-0 h-0 group-hover:w-[320%] group-hover:h-[600px] {{ $bubbleBg }}"
        :style="`left: ${x}px; top: ${y}px;`"
        aria-hidden="true"></span>

  {{-- Button Label --}}
  <span class="relative z-10 transition-colors duration-300">
    {{ $slot }}
  </span>

  {{-- Arrow Icon in Circular Container (Static, no motion on hover) --}}
  @if ($icon)
    <span class="relative z-10 flex items-center justify-center flex-shrink-0 w-8 h-8 sm:w-9 sm:h-9 rounded-full transition-colors duration-300 {{ $circleClasses }}">
      <x-icon name="arrow-right" class="w-4 h-4" aria-hidden="true" />
    </span>
  @endif
</{{ $tag }}>
