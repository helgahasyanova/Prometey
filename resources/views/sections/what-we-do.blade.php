@php($block = $whatWeDoData())

{{-- Section 11: staggered counter columns, mirroring the reference "WHAT WE DO". --}}
<section id="what-we-do" class="py-[50px] lg:py-[100px]">
  <div class="site-container">
    <div class="flex flex-col items-center gap-2.5 md:gap-5 lg:gap-[60px]">
      <x-section-heading :tag="$block['tag']" :title="$block['title']" />

      <div class="grid w-full grid-cols-1 gap-[30px] md:grid-cols-2 xl:grid-cols-3">
        @foreach ($block['items'] as $item)
          <div class="flex flex-col gap-[30px]">

            {{-- Чередование колонок: 1-я и 3-я начинаются с фото, 2-я — с текста.
                 `image_first` считает композер: позиция пункта + чекбокс
                 «Фото первым» из админки (см. whatWeDoData()). --}}
            <div @class(['relative aspect-[407/380] overflow-hidden rounded-[20px]', 'md:order-2' => ! $item['image_first']])>
              <x-img src="{{ $item['image'] }}"
                   alt="{{ $item['image_alt'] ?? $item['title'] }}"
                   class="absolute inset-0 h-full w-full object-cover"
                   width="407"
                   height="380"
                   loading="lazy"
                     sizes="third" />
            </div>

            <div @class(['flex grow flex-col gap-5 rounded-[20px] bg-secondary p-8 lg:p-10', 'md:order-1' => ! $item['image_first']])>
              <div>
                <div class="text-[30px] font-semibold leading-[1.1] text-brand-heading md:text-[36px] lg:text-[40px]"
                     data-counter
                     data-counter-to="{{ $item['number'] }}"
                     data-counter-suffix="{{ $item['suffix'] }}"
                     data-counter-separator="{{ $item['separator'] }}">{{ number_format($item['number'], 0, '.', $item['separator']) }}{{ $item['suffix'] }}</div>

                <p class="m-0 text-xl font-semibold leading-[1.3] text-brand-heading">{{ $item['title'] }}</p>
              </div>

              <p class="m-0 grow text-base leading-[1.6] text-brand-text">{{ $item['description'] }}</p>

              <div>
                {{-- Plain variation: the reference renders this CTA as text only, without the arrow circle --}}
                <x-button :href="$block['button_url']" :icon="false" class="w-full justify-center" data-micromodal-trigger="appointment-modal">
                  {{ $block['button_text'] }}
                </x-button>
              </div>
            </div>

          </div>
        @endforeach
      </div>
    </div>
  </div>
</section>
