<?php
/**
 * Proefpagina's voor de infographics, zonder WordPress.
 *
 * Neemt de HTML van een bestaande, openbare pagina van een site als omhulsel
 * (header, navigatie, footer en de opmaak van die site) en zet daar de
 * uitvoer van includes/infographic-weergave.php in, met proefinhoud. Zo is
 * de weergave per merk te beoordelen in een browser zonder iets op een site
 * te zetten en zonder lokale WordPress. De proefinhoud wordt nergens
 * gepubliceerd.
 *
 * Gebruik:
 *   php bouw/infographic-proef.php <omhulsel.html> <uitmap> <locale> <merknaam> <home-url> [dga|nl|en|pt]
 *
 * Schrijft archief-0, -1, -2, -3 en -6, pagina, pagina-verlopen, pagina-kaal en artikel (.html).
 * Met "dga" als laatste argument: de inhoud van het goedgekeurde DGA-voorbeeld.
 *
 * Dit is geen test in WordPress: adressen, het berichttype, de editor en de
 * caches zijn hiermee niet getest.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
if ( $argc < 6 ) {
    fwrite( STDERR, "Gebruik: php bouw/infographic-proef.php <omhulsel.html> <uitmap> <locale> <merknaam> <home-url> [dga]\n" );
    exit( 1 );
}
list( , $omhulsel, $uit, $test_locale, $merk, $home ) = $argv;
$dga = isset( $argv[6] ) && 'dga' === $argv[6];

require dirname( __DIR__ ) . '/tests/hulp/infographic-stubs.php';
$root = dirname( __DIR__ );
require $root . '/includes/teksten.php';
require $root . '/includes/infographic.php';
require $root . '/includes/infographic-weergave.php';
require $root . '/includes/infographic-download.php';

$GLOBALS['ig_test']['locale'] = $test_locale;
$GLOBALS['ig_test']['naam']   = $merk;
$GLOBALS['ig_test']['home']   = rtrim( $home, '/' );
$taal                         = sfp_page_config_infographic_sitetaal();
// Een zevende argument nl, en of pt: de proef in de tweede taal van de site (SFP en SLB).
$tweede = isset( $argv[6] ) && in_array( $argv[6], array( 'nl', 'en', 'pt' ), true ) && $argv[6] !== $taal ? $argv[6] : '';
if ( '' !== $tweede ) {
    $taal = $tweede;
}

/* Een neutraal proefbeeld: een omlijnd vlak met het woord Proefbeeld. Geen merkbeeld. */

/**
 * Maakt een proefafbeelding met de aangegeven afmetingen.
 *
 * @param int    $b     Breedte in pixels.
 * @param int    $h     Hoogte in pixels.
 * @param string $label Label voor de proef.
 */
function proef_beeld( $b, $h, $label ) {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $b . ' ' . $h . '"><rect x="4" y="4" width="' . ( $b - 8 ) . '" height="' . ( $h - 8 ) . '" rx="24" fill="none" stroke="#000" stroke-opacity=".28" stroke-width="6" stroke-dasharray="28 22"/>'
        . '<text x="50%" y="' . min( $h / 2, 520 ) . '" text-anchor="middle" font-family="sans-serif" font-size="' . round( $b / 14 ) . '" fill="#000" fill-opacity=".45">' . $label . '</text></svg>';
    // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Sluit de lokale SVG als data-URL in de proefpagina in.
    return 'data:image/svg+xml;base64,' . base64_encode( $svg );
}

$proef = array(
    'nl' => array(
        'kernzin' => 'Proefinhoud: zo ziet het archief eruit met de huisstijl van dit merk.',
        'h1'      => 'Hoe ziet een infographic van dit merk eruit?',
        'intro'   => 'Proefinhoud voor de vergelijking met het ontwerp. Deze tekst wordt nergens gepubliceerd.',
        'onder'   => 'Proefonderschrift: één kort inzicht onder het beeld.',
        'vraag'   => 'Waar lees je hier meer over?',
        'spreker' => array( 'Je collega', 'Jij' ),
        'kop'     => array( '1 Eerste stap', '2 Tweede stap', 'Kortom' ),
        'alinea'  => 'Een korte uitleg bij deze stap, in gewone tekst.',
        'zin'     => '‘Een voorbeeldzin die je zelf kunt gebruiken.’',
        'items'   => array(
            array( 'Een korte proeftitel', '‘Een korte uitspraak.’', 'Een situatie in één zin. Wat doe je dan?', 'Bekijk het voorbeeld', 33 ),
            array( 'Een veel langere proeftitel die over meer dan één regel loopt', '‘Zo zeg je het.’', 'Een langere toelichting, zodat de kaarten in één rij een verschillende teksthoogte hebben en de pijllinks toch op één lijn staan.', 'Bekijk de drie stappen', 42 ),
            array( 'Derde proefkaart', '‘Het ging wel goed.’', 'Kort.', 'Bekijk drie vervolgvragen', 30 ),
            array( 'Een functionerings|gesprek voeren', '', 'Een kaart zonder tekstballon, met een lang woord in de titel dat op een logische plek afbreekt.', 'Bekijk de afspraak', '' ),
            array( 'Vijfde proefkaart met tekst', '‘We draaien in kringetjes.’', 'Jullie herhalen dezelfde argumenten. Hoe doorbreek je dat patroon?', 'Bekijk hoe je verder komt', 29 ),
            array( 'Zesde proefkaart', '‘Ik wil meer uitdaging.’', 'Een medewerker wil zich ontwikkelen. Hoe maak je van die wens een concrete afspraak?', 'Bekijk de ontwikkelafspraak', 33 ),
        ),
    ),
    'en' => array(
        'kernzin' => 'Sample content: this is how the archive looks in this brand’s house style.',
        'h1'      => 'What does an infographic from this brand look like?',
        'intro'   => 'Sample content for comparison with the design. This text is not published anywhere.',
        'onder'   => 'Sample caption: one short insight below the image.',
        'vraag'   => 'Where can you read more about this?',
        'spreker' => array( 'Your colleague', 'You' ),
        'kop'     => array( '1 First step', '2 Second step', 'In short' ),
        'alinea'  => 'A short explanation of this step, in plain text.',
        'zin'     => '‘A sample sentence you can use yourself.’',
        'items'   => array(
            array( 'A short sample title', '‘A short remark.’', 'A situation in one sentence. What do you do?', 'See the example', 33 ),
            array( 'A much longer sample title that runs over more than one line', '‘This is how you say it.’', 'A longer explanation, so the cards in one row have different text heights while the arrow links still line up.', 'See the three steps', 42 ),
            array( 'Third sample card', '‘It went fine.’', 'Short.', 'See three follow-up questions', 30 ),
            array( 'Running a performance|review', '', 'A card without a speech bubble, with a long word in the title that breaks at a logical place.', 'See the agreement', '' ),
            array( 'Fifth sample card with text', '‘We are going round in circles.’', 'You both repeat the same arguments. How do you break that pattern?', 'See how to move on', 29 ),
            array( 'Sixth sample card', '‘I want more of a challenge.’', 'A team member wants to grow. How do you turn that wish into a concrete agreement?', 'See the development plan', 33 ),
        ),
    ),
    'pt' => array(
        'kernzin' => 'Conteúdo de teste: assim fica o arquivo com a identidade visual desta marca.',
        'h1'      => 'Como é um infográfico desta marca?',
        'intro'   => 'Conteúdo de teste para comparar com o design. Este texto não é publicado em nenhum lugar.',
        'onder'   => 'Legenda de teste: uma ideia curta abaixo da imagem.',
        'vraag'   => 'Onde você lê mais sobre isso?',
        'spreker' => array( 'Seu colega', 'Você' ),
        'kop'     => array( '1 Primeiro passo', '2 Segundo passo', 'Em resumo' ),
        'alinea'  => 'Uma explicação curta deste passo, em texto simples.',
        'zin'     => '‘Uma frase de exemplo que você pode usar.’',
        'items'   => array(
            array( 'Um título curto de teste', '‘Uma fala curta.’', 'Uma situação em uma frase. O que você faz?', 'Veja o exemplo', 33 ),
            array( 'Um título de teste bem mais longo que ocupa mais de uma linha', '‘É assim que você diz.’', 'Uma explicação mais longa, para que os cartões da mesma linha tenham alturas de texto diferentes e os links fiquem alinhados.', 'Veja os três passos', 42 ),
            array( 'Terceiro cartão de teste', '‘Foi tudo bem.’', 'Curto.', 'Veja três perguntas', 30 ),
            array( 'Conduzir uma avaliação de desempenho', '', 'Um cartão sem balão de fala, com um título longo.', 'Veja o combinado', '' ),
            array( 'Quinto cartão de teste com texto', '‘Estamos andando em círculos.’', 'Vocês repetem os mesmos argumentos. Como quebrar esse padrão?', 'Veja como avançar', 29 ),
            array( 'Sexto cartão de teste', '‘Quero mais desafio.’', 'Alguém da equipe quer crescer. Como transformar esse desejo em um combinado concreto?', 'Veja o plano', 33 ),
        ),
    ),
);
$p     = $proef[ $taal ];

/* Media: de openbare DGA-beelden voor het DGA-voorbeeld, anders neutrale proefbeelden. */
$GLOBALS['ig_test']['media'] = array(
    1 => array(
        'soort' => 'image',
        'url'   => $dga ? 'https://degespreksacademie.nl/wp-content/uploads/2026/12/dga-lsd-werkgesprek-v39-768x512.png' : proef_beeld( 768, 512, 'Proefbeeld' ),
        'b'     => 768,
        'h'     => 512,
        'alt'   => '',
    ),
    2 => array(
        'soort' => 'image',
        'url'   => $dga ? 'https://degespreksacademie.nl/wp-content/uploads/2026/12/dga-lsd-techniek-infographic-v39.png' : proef_beeld( 1680, 6860, 'Proefbeeld 1680 × 6860' ),
        'b'     => 1680,
        'h'     => 6860,
        'alt'   => $dga ? 'Een collega loopt vast door wisselende prioriteiten. Zijn gesprekspartner luistert, vat samen en vraagt wat er de laatste keer tussendoor kwam.' : 'Proefbeeld',
    ),
);
ig_test_post(
    array(
        'ID'         => 900,
        'post_type'  => 'post',
        'post_name'  => $dga ? 'lsd-techniek-luisteren-samenvatten-doorvragen' : 'proefartikel',
        'post_title' => 'Proefartikel',
    )
);

$citaat = function ( $spreker, $zin ) {
    return '<blockquote class="wp-block-quote"><p>' . $zin . '</p><cite>' . $spreker . '</cite></blockquote>';
};
if ( $dga ) {
    $GLOBALS['ig_test']['teksten'] = array( 'ig_kernzin' => 'Gesprekstechnieken in beeld, met zinnen die je zelf kunt gebruiken.' );
    $tekst                         = '<h2 class="wp-block-heading">1 Luisteren</h2><p>Laat de ander uitspreken en toon met je houding en reacties dat je luistert.</p>' . $citaat( 'Je collega', '‘Ik loop vast met dit project. Steeds moet er iets anders eerst. Zo blijft mijn werk liggen.’' )
        . '<h2 class="wp-block-heading">2 Samenvatten</h2><p>Geef de kern in eigen woorden terug en check of je de ander goed hebt begrepen.</p>' . $citaat( 'Jij', '‘Begrijp ik goed dat je niet verder komt doordat de prioriteiten steeds veranderen?’' )
        . '<h2 class="wp-block-heading">3 Doorvragen</h2><p>Stel vragen om te verdiepen, te verbreden of te verduidelijken.</p>' . $citaat( 'Jij', '‘Wat kwam er de laatste keer tussendoor?’' )
        . '<h2 class="wp-block-heading">Kortom</h2><p><strong>Luister om te begrijpen, vat samen om te checken en vraag door om dichter bij de kern te komen.</strong></p>';
    $items                         = array(
        array( 'De LSD-techniek toepassen in gesprekken', '‘Ik loop vast met dit project.’', 'Je collega loopt vast. Hoe ontdek je wat er speelt voordat je advies geeft?', 'Bekijk het gesprek in drie stappen', 33 ),
        array( 'De adviesreflex herkennen', '‘Ik zou haar gewoon bellen.’', 'Je hebt meteen een oplossing. Hoe kom je erachter of je collega op advies zit te wachten?', 'Bekijk twee reacties', 42 ),
        array( 'Doorvragen bij een vaag antwoord', '‘Het ging wel goed.’', 'Je hoort twijfel in de stem van je collega. Hoe krijg je een concreter beeld van wat er gebeurde?', 'Bekijk drie vervolgvragen', 30 ),
        array( 'Feedback geven op de werkvloer', '‘Je onderbrak me net.’', 'Je was nog bezig met je uitleg. Hoe vertel je wat je stoorde en wat je de volgende keer wilt?', 'Bekijk de voorbeeldzinnen', 32 ),
        array( 'Een vastgelopen gesprek hervatten', '‘We draaien in kringetjes.’', 'Jullie herhalen allebei dezelfde argumenten. Hoe doorbreek je dat patroon?', 'Bekijk hoe je verder komt', 29 ),
        array( 'Een functionerings|gesprek voeren', '‘Ik wil meer uitdaging.’', 'Een medewerker wil zich ontwikkelen. Hoe maak je van die wens een concrete afspraak?', 'Bekijk de ontwikkelafspraak', 33 ),
    );
    $eerste                        = array(
        'sfp_ig_h1'            => 'Wat zeg je als je collega vastloopt?',
        'sfp_ig_intro'         => 'Luister, vat samen en vraag door. Zo ontdek je samen waar het werk vastloopt.',
        'sfp_ig_onderschrift'  => 'Vraag naar het laatste voorval om het gesprek concreet te maken.',
        'sfp_ig_artikel_vraag' => 'Wanneer helpt de LSD-techniek?',
    );
    $slug1                         = 'lsd-techniek';
} else {
    $GLOBALS['ig_test']['teksten'] = '' === $tweede ? array( 'ig_kernzin' => $p['kernzin'] ) : array();
    $tekst                         = '<h2 class="wp-block-heading">' . $p['kop'][0] . '</h2><p>' . $p['alinea'] . '</p>' . $citaat( $p['spreker'][0], $p['zin'] )
        . '<h2 class="wp-block-heading">' . $p['kop'][1] . '</h2><p>' . $p['alinea'] . '</p>' . $citaat( $p['spreker'][1], $p['zin'] )
        . '<h2 class="wp-block-heading">' . $p['kop'][2] . '</h2><p><strong>' . $p['alinea'] . '</strong></p>';
    $items                         = $p['items'];
    $eerste                        = array(
        'sfp_ig_h1'            => $p['h1'],
        'sfp_ig_intro'         => $p['intro'],
        'sfp_ig_onderschrift'  => $p['onder'],
        'sfp_ig_artikel_vraag' => $p['vraag'],
    );
    $slug1                         = 'proef-1';
}

$gegevens = array();
foreach ( $items as $i => $item ) {
    $meta = array(
        '_thumbnail_id'    => 1,
        'sfp_ig_uitspraak' => $item[1],
        'sfp_ig_pijl'      => $item[3],
        'sfp_ig_punt'      => (string) $item[4],
        'sfp_ig_beeld'     => 2,
        'sfp_ig_taal'      => $tweede,
    );
    if ( 0 === $i ) {
        $meta = array_merge( $meta, $eerste, array( 'sfp_ig_artikel' => 900 ) );
        // Proefbestanden in een tijdelijke kluis, zodat de knop Pdf en het formulier verschijnen.
        $GLOBALS['ig_test']['meta'][10] = array();
        ig_test_kluis_bestand( 10, 'klikbaar', 'proef.pdf' );
        if ( ! $dga ) {
            ig_test_kluis_bestand( 10, 'print', 'proef-a4.pdf' );
        }
        $meta['_sfp_ig_dl'] = $GLOBALS['ig_test']['meta'][10]['_sfp_ig_dl'];
        // De proefpagina toont vrijgegeven downloads; de testmodus heeft eigen controles in tests/infographic.php.
        $meta['_sfp_ig_dl_vrij'] = '1';
    }
    $test_post  = ig_test_post(
        array(
            'ID'           => 10 + $i,
            'post_name'    => 0 === $i ? $slug1 : 'proef-' . ( $i + 1 ),
            'post_title'   => $item[0],
            'post_excerpt' => $item[2],
            'post_content' => $tekst,
        ),
        $meta
    );
    $gegevens[] = sfp_page_config_infographic_gegevens( $test_post );
}
$kaal = sfp_page_config_infographic_gegevens(
    ig_test_post(
        array(
            'ID'           => 50,
            'post_name'    => 'proef-kaal',
            'post_title'   => $items[2][0],
            'post_content' => $tekst,
        ),
        array( 'sfp_ig_taal' => $tweede )
    )
);

/* ---------- Het omhulsel ---------- */
$shell = file_get_contents( $omhulsel );
if ( false === $shell || ! preg_match( '#<div id="primary".*?</main>(?:\s*<!--[^>]*-->)?\s*</div>#s', $shell, $m ) ) {
    fwrite( STDERR, "Geen #primary met <main> gevonden in het omhulsel.\n" );
    exit( 1 );
}
$variabelen = '';
if ( preg_match( '#:root\{--sfp-b-primair:[^}]*\}#', $shell, $v ) ) {
    $variabelen = $v[0];
} else {
    // Dezelfde terugval als sfp_page_config_blokken_css_variabelen() zonder merkinstelling.
    $variabelen = ':root{--sfp-b-primair:var(--sfp-rol-primair,var(--ast-global-color-2));--sfp-b-secundair:var(--sfp-rol-secundair,var(--sfp-b-primair));--sfp-b-tint2:var(--sfp-rol-tint-2,var(--ast-global-color-8));--sfp-b-tint3:var(--sfp-rol-tint-3,var(--ast-global-color-8));--sfp-b-wit:var(--sfp-rol-wit,#fff);--sfp-b-body:var(--sfp-rol-body,var(--ast-global-color-3));--sfp-b-kop:var(--ux-heading-font,var(--sfp-kopfont,inherit));--sfp-b-goed:#1E8B45;--sfp-b-fout:#A4262C}';
}
$kaart_css = sfp_page_config_css_lees( 'blokken/infographic-kaart.css' );
$css       = '<style id="sfp-infographic">' . $variabelen . $kaart_css . sfp_page_config_css_lees( 'infographic.css' ) . '</style>';
$js        = '<script id="sfp-infographic-js">' . file_get_contents( $root . '/assets/infographic.js' ) . '</script>';

/**
 * Bouwt een lokale voorbeeldpagina met de opgegeven inhoud.
 *
 * @param string $shell      Basissjabloon van de proef.
 * @param string $primary    Primaire inhoud van de proef.
 * @param string $inhoud     Te verwerken inhoud.
 * @param string $css        Stijlregels voor de proef.
 * @param string $js         Script voor de proef.
 * @param string $bodyklasse Klassen op het body-element.
 */
function proef_pagina( $shell, $primary, $inhoud, $css, $js, $bodyklasse ) {
    $html = str_replace( $primary, '<div id="primary" class="content-area primary sfp-ig-primary"><main id="main" class="site-main">' . $inhoud . '</main></div>', $shell );
    $html = str_replace( '</head>', $css . '</head>', $html );
    $html = preg_replace( '#</body>#', $js . '</body>', $html, 1 );
    // De indeling die includes/infographic.php aan Astra vraagt: volle breedte, geen zijbalk, geen doorzichtige header, geen artikelopmaak.
    $html = preg_replace_callback(
        '#<body([^>]*)class="([^"]*)"#',
        function ( $m ) use ( $bodyklasse ) {
            $klassen = preg_split( '/\s+/', $m[2] );
            $klassen = array_diff( $klassen, array( 'sfp-artikel-pagina', 'ast-separate-container', 'ast-plain-container', 'ast-two-container', 'ast-narrow-container', 'ast-right-sidebar', 'ast-left-sidebar', 'single', 'single-post', 'ast-theme-transparent-header' ) );
            return '<body' . $m[1] . 'class="' . implode( ' ', $klassen ) . ' ast-page-builder-template ast-no-sidebar ' . $bodyklasse . '"';
        },
        $html,
        1
    );
    return $html;
}

if ( ! is_dir( $uit ) ) {
    mkdir( $uit, 0777, true );
}
foreach ( array( 0, 1, 2, 3, 6 ) as $n ) {
    file_put_contents( "$uit/archief-$n.html", proef_pagina( $shell, $m[0], sfp_page_config_infographic_render_archief( array_slice( $gegevens, 0, $n ), $taal ), $css, '', 'sfp-ig-archief' ) );
}
file_put_contents( "$uit/pagina.html", proef_pagina( $shell, $m[0], sfp_page_config_infographic_render_pagina( $gegevens[0] ), $css, $js, 'sfp-ig-pagina' ) );
// De pagina zoals hij terugkomt van een verlopen downloadlink (?pdf=verlopen).
sfp_page_config_infographic_venster_nieuw( 0, true );
file_put_contents( "$uit/pagina-verlopen.html", proef_pagina( $shell, $m[0], sfp_page_config_infographic_render_pagina( $gegevens[0], 'verlopen' ), $css, $js, 'sfp-ig-pagina' ) );
sfp_page_config_infographic_venster_nieuw( 0, true );
file_put_contents( "$uit/pagina-kaal.html", proef_pagina( $shell, $m[0], sfp_page_config_infographic_render_pagina( $kaal ), $css, $js, 'sfp-ig-pagina' ) );

sfp_page_config_infographic_venster_nieuw( 0, true );
/* Het blok in een artikel: het omhulsel blijft heel; twee keer dezelfde infographic en één andere tussen de alinea's. */
$blok    = function ( $ig ) {
    return sfp_page_config_infographic_blokkaart( $ig, 'class="wp-block-sfp-infographic sfp-ig-art"' );
};
$delen   = preg_split( '#(</p>)#', $m[0], -1, PREG_SPLIT_DELIM_CAPTURE );
$artikel = '';
$teller  = 0;
foreach ( $delen as $deel ) {
    $artikel .= $deel;
    if ( '</p>' === $deel ) {
        ++$teller;
        if ( 3 === $teller ) {
            $artikel .= $blok( $gegevens[0] );
        } elseif ( 6 === $teller ) {
            $artikel .= $blok( $gegevens[1] );
        } elseif ( 9 === $teller ) {
            $artikel .= $blok( $gegevens[0] );
        }
    }
}
$html = str_replace( $m[0], $artikel, $shell );
$html = str_replace( '</head>', '<style id="sfp-blokken-infographic">' . ( false === strpos( $shell, '--sfp-b-primair:' ) ? $variabelen : '' ) . $kaart_css . '</style></head>', $html );
$html = preg_replace( '#</body>#', $js . '</body>', $html, 1 );
file_put_contents( "$uit/artikel.html", $html );
echo "Proef geschreven in $uit (taal $taal, " . ( $dga ? 'DGA-voorbeeld' : 'proefinhoud' ) . ")\n";
