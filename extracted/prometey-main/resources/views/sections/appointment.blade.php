@php($block = $appointment ?? $appointmentData())@php($isDarkTone = ($tone ?? 'light') === 'dark')@php($isInset = $inset ?? false)

{{-- Section 8: appointment form. Markup + client-side validation only.

     Per-page override: `$appointment` из ACF услуги (бывший layout `form`) —
     заголовок, описание и фото. Часы работы остаются общими: они не зависят
     от услуги. Без override работает $appointmentData(), как на главной.

     Фон — тоже per-inclusion: `$tone` = 'light' (по умолчанию) или 'dark'.
     Разметка одна, переключаются только классы, поэтому блок не может
     «разъехаться» между главной и страницей услуги.

     Все три `@php`-директивы стоят на одной строке намеренно: каждая строка с
     `@php(...)` компилируется в открывающий PHP-тег и оставляет после себя
     перевод строки, который попадает в HTML. Главная включается без `$tone` и
     без `$inset`, и её разметка должна остаться байт-в-байт прежней, поэтому
     новые установки `$isDarkTone` и `$isInset` делят строку с существующей, а
     не добавляют свои.

     `$inset` (по умолчанию `false`) — отдельный от `$tone` opt-in: на странице
     услуги полоса рисуется панелью с отступом 20px по бокам и скруглением
     `rounded-[30px]` — та же геометрия, что у верхней панели `x-page-hero`.
     Классы ложатся на саму секцию, без вложенной обёртки, поэтому внутренний
     `py` остаётся на месте и вертикальный ритм страницы не меняется. Цвет
     панели по-прежнему берётся из `$tone`, так что тёмная тема и её контрасты
     не затрагиваются.

     Зачем тёмный вариант. На главной секция стоит среди блоков другого цвета,
     и `bg-secondary` читается как её собственный фон. На странице услуги весь
     body уже `bg-secondary` (см. single-service.blade.php), поэтому полоса
     формы растворялась в странице. Тёмная полоса `bg-primary` (#302645 — тот
     же токен, что у отзывов и тёмных панелей) возвращает блоку границу. Белые
     поля формы при этом уже не «белое на белом»: на тёмной подложке они
     читаются как осознанные элементы. Белый фон вместо тёмного не годится —
     это ровно та же потеря границы, только с другой стороны.

     Тексты на тёмном берут те же on-dark значения, что уже использует
     CTA-баннер (`text-white` / `text-white/80`), а не новые.

     Фокус. Ринг рисуется СНАРУЖИ поля, то есть ложится на фон секции, поэтому
     `focus:ring-primary/20` на `bg-primary` не виден — на тёмной берём
     `focus:ring-accent-light` (тот же on-dark акцент, что у ссылок в шапке).
     `focus:border-primary` остаётся в обоих тонах: граница поля лежит на его
     собственной белой заливке и от цвета секции не зависит.

     Кнопка. Дефолтный вариант (`header`) на ховере заливает кнопку
     `bg-primary` — на тёмной полосе это тот же цвет, и кнопка исчезает в
     фоне. Поэтому в тёмном тоне берём `hero`: у него пузырь ховера белый,
     как на тёмных панелях главной и в CTA-баннере. В покое варианты
     одинаковы (`bg-accent text-primary`), отличается только ховер.

     Фото-карточка часов. Её нижний градиент гасит фото в `primary/80`, что на
     `bg-primary` сливается с полосой — карточка теряет нижнюю границу. На
     тёмной добавляем ей волосяной ринг `ring-1 ring-white/20` (из той же
     семьи, что `border-white/20` у других тёмных карточек): фото остаётся
     фоном, а карточка — приподнятой карточкой, а не «тёмным прямоугольником».
     Градиент не трогаем: он нужен белым подписям часов. --}}
<section id="appointment" @class([
  $isDarkTone ? 'bg-primary' : 'bg-secondary',
  'py-[50px] lg:py-[100px]',
  'mx-0 overflow-hidden rounded-none sm:mx-5 sm:rounded-[30px]' => $isInset,
])>
  <div class="site-container">
    <div class="grid grid-cols-1 items-stretch gap-10 lg:grid-cols-2 lg:gap-[30px]">

      {{-- Left column: copy + form --}}
      <div class="flex flex-col justify-center">
        <h2 class="text-[26px] font-semibold leading-[1.2] {{ $isDarkTone ? 'text-white' : 'text-brand-heading' }} md:text-[36px] lg:text-[46px]">
          {!! $block['title'] !!}
        </h2>

        <p class="mt-4 max-w-[630px] text-base leading-[1.6] {{ $isDarkTone ? 'text-white/80' : 'text-brand-text' }}">
          {{ $block['description'] }}
        </p>

        <form class="mt-8"
              x-data="{ name: '', phone: '', comment: '' }"
              novalidate data-lead-form>
    <input type="hidden" name="action" value="prometey_lead">
    <input type="hidden" name="nonce" value="{{ wp_create_nonce('prometey_lead') }}">
    <input type="text" name="prometey_hp" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

          <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
              <label for="appointment-name" class="sr-only">{{ __('Ваше имя', 'sage') }}</label>
              <input id="appointment-name"
                     x-ref="name"
                     type="text"
                     x-model="name"
                     placeholder="{{ __('Ваше имя', 'sage') }}"
                     class="h-[60px] w-full rounded-[12px] border border-field-border bg-white px-5 text-base text-brand-text transition-colors placeholder:text-field-placeholder focus:border-primary focus:ring-2 {{ $isDarkTone ? 'focus:ring-accent-light' : 'focus:ring-primary/20' }} focus:outline-none">
            </div>

            <div>
              <label for="appointment-phone" class="sr-only">{{ __('Телефон', 'sage') }}</label>
              <input id="appointment-phone"
                     x-ref="phone"
                     type="tel"
                     x-model="phone"
                     placeholder="+7 (___) ___-__-__"
                     class="h-[60px] w-full rounded-[12px] border border-field-border bg-white px-5 text-base text-brand-text transition-colors placeholder:text-field-placeholder focus:border-primary focus:ring-2 {{ $isDarkTone ? 'focus:ring-accent-light' : 'focus:ring-primary/20' }} focus:outline-none">
            </div>

            <div class="sm:col-span-2">
              <label for="appointment-comment" class="sr-only">{{ __('Комментарий', 'sage') }}</label>
              <textarea id="appointment-comment"
                        x-model="comment"
                        rows="3"
                        placeholder="{{ __('Кратко опишите ситуацию (необязательно)', 'sage') }}"
                        class="w-full rounded-[12px] border border-field-border bg-white px-5 py-4 text-base text-brand-text transition-colors placeholder:text-field-placeholder focus:border-primary focus:ring-2 {{ $isDarkTone ? 'focus:ring-accent-light' : 'focus:ring-primary/20' }} focus:outline-none"></textarea>
            </div>

            <div class="sm:col-span-2">
              <x-button type="submit" :variant="$isDarkTone ? 'hero' : 'header'">
                {{ $block['button_text'] ?? __('Записаться на приём', 'sage') }}
              </x-button>

              <p class="mt-4 text-sm leading-[1.5] {{ $isDarkTone ? 'text-white/80' : 'text-brand-text' }}">
                {{ __('Нажимая кнопку, вы соглашаетесь с политикой обработки персональных данных.', 'sage') }}
              </p>
            </div>
          </div>

        </form>
      </div>

      {{-- Right column: opening hours over the clinic photo --}}
      <div @class([
             'relative flex min-h-[260px] flex-col justify-end overflow-hidden rounded-[20px] bg-cover bg-center p-5 lg:min-h-[440px] lg:p-[30px]',
             // Ринг — только на тёмной полосе: на светлой карточка и так
             // отделена от фона, обводка ей не нужна (и главная остаётся
             // байт-в-байт прежней).
             'ring-1 ring-white/20' => $isDarkTone,
           ])
           > <x-img src="{{ $block['image'] }}" sizes="full" alt="" class="absolute inset-0 h-full w-full object-cover" />">

        {{-- Bottom gradient, like the reference: transparent -> primary at 80% --}}
        <div class="absolute inset-0 bg-linear-to-b from-transparent from-[37%] to-primary/80" aria-hidden="true"></div>

        <div class="relative z-10 flex items-start gap-[15px] lg:gap-5">
          <span class="flex h-[55px] w-[55px] shrink-0 items-center justify-center rounded-[10px] bg-white text-accent-ink">
            <x-icon name="clock" class="h-[35px] w-[35px]" />
          </span>

          <div>
            <p class="m-0 mb-1 text-base font-semibold text-white">{{ $block['hours_title'] }}</p>
            <ul class="m-0 list-none space-y-0.5 p-0">
              @foreach ($block['hours'] as $hours)
                <li class="text-base leading-[1.6] text-white">{{ $hours }}</li>
              @endforeach
            </ul>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>
