import MicroModal from 'micromodal';
import IMask from 'imask';
import { Notyf } from 'notyf';

// micromodal@0.7.0 ships no stylesheet (its tarball only carries the JS builds),
// so unlike the usual install there is nothing to `import 'micromodal/dist/micromodal.css'`
// here — that path does not exist and would break the build. The structural
// hooks and the dark-navy theme live in resources/css/app.css instead.
import 'notyf/notyf.min.css';

/**
 * Callback-request modal.
 *
 * Markup + client-side validation only, matching the inline form in the
 * "Запишитесь на приём сегодня" section: there is no backend, so the submit
 * handler never talks to the network — it validates, closes the modal and shows
 * a Notyf toast.
 */

const MODAL_ID = 'appointment-modal';
const CALLBACK_FORM_ID = 'callback-form';
const CALLBACK_PHONE_ID = 'callback-phone';
const PHONE_MASK = '+{7} (000) 000-00-00';
const TRIGGER_SELECTOR = `[data-micromodal-trigger="${MODAL_ID}"]`;

// The modal form is plain DOM; these two live in Alpine components and need the
// `input` re-dispatch so `x-model` stays in sync with the mask.
const ALPINE_PHONE_IDS = ['appointment-phone', 'footer-phone'];

// The module is imported on every page; a second evaluation would otherwise
// register the triggers and re-create the toasts twice.
let initialised = false;

/**
 * Run the callback as soon as the DOM is available.
 */
function ready(callback) {
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', callback, { once: true });
  } else {
    callback();
  }
}

/**
 * Micromodal reuses a single Notyf instance across the theme; exposing it on
 * `window` lets future code reuse it instead of stacking toast containers.
 */
function getNotyf() {
  if (!window.notyf) {
    window.notyf = new Notyf({
      duration: 4000,
      dismissible: true,
      position: { x: 'right', y: 'top' },
    });
  }

  return window.notyf;
}

/**
 * Keep `aria-expanded` on every trigger of a modal in sync with its state.
 *
 * Micromodal v0.7.0 toggles `is-open`/`aria-hidden` on the modal itself but,
 * unlike its docs' examples, does not touch the trigger's `aria-expanded` (see
 * showModal/closeModal in node_modules/micromodal/dist/micromodal.js). The
 * callback and city-switcher buttons declare `aria-expanded="false"`, so the
 * onShow/onClose hooks flip it here — one place covering both modals.
 */
function syncTriggerExpanded(modal, expanded) {
  document
    .querySelectorAll(`[data-micromodal-trigger="${modal.id}"]`)
    .forEach((trigger) => trigger.setAttribute('aria-expanded', String(expanded)));
}

/**
 * Micromodal v0.7.0 binds its own click handler to every trigger but never
 * calls `preventDefault()`: `showModal` only reads the event to forward it to
 * the `onShow` hook. Without this our anchors would open the modal AND jump to
 * #appointment. The href stays as-is on purpose — it is the no-JS fallback, so
 * we cancel the default here instead of replacing it with "#".
 */
function preventTriggerNavigation() {
  document.addEventListener('click', (event) => {
    if (event.target.closest(TRIGGER_SELECTOR)) {
      event.preventDefault();
    }
  });
}

/**
 * Apply the shared phone mask to the field with the given `id` and return the
 * iMask instance (or `null` when the field is absent or the mask could not be
 * created).
 *
 * `alpineSync` re-dispatches a bubbling `input` event, because iMask writes the
 * formatted value straight to `element.value` and assigning `.value` never fires
 * `input` — which is exactly what Alpine's `x-model` listens for. Without it the
 * Alpine state would keep the previous (unformatted) value and validation would
 * run on stale data. There is no re-entrancy loop: iMask sees an unchanged value
 * on the second pass and does not re-fire `accept`.
 *
 * The instance is also kept on the element so Alpine handlers can validate
 * against `unmaskedValue`.
 */
function initPhoneMaskFor(id, { alpineSync = true } = {}) {
  const element = document.getElementById(id);

  if (!element) {
    return null;
  }

  let mask = null;

  // Never let a masked input take the page down: if the library rejects the
  // element the field still works, and the submit handlers fall back to
  // stripping non-digits from the raw value.
  try {
    mask = IMask(element, { mask: PHONE_MASK });
  } catch (error) {
    mask = null;
  }

  if (!mask) {
    return null;
  }

  element.phoneMask = mask;

  if (alpineSync) {
    mask.on('accept', () => {
      element.dispatchEvent(new Event('input', { bubbles: true }));
    });
  }

  return mask;
}

/**
 * Validate the callback form and fake the success state with a toast.
 */
function initCallbackForm(notyf) {
  const form = document.getElementById(CALLBACK_FORM_ID);

  if (!form) {
    return;
  }

  const nameInput = form.querySelector('#callback-name');
  const phoneInput = form.querySelector(`#${CALLBACK_PHONE_ID}`);
  const phoneMask = initPhoneMaskFor(CALLBACK_PHONE_ID, { alpineSync: false });

  form.addEventListener('submit', (event) => {
    event.preventDefault();

    const name = (nameInput?.value ?? '').trim();
    const phoneValue = phoneInput?.value ?? '';
    const digits = (phoneMask ? phoneMask.unmaskedValue : phoneValue).replace(/\D/g, '');

    if (!name) {
      notyf.error('Укажите, как к вам обращаться');
      nameInput?.focus();

      return;
    }

    if (!phoneValue.trim()) {
      notyf.error('Укажите номер телефона');
      phoneInput?.focus();

      return;
    }

    if (digits.length < 11) {
      notyf.error('Номер должен содержать 11 цифр');
      phoneInput?.focus();

      return;
    }

    // No backend: close, clear the fields (and the mask state) and show success.
    MicroModal.close(MODAL_ID);
    form.reset();

    if (phoneMask) {
      phoneMask.value = '';
    }

    notyf.success('Заявка отправлена! Дежурный врач свяжется с вами в течение 3 минут.');
  });
}

function init() {
  if (initialised) {
    return;
  }

  initialised = true;

  const notyf = getNotyf();

  preventTriggerNavigation();

  if (typeof MicroModal.init === 'function') {
    // disableScroll keeps the page behind the overlay from scrolling; the two
    // hooks mirror the open state onto the trigger's `aria-expanded`.
    MicroModal.init({
      disableScroll: true,
      onShow: (modal) => syncTriggerExpanded(modal, true),
      onClose: (modal) => syncTriggerExpanded(modal, false),
    });
  }

  initCallbackForm(notyf);

  // The inline forms keep their own Alpine validation, but their phone fields
  // get the same mask as the modal so all three behave identically.
  ALPINE_PHONE_IDS.forEach((id) => initPhoneMaskFor(id));
}

ready(init);
