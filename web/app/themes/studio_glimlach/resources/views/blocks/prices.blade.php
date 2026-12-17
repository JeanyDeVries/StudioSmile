@php
  $a = $attributes;
  $bg       = $a->backgroundColor ?: '#F7F4EB';
  $fg       = $a->textColor       ?: '#4A5844';
  $cardBg   = $a->cardColor       ?: '#FDFCF8';
  $tagBg    = $a->tagColor        ?: '#ECE5D3';
  $btnBg    = $a->buttonColor     ?: '#4A5844';
  $btnFg    = $a->buttonTextColor ?: '#F7F4EB';
  $anchor   = sanitize_title($a->anchorId ?? 'aanbod');
  $packages = array_values((array) ($a->packages ?? []));
  $btnLabel = trim((string) ($a->moreInfoText ?? '')) ?: 'Meer info';
  $bookLabel = trim((string) ($a->bookText ?? '')) ?: 'Plan deze shoot';
  $showBook = (bool) ($a->showBookButton ?? true);
  $cols     = max(2, min(4, (int) ($a->columns ?? 0) ?: (count($packages) % 3 === 0 ? 3 : 4)));

  // "Includes" is one item per line. Older content used "·" on one line.
  $includes = function ($text) {
    $text = (string) $text;
    $parts = preg_split(strpos($text, "\n") !== false ? '/\r?\n/' : '/\s+·\s+/u', $text);
    return array_values(array_filter(array_map('trim', $parts), 'strlen'));
  };
@endphp
<section @if($anchor) id="{{ $anchor }}" @endif class="section prices-section {{ $a->className ?? '' }}"
  style="background-color: {{ $bg }}; color: {{ $fg }}; --card-bg: {{ $cardBg }}; --tag-bg: {{ $tagBg }}; --pkg-btn-bg: {{ $btnBg }}; --pkg-btn-fg: {{ $btnFg }}; --cols: {{ $cols }};">
  <div class="shell">
    <header class="prices-head reveal">
      <h2 class="prices-title h-1" style="{{ \App\sg_typography_style($a) }}">{!! $a->heading ?? 'Jouw ervaring' !!}</h2>
      @if(!empty($a->eyebrow))
        <p class="prices-subtitle" style="{{ \App\sg_typography_style($a, 'subtitle') }}">{{ $a->eyebrow }}</p>
      @endif
    </header>

    <div class="prices-grid reveal">
      @foreach($packages as $pkg)
        @php
          $url   = $pkg['url'] ?? '';
          $label = trim((string) ($pkg['buttonText'] ?? '')) ?: $btnLabel;
          $items = $includes($pkg['includes'] ?? '');
          $hasImg = !empty($pkg['imageId']) || !empty($pkg['imageUrl']);
        @endphp
        <article class="pkg-card">
          @if(!empty($pkg['sub']))
            <span class="pkg-tag">{{ $pkg['sub'] }}</span>
          @endif

          <h3 class="pkg-name" style="{{ \App\sg_typography_style($a, 'cardTitle') }}">{{ $pkg['name'] ?? '' }}</h3>

          @if($hasImg || \App\sg_show_image_placeholders())
            <div class="pkg-photo">
              @if(!empty($pkg['imageId']))
                {!! wp_get_attachment_image((int) $pkg['imageId'], 'large', false, ['alt' => $pkg['name'] ?? '', 'loading' => 'lazy']) !!}
              @elseif(!empty($pkg['imageUrl']))
                <img src="{{ $pkg['imageUrl'] }}" alt="{{ $pkg['name'] ?? '' }}" loading="lazy" />
              @else
                <div class="ph" style="width:100%;height:100%;background:var(--clay);"></div>
              @endif
            </div>
          @endif

          @if(!empty($pkg['price']))
            <div class="pkg-price" style="{{ \App\sg_typography_style($a, 'price') }}">
              @if(!empty($pkg['pricePrefix']))<span class="pkg-price-prefix">{{ $pkg['pricePrefix'] }}</span>@endif
              {{ $pkg['price'] }}
            </div>
          @endif

          @if($items)
            <ul class="pkg-includes">
              @foreach($items as $item)
                <li>{{ $item }}</li>
              @endforeach
            </ul>
          @endif

          <div class="pkg-cta">
            @if($url)
              <a class="pkg-btn {{ $showBook ? 'pkg-btn--outline' : '' }}" href="{{ $url }}" aria-label="{{ $label }}: {{ $pkg['name'] ?? '' }}">{{ $label }}</a>
            @endif
            @if($showBook || !$url)
              <button type="button" class="pkg-btn"
                      data-shoot="{{ $pkg['name'] ?? '' }}"
                      onclick="document.dispatchEvent(new CustomEvent('openBookingModal', { detail: { type: this.dataset.shoot } }))"
                      aria-label="{{ $bookLabel }}: {{ $pkg['name'] ?? '' }}">{{ $bookLabel }}</button>
            @endif
          </div>
        </article>
      @endforeach
    </div>

    @if(!empty($a->noteTitle) || !empty($a->note))
      <aside class="prices-note-box reveal">
        @if(!empty($a->noteTitle))
          <p class="prices-note-title">{{ $a->noteTitle }}</p>
        @endif
        @if(!empty($a->note))
          <p class="prices-note">{{ $a->note }}</p>
        @endif
        @if(!empty($a->noteLinkText) && !empty($a->noteLinkUrl))
          <a class="btn-link" href="{{ $a->noteLinkUrl }}" target="_blank" rel="noopener">{{ $a->noteLinkText }}</a>
        @endif
      </aside>
    @endif
  </div>
</section>
