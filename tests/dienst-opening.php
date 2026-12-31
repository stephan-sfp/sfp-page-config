<?php
/**
 * Controleer de leesvolgorde van de witte dienstenheld zonder WordPress.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );

/**
 * Controleer de registratie van de blokfilter.
 *
 * @throws RuntimeException Bij een onverwachte filter.
 *
 * @param string $haak De naam van de filter.
 * @param string $functie De callback.
 * @param int    $prioriteit Het uitvoermoment.
 */
function add_filter( $haak, $functie, $prioriteit ) {
    if ( 'render_block_sfp/held' !== $haak || 'sfp_page_config_dienst_opening' !== $functie || 30 !== $prioriteit ) {
        throw new RuntimeException( 'Onverwachte blokfilter.' );
    }
}

/**
 * Houd bij of de oude kopverkleining buiten werking wordt gesteld.
 *
 * @throws RuntimeException Bij een onverwachte actie.
 *
 * @param string $haak De naam van de actie.
 * @param string $functie De callback.
 * @param int    $prioriteit Het uitvoermoment.
 */
function remove_action( $haak, $functie, $prioriteit ) {
    if ( 'wp_footer' !== $haak || 'sfp_page_config_nlvorm_kap_script' !== $functie || 21 !== $prioriteit ) {
        throw new RuntimeException( 'Onverwachte themawijziging.' );
    }
    ++$GLOBALS['sfp_dienst_kop'];
}

require dirname( __DIR__ ) . '/includes/dienst-opening.php';

$sfp_dienst_kop = 0;
$kop            = '<section class="sfp-held sfp-held--wit"><div class="sfp-held__tekst"><h1>Kop met <mark>accent</mark></h1>';
$intro          = '<p class="is-style-sfp-kernzin wp-block-paragraph">Eerste zin. Verder lezen.</p>';
$knoppen        = '<div class="wp-block-buttons is-layout-flex"><a href="#inschrijven">Schrijf in</a></div>';
$bewijs         = '<p class="sfp-held__bewijs"><a href="#ervaringen"><strong>4,9</strong> op Google</a></p>';
$groep          = '<strong data-sfp-feit="start">Vrijdag 2 apr<span class="sfp-lang">il</span></strong>';
$eind           = '</div><figure><span>Volgende start</span>' . $groep . '<span>Adviesgesprek</span></figure></section>';
$wit            = $kop . $intro . $knoppen . $bewijs . $eind;
$ander          = '<style>.sfp-held--wit{display:block}</style>' . str_replace( 'sfp-held--wit', 'sfp-held--recht', $wit );

if ( sfp_page_config_dienst_opening( $ander ) !== $ander || 0 !== $sfp_dienst_kop ) {
    throw new RuntimeException( 'Een afwijkend blok mag niet veranderen.' );
}
$resultaat = sfp_page_config_dienst_opening( $wit );
if ( 1 !== $sfp_dienst_kop ) {
    throw new RuntimeException( 'De oude kopverkleining mag niet actief blijven.' );
}
$intro_nieuw = str_replace( 'Eerste zin.', '<strong>Eerste zin.</strong>', $intro );
$eind_nieuw  = '</div><figure><span><span class="sfp-lang">Volgende </span>start</span>' . $groep . '<span>Advies&shy;gesprek</span></figure></section>';
if ( $kop . $intro_nieuw . $bewijs . $knoppen . $eind_nieuw !== $resultaat || sfp_page_config_dienst_opening( $resultaat ) !== $resultaat ) {
    throw new RuntimeException( 'De held behoudt tekst, markering, groep en beide linkdoelen.' );
}
$zonder = $kop . '<p class="is-style-sfp-kernzin"><a href="#vraag">Vraag?</a> Rest.</p>' . $knoppen . '</div></section>';
if ( sfp_page_config_dienst_opening( $zonder ) !== $zonder ) {
    throw new RuntimeException( 'Geen beoordeling toevoegen en bestaande links behouden.' );
}
echo "Dienstenheld, leesvolgorde en bestaande gegevens akkoord.\n";
