/** node tests/dienst-contact.js */
'use strict';
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const assert = require( 'node:assert/strict' );
const source = fs.readFileSync( path.join( __dirname, '../assets/dienst-contact.js' ), 'utf8' );

function check( section, panels ) {
    const location = new URL( 'https://example.test/dienst/#' + panels[ 1 ] );
    let focus;
    let active = 0;
    const buttons = panels.map( ( id, i ) => ( {
        id: id + '-k',
        getAttribute: name => name === 'aria-controls' ? id : String( active === i ),
        click() { active = i; },
        focus( options ) {
            assert.equal( options.preventScroll, true );
            focus = i;
        },
        getBoundingClientRect: () => ( { top: 3000 + i * 60 - window.scrollY } ),
    } ) );
    const handlers = {};
    const frames = new Set();
    function flush() {
        for ( const cb of frames ) { frames.delete( cb ); cb(); }
    }
    const bar = {
        bottom: 98, position: 'sticky',
        getBoundingClientRect: () => ( { top: 0, bottom: bar.bottom, height: bar.bottom } ),
    };
    const window = {
        scrollY: 0,
        innerHeight: 844,
        requestAnimationFrame( fn ) { frames.add( fn ); return fn; },
        cancelAnimationFrame( fn ) { frames.delete( fn ); },
        addEventListener( name, cb, capture ) {
            if ( name === 'click' ) assert.equal( capture, true );
            handlers[ name ] = cb;
        },
        getComputedStyle: node => node,
        scrollTo( { top } ) { this.scrollY = top; },
    };
    const tabs = {
        closest: () => ( { id: section } ),
        querySelector: () => ( { querySelectorAll: () => buttons } ),
    };
    let observe;
    let hidden = false;
    window.IntersectionObserver = class {
        constructor( callback ) { observe = callback; }
        observe( target ) { assert.equal( target.id, 'aanvragen' ); }
    };
    const calculator = {
        classList: { toggle( name, state ) { assert.equal( name, 'sfp-bij-aanvraag' ); hidden = state; } },
    };
    const document = {
        readyState: 'interactive',
        querySelector: q => q.includes( 'body.sfp-dienst-v2' ) ? tabs :
            q === '#sticky-mobile-cta:has(a[href="#calculator"])' ? calculator : null,
        querySelectorAll: () => [ bar ],
    };
    const entries = [ location.hash ];
    const history = {
        pushState( state, title, hash ) {
            entries.push( hash );
            location.hash = hash;
        },
    };
    const visit = ( href, ctrlKey = false ) => {
        let cancelled = false;
        const link = new URL( href, location );
        link.hasAttribute = () => false;
        handlers.click( {
            ctrlKey, target: { closest: () => link },
            preventDefault() { cancelled = true; },
        } );
        flush();
        return cancelled;
    };
    const checkTab = i => {
        assert.equal( active, i );
        assert.equal( focus, i );
        assert.equal( buttons[ i ].getBoundingClientRect().top, bar.bottom + 16 );
    };

    vm.runInNewContext( source, { window, document, location, history } );
    assert.equal( Boolean( observe ), section === 'aanvragen' );
    if ( observe ) {
        observe( [ { isIntersecting: true } ] );
        assert.equal( hidden, true );
        observe( [ { isIntersecting: true }, { isIntersecting: false } ] );
        assert.equal( hidden, false );
    }
    flush();
    checkTab( 1 );
    bar.bottom = 158;
    handlers.load();
    flush();
    checkTab( 1 );
    assert.equal( visit( '#' + section ), true );
    checkTab( 0 );
    assert.equal( visit( '#' + section ), true );
    assert.equal( entries.length, 2 );
    assert.equal( visit( '#' + panels[ 1 ], true ), false );
    assert.equal( visit( 'https://other.test/dienst/#' + panels[ 1 ] ), false );
    assert.equal( visit( '/extern/#' + section ), false );
    assert.equal( visit( '#onbekend' ), false );
    assert.equal( visit( '#%ab' ), false );
    checkTab( 0 );

    location.hash = entries[ 0 ];
    handlers.popstate();
    handlers.hashchange();
    assert.equal( frames.size, 1 );
    flush();
    checkTab( 1 );
    assert.equal( visit( '#' + buttons[ 0 ].id ), true );
    checkTab( 0 );
    assert.equal( visit( '#' + panels[ 1 ] ), true );
    checkTab( 1 );
}

check( 'inschrijven', [ 'sfp-tab-5', 'orientatiegesprek' ] );
check( 'proefsessie', [ 'sfp-tab-1', 'aanvragen' ] );
check( 'aanvragen', [ 'offerte', 'adviesgesprek' ] );
vm.runInNewContext( source, { document: { readyState: 'complete', querySelector: () => null } } );
console.log( 'OK: drie contactkaarten met directe paneellinks, sectielink, aangepaste balk, toetsbediening en terug.' );
