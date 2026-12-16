@php($service = $serviceData())
@php($block = $service['offers'] ?? [])

{{-- «Услуги клиники» — сетка карточек из ACF-повторителя (бывший layout
     `services_manual` исходной страницы). Карточка повторяет логику
     sections/services-grid.blade.php, но добавляет цену и изображение, как в
     источнике. Ссылка «Смотреть все услуги» ведёт на архив /uslugi/.
     Пусто (-&gt; нет ни одной карточки) -> блок скрыт. --}}
@if (! blank($block) && ! empty($block['items']))
  {{-- Свой `.site-container`: блок самодостаточен, а вертикальный ритм
       приходит от `gap` страницы (single-service.blade.php). --}}
  <section class="site-container flex flex-col gap-8">
    <div class="flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
      <x-section-heading :tag="$block['tag'] ?? null"
                         :title="$block['title'] ?? null"
                         align="left"
                         class="lg:max-w-[666px]" />

      @if (! empty($block['button']['text']) && ! empty($block['button']['url']))
        <x-button :href="$block['button']['url']" class="shrink-0">
          {{ $block['button']['text'] }}
        </x-button>
      @endif
    </div>

    @if (! empty($block['description']))
      <p class="m-0 max-w-[820px] text-base leading-[1.7] text-brand-text lg:text-lg">
        {{ $block['description'] }}
      </p>
    @endif

    <div class="grid grid-cols-1 gap-[30px] md:grid-cols-2 lg:grid-cols-3">
      @foreach ($block['items'] as $item)
        <a href="{{ $item['url'] }}"
           class="group flex flex-col overflow-hidden rounded-[20px] bg-primary transition-colors duration-300 hover:bg-primary-dark">
          @if (! empty($item['image']))
            {{-- Фото переходит в тело карточки плавно: снизу лежит градиент
                 того же цвета, что и `bg-primary` (а на hover — `primary-dark`,
                 иначе на наведении появлялся бы шов по верхней границе тела).
                 Гасится он до нулевой альфы того же цвета, а не до чёрного
                 «transparent», поэтому по краю нет серой примеси. --}}
            <span class="relative block aspect-[16/10] overflow-hidden">
              <x-img src="{{ $item['image'] }}"
                   alt="{{ $item['title'] }}"
                   class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                   loading="lazy"
                     sizes="third" />
              <span class="pointer-events-none absolute inset-x-0 bottom-0 h-[45%] bg-linear-to-t from-primary to-primary/0 group-hover:from-primary-dark group-hover:to-primary-dark/0"
                    aria-hidden="true"></span>
            </span>
          @endif

          <span class="flex flex-1 flex-col p-6 lg:p-8">
            <span class="text-xl font-semibold leading-snug text-white lg:text-[22px]">
              {{ $item['title'] }}
            </span>

            @if (! empty($item['price']))
              <span class="mt-3 text-base font-semibold text-accent-light">{{ $item['price'] }}</span>
            @endif

            <span class="mt-5 inline-flex items-center gap-2 border-t border-white/10 pt-4 text-base font-semibold text-accent-light transition-colors duration-300 group-hover:text-white">
              <span>{{ __('Подробнее', 'sage') }}</span>
              <x-icon name="arrow-right" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true" />
            </span>
          </span>
        </a>
      @endforeach
    </div>
  </section>
@endif
