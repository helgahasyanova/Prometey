import PhotoSwipe from 'photoswipe';
import PhotoSwipeLightbox from 'photoswipe/lightbox';
import 'photoswipe/style.css';

/**
 * Doctor profile certificate strip.
 *
 * Two jobs:
 *
 * 1. The track is a real horizontal scroll container (overflow-x + CSS
 *    scroll-snap), so touch, trackpad and keyboard scrolling work on their own.
 *    The prev/next buttons only page it by exactly one slide; `scrollBy` clamps
 *    at both ends, which is why the buttons are never disabled (keeping them in
 *    the tab order and their focus ring reachable).
 *
 * 2. Clicking a slide opens PhotoSwipe on the full-size document. The slides are
 *    <a href> elements carrying `data-pswp-width`/`data-pswp-height`, which is
 *    PhotoSwipe's own data contract (see the component's docblock) — the library
 *    then owns the overlay, the loading, the gestures, the keyboard handling and
 *    the focus trap.
 *
 * Both this file and the markup are written without a DOM-ready wrapper, the
 * same way `gallery.js` and `testimonials.js` are: `app.js` is served as a
 * `type="module"` script, which the browser defers until the DOM is parsed.
 */

/**
 * Wire the track's paging buttons.
 *
 * The track is a real scroll container, so `scrollBy` is all the paging needs;
 * it clamps at both ends.
 */
function bindTrackPaging(slider) {
  const track = slider.querySelector('.certificate-slider__track');
  const prev = slider.querySelector('.certificate-slider__prev');
  const next = slider.querySelector('.certificate-slider__next');
  const counter = slider.querySelector('.certificate-slider__counter');

  if (!track || !prev || !next) {
    return;
  }

  const behavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

  const step = () => {
    const slide = track.querySelector('li');

    if (!slide) {
      return track.clientWidth;
    }

    const gap = parseFloat(getComputedStyle(track).columnGap) || 0;

    return slide.getBoundingClientRect().width + gap;
  };

  /**
   * Position indicator («2 / 6»), only present when the caller asked for it.
   *
   * The number is the first fully-visible slide, read straight from the real
   * scroll offset instead of a private slide counter, so it stays correct when
   * the visitor drags, swipes, snaps with the trackpad or pages with the
   * keyboard — not just when the buttons are used. The element ships `hidden`
   * and is revealed here, which is why a visitor without JavaScript sees no
   * counter rather than a frozen «1 / 6».
   */
  const updateCounter = () => {
    if (!counter) {
      return;
    }

    const count = track.querySelectorAll('li').length;
    const width = step() || track.clientWidth;

    if (!count || !width) {
      return;
    }

    const current = Math.min(count, Math.max(1, Math.round(track.scrollLeft / width) + 1));

    counter.textContent = `${current} / ${count}`;
    counter.hidden = false;
  };

  prev.addEventListener('click', () => track.scrollBy({ left: -step(), behavior }));
  next.addEventListener('click', () => track.scrollBy({ left: step(), behavior }));

  // rAF-throttled: `scroll` fires on every frame of an inertia/snap scroll.
  let ticking = false;

  track.addEventListener('scroll', () => {
    if (ticking) {
      return;
    }

    ticking = true;
    window.requestAnimationFrame(() => {
      updateCounter();
      ticking = false;
    });
  }, { passive: true });

  window.addEventListener('resize', updateCounter);

  updateCounter();
}

/**
 * Open the certificates in PhotoSwipe.
 *
 * What the library gives us out of the box is verified against the shipped code
 * (photoswipe@5.4.4, `dist/photoswipe.esm.js`), not assumed:
 *
 * - focus trap — `Keyboard` keeps Tab inside the dialog (`trapFocus`, default
 *   true) and `returnFocus` (default true) puts focus back on the slide we came
 *   from;
 * - Escape closes (`escKey`) and the arrows prev/next (`arrowKeys`);
 * - the close button is a real `<button>` and PhotoSwipe names it from
 *   `closeTitle` (`element.setAttribute('aria-label', …)`);
 * - the root overlay is `role="dialog"` with `tabindex="-1"`, and each slide
 *   holder is `role="group"` + `aria-roledescription="slide"`.
 *
 * Two things it does NOT ship, which are added below and called out as ours:
 *
 * - a caption — there is no `pswp__caption` in the library, so one UI element is
 *   registered and fed from the slide's alt text;
 * - a page scroll lock — PhotoSwipe's overlay is `position: fixed` but nothing
 *   touches `documentElement`, so the page behind can still scroll.
 */
function bindLightbox() {
  const tracks = document.querySelectorAll('.certificate-slider__track');

  if (tracks.length === 0) {
    return;
  }

  const lightbox = new PhotoSwipeLightbox({
    gallery: tracks,
    // One slide per document link; PhotoSwipe's own default matches this too.
    children: 'a',
    pswpModule: PhotoSwipe,
    // PhotoSwipe's built-in controls are labelled in English. The site is
    // Russian-only, and these strings become both the tooltip and the
    // accessible name of each control.
    closeTitle: 'Закрыть просмотр',
    arrowPrevTitle: 'Предыдущий сертификат',
    arrowNextTitle: 'Следующий сертификат',
    zoomTitle: 'Изменить масштаб',
    showAnimationDuration: 0,
    hideAnimationDuration: 0,
    zoomAnimationDuration: 0,
  });

  // Ours, not the library's: the zoomed view is a dialog, so give it a name, and
  // add the caption element that PhotoSwipe has no equivalent of.
  lightbox.on('uiRegister', () => {
    lightbox.pswp.element?.setAttribute('aria-label', 'Просмотр сертификата');

    lightbox.pswp.ui.registerElement({
      name: 'caption',
      order: 9,
      isButton: false,
      appendTo: 'root',
      onInit: (element, pswp) => {
        pswp.on('change', () => {
          // The slide's alt text, which the template already sets to an honest
          // placeholder — never a document title we cannot back up.
          element.textContent = pswp.currSlide?.data?.alt ?? '';
        });
      },
    });
  });

  // Ours, not the library's: PhotoSwipe never locks the page behind the
  // overlay, so scrolling the wheel at the end of a slide moves the page.
  lightbox.on('beforeOpen', () => {
    document.documentElement.style.overflow = 'hidden';
  });

  lightbox.on('close', () => {
    document.documentElement.style.overflow = '';
  });

  lightbox.init();
}

document.querySelectorAll('.certificate-slider').forEach(bindTrackPaging);

bindLightbox();
