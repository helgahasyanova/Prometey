@extends('layouts.app')

{{--
  Blog archive. WordPress renders this Blade view for the page set as
  «Страница записей» (`page_for_posts`), i.e. /blog/ — the posts page takes the
  `home` template in the hierarchy, not `index`.

  Layout mirrors the rest of the theme: the shared page hero, then the same
  card grid the homepage insights section uses (see components/post-card), then
  the closing CTA band. The grid and the hero both paint `bg-secondary` so the
  band reads continuously, like the /uslugi/ archive.
--}}
@section('content')
  @php($blog = $blogData())

  <div class="bg-secondary">
    <x-page-hero :title="$blog['title']" :breadcrumbs="$blog['breadcrumbs']" />

    <section class="px-0 pb-[50px] lg:pb-[100px]">
      <div class="site-container">
        @if (! empty($blog['posts']))
          <div class="grid grid-cols-1 gap-[30px] md:grid-cols-2 lg:grid-cols-3">
            @foreach ($blog['posts'] as $post)
              <x-post-card
                :image="$post['image']"
                :url="$post['url']"
                :title="$post['title']"
                :date="$post['date']"
                :category="$post['category']"
                :excerpt="$post['excerpt']"
                :link-text="$blog['link_text']" />
            @endforeach
          </div>

          {{-- WordPress has no shared pagination idiom in this theme, so
               paginate_links() output is styled in place with utilities. --}}
          @if ($blog['pagination'])
            <nav class="mt-12 flex flex-wrap items-center justify-center gap-2 [&_.page-numbers]:inline-flex [&_.page-numbers]:h-11 [&_.page-numbers]:min-w-11 [&_.page-numbers]:items-center [&_.page-numbers]:justify-center [&_.page-numbers]:rounded-full [&_.page-numbers]:px-3 [&_.page-numbers]:text-base [&_.page-numbers]:font-medium [&_.page-numbers]:text-brand-text [&_.page-numbers]:transition-colors [&_.page-numbers:hover]:text-primary [&_.page-numbers.current]:bg-accent [&_.page-numbers.current]:text-primary"
                 aria-label="{{ __('Навигация по страницам', 'sage') }}">
              {!! $blog['pagination'] !!}
            </nav>
          @endif
        @else
          <p class="m-0 text-center text-base leading-[1.6] text-brand-text">{{ $blog['empty_text'] }}</p>
        @endif
      </div>
    </section>

    @include('sections.cta-band')
  </div>
@endsection
