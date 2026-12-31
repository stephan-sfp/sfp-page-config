<?php
/**
 * Infographics (sinds 3.89.0): het berichttype, het archief, de zelfstandige
 * pagina en het blok in een artikel. Met kleine WordPress-stubs
 * (tests/hulp/infographic-stubs.php); geen WordPress en geen browser. De
 * beelden van de weergave maakt bouw/infographic-proef.php.
 *
 * Gebruik: php tests/infographic.php
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

require __DIR__ . '/hulp/infographic-stubs.php';
$root = dirname( __DIR__ );
require $root . '/includes/teksten.php';
require $root . '/includes/infographic.php';
require $root . '/includes/infographic-weergave.php';
require $root . '/includes/infographic-download.php';

$ok   = 0;
$fout = 0;

/**
 * Toetst de voorwaarde en meldt bij een fout welke controle faalt.
 *
 * @param bool   $v   Te toetsen voorwaarde.
 * @param string $wat Omschrijving van de controle.
 */
function ig_check( $v, $wat ) {
    global $ok, $fout;
    if ( $v ) {
        ++$ok;
    } else {
        ++$fout;
        echo "FOUT: $wat\n";
    }
}

/**
 * Telt de overeenkomsten van het gezochte fragment.
 *
 * @param string $naald Gezocht fragment.
 * @param string $hooi  Te doorzoeken tekst.
 */
function ig_tel( $naald, $hooi ) {
    return substr_count( $hooi, $naald );
}

// ---------- Gegevens: het DGA-voorbeeld uit de briefing ----------
$GLOBALS['ig_test']['naam']  = 'De Gespreksacademie';
$GLOBALS['ig_test']['home']  = 'https://degespreksacademie.nl';
$GLOBALS['ig_test']['media'] = array(
    31264 => array(
        'soort' => 'image',
        'url'   => 'https://degespreksacademie.nl/wp-content/uploads/2026/12/scene.png',
        'b'     => 1536,
        'h'     => 1024,
        'alt'   => '',
    ),
    31265 => array(
        'soort' => 'image',
        'url'   => 'https://degespreksacademie.nl/wp-content/uploads/2026/12/infographic-v39.png',
        'b'     => 1680,
        'h'     => 6860,
        'alt'   => 'Een collega loopt vast door wisselende prioriteiten.',
    ),
    500   => array(
        'soort' => 'pdf',
        'url'   => 'https://degespreksacademie.nl/wp-content/uploads/2026/12/los.pdf',
        'b'     => 0,
        'h'     => 0,
    ),
);
ig_test_post(
    array(
        'ID'         => 1436,
        'post_type'  => 'post',
        'post_name'  => 'lsd-techniek-luisteren-samenvatten-doorvragen',
        'post_title' => 'LSD-techniek',
    )
);
ig_test_post(
    array(
        'ID'          => 1500,
        'post_type'   => 'post',
        'post_status' => 'draft',
        'post_name'   => 'concept',
        'post_title'  => 'Conceptartikel',
    )
);
$tekst        = '<!-- wp:heading --><h2 class="wp-block-heading">1 Luisteren</h2><!-- /wp:heading -->'
    . '<p>Laat de ander uitspreken.</p>'
    . '<blockquote class="wp-block-quote"><p>‘Ik loop vast met dit project.’</p><cite>Je collega</cite></blockquote>';
$lsd          = ig_test_post(
    array(
        'ID'           => 10,
        'post_name'    => 'lsd-techniek',
        'post_title'   => 'De LSD-techniek toepassen in gesprekken',
        'post_excerpt' => 'Je collega loopt vast. Hoe ontdek je wat er speelt voordat je advies geeft?',
        'post_content' => $tekst,
    ),
    array(
        '_thumbnail_id'        => 31264,
        'sfp_ig_uitspraak'     => '‘Ik loop vast met dit project.’',
        'sfp_ig_punt'          => '33',
        'sfp_ig_pijl'          => 'Bekijk het gesprek in drie stappen',
        'sfp_ig_h1'            => 'Wat zeg je als je collega vastloopt?',
        'sfp_ig_intro'         => 'Luister, vat samen en vraag door. Zo ontdek je samen waar het werk vastloopt.',
        'sfp_ig_beeld'         => 31265,
        'sfp_ig_onderschrift'  => 'Vraag naar het laatste voorval om het gesprek concreet te maken.',
        'sfp_ig_artikel'       => 1436,
        'sfp_ig_artikel_vraag' => 'Wanneer helpt de LSD-techniek?',
    )
);
$kluisbestand = ig_test_kluis_bestand( 10, 'klikbaar', 'lsd-techniek.pdf' );
$ig           = sfp_page_config_infographic_gegevens( $lsd );
ig_check( 'https://degespreksacademie.nl/infographics/lsd-techniek/' === $ig['url'], 'vast adres van de pagina' );
ig_check( 'https://degespreksacademie.nl/infographics/' === $ig['archief'], 'adres van het archief in de taal van de site' );
ig_check( 'https://degespreksacademie.nl/infographics/lsd-techniek/beeld/' === $ig['beeld']['vast'], 'stabiel beeldadres per publicatie' );
ig_check( 'De Gespreksacademie • De LSD-techniek toepassen in gesprekken' === sfp_page_config_infographic_bron( $ig ), 'bronvermelding: Merknaam • Titel' );
ig_check( array() === sfp_page_config_infographic_ontbreekt( $ig ), 'een volledige publicatie mist niets' );
ig_check( array( 'klikbaar' ) === $ig['pdf'], 'alleen het beschikbare downloadbestand, zonder adres' );
ig_check( false === strpos( $ig['tekstversie'], '<!--' ), 'tekstversie zonder blokcommentaar' );

// ---------- Velden schoonmaken ----------
ig_check( '100' === sfp_page_config_infographic_veld_schoon( 'sfp_ig_punt', '250' ), 'punt hooguit 100 procent' );
ig_check( '' === sfp_page_config_infographic_veld_schoon( 'sfp_ig_punt', '' ), 'lege punt blijft leeg' );
ig_check( '' === sfp_page_config_infographic_veld_schoon( 'sfp_ig_taal', 'de' ), 'onbekende taal valt weg' );
ig_check( 'en' === sfp_page_config_infographic_veld_schoon( 'sfp_ig_taal', 'EN' ), 'taal in kleine letters' );
ig_check( 0 === sfp_page_config_infographic_veld_schoon( 'sfp_ig_beeld', '-4' ), 'geen negatief medianummer' );
ig_check( 'Kop' === sfp_page_config_infographic_veld_schoon( 'sfp_ig_h1', '<b>Kop</b> ' ), 'tekstveld zonder HTML' );

// ---------- Archief: 0, 1, 2, 3 (oneven) en 6 kaarten ----------

/**
 * Maakt een reeks testitems voor de infographic.
 *
 * @param int $n Aantal items.
 */
function ig_items( $n ) {
    $items = array();
    for ( $i = 1; $i <= $n; $i++ ) {
        $post    = ig_test_post(
            array(
                'ID'           => 100 + $i,
                'post_name'    => 'kaart-' . $i,
                'post_title'   => 'Titel ' . $i,
                'post_excerpt' => 'Toelichting ' . $i,
            ),
            array(
                '_thumbnail_id'    => 31264,
                'sfp_ig_uitspraak' => '‘Zin ' . $i . '.’',
                'sfp_ig_beeld'     => $i > 1 ? 31265 : 0,
            )
        );
        $items[] = sfp_page_config_infographic_gegevens( $post );
    }
    return $items;
}
$leeg = sfp_page_config_infographic_render_archief( array(), 'nl' );
ig_check( false !== strpos( $leeg, 'sfp-ig--leeg' ) && false !== strpos( $leeg, 'Hier verschijnen binnenkort' ), 'leeg archief: korte melding' );
ig_check( 0 === ig_tel( 'sfp-ig-kaart"', $leeg ) && 0 === ig_tel( '<details', $leeg ), 'leeg archief: geen kaarten en geen vraag over hergebruik' );
ig_check( 1 === ig_tel( '<h1', $leeg ), 'leeg archief: één H1' );

$een = sfp_page_config_infographic_render_archief( ig_items( 1 ), 'nl' );
ig_check( false !== strpos( $een, 'sfp-ig--een' ), 'één publicatie: de brede kaart' );
ig_check( 1 === ig_tel( 'class="sfp-ig-kaart"', $een ), 'één kaart' );
ig_check( 0 === ig_tel( '#delen-insluitcode', $een ), 'geen voorbeeldlink zonder volledig beeld' );
ig_check( 1 === ig_tel( 'sfp-ig-hergebruik', $een ), 'de vraag over hergebruik blijft' );

foreach ( array( 2, 3, 6 ) as $n ) {
    $html = sfp_page_config_infographic_render_archief( ig_items( $n ), 'nl' );
    ig_check( false !== strpos( $html, 'sfp-ig--meer' ), "$n publicaties: twee kolommen" );
    ig_check( ig_tel( 'class="sfp-ig-kaart"', $html ) === $n, "$n kaarten, elk precies één keer" );
    ig_check( ig_tel( '<h2 class="sfp-ig-kaart__titel"', $html ) === $n, "$n kaartkoppen als H2" );
    ig_check( 1 === ig_tel( '<h1', $html ), "$n publicaties: één H1" );
    for ( $i = 1; $i <= $n; $i++ ) {
        ig_check( 1 === ig_tel( 'id="ig-kaart-' . $i . '"', $html ), "kaart $i heeft een eigen anker" );
    }
    ig_check( 1 === ig_tel( 'https://degespreksacademie.nl/infographics/kaart-2/#delen-insluitcode', $html ), "$n publicaties: voorbeeldlink naar de eerste met een volledig beeld" );
    // Het hele vlak is één link: binnen een kaart staat geen tweede link.
    preg_match_all( '#<a class="sfp-ig-kaart".*?</a>#s', $html, $kaarten );
    $genest = false;
    foreach ( $kaarten[0] as $kaart ) {
        $genest = $genest || ig_tel( '<a ', $kaart ) > 1;
    }
    ig_check( count( $kaarten[0] ) === $n && ! $genest, "$n kaarten: één link en één tabstop per kaart" );
}
$html = sfp_page_config_infographic_render_archief( ig_items( 2 ), 'nl' );
ig_check( false === strpos( $html, 'datum' ) && false === strpos( $html, '<time' ) && false === strpos( $html, '<form' ), 'archief zonder datums, filters en formulieren' );
ig_check( false !== strpos( $html, 'loading="lazy"' ), 'kaartbeelden laden lui' );
ig_check( false === strpos( $html, 'infographic-v39.png' ), 'het archief laadt alleen de kleine kaartbeelden' );

// Een kaart zonder ballon, en een titel met een afbreekplek.
$kaal = sfp_page_config_infographic_gegevens(
    ig_test_post(
        array(
            'ID'         => 200,
            'post_name'  => 'kaal',
            'post_title' => 'Een functionerings|gesprek voeren',
        ),
        array( '_thumbnail_id' => 31264 )
    )
);
$html = sfp_page_config_infographic_kaart( $kaal );
ig_check( false === strpos( $html, 'sfp-ig-kaart__ballon' ), 'zonder uitspraak geen ballon' );
ig_check( false !== strpos( $html, 'functionerings&shy;gesprek' ), 'afbreekplek in een lange titel' );
ig_check( false !== strpos( $html, 'Bekijk de infographic' ), 'standaardtekst voor de pijllink' );
ig_check( false === strpos( $html, '--sfp-ig-spreker' ) && false === strpos( $html, 'sfp-ig-kaart--spreker' ), 'zonder plek van de spreker de standaardplek' );
ig_check( false !== strpos( sfp_page_config_infographic_kaart( $ig ), 'class="sfp-ig-kaart sfp-ig-kaart--spreker"' ) && false !== strpos( sfp_page_config_infographic_kaart( $ig ), 'style="--sfp-ig-spreker:33"' ), 'plek van de spreker gaat als getal naar de opmaak' );
$css_ig = file_get_contents( dirname( __DIR__ ) . '/assets/infographic.css' );
ig_check( false === strpos( $css_ig, '--sfp-ig-punt' ), 'de oude punt per ballon is weg uit de opmaak' );
ig_check( 4 === substr_count( $css_ig, '.sfp-ig--meer .sfp-ig__binnen{--ig-scene:' ) && 4 === substr_count( $css_ig, '.sfp-ig--een .sfp-ig__binnen{--ig-scene:' ), 'breedte van de illustratie per weergave en schermbreedte vastgelegd' );
ig_check( false !== strpos( $css_ig, 'repeat(2,minmax(0,1fr))' ) && false !== strpos( $css_ig, '.sfp-ig--meer .sfp-ig-rek{grid-template-columns:minmax(0,1fr)}' ), 'twee kolommen op een computer, één op een telefoon' );

// ---------- De zelfstandige pagina ----------
$pagina = sfp_page_config_infographic_render_pagina( $ig );
ig_check( 1 === ig_tel( '<h1', $pagina ), 'pagina: één H1' );
ig_check( false !== strpos( $pagina, 'Wat zeg je als je collega vastloopt?</h1>' ), 'pagina: de eigen kop' );
ig_check( false !== strpos( $pagina, 'href="https://degespreksacademie.nl/infographics/#ig-lsd-techniek"' ), 'teruglink naar het archief, bij de gekozen kaart' );
ig_check( 1 === ig_tel( 'Alle infographics', $pagina ), 'één teruglink' );
ig_check( false !== strpos( $pagina, '<figcaption><sup>Vraag naar het laatste voorval om het gesprek concreet te maken.</sup></figcaption>' ), 'onderschrift volledig in sup binnen figcaption' );
ig_check( false !== strpos( $pagina, 'alt="Een collega loopt vast door wisselende prioriteiten."' ), 'alt-tekst van het volledige beeld' );
ig_check( false !== strpos( $pagina, '<details class="sfp-ig-uitklap sfp-ig-tekst" id="sfp-ig-tekst">' ), 'tekstversie aanvankelijk dicht' );
ig_check( false !== strpos( $pagina, 'href="#sfp-ig-tekst" data-sfp-ig-tekst' ), 'de bovenste link opent hetzelfde blok' );
ig_check( false !== strpos( $pagina, 'href="https://degespreksacademie.nl/blog/lsd-techniek-luisteren-samenvatten-doorvragen/"><strong>Wanneer helpt de LSD-techniek?</strong>' ), 'artikelkaart met de vraag' );
ig_check( false !== strpos( $pagina, 'href="#sfp-ig-pdf" role="button" data-sfp-ig-pdf' ), 'de knop Pdf opent het formulier, ook als gewone link' );
ig_check( false === stripos( $pagina, '.pdf' ) && false === strpos( $pagina, '.sfpdl' ) && false === strpos( $pagina, 'sfp-kluis' ) && ! preg_match( '/\\sdownload[\\s>=]/', $pagina ) && false === strpos( $pagina, '/download/' ), 'de pagina bevat geen downloadlink en geen bestandsnaam' );
ig_check( 1 === ig_tel( '<input type="email"', $pagina ) && 1 === ig_tel( '<form ', $pagina ), 'formulier met één veld: e-mailadres' );
ig_check( false !== strpos( $pagina, '>Mail mij de downloadlink<' ), 'actie: Mail mij de downloadlink' );
ig_check( false !== strpos( $pagina, '<li>Klikbare pdf</li>' ) && false === strpos( $pagina, '<li>Printversie (A4)</li>' ), 'het formulier noemt alleen de beschikbare bestanden' );
ig_check( false !== strpos( $pagina, 'We gebruiken je adres alleen om je deze mail te sturen. Je krijgt geen nieuwsbrief.' ), 'het formulier zegt waarvoor het adres wordt gebruikt' );
ig_check( false !== strpos( $pagina, 'method="post" action="https://degespreksacademie.nl/infographics/lsd-techniek/"' ), 'het formulier werkt ook zonder script (naar de eigen pagina)' );
ig_check( false === strpos( $pagina, 'type="checkbox"' ) && false === stripos( $pagina, 'nieuwsbrief</label>' ), 'geen inschrijving in het formulier' );
ig_check( false !== strpos( $pagina, 'href="#sfp-ig-delen" role="button" data-sfp-ig-delen' ), 'Delen werkt ook als gewone link naar het deelblok' );
ig_check( 3 === ig_tel( 'class="sfp-ig-deel__regel"', $pagina ), 'deelvenster: drie regels' );
ig_check( 3 === ig_tel( 'class="sfp-ig-knop sfp-ig-kopieer"', $pagina ), 'deelvenster: drie kopieerknoppen' );
ig_check( false !== strpos( $pagina, 'data-staal="link">https://degespreksacademie.nl/infographics/lsd-techniek/</p>' ), 'kopieer link: de volledige canonieke URL' );
ig_check( false !== strpos( $pagina, 'De Gespreksacademie • De LSD-techniek toepassen in gesprekken<br>https://degespreksacademie.nl/infographics/lsd-techniek/</p>' ), 'bronvermelding: platte tekst met de volledige URL' );
ig_check( false !== strpos( $pagina, 'data-html="&lt;a href=&quot;https://degespreksacademie.nl/infographics/lsd-techniek/&quot;&gt;De Gespreksacademie • De LSD-techniek toepassen in gesprekken&lt;/a&gt;"' ), 'bronvermelding: één klikbare regel' );
ig_check( false !== strpos( $pagina, 'role="status" aria-live="polite"' ), 'melding voor schermlezers' );
ig_check( 1 === ig_tel( '<dialog class="sfp-ig-venster sfp-ig-venster--groot"', $pagina ), 'pagina: één venster voor vergroten' );
ig_check( false === strpos( $pagina, 'sfp-ig-venster__wissel' ), 'pagina: het venster toont alleen het beeld' );
ig_check( false !== strpos( $pagina, 'data-beeld="https://degespreksacademie.nl/wp-content/uploads/2026/12/infographic-v39.png"' ), 'het venster opent het volledige bronbestand' );
preg_match( '#<dialog class="sfp-ig-venster.*?</dialog>#s', $pagina, $v );
ig_check( isset( $v[0] ) && false === strpos( $v[0], ' src=' ), 'het grote beeld laadt pas bij openen' );

// De insluitcode.
$code = sfp_page_config_infographic_insluitcode( $ig );
ig_check( false !== strpos( $code, 'src="https://degespreksacademie.nl/infographics/lsd-techniek/beeld/"' ), 'insluitcode: het stabiele beeldadres' );
ig_check( false === strpos( $code, 'infographic-v39.png' ), 'insluitcode: geen bestandsnaam die bij vervanging verandert' );
ig_check( false !== strpos( $code, 'max-width:100%;height:auto' ), 'insluitcode: het beeld schaalt mee' );
ig_check( false !== strpos( $code, 'alt="Een collega loopt vast door wisselende prioriteiten."' ), 'insluitcode: alt-tekst' );
ig_check( false !== strpos( $code, '<figcaption><a href="https://degespreksacademie.nl/infographics/lsd-techniek/">De Gespreksacademie • De LSD-techniek toepassen in gesprekken</a></figcaption>' ), 'insluitcode: zichtbare, klikbare bronlink naar dezelfde pagina' );
ig_check( ! preg_match( '#<a [^>]*>\s*<img#', $code ), 'insluitcode: de link staat buiten het beeld' );
ig_check( false === stripos( $code, '<script' ) && false === stripos( $code, 'class=' ) && false === stripos( $code, '<link' ), 'insluitcode: zonder scripts of stijlen van de bronsite' );
ig_check( false !== strpos( $pagina, esc_html( $code ) ), 'het deelvenster toont de exacte insluitcode' );

// Twee bestanden: één aanvraag, beide genoemd.
ig_test_kluis_bestand( 10, 'print', 'lsd-techniek-a4.pdf' );
$twee = sfp_page_config_infographic_render_pagina( sfp_page_config_infographic_gegevens( $lsd ) );
ig_check( false !== strpos( $twee, '<li>Klikbare pdf</li><li>Printversie (A4)</li>' ) && 1 === ig_tel( 'data-sfp-ig-pdf', $twee ), 'twee bestanden: één knop, beide genoemd' );
unset( $GLOBALS['ig_test']['meta'][10]['_sfp_ig_dl']['print'] );

// Ontbrekende onderdelen: geen lege knoppen en geen kapotte links.
$arm  = ig_test_post(
    array(
        'ID'         => 300,
        'post_name'  => 'arm',
        'post_title' => 'Alleen een titel',
    ),
    array(
        'sfp_ig_artikel' => 1500,
        'sfp_ig_beeld'   => 500,
    )
);
$armg = sfp_page_config_infographic_gegevens( $arm );
$html = sfp_page_config_infographic_render_pagina( $armg );
ig_check( array() === $armg['pdf'], 'geen downloadbestanden' );
ig_check( '' === $armg['beeld']['url'], 'een pdf is geen volledig beeld' );
ig_check( '' === $armg['artikel']['url'], 'een conceptartikel verschijnt niet' );
ig_check( false === strpos( $html, 'sfp-ig-vergroot' ) && false === strpos( $html, 'sfp-ig-venster' ), 'zonder beeld geen vergrootknop en geen venster' );
ig_check( false === strpos( $html, 'data-sfp-ig-pdf' ) && false === strpos( $html, 'id="sfp-ig-pdf"' ) && false === strpos( $html, '<form' ), 'zonder downloadbestand geen knop Pdf en geen formulier' );
ig_check( false === strpos( $html, 'sfp-ig-artikel' ), 'zonder gepubliceerd artikel geen artikelkaart' );
ig_check( false === strpos( $html, 'data-sfp-ig-tekst' ) && false === strpos( $html, 'id="sfp-ig-tekst"' ), 'zonder tekstversie geen link ernaar' );
ig_check( 2 === ig_tel( 'class="sfp-ig-deel__regel"', $html ), 'zonder beeld geen insluitcode in het deelvenster' );
ig_check( false !== strpos( $html, '<h1 class="sfp-ig__h1 sfp-ig__h1--pagina">Alleen een titel</h1>' ), 'zonder eigen kop de titel als H1' );
ig_check( ! preg_match( '#href=""|src=""#', $html ), 'geen lege adressen' );
ig_check( count( sfp_page_config_infographic_ontbreekt( $armg ) ) >= 6, 'de redactie ziet wat er ontbreekt' );
$zonder = sfp_page_config_infographic_render_pagina(
    sfp_page_config_infographic_gegevens(
        ig_test_post(
            array(
                'ID'           => 301,
                'post_name'    => 'tekst',
                'post_title'   => 'Alleen tekst',
                'post_content' => '<p>Tekst.</p>',
            )
        )
    )
);
ig_check( false !== strpos( $zonder, 'id="sfp-ig-tekst" open' ), 'zonder beeld staat de tekstversie open' );

// ---------- Het blok in een artikel ----------
$blok = sfp_page_config_render_infographic_blok( array( 'infographic' => 10 ) );
ig_check( 1 === ig_tel( '<a class="sfp-ig-art__kaart"', $blok ), 'blok: één link' );
ig_check( false !== strpos( $blok, 'href="https://degespreksacademie.nl/infographics/lsd-techniek/"' ), 'blok: de zelfstandige pagina als terugval' );
ig_check( false !== strpos( $blok, 'data-sfp-ig-venster="sfp-ig-venster-10"' ), 'blok: opent het venster' );
ig_check( false !== strpos( $blok, '<span class="sfp-ig-art__label">Infographic</span>' ), 'blok: label' );
ig_check( false !== strpos( $blok, '<span class="sfp-ig-art__regel">‘Ik loop vast met dit project.’</span>' ), 'blok: de uitspraak' );
ig_check( false !== strpos( $blok, 'Bekijk het gesprek in drie stappen<svg' ), 'blok: actie met icoon voor openen' );
// Het venster van publicatie 10 staat al op deze "pagina" (de test hierboven): geen tweede.
ig_check( 0 === ig_tel( '<dialog', $blok ), 'dezelfde infographic twee keer: geen dubbel venster' );
$ander = ig_test_post(
    array(
        'ID'           => 11,
        'post_name'    => 'tweede',
        'post_title'   => 'Tweede infographic',
        'post_content' => '<p>Tekst twee.</p>',
    ),
    array(
        '_thumbnail_id' => 31264,
        'sfp_ig_beeld'  => 31265,
    )
);
$blok2 = sfp_page_config_render_infographic_blok( array( 'infographic' => 11 ) );
ig_check( 1 === ig_tel( '<dialog class="sfp-ig-venster" id="sfp-ig-venster-11"', $blok2 ), 'een tweede infographic krijgt een eigen venster' );
ig_check( false !== strpos( $blok2, 'sfp-ig-venster__wissel' ) && false !== strpos( $blok2, 'Tekst twee.' ), 'venster in een artikel: met de tekstversie' );
ig_check( false !== strpos( $blok2, '<span class="sfp-ig-art__regel">Tweede infographic</span>' ), 'blok: zonder uitspraak de titel' );
ig_check( 0 === ig_tel( '<dialog', sfp_page_config_render_infographic_blok( array( 'infographic' => 11 ) ) ), 'twee blokken met dezelfde infographic: één venster' );
preg_match( '#<dialog.*?</dialog>#s', $blok2, $v );
ig_check( isset( $v[0] ) && false === strpos( $v[0], ' src=' ), 'blok: het grote beeld laadt pas bij openen' );

// Een ingetrokken publicatie: niets, ook geen conceptinhoud.
$ander->post_status = 'draft';
ig_check( '' === sfp_page_config_render_infographic_blok( array( 'infographic' => 11 ) ), 'concept: het blok toont niets' );
$ander->post_status = 'trash';
ig_check( '' === sfp_page_config_render_infographic_blok( array( 'infographic' => 11 ) ), 'prullenbak: het blok toont niets' );
$ander->post_status   = 'publish';
$ander->post_password = 'geheim';
ig_check( '' === sfp_page_config_render_infographic_blok( array( 'infographic' => 11 ) ), 'met wachtwoord: het blok toont niets' );
$ander->post_password = '';
ig_check( '' === sfp_page_config_render_infographic_blok( array( 'infographic' => 99999 ) ), 'verwijderd: het blok toont niets' );
ig_check( '' === sfp_page_config_render_infographic_blok( array() ), 'niets gekozen: het blok toont niets' );
ig_check( '' === sfp_page_config_render_infographic_blok( array( 'infographic' => 1436 ) ), 'een gewoon bericht is geen infographic' );
$GLOBALS['ig_test']['aan'] = false;
ig_check( '' === sfp_page_config_render_infographic_blok( array( 'infographic' => 10 ) ), 'onderdeel uit: het blok toont niets' );
ig_check( ! isset( sfp_page_config_infographic_blok( array() )['sfp/infographic'] ), 'onderdeel uit: geen blok in de blokkenlijst' );
$GLOBALS['ig_test']['aan'] = true;
ig_check( isset( sfp_page_config_infographic_blok( array() )['sfp/infographic'] ), 'onderdeel aan: het blok bestaat' );
$def = sfp_page_config_infographic_blok( array() )['sfp/infographic'];
ig_check( array( 'infographic' ) === array_keys( $def['attributes'] ), 'het blok bewaart alleen de verwijzing' );

// Centrale vervanging: een wijziging in de publicatie werkt door in elke weergave.
$GLOBALS['ig_test']['meta'][10]['sfp_ig_uitspraak'] = '‘Nieuwe zin.’';
$GLOBALS['ig_test']['meta'][10]['sfp_ig_beeld']     = 31264;
$nieuw = sfp_page_config_infographic_gegevens( $lsd );
ig_check( false !== strpos( sfp_page_config_infographic_blokkaart( $nieuw ), '‘Nieuwe zin.’' ), 'vervanging: de kaart in het artikel volgt' );
ig_check( false !== strpos( sfp_page_config_infographic_kaart( $nieuw ), '‘Nieuwe zin.’' ), 'vervanging: de archiefkaart volgt' );
ig_check( $ig['beeld']['vast'] === $nieuw['beeld']['vast'] && $ig['beeld']['url'] !== $nieuw['beeld']['url'], 'vervanging van het beeld: het stabiele adres blijft, het bestand wisselt' );
ig_check( sfp_page_config_infographic_insluitcode( $nieuw ) === str_replace( array( 'width="1680" height="6860"', 'alt="Een collega loopt vast door wisselende prioriteiten."' ), array( 'width="1536" height="1024"', 'alt=""' ), $code ), 'een eerder uitgegeven insluitcode wijst nog naar hetzelfde adres' );
$GLOBALS['ig_test']['meta'][10]['sfp_ig_uitspraak'] = '‘Ik loop vast met dit project.’';
$GLOBALS['ig_test']['meta'][10]['sfp_ig_beeld']     = 31265;

// ---------- Downloads alleen per e-mail ----------
$kluis = $GLOBALS['ig_test']['opties']['sfp_ig_kluis']['pad'];
ig_check( false === strpos( $kluis, 'uploads' ), 'de proefkluis staat buiten de mediabibliotheek' );
$goed = sfp_page_config_infographic_download_aanvraag( 10, 'Lezer@Example.org' );
ig_check( true === $goed['ok'] && 'ok' === $goed['code'] && 200 === $goed['status'], 'een geldige aanvraag lukt' );
ig_check( 1 === count( $GLOBALS['ig_test']['mails'] ), 'één aanvraag is één mail' );
$mail = $GLOBALS['ig_test']['mails'][0];
ig_check( 'Lezer@Example.org' === $mail['aan'] && 'Je download: De LSD-techniek toepassen in gesprekken' === $mail['onderwerp'], 'mail naar het opgegeven adres, met de titel in het onderwerp' );
ig_check( array( 'Content-Type: text/plain; charset=UTF-8' ) === $mail['koppen'], 'platte tekst' );
preg_match_all( '#https://degespreksacademie\.nl/infographics/lsd-techniek/download/\?d=(klikbaar|print)-([a-z0-9]{40})#', $mail['tekst'], $links );
ig_check( array( 'klikbaar' ) === $links[1], 'de mail bevat alleen links naar de beschikbare bestanden, op het eigen domein' );
ig_check( false !== strpos( $mail['tekst'], 'De links werken 24 uur.' ) && false !== strpos( $mail['tekst'], 'https://degespreksacademie.nl/infographics/lsd-techniek/' ), 'de mail noemt de geldigheid en de pagina om opnieuw aan te vragen' );
ig_check( false !== strpos( $mail['tekst'], 'Je bent nergens voor ingeschreven.' ), 'de mail zegt dat er geen inschrijving is' );
ig_check( false === stripos( $mail['tekst'], 'example.org' ) && false === strpos( $mail['tekst'], '.sfpdl' ) && false === strpos( $mail['tekst'], $kluis ), 'geen e-mailadres en geen kluispad in de links' );
$sleutel = $links[2][0];
ig_check( sfp_page_config_infographic_download_geldig( $sleutel, 10 ), 'de sleutel uit de mail geldt voor deze infographic' );
ig_check( ! sfp_page_config_infographic_download_geldig( $sleutel, 11 ), 'de sleutel geldt niet voor een andere infographic' );
ig_check( ! sfp_page_config_infographic_download_geldig( str_repeat( 'a', 40 ), 10 ) && ! sfp_page_config_infographic_download_geldig( '../' . $sleutel, 10 ) && ! sfp_page_config_infographic_download_geldig( '', 10 ), 'een verzonnen of misvormde sleutel geldt niet' );
// Niets van het adres blijft achter: geen optie, geen veld, geen tijdelijke waarde met het adres.
// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Controleert de volledige opslag inclusief waardetypen.
$bewaard = serialize( array( $GLOBALS['ig_test']['opties'], $GLOBALS['ig_test']['tijdelijk'], $GLOBALS['ig_test']['meta'] ) );
ig_check( false === stripos( $bewaard, 'lezer' ) && false === stripos( $bewaard, 'example.org' ), 'het e-mailadres wordt nergens bewaard' );
ig_check( false === strpos( $bewaard, $sleutel ), 'de sleutel zelf staat nergens, alleen een afgeleide naam' );
// Twee bestanden: één aanvraag, één mail, twee links met dezelfde sleutel.
ig_test_kluis_bestand( 10, 'print', 'lsd-techniek-a4.pdf' );
sfp_page_config_infographic_download_aanvraag( 10, 'lezer@example.org' );
preg_match_all( '#/download/\?d=(klikbaar|print)-([a-z0-9]{40})#', $GLOBALS['ig_test']['mails'][1]['tekst'], $links2 );
ig_check( 2 === count( $GLOBALS['ig_test']['mails'] ) && array( 'klikbaar', 'print' ) === $links2[1] && $links2[2][0] === $links2[2][1], 'één aanvraag volstaat voor beide pdf\'s' );
ig_check( false !== strpos( $GLOBALS['ig_test']['mails'][1]['tekst'], "Klikbare pdf:\n" ) && false !== strpos( $GLOBALS['ig_test']['mails'][1]['tekst'], "Printversie (A4):\n" ), 'de mail benoemt elk bestand' );
unset( $GLOBALS['ig_test']['meta'][10]['_sfp_ig_dl']['print'] );
// 3.91.5: de sleutel staat als optie (niet automatisch geladen), niet in de objectcache.
$naam_sl = sfp_page_config_infographic_download_opslagnaam( $sleutel );
ig_check( isset( $GLOBALS['ig_test']['opties'][ $naam_sl ] ) && false === $GLOBALS['ig_test']['autoload'][ $naam_sl ] && ! isset( $GLOBALS['ig_test']['tijdelijk'][ $naam_sl ] ), 'sleutel: als optie bewaard, niet automatisch geladen, geen transient' );
$tot_sl                          = (int) $GLOBALS['ig_test']['opties'][ $naam_sl ]['tot'];
$GLOBALS['ig_test']['tijdelijk'] = array();
ig_check( sfp_page_config_infographic_download_geldig( $sleutel, 10 ), 'sleutel: overleeft het legen van de objectcache (alle transients weg)' );
for ( $k = 0; $k < 5; $k++ ) {
    sfp_page_config_infographic_download_geldig( $sleutel, 10 );
}
ig_check( sfp_page_config_infographic_download_geldig( $sleutel, 10 ), 'sleutel: klikken telt niet af, ook na zes keer nog geldig' );
$GLOBALS['ig_test']['nu'] = $tot_sl - 1 - time();
ig_check( sfp_page_config_infographic_download_geldig( $sleutel, 10 ), 'testklok: een seconde voor 24 uur nog geldig' );
$GLOBALS['ig_test']['nu'] = $tot_sl - time();
ig_check( ! sfp_page_config_infographic_download_geldig( $sleutel, 10 ), 'testklok: op precies 24 uur geweigerd' );
$GLOBALS['ig_test']['nu'] = 0;
// Een link van voor 3.91.5 (transient) blijft werken zolang die transient er is.
$oud = str_repeat( 'b', 40 );
set_transient(
    sfp_page_config_infographic_download_opslagnaam( $oud ),
    array(
        'id'  => 10,
        'tot' => time() + 3600,
    ),
    3600
);
ig_check( sfp_page_config_infographic_download_geldig( $oud, 10 ), 'overgang: een oude link uit een transient geldt nog' );
// Opruimen: een nieuwe sleutel ruimt verlopen sleutels op, geldige blijven.
$verlopen                                  = 'sfp_ig_dl_' . str_repeat( 'c', 40 );
$GLOBALS['ig_test']['opties'][ $verlopen ] = array(
    'id'  => 10,
    'tot' => time() - 10,
);
sfp_page_config_infographic_download_opruimen_sleutels();
ig_check( ! isset( $GLOBALS['ig_test']['opties'][ $verlopen ] ) && isset( $GLOBALS['ig_test']['opties'][ $naam_sl ] ), 'opruimen: verlopen sleutel weg, geldige sleutel blijft' );
$GLOBALS['ig_test']['opties']['sfp_ig_dl_anders'] = array( 'tot' => 0 );
sfp_page_config_infographic_download_opruimen_sleutels();
ig_check( isset( $GLOBALS['ig_test']['opties']['sfp_ig_dl_anders'] ), 'opruimen: raakt alleen namen van 50 tekens met het voorvoegsel' );
unset( $GLOBALS['ig_test']['opties']['sfp_ig_dl_anders'] );
$src_dl = file_get_contents( $root . '/includes/infographic-download.php' );
ig_check( false === strpos( $src_dl, 'set_transient( sfp_page_config_infographic_download_opslagnaam' ) && 2 === substr_count( $src_dl, 'sfp_page_config_infographic_download_sleutel_weg( $sleutel );' ), 'sleutel: nergens meer als transient gezet; een mislukte mail haalt de sleutel weg' );
// Verlopen: na 24 uur geldt de sleutel niet meer.
$GLOBALS['ig_test']['nu'] = 24 * 3600 + 5;
ig_check( ! sfp_page_config_infographic_download_geldig( $sleutel, 10 ), 'na 24 uur is de link verlopen' );
$GLOBALS['ig_test']['nu'] = 0;
// Fouten.
$n = count( $GLOBALS['ig_test']['mails'] );
foreach ( array( '', 'geen-adres', 'a@b', 'naam@' ) as $slecht ) {
    $r = sfp_page_config_infographic_download_aanvraag( 10, $slecht );
    ig_check( false === $r['ok'] && 'ongeldig' === $r['code'] && 400 === $r['status'], "ongeldig adres geweigerd: '$slecht'" );
}
$r = sfp_page_config_infographic_download_aanvraag( 10, 'lezer@example.org', 'http://spam.example' );
ig_check( true === $r['ok'] && count( $GLOBALS['ig_test']['mails'] ) === $n, 'lokveld ingevuld: geen mail, geen foutmelding voor de robot' );
$r = sfp_page_config_infographic_download_aanvraag( 300, 'lezer@example.org' );
ig_check( 'onbekend' === $r['code'], 'een infographic zonder downloadbestanden: geen aanvraag' );
$r = sfp_page_config_infographic_download_aanvraag( 1436, 'lezer@example.org' );
ig_check( 'onbekend' === $r['code'], 'een gewoon bericht: geen aanvraag' );
$lsd->post_status = 'draft';
$r                = sfp_page_config_infographic_download_aanvraag( 10, 'lezer@example.org' );
ig_check( 'onbekend' === $r['code'], 'een ingetrokken infographic: geen aanvraag' );
$lsd->post_status = 'publish';
ig_check( count( $GLOBALS['ig_test']['mails'] ) === $n, 'bij een geweigerde aanvraag gaat er geen mail uit' );
$GLOBALS['ig_test']['mail_ok'] = false;
$voor                          = count( $GLOBALS['ig_test']['tijdelijk'] );
$sl_voor                       = count( preg_grep( '/^sfp_ig_dl_[0-9a-f]{40}$/', array_keys( $GLOBALS['ig_test']['opties'] ) ) );
$r                             = sfp_page_config_infographic_download_aanvraag( 10, 'ander@example.org' );
ig_check( false === $r['ok'] && 'fout' === $r['code'] && 500 === $r['status'], 'mislukte verzending: foutmelding' );
ig_check( 0 === count( preg_grep( '/^sfp_ig_dl_[0-9a-f]{40}$/', array_keys( $GLOBALS['ig_test']['opties'] ) ) ) - $sl_voor, 'mislukte verzending: geen sleutel achtergebleven' );
$GLOBALS['ig_test']['mail_ok'] = true;
ig_check( 'Versturen lukte niet. Probeer het later opnieuw.' === sfp_page_config_infographic_download_melding( 'fout', 'nl' ), 'melding bij een mislukte verzending' );
ig_check( 'De mail is onderweg. De downloadlink werkt 24 uur. Niets ontvangen? Kijk ook in je spammap.' === sfp_page_config_infographic_download_melding( 'ok', 'nl' ), 'de bevestiging bevat geen downloadlink' );
// Limieten: per adres vijf per dag (naam+label telt als hetzelfde adres), per IP tien per uur.
$GLOBALS['ig_test']['tijdelijk'] = array();
$GLOBALS['ig_test']['ip']        = '192.0.2.50';
$uitkomsten                      = array();
for ( $i = 0; $i < 7; $i++ ) {
    $r            = sfp_page_config_infographic_download_aanvraag( 10, 'veel+' . $i . '@example.org' );
    $uitkomsten[] = $r['code'];
}
ig_check( array( 'ok', 'ok', 'ok', 'ok', 'ok', 'teveel', 'teveel' ) === $uitkomsten, 'hooguit vijf aanvragen per adres per dag' );
$GLOBALS['ig_test']['tijdelijk'] = array();
$uitkomsten                      = array();
for ( $i = 0; $i < 12; $i++ ) {
    $r            = sfp_page_config_infographic_download_aanvraag( 10, 'persoon' . $i . '@example.org' );
    $uitkomsten[] = $r['code'];
}
ig_check( 10 === count( array_keys( $uitkomsten, 'ok', true ) ) && 'teveel' === $uitkomsten[11], 'hooguit tien aanvragen per IP per uur' );
$GLOBALS['ig_test']['tijdelijk'] = array();
// Het onderdeel uit: geen knop, geen formulier, geen mail.
$GLOBALS['ig_test']['dl_aan'] = false;
$uit                          = sfp_page_config_infographic_gegevens( $lsd );
$n                            = count( $GLOBALS['ig_test']['mails'] );
$r                            = sfp_page_config_infographic_download_aanvraag( 10, 'lezer@example.org' );
ig_check( array() === $uit['pdf'] && false === strpos( sfp_page_config_infographic_render_pagina( $uit ), 'sfp-ig-pdf' ), 'downloads uit: geen knop Pdf en geen formulier' );
ig_check( 'uit' === $r['code'] && count( $GLOBALS['ig_test']['mails'] ) === $n, 'downloads uit: geen mail' );
ig_check( false !== strpos( implode( ' ', sfp_page_config_infographic_ontbreekt( $uit ) ), 'Downloads per e-mail staan uit' ), 'de redactie ziet dat de downloads uit staan' );
$GLOBALS['ig_test']['dl_aan'] = true;

// ---------- Testmodus: bestanden opgeslagen, niet vrijgegeven (3.90.0) ----------
ig_test_kluis_bestand( 10, 'print', 'lsd-print-a4.pdf' );
unset( $GLOBALS['ig_test']['meta'][10]['_sfp_ig_dl_vrij'] );
$GLOBALS['ig_test']['tijdelijk'] = array();
ig_check( ! sfp_page_config_infographic_download_vrij( 10 ), 'zonder vrijgave staat een infographic in de testmodus' );
ig_check( array( 'klikbaar', 'print' ) === array_keys( sfp_page_config_infographic_download_bestanden( 10 ) ), 'testmodus: beide bestanden staan opgeslagen' );
$test = sfp_page_config_infographic_gegevens( $lsd );
$blad = sfp_page_config_infographic_render_pagina( $test );
ig_check( array() === $test['pdf'] && false === strpos( $blad, 'sfp-ig-pdf' ) && false === stripos( $blad, '.pdf' ), 'testmodus: de bezoeker ziet geen knop Pdf, geen formulier en geen bestandsnaam' );
ig_check( false === strpos( sfp_page_config_infographic_render_archief( array( $test ), 'nl' ), 'sfp-ig-pdf' ), 'testmodus: ook het archief biedt geen download aan' );
$n = count( $GLOBALS['ig_test']['mails'] );
$r = sfp_page_config_infographic_download_aanvraag( 10, 'lezer@example.org' );
ig_check( false === $r['ok'] && 'onbekend' === $r['code'] && 404 === $r['status'] && count( $GLOBALS['ig_test']['mails'] ) === $n, 'testmodus: een aanvraag van een bezoeker wordt geweigerd en er gaat geen mail uit' );
ig_check( false !== strpos( implode( ' ', sfp_page_config_infographic_ontbreekt( $test ) ), 'Downloads staan in de testmodus' ), 'testmodus: de redactie ziet dat de downloads nog niet zijn vrijgegeven' );
$r = sfp_page_config_infographic_download_proefmail( 10, 'beheer@degespreksacademie.nl', 7 );
ig_check( true === $r['ok'] && 'ok' === $r['code'] && count( $GLOBALS['ig_test']['mails'] ) === $n + 1, 'testmodus: de proefmail van een beheerder is één mail' );
$pm = $GLOBALS['ig_test']['mails'][ $n ];
ig_check( 'beheer@degespreksacademie.nl' === $pm['aan'] && 'Proef: Je download: De LSD-techniek toepassen in gesprekken' === $pm['onderwerp'], 'proefmail: naar het adres van het account, herkenbaar als proef' );
preg_match_all( '#https://degespreksacademie\.nl/infographics/lsd-techniek/download/\?d=(klikbaar|print)-([a-z0-9]{40})#', $pm['tekst'], $pl );
ig_check( array( 'klikbaar', 'print' ) === $pl[1] && $pl[2][0] === $pl[2][1], 'proefmail: twee links, een per bestand, met dezelfde sleutel' );
ig_check( sfp_page_config_infographic_download_geldig( $pl[2][0], 10 ) && false !== strpos( $pm['tekst'], 'De links werken 24 uur.' ), 'proefmail: de sleutel geldt en de mail noemt 24 uur' );
ig_check( 0 === strpos( $pm['tekst'], 'Dit is een proefmail uit de testmodus.' ) && false !== strpos( $pm['tekst'], 'Je bent nergens voor ingeschreven.' ), 'proefmail: zegt dat het een proef is en dat er geen inschrijving is' );
ig_check( false === strpos( $pm['tekst'], '.sfpdl' ) && false === strpos( $pm['tekst'], $kluis ) && false === stripos( $pm['tekst'], 'beheer@' ), 'proefmail: geen kluispad en geen adres in de tekst' );
$GLOBALS['ig_test']['dl_aan'] = false;
$r                            = sfp_page_config_infographic_download_proefmail( 10, 'beheer@degespreksacademie.nl', 7 );
ig_check( 'uit' === $r['code'], 'proefmail: niet als het onderdeel uitstaat' );
$GLOBALS['ig_test']['dl_aan'] = true;
$lsd->post_status             = 'draft';
$r                            = sfp_page_config_infographic_download_proefmail( 10, 'beheer@degespreksacademie.nl', 7 );
ig_check( 'concept' === $r['code'], 'proefmail: niet bij een concept, want de links openen dan niet' );
$lsd->post_status = 'publish';
$r                = sfp_page_config_infographic_download_proefmail( 11, 'beheer@degespreksacademie.nl', 7 );
ig_check( 'leeg' === $r['code'], 'proefmail: niet zonder opgeslagen bestand' );
$r = sfp_page_config_infographic_download_proefmail( 1436, 'beheer@degespreksacademie.nl', 7 );
ig_check( 'onbekend' === $r['code'], 'proefmail: niet voor een gewoon bericht' );
$r = sfp_page_config_infographic_download_proefmail( 10, 'geen-adres', 7 );
ig_check( 'ongeldig' === $r['code'], 'proefmail: niet zonder geldig adres op het account' );
$GLOBALS['ig_test']['tijdelijk'] = array();
$codes                           = array();
for ( $i = 0; $i < 6; $i++ ) {
    $r       = sfp_page_config_infographic_download_proefmail( 10, 'beheer@degespreksacademie.nl', 7 );
    $codes[] = $r['code'];
}
ig_check( array( 'ok', 'ok', 'ok', 'ok', 'ok', 'teveel' ) === $codes, 'proefmail: hooguit vijf per uur per beheerder' );
$GLOBALS['ig_test']['tijdelijk'] = array();
ig_check( 'Verstuurd naar het adres van je account, met 2 links.' === sfp_page_config_infographic_download_proefmelding( 'ok', 2 ), 'proefmail: de melding in het beheer bevat geen link en geen adres' );
// Het vak in het beheer: testmodus, proefmail en het vinkje om vrij te geven.
ob_start();
sfp_page_config_infographic_download_velden( $lsd );
$vak = (string) ob_get_clean();
ig_check( false !== strpos( $vak, '<strong>Testmodus.</strong>' ) && false !== strpos( $vak, 'Bezoekers zien geen knop Pdf en kunnen niets aanvragen.' ), 'beheer: de testmodus staat er in gewone taal' );
ig_check( 1 === preg_match( '#<button type="button" class="button" id="sfp-ig-proefmail" data-id="10" data-route="[^"]*sfp/v1/infographic/proefmail" data-nonce="nonce-wp_rest">Stuur mij een proefmail</button>#', $vak ), 'beheer: de knop voor de proefmail, zonder adresveld' );
ig_check( 1 === preg_match( '#<input type="checkbox" name="sfp_ig_dl_vrij" value="1"> <strong>Downloads van deze infographic vrijgeven voor bezoekers</strong>#', $vak ) && false !== strpos( $vak, 'name="sfp_ig_dl_vrij_veld"' ), 'beheer: vrijgeven is een eigen vinkje, standaard uit' );
ig_check( false !== strpos( $vak, 'lsd-print-a4.pdf' ) && false === strpos( $vak, '.sfpdl' ) && false === strpos( $vak, $kluis ), 'beheer: toont de bestandsnamen, niet de opslagnaam of het kluispad' );
$GLOBALS['ig_test']['dl_aan'] = false;
ob_start();
sfp_page_config_infographic_download_velden( $lsd );
$vak_uit = (string) ob_get_clean();
ig_check( false !== strpos( $vak_uit, 'id="sfp-ig-proefmail"' ) && false !== strpos( $vak_uit, ' disabled>Stuur mij een proefmail' ) && false !== strpos( $vak_uit, 'Zet eerst het onderdeel' ), 'beheer: onderdeel uit, dan staat de proefknop uit met de reden erbij' );
$GLOBALS['ig_test']['dl_aan'] = true;
ob_start();
sfp_page_config_infographic_download_velden( get_post( 11 ) );
$vak_leeg = (string) preg_replace( '#<script>.*?</script>#s', '', (string) ob_get_clean() );
ig_check( false === strpos( $vak_leeg, 'sfp-ig-proefmail' ) && false === strpos( $vak_leeg, 'sfp_ig_dl_vrij' ) && false !== strpos( $vak_leeg, 'Sla eerst een downloadbestand op.' ), 'beheer: zonder bestand geen proefknop en geen vrijgave' );
// 3.91.4: het vak ververst na opslaan in de blokeditor en de proefknop werkt daarna nog.
ig_check( 0 === strpos( $vak, '<div id="sfp-ig-dl-vak" data-id="10" data-route="' ) && false !== strpos( $vak, 'sfp/v1/infographic/vak' ), 'beheer: het deel Downloadbestanden staat in een eigen houder met de route om te verversen' );
ig_check( false !== strpos( $vak, 'isSavingMetaBoxes()' ) && false !== strpos( $vak, 'vak.innerHTML = d.html' ), 'beheer: na het opslaan van de vakken haalt het script de verse stand op' );
ig_check( false !== strpos( $vak, "closest( '#sfp-ig-proefmail' )" ) && false !== strpos( $vak, 'window.sfpIgDlVak' ), 'beheer: de proefknop werkt via de pagina, ook na verversen, en het script draait maar een keer' );
ob_start();
sfp_page_config_infographic_download_velden_binnen( $lsd );
$binnen = (string) ob_get_clean();
ig_check( false === strpos( $binnen, '<script' ) && false === strpos( $binnen, 'sfp-ig-dl-vak' ) && false !== strpos( $binnen, 'id="sfp-ig-proefmail"' ), 'beheer: de verse inhoud bevat de knop, zonder houder en zonder script' );
$dl_src = file_get_contents( $root . '/includes/infographic-download.php' );
ig_check( (bool) preg_match( "#'/infographic/vak',\s*array\(\s*'methods'\s*=> 'GET',\s*'callback'\s*=> 'sfp_page_config_infographic_download_vak_rest',\s*'permission_callback' => function \( WP_REST_Request \\\$verzoek \) \{\s*\\\$id = \(int\) \\\$verzoek->get_param\( 'infographic' \);\s*return \\\$id > 0 && current_user_can\( 'edit_post', \\\$id \);#", $dl_src ), 'route vak: alleen voor wie deze infographic mag bewerken' );
// 3.91.4: de bestandsnaam in de downloadkop.
$kop = sfp_page_config_infographic_download_kop( "DGA \u{2022} LSD-infographic print A4 v39 \u{2022} 2026-12-16.pdf" );
ig_check( 'attachment; filename="DGA - LSD-infographic print A4 v39 - 2026-12-16.pdf"; filename*=UTF-8\'\'DGA%20%E2%80%A2%20LSD-infographic%20print%20A4%20v39%20%E2%80%A2%202026-12-16.pdf' === $kop, 'downloadkop: gewone naam en de echte naam in UTF-8' );
$kop = sfp_page_config_infographic_download_kop( "DGA-\u{2022}-LSD.pdf" );
ig_check( 0 === strpos( $kop, 'attachment; filename="DGA-LSD.pdf"; filename*=' ), 'downloadkop: geen dubbele streepjes in de gewone naam' );
$kop = sfp_page_config_infographic_download_kop( "a\"b\r\nc.pdf" );
ig_check( 0 === strpos( $kop, 'attachment; filename="abc.pdf"; filename*=UTF-8\'\'abc.pdf' ), 'downloadkop: geen aanhalingsteken of regeleinde' );
ig_check( 0 === strpos( sfp_page_config_infographic_download_kop( "\u{2022}\u{2022}.pdf" ), 'attachment; filename="-.pdf"' ) || 0 === strpos( sfp_page_config_infographic_download_kop( "\u{2022}\u{2022}" ), 'attachment; filename="download.pdf"' ), 'downloadkop: lege gewone naam wordt download.pdf' );
ig_check( false !== strpos( $dl_src, "header( 'Content-Disposition: ' . sfp_page_config_infographic_download_kop(" ), 'downloadkop: de download gebruikt de nieuwe kop' );

// Vrijgeven is een eigen stap per infographic.
$GLOBALS['ig_test']['meta'][10]['_sfp_ig_dl_vrij'] = '1';
$vrij = sfp_page_config_infographic_gegevens( $lsd );
ig_check( sfp_page_config_infographic_download_vrij( 10 ) && array( 'klikbaar', 'print' ) === $vrij['pdf'] && false !== strpos( sfp_page_config_infographic_render_pagina( $vrij ), 'sfp-ig-pdf' ), 'na vrijgeven: de bezoeker ziet de knop Pdf en het formulier' );
ig_check( ! sfp_page_config_infographic_download_vrij( 11 ), 'vrijgeven geldt per infographic' );
$dl_bron = (string) file_get_contents( dirname( __DIR__ ) . '/includes/infographic-download.php' );
ig_check( 1 === substr_count( $dl_bron, "update_post_meta( \$post_id, '_sfp_ig_dl_vrij', '1' )" ) && false !== strpos( $dl_bron, 'if ( $nieuw_bestand ) {' ), 'vrijgeven gebeurt op één plek, en niet in dezelfde stap als een nieuw bestand' );
ig_check( false !== strpos( $dl_bron, "return \$id > 0 && current_user_can( 'edit_post', \$id );" ), 'de proefmailroute is alleen voor wie de infographic mag bewerken' );
ig_check( ! isset( sfp_page_config_infographic_velden()['_sfp_ig_dl_vrij'] ), 'de vrijgave is geen openbaar veld' );
unset( $GLOBALS['ig_test']['meta'][10]['_sfp_ig_dl']['print'] );
// Alleen een eigen bestandsnaam uit de kluis telt: geen pad naar een andere map.
$GLOBALS['ig_test']['meta'][11]['_sfp_ig_dl'] = array(
    'klikbaar' => array(
        'bestand' => '../../wp-config.php',
        'naam'    => 'x.pdf',
        'grootte' => 1,
    ),
);
ig_check( array() === sfp_page_config_infographic_download_bestanden( 11 ), 'een pad buiten de kluis wordt genegeerd' );
unset( $GLOBALS['ig_test']['meta'][11]['_sfp_ig_dl'] );
// Nergens anders een download: archief, kaart in een artikel, insluitcode en deelvenster.
$overal = sfp_page_config_infographic_render_archief( array( $ig ), 'nl' ) . sfp_page_config_infographic_blokkaart( $ig ) . sfp_page_config_infographic_insluitcode( $ig ) . sfp_page_config_infographic_deelvenster( $ig );
ig_check( false === stripos( $overal, '.pdf' ) && false === strpos( $overal, '.sfpdl' ) && false === strpos( $overal, '/download' ) && false === strpos( $overal, $kluisbestand ), 'archief, artikelkaart, insluitcode en deelvenster bevatten geen download' );
// De verwijzing naar de bestanden staat in een afgeschermd veld, niet in de velden die de REST-API toont.
ig_check( ! isset( sfp_page_config_infographic_velden()['_sfp_ig_dl'] ) && 0 === strpos( '_sfp_ig_dl', '_' ), 'het bestandsveld is afgeschermd en staat niet in de openbare velden' );
foreach ( array_keys( sfp_page_config_infographic_velden() ) as $veld ) {
    ig_check( false === strpos( $veld, 'pdf' ), "geen openbaar pdf-veld: $veld" );
}
// De melding na een verlopen link, en na het formulier zonder script.
$verlopen = sfp_page_config_infographic_render_pagina( $ig, 'verlopen' );
ig_check( false !== strpos( $verlopen, 'class="sfp-ig-deel__melding is-fout" id="sfp-ig-pdf-melding" role="status" aria-live="polite">Deze downloadlink is verlopen. Vraag hier een nieuwe aan.</p>' ), 'verlopen link: melding en opnieuw aanvragen op de pagina' );
ig_check( false !== strpos( sfp_page_config_infographic_render_pagina( $ig, 'ok' ), 'is-goed' ), 'zonder script: de bevestiging staat in de pagina' );
$dl = file_get_contents( $root . '/includes/infographic-download.php' );
ig_check( false !== strpos( $dl, "'Cache-Control: no-store, private, max-age=0'" ) && false !== strpos( $dl, 'DONOTCACHEPAGE' ) && false !== strpos( $dl, 'noindex, nofollow' ), 'de downloadroute: geen cache en geen index' );
ig_check( false === strpos( $dl, 'surecontact' ) && false === stripos( $dl, 'newsletter' ) && false === strpos( $dl, 'dataLayer' ), 'geen koppeling met CRM, nieuwsbrief of meting' );
ig_check( (bool) preg_match( "/case 'infographic_downloads':\s*\/\/[^\n]*\n\s*return false;/", file_get_contents( $root . '/includes/instellingen.php' ) ), 'downloads per e-mail staan standaard uit' );
$js = file_get_contents( $root . '/assets/infographic.js' );
ig_check( false !== strpos( $js, "credentials: 'omit'" ) && false === strpos( $js, 'email=' ) && false === strpos( $js, 'dataLayer' ), 'het script zet het adres alleen in het verzoek, niet in een adres of meting' );

// ---------- Taal: een Engelse publicatie op een Nederlandse site (SFP) ----------
$en  = ig_test_post(
    array(
        'ID'           => 400,
        'post_name'    => 'listening',
        'post_title'   => 'Listening first',
        'post_content' => '<p>Text.</p>',
    ),
    array(
        'sfp_ig_taal'  => 'en',
        'sfp_ig_beeld' => 31265,
    )
);
$eng = sfp_page_config_infographic_gegevens( $en );
ig_check( 'en' === $eng['taal'], 'eigen taal van de publicatie' );
ig_check( 'https://degespreksacademie.nl/en/infographics/' === $eng['archief'], 'het archief van de tweede taal heeft een eigen adres' );
$html = sfp_page_config_infographic_render_pagina( $eng );
ig_check( false !== strpos( $html, 'All infographics' ) && false !== strpos( $html, '>Share<' ) && false === strpos( $html, 'Delen' ), 'teksten in de taal van de publicatie' );
ig_check( false !== strpos( $html, 'class="sfp-ig sfp-ig--pagina" lang="en-GB"' ), 'taalattribuut bij een andere taal dan de site' );
ig_check( false === strpos( $pagina, ' lang=' ), 'geen taalattribuut in de taal van de site' );
$nl = sfp_page_config_infographic_taal_voorwaarde( 'nl' );
ig_check( 'OR' === $nl['relation'] && 4 === count( $nl ), 'sitetaal: ook publicaties zonder taalveld' );
$vw = sfp_page_config_infographic_taal_voorwaarde( 'en' );
ig_check( 1 === count( $vw ) && 'en' === $vw[0]['value'], 'tweede taal: alleen publicaties met dat taalveld' );
$html = sfp_page_config_infographic_render_archief( array( $eng ), 'en' );
ig_check( false !== strpos( $html, 'May I put an infographic on my website?' ) && false !== strpos( $html, 'lang="en-GB"' ), 'archief van de tweede taal in die taal' );

// Een eigen tekst van de site (scherm Teksten) geldt in de taal van de site.
$GLOBALS['ig_test']['teksten'] = array( 'ig_kernzin' => 'Gesprekstechnieken in beeld, met zinnen die je zelf kunt gebruiken.' );
ig_check( false !== strpos( sfp_page_config_infographic_render_archief( array(), 'nl' ), 'Gesprekstechnieken in beeld, met zinnen die je zelf kunt gebruiken.' ), 'kernzin per site via het scherm Teksten' );
ig_check( false === strpos( sfp_page_config_infographic_render_archief( array(), 'en' ), 'Gesprekstechnieken' ), 'de eigen tekst geldt niet voor de andere taal' );
$GLOBALS['ig_test']['teksten'] = array();

// Braziliaans-Portugees (FL): eigen adres en teksten.
$GLOBALS['ig_test']['locale'] = 'pt_BR';
ig_check( 'infograficos' === sfp_page_config_infographic_slug(), 'adres van het archief op FL' );
ig_check( 'Todos os infográficos' === sfp_page_config_infographic_tekst( 'alle' ), 'tekst in het Portugees' );
$GLOBALS['ig_test']['locale'] = 'en_GB';
ig_check( 'infographics' === sfp_page_config_infographic_slug() && 'All infographics' === sfp_page_config_infographic_tekst( 'alle' ), 'Engelse site (SLB, SwS)' );
$GLOBALS['ig_test']['locale'] = 'nl_NL';

// ---------- Opmaak en script: geen merkwaarden, geen externe bronnen ----------
foreach ( array( 'assets/infographic.css', 'assets/blokken/infographic-kaart.css' ) as $bestand ) {
    $css = preg_replace( '#/\*.*?\*/#s', '', file_get_contents( $root . '/' . $bestand ) );
    preg_match_all( '/#[0-9a-fA-F]{3,8}\b/', $css, $hex );
    ig_check( array() === array_diff( array_unique( $hex[0] ), array( '#000' ) ), "$bestand: geen kleurcodes (alleen de rollen)" );
    ig_check( ! preg_match( '/(Rubik|Roboto|Nunito|Archivo)/i', $css ), "$bestand: geen fontnaam" );
    ig_check( false === strpos( $css, 'url(' ) && false === strpos( $css, '@import' ), "$bestand: geen externe bronnen" );
    ig_check( false === strpos( $css, 'ast-global-color' ), "$bestand: kleuren via de rollen, niet rechtstreeks uit het palet" );
}
$css = file_get_contents( $root . '/assets/infographic.css' );
ig_check( false !== strpos( $css, 'outline:2px solid var(--ig-h);outline-offset:2px' ), 'focus: één lijn van 2 px met 2 px tussenruimte' );
ig_check( false !== strpos( $css, 'transition:box-shadow .16s,transform .16s' ) && false !== strpos( $css, 'transform:translateY(-2px)' ), 'kaart: 2 px omhoog in 160 ms' );
ig_check( false !== strpos( $css, 'box-shadow:0 10px 24px var(--ig-haar)' ) && false !== strpos( $css, 'var(--sfp-b-primair) 13%' ), 'kaart: schaduw 0, 10, 24 in primair op 13 procent' );
ig_check( false !== strpos( $css, 'box-shadow:0 3px 24px color-mix(in srgb,var(--sfp-b-primair) 11%,transparent)' ), 'beeld: schaduw 0, 3, 24 op 11 procent' );
ig_check( false !== strpos( $css, 'min-width:104px;min-height:44px' ), 'knoppen minstens 104 breed en 44 hoog' );
ig_check( false !== strpos( $css, 'grid-template-columns:minmax(0,39fr) minmax(0,61fr)' ), 'pagina: 39 en 61' );
ig_check( false !== strpos( $css, 'grid-template-columns:minmax(0,45fr) minmax(0,55fr)' ), 'brede kaart: 45 en 55' );
ig_check( false !== strpos( $css, 'prefers-reduced-motion:reduce' ), 'verminderde beweging' );
ig_check( 0 === ig_tel( 'border-radius:', preg_replace( '/border-radius:(6px|0)\b/', '', $css ) ), 'hoekstraal 6 px' );
$js = file_get_contents( $root . '/assets/infographic.js' );
ig_check( false === strpos( $js, 'http' ) && 1 === substr_count( $js, 'fetch(' ) && false !== strpos( $js, "fetch(venster.getAttribute('data-route')" ) && false === strpos( $js, 'XMLHttpRequest' ), 'script zonder externe aanroepen: alleen de eigen downloadroute' );
ig_check( false === strpos( $js, 'alert(' ) && false === strpos( $js, 'confirm(' ), 'script zonder dialogen van de browser' );
ig_check( false !== strpos( $js, "meld(venster.getAttribute('data-gekopieerd')" ) && strpos( $js, '.then(function () {' ) < strpos( $js, "meld(venster.getAttribute('data-gekopieerd')" ), 'kopiëren pas bevestigen na succes' );
foreach ( array( 'includes/infographic.php', 'includes/infographic-download.php', 'includes/infographic-weergave.php', 'includes/infographic-sjabloon.php', 'assets/infographic.css', 'assets/infographic.js', 'assets/blokken/infographic-kaart.css' ) as $bestand ) {
    ig_check( false === strpos( file_get_contents( $root . '/' . $bestand ), "\xE2\x80\x94" ), "$bestand: geen gedachtestreepje" );
}
// Standaard uit: een site krijgt niets tot iemand het onderdeel aanzet.
$inst = file_get_contents( $root . '/includes/instellingen.php' );
ig_check( (bool) preg_match( "/case 'infographics':\s*\/\/[^\n]*\n\s*return false;/", $inst ), 'het onderdeel staat standaard uit' );


echo "infographic: $ok goed, $fout fout\n";
exit( $fout ? 1 : 0 );
