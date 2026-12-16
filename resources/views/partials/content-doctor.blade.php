{{--
  Профиль врача.

  Включается из `single.blade.php` для профиля сотрудника. Сами сотрудники —
  записи CPT `doctor` и рендерятся файлом `single-doctor.blade.php`; длинный текст
  (интро, «Образование», «Профиль лечения») живёт в теле записи, а короткие
  факты — должность, стаж, специализации, портрет — отдаёт App::doctorMember().

  The profile follows the clinic's reference order: breadcrumbs, then the
  experience badge + specialisation tags + «Записаться» above the `h1` (the
  `meta` slot of page-hero), the name as `h1`, the intro and the two content
  sections from the body, then the «Дипломы и сертификаты» slider, then the
  closing appointment action and the phone.

  The certificate slider is a shared demo set today (see
  App::doctorCertificates()) — every profile shows the clinic's published
  licence/award documents pending real per-doctor documents.
--}}
@php
  $slug = get_post_field('post_name');
  $member = $doctorMember($slug);
  $experience = $member['experience'] ?? null;
  $specializations = $member['specializations'] ?? [];
  $portrait = get_the_post_thumbnail_url(null, 'large') ?: ($member['photo'] ?? null);
  $phone = $contactBar()['contact']['phone'];
  $certificates = $doctorCertificates($slug);

  $breadcrumbs = [
    ['label' => __('Главная', 'sage'), 'url' => home_url('/')],
    ['label' => __('Наши специалисты', 'sage'), 'url' => $teamUrl()],
    ['label' => get_the_title()],
  ];
@endphp

<div class="bg-secondary">
  <x-page-hero :title="get_the_title()" :breadcrumbs="$breadcrumbs">
    <x-slot:meta>
      <div class="flex flex-wrap items-center justify-center gap-3">
        @if ($experience)
          <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-sm font-semibold leading-none text-white">
            <x-icon name="clock" class="h-4 w-4 text-accent-light" aria-hidden="true" />
            {{ $experienceLabel($experience) }}
          </span>
        @endif

        @foreach ($specializations as $tag)
          <span class="inline-flex items-center rounded-full border border-white/20 px-4 py-2 text-sm font-semibold leading-none text-white">{{ $tag }}</span>
        @endforeach
      </div>

      <x-button variant="hero" type="button" data-micromodal-trigger="appointment-modal">
        {{ __('Записаться', 'sage') }}
      </x-button>
    </x-slot:meta>
  </x-page-hero>

  <section class="px-0 pb-[50px] lg:pb-[100px]">
    <div class="site-container">
      <article @php(post_class('mx-auto max-w-[1000px] rounded-[20px] bg-primary px-6 py-8 md:px-10 lg:px-[70px] lg:py-[60px]'))>

        {{-- Back to the list (numerion pattern): the page must never dead-end. --}}
        <a href="{{ $teamUrl() }}"
           class="inline-flex items-center gap-2 text-sm font-semibold leading-[1.4] text-accent-light transition-colors hover:text-white">
          <x-icon name="chevron-down" class="h-4 w-4 rotate-90" aria-hidden="true" />
          {{ __('Вернуться к списку специалистов', 'sage') }}
        </a>

        <div class="mt-8 grid grid-cols-1 gap-8 md:grid-cols-[280px_1fr] md:gap-10">
          @if ($portrait)
            {{-- The portrait tracks the scroll on desktop only. `lg:self-start`
                 is load-bearing: grid items stretch by default, and a stretched
                 item is exactly as tall as its grid area, which leaves sticky
                 nothing to move within — it silently does nothing. The 174px
                 offset keeps the portrait clear of the sticky header: the bar's
                 own worst case, measured from sections/header.blade.php, is
                 `py-5` (2 × 20px) + the `h-12` logo (48px) = 88px, so 174px
                 leaves 86px of air below it (it used to be 104px). No z-index is set on purpose: with
                 `z-index: auto` the portrait cannot paint over the `z-50`
                 header, and PhotoSwipe's overlay sits far above both
                 (`--pswp-root-z-index: 100000` in its own stylesheet), so the
                 zoomed certificate always covers the portrait. --}}
            <div class="lg:sticky lg:top-[174px] lg:self-start">
              <x-img src="{{ $portrait }}"
                   alt="{{ get_the_title() }}"
                   class="aspect-[298/354] w-full rounded-[20px] object-cover"
                   width="298"
                   height="354"
                   loading="lazy"
                     sizes="half" />
            </div>
          @endif

          <div>
            @if (trim(get_the_content()))
              {{-- Same typographic rhythm as single.blade.php, so editor-written
                   bios render identically on both layouts. The intro paragraph
                   leads (no heading), then «Образование» and «Профиль лечения»
                   come from the body as `h2` sections. --}}
              <div class="text-base leading-[1.7] text-white/80
                          [&_p]:mt-5
                          [&_h2]:mt-10 [&_h2]:text-[26px] [&_h2]:font-semibold [&_h2]:leading-[1.25] [&_h2]:text-white md:[&_h2]:text-[30px]
                          [&_h3]:mt-8 [&_h3]:text-xl [&_h3]:font-semibold [&_h3]:leading-[1.35] [&_h3]:text-white
                          [&_blockquote]:my-8 [&_blockquote]:border-l-4 [&_blockquote]:border-accent [&_blockquote]:pl-6 [&_blockquote]:text-lg [&_blockquote]:italic [&_blockquote]:leading-[1.6] [&_blockquote]:text-white
                          [&_blockquote_p]:mt-0
                          [&_ul]:my-5 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:space-y-2
                          [&_ol]:my-5 [&_ol]:list-decimal [&_ol]:pl-6 [&_ol]:space-y-2
                          [&_a]:text-accent-light [&_a]:underline [&_a]:underline-offset-2 [&_a:hover]:text-white
                          [&_strong]:font-semibold [&_strong]:text-white
                          [&_img]:my-6 [&_img]:h-auto [&_img]:w-full [&_img]:rounded-[20px]">
                @php(the_content())
              </div>
            @endif
          </div>
        </div>

        @if (! empty($certificates))
          <section class="mt-12 border-t border-white/10 pt-10" aria-labelledby="doctor-certificates-heading">
            <h2 id="doctor-certificates-heading"
                class="text-[26px] font-semibold leading-[1.25] text-white md:text-[30px]">
              {{ __('Дипломы и сертификаты', 'sage') }}
            </h2>

            <div class="mt-6">
              <x-certificate-slider
                :items="$certificates"
                :aria-label="__('Сертификаты и лицензии специалиста', 'sage')" />
            </div>
          </section>
        @endif

        {{-- Closing action (healow/medisage pattern): the appointment modal plus
             the clinic's real phone, so the page always ends in a way to book. --}}
        <div class="mt-10 flex flex-col gap-4 border-t border-white/10 pt-8 sm:flex-row sm:items-center sm:gap-8">
          <x-button type="button" variant="hero" data-micromodal-trigger="appointment-modal">
            {{ __('Записаться к врачу', 'sage') }}
          </x-button>

          <a href="{{ $phone['url'] }}"
             class="text-lg font-semibold leading-[1.3] text-white transition-colors hover:text-accent-light">
            {{ $phone['value'] }}
          </a>
        </div>

      </article>
    </div>
  </section>

  @include('sections.cta-band')
</div>
