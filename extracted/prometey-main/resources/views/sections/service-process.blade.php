@php($service = $serviceData())
@php($block = $service['process'] ?? [])

{{-- «Как проходит лечение». Аудитория: обе — срочный случай хочет знать, что сделает
     врач; вдумчивый выбор — сколько это займёт и как совместить с работой.
     Данные: $service['process'] (per-service, бывший `priority`). Пусто -> блок скрыт. --}}
@if (! blank($block))
  {{-- Свой `.site-container`: блок самодостаточен, а вертикальный ритм
       приходит от `gap` страницы (single-service.blade.php). --}}
  <section class="site-container flex flex-col gap-8">
    <div class="flex flex-col gap-5">
      <x-section-heading :tag="$block['tag'] ?? null" :title="$block['title'] ?? null" align="left" />

      @if (! empty($block['text']))
        <p class="m-0 text-base leading-[1.7] text-brand-text lg:text-lg">{{ $block['text'] }}</p>
      @endif

      @if (! empty($block['duration']))
        <p class="m-0 inline-flex items-start gap-3 text-base leading-[1.6] text-brand-text">
          <x-icon name="clock" class="mt-0.5 h-5 w-5 shrink-0 text-accent-light" />
          <span>{{ $block['duration'] }}</span>
        </p>
      @endif
    </div>

    <div class="grid grid-cols-1 gap-[30px] md:grid-cols-3">
      @foreach ($block['items'] ?? [] as $item)
        <div class="flex flex-col rounded-[20px] bg-primary p-6 lg:p-8">
          @if (! empty($item['number']))
            <span class="text-[40px] font-semibold leading-none text-accent-light">{{ $item['number'] }}</span>
          @endif

          <h3 class="mt-5 text-xl font-semibold leading-[1.3] text-white">{{ $item['title'] ?? '' }}</h3>

          <p class="mt-3 text-base leading-[1.6] text-white/80">{{ $item['description'] ?? '' }}</p>
        </div>
      @endforeach
    </div>

    @if (! empty($block['price_note']))
      <p class="m-0 text-base leading-[1.6] text-brand-text">{{ $block['price_note'] }}</p>
    @endif
  </section>
@endif
