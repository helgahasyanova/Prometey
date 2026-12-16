{{--
  «Вопрос-ответ» страницы «О центре».

  Это НЕ общий faqData() главной: у страницы свои четыре вопроса и своя
  вступительная подпись, поэтому блок читает отдельные поля (вкладка
  «Вопрос-ответ» группы «Содержимое страницы «О центре»»). Аккордеон —
  существующий общий компонент x-accordion, второй реализации нет.

  Ссылки Telegram и WhatsApp берутся из footerData(), как в подвале и в блоке
  контактов: адреса мессенджеров остаются в одном месте. «Задать вопрос»
  открывает ту же форму записи, что и остальные CTA сайта.
--}}
@php
    // Данные блока — в композере (App::aboutFaqData): тот же список читает
    // Schema.org, поэтому вопросы из фолбэка тоже попадают в разметку.
    $faq = $aboutFaqData();

    $faqTitle = $faq['title'];
    $faqIntro = $faq['intro'];
    $asideText = $faq['aside'];
    $items = $faq['items'];

    $socials = $footerData()['socials'] ?? [];
@endphp

<section class="bg-secondary py-[50px] lg:py-[100px]">
  <div class="site-container">
    <x-section-heading :title="$faqTitle" align="left" />

    @if ($faqIntro)
      <p class="mt-4 max-w-[820px] text-base leading-[1.7] text-brand-text lg:text-lg">{{ $faqIntro }}</p>
    @endif

    <div class="mt-8 grid grid-cols-1 gap-10 lg:mt-12 lg:grid-cols-2 lg:items-start lg:gap-[30px]">
      <x-accordion :items="$items" />

      {{-- Карточка прилипает к верху, пока листается длинный аккордеон рядом:
           так контакты остаются в поле зрения. Только от `lg` — ниже сетка
           схлопывается в одну колонку, и sticky там вредил бы. `lg:self-start`
           обязателен: без него grid-item растянулся бы на всю высоту колонки,
           и `position: sticky` не сработал бы. `lg:top-28` (112px) подобран под
           залипающую шапку (`py-5` + логотип ≈ 88px), чтобы карточка не уезжала
           под неё. Класс `[overflow-anchor:none]` не даёт браузеру «дёргать»
           скролл при смене состояния шапки во время прилипания. --}}
      <div class="flex flex-col rounded-[20px] bg-primary p-6 md:p-10 lg:sticky lg:top-28 lg:self-start [overflow-anchor:none]">
        <p class="m-0 text-base leading-[1.7] text-white/80 lg:text-lg">{{ $asideText }}</p>

        <div class="mt-8 flex flex-wrap items-center gap-4">
          @foreach ($socials as $social)
            <a href="{{ $social['url'] }}"
               target="_blank"
               rel="noopener noreferrer"
               class="inline-flex items-center gap-2 rounded-full border border-white/20 px-5 py-3 text-sm font-semibold leading-none text-white transition-colors hover:border-accent-light hover:text-accent-light">
              <x-icon :name="$social['icon']" class="h-4 w-4" aria-hidden="true" />
              {{ $social['name'] }}
            </a>
          @endforeach

          <x-button type="button" variant="hero" data-micromodal-trigger="appointment-modal">
            {{ __('Задать вопрос', 'sage') }}
          </x-button>
        </div>
      </div>
    </div>
  </div>
</section>
