@props([
  'tag' => null,
  'title' => null,
  'align' => 'center', // 'center' or 'left'
  'tone' => 'dark', // 'dark' on light sections, 'light' on the dark ones
])

@php($isCentered = $align === 'center')

<div {{ $attributes->class([
  'flex flex-col gap-2.5',
  'items-center text-center' => $isCentered,
]) }}>
  @if ($tag)
    <div class="inline-flex items-center gap-2">
      <span class="h-2 w-2 shrink-0 rounded-full bg-accent"></span>
      <span @class([
        'text-sm font-semibold uppercase leading-[1.3] tracking-[0.1em]',
        'text-accent-ink' => $tone === 'dark',
        'text-white' => $tone === 'light',
      ])>{{ $tag }}</span>
    </div>
  @endif

  @if ($title)
    <h2 @class([
      'text-[26px] font-semibold leading-[1.2] md:text-[36px] lg:text-[46px]',
      'max-w-[635px]' => $isCentered,
      'text-brand-heading' => $tone === 'dark',
      'text-white' => $tone === 'light',
    ])>{!! $title !!}</h2>
  @endif
</div>
