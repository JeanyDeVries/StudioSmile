<?php
/**
 * Creates the shoot pages (sg/package-detail block) and the "Mijn studio" page.
 * Existing pages are left alone, except that block settings an older version of
 * this script saved without backslashes ("u003cp" instead of "\u003cp") are repaired.
 * Run with: php wp-cli.phar eval-file scripts/create-package-pages.php
 */

$pages = [
  [
    'title'  => 'Newborn shoot',
    'slug'   => 'newborn-shoot',
    'attrs'  => [
      'packageName'     => 'Newborn shoot',
      'subtitle'        => '0 – 2 weken oud',
      'price'           => '€ 295',
      'eyebrow'         => 'Fotoshoot pakket',
      'backgroundColor' => '#F2E9DE',
      'textColor'       => '#000000',
      'ctaText'         => 'Plan de newborn shoot',
      'description'     => '<p class="body-lg" style="margin-top:0">De eerste weken zijn zo bijzonder — en zo snel voorbij. Een newborn shoot legt die prille, kwetsbare fase vast op een manier die je later steeds opnieuw wilt bewaren.</p><p class="body">We komen bij jullie thuis, zodat je baby in een vertrouwde omgeving is. Geen strakke studio-sfeer, maar warme beelden met jullie persoonlijke touch: het wiegje, de kleine details, de eerste knuffels.</p><p class="body">We plannen de shoot in de eerste twee weken, wanneer baby het meest lekker slaapt en de mooiste poses mogelijk zijn. Alles gaat rustig, op het tempo van jullie kindje.</p>',
      'includes'        => '<ul><li>Shoot bij jullie thuis of in studio</li><li>1,5 uur de tijd — we nemen het rustig aan</li><li>15+ professioneel bewerkte foto\'s</li><li>Online privégalerij met downloadrecht (2 weken)</li><li>Gratis herplanning bij ziekte</li></ul>',
    ],
  ],
  [
    'title'  => 'Baby & sitter shoot',
    'slug'   => 'baby-sitter',
    'attrs'  => [
      'packageName'     => 'Baby & sitter shoot',
      'subtitle'        => '3 – 12 maanden oud',
      'price'           => '€ 245',
      'eyebrow'         => 'Fotoshoot pakket',
      'backgroundColor' => '#F2E9DE',
      'textColor'       => '#000000',
      'ctaText'         => 'Plan de baby shoot',
      'description'     => '<p class="body-lg" style="margin-top:0">Van die eerste grappige uitdrukkingen tot het trots rechtop zitten — de babytijd zit vol met kleine mijlpalen die je wilt bewaren.</p><p class="body">Deze shoot is perfect voor baby\'s van 3 maanden (lachen!) tot zo\'n 12 maanden (zittend, kruipen, misschien al staand). We fotograferen op een eenvoudige achtergrond zodat jouw kindje helemaal centraal staat.</p><p class="body">Kleding en accessoires mogen mee, maar hoeven niet. Wij zorgen voor een warme, speelse sfeer zodat die echte glimlach vanzelf komt.</p>',
      'includes'        => '<ul><li>Shoot in onze lichte studio</li><li>1 uur de tijd</li><li>12+ professioneel bewerkte foto\'s</li><li>Online privégalerij met downloadrecht (2 weken)</li><li>Kleine rekwisieten beschikbaar</li></ul>',
    ],
  ],
  [
    'title'  => 'Gezinsshoot',
    'slug'   => 'gezinsshoot',
    'attrs'  => [
      'packageName'     => 'Gezinsshoot',
      'subtitle'        => 'Alle leeftijden welkom',
      'price'           => '€ 275',
      'eyebrow'         => 'Fotoshoot pakket',
      'backgroundColor' => '#F2E9DE',
      'textColor'       => '#000000',
      'ctaText'         => 'Plan de gezinsshoot',
      'description'     => '<p class="body-lg" style="margin-top:0">Een gezinsfoto hoeft geen stijve pose te zijn. Wij zoeken naar de echte momenten — hoe jullie samen lachen, stoeien, of gewoon naast elkaar zitten.</p><p class="body">Of jullie nu buiten willen in het groen of juist thuis tussen de vertrouwde chaos — wij komen naar jullie toe. We werken met de kinderen, niet tegen ze, en dat merk je in het eindresultaat.</p><p class="body">Dit pakket is ideaal voor gezinnen van elke samenstelling en leeftijd. Van pasgeborene tot tiener: iedereen is welkom in beeld.</p>',
      'includes'        => '<ul><li>Shoot buiten of bij jullie thuis</li><li>1,5 uur de tijd</li><li>15+ professioneel bewerkte foto\'s</li><li>Online privégalerij met downloadrecht (2 weken)</li><li>Reiskosten binnen 15 km inbegrepen</li></ul>',
    ],
  ],
  [
    'title'  => 'Mini shoot',
    'slug'   => 'mini-shoot',
    'attrs'  => [
      'packageName'     => 'Mini shoot',
      'subtitle'        => 'Snel & intiem',
      'price'           => '€ 149',
      'eyebrow'         => 'Fotoshoot pakket',
      'backgroundColor' => '#F2E9DE',
      'textColor'       => '#000000',
      'ctaText'         => 'Plan de mini shoot',
      'description'     => '<p class="body-lg" style="margin-top:0">Soms wil je gewoon een paar mooie foto\'s — zonder grote productie. De mini shoot is compact, persoonlijk en betaalbaar.</p><p class="body">Perfect als verjaardagscadeau, voor een snel portret van je kleine voor het album, of gewoon omdat je even een leuke herinnering wilt vastleggen. In 30 minuten maken we samen de mooiste beelden.</p><p class="body">De mini shoot vindt altijd plaats in onze studio, zodat de tijd optimaal benut wordt. Simpel, snel en met een verrassend mooi resultaat.</p>',
      'includes'        => '<ul><li>Shoot in onze studio</li><li>30 minuten</li><li>6 professioneel bewerkte foto\'s</li><li>Online privégalerij met downloadrecht (2 weken)</li></ul>',
    ],
  ],
  [
    'title'  => 'Zwangerschap',
    'slug'   => 'zwangerschap',
    'status' => 'draft',
    'attrs'  => [
      'packageName'   => 'Zwangerschap',
      'subtitle'      => 'Het mooist tussen 30 en 34 weken',
      'price'         => '',
      'ctaText'       => 'Plan de zwangerschapsshoot',
      'description'   => '<p>Je buik groeit, je kindje beweegt en straks is alles anders. Met een zwangerschapsshoot leg ik deze bijzondere tijd voor je vast.</p><p>Het mooiste moment is meestal tussen de 30 en 34 weken. Je buik is dan mooi rond en duidelijk zichtbaar, terwijl je je vaak nog fit genoeg voelt om staand of lekker zittend op de foto te gaan.</p><p>We kunnen de natuur in, of kiezen voor een rustige shoot in mijn zolderstudio.</p>',
      'asideFeatures' => ['Buiten of in de studio', 'Rustig tempo', 'Ongedwongen sfeer', 'Aangepast aan jouw wensen'],
    ],
  ],
  [
    'title'  => 'Cakesmash',
    'slug'   => 'cakesmash',
    'status' => 'draft',
    'attrs'  => [
      'packageName'   => 'Cakesmash',
      'subtitle'      => '1 of 2 jaar',
      'price'         => '€ 250',
      'ctaText'       => 'Plan de cakesmash',
      'description'   => '<p>Een eerste of tweede verjaardag vier je met taart. Heel veel taart!</p><p>We beginnen met een paar rustige portretjes zonder taart. Daarna mag er lekker gekliederd en geproefd worden. Als afsluiter gaat je kindje splashen in bad: weer schoon, en ook dat levert fantastische foto\'s op.</p><p>De shoot is in mijn zolderstudio. Voor € 50 extra kom ik naar jullie toe.</p>',
      'includes'      => '<ul><li>Studio (of thuis voor + € 50)</li><li>1 uur</li><li>Met taart (van mycakesart)</li><li>Met splash</li><li>8 bewerkte foto\'s</li><li>Keuze uit online galerij</li><li>Extra foto\'s bij te bestellen</li></ul>',
      'asideFeatures' => ['Inclusief taart', 'Splash als afsluiter', 'Alles op het tempo van je kindje', 'Echte momenten'],
    ],
  ],
  [
    'title'  => 'Portretten',
    'slug'   => 'portretten',
    'status' => 'draft',
    'attrs'  => [
      'packageName'   => 'Portretten',
      'subtitle'      => 'Alle leeftijden',
      'price'         => '€ 120',
      'ctaText'       => 'Plan de portretshoot',
      'description'   => '<p>Een tijdloos portret van je kind, precies zoals het nu is: die blik, die lach, dat ene gekke snoetje.</p><p>Ik neem rustig de tijd. Er hoeft niets geposeerd of geforceerd te worden, want de mooiste foto\'s ontstaan als je kind lekker zichzelf is.</p><p>De shoot is in mijn zolderstudio. Voor € 50 extra kom ik met mijn mobiele studio naar jullie toe.</p>',
      'includes'      => '<ul><li>Studio (of thuis voor + € 50)</li><li>45 minuten</li><li>5 bewerkte foto\'s</li><li>Keuze uit online galerij</li><li>Extra foto\'s bij te bestellen</li></ul>',
      'asideFeatures' => ['Licht en tijdloos', 'Rustig tempo', 'Ongedwongen sfeer', 'Zelf kiezen in online galerij'],
    ],
  ],
  [
    'title'  => 'Mijn studio',
    'slug'   => 'mijn-studio',
    'status' => 'draft',
    'blocks' => [
      'sg/hero-carousel'  => [
        'heading'     => 'Mijn studio',
        'overlay'     => 30,
        'button1Text' => '',
        'button2Text' => '',
      ],
      'sg/intro'          => [
        'anchorId'      => 'studio',
        'title'         => 'Een kijkje achter de schermen',
        'subtitle'      => 'Welkom in mijn zolderstudio',
        'body'          => '<p>In mijn knusse zolderstudio maak ik de meeste newborn-, sitter-, cakesmash- en portretfoto\'s. Met een witte opstelling, kubussen en zachte, neutrale tinten, zodat alle aandacht naar je kindje gaat.</p><p>Liever in je eigen, vertrouwde omgeving? Dan neem ik mijn mobiele studio mee naar jullie woonkamer.</p>',
        'imageShape'    => 'soft',
        'buttonText'    => 'Plan je shoot',
        'buttonAction'  => 'booking',
      ],
      'sg/portfolio-full' => [
        'eyebrow' => 'Mijn studio',
        'heading' => 'Client closet',
        'intro'   => 'Je hoeft niets nieuws te kopen voor je shoot. Kies iets moois uit mijn kledingkast. Klik op een foto om hem groot te bekijken.',
        'shoots'  => [
          ['name' => 'Zwangerschap', 'images' => []],
          ['name' => 'Newborn', 'images' => []],
          ['name' => 'Baby & kind', 'images' => []],
        ],
      ],
    ],
  ],
];

/**
 * wp_insert_post() and wp_update_post() strip one level of backslashes, so
 * serialized blocks must go through wp_slash() first.
 */
foreach ($pages as $page) {
  $existing = get_page_by_path($page['slug']);
  if ($existing) {
    $repaired = preg_replace('/(?<!\\\\)u(003c|003e|0026|0022|002d)/', '\\\\u$1', $existing->post_content);
    if ($repaired !== $existing->post_content) {
      wp_update_post(wp_slash(['ID' => $existing->ID, 'post_content' => $repaired]));
      WP_CLI::success("Repaired '{$page['title']}' (ID {$existing->ID}).");
    } else {
      WP_CLI::log("Page '{$page['title']}' already exists (ID {$existing->ID}), skipping.");
    }
    continue;
  }

  $content = '';
  foreach ($page['blocks'] ?? ['sg/package-detail' => $page['attrs']] as $name => $attrs) {
    $content .= serialize_block([
      'blockName'    => $name,
      'attrs'        => $attrs,
      'innerBlocks'  => [],
      'innerHTML'    => '',
      'innerContent' => [],
    ]) . "\n\n";
  }

  $post_id = wp_insert_post(wp_slash([
    'post_title'   => $page['title'],
    'post_name'    => $page['slug'],
    'post_status'  => $page['status'] ?? 'publish',
    'post_type'    => 'page',
    'post_content' => trim($content),
  ]), true);

  if (is_wp_error($post_id)) {
    WP_CLI::error("Failed to create '{$page['title']}': " . $post_id->get_error_message());
  } else {
    WP_CLI::success("Created '{$page['title']}' — ID {$post_id} — /{$page['slug']}");
  }
}

WP_CLI::success('All package pages processed.');
