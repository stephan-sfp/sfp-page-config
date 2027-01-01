/* Alleen de hoofd­diensten. Laat formulieren, boeking, tabkeuze en reviewknoppen aan hun eigen scripts. */
( function () {
    'use strict';

    // Dezelfde knopen wisselen van plaats, ook bij draaien. Bewaar open rijen en toetsenbordfocus.
    function situaties( lijst, incompany ) {
        const smal = matchMedia( '(width < 760px)' );
        const regels = Array.from( lijst.querySelectorAll( ':scope > details' ) ).map( details => {
            const knop = details.querySelector( ':scope > summary' );
            const inhoud = details.querySelector( ':scope > .sfp-uitklap__inhoud' );
            if ( ! knop || ! inhoud ) return null;
            const rij = document.createElement( 'div' );
            rij.className = 'sfp-dienst-situatie';
            const kop = knop.querySelector( 'h3' ) || document.createElement( 'span' );
            if ( ! kop.isConnected ) {
                kop.setAttribute( 'role', 'heading' );
                kop.setAttribute( 'aria-level', '3' );
                kop.append( ...knop.childNodes );
                knop.append( kop );
            }
            kop.tabIndex = -1;
            return { details, knop, kop, inhoud, rij };
        } ).filter( Boolean );

        function toon() {
            const inklapbaar = incompany && smal.matches;
            for ( const { details, knop, kop, inhoud, rij } of regels ) {
                if ( inklapbaar === details.isConnected ) continue;
                const actief = document.activeElement;
                const focusOpKop = actief === knop || actief === kop;
                const focusInhoud = inhoud.contains( actief );
                if ( inklapbaar ) {
                    if ( focusInhoud ) details.open = true;
                    knop.append( kop );
                    details.append( inhoud );
                    rij.replaceWith( details );
                } else {
                    rij.append( kop, inhoud );
                    details.replaceWith( rij );
                }
                if ( focusOpKop ) ( inklapbaar ? knop : kop ).focus( { preventScroll: true } );
                else if ( focusInhoud ) actief.focus( { preventScroll: true } );
            }
        }
        toon();
        if ( incompany ) smal.addEventListener( 'change', toon );
    }

    function pakket( kaart, nummer ) {
        const naam = kaart.querySelector( ':scope > h3' );
        const actie = kaart.querySelector( ':scope > .is-style-sfp-pijl' );
        const opties = kaart.querySelectorAll( ':scope > :is(.is-style-sfp-plus,.sfp-lijst)' );
        if ( ! naam || ! actie || ! opties.length ) return null;
        const kop = document.createElement( 'div' );
        const extra = document.createElement( 'div' );
        const knop = document.createElement( 'button' );
        kop.className = 'sfp-pakket-kop';
        extra.className = 'sfp-pakket-extra';
        extra.id = 'sfp-pakket-extra-' + nummer;
        if ( ! naam.id ) naam.id = 'sfp-pakket-naam-' + nummer;
        knop.type = 'button';
        knop.setAttribute( 'aria-controls', extra.id );
        knop.setAttribute( 'aria-labelledby', naam.id );
        knop.setAttribute( 'aria-expanded', 'false' );
        knop.addEventListener( 'click', () => {
            extra.hidden = ! extra.hidden;
            knop.setAttribute( 'aria-expanded', String( ! extra.hidden ) );
        } );
        kop.append( ...kaart.querySelectorAll( ':scope > :is(.is-style-sfp-label,h3,.is-style-sfp-omvang)' ), knop );
        kaart.prepend( kop );
        extra.append( ...opties );
        actie.before( extra );
        return { knop, naam, extra };
    }

    function pakketten( groep, nummer ) {
        const vergelijk = groep.parentElement.querySelector( '.sfp-uitklap--vergelijk' );
        if ( vergelijk ) {
            const koppen = Array.from( vergelijk.querySelectorAll( 'thead th' ), cel => cel.textContent.trim() );
            vergelijk.querySelectorAll( 'tbody tr' ).forEach( rij => {
                rij.querySelectorAll( 'td' ).forEach( ( cel, i ) => {
                    if ( koppen[i + 1] ) cel.dataset.pakket = koppen[i + 1];
                } );
            } );
        }

        const lijst = Array.from( groep.querySelectorAll( ':scope > .sfp-kaart' ),
            ( kaart, i ) => pakket( kaart, nummer + '-' + i ) ).filter( Boolean );
        let vorige;
        function schik() {
            // Dezelfde containerquery bepaalt de indeling en de bediening.
            const breed = getComputedStyle( groep ).getPropertyValue( '--sfp-pakketten-naast' ).trim() === '1';
            if ( vorige === breed ) return;
            vorige = breed;
            const actief = document.activeElement;
            if ( vergelijk ) {
                if ( breed ) groep.after( vergelijk );
                else groep.before( vergelijk );
                if ( vergelijk.contains( actief ) ) actief.focus( { preventScroll: true } );
            }
            for ( const { knop, naam, extra } of lijst ) {
                if ( breed && knop === actief ) {
                    naam.tabIndex = -1;
                    naam.focus( { preventScroll: true } );
                }
                if ( ! breed && extra.contains( actief ) ) knop.setAttribute( 'aria-expanded', 'true' );
                knop.hidden = breed;
                extra.hidden = ! breed && knop.getAttribute( 'aria-expanded' ) !== 'true';
            }
        }
        schik();
        // Een gewijzigde tabelpositie mag geen nieuwe wijziging in dezelfde meetronde veroorzaken.
        if ( window.ResizeObserver ) new ResizeObserver( () => requestAnimationFrame( schik ) ).observe( groep );
        else window.addEventListener( 'resize', schik );
    }

    function onderwerpen( lijst ) {
        const uitleg = document.createElement( 'div' );
        uitleg.className = 'sfp-dienst-uitleg';
        uitleg.append( ...lijst.parentElement.querySelectorAll( ':scope > :is(h2,p)' ) );
        lijst.before( uitleg );
        lijst.querySelectorAll( 'li a' ).forEach( link => {
            const naam = document.createElement( 'span' );
            naam.append( ...link.childNodes );
            link.append( naam );
        } );
    }

    function start() {
        const inhoud = document.querySelector( 'body.sfp-dienst-v2 #primary .entry-content' );
        if ( ! inhoud ) return;
        const incompany = document.body.classList.contains( 'sfp-dienst-incompany' );
        inhoud.querySelectorAll( '.sfp-sectie__binnen > .sfp-uitklap--groot' ).forEach( el => situaties( el, incompany ) );
        inhoud.querySelectorAll( '.sfp-kolommen--pakketten' ).forEach( pakketten );
        inhoud.querySelectorAll( '.sfp-sectie__binnen > ul.sfp-onderwerpen' ).forEach( onderwerpen );
        inhoud.querySelectorAll( '.sfp-reviews--grid .sfp-review__text' ).forEach( tekst => {
            if ( ! tekst.textContent.trim() ) tekst.closest( '.sfp-review' ).classList.add( 'sfp-alleen-sterren' );
        } );
        inhoud.querySelectorAll( '.sfp-faq .cursus-data-wrapper' ).forEach( data => {
            for ( const deel of Array.from( data.childNodes ) ) {
                if ( deel.nodeType !== Node.TEXT_NODE || deel.textContent.trim() !== '•' ) continue;
                const stip = document.createElement( 'span' );
                stip.className = 'sfp-datum-scheiding';
                deel.replaceWith( stip );
                stip.append( deel );
            }
        } );
    }
    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start );
    else start();
}() );
