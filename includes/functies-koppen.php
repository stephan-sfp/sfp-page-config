<?php
/**
 * Natuurlijke regelafbreking in de SFP-blokken op de site en in de blokeditor.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'sfp_page_config_functie_koppen_site', 31 );
add_action( 'enqueue_block_assets', 'sfp_page_config_functie_koppen_editor', 20 );

/**
 * Alleen pagina's en berichten met relevante blokken of een gekoppeld patroon.
 */
function sfp_page_config_functie_koppen_site() {
    if ( is_admin() || ! is_singular() || ! sfp_page_config_functie_actief( 'koppen' ) ) {
        return;
    }
    $post = get_queried_object();
    if ( ! $post instanceof WP_Post ) {
        return;
    }
    foreach ( array( 'sfp/sectie', 'sfp/held', 'sfp/kolom', 'sfp/kaart', 'sfp/stap', 'core/block' ) as $blok ) {
        if ( has_block( $blok, $post ) ) {
            sfp_page_config_css_inline( 'sfp-functies-koppen', 'functies-koppen.css' );
            return;
        }
    }
}

/**
 * Houd ook nieuw ingevoegde koppen in de berichteditor gelijk aan de site.
 */
function sfp_page_config_functie_koppen_editor() {
    if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) {
        return;
    }
    $scherm = get_current_screen();
    if ( $scherm && 'post' === $scherm->base && $scherm->is_block_editor() && sfp_page_config_functie_actief( 'koppen' ) ) {
        sfp_page_config_css_inline( 'sfp-functies-koppen', 'functies-koppen.css' );
    }
}
