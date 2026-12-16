@php($block = $pricesData())

@if (! empty($block['items']))

{{-- «Цены на услуги». Прозрачный прайс по основным процедурам: строка-услуга слева,
     цена справа, разделители-хайрлайны на тёмной панели (тот же паттерн, что и
     service-pricing). Данные: pricesData(). --}}
<section id="prices" class="bg-secondary py-[50px] lg:py-[100px]">
  <div class="site-container">
    <div class="flex flex-col gap-5 lg:gap-[30px]">

      <div class="flex flex-col gap-5">
        <x-section-heading :tag="$block['tag']" :title="$block['title']" align="left" />

        @if (! empty($block['text']))
          <p class="m-0 max-w-[760px] text-base leading-[1.7] text-brand-text lg:text-lg">{{ $block['text'] }}</p>
        @endif
      </div>

      <ul class="flex flex-col divide-y divide-white/10 rounded-[20px] bg-primary px-6 py-2 lg:px-10">
        @foreach ($block['items'] as $item)
          <li class="flex flex-col gap-1 py-5 sm:flex-row sm:items-baseline sm:justify-between sm:gap-6">
            <span class="text-base leading-[1.6] text-white/80">{{ $item['label'] }}</span>
            <span class="shrink-0 text-lg font-semibold leading-[1.3] text-white">{{ $item['value'] }}</span>
          </li>
        @endforeach
      </ul>

      <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
        <p class="m-0 max-w-[680px] text-base leading-[1.6] text-brand-text">{{ $block['note'] }}</p>

        <div class="shrink-0">
          <x-button href="{{ $block['cta']['url'] }}" data-micromodal-trigger="appointment-modal">
            {{ $block['cta']['text'] }}
          </x-button>
        </div>
      </div>

    </div>
  </div>
</section>
@endif
