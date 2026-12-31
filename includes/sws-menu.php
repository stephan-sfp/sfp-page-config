<?php
/**
 * De Astra-kopmenu's op de SwS-voorpagina, uitsluitend tijdens de weergave.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Herken de twee Astra-componenten en hun vaste kop op pagina 377.
 *
 * @param stdClass $args Argumenten van wp_nav_menu().
 * @return bool
 */
function sfp_page_config_sws_kopmenu( $args ) {
    $locatie = $args->theme_location ?? '';
    $id      = $args->menu_id ?? '';
    $desktop = 'primary' === $locatie && in_array( $id, array( 'ast-hf-menu-1', 'ast-hf-menu-1-sticky' ), true );
    $mobiel  = 'mobile_menu' === $locatie && 'ast-hf-mobile-menu' === $id;

    return ( $desktop || $mobiel ) && 'home' === sfp_page_config_sws_pagina();
}

/**
 * Maak een tijdelijke sectielink met dezelfde objectvorm als het boekitem.
 *
 * @param WP_Post $boek  Bestaand menu-item.
 * @param int     $id    Uniek negatief nummer binnen de weergave.
 * @param string  $anker Fragment op de voorpagina.
 * @param string  $naam  Linktekst.
 * @return WP_Post
 */
function sfp_page_config_sws_sectielink( $boek, $id, $anker, $naam ) {
    $link                        = clone $boek;
    $link->ID                    = $id;
    $link->db_id                 = $id;
    $link->object_id             = 0;
    $link->object                = 'custom';
    $link->type                  = 'custom';
    $link->type_label            = $naam;
    $link->title                 = esc_html( $naam );
    $link->url                   = $anker;
    $link->attr_title            = '';
    $link->target                = '';
    $link->xfn                   = '';
    $link->description           = '';
    $link->current               = false;
    $link->current_item_ancestor = false;
    $link->current_item_parent   = false;
    $link->classes               = array( 'menu-item', 'menu-item-type-custom', 'menu-item-object-custom', 'sws-sectielink' );
    return $link;
}

/**
 * Bewaar de lokale bestemmingen en voeg de twee secties rond het boek in.
 *
 * @param WP_Post[] $items Menu-items in weergavevolgorde.
 * @param stdClass  $args  Argumenten van de huidige wp_nav_menu()-aanroep.
 * @return WP_Post[]
 */
function sfp_page_config_sws_menu( $items, $args ) {
    if ( ! sfp_page_config_sws_kopmenu( $args ) || empty( $items ) || isset( $args->sfp_sws_namen ) ) {
        return $items;
    }

    static $id = -37700;
    $coaching  = home_url( '/presentation-coaching/' );
    $boek      = home_url( '/faster-method/' );
    $bestaand  = array();
    $doelen    = array();
    foreach ( $items as $item ) {
        $url = $item->url ?? '';
        if ( in_array( $url, array( $coaching, $boek ), true ) ) {
            // Laat een gewijzigde of dubbelzinnige menustructuur ongemoeid.
            if ( ! empty( $item->menu_item_parent ) || isset( $doelen[ $url ] ) ) {
                return $items;
            }
            $doelen[ $url ] = $item;
        }
        foreach ( array( '#about', '#faq' ) as $anker ) {
            if ( in_array( $url, array( $anker, '/' . $anker, home_url( '/' . $anker ) ), true ) ) {
                $bestaand[ $anker ] = true;
            }
        }
    }
    if ( ! isset( $doelen[ $coaching ], $doelen[ $boek ] ) ) {
        return $items;
    }

    $titels = array(
        $coaching => sfp_page_config_tekst( 'sws_menu_coaching' ),
        $boek     => sfp_page_config_tekst( 'sws_menu_boek' ),
    );
    $uit    = array();
    foreach ( $items as $origineel ) {
        $item = clone $origineel;
        $url  = $item->url;
        if ( isset( $titels[ $url ] ) ) {
            $args->sfp_sws_namen[ $url ] = $titels[ $url ] . ' • ' . wp_strip_all_tags( $item->title );
            $item->title                 = esc_html( $titels[ $url ] );
        }
        if ( $boek === $url && ! isset( $bestaand['#about'] ) ) {
            $uit[] = sfp_page_config_sws_sectielink( $item, --$id, '#about', sfp_page_config_tekst( 'sws_menu_over' ) );
        }
        $uit[] = $item;
        if ( $boek === $url && ! isset( $bestaand['#faq'] ) ) {
            $uit[] = sfp_page_config_sws_sectielink( $item, --$id, '#faq', sfp_page_config_tekst( 'sws_menu_faq' ) );
        }
    }
    foreach ( $uit as $index => $item ) {
        $item->menu_order = $index + 1;
    }
    return $uit;
}
add_filter( 'wp_nav_menu_objects', 'sfp_page_config_sws_menu', 20, 2 );

/**
 * Zet de toegankelijke namen na de walker, ook bij Astra Mega Menu.
 *
 * @param string   $html Gerenderde menu-items.
 * @param stdClass $args Argumenten van dezelfde wp_nav_menu()-aanroep.
 * @return string
 */
function sfp_page_config_sws_menunamen( $html, $args ) {
    if ( empty( $args->sfp_sws_namen ) || ! sfp_page_config_sws_kopmenu( $args ) ) {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor( $html );
    while ( $tags->next_tag( 'a' ) ) {
        $url = $tags->get_attribute( 'href' );
        if ( is_string( $url ) && isset( $args->sfp_sws_namen[ $url ] ) ) {
            $tags->set_attribute( 'aria-label', $args->sfp_sws_namen[ $url ] );
        }
    }
    return $tags->get_updated_html();
}
add_filter( 'wp_nav_menu_items', 'sfp_page_config_sws_menunamen', 20, 2 );
