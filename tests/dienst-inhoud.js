/* Controle van de echte handlers bij draaien en tekstvergroting. */
'use strict';
const fs = require( 'node:fs' );
const vm = require( 'node:vm' );
const assert = require( 'node:assert/strict' );
const script = new vm.Script( fs.readFileSync( __dirname + '/../assets/dienst-inhoud.js', 'utf8' ) );

function proef( dienst ) {
    const media = { matches: true, addEventListener( soort, fn ) { this[soort] = fn; } };
    let wijzig, frame, breed = false;
    const doc = { createElement: () => new Element(), activeElement: null };
    class Element {
        constructor() {
            this.handlers = {};
            this.kinderen = {};
            this.attributen = {};
            this.dataset = {};
            this.isConnected = true;
        }
        querySelector( selector ) { return this.kinderen[selector]; }
        querySelectorAll( selector ) { return this.kinderen[selector] || []; }
        addEventListener( soort, fn ) { this.handlers[soort] = fn; }
        setAttribute( naam, waarde ) { this.attributen[naam] = waarde; }
        getAttribute( naam ) { return this.attributen[naam]; }
        contains( kind ) { return !! kind && ( kind === this || this.contains( kind.parentElement ) ); }
        focus() { doc.activeElement = this; }
        append( ...rij ) { rij.forEach( el => { el.parentElement = this; } ); }
        prepend( el ) { this.kop = el; this.append( el ); }
        before( el ) { this.ervoor = el; }
        after( el ) { this.erna = el; }
        replaceWith( el ) { this.isConnected = false; el.isConnected = true; }
    }

    const inhoud = new Element(), lijst = new Element(), regel = new Element();
    const titel = new Element(), samenvatting = new Element(), tekst = new Element();
    samenvatting.kinderen.h3 = titel;
    regel.kinderen[':scope > summary'] = samenvatting;
    regel.kinderen[':scope > .sfp-uitklap__inhoud'] = tekst;
    regel.open = true;
    lijst.kinderen[':scope > details'] = [ regel ];
    inhoud.kinderen['.sfp-sectie__binnen > .sfp-uitklap--groot'] = [ lijst ];

    const groep = new Element(), kaart = new Element(), actie = new Element(), naam = new Element(), optie = new Element();
    groep.parentElement = new Element();
    const tabel = new Element(), cel = new Element(), rij = new Element();
    tabel.kinderen['thead th'] = [ { textContent: '' }, { textContent: 'Basis' } ];
    tabel.kinderen['tbody tr'] = [ rij ];
    rij.kinderen.td = [ cel ];
    groep.parentElement.kinderen['.sfp-uitklap--vergelijk'] = tabel;
    groep.kinderen[':scope > .sfp-kaart'] = [ kaart ];
    kaart.kinderen[':scope > h3'] = naam;
    kaart.kinderen[':scope > .is-style-sfp-pijl'] = actie;
    kaart.kinderen[':scope > :is(.is-style-sfp-plus,.sfp-lijst)'] = [ optie ];
    kaart.kinderen[':scope > :is(.is-style-sfp-label,h3,.is-style-sfp-omvang)'] = [ naam ];
    inhoud.kinderen['.sfp-kolommen--pakketten'] = [ groep ];
    doc.querySelector = s => dienst && s === 'body.sfp-dienst-v2 #primary .entry-content' ? inhoud : null;
    doc.body = { classList: { contains: cls => cls === 'sfp-dienst-' + dienst } };
    const knoppen = [];
    doc.createElement = tag => {
        const el = new Element();
        if ( tag === 'button' ) knoppen.push( el );
        return el;
    };
    class Observer {
        constructor( fn ) { wijzig = fn; }
        observe( target ) { assert.equal( target, groep ); }
    }

    script.runInNewContext( {
        document: doc, matchMedia: () => media,
        window: { ResizeObserver: Observer }, ResizeObserver: Observer,
        getComputedStyle: () => ( { getPropertyValue: () => breed ? '1' : '' } ),
        requestAnimationFrame: fn => { frame = fn; }
    } );
    if ( ! dienst ) return assert.equal( knoppen.length, 0 );

    if ( dienst === 'incompany' ) {
        for ( let i = 0; i < 3; i++ ) {
            samenvatting.focus();
            media.matches = false;
            media.change();
            assert.equal( doc.activeElement, titel );
            assert.equal( titel.parentElement, tekst.parentElement );
            media.matches = true;
            media.change();
            assert.equal( doc.activeElement, samenvatting );
            assert.equal( tekst.parentElement, regel );
            assert.equal( regel.open, true );
        }
    } else {
        assert.equal( titel.parentElement, tekst.parentElement );
        assert.equal( regel.isConnected, false );
    }

    const knop = knoppen[0], meer = actie.ervoor;
    assert.equal( cel.dataset.pakket, 'Basis' );
    assert.equal( groep.ervoor, tabel );
    assert.equal( meer.hidden, true );
    assert.equal( knop.getAttribute( 'aria-labelledby' ), naam.id );
    assert.equal( knop.getAttribute( 'aria-controls' ), meer.id );
    assert.equal( optie.parentElement, meer );
    knop.handlers.click();
    assert.equal( meer.hidden, false );
    for ( let i = 0; i < 3; i++ ) {
        knop.focus();
        breed = true;
        wijzig();
        assert.equal( knop.hidden, false );
        frame();
        assert.equal( groep.erna, tabel );
        assert.equal( knop.hidden, true );
        assert.equal( doc.activeElement, naam );
        assert.equal( meer.hidden, false );
        breed = false;
        wijzig();
        frame();
        assert.equal( knop.hidden, false );
        assert.equal( meer.hidden, false );
        assert.equal( knop.getAttribute( 'aria-expanded' ), 'true' );
    }
    knop.handlers.click();
    assert.equal( meer.hidden, true );
}
[ '', 'training', 'incompany', 'coaching' ].forEach( proef );
console.log( 'Diensten. Situaties, pakketvergelijking, open stand en focus geslaagd.' );
