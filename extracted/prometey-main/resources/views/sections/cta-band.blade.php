@php($footer = $footerData())@php($isFlush = $flush ?? false)
@php($banner = $banner ?? [])
@php($ctaBandTitle = ($banner['title'] ?? '') ?: $ctaBandTitle())
@php($ctaBandText = ($banner['text'] ?? '') ?: $ctaBandText())
@php($ctaBandButton = ($banner['button_text'] ?? '') ?: $ctaBandButtonText())
@php($ctaBandButtonUrl = ($banner['button_url'] ?? '') ?: $ctaBandButtonUrl())
@php($ctaBandImage = ($banner['image'] ?? '') ?: $ctaBandBgImage())

{{-- Closing CTA band («Lets Work Together» in the reference), adapted to the
     clinic palette. The phone and Telegram come from footerData(), so the
     contacts here cannot drift from the footer. The button opens the existing
     callback modal.

     Per-page override: `$banner` из ACF услуги (бывший layout `banner`) —
     заголовок, текст, кнопка и фон. Пустые ключи откатываются к общим
     `ctaBand*()` композера: цепочка страница → город → глобальный блок →
     прежний текст, поэтому пока ничего не заполнено, главная, архив /uslugi/
     и страница услуги рендерятся как раньше.

     The card carries a calm, low-contrast photo (по умолчанию
     `resources/images/clinic-cta-band.jpg`) as a decorative full-bleed backdrop,
     dimmed by a brand-token gradient overlay
     (`bg-linear-to-r from-primary via-primary/92 to-primary-dark/82`) so the
     photo only reads as soft texture while every text colour keeps WCAG AA
     contrast. The photo is decoration: empty alt, aria-hidden and lazy, and
     the card keeps `bg-primary` as the fallback colour behind it.

     Included by the services archive, the single-service and the contacts
     templates. It paints its own `bg-secondary` so it reads as a continuation
     of the band above it instead of depending on whatever page precedes it.

     `$flush` (по умолчанию `false`) — opt-in для страницы услуги: секция
     `bg-secondary` совпадает с фоном страницы, поэтому её `py` был невидимым
     воздухом, складывавшимся с общим `gap`. С `flush` внешние `py` снимаются,
     а внутренние отступы самой карточки (`px-6 py-10 lg:py-[70px]`) остаются.
     Без пропа разметка байт-в-байт прежняя. --}}
<section @class(['bg-secondary', 'py-[50px] lg:py-[100px]' => ! $isFlush])>
  <div class="site-container">
    <div class="relative overflow-hidden rounded-[20px] bg-primary px-6 py-10 text-center md:px-10 lg:px-[70px] lg:py-[70px]">
      @if ($ctaBandImage)
        <x-img
          src="{{ $ctaBandImage }}"
          alt=""
          aria-hidden="true"
          width="1920"
          height="1080"
          loading="lazy"
          class="absolute inset-0 h-full w-full object-cover"
          sizes="full"
        />
      @endif
      <div class="pointer-events-none absolute inset-0 bg-linear-to-r from-primary via-primary/92 to-primary-dark/82" aria-hidden="true"></div>

      <div class="relative z-10">
        <h2 class="mx-auto max-w-[760px] text-[26px] font-semibold leading-[1.2] text-white md:text-[36px] lg:text-[46px]">
          {{ $ctaBandTitle }}
        </h2>

        <p class="mx-auto mt-5 max-w-[620px] text-base leading-[1.7] text-white/80 lg:text-lg">
          {{ $ctaBandText }}
        </p>

        <div class="mt-8 flex flex-col items-center justify-center gap-4 sm:flex-row sm:gap-6">
          {{-- `hero` variant: the card is `bg-primary` now, so the default
               variant's `bg-primary` hover bubble would vanish into it. This is
               the same variant the homepage uses on its `bg-primary` panel. --}}
          @if ($ctaBandButtonUrl === '#appointment')
            <x-button href="#appointment" variant="hero" data-micromodal-trigger="appointment-modal">
              {{ $ctaBandButton }}
            </x-button>
          @else
            <x-button :href="$ctaBandButtonUrl" variant="hero">
              {{ $ctaBandButton }}
            </x-button>
          @endif

          <a href="{{ $footer['contact']['phone_url'] }}"
             class="text-lg font-semibold leading-[1.3] text-white transition-colors hover:text-accent-light lg:text-xl">
            {{ $footer['contact']['phone'] }}
          </a>
        </div>

        <p class="mt-5 text-base leading-[1.6] text-white/80">
          <a href="{{ $footer['cta']['telegram_url'] }}"
             target="_blank"
             rel="noopener noreferrer"
             class="font-semibold text-accent-light transition-colors hover:text-white inline-flex items-center gap-1.5 whitespace-nowrap">
            <x-icon name="telegram" class="h-5 w-auto" aria-hidden="true" />
            {{ $footer['cta']['telegram'] }}
          </a>
        </p>
      </div>
    </div>
  </div>
</section>
