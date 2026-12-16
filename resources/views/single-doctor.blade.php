@extends('layouts.app')

@section('content')
  @while (have_posts())
    @php
      the_post();
      $position = function_exists('get_field') ? get_field('doctor_position') : '';
      $experience = function_exists('get_field') ? get_field('doctor_experience') : '';
      $bio = function_exists('get_field') ? get_field('doctor_bio') : '';
      $education = function_exists('get_field') ? get_field('doctor_education') : '';
      $photo = get_the_post_thumbnail_url(null, 'large') ?: '';
      $breadcrumbs = [
        ['label' => __('Главная', 'sage'), 'url' => home_url('/')],
        ['label' => __('Наши специалисты', 'sage'), 'url' => home_url('/nashi-sotrudniki/')],
        ['label' => get_the_title()],
      ];
    @endphp

    <div class="bg-secondary">
      <x-page-hero :title="get_the_title()" :breadcrumbs="$breadcrumbs" />

      <section class="px-0 pb-[50px] lg:pb-[100px]">
        <div class="site-container">
          <div class="mx-auto grid max-w-[1080px] grid-cols-1 gap-[30px] lg:grid-cols-[minmax(0,380px)_minmax(0,1fr)] lg:gap-[50px]">
            @if ($photo !== '')
              <div class="mx-auto w-full max-w-[380px]">
                <x-img src="{{ $photo }}"
                       alt="{{ get_the_title() }}"
                       class="block aspect-[298/354] w-full rounded-[20px] bg-primary/5 object-cover"
                       width="380"
                       height="452"
                       sizes="half" />
              </div>
            @endif

            <div class="flex flex-col gap-6">
              @if ($position)
                <p class="m-0 text-lg font-semibold text-accent-ink">{{ $position }}</p>
              @endif

              @if ($experience)
                <p class="m-0 text-base text-brand-text">{{ __('Стаж', 'sage') }}: {{ $experience }}</p>
              @endif

              @if (trim((string) $bio) !== '')
                <div class="prose-doctor text-base leading-[1.7] text-brand-text [&_p]:mt-4 [&_h2]:mt-6 [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:text-brand-heading [&_ul]:mt-4 [&_ul]:list-disc [&_ul]:pl-6">
                  {!! apply_filters('the_content', $bio) !!}
                </div>
              @elseif (trim((string) get_the_content()) !== '')
                <div class="text-base leading-[1.7] text-brand-text [&_p]:mt-4">
                  @php(the_content())
                </div>
              @endif

              @if (trim((string) $education) !== '')
                <div class="mt-4">
                  <h2 class="m-0 text-xl font-semibold text-brand-heading">{{ __('Образование', 'sage') }}</h2>
                  <div class="mt-3 text-base leading-[1.7] text-brand-text">
                    {!! apply_filters('the_content', $education) !!}
                  </div>
                </div>
              @endif

              <div class="mt-2">
                <x-button href="{{ home_url('/nashi-sotrudniki/') }}" :icon="false">
                  {{ __('Все специалисты', 'sage') }}
                </x-button>
              </div>
            </div>
          </div>
        </div>
      </section>

      @include('sections.cta-band')
    </div>
  @endwhile
@endsection
