{{--
  Переключатель города: модалка со скроллируемым списком.

  Список городов НЕ печатается в HTML. При сотне городов это ~20 КБ на каждой
  странице, поэтому модалка отдаёт только оболочку, а список по намерению
  (наведение/фокус/клик по триггеру) тянет resources/js/city-modal.js с
  REST-роута `prometey/v1/cities` (см. App\City::registerRestRoute()) — тот же
  приём, что в наркологии.

  Структура и классы — те же, что у модалки обратного звонка
  (partials/appointment-modal.blade.php): Micromodal инициализирован в
  resources/js/appointment-modal.js, триггеры ищутся по
  `data-micromodal-trigger`. Скролл-контейнер `.city-switcher__list` держит
  заголовок на месте при длинном списке (см. resources/css/app.css).

  Строка списка и классы текущего/обычного города живут в шаблоне
  (`<template data-city-row>` + data-атрибуты), JS только клонирует и
  подставляет ссылку с названием.

  Модалка подключается один раз на весь сайт из layouts/app.blade.php, поэтому
  её id есть на каждой странице.
--}}
@php($switcher = $citySwitcher())

@if ($switcher['enabled'])
  <div class="modal micromodal-slide" id="city-modal" aria-hidden="true" data-city-modal>
    <div class="modal__overlay" tabindex="-1" data-micromodal-close>
      <div class="modal__container" role="dialog" aria-modal="true" aria-labelledby="city-modal-title">
        <div class="modal__header">
          <h2 class="modal__title" id="city-modal-title">{{ __('Выберите город', 'sage') }}</h2>

          <button type="button"
                  class="modal__close"
                  data-micromodal-close
                  aria-label="{{ __('Закрыть', 'sage') }}">
            <x-icon name="x" class="h-5 w-5" aria-hidden="true" />
          </button>
        </div>

        <div class="modal__content">
          <ul class="city-switcher__list m-0 -mx-1 list-none space-y-1 p-1"
              data-city-list
              data-city-endpoint="{{ esc_url(rest_url('prometey/v1/cities')) }}"
              data-city-class-current="bg-primary/10 text-primary font-semibold"
              data-city-class-default="text-brand-text hover:bg-primary/5 hover:text-primary"
              aria-busy="true">
            <li class="px-3 py-3 text-[15px] text-brand-text/70">{{ __('Загрузка списка городов…', 'sage') }}</li>
          </ul>

          {{-- Строка списка: классы и иконка остаются в шаблоне, JS только
               клонирует её и подставляет ссылку с названием. --}}
          <template data-city-row>
            <li>
              <a class="flex items-center gap-2 rounded-lg px-3 py-3 text-[15px] leading-snug transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40">
                <x-icon name="map-pin" class="w-4 h-4 opacity-60" aria-hidden="true" />
                <span data-city-name></span>
              </a>
            </li>
          </template>
        </div>
      </div>
    </div>
  </div>
@endif
