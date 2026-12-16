@php($block = $insightsData())

{{-- Section 13: latest blog posts, with an empty state until anything is published.
     The card itself lives in components/post-card.blade.php so the /blog/
     archive reuses the same markup instead of duplicating it. --}}
<section id="insights" class="py-[50px] lg:py-[100px]">
  <div class="site-container">
    <div class="flex flex-col items-center gap-2.5 md:gap-5 lg:gap-[60px]">
      <x-section-heading :tag="$block['tag']" :title="$block['title']" />

      @if (! empty($block['posts']))
        <div class="grid w-full grid-cols-1 gap-[30px] md:grid-cols-2 lg:grid-cols-3">
          @foreach ($block['posts'] as $post)
            <x-post-card
              :image="$post['image']"
              :url="$post['url']"
              :title="$post['title']"
              :date="$post['date']"
              :category="$post['category']"
              :excerpt="$post['excerpt']"
              :link-text="$block['link_text']" />
          @endforeach
        </div>
      @else
        <p class="m-0 text-base text-brand-text">{{ $block['empty_text'] }}</p>
      @endif
    </div>
  </div>
</section>
