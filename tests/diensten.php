<?php
/**
 * Controleer de selectie van de twaalf diensten en hun eigen opmaak.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );
define( 'SFP_PAGE_CONFIG_VERSION', 'test' );

/** Minimale pagina voor de hoofdquery. */
class WP_Post {
    /**
     * Paginanummer.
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

/** Geef het gekozen merk terug. */
function sfp_page_config_functies_site() {
    return $GLOBALS['merk'];
}

/** Geen van de diensten is een homepage. */
function sfp_page_config_home_merk() {
    return '';
}

/** Lees de gesimuleerde hoofdquery. */
function get_queried_object() {
    return $GLOBALS['pagina'];
}

/** Simuleer een geopende editor. */
function is_admin() {
    return 'editor' === $GLOBALS['situatie'];
}

/**
 * Controleer of WordPress de hoofdquery al heeft uitgevoerd.
 *
 * @param string $actie WordPress-actie.
 * @return int
 */
function did_action( $actie ) {
    return (int) ( 'wp' === $actie && 'vroeg' !== $GLOBALS['situatie'] );
}

/** Simuleer een REST-verzoek. */
function wp_is_json_request() {
    return 'json' === $GLOBALS['situatie'];
}

/** Een bericht valt buiten de diensten. */
function is_page() {
    return 'bericht' !== $GLOBALS['situatie'];
}

/** Simuleer een statische voorpagina. */
function is_front_page() {
    return 'voorpagina' === $GLOBALS['situatie'];
}

/** Simuleer een feed. */
function is_feed() {
    return 'feed' === $GLOBALS['situatie'];
}

/** Simuleer een ingesloten pagina. */
function is_embed() {
    return 'embed' === $GLOBALS['situatie'];
}

/**
 * Lees de blokken uit de testinhoud in dezelfde volgorde als in Gutenberg.
 *
 * @param string $inhoud Testblokken.
 * @return array
 */
function parse_blocks( $inhoud ) {
    $blokken = array();
    if ( ! str_starts_with( $inhoud, '<!-- wp:' ) ) {
        return $blokken;
    }
    preg_match_all( '~<!-- wp:([^ ]+) (\{.*?\}) /?-->~', $inhoud, $gevonden, PREG_SET_ORDER );
    foreach ( $gevonden as $blok ) {
        $blokken[] = array(
            'blockName' => $blok[1],
            'attrs'     => json_decode( $blok[2], true ),
        );
    }
    return $blokken;
}

/**
 * Bewaar de actie zonder WordPress te starten.
 *
 * @param string   $haak Naam van de actie.
 * @param callable $functie Uit te voeren functie.
 * @param int      $prioriteit Moment van uitvoeren.
 */
function add_action( $haak, $functie, $prioriteit = 10 ) {
    $GLOBALS['acties'][ $haak ] = array( $functie, $prioriteit );
}

/**
 * Leg de filter vast om de daadwerkelijke callback te kunnen gebruiken.
 *
 * @param string   $haak Filternaam.
 * @param callable $functie Filterfunctie.
 */
function add_filter( $haak, $functie ) {
    $GLOBALS['filters'][ $haak ] = $functie;
}

/**
 * Maak externe aanroepen overbodig.
 *
 * @param string $naam Bestandsnaam.
 * @return string
 */
function sfp_page_config_asset_url( $naam ) {
    return $naam;
}

/**
 * Bewaar een aangemelde stijl.
 *
 * @param string $sleutel Stijlnaam.
 * @param string $pad Bestandsnaam.
 */
function sfp_page_config_css_inline( $sleutel, $pad ) {
    $GLOBALS['stijlen'][ $sleutel ] = $pad;
}

/**
 * Bewaar een aangemeld script.
 *
 * @param string $sleutel Scriptnaam.
 * @param string $pad Bestandsnaam.
 * @param array  $vereist Afhankelijkheden.
 * @param string $versie Pluginversie.
 * @param bool   $onderaan Plaatsing in de footer.
 */
function wp_enqueue_script( $sleutel, $pad, $vereist, $versie, $onderaan ) {
    $GLOBALS['scripts'][ $sleutel ] = array( $pad, $vereist, $versie, $onderaan );
}

/**
 * Geef de sleutel uit het tekstregister terug.
 *
 * @param string $sleutel Tekstsleutel.
 * @return string
 */
function sfp_page_config_tekst( $sleutel ) {
    return $sleutel;
}

/**
 * Leg de labels voor de gedeelde bediening vast.
 *
 * @param string $sleutel Scriptnaam.
 * @param string $naam Objectnaam.
 * @param array  $labels Tekstwaarden.
 */
function wp_localize_script( $sleutel, $naam, $labels ) {
    $GLOBALS['labels'][ $sleutel ][ $naam ] = $labels;
}

require dirname( __DIR__ ) . '/includes/diensten.php';

if ( array( 'sfp_page_config_dienst_start', 5 ) !== $acties['wp'] ) {
    throw new RuntimeException( 'De diensten moeten na de hoofdquery starten.' );
}
$wit      = '<!-- wp:sfp/held {"variant":"wit"} -->';
$diensten = array(
    'dps' => array( 22577, 26376, 2387 ),
    'cvd' => array( 23123, 23276, 23130 ),
    'dga' => array( 23131, 23135, 23145 ),
    'dst' => array( 23270, 23275, 23291 ),
);
$typen    = array( 'training', 'coaching', 'incompany' );
$situatie = 'pagina';
$pagina   = new WP_Post();
$filters  = array();

foreach ( $diensten as $eigenaar => $nummers ) {
    foreach ( $nummers as $index => $nummer ) {
        $pagina->ID           = $nummer;
        $pagina->post_content = "\n  " . $wit;
        foreach ( array( 'dps', 'cvd', 'dga', 'dst', 'sfp', 'sws', 'fl', 'slb', '' ) as $merk ) {
            if ( $merk === $eigenaar ) {
                if ( sfp_page_config_dienst_type() !== $typen[ $index ] || sfp_page_config_dienst_merk() !== $merk ) {
                    throw new RuntimeException( "Onjuiste selectie van $merk $nummer." );
                }
            } else {
                sfp_dienst_uitgesloten( "ander merk $merk bij $nummer" );
            }
        }
    }
}

/**
 * Een uitgesloten pagina mag ook geen scripts of blokfilters activeren.
 *
 * @param string $reden Uitsluitingsgrond.
 * @throws RuntimeException Wanneer de dienst toch actief is.
 */
function sfp_dienst_uitgesloten( $reden ) {
    sfp_page_config_dienst_start();
    if ( '' !== sfp_page_config_dienst_type() || '' !== sfp_page_config_dienst_merk() || $GLOBALS['filters'] || isset( $GLOBALS['acties']['wp_enqueue_scripts'] ) ) {
        throw new RuntimeException( "Onterechte selectie bij $reden." );
    }
}

$merk       = 'dps';
$pagina->ID = 22577;
foreach ( array( 'vroeg', 'editor', 'json', 'bericht', 'voorpagina', 'feed', 'embed' ) as $situatie ) {
    sfp_dienst_uitgesloten( $situatie );
}
$situatie   = 'pagina';
$pagina->ID = 22578;
sfp_dienst_uitgesloten( 'andere pagina' );
$pagina = (object) array( 'ID' => 22577 );
sfp_dienst_uitgesloten( 'geen WP_Post' );
$pagina     = new WP_Post();
$pagina->ID = 22577;
foreach ( array( '', '<!-- wp:sfp/held {} -->', '<!-- wp:sfp/held {"variant":"foto"} -->', '<!-- wp:sfp/sectie {"variant":"wit"} -->' . $wit ) as $inhoud ) {
    $pagina->post_content = $inhoud;
    sfp_dienst_uitgesloten( 'ontbrekend of afwijkend eerste blok' );
}

// Dezelfde pagina heeft weer de witte held. De eerdere uitsluiting mag niet blijven hangen.
$pagina->post_content = $wit;
sfp_page_config_dienst_start();
$klassen = $filters['body_class']( array( 'bestaand' ) );
if ( array( 'bestaand', 'sfp-dienst-v2', 'sfp-dienst-dps', 'sfp-dienst-training' ) !== $klassen || $pagina->post_content !== $wit ) {
    throw new RuntimeException( 'Bodyklassen of opgeslagen inhoud wijken af.' );
}
$paden = $filters['rocket_delay_js_exclusions']( array( 'bestaand', 'sfp-page-config/assets/dienst-' ) );
if ( 4 !== count( $paden ) || array_diff( array( 'bestaand', 'sfp-page-config/assets/dienst-', '/themes/astra/assets/js/', 'astra_thememenu_toggle_style' ), $paden ) ) {
    throw new RuntimeException( 'Controleer de bescherming tegen uitgesteld laden.' );
}
if ( array( 'sfp_page_config_dienst_assets', 60 ) !== $acties['wp_enqueue_scripts'] ) {
    throw new RuntimeException( 'De dienstenbestanden zijn niet aangemeld.' );
}
sfp_page_config_dienst_assets();
foreach ( array( 'home-randen', 'dienst-opening', 'dienst-inhoud', 'dienst-programma', 'dienst-pakketten', 'dienst-contact' ) as $naam ) {
    if ( $naam . '.css' !== $stijlen[ 'sfp-' . $naam ] ) {
        throw new RuntimeException( "Stijl ontbreekt voor $naam." );
    }
}
foreach ( array( 'home-randen', 'dienst-opening', 'dienst-inhoud', 'home-contact', 'dienst-contact' ) as $naam ) {
    if ( array( $naam . '.js', array(), SFP_PAGE_CONFIG_VERSION, true ) !== $scripts[ 'sfp-' . $naam ] ) {
        throw new RuntimeException( "Script ontbreekt voor $naam." );
    }
}
if ( 'logostrook_vorige' !== $labels['sfp-home-randen']['sfpHomeRanden']['previous'] ) {
    throw new RuntimeException( 'De gedeelde logostrook mist haar tekstregister.' );
}
echo "Diensten. 12 juiste selecties, 96 merkafwijzingen, pagina- en blokcontrole en registratie akkoord.\n";
