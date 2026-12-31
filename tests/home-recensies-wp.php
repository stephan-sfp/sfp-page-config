<?php
/**
 * Controleer lege en gevulde reviewreeksen in een lokale WordPress-voorpagina.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

defined( 'ABSPATH' ) || exit;

if ( ! in_array( sfp_page_config_home_merk(), array( 'dps', 'cvd', 'dst', 'slb' ), true ) ) {
    throw new RuntimeException( 'Open een gemarkeerde voorpagina met een reviewrij.' );
}

$sfp_review_kind = array( 'blockName' => 'sfp/review' );
$sfp_review_rij  = array(
    'blockName'   => 'sfp/kolommen',
    'attrs'       => array( 'indeling' => 'reviews' ),
    'innerBlocks' => array( $sfp_review_kind ),
);
$sfp_review_leeg = '<style>.sfp-review-kaart{display:block}</style><div class="sfp-reviews-rij"></div>';
foreach ( array(
    'sfp/kolom'  => $sfp_review_kind,
    'sfp/sectie' => $sfp_review_rij,
) as $sfp_soort => $sfp_kind ) {
    $sfp_blok = array(
        'blockName'   => $sfp_soort,
        'innerBlocks' => array( $sfp_kind ),
    );
    foreach ( array( 0, 1, 2, 3, 5 ) as $sfp_aantal ) {
        $sfp_html = $sfp_review_leeg . str_repeat( '<div class="sfp-review-kaart wp-block-sfp-review">Test</div>', $sfp_aantal );
        if ( ( $sfp_aantal ? $sfp_html : '' ) !== sfp_page_config_home_recensies( $sfp_html, $sfp_blok ) ) {
            throw new RuntimeException( 'Reviewrij verbergt inhoud of laat een lege kop staan.' );
        }
    }
}
