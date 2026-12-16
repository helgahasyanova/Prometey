@php($wContacts = $footerData())
@php($wTelegram = $wContacts['cta']['telegram_url'] ?? '')
@php($wWhatsapp = collect($wContacts['socials'])->firstWhere('icon', 'whatsapp')['url'] ?? '')
@php($wPhoneUrl = $wContacts['contact']['phone_url'] ?? '')
@php($wPhone = $wContacts['contact']['phone'] ?? '')

{{-- Плавающий виджет связи: одна кнопка, по клику раскрываются варианты. --}}
<div class="fixed bottom-4 right-4 z-40 flex flex-col items-end gap-3 sm:bottom-6 sm:right-6"
     x-data="{ open: false }"
     @keydown.escape.window="open = false"
     @click.outside="open = false">
  <div id="contact-widget-menu"
       x-cloak
       x-show="open"
       x-transition:enter="transition ease-out duration-200"
       x-transition:enter-start="opacity-0 translate-y-3"
       x-transition:enter-end="opacity-100 translate-y-0"
       x-transition:leave="transition ease-in duration-150"
       x-transition:leave-start="opacity-100 translate-y-0"
       x-transition:leave-end="opacity-0 translate-y-3"
       class="flex w-[264px] flex-col gap-1 rounded-[22px] bg-white p-2 shadow-[0_20px_45px_-14px_rgba(48,38,69,0.5)] ring-1 ring-primary/10">
    <p class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-wider text-brand-text">
      {{ __('Связаться с нами', 'sage') }}
    </p>

    @if ($wTelegram !== '')
      <a href="{{ $wTelegram }}" target="_blank" rel="noopener noreferrer"
         class="flex items-center gap-3 rounded-2xl px-2.5 py-2 font-semibold text-brand-heading transition-colors hover:bg-primary/5">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary text-white">
          <x-icon name="telegram" class="h-4 w-auto" />
        </span>
        {{ __('Написать в Telegram', 'sage') }}
      </a>
    @endif

    @if ($wWhatsapp !== '')
      <a href="{{ $wWhatsapp }}" target="_blank" rel="noopener noreferrer"
         class="flex items-center gap-3 rounded-2xl px-2.5 py-2 font-semibold text-brand-heading transition-colors hover:bg-primary/5">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary text-white">
          <x-icon name="whatsapp" class="h-5 w-auto" />
        </span>
        {{ __('Написать в WhatsApp', 'sage') }}
      </a>
    @endif

    @if ($wPhoneUrl !== '')
      <a href="{{ $wPhoneUrl }}"
         class="flex items-center gap-3 rounded-2xl px-2.5 py-2 font-semibold text-brand-heading transition-colors hover:bg-primary/5">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent text-primary">
          <x-icon name="phone-call" class="h-5 w-5" />
        </span>
        <span class="flex flex-col leading-tight">
          <span class="text-xs font-medium text-brand-text">{{ __('Позвонить', 'sage') }}</span>
          <span>{{ $wPhone }}</span>
        </span>
      </a>
    @endif
  </div>

  <button type="button"
          @click="open = ! open"
          :aria-expanded="open.toString()"
          aria-controls="contact-widget-menu"
          class="flex items-center gap-2.5 rounded-full bg-accent px-5 py-3.5 font-semibold text-primary shadow-[0_16px_34px_-12px_rgba(243,143,0,0.85)] transition-colors hover:bg-accent-light focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
    <x-icon name="message-square-text" class="h-5 w-5" />
    <span>{{ __('Связаться', 'sage') }}</span>
    <x-icon name="chevron-down" class="h-4 w-4 transition-transform duration-200" x-bind:class="open && 'rotate-180'" />
  </button>
</div>
