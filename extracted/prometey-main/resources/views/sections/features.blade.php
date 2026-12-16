@php($features = $featuresData())

{{-- No `overflow-hidden`: it turns the section into a scroll container and
     breaks `position: sticky` inside it. --}}
<section id="features">
  {{-- Part 1: Why Choose Us / Features --}}
  <div class="py-16 sm:py-20 lg:py-24 bg-brand-bg">
    <div class="site-container">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">

        {{-- Left: Headings, Description & Feature Items --}}
        <div class="lg:col-span-7">
          <div class="inline-flex items-center gap-2 mb-3 sm:mb-4">
            <span class="w-2 h-2 rounded-full bg-accent shrink-0"></span>
            <span class="text-sm font-semibold tracking-wider text-accent-ink uppercase">
              {{ $features['tag'] }}
            </span>
          </div>

          <h2 class="text-[28px] sm:text-3xl lg:text-[40px] font-bold text-brand-heading leading-tight mb-5 sm:mb-6">
            {!! $features['title'] !!}
          </h2>

          <p class="text-base lg:text-[17px] text-brand-text leading-relaxed mb-8 sm:mb-10">
            {{ $features['description'] }}
          </p>

          {{-- Features Items --}}
          <div class="space-y-6 sm:space-y-8">
            @foreach ($features['items'] as $item)
              <div class="group flex items-start gap-5 sm:gap-6 pb-6 sm:pb-8 border-b border-primary/10 last:border-b-0 last:pb-0">
                <div class="w-14 h-14 sm:w-16 sm:h-16 lg:w-20 lg:h-20 rounded-[10px] bg-accent text-primary flex items-center justify-center shrink-0 transition-colors duration-300 group-hover:bg-primary group-hover:text-white p-3.5 sm:p-4">
                  <x-icon :name="$item['icon']" class="w-full h-full object-contain" />
                </div>
                <div>
                  <h3 class="text-lg sm:text-xl font-bold text-brand-heading mb-2 leading-snug">
                    {{ $item['title'] }}
                  </h3>
                  <p class="text-base text-brand-text leading-relaxed">
                    {{ $item['description'] }}
                  </p>
                </div>
              </div>
            @endforeach
          </div>
        </div>

        {{-- Right: Large Feature Image — sticks while the item list scrolls.
             `lg:self-start` is load-bearing: the grid centres its items
             (`items-center`), and a centred item is offset from the top of its
             grid area, which makes the resting position fight the sticky offset.
             Starting the item at the top puts the photo flush with the first
             list item, then lets it travel down the rest of the (much taller)
             grid area. `top` clears the sticky header, the same offset the
             doctor profile portrait uses. --}}
        <div class="lg:col-span-5 lg:self-start lg:sticky lg:top-[174px]">
          <div class="relative w-full rounded-[20px] overflow-hidden aspect-[1/1.2] max-h-[580px] bg-primary-dark">
              <x-img src="{{ $features['image'] }}"
                   alt="{{ __('Преимущества лечения в центре «Прометей»', 'sage') }}"
                   class="w-full h-full object-cover transition-transform duration-700 hover:scale-105"
                   width="524"
                   height="633"
                   loading="lazy"
                     sizes="half" />
          </div>
        </div>

      </div>
    </div>
  </div>
</section>
