{{--
  Certificate strip for a doctor profile («Дипломы и сертификаты»).

  Why a native scroll-snap track and not the Swiper the gallery and the
  testimonials use: this is a list of documents, not a rotating hero. Swiper's
  value there is slidesPerView/autoplay/pagination; here the same result falls
  out of `overflow-x-auto` + `snap-x`, which also gives touch/trackpad scrolling
  with no JavaScript at all.

  Enlargement is PhotoSwipe (`resources/js/certificates.js`), which is the one
  dependency this strip added. Its data contract is per-slide markup, so every
  slide is an `<a>`:

  - `href` is the full-size document — PhotoSwipe reads it as the slide source,
    and with JavaScript disabled the browser simply opens that file, so the
    enlargement degrades instead of disappearing;
  - `data-pswp-width` / `data-pswp-height` carry the intrinsic pixel size of the
    full image. Without them PhotoSwipe has no aspect ratio to open the zoomed
    view at and the layout collapses, so they are required, not decorative;
  - the nested `<img>` alt is what PhotoSwipe copies onto `itemData.alt`, which
    the caption element and the zoomed image both read.

  Accessibility:
  - the track is a focusable scroll region (`tabindex="0"`), so arrow keys page
    through the documents and no slide is unreachable even without the buttons;
  - every slide is a real link — Tab reaches it, Enter opens it, it carries a
    visible focus ring, and ctrl/cmd-click still opens the document in a new tab
    (PhotoSwipe deliberately leaves modified clicks alone);
  - `role="list"` is set explicitly because Tailwind's reset removes the list
    markers, which makes Safari/VoiceOver drop the implicit list semantics;
  - every image keeps a meaningful `alt` supplied by the caller.

  Without JavaScript the strip still scrolls by touch and keyboard, and the
  links still open the documents; only the in-page enlargement is lost.

  `tone`, `showCounter` и `slidesPerView` — добавлены, когда тот же слайдер
  понадобился блоку «Документы» (см. sections/documents.blade.php), не меняя
  вид карточки врача:
  - `tone="light"` — блок «Документы» стоит на светлом `bg-secondary`, иначе
    белые кнопки были бы на нём невидимы (у карточки врача фон тёмный, поэтому
    по умолчанию остаётся `tone="dark"` и прежний вид);
  - `showCounter` добавляет между кнопками счётчик позиции («2 / 6»), который
    включает JS: без скрипта он остаётся скрытым, чтобы не показывать неверный
    номер;
  - `slidesPerView="3"` ограничивает ленту тремя плитками на широких экранах —
    ровно та плотность, что была у прежней сетки документов `lg:grid-cols-3`
    (и у Swiper-слайдеров отзывов/галереи). Без пропа у карточки врача
    остаётся её собственный шаг (четыре плитки на xl), поэтому разметка
    прежнего вызова не меняется.
--}}
@props([
  'items' => [],
  'ariaLabel' => null,
  'tone' => 'dark',
  'showCounter' => false,
  'slidesPerView' => null,
])

@php
  $controlTone = $tone === 'light'
      ? 'border-primary/20 text-primary hover:border-accent-ink hover:text-accent-ink focus-visible:outline-accent-ink'
      : 'border-white/20 text-white hover:border-accent-light hover:text-accent-light focus-visible:outline-accent-light';
  $counterTone = $tone === 'light' ? 'text-brand-text' : 'text-white/70';

  // Доля ширины плитки — из неё же следует «заглядывание» следующей карточки
  // на всех ширинах, кроме варианта по умолчанию на xl.
  $slideWidth = ((int) $slidesPerView === 3)
      ? 'w-[82%] shrink-0 snap-start sm:w-[47%] lg:w-[31.5%]'
      : 'w-[82%] shrink-0 snap-start sm:w-[47%] lg:w-[31.5%] xl:w-[23.5%]';
@endphp

@if (! empty($items))
  <div class="certificate-slider">
    <ul class="certificate-slider__track flex snap-x snap-mandatory gap-5 overflow-x-auto pb-4
               [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden
               focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent-light"
        role="list"
        tabindex="0"
        aria-label="{{ $ariaLabel }}">
      @foreach ($items as $item)
        <li class="{{ $slideWidth }}">
          <a href="{{ $item['full'] ?? $item['image'] }}"
             class="certificate-slider__slide group block rounded-[16px] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent-light"
             data-pswp-width="{{ $item['width'] }}"
             data-pswp-height="{{ $item['height'] }}">
            <span class="block rounded-[16px] bg-white p-2 transition-transform duration-300 group-hover:-translate-y-1">
              <x-img src="{{ $item['image'] }}"
                   alt="{{ $item['alt'] }}"
                   class="aspect-[3/4] w-full rounded-[10px] object-contain"
                   width="{{ $item['width'] }}"
                   height="{{ $item['height'] }}"
                   loading="lazy"
                     sizes="third" />
            </span>
          </a>
        </li>
      @endforeach
    </ul>

    <div class="certificate-slider__controls mt-5 flex items-center justify-center gap-3">
      <button type="button"
              class="certificate-slider__prev inline-flex h-11 w-11 items-center justify-center rounded-full border transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 {{ $controlTone }}"
              aria-label="{{ __('Предыдущий сертификат', 'sage') }}">
        <x-icon name="chevron-down" class="h-5 w-5 rotate-90" aria-hidden="true" />
      </button>

      @if ($showCounter)
        {{-- aria-hidden: счётчик дублирует то, что и так доступно перебором
             слайдов и клавишей Tab, и не должен перебивать их озвучку. --}}
        <span class="certificate-slider__counter inline-block min-w-12 text-center text-sm font-medium {{ $counterTone }}"
              hidden
              aria-hidden="true">1 / {{ count($items) }}</span>
      @endif

      <button type="button"
              class="certificate-slider__next inline-flex h-11 w-11 items-center justify-center rounded-full border transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 {{ $controlTone }}"
              aria-label="{{ __('Следующий сертификат', 'sage') }}">
        <x-icon name="chevron-down" class="h-5 w-5 -rotate-90" aria-hidden="true" />
      </button>
    </div>
  </div>
@endif
