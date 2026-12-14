/**
 * SFP Page Config - Tools: printkaarten (variant van de generator)
 *
 * Kaartjes invullen, direct het voorbeeld zien en een pdf downloaden met
 * vier kaarten per A4. Eén kaart tegelijk is te bewerken; toevoegen,
 * verplaatsen, verwijderen en ongedaan maken. Een tekst die niet past,
 * wordt per veld en per kaart gemeld en houdt de download tegen; er wordt
 * niets ingekort.
 *
 * De invoer blijft in dit tabblad: geen opslag (localStorage, sessie,
 * cookies), geen deellink, geen verzoek naar de server, niets in de
 * dataLayer of de console. De meting kent alleen de acties start en
 * download_pdf van de motor, zonder inhoud.
 *
 * Meldt zich bij de motor als 'generator:printkaarten'. Het zetwerk staat
 * in printkaarten-motor.js; jsPDF komt uit de lader van de motor.
 *
 * @since 3.87.0
 */
( function () {
	'use strict';
	var M = window.sfpToolMotor;
	var K = window.sfpPrintkaartenMotor;
	if ( ! M || ! K ) { return; }
	var el = M.el;
	var PK = window.sfpPrintkaartenConfig || {};
	var VASTE = PK.teksten || {};
	var VELDEN = [ 'titel', 'steekwoorden', 'regie' ];
	var LENGTE = { titel: 240, steekwoorden: 1500, regie: 300 };

	var ICOON = {
		plus: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 5v14M5 12h14"/></svg>',
		links: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 12H4m7-7-7 7 7 7"/></svg>',
		rechts: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>',
		pdf: '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3v12m-5-5 5 5 5-5M4 15v5h16v-5"/></svg>'
	};

	/* De fonts van de site (dezelfde bestanden als het deelbeeld) of, als die er niet zijn, de fonts van de gewone pdf. */
	var lading = null;
	function bytes( b64 ) {
		var s = atob( b64 ), n = s.length, uit = new Uint8Array( n );
		for ( var i = 0; i < n; i++ ) { uit[ i ] = s.charCodeAt( i ); }
		return uit;
	}
	function laad() {
		if ( lading ) { return lading; }
		lading = M.laadJsPdf().then( function () {
			var f = PK.fonts || {};
			var eigen = f.kop && f.tekst && f.vet
				? Promise.all( [ M.ttfBase64( f.kop ), M.ttfBase64( f.tekst ), M.ttfBase64( f.vet ) ] ).then( function ( p ) { return { kop: p[ 0 ], tekst: p[ 1 ], vet: p[ 2 ] }; } )
				: Promise.reject( new Error( 'fonts' ) );
			return eigen.catch( function () {
				return M.laadPdf().then( function ( d ) { return { kop: d.vet, tekst: d.normaal, vet: d.vet, terugval: true }; } );
			} );
		} ).then( function ( fonts ) {
			/* Hetzelfde bestand ook op het scherm, zodat het voorbeeld en de pdf hetzelfde letterbeeld hebben. */
			var namen = { kop: 'inherit', tekst: 'inherit', vet: 'inherit' };
			if ( 'function' !== typeof window.FontFace || ! document.fonts || ! document.fonts.add ) { return { fonts: fonts, namen: namen }; }
			return Promise.all( [ 'kop', 'tekst', 'vet' ].map( function ( rol ) {
				var naam = 'sfp-pk-' + rol;
				return new window.FontFace( naam, bytes( fonts[ rol ] ).buffer ).load().then( function ( face ) { document.fonts.add( face ); namen[ rol ] = naam; }, function () {} );
			} ) ).then( function () { return { fonts: fonts, namen: namen }; } );
		} );
		lading.catch( function () { lading = null; } );
		return lading;
	}

	function fabriek( tool ) {
		var b = tool.b || {};
		var cfg = b.printkaarten || {};
		var eigen = b.teksten || {};
		var max = Math.max( 1, Math.min( K.max, parseInt( cfg.max, 10 ) || K.max ) );
		var pid = ( tool.wortel.id || 'sfp-tool-' + tool.id ) + '-pk-';
		var geo = K.geometrie;

		function tx( sleutel ) {
			var bron = Object.prototype.hasOwnProperty.call( eigen, sleutel ) ? eigen[ sleutel ] : ( Object.prototype.hasOwnProperty.call( VASTE, sleutel ) ? VASTE[ sleutel ] : sleutel );
			return M.t.apply( null, [ bron ].concat( Array.prototype.slice.call( arguments, 1 ) ) );
		}
		function leeg() { return { titel: '', steekwoorden: '', regie: '' }; }
		function kaartVan( ruw ) {
			var k = leeg();
			VELDEN.forEach( function ( v ) { k[ v ] = ruw && 'string' === typeof ruw[ v ] ? ruw[ v ].slice( 0, LENGTE[ v ] ) : ''; } );
			return k;
		}

		var kaarten = ( Array.isArray( cfg.voorbeelden ) ? cfg.voorbeelden : [] ).slice( 0, max ).map( kaartVan );
		if ( ! kaarten.length ) { kaarten = [ leeg() ]; }
		var actief = 0;
		var gewijzigd = false;
		var weg = null;
		var bezig = false;
		var motor = null;
		var zijGezet = false;

		/* ---- Het scherm ---- */
		var laden = el( 'p', { class: 'sfp-pk__laden', role: 'status', text: tx( 'tool_pk_laden' ) } );
		var opnieuw = el( 'button', { type: 'button', class: 'sfp-pk__knop', hidden: true, text: tx( 'tool_pk_opnieuw' ), onclick: function () { begin(); } } );
		var werk = el( 'div', { class: 'sfp-pk__werk', hidden: true } );

		var aantal = el( 'span', { class: 'sfp-pk__aantal' } );
		var lijst = el( 'div', { class: 'sfp-pk__lijst', role: 'group', 'aria-label': tx( 'tool_pk_kies' ) } );
		var toevoegen = el( 'button', { type: 'button', class: 'sfp-pk__knop', onclick: voegToe }, [ el( 'span', { class: 'sfp-pk__icoon', html: ICOON.plus } ), tx( 'tool_pk_toevoegen' ) ] );
		var actiefKop = el( 'h3', { class: 'sfp-pk__subkop', id: pid + 'actief' } );
		var bericht = el( 'div', { class: 'sfp-pk__bericht', role: 'status', 'aria-live': 'polite' } );

		var veld = {};
		var foutVan = {};
		function maakVeld( sleutel, soort, rijen ) {
			var id = pid + sleutel;
			var attrs = { id: id, class: 'sfp-tool__veld sfp-pk__veld', maxlength: String( LENGTE[ sleutel ] ), autocomplete: 'off', 'aria-describedby': id + '-hulp ' + id + '-fout' };
			if ( 'textarea' === soort ) { attrs.rows = String( rijen ); } else { attrs.type = 'text'; }
			if ( 'steekwoorden' === sleutel ) { attrs.required = true; attrs[ 'aria-required' ] = 'true'; }
			veld[ sleutel ] = el( soort, attrs );
			foutVan[ sleutel ] = el( 'p', { class: 'sfp-pk__fout', id: id + '-fout', hidden: true } );
			veld[ sleutel ].addEventListener( 'input', function () {
				kaarten[ actief ][ sleutel ] = veld[ sleutel ].value;
				raak();
				tekenUitkomst();
				tekenTab( actief );
			} );
			return el( 'div', { class: 'sfp-pk__rij' }, [
				el( 'label', { class: 'sfp-tool__label', for: id }, [ tx( 'tool_pk_' + sleutel ), 'steekwoorden' === sleutel ? null : ' ', 'steekwoorden' === sleutel ? null : el( 'span', { class: 'sfp-tool__hint', text: tx( 'tool_optioneel' ) } ) ] ),
				veld[ sleutel ],
				el( 'p', { class: 'sfp-pk__hulp', id: id + '-hulp', text: tx( 'tool_pk_' + sleutel + '_hulp' ) } ),
				foutVan[ sleutel ]
			] );
		}
		var rijen = [ maakVeld( 'titel', 'input' ), maakVeld( 'steekwoorden', 'textarea', 4 ), maakVeld( 'regie', 'textarea', 2 ) ];

		var eerder = el( 'button', { type: 'button', class: 'sfp-pk__knop', onclick: function () { verplaats( -1 ); } }, [ el( 'span', { class: 'sfp-pk__icoon', html: ICOON.links } ), tx( 'tool_pk_eerder' ) ] );
		var later = el( 'button', { type: 'button', class: 'sfp-pk__knop', onclick: function () { verplaats( 1 ); } }, [ tx( 'tool_pk_later' ), el( 'span', { class: 'sfp-pk__icoon', html: ICOON.rechts } ) ] );
		var verwijder = el( 'button', { type: 'button', class: 'sfp-pk__knop sfp-pk__knop--weg', onclick: haalWeg }, [ tx( 'tool_pk_verwijderen' ) ] );

		var voorbeeld = el( 'div', { class: 'sfp-pk__voorbeeld' } );
		var past = el( 'p', { class: 'sfp-pk__past', role: 'status', 'aria-live': 'polite' } );
		var som = el( 'p', { class: 'sfp-pk__som', id: pid + 'som' } );
		var controle = el( 'div', { class: 'sfp-pk__controle', id: pid + 'controle', role: 'status', 'aria-live': 'polite', tabindex: '-1', hidden: true } );
		var download = el( 'button', { type: 'button', class: 'sfp-pk__knop sfp-pk__knop--download', 'aria-describedby': pid + 'som ' + pid + 'controle', onclick: maakPdf }, [ el( 'span', { class: 'sfp-pk__icoon', html: ICOON.pdf } ), tx( 'tool_pk_download' ) ] );
		var status = el( 'p', { class: 'sfp-pk__status', role: 'status', 'aria-live': 'polite' } );

		/* Het voorbeeld is een eigen deel: op de pagina van de tool zelf verhuist het op een breed scherm naar de zijkolom en blijft daar in beeld (3.87.1). */
		var beeld = el( 'section', { class: 'sfp-pk__beeld', 'aria-labelledby': pid + 'kop-beeld' }, [
			el( 'div', { class: 'sfp-pk__top' }, [ el( 'h2', { class: 'sfp-pk__kop', id: pid + 'kop-beeld', text: tx( 'tool_pk_voorbeeld_kop' ) } ), el( 'span', { class: 'sfp-pk__maat', text: tx( 'tool_pk_formaat' ) } ) ] ),
			voorbeeld,
			past
		] );
		var uitleg = el( 'div', { class: 'sfp-pk__uitleg' }, [
			el( 'h3', { class: 'sfp-pk__subkop', text: tx( 'tool_pk_volgorde_kop' ) } ),
			el( 'p', { text: tx( 'tool_pk_volgorde_1' ) } ),
			el( 'p', { text: tx( 'tool_pk_volgorde_2' ) } )
		] );
		var kolommen = el( 'div', { class: 'sfp-pk__kolommen' }, [
			el( 'section', { class: 'sfp-pk__invoer', 'aria-labelledby': pid + 'kop-invoer' }, [
				el( 'div', { class: 'sfp-pk__top' }, [ el( 'h2', { class: 'sfp-pk__kop', id: pid + 'kop-invoer', text: tx( 'tool_pk_kaarten_kop' ) } ), aantal ] ),
				cfg.start ? el( 'p', { class: 'sfp-pk__start', text: cfg.start } ) : null,
				el( 'div', { class: 'sfp-pk__keuze' }, [ lijst, toevoegen ] ),
				el( 'div', { class: 'sfp-pk__bewerk', role: 'group', 'aria-labelledby': pid + 'actief' }, [
					el( 'div', { class: 'sfp-pk__top sfp-pk__top--actief' }, [ actiefKop, el( 'span', { class: 'sfp-pk__maat', text: geo.breedte + ' × ' + geo.hoogte + ' mm' } ) ] )
				].concat( rijen ).concat( [ el( 'div', { class: 'sfp-pk__kaartacties' }, [ eerder, later, verwijder ] ) ] ) ),
				bericht
			] ),
			beeld,
			uitleg
		] );
		werk.appendChild( kolommen );
		werk.appendChild( el( 'section', { class: 'sfp-pk__vel', 'aria-labelledby': pid + 'kop-vel' }, [
			el( 'div', { class: 'sfp-pk__veltekst' }, [
				el( 'h2', { class: 'sfp-pk__kop', id: pid + 'kop-vel', text: tx( 'tool_pk_vel_kop' ) } ),
				som,
				controle,
				el( 'p', { class: 'sfp-pk__instelling', text: tx( 'tool_pk_instelling' ) } )
			] ),
			download,
			status
		] ) );
		werk.appendChild( el( 'p', { class: 'sfp-pk__privacy', text: tx( 'tool_pk_privacy' ) } ) );

		/* ---- Tekenen ---- */
		function naam( i ) { return tx( 'tool_pk_kaart', i + 1 ); }
		function veldnaam( sleutel ) { return tx( 'tool_pk_' + sleutel ); }
		function zeg( tekst ) {
			while ( bericht.firstChild ) { bericht.removeChild( bericht.firstChild ); }
			if ( tekst ) { bericht.appendChild( el( 'span', { text: tekst } ) ); }
		}
		function raak() {
			gewijzigd = true;
			status.textContent = '';
			status.classList.remove( 'is-fout' );
		}
		function tabLabel( i, geldig ) {
			var titel = kaarten[ i ].titel.trim();
			return naam( i ) + ( titel ? ': ' + titel : '' ) + ( geldig ? '' : ', ' + tx( 'tool_pk_tab_fout' ) );
		}
		function tekenTab( i ) {
			var knop = lijst.children[ i ];
			if ( ! knop ) { return; }
			var geldig = motor.opmaak( kaarten[ i ] ).geldig;
			knop.classList.toggle( 'is-fout', ! geldig );
			knop.setAttribute( 'aria-label', tabLabel( i, geldig ) );
		}
		function tekenLijst() {
			while ( lijst.firstChild ) { lijst.removeChild( lijst.firstChild ); }
			kaarten.forEach( function ( kaart, i ) {
				var geldig = motor.opmaak( kaart ).geldig;
				lijst.appendChild( el( 'button', { type: 'button', class: 'sfp-pk__tab' + ( geldig ? '' : ' is-fout' ), 'aria-pressed': i === actief ? 'true' : 'false', 'aria-label': tabLabel( i, geldig ), onclick: function () { kies( i, 'titel' ); } }, [ ( i < 9 ? '0' : '' ) + ( i + 1 ) ] ) );
			} );
			aantal.textContent = tx( 1 === kaarten.length ? 'tool_pk_aantal_een' : 'tool_pk_aantal_meer', kaarten.length );
			toevoegen.disabled = kaarten.length >= max;
		}
		function ongeldige() {
			var uit = [];
			kaarten.forEach( function ( kaart, i ) {
				var l = motor.opmaak( kaart );
				if ( l.geldig ) { return; }
				var welke = VELDEN.filter( function ( v ) { return l.fouten.some( function ( f ) { return f.veld === v; } ); } );
				uit.push( { index: i, velden: welke } );
			} );
			return uit;
		}
		function tekenUitkomst() {
			var kaart = kaarten[ actief ];
			var l = motor.opmaak( kaart );
			/* De SVG komt uit de kaartmotor; alle tekst van de bezoeker is daar omgezet naar entiteiten. */
			voorbeeld.innerHTML = motor.svg( kaart, actief, kaarten.length );
			VELDEN.forEach( function ( v ) {
				var meldingen = l.fouten.filter( function ( f ) { return f.veld === v; } ).map( function ( f ) { return f.tekst; } );
				veld[ v ].setAttribute( 'aria-invalid', meldingen.length ? 'true' : 'false' );
				foutVan[ v ].textContent = meldingen.join( ' ' );
				foutVan[ v ].hidden = ! meldingen.length;
			} );
			past.classList.toggle( 'is-goed', l.geldig );
			past.classList.toggle( 'is-fout', ! l.geldig );
			past.textContent = l.geldig ? tx( 'tool_pk_past', l.telling.steekwoorden.gebruikt, l.telling.steekwoorden.max ) : tx( 'tool_pk_past_niet' );
			var fout = ongeldige();
			while ( controle.firstChild ) { controle.removeChild( controle.firstChild ); }
			controle.hidden = ! fout.length;
			if ( fout.length ) {
				controle.appendChild( el( 'p', { class: 'sfp-pk__fout', text: tx( 'tool_pk_controleer' ) } ) );
				var ul = el( 'ul', { class: 'sfp-pk__foutlijst' } );
				fout.forEach( function ( f ) {
					ul.appendChild( el( 'li', {}, [ el( 'button', { type: 'button', class: 'sfp-pk__foutlink', onclick: function () { kies( f.index, f.velden[ 0 ] ); } }, [ naam( f.index ) + ': ' + f.velden.map( veldnaam ).join( ', ' ) ] ) ] ) );
				} );
				controle.appendChild( ul );
			}
			/* Niet uitgeschakeld: de knop blijft bereikbaar met het toetsenbord en wijst dan naar de kaart die niet past. */
			download.setAttribute( 'aria-disabled', fout.length || bezig ? 'true' : 'false' );
			var vellen = motor.vellen( kaarten.length );
			var sleutel = 1 === kaarten.length ? 'tool_pk_som_een' : ( 1 === vellen ? 'tool_pk_som_vel' : 'tool_pk_som_meer' );
			som.textContent = tx( sleutel, kaarten.length, vellen ) + ( kaarten.length % geo.perVel ? ' ' + tx( 'tool_pk_som_leeg' ) : '' );
		}
		function tekenAlles() {
			tekenLijst();
			VELDEN.forEach( function ( v ) { veld[ v ].value = kaarten[ actief ][ v ]; } );
			actiefKop.textContent = naam( actief );
			eerder.disabled = 0 === actief;
			later.disabled = actief === kaarten.length - 1;
			verwijder.disabled = 1 === kaarten.length;
			tekenUitkomst();
		}

		/* ---- Handelingen ---- */
		function kies( i, focus ) {
			actief = Math.max( 0, Math.min( kaarten.length - 1, i ) );
			tekenAlles();
			if ( focus && veld[ focus ] ) { veld[ focus ].focus(); }
		}
		function voegToe() {
			if ( kaarten.length >= max ) { return; }
			kaarten.push( leeg() );
			actief = kaarten.length - 1;
			raak();
			tekenAlles();
			veld.titel.focus();
			zeg( tx( 'tool_pk_toegevoegd' ) );
		}
		function verplaats( delta ) {
			var naar = actief + delta;
			if ( naar < 0 || naar >= kaarten.length ) { return; }
			var t = kaarten[ actief ]; kaarten[ actief ] = kaarten[ naar ]; kaarten[ naar ] = t;
			actief = naar;
			raak();
			tekenAlles();
			/* De knop waarmee je schoof kan aan de rand uitgeschakeld raken; dan gaat de focus naar de andere. */
			var knop = delta < 0 ? eerder : later;
			( knop.disabled ? ( delta < 0 ? later : eerder ) : knop ).focus();
			zeg( tx( 'tool_pk_verplaatst', actief + 1 ) );
		}
		function haalWeg() {
			if ( kaarten.length < 2 ) { return; }
			weg = { kaart: kaarten[ actief ], index: actief };
			kaarten.splice( actief, 1 );
			actief = Math.min( actief, kaarten.length - 1 );
			raak();
			tekenAlles();
			zeg( tx( 'tool_pk_verwijderd' ) );
			var terug = el( 'button', { type: 'button', class: 'sfp-pk__foutlink sfp-pk__ongedaan', text: tx( 'tool_pk_ongedaan' ), onclick: zetTerug } );
			bericht.appendChild( document.createTextNode( ' ' ) );
			bericht.appendChild( terug );
			terug.focus();
		}
		function zetTerug() {
			if ( ! weg ) { return; }
			if ( kaarten.length >= max ) { zeg( tx( 'tool_pk_vol', max ) ); return; }
			actief = Math.min( weg.index, kaarten.length );
			kaarten.splice( actief, 0, weg.kaart );
			weg = null;
			raak();
			tekenAlles();
			veld.titel.focus();
			zeg( tx( 'tool_pk_teruggezet' ) );
		}
		function maakPdf() {
			if ( bezig || ! motor ) { return; }
			var fout = ongeldige();
			if ( fout.length ) {
				/* Een kaart buiten beeld houdt de download tegen: de lijst met kaarten krijgt de focus. */
				status.textContent = '';
				var eerste = controle.querySelector( 'button' );
				( eerste || controle ).focus();
				return;
			}
			bezig = true;
			download.setAttribute( 'aria-disabled', 'true' );
			status.classList.remove( 'is-fout' );
			var gelukt = false;
			try {
				motor.maakPdf( kaarten ).save( bestandsnaam() + '.pdf' );
				gelukt = true;
			} catch ( e ) {
				/* Geen foutdetails tonen of loggen: die kunnen tekst van de bezoeker bevatten. */
				gelukt = false;
			}
			bezig = false;
			if ( gelukt ) {
				status.textContent = tx( 'tool_pk_klaar' );
				gewijzigd = false;
				tool.meet( 'download_pdf' );
			} else {
				status.classList.add( 'is-fout' );
				status.textContent = tx( 'tool_pk_mislukt' );
			}
			tekenUitkomst();
		}
		function bestandsnaam() {
			var s = String( ( b.acties && b.acties.pdf_bestandsnaam ) || tool.slug || 'kaartjes' );
			return s.replace( /\.pdf$/i, '' ).replace( /[^a-zA-Z0-9_-]+/g, '-' ).replace( /^-+|-+$/g, '' ) || 'kaartjes';
		}

		/* ---- Het voorbeeld in de zijkolom ---- */
		function zijkolom() {
			var artikel = tool.wortel.closest ? tool.wortel.closest( '.sfp-artikel' ) : null;
			var plek = artikel ? artikel.querySelector( '[data-sfp-pk-zij]' ) : null;
			if ( ! plek || ! window.matchMedia ) { return; }
			/* Dezelfde klasse als de tool, zodat het voorbeeld daar dezelfde opmaak houdt. */
			var houder = el( 'div', { class: 'sfp-pk sfp-pk--zij' } );
			plek.appendChild( houder );
			/* Onder deze breedte verbergt de artikelopmaak de zijkolom; dan staat het voorbeeld weer onder de invoer. */
			var breed = window.matchMedia( '(min-width:1025px)' );
			function zet() {
				if ( breed.matches ) { houder.appendChild( beeld ); }
				else { kolommen.insertBefore( beeld, uitleg ); }
				tool.wortel.classList.toggle( 'sfp-tool--pk-zij', breed.matches );
			}
			if ( breed.addEventListener ) { breed.addEventListener( 'change', zet ); } else if ( breed.addListener ) { breed.addListener( zet ); }
			zet();
		}

		/* ---- Starten ---- */
		function begin() {
			laden.textContent = tx( 'tool_pk_laden' );
			laden.classList.remove( 'is-fout' );
			laden.hidden = false;
			opnieuw.hidden = true;
			laad().then( function ( geladen ) {
				motor = K.maakMotor( window.jspdf.jsPDF, {
					fonts: geladen.fonts,
					svgFonts: geladen.namen,
					kleuren: { primair: M.kleur( '--sfp-b-primair', [ 0, 0, 0 ] ), body: M.kleur( '--sfp-b-body', [ 60, 60, 60 ] ), wit: [ 255, 255, 255 ] },
					svgKleuren: { primair: 'var(--sfp-b-primair)', body: 'var(--sfp-b-body)', wit: '#fff' },
					t: tx,
					taal: document.documentElement.lang || undefined,
					kop: cfg.pdf_kop || tool.titel,
					titel: tool.titel,
					maker: ( window.sfpToolConfig && window.sfpToolConfig.sitenaam ) || '',
					max: max
				} );
				tekenAlles();
				laden.hidden = true;
				werk.hidden = false;
				if ( ! zijGezet ) { zijGezet = true; zijkolom(); }
			} ).catch( function () {
				laden.textContent = tx( 'tool_pk_laden_fout' );
				laden.classList.add( 'is-fout' );
				opnieuw.hidden = false;
			} );
		}

		return {
			start: function () {
				tool.app.classList.add( 'sfp-tool__app--pk' );
				tool.app.appendChild( el( 'div', { class: 'sfp-pk' }, [ laden, opnieuw, werk ] ) );
				window.addEventListener( 'beforeunload', function ( e ) {
					if ( gewijzigd ) { e.preventDefault(); e.returnValue = ''; }
				} );
				begin();
			}
		};
	}

	M.soort( 'generator:printkaarten', fabriek );
} )();
