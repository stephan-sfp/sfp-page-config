<?php
/** Voer uit op een afgeschermde SwS-kopie met voorpagina 377. */
defined( 'ABSPATH' ) || exit;

if ( 'home' !== sfp_page_config_sws_pagina() || 377 !== get_the_ID() ) {
    throw new RuntimeException( 'Open eerst de proefkopie van SwS 377.' );
}
$titel = esc_attr( get_the_title() );
$beeld = '<picture title="' . $titel . '"><img title="' . $titel . '" alt="Portret" src="foto.webp"></picture>';
$link  = '<a title="' . $titel . '" href="#about">Contact</a><img title="Eigen titel" alt="Boek">';
$voor  = $beeld . $link;
$na    = sfp_page_config_sws_beeldtitels( $voor );
if ( $na === $voor || ! str_ends_with( $na, $link ) || ! str_contains( $na, 'alt="Portret"' )
    || 1 !== substr_count( $na, 'title="' . $titel . '"' ) || $na !== sfp_page_config_sws_beeldtitels( $na ) ) {
    throw new RuntimeException( 'De dubbele titel, een link of de alternatieve tekst is onjuist verwerkt.' );
}
