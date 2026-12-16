@php($block = $testimonials ?? $testimonialsData())@php($isInset = $inset ?? false)

{{-- Section 10: testimonials slider. Swiper, 1 / 2 / 3 slides per view.

     Per-page override: `$testimonials` из ACF услуги. Отзыв без аватара
     (исходная страница фото пациентов не публикует) рисует инициал вместо
     картинки, а дата показывается только если она есть. Без override работает
     общий $testimonialsData(), как на главной.

     `$inset` (по умолчанию `false`) — opt-in inset-панель для страницы услуги:
     та же геометрия, что у верхней панели `x-page-hero` (отступ 20px по бокам,
     `rounded-[30px]` от `sm`, на мобильном во всю ширину и `rounded-none`).
     Панель остаётся `bg-primary`, поэтому карточки `bg-white/10` и весь
     on-dark контраст сохраняются. Классы ложатся на саму секцию, без вложенной
     обёртки: внутренний `py` на месте, вертикальный ритм страницы не меняется.
     Без пропа разметка байт-в-байт прежняя — главная не меняется. --}}
<section id="testimonials" @class([
  'bg-primary',
  'py-[50px] lg:py-[100px]',
  'mx-0 overflow-hidden rounded-none sm:mx-5 sm:rounded-[30px]' => $isInset,
])>
  <div class="site-container">
    <div class="flex flex-col items-center gap-2.5 md:gap-5 lg:gap-[60px]">
      <x-section-heading :tag="$block['tag']" :title="$block['title']" tone="light" />

      <div class="testimonials-swiper swiper w-full">
        <div class="swiper-wrapper">
          @foreach ($block['items'] as $item)
            <div class="swiper-slide">
              <figure class="flex h-full flex-col rounded-[20px] bg-white/10 p-[30px]">
                <div class="flex items-center gap-1 text-white" role="img" aria-label="{{ __('Оценка 5 из 5', 'sage') }}">
                  @for ($star = 0; $star < 5; $star++)
                    <x-icon name="star" class="h-5 w-5" />
                  @endfor
                </div>

                <blockquote class="m-0 mt-6 grow text-base leading-[1.6] text-white">
                  {{ $item['quote'] ?? '' }}
                </blockquote>

                <figcaption class="mt-6 flex items-center gap-4">
                  @if (! empty($item['avatar']))
                    <x-img src="{{ $item['avatar'] }}"
                         alt=""
                         class="h-[60px] w-[60px] rounded-[10px] object-cover"
                         width="60"
                         height="60"
                         loading="lazy"
                           sizes="avatar" />
                  @else
                    {{-- Отзыв без фото: инициал, а не чужой портрет. --}}
                    <span class="flex h-[60px] w-[60px] shrink-0 items-center justify-center rounded-[10px] bg-white/10 text-xl font-semibold text-white" aria-hidden="true">
                      {{ \Illuminate\Support\Str::substr($item['author'] ?? '', 0, 1) }}
                    </span>
                  @endif
                  <span class="flex flex-col">
                    <span class="text-xl font-semibold text-white">{{ $item['author'] ?? '' }}</span>
                    @if (! empty($item['date']))
                      <span class="text-sm leading-[1.4] text-white/70">{{ $item['date'] }}</span>
                    @endif
                  </span>
                </figcaption>
              </figure>
            </div>
          @endforeach
        </div>

        <div class="testimonials-swiper__pagination swiper-pagination"></div>
      </div>
    </div>
  </div>
</section>
