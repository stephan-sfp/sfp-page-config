/** node tests/sws-ontwerp5.js */
'use strict';
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const assert = require( 'node:assert/strict' );
const script = fs.readFileSync( path.join( __dirname, '../assets/blokken/sws-ontwerp5.js' ), 'utf8' );

// Ook de specifiekere kaartregel moet de kop natuurlijk laten doorlopen.
{
    const css = fs.readFileSync( path.join( __dirname, '../assets/sws-ontwerp5.css' ), 'utf8' );
    const rule = selector => {
        const start = css.indexOf( selector + ' {' );
        assert.notEqual( start, -1, selector );
        return css.slice( start, css.indexOf( '}', start ) );
    };
    for ( const selector of [
        '#post-377 :is(.sfp-held, .sfp-sectie) .wp-block-heading',
        '#post-377 #services .sfp-kaart > h3',
    ] ) {
        assert.match( rule( selector ), /text-wrap:\s*wrap;/ );
        assert.match( rule( selector ), /max-width:\s*none;/ );
    }
    const column = '#post-377 .sfp-kolommen--tekst-boek';
    assert.match( rule( column + ':has(> figure:is(.sfp-zt-beeld,.is-style-sfp-omslag)) > .sfp-kolom' ), /max-width:\s*none;/ );
    assert.match( rule( column + ' > .sfp-kolom > .wp-block-heading' ), /justify-self:\s*stretch;/ );
    assert.match( rule( column + ' > .sfp-kolom > p' ), /max-width:\s*620px;/ );
}

function page( { open = false, text = 'Read more', more = 'Read less', markup = false, coach = true, loading = false } = {} ) {
    const summary = {
        textContent: text,
        children: markup ? [ {} ] : [],
        setAttribute( key, value ) { this[key] = value; },
    };
    const details = {
        open,
        querySelector: q => q === ':scope > summary' ? summary : null,
        addEventListener( name, fn ) { this[name] = fn; },
    };
    const column = { querySelector: q => q === '.sfp-uitklap--compact details' ? details : null };
    const document = {
        readyState: loading ? 'loading' : 'complete',
        querySelector: q => coach && q === '#post-377 .sfp-kolommen--tekst-beeld:has(.wp-image-362)' ? column : null,
        addEventListener( name, fn ) { this[name] = fn; },
    };
    vm.runInNewContext( script, { document, window: { sfpSws: { readLess: more } } } );
    if ( loading ) document.DOMContentLoaded();
    return { details, summary };
}
function label( summary, value ) {
    assert.equal( summary.textContent, value );
    assert.equal( summary['aria-label'], value );
}
for ( const loading of [ true, false ] ) {
    const { details, summary } = page( { loading } );
    label( summary, 'Read more' );
    details.open = true;
    details.toggle();
    label( summary, 'Read less' );
    details.open = false;
    details.toggle();
    label( summary, 'Read more' );
}
const restored = page( { open: true, text: 'Meer', more: 'Minder' } );
label( restored.summary, 'Minder' );
restored.details.open = false;
restored.details.toggle();
label( restored.summary, 'Meer' );
for ( const opts of [ { markup: true }, { more: '' }, { text: '' }, { coach: false } ] ) {
    assert.equal( page( opts ).details.toggle, undefined );
}
console.log( 'OK: coachfoto 362, wisseltekst en toegankelijke naam' );

// LatePoint laadt na de pagina en wisselt de inhoud vóór het einde van de overgang.
function calendar() {
    const frames = new Map();
    const header = {
        bottom: 77, visibility: 'visible', position: 'fixed',
        getBoundingClientRect() { return { top: 0, bottom: this.bottom, height: this.bottom }; },
        addEventListener( name, cb ) { this[name] = cb; },
    };
    const title = {
        setAttribute( name, value ) { this[name] = value; },
        focus( options ) {
            assert.equal( options.preventScroll, true );
            document.activeElement = this;
            panel.focusin();
        },
        getClientRects() { return [ this.getBoundingClientRect() ]; },
        getBoundingClientRect() { return { top: 1200 - window.scrollY }; },
    };
    const form = {
        classList: [],
        querySelector: q => q === '.latepoint-heading-w .os-heading-text' ? title : null,
    };
    const panel = {
        hidden: false,
        contains: node => node === title,
        addEventListener( name, cb ) { this[name] = cb; },
        querySelector: q => q === '.latepoint-booking-form-element' ? form : null,
    };
    const document = {
        readyState: 'complete',
        activeElement: null,
        querySelector: q => q.startsWith( '#post-377 #discovery-call .sfp-tabpaneel' ) ? panel : null,
        querySelectorAll: () => [ header, { visibility: 'hidden', position: 'fixed', addEventListener() {} } ],
    };
    let mutation, resize;
    const window = {
        innerHeight: 844, scrollY: 210,
        getComputedStyle: el => el,
        requestAnimationFrame( callback ) { frames.set( callback, callback ); return callback; },
        cancelAnimationFrame( id ) { frames.delete( id ); },
        scrollBy( { top } ) { this.scrollY += top; },
        scrollTo( { top, behavior } ) { assert.equal( behavior, 'instant' ); this.scrollY = top; },
        ResizeObserver: class {
            constructor( cb ) { resize = cb; }
            observe() {}
        },
    };
    class MutationObserver {
        constructor( cb ) { mutation = cb; }
        observe( target, opts ) {
            assert.equal( target, panel );
            assert.ok( opts.subtree && opts.childList && opts.attributeFilter.includes( 'class' ) );
        }
    }
    function step( code, status ) {
        form.classList = [ 'latepoint-booking-form-element', 'current-step-' + code, status ];
        form.classList.contains = form.classList.includes;
        mutation();
        for ( const cb of frames.values() ) { frames.delete( cb ); cb(); }
    }
    vm.runInNewContext( script, { document, window, MutationObserver } );
    step( 'booking__datepicker', 'step-content-loaded' );
    step( 'customer', 'step-content-loading' );
    assert.equal( window.scrollY, 210 );
    assert.equal( document.activeElement, null );
    step( 'customer', 'step-content-loaded' );
    assert.equal( title.tabindex, '-1' );
    assert.equal( document.activeElement, title );
    assert.equal( title.getBoundingClientRect().top, 93 );
    header.bottom = 102;
    resize();
    assert.equal( title.getBoundingClientRect().top, 118 );
    window.scrollY = 1084;
    header.bottom = 83;
    step( 'booking__datepicker', 'step-content-loaded' );
    assert.equal( title.getBoundingClientRect().top, 99 );
    document.activeElement = null;
    window.scrollY = 501;
    step( 'booking__datepicker', 'step-content-loaded' );
    panel.hidden = true;
    step( 'customer', 'step-content-loaded' );
    assert.equal( window.scrollY, 501 );
    assert.equal( document.activeElement, null );
}
calendar();
console.log( 'OK: uitgesteld laden, stap en terug, kopfocus bij andere balkhoogte en verborgen paneel' );
