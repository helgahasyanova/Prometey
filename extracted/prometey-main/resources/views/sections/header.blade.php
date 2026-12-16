{{--
  Sticky bar that compresses on scroll. Three details keep it from flickering:

  1. Two thresholds instead of one, so scrollY hovering at the boundary cannot
     toggle the state back and forth while the height transition is still running.
  2. `overflow-anchor: none` keeps the bar out of Chrome's scroll-anchor
     candidates, so the 12px height change is not fought over by the browser.
  3. The bar is opaque and has no backdrop blur: a translucent blurred layer
     rendered a light band along its bottom edge (the blur samples the backdrop
     outside the element, so bright content scrolling just below the bar bled
     into it), and `backdrop-filter` also turned the bar into the containing
     block for the fixed mobile drawer.
--}}
@php
  // Данные переключателя городов (см. App\View\Composers\App::citySwitcher()).
  // Меньше двух городов — переключать нечего, и шапка его не рисует. Сам список
  // живёт в модалке (partials/city-modal.blade.php) и рендерится Alpine из JSON.
  $citySwitcherData = $citySwitcher();
  $currentCity = $citySwitcherData['current'];
  $cityEnabled = $citySwitcherData['enabled'];
  // Без определённого города (нет поддомена и дефолта) триггер показывает
  // нейтральную подпись вместо названия города.
  $cityTriggerLabel = ($currentCity['im'] ?? '') !== ''
    ? $currentCity['im']
    : ($currentCity['title'] ?? __('Выбрать город', 'sage'));

  // Пункт верхнего уровня — настоящая ссылка, только если у него есть адрес
  // назначения. WordPress-меню позволяет оставить у пункта «#», пустой URL или
  // голый якорь («#team»), чтобы получить группу-подпись без перехода; такие
  // пункты нельзя рендерить ссылкой «в никуда». Абсолютный якорь на главную
  // (`home_url('/#about')`) — валидный адрес: он остаётся ссылкой.
  $navParentHasDestination = static function (array $item): bool {
      $url = trim((string) ($item['url'] ?? ''));

      return $url !== '' && $url !== '#' && ! str_starts_with($url, '#');
  };

  // URL для микроразметки SiteNavigationElement: только реальные HTTP(S)- или
  // относительные адреса. `#`, пустые и не-веб-схемы (`tel:`, `mailto:`)
  // пропускаем, чтобы в JSON-LD не попало пустое/невалидное `url`.
  $navSchemaUrl = static function (string $url): ?string {
      $url = trim($url);

      if ($url === '' || str_starts_with($url, '#')) {
          return null;
      }

      $scheme = strtolower((string) (parse_url($url, PHP_URL_SCHEME) ?: ''));

      if ($scheme !== '' && $scheme !== 'http' && $scheme !== 'https') {
          return null;
      }

      if ($scheme === '' && str_starts_with($url, '/')) {
          return home_url($url);
      }

      return $url;
  };
@endphp
<header x-data="{ scrolled: false, mobileOpen: false }"
        @scroll.window.passive="scrolled = scrolled ? (window.scrollY > 24) : (window.scrollY > 72)"
        class="sticky top-0 z-50 [overflow-anchor:none] bg-secondary py-5 transition-[padding,background-color,box-shadow] duration-300"
        :class="{ 'bg-secondary py-5': !scrolled, 'bg-brand-bg shadow-lg shadow-primary/15 py-3.5': scrolled }">
  <div class="site-container">
    <div class="flex items-center justify-between gap-6">

      {{-- Brand Logo: mark + wordmark lockup. The brand is real text here, so the
           mark is decorative (alt="" + aria-hidden) and the link carries the
           accessible name — no duplicate announcement. --}}
      <div class="flex-shrink-0 flex items-center">
        <a href="{{ home_url('/') }}"
           class="inline-flex items-center gap-2.5 transition-opacity hover:opacity-90"
           aria-label="{{ __('Центр реабилитации зависимых «Прометей»', 'sage') }}">
          <x-img src="{{ $siteLogo }}" alt="" aria-hidden="true" class="h-10 md:h-12 w-auto object-contain" width="128" height="98" sizes="logo" />
          <span class="leading-tight">
            <span class="block font-semibold whitespace-nowrap text-sm md:text-base text-brand-heading">{{ __('«Прометей»', 'sage') }}</span>
            <span class="hidden md:block text-xs whitespace-nowrap text-brand-text">{{ __('центр реабилитации', 'sage') }}</span>
          </span>
        </a>
      </div>

      {{-- Desktop Navigation Menu --}}
      <nav class="hidden lg:flex items-center space-x-1 xl:space-x-2" aria-label="{{ __('Основная навигация', 'sage') }}">
        @foreach ($navigationMenu as $item)
          @if (empty($item['children']))
            <a href="{{ $item['url'] }}"
               class="px-3.5 py-2 text-[15px] font-medium transition-colors rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-ink/60 {{ $item['active'] ? 'text-accent-ink font-semibold' : 'text-brand-heading hover:text-accent-ink' }}">
              {{ $item['label'] }}
            </a>
          @else
            @php
              // Родитель с детьми остаётся настоящей ссылкой на свою страницу,
              // а подменю открывает отдельная кнопка-раскрывашка. Так hover
              // открывает список как раньше, клик по тексту ведёт на страницу
              // группы, а клавиатура получает отдельный Enter/Space-триггер с
              // корректными aria-expanded/aria-haspopup. Для группы-подписи
              // (url пустой или «#») ссылки нет — весь пункт остаётся кнопкой.
              $parentHasDestination = $navParentHasDestination($item);
              $panelLabelledBy = $parentHasDestination ? 'nav-link-'.$item['id'] : 'nav-trigger-'.$item['id'];
            @endphp
            {{-- Наведение открывает подменю только на устройствах с настоящим
                 курсором. Иначе тап по «мышиному» триггеру сначала синтезирует
                 mouseenter (open = true), а затем click (open = !open), и первый
                 тап «съедается» — подменю открывается лишь со второго. Гейт по
                 `hover: hover` + `pointer: fine` оставляет клавиатуру и тач
                 предсказуемыми: на тач-устройстве работает только click. --}}
            <div class="relative group"
                 x-data="{ open: false, canHover: window.matchMedia('(hover: hover) and (pointer: fine)').matches }"
                 @mouseenter="canHover && (open = true)"
                 @mouseleave="canHover && (open = false)"
                 @focusout="if (!$el.contains($event.relatedTarget)) open = false"
                 @keydown.escape.window="open = false">
              @if ($parentHasDestination)
                <div class="inline-flex items-stretch">
                  <a href="{{ $item['url'] }}"
                     id="nav-link-{{ $item['id'] }}"
                     class="inline-flex items-center pl-3.5 pr-1 py-2 text-[15px] font-medium transition-colors rounded-l-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-ink/60 {{ $item['active'] ? 'text-accent-ink font-semibold' : 'text-brand-heading group-hover:text-accent-ink' }}">
                    {{ $item['label'] }}
                  </a>
                  <button type="button"
                          id="nav-trigger-{{ $item['id'] }}"
                          class="inline-flex items-center pl-0.5 pr-3.5 py-2 rounded-r-lg cursor-pointer transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-ink/60"
                          @click="open = !open"
                          @keydown.arrow-down.prevent="open = true; $nextTick(() => { const f = $refs.panel.querySelector('a'); if (f) f.focus(); })"
                          :aria-expanded="open"
                          aria-haspopup="true"
                          aria-controls="nav-panel-{{ $item['id'] }}"
                          aria-label="{{ sprintf(__('Показать подменю «%s»', 'sage'), $item['label']) }}">
                    <x-icon name="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200" x-bind:class="open ? 'rotate-180 text-accent-ink' : 'text-brand-text group-hover:text-accent-ink'" aria-hidden="true" />
                  </button>
                </div>
              @else
                <button type="button"
                        id="nav-trigger-{{ $item['id'] }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-[15px] font-medium transition-colors rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-ink/60 {{ $item['active'] ? 'text-accent-ink font-semibold' : 'text-brand-heading hover:text-accent-ink' }}"
                        @click="open = !open"
                        @keydown.arrow-down.prevent="open = true; $nextTick(() => { const f = $refs.panel.querySelector('a'); if (f) f.focus(); })"
                        :aria-expanded="open"
                        aria-haspopup="true"
                        aria-controls="nav-panel-{{ $item['id'] }}">
                  <span>{{ $item['label'] }}</span>
                  <x-icon name="chevron-down" class="w-3.5 h-3.5 transition-transform duration-200" x-bind:class="open ? 'rotate-180 text-accent-ink' : 'text-brand-text group-hover:text-accent-ink'" aria-hidden="true" />
                </button>
              @endif

              {{-- Desktop Dropdown Panel. Dark purple surface, so links use the
                   on-dark treatment (white, accent-light on hover/focus). --}}
              <div x-show="open"
                   x-cloak
                   x-transition.opacity.duration.150ms
                   @click.away="open = false"
                   x-ref="panel"
                   id="nav-panel-{{ $item['id'] }}"
                   role="group"
                   aria-labelledby="{{ $panelLabelledBy }}"
                   class="absolute left-0 top-full pt-2 w-72 z-50 focus:outline-none">
                <div class="py-2 bg-primary rounded-2xl border border-white/10 overflow-hidden shadow-xl shadow-primary/25">
                  @foreach ($item['children'] as $child)
                    <a href="{{ $child['url'] }}"
                       @click="open = false"
                       class="block mx-1.5 px-3 py-2.5 rounded-lg text-sm leading-snug transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-light {{ $child['active'] ? 'text-accent-light bg-accent/15 font-semibold' : 'text-white hover:text-accent-light hover:bg-white/5' }}">
                      {{ $child['label'] }}
                    </a>
                  @endforeach
                </div>
              </div>
            </div>
          @endif
        @endforeach
      </nav>

      {{-- Right Action: CTA Button & Mobile Trigger --}}
      <div class="flex items-center gap-3">
        {{-- Переключатель города (десктоп). Компактный чип с текущим городом
             открывает модалку со списком городов (partials/city-modal.blade.php)
             через Micromodal: клик/Enter/Space, закрытие по Escape, клику вне и
             кнопке-крестику. `aria-expanded` синхронизирует
             resources/js/appointment-modal.js. Скрыт ниже `lg` (там то же
             действие живёт в мобильном меню) и не показывается, если городов
             меньше двух. --}}
        @if ($cityEnabled)
          <button type="button"
                  data-micromodal-trigger="city-modal"
                  aria-haspopup="dialog"
                  aria-expanded="false"
                  class="hidden lg:inline-flex items-center gap-1.5 px-3 py-2 text-[15px] font-medium whitespace-nowrap rounded-lg text-brand-heading hover:text-accent-ink transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-ink/60">
            <x-icon name="map-pin" class="w-4 h-4 text-accent-ink" aria-hidden="true" />
            <span>{{ $cityTriggerLabel }}</span>
          </button>
        @endif

        {{-- Desktop CTA Button.
             Shown only from `xl`: with the added «Блог» item the nav and this
             button together no longer fit the 1025px `lg` container (see the
             measured judgement in the blog work). Below `xl` the drawer CTA and
             the in-page CTAs still open the callback modal. --}}
        <div class="hidden xl:flex items-center">
          <x-button href="#appointment" data-micromodal-trigger="appointment-modal">
            {{ __('Обратный звонок', 'sage') }}
          </x-button>
        </div>

        {{-- Mobile Hamburger Button --}}
        <button type="button"
                @click="mobileOpen = true"
                class="p-2.5 rounded-xl text-brand-heading hover:text-accent-ink hover:bg-primary/5 transition-colors focus:outline-none lg:hidden"
                aria-label="{{ __('Открыть меню', 'sage') }}">
          <x-icon name="menu" class="w-6 h-6" />
        </button>
      </div>

    </div>
  </div>

  {{-- Mobile Drawer Overlay & Panel --}}
  <div x-show="mobileOpen"
       x-cloak
       class="fixed inset-0 z-50 lg:hidden"
       role="dialog"
       aria-modal="true">

    {{-- Backdrop --}}
    <div x-show="mobileOpen"
         x-transition.opacity.duration.300ms
         @click="mobileOpen = false"
         class="fixed inset-0 bg-black/50 backdrop-blur-xs"></div>

    {{-- Drawer Panel --}}
    <div x-show="mobileOpen"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="translate-x-full"
         x-transition:leave="transition ease-in duration-300"
         x-transition:leave-end="translate-x-full"
         class="fixed inset-y-0 right-0 max-w-xs w-full bg-primary border-l border-white/10 flex flex-col justify-between overflow-y-auto">

      <div>
        {{-- Drawer Header with Logo & Close button --}}
        <div class="p-5 flex items-center justify-between border-b border-white/10">
          <a href="{{ home_url('/') }}" @click="mobileOpen = false"
             class="inline-flex items-center gap-2.5"
             aria-label="{{ __('Центр реабилитации зависимых «Прометей»', 'sage') }}">
            <x-img src="{{ $siteLogo }}" alt="" aria-hidden="true" class="h-9 w-auto object-contain" width="128" height="98" sizes="logo" />
            <span class="font-semibold text-base leading-tight whitespace-nowrap text-white">{{ __('«Прометей»', 'sage') }}</span>
          </a>
          <button type="button"
                  @click="mobileOpen = false"
                  class="p-2 rounded-lg text-white/70 hover:text-white hover:bg-white/10 transition-colors"
                  aria-label="{{ __('Закрыть меню', 'sage') }}">
            <x-icon name="x" class="w-6 h-6" />
          </button>
        </div>

        {{-- Drawer Nav Links --}}
        <nav class="px-4 py-6 space-y-1" aria-label="{{ __('Мобильная навигация', 'sage') }}">
          @foreach ($navigationMenu as $item)
            @if (empty($item['children']))
              <a href="{{ $item['url'] }}"
                 @click="mobileOpen = false"
                 class="block px-3 py-2.5 rounded-lg text-base font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-light {{ $item['active'] ? 'text-accent-light bg-accent/5 font-semibold' : 'text-white hover:bg-white/5 hover:text-accent-light' }}">
                {{ $item['label'] }}
              </a>
            @else
              @php
                $parentHasDestination = $navParentHasDestination($item);
              @endphp
              <div x-data="{ expanded: false }" class="space-y-1">
                @if ($parentHasDestination)
                  {{-- Родитель — настоящая ссылка, а отдельная 44×44 кнопка
                       раскрывает детей. Первый тап по ссылке не «съедается»:
                       он сразу ведёт на страницу группы, а раскрытие живёт на
                       собственной цели. --}}
                  <div class="flex items-stretch gap-1.5">
                    <a href="{{ $item['url'] }}"
                       id="mnav-link-{{ $item['id'] }}"
                       @click="mobileOpen = false"
                       class="flex flex-1 items-center min-h-11 px-3 py-2.5 rounded-lg text-base font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-light {{ $item['active'] ? 'text-accent-light bg-accent/5 font-semibold' : 'text-white hover:bg-white/5 hover:text-accent-light' }}">
                      {{ $item['label'] }}
                    </a>
                    <button type="button"
                            id="mnav-trigger-{{ $item['id'] }}"
                            @click="expanded = !expanded"
                            :aria-expanded="expanded"
                            aria-haspopup="true"
                            aria-controls="mnav-panel-{{ $item['id'] }}"
                            aria-label="{{ sprintf(__('Показать подменю «%s»', 'sage'), $item['label']) }}"
                            class="inline-flex items-center justify-center min-h-11 min-w-11 rounded-lg text-white/70 transition-colors hover:bg-white/5 hover:text-accent-light focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-light">
                      <x-icon name="chevron-down" class="w-4 h-4 transition-transform duration-200" x-bind:class="expanded ? 'rotate-180 text-accent-light' : 'text-white/60'" aria-hidden="true" />
                    </button>
                  </div>
                @else
                  {{-- Группа-подпись без адреса: весь пункт остаётся кнопкой. --}}
                  <button type="button"
                          id="mnav-trigger-{{ $item['id'] }}"
                          @click="expanded = !expanded"
                          :aria-expanded="expanded"
                          aria-haspopup="true"
                          aria-controls="mnav-panel-{{ $item['id'] }}"
                          class="flex items-center justify-between w-full min-h-11 px-3 py-2.5 rounded-lg text-base font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-light {{ $item['active'] ? 'text-accent-light font-semibold' : 'text-white hover:bg-white/5 hover:text-accent-light' }}">
                    <span>{{ $item['label'] }}</span>
                    <x-icon name="chevron-down" class="w-4 h-4 transition-transform duration-200" x-bind:class="expanded ? 'rotate-180 text-accent-light' : 'text-white/60'" aria-hidden="true" />
                  </button>
                @endif
                <div x-show="expanded"
                     x-cloak
                     x-transition
                     id="mnav-panel-{{ $item['id'] }}"
                     class="pl-4 pr-2 space-y-1 border-l-2 border-accent/40 ml-3">
                  @foreach ($item['children'] as $child)
                    <a href="{{ $child['url'] }}"
                       @click="mobileOpen = false"
                       class="block px-3 py-2.5 rounded-md text-[15px] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-light {{ $child['active'] ? 'text-accent-light font-medium' : 'text-white/85 hover:text-accent-light hover:bg-white/5' }}">
                      {{ $child['label'] }}
                    </a>
                  @endforeach
                </div>
              </div>
            @endif
          @endforeach
        </nav>

        {{-- Города в мобильном меню. Одна кнопка открывает ту же модалку, что и
             десктопный чип (список рендерит Alpine из JSON-блоба). Показывается
             при двух и более городах. --}}
        @if ($cityEnabled)
          <div class="px-4 pb-6">
            <p class="px-3 mb-2 text-xs font-semibold uppercase tracking-wide text-white/50">
              {{ __('Ваш город', 'sage') }}
            </p>
            <button type="button"
                    data-micromodal-trigger="city-modal"
                    @click="mobileOpen = false"
                    aria-haspopup="dialog"
                    aria-expanded="false"
                    class="flex items-center gap-2 w-full min-h-11 px-3 py-2.5 rounded-lg text-[15px] text-white/85 hover:text-accent-light hover:bg-white/5 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-light">
              <x-icon name="map-pin" class="w-4 h-4 opacity-60" aria-hidden="true" />
              <span>{{ $cityTriggerLabel }}</span>
            </button>
          </div>
        @endif
      </div>

      {{-- Drawer Bottom CTA --}}
      <div class="p-5 border-t border-white/10 bg-white/5">
          <x-button href="#appointment" variant="hero" @click="mobileOpen = false" data-micromodal-trigger="appointment-modal" class="w-full justify-center">
          {{ __('Обратный звонок', 'sage') }}
        </x-button>
      </div>

    </div>
  </div>
</header>

{{--
  Микроразметка навигации: schema.org SiteNavigationElement в JSON-LD.

  Формат один на весь сайт — JSON-LD, не микроданные: разметка живёт рядом с
  данными, не «пачкает» интерактивный HTML шапки и не может сломать Alpine.
  Дети вложены через `hasPart` (WebPageElement → CreativeWork), а `url`
  добавляется только для реальных HTTP(S)/относительных адресов: `#`, пустые
  и `tel:`/`mailto:` пропускаются, чтобы в JSON-LD не было пустого `url`.

  ВАЖНО: эта разметка описывает навигацию, но НЕ управляет сайтлинками —
  Яндекс и Google строят их алгоритмически (подробности в отчёте).
--}}
@if (! empty($navigationMenu))
  @php
    $navigationSchemaElements = [];

    foreach ($navigationMenu as $navItem) {
        $element = [
            '@type' => 'SiteNavigationElement',
            'name' => (string) $navItem['label'],
        ];

        $navItemUrl = $navSchemaUrl((string) $navItem['url']);

        if ($navItemUrl !== null) {
            $element['url'] = $navItemUrl;
        }

        if (! empty($navItem['children'])) {
            $element['hasPart'] = array_values(array_map(static function (array $child) use ($navSchemaUrl): array {
                $childElement = [
                    '@type' => 'SiteNavigationElement',
                    'name' => (string) $child['label'],
                ];

                $childUrl = $navSchemaUrl((string) $child['url']);

                if ($childUrl !== null) {
                    $childElement['url'] = $childUrl;
                }

                return $childElement;
            }, $navItem['children']));
        }

        $navigationSchemaElements[] = $element;
    }

    $navigationSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'SiteNavigationElement',
        'name' => __('Основная навигация', 'sage'),
        'hasPart' => $navigationSchemaElements,
    ];
  @endphp
  <script type="application/ld+json">{!! json_encode($navigationSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
