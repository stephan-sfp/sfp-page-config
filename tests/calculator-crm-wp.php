<?php
/**
 * Test (in een lokale WordPress, via wp eval-file): het doorsturen naar A49.
 *
 * Draait niet in bouw/controle.sh (eindigt op -wp.php).
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

$fouten = 0;
$ok     = function ( $waar, $tekst ) use ( &$fouten ) {
    if ( ! $waar ) {
        ++$fouten;
        echo "FOUT: {$tekst}\n";
    }
};

global $wpdb;
delete_option( 'sfp_calculator_db' );
$ok( sfp_calculator_tabel_klaar(), 'tabel klaar' );
$tabel = sfp_calculator_tabel();
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema rechtstreeks na de migratie opvragen.
$kolom = $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $tabel, 'crm_status' ) );
$ok( 'crm_status' === $kolom, 'kolom crm_status bestaat' );

$oud = get_option( 'sfp_calculator', array() );

// Instellingen: adres zetten, leeg bewaart, http weigert, - wist.
sfp_calculator_instellingen_bewaar(
    array(
        'code'    => 'DPS',
        'webhook' => 'https://example.test/hook',
    )
);
$ok( 'https://example.test/hook' === sfp_calculator_instellingen()['webhook'], 'adres bewaard' );
sfp_calculator_instellingen_bewaar( array( 'webhook' => '' ) );
$ok( 'https://example.test/hook' === sfp_calculator_instellingen()['webhook'], 'leeg bewaart' );
sfp_calculator_instellingen_bewaar( array( 'webhook' => 'http://onveilig.test/' ) );
$ok( 'https://example.test/hook' === sfp_calculator_instellingen()['webhook'], 'http geweigerd' );
$stand = sfp_calculator_stand();
$ok( '' === $stand['instellingen']['webhook'] && true === $stand['webhook_ok'], 'stand verbergt adres' );
$ok( in_array( 'budget_phase', $stand['crm_sleutels'], true ), 'stand noemt sleutels' );

// Een rij die moet worden verstuurd.
$maak = function ( $extra ) use ( $wpdb, $tabel ) {
    $kenmerk = 'DPS-T-' . wp_rand( 100000, 999999 );
    $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Voegt een proefaanvraag zonder verzending toe.
        $tabel,
        array_merge(
            array(
                'kenmerk'     => $kenmerk,
                'sleutel'     => md5( $kenmerk ),
                'taal'        => 'nl',
                'route'       => 'A',
                'keuzes'      => wp_json_encode(
                    array(
                        'fase' => 'intern',
                        'vorm' => '2',
                    )
                ),
                'berekening'  => wp_json_encode( array() ),
                'situatie'    => wp_json_encode( array( 'doel' => 'Korter presenteren' ) ),
                'email'       => 'test@example.test',
                'voornaam'    => 'Test',
                'organisatie' => 'Testbedrijf',
                'afdeling'    => 'Marketing',
                'gestart_op'  => gmdate( 'Y-m-d H:i:s' ),
                'afgerond_op' => gmdate( 'Y-m-d H:i:s' ),
                'crm_status'  => 'wacht',
            ),
            $extra
        )
    );
    return (int) $wpdb->insert_id;
};

$gezien      = array();
$test_status = 200;
add_filter(
    'pre_http_request',
    function ( $pre, $args, $url ) use ( &$gezien, &$test_status ) {
        if ( false === strpos( (string) $url, 'example.test' ) ) {
            return $pre;
        }
        $gezien[] = array(
            'url'  => $url,
            'body' => json_decode( $args['body'], true ),
        );
        return array(
            'headers'  => array(),
            'body'     => '',
            'response' => array(
                'code'    => $test_status,
                'message' => '',
            ),
            'cookies'  => array(),
        );
    },
    10,
    3
);

$test_id = $maak( array() );
sfp_calculator_crm_verwerk( $test_id );
$rij = sfp_calculator_rij_op( 'id', $test_id );
$ok( 'verstuurd' === $rij['crm_status'], 'verstuurd (' . $rij['crm_status'] . ')' );
$b = end( $gezien )['body'];
$ok( 'https://example.test/hook' === end( $gezien )['url'], 'naar het adres' );
$ok( 'test@example.test' === $b['email'], 'email' );
$ok( $rij['kenmerk'] === $b['budget_reference'], 'kenmerk' );
$ok( 'approval' === $b['budget_phase'], 'fase approval' );
$ok( 'Marketing' === $b['department'], 'afdeling' );
$ok( 'DPS' === $b['brand'] && 'nl' === $b['language'], 'merk en taal' );
$ok( '' !== $b['budget_url'] && '' !== $b['note'], 'link en notitie' );
$ok( array_keys( sfp_calculator_crm_payload_leeg() ) === array_keys( $b ), 'precies de afgesproken sleutels' );

// Sinds 3.84.0: herkomst en campagne. Rij zonder utm: alles leeg.
$ok( '' === $b['utm_source'] && '' === $b['utm_medium'] && '' === $b['utm_campaign'] && '' === $b['lead_source_url'], 'zonder herkomst en campagne: leeg' );

$id5 = $maak(
    array(
        'lead_source_url' => home_url( '/incompany/presentatietraining/' ),
        'utm'             => wp_json_encode(
            array(
                'source'   => 'google',
                'medium'   => 'cpc',
                'campaign' => 'incompany-q4',
                'gclid'    => 'abc',
                'herkomst' => home_url( '/incompany/presentatietraining/' ),
            )
        ),
    )
);
sfp_calculator_crm_verwerk( $id5 );
$b5 = end( $gezien )['body'];
$ok( 'google' === $b5['utm_source'] && 'cpc' === $b5['utm_medium'] && 'incompany-q4' === $b5['utm_campaign'], 'campagnewaarden mee' );
$ok( home_url( '/incompany/presentatietraining/' ) === $b5['lead_source_url'], 'herkomst mee' );
$ok( ! isset( $b5['gclid'] ) && ! isset( $b5['pagina_url'] ), 'geen gclid of pagina_url in het bericht' );
$ok( '' !== $b5['budget_url'] && 'approval' === $b5['budget_phase'], 'budget_url en fase blijven' );

// Directe landing: herkomst leeg, ook al is lead_source_url de calculatorpagina.
$id6 = $maak(
    array(
        'lead_source_url' => home_url( '/incompany/calculator/' ),
        'utm'             => wp_json_encode(
            array(
                'source'   => '',
                'medium'   => '',
                'campaign' => '',
                'gclid'    => '',
                'herkomst' => '',
            )
        ),
    )
);
sfp_calculator_crm_verwerk( $id6 );
$ok( '' === end( $gezien )['body']['lead_source_url'], 'directe landing: geen herkomst verzonnen' );

// Rij van voor 3.84.0 (geen herkomst-sleutel): de calculatorpagina telt niet als herkomst, een andere pagina wel.
$calc_id = wp_insert_post(
    array(
        'post_type'   => 'page',
        'post_status' => 'publish',
        'post_title'  => 'Calculator test',
        'post_name'   => 'calculator-test-' . wp_rand( 1000, 9999 ),
    )
);
sfp_calculator_instellingen_bewaar( array( 'calculatorpagina' => $calc_id ) );
$ok(
    '' === sfp_calculator_crm_herkomst(
        array(
            'utm'             => '{"source":""}',
            'lead_source_url' => get_permalink( $calc_id ),
        )
    ),
    'oude rij, calculatorpagina: leeg'
);
$ok(
    '' === sfp_calculator_crm_herkomst(
        array(
            'utm'             => '{}',
            'lead_source_url' => admin_url(),
        )
    ),
    'oude rij, wp-admin: leeg'
);
$ok(
    home_url( '/blog/x/' ) === sfp_calculator_crm_herkomst(
        array(
            'utm'             => '{}',
            'lead_source_url' => home_url( '/blog/x/' ),
        )
    ),
    'oude rij, andere pagina: mee'
);
wp_delete_post( $calc_id, true );

// Schoonmaak van de herkomst.
$ok( home_url( '/blog/a/' ) === sfp_calculator_herkomst_schoon( home_url( '/blog/a/?email=x@y.z&utm_source=q#top' ) ), 'herkomst zonder query en anker' );
$ok( '' === sfp_calculator_herkomst_schoon( 'https://elders.example/blog/' ), 'andere site: leeg' );
$ok( '' === sfp_calculator_herkomst_schoon( 'javascript:alert(1)' ) && '' === sfp_calculator_herkomst_schoon( array() ) && '' === sfp_calculator_herkomst_schoon( '' ), 'ongeldig: leeg' );

// Tweede aanroep stuurt niet opnieuw.
$n = count( $gezien );
sfp_calculator_crm_verwerk( $test_id );
$ok( count( $gezien ) === $n, 'niet dubbel' );

// Mislukt: opnieuw proberen.
$test_status = 500;
$id2         = $maak( array() );
sfp_calculator_crm_verwerk( $id2 );
$rij2 = sfp_calculator_rij_op( 'id', $id2 );
$ok( 'wacht' === $rij2['crm_status'] && 1 === (int) $rij2['crm_pogingen'] && ! empty( $rij2['crm_volgende'] ), 'herhaalt later' );
$test_status = 200;

// Proefbegroting: nooit versturen.
$n   = count( $gezien );
$id3 = $maak( array( 'proef' => 1 ) );
sfp_calculator_crm_verwerk( $id3 );
$ok( 'overslaan' === sfp_calculator_rij_op( 'id', $id3 )['crm_status'] && count( $gezien ) === $n, 'proef overgeslagen' );

// Zonder adres: status geen.
sfp_calculator_instellingen_bewaar( array( 'webhook' => '-' ) );
$id4 = $maak( array() );
sfp_calculator_crm_verwerk( $id4 );
$ok( 'geen' === sfp_calculator_rij_op( 'id', $id4 )['crm_status'], 'zonder adres: geen' );

// Fasecodes.
$ok( 'explore' === sfp_calculator_crm_fase( 'verkennen' ) && 'schedule' === sfp_calculator_crm_fase( 'plannen' ) && 'procurement' === sfp_calculator_crm_fase( 'procedure' ) && '' === sfp_calculator_crm_fase( 'x' ), 'fasecodes' );

// Opruimen.
foreach ( array( $test_id, $id2, $id3, $id4, $id5, $id6 ) as $weg ) {
    $wpdb->delete( $tabel, array( 'id' => $weg ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Ruimt de eigen proefrijen op.
}
update_option( 'sfp_calculator', $oud, false );

echo $fouten ? "{$fouten} fout(en)\n" : "OK calculator-crm: alle controles\n";
