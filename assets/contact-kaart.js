/* Bedien de bestaande contactkaart. De modules bepalen zelf de velden en de kalender. */
( () => {
    'use strict';

    const bars = '#ast-fixed-header,#masthead,#sfp-banner,#wpadminbar';
    function offset() {
        let bottom = 0;
        for ( const bar of document.querySelectorAll( bars ) ) {
            const style = window.getComputedStyle( bar );
            if ( style.visibility === 'hidden' || ! [ 'fixed', 'sticky' ].includes( style.position ) ) continue;
            const box = bar.getBoundingClientRect();
            if ( box.height && box.top < window.innerHeight ) bottom = Math.max( bottom, box.bottom );
        }
        return Math.ceil( bottom ) + 16;
    }

    // De landkeuze ontstaat pas na initialisatie van het echte telefoonveld.
    function phone( field ) {
        const wrap = field.closest( '.srfm-block-wrap' );
        if ( ! wrap || ! window.ResizeObserver ) return;
        // Bij sommige versies van de landkiezer beslaat de houder de hele regel.
        let button;
        const measure = () => {
            const choice = button?.getBoundingClientRect();
            const input = field.getBoundingClientRect();
            const inset = choice && Math.ceil( choice.right - input.left ) + 8;
            if ( choice?.width && inset > 8 && inset < input.width ) {
                field.style.setProperty( '--sfp-contact-land', inset + 'px' );
            } else {
                field.style.removeProperty( '--sfp-contact-land' );
            }
        };
        const resize = new window.ResizeObserver( measure );
        resize.observe( field, { box: 'border-box' } );
        const connect = () => {
            const selected = wrap.querySelector( '.iti__selected-country,.iti__selected-flag' );
            if ( button === selected ) return;
            if ( button ) resize.unobserve( button );
            button = selected;
            if ( button ) resize.observe( button, { box: 'border-box' } );
            measure();
        };
        connect();
        new MutationObserver( connect ).observe( wrap, { childList: true, subtree: true } );
        field.addEventListener( 'countrychange', measure );
    }

    // Houd korte woordgroepen samen zonder de tekst of de linkdoelen te wijzigen.
    function group( parent, pattern ) {
        if ( ! parent || parent.childElementCount ) return;
        const match = pattern.exec( parent.textContent );
        if ( ! match ) return;
        const span = document.createElement( 'span' );
        span.className = 'sfp-contact-samen';
        span.textContent = match[ 0 ];
        parent.replaceChildren( parent.textContent.slice( 0, match.index ), span, parent.textContent.slice( match.index + match[ 0 ].length ) );
    }

    function contact( section, tabs ) {
        const lead = section.querySelector( '.is-style-sfp-kernzin' );
        if ( lead && ! lead.childElementCount && section.id === 'bericht' ) {
            lead.textContent = lead.textContent.replace( 'kennismakingsgesprek', 'kennismakings\u00adgesprek' );
        }
        for ( const label of section.querySelectorAll( '.sfp-home-veldnaam' ) ) {
            if ( ! label.childElementCount ) label.textContent = label.textContent.replace( 'Telefoonnummer', 'Telefoon\u00adnummer' );
        }
        if ( section.id === 'call' ) group( section.querySelector( 'h2' ), /your event$/i );
        if ( section.id === 'request' ) group( lead, /30-minute/ );
        const row = section.querySelector( '.sfp-form-fallback' );
        if ( ! row || ! tabs ) return;
        if ( section.id !== 'bericht' ) {
            const tel = row.querySelector( 'a[href^="tel:"]' );
            const parts = tel?.getAttribute( 'href' ).match( /^tel:\+31(\d{2})(\d{3})(\d{4})$/ );
            if ( parts ) tel.textContent = '+31 ' + parts.slice( 1 ).join( ' ' );
        }
        const mail = row.querySelector( 'a[href^="mailto:"]' );
        const address = mail?.textContent.match( /^([^@]+@)(.+)(\.[^.]+)$/ );
        if ( address && ! mail.childElementCount ) {
            mail.replaceChildren( address[ 1 ], document.createElement( 'wbr' ), address[ 2 ], document.createElement( 'wbr' ), address[ 3 ] );
        }
        if ( section.id === 'call' && mail?.previousSibling?.nodeType === 3 ) {
            const span = document.createElement( 'span' );
            span.className = 'sfp-contact-samen';
            span.append( mail.previousSibling, mail );
            row.append( ' ', span );
        }
        if ( row.parentElement !== tabs ) tabs.append( row );
    }

    function start() {
        const section = document.querySelector( 'body.sfp-contactpagina #main .sfp-sectie:is(#bericht,#request,#call,:has(#mensagem))' );
        if ( ! section ) return;
        section.querySelectorAll( 'form.srfm-form input[type=tel]' ).forEach( phone );
        const tabs = section.querySelector( '.sfp-boekkaart .sfp-tabs' );
        const heading = section.querySelector( '#mensagem' );
        const list = tabs?.querySelector( '.sfp-tablijst' );
        const buttons = Array.from( list?.querySelectorAll( '[role=tab][aria-controls]' ) || [] );
        if ( ! buttons.length && ! heading ) return;
        contact( section, tabs );

        // De zwevende pijl mag de kalender, velden en verzendknop niet afdekken.
        const card = tabs || section.querySelector( 'form.srfm-form' );
        if ( card && window.IntersectionObserver ) {
            new window.IntersectionObserver( entries => {
                document.body.classList.toggle( 'sfp-contact-bij-kaart', entries[ entries.length - 1 ].isIntersecting );
            } ).observe( card );
        }

        function reveal() {
            const target = document.activeElement;
            if ( ! section.contains( target ) || ! target.getClientRects().length ) return;
            const rect = target.getBoundingClientRect();
            const delta = rect.top - offset();
            if ( rect.bottom > 0 && delta < 0 ) window.scrollBy( { top: delta, behavior: 'instant' } );
        }
        section.addEventListener( 'focusin', () => window.requestAnimationFrame( reveal ) );
        if ( window.ResizeObserver ) {
            const resize = new window.ResizeObserver( reveal );
            for ( const bar of document.querySelectorAll( bars ) ) {
                resize.observe( bar );
                bar.addEventListener( 'transitionend', reveal );
            }
        }

        function destination( hash ) {
            if ( ! hash ) return;
            if ( heading && hash === '#' + heading.id ) return heading;
            if ( hash === '#' + section.id ) return buttons[ 0 ];
            return buttons.find( tab => '#' + tab.id === hash || '#' + tab.getAttribute( 'aria-controls' ) === hash );
        }

        // Het tabsblok kiest het paneel en verzorgt de pijltjestoetsen.
        list?.addEventListener( 'keydown', event => {
            if ( event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey || ! buttons.includes( event.target ) ) return;
            if ( ! [ 'Home', 'End', 'ArrowLeft', 'ArrowRight' ].includes( event.key ) ) return;
            event.preventDefault();
            if ( event.key === 'Home' || event.key === 'End' ) {
                buttons[ event.key === 'Home' ? 0 : buttons.length - 1 ].click();
            } else {
                sync();
            }
        } );
        function sync() {
            const active = buttons.find( tab => tab.getAttribute( 'aria-selected' ) === 'true' );
            if ( ! active ) return;
            active.focus( { preventScroll: true } );
            if ( destination( location.hash ) && destination( location.hash ) !== active ) {
                history.replaceState( history.state, '', '#' + ( active === buttons[ 0 ] ? section.id : active.id ) );
            }
        }
        list?.addEventListener( 'click', event => {
            if ( buttons.includes( event.target.closest( '[role=tab]' ) ) ) sync();
        } );

        let frame;
        function follow( target ) {
            window.cancelAnimationFrame( frame );
            if ( ! target ) return;
            if ( target === heading ) target.setAttribute( 'tabindex', '-1' );
            else if ( target.getAttribute( 'aria-selected' ) !== 'true' ) target.click();
            frame = window.requestAnimationFrame( () => {
                if ( target !== heading && target.getAttribute( 'aria-selected' ) !== 'true' ) return;
                const top = window.scrollY + target.getBoundingClientRect().top - offset();
                target.focus( { preventScroll: true } );
                window.scrollTo( { top: Math.max( 0, top ), behavior: 'instant' } );
            } );
        }
        window.addEventListener( 'click', event => {
            if ( event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey ) return;
            const link = event.target.closest?.( 'a[href]' );
            if ( ! link || link.hasAttribute( 'download' ) || ( link.target && link.target !== '_self' ) ) return;
            if ( link.origin !== location.origin || link.pathname !== location.pathname || link.search !== location.search ) return;
            const target = destination( link.hash );
            if ( ! target ) return;
            event.preventDefault();
            if ( link.hash !== location.hash ) history.pushState( history.state, '', link.hash );
            follow( target );
        }, true );
        const restore = () => follow( destination( location.hash ) );
        window.addEventListener( 'hashchange', restore );
        window.addEventListener( 'popstate', restore );
        restore();
        if ( document.readyState !== 'complete' && destination( location.hash ) ) {
            window.addEventListener( 'load', restore, { once: true } );
        }
    }

    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start, { once: true } );
    else start();
} )();
