@php
  $bg = $attributes->backgroundColor ?? '#F2E9DE';
  $fg = $attributes->textColor       ?? '#000000';
@endphp
<section id="over" class="section {{ $attributes->className ?? '' }}" style="background-color: {{ $bg }}; color: {{ $fg }};">
  <div class="shell">
  <div class="section-head reveal">
    <h2 class="section-title h-1" style="{{ \App\sg_typography_style($attributes) }}">{!! $attributes->heading ?? 'Merel <span class="script" style="color: var(--terracotta); font-size: 0.8em;">&amp;</span> Jaimy' !!}</h2>
    <div class="eyebrow">{{ $attributes->eyebrow ?? 'Het verhaal' }}</div>
  </div>

  <div class="about reveal">
    <div class="about-media">
      @if(!empty($attributes->imageId))
        {!! wp_get_attachment_image($attributes->imageId, 'large', false, ['style' => 'width:100%; height:100%; object-fit:cover;']) !!}
      @elseif(\App\sg_show_image_placeholders())
        <div class="ph" style="background:var(--cream); width:100%; height:100%;"></div>
      @endif
    </div>
    
    <div class="about-copy">
      {!! $attributes->content ?? '
        <p class="body-lg" style="margin-top: 0">
          We zijn vriendinnen, en inmiddels ook schoonzussen. Fotograferen is wat ons samen het meest blij maakt.
        </p>
        <p class="body">
          Het liefst fotograferen we jonge gezinnen. De eerste weken, als alles nog nieuw is. De peuterjaren, als niemand stil kan zitten. Broertjes en zusjes die naar elkaar kijken als ze denken dat niemand het ziet.
        </p>
        <p class="body">
          Kinderen worden zó snel groot. Daarom leggen we het nu vast, zodat je later kunt terugkijken naar die kleine handjes, gekke snoetjes en die echte lach.
        </p>
      ' !!}
      <div class="about-signature">
        <span class="script" style="{{ \App\sg_typography_style($attributes, 'signature') }}">{{ $attributes->signature ?? 'Merel & Jaimy' }}</span>
      </div>
    </div>
  </div>
  </div>
</section>

