@extends('layouts.app')

@section('content')
  @php
    $breadcrumbs = [
      ['label' => __('Главная', 'sage'), 'url' => home_url('/')],
      ['label' => __('Наши специалисты', 'sage')],
    ];
    $doctors = get_posts([
        'post_type' => \App\Doctors::POST_TYPE,
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'],
        'no_found_rows' => true,
    ]);
    $members = array_map(fn ($doctor) => $doctorCard($doctor), $doctors);
  @endphp

  <div class="bg-secondary">
    <x-page-hero :title="__('Наши специалисты', 'sage')" :breadcrumbs="$breadcrumbs" />

    <section class="px-0 pb-[50px] lg:pb-[100px]">
      <div class="site-container">
        @if (! $members)
          <p class="m-0 text-center text-base leading-[1.6] text-brand-text">
            {{ __('Список специалистов скоро появится.', 'sage') }}
          </p>
        @else
          <div class="grid grid-cols-1 gap-[30px] sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($members as $member)
              <x-doctor-card
                :image="$member['photo'] ?: ''"
                :url="$member['url']"
                :name="$member['name']"
                :role="$member['role']"
                heading="h2" />
            @endforeach
          </div>
        @endif
      </div>
    </section>

    @include('sections.cta-band')
  </div>
@endsection
