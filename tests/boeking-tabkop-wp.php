<?php
/**
 * Boekingskaart: kop en kernzin volgen de tab (3.92.0).
 *
 * Gebruik: wp eval-file wp-content/plugins/sfp-page-config/tests/boeking-tabkop-wp.php
 *
 * Draait in een lokale test-WordPress (nooit een live site). Maakt eigen
 * pagina's en verwijdert ze aan het eind.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

add_filter(
    'locale',
    function () {
        return 'nl_NL';
    }
);

$fouten = 0;
$aantal = 0;
$ok     = function ( $voorwaarde, $naam ) use ( &$fouten, &$aantal ) {
    ++$aantal;
    if ( ! $voorwaarde ) {
        ++$fouten;
        echo "FOUT: $naam\n";
    }
};

$test_tabs = function ( $extra1 = '', $extra2 = '', $anker1 = 'offerte', $anker2 = 'adviesgesprek' ) {
    return '<!-- wp:sfp/kolom --><!-- wp:sfp/tabs {"label":"Adviesgesprek of offerte"} -->'
        . '<!-- wp:sfp/tab {"titel":"Vraag offerte aan","anker":"' . $anker1 . '"' . $extra1 . '} --><!-- wp:paragraph --><p>Formulier</p><!-- /wp:paragraph --><!-- /wp:sfp/tab -->'
        . '<!-- wp:sfp/tab {"titel":"Plan een gesprek","anker":"' . $anker2 . '"' . $extra2 . '} --><!-- wp:paragraph --><p>Agenda</p><!-- /wp:paragraph --><!-- /wp:sfp/tab -->'
        . '<!-- /wp:sfp/tabs --><!-- /wp:sfp/kolom -->';
};
$links     = function ( $kernzin ) {
    return '<!-- wp:sfp/kolom --><!-- wp:paragraph {"className":"is-style-sfp-label"} --><p class="is-style-sfp-label">Adviesgesprek of offerte</p><!-- /wp:paragraph -->'
        . '<!-- wp:heading --><h2 class="wp-block-heading">Sparren over de groei van je team?</h2><!-- /wp:heading -->'
        . ( $kernzin ? '<!-- wp:paragraph {"className":"is-style-sfp-kernzin"} --><p class="is-style-sfp-kernzin">Oude kernzin.</p><!-- /wp:paragraph -->' : '<!-- wp:paragraph --><p>Gewone alinea.</p><!-- /wp:paragraph -->' )
        . '<!-- /wp:sfp/kolom -->';
};
$toon      = function ( $inhoud ) {
    $id = wp_insert_post(
        array(
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'Boeking ' . wp_rand(),
            'post_content' => $inhoud,
        )
    );
    // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Selecteert het testbericht voor de WordPress-loop.
    $GLOBALS['post'] = get_post( $id );
    setup_postdata( $GLOBALS['post'] );
    $uit = do_blocks( $GLOBALS['post']->post_content );
    wp_reset_postdata();
    wp_delete_post( $id, true );
    return $uit;
};
$boeking   = function ( $binnen ) {
    return '<!-- wp:sfp/sectie --><!-- wp:sfp/kolommen {"indeling":"boeking"} -->' . $binnen . '<!-- /wp:sfp/kolommen --><!-- /wp:sfp/sectie -->';
};

$t_ok    = sfp_page_config_tekst( 'boeking_offerte_kop' );
$t_ok_kz = sfp_page_config_tekst( 'boeking_offerte_kernzin' );
$t_gk    = sfp_page_config_tekst( 'boeking_gesprek_kop' );
$t_gk_kz = sfp_page_config_tekst( 'boeking_gesprek_kernzin' );
$ok( 'Een offerte op maat?' === $t_ok && 'Eerst even sparren?' === $t_gk, 'standaardkoppen nl' );
$ok( 'Plan een gratis adviesgesprek van 30 minuten met Stephan.' === $t_gk_kz, 'kernzin gesprek nl' );

// 1. Cursuspagina: kop en kernzin van de eerste tab, data voor beide tabs.
$h = $toon( $boeking( $links( true ) . $test_tabs() ) );
$ok( false !== strpos( $h, '>' . esc_html( $t_ok ) . '</h2>' ), 'kop van de open tab (offerte)' );
$ok( false === strpos( $h, 'Sparren over de groei</h2>' ), 'oude kop niet zichtbaar' );
$ok( false !== strpos( $h, 'data-sfp-tabkop="Sparren over de groei van je team?"' ), 'oude kop bewaard als terugval' );
$ok( 1 === substr_count( $h, 'class="is-style-sfp-kernzin' ), 'precies een kernzin' );
$ok( false !== strpos( $h, '>' . esc_html( $t_ok_kz ) . '</p>' ), 'kernzin van de open tab' );
$ok( false !== strpos( $h, 'data-sfp-kop="' . esc_attr( $t_gk ) . '"' ), 'tabknop gesprek heeft kop' );
$ok( false !== strpos( $h, 'data-sfp-kernzin="' . esc_attr( $t_gk_kz ) . '"' ), 'tabknop gesprek heeft kernzin' );

// 2. Incompanypagina zonder kernzin: kernzin komt onder de kop, alinea blijft.
$h = $toon( $boeking( $links( false ) . $test_tabs() ) );
$ok( false !== strpos( $h, '</h2><p class="is-style-sfp-kernzin wp-block-paragraph" data-sfp-tabkernzin=""' ), 'kernzin ingevoegd direct na de kop' );
$ok( false !== strpos( $h, 'Gewone alinea.' ), 'gewone alinea blijft' );

// 3. Eigen velden in de tab gaan voor.
$h = $toon( $boeking( $links( true ) . $test_tabs( ',"kop":"Eigen kop","kernzin":"Eigen zin."' ) ) );
$ok( false !== strpos( $h, '>Eigen kop</h2>' ) && false !== strpos( $h, '>Eigen zin.</p>' ), 'eigen velden van de tab' );

// 4. Ander anker zonder velden: niets verandert.
$h = $toon( $boeking( $links( true ) . $test_tabs( '', '', 'aanvragen', 'proef' ) ) );
$ok( false !== strpos( $h, '>Sparren over de groei van je team?</h2>' ) && false === strpos( $h, 'data-sfp-tabkop' ), 'ander anker: kop van de pagina' );

// 5. Tabs buiten een boekingskaart: data op de knop, geen kop vervangen, geen lekken naar een latere boeking.
$h = $toon( '<!-- wp:heading --><h2 class="wp-block-heading">Losse kop</h2><!-- /wp:heading -->' . $test_tabs() . $boeking( $links( true ) . '<!-- wp:sfp/kolom --><!-- wp:paragraph --><p>x</p><!-- /wp:paragraph --><!-- /wp:sfp/kolom -->' ) );
$ok( false !== strpos( $h, '>Losse kop</h2>' ) && false !== strpos( $h, '>Sparren over de groei van je team?</h2>' ), 'buiten boeking niets vervangen' );

// 6. Overige teksten.
$ok( 'Maak je begroting' === sfp_page_config_tekst_standaard( 'kv_incompany_actie2' ), 'tweede actie standaard' );
$ok( false === strpos( sfp_page_config_tekst_standaard( 'kv_vraag1' ), "'" ), 'vraag 1 zonder rechte apostrof' );

// 7. Script: wissel van tab zet kop en kernzin.
ob_start();
sfp_page_config_blokken_js_nodig( true );
sfp_page_config_blokken_js();
$js = ob_get_clean();
$ok( false !== strpos( $js, 'data-sfp-tabkop' ) && false !== strpos( $js, 'sfp-kolommen--boeking' ), 'script volgt de tab' );

echo $fouten ? "$fouten fouten in $aantal controles\n" : "boeking-tabkop-wp: $aantal controles, 0 fouten\n";
