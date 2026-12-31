<?php
/**
 * Lokale WordPress-proef na init met een van de acht netwerkdomeinen.
 * Opties worden uitsluitend in deze aanvraag gefilterd.
 *
 * @package SFP_Page_Config
 */

if ( 'cli' !== PHP_SAPI ) {
    exit( 1 );
}

defined( 'ABSPATH' ) || exit;

$sfp_merk = sfp_page_config_functies_site();
if ( ! $sfp_merk ) {
    throw new RuntimeException( 'Onbekend proefdomein.' );
}

$sfp_optie = 'sfp' === $sfp_merk ? 'sfp_page_config_functies' : 'sfp_page_config_functies_kopie';
$sfp_aan   = false;
$sfp_stand = static function () use ( &$sfp_aan, $sfp_merk ) {
    if ( null === $sfp_aan ) {
        return array(
            'site'   => $sfp_merk,
            'keuzes' => array( 'koppen' => true ),
        );
    }
    $keuze = 'sfp' === $sfp_merk ? array( 'sfp' => $sfp_aan ) : $sfp_aan;
    return array(
        'site'   => $sfp_merk,
        'keuzes' => array( 'portretten' => $keuze ),
    );
};
add_filter( 'pre_option_' . $sfp_optie, $sfp_stand );
$sfp_attributen = array(
    'deelnemers' => 'Aantal deelnemers',
    'initialen'  => 'JK AM SD XX',
    'bewijs'     => true,
);
$sfp_blok       = get_comment_delimited_block_content( 'sfp/held', $sfp_attributen, '<p>Proef</p>' );
try {
    // De eerste weergave kan eenmalig CSS met de selector [data-portretten] bevatten.
    // Controleer die eerste uitvoer ook, vergelijk daarna de blokken zonder eenmalige CSS.
    $sfp_eerste_html = do_blocks( $sfp_blok );
    if ( str_contains( $sfp_eerste_html, ' data-portretten=' ) || str_contains( $sfp_eerste_html, 'deelnemersportretten.jpg' ) ) {
        throw new RuntimeException( 'Bij de eerste weergave is de uitgeschakelde foto toch actief.' );
    }

    $sfp_uit = do_blocks( $sfp_blok );
    if ( str_contains( $sfp_uit, 'data-portretten' ) || ! str_contains( $sfp_uit, '<span>JK</span><span>AM</span><span>SD</span>' ) ) {
        throw new RuntimeException( 'Oorspronkelijke initialen wijken af.' );
    }

    $sfp_aan = true;
    $sfp_met = do_blocks( $sfp_blok );
    if ( preg_replace( '/ data-portretten="illustratief" style="[^"]+"/', '', $sfp_met ) !== $sfp_uit
        || 1 !== substr_count( $sfp_met, 'deelnemersportretten.jpg' )
        || ! str_contains( $sfp_met, 'aria-hidden="true" data-portretten' ) ) {
        throw new RuntimeException( 'Andere wijziging dan de decoratieve portretten.' );
    }

    foreach ( array( array(), array( 'initialen' => 'JK' ), array( 'deelnemers' => '   ' ) ) as $sfp_leeg ) {
        if ( str_contains( sfp_page_config_nlvorm_bewijsregel( $sfp_leeg ), 'sfp-held__koppen' ) ) {
            throw new RuntimeException( 'Rondjes toegevoegd zonder deelnemersregel.' );
        }
    }
    $sfp_groepen = array();
    $sfp_eerste  = (int) get_option( 'page_on_front' ) + 1;
    for ( $sfp_i = $sfp_eerste; $sfp_i < $sfp_eerste + 8; ++$sfp_i ) {
        $sfp_stijl = sfp_page_config_nlvorm_portretten( $sfp_i );
        if ( sfp_page_config_nlvorm_portretten( $sfp_i ) !== $sfp_stijl ) {
            throw new RuntimeException( 'Instabiele selectie.' );
        }
        $sfp_groepen[] = $sfp_stijl['--sfp-portret-x'] . ' ' . $sfp_stijl['--sfp-portret-y'];
    }
    if ( count( array_unique( $sfp_groepen ) ) !== 8 ) {
        throw new RuntimeException( 'Niet alle drietallen bereikbaar.' );
    }
    $sfp_portretproef = array(
        'groepen' => $sfp_groepen,
        'leeg'    => sfp_page_config_nlvorm_bewijsregel( array( 'deelnemers' => 'Aantal' ) ),
        'een'     => sfp_page_config_nlvorm_bewijsregel(
            array(
                'deelnemers' => 'Aantal',
                'initialen'  => 'JK',
            )
        ),
        'twee'    => sfp_page_config_nlvorm_bewijsregel(
            array(
                'deelnemers' => 'Aantal',
                'initialen'  => 'JK AM',
            )
        ),
        'drie'    => sfp_page_config_nlvorm_bewijsregel( $sfp_attributen ),
        'stijl'   => sfp_page_config_nlvorm_portretten( get_the_ID() ),
    );
    $sfp_verwacht     = array(
        'leeg' => '<span></span><span></span><span></span>',
        'een'  => '<span>JK</span><span></span><span></span>',
        'twee' => '<span>JK</span><span>AM</span><span></span>',
        'drie' => '<span>JK</span><span>AM</span><span>SD</span>',
    );
    foreach ( $sfp_verwacht as $sfp_sleutel => $sfp_rondjes ) {
        $sfp_html = $sfp_portretproef[ $sfp_sleutel ];
        if ( 1 !== substr_count( $sfp_html, ' data-portretten="illustratief"' )
            || ! str_contains( $sfp_html, '">' . $sfp_rondjes . '</span>' ) ) {
            throw new RuntimeException( 'Drie portretten met alleen de bestaande initialen verwacht.' );
        }
    }
    $sfp_aan = null;
    if ( do_blocks( $sfp_blok ) !== $sfp_met ) {
        throw new RuntimeException( 'Bij een oudere kopie ontbreken de standaardportretten.' );
    }
    $sfp_aan = false;
    if ( str_contains( sfp_page_config_nlvorm_bewijsregel( array( 'deelnemers' => 'Aantal' ) ), 'sfp-held__koppen' ) ) {
        throw new RuntimeException( 'Lege rondjes na uitschakelen.' );
    }
    if ( do_blocks( $sfp_blok ) !== $sfp_uit ) {
        throw new RuntimeException( 'Uitschakelen herstelt de oorspronkelijke weergave niet.' );
    }
} finally {
    remove_filter( 'pre_option_' . $sfp_optie, $sfp_stand );
}
return 'OK';
