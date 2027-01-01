// node tests/whatsapp.js
'use strict';
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const vm = require( 'node:vm' );
const path = require( 'node:path' );
const source = fs.readFileSync( path.join( __dirname, '../includes/whatsapp.php' ), 'utf8' );
const script = source.match( /<script>([\s\S]+?)<\/script>/ )[1];
// De zwevende knop staat buiten #post-377. De WhatsApp-link in de footer blijft beschikbaar.
const home = fs.readFileSync( path.join( __dirname, '../assets/sws-home.css' ), 'utf8' );
assert.match(
    home,
    /@media screen and \(orientation:\s*landscape\) and \(max-height:\s*480px\)\s*\{\s*body\.page-id-377 #waButton\s*\{\s*display:\s*none;\s*\}\s*\}/,
    'Verberg alleen de zwevende knop op de lage, liggende SwS-homepage'
);
assert.match( home, /@media screen and \(922px <= width < 1280px\)\s*\{\s*body\.page-id-377 #waButton\s*\{ display:none; \}/ );
const marginRules = home.split( '@media screen and (min-width:1280px)' )[1].split( '\n}' )[0];
assert.match( marginRules, /body\.page-id-377 #waButton\s*\{[^}]*--sfp-sws-marge:calc\(50% - 566px\);[^}]*width:clamp\(48px, var\(--sfp-sws-marge\) - 24px, 60px\);[^}]*aspect-ratio:1;[^}]*left:calc\(100% - min\(45\.75px, var\(--sfp-sws-marge\) \/ 2\)\);[^}]*bottom:78px;/ );
assert.match( marginRules, /body\.page-id-377 #ast-scroll-top\s*\{\s*right:calc\(min\(45\.75px, \(50% - 566px\) \/ 2\) - 15\.75px\);/ );
for ( const [ viewport, scrollbar, size, left ] of [ [ 1280, 0, 50, 1218 ], [ 1280, 17, 48, 1206.25 ], [ 1440, 0, 60, 1364.25 ] ] ) {
    const width = viewport - scrollbar;
    const space = width / 2 - 566;
    const centre = Math.min( 45.75, space / 2 );
    assert.strictEqual( Math.max( 48, Math.min( space - 24, 60 ) ), size );
    assert.strictEqual( width - centre - size / 2, left );
    assert.ok( left > width - space && left + size < width );
}
console.log( 'OK: SwS WhatsApp boven de Astra-pijl, ook met vaste schuifbalk' );
for ( const sws of [ false, true ] ) {
    const classes = new Set();
    const button = {
        hasAttribute: name => sws && name === 'data-sfp-latepoint',
        classList: { add: name => classes.add( name ), remove: name => classes.delete( name ) },
    };
    const deferred = { selector: '.sfp-lp-laat' };
    const loaded = { selector: '.latepoint-book-form-wrapper' };
    const contact = { selector: '.srfm-form-container' };
    const controls = [ deferred, loaded, contact ];
    const events = {};
    const observed = new Set();
    let fire;
    class IntersectionObserver {
        constructor( callback, options ) {
            assert.equal( options.threshold, sws ? 0 : 0.05 );
            fire = callback;
        }
        observe( el ) { observed.add( el ); }
    }
    const listen = ( name, callback ) => { events[name] = callback; };
    const window = { addEventListener: listen, scrollY: 0 };
    const document = {
        addEventListener: listen,
        getElementById: id => id === 'waButton' ? button : null,
        querySelectorAll: selector => controls.filter( el => selector.split( /,\s*/ ).includes( el.selector ) ),
    };
    vm.runInNewContext( script, { document, window, IntersectionObserver } );
    events.DOMContentLoaded();
    assert.deepEqual( observed, new Set( sws ? controls : [ contact ] ) );
    const hidden = () => classes.has( 'is-hidden-by-form' );
    const intersect = ( target, isIntersecting ) => ( { target, isIntersecting, intersectionRatio: isIntersecting ? 0.001 : 0 } );
    window.scrollY = 201;
    events.scroll();
    assert.ok( classes.has( 'is-active' ) && ! hidden() );
    if ( ! sws ) {
        fire( [ intersect( contact, true ) ] );
        assert.ok( hidden() );
        fire( [ intersect( contact, false ) ] );
        assert.ok( ! hidden() );
        continue;
    }
    fire( [ intersect( deferred, true ) ] );
    assert.ok( hidden() );
    deferred.selector = loaded.selector;
    events.scroll();
    assert.ok( hidden() );
    fire( [ intersect( deferred, false ), intersect( contact, true ) ] );
    assert.ok( hidden() );
    fire( [ intersect( loaded, true ) ] );
    fire( [ intersect( contact, false ) ] );
    assert.ok( hidden() );
    fire( [ intersect( loaded, false ) ] );
    assert.ok( ! hidden() && classes.has( 'is-active' ) );
    fire( [ intersect( deferred, true ) ] );
    assert.ok( hidden() );
    window.scrollY = 200;
    events.scroll();
    fire( [ intersect( deferred, false ) ] );
    assert.ok( ! classes.has( 'is-active' ) && ! hidden() );
}
console.log( 'OK: SureForms overal, LatePoint alleen op SwS, tabwissel en terugkeer na scrollen' );

// De kaartbewaking beschermt de klikbare diensten op de geselecteerde homepages. Meet de vaste eindpositie,
// ook als de knop tijdens het inschuiven nog buiten het scherm staat.
{
    const homeScript = fs.readFileSync( path.join( __dirname, '../assets/home-whatsapp.js' ), 'utf8' );
    const cards = [ {}, {}, {} ];
    const classes = new Set( [ 'is-active' ] );
    const screen = { clientWidth: 390, clientHeight: 844 };
    const rect = { left: 167.5, right: 222.5, height: 55, top: 889 };
    const button = {
        classList: { toggle: ( name, value ) => value ? classes.add( name ) : classes.delete( name ) },
        getBoundingClientRect: () => rect,
    };
    const document = {
        readyState: 'complete',
        documentElement: screen,
        querySelector: q => q === '#waButton' ? button : null,
        querySelectorAll: q => q === '#post-377 #services .sfp-kaart, .sfp-home-v2 #services .sfp-kaart--link' ? cards : [],
    };
    let observer, resize, bottom = 20;
    class IntersectionObserver {
        constructor( callback, options ) {
            this.fire = ( ...states ) => callback( states.map( ( state, i ) =>
                ( { target: cards[i], isIntersecting: state } ) ), this );
            this.margin = options.rootMargin;
            this.seen = [];
            observer = this;
        }
        observe( target ) { this.seen.push( target ); }
        disconnect() { this.seen = []; }
    }
    const window = {
        IntersectionObserver,
        addEventListener( name, fn ) {
            assert.notEqual( name, 'scroll' );
            if ( name === 'resize' ) resize = fn;
        },
    };
    const getComputedStyle = () => ( { bottom: bottom + 'px' } );
    vm.runInNewContext( homeScript, { document, window, IntersectionObserver, getComputedStyle } );
    assert.ok( observer, 'De dienstkaarten moeten geobserveerd worden' );
    assert.match( source, /'home' === sfp_page_config_sws_pagina\(\) \|\| in_array\( sfp_page_config_home_merk\(\), array\( 'dps', 'dga', 'dst' \), true \)/ );
    assert.match( source, /sfp_page_config_asset_url\( 'home-whatsapp.js' \)/ );
    assert.deepEqual( observer.seen, cards );
    assert.equal( observer.margin, '-769px -167.5px -20px -167.5px' );
    const hidden = () => classes.has( 'is-hidden-by-card' );
    observer.fire( false, true, false );
    assert.ok( hidden() );
    observer.fire( true );
    observer.fire( false );
    assert.ok( hidden() );
    classes.add( 'is-hidden-by-form' );
    observer.fire( false, false );
    assert.ok( ! hidden() && classes.has( 'is-hidden-by-form' ) );
    classes.delete( 'is-hidden-by-form' );
    const old = observer;
    rect.height = 0;
    resize();
    assert.equal( old.seen.length, 0 );
    Object.assign( screen, { clientWidth: 1440, clientHeight: 900 } );
    Object.assign( rect, { height: 60, left: 690, right: 750 } );
    bottom = 25;
    resize();
    assert.equal( observer.margin, '-815px -690px -25px -690px' );
    old.fire( true );
    assert.ok( ! hidden() );
    observer.fire( false, false, false );
    assert.ok( ! hidden() && classes.has( 'is-active' ) );
    observer.fire( false, true );
    assert.ok( hidden() );
    observer.fire( false, false );
    assert.ok( ! hidden() );
    const shared = fs.readFileSync( path.join( __dirname, '../assets/whatsapp.css' ), 'utf8' );
    assert.match( shared, /#waButton\.is-hidden-by-card\s*\{[^}]*visibility:\s*hidden;[^}]*pointer-events:\s*none;/ );
}
console.log( 'OK: WhatsApp boven dienstkaarten van SwS, DPS, DGA en DST, draaien, formulier en terugkeer' );
