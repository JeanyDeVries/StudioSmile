@php
  $bg           = $attributes->backgroundColor ?? '#FDFCF8';
  $fg           = $attributes->textColor       ?? '#4A5844';
  $eyebrow      = $attributes->eyebrow         ?? 'Blog';
  $heading      = $attributes->heading         ?? 'Uit ons dagboek';
  $blogUrl      = $attributes->blogUrl         ?? '/blog-overview/';
  $blogLabel    = $attributes->blogLinkLabel   ?? 'Naar het blog';
  $folderSlug   = $attributes->folderSlug      ?? '';
  $count        = max(1, (int)($attributes->numberOfPosts ?? 3));

  // ── Fetch posts, normalised to one shape ─────────────────────────────────
  // With a Blog Map slug: the newest blog pages, showing each article's own
  // category/date/intro (see \App\sg_blog_posts). Without one: the legacy
  // sg_blog post type.
  if (!empty($folderSlug)) {
    $items = \App\sg_blog_posts($folderSlug, $count);
  } else {
    $items = array_map(function ($p) {
      $terms = get_the_terms($p->ID, 'sg_blog_category');
      return [
        'url'       => get_permalink($p->ID),
        'title'     => \App\sg_plain(get_the_title($p->ID)),
        'excerpt'   => \App\sg_plain(get_the_excerpt($p->ID)),
        'category'  => ($terms && !is_wp_error($terms)) ? $terms[0]->name : '',
        'date'      => get_the_date('j F Y', $p->ID),
        'image_id'  => (int) get_post_thumbnail_id($p->ID),
        'image_url' => '',
      ];
    }, get_posts(['post_type' => 'sg_blog', 'post_status' => 'publish', 'posts_per_page' => $count]));
  }
@endphp

<section
  class="bsp-section section {{ $attributes->className ?? '' }}"
  style="background-color: {{ $bg }}; color: {{ $fg }};"
>
<div class="shell">

  {{-- ── Section header ── --}}
  <header class="bsp-head reveal">
    @if($eyebrow)
      <span class="eyebrow">{{ $eyebrow }}</span>
    @endif
    <h2 class="bsp-title h-1" style="{{ \App\sg_typography_style($attributes) }}">{!! $heading !!}</h2>
  </header>

  {{-- ── Cards grid ── --}}
  @if(!empty($items))
    <div class="bsp-grid reveal">
      @foreach($items as $item)
        @php
          $thumb = $item['image_id']
            ? (wp_get_attachment_image_url($item['image_id'], 'large') ?: wp_get_attachment_image_url($item['image_id'], 'full'))
            : $item['image_url'];
        @endphp

        <a href="{{ $item['url'] }}" class="bsp-card">
          <div class="bsp-card-img">
            @if($thumb)
              <img src="{{ $thumb }}" alt="{{ $item['title'] }}" loading="lazy" style="width:100%; height:100%; object-fit:cover; display:block;" />
            @elseif(\App\sg_show_image_placeholders())
              <div class="ph" style="width:100%; height:100%; background: var(--clay);">
                <div class="ph-label">{{ mb_strtolower($item['title']) }}</div>
              </div>
            @endif
          </div>
          <div class="bsp-card-body">
            <div class="bsp-card-meta">
              @if($item['category'])<span class="bsp-card-cat">{{ $item['category'] }}</span>@endif
              <span class="bsp-card-date">{{ $item['date'] }}</span>
            </div>
            <h3 class="bsp-card-title">{{ $item['title'] }}</h3>
            @if($item['excerpt'])
              <p class="bsp-card-excerpt">{{ $item['excerpt'] }}</p>
            @endif
            <span class="bsp-card-link">{{ $attributes->readMoreText ?? 'Lees verder' }}</span>
          </div>
        </a>

      @endforeach
    </div>
    @if($blogLabel)
      <div class="bsp-more reveal">
        <a href="{{ $blogUrl }}" class="btn btn-frame">{{ $blogLabel }}</a>
      </div>
    @endif
  @else
    <p style="color: var(--mute); text-align: center; padding: 40px 0;">
      @if($folderSlug)
        Geen pagina's gevonden met Blog Map "{{ $folderSlug }}".
      @else
        Geen blogberichten gevonden.
      @endif
    </p>
  @endif

</div>
</section>
