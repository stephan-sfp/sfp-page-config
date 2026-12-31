<?php
/**
 * Homepageopmaak voor een expliciet gemarkeerde voorpagina.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Elke site gebruikt haar eigen pagina. Een oude revisie heeft geen kenmerk.
 *
 * @return string Merkcode of een lege waarde.
 */
function sfp_page_config_home_merk() {
    if ( is_admin() || ! did_action( 'wp' ) || wp_is_json_request() || ! is_front_page() || ! is_page() || is_feed() || is_embed() ) {
        return '';
    }
    return sfp_page_config_home_kandidaat( get_queried_object() );
}

/**
 * De editor en de voorkant gebruiken dezelfde pagina en hetzelfde eerste blok.
 *
 * @param WP_Post|null $post Voorpagina.
 * @return string
 */
function sfp_page_config_home_kandidaat( $post ) {
    $ids  = array(
        'dps' => 22429,
        'cvd' => 23075,
        'dga' => 506,
        'dst' => 20,
        'slb' => 284,
        'sws' => 377,
        'fl'  => 2940,
    );
    $merk = sfp_page_config_functies_site();
    if ( ! isset( $ids[ $merk ] ) || ! ( $post instanceof WP_Post ) || $post->ID !== $ids[ $merk ] ) {
        return '';
    }

    static $inhoud = null;
    static $actief = false;
    if ( $inhoud !== $post->post_content ) {
        $inhoud = $post->post_content;
        $actief = false;
        if ( str_contains( $inhoud, 'sfp-home-start' ) ) {
            $eerste = parse_blocks( ltrim( $inhoud ) )[0] ?? array();
            $namen  = $eerste['attrs']['className'] ?? '';
            $actief = 'sfp/held' === ( $eerste['blockName'] ?? '' ) && is_string( $namen )
                && in_array( 'sfp-home-start', preg_split( '/\s+/', $namen ), true );
        }
    }
    return $actief ? $merk : '';
}

/**
 * Registreer de weergave alleen voor dit verzoek. Geen permanente instellingen.
 */
function sfp_page_config_home_start() {
    $merk = sfp_page_config_home_merk();
    if ( ! $merk ) {
        return;
    }
    require_once __DIR__ . '/home-opening.php';
    require_once __DIR__ . '/home-randen.php';
    require_once __DIR__ . '/home-midden.php';
    require_once __DIR__ . '/adviesgesprek.php';
    if ( 'fl' !== $merk ) {
        require_once __DIR__ . '/home-contact.php';
    }
    if ( 'fl' === $merk ) {
        add_filter( 'get_custom_logo', 'sfp_page_config_home_logo' );
    }
    add_filter( 'render_block_sfp/held', 'sfp_page_config_home_opening', 30, 2 );
    add_filter(
        'body_class',
        static function ( $classes ) use ( $merk ) {
            $classes[] = 'sfp-home-v2';
            $classes[] = 'sfp-home-' . $merk;
            return $classes;
        }
    );
    // Ook de eerste menuklik moet de echte Astra-handler bereiken.
    add_filter(
        'rocket_delay_js_exclusions',
        static function ( $paden ) {
            $paden[] = '/themes/astra/assets/js/';
            $paden[] = 'astra_thememenu_toggle_style';
            return array_unique( $paden );
        }
    );
    add_action( 'wp_enqueue_scripts', 'sfp_page_config_home_assets', 60 );
}
add_action( 'wp', 'sfp_page_config_home_start' );

/**
 * Deel alleen de bestaande onderdelen met de oorspronkelijke SFP-voorpagina.
 */
function sfp_page_config_home_pariteit() {
    if ( sfp_page_config_home_merk() || ( is_front_page() && is_page( 698 ) && 'sfp' === sfp_page_config_functies_site() ) ) {
        sfp_page_config_css_inline( 'sfp-home-pariteit', 'home-pariteit.css' );
    }
}
add_action( 'wp_enqueue_scripts', 'sfp_page_config_home_pariteit', 61 );

/**
 * Laad de gedeelde bestanden na de bestaande blokopmaak.
 */
function sfp_page_config_home_assets() {
    $delen = array( 'opening', 'schermen', 'navigatie', 'randen', 'midden', 'bewijs', 'beeld' );
    if ( 'fl' !== sfp_page_config_home_merk() ) {
        $delen[] = 'contact';
    }
    foreach ( $delen as $deel ) {
        $handle  = 'sfp-home-' . $deel;
        $bestand = 'home-' . $deel;
        sfp_page_config_css_inline( $handle, $bestand . '.css' );
        if ( ! in_array( $deel, array( 'midden', 'schermen', 'navigatie' ), true ) && ( 'beeld' !== $deel || 'fl' === sfp_page_config_home_merk() ) ) {
            wp_enqueue_script( $handle, sfp_page_config_asset_url( $bestand . '.js' ), array(), SFP_PAGE_CONFIG_VERSION, true );
        }
    }
    wp_localize_script( 'sfp-home-randen', 'sfpHomeRanden', sfp_page_config_home_randen_teksten() );
    wp_localize_script(
        'sfp-home-bewijs',
        'sfpHomeMidden',
        array(
            'prev'       => sfp_page_config_tekst( 'archief_vorige' ),
            'next'       => sfp_page_config_tekst( 'archief_volgende' ),
            'reviewPrev' => sfp_page_config_tekst( 'reviews_vorige' ),
            'reviewNext' => sfp_page_config_tekst( 'reviews_volgende' ),
            'reviewOf'   => sfp_page_config_tekst( 'home_teller_van' ),
        )
    );
}
