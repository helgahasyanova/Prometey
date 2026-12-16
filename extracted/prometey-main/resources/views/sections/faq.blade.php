@php($block = $faqData())

{{-- Section 12: FAQ accordion next to the reference's "relax, we've got the answers" photo card. --}}
<section id="faq" class="bg-secondary py-[50px] lg:py-[100px]">
  <div class="site-container">
    <div class="grid grid-cols-1 gap-10 lg:grid-cols-2 lg:items-start lg:gap-[30px]">

      <div>
        <x-section-heading :tag="$block['tag']" :title="$block['title']" align="left" />

        {{-- Shared accordion component; the same one is used by the service FAQ. --}}
        <x-accordion :items="$block['items']" class="mt-8 lg:mt-[50px]" />
      </div>

      {{-- Support photo with the reference's plain white reassure card pinned to the bottom --}}
      <div class="relative flex min-h-[330px] flex-col justify-end overflow-hidden rounded-[20px] bg-cover bg-center p-5 md:min-h-[480px] md:p-[30px] lg:min-h-[644px] lg:p-10"
           > <x-img src="{{ $block['aside']['image'] }}" sizes="full" alt="" class="absolute inset-0 h-full w-full object-cover" />">
        <div class="w-full max-w-[260px] rounded-[10px] bg-primary-dark p-5">
          <x-icon :name="$block['aside']['icon']" class="mb-5 block h-[50px] w-[50px] text-accent-light" />

          <h3 class="m-0 text-xl font-semibold leading-[1.3] text-white">
            {{ $block['aside']['title'] }}
          </h3>
        </div>
      </div>

    </div>
  </div>
</section>
