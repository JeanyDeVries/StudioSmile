document.addEventListener('DOMContentLoaded', () => {
  // sg-nav: hide while opening splash is on screen, show after scrolling past
  const sgNav = document.querySelector('.sg-nav');
  if (sgNav) {
    const opening = document.querySelector('.opening');

    const updateNav = () => {
      const onHero = opening && opening.getBoundingClientRect().bottom > sgNav.offsetHeight;
      sgNav.classList.toggle('nav-on-hero', Boolean(onHero));
      sgNav.classList.toggle('scrolled', window.scrollY > 8);
    };

    // The nav is fixed; blocks that start right below it (hero carousel)
    // read its unscrolled height from --nav-h.
    const setNavHeight = () => {
      if (window.scrollY <= 8) {
        document.documentElement.style.setProperty('--nav-h', `${sgNav.offsetHeight}px`);
      }
    };

    updateNav();
    setNavHeight();
    window.addEventListener('scroll', updateNav, { passive: true });
    window.addEventListener('resize', () => { updateNav(); setNavHeight(); });
    window.addEventListener('load', setNavHeight);

    // Mobile hamburger toggle
    const toggle = document.getElementById('sg-nav-toggle');
    const links = sgNav.querySelector('.sg-nav-links');
    if (toggle && links) {
      toggle.addEventListener('click', () => {
        const expanded = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', String(!expanded));
        links.classList.toggle('open', !expanded);
      });
      // Close on link click (single-page nav)
      links.querySelectorAll('a').forEach(a => {
        a.addEventListener('click', () => {
          toggle.setAttribute('aria-expanded', 'false');
          links.classList.remove('open');
        });
      });
    }
  }

  // Hero carousel (sg/hero-carousel): endless loop via cloned edge slides.
  document.querySelectorAll('.hero-carousel').forEach((root) => {
    const track = root.querySelector('.hc-track');
    const originals = Array.from(track.children);
    const n = originals.length;
    const dotsWrap = root.querySelector('.hc-dots');
    const interval = (parseInt(root.dataset.interval, 10) || 0) * 1000;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let perView = 1;
    let index = 0;
    let timer = null;

    const readPerView = () => Math.max(1, parseInt(getComputedStyle(root).getPropertyValue('--per-view'), 10) || 1);

    const setPos = (animate) => {
      track.style.transition = animate ? '' : 'none';
      track.style.transform = `translateX(${-index * (100 / perView)}%)`;
      if (!animate) void track.offsetWidth; // flush, so the next move animates again
      if (dotsWrap) {
        const active = ((index - perView) % n + n) % n;
        dotsWrap.querySelectorAll('button').forEach((d, i) => d.setAttribute('aria-selected', String(i === active)));
      }
    };

    const build = () => {
      perView = readPerView();
      track.querySelectorAll('.hc-clone').forEach((c) => c.remove());
      const canMove = n > perView;
      root.classList.toggle('hc-static', !canMove);
      if (!canMove) { index = 0; track.style.transform = ''; return; }
      originals.slice(-perView).forEach((s) => {
        const c = s.cloneNode(true); c.classList.add('hc-clone'); c.setAttribute('aria-hidden', 'true'); track.prepend(c);
      });
      originals.slice(0, perView).forEach((s) => {
        const c = s.cloneNode(true); c.classList.add('hc-clone'); c.setAttribute('aria-hidden', 'true'); track.append(c);
      });
      index = perView;
      setPos(false);
    };

    const go = (to) => {
      if (n <= perView) return;
      index = to;
      setPos(true);
    };
    const next = () => go(index + 1);
    const prev = () => go(index - 1);

    track.addEventListener('transitionend', (e) => {
      if (e.target !== track) return;
      if (index >= n + perView) { index -= n; setPos(false); }
      if (index < perView) { index += n; setPos(false); }
    });

    if (dotsWrap) {
      dotsWrap.innerHTML = originals.map((_, i) =>
        `<button type="button" role="tab" aria-label="Foto ${i + 1}" aria-selected="false"></button>`).join('');
      dotsWrap.querySelectorAll('button').forEach((d, i) => d.addEventListener('click', () => { go(i + perView); restart(); }));
    }
    root.querySelector('.hc-arrow--next')?.addEventListener('click', () => { next(); restart(); });
    root.querySelector('.hc-arrow--prev')?.addEventListener('click', () => { prev(); restart(); });

    // Swipe
    let startX = null;
    root.addEventListener('pointerdown', (e) => { if (!e.target.closest('a, button')) startX = e.clientX; });
    root.addEventListener('pointerup', (e) => {
      if (startX === null) return;
      const dx = e.clientX - startX;
      startX = null;
      if (Math.abs(dx) > 40) { (dx < 0 ? next : prev)(); restart(); }
    });

    // Autoplay: pauses on hover / keyboard focus / hidden tab, off for reduced motion.
    const stop = () => { clearInterval(timer); timer = null; };
    const start = () => { if (interval && !reduceMotion && !timer) timer = setInterval(next, interval); };
    function restart() { stop(); start(); }
    root.addEventListener('mouseenter', stop);
    root.addEventListener('mouseleave', start);
    root.addEventListener('focusin', stop);
    root.addEventListener('focusout', start);
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));

    build();
    start();
    let lastPerView = perView;
    window.addEventListener('resize', () => {
      if (readPerView() !== lastPerView) { build(); lastPerView = perView; }
    });
  });

  // 2. Opening scroll arrow
  const scrollArrow = document.getElementById('opening-scroll-btn');
  if (scrollArrow) {
    const openingSection = scrollArrow.closest('.opening');

    // Hide arrow as soon as the user scrolls at all
    const arrowObserver = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        scrollArrow.classList.toggle('arrow-hidden', !e.isIntersecting);
      });
    }, { threshold: 0.5 }); // hide when less than half the opening is visible

    if (openingSection) arrowObserver.observe(openingSection);

    // Click: smooth scroll to the next block after the opening
    scrollArrow.addEventListener('click', () => {
      const nextBlock = openingSection ? openingSection.nextElementSibling : null;
      if (nextBlock) {
        nextBlock.scrollIntoView({ behavior: 'smooth', block: 'start' });
      } else {
        window.scrollBy({ top: window.innerHeight, behavior: 'smooth' });
      }
    });
  }

  // 3. Reveal on scroll
  const els = document.querySelectorAll(".reveal");

  if (els.length > 0) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(e => { if (e.isIntersecting) e.target.classList.add("in"); });
    }, { threshold: 0.1 });
    els.forEach(el => io.observe(el));
  }

  // 2. Booking Modal — self-bootstrapping so it works on every page,
  //    even when the appointment block is not placed in Gutenberg.
  let modalContainer = document.getElementById('booking-modal-container');
  if (!modalContainer) {
    // No appointment block on this page — create the modal DOM ourselves
    modalContainer = document.createElement('div');
    modalContainer.id = 'booking-modal-container';
    // The overlay itself is what we show/hide, the container is always in DOM
    modalContainer.innerHTML = `
      <div class="modal-overlay" id="booking-modal-overlay" style="display:none">
        <div class="modal" id="booking-modal-content" onclick="event.stopPropagation()">
          <button type="button" class="modal-close" aria-label="Sluiten" onclick="document.dispatchEvent(new CustomEvent('closeBookingModal'))">&#x00D7;</button>
          <div id="booking-app"
               data-shoot-types='[{"id":"newborn","label":"Newborn","sub":"0 \u2013 2 weken"},{"id":"baby","label":"Baby &amp; sitter","sub":"3 \u2013 12 maanden"},{"id":"gezin","label":"Gezinsshoot","sub":"Alle leeftijden"},{"id":"verjaardag","label":"Eerste verjaardag","sub":"11 \u2013 14 maanden"},{"id":"zwanger","label":"Zwangerschap","sub":"Vanaf 30 weken"},{"id":"koppel","label":"Koppel","sub":"Met z\u2019n twee\u00EBn"}]'
               data-success-msg="Je hoort binnen 24 uur van ons met een bevestiging.">
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(modalContainer);
  } else {
    // Appointment block exists — move it to body root so z-index stacking works
    document.body.appendChild(modalContainer);
    // Ensure overlay starts hidden
    const existingOverlay = modalContainer.querySelector('.modal-overlay');
    if (existingOverlay) existingOverlay.style.display = 'none';
  }

  if (modalContainer) {
    const overlay = document.getElementById('booking-modal-overlay');
    const appDiv = document.getElementById('booking-app');
    let lastFocus = null;

    let shootTypes = [];
    let successMsg = 'Je hoort binnen 24 uur van ons met een bevestiging.';
    if (appDiv) {
      try {
        shootTypes = JSON.parse(appDiv.getAttribute('data-shoot-types') || '[]');
        successMsg = appDiv.getAttribute('data-success-msg') || successMsg;
      } catch (e) { }
    }

    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[c]);

    const emptyData = () => ({ type: '', month: '', name: '', email: '', phone: '', discountCode: '', note: '' });
    let step = 1;
    let data = emptyData();
    let error = '';

    const canNext = () => step === 1
      ? Boolean(data.type) && Boolean(data.month)
      : Boolean(data.name.trim()) && /^\S+@\S+\.\S+$/.test(data.email.trim());

    const syncNextButton = () => {
      const nextBtn = document.getElementById('st-next');
      if (nextBtn) nextBtn.disabled = !canNext();
    };

    // The next twelve months, starting with this one: [{ value: '2027-03', month: 'maart', year: 2027 }]
    const upcomingMonths = () => {
      const now = new Date();
      const name = new Intl.DateTimeFormat('nl-NL', { month: 'long' });
      return Array.from({ length: 12 }, (_, i) => {
        const d = new Date(now.getFullYear(), now.getMonth() + i, 1);
        return { value: `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`, month: name.format(d), year: d.getFullYear() };
      });
    };
    const monthLabel = (value) => {
      const m = upcomingMonths().find(x => x.value === value);
      return m ? `${m.month} ${m.year}` : value;
    };

    const renderBookingForm = () => {
      if (!appDiv) return;

      if (step === 3) {
        const typeObj = shootTypes.find(t => t.id === data.type);
        const typeLabel = typeObj ? typeObj.label.toLowerCase() : 'shoot';
        appDiv.innerHTML = `
          <div class="booking-success">
            <span class="script">Dankjewel!</span>
            <h2 class="h-2" style="margin-top: 20px;">We nemen snel contact op</h2>
            <p class="body" style="margin-top: 16px; max-width: 380px; margin-left: auto; margin-right: auto;">
              Je verzoek voor een <strong>${typeLabel}</strong> is binnen. Je voorkeursmaand: <strong>${esc(monthLabel(data.month))}</strong>. ${esc(successMsg)}
            </p>
            <button class="btn" style="margin-top: 32px;" data-close>Sluiten</button>
          </div>
        `;
        appDiv.querySelector('[data-close]').addEventListener('click', closeModal);
        return;
      }

      const typesHtml = shootTypes.map(t => `
        <button type="button" class="shoot-type ${data.type === t.id ? 'selected' : ''}" data-id="${esc(t.id)}" aria-pressed="${data.type === t.id}">
          ${t.label}
          <small>${t.sub}</small>
        </button>
      `).join('');

      const thisYear = new Date().getFullYear();
      const monthsHtml = upcomingMonths().map(m => `
        <button type="button" class="month-option ${data.month === m.value ? 'selected' : ''}" data-month="${m.value}" aria-pressed="${data.month === m.value}">
          ${esc(m.month)}${m.year !== thisYear ? `<small>${m.year}</small>` : ''}
        </button>
      `).join('');

      const step1Html = `
        <div class="form-row">
          <label>Type shoot</label>
          <div class="shoot-types">${typesHtml}</div>
        </div>
        <div class="form-row">
          <label id="st-month-label">Voorkeursmaand</label>
          <div class="month-options" role="group" aria-labelledby="st-month-label">${monthsHtml}</div>
        </div>
      `;

      const step2Html = `
        <div class="form-row">
          <label for="st-name">Je naam</label>
          <input type="text" id="st-name" autocomplete="name" placeholder="Voor- en achternaam" value="${esc(data.name)}" />
        </div>
        <div class="form-row">
          <label for="st-email">E-mailadres</label>
          <input type="email" id="st-email" autocomplete="email" placeholder="jij@voorbeeld.nl" value="${esc(data.email)}" />
        </div>
        <div class="form-row">
          <label for="st-phone">Telefoonnummer (optioneel)</label>
          <input type="tel" id="st-phone" autocomplete="tel" placeholder="+31 6 ..." value="${esc(data.phone)}" />
        </div>
        <div class="form-row">
          <label for="st-discountCode">Kortingscode (optioneel)</label>
          <input type="text" id="st-discountCode" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="50" value="${esc(data.discountCode)}" />
        </div>
        <div class="form-row">
          <label for="st-note">Vertel kort iets over jullie (optioneel)</label>
          <textarea id="st-note" placeholder="Hoeveel kinderen, locatievoorkeur, bijzonderheden...">${esc(data.note)}</textarea>
        </div>
      `;

      appDiv.innerHTML = `
        <div class="eyebrow" style="margin-bottom: 12px;">Stap ${step} van 2</div>
        <h2 class="h-2" id="booking-title">Plan je <span class="script" style="color: var(--terracotta);">shoot</span></h2>
        <p class="modal-sub">Kies je shoot en je voorkeursmaand, dan neem ik zo snel mogelijk contact met je op om een datum te plannen!</p>
        <div>${step === 1 ? step1Html : step2Html}</div>
        ${error ? `<p class="booking-error" role="alert">${esc(error)}</p>` : ''}
        <div class="booking-actions">
          ${step > 1 ? '<button type="button" class="btn btn-ghost" id="st-back">← Terug</button>' : '<span></span>'}
          <button type="button" class="btn" id="st-next">${step === 1 ? 'Volgende →' : 'Verstuur aanvraag'}</button>
        </div>
        ${step === 2 && window.sgPrivacyUrl ? `<p class="form-privacy">We gebruiken je gegevens alleen om je aanvraag af te handelen. Lees meer in onze <a href="${esc(window.sgPrivacyUrl)}" target="_blank" rel="noopener">privacyverklaring</a>.</p>` : ''}
      `;

      if (step === 1) {
        appDiv.querySelectorAll('.shoot-type').forEach(b => {
          b.addEventListener('click', () => {
            data.type = b.getAttribute('data-id');
            appDiv.querySelectorAll('.shoot-type').forEach(other => {
              const selected = other === b;
              other.classList.toggle('selected', selected);
              other.setAttribute('aria-pressed', String(selected));
            });
            syncNextButton();
          });
        });
        appDiv.querySelectorAll('.month-option').forEach(b => {
          b.addEventListener('click', () => {
            data.month = b.getAttribute('data-month');
            appDiv.querySelectorAll('.month-option').forEach(other => {
              const selected = other === b;
              other.classList.toggle('selected', selected);
              other.setAttribute('aria-pressed', String(selected));
            });
            syncNextButton();
          });
        });
      } else {
        ['name', 'email', 'phone', 'discountCode', 'note'].forEach(field => {
          document.getElementById('st-' + field).addEventListener('input', (e) => {
            data[field] = e.target.value;
            syncNextButton();
          });
        });
      }

      const backBtn = document.getElementById('st-back');
      if (backBtn) {
        backBtn.addEventListener('click', () => { step--; error = ''; renderBookingForm(); });
      }

      const nextBtn = document.getElementById('st-next');
      syncNextButton();
      nextBtn.addEventListener('click', async () => {
        if (!canNext()) return;
        if (step === 1) {
          step = 2;
          error = '';
          renderBookingForm();
          document.getElementById('st-name')?.focus();
          return;
        }

        nextBtn.textContent = 'Verzenden...';
        nextBtn.disabled = true;
        try {
          const res = await fetch('/wp-json/sg/v1/appointment', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ...data, typeLabel: shootTypes.find(t => t.id === data.type)?.label ?? '' }),
          });
          error = res.ok ? '' : 'Er ging iets mis bij het versturen. Probeer het later opnieuw of mail ons direct.';
          if (res.ok) step = 3;
        } catch (err) {
          error = 'Geen verbinding. Controleer je internet en probeer het opnieuw.';
        }
        renderBookingForm();
      });
    };

    // Always ask the server for the current shoot types on open — they
    // come from the Price Overview block's packages, which can change at
    // any time, and the Appointment block (whose markup seeds the initial
    // `shootTypes` above) isn't guaranteed to be on every page.
    const refreshShootTypes = async () => {
      try {
        const res = await fetch('/wp-json/sg/v1/shoot-types');
        if (!res.ok) return;
        const fresh = await res.json();
        if (Array.isArray(fresh) && fresh.length) {
          shootTypes = fresh;
          if (step === 1) renderBookingForm();
        }
      } catch (e) { /* offline or unreachable — keep whatever we started with */ }
    };

    // A "Plan deze shoot" button can pass the shoot to preselect:
    // new CustomEvent('openBookingModal', { detail: { type: 'Sittersessie' } })
    const matchType = (wanted) => {
      if (!wanted) return '';
      const w = String(wanted).toLowerCase();
      const t = shootTypes.find(s => s.id === w || String(s.label).toLowerCase() === w);
      return t ? t.id : '';
    };

    const openModal = (e) => {
      if (!overlay) return;
      lastFocus = document.activeElement;
      step = 1;
      data = emptyData();
      const wanted = e?.detail?.type || '';
      data.type = matchType(wanted);
      error = '';
      renderBookingForm();
      overlay.style.display = 'flex';
      document.documentElement.classList.add('modal-open');
      overlay.querySelector('.shoot-type, input, button')?.focus();
      refreshShootTypes().then(() => {
        // The fresh list may hold the shoot the initial one didn't.
        if (wanted && !data.type && step === 1) { data.type = matchType(wanted); renderBookingForm(); }
      });
    };

    const closeModal = () => {
      if (!overlay) return;
      overlay.style.display = 'none';
      document.documentElement.classList.remove('modal-open');
      lastFocus?.focus?.();
    };

    document.addEventListener('openBookingModal', openModal);
    document.addEventListener('closeBookingModal', closeModal);
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && overlay && overlay.style.display !== 'none') closeModal();
    });

    if (overlay) {
      overlay.style.display = 'none';
      overlay.setAttribute('role', 'dialog');
      overlay.setAttribute('aria-modal', 'true');
      overlay.setAttribute('aria-labelledby', 'booking-title');
      overlay.addEventListener('click', closeModal);
    }
  }
});

// ── Studio Smile gallery: category filter ──────────────────────────────
// Category cards toggle which photos are shown; "Alles" shows the starred
// ones. The chosen category is kept in the URL hash (#newborn) so a link
// can open the portfolio on one category.
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.smg').forEach((section) => {
    const grid = section.querySelector('[data-smg-grid]');
    const filters = section.querySelectorAll('[data-smg-filters] [data-filter]');
    if (!grid || !filters.length) return;

    const items = [...grid.querySelectorAll('.smg-item')];
    const browse = section.querySelector('[data-smg-browse]');
    const current = section.querySelector('[data-smg-current]');
    const slugs = new Set([...filters].map((b) => b.dataset.filter));
    const nameOf = (slug) =>
      section.querySelector(`[data-smg-filters] [data-filter="${slug}"] .smg-cat-name`)?.textContent.trim() || '';

    const apply = (slug, { scroll = false, updateHash = true } = {}) => {
      if (!slugs.has(slug)) slug = 'all';
      items.forEach((item) => {
        const show = slug === 'all' ? item.dataset.all === '1' : item.dataset.cat === slug;
        // Restart the fade-in for photos that come back into view.
        if (show && item.hidden) { item.style.animation = 'none'; void item.offsetWidth; item.style.animation = ''; }
        item.hidden = !show;
      });
      filters.forEach((b) => {
        const on = b.dataset.filter === slug;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-pressed', on ? 'true' : 'false');
      });
      if (current) current.innerHTML = `<span>${nameOf(slug)}</span>`;
      if (browse) {
        browse.hidden = slug === 'all';
        browse.querySelectorAll('[data-filter]').forEach((b) => b.classList.toggle('is-active', b.dataset.filter === slug));
      }
      if (updateHash) {
        history.replaceState(null, '', slug === 'all' ? location.pathname + location.search : `#${slug}`);
      }
      if (scroll) {
        const top = section.querySelector('[data-smg-filters]').getBoundingClientRect().top + window.scrollY;
        const navH = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--nav-h')) || 0;
        window.scrollTo({ top: top - navH - 16, behavior: 'smooth' });
      }
    };

    filters.forEach((b) => b.addEventListener('click', () => apply(b.dataset.filter)));
    browse?.querySelectorAll('[data-filter]').forEach((b) =>
      b.addEventListener('click', () => apply(b.dataset.filter, { scroll: true })));

    const fromHash = decodeURIComponent(location.hash.slice(1));
    apply(slugs.has(fromHash) ? fromHash : 'all', { updateHash: false });
    window.addEventListener('hashchange', () => apply(decodeURIComponent(location.hash.slice(1)), { updateHash: false }));
  });
});

// ── Lightbox ────────────────────────────────────────────────────────────
// Any element with data-lb-src opens it; prev/next walk the visible
// [data-lb-src] elements inside the same [data-lb-group].
document.addEventListener('DOMContentLoaded', () => {
  if (!document.querySelector('[data-lb-src]')) return;

  const lb = document.createElement('div');
  lb.className = 'sg-lb';
  lb.setAttribute('role', 'dialog');
  lb.setAttribute('aria-modal', 'true');
  lb.setAttribute('aria-label', 'Foto vergroot');
  lb.innerHTML = `
    <figure class="sg-lb-figure"><img class="sg-lb-img" alt="" /></figure>
    <div class="sg-lb-meta"><span class="sg-lb-caption"></span><span class="sg-lb-count"></span></div>
    <button type="button" class="sg-lb-btn sg-lb-close" aria-label="Sluiten">&times;</button>
    <button type="button" class="sg-lb-btn sg-lb-prev" aria-label="Vorige foto">&larr;</button>
    <button type="button" class="sg-lb-btn sg-lb-next" aria-label="Volgende foto">&rarr;</button>`;
  document.body.appendChild(lb);

  const img = lb.querySelector('.sg-lb-img');
  const caption = lb.querySelector('.sg-lb-caption');
  const count = lb.querySelector('.sg-lb-count');
  let list = [];
  let index = 0;
  let opener = null;
  let loadId = 0;

  const visible = (el) => el.offsetParent !== null || el.getClientRects().length > 0;

  const show = (i) => {
    index = (i + list.length) % list.length;
    const el = list[index];
    const alt = el.querySelector('img')?.getAttribute('alt') || el.dataset.lbCaption || '';
    img.classList.add('is-loading');
    const token = ++loadId;
    const next = new Image();
    next.onload = next.onerror = () => {
      if (token !== loadId) return; // a later photo was asked for meanwhile
      img.src = next.src;
      img.alt = alt;
      img.classList.remove('is-loading');
    };
    next.src = el.dataset.lbSrc;
    caption.textContent = el.dataset.lbCaption || '';
    count.textContent = `${index + 1} / ${list.length}`;
    lb.classList.toggle('is-single', list.length < 2);
    // Warm the neighbours so stepping through is instant.
    [index - 1, index + 1].forEach((n) => {
      const nb = list[(n + list.length) % list.length];
      if (nb) new Image().src = nb.dataset.lbSrc;
    });
  };

  const open = (el) => {
    const group = el.closest('[data-lb-group]');
    list = group ? [...group.querySelectorAll('[data-lb-src]')].filter(visible) : [el];
    opener = el;
    show(Math.max(0, list.indexOf(el)));
    lb.classList.add('is-open');
    document.body.classList.add('sg-lb-locked');
    lb.querySelector('.sg-lb-close').focus();
  };

  const close = () => {
    lb.classList.remove('is-open');
    document.body.classList.remove('sg-lb-locked');
    opener?.focus?.();
  };

  document.addEventListener('click', (e) => {
    const el = e.target.closest?.('[data-lb-src]');
    if (el && el.dataset.lbSrc) { e.preventDefault(); open(el); }
  });

  lb.querySelector('.sg-lb-close').addEventListener('click', close);
  lb.querySelector('.sg-lb-prev').addEventListener('click', () => show(index - 1));
  lb.querySelector('.sg-lb-next').addEventListener('click', () => show(index + 1));
  lb.addEventListener('click', (e) => { if (e.target === lb || e.target.classList.contains('sg-lb-figure')) close(); });

  document.addEventListener('keydown', (e) => {
    if (!lb.classList.contains('is-open')) return;
    if (e.key === 'Escape') close();
    else if (e.key === 'ArrowLeft') show(index - 1);
    else if (e.key === 'ArrowRight') show(index + 1);
    else if (e.key === 'Tab') {
      // Keep focus inside the lightbox.
      const btns = [...lb.querySelectorAll('button')].filter(visible);
      const first = btns[0], last = btns[btns.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });

  let startX = null;
  lb.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
  lb.addEventListener('touchend', (e) => {
    if (startX === null) return;
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 50) show(index + (dx < 0 ? 1 : -1));
    startX = null;
  });
});
