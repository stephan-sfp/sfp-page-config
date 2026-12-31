<?php
/**
 * Controleer de sitegebonden paden en de herkomst van de vier labels.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

defined( 'ABSPATH' ) || define( 'ABSPATH', __DIR__ . '/' );

/**
 * Geef de in de test gekozen homepage terug.
 *
 * @return string
 */
function sfp_page_config_home_merk() {
    return $GLOBALS['sfp_test_home_merk'];
}

/**
 * Maak de herkomst uit het tekstregister herkenbaar.
 *
 * @param string $sleutel Tekstsleutel.
 * @return string
 */
function sfp_page_config_tekst( $sleutel ) {
    return 'test-' . $sleutel;
}

require dirname( __DIR__ ) . '/includes/home-randen.php';

$GLOBALS['sfp_test_home_merk'] = '';
if ( array() !== sfp_page_config_home_randen_teksten() ) {
    exit( 1 );
}

$sfp_test_nl = array( 'over', 'contact' );
foreach (
    array(
        'dps' => $sfp_test_nl,
        'cvd' => $sfp_test_nl,
        'dga' => $sfp_test_nl,
        'dst' => $sfp_test_nl,
        'slb' => array(),
        'sws' => array( 'about', 'contact' ),
        'fl'  => array( 'sobre', 'contato' ),
    ) as $sfp_test_merk => $sfp_test_paden
) {
    $GLOBALS['sfp_test_home_merk'] = $sfp_test_merk;
    $sfp_test_etiketten            = sfp_page_config_home_randen_teksten();
    if ( $sfp_test_paden !== $sfp_test_etiketten['paths']
        || 'test-logostrook_vorige' !== $sfp_test_etiketten['previous']
        || 'test-logostrook_volgende' !== $sfp_test_etiketten['next']
        || 'test-home_footer_kennis' !== $sfp_test_etiketten['knowledge']
        || 'test-home_footer_organisatie' !== $sfp_test_etiketten['organisation'] ) {
        exit( 1 );
    }
}
echo "Zeven homepages en de terugval buiten de selectie gecontroleerd.\n";
