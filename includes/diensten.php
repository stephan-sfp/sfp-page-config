<?php
/**
 * Beperk de gedeelde dienstenopmaak tot de twaalf gekozen hoofdpagina’s.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bepaal de dienst op basis van merk, pagina en bestaand wit openingsblok.
 *
 * @return string Leeg buiten de hoofdroute.
 */
function sfp_page_config_dienst_type() {
    if ( is_admin() || ! did_action( 'wp' ) || wp_is_json_request() || ! is_page() || is_front_page() || is_feed() || is_embed() ) {
        return '';
    }
    $ids  = array(
        'dps' => array(
            22577 => 'training',
            26376 => 'coaching',
            2387  => 'incompany',
        ),
        'cvd' => array(
            23123 => 'training',
            23276 => 'coaching',
            23130 => 'incompany',
        ),
        'dga' => array(
            23131 => 'training',
            23135 => 'coaching',
            23145 => 'incompany',
        ),
        'dst' => array(
            23270 => 'training',
            23275 => 'coaching',
            23291 => 'incompany',
        ),
    );
    $post = get_queried_object();
    $merk = sfp_page_config_functies_site();
    if ( ! ( $post instanceof WP_Post ) || ! isset( $ids[ $merk ][ $post->ID ] ) ) {
        return '';
    }
    static $inhoud = null;
    static $wit    = false;
    if ( $inhoud !== $post->post_content ) {
        $inhoud = $post->post_content;
        $eerste = parse_blocks( ltrim( $inhoud ) )[0] ?? array();
        $wit    = 'sfp/held' === ( $eerste['blockName'] ?? '' ) && 'wit' === ( $eerste['attrs']['variant'] ?? '' );
    }
    return $wit ? $ids[ $merk ][ $post->ID ] : '';
}

/**
 * Geef alleen voor de geselecteerde dienst het merk terug.
 *
 * @return string
 */
function sfp_page_config_dienst_merk() {
    return sfp_page_config_dienst_type() ? sfp_page_config_functies_site() : '';
}

/**
 * Laat de bestaande voorpagina’s, detailpagina’s, editor en opgeslagen inhoud intact.
 */
function sfp_page_config_dienst_start() {
    $type = sfp_page_config_dienst_type();
    if ( ! $type ) {
        return;
    }
    require_once __DIR__ . '/home-randen.php';
    require_once __DIR__ . '/dienst-opening.php';
    require_once __DIR__ . '/dienst-inhoud.php';
    require_once __DIR__ . '/dienst-contact.php';

    add_filter(
        'body_class',
        static function ( $classes ) use ( $type ) {
            $classes[] = 'sfp-dienst-v2';
            $classes[] = 'sfp-dienst-' . sfp_page_config_functies_site();
            $classes[] = 'sfp-dienst-' . $type;
            return $classes;
        }
    );
    add_filter(
        'rocket_delay_js_exclusions',
        static function ( $paden ) {
            $paden[] = '/themes/astra/assets/js/';
            $paden[] = 'astra_thememenu_toggle_style';
            $paden[] = 'sfp-page-config/assets/dienst-';
            return array_unique( $paden );
        }
    );
    add_action( 'wp_enqueue_scripts', 'sfp_page_config_dienst_assets', 60 );
}
add_action( 'wp', 'sfp_page_config_dienst_start', 5 );

/**
 * Deel de handmatige logostrook, navigatie onderaan en agenda met de homepages.
 */
function sfp_page_config_dienst_assets() {
    $stijlen = array( 'home-randen', 'dienst-opening', 'dienst-inhoud', 'dienst-programma', 'dienst-pakketten', 'dienst-contact' );
    foreach ( $stijlen as $deel ) {
        sfp_page_config_css_inline( 'sfp-' . $deel, $deel . '.css' );
    }
    $scripts = array( 'home-randen', 'dienst-opening', 'dienst-inhoud', 'home-contact', 'dienst-contact' );
    foreach ( $scripts as $deel ) {
        wp_enqueue_script( 'sfp-' . $deel, sfp_page_config_asset_url( $deel . '.js' ), array(), SFP_PAGE_CONFIG_VERSION, true );
    }
    wp_localize_script( 'sfp-home-randen', 'sfpHomeRanden', sfp_page_config_home_randen_teksten() );
}
