@php
  $bg      = $attributes->backgroundColor ?? '#F7F4EB';
  $fg      = $attributes->textColor       ?? '#4A5844';
  $eyebrow = $attributes->eyebrow         ?? 'Jouw shoot';
  $subtext = $attributes->subtext         ?? 'Stuur ons je voorkeursdata, dan bellen we even om alles door te spreken.';
  $btnText = $attributes->buttonText      ?? 'Plan je shoot';
@endphp

<section
  class="cf-section section {{ $attributes->className ?? '' }}"
  style="background-color: {{ $bg }}; color: {{ $fg }};"
>
  <div class="shell">
    <div class="eyebrow cf-eyebrow reveal">{{ $eyebrow }}</div>

    <h2 class="cf-title reveal" style="{{ \App\sg_typography_style($attributes) }}">
      {!! $attributes->heading ?? 'Zin in een <span class="cf-script">shoot</span>?' !!}
    </h2>

    <p class="cf-sub reveal">{{ $subtext }}</p>

    <div class="reveal">
      <button
        class="btn"
        style="border-color: {{ $fg }}; background: {{ $fg }}; color: {{ $bg }};"
        onclick="document.dispatchEvent(new CustomEvent('openBookingModal'))"
      >{{ $btnText }}</button>
    </div>
  </div>
</section>
