<!doctype html>
<html @php(language_attributes())>
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @php(do_action('get_header'))
    @php(wp_head())

    {{-- Schema.org (JSON-LD): один @graph на страницу, собирается App\Schema
         из данных композера. Печатается после wp_head(), чтобы не зависеть от
         SEO-плагина (его на сайте нет). --}}
    {!! $schemaScript !!}

    @vite(['resources/css/app.css', 'resources/js/app.js'])
  </head>

  <body @php(body_class())>
    @php(wp_body_open())

    <div id="app">
      <a class="sr-only focus:not-sr-only" href="#main">
        {{ __('Перейти к содержимому', 'sage') }}
      </a>

      @include('sections.header')

      <main id="main" class="main">
        @yield('content')
      </main>

      @hasSection('sidebar')
        <aside class="sidebar">
          @yield('sidebar')
        </aside>
      @endif

      @include('sections.footer')

      @include('partials.contact-widget')

      @include('partials.appointment-modal')

      @include('partials.city-modal')
    </div>

    @if (\App\Assets::wantsVitals())
      @vite('resources/js/vitals.js')
    @endif

    @php(do_action('get_footer'))
    @php(wp_footer())
  </body>
</html>
