<?php
/**
 * Kleine WordPress-stubs voor tests/infographic.php en bouw/infographic-proef.php.
 * Geen WordPress: alleen wat de weergave van de infographics aanroept, met de
 * gegevens uit $GLOBALS['ig_test'].
 */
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
class WP_Post {
    public $ID            = 0;
    public $post_type     = 'infographic';
    public $post_status   = 'publish';
    public $post_password = '';
    public $post_name     = '';
    public $post_title    = '';
    public $post_excerpt  = '';
    public $post_content  = '';
    public function __construct( array $velden = array() ) {
        foreach ( $velden as $k => $v ) {
            $this->$k = $v;
        }
    }
}
function ig_test_post( array $velden, array $meta = array() ) {
    $post                                     = new WP_Post( $velden );
    $GLOBALS['ig_test']['posts'][ $post->ID ] = $post;
    $GLOBALS['ig_test']['meta'][ $post->ID ]  = $meta;
    return $post;
}
function add_action() {}
function add_filter() {}
function get_locale() {
    return $GLOBALS['ig_test']['locale'];
}
function sfp_page_config_instellingen() {
    return array( 'teksten' => $GLOBALS['ig_test']['teksten'] );
}
function sfp_page_config_pad_lees( array $bron, $pad ) {
    foreach ( explode( '.', $pad ) as $deel ) {
        if ( ! is_array( $bron ) || ! array_key_exists( $deel, $bron ) ) {
            return null;
        }
        $bron = $bron[ $deel ];
    }
    return $bron;
}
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
        define( $ig_c, $ig_v );
    }
}
class WP_Error {
    private $tekst;
    public function __construct( $code = '', $tekst = '' ) {
        $this->tekst = $tekst;
    }
    public function get_error_message() {
        return $this->tekst;
    }
}
function is_wp_error( $iets ) {
    return $iets instanceof WP_Error;
}
/* De klok van de test: time() van PHP plus een verschuiving, zodat een link kan verlopen. */
function ig_test_nu() {
    return time() + $GLOBALS['ig_test']['nu'];
}
function apply_filters( $naam, $waarde ) {
    if ( 'sfp_page_config_infographic_download_nu' === $naam ) {
        return ig_test_nu();
    }
    return $waarde;
}
function add_option( $naam, $waarde = '', $leeg = '', $autoload = null ) {
    if ( array_key_exists( $naam, $GLOBALS['ig_test']['opties'] ) ) {
        return false;
    }
    $GLOBALS['ig_test']['opties'][ $naam ]   = $waarde;
    $GLOBALS['ig_test']['autoload'][ $naam ] = $autoload;
    return true;
}
function delete_option( $naam ) {
    unset( $GLOBALS['ig_test']['opties'][ $naam ] );
    return true;
}
if ( ! function_exists( 'maybe_unserialize' ) ) {
    function maybe_unserialize( $w ) {
        return is_string( $w ) && false !== @unserialize( $w ) ? unserialize( $w ) : $w;
    }
}
/* Een kleine wpdb: alleen de query van het opruimen, over de opties van de test. */
class IG_Test_Wpdb {
    public $options = 'wp_options';
    public function esc_like( $t ) {
        return addcslashes( $t, '_%\\' );
    }
    public function prepare( $q, ...$a ) {
        $this->laatste = array( $q, $a );
        return $q;
    }
    public function get_results( $q ) {
        $voor = stripslashes( rtrim( $this->laatste[1][0], '%' ) );
        $uit  = array();
        foreach ( $GLOBALS['ig_test']['opties'] as $n => $w ) {
            if ( 0 === strpos( $n, $voor ) && 50 === strlen( $n ) ) {
                $uit[] = (object) array(
                    'option_name'  => $n,
                    'option_value' => serialize( $w ),
                );
            }
        }
        return array_slice( $uit, 0, 50 );
    }
}
$GLOBALS['wpdb'] = new IG_Test_Wpdb();
function get_option( $naam, $standaard = false ) {
    return array_key_exists( $naam, $GLOBALS['ig_test']['opties'] ) ? $GLOBALS['ig_test']['opties'][ $naam ] : $standaard;
}
function update_option( $naam, $waarde ) {
    $GLOBALS['ig_test']['opties'][ $naam ] = $waarde;
    return true;
}
function get_transient( $naam ) {
    $t = isset( $GLOBALS['ig_test']['tijdelijk'][ $naam ] ) ? $GLOBALS['ig_test']['tijdelijk'][ $naam ] : null;
    if ( ! $t || $t[1] <= ig_test_nu() ) {
        return false;
    }
    return $t[0];
}
function set_transient( $naam, $waarde, $duur = 0 ) {
    $GLOBALS['ig_test']['tijdelijk'][ $naam ] = array( $waarde, ig_test_nu() + (int) $duur );
    return true;
}
function delete_transient( $naam ) {
    unset( $GLOBALS['ig_test']['tijdelijk'][ $naam ] );
    return true;
}
function wp_salt() {
    return 'testzout';
}
function wp_generate_password( $lengte = 12 ) {
    return substr( bin2hex( random_bytes( (int) $lengte ) ), 0, (int) $lengte );
}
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
function sanitize_email( $e ) {
    return preg_replace( '/[^a-zA-Z0-9.@_+\-]/', '', trim( (string) $e ) );
}
function is_email( $e ) {
    return (bool) preg_match( '/^[^@\s]+@[^@\s]+\.[a-zA-Z]{2,}$/', (string) $e );
}
function sfp_page_config_bezoeker_ip() {
    return $GLOBALS['ig_test']['ip'];
}
/* Zelfde telling als sfp_page_config_tool_limiet() in includes/tool-rest.php, op de klok van de test. */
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
function sfp_page_config_tool_adres_sleutel( $email ) {
    $email = strtolower( trim( (string) $email ) );
    $at    = strrpos( $email, '@' );
    $naam  = false === $at ? $email : substr( $email, 0, $at );
    $plus  = strpos( $naam, '+' );
    return ( false !== $plus ? substr( $naam, 0, $plus ) : $naam ) . ( false === $at ? '' : substr( $email, $at ) );
}
function add_query_arg( $args, $url = '' ) {
    if ( ! is_array( $args ) ) {
        $args = array( $args => $url );
        $url  = func_get_arg( 2 );
    }
    return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $args );
}
function rest_url( $pad = '' ) {
    return home_url( 'wp-json/' . ltrim( $pad, '/' ) );
}
function wp_parse_url( $url, $deel = -1 ) {
    return parse_url( $url, $deel );
}
function wp_check_invalid_utf8( $t ) {
    return $t;
}
function trailingslashit( $p ) {
    return rtrim( (string) $p, '/' ) . '/';
}
function untrailingslashit( $p ) {
    return rtrim( (string) $p, '/' );
}
function sanitize_file_name( $n ) {
    return preg_replace( '/[^A-Za-z0-9._\-]/', '-', (string) $n );
}
function get_post_type( $id ) {
    $post = get_post( $id );
    return $post ? $post->post_type : false;
}
function wp_delete_file( $pad ) {
    if ( is_file( $pad ) ) {
        unlink( $pad );
    }
}
function wp_create_nonce( $actie ) {
    return 'nonce-' . $actie;
}
function size_format( $bytes ) {
    return (int) $bytes . ' B';
}
/* Zet een proefbestand in een tijdelijke kluis en koppel het aan een publicatie. */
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
function esc_html( $t ) {
    return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' );
}
function esc_attr( $t ) {
    return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' );
}
function esc_url( $u ) {
    return str_replace( array( '"', "'", '<', '>', ' ' ), array( '%22', '%27', '%3C', '%3E', '%20' ), (string) $u );
}
function wp_kses_post( $h ) {
    return preg_replace( '#<script\b.*?</script>#is', '', (string) $h );
}
function wp_strip_all_tags( $t ) {
    return trim( strip_tags( (string) $t ) );
}
function wp_specialchars_decode( $t ) {
    return htmlspecialchars_decode( (string) $t, ENT_QUOTES );
}
function sanitize_text_field( $t ) {
    return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $t ) ) );
}
function sanitize_textarea_field( $t ) {
    return trim( strip_tags( (string) $t ) );
}
function sanitize_key( $k ) {
    return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) );
}
function home_url( $pad = '' ) {
    return $GLOBALS['ig_test']['home'] . '/' . ltrim( (string) $pad, '/' );
}
function user_trailingslashit( $pad ) {
    return rtrim( (string) $pad, '/' ) . '/';
}
function get_bloginfo() {
    return $GLOBALS['ig_test']['naam'];
}
function get_post( $id ) {
    return isset( $GLOBALS['ig_test']['posts'][ (int) $id ] ) ? $GLOBALS['ig_test']['posts'][ (int) $id ] : null;
}
function get_post_meta( $id, $sleutel, $enkel = false ) {
    $id = (int) $id;
    if ( '_wp_attachment_image_alt' === $sleutel ) {
        return isset( $GLOBALS['ig_test']['media'][ $id ]['alt'] ) ? $GLOBALS['ig_test']['media'][ $id ]['alt'] : '';
    }
    return isset( $GLOBALS['ig_test']['meta'][ $id ][ $sleutel ] ) ? $GLOBALS['ig_test']['meta'][ $id ][ $sleutel ] : '';
}
function get_the_title( $post ) {
    $post = is_object( $post ) ? $post : get_post( $post );
    return $post ? $post->post_title : '';
}
function get_permalink( $post ) {
    $post = is_object( $post ) ? $post : get_post( $post );
    if ( ! $post ) {
        return '';
    }
    return 'infographic' === $post->post_type ? home_url( 'infographics/' . $post->post_name . '/' ) : home_url( 'blog/' . $post->post_name . '/' );
}
function get_post_status( $id ) {
    $post = get_post( $id );
    return $post ? $post->post_status : false;
}
function get_post_thumbnail_id( $id ) {
    return isset( $GLOBALS['ig_test']['meta'][ (int) $id ]['_thumbnail_id'] ) ? (int) $GLOBALS['ig_test']['meta'][ (int) $id ]['_thumbnail_id'] : 0;
}
function wp_attachment_is_image( $id ) {
    return isset( $GLOBALS['ig_test']['media'][ (int) $id ] ) && 'image' === $GLOBALS['ig_test']['media'][ (int) $id ]['soort'];
}
function get_post_mime_type( $id ) {
    $m = isset( $GLOBALS['ig_test']['media'][ (int) $id ] ) ? $GLOBALS['ig_test']['media'][ (int) $id ] : null;
    return $m ? ( 'pdf' === $m['soort'] ? 'application/pdf' : 'image/png' ) : false;
}
function wp_get_attachment_url( $id ) {
    return isset( $GLOBALS['ig_test']['media'][ (int) $id ] ) ? $GLOBALS['ig_test']['media'][ (int) $id ]['url'] : false;
}
function wp_get_attachment_image_src( $id ) {
    $m = isset( $GLOBALS['ig_test']['media'][ (int) $id ] ) ? $GLOBALS['ig_test']['media'][ (int) $id ] : null;
    return $m ? array( $m['url'], $m['b'], $m['h'] ) : false;
}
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
function do_blocks( $h ) {
    return preg_replace( '/<!--.*?-->\s*/s', '', (string) $h );
}
function wptexturize( $h ) {
    return $h;
}
function get_block_wrapper_attributes( $extra = array() ) {
    return 'class="wp-block-sfp-infographic ' . esc_attr( isset( $extra['class'] ) ? $extra['class'] : '' ) . '"';
}
function sfp_page_config_blok_omhulling( array $klassen ) {
    return get_block_wrapper_attributes( array( 'class' => implode( ' ', array_filter( $klassen ) ) ) );
}
function sfp_page_config_blokken_css_vangnet() {
    return '';
}
function sfp_page_config_infographic_js_teller() {
    return 0;
}
if ( ! function_exists( 'remove_accents' ) ) {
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
