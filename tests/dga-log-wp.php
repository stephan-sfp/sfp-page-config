<?php
/**
 * Lokale foutproef met de echte wpdb-klasse, zonder databaseverbinding.
 * CLI: php tests/dga-log-wp.php <besloten-proefmap> <lokale-wordpress-bron>
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) || class_exists( 'wpdb', false ) || 3 !== $argc ) {
    exit( 1 );
}
$bron = realpath( $argv[2] );
if ( ! $bron || ! is_file( $bron . '/wp-includes/class-wpdb.php' ) ) {
    exit( 1 );
}
require_once $bron . '/wp-includes/class-wpdb.php';

/** Gebruik alleen de tekst- en logfuncties van wpdb. Geen verbinding met een echte site. */
class SFP_DGA_Testlog extends wpdb {
    /** Open geen verbinding. */
    public function __construct() {}

    /** Vaste naam voor de foutmelding. */
    public function get_caller() {
        return 'DGA-test';
    }

    /**
     * Alle drie de argumenten bestaan uitsluitend uit een veilige ASCII-verzameling.
     *
     * @param string $data Testwaarde zonder SQL-tekens.
     * @throws LogicException Bij een onvoorziene parameter.
     */
    public function _real_escape( $data ) { // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore -- Naam van de WordPress-methode.
        if ( ! preg_match( '/^[a-z0-9._]+$/D', $data ) ) {
            throw new LogicException( 'Onverwachte parameter' );
        }
        return $data;
    }

    /**
     * Oefen een echte logmelding met de door de plugin aangeboden schrijfopdracht.
     * Alleen de testmap en een tijdelijk logbestand worden aangemaakt.
     *
     * @param string   $sql  Opdracht uit het testregister.
     * @param array    $args Waarden uit de mislukte opdracht.
     * @param callable $test Controle zonder weergave van de inhoud.
     */
    public static function meet( $sql, $args, $test ) {
        global $EZSQL_ERROR;
        $test(
            3 === count( $args ) && preg_match( '/^dga1\.[a-f0-9]+$/D', $args[0] )
            && SFP_DGA_Proef::REGISTER === $args[1] && preg_match( '/^[a-f0-9]{64}$/D', $args[2] ),
            'uitsluitend beschermde SQL-parameters'
        );
        $meting             = new SFP_DGA_Testlog();
        $meting->last_query = $meting->prepare( $sql, ...$args ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- De test hergebruikt de letterlijke opdracht uit de plugin.
        $meting->log_query( $meting->last_query, 0, 'DGA-test', microtime( true ), array() );
        $pad = CSM_UPLOAD_DIR . '/foutproef.log';
        $oud = ini_set( 'error_log', $pad ); // phpcs:ignore WordPress.PHP.IniSet.Risky -- Alleen in dit CLI-proces, direct herstellen.
        $test( false !== $oud && ini_get( 'error_log' ) === $pad && ! file_exists( $pad ), 'afgeschermd tijdelijk testlog' );
        try {
            $meting->print_error( 'DGA-testfout' );
            $log = file_get_contents( $pad );
        } finally {
            ini_set( 'error_log', $oud ); // phpcs:ignore WordPress.PHP.IniSet.Risky -- Herstel de CLI-instelling.
            if ( is_file( $pad ) ) {
                unlink( $pad ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Alleen de fout van deze lokale test.
            }
        }
        $test( str_contains( $log, 'DGA-testfout' ) && str_contains( $log, $meting->last_query ), 'fout en volledige opdracht werkelijk gelogd' );
        $test( $meting->queries[0][0] === $meting->last_query && end( $EZSQL_ERROR )['query'] === $meting->last_query, 'interne foutlijst en queryhistorie gevuld' );
        ++$GLOBALS['sfp_dga_aantal_fouten'];
        return array( $log, $meting->last_query, wp_json_encode( $meting->queries ), wp_json_encode( $EZSQL_ERROR ) );
    }
}

$GLOBALS['sfp_dga_aantal_fouten'] = 0;
require __DIR__ . '/dga-proef.php';
$test( 14 === $GLOBALS['sfp_dga_aantal_fouten'], 'zeven databasefouten voor elk van beide offertes' );
echo "14 databasefouten gecontroleerd met wpdb.\n";
