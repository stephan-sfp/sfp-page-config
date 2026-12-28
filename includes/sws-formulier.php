<?php
/**
 * Weergave van het bestaande contactformulier op de SwS-voorpagina.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gebruik de actuele veldnaam en de werkelijke ID, ook bij een dynamische textarea-ID.
 * Laat de telefoonwidget en de foutmeldingen op hun oorspronkelijke plaats.
 *
 * @param array $delen Veld met de omringende SureForms-wrapper.
 * @return string
 */
function sfp_page_config_sws_veldnaam( $delen ) {
    $veld = $delen[2];
    if ( ! preg_match( '/\sid="([^"]+)"/', $veld, $id )
        || ! preg_match( '/\splaceholder="([^"]+)"/', $veld, $naam )
        || ! preg_match( '/\sclass="[^"]*\bsrfm-input-common\b/', $veld )
        || ! preg_match( '/\sname="srfm-[^"]+-(voornaam|achternaam|email|telefoon|bericht)"/', $veld, $soort ) ) {
        return $delen[0];
    }
    $label = html_entity_decode( $naam[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
    if ( 'telefoon' === $soort[1] && str_contains( $veld, 'data-required="false"' ) ) {
        $label = sfp_page_config_tekst( 'sws_telefoon' );
    }
    if ( '' === trim( $label ) ) {
        return $delen[0];
    }
    return '<label class="sfp-sws-veldnaam" for="' . esc_attr( $id[1] ) . '">' . esc_html( $label ) . '</label>'
        . $delen[1] . str_replace( $naam[0], '', $veld );
}

/**
 * Wijzig alleen de gerenderde weergave van het Gutenberg-blok met formulier 441.
 *
 * @param string $html  Uitvoer inclusief de bestaande terugvalregel.
 * @param array  $blok Geparseerd blok.
 * @return string
 */
function sfp_page_config_sws_formulier( $html, $blok ) {
    if ( 441 !== (int) ( $blok['attrs']['id'] ?? 0 ) || ! str_contains( $html, 'id="srfm-form-441"' )
        || wp_is_json_request() || 'home' !== sfp_page_config_sws_pagina() ) {
        return $html;
    }

    if ( ! str_contains( $html, 'sfp-sws-veldnaam' ) && ! preg_match( '/<label\b[^>]*\bfor="srfm-/', $html ) ) {
        $met_labels = preg_replace_callback(
            '~(<div\s+class="srfm-block-wrap"\s*>\s*)(<(?:input|textarea)\b[^>]*>)~i',
            'sfp_page_config_sws_veldnaam',
            $html
        );
        if ( null !== $met_labels ) {
            $html = $met_labels;
        }
    }

    // Laat de echte knop, de laadindicator, validatie en de verzending intact.
    $knop = sfp_page_config_tekst( 'sws_verzend' );
    if ( '' !== trim( $knop ) ) {
        $html = preg_replace_callback(
            '~(<div\s+class="srfm-submit-wrap"\s*>)[^<]+(?=<div\s+class="srfm-loader")~',
            static function ( $delen ) use ( $knop ) {
                return $delen[1] . esc_html( $knop );
            },
            $html,
            1
        ) ?? $html;
    }

    // Volg het ingestelde telefoonnummer. Behoud de belkoppeling en de afgeschermde mailkoppeling.
    return preg_replace_callback(
        '~(<p class="sfp-form-fallback">[^<]*<a href="tel:\+31(\d{2})(\d{3})(\d{4})">)[^<]*(</a>)~',
        static function ( $delen ) {
            return $delen[1] . '+31 ' . $delen[2] . ' ' . $delen[3] . ' ' . $delen[4] . $delen[5];
        },
        $html,
        1
    ) ?? $html;
}
add_filter( 'render_block_srfm/form', 'sfp_page_config_sws_formulier', 30, 2 );

/**
 * Verplaats de bestaande contactregel naar de onderkant van de boekingskaart.
 *
 * Tabs rendert zijn kinderen opnieuw. Gebruik daarom alleen de uiteindelijke
 * sectie, zonder tussentijdse opslag of hergeneratie van de afgeschermde mail.
 *
 * @param string $html Gerenderde sectie met beide panelen en de losse mailregel.
 * @param array  $blok Geparseerd sectieblok.
 * @return string
 */
function sfp_page_config_sws_contactregel( $html, $blok ) {
    if ( 'discovery-call' !== ( $blok['attrs']['anker'] ?? '' ) || wp_is_json_request() || 'home' !== sfp_page_config_sws_pagina() ) {
        return $html;
    }

    $paneel  = '<div class="sfp-tabpaneel" role="tabpanel"';
    $panelen = explode( $paneel, $html );
    if ( 3 !== count( $panelen ) || ! str_contains( $panelen[0], 'id="discovery-call"' )
        || ! preg_match( '~<div [^>]*class="sfp-tabs(?: [^"]*)?"~', $panelen[0] )
        || ! str_contains( $panelen[1], 'latepoint' ) || ! str_contains( $panelen[2], 'id="srfm-form-441"' )
        || 1 !== substr_count( $html, '<p class="sfp-form-fallback">' ) ) {
        return $html;
    }

    // Verwacht na de contactregel de sluitingen van paneel, tabs, kolom en kolommen.
    // Laat bij een afwijkende opbouw de originele sectie volledig intact.
    $patroon = '~(?<regel><p class="sfp-form-fallback">[^<]*<a href="tel:\+[1-9][0-9]{6,14}">[^<]+</a>'
        . '[^<]*<a href="mailto:(?<mail>[^"]+)">[^<]+</a>[^<]*</p>)'
        . '(?<paneel>\s*</div>)(?<kolommen>(?:\s*</div>){3}\s*)'
        . '(?<los><p class="(?:wp-block-paragraph )?is-style-sfp-mailregel(?: wp-block-paragraph)?">[^<]*'
        . '<a href="mailto:(?<adres>[^"]+)">[^<]+</a>[^<]*</p>)?(?=\s*</div>\s*</section>)~';
    if ( ! preg_match( $patroon, $panelen[2], $delen ) ) {
        return $html;
    }

    $los = $delen['los'] ?? '';
    if ( '' !== $los && html_entity_decode( $delen['mail'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) === html_entity_decode( $delen['adres'], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) {
        $los = '';
    }
    $nieuw      = $delen['paneel'] . $delen['regel'] . $delen['kolommen'] . $los;
    $panelen[2] = str_replace( $delen[0], $nieuw, $panelen[2] );
    return implode( $paneel, $panelen );
}
add_filter( 'render_block_sfp/sectie', 'sfp_page_config_sws_contactregel', 30, 2 );
