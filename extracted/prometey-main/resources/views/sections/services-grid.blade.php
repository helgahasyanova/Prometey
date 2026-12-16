@php($services = $servicesList())

{{--
  Services grid for the /uslugi/ archive (reference block 2).

  One card per canonical service from servicesList(), so every card links to a
  page that actually exists. The per-service icon comes from the same array —
  the sidebar uses a uniform `check` marker because there the list is a
  cross-reference, whereas here the cards are the primary taxonomy.

  The reference lists six cards; this theme has five services, so five cards.
--}}
<section id="services" class="bg-secondary py-[50px] lg:py-[100px]">
  <div class="site-container">
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3 lg:gap-8">
      @foreach ($services as $service)
        <a href="{{ home_url('/uslugi/'.$service['slug'].'/') }}"
           class="group relative flex flex-col overflow-hidden rounded-[20px] bg-primary p-6 transition-colors duration-300 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent lg:p-8">
          @if (! empty($service['image']))
            <x-img src="{{ $service['image'] }}"
                   alt=""
                   aria-hidden="true"
                   class="absolute inset-0 h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                   width="1024"
                   height="683"
                   loading="lazy"
                   sizes="third" />
            <div class="pointer-events-none absolute inset-0 bg-linear-to-b from-primary/70 via-primary/80 to-primary/95 transition-opacity duration-300 group-hover:opacity-90" aria-hidden="true"></div>
          @endif


          <h2 class="relative mb-3 mt-auto text-xl font-semibold leading-snug text-white lg:text-[22px]">
            {{ $service['title'] }}
          </h2>

          <p class="relative mb-6 grow text-base leading-[1.6] text-white/80">
            {{ $service['description'] }}
          </p>

          <div class="relative border-t border-white/20 pt-4">
            <span class="inline-flex items-center gap-2 text-base font-semibold text-accent-light transition-colors duration-300 group-hover:text-white">
              <span>{{ __('Подробнее', 'sage') }}</span>
              <x-icon name="arrow-right" class="h-4 w-4 transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true" />
            </span>
          </div>

        </a>
      @endforeach
    </div>
  </div>
</section>