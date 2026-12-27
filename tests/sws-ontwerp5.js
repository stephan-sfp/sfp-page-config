/** node tests/sws-ontwerp5.js */
'use strict';
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );
const assert = require( 'node:assert/strict' );
const script = fs.readFileSync( path.join( __dirname, '../assets/blokken/sws-ontwerp5.js' ), 'utf8' );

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
