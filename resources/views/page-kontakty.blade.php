@extends('layouts.app')

{{--
  Contacts page, picked up automatically for the WP Page with slug `kontakty`
  (/kontakty/). Order mirrors the reference: page hero → contact information →
  socials → map → CTA band.
--}}
@section('content')
  @php($breadcrumbs = [
    ['label' => __('Главная', 'sage'), 'url' => home_url('/')],
    ['label' => __('Контакты', 'sage')],
  ])

  <div class="bg-secondary">
    <x-page-hero :title="__('Контакты', 'sage')" :breadcrumbs="$breadcrumbs" />

    @include('sections.contacts-info')
    @include('sections.contacts-map')
    @include('sections.cta-band')
  </div>

  {{-- Map SDK lives in its own entry so it is never bundled into app.js. --}}
  @vite('resources/js/contacts-map.js')
@endsection
