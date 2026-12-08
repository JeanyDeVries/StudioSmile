@php
  $navItems = $attributes->navItems ?? null;
  // WordPress only serializes attributes that differ from JS defaults.
  // If navItems was never explicitly saved, fall back to the default links.
  if (empty($navItems)) {
    $navItems = [
      ['label' => 'Portfolio', 'url' => '/portfolio/',     'newTab' => false],
      ['label' => 'Tarieven',  'url' => '/#tarieven',      'newTab' => false],
      ['label' => 'Blog',      'url' => '/blog-overview/', 'newTab' => false],
      ['label' => 'Contact',   'url' => '#contact',        'newTab' => false],
    ];
  }
  $logoId   = $attributes->logoId ?? null;
  $logoUrl  = $attributes->logoUrl ?? null;
  $ctaText  = $attributes->ctaText ?? 'Plan afspraak';
  $ctaUrl   = $attributes->ctaUrl ?? '';
  $ctaIsBooking = $attributes->ctaIsBooking ?? true;
  $bg = $attributes->backgroundColor ?? '#F2E9DE';
  $fg = $attributes->textColor       ?? '#000000';
@endphp

@php
  $logoHeight = (int) ($attributes->logoHeight ?? 0) ?: 72;
  $linkStyle  = \App\sg_typography_style($attributes, 'link');
@endphp
<header class="sg-nav {{ $attributes->className ?? '' }}" style="--nav-bg: {{ $bg }}; --nav-fg: {{ $fg }}; --logo-h: {{ $logoHeight }}px; background: color-mix(in oklab, {{ $bg }} 94%, transparent);">
  <div class="sg-nav-inner">

    {{-- Logo --}}
    <a class="sg-nav-logo" href="{{ home_url('/') }}">
      @if($logoId)
        {!! wp_get_attachment_image($logoId, 'medium', false, ['alt' => get_bloginfo('name')]) !!}
      @elseif($logoUrl)
        <img src="{{ $logoUrl }}" alt="{{ get_bloginfo('name') }}" />
      @else
        <span class="sg-nav-logo-text script" style="{{ \App\sg_typography_style($attributes) }}">{{ get_bloginfo('name') }}</span>
      @endif
    </a>

    {{-- Navigation links --}}
    <nav class="sg-nav-links" aria-label="Hoofdnavigatie">
      <ul class="sg-nav-list">
        @foreach($navItems as $item)
          <li>
            <a href="{{ $item['url'] ?? '#' }}"
               @if($linkStyle) style="{{ $linkStyle }}" @endif
               @if(!empty($item['newTab'])) target="_blank" rel="noopener" @endif>
              {{ $item['label'] ?? '' }}
            </a>
          </li>
        @endforeach
      </ul>

      {{-- CTA Button --}}
      @if($ctaIsBooking)
        <button class="btn sg-nav-cta" onclick="document.dispatchEvent(new CustomEvent('openBookingModal'))">
          {{ $ctaText }}
        </button>
      @elseif($ctaUrl)
        <a class="btn sg-nav-cta" href="{{ $ctaUrl }}">{{ $ctaText }}</a>
      @endif
    </nav>

    {{-- Mobile: compact CTA + hamburger --}}
    {{-- The CTA is only visible on mobile (hidden via JS/CSS class toggle) --}}
    <div class="sg-nav-mobile-actions">
      @if($ctaIsBooking)
        <button class="btn sg-nav-cta-mobile" onclick="document.dispatchEvent(new CustomEvent('openBookingModal'))">
          {{ $ctaText }}
        </button>
      @elseif($ctaUrl)
        <a class="btn sg-nav-cta-mobile" href="{{ $ctaUrl }}">{{ $ctaText }}</a>
      @endif
      <button class="sg-nav-hamburger" id="sg-nav-toggle" aria-label="Menu openen" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</header>
