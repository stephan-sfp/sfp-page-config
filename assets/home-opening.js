( function () {
    'use strict';

    function start() {
        const body = document.body;
        const hero = body.querySelector( '.entry-content .sfp-opening' );
        if ( ! body.classList.contains( 'sfp-home-v2' ) || ! hero ) return;

        const desktop = document.querySelector( '#masthead > #ast-desktop-header' );
        const row = desktop?.querySelector( '.ast-builder-grid-row' );
        const wrap = row?.closest( '.site-primary-header-wrap' );
        const logo = row?.querySelector( '.site-header-primary-section-left' );
        const links = row?.querySelector( '.site-header-primary-section-right' );
        const bars = Array.from( document.querySelectorAll( '#masthead > #ast-mobile-header, #ast-fixed-header > #ast-mobile-header' ) );
        const banner = body.querySelector( '#sfp-banner' );
        const actions = hero.querySelector( '.wp-block-buttons' );
        const primary = actions?.querySelector( '.wp-block-button__link' );
        const short = window.matchMedia( '(min-width:390px) and (max-height:540px) and (orientation:landscape)' );
        const narrow = window.matchMedia( '(width < 980px), (max-height:500px)' );
        const buttons = bars.map( bar => bar.querySelector( '.main-header-menu-toggle' ) ).filter( Boolean );
        const expanded = button => button.classList.contains( 'toggled' );
        const visible = button => button.getClientRects().length && getComputedStyle( button ).visibility === 'visible';

        // Astra Pro koppelt de knop op een brede pagina pas bij zijn eigen omslag.
        // Dezelfde handler meermaals registreren levert in de DOM maar één listener op.
        function bindAstra() {
            if ( typeof window.astraNavMenuToggle === 'function' ) {
                buttons.forEach( button => button.addEventListener( 'click', window.astraNavMenuToggle ) );
            }
        }

        function close( focus ) {
            const open = buttons.find( button => expanded( button ) && visible( button ) );
            if ( ! open ) return;
            open.click();
            if ( focus ) open.focus( { preventScroll: true } );
        }

        function measure() {
            // Een ander lettertype of tekstzoom kan een zichtbare aankondiging hoger maken.
            if ( banner ) {
                const height = ( banner.hidden ? 0 : banner.offsetHeight ) + 'px';
                if ( body.style.getPropertyValue( '--sfp-banner-h' ) !== height ) {
                    body.style.setProperty( '--sfp-banner-h', height );
                }
            }
            if ( primary && actions ) {
                const stack = short.matches && (
                    parseFloat( getComputedStyle( primary ).fontSize ) > 15 ||
                    actions.getBoundingClientRect().width < 254
                );
                actions.classList.toggle( 'sfp-acties-stapelen', stack );
            }
            if ( ! logo || ! links || ! buttons.length ) return;

            // De rij kan breder worden dan de header als de bezoeker de tekst vergroot.
            const edge = wrap
                ? wrap.getBoundingClientRect().right - parseFloat( getComputedStyle( wrap ).paddingRight )
                : row.getBoundingClientRect().right;
            const available = edge - logo.getBoundingClientRect().right;
            const required = Math.max( links.getBoundingClientRect().width, links.scrollWidth ) + 20;
            const compact = narrow.matches || ( edge > 0 && required > available );
            if ( compact === body.classList.contains( 'sfp-op-krap' ) ) return;

            const active = document.activeElement;
            const header = active.closest( '#ast-fixed-header' ) || document.getElementById( 'masthead' );
            const old = compact ? '#ast-desktop-header' : '#ast-mobile-header';
            const move = active.closest( old );
            if ( ! compact ) close( false );
            body.classList.toggle( 'sfp-op-krap', compact );
            if ( move && header ) {
                const target = compact ? '.main-header-menu-toggle' : '.main-header-menu .menu-link';
                const next = header.querySelector( ':scope > ' + ( compact ? '#ast-mobile-header ' : '#ast-desktop-header ' ) + target );
                next?.focus( { preventScroll: true } );
            }
        }

        let frame = 0;
        function schedule() {
            if ( frame ) return;
            frame = requestAnimationFrame( () => {
                frame = 0;
                measure();
            } );
        }

        bars.forEach( ( bar, index ) => {
            const menu = bar.querySelector( '.ast-mobile-header-content' );
            const button = bar.querySelector( '.main-header-menu-toggle' );
            if ( ! menu || ! button ) return;
            if ( ! menu.id ) menu.id = 'sfp-op-menu-' + index;
            button.setAttribute( 'aria-controls', menu.id );

            // De dropdown van Astra gebruikt de klasse toggled, ook bij de vaste kop.
            const sync = () => button.setAttribute( 'aria-expanded', String( expanded( button ) ) );
            new MutationObserver( sync ).observe( button, { attributes: true, attributeFilter: [ 'class' ] } );
            sync();
            menu.addEventListener( 'click', event => {
                if ( event.target.closest( 'a[href]' ) ) close( false );
            } );
        } );
        document.addEventListener( 'keydown', event => {
            if ( event.key === 'Escape' && ! event.defaultPrevented ) close( true );
        } );
        document.addEventListener( 'click', event => {
            if ( ! event.target.closest( '#ast-mobile-header' ) ) close( false );
        } );
        document.addEventListener( 'focusin', event => {
            if ( ! event.target.closest( '#ast-mobile-header' ) ) close( false );
        } );

        bindAstra();
        window.addEventListener( 'load', bindAstra, { once: true } );
        if ( typeof window.astraNavMenuToggle !== 'function' ) {
            document.addEventListener( 'load', function ready( event ) {
                if ( event.target.id !== 'astra-theme-js-js' ) return;
                document.removeEventListener( 'load', ready, true );
                bindAstra();
                schedule();
            }, true );
        }
        window.addEventListener( 'resize', schedule );
        document.fonts?.ready.then( schedule );
        if ( window.ResizeObserver ) {
            const watcher = new ResizeObserver( schedule );
            [ wrap, row, logo, links, actions, primary, banner ].filter( Boolean ).forEach( item => watcher.observe( item ) );
        }
        measure();
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', start, { once: true } );
    } else {
        start();
    }
} )();
