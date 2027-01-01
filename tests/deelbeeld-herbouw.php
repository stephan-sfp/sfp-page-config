<?php
/**
 * Gerichte herbouw met tijdelijke uploads en een fictief bericht. Test ook
 * zonder GD de selectie en het herstel. Met GD gaan echte JPG's door de route.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
    exit( 1 );
}
error_reporting( E_ALL );
set_error_handler(
    static function ( $niveau, $tekst, $bestand, $regel ) {
        throw new ErrorException( $tekst, 0, $niveau, $bestand, $regel );
    }
);
define( 'ABSPATH', __DIR__ . '/' );
define( 'SFP_PAGE_CONFIG_DIR', sys_get_temp_dir() . '/sfp-kaart-' . bin2hex( random_bytes( 8 ) ) . '/' );

/**
 * Test zonder afhankelijkheid van de PHP-instellingen voor assert.
 *
 * @param bool   $ok Uitkomst.
 * @param string $wat Controle.
 * @throws RuntimeException Bij afwijking.
 */
function check_kaart( $ok, $wat ) {
    if ( ! $ok ) {
        throw new RuntimeException( $wat );
    }
}

/** Alleen de foutcode is relevant. */
class WP_Error {
    /**
     * Bewaar de foutcode.
     *
     * @param string $code Foutcode.
     */
    public function __construct( public string $code ) {}
}

/**
 * Herken een WordPress-fout.
 *
 * @param mixed $x Uitkomst.
 */
function is_wp_error( $x ) {
    return $x instanceof WP_Error;
}

/** URL-parameters van het fictieve bericht. */
class WP_REST_Request extends ArrayObject {
    /** Het pad is vast, ook als iemand een andere ID meestuurt. */
    public function get_url_params() {
        return array( 'id' => 890 );
    }
}

/** Geen WordPress-hooks uitvoeren. */
function add_action() {}
/** Geen WordPress-filters uitvoeren. */
function add_filter() {}

/**
 * Bewaar de route en callbacks.
 *
 * @param string $ns Naamruimte.
 * @param string $pad Pad.
 * @param array  $route Route.
 */
function register_rest_route( $ns, $pad, $route ) {
    $GLOBALS['routes'][ $ns . $pad ] = $route;
}

/**
 * Alleen deze fictieve gebruiker en zijn eigen objecten mogen schrijven.
 *
 * @param string $recht Bevoegdheid.
 * @param int    $id Object.
 */
function current_user_can( $recht, $id = 0 ) {
    if ( 'manage_options' === $recht ) {
        return empty( $GLOBALS['geen_beheer'] );
    }
    return 'edit_post' === $recht && in_array( $id, array( 890, 10, 11 ), true ) && $id !== $GLOBALS['geweigerd'];
}

/**
 * Lees het objecttype.
 *
 * @param int $id Object.
 */
function get_post_type( $id ) {
    return 890 === $id ? 'post' : 'attachment';
}

/** Alleen artikelen. */
function sfp_page_config_artikel_posttypes() {
    return array( 'post' );
}

/** Het testbericht. */
function get_post() {
    return (object) array(
        'ID'           => 890,
        'post_status'  => $GLOBALS['status_proef'] ?? 'publish',
        'post_type'    => 'post',
        'post_name'    => 'proef',
        'post_author'  => 3,
        'post_content' => 'proef',
        'post_title'   => 'Test',
    );
}

/** De bijlagen horen bij het testbericht. */
function get_post_field() {
    return 890;
}

/**
 * Lees de fictieve database.
 *
 * @param int    $id Object.
 * @param string $veld Metasleutel.
 */
function get_post_meta( $id, $veld ) {
    return $GLOBALS['meta'][ $id ][ $veld ] ?? '';
}

/**
 * Simuleer een voorwaardelijke update en een fout vóór of na opslaan.
 *
 * @param int    $id Object.
 * @param string $veld Metasleutel.
 * @param mixed  $naar Nieuwe waarde.
 * @param mixed  $van Verwachte oude waarde.
 * @throws RuntimeException Bij een gesimuleerde fout na opslaan.
 */
function update_post_meta( $id, $veld, $naar, $van ) {
    ++$GLOBALS['stap'];
    if ( $GLOBALS['stap'] === $GLOBALS['fout'] || get_post_meta( $id, $veld, true ) !== $van ) {
        return false;
    }
    $GLOBALS['meta'][ $id ][ $veld ] = $naar;
    if ( -$GLOBALS['stap'] === $GLOBALS['fout'] ) {
        throw new RuntimeException( 'Na opslaan' );
    }
    return true;
}

/**
 * Simuleer een ongewijzigde waarde.
 *
 * @param mixed $in Testwaarden zonder schuine strepen.
 */
function wp_slash( $in ) {
    return $in;
}

/**
 * Geef het lokale pad voor deze bijlage.
 *
 * @param int $id Bijlage.
 */
function get_attached_file( $id ) {
    return SFP_PAGE_CONFIG_DIR . get_post_meta( $id, '_wp_attached_file', true );
}

/**
 * Gebruik bestandsnamen binnen de tijdelijke map.
 *
 * @param string $pad Bestand.
 */
function _wp_relative_upload_path( $pad ) {
    return basename( $pad );
}

/**
 * Sluit het pad af met een schuine streep.
 *
 * @param string $pad Map.
 */
function trailingslashit( $pad ) {
    return rtrim( $pad, '/' ) . '/';
}

/** Alleen de eigen tijdelijke map. */
function wp_upload_dir() {
    return array( 'basedir' => SFP_PAGE_CONFIG_DIR );
}

/**
 * Maak een unieke naam voor de proef.
 *
 * @param string $map Map.
 * @param string $naam Bestandsnaam.
 */
function wp_unique_filename( $map, $naam ) {
    return file_exists( $map . '/' . $naam ) ? 'deelbeeld-extra-' . $naam : $naam;
}

/**
 * Ruim alleen nieuw gemaakte proefbestanden op.
 *
 * @param string $pad Een mislukt nieuw bestand.
 */
function wp_delete_file( $pad ) {
    check_kaart( dirname( $pad ) === realpath( SFP_PAGE_CONFIG_DIR ), 'Verwijdering buiten de proefmap' );
    unlink( $pad ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Alleen de eigen proefmap.
}

/** Eén werkelijk samenvattingsblok en één ander beeldtype. */
function parse_blocks() {
    return array(
        array(
            'blockName' => 'sfp/inzicht',
            'attrs'     => array( 'tekst' => 'Buiten bereik.' ),
        ),
        array( 'blockName' => 'sfp/samenvatting' ),
    );
}

/** De ongewijzigde punten. */
function serialize_blocks() {
    return '<li>Een</li><li>Twee</li>';
}

/**
 * Laat de tekst ongewijzigd.
 *
 * @param string $tekst Voorbeeldtekst.
 */
function sfp_page_config_inzicht_kses( $tekst ) {
    return $tekst;
}

/**
 * Lees een blokveld.
 *
 * @param array  $attrs Velden.
 * @param string $naam Naam.
 */
function sfp_page_config_blok_attr( $attrs, $naam ) {
    return $attrs[ $naam ] ?? '';
}

/**
 * Strip alleen de HTML.
 *
 * @param string $tekst Tekst zonder opmaak.
 */
function wp_strip_all_tags( $tekst ) {
    return strip_tags( $tekst );
}

/** Titel van het testartikel. */
function get_the_title() {
    return 'Test';
}

/** Voorbeeldlabel. */
function sfp_page_config_artikel_tekst() {
    return 'Test';
}

/** Voorbeeldvoet. */
function sfp_page_config_artikel_teksten() {
    return array( 'nl' => array( 'deelkaart_onderregel' => 'Proef' ) );
}

/** Voorbeeldtaal. */
function sfp_page_config_taal() {
    return 'nl';
}

/** Voorbeeldauteur. */
function get_the_author_meta() {
    return 'Auteur';
}

/** Lokale sleutel van het portret. */
function get_avatar_url() {
    return ! empty( $GLOBALS['geen_portret'] ) ? '' : 'auteur';
}

/** Fictief merk. */
function home_url() {
    return 'https://proef.invalid';
}

/** Vaste host. */
function wp_parse_url() {
    return 'proef.invalid';
}

/** Fictief palet. */
function astra_get_option() {
    return array( 'palette' => array( '#111', '#ddd', '#fff' ) );
}

/** Rollen van het fictieve palet. */
function sfp_page_config_kleurrollen_slots() {
    return array(
        'primair'   => 0,
        'secundair' => 1,
        'wit'       => 2,
    );
}

/**
 * Geef de bronwaarde terug.
 *
 * @param string $naam Filternaam.
 * @param mixed  $waarde Bronwaarde.
 */
function apply_filters( $naam, $waarde ) {
    return $waarde;
}

/**
 * Codeer voor de controlewaarde van het beeld.
 *
 * @param mixed $data Gegevens voor de hash.
 */
function wp_json_encode( $data ) {
    return json_encode( $data );
}

/**
 * Simuleer het tekenen op het uiteindelijke formaat.
 *
 * @param array $gegevens Alleen vierkanten mogen hier komen.
 */
function sfp_page_config_deelbeeld_teken( $gegevens ) {
    $GLOBALS['getekend'][] = $gegevens['soort'];
    return $GLOBALS['mislukt'] === $gegevens['variant'] ? false : imagecreatetruecolor( 1080, 1080 );
}

/**
 * Meet de geëxporteerde JPEG met GD indien aanwezig.
 *
 * @param string $pad Alleen de codering van de JPG wordt met GD echt uitgevoerd.
 */
function wp_getimagesize( $pad ) {
    return ! extension_loaded( 'gd' ) || str_ends_with( $pad, '.img' ) ? array( 1080, 1080, IMAGETYPE_JPEG ) : getimagesize( $pad );
}

if ( ! extension_loaded( 'gd' ) ) {
    /** Vervang uitsluitend het tekenwerk zonder GD. */
    function imagecreatetruecolor() {
        return true;
    }
    /** GD-controle. */
    function imagettftext() {}
    /** GD-controle. */
    function imagettfbbox() {}
    /** GD-controle. */
    function imageinterlace() {}
    /** Geen echte JPEG zonder GD. */
    function imagejpeg() {
        return true;
    }
    /** Geen echte JPEG zonder GD. */
    function imagecreatefromjpeg() {
        return true;
    }
}

// Een tweede lezing uit de proefdatabase, ook bij een gelijktijdige wijziging.
// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- CLI zonder geladen WordPress, alleen de fictieve database.
$GLOBALS['wpdb'] = new class() {
    /**
     * Fictieve tabel.
     *
     * @var string
     */
    public $posts = 'test_posts';

    /** Geen query op een werkelijke database. */
    public function prepare() {
        return 'proef';
    }

    /** Test beide gewijzigde bronvelden. */
    public function get_row() {
        $bron = get_post();
        if ( ! empty( $GLOBALS['gewijzigd'] ) ) {
            $bron->{$GLOBALS['gewijzigd']} = 'anders';
        }
        return $bron;
    }
};
require dirname( __DIR__ ) . '/includes/deelbeeld.php';
define( 'MONTH_IN_SECONDS', 2592000 );
sfp_page_config_deelbeeld_rest();
$route                = $GLOBALS['routes']['sfp/v1/deelbeeld/(?P<id>[1-9]\d*)/samenvattingen'];
$GLOBALS['geweigerd'] = 890;
check_kaart( 'POST' === $route['methods'] && ! $route['permission_callback']( new WP_REST_Request( array( 'id' => 890 ) ) ), 'Berichtrecht' );
check_kaart( 'sfp_kaart_id' === $route['callback']( new WP_REST_Request( array( 'id' => 891 ) ) )->code, 'ID in pad is leidend' );
$GLOBALS['geweigerd']   = 0;
$GLOBALS['geen_beheer'] = true;
check_kaart( ! $route['permission_callback']( new WP_REST_Request( array( 'id' => 890 ) ) ), 'Berichtrecht zonder beheerrecht' );
$GLOBALS['geen_beheer'] = false;
check_kaart( $route['permission_callback']( new WP_REST_Request( array( 'id' => 890 ) ) ), 'Beheerrecht en berichtrecht' );
$GLOBALS['mislukt']  = '';
$GLOBALS['stap']     = 0;
$GLOBALS['fout']     = 0;
$GLOBALS['getekend'] = array();
$proefmap            = SFP_PAGE_CONFIG_DIR;
$kaarten             = array( 'samenvatting-1', 'samenvatting-1-licht' );
$start               = array(
    890 => array(
        '_sfp_deelbeeld' => array(
            'inzicht-1' => array(
                'id'      => 1,
                'actueel' => true,
            ),
            'rest-2'    => array(
                'id'      => 2,
                'actueel' => true,
            ),
        ),
    ),
);
try {
    foreach ( array( 'includes', 'assets/deelkaart', 'sfp-deelbeeld/portret' ) as $sub ) {
        mkdir( $proefmap . $sub, 0700, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Afzonderlijke testmap.
    }
    file_put_contents( $proefmap . 'includes/deelbeeld-tekenen.php', '' );
    $merk = array(
        'kop'    => 'bron.json',
        'spatie' => 0,
        'logos'  => array_fill_keys( array( 'aa', 'ab', 'ac' ), 'bron.json' ),
    );
    file_put_contents(
        $proefmap . 'assets/deelkaart/bron.json',
        json_encode(
            array(
                'merken'  => array( 'proef.invalid' => $merk ),
                'basis'   => array(),
                'revisie' => 'test',
            )
        )
    );
    file_put_contents( $proefmap . 'sfp-deelbeeld/portret/3-' . substr( md5( 'auteur' ), 0, 10 ) . '.img', 'proef' );
    foreach ( $kaarten as $i => $sleutel ) {
        $media_id = 10 + $i;
        $naam     = 'deelbeeld-' . $sleutel . '.jpg';
        file_put_contents( $proefmap . $naam, 'oud' );
        file_put_contents( $proefmap . sfp_page_config_deelbeeld_klein_pad( $naam ), 'webp' );
        $start[890]['_sfp_deelbeeld'][ $sleutel ] = array(
            'id'       => $media_id,
            'hash'     => 'oud',
            'controle' => sfp_page_config_deelbeeld_controle( '7|Test|Een Twee' ),
            'actueel'  => true,
        );
        $start[ $media_id ]                       = array(
            '_sfp_deelbeeld_van'      => '890:' . $sleutel,
            '_wp_attached_file'       => $naam,
            '_wp_attachment_metadata' => array(
                'width'  => 1080,
                'height' => 1080,
                'file'   => $naam,
                'extra'  => 'bewaren',
            ),
        );
    }
    $herbouw                 = static fn() => sfp_page_config_deelbeeld_maak( 890, false, true );
    $voor                    = scandir( $proefmap );
    $GLOBALS['meta']         = $start;
    $GLOBALS['geen_portret'] = true;
    check_kaart( 'sfp_kaart_portret' === $herbouw()->code, 'Geen stilzwijgend ontbrekend portret' );
    $GLOBALS['geen_portret'] = false;
    $GLOBALS['geweigerd']    = 11;
    check_kaart( 'sfp_kaart_slot' === $herbouw()->code, 'Geen schrijfrecht op licht' );
    $GLOBALS['geweigerd']                      = 0;
    $GLOBALS['meta'][10]['_sfp_deelbeeld_van'] = '991:samenvatting-1';
    check_kaart( 'sfp_kaart_slot' === $herbouw()->code, 'Vreemde bijlage' );
    $GLOBALS['meta'] = $start;
    $GLOBALS['meta'][890]['_sfp_deelbeeld']['samenvatting-1']['controle'] = 'gewijzigd';
    check_kaart( 'sfp_kaart_slot' === $herbouw()->code && ! $GLOBALS['getekend'], 'Gewijzigde tekst' );
    $GLOBALS['meta'] = $start;
    unset( $GLOBALS['meta'][890]['_sfp_deelbeeld']['samenvatting-1-licht'] );
    check_kaart( 'sfp_kaart_slot' === $herbouw()->code && ! $GLOBALS['getekend'], 'Ontbrekende variant' );
    $GLOBALS['meta'] = $start;
    symlink( get_attached_file( 10 ), $proefmap . 'deelbeeld-link.jpg' );
    $GLOBALS['meta'][10]['_wp_attached_file']               = 'deelbeeld-link.jpg';
    $GLOBALS['meta'][10]['_wp_attachment_metadata']['file'] = 'deelbeeld-link.jpg';
    check_kaart( 'sfp_kaart_herbouw' === $herbouw()->code && ! $GLOBALS['getekend'], 'Geen koppeling via symbolisch pad' );
    unlink( $proefmap . 'deelbeeld-link.jpg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Eigen proefkoppeling.
    $GLOBALS['meta']    = $start;
    $GLOBALS['mislukt'] = 'licht';
    check_kaart( 'sfp_kaart_herbouw' === $herbouw()->code && ! $GLOBALS['stap'] && scandir( $proefmap ) === $voor, 'Tweede variant mislukt' );
    $GLOBALS['mislukt']      = '';
    $GLOBALS['status_proef'] = 'trash';
    check_kaart( 'sfp_kaart_status' === $herbouw()->code && ! $GLOBALS['stap'], 'Artikel in de prullenbak' );
    unset( $GLOBALS['status_proef'] );
    foreach ( array( 'post_title', 'post_content', 'post_type', 'post_status' ) as $bronveld ) {
        $GLOBALS['gewijzigd'] = $bronveld;
        check_kaart( 'sfp_kaart_herbouw' === $herbouw()->code && ! $GLOBALS['stap'] && scandir( $proefmap ) === $voor, 'Gelijktijdige wijziging ' . $bronveld );
    }
    $GLOBALS['gewijzigd'] = '';
    foreach ( array( 1, 2, 3, 4, 5, -5 ) as $foutstap ) {
        $GLOBALS['stap'] = 0;
        $GLOBALS['fout'] = $foutstap;
        check_kaart( 'sfp_kaart_herbouw' === $herbouw()->code && $start === $GLOBALS['meta'] && scandir( $proefmap ) === $voor, 'Herstel na stap ' . $foutstap );
    }
    $GLOBALS['stap'] = 0;
    $GLOBALS['fout'] = 0;
    check_kaart( $kaarten === $herbouw()['gemaakt'] && 5 === $GLOBALS['stap'], 'Beide kaarten vernieuwd' );
    $na        = $GLOBALS['meta'];
    $bestanden = scandir( $proefmap );
    check_kaart( count( $bestanden ) === count( $voor ) + 2 && array( 'samenvatting' ) === array_unique( $GLOBALS['getekend'] ), 'Alleen vierkanten' );
    foreach ( array( 'inzicht-1', 'rest-2' ) as $sleutel ) {
        check_kaart( $na[890]['_sfp_deelbeeld'][ $sleutel ] === $start[890]['_sfp_deelbeeld'][ $sleutel ], 'Ander slot ongewijzigd' );
    }
    foreach ( array( 10, 11 ) as $media_id ) {
        $oud = $proefmap . $start[ $media_id ]['_wp_attached_file'];
        check_kaart( 'oud' === file_get_contents( $oud ) && 'webp' === file_get_contents( sfp_page_config_deelbeeld_klein_pad( $oud ) ), 'Oude bestanden' );
        check_kaart( get_attached_file( $media_id ) !== $oud && is_file( get_attached_file( $media_id ) ) && 'bewaren' === $na[ $media_id ]['_wp_attachment_metadata']['extra'], 'Nieuwe URL met overige metadata' );
    }
    $GLOBALS['getekend'] = array();
    check_kaart( $kaarten === $herbouw()['ongewijzigd'] && ! $GLOBALS['getekend'] && 5 === $GLOBALS['stap'] && $na === $GLOBALS['meta'] && scandir( $proefmap ) === $bestanden, 'Herhaling zonder bijwerking' );
    echo 'OK deelbeeld-herbouw ', extension_loaded( 'gd' ) ? 'met GD' : 'zonder GD', PHP_EOL;
} finally {
    $items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $proefmap, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
    foreach ( $items as $item ) {
        if ( $item->isDir() ) {
            rmdir( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Eigen testmap.
        } else {
            unlink( $item->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Eigen testmap.
        }
    }
    rmdir( $proefmap ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Eigen testmap.
}
