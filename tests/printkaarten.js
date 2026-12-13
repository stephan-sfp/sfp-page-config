/**
 * Kaartmotor van de printkaarten (3.87.0), met de jsPDF en de fonts uit assets/vendor.
 * Meet het vel, de kaarten, de tussenruimte, de snijtekens en de controlelijn in de
 * tekenopdrachten van de pdf, en loopt de foutgevallen na.
 *
 *   node tests/printkaarten.js
 */
'use strict';
const fs = require( 'fs' ), path = require( 'path' ), assert = require( 'assert/strict' );
const wortel = path.join( __dirname, '..' );
const { jsPDF } = require( path.join( wortel, 'assets/vendor/jspdf.umd.min.js' ) );
const K = require( path.join( wortel, 'assets/tool/printkaarten-motor.js' ) );
const b64 = ( f ) => fs.readFileSync( path.join( wortel, 'assets/vendor', f ) ).toString( 'base64' );
const t = ( s, ...a ) => { let i = 0; return String( s ).replace( /%(\d+\$)?[sd]/g, ( m, p ) => a[ p ? parseInt( p, 10 ) - 1 : i++ ] ) + ( a.length && ! /%/.test( s ) ? ' ' + a.join( ' ' ) : '' ); };
const motor = K.maakMotor( jsPDF, { fonts: { kop: b64( 'DejaVuSans-Bold.ttf' ), tekst: b64( 'DejaVuSans.ttf' ), vet: b64( 'DejaVuSans-Bold.ttf' ) }, kleuren: { primair: [ 10, 20, 30 ], body: [ 80, 80, 80 ], wit: [ 255, 255, 255 ] }, t, taal: 'nl', kop: 'Kaartjes', maker: 'Testsite' } );
let n = 0;
const ok = ( v, naam ) => { n++; assert.ok( v, naam ); };
const mm = 25.4 / 72;
const goed = { titel: 'Géén probleem', steekwoorden: 'één gedachte\nkijk naar je publiek', regie: 'Laat de foto zien.' };

/* Het vel: maten, plekken, snijtekens, controlelijn, lege plekken. */
for ( const [ aantal, vellen ] of [ [ 1, 1 ], [ 4, 1 ], [ 5, 2 ], [ 40, 10 ] ] ) {
	const doc = motor.maakPdf( Array.from( { length: aantal }, () => ( { ...goed } ) ) );
	ok( doc.getNumberOfPages() === vellen && motor.vellen( aantal ) === vellen, aantal + ' kaarten: ' + vellen + ' vellen' );
	for ( let p = 1; p <= vellen; p++ ) {
		const maat = doc.internal.getPageInfo( p ).pageContext.mediaBox;
		ok( Math.abs( ( maat.topRightX - maat.bottomLeftX ) * mm - 297 ) < 0.001 && Math.abs( ( maat.topRightY - maat.bottomLeftY ) * mm - 210 ) < 0.001, 'vel ' + p + ' is 297 x 210 mm' );
		const inhoud = doc.internal.pages[ p ].join( '\n' );
		const lijnen = [];
		let van = null;
		for ( const regel of inhoud.split( '\n' ) ) {
			const m = regel.match( /^(-?[\d.]+) (-?[\d.]+) (m|l)$/ );
			if ( ! m ) { continue; }
			const punt = [ parseFloat( m[ 1 ] ) * mm, 210 - parseFloat( m[ 2 ] ) * mm ];
			if ( 'm' === m[ 3 ] ) { van = punt; } else { lijnen.push( van.concat( punt ) ); }
		}
		const heeft = ( ...w ) => lijnen.some( ( l ) => l.every( ( v, i ) => Math.abs( v - w[ i ] ) < 0.001 ) );
		const opVel = Math.min( 4, aantal - ( p - 1 ) * 4 );
		ok( heeft( 91, 200, 141, 200 ), 'controlelijn van 50 mm op vel ' + p );
		ok( lijnen.length === opVel * 9 + 3, 'vel ' + p + ': ' + opVel + ' kaarten, de andere plekken blanco' );
		for ( let nr = 0; nr < opVel; nr++ ) {
			const pos = K.plek( nr );
			ok( Math.abs( pos.x - ( 40.5 + 111 * ( nr % 2 ) ) ) < 1e-9 && Math.abs( pos.y - ( 28 + 80 * Math.floor( nr / 2 ) ) ) < 1e-9, 'plek ' + nr );
			for ( const [ dx, dy ] of [ [ 0, 0 ], [ 0, 74 ], [ 105, 0 ], [ 105, 74 ] ] ) {
				const x = pos.x + dx, y = pos.y + dy, sx = dx ? 1 : -1, sy = dy ? 1 : -1;
				ok( heeft( x + 0.5 * sx, y, x + 2.3 * sx, y ) && heeft( x, y + 0.5 * sy, x, y + 2.3 * sy ), 'snijtekens buiten de kaart' );
			}
		}
	}
}
ok( 6 === K.plek( 1 ).x - K.plek( 0 ).x - 105 && 6 === K.plek( 2 ).y - K.plek( 0 ).y - 74, 'tussenruimte 6 mm' );
ok( K.plek( 3 ).x + 105 <= 297 && K.plek( 3 ).y + 74 <= 210, 'vier kaarten passen op het vel' );

/* Foutgevallen: per veld gemeld, de pdf geweigerd, niets ingekort. */
const fout = ( kaart, veld, code ) => { const l = motor.opmaak( kaart ); ok( ! l.geldig && l.fouten.some( ( f ) => f.veld === veld && f.code === code ), veld + ': ' + code ); assert.throws( () => motor.maakPdf( [ goed, kaart ] ), { code: 'ongeldig' } ); n++; };
fout( { steekwoorden: ' ' }, 'steekwoorden', 'leeg' );
fout( { steekwoorden: 'a\nb\nc\nd\ne' }, 'steekwoorden', 'regels' );
fout( { steekwoorden: 'W'.repeat( 60 ) }, 'steekwoorden', 'woord' );
fout( { steekwoorden: '🦊' }, 'steekwoorden', 'teken' );
fout( { ...goed, regie: 'a\nb\nc' }, 'regie', 'regels' );
fout( { ...goed, titel: 'een titel die veel te lang is om op twee regels te passen en dus niet past op de kaart' }, 'titel', 'regels' );
assert.throws( () => motor.maakPdf( [] ), { code: 'aantal' } ); n++;
assert.throws( () => motor.maakPdf( Array( 41 ).fill( goed ) ), { code: 'aantal' } ); n++;
const lang = { steekwoorden: 'een twee drie vier vijf zes zeven acht negen tien elf twaalf dertien veertien' };
ok( motor.opmaak( lang ).regels.map( ( r ) => r.tekst ).join( ' ' ) === lang.steekwoorden, 'de tekst blijft heel, alleen verdeeld over regels' );
ok( 'GÉÉN PROBLEEM' === motor.opmaak( goed ).regels[ 0 ].tekst, 'titel in hoofdletters, met accenten' );
ok( motor.opmaak( { steekwoorden: 'ëïöü çãõ ß € ‘aanhaling’ – é' } ).geldig, 'accenten en speciale tekens' );

/* Het voorbeeld: tekst van de bezoeker alleen als entiteiten. */
const svg = motor.svg( { titel: '<b>', steekwoorden: '<script>x</script> & "y"', regie: "l'a" }, 0, 1 );
ok( svg.includes( '&lt;script&gt;x&lt;/script&gt; &amp; &quot;y&quot;' ) && ! /<script|<b>/.test( svg ) && svg.includes( 'l&#39;a' ), 'voorbeeld zet tekst om naar entiteiten' );
ok( ! motor.svg( { steekwoorden: '' }, 0, 1 ).includes( 'undefined' ), 'voorbeeld van een kaart die niet past' );
const meta = motor.maakPdf( [ goed ] ).output();
ok( ! /proef/i.test( meta ) && /Testsite/.test( meta ), 'metadata: de site als maker, geen proef' );
console.log( 'OK: ' + n + ' checks' );
