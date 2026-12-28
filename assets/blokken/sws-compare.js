( function () {
    'use strict';
    const panel = document.querySelector( '#packages details#compare' );
    if ( ! panel ) return;
    const table = panel.querySelector( 'figure.wp-block-table' );
    if ( ! table ) return;
    table.tabIndex = 0;
    function openComparison() {
        if ( location.hash !== '#compare' ) return;
        panel.open = true;
        requestAnimationFrame( () => {
            if ( location.hash !== '#compare' || ! panel.open ) return;
            panel.querySelector( 'summary' ).focus( { preventScroll: true } );
            panel.scrollIntoView( { block: 'start' } );
        } );
    }
    window.addEventListener( 'hashchange', openComparison );
    window.addEventListener( 'load', openComparison, { once: true } );
    openComparison();
} )();
