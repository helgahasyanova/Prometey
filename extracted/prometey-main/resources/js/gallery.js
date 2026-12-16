import Swiper from 'swiper';
import { Autoplay, Pagination } from 'swiper/modules';
import 'swiper/css';
import PhotoSwipe from 'photoswipe';
import PhotoSwipeLightbox from 'photoswipe/lightbox';
import 'photoswipe/style.css';

/**
 * Photo gallery: the Swiper slider on the homepage (and on a service page, where
 * the ACF photos override the shared set) plus the PhotoSwipe lightbox that both
 * that slider and the /galereya/ grid open their photos into.
 *
 * Both jobs live here because both are "the gallery": the same composer
 * (galleryData() / serviceAcfData()) feeds the two renders, and neither one is
 * loaded without the other.
 *
 * Reduced motion is read once per job the same way gallery.js's siblings do it:
 * the slider loses autoplay.
 *
 * Written without a DOM-ready wrapper, like `testimonials.js` and
 * `certificates.js`: `app.js` is served as `type="module"`, which the browser
 * defers until the DOM is parsed.
 */
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

/**
 * Homepage photo gallery slider: 1 slide on phones, 2 on tablets, 3 on desktop.
 * Autoplay is disabled for visitors who ask for reduced motion.
 *
 * `watchOverflow` is set explicitly even though it is Swiper's own default: when
 * every slide already fits at the current slidesPerView, Swiper locks itself and
 * tags the pagination element with `swiper-pagination-lock`, which is what hides
 * the dots (see app.css — this stylesheet deliberately ships no pagination CSS
 * of its own). Without it a 3-photo gallery would show three pointless dots.
 */
const slider = document.querySelector('.gallery-swiper');

if (slider) {
  new Swiper(slider, {
    modules: [Autoplay, Pagination],
    slidesPerView: 1,
    spaceBetween: 30,
    rewind: true,
    grabCursor: true,
    watchOverflow: true,
    autoplay: reduceMotion.matches ? false : { delay: 5000, disableOnInteraction: false },
    pagination: {
      el: slider.querySelector('.gallery-swiper__pagination'),
      clickable: true,
    },
    breakpoints: {
      768: { slidesPerView: 2 },
      1024: { slidesPerView: 3 },
    },
  });
}

/**
 * Full-size photo viewer (PhotoSwipe 5.4.4).
 *
 * The slides are the markup's job, not this file's: each one is an `<a>` whose
 * `href` is the full-size file and whose `data-pswp-width`/`data-pswp-height`
 * are that file's intrinsic pixels. That is PhotoSwipe's own data contract, and
 * it is what lets a click open the right photo without any JS-side mapping.
 *
 * Both galleries are passed in one instance: PhotoSwipe scopes a click to the
 * gallery element it happened in, so the homepage swiper and the /galereya/
 * grid stay separate sets of photos even if a page ever renders both.
 *
 * What the library already owns and is therefore not re-implemented here:
 * focus trap + focus return, Escape/arrow keys, and the labelled close button.
 *
 * Two things it does not ship, and which are added on purpose:
 * - a name for the dialog — PhotoSwipe's root is `role="dialog"`, so an
 *   unlabelled one is a dead end for screen readers;
 * - a page scroll lock — the overlay is `position: fixed` but nothing touches
 *   `documentElement`, so scrolling past the end of a photo would move the page
 *   behind it. The certificate strip has the same fix for the same reason.
 *
 * Deliberately NOT carried over from certificates.js: its caption strip (these
 * are clinic photos with placeholder alt text, not titled documents, so a
 * caption would only repeat «Фотография центра» over the image).
 */
function bindLightbox() {
  const galleries = document.querySelectorAll('.gallery-swiper, .gallery-grid');

  if (galleries.length === 0) {
    return;
  }

  const lightbox = new PhotoSwipeLightbox({
    gallery: galleries,
    // Only the wrapped slides are links; the pagination dots are not.
    children: 'a[data-pswp-width]',
    pswpModule: PhotoSwipe,
    // The library's controls default to English names; the site is Russian-only.
    closeTitle: 'Закрыть просмотр',
    arrowPrevTitle: 'Предыдущее фото',
    arrowNextTitle: 'Следующее фото',
    zoomTitle: 'Изменить масштаб',
    showAnimationDuration: 0,
    hideAnimationDuration: 0,
    zoomAnimationDuration: 0,
  });

  lightbox.on('uiRegister', () => {
    lightbox.pswp.element?.setAttribute('aria-label', 'Просмотр фотографии');
  });

  lightbox.on('beforeOpen', () => {
    document.documentElement.style.overflow = 'hidden';
  });

  lightbox.on('close', () => {
    document.documentElement.style.overflow = '';
  });

  lightbox.init();
}

bindLightbox();
