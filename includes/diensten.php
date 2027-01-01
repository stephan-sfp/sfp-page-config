<?php
/**
 * Beperk de gedeelde dienstenopmaak tot de gekozen hoofd- en detailpagina’s.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Selecteer alleen de vaste incompanyopleidingen onder hun oorspronkelijke ouder.
 *
 * @return bool
 */
function sfp_page_config_dienst_is_detail() {
    $pagina = get_queried_object();
    if ( ! ( $pagina instanceof WP_Post ) || empty( $pagina->post_parent ) ) {
        return false;
    }
    $ids = array(
        'dps' => array( 2387 => array( 3028, 20975, 21071, 21080, 21086 ) ),
        'cvd' => array( 23130 => array( 23139, 23141, 23143 ) ),
        'dga' => array( 23145 => array( 23147, 23149, 23150, 23151 ) ),
        'dst' => array( 23291 => array( 23299, 23305, 23307 ) ),
    );
    return in_array( $pagina->ID, $ids[ sfp_page_config_functies_site() ][ $pagina->post_parent ] ?? array(), true );
}

/**
 * Bepaal de dienst op basis van merk, pagina en bestaand wit openingsblok.
 *
 * @return string Leeg buiten de selectie.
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
    if ( ! ( $post instanceof WP_Post ) || ( ! isset( $ids[ $merk ][ $post->ID ] ) && ! sfp_page_config_dienst_is_detail() ) ) {
        return '';
    }
    static $inhoud = null;
    static $wit    = false;
    if ( $inhoud !== $post->post_content ) {
        $inhoud = $post->post_content;
        $eerste = parse_blocks( ltrim( $inhoud ) )[0] ?? array();
        $wit    = 'sfp/held' === ( $eerste['blockName'] ?? '' ) && 'wit' === ( $eerste['attrs']['variant'] ?? '' );
    }
    return $wit ? ( $ids[ $merk ][ $post->ID ] ?? 'incompany' ) : '';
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
 * Laat de bestaande voorpagina’s, overige detailpagina’s, editor en opgeslagen inhoud intact.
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

    $detail = sfp_page_config_dienst_is_detail();
    if ( $detail ) {
        require_once __DIR__ . '/detail-opening.php';
        require_once __DIR__ . '/detail-inhoud.php';
        // De eigen dagbediening koppelt de dagen alleen bij weergave naast elkaar.
        remove_action( 'wp_footer', 'sfp_page_config_nlvorm_programma_script', 21 );
        add_filter( 'the_content', 'sfp_page_config_detail_inhoud', 30 );
    }

    add_filter(
        'body_class',
        static function ( $classes ) use ( $type, $detail ) {
            $classes[] = 'sfp-dienst-v2';
            $classes[] = 'sfp-dienst-' . sfp_page_config_functies_site();
            $classes[] = 'sfp-dienst-' . $type;
            if ( $detail ) {
                $classes[] = 'sfp-incompany-detail';
            }
            return $classes;
        }
    );
    add_filter(
        'rocket_delay_js_exclusions',
        static function ( $paden ) use ( $detail ) {
            $paden[] = '/themes/astra/assets/js/';
            $paden[] = 'astra_thememenu_toggle_style';
            $paden[] = 'sfp-page-config/assets/dienst-';
            if ( $detail ) {
                $paden[] = 'sfp-page-config/assets/detail-';
                $paden[] = 'sfp-page-config/assets/blokken/keuzehulp-vorm';
            }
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
    $detail  = sfp_page_config_dienst_is_detail();
    if ( $detail ) {
        $stijlen = array( 'home-randen', 'dienst-opening', 'dienst-inhoud', 'dienst-contact', 'detail-opening', 'detail-inhoud', 'detail-programma', 'detail-begroting' );
    }
    foreach ( $stijlen as $deel ) {
        sfp_page_config_css_inline( 'sfp-' . $deel, $deel . '.css' );
    }
    $scripts = array( 'home-randen', 'dienst-opening', 'dienst-inhoud', 'home-contact', 'dienst-contact' );
    if ( $detail ) {
        $scripts[] = 'detail-opening';
        $scripts[] = 'detail-inhoud';
    }
    foreach ( $scripts as $deel ) {
        wp_enqueue_script( 'sfp-' . $deel, sfp_page_config_asset_url( $deel . '.js' ), array(), SFP_PAGE_CONFIG_VERSION, true );
    }
    wp_localize_script( 'sfp-home-randen', 'sfpHomeRanden', sfp_page_config_home_randen_teksten() );
}
