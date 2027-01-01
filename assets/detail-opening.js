/* Meet de werkelijke Astra-kop, inclusief de eventuele aankondiging. */
( () => {
    'use strict';

    function menu( header ) {
        const panel = header.querySelector( '.ast-mobile-header-content' );
        const button = header.querySelector( '.main-header-menu-toggle' );
        if ( ! panel || ! button ) return;

        for ( const link of panel.querySelectorAll( 'a' ) ) {
            const walker = document.createTreeWalker( link, NodeFilter.SHOW_TEXT );
            while ( walker.nextNode() ) {
                const text = walker.currentNode;
                text.data = text.data.replace( /(presentatie|gespreks|schrijf|didactische)(?=training|coaching|test|cursus)/gi, '$1\u00ad' );
            }
        }

        function measure() {
            if ( ! panel.getClientRects().length ) return;
            const top = Math.max( 0, Math.ceil( panel.getBoundingClientRect().top ) );
            panel.style.setProperty( '--sfp-menu-boven', top + 'px' );
        }
        let frame;
        function schedule() {
            window.cancelAnimationFrame( frame );
            frame = window.requestAnimationFrame( measure );
        }
        button.addEventListener( 'click', schedule );
        header.addEventListener( 'transitionend', schedule );
        window.addEventListener( 'resize', schedule );
        if ( window.ResizeObserver ) new ResizeObserver( schedule ).observe( panel );
    }

    // Alleen na een ankersprong. Een aanraking, toets of wiel geeft de gebruiker direct de regie terug.
    let stop;
    function anchor( event ) {
        if ( stop ) stop();
        const tab = event.target;
        const bars = document.querySelectorAll( '#masthead,#ast-fixed-header,#wpadminbar,#sfp-banner' );
        const controller = new AbortController();
        const signal = controller.signal;
        let frame;

        function adjust() {
            if ( signal.aborted || tab !== document.activeElement || ! tab.getClientRects().length ) return;
            let bottom = 0;
            for ( const bar of bars ) {
                const style = window.getComputedStyle( bar );
                if ( style.visibility === 'hidden' || ! [ 'fixed', 'sticky' ].includes( style.position ) ) continue;
                const rect = bar.getBoundingClientRect();
                if ( rect.height && rect.top < window.innerHeight ) bottom = Math.max( bottom, rect.bottom );
            }
            const delta = tab.getBoundingClientRect().top - Math.ceil( bottom ) - 16;
            if ( Math.abs( delta ) > 1 ) window.scrollBy( { top: delta, behavior: 'instant' } );
        }
        function schedule() {
            window.cancelAnimationFrame( frame );
            frame = window.requestAnimationFrame( adjust );
        }

        const observer = window.ResizeObserver ? new ResizeObserver( schedule ) : null;
        const timeout = window.setTimeout( () => controller.abort(), 5000 );
        signal.addEventListener( 'abort', () => {
            observer?.disconnect();
            window.cancelAnimationFrame( frame );
            window.clearTimeout( timeout );
        } );
        stop = () => controller.abort();
        for ( const type of [ 'wheel', 'touchstart', 'keydown', 'pointerdown', 'popstate' ] ) {
            window.addEventListener( type, stop, { passive: true, signal } );
        }
        for ( const bar of bars ) {
            bar.addEventListener( 'transitionend', schedule, { signal } );
            observer?.observe( bar );
        }
        observer?.observe( document.body );
        schedule();
    }

    document.querySelectorAll( '#masthead, #ast-fixed-header' ).forEach( menu );
    document.addEventListener( 'sfp-detail-anker', anchor );
} )();
