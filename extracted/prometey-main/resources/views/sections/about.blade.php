@php($about = $aboutData())

<section id="about" class="py-16 sm:py-20 lg:py-24 bg-brand-bg overflow-hidden">
  <div class="site-container">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-16 items-center">

      {{-- Left Column: Overlapping Tilted Photos & Rotating Circular Badge --}}
      <div class="relative w-full max-w-[340px] sm:max-w-[460px] lg:max-w-none mx-auto h-[350px] sm:h-[440px] lg:h-[530px]">

        {{-- First Photo: Tilted -10deg with white border --}}
        <div class="absolute top-2 left-6 sm:top-4 sm:left-4 lg:left-4 w-[185px] sm:w-[260px] lg:w-[320px] aspect-[310/360] -rotate-[10deg] rounded-[20px] sm:rounded-[22px] overflow-hidden transition-transform duration-500 hover:-rotate-6 hover:scale-105 z-10 border-[3px] sm:border-4 border-white bg-primary-dark">
            <x-img src="{{ $about['image_1'] }}"
                 alt="{{ __('Специалист центра реабилитации «Прометей»', 'sage') }}"
                 class="w-full h-full object-cover"
                 width="320"
                 height="372"
                 loading="lazy"
                   sizes="half" />
        </div>

        {{-- Second Photo: Absolute positioned, Tilted +17deg overlapping Photo 1 --}}
        <div class="absolute bottom-2 right-7 sm:right-4 lg:right-6 w-[170px] sm:w-[240px] lg:w-[290px] aspect-[310/360] rotate-[17deg] rounded-[20px] sm:rounded-[22px] overflow-hidden transition-transform duration-500 hover:rotate-12 hover:scale-105 z-20 border-[3px] sm:border-4 border-white bg-primary-dark">
            <x-img src="{{ $about['image_2'] }}"
                 alt="{{ sprintf(__('Центр реабилитации «Прометей» %s', 'sage'), $cityPred()) }}"
                 class="w-full h-full object-cover"
                 width="290"
                 height="337"
                 loading="lazy"
                   sizes="half" />
        </div>

        {{-- Rotating Circular Badge with center medical crest icon --}}
        <div class="absolute top-1 right-2 sm:top-2 sm:right-6 lg:right-12 z-30">
          <div class="relative w-[86px] h-[86px] sm:w-[120px] sm:h-[120px] lg:w-[146px] lg:h-[146px] rounded-full bg-accent flex items-center justify-center p-0.5 sm:p-1.5 transition-transform duration-300 hover:scale-110">

            {{-- Circular TextPath SVG --}}
            <svg viewBox="0 0 160 160" class="w-full h-full animate-[spin_18s_linear_infinite]" aria-hidden="true">
              <path id="aboutCirclePath"
                    d="M 80, 80 m -58, 0 a 58,58 0 1,1 116,0 a 58,58 0 1,1 -116,0"
                    fill="none" />
              <text class="text-[9.5px] sm:text-[10px] lg:text-[10.5px] font-semibold tracking-[0.14em] fill-primary uppercase">
                <textPath href="#aboutCirclePath" startOffset="0%">
                  {{ $about['badge']['text'] }}
                </textPath>
              </text>
            </svg>

            {{-- Center Crest Icon --}}
            <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                <x-img src="{{ $about['badge_icon'] }}"
                     alt=""
                     class="w-8 h-8 sm:w-11 sm:h-11 lg:w-13 lg:h-13 object-contain"
                     width="52"
                     height="52"
                       sizes="half" />
            </div>

          </div>
        </div>

      </div>

      {{-- Right Column: Section Header, Intro, Features & Counter with CTA --}}
      <div class="w-full">

        {{-- Section Tag with Accent Bullet --}}
        <div class="inline-flex items-center gap-2 mb-3 sm:mb-4">
          <span class="w-2 h-2 rounded-full bg-accent shrink-0"></span>
          <span class="text-sm font-semibold tracking-wider text-accent-ink uppercase">
            {{ $about['tag'] }}
          </span>
        </div>

        {{-- Section Title --}}
        <h2 class="text-[28px] sm:text-3xl lg:text-[42px] font-bold text-brand-heading leading-[1.2] mb-5 sm:mb-6">
          {!! $about['title'] !!}
        </h2>

        {{-- Descriptions --}}
        <div class="space-y-4 text-base sm:text-base lg:text-[17px] text-brand-text leading-[1.6] mb-8">
          <p>{{ $about['description_1'] }}</p>
          <p>{{ $about['description_2'] }}</p>
        </div>

        {{-- Features Grid (Detox & Therapy, bare icons with no background, top-aligned) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 lg:gap-8 pt-2 pb-8 border-b border-primary/10">
          @foreach ($about['features'] as $feature)
            <div class="flex items-start gap-4 sm:gap-5">
              <div class="text-accent-ink shrink-0 pt-0.5">
                <x-icon :name="$feature['icon']" class="w-10 h-10 sm:w-11 sm:h-11" />
              </div>
              <h3 class="font-semibold text-base sm:text-lg text-brand-heading leading-snug">
                {{ $feature['title'] }}
              </h3>
            </div>
          @endforeach
        </div>

        {{-- Counter & Action Button Row --}}
        <div class="pt-6 sm:pt-8 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
          <div class="flex items-center gap-4 sm:gap-5">
            <div class="text-5xl sm:text-6xl lg:text-[70px] font-bold text-accent-ink leading-none tracking-tight shrink-0">
              {{ $about['counter']['number'] }}<span class="text-accent-ink">{{ $about['counter']['suffix'] }}</span>
            </div>
            <div class="text-lg sm:text-lg lg:text-[20px] font-semibold text-brand-heading max-w-[210px] leading-[1.2]">
              {{ $about['counter']['text'] }}
            </div>
          </div>

          <div class="shrink-0">
            <x-button :href="$about['button']['url']">
              {{ $about['button']['text'] }}
            </x-button>
          </div>
        </div>

      </div>

    </div>
  </div>
</section>
