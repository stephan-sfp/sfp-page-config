<?php
/**
 * Kleine WordPress-stubs voor tests/infographic.php en bouw/infographic-proef.php.
 * Geen WordPress: alleen wat de weergave van de infographics aanroept, met de
 * gegevens uit $GLOBALS['ig_test'].
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'SFP_PAGE_CONFIG_DIR' ) ) {
    define( 'SFP_PAGE_CONFIG_DIR', dirname( __DIR__, 2 ) . '/' );
}
if ( ! defined( 'ENT_QUOTES' ) ) {
    define( 'ENT_QUOTES', 3 );
}
$GLOBALS['ig_test'] = array(
    'locale'    => 'nl_NL',
    'home'      => 'https://voorbeeld.test',
    'naam'      => 'Voorbeeldmerk',
    'aan'       => true,
    'dl_aan'    => true,
    'opties'    => array(),
    'tijdelijk' => array(),
    'mails'     => array(),
    'mail_ok'   => true,
    'nu'        => 0,
    'ip'        => '192.0.2.1',
    'meta'      => array(),
    'posts'     => array(),
    'media'     => array(),
    'teksten'   => array(),
);
/** Stelt een WordPress-bericht voor. */
class WP_Post {
    /**
     * Bericht-ID.
     *
     * @var int
     */
    public $ID = 0;
    /**
     * Berichttype.
     *
     * @var string
     */
    public $post_type = 'infographic';
    /**
     * Publicatiestatus.
     *
     * @var string
     */
    public $post_status = 'publish';
    /**
     * Wachtwoord van het testbericht.
     *
     * @var string
     */
    public $post_password = '';
    /**
     * Slug van het bericht.
     *
     * @var string
     */
    public $post_name = '';
    /**
     * Titel van het bericht.
     *
     * @var string
     */
    public $post_title = '';
    /**
     * Samenvatting van het bericht.
     *
     * @var string
     */
    public $post_excerpt = '';
    /**
     * Berichtinhoud.
     *
     * @var string
     */
    public $post_content = '';

    /**
     * Initialiseert het testobject.
     *
     * @param array $velden Velden van het testobject.
     */
    public function __construct( array $velden = array() ) {
        foreach ( $velden as $k => $v ) {
            $this->$k = $v;
        }
    }
}

/**
 * Maakt een testbericht met de opgegeven velden en metadata.
 *
 * @param array $velden Velden van het testobject.
 * @param array $meta   Berichtmetadata.
 */
function ig_test_post( array $velden, array $meta = array() ) {
    $post                                     = new WP_Post( $velden );
    $GLOBALS['ig_test']['posts'][ $post->ID ] = $post;
    $GLOBALS['ig_test']['meta'][ $post->ID ]  = $meta;
    return $post;
}

/** Vervangt de registratie van een WordPress-actie. */
function add_action() {}

/** Vervangt de registratie van een WordPress-filter. */
function add_filter() {}

/** Geeft de taalcode van de testomgeving. */
function get_locale() {
    return $GLOBALS['ig_test']['locale'];
}

/** Geeft de instellingen van de proef. */
function sfp_page_config_instellingen() {
    return array( 'teksten' => $GLOBALS['ig_test']['teksten'] );
}

/**
 * Leest een geneste waarde uit de testgegevens.
 *
 * @param array  $bron Brongegevens.
 * @param string $pad  Relatief pad.
 */
function sfp_page_config_pad_lees( array $bron, $pad ) {
    foreach ( explode( '.', $pad ) as $deel ) {
        if ( ! is_array( $bron ) || ! array_key_exists( $deel, $bron ) ) {
            return null;
        }
        $bron = $bron[ $deel ];
    }
    return $bron;
}

/**
 * Geeft aan of het onderdeel in de test actief is.
 *
 * @param string $id Naam van het onderdeel.
 */
function sfp_page_config_onderdeel_aan( $id ) {
    if ( 'infographic_downloads' === $id ) {
        return $GLOBALS['ig_test']['dl_aan'];
    }
    return 'infographics' === $id ? $GLOBALS['ig_test']['aan'] : false;
}
foreach ( array(
    'MINUTE_IN_SECONDS' => 60,
    'HOUR_IN_SECONDS'   => 3600,
    'DAY_IN_SECONDS'    => 86400,
) as $ig_c => $ig_v ) {
    if ( ! defined( $ig_c ) ) {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.VariableConstantNameFound -- Definieert alleen de drie vaste WordPress-tijdseenheden voor de stub.
        define( $ig_c, $ig_v );
    }
}
/** Stelt een WordPress-fout voor. */
class WP_Error {
    /**
     * Foutmelding.
     *
     * @var string
     */
    private $tekst;

    /**
     * Initialiseert het testobject.
     *
     * @param string $code  Foutcode.
     * @param string $tekst Foutmelding.
     */
    public function __construct( $code = '', $tekst = '' ) {
        $this->tekst = $tekst;
    }

    /** Leest de foutmelding van het testobject. */
    public function get_error_message() {
        return $this->tekst;
    }
}

/**
 * Controleert of de waarde een WordPress-fout voorstelt.
 *
 * @param mixed $iets Te verwerken waarde.
 */
function is_wp_error( $iets ) {
    return $iets instanceof WP_Error;
}
/* De klok van de test: time() van PHP plus een verschuiving, zodat een link kan verlopen. */

/** Geeft het tijdstip voor de infographicproef. */
function ig_test_nu() {
    return time() + $GLOBALS['ig_test']['nu'];
}

/**
 * Bootst de verwerking van filterwaarden na.
 *
 * @param string $naam   Naam van de hook.
 * @param mixed  $waarde Te filteren waarde.
 */
function apply_filters( $naam, $waarde ) {
    if ( 'sfp_page_config_infographic_download_nu' === $naam ) {
        return ig_test_nu();
    }
    return $waarde;
}

/**
 * Voegt een optie aan de testomgeving toe.
 *
 * @param string $naam     Naam voor de aanroep.
 * @param mixed  $waarde   Te verwerken waarde.
 * @param string $leeg     Verouderd WordPress-argument.
 * @param mixed  $autoload Of WordPress de optie direct laadt.
 */
function add_option( $naam, $waarde = '', $leeg = '', $autoload = null ) {
    if ( array_key_exists( $naam, $GLOBALS['ig_test']['opties'] ) ) {
        return false;
    }
    $GLOBALS['ig_test']['opties'][ $naam ]   = $waarde;
    $GLOBALS['ig_test']['autoload'][ $naam ] = $autoload;
    return true;
}

/**
 * Verwijdert een optie uit de tijdelijke instellingen.
 *
 * @param string $naam Naam voor de aanroep.
 */
function delete_option( $naam ) {
    unset( $GLOBALS['ig_test']['opties'][ $naam ] );
    return true;
}
if ( ! function_exists( 'maybe_unserialize' ) ) {
    /**
     * Leest de opgeslagen testwaarde in het oorspronkelijke formaat.
     *
     * @param mixed $w Te verwerken waarde.
     */
    function maybe_unserialize( $w ) {
        if ( ! is_string( $w ) || ! preg_match( '/^(?:a|s|i|d|b):/', $w ) ) {
            return $w;
        }
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- Alleen gegevens uit de lokale optiestub, zonder objecten.
        $waarde = unserialize( $w, array( 'allowed_classes' => false ) );
        return false === $waarde ? $w : $waarde;
    }
}
/* Een kleine wpdb: alleen de query van het opruimen, over de opties van de test. */
/** Vervangt de database voor de infographicproef. */
class IG_Test_Wpdb {
    /**
     * Naam van de optietabel.
     *
     * @var string
     */
    public $options = 'wp_options';

    /**
     * Bootst het escapen van tekens voor een LIKE-vergelijking na.
     *
     * @param string $t Te verwerken tekst.
     */
    public function esc_like( $t ) {
        return addcslashes( $t, '_%\\' );
    }

    /**
     * Bootst het invullen van parameters in een query na.
     *
     * @param string $q    Query met invulplaatsen.
     * @param mixed  ...$a Queryparameters.
     */
    public function prepare( $q, ...$a ) {
        $this->laatste = array( $q, $a );
        return $q;
    }

    /**
     * Geeft de rijen van de gesimuleerde query.
     *
     * @param string $q SQL-query.
     */
    public function get_results( $q ) {
        $voor = stripslashes( rtrim( $this->laatste[1][0], '%' ) );
        $uit  = array();
        foreach ( $GLOBALS['ig_test']['opties'] as $n => $w ) {
            if ( 0 === strpos( $n, $voor ) && 50 === strlen( $n ) ) {
                $uit[] = (object) array(
                    'option_name'  => $n,
                    // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- Bootst de WordPress-opslag in de lokale stub na.
                    'option_value' => serialize( $w ),
                );
            }
        }
        return array_slice( $uit, 0, 50 );
    }
}
// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Laat de plugin uitsluitend de lokale databasestub aanspreken.
$GLOBALS['wpdb'] = new IG_Test_Wpdb();

/**
 * Leest een optie uit de testinstellingen.
 *
 * @param string $naam      Optienaam.
 * @param mixed  $standaard Waarde bij een ontbrekende optie.
 */
function get_option( $naam, $standaard = false ) {
    return array_key_exists( $naam, $GLOBALS['ig_test']['opties'] ) ? $GLOBALS['ig_test']['opties'][ $naam ] : $standaard;
}

/**
 * Bewaart een optie in de testinstellingen.
 *
 * @param string $naam   Optienaam.
 * @param mixed  $waarde Nieuwe waarde.
 */
function update_option( $naam, $waarde ) {
    $GLOBALS['ig_test']['opties'][ $naam ] = $waarde;
    return true;
}

/**
 * Leest een tijdelijke testwaarde.
 *
 * @param string $naam Naam voor de aanroep.
 */
function get_transient( $naam ) {
    $t = isset( $GLOBALS['ig_test']['tijdelijk'][ $naam ] ) ? $GLOBALS['ig_test']['tijdelijk'][ $naam ] : null;
    if ( ! $t || $t[1] <= ig_test_nu() ) {
        return false;
    }
    return $t[0];
}

/**
 * Bewaart een tijdelijke waarde voor de test.
 *
 * @param string $naam   Naam van de tijdelijke waarde.
 * @param mixed  $waarde Te bewaren waarde.
 * @param int    $duur   Geldigheidsduur in seconden.
 */
function set_transient( $naam, $waarde, $duur = 0 ) {
    $GLOBALS['ig_test']['tijdelijk'][ $naam ] = array( $waarde, ig_test_nu() + (int) $duur );
    return true;
}

/**
 * Verwijdert de tijdelijke testwaarde.
 *
 * @param string $naam Naam voor de aanroep.
 */
function delete_transient( $naam ) {
    unset( $GLOBALS['ig_test']['tijdelijk'][ $naam ] );
    return true;
}

/** Geeft de vaste testwaarde voor de salt. */
function wp_salt() {
    return 'testzout';
}

/**
 * Levert een wachtwoord voor de test.
 *
 * @param int $lengte Gewenste lengte.
 */
function wp_generate_password( $lengte = 12 ) {
    return substr( bin2hex( random_bytes( (int) $lengte ) ), 0, (int) $lengte );
}

/**
 * Bootst het versturen van een bericht na.
 *
 * @param mixed  $aan       Geadresseerde.
 * @param string $onderwerp Onderwerp van het bericht.
 * @param string $tekst     Te verwerken tekst.
 * @param mixed  $koppen    Kopregels van het bericht.
 */
function wp_mail( $aan, $onderwerp, $tekst, $koppen = array() ) {
    if ( ! $GLOBALS['ig_test']['mail_ok'] ) {
        return false;
    }
    $GLOBALS['ig_test']['mails'][] = array(
        'aan'       => $aan,
        'onderwerp' => $onderwerp,
        'tekst'     => $tekst,
        'koppen'    => $koppen,
    );
    return true;
}

/**
 * Vervangt de opschoning van een e-mailadres.
 *
 * @param string $e Te controleren e-mailadres.
 */
function sanitize_email( $e ) {
    return preg_replace( '/[^a-zA-Z0-9.@_+\-]/', '', trim( (string) $e ) );
}

/**
 * Bootst de controle op een e-mailadres na.
 *
 * @param string $e Te controleren e-mailadres.
 */
function is_email( $e ) {
    return (bool) preg_match( '/^[^@\s]+@[^@\s]+\.[a-zA-Z]{2,}$/', (string) $e );
}

/** Geeft het IP-adres van de fictieve bezoeker. */
function sfp_page_config_bezoeker_ip() {
    return $GLOBALS['ig_test']['ip'];
}
/* Zelfde telling als sfp_page_config_tool_limiet() in includes/tool-rest.php, op de klok van de test. */

/**
 * Bootst de limiet voor het gebruik van een hulpmiddel na.
 *
 * @param string $sleutel Op te vragen sleutel.
 * @param int    $max     Maximaal aantal aanroepen.
 * @param int    $venster Tijdsvenster in seconden.
 */
function sfp_page_config_tool_limiet( $sleutel, $max, $venster ) {
    $sleutel = 'sfp_tool_rl_' . md5( $sleutel );
    $stand   = get_transient( $sleutel );
    if ( ! is_array( $stand ) ) {
        $stand = array(
            'n'   => 0,
            'tot' => ig_test_nu() + $venster,
        );
    }
    if ( (int) $stand['n'] >= $max ) {
        return false;
    }
    ++$stand['n'];
    set_transient( $sleutel, $stand, max( 1, $stand['tot'] - ig_test_nu() ) );
    return true;
}

/**
 * Bepaalt de testsleutel voor een e-mailadres.
 *
 * @param string $email E-mailadres.
 */
function sfp_page_config_tool_adres_sleutel( $email ) {
    $email = strtolower( trim( (string) $email ) );
    $at    = strrpos( $email, '@' );
    $naam  = false === $at ? $email : substr( $email, 0, $at );
    $plus  = strpos( $naam, '+' );
    return ( false !== $plus ? substr( $naam, 0, $plus ) : $naam ) . ( false === $at ? '' : substr( $email, $at ) );
}

/**
 * Voegt de opgegeven parameters aan de test-URL toe.
 *
 * @param mixed  $args Argumenten voor de aanroep.
 * @param string $url  Webadres.
 */
function add_query_arg( $args, $url = '' ) {
    if ( ! is_array( $args ) ) {
        $args = array( $args => $url );
        $url  = func_get_arg( 2 );
    }
    return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $args );
}

/**
 * Bouwt een REST-adres voor de testsite.
 *
 * @param string $pad Relatief pad.
 */
function rest_url( $pad = '' ) {
    return home_url( 'wp-json/' . ltrim( $pad, '/' ) );
}

/**
 * Vervangt het ontleden van een URL.
 *
 * @param string $url  Webadres.
 * @param int    $deel Gevraagd URL-onderdeel.
 */
function wp_parse_url( $url, $deel = -1 ) {
    return parse_url( $url, $deel );
}

/**
 * Vervangt de UTF-8-controle van WordPress.
 *
 * @param string $t Te verwerken tekst.
 */
function wp_check_invalid_utf8( $t ) {
    return $t;
}

/**
 * Sluit het pad af met een schuine streep.
 *
 * @param string $p Pad.
 */
function trailingslashit( $p ) {
    return rtrim( (string) $p, '/' ) . '/';
}

/**
 * Verwijdert de afsluitende schuine streep van het pad.
 *
 * @param string $p Pad.
 */
function untrailingslashit( $p ) {
    return rtrim( (string) $p, '/' );
}

/**
 * Vervangt de opschoning van een bestandsnaam.
 *
 * @param string $n Bestandsnaam.
 */
function sanitize_file_name( $n ) {
    return preg_replace( '/[^A-Za-z0-9._\-]/', '-', (string) $n );
}

/**
 * Geeft het berichttype uit de testgegevens.
 *
 * @param int $id ID van het testobject.
 */
function get_post_type( $id ) {
    $post = get_post( $id );
    return $post ? $post->post_type : false;
}

/**
 * Verwijdert het tijdelijke bestand uit de testomgeving.
 *
 * @param string $pad Bestandspad.
 */
function wp_delete_file( $pad ) {
    if ( is_file( $pad ) ) {
        unlink( $pad );
    }
}

/**
 * Vervangt het maken van een nonce voor de test.
 *
 * @param string $actie Naam van de actie.
 */
function wp_create_nonce( $actie ) {
    return 'nonce-' . $actie;
}

/**
 * Formatteert een bestandsgrootte in de testomgeving.
 *
 * @param int $bytes Aantal bytes.
 */
function size_format( $bytes ) {
    return (int) $bytes . ' B';
}
/* Zet een proefbestand in een tijdelijke kluis en koppel het aan een publicatie. */

/**
 * Maakt een testbestand voor de afgeschermde opslag.
 *
 * @param int    $post_id Bericht-ID.
 * @param string $soort   Gewenst type.
 * @param string $naam    Naam voor de aanroep.
 */
function ig_test_kluis_bestand( $post_id, $soort, $naam = 'download.pdf' ) {
    if ( empty( $GLOBALS['ig_test']['opties']['sfp_ig_kluis'] ) ) {
        $map = sys_get_temp_dir() . '/sfp-kluis-test-' . bin2hex( random_bytes( 6 ) );
        mkdir( $map );
        $GLOBALS['ig_test']['opties']['sfp_ig_kluis'] = array(
            'pad'    => $map,
            'buiten' => true,
        );
    }
    $bestand = bin2hex( random_bytes( 16 ) ) . '.sfpdl';
    file_put_contents( $GLOBALS['ig_test']['opties']['sfp_ig_kluis']['pad'] . '/' . $bestand, "%PDF-1.7\nproef " . $soort );
    $meta           = isset( $GLOBALS['ig_test']['meta'][ $post_id ]['_sfp_ig_dl'] ) ? $GLOBALS['ig_test']['meta'][ $post_id ]['_sfp_ig_dl'] : array();
    $meta[ $soort ] = array(
        'bestand' => $bestand,
        'naam'    => $naam,
        'grootte' => 20,
    );
    $GLOBALS['ig_test']['meta'][ $post_id ]['_sfp_ig_dl'] = $meta;
    // De bestaande controles en de proefpagina's gaan over vrijgegeven downloads; de testmodus heeft eigen controles.
    $GLOBALS['ig_test']['meta'][ $post_id ]['_sfp_ig_dl_vrij'] = '1';
    return $bestand;
}

/**
 * Vervangt de escaping van tekst in HTML in de test.
 *
 * @param string $t Te verwerken tekst.
 */
function esc_html( $t ) {
    return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' );
}

/**
 * Vervangt de escaping van een HTML-attribuut in de test.
 *
 * @param string $t Te verwerken tekst.
 */
function esc_attr( $t ) {
    return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' );
}

/**
 * Vervangt de escaping van een URL in de test.
 *
 * @param string $u Webadres.
 */
function esc_url( $u ) {
    return str_replace( array( '"', "'", '<', '>', ' ' ), array( '%22', '%27', '%3C', '%3E', '%20' ), (string) $u );
}

/**
 * Vervangt de controle op HTML in berichten.
 *
 * @param string $h Te verwerken inhoud.
 */
function wp_kses_post( $h ) {
    return preg_replace( '#<script\b.*?</script>#is', '', (string) $h );
}

/**
 * Vervangt het verwijderen van HTML-tags.
 *
 * @param string $t Te verwerken inhoud.
 */
function wp_strip_all_tags( $t ) {
    return trim( strip_tags( (string) $t ) );
}

/**
 * Decodeert speciale tekens voor de test.
 *
 * @param string $t Te verwerken tekst.
 */
function wp_specialchars_decode( $t ) {
    return htmlspecialchars_decode( (string) $t, ENT_QUOTES );
}

/**
 * Vervangt de opschoning van een tekstveld.
 *
 * @param string $t Te verwerken tekst.
 */
function sanitize_text_field( $t ) {
    return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $t ) ) );
}

/**
 * Vervangt de opschoning van een tekst met regeleinden.
 *
 * @param string $t Te verwerken tekst.
 */
function sanitize_textarea_field( $t ) {
    return trim( strip_tags( (string) $t ) );
}

/**
 * Vervangt de opschoning van een sleutel.
 *
 * @param string $k Op te vragen sleutel.
 */
function sanitize_key( $k ) {
    return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) );
}

/**
 * Bouwt een URL voor de testsite.
 *
 * @param string $pad Pad.
 */
function home_url( $pad = '' ) {
    return $GLOBALS['ig_test']['home'] . '/' . ltrim( (string) $pad, '/' );
}

/**
 * Sluit het pad af met een schuine streep.
 *
 * @param string $pad Relatief pad.
 */
function user_trailingslashit( $pad ) {
    return rtrim( (string) $pad, '/' ) . '/';
}

/** Geeft een sitegegeven uit de testomgeving. */
function get_bloginfo() {
    return $GLOBALS['ig_test']['naam'];
}

/**
 * Haalt een bericht uit de testgegevens.
 *
 * @param mixed $id Bericht of bericht-ID.
 */
function get_post( $id ) {
    return isset( $GLOBALS['ig_test']['posts'][ (int) $id ] ) ? $GLOBALS['ig_test']['posts'][ (int) $id ] : null;
}

/**
 * Vervangt het opvragen van berichtmetadata.
 *
 * @param int    $id      ID van het testobject.
 * @param string $sleutel Op te vragen sleutel.
 * @param bool   $enkel   Of één waarde wordt opgevraagd.
 */
function get_post_meta( $id, $sleutel, $enkel = false ) {
    $id = (int) $id;
    if ( '_wp_attachment_image_alt' === $sleutel ) {
        return isset( $GLOBALS['ig_test']['media'][ $id ]['alt'] ) ? $GLOBALS['ig_test']['media'][ $id ]['alt'] : '';
    }
    return isset( $GLOBALS['ig_test']['meta'][ $id ][ $sleutel ] ) ? $GLOBALS['ig_test']['meta'][ $id ][ $sleutel ] : '';
}

/**
 * Geeft de titel van het testbericht.
 *
 * @param mixed $post Bericht of bericht-ID.
 */
function get_the_title( $post ) {
    $post = is_object( $post ) ? $post : get_post( $post );
    return $post ? $post->post_title : '';
}

/**
 * Geeft het adres van een testbericht.
 *
 * @param mixed $post Bericht of bericht-ID.
 */
function get_permalink( $post ) {
    $post = is_object( $post ) ? $post : get_post( $post );
    if ( ! $post ) {
        return '';
    }
    return 'infographic' === $post->post_type ? home_url( 'infographics/' . $post->post_name . '/' ) : home_url( 'blog/' . $post->post_name . '/' );
}

/**
 * Geeft de status van een testbericht.
 *
 * @param int $id ID van het testobject.
 */
function get_post_status( $id ) {
    $post = get_post( $id );
    return $post ? $post->post_status : false;
}

/**
 * Geeft het ID van de uitgelichte testafbeelding.
 *
 * @param int $id ID van het testobject.
 */
function get_post_thumbnail_id( $id ) {
    return isset( $GLOBALS['ig_test']['meta'][ (int) $id ]['_thumbnail_id'] ) ? (int) $GLOBALS['ig_test']['meta'][ (int) $id ]['_thumbnail_id'] : 0;
}

/**
 * Bootst de controle op een afbeeldingsbijlage na.
 *
 * @param int $id ID van het testobject.
 */
function wp_attachment_is_image( $id ) {
    return isset( $GLOBALS['ig_test']['media'][ (int) $id ] ) && 'image' === $GLOBALS['ig_test']['media'][ (int) $id ]['soort'];
}

/**
 * Geeft het MIME-type van de testbijlage.
 *
 * @param int $id ID van het testobject.
 */
function get_post_mime_type( $id ) {
    $m = isset( $GLOBALS['ig_test']['media'][ (int) $id ] ) ? $GLOBALS['ig_test']['media'][ (int) $id ] : null;
    return $m ? ( 'pdf' === $m['soort'] ? 'application/pdf' : 'image/png' ) : false;
}

/**
 * Geeft de URL van een testbijlage.
 *
 * @param int $id ID van het testobject.
 */
function wp_get_attachment_url( $id ) {
    return isset( $GLOBALS['ig_test']['media'][ (int) $id ] ) ? $GLOBALS['ig_test']['media'][ (int) $id ]['url'] : false;
}

/**
 * Geeft de brongegevens van een testafbeelding.
 *
 * @param int $id ID van het testobject.
 */
function wp_get_attachment_image_src( $id ) {
    $m = isset( $GLOBALS['ig_test']['media'][ (int) $id ] ) ? $GLOBALS['ig_test']['media'][ (int) $id ] : null;
    return $m ? array( $m['url'], $m['b'], $m['h'] ) : false;
}

/**
 * Geeft de HTML van een testafbeelding.
 *
 * @param int   $id    ID van het testobject.
 * @param mixed $maat  Gewenste afbeeldingsmaat.
 * @param bool  $icoon Of een pictogram is toegestaan.
 * @param array $attr  Attributen van het element.
 */
function wp_get_attachment_image( $id, $maat = 'full', $icoon = false, $attr = array() ) {
    $m = isset( $GLOBALS['ig_test']['media'][ (int) $id ] ) ? $GLOBALS['ig_test']['media'][ (int) $id ] : null;
    if ( ! $m ) {
        return '';
    }
    $extra = '';
    foreach ( array( 'loading', 'decoding', 'fetchpriority' ) as $k ) {
        if ( isset( $attr[ $k ] ) ) {
            $extra .= ' ' . $k . '="' . esc_attr( $attr[ $k ] ) . '"';
        }
    }
    return '<img src="' . esc_url( $m['url'] ) . '" width="' . (int) $m['b'] . '" height="' . (int) $m['h'] . '" alt="' . esc_attr( isset( $attr['alt'] ) ? $attr['alt'] : '' ) . '"' . $extra . '>';
}

/**
 * Vervangt de verwerking van Gutenberg-blokken.
 *
 * @param string $h Te verwerken inhoud.
 */
function do_blocks( $h ) {
    return preg_replace( '/<!--.*?-->\s*/s', '', (string) $h );
}

/**
 * Vervangt de typografische omzetting van tekst.
 *
 * @param string $h Te verwerken inhoud.
 */
function wptexturize( $h ) {
    return $h;
}

/**
 * Bootst de attributen van het omhullende blokelement na.
 *
 * @param array $extra Aanvullende attributen.
 */
function get_block_wrapper_attributes( $extra = array() ) {
    return 'class="wp-block-sfp-infographic ' . esc_attr( isset( $extra['class'] ) ? $extra['class'] : '' ) . '"';
}

/**
 * Levert de attributen voor het omhullende element.
 *
 * @param array $klassen Klassen van het blok.
 */
function sfp_page_config_blok_omhulling( array $klassen ) {
    return get_block_wrapper_attributes( array( 'class' => implode( ' ', array_filter( $klassen ) ) ) );
}

/** Vervangt het alsnog laden van blokstijlen. */
function sfp_page_config_blokken_css_vangnet() {
    return '';
}

/** Vervangt de scriptregistratie voor de teller. */
function sfp_page_config_infographic_js_teller() {
    return 0;
}
if ( ! function_exists( 'remove_accents' ) ) {
    /**
     * Bootst het verwijderen van accenten na.
     *
     * @param string $s Te verwerken tekst.
     */
    function remove_accents( $s ) {
        return strtr(
            (string) $s,
            array(
                "\u{e9}" => 'e',
                "\u{eb}" => 'e',
                "\u{e1}" => 'a',
                "\u{e3}" => 'a',
                "\u{e7}" => 'c',
            )
        );
    }
}
