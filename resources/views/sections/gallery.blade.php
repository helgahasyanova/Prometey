@php($block = $gallery ?? $galleryData())@php($isInset = $inset ?? false)

{{-- Section 7: photo gallery. Swiper slider of the clinic photos; the button
     leads to /galereya/ (see page-galereya.blade.php). Both this slider and the
     full grid read $galleryData(), so photos are managed in one place.

     Per-page override: pass a `$gallery` array (услуги заводят свои фото в ACF).
     Без него секция берёт общий набор $galleryData(), поэтому главная и
     /galereya/ рендерятся ровно как раньше.

     Каждый кадр — ссылка `a` с `data-pswp-width`/`data-pswp-height` и
     полноразмерным `href`: это контракт PhotoSwipe (resources/js/gallery.js).
     Без JS ссылка просто открывает исходный файл, то есть увеличение
     деградирует, а не исчезает.

     Количество точек под слайдером — на стороне Swiper: `watchOverflow`
     (включён по умолчанию) лочит слайдер и вешает `swiper-pagination-lock`,
     когда все кадры помещаются в кадр целиком, поэтому «мёртвых» точек не
     бывает.

     `$inset` (по умолчанию `false`) — opt-in inset-панель для страницы услуги:
     та же геометрия, что у верхней панели `x-page-hero` (отступ 20px по бокам,
     `rounded-[30px]` от `sm`, на мобильном во всю ширину и `rounded-none`).
     Реализовано классами на самой секции, без вложенной обёртки: внутренний
     `py` остаётся на месте, поэтому вертикальный ритм страницы не меняется.
     Без пропа разметка байт-в-байт прежняя — главная и /galereya/ не меняются. --}}
<section id="gallery" @class([
  'bg-brand-bg',
  'py-[50px] lg:py-[100px]',
  'mx-0 overflow-hidden rounded-none sm:mx-5 sm:rounded-[30px]' => $isInset,
])>
  <div class="site-container">
    <div class="flex flex-col items-center gap-2.5 md:gap-5 lg:gap-[60px]">
      <x-section-heading :tag="$block['tag']" :title="$block['title']" />

      <div class="gallery-swiper swiper w-full">
        <div class="swiper-wrapper">
          @foreach ($block['items'] as $item)
            @php($zoomable = ! empty($item['full']) && ! empty($item['width']) && ! empty($item['height']))

            <div class="swiper-slide">
              @if ($zoomable)
                <a href="{{ $item['full'] }}"
                   class="block rounded-[20px] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent-ink"
                   data-pswp-width="{{ $item['width'] }}"
                   data-pswp-height="{{ $item['height'] }}">
                  <x-img src="{{ $item['image'] }}"
                         :srcset="$item['srcset'] ?? ''"
                         sizes="third"
                         alt="{{ $item['alt'] }}"
                         class="aspect-[4/3] w-full rounded-[20px] object-cover"
                         width="407"
                         height="305"
                         loading="lazy" />
                </a>
              @else
                <x-img src="{{ $item['image'] }}"
                       :srcset="$item['srcset'] ?? ''"
                       sizes="third"
                       alt="{{ $item['alt'] }}"
                       class="aspect-[4/3] w-full rounded-[20px] object-cover"
                       width="407"
                       height="305"
                       loading="lazy" />
              @endif
            </div>
          @endforeach
        </div>

        <div class="gallery-swiper__pagination swiper-pagination"></div>
      </div>

      <x-button href="{{ $block['button']['url'] }}">
        {{ $block['button']['text'] }}
      </x-button>
    </div>
  </div>
</section>
