@php($service = $serviceData())
@php($hero = $service['hero'] ?? [])
@php($heroTitle = ($hero['title'] ?? '') ?: $service['title'])
@php($breadcrumbs = [...$service['hero']['breadcrumb'], ['label' => $service['title']]])

{{--
  Главный баннер услуги. Панель с заголовком, вводным текстом и бейджем цены
  отрисовывает общий компонент `page-hero` (он же используется архивом
  /uslugi/, блогом, галереей и профилем врача) — здесь передаём только данные
  услуги. Изображение и список преимуществ (01–04) идут отдельным блоком под
  панелью и появляются только если они заведены в ACF.
--}}
<x-page-hero
  :title="$heroTitle"
  :description="$hero['lead'] ?? null"
  :breadcrumbs="$breadcrumbs">
  @if (! empty($hero['price']))
    <x-slot:meta>
      <span class="inline-flex items-center gap-2.5 rounded-full bg-white/10 px-5 py-2.5 text-base font-semibold text-white lg:text-lg">
        <x-icon name="heart-pulse" class="h-5 w-5 text-accent-light" />
        {{ $hero['price'] }}
      </span>
    </x-slot:meta>
  @endif
</x-page-hero>

@if (! empty($hero['image']) || ! empty($hero['odds']))
  {{-- Внешний `pb` здесь не нужен: расстояние до следующего блока задаёт
       общий `gap` ритма страницы (см. single-service.blade.php). --}}
  <div class="site-container">
    @if (! empty($hero['image']))
      <div class="grid grid-cols-1 gap-[30px] lg:grid-cols-2 lg:items-center lg:gap-[50px]">
        <div class="relative aspect-[16/11] overflow-hidden rounded-[20px]">
          <img src="{{ $hero['image'] }}"
               @if (! empty($hero['image_srcset']))
                 srcset="{{ $hero['image_srcset'] }}"
                 sizes="(min-width: 1024px) 50vw, 100vw"
               @endif
               fetchpriority="high"
               alt="{{ $heroTitle }}"
               class="absolute inset-0 h-full w-full object-cover"
               loading="eager">
        </div>

        @if (! empty($hero['odds']))
          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            @foreach ($hero['odds'] as $odd)
              <div class="flex gap-4 rounded-[20px] bg-primary p-5 lg:p-6">
                <span class="text-[28px] font-semibold leading-none text-accent-light">{{ $odd['number'] }}</span>
                <p class="m-0 text-base leading-[1.5] text-white/85">{{ $odd['text'] }}</p>
              </div>
            @endforeach
          </div>
        @endif
      </div>
    @elseif (! empty($hero['odds']))
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($hero['odds'] as $odd)
          <div class="flex gap-4 rounded-[20px] bg-primary p-5 lg:p-6">
            <span class="text-[28px] font-semibold leading-none text-accent-light">{{ $odd['number'] }}</span>
            <p class="m-0 text-base leading-[1.5] text-white/85">{{ $odd['text'] }}</p>
          </div>
        @endforeach
      </div>
    @endif
  </div>
@endif
