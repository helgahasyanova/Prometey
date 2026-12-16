@extends('layouts.app')

{{--
  Страница «О центре», которую Sage подхватывает по слагу `about` (/about/).
  Мета `_wp_page_template` не задаётся: тема полагается на имя файла, как у
  page-kontakty.blade.php и page-galereya.blade.php.

  Порядок блоков повторяет исходную prometey.clinic/about/: крошки и H1 →
  вступление с кнопкой «Связаться с нами» → «Сертификаты и лицензии» →
  «Фото нашей клиники» → «Отзывы о нашей клинике» → «Наши специалисты» → текст о
  трёх опорах → «Вопрос-ответ» → «Наши контакты» → карта → финальный
  CTA-баннер.

  Ничего не дублируется: фото, отзывы, контакты и CTA — те же сквозные блоки,
  что и на главной (App\Blocks, переопределяются на странице/в городе/глобально),
  врачи — записи CPT «Сотрудники» через App::teamData(),
  документы — общий блок «Документы».
  тексты страницы (вступление, три опоры, вопросы) лежат в ACF-группе
  «Содержимое страницы «О центре»» (см. app/Fields/about-fields.php).
--}}
@section('content')
  @php($breadcrumbs = [
    ['label' => __('Главная', 'sage'), 'url' => home_url('/')],
    ['label' => __('О центре реабилитации', 'sage')],
  ])

  <div class="bg-secondary">
    <x-page-hero :title="__('О центре реабилитации', 'sage')" :breadcrumbs="$breadcrumbs" />

    {{-- Вступление: абзацы + кнопка «Связаться с нами» (открывает форму записи). --}}
    @include('sections.about-intro')

    @include('sections.documents')

    {{-- Сквозные блоки: фото, отзывы. --}}
    @include('sections.gallery')
    @include('sections.testimonials')

    {{-- Специалисты из CPT «Сотрудники». --}}
    @include('sections.about-team')

    {{-- Текст о трёх опорах, затем вопросы. --}}
    @include('sections.about-pillars')
    @include('sections.about-faq')

    {{-- Контакты, карта и финальный CTA-баннер — общие секции темы.
         contacts-map переиспользуется с /kontakty/ и /uslugi/*: он берёт
         адрес и координаты из той же цепочки, что и contacts-info, поэтому
         адрес здесь не дублируется. --}}
    @include('sections.contacts-info')
    @include('sections.contacts-map')
    @include('sections.cta-band')
  </div>

  {{-- SDK Яндекс-карты живёт отдельным входом (как на /kontakty/), чтобы не
       попадать в общий app.js: он подтягивается только на страницах с картой. --}}
  @vite('resources/js/contacts-map.js')
@endsection
