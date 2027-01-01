/* Koppel de sectie en de beide panelen aan de bestaande tabbediening. */
( () => {
    'use strict';

    function start() {
        const tabs = document.querySelector( 'body.sfp-dienst-v2 .sfp-boekkaart .sfp-tabs' );
        const section = tabs?.closest( 'section[id]' );
        const list = tabs?.querySelector( '.sfp-tablijst' );
        if ( ! section || ! list ) return;
        const buttons = Array.from( list.querySelectorAll( '[role=tab][aria-controls]' ) );
        const first = buttons[ 0 ];
        if ( ! first ) return;

        // Bij incompany liggen de begroting en de offerteaanvraag in twee verschillende secties.
        if ( section.id === 'aanvragen' && window.IntersectionObserver ) {
            new window.IntersectionObserver( entries => {
                const cta = document.querySelector( '#sticky-mobile-cta:has(a[href="#calculator"])' );
                cta?.classList.toggle( 'sfp-bij-aanvraag', entries[ entries.length - 1 ].isIntersecting );
            } ).observe( section );
        }

        function destination( hash ) {
            if ( ! hash ) return;
            let id;
            try {
                id = decodeURIComponent( hash.slice( 1 ) );
            } catch {
                return;
            }
            if ( id === section.id ) return first;
            return buttons.find( tab => tab.id === id || tab.getAttribute( 'aria-controls' ) === id );
        }

        // Het tabsblok kiest het paneel en werkt ook de incompanytekst bij.
        // home-contact bewaakt bij focus de werkelijke hoogte van de vaste navigatie.
        let frame;
        function follow( tab ) {
            window.cancelAnimationFrame( frame );
            if ( ! tab ) return;
            if ( tab.getAttribute( 'aria-selected' ) !== 'true' ) tab.click();
            frame = window.requestAnimationFrame( () => {
                if ( tab.getAttribute( 'aria-selected' ) !== 'true' ) return;
                const top = tab.getBoundingClientRect().top + window.scrollY;
                let bottom = 0;
                for ( const bar of document.querySelectorAll( '#ast-fixed-header,#masthead,#sfp-banner,#wpadminbar' ) ) {
                    const style = window.getComputedStyle( bar );
                    if ( style.visibility === 'hidden' || ! [ 'fixed', 'sticky' ].includes( style.position ) ) continue;
                    const rect = bar.getBoundingClientRect();
                    if ( rect.height && rect.top < window.innerHeight ) bottom = Math.max( bottom, rect.bottom );
                }
                tab.focus( { preventScroll: true } );
                window.scrollTo( { top: Math.max( 0, top - Math.ceil( bottom ) - 16 ), behavior: 'instant' } );
                if ( document.body?.classList.contains( 'sfp-incompany-detail' ) ) {
                    tab.dispatchEvent( new CustomEvent( 'sfp-detail-anker', { bubbles: true } ) );
                }
            } );
        }

        // Vóór de algemene ankerafhandeling. Laat de klik doorlopen naar de groeps- en pakketkeuze.
        window.addEventListener( 'click', event => {
            if ( event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) return;
            const link = event.target.closest?.( 'a[href]' );
            if ( ! link || link.hasAttribute( 'download' ) || ( link.target && link.target !== '_self' ) ) return;
            if ( link.origin !== location.origin || link.pathname !== location.pathname || link.search !== location.search ) return;
            const tab = destination( link.hash );
            if ( ! tab ) return;
            event.preventDefault();
            if ( link.hash !== location.hash ) history.pushState( history.state, '', link.hash );
            follow( tab );
        }, true );

        const restore = () => follow( destination( location.hash ) );
        window.addEventListener( 'hashchange', restore );
        window.addEventListener( 'popstate', restore );
        restore();
        if ( document.readyState !== 'complete' && destination( location.hash ) ) {
            window.addEventListener( 'load', restore, { once: true } );
        }
    }

    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start, { once: true } );
    else start();
} )();
