/**
 * SFP Beheer - het beheer van SFP Page Config
 *
 * Bouwt de schermen Overzicht, Pagina's, Onderdelen, Teksten, Onderhoud en
 * Cursusdata op uit window.sfpBeheer en bewaart via /sfp/v1/beheer. Geen
 * bouwstap en geen bibliotheek: gewone DOM-code, zodat het bestand leesbaar
 * blijft in de repo.
 *
 * Opbouw:
 *   1. hulpfuncties (el, api, flits, velden)
 *   2. kop en navigatie
 *   3. de schermen, elk een functie die een element teruggeeft
 *   4. start
 *
 * Elke aanroep naar de server geeft de volledige stand terug; die vervangt
 * de stand in S, waarna het scherm opnieuw wordt opgebouwd.
 */
(function () {
	'use strict';

	var S = window.sfpBeheer;
	var wortel = document.getElementById('sfp-beheer');
	if (!S || !wortel || !window.wp || !wp.apiFetch) {
		return;
	}

	/* =====================================================================
	 * 1. Hulpfuncties
	 * =================================================================== */

	/** Wat het scherm onthoudt tussen twee keer opbouwen. */
	var ui = {
		// Sinds 3.22.0 haalt elk scherm zijn eigen lijst op (paginas per 50, cursusdata).
		paginas: null,
		paginasBezig: false,
		cursusdata: null,
		scherm: 'overzicht',
		detail: '',
		filter: 'alles',
		lade: 0,
		knopSoort: 'coaching',
		artTab: 'kop',
		rvTab: 'weergave',
		rvBewerk: null,
		vvKeuze: 0,
		footer: null,
		cdOpen: 0,
		cdData: null,
		flits: null,
		open: {},
		koppeling: false,
		update: null
	};

	function el(tag, attrs, kids) {
		var n = document.createElement(tag);
		if (attrs) {
			Object.keys(attrs).forEach(function (k) {
				var v = attrs[k];
				if (v === null || v === undefined || v === false) return;
				if (k === 'text') n.textContent = v;
				else if (k === 'html') n.innerHTML = v;
				else if (k === 'klik') n.addEventListener('click', v);
				else if (k.indexOf('on') === 0 && typeof v === 'function') n.addEventListener(k.slice(2), v);
				else if (k === 'value') n.value = v;
				else if (k === 'checked' || k === 'disabled' || k === 'hidden' || k === 'open' || k === 'selected') n[k] = !!v;
				else n.setAttribute(k, v === true ? '' : v);
			});
		}
		(kids || []).forEach(function (k) {
			if (k === null || k === undefined || k === false) return;
			n.appendChild(typeof k === 'string' || typeof k === 'number' ? document.createTextNode(String(k)) : k);
		});
		return n;
	}

	function api(pad, methode, gegevens) {
		return wp.apiFetch({ path: '/sfp/v1/beheer' + pad, method: methode || 'GET', data: gegevens });
	}

	function foutTekst(e) {
		return (e && e.message) ? e.message : 'Dat is niet gelukt. Probeer het opnieuw.';
	}

	/** Een plek naast een knop waar "Opgeslagen" of een fout verschijnt. */
	function flitsPlek(sleutel) {
		var s = el('span', { class: 'sfpb-bewaard', role: 'status', 'data-flits': sleutel, hidden: true });
		if (ui.flits && ui.flits.sleutel === sleutel && Date.now() - ui.flits.tijd < 2500) {
			toonFlits(s, ui.flits.tekst, ui.flits.fout);
		}
		return s;
	}

	function toonFlits(plek, tekst, fout) {
		plek.textContent = tekst;
		plek.className = fout ? 'sfpb-mis' : 'sfpb-bewaard';
		plek.hidden = false;
		if (!fout) {
			setTimeout(function () { plek.hidden = true; }, 2200);
		}
	}

	/**
	 * Voer een aanroep uit vanuit een knop: knop even uit, stand bijwerken,
	 * scherm opnieuw opbouwen en naast de knop melden hoe het ging.
	 */
	function doe(knop, sleutel, belofte, klaarTekst, na) {
		if (knop) knop.disabled = true;
		return belofte.then(function (antwoord) {
			if (antwoord && antwoord.stand) S = antwoord.stand;
			else if (antwoord && antwoord.onderdelen) S = antwoord;
			ui.flits = { sleutel: sleutel, tekst: klaarTekst || 'Opgeslagen', tijd: Date.now(), fout: false };
			if (ui.paginas) ui.paginas.oud = true;
			if (ui.cursusdata) ui.cursusdata.oud = true;
			if (na) na(antwoord);
			teken();
			return antwoord;
		}, function (e) {
			if (knop) {
				knop.disabled = false;
				// Een schakelaar die niet is opgeslagen, springt terug.
				if (knop.getAttribute('role') === 'switch') knop.setAttribute('aria-checked', knop.getAttribute('aria-checked') === 'true' ? 'false' : 'true');
			}
			var plek = wortel.querySelector('[data-flits="' + sleutel + '"]');
			if (plek) toonFlits(plek, foutTekst(e), true);
			else window.alert(foutTekst(e));
		});
	}

	function bewaarInstellingen(knop, sleutel, wijzigingen, klaarTekst, na) {
		return doe(knop, sleutel, api('/instellingen', 'POST', wijzigingen), klaarTekst, na);
	}

	function kop(titel, intro, terug) {
		return el('div', { class: 'sfpb-kop' }, [
			el('h1', { text: titel }),
			intro ? el('p', { text: intro }) : null
		]);
	}

	function terugKnop() {
		return el('button', { class: 'sfpb-terug', type: 'button', text: 'Terug naar Onderdelen', klik: function () { ga('onderdelen'); } });
	}

	function veld(label, invoer, hulp, id) {
		if (id) invoer.id = id;
		return el('div', { class: 'sfpb-veld' }, [
			el('label', id ? { for: id, text: label } : { text: label }),
			invoer,
			hulp ? el('span', { class: 'sfpb-hulp', text: hulp }) : null
		]);
	}

	function tekstInvoer(waarde, placeholder, type) {
		return el('input', { type: type || 'text', value: waarde || '', placeholder: placeholder || '' });
	}

	function schakel(aan, tekst, bijWissel, uit) {
		var b = el('button', { class: 'sfpb-schakel', type: 'button', role: 'switch', 'aria-checked': aan ? 'true' : 'false', disabled: uit }, [
			el('span', { class: 'sfpb-spoor' }),
			el('span', { text: tekst })
		]);
		b.addEventListener('click', function () {
			var nu = b.getAttribute('aria-checked') !== 'true';
			b.setAttribute('aria-checked', nu ? 'true' : 'false');
			if (bijWissel) bijWissel(nu, b);
		});
		return b;
	}

	function pillen(opties, gekozen, bijKeuze, label) {
		var g = el('div', { class: 'sfpb-pillen', role: 'group', 'aria-label': label || '' });
		opties.forEach(function (o) {
			g.appendChild(el('button', { type: 'button', 'aria-pressed': o[0] === gekozen ? 'true' : 'false', text: o[1], klik: function () { bijKeuze(o[0]); } }));
		});
		return g;
	}

	/** Keuzelijst met de pagina's van de site. */
	function paginaKeuze(waarde, leeg, extra) {
		var s = el('select');
		if (leeg !== null && leeg !== undefined) s.appendChild(el('option', { value: '', text: leeg }));
		(extra || []).forEach(function (o) { s.appendChild(el('option', { value: o[0], text: o[1] })); });
		S.paginakeuze.forEach(function (p) { s.appendChild(el('option', { value: String(p.id), text: p.titel })); });
		// Een bewaarde pagina die niet meer in de lijst staat (concept, weg):
		// laat zien dat ze er niet meer is, in plaats van stil een andere te kiezen.
		if (waarde && !S.paginakeuze.some(function (p) { return p.id === Number(waarde); }) && !(extra || []).some(function (o) { return String(o[0]) === String(waarde); })) {
			s.appendChild(el('option', { value: String(waarde), text: 'Deze pagina is niet meer gepubliceerd' }));
		}
		s.value = waarde ? String(waarde) : '';
		if (s.selectedIndex < 0) s.selectedIndex = 0;
		return s;
	}

	function paginaTitel(id) {
		var p = S.paginakeuze.filter(function (x) { return x.id === Number(id); })[0];
		return p ? p.titel : '';
	}

	function status(goed, tekst) {
		return el('span', { class: 'sfpb-status' }, [el('span', { class: 'sfpb-stip ' + (goed === true ? 'sfpb-goed' : goed === false ? 'sfpb-fout' : '') }), tekst]);
	}

	function voorbeeld(inhoud) {
		return el('div', { class: 'sfpb-voorb' }, [el('span', { class: 'sfpb-label', text: 'Zo ziet het eruit' })].concat(inhoud));
	}

	function schets(n) {
		var uit = [];
		for (var i = 0; i < n; i++) uit.push(el('span', { class: 'sfpb-schets' + (i === n - 1 ? ' sfpb-kort' : '') }));
		return uit;
	}

	function onderdeel(id) {
		return S.onderdelen.filter(function (o) { return o.id === id; })[0] || {};
	}

	function datumTekst(d) {
		if (!d) return '';
		var dt = new Date(d + 'T12:00:00');
		if (isNaN(dt.getTime())) return d;
		var dagen = ['zo', 'ma', 'di', 'wo', 'do', 'vr', 'za'];
		var maanden = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];
		return dagen[dt.getDay()] + ' ' + dt.getDate() + ' ' + maanden[dt.getMonth()] + ' ' + dt.getFullYear();
	}

	function meervoud(n, een, meer) {
		return n + ' ' + (n === 1 ? een : meer);
	}

	/* =====================================================================
	 * 2. Kop en navigatie
	 * =================================================================== */

	function ga(scherm, detail) {
		ui.scherm = scherm;
		ui.detail = detail || '';
		ui.lade = 0;
		var hash = '#' + scherm + (detail ? '/' + detail : '');
		if (location.hash !== hash) {
			history.pushState(null, '', hash);
		}
		teken();
		window.scrollTo(0, 0);
	}

	function leesHash() {
		var h = (location.hash || '').replace('#', '').split('/');
		var bekend = ['overzicht', 'paginas', 'onderdelen', 'teksten', 'onderhoud', 'cursusdata'];
		if (S.functiebeheer) bekend.push('functies');
		ui.scherm = bekend.indexOf(h[0]) !== -1 ? h[0] : 'overzicht';
		ui.detail = ui.scherm === 'onderdelen' && h[1] ? h[1] : '';
	}

	function kopbalk() {
		var schermen = [['overzicht', 'Overzicht'], ['paginas', 'Pagina\'s'], ['onderdelen', 'Onderdelen'], ['teksten', 'Teksten'], ['onderhoud', 'Onderhoud']];
		if (S.functiebeheer) schermen.splice(3, 0, ['functies', 'Functies']);
		if (onderdeel('cursusdata').aan) schermen.splice(3, 0, ['cursusdata', 'Cursusdata']);
		var nav = el('nav', { class: 'sfpb-nav', 'aria-label': 'Schermen' });
		schermen.forEach(function (s) {
			var b = el('button', { type: 'button', text: s[1], 'aria-current': ui.scherm === s[0] ? 'page' : null, klik: function () { ga(s[0]); } });
			var dingen = S.controle.paginas.reduce(function (n, p) { return n + p.meldingen.length; }, 0);
			if (s[0] === 'overzicht' && dingen > 0) {
				b.appendChild(el('span', { class: 'sfpb-tel', text: String(dingen), 'aria-label': dingen + ' vragen aandacht' }));
			}
			nav.appendChild(b);
		});
		return el('header', { class: 'sfpb-top' }, [
			el('div', { class: 'sfpb-binnen' }, [
				el('div', { class: 'sfpb-rij1' }, [
					el('span', { class: 'sfpb-merknaam', text: 'SFP Beheer' }),
					el('span', { class: 'sfpb-site', text: S.site.host })
				]),
				nav
			])
		]);
	}

	/* =====================================================================
	 * 3. Schermen
	 * =================================================================== */

	/* ---------- Overzicht ---------- */

	function schermOverzicht() {
		var aandacht = S.controle.paginas.filter(function (p) { return p.meldingen.length; });
		var lijst = el('div', { class: 'sfpb-lijst' });
		aandacht.forEach(function (p) {
			p.meldingen.forEach(function (m) {
				lijst.appendChild(el('div', { class: 'sfpb-regel' }, [
					el('span', { class: 'sfpb-stip sfpb-fout' }),
					el('span', { class: 'sfpb-groei' }, [el('b', { text: p.titel }), ': ' + m.kort.charAt(0).toLowerCase() + m.kort.slice(1), el('br'), el('span', { class: 'sfpb-hulp', text: m.tekst })]),
					el('button', { class: 'sfpb-knop', type: 'button', text: m.actie === 'negeer' ? 'Bekijken' : 'Oplossen', klik: function () { ui.lade = p.id; ga2('paginas', p.id); } })
				]));
			});
		});
		var aantal = aandacht.reduce(function (n, p) { return n + p.meldingen.length; }, 0);
		var aandachtKaart = el('div', { class: 'sfpb-kaart' }, [
			el('h2', { text: aantal ? (aantal === 1 ? '1 ding vraagt je aandacht' : aantal + ' dingen vragen je aandacht') : 'Niets vraagt je aandacht' }),
			aantal ? lijst : status(true, 'Alle pagina\'s zijn in orde.')
		]);

		var aan = S.onderdelen.filter(function (o) { return o.aan; }).length;
		var oud = S.onderdelen.filter(function (o) { return o.oud; });
		var afw = S.afwijkingen;
		var normInhoud = el('div', { class: 'sfpb-stapel sfpb-krap' });
		if (!afw.length) {
			normInhoud.appendChild(status(true, 'Alles volgt de norm'));
		}
		afw.forEach(function (a, i) {
			normInhoud.appendChild(el('span', null, [a.label + ': ', el('b', { text: a.waarde }), el('br'), el('span', { class: 'sfpb-hulp', text: 'Norm: ' + (a.norm || '(leeg)') })]));
			normInhoud.appendChild(el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Terug naar de norm', klik: function () { doe(this, 'norm-' + a.pad, api('/norm', 'POST', { pad: a.pad }), 'Teruggezet', function () { ui.flits.sleutel = 'norm-klaar'; }); } }),
				flitsPlek('norm-' + a.pad)
			]));
		});
		normInhoud.appendChild(flitsPlek('norm-klaar'));

		return el('section', { class: 'sfpb-scherm' }, [
			kop('Overzicht', 'Wat op deze site je aandacht vraagt.'),
			aandachtKaart,
			el('div', { class: 'sfpb-raster sfpb-boven' }, [
				el('div', { class: 'sfpb-kaart' }, [
					el('span', { class: 'sfpb-hulp', text: 'Onderdelen' }),
					el('h2', { text: aan + ' aan, ' + (S.onderdelen.length - aan) + ' uit' }),
					oud.length ? el('span', { class: 'sfpb-hulp', text: oud.map(function (o) { return o.naam; }).join(' en ') + (oud.length === 1 ? ' draait' : ' draaien') + ' nog via de oude plugin.' }) : null,
					el('button', { class: 'sfpb-knop sfpb-tekst', type: 'button', style: 'align-self:flex-start', text: 'Bekijk de onderdelen', klik: function () { ga('onderdelen'); } })
				]),
				el('div', { class: 'sfpb-kaart' }, [
					el('span', { class: 'sfpb-hulp', text: 'Netwerknorm' }),
					el('h2', { text: afw.length ? (afw.length === 1 ? '1 instelling wijkt af' : afw.length + ' instellingen wijken af') : 'Geen afwijkingen' }),
					normInhoud
				]),
				el('div', { class: 'sfpb-kaart' }, [
					el('span', { class: 'sfpb-hulp', text: 'Versie' }),
					el('h2', { text: S.versie }),
					S.onderhoud.kanaal === 'proef' ? el('span', { class: 'sfpb-hulp', text: 'Deze site krijgt ook proefversies.' }) : null,
					el('button', { class: 'sfpb-knop sfpb-tekst', type: 'button', style: 'align-self:flex-start', text: 'Naar Onderhoud', klik: function () { ui.open.versie = true; ga('onderhoud'); } })
				])
			])
		]);
	}

	function ga2(scherm, lade) {
		ui.scherm = scherm;
		ui.detail = '';
		ui.lade = lade || 0;
		history.pushState(null, '', '#' + scherm);
		teken();
		window.scrollTo(0, 0);
	}

	/* ---------- Pagina's ---------- */

	/** De paginalijst per 50; bij een verouderde lijst opnieuw tot hetzelfde aantal. */
	function laadPaginas(opnieuw, meer) {
		if (ui.paginasBezig) return Promise.resolve();
		var nu = ui.paginas && !ui.paginas.oud ? ui.paginas : null;
		var per = 50;
		var pagina = meer && nu ? nu.pagina + 1 : 1;
		if (!meer && ui.paginas && ui.paginas.rijen.length > 50) per = ui.paginas.rijen.length;
		ui.paginasBezig = true;
		return api('/paginas?per=' + per + '&pagina=' + pagina + (opnieuw ? '&opnieuw=1' : '')).then(function (c) {
			var rijen = meer && nu ? nu.rijen.concat(c.paginas) : c.paginas;
			ui.paginas = { rijen: rijen, totaal: c.totaal, pagina: meer && nu ? pagina : Math.max(1, Math.ceil(rijen.length / 50)), aandacht: c.aandacht, overig_in_orde: c.overig_in_orde, oud: false };
			ui.paginasBezig = false;
			return null;
		}, function (e) { ui.paginasBezig = false; throw e; });
	}

	function schermPaginas() {
		if (!ui.paginas || ui.paginas.oud) {
			laadPaginas(false).then(function () { teken(); }, function () {});
			if (!ui.paginas) {
				return el('section', { class: 'sfpb-scherm' }, [kop('Pagina\'s', 'Wat er per pagina is ingesteld, en wat er nog ontbreekt.'), el('p', { class: 'sfpb-hulp', text: 'Pagina\'s laden…' })]);
			}
		}
		var P = ui.paginas;
		var alle = P.rijen;
		var aandacht = alle.filter(function (p) { return p.meldingen.length; });
		var toon = ui.filter === 'let' ? aandacht : alle;
		var lijst = el('div', { class: 'sfpb-lijst' });
		toon.forEach(function (p) {
			var meta = p.soortnaam + (p.knoptekst ? ' · knop onderaan: ' + p.knoptekst : '');
			var rij = el('div', { class: 'sfpb-regel sfpb-klik', tabindex: '0', role: 'button' }, [
				el('span', { class: 'sfpb-groei' }, [el('b', { text: p.titel }), el('br'), el('span', { class: 'sfpb-hulp', text: meta })]),
				p.meldingen.length ? status(false, p.meldingen[0].kort + (p.meldingen.length > 1 ? ' en nog ' + (p.meldingen.length - 1) : '')) : status(true, 'In orde')
			]);
			var open = function () { ui.lade = p.id; teken(); };
			rij.addEventListener('click', open);
			rij.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } });
			lijst.appendChild(rij);
		});
		if (!toon.length) {
			lijst.appendChild(el('div', { class: 'sfpb-regel' }, [status(true, ui.filter === 'let' ? 'Niets vraagt aandacht' : 'Deze site heeft nog geen pagina\'s.')]));
		}
		var scherm = el('section', { class: 'sfpb-scherm' }, [
			kop('Pagina\'s', 'Wat er per pagina is ingesteld, en wat er nog ontbreekt.'),
			el('div', { class: 'sfpb-rij sfpb-tussen' }, [
				pillen([['alles', 'Alles (' + P.totaal + ')'], ['let', 'Vraagt aandacht (' + P.aandacht + ')']], ui.filter, function (f) { ui.filter = f; teken(); }, 'Filter'),
				el('div', { class: 'sfpb-rij' }, [
					flitsPlek('opnieuw'),
					el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Controleer opnieuw', klik: function () {
						doe(this, 'opnieuw', laadPaginas(true), 'Gecontroleerd');
					} })
				])
			]),
			el('div', { class: 'sfpb-kaart' }, [lijst]),
			alle.length < P.totaal ? el('div', { class: 'sfpb-rij' }, [el('button', { class: 'sfpb-knop', type: 'button', text: 'Meer laden (' + alle.length + ' van ' + P.totaal + ')', klik: function () { this.disabled = true; laadPaginas(false, true).then(function () { teken(); }); } })]) : null,
			P.overig_in_orde ? el('p', { class: 'sfpb-hulp', text: meervoud(P.overig_in_orde, 'bericht of begrip is', 'berichten en begrippen zijn') + ' in orde en ' + (P.overig_in_orde === 1 ? 'staat' : 'staan') + ' niet in deze lijst.' }) : null
		]);
		if (ui.lade) {
			var pagina = alle.concat(S.controle.paginas).filter(function (p) { return p.id === ui.lade; })[0];
			if (pagina) scherm.appendChild(lade(pagina));
		}
		return scherm;
	}

	function lade(p) {
		var soortKeuze = el('select', { id: 'sfpb-lade-soort' });
		Object.keys(S.soorten).forEach(function (k) { soortKeuze.appendChild(el('option', { value: k, text: S.soorten[k].naam })); });
		soortKeuze.value = p.soort;
		var uitleg = el('span', { class: 'sfpb-hulp', text: S.soorten[p.soort] ? S.soorten[p.soort].uitleg : '' });

		var tekst = tekstInvoer(p.eigen.tekst, p.soort && S.knop[p.soort] ? (S.knop[p.soort].text || S.knop[p.soort].norm) : '');
		var doel = el('select', { id: 'sfpb-lade-doel' }, [
			el('option', { value: 'form', text: 'Het formulier op de pagina' }),
			el('option', { value: 'pagina', text: 'Een pagina van de site' }),
			el('option', { value: 'link', text: 'Een andere link' })
		]);
		doel.value = p.eigen.doel;
		var doelPagina = paginaKeuze(p.eigen.pagina, null);
		var doelLink = tekstInvoer(p.eigen.doel === 'link' ? p.eigen.link : '', 'Plak de link', 'url');
		var knopVak = el('div', { class: 'sfpb-stapel' }, [
			veld('Tekst op de knop onderaan', tekst, 'Leeg: de tekst van deze site voor deze soort pagina.', 'sfpb-lade-tekst'),
			el('div', { class: 'sfpb-veld' }, [el('label', { for: 'sfpb-lade-doel', text: 'De knop gaat naar' }), doel, doelPagina, doelLink, el('span', { class: 'sfpb-hulp', text: 'Het formulier vindt de plugin zelf.' })])
		]);
		function toon() {
			var dienst = soortKeuze.value !== '' && p.type === 'page';
			uitleg.textContent = S.soorten[soortKeuze.value] ? S.soorten[soortKeuze.value].uitleg : '';
			knopVak.hidden = !dienst || !onderdeel('knop').aan;
			doelPagina.hidden = doel.value !== 'pagina';
			doelLink.hidden = doel.value !== 'link';
			tekst.placeholder = dienst && S.knop[soortKeuze.value] ? (S.knop[soortKeuze.value].text || S.knop[soortKeuze.value].norm) : '';
		}
		soortKeuze.addEventListener('change', toon);
		doel.addEventListener('change', toon);
		toon();

		var meldingen = p.meldingen.map(function (m, i) {
			var knoppen = el('div', { class: 'sfpb-rij' });
			if (m.actie === 'bestemming') {
				knoppen.appendChild(el('span', { class: 'sfpb-hulp', text: p.type === 'page' ? 'Kies hieronder een andere bestemming, of zet een formulier op de pagina.' : 'Zet een formulier in de tekst, of kies in de editor een andere bestemming.' }));
			} else if (m.actie === 'cursusdata') {
				knoppen.appendChild(el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Naar Cursusdata', klik: function () { ui.cdOpen = p.id; ui.cdData = null; ui.cdInfo = null; ga('cursusdata'); } }));
			} else if (m.actie === 'editor') {
				knoppen.appendChild(el('a', { class: 'sfpb-knop sfpb-klein', href: p.bewerk, text: 'Open in de editor' }));
			}
			knoppen.appendChild(el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Dit is bewust, niet meer melden', klik: function () {
				doe(this, 'lade', api('/pagina/' + p.id, 'POST', { negeer: m.code }), 'Niet meer gemeld');
			} }));
			return el('div', { class: 'sfpb-let' }, [el('span', { text: m.tekst }), knoppen]);
		});

		return el('aside', { class: 'sfpb-lade', 'aria-label': 'Instellingen van de pagina' }, [
			el('div', { class: 'sfpb-rij sfpb-tussen' }, [
				el('h1', { style: 'font-size:22px', text: p.titel }),
				el('button', { class: 'sfpb-knop', type: 'button', text: 'Sluiten', klik: function () { ui.lade = 0; teken(); } })
			])
		].concat(meldingen, [
			p.type === 'page'
				? el('div', { class: 'sfpb-veld' }, [el('label', { for: 'sfpb-lade-soort', text: 'Soort pagina' }), soortKeuze, uitleg])
				: el('p', { class: 'sfpb-hulp', text: p.soortnaam + '. De soort van een bericht of begrip ligt vast.' }),
			knopVak,
			p.genegeerd ? el('div', { class: 'sfpb-rij' }, [
				el('span', { class: 'sfpb-hulp', text: p.genegeerd === 1 ? 'Voor deze pagina is één melding weggeklikt.' : 'Voor deze pagina zijn ' + p.genegeerd + ' meldingen weggeklikt.' }),
				el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Meld weer', klik: function () { doe(this, 'lade', api('/pagina/' + p.id, 'POST', { meld_weer: true }), 'Wordt weer gemeld'); } })
			]) : null,
			el('div', { class: 'sfpb-rij' }, [
				p.type === 'page' ? el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
					var gegevens = { soort: soortKeuze.value };
					if (!knopVak.hidden) {
						gegevens.tekst = tekst.value;
						gegevens.doel = doel.value;
						gegevens.pagina = doelPagina.value;
						gegevens.link = doelLink.value;
					}
					doe(this, 'lade', api('/pagina/' + p.id, 'POST', gegevens));
				} }) : null,
				flitsPlek('lade')
			]),
			el('div', { class: 'sfpb-rij' }, [
				el('a', { class: 'sfpb-knop', href: p.bewerk, text: 'Open in de editor' }),
				el('a', { class: 'sfpb-knop', href: p.link, target: '_blank', rel: 'noopener', text: 'Bekijk de pagina' })
			])
		]));
	}

	/* ---------- Onderdelen ---------- */

	function schermOnderdelen() {
		var raster = el('div', { class: 'sfpb-raster' });
		S.onderdelen.forEach(function (o) {
			// Snippetbeheer staat sinds 3.19.0 bij Onderhoud: geen onderdeel voor een redacteur.
			if (o.id === 'snippets') return;
			var vast = o.id === 'prijzen';
			var sw = vast ? el('span', { class: 'sfpb-zacht', text: 'Altijd aan' }) : schakel(o.aan, o.aan ? 'Aan' : 'Uit', function (nu, knop) {
				var w = {}; w[o.id] = nu;
				bewaarInstellingen(knop, 'od-' + o.id, { onderdelen: w });
			});
			if (!vast) sw.setAttribute('aria-label', o.naam + ' aan of uit');
			raster.appendChild(el('div', { class: 'sfpb-kaart' }, [
				el('h2', { text: o.naam }),
				el('p', { class: 'sfpb-zacht sfpb-groei', text: o.uitleg }),
				o.oud ? el('p', { class: 'sfpb-hulp', text: 'Draait nog via de plugin ' + o.oud + '. Dit onderdeel neemt het over zodra die plugin uit staat.' }) : null,
				el('div', { class: 'sfpb-rij sfpb-tussen' }, [
					el('div', { class: 'sfpb-rij' }, [sw, flitsPlek('od-' + o.id)]),
					o.detail ? el('button', { class: 'sfpb-knop', type: 'button', text: 'Instellen', klik: function () { o.id === 'cursusdata' ? ga('cursusdata') : ga('onderdelen', o.id); } }) : null
				])
			]));
		});
		return el('section', { class: 'sfpb-scherm' }, [
			kop('Onderdelen', 'Wat de plugin op deze site doet. Zet een onderdeel aan of uit, of stel het in.'),
			raster
		]);
	}

	/* ---------- Onderdeel: knop onderaan ---------- */

	/** Training zonder geplande groep (3.38.0): tekst en anker van het gesprek. */
	function wachtlijstVelden() {
		var W = S.knop_wachtlijst || {};
		var tekst = tekstInvoer(W.text || '', W.norm || '');
		var anker = tekstInvoer(W.anker || '', W.anker_norm || '');
		return el('div', { class: 'sfpb-stapel' }, [
			el('span', { class: 'sfpb-label', text: 'Zonder geplande groep (wachtlijststand)' }),
			veld('Tekst op de knop', tekst, 'Leeg: ' + (W.norm || 'de standaardtekst') + '.', 'sfpb-knop-wl-tekst'),
			veld('Anker van het gesprek', anker, 'Zonder #. Leeg: ' + (W.anker_norm || '') + '. Staat dat anker niet op de pagina, dan gaat de knop naar de boekkaart.', 'sfpb-knop-wl-anker'),
			el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop', type: 'button', text: 'Opslaan', klik: function () {
					bewaarInstellingen(this, 'knop-wl', { teksten: { knop_wachtlijst: tekst.value }, knop_wachtlijst_anker: anker.value });
				} }),
				flitsPlek('knop-wl')
			])
		]);
	}

	/* ---------- Onderdeel: formulierregel (3.38.0) ---------- */

	function detailFormulierregel() {
		var F = S.formulierregel || {};
		var gekozen = (F.gekozen || []).map(Number);
		var vakjes = (F.formulieren || []).map(function (f) {
			var v = el('input', { type: 'checkbox', value: String(f.id), checked: gekozen.indexOf(f.id) !== -1 });
			return el('label', { class: 'sfpb-vink' }, [v, el('span', { text: f.titel + ' (' + f.id + ')' })]);
		});
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Formulierregel', 'Onder de gekozen formulieren de regel: ' + (F.voorbeeld || 'Bel ... of mail naar ...') + '. Nummer en adres komen uit Contact.'),
			F.snippet ? el('p', { class: 'sfpb-hulp', text: 'Het snippet Formulieren: mail-link als fallback staat nog aan; zolang doet dat het en slaapt dit onderdeel.' }) : null,
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, vakjes.concat([
				el('p', { class: 'sfpb-hulp', text: 'De caches leegt de plugin niet: doe dat na opslaan.' }),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						var ids = vakjes.map(function (l) { return l.querySelector('input'); }).filter(function (v) { return v.checked; }).map(function (v) { return Number(v.value); });
						bewaarInstellingen(this, 'formulierregel', { formulierregel: { formulieren: ids } });
					} }),
					flitsPlek('formulierregel')
				])
			]))
		]);
	}

	function detailKnop() {
		var soort = ui.knopSoort;
		var k = S.knop[soort];
		var naam = S.soorten[soort].naam;
		var tekst = tekstInvoer(k.text, k.norm);
		var plak = el('div', { class: 'sfpb-plak', text: k.text || k.norm });
		tekst.addEventListener('input', function () { plak.textContent = tekst.value.trim() || k.norm; });

		var doelPagina = paginaKeuze(k.pagina, null);
		var doelLink = tekstInvoer(k.doel === 'link' ? k.link : '', 'Plak de link', 'url');
		var subPagina = el('div', { class: 'sfpb-sub sfpb-veld' }, [doelPagina]);
		var subLink = el('div', { class: 'sfpb-sub sfpb-veld' }, [doelLink]);
		doelPagina.setAttribute('aria-label', 'Kies een pagina');
		doelLink.setAttribute('aria-label', 'Plak de link');
		function radio(waarde, titel, hulp) {
			var r = el('input', { type: 'radio', name: 'sfpb-doel', value: waarde, checked: k.doel === waarde });
			r.addEventListener('change', toon);
			return el('label', null, [r, el('span', null, [el('b', { text: titel }), hulp ? el('br') : null, hulp ? el('span', { class: 'sfpb-hulp', text: hulp }) : null])]);
		}
		var keuzes = el('div', { class: 'sfpb-keuzes' }, [
			radio('form', 'Het formulier op de pagina', 'De plugin vindt het formulier zelf.'),
			radio('pagina', 'Een pagina van de site'), subPagina,
			radio('link', 'Een andere link'), subLink
		]);
		function gekozen() {
			var r = keuzes.querySelector('input[type=radio]:checked');
			return r ? r.value : 'form';
		}
		function toon() {
			subPagina.hidden = gekozen() !== 'pagina';
			subLink.hidden = gekozen() !== 'link';
		}
		toon();

		var voorbeeldPagina = S.controle.paginas.filter(function (p) { return p.soort === soort; })[0];

		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Knop onderaan', 'Op een telefoon blijft op een dienstpagina één knop in beeld. Hij verdwijnt zodra het formulier in beeld is.'),
			el('div', { class: 'sfpb-twee' }, [
				el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
					pillen(Object.keys(S.knop).map(function (t) { return [t, S.soorten[t].naam]; }), soort, function (t) { ui.knopSoort = t; teken(); }, 'Soort pagina'),
					veld('Tekst op de knop', tekst, 'Leeg: de standaardtekst van het netwerk.', 'sfpb-knop-tekst'),
					el('div', { class: 'sfpb-veld' }, [el('span', { class: 'sfpb-label', text: 'De knop gaat naar' }), keuzes]),
					el('p', { class: 'sfpb-hulp', text: 'Wil je het voor één pagina anders, dan doe je dat bij die pagina zelf, op het scherm Pagina\'s.' }),
					soort === 'training' ? wachtlijstVelden() : null,
					el('div', { class: 'sfpb-rij' }, [
						el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
							var w = { sticky_cta: {} };
							w.sticky_cta[soort] = { text: tekst.value, doel: gekozen(), pagina: doelPagina.value, link: doelLink.value };
							bewaarInstellingen(this, 'knop', w);
						} }),
						flitsPlek('knop')
					])
				]),
				voorbeeld([
					el('div', { class: 'sfpb-telefoon sfpb-m' }, [el('div', { class: 'sfpb-scherm2' }, [
						el('div', { class: 'sfpb-pag' }, [el('span', { class: 'sfpb-h1', text: voorbeeldPagina ? voorbeeldPagina.titel.replace(' (startpagina)', '') : naam })].concat(schets(5))),
						plak
					])])
				])
			])
		]);
	}

	/* ---------- Onderdeel: artikelen ---------- */

	/** Eén promokaart: de kaart van de site (artikel_promo) of de tweede kaart (artikel_promo2). */
	function promoKaart(p, basis) {
			var beeld = { id: p.beeld, url: p.beeld_url };
			var titel = tekstInvoer(p.titel);
			var label = tekstInvoer(p.label);
			var tekst = el('textarea', { value: p.tekst });
			var linktekst = tekstInvoer(p.linktekst);
			var doel = paginaKeuze(p.pagina || ((!p.pagina && p.url) ? 'link' : ''), 'Geen bestemming', [['link', 'Een andere link']]);
			var doelLink = tekstInvoer(p.url, 'Plak de link', 'url');
			var vorm = el('select', { id: 'sfpb-promo-vorm-' + basis });
			[['', 'Omslag (zoals een boek)'], ['rond', 'Ronde foto']].forEach(function (o) { vorm.appendChild(el('option', { value: o[0], text: o[1] })); });
			vorm.value = p.vorm || '';
			var vBeeld = el('img', { class: 'sfpb-omslag', alt: '' });
			var vKaart = el('div', { class: 'sfpb-mvak sfpb-promo' });
			var vLabel = el('span', { class: 'sfpb-op' });
			var vTitel = el('span', { class: 'sfpb-h3' });
			var vTekst = el('span');
			var vLink = el('span', { class: 'sfpb-pijl' });
			var klein = el('div', { class: 'sfpb-beeld', style: 'width:120px;background-size:contain;background-repeat:no-repeat' });
			var kiesKnop = el('button', { class: 'sfpb-knop', type: 'button' });
			var wegKnop = el('button', { class: 'sfpb-knop sfpb-tekst', type: 'button', text: 'Geen afbeelding', klik: function () { beeld.id = 0; beeld.url = ''; ververs(); } });
			function ververs() {
				vLabel.textContent = label.value; vLabel.hidden = !label.value;
				vTitel.textContent = titel.value || 'Titel van de kaart';
				vTekst.textContent = tekst.value; vTekst.hidden = !tekst.value;
				vLink.textContent = (linktekst.value || titel.value || 'Tekst van de link') + ' →';
				klein.style.backgroundImage = beeld.url ? 'url("' + beeld.url + '")' : '';
				if (beeld.url) vBeeld.src = beeld.url; else vBeeld.removeAttribute('src');
				vBeeld.hidden = !beeld.url;
				// Zelfde opbouw als de kaart op de site: een klein omslag met de tekst ernaast.
				vKaart.classList.toggle('sfpb-promo--zonder', !beeld.url);
				vKaart.classList.toggle('sfpb-promo--rond', vorm.value === 'rond');
				kiesKnop.textContent = beeld.url ? 'Kies een andere afbeelding' : 'Kies een afbeelding';
				wegKnop.hidden = !beeld.url;
				doelLink.hidden = doel.value !== 'link';
			}
			[titel, label, tekst, linktekst].forEach(function (n) { n.addEventListener('input', ververs); });
			doel.addEventListener('change', ververs);
			vorm.addEventListener('change', ververs);
			kiesKnop.addEventListener('click', function () {
				if (!wp.media) return;
				var kader = wp.media({ title: 'Kies een afbeelding', library: { type: 'image' }, multiple: false, button: { text: 'Gebruik deze afbeelding' } });
				kader.on('select', function () {
					var keuze = kader.state().get('selection').first().toJSON();
					beeld.id = keuze.id;
					beeld.url = (keuze.sizes && keuze.sizes.medium ? keuze.sizes.medium.url : keuze.url);
					ververs();
				});
				kader.open();
			});
			ververs();
			return el('div', { class: 'sfpb-twee' }, [
				el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
					el('div', { class: 'sfpb-rij' }, [el('div', { class: 'sfpb-m' }, [klein]), kiesKnop, wegKnop]),
					veld('Vorm van de afbeelding', vorm, null, 'sfpb-promo-vorm-' + basis),
					veld('Label boven de titel', label, 'Leeg: geen label.', 'sfpb-promo-label'),
					veld('Titel', titel, null, 'sfpb-promo-titel'),
					veld('Tekst', tekst, null, 'sfpb-promo-tekst'),
					veld('Tekst van de link', linktekst, 'Leeg: de titel.', 'sfpb-promo-linktekst'),
					el('div', { class: 'sfpb-veld' }, [el('label', { for: 'sfpb-promo-doel', text: 'De kaart gaat naar' }), (doel.id = 'sfpb-promo-doel', doel), doelLink, el('span', { class: 'sfpb-hulp', text: 'Zonder titel of bestemming is er geen kaart.' })]),
					el('div', { class: 'sfpb-rij' }, [
						el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
							var w = {};
							w[basis + '_beeld'] = beeld.id;
							w[basis + '_label'] = label.value;
							w[basis + '_titel'] = titel.value;
							w[basis + '_tekst'] = tekst.value;
							w[basis + '_linktekst'] = linktekst.value;
							w[basis + '_pagina'] = doel.value === 'link' ? '' : doel.value;
							w[basis + '_url'] = doel.value === 'link' ? doelLink.value : '';
							w[basis + '_vorm'] = vorm.value;
							bewaarInstellingen(this, 'art-promo', w);
						} }),
						flitsPlek('art-promo')
					])
				]),
				voorbeeld([el('div', { class: 'sfpb-m' }, [(vKaart.appendChild(vBeeld), vKaart.appendChild(el('div', { class: 'sfpb-promo-tekst' }, [vLabel, vTitel, vTekst, vLink])), vKaart)])])
			]);
	}

	/** Welke kaart elke vorm toont. Een pijler met een zelftest toont eerst die test. */
	function promoPerVorm(a) {
		var keuzes = [['site', 'De kaart van de site'], ['tweede', 'De tweede kaart'], ['geen', 'Geen kaart']];
		var rijen = [['artikel', 'Artikel', null], ['pijler', 'Pijler', 'Een pijler toont de zelftest van de site (onderdeel Zelftest) op de plek van het boek. Deze keuze geldt alleen als er geen zelftest is of de pijler er geen wil.'], ['begrip', 'Begrip', null], ['tool', 'Tool', 'Een tool heeft standaard geen kaart.']];
		var lijsten = rijen.map(function (r) {
			var s = el('select', { id: 'sfpb-promo-per-' + r[0] });
			keuzes.forEach(function (k) { s.appendChild(el('option', { value: k[0], text: k[1] })); });
			var nu = a.promoVorm && a.promoVorm[r[0]] ? a.promoVorm[r[0]] : (r[0] === 'tool' ? 'geen' : 'site');
			s.value = nu;
			s.dataset.vorm = r[0];
			return veld(r[1], s, r[2], 'sfpb-promo-per-' + r[0]);
		});
		return el('div', { class: 'sfpb-stapel sfpb-ruim' }, lijsten.concat([
			el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
					var w = {};
					lijsten.forEach(function (vd) { var s = vd.querySelector('select'); w['promo_vorm_' + s.dataset.vorm] = s.value; });
					bewaarInstellingen(this, 'art-promo-vorm', w);
				} }),
				flitsPlek('art-promo-vorm')
			])
		]));
	}

	function detailArtikel() {
		var a = S.artikel;
		var tabs = pillen([['kop', 'Kopkaart'], ['factcheck', 'Factcheck'], ['promo', 'Promokaart'], ['vervolg', 'Vervolg per pijler'], ['aff', 'Affiliatelinks']], ui.artTab, function (t) { ui.artTab = t; teken(); }, 'Onderwerp');
		var paneel;

		if (ui.artTab === 'kop') {
			var bron = { aan: a.voorkeursbron, leestekens: a.leestekens };
			var linkVeld = function (sleutel, label, hulp) {
				var huidig = a.links[sleutel];
				var extra = (!huidig.pagina && huidig.url) ? [['url', 'Huidige link: ' + huidig.url]] : [];
				var s = paginaKeuze(huidig.pagina || (extra.length ? 'url' : ''), 'Geen pagina gekozen', extra);
				s.dataset.sleutel = sleutel;
				return veld(label, s, hulp, 'sfpb-art-' + sleutel);
			};
			var velden = [
				linkVeld('factcheck', 'Pagina over factchecken', 'Reserve voor het label Gefactcheckt als er geen redactionele verantwoording is gekozen.'),
				linkVeld('redactie', 'Redactionele verantwoording', 'Onder het artikel en achter het label Gefactcheckt; leeg: geen link.'),
				linkVeld('bibliografie', 'Bibliografie', 'Leeg: geen link onder het artikel.')
			];
			var v = a.voorbeeld;
			paneel = el('div', { class: 'sfpb-twee' }, [
				el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
					schakel(a.voorkeursbron, 'Toon de actie Voorkeursbron bij Google', function (nu) { bron.aan = nu; }),
					schakel(a.leestekens, 'Trek leestekens in de titel naar het woord ernaast', function (nu) { bron.leestekens = nu; }),
					el('span', { class: 'sfpb-hulp', text: 'Voor een titelletter waarin elk teken even breed is, zoals op DGA, DST, SLB, SwS en FL. Dubbele punt, komma, punt en koppelteken staan dan niet meer los.' })
				].concat(velden, [
					el('div', { class: 'sfpb-rij' }, [
						el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
							var w = { artikel_voorkeursbron: bron.aan, kop_leestekens: bron.leestekens };
							velden.forEach(function (vd) {
								var s = vd.querySelector('select');
								if (s.value === 'url') return;
								w['artikel_' + s.dataset.sleutel + '_pagina'] = s.value;
								// Een gekozen pagina of "geen" vervangt de oude link.
								w['artikel_' + s.dataset.sleutel + '_url'] = '';
							});
							bewaarInstellingen(this, 'art-kop', w);
						} }),
						flitsPlek('art-kop')
					])
				])),
				voorbeeld([el('div', { class: 'sfpb-m sfpb-stapel sfpb-krap' }, v.titel ? [
					v.pijler ? el('span', { class: 'sfpb-op', text: v.pijler }) : null,
					el('span', { class: 'sfpb-h1', text: v.titel }),
					v.auteur ? el('span', { text: v.auteur }) : null,
					el('span', { style: 'font-size:14px' }, [v.meta + ' · ', el('b', { style: 'color:var(--sfp-b-primair)', text: v.gecheckt })])
				] : [el('span', { class: 'sfpb-hulp', text: 'Nog geen artikel om te tonen.' })].concat(schets(3)))])
			]);
		} else if (ui.artTab === 'promo') {
			var promoTab = ui.promoTab || 'site';
			paneel = el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				pillen([['site', 'Kaart van de site'], ['tweede', 'Tweede kaart'], ['vorm', 'Per vorm']], promoTab, function (t) { ui.promoTab = t; teken(); }, 'Kaart'),
				promoTab === 'vorm' ? promoPerVorm(a) : promoKaart(promoTab === 'tweede' ? a.promo2 : a.promo, promoTab === 'tweede' ? 'artikel_promo2' : 'artikel_promo')
			]);
		} else if (ui.artTab === 'vervolg') {
			paneel = paneelVervolg();
		} else if (ui.artTab === 'factcheck') {
			paneel = paneelFactcheck();
		} else {
			var patronen = a.patronen.slice();
			var chips = el('div', { class: 'sfpb-rij' });
			var nieuw = tekstInvoer('', 'Een stukje dat in de link voorkomt');
			nieuw.style.maxWidth = '300px';
			nieuw.id = 'sfpb-aff-nieuw';
			var bewaarPatronen = function (knop, lijst) { bewaarInstellingen(knop, 'art-aff', { affiliate_patronen: lijst }); };
			patronen.forEach(function (pt) {
				chips.appendChild(el('span', { class: 'sfpb-chip' }, [pt, el('button', { type: 'button', 'aria-label': pt + ' weghalen', text: '×', klik: function () { bewaarPatronen(this, patronen.filter(function (x) { return x !== pt; })); } })]));
			});
			if (!patronen.length) chips.appendChild(el('span', { class: 'sfpb-hulp', text: 'Nog geen herkenning ingesteld. Er komt dan nooit een melding.' }));
			// Een stukje dat op geen enkel artikel een link vindt, is waarschijnlijk verkeerd getypt.
			var treffers = a.treffers || {};
			var zonder = patronen.filter(function (pt) { return treffers[pt] === 0; });
			var voeg = function () {
				var w = nieuw.value.trim();
				if (!w) { nieuw.focus(); return; }
				bewaarPatronen(this, patronen.indexOf(w) === -1 ? patronen.concat([w]) : patronen);
			};
			nieuw.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); voeg.call(null); } });
			paneel = el('div', { class: 'sfpb-twee' }, [
				el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
					el('div', { class: 'sfpb-veld' }, [
						el('label', { for: 'sfpb-aff-nieuw', text: 'Een affiliatelink herken je aan' }),
						chips,
						el('div', { class: 'sfpb-rij' }, [nieuw, el('button', { class: 'sfpb-knop', type: 'button', text: 'Toevoegen', klik: voeg }), flitsPlek('art-aff')]),
						el('span', { class: 'sfpb-hulp', text: 'Staat zo\'n link in een artikel of een tooltip, dan komt er vanzelf een melding bij. De tekst van de melding staat bij Teksten.' })
					]),
					zonder.length ? el('div', { class: 'sfpb-let' }, [el('span', { text: (zonder.length === 1 ? zonder[0] + ' vindt' : zonder.join(', ') + ' vinden') + ' op geen enkel gepubliceerd artikel een link. Klopt het stukje? Een sterretje staat voor een willekeurig stuk van de link, bijvoorbeeld managementboek.nl*affiliate.' })]) : null,
					(!a.affiliate.regel || !a.affiliate.uitleg) ? el('div', { class: 'sfpb-let' }, [el('span', { text: 'Voor de taal van deze site is nog geen tekst voor de melding ingevuld. Zonder tekst komt er geen melding.' }), el('div', { class: 'sfpb-rij' }, [el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Naar Teksten', klik: function () { ui.open['tk-Artikelen'] = true; ga('teksten'); } })])]) : null
				]),
				voorbeeld([el('div', { class: 'sfpb-m sfpb-stapel sfpb-krap' }, [el('span', { style: 'font-size:14px' }, [(a.voorbeeld.meta ? a.voorbeeld.meta + ' · ' : '') + a.voorbeeld.gecheckt + ' · ', el('b', { style: 'color:var(--sfp-b-primair)', text: a.affiliate.regel || '(geen tekst)' })])])])
			]);
		}

		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Artikelen', 'Wat er vanzelf om elk artikel heen staat.'),
			tabs,
			paneel
		]);
	}

	/* ---------- Artikelen: Factcheck (sinds 3.44.0) ---------- */

	/**
	 * Welke artikelen en begrippen een vastgelegde controle hebben, een
	 * controle per artikel, en de startvulling: één datum voor alles wat nog
	 * geen controle heeft (besluit Stephan 10-11-2026).
	 */
	function paneelFactcheck() {
		if (!ui.fc || ui.fc.oud) {
			if (!ui.fcBezig) {
				ui.fcBezig = true;
				api('/factcheck').then(function (d) { ui.fc = d; ui.fcBezig = false; teken(); }, function () { ui.fcBezig = false; ui.fc = { fout: true }; teken(); });
			}
			if (!ui.fc) return el('p', { class: 'sfpb-hulp', text: 'Artikelen laden…' });
		}
		if (ui.fc.fout) return el('p', { class: 'sfpb-mis', text: 'De lijst kon niet worden geladen. Ververs de pagina.' });
		var F = ui.fc;
		var bekend = function (id) { return F.controleurs.some(function (u) { return u.id === id; }); };
		if (!bekend(ui.fcDoor)) ui.fcDoor = bekend(F.standaard) ? F.standaard : 0;

		var door = el('select', { id: 'sfpb-fc-door' });
		door.appendChild(el('option', { value: '0', text: 'Kies wie controleerde' }));
		F.controleurs.forEach(function (u) { door.appendChild(el('option', { value: String(u.id), text: u.naam, selected: u.id === ui.fcDoor })); });
		door.addEventListener('change', function () { ui.fcDoor = parseInt(door.value, 10) || 0; teken(); });
		var naam = (F.controleurs.filter(function (u) { return u.id === ui.fcDoor; })[0] || {}).naam || '';
		var verwerk = function (antw) { if (antw && antw.lijst) { ui.fc = antw.lijst; } };

		var start = null;
		if (F.zonder) {
			var datum = tekstInvoer(ui.fcDatum || '', '', 'date');
			datum.max = F.vandaag;
			datum.id = 'sfpb-fc-datum';
			datum.addEventListener('input', function () { ui.fcDatum = datum.value; knop.disabled = !(ui.fcDoor && datum.value && datum.value <= F.vandaag); });
			var knop = el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Vastleggen voor ' + meervoud(F.zonder, 'artikel', 'artikelen'), disabled: !(ui.fcDoor && ui.fcDatum && ui.fcDatum <= F.vandaag), klik: function () {
				if (!window.confirm('Een controle door ' + naam + ' op ' + datumTekst(datum.value) + ' vastleggen voor ' + meervoud(F.zonder, 'artikel', 'artikelen') + ' zonder controle?')) return;
				doe(this, 'fc-start', api('/factcheck/start', 'POST', { door: ui.fcDoor, datum: datum.value }), 'Vastgelegd', verwerk);
			} });
			start = el('div', { class: 'sfpb-kaart sfpb-stapel' }, [
				el('h2', { text: 'Bestaande artikelen in één keer' }),
				el('p', { class: 'sfpb-hulp', text: 'Elk artikel en begrip zonder vastgelegde controle krijgt deze datum en deze controleur; artikelen met een controle blijven zoals ze zijn.' }),
				veld('Datum van de controle', datum, null),
				el('div', { class: 'sfpb-rij' }, [knop, flitsPlek('fc-start')])
			]);
		}

		var lijst = el('div', { class: 'sfpb-lijst' });
		F.items.forEach(function (it) {
			var tekst = it.laatste ? 'Gecontroleerd op ' + datumTekst(it.laatste.datum) + ' door ' + it.laatste.naam + (it.later ? '; daarna inhoudelijk herzien' : '') : 'Nog geen controle vastgelegd';
			lijst.appendChild(el('div', { class: 'sfpb-regel' }, [
				el('span', { class: 'sfpb-stip ' + (it.laatste ? 'sfpb-goed' : '') }),
				el('span', { class: 'sfpb-groei' }, [el('a', { href: it.link, target: '_blank', rel: 'noopener', text: it.titel }), it.soort === 'Begrip' ? el('span', { class: 'sfpb-tag', text: 'begrip' }) : null, el('br'), el('span', { class: 'sfpb-hulp', text: tekst })]),
				flitsPlek('fc-' + it.id),
				el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Vandaag gecontroleerd', disabled: !ui.fcDoor || (it.laatste && it.laatste.datum === F.vandaag), klik: function () {
					doe(this, 'fc-' + it.id, api('/factcheck/' + it.id, 'POST', { door: ui.fcDoor, datum: F.vandaag }), 'Vastgelegd', verwerk);
				} }),
				it.bewerk ? el('a', { class: 'sfpb-knop sfpb-klein', href: it.bewerk, text: 'Bewerken' }) : null
			]));
		});
		if (!F.items.length) lijst.appendChild(el('div', { class: 'sfpb-regel' }, [el('span', { class: 'sfpb-hulp', text: 'Deze site heeft nog geen gepubliceerde artikelen.' })]));

		return el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
			el('div', { class: 'sfpb-kaart sfpb-stapel' }, [
				el('h2', { text: F.met + ' van ' + meervoud(F.items.length, 'artikel', 'artikelen') + ' met een vastgelegde controle' }),
				el('p', { class: 'sfpb-hulp', text: 'Met een controle opent het label Gefactcheckt een paneel met de controleur en de geschiedenis; zonder controle linkt het naar de redactionele verantwoording.' }),
				veld('Gecontroleerd door', door, 'Geldt voor de knoppen hieronder.')
			]),
			start,
			lijst
		]);
	}

	function paneelVervolg() {
		var lijst = el('div', { class: 'sfpb-lijst' });
		var metVoorbeeld = S.vervolg.filter(function (r) { return r.vervolg && r.vervolg.html; });
		var gekozen = metVoorbeeld.filter(function (r) { return r.id === ui.vvKeuze; })[0] || metVoorbeeld[0];
		S.vervolg.forEach(function (r) {
			var hulp, knop;
			if (r.vervolg) {
				var v = r.vervolg;
				hulp = v.vlakken ? (v.vlakken === 1 ? 'Eén vlak' : (v.vlakken === 2 ? 'Twee vlakken' : v.vlakken + ' vlakken')) + (v.labels.length ? ': ' + v.labels.join(' en ') : '') : 'Nog leeg.';
				if (v.status !== 'publish') hulp += ' Concept: nog niet zichtbaar op de site.';
				knop = el('a', { class: 'sfpb-knop', href: v.bewerk, text: 'Bewerken' });
			} else if (r.astra) {
				hulp = 'Staat nu in de Astra-layout "' + r.astra.titel + '". Neem het over om het hier te beheren; de layout wordt dan een concept.';
				knop = el('button', { class: 'sfpb-knop', type: 'button', text: 'Overnemen', klik: function () {
					doe(this, 'vv-' + r.id, api('/vervolg/overnemen', 'POST', { layout: r.astra.id, pijler: r.id }), 'Overgenomen', function () { ui.vvKeuze = r.id; });
				} });
			} else {
				hulp = 'Nog geen vervolg. Artikelen in deze pijler krijgen het vervolg van de pijler erboven, of eindigen zonder.';
				knop = el('button', { class: 'sfpb-knop', type: 'button', text: 'Vervolg maken', klik: function () {
					var b = this; b.disabled = true;
					api('/vervolg', 'POST', { pijler: r.id }).then(function (antw) { window.location.href = antw.bewerk; }, function (e) { b.disabled = false; window.alert(foutTekst(e)); });
				} });
			}
			var rij = el('div', { class: 'sfpb-regel' + (r.niveau ? ' sfpb-inspring-' + Math.min(2, r.niveau) : '') }, [
				el('span', { class: 'sfpb-groei' }, [el('b', { text: r.naam }), ' ', el('span', { class: 'sfpb-hulp', text: '(' + meervoud(r.artikelen, 'artikel', 'artikelen') + ')' }), el('br'), el('span', { class: 'sfpb-hulp', text: hulp })]),
				flitsPlek('vv-' + r.id),
				(r.vervolg && r.vervolg.html && gekozen && gekozen.id !== r.id) ? el('button', { class: 'sfpb-knop sfpb-tekst', type: 'button', text: 'Toon voorbeeld', klik: function () { ui.vvKeuze = r.id; teken(); } }) : null,
				knop
			]);
			lijst.appendChild(rij);
		});
		if (!S.vervolg.length) {
			lijst.appendChild(el('div', { class: 'sfpb-regel' }, [el('span', { class: 'sfpb-hulp', text: 'Deze site heeft nog geen pijlers. Een pijler is een categorie van artikelen.' })]));
		}
		var voorb = gekozen
			? [el('span', { class: 'sfpb-hulp', text: 'Vervolg van ' + gekozen.naam }), el('div', { class: 'sfpb-m' }, [el('style', { text: S.vervolg_css }), el('div', { html: gekozen.vervolg.html })])]
			: [el('div', { class: 'sfpb-m' }, [el('div', { class: 'sfpb-donker' }, schets(3))]), el('span', { class: 'sfpb-hulp', text: 'Hier verschijnt het vervolg zodra een pijler er een heeft.' })];
		return el('div', { class: 'sfpb-twee' }, [
			el('div', { class: 'sfpb-stapel' }, [
				el('p', { class: 'sfpb-hulp', text: 'Onder elk artikel staat het vervolg van zijn pijler: wat de lezer hierna kan doen. Je bewerkt een vervolg in de editor, met het blok Vervolg.' }),
				(S.vervolg_algemeen || []).length ? el('div', { class: 'sfpb-let' }, [el('span', { text: 'De Astra-layout "' + S.vervolg_algemeen.join('", "') + '" zet een vervolg onder alle artikelen. Zolang die layout gepubliceerd is, toont de plugin zelf geen vervolg, zodat het er niet twee keer staat.' })]) : null,
				lijst
			]),
			voorbeeld(voorb)
		]);
	}

	/* ---------- Onderdeel: reviews ---------- */

	function detailReviews() {
		var r = S.reviews;
		var tabs = pillen([['weergave', 'Weergave'], ['eigen', 'Eigen reviews'], ['google', 'Koppeling met Google']], ui.rvTab, function (t) { ui.rvTab = t; ui.rvBewerk = null; teken(); }, 'Onderwerp');
		var links;
		var keuze = { layout: r.opties.layout, summary: r.opties.summary };

		var vKop = el('div', { class: 'sfpb-stapel', style: 'gap:2px' });
		var vKaarten = el('div', { style: 'display:grid;gap:10px' });
		function sterren(n) { return '★★★★★'.slice(0, n) + '☆☆☆☆☆'.slice(0, 5 - n); }
		function tekenVoorbeeld() {
			vKop.innerHTML = ''; vKaarten.innerHTML = '';
			if (r.stand.verbonden && (keuze.summary || keuze.layout === 'cijfer')) {
				vKop.appendChild(el('span', { class: 'sfpb-h3', text: r.stand.oordeel }));
				vKop.appendChild(el('span', null, [el('b', { style: 'color:var(--sfp-b-primair)', text: r.stand.cijfer_tekst }), ' ', el('span', { class: 'sfpb-ster', 'aria-hidden': 'true', text: sterren(Math.round(r.stand.cijfer)) })]));
				if (r.stand.basis) vKop.appendChild(el('span', { style: 'font-size:14px', text: r.stand.basis }));
			}
			if (keuze.layout === 'cijfer') return;
			var n = keuze.layout === 'grid' ? 3 : 1;
			vKaarten.style.gridTemplateColumns = keuze.layout === 'grid' ? 'repeat(auto-fit,minmax(130px,1fr))' : '1fr';
			var lijst = r.voorbeeld.slice(0, n);
			if (!lijst.length) {
				vKaarten.appendChild(el('span', { class: 'sfpb-hulp', text: 'Nog geen reviews om te tonen.' }));
			}
			lijst.forEach(function (rv) {
				vKaarten.appendChild(el('div', { class: 'sfpb-mvak' }, keuze.layout === 'banner'
					? [el('b', { text: rv.author }), el('span', { class: 'sfpb-ster', 'aria-hidden': 'true', text: sterren(rv.rating) })]
					: [el('span', { class: 'sfpb-ster', 'aria-hidden': 'true', text: sterren(rv.rating) }), el('span', { text: rv.text }), el('span', { style: 'font-size:14px', text: rv.author + (rv.time ? ' · ' + rv.time : '') })]));
			});
		}

		if (ui.rvTab === 'weergave') {
			var vormen = el('div', { class: 'sfpb-vormen' });
			var opties = [['slider', 'Eén tegelijk', '<i></i>', ''], ['grid', 'Naast elkaar', '<i></i><i></i><i></i>', ''], ['banner', 'Namen met sterren', '<i style="flex:.5"></i><i style="flex:.5"></i>', '']];
			if (!r.oud) opties.push(['cijfer', 'Alleen het cijfer', '<i style="flex:.45"></i>', 'sfpb-onder']);
			opties.forEach(function (o) {
				var b = el('button', { type: 'button', 'aria-pressed': keuze.layout === o[0] ? 'true' : 'false' }, [el('span', { class: 'sfpb-mini ' + o[3], html: o[2] }), el('span', { text: o[1] })]);
				b.addEventListener('click', function () {
					keuze.layout = o[0];
					Array.prototype.forEach.call(vormen.children, function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
					tekenVoorbeeld();
				});
				vormen.appendChild(b);
			});
			var min = el('select', null, [5, 4, 3, 2, 1].map(function (n) { return el('option', { value: String(n), text: n === 1 ? '1 ster' : n + ' sterren' }); }));
			min.value = String(r.opties.min_stars);
			var vanaf = el('input', { type: 'number', min: '0', max: '1000', step: '1', inputmode: 'numeric' });
			vanaf.value = String(r.opties.aantal_vanaf === undefined ? 25 : r.opties.aantal_vanaf);
			links = el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				vormen,
				veld('Toon reviews vanaf', min, null, 'sfpb-rv-min'),
				schakel(r.opties.summary, 'Toon het cijfer boven de reviews', function (nu) { keuze.summary = nu; tekenVoorbeeld(); }),
				veld('Toon het aantal reviews vanaf', vanaf, 'Daaronder staan alleen het cijfer en de sterren, in de held, bij de reviewkop en boven de reviews. De Feitelijke verantwoording toont het aantal altijd. 0 of 1: altijd tonen.', 'sfpb-rv-vanaf'),
				el('p', { class: 'sfpb-hulp', text: 'Je plaatst reviews met het blok Reviews.' }),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						doe(this, 'rv-weergave', api('/reviews', 'POST', { layout: keuze.layout, min_stars: min.value, summary: keuze.summary, aantal_vanaf: vanaf.value }));
					} }),
					flitsPlek('rv-weergave')
				])
			]);
		} else if (ui.rvTab === 'eigen') {
			var lijst = el('div', { class: 'sfpb-lijst' });
			r.eigen.forEach(function (rv) {
				lijst.appendChild(el('div', { class: 'sfpb-regel' }, [
					el('span', { class: 'sfpb-groei' }, [el('b', { text: rv.author }), ' · ' + (rv.rating === 1 ? '1 ster' : rv.rating + ' sterren'), el('br'), el('span', { class: 'sfpb-hulp', text: (rv.datum ? datumTekst(rv.datum) : (rv.time || 'zonder datum')) + ' · ' + (rv.text || '').slice(0, 90) + ((rv.text || '').length > 90 ? '…' : '') })]),
					r.oud ? null : el('button', { class: 'sfpb-knop', type: 'button', text: 'Bewerken', klik: function () { ui.rvBewerk = rv; teken(); } })
				]));
			});
			if (!r.eigen.length) lijst.appendChild(el('div', { class: 'sfpb-regel' }, [el('span', { class: 'sfpb-hulp', text: 'Nog geen eigen reviews.' })]));
			var formulier = null;
			if (ui.rvBewerk && !r.oud) {
				var b = ui.rvBewerk;
				var naam = tekstInvoer(b.author);
				var ster = el('select', null, [5, 4, 3, 2, 1].map(function (n) { return el('option', { value: String(n), text: n === 1 ? '1 ster' : n + ' sterren' }); }));
				ster.value = String(b.rating || 5);
				var datum = el('input', { type: 'date', value: b.datum || '' });
				var rtekst = el('textarea', { value: b.text || '' });
				var vermelding = tekstInvoer(b.vermelding || '', 'bijvoorbeeld: Vertaald uit het Nederlands.');
				formulier = el('div', { class: 'sfpb-groepvak' }, [
					el('h2', { text: b.id ? 'Review bewerken' : 'Review toevoegen' }),
					veld('Naam', naam, null, 'sfpb-rv-naam'),
					veld('Sterren', ster, null, 'sfpb-rv-ster'),
					veld('Datum van de review', datum, b.id && !b.datum && b.time ? 'Nu staat er: ' + b.time + '. Met een datum blijft de ouderdom vanzelf kloppen.' : 'De site toont hoe lang geleden dat is.', 'sfpb-rv-datum'),
					veld('Tekst', rtekst, null, 'sfpb-rv-tekst'),
					veld('Vermelding', vermelding, 'Komt klein onder de naam, bijvoorbeeld dat de review vertaald is. Leeg: geen vermelding.', 'sfpb-rv-vermelding'),
					el('div', { class: 'sfpb-rij' }, [
						el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: b.id ? 'Opslaan' : 'Toevoegen', klik: function () {
							doe(this, 'rv-eigen', api('/reviews/eigen', 'POST', { id: b.id || '', author: naam.value, rating: ster.value, datum: datum.value, text: rtekst.value, vermelding: vermelding.value, time: b.time || '' }), null, function () { ui.rvBewerk = null; });
						} }),
						el('button', { class: 'sfpb-knop', type: 'button', text: 'Annuleren', klik: function () { ui.rvBewerk = null; teken(); } }),
						b.id ? el('button', { class: 'sfpb-knop sfpb-weg', type: 'button', text: 'Weghalen', klik: function () {
							if (!window.confirm('Deze review weghalen?')) return;
							doe(this, 'rv-eigen', api('/reviews/eigen/weg', 'POST', { id: b.id }), 'Weggehaald', function () { ui.rvBewerk = null; });
						} }) : null,
						flitsPlek('rv-eigen')
					])
				]);
			}
			links = el('div', { class: 'sfpb-stapel' }, [
				r.oud ? el('div', { class: 'sfpb-weet' }, [el('span', { text: 'Eigen reviews bewerk je hier zodra de plugin SFP Google Reviews uit staat. Tot die tijd beheer je ze in die plugin.' })]) : null,
				lijst,
				formulier,
				(!formulier && !r.oud) ? el('div', { class: 'sfpb-rij' }, [el('button', { class: 'sfpb-knop', type: 'button', text: 'Review toevoegen', klik: function () { ui.rvBewerk = { rating: 5, datum: new Date().toISOString().slice(0, 10) }; teken(); } }), flitsPlek('rv-eigen')]) : null
			]);
		} else {
			var st = r.stand;
			links = el('div', { class: 'sfpb-stapel' }, [
				status(st.verbonden ? true : (st.ingesteld ? null : false), st.verbonden ? 'Verbonden met Google' : (st.ingesteld ? 'Ingesteld, nog niets opgehaald' : 'Nog niet verbonden')),
				st.verbonden ? el('p', { text: st.cijfer_tekst + ' op basis van ' + st.aantal + (st.aantal === 1 ? ' review.' : ' reviews.') }) : null,
				st.ingesteld ? el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Nu ophalen', klik: function () { doe(this, 'rv-haal', api('/reviews/ophalen', 'POST', {}), 'Opgehaald'); } }),
					flitsPlek('rv-haal')
				]) : null,
				el('p', { class: 'sfpb-hulp', text: 'De koppeling zelf is eenmalig ingesteld en staat bij Onderhoud.' })
			]);
		}

		tekenVoorbeeld();
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Reviews', 'Reviews van Google en je eigen reviews.'),
			r.oud ? el('div', { class: 'sfpb-weet' }, [el('span', { text: 'Reviews draaien nog via de plugin SFP Google Reviews. Wat je bij Weergave en bij de koppeling instelt, geldt nu al. De nieuwe opmaak en teksten per taal gaan in zodra die plugin uit staat.' })]) : null,
			tabs,
			el('div', { class: 'sfpb-twee' }, [links, voorbeeld([el('div', { class: 'sfpb-m sfpb-stapel', style: 'gap:12px' }, [vKop, vKaarten])])])
		]);
	}

	/* ---------- Onderdeel: tooltips ---------- */

	function detailTooltips() {
		var voorbeeldTekst = { nl: ['De meeste sprekers overschatten het ', 'spotlighteffect', '.', 'Het gevoel dat iedereen je fouten ziet. Dat gebeurt zelden.'], en: ['Most speakers overestimate the ', 'spotlight effect', '.', 'The feeling that everyone notices your mistakes. They rarely do.'], pt: ['A maioria dos oradores superestima o ', 'efeito holofote', '.', 'A sensação de que todos notam seus erros. Raramente notam.'] }[S.site.taal] || [];
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Tooltips', 'Uitleg bij een woord, die verschijnt als de lezer het aanwijst of aantikt.'),
			S.tooltips.oud ? el('div', { class: 'sfpb-weet' }, [el('span', { text: 'Tooltips draaien nog via de plugin SFP Tooltip. Dit onderdeel neemt het over zodra die plugin uit staat. Bestaande tooltips blijven dan werken.' })]) : null,
			el('div', { class: 'sfpb-twee' }, [
				el('div', { class: 'sfpb-stapel' }, [
					el('h2', { text: 'Hier valt niets in te stellen' }),
					el('p', { text: 'Tooltips volgen het merk van de site. Je maakt er een in de editor: selecteer een woord en klik op Tooltip.' })
				]),
				voorbeeld([el('div', { class: 'sfpb-m sfpb-stapel', style: 'gap:12px' }, [
					el('span', null, [voorbeeldTekst[0], el('span', { class: 'sfpb-tt-term', text: voorbeeldTekst[1] }), voorbeeldTekst[2]]),
					el('div', { class: 'sfpb-tt-vlak', text: voorbeeldTekst[3] })
				])])
			])
		]);
	}

	/* ---------- Onderdeel: WhatsApp ---------- */

	function detailWhatsapp() {
		var w = S.whatsapp;
		var nummer = tekstInvoer(w.nummer, '+' + w.norm, 'tel');
		var bericht = tekstInvoer(w.bericht, w.standaard);
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('WhatsApp-knop', 'Een zwevende knop op de pagina\'s waar je hem aanzet.'),
			el('div', { class: 'sfpb-twee' }, [
				el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
					veld('Telefoonnummer', nummer, 'Leeg: het nummer van het netwerk.', 'sfpb-wa-nr'),
					veld('Eerste bericht van de bezoeker', bericht, 'Leeg: de standaardtekst in de taal van de site.', 'sfpb-wa-tekst'),
					el('p', { class: 'sfpb-hulp', text: 'Staat op een dienstpagina de knop onderaan in beeld, dan schuift de WhatsApp-knop erboven.' }),
					el('div', { class: 'sfpb-rij' }, [
						el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
							bewaarInstellingen(this, 'wa', { whatsapp_number: nummer.value, teksten: { whatsapp_bericht: bericht.value } });
						} }),
						flitsPlek('wa')
					])
				]),
				voorbeeld([el('div', { class: 'sfpb-telefoon sfpb-m' }, [el('div', { class: 'sfpb-scherm2' }, [
					el('div', { class: 'sfpb-pag' }, schets(4).concat([el('span', { class: 'sfpb-wa', html: '<svg viewBox="0 0 32 32" aria-hidden="true"><path fill="#fff" d="M26.6 5.4C23.8 2.6 20 1 16 1 7.7 1 1 7.7 1 16c0 2.6.7 5.2 2 7.5L1 31l7.7-2c2.2 1.2 4.7 1.9 7.3 1.9 8.3 0 15-6.7 15-15 0-4-1.6-7.8-4.4-10.5zM16 28.4c-2.3 0-4.6-.6-6.6-1.8l-.5-.3-4.6 1.2 1.2-4.5-.3-.5C4 20.4 3.3 18.2 3.3 16c0-7 5.7-12.7 12.7-12.7 3.4 0 6.6 1.3 9 3.7 2.4 2.4 3.7 5.6 3.7 9C28.7 22.7 23 28.4 16 28.4zm7-9.5c-.4-.2-2.3-1.1-2.6-1.2-.3-.1-.6-.2-.9.2-.3.4-1 1.2-1.3 1.5-.2.2-.5.3-.8.1-.4-.2-1.7-.6-3.2-2-1.2-1.1-2-2.4-2.2-2.8-.2-.4 0-.6.2-.8.2-.2.4-.4.6-.7.2-.2.2-.4.3-.6.1-.2 0-.5 0-.7-.1-.2-.9-2.1-1.2-2.9-.3-.8-.6-.7-.9-.7h-.7c-.2 0-.6.1-1 .5s-1.3 1.3-1.3 3.2 1.3 3.7 1.5 3.9c.2.2 2.6 3.9 6.2 5.5.9.4 1.5.6 2.1.8.9.3 1.7.2 2.3.1.7-.1 2.3-.9 2.6-1.8.3-.9.3-1.7.2-1.8 0-.2-.3-.3-.7-.5z"/></svg>' })]))
				])])])
			])
		]);
	}

	/* ---------- Onderdeel: kleurrollen (sinds 3.15.0) ---------- */

	function detailKleurrollen() {
		var K = S.kleurrollen || { rollen: [], palet: [], bewaard: false, snippet: false };
		var keuzes = {};
		var rijen = K.rollen.map(function (r) {
			var s = el('select', { id: 'sfpb-rol-' + r.rol });
			s.appendChild(el('option', { value: '', text: 'Niet gevoerd' }));
			K.palet.forEach(function (kleur, i) {
				s.appendChild(el('option', { value: String(i), text: 'Paletkleur ' + (i + 1) + (kleur ? ' (' + kleur + ')' : ' (leeg)') }));
			});
			s.value = r.slot === null || r.slot === undefined ? '' : String(r.slot);
			keuzes[r.rol] = s;
			var staal = el('span', { class: 'sfpb-staal', 'aria-hidden': 'true' });
			function kleurStaal() { var k = s.value === '' ? '' : K.palet[Number(s.value)]; staal.style.background = k || 'transparent'; staal.style.borderStyle = k ? 'solid' : 'dashed'; }
			s.addEventListener('change', kleurStaal);
			kleurStaal();
			return el('div', { class: 'sfpb-rij' }, [staal, veld(r.naam, s)]);
		});
		var uitleg = K.bewaard
			? 'Deze toewijzing staat in de plugin. Het snippet "Kleuren: rollen van het palet" is niet meer nodig.'
			: (K.snippet ? 'Nu nog uit het snippet "Kleuren: rollen van het palet". Zet het onderdeel aan: de plugin neemt deze toewijzing dan over.' : 'Nog geen toewijzing. Kies per rol de kleur uit het palet van Astra.');
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Kleurrollen', 'Welke kleur van het palet in Astra elke merkrol draagt. De kleuren zelf stel je in Astra in; hier kies je alleen welke kleur bij welke rol hoort.'),
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				el('p', { class: 'sfpb-hulp', text: uitleg }),
				el('div', { class: 'sfpb-stapel' }, rijen),
				el('p', { class: 'sfpb-hulp', text: 'Een rol die het merk niet voert, staat op Niet gevoerd. De merkbron zegt welke rollen een merk voert. De caches leegt de plugin niet: doe dat na opslaan.' }),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						var w = {};
						Object.keys(keuzes).forEach(function (rol) { if (keuzes[rol].value !== '') w[rol] = Number(keuzes[rol].value); });
						bewaarInstellingen(this, 'rollen', { kleurrollen: w });
					} }),
					flitsPlek('rollen')
				])
			])
		]);
	}

	/* ---------- Onderdeel: merkwaarden (sinds 3.23.0) ---------- */

	function detailMerkwaarden() {
		var M = S.merkwaarden || { sitetaal: 'nl', talen: {}, log: [] };
		var namen = { nl: 'Nederlands', en: 'Engels', pt: 'Portugees' };
		if (!ui.mwTaal) ui.mwTaal = M.sitetaal || 'nl';
		var taal = ui.mwTaal;
		var T = M.talen[taal] || { slot: {} };
		var slot = T.slot || {};

		// Bron: per taal wanneer de tekst het laatst is opgehaald.
		var bron = el('div', { class: 'sfpb-lijst' }, ['nl', 'en', 'pt'].map(function (k) {
			var t = M.talen[k] || {};
			var uitslag = ui.mwUitslag && ui.mwUitslag[k];
			return el('div', { class: 'sfpb-rij' }, [
				status(uitslag ? uitslag.gelukt : (t.opgehaald ? true : null), namen[k] + (k === M.sitetaal ? ' (taal van de site)' : '') + ': ' + (t.titel ? t.titel + ', opgehaald ' + t.opgehaald : 'nog niet opgehaald')),
				uitslag && !uitslag.gelukt ? el('span', { class: 'sfpb-hulp', text: uitslag.tekst }) : null
			]);
		}));
		var log = (M.log || []).length ? el('details', { class: 'sfpb-stapel' }, [
			el('summary', { text: 'Laatste meldingen' }),
			el('ul', null, M.log.map(function (r) { return el('li', { text: r.wanneer + ' (' + r.taal + '): ' + r.tekst }); }))
		]) : null;

		// Slot in de gekozen taal.
		var zin = tekstInvoer(slot.zin, '');
		var knop = tekstInvoer(slot.knop, '');
		var pagina = paginaKeuze(slot.pagina, 'Geen pagina: gebruik het adres hieronder');
		var link = tekstInvoer(slot.link, 'https://', 'url');

		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Merkwaarden', 'De merkwaarden voor bezoekers. De tekst staat in de merkbron (sfp-brand-source, main) en komt vanzelf binnen, uiterlijk na 12 uur. Hier kies je per taal de slotzin en de knop.'),
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				el('h2', { text: 'Bron' }),
				bron,
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Nu opnieuw ophalen', klik: function () {
						doe(this, 'mwv', api('/merkwaarden/ververs', 'POST', {}), 'Opgehaald', function (antwoord) { ui.mwUitslag = antwoord && antwoord.talen ? antwoord.talen : null; });
					} }),
					flitsPlek('mwv')
				]),
				el('p', { class: 'sfpb-hulp', text: 'Lukt ophalen niet, dan toont het blok de laatst opgehaalde tekst. De caches leegt de plugin niet: doe dat na het ophalen.' }),
				log,
				el('h2', { text: 'Slot' }),
				pillen([['nl', 'Nederlands'], ['en', 'Engels'], ['pt', 'Portugees']], taal, function (k) { ui.mwTaal = k; teken(); }, 'Taal van het slot'),
				el('p', { class: 'sfpb-hulp', text: 'Het blok toont het slot in de taal die het blok toont. Zonder zin, knop of bestemming ziet een beheerder een melding en een bezoeker niets.' }),
				veld('Slotzin', zin, 'Spreekt de lezer rechtstreeks aan en leidt naar de knop.', 'sfpb-mw-zin'),
				veld('Tekst op de knop', knop, null, 'sfpb-mw-knop'),
				veld('Pagina', pagina, null, 'sfpb-mw-pagina'),
				veld('Of een adres', link, 'Alleen als er geen pagina is gekozen.', 'sfpb-mw-link'),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						var w = { slot: {} };
						w.slot[taal] = { zin: zin.value, knop: knop.value, pagina: pagina.value ? Number(pagina.value) : 0, link: link.value };
						bewaarInstellingen(this, 'mw', { merkwaarden: w });
					} }),
					flitsPlek('mw'),
					status(slot.klaar ? true : null, slot.klaar ? 'Slot ingevuld' : 'Slot nog niet compleet')
				])
			])
		]);
	}

	/* ---------- Onderdeel: banner (sinds 3.17.0) ---------- */

	/* Netwerk (3.34.0): de labels voor het blok Netwerk. */
	function detailNetwerk() {
		var N = S.netwerk || { labels: [], eigen: '' };
		if (!ui.netwerk) ui.netwerk = JSON.parse(JSON.stringify(N.labels || []));
		var L = ui.netwerk;
		var kaarten = L.map(function (l, i) {
			function invoer(veldnaam, plaatshouder, type) {
				var x = tekstInvoer(l[veldnaam], plaatshouder, type);
				x.addEventListener('input', function () { l[veldnaam] = x.value; });
				return x;
			}
			var beeld = el('img', { src: l.icoon_url || '', alt: '', width: '48', height: '48', hidden: !l.icoon_url, style: 'border-radius:6px;object-fit:contain' });
			var kies = el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: l.icoon ? 'Ander icoon' : 'Kies een icoon', klik: function () {
				if (!window.wp || !wp.media) return;
				var kader = wp.media({ title: 'Kies het icoon', library: { type: 'image' }, multiple: false, button: { text: 'Gebruik dit icoon' } });
				kader.on('select', function () {
					var k = kader.state().get('selection').first().toJSON();
					l.icoon = k.id;
					l.icoon_url = (k.sizes && k.sizes.thumbnail ? k.sizes.thumbnail.url : k.url);
					teken();
				});
				kader.open();
			} });
			var host = (l.url || '').replace(/^https?:\/\//, '').replace(/^www\./, '').split('/')[0].split(':')[0];
			return el('div', { class: 'sfpb-sm sfpb-stapel' }, [
				el('div', { class: 'sfpb-rij sfpb-tussen' }, [
					el('h3', { text: (i + 1) + '. ' + (l.naam || 'Nieuw label') + (host && host === N.eigen ? ' (deze site: valt weg)' : '') }),
					el('div', { class: 'sfpb-rij' }, [
						i > 0 ? el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Hoger', klik: function () { L.splice(i - 1, 0, L.splice(i, 1)[0]); teken(); } }) : null,
						el('button', { class: 'sfpb-knop sfpb-klein sfpb-weg', type: 'button', text: 'Weghalen', klik: function () { L.splice(i, 1); teken(); } })
					])
				]),
				veld('Naam', invoer('naam', 'De Schrijftrainers'), null, 'sfpb-nw-naam-' + i),
				veld('Adres', invoer('url', 'https://', 'url'), null, 'sfpb-nw-url-' + i),
				veld('Zin', invoer('zin', 'Ontwikkel je schrijfvaardigheid in een zakelijke context.'), 'Eén zin, zonder link.', 'sfpb-nw-zin-' + i),
				el('div', { class: 'sfpb-rij' }, [beeld, kies])
			]);
		});
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Netwerk', 'De labels van het netwerk voor het blok Netwerk: naam, adres, een zin en het icoon van het label. Het label van deze site valt op de pagina vanzelf weg. Hoogstens acht.'),
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, kaarten.concat([
				L.length < 8 ? el('button', { class: 'sfpb-knop', type: 'button', text: 'Label toevoegen', klik: function () { L.push({ naam: '', url: '', zin: '', icoon: 0, icoon_url: '' }); teken(); } }) : null,
				el('p', { class: 'sfpb-hulp', text: 'De caches leegt de plugin niet: doe dat na opslaan.' }),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						bewaarInstellingen(this, 'netwerk', { netwerk: L.map(function (l) { return { naam: l.naam, url: l.url, zin: l.zin, icoon: l.icoon || 0 }; }) }, null, function () { ui.netwerk = null; });
					} }),
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Annuleren', klik: function () { ui.netwerk = null; teken(); } }),
					flitsPlek('netwerk')
				])
			]))
		]);
	}

	/* Logostrook (3.37.0): één lijst logo's voor elke logostrook van de site. */
	function detailLogostrook() {
		var G = S.logostrook || { label: '', norm: '', logos: [] };
		if (!ui.logostrook) ui.logostrook = JSON.parse(JSON.stringify({ label: G.label || '', logos: G.logos || [] }));
		var I = ui.logostrook;
		var L = I.logos;
		var label = tekstInvoer(I.label, G.norm || 'Vertrouwd door teams van');
		label.addEventListener('input', function () { I.label = label.value; });
		function kiesBeeld(titel, meer, klaar) {
			if (!window.wp || !wp.media) return;
			var kader = wp.media({ title: titel, library: { type: 'image' }, multiple: meer ? 'add' : false, button: { text: 'Gebruik' } });
			kader.on('select', function () { klaar(kader.state().get('selection').toJSON()); teken(); });
			kader.open();
		}
		var rijen = L.map(function (l, i) {
			var enAlt = tekstInvoer(l.en_alt || '', 'Engelse alt-tekst (alleen als die anders is)');
			enAlt.addEventListener('input', function () { l.en_alt = enAlt.value; });
			return el('div', { class: 'sfpb-sm sfpb-rij', style: 'align-items:center;gap:12px;flex-wrap:wrap' }, [
				el('span', { text: String(i + 1), style: 'min-width:2em;text-align:right' }),
				el('img', { src: l.url || '', alt: '', width: '72', height: '40', style: 'object-fit:contain;width:72px;height:40px' }),
				el('span', { text: l.alt || '(geen alt-tekst in de media)', style: 'flex:1 1 180px;min-width:0' }),
				l.en_url ? el('img', { src: l.en_url, alt: '', width: '56', height: '32', title: 'Engelse variant', style: 'object-fit:contain;width:56px;height:32px' }) : null,
				el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: l.en_id ? 'Andere Engelse variant' : 'Engelse variant', klik: function () {
					kiesBeeld('Kies de Engelse variant', false, function (k) { if (k[0]) { l.en_id = k[0].id; l.en_url = k[0].sizes && k[0].sizes.thumbnail ? k[0].sizes.thumbnail.url : k[0].url; } });
				} }),
				l.en_id ? el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Geen variant', klik: function () { l.en_id = 0; l.en_url = ''; teken(); } }) : null,
				el('div', { style: 'flex:1 1 260px;min-width:0' }, [enAlt]),
				i > 0 ? el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Hoger', klik: function () { L.splice(i - 1, 0, L.splice(i, 1)[0]); teken(); } }) : null,
				i < L.length - 1 ? el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Lager', klik: function () { L.splice(i + 1, 0, L.splice(i, 1)[0]); teken(); } }) : null,
				el('button', { class: 'sfpb-knop sfpb-klein sfpb-weg', type: 'button', text: 'Weghalen', klik: function () { L.splice(i, 1); teken(); } })
			]);
		});
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Logostrook', 'Eén lijst logo\'s voor elke logostrook van deze site, in deze volgorde. De lijst gaat voor de logo\'s in een blok. Meer dan twaalf: twee rijen en een knop Toon alle. Per logo kan een Engelse variant en een Engelse alt-tekst, voor pagina\'s in het Engels.'),
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				veld('Label boven de logo\'s', label, 'Leeg: ' + (G.norm || 'de standaardtekst') + '.', 'sfpb-ls-label'),
				el('div', { class: 'sfpb-kaart sfpb-stapel' }, [el('h2', { text: L.length + ' logo\'s' })].concat(rijen).concat([
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Logo\'s toevoegen', klik: function () {
						kiesBeeld('Kies logo\'s', true, function (k) {
							k.forEach(function (m) {
								if (L.some(function (x) { return x.id === m.id; })) return;
								L.push({ id: m.id, url: m.sizes && m.sizes.thumbnail ? m.sizes.thumbnail.url : m.url, alt: m.alt || '', en_id: 0, en_url: '', en_alt: '' });
							});
						});
					} })
				])),
				el('p', { class: 'sfpb-hulp', text: 'De caches leegt de plugin niet: doe dat na opslaan.' }),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						bewaarInstellingen(this, 'logostrook', { logostrook: { label: I.label, logos: L.map(function (l) { return { id: l.id, en_id: l.en_id || 0, en_alt: l.en_alt || '' }; }) } }, null, function () { ui.logostrook = null; });
					} }),
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Annuleren', klik: function () { ui.logostrook = null; teken(); } }),
					flitsPlek('logostrook')
				])
			])
		]);
	}

	/* Contact (3.35.0): telefoon, e-mail en adres voor het blok Contactgegevens. */
	function detailContact() {
		var C = S.contact || {};
		var tel = tekstInvoer(C.telefoon || '', C.telefoon_toon || '085 060 1355', 'tel');
		var mail = tekstInvoer(C.email || '', C.email_norm || 'info@', 'email');
		var adres = tekstInvoer(C.adres || '', 'Keizersgracht 520h, 1017 EK Amsterdam');
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Contact', 'Voor het blok Contactgegevens: telefoon, WhatsApp, e-mail en adres in twee kolommen. WhatsApp is het nummer van de WhatsApp-knop. Een regel zonder gegeven valt weg.'),
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				veld('Telefoon', tel, 'Leeg: het nummer van de USP-strook, anders het nummer van het netwerk. Het blok toont het nummer als 085 060 1355.', 'sfpb-ct-tel'),
				veld('E-mail', mail, 'Leeg: ' + (C.email_norm || 'info@ op het domein van de site') + '.', 'sfpb-ct-mail'),
				veld('Adres', adres, 'Eén regel, zoals op de factuur. Daaronder komt vanzelf de link Bekijk op Google Maps. Leeg: geen adres.', 'sfpb-ct-adres'),
				el('p', { class: 'sfpb-hulp', text: 'De caches leegt de plugin niet: doe dat na opslaan.' }),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						bewaarInstellingen(this, 'contact', { contact: { telefoon: tel.value, email: mail.value, adres: adres.value } });
					} }),
					flitsPlek('contact')
				])
			])
		]);
	}

	function detailBanner() {
		var B = S.banner || { instelling: { kleur: '', tekst_kleur: '', cursus: { aan: '1', waar: 'overal', ook: [], niet: [] }, aanbod: [] }, rollen: [], cursussen: [], nu: '', cursusdata: false };
		if (!ui.banner) ui.banner = JSON.parse(JSON.stringify(B.instelling));
		var I = ui.banner;
		var namen = { primair: 'Primair', secundair: 'Secundair', tertiair: 'Tertiair', links: 'Links en knoppen', hover: 'Hover', 'tint-1': 'Tint 1', 'tint-2': 'Tint 2', 'tint-3': 'Tint 3', wit: 'Wit', body: 'Bodytekst' };
		function rolKeuze(waarde, norm, bij) {
			var s = el('select');
			B.rollen.forEach(function (r) { s.appendChild(el('option', { value: r, text: (namen[r] || r) + (r === norm ? ' (norm)' : '') })); });
			s.value = waarde || norm;
			s.addEventListener('change', function () { bij(s.value === norm ? '' : s.value); });
			return s;
		}
		function paginas(lijst, label) {
			var s = el('select', { multiple: true, size: 6, 'aria-label': label });
			S.paginakeuze.forEach(function (p) { s.appendChild(el('option', { value: String(p.id), text: p.titel, selected: lijst.indexOf(p.id) > -1 })); });
			s.addEventListener('change', function () {
				lijst.length = 0;
				[].forEach.call(s.selectedOptions, function (o) { lijst.push(Number(o.value)); });
			});
			return s;
		}
		function plaats(p, sleutel) {
			return el('div', { class: 'sfpb-stapel' }, [
				el('span', { class: 'sfpb-label', text: 'Waar' }),
				pillen([['overal', 'Overal'], ['inhoud', 'Homepage, artikelen en begrippen']], p.waar, function (w) { p.waar = w; teken(); }, 'Waar'),
				p.waar === 'inhoud' ? veld('Ook op deze pagina\'s', paginas(p.ook, 'Ook op deze pagina\'s'), 'Ctrl of Cmd ingedrukt om meer te kiezen.', 'sfpb-bn-ook-' + sleutel) : null,
				veld('Niet op deze pagina\'s', paginas(p.niet, 'Niet op deze pagina\'s'), 'Bijvoorbeeld bedankpagina\'s. De pagina waar de banner naartoe wijst slaat hij zelf over.', 'sfpb-bn-niet-' + sleutel)
			]);
		}
		var kaarten = I.aanbod.map(function (a, i) {
			function invoer(veldnaam, plaatshouder, type) {
				var x = tekstInvoer(a[veldnaam], plaatshouder, type);
				x.addEventListener('input', function () { a[veldnaam] = x.value; });
				return x;
			}
			var doel = paginaKeuze(a.pagina, 'Een ander adres');
			doel.addEventListener('change', function () { a.pagina = Number(doel.value) || 0; teken(); });
			return el('div', { class: 'sfpb-sm sfpb-stapel' }, [
				el('div', { class: 'sfpb-rij sfpb-tussen' }, [
					el('h3', { text: (i + 1) + '. ' + (a.titel || 'Nieuw aanbod') }),
					el('div', { class: 'sfpb-rij' }, [
						i > 0 ? el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', text: 'Hoger', klik: function () { I.aanbod.splice(i - 1, 0, I.aanbod.splice(i, 1)[0]); teken(); } }) : null,
						el('button', { class: 'sfpb-knop sfpb-klein sfpb-weg', type: 'button', text: 'Weghalen', klik: function () { I.aanbod.splice(i, 1); teken(); } })
					])
				]),
				veld('Soort', invoer('label', 'Nieuw boek'), 'Voor de dubbele punt.', 'sfpb-bn-label-' + i),
				veld('Titel', invoer('titel', 'De FASTER-methode'), 'Vet in de banner.', 'sfpb-bn-titel-' + i),
				veld('Extra', invoer('extra', 'Presale begint 1 december.'), 'Valt op een telefoon weg.', 'sfpb-bn-extra-' + i),
				veld('Linktekst', invoer('linktekst', 'Zet jezelf op de wachtlijst'), null, 'sfpb-bn-linktekst-' + i),
				veld('Naar', doel, null, 'sfpb-bn-doel-' + i),
				!a.pagina ? veld('Adres', invoer('link', 'https://', 'url'), null, 'sfpb-bn-link-' + i) : null,
				el('div', { class: 'sfpb-rij' }, [
					veld('Vanaf', invoer('van', '', 'date'), 'Leeg: nu al.', 'sfpb-bn-van-' + i),
					veld('Tot en met', invoer('tot', '', 'date'), 'Leeg: tot je hem weghaalt.', 'sfpb-bn-tot-' + i)
				]),
				plaats(a, 'a' + i)
			]);
		});
		var cursusUitleg = !B.cursusdata
			? 'Het onderdeel Cursusdata staat uit: er is geen cursusbanner.'
			: (B.cursussen.length ? 'Nu: ' + B.cursussen[0].titel + ', start ' + B.cursussen[0].dag + '.' : 'Nu geen groep met een startdatum vandaag of later: geen cursusbanner.');
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Banner', 'Eén regel boven de header. Een lopend aanbod (boek, e-course) gaat voor; anders staat er vanzelf de eerstvolgende groep uit de cursusdata, tot en met de eerste lesdag.'),
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				el('p', { class: 'sfpb-hulp', text: B.nu ? 'Op de homepage staat vandaag: ' + B.nu : 'Op de homepage staat vandaag geen banner.' }),
				el('div', { class: 'sfpb-kaart sfpb-stapel' }, [
					el('h2', { text: 'Kleur' }),
					el('div', { class: 'sfpb-rij' }, [
						veld('Achtergrond', rolKeuze(I.kleur, 'links', function (v) { I.kleur = v; }), null, 'sfpb-bn-kleur'),
						veld('Tekst', rolKeuze(I.tekst_kleur, 'wit', function (v) { I.tekst_kleur = v; }), null, 'sfpb-bn-tekstkleur')
					]),
					el('p', { class: 'sfpb-hulp', text: 'Kleurrollen uit het onderdeel Kleurrollen. Een andere keuze dan de norm verschijnt in Overzicht.' })
				]),
				el('div', { class: 'sfpb-kaart sfpb-stapel' }, [
					el('h2', { text: 'Aanbod' }),
					el('p', { class: 'sfpb-hulp', text: 'Staan er meer tegelijk in hun periode, dan geldt de bovenste.' }),
					el('div', { class: 'sfpb-stapel' }, kaarten),
					I.aanbod.length < 10 ? el('button', { class: 'sfpb-knop', type: 'button', style: 'align-self:flex-start', text: 'Aanbod toevoegen', klik: function () { I.aanbod.push({ label: '', titel: '', extra: '', linktekst: '', pagina: 0, link: '', van: '', tot: '', waar: 'overal', ook: [], niet: [] }); teken(); } }) : null
				]),
				el('div', { class: 'sfpb-kaart sfpb-stapel' }, [
					el('h2', { text: 'Cursus' }),
					schakel(I.cursus.aan === '1', 'Cursusbanner uit de cursusdata', function (aan) { I.cursus.aan = aan ? '1' : '0'; }),
					el('p', { class: 'sfpb-hulp', text: cursusUitleg + ' De tekst staat bij Teksten, Banner.' }),
					plaats(I.cursus, 'c')
				]),
				el('p', { class: 'sfpb-hulp', text: 'De caches leegt de plugin niet: doe dat na opslaan.' }),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						bewaarInstellingen(this, 'banner', { banner: I }, null, function () { ui.banner = null; });
					} }),
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Annuleren', klik: function () { ui.banner = null; teken(); } }),
					flitsPlek('banner')
				])
			])
		]);
	}

	/* ---------- Onderdeel: USP-strook (sinds 3.30.0) ---------- */

	function detailUspstrook() {
		var U = S.uspstrook || { usps: [], telefoon: '', soorten: ['training', 'coaching'] };
		if (!ui.uspstrook) ui.uspstrook = JSON.parse(JSON.stringify({ usps: U.usps || [], telefoon: U.telefoon || '', soorten: U.soorten || ['training', 'coaching'] }));
		var I = ui.uspstrook;
		while (I.usps.length < 3) I.usps.push('');
		var velden = I.usps.map(function (u, i) {
			var inp = el('input', { type: 'text', value: u, maxlength: '60', 'aria-label': 'Reden ' + (i + 1), placeholder: i === 0 ? 'Bijvoorbeeld: Twee online coachsessies inbegrepen' : '' });
			inp.addEventListener('input', function () { I.usps[i] = inp.value; });
			return veld('Reden ' + (i + 1), inp, i === 0 ? 'Kort, zonder punt. Op een tablet staat alleen de eerste.' : null, 'sfpb-usp-' + i);
		});
		var tel = el('input', { type: 'tel', value: I.telefoon, maxlength: '20', 'aria-label': 'Telefoonnummer', placeholder: '085 060 13 55' });
		var C = S.coach || { url: '', norm: '' };
		var coach = tekstInvoer(C.url, C.norm, 'url');
		coach.setAttribute('aria-label', 'Site van de coach');
		tel.addEventListener('input', function () { I.telefoon = tel.value; });
		var soorten = [['training', 'Trainingen'], ['coaching', 'Coaching'], ['incompany', 'Incompany'], ['home', 'Home'], ['over', 'Over']].map(function (s) {
			return schakel(I.soorten.indexOf(s[0]) > -1, s[1], function (aan) {
				var i = I.soorten.indexOf(s[0]);
				if (aan && i < 0) I.soorten.push(s[0]);
				if (!aan && i > -1) I.soorten.splice(i, 1);
			});
		});
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('USP-strook', 'Eén regel onder de header: drie redenen om te kiezen, het Google-cijfer (als de reviews gekoppeld zijn) en een belknop. Niet op een telefoon. Staat in de held de bewijsregel met het Google-cijfer, dan laat de strook het cijfer weg.'),
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				el('div', { class: 'sfpb-kaart sfpb-stapel' }, [el('h2', { text: 'Redenen' })].concat(velden)),
				el('div', { class: 'sfpb-kaart sfpb-stapel' }, [el('h2', { text: 'Belknop' }), veld('Telefoonnummer', tel, 'Leeg: geen belknop.', 'sfpb-usp-tel')]),
				el('div', { class: 'sfpb-kaart sfpb-stapel' }, [el('h2', { text: 'Op welke pagina\'s' })].concat(soorten).concat([el('p', { class: 'sfpb-hulp', text: 'Naar de soort van de pagina (Pagina\'s, soort).' })])),
				el('div', { class: 'sfpb-kaart sfpb-stapel' }, [el('h2', { text: 'Coach' }), veld('Site van de coach', coach, 'Voor de gegevens voor Google op een coachpagina met Pakketten. Leeg: ' + C.norm, 'sfpb-coach')]),
				el('p', { class: 'sfpb-hulp', text: 'De caches leegt de plugin niet: doe dat na opslaan.' }),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						bewaarInstellingen(this, 'uspstrook', { uspstrook: { usps: I.usps.filter(function (u) { return u.trim() !== ''; }), telefoon: I.telefoon, soorten: I.soorten }, coach_persoon: coach.value.trim() }, null, function () { ui.uspstrook = null; });
					} }),
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Annuleren', klik: function () { ui.uspstrook = null; teken(); } }),
					flitsPlek('uspstrook')
				])
			])
		]);
	}

	/* ---------- Onderdeel: tools (sinds 3.8.0) ---------- */

	function detailTools() {
		var T = S.tools || { bestaat: false, tools: [], adres: '', beheer: '', log: [] };
		var adres = tekstInvoer(T.adres, T.beheer, 'email');
		var rijen = T.tools.map(function (t) {
			var stand = ! t.motor ? 'geen beschrijving' : (t.fouten ? 'beschrijving klopt niet' : (t.soort || 'onbekend'));
			return el('tr', {}, [
				el('td', {}, [el('a', { href: t.bewerk, text: t.titel }), t.status !== 'publish' ? el('span', { class: 'sfpb-tag', text: t.status }) : null, t.alleen_artikel ? el('span', { class: 'sfpb-tag', text: 'alleen in artikel' }) : null]),
				el('td', { text: stand, class: t.fouten || ! t.motor ? 'sfpb-fout' : '' }),
				el('td', { text: t.meldingen ? String(t.meldingen) : '' }),
				el('td', { text: '\uD83D\uDC4D ' + t.omhoog + '   \uD83D\uDC4E ' + t.omlaag })
			]);
		});
		var tabel = el('table', { class: 'sfpb-tabel' }, [
			el('thead', {}, [el('tr', {}, [el('th', { text: 'Tool' }), el('th', { text: 'Soort' }), el('th', { text: 'Meldingen' }), el('th', { text: 'Duimpjes' })])]),
			el('tbody', {}, rijen.length ? rijen : [el('tr', {}, [el('td', { text: T.bestaat ? 'Nog geen tools.' : 'Online tools bestaan nog niet op deze site.', colspan: '4' })])])
		]);
		var log = T.log.length ? el('ul', { class: 'sfpb-lijst' }, T.log.map(function (r) {
			return el('li', { text: r.tijd + ' · ' + r.tool + ' · duim ' + r.stem + ': ' + r.tekst + (r.email ? ' (' + r.email + ')' : '') });
		})) : el('p', { class: 'sfpb-hulp', text: 'Nog geen tekstfeedback.' });
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Online tools', 'Kleine online tools voor bezoekers: tests, generatoren, rekenaars, checklists en tekstanalyses. De tool rekent in de browser van de bezoeker; de site bewaart niets.'),
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				veld('Adres voor tekstfeedback', adres, 'Waar de tekst bij een duimpje heen gaat. Leeg: het beheerdersadres van de site.', 'sfpb-tool-adres'),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						bewaarInstellingen(this, 'tools', { tool_feedback_mail: adres.value });
					} }),
					flitsPlek('tools')
				]),
				el('h2', { text: 'Tools op deze site' }),
				tabel,
				el('p', { class: 'sfpb-hulp', text: 'De tekst van een tool typ je in de editor, in de tool zelf.' }),
				el('h2', { text: 'Laatste tekstfeedback' }),
				log
			])
		]);
	}

	/* ---------- Onderdeel: bedrijfsgegevens (sinds 3.36.0) ---------- */

	function detailBedrijf() {
		var B = S.bedrijf || { velden: {}, waarden: {} };
		var invoer = {};
		var rijen = Object.keys(B.velden).map(function (k) {
			invoer[k] = k === 'adres' ? el('textarea', { value: B.waarden[k] || '', rows: '3' }) : tekstInvoer(B.waarden[k] || '', '');
			return veld(B.velden[k], invoer[k], k === 'label' ? 'De naam van het label, zoals hij boven de gegevens staat.' : null, 'sfpb-bd-' + k);
		});
		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Bedrijfsgegevens', 'Eén set per site. De begroting van de incompanycalculator leest ze hier; later ook de footer en de feitelijke verantwoording. Bij de overgang van vof naar bv pas je ze hier per site aan.'),
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, rijen.concat([
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						var w = {}; Object.keys(invoer).forEach(function (k) { w[k] = invoer[k].value; });
						bewaarInstellingen(this, 'bedrijf', { bedrijf: w });
					} }),
					flitsPlek('bedrijf')
				])
			]))
		]);
	}

	/* ---------- Onderdeel: prijzen (sinds 3.76.0) ---------- */

	/** Centen naar invoertekst (1995 -> "19,95", 300000 -> "3000"). */
	function prijsInvoer(c) {
		if (c === null || c === undefined) return '';
		return c % 100 === 0 ? String(c / 100) : (c / 100).toFixed(2).replace('.', ',');
	}

	/** Invoertekst naar centen; leeg of onleesbaar: null. */
	function prijsCenten(t) {
		t = String(t || '').trim().replace(/\s/g, '').replace(/\./g, '').replace(',', '.');
		if (t === '' || isNaN(Number(t))) return null;
		return Math.round(Number(t) * 100);
	}

	function prijsTekst(c) {
		if (c === null || c === undefined) return '';
		var heel = c % 100 === 0;
		var n = (c / 100).toFixed(heel ? 0 : 2).split('.');
		return '€ ' + n[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (heel ? '' : ',' + n[1]);
	}

	function detailPrijzen() {
		var P = S.prijzen;
		if (!P) return el('section', { class: 'sfpb-scherm' }, [terugKnop(), kop('Prijzen', 'De stand kon niet worden gelezen.')]);
		var kolommen = Object.keys(P.kolommen);
		var invoer = {};
		var groep = '';
		var rijen = [];
		Object.keys(P.regels).forEach(function (k) {
			var r = P.regels[k];
			if (r.groep !== groep) {
				groep = r.groep;
				rijen.push(el('tr', {}, [el('th', { text: groep, colspan: String(2 + kolommen.length) })]));
			}
			invoer[k] = {};
			var cellen = [el('td', { text: r.label }), el('td', { class: 'sfpb-zacht', text: r.eenheid })];
			kolommen.forEach(function (kol) {
				var w = P.waarden[k] ? P.waarden[k][kol] : null;
				if (P.bron) {
					var i = tekstInvoer(prijsInvoer(w), '', 'text');
					i.setAttribute('inputmode', 'decimal');
					i.setAttribute('aria-label', r.label + ', ' + P.kolommen[kol]);
					i.style.maxWidth = '9em';
					invoer[k][kol] = i;
					cellen.push(el('td', {}, [i]));
				} else {
					cellen.push(el('td', { text: prijsTekst(w) }));
				}
			});
			rijen.push(el('tr', {}, cellen));
		});
		var tabel = el('table', { class: 'sfpb-tabel' }, [
			el('thead', {}, [el('tr', {}, [el('th', { text: 'Regel' }), el('th', { text: 'Per' })].concat(kolommen.map(function (kol) { return el('th', { text: P.kolommen[kol] }); })))]),
			el('tbody', {}, rijen)
		]);

		var aandacht = [];
		if (!P.bron && P.herkomst === 'vangnet') aandacht.push('Deze site heeft de tabel nog niet opgehaald en rekent met de bedragen uit de plugin. Klik op Nu ophalen.');
		else if (P.oud) aandacht.push('De tabel is meer dan een dag niet opgehaald (laatst: ' + P.opgehaald + '). De site rekent met de bewaarde tabel.');

		var knoppen = P.bron
			? el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
					var regels = {};
					Object.keys(invoer).forEach(function (k) {
						regels[k] = {};
						kolommen.forEach(function (kol) { regels[k][kol] = prijsCenten(invoer[k][kol].value); });
					});
					doe(this, 'prijzen', api('/prijzen', 'POST', { regels: regels }), 'Opgeslagen; de andere sites krijgen een seintje');
				} }),
				flitsPlek('prijzen')
			])
			: el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop', type: 'button', text: 'Nu ophalen', klik: function () {
					doe(this, 'prijzen', api('/prijzen/ophalen', 'POST', {}), 'Opgehaald');
				} }),
				flitsPlek('prijzen')
			]);

		var kolomKeuze = pillen(kolommen.map(function (kol) { return [kol, P.kolommen[kol]]; }), P.kolom, function (kol) {
			bewaarInstellingen(null, 'prijzen-kolom', { prijs_kolom: kol === 'nl' ? '' : kol });
		}, 'Kolom van deze site');

		var afw = P.afwijkingen && P.afwijkingen.length
			? el('ul', { class: 'sfpb-lijst' }, P.afwijkingen.map(function (a) {
				return el('li', { text: a.titel + ': ' + a.dagen + (a.dagen === 1 ? ' dag ' : ' dagen ') + prijsTekst(a.eigen * 100) + ' (tabel ' + prijsTekst(a.tabel * 100) + ')' });
			}))
			: el('p', { class: 'sfpb-hulp', text: 'Geen: elke training volgt de tabel.' });

		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Prijzen', P.bron
				? 'De prijstabel van het netwerk, in euro exclusief btw. Wat je hier opslaat, halen de andere sites op.'
				: 'De prijstabel van het netwerk, in euro exclusief btw. Bewerken doe je op ' + P.bron_host + '; deze site haalt hem elk uur op.'),
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				aandacht.length ? el('div', { class: 'sfpb-let' }, aandacht.map(function (w) { return el('span', { text: w }); })) : null,
				el('p', { class: 'sfpb-hulp', text: (P.bijgewerkt ? 'Bijgewerkt op de bron: ' + P.bijgewerkt + '. ' : '') + (P.opgehaald ? 'Opgehaald: ' + P.opgehaald + '.' : '') }),
				tabel,
				knoppen,
				el('h2', { text: 'Kolom van deze site' }),
				el('div', { class: 'sfpb-rij' }, [kolomKeuze, flitsPlek('prijzen-kolom')]),
				el('p', { class: 'sfpb-hulp', text: 'Een lege prijs in deze kolom valt terug op de andere kolom. In een pagina: [sfp_prijs sleutel="sws_fast"].' }),
				el('h2', { text: 'Trainingen met een eigen prijs' }),
				el('p', { class: 'sfpb-hulp', text: 'In Cursusdata kan een training een eigen prijs per aantal dagen hebben. Laat het veld leeg om de tabel te volgen.' }),
				afw
			])
		]);
	}

	/* ---------- Onderdeel: incompanycalculator (sinds 3.36.0) ---------- */

	/** Aanroep naar /sfp/v1/calculator; het antwoord vervangt S.calculator. */
	function calc(knop, sleutel, pad, gegevens, klaarTekst, extra) {
		return doe(knop, sleutel, wp.apiFetch({ path: '/sfp/v1/calculator' + pad, method: 'POST', data: gegevens }).then(function (a) {
			var stand = a && a.stand ? a.stand : a;
			if (stand && stand.instellingen) S.calculator = stand;
			if (extra) extra(a);
			return null;
		}), klaarTekst);
	}

	/** Een afbeelding uit de mediabibliotheek. Geeft { node, waarde() }. */
	function beeldKeuze(label, id, url, hulp) {
		var beeld = { id: id || 0, url: url || '' };
		var klein = el('img', { class: 'sfpb-logo-voorb', alt: '' });
		var kies = el('button', { class: 'sfpb-knop', type: 'button' });
		var weg = el('button', { class: 'sfpb-knop sfpb-zacht', type: 'button', text: 'Weghalen' });
		function ververs() {
			if (beeld.url) klein.src = beeld.url; else klein.removeAttribute('src');
			klein.hidden = !beeld.url;
			kies.textContent = beeld.id ? 'Kies een andere' : 'Kies een afbeelding';
			weg.hidden = !beeld.id;
		}
		kies.addEventListener('click', function () {
			if (!window.wp || !wp.media) return;
			var kader = wp.media({ title: label, library: { type: 'image' }, multiple: false, button: { text: 'Gebruik deze' } });
			kader.on('select', function () {
				var k = kader.state().get('selection').first().toJSON();
				beeld.id = k.id;
				beeld.url = k.sizes && k.sizes.thumbnail ? k.sizes.thumbnail.url : k.url;
				ververs();
			});
			kader.open();
		});
		weg.addEventListener('click', function () { beeld.id = 0; beeld.url = ''; ververs(); });
		ververs();
		return {
			node: el('div', { class: 'sfpb-veld' }, [el('label', { text: label }), el('div', { class: 'sfpb-rij' }, [klein, kies, weg]), hulp ? el('span', { class: 'sfpb-hulp', text: hulp }) : null]),
			waarde: function () { return beeld.id; }
		};
	}

	function detailCalculator() {
		var K = S.calculator;
		if (!K) return el('section', { class: 'sfpb-scherm' }, [terugKnop(), kop('Incompanycalculator', 'De stand kon niet worden gelezen.')]);
		var I = K.instellingen;
		var c = K.tellingen;
		var f = K.formulier_ok || {};

		var aandacht = [];
		if (!K.aan) aandacht.push('Het onderdeel staat uit. Zet het aan bij Onderdelen.');
		if (I.proefmodus === '1') aandacht.push('Proefmodus staat aan: alleen beheerders zien de calculator, de pdf draagt het woord Proef.');
		if (!I.code) aandacht.push('Vul de sitecode in (bijvoorbeeld DPS): die staat vooraan in elk kenmerk.');
		if (!I.calculatorpagina) aandacht.push('Kies de calculatorpagina (/incompany/calculator/). Daar komt het blok Incompanycalculator en daaronder de link naar de pdf.');
		if (!f.gekozen) aandacht.push('Kies het SureForms-formulier voor stap 8. Zonder formulier stopt de calculator bij stap 7.');
		else {
			if (f.ontbreekt && f.ontbreekt.length) aandacht.push('Het formulier mist verborgen velden met deze labels: ' + f.ontbreekt.join(', ') + '.');
			if (f.bevestiging && f.bevestiging !== 'same page') aandacht.push('Zet de bevestiging van het formulier op "bericht op dezelfde pagina" (nu: ' + f.bevestiging + '). Anders verlaat de bezoeker de pagina voor het eindscherm.');
		}
		if (!K.cloudflare_ok) aandacht.push('Cloudflare is niet ingesteld (Onderhoud, Zelftest): er komt geen pdf.');
		if (!K.webhook_ok) aandacht.push('Vul het webhookadres van A49 in: zonder adres gaat de begroting niet naar SureContact.');
		if (K.bedrijf_mist && K.bedrijf_mist.length) aandacht.push('Bedrijfsgegevens ontbreken in de pdf: ' + K.bedrijf_mist.join(', ') + ' (Onderdelen, Bedrijfsgegevens).');
		if (!I.contact.naam) aandacht.push('Vul de contactpersoon in: die staat met profiel in de pdf.');

		var code = tekstInvoer(I.code, 'DPS');
		var proef = { aan: I.proefmodus === '1' };
		var paginas = {};
		[['calculatorpagina', 'Calculatorpagina', 'De pagina met het volledige blok. De pdf-link wordt: /' + K.pdf_pad + '/'], ['boekpagina', 'Boekpagina adviesgesprek', 'Alleen bereikbaar via de calculator, met de eigen dienst in LatePoint.'], ['voorwaarden', 'Algemene voorwaarden', 'De link in de pdf.'], ['coaching_pagina', 'Individuele coaching', 'Voor de melding bij 1 tot 3 deelnemers.'], ['open_pagina', 'Open inschrijving', 'Voor de melding bij 1 tot 3 deelnemers.']].forEach(function (p) {
			paginas[p[0]] = { invoer: paginaKeuze(I[p[0]], 'Geen'), label: p[1], hulp: p[2] };
		});
		var webhook = tekstInvoer('', K.webhook_ok ? 'Ingesteld (leeg laten om te bewaren, - om te wissen)' : 'https://api.surecontact.com/incoming-webhooks/...');
		var form = el('select');
		form.appendChild(el('option', { value: '', text: 'Geen' }));
		(K.formulieren || []).forEach(function (x) { form.appendChild(el('option', { value: String(x.id), text: x.titel + ' (' + x.id + ')' })); });
		form.value = I.formulier ? String(I.formulier) : '';
		var logo = beeldKeuze('Logo op de calculatorpagina en de pdf', I.logo, K.logo_url, 'Leeg: het logo van de site.');
		var foto = beeldKeuze('Foto van de contactpersoon', I.contact.foto, K.foto_url, null);
		var ct = {};
		['naam', 'functie', 'telefoon', 'email'].forEach(function (k) { ct[k] = tekstInvoer(I.contact[k] || '', ''); });
		ct.profiel = el('textarea', { value: I.contact.profiel || '', rows: '4' });
		var methode = tekstInvoer(I.methode, 'Impact-driehoek');
		var feiten = el('textarea', { value: I.feiten || '', rows: '3', placeholder: K.feiten_norm || '' });
		var programma = {};
		['1', '2', '3'].forEach(function (v) { programma[v] = el('textarea', { value: I.programma[v] || '', rows: '5' }); });
		var dgNamen = { starters: 'Starters', ervaren: 'Ervaren medewerkers', senioren: 'Senioren of specialisten', leidinggevend: 'Leidinggevenden', gemengd: 'Gemengd', anders: 'Anders' };
		var dg = {};
		Object.keys(dgNamen).forEach(function (k) { dg[k] = tekstInvoer(I.doelgroepzin[k] || '', ''); });
		var uitNamen = { begeleiding: 'Persoonlijke begeleiding', coachuren: 'Extra coachuren', clinic: 'Presentation Clinic', boek: 'Boek', acteur: 'Trainingsacteur', terugkom: 'Terugkomsessie', lotj: 'Learning on the job', scan: 'Scan', voordeel: 'Groepsvoordeel' };
		var uit = {};
		Object.keys(uitNamen).forEach(function (k) { uit[k] = el('textarea', { value: I.uitleg[k] || '', rows: '2' }); });
		var ref = { citaat: el('textarea', { value: I.referentie.citaat || '', rows: '3' }), naam: tekstInvoer(I.referentie.naam || '', ''), functie: tekstInvoer(I.referentie.functie || '', '') };

		// Norm en afwijking.
		var prijs = {};
		var pRijen = Object.keys(K.prijs_paden).map(function (pad) {
			var norm = pad.split('.').reduce(function (o, d) { return o ? o[d] : null; }, K.norm);
			prijs[pad] = tekstInvoer(I.prijzen[pad] !== undefined ? String(I.prijzen[pad]) : '', 'Norm: ' + norm, 'number');
			return veld(K.prijs_paden[pad], prijs[pad], null, 'sfpb-calc-p-' + pad.replace(/\./g, '-'));
		});
		var valuta = tekstInvoer(I.valuta || '', 'EUR (norm)');
		function aanUit(waarde, normAan) {
			var s = el('select', null, [el('option', { value: '', text: 'Norm (' + (normAan ? 'aan' : 'uit') + ')' }), el('option', { value: '1', text: 'Aan' }), el('option', { value: '0', text: 'Uit' })]);
			s.value = waarde === undefined ? '' : String(waarde);
			return s;
		}
		var ex = {};
		Object.keys(K.norm.extras_aan).forEach(function (k) { ex[k] = aanUit(I.extras[k], K.norm.extras_aan[k]); });
		var rt = {};
		['A', 'B'].forEach(function (r) { rt[r] = aanUit(I.routes[r], r === 'B' ? ['DPS', 'SFP', 'SWS'].indexOf(I.code) > -1 : K.norm.routes_aan[r]); });

		function verzamel() {
			var w = { code: code.value, proefmodus: proef.aan, formulier: form.value, webhook: webhook.value, logo: logo.waarde(), methode: methode.value, feiten: feiten.value, valuta: valuta.value,
				contact: { foto: foto.waarde(), profiel: ct.profiel.value }, programma: {}, doelgroepzin: {}, uitleg: {}, referentie: {}, prijzen: {}, extras: {}, routes: {} };
			Object.keys(paginas).forEach(function (k) { w[k] = paginas[k].invoer.value; });
			['naam', 'functie', 'telefoon', 'email'].forEach(function (k) { w.contact[k] = ct[k].value; });
			Object.keys(programma).forEach(function (k) { w.programma[k] = programma[k].value; });
			Object.keys(dg).forEach(function (k) { w.doelgroepzin[k] = dg[k].value; });
			Object.keys(uit).forEach(function (k) { w.uitleg[k] = uit[k].value; });
			Object.keys(ref).forEach(function (k) { w.referentie[k] = ref[k].value; });
			Object.keys(prijs).forEach(function (k) { w.prijzen[k] = prijs[k].value; });
			Object.keys(ex).forEach(function (k) { w.extras[k] = ex[k].value; });
			Object.keys(rt).forEach(function (k) { w.routes[k] = rt[k].value; });
			return w;
		}
		var opslaan = function () {
			return el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () { calc(this, 'calc', '/instellingen', verzamel()); } }),
				flitsPlek('calc')
			]);
		};

		var exportVak = el('textarea', { rows: '6', value: '' });
		var proefUit = el('p', { class: 'sfpb-hulp' });
		if (ui.calcProef) {
			proefUit.appendChild(document.createTextNode('Proefbegroting ' + ui.calcProef.kenmerk + ' (pdf: ' + ui.calcProef.pdf_status + (ui.calcProef.fout ? ', ' + ui.calcProef.fout : '') + '): '));
			proefUit.appendChild(el('a', { href: ui.calcProef.pdf_url, target: '_blank', rel: 'noopener', text: 'open de pdf' }));
		}

		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Incompanycalculator', 'Een begroting voor een incompanytraining. De prijzen en regels zijn de netwerknorm; hier staan de gegevens van deze site en elke afwijking van de norm.'),
			aandacht.length ? el('div', { class: 'sfpb-let' }, aandacht.map(function (w) { return el('span', { text: w }); })) : null,
			el('p', { class: 'sfpb-hulp', text: 'Gestart: ' + c.gestart + '. Afgerond: ' + c.afgerond + ' (laatste 30 dagen ' + c.afgerond_30 + '; training ' + c.route_a + ', evenement ' + c.route_b + '). Pdf klaar ' + c.pdf_klaar + ', wacht ' + c.pdf_wacht + ', mislukt ' + c.pdf_mislukt + '. Naar SureContact ' + (c.crm_ok || 0) + ', wacht ' + (c.crm_wacht || 0) + ', mislukt ' + (c.crm_mislukt || 0) + '. Proefbegrotingen tellen niet mee.' }),
			el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				el('h2', { text: 'Basis' }),
				veld('Sitecode', code, 'Twee tot vier letters, vooraan in het kenmerk (DPS-B-26-0042). Route B (eigen evenement) staat als norm aan bij DPS, SFP en SWS.', 'sfpb-calc-code'),
				schakel(I.proefmodus === '1', 'Proefmodus: alleen beheerders zien de calculator, de pdf draagt het woord Proef', function (nu) { proef.aan = nu; }),
				veld('SureForms-formulier (stap 8)', form, 'Met verborgen velden met deze labels: ' + (K.velden || []).join(', ') + '. Bevestiging: bericht op dezelfde pagina.', 'sfpb-calc-form'),
				veld('Webhookadres A49 (SureContact)', webhook, 'Na elke inzending stuurt de site deze sleutels naar A49: ' + (K.crm_sleutels || []).join(', ') + '. Een proefbegroting gaat er nooit heen.', 'sfpb-calc-webhook')
			].concat(Object.keys(paginas).map(function (k) { return veld(paginas[k].label, paginas[k].invoer, paginas[k].hulp, 'sfpb-calc-' + k); })).concat([
				logo.node,
				opslaan(),
				el('h2', { text: 'Contactpersoon in de pdf' }),
				veld('Naam', ct.naam, null, 'sfpb-calc-ct-naam'),
				veld('Functie', ct.functie, null, 'sfpb-calc-ct-functie'),
				veld('Profiel', ct.profiel, 'Een korte alinea.', 'sfpb-calc-ct-profiel'),
				foto.node,
				veld('Telefoon', ct.telefoon, null, 'sfpb-calc-ct-tel'),
				veld('E-mail', ct.email, null, 'sfpb-calc-ct-mail'),
				opslaan(),
				el('h2', { text: 'Teksten van het label' }),
				veld('Methode', methode, 'In de pdf: "Daarbinnen werken we met ...". De opbouw volgt altijd de activatiecurve.', 'sfpb-calc-methode'),
				veld('Cijfers in de pdf', feiten, 'Per regel een feit, zoals "4,9 op Google". Leeg: de netwerknorm (staat grijs in het veld). Referenties staan er altijd onder als "op aanvraag".', 'sfpb-calc-feiten'),
				veld('Programma 1 dag', programma['1'], 'Per regel een onderdeel. Begin een regel met "Dag 1:" om per dag te groeperen.', 'sfpb-calc-prog1'),
				veld('Programma 2 dagen', programma['2'], 'Per regel een onderdeel. Begin een regel met "Dag 1:" om per dag te groeperen.', 'sfpb-calc-prog2'),
				veld('Programma 3 dagen', programma['3'], 'Per regel een onderdeel. Begin een regel met "Dag 1:" om per dag te groeperen.', 'sfpb-calc-prog3'),
				el('h3', { text: 'Een zin per doelgroep (programma in de pdf)' })
			]).concat(Object.keys(dg).map(function (k) { return veld(dgNamen[k], dg[k], null, 'sfpb-calc-dg-' + k); })).concat([
				el('h3', { text: 'Uitleg bij het i-teken' })
			]).concat(Object.keys(uit).map(function (k) { return veld(uitNamen[k], uit[k], null, 'sfpb-calc-uit-' + k); })).concat([
				el('h3', { text: 'Referentie' }),
				veld('Citaat', ref.citaat, 'Letterlijk van de incompany-pagina.', 'sfpb-calc-ref-c'),
				veld('Naam', ref.naam, null, 'sfpb-calc-ref-n'),
				veld('Functie en organisatie', ref.functie, null, 'sfpb-calc-ref-f'),
				opslaan(),
				el('h2', { text: 'Norm en afwijking' }),
				el('p', { class: 'sfpb-hulp', text: 'Leeg is de netwerknorm. Op de Nederlandse sites hoort overal de norm te staan; elke afwijking staat bij Overzicht.' })
			]).concat(pRijen).concat([
				veld('Valuta', valuta, 'Leeg: EUR.', 'sfpb-calc-valuta')
			]).concat(Object.keys(ex).map(function (k) { return veld('Extra: ' + k, ex[k], null, 'sfpb-calc-ex-' + k); })).concat(['A', 'B'].map(function (r) { return veld(r === 'A' ? 'Route training' : 'Route evenement', rt[r], null, 'sfpb-calc-rt-' + r); })).concat([
				opslaan(),
				el('h2', { text: 'Proef' }),
				el('p', { class: 'sfpb-hulp', text: 'Maakt een proefbegroting met vaste keuzes (20 deelnemers, 2 dagen) en meteen de pdf via Cloudflare. Telt niet mee en gaat niet naar het CRM.' }),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Maak een proefbegroting', klik: function () { calc(this, 'calc-proef', '/proef', {}, 'Klaar', function (a) { ui.calcProef = a; }); } }),
					flitsPlek('calc-proef')
				]),
				proefUit,
				el('h2', { text: 'Export en import' }),
				el('p', { class: 'sfpb-hulp', text: 'De instellingen als JSON, om ze van een ander label over te nemen. Plak een export en kies Importeren.' }),
				exportVak,
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Exporteren', klik: function () { exportVak.value = JSON.stringify({ instellingen: I }, null, 1); } }),
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Importeren', klik: function () {
						var data; try { data = JSON.parse(exportVak.value); } catch (e) { window.alert('Dit is geen geldige JSON.'); return; }
						calc(this, 'calc-import', '/instellingen', data, 'Geimporteerd');
					} }),
					flitsPlek('calc-import')
				]),
				K.log && K.log.length ? el('h2', { text: 'Logboek' }) : null,
				K.log && K.log.length ? el('ul', { class: 'sfpb-hulp' }, K.log.map(function (r) { return el('li', { text: r.tijd + ' UTC, ' + r.soort + ': ' + r.tekst }); })) : null
			]))
		]);
	}

	/* ---------- Onderdeel: zelftest ---------- */

	/** Aanroep naar /sfp/v1/zelftest; het antwoord vervangt S.zelftest. */
	function zt(knop, sleutel, pad, gegevens, klaarTekst, extra) {
		var opties = { path: '/sfp/v1/zelftest' + pad, method: 'POST' };
		if (gegevens instanceof window.FormData) opties.body = gegevens; else opties.data = gegevens;
		return doe(knop, sleutel, wp.apiFetch(opties).then(function (a) {
			var stand = a && a.stand ? a.stand : a;
			if (stand && stand.tests) S.zelftest = stand;
			if (extra) extra(a);
			return null;
		}), klaarTekst);
	}

	/**
	 * Logo kiezen uit de mediabibliotheek (sinds 3.19.0): een knop met een
	 * voorbeeld, geen getypt nummer. Geeft { node, waarde() }.
	 */
	function logoKeuze(id, url, sleutel, w) {
		/* Sinds 3.39.0 ook voor het zelftestbeeld: w geeft de teksten. */
		w = w || { label: 'Logo op de testpagina', hulp: 'Het logo voor een witte achtergrond. Geen eigen logo: het logo van de site.', kies: 'Kies een logo', ander: 'Kies een ander logo', geen: 'Geen eigen logo', titel: 'Kies het logo', gebruik: 'Gebruik dit logo' };
		var beeld = { id: id || 0, url: url || '' };
		var klein = el('img', { class: 'sfpb-logo-voorb', alt: '' });
		var kies = el('button', { class: 'sfpb-knop', type: 'button' });
		var weg = el('button', { class: 'sfpb-knop sfpb-zacht', type: 'button', text: w.geen });
		function ververs() {
			if (beeld.url) klein.src = beeld.url; else klein.removeAttribute('src');
			klein.hidden = !beeld.url;
			kies.textContent = beeld.id ? w.ander : w.kies;
			weg.hidden = !beeld.id;
		}
		kies.addEventListener('click', function () {
			if (!window.wp || !wp.media) return;
			var kader = wp.media({ title: w.titel, library: { type: 'image' }, multiple: false, button: { text: w.gebruik } });
			kader.on('select', function () {
				var keuze = kader.state().get('selection').first().toJSON();
				beeld.id = keuze.id;
				beeld.url = (keuze.sizes && keuze.sizes.medium ? keuze.sizes.medium.url : keuze.url);
				ververs();
			});
			kader.open();
		});
		weg.addEventListener('click', function () { beeld.id = 0; beeld.url = ''; ververs(); });
		ververs();
		return {
			node: el('div', { class: 'sfpb-veld' }, [
				el('label', { text: w.label }),
				el('div', { class: 'sfpb-rij' }, [klein, kies, weg]),
				el('span', { class: 'sfpb-hulp', text: w.hulp })
			]),
			waarde: function () { return beeld.id; }
		};
	}

	/* Zelftest bij Onderdelen: alleen wat een redacteur gebruikt (sinds 3.19.0).
	 * Pakket, koppelingen, pdf-maker, wissen en logboek staan bij Onderhoud. */
	function detailZelftest() {
		var Z = S.zelftest || { tests: [], cloudflare: {}, log: [] };
		var delen = [];

		Z.tests.forEach(function (t) {
			var I = t.instellingen;
			var pagina = paginaKeuze(I.testpagina, 'Kies de testpagina');
			/* Per extra taal van het pakket een eigen testpagina (sinds 3.11.0). */
			var extraTalen = (t.talen || []).slice(1).map(function (taal) {
				var eigen = (I.talen || {})[taal] || {};
				return { taal: taal, pagina: paginaKeuze(eigen.testpagina || 0, 'Dezelfde testpagina') };
			});
			var logo = logoKeuze(I.logo, I.logo_url, t.test);
			var ctaBeeld = logoKeuze(I.cta_beeld, I.cta_beeld_url, t.test + '-beeld', { label: 'Beeld van de test', hulp: 'Voor de zelftestkaart in de zijkolom van pijler en artikel, bijvoorbeeld de uitslag op een tablet. Geen beeld: het icoon.', kies: 'Kies een beeld', ander: 'Kies een ander beeld', geen: 'Geen beeld', titel: 'Kies het beeld van de test', gebruik: 'Gebruik dit beeld' });
			var proef = { aan: I.proefmodus };
			var hussel = { aan: I.husselen !== false };
			var ctaKop = tekstInvoer(I.cta_kop || '', t.naam || 'Naam van de test');
			var ctaZin = tekstInvoer(I.cta_zin || '', 'Eén zin: wat levert de test op?');
			var ctaKnop = tekstInvoer(I.cta_knop || '', 'Vaste tekst: Doe de zelftest');
			var c = t.tellingen;
			var adressen = I.pdf_adressen || {};
			var waarschuwing = [];
			if (!I.testpagina) waarschuwing.push('Kies de testpagina. Zonder testpagina verschijnt er nergens een oproep en werkt de link naar de pdf niet.');
			if (!I.proefmodus && (!I.webhook_start || !I.webhook_afgerond)) waarschuwing.push('Proefmodus staat uit, maar de koppeling met het CRM is niet compleet (Onderhoud, Zelftest).');
			if (c.crm_mislukt || c.pdf_mislukt) waarschuwing.push('Er ging iets mis bij het versturen. Zie het logboek bij Onderhoud, Zelftest.');

			delen.push(el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
				el('h2', { text: t.naam || t.test }),
				el('p', { class: 'sfpb-hulp', text: 'Gestart: ' + c.gestart + ' (laatste 30 dagen ' + c.gestart_30 + '). Afgerond: ' + c.afgerond + ' (laatste 30 dagen ' + c.afgerond_30 + ').' }),
				waarschuwing.length ? el('div', { class: 'sfpb-let' }, waarschuwing.map(function (w) { return el('span', { text: w }); })) : null,
				veld('Testpagina', pagina, 'De pagina met het blok Zelftest. Knoppen "Doe de test" wijzen hierheen.', 'sfpb-zt-pag-' + t.test),
				adressen[''] ? el('p', { class: 'sfpb-hulp', text: 'De link naar de pdf in de mail: ' + adressen[''] }) : null
			].concat(extraTalen.reduce(function (l, x) {
				return l.concat([
					veld('Testpagina ' + x.taal, x.pagina, adressen[x.taal] ? 'Link naar de pdf: ' + adressen[x.taal] : 'De pagina met het blok Zelftest in deze taal.', 'sfpb-zt-pag-' + t.test + '-' + x.taal)
				]);
			}, [])).concat([
				logo.node,
				schakel(I.proefmodus, 'Proefmodus: niets naar het CRM, de gegevens komen in het logboek', function (nu) { proef.aan = nu; }),
				schakel(I.husselen !== false, 'Vragen en antwoorden husselen: de kernvragen en hun antwoorden in willekeurige volgorde, zonder bloknaam (netwerknorm: aan)', function (nu) { hussel.aan = nu; }),
				el('h3', { text: 'Oproep om de test te doen' }),
				el('p', { class: 'sfpb-hulp', text: 'Eén tekst voor het blok Zelftest-oproep en voor de promokaart en kopkaart van een pijler.' + (Z.site_test === t.test ? ' Dit is de test van de site.' : (Z.site_test ? '' : ' Er is nog geen test van de site: die heeft een gepubliceerde testpagina nodig.')) }),
				veld('Kop', ctaKop, 'Leeg: de naam van de test.', 'sfpb-zt-ctak-' + t.test),
				veld('Zin', ctaZin, 'Hoogstens 220 tekens. Leeg: geen zin.', 'sfpb-zt-ctaz-' + t.test),
				veld('Knoptekst', ctaKnop, 'Leeg: de vaste tekst in de taal van de site.', 'sfpb-zt-ctab-' + t.test),
				ctaBeeld.node,
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						var talen = {}; extraTalen.forEach(function (x) { talen[x.taal] = { testpagina: x.pagina.value }; });
						zt(this, 'zt-' + t.test, '/' + t.test + '/instellingen', { testpagina: pagina.value, logo: logo.waarde(), proefmodus: proef.aan, husselen: hussel.aan, cta_kop: ctaKop.value, cta_zin: ctaZin.value, cta_knop: ctaKnop.value, cta_beeld: ctaBeeld.waarde(), talen: talen });
					} }),
					flitsPlek('zt-' + t.test)
				])
			])));
		});

		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Zelftest', 'Een zelftest voor bezoekers. Het resultaat gaat als pdf per e-mail.'),
			Z.aan ? null : el('div', { class: 'sfpb-let' }, [el('span', { text: 'Het onderdeel staat uit. Zet het aan bij Onderdelen.' })]),
			Z.tests.length ? null : el('p', { text: 'Er is nog geen test op deze site. Een test lees je in bij Onderhoud, Zelftest.' }),
			el('div', { class: 'sfpb-stapel', style: 'gap:40px' }, delen),
			el('p', { class: 'sfpb-hulp' }, [
				'Pakket inlezen, koppeling met het CRM, pdf-maker, gegevens wissen en logboek: ',
				el('a', { href: '#onderhoud', text: 'Onderhoud, Zelftest', klik: function (e) { e.preventDefault(); ui.open.zelftest = true; ga('onderhoud'); } }),
				'.'
			])
		]);
	}

	/* Zelftest bij Onderhoud (sinds 3.19.0): pakket, koppelingen, pdf-maker,
	 * wissen en logboek. Geeft de inhoud voor een uitklapvak. */
	function zelftestOnderhoud() {
		var Z = S.zelftest || { tests: [], cloudflare: {}, log: [] };
		var delen = [];

		// Pakket inlezen (nieuw of een nieuwe versie).
		var naamInvoer = tekstInvoer('', 'Bijvoorbeeld dps');
		var bestand = el('input', { type: 'file', accept: '.zip,application/zip' });
		delen.push(el('div', { class: 'sfpb-stapel' }, [
			el('h3', { text: Z.tests.length ? 'Nieuwe versie of een andere test inlezen' : 'Een testpakket inlezen' }),
			el('p', { class: 'sfpb-hulp', text: 'Het pakket is een zip met de vragen, de uitslagen en het pdf-blad. De vorige versie blijft bewaard.' }),
			Z.zip ? null : el('div', { class: 'sfpb-let' }, [el('span', { text: 'Deze server kan geen zip openen. Lees het pakket in via REST.' })]),
			veld('Naam van de test', naamInvoer, 'Zoals in het pakket: kleine letters, bijvoorbeeld dps.', 'sfpb-zt-naam'),
			veld('Zip met het pakket', bestand, null, 'sfpb-zt-zip'),
			el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Inlezen', klik: function () {
					if (!bestand.files || !bestand.files[0] || !naamInvoer.value.trim()) { window.alert('Kies een zip en vul de naam van de test in.'); return; }
					var fd = new window.FormData();
					fd.append('pakket', bestand.files[0]);
					zt(this, 'zt-inlezen', '/' + encodeURIComponent(naamInvoer.value.trim()) + '/pakket', fd, 'Ingelezen', function (a) {
						if (a && a.let_op && a.let_op.length) window.alert('Ingelezen. Let op:\n- ' + a.let_op.join('\n- '));
					}).catch(function () {});
				} }),
				flitsPlek('zt-inlezen')
			])
		]));

		// Per test: pakket en koppeling met het CRM.
		Z.tests.forEach(function (t) {
			var I = t.instellingen;
			var c = t.tellingen;
			var whStart = tekstInvoer('', I.webhook_start ? 'Ingesteld; laat leeg om te houden' : 'https://...', 'password');
			var whAf = tekstInvoer('', I.webhook_afgerond ? 'Ingesteld; laat leeg om te houden' : 'https://...', 'password');
			[whStart, whAf].forEach(function (w) { w.setAttribute('autocomplete', 'off'); });
			var waarschuwing = [];
			if (!t.blad) waarschuwing.push('Dit pakket heeft geen pdf-blad: er komt geen pdf.');
			if (c.crm_mislukt) waarschuwing.push(c.crm_mislukt + ' verzending(en) naar het CRM zijn mislukt. Zie het logboek.');
			if (c.pdf_mislukt) waarschuwing.push(c.pdf_mislukt + ' pdf(s) zijn niet gemaakt. Zie het logboek.');
			delen.push(el('div', { class: 'sfpb-stapel' }, [
				el('h3', { text: (t.naam || t.test) + ' (' + t.test + ')' }),
				el('p', { class: 'sfpb-hulp', text: 'Pakket ' + t.versie + ', ingelezen ' + t.ingelezen + '. ' + t.vragen + ' vragen; lang ' + (t.lengtes.long || 0) + (t.lengtes.short ? ', kort ' + t.lengtes.short : '') + '. Pdf klaar: ' + c.pdf_klaar + '. In de wachtrij: CRM ' + c.crm_wacht + ', pdf ' + c.pdf_wacht + '.' }),
				waarschuwing.length ? el('div', { class: 'sfpb-let' }, waarschuwing.map(function (w) { return el('span', { text: w }); })) : null,
				t.let_op.length ? el('div', { class: 'sfpb-weet' }, t.let_op.map(function (w) { return el('span', { text: w }); })) : null,
				veld('Webhook bij de start (SureContact)', whStart, 'Wordt nooit getoond. Typ - om te wissen.', 'sfpb-zt-whs-' + t.test),
				veld('Webhook bij het afronden (SureContact)', whAf, 'Wordt nooit getoond. Typ - om te wissen.', 'sfpb-zt-wha-' + t.test),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						zt(this, 'zt-wh-' + t.test, '/' + t.test + '/instellingen', { webhook_start: whStart.value, webhook_afgerond: whAf.value });
					} }),
					t.vorige ? el('button', { class: 'sfpb-knop', type: 'button', text: 'Vorige pakketversie terugzetten', klik: function () {
						if (window.confirm('De vorige versie van het pakket terugzetten?')) zt(this, 'zt-wh-' + t.test, '/' + t.test + '/pakket/terug', {}, 'Teruggezet');
					} }) : null,
					flitsPlek('zt-wh-' + t.test)
				])
			]));
		});

		// Pdf-maker: Cloudflare Browser Run.
		var cf = Z.cloudflare || {};
		var account = tekstInvoer('', cf.account ? 'Ingesteld; laat leeg om te houden' : '32 tekens');
		var token = tekstInvoer('', cf.token ? 'Ingesteld; laat leeg om te houden' : 'Token met Browser Run - Edit', 'password');
		token.setAttribute('autocomplete', 'off');
		delen.push(el('div', { class: 'sfpb-stapel' }, [
			el('h3', { text: 'Pdf maken: Cloudflare Browser Run' }),
			el('p', { class: 'sfpb-hulp', text: (cf.account && cf.token ? 'Ingesteld.' : 'Nog niet ingesteld: de site maakt nog geen pdf.') + (cf.pauze ? ' Cloudflare vroeg om te wachten tot ' + cf.pauze + '.' : '') }),
			veld('Account-ID', account, 'Wordt nooit getoond. Typ - om te wissen.', 'sfpb-zt-cfa'),
			veld('Token', token, 'Wordt nooit getoond. Typ - om te wissen.', 'sfpb-zt-cft'),
			el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
					zt(this, 'zt-cf', '/cloudflare', { account: account.value, token: token.value });
				} }),
				flitsPlek('zt-cf')
			])
		]));

		// Gegevens van een deelnemer wissen.
		var wisMail = tekstInvoer('', 'naam@voorbeeld.nl', 'email');
		delen.push(el('div', { class: 'sfpb-stapel' }, [
			el('h3', { text: 'Gegevens van een deelnemer wissen' }),
			el('p', { class: 'sfpb-hulp', text: 'Voor een verwijderverzoek: wist alle tests, pdf\'s en deelafbeeldingen van dit e-mailadres op deze site. Het contact in het CRM blijft staan.' }),
			veld('E-mailadres', wisMail, null, 'sfpb-zt-wis'),
			el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop', type: 'button', text: 'Wissen', klik: function () {
					var m = wisMail.value.trim();
					if (!m || !window.confirm('Alles van ' + m + ' definitief wissen?')) return;
					zt(this, 'zt-wis', '/wissen', { email: m }, 'Gewist', function (a) { window.alert(a.gewist + ' test(s) gewist.'); });
				} }),
				flitsPlek('zt-wis')
			])
		]));

		// Logboek.
		var log = (Z.log || []).map(function (r) {
			var regel = r.tijd + ' UTC · ' + r.test + ' · ' + r.tekst;
			return r.gegevens && Object.keys(r.gegevens).length
				? el('details', { class: 'sfpb-vouw' }, [el('summary', { text: regel }), el('pre', { style: 'white-space:pre-wrap;overflow-wrap:anywhere;font-size:12px', text: JSON.stringify(r.gegevens, null, 2) })])
				: el('p', { class: r.soort === 'fout' ? 'sfpb-mis' : 'sfpb-hulp', text: regel });
		});
		delen.push(el('div', { class: 'sfpb-stapel' }, [el('h3', { text: 'Logboek (laatste 20)' })].concat(log.length ? log : [el('p', { class: 'sfpb-hulp', text: 'Nog niets.' })])));

		var mis = Z.tests.some(function (t) { return t.tellingen.crm_mislukt || t.tellingen.pdf_mislukt; });
		return vouw('zelftest', 'Zelftest', status(mis ? false : (Z.tests.length ? true : null), mis ? 'Vraagt aandacht' : (Z.tests.length ? Z.tests.length + (1 === Z.tests.length ? ' test' : ' tests') : 'Geen test')), [el('div', { class: 'sfpb-stapel', style: 'gap:32px' }, delen)]);
	}

	/* ---------- Onderdeel: footerlinks ---------- */

	function detailFooter() {
		if (!ui.footer) {
			ui.footer = JSON.parse(JSON.stringify(S.footer.groepen || []));
		}
		var groepen = ui.footer;
		var blokken = el('div', { class: 'sfpb-stapel' });
		var vb = el('div', { class: 'sfpb-footvoorb' });

		function linkNaam(l) {
			return l.label || (l.soort === 'pagina' ? paginaTitel(l.id) : '') || '(pagina bestaat niet meer)';
		}
		function tekenVb() {
			vb.innerHTML = '';
			groepen.forEach(function (g) {
				vb.appendChild(el('div', null, [el('div', { class: 'sfpb-fkop', text: g.naam || 'Naam van de groep' }), el('div', { class: 'sfpb-flinks', text: g.links.map(linkNaam).join(' • ') })]));
			});
			if (!groepen.length) vb.appendChild(el('span', { class: 'sfpb-hulp', text: 'Nog geen groepen.' }));
		}
		groepen.forEach(function (g, gi) {
			var naam = tekstInvoer(g.naam);
			naam.addEventListener('input', function () { g.naam = naam.value; tekenVb(); });
			var lijst = el('div', { class: 'sfpb-lijst' });
			g.links.forEach(function (l, li) {
				lijst.appendChild(el('div', { class: 'sfpb-regel' }, [
					el('span', { class: 'sfpb-groei' }, [el('b', { text: linkNaam(l) }), l.soort === 'link' ? el('br') : null, l.soort === 'link' ? el('span', { class: 'sfpb-hulp', text: l.url }) : null]),
					el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', 'aria-label': linkNaam(l) + ' omhoog', text: 'Omhoog', disabled: li === 0, klik: function () { g.links.splice(li - 1, 0, g.links.splice(li, 1)[0]); teken(); } }),
					el('button', { class: 'sfpb-knop sfpb-klein sfpb-weg', type: 'button', 'aria-label': linkNaam(l) + ' weghalen', text: 'Weghalen', klik: function () { g.links.splice(li, 1); teken(); } })
				]));
			});
			var kies = paginaKeuze('', null);
			kies.setAttribute('aria-label', 'Kies een pagina');
			var lTekst = tekstInvoer('', 'Tekst van de link');
			var lUrl = tekstInvoer('', 'Plak de link', 'url');
			lTekst.style.maxWidth = lUrl.style.maxWidth = '200px';
			blokken.appendChild(el('div', { class: 'sfpb-groepvak' }, [
				veld('Naam van de groep', naam, null, 'sfpb-ft-naam-' + gi),
				lijst,
				el('div', { class: 'sfpb-rij' }, [kies, el('button', { class: 'sfpb-knop', type: 'button', text: 'Pagina toevoegen', klik: function () {
					var id = Number(kies.value);
					if (g.links.length >= 20) { window.alert('Een groep heeft hoogstens 20 links.'); return; }
					if (id && !g.links.some(function (x) { return x.soort === 'pagina' && Number(x.id) === id; })) { g.links.push({ soort: 'pagina', id: id, label: '' }); teken(); }
				} })]),
				el('div', { class: 'sfpb-rij' }, [lTekst, lUrl, el('button', { class: 'sfpb-knop', type: 'button', text: 'Andere link toevoegen', klik: function () {
					if (!lTekst.value.trim() || !lUrl.value.trim()) { (lTekst.value.trim() ? lUrl : lTekst).focus(); return; }
					if (g.links.length >= 20) { window.alert('Een groep heeft hoogstens 20 links.'); return; }
					g.links.push({ soort: 'link', url: lUrl.value.trim(), label: lTekst.value.trim() }); teken();
				} })]),
				el('button', { class: 'sfpb-knop sfpb-tekst sfpb-weg', type: 'button', style: 'align-self:flex-start', text: 'Deze groep weghalen', klik: function () { groepen.splice(gi, 1); teken(); } })
			]));
		});
		tekenVb();

		return el('section', { class: 'sfpb-scherm' }, [
			terugKnop(),
			kop('Footerlinks', 'De groepen met links onderaan de site.'),
			!S.footer.vlak ? el('div', { class: 'sfpb-let' }, [el('span', { text: 'Het footervlak voor de links (Footer Widget 4 in Astra) is leeg of ontbreekt. De lijst komt op de plek van dat vlak en is nu dus niet te zien. Zet er in Astra een widget in; de lijst vervangt hem.' })]) : null,
			(S.footer.widget && !groepen.length) ? el('div', { class: 'sfpb-weet' }, [
				el('span', { text: 'De links staan nu als HTML in een widget in de footer. Neem ze over om ze hier als lijst te beheren. Er verandert pas iets op de site als je daarna opslaat.' }),
				el('div', { class: 'sfpb-rij' }, [el('button', { class: 'sfpb-knop', type: 'button', text: 'Neem de links over', klik: function () {
					var b = this; b.disabled = true;
					api('/footer/widget').then(function (antw) { ui.footer = antw.groepen || []; teken(); }, function (e) { b.disabled = false; window.alert(foutTekst(e)); });
				} })])
			]) : null,
			el('div', { class: 'sfpb-twee' }, [
				el('div', { class: 'sfpb-stapel sfpb-ruim' }, [
					blokken,
					el('button', { class: 'sfpb-knop', type: 'button', style: 'align-self:flex-start', text: 'Groep toevoegen', disabled: groepen.length >= 6, klik: function () { groepen.push({ naam: '', links: [] }); teken(); } }),
					el('p', { class: 'sfpb-hulp', text: 'Een groep zonder naam of zonder links wordt niet bewaard. De lijst komt op de plek van de widget in de footer: laat die widget staan. Hoogstens 6 groepen. Zonder groepen toont de site weer de widget zelf.' }),
					el('div', { class: 'sfpb-rij' }, [
						el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
							bewaarInstellingen(this, 'footer', { footer: { groepen: groepen } }, null, function () { ui.footer = null; });
						} }),
						flitsPlek('footer')
					])
				]),
				voorbeeld([el('div', { class: 'sfpb-m' }, [vb])])
			])
		]);
	}

	/* ---------- Cursusdata ---------- */

	function smTekst(sm) {
		var dagen = (sm.data || []).map(datumTekst).join(' | ');
		var tijd = sm.start && sm.eind ? ' (' + sm.start + ' - ' + sm.eind + ')' : (sm.start ? ' (vanaf ' + sm.start + ')' : (sm.eind ? ' (tot ' + sm.eind + ')' : ''));
		return dagen + tijd;
	}

	function schermCursusdata() {
		var c = Object.assign({}, S.cursusdata);
		if (!ui.cursusdata || ui.cursusdata.oud) {
			if (!ui.cursusdata || !ui.cursusdata.bezig) {
				ui.cursusdata = Object.assign(ui.cursusdata || {}, { bezig: true });
				api('/cursusdata').then(function (d) { ui.cursusdata = { paginas: d.paginas || [], oud: false }; teken(); }, function () { ui.cursusdata.bezig = false; });
			}
			if (!ui.cursusdata.paginas) {
				return el('section', { class: 'sfpb-scherm' }, [kop('Cursusdata', 'Startmomenten van trainingen.'), el('p', { class: 'sfpb-hulp', text: 'Trainingen laden…' })]);
			}
		}
		c.paginas = ui.cursusdata.paginas;
		var lijst = el('div', { class: 'sfpb-lijst' });
		c.paginas.forEach(function (p) {
			var open = ui.cdOpen === p.id;
			if (open && !ui.cdData) {
				ui.cdData = JSON.parse(JSON.stringify(p.data.length ? p.data : [{ data: [''] }]));
			}
			// Sinds 3.43.0: met een prijs per aantal dagen staat de variant en de prijs erbij.
			var prijzen = (p.info && p.info.prijzen && !Array.isArray(p.info.prijzen)) ? p.info.prijzen : {};
			var metVariant = Object.keys(prijzen).length > 0;
			function variantTekst(sm) {
				if (!metVariant) return '';
				var n = (sm.data || []).length, bedrag = prijzen[n] || (p.info && p.info.prijs) || 0;
				return ' \u00b7 ' + n + (n === 1 ? ' dag' : ' dagen') + (bedrag ? ' \u00b7 \u20ac ' + Number(bedrag).toLocaleString('nl-NL') : '');
			}
			var samenvatting = p.data.length
				? el('span', { class: 'sfpb-hulp' }, p.data.map(function (sm, i) { return el('span', { style: 'display:block', text: (i + 1) + '. ' + smTekst(sm) + variantTekst(sm) }); }))
				: el('span', { class: 'sfpb-hulp', text: 'Geen startmomenten ingesteld.' });
			var rij = el('div', { class: 'sfpb-regel' }, [
				el('span', { class: 'sfpb-groei' }, [el('b', { text: p.titel }), el('br'), samenvatting]),
				flitsPlek('cd-' + p.id),
				open ? null : el('button', { class: 'sfpb-knop', type: 'button', text: 'Bewerken', klik: function () { ui.cdOpen = p.id; ui.cdData = null; ui.cdInfo = null; teken(); } })
			]);
			lijst.appendChild(rij);
			if (open) {
				var data = ui.cdData;
				var bewerk = el('div', { class: 'sfpb-stapel', style: 'padding:0 0 20px' });
				data.forEach(function (sm, si) {
					var start = el('input', { type: 'time', value: sm.start || '', 'aria-label': 'Begintijd' });
					var eind = el('input', { type: 'time', value: sm.eind || '', 'aria-label': 'Eindtijd' });
					start.addEventListener('change', function () { sm.start = start.value; });
					eind.addEventListener('change', function () { sm.eind = eind.value; });
					var dagen = el('div', { class: 'sfpb-stapel sfpb-krap' });
					(sm.data || []).forEach(function (d, di) {
						var inp = el('input', { type: 'date', value: d || '', 'aria-label': 'Dag ' + (di + 1) });
						inp.addEventListener('change', function () { sm.data[di] = inp.value; });
						dagen.appendChild(el('div', { class: 'sfpb-rij' }, [
							el('span', { style: 'min-width:52px', text: 'Dag ' + (di + 1) }), inp,
							sm.data.length > 1 ? el('button', { class: 'sfpb-knop sfpb-klein sfpb-weg', type: 'button', text: 'Weghalen', 'aria-label': 'Dag ' + (di + 1) + ' weghalen', klik: function () { sm.data.splice(di, 1); teken(); } }) : null
						]));
					});
					var status = el('select', { 'aria-label': 'Status van startmoment ' + (si + 1) }, [
						el('option', { value: '', text: 'Nog plekken vrij' }),
						el('option', { value: 'laatste', text: 'Laatste plekken' }),
						el('option', { value: 'vol', text: 'Vol' })
					]);
					status.value = sm.status || '';
					status.addEventListener('change', function () { sm.status = status.value; });
					bewerk.appendChild(el('div', { class: 'sfpb-sm' }, [
						el('div', { class: 'sfpb-rij sfpb-tussen' }, [el('h3', { text: 'Startmoment ' + (si + 1) }), el('button', { class: 'sfpb-knop sfpb-klein sfpb-weg', type: 'button', text: 'Startmoment weghalen', klik: function () { data.splice(si, 1); teken(); } })]),
						el('div', { class: 'sfpb-rij' }, [el('span', { style: 'min-width:52px', text: 'Lestijd' }), start, 'tot', eind]),
						el('div', { class: 'sfpb-rij' }, [el('span', { style: 'min-width:52px', text: 'Status' }), status]),
						dagen,
						(sm.data || []).length < 10 ? el('button', { class: 'sfpb-knop sfpb-klein', type: 'button', style: 'align-self:flex-start', text: 'Dag toevoegen', klik: function () { sm.data.push(''); teken(); } }) : null
					]));
				});
				if (!ui.cdInfo) {
					ui.cdInfo = Object.assign({ plaats: '', prijs: 0 }, p.info || {});
				}
				var info = ui.cdInfo;
				var plaats = el('input', { type: 'text', value: info.plaats || '', placeholder: 'Bijvoorbeeld: Utrecht, op loopafstand van Centraal Station', 'aria-label': 'Plaats' });
				plaats.addEventListener('input', function () { info.plaats = plaats.value; });
				var prijs = el('input', { type: 'number', min: '0', step: '1', value: info.prijs ? String(info.prijs) : '', 'aria-label': 'Prijs in euro exclusief btw' });
				prijs.addEventListener('input', function () { info.prijs = prijs.value; });
				// Sinds 3.43.0: prijs per aantal dagen (cursusvarianten).
				info.prijzen = Object.assign({}, info.prijzen || {});
				var perDagen = el('div', { class: 'sfpb-rij' }, [1, 2, 3].map(function (n) {
					var inv = el('input', { type: 'number', min: '0', step: '1', value: info.prijzen[n] ? String(info.prijzen[n]) : '', 'aria-label': 'Prijs voor ' + n + (n === 1 ? ' dag' : ' dagen') + ' in euro exclusief btw', style: 'max-width:120px' });
					inv.addEventListener('input', function () { if (inv.value) { info.prijzen[n] = inv.value; } else { delete info.prijzen[n]; } });
					return el('span', { class: 'sfpb-rij' }, [el('span', { text: n + (n === 1 ? ' dag' : ' dagen') }), inv]);
				}));
				bewerk.appendChild(el('div', { class: 'sfpb-sm' }, [
					el('h3', { text: 'Op de groepskaarten' }),
					el('div', { class: 'sfpb-veld' }, [el('span', { class: 'sfpb-label', text: 'Plaats' }), plaats]),
					el('div', { class: 'sfpb-veld' }, [el('span', { class: 'sfpb-label', text: 'Prijs in euro, exclusief btw' }), prijs, el('span', { class: 'sfpb-hulp', text: 'Leeg: de groepskaarten tonen geen prijs.' })]),
					el('div', { class: 'sfpb-veld' }, [el('span', { class: 'sfpb-label', text: 'Prijs per aantal dagen, in euro, exclusief btw' }), perDagen, el('span', { class: 'sfpb-hulp', text: 'Een groep met drie data is de variant van 3 dagen en krijgt die prijs. Vul je hier een prijs in, dan krijgt de pagina de keuze 1, 2 of 3 dagen voor de varianten met een groep. Leeg: alles zoals nu, met de prijs hierboven.' })])
				]));
				bewerk.appendChild(el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Startmoment toevoegen', klik: function () { data.push({ data: [''] }); teken(); } }),
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						doe(this, 'cd-' + p.id, api('/cursusdata/' + p.id, 'POST', { data: data, info: ui.cdInfo }), null, function () { ui.cdOpen = 0; ui.cdData = null; ui.cdInfo = null; ui.cursusdata.oud = true; });
					} }),
					el('button', { class: 'sfpb-knop', type: 'button', text: 'Annuleren', klik: function () { ui.cdOpen = 0; ui.cdData = null; ui.cdInfo = null; teken(); } })
				]));
				lijst.appendChild(bewerk);
			}
		});
		if (!c.paginas.length) {
			lijst.appendChild(el('div', { class: 'sfpb-regel' }, [el('span', { class: 'sfpb-hulp', text: 'Deze site heeft geen trainingen. Een pagina wordt een training als je bij Pagina\'s de soort Training kiest.' })]));
		}
		var start = el('input', { type: 'time', value: c.start, 'aria-label': 'Standaard begintijd' });
		var eind = el('input', { type: 'time', value: c.eind, 'aria-label': 'Standaard eindtijd' });
		var mail = tekstInvoer(S.onderhoud.cron_email, S.onderhoud.beheer_email, 'email');
		// Wachtlijst: zonder toekomstige groep wordt het inschrijfformulier het wachtlijstformulier.
		function formKeuze(waarde) {
			var s = el('select');
			s.appendChild(el('option', { value: '', text: 'Geen' }));
			(c.formulieren || []).forEach(function (f) { s.appendChild(el('option', { value: String(f.id), text: f.titel + ' (' + f.id + ')' })); });
			if (waarde && !(c.formulieren || []).some(function (f) { return f.id === Number(waarde); })) {
				s.appendChild(el('option', { value: String(waarde), text: 'Dit formulier is niet meer gepubliceerd' }));
			}
			s.value = waarde ? String(waarde) : '';
			if (s.selectedIndex < 0) s.selectedIndex = 0;
			return s;
		}
		var inschrijf = formKeuze(c.inschrijf_formulier);
		var wachtlijst = formKeuze(c.wachtlijst_formulier);
		return el('section', { class: 'sfpb-scherm' }, [
			kop('Cursusdata', 'Startmomenten van trainingen. Ze staan op de trainingspagina en in de keuzelijst van het aanmeldformulier.'),
			!onderdeel('cursusdata').aan ? el('div', { class: 'sfpb-weet' }, [el('span', { text: 'Het onderdeel Cursusdata staat uit. Zet het aan bij Onderdelen om startmomenten te tonen.' })]) : null,
			el('div', { class: 'sfpb-kaart' }, [lijst]),
			el('div', { class: 'sfpb-kaart' }, [
				el('h2', { text: 'Voor alle trainingen' }),
				el('div', { class: 'sfpb-veld' }, [el('span', { class: 'sfpb-label', text: 'Lestijd als een startmoment geen eigen tijd heeft' }), el('div', { class: 'sfpb-rij' }, [start, 'tot', eind]), el('span', { class: 'sfpb-hulp', text: 'Leeg: de site toont dan geen lestijd.' })]),
				veld('Melding over ontbrekende of verlopen data gaat naar', mail, 'Leeg: het e-mailadres van de sitebeheerder.', 'sfpb-cd-mail'),
				veld('Inschrijfformulier', inschrijf, 'Het formulier op de trainingspagina\'s.', 'sfpb-cd-inschrijf'),
				veld('Wachtlijstformulier', wachtlijst, 'Heeft een training geen groep meer met een eerste dag vandaag of later, dan staat dit formulier op de plek van het inschrijfformulier en tonen de data de wachtlijsttekst (Teksten, Formulieren en cursusdata). Blokken met de klasse sfp-met-data staan er dan niet, blokken met sfp-zonder-data wel. Geen: de pagina blijft zoals hij is.', 'sfpb-cd-wachtlijst'),
				el('div', { class: 'sfpb-rij' }, [
					el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
						bewaarInstellingen(this, 'cd-alg', { cursus_tijd_default_start: start.value, cursus_tijd_default_eind: eind.value, cron_email: mail.value, inschrijf_formulier: inschrijf.value, wachtlijst_formulier: wachtlijst.value });
					} }),
					flitsPlek('cd-alg')
				])
			])
		]);
	}

	/* ---------- Teksten ---------- */

	function schermTeksten() {
		var velden = [];
		var groepen = el('div');
		S.teksten.forEach(function (g, gi) {
			var inhoud = el('div', { class: 'sfpb-inhoud' });
			var eigen = 0;
			g.items.forEach(function (t) {
				var inp = t.lang ? el('textarea', { value: t.waarde, placeholder: t.standaard }) : tekstInvoer(t.waarde, t.standaard);
				inp.dataset.id = t.id;
				velden.push(inp);
				if (t.waarde) eigen++;
				inhoud.appendChild(veld(t.label, inp, t.standaard ? null : 'Voor de taal van deze site is er geen standaardtekst.', 'sfpb-tk-' + t.id));
			});
			var sleutel = 'tk-' + g.groep;
			var d = el('details', { class: 'sfpb-vouw', open: ui.open[sleutel] !== undefined ? ui.open[sleutel] : gi === 0 }, [
				el('summary', null, [g.groep, el('span', { class: 'sfpb-status', text: meervoud(g.items.length, 'tekst', 'teksten') + (eigen ? ', ' + eigen + ' aangepast' : '') })]),
				inhoud
			]);
			d.addEventListener('toggle', function () { ui.open[sleutel] = d.open; });
			groepen.appendChild(d);
		});
		var talen = { nl: 'Nederlands', en: 'Engels', pt: 'Braziliaans-Portugees' };
		return el('section', { class: 'sfpb-scherm' }, [
			kop('Teksten', 'Vaste teksten die bezoekers zien. In elk veld staat de standaardtekst in de taal van de site (' + (talen[S.site.taal] || S.site.taal) + '). Typ er alleen iets in als je het anders wilt.'),
			groepen,
			el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
					var t = {};
					velden.forEach(function (v) { t[v.dataset.id] = v.value; });
					bewaarInstellingen(this, 'teksten', { teksten: t });
				} }),
				flitsPlek('teksten')
			])
		]);
	}

	/* ---------- Onderhoud ---------- */

	function vouw(sleutel, titel, statusNode, inhoud) {
		var d = el('details', { class: 'sfpb-vouw', open: !!ui.open[sleutel] }, [
			el('summary', null, [titel, statusNode]),
			el('div', { class: 'sfpb-inhoud' }, inhoud)
		]);
		d.addEventListener('toggle', function () { ui.open[sleutel] = d.open; });
		return d;
	}

	/* Op de bronsite. De stand is de opdracht per website, geen ontvangstbevestiging. */
	function schermFuncties() {
		var scherm = el('div', { class: 'sfpb-scherm sfpb-functies' }, [
			kop('Functies per website', 'Vink aan waar je een functie wilt gebruiken en sla je keuze op.')
		]);
		var inhoud = el('div', { class: 'sfpb-stapel' });
		scherm.appendChild(inhoud);

		// De vaste navigatie kan bij een terugsprong over het actieve vinkje vallen.
		scherm.addEventListener('focusin', function (e) {
			requestAnimationFrame(function () {
				var balk = wortel.querySelector('.sfpb-top');
				if (!balk || document.activeElement !== e.target) return;
				var doel = e.target.closest('label') || e.target;
				if (doel.getBoundingClientRect().top < balk.getBoundingClientRect().bottom + 4) {
					doel.scrollIntoView({ block: 'center', behavior: 'instant' });
				}
			});
		});

		function laden() {
			inhoud.replaceChildren(el('p', { role: 'status', text: 'Keuzes ophalen…' }));
			api('/functies').then(function (stand) {
				ui.functies = stand;
				ui.wijzigingen = {};
				toon(stand);
			}, function (fout) {
				inhoud.replaceChildren(el('p', { role: 'alert', text: foutTekst(fout) }),
					el('button', { type: 'button', class: 'sfpb-knop', text: 'Opnieuw proberen', klik: laden }));
			});
		}

		function toon(stand) {
			var wijzigingen = ui.wijzigingen, velden = [];
			var melding = el('p', { role: 'status', class: 'sfpb-zacht' });
			var fout = el('p', { role: 'alert', class: 'sfpb-mis' });
			var herlaad = el('button', { type: 'button', class: 'sfpb-knop', hidden: true, text: 'Opgeslagen keuzes laden', klik: laden });
			var herstel = el('button', { type: 'button', class: 'sfpb-knop', text: 'Wijzigingen terugdraaien', klik: function () {
				ui.wijzigingen = {};
				toon(stand);
				inhoud.querySelector('input').focus();
			} });
			var bewaar = el('button', { type: 'button', class: 'sfpb-knop sfpb-hoofd', text: 'Opslaan', klik: opslaan });
			inhoud.replaceChildren();

			function bijwerken() {
				var aantal = Object.keys(wijzigingen).reduce(function (n, id) { return n + Object.keys(wijzigingen[id]).length; }, 0);
				herstel.hidden = !aantal;
				bewaar.disabled = !aantal || ui.functiesBezig || !herlaad.hidden;
				melding.textContent = aantal ? meervoud(aantal, 'wijziging', 'wijzigingen') + ' nog niet opgeslagen' : '';
			}

			function opslaan() {
				ui.functiesBezig = true;
				velden.concat([bewaar, herstel]).forEach(function (b) { b.disabled = true; });
				melding.textContent = 'Bezig met opslaan…';
				fout.textContent = '';
				api('/functies', 'POST', { versie: stand.versie, wijzigingen: wijzigingen }).then(function (antwoord) {
					ui.functiesBezig = false;
					ui.functies = antwoord;
					ui.wijzigingen = {};
					if (!scherm.isConnected) {
						if (ui.scherm === 'functies') teken();
						return;
					}
					toon(antwoord);
					var status = inhoud.querySelector('[role=status]');
					status.textContent = 'Keuzes opgeslagen.';
					status.className = 'sfpb-bewaard';
					status.tabIndex = -1;
					status.focus({ preventScroll: true });
				}, function (e) {
					ui.functiesBezig = false;
					if (!scherm.isConnected) {
						if (ui.scherm === 'functies') teken();
						return;
					}
					velden.concat([herstel]).forEach(function (b) { b.disabled = false; });
					herlaad.hidden = !(e && e.code === 'sfp_functies_conflict');
					fout.textContent = foutTekst(e);
					bijwerken();
				});
			}

			Object.keys(stand.functies).forEach(function (id) {
				var functie = stand.functies[id];
				var lijst = el('div', { class: 'sfpb-functie-sites', role: 'group', 'aria-label': functie.naam });
				var kaart = el('section', { class: 'sfpb-kaart' }, [
					el('div', { class: 'sfpb-kop' }, [el('h2', { text: functie.naam }), el('p', { text: functie.uitleg })]), lijst
				]);
				Object.keys(stand.sites).forEach(function (site) {
					var naam = site === 'sws' ? 'SwS' : site.toUpperCase();
					var basis = functie.keuzes[site], deels = functie.deels && functie.deels[site];
					var keuze = wijzigingen[id] && site in wijzigingen[id] ? wijzigingen[id][site] : basis;
					var vak = el('input', { type: 'checkbox', name: id + '-' + site });
					var tekst = el('span', { class: 'sfpb-functie-keuze' });
					var terug = deels ? el('button', { type: 'button', class: 'sfpb-terug', text: naam + ' terug naar ' + deels.toLowerCase(), klik: function () {
						wijzig(null);
						vak.focus();
					} }) : null;
					function zet(waarde) {
						vak.checked = waarde === true;
						vak.indeterminate = waarde === null;
						tekst.textContent = waarde === null ? deels : (waarde ? 'Aan' : 'Uit');
						if (terug) terug.hidden = waarde === null;
					}
					function wijzig(waarde) {
						if (!wijzigingen[id]) wijzigingen[id] = {};
						if (basis === waarde) delete wijzigingen[id][site];
						else wijzigingen[id][site] = waarde;
						if (!Object.keys(wijzigingen[id]).length) delete wijzigingen[id];
						zet(waarde);
						bijwerken();
					}
					vak.addEventListener('change', function () { wijzig(vak.checked); });
					velden.push(vak);
					zet(keuze);
					lijst.appendChild(el('label', { class: 'sfpb-functie-site' }, [
						vak, el('span', { class: 'sfpb-functie-naam' }, [
							el('strong', { text: naam }), el('span', { text: stand.sites[site] })
						]), tekst
					]));
					if (terug) {
						kaart.appendChild(terug);
						velden.push(terug);
					}
				});
				inhoud.appendChild(kaart);
			});
			inhoud.appendChild(el('div', { class: 'sfpb-rij sfpb-functie-acties' }, [bewaar, herstel, melding, herlaad]));
			inhoud.appendChild(fout);
			inhoud.appendChild(el('p', { class: 'sfpb-zacht sfpb-functie-info', text: 'Andere websites met deze pluginversie halen hun keuzes elk kwartier op. De cache kan veranderingen later zichtbaar maken.' }));
			bijwerken();
		}
		if (ui.functiesBezig) inhoud.appendChild(el('p', { role: 'status', text: 'Bezig met opslaan…' }));
		else if (ui.functies && Object.keys(ui.wijzigingen).length) toon(ui.functies);
		else laden();
		return scherm;
	}

	function schermOnderhoud() {
		var o = S.onderhoud;

		// Versie en updates.
		var kanaal = el('select', null, [el('option', { value: '', text: 'Gewone versies' }), el('option', { value: 'proef', text: 'Ook proefversies' })]);
		kanaal.value = o.kanaal;
		var updateUit = el('p', { hidden: !ui.update, text: ui.update || '' });
		var versie = vouw('versie', 'Versie en updates', status(true, 'Versie ' + S.versie), [
			veld('Deze site krijgt', kanaal, 'Proefversies zijn bedoeld voor één site tegelijk.', 'sfpb-oh-kanaal'),
			el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () { bewaarInstellingen(this, 'oh-kanaal', { update_kanaal: kanaal.value }); } }),
				flitsPlek('oh-kanaal')
			]),
			el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop', type: 'button', text: 'Kijk nu of er een nieuwe versie is', klik: function () {
					var b = this; b.disabled = true;
					wp.apiFetch({ path: '/sfp/v1/updater/ververs', method: 'POST' }).then(function (a) {
						b.disabled = false;
						ui.update = a.aangeboden ? 'Versie ' + a.aangeboden + ' staat klaar. Werk bij op het scherm Plugins.' : 'Je hebt de nieuwste versie (' + a.geinstalleerd + ').';
						updateUit.textContent = ui.update; updateUit.hidden = false;
					}, function (e) { b.disabled = false; updateUit.textContent = foutTekst(e); updateUit.hidden = false; });
				} })
			]),
			updateUit
		]);

		// Resten van oude plugins.
		var teveel = o.autoload_kb > 800;
		var resten = vouw('resten', 'Resten van oude plugins', status(!teveel, teveel ? 'Vraagt aandacht' : 'In orde'), [
			el('p', { text: 'Instellingen van plugins die niet meer actief zijn, maken elke pagina iets trager. Nu ' + o.autoload_kb + ' KB; boven 800 KB wordt het een probleem.' }),
			o.autoload_url ? el('a', { class: 'sfpb-knop', style: 'align-self:flex-start', href: o.autoload_url, text: 'Bekijk en ruim op' }) : null
		]);

		// Boekformulier sneller.
		var lean = { aan: o.lean_aan };
		var vinkjes = el('div', { class: 'sfpb-stapel sfpb-krap' });
		o.plugins.forEach(function (p) {
			var c = el('input', { type: 'checkbox', checked: p.over, value: p.map });
			vinkjes.appendChild(el('label', { class: 'sfpb-vink' }, [c, p.naam]));
		});
		var sneller = vouw('lean', 'Boekformulier sneller', status(o.lean_aan ? true : null, o.lean_aan ? 'Aan' : 'Uit'), [
			el('p', { text: 'Bij een boeking slaat de site de plugins over die het boeken niet nodig heeft. Vink aan wat overgeslagen mag worden.' }),
			schakel(o.lean_aan, 'Sla de aangevinkte plugins over bij een boeking', function (nu) { lean.aan = nu; }),
			vinkjes,
			o.lean_fout ? el('div', { class: 'sfpb-let' }, [el('span', { text: o.lean_fout })]) : null,
			el('p', { class: 'sfpb-hulp', text: 'Test na een wijziging één boeking van begin tot eind.' }),
			el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () {
					var over = Array.prototype.filter.call(vinkjes.querySelectorAll('input'), function (c) { return c.checked; }).map(function (c) { return c.value; });
					bewaarInstellingen(this, 'oh-lean', { ajax_lean_enabled: lean.aan, ajax_lean_skip: over });
				} }),
				flitsPlek('oh-lean')
			])
		]);

		// Beelden om te delen.
		var d = o.deelbeeld;
		var kan = d && d.gd && d.freetype && d.jpeg && d.kleurrollen && d.werkmap;
		var beelden = d ? vouw('beelden', 'Beelden om te delen', status(kan ? true : false, kan ? 'Werkt' : 'Werkt niet'), [
			el('p', { text: kan ? 'De site maakt zelf een beeld van de blokken Inzicht en Samenvatting.' : 'De site kan nu geen beelden maken; de blokken tonen dezelfde kaart als tekst.' }),
			d.laatste_fout ? el('p', { class: 'sfpb-hulp', text: 'Laatste melding: ' + d.laatste_fout }) : null
		]) : null;

		// Koppeling met Google.
		var st = S.reviews.stand;
		var sleutel = tekstInvoer('', S.reviews.opties.sleutel ? 'Laat leeg om de huidige sleutel te houden' : 'Plak de sleutel', 'password');
		sleutel.setAttribute('autocomplete', 'off');
		var plek = tekstInvoer(S.reviews.opties.place_id, 'Begint met ChIJ');
		var google = vouw('google', 'Koppeling met Google voor reviews', status(st.verbonden ? true : (st.ingesteld ? null : false), st.verbonden ? 'Verbonden' : (st.ingesteld ? 'Ingesteld' : 'Niet ingesteld')), [
			el('p', { text: 'Eenmalig in te stellen. De sleutel wordt hier nooit getoond.' }),
			veld('Sleutel van Google', sleutel, 'De API-sleutel van Google Places.', 'sfpb-oh-sleutel'),
			veld('Code van het bedrijf bij Google', plek, 'De Place ID van het bedrijfsprofiel.', 'sfpb-oh-plek'),
			el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () { doe(this, 'oh-google', api('/reviews', 'POST', { api_key: sleutel.value, place_id: plek.value })); } }),
				flitsPlek('oh-google')
			])
		]);

		// Kennisbanken voor [sfp_publicaties] (sinds 3.22.0).
		var pub = o.publicaties || { sites: [], stand: null };
		var pubVeld = el('textarea', { value: (pub.sites || []).join('\n'), rows: '5' });
		var pubStand = pub.stand && pub.stand.per_site ? Object.keys(pub.stand.per_site).map(function (h) { return h + ': ' + pub.stand.per_site[h]; }).join(' · ') : '';
		var publicaties = vouw('publicaties', 'Kennisbanken voor [sfp_publicaties]', status(pub.stand ? true : null, pub.stand ? pub.stand.totaal + ' artikelen' : 'Nog niet geteld'), [
			el('p', { text: 'Welke sites meetellen in het aantal artikelen. Eén adres per regel. Leeg: de vijf Nederlandse sites. De site telt één keer per dag, niet bij het tonen van een pagina.' }),
			veld('Sites', pubVeld, pubStand ? 'Laatste telling: ' + pubStand : 'Nog niet geteld.', 'sfpb-oh-publicaties'),
			el('div', { class: 'sfpb-rij' }, [
				el('button', { class: 'sfpb-knop sfpb-hoofd', type: 'button', text: 'Opslaan', klik: function () { bewaarInstellingen(this, 'oh-publicaties', { publicaties_sites: pubVeld.value }); } }),
				flitsPlek('oh-publicaties')
			])
		]);

		// Zelftest: pakket, koppelingen en logboek (sinds 3.19.0 hier, niet bij Onderdelen).
		var zelftest = (S.zelftest && (S.zelftest.aan || (S.zelftest.tests || []).length)) ? zelftestOnderhoud() : null;

		// Snippetbeheer via REST (sinds 3.19.0 hier, niet bij Onderdelen).
		var snip = S.onderdelen.filter(function (x) { return x.id === 'snippets'; })[0];
		var snippets = snip ? vouw('snippets', snip.naam, status(snip.aan ? true : null, snip.aan ? 'Aan' : 'Uit'), [
			el('p', { text: snip.uitleg }),
			el('div', { class: 'sfpb-rij' }, [
				schakel(snip.aan, snip.aan ? 'Aan' : 'Uit', function (nu, knop) { bewaarInstellingen(knop, 'oh-snippets', { onderdelen: { snippets: nu } }); }),
				flitsPlek('oh-snippets')
			])
		]) : null;

		return el('section', { class: 'sfpb-scherm' }, [
			kop('Onderhoud', 'Voor onderhoud aan de site. Om de site te beheren hoef je hier niets te doen.'),
			el('div', null, [versie, resten, sneller, beelden, google, publicaties, zelftest, snippets])
		]);
	}

	/* =====================================================================
	 * 4. Start
	 * =================================================================== */

	function teken() {
		var scherm;
		if (ui.scherm === 'paginas') scherm = schermPaginas();
		else if (ui.scherm === 'teksten') scherm = schermTeksten();
		else if (ui.scherm === 'functies' && S.functiebeheer) scherm = schermFuncties();
		else if (ui.scherm === 'onderhoud') scherm = schermOnderhoud();
		else if (ui.scherm === 'cursusdata') scherm = schermCursusdata();
		else if (ui.scherm === 'onderdelen') {
			var details = { knop: detailKnop, artikel: detailArtikel, reviews: detailReviews, tooltips: detailTooltips, whatsapp: detailWhatsapp, footer: detailFooter, zelftest: detailZelftest, tools: detailTools, kleurrollen: detailKleurrollen, banner: detailBanner, uspstrook: detailUspstrook, merkwaarden: detailMerkwaarden, netwerk: detailNetwerk, logostrook: detailLogostrook, contact: detailContact, formulierregel: detailFormulierregel, bedrijf: detailBedrijf, calculator: detailCalculator, prijzen: detailPrijzen };
			scherm = Object.prototype.hasOwnProperty.call(details, ui.detail) ? details[ui.detail]() : schermOnderdelen();
		} else scherm = schermOverzicht();

		if (ui.detail !== 'footer') ui.footer = null;
		if (ui.detail !== 'banner') ui.banner = null;
		if (ui.detail !== 'uspstrook') ui.uspstrook = null;
		if (ui.detail !== 'netwerk') ui.netwerk = null;
		if (ui.detail !== 'logostrook') ui.logostrook = null;
		if (ui.detail !== 'merkwaarden') { ui.mwTaal = ''; ui.mwUitslag = null; }

		var y = window.pageYOffset;
		wortel.innerHTML = '';
		wortel.appendChild(kopbalk());
		wortel.appendChild(el('main', { class: 'sfpb-main' }, [scherm]));
		window.scrollTo(0, y);
	}

	window.addEventListener('popstate', function () { leesHash(); ui.lade = 0; teken(); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && ui.lade) { ui.lade = 0; teken(); } });

	leesHash();
	teken();
})();
