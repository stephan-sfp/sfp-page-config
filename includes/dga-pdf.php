<?php
/**
 * Eenmalig proefrecht voor twee vaste fictieve offertes op DGA.
 * De documenten komen uitsluitend mee bij de goedgekeurde uitvoering.
 *
 * @package SFP_Page_Config
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Dezelfde bevoegdheden, menselijke goedkeuring en atomaire registerregel als de DGA-proef. */
trait SFP_DGA_PDF {
    /**
     * Bescherm ook de aanvraag met de codeafdruk, vóór het eerste document.
     *
     * @param array $rij Actuele registratie.
     */
    private static function pdf_in_register( $rij ) {
        return array_key_exists( 'pdf', $rij )
            || isset( $rij['pending']['target']['code_sha256'] )
            || str_starts_with( $rij['pending']['target']['action'] ?? '', 'pdf-' );
    }

    /**
     * Geen nieuwe instellingen of terugval naar een sleutel uit de database.
     *
     * @throws RuntimeException Zonder bestaande serverconfiguratie of OpenSSL.
     */
    private static function pdf_sleutel() {
        if ( ! defined( 'SECURE_AUTH_KEY' ) || ! defined( 'SECURE_AUTH_SALT' )
            || ! is_string( SECURE_AUTH_KEY ) || ! is_string( SECURE_AUTH_SALT )
            || strlen( SECURE_AUTH_KEY ) < 32 || strlen( SECURE_AUTH_SALT ) < 32
            || SECURE_AUTH_KEY === SECURE_AUTH_SALT
            || ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'openssl_decrypt' )
            || ! in_array( 'aes-256-gcm', openssl_get_cipher_methods(), true ) ) {
            throw new RuntimeException();
        }
        return hash_hkdf( 'sha256', SECURE_AUTH_KEY, 32, 'sfp-dga-v1|' . self::SITE . '|' . self::REGISTER, SECURE_AUTH_SALT );
    }

    /**
     * Versleutel de volledige rij voordat wpdb de query opbouwt.
     *
     * @param string $tekst Canonieke JSON van het register.
     * @throws RuntimeException Bij een afgebroken versleuteling.
     */
    private static function pdf_verpak( $tekst ) {
        $sleutel = self::pdf_sleutel();
        $iv      = random_bytes( 12 );
        $tag     = '';
        $pakket  = openssl_encrypt( $tekst, 'aes-256-gcm', $sleutel, OPENSSL_RAW_DATA, $iv, $tag, self::REGISTER, 16 );
        if ( false === $pakket || 16 !== strlen( $tag ) ) {
            throw new RuntimeException();
        }
        return 'dga1.' . bin2hex( $iv . $tag . $pakket );
    }

    /**
     * Accepteer uitsluitend het vaste formaat met een volledige tag van 16 bytes.
     *
     * @param string $waarde Opgeslagen waarde inclusief versie.
     * @throws RuntimeException Bij een onleesbare of gewijzigde rij.
     */
    private static function pdf_open( $waarde ) {
        $hex = substr( $waarde, 5 );
        if ( strlen( $hex ) <= 56 || strlen( $hex ) % 2 || ! preg_match( '/^[0-9a-f]+$/D', $hex ) ) {
            throw new RuntimeException();
        }
        $pakket = hex2bin( $hex );
        $tekst  = openssl_decrypt( substr( $pakket, 28 ), 'aes-256-gcm', self::pdf_sleutel(), OPENSSL_RAW_DATA, substr( $pakket, 0, 12 ), substr( $pakket, 12, 16 ), self::REGISTER );
        if ( false === $tekst ) {
            throw new RuntimeException();
        }
        return $tekst;
    }

    /** Sluit normale optielezingen uit en onderschep alleen de twee vaste gastpaden. */
    private static function pdf_start() {
        add_filter( 'pre_option_' . self::REGISTER, '__return_null', PHP_INT_MAX );
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Bytegetrouwe selectie, geen uitvoer of routering naar een bestand.
        $pad = wp_unslash( $_SERVER['REQUEST_URI'] ?? '' );
        if ( ! preg_match( '~^/sfp-dga-pdf-(a1|b1)(?:/|[?]|$)~D', $pad ) ) {
            return;
        }
        if ( ! defined( 'DONOTCACHEPAGE' ) ) {
            define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Vaste WordPress-cachevlag, alleen op het tijdelijke gastpad.
        }
        // Een gewone gastaanvraag laadt het snippetbeheer niet via beheer of REST.
        require_once __DIR__ . '/snippets.php';
        add_action( 'wp_loaded', array( __CLASS__, 'pdf_gast' ), 0 );
    }

    /** Documentlengte en goedgekeurde SHA-256 per vaste proef. */
    private static function pdf_vast() {
        return array(
            'A1' => array( 1473, 'f99b1c0347b58f7a590873deaebd52deb7bb31a45d914f0e6a81473102584c66' ),
            'B1' => array( 1468, 'e308287f0d7e619923dea804340acbd6d2d4770c0d41ce97ba1b120486f88cdd' ),
        );
    }

    /**
     * Weiger alle andere documenten, ook bij een beschadigd register.
     *
     * @param string $id Vaste offerteversie.
     * @param string $data Canoniek gecodeerde pdf.
     * @throws RuntimeException Bij ontbrekend of afwijkend document.
     */
    private static function pdf_bytes( $id, $data ) {
        $vast = self::pdf_vast();
        if ( ! isset( $vast[ $id ] ) || ! is_string( $data ) || strlen( $data ) > 1964 ) {
            throw new RuntimeException();
        }
        $bytes = base64_decode( $data, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Uitsluitend transport van twee op grootte en SHA-256 gecontroleerde documenten.
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Eis de canonieke transportvorm voordat de vaste afdruk wordt gecontroleerd.
        if ( false === $bytes || strlen( $bytes ) !== $vast[ $id ][0] || base64_encode( $bytes ) !== $data
            || ! hash_equals( $vast[ $id ][1], hash( 'sha256', $bytes ) ) ) {
            throw new RuntimeException();
        }
        return $bytes;
    }

    /**
     * Het register mag voor elke offerte precies één recht of een eindmarkering bevatten.
     *
     * @param array $rij Geregistreerde toestand.
     * @throws RuntimeException Bij een onbekende toestand.
     */
    private static function pdf_valideer( $rij ) {
        if ( ! array_key_exists( 'pdf', $rij ) ) {
            return;
        }
        if ( 31327 !== $rij['page'] || 31328 !== $rij['snippet'] || ! is_array( $rij['pdf'] )
            || ! $rij['pdf'] || array_diff( array_keys( $rij['pdf'] ), array( 'A1', 'B1' ) ) ) {
            throw new RuntimeException();
        }
        $codes = array();
        foreach ( $rij['pdf'] as $id => $recht ) {
            if ( ! is_array( $recht ) || ! is_string( $recht['code'] ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $recht['code'] )
                || in_array( $recht['code'], $codes, true ) ) {
                throw new RuntimeException();
            }
            $codes[] = $recht['code'];
            if ( array(
                'code'    => $recht['code'],
                'revoked' => true,
            ) === $recht ) {
                continue;
            }
            if ( array_keys( $recht ) !== array( 'code', 'issued', 'version', 'session', 'data' )
                || ! is_int( $recht['issued'] ) || $recht['issued'] < 1 || $recht['issued'] > time()
                || ! is_string( $recht['version'] ) || ! is_string( $recht['session'] )
                || ! preg_match( '/^([a-f0-9]{64})?$/D', $recht['session'] ) ) {
                throw new RuntimeException();
            }
            self::pdf_bytes( $id, $recht['data'] );
        }
    }

    /**
     * Geen gastcode, toegangspad, sessie, document of afdruk ervan teruggeven.
     *
     * @param array $rij Actueel register.
     */
    private static function pdf_stand( $rij ) {
        $stand = self::stand( $rij );
        unset( $stand['site_url'] );
        foreach ( array( 'A1', 'B1' ) as $id ) {
            $recht = $rij['pdf'][ $id ] ?? null;
            $einde = isset( $recht['issued'] ) ? $recht['issued'] + 300 : 0;
            $staat = 'absent';
            if ( ! empty( $recht['revoked'] ) ) {
                $staat = 'revoked';
            } elseif ( $recht ) {
                $staat = $recht['session'] ? 'claimed' : 'issued';
                if ( time() >= $einde || SFP_PAGE_CONFIG_VERSION !== $recht['version'] ) {
                    $staat = 'expired';
                }
            }
            $stand['pdf'][ $id ] = array(
                'state'      => $staat,
                'expires_at' => $einde,
            );
        }
        return $stand;
    }

    /**
     * Alleen de lege, gecontroleerde proef met het uitgeschakelde signaal komt in aanmerking.
     *
     * @param array $invoer Afgebakend voorstel.
     * @param array $stand Toestand zonder inhoud.
     * @param array $rij Register.
     */
    private static function pdf_past( $invoer, $stand, $rij ) {
        $id   = strtoupper( substr( $invoer['action'], 4, 2 ) );
        $code = $invoer['code_sha256'];
        if ( ! isset( self::PDF_ACTIES[ $invoer['action'] ] ) || 31327 !== $invoer['object_id']
            || 31327 !== $stand['page_id'] || 31328 !== $stand['snippet_id'] || 'draft' !== $stand['page_status']
            || 'inactive' !== $stand['snippet_status'] || $stand['loaded'] || ! is_string( $code )
            || SFP_PAGE_CONFIG_VERSION !== $invoer['expected_version'] || $stand['version_hash'] !== $invoer['expected_hash']
            || $stand['snippet_sha256'] !== $invoer['snippet_sha256'] ) {
            return false;
        }
        if ( str_ends_with( $invoer['action'], '-stop' ) ) {
            return '' === $code && isset( $rij['pdf'][ $id ]['issued'] );
        }
        return ! isset( $rij['pdf'][ $id ] ) && preg_match( '/^[a-f0-9]{64}$/D', $code )
            && ! in_array( $code, array_column( $rij['pdf'] ?? array(), 'code' ), true );
    }

    /**
     * Verbruik de goedkeuring en wijzig het recht in één voorwaardelijke schrijfactie.
     *
     * @param array  $rij Gecontroleerde toestand.
     * @param array  $nieuw Nieuwe toestand zonder voorstel.
     * @param array  $invoer Aanvraag zonder bestandsinhoud.
     * @param string $data Bij intrekking altijd leeg.
     * @throws RuntimeException Bij geweigerde overdracht of verlopen bevestiging.
     */
    private static function pdf_wijzig( $rij, $nieuw, $invoer, $data ) {
        $id = strtoupper( substr( $invoer['action'], 4, 2 ) );
        if ( str_ends_with( $invoer['action'], '-start' ) ) {
            $nieuw['pdf'][ $id ] = array(
                'code'    => $invoer['code_sha256'],
                'issued'  => time(),
                'version' => SFP_PAGE_CONFIG_VERSION,
                'session' => '',
                'data'    => $data,
            );
        } elseif ( '' === $data ) {
            $nieuw['pdf'][ $id ] = array(
                'code'    => $rij['pdf'][ $id ]['code'],
                'revoked' => true,
            );
        } else {
            throw new RuntimeException();
        }
        self::pdf_valideer( $nieuw );
        if ( ! self::mag() || ! self::pdf_past( $invoer, self::pdf_stand( $rij ), $rij ) || time() >= $rij['pending']['expires'] ) {
            throw new RuntimeException();
        }
        self::schrijf( $rij, $nieuw );
        return self::pdf_stand( self::lees() );
    }

    /**
     * Controleer bij elke gastaanvraag de daadwerkelijke proef en de laatste registerstand.
     *
     * @param string $id Vaste offerteversie.
     * @throws RuntimeException Bij ontbrekende of onzekere toestemming.
     */
    private static function pdf_gastrecht( $id ) {
        if ( ! defined( 'DONOTCACHEPAGE' ) || true !== DONOTCACHEPAGE || ! self::domein() || is_admin() || is_user_logged_in() || ! in_array( $id, array( 'A1', 'B1' ), true )
            || true !== sfp_page_config_snippets_ase() || sfp_page_config_snippets_veilige_modus()
            || did_action( 'sfp_dga_proef_b_20270101_geladen' ) ) {
            throw new RuntimeException();
        }
        $pagina = get_post( 31327 );
        $ase    = get_post( 31328 );
        if ( ! $pagina || ! $ase || 'page' !== $pagina->post_type || self::REF !== $pagina->post_name
            || self::TITEL !== $pagina->post_title || 'draft' !== $pagina->post_status || '' !== $pagina->post_content
            || '' !== $pagina->post_excerpt || '' !== $pagina->post_password || 0 !== (int) $pagina->post_parent
            || 'asenha_code_snippet' !== $ase->post_type || self::REF . '-ase' !== $ase->post_name
            || self::SNIPPET !== $ase->post_title || $ase->post_author !== $pagina->post_author
            || 'inactive' !== self::controle( $ase ) ) {
            throw new RuntimeException();
        }
        $rij   = self::lees();
        $recht = $rij['pdf'][ $id ] ?? array();
        if ( $rij['busy'] || ! isset( $recht['issued'] ) || time() >= $recht['issued'] + 300
            || SFP_PAGE_CONFIG_VERSION !== $recht['version'] ) {
            throw new RuntimeException();
        }
        return $rij;
    }

    /**
     * Alleen een geldige eenmalige POST kan het recht aan een browsersessie binden.
     *
     * @param string $id Exacte offerteversie.
     * @param string $code Lokaal gegenereerde 256-bits gastcode.
     * @throws RuntimeException Bij herhaling, verkeerde code of verloren wijziging.
     */
    private static function pdf_claim( $id, $code ) {
        if ( ! is_string( $code ) || ! preg_match( '/^[a-f0-9]{64}$/D', $code ) ) {
            throw new RuntimeException();
        }
        $rij   = self::pdf_gastrecht( $id );
        $recht = $rij['pdf'][ $id ];
        if ( '' !== $recht['session'] || ! hash_equals( $recht['code'], hash( 'sha256', $code ) ) ) {
            throw new RuntimeException();
        }
        $sessie                         = bin2hex( random_bytes( 32 ) );
        $nieuw                          = $rij;
        $nieuw['pdf'][ $id ]['session'] = hash( 'sha256', $sessie );
        self::schrijf( $rij, $nieuw );
        return $sessie;
    }

    /**
     * Geef alleen de exacte, nog toegestane bytes van deze ene offerte vrij.
     *
     * @param string $id Vaste offerteversie.
     * @param string $sessie Versiegebonden gastcookie.
     * @throws RuntimeException Bij ongeldige sessie.
     */
    private static function pdf_lees( $id, $sessie ) {
        if ( ! is_string( $sessie ) || ! preg_match( '/^[a-f0-9]{64}$/D', $sessie ) ) {
            throw new RuntimeException();
        }
        $rij   = self::pdf_gastrecht( $id );
        $recht = $rij['pdf'][ $id ];
        if ( ! hash_equals( $recht['session'], hash( 'sha256', $sessie ) ) ) {
            throw new RuntimeException();
        }
        return self::pdf_bytes( $id, $recht['data'] );
    }

    /**
     * Hoogstens één volledig, open of achterwaarts bytebereik.
     *
     * @param string|null $bereik Range-header of null bij afwezigheid.
     * @param int         $maat Totale lengte.
     */
    private static function pdf_bereik( $bereik, $maat ) {
        if ( null === $bereik ) {
            return array( 200, 0, $maat - 1 );
        }
        if ( ! preg_match( '/^bytes=(\d{0,8})-(\d{0,8})$/D', $bereik, $delen ) ) {
            return false;
        }
        $van = '' === $delen[1] ? max( 0, $maat - (int) $delen[2] ) : (int) $delen[1];
        $tot = '' === $delen[1] || '' === $delen[2] ? $maat - 1 : min( $maat - 1, (int) $delen[2] );
        return $van <= $tot ? array( 206, $van, $tot ) : false;
    }

    /**
     * Geen gastcode in een adres, formulier of doorverwijzing. Alleen deze twee paden.
     *
     * @param array  $server Exacte aanvraaggegevens.
     * @param array  $cookies Gastcookies.
     * @param string $code Ruwe POST-inhoud.
     * @throws RuntimeException Bij afwijkende methode, herkomst of sessie.
     */
    private static function pdf_antwoord( $server, $cookies, $code ) {
        return self::zonder_argumenten( static fn() => self::pdf_verzoek( $server, $cookies, $code ) );
    }

    /**
     * Controleer de methode en het recht voordat er bytes worden uitgegeven.
     *
     * @param array  $server  Aanvraagheaders.
     * @param array  $cookies Gastcookies.
     * @param string $code    Eenmalige code.
     * @throws RuntimeException Bij iedere ongeldige aanvraag.
     */
    private static function pdf_verzoek( $server, $cookies, $code ) {
        $methode = $server['REQUEST_METHOD'] ?? '';
        if ( ! preg_match( '~^/sfp-dga-pdf-(a1|b1)/$~D', $server['REQUEST_URI'] ?? '', $match )
            || '' !== ( $server['QUERY_STRING'] ?? '' ) || self::SITE !== ( $server['HTTP_ORIGIN'] ?? self::SITE )
            || ! in_array( $methode, array( 'POST', 'GET', 'HEAD' ), true ) ) {
            throw new RuntimeException();
        }
        $id   = strtoupper( $match[1] );
        $naam = '__Host-sfp-dga-' . $match[1];
        if ( 'POST' === $methode ) {
            if ( self::SITE !== ( $server['HTTP_ORIGIN'] ?? '' ) || 'text/plain' !== ( $server['CONTENT_TYPE'] ?? '' )
                || isset( $server['HTTP_RANGE'] ) || isset( $cookies[ $naam ] ) ) {
                throw new RuntimeException();
            }
            return array( 204, array(), '', array( $naam, self::pdf_claim( $id, $code ) ) );
        }
        $bytes  = self::pdf_lees( $id, $cookies[ $naam ] ?? '' );
        $maat   = strlen( $bytes );
        $bereik = self::pdf_bereik( $server['HTTP_RANGE'] ?? null, $maat );
        if ( ! $bereik ) {
            return array( 416, array( 'Content-Range: bytes */' . $maat ), '', null );
        }
        list( $status, $van, $tot ) = $bereik;
        $lengte                     = $tot - $van + 1;
        $koppen                     = array(
            'Content-Type: application/pdf',
            'Content-Disposition: attachment; filename="offerte.pdf"',
            'Accept-Ranges: bytes',
            'Content-Length: ' . $lengte,
        );
        if ( 206 === $status ) {
            $koppen[] = "Content-Range: bytes $van-$tot/$maat";
        }
        return array( $status, $koppen, 'HEAD' === $methode ? '' : substr( $bytes, $van, $lengte ), null );
    }

    /**
     * Stop vóór WordPress een publiek document, foutpagina of omleiding kan genereren.
     *
     * @throws RuntimeException Fouten geven uitsluitend een leeg 404-antwoord.
     */
    public static function pdf_gast() {
        if ( headers_sent() ) {
            exit;
        }
        foreach ( array( 'Location', 'Access-Control-Allow-Origin', 'Access-Control-Allow-Credentials', 'Last-Modified', 'ETag' ) as $kop ) {
            header_remove( $kop );
        }
        header( 'Cache-Control: private, no-store, no-cache, max-age=0, must-revalidate' );
        header( 'CDN-Cache-Control: no-store' );
        header( 'Referrer-Policy: no-referrer' );
        header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
        header( 'Vary: Cookie' );
        header( 'X-Content-Type-Options: nosniff' );
        header( 'X-Frame-Options: DENY' );
        header( "Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'" );
        try {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Alleen de eerste 65 bytes van de lokale aanvraag, nooit een bestandsnaam.
            $code                                   = 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ? file_get_contents( 'php://input', false, null, 0, 65 ) : '';
            list( $status, $koppen, $uit, $cookie ) = self::pdf_antwoord( $_SERVER, $_COOKIE, $code );
            if ( $cookie && ! setcookie(
                $cookie[0],
                $cookie[1],
                array(
                    'path'     => '/',
                    'secure'   => true,
                    'httponly' => true,
                    'samesite' => 'Strict',
                )
            ) ) {
                throw new RuntimeException();
            }
            status_header( $status );
            foreach ( $koppen as $kop ) {
                header( $kop );
            }
            echo $uit; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Alleen geverifieerde pdf-bytes of een lege respons. HTML-escaping beschadigt het document.
        } catch ( Throwable $fout ) {
            status_header( 404 );
        }
        exit;
    }
}
