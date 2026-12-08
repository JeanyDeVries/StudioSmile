{{--
  Site-wide "Contact" button — fixed bottom-right on every page — and the
  popup form behind it (Naam / E-mail / Nummer / Vraag). Submits to the
  sg/v1/contact REST route registered in app/contact.php.
--}}
{{-- Privacy statement URL for the booking form (built in resources/js/app.js) --}}
<script>window.sgPrivacyUrl = @json((string) get_privacy_policy_url());</script>

<button
  type="button"
  class="contact-fab"
  id="sg-contact-fab"
  aria-haspopup="dialog"
  aria-controls="sg-contact-modal"
>
  Contact
</button>

<div class="modal-overlay" id="sg-contact-overlay" style="display:none;" onclick="document.dispatchEvent(new CustomEvent('closeContactModal'))">
  <div
    class="modal"
    id="sg-contact-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="sg-contact-title"
    onclick="event.stopPropagation()"
  >
    <button type="button" class="modal-close" aria-label="Sluiten" onclick="document.dispatchEvent(new CustomEvent('closeContactModal'))">&times;</button>

    <h2 id="sg-contact-title" class="h-2">Neem contact op</h2>
    <p class="modal-sub">Vul het formulier in, dan nemen we zo snel mogelijk contact met je op.</p>

    <form id="sg-contact-form" novalidate>
      <div class="form-row">
        <label for="sg-contact-naam">Naam</label>
        <input type="text" id="sg-contact-naam" name="naam" autocomplete="name" required>
        <p class="sg-contact-error" data-error-for="naam" hidden></p>
      </div>

      <div class="form-row">
        <label for="sg-contact-email">E-mail</label>
        <input type="email" id="sg-contact-email" name="email" autocomplete="email" required>
        <p class="sg-contact-error" data-error-for="email" hidden></p>
      </div>

      <div class="form-row">
        <label for="sg-contact-nummer">Nummer</label>
        <input type="tel" id="sg-contact-nummer" name="nummer" autocomplete="tel">
        <p class="sg-contact-error" data-error-for="nummer" hidden></p>
      </div>

      <div class="form-row">
        <label for="sg-contact-vraag">Vraag</label>
        <textarea id="sg-contact-vraag" name="vraag" required></textarea>
        <p class="sg-contact-error" data-error-for="vraag" hidden></p>
      </div>

      {{-- Honeypot — hidden from real visitors; bots tend to fill every field in --}}
      <div class="sg-contact-honeypot" aria-hidden="true">
        <label for="sg-contact-website">Website</label>
        <input type="text" id="sg-contact-website" name="website" tabindex="-1" autocomplete="off">
      </div>

      <p class="sg-contact-status" id="sg-contact-status" role="status" aria-live="polite" hidden></p>

      <button type="submit" class="btn" id="sg-contact-submit">Versturen</button>

      @if(get_privacy_policy_url())
        <p class="form-privacy">
          We gebruiken je gegevens alleen om je vraag te beantwoorden. Lees meer in onze
          <a href="{{ get_privacy_policy_url() }}" target="_blank" rel="noopener">privacyverklaring</a>.
        </p>
      @endif
    </form>
  </div>
</div>

<script>
(function () {
  var fab      = document.getElementById('sg-contact-fab');
  var overlay  = document.getElementById('sg-contact-overlay');
  var form     = document.getElementById('sg-contact-form');
  var status   = document.getElementById('sg-contact-status');
  var submit   = document.getElementById('sg-contact-submit');
  if (!fab || !overlay || !form) return;

  var lastFocus = null;

  function clearErrors() {
    form.querySelectorAll('.sg-contact-error').forEach(function (el) {
      el.textContent = '';
      el.hidden = true;
    });
    status.hidden = true;
    status.textContent = '';
    status.classList.remove('is-error', 'is-success');
  }

  function openModal() {
    lastFocus = document.activeElement;
    overlay.style.display = 'flex';
    document.documentElement.classList.add('modal-open');
    document.getElementById('sg-contact-naam')?.focus();
  }

  function closeModal() {
    overlay.style.display = 'none';
    document.documentElement.classList.remove('modal-open');
    lastFocus?.focus?.();
  }

  fab.addEventListener('click', openModal);
  document.addEventListener('openContactModal', openModal);
  document.addEventListener('closeContactModal', closeModal);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && overlay.style.display !== 'none') closeModal();
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    clearErrors();

    var data = {
      naam:    form.naam.value.trim(),
      email:   form.email.value.trim(),
      nummer:  form.nummer.value.trim(),
      vraag:   form.vraag.value.trim(),
      website: form.website.value, // honeypot
    };

    submit.disabled = true;
    submit.textContent = 'Versturen…';

    fetch('{{ esc_url_raw( rest_url('sg/v1/contact') ) }}', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    })
      .then(function (res) { return res.json().then(function (json) { return { ok: res.ok, json: json }; }); })
      .then(function (result) {
        if (result.ok && result.json.success) {
          form.reset();
          status.hidden = false;
          status.classList.add('is-success');
          status.textContent = 'Bedankt! Je bericht is verstuurd — we nemen snel contact op.';
          setTimeout(closeModal, 2200);
        } else {
          var errors = (result.json && result.json.errors) || {};
          Object.keys(errors).forEach(function (field) {
            var el = form.querySelector('.sg-contact-error[data-error-for="' + field + '"]');
            if (el) {
              el.textContent = errors[field];
              el.hidden = false;
            } else {
              status.hidden = false;
              status.classList.add('is-error');
              status.textContent = errors[field];
            }
          });
          if (!Object.keys(errors).length) {
            status.hidden = false;
            status.classList.add('is-error');
            status.textContent = 'Er ging iets mis. Probeer het later opnieuw.';
          }
        }
      })
      .catch(function () {
        status.hidden = false;
        status.classList.add('is-error');
        status.textContent = 'Er ging iets mis. Controleer je internetverbinding en probeer het opnieuw.';
      })
      .finally(function () {
        submit.disabled = false;
        submit.textContent = 'Versturen';
      });
  });
})();
</script>

{{--
  Keep the floating button from covering other things: while it overlaps a
  visible button, link or form field — or the footer, which has its own
  contact details — it fades out, and returns as soon as the spot is free.
--}}
<script>
(function () {
  var fab = document.getElementById('sg-contact-fab');
  if (!fab) return;

  var MARGIN = 8; // breathing room around the button, in px
  var SELECTOR = 'a[href], button, input, select, textarea, [role="button"], .btn, footer';
  var queued = false;

  function overlaps(a, b) {
    return a.left - MARGIN < b.right && a.right + MARGIN > b.left &&
           a.top - MARGIN < b.bottom && a.bottom + MARGIN > b.top;
  }

  function isVisible(el, r) {
    if (r.width === 0 || r.height === 0) return false;
    var s = getComputedStyle(el);
    return s.visibility !== 'hidden' && s.display !== 'none' && parseFloat(s.opacity) > 0.05;
  }

  function check() {
    queued = false;
    // Measure where the button sits, even while it's faded out.
    var f = fab.getBoundingClientRect();
    var hide = false;
    var candidates = document.querySelectorAll(SELECTOR);
    for (var i = 0; i < candidates.length && !hide; i++) {
      var el = candidates[i];
      if (el === fab || fab.contains(el) || el.closest('.modal-overlay, #wpadminbar')) continue;
      var r = el.getBoundingClientRect();
      if (r.bottom < f.top - MARGIN || r.top > f.bottom + MARGIN) continue; // cheap vertical reject
      if (overlaps(f, r) && isVisible(el, r)) hide = true;
    }
    fab.classList.toggle('is-obscuring', hide);
    fab.setAttribute('aria-hidden', hide ? 'true' : 'false');
    fab.tabIndex = hide ? -1 : 0;
  }

  function queue() {
    if (!queued) { queued = true; requestAnimationFrame(check); }
  }

  window.addEventListener('scroll', queue, { passive: true });
  window.addEventListener('resize', queue);
  window.addEventListener('load', queue);
  // Accordions, filters and reveal animations move things without scrolling.
  document.addEventListener('click', function () { setTimeout(queue, 350); });
  document.addEventListener('transitionend', queue);
  // Intro animations (e.g. the hero button fading in) only fire animationend.
  document.addEventListener('animationend', queue);
  queue();
  // Direct (not rAF) so it also settles in a tab that loaded in the background.
  [400, 1200, 2500].forEach(function (ms) { setTimeout(check, ms); });
})();
</script>
