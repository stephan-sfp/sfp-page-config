<?php
/**
 * SFP Page Config - Vormen: artikel, pijler, begrip en tool
 *
 * De vorm volgt het berichttype (besluit Stephan 18-10-2026): een bericht is
 * een artikel, een begrip is een begrip, een tool een tool. Een pijler is
 * sinds 3.33.0 een pagina (besluit Stephan 8-11-2026: een pijler is
 * universeler dan een blogbericht); bij berichten is de pijler niet meer te
 * kiezen. Dit bestand regelt wat de vormen delen en de pijler:
 *
 *   - de gegevens per pagina of bericht (vorm, gids van, zelftest, en bij
 *     begrippen en tools: hoort bij de pijler);
 *   - welke categorie welke gids heeft;
 *   - het adres: de pijler houdt het adres van zijn pagina; links naar de
 *     categorie (kruimelpad, categorielinks) gaan naar de pijler, het
 *     archief van de categorie blijft bestaan (besluit Stephan 8-11-2026);
 *   - de kaart In this guide, de gegevens voor Google en de controle.
 *
 * De pijler staat aan per site (onderdeel Pijler, standaard uit) en werkt
 * alleen met de artikelopmaak aan.
 *
 * @package SFP_Page_Config
 * @since   3.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
=========================================================================
 * De vorm van een bericht
 * ====================================================================== */

/**
 * Staat de pijler aan op deze site?
 *
 * @return bool
 */
function sfp_page_config_pijler_aan() {
    return function_exists( 'sfp_page_config_onderdeel_aan' )
        && sfp_page_config_onderdeel_aan( 'pijler' )
        && function_exists( 'sfp_page_config_artikel_aan' )
        && sfp_page_config_artikel_aan();
}

/**
 * De vorm van een bericht: artikel, pijler, begrip, tool of '' (geen vorm).
 *
 * @param  WP_Post|int|null $post Bericht.
 * @return string
 */
function sfp_page_config_vorm( $post ) {
    $post = get_post( $post );
    if ( ! $post ) {
        return '';
    }
    switch ( $post->post_type ) {
        case 'post':
            return 'artikel';
        case 'page':
            return ( sfp_page_config_pijler_aan() && 'pijler' === get_post_meta( $post->ID, 'sfp_vorm', true ) ) ? 'pijler' : '';
        case 'begrippen':
            return 'begrip';
        case 'tool':
            return 'tool';
    }
    return '';
}

/**
 * Is dit een pagina in de vorm Pijler? Dan krijgt hij de artikelopmaak.
 *
 * @param  WP_Post|int|null $post Pagina.
 * @return bool
 */
function sfp_page_config_is_pijlerpagina( $post ) {
    $post = get_post( $post );
    return $post && 'page' === $post->post_type && 'pijler' === sfp_page_config_vorm( $post );
}

add_action( 'init', 'sfp_page_config_vormen_meta', 12 );

/**
 * Registreer de gegevens per bericht voor het paneel Deze pagina en REST.
 */
function sfp_page_config_vormen_meta() {
    $mag = function ( $toegestaan, $sleutel, $post_id ) {
        return current_user_can( 'edit_post', $post_id );
    };

    // Sinds 3.33.0 op pagina's: een pijler is een pagina.
    register_post_meta(
        'page',
        'sfp_vorm',
        array(
            'type'              => 'string',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => function ( $waarde ) {
                return 'pijler' === $waarde ? 'pijler' : '';
            },
            'auth_callback'     => $mag,
            'revisions_enabled' => true,
        )
    );
    // De zelftest van een pijler (sinds 3.6.0-beta.5): een test uit het
    // onderdeel Zelftest. Leeg: de test van de site; '-': geen zelftest.
    register_post_meta(
        'page',
        'sfp_zelftest',
        array(
            'type'              => 'string',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => function ( $waarde ) {
                $waarde = (string) $waarde;
                return '-' === $waarde ? '-' : ( function_exists( 'sfp_zelftest_naam' ) ? sfp_zelftest_naam( $waarde ) : '' );
            },
            'auth_callback'     => $mag,
        )
    );
    register_post_meta(
        'page',
        'sfp_gids_van',
        array(
            'type'              => 'integer',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => 'absint',
            'auth_callback'     => $mag,
        )
    );
    foreach ( array( 'begrippen', 'tool' ) as $type ) {
        register_post_meta(
            $type,
            'sfp_pijler',
            array(
                'type'              => 'integer',
                'single'            => true,
                'show_in_rest'      => true,
                'sanitize_callback' => 'absint',
                'auth_callback'     => $mag,
            )
        );
    }
}

/*
=========================================================================
 * Welke categorie welke gids heeft
 * ====================================================================== */

/**
 * De categorie waarvan een pijler de gids is: de gekozen categorie. Een
 * pagina heeft geen eigen categorie, dus zonder keuze is er geen.
 *
 * @param  WP_Post|int $post Pagina.
 * @return WP_Term|null
 */
function sfp_page_config_gids_term( $post ) {
    $post = get_post( $post );
    if ( ! $post ) {
        return null;
    }
    $gekozen = (int) get_post_meta( $post->ID, 'sfp_gids_van', true );
    if ( $gekozen ) {
        $term = get_term( $gekozen, 'category' );
        if ( $term && ! is_wp_error( $term ) ) {
            return $term;
        }
    }
    return null;
}

/**
 * Alle gidsen van de site: categorie => bericht. Bij twee gidsen voor één
 * categorie telt de oudste; de controle meldt de andere.
 *
 * @param  bool $vers True om de opgeslagen lijst over te slaan.
 * @return array<int, int>
 */
function sfp_page_config_gidsen( $vers = false ) {
    static $geheugen = null;
    static $stand    = -1;
    if ( ! sfp_page_config_pijler_aan() ) {
        return array();
    }
    $nu = isset( $GLOBALS['sfp_page_config_gidsen_stand'] ) ? (int) $GLOBALS['sfp_page_config_gidsen_stand'] : 0;
    if ( null !== $geheugen && ! $vers && $stand === $nu ) {
        return $geheugen;
    }
    $stand      = $nu;
    $opgeslagen = $vers ? false : get_transient( 'sfp_pc_gidsen' );
    if ( is_array( $opgeslagen ) ) {
        $geheugen = $opgeslagen;
        return $geheugen;
    }
    $ids   = get_posts(
        array(
            'post_type'        => 'page',
            'post_status'      => 'publish',
            'posts_per_page'   => 200,
            'fields'           => 'ids',
            'orderby'          => 'date',
            'order'            => 'ASC',
            'meta_key'         => 'sfp_vorm', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- kleine set, een uur bewaard.
            'meta_value'       => 'pijler', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
            'suppress_filters' => true,
            'no_found_rows'    => true,
        )
    );
    $kaart = array();
    foreach ( $ids as $id ) {
        $term = sfp_page_config_gids_term( $id );
        if ( $term && ! isset( $kaart[ (int) $term->term_id ] ) ) {
            $kaart[ (int) $term->term_id ] = (int) $id;
        }
    }
    set_transient( 'sfp_pc_gidsen', $kaart, HOUR_IN_SECONDS );
    $geheugen = $kaart;
    return $geheugen;
}

/**
 * De gids van een categorie.
 *
 * @param  int $term_id Categorie.
 * @return int Bericht, of 0.
 */
function sfp_page_config_gids_van_term( $term_id ) {
    $gidsen = sfp_page_config_gidsen();
    return isset( $gidsen[ (int) $term_id ] ) ? (int) $gidsen[ (int) $term_id ] : 0;
}

/**
 * Is dit bericht de gids van een categorie? Geeft die categorie.
 *
 * @param  WP_Post|int $post Pagina.
 * @return WP_Term|null
 */
function sfp_page_config_is_gids( $post ) {
    $post = get_post( $post );
    if ( ! $post || 'page' !== $post->post_type ) {
        return null;
    }
    // Een pijler die nog niet gepubliceerd is (concept, voorbeeldlink): toon
    // hem zoals hij wordt, met de kaart van zijn categorie. Het adres en de
    // verwijzingen gelden pas na publiceren.
    if ( 'publish' !== $post->post_status ) {
        return 'pijler' === sfp_page_config_vorm( $post ) ? sfp_page_config_gids_term( $post ) : null;
    }
    $term_id = array_search( (int) $post->ID, sfp_page_config_gidsen(), true );
    if ( false === $term_id ) {
        return null;
    }
    $term = get_term( (int) $term_id, 'category' );
    return ( $term && ! is_wp_error( $term ) ) ? $term : null;
}

/**
 * Wis de opgeslagen lijst met gidsen.
 */
function sfp_page_config_gidsen_wis() {
    delete_transient( 'sfp_pc_gidsen' );
    $GLOBALS['sfp_page_config_gidsen_stand'] = ( isset( $GLOBALS['sfp_page_config_gidsen_stand'] ) ? (int) $GLOBALS['sfp_page_config_gidsen_stand'] : 0 ) + 1; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- prefix staat erin.
}
add_action( 'save_post_page', 'sfp_page_config_gidsen_wis' );
add_action( 'deleted_post', 'sfp_page_config_gidsen_wis' );
add_action( 'trashed_post', 'sfp_page_config_gidsen_wis' );
add_action( 'untrashed_post', 'sfp_page_config_gidsen_wis' );
add_action( 'edited_category', 'sfp_page_config_gidsen_wis' );
add_action( 'delete_category', 'sfp_page_config_gidsen_wis' );
add_action( 'update_option_sfp_settings', 'sfp_page_config_gidsen_wis' );
add_action( 'added_post_meta', 'sfp_page_config_gidsen_meta_wis', 10, 3 );
add_action( 'updated_post_meta', 'sfp_page_config_gidsen_meta_wis', 10, 3 );
add_action( 'deleted_post_meta', 'sfp_page_config_gidsen_meta_wis', 10, 3 );

/**
 * Wis de lijst als de vorm of de categorie van een gids verandert. De
 * editor bewaart de gegevens na save_post, dus save_post alleen is niet
 * genoeg.
 *
 * @param  int|int[] $meta_id  Niet gebruikt.
 * @param  int       $post_id  Bericht.
 * @param  string    $sleutel  Meta-sleutel.
 */
function sfp_page_config_gidsen_meta_wis( $meta_id, $post_id, $sleutel ) {
    if ( in_array( $sleutel, array( 'sfp_vorm', 'sfp_gids_van' ), true ) ) {
        sfp_page_config_gidsen_wis();
    }
}

/*
=========================================================================
 * Het adres van de pijler
 * ====================================================================== */

add_filter( 'term_link', 'sfp_page_config_gids_categorie_link', 20, 3 );

/**
 * Links naar een categorie met een pijler gaan naar de pijler: het
 * kruimelpad, de categorielinks en de regel boven de titel (besluit Stephan
 * 8-11-2026). De pijler houdt het adres van zijn pagina; het archief van de
 * categorie blijft op zijn eigen adres bestaan.
 *
 * Tot 3.33.0 kreeg een pijlerbericht het adres van zijn categorie. Op DPS
 * zette een snippet dat adres op /spreekangst/, het adres van een pagina:
 * zo gaf de pijler op 7-11-2026 een 404.
 *
 * @param  string  $url      Adres.
 * @param  WP_Term $term     Term.
 * @param  string  $taxonomy Taxonomie.
 * @return string
 */
function sfp_page_config_gids_categorie_link( $url, $term, $taxonomy ) {
    if ( 'category' !== $taxonomy || ! $term instanceof WP_Term || ! sfp_page_config_pijler_aan() ) {
        return $url;
    }
    $gids = sfp_page_config_gids_van_term( $term->term_id );
    if ( ! $gids || 'publish' !== get_post_status( $gids ) ) {
        return $url;
    }
    $link = get_permalink( $gids );
    return $link ? $link : $url;
}

/**
 * Het adres van het archief van een categorie, ook als die een pijler heeft
 * (de link van de categorie gaat dan naar de pijler).
 *
 * @param  WP_Term $term Categorie.
 * @return string
 */
function sfp_page_config_categorie_archief_url( $term ) {
    remove_filter( 'term_link', 'sfp_page_config_gids_categorie_link', 20 );
    $url = get_term_link( $term );
    add_filter( 'term_link', 'sfp_page_config_gids_categorie_link', 20, 3 );
    return is_wp_error( $url ) ? '' : $url;
}

/*
=========================================================================
 * Wat bij een pijler hoort
 * ====================================================================== */

/**
 * De artikelen van een categorie, in de volgorde van de
 * kaart: eerst wat de gids zelf noemt, in die volgorde; daarna de rest,
 * nieuwste eerst.
 *
 * @param  WP_Term $term     Categorie.
 * @param  WP_Post $gids     De gids (om zijn links te lezen), of null.
 * @param  bool    $diep     Ook de artikelen in subcategorieën.
 * @return WP_Post[]
 */
function sfp_page_config_pijler_artikelen( $term, $gids = null, $diep = false ) {
    // Een pijler is een pagina en staat dus nooit tussen de berichten.
    $posts = get_posts(
        array(
            'post_type'        => 'post',
            'post_status'      => 'publish',
            'posts_per_page'   => 300,
            'orderby'          => 'date',
            'order'            => 'DESC',
            'no_found_rows'    => true,
            'suppress_filters' => false,
            'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
                array(
                    'taxonomy'         => 'category',
                    'field'            => 'term_id',
                    'terms'            => (int) $term->term_id,
                    'include_children' => (bool) $diep,
                ),
            ),
        )
    );
    if ( ! $gids || ! $posts ) {
        return $posts;
    }
    // Volgorde uit de tekst van de gids: links en blokken Lees ook, zoals ze in de tekst staan.
    $volgorde = array();
    foreach ( parse_blocks( (string) $gids->post_content ) as $blok ) {
        sfp_page_config_pijler_lees_ook_ids( $blok, $volgorde );
    }
    if ( ! $volgorde ) {
        return $posts;
    }
    $eerst = array();
    $rest  = array();
    $plek  = array_flip( $volgorde );
    foreach ( $posts as $p ) {
        if ( isset( $plek[ (int) $p->ID ] ) ) {
            $eerst[ $plek[ (int) $p->ID ] ] = $p;
        } else {
            $rest[] = $p;
        }
    }
    ksort( $eerst );
    return array_merge( array_values( $eerst ), $rest );
}

/**
 * Lees de artikelen waar een blok naar verwijst, in de volgorde van de
 * tekst: gewone links en het blok Lees ook.
 *
 * @param array $blok     Blok.
 * @param int[] $volgorde Lijst om aan te vullen.
 */
function sfp_page_config_pijler_lees_ook_ids( $blok, array &$volgorde ) {
    $voeg = function ( $id ) use ( &$volgorde ) {
        $id = (int) $id;
        if ( $id && ! in_array( $id, $volgorde, true ) ) {
            $volgorde[] = $id;
        }
    };
    if ( 'sfp/lees-ook' === $blok['blockName'] && ! empty( $blok['attrs']['postId'] ) ) {
        $voeg( $blok['attrs']['postId'] );
    }
    $eigen = isset( $blok['innerHTML'] ) ? (string) $blok['innerHTML'] : '';
    if ( ! empty( $blok['innerBlocks'] ) ) {
        // Tekst van het blok zelf en de binnenblokken in volgorde.
        $stukken = isset( $blok['innerContent'] ) ? $blok['innerContent'] : array( $eigen );
        $binnen  = $blok['innerBlocks'];
        $i       = 0;
        foreach ( $stukken as $stuk ) {
            if ( null === $stuk ) {
                if ( isset( $binnen[ $i ] ) ) {
                    sfp_page_config_pijler_lees_ook_ids( $binnen[ $i ], $volgorde );
                }
                ++$i;
                continue;
            }
            sfp_page_config_pijler_links_ids( (string) $stuk, $voeg );
        }
        return;
    }
    sfp_page_config_pijler_links_ids( $eigen, $voeg );
}

/**
 * Lees de berichten waar de links in een stuk HTML naartoe gaan.
 *
 * @param string   $html HTML.
 * @param callable $voeg Wordt aangeroepen met elk bericht.
 */
function sfp_page_config_pijler_links_ids( $html, $voeg ) {
    if ( false === stripos( $html, 'href' ) || ! preg_match_all( '#<a\s[^>]*href=(["\'])(.*?)\1#i', $html, $links ) ) {
        return;
    }
    foreach ( $links[2] as $href ) {
        $voeg( url_to_postid( html_entity_decode( $href ) ) );
    }
}

/**
 * De begrippen die bij een pijler horen, op alfabet.
 *
 * @param  int $term_id Categorie.
 * @return WP_Post[]
 */
function sfp_page_config_pijler_begrippen( $term_id ) {
    if ( ! post_type_exists( 'begrippen' ) ) {
        return array();
    }
    return get_posts(
        array(
            'post_type'        => 'begrippen',
            'post_status'      => 'publish',
            'posts_per_page'   => 500,
            'orderby'          => 'title',
            'order'            => 'ASC',
            'no_found_rows'    => true,
            'suppress_filters' => false,
            'meta_key'         => 'sfp_pijler', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
            'meta_value'       => (int) $term_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
        )
    );
}

/**
 * Link naar de woordenlijst van een pijler: het archief van de begrippen,
 * gefilterd op de pijler.
 *
 * @param  WP_Term $term Categorie.
 * @return string
 */
function sfp_page_config_pijler_woordenlijst_url( $term ) {
    $archief = post_type_exists( 'begrippen' ) ? get_post_type_archive_link( 'begrippen' ) : '';
    return $archief ? add_query_arg( 'pijler', $term->slug, $archief ) : '';
}

add_action( 'pre_get_posts', 'sfp_page_config_woordenlijst_filter' );

/**
 * Het archief van de begrippen met ?pijler=<slug> toont alleen de begrippen
 * van die pijler.
 *
 * @param WP_Query $query Query.
 */
function sfp_page_config_woordenlijst_filter( $query ) {
    if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'begrippen' ) || empty( $_GET['pijler'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- alleen lezen.
        return;
    }
    $term = get_term_by( 'slug', sanitize_title( wp_unslash( $_GET['pijler'] ) ), 'category' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( ! $term ) {
        return;
    }
    $query->set( 'meta_key', 'sfp_pijler' );
    $query->set( 'meta_value', (int) $term->term_id );
    $query->set( 'orderby', 'title' );
    $query->set( 'order', 'ASC' );
}

/**
 * De zelftest van een pijler: de oproep uit het onderdeel Zelftest (dezelfde
 * bron als het blok Zelftest-oproep). De zelftest is geen tool.
 *
 * @param  WP_Post|int $post Gids.
 * @param  string      $bron Bronlabel voor de link.
 * @return array|null        Gegevens van sfp_zelftest_cta_gegevens(), of null.
 */
function sfp_page_config_pijler_zelftest( $post, $bron = 'pijler' ) {
    $post = get_post( $post );
    if ( ! $post || ! function_exists( 'sfp_zelftest_cta_gegevens' ) ) {
        return null;
    }
    $keuze = (string) get_post_meta( $post->ID, 'sfp_zelftest', true );
    if ( '-' === $keuze ) {
        return null;
    }
    return sfp_zelftest_cta_gegevens( $keuze, $bron );
}

/*
=========================================================================
 * De kaart In this guide
 * ====================================================================== */

/**
 * Eén artikel in de kaart.
 *
 * @param  WP_Post $p Artikel.
 * @return string
 */
function sfp_page_config_gids_item( $p ) {
    $t     = 'sfp_page_config_artikel_tekst';
    $beeld = get_the_post_thumbnail(
        $p,
        'medium',
        array(
            'loading' => 'lazy',
            'alt'     => '',
            'sizes'   => '(max-width:600px) 45vw, 120px',
        )
    );
    return '<a class="sfp-gids__item" href="' . esc_url( get_permalink( $p ) ) . '">'
        . '<span class="sfp-gids__vlak' . ( '' === $beeld ? ' sfp-gids__vlak--leeg' : '' ) . '" aria-hidden="true">' . $beeld . '</span>'
        . '<span class="sfp-gids__tekst"><b>' . esc_html( wp_strip_all_tags( get_the_title( $p ) ) ) . '</b><em>' . esc_html( sprintf( $t( 'leestijd' ), sfp_page_config_artikel_leestijd( $p->post_content ) ) ) . '</em></span></a>';
}

/**
 * Tel iets met het juiste woord: "1 article", "4 articles".
 *
 * @param  int    $aantal  Aantal.
 * @param  string $sleutel Basis van de sleutel (artikelen, begrippen, gidsen).
 * @return string
 */
function sfp_page_config_gids_tel( $aantal, $sleutel ) {
    return sprintf( sfp_page_config_artikel_tekst( 1 === (int) $aantal ? $sleutel . '_1' : $sleutel ), (int) $aantal );
}

/**
 * De kaart van de pijler.
 *
 * @param  WP_Post $gids De gids.
 * @return string        HTML, of '' als er niets bij de pijler hoort.
 */
function sfp_page_config_gids_kaart( $gids ) {
    $term = sfp_page_config_is_gids( $gids );
    if ( ! $term ) {
        return '';
    }
    $t        = 'sfp_page_config_artikel_tekst';
    $kinderen = get_terms(
        array(
            'taxonomy'   => 'category',
            'parent'     => (int) $term->term_id,
            'hide_empty' => false,
        )
    );
    $groepen  = array();
    if ( is_array( $kinderen ) ) {
        foreach ( $kinderen as $kind ) {
            $kind_gids = sfp_page_config_gids_van_term( $kind->term_id );
            $lijst     = sfp_page_config_pijler_artikelen( $kind, $kind_gids ? get_post( $kind_gids ) : null, true );
            if ( $lijst ) {
                $groepen[] = array( $kind, $lijst );
            }
        }
    }
    $begrippen = sfp_page_config_pijler_begrippen( $term->term_id );
    $knop      = '<button type="button" class="sfp-gids__knop" aria-expanded="false" data-sfp-toon="' . esc_attr( $t( 'toon' ) ) . '" data-sfp-verberg="' . esc_attr( $t( 'verberg' ) ) . '"><span>' . esc_html( $t( 'toon' ) ) . '</span>' . sfp_page_config_artikel_icoon( 'omlaag' ) . '</button>';
    $kop_label = '<span class="sfp-blok-label" id="sfp-gids-kop">' . esc_html( $t( 'in_deze_gids' ) ) . '</span>';

    // Hoofdpijler: per pijler gegroepeerd, hoogstens vier per pijler.
    if ( $groepen ) {
        $totaal = 0;
        $html   = '';
        foreach ( $groepen as $groep ) {
            list( $kind, $lijst ) = $groep;
            $totaal              += count( $lijst );
            $items                = '';
            foreach ( array_slice( $lijst, 0, 4 ) as $p ) {
                $items .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $p ) ) ) . '</a></li>';
            }
            // De kop gaat naar de pijler van de groep (of het archief), de
            // link Alle naar het archief met alle artikelen (sinds 3.33.0).
            $kind_url = get_term_link( $kind );
            $kind_url = is_wp_error( $kind_url ) ? '' : $kind_url;
            $alle_url = sfp_page_config_categorie_archief_url( $kind );
            $html    .= '<div class="sfp-gids__groep">'
                . ( '' !== $kind_url ? '<a class="sfp-pijl" href="' . esc_url( $kind_url ) . '">' . esc_html( $kind->name ) . '</a>' : '<b>' . esc_html( $kind->name ) . '</b>' )
                . '<ul>' . $items . '</ul>'
                . ( count( $lijst ) > 4 && '' !== $alle_url ? '<a class="sfp-gids__alle" href="' . esc_url( $alle_url ) . '">' . esc_html( sprintf( $t( 'alle_in' ), count( $lijst ), $kind->name ) ) . '</a>' : '' )
                . '</div>';
        }
        $tel = sfp_page_config_gids_tel( count( $groepen ), 'n_gidsen' ) . ' • ' . sfp_page_config_gids_tel( $totaal, 'n_artikelen' );
        return '<nav class="sfp-gids sfp-gids--groepen" aria-labelledby="sfp-gids-kop" data-sfp-gids>'
            . '<div class="sfp-gids__kop">' . $kop_label . '<small>' . esc_html( $tel ) . '</small>' . $knop . '</div>'
            . '<div class="sfp-gids__inhoud"><div class="sfp-gids__groepen">' . $html . '</div>' . sfp_page_config_gids_begrippen( $term, $begrippen ) . '</div></nav>'
            . sfp_page_config_gids_zonder_script();
    }

    $artikelen = sfp_page_config_pijler_artikelen( $term, $gids );
    if ( ! $artikelen && ! $begrippen ) {
        return '';
    }
    $tel = array();
    if ( $artikelen ) {
        $tel[] = sfp_page_config_gids_tel( count( $artikelen ), 'n_artikelen' );
    }
    if ( $begrippen ) {
        $tel[] = sfp_page_config_gids_tel( count( $begrippen ), 'n_begrippen' );
    }

    // Tot vier artikelen een raster; vanaf vijf een slider die per vier schuift.
    $slider = count( $artikelen ) > 4;
    $lijst  = '';
    if ( $slider ) {
        $paginas = array_chunk( $artikelen, 4 );
        foreach ( $paginas as $i => $pagina ) {
            $lijst .= '<div class="sfp-gids__pagina" role="group" aria-label="' . esc_attr( sprintf( $t( 'pagina_van' ), $i + 1, count( $paginas ) ) ) . '">';
            foreach ( $pagina as $p ) {
                $lijst .= sfp_page_config_gids_item( $p );
            }
            $lijst .= '</div>';
        }
    } else {
        foreach ( $artikelen as $p ) {
            $lijst .= sfp_page_config_gids_item( $p );
        }
    }
    $pijlen = '';
    if ( $slider ) {
        $pijlen = '<span class="sfp-gids__teller" aria-live="polite">' . esc_html( sprintf( $t( 'pagina_van' ), 1, count( $paginas ) ) ) . '</span>'
            . '<span class="sfp-gids__pijlen"><button type="button" class="sfp-gids__vorige" aria-label="' . esc_attr( $t( 'vorige' ) ) . '" aria-controls="sfp-gids-strook" disabled>' . sfp_page_config_artikel_icoon( 'links' ) . '</button>'
            . '<button type="button" class="sfp-gids__volgende" aria-label="' . esc_attr( $t( 'volgende' ) ) . '" aria-controls="sfp-gids-strook">' . sfp_page_config_artikel_icoon( 'rechts' ) . '</button></span>';
    }
    return '<nav class="sfp-gids' . ( $slider ? ' sfp-gids--slider' : '' ) . '" aria-labelledby="sfp-gids-kop" data-sfp-gids>'
        . '<div class="sfp-gids__kop">' . $kop_label . '<small>' . esc_html( implode( ' • ', $tel ) ) . '</small>' . $pijlen . $knop . '</div>'
        . '<div class="sfp-gids__inhoud">'
        . ( $artikelen ? '<div class="sfp-gids__lijst' . ( $slider ? ' sfp-gids__lijst--slider' : '' ) . '" id="sfp-gids-strook">' . $lijst . '</div>' : '' )
        . sfp_page_config_gids_begrippen( $term, $begrippen )
        . '</div></nav>'
        . sfp_page_config_gids_zonder_script();
}

/**
 * Zonder script blijft de kaart open en verdwijnt de knop Toon.
 *
 * @return string
 */
function sfp_page_config_gids_zonder_script() {
    return '<noscript><style>.sfp-gids .sfp-gids__inhoud{display:grid!important}.sfp-gids .sfp-gids__knop{display:none!important}</style></noscript>';
}

/**
 * De regel met begrippen onder de kaart: hoogstens acht, daarna een link
 * naar de woordenlijst van de pijler.
 *
 * @param  WP_Term   $term      Categorie.
 * @param  WP_Post[] $begrippen Begrippen.
 * @return string
 */
function sfp_page_config_gids_begrippen( $term, array $begrippen ) {
    if ( ! $begrippen ) {
        return '';
    }
    $t     = 'sfp_page_config_artikel_tekst';
    $links = '';
    foreach ( array_slice( $begrippen, 0, 8 ) as $b ) {
        $links .= '<a href="' . esc_url( get_permalink( $b ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $b ) ) ) . '</a>';
    }
    $alle = '';
    if ( count( $begrippen ) > 8 ) {
        $url = sfp_page_config_pijler_woordenlijst_url( $term );
        if ( '' !== $url ) {
            $alle = '<a class="sfp-gids__alle" href="' . esc_url( $url ) . '">' . esc_html( sprintf( $t( 'alle_begrippen' ), count( $begrippen ) ) ) . '</a>';
        }
    }
    return '<p class="sfp-gids__rij"><span class="sfp-blok-label">' . esc_html( $t( 'begrippen' ) ) . '</span>' . $links . $alle . '</p>';
}

/**
 * Zet de kaart direct na de lead: na het eerste stuk lopende tekst, of
 * bovenaan als de tekst niet met een alinea begint.
 *
 * @param  string $html  Getoonde inhoud.
 * @param  string $kaart Kaart.
 * @return string
 */
function sfp_page_config_gids_na_lead( $html, $kaart ) {
    if ( '' === $kaart ) {
        return $html;
    }
    foreach ( sfp_page_config_artikel_bovenlaag( $html ) as $deel ) {
        if ( 'neutraal' === $deel['soort'] ) {
            continue;
        }
        if ( 'tekst' === $deel['soort'] ) {
            return substr( $html, 0, $deel['eind'] ) . $kaart . substr( $html, $deel['eind'] );
        }
        break;
    }
    return $kaart . $html;
}

/*
=========================================================================
 * De promokaart per vorm
 * ====================================================================== */

/**
 * Welke kaart een vorm toont: '' (de kaart van de site), 'tweede' of 'geen'.
 * Een tool toont standaard geen kaart (besluit O9).
 *
 * @param  string $vorm artikel, pijler, begrip of tool.
 * @return string
 */
function sfp_page_config_promo_keuze( $vorm ) {
    $waarde = (string) sfp_page_config_get_setting( 'promo_vorm_' . $vorm, '' );
    if ( '' === $waarde && 'tool' === $vorm ) {
        return 'geen';
    }
    return in_array( $waarde, array( 'tweede', 'geen' ), true ) ? $waarde : '';
}

/**
 * Het beeld links in de zelftestkaart: het beeld van de test of het icoon.
 *
 * @param  array  $g       Gegevens van de oproep.
 * @param  string $variant zij of inline.
 * @return string
 */
function sfp_page_config_promo_zelftest_beeld( array $g, $variant ) {
    // Sinds 3.39.0: het beeld van de test uit SFP Beheer, Zelftest; zonder
    // beeld het icoon.
    $id = isset( $g['beeld'] ) ? (int) $g['beeld'] : 0;
    if ( $id && wp_attachment_is_image( $id ) ) {
        $img = wp_get_attachment_image(
            $id,
            'medium',
            false,
            array(
                'class'   => 'sfp-art-promo__beeld',
                'alt'     => '',
                'loading' => 'lazy',
                'sizes'   => 'inline' === $variant ? '96px' : '60px',
            )
        );
        if ( '' !== $img ) {
            return '<span class="sfp-art-promo__testbeeld" aria-hidden="true">' . $img . '</span>';
        }
    }
    return '<span class="sfp-art-promo__test" aria-hidden="true">' . sfp_page_config_artikel_icoon( 'test' ) . '</span>';
}

/**
 * De kaart Zelftest van een pijler of artikel, op de plek van het boek.
 *
 * @param  array  $g       Gegevens uit sfp_zelftest_cta_gegevens().
 * @param  string $variant zij of inline.
 * @return string
 */
function sfp_page_config_promo_zelftest( array $g, $variant ) {
    $t = 'sfp_page_config_artikel_tekst';
    return '<aside class="sfp-art-promo sfp-art-promo--' . ( 'inline' === $variant ? 'inline' : 'zij' ) . ' sfp-art-promo--test" aria-label="' . esc_attr( $t( 'zelftest' ) ) . '" data-sfp-zelftest="' . esc_attr( $g['test'] ) . '">'
        . sfp_page_config_promo_zelftest_beeld( $g, $variant ) . '<div>'
        . '<span class="sfp-blok-label">' . esc_html( $t( 'zelftest' ) ) . '</span>'
        . '<b>' . esc_html( $g['kop'] ) . '</b>'
        . ( '' !== $g['zin'] ? '<p>' . esc_html( $g['zin'] ) . '</p>' : '' )
        . '<a class="sfp-pijl" href="' . esc_url( $g['url'] ) . '">' . esc_html( $g['knop'] ) . '</a>'
        . '</div></aside>';
}

/*
=========================================================================
 * Gegevens voor Google
 * ====================================================================== */

add_action( 'wp_head', 'sfp_page_config_gids_schema', 30 );

/**
 * Het Article van een pijler. SureRank geeft een pagina alleen WebPage;
 * sinds 3.33.0 (pijler is een pagina) levert de plugin daarom het hele
 * Article: titel, auteur, data, beeld, de pagina en de uitgever van SureRank
 * (zelfde @id's), met de artikelen (hasPart), de begrippen (mentions) en de
 * bronnen (citation). Alle artikelen staan erin, ook die achter de slider.
 */
function sfp_page_config_gids_schema() {
    if ( ! is_singular( 'page' ) || ! sfp_page_config_pijler_aan() ) {
        return;
    }
    $gids = get_queried_object();
    $term = $gids instanceof WP_Post ? sfp_page_config_is_gids( $gids ) : null;
    if ( ! $term ) {
        return;
    }
    $delen = array();
    foreach ( sfp_page_config_pijler_artikelen( $term, $gids, true ) as $p ) {
        $delen[] = array(
            '@type'    => 'Article',
            'headline' => wp_strip_all_tags( get_the_title( $p ) ),
            'url'      => get_permalink( $p ),
        );
    }
    $noemt = array();
    foreach ( sfp_page_config_pijler_begrippen( $term->term_id ) as $b ) {
        $noemt[] = array(
            '@type' => 'DefinedTerm',
            'name'  => wp_strip_all_tags( get_the_title( $b ) ),
            'url'   => get_permalink( $b ),
        );
    }
    // Bronnen als CreativeWork (sinds 3.25.0); niet als het snippet
    // "Bronvermeldingen in structured data" ze al levert.
    $bronnen      = ( function_exists( 'sfp_page_config_citation_door_snippet' ) && sfp_page_config_citation_door_snippet() )
        ? array()
        : ( function_exists( 'sfp_page_config_citation_werken' ) ? sfp_page_config_citation_werken( $gids->post_content ) : array() );
    $adres        = get_permalink( $gids );
    $home         = trailingslashit( home_url( '/' ) );
    $auteur       = (int) $gids->post_author;
    $gegevens     = array(
        '@context'         => 'https://schema.org',
        '@type'            => 'Article',
        '@id'              => $adres . '#article',
        'headline'         => wp_strip_all_tags( get_the_title( $gids ) ),
        'url'              => $adres,
        'mainEntityOfPage' => array( '@id' => $adres . '#webpage' ),
        'isPartOf'         => array( '@id' => $home . '#website' ),
        'publisher'        => array( '@id' => $home . '#organization' ),
        'inLanguage'       => get_bloginfo( 'language' ),
        'datePublished'    => wp_date( 'c', (int) get_post_timestamp( $gids, 'date' ) ),
        'dateModified'     => wp_date( 'c', (int) get_post_timestamp( $gids, 'modified' ) ),
        'about'            => array(
            '@type' => 'Thing',
            'name'  => html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
        ),
    );
    $omschrijving = has_excerpt( $gids ) ? wp_strip_all_tags( get_the_excerpt( $gids ) ) : '';
    if ( '' !== $omschrijving ) {
        $gegevens['description'] = $omschrijving;
    }
    if ( $auteur ) {
        $naam = get_the_author_meta( 'display_name', $auteur );
        if ( '' !== (string) $naam ) {
            $gegevens['author'] = array(
                '@type' => 'Person',
                'name'  => (string) $naam,
                'url'   => get_author_posts_url( $auteur ),
            );
        }
    }
    $beeld = get_the_post_thumbnail_url( $gids, 'full' );
    if ( $beeld ) {
        $gegevens['image'] = $beeld;
    }
    if ( $delen ) {
        $gegevens['hasPart'] = $delen;
    }
    if ( $noemt ) {
        $gegevens['mentions'] = $noemt;
    }
    if ( $bronnen ) {
        $gegevens['citation'] = $bronnen;
    }
    echo sfp_page_config_json_ld( $gegevens, 'sfp-pijler-schema' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON met JSON_HEX_TAG.
}

/*
=========================================================================
 * Controle
 * ====================================================================== */

/**
 * Tel de woorden van de lead: het eerste stuk lopende tekst.
 *
 * @param  string $content Ruwe inhoud.
 * @return int
 */
function sfp_page_config_lead_woorden( $content ) {
    foreach ( parse_blocks( (string) $content ) as $blok ) {
        if ( empty( $blok['blockName'] ) ) {
            continue;
        }
        if ( 'core/paragraph' !== $blok['blockName'] ) {
            return 0;
        }
        $tekst = trim( wp_strip_all_tags( $blok['innerHTML'] ) );
        if ( '' === $tekst ) {
            continue;
        }
        return count( preg_split( '/\s+/u', $tekst, -1, PREG_SPLIT_NO_EMPTY ) );
    }
    return 0;
}

/**
 * De meldingen voor een pijler, in hetzelfde formaat als de controle van
 * SFP Beheer.
 *
 * @param  WP_Post $post Pagina.
 * @return array
 */
function sfp_page_config_pijler_controle( $post ) {
    $meldingen = array();
    if ( 'pijler' !== sfp_page_config_vorm( $post ) ) {
        return $meldingen;
    }
    $term = sfp_page_config_gids_term( $post );
    if ( ! $term ) {
        $meldingen[] = array(
            'code'  => 'pijler-categorie',
            'kort'  => 'Pijler zonder categorie',
            'tekst' => 'Deze pijler hoort bij geen categorie. Kies in het paneel Deze pagina van welke categorie dit de gids is; zonder categorie heeft de pijler geen artikelen.',
            'actie' => 'editor',
        );
        return $meldingen;
    }
    $gids = sfp_page_config_gids_van_term( $term->term_id );
    if ( 'publish' === $post->post_status && $gids && (int) $gids !== (int) $post->ID ) {
        $meldingen[] = array(
            'code'  => 'pijler-dubbel',
            'kort'  => 'Categorie heeft al een gids',
            'tekst' => 'De categorie ' . $term->name . ' heeft al een gids: ' . get_the_title( $gids ) . '. Links naar de categorie gaan naar die gids, niet naar deze pagina.',
            'actie' => 'editor',
        );
    }
    $woorden = sfp_page_config_lead_woorden( $post->post_content );
    if ( $woorden < 50 || $woorden > 80 ) {
        $meldingen[] = array(
            'code'  => 'pijler-lead',
            'kort'  => 0 === $woorden ? 'Geen lead' : 'Lead van ' . $woorden . ' woorden',
            'tekst' => 0 === $woorden ? 'De pijler begint niet met een alinea. De eerste alinea is het directe antwoord: 50 tot 80 woorden.' : 'De eerste alinea heeft ' . $woorden . ' woorden. De norm is 50 tot 80: het directe antwoord op de vraag van de pijler.',
            'actie' => 'editor',
        );
    }
    // Elk artikel van de pijler heeft een verwijzing in de tekst (niet op een
    // hoofdpijler: die verwijst naar zijn pijlers).
    $kinderen = get_term_children( $term->term_id, 'category' );
    if ( ! ( is_array( $kinderen ) && $kinderen ) ) {
        $genoemd = array();
        foreach ( parse_blocks( (string) $post->post_content ) as $blok ) {
            sfp_page_config_pijler_lees_ook_ids( $blok, $genoemd );
        }
        $missen = array();
        foreach ( sfp_page_config_pijler_artikelen( $term ) as $p ) {
            if ( ! in_array( (int) $p->ID, $genoemd, true ) ) {
                $missen[] = wp_strip_all_tags( get_the_title( $p ) );
            }
        }
        if ( $missen ) {
            $meldingen[] = array(
                'code'  => 'pijler-verwijzing',
                'kort'  => 1 === count( $missen ) ? 'Eén artikel zonder verwijzing' : count( $missen ) . ' artikelen zonder verwijzing',
                'tekst' => ( 1 === count( $missen ) ? 'Het artikel ' . $missen[0] . ' hoort bij deze pijler, maar de tekst verwijst er nog niet naar.' : 'Deze artikelen horen bij de pijler, maar de tekst verwijst er nog niet naar: ' . implode( ', ', array_slice( $missen, 0, 5 ) ) . ( count( $missen ) > 5 ? ' en nog ' . ( count( $missen ) - 5 ) : '' ) . '.' ) . ' Een link of een blok Lees ook is genoeg.',
                'actie' => 'negeer',
            );
        }
    }
    if ( function_exists( 'sfp_page_config_heeft_thermometer' ) && ! sfp_page_config_heeft_thermometer( $post ) ) {
        $meldingen[] = array(
            'code'  => 'pijler-thermometer',
            'kort'  => 'Geen Thermometer',
            'tekst' => 'Deze pijler heeft nog geen blok Thermometer met minstens drie stellingen. De Thermometer klapt uit de kopkaart en betrekt de lezer bij het probleem van de pijler.',
            'actie' => 'editor',
        );
    }
    if ( ! sfp_page_config_pijler_artikelen( $term, null, true ) ) {
        $meldingen[] = array(
            'code'  => 'pijler-leeg',
            'kort'  => 'Nog geen artikelen in de pijler',
            'tekst' => 'In de categorie ' . $term->name . ' staat nog geen artikel. De kaart In this guide verschijnt zodra er een artikel of begrip bij hoort.',
            'actie' => 'negeer',
        );
    }
    return $meldingen;
}

/*
=========================================================================
 * Inhoudelijk herzien (3.40.0)
 * ====================================================================== */

add_action( 'init', 'sfp_page_config_herzien_meta', 12 );

/**
 * Registreer het veld Inhoudelijk herzien op voor berichten.
 */
function sfp_page_config_herzien_meta() {
    // Sinds 3.40.0: de datum van de laatste inhoudelijke herziening van een
    // artikel (kopkaart Bijgewerkt en dateModified). Leeg: post_modified.
    register_post_meta(
        'post',
        'sfp_herzien',
        array(
            'type'              => 'string',
            'single'            => true,
            'show_in_rest'      => true,
            'default'           => '',
            'sanitize_callback' => function ( $waarde ) {
                $waarde = trim( (string) $waarde );
                return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $waarde ) ? $waarde : '';
            },
            'auth_callback'     => function ( $toegestaan, $sleutel, $post_id ) {
                return current_user_can( 'edit_post', $post_id );
            },
            'revisions_enabled' => true,
        )
    );
}

/**
 * Het moment van de laatste inhoudelijke herziening van een artikel: het
 * veld Inhoudelijk herzien op (12.00 uur in de tijdzone van de site), anders
 * de laatste opslag.
 *
 * @param  WP_Post|int $post Bericht.
 * @return int Tijdstempel, of 0.
 */
function sfp_page_config_herzien( $post ) {
    $post = get_post( $post );
    if ( ! $post ) {
        return 0;
    }
    $datum = 'post' === $post->post_type ? (string) get_post_meta( $post->ID, 'sfp_herzien', true ) : '';
    if ( '' !== $datum ) {
        $moment = date_create_immutable( $datum . ' 12:00:00', wp_timezone() );
        if ( $moment ) {
            return $moment->getTimestamp();
        }
    }
    return (int) get_post_timestamp( $post, 'modified' );
}

add_filter( 'surerank_schema_data', 'sfp_page_config_herzien_schema' );

/**
 * dateModified in het schema van SureRank volgt het veld.
 *
 * @param  array $data Gegevens voor het schema.
 * @return array
 */
function sfp_page_config_herzien_schema( $data ) {
    if ( ! is_singular( 'post' ) || ! is_array( $data ) ) {
        return $data;
    }
    $post = get_queried_object();
    if ( ! $post instanceof WP_Post || '' === (string) get_post_meta( $post->ID, 'sfp_herzien', true ) ) {
        return $data;
    }
    if ( isset( $data['post'] ) && is_array( $data['post'] ) ) {
        $data['post']['modified_date'] = wp_date( 'c', sfp_page_config_herzien( $post ) );
    }
    return $data;
}

/**
 * Eenmalig (3.40.0): elk gepubliceerd artikel zonder veld krijgt de datum
 * van zijn laatste opslag, zodat een latere kleine correctie de datum niet
 * meer verschuift.
 *
 * @return int Aantal gevulde artikelen.
 */
function sfp_page_config_herzien_startvulling() {
    global $wpdb;
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- eenmalig bij de update.
    $aantal = $wpdb->query(
        $wpdb->prepare(
            "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value)
             SELECT p.ID, %s, DATE(p.post_modified) FROM {$wpdb->posts} p
             WHERE p.post_type = 'post' AND p.post_status IN ('publish','future','private')
             AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND m.meta_key = %s)",
            'sfp_herzien',
            'sfp_herzien'
        )
    );
    if ( function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
        wp_cache_flush_group( 'post_meta' );
    }
    return (int) $aantal;
}
