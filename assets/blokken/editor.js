/**
 * SFP Page Config - Bouwstenen in de blokeditor.
 *
 * De blokken zijn in PHP geregistreerd (naam, attributen, weergave); dit
 * script levert alleen het bewerken. Opslaan bewaart de binnenblokken; de
 * omhullende HTML maakt de server bij het tonen.
 *
 * Sinds 3.1.0 volgens de ontwerpregels van SFP Beheer: tekst die de lezer
 * ziet typ je in het blok, een keuze heet naar wat de lezer ziet en toont
 * een klein plaatje, een instelling staat er alleen als hij iets doet,
 * ankers maakt de plugin zelf en schrijfregels telt het blok.
 *
 * Geen buildstap: gewone JavaScript met wp.element.createElement.
 *
 * @since 2.11.0
 */
( function ( wp ) {
	if ( ! wp || ! wp.blocks || ! wp.blockEditor ) {
		return;
	}

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var be = wp.blockEditor;
	var c = wp.components;
	var InnerBlocks = be.InnerBlocks;
	var useBlockProps = be.useBlockProps;
	var useInnerBlocksProps = be.useInnerBlocksProps;
	var InspectorControls = be.InspectorControls;
	var RichText = be.RichText;
	var ServerSideRender = wp.serverSideRender;

	function opslaan() {
		return el( InnerBlocks.Content );
	}

	function paneel( titel, kinderen ) {
		return el( InspectorControls, null, el( c.PanelBody, { title: titel, initialOpen: true }, kinderen ) );
	}

	function keuze( label, waarde, opties, zet, hulp ) {
		return el( c.SelectControl, {
			key: 'keuze-' + label,
			label: label,
			value: waarde,
			options: opties,
			onChange: zet,
			help: hulp,
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
		} );
	}

	function schakelaar( label, waarde, zet, hulp ) {
		return el( c.ToggleControl, {
			key: 'schakel-' + label,
			label: label,
			checked: !! waarde,
			onChange: zet,
			help: hulp,
			__nextHasNoMarginBottom: true,
		} );
	}

	function tekstveld( label, waarde, zet, hulp ) {
		return el( c.TextControl, {
			key: 'tekst-' + label,
			label: label,
			value: waarde || '',
			onChange: zet,
			help: hulp,
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true,
		} );
	}

	function uitleg( tekst ) {
		return el( 'p', { key: 'uitleg-' + tekst, className: 'components-base-control__help' }, tekst );
	}

	/**
	 * Een keuze met een klein plaatje van wat de lezer ziet (ontwerpregel 20).
	 *
	 * @param {string}   label  Naam van de keuze.
	 * @param {string}   waarde Gekozen waarde.
	 * @param {Array}    opties { value, label, vorm } met vorm een rij van
	 *                          vlakken: 'n' naast elkaar, 'o' onder elkaar,
	 *                          gevolgd door verhoudingen, bijvoorbeeld 'n:1,1'.
	 * @param {Function} zet    Bij kiezen.
	 */
	function vormkeuze( label, waarde, opties, zet ) {
		return el( 'div', { key: 'vorm-' + label, className: 'sfp-vormkeuze' },
			el( 'span', { className: 'sfp-vormkeuze__label' }, label ),
			el( 'div', { className: 'sfp-vormkeuze__rij', role: 'radiogroup', 'aria-label': label },
				opties.map( function ( o ) {
					var delen = ( o.vorm || 'n:1' ).split( ':' );
					var richting = delen[ 0 ];
					var maten = ( delen[ 1 ] || '1' ).split( ',' );
					return el( 'button', {
						key: o.value,
						type: 'button',
						role: 'radio',
						'aria-checked': waarde === o.value ? 'true' : 'false',
						className: 'sfp-vormkeuze__optie' + ( waarde === o.value ? ' is-gekozen' : '' ),
						onClick: function () { zet( o.value ); },
					},
						el( 'span', { className: 'sfp-vormkeuze__mini sfp-vormkeuze__mini--' + richting + ( o.donker ? ' sfp-vormkeuze__mini--donker' : '' ) + ( o.rand ? ' sfp-vormkeuze__mini--rand' : '' ) },
							maten.map( function ( m, i ) { return el( 'i', { key: i, style: { flexGrow: parseFloat( m ) || 1 } } ); } )
						),
						el( 'span', null, o.label )
					);
				} )
			)
		);
	}

	/** Maak van een tekst een anker zoals de site het gebruikt. */
	function maakSlug( tekst ) {
		var d = document.createElement( 'div' );
		d.innerHTML = tekst && tekst.toString ? tekst.toString() : String( tekst || '' );
		var t = ( d.textContent || '' ).trim();
		var s = ( wp.url && wp.url.cleanForSlug ) ? wp.url.cleanForSlug( t ) : t.toLowerCase().replace( /[^a-z0-9]+/g, '-' ).replace( /^-|-$/g, '' );
		return s || 'deel';
	}

	/** Alle ankers die al op de pagina staan. */
	function gebruikteAnkers() {
		var uit = {};
		( function loop( blokken ) {
			( blokken || [] ).forEach( function ( b ) {
				if ( b.attributes ) {
					if ( b.attributes.anchor ) { uit[ b.attributes.anchor ] = true; }
					if ( b.attributes.anker ) { uit[ b.attributes.anker ] = true; }
				}
				loop( b.innerBlocks );
			} );
		}( wp.data.select( 'core/block-editor' ).getBlocks() ) );
		return uit;
	}

	/** Ankers op de pagina, behalve dat van één blok (3.73.0). */
	function gebruikteAnkersBehalve( clientId ) {
		var uit = {};
		( function loop( blokken ) {
			( blokken || [] ).forEach( function ( b ) {
				if ( b.attributes && b.clientId !== clientId ) {
					if ( b.attributes.anchor ) { uit[ b.attributes.anchor ] = true; }
					if ( b.attributes.anker ) { uit[ b.attributes.anker ] = true; }
				}
				loop( b.innerBlocks );
			} );
		}( wp.data.select( 'core/block-editor' ).getBlocks() ) );
		return uit;
	}

	/** Een getypt anker: kleine letters, zonder accenten, spatie wordt streepje (3.73.0). */
	function ankerInvoer( v ) {
		return String( v || '' ).toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).replace( /^#/, '' ).replace( /\s+/g, '-' ).replace( /[^a-z0-9_-]/g, '' );
	}

	/**
	 * "Link naar dit blok": de plugin maakt het anker zelf (ontwerpregel 7).
	 * Een bestaand anker blijft staan, zodat links ernaar blijven werken.
	 *
	 * @param {Object}   props Blokprops.
	 * @param {Function} bron  Geeft de tekst waar het anker van gemaakt wordt.
	 */
	function linkNaarBlok( props, bron ) {
		return el( LinkNaarBlok, { key: 'link-naar-blok', props: props, bron: bron } );
	}
	function LinkNaarBlok( p ) {
		var props = p.props;
		var anker = props.attributes.anker || '';
		var gekopieerd = useState( false );
		var basis = wp.data.select( 'core/editor' ) ? wp.data.select( 'core/editor' ).getPermalink() : '';
		var kopieer = function () {
			var a = anker;
			if ( ! a ) {
				var gebruikt = gebruikteAnkers();
				var b = maakSlug( p.bron() );
				a = b;
				var nr = 2;
				while ( gebruikt[ a ] ) { a = b + '-' + nr++; }
				props.setAttributes( { anker: a } );
			}
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( ( basis || '' ) + '#' + a ).then( function () {
					gekopieerd[ 1 ]( true );
					setTimeout( function () { gekopieerd[ 1 ]( false ); }, 2000 );
				} );
			}
		};
		return el( 'div', { className: 'sfp-linkblok' },
			el( 'span', { className: 'sfp-vormkeuze__label' }, 'Link naar dit blok' ),
			el( c.Button, { variant: 'secondary', onClick: kopieer }, gekopieerd[ 0 ] ? 'Gekopieerd' : 'Kopieer de link' ),
			uitleg( 'Plak hem bij een link of knop. Hernoem je de kop, dan blijft de link werken.' )
		);
	}

	/** Teller onder een tekst (ontwerpregel 22). */
	function teller( tekst, over ) {
		return el( 'span', { className: 'sfp-teller' + ( over ? ' sfp-teller--over' : '' ), 'aria-live': 'polite' }, tekst );
	}

	function tekens( html ) {
		var d = document.createElement( 'div' );
		d.innerHTML = html && html.toString ? html.toString() : String( html || '' );
		return ( d.textContent || '' ).trim().length;
	}

	/**
	 * Registreer het bewerken van een blok dat in PHP bestaat.
	 *
	 * @param {string}   naam Bloknaam.
	 * @param {Function} edit Bewerkcomponent.
	 */
	function blok( naam, edit, extra ) {
		var bestaand = wp.blocks.getBlockType( naam );
		if ( bestaand ) {
			wp.blocks.unregisterBlockType( naam );
		}
		var instellingen = {
			apiVersion: 3,
			edit: edit,
			save: opslaan,
		};
		Object.keys( extra || {} ).forEach( function ( k ) {
			instellingen[ k ] = extra[ k ];
		} );
		wp.blocks.registerBlockType( naam, instellingen );
	}

	/*
	 * Naam in het documentoverzicht (sinds 3.20.0): het anker als dat er is,
	 * anders de eerste kop in het blok. Alleen in de editor; de opgeslagen
	 * inhoud verandert niet. WordPress geeft hier alleen de attributen mee,
	 * dus het blok zoeken we op via die attributen.
	 */
	function overzichtsnaam( basis ) {
		return function ( attrs, info ) {
			if ( ! info || 'list-view' !== info.context ) {
				return undefined;
			}
			if ( attrs && attrs.metadata && attrs.metadata.name ) {
				return attrs.metadata.name;
			}
			var naam = attrs && attrs.anker ? attrs.anker : '';
			if ( ! naam ) {
				var be2 = wp.data.select( 'core/block-editor' );
				var ids = be2.getClientIdsWithDescendants ? be2.getClientIdsWithDescendants() : [];
				for ( var i = 0; i < ids.length; i++ ) {
					if ( be2.getBlockAttributes( ids[ i ] ) === attrs ) {
						naam = eersteKop( ids[ i ] );
						break;
					}
				}
			}
			naam = String( naam || '' ).replace( /<[^>]+>/g, '' ).replace( /&nbsp;/g, ' ' ).trim();
			if ( naam.length > 48 ) {
				naam = naam.slice( 0, 46 ).trim() + '\u2026';
			}
			return naam ? basis + ': ' + naam : basis;
		};
	}

	/** De eerste kop binnen een blok, voor een anker. */
	function eersteKop( clientId ) {
		var vind = function ( blokken ) {
			for ( var i = 0; i < blokken.length; i++ ) {
				if ( 'core/heading' === blokken[ i ].name ) { return blokken[ i ].attributes.content; }
				var x = vind( blokken[ i ].innerBlocks || [] );
				if ( x ) { return x; }
			}
			return '';
		};
		return vind( wp.data.select( 'core/block-editor' ).getBlocks( clientId ) );
	}

	/* sfp/sectie */
	blok( 'sfp/sectie', function ( props ) {
		var a = props.attributes;
		var blockProps = useBlockProps( { className: 'sfp-sectie' + ( 'tint' === a.achtergrond ? ' sfp-sectie--tint' : '' ) } );
		var inner = useInnerBlocksProps( { className: 'sfp-sectie__binnen' }, { template: [ [ 'core/heading', { level: 2 } ], [ 'core/paragraph' ] ] } );
		return el( Fragment, null,
			paneel( 'Sectie', [
				vormkeuze( 'Achtergrond', a.achtergrond, [ { label: 'Wit', value: 'wit', vorm: 'n:1' }, { label: 'Tint', value: 'tint', vorm: 'n:1', donker: true } ], function ( v ) { props.setAttributes( { achtergrond: v } ); } ),
				linkNaarBlok( props, function () { return eersteKop( props.clientId ) || 'sectie'; } ),
			] ),
			el( 'section', blockProps, el( 'div', inner ) )
		);
	}, { __experimentalLabel: overzichtsnaam( 'Sectie' ) } );

	/* sfp/held */
	blok( 'sfp/held', function ( props ) {
		var a = props.attributes;
		/* Zoals op de site (3.22.0): met een tool erin krijgt de held de klasse sfp-held--tool, dus tekst links en de tool rechts. */
		var metTool = wp.data.useSelect( function ( select ) {
			return ( select( 'core/block-editor' ).getBlocks( props.clientId ) || [] ).some( function ( x ) { return 'sfp/tool' === x.name; } );
		}, [ props.clientId ] );
		var wit = 'wit' === a.variant;
		var gesplitst = 'gesplitst' === a.variant;
		/* Gesplitst (3.58.0) heeft dezelfde velden als foto. */
		var foto = 'foto' === a.variant || gesplitst;
		var recht = ! wit && ! foto;
		var blockProps = useBlockProps( { className: 'sfp-held' + ( wit ? ' sfp-held--wit held-feit held-accent held-bewijs' : gesplitst ? ' sfp-held--gesplitst sfp-held--editor-gesplitst held-bewijs' : foto ? ' sfp-held--foto sfp-held--editor-foto held-bewijs' : ' sfp-held--recht' + ( a.bewijs ? ' held-bewijs' : '' ) ) + ( 'breed' === a.variant ? ' sfp-held--breed' : '' ) + ( metTool ? ' sfp-held--tool' : '' ) } );
		var inner = useInnerBlocksProps( { className: 'sfp-held__binnen' }, {
			template: foto ? [
				[ 'core/heading', { level: 1, className: 'h1-xl' } ],
				[ 'core/paragraph', { className: 'is-style-sfp-kernzin' } ],
				[ 'core/buttons', {}, [ [ 'core/button' ], [ 'core/button', { className: 'is-style-sfp-tekst' } ] ] ],
				[ 'core/image', {} ],
			] : wit ? [
				[ 'core/heading', { level: 1, className: 'h1-xl' } ],
				[ 'core/paragraph', { className: 'is-style-sfp-kernzin' } ],
				[ 'core/buttons', {}, [ [ 'core/button' ], [ 'core/button', { className: 'is-style-sfp-tekst' } ] ] ],
				[ 'core/image', { className: 'is-style-sfp-afgerond' } ],
			] : [
				[ 'core/heading', { level: 1 } ],
				[ 'core/paragraph', { className: 'is-style-sfp-intro' } ],
				[ 'core/image', {} ],
				[ 'core/buttons', {}, [ [ 'core/button' ], [ 'core/button', { className: 'is-style-sfp-licht' } ] ] ],
			],
		} );
		var feiten = ( a.feiten || [] ).slice( 0, 3 );
		while ( feiten.length < 2 ) { feiten.push( { label: '', waarde: '' } ); }
		function zetFeit( i, sleutel, v ) {
			var nieuw = feiten.map( function ( f ) { return { label: f.label || '', waarde: f.waarde || '' }; } );
			nieuw[ i ][ sleutel ] = v;
			props.setAttributes( { feiten: nieuw.filter( function ( f ) { return f.label || f.waarde; } ) } );
		}
		var witVelden = wit ? [
			uitleg( 'Tekst links, foto rechts. Zet het zinsdeel dat moet opvallen in de titel op Accent (knoppenbalk, pijltje naast de opmaak). De tweede knop staat als Tekstlink.' ),
			schakelaar( 'Feitenkaart op de foto', a.feitenkaart !== false, function ( v ) { props.setAttributes( { feitenkaart: v } ); }, 'Uit: geen kaart op de foto, ook niet met cursusdata (bijvoorbeeld op de Over-pagina).' ),
			a.feitenkaart === false ? null : schakelaar( 'Volgende start uit de cursusdata', a.volgendeStart !== false, function ( v ) { props.setAttributes( { volgendeStart: v } ); }, 'Eerste feit op de foto. Geen groep gepland: dan valt dit feit weg.' ),
		].concat( a.feitenkaart === false ? [] : feiten.map( function ( f, i ) {
			return el( 'div', { key: 'feit-' + i, className: 'sfp-linkveld' },
				tekstveld( 'Feit ' + ( i + 1 ) + ': label', f.label, function ( v ) { zetFeit( i, 'label', v ); }, i === 0 ? 'Bijvoorbeeld: Waar' : 'Bijvoorbeeld: Groep' ),
				tekstveld( 'Feit ' + ( i + 1 ) + ': waarde', f.waarde, function ( v ) { zetFeit( i, 'waarde', v ); }, i === 0 ? 'Bijvoorbeeld: Utrecht, bij CS' : 'Bijvoorbeeld: 4 tot 8' )
			);
		} ) ).concat( [
			uitleg( 'Hoogstens drie feiten op de foto. Geen prijs.' ),
			tekstveld( 'Deelnemers', a.deelnemers, function ( v ) { props.setAttributes( { deelnemers: v } ); }, 'Onder de knoppen, naast het Google-cijfer. Bijvoorbeeld: meer dan 2.000 deelnemers. Leeg: alleen het cijfer.' ),
			tekstveld( 'Initialen', a.initialen, function ( v ) { props.setAttributes( { initialen: v } ); }, 'Drie keer twee letters met een spatie ertussen, bijvoorbeeld: JK MV SB.' ),
			keuze( 'Wat blijft in beeld op de foto', a.focus || '50% 30%', [ { label: 'Midden, iets boven', value: '50% 30%' }, { label: 'Boven', value: '50% 15%' }, { label: 'Midden', value: '50% 50%' }, { label: 'Links', value: '25% 30%' }, { label: 'Rechts', value: '75% 30%' } ], function ( v ) { props.setAttributes( { focus: v } ); } ),
			schakelaar( 'Feiten mogen afbreken op een telefoon', !! a.afbreken, function ( v ) { props.setAttributes( { afbreken: v } ); }, 'Voor een feit dat langer is dan één regel.' ),
		] ) : [];
		/* Held foto (3.34.0): de eerste afbeelding is de foto over de hele held; een aparte foto voor de telefoon. */
		var MediaUploadH = be.MediaUpload;
		var mobiel = wp.data.useSelect( function ( select ) { return a.mobielId ? select( 'core' ).getMedia( a.mobielId ) : null; }, [ a.mobielId ] );
		var focusOpties = [ { label: 'Midden, iets boven', value: '50% 30%' }, { label: 'Boven', value: '50% 15%' }, { label: 'Midden', value: '50% 50%' }, { label: 'Links', value: '25% 30%' }, { label: 'Rechts', value: '75% 30%' }, { label: 'Rechts, iets boven', value: '68% 40%' }, { label: 'Iets rechts, boven', value: '60% 20%' } ];
		var mobielVeld = MediaUploadH ? el( 'div', { key: 'mobiel', className: 'sfp-linkveld' },
				el( 'span', { className: 'sfp-vormkeuze__label' }, 'Foto op een telefoon' ),
				mobiel && mobiel.source_url ? el( 'img', { src: ( mobiel.media_details && mobiel.media_details.sizes && mobiel.media_details.sizes.medium ? mobiel.media_details.sizes.medium.source_url : mobiel.source_url ), alt: '', style: { maxWidth: '100%', borderRadius: '4px' } } ) : null,
				el( MediaUploadH, {
					onSelect: function ( m ) { props.setAttributes( { mobielId: m.id || 0 } ); },
					allowedTypes: [ 'image' ],
					value: a.mobielId,
					render: function ( o ) { return el( c.Button, { variant: 'secondary', onClick: o.open }, a.mobielId ? 'Andere foto' : 'Kies een foto' ); },
				} ),
				a.mobielId ? el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { props.setAttributes( { mobielId: 0 } ); } }, 'Zelfde foto als op de computer' ) : null,
				uitleg( ( gesplitst ? 'Vierkant beeld' : foto ? 'Staand beeld in 9:16' : 'Beeld in 4:3' ) + ', minstens 1200 px breed, voor een scherpe foto op een telefoon. Leeg: dezelfde foto als op de computer.' )
			) : null;
		var fotoVelden = foto ? [
			gesplitst ? uitleg( 'Tekst links op de primaire kleur, foto rechts. Op een telefoon staat de foto boven de tekst. De tweede knop staat als Tekstlink. De eerste afbeelding in het blok is de foto.' ) : uitleg( 'Tekst op de foto. Zet het zinsdeel dat moet opvallen in de titel op Accent. De tweede knop staat als Tekstlink. De eerste afbeelding in het blok is de foto.' ),
			gesplitst ? keuze( 'Wat blijft in beeld op computer en tablet', a.focus || '50% 30%', focusOpties, function ( v ) { props.setAttributes( { focus: v } ); } ) : keuze( 'Wat blijft in beeld op computer en tablet', a.focus && '50% 30%' !== a.focus ? a.focus : '68% 40%', focusOpties.slice( 1 ), function ( v ) { props.setAttributes( { focus: v } ); } ),
			mobielVeld,
			keuze( 'Wat blijft in beeld op een telefoon', a.focusMobiel || '60% 20%', focusOpties, function ( v ) { props.setAttributes( { focusMobiel: v } ); } ),
			tekstveld( 'Deelnemers', a.deelnemers, function ( v ) { props.setAttributes( { deelnemers: v } ); }, 'In de bewijsregel naast het Google-cijfer. Bijvoorbeeld: 2.500+ cursisten in ons netwerk.' ),
			tekstveld( 'Initialen', a.initialen, function ( v ) { props.setAttributes( { initialen: v } ); }, 'Drie keer twee letters met een spatie ertussen.' ),
		] : [];
		/* Voorbeeld van de feitenkaart en de bewijsregel (3.31.3): op de site maakt de plugin ze (includes/nlvorm.php). */
		var H = window.sfpHeldWit || {};
		var voorbeeld = [];
		if ( wit || foto || ( recht && a.bewijs ) ) {
			var opKaart = foto || a.feitenkaart === false ? [] : ( a.volgendeStart !== false && H.volgende ? [ H.volgende ] : [] ).concat( ( a.feiten || [] ).filter( function ( f ) { return f && f.label && f.waarde; } ) ).slice( 0, 3 );
			if ( opKaart.length ) {
				voorbeeld.push( el( 'div', { key: 'sfp-feit', className: 'sfp-held__feit sfp-held__feit--editor' + ( a.afbreken ? ' sfp-held__feit--afbreken' : '' ), 'aria-hidden': 'true' }, opKaart.map( function ( f, i ) {
					return el( 'div', { key: i }, el( 'span', { className: 'is-style-sfp-label' }, f.label ), el( 'strong', null, f.waarde ) );
				} ) ) );
			}
			var deelnemers = ( a.deelnemers || '' ).trim();
			var koppen = ( a.initialen || '' ).split( /[\s,]+/ ).filter( Boolean ).slice( 0, 3 );
			var rondjes = { className: 'sfp-held__koppen' };
			if ( H.portretten && H.portretten[ '--sfp-portretten' ] ) {
				while ( koppen.length < 3 ) {
					koppen.push( '' );
				}
				rondjes[ 'data-portretten' ] = 'illustratief';
				rondjes.style = H.portretten;
			}
			if ( H.cijfer || deelnemers ) {
				voorbeeld.push( el( 'p', { key: 'sfp-bewijs', className: 'sfp-held__bewijs sfp-held__bewijs--editor', 'aria-hidden': 'true' },
					H.cijfer ? el( 'span', { className: 'sfp-held__score' }, el( 'span', { className: 'sfp-held__sterren' }, '\u2605\u2605\u2605\u2605\u2605' ), el( 'span', null, el( 'strong', null, H.cijfer ), ' ' + ( H.opGoogle || '' ) ) ) : null,
					deelnemers ? el( 'span', { className: 'sfp-held__deelnemers' }, koppen.length ? el( 'span', rondjes, koppen.map( function ( k, i ) { return el( 'span', { key: i }, k.slice( 0, 2 ) ); } ) ) : null, el( 'span', null, deelnemers ) ) : null
				) );
			}
		}
		return el( Fragment, null,
			paneel( 'Bovenkant van de pagina', [
				vormkeuze( 'Beeld', a.variant, [ { label: 'Tekst naast beeld', value: 'recht', vorm: 'n:1.2,1' }, { label: 'Beeld over de volle breedte', value: 'breed', vorm: 'o:1' }, { label: 'Wit met feitenkaart', value: 'wit', vorm: 'n:1.2,1', rand: true }, { label: 'Tekst op de foto (home)', value: 'foto', vorm: 'o:1', donker: true }, { label: 'Tekst en foto naast elkaar', value: 'gesplitst', vorm: 'n:1.4,1', donker: true } ], function ( v ) { props.setAttributes( { variant: v } ); } ),
				wit || foto ? null : uitleg( 'Titel, intro, beeld en knoppen typ je in het blok zelf. Op een telefoon valt de intro weg.' ),
				recht ? schakelaar( 'Bewijsregel tonen', !! a.bewijs, function ( v ) { props.setAttributes( { bewijs: v } ); }, 'Google-cijfer en deelnemers onder de knoppen, op een telefoon erboven.' ) : null,
				recht && a.bewijs ? tekstveld( 'Deelnemers', a.deelnemers, function ( v ) { props.setAttributes( { deelnemers: v } ); }, 'Bijvoorbeeld: 2.500+ cursisten in ons netwerk. Leeg: alleen het cijfer.' ) : null,
				recht && a.bewijs ? tekstveld( 'Initialen', a.initialen, function ( v ) { props.setAttributes( { initialen: v } ); }, 'Drie keer twee letters met een spatie ertussen.' ) : null,
				a.anker ? linkNaarBlok( props, function () { return a.anker; } ) : null,
			].concat( witVelden ).concat( fotoVelden ).concat( foto ? [] : [ mobielVeld ] ) ),
			el( 'section', blockProps, el( 'div', inner, inner.children, voorbeeld ) )
		);
	} );

	/* sfp/kolommen */
	var indelingen = [
		{ label: 'Twee gelijk', value: 'twee', vorm: 'n:1,1' },
		{ label: 'Drie gelijk', value: 'drie', vorm: 'n:1,1,1' },
		{ label: 'Tekst en beeld', value: 'tekst-beeld', vorm: 'n:1.2,1' },
		{ label: 'Tekst en boek', value: 'tekst-boek', vorm: 'n:1.4,1' },
		{ label: 'Tekst en boekkaart', value: 'boeking', vorm: 'n:0.9,1.1' },
		{ label: 'Breed en smal', value: 'breed-smal', vorm: 'n:1.2,1' },
		{ label: 'Situaties (2x2)', value: 'situaties', vorm: 'n:1,1' },
		{ label: 'Reviews naast elkaar', value: 'reviews', vorm: 'n:1,1,1' },
		{ label: 'Boek en tekst', value: 'boek', vorm: 'n:0.9,1.4' },
		{ label: 'Inschrijven', value: 'inschrijven', vorm: 'n:1,1.1' },
		{ label: 'Pakketten', value: 'pakketten', vorm: 'n:1,1,1', rand: true },
		{ label: 'Slot: gesprek en formulier', value: 'slot', vorm: 'n:1,1', rand: true },
		{ label: 'Slot kort', value: 'kort', vorm: 'n:1,1' },
	];
	blok( 'sfp/kolommen', function ( props ) {
		var a = props.attributes;
		var blockProps = useBlockProps( { className: 'sfp-kolommen sfp-kolommen--' + a.indeling + ( a.uitlijning ? ' sfp-kolommen--' + a.uitlijning : '' ) + ( 'boeking' === a.indeling ? ' sfp-boekkaart' : '' ) + ( 'reviews' === a.indeling ? ' sfp-reviews-rij' : '' ) + ( 'reviews' === a.indeling && a.carrousel ? ' sfp-reviews-rij--carrousel' : '' ) } );
		var inner = useInnerBlocksProps( blockProps, { orientation: 'horizontal', template: [ [ 'sfp/kolom' ], [ 'sfp/kolom' ] ] } );
		return el( Fragment, null,
			paneel( 'Kolommen', [
				vormkeuze( 'Indeling', a.indeling, indelingen, function ( v ) { props.setAttributes( { indeling: v } ); } ),
				keuze( 'Verticale uitlijning', a.uitlijning || '', [
					{ label: 'Zoals de indeling', value: '' },
					{ label: 'Boven', value: 'boven' },
					{ label: 'Midden', value: 'midden' },
					{ label: 'Onder', value: 'onder' },
					{ label: 'Even hoog', value: 'rekken' },
				], function ( v ) { props.setAttributes( { uitlijning: v } ); } ),
				'tekst-beeld' === a.indeling ? tekstveld( 'Tekst van de uitklaplink', a.meerTekst, function ( v ) { props.setAttributes( { meerTekst: v } ); }, 'Alleen bij een lang verhaal naast een afgerond beeld. Leeg: ' + ( ( window.sfpBlokken && window.sfpBlokken.verhaalMeer ) || 'de tekst van de site' ) + '.' ) : null,
				'reviews' === a.indeling ? schakelaar( 'Carrousel op een telefoon', a.carrousel, function ( v ) { props.setAttributes( { carrousel: v } ); }, 'Op een telefoon veeg je door de reviews; op een tablet staan er twee.' ) : null,
				'kort' === a.indeling ? uitleg( 'Slot kort: links Label, H2, Kernzin, Knoppen (knop en tekstlink met het telefoonnummer) en Wie; rechts één Review, of het LatePoint-boekformulier met de Review links onder de tekst. Op tablet en telefoon onder elkaar.' ) : null,
				'kort' === a.indeling ? null : 'slot' === a.indeling ? uitleg( 'Twee kaarten naast elkaar: links het kennismakingsgesprek (LatePoint en Naam met portret), rechts het korte formulier (SureForms). Op tablet en telefoon onder elkaar.' ) : uitleg( 'Op een telefoon staan de kolommen onder elkaar.' ),
			] ),
			el( 'div', inner )
		);
	}, { __experimentalLabel: overzichtsnaam( 'Kolommen' ) } );

	/* sfp/kolom */
	blok( 'sfp/kolom', function () {
		var blockProps = useBlockProps( { className: 'sfp-kolom' } );
		var inner = useInnerBlocksProps( blockProps, { template: [ [ 'core/paragraph' ] ] } );
		return el( 'div', inner );
	} );

	/* sfp/kaart */
	blok( 'sfp/kaart', function ( props ) {
		var a = props.attributes;
		var klassen = 'sfp-kaart' + ( 'standaard' !== a.variant ? ' sfp-kaart--' + a.variant : '' ) + ( a.ruim ? ' sfp-kaart--ruim' : '' ) + ( a.smal ? ' sfp-kaart--smal' : '' ) + ( a.beeld ? ' sfp-kaart--beeld sfp-kaart--editor-beeld' : '' );
		var blockProps = useBlockProps( { className: klassen } );
		var inner = useInnerBlocksProps( blockProps, { template: [ [ 'core/heading', { level: 3 } ], [ 'core/paragraph' ] ] } );
		return el( Fragment, null,
			paneel( 'Kaart', [
				vormkeuze( 'Vorm', a.variant, [ { label: 'Met accentrand', value: 'standaard', vorm: 'n:1', rand: true }, { label: 'Vlak', value: 'vlak', vorm: 'n:1' }, { label: 'Donker', value: 'donker', vorm: 'n:1', donker: true } ], function ( v ) { props.setAttributes( { variant: v } ); } ),
				schakelaar( 'Ruim', a.ruim, function ( v ) { props.setAttributes( { ruim: v } ); }, 'Meer ruimte rond de inhoud op een groot scherm.' ),
				schakelaar( 'Smal en in het midden', a.smal, function ( v ) { props.setAttributes( { smal: v } ); }, 'Bijvoorbeeld voor een formulier.' ),
				schakelaar( 'Beeld boven', a.beeld, function ( v ) { props.setAttributes( { beeld: v } ); }, 'De eerste afbeelding in de kaart staat bovenaan over de volle breedte (16:9). Op een tablet links naast de tekst.' ),
				el( 'div', { key: 'link', className: 'sfp-linkveld' },
					el( 'span', { className: 'sfp-vormkeuze__label' }, 'De hele kaart gaat naar' ),
					el( be.URLInput, {
						value: a.link || '',
						onChange: function ( v ) { props.setAttributes( { link: v } ); },
						placeholder: 'Zoek een pagina of plak een link',
						__nextHasNoMarginBottom: true,
					} ),
					uitleg( 'Leeg: alleen de links in de kaart zijn klikbaar.' )
				),
			] ),
			el( 'div', inner )
		);
	}, { __experimentalLabel: overzichtsnaam( 'Kaart' ) } );

	/* sfp/stappen en sfp/stap */
	blok( 'sfp/stappen', function ( props ) {
		var a = props.attributes;
		var blockProps = useBlockProps( { className: 'sfp-stappen' + ( 'uitkomsten' === a.vorm ? ' sfp-uitkomsten' : '' ) } );
		var inner = useInnerBlocksProps( blockProps, { allowedBlocks: [ 'sfp/stap' ], template: [ [ 'sfp/stap' ], [ 'sfp/stap' ], [ 'sfp/stap' ] ] } );
		return el( Fragment, null,
			paneel( 'Stappen', [
				vormkeuze( 'Vorm', a.vorm || 'stappen', [ { label: 'Stappen', value: 'stappen', vorm: 'o:1,1,1' }, { label: 'Uitkomsten 01 tot 03', value: 'uitkomsten', vorm: 'o:.3,1' } ], function ( v ) { props.setAttributes( { vorm: v } ); } ),
				'uitkomsten' === a.vorm ? uitleg( 'Per uitkomst een kop (H3) en een alinea. Een review per uitkomst kan erbij (blok Review in de stap).' ) : null,
			] ),
			el( 'ol', inner )
		);
	} );
	blok( 'sfp/stap', function () {
		var blockProps = useBlockProps( { className: 'sfp-stap' } );
		var inner = useInnerBlocksProps( blockProps, { template: [ [ 'core/heading', { level: 3 } ], [ 'core/paragraph' ] ] } );
		return el( 'li', inner );
	} );

	/* sfp/uitklap en sfp/uitklap-regel */
	var uitklapVormen = [
		{ label: 'Grote regels', value: 'groot', vorm: 'o:1,1' },
		{ label: 'Lees meer', value: 'compact', vorm: 'o:1' },
		{ label: 'Kaarten', value: 'kaart', vorm: 'n:1,1' },
		{ label: 'Verhaal', value: 'verhaal', vorm: 'o:.4,1' },
		{ label: 'Programma', value: 'programma', vorm: 'n:1,1', rand: true },
		{ label: 'Vergelijk', value: 'vergelijk', vorm: 'o:1' },
	];
	var uitklapUitleg = {
		groot: 'Elke regel is een brede balk met de titel.',
		compact: 'Eén regel die de rest van de tekst laat zien.',
		kaart: 'Regels als kaarten, met een regel onder de titel.',
		verhaal: 'Een verhaal in een artikel, met een label boven de titel.',
		vergelijk: 'Eén kaart met een tabel die de pakketten vergelijkt. Op een telefoon schuift de tabel in zijn eigen vak.',
		programma: 'Het programma per dag: label Dag n, titel, alinea en vinklijst. Twee of drie dagen staan naast elkaar en gaan samen open; meer dagen staan onder elkaar.',
	};
	blok( 'sfp/uitklap', function ( props ) {
		var a = props.attributes;
		// Programma: twee of drie dagen naast elkaar, anders onder elkaar (gelijk aan de site, sinds 3.50.0).
		var regels = wp.data.useSelect( function ( select ) { return select( 'core/block-editor' ).getBlockCount( props.clientId ); }, [ props.clientId ] );
		var programmaKlas = 'programma' !== a.variant ? '' : ( 2 === regels ? '' : ( 3 === regels ? ' sfp-uitklap--drie' : ' sfp-uitklap--gestapeld' ) );
		var blockProps = useBlockProps( { className: 'sfp-uitklap sfp-uitklap--' + a.variant + ( 'programma' === a.variant || 'vergelijk' === a.variant ? ' sfp-uitklap--kaart' : '' ) + programmaKlas } );
		var inner = useInnerBlocksProps( blockProps, { allowedBlocks: [ 'sfp/uitklap-regel' ], template: [ [ 'sfp/uitklap-regel' ] ] } );
		return el( Fragment, null,
			paneel( 'Uitklap', [
				vormkeuze( 'Vorm', a.variant, uitklapVormen, function ( v ) { props.setAttributes( { variant: v } ); } ),
				uitleg( uitklapUitleg[ a.variant ] || '' ),
				// Een verhaal is één regel: daar doet de schakelaar niets (sinds 3.19.0 alleen bij de andere vormen).
				'verhaal' !== a.variant && 'programma' !== a.variant && 'vergelijk' !== a.variant ? schakelaar( 'Eén regel tegelijk open', a.eenTegelijk, function ( v ) { props.setAttributes( { eenTegelijk: v } ); } ) : null,
			] ),
			el( 'div', inner )
		);
	} );
	blok( 'sfp/uitklap-regel', function ( props ) {
		var a = props.attributes;
		var variant = wp.data.useSelect( function ( select ) {
			var bovenId = select( 'core/block-editor' ).getBlockRootClientId( props.clientId );
			var boven = bovenId ? select( 'core/block-editor' ).getBlock( bovenId ) : null;
			return boven && boven.attributes ? boven.attributes.variant : 'groot';
		}, [ props.clientId ] );
		// Zoals op de site: een dichte regel met de plusknop. Selecteer je de
		// regel of iets erin, dan staat hij open om te typen (sinds 3.16.0).
		var open = wp.data.useSelect( function ( select ) {
			var be2 = select( 'core/block-editor' );
			return be2.isBlockSelected( props.clientId ) || be2.hasSelectedInnerBlock( props.clientId, true );
		}, [ props.clientId ] );
		var blockProps = useBlockProps( { className: 'sfp-uitklap__regel' + ( open ? ' is-open' : '' ) } );
		var inner = useInnerBlocksProps( { className: 'sfp-uitklap__inhoud', hidden: ! open }, { template: [ [ 'core/paragraph' ] ] } );
		// Label en regel onder de titel typ je in het blok, alleen in de vorm die ze toont.
		var metLabel = 'verhaal' === variant || a.label;
		// De regel onder de titel (teaser) kan sinds 3.22.0 in elke vorm.
		var metSub = true;
		var zetTitel = function ( v ) { props.setAttributes( { titel: v } ); };
		var titelVeld = function ( tag ) {
			return el( RichText, { tagName: tag, value: a.titel, placeholder: 'Titel van de regel', allowedFormats: [ 'core/bold', 'core/italic' ], onChange: zetTitel } );
		};
		var labelVeld = el( RichText, { tagName: 'small', className: 'sfp-blok-label', value: a.label, placeholder: 'Label boven de titel, bijvoorbeeld: Een typisch geval', allowedFormats: [], onChange: function ( v ) { props.setAttributes( { label: v } ); } } );
		var subVeld = el( RichText, { tagName: 'span', className: 'sfp-uitklap__sub', value: a.sub, placeholder: 'Regel onder de titel', allowedFormats: [], onChange: function ( v ) { props.setAttributes( { sub: v } ); } } );
		// Dezelfde opbouw als de regel op de site (render_uitklap_regel).
		var kop;
		if ( metLabel ) {
			kop = el( 'span', { className: 'sfp-uitklap__titel' }, labelVeld, titelVeld( 'b' ), subVeld );
		} else if ( metSub ) {
			kop = el( 'span', { className: 'sfp-uitklap__titel' }, titelVeld( 'span' ), subVeld );
		} else {
			kop = titelVeld( 'span' );
		}
		return el( Fragment, null,
			paneel( 'Uitklapregel', [
				linkNaarBlok( props, function () { return a.titel || 'regel'; } ),
				uitleg( 'Een link naar deze regel opent hem.' ),
			] ),
			el( 'div', blockProps,
				el( 'div', { className: 'sfp-uitklap__kop' }, kop ),
				el( 'div', inner )
			)
		);
	} );

	/*
	 * sfp/tabs en sfp/tab. Sinds 3.16.0 zoals op de site: een tabbalk met de
	 * namen, één inhoud tegelijk, en een plus om een tab toe te voegen. Welk
	 * tabblad open staat, onthoudt alleen de editor; het wordt niet bewaard.
	 */
	var TABS_STORE = 'sfp/tabs-editor';
	if ( wp.data.createReduxStore && ! wp.data.select( TABS_STORE ) ) {
		wp.data.register( wp.data.createReduxStore( TABS_STORE, {
			reducer: function ( staat, actie ) {
				staat = staat || {};
				if ( 'ZET' === actie.type ) {
					var nieuw = Object.assign( {}, staat );
					nieuw[ actie.tabs ] = actie.tab;
					return nieuw;
				}
				return staat;
			},
			actions: { zet: function ( tabs, tab ) { return { type: 'ZET', tabs: tabs, tab: tab }; } },
			selectors: { open: function ( staat, tabs ) { return staat[ tabs ] || ''; } },
		} ) );
	}
	function openTab( select, tabsId, tabIds ) {
		var gekozen = select( TABS_STORE ) ? select( TABS_STORE ).open( tabsId ) : '';
		return tabIds.indexOf( gekozen ) >= 0 ? gekozen : ( tabIds[ 0 ] || '' );
	}
	blok( 'sfp/tabs', function ( props ) {
		var a = props.attributes;
		var stand = wp.data.useSelect( function ( select ) {
			var tabs = select( 'core/block-editor' ).getBlocks( props.clientId ).filter( function ( b ) { return 'sfp/tab' === b.name; } );
			var ids = tabs.map( function ( b ) { return b.clientId; } );
			return { tabs: tabs.map( function ( b ) { return { id: b.clientId, titel: b.attributes.titel || '' }; } ), open: openTab( select, props.clientId, ids ) };
		}, [ props.clientId ] );
		var zet = function ( id ) { wp.data.dispatch( TABS_STORE ).zet( props.clientId, id ); };
		var voegToe = function () {
			// Portfolio (3.53.0): een lege tab krijgt het sjabloon van een opdrachtgever.
			var nieuw = 'portfolio' === a.vorm ? wp.blocks.createBlock( 'sfp/tab' ) : wp.blocks.createBlock( 'sfp/tab', {}, [ wp.blocks.createBlock( 'core/paragraph', { className: 'is-style-sfp-groot' } ), wp.blocks.createBlock( 'core/paragraph' ) ] );
			wp.data.dispatch( 'core/block-editor' ).insertBlock( nieuw, stand.tabs.length, props.clientId );
			zet( nieuw.clientId );
		};
		var blockProps = useBlockProps( { className: 'sfp-tabs' + ( 'kaart' === a.vorm ? ' sfp-tabs--kaart' : '' ) + ( 'portfolio' === a.vorm ? ' sfp-tabs--portfolio sfp-editor-portfolio' : '' ) + ( a.variant ? ' sfp-tabs--variant' : '' ) } );
		var inner = useInnerBlocksProps( { className: 'sfp-editor-tabpanelen' }, { allowedBlocks: [ 'sfp/tab' ], template: [ [ 'sfp/tab' ], [ 'sfp/tab' ] ], renderAppender: false } );
		var balk = el( 'div', { className: 'sfp-tablijst', role: 'tablist', 'aria-label': a.label || undefined },
			stand.tabs.map( function ( tab ) {
				var actief = tab.id === stand.open;
				return el( 'div', {
					key: tab.id,
					role: 'tab',
					'aria-selected': actief ? 'true' : 'false',
					tabIndex: actief ? undefined : 0,
					onClick: actief ? undefined : function () { zet( tab.id ); },
					onKeyDown: actief ? undefined : function ( e ) { if ( 'Enter' === e.key || ' ' === e.key ) { e.preventDefault(); zet( tab.id ); } },
				},
					// De naam typ je in het open tabblad zelf.
					actief ? el( RichText, {
						tagName: 'span',
						value: tab.titel,
						placeholder: 'portfolio' === a.vorm ? 'Naam van de opdrachtgever' : 'Naam van het tabblad',
						allowedFormats: [],
						onChange: function ( v ) { wp.data.dispatch( 'core/block-editor' ).updateBlockAttributes( tab.id, { titel: v } ); },
					} ) : el( 'span', { dangerouslySetInnerHTML: { __html: tab.titel || 'Naam van het tabblad' } } )
				);
			} ),
			el( 'button', { type: 'button', className: 'sfp-editor-tabplus', onClick: voegToe, 'aria-label': 'Tabblad toevoegen', title: 'Tabblad toevoegen' }, '+' )
		);
		return el( Fragment, null,
			paneel( 'Tabs', [
				vormkeuze( 'Vorm', a.vorm || '', [ { label: 'Gecentreerd', value: '', vorm: 'o:1' }, { label: 'Als kaart met icoon', value: 'kaart', vorm: 'n:1.6,.4', rand: true }, { label: 'Portfolio met logo\'s', value: 'portfolio', vorm: 'n:1.15,1', rand: true } ], function ( v ) { props.setAttributes( { vorm: v } ); } ),
				'kaart' === a.vorm ? uitleg( 'Links uitgelijnd in een witte kaart. Per tab een kop (H3), tekst en rechts een icoon: kies het icoon in de zijbalk van de tab.' ) : null,
				'portfolio' === a.vorm ? uitleg( 'Per opdrachtgever een tab: de naam typ je in de tabbalk, het logo kies je in de zijbalk van de tab. De naam staat op de site als label boven de kop. Foto en Review staan rechts, de rest links. Op een telefoon veeg je door de logo\'s.' ) : null,
				'portfolio' === a.vorm ? tekstveld( 'Tekstlink onder elk paneel', a.actieTekst, function ( v ) { props.setAttributes( { actieTekst: v } ); }, 'Bijvoorbeeld: Plan een adviesgesprek. Leeg: geen tekstlink.' ) : null,
				'portfolio' === a.vorm ? tekstveld( 'Doel van de tekstlink', a.actieDoel, function ( v ) { props.setAttributes( { actieDoel: v } ); }, 'Een anker (#adviesgesprek), een pad op de site (/incompany/calculator/) of een paginanummer.' ) : null,
				tekstveld( 'Naam voor schermlezers', a.label, function ( v ) { props.setAttributes( { label: v } ); }, 'Wordt voorgelezen, niet getoond. Bijvoorbeeld: Drie bronnen van overtuiging.' ),
				'portfolio' === a.vorm ? null : schakelaar( 'Volgt de variantkeuze', !! a.variant, function ( v ) { props.setAttributes( { variant: v } ); }, 'Op een trainingspagina met een prijs per aantal dagen: de keuze 1, 2 of 3 dagen bij de groepskaarten opent de tab met dat aantal dagen in de titel, bijvoorbeeld 3 dagen.' ),
				uitleg( 'Klik op een tab om die inhoud te bewerken. De plus in de balk voegt een tab toe.' ),
			] ),
			el( 'div', blockProps, balk, el( 'div', inner ) )
		);
	} );
	blok( 'sfp/tab', function ( props ) {
		var zicht = wp.data.useSelect( function ( select ) {
			var be2 = select( 'core/block-editor' );
			var tabsId = be2.getBlockRootClientId( props.clientId );
			var ids = tabsId ? be2.getBlockOrder( tabsId ) : [];
			var gekozen = be2.isBlockSelected( props.clientId ) || be2.hasSelectedInnerBlock( props.clientId, true );
			return { tabsId: tabsId, open: openTab( select, tabsId, ids ) === props.clientId, gekozen: gekozen };
		}, [ props.clientId ] );
		// Kies je iets in een ander tabblad (bijvoorbeeld via de lijstweergave), dan gaat dat open.
		wp.element.useEffect( function () {
			if ( zicht.gekozen && ! zicht.open && zicht.tabsId ) {
				wp.data.dispatch( TABS_STORE ).zet( zicht.tabsId, props.clientId );
			}
		}, [ zicht.gekozen, zicht.open, zicht.tabsId ] );
		var ouderVorm = wp.data.useSelect( function ( select ) {
			var be2 = select( 'core/block-editor' );
			var ouder = be2.getBlockRootClientId( props.clientId );
			return ouder ? ( be2.getBlockAttributes( ouder ) || {} ).vorm || '' : '';
		}, [ props.clientId ] );
		var kaartVorm = 'kaart' === ouderVorm;
		// Een tabblad als kaart (Over) is een UX-element: een kop erin wordt Kop in kader (sinds 3.70.0).
		kaderZonderKoppen( props.clientId, ! kaartVorm );
		var portfolioVorm = 'portfolio' === ouderVorm;
		var logo = wp.data.useSelect( function ( select ) { return props.attributes.logoId ? select( 'core' ).getMedia( props.attributes.logoId ) : null; }, [ props.attributes.logoId ] );
		var icoon = wp.data.useSelect( function ( select ) { return props.attributes.icoonId ? select( 'core' ).getMedia( props.attributes.icoonId ) : null; }, [ props.attributes.icoonId ] );
		var blockProps = useBlockProps( { className: 'sfp-tabpaneel', role: 'tabpanel', hidden: ! zicht.open } );
		var lijstKolom = function ( label ) {
			return [ 'sfp/kolom', {}, [ [ 'core/paragraph', { className: 'is-style-sfp-label', content: label } ], [ 'sfp/lijst', { stijl: 'vink' }, [ [ 'core/list', {}, [ [ 'core/list-item', { placeholder: 'Typ een punt' } ] ] ] ] ] ] ];
		};
		// Portfolio (3.53.0, I1): kop, twee lijsten, foto en review.
		var sjabloon = portfolioVorm ? [
			[ 'core/heading', { level: 3, placeholder: 'Wat we voor deze opdrachtgever doen' } ],
			[ 'sfp/kolommen', { indeling: 'twee' }, [ lijstKolom( 'De opdracht' ), lijstKolom( 'De opbrengst' ) ] ],
			[ 'core/image', { sizeSlug: 'large' } ],
			[ 'sfp/review' ],
		] : kaartVorm ? [ [ 'core/paragraph', { className: 'is-style-sfp-kaderkop' } ], [ 'core/paragraph' ] ] : [ [ 'core/paragraph', { className: 'is-style-sfp-groot' } ], [ 'core/paragraph' ] ];
		// Als kaart (3.51.0): tekst links en het icoon rechts in het canvas, zoals op de site.
		var inner = useInnerBlocksProps( kaartVorm ? { className: 'sfp-tabpaneel__tekst' } : blockProps, { template: sjabloon } );
		var vastIcoon = ! props.attributes.icoonId && props.attributes.icoon ? ( window.sfpIconen || [] ).filter( function ( ic ) { return ic.id === props.attributes.icoon; } )[ 0 ] : null;
		var canvasIcoon = ! kaartVorm ? null : ( icoon && icoon.source_url
			? el( 'span', { className: 'sfp-tabpaneel__icoon', 'aria-hidden': true }, el( 'img', { src: icoon.source_url, alt: '', width: 96, height: 96 } ) )
			: ( vastIcoon && vastIcoon.url ? el( 'span', { className: 'sfp-tabpaneel__icoon', 'aria-hidden': true }, el( 'i', { style: { '--sfp-icoon': 'url("' + vastIcoon.url + '")' } } ) ) : null ) );
		var MediaUploadT = be.MediaUpload;
		var logoPaneel = portfolioVorm && MediaUploadT ? paneel( 'Logo', [
			logo && logo.source_url ? el( 'img', { key: 'v', src: logo.source_url, alt: '', style: { display: 'block', maxWidth: '160px', height: '48px', objectFit: 'contain', marginBottom: '12px' } } ) : null,
			el( MediaUploadT, {
				key: 'k',
				onSelect: function ( m ) { props.setAttributes( { logoId: m.id || 0 } ); },
				allowedTypes: [ 'image' ],
				value: props.attributes.logoId,
				render: function ( o ) { return el( c.Button, { variant: 'secondary', onClick: o.open }, props.attributes.logoId ? 'Ander logo' : 'Kies een logo' ); },
			} ),
			props.attributes.logoId ? el( c.Button, { key: 'w', variant: 'link', isDestructive: true, onClick: function () { props.setAttributes( { logoId: 0 } ); } }, 'Geen logo' ) : null,
			uitleg( 'Het logo staat in de tabbalk: grijs, en in kleur als de tab open staat. De alt-tekst maakt de plugin: de naam met (logo). Zonder logo staat de naam in de balk.' ),
		] ) : null;
		// Anker (3.73.0): een link of de knop onderaan naar #anker opent deze tab.
		var ankerPaneel = portfolioVorm ? null : paneel( 'Link naar deze tab', [
			tekstveld( 'Anker', props.attributes.anker, function ( v ) { props.setAttributes( { anker: ankerInvoer( v ) } ); }, 'Bijvoorbeeld: orientatiegesprek. Een link naar #orientatiegesprek, of de knop onderaan met dat anker, opent deze tab. Elk anker maar een keer per pagina.' ),
			props.attributes.anker && gebruikteAnkersBehalve( props.clientId )[ props.attributes.anker ] ? el( 'span', { key: 'dubbel', className: 'sfp-blokmelding' }, 'Dit anker staat al op een ander blok van deze pagina. Kies een ander.' ) : null,
			linkNaarBlok( props, function () { var t = wp.data.select( 'core/block-editor' ).getBlockAttributes( props.clientId ); return ( t && t.titel ) || 'tab'; } ),
		] );
		// Sinds 3.92.0: kop en kernzin van de boekingskaart als deze tab open staat.
		var boekingPaneel = portfolioVorm || kaartVorm ? null : paneel( 'Kop en kernzin in de boekingskaart', [
			tekstveld( 'Kop', props.attributes.kop, function ( v ) { props.setAttributes( { kop: v } ); } ),
			tekstveld( 'Kernzin', props.attributes.kernzin, function ( v ) { props.setAttributes( { kernzin: v } ); } ),
			uitleg( 'Alleen in een Kolommen met indeling Boeking: als deze tab open staat, toont de linkerkolom deze kop en kernzin. Leeg bij anker offerte of adviesgesprek: de tekst uit SFP Beheer, Teksten. Leeg bij een ander anker: de kop en kernzin van de pagina blijven staan.' ),
		] );
		return el( Fragment, null,
			logoPaneel,
			ankerPaneel,
			boekingPaneel,
			kaartVorm && MediaUploadT ? paneel( 'Icoon', [
				icoon && icoon.source_url ? el( 'img', { key: 'v', src: icoon.source_url, alt: '', style: { display: 'block', width: '72px', height: '72px', objectFit: 'contain', marginBottom: '12px' } } ) : null,
				props.attributes.icoonId ? null : el( 'div', { key: 'set', className: 'sfp-iconenkeuze', role: 'radiogroup', 'aria-label': 'Icoon uit de vaste set', style: { display: 'grid', gridTemplateColumns: 'repeat(6, 1fr)', gap: '6px', marginBottom: '12px' } },
					[ { id: '', label: 'Geen', url: '' } ].concat( window.sfpIconen || [] ).map( function ( ic ) {
						var gekozen = ( props.attributes.icoon || '' ) === ic.id;
						return el( c.Button, { key: ic.id || 'geen', role: 'radio', 'aria-checked': gekozen, label: ic.label, showTooltip: true, variant: gekozen ? 'primary' : 'secondary', style: { height: '40px', justifyContent: 'center', padding: 0 }, onClick: function () { props.setAttributes( { icoon: ic.id } ); } },
							ic.url ? el( 'i', { 'aria-hidden': true, style: { display: 'block', width: '22px', height: '22px', background: 'currentColor', WebkitMask: 'url("' + ic.url + '") center/contain no-repeat', mask: 'url("' + ic.url + '") center/contain no-repeat' } } ) : el( 'span', { style: { fontSize: '11px' } }, 'Geen' ) );
					} )
				),
				el( MediaUploadT, {
					key: 'k',
					onSelect: function ( m ) { props.setAttributes( { icoonId: m.id || 0 } ); },
					allowedTypes: [ 'image' ],
					value: props.attributes.icoonId,
					render: function ( o ) { return el( c.Button, { variant: 'secondary', onClick: o.open }, props.attributes.icoonId ? 'Ander icoon' : 'Kies een icoon' ); },
				} ),
				props.attributes.icoonId ? el( c.Button, { key: 'w', variant: 'link', isDestructive: true, onClick: function () { props.setAttributes( { icoonId: 0 } ); } }, 'Geen icoon' ) : null,
				uitleg( 'Kies een icoon uit de set, of een afbeelding uit de media (die gaat voor). Een afbeelding uit de media staat er in zijn eigen kleuren; een icoon uit de set krijgt de secundaire kleur van de site. Niet op een telefoon.' ),
			] ) : null,
			kaartVorm ? el( 'div', blockProps, el( 'div', inner ), canvasIcoon ) : el( 'div', inner )
		);
	} );

	/* sfp/lijst */
	blok( 'sfp/lijst', function ( props ) {
		var a = props.attributes;
		var blockProps = useBlockProps( { className: 'sfp-lijst sfp-lijst--' + a.stijl + ( a.rij ? ' sfp-lijst--rij' : '' ) } );
		var inner = useInnerBlocksProps( blockProps, { allowedBlocks: [ 'core/list' ], template: [ [ 'core/list' ] ], templateLock: 'insert' } );
		return el( Fragment, null,
			paneel( 'Lijst', [
				schakelaar( 'Vakjes naast elkaar', !! a.rij, function ( v ) { props.setAttributes( { rij: v } ); }, 'Elk punt als vakje, even hoog, op een rij. Bijvoorbeeld voor Inbegrepen, met een Label erboven.' ),
				keuze( 'Teken voor elk punt', a.stijl, [ { label: 'Vink', value: 'vink' }, { label: 'Kruis', value: 'kruis' }, { label: 'Nummers', value: 'nummers' }, { label: 'Regels', value: 'regels' }, { label: 'Letters', value: 'letters' } ], function ( v ) { props.setAttributes( { stijl: v } ); }, 'letters' === a.stijl ? 'Begin elk punt met een vette letter.' : undefined ),
			] ),
			el( 'div', inner )
		);
	} );

	/* sfp/faq en sfp/faq-vraag */
	blok( 'sfp/faq', function () {
		var blockProps = useBlockProps( { className: 'sfp-faq' } );
		var inner = useInnerBlocksProps( blockProps, { allowedBlocks: [ 'sfp/faq-vraag' ], template: [ [ 'sfp/faq-vraag' ] ] } );
		return el( 'div', inner );
	} );
	blok( 'sfp/faq-vraag', function ( props ) {
		var a = props.attributes;
		var blockProps = useBlockProps( { className: 'sfp-faq__vraag sfp-editor-vraag' } );
		var inner = useInnerBlocksProps( { className: 'sfp-faq__antwoord' }, { template: [ [ 'core/paragraph' ] ] } );
		return el( 'div', blockProps,
			el( RichText, { tagName: 'div', className: 'sfp-editor-vraagtekst', value: a.vraag, placeholder: 'Vraag', allowedFormats: [], onChange: function ( v ) { props.setAttributes( { vraag: v } ); }, style: { padding: '18px 22px' } } ),
			el( 'div', inner )
		);
	} );

	/* =====================================================================
	 * Artikelblokken (sinds 2.12.0)
	 * ================================================================== */

	var teksten = ( window.sfpBlokken && window.sfpBlokken.teksten ) || {};
	function t( sleutel, terugval ) {
		return teksten[ sleutel ] || terugval;
	}

	/* sfp/samenvatting */
	var SAMENVATTING_PUNTEN = 4;
	var SAMENVATTING_TEKENS = 70;
	blok( 'sfp/samenvatting', function ( props ) {
		var a = props.attributes;
		var punten = wp.data.useSelect( function ( select ) {
			var lijst = select( 'core/block-editor' ).getBlocks( props.clientId ).filter( function ( b ) { return 'core/list' === b.name; } )[ 0 ];
			return lijst ? lijst.innerBlocks.map( function ( li ) { return tekens( li.attributes.content ); } ) : [];
		}, [ props.clientId ] );
		var gevuld = punten.filter( function ( n ) { return n > 0; } );
		var langste = gevuld.length ? Math.max.apply( null, gevuld ) : 0;
		var teVeel = gevuld.length > SAMENVATTING_PUNTEN;
		var teLang = langste > SAMENVATTING_TEKENS;
		var blockProps = useBlockProps( { className: 'sfp-samenvatting' } );
		var inner = useInnerBlocksProps( {}, { allowedBlocks: [ 'core/list' ], template: [ [ 'core/list' ] ], templateLock: 'insert' } );
		return el( Fragment, null,
			paneel( 'Samenvatting', [
				uitleg( 'De deelkaart gebruikt de artikeltitel en de punten uit dit blok. Het label staat alleen boven de lijst in het artikel.' ),
			] ),
			el( 'aside', blockProps,
				el( 'div', { className: 'sfp-samenvatting__kop' }, el( RichText, { tagName: 'span', className: 'sfp-blok-label', value: a.label, placeholder: t( 'samenvatting', 'What you need to know' ), allowedFormats: [], onChange: function ( v ) { props.setAttributes( { label: v } ); } } ) ),
				el( 'div', inner ),
				teller( gevuld.length + ' van ' + SAMENVATTING_PUNTEN + ' punten · langste punt ' + langste + ' van ' + SAMENVATTING_TEKENS + ' tekens' + ( teVeel ? ' · te veel punten' : '' ) + ( teLang ? ' · een punt is te lang' : '' ), teVeel || teLang )
			)
		);
	} );

	/* sfp/kader */
	var kaderSoorten = [
		{ label: 'Wist je dat', value: 'wist-je-dat' },
		{ label: 'Kanttekening', value: 'kanttekening' },
		{ label: 'Grondslag', value: 'grondslag' },
		{ label: 'Reflectievraag', value: 'reflectievraag' },
		{ label: 'Checklist', value: 'checklist' },
		{ label: 'Eigen label of geen', value: 'vrij' },
	];
	/*
	 * Een kader is een UX-element, geen hoofdstuk (sinds 3.69.0): een kop erin
	 * wordt een alinea met de stijl Kop in kader (opmaak van een H3), zodat
	 * de koppenstructuur van het artikel klopt. Geldt ook voor geplakte koppen
	 * en voor bestaande kaders zodra de editor ze opent.
	 */
	function kaderZonderKoppen( clientId, uit ) {
		var ids = wp.data.useSelect( function ( select ) {
			return uit ? '' : ( select( 'core/block-editor' ).getBlocks( clientId ) || [] ).filter( function ( b ) { return 'core/heading' === b.name; } ).map( function ( b ) { return b.clientId; } ).join( ',' );
		}, [ clientId, uit ] );
		wp.element.useEffect( function () {
			if ( ! ids ) {
				return;
			}
			var bewerker = wp.data.select( 'core/block-editor' );
			ids.split( ',' ).forEach( function ( id ) {
				var kop = bewerker.getBlock( id );
				if ( ! kop ) {
					return;
				}
				var klassen = ( kop.attributes.className || '' ).split( /\s+/ ).filter( function ( k ) { return k && 0 !== k.indexOf( 'is-style-' ); } );
				klassen.push( 'is-style-sfp-kaderkop' );
				wp.data.dispatch( 'core/block-editor' ).replaceBlock( id, wp.blocks.createBlock( 'core/paragraph', { content: kop.attributes.content, className: klassen.join( ' ' ), anchor: kop.attributes.anchor } ) );
			} );
		}, [ ids ] );
	}

	blok( 'sfp/kader', function ( props ) {
		var a = props.attributes;
		var blockProps = useBlockProps( { className: 'sfp-kader sfp-kader--' + a.soort } );
		var inner = useInnerBlocksProps( {}, { template: 'checklist' === a.soort ? [ [ 'core/list' ] ] : [ [ 'core/paragraph' ] ] } );
		var standaard = 'vrij' === a.soort ? 'Eigen label (leeg: geen label)' : t( 'kader_' + a.soort, '' );
		kaderZonderKoppen( props.clientId );
		return el( Fragment, null,
			paneel( 'Kader', [
				keuze( 'Soort', a.soort, kaderSoorten, function ( v ) { props.setAttributes( { soort: v } ); }, 'Alle soorten hebben dezelfde rustige vorm; alleen het label verschilt.' ),
				linkNaarBlok( props, function () { return a.label || standaard || 'kader'; } ),
			] ),
			el( 'aside', blockProps,
				el( RichText, { tagName: 'span', className: 'sfp-blok-label', value: a.label, placeholder: standaard, allowedFormats: [], onChange: function ( v ) { props.setAttributes( { label: v } ); } } ),
				el( 'div', inner )
			)
		);
	} );

	/* sfp/citaat */
	blok( 'sfp/citaat', function ( props ) {
		var a = props.attributes;
		var blockProps = useBlockProps( { className: 'sfp-citaat' } );
		var inner = useInnerBlocksProps( {}, { allowedBlocks: [ 'core/paragraph' ], template: [ [ 'core/paragraph' ] ] } );
		return el( Fragment, null,
			paneel( 'Citaat', [
				schakelaar( 'Foto van de auteur bij het bijschrift', a.portret, function ( v ) { props.setAttributes( { portret: v } ); } ),
				uitleg( 'Voor een anekdote uit eigen praktijk. Het bijschrift zegt van wie en waarover.' ),
			] ),
			el( 'div', blockProps,
				el( 'span', { className: 'sfp-citaat__icoon', 'aria-hidden': 'true' }, el( 'svg', { viewBox: '0 0 24 24' }, el( 'path', { fill: 'currentColor', d: 'M4.5 16.5c0-3.6 1.9-6.3 5.3-7.9l.8 1.3c-2 1-3.1 2.3-3.4 3.8.3-.1.6-.1.9-.1 1.6 0 2.8 1.2 2.8 2.8S9.7 19.2 8 19.2c-2.1 0-3.5-1.1-3.5-2.7zm9.2 0c0-3.6 1.9-6.3 5.3-7.9l.8 1.3c-2 1-3.1 2.3-3.4 3.8.3-.1.6-.1.9-.1 1.6 0 2.8 1.2 2.8 2.8s-1.2 2.8-2.9 2.8c-2.1 0-3.5-1.1-3.5-2.7z' } ) ) ),
				el( 'blockquote', inner ),
				el( 'footer', null, el( RichText, { tagName: 'span', value: a.bijschrift, placeholder: 'Bijschrift: van wie en waarover', allowedFormats: [ 'core/bold', 'core/italic' ], onChange: function ( v ) { props.setAttributes( { bijschrift: v } ); } } ) )
			)
		);
	} );

	/* sfp/inzicht */
	var INZICHT_TEKENS = 90;
	blok( 'sfp/inzicht', function ( props ) {
		var a = props.attributes;
		var n = tekens( a.tekst );
		var blockProps = useBlockProps( { className: 'sfp-inzicht' } );
		return el( Fragment, null,
			paneel( 'Inzicht', [
				uitleg( 'Eén kernzin. Zet het woord dat moet opvallen cursief: dat krijgt de accentkleur. Het eerste inzicht wordt het beeld om dit artikel te delen.' ),
			] ),
			el( 'figure', blockProps,
				el( 'div', { className: 'sfp-deelkaart sfp-deelkaart--liggend' },
					el( RichText, { tagName: 'span', className: 'sfp-deelkaart__label', value: a.label, placeholder: t( 'inzicht', 'Insight' ), allowedFormats: [], onChange: function ( v ) { props.setAttributes( { label: v } ); } } ),
					el( RichText, { tagName: 'p', className: 'sfp-deelkaart__tekst', value: a.tekst, placeholder: 'De kernzin', allowedFormats: [ 'core/italic' ], onChange: function ( v ) { props.setAttributes( { tekst: v } ); } } ),
					el( 'span', { className: 'sfp-deelkaart__voet' }, '' )
				),
				teller( n + ' van ' + INZICHT_TEKENS + ' tekens' + ( n > INZICHT_TEKENS ? ' · te lang' : '' ), n > INZICHT_TEKENS )
			)
		);
	} );

	/* sfp/definitie en sfp/in-een-talk: alleen bij een begrip in de blokkenlijst (ontwerpregel 4). */
	var bijBegrip = 'begrippen' === window.typenow || ( document.body && document.body.classList.contains( 'post-type-begrippen' ) );
	function blokBegrip( naam, edit ) {
		var bestaand = wp.blocks.getBlockType( naam );
		if ( bestaand ) {
			wp.blocks.unregisterBlockType( naam );
		}
		wp.blocks.registerBlockType( naam, {
			apiVersion: 3,
			edit: edit,
			save: function () { return null; },
			supports: { html: false, className: true, customClassName: true, inserter: bijBegrip },
		} );
	}
	var DEFINITIE_TEKENS = 160;
	function woorden( html ) {
		var d = document.createElement( 'div' );
		d.innerHTML = html && html.toString ? html.toString() : String( html || '' );
		var t = ( d.textContent || '' ).trim();
		return t ? t.split( /\s+/ ).length : 0;
	}
	blokBegrip( 'sfp/definitie', function ( props ) {
		var a = props.attributes;
		var zet = function ( sleutel ) { return function ( v ) { var n = {}; n[ sleutel ] = v; props.setAttributes( n ); }; };
		var n = tekens( a.zin );
		var w = woorden( a.zin );
		var teLang = n > DEFINITIE_TEKENS || w > 30;
		var titel = wp.data.select( 'core/editor' ) ? ( wp.data.select( 'core/editor' ).getEditedPostAttribute( 'title' ) || '' ) : '';
		var begin = titel && a.zin ? ( function () { var d = document.createElement( 'div' ); d.innerHTML = a.zin; return ( d.textContent || '' ).trim().toLowerCase().replace( /^(the|a|an|de|het|een)\s+/, '' ).indexOf( titel.trim().toLowerCase() ) === 0; } )() : true;
		var stand = useStand();
		var begrip = ( stand && stand.begrip ) || null;
		var blockProps = useBlockProps( { className: 'sfp-editor-definitie' + ( begrip && begrip.promo ? ' sfp-editor-definitie--promo' : '' ) } );
		var vak = function ( sleutel, label, hint ) {
			return el( 'div', { key: sleutel },
				el( 'dt', null, label ),
				el( 'dd', null,
					el( RichText, { tagName: 'span', value: a[ sleutel ], placeholder: hint, allowedFormats: [ 'core/italic', 'core/bold' ], onChange: zet( sleutel ) } ),
					el( RichText, { tagName: 'small', value: a[ sleutel + '2' ], placeholder: 'Tweede regel (mag leeg)', allowedFormats: [ 'core/italic' ], onChange: zet( sleutel + '2' ) } )
				)
			);
		};
		return el( Fragment, null,
			paneel( 'Definitie', [
				uitleg( 'Eén zin die met de term begint, 15 tot 30 woorden en hoogstens 160 tekens. Deze zin staat ook in de begrippenlijst, als tooltip in artikelen en in de gegevens voor Google. Een leeg feitenvak verschijnt niet.' ),
			] ),
			el( 'div', blockProps,
				// Dezelfde kaart als op de site (sinds 3.16.0). Makersregel en
				// promokaart maakt de site zelf: hier als Komt vanzelf.
				el( 'div', { className: 'sfp-definitie' },
					el( 'div', { className: 'sfp-definitie__maker sfp-editor-vanzelfband', contentEditable: false, 'aria-hidden': 'true' },
						el( 'span', { className: 'sfp-vanzelf__label' }, 'Komt vanzelf' ),
						begrip && begrip.maker
							? el( 'div', { dangerouslySetInnerHTML: { __html: begrip.maker } } )
							: el( 'p', { className: 'sfp-editor-uitleg' }, 'Maker, datum, leestijd, Fact-checked en de bronnen.' )
					),
					el( 'span', { className: 'sfp-blok-label' }, t( 'definitie', 'Definition' ) ),
					el( RichText, { tagName: 'p', className: 'sfp-definitie__zin', value: a.zin, placeholder: ( titel || 'De term' ) + ' is ...', allowedFormats: [ 'core/italic', 'core/bold' ], onChange: zet( 'zin' ) } ),
					teller( w + ' woorden · ' + n + ' van ' + DEFINITIE_TEKENS + ' tekens' + ( teLang ? ' · te lang' : '' ) + ( ! begin ? ' · begint niet met de term' : '' ), teLang || ! begin ),
					el( RichText, { tagName: 'p', className: 'sfp-definitie__uitleg', value: a.uitleg, placeholder: 'Uitleg in hoogstens twee zinnen', allowedFormats: [ 'core/italic', 'core/bold', 'core/link' ], onChange: zet( 'uitleg' ) } ),
					el( 'dl', { className: 'sfp-definitie__feiten' },
						vak( 'ook', t( 'ook_wel', 'Also called' ), 'Andere naam' ),
						vak( 'herkomst', t( 'herkomst', 'Origin' ), 'Herkomst van het woord' ),
						vak( 'eerst', t( 'eerst_beschreven', 'First described' ), 'Wie, waar' ),
						vak( 'deel', t( 'deel_van', 'Part of' ), 'Waar het bij hoort' )
					)
				),
				begrip && begrip.promo ? el( 'aside', { className: 'sfp-vanzelf sfp-artikel sfp-editor-promo', contentEditable: false, 'aria-hidden': 'true' },
					el( 'span', { className: 'sfp-vanzelf__label' }, 'Komt vanzelf' ),
					el( 'div', { dangerouslySetInnerHTML: { __html: begrip.promo } } )
				) : null
			)
		);
	} );

	/**
	 * Wat het paneel Deze pagina over dit bericht weet (de stand van de laatste
	 * keer opslaan). Blokken die later in beeld komen, krijgen hem ook.
	 *
	 * @since 3.16.0
	 */
	function useStand() {
		var st = useState( window.sfpEditorStand || null );
		wp.element.useEffect( function () {
			var luister = function ( e ) { st[ 1 ]( ( e && e.detail ) || null ); };
			window.addEventListener( 'sfp-editor-stand', luister );
			return function () { window.removeEventListener( 'sfp-editor-stand', luister ); };
		}, [] );
		return st[ 0 ];
	}
	blokBegrip( 'sfp/in-een-talk', function ( props ) {
		var a = props.attributes;
		var blockProps = useBlockProps( { className: 'sfp-in-talk' } );
		return el( Fragment, null,
			paneel( 'In een presentatie', [ uitleg( 'Eén voorbeeldzin uit een echte presentatie en één regel uitleg. Hoogstens één per begrip.' ) ] ),
			el( 'aside', blockProps,
				el( 'span', { className: 'sfp-blok-label' }, t( 'in_een_talk', 'In a talk' ) ),
				el( RichText, { tagName: 'p', className: 'sfp-in-talk__zin', value: a.zin, placeholder: 'De voorbeeldzin', allowedFormats: [ 'core/italic' ], onChange: function ( v ) { props.setAttributes( { zin: v } ); } } ),
				el( RichText, { tagName: 'p', value: a.uitleg, placeholder: 'Eén regel uitleg', allowedFormats: [ 'core/italic' ], onChange: function ( v ) { props.setAttributes( { uitleg: v } ); } } )
			)
		);
	} );

	/* sfp/begrip-check en sfp/begrip-vraag (sinds 3.7.1) */
	( function () {
		[ 'sfp/begrip-check', 'sfp/begrip-vraag' ].forEach( function ( naam ) {
			if ( wp.blocks.getBlockType( naam ) ) { wp.blocks.unregisterBlockType( naam ); }
		} );
		wp.blocks.registerBlockType( 'sfp/begrip-check', {
			apiVersion: 3,
			supports: { html: false, className: true, customClassName: true, inserter: bijBegrip },
			edit: function ( props ) {
				var aantal = wp.data.useSelect( function ( select ) { return select( 'core/block-editor' ).getBlockCount( props.clientId ); }, [ props.clientId ] );
				var blockProps = useBlockProps( { className: 'sfp-check' } );
				var inner = useInnerBlocksProps( {}, { allowedBlocks: [ 'sfp/begrip-vraag' ], template: [ [ 'sfp/begrip-vraag' ] ], renderAppender: aantal < 3 ? InnerBlocks.ButtonBlockAppender : false } );
				return el( Fragment, null,
					paneel( 'Check je begrip', [ uitleg( 'Eén tot drie vragen over dit begrip. De lezer kiest een antwoord en ziet direct of het klopt, met jouw uitleg. Gebruik het bij termen die vaak verkeerd begrepen worden. Niets wordt bewaard.' ) ] ),
					el( 'aside', blockProps,
						el( 'span', { className: 'sfp-blok-label' }, t( 'check', 'Check your understanding' ) ),
						el( 'div', inner ),
						aantal > 3 ? el( 'span', { className: 'sfp-blokmelding' }, 'Hoogstens drie vragen; de rest verschijnt niet.' ) : null
					)
				);
			},
			save: opslaan,
		} );
		wp.blocks.registerBlockType( 'sfp/begrip-vraag', {
			apiVersion: 3,
			parent: [ 'sfp/begrip-check' ],
			supports: { html: false },
			edit: function ( props ) {
				var a = props.attributes;
				var blockProps = useBlockProps( { className: 'sfp-editor-vlak sfp-check__vraag' } );
				function optie( nr ) {
					var sleutel = 'optie' + nr;
					return el( 'div', { key: sleutel, className: 'sfp-editor-check__optie', style: { display: 'flex', gap: '8px', alignItems: 'center' } },
						el( 'input', { type: 'radio', checked: a.juist === nr, title: 'Dit is het juiste antwoord', onChange: function () { props.setAttributes( { juist: nr } ); } } ),
						el( RichText, { tagName: 'span', value: a[ sleutel ], placeholder: 'Antwoord ' + nr, allowedFormats: [], onChange: function ( v ) { var n = {}; n[ sleutel ] = v; props.setAttributes( n ); }, style: { flex: '1' } } )
					);
				}
				var ingevuld = [ a.optie1, a.optie2, a.optie3 ].filter( function ( o ) { return tekens( o ) > 0; } ).length;
				var juistLeeg = ! a.juist || tekens( a[ 'optie' + a.juist ] ) === 0;
				return el( 'div', blockProps,
					el( RichText, { tagName: 'p', className: 'sfp-check__tekst', value: a.vraag, placeholder: 'De vraag', allowedFormats: [], onChange: function ( v ) { props.setAttributes( { vraag: v } ); } } ),
					el( 'div', { className: 'sfp-check__opties' }, [ optie( 1 ), optie( 2 ), optie( 3 ) ] ),
					el( RichText, { tagName: 'p', className: 'sfp-check__uitslag', value: a.uitleg, placeholder: 'Eén zin uitleg: waarom is dit het juiste antwoord?', allowedFormats: [], onChange: function ( v ) { props.setAttributes( { uitleg: v } ); } } ),
					( a.vraag || a.optie1 ) && ingevuld < 2 ? el( 'span', { className: 'sfp-blokmelding' }, 'Een vraag heeft minstens twee antwoorden. Zonder die verschijnt hij niet op de site.' ) : null,
					( a.vraag || a.optie1 ) && juistLeeg ? el( 'span', { className: 'sfp-blokmelding' }, 'Kies met het rondje welk antwoord juist is. Zonder die keuze verschijnt de vraag niet op de site.' ) : null
				);
			},
			save: function () { return null; },
		} );
	}() );

	/* sfp/lees-ook */
	blok( 'sfp/lees-ook', function ( props ) {
		var a = props.attributes;
		var zoek = useState( '' );
		var gevonden = wp.data.useSelect( function ( select ) {
			var kern = select( 'core' );
			var lijst = zoek[ 0 ] ? kern.getEntityRecords( 'postType', 'post', { search: zoek[ 0 ], per_page: 10, status: 'publish', _fields: 'id,title' } ) : null;
			var gekozen = a.postId ? kern.getEntityRecord( 'postType', 'post', a.postId ) : null;
			return { lijst: lijst || [], gekozen: gekozen };
		}, [ zoek[ 0 ], a.postId ] );
		var opties = gevonden.lijst.map( function ( p ) { return { value: String( p.id ), label: ( p.title && ( p.title.rendered || p.title.raw ) ) || ( 'Artikel ' + p.id ) }; } );
		if ( gevonden.gekozen && ! opties.some( function ( o ) { return o.value === String( a.postId ); } ) ) {
			opties.unshift( { value: String( a.postId ), label: ( gevonden.gekozen.title && ( gevonden.gekozen.title.rendered || gevonden.gekozen.title.raw ) ) || ( 'Artikel ' + a.postId ) } );
		}
		var eigenTitel = ( gevonden.gekozen && gevonden.gekozen.title && gevonden.gekozen.title.rendered ) || '';
		var blockProps = useBlockProps( { className: 'sfp-lees-ook' } );
		return el( Fragment, null,
			paneel( 'Lees ook', [
				el( c.ComboboxControl, {
					key: 'artikel',
					label: 'Artikel',
					value: a.postId ? String( a.postId ) : '',
					options: opties,
					onFilterValueChange: function ( v ) { zoek[ 1 ]( v ); },
					onChange: function ( v ) { props.setAttributes( { postId: v ? parseInt( v, 10 ) : 0 } ); },
					help: 'Typ om te zoeken. Titel, link en afbeelding komen uit dat artikel.',
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
				} ),
				! a.postId ? el( 'div', { key: 'los', className: 'sfp-linkveld' },
					el( 'span', { className: 'sfp-vormkeuze__label' }, 'Of een andere link' ),
					el( be.URLInput, { value: a.url || '', onChange: function ( v ) { props.setAttributes( { url: v } ); }, placeholder: 'Plak de link', __nextHasNoMarginBottom: true } ),
					uitleg( 'Typ dan de titel in het blok.' )
				) : null,
			] ),
			el( 'div', blockProps,
				el( 'span', { className: 'sfp-lees-ook__beeld sfp-lees-ook__beeld--leeg' } ),
				el( 'span', { className: 'sfp-lees-ook__tekst' },
					el( 'small', { className: 'sfp-blok-label' }, t( 'lees_ook', 'Read also' ) ),
					el( RichText, { tagName: 'b', value: a.titel, placeholder: eigenTitel ? wp.htmlEntities ? wp.htmlEntities.decodeEntities( eigenTitel ) : eigenTitel : 'Kies een artikel in de zijbalk', allowedFormats: [], onChange: function ( v ) { props.setAttributes( { titel: v } ); } } )
				)
			)
		);
	} );

	/* sfp/vervolg en sfp/vervolg-vlak */
	blok( 'sfp/vervolg', function ( props ) {
		var aantal = wp.data.useSelect( function ( select ) {
			return select( 'core/block-editor' ).getBlockCount( props.clientId );
		}, [ props.clientId ] );
		var blockProps = useBlockProps( { className: 'sfp-vervolg' + ( aantal > 1 ? ' sfp-vervolg--twee' : '' ) } );
		var inner = useInnerBlocksProps( blockProps, { allowedBlocks: [ 'sfp/vervolg-vlak' ], template: [ [ 'sfp/vervolg-vlak' ], [ 'sfp/vervolg-vlak' ] ], orientation: 'horizontal' } );
		return el( Fragment, null,
			paneel( 'Vervolg', [
				uitleg( 'Een of twee vlakken. Hoogstens één knop; de tweede keus is een pijllink (alinea met de stijl Pijllink).' ),
			] ),
			el( 'section', inner )
		);
	} );
	blok( 'sfp/vervolg-vlak', function ( props ) {
		var a = props.attributes;
		var blockProps = useBlockProps( { className: 'sfp-vervolg__vlak' } );
		var inner = useInnerBlocksProps( {}, { template: [ [ 'core/heading', { level: 3 } ], [ 'core/paragraph' ], [ 'core/paragraph', { className: 'is-style-sfp-pijl' } ] ] } );
		// 3.93.0: een knoptekst staat op één regel. Langer dan 25 tekens past
		// op een smalle telefoon niet meer, ook niet met een kleinere letter.
		var lang = wp.data.useSelect( function ( select ) {
			var uit = [];
			( function zoek( blokken ) {
				( blokken || [] ).forEach( function ( b ) {
					if ( 'core/button' === b.name ) {
						var t = String( b.attributes.text || '' ).replace( /<[^>]*>/g, '' ).replace( /&nbsp;/g, ' ' ).trim();
						if ( t.length > 25 ) {
							uit.push( t );
						}
					}
					zoek( b.innerBlocks );
				} );
			}( select( 'core/block-editor' ).getBlocks( props.clientId ) ) );
			return uit.join( '|' );
		}, [ props.clientId ] );
		return el( 'div', blockProps,
			lang ? el( c.Notice, { status: 'warning', isDismissible: false, className: 'sfp-editor-melding' }, 'Knoptekst te lang (' + lang.split( '|' )[ 0 ].length + ' tekens). Houd hem op hoogstens 25 tekens, bijvoorbeeld: Bekijk de training. Langer past op een telefoon niet op één regel.' ) : null,
			el( RichText, { tagName: 'span', className: 'sfp-blok-label', value: a.label, placeholder: 'Label, bijvoorbeeld: Coaching', allowedFormats: [], onChange: function ( v ) { props.setAttributes( { label: v } ); } } ),
			el( 'div', inner )
		);
	} );

	/* sfp/warming-up en sfp/warming-up-vraag */
	blok( 'sfp/warming-up', function () {
		var blockProps = useBlockProps( { className: 'sfp-editor-regel' } );
		var inner = useInnerBlocksProps( {}, { allowedBlocks: [ 'sfp/warming-up-vraag' ], template: [ [ 'sfp/warming-up-vraag' ], [ 'sfp/warming-up-vraag' ], [ 'sfp/warming-up-vraag' ] ] } );
		return el( 'div', blockProps,
			el( 'span', { className: 'sfp-editor-label' }, 'Warming-up · staat op de site als knop in de kopkaart, niet op deze plek' ),
			el( 'div', inner )
		);
	} );

	/** De hoofdstukken (tussenkoppen van niveau 2) van het artikel. */
	function hoofdstukken( select ) {
		return select( 'core/block-editor' ).getBlocks().filter( function ( b ) {
			return 'core/heading' === b.name && 2 === ( b.attributes.level || 2 ) && tekens( b.attributes.content ) > 0;
		} ).map( function ( b ) {
			return { id: b.clientId, titel: b.attributes.content, anker: b.attributes.anchor || '', slug: maakSlug( b.attributes.content ) };
		} );
	}

	blok( 'sfp/warming-up-vraag', function ( props ) {
		var a = props.attributes;
		// Als tekst, zodat het blok alleen opnieuw tekent als de hoofdstukken veranderen.
		var lijst = JSON.parse( wp.data.useSelect( function ( select ) { return JSON.stringify( hoofdstukken( select ) ); }, [] ) );
		// Een opgeslagen verwijzing hoort bij een kop met dat anker, of (van
		// voor 3.1.0) bij een kop zonder eigen anker met die tekst.
		var gekozen = a.anker ? lijst.filter( function ( h ) { return h.anker === a.anker || ( ! h.anker && h.slug === a.anker ); } )[ 0 ] : null;
		var kies = function ( id ) {
			var h = lijst.filter( function ( x ) { return x.id === id; } )[ 0 ];
			if ( ! h ) { props.setAttributes( { anker: '' } ); return; }
			var anker = h.anker;
			if ( ! anker ) {
				// De kop krijgt een vast anker, zodat de verwijzing blijft kloppen als je hem hernoemt.
				var gebruikt = gebruikteAnkers();
				anker = h.slug;
				var nr = 2;
				while ( gebruikt[ anker ] ) { anker = h.slug + '-' + nr++; }
				wp.data.dispatch( 'core/block-editor' ).updateBlockAttributes( h.id, { anchor: anker } );
			}
			props.setAttributes( { anker: anker } );
		};
		var blockProps = useBlockProps( { className: 'sfp-editor-vlak sfp-editor-warm' } );
		function antwoord( sleutel, nr ) {
			return el( RichText, {
				key: sleutel,
				tagName: 'span',
				className: 'sfp-editor-warm__optie',
				value: a[ sleutel ],
				placeholder: 'Antwoord ' + nr,
				allowedFormats: [],
				onChange: function ( v ) { var n = {}; n[ sleutel ] = v; props.setAttributes( n ); },
			} );
		}
		return el( Fragment, null,
			paneel( 'Warming-upvraag', [
				uitleg( 'De vraag en de antwoorden typ je in het blok zelf.' ),
				keuze( 'Het antwoord staat in hoofdstuk', gekozen ? gekozen.id : '', [ { value: '', label: lijst.length ? 'Geen hoofdstuk' : 'Het artikel heeft nog geen tussenkoppen' } ].concat( lijst.map( function ( h ) {
					var d = document.createElement( 'div' ); d.innerHTML = h.titel; return { value: h.id, label: d.textContent };
				} ) ), kies, 'Hernoem je het hoofdstuk, dan blijft de verwijzing kloppen.' ),
			] ),
			el( 'div', blockProps,
				el( RichText, { tagName: 'div', className: 'sfp-editor-warm__vraag', value: a.vraag, placeholder: 'De vraag', allowedFormats: [], onChange: function ( v ) { props.setAttributes( { vraag: v } ); } } ),
				el( 'div', { className: 'sfp-editor-warm__opties' }, [ antwoord( 'optie1', 1 ), antwoord( 'optie2', 2 ), antwoord( 'optie3', 3 ) ] ),
				a.anker && ! gekozen ? el( 'span', { className: 'sfp-blokmelding' }, 'Het hoofdstuk bij deze vraag staat niet meer in het artikel. Kies het opnieuw in de zijbalk.' ) : null,
				( a.vraag || a.optie1 ) && [ a.optie1, a.optie2, a.optie3 ].filter( function ( o ) { return tekens( o ) > 0; } ).length < 2 ? el( 'span', { className: 'sfp-blokmelding' }, 'Een vraag heeft minstens twee antwoorden. Zonder die verschijnt hij niet op de site.' ) : null
			)
		);
	} );

	/* =====================================================================
	 * Thermometer in een pijler (sinds 3.6.0)
	 * ================================================================== */

	/** Kies een hoofdstuk en geef de kop zo nodig een vast anker. */
	function ankerVan( lijst, id ) {
		var h = lijst.filter( function ( x ) { return x.id === id; } )[ 0 ];
		if ( ! h ) { return ''; }
		var anker = h.anker;
		if ( ! anker ) {
			var gebruikt = gebruikteAnkers();
			anker = h.slug;
			var nr = 2;
			while ( gebruikt[ anker ] ) { anker = h.slug + '-' + nr++; }
			wp.data.dispatch( 'core/block-editor' ).updateBlockAttributes( h.id, { anchor: anker } );
		}
		return anker;
	}

	blok( 'sfp/thermometer', function ( props ) {
		var a = props.attributes;
		var lijst = JSON.parse( wp.data.useSelect( function ( select ) { return JSON.stringify( hoofdstukken( select ) ); }, [] ) );
		var aantal = wp.data.useSelect( function ( select ) {
			return select( 'core/block-editor' ).getBlocks( props.clientId ).filter( function ( b ) { return tekens( b.attributes.tekst ) > 0; } ).length;
		}, [ props.clientId ] );
		var blockProps = useBlockProps( { className: 'sfp-editor-regel sfp-editor-thermo' } );
		var inner = useInnerBlocksProps( {}, { allowedBlocks: [ 'sfp/thermometer-stelling' ], template: [ [ 'sfp/thermometer-stelling' ], [ 'sfp/thermometer-stelling' ], [ 'sfp/thermometer-stelling' ], [ 'sfp/thermometer-stelling' ] ] } );
		var opties = [ { value: '', label: lijst.length ? 'Geen hoofdstuk' : 'De pijler heeft nog geen tussenkoppen' } ].concat( lijst.map( function ( h ) {
			var d = document.createElement( 'div' ); d.innerHTML = h.titel; return { value: h.id, label: d.textContent };
		} ) );
		function band( sleutel, naam, hulp, voorbeeld ) {
			var gekozen = a[ sleutel + '_anker' ] ? lijst.filter( function ( h ) { return h.anker === a[ sleutel + '_anker' ] || ( ! h.anker && h.slug === a[ sleutel + '_anker' ] ); } )[ 0 ] : null;
			return [
				tekstveld( 'Naam van de uitslag ' + naam, a[ sleutel + '_label' ], function ( v ) { var n = {}; n[ sleutel + '_label' ] = v; props.setAttributes( n ); }, 'In de woorden van de vraag, bijvoorbeeld: ' + voorbeeld + '.' ),
				el( c.TextareaControl, {
					key: 'tekst-' + sleutel,
					label: 'Uitslag ' + naam,
					help: hulp,
					value: a[ sleutel ] || '',
					rows: 3,
					onChange: function ( v ) { var n = {}; n[ sleutel ] = v; props.setAttributes( n ); },
					__nextHasNoMarginBottom: true,
				} ),
				keuze( 'Lees verder bij ' + naam, gekozen ? gekozen.id : '', opties, function ( id ) { var n = {}; n[ sleutel + '_anker' ] = ankerVan( lijst, id ); props.setAttributes( n ); } ),
			];
		}
		return el( Fragment, null,
			paneel( 'Thermometer', [
				uitleg( 'Drie tot acht stellingen. De lezer kiest per stelling Klopt, Soms of Klopt niet. Daarna volgt de uitslag op een schaal met twee uiteinden, met de naam en tekst die jij per uitslag geeft en een link naar het hoofdstuk dat erbij past. Schrijf alle stellingen in dezelfde richting: Klopt telt naar het rechteruiteinde. Niets wordt bewaard.' ),
				tekstveld( 'Schaal: linkeruiteinde', a.links, function ( v ) { props.setAttributes( { links: v } ); }, 'Weinig herkenning, bijvoorbeeld: Rustig.' ),
				tekstveld( 'Schaal: rechteruiteinde', a.rechts, function ( v ) { props.setAttributes( { rechts: v } ); }, 'Veel herkenning, bijvoorbeeld: Sterk aanwezig.' ),
			].concat( band( 'laag', 'bij weinig herkenning', 'Bij weinig herkenning.', 'Het gaat vanzelf' ), band( 'midden', 'in het midden', null, 'Het wisselt' ), band( 'hoog', 'bij veel herkenning', 'Bij veel herkenning.', 'Het speelt sterk' ) ) ),
			el( 'div', blockProps,
				el( 'span', { className: 'sfp-editor-label' }, 'Thermometer · staat op de site als knop in de kopkaart van de pijler, niet op deze plek' ),
				el( RichText, { tagName: 'div', className: 'sfp-editor-warm__vraag', value: a.kop, placeholder: 'De vraag boven de stellingen, bijvoorbeeld: Hoe herkenbaar is dit voor jou?', allowedFormats: [], onChange: function ( v ) { props.setAttributes( { kop: v } ); } } ),
				el( 'div', inner ),
				aantal < 3 ? el( 'span', { className: 'sfp-blokmelding' }, 'Een Thermometer heeft minstens drie stellingen. Zonder die verschijnt hij niet op de site.' ) : null,
				aantal > 8 ? el( 'span', { className: 'sfp-blokmelding' }, 'Hoogstens acht stellingen; de rest valt weg.' ) : null,
				! a.laag || ! a.midden || ! a.hoog || ! a.laag_label || ! a.midden_label || ! a.hoog_label ? el( 'span', { className: 'sfp-blokmelding' }, 'Vul rechts de drie uitslagen in, elk met een naam en een tekst.' ) : null,
				! a.links || ! a.rechts ? el( 'span', { className: 'sfp-blokmelding' }, 'Geef de schaal rechts twee uiteinden, zodat de lezer ziet waar hij staat.' ) : null
			)
		);
	} );

	blok( 'sfp/thermometer-stelling', function ( props ) {
		var blockProps = useBlockProps( { className: 'sfp-editor-vlak sfp-editor-thermo__stelling' } );
		return el( 'div', blockProps,
			el( RichText, { tagName: 'div', value: props.attributes.tekst, placeholder: 'Stelling, bijvoorbeeld: Ik zie er de dag ervoor al tegen op.', allowedFormats: [], onChange: function ( v ) { props.setAttributes( { tekst: v } ); } } )
		);
	} );

	/* =====================================================================
	 * Zelftest-oproep (sinds 3.6.0)
	 * ================================================================== */

	blok( 'sfp/zelftest-cta', function ( props ) {
		var a = props.attributes;
		var zt = window.sfpZelftestTests || { tests: [], aan: false };
		var opties = [ { value: '', label: 'De test van de site' } ].concat( ( zt.tests || [] ).map( function ( t ) { return { value: t.test, label: t.naam || t.test }; } ) );
		var leeg = ! zt.aan ? 'Het onderdeel Zelftest staat uit (SFP Beheer, Onderdelen).'
			: 'Geen zelftest om te tonen: de testpagina is nog niet gepubliceerd of er is geen pakket. Bezoekers zien hier niets.';
		return el( Fragment, null,
			paneel( 'Zelftest-oproep', [
				keuze( 'Test', a.test || '', opties, function ( v ) { props.setAttributes( { test: v } ); } ),
				tekstveld( 'Bronlabel', a.bron, function ( v ) { props.setAttributes( { bron: v } ); }, 'Komt als ?bron= in de link, voor GA4. Leeg: het soort pagina en het adres, bijvoorbeeld pagina-presenteren-training.' ),
				schakelaar( 'Icoon tonen', !! a.icoon, function ( v ) { props.setAttributes( { icoon: v } ); }, 'Standaard zonder icoon.' ),
				schakelaar( 'Knop omlijnd (stijl Tweede)', 'omlijnd' === a.knop, function ( v ) { props.setAttributes( { knop: v ? 'omlijnd' : 'vol' } ); }, 'Rand en tekst in primair. Op een pagina met een inschrijfknop blijft de actiekleur voor inschrijven.' ),
				uitleg( 'Kop, zin en knoptekst staan in SFP Beheer, Zelftest, en gelden voor elke oproep en de promokaart van een pijler. Niet voor toolpagina\'s: de zelftest is geen tool.' ),
			] ),
			gegeven( 'sfp/zelftest-cta', null, props, leeg )
		);
	} );

	/* =====================================================================
	 * Tool (sinds 3.8.0): een tool van de site op deze pagina
	 * ================================================================== */

	blok( 'sfp/tool', function ( props ) {
		var a = props.attributes;
		var tl = window.sfpTools || { tools: [], aan: false };
		var opties = [ { value: '0', label: 'Kies een tool' } ].concat( ( tl.tools || [] ).map( function ( x ) { return { value: String( x.id ), label: x.naam + ( x.soort ? ' (' + x.soort + ')' : '' ) }; } ) );
		var leeg = ! tl.aan ? 'Het onderdeel Online tools staat uit (SFP Beheer, Onderdelen).' : 'Kies een tool. Bezoekers zien hier niets zolang er geen tool gekozen is.';
		return el( Fragment, null,
			paneel( 'Tool', [
				keuze( 'Tool', String( a.tool || 0 ), opties, function ( v ) { props.setAttributes( { tool: parseInt( v, 10 ) || 0 } ); } ),
				keuze( 'Weergave', a.weergave || 'volledig', [ { value: 'volledig', label: 'Hele tool' }, { value: 'compact', label: 'Compact' } ], function ( v ) { props.setAttributes( { weergave: v } ); } ),
				uitleg( 'Op de pagina van de tool zelf staat de tool vanzelf; dit blok is voor een andere pagina, zoals een begrip.' ),
			] ),
			gegeven( 'sfp/tool', null, props, leeg )
		);
	} );

	/* =====================================================================
	 * NL-vorm (sinds 3.30.0): Groepskaarten, Founder-citaat, Accent
	 * ================================================================== */

	blok( 'sfp/groepskaarten', function ( props ) {
		var a = props.attributes;
		return el( Fragment, null,
			paneel( 'Groepskaarten', [
				uitleg( 'De groepen komen uit SFP Beheer, Cursusdata: data, status, plaats en prijs. Alleen groepen met een eerste dag vandaag of later. De link op een kaart kiest de groep in het inschrijfformulier.' ),
				schakelaar( 'Regel naar de wachtlijst', a.wachtlijst !== false, function ( v ) { props.setAttributes( { wachtlijst: v } ); }, 'Past geen datum? Zet mij op de wachtlijst.' ),
				tekstveld( 'Anker van het formulier', a.doel, function ( v ) { props.setAttributes( { doel: v } ); }, 'Waar de links heen springen, zonder #. Standaard: inschrijven.' ),
			] ),
			gegeven( 'sfp/groepskaarten', null, props, 'Geen groep gepland. Op de site staat hier de wachtlijsttekst.' )
		);
	} );

	blok( 'sfp/founder', function ( props ) {
		var a = props.attributes;
		var blockProps = useBlockProps( { className: 'sfp-founder sfp-editor-founder' } );
		var MediaUpload = be.MediaUpload;
		var kiesFoto = MediaUpload ? el( MediaUpload, {
			onSelect: function ( m ) { props.setAttributes( { fotoId: m.id || 0, fotoUrl: ( m.sizes && m.sizes.large && m.sizes.large.url ) || m.url || '', fotoAlt: m.alt || '' } ); },
			allowedTypes: [ 'image' ],
			value: a.fotoId,
			render: function ( o ) { return el( c.Button, { variant: 'secondary', onClick: o.open }, a.fotoUrl ? 'Andere foto' : 'Kies een foto' ); },
		} ) : null;
		return el( Fragment, null,
			paneel( 'Founder-citaat', [
				uitleg( 'Alleen op een groot scherm (vanaf 981 pixels), naast het inschrijfformulier in Kolommen, Inschrijven. Het citaat is geen kop.' ),
				kiesFoto,
				keuze( 'Uitsnede', a.focus || '50% 30%', [ { label: 'Midden, iets boven', value: '50% 30%' }, { label: 'Midden', value: '50% 50%' }, { label: 'Links', value: '25% 30%' }, { label: 'Rechts', value: '75% 30%' }, { label: 'Boven', value: '50% 10%' } ], function ( v ) { props.setAttributes( { focus: v } ); } ),
				tekstveld( 'Naam', a.naam, function ( v ) { props.setAttributes( { naam: v } ); } ),
				tekstveld( 'Rol', a.rol, function ( v ) { props.setAttributes( { rol: v } ); }, 'Leeg: Oprichter van en de naam van de site.' ),
			] ),
			el( 'figure', blockProps,
				a.fotoUrl ? el( 'img', { className: 'sfp-founder__foto', src: a.fotoUrl, alt: '', style: { objectPosition: a.focus || '50% 30%' } } ) : null,
				el( 'figcaption', { className: 'sfp-founder__tekst' },
					el( RichText, { tagName: 'p', className: 'sfp-founder__citaat-tekst', value: a.citaat, placeholder: 'Leeg: het netwerkcitaat uit SFP Beheer, Teksten. Shift+Enter voor een nieuwe regel.', allowedFormats: [], onChange: function ( v ) { props.setAttributes( { citaat: v } ); } } ),
					el( 'p', { className: 'sfp-founder__wie' }, el( 'strong', null, a.naam || '' ), el( 'span', null, a.rol || 'Oprichter van de site' ) )
				)
			)
		);
	} );

	// Accent: één zinsdeel in de titel van de held wit, met een band in Tint 2 eronder.
	if ( wp.richText && wp.richText.registerFormatType && be.RichTextToolbarButton && ! ( wp.richText.select && wp.richText.select( 'core/rich-text' ) && wp.richText.select( 'core/rich-text' ).getFormatType( 'sfp/accent' ) ) ) {
		wp.richText.registerFormatType( 'sfp/accent', {
			title: 'Accent',
			tagName: 'mark',
			className: 'sfp-accent',
			edit: function ( props ) {
				return el( be.RichTextToolbarButton, {
					icon: 'admin-customizer',
					title: 'Accent',
					isActive: props.isActive,
					onClick: function () { props.onChange( wp.richText.toggleFormat( props.value, { type: 'sfp/accent' } ) ); },
				} );
			},
		} );
	}

	/* =====================================================================
	 * Gegevens van de site (sinds 3.1.0)
	 * ================================================================== */

	function gegeven( naam, kinderen, props, leeg ) {
		var postId = wp.data.select( 'core/editor' ) ? wp.data.select( 'core/editor' ).getCurrentPostId() : 0;
		var blockProps = useBlockProps();
		return el( 'div', blockProps,
			ServerSideRender ? el( ServerSideRender, {
				block: naam,
				attributes: props.attributes,
				urlQueryArgs: postId ? { post_id: postId } : {},
				EmptyResponsePlaceholder: function () { return el( 'div', { className: 'sfp-gegeven-leeg' }, leeg ); },
			} ) : el( 'div', { className: 'sfp-gegeven-leeg' }, leeg ),
			kinderen
		);
	}

	function groepKeuze( props ) {
		var opties = [ { value: '0', label: 'Alle groepen' } ];
		for ( var i = 1; i <= 6; i++ ) { opties.push( { value: String( i ), label: 'Groep ' + i } ); }
		return keuze( 'Welke groep', String( props.attributes.groep || 0 ), opties, function ( v ) { props.setAttributes( { groep: parseInt( v, 10 ) || 0 } ); } );
	}

	blok( 'sfp/cursusdatum', function ( props ) {
		var a = props.attributes;
		return el( Fragment, null,
			paneel( 'Startmomenten', [
				groepKeuze( props ),
				keuze( 'Welke dagen', a.toon, [ { value: 'alle', label: 'Alle dagen' }, { value: 'eerste', label: 'Alleen de eerste dag' } ], function ( v ) { props.setAttributes( { toon: v } ); } ),
				vormkeuze( 'Vorm', a.indeling, [ { label: 'Op één regel', value: 'regel', vorm: 'o:1' }, { label: 'Onder elkaar', value: 'lijst', vorm: 'o:1,1,1' } ], function ( v ) { props.setAttributes( { indeling: v } ); } ),
				uitleg( 'De data vul je in bij SFP Beheer, Cursusdata.' ),
			] ),
			gegeven( 'sfp/cursusdatum', null, props, 'Deze pagina heeft nog geen startmomenten. Vul ze in bij SFP Beheer, Cursusdata.' )
		);
	} );

	// Sinds 3.43.0: de prijs uit Cursusdata, bijvoorbeeld in het FAQ-antwoord "Wat kost de training?".
	blok( 'sfp/cursusprijs', function ( props ) {
		return el( Fragment, null,
			paneel( 'Prijs van de training', [
				uitleg( 'De prijs vul je in bij SFP Beheer, Cursusdata. Met een prijs per aantal dagen staan alle varianten in de zin.' ),
			] ),
			gegeven( 'sfp/cursusprijs', null, props, 'Deze pagina heeft nog geen prijs. Vul hem in bij SFP Beheer, Cursusdata.' )
		);
	} );

	blok( 'sfp/lestijd', function ( props ) {
		var a = props.attributes;
		return el( Fragment, null,
			paneel( 'Lestijd', [
				groepKeuze( props ),
				vormkeuze( 'Vorm', a.indeling, [ { label: 'Op één regel', value: 'regel', vorm: 'o:1' }, { label: 'Per groep onder elkaar', value: 'lijst', vorm: 'o:1,1' } ], function ( v ) { props.setAttributes( { indeling: v } ); } ),
				uitleg( 'De lestijd vul je in bij SFP Beheer, Cursusdata.' ),
			] ),
			gegeven( 'sfp/lestijd', null, props, 'Er is nog geen lestijd ingevuld. Vul hem in bij SFP Beheer, Cursusdata.' )
		);
	} );

	blok( 'sfp/leestijd', function ( props ) {
		return el( Fragment, null,
			paneel( 'Leestijd', [ uitleg( 'Telt vanzelf mee met de tekst, bij de laatste keer opslaan.' ) ] ),
			gegeven( 'sfp/leestijd', null, props, 'Leestijd' )
		);
	} );

	blok( 'sfp/reviews', function ( props ) {
		var a = props.attributes;
		return el( Fragment, null,
			paneel( 'Reviews', [
				vormkeuze( 'Vorm', a.weergave, [
					{ label: 'Zoals bij SFP Beheer', value: '', vorm: 'n:1' },
					{ label: 'Eén tegelijk', value: 'slider', vorm: 'n:1' },
					{ label: 'Naast elkaar', value: 'grid', vorm: 'n:1,1,1' },
					{ label: 'Band', value: 'banner', vorm: 'o:.4' },
					{ label: 'Alleen het cijfer', value: 'cijfer', vorm: 'o:.3' },
				], function ( v ) { props.setAttributes( { weergave: v } ); } ),
				'cijfer' !== a.weergave ? keuze( 'Het cijfer boven de reviews', a.samenvatting, [ { value: '', label: 'Zoals bij SFP Beheer' }, { value: 'ja', label: 'Tonen' }, { value: 'nee', label: 'Niet tonen' } ], function ( v ) { props.setAttributes( { samenvatting: v } ); } ) : null,
			] ),
			gegeven( 'sfp/reviews', null, props, 'Er zijn nog geen reviews.' )
		);
	} );

	/* =====================================================================
	 * Merkwaarden (sinds 3.23.0): de tekst komt live uit de merkbron
	 * ================================================================== */

	blok( 'sfp/merkwaarden', function ( props ) {
		var a = props.attributes;
		return el( Fragment, null,
			paneel( 'Merkwaarden', [
				keuze( 'Taal', a.taal || '', [
					{ value: '', label: 'Taal van de site' },
					{ value: 'nl', label: 'Nederlands' },
					{ value: 'en', label: 'Engels' },
					{ value: 'pt', label: 'Portugees' },
				], function ( v ) { props.setAttributes( { taal: v } ); } ),
				uitleg( 'De tekst staat in de merkbron (sfp-brand-source) en is hier niet te bewerken. De slotzin en de knop vul je per taal in bij SFP Beheer, Onderdelen, Merkwaarden.' ),
			] ),
			gegeven( 'sfp/merkwaarden', null, props, 'De merkwaarden worden geladen.' )
		);
	} );

	/* =====================================================================
	 * Logostrook en Review (sinds 3.14.0): in de editor gelijk aan de site
	 * ================================================================== */

	var bewijs = window.sfpBewijs || { aan: false, reviews: [], beheer: '', label: '' };

	/* Voorbeeld in de blokkenlijst: drie neutrale logo's, geen echte merken. */
	function voorbeeldLogo( i ) {
		var vormen = [
			el( 'circle', { cx: 18, cy: 20, r: 12 } ),
			el( 'rect', { x: 6, y: 8, width: 24, height: 24, rx: 5 } ),
			el( 'path', { d: 'M18 7l13 26H5z' } ),
		];
		return el( 'svg', { className: 'sfp-logostrook__logo', viewBox: '0 0 140 40', width: 140, height: 40, 'aria-hidden': true, style: { fill: 'currentColor', opacity: 0.55 } },
			vormen[ i % 3 ],
			el( 'rect', { x: 40, y: 14, width: 88, height: 12, rx: 6 } )
		);
	}

	blok( 'sfp/logostrook', function ( props ) {
		var a = props.attributes;
		if ( a.voorbeeld ) {
			return el( 'div', useBlockProps( { className: 'sfp-logostrook' } ),
				el( 'p', { className: 'sfp-logostrook__label' }, bewijs.label || 'Vertrouwd door teams van' ),
				el( 'ul', { className: 'sfp-logostrook__logos', role: 'list' }, [ 0, 1, 2 ].map( function ( i ) { return el( 'li', { key: i }, voorbeeldLogo( i ) ); } ) )
			);
		}
		var ids = ( a.logos || [] ).map( function ( id ) { return parseInt( id, 10 ) || 0; } ).filter( Boolean );
		// Eén opvraging voor alle logo's samen, zoals het galerijblok van
		// WordPress; per logo apart bleef een deel op laden staan (SwS, 7 logo's).
		var opgehaald = wp.data.useSelect( function ( select ) {
			var kern = select( 'core' );
			if ( ! ids.length || ! kern || ! kern.getEntityRecords ) {
				return null;
			}
			return kern.getEntityRecords( 'postType', 'attachment', { include: ids.join( ',' ), per_page: ids.length, context: 'view' } );
		}, [ ids.join( ',' ) ] );
		var media = ids.map( function ( id ) {
			return ( opgehaald || [] ).filter( function ( m ) { return m && m.id === id; } )[ 0 ] || null;
		} );
		var blockProps = useBlockProps( { className: 'sfp-logostrook' } );
		var Upload = be.MediaUpload;
		var UploadCheck = be.MediaUploadCheck || Fragment;

		function kiezer( tekst, variant ) {
			return el( UploadCheck, null, el( Upload, {
				gallery: true,
				multiple: true,
				allowedTypes: [ 'image' ],
				value: ids,
				onSelect: function ( gekozen ) {
					props.setAttributes( { logos: ( gekozen || [] ).map( function ( m ) { return m.id; } ).filter( Boolean ) } );
				},
				render: function ( o ) {
					return el( variant === 'werkbalk' ? c.ToolbarButton : c.Button, variant === 'werkbalk'
						? { icon: 'images-alt2', label: tekst, onClick: o.open }
						: { variant: 'primary', onClick: o.open, __next40pxDefaultSize: true }, variant === 'werkbalk' ? null : tekst );
				},
			} ) );
		}

		var logos = ids.length ? el( 'ul', { className: 'sfp-logostrook__logos', role: 'list' },
			ids.map( function ( id, i ) {
				var m = media[ i ];
				if ( ! m ) {
					// Nog aan het laden, of niet meer in de mediabibliotheek: dan toont de site hem niet.
					return el( 'li', { key: id }, null === opgehaald ? el( c.Spinner ) : el( 'span', { className: 'components-base-control__help' }, 'Logo niet meer in de mediabibliotheek' ) );
				}
				var maat = m.media_details && m.media_details.sizes && m.media_details.sizes.medium ? m.media_details.sizes.medium.source_url : m.source_url;
				return el( 'li', { key: id }, el( 'img', { className: 'sfp-logostrook__logo', src: maat, alt: m.alt_text || '' } ) );
			} )
		) : el( 'div', { className: 'sfp-logostrook__leeg' }, el( c.Placeholder, {
			icon: 'images-alt2',
			label: 'Logostrook',
			instructions: 'Kies de logo\'s uit de mediabibliotheek. Zonder logo\'s toont de site niets.',
		}, kiezer( 'Logo\'s kiezen' ) ) );

		return el( Fragment, null,
			ids.length ? el( be.BlockControls, null, el( c.ToolbarGroup, null, kiezer( 'Logo\'s wijzigen', 'werkbalk' ) ) ) : null,
			paneel( 'Logostrook', [
				uitleg( 'Volgorde en alt-tekst kies je in de mediabibliotheek; een leeg label toont de standaardtekst.' ),
				ids.length ? el( 'div', { key: 'wijzig' }, kiezer( 'Logo\'s wijzigen' ) ) : null,
			] ),
			el( 'div', blockProps,
				el( RichText, {
					tagName: 'p',
					className: 'sfp-logostrook__label',
					value: a.label || '',
					allowedFormats: [],
					placeholder: bewijs.label || 'Label',
					onChange: function ( v ) { props.setAttributes( { label: v } ); },
				} ),
				logos
			)
		);
	} );

	blok( 'sfp/review', function ( props ) {
		var a = props.attributes;
		if ( a.voorbeeld ) {
			var ster = function ( i ) {
				return el( 'svg', { key: i, className: 'sfp-review-kaart__ster is-vol', viewBox: '0 0 24 24', width: 22, height: 22, 'aria-hidden': true }, el( 'path', { d: 'M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z' } ) );
			};
			return el( 'div', useBlockProps( { className: 'sfp-review-kaart' } ),
				el( 'div', { className: 'sfp-review-kaart__sterren' }, [ 0, 1, 2, 3, 4 ].map( ster ) ),
				el( 'div', { className: 'sfp-review-kaart__tekst' }, el( 'p', null, 'Voorbeeld: na twee sessies presenteerde ik rustig en met een duidelijke boodschap.' ) ),
				el( 'p', { className: 'sfp-review-kaart__naam' }, 'Voorbeeldnaam' ),
				el( 'p', { className: 'sfp-review-kaart__bron' }, 'Je kiest een eigen review uit SFP Beheer' )
			);
		}
		var metGoogle = ( bewijs.reviews || [] ).some( function ( r ) { return 0 === String( r.id ).indexOf( 'google-' ); } );
		var opties = [ { value: '', label: 'Kies een review' } ].concat( metGoogle ? [ { value: 'google', label: 'Vanzelf: een Google-review die nog niet op de pagina staat' } ] : [] ).concat( ( bewijs.reviews || [] ).map( function ( r ) {
			return { value: r.id, label: r.author + ( r.begin ? ': ' + r.begin : '' ) };
		} ) );
		var gekozen = ( 'google' === a.review && metGoogle ) || ( bewijs.reviews || [] ).some( function ( r ) { return r.id === a.review; } );
		var zet = function ( v ) { props.setAttributes( bewijs.fragment ? { review: v, fragment: '' } : { review: v } ); };
		var beheer = bewijs.beheer ? el( c.ExternalLink, { key: 'beheer', href: bewijs.beheer }, 'Reviews beheren in SFP Beheer' ) : null;
		var blockProps = useBlockProps();
		var inhoud;

		if ( ! bewijs.aan ) {
			inhoud = el( 'div', blockProps, el( 'div', { className: 'sfp-gegeven-leeg' }, 'Het onderdeel Reviews staat uit (SFP Beheer, Onderdelen). Bezoekers zien hier niets.' ) );
		} else if ( ! a.review || ! gekozen ) {
			inhoud = el( 'div', blockProps, el( c.Placeholder, {
				icon: 'format-quote',
				label: 'Review',
				instructions: a.review ? 'Deze review bestaat niet meer in SFP Beheer. Kies een andere; bezoekers zien hier niets.'
					: ( opties.length > 1 ? 'Kies een eigen review uit SFP Beheer of een Google-review. Bezoekers zien pas iets als er een review gekozen is.' : 'Er zijn nog geen reviews: geen eigen reviews in SFP Beheer en geen opgehaalde Google-reviews.' ),
			},
				opties.length > 1 ? keuze( 'Review', gekozen ? a.review : '', opties, zet ) : null,
				beheer
			) );
		} else {
			inhoud = el( 'div', blockProps, ServerSideRender ? el( ServerSideRender, {
				block: 'sfp/review',
				attributes: a,
				EmptyResponsePlaceholder: function () { return el( 'div', { className: 'sfp-gegeven-leeg' }, 'Deze review heeft geen tekst. Bezoekers zien hier niets.' ); },
			} ) : null );
		}

		return el( Fragment, null,
			paneel( 'Review', [
                bewijs.fragment && a.review && a.review !== 'google' ? el( c.TextareaControl, {
                    label: 'Letterlijk citaat (optioneel)',
                    help: 'Alleen een letterlijk fragment uit deze beoordeling verschijnt als citaat.',
                    value: a.fragment || '',
                    onChange: function ( fragment ) { props.setAttributes( { fragment: fragment } ); },
                } ) : null,
				keuze( 'Review', gekozen ? a.review : '', opties, zet ),
				beheer,
			] ),
			inhoud
		);
	} );

	/*
	 * Infographic (sfp/infographic, sinds 3.89.0): de kaart in een artikel. De
	 * redacteur kiest één gepubliceerde infographic; het blok bewaart alleen het
	 * nummer. De server tekent de kaart uit de publicatie, zodat een wijziging
	 * daar overal doorwerkt. Alleen als het onderdeel Infographics aan staat.
	 */
	if ( window.sfpInfographics ) {
		blok( 'sfp/infographic', function ( props ) {
			var a = props.attributes;
			var data = window.sfpInfographics || { lijst: [], beheer: '' };
			var lijst = data.lijst || [];
			var gekozen = lijst.some( function ( i ) { return i.id === a.infographic; } );
			var opties = [ { value: '0', label: 'Kies een infographic' } ].concat( lijst.map( function ( i ) {
				return { value: String( i.id ), label: i.titel + ( i.eigen ? '' : ' (' + i.taal + ')' ) };
			} ) );
			var zet = function ( v ) { props.setAttributes( { infographic: parseInt( v, 10 ) || 0 } ); };
			var beheer = data.beheer ? el( c.ExternalLink, { key: 'beheer', href: data.beheer }, 'Infographics beheren' ) : null;
			var kiezer = keuze( 'Infographic', gekozen ? String( a.infographic ) : '0', opties, zet, 'Alleen gepubliceerde infographics. De kaart, het beeld en de tekstversie komen uit de publicatie.' );
			var blockProps = useBlockProps();
			var inhoud;

			if ( ! a.infographic || ! gekozen ) {
				inhoud = el( 'div', blockProps, el( c.Placeholder, {
					icon: 'format-image',
					label: 'Infographic',
					instructions: a.infographic ? 'Deze infographic is niet meer gepubliceerd. Bezoekers zien hier niets. Kies een andere, of publiceer hem opnieuw.'
						: ( lijst.length ? 'Kies een gepubliceerde infographic. Bezoekers zien pas iets als er een gekozen is.' : 'Er zijn nog geen gepubliceerde infographics.' ),
				},
					lijst.length ? kiezer : null,
					beheer
				) );
			} else {
				// De kaart is op de site één link; in de editor mag een klik niet weg navigeren.
				inhoud = el( 'div', blockProps, el( 'div', { style: { pointerEvents: 'none' } }, ServerSideRender ? el( ServerSideRender, {
					block: 'sfp/infographic',
					attributes: a,
					EmptyResponsePlaceholder: function () { return el( 'div', { className: 'sfp-gegeven-leeg' }, 'Deze infographic is niet meer gepubliceerd. Bezoekers zien hier niets.' ); },
				} ) : null ) );
			}

			return el( Fragment, null,
				paneel( 'Infographic', [ kiezer, beheer ] ),
				inhoud
			);
		}, { save: function () { return null; } } );
	}

	/*
	 * Kopieerblok (sfp/copy, sinds 3.20.0). Alleen als de plugin het blok
	 * heeft (onderdeel aan, of geen snippet meer); anders laat de editor het
	 * snippet zijn werk doen. Opslaan is precies gelijk aan het snippet:
	 * omhulling met de oude data-attributen, het label en de tekst. Zo blijft
	 * elk opgeslagen blok geldig. Kleur kies je niet meer: het blok volgt het
	 * merk van de site.
	 */
	var inhoud = window.sfpInhoud || {};
	if ( inhoud.kopieer ) {
		blok( 'sfp/copy', function ( props ) {
			var a = props.attributes;
			var blockProps = useBlockProps( { className: 'sfp-kopieer' } );
			var inner = useInnerBlocksProps( { className: 'sfp-kopieer__tekst' }, { template: [ [ 'core/paragraph', { placeholder: 'Typ of plak hier de tekst die de lezer kopieert' } ] ] } );
			return el( Fragment, null,
				paneel( 'Kopieerblok', [
					uitleg( 'De lezer kopieert met één klik de hele tekst. Lange tekst staat op de site ingeklapt op ongeveer acht regels, met Toon alles.' ),
				] ),
				el( 'div', blockProps,
					el( 'div', { className: 'sfp-kopieer__kop' },
						el( RichText, { tagName: 'p', className: 'sfp-kopieer__label', value: a.lang || '', allowedFormats: [], placeholder: 'Label, bijvoorbeeld Kopieer deze prompt', onChange: function ( v ) { props.setAttributes( { lang: v } ); } } ),
						el( 'span', { className: 'sfp-kopieer__knop', 'aria-hidden': true }, ( inhoud.knop || 'Kopieer' ) )
					),
					el( 'div', inner )
				)
			);
		}, {
			// Zoals het snippet: de klasse wp-block-sfp-copy hoort in de opgeslagen HTML.
			supports: { html: false, className: true, customClassName: true },
			save: function ( props ) {
				var a = props.attributes;
				// useBlockProps.save zet de klasse wp-block-sfp-copy en een eigen klasse,
				// in dezelfde volgorde als het snippet (data-attributen eerst).
				return el( 'div', useBlockProps.save( {
					'data-header-bg': a.headerBg,
					'data-header-color': a.headerColor,
					'data-border-color': a.borderColor,
					'data-content-bg': a.contentBg,
					'data-content-color': a.contentColor,
					'data-done-color': a.doneColor,
				} ),
					a.lang ? el( RichText.Content, { tagName: 'span', className: 'sfp-copy__lang-saved', value: a.lang } ) : null,
					el( InnerBlocks.Content )
				);
			},
		} );
	}

	/* Bronnenlijst (sinds 3.20.0): de echte lijst van de site, zoals bezoekers hem zien. */
	blok( 'sfp/bronnenlijst', function ( props ) {
		var blockProps = useBlockProps();
		return el( Fragment, null,
			paneel( 'Bronnenlijst', [
				uitleg( 'De lijst vult zich vanzelf met de bronnen uit de tooltips van alle artikelen, begrippen en pagina\'s. Een bron voeg je toe in een tooltip, met een regel die begint met Bron:.' ),
			] ),
			el( 'div', blockProps, ServerSideRender ? el( ServerSideRender, {
				block: 'sfp/bronnenlijst',
				attributes: props.attributes,
				EmptyResponsePlaceholder: function () { return el( 'div', { className: 'sfp-gegeven-leeg' }, 'Nog geen bronnen: geen tooltip op de site heeft een regel die begint met Bron:. Bezoekers zien hier niets.' ); },
			} ) : null )
		);
	}, { save: function () { return null; } } );

	/*
	 * Rustig ritme in artikelen: tussen twee UX-elementen horen minstens
	 * drie alinea's. Staan er twee te dicht op elkaar, dan staat dat in het
	 * paneel Deze pagina (Bij dit artikel) en krijgt het blok in het canvas
	 * een oranje lijn links. Publiceren blijft mogelijk.
	 *
	 * Sinds 3.57.0 geen balk meer boven het canvas (besluit Stephan 14-11):
	 * de stand staat in de winkel sfp/ritme, die het paneel en de markering
	 * lezen.
	 *
	 * Alinea: een gevulde paragraaf of een lijst. Koppen tellen niet mee en
	 * onderbreken de telling niet. UX-element: de eigen blokken (samenvatting,
	 * kader, citaat, inzicht, lees ook, uitklap, kolommen, FAQ) en beeld,
	 * tabel, citaat en video uit WordPress.
	 */
	( function () {
		var data = wp.data;
		if ( ! data || ! data.subscribe || ! data.createReduxStore || ! ( window.sfpBlokken && window.sfpBlokken.artikel ) ) {
			return;
		}
		var MINIMUM = 3;
		var TEKST = { 'core/list': 1, 'sfp/lijst': 1 };
		var NEUTRAAL = { 'sfp/warming-up': 1, 'sfp/thermometer': 1, 'sfp/leestijd': 1, 'sfp/cursusdatum': 1, 'sfp/lestijd': 1 };
		var KERN_UX = { 'core/image': 1, 'core/gallery': 1, 'core/table': 1, 'core/quote': 1, 'core/pullquote': 1, 'core/video': 1, 'core/embed': 1, 'core/media-text': 1, 'core/cover': 1 };
		var LEEG = [];

		if ( ! window.sfpRitmeWinkel ) {
			window.sfpRitmeWinkel = true;
			data.register( data.createReduxStore( 'sfp/ritme', {
				reducer: function ( staat, actie ) {
					if ( 'SFP_RITME' === ( actie && actie.type ) ) {
						return actie.fouten;
					}
					return staat || LEEG;
				},
				actions: {
					zet: function ( fouten ) { return { type: 'SFP_RITME', fouten: fouten }; },
				},
				selectors: {
					fouten: function ( staat ) { return staat || LEEG; },
				},
			} ) );
		}

		function soort( blok ) {
			var naam = blok.name || '';
			if ( 'core/paragraph' === naam ) {
				var inhoud = blok.attributes ? blok.attributes.content : '';
				var tekst = inhoud && inhoud.toString ? inhoud.toString() : '';
				return tekst.replace( /<[^>]*>/g, '' ).trim() ? 'tekst' : 'neutraal';
			}
			if ( TEKST[ naam ] ) { return 'tekst'; }
			if ( NEUTRAAL[ naam ] ) { return 'neutraal'; }
			if ( KERN_UX[ naam ] || 0 === naam.indexOf( 'sfp/' ) || 0 === naam.indexOf( 'presto-player/' ) ) { return 'ux'; }
			return 'neutraal';
		}
		function titel( blok ) {
			var type = wp.blocks.getBlockType( blok.name );
			return type && type.title ? type.title : blok.name;
		}
		function teDicht( blokken ) {
			var fouten = [], vorige = null, alineas = 0;
			blokken.forEach( function ( blok ) {
				var s = soort( blok );
				if ( 'tekst' === s ) { alineas++; return; }
				if ( 'ux' !== s ) { return; }
				if ( vorige && alineas < MINIMUM ) {
					fouten.push( { id: blok.clientId, tekst: titel( blok ) + ' na ' + titel( vorige ) + ' (' + alineas + ( 1 === alineas ? ' alinea' : ' alinea’s' ) + ' ertussen)' } );
				}
				vorige = blok;
				alineas = 0;
			} );
			return fouten;
		}

		var laatsteBlokken = null, laatsteSleutel = '';
		data.subscribe( function () {
			var editor, blokken;
			try {
				editor = data.select( 'core/editor' );
				if ( ! editor || ! editor.getCurrentPostType || 'post' !== editor.getCurrentPostType() ) {
					return;
				}
				blokken = data.select( 'core/block-editor' ).getBlocks();
			} catch ( fout ) {
				return;
			}
			if ( blokken === laatsteBlokken ) {
				return;
			}
			laatsteBlokken = blokken;
			var fouten = teDicht( blokken );
			var sleutel = fouten.map( function ( f ) { return f.id + f.tekst; } ).join( '|' );
			if ( sleutel === laatsteSleutel ) {
				return;
			}
			laatsteSleutel = sleutel;
			data.dispatch( 'sfp/ritme' ).zet( fouten.length ? fouten : LEEG );
		} );
	}() );

	/*
	 * Elk artikel hoort een uitgelichte afbeelding te hebben: die is nodig
	 * voor Lees ook, de overzichten en het delen. Het artikel zelf toont hem
	 * niet. Ontbreekt hij, dan verschijnt een waarschuwing boven het bericht.
	 * Publiceren blijft mogelijk.
	 */
	( function () {
		var data = wp.data;
		if ( ! data || ! data.subscribe || ! ( window.sfpBlokken && window.sfpBlokken.artikel ) ) {
			return;
		}
		var MELDING = 'sfp-uitgelicht';
		var laatste = null;
		data.subscribe( function () {
			var editor, ontbreekt;
			try {
				editor = data.select( 'core/editor' );
				if ( ! editor || ! editor.getCurrentPostType || 'post' !== editor.getCurrentPostType() ) {
					return;
				}
				// Pas melden als er aan het artikel geschreven wordt.
				ontbreekt = ! editor.getEditedPostAttribute( 'featured_media' ) && data.select( 'core/block-editor' ).getBlockCount() >= 3;
			} catch ( fout ) {
				return;
			}
			if ( ontbreekt === laatste ) {
				return;
			}
			laatste = ontbreekt;
			var meldingen = data.dispatch( 'core/notices' );
			if ( ! meldingen ) {
				return;
			}
			if ( ! ontbreekt ) {
				meldingen.removeNotice( MELDING );
				return;
			}
			meldingen.createWarningNotice(
				'Dit artikel heeft nog geen uitgelichte afbeelding. Die is nodig voor Lees ook, de overzichten en het delen.',
				{ id: MELDING, isDismissible: true }
			);
		} );
	}() );

	/*
	 * Markeren per regel in sfp/lijst, stijl letters (3.22.0). Een schakelaar
	 * bij elke lijstregel zet de klasse is-sfp-gemarkeerd; geen inline stijl.
	 */
	( function () {
		if ( ! wp.hooks || ! wp.compose || ! wp.data ) {
			return;
		}
		var KLASSE = 'is-sfp-gemarkeerd';
		var metKlasse = function ( naam, aan ) {
			var delen = ( naam || '' ).split( /\s+/ ).filter( function ( k ) { return k && k !== KLASSE; } );
			if ( aan ) { delen.push( KLASSE ); }
			return delen.join( ' ' ) || undefined;
		};
		wp.hooks.addFilter( 'editor.BlockEdit', 'sfp/lijst-markeren', wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
			return function ( props ) {
				var inLetters = wp.data.useSelect( function ( select ) {
					if ( 'core/list-item' !== props.name ) { return false; }
					var b = select( 'core/block-editor' );
					var ouders = b.getBlockParents( props.clientId, true );
					for ( var i = 0; i < ouders.length; i++ ) {
						var o = b.getBlock( ouders[ i ] );
						if ( o && 'sfp/lijst' === o.name ) { return 'letters' === ( o.attributes.stijl || 'vink' ); }
					}
					return false;
				}, [ props.clientId, props.name ] );
				if ( ! inLetters ) {
					return el( BlockEdit, props );
				}
				var aan = ( ' ' + ( props.attributes.className || '' ) + ' ' ).indexOf( ' ' + KLASSE + ' ' ) !== -1;
				return el( Fragment, null,
					el( BlockEdit, props ),
					el( InspectorControls, null,
						el( c.PanelBody, { title: 'Letter', initialOpen: true },
							el( c.ToggleControl, {
								label: 'Gemarkeerd',
								help: 'Gemarkeerd: gevuld rondje en vet. Staat er in de lijst een gemarkeerde regel, dan krijgen de andere een leeg rondje.',
								checked: aan,
								onChange: function ( v ) { props.setAttributes( { className: metKlasse( props.attributes.className, v ) } ); },
								__nextHasNoMarginBottom: true,
							} )
						)
					)
				);
			};
		}, 'sfpLijstMarkeren' ) );
	}() );

	/*
	 * Paginatitel in de editor (3.22.0): verborgen waar hij op de site ook
	 * niet staat. Astra bewaart "titel uit" als meta site-post-title =
	 * disabled; een pagina die met de held begint, toont de titel in de held.
	 */
	( function () {
		if ( ! wp.data || ! wp.data.subscribe ) {
			return;
		}
		var vorige = null;
		function canvasBody() {
			var f = document.querySelector( 'iframe[name="editor-canvas"]' );
			try { return f && f.contentDocument ? f.contentDocument.body : document.body; } catch ( e ) { return document.body; }
		}
		wp.data.subscribe( function () {
			var ed = wp.data.select( 'core/editor' );
			var be2 = wp.data.select( 'core/block-editor' );
			if ( ! ed || ! be2 ) { return; }
			var meta = ed.getEditedPostAttribute ? ( ed.getEditedPostAttribute( 'meta' ) || {} ) : {};
			var eerste = ( be2.getBlocks() || [] )[ 0 ];
			var uit = 'disabled' === meta[ 'site-post-title' ] || !! ( eerste && 'sfp/held' === eerste.name );
			var body = canvasBody();
			if ( body && ( uit !== vorige || ! body.classList.contains( 'sfp-titel-uit' ) === uit ) ) {
				body.classList.toggle( 'sfp-titel-uit', uit );
				if ( body !== document.body ) { document.body.classList.toggle( 'sfp-titel-uit', uit ); }
				vorige = uit;
			}
		} );
	}() );
	/*
	 * Home en Over (3.34.0): Team, Teamlid, Laatste artikelen, Reviewkop met
	 * Google-cijfer en Netwerk. De inhoud van Laatste artikelen en Netwerk
	 * maakt de server (voorbeeld via ServerSideRender).
	 */
	var HOME = window.sfpHome || {};
	blok( 'sfp/team', function ( props ) {
		var blockProps = useBlockProps( { className: 'sfp-team' } );
		var inner = useInnerBlocksProps( blockProps, { allowedBlocks: [ 'sfp/teamlid' ], template: [ [ 'sfp/teamlid' ], [ 'sfp/teamlid' ], [ 'sfp/teamlid' ] ], orientation: 'horizontal' } );
		return el( Fragment, null,
			paneel( 'Team', [ uitleg( 'Drie kaarten naast elkaar; op een telefoon als lijst met een kleine foto. Voeg teamleden toe met de plus.' ) ] ),
			el( 'div', inner )
		);
	} );
	blok( 'sfp/teamlid', function ( props ) {
		var a = props.attributes;
		var foto = wp.data.useSelect( function ( select ) { return a.fotoId ? select( 'core' ).getMedia( a.fotoId ) : null; }, [ a.fotoId ] );
		var MediaUploadL = be.MediaUpload;
		var blockProps = useBlockProps( { className: 'sfp-team__lid' } );
		var zet = function ( k ) { return function ( v ) { var o = {}; o[ k ] = v; props.setAttributes( o ); }; };
		var url = foto && foto.source_url ? ( foto.media_details && foto.media_details.sizes && foto.media_details.sizes.medium ? foto.media_details.sizes.medium.source_url : foto.source_url ) : '';
		return el( Fragment, null,
			paneel( 'Teamlid', [
				MediaUploadL ? el( MediaUploadL, {
					key: 'foto',
					onSelect: function ( m ) { props.setAttributes( { fotoId: m.id || 0 } ); },
					allowedTypes: [ 'image' ],
					value: a.fotoId,
					render: function ( o ) { return el( c.Button, { variant: 'secondary', onClick: o.open }, a.fotoId ? 'Andere foto' : 'Kies een foto' ); },
				} ) : null,
				url && c.FocalPointPicker ? el( c.FocalPointPicker, { key: 'focus', label: 'Midden van het portret', url: url, value: { x: ( a.focusX === undefined ? 50 : a.focusX ) / 100, y: ( a.focusY === undefined ? 30 : a.focusY ) / 100 }, onChange: function ( p ) { props.setAttributes( { focusX: Math.round( p.x * 1000 ) / 10, focusY: Math.round( p.y * 1000 ) / 10 } ); }, __nextHasNoMarginBottom: true } ) : null,
				url ? el( c.RangeControl, { key: 'zoom', label: 'Inzoomen', help: 'Zet het gezicht in het midden en zoom tot de hoofden van alle teamleden even groot zijn.', value: a.zoom || 100, min: 100, max: 250, step: 5, onChange: function ( v ) { props.setAttributes( { zoom: v || 100 } ); }, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } ) : null,
				el( 'div', { key: 'link', className: 'sfp-linkveld' },
					el( 'span', { className: 'sfp-vormkeuze__label' }, 'De naam linkt naar' ),
					el( be.URLInput, { value: a.link || '', onChange: zet( 'link' ), placeholder: 'Bijvoorbeeld de auteurspagina', __nextHasNoMarginBottom: true } ),
					uitleg( 'Leeg: geen link.' )
				),
			] ),
			el( 'div', blockProps,
				url ? el( 'div', { className: 'sfp-team__portret', style: { '--sfp-team-focus': ( a.focusX === undefined ? 50 : a.focusX ) + '% ' + ( a.focusY === undefined ? 30 : a.focusY ) + '%', '--sfp-team-zoom': ( a.zoom || 100 ) / 100 } }, el( 'img', { src: url, alt: '', className: 'sfp-team__foto' } ) ) : el( 'div', { className: 'sfp-gegeven-leeg' }, 'Kies een foto in de zijbalk' ),
				el( 'div', { className: 'sfp-team__tekst' },
					el( RichText, { tagName: 'h3', value: a.naam, placeholder: 'Naam', allowedFormats: [], onChange: zet( 'naam' ) } ),
					el( RichText, { tagName: 'p', className: 'is-style-sfp-label', value: a.rol, placeholder: 'Rol, bijvoorbeeld: Trainer en coach', allowedFormats: [], onChange: zet( 'rol' ) } ),
					el( RichText, { tagName: 'p', className: 'sfp-team__zin', value: a.zin, placeholder: 'Eén zin over wat je bij deze trainer leert', allowedFormats: [], onChange: zet( 'zin' ) } )
				)
			)
		);
	}, { __experimentalLabel: function ( attrs, info ) { return info && 'list-view' === info.context && attrs.naam ? 'Teamlid: ' + String( attrs.naam ).replace( /<[^>]+>/g, '' ) : undefined; } } );
	blok( 'sfp/artikelen', function ( props ) {
		var a = props.attributes;
		var cats = wp.data.useSelect( function ( select ) { return select( 'core' ).getEntityRecords( 'taxonomy', 'category', { per_page: 100, _fields: 'id,name' } ) || []; }, [] );
		return el( Fragment, null,
			paneel( 'Laatste artikelen', [
				el( c.RangeControl, { key: 'aantal', label: 'Aantal', value: a.aantal || 3, min: 1, max: 12, onChange: function ( v ) { props.setAttributes( { aantal: v || 3 } ); }, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true } ),
				keuze( 'Categorie', String( a.categorie || 0 ), [ { value: '0', label: 'Alle artikelen' } ].concat( cats.map( function ( t ) { return { value: String( t.id ), label: t.name }; } ) ), function ( v ) { props.setAttributes( { categorie: parseInt( v, 10 ) || 0 } ); } ),
				schakelaar( 'Met de eerste regels van het artikel', a.uittreksel, function ( v ) { props.setAttributes( { uittreksel: v } ); }, 'Drie regels onder de titel. Niet op een telefoon.' ),
				uitleg( 'Vult zichzelf met de nieuwste artikelen. Zonder uitgelichte afbeelding: een vlak met het site-icoon.' ),
			] ),
			gegeven( 'sfp/artikelen', null, props, 'Nog geen artikelen. Bezoekers zien hier niets.' )
		);
	} );
	blok( 'sfp/google-samenvatting', function ( props ) {
		var blockProps = useBlockProps( { className: 'sfp-reviews-kop' } );
		var inner = useInnerBlocksProps( { className: 'sfp-reviews-kop__tekst' }, { template: [ [ 'core/paragraph', { className: 'is-style-sfp-label', placeholder: 'Google-reviews' } ], [ 'core/heading', { level: 2, placeholder: 'Ervaringen van onze klanten' } ] ], templateLock: false } );
		return el( Fragment, null,
			paneel( 'Reviewkop', [ uitleg( HOME.google ? 'Rechts staat vanzelf het Google-cijfer met het aantal reviews, als link naar Google. Zet de reviews eronder in Kolommen, Reviews naast elkaar.' : 'De Google-reviews zijn op deze site niet gekoppeld: rechts staat niets. Koppelen kan in SFP Beheer, Reviews.' ) ] ),
			el( 'div', blockProps, el( 'div', inner ),
				HOME.google ? el( 'span', { className: 'sfp-google-sam', 'aria-hidden': 'true' }, el( 'span', { className: 'sfp-google-sam__cijfer' }, '★' ), el( 'span', { className: 'sfp-google-sam__rechts' }, el( 'span', null, 'Google-cijfer (vanzelf)' ) ) ) : null
			)
		);
	} );
	blok( 'sfp/netwerk', function ( props ) {
		return el( Fragment, null,
			paneel( 'Netwerk', [ uitleg( 'De labels staan in SFP Beheer, Onderdelen, Netwerk: naam, adres, zin en icoon. De eigen site valt vanzelf weg.' ) ] ),
			gegeven( 'sfp/netwerk', null, props, 'Nog geen labels in SFP Beheer, Netwerk (of alleen deze site). Bezoekers zien hier niets.' )
		);
	} );

	/*
	 * Archieven en leeskolom (3.35.0): Archiefkop, Gidsen, Artikelraster,
	 * Auteurskop en Contactgegevens. Ze staan in de Astra-layouts van de
	 * archieven (de contactgegevens in de leeskolom). Teksten van blog,
	 * begrippen en tools typ je per soort; de rest vult zichzelf.
	 */
	var ARCHIEF = window.sfpArchief || {};
	function archiefSoorten() {
		var o = [ { value: 'blog', label: 'Blog en categorieën' } ];
		if ( ARCHIEF.begrippen ) { o.push( { value: 'begrippen', label: 'Begrippen' } ); }
		if ( ARCHIEF.tool ) { o.push( { value: 'tool', label: 'Tools' } ); }
		return o;
	}
	function archiefTekst( a, soort, sleutel ) {
		var t = a.teksten && a.teksten[ soort ] ? a.teksten[ soort ] : {};
		return t[ sleutel ] || '';
	}
	function archiefZet( props, soort, sleutel ) {
		return function ( v ) {
			var t = JSON.parse( JSON.stringify( props.attributes.teksten || {} ) );
			if ( ! t[ soort ] || 'object' !== typeof t[ soort ] || Array.isArray( t[ soort ] ) ) { t[ soort ] = {}; }
			t[ soort ][ sleutel ] = v;
			props.setAttributes( { teksten: t } );
		};
	}
	function archiefSoortKeuze( soort, zet ) {
		var opties = archiefSoorten();
		return opties.length > 1 ? keuze( 'Teksten voor', soort, opties, zet, 'Staat deze layout bij meer archieven, dan heeft elke soort zijn eigen teksten.' ) : null;
	}
	blok( 'sfp/archiefkop', function ( props ) {
		var a = props.attributes;
		var st = useState( 'blog' );
		var soort = st[ 0 ];
		var blockProps = useBlockProps( { className: 'sfp-sectie sfp-archiefkop' } );
		var plaats = { blog: 'Zoek in de artikelen', begrippen: 'Zoek een begrip', tool: 'Zoek een tool' }[ soort ];
		return el( Fragment, null,
			paneel( 'Archiefkop', [
				archiefSoortKeuze( soort, st[ 1 ] ),
				uitleg( 'Label, titel en kernzin typ je in het blok. Leeg: de naam van het archief. Geef in de titel één zinsdeel het Accent (knop in de werkbalk).' ),
				uitleg( 'Op een categorie staan vanzelf de naam en de omschrijving van de categorie, bij zoeken de zoekterm en het aantal resultaten. Daaronder het zoekveld, en de categorieën (blog) of het alfabet (begrippen).' ),
			] ),
			el( 'section', blockProps, el( 'div', { className: 'sfp-sectie__binnen' },
				el( RichText, { tagName: 'p', className: 'is-style-sfp-label', value: archiefTekst( a, soort, 'label' ), placeholder: 'blog' === soort ? ( ARCHIEF.blog || 'Blog' ) : ( 'begrippen' === soort ? 'Begrippen' : 'Tools' ), allowedFormats: [], onChange: archiefZet( props, soort, 'label' ) } ),
				el( RichText, { tagName: 'h1', className: 'wp-block-heading h1-xl', value: archiefTekst( a, soort, 'titel' ), placeholder: 'Titel, bijvoorbeeld: Je presenteert beter als je weet wat je doet', allowedFormats: [ 'sfp/accent', 'core/italic' ], onChange: archiefZet( props, soort, 'titel' ) } ),
				el( RichText, { tagName: 'p', className: 'is-style-sfp-kernzin sfp-archiefkop__kernzin', value: archiefTekst( a, soort, 'kernzin' ), placeholder: 'Kernzin: één zin over wat de lezer hier vindt', allowedFormats: [], onChange: archiefZet( props, soort, 'kernzin' ) } ),
				el( 'div', { className: 'sfp-zoek', 'aria-hidden': 'true' }, el( 'input', { type: 'search', placeholder: plaats, disabled: true } ), el( 'span', { className: 'wp-block-button__link wp-element-button' }, 'Zoeken' ) ),
				el( 'p', { className: 'components-base-control__help' }, 'blog' === soort ? 'Hieronder vanzelf: Alle artikelen en de categorieën.' : ( 'begrippen' === soort ? 'Hieronder vanzelf: het alfabet.' : '' ) )
			) )
		);
	} );
	blok( 'sfp/gidsen', function ( props ) {
		var a = props.attributes;
		return el( Fragment, null,
			paneel( 'Gidsen', [
				tekstveld( 'Label', archiefTekst( a, 'blog', 'label' ), archiefZet( props, 'blog', 'label' ), 'Leeg: Gidsen.' ),
				tekstveld( 'Kop op het blogoverzicht', archiefTekst( a, 'blog', 'kop' ), archiefZet( props, 'blog', 'kop' ), 'Leeg: Begin bij de basis. Op een categorie staat vanzelf Lees eerst de gids.' ),
				uitleg( 'Vult zichzelf met de pagina\'s met de vorm Pijler. Op een categorie alleen de gids van die categorie. Zonder gids staat er niets, ook geen sectie.' ),
			] ),
			gegeven( 'sfp/gidsen', null, props, 'Nog geen pijlerpagina met een categorie. Bezoekers zien hier niets.' )
		);
	} );
	blok( 'sfp/artikelraster', function ( props ) {
		var a = props.attributes;
		var st = useState( 'blog' );
		var soort = st[ 0 ];
		return el( Fragment, null,
			paneel( 'Artikelraster', [
				keuze( 'Achtergrond', a.achtergrond || 'auto', [ { value: 'auto', label: 'Vanzelf (wit na Gidsen, anders tint)' }, { value: 'wit', label: 'Wit' }, { value: 'tint', label: 'Tint' } ], function ( v ) { props.setAttributes( { achtergrond: v } ); } ),
				archiefSoortKeuze( soort, st[ 1 ] ),
				tekstveld( 'Label', archiefTekst( a, soort, 'label' ), archiefZet( props, soort, 'label' ), 'Leeg: Artikelen (begrippen: Van A tot Z).' ),
				tekstveld( 'Kop', archiefTekst( a, soort, 'kop' ), archiefZet( props, soort, 'kop' ), 'Leeg: Nieuwste artikelen, Alle begrippen of Alle tools.' ),
				uitleg( 'De artikelen van het archief zelf als kaarten, drie naast elkaar, met paginering. Op een categorie, bij zoeken en op een auteurspagina staan label en kop vanzelf. Zonder uitgelichte afbeelding: een vlak met het site-icoon. Hieronder een voorbeeld met de nieuwste artikelen.' ),
			] ),
			gegeven( 'sfp/artikelraster', null, props, 'Nog geen artikelen. Bezoekers zien hier de lijst van het archief.' )
		);
	} );
	blok( 'sfp/auteurskop', function ( props ) {
		return el( Fragment, null,
			paneel( 'Auteurskop', [ uitleg( 'Op de auteurspagina: naam en biografie uit het profiel van de auteur, en in het profiel onder Auteurskop de foto, de rol, de profielpagina en LinkedIn. Regels in de biografie die met √ beginnen worden een lijst met vinkjes. Hieronder je eigen profiel als voorbeeld.' ) ] ),
			gegeven( 'sfp/auteurskop', null, props, 'Geen profiel. Bezoekers zien hier de auteur.' )
		);
	} );
	blok( 'sfp/contactgegevens', function ( props ) {
		return el( Fragment, null,
			paneel( 'Contactgegevens', [ uitleg( 'Telefoon, WhatsApp, e-mail en adres uit SFP Beheer, Onderdelen, Contact. Telefoonnummers in de vorm 085 060 1355. Onder het adres vanzelf de link naar Google Maps.' ) ] ),
			gegeven( 'sfp/contactgegevens', null, props, 'Nog geen gegevens in SFP Beheer, Contact.' )
		);
	} );

	/*
	 * Afbeelding met de stijl Afgerond (3.34.0, O3): verhouding en wat in
	 * beeld blijft, als klassen. Geen inline stijl, geen nieuw attribuut.
	 */
	( function () {
		if ( ! wp.hooks || ! wp.compose ) {
			return;
		}
		var GROEPEN = {
			verhouding: [ [ '', '4:3 (standaard)' ], [ 'sfp-verhouding-169', '16:9' ], [ 'sfp-verhouding-32', '3:2' ], [ 'sfp-verhouding-11', 'Vierkant' ] ],
			focus: [ [ '', 'Rechts van het midden (standaard)' ], [ 'sfp-focus-links', 'Links' ], [ 'sfp-focus-midden', 'Midden' ], [ 'sfp-focus-rechts', 'Rechts' ], [ 'sfp-focus-boven', 'Boven' ] ],
		};
		function huidig( naam, groep ) {
			var k = ( naam || '' ).split( /\s+/ );
			var m = GROEPEN[ groep ].filter( function ( o ) { return o[ 0 ] && k.indexOf( o[ 0 ] ) > -1; } )[ 0 ];
			return m ? m[ 0 ] : '';
		}
		function zetKlasse( naam, groep, nieuw ) {
			var weg = GROEPEN[ groep ].map( function ( o ) { return o[ 0 ]; } );
			var k = ( naam || '' ).split( /\s+/ ).filter( function ( x ) { return x && weg.indexOf( x ) < 0; } );
			if ( nieuw ) { k.push( nieuw ); }
			return k.join( ' ' ) || undefined;
		}
		wp.hooks.addFilter( 'editor.BlockEdit', 'sfp/afgerond-beeld', wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
			return function ( props ) {
				var naam = props.attributes.className || '';
				if ( 'core/image' !== props.name || ( ' ' + naam + ' ' ).indexOf( ' is-style-sfp-afgerond ' ) < 0 ) {
					return el( BlockEdit, props );
				}
				var maak = function ( groep, label ) {
					return el( c.SelectControl, {
						key: groep,
						label: label,
						value: huidig( naam, groep ),
						options: GROEPEN[ groep ].map( function ( o ) { return { value: o[ 0 ], label: o[ 1 ] }; } ),
						onChange: function ( v ) { props.setAttributes( { className: zetKlasse( props.attributes.className, groep, v ) } ); },
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true,
					} );
				};
				return el( Fragment, null,
					el( BlockEdit, props ),
					el( InspectorControls, null, el( c.PanelBody, { title: 'Afgerond', initialOpen: true }, maak( 'verhouding', 'Verhouding' ), maak( 'focus', 'Wat blijft in beeld' ) ) )
				);
			};
		}, 'sfpAfgerondBeeld' ) );
	}() );

	/* ---------- Keuzehulp (3.41.0) ---------- */
	blok( 'sfp/keuzehulp', function ( props ) {
		var a = props.attributes;
		var vragen = Array.isArray( a.vragen ) ? a.vragen : [];
		var hulp = a.hulp && 'object' === typeof a.hulp ? a.hulp : {};
		var blockProps = useBlockProps( { className: 'sfp-keuzehulp' } );
		if ( a.voorbeeld ) {
			vragen = [ { id: 'v1', vraag: 'Voor wie bezoek je deze website?', antwoorden: [ { tekst: 'Voor mezelf', naar: 'v:v2' }, { tekst: 'Voor mijn team', naar: '/incompany/' } ] } ];
		}
		function zetVragen( n ) { props.setAttributes( { vragen: n } ); }
		function kopie() { return JSON.parse( JSON.stringify( vragen ) ); }
		function nieuwId() {
			var max = 0;
			vragen.forEach( function ( v ) { var m = /^v(\d+)$/.exec( v.id || '' ); if ( m ) { max = Math.max( max, parseInt( m[ 1 ], 10 ) ); } } );
			return 'v' + ( max + 1 );
		}
		function soortVan( naar ) {
			naar = naar || '';
			if ( 0 === naar.indexOf( 'v:' ) ) { return naar; }
			if ( 'hulp' === naar ) { return 'hulp'; }
			return 'link';
		}
		var panelen = vragen.map( function ( v, i ) {
			var opties = vragen.filter( function ( w ) { return w.id !== v.id; } ).map( function ( w ) {
				return { value: 'v:' + w.id, label: 'Vraag: ' + ( w.vraag || w.id ) };
			} ).concat( [ { value: 'hulp', label: 'Help mij kiezen' }, { value: 'link', label: 'Een pagina of link' } ] );
			var antwoorden = ( v.antwoorden || [] ).map( function ( an, j ) {
				var soort = soortVan( an.naar );
				return el( 'div', { key: 'a' + j, className: 'sfp-keuzehulp-editor__antwoord', style: { borderTop: '1px solid rgba(0,0,0,.12)', paddingTop: '8px', marginTop: '8px' } },
					tekstveld( 'Antwoord ' + ( j + 1 ), an.tekst, function ( t ) { var n = kopie(); n[ i ].antwoorden[ j ].tekst = t; zetVragen( n ); } ),
					keuze( 'Gaat naar', soort, opties, function ( k ) { var n = kopie(); n[ i ].antwoorden[ j ].naar = 'link' === k ? '' : k; zetVragen( n ); } ),
					'link' === soort ? tekstveld( 'Adres', an.naar, function ( t ) { var n = kopie(); n[ i ].antwoorden[ j ].naar = t; zetVragen( n ); }, 'Een pad op de site (zoals /incompany/), een volledig adres of een pagina-id.' ) : null,
					el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { var n = kopie(); n[ i ].antwoorden.splice( j, 1 ); zetVragen( n ); } }, 'Antwoord weghalen' )
				);
			} );
			return el( c.PanelBody, { key: v.id || i, title: ( i + 1 ) + '. ' + ( v.vraag || 'Nieuwe vraag' ), initialOpen: 0 === i },
				tekstveld( 'Vraag', v.vraag, function ( t ) { var n = kopie(); n[ i ].vraag = t; zetVragen( n ); } ),
				antwoorden,
				el( 'div', { style: { display: 'flex', gap: '12px', marginTop: '12px', flexWrap: 'wrap' } },
					el( c.Button, { variant: 'secondary', onClick: function () { var n = kopie(); n[ i ].antwoorden = ( n[ i ].antwoorden || [] ).concat( [ { tekst: '', naar: '' } ] ); zetVragen( n ); } }, 'Antwoord toevoegen' ),
					i > 0 ? el( c.Button, { variant: 'link', isDestructive: true, onClick: function () { var n = kopie(); n.splice( i, 1 ); zetVragen( n ); } }, 'Vraag weghalen' ) : null
				)
			);
		} );
		var zetHulp = function ( sleutel ) {
			return function ( t ) { var h = Object.assign( {}, hulp ); h[ sleutel ] = t; props.setAttributes( { hulp: h } ); };
		};
		var inspector = el( InspectorControls, null,
			el( c.PanelBody, { title: 'Keuzehulp', initialOpen: true },
				uitleg( 'De eerste vraag ziet de bezoeker eerst. Een antwoord gaat naar een volgende vraag, naar Help mij kiezen of naar een pagina. Vanaf de tweede vraag staan Help mij kiezen en Terug eronder.' ),
				el( c.Button, { variant: 'primary', onClick: function () { zetVragen( vragen.concat( [ { id: nieuwId(), vraag: '', antwoorden: [ { tekst: '', naar: '' }, { tekst: '', naar: '' } ] } ] ) ); } }, 'Vraag toevoegen' )
			),
			panelen,
			el( c.PanelBody, { title: 'Help mij kiezen', initialOpen: false },
				tekstveld( 'Kop', hulp.kop, zetHulp( 'kop' ), 'Leeg: de standaardkop.' ),
				el( c.TextareaControl, { label: 'Zin', value: hulp.tekst || '', onChange: zetHulp( 'tekst' ), __nextHasNoMarginBottom: true } ),
				tekstveld( 'Knoptekst', hulp.knoptekst, zetHulp( 'knoptekst' ), 'Leeg: Plan een gesprek.' ),
				tekstveld( 'Knop gaat naar', hulp.knoplink, zetHulp( 'knoplink' ), 'Een pad op de site, een volledig adres of een pagina-id. Leeg: geen knop.' ),
				tekstveld( 'Regel boven het formulier', hulp.label, zetHulp( 'label' ), 'Leeg: Of laat je nummer achter:' ),
				tekstveld( 'Formulier (SureForms-id)', hulp.formulier ? String( hulp.formulier ) : '', function ( t ) { var h = Object.assign( {}, hulp ); h.formulier = parseInt( t, 10 ) || 0; props.setAttributes( { hulp: h } ); }, 'Leeg: geen formulier.' )
			)
		);
		var stappen = vragen.length ? vragen.map( function ( v, i ) {
			return el( 'div', { key: v.id || i, className: 'sfp-keuzehulp__stap', style: i ? { marginTop: '28px', paddingTop: '20px', borderTop: '1px dashed rgba(0,0,0,.2)' } : null },
				el( 'p', { className: 'sfp-keuzehulp__teller' }, 'Vraag ' + ( i + 1 ) ),
				el( 'p', { className: 'sfp-keuzehulp__vraag' }, v.vraag || 'Typ de vraag in de zijbalk' ),
				el( 'div', { className: 'sfp-keuzehulp__antwoorden' }, ( v.antwoorden || [] ).map( function ( an, j ) {
					return el( 'span', { key: j, className: 'sfp-keuzehulp__antwoord' }, an.tekst || 'Antwoord' );
				} ) )
			);
		} ) : el( c.Placeholder, { icon: 'randomize', label: 'Keuzehulp', instructions: 'Voeg in de zijbalk de eerste vraag toe. Zonder vragen toont de site niets.' } );
		return el( Fragment, null, inspector, el( 'div', blockProps, stappen ) );
	}, { attributes: { vragen: { type: 'array', default: [] }, hulp: { type: 'object', default: {} }, voorbeeld: { type: 'boolean', default: false } }, example: { attributes: { voorbeeld: true } } } );

	/* Kop H2: de H3's eronder in de inhoudsopgave (standaard uit). Geldt voor de H3's tot de volgende H2. */
	( function () {
		if ( ! wp.hooks || ! wp.compose ) {
			return;
		}
		wp.hooks.addFilter( 'blocks.registerBlockType', 'sfp/toc-h3-attribuut', function ( instellingen, naam ) {
			if ( 'core/heading' !== naam ) {
				return instellingen;
			}
			var attrs = Object.assign( {}, instellingen.attributes, { sfpTocH3: { type: 'boolean', default: true } } );
			return Object.assign( {}, instellingen, { attributes: attrs } );
		} );
		wp.hooks.addFilter( 'editor.BlockEdit', 'sfp/toc-h3', wp.compose.createHigherOrderComponent( function ( BlockEdit ) {
			return function ( props ) {
				if ( 'core/heading' !== props.name || 2 !== ( props.attributes.level || 2 ) ) {
					return el( BlockEdit, props );
				}
				return el( Fragment, null,
					el( BlockEdit, props ),
					el( InspectorControls, null,
						el( c.PanelBody, { title: 'Inhoudsopgave', initialOpen: false },
							el( c.ToggleControl, {
								label: 'Toon de H3-koppen eronder',
								help: 'Standaard aan. De H3-koppen tot de volgende H2 komen als ingesprongen links onder dit hoofdstuk. Op de telefoon klapt de lezer ze open.',
								checked: false !== props.attributes.sfpTocH3,
								onChange: function ( v ) { props.setAttributes( { sfpTocH3: v ? undefined : false } ); },
								__nextHasNoMarginBottom: true,
							} )
						)
					)
				);
			};
		}, 'sfpTocH3' ) );
	}() );

	/*
	 * Het canvas zoals de site (sinds 3.57.0, ontwerpregel 19).
	 *
	 * 1. Rustig ritme: een blok dat te dicht op het vorige UX-element staat,
	 *    krijgt een oranje lijn links (klasse sfp-ed-ritme).
	 * 2. Verhaalvorm van Kolommen, tekst en beeld: dezelfde regel als de site
	 *    (sfp_page_config_kolommen_verhaal): label, kop en eerste alinea naast
	 *    het beeld, de uitklaplink als voorbeeld, de rest eronder in drie
	 *    kolommen, open en gewoon te bewerken. Alleen klassen en een
	 *    rijhoogte op de omhulling: de opgeslagen inhoud verandert niet.
	 */
	( function () {
		if ( ! wp.hooks || ! wp.compose || ! wp.data ) {
			return;
		}
		var useSelect = wp.data.useSelect;
		var MEER = ( window.sfpBlokken && window.sfpBlokken.verhaalMeer ) || '';

		function klasseHeeft( blok, klasse ) {
			var naam = blok && blok.attributes && blok.attributes.className ? ' ' + blok.attributes.className + ' ' : ' ';
			return naam.indexOf( ' ' + klasse + ' ' ) >= 0;
		}
		function isAfgerondBeeld( blok ) {
			return blok && 'core/image' === blok.name && klasseHeeft( blok, 'is-style-sfp-afgerond' );
		}

		// De rollen in een blok Kolommen, of null als de verhaalvorm niet past.
		function verhaal( kolommen ) {
			if ( ! kolommen || 'sfp/kolommen' !== kolommen.name ) { return null; }
			var tekst = null, beeld = null;
			for ( var i = 0; i < kolommen.innerBlocks.length; i++ ) {
				var kind = kolommen.innerBlocks[ i ];
				if ( isAfgerondBeeld( kind ) ) {
					beeld = beeld || kind;
					continue;
				}
				if ( 'sfp/kolom' !== kind.name ) { return null; }
				var binnen = kind.innerBlocks;
				if ( 1 === binnen.length && isAfgerondBeeld( binnen[ 0 ] ) && ! beeld ) {
					beeld = kind;
					continue;
				}
				if ( tekst ) { return null; }
				tekst = kind;
			}
			if ( ! tekst || ! beeld ) { return null; }
			var alineas = tekst.innerBlocks.filter( function ( b ) { return 'core/paragraph' === b.name && ! klasseHeeft( b, 'is-style-sfp-label' ); } );
			if ( alineas.length < 3 ) { return null; }
			var boven = [], meer = [], lead = null;
			tekst.innerBlocks.forEach( function ( b ) {
				if ( lead ) { meer.push( b.clientId ); return; }
				boven.push( b.clientId );
				if ( 'core/paragraph' === b.name && ! klasseHeeft( b, 'is-style-sfp-label' ) ) { lead = b.clientId; }
			} );
			return { kolommen: kolommen.clientId, tekst: tekst.clientId, beeld: beeld.clientId, boven: boven, lead: lead, meer: meer, meerTekst: ( kolommen.attributes.meerTekst || '' ).trim() };
		}

		// De rol van één blok: [klassen, rijen voor het beeld].
		function rol( select, clientId ) {
			var bed = select( 'core/block-editor' );
			var ritme = window.sfpRitmeWinkel ? select( 'sfp/ritme' ) : null;
			var klassen = [];
			if ( ritme && ritme.fouten().some( function ( f ) { return f.id === clientId; } ) ) {
				klassen.push( 'sfp-ed-ritme' );
			}
			var ouders = bed.getBlockParents( clientId, true );
			var kandidaten = [ clientId ].concat( ouders.slice( 0, 2 ) );
			var rijen = 0;
			var meerTekst = '';
			for ( var i = 0; i < kandidaten.length; i++ ) {
				var blok = bed.getBlock( kandidaten[ i ] );
				if ( ! blok || 'sfp/kolommen' !== blok.name ) { continue; }
				var v = verhaal( blok );
				if ( ! v ) { break; }
				if ( clientId === v.kolommen ) { klassen.push( 'sfp-ed-verhaal' ); }
				else if ( clientId === v.tekst ) { klassen.push( 'sfp-ed-verhaal__tekst' ); }
				else if ( clientId === v.beeld ) { klassen.push( 'sfp-ed-verhaal__beeld' ); rijen = v.boven.length; }
				else if ( clientId === v.lead ) { klassen.push( 'sfp-ed-verhaal__boven', 'sfp-verhaal__lead', 'sfp-ed-verhaal__lead' ); meerTekst = v.meerTekst; }
				else if ( v.boven.indexOf( clientId ) >= 0 ) { klassen.push( 'sfp-ed-verhaal__boven' ); }
				else if ( v.meer.indexOf( clientId ) >= 0 ) {
					var n = v.meer.indexOf( clientId );
					klassen.push( 'sfp-ed-verhaal__meer' );
					if ( n < 3 ) { klassen.push( 'sfp-ed-verhaal__meer--eerste' ); }
					if ( 2 === n % 3 ) { klassen.push( 'sfp-ed-verhaal__meer--rechts' ); }
				}
				break;
			}
			return klassen.join( ' ' ) + '|' + rijen + '|' + meerTekst;
		}

		var metRol = wp.compose.createHigherOrderComponent( function ( BlockListBlock ) {
			return function ( props ) {
				var uitkomst = useSelect( function ( select ) { return rol( select, props.clientId ); }, [ props.clientId ] );
				var delen = uitkomst.split( '|' );
				if ( ! delen[ 0 ] ) {
					return el( BlockListBlock, props );
				}
				var wp2 = Object.assign( {}, props.wrapperProps || {} );
				wp2.className = ( ( wp2.className || '' ) + ' ' + delen[ 0 ] ).trim();
				var meerTekst = delen.slice( 2 ).join( '|' ) || MEER;
				if ( delen[ 0 ].indexOf( 'sfp-ed-verhaal__lead' ) >= 0 && meerTekst ) {
					wp2[ 'data-sfp-verhaal-meer' ] = meerTekst;
				}
				if ( +delen[ 1 ] > 0 ) {
					wp2.style = Object.assign( {}, wp2.style || {}, { '--sfp-ed-verhaal-rijen': delen[ 1 ] } );
				}
				return el( BlockListBlock, Object.assign( {}, props, { wrapperProps: wp2 } ) );
			};
		}, 'sfpCanvasRol' );
		wp.hooks.addFilter( 'editor.BlockListBlock', 'sfp-page-config/canvas-rol', metRol );
	}() );

}( window.wp ) );
