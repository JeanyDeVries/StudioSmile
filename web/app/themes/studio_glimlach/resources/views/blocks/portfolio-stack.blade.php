{{--
  Portfolio — Print Stack (redesign of "Portfolio — Volledig overzicht")

  Concept: each shoot is previewed as a small fanned stack of printed
  photos — white paper border, soft rotation, layered shadow — rather
  than a uniform masonry grid. The shoot list reads as a contents index;
  selecting one swaps its typography from serif to the site's script
  face instead of toggling a filter-pill background.

  Clicking the stack "spreads the prints out on the table": each print
  animates from its real position and angle in the fanned stack to its
  real position in the grid (a measured A-to-B move — see the FLIP
  animation in the script below), and clicking any photo there opens it
  large in a lightbox.
--}}
@php
  $bg        = $attributes->backgroundColor ?? '#F7F4EB';
  $fg        = $attributes->textColor       ?? '#4A5844';
  $heading   = $attributes->heading ?? 'Een kijkje in onze shoots';
  $intro     = $attributes->intro   ?? 'Elke sessie krijgt haar eigen verhaal. Hieronder een paar foto’s uit elke serie — klik op de stapel om alles te bekijken.';
  $maxPreview = max(1, min(3, intval($attributes->maxPreview ?? 3)));
  $tones     = ['clay', 'sage', 'warm', 'cream', 'muted', 'sand', 'deep'];

  // Data structure: shoots = [{ name, images: [{id, url}] }]
  $shoots = $attributes->shoots ?? [];
  $hasShoots = !empty($shoots) && collect($shoots)->sum(fn($s) => count($s['images'] ?? [])) > 0;
  $multiple  = count($shoots) > 1;
@endphp

<section
  class="ps-block {{ $attributes->className ?? '' }}"
  style="background-color: {{ $bg }}; color: {{ $fg }};"
>
  <div class="shell">

    <div class="ps-head reveal">
      <h2 class="ps-heading" style="{{ \App\sg_typography_style($attributes) }}">{{ $heading }}</h2>
      <p class="ps-intro">{{ $intro }}</p>
    </div>

    <div class="ps-layout reveal">

      {{-- ── Index: the shoot list doubles as the filter ── --}}
      @if($hasShoots && $multiple)
        <nav class="ps-index" aria-label="Kies een sessie">
          @foreach($shoots as $si => $shoot)
            @php $slug = sanitize_title($shoot['name'] ?? "shoot-{$si}"); @endphp
            <button
              type="button"
              class="ps-index-item{{ $si === 0 ? ' is-active' : '' }}"
              data-shoot="{{ $slug }}"
              aria-current="{{ $si === 0 ? 'true' : 'false' }}"
            >{{ $shoot['name'] ?: 'Naamloze sessie' }}</button>
          @endforeach
        </nav>
      @endif

      {{-- ── Stage: one fanned print-stack per shoot, cross-fades on selection ── --}}
      <div class="ps-stage">
        @if($hasShoots)
          @foreach($shoots as $si => $shoot)
            @php
              $slug      = sanitize_title($shoot['name'] ?? "shoot-{$si}");
              $allImages = $shoot['images'] ?? [];
              $preview   = array_slice($allImages, 0, $maxPreview);
              $total     = count($allImages);
              $shootName = $shoot['name'] ?: 'Naamloze sessie';
            @endphp
            <div class="ps-pane{{ $si === 0 ? ' is-active' : '' }}" data-shoot="{{ $slug }}">

              {{--
                Stack zone — the fan and the grid share the exact same
                spot (a CSS Grid overlay: both placed in the same cell),
                so opening the stack fills its own space instead of
                pushing the photos down below it. The fan stays rendered
                (just invisible) while expanded, which is also what keeps
                its on-screen position measurable for the FLIP animation
                to fly back to on collapse.
              --}}
              <div class="ps-stack-zone">
                {{-- Fanned preview — click or press Enter/Space to spread it out --}}
                <div
                  class="ps-prints"
                  style="--print-count: {{ max(count($preview), 1) }};"
                  role="button"
                  tabindex="0"
                  aria-expanded="false"
                  aria-label="Bekijk alle foto’s van {{ $shootName }}"
                >
                  @forelse($preview as $ii => $img)
                    <div class="ps-print">
                      @if(!empty($img['id']))
                        {!! wp_get_attachment_image($img['id'], 'large', false, [
                          'style'   => 'width:100%; height:100%; object-fit:cover; display:block;',
                          'loading' => 'lazy',
                        ]) !!}
                      @elseif(\App\sg_show_image_placeholders())
                        <div class="ph" style="width:100%; height:100%; background:var(--{{ $tones[($si + $ii) % count($tones)] }});"></div>
                      @endif
                    </div>
                  @empty
                    @if(\App\sg_show_image_placeholders())
                      <div class="ps-print">
                        <div class="ph" style="width:100%; height:100%; background:var(--{{ $tones[$si % count($tones)] }});"></div>
                      </div>
                    @endif
                  @endforelse
                </div>

                {{--
                  Grid — every photo in this shoot. The first {{ $maxPreview }}
                  items here are the same photos as in the fanned preview
                  above, in the same order, so the script can fly each one
                  from its real stack position to its real grid cell.
                --}}
                <div class="ps-grid" aria-label="Alle foto’s van {{ $shootName }}">
                  @foreach($allImages as $ii => $img)
                    @if(!empty($img['id']))
                      @php $fullUrl = wp_get_attachment_image_url($img['id'], 'full'); @endphp
                      <button type="button" class="ps-grid-item" data-full="{{ $fullUrl }}" data-alt="{{ $shootName }} — foto {{ $ii + 1 }}">
                        {!! wp_get_attachment_image($img['id'], 'medium', false, [
                          'style'   => 'width:100%; height:100%; object-fit:cover; display:block;',
                          'loading' => 'lazy',
                        ]) !!}
                      </button>
                    @elseif(\App\sg_show_image_placeholders())
                      <div class="ps-grid-item ps-grid-item--ph">
                        <div class="ph" style="width:100%; height:100%; background:var(--{{ $tones[($si + $ii) % count($tones)] }});"></div>
                      </div>
                    @endif
                  @endforeach
                </div>
              </div>

              @php
                $openLabel = (!$multiple && $shootName)
                  ? "Bekijk alle {$total} foto" . ($total === 1 ? '' : "'s") . " van {$shootName}"
                  : "Bekijk alle {$total} foto" . ($total === 1 ? '' : "'s");
              @endphp
              <button type="button" class="ps-caption ps-caption-toggle" data-label-open="{{ $openLabel }}" data-label-close="Terug naar de stapel">
                {{ $openLabel }}
              </button>

            </div>
          @endforeach
        @else
          {{-- No content yet — show the concept with placeholder prints --}}
          <div class="ps-pane is-active" data-shoot="voorbeeld">
            <div class="ps-stack-zone">
              <div class="ps-prints" style="--print-count: 3;">
                <div class="ps-print"><div class="ph" style="width:100%; height:100%; background:var(--clay);"></div></div>
                <div class="ps-print"><div class="ph" style="width:100%; height:100%; background:var(--sage);"></div></div>
                <div class="ps-print"><div class="ph" style="width:100%; height:100%; background:var(--sand);"></div></div>
              </div>
            </div>
            <p class="ps-caption">Voorbeeldsessie &middot; voeg foto’s toe om te beginnen</p>
          </div>
        @endif
      </div>

    </div>
  </div>

  {{-- Lightbox — opens a photo from the filmstrip full-size --}}
  @if($hasShoots)
    <div class="ps-lightbox" aria-hidden="true">
      <button type="button" class="ps-lightbox-close" aria-label="Sluiten">&times;</button>
      <button type="button" class="ps-lightbox-prev" aria-label="Vorige foto">&larr;</button>
      <img class="ps-lightbox-img" src="" alt="" />
      <button type="button" class="ps-lightbox-next" aria-label="Volgende foto">&rarr;</button>
    </div>
  @endif
</section>

@if($hasShoots)
<script>
(function () {
  document.querySelectorAll('.ps-block').forEach(function (block) {
    var items    = block.querySelectorAll('.ps-index-item');
    var panes    = block.querySelectorAll('.ps-pane');
    var lightbox = block.querySelector('.ps-lightbox');

    // ── Shoot switcher (the index doubles as the filter) ──
    // Switching to a different shoot snaps any open stack shut instantly
    // — the FLIP animation is only for the deliberate open/close click.
    function collapseAll() {
      panes.forEach(function (p) {
        if (p._psSnapCollapse) p._psSnapCollapse();
      });
    }

    items.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var target = btn.getAttribute('data-shoot');
        if (btn.classList.contains('is-active')) return;

        items.forEach(function (b) {
          var active = (b === btn);
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-current', active ? 'true' : 'false');
        });
        collapseAll();
        panes.forEach(function (p) {
          p.classList.toggle('is-active', p.getAttribute('data-shoot') === target);
        });
      });
    });

    // ── Expand / collapse: a real FLIP animation ──
    // Each photo is measured in its actual stack position/angle, then
    // flown from exactly there to its actual grid cell (and reversed on
    // collapse) — a genuine A-to-B move rather than a generic fade.
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function getRotationDeg(el) {
      var t = window.getComputedStyle(el).transform;
      if (!t || t === 'none') return 0;
      var m = t.match(/matrix\(([^)]+)\)/);
      if (!m) return 0;
      var v = m[1].split(',').map(parseFloat);
      return Math.atan2(v[1], v[0]) * (180 / Math.PI);
    }

    function resetInline(el) {
      el.style.transition = '';
      el.style.transform = '';
      el.style.opacity = '';
    }

    panes.forEach(function (pane) {
      var prints = pane.querySelector('.ps-prints');
      var toggle = pane.querySelector('.ps-caption-toggle');
      var grid   = pane.querySelector('.ps-grid');
      if (!prints || !toggle || !grid) return;

      var stackPrints = Array.prototype.slice.call(prints.querySelectorAll('.ps-print'));
      var gridItems    = Array.prototype.slice.call(grid.querySelectorAll('.ps-grid-item'));
      var flipTimer    = null;

      function snapCollapse() {
        if (flipTimer) { clearTimeout(flipTimer); flipTimer = null; }
        pane.classList.remove('is-expanded');
        prints.style.visibility = '';
        prints.setAttribute('aria-expanded', 'false');
        toggle.textContent = toggle.getAttribute('data-label-open');
        gridItems.forEach(resetInline);
      }

      function expand() {
        if (flipTimer) clearTimeout(flipTimer);

        // FIRST — real position & angle of each stack print, right now.
        var firsts = stackPrints.map(function (el) {
          return { rect: el.getBoundingClientRect(), rot: getRotationDeg(el) };
        });
        var stackBox = prints.getBoundingClientRect();

        pane.classList.add('is-expanded');
        prints.setAttribute('aria-expanded', 'true');
        toggle.textContent = toggle.getAttribute('data-label-close');

        if (reduceMotion) return;

        // LAST — real position of each grid cell, now that it's laid out.
        var lasts = gridItems.map(function (el) { return el.getBoundingClientRect(); });

        // INVERT — place every grid item exactly over its stack print
        // (extra photos with no stack counterpart start small, from the
        // stack's own center) with no transition yet.
        gridItems.forEach(function (el, i) {
          var from  = firsts[i];
          var to    = lasts[i];
          var origin = from ? from.rect : stackBox;
          var scale  = from ? (from.rect.width / to.width) : 0.3;
          var rot    = from ? from.rot : 0;
          var dx = (origin.left + origin.width / 2) - (to.left + to.width / 2);
          var dy = (origin.top + origin.height / 2) - (to.top + to.height / 2);

          el.style.transition = 'none';
          el.style.opacity = from ? '1' : '0';
          el.style.transform = 'translate(' + dx + 'px,' + dy + 'px) scale(' + scale + ') rotate(' + rot + 'deg)';
        });

        // Prints are now visually replaced by the grid items sitting on
        // top of them — hide them so there's no double image.
        prints.style.visibility = 'hidden';

        // Force the browser to commit the inverted ("from") frame before
        // animating to the identity transform.
        // eslint-disable-next-line no-unused-expressions
        grid.offsetHeight;

        var duration  = 700; // ms
        var maxStagger = 10;
        var stagger   = 40;  // ms per item, capped at maxStagger items

        requestAnimationFrame(function () {
          requestAnimationFrame(function () {
            // PLAY — animate every item from its inverted start to its
            // real grid position, staggered slightly per item.
            gridItems.forEach(function (el, i) {
              var delay = Math.min(i, maxStagger) * stagger;
              el.style.transition =
                'transform ' + duration + 'ms cubic-bezier(0.22, 1, 0.36, 1) ' + delay + 'ms, ' +
                'opacity 350ms ease ' + delay + 'ms';
              el.style.transform = 'translate(0, 0) scale(1) rotate(0deg)';
              el.style.opacity = '1';
            });
          });
        });

        // Cleanup fires only once the slowest (most-delayed) item has
        // actually finished, however many photos this shoot has.
        var worstDelay = Math.min(gridItems.length - 1, maxStagger) * stagger;
        flipTimer = setTimeout(function () {
          gridItems.forEach(resetInline);
        }, duration + worstDelay + 80);
      }

      function collapse() {
        if (flipTimer) clearTimeout(flipTimer);

        if (reduceMotion || !stackPrints.length) {
          snapCollapse();
          return;
        }

        // Measure where each stack print will reappear, while it's still
        // invisible, so the grid items can fly back to the real spot.
        var targets = stackPrints.map(function (el) {
          return { rect: el.getBoundingClientRect(), rot: getRotationDeg(el) };
        });

        var duration   = 520; // ms
        var maxStagger = 10;
        var stagger    = 25;  // ms per item, capped at maxStagger items

        // Items are currently sitting at their normal grid position —
        // nothing has moved yet. Turn the transition on first…
        gridItems.forEach(function (el, i) {
          var delay = Math.min(i, maxStagger) * stagger;
          el.style.transition =
            'transform ' + duration + 'ms cubic-bezier(0.4, 0, 0.2, 1) ' + delay + 'ms, ' +
            'opacity 400ms ease ' + delay + 'ms';
        });

        // …force the browser to register that transition…
        // eslint-disable-next-line no-unused-expressions
        grid.offsetHeight;

        // …then change the value it animates towards: each photo flies
        // back to wherever its stack print will reappear; extra photos
        // with no stack counterpart just shrink away toward its center.
        gridItems.forEach(function (el, i) {
          var current = el.getBoundingClientRect();
          var target  = targets[i];
          if (target) {
            var scale = target.rect.width / current.width;
            var dx = (target.rect.left + target.rect.width / 2) - (current.left + current.width / 2);
            var dy = (target.rect.top + target.rect.height / 2) - (current.top + current.height / 2);
            el.style.transform = 'translate(' + dx + 'px,' + dy + 'px) scale(' + scale + ') rotate(' + target.rot + 'deg)';
          } else {
            el.style.transform = 'scale(0.3)';
            el.style.opacity = '0';
          }
        });

        var worstDelay = Math.min(gridItems.length - 1, maxStagger) * stagger;
        flipTimer = setTimeout(snapCollapse, duration + worstDelay + 80);
      }

      function toggleExpanded() {
        if (pane.classList.contains('is-expanded')) {
          collapse();
        } else {
          expand();
        }
      }

      prints.addEventListener('click', toggleExpanded);
      prints.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          toggleExpanded();
        }
      });
      toggle.addEventListener('click', toggleExpanded);

      // Exposed so the shoot-switcher can snap this pane closed instantly.
      pane._psSnapCollapse = snapCollapse;
    });

    // ── Lightbox ──
    if (lightbox) {
      var img      = lightbox.querySelector('.ps-lightbox-img');
      var closeBtn = lightbox.querySelector('.ps-lightbox-close');
      var prevBtn  = lightbox.querySelector('.ps-lightbox-prev');
      var nextBtn  = lightbox.querySelector('.ps-lightbox-next');
      var photos   = [];
      var index    = 0;

      function show(i) {
        if (!photos.length) return;
        index = (i + photos.length) % photos.length;
        var btn = photos[index];
        img.src = btn.getAttribute('data-full');
        img.alt = btn.getAttribute('data-alt') || '';
      }

      function open(list, startIndex) {
        photos = list;
        show(startIndex);
        lightbox.classList.add('is-open');
        lightbox.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
      }

      function close() {
        lightbox.classList.remove('is-open');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
      }

      block.querySelectorAll('.ps-grid').forEach(function (grid) {
        var buttons = Array.prototype.slice.call(grid.querySelectorAll('.ps-grid-item[data-full]'));
        buttons.forEach(function (btn, i) {
          btn.addEventListener('click', function () {
            open(buttons, i);
          });
        });
      });

      closeBtn.addEventListener('click', close);
      prevBtn.addEventListener('click', function () { show(index - 1); });
      nextBtn.addEventListener('click', function () { show(index + 1); });
      lightbox.addEventListener('click', function (e) {
        if (e.target === lightbox) close();
      });
      document.addEventListener('keydown', function (e) {
        if (!lightbox.classList.contains('is-open')) return;
        if (e.key === 'Escape') close();
        if (e.key === 'ArrowLeft') show(index - 1);
        if (e.key === 'ArrowRight') show(index + 1);
      });
    }
  });
})();
</script>
@endif
