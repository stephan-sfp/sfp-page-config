/** node tests/home-randen.js */
'use strict';
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const script = fs.readFileSync( path.join( __dirname, '../assets/home-randen.js' ), 'utf8' );

function element() {
    const classes = new Set();
    return {
        children: [], dataset: {},
        classList: {
            contains: name => classes.has( name ),
            add: name => classes.add( name ),
            toggle: ( name, active ) => active ? classes.add( name ) : classes.delete( name ),
        },
        append( ...children ) { this.children.push( ...children ); },
        replaceChildren( fragment ) { this.children = fragment.children; },
        setAttribute( key, value ) { this[key] = value; },
        getAttribute( key ) { return this[key]; },
        addEventListener( name, callback ) { this[name] = callback; },
    };
}

function item( href, label = '', classes = '' ) {
    const a = href === null ? null : {
        pathname: href, textContent: label,
        hasAttribute: key => key === 'href' && !! href,
        getAttribute: key => key === 'href' && href,
    };
    return {
        matches: selector => classes && selector.includes( '.' + classes ),
        querySelector: selector => selector === 'ul' ? null : a,
    };
}

function run( links, count, paths, active = true ) {
    const label = element(), list = element(), menu = element();
    const strip = { querySelector: () => label };
    list.before = node => { list.frame = node; };
    list.closest = () => strip;
    list.scrollLeft = 0;
    list.clientWidth = 300;
    list.scrollWidth = count * 150;
    list.children = Array.from( { length: count }, ( _, i ) => ( { getBoundingClientRect: () => ( { left: i * 150 } ) } ) );
    menu.id = 'astra-footer-menu';
    menu.children = links;
    const nav = { querySelector: () => menu, nextElementSibling: {} };
    const socials = nav.nextElementSibling;
    const root = { querySelector: q => q.endsWith( '2' ) ? nav : socials };
    const document = {
        body: { classList: { contains: () => active } },
        createElement: element, createDocumentFragment: element,
        querySelectorAll: () => [ list ],
        getElementById: () => root,
    };
    const text = { knowledge: 'Kennis', organisation: 'Organisatie', previous: 'Vorige', next: 'Volgende', paths };
    const window = { sfpHomeRanden: text, addEventListener( name, callback ) { this[name] = callback; } };
    vm.runInNewContext( script, { document, window, matchMedia: () => ( { matches: true, addEventListener() {} } ) } );
    return { list, menu, window };
}

const nl = [ item( '/blog/' ), item( '/tools/' ), item( '/over/' ), item( '/contact/' ) ];
const slb = [ item( '', 'Stephan', 'slb-footer-label' ), item( '/about/' ), item( '/media/' ), item( '/contact/' ) ];
const sws = [
    item( '', 'Explore', 'sws-footer-label' ), item( '/blog/' ), item( '/about/' ), item( '/contact/' ),
    item( null, '', 'sws-footer-breuk' ), item( '', 'For organizations', 'sws-footer-label' ), item( '/training/' ),
];
for ( const [ links, paths, expected ] of [
    [ nl, [ 'over', 'contact' ], [ [ 'Kennis', 2 ], [ 'Organisatie', 2 ] ] ],
    [ slb, [], [ [ 'Stephan', 3 ] ] ],
    [ sws, [ 'about', 'contact' ], [ [ 'Explore', 1 ], [ 'Organisatie', 2 ], [ 'For organizations', 1 ] ] ],
    [ [ item( '/tool/' ), item( '/contato/' ) ], [ 'contato' ], [ [ 'Kennis', 1 ], [ 'Organisatie', 1 ] ] ],
    [ [ item( '/anders/', '', 'sfp-voet-organisatie' ) ], [], [ [ 'Organisatie', 1 ] ] ],
] ) {
    const { menu, list } = run( links, 3, paths );
    assert.equal( list.frame, undefined );
    assert.deepEqual( menu.children.map( ( { children: [ label, group ] } ) => {
        assert.equal( group['aria-labelledby'], label.id );
        return [ label.textContent, group.children.length ];
    } ), expected );
    const kept = menu.children.flatMap( group => group.children[1].children );
    assert.deepEqual( kept, links.filter( link => link.querySelector( 'a' )?.hasAttribute( 'href' ) ) );
}

const outside = run( nl, 12, [], false );
assert.equal( outside.list.frame, undefined );
assert.equal( outside.menu.children, nl );
const unexpected = [ item( '/blog/' ), item( null ) ];
assert.equal( run( unexpected, 3, [] ).menu.children, unexpected );

const { list, window } = run( nl, 66, [ 'contact', 'over' ] );
const [ previous, , next ] = list.frame.children;
assert.equal( previous['aria-disabled'], 'true' );
assert.equal( previous['aria-label'], 'Vorige' );
assert.equal( next['aria-controls'], list.id );
assert.equal( list.tabIndex, 0 );
const key = ( name, expected ) => {
    let prevented = false;
    list.keydown( { key: name, preventDefault() { prevented = true; } } );
    list.scroll();
    assert.equal( prevented, name !== 'Tab' );
    assert.equal( list.scrollLeft, expected );
};
next.click();
key( 'Tab', 150 );
key( 'ArrowRight', 300 );
key( 'ArrowLeft', 150 );
key( 'End', 9600 );
assert.equal( next['aria-disabled'], 'true' );
previous.click();
key( 'Tab', 9450 );
key( 'Home', 0 );
list.clientWidth = list.scrollWidth;
window.resize();
assert.ok( previous.hidden && next.hidden );
assert.equal( list.tabIndex, -1 );
list.clientWidth = 300;
window.resize();
assert.ok( ! previous.hidden && ! next.hidden );
console.log( 'Logostrook en voeternavigatie geslaagd.' );
