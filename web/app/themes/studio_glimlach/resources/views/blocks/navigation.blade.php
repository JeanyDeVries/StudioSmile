@php
  $navItems = $attributes->navItems ?? null;
  // WordPress only serializes attributes that differ from JS defaults.
  // If navItems was never explicitly saved, fall back to the default links.
  if (empty($navItems)) {
    $navItems = [
      ['label' => 'Home',     'url' => '/',               'side' => 'left',  'newTab' => false],
      ['label' => 'Blog',     'url' => '/blog-overview/', 'side' => 'left',  'newTab' => false],
      ['label' => 'Aanbod',   'url' => '/#aanbod',        'side' => 'left',  'newTab' => false],
      ['label' => 'Galerij',  'url' => '/portfolio/',     'side' => 'right', 'newTab' => false],
      ['label' => 'Over mij', 'url' => '/#over',          'side' => 'right', 'newTab' => false],
    ];
  }
  $logoId   = $attributes->logoId ?? null;
  $logoUrl  = $attributes->logoUrl ?? null;
  $ctaText  = $attributes->ctaText ?? 'Boek jouw shoot';
  $ctaUrl   = $attributes->ctaUrl ?? '';
  $ctaIsBooking = $attributes->ctaIsBooking ?? true;
  $ctaClass = ($attributes->ctaStyle ?? 'outline') === 'solid' ? 'btn' : 'btn btn-frame';
  $bg = $attributes->backgroundColor ?: '#F7F4EB';
  $fg = $attributes->textColor       ?: '#4A5844';
  $layout = ($attributes->layout ?? 'center') === 'left' ? 'left' : 'center';

  $logoHeight = (int) ($attributes->logoHeight ?? 0) ?: 96;
  $linkStyle  = \App\sg_typography_style($attributes, 'link');

  // With the logo in the middle, every item says on which side it sits.
  // Items without a side (saved before this option existed) are split
  // evenly: the first half left, the rest right.
  $half = (int) ceil(count($navItems) / 2);
  $left = $right = [];
  foreach (array_values($navItems) as $i => $item) {
    $side = $item['side'] ?? ($i < $half ? 'left' : 'right');
    if ($side === 'right') { $right[] = $item; } else { $left[] = $item; }
  }

  $renderItems = function (array $items) use ($linkStyle) {
    $html = '';
    foreach ($items as $item) {
      $html .= sprintf(
        '<li><a href="%s"%s%s>%s</a></li>',
        esc_url($item['url'] ?? '#'),
        $linkStyle ? ' style="' . esc_attr($linkStyle) . '"' : '',
        !empty($item['newTab']) ? ' target="_blank" rel="noopener"' : '',
        esc_html($item['label'] ?? '')
      );
    }
    return $html;
  };
@endphp

@php
  ob_start();
@endphp
  @if($ctaIsBooking)
    <button class="{{ $ctaClass }} sg-nav-cta" onclick="document.dispatchEvent(new CustomEvent('openBookingModal'))">{{ $ctaText }}</button>
  @elseif($ctaUrl)
    <a class="{{ $ctaClass }} sg-nav-cta" href="{{ $ctaUrl }}">{{ $ctaText }}</a>
  @endif
@php
  $ctaHtml = ob_get_clean();
@endphp

<header class="sg-nav sg-nav--{{ $layout }} {{ $attributes->className ?? '' }}" style="--nav-bg: {{ $bg }}; --nav-fg: {{ $fg }}; --logo-h: {{ $logoHeight }}px; background: color-mix(in oklab, {{ $bg }} 96%, transparent);">
  <div class="sg-nav-inner">

    @if($layout === 'center')
      {{-- Desktop: items left of the logo --}}
      <nav class="sg-nav-side sg-nav-side--left" aria-label="Hoofdnavigatie (links)">
        <ul class="sg-nav-list">{!! $renderItems($left) !!}</ul>
      </nav>
    @endif

    {{-- Logo --}}
    <a class="sg-nav-logo" href="{{ home_url('/') }}">
      @if($logoId)
        {!! wp_get_attachment_image($logoId, 'medium', false, ['alt' => get_bloginfo('name')]) !!}
      @elseif($logoUrl)
        <img src="{{ $logoUrl }}" alt="{{ get_bloginfo('name') }}" />
      @else
        <img src="{{ Vite::asset('resources/images/logo-smile-green.png') }}" alt="{{ get_bloginfo('name') }}" width="900" height="458" />
      @endif
    </a>

    @if($layout === 'center')
      {{-- Desktop: items right of the logo, then the call-to-action --}}
      <nav class="sg-nav-side sg-nav-side--right" aria-label="Hoofdnavigatie (rechts)">
        <ul class="sg-nav-list">{!! $renderItems($right) !!}</ul>
        {!! $ctaHtml !!}
      </nav>
    @endif

    {{-- Full menu: the desktop menu for "logo left", the mobile dropdown for both --}}
    <nav class="sg-nav-links" aria-label="Hoofdnavigatie">
      <ul class="sg-nav-list">{!! $renderItems(array_values($navItems)) !!}</ul>
      {!! $ctaHtml !!}
    </nav>

    {{-- Mobile: hamburger --}}
    <div class="sg-nav-mobile-actions">
      <button class="sg-nav-hamburger" id="sg-nav-toggle" aria-label="Menu openen" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </div>
</header>
