/* Aanvulling op sws-home.js in de lokale proef van SwS 377. */
( () => {
    'use strict';
    function start() {
        const coach = document.querySelector( '#post-377 .sfp-kolommen--tekst-beeld:has(.wp-image-362)' );
        const details = coach?.querySelector( '.sfp-uitklap--compact details' );
        const summary = details?.querySelector( ':scope > summary' );
        const opened = window.sfpSws?.readLess;
        if ( ! summary || summary.children.length || ! summary.textContent.trim() || ! opened ) return;
        const closed = summary.textContent.trim();
        const update = () => {
            const label = details.open ? opened : closed;
            summary.textContent = label;
            summary.setAttribute( 'aria-label', label );
        };
        details.addEventListener( 'toggle', update );
        update();
    }
    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start, { once: true } );
    else start();
} )();
