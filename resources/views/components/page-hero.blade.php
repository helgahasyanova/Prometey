@props([
  'title' => null,
  'description' => null, // необязательный вводный абзац под заголовком
  'breadcrumbs' => [], // list of ['label' => string, 'url' => string|null]
])

{{--
  Shared page hero: the title in a rounded `bg-primary` panel with a plain
  breadcrumb. Used by the service detail page and the /uslugi/ archive.

  The outer band is `bg-secondary` — the same colour as the unscrolled header —
  so the header dissolves into the surrounding area instead of drawing a line
  under itself, and the title panel carries the contrast as `bg-primary`. On the
  service detail page the whole body is already `bg-secondary`, so the hero
  merges seamlessly.

  A breadcrumb item with a `url` renders as a link followed by a `/` separator;
  an item without one is the current page and renders as plain text carrying
  `aria-current="page"` (no trailing separator).
--}}
<section class="bg-secondary px-0 pt-0 pb-5 sm:px-5 sm:pb-8 lg:pb-12">
  <div class="w-full overflow-hidden rounded-none bg-primary sm:rounded-[30px]">
    <div class="site-container py-[48px] text-center lg:py-[80px]">
      {{-- Optional `meta` slot: short facts about the page that belong above the
           title (the doctor profile puts its experience badge, specialisation
           tags and the appointment action here). Pages that pass nothing render
           exactly as before. --}}
      @isset($meta)
        <div class="mb-6 flex flex-wrap items-center justify-center gap-x-4 gap-y-3">{{ $meta }}</div>
      @endisset

      <h1 class="text-[30px] font-semibold leading-[1.15] text-white md:text-[40px] lg:text-[52px]">
        {{ $title }}
      </h1>

      {{-- Optional lead paragraph (the service page passes the source hero text
           here). Pages that pass nothing render exactly as before. --}}
      @if (! empty($description))
        <p class="mx-auto mt-5 max-w-[880px] text-base leading-[1.7] text-white/80 lg:text-lg">
          {{ $description }}
        </p>
      @endif

      <nav class="mt-4 flex flex-wrap items-center justify-center gap-2 text-sm leading-[1.4] text-white/70"
           aria-label="{{ __('Хлебные крошки', 'sage') }}">
        @foreach ($breadcrumbs as $crumb)
          @if (! empty($crumb['url']))
            <a href="{{ $crumb['url'] }}" class="transition-colors hover:text-accent-light">{{ $crumb['label'] }}</a>
            <span aria-hidden="true">/</span>
          @else
            <span class="text-white" aria-current="page">{{ $crumb['label'] }}</span>
          @endif
        @endforeach
      </nav>

      {{--
        Микроразметка хлебных крошек: schema.org BreadcrumbList в JSON-LD —
        тот же формат, что и навигация в шапке. Обязательные для Google и
        Яндекса поля: `position` (нумерация строго с 1) и `name`; `item`
        (абсолютный URL) есть у всех звеньев, кроме текущей страницы, — для
        неё Google подставляет URL самой страницы. Разметка выводится только
        при двух и более звеньях: более короткая цепочка рич-результат не даёт.
      --}}
      @php
        $breadcrumbItems = [];

        foreach ($breadcrumbs as $index => $crumb) {
            $item = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => (string) ($crumb['label'] ?? ''),
            ];

            if (! empty($crumb['url'])) {
                $item['item'] = $crumb['url'];
            }

            $breadcrumbItems[] = $item;
        }

        // Схему собираем целиком в @php-блоке: ключ `@context` внутри
        // `{{ }}` Blade принял бы за директиву Acorn `@context`.
        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $breadcrumbItems,
        ];
      @endphp

      @if (count($breadcrumbItems) >= 2)
        <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
      @endif
    </div>
  </div>
</section>
