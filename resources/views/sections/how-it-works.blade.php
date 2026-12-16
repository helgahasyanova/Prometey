@php($block = $howItWorksData())

{{--
  Mirrors the Reclin demo 3 "HOW IT WORK" section:
  photo background with a 60% primary overlay, six icon cards without step
  numbers, and the animated counter row below a hairline divider.

  Desktop values kick in from 1025px (the reference is built with Elementor, see
  the --breakpoint-lg override in app.css), so at 1024px (iPad landscape) the
  cards stay 2-up and the section keeps its tablet spacing.
--}}
<section id="how-it-works" class="relative overflow-hidden">
  {{--
    Parallax background, like the reference: the wrapper clips a fixed layer,
    which stays anchored to the viewport while the section scrolls past.
  --}}
  <div class="parallax-clip absolute inset-0" aria-hidden="true">
    <div class="pointer-events-none fixed inset-x-0 top-0 h-screen bg-cover bg-center"
         > <x-img src="{{ $block['bg_image'] }}" sizes="full" alt="" class="absolute inset-0 h-full w-full object-cover" />"></div>
  </div>

  {{-- Primary overlay, darker than the reference 60% (--overlay-opacity: 0.6) so the photo
       stays a quiet backdrop behind the white step cards --}}
  <div class="absolute inset-0 bg-primary/90"></div>

  <div class="site-container relative z-10 py-[50px] lg:py-[100px]">
    <div class="flex flex-col items-center gap-2.5 md:gap-5 lg:gap-[60px]">

      {{-- Section header --}}
      <div class="flex w-full max-w-[635px] flex-col items-center gap-2.5 p-2.5">
        <div class="inline-flex items-center gap-2 text-sm font-semibold uppercase leading-[1.3] tracking-[0.1em] text-white">
          <span class="h-2 w-2 shrink-0 rounded-full bg-white"></span>
          <span>{{ $block['tag'] }}</span>
        </div>

        <h2 class="text-center text-[26px] font-semibold leading-[1.2] text-white md:text-[36px] lg:text-[46px]">
          {!! $block['title'] !!}
        </h2>
      </div>

      {{-- Step cards: 3 / 2 / 1 columns, no step numbers in the reference --}}
      <div class="mb-2.5 grid w-full grid-cols-1 gap-[30px] md:grid-cols-2 lg:grid-cols-3">
        @foreach ($block['steps'] as $step)
          <div class="flex flex-col items-start rounded-[20px] bg-white/10 p-5 backdrop-blur-[10px] transition-transform duration-300 hover:-translate-y-[5px] lg:p-[30px]">
            <x-icon :name="$step['icon']" class="mb-5 h-10 w-10 text-white md:h-[50px] md:w-[50px] lg:mb-[30px] lg:h-[60px] lg:w-[60px]" />

            <h3 class="mb-2.5 text-lg font-semibold leading-[1.3] text-white lg:mb-[15px] lg:text-xl">
              {{ $step['title'] }}
            </h3>

            <p class="text-base leading-[1.6] text-white">
              {{ $step['description'] }}
            </p>
          </div>
        @endforeach
      </div>

      {{-- Animated counters, separated from the steps by a hairline rule --}}
      <div class="w-full border-t border-white/10 pt-[30px] pb-2.5 md:pt-10 lg:pt-20">
        <div class="flex flex-col items-center gap-5 xl:flex-row xl:gap-0">
          <h3 class="w-full text-center text-lg font-semibold leading-[1.3] text-white xl:w-[22%] xl:text-left xl:text-xl">
            {!! $block['stats_title'] !!}
          </h3>

          <div class="grid w-full grid-cols-2 gap-2.5 md:gap-5 xl:grid-cols-4 xl:w-[78%] xl:gap-[60px] xl:pl-[50px]">
            @foreach ($block['stats'] as $stat)
              <div class="flex flex-col gap-[5px] text-center lg:gap-2.5">
                <div class="text-[26px] font-semibold leading-[1.2] text-white md:text-[30px] lg:text-[40px]"
                     data-counter
                     data-counter-to="{{ $stat['number'] }}"
                     data-counter-suffix="{{ $stat['suffix'] }}"
                     data-counter-separator="{{ $stat['separator'] }}">{{ number_format($stat['number'], 0, '.', $stat['separator']) }}{{ $stat['suffix'] }}</div>

                <div class="text-sm font-normal leading-[1.6] text-white lg:text-base">
                  {{ $stat['label'] }}
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>

    </div>
  </div>
</section>
