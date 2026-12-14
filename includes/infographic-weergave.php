<?php
/**
 * SFP Page Config - Infographics: de drie weergaven (3.89.0)
 *
 *   - sfp_page_config_infographic_render_archief(): het archief;
 *   - sfp_page_config_infographic_render_pagina(): de zelfstandige pagina,
 *     met het deelvenster;
 *   - sfp_page_config_render_infographic_blok(): de kaart in een artikel;
 *   - sfp_page_config_infographic_venster(): het venster met de volledige
 *     infographic, gedeeld door de pagina (vergroten) en het blok.
 *
 * Elke functie krijgt de gegevens van sfp_page_config_infographic_gegevens()
 * en bouwt alleen HTML: geen databasevragen hier. Ontbreekt een onderdeel,
 * dan blijft het weg; er komt geen lege knop en geen kapotte link.
 *
 * @package SFP_Page_Config
 * @since   3.89.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * De lijniconen van de infographics, als inline SVG in de tekstkleur.
 *
 * @param  string $naam Naam van het icoon.
 * @return string
 */
function sfp_page_config_infographic_icoon( $naam ) {
    $paden = array(
        'rechts'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'links'    => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'omhoog'   => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'omlaag'   => '<path d="M6 9l6 6 6-6"/>',
        'delen'    => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/>',
        'download' => '<path d="M12 4v11M7 10.5l5 5 5-5M5 20h14"/>',
        'tekst'    => '<path d="M4 6h16M4 12h10M4 18h13"/>',
        'vergroot' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M8 11h6M11 8v6"/>',
        'zoom'     => '<circle cx="10" cy="10" r="7"/><path d="M15 15l6 6M7 10h6"/><path class="sfp-ig-plus" d="M10 7v6"/>',
        'link'     => '<path d="M10 13a5 5 0 007.5.5l3-3a5 5 0 00-7-7l-1.7 1.7M14 11a5 5 0 00-7.5-.5l-3 3a5 5 0 007 7l1.7-1.7"/>',
        'citaat'   => '<path d="M10 11H6a1 1 0 01-1-1V7a1 1 0 011-1h3a1 1 0 011 1v6c0 2.5-1.5 4-4 5M19 11h-4a1 1 0 01-1-1V7a1 1 0 011-1h3a1 1 0 011 1v6c0 2.5-1.5 4-4 5"/>',
        'code'     => '<path d="M16 18l6-6-6-6M8 6l-6 6 6 6"/>',
        'sluit'    => '<path d="M5 5l14 14M19 5L5 19"/>',
        'open'     => '<path d="M4 10V4h6m4 0h6v6m0 4v6h-6m-4 0H4v-6"/>',
        'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3.5 7l8.5 6 8.5-6"/>',
        'kopieer'  => '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 01-1-1V4a1 1 0 011-1h10a1 1 0 011 1v1"/>',
    );
    if ( ! isset( $paden[ $naam ] ) ) {
        return '';
    }
    return '<svg class="sfp-ig-icoon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paden[ $naam ] . '</svg>';
}

/**
 * Het taalattribuut voor een publicatie in een andere taal dan de site.
 *
 * @param  string $taal nl, en of pt.
 * @return string
 */
function sfp_page_config_infographic_lang_attr( $taal ) {
    $codes = array(
        'nl' => 'nl',
        'en' => 'en-GB',
        'pt' => 'pt-BR',
    );
    if ( ! isset( $codes[ $taal ] ) || sfp_page_config_infographic_sitetaal() === $taal ) {
        return '';
    }
    return ' lang="' . esc_attr( $codes[ $taal ] ) . '"';
}

/* =========================================================================
 * Het archief
 * ====================================================================== */

/**
 * Eén kaart in het archief: het hele vlak is één link naar de vaste pagina.
 *
 * @param  array $ig Gegevens van één publicatie.
 * @return string
 */
function sfp_page_config_infographic_kaart( array $ig ) {
    $t    = function ( $sleutel ) use ( $ig ) {
        return sfp_page_config_infographic_tekst( $sleutel, $ig['taal'] );
    };
    $pijl = '' !== $ig['pijl'] ? $ig['pijl'] : $t( 'bekijk' );
    // De plek van de spreker in de illustratie (procent vanaf links). De opmaak rekent
    // daaruit de punt van de ballon, los van de lengte van de uitspraak en de schermbreedte.
    $spreker = '' !== $ig['punt'];
    $punt    = $spreker ? ' style="--sfp-ig-spreker:' . (int) $ig['punt'] . '"' : '';

    // Altijd een scène-element, ook leeg: de vier rijen van het raster blijven dan gelijk.
    $scene = '<div class="sfp-ig-kaart__scene"></div>';
    if ( '' !== $ig['uitspraak'] || '' !== $ig['kaartbeeld'] ) {
        $scene = '<div class="sfp-ig-kaart__scene">'
            . ( '' !== $ig['uitspraak'] ? '<p class="sfp-ig-kaart__ballon">' . esc_html( $ig['uitspraak'] ) . '</p>' : '' )
            . ( '' !== $ig['kaartbeeld'] ? '<div class="sfp-ig-kaart__beeld">' . $ig['kaartbeeld'] . '</div>' : '' )
            . '</div>';
    }

    return '<a class="sfp-ig-kaart' . ( $spreker ? ' sfp-ig-kaart--spreker' : '' ) . '" id="ig-' . esc_attr( $ig['slug'] ) . '" href="' . esc_url( $ig['url'] ) . '"' . $punt . '>'
        . $scene
        . '<div class="sfp-ig-kaart__tekst">'
        // Semantisch een H2, in de maat van een H3 (branding.md, Groottes: kaarttitel).
        . '<h2 class="sfp-ig-kaart__titel">' . sfp_page_config_infographic_afbreken( $ig['titel'] ) . '</h2>'
        . '<p class="sfp-ig-kaart__uitleg">' . esc_html( $ig['toelichting'] ) . '</p>'
        . '<p class="sfp-ig-kaart__actie"><span class="sfp-ig-pijl">' . esc_html( $pijl ) . ' ' . sfp_page_config_infographic_icoon( 'rechts' ) . '</span></p>'
        . '</div>'
        . '</a>';
}

/**
 * Een titel met afbreekplekken: de redactie typt een verticale streep (|) op
 * de plek waar een lang woord mag afbreken. Koppen breken niet vanzelf af
 * (branding.md, Leesbreedte en afbreken).
 *
 * @param  string $titel Titel.
 * @return string        Veilige HTML.
 */
function sfp_page_config_infographic_afbreken( $titel ) {
    return str_replace( array( '|', "\xC2\xAD" ), '&shy;', esc_html( $titel ) );
}

/**
 * Het archief: titel, kernzin, de kaarten en de vraag over hergebruik.
 *
 * @param  array[] $items Gegevens per publicatie, in de volgorde van het archief.
 * @param  string  $taal  Taal van dit archief.
 * @return string
 */
function sfp_page_config_infographic_render_archief( array $items, $taal = '' ) {
    $taal   = '' === $taal ? sfp_page_config_infographic_sitetaal() : $taal;
    $t      = function ( $sleutel ) use ( $taal ) {
        return sfp_page_config_infographic_tekst( $sleutel, $taal );
    };
    $aantal = count( $items );
    $vorm   = 0 === $aantal ? 'leeg' : ( 1 === $aantal ? 'een' : 'meer' );

    $html = '<div class="sfp-ig sfp-ig--archief sfp-ig--' . $vorm . '"' . sfp_page_config_infographic_lang_attr( $taal ) . '><div class="sfp-ig__binnen" id="sfp-ig-top">'
        . '<h1 class="sfp-ig__h1 sfp-ig__h1--archief">' . esc_html( $t( 'titel' ) ) . '</h1>'
        . '<p class="sfp-ig__kernzin">' . esc_html( $t( 'kernzin' ) ) . '</p>';

    if ( 0 === $aantal ) {
        return $html . '<p class="sfp-ig__leeg">' . esc_html( $t( 'leeg' ) ) . '</p></div></div>';
    }

    $html .= '<div class="sfp-ig-rek">';
    foreach ( $items as $ig ) {
        $html .= sfp_page_config_infographic_kaart( $ig );
    }
    $html .= '</div>';

    // De vraag over hergebruik. De voorbeeldlink opent een infographic met een
    // volledig beeld, met de insluitcode uitgeklapt; zonder zo'n infographic geen link.
    $voorbeeld = '';
    foreach ( $items as $ig ) {
        if ( '' !== $ig['beeld']['url'] ) {
            $voorbeeld = $ig['url'] . '#delen-insluitcode';
            break;
        }
    }
    $html .= '<details class="sfp-ig-uitklap sfp-ig-hergebruik"><summary>' . sfp_page_config_infographic_icoon( 'omlaag' ) . '<span>' . esc_html( $t( 'hergebruik_vraag' ) ) . '</span></summary>'
        . '<p>' . esc_html( $t( 'hergebruik_tekst' ) ) . '</p>'
        . ( '' !== $voorbeeld ? '<p><a class="sfp-ig-pijl" href="' . esc_url( $voorbeeld ) . '">' . esc_html( $t( 'hergebruik_link' ) ) . ' ' . sfp_page_config_infographic_icoon( 'rechts' ) . '</a></p>' : '' )
        . '</details>';

    if ( $aantal > 1 ) {
        $html .= '<p class="sfp-ig-boven"><a class="sfp-ig-kort" href="#sfp-ig-top">' . sfp_page_config_infographic_icoon( 'omhoog' ) . '<span>' . esc_html( $t( 'boven' ) ) . '</span></a></p>';
    }

    return $html . '</div></div>';
}

/* =========================================================================
 * De zelfstandige pagina
 * ====================================================================== */

/**
 * De bronvermelding: "Merknaam • Titel".
 *
 * @param  array $ig Gegevens.
 * @return string
 */
function sfp_page_config_infographic_bron( array $ig ) {
    return $ig['merk'] . ' • ' . $ig['titel'];
}

/**
 * De insluitcode: het volledige, meeschalende beeld met eronder een
 * zichtbare, klikbare bronlink. Werkt zonder account, plugin, script of
 * stijlen van de bronsite; de link staat buiten het beeld en blijft staan
 * als het beeld niet laadt. Het beeldadres is het stabiele adres.
 *
 * @param  array $ig Gegevens.
 * @return string    HTML, of '' zonder volledig beeld.
 */
function sfp_page_config_infographic_insluitcode( array $ig ) {
    if ( '' === $ig['beeld']['url'] ) {
        return '';
    }
    $maat = $ig['beeld']['breedte'] && $ig['beeld']['hoogte'] ? ' width="' . (int) $ig['beeld']['breedte'] . '" height="' . (int) $ig['beeld']['hoogte'] . '"' : '';
    return '<figure style="margin:0">' . "\n"
        . '<img src="' . esc_url( $ig['beeld']['vast'] ) . '" alt="' . esc_attr( $ig['beeld']['alt'] ) . '"' . $maat . ' loading="lazy" style="display:block;max-width:100%;height:auto">' . "\n"
        . '<figcaption><a href="' . esc_url( $ig['url'] ) . '">' . esc_html( sfp_page_config_infographic_bron( $ig ) ) . '</a></figcaption>' . "\n"
        . '</figure>';
}

/**
 * Het deelvenster: drie uitklapregels, elk met de exacte inhoud en een
 * kopieerknop. Zonder script staat het blok gewoon op de pagina.
 *
 * @param  array $ig Gegevens.
 * @return string
 */
function sfp_page_config_infographic_deelvenster( array $ig ) {
    $t    = function ( $sleutel ) use ( $ig ) {
        return sfp_page_config_infographic_tekst( $sleutel, $ig['taal'] );
    };
    $bron = sfp_page_config_infographic_bron( $ig );
    $code = sfp_page_config_infographic_insluitcode( $ig );
    $knop = function ( $soort ) use ( $t ) {
        return '<button type="button" class="sfp-ig-knop sfp-ig-kopieer" data-kopieer="' . esc_attr( $soort ) . '">' . sfp_page_config_infographic_icoon( 'kopieer' ) . '<span>' . esc_html( $t( 'kopieer' ) ) . '</span></button>';
    };
    $regel = function ( $soort, $icoon, $label, $inhoud ) use ( $knop ) {
        return '<details class="sfp-ig-deel__regel" name="sfp-ig-deel" data-deel="' . esc_attr( $soort ) . '">'
            . '<summary>' . sfp_page_config_infographic_icoon( $icoon ) . '<span>' . esc_html( $label ) . '</span>' . sfp_page_config_infographic_icoon( 'omlaag' ) . '</summary>'
            . '<div class="sfp-ig-deel__inhoud">' . $inhoud . $knop( $soort ) . '</div>'
            . '</details>';
    };

    $html = '<dialog class="sfp-ig-deel" id="sfp-ig-delen" aria-labelledby="sfp-ig-delen-titel"'
        . ' data-gekopieerd="' . esc_attr( $t( 'gekopieerd' ) ) . '" data-mislukt="' . esc_attr( $t( 'kopieer_mislukt' ) ) . '">'
        . '<div class="sfp-ig-deel__kop"><h2 id="sfp-ig-delen-titel">' . esc_html( $t( 'delen' ) ) . '</h2>'
        . '<button type="button" class="sfp-ig-deel__sluit" data-sluit aria-label="' . esc_attr( $t( 'sluiten' ) ) . '">' . sfp_page_config_infographic_icoon( 'sluit' ) . '</button></div>'
        . '<p class="sfp-ig-deel__titel">' . esc_html( $ig['titel'] ) . '</p>'
        . $regel( 'link', 'link', $t( 'kopieer_link' ), '<p class="sfp-ig-deel__staal" data-staal="link">' . esc_html( $ig['url'] ) . '</p>' )
        . $regel(
            'bron',
            'citaat',
            $t( 'kopieer_bron' ),
            '<p class="sfp-ig-deel__staal" data-staal="bron" data-html="' . esc_attr( '<a href="' . esc_url( $ig['url'] ) . '">' . esc_html( $bron ) . '</a>' ) . '">' . esc_html( $bron ) . '<br>' . esc_html( $ig['url'] ) . '</p>'
        );
    if ( '' !== $code ) {
        $html .= $regel(
            'insluitcode',
            'code',
            $t( 'kopieer_code' ),
            '<pre class="sfp-ig-deel__staal sfp-ig-deel__code" data-staal="insluitcode" tabindex="0"><code>' . esc_html( $code ) . '</code></pre>'
            . '<p class="sfp-ig-deel__voorbeeld"><strong>' . esc_html( $t( 'bronlink_voorbeeld' ) ) . '</strong><span>' . esc_html( $bron ) . '</span></p>'
        );
    }
    return $html . '<p class="sfp-ig-deel__melding" role="status" aria-live="polite"></p></dialog>';
}

/**
 * De knop Pdf. Hij opent het formulier waarmee de bezoeker de
 * downloadbestanden per e-mail aanvraagt (includes/infographic-download.php);
 * de pagina zelf bevat geen downloadlink. Zonder bestanden, of met de
 * downloads uit, geen knop.
 *
 * @param  array $ig Gegevens.
 * @return string
 */
function sfp_page_config_infographic_pdfknop( array $ig ) {
    if ( empty( $ig['pdf'] ) ) {
        return '';
    }
    // Een link naar het formulier: zonder script springt hij ernaartoe, met script opent het venster.
    return '<a class="sfp-ig-knop" href="#sfp-ig-pdf" role="button" data-sfp-ig-pdf aria-haspopup="dialog" aria-controls="sfp-ig-pdf">'
        . sfp_page_config_infographic_icoon( 'download' ) . '<span>' . esc_html( sfp_page_config_infographic_tekst( 'pdf', $ig['taal'] ) ) . '</span></a>';
}

/**
 * De zelfstandige pagina van één infographic.
 *
 * @param  array  $ig       Gegevens.
 * @param  string $uitkomst Uitkomst van een downloadaanvraag (?pdf=...), of ''.
 * @return string
 */
function sfp_page_config_infographic_render_pagina( array $ig, $uitkomst = '' ) {
    $t          = function ( $sleutel ) use ( $ig ) {
        return sfp_page_config_infographic_tekst( $sleutel, $ig['taal'] );
    };
    $met_beeld  = '' !== $ig['beeld']['url'];
    $met_tekst  = '' !== $ig['tekstversie'];
    $venster_id = 'sfp-ig-venster-' . (int) $ig['id'];

    // De teruglink: naar het archief in dezelfde taal, bij de gekozen kaart.
    $html = '<div class="sfp-ig sfp-ig--pagina"' . sfp_page_config_infographic_lang_attr( $ig['taal'] ) . '><div class="sfp-ig__binnen" id="sfp-ig-top">'
        . '<p class="sfp-ig__terug"><a href="' . esc_url( $ig['archief'] . '#ig-' . $ig['slug'] ) . '">' . sfp_page_config_infographic_icoon( 'links' ) . '<span>' . esc_html( $t( 'alle' ) ) . '</span></a></p>'
        . '<div class="sfp-ig-detail' . ( $met_beeld ? '' : ' sfp-ig-detail--zonder-beeld' ) . '">';

    // Links: de introductie met de acties.
    // Delen is een link naar het deelblok: zonder script springt hij ernaartoe, met script opent het venster.
    $acties = '<a class="sfp-ig-knop" href="#sfp-ig-delen" role="button" data-sfp-ig-delen aria-haspopup="dialog" aria-controls="sfp-ig-delen">' . sfp_page_config_infographic_icoon( 'delen' ) . '<span>' . esc_html( $t( 'delen' ) ) . '</span></a>'
        . sfp_page_config_infographic_pdfknop( $ig );
    $html  .= '<div class="sfp-ig-lead">'
        . '<h1 class="sfp-ig__h1 sfp-ig__h1--pagina">' . sfp_page_config_infographic_afbreken( $ig['h1'] ) . '</h1>'
        . ( '' !== $ig['intro'] ? '<p class="sfp-ig-lead__intro">' . esc_html( $ig['intro'] ) . '</p>' : '' )
        . '<div class="sfp-ig-acties">' . $acties . '</div>'
        . ( $met_tekst && $met_beeld ? '<a class="sfp-ig-kort sfp-ig-lead__tekst" href="#sfp-ig-tekst" data-sfp-ig-tekst>' . sfp_page_config_infographic_icoon( 'tekst' ) . '<span>' . esc_html( $t( 'lees_kort' ) ) . '</span></a>' : '' )
        . '</div>';

    // Rechts: het volledige beeld, het onderschrift, de tekstversie en het artikel.
    $html .= '<div class="sfp-ig-inhoud">';
    if ( $met_beeld ) {
        $html .= '<figure class="sfp-ig-figuur"><div class="sfp-ig-blad">'
            . '<a class="sfp-ig-vergroot" href="' . esc_url( $ig['beeld']['url'] ) . '" data-sfp-ig-venster="' . esc_attr( $venster_id ) . '" aria-label="' . esc_attr( $t( 'vergroot' ) ) . '">'
            . $ig['beeld']['html']
            . '<span class="sfp-ig-vergroot__glas">' . sfp_page_config_infographic_icoon( 'vergroot' ) . '</span></a></div>'
            . ( '' !== $ig['onderschrift'] ? '<figcaption><sup>' . esc_html( $ig['onderschrift'] ) . '</sup></figcaption>' : '' )
            . '</figure>';
    }
    $html .= '<div class="sfp-ig-lezen">';
    if ( $met_tekst ) {
        // Zonder beeld is de tekstversie de inhoud van de pagina en staat hij open.
        $html .= '<details class="sfp-ig-uitklap sfp-ig-tekst" id="sfp-ig-tekst"' . ( $met_beeld ? '' : ' open' ) . '><summary>' . sfp_page_config_infographic_icoon( 'omlaag' ) . '<span>' . esc_html( $t( 'lees_lang' ) ) . '</span></summary>'
            . '<div class="sfp-ig-tekst__inhoud">' . $ig['tekstversie'] . '</div></details>';
    }
    if ( '' !== $ig['artikel']['url'] ) {
        $html .= '<a class="sfp-ig-artikel" href="' . esc_url( $ig['artikel']['url'] ) . '"><strong>' . esc_html( $ig['artikel']['vraag'] ) . '</strong>'
            . '<span class="sfp-ig-pijl">' . esc_html( $t( 'artikel_link' ) ) . ' ' . sfp_page_config_infographic_icoon( 'rechts' ) . '</span></a>';
    }
    $html .= '<p class="sfp-ig-boven"><a class="sfp-ig-kort" href="#sfp-ig-top">' . sfp_page_config_infographic_icoon( 'omhoog' ) . '<span>' . esc_html( $t( 'boven' ) ) . '</span></a></p>'
        . '</div></div></div></div>';

    $html .= sfp_page_config_infographic_deelvenster( $ig );
    if ( function_exists( 'sfp_page_config_infographic_download_formulier' ) ) {
        $html .= sfp_page_config_infographic_download_formulier( $ig, $uitkomst );
    }
    if ( $met_beeld ) {
        // Op de eigen pagina staat de tekstversie al onder het beeld: het venster toont alleen het beeld.
        $html .= sfp_page_config_infographic_venster( $ig, false );
    }
    return $html . '</div>';
}

/* =========================================================================
 * Het venster met de volledige infographic
 * ====================================================================== */

/**
 * Houdt bij welke vensters al op de pagina staan. Geeft true als dit het
 * eerste venster voor deze publicatie is.
 *
 * @param  int  $id  Publicatie; 0 met $wis om opnieuw te beginnen (tests).
 * @param  bool $wis True om de lijst te legen.
 * @return bool
 */
function sfp_page_config_infographic_venster_nieuw( $id, $wis = false ) {
    static $geplaatst = array();
    if ( $wis ) {
        $geplaatst = array();
        return true;
    }
    if ( isset( $geplaatst[ $id ] ) ) {
        return false;
    }
    $geplaatst[ $id ] = true;
    return true;
}

/**
 * Het venster: titel en sluitknop blijven in beeld, het beeld laadt pas bij
 * openen, vergroten laat de bezoeker in beide richtingen bewegen. Met de
 * tekstversie erbij (in een artikel) wisselt de bezoeker tussen beeld en
 * tekst; bij een laadfout verschijnt de tekst vanzelf.
 *
 * Eén venster per publicatie per pagina, ook als de kaart er twee keer staat.
 *
 * @param  array $ig        Gegevens.
 * @param  bool  $met_tekst Met de tekstversie in het venster.
 * @return string
 */
function sfp_page_config_infographic_venster( array $ig, $met_tekst = true ) {
    if ( '' === $ig['beeld']['url'] || ! sfp_page_config_infographic_venster_nieuw( (int) $ig['id'] ) ) {
        return '';
    }
    $t                      = function ( $sleutel ) use ( $ig ) {
        return sfp_page_config_infographic_tekst( $sleutel, $ig['taal'] );
    };
    $met_tekst              = $met_tekst && '' !== $ig['tekstversie'];
    $maat                   = $ig['beeld']['breedte'] && $ig['beeld']['hoogte'] ? ' width="' . (int) $ig['beeld']['breedte'] . '" height="' . (int) $ig['beeld']['hoogte'] . '"' : '';

    return '<dialog class="sfp-ig-venster' . ( $met_tekst ? '' : ' sfp-ig-venster--groot' ) . '" id="sfp-ig-venster-' . (int) $ig['id'] . '" aria-label="' . esc_attr( $ig['titel'] ) . '" data-beeld="' . esc_url( $ig['beeld']['url'] ) . '"' . sfp_page_config_infographic_lang_attr( $ig['taal'] ) . '>'
        . '<div class="sfp-ig-venster__balk">'
        . '<strong class="sfp-ig-venster__titel">' . esc_html( $ig['titel'] ) . '</strong>'
        . ( $met_tekst ? '<button type="button" class="sfp-ig-venster__wissel" data-tekst="' . esc_attr( $t( 'tekstversie' ) ) . '" data-beeld="' . esc_attr( $t( 'infographic' ) ) . '">' . esc_html( $t( 'tekstversie' ) ) . '</button>' : '' )
        . '<button type="button" class="sfp-ig-venster__zoom" aria-pressed="false" aria-label="' . esc_attr( $t( 'groter' ) ) . '" title="' . esc_attr( $t( 'groter' ) ) . '" data-groter="' . esc_attr( $t( 'groter' ) ) . '" data-kleiner="' . esc_attr( $t( 'kleiner' ) ) . '">' . sfp_page_config_infographic_icoon( 'zoom' ) . '</button>'
        . '<button type="button" class="sfp-ig-venster__sluit" data-sluit>' . sfp_page_config_infographic_icoon( 'sluit' ) . '<span>' . esc_html( $t( 'sluiten' ) ) . '</span></button>'
        . '</div>'
        . '<div class="sfp-ig-venster__ruit" tabindex="0" role="region" aria-label="' . esc_attr( $t( 'venster_regio' ) ) . '">'
        . '<div class="sfp-ig-venster__blad"><img alt="' . esc_attr( $ig['beeld']['alt'] ) . '"' . $maat . ' decoding="async"></div>'
        . ( $met_tekst ? '<section class="sfp-ig-venster__tekst sfp-ig-tekst__inhoud" hidden><p class="sfp-ig-venster__kop"><strong>' . esc_html( $ig['titel'] ) . '</strong></p>' . $ig['tekstversie'] . '</section>' : '' )
        . '</div></dialog>';
}

/* =========================================================================
 * Het blok Infographic in een artikel
 * ====================================================================== */

add_filter( 'sfp_page_config_blokken_extra', 'sfp_page_config_infographic_blok' );

/**
 * Het blok: de redacteur kiest één gepubliceerde infographic. Het blok
 * bewaart alleen de verwijzing; beeld, uitspraak, actietekst, volledige
 * afbeelding, alt-tekst en tekstversie komen bij elke weergave uit de
 * publicatie, zodat een wijziging overal doorwerkt.
 *
 * @param  array $alle Blokken.
 * @return array
 */
function sfp_page_config_infographic_blok( $alle ) {
    if ( ! function_exists( 'sfp_page_config_infographic_aan' ) || ! sfp_page_config_infographic_aan() ) {
        return $alle;
    }
    $alle['sfp/infographic'] = array(
        'title'        => 'Infographic',
        'description'  => 'Een compacte kaart die een infographic boven het artikel opent, met vergroten en tekstversie. Je kiest een gepubliceerde infographic; de kaart vult zichzelf.',
        'icon'         => 'format-image',
        'css'          => 'infographic-kaart',
        'zonder_basis' => true,
        'attributes'   => array(
            'infographic' => array(
                'type'    => 'integer',
                'default' => 0,
            ),
        ),
        'render'       => 'sfp_page_config_render_infographic_blok',
    );
    return $alle;
}

/**
 * De kaart in een artikel. Links de kleine scène, rechts het label, de
 * uitspraak (of de titel) en de actie. Het hele vlak is één link naar de
 * zelfstandige pagina; met script opent hij het venster boven het artikel.
 *
 * Een ingetrokken publicatie (concept, prullenbak, met wachtwoord) toont
 * niets: geen kaart, geen kapotte link en geen conceptinhoud.
 *
 * @param  array $attrs Attributen.
 * @return string
 */
function sfp_page_config_render_infographic_blok( $attrs ) {
    $id   = isset( $attrs['infographic'] ) ? (int) $attrs['infographic'] : 0;
    $post = $id ? get_post( $id ) : null;
    if ( ! function_exists( 'sfp_page_config_infographic_openbaar' ) || ! sfp_page_config_infographic_aan() || ! sfp_page_config_infographic_openbaar( $post ) ) {
        return '';
    }
    $ig = sfp_page_config_infographic_gegevens( $post );
    sfp_page_config_infographic_js_nodig( true );
    return sfp_page_config_blokken_css_vangnet( 'sfp/infographic' ) . sfp_page_config_infographic_blokkaart( $ig, sfp_page_config_blok_omhulling( array( 'sfp-ig-art' ) ) );
}

/**
 * De HTML van de kaart in een artikel, met het venster erachter.
 *
 * @param  array  $ig        Gegevens.
 * @param  string $omhulling Attributen van het buitenste element.
 * @return string
 */
function sfp_page_config_infographic_blokkaart( array $ig, $omhulling = 'class="sfp-ig-art"' ) {
    $t        = function ( $sleutel ) use ( $ig ) {
        return sfp_page_config_infographic_tekst( $sleutel, $ig['taal'] );
    };
    $pijl     = '' !== $ig['pijl'] ? $ig['pijl'] : $t( 'bekijk' );
    $regel    = '' !== $ig['uitspraak'] ? $ig['uitspraak'] : $ig['titel'];
    $venster  = sfp_page_config_infographic_venster( $ig, true );
    $doel     = '' !== $ig['beeld']['url'] ? ' data-sfp-ig-venster="sfp-ig-venster-' . (int) $ig['id'] . '" aria-haspopup="dialog"' : '';

    return '<div ' . $omhulling . sfp_page_config_infographic_lang_attr( $ig['taal'] ) . '>'
        . '<a class="sfp-ig-art__kaart' . ( '' === $ig['kaartbeeld'] ? ' sfp-ig-art__kaart--zonder-beeld' : '' ) . '" href="' . esc_url( $ig['url'] ) . '"' . $doel . '>'
        . ( '' !== $ig['kaartbeeld'] ? '<span class="sfp-ig-art__beeld">' . $ig['kaartbeeld'] . '</span>' : '' )
        . '<span class="sfp-ig-art__tekst">'
        . '<span class="sfp-ig-art__label">' . esc_html( $t( 'infographic' ) ) . '</span>'
        . '<span class="sfp-ig-art__regel">' . esc_html( $regel ) . '</span>'
        . '<span class="sfp-ig-art__actie">' . esc_html( $pijl ) . sfp_page_config_infographic_icoon( 'open' ) . '</span>'
        . '</span></a>'
        . $venster
        . '</div>';
}

/* =========================================================================
 * Het blok in de editor
 * ====================================================================== */

add_action( 'enqueue_block_editor_assets', 'sfp_page_config_infographic_editor_data', 20 );

/**
 * De keuzelijst voor het blok: alleen gepubliceerde infographics, die in de
 * taal van de site eerst.
 */
function sfp_page_config_infographic_editor_data() {
    if ( ! function_exists( 'sfp_page_config_infographic_aan' ) || ! sfp_page_config_infographic_aan() || ! wp_script_is( 'sfp-blokken-editor', 'registered' ) ) {
        return;
    }
    $site  = sfp_page_config_infographic_sitetaal();
    $lijst = array();
    foreach ( sfp_page_config_infographic_lijst() as $post ) {
        $taal    = sfp_page_config_infographic_taal( $post->ID );
        $lijst[] = array(
            'id'    => (int) $post->ID,
            'titel' => trim( wp_strip_all_tags( get_the_title( $post ) ) ),
            'taal'  => $taal,
            'eigen' => $taal === $site,
        );
    }
    usort(
        $lijst,
        function ( $a, $b ) {
            return (int) $b['eigen'] - (int) $a['eigen'];
        }
    );
    wp_add_inline_script(
        'sfp-blokken-editor',
        'window.sfpInfographics=' . wp_json_encode(
            array(
                'lijst'  => $lijst,
                'beheer' => admin_url( 'edit.php?post_type=infographic' ),
            )
        ) . ';',
        'before'
    );
}
