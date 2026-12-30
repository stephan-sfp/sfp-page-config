<?php
/**
 * Bewaak de bestaande SwS-uitzondering en de opt-in van de zeven eigen homepages.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
require __DIR__ . '/hulp/class-wp-post.php';
class_alias( SFP_Test_Home_Post::class, 'WP_Post' );
require dirname( __DIR__ ) . '/includes/reviews/class-sfp-reviews-manual.php';

/** Registreer geen acties tijdens deze test. */
function add_action() {}

/** Registreer geen filters tijdens deze test. */
function add_filter() {}

/** Geef het actieve testdomein. */
function home_url() {
    return 'https://' . $GLOBALS['host'] . '/';
}

/**
 * Lees het gevraagde URL-deel.
 *
 * @param string $url  Testadres.
 * @param int    $deel Gevraagd onderdeel.
 */
function wp_parse_url( $url, $deel ) {
    return parse_url( $url, $deel );
}

/** Activeer alleen pagina’s. */
function sfp_page_config_post_types() {
    return array( 'page' );
}

/** Gebruik een afzonderlijke pagina. */
function is_singular() {
    return true;
}

/** Schakel WhatsApp in. */
function sfp_page_config_onderdeel_aan() {
    return true;
}

/** Gebruik de voorpagina van dit geval. */
function get_post() {
    return $GLOBALS['sfp_test_post'];
}

/** Geef de profielafbeelding van dit geval. */
function get_user_meta() {
    return $GLOBALS['portret'];
}

/** Geef de auteursnaam van dit geval. */
function get_the_author_meta() {
    return $GLOBALS['slug'];
}

/**
 * Bijlage 100 is geen foto.
 *
 * @param int $id Bijlagenummer.
 */
function wp_attachment_is_image( $id ) {
    return 100 !== $id;
}

/**
 * Bijlage 101 staat op een ander domein.
 *
 * @param int $id Bijlagenummer.
 */
function wp_get_attachment_image_url( $id ) {
    return ( 101 === $id ? 'https://example.org/' : home_url() ) . $id . '.jpg';
}

/** Geef de opgevraagde pagina. */
function get_queried_object() {
    return $GLOBALS['sfp_test_post'];
}

/** Geef het nummer van de opgevraagde pagina. */
function get_queried_object_id() {
    return get_queried_object()->ID;
}

/** Gebruik dezelfde pagina voor de editor. */
function get_the_id() {
    return get_queried_object_id();
}

/**
 * Lever de ingestelde voorpagina en de opgeslagen handmatige review.
 *
 * @param string $key      Optienaam.
 * @param mixed  $terugval Waarde voor ontbrekende opties.
 * @return mixed
 */
function get_option( $key, $terugval = false ) {
    if ( 'page_on_front' === $key ) {
        return $GLOBALS['front'];
    }
    if ( 'sfp_reviews_manual' === $key ) {
        return '[{"id":"mr_1","author":"A","vermelding":"B","text":"Eerste zin. Tweede zin."}]';
    }
    return $terugval;
}

/**
 * Controleer of de editor deze pagina mag wijzigen.
 *
 * @param string $actie Gevraagd recht.
 * @param int    $id    Paginanummer.
 */
function current_user_can( $actie, $id ) {
    return 'edit_post' === $actie && get_the_id() === $id && empty( $GLOBALS['alleen_lezen'] );
}

/** Herken het beheer. */
function is_admin() {
    return 'admin' === $GLOBALS['context'];
}

/**
 * Herken een verzoek vóór de WordPress-query.
 *
 * @param string $action Naam van de actie.
 */
function did_action( $action ) {
    return 'wp' === $action && 'vroeg' !== $GLOBALS['context'];
}

/** Herken het blokvoorbeeld. */
function wp_is_json_request() {
    return 'json' === $GLOBALS['context'];
}

/** Controleer of de voorpagina is opgevraagd. */
function is_front_page() {
    return 'archief' !== $GLOBALS['context'] && get_the_id() === get_option( 'page_on_front' );
}

/** Sluit berichten uit. */
function is_page() {
    return 'bericht' !== $GLOBALS['context'];
}

/** Herken een feed. */
function is_feed() {
    return 'feed' === $GLOBALS['context'];
}

/** Herken ingesloten pagina’s. */
function is_embed() {
    return 'embed' === $GLOBALS['context'];
}

/**
 * Lees de eerste blokkop uit de testgegevens.
 *
 * @param string $content Inhoud van de testpagina.
 * @return array
 */
function parse_blocks( $content ) {
    if ( ! preg_match( '~^<!-- wp:([^ ]+) (\{.*?\}) /?-->~', $content, $match ) ) {
        return array();
    }
    return array(
        array(
            'blockName' => $match[1],
            'attrs'     => json_decode( $match[2], true ),
        ),
    );
}
/** Zet WhatsApp aan op de testpagina. */
function get_post_meta() {
    return '1';
}

/**
 * Gebruik de standaardinstelling.
 *
 * @param string $id   Sleutel.
 * @param mixed  $norm Standaardwaarde.
 */
function sfp_page_config_get_setting( $id, $norm ) {
    return $norm;
}

/** Geef een fictief telefoonnummer. */
function sfp_page_config_whatsapp_norm() {
    return '123';
}

/**
 * Toon de vertaalsleutel in de uitvoer.
 *
 * @param string $id Vertaalsleutel.
 */
function sfp_page_config_tekst( $id ) {
    return $id;
}

/**
 * Behoud alleen het basisadres.
 *
 * @param array  $args Parameters.
 * @param string $url  Basisadres.
 */
function add_query_arg( $args, $url ) {
    return $url;
}

/**
 * Geef het vaste testadres door.
 *
 * @param string $url Testadres.
 */
function esc_url( $url ) {
    return $url;
}

/**
 * Escape de zichtbare tekst.
 *
 * @param string $s Tekst.
 */
function esc_html( $s ) {
    return htmlspecialchars( $s );
}

/**
 * Escape een attribuutwaarde.
 *
 * @param string $s Inhoud.
 */
function esc_attr( $s ) {
    return htmlspecialchars( $s );
}

/**
 * Lees alleen de reviewtekst.
 *
 * @param string $s Review.
 */
function wp_strip_all_tags( $s ) {
    return strip_tags( $s );
}

/** Laat de opmaak buiten de controle. */
function sfp_page_config_blokken_css_vangnet() {
    return '';
}

/**
 * Neem alleen de klassen over.
 *
 * @param array $klassen CSS-klassen.
 */
function sfp_page_config_blok_omhulling( $klassen ) {
    return 'class="' . implode( ' ', $klassen ) . '"';
}

/** Behandel het editorscript als geregistreerd. */
function wp_script_is() {
    return true;
}

/**
 * Behoud het beheerpad.
 *
 * @param string $pad Beheerpad.
 */
function admin_url( $pad ) {
    return $pad;
}

/**
 * Serialiseer de editorgegevens.
 *
 * @param mixed $data Editorinformatie.
 */
function wp_json_encode( $data ) {
    return json_encode( $data );
}

/**
 * Bewaar de editorgegevens voor de controle.
 *
 * @param string $id   Scriptnaam.
 * @param string $data Editorinformatie.
 */
function wp_add_inline_script( $id, $data ) {
    $GLOBALS['editor'] = $data;
}

require dirname( __DIR__ ) . '/includes/functies.php';
require dirname( __DIR__ ) . '/includes/homepages.php';
require dirname( __DIR__ ) . '/includes/home-midden.php';
require dirname( __DIR__ ) . '/includes/whatsapp.php';
require dirname( __DIR__ ) . '/includes/blokken-bewijs.php';

/**
 * Benoem de site en de situatie bij een mislukte controle.
 *
 * @param bool   $goed Resultaat.
 * @param string $naam Onderwerp.
 * @throws RuntimeException Wanneer de controle afwijkt.
 */
function sfp_test_controle( $goed, $naam ) {
    if ( ! $goed ) {
        throw new RuntimeException( esc_html( $GLOBALS['host'] . ' ' . $GLOBALS['geval'] . ' ' . $naam ) );
    }
    ++$GLOBALS['aantal'];
}

/**
 * Vergelijk de knop, de editor en de getoonde review in dezelfde context.
 *
 * @param string $code   Merkcode.
 * @param bool   $actief Homepageopmaak ingeschakeld.
 */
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
    sfp_test_controle( str_contains( $knop, ' data-sfp-latepoint' ) === $latepoint, 'LatePoint' );
    sfp_test_controle( ( $sws || $rij ) === isset( $blokken['sfp/review']['attributes']['fragment'] ), 'attribuut' );
    sfp_test_controle( str_contains( $GLOBALS['editor'], '"fragment":true' ) === $fragment, 'editor' );
    $keuze = array(
        'review'   => 'mr_1',
        'fragment' => 'Tweede zin.',
    );
    $kaart = sfp_page_config_render_review_kaart( $keuze );
    sfp_test_controle( str_contains( $kaart, 'class="sfp-citaat" hidden>Tweede zin.' ) === $fragment, 'citaat' );
    sfp_test_controle( str_contains( $kaart, 'reviews_volledig' ) === $fragment, 'lees volledig' );
    $GLOBALS['context'] = 'json';
    $voorbeeld          = sfp_page_config_render_review_kaart( $keuze );
    sfp_test_controle( str_contains( $voorbeeld, 'reviews_volledig' ) === $fragment, 'blokvoorbeeld' );
    sfp_test_controle( ( $actief && $rij ) === str_contains( $voorbeeld, 'class="sfp-citaat">Tweede zin.' ), 'citaat zichtbaar in de editor' );
    $GLOBALS['alleen_lezen'] = true;
    sfp_test_controle( ! sfp_page_config_home_review_editor(), 'geen bewerkrecht' );
    $GLOBALS['alleen_lezen'] = false;
    $GLOBALS['context']      = 'bezoek';
    sfp_test_controle( str_contains( $kaart, 'Eerste zin. Tweede zin.' ), 'volledige bron' );
    sfp_test_controle( str_contains( $kaart, 'A · B' ) === $sws, 'gecombineerde naam' );
    sfp_test_controle( str_contains( $kaart, 'sfp-review-kaart__bron">B</p>' ) !== $sws, 'aparte bron' );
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
$ids     = array(
    'dps' => 22429,
    'cvd' => 23075,
    'dga' => 506,
    'dst' => 20,
    'slb' => 284,
    'sws' => 377,
    'fl'  => 2940,
);
$held    = '<!-- wp:sfp/held {"className":"extra sfp-home-start voorbeeld"} -->';
$oud     = '<!-- wp:sfp/held {} -->';

$sfp_test_post = new WP_Post();
foreach ( sfp_page_config_functies_sites() + array( 'onbekend' => 'speakwithsteve.com.example.org' ) as $code => $host ) {
    $front = $ids[ $code ] ?? 377;
    foreach ( array( 'oud', 'kopie', 'nieuw' ) as $geval ) {
        $sfp_test_post->ID           = 'kopie' === $geval ? $front + 1 : $front;
        $sfp_test_post->post_content = 'oud' === $geval ? $oud : "\n" . $held;
        $actief                      = 'nieuw' === $geval && isset( $ids[ $code ] );
        sfp_test_controle( ( $actief ? $code : '' ) === sfp_page_config_home_merk(), 'activering' );
        sfp_test_kaart( $code, $actief );
        $portret = 0;
        $slug    = 'stephanborggreve';
        $auteurs = array(
            'dps' => 7,
            'cvd' => 2,
            'dga' => 2,
            'dst' => 1,
        );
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
        $sfp_test_post->post_content = $inhoud;
        sfp_test_controle( '' === sfp_page_config_home_merk(), 'geen activering' );
        sfp_test_kaart( $code, false );
    }
    $geval                       = 'vervangende voorpagina';
    $sfp_test_post->post_content = $held;
    ++$front;
    $sfp_test_post->ID = $front;
    sfp_test_controle( '' === sfp_page_config_home_merk(), 'alleen het overeengekomen ID' );
    sfp_test_kaart( $code, false );
}
echo 'OK: ' . (int) $aantal . " controles voor homepages, WhatsApp en reviews\n";
