<?php
/** Bewaak de bestaande SwS-uitzondering en de opt-in van de zeven eigen homepages. */
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
function add_action() {}
function add_filter() {}
function home_url() { return 'https://' . $GLOBALS['host'] . '/'; }
function wp_parse_url( $url, $deel ) { return parse_url( $url, $deel ); }
function sfp_page_config_post_types() { return array( 'page' ); }
function is_singular() { return true; }
function sfp_page_config_onderdeel_aan() { return true; }
class WP_Post {
    public $ID;
    public $post_content;
}
function get_post() { return $GLOBALS['post']; }
function get_user_meta() { return $GLOBALS['portret']; }
function get_the_author_meta() { return $GLOBALS['slug']; }
function wp_attachment_is_image( $id ) { return 100 !== $id; }
function wp_get_attachment_image_url( $id ) { return ( 101 === $id ? 'https://example.org/' : home_url() ) . $id . '.jpg'; }
function get_queried_object() { return $GLOBALS['post']; }
function get_queried_object_id() { return get_queried_object()->ID; }
function get_the_ID() { return get_queried_object_id(); }
function get_option( $key, $default = false ) { return 'page_on_front' === $key ? $GLOBALS['front'] : $default; }
function current_user_can( $actie, $id ) { return 'edit_post' === $actie && get_the_ID() === $id && empty( $GLOBALS['alleen_lezen'] ); }
function is_admin() { return 'admin' === $GLOBALS['context']; }
function did_action( $action ) { return 'wp' === $action && 'vroeg' !== $GLOBALS['context']; }
function wp_is_json_request() { return 'json' === $GLOBALS['context']; }
function is_front_page() { return 'archief' !== $GLOBALS['context'] && get_the_ID() === get_option( 'page_on_front' ); }
function is_page() { return 'bericht' !== $GLOBALS['context']; }
function is_feed() { return 'feed' === $GLOBALS['context']; }
function is_embed() { return 'embed' === $GLOBALS['context']; }
// Alleen de blokkop uit de testgegevens. WordPress zelf controleert de volledige kandidaten.
function parse_blocks( $content ) {
    if ( ! preg_match( '~^<!-- wp:([^ ]+) (\{.*?\}) /?-->~', $content, $match ) ) {
        return array();
    }
    return array( array( 'blockName' => $match[1], 'attrs' => json_decode( $match[2], true ) ) );
}
function get_post_meta() { return '1'; }
function sfp_page_config_get_setting( $id, $norm ) { return $norm; }
function sfp_page_config_whatsapp_norm() { return '123'; }
function sfp_page_config_tekst( $id ) { return $id; }
function add_query_arg( $args, $url ) { return $url; }
function esc_url( $url ) { return $url; }
function esc_html( $s ) { return htmlspecialchars( $s ); }
function esc_attr( $s ) { return htmlspecialchars( $s ); }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function sfp_page_config_blokken_css_vangnet() { return ''; }
function sfp_page_config_blok_omhulling( $klassen ) { return 'class="' . implode( ' ', $klassen ) . '"'; }
function wp_script_is() { return true; }
function admin_url( $pad ) { return $pad; }
function wp_json_encode( $data ) { return json_encode( $data ); }
function wp_add_inline_script( $id, $data ) { $GLOBALS['editor'] = $data; }

class SFP_Reviews_Manual {
    public static function get_all() {
        return array( array( 'id' => 'mr_1', 'author' => 'A', 'vermelding' => 'B', 'text' => 'Eerste zin. Tweede zin.' ) );
    }
}

require dirname( __DIR__ ) . '/includes/functies.php';
require dirname( __DIR__ ) . '/includes/homepages.php';
require dirname( __DIR__ ) . '/includes/home-midden.php';
require dirname( __DIR__ ) . '/includes/whatsapp.php';
require dirname( __DIR__ ) . '/includes/blokken-bewijs.php';

/** Benoem de site en de situatie bij een mislukte controle. */
function sfp_test_controle( $goed, $naam ) {
    if ( ! $goed ) {
        throw new RuntimeException( $GLOBALS['host'] . ' ' . $GLOBALS['geval'] . ' ' . $naam );
    }
    ++$GLOBALS['aantal'];
}

/** Vergelijk de knop, de editor en de getoonde review in dezelfde context. */
function sfp_test_kaart( $code, $actief ) {
    $sws       = 'sws' === $code;
    $rij       = in_array( $code, array( 'dps', 'cvd', 'dst', 'slb' ), true );
    $fragment  = $sws || ( $actief && $rij );
    $latepoint = $sws || ( $actief && 'fl' !== $code );
    ob_start();
    sfp_page_config_whatsapp_button();
    $knop               = explode( '<script>', ob_get_clean() )[0];
    $blokken            = sfp_page_config_bewijs_blokken( array() );
    $GLOBALS['context'] = 'admin';
    $GLOBALS['editor']  = '';
    sfp_page_config_bewijs_editor_data();
    $GLOBALS['context'] = 'bezoek';
    sfp_test_controle( str_contains( $knop, 'id="waButton"' ), 'knop' );
    sfp_test_controle( $latepoint === str_contains( $knop, ' data-sfp-latepoint' ), 'LatePoint' );
    sfp_test_controle( ( $sws || $rij ) === isset( $blokken['sfp/review']['attributes']['fragment'] ), 'attribuut' );
    sfp_test_controle( $fragment === str_contains( $GLOBALS['editor'], '"fragment":true' ), 'editor' );
    $kaart = sfp_page_config_render_review_kaart( array( 'review' => 'mr_1', 'fragment' => 'Tweede zin.' ) );
    sfp_test_controle( $fragment === str_contains( $kaart, 'class="sfp-citaat" hidden>Tweede zin.' ), 'citaat' );
    sfp_test_controle( $fragment === str_contains( $kaart, 'reviews_volledig' ), 'lees volledig' );
    $GLOBALS['context'] = 'json';
    $voorbeeld = sfp_page_config_render_review_kaart( array( 'review' => 'mr_1', 'fragment' => 'Tweede zin.' ) );
    sfp_test_controle( $fragment === str_contains( $voorbeeld, 'reviews_volledig' ), 'blokvoorbeeld' );
    sfp_test_controle( ( $actief && $rij ) === str_contains( $voorbeeld, 'class="sfp-citaat">Tweede zin.' ), 'citaat zichtbaar in de editor' );
    $GLOBALS['alleen_lezen'] = true;
    sfp_test_controle( ! sfp_page_config_home_review_editor(), 'geen bewerkrecht' );
    $GLOBALS['alleen_lezen'] = false;
    $GLOBALS['context']      = 'bezoek';
    sfp_test_controle( str_contains( $kaart, 'Eerste zin. Tweede zin.' ), 'volledige bron' );
    sfp_test_controle( $sws === str_contains( $kaart, 'A · B' ), 'gecombineerde naam' );
    sfp_test_controle( $sws !== str_contains( $kaart, 'sfp-review-kaart__bron">B</p>' ), 'aparte bron' );
    foreach ( array( null, 'Geen brontekst.', 'Eerste zin. Tweede zin.', array() ) as $waarde ) {
        $attrs = array( 'review' => 'mr_1' );
        if ( null !== $waarde ) {
            $attrs['fragment'] = $waarde;
        }
        $kaart = sfp_page_config_render_review_kaart( $attrs );
        sfp_test_controle( ! str_contains( $kaart, 'sfp-citaat' ) && str_contains( $kaart, 'Eerste zin. Tweede zin.' ), 'terugval' );
        sfp_test_controle( ( ! $actief || $sws ) === str_contains( $kaart, 'reviews_lees_verder' ), 'lees verder' );
    }
}

$aantal  = 0;
$context = 'bezoek';
$ids     = array( 'dps' => 22429, 'cvd' => 23075, 'dga' => 506, 'dst' => 20, 'slb' => 284, 'sws' => 377, 'fl' => 2940 );
$held    = '<!-- wp:sfp/held {"className":"extra sfp-home-start voorbeeld"} -->';
$oud     = '<!-- wp:sfp/held {} -->';
$post    = new WP_Post();
foreach ( sfp_page_config_functies_sites() + array( 'onbekend' => 'speakwithsteve.com.example.org' ) as $code => $host ) {
    $front = $ids[ $code ] ?? 377;
    foreach ( array( 'oud', 'kopie', 'nieuw' ) as $geval ) {
        $post->ID           = 'kopie' === $geval ? $front + 1 : $front;
        $post->post_content = 'oud' === $geval ? $oud : "\n" . $held;
        $actief             = 'nieuw' === $geval && isset( $ids[ $code ] );
        sfp_test_controle( ( $actief ? $code : '' ) === sfp_page_config_home_merk(), 'activering' );
        sfp_test_kaart( $code, $actief );
        $portret = 0;
        $slug    = 'stephanborggreve';
        $auteurs = array( 'dps' => 7, 'cvd' => 2, 'dga' => 2, 'dst' => 1 );
        $auteur  = $auteurs[ $code ] ?? 88;
        sfp_test_controle( ( $actief && isset( $auteurs[ $code ] ) ) === str_contains( sfp_page_config_home_avatar( $auteur ), 'alt=""' ), 'eigen portret' );
        sfp_test_controle( '' === sfp_page_config_home_avatar( 77 ), 'ander ID' );
        $slug = 'andere-auteur';
        sfp_test_controle( '' === sfp_page_config_home_avatar( $auteur ), 'andere auteur' );
        if ( $actief ) {
            $portret = 99;
            sfp_test_controle( str_contains( sfp_page_config_home_avatar( 77 ), '99.jpg' ), 'eigen profiel' );
            foreach ( array( 100, 101 ) as $portret ) {
                sfp_test_controle( '' === sfp_page_config_home_avatar( 77 ), 'ongeldig of extern' );
            }
        }
    }
    foreach ( array( 'admin', 'vroeg', 'json', 'archief', 'bericht', 'feed', 'embed' ) as $context ) {
        sfp_test_controle( '' === sfp_page_config_home_merk(), $context );
    }
    $context = 'bezoek';
    foreach ( array(
        'andere klasse' => str_replace( 'sfp-home-start', 'sfp-home-start-extra', $held ),
        'ander blok'    => str_replace( 'sfp/held', 'sfp/sectie', $held ),
        'tweede blok'   => $oud . $held,
        'ongeldig'      => '<!-- wp:sfp/held {"className":["sfp-home-start"]} -->',
    ) as $geval => $inhoud ) {
        $post->post_content = $inhoud;
        sfp_test_controle( '' === sfp_page_config_home_merk(), 'geen activering' );
        sfp_test_kaart( $code, false );
    }
    $geval              = 'vervangende voorpagina';
    $post->post_content = $held;
    ++$front;
    $post->ID = $front;
    sfp_test_controle( '' === sfp_page_config_home_merk(), 'alleen het overeengekomen ID' );
    sfp_test_kaart( $code, false );
}
echo "OK: $aantal controles voor homepages, WhatsApp en reviews\n";
