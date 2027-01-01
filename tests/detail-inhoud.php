<?php
/**
 * Controleer het dagprogramma, de prijsbron en het behoud van tekens en links.
 *
 * @package SFP_Page_Config
 */

define( 'ABSPATH', __DIR__ );

/**
 * Splits de eenvoudige HTML in deze proef in tekst en tags.
 *
 * @param string $html Inhoud.
 * @return array
 */
function wp_html_split( $html ) {
    return preg_split( '/(<[^>]+>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
}

require dirname( __DIR__ ) . '/includes/calculator-norm.php';
require dirname( __DIR__ ) . '/includes/calculator-reken.php';
require dirname( __DIR__ ) . '/includes/detail-inhoud.php';

$sfp_voorbeeld = sfp_calculator_reken_voor( array( 'vorm' => '2' ), sfp_calculator_norm(), 12, false );
if ( 2 !== $sfp_voorbeeld['groepen'] || 14000 !== $sfp_voorbeeld['totaal_excl']
    || 14000 !== $sfp_voorbeeld['regels'][0]['bedrag'] || ! $sfp_voorbeeld['regels'][1]['gratis'] ) {
    throw new RuntimeException( 'Controleer de voorbeeldbegroting met de actuele prijstabel.' );
}

$sfp_vrij = '<section><p>presentatievaardigheden</p></section>'
    . '<section><div class="sfp-kolommen--boeking"><p>adviesgesprek</p></div></section>'
    . '<section><div class="sfp-faq__vraag"><script>const vraag = "ontwikkelen";</script></div></section>';
$sfp_dag  = '<section><p class="is-style-sfp-kernzin">Twee of drie dagen • 09.00-17.00 uur • bij jullie op locatie</p>'
    . '<div class="sfp-uitklap--programma"><details><summary>Dag 1 • Je stijl en je voorbereiding</summary>'
    . '<p>Je presentatievaardigheden</p></details></div></section>';
$sfp_link = '<a href="/presentatievaardigheden/" title="presentatievaardigheden">Lees meer</a>';
$sfp_faq  = '<section><div class="sfp-faq__vraag"><p>Vanaf € 1.234. ' . $sfp_link . '</p></div></section>';
$sfp_html = sfp_page_config_detail_inhoud( $sfp_vrij . $sfp_dag . $sfp_faq );
foreach ( array( $sfp_vrij, $sfp_link, 'presentatie&shy;vaardig&shy;heden', 'sfp-dag-plek', 'sfp-dag-tijden', 'sfp-uitklap__titel', '€&nbsp;1.234' ) as $sfp_gezocht ) {
    if ( ! str_contains( $sfp_html, $sfp_gezocht ) ) {
        throw new RuntimeException( 'Ontbreekt in de uitvoer: ' . $sfp_gezocht );
    }
}
if ( sfp_page_config_detail_inhoud( $sfp_html ) !== $sfp_html ) {
    throw new RuntimeException( 'Herhaling wijzigt de uitvoer.' );
}
echo "Dagprogramma, voorbeeldbegroting en woorddelen gecontroleerd.\n";
