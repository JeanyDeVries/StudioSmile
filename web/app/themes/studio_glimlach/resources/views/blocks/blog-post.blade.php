@php
  $bg         = $attributes->backgroundColor    ?? '#F7F4EB';
  $fg         = $attributes->textColor          ?? '#4A5844';
  $backUrl    = $attributes->backUrl            ?? '/blog-overview/';
  $backLabel  = $attributes->backLabel          ?? '← Terug naar blog';
  $category   = $attributes->category          ?? 'Verhalen'; // matches editor default
  // Empty date field = the page's publish date (same rule as the overview cards).
  $date       = ($attributes->date ?? '') ?: (is_singular() ? get_the_date('j F Y') : '');
  $title      = $attributes->title             ?? '';
  $excerpt    = $attributes->excerpt           ?? '';
  $featId     = $attributes->featureImageId    ?? null;
  $featUrl    = $attributes->featureImageUrl   ?? '';

  // Verder lezen: try new taxonomy slug first, fall back to old parent slug
  $folderSlug = $attributes->relatedFolderSlug ?? $attributes->relatedParentSlug ?? '';
  $relatedEyebrow = $attributes->relatedEyebrow ?? 'Meer lezen';
  $relatedHeading = $attributes->relatedHeading ?? 'Verder <span class="script" style="color: var(--terracotta);">lezen</span>';

  $heroImage = $featId
    ? wp_get_attachment_image($featId, 'full', false, ['alt' => '', 'fetchpriority' => 'high'])
    : ($featUrl ? '<img src="' . esc_url($featUrl) . '" alt="" />' : '');

  // "Verder lezen" — pages tagged with the given sg_blog_folder taxonomy term
  $relatedPages = [];
  if (!empty($folderSlug)) {
    $candidates = get_posts([
      'post_type'      => 'page',
      'post_status'    => 'publish',
      'posts_per_page' => 10,
      'orderby'        => 'rand',
      'tax_query'      => [[
        'taxonomy' => 'sg_blog_folder',
        'field'    => 'slug',
        'terms'    => $folderSlug,
      ]],
    ]);
    // Exclude current page
    $currentId  = is_singular() ? get_queried_object_id() : 0;
    $candidates = array_filter($candidates, fn($p) => $p->ID !== $currentId);
    $relatedPages = array_slice(array_values($candidates), 0, 3);
  }

  /**
   * Helper: extract the feature image from a page's sg/blog-post block attributes.
   * Blog pages store their hero image in block attributes, not as a WP post thumbnail.
   */
  if (!function_exists('sg_extract_blog_feature_image')) {
    function sg_extract_blog_feature_image(int $postId): string {
      $content = get_post_field('post_content', $postId);
      // Match the sg/blog-post block comment and pull out its JSON attributes
      if (preg_match('/<!--\s*wp:sg\/blog-post\s+(\{.*?\})\s*\/-->/s', $content, $m)
        || preg_match('/<!--\s*wp:sg\/blog-post\s+(\{.*?\})\s*-->/s', $content, $m)) {
        $attrs = json_decode($m[1], true);
        if (!empty($attrs['featureImageId'])) {
          $url = wp_get_attachment_image_url((int)$attrs['featureImageId'], 'large')
               ?: wp_get_attachment_image_url((int)$attrs['featureImageId'], 'full');
          if ($url) return $url;
        }
        if (!empty($attrs['featureImageUrl'])) {
          return $attrs['featureImageUrl'];
        }
      }
      // Final fallback: WP featured image
      $thumbId = get_post_thumbnail_id($postId);
      if ($thumbId) {
        return wp_get_attachment_image_url($thumbId, 'large')
             ?: wp_get_attachment_image_url($thumbId, 'full')
             ?: '';
      }
      return '';
    }
  }
@endphp

<div
  class="blog-post-block {{ $attributes->className ?? '' }}"
  style="background-color: {{ $bg }}; color: {{ $fg }};"
>

  @include('partials.blog-hero', [
    'meta'       => implode(' · ', array_filter([$category, $date])),
    'titleStyle' => \App\sg_typography_style($attributes),
  ])

  <div class="shell">
    <article class="bp-body">
      @foreach(\App\sg_article_blocks($attributes) as $block)
        @switch($block['type'] ?? 'paragraph')
          @case('quote')
            <blockquote class="bp-pull reveal" style="{{ \App\sg_typography_style($attributes, 'quote') }}">
              {!! nl2br(e($block['text'] ?? '')) !!}
            </blockquote>
            @break

          @case('heading')
            <h2 class="bp-subheading reveal">{{ $block['text'] ?? '' }}</h2>
            @break

          @case('photos')
            @include('partials.blog-photos', ['block' => $block])
            @break

          @default
            <div class="bp-text reveal">{!! wpautop(wp_kses_post($block['text'] ?? '')) !!}</div>
        @endswitch
      @endforeach
    </article>

    {{-- ── Footer back link ── --}}
    <div class="bp-footer reveal">
      <a href="{{ $backUrl }}" class="btn-link">{{ $backLabel }}</a>
    </div>

  </div>

  {{-- ── Verder lezen ── --}}
  @if(!empty($relatedPages))
    <section class="bp-related">
      <div class="shell">
        <div class="bp-related-head reveal">
          <div class="eyebrow">{{ $relatedEyebrow }}</div>
          <h2 class="h-2">{!! $relatedHeading !!}</h2>
        </div>
        <div class="bp-related-grid reveal">
          @foreach($relatedPages as $rp)
            @php
              // Extract hero image from block attrs (sg/blog-post stores it there, not as WP thumbnail)
              $rThumb   = sg_extract_blog_feature_image($rp->ID);
              $rTitle   = \App\sg_plain(get_the_title($rp->ID));
              $rExcerpt = \App\sg_plain(get_the_excerpt($rp->ID)) ?: wp_trim_words(strip_tags(get_post_field('post_content', $rp->ID)), 18);
              $rUrl     = get_permalink($rp->ID);
              $rDate    = get_the_date('j F Y', $rp->ID);
              // Try to pull category from sg_blog_folder terms
              $rTerms   = get_the_terms($rp->ID, 'sg_blog_folder');
              $rCat     = ($rTerms && !is_wp_error($rTerms)) ? $rTerms[0]->name : '';
            @endphp
            <a href="{{ $rUrl }}" class="bp-related-card">
              <div class="bp-related-img">
                @if($rThumb)
                  <img src="{{ $rThumb }}" alt="{{ esc_attr($rTitle) }}" style="width:100%; height:100%; object-fit:cover; display:block;" />
                @elseif(\App\sg_show_image_placeholders())
                  <div class="ph" style="width:100%;height:100%;background:var(--clay);">
                    <div class="ph-label">{{ strtolower($rTitle) }}</div>
                  </div>
                @endif
              </div>
              <div class="bp-related-info">
                <div class="eyebrow" style="margin-bottom: 10px;">
                  @if($rCat){{ $rCat }} · @endif{{ $rDate }}
                </div>
                <h3 class="bp-related-title">{{ $rTitle }}</h3>
                @if($rExcerpt)
                  <p class="bp-related-excerpt">{{ $rExcerpt }}</p>
                @endif
                <span class="bp-related-link">{{ $attributes->relatedReadText ?? 'Lees artikel →' }}</span>
              </div>
            </a>
          @endforeach
        </div>
      </div>
    </section>
  @endif

</div>
