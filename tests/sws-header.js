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

// De aankondiging en de titel veranderen onafhankelijk van de Astra-balk.
const changes = new Map();
class ResizeObserver {
    constructor( fn ) { this.update = fn; }
    observe( element ) { changes.set( element, this.update ); }
}
const compact = { matches: true, addEventListener( event, fn ) { changes.set( this, fn ); } };
const banner = { offsetHeight: 41 };
const first = { nodeType: 3, data: 'Presentation coach for ' };
const green = { nodeType: 1, textContent: 'tech' };
const last = { nodeType: 3, data: ' PROFESSIONALS' };
const title = { clientWidth: 360, childNodes: [ first, green, last ] };
const elements = { '#sfp-banner': banner, '#post-377 .sfp-held--breed': {}, '#post-377 .sfp-held--breed h1': title };
const style = { setProperty( key, value ) { this[key] = value; } };
const document = {
    readyState: 'complete',
    documentElement: { style },
    querySelector: q => elements[q] || null,
    querySelectorAll: () => [],
    createElement: () => ( { getContext: () => ( { measureText: word => ( { width: word.length * 25 } ) } ) } ),
};
vm.runInNewContext( script, {
    document,
    window: { ResizeObserver },
    ResizeObserver,
    matchMedia: () => compact,
    getComputedStyle: () => ( { fontWeight: '900', fontSize: '36px', fontFamily: 'sans-serif', letterSpacing: 'normal' } ),
} );
assert.equal( style['--sfp-banner-h'], '41px' );
banner.offsetHeight = 67;
changes.get( banner )();
assert.equal( style['--sfp-banner-h'], '67px' );
banner.hidden = true;
changes.get( banner )();
assert.equal( style['--sfp-banner-h'], '0px' );
compact.matches = false;
banner.hidden = false;
changes.get( banner )();
assert.equal( style['--sfp-banner-h'], '0px' );
compact.matches = true;
changes.get( compact )();
assert.equal( style['--sfp-banner-h'], '67px' );

const resizeTitle = width => {
    title.clientWidth = width;
    changes.get( title )();
    assert.equal( green.textContent, 'tech' );
};
resizeTitle( 310 );
assert.equal( first.data, 'Presentation coach for ' );
assert.equal( last.data, ' PROFES\u00adSIONALS' );
resizeTitle( 270 );
assert.equal( first.data, 'Presen\u00adtation coach for ' );
resizeTitle( 360 );
assert.equal( first.data, 'Presentation coach for ' );
assert.equal( last.data, ' PROFESSIONALS' );
console.log( 'OK: SwS balkhoogte, letterwissel, breekpunt, resize, aankondiging en uitvergrote kop' );
