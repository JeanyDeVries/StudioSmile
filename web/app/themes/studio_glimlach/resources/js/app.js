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

    updateNav();
    window.addEventListener('scroll', updateNav, { passive: true });
    window.addEventListener('resize', updateNav);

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

    const emptyData = () => ({ type: '', dates: ['', '', ''], name: '', email: '', phone: '', discountCode: '', note: '' });
    let step = 1;
    let data = emptyData();
    let error = '';

    const canNext = () => step === 1
      ? Boolean(data.type) && data.dates.filter(Boolean).length >= 3
      : Boolean(data.name.trim()) && /^\S+@\S+\.\S+$/.test(data.email.trim());

    const syncNextButton = () => {
      const nextBtn = document.getElementById('st-next');
      if (nextBtn) nextBtn.disabled = !canNext();
    };

    const today = new Date().toISOString().slice(0, 10);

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
              Je verzoek voor een <strong>${typeLabel}</strong> is binnen. Je voorkeursdatums: <strong>${esc(data.dates.filter(Boolean).join(', '))}</strong>. ${esc(successMsg)}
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

      const dateRow = (i) => `
        <div class="date-row">
          <label class="date-row-label" for="st-date-${i}">${i + 1}e</label>
          <input type="date" id="st-date-${i}" min="${today}" value="${esc(data.dates[i])}" />
        </div>
      `;

      const step1Html = `
        <div class="form-row">
          <label>Type shoot</label>
          <div class="shoot-types">${typesHtml}</div>
        </div>
        <div class="form-row">
          <label>Drie voorkeursdatums</label>
          <div class="date-rows">${[0, 1, 2].map(dateRow).join('')}</div>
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
        <p class="modal-sub">Kies je shoot, geef drie voorkeuren door en dan neem ik zo snel als mogelijk contact op!</p>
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
        [0, 1, 2].forEach(i => {
          document.getElementById('st-date-' + i).addEventListener('input', (e) => {
            data.dates[i] = e.target.value;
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

    const openModal = () => {
      if (!overlay) return;
      lastFocus = document.activeElement;
      step = 1;
      data = emptyData();
      error = '';
      renderBookingForm();
      overlay.style.display = 'flex';
      document.documentElement.classList.add('modal-open');
      overlay.querySelector('.shoot-type, input, button')?.focus();
      refreshShootTypes();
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
