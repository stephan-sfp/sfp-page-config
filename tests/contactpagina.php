<?php
/**
 * Afbakening van de zeven contactpagina's. Draai met php tests/contactpagina.php.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );

/** Minimale hoofdquery met kunstmatige blokken. */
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

    /**
     * Publicatiestatus.
     *
     * @var string
     */
    public $post_status = 'publish';

    /**
     * Bovenliggende pagina.
     *
     * @var int
     */
    public $post_parent = 0;

    /**
     * Leeg voor openbare testpagina's.
     *
     * @var string
     */
    public $post_password = '';
}

/** Geef het gekozen merk terug zonder een website te benaderen. */
function sfp_page_config_functies_site() {
    return $GLOBALS['merk'];
}

/** Lever uitsluitend de lokale testpagina. */
function get_queried_object() {
    return $GLOBALS['pagina'];
}

/** Lever het nummer van de hoofdquery. */
function get_queried_object_id() {
    return get_queried_object()->ID;
}

/** Lever eventueel een afwijkend paginanummer in een tweede lus. */
function get_the_id() {
    return get_queried_object_id() + (int) ( 'ander' === $GLOBALS['situatie'] );
}

/** Simuleer een extra query op dezelfde pagina. */
function is_main_query() {
    return 'extra' !== $GLOBALS['situatie'];
}

/** Simuleer uitvoer buiten de berichtenlus. */
function in_the_loop() {
    return 'buiten' !== $GLOBALS['situatie'];
}

/** Bootst het beheer na. */
function is_admin() {
    return 'beheer' === $GLOBALS['situatie'];
}

/**
 * De hoofdquery is pas na wp beschikbaar.
 *
 * @param string $actie WordPress-actie.
 * @return int
 */
function did_action( $actie ) {
    return (int) ( 'wp' === $actie && 'vroeg' !== $GLOBALS['situatie'] );
}

/** Simuleer een JSON-verzoek. */
function wp_is_json_request() {
    return 'json' === $GLOBALS['situatie'];
}

/** Simuleer een bericht met hetzelfde nummer. */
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

/** Simuleer een voorbeeldweergave. */
function is_preview() {
    return 'voorbeeld' === $GLOBALS['situatie'];
}

/** Simuleer een ingesloten weergave. */
function is_embed() {
    return 'embed' === $GLOBALS['situatie'];
}

/**
 * Leg de actie vast zonder WordPress te starten.
 *
 * @param string   $haak Actie.
 * @param callable $functie Functie.
 */
function add_action( $haak, $functie ) {
    $GLOBALS['acties'][ $haak ] = $functie;
}

/**
 * Bewaar de geregistreerde filter voor de controle van de uitvoer.
 *
 * @param string   $haak Filter.
 * @param callable $functie Functie.
 */
function add_filter( $haak, $functie ) {
    $GLOBALS['filters'][ $haak ] = $functie;
}

/**
 * Verwijder alleen de opgegeven blokfilter.
 *
 * @param string   $haak Filter.
 * @param callable $functie Functie.
 */
function remove_filter( $haak, $functie ) {
    if ( ( $GLOBALS['filters'][ $haak ] ?? null ) === $functie ) {
        unset( $GLOBALS['filters'][ $haak ] );
    }
}

/**
 * De geselecteerde site en pagina mogen buiten het bereik niets laden.
 *
 * @param string $reden Uitsluitingsgrond.
 * @throws RuntimeException Wanneer de contactpagina toch actief is.
 */
function sfp_contact_uitgesloten( $reden ) {
    $GLOBALS['acties']  = array();
    $GLOBALS['filters'] = array();
    $GLOBALS['start']();
    if ( '' !== sfp_page_config_contact_merk() || $GLOBALS['acties'] || $GLOBALS['filters'] ) {
        throw new RuntimeException( "Contactpagina ten onrechte actief bij $reden." );
    }
}

require dirname( __DIR__ ) . '/includes/contactpagina.php';
$start = $acties['wp'] ?? null;
if ( ! is_callable( $start ) ) {
    throw new RuntimeException( 'De selectie moet na de hoofdquery starten.' );
}

// De verwachte selectie staat los van de tabel in de plugin.
$selectie = array(
    'dps' => array( 703, 1801, 'bericht' ),
    'cvd' => array( 2761, 23158, 'bericht' ),
    'dga' => array( 2117, 23142, 'bericht' ),
    'dst' => array( 28, 23075, 'bericht' ),
    'sws' => array( 382, 441, 'request' ),
    'slb' => array( 289, 283, 'call' ),
    'fl'  => array( 2811, 3043, 'mensagem' ),
);
foreach ( $selectie as $eigenaar => [ $nummer, $formulier, $anker ] ) {
    $situatie             = 'pagina';
    $pagina               = new WP_Post();
    $pagina->ID           = $nummer;
    $inhoud               = '<!-- wp:sfp/sectie {"anker":"' . $anker . '"} -->'
        . '<!-- wp:srfm/form {"blockId":"voorbeeld","id":' . $formulier . '} /-->'
        . '<!-- /wp:sfp/sectie -->';
    $pagina->post_content = $inhoud;
    $merk                 = $eigenaar;
    if ( sfp_page_config_contact_merk() !== $eigenaar ) {
        throw new RuntimeException( "Contactpagina ontbreekt voor $eigenaar $nummer." );
    }
    foreach ( array_merge( array_keys( $selectie ), array( 'sfp', '' ) ) as $merk ) {
        if ( $merk !== $eigenaar ) {
            sfp_contact_uitgesloten( "site '$merk' met pagina $nummer van $eigenaar" );
        }
    }
    $merk = $eigenaar;
    foreach ( array( 'vroeg', 'beheer', 'json', 'bericht', 'voorpagina', 'feed', 'embed', 'voorbeeld' ) as $situatie ) {
        sfp_contact_uitgesloten( "$eigenaar $situatie" );
    }
    $situatie = 'pagina';
    $bewaard  = $pagina;
    $pagina   = (object) (array) $bewaard;
    sfp_contact_uitgesloten( "$eigenaar geen WP_Post" );
    $pagina     = $bewaard;
    $pagina->ID = $nummer + 1;
    sfp_contact_uitgesloten( "$eigenaar andere pagina" );
    $pagina->ID          = $nummer;
    $pagina->post_status = 'draft';
    sfp_contact_uitgesloten( "$eigenaar concept" );
    $pagina->post_status = 'publish';
    $pagina->post_parent = 1;
    sfp_contact_uitgesloten( "$eigenaar onderliggende pagina" );
    $pagina->post_parent   = 0;
    $pagina->post_password = 'afgeschermd';
    sfp_contact_uitgesloten( "$eigenaar afgeschermde pagina" );
    $pagina->post_password = '';
    $fouten                = array(
        '',
        $inhoud . $inhoud,
        str_replace( (string) $formulier, $formulier . '0', $inhoud ),
        str_replace( (string) $formulier, '"' . $formulier . '"', $inhoud ),
        str_replace( (string) $formulier, 'ongeldig', $inhoud ),
    );
    foreach ( $fouten as $afwijkend ) {
        $pagina->post_content = $afwijkend;
        sfp_contact_uitgesloten( "$eigenaar ontbrekend of afwijkend formulier" );
    }
    $pagina->post_content = $inhoud;
    $start();
    $verwacht = array( 'bestaand', 'sfp-contactpagina', 'sfp-contactpagina--' . $merk );
    if ( 'bericht' === $anker ) {
        $verwacht[] = 'sfp-contact-nl';
    }
    if ( ! isset( $filters['body_class'], $filters['the_content'], $acties['wp_enqueue_scripts'] )
        || $verwacht !== $filters['body_class']( array( 'bestaand' ) ) || $pagina->post_content !== $inhoud ) {
        throw new RuntimeException( "Registratie, bodyklassen of opgeslagen inhoud wijken af bij $merk." );
    }
    foreach ( array( 'ander', 'extra', 'buiten' ) as $situatie ) {
        if ( $filters['the_content']( $inhoud ) !== $inhoud ) {
            throw new RuntimeException( "Opmaak buiten de hoofdinhoud bij $merk $situatie." );
        }
    }
}
echo "Zeven contactpagina’s. Selectie, uitsluitingen en behoud van broninhoud akkoord.\n";
