@php
  $bg         = $attributes->backgroundColor ?? '#F2E9DE';
  $fg         = $attributes->textColor       ?? '#000000';
  $eyebrow    = $attributes->eyebrow ?? 'Ons dagboek';
  $heading    = $attributes->heading ?? 'Verhalen uit <br /><span class="script" style="color: var(--terracotta);">de studio</span>';
  $subtext    = $attributes->subtext ?? 'Verhalen van onze shoots, en wat we verder zoal meemaken.';
  $source     = $attributes->source ?? 'auto';

  if ($source === 'manual') {
    // Hand-curated: categories with posts entered in the block editor.
    $categories = $attributes->categories ?? [];

    // Flatten all posts into one list, tagging each with its categoryKey for filtering
    $allPosts = [];
    foreach ($categories as $cat) {
      foreach (($cat['posts'] ?? []) as $post) {
        $allPosts[] = array_merge($post, ['categoryKey' => $cat['key'] ?? '']);
      }
    }
  } else {
    // Automatic: every published page in the Blog Map, newest first. The
    // filter pills are built from the articles' own "Categorie" field.
    $categories = [];
    $allPosts   = [];
    foreach (\App\sg_blog_posts($attributes->folderSlug ?? 'blogposts') as $p) {
      $key = sanitize_title($p['category']);
      if ($key !== '' && !isset($categories[$key])) {
        $categories[$key] = ['key' => $key, 'label' => $p['category']];
      }
      $allPosts[] = [
        'title'       => $p['title'],
        'excerpt'     => $p['excerpt'],
        'date'        => $p['date'],
        'tag'         => $p['category'],
        'imageId'     => $p['image_id'],
        'imageUrl'    => $p['image_url'],
        'url'         => $p['url'],
        'categoryKey' => $key,
      ];
    }
    $categories = array_values($categories);
  }

  $hasCategories = count($categories) > 1;
@endphp

<div
  class="blog-archive-block {{ $attributes->className ?? '' }}"
  style="background-color: {{ $bg }}; color: {{ $fg }};"
>

  {{-- ── Hero header — mirrors the example site exactly ── --}}
  <header class="blog-hero">
    <div class="eyebrow">{{ $eyebrow }}</div>
    <h1 class="h-1" style="{{ \App\sg_typography_style($attributes) }}">{!! $heading !!}</h1>
    @if($subtext)
      <p class="body-lg">{!! $subtext !!}</p>
    @endif

    {{-- ── Category filter pills ── --}}
    @if($hasCategories)
      <div class="blog-filters">
        <button class="blog-filter active" data-filter="all" id="blog-filter-all">{{ $attributes->allLabel ?? 'Alles' }}</button>
        @foreach($categories as $cat)
          @if(!empty($cat['key']))
            <button
              class="blog-filter"
              data-filter="{{ $cat['key'] }}"
              id="blog-filter-{{ $cat['key'] }}"
            >{{ $cat['label'] ?? $cat['key'] }}</button>
          @endif
        @endforeach
      </div>
    @endif
  </header>

  {{-- ── Post grid ── --}}
  <div class="shell">
    <div class="blog-archive reveal" id="blog-grid">
      @forelse($allPosts as $post)
        @php
          $postUrl   = !empty($post['url']) ? $post['url'] : '#';
          $tone      = $post['tone'] ?? 'clay';
          $catKey    = $post['categoryKey'] ?? '';
          $tag       = $post['tag'] ?? '';
          $date      = $post['date'] ?? '';
          // Resolve image: prefer attachment ID lookup, fall back to stored URL
          $imgTag    = !empty($post['imageId'])
                        ? wp_get_attachment_image($post['imageId'], 'large', false, ['style' => 'width:100%; height:100%; object-fit:cover;'])
                        : '';
          $imgUrl    = !empty($post['imageUrl']) ? $post['imageUrl'] : '';
          $hasImage  = !empty($imgTag) || !empty($imgUrl);
        @endphp
        <article
          class="blog-card"
          data-cat="{{ $catKey }}"
          onclick="window.location.href='{{ $postUrl }}'"
          style="cursor: pointer;"
        >
          <div class="blog-card-media">
            @if($hasImage)
              @if(!empty($imgTag))
                {!! $imgTag !!}
              @else
                <img src="{{ $imgUrl }}" alt="{{ esc_attr($post['title'] ?? '') }}" style="width:100%; height:100%; object-fit:cover;" />
              @endif
            @elseif(\App\sg_show_image_placeholders())
              <div class="ph" style="background:var(--{{ $tone }}); width:100%; height:100%;">
                <div class="ph-label">{{ strtolower($post['title'] ?? '') }}</div>
              </div>
            @endif
          </div>
          <div class="blog-card-meta">{{ $tag }}{{ $tag && $date ? ' · ' : '' }}{{ $date }}</div>
          <h3>{{ $post['title'] ?? '' }}</h3>
          <p>{{ $post['excerpt'] ?? '' }}</p>
        </article>
      @empty
        <div style="grid-column: 1 / -1; text-align: center; padding: 80px 0; color: var(--mute);">
          <p>Nog geen berichten. Voeg categorieën en berichten toe via de blok-editor.</p>
        </div>
      @endforelse
    </div>
  </div>

</div>

{{-- ── Client-side category filter (no page reload) ── --}}
@if($hasCategories)
<script>
(function () {
  var filters = document.querySelectorAll('.blog-filters .blog-filter');
  var cards   = document.querySelectorAll('#blog-grid .blog-card');

  filters.forEach(function (btn) {
    btn.addEventListener('click', function () {
      filters.forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');

      var filter = btn.getAttribute('data-filter');
      cards.forEach(function (card) {
        card.style.display =
          (filter === 'all' || card.getAttribute('data-cat') === filter) ? '' : 'none';
      });
    });
  });
})();
</script>
@endif
