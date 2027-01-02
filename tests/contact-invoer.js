/** node tests/contact-invoer.js */
'use strict';
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const assert = require( 'node:assert/strict' );
const source = fs.readFileSync( path.join( __dirname, '../assets/contact-kaart.js' ), 'utf8' );

function check( single ) {
    const styles = new Map(), frames = new Set(), listeners = {};
    const resize = new Map(), mutations = new Map(), visible = new Map();
    const observer = callbacks => class {
        constructor( fn ) { this.fn = fn; }
        observe( node ) { callbacks.set( node, this.fn ); }
        unobserve( node ) { callbacks.delete( node ); }
        disconnect() {
            for ( const [ node, fn ] of callbacks ) if ( this.fn === fn ) callbacks.delete( node );
        }
    };
    const window = {
        ResizeObserver: observer( resize ), MutationObserver: observer( mutations ), IntersectionObserver: observer( visible ),
        requestAnimationFrame( fn ) { frames.add( fn ); return fn; },
        cancelAnimationFrame( fn ) { frames.delete( fn ); }, addEventListener() {},
    };
    // De container bedekt het hele veld. Alleen de knop bepaalt de inzet.
    let width = 270, hidden = false, button, covered;
    const rect = ( left, size ) => hidden ? { left: 0, right: 0, width: 0 } : { left, right: left + size, width: size };
    const container = { getBoundingClientRect: () => rect( 38, width ) };
    const wrap = {
        querySelector( selector ) {
            if ( selector.includes( '.iti__country-container' ) ) return container;
            return button && selector.includes( '.' + button.className ) ? button : null;
        },
    };
    const field = {
        value: '00000000000',
        closest: selector => selector === '.srfm-block-wrap' ? wrap : null,
        getBoundingClientRect: () => rect( 38, width ),
        style: { setProperty: ( key, value ) => styles.set( key, value ), removeProperty: key => styles.delete( key ) },
        addEventListener( name, fn ) { listeners[ name ] = fn; },
    };
    const list = { querySelectorAll: () => [ {}, {} ], addEventListener() {} };
    const tabs = { querySelector: () => list }, form = {};
    const section = {
        id: single ? '' : 'bericht', addEventListener() {},
        querySelectorAll: selector => selector.includes( 'input[type=tel]' ) ? [ field ] : [],
        querySelector: selector => ( {
            '.sfp-boekkaart .sfp-tabs': single ? null : tabs, '#mensagem': single ? { id: 'mensagem' } : null,
            'form.srfm-form': form,
        } )[ selector ] || null,
    };
    const document = {
        readyState: 'complete', querySelector: () => section, querySelectorAll: () => [],
        body: { classList: { toggle( name, state ) { assert.equal( name, 'sfp-contact-bij-kaart' ); covered = state; } } },
    };
    function expect( pixels, reason ) {
        for ( const fn of frames ) { frames.delete( fn ); fn(); }
        assert.equal( styles.get( '--sfp-contact-land' ), pixels ? pixels + 'px' : undefined, reason );
        assert.equal( field.value, '00000000000' );
    }
    function install( className, size ) {
        button = {
            className, size, tagName: className === 'iti__selected-country' ? 'BUTTON' : 'DIV',
            getBoundingClientRect() { return rect( 39, this.size ); },
        };
        mutations.get( wrap )?.( [ { type: 'childList', target: wrap } ] );
        resize.get( button )?.();
        resize.get( container )?.();
    }
    if ( ! single ) install( 'iti__selected-country', 55.06 );
    vm.runInNewContext( source, { window, document, location: { hash: '' }, MutationObserver: window.MutationObserver } );
    if ( single ) install( 'iti__selected-flag', 55.06 );
    resize.get( container )?.();
    resize.get( button )?.();
    expect( 65, '1 px rand, 55,06 px knop en 8 px ruimte' );
    button.size = 82;
    listeners.countrychange();
    expect( 91, 'langere landcode' );
    button.size = 164;
    resize.get( button )?.();
    expect( 173, '200% tekst' );
    hidden = true;
    resize.get( field )?.();
    resize.get( button )?.();
    expect( 0, 'tijdelijk verborgen veld' );
    hidden = false;
    resize.get( field )?.();
    resize.get( button )?.();
    expect( 173, 'formulier weer zichtbaar' );
    width = 173;
    resize.get( field )?.();
    expect( 0, 'geen ruimte voor invoer' );
    width = 172;
    resize.get( field )?.();
    expect( 0, 'inzet groter dan veld' );
    width = 280;
    resize.get( field )?.();
    expect( 173, 'groter veld' );
    const previous = button;
    button = null;
    mutations.get( wrap )( [ { type: 'childList', target: wrap } ] );
    assert.equal( resize.has( previous ), false );
    expect( 0, 'oude landkeuze losgekoppeld' );
    install( 'iti__selected-country', 49 );
    expect( 58, 'opnieuw geïnitialiseerde landkeuze' );
    button.size = 61;
    resize.get( button )?.();
    expect( 70, 'nieuwe knop blijft gevolgd' );
    const seen = visible.get( single ? form : tabs );
    assert.equal( typeof seen, 'function' );
    for ( const state of [ false, true, false ] ) {
        seen( [ { isIntersecting: ! state }, { isIntersecting: state } ] );
        assert.equal( covered, state );
    }
}

check( false );
check( true );
console.log( 'Contactinvoer en zichtbaarheid bij tabs en los formulier akkoord.' );
