import Swiper from 'swiper';
import { Autoplay, Pagination } from 'swiper/modules';
import 'swiper/css';

/**
 * Doctors slider: 1 slide on phones, 2 on tablets, 3 on desktop.
 *
 * Same shape as `testimonials.js` on purpose — the two blocks are the same
 * component in the design (heading + button, then a row of cards), so they share
 * breakpoints, spacing, autoplay delay and the reduced-motion rule instead of
 * drifting apart. The card itself is unchanged
 * (components/doctor-card.blade.php); only the wrapper became a slide.
 *
 * `watchOverflow` is set explicitly although it is Swiper's default: it is what
 * locks the slider and tags the pagination with `swiper-pagination-lock` when
 * all doctors already fit on screen, so no dots are rendered for a row that has
 * nothing to page through (app.css carries the rule that hides them).
 *
 * `querySelectorAll` + a loop, not `querySelector`: the same markup now lives on
 * more than one page (the homepage, a service page and /about/), and a single
 * `querySelector('.team-swiper')` would bind only the FIRST slider on a document
 * and silently leave any second one as a static row. A page can legitimately
 * stack two team sections (e.g. a city/service override next to the page
 * section), and each needs its own instance with its own pagination element —
 * hence the per-element `slider.querySelector('.team-swiper__pagination')`.
 * The configuration itself is unchanged.
 *
 * No DOM-ready wrapper, like the other sliders: `app.js` is a deferred module.
 */
document.querySelectorAll('.team-swiper').forEach((slider) => {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  new Swiper(slider, {
    modules: [Autoplay, Pagination],
    slidesPerView: 1,
    spaceBetween: 30,
    rewind: true,
    grabCursor: true,
    watchOverflow: true,
    autoplay: reduceMotion.matches ? false : { delay: 5000, disableOnInteraction: false },
    pagination: {
      el: slider.querySelector('.team-swiper__pagination'),
      clickable: true,
    },
    breakpoints: {
      768: { slidesPerView: 2 },
      1024: { slidesPerView: 3 },
    },
  });
});
