<?php
/**
 * SFP Page Config - Infographics in het footermenu (sinds 3.91.1)
 *
 * Zet een link naar het eigen infographicarchief direct na Blog in het
 * footermenu van de site (Astra, locatie footer_menu). Het menu zelf in
 * WordPress blijft ongewijzigd: de link wordt bij het tonen ingevoegd, met
 * dezelfde opmaak als de andere items.
 *
 * De link komt er alleen als:
 * - het onderdeel Infographics aan staat;
 * - er minstens één openbare infographic in de taal van de site is, zodat de
 *   link nooit naar een leeg archief of een 404 wijst;
 * - het footermenu een item Blog heeft (de pagina voor berichten of /blog/);
 * - het menu nog geen link naar het archief heeft (geen dubbele link).
 *
 * Terugdraaien: het filter sfp_page_config_infographic_menu op false zetten,
 * of het onderdeel Infographics uitzetten.
 *
 * @package SFP_Page_Config
 * @since   3.91.1
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_filter( 'wp_nav_menu_objects', 'sfp_page_config_infographic_menu', 20, 2 );

/**
 * Voeg Infographics in na Blog in het footermenu.
 *
 * @param  array    $items Menu-items (WP_Post met de velden van een menu-item).
 * @param  stdClass $args  Argumenten van wp_nav_menu().
 * @return array
 */
function sfp_page_config_infographic_menu( $items, $args ) {
    if ( ! is_array( $items ) || ! $items || ! is_object( $args ) || empty( $args->theme_location ) || 'footer_menu' !== $args->theme_location ) {
        return $items;
    }
    if ( ! apply_filters( 'sfp_page_config_infographic_menu', true ) ) {
        return $items;
    }
    if ( ! function_exists( 'sfp_page_config_infographic_aan' ) || ! sfp_page_config_infographic_aan() ) {
        return $items;
    }
    $taal = sfp_page_config_infographic_sitetaal();
    $doel = sfp_page_config_infographic_archief_url( $taal );
    $plek = sfp_page_config_infographic_menu_plek( $items, $doel );
    if ( null === $plek ) {
        return $items;
    }
    if ( ! sfp_page_config_infographic_menu_gevuld( $taal ) ) {
        return $items;
    }
    $items = array_values( $items );
    $item  = sfp_page_config_infographic_menu_item( $items[ $plek ], $doel, $taal );
    // Op het archief en een infographic is Infographics het actieve item, niet Blog.
    if ( is_post_type_archive( 'infographic' ) || is_singular( 'infographic' ) ) {
        $items[ $plek ]->classes = array_values( array_diff( (array) $items[ $plek ]->classes, array( 'current_page_parent' ) ) );
    }

    $uit = array();
    foreach ( $items as $i => $bestaand ) {
        $uit[] = $bestaand;
        if ( $i === $plek ) {
            $uit[] = $item;
        }
    }
    // De volgorde zoals WordPress die doorgeeft: 1, 2, 3, ...
    foreach ( $uit as $i => $bestaand ) {
        $bestaand->menu_order = $i + 1;
    }
    return $uit;
}

/**
 * Waar komt de link? Na het item Blog, op hetzelfde niveau. Null als er geen
 * Blog is of als het menu al naar het archief linkt.
 *
 * @param  array  $items Menu-items.
 * @param  string $doel  Adres van het archief.
 * @return int|null      Positie van Blog in array_values( $items ).
 */
function sfp_page_config_infographic_menu_plek( array $items, $doel ) {
    $doel_pad = sfp_page_config_infographic_menu_pad( $doel );
    $blog_id  = (int) get_option( 'page_for_posts' );
    $blog_pad = $blog_id ? sfp_page_config_infographic_menu_pad( (string) get_permalink( $blog_id ) ) : '';
    $plek     = null;
    foreach ( array_values( $items ) as $i => $item ) {
        $url = isset( $item->url ) ? (string) $item->url : '';
        $pad = sfp_page_config_infographic_menu_pad( $url );
        if ( '' !== $pad && $pad === $doel_pad ) {
            return null; // Staat er al in: geen dubbele link.
        }
        if ( isset( $item->object ) && 'infographic' === $item->object ) {
            return null;
        }
        if ( null !== $plek ) {
            continue;
        }
        $is_blog = ( $blog_id && isset( $item->object, $item->object_id ) && 'page' === $item->object && (int) $item->object_id === $blog_id )
            || ( '' !== $blog_pad && $pad === $blog_pad )
            || '/blog/' === $pad;
        if ( $is_blog ) {
            $plek = $i;
        }
    }
    return $plek;
}

/**
 * Het pad van een adres op deze site, met afsluitende schuine streep; leeg
 * voor een ander domein, een anker of een leeg adres.
 *
 * @param  string $url Adres.
 * @return string
 */
function sfp_page_config_infographic_menu_pad( $url ) {
    $url = trim( (string) $url );
    if ( '' === $url || '#' === $url[0] ) {
        return '';
    }
    $host = wp_parse_url( $url, PHP_URL_HOST );
    if ( $host && strtolower( (string) $host ) !== strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) ) {
        return '';
    }
    $pad = (string) wp_parse_url( $url, PHP_URL_PATH );
    return '/' . trim( strtolower( $pad ), '/' ) . ( '' === trim( $pad, '/' ) ? '' : '/' );
}

/**
 * Is er minstens één openbare infographic in deze taal? Eén keer per verzoek.
 *
 * @param  string $taal nl, en of pt.
 * @return bool
 */
function sfp_page_config_infographic_menu_gevuld( $taal ) {
    static $gevuld = array();
    if ( ! isset( $gevuld[ $taal ] ) ) {
        $gevuld[ $taal ] = (bool) sfp_page_config_infographic_lijst( $taal, 1 );
    }
    return $gevuld[ $taal ];
}

/**
 * Het menu-item, met dezelfde vorm als het item Blog ernaast.
 *
 * @param  object $voorbeeld Het item Blog.
 * @param  string $doel      Adres van het archief.
 * @param  string $taal      Taal van de site.
 * @return object
 */
function sfp_page_config_infographic_menu_item( $voorbeeld, $doel, $taal ) {
    $item                        = clone $voorbeeld;
    $item->ID                    = -91001;
    $item->db_id                 = -91001;
    $item->object_id             = 0;
    $item->object                = 'infographic';
    $item->type                  = 'post_type_archive';
    $item->type_label            = 'Infographics';
    $item->title                 = sfp_page_config_infographic_tekst( 'menu', $taal );
    $item->url                   = $doel;
    $item->attr_title            = '';
    $item->target                = '';
    $item->xfn                   = '';
    $item->description           = '';
    $item->current               = false;
    $item->current_item_ancestor = false;
    $item->current_item_parent   = false;
    $item->classes               = array( 'menu-item', 'menu-item-type-post_type_archive', 'menu-item-object-infographic', 'menu-item-sfp-infographics' );
    if ( is_post_type_archive( 'infographic' ) || is_singular( 'infographic' ) ) {
        $item->current   = is_post_type_archive( 'infographic' );
        $item->classes[] = is_post_type_archive( 'infographic' ) ? 'current-menu-item' : 'current-menu-ancestor';
    }
    return $item;
}
