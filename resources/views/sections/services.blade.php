@php($services = $servicesData())

<section id="services" class="bg-secondary py-16 sm:py-20 lg:py-24 overflow-hidden">
  <div class="site-container">

    {{-- 3x2 Responsive Cards Grid matching Reclin Demo 3 (.services-list) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8 items-stretch">

      {{-- Slot 1: Section Header Block --}}
      <div class="flex flex-col justify-between p-2 sm:p-4 lg:p-6">
        <div>
          {{-- Section Tag with Accent Bullet --}}
          <div class="inline-flex items-center gap-2 mb-3 sm:mb-4">
            <span class="w-2 h-2 rounded-full bg-accent shrink-0"></span>
            <span class="text-sm font-semibold tracking-wider text-accent-ink uppercase">
              {{ $services['tag'] }}
            </span>
          </div>

          {{-- Section Title --}}
          <h2 class="text-[28px] sm:text-3xl lg:text-[40px] font-bold text-brand-heading leading-[1.2] mb-4 sm:mb-5">
            {!! $services['title'] !!}
          </h2>

          {{-- Description --}}
          <p class="text-base text-brand-text leading-[1.6] mb-6 sm:mb-8">
            {{ $services['description'] }}
          </p>
        </div>

        {{-- CTA Button --}}
        <div>
          <x-button :href="$services['button']['url']">
            {{ $services['button']['text'] }}
          </x-button>
        </div>
      </div>

      {{-- Slots 2 to 5: The 4 Services Cards with Reclin Gold Fill Hover Animation --}}
      @foreach ($services['items'] as $item)
        <div class="group relative bg-primary-dark rounded-[20px] p-6 sm:p-8 lg:p-10 flex flex-col justify-between overflow-hidden transition-all duration-500">

          {{-- Position-Aware Sliding Gold Background on Hover --}}
          {{-- The slide-up fill is `bg-accent` (#F38F00), so every hover colour on
               this card is the deep-purple `primary`: white on orange would only
               be 2.4:1, purple on orange is 5.9:1. --}}
          <div class="absolute inset-0 bg-accent translate-y-full group-hover:translate-y-0 transition-transform duration-500 ease-out z-0 pointer-events-none"></div>

          {{-- Card Header & Body --}}
          <div class="relative z-10">
            {{-- Circular Outlined Medical Icon --}}
            <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full border border-accent-light flex items-center justify-center text-accent-light group-hover:border-primary group-hover:text-primary transition-colors duration-300 mb-6 sm:mb-8 shrink-0">
              <x-icon :name="$item['icon']" class="w-7 h-7 sm:w-8 sm:h-8" />
            </div>

            {{-- Service Title --}}
            <h3 class="text-xl sm:text-[22px] font-bold text-white group-hover:text-primary transition-colors duration-300 mb-3 sm:mb-4 leading-snug">
              {{ $item['title'] }}
            </h3>

            {{-- Service Description --}}
            <p class="text-base text-white/80 group-hover:text-primary transition-colors duration-300 leading-[1.6] mb-6">
              {{ $item['description'] }}
            </p>
          </div>

          {{-- Card Footer Link with Hover Arrow Motion --}}
          <div class="relative z-10 pt-4 border-t border-white/10 group-hover:border-primary/25 transition-colors duration-300">
            <a href="{{ $item['url'] }}"
               class="inline-flex items-center gap-2 font-semibold text-base text-accent-light group-hover:text-primary transition-colors duration-300">
              <span>{{ __('Подробнее', 'sage') }}</span>
              <x-icon name="arrow-right" class="w-4 h-4 transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true" />
            </a>
          </div>

        </div>
      @endforeach

      {{-- Slot 6: CTA Card with Background Doctor Image & 24/7 Phone Widget matching Reclin (.page-cta-box & .contact-now-box-gold) --}}
      <div class="relative rounded-[20px] overflow-hidden p-6 sm:p-8 lg:p-10 flex flex-col justify-between text-white min-h-[340px]">
        {{-- Background Image --}}
                  <x-img src="{{ $services['cta_card']['bg_image'] }}"
               alt=""
               class="absolute inset-0 w-full h-full object-cover z-0"
               width="413"
               height="349"
               loading="lazy"
                 sizes="third" />
        
        {{-- Dark Primary Overlay --}}
        <div class="absolute inset-0 bg-primary/75 z-0 pointer-events-none"></div>

        {{-- Top Content matching .page-cta-box --}}
        <div class="relative z-10">
          <h3 class="text-[20px] font-semibold text-white mb-2.5 leading-snug">
            {{ $services['cta_card']['subtitle'] }}
          </h3>
          <p class="text-[24px] sm:text-[26px] lg:text-[30px] font-semibold text-white leading-[1.2] m-0">
            {{ $services['cta_card']['title'] }}
          </p>
        </div>

        {{-- Call Action Media Widget matching .contact-now-box-gold --}}
        <div class="relative z-10 pt-6 sm:pt-8">
          <a href="{{ $services['cta_card']['phone_url'] }}"
             class="group inline-flex items-center">
            <div class="w-[50px] h-[50px] rounded-full bg-white/10 group-hover:bg-accent text-white group-hover:text-primary flex items-center justify-center shrink-0 mr-3.5 transition-colors duration-300">
              <x-icon name="phone-cta" class="w-6 h-6 text-white" />
            </div>
            <div>
              <span class="block text-white text-base font-normal leading-tight mb-1">
                {{ $services['cta_card']['schedule'] }}
              </span>
              <span class="block text-white text-lg sm:text-[20px] font-semibold leading-tight group-hover:text-accent-light transition-colors">
                {{ $services['cta_card']['phone'] }}
              </span>
            </div>
          </a>
        </div>
      </div>

    </div>

    {{-- Bottom Banner Row matching Reclin Demo 3 (.elementor-element-0e898a6) --}}
    <div class="mt-10 sm:mt-12 lg:mt-16 flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-4 text-center sm:text-left">
      <span class="inline-flex items-center px-3.5 py-1 rounded-full bg-accent text-primary text-xs sm:text-sm font-semibold uppercase tracking-wider shrink-0">
        {{ $services['bottom_banner']['badge'] }}
      </span>

      <p class="text-base text-brand-text m-0">
        <span>{{ $services['bottom_banner']['text'] }} </span>
        <a href="{{ $services['bottom_banner']['link_url'] }}"
           class="font-semibold text-accent-ink hover:text-primary underline underline-offset-4 decoration-accent/40 hover:decoration-primary transition-colors">
          {{ $services['bottom_banner']['link_text'] }}
        </a>
      </p>
    </div>

  </div>
</section>
