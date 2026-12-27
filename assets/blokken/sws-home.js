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

    function start() {
        reserveHeader();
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
                const label = document.createElement( 'strong' );
                label.textContent = tabs[i].textContent;
                col.append( label, ...Array.from( panel.childNodes ) );
                grid.append( col );
            } );
            group.replaceWith( grid );
        } );
        const coach = document.querySelector( '#post-377 .sfp-kolommen--tekst-beeld:has(.sfp-uitklap--compact)' );
        const photo = coach?.querySelector( 'figure.wp-block-image' );
        const intro = coach?.querySelector( '.sfp-kolom > h2 + p' );
        if ( photo && intro && photo.parentElement === coach ) {
            const marker = document.createComment( 'sfp-coach' );
            photo.before( marker );
            const mobile = matchMedia( '(max-width:980px)' );
            const move = () => ( mobile.matches ? intro : marker ).after( photo );
            move();
            mobile.addEventListener( 'change', move );
        }
        document.querySelectorAll( '.sws-bewijs .sfp-logostrook__logos' ).forEach( list => {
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
