<!doctype html>
<html @php(language_attributes())>
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Theme fonts are self-hosted (resources/css/fonts.css) — no Google requests. --}}
    @php(do_action('get_header'))
    @php(wp_head())

    @vite(['resources/css/app.css', 'resources/js/app.js'])
  </head>

  <body @php(body_class())>
    @php(wp_body_open())

    <div id="app">
      <a class="sr-only focus:not-sr-only" href="#main">
        {{ __('Skip to content', 'sage') }}
      </a>

      {{-- Site-wide, configured under Weergave → Navigatiebalk (app/site-chrome.php) --}}
      @include('blocks.navigation', ['attributes' => (object) \App\sg_nav_settings()])

      <main id="main" class="main">
        @yield('content')
      </main>

      @hasSection('sidebar')
        <aside class="sidebar">
          @yield('sidebar')
        </aside>
      @endif

      {{-- Site-wide, configured under Weergave → Footer (app/site-chrome.php) --}}
      @include('blocks.footer', ['attributes' => (object) \App\sg_footer_settings()])
    </div>

    @include('sections.contact-widget')

    @php(do_action('get_footer'))
    @php(wp_footer())
  </body>
</html>
