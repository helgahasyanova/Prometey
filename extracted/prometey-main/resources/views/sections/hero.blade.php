{{-- Публичные методы композера ('*'-composer) приходят в шаблон обёрткой
     Acorn, пока её не «вызвать» — как $serviceData() / $footerData() в
     соседних партиалах. Только результат вызова — настоящий массив, по
     которому корректно работают @if и @foreach. --}}
@php($ratingWidgets = $ratingWidgets())

<section class="bg-secondary px-0 sm:px-5 pb-5 sm:pb-8 lg:pb-12 pt-0">
  {{-- `pb-[190px]`/`sm:pb-[230px]` reserve the mobile photo band below the copy
       (see the image layer); `lg:pb-0` hands that space back on desktop, where
       the photo moves to the right half instead. --}}
  <div class="w-full bg-primary rounded-none sm:rounded-[30px] overflow-hidden relative pb-[190px] sm:pb-[230px] lg:min-h-[640px] lg:pb-0">

    @if ($heroImage)
      {{-- The clinic photo is the panel's background, not a card in the flow.
           Desktop (`lg:`): it hugs the right edge, half the panel wide and the
           full height of the block, so the copy sits on solid `bg-primary`.
           Mobile: the 54/46 split does not exist, so the same photo runs as a
           full-width band along the bottom edge (the panel reserves that room
           with `pb-[190px] sm:pb-[230px]`) rather than sitting half-cut behind
           the text.
           `object-cover` never distorts the picture; the tuned
           `object-[85%_center]` keeps the people in frame — the left half of
           this photo is flat background, the subjects sit on the right. --}}
      @php($heroSrcset = $heroImageSrcset())
      <img src="{{ $heroImage }}"
           @if ($heroSrcset)
             srcset="{{ $heroSrcset }}"
             sizes="(min-width: 1024px) 50vw, 100vw"
           @endif
           alt="{{ sprintf(__('Наркологическая клиника «Прометей» %s', 'sage'), $cityPred()) }}"
           class="pointer-events-none absolute right-0 bottom-0 h-[190px] w-full object-cover object-center sm:h-[230px] lg:h-full lg:w-1/2 lg:object-[85%_center]"
           loading="eager"
           fetchpriority="high"
           width="1600"
           height="707">

      {{-- Mobile band: fade the top of the photo into the panel colour, so the
           picture grows out of the copy instead of colliding with it. --}}
      <div class="pointer-events-none absolute right-0 bottom-0 h-[190px] w-full bg-linear-to-b from-primary via-primary/50 to-transparent sm:h-[230px] lg:hidden" aria-hidden="true"></div>

      {{-- Desktop: fade the photo's left edge into `bg-primary` so the right
           half blends seamlessly into the text side. Solid `bg-primary` across
           the first 30% of the layer (where the h1 line ends), then a long,
           gradual fade to the untouched photo. --}}
      <div class="pointer-events-none absolute right-0 bottom-0 hidden h-full w-1/2 bg-linear-to-r from-primary via-primary/50 via-30% to-transparent lg:block" aria-hidden="true"></div>
    @endif

    {{-- `relative z-10`: the background photo is absolutely positioned, so the
         content needs its own stacking layer to stay above it. --}}
    <div class="site-container relative z-10 pt-12 sm:pt-16 lg:pt-[90px]">

      {{-- Content column: 54% on desktop, so the right ~46% stays clear for the
           background photo. The former 46% photo column is gone — the photo no
           longer occupies flow space. --}}
      <div class="w-full lg:w-[54%] pb-4 sm:pb-8 lg:pb-[70px] xl:pb-[90px] pr-0 lg:pr-8 xl:pr-10">

        {{-- Headline: the title is long (~74 chars) and the left column is
             ~640px wide, so the scale is capped well below the original 70px
             to keep the hero at roughly four lines. --}}
        <h1 class="text-white font-semibold text-[26px] sm:text-[32px] lg:text-[38px] xl:text-[44px] leading-[1.15] tracking-normal mb-5 sm:mb-6">
          {!! $heroTitle !!}
        </h1>

        {{-- Subtitle / Description --}}
        <p class="text-white/90 text-base leading-[1.6] max-w-xl mb-8 sm:mb-10 font-normal">
          {{ $heroDescription }}
        </p>

        {{-- Action Button --}}
        <div class="mb-10 sm:mb-12">
          <x-button href="{{ $heroButtonUrl }}" variant="hero">
            {{ $heroButtonText }}
          </x-button>
        </div>

        @if (! empty($ratingWidgets))
          <div class="mt-8">
            <h3 class="text-white font-semibold text-lg sm:text-[20px] leading-[1.3] mb-4">
              {{ __('Нам доверяют', 'sage') }}
            </h3>

            <div class="border-t border-white/10 pt-5">
              <div class="flex flex-wrap items-center gap-3">
                @foreach ($ratingWidgets as $ratingWidget)
                  {{-- Готовый HTML виджета: iframe сервиса либо embed-код из
                       админки (поле «код виджета»), см. App\Ratings. --}}
                  {!! $ratingWidget !!}
                @endforeach
              </div>
            </div>
          </div>
        @endif

      </div>

    </div>
  </div>
</section>
