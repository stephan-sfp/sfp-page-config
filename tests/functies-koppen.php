<?php
/**
 * Controleer beide hooks zonder een WordPress-installatie.
 * Draai met php tests/functies-koppen.php.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'SFP_PAGE_CONFIG_DIR', dirname( __DIR__ ) . '/' );

/** Stelt een WordPress-bericht voor. */
class WP_Post {
    /**
     * Blokken van het testbericht.
     *
     * @var array
     */
    public $blokken = array();
}
/** Stelt het bewerkscherm voor de koppenproef voor. */
class SFP_Koppen_Scherm {
    /**
     * Soort beheerscherm.
     *
     * @var string
     */
    public $base = 'post';
    /**
     * Of het scherm de blokeditor gebruikt.
     *
     * @var bool
     */
    public $blok = true;

    /** Geeft aan of het testscherm de blokeditor voorstelt. */
    public function is_block_editor() {
        return $this->blok;
    }
}

/**
 * Vervangt de registratie van een WordPress-actie.
 *
 * @param string   $hook     Naam van de hook.
 * @param callable $callback Geregistreerde callback.
 * @param int      $priority Prioriteit van de callback.
 */
function add_action( $hook, $callback, $priority = 10 ) {
    $GLOBALS['acties'][ $hook ] = array( $callback, $priority );
}

/** Geeft aan of de proef in de beheeromgeving draait. */
function is_admin() {
    return $GLOBALS['beheer'];
}

/** Geeft aan of de proef een enkel bericht betreft. */
function is_singular() {
    return $GLOBALS['enkel'];
}

/** Geeft het gesimuleerde beheerscherm. */
function get_current_screen() {
    return $GLOBALS['scherm'];
}

/** Geeft het huidige testobject. */
function get_queried_object() {
    return $GLOBALS['bericht'];
}

/**
 * Bootst de controle op een blok in de inhoud na.
 *
 * @param string $blok Naam van het blok.
 * @param mixed  $post Bericht of bericht-ID.
 */
function has_block( $blok, $post ) {
    return in_array( $blok, $post->blokken, true );
}

/**
 * Geeft aan of de functie in de proef actief is.
 *
 * @param string $functie Functienaam.
 * @throws RuntimeException Bij een onbekende functie.
 */
function sfp_page_config_functie_actief( $functie ) {
    if ( 'koppen' !== $functie ) {
        throw new RuntimeException( 'Onbekende functie.' );
    }
    return $GLOBALS['aan'];
}

/**
 * Vervangt het invoegen van een lokaal stijlbestand.
 *
 * @param string $handle  Naam van het stijlbestand.
 * @param string $bestand Bestandspad.
 */
function sfp_page_config_css_inline( $handle, $bestand ) {
    $GLOBALS['stijlen'][] = array( $handle, $bestand );
}

/**
 * Controleert de kopopmaak voor deze situatie.
 *
 * @param string $situatie Omschrijving van de proef.
 * @param mixed  $verwacht Verwachte uitkomst.
 * @throws RuntimeException Bij een onjuiste kopopmaak.
 */
function controleer_koppen( $situatie, $verwacht ) {
    global $stijlen, $acties;
    $stijlen = array();
    if ( ! is_admin() ) {
        $acties['wp_enqueue_scripts'][0]();
    }
    $acties['enqueue_block_assets'][0]();
    $juist = $verwacht ? array( array( 'sfp-functies-koppen', 'functies-koppen.css' ) ) : array();
    if ( $juist !== $stijlen ) {
        throw new RuntimeException( $situatie );
    }
}
require SFP_PAGE_CONFIG_DIR . 'includes/functies-koppen.php';

if ( $acties['wp_enqueue_scripts'][1] <= 30 || $acties['enqueue_block_assets'][1] <= 10 ) {
    throw new RuntimeException( 'De kopopmaak hoort na de SwS- en editorstijlen.' );
}

$scherm  = null;
$bericht = new WP_Post();
$beheer  = false;
$enkel   = true;
foreach ( array( false, true ) as $aan ) {
    foreach ( array( 'sectie', 'held', 'kolom', 'kaart', 'stap' ) as $naam ) {
        $bericht->blokken = array( 'sfp/' . $naam );
        controleer_koppen( $naam, $aan );
    }
    $bericht->blokken = array( 'core/block' );
    controleer_koppen( 'Gekoppeld patroon', $aan );
    $bericht->blokken = array( 'sfp/sectie', 'sfp/held', 'sfp/kaart' );
    controleer_koppen( 'Eenmalig op een samengestelde pagina', $aan );
    $enkel = false;
    controleer_koppen( 'Archief', false );
    $enkel            = true;
    $bericht->blokken = array( 'core/heading', 'core/paragraph' );
    controleer_koppen( 'Geen SFP-blok', false );

    $beheer = true;
    controleer_koppen( 'Geen beheerscherm bekend', false );
    $scherm = new SFP_Koppen_Scherm();
    controleer_koppen( 'Berichteditor', $aan );
    $scherm->blok = false;
    controleer_koppen( 'Klassieke editor', false );
    $scherm->blok = true;
    $scherm->base = 'site-editor';
    controleer_koppen( 'Site-editor', false );
    $scherm->base = 'toplevel_page_sfp-page-config';
    controleer_koppen( 'SFP Beheer', false );
    $scherm = null;
    $beheer = false;
}
echo "OK: koppen aan en uit, alleen op SFP-blokken en in de berichteditor\n";
