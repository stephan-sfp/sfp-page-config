/** node tests/detail-opening.js */
'use strict';
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const assert = require( 'node:assert/strict' );
const source = fs.readFileSync( path.join( __dirname, '../assets/detail-opening.js' ), 'utf8' );

// Astra zet een tweede set desktop- en mobiele koppen binnen #ast-fixed-header.
// Alleen de rechtstreekse kinderen van #masthead mogen hier donker worden.
const css = fs.readFileSync( path.join( __dirname, '../assets/detail-opening.css' ), 'utf8' );
const kleurblok = css.split( 'body.sfp-incompany-detail {' )[ 0 ];
assert.match( kleurblok, /:is\(\.sfp-dienst-dga,\.sfp-dienst-dst\) #masthead \{/ );
const kopregels = kleurblok.split( '\n' ).map( line => line.trim() ).filter( line => line.startsWith( '&' ) );
assert.equal( kopregels.length, 4 );
for ( const selector of kopregels ) {
    assert.match( selector, /^& > (?:#ast-desktop-header|#ast-mobile-header|:is\(#ast-desktop-header,#ast-mobile-header\)) / );
}
assert.doesNotMatch( css, /#masthead #ast-(?:desktop|mobile)-header/ );

const frames = new Set();
const delays = new Set();
const listeners = new Map();
const observers = new Map();
function listen( type, callback, options ) {
    listeners.set( type, callback );
    options?.signal.addEventListener( 'abort', () => listeners.delete( type ) );
}
function flush() {
    for ( const frame of frames ) { frames.delete( frame ); frame(); }
}
class ResizeObserver {
    constructor( callback ) { this.callback = callback; }
    observe( element ) { observers.set( element, this ); }
    disconnect() { for ( const [ el, observer ] of observers ) if ( observer === this ) observers.delete( el ); }
}
const window = {
    innerHeight: 320,
    ResizeObserver,
    requestAnimationFrame( callback ) { frames.add( callback ); return callback; },
    cancelAnimationFrame( callback ) { frames.delete( callback ); },
    setTimeout( callback ) { delays.add( callback ); return callback; },
    clearTimeout( callback ) { delays.delete( callback ); },
    addEventListener: listen,
    getComputedStyle: item => item,
    scrollBy( { top } ) { tab.top -= top; },
};
const word = { data: 'Presentatietraining' };
const panel = {
    top: 135,
    style: { setProperty( key, value ) { this[ key ] = value; } },
    getClientRects: () => [ 1 ],
    getBoundingClientRect: () => panel,
    querySelectorAll: () => [ word ],
};
const header = {
    addEventListener: listen,
    querySelector: query => query.includes( 'content' ) ? panel : { addEventListener: listen },
};
const sticky = {
    top: 0, bottom: 115, height: 115, position: 'fixed',
    getBoundingClientRect: () => sticky,
    addEventListener: listen,
};
const tab = {
    top: 16,
    getBoundingClientRect: () => tab,
    getClientRects: () => [ 1 ],
};
const document = {
    activeElement: tab, body: {},
    addEventListener: listen,
    querySelectorAll: query => query.includes( '#wpadminbar' ) ? [ sticky ] : [ header ],
    createTreeWalker: currentNode => ( { currentNode, nextNode() { if ( this.done ) return false; this.done = true; return true; } } ),
};
vm.runInNewContext( source, { window, document, ResizeObserver, NodeFilter: { SHOW_TEXT: 4 }, AbortController } );
assert.equal( word.data, 'Presentatie\u00adtraining' );
listeners.get( 'click' )();
flush();
assert.equal( panel.style[ '--sfp-menu-boven' ], '135px' );
panel.top = 77;
listeners.get( 'resize' )();
flush();
assert.equal( panel.style[ '--sfp-menu-boven' ], '77px' );

const anchor = () => listeners.get( 'sfp-detail-anker' )( { target: tab } );
anchor();
flush();
assert.equal( tab.top, 131 );
sticky.bottom = 77;
listeners.get( 'transitionend' )();
flush();
assert.equal( tab.top, 93 );
tab.top -= 20;
observers.get( document.body ).callback();
flush();
assert.equal( tab.top, 93 );
anchor();
assert.equal( delays.size, 1 );
listeners.get( 'wheel' )();
assert.equal( delays.size, 0 );
assert.equal( observers.has( document.body ), false );
assert.equal( frames.size, 0 );
console.log( 'Incompany. Menuhoogte, afbreking, correctie onder de vaste kop en onderbreking akkoord.' );
