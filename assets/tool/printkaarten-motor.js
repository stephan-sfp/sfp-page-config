/**
 * SFP Page Config - Tools: printkaarten, de kaartmotor
 *
 * Zet kaarten met een titel, steekwoorden en een regieregel op A7 liggend
 * (105 x 74 mm), vier per A4 liggend, met snijtekens buiten de kaarten en
 * een controlelijn van 50 mm. Meet de tekst in hetzelfde font als de pdf,
 * breekt alleen tussen woorden af en verkleint of kort nooit in: wat niet
 * past, is een fout bij dat veld van die kaart.
 *
 * Zuiver: geen DOM, geen opslag, geen netwerk. Krijgt jsPDF, de drie fonts
 * (base64), de kleuren en de teksten en geeft een opmaak, een voorbeeld
 * (SVG) of een pdf terug. Daardoor ook in node te testen
 * (tests/printkaarten.js).
 *
 * @since 3.87.0
 */
( function ( root ) {
	'use strict';

	var MM_PER_PT = 25.4 / 72;
	var MAX_KAARTEN = 40;
	var MAX_TEKENS = 3000;

	/* Alle maten in millimeters, lettergroottes in punten. */
	var GEO = Object.freeze( {
		breedte: 105, hoogte: 74, tussen: 6,
		velBreedte: 297, velHoogte: 210,
		startX: 40.5, startY: 28,
		perVel: 4, kolommen: 2,
		lijnStart: 91, lijnLengte: 50, lijnY: 200
	} );

	var VELDEN = Object.freeze( [
		Object.freeze( { sleutel: 'titel', rol: 'kop', maat: 16, breedte: 79, max: 2, x: 8, y: 13, stap: 6.5, hoofd: true } ),
		Object.freeze( { sleutel: 'steekwoorden', rol: 'tekst', maat: 18, breedte: 89, max: 4, x: 8, y: 30, stap: 8, verplicht: true } ),
		Object.freeze( { sleutel: 'regie', rol: 'vet', maat: 11, breedte: 89, max: 2, x: 8, y: 64, stap: 4.5 } )
	] );

	var ROLLEN = [ 'kop', 'tekst', 'vet' ];

	function schoon( w ) {
		var s = String( null === w || undefined === w ? '' : w );
		if ( s.normalize ) { s = s.normalize( 'NFC' ); }
		return s.replace( /\r\n?/g, '\n' ).replace( /\t/g, ' ' );
	}

	function esc( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	function tweeCijfers( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}

	function vellen( aantal ) {
		return Math.ceil( aantal / GEO.perVel );
	}

	/* Linkerbovenhoek van een plek (0 tot en met 3) op het vel. */
	function plek( nr ) {
		return {
			x: GEO.startX + ( nr % GEO.kolommen ) * ( GEO.breedte + GEO.tussen ),
			y: GEO.startY + Math.floor( nr / GEO.kolommen ) * ( GEO.hoogte + GEO.tussen )
		};
	}

	/**
	 * @param {Function} jsPDF De constructor van jsPDF.
	 * @param {Object}   o     fonts { kop, tekst, vet } (base64 TTF), kleuren { primair, body, wit } ([r,g,b]),
	 *                         t( sleutel, ... ) voor de teksten, taal, kop (regel boven het vel), titel, maker,
	 *                         svgFonts { kop, tekst, vet } en svgKleuren { primair, body, wit } (CSS-waarden).
	 */
	function maakMotor( jsPDF, o ) {
		o = o || {};
		var t = o.t || function ( s ) { return s; };
		var taal = o.taal || undefined;
		var kleuren = o.kleuren || {};
		var primair = kleuren.primair || [ 0, 0, 0 ];
		var body = kleuren.body || [ 0, 0, 0 ];
		var svgKleuren = o.svgKleuren || {};
		var svgFonts = o.svgFonts || {};
		function rgb( k ) { return 'rgb(' + k[ 0 ] + ',' + k[ 1 ] + ',' + k[ 2 ] + ')'; }
		var sk = {
			primair: svgKleuren.primair || rgb( primair ),
			body: svgKleuren.body || rgb( body ),
			wit: svgKleuren.wit || rgb( kleuren.wit || [ 255, 255, 255 ] )
		};
		function inkt( rol ) { return 'kop' === rol ? primair : body; }
		function svgInkt( rol ) { return 'kop' === rol ? sk.primair : sk.body; }
		function hoofd( s ) { try { return String( s ).toLocaleUpperCase( taal ); } catch ( e ) { return String( s ).toUpperCase(); } }

		/* De naam van elk font in de pdf: de eigen naam uit het fontbestand, zodat de eigenschappen van de pdf
		   tonen welk lettertype er staat. Zonder leesbare naam: de rol. Er staat geen fontnaam in de code. */
		var fontNaam = {};
		function nieuwDoc() {
			var doc = new jsPDF( { orientation: 'landscape', unit: 'mm', format: [ GEO.velBreedte, GEO.velHoogte ], compress: true, precision: 6, putOnlyUsedFonts: true } );
			ROLLEN.forEach( function ( rol ) {
				doc.addFileToVFS( 'sfp-pk-' + rol + '.ttf', o.fonts[ rol ] );
				if ( ! fontNaam[ rol ] ) {
					var naam = '';
					try {
						doc.addFont( 'sfp-pk-' + rol + '.ttf', 'sfp-pk-' + rol, 'normal' );
						doc.setFont( 'sfp-pk-' + rol );
						naam = String( doc.getFont().metadata.name.postscriptName || '' ).replace( /[^A-Za-z0-9-]+/g, '' );
					} catch ( e ) { naam = ''; }
					fontNaam[ rol ] = naam || 'sfp-pk-' + rol;
				}
				doc.addFont( 'sfp-pk-' + rol + '.ttf', fontNaam[ rol ], 'normal' );
			} );
			return doc;
		}
		function font( rol ) { return fontNaam[ rol ]; }
		function kleurTekst( doc, k ) { doc.setTextColor( k[ 0 ], k[ 1 ], k[ 2 ] ); }
		function kleurLijn( doc, k ) { doc.setDrawColor( k[ 0 ], k[ 1 ], k[ 2 ] ); }

		var meet = nieuwDoc();

		/* Tekens zonder letterbeeld in dit font. */
		function ontbrekend( tekst, rol ) {
			meet.setFont( font( rol ) );
			var meta = meet.getFont().metadata;
			var uit = [];
			Array.from( tekst ).forEach( function ( c ) {
				if ( '\n' === c || uit.indexOf( c ) >= 0 ) { return; }
				var glyph = 0;
				try { glyph = meta.characterToGlyph( c.codePointAt( 0 ) ); } catch ( e ) { glyph = 0; }
				if ( ! glyph ) { uit.push( c ); }
			} );
			return uit;
		}

		/* Regels zoals ze gezet worden: een eigen regeleinde blijft, een woord wordt nooit gebroken. */
		function regelsVoor( tekst, rol, maat, breedte ) {
			meet.setFont( font( rol ) );
			meet.setFontSize( maat );
			var regels = [];
			var teBreed = false;
			if ( tekst ) {
				tekst.split( '\n' ).forEach( function ( alinea ) {
					if ( ! alinea.trim() ) { regels.push( '' ); return; }
					var regel = '';
					alinea.trim().split( /\s+/ ).forEach( function ( woord ) {
						if ( meet.getTextWidth( woord ) > breedte + 0.01 ) { teBreed = true; }
						var proef = regel ? regel + ' ' + woord : woord;
						if ( regel && meet.getTextWidth( proef ) > breedte + 0.01 ) { regels.push( regel ); regel = woord; }
						else { regel = proef; }
					} );
					regels.push( regel );
				} );
			}
			return { regels: regels, teBreed: teBreed };
		}

		/**
		 * De opmaak van één kaart: de gezette regels en de fouten per veld.
		 * Een fout heeft { veld, code, tekst }.
		 */
		function opmaak( kaart ) {
			kaart = kaart || {};
			var fouten = [];
			var regels = [];
			var telling = {};
			VELDEN.forEach( function ( veld ) {
				var tekst = schoon( kaart[ veld.sleutel ] ).trim();
				if ( veld.hoofd ) { tekst = hoofd( tekst ); }
				if ( veld.verplicht && ! tekst ) { fouten.push( { veld: veld.sleutel, code: 'leeg', tekst: t( 'tool_pk_f_leeg' ) } ); }
				if ( tekst.length > MAX_TEKENS ) {
					fouten.push( { veld: veld.sleutel, code: 'lang', tekst: t( 'tool_pk_f_lang' ) } );
					tekst = tekst.slice( 0, MAX_TEKENS );
				}
				var mist = ontbrekend( tekst, veld.rol );
				var r = regelsVoor( tekst, veld.rol, veld.maat, veld.breedte );
				telling[ veld.sleutel ] = { gebruikt: r.regels.length, max: veld.max };
				if ( mist.length ) { fouten.push( { veld: veld.sleutel, code: 'teken', tekst: t( 'tool_pk_f_teken', mist.slice( 0, 5 ).join( ' ' ) ) } ); }
				if ( r.teBreed ) { fouten.push( { veld: veld.sleutel, code: 'woord', tekst: t( 'tool_pk_f_woord' ) } ); }
				if ( r.regels.length > veld.max ) { fouten.push( { veld: veld.sleutel, code: 'regels', tekst: t( 'tool_pk_f_regels', r.regels.length, veld.max ) } ); }
				r.regels.forEach( function ( regel, i ) {
					regels.push( { rol: veld.rol, maat: veld.maat, x: veld.x, y: veld.y + i * veld.stap, tekst: regel } );
				} );
			} );
			return { geldig: 0 === fouten.length, fouten: fouten, regels: regels, telling: telling, heeftRegie: !! schoon( kaart.regie ).trim() };
		}

		function nummer( index, totaal ) {
			return tweeCijfers( index + 1 ) + ' / ' + tweeCijfers( totaal );
		}

		/* Het voorbeeld op het scherm, met dezelfde regels als de pdf. Alle tekst gaat door esc(). */
		function svg( kaart, index, totaal ) {
			var l = opmaak( kaart );
			var open = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + GEO.breedte + ' ' + GEO.hoogte + '" role="img" aria-label="' + esc( t( l.geldig ? 'tool_pk_voorbeeld_label' : 'tool_pk_voorbeeld_fout', index + 1 ) ) + '">';
			var vlak = '<rect width="' + GEO.breedte + '" height="' + GEO.hoogte + '" style="fill:' + esc( sk.wit ) + '"/>';
			function tekst( x, y, rol, mm, kleur, inhoud, extra ) {
				return '<text x="' + x + '" y="' + y + '"' + ( extra || '' ) + ' style="font-family:' + esc( svgFonts[ rol ] || 'inherit' ) + ';font-size:' + mm + 'px;font-kerning:none;fill:' + esc( kleur ) + '">' + esc( inhoud ) + '</text>';
			}
			if ( ! l.geldig ) {
				return open + vlak + tekst( 8, 31, 'tekst', 5, sk.body, t( 'tool_pk_pas_aan' ) ) + tekst( 8, 40, 'tekst', 3.7, sk.body, t( 'tool_pk_pas_aan_waar' ) ) + '</svg>';
			}
			var uit = open + vlak + tekst( 97, 8, 'tekst', 7.5 * MM_PER_PT, sk.primair, nummer( index, totaal ), ' text-anchor="end"' );
			l.regels.forEach( function ( r ) {
				if ( r.tekst ) { uit += tekst( r.x, r.y, r.rol, r.maat * MM_PER_PT, svgInkt( r.rol ), r.tekst ); }
			} );
			if ( l.heeftRegie ) { uit += '<path d="M8 59.5H97" style="stroke:' + esc( sk.primair ) + ';stroke-width:.18;fill:none"/>'; }
			return uit + '</svg>';
		}

		/* Snijtekens buiten de kaart; de tussenruimte van 6 mm laat ruimte tussen de tekens van twee kaarten. */
		function snijtekens( doc, x, y ) {
			kleurLijn( doc, primair );
			doc.setLineWidth( 0.15 );
			[ [ x, y, -1, -1 ], [ x + GEO.breedte, y, 1, -1 ], [ x, y + GEO.hoogte, -1, 1 ], [ x + GEO.breedte, y + GEO.hoogte, 1, 1 ] ].forEach( function ( h ) {
				doc.line( h[ 0 ] + h[ 2 ] * 0.5, h[ 1 ], h[ 0 ] + h[ 2 ] * 2.3, h[ 1 ] );
				doc.line( h[ 0 ], h[ 1 ] + h[ 3 ] * 0.5, h[ 0 ], h[ 1 ] + h[ 3 ] * 2.3 );
			} );
		}

		/**
		 * De pdf. Gooit een fout met code 'aantal' of 'ongeldig'; de melding
		 * bevat nooit tekst van de bezoeker.
		 */
		function maakPdf( kaarten ) {
			var max = Math.min( MAX_KAARTEN, o.max || MAX_KAARTEN );
			if ( ! Array.isArray( kaarten ) || ! kaarten.length || kaarten.length > max ) {
				var e1 = new Error( 'aantal' ); e1.code = 'aantal'; throw e1;
			}
			var opmaken = kaarten.map( opmaak );
			if ( opmaken.some( function ( l ) { return ! l.geldig; } ) ) {
				var e2 = new Error( 'ongeldig' ); e2.code = 'ongeldig'; throw e2;
			}
			var doc = nieuwDoc();
			doc.setProperties( { title: o.titel || o.kop || '', subject: t( 'tool_pk_pdf_onderwerp' ), author: o.maker || '', creator: o.maker || '' } );
			var n = vellen( kaarten.length );
			var rechts = GEO.startX + 2 * GEO.breedte + GEO.tussen;
			for ( var p = 0; p < n; p++ ) {
				if ( p ) { doc.addPage( [ GEO.velBreedte, GEO.velHoogte ], 'landscape' ); }
				doc.setFont( font( 'kop' ) ); doc.setFontSize( 12 ); kleurTekst( doc, primair );
				if ( o.kop ) { doc.text( hoofd( o.kop ), GEO.startX, 14 ); }
				doc.setFont( font( 'tekst' ) ); doc.setFontSize( 9 ); kleurTekst( doc, body );
				doc.text( t( 'tool_pk_pdf_regel', p + 1, n ), rechts, 14, { align: 'right' } );
				for ( var nr = 0; nr < GEO.perVel; nr++ ) {
					var index = p * GEO.perVel + nr;
					if ( index >= kaarten.length ) { break; }
					var pos = plek( nr );
					snijtekens( doc, pos.x, pos.y );
					doc.setFont( font( 'tekst' ) ); doc.setFontSize( 7.5 ); kleurTekst( doc, primair );
					doc.text( nummer( index, kaarten.length ), pos.x + 97, pos.y + 8, { align: 'right' } );
					opmaken[ index ].regels.forEach( function ( r ) {
						if ( ! r.tekst ) { return; }
						doc.setFont( font( r.rol ) ); doc.setFontSize( r.maat ); kleurTekst( doc, inkt( r.rol ) );
						doc.text( r.tekst, pos.x + r.x, pos.y + r.y );
					} );
					if ( opmaken[ index ].heeftRegie ) {
						kleurLijn( doc, primair ); doc.setLineWidth( 0.18 );
						doc.line( pos.x + 8, pos.y + 59.5, pos.x + 97, pos.y + 59.5 );
					}
				}
				/* Afdrukinstructies en de controlelijn staan op het vel, buiten de kaartjes. */
				doc.setFont( font( 'tekst' ) ); doc.setFontSize( 9 ); kleurTekst( doc, body );
				doc.text( t( 'tool_pk_pdf_instructie' ), GEO.startX, 194 );
				doc.setFontSize( 8 );
				doc.text( t( 'tool_pk_pdf_lijn' ), GEO.startX, 201 );
				kleurLijn( doc, primair ); doc.setLineWidth( 0.2 );
				doc.line( GEO.lijnStart, GEO.lijnY, GEO.lijnStart + GEO.lijnLengte, GEO.lijnY );
				doc.line( GEO.lijnStart, GEO.lijnY - 1.3, GEO.lijnStart, GEO.lijnY + 1.3 );
				doc.line( GEO.lijnStart + GEO.lijnLengte, GEO.lijnY - 1.3, GEO.lijnStart + GEO.lijnLengte, GEO.lijnY + 1.3 );
				if ( o.maker ) { doc.text( o.maker, rechts, 201, { align: 'right' } ); }
			}
			return doc;
		}

		return { opmaak: opmaak, svg: svg, maakPdf: maakPdf, vellen: vellen, geometrie: GEO, velden: VELDEN, fontNamen: fontNaam };
	}

	var api = { maakMotor: maakMotor, schoon: schoon, esc: esc, vellen: vellen, plek: plek, geometrie: GEO, velden: VELDEN, max: MAX_KAARTEN };
	root.sfpPrintkaartenMotor = api;
	if ( 'undefined' !== typeof module && module.exports ) { module.exports = api; }
} )( 'undefined' !== typeof globalThis ? globalThis : this );
