( function () {
    'use strict';
    // Meet alleen de normale Astra-balk, niet het uitklapmenu of de vaste kop.
    function reserveHeader() {
        const hero = document.querySelector( '#post-377 .sfp-held--breed' );
        const bars = document.querySelectorAll( '#masthead .ast-main-header-wrap' );
        if ( ! hero || ! bars.length || ! document.body.classList.contains( 'ast-theme-transparent-header' ) ) return;
        function measure() {
            const height = Math.max( ...Array.from( bars, bar => bar.getBoundingClientRect().height ) );
            if ( height > 0 ) hero.style.setProperty( '--sfp-sws-header', Math.ceil( height ) + 'px' );
        }
        measure();
        if ( window.ResizeObserver ) {
            const observer = new ResizeObserver( measure );
            bars.forEach( bar => observer.observe( bar ) );
        } else {
            window.addEventListener( 'resize', measure );
        }
    }

    // De aankondiging kan na de eerste meting alsnog over twee regels lopen.
    function watchBanner() {
        const banner = document.querySelector( '#sfp-banner' );
        if ( ! banner || ! window.ResizeObserver || ! document.querySelector( '#post-377 .sfp-held--breed' ) ) return;
        const compact = matchMedia( '(width <= 699px), (height <= 480px)' );
        function measure() {
            if ( compact.matches ) document.documentElement.style.setProperty( '--sfp-banner-h', ( banner.hidden ? 0 : banner.offsetHeight ) + 'px' );
        }
        measure();
        new ResizeObserver( measure ).observe( banner );
        compact.addEventListener( 'change', measure );
    }

    // Bied uitsluitend bij een te breed woord een afbreekpunt aan. Laat de groene span intact.
    function watchTitle() {
        const title = document.querySelector( '#post-377 .sfp-held--breed h1' );
        if ( ! title || ! window.ResizeObserver ) return;
        const text = Array.from( title.childNodes ).filter( node => node.nodeType === 3 ).map( node => [ node, node.data ] );
        const context = document.createElement( 'canvas' ).getContext( '2d' );
        if ( ! context ) return;
        function measure() {
            if ( ! title.clientWidth ) return;
            const css = getComputedStyle( title );
            context.font = [ css.fontWeight, css.fontSize, css.fontFamily ].join( ' ' );
            context.letterSpacing = css.letterSpacing === 'normal' ? '0px' : css.letterSpacing;
            for ( const [ node, source ] of text ) {
                const next = source.replace( /\b(?:presentation|professionals)\b/gi, word =>
                    context.measureText( word.toUpperCase() ).width > title.clientWidth + 1 ? word.slice( 0, 6 ) + '\u00ad' + word.slice( 6 ) : word
                );
                if ( node.data !== next ) node.data = next;
            }
        }
        document.fonts?.ready.then( measure );
        new ResizeObserver( measure ).observe( title );
    }

    // Observeer alleen het vlak van de vaste knop, los van de in- en uitschuifanimatie.
    function watchServiceCards() {
        const button = document.querySelector( '#waButton' );
        if ( ! button || ! window.IntersectionObserver ) return;
        const cards = document.querySelectorAll( '#post-377 #services .sfp-kaart' );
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

    function start() {
        reserveHeader();
        watchBanner();
        watchTitle();
        watchServiceCards();
        const row = document.querySelector( '#services .sfp-kolommen--drie' );
        if ( row && row.children.length === 3 && Array.from( row.children ).every( card =>
            card.matches( '.sfp-kaart' ) && card.querySelector( ':scope > h3:first-child + p + p + p.is-style-sfp-pijl' ) &&
            ( card.children.length === 4 || ( card.children.length === 5 && card.lastElementChild.matches( '.sfp-kaart__link' ) ) )
        ) ) row.classList.add( 'sfp-diensten-rij' );

        const about = document.querySelector( '#astra-footer-menu a[href$="/about/"]' )?.closest( 'li' );
        const contact = about?.nextElementSibling;
        if ( contact?.querySelector( 'a[href$="/contact/"]' ) ) {
            [ about, contact ].forEach( item => item.classList.add( 'sfp-sws-linkpaar' ) );
        }
        // Laat de contacttabs en andere tabgroepen intact.
        document.querySelectorAll( '#post-377 .sfp-tabs' ).forEach( group => {
            if ( group.closest( '#discovery-call' ) ) return;
            const tabs = Array.from( group.querySelectorAll( ':scope > .sfp-tablijst > [role=tab]' ) );
            const panels = tabs.map( tab => document.getElementById( tab.getAttribute( 'aria-controls' ) ) );
            if ( tabs.length !== 3 || ! panels.every( el => el && group.contains( el ) ) ) return;
            const grid = document.createElement( 'div' );
            grid.className = 'sfp-principes';
            panels.forEach( ( panel, i ) => {
                const col = document.createElement( 'div' );
                const label = document.createElement( group.closest( '.sfp-home-v2' ) ? 'h3' : 'strong' );
                label.textContent = tabs[i].textContent;
                col.append( label, ...Array.from( panel.childNodes ) );
                grid.append( col );
            } );
            group.replaceWith( grid );
        } );
        const coach = document.querySelector( '#post-377 .sfp-kolommen--tekst-beeld:has(.sfp-uitklap--compact)' );
        const photo = coach?.querySelector( 'figure.wp-block-image' );
        const intro = coach?.querySelector( '.sfp-kolom > h2 + p' );
        if ( photo && intro && photo.parentElement === coach && ! coach.closest( '.sfp-home-v2' ) ) {
            const marker = document.createComment( 'sfp-coach' );
            photo.before( marker );
            const mobile = matchMedia( '(max-width:980px)' );
            const move = () => ( mobile.matches ? intro : marker ).after( photo );
            move();
            mobile.addEventListener( 'change', move );
        }
        document.querySelectorAll( '.sws-bewijs .sfp-logostrook__logos' ).forEach( list => {
            if ( list.closest( '.sfp-home-v2' ) ) return;
            list.tabIndex = 0;
            const strip = document.createElement( 'div' );
            strip.className = 'sfp-logo-bediening';
            list.before( strip );
            strip.append( list );
            const step = () => list.children.length > 1 ?
                list.children[1].getBoundingClientRect().left - list.children[0].getBoundingClientRect().left : list.clientWidth;
            const go = dir => list.scrollBy( { left: dir * step(), behavior: 'instant' } );
            const buttons = [ -1, 1 ].map( dir => {
                const b = document.createElement( 'button' );
                b.type = 'button';
                b.setAttribute( 'aria-label', dir < 0 ? window.sfpSws.previous : window.sfpSws.next );
                b.textContent = dir < 0 ? '‹' : '›';
                b.addEventListener( 'click', () => go( dir ) );
                if ( dir < 0 ) strip.prepend( b );
                else strip.append( b );
                return b;
            } );
            function update() {
                const end = list.scrollWidth - list.clientWidth;
                buttons.forEach( b => { b.style.visibility = end <= 1 ? 'hidden' : 'visible'; } );
                buttons[0].setAttribute( 'aria-disabled', String( list.scrollLeft <= 1 ) );
                buttons[1].setAttribute( 'aria-disabled', String( list.scrollLeft >= end - 1 ) );
            }
            list.addEventListener( 'keydown', e => {
                if ( ! [ 'ArrowLeft', 'ArrowRight' ].includes( e.key ) ) return;
                e.preventDefault();
                go( e.key === 'ArrowLeft' ? -1 : 1 );
            } );
            list.addEventListener( 'scroll', update, { passive: true } );
            new ResizeObserver( update ).observe( list );
            update();
        } );
    }
    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start );
    else start();
} )();
