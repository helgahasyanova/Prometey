@php($service = $serviceData())
@php($block = $service['intro'] ?? [])

{{-- Введение: текст из визуального редактора и фото справа.
     Аудитория: обе — задаёт контекст услуги до остальных блоков.

     Текст — одно ACF-поле `service_intro_content` (wysiwyg), поэтому абзацы,
     подводка «Почему обращаются к нам:» и маркированный список приходят
     готовым HTML и печатаются как есть. Раньше это были три поля, которые
     шаблон собирал вручную (абзацы + отдельная подводка + список плашек
     `bg-primary`); плашек и отдельного элемента под подводку больше нет —
     состав текста задаёт редактор, включая случай «списка нет вовсе».

     `wp_kses_post()` — единственная точка санитайза: значение печатается без
     экранирования, поэтому недоверенная разметка из редактора отсекается
     здесь, на выходе. Оформление этого HTML — в app.css (`.service-intro__content`),
     а не утилитами Tailwind: разметку пишет редактор, и навесить классы на
     каждый её тег шаблон не может.

     Раскладка: две равные колонки, текст слева, фото справа (при контейнере
     1300px и зазоре 60px это ~604px на колонку). На узких экранах колонки
     разворачиваются в один столбец в порядке исходной страницы — сначала
     текст, затем фото. Блок self-hiding: нужен текст, фото или ссылка.

     Необязательный заголовок блока (`$block['title']`) стоит НАД сеткой:
     сначала заголовок, затем сетка «текст + фото» с `gap-8` между ними — тем
     же зазором «заголовок → контент», что у offers/process/tariffs/faq.
     Раньше шапка была элементом сетки с `lg:col-span-2`, и отступ под ней
     задавал колоночный зазор сетки (`lg:gap-[60px]`), то есть он вдвое
     превышал ритм остальных блоков страницы.

     Заголовок рендерится через общий `x-section-heading` — как у остальных
     блоков страницы, поэтому типографика совпадает. Без `tag`: надзаголовка
     («eyebrow») у вступления не было и не должно появиться. Компонент всегда
     выводит свой враппер, поэтому вызов обёрнут в `@if`: пустая шапка не
     должна ни рисовать пустой `div`, ни занимать место (то есть добавлять
     лишний вертикальный зазор). --}}
@if (! blank($block))
  <section class="site-container flex flex-col gap-8">
    @if (! empty($block['title']))
      <x-section-heading :title="$block['title']" align="left" />
    @endif

    <div class="grid grid-cols-1 gap-[30px] lg:grid-cols-2 lg:items-center lg:gap-[60px]">
      <div class="flex flex-col gap-[30px]">
        @if (! empty($block['content']))
          <div class="service-intro__content">
            {!! wp_kses_post($block['content']) !!}
          </div>
        @endif

        @if (! empty($block['link']['text']) && ! empty($block['link']['url']))
          <x-button href="{{ $block['link']['url'] }}" class="self-start">
            {{ $block['link']['text'] }}
          </x-button>
        @endif
      </div>

      @if (! empty($block['image']))
        <div class="relative aspect-[4/3] overflow-hidden rounded-[20px]">
          <x-img src="{{ $block['image'] }}"
               alt="{{ $block['image_alt'] ?? '' }}"
               class="absolute inset-0 h-full w-full object-cover"
               loading="lazy"
                 sizes="half" />
        </div>
      @endif
    </div>
  </section>
@endif
