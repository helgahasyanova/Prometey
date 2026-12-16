@props(['items' => []])

{{--
  Shared FAQ accordion, extracted from the homepage FAQ when the service page
  grew a second consumer. All rows start collapsed, so there is no pre-Alpine
  flash. The open state is animated with a CSS grid row transition — there is
  deliberately no @alpinejs/collapse plugin.

  Like the reference the hairline sits under the question, above the answer, and
  the last row has neither line nor padding.
--}}
<div {{ $attributes }} x-data="{ open: null }">
  @foreach ($items as $item)
    <div class="mb-[30px] last:mb-0">
      <button type="button"
              id="faq-question-{{ $loop->index }}"
              @class([
                'flex w-full cursor-pointer items-center justify-between gap-[30px] border-0 bg-transparent text-left',
                'border-b border-primary/10' => ! $loop->last,
                'pb-[30px]' => ! $loop->last,
                'pb-0' => $loop->last,
              ])
              aria-controls="faq-answer-{{ $loop->index }}"
              @click="open = open === {{ $loop->index }} ? null : {{ $loop->index }}"
              :aria-expanded="open === {{ $loop->index }}">
        <span class="text-lg font-medium leading-[1.3] text-brand-heading">
          {{ $item['question'] }}
        </span>

        <x-icon name="chevron-down"
                class="h-4 w-4 shrink-0 text-brand-heading transition-transform duration-300"
                x-bind:class="open === {{ $loop->index }} && 'rotate-180'" />
      </button>

      <div id="faq-answer-{{ $loop->index }}"
           class="grid grid-rows-[0fr] transition-[grid-template-rows] duration-300 ease-out"
           role="region"
           aria-labelledby="faq-question-{{ $loop->index }}"
           x-bind:aria-hidden="open !== {{ $loop->index }}"
           x-bind:class="open === {{ $loop->index }} ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
        {{--
          Fade the answer in step with the row opening/closing. The small delay on
          open only (none on close) keeps the text from looking squeezed while the
          row is still at 0fr.
        --}}
        <div class="min-h-0 overflow-hidden transition-opacity duration-300 ease-out"
             x-bind:class="open === {{ $loop->index }} ? 'opacity-100 delay-100' : 'opacity-0'">
          <p class="m-0 pt-5 pr-[30px] text-base leading-[1.6] text-brand-text">
            {{ $item['answer'] }}
          </p>
        </div>
      </div>
    </div>
  @endforeach
</div>
