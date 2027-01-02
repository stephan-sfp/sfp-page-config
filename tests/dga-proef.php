<?php
/**
 * DGA-proef met een fictieve database, twee actoren en een lokale ASE-map.
 * Zelfstandig draaien met php tests/dga-proef.php, nooit met een geladen WordPress.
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
define( 'SFP_PAGE_CONFIG_VERSION', '9.8.7' );

/** Simuleer een afwijzing. */
class WP_Error {
    /**
     * Code van de fout.
     *
     * @var string
     */
    public $code;

    /**
     * Publieke melding.
     *
     * @var string
     */
    public $message;

    /**
     * Bewaar alleen de foutcode en het bericht.
     *
     * @param string $code Code.
     * @param string $message Melding.
     */
    public function __construct( $code, $message = '' ) {
        $this->code    = $code;
        $this->message = $message;
    }
}

/**
 * Test de foutsoort.
 *
 * @param mixed $uitkomst Resultaat.
 */
function is_wp_error( $uitkomst ) {
    return $uitkomst instanceof WP_Error;
}

/** De enige opslag in deze test. */
class SFP_DGA_Testregister {
    /**
     * Tabelnaam.
     *
     * @var string
     */
    public $options = 'test_options';

    /**
     * Tabelnaam.
     *
     * @var string
     */
    public $posts = 'test_posts';

    /**
     * Databasefout.
     *
     * @var string
     */
    public $last_error = '';

    /**
     * Tekst per sleutel.
     *
     * @var array
     */
    public $waarden = array();

    /**
     * Fictieve pagina's en snippets.
     *
     * @var array
     */
    public $objecten = array();

    /**
     * Meta per bericht.
     *
     * @var array
     */
    public $meta = array();

    /**
     * Verlies de eerstvolgende race bij schrijven.
     *
     * @var bool
     */
    public $conflict = false;

    /**
     * Forceer één mislukte databaseopdracht.
     *
     * @var bool
     */
    public $fout = false;

    /**
     * Laatste mislukte opdracht, uitsluitend in testgeheugen.
     *
     * @var array
     */
    public $mislukt = array();

    /**
     * Zat er een argument in de fouttrace van de mislukte opdracht?
     *
     * @var bool
     */
    public $trace_met_argumenten = true;

    /**
     * Begin expres met zichtbare SQL-fouten.
     *
     * @var bool
     */
    public $show_errors = true;

    /** Simuleer wpdb::hide_errors. */
    public function hide_errors() {
        return $this->show_errors( false );
    }

    /**
     * Herstel de eerdere scherminstelling.
     *
     * @param bool $toon Toon fouten.
     */
    public function show_errors( $toon ) {
        $voor              = $this->show_errors;
        $this->show_errors = $toon;
        return $voor;
    }

    /**
     * Controle op ongewenst automatisch laden.
     *
     * @var string
     */
    public $autoload = 'no';

    /**
     * Houd de parameters gescheiden. Er wordt geen SQL uitgevoerd.
     *
     * @param string $sql Opdracht.
     * @param mixed  ...$waarden Gebonden waarden.
     */
    public function prepare( $sql, ...$waarden ) {
        return array( $sql, $waarden );
    }

    /**
     * Lees uitsluitend de registeroptie.
     *
     * @param array $paar Opdracht en parameters.
     * @throws LogicException Bij onverwachte lezing.
     */
    public function get_var( $paar ) {
        list( $sql, $args ) = $paar;
        if ( ! str_contains( $sql, "SELECT CASE WHEN autoload IN ('no','off') THEN option_value ELSE '!' END" ) || array( SFP_DGA_Proef::REGISTER ) !== $args ) {
            throw new LogicException( 'Onverwachte lezing' );
        }
        if ( ! in_array( $this->autoload, array( 'no', 'off' ), true ) ) {
            return '!';
        }
        return $this->waarden[ $args[0] ] ?? null;
    }

    /**
     * Simuleer een unieke sleutel en vergelijk de eerdere waarde bij het bijwerken.
     *
     * @param array $paar Opdracht en parameters.
     * @throws LogicException Bij onverwachte schrijfactie.
     */
    public function query( $paar ) {
        list( $sql, $args ) = $paar;
        if ( $this->fout ) {
            if ( $this->show_errors ) {
                throw new LogicException( 'SQL zichtbaar tijdens de proef' );
            }
            $trace = ( new RuntimeException( 'Proeffout' ) )->getTrace();
            // PHP behoudt de padnaam van require ook wanneer functieargumenten ontbreken.
            $this->trace_met_argumenten = ! $trace;
            foreach ( $trace as $frame ) {
                if ( 'require' !== $frame['function'] && ! empty( $frame['args'] ) ) {
                    $this->trace_met_argumenten = true;
                }
            }
            $this->fout    = false;
            $this->mislukt = $paar;
            return false;
        }
        if ( $this->conflict ) {
            $this->conflict = false;
            return 0;
        }
        if ( str_contains( $sql, 'INSERT IGNORE' ) ) {
            list( $naam, $nieuw ) = $args;
            if ( isset( $this->waarden[ $naam ] ) ) {
                return 0;
            }
        } elseif ( str_contains( $sql, 'UPDATE' ) ) {
            list( $nieuw, $naam, $oud ) = $args;
            $vorig                      = $this->waarden[ $naam ] ?? null;
            if ( is_string( $vorig ) && str_contains( $sql, 'SHA2(option_value, 256)' ) ) {
                $vorig = hash( 'sha256', $vorig );
            }
            if ( $vorig !== $oud || ! str_contains( $sql, "AND autoload IN ('no','off')" ) ) {
                return 0;
            }
        } else {
            throw new LogicException( 'Onverwachte opdracht' );
        }
        if ( SFP_DGA_Proef::REGISTER !== $naam ) {
            throw new LogicException( 'Andere instellingen' );
        }
        $this->waarden[ $naam ] = $nieuw;
        return 1;
    }

    /**
     * Zoek bestaande objecten, ook zonder afgeronde registratie.
     *
     * @param array $paar Opdracht en parameters.
     */
    public function get_col( $paar ) {
        list( $type, $slug, $titel ) = $paar[1];
        $ids                         = array();
        foreach ( $this->objecten as $id => $obj ) {
            if ( $type === $obj->post_type && ( $slug === $obj->post_name || $titel === $obj->post_title ) ) {
                $ids[] = $id;
            }
        }
        return $ids;
    }
}

// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Isoleer de proef in een lege database in het geheugen.
$GLOBALS['wpdb']    = new SFP_DGA_Testregister();
$GLOBALS['fixture'] = array(
    'site'          => 'https://degespreksacademie.nl',
    'home'          => 'https://degespreksacademie.nl',
    'login'         => 'chatgpt-api',
    'uid'           => 8,
    'cookie'        => 0,
    'admin'         => true,
    'ase_account'   => 'chatgpt-api',
    'roles'         => array( 'administrator' ),
    'weigering'     => '',
    'onbeschikbaar' => false,
    'tls'           => true,
    'bestand'       => true,
    'multisite'     => false,
    'onderdeel'     => '',
    'hooks'         => array(),
    'abilities'     => array(),
    'boom'          => array(),
    'onderbreek'    => false,
);

$_SERVER['HTTP_HOST'] = 'degespreksacademie.nl';

/**
 * Controleer de rechten van de eerdere bevestiger nogmaals.
 *
 * @param int    $id Beheerder.
 * @param string $recht Te controleren recht.
 */
function user_can( $id, $recht ) {
    return 1 === $id && ( $GLOBALS['fixture']['ingetrokken'] ?? '' ) !== $recht;
}

/**
 * Tekstveld in de aanvraag.
 *
 * @param string $in Tekst.
 */
function sanitize_text_field( $in ) {
    return $in;
}

/**
 * Invoer zonder slashes in deze proef.
 *
 * @param string $in Tekst.
 */
function wp_unslash( $in ) {
    return $in;
}

/** Website. */
function site_url() {
    return $GLOBALS['fixture']['site'];
}

/** Homepage. */
function home_url() {
    return $GLOBALS['fixture']['home'];
}

/** Netwerkmodus. */
function is_multisite() {
    return $GLOBALS['fixture']['multisite'];
}

/** Transport. */
function is_ssl() {
    return $GLOBALS['fixture']['tls'];
}

/** Bestandsbeleid. */
function wp_is_file_mod_allowed() {
    return $GLOBALS['fixture']['bestand'];
}

/** Menselijke bevestiging vindt in het beheer plaats. */
function is_admin() {
    return $GLOBALS['fixture']['admin'];
}

/** Aangemeld. */
function is_user_logged_in() {
    return get_current_user_id() > 0;
}

/** Actornummer. */
function get_current_user_id() {
    return $GLOBALS['fixture']['uid'];
}

/** Nagebootste WordPress-sessie. */
function wp_validate_auth_cookie() {
    return $GLOBALS['fixture']['cookie'];
}

/** Gebruiker. */
function wp_get_current_user() {
    return (object) array(
        'ID'         => get_current_user_id(),
        'user_login' => $GLOBALS['fixture']['login'],
        'roles'      => $GLOBALS['fixture']['roles'],
    );
}

/**
 * Weiger een afzonderlijk recht.
 *
 * @param string $recht Te controleren recht.
 */
function current_user_can( $recht ) {
    return $GLOBALS['fixture']['weigering'] !== $recht;
}

/**
 * Onderdeel beschikbaar.
 *
 * @param string $id Onderdeel.
 */
function sfp_page_config_onderdeel_aan( $id ) {
    return $GLOBALS['fixture']['onderdeel'] !== $id;
}

/**
 * Simuleer de registratie van een hook.
 *
 * @param string $hook Actie.
 */
function add_filter( $hook ) {
    $GLOBALS['fixture']['filters'][] = $hook;
}

/**
 * Registreer een actie.
 *
 * @param string $hook Actienaam.
 */
function add_action( $hook ) {
    $GLOBALS['fixture']['hooks'][] = $hook;
}

/**
 * Bewaar de echte callbacks.
 *
 * @param string $naam Code.
 * @param array  $specificatie Registratie.
 */
function wp_register_ability( $naam, $specificatie ) {
    $GLOBALS['fixture']['abilities'][ $naam ] = $specificatie;
}

/**
 * JSON in het proefregister.
 *
 * @param mixed $waarde Inhoud.
 */
function wp_json_encode( $waarde ) {
    return json_encode( $waarde );
}

/** Voorspelbare volgnummers voor deze test. */
function wp_generate_uuid4() {
    static $nr = 0;
    return sprintf( '12345678-0000-4000-8000-%012d', ++$nr );
}

/** De test leest altijd rechtstreeks uit het geheugen. */
function wp_cache_delete() {}

/** Een verzoek ná de activatie kan de uitvoering zien. */
function did_action() {
    return (int) ( $GLOBALS['fixture']['geladen'] ?? false );
}

/**
 * Beschikbaarheid van ASE.
 *
 * @param string $type Berichttype.
 */
function post_type_exists( $type ) {
    return 'asenha_code_snippet' === $type && ! $GLOBALS['fixture']['onbeschikbaar'];
}

/**
 * Bestaande ASE-filter voor de beheerder.
 *
 * @param string $naam Filter.
 * @param mixed  $waarde Standaard.
 */
function apply_filters( $naam, $waarde ) {
    return 'sfp_page_config_snippets_gebruiker' === $naam ? $GLOBALS['fixture']['ase_account'] : $waarde;
}

/** Geen extra invoerfilters. */
function has_filter() {
    return false;
}

/**
 * Alleen deze proef beheert berichten.
 *
 * @param int $id Object.
 */
function get_post( $id ) {
    return $GLOBALS['wpdb']->objecten[ $id ] ?? null;
}

/**
 * Stel een afgebroken schrijfactie na de database-insert voor.
 *
 * @param array $waarden Fictief bericht.
 * @throws RuntimeException Bij de gesimuleerde onderbreking.
 */
function wp_insert_post( $waarden ) {
    global $wpdb;
    $id                    = 100 + count( $wpdb->objecten );
    $wpdb->objecten[ $id ] = (object) ( $waarden + array(
        'ID'                => $id,
        'post_author'       => get_current_user_id(),
        'post_content'      => '',
        'post_excerpt'      => '',
        'post_password'     => '',
        'post_parent'       => 0,
        'post_modified_gmt' => '2027-01-01 11:10:00',
    ) );
    if ( $GLOBALS['fixture']['onderbreek'] ) {
        $GLOBALS['fixture']['onderbreek'] = false;
        throw new RuntimeException( 'Fictieve onderbreking na insert' );
    }
    foreach ( $waarden['meta_input'] ?? array() as $key => $waarde ) {
        update_post_meta( $id, $key, $waarde );
    }
    return $id;
}

/**
 * Alleen de lege snippet mag worden bijgewerkt.
 *
 * @param array $waarden Wijziging.
 * @throws LogicException Bij een ander object.
 */
function wp_update_post( $waarden ) {
    $id  = $waarden['ID'];
    $oud = get_post( $id );
    if ( 'asenha_code_snippet' !== $oud->post_type || SFP_DGA_Proef::SNIPPET !== $oud->post_title || 'no' !== get_post_meta( $id, '_active', true ) ) {
        throw new LogicException( 'Onverwachte wijziging' );
    }
    $GLOBALS['wpdb']->objecten[ $id ] = (object) ( $waarden + (array) $oud );
    return $id;
}

/**
 * Lees metadata van één testbericht.
 *
 * @param int    $id Object.
 * @param string $naam Veld.
 */
function get_post_meta( $id, $naam ) {
    return $GLOBALS['wpdb']->meta[ $id ][ $naam ] ?? '';
}

/**
 * Schrijf uitsluitend lokale testmetadata.
 *
 * @param int    $id Object.
 * @param string $naam Veld.
 * @param mixed  $waarde Inhoud.
 */
function update_post_meta( $id, $naam, $waarde ) {
    $GLOBALS['wpdb']->meta[ $id ][ $naam ] = $waarde;
    return true;
}

/**
 * Lokale WordPress-standaardwaarden.
 *
 * @param array $opties Actuele waarden.
 * @param array $basis Standaardwaarden.
 */
function wp_parse_args( $opties, $basis ) {
    return $opties + $basis;
}

/**
 * De databasestub werkt met ongewijzigde waarden.
 *
 * @param mixed $waarde Parameters.
 */
function wp_slash( $waarde ) {
    return $waarde;
}

/** Vaste logdatum. */
function wp_date() {
    return '2027-01-01 11:10:00';
}

/**
 * Lees het register van actieve snippets.
 *
 * @param string $naam Optie.
 * @param mixed  $standaard Standaardwaarde.
 */
function get_option( $naam, $standaard = false ) {
    if ( sfp_page_config_snippets_extra_optie() === $naam ) {
        return array( 'code_snippets' => array( 'php' => $GLOBALS['fixture']['boom'] ) );
    }
    return $standaard;
}

/**
 * Laat alleen het bestaande snippetlog toe.
 *
 * @param string $naam Optie.
 * @throws LogicException Bij elke andere wijziging.
 */
function update_option( $naam ) {
    if ( 'sfp_page_config_snippets_log' !== $naam ) {
        throw new LogicException( 'Onverwachte instelling' );
    }
    return true;
}

/**
 * Mappad van de proef.
 *
 * @param string $pad Pad.
 */
function trailingslashit( $pad ) {
    return rtrim( $pad, '/' ) . '/';
}

/**
 * Alleen de lege tijdelijke proefmap.
 *
 * @param string $pad Map.
 */
function wp_is_writable( $pad ) {
    return CSM_UPLOAD_DIR === $pad;
}

/** Minimale ASE-stub, zonder de mogelijkheid om code uit te voeren. */
class Code_Snippets_Manager {
    /**
     * Simuleer de extra bestandscontrole door ASE.
     *
     * @param int    $id Object.
     * @param string $pad Proefbestand.
     */
    public static function update_php_snippet_validated_hash_after_file_write( $id, $pad ) {
        update_post_meta( $id, '_csm_php_validated_file_hash', md5_file( $pad ) );
    }

    /** Stel de lijst opnieuw samen zoals ASE na het omschakelen. */
    public function rebuild_snippets_tree() {
        $GLOBALS['fixture']['boom'] = array();
        foreach ( $GLOBALS['wpdb']->objecten as $id => $obj ) {
            if ( 'asenha_code_snippet' === $obj->post_type && 'publish' === $obj->post_status && 'yes' === get_post_meta( $id, '_active', true ) ) {
                $GLOBALS['fixture']['boom'][ $id ] = array();
            }
        }
    }
}

/** ASE-interface met lokaal geheugen. */
function code_snippets_manager() {
    return new Code_Snippets_Manager();
}

define( 'CSM_UPLOAD_DIR', sys_get_temp_dir() . '/sfp-dga-' . bin2hex( random_bytes( 12 ) ) );
if ( ! mkdir( CSM_UPLOAD_DIR, 0700 ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir -- Afzonderlijke lege testmap.
    exit( 1 );
}
register_shutdown_function(
    static function () {
        foreach ( glob( CSM_UPLOAD_DIR . '/*.php' ) as $bestand ) {
            unlink( $bestand ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Uitsluitend door deze proef gemaakte bestanden.
        }
        rmdir( CSM_UPLOAD_DIR ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Eigen tijdelijke testmap.
    }
);
require_once dirname( __DIR__ ) . '/includes/dga-proef.php';

$teller = 0;
$test   = static function ( $goed, $naam ) use ( &$teller ) {
    ++$teller;
    if ( ! $goed ) {
        echo "Mislukt: $naam\n";
        exit( 1 );
    }
};
// De volledige documentproef begint apart zonder cachevlag.
if ( ! isset( $argv[1] ) ) {
    $test( ! function_exists( 'sfp_page_config_snippets_ase' ), 'gewone pagina laadt geen snippetbeheer' );
    $_SERVER['REQUEST_URI'] = '/sfp-dga-pdf-b1/';
    SFP_DGA_Proef::start();
    unset( $_SERVER['REQUEST_URI'] );
    $test( function_exists( 'sfp_page_config_snippets_ase' ) && in_array( 'wp_loaded', $GLOBALS['fixture']['hooks'], true ), 'gastpad laadt de ASE-controle zonder beheer of REST' );
} else {
    require_once dirname( __DIR__ ) . '/includes/snippets.php';
}
$omgeving         = &$GLOBALS['fixture'];
$db               = $GLOBALS['wpdb'];
$origineel        = $omgeving;
$omgeving['site'] = 'https://voorbeeld.invalid';
SFP_DGA_Proef::registreer();
$test( ! $omgeving['abilities'], 'geen registratie op ander domein' );
$omgeving = $origineel;
SFP_DGA_Proef::registreer();
$test( 6 === count( $omgeving['abilities'] ), 'drie beheerfuncties en drie aparte pdf-functies' );
$test( in_array( 'wp_abilities_api_init', $omgeving['hooks'], true ), 'registratie via de standaardhook' );
foreach ( $omgeving['abilities'] as $sleutel => $ability ) {
    $test( 'sfp-content' === $ability['category'] && 'tool' === $ability['meta']['mcp']['type'] && true === $ability['meta']['mcp']['public'], 'MCP-registratie' );
    $test( str_ends_with( $sleutel, '-status' ) === $ability['meta']['annotations']['readonly'], 'alleen status is lezen' );
    $test( ! $ability['meta']['show_in_rest'] && ! $ability['input_schema']['additionalProperties'], 'gesloten schema' );
    $test( call_user_func( $ability['permission_callback'] ), 'serviceaccount toegelaten' );
}
$basis                = array(
    'reference'         => SFP_DGA_Proef::REF,
    'expected_site_url' => SFP_DGA_Proef::SITE,
);
$roep                 = static function ( $taak, $invoer ) use ( &$omgeving ) {
    $callback = $omgeving['abilities'][ 'sfp-dga/proef-' . $taak ]['execute_callback'];
    return $callback( $invoer );
};
$lees                 = static function () use ( $roep, $basis ) {
    return $roep( 'status', $basis );
};
$_SERVER['HTTP_HOST'] = 'voorbeeld.invalid';
$test( is_wp_error( $lees() ), 'geen toegang via alias' );
$_SERVER['HTTP_HOST'] = 'degespreksacademie.nl';
$begin                = $lees();
$test( is_array( $begin ) && 0 === $begin['page_id'] && 0 === $begin['snippet_id'] && ! $begin['busy'], 'beginsituatie' );
$test( ! $db->waarden && ! $db->objecten, 'status leest uitsluitend' );
foreach ( array(
    'site'          => 'https://voorbeeld.invalid',
    'home'          => 'https://voorbeeld.invalid',
    'multisite'     => true,
    'tls'           => false,
    'uid'           => 0,
    'login'         => 'medewerker',
    'ase_account'   => 'oud-account',
    'roles'         => array( 'editor' ),
    'bestand'       => false,
    'onderdeel'     => 'snippets',
    'onbeschikbaar' => true,
) as $sleutel => $verkeerd ) {
    $oud                  = $omgeving[ $sleutel ];
    $omgeving[ $sleutel ] = $verkeerd;
    $test( ! SFP_DGA_Proef::mag() && is_wp_error( $lees() ), "weiger $sleutel" );
    $omgeving[ $sleutel ] = $oud;
}
foreach ( array( 'manage_options', 'edit_pages', 'unfiltered_html' ) as $recht ) {
    $omgeving['weigering'] = $recht;
    $test( ! SFP_DGA_Proef::mag(), "ontbrekend recht $recht" );
}
$omgeving['weigering'] = '';
$maak                  = static function ( $actie, $stand ) use ( $basis ) {
    return $basis + array(
        'action'           => $actie,
        'object_id'        => $stand['snippet_id'],
        'expected_version' => $stand['version'],
        'expected_hash'    => $stand['version_hash'],
        'snippet_sha256'   => $stand['snippet_sha256'],
    );
};
$concept               = $maak( 'concept', $begin );
foreach ( array(
    'reference'         => 'andere-proef',
    'expected_site_url' => 'https://voorbeeld.invalid',
    'action'            => 'verwijder',
    'object_id'         => 5,
    'expected_hash'     => str_repeat( '0', 64 ),
    'snippet_sha256'    => str_repeat( '1', 64 ),
    'expected_version'  => '0.0.0',
    'code'              => 'ongewenste invoer',
    'content'           => 'ongewenste inhoud',
) as $veld => $waarde ) {
    $test( is_wp_error( $roep( 'voorstel', array( $veld => $waarde ) + $concept ) ), "verkeerd veld $veld" );
}
$test( is_wp_error( $roep( 'voorstel', $basis ) ) && ! $db->waarden, 'ontbrekende velden' );
$bevestig = new ReflectionMethod( SFP_DGA_Proef::class, 'bevestig' );
if ( PHP_VERSION_ID < 80100 ) {
    $bevestig->setAccessible( true );
}
$mens     = static function ( $id, $cookie = 1 ) use ( $bevestig, &$omgeving ) {
    $oud                = $omgeving;
    $omgeving['uid']    = 1;
    $omgeving['login']  = 'beheerder';
    $omgeving['cookie'] = $cookie;
    try {
        return $bevestig->invoke( null, $id );
    } finally {
        $omgeving = $oud;
    }
};
$stel     = static function ( $invoer ) use ( $roep, $test ) {
    $plan = $roep( 'voorstel', $invoer );
    $test( ! empty( $plan['proposal_id'] ) && ! $plan['approved'], 'nieuw voorstel ' . $invoer['action'] );
    $test( $invoer['action'] === $plan['action'] && $invoer['object_id'] === $plan['object_id'], 'voorstel toont handeling en object' );
    $test( $plan === $roep( 'voorstel', $invoer ), 'herhaling geeft hetzelfde voorstel' );
    return $invoer + array( 'proposal_id' => $plan['proposal_id'] );
};
$verval   = static function () use ( $db ) {
    $rij                                    = json_decode( $db->waarden[ SFP_DGA_Proef::REGISTER ], true );
    $rij['pending']['expires']              = time() - 1;
    $db->waarden[ SFP_DGA_Proef::REGISTER ] = wp_json_encode( $rij );
};
$bestaand = wp_insert_post(
    array(
        'post_type'   => 'page',
        'post_status' => 'draft',
        'post_name'   => SFP_DGA_Proef::REF,
        'post_title'  => 'Ander concept',
    )
);
$test( is_wp_error( $lees() ) && is_wp_error( $roep( 'voorstel', $concept ) ) && ! $db->waarden, 'bestaand concept met dezelfde slug' );
unset( $db->objecten[ $bestaand ] );
$db->conflict = true;
$test( is_wp_error( $roep( 'voorstel', $concept ) ) && ! $db->waarden, 'gelijktijdige registeraanmaak' );
$verzoek            = $stel( $concept );
$voorstel_id        = $verzoek['proposal_id'];
$omgeving['cookie'] = 8;
$test( ! $bevestig->invoke( null, $voorstel_id ), 'geen zelfbevestiging' );
$omgeving['cookie'] = 0;
$omgeving['admin']  = false;
$test( ! $mens( $voorstel_id ), 'geen akkoord buiten beheer' );
$omgeving['admin']     = true;
$omgeving['weigering'] = 'install_plugins';
$test( ! $mens( $voorstel_id ), 'geen akkoord zonder installatierecht' );
$omgeving['weigering'] = '';
$test( ! $mens( $voorstel_id, 0 ) && ! $mens( $voorstel_id, 8 ), 'ongeldige browsersessie' );
$test( ! $mens( wp_generate_uuid4() ), 'verkeerd voorstelnummer' );
$test( is_wp_error( $roep( 'uitvoeren', $verzoek ) ) && is_wp_error( $roep( 'uitvoeren', $verzoek ) ) && ! $db->objecten, 'tweemaal geweigerd zonder akkoord' );
$verval();
$test( ! $mens( $voorstel_id ), 'verlopen voorstel niet bevestigen' );
$verzoek = $stel( $concept );
$test( $mens( $verzoek['proposal_id'] ), 'beheerder mag bevestigen' );
$verval();
$test( is_wp_error( $roep( 'uitvoeren', $verzoek ) ) && ! $db->objecten, 'verlopen akkoord niet uitvoeren' );
$verzoek     = $stel( $concept );
$voorstel_id = $verzoek['proposal_id'];
$test( $mens( $voorstel_id ) && $lees()['approved'], 'bevestiging zichtbaar' );
$test( ! $mens( $voorstel_id ) && ! $mens( $voorstel_id ), 'bevestiging eenmalig' );
$omgeving['ingetrokken'] = 'install_plugins';
$test( is_wp_error( $roep( 'uitvoeren', $verzoek ) ) && ! $db->objecten, 'ingetrokken recht van de bevestiger' );
unset( $omgeving['ingetrokken'] );
$originele_rij = $db->waarden;
foreach ( array(
    'approved' => '1',
    'expires'  => time() + 1000,
    'target'   => array( 'action' => 'stop' ),
) as $eigenschap => $waarde ) {
    $rij                                    = json_decode( $originele_rij[ SFP_DGA_Proef::REGISTER ], true );
    $rij['pending'][ $eigenschap ]          = $waarde;
    $db->waarden[ SFP_DGA_Proef::REGISTER ] = wp_json_encode( $rij );
    $test( is_wp_error( $lees() ) && is_wp_error( $roep( 'uitvoeren', $verzoek ) ) && ! $db->objecten, 'gewijzigd voorstel geweigerd' );
    $db->waarden = $originele_rij;
}
$test( is_wp_error( $roep( 'uitvoeren', array( 'proposal_id' => wp_generate_uuid4() ) + $verzoek ) ), 'afwijkend voorstelnummer' );
$db->conflict = true;
$test( is_wp_error( $roep( 'uitvoeren', $verzoek ) ) && ! $db->objecten, 'verloren claim wijzigt niets' );

// Bewaar de uitgangssituatie uitsluitend in het geheugen voor een tweede proef.
$voor                   = $db->waarden;
$omgeving['onderbreek'] = true;
$test( is_wp_error( $roep( 'uitvoeren', $verzoek ) ), 'onderbreking tijdens conceptaanmaak' );
$breuk = $lees();
$test( $breuk['busy'] && 100 === $breuk['page_id'] && 'draft' === $breuk['page_status'], 'concept terugvindbaar na uitval' );
$test( ! $breuk['approved'] && '' === $breuk['proposal_id'] && is_wp_error( $roep( 'voorstel', $concept ) ), 'onderbroken actie blokkeert nieuw voorstel' );
$ongewijzigd = $db->waarden;
$test( is_wp_error( $roep( 'uitvoeren', array( 'proposal_id' => wp_generate_uuid4() ) + $verzoek ) ), 'onderbroken actie vereist de juiste claim' );
$test( $breuk === $roep( 'uitvoeren', $verzoek ) && $ongewijzigd === $db->waarden, 'na onderbreking alleen dezelfde status en hetzelfde nummer' );
$test( 1 === count( $db->objecten ) && 100 === $lees()['page_id'], 'nooit een tweede concept' );
$db->waarden  = $voor;
$db->objecten = array();
$pagina       = $roep( 'uitvoeren', $verzoek );
$test( 100 === $pagina['page_id'] && 'draft' === $pagina['page_status'] && '' === get_post( 100 )->post_content, 'leeg concept' );
$test( $pagina === $roep( 'uitvoeren', $verzoek ) && 1 === count( $db->objecten ), 'antwoord kwijt, zelfde concept' );
$test( is_wp_error( $roep( 'voorstel', $concept ) ), 'geen tweede concept met nieuw voorstel' );
$db->objecten[101] = clone get_post( 100 );
$test( is_wp_error( $lees() ), 'dubbele referentie' );
unset( $db->objecten[101] );
$db->objecten[100]->post_content = 'gewijzigd';
$test( is_wp_error( $lees() ), 'gewijzigd concept' );
$db->objecten[100]->post_content = '';
foreach ( array(
    'bewaar'   => 'inactive',
    'activeer' => 'active',
    'stop'     => 'inactive',
) as $actie => $verwacht ) {
    $verzoek = $stel( $maak( $actie, $lees() ) );
    $test( $mens( $verzoek['proposal_id'] ), "akkoord $actie" );
    $test( is_wp_error( $roep( 'uitvoeren', array( 'object_id' => 333 ) + $verzoek ) ), 'verkeerd object' );
    if ( 'bewaar' === $actie ) {
        $gewijzigd                            = $db->objecten[100]->post_modified_gmt;
        $db->objecten[100]->post_modified_gmt = '2027-01-01 11:15:00';
        $test( is_wp_error( $roep( 'uitvoeren', $verzoek ) ) && ! isset( $db->objecten[101] ), 'gewijzigd tijdstip na akkoord' );
        $db->objecten[100]->post_modified_gmt = $gewijzigd;
    }
    if ( 'activeer' === $actie ) {
        $db->meta[101]['options']['priority'] = 11;
        $test( is_wp_error( $roep( 'uitvoeren', $verzoek ) ) && 'no' === $db->meta[101]['_active'], 'wijziging ASE-instellingen na akkoord' );
        $db->meta[101]['options']['priority'] = 10;
    }
    $resultaat = $roep( 'uitvoeren', $verzoek );
    $test( is_array( $resultaat ) && 101 === $resultaat['snippet_id'] && $verwacht === $resultaat['snippet_status'], "uitvoering $actie" );
    $test( is_wp_error( $roep( 'uitvoeren', $verzoek ) ) && is_wp_error( $roep( 'uitvoeren', $verzoek ) ), "voorstel verbruikt na $actie" );
    $test( 2 === count( $db->objecten ) && ! $resultaat['busy'], "geen extra objecten na $actie" );
    $omgeving['geladen'] = 'active' === $verwacht;
    $test( $lees()['loaded'] === $omgeving['geladen'], 'activiteitscontrole nieuw verzoek' );
}
$pad = sfp_page_config_snippets_bestand( 101 );
$test( file_get_contents( $pad ) === SFP_DGA_Proef::bron(), 'lokale vaste snippet ongewijzigd' );
file_put_contents( $pad, 'afwijking' );
$test( is_wp_error( $lees() ), 'afwijkend bestand' );
file_put_contents( $pad, SFP_DGA_Proef::bron() );
$test( 'inactive' === $lees()['snippet_status'] && 'no' === $db->meta[101]['_active'], 'uitgeschakeld na herstel' );
require __DIR__ . '/hulp/dga-pdf.php';
define( 'CSM_SAFE_MODE', true );
$test( ! SFP_DGA_Proef::mag() && is_wp_error( $lees() ), 'veilige modus sluit de proef' );
echo "DGA-proef: $teller controles geslaagd.\n";
