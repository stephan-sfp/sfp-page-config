<?php
/**
 * SFP Page Config - Artikelopmaak
 *
 * De automatische onderdelen van een artikel, volgens de goedgekeurde
 * dummy "SwS artikelopmaak" (v35) en de besluiten van 9 en 10 oktober 2026.
 * De schrijver schrijft alleen de tekst en plaatst blokken; de plugin zet
 * de rest neer:
 *
 *   - indeling met tekstkolom en meelopende rechterkolom
 *   - pijlerregel boven de titel (uit de categorie)
 *   - kopkaart: auteur, rol, data, leestijd, Fact-checked
 *   - acties: delen, voorkeursbron bij Google, warming-up, bronnen
 *   - affiliatemelding (alleen bij affiliatelinks; includes/affiliate.php)
 *   - inhoudsopgave rechts, hoofdstukbalk onderaan op telefoon en tablet
 *   - promokaart (rechts; op telefoon en tablet na de eerste alinea van
 *     het eerste hoofdstuk)
 *   - vervolgblok per pijler, beheerd in SFP Beheer (includes/vervolg.php)
 *   - auteurskaart en voetregels
 *
 * Aan per site met de instelling "Artikelopmaak" (standaard uit). Uit
 * betekent: de site toont berichten zoals voorheen.
 *
 * Kleuren via --sfp-b-* (rolvariabelen met Astra als terugval), fonts via
 * Astra en de kopfont-variabelen. Geen merkwaarden in code.
 *
 * Terugdraaien: de instelling uitzetten, of dit bestand uit de lijst in
 * sfp-page-config.php halen.
 *
 * @package SFP_Page_Config
 * @since   2.12.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/bestanden.php';

/*
=========================================================================
 * Aan of uit
 * ====================================================================== */

/**
 * Staat de artikelopmaak aan op deze site?
 *
 * @return bool
 */
function sfp_page_config_artikel_aan() {
    return '1' === (string) sfp_page_config_get_setting( 'artikel_aan', '' );
}

/**
 * Berichttypes die de artikelopmaak krijgen.
 *
 * @return string[]
 */
function sfp_page_config_artikel_posttypes() {
    return (array) apply_filters( 'sfp_page_config_artikel_posttypes', array( 'post' ) );
}

/**
 * Toont deze aanvraag een artikel in de artikelopmaak?
 *
 * @return bool
 */
function sfp_page_config_artikel_actief() {
    if ( is_admin() || ! sfp_page_config_artikel_aan() ) {
        return false;
    }
    if ( is_feed() || is_embed() ) {
        return false;
    }
    if ( is_singular( sfp_page_config_artikel_posttypes() ) ) {
        return true;
    }
    // Een pijler is sinds 3.33.0 een pagina en krijgt de artikelopmaak.
    return is_page() && function_exists( 'sfp_page_config_is_pijlerpagina' ) && sfp_page_config_is_pijlerpagina( get_queried_object_id() );
}

/*
=========================================================================
 * Sjabloon en Astra
 * ====================================================================== */

add_filter( 'template_include', 'sfp_page_config_artikel_sjabloon', 999 );

/**
 * Gebruik het artikelsjabloon van de plugin. Header en footer blijven die
 * van het thema.
 *
 * @param  string $sjabloon Pad van het gekozen sjabloon.
 * @return string
 */
function sfp_page_config_artikel_sjabloon( $sjabloon ) {
    if ( sfp_page_config_artikel_actief() ) {
        return SFP_PAGE_CONFIG_DIR . 'includes/artikel-sjabloon.php';
    }
    return $sjabloon;
}

add_filter( 'astra_page_layout', 'sfp_page_config_artikel_astra_zijbalk', 99 );
add_filter( 'astra_get_content_layout', 'sfp_page_config_artikel_astra_indeling', 99 );
add_filter( 'astra_is_transparent_header', 'sfp_page_config_artikel_astra_header', 99 );

/**
 * Geen Astra-zijbalk: de rechterkolom is van de artikelopmaak.
 *
 * @param  string $layout Indeling.
 * @return string
 */
function sfp_page_config_artikel_astra_zijbalk( $layout ) {
    return sfp_page_config_artikel_actief() ? 'no-sidebar' : $layout;
}

/**
 * Volle breedte zonder Astra-kader: de artikelopmaak bepaalt zelf de
 * breedte.
 *
 * @param  string $layout Indeling.
 * @return string
 */
function sfp_page_config_artikel_astra_indeling( $layout ) {
    return sfp_page_config_artikel_actief() ? 'page-builder' : $layout;
}

/**
 * Geen doorzichtige header boven een artikel: de titel staat op wit.
 *
 * @param  bool $aan Doorzichtige header aan.
 * @return bool
 */
function sfp_page_config_artikel_astra_header( $aan ) {
    return sfp_page_config_artikel_actief() ? false : $aan;
}

add_filter( 'body_class', 'sfp_page_config_artikel_body_class' );

/**
 * Body-klasse voor de artikelopmaak.
 *
 * @param  string[] $klassen Klassen.
 * @return string[]
 */
function sfp_page_config_artikel_body_class( $klassen ) {
    if ( sfp_page_config_artikel_actief() ) {
        $klassen[] = 'sfp-artikel-pagina';
    }
    return $klassen;
}

/*
=========================================================================
 * CSS en script
 * ====================================================================== */

add_action( 'wp_head', 'sfp_page_config_artikel_viewport', 3 );

/**
 * viewport-fit=cover, zodat de hoofdstukbalk op een iPhone tot de rand van
 * het scherm loopt (zelfde aanpak als de longread-navigatie). Zet ook een
 * klasse op html, voor browsers zonder :has() (zie assets/artikel.css).
 */
function sfp_page_config_artikel_viewport() {
    if ( ! sfp_page_config_artikel_actief() ) {
        return;
    }
    echo '<script id="sfp-artikel-viewport">(function(){document.documentElement.classList.add("sfp-artikel-html");var m=document.querySelector("meta[name=viewport]");if(m&&m.content.indexOf("viewport-fit")===-1){m.content+=", viewport-fit=cover";}})();</script>' . "\n";
}

add_action( 'wp_head', 'sfp_page_config_artikel_head_css', 19 );

/**
 * De CSS van de artikelopmaak, inline in de head. Staat voor de CSS van
 * de blokken (prioriteit 20) en zet de gedeelde variabelen.
 */
function sfp_page_config_artikel_head_css() {
    if ( ! sfp_page_config_artikel_actief() ) {
        return;
    }
    $brand = sfp_page_config_get_brand();
    $css   = sfp_page_config_blokken_css_variabelen()
        . ':root{--sfp-art-balk:' . $brand['lr_bar_bg'] . ';--sfp-art-balk-tekst:' . $brand['lr_bar_text'] . '}'
        . sfp_page_config_artikel_css_bestand();
    sfp_page_config_blokken_geplaatst( 'variabelen' );
    echo '<style id="sfp-artikel">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- vaste CSS uit de plugin plus gevalideerde kleuren.
}

/**
 * Lees assets/artikel.css, zonder commentaar en overtollige witruimte.
 *
 * @return string
 */
function sfp_page_config_artikel_css_bestand() {
    return sfp_page_config_css_lees( 'artikel.css' );
}

/**
 * Markeer dat het artikelscript nodig is (ook voor de samenvatting buiten
 * de artikelopmaak).
 *
 * @param  bool $zet True om te markeren.
 * @return bool
 */
function sfp_page_config_artikel_js_nodig( $zet = false ) {
    static $nodig = false;
    if ( $zet ) {
        $nodig = true;
    }
    return $nodig;
}

add_action( 'wp_footer', 'sfp_page_config_artikel_js', 20 );

/**
 * Het script van de artikelopmaak: panelen, link kopiëren, warming-up,
 * inhoudsopgave en hoofdstukbalk. Aanvullend: zonder script blijft het
 * artikel volledig leesbaar.
 */
function sfp_page_config_artikel_js() {
    if ( ! sfp_page_config_artikel_js_nodig() && ! sfp_page_config_artikel_actief() ) {
        return;
    }
    sfp_page_config_script_tag( 'sfp-artikel-js', 'artikel.js' );
}

/*
=========================================================================
 * Rol van de auteur (gebruikersprofiel)
 * ====================================================================== */

add_action( 'init', 'sfp_page_config_artikel_registreer_rol' );

/**
 * Het veld "Rol in de byline" bij een gebruiker, ook via REST.
 */
function sfp_page_config_artikel_registreer_rol() {
    register_meta(
        'user',
        'sfp_rol',
        array(
            'type'              => 'string',
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => 'sanitize_text_field',
            'auth_callback'     => function ( $toegestaan, $sleutel, $user_id ) {
                return current_user_can( 'edit_user', $user_id );
            },
        )
    );
}

add_action( 'show_user_profile', 'sfp_page_config_artikel_rol_veld' );
add_action( 'edit_user_profile', 'sfp_page_config_artikel_rol_veld' );

/**
 * Toon het veld op het profielscherm.
 *
 * @param WP_User $user Gebruiker.
 */
function sfp_page_config_artikel_rol_veld( $user ) {
    ?>
    <h2>Artikelen (SFP Page Config)</h2>
    <table class="form-table" role="presentation">
        <tr>
            <th><label for="sfp_rol">Rol in de byline</label></th>
            <td>
                <input type="text" name="sfp_rol" id="sfp_rol" value="<?php echo esc_attr( get_user_meta( $user->ID, 'sfp_rol', true ) ); ?>" class="regular-text" />
                <?php wp_nonce_field( 'sfp_rol_' . $user->ID, 'sfp_rol_nonce' ); ?>
                <p class="description">Staat achter de naam boven elk artikel, bijvoorbeeld: public speaking expert. Leeg: alleen de naam.</p>
            </td>
        </tr>
    </table>
    <?php
}

add_action( 'personal_options_update', 'sfp_page_config_artikel_rol_opslaan' );
add_action( 'edit_user_profile_update', 'sfp_page_config_artikel_rol_opslaan' );

/**
 * Sla het veld op.
 *
 * @param int $user_id Gebruiker.
 */
function sfp_page_config_artikel_rol_opslaan( $user_id ) {
    if ( ! isset( $_POST['sfp_rol'], $_POST['sfp_rol_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['sfp_rol_nonce'] ), 'sfp_rol_' . $user_id ) ) {
        return;
    }
    if ( ! current_user_can( 'edit_user', $user_id ) ) {
        return;
    }
    update_user_meta( $user_id, 'sfp_rol', sanitize_text_field( wp_unslash( $_POST['sfp_rol'] ) ) );
}

/*
=========================================================================
 * Gegevens
 * ====================================================================== */

/**
 * Leestijd in hele minuten.
 *
 * @param  string $content Ruwe inhoud van het bericht.
 * @return int
 */
function sfp_page_config_artikel_leestijd( $content ) {
    $per_minuut = (int) sfp_page_config_get_setting( 'words_per_minute', 250 );
    if ( $per_minuut < 100 ) {
        $per_minuut = 250;
    }
    // Alleen lopende tekst telt: geen warming-up, blokcommentaar of scripts.
    $content = preg_replace( '#<!-- wp:sfp/warming-up.*?<!-- /wp:sfp/warming-up -->#s', '', (string) $content );
    $content = preg_replace( '#<(script|style)\b.*?</\1>#is', '', $content );
    $tekst   = wp_strip_all_tags( strip_shortcodes( $content ) );
    $woorden = count( preg_split( '/\s+/u', $tekst, -1, PREG_SPLIT_NO_EMPTY ) );
    return max( 1, (int) ceil( $woorden / $per_minuut ) );
}

/**
 * De bronnen van een artikel, uit de tooltips van SFP Tooltip. Een
 * tooltip telt als bron als hij een regel "Bron:", "Source:" of "Fonte:"
 * bevat. Dubbele bronnen komen één keer terug.
 *
 * @param  string $content Ruwe inhoud van het bericht.
 * @return string[]        Bronnen als veilige HTML (links en nadruk).
 */
function sfp_page_config_artikel_bronnen( $content ) {
    if ( false === strpos( (string) $content, 'data-tooltip' ) ) {
        return array();
    }
    if ( ! preg_match_all( '/data-tooltip=([\x27\x22])(.*?)\1/s', $content, $treffers ) ) {
        return array();
    }
    $toegestaan = array(
        'a'      => array( 'href' => true ),
        'em'     => array(),
        'i'      => array(),
        'strong' => array(),
        'b'      => array(),
    );
    $bronnen    = array();
    foreach ( $treffers[2] as $tooltip ) {
        $tooltip = html_entity_decode( $tooltip, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
        if ( ! preg_match( '/(?:^|>|\s)(?:Bron|Source|Fonte):\s*(.+?)(?:<br[\s\/]*>|\n|$)/isu', $tooltip, $m ) ) {
            continue;
        }
        $bron = trim( wp_kses( $m[1], $toegestaan ) );
        if ( strlen( wp_strip_all_tags( $bron ) ) < 5 ) {
            continue;
        }
        $sleutel = strtolower( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $bron ) ) );
        if ( ! isset( $bronnen[ $sleutel ] ) ) {
            $bronnen[ $sleutel ] = preg_replace( '/<a /', '<a target="_blank" rel="noopener" ', sfp_page_config_artikel_bron_links( $bron ) );
        }
    }
    return array_values( $bronnen );
}

/**
 * Maak van een kale URL of DOI in een bron een link (3.21.0). Tekst die al
 * in een link staat blijft zoals hij is. Een DOI zonder adres
 * ("doi:10.1037/..." of "10.1037/...") linkt naar doi.org.
 *
 * @param  string $bron Bron als veilige HTML.
 * @return string
 */
function sfp_page_config_artikel_bron_links( $bron ) {
    $delen = preg_split( '/(<[^>]+>)/', (string) $bron, -1, PREG_SPLIT_DELIM_CAPTURE );
    $in_a  = 0;
    $uit   = '';
    foreach ( $delen as $deel ) {
        if ( '' === $deel ) {
            continue;
        }
        if ( '<' === $deel[0] ) {
            if ( preg_match( '#^<a[\s>]#i', $deel ) ) {
                ++$in_a;
            } elseif ( preg_match( '#^</a\s*>#i', $deel ) ) {
                $in_a = max( 0, $in_a - 1 );
            }
            $uit .= $deel;
            continue;
        }
        if ( $in_a > 0 ) {
            $uit .= $deel;
            continue;
        }
        $uit .= preg_replace_callback(
            '#\b(?:(https?://[^\s<>"]+)|(?:doi:\s*)?(10\.\d{4,9}/[^\s<>"]+))#iu',
            function ( $m ) {
                $tekst = $m[0];
                // Leestekens aan het eind horen bij de zin, niet bij het adres.
                $staart = '';
                if ( preg_match( '/[.,;:!?)\]]+$/u', $tekst, $s ) ) {
                    $staart = $s[0];
                    $tekst  = substr( $tekst, 0, -strlen( $staart ) );
                }
                if ( '' !== $m[1] ) {
                    $adres = substr( $m[1], 0, strlen( $m[1] ) - strlen( $staart ) );
                } else {
                    $doi   = substr( $m[2], 0, max( 0, strlen( $m[2] ) - strlen( $staart ) ) );
                    $adres = 'https://doi.org/' . $doi;
                }
                $adres = esc_url( html_entity_decode( $adres, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
                if ( '' === $adres ) {
                    return $m[0];
                }
                return '<a href="' . $adres . '">' . $tekst . '</a>' . $staart;
            },
            $deel
        );
    }
    return $uit;
}

/**
 * De koppen die een hoofdstuk zijn: de H2's die los in de tekst staan. Een
 * H2 in een kader, uitklapregel of ander blok is geen hoofdstuk.
 *
 * @param  string $content Ruwe inhoud van het bericht.
 * @return string[]|null   Genormaliseerde titels in volgorde, of null als de
 *                         inhoud geen blokken heeft (dan telt elke H2).
 */
function sfp_page_config_artikel_hoofdstuktitels( $content ) {
    if ( ! has_blocks( $content ) ) {
        return null;
    }
    $titels = array();
    foreach ( parse_blocks( $content ) as $blok ) {
        if ( 'core/heading' !== $blok['blockName'] ) {
            continue;
        }
        $niveau = isset( $blok['attrs']['level'] ) ? (int) $blok['attrs']['level'] : 2;
        if ( 2 === $niveau ) {
            $titels[] = sanitize_title( wp_strip_all_tags( $blok['innerHTML'] ) );
        }
    }
    return $titels;
}

/**
 * De H3's die onder een hoofdstuk in de inhoudsopgave komen. Per H2 staat dat
 * in de kopinstelling sfpTocH3 (standaard aan sinds 3.68.0, uit met false); dan tellen de H3's die los in
 * de tekst staan, tot de volgende H2. Een H3 in een kader of ander blok telt niet.
 *
 * @param  string $content Ruwe inhoud van het bericht.
 * @return array<int, string[]> Per hoofdstuknummer (0, 1, ...) de genormaliseerde titels.
 */
function sfp_page_config_artikel_subkoppen( $content ) {
    if ( ! has_blocks( $content ) ) {
        return array();
    }
    $sub = array();
    $nr  = -1;
    $aan = false;
    foreach ( parse_blocks( $content ) as $blok ) {
        if ( 'core/heading' !== $blok['blockName'] ) {
            continue;
        }
        $niveau = isset( $blok['attrs']['level'] ) ? (int) $blok['attrs']['level'] : 2;
        if ( 2 === $niveau ) {
            ++$nr;
            $aan = ! isset( $blok['attrs']['sfpTocH3'] ) || ! empty( $blok['attrs']['sfpTocH3'] );
        } elseif ( 3 === $niveau && $aan && $nr >= 0 ) {
            $titel = sanitize_title( wp_strip_all_tags( $blok['innerHTML'] ) );
            if ( '' !== $titel ) {
                $sub[ $nr ][] = $titel;
            }
        }
    }
    return $sub;
}

/**
 * Geef elk hoofdstuk (H2) in de inhoud een anker en lees de hoofdstukken uit.
 * Staan er voor een hoofdstuk H3's in $sub, dan krijgen die ook een anker en
 * komen ze als 'sub' bij het hoofdstuk.
 *
 * @param  string               $html   Getoonde inhoud.
 * @param  string[]|null        $alleen Titels uit sfp_page_config_artikel_hoofdstuktitels(), of null voor elke H2.
 * @param  array<int, string[]> $sub    H3-titels per hoofdstuknummer uit sfp_page_config_artikel_subkoppen().
 * @return array{0: string, 1: array<int, array{id: string, titel: string, sub?: array<int, array{id: string, titel: string}>}>}
 */
function sfp_page_config_artikel_hoofdstukken( $html, $alleen = null, $sub = array() ) {
    $hoofdstukken = array();
    $gebruikt     = array();
    $wijzer       = 0;
    $subwijzer    = 0;
    $anker_van    = function ( $attrs, $titel, $standaard ) use ( &$gebruikt ) {
        if ( preg_match( '/\bid=(["\'])(.*?)\1/i', $attrs, $id ) ) {
            $gebruikt[ $id[2] ] = true;
            return array( $id[2], $attrs );
        }
        $basis = sanitize_title( $titel );
        $basis = '' !== $basis ? $basis : $standaard;
        $anker = $basis;
        $nr    = 2;
        while ( isset( $gebruikt[ $anker ] ) ) {
            $anker = $basis . '-' . $nr++;
        }
        $gebruikt[ $anker ] = true;
        return array( $anker, $attrs . ' id="' . esc_attr( $anker ) . '"' );
    };
    $html         = preg_replace_callback(
        '#<h([23])\b([^>]*)>(.*?)</h\1>#is',
        function ( $m ) use ( &$hoofdstukken, &$wijzer, &$subwijzer, $alleen, $sub, $anker_van ) {
            $titel = trim( wp_strip_all_tags( $m[3] ) );
            if ( '' === $titel ) {
                return $m[0];
            }
            $leesbaar = html_entity_decode( $titel, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            if ( '3' === $m[1] ) {
                // Een H3 telt alleen onder een hoofdstuk met de instelling aan, en alleen de eerstvolgende verwachte.
                $nr = count( $hoofdstukken ) - 1;
                if ( $nr < 0 || empty( $sub[ $nr ][ $subwijzer ] ) || sanitize_title( $titel ) !== $sub[ $nr ][ $subwijzer ] ) {
                    return $m[0];
                }
                ++$subwijzer;
                list( $anker, $attrs )        = $anker_van( $m[2], $titel, 'onderdeel' );
                $hoofdstukken[ $nr ]['sub'][] = array(
                    'id'    => $anker,
                    'titel' => $leesbaar,
                );
                return '<h3' . $attrs . '>' . $m[3] . '</h3>';
            }
            if ( null !== $alleen ) {
                // Alleen de eerstvolgende verwachte kop telt; zo blijft een H2 in een blok buiten de inhoudsopgave.
                if ( ! isset( $alleen[ $wijzer ] ) || sanitize_title( $titel ) !== $alleen[ $wijzer ] ) {
                    return $m[0];
                }
                ++$wijzer;
            }
            list( $anker, $attrs ) = $anker_van( $m[2], $titel, 'hoofdstuk' );
            $subwijzer             = 0;
            $hoofdstukken[]        = array(
                'id'    => $anker,
                'titel' => $leesbaar,
            );
            return '<h2' . $attrs . '>' . $m[3] . '</h2>';
        },
        (string) $html
    );
    return array( $html, $hoofdstukken );
}

/**
 * De promokaart bij een bericht. Welke kaart een vorm toont, staat per vorm
 * in de instellingen (promo_vorm_<vorm>): de kaart van de site, de tweede
 * kaart of geen. Een pijler met een zelftest toont eerst die test.
 *
 * @param  string           $variant zij (rechterkolom) of inline (in de tekst).
 * @param  WP_Post|int|null $post    Bericht; leeg is het huidige bericht.
 * @return string                    HTML, of '' als er geen kaart is.
 */
function sfp_page_config_artikel_promokaart( $variant = 'zij', $post = null ) {
    $post = get_post( $post );
    $vorm = ( $post && function_exists( 'sfp_page_config_vorm' ) ) ? sfp_page_config_vorm( $post ) : 'artikel';
    $vorm = '' === $vorm ? 'artikel' : $vorm;
    if ( 'pijler' === $vorm && function_exists( 'sfp_page_config_pijler_zelftest' ) ) {
        $test = sfp_page_config_pijler_zelftest( $post, 'pijler-promo' );
        if ( $test ) {
            return sfp_page_config_promo_zelftest( $test, $variant );
        }
    }
    $keuze = function_exists( 'sfp_page_config_promo_keuze' ) ? sfp_page_config_promo_keuze( $vorm ) : '';
    if ( 'geen' === $keuze ) {
        return '';
    }
    $kaart = sfp_page_config_promokaart_html( 'tweede' === $keuze ? 'artikel_promo2' : 'artikel_promo', $variant );
    // Een tweede kaart die (nog) niet is ingevuld, valt terug op de kaart van de site.
    if ( '' === $kaart && 'tweede' === $keuze ) {
        $kaart = sfp_page_config_promokaart_html( 'artikel_promo', $variant );
    }
    return $kaart;
}

/**
 * Eén promokaart uit de instellingen.
 *
 * @param  string $basis   artikel_promo (kaart van de site) of artikel_promo2.
 * @param  string $variant zij of inline.
 * @return string
 */
function sfp_page_config_promokaart_html( $basis, $variant ) {
    $titel = (string) sfp_page_config_get_setting( $basis . '_titel', '' );
    $url   = sfp_page_config_link_instelling( $basis );
    if ( '' === $titel || '' === $url ) {
        return '';
    }
    $label     = (string) sfp_page_config_get_setting( $basis . '_label', '' );
    $tekst     = (string) sfp_page_config_get_setting( $basis . '_tekst', '' );
    $linktekst = (string) sfp_page_config_get_setting( $basis . '_linktekst', '' );
    $rond      = 'rond' === (string) sfp_page_config_get_setting( $basis . '_vorm', '' );
    $beeld_id  = (int) sfp_page_config_get_setting( $basis . '_beeld', 0 );
    $beeld     = '';
    if ( $beeld_id ) {
        // Zonder "auto" in sizes: haalt een cacheplugin het uitgestelde laden
        // weg, dan leest de browser "auto" als de volle schermbreedte en
        // kiest hij het grote bestand voor een beeld van 60 px.
        add_filter( 'wp_img_tag_add_auto_sizes', '__return_false', 99 );
        $beeld = wp_get_attachment_image(
            $beeld_id,
            $rond ? 'thumbnail' : 'medium',
            false,
            array(
                'loading' => 'lazy',
                'sizes'   => '60px',
            )
        );
        remove_filter( 'wp_img_tag_add_auto_sizes', '__return_false', 99 );
    }

    return '<aside class="sfp-art-promo sfp-art-promo--' . ( 'inline' === $variant ? 'inline' : 'zij' ) . ( '' === $beeld ? ' sfp-art-promo--zonder-beeld' : '' ) . ( $rond ? ' sfp-art-promo--rond' : '' ) . '"' . ( '' !== $label ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>'
        . $beeld . '<div>'
        . ( '' !== $label ? '<span class="sfp-blok-label">' . esc_html( $label ) . '</span>' : '' )
        . '<b>' . esc_html( $titel ) . '</b>'
        . ( '' !== $tekst ? '<p>' . esc_html( $tekst ) . '</p>' : '' )
        . '<a class="sfp-pijl" href="' . esc_url( $url ) . '">' . esc_html( '' !== $linktekst ? $linktekst : $titel ) . '</a>'
        . '</div></aside>';
}

/**
 * De bovenste laag van de getoonde inhoud, in volgorde: per onderdeel de
 * soort (tekst, ux, kop of neutraal) en de plek waar het eindigt.
 *
 * Tekst is een gevulde alinea of een lijst. Een kop telt niet mee. Alles
 * wat verder zichtbaar is (blok, kaart, beeld, tabel, citaat) is een
 * UX-element.
 *
 * @since 2.12.0
 *
 * @param  string $html Getoonde inhoud.
 * @return array<int, array{soort:string, niveau:int, eind:int}>
 */
function sfp_page_config_artikel_bovenlaag( $html ) {
    $leeg   = array( 'br', 'hr', 'img', 'input', 'meta', 'link', 'source', 'wbr', 'col', 'area', 'embed', 'track' );
    $delen  = array();
    $diepte = 0;
    $open   = null;
    if ( ! preg_match_all( '#<!--.*?-->|<(script|style)\b[^>]*>.*?</\1\s*>|<(/?)([a-zA-Z][a-zA-Z0-9-]*)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>#s', $html, $treffers, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
        return $delen;
    }
    foreach ( $treffers as $t ) {
        $eind = $t[0][1] + strlen( $t[0][0] );
        if ( ! isset( $t[3] ) || '' === $t[3][0] ) {
            // Commentaar, script of stijl: telt niet mee.
            continue;
        }
        $tag = strtolower( $t[3][0] );
        if ( '/' === $t[2][0] ) {
            if ( $diepte > 0 ) {
                --$diepte;
                if ( 0 === $diepte && $open ) {
                    $open['html'] = substr( $html, $open['begin'], $eind - $open['begin'] );
                    $delen[]      = sfp_page_config_artikel_bovenlaag_deel( $open, $eind );
                    $open         = null;
                }
            }
            continue;
        }
        $zelf = in_array( $tag, $leeg, true ) || '/' === substr( rtrim( $t[4][0] ), -1 );
        if ( 0 === $diepte ) {
            $open = array(
                'tag'   => $tag,
                'attr'  => $t[4][0],
                'begin' => $t[0][1],
                'html'  => '',
            );
            if ( $zelf ) {
                $delen[] = sfp_page_config_artikel_bovenlaag_deel( $open, $eind );
                $open    = null;
            }
        }
        if ( ! $zelf ) {
            ++$diepte;
        }
    }
    return $delen;
}

/**
 * Bepaal de soort van één onderdeel uit de bovenste laag.
 *
 * @since 2.12.0
 *
 * @param  array $deel Tag, attributen en HTML.
 * @param  int   $eind Plek waar het onderdeel eindigt.
 * @return array{soort:string, niveau:int, eind:int}
 */
function sfp_page_config_artikel_bovenlaag_deel( array $deel, $eind ) {
    $tag    = $deel['tag'];
    $soort  = 'ux';
    $niveau = 0;
    if ( preg_match( '/^h([1-6])$/', $tag, $m ) ) {
        $soort  = 'kop';
        $niveau = (int) $m[1];
    } elseif ( 'p' === $tag ) {
        $tekst = trim( str_replace( "\xc2\xa0", ' ', wp_strip_all_tags( $deel['html'] ) ) );
        if ( '' !== $tekst ) {
            $soort = 'tekst';
        } elseif ( false === stripos( $deel['html'], '<img' ) ) {
            $soort = 'neutraal';
        }
    } elseif ( 'ul' === $tag || 'ol' === $tag ) {
        $soort = 'tekst';
    } elseif ( in_array( $tag, array( 'br', 'hr', 'link', 'meta', 'input' ), true ) || false !== strpos( $deel['attr'], 'wp-block-spacer' ) ) {
        $soort = 'neutraal';
    }
    return array(
        'soort'  => $soort,
        'niveau' => $niveau,
        'begin'  => isset( $deel['begin'] ) ? (int) $deel['begin'] : 0,
        'eind'   => (int) $eind,
        'grens'  => sfp_page_config_artikel_is_slot( $deel, $soort, $niveau ),
    );
}

/**
 * Is dit onderdeel het begin van de conclusie of de veelgestelde vragen?
 * Een H2 met een slotwoord of het FAQ-blok. Daarna komt geen promokaart
 * (3.55.0, besluit Stephan 13-11-2026).
 *
 * @since 3.55.0
 *
 * @param  array  $deel   Tag, attributen en HTML.
 * @param  string $soort  Soort van het onderdeel.
 * @param  int    $niveau Kopniveau.
 * @return bool
 */
function sfp_page_config_artikel_is_slot( array $deel, $soort, $niveau ) {
    if ( 'ux' === $soort && preg_match( '/\\b(?:sfp-faq|wp-block-sfp-faq|schema-faq|wp-block-yoast-faq-block|uagb-faq|wp-block-uagb-faq)\\b/', $deel['attr'] ) ) {
        return true;
    }
    if ( 'kop' !== $soort || 2 !== $niveau ) {
        return false;
    }
    $tekst = strtolower( trim( wp_strip_all_tags( isset( $deel['html'] ) ? $deel['html'] : '' ) ) );
    /**
     * Woorden waarmee een H2 de conclusie of de veelgestelde vragen opent (nl, en, pt).
     *
     * @since 3.55.0
     */
    $woorden = (array) apply_filters( 'sfp_page_config_artikel_slotwoorden', array( 'conclusie', 'tot slot', 'tot besluit', 'samenvatting', 'kortom', 'veelgestelde vragen', 'faq', 'conclusion', 'in summary', 'summary', 'wrapping up', 'final thoughts', 'frequently asked', 'conclusão', 'resumo', 'perguntas frequentes' ) );
    foreach ( $woorden as $woord ) {
        if ( '' !== $woord && preg_match( '/(?:^|[^\\p{L}])' . preg_quote( strtolower( $woord ), '/' ) . '(?:[^\\p{L}]|$)/u', $tekst ) ) {
            return true;
        }
    }
    return false;
}

/**
 * Zet de promokaart in de tekst (3.55.0, besluit Stephan 13-11-2026): vóór
 * de tweede H2, met minstens drie alinea's lopende tekst sinds het vorige
 * UX-element en tot het volgende. Past dat daar niet, dan het eerstvolgende
 * punt daarna dat wel voldoet. Nooit na de conclusie of de veelgestelde
 * vragen: voldoet geen punt, dan direct vóór de tweede H2 (of vóór de
 * conclusie of FAQ als er geen tweede H2 vóór staat). Alleen zichtbaar op
 * telefoon en tablet, waar de rechterkolom ontbreekt.
 *
 * @param  string $html  Getoonde inhoud.
 * @param  string $kaart HTML van de kaart.
 * @return string
 */
function sfp_page_config_artikel_promo_in_tekst( $html, $kaart ) {
    if ( '' === $kaart ) {
        return $html;
    }
    $plek = sfp_page_config_artikel_promo_plek( sfp_page_config_artikel_bovenlaag( $html ), strlen( $html ) );
    return substr( $html, 0, $plek ) . $kaart . substr( $html, $plek );
}

/**
 * De plek (tekenpositie) voor de promokaart in de inhoud.
 *
 * @since 3.55.0
 *
 * @param  array $delen  Bovenste laag uit sfp_page_config_artikel_bovenlaag().
 * @param  int   $lengte Lengte van de inhoud.
 * @return int
 */
function sfp_page_config_artikel_promo_plek( array $delen, $lengte ) {
    $minimum = 3;
    $aantal  = count( $delen );

    // Grens: het begin van de conclusie of de FAQ; daarna geen kaart.
    $grens = $aantal;
    foreach ( $delen as $i => $deel ) {
        if ( ! empty( $deel['grens'] ) ) {
            $grens = $i;
            break;
        }
    }

    // De eerste en de tweede H2 vóór de grens.
    $h2 = array();
    for ( $i = 0; $i < $grens && count( $h2 ) < 2; $i++ ) {
        if ( 'kop' === $delen[ $i ]['soort'] && 2 === $delen[ $i ]['niveau'] ) {
            $h2[] = $i;
        }
    }

    // Alinea's sinds het vorige UX-element (vóór onderdeel i) en tot het volgende (vanaf i).
    $ervoor = array_fill( 0, $aantal + 1, 0 );
    $teller = 0;
    for ( $i = 0; $i < $aantal; $i++ ) {
        $ervoor[ $i ] = $teller;
        if ( 'tekst' === $delen[ $i ]['soort'] ) {
            ++$teller;
        } elseif ( 'ux' === $delen[ $i ]['soort'] ) {
            $teller = 0;
        }
    }
    $ervoor[ $aantal ] = $teller;
    $erna              = array_fill( 0, $aantal + 1, 0 );
    $ux_volgt          = array_fill( 0, $aantal + 1, false );
    $teller            = 0;
    $ux                = false;
    for ( $i = $aantal - 1; $i >= 0; $i-- ) {
        if ( 'tekst' === $delen[ $i ]['soort'] ) {
            ++$teller;
        } elseif ( 'ux' === $delen[ $i ]['soort'] ) {
            $teller = 0;
            $ux     = true;
        }
        $erna[ $i ]     = $teller;
        $ux_volgt[ $i ] = $ux;
    }

    // Punt i = direct vóór onderdeel i. Zoeken vanaf de tweede H2 (zonder tweede H2: na de eerste), tot en met de grens.
    $start = isset( $h2[1] ) ? $h2[1] : ( isset( $h2[0] ) ? $h2[0] + 1 : $aantal );
    for ( $i = $start; $i <= $grens; $i++ ) {
        // Alleen tussen tekst en een kop of tekst: niet midden in een reeks UX-elementen.
        if ( $i > 0 && 'tekst' !== $delen[ $i - 1 ]['soort'] ) {
            continue;
        }
        if ( $ervoor[ $i ] >= $minimum && ( $erna[ $i ] >= $minimum || ! $ux_volgt[ $i ] ) ) {
            return $i < $aantal ? $delen[ $i ]['begin'] : (int) $lengte;
        }
    }

    // Geen punt dat voldoet: direct vóór de tweede H2, anders vóór de grens.
    if ( isset( $h2[1] ) ) {
        return $delen[ $h2[1] ]['begin'];
    }
    return $grens < $aantal ? $delen[ $grens ]['begin'] : (int) $lengte;
}

/**
 * De pijlerregel: "Part of Presence in Persuasive speaking". Kiest de
 * diepste categorie van het bericht en haar ouder.
 *
 * @param  WP_Post $post Bericht.
 * @return string        HTML, of '' zonder bruikbare categorie.
 */
function sfp_page_config_artikel_pijlerregel( $post ) {
    // Een pijler (sinds 3.26.0; tekst Guide sinds 3.32.0): Guide in <hoofdpijler>, anders Guide in
    // <Blog> met een link naar de blogpagina, zonder blogpagina alleen Pillar.
    $gids_term = function_exists( 'sfp_page_config_is_gids' ) && 'pijler' === sfp_page_config_vorm( $post ) ? sfp_page_config_is_gids( $post ) : null;
    if ( $gids_term ) {
        $ouder = $gids_term->parent ? get_term( $gids_term->parent, 'category' ) : null;
        if ( $ouder && ! is_wp_error( $ouder ) ) {
            $url  = get_term_link( $ouder );
            $naam = is_wp_error( $url ) ? esc_html( $ouder->name ) : '<a href="' . esc_url( $url ) . '">' . esc_html( $ouder->name ) . '</a>';
            return '<p class="sfp-art-pijler">' . sprintf( esc_html( sfp_page_config_artikel_tekst( 'pijler_regel_in' ) ), $naam ) . '</p>';
        }
        $blog = (int) get_option( 'page_for_posts' );
        if ( $blog > 0 && 'publish' === get_post_status( $blog ) ) {
            $naam = '<a href="' . esc_url( get_permalink( $blog ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $blog ) ) ) . '</a>';
            return '<p class="sfp-art-pijler">' . sprintf( esc_html( sfp_page_config_artikel_tekst( 'pijler_regel_in' ) ), $naam ) . '</p>';
        }
        return '<p class="sfp-art-pijler">' . esc_html( sfp_page_config_artikel_tekst( 'pijler_regel' ) ) . '</p>';
    }
    $termen = get_the_terms( $post, 'category' );
    if ( ! is_array( $termen ) ) {
        return '';
    }
    $standaard = (int) get_option( 'default_category' );
    $keuze     = null;
    $diepte    = -1;
    foreach ( $termen as $term ) {
        if ( (int) $term->term_id === $standaard && count( $termen ) > 1 ) {
            continue;
        }
        $d = count( get_ancestors( $term->term_id, 'category' ) );
        if ( $d > $diepte ) {
            $diepte = $d;
            $keuze  = $term;
        }
    }
    if ( ! $keuze || ( (int) $keuze->term_id === $standaard && 'uncategorized' === $keuze->slug ) ) {
        return '';
    }
    $link  = function ( $term ) {
        $url = get_term_link( $term );
        return is_wp_error( $url ) ? esc_html( $term->name ) : '<a href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a>';
    };
    $ouder = $keuze->parent ? get_term( $keuze->parent, 'category' ) : null;
    if ( $ouder && ! is_wp_error( $ouder ) ) {
        $tekst = sprintf( esc_html( sfp_page_config_artikel_tekst( 'onderdeel_in' ) ), $link( $keuze ), $link( $ouder ) );
    } else {
        $tekst = sprintf( esc_html( sfp_page_config_artikel_tekst( 'onderdeel' ) ), $link( $keuze ) );
    }
    return '<p class="sfp-art-pijler">' . $tekst . '</p>';
}

/**
 * Link naar de auteur: de website uit het profiel, anders de auteurspagina.
 *
 * @param  int $auteur Gebruikers-ID.
 * @return string
 */
function sfp_page_config_artikel_auteur_url( $auteur ) {
    $url = (string) get_the_author_meta( 'user_url', $auteur );
    return '' !== $url ? $url : get_author_posts_url( $auteur );
}

/*
=========================================================================
 * Onderdelen
 * ====================================================================== */

/**
 * De kopkaart.
 *
 * @param  WP_Post $post         Bericht.
 * @param  array   $hoofdstukken Hoofdstukken (voor de warming-up).
 * @return string
 */
function sfp_page_config_artikel_kopkaart( $post, array $hoofdstukken ) {
    $t      = 'sfp_page_config_artikel_tekst';
    $auteur = (int) $post->post_author;
    $naam   = get_the_author_meta( 'display_name', $auteur );
    $rol    = trim( (string) get_user_meta( $auteur, 'sfp_rol', true ) );
    $url    = get_permalink( $post );
    $titel  = get_the_title( $post );

    // Wie en wanneer.
    $foto = '';
    $wie  = '';
    if ( $auteur && '' !== (string) $naam ) {
        $foto = get_avatar(
            $auteur,
            44,
            '',
            $naam,
            array(
                'class'   => 'sfp-art-kop__foto',
                'loading' => 'eager',
            )
        );
        $wie  = '<div class="sfp-art-kop__naam">' . sprintf( esc_html( $t( 'door' ) ), '<a href="' . esc_url( sfp_page_config_artikel_auteur_url( $auteur ) ) . '">' . esc_html( $naam ) . '</a>' )
            . ( '' !== $rol ? '<span class="sfp-art-kop__rol">' . esc_html( $rol ) . '</span>' : '' ) . '</div>';
    }

    // get_post_timestamp() werkt ook bij een concept, dat nog geen GMT-datum heeft.
    $gepubliceerd = (int) get_post_timestamp( $post, 'date' );
    // Sinds 3.40.0: de laatste inhoudelijke herziening (veld), anders de laatste opslag.
    $bijgewerkt = function_exists( 'sfp_page_config_herzien' ) ? sfp_page_config_herzien( $post ) : (int) get_post_timestamp( $post, 'modified' );
    if ( ! $gepubliceerd ) {
        $gepubliceerd = time();
    }
    if ( ! $bijgewerkt ) {
        $bijgewerkt = $gepubliceerd;
    }
    $meta = '<span><time datetime="' . esc_attr( wp_date( 'c', $gepubliceerd ) ) . '">' . esc_html( sprintf( $t( 'gepubliceerd' ), wp_date( 'j M Y', $gepubliceerd ) ) ) . '</time></span>';
    if ( wp_date( 'Ymd', $bijgewerkt ) > wp_date( 'Ymd', $gepubliceerd ) ) {
        $meta .= '<span><time datetime="' . esc_attr( wp_date( 'c', $bijgewerkt ) ) . '">' . esc_html( sprintf( $t( 'bijgewerkt' ), wp_date( 'j M Y', $bijgewerkt ) ) ) . '</time></span>';
    }
    $meta .= '<i class="sfp-art-kop__breek" aria-hidden="true"></i>';
    $meta .= '<span class="sfp-art-kop__leestijd">' . esc_html( sprintf( $t( 'leestijd' ), sfp_page_config_artikel_leestijd( $post->post_content ) ) ) . '</span>';

    // Sinds 3.44.0: met een vastgelegde controle opent het label het
    // factcheckpaneel, anders linkt het naar de redactionele verantwoording.
    $meta .= sfp_page_config_factcheck_label( $post );

    $affiliate = function_exists( 'sfp_page_config_affiliate_regel' ) ? sfp_page_config_affiliate_regel( $post ) : '';

    // Acties en panelen. Het factcheckpaneel staat vooraan (3.44.0).
    $acties  = '';
    $panelen = sfp_page_config_factcheck_paneel( $post );
    $knop    = function ( $id, $icoon, $lang, $kort = '' ) {
        $label = '' === $kort ? '<span>' . $lang . '</span>' : '<span class="sfp-lang">' . $lang . '</span><span class="sfp-kort">' . $kort . '</span>';
        // Sinds 3.39.0 met title: op een telefoon staat alleen het icoon.
        return '<button type="button" class="sfp-art-actie" title="' . esc_attr( wp_strip_all_tags( $lang ) ) . '" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" data-sfp-paneel data-sfp-groep="kop">' . sfp_page_config_artikel_icoon( $icoon ) . $label . '</button>';
    };

    // Delen.
    $acties .= $knop( 'sfp-art-paneel-delen', 'delen', esc_html( $t( 'delen' ) ) );
    $kanalen = '';
    foreach ( sfp_page_config_artikel_deelkanalen( $url, $titel ) as $kanaal ) {
        $kanalen .= '<a href="' . esc_url( $kanaal[2] ) . '" target="_blank" rel="noopener">' . sfp_page_config_artikel_icoon( $kanaal[0] ) . '<span>' . esc_html( $kanaal[1] ) . '</span></a>';
    }
    $kanalen .= '<a href="' . esc_url( 'mailto:?subject=' . rawurlencode( $titel ) . '&body=' . rawurlencode( $url ) ) . '">' . sfp_page_config_artikel_icoon( 'mail' ) . '<span>' . esc_html( $t( 'email' ) ) . '</span></a>';
    $kanalen .= '<button type="button" data-sfp-kopieer="' . esc_url( $url ) . '" data-sfp-klaar="' . esc_attr( $t( 'link_gekopieerd' ) ) . '">' . sfp_page_config_artikel_icoon( 'link' ) . '<span>' . esc_html( $t( 'link_kopieren' ) ) . '</span></button>';
    $panelen .= '<div class="sfp-art-paneel" id="sfp-art-paneel-delen" hidden><div class="sfp-art-deel">' . $kanalen . '</div></div>';

    // Voorkeursbron bij Google.
    if ( '1' === (string) sfp_page_config_get_setting( 'artikel_voorkeursbron', '' ) ) {
        $host    = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
        $acties .= '<a class="sfp-art-actie" title="' . esc_attr( $t( 'favoriet' ) ) . '" href="' . esc_url( 'https://www.google.com/preferences/source?q=' . rawurlencode( $host ) ) . '" target="_blank" rel="noopener">' . sfp_page_config_artikel_icoon( 'google' ) . '<span class="sfp-lang">' . esc_html( $t( 'favoriet' ) ) . '</span><span class="sfp-kort">' . esc_html( $t( 'favoriet_kort' ) ) . '</span></a>';
    }

    // Toegankelijkheid (3.29.2, wens Stephan 7-11: de rij op één regel): een
    // chip met alleen een icoon, achteraan, opent het paneel met de
    // tekstgrootte (Normaal, Groter, Grootst; keuze blijft in de browser) en
    // later het voorlezen. Het kleine script zet de keuze al vóór de inhoud.
    $toegang  = '';
    $groottes = '';
    foreach ( array(
        ''        => 'tekst_normaal',
        'groter'  => 'tekst_groter',
        'grootst' => 'tekst_grootst',
    ) as $waarde => $sleutel ) {
        $groottes .= '<button type="button" data-sfp-tekstgrootte="' . esc_attr( $waarde ) . '" aria-pressed="' . ( '' === $waarde ? 'true' : 'false' ) . '">' . esc_html( $t( $sleutel ) ) . '</button>';
    }
    $toegang .= '<button type="button" class="sfp-art-actie sfp-art-actie--icoon" aria-expanded="false" aria-controls="sfp-art-paneel-toegang" data-sfp-paneel data-sfp-groep="kop" aria-label="' . esc_attr( $t( 'toegankelijkheid' ) ) . '" title="' . esc_attr( $t( 'toegankelijkheid' ) ) . '">' . sfp_page_config_artikel_icoon( 'toegang' ) . '</button>';
    $panelen .= '<div class="sfp-art-paneel" id="sfp-art-paneel-toegang" hidden><div class="sfp-art-toegang"><span class="sfp-blok-label">' . esc_html( $t( 'tekstgrootte' ) ) . '</span><div class="sfp-art-tekst" role="group" aria-label="' . esc_attr( $t( 'tekstgrootte' ) ) . '">' . $groottes . '</div></div></div>'
        . '<script nowprocket>try{var g=localStorage.getItem("sfp_tekstgrootte");if(g==="groter"||g==="grootst"){document.documentElement.classList.add("sfp-tekst--"+g);}}catch(e){}</script>';

    // Pijler: de Thermometer staat op de plek van de warming-up (besluit
    // Stephan 18-10-2026). De zelftest staat op een pijler alleen in de promokaart.
    $pijler = function_exists( 'sfp_page_config_vorm' ) && 'pijler' === sfp_page_config_vorm( $post );
    $thermo = $pijler && function_exists( 'sfp_page_config_thermometer' ) ? sfp_page_config_thermometer() : null;
    if ( $thermo ) {
        // Vooraan in de rij, links van Delen (wens Stephan 19-10-2026).
        $acties   = $knop( 'sfp-art-paneel-thermo', 'thermo', esc_html( sprintf( $t( 'thermo_n' ), count( $thermo['stellingen'] ) ) ), esc_html( $t( 'thermo' ) ) ) . $acties;
        $panelen .= sfp_page_config_thermometer_paneel( $thermo, $hoofdstukken );
    }

    // Warming-up (niet op een pijler).
    $vragen = ! $pijler && function_exists( 'sfp_page_config_warming_up_verzamel' ) ? sfp_page_config_warming_up_verzamel() : array();
    if ( $vragen ) {
        $titels = array();
        foreach ( $hoofdstukken as $h ) {
            $titels[ $h['id'] ] = $h['titel'];
        }
        $aantal = count( $vragen );
        // Sinds 3.29.2 het korte label op elk scherm (de rij past dan op één regel); het aantal vragen staat in het paneel.
        $acties .= str_replace( 'class="sfp-art-actie"', 'class="sfp-art-actie" aria-label="' . esc_attr( sprintf( $t( 'warm' ), $aantal ) ) . '"', $knop( 'sfp-art-paneel-warm', 'vraag', esc_html( $t( 'warm_kort' ) ) ) );
        // Een klik op een antwoord gaat door naar de volgende vraag. Na de
        // laatste vraag volgt de uitslag: per vraag het gekozen antwoord en
        // het hoofdstuk waar het antwoord staat.
        $stip    = '';
        $blokken = '';
        $uitslag = '';
        foreach ( $vragen as $i => $vraag ) {
            $stip  .= '<i' . ( 0 === $i ? ' class="aan"' : '' ) . '></i>';
            $opties = '';
            foreach ( $vraag['opties'] as $optie ) {
                $opties .= '<button type="button" aria-pressed="false">' . esc_html( $optie ) . '</button>';
            }
            $hint = '';
            if ( '' !== $vraag['anker'] && isset( $titels[ $vraag['anker'] ] ) ) {
                $hint = '<span class="sfp-art-warm__hint">' . sprintf( esc_html( $t( 'antwoord_in' ) ), '<a href="#' . esc_attr( $vraag['anker'] ) . '">' . esc_html( $titels[ $vraag['anker'] ] ) . '</a>' ) . '</span>';
            }
            $blokken .= '<div class="sfp-art-warm__vraag"' . ( 0 === $i ? '' : ' hidden' ) . '><b>' . esc_html( $vraag['vraag'] ) . '</b><div class="sfp-art-warm__opties">' . $opties . '</div></div>';
            $uitslag .= '<li><b>' . esc_html( $vraag['vraag'] ) . '</b><span class="sfp-art-warm__keuze">' . sprintf( esc_html( $t( 'jouw_antwoord' ) ), '<i></i>' ) . '</span>' . $hint . '</li>';
        }
        $eerste   = $hoofdstukken ? $hoofdstukken[0]['id'] : '';
        $panelen .= '<div class="sfp-art-paneel" id="sfp-art-paneel-warm" hidden><div class="sfp-art-warm" data-sfp-begin="' . esc_attr( $eerste ) . '">'
            . '<div class="sfp-art-warm__kop"><span>' . sprintf( esc_html( $t( 'vraag_van' ) ), '<b class="sfp-art-warm__nr">1</b>', $aantal ) . '</span><span class="sfp-art-warm__stip" aria-hidden="true">' . $stip . '</span></div>'
            . $blokken
            . '<div class="sfp-art-warm__uitslag" hidden><span class="sfp-blok-label" tabindex="-1">' . esc_html( $t( 'jouw_antwoorden' ) ) . '</span><ol>' . $uitslag . '</ol>'
            . '<div class="sfp-art-warm__voet"><button type="button" class="sfp-art-warm__volgende">' . esc_html( $t( 'start_lezen' ) ) . '</button></div></div>'
            . '</div></div>';
    }

    // Bronnen.
    $bronnen = sfp_page_config_artikel_bronnen( $post->post_content );
    if ( $bronnen ) {
        $acties  .= $knop( 'sfp-art-paneel-bronnen', 'bron', esc_html( sprintf( $t( 'bronnen' ), count( $bronnen ) ) ) );
        $panelen .= '<div class="sfp-art-paneel" id="sfp-art-paneel-bronnen" hidden><ol class="sfp-art-bronnen"><li>' . implode( '</li><li>', $bronnen ) . '</li></ol></div>';
    }

    return '<div class="sfp-art-kop"><div class="sfp-art-kop__wie' . ( '' === $foto ? ' sfp-art-kop__wie--zonder-foto' : '' ) . '">' . $foto . $wie . '<div class="sfp-art-kop__meta">' . $meta . '</div>' . $affiliate . '</div>'
        . '<div class="sfp-art-acties">' . $acties . $toegang . '</div>' . $panelen . '</div>';
}

/**
 * De rechterkolom: inhoudsopgave, bronnen en promokaart.
 *
 * @param  WP_Post $post         Bericht.
 * @param  array   $hoofdstukken Hoofdstukken.
 * @return string                HTML, of '' als er niets te tonen is.
 */
function sfp_page_config_artikel_zijkolom( $post, array $hoofdstukken ) {
    $t   = 'sfp_page_config_artikel_tekst';
    $toc = '';
    if ( count( $hoofdstukken ) >= 2 ) {
        $items = '';
        foreach ( $hoofdstukken as $h ) {
            $onder = '';
            if ( ! empty( $h['sub'] ) ) {
                foreach ( $h['sub'] as $o ) {
                    $onder .= '<li><a href="#' . esc_attr( $o['id'] ) . '">' . esc_html( $o['titel'] ) . '</a></li>';
                }
                $onder = '<ol class="sfp-art-toc__sub">' . $onder . '</ol>';
            }
            $items .= '<li><a href="#' . esc_attr( $h['id'] ) . '">' . esc_html( $h['titel'] ) . '</a>' . $onder . '</li>';
        }
        $toc = '<nav class="sfp-art-toc" aria-label="' . esc_attr( $t( 'inhoud' ) ) . '"><div class="sfp-blok-label sfp-art-toc__kop">' . esc_html( $t( 'inhoud' ) ) . ' <span>' . esc_html( sprintf( $t( 'minuten' ), sfp_page_config_artikel_leestijd( $post->post_content ) ) ) . '</span></div><ol>' . $items . '</ol></nav>';
    }
    // Bronnen: één regel onder de inhoudsopgave, die de lijst ter plekke openklapt.
    $bron    = '';
    $bronnen = sfp_page_config_artikel_bronnen( $post->post_content );
    if ( $bronnen ) {
        $bron = '<div class="sfp-art-zijbron"><button type="button" class="sfp-art-zijbron__knop" aria-expanded="false" aria-controls="sfp-art-zijbron-lijst" data-sfp-paneel>'
            . sfp_page_config_artikel_icoon( 'bron' ) . '<span>' . esc_html( sprintf( $t( 'bronnen' ), count( $bronnen ) ) ) . '</span></button>'
            . '<ol class="sfp-art-bronnen" id="sfp-art-zijbron-lijst" hidden><li>' . implode( '</li><li>', $bronnen ) . '</li></ol></div>';
    }
    $promo = sfp_page_config_artikel_promokaart( 'zij', $post );
    if ( '' === $toc && '' === $bron && '' === $promo ) {
        return '';
    }
    return '<aside class="sfp-artikel__zij" aria-label="' . esc_attr( $t( 'zij_label' ) ) . '">' . $toc . $bron . $promo . '</aside>';
}

/**
 * De hoofdstukbalk voor telefoon en tablet: een lijst-icoon met de titel van
 * het hoofdstuk; een tik opent de lijst met hoofdstukken. Bovenaan de lijst
 * staat "terug naar boven".
 *
 * @param  array $hoofdstukken Hoofdstukken.
 * @return string
 */
function sfp_page_config_artikel_balk( array $hoofdstukken ) {
    if ( count( $hoofdstukken ) < 2 ) {
        return '';
    }
    $t     = 'sfp_page_config_artikel_tekst';
    $items = '<li class="sfp-art-balk__top"><a href="#page" data-sfp-top>' . esc_html( $t( 'naar_boven' ) ) . '</a></li>';
    foreach ( $hoofdstukken as $n => $h ) {
        if ( empty( $h['sub'] ) ) {
            $items .= '<li><a href="#' . esc_attr( $h['id'] ) . '">' . esc_html( $h['titel'] ) . '</a></li>';
            continue;
        }
        // Een hoofdstuk met onderdelen: de link plus een knop die de onderdelen open- en dichtklapt (start dicht).
        $lijst = '';
        foreach ( $h['sub'] as $o ) {
            $lijst .= '<li><a href="#' . esc_attr( $o['id'] ) . '">' . esc_html( $o['titel'] ) . '</a></li>';
        }
        $id     = 'sfp-art-balk-sub-' . ( (int) $n + 1 );
        $items .= '<li class="sfp-art-balk__met-sub"><div class="sfp-art-balk__hfd"><a href="#' . esc_attr( $h['id'] ) . '">' . esc_html( $h['titel'] ) . '</a>'
            . '<button type="button" class="sfp-art-balk__klap" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" aria-label="' . esc_attr( sprintf( $t( 'onderdelen' ), $h['titel'] ) ) . '"></button></div>'
            . '<ol class="sfp-art-balk__sub" id="' . esc_attr( $id ) . '" hidden>' . $lijst . '</ol></li>';
    }
    return '<nav class="sfp-art-balk" id="sfp-art-balk" aria-label="' . esc_attr( $t( 'inhoud' ) ) . '" hidden>'
        . '<ol class="sfp-art-balk__lijst" id="sfp-art-balk-lijst" hidden>' . $items . '</ol>'
        . '<div class="sfp-art-balk__rij">'
        . '<button type="button" class="sfp-art-balk__titel" aria-expanded="false" aria-controls="sfp-art-balk-lijst">' . sfp_page_config_artikel_icoon( 'lijst' ) . '<span></span></button>'
        . '</div></nav>';
}

/**
 * De auteurskaart. De bio komt uit het gebruikersprofiel; regels die met
 * √ beginnen worden de feitenlijst.
 *
 * @param  WP_Post $post Bericht.
 * @return string        HTML, of '' zonder bio.
 */
function sfp_page_config_artikel_auteurskaart( $post ) {
    $auteur = (int) $post->post_author;
    $bio    = trim( (string) get_the_author_meta( 'description', $auteur ) );
    if ( '' === $bio ) {
        return '';
    }
    $t          = 'sfp_page_config_artikel_tekst';
    $naam       = get_the_author_meta( 'display_name', $auteur );
    $voornaam   = trim( (string) get_the_author_meta( 'first_name', $auteur ) );
    $toegestaan = array(
        'a'      => array( 'href' => true ),
        'em'     => array(),
        'strong' => array(),
        'br'     => array(),
    );
    $alineas    = array();
    $feiten     = array();
    foreach ( preg_split( '/\r\n|\r|\n|<br\s*\/?>/i', $bio ) as $regel ) {
        $regel = trim( $regel );
        if ( '' === $regel ) {
            continue;
        }
        if ( 0 === strpos( $regel, '√' ) ) {
            $feiten[] = trim( preg_replace( '/^√\s*/u', '', $regel ) );
        } else {
            $alineas[] = $regel;
        }
    }
    $tekst = '';
    foreach ( $alineas as $alinea ) {
        $tekst .= '<p>' . wp_kses( $alinea, $toegestaan ) . '</p>';
    }
    if ( $feiten ) {
        $tekst .= '<ul>';
        foreach ( $feiten as $feit ) {
            $tekst .= '<li>' . wp_kses( $feit, $toegestaan ) . '</li>';
        }
        $tekst .= '</ul>';
    }
    $tekst .= '<a class="sfp-pijl" href="' . esc_url( sfp_page_config_artikel_auteur_url( $auteur ) ) . '">' . esc_html( sprintf( $t( 'meer_over' ), '' !== $voornaam ? $voornaam : $naam ) ) . '</a>';

    return '<section class="sfp-art-auteur" aria-labelledby="sfp-art-auteur-kop">'
        . get_avatar( $auteur, 72, '', $naam, array( 'loading' => 'lazy' ) )
        . '<div class="sfp-art-auteur__kop"><span class="sfp-blok-label">' . esc_html( $t( 'auteur' ) ) . '</span><h3 id="sfp-art-auteur-kop">' . esc_html( $naam ) . '</h3></div>'
        . '<div class="sfp-art-auteur__tekst">' . $tekst . '</div></section>';
}

/**
 * De voetregels: verantwoording en onderwerpen.
 *
 * @param  WP_Post $post Bericht.
 * @return string
 */
function sfp_page_config_artikel_voetregels( $post ) {
    $t     = 'sfp_page_config_artikel_tekst';
    $links = '';
    foreach ( array(
        'artikel_redactie'     => 'redactiebeleid',
        'artikel_bibliografie' => 'bibliografie',
    ) as $sleutel => $tekst ) {
        $url = sfp_page_config_link_instelling( $sleutel );
        if ( '' !== $url ) {
            $links .= '<a href="' . esc_url( $url ) . '">' . esc_html( $t( $tekst ) ) . '</a>';
        }
    }
    $rijen = '<div class="sfp-art-voet__rij sfp-art-voet__rij--bron"><span class="sfp-blok-label">' . sfp_page_config_artikel_icoon( 'vink' ) . esc_html( $t( 'onderbouwd' ) ) . '</span><p>' . esc_html( $t( 'onderbouwd_zin' ) ) . '</p>'
        . ( '' !== $links ? '<p class="sfp-art-voet__links">' . $links . '</p>' : '' ) . '</div>';

    $tags = get_the_terms( $post, 'post_tag' );
    if ( is_array( $tags ) && $tags ) {
        $onderwerpen = '';
        foreach ( $tags as $tag ) {
            $url = get_term_link( $tag );
            if ( ! is_wp_error( $url ) ) {
                $onderwerpen .= '<a href="' . esc_url( $url ) . '">' . esc_html( $tag->name ) . '</a>';
            }
        }
        if ( '' !== $onderwerpen ) {
            $rijen .= '<div class="sfp-art-voet__rij sfp-art-voet__rij--onderwerpen"><span class="sfp-blok-label">' . sfp_page_config_artikel_icoon( 'label' ) . esc_html( $t( 'onderwerpen' ) ) . '</span><p class="sfp-art-voet__links">' . $onderwerpen . '</p></div>';
        }
    }
    return '<div class="sfp-art-voet">' . $rijen . '</div>';
}

/*
=========================================================================
 * Het artikel
 * ====================================================================== */

/**
 * Bouw het hele artikel op. Aangeroepen vanuit includes/artikel-sjabloon.php,
 * binnen de lus.
 *
 * @param  WP_Post $post Bericht.
 * @return string
 */
function sfp_page_config_artikel_render( $post ) {
    // Eerst de inhoud: de blokken melden daarbij wat de kopkaart nodig heeft.
    $inhoud = apply_filters( 'the_content', get_the_content( null, false, $post ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- kernfilter.
    $inhoud = str_replace( ']]>', ']]&gt;', $inhoud );

    if ( post_password_required( $post ) ) {
        return '<article id="post-' . (int) $post->ID . '" class="' . esc_attr( implode( ' ', get_post_class( 'sfp-artikel sfp-artikel--zonder-zij', $post ) ) ) . '"><div class="sfp-artikel__raster"><div class="sfp-artikel__kolom"><h1 class="entry-title sfp-art-titel">' . get_the_title( $post ) . '</h1><div class="entry-content clear sfp-art-inhoud">' . $inhoud . '</div></div></div></article>';
    }

    list( $inhoud, $hoofdstukken ) = sfp_page_config_artikel_hoofdstukken( $inhoud, sfp_page_config_artikel_hoofdstuktitels( $post->post_content ), sfp_page_config_artikel_subkoppen( $post->post_content ) );
    $inhoud                        = sfp_page_config_artikel_promo_in_tekst( $inhoud, sfp_page_config_artikel_promokaart( 'inline', $post ) );
    if ( function_exists( 'sfp_page_config_vorm' ) && 'pijler' === sfp_page_config_vorm( $post ) ) {
        $inhoud = sfp_page_config_gids_na_lead( $inhoud, sfp_page_config_gids_kaart( $post ) );
    }

    // Vervolgblok: het vervolg van de pijler uit SFP Beheer
    // (includes/vervolg.php). De actie blijft bestaan voor andere code.
    ob_start();
    /**
     * Plek voor het vervolgblok onder een artikel.
     *
     * @param WP_Post $post Het bericht.
     */
    do_action( 'sfp_artikel_vervolg', $post );
    $vervolg = trim( (string) ob_get_clean() );

    $affiliate = function_exists( 'sfp_page_config_affiliate_uitleg' ) ? sfp_page_config_affiliate_uitleg( $post ) : '';
    // Een begrip is geen artikel: geen kopkaart, inhoudsopgave, hoofdstukbalk
    // of auteurskaart; de maker staat in de definitie (vorm Begrip, 3.7.0).
    $begrip = function_exists( 'sfp_page_config_is_begrip' ) && sfp_page_config_is_begrip( $post );
    // Een tool (vorm Tool, 3.8.0): de tool zelf boven de tekst, geen kopkaart,
    // inhoudsopgave, promokaart of zijkolom; de makerskaart Made by onderaan,
    // daarna Andere tools en het vervolg.
    $tool = function_exists( 'sfp_page_config_is_tool_vorm' ) && sfp_page_config_is_tool_vorm( $post );
    // Een begrip krijgt sinds 3.28.0 dezelfde zijkolom als een artikel
    // (inhoudsopgave, bronnen, promokaart); tot 3.27.1 alleen de promokaart,
    // waardoor een begrip zonder boek gecentreerd zonder zijkolom stond.
    $zij = $tool ? '' : sfp_page_config_artikel_zijkolom( $post, $hoofdstukken );
    // De kaartmaker (variant printkaarten, 3.87.1) houdt zijn voorbeeld rechts
    // in beeld, zoals de inhoudsopgave bij een artikel: een lege zijkolom
    // waar het script het voorbeeld in zet. De tekst staat dan links.
    $pk_zij = $tool && function_exists( 'sfp_page_config_printkaarten_zijkolom' ) ? sfp_page_config_printkaarten_zijkolom( $post ) : '';
    if ( '' !== $pk_zij ) {
        $zij = $pk_zij;
    }
    $kaal = $begrip || $tool;

    $html  = '<article id="post-' . (int) $post->ID . '" class="' . esc_attr( implode( ' ', get_post_class( 'sfp-artikel' . ( $begrip ? ' sfp-artikel--begrip' : '' ) . ( $tool ? ' sfp-artikel--tool' : '' ) . ( '' !== $pk_zij ? ' sfp-artikel--pk-zij' : '' ) . ( '' === $zij ? ' sfp-artikel--zonder-zij' : '' ), $post ) ) ) . '">';
    $html .= '<div class="sfp-artikel__raster"><div class="sfp-artikel__kolom">';
    $html .= $tool ? sfp_page_config_tool_pijlerregel( $post ) : ( $begrip ? sfp_page_config_begrip_pijlerregel( $post ) : sfp_page_config_artikel_pijlerregel( $post ) );
    $titel = get_the_title( $post );
    $html .= '<h1 class="entry-title sfp-art-titel">' . ( function_exists( 'sfp_page_config_leestekens' ) ? sfp_page_config_leestekens( $titel, true ) : $titel ) . '</h1>';
    $html .= $tool ? sfp_page_config_tool_ondertitel( $post ) . sfp_page_config_tool_html( $post ) : '';
    $html .= $kaal ? '' : sfp_page_config_artikel_kopkaart( $post, $hoofdstukken );
    $html .= '<div class="entry-content clear sfp-art-inhoud">' . $inhoud . '</div>';
    $html .= $affiliate;
    $html .= $begrip ? sfp_page_config_begrip_leesverder( $post ) : '';
    $html .= $tool ? sfp_page_config_tool_makerskaart( $post ) . sfp_page_config_tool_andere( $post ) : '';
    $html .= '' !== $vervolg ? '<div class="sfp-art-vervolg">' . $vervolg . '</div>' : '';
    $html .= $kaal ? '' : sfp_page_config_artikel_auteurskaart( $post );
    $html .= sfp_page_config_artikel_voetregels( $post );
    $html .= '</div>' . $zij . '</div></article>';
    $html .= $kaal ? '' : sfp_page_config_artikel_balk( $hoofdstukken );

    return $html;
}

/*
=========================================================================
 * Instellingen en stand via REST
 * ====================================================================== */

/**
 * De instellingen van de artikelopmaak, met hun soort.
 *
 * @return array<string, string> sleutel => vink, url, tekst, lang, getal of regels.
 */
function sfp_page_config_artikel_instellingen() {
    return array(
        'artikel_aan'              => 'vink',
        'artikel_voorkeursbron'    => 'vink',
        'artikel_factcheck_url'    => 'url',
        'artikel_redactie_url'     => 'url',
        'artikel_bibliografie_url' => 'url',
        'artikel_promo_beeld'      => 'getal',
        'artikel_promo_label'      => 'tekst',
        'artikel_promo_titel'      => 'tekst',
        'artikel_promo_tekst'      => 'lang',
        'artikel_promo_linktekst'  => 'tekst',
        'artikel_promo_url'        => 'url',
        'artikel_promo_vorm'       => 'promovorm',
        'artikel_promo2_beeld'     => 'getal',
        'artikel_promo2_label'     => 'tekst',
        'artikel_promo2_titel'     => 'tekst',
        'artikel_promo2_tekst'     => 'lang',
        'artikel_promo2_linktekst' => 'tekst',
        'artikel_promo2_url'       => 'url',
        'artikel_promo2_pagina'    => 'getal',
        'artikel_promo2_vorm'      => 'promovorm',
        'promo_vorm_artikel'       => 'promokeuze',
        'promo_vorm_pijler'        => 'promokeuze',
        'promo_vorm_begrip'        => 'promokeuze',
        'promo_vorm_tool'          => 'promokeuze',
        'kop_leestekens'           => 'vink',
        'affiliate_patronen'       => 'regels',
        'affiliate_regel'          => 'tekst',
        'affiliate_uitleg'         => 'lang',
        'update_kanaal'            => 'kanaal',
    );
}

/**
 * Schoon de instellingen van de artikelopmaak op.
 *
 * @param  array $input Ruwe invoer.
 * @return array        Alleen de sleutels van de artikelopmaak.
 */
function sfp_page_config_artikel_sanitize( $input ) {
    $schoon  = array();
    $input   = is_array( $input ) ? $input : array();
    $bewaard = get_option( 'sfp_settings', array() );
    $bewaard = is_array( $bewaard ) ? $bewaard : array();
    // Het instellingenformulier stuurt een niet-aangevinkt vakje niet mee;
    // daar betekent ontbreken "uit". Elders (REST, een andere opslag van
    // sfp_settings) betekent ontbreken: laat de bewaarde waarde staan.
    $formulier = ! empty( $input['artikel_formulier'] );
    foreach ( sfp_page_config_artikel_instellingen() as $sleutel => $soort ) {
        if ( ! array_key_exists( $sleutel, $input ) && ! ( $formulier && 'vink' === $soort ) ) {
            $schoon[ $sleutel ] = isset( $bewaard[ $sleutel ] ) ? $bewaard[ $sleutel ] : '';
            continue;
        }
        $ruw = isset( $input[ $sleutel ] ) ? $input[ $sleutel ] : '';
        switch ( $soort ) {
            case 'vink':
                $schoon[ $sleutel ] = ! empty( $ruw ) && 'false' !== $ruw ? '1' : '';
                break;
            case 'url':
                $schoon[ $sleutel ] = esc_url_raw( trim( (string) $ruw ) );
                break;
            case 'getal':
                $schoon[ $sleutel ] = absint( $ruw ) ? (string) absint( $ruw ) : '';
                break;
            case 'lang':
                $schoon[ $sleutel ] = sanitize_textarea_field( (string) $ruw );
                break;
            case 'regels':
                $regels             = is_array( $ruw ) ? $ruw : preg_split( '/\r\n|\r|\n/', (string) $ruw );
                $regels             = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', array_map( 'trim', $regels ) ), 'strlen' ) ) );
                $schoon[ $sleutel ] = implode( "\n", $regels );
                break;
            case 'kanaal':
                $schoon[ $sleutel ] = 'proef' === $ruw ? 'proef' : '';
                break;
            case 'promovorm':
                $schoon[ $sleutel ] = 'rond' === $ruw ? 'rond' : '';
                break;
            case 'promokeuze':
                $schoon[ $sleutel ] = in_array( $ruw, array( 'site', 'tweede', 'geen' ), true ) ? $ruw : '';
                break;
            default:
                $schoon[ $sleutel ] = sanitize_text_field( (string) $ruw );
        }
    }
    return $schoon;
}

add_action( 'rest_api_init', 'sfp_page_config_artikel_rest' );

/**
 * REST-routes voor beheerders:
 *
 *   GET  /sfp/v1/artikel/instellingen   de instellingen en wat de server kan
 *   POST /sfp/v1/artikel/instellingen   een of meer instellingen bijwerken
 */
function sfp_page_config_artikel_rest() {
    $mag = function () {
        return current_user_can( 'manage_options' );
    };
    register_rest_route(
        'sfp/v1',
        '/artikel/instellingen',
        array(
            array(
                'methods'             => 'GET',
                'permission_callback' => $mag,
                'callback'            => 'sfp_page_config_artikel_rest_lees',
            ),
            array(
                'methods'             => 'POST',
                'permission_callback' => $mag,
                'callback'            => 'sfp_page_config_artikel_rest_schrijf',
            ),
        )
    );
}

/**
 * Lees de instellingen en de stand.
 *
 * @return WP_REST_Response
 */
function sfp_page_config_artikel_rest_lees() {
    $alle = get_option( 'sfp_settings', array() );
    $uit  = array();
    foreach ( array_keys( sfp_page_config_artikel_instellingen() ) as $sleutel ) {
        $uit[ $sleutel ] = isset( $alle[ $sleutel ] ) ? $alle[ $sleutel ] : '';
    }
    return rest_ensure_response(
        array(
            'versie'       => SFP_PAGE_CONFIG_VERSION,
            'taal'         => sfp_page_config_taal(),
            'instellingen' => $uit,
            'affiliate'    => function_exists( 'sfp_page_config_affiliate_teksten' ) ? sfp_page_config_affiliate_teksten() : null,
            'deelbeeld'    => function_exists( 'sfp_page_config_deelbeeld_stand' ) ? sfp_page_config_deelbeeld_stand() : null,
        )
    );
}

/**
 * Werk instellingen bij. Alleen de meegestuurde sleutels veranderen.
 *
 * @param  WP_REST_Request $verzoek Verzoek.
 * @return WP_REST_Response
 */
function sfp_page_config_artikel_rest_schrijf( WP_REST_Request $verzoek ) {
    $alle   = get_option( 'sfp_settings', array() );
    $alle   = is_array( $alle ) ? $alle : array();
    $bekend = sfp_page_config_artikel_instellingen();
    $invoer = array();
    $gewoon = (array) $verzoek->get_json_params() + (array) $verzoek->get_body_params();
    foreach ( $bekend as $sleutel => $soort ) {
        $invoer[ $sleutel ] = array_key_exists( $sleutel, $gewoon ) ? $gewoon[ $sleutel ] : ( isset( $alle[ $sleutel ] ) ? $alle[ $sleutel ] : '' );
    }
    $alle = array_merge( $alle, sfp_page_config_artikel_sanitize( $invoer ) );
    update_option( 'sfp_settings', $alle );
    if ( class_exists( 'SFP_Page_Config_Updater' ) ) {
        SFP_Page_Config_Updater::wis_cache();
    }
    return sfp_page_config_artikel_rest_lees();
}

/**
 * De kopinstelling sfpTocH3: bij een H2 de H3's eronder in de inhoudsopgave.
 * Standaard aan (3.68.0); uit staat als false in het blok. Geregistreerd zodat
 * de blok- en REST-laag hem kennen.
 */
add_filter(
    'register_block_type_args',
    function ( $args, $naam ) {
        if ( 'core/heading' === $naam ) {
            $args['attributes']             = isset( $args['attributes'] ) ? $args['attributes'] : array();
            $args['attributes']['sfpTocH3'] = array(
                'type'    => 'boolean',
                'default' => true,
            );
        }
        return $args;
    },
    10,
    2
);
