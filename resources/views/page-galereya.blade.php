@extends('layouts.app')

{{--
  Photo gallery page, picked up automatically for the WP Page with slug
  `galereya` (/galereya/). Shows every photo from $galleryData() — the same list
  the homepage slider reads — so the gallery never drifts from the home block.
  Order mirrors the rest of the theme: page hero → photo grid → CTA band.

  Каждый кадр — ссылка `a` с `data-pswp-width`/`data-pswp-height` и
  полноразмерным `href` (контракт PhotoSwipe, см. resources/js/gallery.js):
  сетка открывается в том же лайтбоксе, что и слайдер главной. Класс
  `gallery-grid` — точка входа для библиотеки; без JS ссылка открывает
  исходный файл самостоятельно.
--}}
@section('content')
  @php($gallery = $galleryData())

  <div class="bg-secondary">
    <x-page-hero :title="$gallery['page_title']" :breadcrumbs="$gallery['breadcrumbs']" />

    <section class="px-0 pb-[50px] lg:pb-[100px]">
      <div class="site-container">
        <div class="gallery-grid grid grid-cols-1 gap-[30px] sm:grid-cols-2 lg:grid-cols-3">
          @foreach ($gallery['items'] as $item)
            @php($zoomable = ! empty($item['full']) && ! empty($item['width']) && ! empty($item['height']))

            <figure class="m-0 overflow-hidden rounded-[20px]">
              @if ($zoomable)
                <a href="{{ $item['full'] }}"
                   class="block focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent-ink"
                   data-pswp-width="{{ $item['width'] }}"
                   data-pswp-height="{{ $item['height'] }}">
                  <x-img src="{{ $item['image'] }}"
                       alt="{{ $item['alt'] }}"
                       class="aspect-[4/3] w-full object-cover transition-transform duration-500 hover:scale-105"
                       width="407"
                       height="305"
                       loading="lazy"
                         sizes="third" />
                </a>
              @else
                <x-img src="{{ $item['image'] }}"
                     alt="{{ $item['alt'] }}"
                     class="aspect-[4/3] w-full object-cover transition-transform duration-500 hover:scale-105"
                     width="407"
                     height="305"
                     loading="lazy"
                       sizes="third" />
              @endif
            </figure>
          @endforeach
        </div>
      </div>
    </section>

    @include('sections.cta-band')
  </div>
@endsection
