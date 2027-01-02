/* Alleen op de zeven contactpagina’s. Breek lange adressen zonder hun tekst te wijzigen. */
( function () {
    'use strict';
    const opening = document.querySelector( '.sfp-contact-opening' );
    if ( ! opening ) return;
    for ( const link of opening.querySelectorAll( 'a[href^="mailto:"]' ) ) {
        const parts = link.textContent.match( /^([^@]+@)(.+)(\.[^.]+)$/ );
        if ( parts && ! link.childElementCount ) {
            link.replaceChildren( parts[ 1 ], document.createElement( 'wbr' ), parts[ 2 ], document.createElement( 'wbr' ), parts[ 3 ] );
        }
    }
    const title = opening.querySelector( 'h1' );
    const menu = document.querySelector( '#masthead #ast-mobile-header .ast-primary-header-bar' );
    if ( ! title ) return;
    let scheduled = false;
    function fit() {
        scheduled = false;
        document.body.classList.remove( 'sfp-contact-kop-breed' );
        const line = parseFloat( getComputedStyle( title ).lineHeight );
        if ( title.getBoundingClientRect().height > line * 1.5 ) document.body.classList.add( 'sfp-contact-kop-breed' );
        if ( menu && menu.offsetHeight ) {
            document.body.style.setProperty( '--sfp-contact-menu', Math.max( menu.offsetHeight, menu.getBoundingClientRect().bottom ) + 'px' );
        }
    }
    function changed() {
        if ( scheduled ) return;
        scheduled = true;
        requestAnimationFrame( fit );
    }
    window.addEventListener( 'resize', changed );
    if ( menu && window.ResizeObserver ) new ResizeObserver( changed ).observe( menu );
    if ( document.fonts ) document.fonts.ready.then( changed );
    changed();
}() );
