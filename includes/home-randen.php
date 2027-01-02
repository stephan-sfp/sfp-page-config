<?php
/**
 * Bediening van de logostrook en indeling van het bestaande Astra-footermenu.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Gebruik de lokale menulabels van SLB en SwS waar die al bestaan. De
 * aanvullende koppen en de toegankelijke knopnamen komen uit SFP Beheer.
 *
 * @return array
 */
function sfp_page_config_home_randen_teksten() {
    $merk = sfp_page_config_home_merk();
    if ( ! $merk && function_exists( 'sfp_page_config_dienst_merk' ) ) {
        $merk = sfp_page_config_dienst_merk();
    }
    if ( ! $merk && function_exists( 'sfp_page_config_contact_merk' ) ) {
        $merk = sfp_page_config_contact_merk();
    }
    if ( ! $merk ) {
        return array();
    }

    // Paden van de organisatiepagina's in het bestaande footermenu. Een
    // expliciete menuclassificatie heeft voorrang. SLB heeft één eigen groep.
    $organisatie = match ( $merk ) {
        'slb' => array(),
        'sws' => array( 'about', 'contact' ),
        'fl'  => array( 'sobre', 'contato' ),
        default => array( 'over', 'contact' ),
    };

    return array(
        'previous'     => sfp_page_config_tekst( 'logostrook_vorige' ),
        'next'         => sfp_page_config_tekst( 'logostrook_volgende' ),
        'knowledge'    => sfp_page_config_tekst( 'home_footer_kennis' ),
        'organisation' => sfp_page_config_tekst( 'home_footer_organisatie' ),
        'paths'        => $organisatie,
    );
}
