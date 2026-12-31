<?php
/**
 * Formulierportretten op een lokale WordPress-kopie na init, met Page Config.
 * Het domein en de taal komen uit de proef. Alleen de formulieren zijn inert.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

defined( 'ABSPATH' ) || exit;

/**
 * Gebruik de Gutenberg-structuur van de kaart, met aparte kolommen.
 *
 * @param string $indeling Kolomvariant.
 * @param string $links    Blokken met toelichting.
 * @param string $rechts   Blokken met formulier of gewone tekst.
 * @return string
 */
function sfp_test_portret_kaart( $indeling, $links, $rechts ) {
    return get_comment_delimited_block_content(
        'sfp/kolommen',
        array( 'indeling' => $indeling ),
        get_comment_delimited_block_content( 'sfp/kolom', array(), $links )
        . get_comment_delimited_block_content( 'sfp/kolom', array(), $rechts )
    );
}

/**
 * Sla het uitvoeren van externe formuliercode tijdens de proef over.
 *
 * @param string|null $html Reeds gerenderde uitvoer.
 * @param array       $blok Geparseerd blok.
 * @return string|null
 */
function sfp_test_portret_zonder_inzending( $html, $blok ) {
    if ( 'srfm/form' === $blok['blockName'] ) {
        return '<div class="sfp-test-formulier"></div>';
    }
    if ( in_array( $blok['blockName'], array( 'core/shortcode', 'latepoint/book-form' ), true ) ) {
        return '<div class="sfp-test-agenda"></div>';
    }
    return $html;
}

/**
 * Vergelijk alleen de figuren. De styles en tab-ID’s kunnen per render verschillen.
 *
 * @param string $bron Gutenberg-inhoud.
 * @return string[]
 */
function sfp_test_portret_figuren( $bron ) {
    preg_match_all( '~<figure\b[^>]*>.*?</figure>~is', do_blocks( $bron ), $figuren );
    return $figuren[0];
}

/**
 * Controleer de daadwerkelijk gerenderde foto, naam, rol en het citaat.
 *
 * @param string $html   Afzonderlijke figuur.
 * @param array  $foto   Verwachte lokale afbeelding.
 * @param string $citaat Vast citaat.
 * @param string $rol    Vaste rol.
 * @throws RuntimeException Wanneer de beeld- of tekstuitvoer afwijkt.
 */
function sfp_test_portret_uitvoer( $html, $foto, $citaat, $rol ) {
    $tags = new WP_HTML_Tag_Processor( $html );
    if ( ! $tags->next_tag( 'figure' ) || ! $tags->has_class( 'sfp-founder--formulier' ) || ! $tags->has_class( 'sfp-founder' ) ) {
        throw new RuntimeException( 'De formulierklasse ontbreekt op de figuur.' );
    }
    $bron = empty( $foto['fotoId'] ) ? $foto['fotoUrl'] : wp_get_attachment_image_url( $foto['fotoId'], 'large' );
    if ( ! $tags->next_tag( 'img' ) || ! $tags->has_class( 'sfp-founder__foto' )
        || ! in_array( $tags->get_attribute( 'src' ), array( $foto['fotoUrl'], $bron ), true )
        || $foto['fotoAlt'] !== $tags->get_attribute( 'alt' )
        || ! preg_match( '~object-position:\s*67%\s+0%~', (string) $tags->get_attribute( 'style' ) )
        || $tags->next_tag( 'img' ) ) {
        throw new RuntimeException( 'Controleer het lokale portret, de alternatieve tekst en het focuspunt.' );
    }
    if ( ! preg_match( '~<blockquote\b[^>]*>(.*?)</blockquote>~is', $html, $tekst )
        || ! preg_match( '~<strong>(.*?)</strong>\s*<span>(.*?)</span>~is', $html, $wie ) ) {
        throw new RuntimeException( 'Geen zichtbaar citaat met naam en rol.' );
    }
    $regel = preg_replace( '~<br\s*/?>~i', ' ', $tekst[1] );
    $regel = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( $regel, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) );
    if ( $citaat !== $regel || 'Stephan Borggreve' !== $wie[1] || $rol !== $wie[2] ) {
        throw new RuntimeException( 'Afwijkend citaat, auteur of rol naast het formulier.' );
    }
}

/**
 * Gebruik per site de eigen foto en het eigen formulier uit de Gutenberg-proef.
 *
 * @throws RuntimeException Bij wijzigingen buiten het bedoelde formulierportret.
 */
function sfp_test_formulierportret() {
    $teksten = array(
        'nl' => array(
            'Hoe goed je ook bent in je vak, je succes hangt af van je vermogen om anderen te bereiken. Precies daarin trainen wij professionals.',
            'Oprichter van School for Professionals',
        ),
        'en' => array(
            'No matter how good you are at what you do, your success depends on your ability to reach others. That’s exactly what we train professionals to do.',
            'Founder of School for Professionals',
        ),
        'pt' => array(
            'Por melhor que você seja no que faz, seu sucesso depende da sua capacidade de se conectar com as pessoas. É exatamente isso que ensinamos aos profissionais.',
            'Fundador da School for Professionals',
        ),
    );
    $taal    = sfp_page_config_taal();
    $merk    = sfp_page_config_functies_site();

    $verwacht = 'fl' === $merk ? 'pt' : ( in_array( $merk, array( 'slb', 'sws' ), true ) ? 'en' : 'nl' );
    if ( $verwacht !== $taal ) {
        throw new RuntimeException( 'De gekozen proeftaal hoort niet bij het testdomein.' );
    }
    list( $citaat, $rol ) = $teksten[ $taal ];
    if ( sfp_page_config_tekst( 'formulierportret_citaat' ) !== $citaat || sfp_page_config_tekst( 'formulierportret_rol' ) !== $rol ) {
        throw new RuntimeException( 'Afwijkende vaste teksten voor het formulierportret.' );
    }

    $trui    = '2026/09/Stephan-Borggreve-oprichter-v2.jpg';
    $proeven = array(
        'dps' => array( 30055, 1801, $trui ),
        'dga' => array( 29828, 23142, $trui ),
        'cvd' => array( 31409, 23158, '2026/11/stephan-borggreve-oprichter-hero.webp' ),
        'dst' => array( 30486, 23075, $trui ),
        'slb' => array( 927, 283, '2026/11/stephan-borggreve-founder-hero.webp' ),
        'sws' => array( 1352, 441, '2026/11/stephan-borggreve-founder-white-sweater-hero.webp' ),
        'sfp' => array( 0, 1801, '' ),
    );
    // Oudere formulierkaarten uit de inventarisatie van 30 december, zonder naamveld.
    $vorige = array(
        'dps' => array( 33037, '2026/11/stephan-borggreve-founder-presentatietraining.webp' ),
        'dga' => array( 30985, '2026/11/stephan-borggreve-vervulling-4x3-1.webp' ),
        'cvd' => array( 31145, '2026/11/stephan-borggreve-vervulling-founder.webp' ),
        'dst' => array( 31662, '2026/11/stephan-borggreve-vervulling-4x3-1.webp' ),
        'slb' => array( 280, '2026/09/stephan-borggreve-keynote-speaker.webp' ),
        'sws' => array( 362, '2026/10/stephan-borggreve-coaching-conversation.webp' ),
        'sfp' => array( 30609, '2026/09/stephan-borggreve-portret.jpg' ),
    );
    if ( 'fl' === $merk ) {
        if ( sfp_test_portret_figuren( '<!-- wp:srfm/form {"id":2937} /-->' ) ) {
            throw new RuntimeException( 'De wachtlijst zonder foto kreeg een figuur.' );
        }
        return;
    }
    if ( ! isset( $proeven[ $merk ] ) ) {
        throw new RuntimeException( 'Geen bevestigd portret voor dit proefdomein.' );
    }
    list( $beeld, $id, $pad ) = $proeven[ $merk ];

    $foto   = array(
        'fotoId'  => $beeld,
        'fotoUrl' => 'sfp' === $merk ? SFP_PAGE_CONFIG_URL . 'assets/formulierportret.jpg' : home_url( '/wp-content/uploads/' . $pad ),
        'fotoAlt' => 'nl' === $taal ? 'Stephan Borggreve in een witte trui, glimlachend aan tafel' : 'Stephan Borggreve smiling, leaning on a table in a white jumper',
        'citaat'  => 'Oorspronkelijk citaat.',
        'rol'     => 'Oorspronkelijke rol',
        'focus'   => '67% 0%',
    );
    $eerder = array(
        'fotoId'  => $vorige[ $merk ][0],
        'fotoUrl' => home_url( '/wp-content/uploads/' . $vorige[ $merk ][1] ),
        'citaat'  => $foto['citaat'],
        'rol'     => $foto['rol'],
    );
    if ( in_array( $merk, array( 'cvd', 'dga' ), true ) ) {
        $eerder['focus'] = '50% 30%';
    }

    $los  = get_comment_delimited_block_content( 'sfp/founder', $eerder, '' );
    $vorm = get_comment_delimited_block_content( 'srfm/form', array( 'id' => $id ), '' );
    $tabs = '<!-- wp:sfp/tabs --><!-- wp:sfp/tab {"titel":"Afspraak"} -->'
        . '<!-- wp:shortcode -->[latepoint_book_form]<!-- /wp:shortcode --><!-- /wp:sfp/tab -->'
        . '<!-- wp:sfp/tab {"titel":"Bericht"} -->' . $vorm . '<!-- /wp:sfp/tab --><!-- /wp:sfp/tabs -->';
    $oud  = sfp_test_portret_figuren( $los );
    if ( 1 !== count( $oud ) || str_contains( $oud[0], 'sfp-founder--formulier' )
        || ! str_contains( $oud[0], 'Oorspronkelijk citaat.' ) || ! str_contains( $oud[0], 'Oorspronkelijke rol' ) ) {
        throw new RuntimeException( 'Een los portret is gewijzigd.' );
    }
    foreach ( array(
        'boeking'     => $tabs,
        'inschrijven' => $vorm,
    ) as $indeling => $rechts ) {
        $kaart     = sfp_test_portret_kaart( $indeling, $los, $rechts );
        $blok      = parse_blocks( $kaart )[0];
        $origineel = $blok;
        $nieuw     = sfp_page_config_formulierportret_blok( $blok );
        if ( $origineel !== $blok || sfp_page_config_formulierportret_blok( $nieuw ) !== $nieuw ) {
            throw new RuntimeException( 'De blokfilter wijzigt de bron of is niet herhaalbaar.' );
        }
        $figuren = sfp_test_portret_figuren( $los . $kaart . $los );
        if ( 3 !== count( $figuren ) || $oud[0] !== $figuren[0] || $oud[0] !== $figuren[2] ) {
            throw new RuntimeException( 'Een naburige figuur is geraakt.' );
        }
        sfp_test_portret_uitvoer( $figuren[1], $foto, $citaat, $rol );
        $sectie = get_comment_delimited_block_content( 'sfp/sectie', array(), $los . $kaart . $los );
        if ( sfp_test_portret_figuren( $sectie ) !== $figuren ) {
            throw new RuntimeException( 'De tweede weergave van dezelfde kaart binnen een sectie wijkt af.' );
        }
    }

    if ( $beeld ) {
        // De zes recente voorpagina’s hebben al het goede portret, maar het oude citaat.
        $recent = get_comment_delimited_block_content( 'sfp/founder', $foto, '' );
        $regels = sfp_test_portret_figuren( sfp_test_portret_kaart( 'boeking', $recent, $tabs ) );
        if ( 1 !== count( $regels ) ) {
            throw new RuntimeException( 'Het bestaande portret ontbreekt of verschijnt dubbel.' );
        }
        sfp_test_portret_uitvoer( $regels[0], $foto, $citaat, $rol );
    }

    foreach ( array(
        '<!-- wp:shortcode -->[latepoint_book_form]<!-- /wp:shortcode -->',
        '<!-- wp:shortcode -->[sureforms id="' . $id . '"]<!-- /wp:shortcode -->',
        '<!-- wp:latepoint/book-form /-->',
    ) as $ingebed ) {
        $regels = sfp_test_portret_figuren( sfp_test_portret_kaart( 'boeking', $los, $ingebed ) );
        if ( 1 !== count( $regels ) ) {
            throw new RuntimeException( 'Bij een ingebed formulier hoort één portret.' );
        }
        sfp_test_portret_uitvoer( $regels[0], $foto, $citaat, $rol );
    }

    $tekst = '<!-- wp:paragraph --><p>Toelichting</p><!-- /wp:paragraph -->';
    foreach ( array(
        sfp_test_portret_kaart( 'twee', $los, $vorm ),
        sfp_test_portret_kaart( 'boeking', $los, $tekst ) . $vorm,
        sfp_test_portret_kaart( 'inschrijven', $los, $tekst ),
        sfp_test_portret_kaart( 'boeking', $los, '<!-- wp:shortcode -->[latepoint_book_button]<!-- /wp:shortcode -->' ),
        sfp_test_portret_kaart( 'boeking', $los, sfp_test_portret_kaart( 'boeking', $tekst, $vorm ) ),
    ) as $geval ) {
        if ( sfp_test_portret_figuren( $geval ) !== $oud ) {
            throw new RuntimeException( 'Portret zonder formulier in dezelfde aanvraag- of boekingskaart gewijzigd.' );
        }
    }
    foreach ( array(
        array( 'naam' => 'Andere trainer' ) + $eerder,
        array( 'className' => array( 'ongeldig' ) ) + $eerder,
        array(
            'fotoId'  => 77777,
            'fotoUrl' => home_url( '/wp-content/uploads/andere-trainer.jpg' ),
            'fotoAlt' => 'Andere trainer',
        ) + $foto,
        array_diff_key( $foto, array_flip( array( 'fotoId', 'fotoUrl', 'fotoAlt' ) ) ),
    ) as $ander ) {
        $blok = get_comment_delimited_block_content( 'sfp/founder', $ander, '' );
        if ( sfp_test_portret_figuren( $blok ) !== sfp_test_portret_figuren( sfp_test_portret_kaart( 'boeking', $blok, $tabs ) ) ) {
            throw new RuntimeException( 'Een ander persoon of een citaat zonder foto is gewijzigd.' );
        }
    }
}

add_filter( 'pre_render_block', 'sfp_test_portret_zonder_inzending', 10, 2 );
try {
    $sfp_portret_pagina = get_queried_object_id();
    $sfp_portret_bron   = get_post_field( 'post_content', $sfp_portret_pagina, 'raw' );
    sfp_test_formulierportret();
    if ( $sfp_portret_pagina && get_post_field( 'post_content', $sfp_portret_pagina, 'raw' ) !== $sfp_portret_bron ) {
        throw new RuntimeException( 'De inhoud van de proefpagina is gewijzigd.' );
    }
} finally {
    remove_filter( 'pre_render_block', 'sfp_test_portret_zonder_inzending', 10 );
}
