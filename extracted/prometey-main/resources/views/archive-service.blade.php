@extends('layouts.app')

{{--
  Services archive (/uslugi/). Just the page hero, the grid and the closing CTA
  band: the archive is a directory of the five services, so the homepage
  sections that used to sit between the grid and the CTA (testimonials, story,
  counters, FAQ and «what we do») stay dropped.

  The hero and the grid both paint `bg-secondary` — the same colour as the
  unscrolled header — so the services area reads as one continuous band.
--}}
@section('content')
  @php($breadcrumbs = [
    ['label' => __('Главная', 'sage'), 'url' => home_url('/')],
    ['label' => __('Услуги', 'sage')],
  ])

  <x-page-hero :title="__('Наши услуги', 'sage')" :breadcrumbs="$breadcrumbs" />

  @include('sections.services-grid')
  @include('sections.cta-band')
@endsection
