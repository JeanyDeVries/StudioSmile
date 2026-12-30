{{-- Top of an article: title over the header photo, or on the plain background without one. --}}
<header @class(['bp-hero', 'bp-hero--photo' => $heroImage])>
  @if($heroImage)
    <div class="bp-hero-img">{!! $heroImage !!}</div>
  @endif
  <div class="shell bp-hero-text">
    <a href="{{ $backUrl }}" class="bp-back">{{ $backLabel }}</a>
    <h1 class="bp-title h-1" style="{{ $titleStyle ?? '' }}">{!! $title !!}</h1>
    <div class="bp-meta eyebrow">{{ $meta }}</div>
  </div>
</header>

@if($excerpt)
  <div class="shell">
    <p class="bp-excerpt body-lg reveal">{!! $excerpt !!}</p>
  </div>
@endif
