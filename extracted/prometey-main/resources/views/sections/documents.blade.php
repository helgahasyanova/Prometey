{{--
  Общий блок «Документы (лицензии и сертификаты)».

  Блок стоит на странице «О центре» и выводит полный список документов.
  Список читается по обычной цепочке App\Blocks (страница → город → глобально),
  поэтому документы заполняются ОДИН раз — на самой странице или в
  «Глобальных блоках» (вкладка «Документы»).

  ПОЧЕМУ ЗАГЛУШКИ, А НЕ ПУСТОТА. Реальных сканов у темы нет — публиковать
  выдуманные «лицензии» нельзя. Пока повторитель пуст, блок честно рисует
  шесть нейтральных заглушек темы (certificate-placeholder-*.svg) и подпись,
  что именно нужно загрузить; это и есть структура страницы без подделки
  документов. Как только в повторителе появятся строки с изображениями,
  заглушки исчезают, а подпись пропадает.

  Документы выводятся общим слайдером `<x-certificate-slider>` — тем же
  компонентом, что и «Дипломы и сертификаты» в карточке врача. Это готовый
  паттерн темы: нативная scroll-snap лента (`overflow-x-auto` + `snap-x`) без
  новых зависимостей, с кнопками «назад/вперёд», счётчиком позиции и
  свайпом на тач-экранах. Увеличение по клику — PhotoSwipe через
  resources/js/certificates.js: он уже вешает лайтбокс на трек
  `.certificate-slider__track`, поэтому дублировать его здесь не нужно, а
  `data-pswp-width`/`data-pswp-height` (размеры исходника) задаёт сам
  компонент — без них PhotoSwipe открывает кадр схлопнутым.

  `tone="light"` — потому что блок стоит на светлом `bg-secondary`; у карточки
  врача фон тёмный, и там остаётся прежний `tone="dark"` по умолчанию.

  Значения по умолчанию читаются здесь же, внутри блочной PHP-директивы, а не
  отдельными инлайновыми директивами: компилятор Blade ищет БЛОК по паре
  открывающей и закрывающей PHP-директив и, встретив инлайновую раньше блока,
  связал бы её с закрывающей — блок не скомпилировался бы. Один вид директивы
  на файл — не стилистика, а требование компилятора.
--}}
@php
    $limit = $limit ?? null;
    $withHeading = $withHeading ?? true;

    $docTag = \App\Blocks::text('block_documents_tag', __('ЛИЦЕНЗИИ И СЕРТИФИКАТЫ', 'sage'));
    $docTitle = \App\Blocks::text('block_documents_title', html_entity_decode(__('Сертификаты и лицензии', 'sage'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

    $documents = [];

    foreach (\App\Blocks::rows('block_documents_items') as $row) {
        $value = $row['image'] ?? 0;
        $id = is_array($value) ? (int) ($value['ID'] ?? $value['id'] ?? 0) : (int) $value;

        if (! $id) {
            continue;
        }

        $thumb = wp_get_attachment_image_src($id, 'large');
        $full = wp_get_attachment_image_src($id, 'full');

        if (! $thumb || ! $full) {
            continue;
        }

        $documents[] = [
            'image' => $thumb[0],
            'full' => $full[0],
            'width' => (int) $full[1],
            'height' => (int) $full[2],
            'alt' => trim((string) ($row['title'] ?? '')) ?: __('Документ клиники «Прометей»', 'sage'),
            'placeholder' => false,
        ];
    }

    if ($limit) {
        $documents = array_slice($documents, 0, (int) $limit);
    }
@endphp

@if ($documents)
<section class="py-[50px] lg:py-[100px]">
  <div class="site-container">
    @if ($withHeading)
      <x-section-heading :tag="$docTag" :title="$docTitle" />
    @endif

    <div class="mt-8 lg:mt-12">
      <x-certificate-slider
        :items="$documents"
        tone="light"
        :show-counter="true"
        :slides-per-view="3"
        :aria-label="__('Сертификаты и лицензии клиники «Прометей»', 'sage')" />
    </div>
  </div>
</section>
@endif
