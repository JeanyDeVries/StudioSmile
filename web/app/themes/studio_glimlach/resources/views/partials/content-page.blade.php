@php
  // Pages built from the theme's own blocks render edge to edge. Plain text
  // pages (privacy statement, terms, ...) get a calm, readable text layout.
  $isTextPage = !str_contains((string) get_post_field('post_content', get_the_ID()), '<!-- wp:sg/');
@endphp

@if($isTextPage)
  <article class="text-page">
    <header class="text-page-head">
      <div class="eyebrow">{{ get_bloginfo('name') }}</div>
      <h1 class="h-1">{{ \App\sg_plain(get_the_title()) }}</h1>
      <p class="text-page-updated">Laatst bijgewerkt: {{ get_the_modified_date('j F Y') }}</p>
    </header>
    <div class="text-page-body">
      @php(the_content())
    </div>
  </article>
@else
  @php(the_content())
@endif

@if ($pagination())
  <nav class="page-nav" aria-label="Page">
    {!! $pagination !!}
  </nav>
@endif
