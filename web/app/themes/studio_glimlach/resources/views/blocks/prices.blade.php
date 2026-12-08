@php
  $bg = $attributes->backgroundColor ?? '#F2E9DE';
  $fg = $attributes->textColor       ?? '#000000';
  $packages = $attributes->packages ?? [
    ['name' => 'Newborn shoot', 'sub' => '0 – 2 weken', 'price' => '€ 295', 'includes' => 'Thuis of in studio · 1,5 uur · 15+ bewerkte foto\'s', 'url' => '/newborn-shoot'],
    ['name' => 'Baby & sitter', 'sub' => '3 – 12 maanden', 'price' => '€ 245', 'includes' => 'Studio · 1 uur · 12+ bewerkte foto\'s', 'url' => '/baby-sitter'],
    ['name' => 'Gezinsshoot', 'sub' => 'Alle leeftijden', 'price' => '€ 275', 'includes' => 'Buiten of thuis · 1,5 uur · 15+ bewerkte foto\'s', 'url' => '/gezinsshoot'],
    ['name' => 'Mini shoot', 'sub' => 'Snel & intiem', 'price' => '€ 149', 'includes' => 'Studio · 30 min · 6 bewerkte foto\'s', 'url' => '/mini-shoot'],
  ];
@endphp
<section id="tarieven" class="section prices-section {{ $attributes->className ?? '' }}" style="background-color: {{ $bg }}; color: {{ $fg }};">
  <div class="shell">
  <div class="section-head reveal">
    <h2 class="section-title h-1" style="{{ \App\sg_typography_style($attributes) }}">{!! $attributes->heading ?? 'Onze <span class="italic">tarieven</span>' !!}</h2>
    <div class="eyebrow">{{ $attributes->eyebrow ?? 'Wat het kost' }}</div>
  </div>

  <div class="prices-grid reveal">
    @foreach($packages as $i => $pkg)
      @php $cardUrl = !empty($pkg['url']) ? $pkg['url'] : null; @endphp
      @if($cardUrl)
      <a
        class="price-card price-card--link"
        href="{{ $cardUrl }}"
        style="color: {{ $fg }}; text-decoration: none;"
        aria-label="Meer info over {{ $pkg['name'] }}"
      >
      @else
      <button
        type="button"
        class="price-card price-card--link"
        style="color: {{ $fg }};"
        onclick="document.dispatchEvent(new CustomEvent('openBookingModal'))"
        aria-label="Plan een {{ $pkg['name'] }}"
      >
      @endif
        <div class="price-card-top">
          <div class="price-card-name h-3">{{ $pkg['name'] }}</div>
          <div class="price-card-sub eyebrow">{{ $pkg['sub'] }}</div>
        </div>
        <div class="price-card-amount">{{ $pkg['price'] }}</div>
        <div class="price-card-includes">{{ $pkg['includes'] }}</div>
        <div class="price-card-cta">
          <span class="btn-link">{{ $cardUrl ? ($attributes->moreInfoText ?? 'Meer info →') : ($attributes->bookText ?? 'Plan deze shoot →') }}</span>
        </div>
      @if($cardUrl)
      </a>
      @else
      </button>
      @endif
    @endforeach
  </div>

  @if(!empty($attributes->note))
    <p class="prices-note reveal">{{ $attributes->note }}</p>
  @else
    <p class="prices-note reveal">Bij elke shoot krijg je een online galerij, en je kunt de foto’s twee weken downloaden. Woon je verder dan 15 km weg? Dan spreken we vooraf reiskosten af.</p>
  @endif
  </div>
</section>

{{--
  Package names shrink to fit on one line instead of wrapping (which
  would push the ruled line under the title down with it).
--}}
<script>
(function () {
  function fitText(el) {
    if (!el.dataset.baseFontSize) {
      el.dataset.baseFontSize = parseFloat(getComputedStyle(el).fontSize);
      // The box's height at full size — locked in below so the ruled
      // line underneath never moves, however much the text shrinks.
      el.dataset.baseLineHeight = parseFloat(getComputedStyle(el).lineHeight);
    }
    var base = parseFloat(el.dataset.baseFontSize);
    var min  = base * 0.55;
    var size = base;

    el.style.fontSize = size + 'px';
    while (el.scrollWidth > el.clientWidth && size > min) {
      size -= 1;
      el.style.fontSize = size + 'px';
    }

    var boxHeight = el.dataset.baseLineHeight + 'px';
    el.style.height = boxHeight;
    el.style.lineHeight = boxHeight;
  }

  function fitAll(section) {
    section.querySelectorAll('.price-card-name').forEach(fitText);
  }

  document.querySelectorAll('.prices-section').forEach(function (section) {
    fitAll(section);

    if (window.ResizeObserver) {
      var ro = new ResizeObserver(function () { fitAll(section); });
      section.querySelectorAll('.price-card').forEach(function (card) { ro.observe(card); });
    } else {
      window.addEventListener('resize', function () { fitAll(section); });
    }
  });
})();
</script>

