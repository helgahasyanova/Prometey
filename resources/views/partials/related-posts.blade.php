@php
  $relatedExclude = (int) get_the_ID();
  $relatedPosts = get_posts([
      'post_type' => 'post',
      'post_status' => 'publish',
      'posts_per_page' => 3,
      'orderby' => 'rand',
      'post__not_in' => $relatedExclude > 0 ? [$relatedExclude] : [],
      'ignore_sticky_posts' => true,
      'no_found_rows' => true,
  ]);
@endphp

@if (! empty($relatedPosts))
  <section class="px-0 pb-[50px] lg:pb-[100px]" aria-label="{{ __('Другие статьи', 'sage') }}">
    <div class="site-container">
      <h2 class="text-[26px] font-semibold leading-[1.2] text-brand-heading md:text-[32px]">
        {{ __('Другие статьи', 'sage') }}
      </h2>

      <div class="mt-8 grid grid-cols-1 gap-[30px] md:grid-cols-3">
        @foreach ($relatedPosts as $relatedPost)
          <x-post-card
            :image="get_the_post_thumbnail_url($relatedPost, 'medium_large') ?: ''"
            :url="get_permalink($relatedPost)"
            :title="get_the_title($relatedPost)"
            :date="get_the_date('d.m.Y', $relatedPost)"
            :category="! empty(get_the_category($relatedPost)) ? get_the_category($relatedPost)[0]->name : null"
            :excerpt="get_the_excerpt($relatedPost)"
          />
        @endforeach
      </div>
    </div>
  </section>
@endif
