/* Volg de echte LatePoint-stappen. Het bestaande tabsblok houdt beide panelen in de DOM. */
( () => {
    'use strict';
    const bars = '#ast-fixed-header, #masthead, #sfp-banner, #wpadminbar';
    function navigationBottom() {
        let bottom = 0;
        for ( const bar of document.querySelectorAll( bars ) ) {
            const style = window.getComputedStyle( bar );
            if ( style.visibility === 'hidden' || ! [ 'fixed', 'sticky' ].includes( style.position ) ) continue;
            const box = bar.getBoundingClientRect();
            if ( box.height && box.top < window.innerHeight ) bottom = Math.max( bottom, box.bottom );
        }
        return Math.ceil( bottom );
    }

    function start() {
        const tabs = document.querySelector( 'body.sfp-home-v2:not(.sfp-home-fl) :is(#kennismaken,#call,#discovery-call) .sfp-boekkaart .sfp-tabs, body.sfp-dienst-v2 .sfp-boekkaart .sfp-tabs' );
        if ( ! tabs ) return;
        const panel = tabs.querySelector( '.sfp-tabpaneel:has(.latepoint-booking-form-element, .sfp-lp-laat, .latepoint-book-form-wrapper)' );
        let previous;
        let frame;

        // Behoud de gewone pijltoetsen en tabwissel. Gebruik de bestaande knoppen voor Home en End.
        const list = tabs.querySelector( '.sfp-tablijst' );
        list?.addEventListener( 'keydown', event => {
            if ( event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey || ! event.target.matches( '[role=tab]' ) ) return;
            if ( ! [ 'Home', 'End' ].includes( event.key ) ) return;
            const items = list.querySelectorAll( '[role=tab]' );
            const target = items[ event.key === 'Home' ? 0 : items.length - 1 ];
            if ( ! target ) return;
            event.preventDefault();
            target.click();
            target.focus();
        } );

        // Houd toetsenbordfocus in beide panelen vrij als de vaste balk hoger wordt.
        function reveal() {
            const node = document.activeElement;
            if ( ! node || ! tabs.contains( node ) || ! node.getClientRects().length ) return;
            const rect = node.getBoundingClientRect();
            const delta = rect.top - navigationBottom() - 16;
            if ( rect.bottom > 0 && delta < 0 ) window.scrollBy( { top: delta, behavior: 'instant' } );
        }
        tabs.addEventListener( 'focusin', () => window.requestAnimationFrame( reveal ) );
        if ( window.ResizeObserver ) {
            const resize = new window.ResizeObserver( reveal );
            for ( const bar of document.querySelectorAll( bars ) ) {
                resize.observe( bar );
                bar.addEventListener( 'transitionend', reveal );
            }
        }
        if ( ! panel ) return;
        function changed() {
            const form = panel.querySelector( '.latepoint-booking-form-element' );
            const step = form && Array.from( form.classList ).find( name => name.startsWith( 'current-step-' ) );
            if ( ! step || step === previous ) return;
            // De eerste kalender mag de pagina niet verplaatsen bij uitgesteld laden.
            if ( ! previous ) {
                previous = step;
                return;
            }
            if ( ! form.classList.contains( 'step-content-loaded' ) ) return;
            previous = step;
            window.cancelAnimationFrame( frame );
            frame = window.requestAnimationFrame( () => {
                if ( panel.hidden || ! panel.contains( form ) || ! form.classList.contains( step ) ) return;
                let title = form.querySelector( '.latepoint-heading-w .os-heading-text' );
                // Bij vijf merken vervangt de gespreksbelofte de kop van de kalender.
                if ( step === 'current-step-booking__datepicker' && ! title?.getClientRects().length ) {
                    title = panel.querySelector( '.sfp-gesprek-belofte' );
                }
                if ( ! title?.getClientRects().length ) return;
                title.setAttribute( 'tabindex', '-1' );
                title.focus( { preventScroll: true } );
                const top = window.scrollY + title.getBoundingClientRect().top - navigationBottom() - 16;
                window.scrollTo( { top: Math.max( 0, top ), behavior: 'instant' } );
                window.requestAnimationFrame( reveal );
            } );
        }
        new MutationObserver( changed ).observe( panel, {
            subtree: true, childList: true, attributeFilter: [ 'class' ],
        } );
        changed();
    }

    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start, { once: true } );
    else start();
} )();
