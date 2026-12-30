<?php
/**
 * Rechtstreekse route van de openingsknop naar de bestaande gesprekstab.
 *
 * @package SFP_Page_Config
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pas de drie onderdelen samen toe vóór do_blocks. Laat een gewijzigde
 * tussenstap staan, bijvoorbeeld zodra een merk een eigen zelftest toevoegt.
 * Het bestaande tabsblok handelt ook oude links en herhaalde klikken af.
 *
 * @param string $inhoud Gutenberg-inhoud van de pagina.
 * @return string
 */
function sfp_page_config_adviesgesprek( $inhoud ) {
    $merk   = sfp_page_config_home_merk();
    $ankers = array(
        'dga' => 'keuzehulp',
        'cvd' => 'wegwijzer',
        'dst' => 'keuzehulp',
    );
    if ( ! isset( $ankers[ $merk ] ) || get_the_ID() !== get_queried_object_id() ) {
        return $inhoud;
    }

    $anker   = $ankers[ $merk ];
    $knop    = 'href="#' . $anker . '">Welke training past bij mij?</a>';
    $tab     = '<!-- wp:sfp/tab {"titel":"Plan een gesprek"} -->';
    $contact = '<!-- wp:sfp/sectie {"anker":"kennismaken"} -->';
    $held    = strstr( $inhoud, '<!-- /wp:sfp/held -->', true );
    $slot    = strstr( $inhoud, $contact );
    if ( ! $held || ! $slot || ! str_contains( $held, $knop )
        || 1 !== substr_count( $inhoud, $knop ) || 1 !== substr_count( $inhoud, $tab )
        || 1 !== substr_count( $inhoud, '"anker":"' . $anker . '"' )
        || ! str_contains( $slot, $tab ) ) {
        return $inhoud;
    }

    // Alleen de tijdelijke sectie met exact dezelfde uitleg als boven de agenda.
    $uitleg = '30 minuten online en gratis. Je bespreekt je vraag met Stephan en hoort welke training of coaching bij je past.';
    $agenda = $tab . "\n" . '<!-- wp:paragraph {"className":"sfp-gesprek-belofte"} -->' . "\n"
        . '<p class="sfp-gesprek-belofte">' . $uitleg . "</p>\n<!-- /wp:paragraph -->\n<!-- wp:shortcode -->\n[latepoint_book_form ";
    $tint   = 'dga' === $merk ? ',"achtergrond":"tint"' : '';
    $sectie = <<<HTML
<!-- wp:sfp/sectie {"anker":"{$anker}"{$tint}} -->
<!-- wp:heading -->
<h2 class="wp-block-heading">Welke training past bij mij?</h2>
<!-- /wp:heading -->
<!-- wp:paragraph -->
<p>{$uitleg}</p>
<!-- /wp:paragraph -->
<!-- wp:buttons -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#kennismaken">Plan een gesprek</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
<!-- /wp:sfp/sectie -->
HTML;

    $sectie .= "\n\n";
    if ( ! str_contains( $inhoud, $sectie ) || ! str_contains( $slot, $agenda ) ) {
        return $inhoud;
    }
    return strtr(
        $inhoud,
        array(
            $knop   => 'href="#' . $anker . '">' . esc_html( sfp_page_config_tekst( 'home_adviesgesprek' ) ) . '</a>',
            $sectie => '',
            $tab    => '<!-- wp:sfp/tab {"titel":"Plan een gesprek","anker":"' . $anker . '"} -->',
        )
    );
}
add_filter( 'the_content', 'sfp_page_config_adviesgesprek', 7 );
