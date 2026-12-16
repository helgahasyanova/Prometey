@extends('layouts.app')

{{--
  Запись блога: общий херо, колонка для чтения на полосе `bg-secondary`,
  превью, затем CTA-баннер.

  Комментариев нет намеренно: ни списка, ни формы, ни comments_template() —
  блог живёт без комментариев.

  Тело записи — сырой HTML поста, поэтому типографский ритм абзацев, h2/h3,
  цитаты, списков и ссылок выражен utility-вариантами на обёртке, а не
  отдельной prose-таблицей стилей.
--}}
@section('content')
  @while (have_posts())
    {{-- `the_post()` deliberately lives INSIDE this block rather than in an
         inline php directive on the line above it: Blade's lazy block pattern
         then starts matching at that inline form and swallows this block,
         emitting a literal directive into the compiled PHP and fataling the
         page. Keep the call in here. --}}
    @php
      the_post();
      $breadcrumbs = [
        ['label' => __('Главная', 'sage'), 'url' => home_url('/')],
        ['label' => __('Блог', 'sage'), 'url' => $blogUrl()],
        ['label' => get_the_title()],
      ];
      $categories = get_the_category();
      $tags = get_the_tags();
    @endphp

    @if (is_singular(\App\Doctors::POST_TYPE))
      @include('partials.content-doctor')
    @else

    <div class="bg-secondary">
      <x-page-hero :title="get_the_title()" :breadcrumbs="$breadcrumbs" />

      @if (has_post_thumbnail())
        <div class="site-container">
          <div class="mx-auto max-w-[880px]">
            <x-img
              src="{{ get_the_post_thumbnail_url(null, 'large') }}"
              alt="{{ get_the_title() }}"
              class="aspect-[16/9] w-full rounded-[20px] object-cover"
              width="1024"
              height="576"
              sizes="article"
            />
          </div>
        </div>
      @endif

      <section class="px-0 pb-[50px] pt-[30px] lg:pb-[100px] lg:pt-[50px]">
        <div class="site-container">
          <article @php(post_class('mx-auto max-w-[880px]'))>

            {{-- Meta row --}}
            <div class="flex flex-wrap items-center gap-2.5 text-sm leading-[1.5]">
              <span class="inline-flex items-center gap-1.5 text-brand-text/70">
                <x-icon name="calendar" class="h-4 w-4" />
                <time datetime="{{ get_the_date('c') }}" itemprop="datePublished"
                      content="{{ get_the_date('c') }}">{{ get_the_date('d.m.Y') }}</time>
              </span>
              @if (! empty($categories))
                <span class="text-brand-text/40" aria-hidden="true">•</span>
                <span class="font-semibold text-accent-ink">{{ $categories[0]->name }}</span>
              @endif
            </div>

            <div class="mt-6 text-base leading-[1.7] text-brand-text
                        [&_p]:mt-5
                        [&_h2]:mt-10 [&_h2]:text-[26px] [&_h2]:font-semibold [&_h2]:leading-[1.25] [&_h2]:text-brand-heading md:[&_h2]:text-[30px]
                        [&_h3]:mt-8 [&_h3]:text-xl [&_h3]:font-semibold [&_h3]:leading-[1.35] [&_h3]:text-brand-heading
                        [&_blockquote]:my-8 [&_blockquote]:border-l-4 [&_blockquote]:border-accent [&_blockquote]:pl-6 [&_blockquote]:text-lg [&_blockquote]:not-italic [&_blockquote]:text-brand-heading [&_blockquote]:leading-[1.6]
                        [&_blockquote_p]:mt-0
                        [&_ul]:my-5 [&_ul]:list-disc [&_ul]:pl-6 [&_ul]:space-y-2
                        [&_ol]:my-5 [&_ol]:list-decimal [&_ol]:pl-6 [&_ol]:space-y-2
                        [&_a]:text-accent-ink [&_a]:underline [&_a]:underline-offset-2 [&_a:hover]:text-brand-heading
                        [&_strong]:font-semibold [&_strong]:text-brand-heading
                        [&_img]:my-6 [&_img]:h-auto [&_img]:w-full [&_img]:rounded-[20px]">
              @php(the_content())
            </div>

            {{-- Tags --}}
            @if (! empty($tags))
              <div class="mt-10 flex flex-wrap items-center gap-2 border-t border-brand-text/15 pt-6">
                <span class="text-sm font-semibold text-brand-heading">{{ __('Метки:', 'sage') }}</span>
                @foreach ($tags as $tag)
                  <a href="{{ get_tag_link($tag) }}"
                     class="rounded-full border border-brand-text/20 px-3 py-1 text-sm leading-[1.5] text-brand-text transition-colors hover:border-accent hover:text-accent-light">
                    {{ $tag->name }}
                  </a>
                @endforeach
              </div>
            @endif

          </article>
        </div>
      </section>

      @include('partials.related-posts')

      @include('sections.cta-band')
    </div>
    @endif
  @endwhile
@endsection
