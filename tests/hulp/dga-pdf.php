<?php
/**
 * Aanvulling op de CLI-test van de DGA-proef.
 * Geef voor de volledige test de lokale, besloten proefmap mee na tests/dga-proef.php.
 * De twee goedgekeurde fictieve documenten horen nooit in de repository.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI || ! isset( $test, $mens, $maak, $db, $omgeving ) ) {
    exit( 1 );
}

$pdf = static function ( $taak, $invoer ) use ( &$omgeving ) {
    return call_user_func( $omgeving['abilities'][ 'sfp-dga/pdf-' . $taak ]['execute_callback'], $invoer );
};
$test( in_array( 'pre_option_' . SFP_DGA_Proef::REGISTER, $omgeving['filters'], true ), 'geen toegang via gewone get_option' );
$test( ! isset( $pdf( 'status', $basis )['site_url'] ), 'status zonder adres' );
$test( is_wp_error( $pdf( 'voorstel', array( 'code_sha256' => '' ) + $maak( 'pdf-a1-stop', $lees() ) ) ), 'geen ander concept' );
$test( is_wp_error( $pdf( 'voorstel', array( 'code_sha256' => '' ) + $maak( 'activeer', $lees() ) ) ), 'pdf-functie kan ASE niet activeren' );
$test( is_wp_error( $roep( 'voorstel', $maak( 'pdf-a1-start', $lees() ) ) ), 'oude functie kan geen pdf-recht verlenen' );

$optie = SFP_DGA_Proef::REGISTER;
$rij   = json_decode( $db->waarden[ $optie ], true );
foreach ( array(
    100 => 31327,
    101 => 31328,
) as $oud => $nieuw ) {
    $db->objecten[ $nieuw ]     = $db->objecten[ $oud ];
    $db->objecten[ $nieuw ]->ID = $nieuw;
    $db->meta[ $nieuw ]         = $db->meta[ $oud ] ?? array();
    unset( $db->objecten[ $oud ], $db->meta[ $oud ] );
}
file_put_contents( sfp_page_config_snippets_bestand( 31328 ), SFP_DGA_Proef::bron() );
$rij['page']           = 31327;
$rij['snippet']        = 31328;
$db->waarden[ $optie ] = wp_json_encode( $rij );
$begin_pdf             = $db->waarden[ $optie ];
$db->autoload          = 'yes';
$test( is_wp_error( $pdf( 'status', $basis ) ), 'automatisch geladen register geweigerd' );
$db->autoload = 'no';
$stand_pdf    = $pdf( 'status', $basis );
$test( 'absent' === $stand_pdf['pdf']['A1']['state'] && 'absent' === $stand_pdf['pdf']['B1']['state'], 'beide proefrechten ontbreken' );
$aanvraag     = static function ( $pdf_id, $code = '' ) use ( $maak, $pdf, $basis ) {
    return array(
        'object_id'   => 31327,
        'code_sha256' => '' === $code ? '' : hash( 'sha256', $code ),
    ) + $maak( 'pdf-' . strtolower( $pdf_id ) . ( '' === $code ? '-stop' : '-start' ), $pdf( 'status', $basis ) );
};
$antwoord_pdf = new ReflectionMethod( SFP_DGA_Proef::class, 'pdf_antwoord' );
if ( PHP_VERSION_ID < 80100 ) {
    $antwoord_pdf->setAccessible( true );
}
$gast  = static function ( $pdf_id, $methode, $code = '', $sessie = '', $extra = array() ) use ( $antwoord_pdf, &$omgeving ) {
    $voor              = $omgeving;
    $omgeving['uid']   = 0;
    $omgeving['admin'] = false;
    $server            = $extra + array(
        'REQUEST_METHOD' => $methode,
        'REQUEST_URI'    => '/sfp-dga-pdf-' . strtolower( $pdf_id ) . '/',
        'CONTENT_TYPE'   => 'text/plain',
        'HTTP_ORIGIN'    => SFP_DGA_Proef::SITE,
    );
    if ( array_key_exists( 'HTTP_ORIGIN', $extra ) && null === $extra['HTTP_ORIGIN'] ) {
        unset( $server['HTTP_ORIGIN'] );
    }
    $cookies = '' === $sessie ? array() : array( '__Host-sfp-dga-' . strtolower( $pdf_id ) => $sessie );
    try {
        return $antwoord_pdf->invoke( null, $server, $cookies, $code );
    } catch ( RuntimeException $geweigerd ) {
        return array( 404, array(), '', null );
    } finally {
        $omgeving = $voor;
    }
};
$codes = array(
    'A1' => bin2hex( random_bytes( 32 ) ),
    'B1' => bin2hex( random_bytes( 32 ) ),
);
foreach ( array( 'A1', 'B1' ) as $pdf_id ) {
    $test( 404 === $gast( $pdf_id, 'GET', '', $codes[ $pdf_id ] )[0] && 404 === $gast( $pdf_id, 'POST', $codes[ $pdf_id ] )[0], 'geen toegang vóór goedkeuring' );
    $test( is_wp_error( $pdf( 'voorstel', $aanvraag( $pdf_id ) ) ), 'geen intrekking zonder recht' );
    $invoer = $aanvraag( $pdf_id, $codes[ $pdf_id ] );
    foreach ( array(
        'action'           => 'pdf-c1-start',
        'object_id'        => 31328,
        'code_sha256'      => '',
        'expected_version' => '0.1.0',
        'pdf_base64'       => 'verboden',
    ) as $veld => $waarde ) {
        $test( is_wp_error( $pdf( 'voorstel', array( $veld => $waarde ) + $invoer ) ), 'verkeerd veld in pdf-voorstel' );
    }
    $omgeving['geladen'] = true;
    $test( is_wp_error( $pdf( 'voorstel', $invoer ) ), 'geen uitgifte bij actief controlesignaal' );
    $omgeving['geladen'] = false;
    $voorstel            = $pdf( 'voorstel', $invoer );
    $test( ! $voorstel['approved'] && ! str_contains( wp_json_encode( $voorstel ), $invoer['code_sha256'] ), 'geen akkoord of code-afdruk bij voorstel' );
    $uitvoer = array(
        'proposal_id' => $voorstel['proposal_id'],
        'pdf_base64'  => '',
    ) + $invoer;
    $test( is_wp_error( $pdf( 'uitvoeren', $uitvoer ) ), 'geen uitvoering voor persoonlijke bevestiging' );
    $test( $mens( $voorstel['proposal_id'] ) && ! $mens( $voorstel['proposal_id'] ), 'aparte bevestiging eenmaal' );
    $bevestigd                      = $db->waarden[ $optie ];
    $verlopen                       = json_decode( $bevestigd, true );
    $verlopen['pending']['expires'] = time();
    $db->waarden[ $optie ]          = wp_json_encode( $verlopen );
    $test( is_wp_error( $pdf( 'uitvoeren', $uitvoer ) ), 'verlopen toestemming' );
    $db->waarden[ $optie ] = $bevestigd;
    foreach ( array( '', 'geen pdf', str_repeat( 'A', 1960 ), str_repeat( 'A', 1964 ), str_repeat( 'A', 1965 ) ) as $ongeldig ) {
        $test( is_wp_error( $pdf( 'uitvoeren', array( 'pdf_base64' => $ongeldig ) + $uitvoer ) ) && $bevestigd === $db->waarden[ $optie ], 'afwijkend of ontbrekend document geweigerd' );
    }
    $db->waarden[ $optie ] = $begin_pdf;
}
if ( ! isset( $argv[1] ) ) {
    return;
}

$proefmap = realpath( $argv[1] );
$test( $proefmap && ! str_starts_with( $proefmap . '/', dirname( __DIR__, 2 ) . '/' ), 'besloten map buiten de repository' );
$bestanden = array();
foreach ( array(
    'A1' => 1473,
    'B1' => 1468,
) as $pdf_id => $lengte ) {
    $bestand = $proefmap . '/' . $pdf_id . '/offerte.pdf';
    $test( realpath( $bestand ) === $bestand && is_file( $bestand ) && filesize( $bestand ) === $lengte, 'vaste lokale proef-pdf met juiste lengte' );
    $bestanden[ $pdf_id ] = file_get_contents( $bestand );
}
$transport = static function ( $bytes ) {
    return base64_encode( $bytes ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Uitsluitend transport, geen log of bestand.
};
$sessies   = array();
foreach ( array(
    'A1' => 'B1',
    'B1' => 'A1',
) as $pdf_id => $ander ) {
    $code    = $codes[ $pdf_id ];
    $invoer  = $aanvraag( $pdf_id, $code );
    $plan    = $pdf( 'voorstel', $invoer );
    $uitvoer = array(
        'proposal_id' => $plan['proposal_id'],
        'pdf_base64'  => $transport( $bestanden[ $pdf_id ] ),
    ) + $invoer;
    $test( is_wp_error( $pdf( 'uitvoeren', $uitvoer ) ) && $mens( $plan['proposal_id'] ), 'goedkeuring vóór documentoverdracht' );
    $test( is_wp_error( $pdf( 'uitvoeren', array( 'pdf_base64' => $transport( $bestanden[ $ander ] ) ) + $uitvoer ) ), 'verwisseld document' );
    $test( is_wp_error( $pdf( 'uitvoeren', array( 'code_sha256' => hash( 'sha256', $codes[ $ander ] ) ) + $uitvoer ) ), 'verwisselde gastcode na akkoord' );
    $db->conflict = true;
    $test( is_wp_error( $pdf( 'uitvoeren', $uitvoer ) ), 'verloren claim' );
    $resultaat = $pdf( 'uitvoeren', $uitvoer );
    $test( 'issued' === $resultaat['pdf'][ $pdf_id ]['state'] && $resultaat['pdf'][ $pdf_id ]['expires_at'] <= time() + 300, 'uitgifte van vijf minuten' );
    $test( is_wp_error( $pdf( 'uitvoeren', $uitvoer ) ) && is_wp_error( $pdf( 'voorstel', $aanvraag( $ander, $code ) ) ), 'geen dubbel gebruik van akkoord of code' );
    foreach ( array( $code, $uitvoer['pdf_base64'], $uitvoer['code_sha256'], SFP_DGA_Proef::SITE ) as $verborgen ) {
        $test( ! str_contains( wp_json_encode( $resultaat ), $verborgen ), 'geen gegevens in bevestiging' );
    }
    if ( 'A1' === $pdf_id ) {
        $test( 404 === $gast( $pdf_id, 'POST', $code )[0], 'geen toegang zonder cachebescherming' );
        $_SERVER['REQUEST_URI'] = '/sfp-dga-pdf-a1/';
        SFP_DGA_Proef::start();
        unset( $_SERVER['REQUEST_URI'] );
        $test( in_array( 'wp_loaded', $omgeving['hooks'], true ), 'alleen op gastpad aparte afhandeling' );
        if ( true !== DONOTCACHEPAGE ) {
            $test( 404 === $gast( $pdf_id, 'POST', $code )[0], 'afwijkende cachevlag blijft gesloten' );
            return;
        }
    }
    foreach ( array( array( 'HTTP_ORIGIN' => null ), array( 'HTTP_ORIGIN' => '' ), array( 'HTTP_ORIGIN' => 'https://voorbeeld.invalid' ), array( 'REQUEST_URI' => '/sfp-dga-pdf-a1/?x' ), array( 'CONTENT_TYPE' => 'application/json' ), array( 'HTTP_RANGE' => 'bytes=0-' ) ) as $extra ) {
        $test( 404 === $gast( $pdf_id, 'POST', $code, '', $extra )[0], 'afwijkende POST geweigerd' );
    }
    $test( 404 === $gast( $pdf_id, 'POST', $codes[ $ander ] )[0] && 404 === $gast( $pdf_id, 'POST', $code . '0' )[0], 'gewijzigde code' );
    $db->conflict = true;
    $test( 404 === $gast( $pdf_id, 'POST', $code )[0], 'geen cookie bij verloren claim' );
    $claim = $gast( $pdf_id, 'POST', $code );
    $test( 204 === $claim[0] && '' === $claim[2] && '__Host-sfp-dga-' . strtolower( $pdf_id ) === $claim[3][0], 'eigen gastcookie zonder inhoud' );
    $sessie             = $claim[3][1];
    $sessies[ $pdf_id ] = $sessie;
    $test( ! str_contains( $db->waarden[ $optie ], $sessie ) && ! str_contains( $db->waarden[ $optie ], $code ), 'geen leesbare geheimen in register' );
    $test( 404 === $gast( $pdf_id, 'POST', $code )[0] && 'claimed' === $pdf( 'status', $basis )['pdf'][ $pdf_id ]['state'], 'eenmalige code' );
    $maat = strlen( $bestanden[ $pdf_id ] );
    foreach ( array( 'GET', 'HEAD' ) as $methode ) {
        $test( 404 === $gast( $pdf_id, $methode )[0] && 404 === $gast( $pdf_id, $methode, '', $code )[0], 'geen gasttoegang zonder eigen sessie' );
        foreach ( array(
            ''          => array( 200, 0, $maat ),
            'bytes=0-9' => array( 206, 0, 10 ),
            'bytes=-5'  => array( 206, $maat - 5, 5 ),
            'bytes=11-' => array( 206, 11, $maat - 11 ),
        ) as $range => $gewenst ) {
            $antwoord = $gast( $pdf_id, $methode, '', $sessie, '' === $range ? array() : array( 'HTTP_RANGE' => $range ) );
            $test( $gewenst[0] === $antwoord[0] && in_array( 'Content-Length: ' . $gewenst[2], $antwoord[1], true ) && in_array( 'Accept-Ranges: bytes', $antwoord[1], true ), 'status en lengte' );
            $test( ( 'GET' === $methode ? substr( $bestanden[ $pdf_id ], $gewenst[1], $gewenst[2] ) : '' ) === $antwoord[2], 'exacte bytes of lege HEAD' );
        }
        foreach ( array( '', 'onjuist', "bytes=$maat-", 'bytes=3-1', 'bytes=1-2,5-9', 'bytes=-0', 'bytes=-' ) as $range ) {
            $antwoord = $gast( $pdf_id, $methode, '', $sessie, array( 'HTTP_RANGE' => $range ) );
            $test( 416 === $antwoord[0] && '' === $antwoord[2] && array( 'Content-Range: bytes */' . $maat ) === $antwoord[1], 'onmogelijk bytebereik' );
        }
    }
    $voor = $db->waarden[ $optie ];
    $rij  = json_decode( $voor, true );
    foreach ( array(
        'issued'  => time() - 300,
        'version' => 'oud',
        'data'    => '',
        'session' => 'ongeldig',
    ) as $veld => $waarde ) {
        $fout                            = $rij;
        $fout['pdf'][ $pdf_id ][ $veld ] = $waarde;
        $db->waarden[ $optie ]           = wp_json_encode( $fout );
        $test( 404 === $gast( $pdf_id, 'GET', '', $sessie, array( 'HTTP_RANGE' => 'bytes=0-9' ) )[0], 'oude of beschadigde toegang geblokkeerd' );
        if ( 'issued' === $veld ) {
            $test( 'expired' === $pdf( 'status', $basis )['pdf'][ $pdf_id ]['state'], 'einde op de seconde' );
        }
    }
    $db->waarden[ $optie ] = $voor;
    $omgeving['geladen']   = true;
    $test( 404 === $gast( $pdf_id, 'GET', '', $sessie )[0], 'geactiveerd controlesignaal sluit gasttoegang' );
    $omgeving['geladen'] = false;
}
foreach ( array(
    'A1' => 'B1',
    'B1' => 'A1',
) as $pdf_id => $ander ) {
    $test( 404 === $gast( $pdf_id, 'GET', '', $sessies[ $ander ] )[0], 'versies strikt gescheiden' );
    $invoer  = $aanvraag( $pdf_id );
    $plan    = $pdf( 'voorstel', $invoer );
    $uitvoer = array(
        'proposal_id' => $plan['proposal_id'],
        'pdf_base64'  => '',
    ) + $invoer;
    $test( is_wp_error( $pdf( 'uitvoeren', $uitvoer ) ) && $mens( $plan['proposal_id'] ), 'intrekking vereist eigen akkoord' );
    $test( 'revoked' === $pdf( 'uitvoeren', $uitvoer )['pdf'][ $pdf_id ]['state'] && ! str_contains( $db->waarden[ $optie ], $transport( $bestanden[ $pdf_id ] ) ), 'rechten en document verwijderd' );
    $test( is_wp_error( $pdf( 'voorstel', $aanvraag( $pdf_id, bin2hex( random_bytes( 32 ) ) ) ) ), 'geen heruitgifte' );
    $test( 404 === $gast( $pdf_id, 'GET', '', $sessies[ $pdf_id ] )[0] && 404 === $gast( $pdf_id, 'HEAD', '', $sessies[ $pdf_id ], array( 'HTTP_RANGE' => 'bytes=0-9' ) )[0], 'onmiddellijk ingetrokken' );
    if ( 'A1' === $pdf_id ) {
        $test( 200 === $gast( 'B1', 'GET', '', $sessies['B1'] )[0], 'tweede gast blijft geldig' );
    }
}
$test( 1 === count( $db->waarden ) && '' === get_post( 31327 )->post_content && 'inactive' === $lees()['snippet_status'], 'geen nieuwe opslag, ASE of inhoud' );
