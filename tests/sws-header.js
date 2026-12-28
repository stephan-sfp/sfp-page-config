/** node tests/sws-header.js • reken alleen met de zichtbare Astra-balk. */
'use strict';
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const assert = require( 'node:assert/strict' );
const script = fs.readFileSync( path.join( __dirname, '../assets/blokken/sws-home.js' ), 'utf8' );

function page( transparent = true, observe = true ) {
    const heights = [ 0, 74.4 ];
    const bars = heights.map( ( h, i ) => ( { getBoundingClientRect: () => ( { height: heights[i] } ) } ) );
    const hero = { style: { setProperty( key, value ) { this[key] = value; } } };
    const seen = new Set();
    let update;
    const window = {
        ResizeObserver: observe,
        addEventListener( name, fn ) { if ( name === 'resize' ) update = fn; },
    };
    const document = {
        readyState: 'complete',
        body: { classList: { contains: name => transparent && name === 'ast-theme-transparent-header' } },
        querySelector: q => q === '#post-377 .sfp-held--breed' ? hero : null,
        querySelectorAll: q => q === '#masthead .ast-main-header-wrap' ? bars : [],
    };
    class ResizeObserver {
        constructor( fn ) { update = fn; }
        observe( element ) { seen.add( element ); }
    }
    vm.runInNewContext( script, { document, window, ResizeObserver } );
    return { heights, seen, update, space: () => hero.style['--sfp-sws-header'] };
}

for ( const observe of [ true, false ] ) {
    const t = page( true, observe );
    assert.equal( t.space(), '75px' );
    assert.equal( t.seen.size, observe ? 2 : 0 );
    t.heights[1] = 96;
    t.update();
    assert.equal( t.space(), '96px' );
    t.heights.splice( 0, 2, 102, 0 );
    t.update();
    assert.equal( t.space(), '102px' );
}
assert.equal( page( false ).space(), undefined );
console.log( 'OK: SwS balkhoogte, letterwissel, breekpunt, resize en niet-transparante header' );
