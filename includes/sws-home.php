<?php
/**
 * SwS: alleen de vaste homepage en de bijbehorende coachingpagina.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bepaal welke vaste SwS-pagina wordt weergegeven.
 */
function sfp_page_config_sws_pagina() {
    if ( is_admin() || ! is_page() || ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'speakwithsteve.com', 'www.speakwithsteve.com' ), true ) ) {
        return '';
    }
    if ( is_front_page() && is_page( 377 ) ) {
        return 'home';
    }
    return is_page( 'presentation-coaching' ) ? 'compare' : '';
}

/**
 * Laad de stijlen en scripts van de huidige SwS-pagina.
 */
function sfp_page_config_sws_assets() {
    $pagina = sfp_page_config_sws_pagina();
    if ( ! $pagina ) {
        return;
    }
    $pad = SFP_PAGE_CONFIG_URL . 'assets/blokken/sws-';
    sfp_page_config_css_inline( 'sfp-sws-' . $pagina, 'sws-' . $pagina . '.css' );
    wp_enqueue_script( 'sfp-sws', $pad . $pagina . '.js', array(), SFP_PAGE_CONFIG_VERSION, true );
    if ( 'home' === $pagina ) {
        wp_localize_script(
            'sfp-sws',
            'sfpSws',
            array(
                'previous' => sfp_page_config_tekst( 'archief_vorige' ),
                'next'     => sfp_page_config_tekst( 'archief_volgende' ),
                'readLess' => sfp_page_config_tekst( 'verhaal_minder' ),
            )
        );
        sfp_page_config_css_inline( 'sfp-sws-opening', 'sws-opening.css' );
        sfp_page_config_css_inline( 'sfp-sws-ontwerp5', 'sws-ontwerp5.css' );
        sfp_page_config_css_inline( 'sfp-sws-formulier', 'sws-formulier.css' );
        wp_enqueue_script( 'sfp-sws-ontwerp5', $pad . 'ontwerp5.js', array( 'sfp-sws' ), SFP_PAGE_CONFIG_VERSION, true );
    }
}
add_action( 'wp_enqueue_scripts', 'sfp_page_config_sws_assets', 30 );

/**
 * Gebruik hetzelfde doel voor de zichtbare link en de kliklaag van de eerste kaart.
 *
 * @param string $html HTML van de kaart.
 */
function sfp_page_config_sws_kaart( $html ) {
    if ( ! str_contains( $html, '/presentation-coaching/#packages' ) || 'home' !== sfp_page_config_sws_pagina() ) {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor( $html );
    while ( $tags->next_tag( 'a' ) ) {
        $url = $tags->get_attribute( 'href' );
        if ( in_array( $url, array( '/presentation-coaching/#packages', home_url( '/presentation-coaching/#packages' ) ), true ) ) {
            $tags->set_attribute( 'href', str_replace( '#packages', '#compare', $url ) );
        }
    }
    return $tags->get_updated_html();
}
add_filter( 'render_block_sfp/kaart', 'sfp_page_config_sws_kaart' );

/**
 * Verwijder alleen de dubbele paginatitel op afbeeldingen van de homepage.
 * Alternatieve teksten, eigen beeldtitels en links blijven intact.
 *
 * @param string $html Gerenderde inhoud van de pagina.
 * @return string Inhoud zonder herhaalde paginatitel op afbeeldingen.
 */
function sfp_page_config_sws_beeldtitels( $html ) {
    if ( ! str_contains( $html, 'title=' ) || 'home' !== sfp_page_config_sws_pagina()
        || 377 !== get_the_ID() || wp_is_json_request() ) {
        return $html;
    }
    $titel = get_the_title( 377 );
    if ( '' === $titel ) {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor( $html );
    while ( $tags->next_tag() ) {
        if ( in_array( $tags->get_tag(), array( 'IMG', 'PICTURE' ), true ) && $titel === $tags->get_attribute( 'title' ) ) {
            $tags->remove_attribute( 'title' );
        }
    }
    return $tags->get_updated_html();
}
add_filter( 'the_content', 'sfp_page_config_sws_beeldtitels', 999 );
