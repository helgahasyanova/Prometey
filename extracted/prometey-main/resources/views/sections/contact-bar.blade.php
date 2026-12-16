@php($data = $contactBar())@php($isFlush = $flush ?? false)

{{-- Контактная строка. `$flush` (по умолчанию `false`) — opt-in для страницы
     услуги: секция `bg-secondary` совпадает с фоном страницы, поэтому её
     `py` был невидимым воздухом, который складывался с общим `gap` и делал
     разрыв до карты заметно больше остальных (150px вместо 100px). С `flush`
     внешние `py` снимаются; `px-2.5` и вся внутренняя раскладка не меняются.
     Без пропа разметка байт-в-байт прежняя. --}}
<section @class(['bg-secondary', 'py-[25px] lg:py-[50px]' => ! $isFlush, 'px-2.5'])>
  <div class="site-container">
    <div class="flex flex-col lg:flex-row items-start justify-between">
      
      {{-- Column 1: Contact --}}
      <div class="w-full lg:w-[31%] pr-0 lg:pr-[70px] pl-0 lg:pl-[10px] flex flex-col items-start">
        <div class="flex items-center gap-2.5 mb-2.5">
          <span class="inline-flex items-center justify-center text-brand-heading shrink-0">
            <x-icon name="phone-call" class="w-5 h-5" />
          </span>
          <h3 class="font-sans font-semibold text-[20px] text-brand-heading leading-tight m-0">
            {{ $data['contact']['title'] }}
          </h3>
        </div>
        <ul class="space-y-1 text-base text-brand-text leading-relaxed list-none p-0 m-0">
          <li>
            <a href="{{ $data['contact']['phone']['url'] }}" class="inline-block hover:text-accent-ink transition-colors duration-200">
              <strong class="font-semibold text-brand-heading">{{ $data['contact']['phone']['label'] }}</strong>{{ $data['contact']['phone']['value'] }}
            </a>
          </li>
          <li>
            <a href="{{ $data['contact']['hotline']['url'] }}" class="inline-block hover:text-accent-ink transition-colors duration-200">
              <strong class="font-semibold text-brand-heading">{{ $data['contact']['hotline']['label'] }}</strong>{{ $data['contact']['hotline']['value'] }}
            </a>
          </li>
        </ul>
      </div>

      {{-- Column 2: Location --}}
      <div class="w-full lg:w-[38%] px-0 lg:px-[70px] border-y lg:border-y-0 lg:border-x border-primary/10 my-5 lg:my-0 py-5 lg:py-0 self-stretch flex flex-col items-start">
        <div class="flex items-center gap-2.5 mb-2.5">
          <span class="inline-flex items-center justify-center text-brand-heading shrink-0">
            <x-icon name="map-pin" class="w-5 h-5" />
          </span>
          <h3 class="font-sans font-semibold text-[20px] text-brand-heading leading-tight m-0">
            {{ $data['location']['title'] }}
          </h3>
        </div>
        <div class="text-base text-brand-text leading-relaxed">
          <p class="m-0">{{ $data['location']['address'] }}</p>
        </div>
      </div>

      {{-- Column 3: Hours --}}
      <div class="w-full lg:w-[31%] pl-0 lg:pl-[70px] pr-0 lg:pr-[10px] flex flex-col items-start">
        <div class="flex items-center gap-2.5 mb-2.5">
          <span class="inline-flex items-center justify-center text-brand-heading shrink-0">
            <x-icon name="clock" class="w-5 h-5" />
          </span>
          <h3 class="font-sans font-semibold text-[20px] text-brand-heading leading-tight m-0">
            {{ $data['hours']['title'] }}
          </h3>
        </div>
        <ul class="space-y-1 text-base text-brand-text leading-relaxed list-none p-0 m-0">
          @foreach ($hoursLines($data['hours']) as $line)
            <li>
              <span>{{ $line }}</span>
            </li>
          @endforeach
        </ul>
      </div>

    </div>
  </div>
</section>
