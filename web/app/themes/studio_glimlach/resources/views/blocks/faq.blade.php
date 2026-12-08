@php
  $bg = $attributes->backgroundColor ?? '#F2E9DE';
  $fg = $attributes->textColor       ?? '#000000';
  $faqs = $attributes->faqs ?? [
    ['q' => 'Hoe lang duurt een fotoshoot?', 'a' => 'Meestal tussen de 60 en 90 minuten. We nemen de tijd, zodat niemand zich gehaast voelt.'],
    ['q' => 'Wat moeten we aantrekken?', 'a' => 'Rustige, effen kleuren werken het best, bijvoorbeeld beige, zand of zachtgroen. Liever geen grote prints of logo’s.']
  ];
@endphp
<section class="section {{ $attributes->className ?? '' }}" style="background-color: {{ $bg }}; color: {{ $fg }};">
  <div class="shell">
  <div class="section-head reveal">
    <h2 class="section-title h-1" style="{{ \App\sg_typography_style($attributes) }}">{!! $attributes->heading ?? 'Veelgestelde <span class="italic">vragen</span>' !!}</h2>
    <div class="eyebrow">{{ $attributes->eyebrow ?? 'Goed om te weten' }}</div>
  </div>
  <div class="faq reveal">
    @foreach($faqs as $index => $faq)
      <div class="faq-item">
        <button class="faq-q" style="color: {{ $fg }};" onclick="this.parentElement.classList.toggle('open')">
          <span>{{ $faq['q'] }}</span>
          <span class="faq-q-plus"></span>
        </button>
        <div class="faq-a"><div class="faq-a-inner">{!! $faq['a'] !!}</div></div>
      </div>
    @endforeach
  </div>
  </div>
</section>

