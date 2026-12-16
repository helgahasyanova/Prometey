/**
 * Animated stat counters.
 *
 * Cards in the reference demo count up from zero once they scroll into view
 * (2000ms, ease-out). The final value is rendered server-side so the number is
 * still readable without JS; it is reset to zero right before the animation.
 */
const REDUCED_MOTION = window.matchMedia('(prefers-reduced-motion: reduce)');

function formatValue(value, separator) {
  const rounded = Math.round(value).toString();

  if (!separator) {
    return rounded;
  }

  return rounded.replace(/\B(?=(\d{3})+(?!\d))/g, separator);
}

function renderValue(element, value) {
  const suffix = element.dataset.counterSuffix ?? '';
  const separator = element.dataset.counterSeparator ?? '';

  element.textContent = formatValue(value, separator) + suffix;
}

function animateCounter(element) {
  const target = Number(element.dataset.counterTo);
  const duration = Number(element.dataset.counterDuration ?? 2000);

  if (!Number.isFinite(target)) {
    return;
  }

  if (REDUCED_MOTION.matches || duration <= 0) {
    renderValue(element, target);

    return;
  }

  const startedAt = performance.now();

  const step = (now) => {
    const progress = Math.min((now - startedAt) / duration, 1);

    // easeOutQuad, matching Elementor's counter easing.
    renderValue(element, target * (1 - (1 - progress) ** 2));

    if (progress < 1) {
      requestAnimationFrame(step);
    }
  };

  requestAnimationFrame(step);
}

const counters = document.querySelectorAll('[data-counter]');

if (counters.length) {
  if (REDUCED_MOTION.matches) {
    counters.forEach(animateCounter);
  } else {
    // Start every counter from zero; the final value stays as a no-JS fallback.
    counters.forEach((counter) => renderValue(counter, 0));

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) {
            return;
          }

          animateCounter(entry.target);
          observer.unobserve(entry.target);
        });
      },
      { threshold: 0.4 },
    );

    counters.forEach((counter) => observer.observe(counter));
  }
}
