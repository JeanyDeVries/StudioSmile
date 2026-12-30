@php
  $a = $attributes;
  $bg       = $a->backgroundColor ?: '#ECE5D3';
  $fg       = $a->textColor       ?: '#4A5844';
  $accent   = $a->accentColor     ?: '#8FA4A6';
  $imgSide  = ($a->imagePosition ?? 'right') === 'left' ? 'left' : 'right';
  $shape    = in_array($a->imageShape ?? 'arch', ['arch', 'rect', 'circle', 'soft'], true) ? $a->imageShape : 'arch';
  $align    = in_array($a->textAlign ?? 'left', ['left', 'center', 'justify'], true) ? $a->textAlign : 'left';
  $effect   = $a->backgroundEffect ?? 'leaves';
  $rotation = max(-15, min(15, (int) ($a->titleRotation ?? -4)));
  $anchor   = sanitize_title($a->anchorId ?? 'over');
  $hasImg   = !empty($a->imageId) || !empty($a->imageUrl);
  $hasImg2  = !empty($a->image2Id) || !empty($a->image2Url);
  // Photo glides in from its own side, the text from the other (see app.css).
  $animate  = ($a->animate ?? true) !== false;
  $photoIn  = $animate ? 'reveal reveal-from-' . $imgSide : '';
  $textIn   = $animate ? 'reveal reveal-from-' . ($imgSide === 'right' ? 'left' : 'right') : '';

  $img = function ($id, $url, $class) {
    if (!empty($id)) {
      return wp_get_attachment_image((int) $id, 'large', false, ['class' => $class, 'alt' => '', 'loading' => 'lazy']);
    }
    return $url ? '<img class="' . esc_attr($class) . '" src="' . esc_url($url) . '" alt="" loading="lazy" />' : '';
  };
  $bgImage = ($effect === 'image' && !empty($a->backgroundImageId)) ? wp_get_attachment_image_url((int) $a->backgroundImageId, 'full') : '';

  $btnText   = trim((string) ($a->buttonText ?? ''));
  $btnBook   = ($a->buttonAction ?? 'url') === 'booking';
  $btnUrl    = $a->buttonUrl ?? '';
@endphp

<section @if($anchor) id="{{ $anchor }}" @endif
  class="intro intro--img-{{ $imgSide }} intro--align-{{ $align }} {{ $hasImg ? '' : 'intro--no-img' }} {{ $attributes->className ?? '' }}"
  style="background-color: {{ $bg }}; color: {{ $fg }}; --intro-accent: {{ $accent }}; --intro-fg: {{ $fg }};">

  @if($effect === 'leaves')
    <div class="intro-leaves" aria-hidden="true"
         style="--leaf: url('{{ Vite::asset('resources/images/leaf-shadow.svg') }}'); --leaf-opacity: {{ max(0, min(60, (int) ($a->effectStrength ?? 22))) / 100 }};"></div>
  @elseif($bgImage)
    <div class="intro-bgimage" aria-hidden="true"
         style="background-image: url('{{ $bgImage }}'); opacity: {{ max(0, min(100, (int) ($a->effectStrength ?? 22))) / 100 }};"></div>
  @endif

  <div class="shell intro-shell">
    @if(!empty($a->title))
      <h2 class="intro-title {{ $animate ? 'reveal reveal-title' : '' }}" style="--rot: {{ $rotation }}deg; {{ \App\sg_typography_style($a) }} {{ !empty($a->titleColor) ? 'color:' . $a->titleColor . ';' : '' }}">{!! $a->title !!}</h2>
    @endif

    @if(!empty($a->subtitle))
      <p class="intro-subtitle {{ $animate ? 'reveal' : '' }}" style="{{ \App\sg_typography_style($a, 'subtitle') }}">{!! nl2br(e($a->subtitle)) !!}</p>
    @endif

    <div class="intro-grid">
      @if($hasImg)
        <div class="intro-media intro-media--{{ $shape }} {{ $hasImg2 ? 'intro-media--duo' : '' }} {{ $photoIn }}">
          <div class="intro-photo">{!! $img($a->imageId ?? 0, $a->imageUrl ?? '', 'intro-img') !!}</div>
          @if($hasImg2)
            <div class="intro-photo intro-photo--second">{!! $img($a->image2Id ?? 0, $a->image2Url ?? '', 'intro-img') !!}</div>
          @endif
          @if(!empty($a->imageLabel))
            <span class="intro-label">{{ $a->imageLabel }}</span>
          @endif
        </div>
      @endif

      <div class="intro-copy {{ $textIn }}">
        @if(!empty($a->body))
          <div class="intro-body" style="{{ \App\sg_typography_style($a, 'body') }}">{!! wp_kses_post($a->body) !!}</div>
        @endif

        @if(!empty($a->signature) || $btnText !== '')
          <div class="intro-foot">
            @if(!empty($a->signature))
              <span class="intro-signature" style="{{ \App\sg_typography_style($a, 'signature') }}">{{ $a->signature }}</span>
            @endif
            @if($btnText !== '')
              @if($btnBook)
                <button type="button" class="btn btn-frame intro-btn" onclick="document.dispatchEvent(new CustomEvent('openBookingModal'))">{{ $btnText }}</button>
              @else
                <a class="btn btn-frame intro-btn" href="{{ $btnUrl ?: '#' }}">{{ $btnText }}</a>
              @endif
            @endif
          </div>
        @endif
      </div>
    </div>

    @if(!empty($a->quote))
      <blockquote class="intro-quote {{ $animate ? 'reveal' : '' }}" style="{{ \App\sg_typography_style($a, 'quote') }}">{{ $a->quote }}</blockquote>
    @endif
  </div>
</section>
