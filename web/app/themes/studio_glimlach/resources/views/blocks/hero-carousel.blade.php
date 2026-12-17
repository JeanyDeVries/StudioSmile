@php
  $images   = array_values(array_filter((array) ($attributes->images ?? []), fn ($i) => !empty($i['id']) || !empty($i['url'])));
  $perView  = max(1, min(3, (int) ($attributes->slidesPerView ?? 2)));
  $height   = in_array($attributes->height ?? 'tall', ['full', 'tall', 'medium'], true) ? $attributes->height : 'tall';
  $interval = max(0, (int) ($attributes->interval ?? 5));
  $overlay  = max(0, min(60, (int) ($attributes->overlay ?? 10))) / 100;
  $fg       = $attributes->textColor ?: '#ffffff';
  $position = ($attributes->buttonPosition ?? 'center') === 'bottom' ? 'bottom' : 'center';
  $shape    = ($attributes->buttonShape ?? 'pill') === 'square' ? 'square' : 'pill';
  $btnFont  = \App\sg_typography_style($attributes, 'button');

  $buttons = [];
  foreach ([1, 2] as $n) {
    $text = trim((string) ($attributes->{"button{$n}Text"} ?? ''));
    if ($text === '') continue;
    $buttons[] = [
      'text'    => $text,
      'booking' => ($attributes->{"button{$n}Action"} ?? 'url') === 'booking',
      'url'     => $attributes->{"button{$n}Url"} ?? '',
      'style'   => sprintf('--b-bg:%s;--b-fg:%s;%s',
        esc_attr($attributes->{"button{$n}Bg"} ?: '#F7F4EB'),
        esc_attr($attributes->{"button{$n}Fg"} ?: '#4A5844'),
        $btnFont),
    ];
  }
  $heading = trim((string) ($attributes->heading ?? ''));
  $subtext = trim((string) ($attributes->subtext ?? ''));
@endphp

<section class="hero-carousel hero-carousel--{{ $height }} {{ $attributes->className ?? '' }}"
         style="--per-view: {{ $perView }}; --overlay: {{ $overlay }}; color: {{ $fg }};"
         data-interval="{{ $interval }}"
         aria-roledescription="carrousel"
         aria-label="Foto's">

  <div class="hc-viewport">
    <div class="hc-track">
      @forelse($images as $i => $img)
        <div class="hc-slide" role="group" aria-roledescription="dia" aria-label="{{ $i + 1 }} van {{ count($images) }}">
          @if(!empty($img['id']))
            {!! wp_get_attachment_image($img['id'], 'full', false, [
              'class' => 'hc-img',
              'alt' => '',
              'sizes' => '(max-width: 760px) 100vw, ' . round(100 / $perView) . 'vw',
              'loading' => $i < $perView ? 'eager' : 'lazy',
              'fetchpriority' => $i === 0 ? 'high' : 'auto',
            ]) !!}
          @else
            <img class="hc-img" src="{{ $img['url'] }}" alt="" loading="{{ $i < $perView ? 'eager' : 'lazy' }}" />
          @endif
        </div>
      @empty
        @for($i = 0; $i < $perView; $i++)
          <div class="hc-slide"><div class="hc-img ph" style="background: var(--clay);"></div></div>
        @endfor
      @endforelse
    </div>
  </div>

  <div class="hc-scrim" aria-hidden="true"></div>

  <div class="hc-content hc-content--{{ $position }}">
    @if($heading !== '')
      <h1 class="hc-title h-1" style="color: {{ $fg }}; {{ \App\sg_typography_style($attributes) }}">{!! $heading !!}</h1>
    @endif
    @if($subtext !== '')
      <p class="hc-subtext" style="{{ \App\sg_typography_style($attributes, 'subtext') }}">{{ $subtext }}</p>
    @endif
    @if($buttons)
      <div class="hc-buttons">
        @foreach($buttons as $b)
          @if($b['booking'])
            <button type="button" class="hc-btn hc-btn--{{ $shape }}" style="{{ $b['style'] }}" onclick="document.dispatchEvent(new CustomEvent('openBookingModal'))">{{ $b['text'] }}</button>
          @else
            <a class="hc-btn hc-btn--{{ $shape }}" style="{{ $b['style'] }}" href="{{ $b['url'] ?: '#' }}">{{ $b['text'] }}</a>
          @endif
        @endforeach
      </div>
    @endif
  </div>

  @if(count($images) > 1)
    <button type="button" class="hc-arrow hc-arrow--prev" aria-label="Vorige foto">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 5 8 12 15 19"/></svg>
    </button>
    <button type="button" class="hc-arrow hc-arrow--next" aria-label="Volgende foto">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 5 16 12 9 19"/></svg>
    </button>
    <div class="hc-dots" role="tablist" aria-label="Kies een foto"></div>
  @endif
</section>
