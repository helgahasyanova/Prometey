{{--
  Blog post card, shared by the homepage insights section and the /blog/ archive.

  It was extracted from `sections/insights.blade.php` so the archive does not
  grow a second copy of the same markup. The data shape is produced by
  App::postCardPayload() in both places.
--}}
@props([
  'image' => null,
  'url' => '#',
  'title' => '',
  'date' => null,
  'category' => null,
  'excerpt' => null,
  'linkText' => __('Читать далее', 'sage'),
])

<article class="group flex flex-col">
  <a href="{{ $url }}" class="block overflow-hidden rounded-[20px]" tabindex="-1" aria-hidden="true">
    <x-img src="{{ $image }}"
         alt=""
         class="aspect-[407/354] w-full object-cover transition-transform duration-500 group-hover:scale-105"
         width="407"
         height="354"
         loading="lazy"
           sizes="third" />
  </a>

  <div class="mt-5 flex flex-wrap items-center gap-2 text-sm leading-[1.5]">
    @if ($date)
      <time datetime="{{ $date }}" class="text-brand-text/80">{{ $date }}</time>
    @endif
    @if ($category)
      <span class="text-brand-text/40" aria-hidden="true">•</span>
      <span class="font-semibold text-accent-ink">{{ $category }}</span>
    @endif
  </div>

  <h3 class="mt-2 text-xl font-semibold leading-[1.4] text-brand-heading">
    <a href="{{ $url }}" class="transition-colors duration-300 group-hover:text-accent-ink">
      {{ $title }}
    </a>
  </h3>

  @if ($excerpt)
    <p class="m-0 mt-3 line-clamp-2 text-base leading-[1.6] text-brand-text">{{ $excerpt }}</p>
  @endif

  <a href="{{ $url }}"
     class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-accent-ink transition-colors duration-300 hover:text-primary">
    {{ $linkText }}
    <x-icon name="arrow-up-right" class="h-4 w-4" />
  </a>
</article>
