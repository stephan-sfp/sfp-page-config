<?php
/** De uitzonderingen voor SwS gelden alleen op dat domein, ook bij gekopieerde blokken. */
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
function get_queried_object_id() { return 377; }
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
        return array( array( 'id' => 'mr_1', 'author' => 'A', 'text' => 'Eerste zin. Tweede zin.' ) );
    }
}

require dirname( __DIR__ ) . '/includes/functies.php';
require dirname( __DIR__ ) . '/includes/whatsapp.php';
require dirname( __DIR__ ) . '/includes/blokken-bewijs.php';

$aantal = 0;
foreach ( sfp_page_config_functies_sites() + array( 'onbekend' => 'speakwithsteve.com.example.org' ) as $code => $host ) {
    $sws = 'sws' === $code;
    ob_start();
    sfp_page_config_whatsapp_button();
    $knop = explode( '<script>', ob_get_clean() )[0];
    $blokken = sfp_page_config_bewijs_blokken( array() );
    sfp_page_config_bewijs_editor_data();
    $kaart = sfp_page_config_render_review_kaart( array( 'review' => 'mr_1', 'fragment' => 'Tweede zin.' ) );
    $gewoon = sfp_page_config_render_review_kaart( array( 'review' => 'mr_1' ) );
    foreach ( array(
        'knop'      => str_contains( $knop, 'id="waButton"' ),
        'LatePoint' => $sws === str_contains( $knop, ' data-sfp-latepoint' ),
        'attribuut' => $sws === isset( $blokken['sfp/review']['attributes']['fragment'] ),
        'editor'    => $sws === str_contains( $editor, '"fragment":true' ),
        'citaat'    => $sws === str_contains( $kaart, 'sfp-citaat' ),
        'volledig'  => str_contains( $kaart, 'Eerste zin. Tweede zin.' ),
        'bestaand'  => ! str_contains( $gewoon, 'sfp-citaat' ) && str_contains( $gewoon, 'reviews_lees_verder' ),
    ) as $controle => $goed ) {
        if ( ! $goed ) {
            throw new RuntimeException( $host . ' ' . $controle );
        }
        ++$aantal;
    }
}
echo "OK: $aantal controles voor WhatsApp en reviews\n";
