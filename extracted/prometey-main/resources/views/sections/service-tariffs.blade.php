@php($service = $serviceData())
@php($block = $service['tariffs'] ?? [])

@if (! blank($block) && ! empty($block['items']))
  {{-- Свой `.site-container`: блок самодостаточен, а вертикальный ритм
       приходит от `gap` страницы (single-service.blade.php). --}}
  <section class="site-container flex flex-col gap-8">
    <x-section-heading :tag="$block['tag'] ?? null"
                       :title="$block['title'] ?? null"
                       align="left"
                       class="lg:max-w-[820px]" />

    @if (! empty($block['description']))
      <p class="m-0 max-w-[820px] text-base leading-[1.7] text-brand-text lg:text-lg">
        {{ $block['description'] }}
      </p>
    @endif

    <div class="grid grid-cols-1 gap-[30px] md:grid-cols-2 xl:grid-cols-3">
      @foreach ($block['items'] as $item)
        <div class="flex h-full flex-col rounded-[20px] bg-primary p-6 lg:p-8">
          <h3 class="m-0 text-xl font-semibold leading-snug text-white lg:text-[22px]">
            @if (! empty($item['title_url']))
              <a href="{{ $item['title_url'] }}"
                 class="transition-colors duration-300 hover:text-accent-light">{{ $item['title'] }}</a>
            @else
              {{ $item['title'] }}
            @endif
          </h3>

          @if (! empty($item['price']))
            <p class="mt-3 mb-0 text-2xl font-semibold leading-none text-accent-light">
              {{ $item['price'] }}
            </p>
          @endif

          @if (! empty($item['subtitle']))
            <p class="mt-3 mb-0 text-sm leading-[1.5] text-white/70">{{ $item['subtitle'] }}</p>
          @endif

          @if (! empty($item['features']))
            <ul class="mt-6 mb-0 flex list-none flex-col gap-3 p-0">
              @foreach ($item['features'] as $feature)
                <li class="flex items-start gap-2.5">
                  <x-icon name="check" class="mt-1 h-4 w-4 shrink-0 text-accent-light" />
                  <span class="text-base leading-[1.5] text-white/85">{{ $feature }}</span>
                </li>
              @endforeach
            </ul>
          @endif

          <div class="mt-auto pt-8">
            @if (! empty($item['button_url']))
              <x-button :href="$item['button_url']" variant="hero" class="w-full justify-center">
                {{ $item['button_text'] ?? __('Оставить заявку', 'sage') }}
              </x-button>
            @else
              <x-button variant="hero"
                        class="w-full justify-center"
                        href="#appointment"
                        data-micromodal-trigger="appointment-modal">
                {{ $item['button_text'] ?? __('Оставить заявку', 'sage') }}
              </x-button>
            @endif
          </div>
        </div>
      @endforeach
    </div>
  </section>
@endif
