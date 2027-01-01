<?php
/**
 * Controleert de tussenkoppen zonder WordPress of toegang tot een website.
 *
 * @package SFP_Page_Config
 */

define( 'ABSPATH', __DIR__ );

/**
 * Bewaak filter en aantal argumenten.
 *
 * @param string $hook      Filternaam.
 * @param string $callback  Functie.
 * @param int    $priority  Prioriteit.
 * @param int    $arguments Aantal functieargumenten.
 * @throws RuntimeException Bij verkeerde registratie.
 */
function add_filter( $hook, $callback, $priority, $arguments ) {
    if ( 'render_block_sfp/uitklap' !== $hook || 'sfp_page_config_dienst_situaties' !== $callback || 10 !== $priority || 2 !== $arguments ) {
        throw new RuntimeException( 'Onverwachte blokfilter.' );
    }
}

/**
 * Simuleer een hoofddienst of een pagina buiten de selectie.
 */
function sfp_page_config_dienst_type() {
    return $GLOBALS['sfp_dienst_test'];
}

/**
 * Eenvoudig testbeleid voor het behouden van titelopmaak.
 */
function sfp_page_config_blok_titel_kses() {
    return array( 'em' => array() );
}

/**
 * Alleen deze ene testtag is toegestaan.
 *
 * @param string $html       Invoer.
 * @param array  $toegestaan Testbeleid.
 * @return string
 */
function wp_kses( $html, $toegestaan ) {
    return isset( $toegestaan['em'] ) ? strip_tags( $html, '<em>' ) : '';
}

/**
 * Controleer het bloktype voor elke toegevoegde kop.
 *
 * @param array $blok Gegevens voor het kopblok.
 * @return string
 * @throws RuntimeException Bij een afwijkend bloktype of kopniveau.
 */
function render_block( $blok ) {
    if ( 'core/heading' !== $blok['blockName'] || 3 !== $blok['attrs']['level'] || array( $blok['innerHTML'] ) !== $blok['innerContent'] ) {
        throw new RuntimeException( 'Tussenkop is geen core/heading van niveau 3.' );
    }
    return $blok['innerHTML'];
}

require dirname( __DIR__ ) . '/includes/dienst-inhoud.php';

$sfp_voorbeeld = '<div class="sfp-uitklap sfp-uitklap--groot">'
    . '<details open><summary>Een <em>vraag</em></summary><p>Een antwoord.</p></details>'
    . '<details><summary>Een tweede?</summary><p>Ja.</p></details></div>';

$GLOBALS['sfp_dienst_test'] = '';
if ( sfp_page_config_dienst_situaties( $sfp_voorbeeld, array() ) !== $sfp_voorbeeld ) {
    throw new RuntimeException( 'Wijziging buiten de hoofddiensten.' );
}
$GLOBALS['sfp_dienst_test'] = 'training';
foreach ( array( 'kaart', 'vergelijk', 'programma', 'compact' ) as $sfp_variant ) {
    if ( sfp_page_config_dienst_situaties( $sfp_voorbeeld, array( 'attrs' => array( 'variant' => $sfp_variant ) ) ) !== $sfp_voorbeeld ) {
        throw new RuntimeException( 'Wijziging in andere variant.' );
    }
}
$sfp_koppen = sfp_page_config_dienst_situaties( $sfp_voorbeeld, array() );
if ( 2 !== substr_count( $sfp_koppen, '<summary><h3 class="wp-block-heading">' )
    || str_replace( array( '<h3 class="wp-block-heading">', '</h3>' ), '', $sfp_koppen ) !== $sfp_voorbeeld ) {
    throw new RuntimeException( 'Inhoud of open stand van de uitklappers verschilt.' );
}

echo "Diensten. Alleen de twee bedoelde tussenkoppen toegevoegd.\n";
