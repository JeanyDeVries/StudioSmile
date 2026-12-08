document.addEventListener(`DOMContentLoaded`,()=>{let e=document.querySelector(`.sg-nav`);if(e){let t=document.querySelector(`.opening`),n=()=>{let n=t&&t.getBoundingClientRect().bottom>e.offsetHeight;e.classList.toggle(`nav-on-hero`,!!n),e.classList.toggle(`scrolled`,window.scrollY>8)};n(),window.addEventListener(`scroll`,n,{passive:!0}),window.addEventListener(`resize`,n);let r=document.getElementById(`sg-nav-toggle`),i=e.querySelector(`.sg-nav-links`);r&&i&&(r.addEventListener(`click`,()=>{let e=r.getAttribute(`aria-expanded`)===`true`;r.setAttribute(`aria-expanded`,String(!e)),i.classList.toggle(`open`,!e)}),i.querySelectorAll(`a`).forEach(e=>{e.addEventListener(`click`,()=>{r.setAttribute(`aria-expanded`,`false`),i.classList.remove(`open`)})}))}let t=document.getElementById(`opening-scroll-btn`);if(t){let e=t.closest(`.opening`),n=new IntersectionObserver(e=>{e.forEach(e=>{t.classList.toggle(`arrow-hidden`,!e.isIntersecting)})},{threshold:.5});e&&n.observe(e),t.addEventListener(`click`,()=>{let t=e?e.nextElementSibling:null;t?t.scrollIntoView({behavior:`smooth`,block:`start`}):window.scrollBy({top:window.innerHeight,behavior:`smooth`})})}let n=document.querySelectorAll(`.reveal`);if(n.length>0){let e=new IntersectionObserver(e=>{e.forEach(e=>{e.isIntersecting&&e.target.classList.add(`in`)})},{threshold:.1});n.forEach(t=>e.observe(t))}let r=document.getElementById(`booking-modal-container`);if(!r)r=document.createElement(`div`),r.id=`booking-modal-container`,r.innerHTML=`
      <div class="modal-overlay" id="booking-modal-overlay" style="display:none">
        <div class="modal" id="booking-modal-content" onclick="event.stopPropagation()">
          <button type="button" class="modal-close" aria-label="Sluiten" onclick="document.dispatchEvent(new CustomEvent('closeBookingModal'))">&#x00D7;</button>
          <div id="booking-app"
               data-shoot-types='[{"id":"newborn","label":"Newborn","sub":"0 – 2 weken"},{"id":"baby","label":"Baby &amp; sitter","sub":"3 – 12 maanden"},{"id":"gezin","label":"Gezinsshoot","sub":"Alle leeftijden"},{"id":"verjaardag","label":"Eerste verjaardag","sub":"11 – 14 maanden"},{"id":"zwanger","label":"Zwangerschap","sub":"Vanaf 30 weken"},{"id":"koppel","label":"Koppel","sub":"Met z’n tweeën"}]'
               data-success-msg="Je hoort binnen 24 uur van ons met een bevestiging.">
          </div>
        </div>
      </div>
    `,document.body.appendChild(r);else{document.body.appendChild(r);let e=r.querySelector(`.modal-overlay`);e&&(e.style.display=`none`)}if(r){let e=document.getElementById(`booking-modal-overlay`),t=document.getElementById(`booking-app`),n=null,r=[],i=`Je hoort binnen 24 uur van ons met een bevestiging.`;if(t)try{r=JSON.parse(t.getAttribute(`data-shoot-types`)||`[]`),i=t.getAttribute(`data-success-msg`)||i}catch{}let a=e=>String(e??``).replace(/[&<>"']/g,e=>({"&":`&amp;`,"<":`&lt;`,">":`&gt;`,'"':`&quot;`,"'":`&#39;`})[e]),o=()=>({type:``,dates:[``,``,``],name:``,email:``,phone:``,discountCode:``,note:``}),s=1,c=o(),l=``,u=()=>s===1?!!c.type&&c.dates.filter(Boolean).length>=3:!!c.name.trim()&&/^\S+@\S+\.\S+$/.test(c.email.trim()),d=()=>{let e=document.getElementById(`st-next`);e&&(e.disabled=!u())},f=new Date().toISOString().slice(0,10),p=()=>{if(!t)return;if(s===3){let e=r.find(e=>e.id===c.type);t.innerHTML=`
          <div class="booking-success">
            <span class="script">Dankjewel!</span>
            <h2 class="h-2" style="margin-top: 20px;">We nemen snel contact op</h2>
            <p class="body" style="margin-top: 16px; max-width: 380px; margin-left: auto; margin-right: auto;">
              Je verzoek voor een <strong>${e?e.label.toLowerCase():`shoot`}</strong> is binnen. Je voorkeursdatums: <strong>${a(c.dates.filter(Boolean).join(`, `))}</strong>. ${a(i)}
            </p>
            <button class="btn" style="margin-top: 32px;" data-close>Sluiten</button>
          </div>
        `,t.querySelector(`[data-close]`).addEventListener(`click`,g);return}let e=`
        <div class="form-row">
          <label>Type shoot</label>
          <div class="shoot-types">${r.map(e=>`
        <button type="button" class="shoot-type ${c.type===e.id?`selected`:``}" data-id="${a(e.id)}" aria-pressed="${c.type===e.id}">
          ${e.label}
          <small>${e.sub}</small>
        </button>
      `).join(``)}</div>
        </div>
        <div class="form-row">
          <label>Drie voorkeursdatums</label>
          <div class="date-rows">${[0,1,2].map(e=>`
        <div class="date-row">
          <label class="date-row-label" for="st-date-${e}">${e+1}e</label>
          <input type="date" id="st-date-${e}" min="${f}" value="${a(c.dates[e])}" />
        </div>
      `).join(``)}</div>
        </div>
      `,n=`
        <div class="form-row">
          <label for="st-name">Je naam</label>
          <input type="text" id="st-name" autocomplete="name" placeholder="Voor- en achternaam" value="${a(c.name)}" />
        </div>
        <div class="form-row">
          <label for="st-email">E-mailadres</label>
          <input type="email" id="st-email" autocomplete="email" placeholder="jij@voorbeeld.nl" value="${a(c.email)}" />
        </div>
        <div class="form-row">
          <label for="st-phone">Telefoonnummer (optioneel)</label>
          <input type="tel" id="st-phone" autocomplete="tel" placeholder="+31 6 ..." value="${a(c.phone)}" />
        </div>
        <div class="form-row">
          <label for="st-discountCode">Kortingscode (optioneel)</label>
          <input type="text" id="st-discountCode" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="50" value="${a(c.discountCode)}" />
        </div>
        <div class="form-row">
          <label for="st-note">Vertel kort iets over jullie (optioneel)</label>
          <textarea id="st-note" placeholder="Hoeveel kinderen, locatievoorkeur, bijzonderheden...">${a(c.note)}</textarea>
        </div>
      `;t.innerHTML=`
        <div class="eyebrow" style="margin-bottom: 12px;">Stap ${s} van 2</div>
        <h2 class="h-2" id="booking-title">Plan je <span class="script" style="color: var(--terracotta);">shoot</span></h2>
        <p class="modal-sub">Kies je shoot, geef drie voorkeuren door en dan neem ik zo snel als mogelijk contact op!</p>
        <div>${s===1?e:n}</div>
        ${l?`<p class="booking-error" role="alert">${a(l)}</p>`:``}
        <div class="booking-actions">
          ${s>1?`<button type="button" class="btn btn-ghost" id="st-back">← Terug</button>`:`<span></span>`}
          <button type="button" class="btn" id="st-next">${s===1?`Volgende →`:`Verstuur aanvraag`}</button>
        </div>
        ${s===2&&window.sgPrivacyUrl?`<p class="form-privacy">We gebruiken je gegevens alleen om je aanvraag af te handelen. Lees meer in onze <a href="${a(window.sgPrivacyUrl)}" target="_blank" rel="noopener">privacyverklaring</a>.</p>`:``}
      `,s===1?(t.querySelectorAll(`.shoot-type`).forEach(e=>{e.addEventListener(`click`,()=>{c.type=e.getAttribute(`data-id`),t.querySelectorAll(`.shoot-type`).forEach(t=>{let n=t===e;t.classList.toggle(`selected`,n),t.setAttribute(`aria-pressed`,String(n))}),d()})}),[0,1,2].forEach(e=>{document.getElementById(`st-date-`+e).addEventListener(`input`,t=>{c.dates[e]=t.target.value,d()})})):[`name`,`email`,`phone`,`discountCode`,`note`].forEach(e=>{document.getElementById(`st-`+e).addEventListener(`input`,t=>{c[e]=t.target.value,d()})});let o=document.getElementById(`st-back`);o&&o.addEventListener(`click`,()=>{s--,l=``,p()});let m=document.getElementById(`st-next`);d(),m.addEventListener(`click`,async()=>{if(u()){if(s===1){s=2,l=``,p(),document.getElementById(`st-name`)?.focus();return}m.textContent=`Verzenden...`,m.disabled=!0;try{let e=await fetch(`/wp-json/sg/v1/appointment`,{method:`POST`,headers:{"Content-Type":`application/json`},body:JSON.stringify({...c,typeLabel:r.find(e=>e.id===c.type)?.label??``})});l=e.ok?``:`Er ging iets mis bij het versturen. Probeer het later opnieuw of mail ons direct.`,e.ok&&(s=3)}catch{l=`Geen verbinding. Controleer je internet en probeer het opnieuw.`}p()}})},m=async()=>{try{let e=await fetch(`/wp-json/sg/v1/shoot-types`);if(!e.ok)return;let t=await e.json();Array.isArray(t)&&t.length&&(r=t,s===1&&p())}catch{}},h=()=>{e&&(n=document.activeElement,s=1,c=o(),l=``,p(),e.style.display=`flex`,document.documentElement.classList.add(`modal-open`),e.querySelector(`.shoot-type, input, button`)?.focus(),m())},g=()=>{e&&(e.style.display=`none`,document.documentElement.classList.remove(`modal-open`),n?.focus?.())};document.addEventListener(`openBookingModal`,h),document.addEventListener(`closeBookingModal`,g),document.addEventListener(`keydown`,t=>{t.key===`Escape`&&e&&e.style.display!==`none`&&g()}),e&&(e.style.display=`none`,e.setAttribute(`role`,`dialog`),e.setAttribute(`aria-modal`,`true`),e.setAttribute(`aria-labelledby`,`booking-title`),e.addEventListener(`click`,g))}});