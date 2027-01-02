/* Contactpagina’s: behoud de Astra-links, de eigen logostrook en alle reviewteksten. */
( function () {
    'use strict';

    function groupLinks( menu, text ) {
        if ( menu.classList.contains( 'sfp-voetgroepen' ) || ! Array.isArray( text.paths ) ) return;
        // Val bij onbekende markup terug op het ongewijzigde menu.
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

    // De onderste groepen gebruiken de bestaande details-bediening van footer-groepen.php.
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
            // Houd de tabvolgorde gelijk aan de schermvolgorde zonder focusverlies.
            if ( first.contains( document.activeElement ) ) first.after( second );
            else second.before( first );
        }
        order();
        wide.addEventListener( 'change', order );
    }

    function author( card ) {
        const fields = [ 'naam', 'bron', 'sterren' ].map( name =>
            card.querySelector( ':scope > .sfp-review-kaart__' + name )
        ).filter( Boolean );
        if ( ! fields.length ) return;
        const byline = document.createElement( 'div' );
        byline.className = 'sfp-home-afzender';
        byline.append( ...fields );
        card.append( byline );
    }

    // Eén handmatige bediening voor beide rijen. Zonder script blijven de rijen veegbaar.
    function browse( row, index, text ) {
        const items = Array.from( row.children );
        const logos = row.classList.contains( 'sfp-logostrook__logos' );
        const prev = logos ? text.previous : text.reviewPrev;
        const next = logos ? text.next : text.reviewNext;
        if ( ! prev || ! next || row.dataset.sfpBladeren || items.length < 2 ) return;
        if ( ! logos && ! items.every( item => item.matches( '.sfp-review-kaart' ) ) ) return;
        row.dataset.sfpBladeren = '1';
        const parent = row.parentElement;
        const title = parent.querySelector( logos ? '.sfp-logostrook__label' : 'h2' );
        row.id ||= 'sfp-contact-rij-' + index;
        if ( title ) {
            title.id ||= row.id + '-titel';
            if ( ! logos ) row.setAttribute( 'role', 'region' );
            row.setAttribute( 'aria-labelledby', title.id );
        }
        const controls = document.createElement( 'div' );
        const counter = document.createElement( 'span' );
        function button( name, direction ) {
            const control = document.createElement( 'button' );
            control.type = 'button';
            control.setAttribute( 'aria-label', name );
            control.setAttribute( 'aria-controls', row.id );
            control.addEventListener( 'click', () => {
                if ( control.getAttribute( 'aria-disabled' ) !== 'true' ) move( direction );
            } );
            return control;
        }
        const back = button( prev, -1 );
        const forward = button( next, 1 );
        if ( logos ) {
            controls.className = 'sfp-home-logo-rij';
            row.before( controls );
            controls.append( back, row, forward );
        } else {
            items.forEach( author );
            controls.className = 'sfp-home-bladeren';
            counter.setAttribute( 'aria-live', 'polite' );
            counter.setAttribute( 'aria-atomic', 'true' );
            controls.append( back, counter, forward );
            row.after( controls );
        }

        // Meet de werkelijke afstand inclusief tussenruimte en gebroken pixels.
        const step = () => items[1].getBoundingClientRect().left - items[0].getBoundingClientRect().left;
        const end = () => Math.max( 0, row.scrollWidth - row.clientWidth );
        function update() {
            const width = step();
            const fits = end() <= 1 || width <= 0;
            row.tabIndex = fits ? -1 : 0;
            if ( fits && ( document.activeElement === back || document.activeElement === forward ) ) {
                row.focus( { preventScroll: true } );
            }
            if ( logos ) {
                controls.classList.toggle( 'sfp-past', fits );
                back.hidden = forward.hidden = fits;
            } else {
                controls.hidden = fits;
            }
            if ( fits ) return;
            const shown = Math.max( 1, Math.round( row.clientWidth / width ) );
            const first = Math.max( 0, Math.min( items.length - shown, Math.round( row.scrollLeft / width ) ) );
            const last = first + shown;
            back.setAttribute( 'aria-disabled', String( first === 0 ) );
            forward.setAttribute( 'aria-disabled', String( last >= items.length ) );
            if ( logos ) return;
            const range = shown > 1 ? ( first + 1 ) + '–' + last : first + 1;
            const value = range + ' / ' + items.length;
            if ( counter.textContent !== value ) counter.textContent = value;
        }
        function move( direction ) {
            const width = step();
            if ( width <= 0 ) return;
            const target = ( Math.round( row.scrollLeft / width ) + direction ) * width;
            row.scrollLeft = Math.min( end(), Math.max( 0, target ) );
            update();
        }
        row.addEventListener( 'keydown', event => {
            if ( event.target !== row || event.altKey || event.ctrlKey || event.shiftKey || event.metaKey || end() <= 1 ) return;
            switch ( event.key ) {
                case 'Home': row.scrollLeft = 0; break;
                case 'End': row.scrollLeft = end(); break;
                case 'ArrowLeft': move( -1 ); break;
                case 'ArrowRight': move( 1 ); break;
                default: return;
            }
            event.preventDefault();
            update();
        } );
        row.addEventListener( 'scroll', update, { passive: true } );
        if ( window.ResizeObserver ) {
            new ResizeObserver( () => requestAnimationFrame( update ) ).observe( parent );
        } else {
            window.addEventListener( 'resize', update );
        }
        update();
    }

    function start() {
        const text = window.sfpContactVoet;
        const classes = document.body.classList;
        if ( ! text || ! classes.contains( 'sfp-contactpagina' ) ) return;
        const root = document.getElementById( 'colophon' );
        if ( root ) footer( root, text );
        if ( ! classes.contains( 'sfp-contactpagina--slb' ) ) return;
        document.querySelectorAll( '.entry-content .sfp-logostrook__logos, .entry-content .sfp-sectie__binnen > .sfp-kolommen--drie' )
            .forEach( ( row, index ) => browse( row, index, text ) );
    }
    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start );
    else start();
}() );
