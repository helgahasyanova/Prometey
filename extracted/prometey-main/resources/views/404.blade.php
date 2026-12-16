@extends('layouts.app')

{{--
  404 — «Страница не найдена».

  Patterns taken from the reference set:
  - Canva / USPS / Politico: say plainly that the page is missing, explain the
    likely cause in one sentence, then offer useful next steps instead of a
    dead end.
  - Omnara: one dark full-bleed `bg-primary` panel — big numeral, one headline,
    a prominent action and a short list of key destinations.

  Rejected: the bare «404 / Page not found» variants (no link, no contact —
  a dead end) and every joke/whimsy treatment. Visitors of a rehab clinic may
  have arrived while looking for urgent help, so the copy stays calm and the
  phone route is the loudest thing on the page.

  Route order for this audience (honest priority):
    1. Phone — a lost visitor most likely needs a human, not a homepage.
    2. Home  — the theme's CTA button, the conventional way out.
    3. Popular destinations — for someone hunting a specific service.

  The page is static: it renders standalone with no post data, so the old
  `have_posts()` guard and the bare `partials.page-header` h1 are deliberately
  dropped. The panel reuses the theme's interior-page hero idiom
  (`bg-secondary` band + rounded `bg-primary` panel), so it reads as a page of
  this site, not a component from another one.
--}}
@section('content')
  @php
    $phone = $contactBar()['contact']['phone'];

    // Real, verified targets. Homepage sections are addressed with an absolute
    // URL + hash so they work from a 404 URL, where a bare `#prices` would be a
    // no-op (the homepage sections are not on this page).
    $destinations = [
      ['label' => __('Все услуги', 'sage'), 'url' => home_url('/uslugi/')],
      ['label' => __('Цены', 'sage'), 'url' => home_url('/').'#prices'],
      ['label' => __('Частые вопросы', 'sage'), 'url' => home_url('/').'#faq'],
      ['label' => __('Контакты', 'sage'), 'url' => home_url('/kontakty/')],
      ['label' => __('Блог', 'sage'), 'url' => $blogUrl()],
      ['label' => __('Фотогалерея', 'sage'), 'url' => home_url('/galereya/')],
    ];
  @endphp

  <section class="bg-secondary px-0 pt-0 pb-5 sm:px-5 sm:pb-8 lg:pb-12">
    <div class="relative w-full overflow-hidden rounded-none bg-primary sm:rounded-[30px]">

      {{-- Decorative glows: the same treatment as the homepage hero panel. --}}
      <div class="pointer-events-none absolute -top-24 -left-24 h-72 w-72 rounded-full bg-white/5 blur-3xl" aria-hidden="true"></div>
      <div class="pointer-events-none absolute -bottom-24 -right-24 h-72 w-72 rounded-full bg-accent/10 blur-3xl" aria-hidden="true"></div>

      <div class="site-container relative z-10 py-[48px] text-center lg:py-[80px]">
        <div class="mx-auto max-w-[820px]">

          {{-- 1. The 404 statement — numeral, calm headline, one plain sentence. --}}
          <p class="text-[64px] font-bold leading-none tracking-tight text-accent-light md:text-[96px] lg:text-[120px]">404</p>

          <h1 class="mt-2 text-[30px] font-semibold leading-[1.15] text-white md:text-[40px] lg:text-[52px]">
            {{ __('Страница не найдена', 'sage') }}
          </h1>

          <p class="mx-auto mt-5 max-w-[620px] text-base leading-[1.7] text-white/80 lg:text-lg">
            {{ __('Возможно, ссылка устарела или страница переехала — а может, в адресе опечатка. Поможем найти то, что вы искали.', 'sage') }}
          </p>

          {{-- 2. Route 1 — reach a human. Most valuable action for this audience,
               so it is the largest interactive element on the page. --}}
          <div class="mx-auto mt-9 max-w-[560px] rounded-[20px] border border-white/10 bg-primary-dark p-6 lg:p-8">
            <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full border border-accent-light text-accent-light">
              <x-icon name="phone-call" class="h-6 w-6" aria-hidden="true" />
            </span>

            <p class="mt-4 text-sm font-semibold uppercase leading-[1.3] tracking-[0.1em] text-accent-light">
              {{ __('Круглосуточно, анонимно', 'sage') }}
            </p>

            <a href="{{ $phone['url'] }}"
               class="mt-2 inline-block text-[26px] font-semibold leading-[1.2] text-white transition-colors hover:text-accent-light md:text-[32px]">
              {{ $phone['value'] }}
            </a>

            <p class="mt-2 text-base leading-[1.6] text-white/70">
              {{ __('Дежурный врач ответит и подскажет, как получить помощь.', 'sage') }}
            </p>
          </div>

          {{-- 3. Route 2 — the conventional way out: go home. --}}
          <div class="mt-8 flex items-center justify-center">
            <x-button href="{{ home_url('/') }}" variant="hero">
              {{ __('На главную', 'sage') }}
            </x-button>
          </div>

          {{-- 4. Route 3 — popular destinations (Omnara pattern). --}}
          <div class="mt-10 border-t border-white/10 pt-8">
            <p class="text-sm font-semibold uppercase leading-[1.3] tracking-[0.1em] text-white/70">
              {{ __('Популярные разделы', 'sage') }}
            </p>

            <ul class="m-0 mt-4 flex list-none flex-wrap items-center justify-center gap-x-6 gap-y-3 p-0">
              @foreach ($destinations as $destination)
                <li>
                  <a href="{{ $destination['url'] }}"
                     class="text-base font-medium text-white transition-colors hover:text-accent-light">
                    {{ $destination['label'] }}
                  </a>
                </li>
              @endforeach
            </ul>
          </div>

        </div>
      </div>
    </div>
  </section>
@endsection
