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
