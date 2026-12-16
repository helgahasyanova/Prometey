@php
  $footer = $footerData();
  $footerServices = $footerServicesMenu();
  // Как $footerData() выше: обёртку Acorn нужно вызвать, чтобы получить массив.
  $ratingWidgets = $ratingWidgets();
@endphp

{{-- Dark emphasis block, consistent with the theme's other branded panels
     (`--color-primary` #302645, same purple as the hero panel and the CTA
     bands). On-dark convention across those sections: `text-white` headings,
     `text-white/80` body, `text-accent-light` (#FF9F1C orange) for icons and link
     hovers, `border-white/10` hairlines. The bottom copyright strip is the
     nested surface, so it uses `bg-primary-dark` (#241C33).
     The logo <x-img sizes="logo" /> here carries `brightness-0 invert`: the real brand mark is
     #3b2f4a on #302645 (1.1:1, invisible), so on this one dark surface it is
     flattened to pure white (~12.4:1). The header/drawer logos keep the artwork. --}}
<footer class="bg-primary text-white pt-12 sm:pt-16 lg:pt-[90px] overflow-hidden">
  <div class="site-container">

    {{-- Top Row: Contact Headline (Left) & Logo (Right) matching Reclin Demo 3 --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 pb-8 sm:pb-10 lg:pb-[50px] border-b border-white/10">
      <div>
        <span class="block text-accent-light font-semibold text-base lg:text-[18px] tracking-wider uppercase mb-1 sm:mb-2">
          {{ $footer['cta']['subtitle'] }}
        </span>
        <a href="{{ $footer['cta']['telegram_url'] }}"
           target="_blank"
           rel="noopener noreferrer"
           class="font-sans font-bold text-[28px] sm:text-[38px] lg:text-[48px] text-white hover:text-accent-light transition-colors duration-300 leading-tight inline-flex items-center gap-2 sm:gap-3 whitespace-nowrap">
          <x-icon name="telegram" class="h-7 sm:h-9 lg:h-11 w-auto" aria-hidden="true" />
          {{ $footer['cta']['telegram'] }}
        </a>
      </div>

      <div class="shrink-0">
        <a href="{{ home_url('/') }}"
           class="inline-flex items-center gap-2.5 transition-opacity hover:opacity-90"
           aria-label="{{ __('Центр реабилитации зависимых «Прометей»', 'sage') }}">
          <x-img src="{{ $siteLogo }}" alt="" aria-hidden="true" class="h-10 md:h-12 w-auto object-contain brightness-0 invert" width="128" height="98" sizes="logo" />
          <span class="leading-tight">
            <span class="block font-semibold whitespace-nowrap text-sm md:text-base text-white">{{ __('«Прометей»', 'sage') }}</span>
            <span class="hidden md:block text-xs whitespace-nowrap text-white/60">{{ __('центр реабилитации', 'sage') }}</span>
          </span>
        </a>
      </div>
    </div>

    {{-- Middle 4-Column Grid matching Reclin Demo 3 (32% - 24% - 19% - 25%) --}}
    <div class="py-12 sm:py-16 lg:py-[60px] grid grid-cols-1 gap-10 sm:grid-cols-2 xl:flex xl:flex-row xl:items-start xl:justify-between xl:gap-0">

      {{-- Column 1: About & Social Media (32%) --}}
      <div class="w-full sm:col-span-2 xl:w-[30%] xl:pr-8 flex flex-col items-start">
        <p class="text-white/80 text-base leading-relaxed mb-5">
          {{ $footer['about']['text'] }}
        </p>

        {{-- Legal Requisites in Column 1 --}}
        <div class="text-[13px] sm:text-sm text-white/60 leading-relaxed mb-6 space-y-1">
          <p class="m-0 font-medium text-white/80">{{ $footer['legal']['company'] }}</p>
          @if ($footer['legal']['inn'])
            <p class="m-0">{{ $footer['legal']['inn'] }} &bull; {{ $footer['legal']['ogrn'] }}</p>
          @endif
          @if ($footer['legal']['license'])
            <p class="m-0">{{ $footer['legal']['license'] }}</p>
          @endif
        </div>

        {{-- Social Icons in unified 36px circular ring with FontAwesome icons --}}
        <ul class="flex items-center gap-3 list-none p-0 m-0">
          @foreach ($footer['socials'] as $social)
            <li>
              <a href="{{ $social['url'] }}"
                 target="_blank"
                 rel="noopener noreferrer"
                 class="w-9 h-9 rounded-full border border-accent-light/60 text-accent-light hover:border-accent hover:bg-accent hover:text-primary transition-all duration-300 inline-flex items-center justify-center"
                 aria-label="{{ $social['name'] }}">
                <x-icon name="{{ $social['icon'] }}" class="w-4 h-4" />
              </a>
            </li>
          @endforeach
        </ul>
      </div>

      {{-- Column 2: Services (24%) --}}
      <div class="w-full xl:w-[23%] xl:px-6">
        <h3 class="font-sans font-semibold text-[20px] text-white leading-tight mb-5">
          {{ __('Услуги', 'sage') }}
        </h3>
        <ul class="space-y-2.5 text-base text-white/80 list-none p-0 m-0">
          @foreach ($footerServices as $service)
            <li>
              <a href="{{ $service['url'] }}" class="hover:text-accent-light transition-colors duration-200">
                {{ $service['label'] }}
              </a>
            </li>
          @endforeach
        </ul>
      </div>

      {{-- Column 3: Contact (19%) --}}
      <div class="w-full xl:w-[22%] xl:px-3">
        <h3 class="font-sans font-semibold text-[20px] text-white leading-tight mb-5">
          {{ $footer['contact']['title'] }}
        </h3>
        <div class="space-y-5">
          <div>
            <span class="block text-white/60 text-sm sm:text-base mb-1">Телефон 24/7</span>
            <a href="{{ $footer['contact']['phone_url'] }}" class="font-sans font-semibold text-[18px] sm:text-[20px] text-white hover:text-accent-light transition-colors duration-200 leading-snug block">
              {{ $footer['contact']['phone'] }}
            </a>
          </div>
          <div>
            <span class="block text-white/60 text-sm sm:text-base mb-1">Электронная почта</span>
            <a href="{{ $footer['contact']['hotline_url'] }}" class="font-sans font-semibold text-[18px] sm:text-[20px] text-white hover:text-accent-light transition-colors duration-200 leading-snug block break-all">
              {{ $footer['contact']['hotline'] }}
            </a>
          </div>
          <div>
            <span class="block text-white/60 text-sm sm:text-base mb-1">Адрес</span>
            <p class="m-0 text-white/80 text-base leading-relaxed">
              {{ $footer['contact']['address'] }}
            </p>
          </div>
        </div>
      </div>

      {{-- Column 4: Callback Form matching .footer-form-gold (25%) --}}
      <div class="w-full sm:col-span-2 xl:w-[25%] xl:pl-6">
        <h3 class="font-sans font-semibold text-[20px] text-white leading-tight mb-3">
          {{ $footer['form']['title'] }}
        </h3>
        <p class="text-white/80 text-base leading-relaxed mb-4">
          {{ $footer['form']['subtitle'] }}
        </p>

        <form class="space-y-3"
              x-data="{ phone: '' }"
              novalidate data-lead-form>
    <input type="hidden" name="action" value="prometey_lead">
    <input type="hidden" name="nonce" value="{{ wp_create_nonce('prometey_lead') }}">
    <input type="text" name="prometey_hp" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
          <div class="flex items-center w-full">
            <input id="footer-phone"
                   x-ref="phone"
                   type="tel"
                   x-model="phone"
                   placeholder="+7 (___) ___-__-__"
                   class="w-[calc(100%-50px)] lg:w-[calc(100%-60px)] h-[50px] lg:h-[60px] px-4 lg:px-5 bg-transparent border border-white/40 border-r-0 rounded-l-[12px] text-white placeholder-white/60 text-base focus:outline-none transition-colors">
            <button type="submit"
                    class="w-[50px] lg:w-[60px] h-[50px] lg:h-[60px] bg-accent hover:bg-accent-light text-primary rounded-r-[12px] flex items-center justify-center transition-colors shrink-0 border border-accent cursor-pointer"
                    aria-label="{{ $footer['form']['button_text'] }}">
              <x-icon name="send" class="w-5 h-5 lg:w-6 lg:h-6" />
            </button>
          </div>
          <p class="text-white/60 text-xs sm:text-sm leading-normal m-0">
            {{ $footer['form']['disclaimer'] }}
          </p>
        </form>
      </div>

    </div>

    {{-- Рейтинги организации — тот же набор виджетов, что в hero главной
         (App\Ratings, вкладка «Виджеты рейтингов» глобальных блоков). Пока
         ничего не включено, строки нет вовсе. --}}
    @if (! empty($ratingWidgets))
      <div class="border-t border-white/10 py-6 sm:py-8">
        <div class="flex flex-wrap items-center gap-3">
          @foreach ($ratingWidgets as $ratingWidget)
            {!! $ratingWidget !!}
          @endforeach
        </div>
      </div>
    @endif

  </div>

  {{-- Bottom Copyright Bar matching Reclin Demo 3 (.elementor-element-adaaf2f) --}}
  <div class="border-t border-white/10 bg-primary-dark py-6 sm:py-8 text-sm text-white/60">
    <div class="site-container flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left">
      <p class="m-0 text-white/60">
        {{ $footer['legal']['copyright'] }}
      </p>

      <a href="{{ $footer['legal']['privacy_url'] }}"
         class="text-white/60 hover:text-accent-light transition-colors duration-200 underline underline-offset-4 decoration-white/25">
        {{ $footer['legal']['privacy_text'] }}
      </a>
    </div>
  </div>
</footer>
