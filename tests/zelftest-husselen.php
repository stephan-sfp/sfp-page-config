<?php
/**
 * Run with: php tests/zelftest-husselen.php (schakelaar Husselen, 3.13.3)
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}
error_reporting( E_ALL );
set_error_handler(
    function ( $severity, $message, $file, $line ) {
        throw new ErrorException( $message, 0, $severity, $file, $line );
    }
);
define( 'ABSPATH', __DIR__ . '/' );
define( 'SFP_PAGE_CONFIG_DIR', dirname( __DIR__ ) . '/' );
define( 'SFP_PAGE_CONFIG_URL', 'https://example.test/wp-content/plugins/sfp-page-config/' );
define( 'SFP_PAGE_CONFIG_VERSION', 'test' );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );

/* ---------- Kleine WordPress-stubs ---------- */

$GLOBALS['options']     = array();
$GLOBALS['transients']  = array();
$GLOBALS['test_posts']  = array();
$GLOBALS['meta']        = array();
$GLOBALS['test_locale'] = 'nl_NL';
$GLOBALS['admin']       = false;

/**
 * Controleert schrijfrechten in de tijdelijke testmap.
 *
 * @param string $pad Te controleren bestandspad.
 */
function wp_is_writable( $pad ) {
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- De vervanger van wp_is_writable controleert alleen de tijdelijke testmap.
    return is_writable( $pad );
}

/**
 * Leest een optie uit de testinstellingen.
 *
 * @param string $k Optienaam.
 * @param mixed  $d Waarde bij een ontbrekende optie.
 */
function get_option( $k, $d = false ) {
    return $GLOBALS['options'][ $k ] ?? $d;
}

/**
 * Bewaart een optie in de testinstellingen.
 *
 * @param string $k Optienaam.
 * @param mixed  $v Nieuwe waarde.
 */
function update_option( $k, $v ) {
    $GLOBALS['options'][ $k ] = $v;
    return true;
}

/**
 * Verwijdert een optie uit de tijdelijke instellingen.
 *
 * @param string $k Op te vragen sleutel.
 */
function delete_option( $k ) {
    unset( $GLOBALS['options'][ $k ] );
    return true;
}

/**
 * Leest een tijdelijke testwaarde.
 *
 * @param string $k Op te vragen sleutel.
 */
function get_transient( $k ) {
    return $GLOBALS['transients'][ $k ] ?? false;
}

/**
 * Bewaart een tijdelijke waarde voor de test.
 *
 * @param string $k Naam van de tijdelijke waarde.
 * @param mixed  $v Te bewaren waarde.
 * @param int    $t Geldigheidsduur in seconden.
 */
function set_transient( $k, $v, $t = 0 ) {
    $GLOBALS['transients'][ $k ] = $v;
    return true;
}

/**
 * Verwijdert de tijdelijke testwaarde.
 *
 * @param string $k Op te vragen sleutel.
 */
function delete_transient( $k ) {
    unset( $GLOBALS['transients'][ $k ] );
    return true;
}

/** Vervangt de registratie van een WordPress-actie. */
function add_action() {}

/** Vervangt de registratie van een WordPress-filter. */
function add_filter() {}

/** Controleert of een actie in de testomgeving is gekoppeld. */
function has_action() {
    return false;
}

/** Bootst een WordPress-actie na. */
function do_action() {}

/**
 * Bootst de verwerking van filterwaarden na.
 *
 * @param string $hook  Naam van de hook.
 * @param mixed  $value Te filteren waarde.
 */
function apply_filters( $hook, $value ) {
    return $value;
}

/** Geeft aan of de proef in de beheeromgeving draait. */
function is_admin() {
    return $GLOBALS['admin'];
}

/** Geeft de taalcode van de testomgeving. */
function get_locale() {
    return $GLOBALS['test_locale'];
}

/** Geeft de taalcode van de testomgeving. */
function determine_locale() {
    return $GLOBALS['test_locale'];
}

/**
 * Bouwt een URL voor de testsite.
 *
 * @param string $path Pad.
 */
function home_url( $path = '' ) {
    return 'https://example.test' . $path;
}

/**
 * Vervangt het verwijderen van schuine strepen uit de invoer.
 *
 * @param mixed $v Te verwerken waarde.
 */
function wp_unslash( $v ) {
    return is_array( $v ) ? array_map( 'wp_unslash', $v ) : ( is_string( $v ) ? stripslashes( $v ) : $v );
}

/**
 * Vervangt het verwijderen van HTML-tags.
 *
 * @param string $s Te verwerken inhoud.
 */
function wp_strip_all_tags( $s ) {
    return trim( strip_tags( (string) $s ) );
}

/**
 * Vervangt de opschoning van een tekstveld.
 *
 * @param string $s Te verwerken tekst.
 */
function sanitize_text_field( $s ) {
    return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $s ) ) );
}

/**
 * Vervangt de opschoning van een tekst met regeleinden.
 *
 * @param string $s Te verwerken tekst.
 */
function sanitize_textarea_field( $s ) {
    return trim( strip_tags( (string) $s ) );
}

/**
 * Vervangt de opschoning van een sleutel.
 *
 * @param string $s Te verwerken tekst.
 */
function sanitize_key( $s ) {
    return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) );
}

/**
 * Vervangt de opschoning van een e-mailadres.
 *
 * @param string $s Te controleren e-mailadres.
 */
function sanitize_email( $s ) {
    return filter_var( trim( (string) $s ), FILTER_VALIDATE_EMAIL ) ? trim( (string) $s ) : '';
}

/**
 * Bootst de controle op een e-mailadres na.
 *
 * @param string $s Te controleren e-mailadres.
 */
function is_email( $s ) {
    return (bool) filter_var( (string) $s, FILTER_VALIDATE_EMAIL );
}

/**
 * Zet een testwaarde om in een geheel getal zonder teken.
 *
 * @param mixed $n Te verwerken getal.
 */
function absint( $n ) {
    return abs( (int) $n );
}

/**
 * Vervangt de opschoning van een URL in de test.
 *
 * @param string $u Webadres.
 */
function esc_url_raw( $u ) {
    $u = trim( (string) $u );
    return preg_match( '#^(https?:)?//|^/|^\#|^mailto:|^tel:#i', $u ) ? $u : '';
}

/**
 * Vervangt de escaping van een URL in de test.
 *
 * @param string $u Webadres.
 */
function esc_url( $u ) {
    return esc_url_raw( $u );
}

/**
 * Vervangt de escaping van tekst in HTML in de test.
 *
 * @param string $s Te verwerken tekst.
 */
function esc_html( $s ) {
    return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
}

/**
 * Vervangt de escaping van een HTML-attribuut in de test.
 *
 * @param string $s Te verwerken tekst.
 */
function esc_attr( $s ) {
    return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
}

/**
 * Codeert de testgegevens als JSON.
 *
 * @param mixed $v     Te coderen waarde.
 * @param int   $flags Opties voor de codering.
 */
function wp_json_encode( $v, $flags = 0 ) {
    return json_encode( $v, $flags );
}

/**
 * Vervangt het ontleden van een URL.
 *
 * @param string $url       Webadres.
 * @param int    $component Gevraagd URL-onderdeel.
 */
function wp_parse_url( $url, $component = -1 ) {
    return parse_url( $url, $component );
}

/**
 * Formatteert een datum in de testomgeving.
 *
 * @param string $format Gewenste datumnotatie.
 * @param int    $ts     Unix-tijdstempel.
 */
function wp_date( $format, $ts = null ) {
    return gmdate( $format, null === $ts ? time() : $ts );
}

/**
 * Levert een tijdstip in het gevraagde formaat.
 *
 * @param string $type Gewenst type.
 */
function current_time( $type ) {
    return 'timestamp' === $type ? time() : gmdate( 'Y-m-d H:i:s' );
}

/**
 * Formatteert een datum in de testomgeving.
 *
 * @param string $format Gewenste datumnotatie.
 * @param int    $ts     Unix-tijdstempel.
 */
function date_i18n( $format, $ts = false ) {
    return gmdate( $format, false === $ts ? time() : $ts );
}

/**
 * Geeft de status van een testbericht.
 *
 * @param int $id ID van het testobject.
 */
function get_post_status( $id ) {
    return $GLOBALS['test_posts'][ $id ]['status'] ?? false;
}

/**
 * Geeft het berichttype uit de testgegevens.
 *
 * @param int $id ID van het testobject.
 */
function get_post_type( $id ) {
    return $GLOBALS['test_posts'][ $id ]['type'] ?? false;
}

/**
 * Geeft het adres van een testbericht.
 *
 * @param mixed $id Bericht of bericht-ID.
 */
function get_permalink( $id ) {
    return isset( $GLOBALS['test_posts'][ $id ] ) ? home_url( '/' . $GLOBALS['test_posts'][ $id ]['slug'] . '/' ) : false;
}

/**
 * Geeft de titel van het testbericht.
 *
 * @param mixed $id Bericht of bericht-ID.
 */
function get_the_title( $id ) {
    return $GLOBALS['test_posts'][ $id ]['titel'] ?? '';
}

/**
 * Koppelt een test-URL aan een bericht.
 *
 * @param string $url Webadres.
 */
function url_to_postid( $url ) {
    foreach ( $GLOBALS['test_posts'] as $id => $p ) {
        if ( rtrim( $url, '/' ) === rtrim( home_url( '/' . $p['slug'] . '/' ), '/' ) || rtrim( $url, '/' ) === '/' . $p['slug'] ) {
            return $id;
        }
    }
    return 0;
}

/** Geeft de widgetindeling van de testsite. */
function wp_get_sidebars_widgets() {
    return $GLOBALS['options']['sidebars_widgets'] ?? array();
}

/**
 * Vervangt het opvragen van berichtmetadata.
 *
 * @param int    $id     ID van het testobject.
 * @param string $key    Op te vragen sleutel.
 * @param bool   $single Of één waarde wordt opgevraagd.
 */
function get_post_meta( $id, $key = '', $single = false ) {
    return $GLOBALS['meta'][ $id ][ $key ] ?? '';
}

/**
 * Bewaart een metagegeven bij het testbericht.
 *
 * @param int    $id    ID van het testobject.
 * @param string $key   Op te vragen sleutel.
 * @param mixed  $value Te verwerken waarde.
 */
function update_post_meta( $id, $key, $value ) {
    $GLOBALS['meta'][ $id ][ $key ] = is_string( $value ) ? stripslashes( $value ) : $value;
    return true;
}

/**
 * Verwijdert een metagegeven uit de testinhoud.
 *
 * @param int    $id  ID van het testobject.
 * @param string $key Op te vragen sleutel.
 */
function delete_post_meta( $id, $key ) {
    unset( $GLOBALS['meta'][ $id ][ $key ] );
    return true;
}

/**
 * Vervangt het toevoegen van schuine strepen voor opslag.
 *
 * @param mixed $v Te verwerken waarde.
 */
function wp_slash( $v ) {
    return is_string( $v ) ? addslashes( $v ) : $v;
}

/**
 * Haalt een bericht uit de testgegevens.
 *
 * @param mixed $id Bericht of bericht-ID.
 */
function get_post( $id ) {
    return null;
}

/**
 * Vervangt de opschoning van een tijdstip.
 *
 * @param string $t Te controleren tijd.
 */
function sfp_page_config_sanitize_time( $t ) {
    return preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $t ) ? (string) $t : '';
}

/**
 * Vervangt de opschoning van een kleurwaarde.
 *
 * @param string $c Te controleren kleur.
 */
function sfp_page_config_sanitize_css_color( $c ) {
    return (string) $c;
}

/**
 * Formatteert een testdatum voor de Nederlandse weergave.
 *
 * @param mixed  $date   Te verwerken datum.
 * @param string $format Gewenste datumnotatie.
 */
function sfp_page_config_format_date_nl( $date, $format = 'short' ) {
    return 'nl:' . $date;
}

$checks = 0;

/**
 * Vergelijkt de werkelijke uitkomst met de verwachte waarde.
 *
 * @param mixed  $expected Verwachte uitkomst.
 * @param mixed  $actual   Werkelijke uitkomst.
 * @param string $message  Omschrijving van de controle.
 * @throws RuntimeException Als de werkelijke waarde afwijkt van de verwachting.
 */
function same( $expected, $actual, $message ) {
    global $checks;
    ++$checks;
    if ( $expected !== $actual ) {
        throw new RuntimeException( $message . ': expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
    }
}
if ( ! function_exists( 'wp_attachment_is_image' ) ) {
    /**
     * Bootst de controle op een afbeeldingsbijlage na.
     *
     * @param int $id ID van het testobject.
     */
    function wp_attachment_is_image( $id ) {
        return false;
    }
}
if ( ! function_exists( 'get_post_mime_type' ) ) {
    /**
     * Geeft het MIME-type van de testbijlage.
     *
     * @param int $id ID van het testobject.
     */
    function get_post_mime_type( $id ) {
        return '';
    }
}
if ( ! class_exists( 'WP_Error' ) ) {
    /** Stelt een WordPress-fout voor. */
    class WP_Error {}
}
require dirname( __DIR__ ) . '/includes/instellingen.php';
require dirname( __DIR__ ) . '/includes/teksten.php';
require dirname( __DIR__ ) . '/includes/zelftest.php';
require dirname( __DIR__ ) . '/includes/zelftest-weergave.php';

$GLOBALS['checks'] = 0;
/* Een pakket met de opbouw van DPS: 40 vragen, 39 met meerdere antwoorden. */
$vragen = array();
for ( $n = 1; $n <= 40; $n++ ) {
    $vragen[] = array(
        'nr'       => $n,
        'blok'     => 'A',
        'meerdere' => 39 === $n ? true : null,
    );
}
$lang = range( 1, 40 );
shuffle( $lang ); // Volgorde in het manifest doet er niet toe.
$pakket = array(
    'manifest' => array(
        'lengtes'  => array(
            'long'  => array( 'vragen' => $lang ),
            'short' => array( 'vragen' => array( 3, 4, 5, 7, 9, 15, 16, 18, 20, 30, 31, 33, 10, 12, 38, 39 ) ),
        ),
        'weergave' => array(
            'volgorde_vragen' => 'vast',
            'volgorde_opties' => 'vast',
            'blokkop'         => 'ja',
        ),
    ),
    'inhoud'   => array( 'vragen' => $vragen ),
);

/* Standaard: aan, ook als het pakket vast zegt. */
$w = sfp_zelftest_weergave( $pakket, 'dps' );
same( 'willekeurig', $w['vragen'], 'standaard: vragen willekeurig' );
same( 'willekeurig', $w['opties'], 'standaard: opties willekeurig' );
same( false, $w['blokkop'], 'standaard: geen bloknaam' );
same( range( 6, 35 ), $w['kern'], 'kern: lange versie zonder eerste en laatste vijf' );
$verwacht = array_merge( array( 4, 5 ), range( 6, 35 ) );
same( $verwacht, $w['opties_bij'], 'opties: profielvragen 4 en 5 plus de kern' );
same( '1', sfp_zelftest_instellingen( 'dps' )['husselen'], 'instelling standaard 1' );
same( array(), sfp_page_config_afwijkingen_zelftest_test(), 'aan: geen afwijking' );

/* Uit: vaste volgorde met bloknaam. */
sfp_zelftest_instellingen_bewaar( 'dps', array( 'husselen' => false ) );
same( '0', sfp_zelftest_instellingen( 'dps' )['husselen'], 'uit bewaard' );
same( '1', sfp_zelftest_instellingen( 'dps' )['proefmodus'], 'proefmodus ongemoeid' );
$w = sfp_zelftest_weergave( $pakket, 'dps' );
same( array( 'vast', 'vast', true, array(), array() ), array( $w['vragen'], $w['opties'], $w['blokkop'], $w['kern'], $w['opties_bij'] ), 'uit: vast met bloknaam' );
$afw = sfp_page_config_afwijkingen_zelftest_test();
same( 1, count( $afw ), 'uit: een afwijking in Overzicht' );
same( 'zelftest.dps.husselen', $afw[0]['pad'], 'pad van de afwijking' );
same( true, sfp_page_config_instelling_naar_norm( 'zelftest.dps.husselen' ), 'terug naar de norm' );
same( '1', sfp_zelftest_instellingen( 'dps' )['husselen'], 'weer aan na terug naar de norm' );
same( false, sfp_page_config_instelling_naar_norm( 'zelftest.../x.husselen' ), 'onzin-pad geweigerd' );

/* Waarden 'true' en '1' van het formulier. */
sfp_zelftest_instellingen_bewaar( 'sws', array( 'husselen' => 'true' ) );
same( '1', sfp_zelftest_instellingen( 'sws' )['husselen'], "'true' is aan" );
sfp_zelftest_instellingen_bewaar( 'sws', array( 'husselen' => 'nee' ) );
same( '0', sfp_zelftest_instellingen( 'sws' )['husselen'], 'iets anders is uit' );

/* Pakket met eigen lijsten. */
$pakket['manifest']['weergave']['kern']   = array( 10, 11, 12 );
$pakket['manifest']['weergave']['opties'] = array( 1, 39, 10 );
$w                                        = sfp_zelftest_weergave( $pakket, 'eigen' );
same( array( 10, 11, 12 ), $w['kern'], 'kern uit het pakket' );
same( array( 1, 10 ), $w['opties_bij'], 'opties uit het pakket, zonder meerdere' );

/* Zonder testnaam (oude aanroep): aan. */
same( 'willekeurig', sfp_zelftest_weergave( $pakket )['vragen'], 'zonder testnaam: aan' );

echo 'OK: ' . $GLOBALS['checks'] . " checks\n";

/**
 * Alleen de afwijkingen van de zelftest.
 *
 * @return array
 */
function sfp_page_config_afwijkingen_zelftest_test() {
    return array_values(
        array_filter(
            sfp_page_config_afwijkingen(),
            function ( $a ) {
                return 0 === strpos( $a['pad'], 'zelftest.' );
            }
        )
    );
}
