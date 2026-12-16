/**
 * Yandex Maps for the contacts page.
 *
 * Imported only by the two templates that render the map — /kontakty/
 * (page-kontakty.blade.php) and the service page (single-service.blade.php) —
 * never from the shared app.js entry, so the SDK is fetched on those pages
 * alone, and only once the map approaches the viewport.
 *
 * The container is rendered only when the key is set (see
 * sections/contacts-map.blade.php) and always ships a skeleton reserving the
 * space. This module removes that skeleton once the map is up; if the map never
 * initialises (key rejected, SDK failed to load, coordinates missing) it hides
 * the whole block instead, so no placeholder or empty panel is left behind.
 *
 * Uses JS API v2.1 — the marker is a first-class `ymaps.Placemark`, whereas v3
 * needs a separate marker module imported through its ESM loader, which is more
 * moving parts than this single map needs.
 */

const SDK_URL = 'https://api-maps.yandex.ru/2.1/';

const escapeHtml = (value) =>
  String(value).replace(
    /[&<>"']/g,
    (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[char],
  );

function hideBlock(container) {
  // The map never came up: drop the whole block, leaving no empty panel behind.
  container.closest('[data-map-block]')?.setAttribute('hidden', '');
}

function initMap(container, config) {
  window.ymaps.ready(() => {
    try {
      const map = new window.ymaps.Map(
        container,
        {
          center: [config.lat, config.lng],
          zoom: config.zoom,
          // `scrollZoom` is deliberately omitted, so the wheel keeps scrolling
          // the page instead of being swallowed by the map.
          behaviors: ['drag', 'dblClickZoom', 'multiTouch'],
        },
        { suppressMapOpenBlock: true },
      );

      map.geoObjects.add(
        new window.ymaps.Placemark(
          [config.lat, config.lng],
          {
            hintContent: config.title,
            balloonContent: `<strong>${escapeHtml(config.title)}</strong><br>${escapeHtml(config.address)}`,
          },
          { preset: 'islands#redDotIcon' },
        ),
      );

      container.querySelector('[data-map-skeleton]')?.remove();
    } catch (error) {
      hideBlock(container);
    }
  });
}

function loadSdk(key, onLoaded, onFailed) {
  if (window.ymaps) {
    onLoaded();

    return;
  }

  const script = document.createElement('script');
  script.src = `${SDK_URL}?apikey=${encodeURIComponent(key)}&lang=ru_RU`;
  script.async = true;
  script.onload = () => {
    if (window.ymaps) {
      onLoaded();
    } else {
      onFailed();
    }
  };
  script.onerror = onFailed;
  document.head.appendChild(script);
}

function upgrade(container) {
  const key = (container.dataset.mapKey ?? '').trim();
  const lat = Number.parseFloat(container.dataset.mapLat ?? '');
  const lng = Number.parseFloat(container.dataset.mapLng ?? '');
  const zoom = Number.parseInt(container.dataset.mapZoom ?? '16', 10);

  if (!key || !Number.isFinite(lat) || !Number.isFinite(lng)) {
    hideBlock(container);

    return;
  }

  loadSdk(
    key,
    () =>
      initMap(container, {
        lat,
        lng,
        zoom: Number.isFinite(zoom) ? zoom : 16,
        title: container.dataset.mapTitle ?? '',
        address: container.dataset.mapAddress ?? '',
      }),
    () => hideBlock(container),
  );
}

const container = document.querySelector('[data-yandex-map]');

if (container) {
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) {
            return;
          }

          observer.disconnect();
          upgrade(entry.target);
        });
      },
      { rootMargin: '200px 0px' },
    );

    observer.observe(container);
  } else {
    upgrade(container);
  }
}
