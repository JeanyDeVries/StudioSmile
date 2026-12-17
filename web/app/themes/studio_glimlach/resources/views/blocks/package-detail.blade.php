@php
  $bg      = $attributes->backgroundColor ?? '#F7F4EB';
  $fg      = $attributes->textColor       ?? '#4A5844';
  // Fallbacks mirror the editor defaults: values equal to a JS default are
  // never serialized, so they'd otherwise disappear on the front end.
  $name    = $attributes->packageName ?? 'Newborn shoot';
  $sub     = $attributes->subtitle    ?? '0 – 2 weken';
  $price   = $attributes->price       ?? '€ 295';
  $desc    = $attributes->description ?? '';
  $incl    = $attributes->includes    ?? '';
  $ctaText = $attributes->ctaText     ?? 'Plan deze shoot';
  $asideNote = $attributes->asideNote ?? 'Inclusief online galerij en twee weken recht op downloaden.';
  $asideFeatures = $attributes->asideFeatures ?? [
    'Professionele bewerking',
    'Online galerij',
    'Antwoord binnen 24u',
  ];
  $backText       = $attributes->backText       ?? '← Terug naar pakketten';
  $pullLabel      = $attributes->pullLabel      ?? 'wat zit erin';
  $bottomLinkText = $attributes->bottomLinkText ?? '← Alle pakketten';
  $priceLabel     = $attributes->priceLabel     ?? 'Pakketprijs';
@endphp

<div class="pkg-detail {{ $attributes->className ?? '' }}" style="background-color: {{ $bg }}; color: {{ $fg }};">

  {{-- ── Editorial header: back link · title · subtitle · price ── --}}
  <div class="shell">
    <div class="pkg-editorial-hero">
      <a href="{{ get_home_url() }}#tarieven" class="btn-link pkg-back">{{ $backText }}</a>
      <h1 class="pkg-editorial-title" style="{{ \App\sg_typography_style($attributes) }}">{{ $name }}</h1>
      @if($sub)
        <div class="eyebrow pkg-editorial-sub">{{ $sub }}</div>
      @endif
      @if($price)
        <div class="pkg-editorial-price">
          <span class="pkg-aside-price-label eyebrow">{{ $priceLabel }}</span>
          <span class="pkg-aside-price">{{ $price }}</span>
        </div>
      @endif
    </div>
  </div>

  {{-- ── Feature image — constrained width, keeps aspect ratio ── --}}
  <div class="shell">
    <div class="pkg-feature-image">
      @if(!empty($attributes->imageId))
        {!! wp_get_attachment_image($attributes->imageId, 'full', false, [
          'class' => 'pkg-feature-img',
          'alt'   => $name,
        ]) !!}
      @elseif(\App\sg_show_image_placeholders())
        <div class="pkg-feature-placeholder"></div>
      @endif
    </div>
  </div>

  {{-- ── Single-column body: full width ── --}}
  <div class="shell">
    <div class="pkg-body-main">
      @if($desc)
        <article class="pkg-body-text">
          {!! $desc !!}
        </article>
      @endif

      @if($incl)
        <div class="pkg-pull">{{ $pullLabel }}</div>
        <div class="pkg-includes">
          <div class="pkg-includes-body">
            {!! $incl !!}
          </div>
        </div>
      @endif

      @if(!empty($asideFeatures))
        <div class="pkg-features-row">
          @foreach($asideFeatures as $feat)
            <span class="pkg-feature-tag">{{ $feat }}</span>
          @endforeach
        </div>
      @endif

      <div class="pkg-bottom-cta">
        <a href="{{ get_home_url() }}#tarieven" class="btn-link">{{ $bottomLinkText }}</a>
        <button
          class="btn pkg-plan-btn"
          onclick="document.dispatchEvent(new CustomEvent('openBookingModal'))"
          aria-label="Plan een afspraak voor dit pakket"
        >{{ $ctaText }}</button>
      </div>
    </div>
  </div>

</div>
