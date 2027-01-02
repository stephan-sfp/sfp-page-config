<?php
/**
 * Weergave van de zeven bestaande contactpagina’s. Geen opslag of formulierverwerking.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp', 'sfp_page_config_contact_start', 5 );

/**
 * Vereis de juiste combinatie van domein, gepubliceerde pagina en formulier.
 *
 * @return string
 */
function sfp_page_config_contact_merk() {
    if ( is_admin() || ! did_action( 'wp' ) || wp_is_json_request() || ! is_page() || is_front_page()
        || is_feed() || is_embed() || is_preview() ) {
        return '';
    }
    $pagina = get_queried_object();
    $merk   = sfp_page_config_functies_site();
    $doelen = array(
        'dps' => array( 703, 1801 ),
        'cvd' => array( 2761, 23158 ),
        'dga' => array( 2117, 23142 ),
        'dst' => array( 28, 23075 ),
        'slb' => array( 289, 283 ),
        'sws' => array( 382, 441 ),
        'fl'  => array( 2811, 3043 ),
    );
    if ( ! isset( $doelen[ $merk ] ) || ! ( $pagina instanceof WP_Post )
        || 'publish' !== $pagina->post_status || $pagina->ID !== $doelen[ $merk ][0]
        || ! empty( $pagina->post_password ) || ! empty( $pagina->post_parent ) ) {
        return '';
    }
    $inhoud = $pagina->post_content;
    if ( 1 !== preg_match_all( '~<!--\s+wp:srfm/form\s+(\{[^>]+\})\s*/-->~', $inhoud, $treffers ) ) {
        return '';
    }
    $formulier = json_decode( $treffers[1][0], true );
    return ( $formulier['id'] ?? null ) === $doelen[ $merk ][1] ? $merk : '';
}

/**
 * Beperk ook de navigatie, het logo en de uitsluitingen tot deze weergave.
 */
function sfp_page_config_contact_start() {
    $merk = sfp_page_config_contact_merk();
    if ( ! $merk ) {
        return;
    }
    require_once __DIR__ . '/home-contact.php';
    require_once __DIR__ . '/home-randen.php';
    require_once __DIR__ . '/contact-opening.php';
    remove_filter( 'render_block_sfp/sectie', 'sfp_page_config_home_contact', 40 );
    if ( 'slb' === $merk ) {
        require_once __DIR__ . '/home-opening.php';
    }
    if ( in_array( $merk, array( 'dga', 'dst' ), true ) ) {
        require_once __DIR__ . '/detail-opening.php';
        remove_filter( 'render_block_sfp/held', 'sfp_page_config_detail_opening', 35 );
    }
    add_filter(
        'body_class',
        static function ( $classes ) use ( $merk ) {
            $classes[] = 'sfp-contactpagina';
            $classes[] = 'sfp-contactpagina--' . $merk;
            if ( in_array( $merk, array( 'dps', 'cvd', 'dga', 'dst' ), true ) ) {
                $classes[] = 'sfp-contact-nl';
            }
            return $classes;
        }
    );
    add_filter(
        'rocket_delay_js_exclusions',
        static function ( $paden ) {
            return array_unique( array_merge( $paden, array( '/themes/astra/assets/js/', 'astra_thememenu_toggle_style', 'sfp-page-config/assets/contact-', 'sfpContactVoet', 'sfp-tabpaneel' ) ) );
        }
    );
    add_filter(
        'rocket_rucss_inline_atts_exclusions',
        static function ( $ids ) {
            return array_merge( $ids, array( 'sfp-contact-' ) );
        }
    );
    add_action( 'wp_enqueue_scripts', 'sfp_page_config_contact_assets', 60 );
    add_filter(
        'the_content',
        static function ( $html ) use ( $merk ) {
            if ( ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) {
                return $html;
            }
            return sfp_page_config_contact_weergave( $html, $merk );
        },
        30
    );
}

/**
 * Gebruik de bestaande footer en SLB-reviewstijlen met eigen paginaselectoren.
 */
function sfp_page_config_contact_assets() {
    $merk  = sfp_page_config_contact_merk();
    $delen = 'slb' === $merk ? array( 'randen', 'bewijs' ) : array( 'randen' );
    foreach ( $delen as $deel ) {
        $handle = 'sfp-contact-' . $deel;
        $css    = strtr(
            sfp_page_config_css_bestand( 'home-' . $deel . '.css' ),
            array(
                'body:is(.sfp-home-v2,.sfp-dienst-v2)' => 'body.sfp-contactpagina',
                '.sfp-home-v2'                         => '.sfp-contactpagina',
                '.sfp-home-' . $merk                   => '.sfp-contactpagina--' . $merk,
            )
        );
        wp_register_style( $handle, false, array(), SFP_PAGE_CONFIG_VERSION ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter -- Inline opmaak.
        wp_enqueue_style( $handle );
        wp_add_inline_style( $handle, $css );
    }
    foreach ( array( 'opening', 'kaart', 'voet' ) as $deel ) {
        $naam = 'contact-' . $deel;
        sfp_page_config_css_inline( 'sfp-' . $naam, $naam . '.css' );
        wp_enqueue_script( 'sfp-' . $naam, sfp_page_config_asset_url( $naam . '.js' ), array(), SFP_PAGE_CONFIG_VERSION, true );
    }
    if ( 'slb' === $merk ) {
        sfp_page_config_css_inline( 'sfp-contact-portret', 'contact-portret.css' );
    }
    $teksten               = sfp_page_config_home_randen_teksten();
    $teksten['reviewPrev'] = sfp_page_config_tekst( 'reviews_vorige' );
    $teksten['reviewNext'] = sfp_page_config_tekst( 'reviews_volgende' );
    wp_localize_script( 'sfp-contact-voet', 'sfpContactVoet', $teksten );
}
