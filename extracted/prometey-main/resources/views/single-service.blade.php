@extends('layouts.app')

@section('content')
  @php($service = $serviceData())

  {{-- Плюс карта в конце: исходная страница заканчивается блоком «Наши
       контакты», а contacts-map уже умеет и Яндекс-карту, и фолбэк с адресом.
       Тот же партиал включён на /kontakty/. --}}
  <div class="bg-secondary">
    <div class="flex flex-col gap-[50px] lg:gap-[100px]">
      {{-- Hero — единственный блок из двух корневых узлов (панель + фото),
           поэтому обёрнут в нейтральный `div`, чтобы быть одним flex-item. --}}
      <div>@include('sections.service-hero')</div>

      @include('sections.service-intro')
      @include('sections.service-offers')
      @include('sections.service-process')

      {{-- Полоса формы: full-bleed, свой `bg-primary` и свой внутренний `py`. --}}
      @include('sections.appointment', ['appointment' => $service['appointment'] ?? null, 'tone' => 'dark', 'inset' => true])

      @include('sections.service-tariffs')
      @include('sections.gallery', ['gallery' => $service['gallery'] ?? null, 'inset' => true])
      @include('sections.testimonials', ['testimonials' => $service['testimonials'] ?? null, 'inset' => true])
      @include('sections.team', ['team' => $service['team'] ?? null, 'flush' => true])
      @include('sections.service-faq', ['faq' => $service['faq'] ?? null])
      {{-- SEO-текст для поисковой выдачи. Сам скрывается, пока поле пусто. --}}
      @include('sections.seo-text')
      @include('sections.cta-band', ['banner' => $service['banner'] ?? null, 'flush' => true])
      @include('sections.contact-bar', ['flush' => true])
      @include('sections.contacts-map')
    </div>
  </div>

  {{-- SDK карты живёт отдельным входом (как на /kontakty/), чтобы не попадать
       в общий app.js: он подтягивается только на страницах с картой. --}}
  @vite('resources/js/contacts-map.js')
@endsection
