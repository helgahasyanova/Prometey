{{--
  Doctor (person) card, shared by the homepage «Наши специалисты» section, the
  /nashi-sotrudniki/ listing and the «О центре» slider.

  It is a sibling of `components/post-card.blade.php`, not an extension of it.
  post-card is an *article* card: its metadata row is date + category, its image
  is a decorative 407/354 landscape thumbnail wrapped in an aria-hidden link, and
  it carries an excerpt plus a «Читать далее» affordance. A doctor card is a
  *person* card — the portrait is the content (so the image alt is the person's
  name, never empty), there is no date, and the second line is the role. Forcing
  all of that into post-card would mean four new props and two contradictory
  image-alt/aria contracts in one component, while the homepage team markup
  would still be a separate copy. Instead this component is the extraction of
  that existing homepage card, so the listing and the homepage share one
  definition and cannot drift.

  The whole card is a single anchor: one tab stop per doctor, the accessible name
  is the name + role, and the focus ring is visible on the keyboard path. The
  portrait keeps its intrinsic 298/354 ratio via the class, so nothing shifts
  while it loads.

  `heading` lets each caller keep sane heading order: the homepage section has an
  `h2` section heading (so cards are `h3`), while the listing has only the page
  `h1` (so cards are `h2`).
--}}
@props([
  'image' => null,
  'url' => '#',
  'name' => '',
  'role' => null,
  'heading' => 'h3',
])

<article class="group">
  <a href="{{ $url }}"
     class="block rounded-[20px] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-accent-ink">
    <div class="relative overflow-hidden rounded-[20px]">
      <x-img src="{{ $image }}"
           alt="{{ $name }}"
           class="aspect-[298/354] w-full object-cover transition-transform duration-500 group-hover:scale-105"
           width="298"
           height="354"
           loading="lazy"
             sizes="third" />
    </div>

    <div class="mt-5 text-center">
      <{{ $heading }} class="text-xl font-semibold leading-[1.3] text-brand-heading">{{ $name }}</{{ $heading }}>
      @if ($role)
        <p class="m-0 mt-[5px] text-base leading-[1.6] text-brand-text">{{ $role }}</p>
      @endif
    </div>
  </a>
</article>
