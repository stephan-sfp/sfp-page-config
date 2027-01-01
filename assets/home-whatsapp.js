/* Voor deze vier homepages is elke aanbodkaart één klikvlak. */
( function () {
    'use strict';

    // Observeer alleen het vlak van de vaste knop, los van de in- en uitschuifanimatie.
    function watchServiceCards() {
        const button = document.querySelector( '#waButton' );
        if ( ! button || ! window.IntersectionObserver ) return;
        const cards = document.querySelectorAll( '#post-377 #services .sfp-kaart, .sfp-home-v2 #services .sfp-kaart--link' );
        if ( ! cards.length ) return;
        let observer;
        function measure() {
            observer?.disconnect();
            observer = null;
            const rect = button.getBoundingClientRect();
            if ( ! rect.height ) {
                button.classList.toggle( 'is-hidden-by-card', false );
                return;
            }
            const bottom = parseFloat( getComputedStyle( button ).bottom );
            const top = document.documentElement.clientHeight - bottom - rect.height;
            const right = document.documentElement.clientWidth - rect.right;
            const rootMargin = [ top, right, bottom, rect.left ].map( n => -n + 'px' ).join( ' ' );
            const hits = new Set();
            observer = new IntersectionObserver( ( entries, current ) => {
                if ( current !== observer ) return;
                for ( const entry of entries ) {
                    if ( entry.isIntersecting ) hits.add( entry.target );
                    else hits.delete( entry.target );
                }
                button.classList.toggle( 'is-hidden-by-card', hits.size > 0 );
            }, { rootMargin } );
            cards.forEach( card => observer.observe( card ) );
        }
        measure();
        window.addEventListener( 'resize', measure );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', watchServiceCards, { once: true } );
    } else {
        watchServiceCards();
    }
} )();
