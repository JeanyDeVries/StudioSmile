@php
  $a       = $attributes;
  $bg      = $a->backgroundColor ?: '#ECE5D3';
  $fg      = $a->textColor       ?: '#4A5844';
  $cardBg  = $a->cardColor       ?: '#FDFCF8';
  $star    = $a->starColor       ?: '#8FA4A6';
  $reviews = array_values((array) ($a->reviews ?? []));
  $heading = $a->heading ?? 'Wat klanten zeggen';
  $eyebrow = $a->eyebrow ?? 'Reviews';
  $anchor  = sanitize_title($a->anchorId ?? 'reviews');

  $googleUrl   = trim((string) ($a->googleUrl ?? ''));
  $writeUrl    = trim((string) ($a->googleWriteUrl ?? ''));
  $rating      = trim((string) ($a->googleRating ?? ''));
  $count       = trim((string) ($a->googleCount ?? ''));
  $showGoogle  = $googleUrl !== '' || $writeUrl !== '';
@endphp
<section @if($anchor) id="{{ $anchor }}" @endif class="client-reviews {{ $a->className ?? '' }}"
  style="background-color: {{ $bg }}; color: {{ $fg }}; --card-bg: {{ $cardBg }}; --star: {{ $star }};">
  <div class="shell">
    <header class="cr-head reveal">
      @if($eyebrow)
        <span class="eyebrow">{{ $eyebrow }}</span>
      @endif
      <h2 class="cr-title h-1" style="{{ \App\sg_typography_style($a) }}">{!! $heading !!}</h2>
    </header>

    <div class="cr-grid {{ count($reviews) > 3 ? 'cr-grid--scroll' : '' }} reveal" @if(count($reviews) > 3) tabindex="0" aria-label="Reviews, scroll voor meer" @endif>
      @forelse($reviews as $review)
        <figure class="cr-card">
          @if(!empty($review['stars']))
            <div class="cr-stars" aria-label="{{ (int) $review['stars'] }} van 5 sterren">
              @for($s = 0; $s < 5; $s++)
                <span class="cr-star {{ $s < (int) $review['stars'] ? 'cr-star--filled' : 'cr-star--empty' }}" aria-hidden="true">★</span>
              @endfor
            </div>
          @endif
          <blockquote class="cr-quote" style="{{ \App\sg_typography_style($a, 'quote') }}">{!! wp_kses_post($review['quote'] ?? '') !!}</blockquote>
          <figcaption class="cr-byline">
            <span class="cr-name" style="{{ \App\sg_typography_style($a, 'name') }}">{{ $review['name'] ?? '' }}</span>
            @if(!empty($review['tag']))
              <span class="cr-tag">{{ $review['tag'] }}</span>
            @endif
          </figcaption>
        </figure>
      @empty
        <p class="cr-empty">Voeg reviews toe via het blok in de editor.</p>
      @endforelse
    </div>

    @if($showGoogle)
      <div class="cr-google reveal">
        <span class="cr-google-mark" aria-hidden="true">
          <svg viewBox="0 0 48 48" width="26" height="26"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
        </span>
        <span class="cr-google-text">
          @if($rating !== '')
            <strong>{{ $rating }}</strong> <span class="cr-google-stars" aria-hidden="true">★★★★★</span>
            @if($count !== '') <span class="cr-google-count">· {{ $count }} reviews</span> @endif
            <span class="cr-google-on">op Google</span>
          @else
            {{ $a->googleIntro ?: 'Ook reviews op Google' }}
          @endif
        </span>
        <span class="cr-google-links">
          @if($googleUrl !== '')
            <a class="btn-link" href="{{ $googleUrl }}" target="_blank" rel="noopener">{{ $a->googleLinkText ?: 'Bekijk alle reviews' }}</a>
          @endif
          @if($writeUrl !== '')
            <a class="btn-link" href="{{ $writeUrl }}" target="_blank" rel="noopener">{{ $a->googleWriteText ?: 'Schrijf een review' }}</a>
          @endif
        </span>
      </div>
    @endif
  </div>
</section>
