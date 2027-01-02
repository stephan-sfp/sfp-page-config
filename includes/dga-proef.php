<?php
/**
 * Eén besloten DGA-proef met een lege pagina en een vast ASE-controlesignaal.
 * De aparte pdf-proef betreft uitsluitend twee vooraf vastgelegde fictieve offertes.
 *
 * @package SFP_Page_Config
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/dga-pdf.php';

/** Alleen de proef op de vooraf bepaalde installatie. */
final class SFP_DGA_Proef {
    use SFP_DGA_PDF;

    const PDF_ACTIES = array(
        'pdf-a1-start' => 'Geef één gast vijf minuten toegang tot uitsluitend proef-pdf A1',
        'pdf-a1-stop'  => 'Trek het recht op proef-pdf A1 in en verwijder het document uit het register',
        'pdf-b1-start' => 'Geef één gast vijf minuten toegang tot uitsluitend proef-pdf B1',
        'pdf-b1-stop'  => 'Trek het recht op proef-pdf B1 in en verwijder het document uit het register',
    );
    const SITE       = 'https://degespreksacademie.nl';
    const REF        = 'dga-proef-b-20270101';
    const TITEL      = 'Besloten proef DGA 20270101';
    const SNIPPET    = 'DGA controle B 20270101';
    const REGISTER   = 'sfp_dga_proef_b_20270101';
    const VERSIE     = '1.0.0';
    const ACTIES     = array(
        'concept'  => 'Maak één leeg concept aan',
        'bewaar'   => 'Bewaar de vaste ASE-proef uitgeschakeld',
        'activeer' => 'Zet uitsluitend het controlesignaal aan',
        'stop'     => 'Zet uitsluitend het controlesignaal uit',
    );

    /**
     * Vast in de beoordeelde release. Geen inhoud, hooks voor bezoekers of variabele PHP.
     * De activiteitscontrole gebruikt uitsluitend het signaal van de huidige aanvraag.
     */
    public static function bron() {
        return <<<'PHP'
<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
if ( 'https://degespreksacademie.nl' === home_url() && 'https://degespreksacademie.nl' === site_url() && defined( 'SFP_PAGE_CONFIG_VERSION' ) ) {
    do_action( 'sfp_dga_proef_b_20270101_geladen' );
}
PHP;
    }

    /** Ook bij een sitewissel binnen een verzoek opnieuw toetsen. */
    private static function site() {
        return self::SITE === home_url() && self::SITE === site_url() && ! is_multisite()
            && sfp_page_config_onderdeel_aan( 'paginabeheer' ) && sfp_page_config_onderdeel_aan( 'snippets' );
    }

    /** Alleen op het aangewezen domein registreren, zonder de bestaande catalogus te wijzigen. */
    public static function start() {
        if ( ! self::site() ) {
            return;
        }
        self::pdf_start();
        add_action( 'wp_abilities_api_init', array( __CLASS__, 'registreer' ) );
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_post_sfp_dga_akkoord', array( __CLASS__, 'akkoord' ) );
    }

    /** Ook een tweede host die dezelfde WordPress-instellingen deelt is uitgesloten. */
    private static function domein() {
        return self::site() && is_ssl() && self::SITE === 'https://' . strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ) );
    }

    /** De standaardroute van ASE en de rechten van de aanvrager blijven leidend. */
    public static function mag() {
        $user = wp_get_current_user();
        return self::domein() && is_user_logged_in()
            && 'chatgpt-api' === $user->user_login && in_array( 'administrator', (array) $user->roles, true )
            && current_user_can( 'edit_pages' ) && current_user_can( 'manage_options' )
            && current_user_can( 'unfiltered_html' ) && wp_is_file_mod_allowed( 'sfp_dga_proef' )
            && function_exists( 'sfp_page_config_snippets_mag' )
            && true === sfp_page_config_snippets_mag() && true === sfp_page_config_snippets_ase()
            && ! sfp_page_config_snippets_veilige_modus();
    }

    /** Een fout bevat nooit code, absolute paden of de onderliggende uitzondering. */
    private static function fout() {
        return new WP_Error( 'sfp_dga_stop', 'Proef gestopt. Controleer de status en de toestemming.', array( 'status' => 409 ) );
    }

    /** Publiceer uitsluitend de vaste invoervelden van de proef. */
    public static function registreer() {
        if ( ! self::site() || ! function_exists( 'wp_register_ability' ) ) {
            return;
        }
        $basis                       = array(
            'expected_site_url' => array(
                'type' => 'string',
                'enum' => array( self::SITE ),
            ),
            'reference'         => array(
                'type' => 'string',
                'enum' => array( self::REF ),
            ),
        );
        $actie                       = $basis + array(
            'action'           => array(
                'type' => 'string',
                'enum' => array_keys( self::ACTIES ),
            ),
            'object_id'        => array(
                'type'    => 'integer',
                'minimum' => 0,
            ),
            'expected_version' => array(
                'type' => 'string',
                'enum' => array( SFP_PAGE_CONFIG_VERSION ),
            ),
            'expected_hash'    => array(
                'type'    => 'string',
                'pattern' => '^[0-9a-f]{64}$',
            ),
            'snippet_sha256'   => array(
                'type' => 'string',
                'enum' => array( hash( 'sha256', self::bron() ) ),
            ),
        );
        $doel                        = $actie + array(
            'proposal_id' => array(
                'type'    => 'string',
                'pattern' => '^[a-f0-9-]{36}$',
            ),
        );
        $pdf_actie                   = $actie;
        $pdf_actie['action']['enum'] = array_keys( self::PDF_ACTIES );
        $pdf_actie['object_id']      = array(
            'type' => 'integer',
            'enum' => array( 31327 ),
        );
        $pdf_actie['code_sha256']    = array(
            'type'    => 'string',
            'pattern' => '^([0-9a-f]{64})?$',
        );
        $pdf_doel                    = $pdf_actie + array(
            'proposal_id' => $doel['proposal_id'],
            'pdf_base64'  => array(
                'type'      => 'string',
                'maxLength' => 1964,
            ),
        );
        foreach ( array(
            'pdf-status'    => array( 'Controleer de besloten DGA-pdf-proef zonder bestanden of toegangscodes op te vragen', $basis ),
            'pdf-voorstel'  => array( 'Vraag één afzonderlijke bevestiging voor een vaste proef-pdf binnen vijf minuten', $pdf_actie ),
            'pdf-uitvoeren' => array( 'Voer één goedgekeurde pdf-wijziging uit via de afgeschermde lokale koppeling', $pdf_doel ),
            'status'        => array( 'Controleer de DGA-proef zonder inhoud op te halen', $basis ),
            'voorstel'      => array( 'Bereid één wijziging voor ter afzonderlijke goedkeuring door een beheerder binnen vijf minuten', $actie ),
            'uitvoeren'     => array( 'Voer alleen de exact door een beheerder bevestigde DGA-proefwijziging één keer uit', $doel ),
        ) as $naam => $info ) {
            $pdf   = str_starts_with( $naam, 'pdf-' );
            $lezen = in_array( $naam, array( 'status', 'pdf-status' ), true );
            wp_register_ability(
                ( $pdf ? 'sfp-dga/' : 'sfp-dga/proef-' ) . $naam,
                array(
                    'category'            => 'sfp-content',
                    'label'               => $info[0],
                    'description'         => $info[0] . ( $pdf ? '. Alleen de twee fictieve documenten A1 en B1.' : '. Alleen voor het lege DGA-concept en de vaste ASE-controle.' ),
                    'permission_callback' => static function () {
                        try {
                            return self::zonder_argumenten( static fn() => self::mag() );
                        } catch ( Throwable $fout ) {
                            return false;
                        }
                    },
                    'execute_callback'    => static function ( $invoer ) use ( $naam, $info ) {
                        if ( ! is_array( $invoer ) || array_diff_key( $invoer, $info[1] ) || array_diff_key( $info[1], $invoer ) ) {
                            return self::fout();
                        }
                        try {
                            return self::zonder_argumenten( static fn() => self::verzoek( $naam, $invoer ) );
                        } catch ( Throwable $fout ) {
                            return self::fout();
                        }
                    },
                    'input_schema'        => array(
                        'type'                 => 'object',
                        'properties'           => $info[1],
                        'required'             => array_keys( $info[1] ),
                        'additionalProperties' => false,
                    ),
                    'meta'                => array(
                        'mcp'          => array(
                            'public' => true,
                            'type'   => 'tool',
                        ),
                        'show_in_rest' => false,
                        'annotations'  => array(
                            'readonly'    => $lezen,
                            'destructive' => ! $lezen,
                            'idempotent'  => $lezen,
                        ),
                    ),
                )
            );
        }
    }


    /**
     * Ook een databasedriver kan een fouttrace met de argumenten van aanroepers loggen.
     * Blijf fouten loggen, maar stuur geen SQL als HTML naar een bezoeker.
     * Herstel beide beginwaarden ook bij een weigering.
     *
     * @param callable $actie Interne handeling van deze proef.
     * @throws RuntimeException Wanneer de afscherming niet aantoonbaar werkt.
     */
    private static function zonder_argumenten( $actie ) {
        global $wpdb;
        $naam   = 'zend.exception_ignore_args';
        $voor   = ini_get( $naam );
        $wijzig = ! filter_var( $voor, FILTER_VALIDATE_BOOLEAN );
        // phpcs:ignore WordPress.PHP.IniSet.Risky -- Alleen argumenten uit fouttraces weren voor de duur van deze actie.
        if ( $wijzig && ( false === $voor || ! function_exists( 'ini_set' ) || false === ini_set( $naam, '1' ) ) ) {
            throw new RuntimeException();
        }
        try {
            if ( ! filter_var( ini_get( $naam ), FILTER_VALIDATE_BOOLEAN ) ) {
                throw new RuntimeException();
            }
            $toon = $wpdb->hide_errors();
            try {
                return $actie();
            } finally {
                $wpdb->show_errors( $toon );
            }
        } finally {
            if ( $wijzig ) {
                ini_set( $naam, $voor ); // phpcs:ignore WordPress.PHP.IniSet.Risky -- Herstel de beginwaarde van dit verzoek.
            }
        }
    }

    /**
     * Eén niet automatisch geladen register. Een cache mag nooit een oud
     * akkoord teruggeven. Een onleesbare regel is geen lege beginsituatie.
     *
     * @throws RuntimeException Bij een afwijkende of onzekere uitkomst.
     */
    private static function lees() {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- De laatste bevestiging moet rechtstreeks van de database komen.
        $raw = $wpdb->get_var( $wpdb->prepare( "SELECT CASE WHEN autoload IN ('no','off') THEN option_value ELSE '!' END FROM $wpdb->options WHERE option_name = %s", self::REGISTER ) );
        if ( $wpdb->last_error ) {
            throw new RuntimeException();
        }
        if ( null === $raw ) {
            return array(
                'rev'      => 0,
                'page'     => 0,
                'snippet'  => 0,
                'busy'     => '',
                'pending'  => array(),
                'last'     => '',
                'creation' => '',
            );
        }
        $beschermd = str_starts_with( $raw, 'dga1.' );
        $tekst     = $beschermd ? self::pdf_open( $raw ) : $raw;
        $rij       = json_decode( $tekst, true );
        if ( ! is_array( $rij ) || ! isset( $rij['rev'], $rij['page'], $rij['snippet'], $rij['busy'], $rij['pending'], $rij['last'], $rij['creation'] )
            || ! is_int( $rij['rev'] ) || $rij['rev'] < 1 || wp_json_encode( $rij ) !== $tekst
            || array_key_exists( '_opslaghash', $rij ) || ( ! $beschermd && self::pdf_in_register( $rij ) )
            || ! is_int( $rij['page'] ) || $rij['page'] < 0 || ! is_int( $rij['snippet'] ) || $rij['snippet'] < 0
            || ( $rij['snippet'] && ! $rij['page'] ) || ! is_string( $rij['busy'] ) || ( '' !== $rij['busy'] && ! isset( self::ACTIES[ $rij['busy'] ] ) )
            || ! is_string( $rij['last'] ) || ! is_string( $rij['creation'] ) || ! is_array( $rij['pending'] ) ) {
            throw new RuntimeException();
        }
        $plan = $rij['pending'];
        if ( $plan && ( $rij['busy'] || ! isset( $plan['id'], $plan['expires'], $plan['actor'], $plan['hash'], $plan['target']['action'], $plan['approved'] )
            || ! is_string( $plan['id'] ) || ! is_int( $plan['expires'] ) || $plan['expires'] > time() + 300
            || ! is_int( $plan['actor'] ) || $plan['actor'] < 1 || ! is_int( $plan['approved'] ) || $plan['approved'] < 0 || $plan['actor'] === $plan['approved']
            || ! is_array( $plan['target'] ) || ! isset( ( self::ACTIES + self::PDF_ACTIES )[ $plan['target']['action'] ] ) || self::afdruk( $plan['target'], $plan['actor'] ) !== $plan['hash'] ) ) {
            throw new RuntimeException();
        }
        self::pdf_valideer( $rij );
        if ( $beschermd ) {
            $rij['_opslaghash'] = hash( 'sha256', $raw );
        }
        return $rij;
    }

    /**
     * Gebruik één voorwaardelijke schrijfactie. Slechts één verzoek kan winnen.
     *
     * @param array $oud Verwachte rij.
     * @param array $nieuw Nieuwe rij.
     * @throws RuntimeException Bij een afwijkende of onzekere uitkomst.
     */
    private static function schrijf( $oud, $nieuw ) {
        global $wpdb;
        $nieuw['rev'] = $oud['rev'] + 1;
        if ( isset( $oud['_opslaghash'] ) || self::pdf_in_register( $nieuw ) ) {
            // Ook bij de eerste overgang mag de oude onversleutelde rij niet in de SQL staan.
            if ( 0 === $oud['rev'] ) {
                throw new RuntimeException();
            }
            $verwacht = $oud['_opslaghash'] ?? hash( 'sha256', wp_json_encode( $oud ) );
            unset( $nieuw['_opslaghash'] );
            $tekst = wp_json_encode( $nieuw );
            if ( ! is_string( $tekst ) ) {
                throw new RuntimeException();
            }
            $pakket               = self::pdf_verpak( $tekst );
            $nieuw['_opslaghash'] = hash( 'sha256', $pakket );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Vergelijk de afdruk van de opgeslagen bytes in dezelfde schrijfopdracht.
            $aantal = $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->options SET option_value = %s WHERE option_name = %s AND autoload IN ('no','off') AND SHA2(option_value, 256) = %s", $pakket, self::REGISTER, $verwacht ) );
        } elseif ( 0 === $oud['rev'] ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Unieke option_name op de eerste aanvraag.
            $aantal = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $wpdb->options (option_name, option_value, autoload) VALUES (%s, %s, 'no')", self::REGISTER, wp_json_encode( $nieuw ) ) );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Vergelijk en wijzig atomair op de server.
            $aantal = $wpdb->query( $wpdb->prepare( "UPDATE $wpdb->options SET option_value = %s WHERE option_name = %s AND autoload IN ('no','off') AND BINARY option_value = %s", wp_json_encode( $nieuw ), self::REGISTER, wp_json_encode( $oud ) ) );
        }
        if ( 1 !== $aantal ) {
            throw new RuntimeException();
        }
        wp_cache_delete( self::REGISTER, 'options' );
        wp_cache_delete( 'notoptions', 'options' );
        return $nieuw;
    }

    /**
     * De naam staat in de eerste database-insert, ook als het antwoord of
     * postmeta nooit volgt. Neem een eerder bestaand object nooit over.
     *
     * @param array $rij Actuele registratie.
     * @param bool  $pagina Zoek het lege concept.
     * @throws RuntimeException Bij een afwijkende of onzekere uitkomst.
     */
    private static function object( $rij, $pagina ) {
        global $wpdb;
        $type  = $pagina ? 'page' : 'asenha_code_snippet';
        $slug  = $pagina ? self::REF : self::REF . '-ase';
        $titel = $pagina ? self::TITEL : self::SNIPPET;
        $id    = $rij[ $pagina ? 'page' : 'snippet' ];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Ook dubbele concepten en afgebroken acties direct herkennen.
        $ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM $wpdb->posts WHERE post_type = %s AND (post_name = %s OR post_title = %s) LIMIT 2", $type, $slug, $titel ) );
        if ( $wpdb->last_error || count( $ids ) > 1 || ( $id && (int) ( $ids[0] ?? 0 ) !== $id ) ) {
            throw new RuntimeException();
        }
        if ( ! $ids ) {
            return null;
        }
        if ( ! $id && ( $pagina ? 'concept' : 'bewaar' ) !== $rij['busy'] ) {
            throw new RuntimeException();
        }
        $post = get_post( (int) $ids[0] );
        if ( ! $post || $post->post_type !== $type || $post->post_name !== $slug || $post->post_title !== $titel
            || get_current_user_id() !== (int) $post->post_author || ! current_user_can( 'edit_post', $post->ID )
            || '' !== $post->post_excerpt || '' !== $post->post_password || 0 !== (int) $post->post_parent
            || ( $pagina && ( 'draft' !== $post->post_status || '' !== $post->post_content ) ) ) {
            throw new RuntimeException();
        }
        return $post;
    }

    /** De exacte instellingen van het enige toegestane signaal. */
    private static function opties() {
        return array(
            'language'                   => 'php',
            'linking'                    => 'external',
            'type'                       => 'none',
            'side'                       => 'sitewide',
            'execution_method'           => 'on_page_load',
            'secure_url_token'           => '',
            'execution_location_type'    => 'hook',
            'execution_location'         => 'plugins_loaded',
            'execution_location_details' => 'everywhere',
            'conditionals'               => array(),
            'priority'                   => 10,
            'compile_scss'               => 'no',
        );
    }

    /**
     * Controleer database, bestand, eigen SHA-256, ASE-vingerafdruk en actieve lijst.
     *
     * @param WP_Post|null $post Het geregistreerde proefobject.
     * @throws RuntimeException Bij een afwijkende of onzekere uitkomst.
     */
    private static function controle( $post ) {
        if ( ! $post ) {
            return 'absent';
        }
        $id      = (int) $post->ID;
        $pad     = sfp_page_config_snippets_bestand( $id, 'php' );
        $actief  = get_post_meta( $id, '_active', true );
        $inhoud  = self::bron();
        $boom    = sfp_page_config_snippets_boom();
        $opties  = get_post_meta( $id, 'options', true );
        $asehash = get_post_meta( $id, '_csm_php_validated_file_hash', true );
        if ( 'publish' !== $post->post_status || $post->post_content !== $inhoud
            || ! in_array( $actief, array( 'yes', 'no' ), true ) || ( 'yes' === $actief ) !== isset( $boom[ $id ] )
            || self::opties() !== $opties || ! is_file( $pad ) || is_link( $pad ) || ! is_readable( $pad )
            || hash( 'sha256', $inhoud ) !== hash_file( 'sha256', $pad ) || md5( $inhoud ) !== $asehash ) {
            throw new RuntimeException();
        }
        return 'yes' === $actief ? 'active' : 'inactive';
    }

    /**
     * Alleen controleerbare feiten teruggeven. Geen publicatie- of media-adres.
     *
     * @param array $rij Huidige registratie.
     */
    private static function stand( $rij ) {
        $pagina                = self::object( $rij, true );
        $ase                   = self::object( $rij, false );
        $staat                 = array(
            'site_url'        => self::SITE,
            'reference'       => self::REF,
            'version'         => SFP_PAGE_CONFIG_VERSION,
            'snippet_version' => self::VERSIE,
            'snippet_sha256'  => hash( 'sha256', self::bron() ),
            'page_id'         => (int) ( $pagina->ID ?? 0 ),
            'page_status'     => $pagina ? 'draft' : 'absent',
            'snippet_id'      => (int) ( $ase->ID ?? 0 ),
            'snippet_status'  => self::controle( $ase ),
        );
        $staat['version_hash'] = hash( 'sha256', wp_json_encode( array( $staat, $pagina->post_modified_gmt ?? '', $ase->post_modified_gmt ?? '', $rij['last'] ) ) );
        $staat['busy']         = '' !== $rij['busy'];
        $staat['action']       = $rij['pending']['target']['action'] ?? $rij['busy'];
        $staat['object_id']    = $rij['pending']['target']['object_id'] ?? 0;
        $staat['proposal_id']  = $rij['pending']['id'] ?? '';
        $staat['expires_at']   = $rij['pending']['expires'] ?? 0;
        $staat['approved']     = ! empty( $rij['pending']['approved'] ) && time() < $staat['expires_at'];
        $staat['loaded']       = did_action( 'sfp_dga_proef_b_20270101_geladen' ) > 0;
        return $staat;
    }


    /**
     * Lege eerste insert. De proefreferentie is ook bij uitval voor de tweede schrijfstap vindbaar.
     *
     * @param bool $pagina Alleen het gekozen posttype.
     * @throws RuntimeException Bij een afwijkende of onzekere uitkomst.
     */
    private static function maak( $pagina ) {
        $velden = array(
            'post_type'      => $pagina ? 'page' : 'asenha_code_snippet',
            'post_status'    => 'draft',
            'post_author'    => get_current_user_id(),
            'post_title'     => $pagina ? self::TITEL : self::SNIPPET,
            'post_name'      => $pagina ? self::REF : self::REF . '-ase',
            'post_content'   => '',
            'post_excerpt'   => '',
            'post_password'  => '',
            'post_parent'    => 0,
            'comment_status' => 'closed',
            'ping_status'    => 'closed',
        );
        if ( ! $pagina ) {
            $velden['meta_input'] = array( '_active' => 'no' );
        }
        $id = wp_insert_post( wp_slash( $velden ), true );
        if ( is_wp_error( $id ) || ! $id ) {
            throw new RuntimeException();
        }
        return (int) $id;
    }

    /**
     * De server kiest de inhoud. Publiceren betreft alleen het interne ASE-posttype.
     *
     * @param string $actie Reeds goedgekeurde actie.
     * @param array  $rij Geclaimd voorstel.
     * @throws RuntimeException Bij een afwijkende of onzekere uitkomst.
     */
    private static function wijzig( $actie, $rij ) {
        if ( 'concept' === $actie ) {
            $rij['page'] = self::maak( true );
        } elseif ( 'bewaar' === $actie ) {
            $id   = self::maak( false );
            $post = self::object( $rij, false );
            if ( ! $post || $id !== (int) $post->ID || 'draft' !== $post->post_status || '' !== $post->post_content
                || 'no' !== get_post_meta( $id, '_active', true ) || file_exists( sfp_page_config_snippets_bestand( $id, 'php' ) )
                || is_link( sfp_page_config_snippets_bestand( $id, 'php' ) ) ) {
                throw new RuntimeException();
            }
            $uit = sfp_page_config_snippets_bewaar(
                $id,
                array(
                    'status' => 'publish',
                    'actief' => false,
                    'code'   => self::bron(),
                )
            );
            if ( $id !== $uit ) {
                throw new RuntimeException();
            }
            $rij['snippet'] = $id;
        } elseif ( in_array( $actie, array( 'activeer', 'stop' ), true ) ) {
            if ( true !== sfp_page_config_snippets_schakel( $rij['snippet'], 'activeer' === $actie ) ) {
                throw new RuntimeException();
            }
        } else {
            throw new RuntimeException();
        }
        $na = self::stand( $rij );
        if ( 'draft' !== $na['page_status'] || $rij['page'] !== $na['page_id'] || $rij['snippet'] !== $na['snippet_id']
            || ( 'concept' !== $actie && ( 'activeer' === $actie ? 'active' : 'inactive' ) !== $na['snippet_status'] ) ) {
            throw new RuntimeException();
        }
        return $rij;
    }

    /**
     * De bevestiging geldt alleen voor deze identiteit, toestand en bewerking.
     *
     * @param array $invoer Exacte invoervelden zonder voorstelnummer.
     * @param int   $actor Aangemelde aanvrager.
     */
    private static function afdruk( $invoer, $actor ) {
        ksort( $invoer );
        return hash( 'sha256', wp_json_encode( array( $actor, $invoer ) ) );
    }

    /**
     * Valideer een overgang opnieuw na het claimen, direct voor de wijziging.
     *
     * @param array $invoer Verwachting van de aanvrager.
     * @param array $stand Vers teruggelezen toestand.
     */
    private static function past( $invoer, $stand ) {
        if ( SFP_PAGE_CONFIG_VERSION !== $invoer['expected_version'] || $stand['version_hash'] !== $invoer['expected_hash']
            || $stand['snippet_sha256'] !== $invoer['snippet_sha256'] || ! is_int( $invoer['object_id'] ) ) {
            return false;
        }
        switch ( $invoer['action'] ) {
            case 'concept':
                return 0 === $invoer['object_id'] && ! $stand['page_id'] && ! $stand['snippet_id'];
            case 'bewaar':
                return 0 === $invoer['object_id'] && $stand['page_id'] && ! $stand['snippet_id'] && ! $stand['loaded'];
            case 'activeer':
                return $stand['page_id'] && $invoer['object_id'] === $stand['snippet_id'] && 'inactive' === $stand['snippet_status'] && ! $stand['loaded'];
            case 'stop':
                return $stand['page_id'] && $invoer['object_id'] === $stand['snippet_id'] && 'active' === $stand['snippet_status'];
            default:
                return false;
        }
    }

    /**
     * Verbruik het voorstel vóór het eerste effect. Na uitval blijft het
     * register bezet tot onafhankelijke controle. Voer nooit blind opnieuw uit.
     *
     * @param string $taak Vaste naam van de ability.
     * @param array  $invoer Schema van de geregistreerde ability.
     */
    private static function verzoek( $taak, $invoer ) {
        try {
            if ( ! self::mag() || self::SITE !== $invoer['expected_site_url'] || self::REF !== $invoer['reference'] ) {
                return self::fout();
            }
            $pdf = str_starts_with( $taak, 'pdf-' );
            if ( $pdf ) {
                $taak = substr( $taak, 4 );
            }
            $rij   = self::lees();
            $stand = $pdf ? self::pdf_stand( $rij ) : self::stand( $rij );
            if ( 'status' === $taak ) {
                return $stand;
            }
            if ( ! isset( ( $pdf ? self::PDF_ACTIES : self::ACTIES )[ $invoer['action'] ] ) ) {
                return self::fout();
            }
            if ( $pdf && 'uitvoeren' === $taak && ! is_string( $invoer['pdf_base64'] ) ) {
                return self::fout();
            }
            $data = $invoer['pdf_base64'] ?? '';
            unset( $invoer['pdf_base64'] );
            $id = $invoer['proposal_id'] ?? '';
            unset( $invoer['proposal_id'] );
            $hash = self::afdruk( $invoer, get_current_user_id() );
            $plan = $rij['pending'];
            if ( ! is_string( $id ) ) {
                return self::fout();
            }
            if ( 'uitvoeren' === $taak && 'concept' === $invoer['action'] && $stand['page_id']
                && hash( 'sha256', $hash . '|' . $id ) === $rij['creation'] ) {
                return $stand;
            }
            if ( $stand['busy'] || ( $pdf ? ! self::pdf_past( $invoer, $stand, $rij ) : ! self::past( $invoer, $stand ) ) ) {
                return self::fout();
            }
            $nieuw = $rij;
            if ( 'voorstel' === $taak ) {
                if ( $plan && time() < $plan['expires'] ) {
                    return $hash === $plan['hash'] ? $stand : self::fout();
                }
                $nieuw['pending'] = array(
                    'id'       => wp_generate_uuid4(),
                    'expires'  => time() + 300,
                    'actor'    => get_current_user_id(),
                    'hash'     => $hash,
                    'target'   => $invoer,
                    'approved' => 0,
                );
                $nieuw            = self::schrijf( $rij, $nieuw );
                return $pdf ? self::pdf_stand( $nieuw ) : self::stand( $nieuw );
            }
            if ( 'uitvoeren' !== $taak || ! $plan || ! $stand['approved'] || $plan['id'] !== $id || $plan['hash'] !== $hash || self::afdruk( $plan['target'], $plan['actor'] ) !== $hash
                || get_current_user_id() !== $plan['actor'] || $plan['approved'] === $plan['actor']
                || ! user_can( $plan['approved'], 'install_plugins' ) || ! user_can( $plan['approved'], 'manage_options' ) || ! user_can( $plan['approved'], 'edit_pages' ) ) {
                return self::fout();
            }
            $nieuw['pending'] = array();
            if ( $pdf ) {
                $nieuw['last'] = hash( 'sha256', $hash . '|' . $id );
                return self::pdf_wijzig( $rij, $nieuw, $invoer, $data );
            }
            $nieuw['busy'] = $invoer['action'];
            if ( 'concept' === $invoer['action'] ) {
                // Alleen de oorspronkelijke aanvraag mag na een onderbreking hetzelfde ID teruglezen.
                $nieuw['creation'] = hash( 'sha256', $hash . '|' . $id );
            }
            $claim = self::schrijf( $rij, $nieuw );
            if ( ! self::mag() || ! self::past( $invoer, self::stand( $claim ) ) || time() >= $plan['expires'] ) {
                return self::fout();
            }
            $na         = self::wijzig( $invoer['action'], $claim );
            $na['busy'] = '';
            $na['last'] = hash( 'sha256', $hash . '|' . $id );
            self::schrijf( $claim, $na );
            return self::stand( self::lees() );
        } catch ( Throwable $fout ) {
            return self::fout();
        }
    }


    /** De service-identiteit en applicatiewachtwoorden kunnen nooit goedkeuren. */
    private static function beheerder() {
        $user = wp_get_current_user();
        return self::domein() && is_admin() && is_user_logged_in()
            && 'chatgpt-api' !== $user->user_login && in_array( 'administrator', (array) $user->roles, true )
            && current_user_can( 'manage_options' ) && current_user_can( 'edit_pages' ) && current_user_can( 'install_plugins' )
            && get_current_user_id() > 0 && wp_validate_auth_cookie( '', 'logged_in' ) === get_current_user_id();
    }

    /**
     * Het nummer is een openbare correlatiecode. Het bewijst zelf geen akkoord.
     *
     * @param string $id Nummer van het getoonde voorstel.
     */
    private static function bevestig( $id ) {
        try {
            return self::zonder_argumenten( static fn() => self::bevestig_plan( $id ) );
        } catch ( Throwable $fout ) {
            return false;
        }
    }

    /**
     * Bevestig alleen de actuele inhoud binnen de afgesproken termijn.
     *
     * @param string $id Voorstelnummer.
     */
    private static function bevestig_plan( $id ) {
        if ( ! self::beheerder() ) {
            return false;
        }
        $rij  = self::lees();
        $plan = $rij['pending'];
        if ( $rij['busy'] || ! $plan || $plan['id'] !== $id || $plan['approved'] || get_current_user_id() === $plan['actor']
            || SFP_PAGE_CONFIG_VERSION !== $plan['target']['expected_version'] || self::SITE !== $plan['target']['expected_site_url']
            || self::REF !== $plan['target']['reference'] || hash( 'sha256', self::bron() ) !== $plan['target']['snippet_sha256']
            || self::afdruk( $plan['target'], $plan['actor'] ) !== $plan['hash']
            || time() >= $plan['expires'] ) {
            return false;
        }
        $nieuw                        = $rij;
        $nieuw['pending']['approved'] = get_current_user_id();
        self::schrijf( $rij, $nieuw );
        return true;
    }

    /** Geen pagina voor andere labels, gewone bezoekers of de servicegebruiker. */
    public static function menu() {
        if ( self::beheerder() ) {
            add_management_page( 'Besloten DGA-proef', 'Besloten DGA-proef', 'manage_options', 'sfp-dga-proef', array( __CLASS__, 'scherm' ) );
        }
    }

    /** Toon de volledige afbakening zonder uitvoerbare invoer of klantgegevens. */
    public static function scherm() {
        if ( ! self::beheerder() ) {
            return;
        }
        echo '<div class="wrap"><h1>Besloten DGA-proef</h1>';
        try {
            $rij  = self::zonder_argumenten( static fn() => self::lees() );
            $plan = $rij['pending'];
            if ( $rij['busy'] ) {
                echo '<p>Controleer eerst de vorige uitvoering. Start geen nieuwe poging.</p>';
            } elseif ( ! $plan || time() >= $plan['expires'] ) {
                echo '<p>Er is geen geldig voorstel.</p>';
            } elseif ( $plan['approved'] ) {
                echo '<p>Je hebt het voorstel bevestigd. De koppeling moet de uitvoering nog controleren.</p>';
            } else {
                $doel = $plan['target'];
                $pdf  = isset( self::PDF_ACTIES[ $doel['action'] ] );
                echo '<h2>' . esc_html( ( self::ACTIES + self::PDF_ACTIES )[ $doel['action'] ] ) . '</h2>';
                echo '<p>' . esc_html( ( $pdf ? 'DGA' : self::SITE ) . ' • ' . self::REF . ' • ' . $plan['id'] ) . '</p>';
                if ( $pdf ) {
                    if ( str_ends_with( $doel['action'], '-start' ) ) {
                        $document = self::pdf_vast()[ strtoupper( substr( $doel['action'], 4, 2 ) ) ];
                        echo '<p>Alleen deze fictieve offerte. Een gast kan de code één keer inwisselen. Het recht eindigt uiterlijk vijf minuten na uitvoering.</p>';
                        echo '<p>Proef-pdf van ' . esc_html( (string) $document[0] ) . ' bytes met SHA-256 <code>' . esc_html( $document[1] ) . '</code></p>';
                    } else {
                        echo '<p>Bij uitvoering vervalt de toegang direct en worden de pdf en de sessie uit het proefregister gewist. De andere offerte blijft ongemoeid.</p>';
                    }
                    echo '<p>Het ASE-signaal blijft uit.</p>';
                }
                echo '<p>Geldig tot ' . esc_html( wp_date( 'd-m-Y H:i:s T', $plan['expires'] ) ) . '. Eén wijziging door chatgpt-api.</p>';
                echo '<p>Object ' . esc_html( $doel['object_id'] ? (string) $doel['object_id'] : 'nieuw' ) . ' • Page Config ' . esc_html( $doel['expected_version'] ) . '</p>';
                echo '<p>Verwachte toestand <code>' . esc_html( $doel['expected_hash'] ) . '</code></p>';
                echo '<p>ASE ' . esc_html( self::VERSIE ) . ' <code>' . esc_html( $doel['snippet_sha256'] ) . '</code></p>';
                echo '<p>Het concept blijft leeg. Het controlesignaal geeft geen toegang tot bestanden.</p>';
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
                wp_nonce_field( 'sfp_dga_proef_' . $plan['id'] );
                echo '<input type="hidden" name="action" value="sfp_dga_akkoord">';
                echo '<input type="hidden" name="proposal_id" value="' . esc_attr( $plan['id'] ) . '">';
                submit_button( 'Bevestig alleen deze wijziging' );
                echo '</form>';
            }
        } catch ( Throwable $fout ) {
            echo '<p>Het voorstel is niet controleerbaar.</p>';
        }
        echo '</div>';
    }

    /** Alleen een interactief aangemelde beheerder met het getoonde formulier. */
    public static function akkoord() {
        if ( ! self::beheerder() || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
            wp_die( 'Geen toegang.', '', array( 'response' => 403 ) );
        }
        $id = isset( $_POST['proposal_id'] ) ? sanitize_text_field( wp_unslash( $_POST['proposal_id'] ) ) : '';
        check_admin_referer( 'sfp_dga_proef_' . $id );
        if ( ! self::bevestig( $id ) ) {
            wp_die( 'Dit voorstel kan niet worden bevestigd.', '', array( 'response' => 409 ) );
        }
        wp_safe_redirect( admin_url( 'tools.php?page=sfp-dga-proef' ) );
        exit;
    }
}

SFP_DGA_Proef::start();
