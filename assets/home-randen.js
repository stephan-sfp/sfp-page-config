/* Handmatig bladeren en groeperen van de echte links van het Astra-footermenu. */
( function () {
    'use strict';

    function logos( list, index, text ) {
        const strip = list.closest( '.sfp-logostrook' );
        if ( ! strip || ! list.children.length || list.dataset.sfpHandmatig ) return;
        list.dataset.sfpHandmatig = '1';
        const label = strip.querySelector( '.sfp-logostrook__label' );
        list.id ||= 'sfp-home-logos-' + index;
        if ( label ) {
            label.id ||= list.id + '-titel';
            list.setAttribute( 'aria-labelledby', label.id );
        }
        // Korte reeksen (zoals DST) passen ook op een telefoon naast elkaar.
        if ( list.children.length <= 3 ) return;

        const frame = document.createElement( 'div' );
        frame.className = 'sfp-home-logo-rij';
        list.before( frame );
        const end = () => Math.max( 0, list.scrollWidth - list.clientWidth );
        function move( direction ) {
            const step = list.children[1].getBoundingClientRect().left - list.children[0].getBoundingClientRect().left;
            if ( step <= 0 ) return;
            const target = ( Math.round( list.scrollLeft / step ) + direction ) * step;
            list.scrollLeft = Math.min( end(), Math.max( 0, target ) );
        }
        function button( name, direction ) {
            const control = document.createElement( 'button' );
            control.type = 'button';
            control.setAttribute( 'aria-label', name );
            control.setAttribute( 'aria-controls', list.id );
            control.addEventListener( 'click', () => {
                if ( control.getAttribute( 'aria-disabled' ) !== 'true' ) move( direction );
            } );
            return control;
        }
        const previous = button( text.previous, -1 );
        const next = button( text.next, 1 );
        frame.append( previous, list, next );
        list.addEventListener( 'keydown', event => {
            if ( event.altKey || event.ctrlKey || event.metaKey || event.shiftKey ) return;
            switch ( event.key ) {
                case 'Home': list.scrollLeft = 0; break;
                case 'End': list.scrollLeft = end(); break;
                case 'ArrowLeft': move( -1 ); break;
                case 'ArrowRight': move( 1 ); break;
                default: return;
            }
            event.preventDefault();
        } );
        function limits() {
            previous.setAttribute( 'aria-disabled', String( list.scrollLeft <= 1 ) );
            next.setAttribute( 'aria-disabled', String( list.scrollLeft >= end() - 1 ) );
        }
        function resize() {
            const fits = end() <= 1;
            if ( fits && ( document.activeElement === previous || document.activeElement === next ) ) {
                list.focus( { preventScroll: true } );
            }
            list.tabIndex = fits ? -1 : 0;
            frame.classList.toggle( 'sfp-past', fits );
            previous.hidden = next.hidden = fits;
            limits();
        }

        // De knoppen veranderen de lijstbreedte. Observeer daarom alleen de
        // omringende strook en pas de indeling buiten de meetronde aan.
        list.addEventListener( 'scroll', limits, { passive: true } );
        if ( window.ResizeObserver ) {
            let width;
            new ResizeObserver( ( [ entry ] ) => {
                if ( width === entry.contentRect.width ) return;
                width = entry.contentRect.width;
                requestAnimationFrame( resize );
            } ).observe( strip );
        } else {
            window.addEventListener( 'resize', resize );
        }
        resize();
    }

    function groupLinks( menu, text ) {
        if ( menu.classList.contains( 'sfp-voetgroepen' ) ) return;
        // Bestaande, niet-klikbare menukoppen blijven de grenzen van hun groep.
        // Ga bij onbekende markup terug naar de oorspronkelijke vlakke lijst.
        const groups = new Map();
        let current = text.knowledge;
        for ( const item of menu.children ) {
            if ( item.matches( '.sws-footer-breuk[aria-hidden="true"]' ) && ! item.querySelector( 'a' ) ) continue;
            const link = item.querySelector( ':scope > a' );
            if ( ! link || item.querySelector( 'ul' ) ) return;
            if ( item.matches( '.slb-footer-label, .sws-footer-label' ) &&
                ( ! link.hasAttribute( 'href' ) || link.getAttribute( 'href' ) === '#' ) ) {
                current = link.textContent.trim();
                continue;
            }
            if ( ! link.hasAttribute( 'href' ) ) return;
            const path = link.pathname.split( '/' ).filter( Boolean ).pop();
            const organisation = item.matches( '.sfp-voet-organisatie, .sfp-sws-linkpaar' ) || text.paths.includes( path );
            const name = item.matches( '.sfp-voet-kennis' ) ? text.knowledge : organisation ? text.organisation : current;
            if ( ! name ) return;
            if ( ! groups.has( name ) ) groups.set( name, [] );
            groups.get( name ).push( item );
        }
        if ( ! groups.size ) return;

        // Behoud het menu zelf en alle originele linkelementen en attributen.
        const fragment = document.createDocumentFragment();
        let index = 0;
        for ( const [ title, links ] of groups ) {
            const group = document.createElement( 'li' );
            const label = document.createElement( 'span' );
            const list = document.createElement( 'ul' );
            label.id = menu.id + '-groep-' + ++index;
            label.textContent = title;
            list.setAttribute( 'aria-labelledby', label.id );
            list.append( ...links );
            group.append( label, list );
            fragment.append( group );
        }
        menu.classList.add( 'sfp-voetgroepen' );
        menu.replaceChildren( fragment );
    }

    // Houd lees- en tabvolgorde gelijk aan de schermvolgorde. Verplaats
    // bij het omslagpunt het element dat geen toetsenbordfocus bevat.
    function footer( root, text ) {
        const nav = root.querySelector( '.site-footer-above-section-2' );
        const socials = root.querySelector( '.site-footer-above-section-3' );
        const menu = nav?.querySelector( '#astra-footer-menu' );
        if ( ! menu || ! socials || nav.parentElement !== socials.parentElement ) return;
        groupLinks( menu, text );
        const wide = matchMedia( '(min-width: 922px)' );
        function order() {
            const [ first, second ] = wide.matches ? [ nav, socials ] : [ socials, nav ];
            if ( first.nextElementSibling === second ) return;
            if ( first.contains( document.activeElement ) ) first.after( second );
            else second.before( first );
        }
        order();
        wide.addEventListener( 'change', order );
    }

    function start() {
        const text = window.sfpHomeRanden;
        if ( ! text?.previous || ( ! document.body.classList.contains( 'sfp-home-v2' ) && ! document.body.classList.contains( 'sfp-dienst-v2' ) ) ) return;
        document.querySelectorAll( '.entry-content .sfp-logostrook__logos' ).forEach( ( list, i ) => logos( list, i, text ) );
        const root = document.getElementById( 'colophon' );
        if ( root ) footer( root, text );
    }
    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start );
    else start();
}() );
