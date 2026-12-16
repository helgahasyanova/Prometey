import Swiper from 'swiper';
import { Autoplay, Pagination } from 'swiper/modules';
import 'swiper/css';

/**
 * Testimonials slider: 1 slide on phones, 2 on tablets, 3 on desktop.
 * Autoplay is disabled for visitors who ask for reduced motion.
 *
 * `watchOverflow` is set explicitly although it is Swiper's default: it is what
 * locks the slider and tags the pagination with `swiper-pagination-lock` when
 * every review already fits on screen, so no useless dots are rendered (the
 * rule that hides them lives in app.css, which ships no pagination CSS).
 */
const slider = document.querySelector('.testimonials-swiper');

if (slider) {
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
      el: slider.querySelector('.testimonials-swiper__pagination'),
      clickable: true,
    },
    breakpoints: {
      768: { slidesPerView: 2 },
      1024: { slidesPerView: 3 },
    },
  });
}
