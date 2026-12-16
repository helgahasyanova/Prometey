{{--
  «Наши специалисты» на странице «О центре».

  Список НЕ дублируется: врачи — записи CPT «Сотрудники» (`doctor`), а карточки
  отдаёт App::teamData() — тот же источник, что у главной, страницы услуги и
  /nashi-sotrudniki/. Портрет — миниатюра записи, ссылка — её пермалинк, поэтому
  добавление врача в админке сразу отражается и здесь.

  Правятся только шапка и описание (вкладка «Наши специалисты» группы «Содержимое
  страницы «О центре»»); сам список — в разделе «Сотрудники».

  Почему слайдер, а не сетка. Раньше здесь был обычный grid, хотя на главной и
  на странице услуги тот же список рисует `sections/team.blade.php` слайдером —
  блоки «Наши специалисты» выглядели по-разному в разных местах сайта. Заказчик это
  заметил, поэтому разметка приведена к тому же паттерну: контейнер
  `.team-swiper swiper`, `.swiper-wrapper`, по одному `.swiper-slide` на карточку
  и `.team-swiper__pagination`. Слайдер уже обслуживает `resources/js/team.js`,
  а правила точек лежат в `resources/css/app.css` — ни нового JS, ни новых
  стилей не добавлено. Карточка остаётся общей `x-doctor-card`.
--}}
@php
    $acf = static fn (string $key) => \App\CityOverrides::value($key);

    $teamTitle = trim((string) $acf('about_team_title')) ?: __('Наши специалисты', 'sage');
    $teamText = trim((string) $acf('about_team_text')) ?: __('Наши специалисты умеют сочетать теплоту и профессионализм. Их квалификацию подтверждают годы практики, официальные документы и признательность пациентов.', 'sage');

    $memberUrl = $teamUrl();
    $members = $teamData()['members'];
@endphp

<section class="bg-brand-bg py-[50px] lg:py-[100px]">
  <div class="site-container">
    <x-section-heading :title="$teamTitle" align="left" />

    @if ($teamText)
      <p class="mt-4 max-w-[820px] text-base leading-[1.7] text-brand-text lg:text-lg">{{ $teamText }}</p>
    @endif

    <div class="team-swiper swiper mt-8 w-full lg:mt-12">
      <div class="swiper-wrapper">
        @foreach ($members as $member)
          <div class="swiper-slide">
            <x-doctor-card
              heading="h3"
              :url="($member['url'] ?? '') ?: $memberUrl"
              :name="$member['name']"
              :role="$member['role'] ?? null"
              :image="$member['photo'] ?? null" />
          </div>
        @endforeach
      </div>

      <div class="team-swiper__pagination swiper-pagination"></div>
    </div>
  </div>
</section>
