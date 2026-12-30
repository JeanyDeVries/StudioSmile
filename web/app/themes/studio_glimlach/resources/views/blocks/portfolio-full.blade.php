@php
  // Studio Smile gallery: category "cards" as the filter, one
  // natural-ratio masonry (CSS columns, so portrait and landscape photos
  // interlock without gaps or cropping) and a click-to-enlarge lightbox
  // (see app.js: [data-lb-group] / [data-lb-src]).
  $a          = $attributes;
  $bg         = $a->backgroundColor ?: '#FDFCF8';
  $fg         = $a->textColor       ?: '#4A5844';
  $accent     = $a->accentColor     ?: '#8FA4A6';
  $cardBg     = $a->cardColor       ?: '#ECE5D3';
  $heading    = $a->heading  ?? 'Portfolio';
  $eyebrow    = $a->eyebrow  ?? '';
  $intro      = $a->intro    ?? '';
  $allLabel   = trim((string) ($a->allLabel ?? '')) ?: 'Alles';
  $allPageMax = max(1, (int) ($a->allPageMax ?? 4));
  $ctaText    = $a->ctaText ?? '';
  $ctaButton  = trim((string) ($a->ctaButtonText ?? ''));
  $leaves     = ($a->showLeaves ?? true) !== false;
  $catShape   = in_array($a->categoryShape ?? '', ['portrait', 'arch'], true) ? $a->categoryShape : 'square';
  $cols       = max(2, min(4, (int) ($a->columns ?? 3)));
  $tones      = ['clay', 'sage', 'stone', 'sand'];

  // shoots = [{name, cover?:{id,url}, images:[{id, url, showOnAll}]}]
  $shoots = array_values((array) ($a->shoots ?? []));
  if (empty($shoots) && !empty($a->images)) {
    $shoots = [['name' => '', 'images' => $a->images]];
  }

  // Flatten into one list of photos, each knowing its category and whether
  // it belongs on the "Alles" overview.
  $photos = [];
  $cats   = [];
  foreach ($shoots as $si => $shoot) {
    $name = trim((string) ($shoot['name'] ?? ''));
    $slug = $name !== '' ? sanitize_title($name) : 'cat-' . $si;
    $imgs = array_values(array_filter((array) ($shoot['images'] ?? []), fn ($i) => !empty($i['id']) || !empty($i['url'])));
    // Starred photos go on "Alles"; with no stars at all, the first few do.
    $explicit = collect($imgs)->contains(fn ($i) => isset($i['showOnAll']));

    $cover = $shoot['cover'] ?? null;
    if (empty($cover['id']) && empty($cover['url'])) $cover = $imgs[0] ?? null;

    if ($name !== '') {
      $cats[] = ['slug' => $slug, 'name' => $name, 'cover' => $cover, 'count' => count($imgs), 'tone' => $tones[$si % count($tones)]];
    }

    foreach ($imgs as $ii => $img) {
      $photos[] = [
        'img'   => $img,
        'slug'  => $slug,
        'name'  => $name,
        'onAll' => $explicit ? (bool) ($img['showOnAll'] ?? true) : $ii < $allPageMax,
      ];
    }
  }
  $hasCats = count($cats) > 1;

  $thumb = function ($img, $size, $class, $alt = '') {
    if (!empty($img['id'])) {
      return wp_get_attachment_image((int) $img['id'], $size, false, ['class' => $class, 'alt' => $alt, 'loading' => 'lazy']);
    }
    return !empty($img['url']) ? '<img class="' . esc_attr($class) . '" src="' . esc_url($img['url']) . '" alt="' . esc_attr($alt) . '" loading="lazy" />' : '';
  };
  $full = fn ($img) => !empty($img['id']) ? (wp_get_attachment_image_url((int) $img['id'], 'full') ?: '') : ($img['url'] ?? '');
@endphp

<section class="smg {{ $a->className ?? '' }}"
  style="background-color: {{ $bg }}; color: {{ $fg }}; --smg-accent: {{ $accent }}; --smg-card: {{ $cardBg }}; --smg-cols: {{ $cols }};">

  @if($leaves)
    <div class="smg-leaves" aria-hidden="true" style="--leaf: url('{{ Vite::asset('resources/images/leaf-shadow.svg') }}');"></div>
  @endif

  <div class="shell smg-shell">
    <header class="smg-head reveal">
      @if($eyebrow)
        <span class="smg-eyebrow">{{ $eyebrow }}</span>
      @endif
      <h1 class="smg-title" style="{{ \App\sg_typography_style($a) }}">{!! $heading !!}</h1>
      @if($intro)
        <p class="smg-intro">{!! nl2br(e($intro)) !!}</p>
      @endif
    </header>

    @if($hasCats)
      <nav class="smg-cats smg-cats--{{ $catShape }} reveal" aria-label="Kies een categorie" data-smg-filters>
        <button type="button" class="smg-cat is-active" data-filter="all" aria-pressed="true">
          <span class="smg-cat-photo smg-cat-photo--all" aria-hidden="true">
            @foreach(array_slice($cats, 0, 4) as $c)
              <span class="smg-cat-mini">{!! $c['cover'] ? $thumb($c['cover'], 'thumbnail', 'smg-cat-img') : '' !!}</span>
            @endforeach
          </span>
          <span class="smg-cat-name">{{ $allLabel }}</span>
        </button>
        @foreach($cats as $c)
          <button type="button" class="smg-cat" data-filter="{{ $c['slug'] }}" aria-pressed="false">
            <span class="smg-cat-photo" aria-hidden="true" style="background: var(--{{ $c['tone'] }});">
              {!! $c['cover'] ? $thumb($c['cover'], 'medium', 'smg-cat-img') : '' !!}
            </span>
            <span class="smg-cat-name">{{ $c['name'] }}</span>
            <span class="smg-cat-count">{{ $c['count'] }} foto's</span>
          </button>
        @endforeach
      </nav>
    @endif

    <p class="smg-current" aria-live="polite" data-smg-current>
      @if($hasCats)<span>{{ $allLabel }}</span>@endif
    </p>

    <div class="smg-grid" data-lb-group data-smg-grid>
      @forelse($photos as $p)
        <figure class="smg-item" data-cat="{{ $p['slug'] }}" data-all="{{ $p['onAll'] ? '1' : '0' }}" @if($hasCats && !$p['onAll']) hidden @endif>
          <button type="button" class="smg-open" data-lb-src="{{ $full($p['img']) }}" data-lb-caption="{{ $p['name'] }}" aria-label="Vergroot foto{{ $p['name'] ? ' · ' . $p['name'] : '' }}">
            {!! $thumb($p['img'], 'large', 'smg-img', $p['name']) !!}
            @if($p['name'] && $hasCats)
              <span class="smg-hover" aria-hidden="true">{{ $p['name'] }}</span>
            @endif
          </button>
        </figure>
      @empty
        @if(\App\sg_show_image_placeholders())
          @for($i = 0; $i < 9; $i++)
            <figure class="smg-item">
              <div class="ph" style="background: var(--{{ $tones[$i % count($tones)] }}); aspect-ratio: {{ $i % 3 === 1 ? '4/3' : '3/4' }};"></div>
            </figure>
          @endfor
        @endif
      @endforelse
    </div>

    @if($hasCats)
      <div class="smg-browse" data-smg-browse>
        <span class="smg-browse-label">Bekijk ook</span>
        @foreach($cats as $c)
          <button type="button" class="smg-browse-link" data-filter="{{ $c['slug'] }}">{{ $c['name'] }}</button>
        @endforeach
      </div>
    @endif

    @if($ctaText || $ctaButton)
      <div class="smg-cta reveal">
        @if($ctaText)
          <p class="smg-cta-text">{!! nl2br(e($ctaText)) !!}</p>
        @endif
        @if($ctaButton)
          <button type="button" class="btn btn-frame smg-cta-btn" onclick="document.dispatchEvent(new CustomEvent('openBookingModal'))">{{ $ctaButton }}</button>
        @endif
      </div>
    @endif
  </div>
</section>
