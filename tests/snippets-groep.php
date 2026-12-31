<?php
/**
 * Run with: php tests/snippets-groep.php
 *
 * Snippetbeheer, groepen (3.22.2): een snippet in een bestaande groep zetten
 * via /sfp/v1/snippets/<id>/groep, zoals het snippet "Snippets beheren via
 * REST" dat deed. Geen nieuwe groepen, wel een melding met de bestaande.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}
error_reporting( E_ALL );
set_error_handler(
    function ( $s, $m, $f, $l ) {
        throw new ErrorException( $m, 0, $s, $f, $l );
    }
);
define( 'ABSPATH', __DIR__ . '/' );

/** Stelt een WordPress-fout voor. */
class WP_Error {
    /**
     * Foutcode.
     *
     * @var string
     */
    public $code;
    /**
     * Aanvullende foutgegevens.
     *
     * @var mixed
     */
    public $data;

    /**
     * Initialiseert het testobject.
     *
     * @param string $c Foutcode.
     * @param string $m Foutmelding.
     * @param mixed  $d Aanvullende foutgegevens.
     */
    public function __construct( $c, $m = '', $d = array() ) {
        $this->code = $c;
        $this->data = $d; }
}
/** Stelt een WordPress-bericht voor. */
class WP_Post {
    /**
     * Bericht-ID.
     *
     * @var int
     */
    public $ID;
    /**
     * Berichttype.
     *
     * @var string
     */
    public $post_type = 'asenha_code_snippet';
    /**
     * Publicatiestatus.
     *
     * @var string
     */
    public $post_status = 'publish';

    /**
     * Initialiseert het testobject.
     *
     * @param int $id ID van het testobject.
     */
    public function __construct( $id ) {
        $this->ID = $id; }
}
$GLOBALS['routes'] = array();
$GLOBALS['taxen']  = array( 'asenha_code_snippet_category' );
$GLOBALS['termen'] = array(
    'Formulieren' => 5,
    'Beheer'      => 6,
);
$GLOBALS['gezet']  = array();
$GLOBALS['opties'] = array();

/** Vervangt de registratie van een WordPress-actie. */
function add_action() {}

/**
 * Controleert of de waarde een WordPress-fout voorstelt.
 *
 * @param mixed $x Te verwerken waarde.
 */
function is_wp_error( $x ) {
    return $x instanceof WP_Error; }

/**
 * Haalt een bericht uit de testgegevens.
 *
 * @param mixed $id Bericht of bericht-ID.
 */
function get_post( $id ) {
    return 7 === (int) $id ? new WP_Post( 7 ) : null; }

/**
 * Geeft de taxonomieën van het opgegeven objecttype.
 *
 * @param mixed $t Berichttype.
 */
function get_object_taxonomies( $t ) {
    return $GLOBALS['taxen']; }

/**
 * Bootst het opvragen van een term na.
 *
 * @param string $veld Veld waarop wordt gezocht.
 * @param string $naam Gezochte waarde.
 * @param string $tax  Naam van de taxonomie.
 */
function get_term_by( $veld, $naam, $tax ) {
    return isset( $GLOBALS['termen'][ $naam ] ) ? (object) array(
        'term_id' => $GLOBALS['termen'][ $naam ],
        'name'    => $naam,
    ) : false;
}

/**
 * Geeft de termen uit de testgegevens.
 *
 * @param array $a Selectiecriteria.
 */
function get_terms( $a ) {
    return array_keys( $GLOBALS['termen'] ); }

/**
 * Vervangt de koppeling van termen aan een bericht.
 *
 * @param int    $id        ID van het testobject.
 * @param array  $ids       Geselecteerde ID’s.
 * @param string $tax       Naam van de taxonomie.
 * @param bool   $toevoegen Of bestaande termen behouden blijven.
 */
function wp_set_object_terms( $id, $ids, $tax, $toevoegen ) {
    $GLOBALS['gezet'][ $id ] = array( $ids, $tax, $toevoegen );
    return $ids; }

/**
 * Geeft de termen bij het testbericht.
 *
 * @param int    $id  ID van het testobject.
 * @param string $tax Naam van de taxonomie.
 */
function get_the_terms( $id, $tax ) {
    if ( empty( $GLOBALS['gezet'][ $id ] ) ) {
        return false;
    }
    $namen = array_flip( $GLOBALS['termen'] );
    return array_map(
        function ( $t ) use ( $namen ) {
            return (object) array( 'name' => $namen[ $t ] );
        },
        $GLOBALS['gezet'][ $id ][0]
    );
}

/**
 * Verzamelt de waarden van één veld uit een lijst.
 *
 * @param array  $l Te doorzoeken lijst.
 * @param string $v Opgevraagd veld.
 */
function wp_list_pluck( $l, $v ) {
    return array_map(
        function ( $o ) use ( $v ) {
            return $o->$v;
        },
        $l
    ); }

/**
 * Leest een optie uit de testinstellingen.
 *
 * @param string $k Optienaam.
 * @param mixed  $d Waarde bij een ontbrekende optie.
 */
function get_option( $k, $d = false ) {
    return $GLOBALS['opties'][ $k ] ?? $d; }

/**
 * Bewaart een optie in de testinstellingen.
 *
 * @param string $k Optienaam.
 * @param mixed  $v Nieuwe waarde.
 */
function update_option( $k, $v ) {
    $GLOBALS['opties'][ $k ] = $v; }

/**
 * Formatteert een datum in de testomgeving.
 *
 * @param string $f Gewenste datumnotatie.
 */
function wp_date( $f ) {
    return '2026-11-01 20:00:00'; }

/** Geeft de huidige testgebruiker. */
function wp_get_current_user() {
    return (object) array( 'user_login' => 'claude-api' ); }

/**
 * Vervangt de registratie van een REST-route.
 *
 * @param string $ns Naamruimte.
 * @param string $r  REST-route.
 * @param array  $a  Instellingen van de route.
 */
function register_rest_route( $ns, $r, $a ) {
    $GLOBALS['routes'][ $r ] = $a; }

require dirname( __DIR__ ) . '/includes/snippets.php';

$checks = 0;

/**
 * Vergelijkt de werkelijke uitkomst met de verwachte waarde.
 *
 * @param mixed  $e Verwachte uitkomst.
 * @param mixed  $a Werkelijke uitkomst.
 * @param string $m Omschrijving van de controle.
 * @throws RuntimeException Als de werkelijke waarde afwijkt van de verwachting.
 */
function same( $e, $a, $m ) {
    global $checks;
    ++$checks;
    if ( $e !== $a ) {
        throw new RuntimeException( $m . ': expected ' . var_export( $e, true ) . ', got ' . var_export( $a, true ) );
    }
}

same( 'asenha_code_snippet_category', sfp_page_config_snippets_groep_tax(), 'taxonomie gevonden' );
same( array(), sfp_page_config_snippets_groepen( 7 ), 'nog geen groep' );
same( array( 'Formulieren' ), sfp_page_config_snippets_zet_groep( 7, ' Formulieren ' ), 'groep gezet' );
same( array( array( 5 ), 'asenha_code_snippet_category', false ), $GLOBALS['gezet'][7], 'vervangt, voegt niet toe' );
same( 'Formulieren', end( $GLOBALS['opties']['sfp_page_config_snippets_log'] )['groep'], 'in het logboek' );

$fout = sfp_page_config_snippets_zet_groep( 7, 'Bestaat niet' );
same( 'sfp_snippets_groep_onbekend', $fout->code, 'onbekende groep' );
same( 404, $fout->data['status'], '404' );
same( array( 'Formulieren', 'Beheer' ), $fout->data['groepen'], 'bestaande groepen in de melding' );
same( 400, sfp_page_config_snippets_zet_groep( 7, '  ' )->data['status'], 'lege naam' );
same( 404, sfp_page_config_snippets_zet_groep( 8, 'Beheer' )->data['status'], 'onbekend snippet' );

$GLOBALS['taxen'] = array( 'iets_anders', 'nog_een' );
same( '', sfp_page_config_snippets_groep_tax(), 'geen herkenbare taxonomie' );
same( 503, sfp_page_config_snippets_zet_groep( 7, 'Beheer' )->data['status'], 'geen groepen bij ASE' );
$GLOBALS['taxen'] = array( 'asenha_code_snippet_category' );

sfp_page_config_snippets_rest();
same( true, isset( $GLOBALS['routes']['/snippets/(?P<id>\d+)/groep'] ), 'route groep' );
same( 'POST', $GLOBALS['routes']['/snippets/(?P<id>\d+)/groep']['methods'], 'POST' );
foreach ( array( '/snippets', '/snippets/(?P<id>\d+)', '/snippets/(?P<id>\d+)/actief', '/snippets/(?P<id>\d+)/prullenbak' ) as $r ) {
    same( true, isset( $GLOBALS['routes'][ $r ] ), 'bestaande route ' . $r );
}
same( true, false !== strpos( file_get_contents( dirname( __DIR__ ) . '/includes/snippets.php' ), "'groepen'      => sfp_page_config_snippets_groepen(" ), 'groepen in de lijst' );

echo "OK: {$checks} checks\n";
