/* Aanvulling op sws-home.js voor de homepage van SwS. */
( () => {
    'use strict';
    // Meet de zichtbare onderrand. Astra kan zijn vaste header verschuiven of vervangen.
    function navigationBottom() {
        let bottom = 0;
        for ( const bar of document.querySelectorAll( '#ast-fixed-header, #masthead, #sfp-banner, #wpadminbar' ) ) {
            const style = window.getComputedStyle( bar );
            if ( style.visibility === 'hidden' || ! [ 'fixed', 'sticky' ].includes( style.position ) ) continue;
            const box = bar.getBoundingClientRect();
            if ( box.height && box.top < window.innerHeight ) bottom = Math.max( bottom, box.bottom );
        }
        return Math.ceil( bottom );
    }

    function booking() {
        const panel = document.querySelector( '#post-377 #discovery-call .sfp-tabpaneel:has(.latepoint-booking-form-element, .sfp-lp-laat)' );
        if ( ! panel ) return;
        let previous;
        let frame;
        function visible( node ) {
            return ! panel.hidden && panel.contains( node ) && node.getClientRects().length;
        }
        // Corrigeer ook de toetsenbordfocus als de vaste balk hoger wordt.
        function reveal() {
            const node = document.activeElement;
            if ( ! node || ! visible( node ) ) return;
            const delta = node.getBoundingClientRect().top - navigationBottom() - 16;
            if ( delta < 0 ) window.scrollBy( { top: delta, behavior: 'instant' } );
        }
        function changed() {
            const form = panel.querySelector( '.latepoint-booking-form-element' );
            const step = form && Array.from( form.classList ).find( name => name.startsWith( 'current-step-' ) );
            if ( ! step || step === previous ) return;
            // De eerste, uitgesteld geladen kalender mag de pagina niet verplaatsen.
            if ( ! previous ) {
                previous = step;
                return;
            }
            // LatePoint zet deze klasse na de nieuwe inhoud en zijn eigen scrollopdracht,
            // zowel bij een volgende stap als bij Terug.
            if ( ! form.classList.contains( 'step-content-loaded' ) ) return;
            previous = step;
            window.cancelAnimationFrame( frame );
            frame = window.requestAnimationFrame( () => {
                const title = form.querySelector( '.latepoint-heading-w .os-heading-text' );
                if ( ! title || ! visible( title ) || ! form.classList.contains( step ) ) return;
                title.setAttribute( 'tabindex', '-1' );
                title.focus( { preventScroll: true } );
                const top = window.scrollY + title.getBoundingClientRect().top - navigationBottom() - 16;
                window.scrollTo( { top: Math.max( 0, top ), behavior: 'instant' } );
                window.requestAnimationFrame( reveal );
            } );
        }
        // Het eerste formulierelement is een lege tijdelijke container.
        new MutationObserver( changed ).observe( panel, {
            subtree: true, childList: true, attributeFilter: [ 'class' ],
        } );
        changed();
        panel.addEventListener( 'focusin', () => window.requestAnimationFrame( reveal ) );
        if ( window.ResizeObserver ) {
            const resize = new window.ResizeObserver( reveal );
            for ( const bar of document.querySelectorAll( '#ast-fixed-header, #masthead, #sfp-banner' ) ) {
                resize.observe( bar );
                bar.addEventListener( 'transitionend', reveal );
            }
        }
    }

    function start() {
        if ( ! document.querySelector( 'body.sfp-home-v2' ) ) booking();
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
