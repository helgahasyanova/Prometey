{{--
  Callback-request modal, shared by every CTA that used to link straight to
  #appointment. It is included once, site-wide, from layouts/app.blade.php, so
  the same markup (and the same ids) exists on every page.

  The ids are prefixed `callback-` on purpose: the inline form in
  sections/appointment.blade.php already owns `appointment-name` and
  `appointment-phone`, and duplicate ids would break its <label for> pairs.

  No Alpine here: the submit handler lives in resources/js/appointment-modal.js
  and fakes the success state with a Notyf toast — there is no backend yet, just
  like the inline form.
--}}
<div class="modal micromodal-slide" id="appointment-modal" aria-hidden="true">
  <div class="modal__overlay" tabindex="-1" data-micromodal-close>
    <div class="modal__container" role="dialog" aria-modal="true" aria-labelledby="appointment-modal-title">
      <div class="modal__header">
        <h2 class="modal__title" id="appointment-modal-title">{{ __('Заказать обратный звонок', 'sage') }}</h2>

        <button type="button"
                class="modal__close"
                data-micromodal-close
                aria-label="{{ __('Закрыть', 'sage') }}">
          <x-icon name="x" class="h-5 w-5" aria-hidden="true" />
        </button>
      </div>

      <div class="modal__content">
        <p class="m-0 text-base leading-[1.6] text-brand-text">
          {{ __('Оставьте имя и номер — дежурный врач перезвонит в течение 3 минут.', 'sage') }}
        </p>

        <form id="callback-form" class="mt-6 grid grid-cols-1 gap-4" novalidate data-lead-form>
    <input type="hidden" name="action" value="prometey_lead">
    <input type="hidden" name="nonce" value="{{ wp_create_nonce('prometey_lead') }}">
    <input type="text" name="prometey_hp" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
          <div>
            <label for="callback-name" class="sr-only">{{ __('Ваше имя', 'sage') }}</label>
            <input id="callback-name"
                   type="text"
                   name="name"
                   placeholder="{{ __('Ваше имя', 'sage') }}"
                   class="h-[60px] w-full rounded-[12px] border border-field-border bg-white px-5 text-base text-brand-text transition-colors placeholder:text-field-placeholder focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
          </div>

          <div>
            <label for="callback-phone" class="sr-only">{{ __('Телефон', 'sage') }}</label>
            <input id="callback-phone"
                   type="tel"
                   name="phone"
                   placeholder="+7 (___) ___-__-__"
                   class="h-[60px] w-full rounded-[12px] border border-field-border bg-white px-5 text-base text-brand-text transition-colors placeholder:text-field-placeholder focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none">
          </div>

          <x-button type="submit" class="w-full justify-center">
            {{ __('Заказать звонок', 'sage') }}
          </x-button>
        </form>
      </div>
    </div>
  </div>
</div>
