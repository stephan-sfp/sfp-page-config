<?php
/**
 * Lokale controles van de centrale keuzelijst en de laatste geldige stand.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}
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
     * Initialiseert het testobject.
     *
     * @param string $code Foutcode.
     */
    public function __construct( $code ) {
        $this->code = $code;
    }
}

/** Vervangt de registratie van een WordPress-actie. */
function add_action() {}

/** Vervangt de registratie van een WordPress-filter. */
function add_filter() {}

/**
 * Vervangt het ontleden van een URL.
 *
 * @param string $url  Webadres.
 * @param int    $deel Gevraagd URL-onderdeel.
 */
function wp_parse_url( $url, $deel ) {
    return parse_url( $url, $deel );
}

/** Bouwt een URL voor de testsite. */
function home_url() {
    return 'https://' . $GLOBALS['domein'] . '/';
}

/**
 * Leest een optie uit de testinstellingen.
 *
 * @param string $sleutel Optienaam.
 * @param mixed  $norm    Waarde bij een ontbrekende optie.
 */
function get_option( $sleutel, $norm ) {
    return $GLOBALS['opties'][ $sleutel ] ?? $norm;
}

/** Geeft aan of de proef in de beheeromgeving draait. */
function is_admin() {
    return $GLOBALS['beheer'];
}

/**
 * Bootst de controle op een pagina na.
 *
 * @param int $id ID van het testobject.
 */
function is_page( $id ) {
    return $id === $GLOBALS['pagina'];
}

/** Geeft aan of de proef de voorpagina betreft. */
function is_front_page() {
    return 377 === $GLOBALS['pagina'];
}

/**
 * Controleert of de waarde een WordPress-fout voorstelt.
 *
 * @param mixed $antwoord Antwoord van het testverzoek.
 */
function is_wp_error( $antwoord ) {
    return $antwoord instanceof WP_Error;
}

/**
 * Bootst een HTTP-verzoek na.
 *
 * @param string $url  Webadres.
 * @param mixed  $args Argumenten voor de aanroep.
 * @throws RuntimeException Bij een ander adres dan de vaste bron.
 */
function wp_safe_remote_get( $url, $args ) {
    if ( 'https://schoolforprofessionals.com/wp-json/sfp/v1/functies/dps' !== $url || 0 !== $args['redirection'] ) {
        throw new RuntimeException( 'Ander doel dan de vaste bron.' );
    }
    return $GLOBALS['bron'];
}

/**
 * Leest de inhoud van het gesimuleerde antwoord.
 *
 * @param mixed $antwoord Antwoord op het testverzoek.
 */
function wp_remote_retrieve_body( $antwoord ) {
    return json_encode( $antwoord );
}

/** Leest de statuscode van het gesimuleerde antwoord. */
function wp_remote_retrieve_response_code() {
    return 200;
}

/**
 * Vergelijkt de werkelijke uitkomst met de verwachte waarde.
 *
 * @param mixed $verwacht Verwachte uitkomst.
 * @param mixed $waarde   Te verwerken waarde.
 * @throws RuntimeException Bij een onverwachte waarde.
 */
function sfp_test_keuze( $verwacht, $waarde ) {
    if ( $waarde !== $verwacht ) {
        throw new RuntimeException( 'Onverwachte waarde bij controle ' . ( 1 + $GLOBALS['aantal'] ) );
    }
    ++$GLOBALS['aantal'];
}

require dirname( __DIR__ ) . '/includes/functies.php';

$aantal = 0;
$beheer = false;
$pagina = 377;
$sites  = sfp_page_config_functies_sites();
sfp_test_keuze( 8, count( $sites ) );
foreach ( $sites as $code => $host ) {
    $domein = 'www.' . $host;
    sfp_test_keuze( $code, sfp_page_config_functies_site() );
    sfp_test_keuze( 'sws' === $code, sfp_page_config_functie_actief( 'koppen' ) );
    sfp_test_keuze( false, sfp_page_config_functie_actief( 'onbekend' ) );
    sfp_test_keuze( true, sfp_page_config_functie_actief( 'portretten' ) );
    sfp_test_keuze( true, sfp_page_config_functies_beheer( array() )['functies']['portretten']['keuzes'][ $code ] );
    $keuze = sfp_page_config_functies_wijzig(
        array(),
        array(
            'versie'      => 0,
            'wijzigingen' => array( 'portretten' => array( $code => false ) ),
        )
    );
    sfp_test_keuze( array( $code => false ), $keuze['keuzes']['portretten'] );
    sfp_test_keuze( false, isset( $keuze['keuzes']['koppen'] ) );
    sfp_test_keuze( false, sfp_page_config_functies_selectie( $keuze, $code )['keuzes']['portretten'] );
    $invoer = array(
        'versie'      => 0,
        'wijzigingen' => array( 'koppen' => array( $code => true ) ),
    );
    $stand  = sfp_page_config_functies_wijzig( array(), $invoer );
    sfp_test_keuze( 1, $stand['versie'] );
    sfp_test_keuze( 'sfp_functies_conflict', sfp_page_config_functies_wijzig( $stand, $invoer )->code );
    $invoer['versie'] = 1;
    sfp_test_keuze( $stand, sfp_page_config_functies_wijzig( $stand, $invoer ) );
    $keuzes = sfp_page_config_functies_beheer( $stand )['functies']['koppen']['keuzes'];
    foreach ( $sites as $ander => $d ) {
        sfp_test_keuze( $ander === $code ? true : ( 'sws' === $ander ? null : false ), $keuzes[ $ander ] );
    }
}
$domein = $sites['sws'];
$beheer = true;
sfp_test_keuze( false, sfp_page_config_functie_actief( 'koppen' ) );
$beheer = false;
$pagina = 378;
sfp_test_keuze( false, sfp_page_config_functie_actief( 'koppen' ) );
foreach ( array( 1, '1', null, 'false', array(), new stdClass() ) as $ongeldig ) {
    $vraag = array(
        'versie'      => 0,
        'wijzigingen' => array(
            'koppen' => array(
                'sfp' => true,
                'dga' => $ongeldig,
            ),
        ),
    );
    sfp_test_keuze( 'sfp_functies_invoer', sfp_page_config_functies_wijzig( array(), $vraag )->code );
}
foreach ( array( array(), array( 'koppen' => array( 'test' => true ) ), array( 'anders' => array( 'dps' => true ) ) ) as $rij ) {
    sfp_test_keuze(
        'sfp_functies_invoer',
        sfp_page_config_functies_wijzig(
            array(),
            array(
                'versie'      => 0,
                'wijzigingen' => $rij,
            )
        )->code
    );
}
$domein = 'speakwithsteve.com.example.org';
sfp_test_keuze( false, sfp_page_config_functies_site() );
sfp_test_keuze( false, sfp_page_config_functie_actief( 'portretten' ) );
sfp_test_keuze( false, sfp_page_config_functies_ophalen() );
$domein = $sites['dps'];
$kopie  = array(
    'site'   => 'dps',
    'versie' => 4,
    'keuzes' => array( 'koppen' => true ),
);
$opties = array( 'sfp_page_config_functies_kopie' => $kopie );
foreach ( array(
    array( 'site' => 'sws' ),
    array( 'versie' => 3 ),
    array( 'schema' => 2 ),
    array( 'keuzes' => array() ),
    array( 'keuzes' => array( 'koppen' => 1 ) ),
    array( 'keuzes' => array( 'koppen' => false ) ),
) as $verschil ) {
    $bron = array_merge( $kopie, array( 'schema' => 1 ), $verschil );
    sfp_test_keuze( true, is_wp_error( sfp_page_config_functies_ophalen() ) );
    sfp_test_keuze( true, sfp_page_config_functie_actief( 'koppen' ) );
}
$bron = array_merge( $kopie, array( 'schema' => 1 ) );
sfp_test_keuze( true, is_wp_error( sfp_page_config_functies_ophalen() ) );
sfp_test_keuze( true, sfp_page_config_functie_actief( 'koppen' ) );
sfp_test_keuze( true, sfp_page_config_functie_actief( 'portretten' ) );
// Gelijke stand na synchronisatie. Deze losse test gebruikt geen database.
$kopie['keuzes']['portretten']            = false;
$opties['sfp_page_config_functies_kopie'] = $kopie;
$bron                                     = array_merge( $kopie, array( 'schema' => 1 ) );
sfp_test_keuze( true, sfp_page_config_functies_ophalen() );
sfp_test_keuze( false, sfp_page_config_functie_actief( 'portretten' ) );

/**
 * Vervangt de registratie van een REST-route.
 *
 * @param string $ruimte Naamruimte.
 * @param string $pad    REST-route.
 * @param array  $opties Instellingen van de route.
 */
function register_rest_route( $ruimte, $pad, $opties ) {
    $GLOBALS['routes'][ $ruimte . $pad ] = $opties;
}

/**
 * Bootst de rechtencontrole voor de testgebruiker na.
 *
 * @param string $recht Vereist recht.
 */
function current_user_can( $recht ) {
    return 'manage_options' === $recht && $GLOBALS['beheer'];
}

$routes = array();
sfp_page_config_functies_rest();
$pad = 'sfp/v1/beheer/functies/ververs';
sfp_test_keuze( 'POST', $routes[ $pad ]['methods'] );
sfp_test_keuze( false, $routes[ $pad ]['permission_callback']() );
$beheer = true;
sfp_test_keuze( true, $routes[ $pad ]['permission_callback']() );
$bron = array();
sfp_test_keuze( 'sfp_functies_sync', $routes[ $pad ]['callback']()->code );
sfp_test_keuze( $kopie, $opties['sfp_page_config_functies_kopie'] );
$routes = array();
$domein = $sites['sfp'];
sfp_page_config_functies_rest();
sfp_test_keuze( false, isset( $routes[ $pad ] ) );
sfp_test_keuze( true, $routes['sfp/v1/beheer/functies']['permission_callback']() );
echo "OK: $aantal checks\n";
