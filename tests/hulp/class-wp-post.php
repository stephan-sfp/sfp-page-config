<?php
/**
 * Voorpagina voor de zelfstandige CLI-controle van reviews en WhatsApp.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || ! defined( 'ABSPATH' ) ) {
    exit( 1 );
}

/** Alleen de opgeslagen velden die de homepagecontrole gebruikt. */
class SFP_Test_Home_Post {
    /**
     * Paginanummer op het eigen domein.
     *
     * @var int
     */
    public $ID;

    /**
     * Opgeslagen blokken.
     *
     * @var string
     */
    public $post_content;
}
