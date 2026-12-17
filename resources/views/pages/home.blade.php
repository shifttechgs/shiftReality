@extends('layouts.app')

{{-- The hero is the Infinity Room, deep navy: the header rests light-on-dark. --}}
@section('body_class', 'has-hero-photo')

@section('title', 'Reality Shift · Zimbabwe\'s Optical Illusion Experience · Harare')
@section('description', 'Your brain is about to be lied to. Mind-bending illusion rooms at Westgate Shopping Complex, Harare. Zimbabwe\'s first optical illusion experience. Entry from $15. Book now.')

@push('head')
<script type="application/ld+json">
@php echo json_encode([
    '@context'   => 'https://schema.org',
    '@type'      => 'TouristAttraction',
    'name'       => config('shiftreality.name'),
    'description'=> config('shiftreality.description'),
    'url'        => config('shiftreality.url'),
    'address'    => [
        '@type'           => 'PostalAddress',
        'streetAddress'   => config('shiftreality.location.address'),
        'addressLocality' => config('shiftreality.location.city'),
        'addressCountry'  => config('shiftreality.location.country_code'),
    ],
    'geo' => [
        '@type'     => 'GeoCoordinates',
        'latitude'  => config('shiftreality.location.coordinates.lat'),
        'longitude' => config('shiftreality.location.coordinates.lng'),
    ],
    'openingHoursSpecification' => $openingHours->schema(),
    'priceRange' => '$15',
    'telephone'  => config('shiftreality.contact.phone'),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES); @endphp
</script>
@endpush

@section('content')

{{-- ══════════════════════════════════════════════════════════
     01 — HERO
     You land on a stairwell that never ends, drifting slowly down, with
     the rating, title and line bottom left, a booking card on the right
     (partials/hero-book: day, time, guests, name → /book), and under a
     faint line a link to every date (on phones, a short day + guests form).
     Built as slides after arlink28.com: add a room to $heroSlides and they
     take turns every 7s, switching through 30 horizontal blinds opening
     from the bottom up, with the count, thumbnails with progress lines
     and pause in the bar.
     Scrolling pins the hero (walk.js): the copy lifts away, you go down
     floor after floor, and the frame splits into a slice per room card; the slices fly
     to the cards' places and flip over into them (walk.js pulls the rooms
     up under the hero and holds them), so the hero hands straight on to
     the row.
     Without motion it's just the landing, then the rooms.
     ══════════════════════════════════════════════════════════ --}}
@php $rating = config('shiftreality.google_rating'); $heroV2 = request('hero') !== 'v1'; /* the photo tunnel is the hero (2026-12-17); ?hero=v1 shows the old tunnel picture */ @endphp
<section @class(['walk', 'walk--v2' => $heroV2]) id="hero" aria-labelledby="hero-heading" data-walk>
    {{-- The pin's spacer, written out: ScrollTrigger would otherwise wrap the
         stage in a new one, and moving the stage restarts the load-in --}}
    <div class="walk__pin">
    <div class="walk__stage">

        {{-- The landing's slides. One for now: the stairwell (slide 1, whose copy
             holds the h1, is written out below). Each further slide is a room,
             added here once there are real venue photos — 'rows' is its
             two-line title (the last row's 'accent' in blue), 'line' its line,
             'bg' its full-screen photo. With two or more, the bar shows the
             count, thumbnails with progress lines and pause, and they take turns. --}}
        @php
            // The picture drawn inside itself (stairwell.js), with what was measured on
            // it: its centre ('well'), its step in ('f'), its outer loop ('edge'); and its
            // opacity on the navy, wide / narrow ('glow': the white copy must read).
            // Testing the tunnel; ?bg=stairwell shows the stairwell to compare.
            $heroBgs = [
                'tunnel' => [
                    // baked darker (multiplied, so it stays crisp) and enlarged once, offline
                    'src' => 'images/walk/tunnel-2560.webp', 'thumb' => 'images/walk/tunnel-thumb.webp',
                    'label' => 'The endless tunnel', 'blurb' => 'A mirrored tunnel that keeps going, however far you go.',
                    'well' => ['well' => [0.5, 0.569], 'f' => 0.85, 'mode' => 'zoom'], 'glow' => [1, 1],
                ],
                'stairwell' => [
                    'src' => 'images/walk/stairwell-2560.webp', 'thumb' => 'images/walk/stairwell-thumb.webp',
                    'label' => 'The endless stair', 'blurb' => 'A stairwell that keeps going down, however far you go.',
                    'well' => [], 'glow' => [0.44, 0.4],
                ],
            ];
            // Hero v2 (?hero=v2): a tunnel lined with our visitors' photos (photo-tunnel.js,
            // WebGL2), one atlas of 16 photos; without WebGL2 it falls back to the tunnel picture
            $heroBgs['v2'] = [
                'kind' => 'photo-tunnel',
                'src' => 'images/walk/photo-atlas-2048.webp', 'src_small' => 'images/walk/photo-atlas-1024.webp',
                'thumb' => 'images/walk/tunnel-thumb.webp',
                'label' => 'Through the rooms', 'blurb' => 'A tunnel lined with our visitors, however far you go.',
                // the vanishing point on landing, wide x y / narrow x y (shares of the screen)
                'well' => ['vp' => [0.5, 0.3, 0.5, 0.26]], 'glow' => [1, 1],
                'fallback' => $heroBgs['tunnel']['src'], 'fallback_well' => $heroBgs['tunnel']['well'],
            ];
            $heroBg = $heroBgs[$heroV2 ? 'v2' : request('bg')] ?? $heroBgs['tunnel'];
            $heroSlides = [
                ['label' => $heroBg['label'], 'blurb' => $heroBg['blurb'], 'thumb' => $heroBg['thumb']],
                // ['label' => 'Infinity Room', 'blurb' => '…', 'thumb' => 'images/…-thumb.webp', 'bg' => 'images/…-2000.webp',
                //  'rows' => ['…', '…'], 'accent' => '…', 'line' => '…'],
            ];
            $multiSlide = count($heroSlides) > 1;
            $slideCount = str_pad(count($heroSlides), 2, '0', STR_PAD_LEFT);
        @endphp
        <div class="walk__intro" data-walk-intro>
            <div class="walk__lead">
                {{-- Slide 1 says what this is before the hook: the category and the
                     claim as the label, then the hook, then where and how much --}}
                <div class="walk__slides">
                    <div class="walk__slide is-on" data-walk-slide>
                        <p class="walk__eyebrow">Zimbabwe&rsquo;s first optical illusion experience</p>
                        <h1 class="walk__intro-title" id="hero-heading">
                            <span class="walk__row"><span>Your brain is about</span></span>
                            <span class="walk__row"><span>to be <span class="walk__accent">lied to.</span></span></span>
                        </h1>
                        <p class="walk__intro-sub">Walk-through illusion rooms at {{ config('shiftreality.location.address') }}, {{ config('shiftreality.location.city') }}. Entry from ${{ $visit['price_from'] }}.</p>
                    </div>
                    @foreach (array_slice($heroSlides, 1) as $s)
                        <div class="walk__slide walk__slide--live" data-walk-slide aria-hidden="true">
                            <p class="walk__intro-title">
                                <span class="walk__row"><span>{{ $s['rows'][0] }}</span></span>
                                <span class="walk__row"><span>{{ $s['rows'][1] }} <span class="walk__accent">{{ $s['accent'] }}</span></span></span>
                            </p>
                            <p class="walk__intro-sub">{{ $s['line'] }}</p>
                        </div>
                    @endforeach
                </div>

                {{-- The proof, right before the booking --}}
                <span class="walk__rating" role="img" aria-label="Rated {{ $rating }} out of 5, based on Google Reviews">
                    @include('partials.google-g', ['size' => 18, 'class' => 'walk__rating-g'])
                    <span class="walk__rating-score">{{ number_format($rating, 1) }}</span>
                    @include('partials.stars', ['rating' => $rating, 'size' => 14])
                    <span>Google Reviews</span>
                </span>

            </div>

            {{-- Book right here: a Book My Spot pill on the right that opens into the
                 booking card (partials/hero-book; hero-book.js). Without JS, or when
                 the server sent the card back with an error, it's open --}}
            <div @class(['walk__booker', 'is-open' => $errors->hasAny(['date', 'time', 'people'])]) data-booker>
                <button type="button" class="pill pill--amber pill--lg walk__open pill--book" data-booker-open aria-expanded="false" aria-controls="hero-book">
                    <span>Book My Spot</span>
                    <svg class="pill__arr" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </button>
                @include('partials.hero-book')
            </div>

            {{-- Under the faint line (with two or more slides the line is the
                 bar's): every date and groups on /book; on phones, where the card
                 doesn't fit, a short form instead — day and guests, then /book
                 opens with them filled in --}}
            @php $openDays = collect($days)->filter(fn ($d) => $d['slots'])->values(); @endphp
            <div class="walk__cta">
                {{-- Hero v2: the faint line is a horizon the tunnel drives (walk.js) --}}
                @if ($heroV2)<span class="walk__horizon" aria-hidden="true" data-walk-horizon></span>@endif
                <a href="{{ route('book') }}" class="walk__all">See all dates &amp; group visits <span aria-hidden="true">&rarr;</span></a>
                @if ($openDays->isNotEmpty())
                    <form class="walk__quick" method="GET" action="{{ route('book') }}" aria-label="Start a booking">
                        <label class="walk__field">
                            <span class="walk__field-label">Day</span>
                            <select name="date">
                                @foreach ($openDays as $day)
                                    <option value="{{ $day['date'] }}">{{ $day['today'] ? 'Today' : \Carbon\Carbon::parse($day['date'])->format('D j M') }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="walk__field walk__field--guests">
                            <span class="walk__field-label">Guests</span>
                            <select name="people">
                                @for ($n = 1; $n <= $booking['max_people']; $n++)
                                    <option value="{{ $n }}">{{ $n }}</option>
                                @endfor
                            </select>
                        </label>
                        <button type="submit" class="pill pill--amber pill--lg walk__book pill--book"><span>Book My Spot</span><svg class="pill__arr" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg></button>
                    </form>
                @endif
            </div>

            {{-- The slider bar, after arlink28.com's: under a faint line, the slide's
                 caption and count (rolling in) and blurb on the left; thumbnails
                 with a filling progress line, and pause, on the right. Only with
                 two or more slides --}}
            @if ($multiSlide)
            <div class="walk__bar" data-walk-bar>
                <div class="walk__bar-info" aria-live="polite">
                    <p class="walk__bar-line">
                        <span class="walk__roll" data-walk-roll>
                            @foreach ($heroSlides as $i => $s)
                                <span @class(['is-on' => $i === 0])>Illusion <i>|</i> {{ $s['label'] }}</span>
                            @endforeach
                        </span>
                        <span class="walk__bar-count">
                            <span class="walk__roll" data-walk-roll>
                                @foreach ($heroSlides as $i => $s)
                                    <span @class(['is-on' => $i === 0])>{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                @endforeach
                            </span>
                            <i>/</i> {{ $slideCount }}
                        </span>
                    </p>
                    <p class="walk__bar-blurb walk__roll" data-walk-roll>
                        @foreach ($heroSlides as $i => $s)
                            <span @class(['is-on' => $i === 0])>{{ $s['blurb'] }}</span>
                        @endforeach
                    </p>
                </div>
                <div class="walk__bar-nav">
                    <ul class="walk__thumbs">
                        @foreach ($heroSlides as $i => $s)
                            <li>
                                <button type="button" @class(['is-on' => $i === 0]) data-walk-thumb="{{ $i }}" aria-label="Show slide {{ $i + 1 }}: {{ $s['label'] }}">
                                    <span class="walk__thumb-num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}.</span>
                                    <span class="walk__thumb-frame"><img src="{{ asset($s['thumb']) }}" alt="" width="240" height="160" loading="lazy"></span>
                                    <span class="walk__thumb-bar"><span data-walk-progress></span></span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    <button type="button" class="walk__pause" aria-label="Pause slides" aria-pressed="false" data-walk-pause>
                        <svg class="walk__pause-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14M16 5v14"/></svg>
                        <svg class="walk__play-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5v15l12-7.5z"/></svg>
                    </button>
                </div>
            </div>
            @endif
        </div>

        {{-- Hero v2: pause / play for the photo tunnel (it moves on its own) --}}
        @if ($heroV2)
            <button type="button" class="walk__motion" data-walk-motion aria-pressed="false">
                <svg class="walk__motion-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14M16 5v14"/></svg>
                <svg class="walk__motion-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5v15l12-7.5z"/></svg>
                <span class="walk__motion-label" data-walk-motion-label>Pause</span>
            </button>
        @endif

        {{-- The well that never ends (stairwell.js): $heroBg, drawn inside itself,
             dimmed on the navy (walk.js) --}}
        <canvas class="walk__well is-on" aria-hidden="true" data-walk-well data-walk-bg
                @isset($heroBg['kind']) data-kind="{{ $heroBg['kind'] }}" data-src-small="{{ asset($heroBg['src_small']) }}"
                    data-fallback="{{ asset($heroBg['fallback']) }}" data-fallback-well='@json((object) $heroBg['fallback_well'])' @endisset
                data-src="{{ asset($heroBg['src']) }}"
                data-well='@json((object) $heroBg['well'])' data-glow='@json($heroBg['glow'])'></canvas>

        {{-- Each further slide's photo, under the copy (see $heroSlides) --}}
        @foreach (array_slice($heroSlides, 1) as $s)
            <img class="walk__slide-bg" data-walk-bg src="{{ asset($s['bg']) }}" alt="" aria-hidden="true" decoding="async" loading="lazy">
        @endforeach

    </div>
    </div>
</section>

{{-- ══════════════════════════════════════════════════════════
     02 — THE ROOMS
     On the off-white: eyebrow + heading left, a line and a quiet link to
     the rooms right, then the rooms as one row of upright cards, the
     whole set in one screen (2 × 2 on tablets, a swipe row on phones).
     Each card's stage is that room's live illusion: rooms.js turns it as
     the card scrolls up, and the looping ones play on hover (on screen,
     on touch), with the others dimming; then "• tagline" and the name.
     ══════════════════════════════════════════════════════════ --}}
<section class="rooms" id="rooms" aria-labelledby="rooms-heading">
    <div class="container">

        <div class="rooms__intro">
            <div>
                <p class="rooms__eyebrow">The rooms</p>
                <h2 class="rooms__heading" id="rooms-heading" data-split>
                    Rooms that lie.<br>Zero explanations.
                </h2>
            </div>
            <div class="rooms__aside">
                <p class="rooms__sub">
                    Each room is designed to make you question something you've taken for granted your entire life.
                    You'll walk out differently than you walked in.
                </p>
                <a href="{{ route('experience') }}" class="pill pill--amber pill--lg" >
                    <span>Explore the rooms</span>
                    <svg class="pill__arr" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>

        <div class="rooms__grid" data-rooms>
            @foreach ($shifts as $shift)
                <article class="room-card" data-room="{{ $shift['slug'] }}" aria-labelledby="room-{{ $shift['slug'] }}" data-walk-card
                         @if (! empty($shift['photo_real'])) data-room-photo @endif>
                    <div @class(['room-card__stage', 'room-card__stage--dark' => $shift['slug'] === 'infinity']) data-room-stage>
                        @if (! empty($shift['photo_real']))
                            {{-- A real photo of the room, in place of its drawing --}}
                            <img class="room-card__photo" src="{{ asset($shift['photo']) }}"
                                 srcset="{{ asset($shift['photo']) }} 800w, {{ asset(str_replace('-800.', '-1600.', $shift['photo'])) }} 1086w"
                                 sizes="(max-width: 600px) 80vw, (max-width: 1100px) 45vw, 25vw"
                                 alt="{{ $shift['photo_alt'] ?? $shift['title'] }}" loading="lazy" decoding="async">
                        @else
                            @include('partials.rooms.' . $shift['slug'])
                            <p class="room-card__hint" aria-hidden="true">{{ $shift['hint'] }}</p>
                        @endif
                    </div>
                    <div class="room-card__body">
                        <p class="room-card__meta">
                            <span class="room-card__tag">{{ $shift['tagline'] }}</span>
                        </p>
                        <h3 class="room-card__title" id="room-{{ $shift['slug'] }}">
                            <a href="{{ route('experience') }}">{{ $shift['title'] }}</a>
                        </h3>
                    </div>
                </article>
            @endforeach
        </div>

    </div>
</section>

{{-- ══════════════════════════════════════════════════════════
     03 — VISITOR MOMENTS
     After Artora's "Permanent Collections": eyebrow + heading centred, then
     a stacked carousel — one big photo in the middle, the next ones each
     side smaller and behind it — with prev/next round the caption
     ("• In the room" + the room). Moves only when asked (moments.js).
     Ours only: it opens on the front desk (config moments_lead), then the
     kaleidoscope, our visitors' photos (visitor_photos), the rooms' photos
     and the extra ones (hero_extras); no stand-ins.
     ══════════════════════════════════════════════════════════ --}}
@php
    // [image, srcset, upside down?, meta, title]
    $momentLead = config('shiftreality.moments_lead');
    $momentSlides = collect($momentLead ? [[$momentLead[0], asset($momentLead[0]) . ' 800w, ' . asset(str_replace('-800.', '-1600.', $momentLead[0])) . ' 1001w', false, $momentLead[1], $momentLead[2]]] : [])
        ->merge(collect($shifts)->filter(fn ($s) => ! empty($s['hero_photo']))
            ->map(fn ($s) => [str_replace('-2064.', '-1000.', $s['hero_photo']), asset(str_replace('-2064.', '-1000.', $s['hero_photo'])) . ' 750w, ' . asset($s['hero_photo']) . ' 1548w', true, 'In the room', $s['title']]))
        ->merge(collect(config('shiftreality.visitor_photos'))
            ->map(fn ($v) => [$v[0], asset($v[0]) . ' 800w, ' . asset(str_replace('-800.', '-1600.', $v[0])) . ' 1600w', false, $v[1], $v[2]]))
        ->merge(collect($shifts)->filter(fn ($s) => ! empty($s['photo']))
            ->map(fn ($s) => [$s['photo'], asset($s['photo']) . ' 800w, ' . asset(str_replace('-800.', '-1600.', $s['photo'])) . ' 1600w', false, 'In the room', $s['title']]))
        ->merge(collect(config('shiftreality.hero_extras'))
            ->map(fn ($p) => [$p, asset($p) . ' 800w, ' . asset(str_replace('-800.', '-1600.', $p)) . ' 1600w', false, 'Photos encouraged', 'Every corner is a backdrop']))
        ->values();
@endphp
<section class="moments" aria-labelledby="moments-heading">
    <div class="container">
        <div class="moments__intro">
            <p class="moments__eyebrow">Visitor moments</p>
            <h2 class="moments__heading" id="moments-heading" data-split>
                Come for the illusions.<br>Leave with lifetime memories.
            </h2>
        </div>
    </div>

    <div class="moments__carousel" data-moments>
        <div class="moments__stage">
            @foreach ($momentSlides as $i => [$src, $srcset, $flip, $meta, $title])
                <figure @class(['moments__slide', 'moments__slide--flip' => $flip])
                        data-meta="{{ $meta }}" data-title="{{ $title }}" style="--i: {{ $i }}">
                    <img src="{{ asset($src) }}" srcset="{{ $srcset }}" sizes="(max-width: 700px) 70vw, 500px"
                         alt="" loading="lazy" decoding="async">
                </figure>
            @endforeach
        </div>

        <div class="moments__nav">
            <button type="button" class="moments__arrow" data-moments-prev aria-label="Previous photo">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            </button>
            <div class="moments__caption" aria-live="polite">
                <p class="moments__meta"><span data-moments-meta>{{ $momentSlides[0][3] }}</span></p>
                <p class="moments__title" data-moments-title>{{ $momentSlides[0][4] }}</p>
            </div>
            <button type="button" class="moments__arrow" data-moments-next aria-label="Next photo">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        </div>

        {{-- Pause / play for the autoplay (moments.js); its ring fills up to the next step --}}
        <button type="button" class="moments__pause" data-moments-pause aria-pressed="false" aria-label="Pause the slideshow">
            <svg class="moments__ring" viewBox="0 0 40 40" aria-hidden="true">
                <circle cx="20" cy="20" r="19" pathLength="1"/>
                <circle class="moments__ring-fill" cx="20" cy="20" r="19" pathLength="1"/>
            </svg>
            <svg class="moments__pause-icon" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14M16 5v14"/></svg>
            <svg class="moments__play-icon" width="14" height="14" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5v15l12-7.5z"/></svg>
        </button>
    </div>
</section>


{{-- ══════════════════════════════════════════════════════════
     04 — INLINE CTA
     The visit band (partials/visit-band), mid-page, as a card: the picture
     (config band_bg) dimmed behind it, the rooms listed beside the headline,
     the ask and the pill in a bar along its foot. The final band matches.
     Plain facts only (no countdowns, no claims about other visitors).
     ══════════════════════════════════════════════════════════ --}}
@include('partials.visit-band', [
    'headingId' => 'inline-cta-heading',
    'eyebrow'   => 'The rooms',
    {{-- each phrase kept whole (no lone "like.") --}}
    'title'     => '<span class="nowrap">Book a time.</span> <span class="nowrap">Walk in.</span><br><span class="nowrap">Stay as long as you like.</span>',
    {{-- non-breaking hyphen keeps "Walk-ins" whole --}}
    'sub'       => 'Walk&#8209;ins are welcome when there\'s space. Weekends and public holidays are the busiest, so booking ahead holds your time.',
    'pill'      => 'Book My Spot',
    'bg'        => config('shiftreality.band_bg'),
    'ask'       => 'Ready to question everything?',
])

{{-- ══════════════════════════════════════════════════════════
     05 — SOCIAL PROOF
     Layout after arlink28.com's "Happy travellers": the intro, then three
     columns. Left, a tint card: the Google score, the visit's plain facts
     and the ask. Middle, a visitor photo with the featured quote in a flat
     navy panel (no scrim). Right, the other reviews rising in a vertical
     marquee (the user asked for it, 2026-11-01).
     ══════════════════════════════════════════════════════════ --}}
<section class="reviews-section section" id="reviews" aria-labelledby="reviews-heading">
    <div class="container">

        {{-- Eyebrow and heading left, the line right, as the other sections --}}
        <div class="reviews-section__intro">
            <div>
                <p class="reviews-section__eyebrow">Visitor reviews</p>
                <h2 class="reviews-section__title" id="reviews-heading" data-split>
                    Harare can't stop<br>talking about it.
                </h2>
            </div>
            <p class="reviews-section__tagline" data-scrub>
                Walk in sceptical, walk out arguing about what you saw.
                Here's what visitors said.
            </p>
        </div>

        @php
            $googleRating = config('shiftreality.google_rating');
            $reviewsUrl   = config('shiftreality.google_reviews_url');
            $reviewsPhoto = config('shiftreality.reviews_photo');
            [$lead, $others] = [$testimonials[0] ?? null, array_slice($testimonials, 1)];
            // initials for each reviewer's mark: "Tatenda M." → "TM"
            $initials = fn ($name) => collect(preg_split('/\s+/', trim($name)))
                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('');
            // The card's facts, from config only: when we're open, how long, who can come
            $openHours = collect(config('shiftreality.hours'))->filter();
            $sameHours = $openHours->unique(fn ($h) => implode('-', $h))->count() === 1;
            $openLine  = ($openHours->count() === 7 ? 'Every day' : $openHours->count() . ' days a week')
                . ($sameHours && $openHours->isNotEmpty() ? ', ' . $openHours->first()[0] . ' to ' . $openHours->first()[1] : '');
            $reviewFacts = [
                ['Open',  $openLine],
                ['Visit', config('shiftreality.visit.duration')],
                ['Ages',  config('shiftreality.visit.min_age') . ' and up'],
            ];
        @endphp

        <div class="reviews">
            {{-- Left: the score, the facts, the ask --}}
            <div class="reviews__card" data-scrub>
                <div class="reviews__score">
                    <p class="reviews__score-value" aria-hidden="true">
                        <span data-count-to="{{ $googleRating }}">{{ number_format($googleRating, 1) }}</span><span class="reviews__score-max">/5</span>
                    </p>
                    <div class="reviews__score-side">
                        @include('partials.stars', ['rating' => $googleRating, 'size' => 16])
                        <p class="reviews__score-source">
                            @include('partials.google-g', ['size' => 16])
                            <span>Rated {{ number_format($googleRating, 1) }} out of 5 on Google</span>
                        </p>
                    </div>
                </div>

                <dl class="ticket__terms reviews__facts">
                    @foreach ($reviewFacts as [$term, $fact])
                        <div class="ticket__term">
                            <dt>{{ $term }}</dt>
                            <dd>{{ $fact }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="reviews__ask">
                    <p>Ready to see it for yourself?</p>
                    <div class="reviews__actions">
                        <a href="{{ route('book') }}" class="pill pill--amber pill--book"><span>Book My Spot</span><svg class="pill__arr" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg></a>
                        @if ($reviewsUrl)
                            <a href="{{ $reviewsUrl }}" class="reviews__all" target="_blank" rel="noopener">
                                All reviews
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Middle: a visitor photo, the featured quote in a flat navy panel on it --}}
            @if ($lead)
                <figure class="reviews__feature" data-scrub>
                    @if ($reviewsPhoto)
                        <img src="{{ asset($reviewsPhoto[0]) }}"
                             srcset="{{ asset($reviewsPhoto[0]) }} 800w, {{ asset(str_replace('-800.', '-1600.', $reviewsPhoto[0])) }} 1086w"
                             sizes="(max-width: 700px) 100vw, (max-width: 1023px) 50vw, 36vw"
                             alt="{{ $reviewsPhoto[1] }}" loading="lazy" decoding="async">
                    @endif
                    <div class="reviews__feature-panel">
                        @include('partials.stars', ['rating' => $lead['rating'], 'size' => 14])
                        <span class="sr-only">Rated {{ $lead['rating'] }} out of 5.</span>
                        <blockquote class="reviews__feature-text">“{{ $lead['quote'] }}”</blockquote>
                        <figcaption class="reviews__feature-who">{{ $lead['name'] }} · {{ $lead['detail'] }}</figcaption>
                    </div>
                </figure>
            @endif

            {{-- Right: the other reviews as a vertical marquee (as arlink28.com's), rising
                 on a loop. The set is printed twice so the loop is seamless; the copy is
                 hidden from screen readers. Pauses on hover; still with reduced motion. --}}
            @if ($others)
                <div class="reviews__stack" data-scrub style="--marquee-time: {{ count($others) * 9 }}s">
                    <div class="reviews__track">
                        @foreach ([false, true] as $copy)
                            <div class="reviews__set" @if ($copy) aria-hidden="true" @endif>
                                @foreach ($others as $t)
                                    <figure class="quote">
                                        @include('partials.stars', ['rating' => $t['rating'], 'size' => 13])
                                        <span class="sr-only">Rated {{ $t['rating'] }} out of 5.</span>
                                        <blockquote class="quote__text">“{{ $t['quote'] }}”</blockquote>
                                        <figcaption class="quote__who">
                                            <span class="quote__mark" aria-hidden="true">{{ $initials($t['name']) }}</span>
                                            <span class="quote__name">{{ $t['name'] }}</span>
                                            <span class="quote__tag">{{ $t['detail'] }}</span>
                                        </figcaption>
                                    </figure>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

    </div>
</section>

{{-- ══════════════════════════════════════════════════════════
     06 — ABOUT REALITY SHIFT
     After Artora's About band: solid deep navy, full bleed. Left: the
     eyebrow, a photo and where we are. Right: the line, a paragraph, one
     white pill, a hairline and two numbers that count up. Facts only from
     config (days open a week, the Google rating) — no invented history.
     The photos are ours: the walk-in kaleidoscope (config about_photo), which
     opens out of its logo as it scrolls in, then a slideshow of the rooms
     (about_more): each next photo opens out of a triangle (about.js), with
     the room's name and a pause button with a timer ring on the frame.
     ══════════════════════════════════════════════════════════ --}}
@php
    $aboutPhoto = config('shiftreality.about_photo');
    $aboutSlides = $aboutPhoto
        ? collect([[$aboutPhoto[0], $aboutPhoto[1], 'Walk-in Kaleidoscope']])->merge(config('shiftreality.about_more', []))
        : collect();
    $aboutRating = config('shiftreality.google_rating');
    $aboutDaysOpen = collect(config('shiftreality.hours'))->filter()->count();
    $aboutMinAge = config('shiftreality.visit.min_age');
@endphp
<section class="about" id="about" aria-labelledby="about-heading">
    <div class="container about__grid">

        <div class="about__side">
            <p class="about__eyebrow">About Reality Shift</p>
            @if ($aboutPhoto)
                <figure class="about__photo" data-reveal-at="{{ $aboutPhoto[2] ?? '50 40' }}" data-about-slides>
                    <div class="about__frame">
                        @foreach ($aboutSlides as $i => [$src, $alt, $name])
                            <img @class(['about__slide', 'is-on' => $i === 0])
                                 src="{{ asset($src) }}"
                                 srcset="{{ asset($src) }} 800w, {{ asset(str_replace('-800.', '-1600.', $src)) }} 1600w"
                                 sizes="(max-width: 900px) 90vw, 34rem"
                                 alt="{{ $alt }}" data-name="{{ $name }}"
                                 @if ($i) aria-hidden="true" @endif
                                 loading="lazy" decoding="async">
                        @endforeach
                    </div>
                    @if ($aboutSlides->count() > 1)
                        <figcaption class="about__caption">
                            <span class="about__name" data-about-name aria-live="off">{{ $aboutSlides[0][2] }}</span>
                            <button type="button" class="about__pause" data-about-pause aria-pressed="false" aria-label="Pause the slideshow">
                                <svg class="about__ring" viewBox="0 0 40 40" aria-hidden="true">
                                    <circle cx="20" cy="20" r="19" pathLength="1"/>
                                    <circle class="about__ring-fill" cx="20" cy="20" r="19" pathLength="1"/>
                                </svg>
                                <svg class="about__pause-icon" width="12" height="12" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14M16 5v14"/></svg>
                                <svg class="about__play-icon" width="12" height="12" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5v15l12-7.5z"/></svg>
                            </button>
                        </figcaption>
                    @endif
                </figure>
            @endif
            <p class="about__where">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                {{ config('shiftreality.location.address') }}, {{ config('shiftreality.location.city') }}
            </p>
        </div>

        <div class="about__main">
            <h2 class="about__heading" id="about-heading" data-split>
                More than a museum.<br>Where reality bends.
            </h2>
            <p class="about__text">
                Reality Shift is Zimbabwe's first optical illusion experience: rooms built to make you
                question something you've taken for granted your entire life. No experience needed, no age too old.
                Bring your eyes, your people and a camera.
            </p>
            <a href="{{ route('experience') }}" class="pill pill--amber pill--lg about__pill">
                <span>Explore the rooms</span>
                <svg class="pill__arr" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </a>

            <dl class="about__stats">
                <div>
                    <dt>Days a week, open</dt>
                    <dd data-count-to="{{ $aboutDaysOpen }}">{{ $aboutDaysOpen }}</dd>
                </div>
                <div>
                    <dt>Google rating</dt>
                    <dd><span data-count-to="{{ number_format($aboutRating, 1) }}">{{ number_format($aboutRating, 1) }}</span><span class="about__unit">/5</span></dd>
                </div>
                <div>
                    <dt>Years and up, welcome</dt>
                    <dd><span data-count-to="{{ $aboutMinAge }}">{{ $aboutMinAge }}</span><span class="about__unit">+</span></dd>
                </div>
            </dl>
        </div>

    </div>
</section>


{{-- ══════════════════════════════════════════════════════════
     07 — PRICING
     One ticket, drawn as one: a deep-navy stub with the price, the action
     and the live status; a perforated tear; the rest of the ticket lists
     what it buys, with a pointer to group rates. (The old "Plan your visit"
     section is gone — hours and directions live in the footer.)
     ══════════════════════════════════════════════════════════ --}}
@php
    $fillPrice = fn ($text) => strtr((string) $text, [
        ':price'    => $visit['price_from'],
        ':duration' => str_replace(' ', "\u{00A0}", $visit['duration']),   // never split "1.5 – 2.5 hours" across lines
        ':min_age'  => $visit['min_age'],
        ':rooms'    => collect($shifts)->pluck('title')->implode(', '),
    ]);
    $ticket = config('shiftreality.pricing');
    $ticketStatus = $openingHours->status();
@endphp
<section class="pricing" id="pricing" aria-labelledby="pricing-heading">
    <div class="container">

        <div class="pricing__intro">
            <div>
                <p class="pricing__eyebrow">Tickets</p>
                <h2 class="pricing__title" id="pricing-heading" data-split>One ticket.<br>Every room.</h2>
            </div>
            <p class="pricing__sub">Book online to guarantee your slot, or walk in when there's space. Then take your time inside.</p>
        </div>

        <div class="ticket" data-scrub>
            {{-- The stub: price, the one action, and whether we're open right now --}}
            <div class="ticket__stub">
                <h3 class="ticket__name">{{ $ticket['name'] }}</h3>
                <p class="ticket__price">
                    @if ($ticket['price'] !== null)
                        <span class="ticket__figure">${{ $fillPrice($ticket['price']) }}</span>
                    @else
                        <span class="ticket__figure">On request</span>
                    @endif
                    <span class="ticket__unit">{{ $ticket['unit'] }}</span>
                </p>
                <a href="{{ route('book') }}" class="pill pill--amber pill--lg ticket__pill pill--book">
                    <span>Book My Spot</span>
                    <svg class="pill__arr" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                </a>
                <p @class(['ticket__status', 'is-open' => $ticketStatus['open']])>
                    <span class="ticket__dot" aria-hidden="true"></span>
                    {{ $ticketStatus['label'] }}&nbsp;· {{ $ticketStatus['detail'] }}
                </p>
            </div>

            {{-- The tear: a dashed line between two notches --}}
            <span class="ticket__tear" aria-hidden="true"></span>

            {{-- What it buys, as the back of a real ticket: its printed terms,
                 a small label and the plain fact, row by row --}}
            <div class="ticket__body">
                <p class="ticket__label">Every ticket</p>
                <dl class="ticket__terms">
                    @foreach ($ticket['terms'] as [$term, $fact])
                        <div class="ticket__term">
                            <dt>{{ $term }}</dt>
                            <dd>{{ $fillPrice($fact) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>

        {{-- Groups, in one strip under the ticket (was its own section): the
             occasions from config, the two perks, and the enquiry on WhatsApp --}}
        @php
            $groupWhatsApp = 'https://wa.me/' . config('shiftreality.contact.whatsapp')
                . '?text=' . rawurlencode('Hi Reality Shift! I\'d like to enquire about a group booking.');
        @endphp
        <div class="group-strip" id="groups" data-scrub>
            <div class="group-strip__copy">
                <h3 class="group-strip__title">Coming as a group?</h3>
                <p class="group-strip__line">Group rates and priority entry. Tell us your date and we'll handle the rest.</p>
                <ul class="group-strip__tags" aria-label="Popular group occasions">
                    @foreach (config('shiftreality.groups.occasions') as $occasion)
                        <li>{{ $occasion['title'] }}</li>
                    @endforeach
                </ul>
            </div>
            <a href="{{ $groupWhatsApp }}" class="pill pill--amber pill--lg group-strip__pill" target="_blank" rel="noopener">
                <span>Enquire on WhatsApp</span>
                <svg class="pill__arr" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
            </a>
        </div>

    </div>
</section>

{{-- ══════════════════════════════════════════════════════════
     08 — FAQ
     The last doubts, cleared right before the final ask. Centred: the
     eyebrow, heading and line, then the questions as hairline rows. The
     section holds still while you scroll, and the scroll walks down the
     questions: the one you're on opens, the last one closes (faq-pin.js).
     Tapping a question goes to it.
     Rendered all open, so without JS or motion every answer simply shows.
     (Scoped as .faq-home: /pricing keeps its own FAQ look.)
     ══════════════════════════════════════════════════════════ --}}
<section class="faq-home" id="faq" aria-labelledby="faq-heading">
    <div class="container">
      <div class="faq-home__pin" data-faq-pin>

        {{-- Left: the index. The heading, the questions (each still holds its
             answer for screen readers and phones), where the scroll is, and
             a way out for a question that isn't here --}}
        <div class="faq-home__index">
            <div class="faq-home__intro">
                <p class="faq-home__eyebrow">FAQ</p>
                <h2 class="faq-home__title" id="faq-heading" data-split>Good to know.</h2>
                <p class="faq-home__sub">The questions people ask most before they book.</p>
            </div>

            <div class="faq faq-home__list" role="list" data-faq-scroll>
                @foreach ($faq as $i => $item)
                    <div class="faq__item is-open" role="listitem">
                        <button class="faq__question" aria-expanded="true" aria-controls="faq-a-{{ $i }}" id="faq-q-{{ $i }}">
                            <span class="faq-home__num" aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="faq-home__q">{{ $item['question'] }}</span>
                            <span class="faq__icon" aria-hidden="true"></span>
                        </button>
                        <div class="faq__answer" id="faq-a-{{ $i }}" role="region" aria-labelledby="faq-q-{{ $i }}">
                            <div class="faq__answer-clip">
                                @isset($item['photo'])
                                    <img class="faq-home__strip" src="{{ asset($item['photo'].'-800.webp') }}" alt="" loading="lazy" decoding="async" width="800" height="400">
                                @endisset
                                <p class="faq__answer-inner">{{ $item['answer'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Where the scroll is in the questions (faq-pin.js fills it) --}}
            <div class="faq-home__progress" aria-hidden="true" data-faq-progress>
                <span class="faq-home__count"><span data-faq-at>01</span> / {{ str_pad(count($faq), 2, '0', STR_PAD_LEFT) }}</span>
                <span class="faq-home__bar"><span data-faq-fill></span></span>
            </div>

            <div class="faq-home__ask">
                <p class="faq-home__ask-line">Still wondering? Message us on WhatsApp.</p>
                <div class="faq-home__ask-actions">
                    <a href="https://wa.me/{{ config('shiftreality.contact.whatsapp') }}" class="pill pill--amber pill--lg" target="_blank" rel="noopener">
                        <span>Ask on WhatsApp</span>
                        <svg class="pill__arr" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
                    </a>
                    <a href="{{ route('faq') }}" class="faq-home__all">All questions</a>
                </div>
            </div>
        </div>

        {{-- Right: the stage (wide screens, in motion). The open question's
             photo, and its answer on a flat navy panel at the foot; the next
             photo opens out of a triangle as the scroll moves on (faq-pin.js).
             A copy of the answers above, so hidden from screen readers --}}
        <figure class="faq-home__stage" aria-hidden="true" data-faq-stage>
            @foreach ($faq as $i => $item)
                @isset($item['photo'])
                    <img @class(['faq-home__photo', 'is-on' => $i === 0])
                         src="{{ asset($item['photo'].'-1600.webp') }}"
                         srcset="{{ asset($item['photo'].'-800.webp') }} 800w, {{ asset($item['photo'].'-1600.webp') }} 1600w"
                         sizes="(min-width: 1024px) 45vw, 1px" alt="" loading="lazy" decoding="async">
                @endisset
            @endforeach
            <figcaption class="faq-home__panel">
                @foreach ($faq as $i => $item)
                    <span @class(['faq-home__answer', 'is-on' => $i === 0])>
                        <span class="faq-home__answer-num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="faq-home__answer-text">{{ $item['answer'] }}</span>
                    </span>
                @endforeach
            </figcaption>
        </figure>

      </div>

    </div>
</section>

{{-- ══════════════════════════════════════════════════════════
     09 — FINAL CTA
     The visit band again (a card, the same photo): the closing words,
     the visit's facts listed on the right (not the rooms again), and the
     bar with the ask and the pill.
     Hands over to the (light) footer.
     ══════════════════════════════════════════════════════════ --}}
@php
    $finalDays = collect(config('shiftreality.hours'))->filter()->count();
    $finalMap  = 'https://www.google.com/maps/search/?api=1&query='
        . rawurlencode(config('shiftreality.location.address') . ', ' . config('shiftreality.location.city'));
@endphp
@include('partials.visit-band', [
    'id'        => 'visit-today',
    'headingId' => 'final-heading',
    'eyebrow'   => 'Your visit',
    {{-- each phrase kept whole --}}
    'title'     => '<span class="nowrap">Question everything.</span><br><span class="nowrap">Starting today.</span>',
    'sub'       => 'Zimbabwe\'s first optical illusion experience. Come with your people and a camera.',
    'list'      => [
        [config('shiftreality.location.address') . ', ' . config('shiftreality.location.city'), $finalMap],
        ['Entry from $' . $visit['price_from'], route('pricing')],
        ['Ages ' . $visit['min_age'] . ' and up', null],
        [$finalDays === 7 ? 'Open every day' : 'Open ' . $finalDays . ' days a week', null],
    ],
    'ask'       => 'Pick a day and time.',
    'pill'      => 'Book My Spot',
    'bg'        => config('shiftreality.band_bg'),
])

@endsection
