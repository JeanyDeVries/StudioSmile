@php
  $a      = $attributes;
  $name   = $a->packageName;
  $images = $a->images ?: (!empty($a->imageId) ? [['id' => $a->imageId]] : []);

  $colors = fn ($bg, $fg) => 'background-color:' . $bg . ';color:' . ($fg ?: $a->textColor) . ';';
@endphp

<div class="pkg-detail {{ $a->className ?? '' }}" style="{{ $colors($a->backgroundColor, '') }}">

  @if($images)
    @include('blocks.hero-carousel', ['attributes' => (object) array_merge(\App\sg_block_defaults('sg/hero-carousel'), [
      'images'        => $images,
      'slidesPerView' => min(2, count($images)),
      'overlay'       => 30,
      'heading'       => e($name),
      'subtext'       => $a->subtitle,
      'fontFamily'    => $a->fontFamily,
      'fontSize'      => $a->fontSize,
      'button1Text'   => '',
      'button2Text'   => '',
    ])])
  @else
    <div class="shell pkg-editorial-hero">
      <h1 class="pkg-editorial-title" style="{{ \App\sg_typography_style($a) }}">{{ $name }}</h1>
      @if($a->subtitle)
        <div class="eyebrow pkg-editorial-sub">{{ $a->subtitle }}</div>
      @endif
    </div>
  @endif

  <section class="pkg-section">
    <div class="shell pkg-section-inner">
      <a href="{{ home_url('/#aanbod') }}" class="btn-link pkg-back">{{ $a->backText }}</a>
      @if($a->description)
        <article class="pkg-body-text">{!! $a->description !!}</article>
      @endif
    </div>
  </section>

  @if($a->asideFeatures)
    <section class="pkg-section pkg-section--pointers" style="{{ $colors($a->pointersBackground, '') }}">
      <div class="shell">
        <ul class="pkg-features-row">
          @foreach($a->asideFeatures as $feat)
            <li class="pkg-feature-tag">{{ $feat }}</li>
          @endforeach
        </ul>
      </div>
    </section>
  @endif

  <section class="pkg-section" style="{{ $colors($a->priceBackground, $a->priceText) }}">
    <div class="shell pkg-section-inner">
      @if($a->price)
        <div class="pkg-editorial-price">
          <span class="pkg-aside-price-label eyebrow">{{ $a->priceLabel }}</span>
          <span class="pkg-aside-price">{{ $a->price }}</span>
        </div>
      @endif

      @if($a->includes)
        <div class="pkg-pull">{{ $a->pullLabel }}</div>
        <div class="pkg-includes">
          <div class="pkg-includes-body">{!! $a->includes !!}</div>
        </div>
      @endif

      <div class="pkg-bottom-cta">
        <a href="{{ home_url('/#aanbod') }}" class="btn-link">{{ $a->bottomLinkText }}</a>
        <button
          class="btn pkg-plan-btn"
          onclick="document.dispatchEvent(new CustomEvent('openBookingModal'))"
          aria-label="Plan een afspraak voor dit pakket"
        >{{ $a->ctaText }}</button>
      </div>
    </div>
  </section>

</div>
