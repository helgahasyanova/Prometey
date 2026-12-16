@php($map = $contactsData()['map'])

{{--
  Яндекс.Карта для /kontakty/ и страницы услуги.

  Блок выводится только когда ключ заполнен («Настройки темы → Глобальные»):
  без ключа SDK не инициализируется, и вместо карты ничего не показываем —
  заглушки с адресом и ссылкой больше нет.

  Пока SDK грузится, место держит скелетон. Его снимает
  resources/js/contacts-map.js после успешной инициализации; если карта не
  поднялась (ключ не принят, SDK не загрузился), модуль скрывает блок целиком,
  чтобы на странице не осталось пустой панели.
--}}
@if (! empty($map['key']))
  <section data-map-block class="bg-secondary pb-[50px] lg:pb-[100px]">
    <div class="site-container">
      <div class="relative h-[360px] overflow-hidden rounded-[20px] bg-primary lg:h-[460px]"
           data-yandex-map
           data-map-key="{{ $map['key'] }}"
           data-map-lat="{{ $map['lat'] }}"
           data-map-lng="{{ $map['lng'] }}"
           data-map-zoom="{{ $map['zoom'] }}"
           data-map-title="{{ $map['title'] }}"
           data-map-address="{{ $map['address'] }}">

        <div data-map-skeleton class="absolute inset-0 animate-pulse bg-white/10" aria-hidden="true"></div>
      </div>
    </div>
  </section>
@endif
