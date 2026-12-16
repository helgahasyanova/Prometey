/**
 * City switcher list.
 *
 * The modal prints only the shell; the city list (~130 items) is fetched from
 * `prometey/v1/cities` and rendered into `[data-city-list]` on intent — the
 * same trick as in the narcology project, where printing the list into every
 * page's HTML was ~21 KB per page.
 *
 * Prefetch starts on hover/focus/click of a trigger, so by the time the modal
 * opens the list is usually already there. The endpoint gets the current path
 * as a `path` param: switching a city must keep the visitor on the same page.
 *
 * The row markup and the current/default classes live in the Blade template
 * (`<template data-city-row>` + data attributes) — this module only clones and
 * fills them.
 *
 * Written without a DOM-ready wrapper, like testimonials.js and seo-text.js:
 * app.js is served as type="module", which the browser defers until the DOM is
 * parsed.
 */
const list = document.querySelector('[data-city-list]');
const rowTemplate = document.querySelector('[data-city-row]');
const triggers = document.querySelectorAll('[data-micromodal-trigger="city-modal"]');

if (list && rowTemplate && triggers.length) {
  const endpoint = list.dataset.cityEndpoint || '';
  const currentClass = list.dataset.cityClassCurrent || '';
  const defaultClass = list.dataset.cityClassDefault || '';

  let pending = null;
  let loaded = false;

  const render = (data) => {
    const current = typeof data.current === 'string' ? data.current : '';
    const items = Array.isArray(data.items) ? data.items : [];
    const fragment = document.createDocumentFragment();

    items.forEach((city) => {
      const row = rowTemplate.content.cloneNode(true);
      const link = row.querySelector('a');
      const name = row.querySelector('[data-city-name]');
      const isCurrent = city.slug === current;

      link.href = city.url;

      if (isCurrent) {
        link.classList.add(...currentClass.split(/\s+/).filter(Boolean));
        link.setAttribute('aria-current', 'true');
      } else {
        link.classList.add(...defaultClass.split(/\s+/).filter(Boolean));
      }

      name.textContent = city.name;
      fragment.append(row);
    });

    list.textContent = '';
    list.append(fragment);
    list.setAttribute('aria-busy', 'false');
    loaded = true;
  };

  const renderError = () => {
    list.textContent = '';
    const row = document.createElement('li');
    row.className = 'px-3 py-3 text-[15px] text-brand-text/70';
    row.textContent = 'Не удалось загрузить список городов. Обновите страницу.';
    list.append(row);
    list.setAttribute('aria-busy', 'false');
  };

  const load = () => {
    if (loaded || pending || !endpoint) {
      return pending;
    }

    const url = new URL(endpoint, window.location.origin);
    url.searchParams.set('path', window.location.pathname);

    pending = fetch(url, { headers: { Accept: 'application/json' } })
      .then((response) => (response.ok ? response.json() : Promise.reject(new Error(String(response.status)))))
      .then(render)
      .catch(() => {
        pending = null;
        renderError();
      });

    return pending;
  };

  triggers.forEach((trigger) => {
    ['mouseenter', 'focusin', 'click'].forEach((event) => {
      trigger.addEventListener(event, load, { passive: true });
    });
  });
}
