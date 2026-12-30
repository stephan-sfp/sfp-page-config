/** node tests/home-team.js */
'use strict';
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const source = fs.readFileSync( path.join( __dirname, '../assets/home-bewijs.js' ), 'utf8' );

function run( { mobile = true, reduced = false, active = true, animation = true } = {} ) {
    const phone = {
        matches: mobile,
        addEventListener( event, fn ) { this[event] = fn; },
        resize( small ) { this.matches = small; this.change(); },
    };
    const document = {
        body: { classList: { contains: cls => active && cls === 'sfp-home-v2' } },
        createElement( tag ) {
            assert.equal( tag, 'button' );
            return node();
        },
        querySelectorAll: selector => selector.includes( '.sfp-team__lid' ) ? cards : [],
    };
    function node() {
        return {
            childNodes: [],
            append( ...children ) {
                for ( const child of children ) {
                    if ( child.parentNode ) {
                        const siblings = child.parentNode.childNodes;
                        siblings.splice( siblings.indexOf( child ), 1 );
                    }
                    child.parentNode = this;
                    this.childNodes.push( child );
                }
            },
            replaceChildren( ...children ) {
                this.childNodes.forEach( child => { child.parentNode = null; } );
                this.childNodes = [];
                this.append( ...children );
            },
            setAttribute( key, value ) { this[key] = value; },
            getAttribute( key ) { return this[key]; },
            addEventListener( event, fn ) { this[event] = fn; },
            focus() { document.activeElement = this; },
        };
    }
    function card( text, link = false ) {
        const heading = node(), name = { textContent: 'Trainer' }, detail = { textContent: text, hidden: false };
        heading.append( name );
        return {
            heading, name, detail,
            get button() { return heading.childNodes[0]; },
            querySelector( selector ) {
                if ( selector === '.sfp-team__tekst > h3' ) return heading;
                if ( selector === '.sfp-team__zin' ) return detail;
                assert.equal( selector, 'a, button' );
                return link;
            },
            get offsetHeight() { return detail.hidden ? 118 : 286; },
            animate: animation ? function ( frames ) {
                this.slide = { frames, cancel() { this.cancelled = true; } };
                return this.slide;
            } : undefined,
        };
    }
    const cards = [ ...Array.from( { length: 8 }, () => card( 'Toelichting' ) ), card( ' ' ), card( 'Link', true ) ];
    const matchMedia = query => query.includes( 'prefers-reduced-motion' ) ? { matches: reduced } : phone;
    vm.runInNewContext( source, { document, matchMedia } );
    return { cards, phone, document };
}

const { cards, phone, document } = run();
const [ first, second ] = cards;
for ( const c of cards.slice( 0, 8 ) ) {
    assert.equal( c.button.type, 'button' );
    assert.equal( c.button.childNodes[0], c.name );
    assert.equal( c.button['aria-controls'], c.detail.id );
    assert.equal( c.button['aria-expanded'], 'false' );
    assert.equal( c.detail.hidden, true );
}
assert.equal( new Set( cards.slice( 0, 8 ).map( c => c.detail.id ) ).size, 8 );
first.button.click();
assert.equal( first.detail.hidden, false );
assert.equal( first.button['aria-expanded'], 'true' );
assert.equal( first.slide.frames[0].height, '118px' );
assert.equal( first.slide.frames[1].height, '286px' );
assert.equal( second.detail.hidden, true );
const opening = first.slide;
first.button.click();
assert.equal( opening.cancelled, true );
assert.equal( first.slide.frames[1].height, '118px' );
assert.equal( first.detail.hidden, true );
first.button.click();
first.button.focus();
const slide = first.slide;
phone.resize( false );
assert.equal( slide.cancelled, true );
assert.equal( document.activeElement, first.heading );
for ( const c of cards ) {
    assert.equal( c.detail.hidden, false );
    assert.equal( c.button, c.name );
}
phone.resize( true );
assert.equal( first.detail.hidden, false );
assert.equal( second.detail.hidden, true );
let prevented = false;
first.button.keydown( { key: 'Escape', preventDefault() { prevented = true; } } );
assert.equal( prevented, true );
assert.equal( first.detail.hidden, true );
assert.equal( first.button['aria-expanded'], 'false' );
for ( const c of cards.slice( 8 ) ) {
    assert.equal( c.button, c.name );
    assert.equal( c.detail.hidden, false );
}
for ( const options of [ { mobile: false }, { active: false } ] ) {
    for ( const c of run( options ).cards ) {
        assert.equal( c.button, c.name );
        assert.equal( c.detail.hidden, false );
    }
}
for ( const options of [ { reduced: true }, { animation: false } ] ) {
    const c = run( options ).cards[0];
    c.button.click();
    assert.equal( c.detail.hidden, false );
    assert.equal( c.slide, undefined );
    c.button.click();
    assert.equal( c.detail.hidden, true );
}
console.log( 'OK: teamkaarten, uitschuiven, snelle bediening, minder beweging, Escape, draaien en focus.' );
