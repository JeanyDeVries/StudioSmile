@extends('layouts.app')

@php
  // A photo from the portfolio page ("zichtbaar op Alles" ones), so this page
  // automatically uses the studio's own work. Picked at random per visit.
  $nfImage = 0;
  $portfolioPage = get_posts([
    'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 1,
    's' => 'sg/portfolio-full',
  ]);
  if ($portfolioPage) {
    $candidates = [];
    foreach (parse_blocks($portfolioPage[0]->post_content) as $block) {
      if (($block['blockName'] ?? '') !== 'sg/portfolio-full') continue;
      foreach (($block['attrs']['shoots'] ?? []) as $shoot) {
        foreach (($shoot['images'] ?? []) as $img) {
          if (!empty($img['id']) && ($img['showOnAll'] ?? true)) $candidates[] = (int) $img['id'];
        }
      }
    }
    if ($candidates) $nfImage = $candidates[array_rand($candidates)];
  }
@endphp

@section('content')
  <section class="nf">
    <div class="shell nf-grid">
      <div class="nf-copy">
        <div class="eyebrow">Foutje · 404</div>
        <h1 class="h-1 nf-title">Deze pagina is <span class="script">zoekgeraakt</span></h1>
        <p class="body-lg nf-text">
          Net als die ene sok na de was. De pagina die je zoekt bestaat niet (meer), of het adres is net
          iets anders. Geen zorgen, hier vind je de weg terug.
        </p>
        <div class="nf-actions">
          <a href="{{ home_url('/') }}" class="btn">Naar de homepage</a>
          <a href="{{ home_url('/portfolio/') }}" class="btn btn-ghost">Bekijk het portfolio</a>
        </div>
        <p class="nf-more">
          Of kijk bij
          <a href="{{ home_url('/#tarieven') }}">de tarieven</a>,
          <a href="{{ home_url('/blog-overview/') }}">het blog</a>
          of <button type="button" class="nf-link-btn" onclick="var f=document.getElementById('sg-contact-fab'); if (f) f.click();">stuur ons een berichtje</button>.
        </p>
      </div>

      @if($nfImage)
        <figure class="nf-media">
          {!! wp_get_attachment_image($nfImage, 'large', false, ['class' => 'nf-img', 'loading' => 'eager']) !!}
        </figure>
      @endif
    </div>
  </section>
@endsection
