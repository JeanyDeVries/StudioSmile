@php
  $bg         = $attributes->backgroundColor ?? '#F2E9DE';
  $fg         = $attributes->textColor       ?? '#000000';
  $heading    = $attributes->heading  ?? 'Ons <span class="italic" style="font-weight:300;">portfolio</span>';
  $eyebrow    = $attributes->eyebrow  ?? 'Alle shoots · 2024–2026';
  $ctaText    = $attributes->ctaText  ?? 'Ook zulke foto’s van jullie gezin?';
  $allPageMax = max(1, intval($attributes->allPageMax ?? 4));
  $moreText   = $attributes->moreText ?? 'Kijk meer';
  $tones      = ['clay','sage','warm','cream','muted','sand','deep'];

  // Primary data structure: shoots = [{name, images:[{id, url, showOnAll}]}]
  $shoots = $attributes->shoots ?? [];

  // Backward-compat: if old flat images attr exists but no shoots, wrap them
  if (empty($shoots)) {
    $legacyImages = $attributes->images ?? [];
    if (!empty($legacyImages)) {
      $shoots = [['name' => '', 'images' => $legacyImages]];
    }
  }

  $hasCategories = count($shoots) > 1;
  $hasImages     = !empty($shoots) && collect($shoots)->sum(fn($s) => count($s['images'] ?? [])) > 0;
@endphp

<section
  class="pf-full {{ $attributes->className ?? '' }}"
  style="background-color: {{ $bg }}; color: {{ $fg }};"
>

  {{-- ── Header ── --}}
  <div class="shell">
    <div class="section-head reveal">
      <h1 class="section-title h-1" style="{{ \App\sg_typography_style($attributes) }}">{!! $heading !!}</h1>
      <div class="eyebrow">{{ $eyebrow }}</div>
    </div>

    {{-- ── Category filter pills (only when multiple shoots have names) ── --}}
    @if($hasCategories)
      <div class="pf-filters reveal">
        <button class="pf-filter active" data-filter="all">{{ $attributes->allLabel ?? 'Alles' }}</button>
        @foreach($shoots as $shoot)
          @if(!empty($shoot['name']))
            <button
              class="pf-filter"
              data-filter="{{ sanitize_title($shoot['name']) }}"
            >{{ $shoot['name'] }}</button>
          @endif
        @endforeach
      </div>
    @endif
  </div>

  {{-- ── Per-shoot masonry grids ── --}}
  @if($hasImages)
    @foreach($shoots as $si => $shoot)
      @php
        $shootImages = $shoot['images'] ?? [];
        $shootSlug   = sanitize_title($shoot['name'] ?? '');
        $shootLabel  = $shoot['name'] ?? '';

        // Determine which images are "showOnAll".
        // If the user has explicitly starred at least one image, use that selection.
        // Otherwise fall back to the first $allPageMax images.
        $hasExplicitSelection = collect($shootImages)->contains(fn($img) => isset($img['showOnAll']));

        // Count how many images are hidden on "Alles" so we know whether this
        // shoot needs a "Kijk meer" tile pointing to its own category tab.
        $shootVisibleCount = 0;
        foreach ($shootImages as $ci => $cImg) {
          $cOnAll = $hasExplicitSelection
            ? (bool)($cImg['showOnAll'] ?? true)
            : ($ci < $allPageMax);
          if ($cOnAll) {
            $shootVisibleCount++;
          }
        }
        $shootOverflowCount = count($shootImages) - $shootVisibleCount;
        $showMoreTile = $hasCategories && $shootSlug && $shootOverflowCount > 0;
      @endphp
      <div
        class="shell pf-shoot-block reveal"
        data-shoot="{{ $shootSlug }}"
      >
        @if($shootLabel && $hasCategories)
          <div class="pf-shoot-label eyebrow">{{ $shootLabel }}</div>
        @endif

        <div class="pf-shoot-row">
        <div class="portfolio pf-shoot-grid{{ $hasCategories ? ' pf-grid-uniform' : '' }}">
          @foreach($shootImages as $ii => $img)
            @php
              if ($hasExplicitSelection) {
                // Explicit: show on All only if user starred it
                $showOnAll = (bool)($img['showOnAll'] ?? true);
              } else {
                // Fallback: show first $allPageMax images on All
                $showOnAll = ($ii < $allPageMax);
              }
            @endphp
            @php
              // Work out each photo's own aspect ratio server-side (not by
              // inspecting the <img> at runtime — a WordPress core content
              // filter pattern-matches "img"/"width"/"height" together and
              // mangles nearby JS, which broke this when read client-side).
              // On a single category's own tab, this ratio drives a real
              // masonry pack (see the script below): every photo keeps its
              // own true proportions — whole, uncropped, at the same
              // resolution it was uploaded at — while still fitting
              // tightly together column by column. "Alles" instead forces
              // plain uniform squares (see .pf-grid-uniform).
              $cellRatio = 1.25; // sane 4:5 fallback for placeholders
              if (!empty($img['id'])) {
                $meta = wp_get_attachment_metadata($img['id']);
                if (!empty($meta['width']) && !empty($meta['height'])) {
                  $cellRatio = round($meta['height'] / $meta['width'], 4);
                }
              }
            @endphp
            <div class="portfolio-cell{{ $showOnAll ? '' : ' pf-overflow' }}" data-ratio="{{ $cellRatio }}">
              @if(!empty($img['id']))
                {!! wp_get_attachment_image($img['id'], 'large', false, [
                  'style'   => 'width:100%; height:auto; display:block;',
                  'loading' => 'lazy',
                ]) !!}
              @elseif(\App\sg_show_image_placeholders())
                <div class="ph" style="background:var(--{{ $tones[($si + $ii) % count($tones)] }}); width:100%; aspect-ratio:{{ 1 / $cellRatio }};"></div>
              @endif
            </div>
          @endforeach
        </div>

          @if($showMoreTile)
            <button
              type="button"
              class="pf-more-tile"
              data-more-target="{{ $shootSlug }}"
            >
              <span>{{ $moreText }}</span>
              <span class="pf-more-tile-arrow" aria-hidden="true">&rarr;</span>
            </button>
          @endif
        </div>
      </div>
    @endforeach

  @else
    {{-- No images configured yet — show placeholder grid --}}
    <div class="shell">
      <div class="portfolio reveal">
        @for($p = 0; $p < 6; $p++)
          <div class="portfolio-cell">
            <div class="ph" style="background:var(--{{ $tones[$p % count($tones)] }}); width:100%; aspect-ratio:{{ ($p % 3 === 1) ? '4/3' : '3/4' }};"></div>
          </div>
        @endfor
      </div>
    </div>
  @endif

</section>

<script>
(function () {
  // ── Real masonry for a single category's own tab: pack each photo into
  // whichever column is currently shortest, using its real aspect ratio
  // (computed server-side — see data-ratio) — so nothing is cropped or
  // resized out of proportion, it's simply arranged to fit tightly.
  // "Alles" (.pf-grid-uniform) skips packing and lets plain CSS Grid lay
  // the same photos out as uniform squares instead. ──
  var grids = document.querySelectorAll('.pf-shoot-grid');

  function columnCount() {
    return window.innerWidth <= 900 ? 2 : 4;
  }

  function getItems(grid) {
    if (!grid._pfItems) {
      grid._pfItems = Array.prototype.slice.call(grid.children);
    }
    return grid._pfItems;
  }

  function rebuildGrid(grid) {
    var items = getItems(grid).filter(function (el) {
      return el.style.display !== 'none';
    });

    if (grid.classList.contains('pf-grid-uniform')) {
      grid.innerHTML = '';
      items.forEach(function (el) { grid.appendChild(el); });
      return;
    }

    var cols = columnCount();
    var columns = [];
    var heights = [];
    for (var i = 0; i < cols; i++) {
      var col = document.createElement('div');
      col.className = 'pf-masonry-col';
      columns.push(col);
      heights.push(0);
    }

    // Greedy pack: each photo goes into whichever column is currently
    // shortest, so the columns stay roughly level and fit together
    // tightly instead of one column running far ahead of the others.
    items.forEach(function (cell) {
      var shortest = heights.indexOf(Math.min.apply(null, heights));
      columns[shortest].appendChild(cell);
      var ratio = parseFloat(cell.getAttribute('data-ratio')) || 1.25;
      heights[shortest] += ratio;
    });

    grid.innerHTML = '';
    columns.forEach(function (col) { grid.appendChild(col); });
  }

  function rebuildAll() {
    grids.forEach(rebuildGrid);
  }

  rebuildAll();

  var resizeTimer;
  window.addEventListener('resize', function () {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(rebuildAll, 150);
  });

  window._pfRebuildAll = rebuildAll;
})();
</script>

{{-- Filter + overflow JS — only injected when multiple categories exist --}}
@if($hasCategories)
<script>
(function () {
  var filters = document.querySelectorAll('.pf-filters .pf-filter');
  var blocks  = document.querySelectorAll('.pf-shoot-block');

  function applyFilter(filterVal) {
    blocks.forEach(function (block) {
      var slug    = block.getAttribute('data-shoot');
      var visible = (filterVal === 'all' || slug === filterVal);

      block.style.display = visible ? '' : 'none';

      // On "Alles": only the photos marked "zichtbaar op Alles".
      // On a category filter: show ALL photos of that shoot.
      // Use the layout script's own list (grid._pfItems): hidden photos are
      // detached from the DOM while "Alles" is active, so a querySelectorAll
      // here would never find them again and they'd stay hidden for good.
      var grid = block.querySelector('.pf-shoot-grid');
      var cells = (grid && grid._pfItems) ? grid._pfItems : block.querySelectorAll('.portfolio-cell');
      Array.prototype.forEach.call(cells, function (cell) {
        if (cell.classList.contains('pf-overflow')) {
          cell.style.display = (filterVal === 'all') ? 'none' : '';
        }
      });

      // "Alles" is a quick overview — uniform squares read as one calm
      // index across every category. A single category's own tab is
      // where the puzzle-fit bento layout (each photo its own shape)
      // applies.
      if (grid) {
        grid.classList.toggle('pf-grid-uniform', filterVal === 'all');
      }

      // The "Kijk meer" button only makes sense on "Alles" — once a single
      // category is selected, every photo in it is already shown.
      var moreTile = block.querySelector('.pf-more-tile');
      if (moreTile) {
        moreTile.style.display = (filterVal === 'all') ? '' : 'none';
      }
    });

    // Which photos are visible (and uniform-vs-masonry mode) just
    // changed — rebuild every grid's layout to match.
    if (window._pfRebuildAll) window._pfRebuildAll();
  }

  function setActiveFilter(filterVal) {
    filters.forEach(function (b) {
      b.classList.toggle('active', b.getAttribute('data-filter') === filterVal);
    });
    applyFilter(filterVal);
  }

  // Initial state: hide overflow images on "Alles"
  setActiveFilter('all');

  filters.forEach(function (btn) {
    btn.addEventListener('click', function () {
      setActiveFilter(btn.getAttribute('data-filter'));
    });
  });

  // "Kijk meer" tiles jump straight to that shoot's own category tab.
  document.addEventListener('click', function (e) {
    var tile = e.target.closest && e.target.closest('.pf-more-tile');
    if (!tile) return;

    var target = tile.getAttribute('data-more-target');
    setActiveFilter(target);

    var filterBar = document.querySelector('.pf-filters');
    if (filterBar) {
      filterBar.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
})();
</script>
@endif
