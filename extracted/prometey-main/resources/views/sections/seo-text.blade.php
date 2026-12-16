@php($service = $serviceData())
@php($block = $service['seo'] ?? [])

{{-- «SEO-текст» — длинная статья для поисковой выдачи в конце страницы услуги.
     Единственный блок страницы без hardcoded-фолбэка: контент живёт только в
     ACF (`service_seo_content` и необязательный `service_seo_title` из вкладки
     «SEO-текст»). Пусто -> блок скрыт.

     Текст показывается свёрнутым: viewport обрезается по высоте, снизу —
     градиент в фон страницы и кнопка «Показать текст». Если текст короче
     лимита, кнопка не показывается вовсе. И обрезку, и кнопку включает только
     resources/js/seo-text.js (классы `is-collapsible` / `is-expanded`):
     без JS текст просто виден целиком — кнопка спрятана в CSS.

     Разметку тела пишет визуальный редактор, поэтому она печатается без
     экранирования через wp_kses_post() (как у service-intro), а элементы
     стилизуются классом `.seo-text__body` в app.css. --}}
@if (! blank($block))
  {{-- Свой `.site-container` и никаких внешних `py`: вертикальный ритм
       приходит от `gap` страницы (single-service.blade.php). --}}
  <section class="site-container flex flex-col gap-8" data-seo-text>
    @if (! empty($block['title']))
      <x-section-heading :title="$block['title']" align="left" />
    @endif

    <div class="seo-text" data-seo-text-root>
      <div class="seo-text__viewport">
        <div class="seo-text__body" data-seo-text-content>
          {!! wp_kses_post($block['content']) !!}
        </div>

        <div class="seo-text__fade" aria-hidden="true"></div>
      </div>

      <button type="button"
              class="seo-text__toggle"
              data-seo-text-toggle
              aria-expanded="false">
        <span data-seo-text-label>Показать текст</span>
        <span class="seo-text__icon" aria-hidden="true">
          <x-icon name="chevron-down" class="h-5 w-5" />
        </span>
      </button>
    </div>
  </section>
@endif
