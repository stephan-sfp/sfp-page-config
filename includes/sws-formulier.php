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
