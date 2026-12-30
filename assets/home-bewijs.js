/* Bediening op de geselecteerde homepages. Reviewfragmenten blijven in review-kaart.js. */
( function () {
    'use strict';

    function team( cards ) {
        if ( ! cards.length ) return;
        const phone = matchMedia( '(max-width: 700px)' );
        const reduced = matchMedia( '(prefers-reduced-motion: reduce)' );
        const changes = [];
        cards.forEach( ( card, index ) => {
            const heading = card.querySelector( '.sfp-team__tekst > h3' );
            const detail = card.querySelector( '.sfp-team__zin' );
            // Laat een bestaand linkdoel, een ontbrekende of lege toelichting ongemoeid.
            if ( ! heading || ! detail?.textContent.trim() || card.querySelector( 'a, button' ) ) return;
            detail.id ||= 'sfp-home-team-' + index;
            const button = document.createElement( 'button' );
            button.type = 'button';
            button.setAttribute( 'aria-controls', detail.id );
            button.setAttribute( 'aria-expanded', 'false' );
            // Schuif de kaart tussen de werkelijke hoogtes. De portret- en
            // naamrij blijven op hun plek, ook bij dubbelgrote letters.
            let slide;
            function toggle( open ) {
                const motion = ! reduced.matches && typeof card.animate === 'function';
                const from = motion && card.offsetHeight;
                slide?.cancel();
                detail.hidden = ! open;
                button.setAttribute( 'aria-expanded', String( open ) );
                if ( ! motion ) return;
                const to = card.offsetHeight;
                if ( from === to ) return;
                slide = card.animate( [
                    { height: from + 'px', overflow: 'clip' },
                    { height: to + 'px', overflow: 'clip' },
                ], { duration: 180, easing: 'ease-out' } );
            }
            button.addEventListener( 'click', () => toggle( detail.hidden ) );
            button.addEventListener( 'keydown', event => {
                if ( event.key === 'Escape' && ! detail.hidden ) {
                    event.preventDefault();
                    toggle( false );
                }
            } );
            changes.push( () => {
                if ( phone.matches ) {
                    button.append( ...heading.childNodes );
                    heading.append( button );
                    detail.hidden = button.getAttribute( 'aria-expanded' ) !== 'true';
                } else if ( button.parentNode === heading ) {
                    slide?.cancel();
                    const focused = document.activeElement === button;
                    heading.replaceChildren( ...button.childNodes );
                    detail.hidden = false;
                    if ( focused ) {
                        heading.tabIndex = -1;
                        heading.focus( { preventScroll: true } );
                    }
                }
            } );
        } );
        const update = () => changes.forEach( change => change() );
        phone.addEventListener( 'change', update );
        update();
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

    function reviews( row, index ) {
        const items = Array.from( row.children );
        if ( ! items.length || row.dataset.sfpBladeren ) return;
        // SLB plaatst de kaarten direct in de rij, de overige merken in kolommen.
        const cards = items.map( item => item.matches( '.sfp-review-kaart' ) ?
            item : item.querySelector( ':scope > .sfp-review-kaart' ) );
        if ( cards.includes( null ) ) return;
        row.dataset.sfpBladeren = '1';
        cards.forEach( author );
        if ( cards.length < 2 ) return;

        const labels = window.sfpHomeMidden;
        if ( ! labels ) return;
        const heading = row.parentElement.querySelector( 'h2' );
        row.id ||= 'sfp-home-reviews-' + index;
        if ( heading ) {
            heading.id ||= row.id + '-titel';
            row.setAttribute( 'role', 'region' );
            row.setAttribute( 'aria-labelledby', heading.id );
        }
        const controls = document.createElement( 'div' );
        controls.className = 'sfp-home-bladeren';
        const counter = document.createElement( 'span' );
        counter.setAttribute( 'aria-live', 'polite' );
        counter.setAttribute( 'aria-atomic', 'true' );

        // De stap is inclusief kolomafstand, ook bij niet-gehele pixelmaten.
        const step = () => items[1].getBoundingClientRect().left - items[0].getBoundingClientRect().left;
        const end = () => Math.max( 0, row.scrollWidth - row.clientWidth );
        function move( direction ) {
            const width = step();
            if ( width <= 0 ) return;
            const target = ( Math.round( row.scrollLeft / width ) + direction ) * width;
            row.scrollLeft = Math.min( end(), Math.max( 0, target ) );
        }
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
        const previous = button( labels.reviewPrev || labels.prev, -1 );
        const next = button( labels.reviewNext || labels.next, 1 );
        controls.append( previous, counter, next );
        row.after( controls );
        function update() {
            const width = step();
            const fits = end() <= 1 || width <= 0;
            row.tabIndex = fits ? -1 : 0;
            if ( fits && controls.contains( document.activeElement ) ) row.focus( { preventScroll: true } );
            controls.hidden = fits;
            if ( fits ) return;
            const shown = Math.max( 1, Math.round( row.clientWidth / width ) );
            const first = Math.max( 0, Math.min( cards.length - shown, Math.round( row.scrollLeft / width ) ) );
            const last = first + shown;
            previous.setAttribute( 'aria-disabled', String( first === 0 ) );
            next.setAttribute( 'aria-disabled', String( last >= cards.length ) );
            const range = shown > 1 ? ( first + 1 ) + '–' + last : first + 1;
            const text = range + ' ' + ( labels.reviewOf || '/' ) + ' ' + cards.length;
            if ( counter.textContent !== text ) counter.textContent = text;
        }

        row.addEventListener( 'keydown', event => {
            if ( event.target !== row || controls.hidden || event.altKey || event.ctrlKey || event.shiftKey || event.metaKey ) return;
            switch ( event.key ) {
                case 'Home': row.scrollLeft = 0; break;
                case 'End': row.scrollLeft = end(); break;
                case 'ArrowLeft': move( -1 ); break;
                case 'ArrowRight': move( 1 ); break;
                default: return;
            }
            event.preventDefault();
        } );
        row.addEventListener( 'scroll', update, { passive: true } );
        if ( window.ResizeObserver ) {
            let width;
            new ResizeObserver( ( [ entry ] ) => {
                if ( width === entry.contentRect.width ) return;
                width = entry.contentRect.width;
                requestAnimationFrame( update );
            } ).observe( row );
        } else {
            window.addEventListener( 'resize', update );
        }
        update();
    }

    function start() {
        if ( ! document.body.classList.contains( 'sfp-home-v2' ) ) return;
        team( document.querySelectorAll( '.entry-content .sfp-team > .sfp-team__lid' ) );
        document.querySelectorAll( '.entry-content .sfp-sectie__binnen > :is(.sfp-reviews-rij, .sfp-kolommen--drie)' ).forEach( reviews );
    }
    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start );
    else start();
}() );
