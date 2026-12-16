@php($contacts = $contactsData())

{{--
  Contact information for the contacts page: intro heading, three info cards
  (Phone / Address / Working hours) and the socials row.

  Every value comes from contactsData(), which itself reads contactBar() and
  footerData() — nothing is duplicated or invented here. The former «Горячая
  линия» (email) card was removed at the client's request, so the grid now
  holds three cards; the email itself is still rendered in the contact bar and
  the footer and was only stopped from appearing here.
--}}
<section class="bg-secondary py-[50px] lg:py-[100px]">
  <div class="site-container">
    <x-section-heading align="left"
                       :tag="$contacts['intro']['tag']"
                       :title="$contacts['intro']['title']" />

    <p class="mt-4 max-w-[820px] text-base leading-[1.7] text-brand-text lg:text-lg">
      {{ $contacts['intro']['text'] }}
    </p>

    {{-- Сетка под три карточки (телефон / адрес / режим работы): при
         четырёхколоночной раскладке после удаления «Горячей линии» справа
         оставалась пустая колонка, поэтому lg- и md-колонок теперь три. --}}
    <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3 lg:mt-12 lg:grid-cols-3 lg:gap-8">
      @foreach ($contacts['blocks'] as $block)
        <div class="flex flex-col items-start rounded-[20px] bg-primary p-6 lg:p-8">
          <span class="mb-5 flex h-14 w-14 items-center justify-center rounded-full border border-accent-light text-accent-light">
            <x-icon :name="$block['icon']" class="h-6 w-6" />
          </span>

          <h3 class="mb-3 text-lg font-semibold leading-snug text-white lg:text-xl">
            {{ $block['title'] }}
          </h3>

          <ul class="flex list-none flex-col gap-1.5 p-0 text-base leading-[1.6] text-white/80">
            @foreach ($block['lines'] as $line)
              <li>
                @if (! empty($line['url']))
                  <a href="{{ $line['url'] }}" class="transition-colors hover:text-accent-light">{{ $line['text'] }}</a>
                @else
                  {{ $line['text'] }}
                @endif
              </li>
            @endforeach
          </ul>
        </div>
      @endforeach
    </div>

    {{-- «Follow us on:» socials row --}}
    <div class="mt-10 flex flex-col items-center gap-4 sm:flex-row sm:justify-center lg:mt-14">
      <span class="text-base font-semibold text-brand-heading">{{ $contacts['socials_title'] }}</span>

      <ul class="m-0 flex list-none items-center gap-3 p-0">
        @foreach ($contacts['socials'] as $social)
          <li>
            <a href="{{ $social['url'] }}"
               target="_blank"
               rel="noopener noreferrer"
               class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-primary/20 text-primary transition-all duration-300 hover:border-accent hover:bg-accent hover:text-primary"
               aria-label="{{ $social['name'] }}">
              <x-icon name="{{ $social['icon'] }}" class="h-4 w-4" />
            </a>
          </li>
        @endforeach
      </ul>
    </div>
  </div>
</section>
