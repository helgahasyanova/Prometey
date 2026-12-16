/**
 * SEO text block on the service page: collapses the long-form text and drives
 * the «Показать / Скрыть» toggle.
 *
 * The collapsed height lives in app.css
 * (`.seo-text.is-collapsible:not(.is-expanded) .seo-text__viewport`); the
 * constant below must match it, because it is what decides whether the toggle
 * is needed at all. A text shorter than the limit gets neither the clip nor the
 * button: `is-collapsible` is never added and the block renders as plain text.
 *
 * A ResizeObserver on the content rather than a window resize listener: the
 * same text grows taller on a narrow screen, which can change whether the
 * toggle is needed, and observing the content catches font swaps as well.
 *
 * Written without a DOM-ready wrapper, like testimonials.js and gallery.js:
 * app.js is served as type="module", which the browser defers until the DOM is
 * parsed.
 */
const SEO_TEXT_COLLAPSED_HEIGHT = 390;

document.querySelectorAll('[data-seo-text]').forEach((section) => {
  const root = section.querySelector('[data-seo-text-root]');
  const content = section.querySelector('[data-seo-text-content]');
  const toggle = section.querySelector('[data-seo-text-toggle]');
  const label = section.querySelector('[data-seo-text-label]');

  if (!root || !content || !toggle || !label) {
    return;
  }

  let isExpanded = false;

  const syncState = () => {
    const needsToggle = content.scrollHeight > SEO_TEXT_COLLAPSED_HEIGHT;
    root.classList.toggle('is-collapsible', needsToggle);

    if (!needsToggle) {
      isExpanded = true;
    }

    root.classList.toggle('is-expanded', isExpanded);
    toggle.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
    label.textContent = isExpanded ? 'Скрыть текст' : 'Показать текст';
  };

  toggle.addEventListener('click', () => {
    isExpanded = !isExpanded;
    syncState();
  });

  // Apply the initial state synchronously instead of waiting for the observer's
  // first callback: ResizeObserver only delivers when the page is being
  // rendered, so a tab loaded in the background (or any non-rendering client)
  // would otherwise leave the text uncollapsed with no toggle until focused.
  syncState();

  new ResizeObserver(syncState).observe(content);
});
