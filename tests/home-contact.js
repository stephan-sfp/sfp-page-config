/** node tests/home-contact.js */
'use strict';
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const assert = require( 'node:assert/strict' );
const code = fs.readFileSync( path.join( __dirname, '../assets/home-contact.js' ), 'utf8' );

function check( withIntro ) {
    const frames = new Set();
    let changed, resize, form;
    const bar = {
        bottom: 77, visibility: 'visible', position: 'sticky',
        getBoundingClientRect() { return { top: 0, bottom: this.bottom, height: this.bottom }; },
        addEventListener( name, cb ) { this[name] = cb; },
    };
    const buttons = [ 0, 1 ].map( index => ( {
        matches: q => q === '[role=tab]',
        click() { panel.hidden = index === 1; },
        focus() { document.activeElement = this; },
    } ) );
    const list = {
        querySelectorAll: () => buttons,
        addEventListener( name, cb ) { this[name] = cb; },
    };
    const makeTitle = y => ( {
        setAttribute( name, value ) { this[name] = value; },
        focus( options ) {
            assert.equal( options.preventScroll, true );
            document.activeElement = this;
            tabs.focusin();
        },
        getClientRects() { return this.hidden || panel.hidden ? [] : [ this.getBoundingClientRect() ]; },
        getBoundingClientRect() { return { top: y - window.scrollY, bottom: y + 34 - window.scrollY }; },
    } );
    const heading = makeTitle( 1400 );
    const intro = makeTitle( 1230 );
    const field = {
        getClientRects() { return [ this.getBoundingClientRect() ]; },
        getBoundingClientRect() { return { top: 1500 - window.scrollY, bottom: 1546 - window.scrollY }; },
    };
    const panel = {
        hidden: false,
        contains: node => node === form,
        querySelector: q => q === '.latepoint-booking-form-element' ? form : q === '.sfp-gesprek-belofte' && withIntro ? intro : null,
    };
    const tabs = {
        contains: node => [ heading, intro, field ].includes( node ),
        querySelector: q => q === '.sfp-tablijst' ? list : q.startsWith( '.sfp-tabpaneel' ) ? panel : null,
        addEventListener( name, cb ) { this[name] = cb; },
    };
    const document = {
        readyState: 'loading', activeElement: null,
        addEventListener( name, cb ) { this[name] = cb; },
        querySelector: q => q.includes( 'body.sfp-home-v2' ) && q.includes( '.sfp-boekkaart' ) ? tabs : null,
        querySelectorAll: () => [ bar ],
    };
    const window = {
        scrollY: 210, innerHeight: 844,
        requestAnimationFrame( fn ) { frames.add( fn ); return fn; },
        cancelAnimationFrame( fn ) { frames.delete( fn ); },
        getComputedStyle: node => node,
        scrollBy( { top } ) { this.scrollY += top; },
        scrollTo( { top } ) { this.scrollY = top; },
        ResizeObserver: class {
            constructor( cb ) { resize = cb; }
            observe() {}
        },
    };
    class MutationObserver {
        constructor( cb ) { changed = cb; }
        observe( target, opts ) {
            assert.equal( target, panel );
            assert.ok( opts.subtree && opts.childList && opts.attributeFilter.includes( 'class' ) );
        }
    }
    const step = ( type, loaded = true ) => {
        heading.hidden = withIntro && type === 'booking__datepicker';
        const classList = [ 'current-step-' + type, loaded ? 'step-content-loaded' : 'step-content-loading' ];
        classList.contains = classList.includes;
        form = { classList, querySelector: () => heading };
        changed();
        for ( const cb of frames ) { frames.delete( cb ); cb(); }
    };
    vm.runInNewContext( code, { window, document, MutationObserver } );
    document.DOMContentLoaded();
    step( 'booking__datepicker' );
    step( 'customer', false );
    assert.equal( window.scrollY, 210 );
    assert.equal( document.activeElement, null );
    step( 'customer' );
    assert.equal( document.activeElement, heading );
    assert.equal( heading.tabindex, '-1' );
    assert.equal( heading.getBoundingClientRect().top, 93 );
    bar.bottom = 102;
    resize();
    assert.equal( heading.getBoundingClientRect().top, 118 );
    step( 'booking__datepicker' );
    assert.equal( document.activeElement, withIntro ? intro : heading );
    assert.equal( document.activeElement.getBoundingClientRect().top, 118 );
    const switchTo = key => list.keydown( { key, target: buttons[0], preventDefault() {} } );
    switchTo( 'End' );
    assert.equal( document.activeElement, buttons[1] );
    document.activeElement = field;
    window.scrollY = 1460;
    tabs.focusin();
    step( 'customer' );
    assert.equal( field.getBoundingClientRect().top, 118 );
    assert.equal( document.activeElement, field );
    switchTo( 'Home' );
    assert.equal( document.activeElement, buttons[0] );
    assert.equal( panel.hidden, false );
}
check( true );
check( false );
vm.runInNewContext( code, { document: { readyState: 'complete', querySelector: () => null } } );
console.log( 'OK: laden, focus onder Astra, terug met en zonder gespreksbelofte, verborgen paneel, Home en End.' );
