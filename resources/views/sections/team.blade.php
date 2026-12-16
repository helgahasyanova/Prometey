@php($block = $team ?? $teamData())@php($isFlush = $flush ?? false)
@php($fallbackMemberUrl = $teamUrl())

{{-- Section 9: clinic specialists.

     Слайдер, а не сетка: 1 слайд на телефоне, 2 на планшете, 3 на десктопе
     (resources/js/team.js — тот же паттерн, что у отзывов: те же модули,
     отступ, правило autoplay для reduced motion и та же логика точек).
     Разметка карточки не менялась — она остаётся в
     components/doctor-card.blade.php, здесь только контейнер слайда.

     Когда врачей меньше, чем влезает в кадр, Swiper сам лочит слайдер и
     скрывает точки (`watchOverflow` + `swiper-pagination-lock`, см. app.css).

     Архив /nashi-sotrudniki/ рисуется отдельным шаблоном-сеткой
     (page-nashi-sotrudniki.blade.php), этот слайдер там не используется.

     Per-page override: `$team` из ACF услуги (бывший layout `employees_list`).
     Врач без ссылки ведёт в общий список «Наши специалисты», а не в пустой href.
     Без override работает $teamData(), как на главной.

     `$flush` (по умолчанию `false`) — opt-in для страницы услуги: блок не
     рисует собственных внешних `py`. Секция фона не имеет, поэтому её `py` —
     невидимый воздух на цвете страницы, который складывался с общим `gap` и
     давал 200px вместо 100px. С `flush` вертикальный ритм принадлежит странице
     целиком (см. single-service.blade.php), а блок самодостаточен по
     горизонтали. Без пропа разметка байт-в-байт прежняя. --}}
<section id="team" @class(['py-[50px] lg:py-[100px]' => ! $isFlush])>
  <div class="site-container">
    <div class="flex flex-col gap-2.5 md:gap-5 lg:gap-[60px]">

      <div class="flex flex-col items-start justify-between gap-6 lg:flex-row lg:items-center">
        <x-section-heading :tag="$block['tag']" :title="$block['title']" align="left" class="lg:max-w-[666px]" />

        <x-button :href="$block['button']['url']" class="shrink-0" data-micromodal-trigger="appointment-modal">
          {{ $block['button']['text'] }}
        </x-button>
      </div>

      <div class="team-swiper swiper w-full">
        <div class="swiper-wrapper">
          {{-- Card markup lives in components/doctor-card.blade.php so this
               section and the /nashi-sotrudniki/ listing cannot drift. --}}
          @foreach ($block['members'] as $member)
            <div class="swiper-slide">
              <x-doctor-card
                :url="($member['url'] ?? '') ?: $fallbackMemberUrl"
                :name="$member['name']"
                :role="$member['role']"
                :image="$member['photo']" />
            </div>
          @endforeach
        </div>

        <div class="team-swiper__pagination swiper-pagination"></div>
      </div>

    </div>
  </div>
</section>
