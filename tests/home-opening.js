/** node tests/home-opening.js – menuomslag, toetsenbord en ruimte voor de knoppen. */
'use strict';
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const script = fs.readFileSync( path.join( __dirname, '../assets/home-opening.js' ), 'utf8' );

function fixture( enabled = true ) {
    const listeners = new Map();
    const frames = [];
    let measure;
    const element = ( classes = [] ) => {
        const list = new Set( classes );
        const events = new Map();
        const children = new Map();
        const attributes = new Map();
        const node = {
            children,
            classList: {
                contains: name => list.has( name ),
                toggle: ( name, active ) => active ? list.add( name ) : list.delete( name ),
            },
            addEventListener( name, fn ) {
                if ( ! events.has( name ) ) events.set( name, new Set() );
                events.get( name ).add( fn );
            },
            click() {
                events.get( 'click' )?.forEach( fn => fn.call( node, { target: node } ) );
            },
            focus() { document.activeElement = node; },
            setAttribute( name, value ) { attributes.set( name, value ); },
            getAttribute( name ) { return attributes.get( name ); },
            querySelector: name => children.get( name ),
            closest: name => children.get( name ),
            getBoundingClientRect: () => ( { width: node.width, right: node.right } ),
            getClientRects: () => [ 1 ],
            width: 0,
            scrollWidth: 0,
            right: 0,
        };
        return node;
    };
    const body = element( enabled ? [ 'sfp-home-v2' ] : [] );
    const banner = element();
    const props = new Map();
    body.style = { setProperty: ( k, v ) => props.set( k, v ), getPropertyValue: k => props.get( k ) };
    banner.offsetHeight = 42;
    body.children.set( '#sfp-banner', banner );
    const menu = element(), button = element(), mobile = element(), desktop = element(), first = element();
    const hero = element(), actions = element(), primary = element(), header = element();
    const row = element(), logo = element(), links = element(), wrap = element();
    const narrow = { matches: false }, short = { matches: false };
    const document = {
        body,
        readyState: 'complete',
        activeElement: body,
        querySelector: () => desktop,
        querySelectorAll: () => [ mobile ],
        getElementById: () => header,
        addEventListener: ( name, fn ) => listeners.set( name, fn ),
    };
    body.children.set( '.entry-content .sfp-opening', hero );
    hero.children.set( '.wp-block-buttons', actions );
    actions.children.set( '.wp-block-button__link', primary );
    header.children.set( ':scope > #ast-mobile-header .main-header-menu-toggle', button );
    header.children.set( ':scope > #ast-desktop-header .main-header-menu .menu-link', first );
    mobile.children.set( '.main-header-menu-toggle', button );
    mobile.children.set( '.ast-mobile-header-content', menu );
    button.children.set( '#ast-mobile-header', mobile );
    first.children.set( '#ast-desktop-header', desktop );
    desktop.children.set( '.ast-builder-grid-row', row );
    row.children.set( '.site-primary-header-wrap', wrap );
    row.children.set( '.site-header-primary-section-left', logo );
    row.children.set( '.site-header-primary-section-right', links );
    const window = {
        matchMedia: query => query.includes( '390px' ) ? short : narrow,
        addEventListener: ( name, fn ) => listeners.set( name, fn ),
        astraNavMenuToggle() {
            this.classList.toggle( 'toggled', ! this.classList.contains( 'toggled' ) );
        },
        ResizeObserver: true,
    };
    const requestAnimationFrame = fn => frames.push( fn );
    class ResizeObserver {
        constructor( fn ) { measure = () => { fn(); fn(); assert.equal( frames.length, 1 ); frames.shift()(); }; }
        observe() {}
    }
    class MutationObserver { observe() {} }
    const getComputedStyle = node => ( { fontSize: node.size + 'px', visibility: 'visible', paddingRight: '35px' } );
    wrap.right = 1035;
    row.right = 1000;
    logo.right = 250;
    links.width = 730;
    primary.size = 13;
    actions.width = 320;
    vm.runInNewContext( script, { window, document, getComputedStyle, ResizeObserver, MutationObserver, requestAnimationFrame } );
    return { document, actions, primary, button, first, links, short, narrow, listeners, measure, banner, props, row, logo, wrap,
        compact: () => body.classList.contains( 'sfp-op-krap' ),
        stacked: () => actions.classList.contains( 'sfp-acties-stapelen' ) };
}

assert.equal( fixture( false ).listeners.size, 0 );
const zoom = fixture();
zoom.wrap.right = 1440;
zoom.row.right = 1607;
zoom.logo.right = 302;
zoom.links.width = 1285;
zoom.measure();
assert.equal( zoom.compact(), true );
zoom.links.width = 706;
zoom.measure();
assert.equal( zoom.compact(), false );
const page = fixture();
assert.equal( page.compact(), false );
assert.equal( page.props.get( '--sfp-banner-h' ), '42px' );
page.banner.offsetHeight = 65;
page.measure();
assert.equal( page.props.get( '--sfp-banner-h' ), '65px' );
page.banner.hidden = true;
page.measure();
assert.equal( page.props.get( '--sfp-banner-h' ), '0px' );
page.first.focus();
page.links.width += .5;
page.measure();
assert.equal( page.compact(), true );
assert.equal( page.document.activeElement, page.button );
page.listeners.get( 'load' )();
page.button.click();
assert.equal( page.button.classList.contains( 'toggled' ), true );
page.listeners.get( 'keydown' )( { key: 'Escape' } );
assert.equal( page.button.classList.contains( 'toggled' ), false );
assert.equal( page.document.activeElement, page.button );
page.links.width -= .5;
page.measure();
assert.equal( page.compact(), false );
assert.equal( page.document.activeElement, page.first );
page.links.scrollWidth = 731;
page.measure();
assert.equal( page.compact(), true );
page.narrow.matches = true;
page.links.scrollWidth = 500;
page.short.matches = true;
page.measure();
assert.equal( page.compact(), true );
assert.equal( page.stacked(), false );
page.primary.size = 26;
page.measure();
assert.equal( page.stacked(), true );
page.primary.size = 13;
page.actions.width = 253;
page.measure();
assert.equal( page.stacked(), true );
page.actions.width = 254;
page.measure();
assert.equal( page.stacked(), false );
console.log( 'OK: beschikbare breedte, tekstvergroting, laatste link, focus, Escape en actievolgorde.' );

const openingCss = fs.readFileSync( path.join( __dirname, '../assets/home-opening.css' ), 'utf8' );
assert.match( openingCss, /body\.sfp-home-v2 \.sfp-opening__beeld > \.sfp-fotokader\s*\{\s*display:contents;/ );
const desktop = openingCss.split( '@media (min-width:980px) {' ).find( part => part.includes( '.sfp-golf-breed' ) );
assert.match( desktop, /body\.sfp-home-v2 \.sfp-opening__golf > \.sfp-golf-breed\s*\{\s*display:block;/ );
assert.match( desktop, /body\.sfp-home-v2 \.sfp-opening__golf > \.sfp-golf-smal\s*\{\s*display:none;/ );
assert.match( desktop, /body\.sfp-home-v2 \.entry-content \.sfp-opening > \.sfp-opening__beeld\s*\{\s*clip-path:none;\s*overflow:visible;/ );
assert.match( desktop, /body\.sfp-home-v2 \.sfp-opening__beeld > \.sfp-fotokader\s*\{[^}]*clip-path:var\(--sfp-boog\)/ );
const screensCss = fs.readFileSync( path.join( __dirname, '../assets/home-schermen.css' ), 'utf8' );
assert.match( screensCss, /@media \(min-width:980px\) and \(max-height:699px\)\s*\{[^}]*padding-block-end:calc\(var\(--sfp-op-boog\) \* \.28 \+ \.375rem\)/ );
const lowDesktop = screensCss.split( '@media (min-width:980px) and (height <= 540px) {' )[ 1 ];
assert.match( lowDesktop, /padding-block-end:calc\(var\(--sfp-op-boog\) \* \.34 \+ \.375rem\)/ );
assert.match( lowDesktop, /body\.sfp-home-v2 \.entry-content \.sfp-opening__beeld > \.sfp-opening__golf\s*\{\s*width:calc\(100% \/ \.41\)/ );
const contactCss = fs.readFileSync( path.join( __dirname, '../assets/home-contact.css' ), 'utf8' );
assert.match( contactCss, /\.sfp-home-dps #kennismaken\s*\{\s*--sfp-citaatrand:30px;/ );
assert.match( contactCss, /clamp\(20px,2vw,var\(--sfp-citaatrand,32px\)\)/ );

const navCss = fs.readFileSync( path.join( __dirname, '../assets/home-navigatie.css' ), 'utf8' );
const breed = navCss.split( '@media (width > 1920px) and (height > 540px) {' )[ 1 ].split( '\n}' )[ 0 ];
assert.match( breed, /body\.sfp-home-v2:has\(\.sfp-opening\)\s*\{\s*--sfp-op-buitenrand:max\(0px,50% - 960px\)/ );
assert.match( breed, /\.sfp-opening > \.sfp-opening__beeld\s*\{\s*right:var\(--sfp-op-buitenrand\)/ );
assert.match( breed, /#masthead > #ast-desktop-header \.site-primary-header-wrap\s*\{\s*padding-right:calc\(var\(--sfp-op-buitenrand\) \+ 35px\)/ );
assert.match( openingCss, /\.sfp-home-dga [^{}]+img\s*\{\s*min-height:calc\(\(min\(50vw,960px\) - 36px\) \* \.9\)/ );
assert.match( openingCss, /\.sfp-home-cvd [^{}]+img\s*\{\s*min-height:calc\(\(min\(50vw,960px\) - 36px\) \* \.946\);[^}]+min\(1\.65vw,31\.68px\)/ );
assert.match( breed, /#ast-fixed-header > #ast-desktop-header \.site-primary-header-wrap\s*\{\s*width:min\(100%,1920px\);\s*margin-inline:auto/ );
assert.match( breed, /\.sfp-home-fl:has\(\.sfp-opening\) #masthead > #ast-desktop-header \.site-primary-header-wrap\s*\{\s*--sfp-op-buitenrand:max\(0px,50% - 920px\)/ );

// De tekst verschuift binnen het kader. Foto en vaste navigatie houden hun eigen maten.
const kader = navCss.split( '@media (min-width: 1440px) and (height > 540px) {' )[ 1 ].split( '\n}' )[ 0 ];
assert.ok( kader.includes( '--sfp-op-kader: min(100%, 1920px)' ) );
assert.ok( kader.includes( '--sfp-op-rand: calc((100% - var(--sfp-op-kader)) / 2 + var(--sfp-op-kader) * 154 / 1440)' ) );
assert.ok( kader.includes( '--sfp-op-breedte: 566px' ) );
const labels = 'body.sfp-home-v2:is(.sfp-home-dps,.sfp-home-dga,.sfp-home-cvd,.sfp-home-dst,.sfp-home-slb,.sfp-home-sws,.sfp-home-fl)';
assert.ok( kader.includes( labels + ' .entry-content .sfp-opening' ) );
assert.ok( navCss.includes( labels + ':has(.sfp-opening) #masthead > #ast-desktop-header .site-primary-header-wrap {\n        padding-left:calc(35px + var(--sfp-op-buitenrand, 0px))' ) );
const golf = fs.readFileSync( path.join( __dirname, '../includes/home-opening.php' ), 'utf8' );
for ( const begin of [ 'M0 239 C170 235 470', 'M0 224 C170 222 490', 'M0 224 C170 224 520' ] ) {
    assert.equal( golf.split( begin ).length, 2 );
}

// De verwijzing in het verhaal is geen actieknop die op één regel moet passen.
{
    const blocks = fs.readFileSync( path.join( __dirname, '../includes/blokken.php' ), 'utf8' );
    const ignored = blocks.match( /var K="[^"]+",U="([^"]+)"/ )[ 1 ];
    const link = '.sfp-home-v2:is(.sfp-home-cvd,.sfp-home-dst) .sfp-verhaal__meer .is-style-sfp-tekst';
    assert.ok( ignored.endsWith( ',' + link ) );
    const story = fs.readFileSync( path.join( __dirname, '../assets/home-beeld.css' ), 'utf8' );
    const rule = story.split( 'body' + link + ' {' )[ 1 ].split( '\n}' )[ 0 ];
    assert.match( rule, /justify-content:flex-start!important/ );
    assert.match( rule, /\.wp-block-button__link\s*\{[^}]*text-align:start;[^}]*font-size:1rem/ );
}
// Alleen in de tweekolomsweergave krijgt de uitleg van de drie C’s dezelfde bovenruimte.
{
    const css = fs.readFileSync( path.join( __dirname, '../assets/home-midden.css' ), 'utf8' );
    const grid = css.split( '@media (width >= 760px) {' ).find( s => s.includes( '#post-377 .sfp-sectie .sfp-principes {grid-template-columns:39%' ) ).split( '\n}' )[ 0 ];
    assert.match( grid, /#post-377 \.sfp-principes h3 \{padding:24px / );
    assert.match( grid, /#post-377 \.sfp-principes h3 \+ p \{margin:0\}/ );
    assert.match( grid, /\.sfp-principes\) h3 \+ p \{padding:24px 0;border-top:/ );
}
