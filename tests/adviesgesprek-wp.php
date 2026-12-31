<?php
/**
 * Controleer in WordPress de oorspronkelijke Gutenberg-bron en de gesprekstab.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

defined( 'ABSPATH' ) || exit;

/**
 * Draai op de lokale kopie van een gemarkeerde voorpagina.
 *
 * @throws RuntimeException Wanneer de route of de bron afwijkt.
 */
function sfp_test_adviesgesprek() {
    $merk    = sfp_page_config_home_merk();
    $inhoud  = get_post_field( 'post_content', get_queried_object_id(), 'raw' );
    $uitvoer = sfp_page_config_adviesgesprek( $inhoud );
    if ( ! in_array( $merk, array( 'cvd', 'dga', 'dst' ), true ) ) {
        if ( $inhoud !== $uitvoer ) {
            throw new RuntimeException( 'Een andere site is gewijzigd.' );
        }
        return;
    }

    $anker = 'cvd' === $merk ? 'wegwijzer' : 'keuzehulp';
    if ( 7 !== has_filter( 'the_content', 'sfp_page_config_adviesgesprek' )
        || $inhoud === $uitvoer || sfp_page_config_adviesgesprek( $uitvoer ) !== $uitvoer
        || serialize_blocks( parse_blocks( $uitvoer ) ) !== $uitvoer ) {
        throw new RuntimeException( 'Filter, herhaling of Gutenberg-opslag wijkt af.' );
    }

    // Zodra de tussenstap zelf verandert of de agenda ontbreekt, niets weghalen.
    foreach ( array(
        str_replace( 'href="#kennismaken"', 'href="/nieuwe-test/"', $inhoud ),
        str_replace( '[latepoint_book_form ', '[ander_formulier ', $inhoud ),
        str_replace( 'sfp-gesprek-belofte', 'andere-belofte', $inhoud ),
        str_replace( '<h2 class="wp-block-heading">Welke training', '<h2 class="wp-block-heading">Welke andere training', $inhoud ),
        $inhoud . $inhoud,
    ) as $andere ) {
        if ( $andere === $inhoud || sfp_page_config_adviesgesprek( $andere ) !== $andere ) {
            throw new RuntimeException( 'Afwijkende inhoud is niet behouden.' );
        }
    }

    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Roept de bestaande hook op onder de naam die de plugin verwacht.
    $html = apply_filters( 'the_content', $inhoud );
    if ( str_contains( $html, 'Welke training past bij mij?' )
        || 1 !== substr_count( $html, 'href="#' . $anker . '">' . esc_html( sfp_page_config_tekst( 'home_adviesgesprek' ) ) . '</a>' )
        || 1 !== substr_count( $html, 'id="' . $anker . '"' )
        || ! str_contains( $html, 'role="tabpanel" id="' . $anker . '"' )
        || ! str_contains( $html, 'aria-controls="' . $anker . '"' )
        || ! str_contains( $html, 'Stuur een bericht' )
        || ! str_contains( $html, 'id="kennismaken"' )
        || ! str_contains( $html, 'Bekijk het aanbod' )
        || get_post_field( 'post_content', get_queried_object_id(), 'raw' ) !== $inhoud ) {
        throw new RuntimeException( 'Knop, paneel, nevendoel of bron wijkt af.' );
    }
}
sfp_test_adviesgesprek();
