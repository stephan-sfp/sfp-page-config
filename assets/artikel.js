/* SFP Page Config: artikelopmaak. Panelen, link kopiëren, warming-up, inhoudsopgave en hoofdstukbalk. Zonder dit script blijft het artikel volledig leesbaar. */
(function () {
    'use strict';
    var doc = document, root = doc.documentElement;
    function alle(sel, ctx) { return [].slice.call((ctx || doc).querySelectorAll(sel)); }
    function el(id) { return id ? doc.getElementById(id) : null; }
    var offset = -1;
    var rustig = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* Actierij (3.55.0, besluit Stephan 13-11-2026): alleen iconen zolang de labels niet op één regel passen. */
    var rijen = alle('.sfp-art-acties');
    /* Kopkaart (3.55.2, besluit Stephan 13-11-2026): leestijd en Gefactcheckt staan achter de datums zolang alles op één
       regel past; anders gaan ze samen naar een eigen regel. Het aantal regels blijft gelijk, dus er verspringt niets. */
    var metas = alle('.sfp-art-kop__meta');
    function meetRijen() {
        rijen.forEach(function (rij) {
            rij.classList.remove('sfp-art-acties--iconen');
            if (rij.clientWidth && rij.scrollWidth > rij.clientWidth + 1) { rij.classList.add('sfp-art-acties--iconen'); }
        });
        metas.forEach(function (meta) {
            meta.classList.remove('sfp-art-kop__meta--breek');
            var delen = Array.prototype.filter.call(meta.children, function (k) { return k.offsetParent !== null && !k.classList.contains('sfp-art-kop__breek'); });
            /* Alleen afbreken als de eerste nieuwe regel met de leestijd of Gefactcheckt begint: dan blijft het aantal regels gelijk. */
            var eerste = delen.filter(function (k) { return k.offsetTop > delen[0].offsetTop + 2; })[0];
            if (eerste && /sfp-art-kop__(leestijd|check)/.test(eerste.className + ' ' + (eerste.firstElementChild ? eerste.firstElementChild.className : ''))) { meta.classList.add('sfp-art-kop__meta--breek'); }
        });
    }
    if (rijen.length || metas.length) {
        meetRijen();
        if (window.ResizeObserver) {
            var breedtes = [];
            var waarnemer = new ResizeObserver(function () {
                var anders = false;
                rijen.concat(metas).forEach(function (rij, i) {
                    var b = rij.parentNode ? rij.parentNode.clientWidth : 0;
                    if (b !== breedtes[i]) { breedtes[i] = b; anders = true; }
                });
                if (anders) { meetRijen(); }
            });
            rijen.concat(metas).forEach(function (rij) { if (rij.parentNode) { waarnemer.observe(rij.parentNode); } });
        } else {
            window.addEventListener('resize', meetRijen);
        }
        if (doc.fonts && doc.fonts.ready) { doc.fonts.ready.then(meetRijen); }
    }

    /* Hoogte van een vaste header (en de beheerbalk), zodat ankers, panelen en de rechterkolom eronder uitkomen. */
    function meetOffset() {
        var hoogte = 0;
        alle('#wpadminbar,#ast-fixed-header,.ast-sticky-active,.main-header-bar-wrap.ast-sticky-active,.site-header').forEach(function (h) {
            var stijl = getComputedStyle(h);
            if (stijl.position !== 'fixed' && stijl.position !== 'sticky') { return; }
            if (stijl.display === 'none' || stijl.visibility === 'hidden') { return; }
            var r = h.getBoundingClientRect();
            if (r.height > 0 && r.top <= 1 && r.bottom > hoogte && r.bottom < window.innerHeight / 2) { hoogte = r.bottom; }
        });
        hoogte = Math.round(hoogte);
        if (hoogte !== offset) {
            offset = hoogte;
            root.style.setProperty('--sfp-art-kop-offset', hoogte + 'px');
        }
    }

    /* Een geopend paneel helemaal in beeld: de pagina schuift net genoeg op, en nooit verder dan tot de rij met de knop bovenaan staat. */
    function inBeeld(knop, paneel) {
        meetOffset();
        var onder = window.innerHeight;
        var teveel = paneel.getBoundingClientRect().bottom + 12 - onder;
        /* De hoofdstukbalk telt mee als hij in beeld staat, of door het schuiven in beeld komt. */
        var vast = el('sfp-art-balk');
        if (vast && window.matchMedia && window.matchMedia('(max-width: 1024px)').matches) {
            var kaart = doc.querySelector('.sfp-art-kop');
            if (!vast.hidden || (kaart && kaart.getBoundingClientRect().bottom - Math.max(teveel, 0) < offset)) {
                teveel += vast.hidden ? 52 : vast.getBoundingClientRect().height;
            }
        }
        if (teveel <= 0) { return; }
        var rij = (knop.closest && knop.closest('.sfp-art-acties')) || knop;
        var ruimte = rij.getBoundingClientRect().top - offset - 8;
        var stap = Math.min(teveel, ruimte);
        if (stap < 1) { return; }
        if (rustig) { window.scrollBy(0, stap); } else { window.scrollBy({ top: stap, behavior: 'smooth' }); }
    }

    /* Panelen: een knop met data-sfp-paneel opent het paneel uit aria-controls; binnen een groep is er één tegelijk open. */
    var knoppen = alle('[data-sfp-paneel]');
    function zet(knop, open) {
        var paneel = el(knop.getAttribute('aria-controls'));
        if (!paneel) { return; }
        paneel.hidden = !open;
        knop.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    knoppen.forEach(function (knop) {
        knop.addEventListener('click', function () {
            var open = knop.getAttribute('aria-expanded') !== 'true';
            var groep = knop.getAttribute('data-sfp-groep');
            if (groep) {
                knoppen.forEach(function (ander) {
                    if (ander !== knop && ander.getAttribute('data-sfp-groep') === groep) { zet(ander, false); }
                });
            }
            zet(knop, open);
            /* De rechterkolom loopt mee en schuift zelf; daar hoeft de pagina niet op te schuiven. */
            var paneel = open && !(knop.closest && knop.closest('.sfp-artikel__zij')) ? el(knop.getAttribute('aria-controls')) : null;
            if (paneel) { inBeeld(knop, paneel); }
        });
    });

    /* Deelvenster (3.90.0): de gekozen achtergrond bepaalt voorvertoning, delen en downloaden; alle drie hetzelfde bestand. */
    alle('[data-sfp-deelbeeld]').forEach(function (blok) {
        var beeld = blok.querySelector('img');
        var link = blok.querySelector('[data-sfp-deelbeeld-download]');
        var deel = blok.querySelector('[data-sfp-deelbeeld-deel]');
        var melding = blok.querySelector('[role="status"]');
        var keuzes = alle('input[type="radio"]', blok);
        var bestand = null;
        var teller = 0;
        if (!beeld || !link) { return; }
        /* Delen van het bestand alleen tonen als dit apparaat het kan; anders blijft downloaden over. */
        function klaarzetten() {
            var mijn = ++teller;
            var naam = link.getAttribute('download') || 'afbeelding.jpg';
            bestand = null;
            if (!deel) { return; }
            deel.hidden = true;
            if (!navigator.share || !navigator.canShare || !window.fetch || !window.File) { return; }
            window.fetch(link.href).then(function (antwoord) {
                if (!antwoord.ok) { throw new Error('geen beeld'); }
                return antwoord.blob();
            }).then(function (blob) {
                if (mijn !== teller) { return; }
                var f = new window.File([blob], naam, { type: 'image/jpeg' });
                if (navigator.canShare({ files: [f] })) { bestand = f; deel.hidden = false; }
            }).catch(function () {});
        }
        function kies(keuze) {
            /* Een script dat lui laadt, zet anders later zijn eigen adres terug. */
            if (beeld.hasAttribute('data-lazy-src')) { beeld.setAttribute('data-lazy-src', keuze.value); }
            if (beeld.hasAttribute('data-src')) { beeld.setAttribute('data-src', keuze.value); }
            beeld.src = keuze.value;
            beeld.alt = keuze.getAttribute('data-alt') || '';
            link.href = keuze.value;
            link.setAttribute('download', keuze.getAttribute('data-bestand') || '');
            if (melding) { melding.textContent = ''; }
        }
        keuzes.forEach(function (keuze) {
            keuze.addEventListener('change', function () {
                if (keuze.checked) { kies(keuze); klaarzetten(); }
            });
            /* Na terug in de browser kan de keuze afwijken van het beeld. */
            if (keuze.checked && link.getAttribute('href') !== keuze.value) { kies(keuze); }
        });
        if (deel) {
            deel.addEventListener('click', function () {
                var f = bestand;
                if (!f) { return; }
                navigator.share({ files: [f] }).catch(function (fout) {
                    if (fout && fout.name !== 'AbortError' && bestand === f && melding) { melding.textContent = blok.getAttribute('data-terugval') || ''; }
                });
            });
        }
        /* Het bestand pas ophalen als het venster voor het eerst opengaat. */
        var paneel = blok.closest ? blok.closest('.sfp-samenvatting__paneel') : null;
        var gedaan = false;
        knoppen.forEach(function (knop) {
            if (paneel && knop.getAttribute('aria-controls') === paneel.id) {
                knop.addEventListener('click', function () {
                    if (!gedaan) { gedaan = true; klaarzetten(); }
                });
            }
        });
    });

    /* Tekstgrootte (3.29.0): Normaal, Groter of Grootst op de leeskolom; de keuze blijft in deze browser. */
    alle('.sfp-art-tekst').forEach(function (groep) {
        var knoppenTekst = alle('button[data-sfp-tekstgrootte]', groep);
        var huidige = '';
        try { huidige = localStorage.getItem('sfp_tekstgrootte') || ''; } catch (e) {}
        if (huidige !== 'groter' && huidige !== 'grootst') { huidige = ''; }
        function toon(waarde) {
            doc.documentElement.classList.remove('sfp-tekst--groter', 'sfp-tekst--grootst');
            if (waarde) { doc.documentElement.classList.add('sfp-tekst--' + waarde); }
            knoppenTekst.forEach(function (k) { k.setAttribute('aria-pressed', k.getAttribute('data-sfp-tekstgrootte') === waarde ? 'true' : 'false'); });
        }
        toon(huidige);
        knoppenTekst.forEach(function (k) {
            k.addEventListener('click', function () {
                var waarde = k.getAttribute('data-sfp-tekstgrootte') || '';
                toon(waarde);
                try { if (waarde) { localStorage.setItem('sfp_tekstgrootte', waarde); } else { localStorage.removeItem('sfp_tekstgrootte'); } } catch (e) {}
            });
        });
    });

    /* Link kopiëren. */
    alle('[data-sfp-kopieer]').forEach(function (knop) {
        var label = knop.querySelector('span');
        var tekst = label ? label.textContent : '';
        knop.addEventListener('click', function () {
            var url = knop.getAttribute('data-sfp-kopieer');
            function klaar() {
                if (!label) { return; }
                label.textContent = knop.getAttribute('data-sfp-klaar') || tekst;
                setTimeout(function () { label.textContent = tekst; }, 2000);
            }
            function oud() {
                var veld = doc.createElement('textarea');
                veld.value = url;
                veld.setAttribute('readonly', '');
                veld.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
                doc.body.appendChild(veld);
                veld.select();
                try { if (doc.execCommand('copy')) { klaar(); } } catch (e) {}
                doc.body.removeChild(veld);
                knop.focus();
            }
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(klaar, oud);
            } else {
                oud();
            }
        });
    });

    /* Warming-up: een klik op een antwoord gaat door naar de volgende vraag; na de laatste vraag volgt de uitslag. */
    alle('.sfp-art-warm').forEach(function (warm) {
        var vragen = alle('.sfp-art-warm__vraag', warm);
        var uitslag = warm.querySelector('.sfp-art-warm__uitslag');
        var keuzes = uitslag ? alle('.sfp-art-warm__keuze i', uitslag) : [];
        var start = warm.querySelector('.sfp-art-warm__volgende');
        var kop = warm.querySelector('.sfp-art-warm__kop');
        var stippen = alle('.sfp-art-warm__stip i', warm);
        var nr = warm.querySelector('.sfp-art-warm__nr');
        var paneel = warm.closest('.sfp-art-paneel');
        var actie = null;
        knoppen.forEach(function (knop) {
            if (paneel && knop.getAttribute('aria-controls') === paneel.id) { actie = knop; }
        });
        var nu = 0, bezig = false;
        if (!vragen.length || !uitslag) { return; }
        function verder() {
            bezig = false;
            vragen[nu].hidden = true;
            nu++;
            var doel;
            if (nu < vragen.length) {
                vragen[nu].hidden = false;
                if (stippen[nu]) { stippen[nu].classList.add('aan'); }
                if (nr) { nr.textContent = String(nu + 1); }
                doel = vragen[nu].querySelector('button');
            } else {
                if (kop) { kop.hidden = true; }
                uitslag.hidden = false;
                doel = uitslag.querySelector('[tabindex]');
            }
            if (doel) { doel.focus({ preventScroll: true }); }
            if (actie && paneel) { inBeeld(actie, paneel); }
        }
        vragen.forEach(function (vraag, i) {
            var opties = alle('.sfp-art-warm__opties button', vraag);
            opties.forEach(function (optie) {
                optie.addEventListener('click', function () {
                    if (bezig || i !== nu) { return; }
                    bezig = true;
                    opties.forEach(function (o) { o.setAttribute('aria-pressed', 'false'); });
                    optie.setAttribute('aria-pressed', 'true');
                    if (keuzes[i]) { keuzes[i].textContent = optie.textContent; }
                    /* Kort laten zien wat er gekozen is, dan door. */
                    setTimeout(verder, rustig ? 0 : 220);
                });
            });
        });
        if (start) {
            start.addEventListener('click', function () {
                if (actie) { zet(actie, false); }
                var begin = el(warm.getAttribute('data-sfp-begin'));
                if (begin) { begin.scrollIntoView(); }
            });
        }
    });

    /* Thermometer (pijler): per stelling Klopt 2, Soms 1, Klopt niet 0. Na de laatste stelling de stand: onder een derde laag, onder twee derde gemiddeld, anders hoog. Niets wordt bewaard. */
    alle('.sfp-art-thermo').forEach(function (thermo) {
        var stellingen = alle('.sfp-art-thermo__stelling', thermo);
        var uitslag = thermo.querySelector('.sfp-art-thermo__uitslag');
        var kop = thermo.querySelector('.sfp-art-thermo__kop');
        var stippen = alle('.sfp-art-warm__stip i', thermo);
        var nr = thermo.querySelector('.sfp-art-thermo__nr');
        var meter = thermo.querySelector('.sfp-art-thermo__dek');
        var wijzer = thermo.querySelector('.sfp-art-thermo__bol');
        var banden = alle('.sfp-art-thermo__band', thermo);
        var opnieuw = thermo.querySelector('.sfp-art-thermo__opnieuw');
        var paneel = thermo.closest('.sfp-art-paneel');
        var actie = null;
        knoppen.forEach(function (knop) {
            if (paneel && knop.getAttribute('aria-controls') === paneel.id) { actie = knop; }
        });
        var nu = 0, punten = 0, bezig = false;
        if (!stellingen.length || !uitslag) { return; }
        function toonStand() {
            var deel = punten / (stellingen.length * 2);
            var band = deel < 1 / 3 ? 'laag' : (deel < 2 / 3 ? 'midden' : 'hoog');
            var stand = Math.max(3, Math.min(97, Math.round(deel * 100)));
            if (meter) { meter.style.width = (100 - stand) + '%'; }
            if (wijzer) { wijzer.style.left = stand + '%'; }
            uitslag.setAttribute('data-band', band);
            banden.forEach(function (b) { b.hidden = b.getAttribute('data-band') !== band; });
        }
        function verder() {
            bezig = false;
            stellingen[nu].hidden = true;
            nu++;
            var doel;
            if (nu < stellingen.length) {
                stellingen[nu].hidden = false;
                if (stippen[nu]) { stippen[nu].classList.add('aan'); }
                if (nr) { nr.textContent = String(nu + 1); }
                doel = stellingen[nu].querySelector('button');
            } else {
                if (kop) { kop.hidden = true; }
                uitslag.hidden = false;
                /* Eerst tonen, dan de stand zetten: zo schuift de wijzer zichtbaar naar zijn plek. */
                window.requestAnimationFrame(function () { window.requestAnimationFrame(toonStand); });
                doel = uitslag.querySelector('[tabindex]');
            }
            if (doel) { doel.focus({ preventScroll: true }); }
            if (actie && paneel) { inBeeld(actie, paneel); }
        }
        stellingen.forEach(function (stelling, i) {
            var opties = alle('button', stelling);
            opties.forEach(function (optie) {
                optie.addEventListener('click', function () {
                    if (bezig || i !== nu) { return; }
                    bezig = true;
                    opties.forEach(function (o) { o.setAttribute('aria-pressed', 'false'); });
                    optie.setAttribute('aria-pressed', 'true');
                    punten += parseInt(optie.getAttribute('data-punt'), 10) || 0;
                    setTimeout(verder, rustig ? 0 : 220);
                });
            });
        });
        alle('.sfp-art-thermo__band a', thermo).forEach(function (link) {
            link.addEventListener('click', function () { if (actie) { zet(actie, false); } });
        });
        if (opnieuw) {
            opnieuw.addEventListener('click', function () {
                nu = 0; punten = 0; bezig = false;
                stellingen.forEach(function (s, i) {
                    s.hidden = i !== 0;
                    alle('button', s).forEach(function (o) { o.setAttribute('aria-pressed', 'false'); });
                });
                stippen.forEach(function (st, i) { st.classList.toggle('aan', i === 0); });
                if (nr) { nr.textContent = '1'; }
                if (kop) { kop.hidden = false; }
                if (meter) { meter.style.width = '100%'; }
                if (wijzer) { wijzer.style.left = '0'; }
                uitslag.hidden = true;
                var eerste = stellingen[0].querySelector('button');
                if (eerste) { eerste.focus({ preventScroll: true }); }
            });
        }
    });

    /* Check your understanding (begrip): één vraag tegelijk. Na een antwoord het juiste antwoord en de uitleg, dan de knop naar de volgende vraag. Niets wordt bewaard. Zonder script staan alle vragen onder elkaar. */
    alle('.sfp-check').forEach(function (kaart) {
        var vragen = alle('.sfp-check__vraag', kaart);
        var teller = null;
        if (vragen.length > 1) {
            kaart.classList.add('is-stap');
            var kop = kaart.querySelector('.sfp-check__kop');
            teller = doc.createElement('span');
            teller.className = 'sfp-check__teller';
            if (kop) { kop.appendChild(teller); }
            vragen.forEach(function (v, i) { v.hidden = i !== 0; });
        }
        function zetTeller(i) {
            if (teller) { teller.textContent = (kaart.getAttribute('data-teller') || '%1$s / %2$d').replace('%1$s', String(i + 1)).replace('%2$d', String(vragen.length)); }
        }
        zetTeller(0);
        vragen.forEach(function (vraag, i) {
            var opties = alle('.sfp-check__opties button', vraag);
            var uitslag = vraag.querySelector('.sfp-check__uitslag');
            opties.forEach(function (optie) {
                optie.addEventListener('click', function () {
                    if (vraag.hasAttribute('data-uitkomst')) { return; }
                    var goed = optie.hasAttribute('data-juist');
                    optie.setAttribute('aria-pressed', 'true');
                    vraag.setAttribute('data-uitkomst', goed ? 'goed' : 'fout');
                    opties.forEach(function (o) { o.disabled = true; });
                    if (uitslag) {
                        uitslag.querySelector(goed ? '.sfp-check__goed' : '.sfp-check__fout').hidden = false;
                        uitslag.hidden = false;
                    }
                    if (teller && i < vragen.length - 1) {
                        var knop = doc.createElement('button');
                        knop.type = 'button';
                        knop.className = 'sfp-check__volgende';
                        knop.textContent = (kaart.getAttribute('data-volgende') || '') + ' →';
                        knop.addEventListener('click', function () {
                            vraag.hidden = true;
                            vragen[i + 1].hidden = false;
                            zetTeller(i + 1);
                            var eerste = vragen[i + 1].querySelector('button');
                            if (eerste) { eerste.focus({ preventScroll: true }); }
                        });
                        vraag.appendChild(knop);
                    }
                });
            });
        });
    });

    /* Inhoudsopgave en hoofdstukbalk. */
    var artikel = doc.querySelector('.sfp-artikel');
    if (!artikel) { return; }
    var balk = el('sfp-art-balk');
    var naSprong = function () {};

    /* Links naar een anker in het artikel (inhoudsopgave, hoofdstukbalk, warming-up, affiliatemelding): zelf springen, zodat het doel altijd onder een vaste header uitkomt. De afstand regelt scroll-margin-top in de CSS. */
    doc.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
        var a = e.target.closest ? e.target.closest('a[href^="#"]') : null;
        if (!a || !(artikel.contains(a) || (balk && balk.contains(a)))) { return; }
        /* Terug naar boven. Hier afgehandeld en niet op de link zelf: het thema hangt een eigen klik aan ankerlinks en zet anders het anker in het adres. */
        if (a.hasAttribute('data-sfp-top')) {
            e.preventDefault();
            e.stopPropagation();
            naSprong();
            window.scrollTo(0, 0);
            if (window.history && history.replaceState) { history.replaceState(null, '', location.pathname + location.search); }
            naSprong();
            return;
        }
        var id = a.getAttribute('href').slice(1);
        var doel = null;
        try { doel = el(decodeURIComponent(id)); } catch (fout) { doel = el(id); }
        if (!doel || !artikel.contains(doel)) { return; }
        e.preventDefault();
        e.stopPropagation();
        if (doel.tagName === 'DETAILS') { doel.open = true; }
        naSprong();
        doel.scrollIntoView();
        if (window.history && history.replaceState) { history.replaceState(null, '', '#' + id); }
        naSprong();
    }, true);
    /* Hoofdstukken: alleen de links op het eerste niveau; de H3-links eronder volgen apart. */
    var toc = alle('.sfp-art-toc > ol > li > a');
    var bron = balk ? alle('.sfp-art-balk__lijst > li:not(.sfp-art-balk__top) > a, .sfp-art-balk__lijst > li > .sfp-art-balk__hfd > a', balk) : toc;
    var koppen = [];
    bron.forEach(function (a) {
        var kop = el(decodeURIComponent((a.getAttribute('href') || '').slice(1)));
        if (kop) { koppen.push(kop); }
    });
    if (koppen.length < 2) { return; }

    var lijst = balk ? el('sfp-art-balk-lijst') : null;
    var lijstLinks = bron;
    if (!balk) { lijstLinks = []; }
    /* Onderdelen (H3) per hoofdstuk: [hoofdstuknummer, kop, links in inhoudsopgave en balk]. */
    var onder = [];
    function leesOnder(lijstjes) {
        lijstjes.forEach(function (ol) {
            var hfdLink = ol.parentNode.querySelector('a');
            var nr = koppen.indexOf(hfdLink ? el(decodeURIComponent((hfdLink.getAttribute('href') || '').slice(1))) : null);
            alle('a', ol).forEach(function (a) {
                var kop = el(decodeURIComponent((a.getAttribute('href') || '').slice(1)));
                if (!kop || nr < 0) { return; }
                var gevonden = null;
                onder.forEach(function (o) { if (o.kop === kop) { gevonden = o; } });
                if (gevonden) { gevonden.links.push(a); } else { onder.push({ nr: nr, kop: kop, links: [a] }); }
            });
        });
    }
    leesOnder(alle('.sfp-art-toc__sub'));
    alle('.sfp-art-toc').forEach(function (nav) { if (nav.querySelector('.sfp-art-toc__sub')) { nav.classList.add('sfp-art-toc--klap'); } });
    if (balk) { leesOnder(alle('.sfp-art-balk__sub', balk)); }
    var onderActief = null;
    var titelKnop = balk ? balk.querySelector('.sfp-art-balk__titel') : null;
    var titel = titelKnop ? titelKnop.querySelector('span') : null;
    var kopkaart = artikel.querySelector('.sfp-art-kop') || artikel.querySelector('.sfp-art-titel');
    var tekst = artikel.querySelector('.sfp-art-inhoud') || artikel;
    var rustTitel = balk ? (balk.getAttribute('aria-label') || '') : '';
    var actief = -2, zichtbaar = null, wacht = false;

    function markeer(links, i) {
        links.forEach(function (a, n) {
            var aan = n === i;
            a.classList.toggle('sfp-actief', aan);
            if (aan) { a.setAttribute('aria-current', 'true'); } else { a.removeAttribute('aria-current'); }
        });
    }

    function sluitLijst(focus) {
        if (!lijst || lijst.hidden) { return; }
        lijst.hidden = true;
        titelKnop.setAttribute('aria-expanded', 'false');
        if (focus) { titelKnop.focus(); }
    }

    function bij() {
        wacht = false;
        meetOffset();
        var grens = offset + 120, i = -1;
        for (var n = 0; n < koppen.length; n++) {
            if (koppen[n].getBoundingClientRect().top <= grens) { i = n; } else { break; }
        }
        if (i !== actief) {
            actief = i;
            markeer(toc, i < 0 ? 0 : i);
            /* Onderdelen (H3) alleen onder het hoofdstuk waar de lezer is (3.63.0). */
            toc.forEach(function (a, n) { a.parentNode.classList.toggle('sfp-open', n === (i < 0 ? 0 : i)); });
            markeer(lijstLinks, i);
            if (titel) { titel.textContent = i < 0 ? rustTitel : koppen[i].textContent; }
        }
        var o = null;
        onder.forEach(function (x) { if (x.nr === i && x.kop.getBoundingClientRect().top <= grens) { o = x; } });
        if (o !== onderActief) {
            onderActief = o;
            onder.forEach(function (x) {
                x.links.forEach(function (a) {
                    a.classList.toggle('sfp-actief', x === o);
                    if (x === o) { a.setAttribute('aria-current', 'true'); } else { a.removeAttribute('aria-current'); }
                });
            });
        }
        if (balk) {
            /* Zichtbaar zolang de lezer in de tekst is: voorbij de kopkaart, en tot het einde van de tekst in beeld komt. Affiliate-uitleg, vervolgblok, auteurskaart en alles eronder blijven vrij. */
            var toon = kopkaart.getBoundingClientRect().bottom < offset && tekst.getBoundingClientRect().bottom > window.innerHeight;
            if (toon !== zichtbaar) {
                zichtbaar = toon;
                if (!toon) { sluitLijst(false); }
                balk.hidden = !toon;
                doc.body.classList.toggle('sfp-art-balk-aan', toon);
            }
        }
    }
    function plan() {
        if (!wacht) { wacht = true; window.requestAnimationFrame(bij); }
    }

    naSprong = function () { sluitLijst(false); plan(); };

    if (balk) {
        titelKnop.addEventListener('click', function () {
            var open = lijst.hidden;
            lijst.hidden = !open;
            titelKnop.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                var nu = lijst.querySelector('.sfp-actief');
                if (nu && nu.scrollIntoView) { nu.scrollIntoView({ block: 'nearest' }); }
            }
        });
        /* Een hoofdstuk met onderdelen: de knop klapt de H3-links open en dicht; ze starten dicht. */
        alle('.sfp-art-balk__klap', balk).forEach(function (knop) {
            knop.addEventListener('click', function () {
                var sub = el(knop.getAttribute('aria-controls'));
                if (!sub) { return; }
                var open = sub.hidden;
                sub.hidden = !open;
                knop.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });
        doc.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !lijst.hidden) { sluitLijst(true); }
        });
        doc.addEventListener('click', function (e) {
            if (!lijst.hidden && !balk.contains(e.target)) { sluitLijst(false); }
        });
    }

    window.addEventListener('scroll', plan, { passive: true });
    window.addEventListener('resize', plan);
    window.addEventListener('load', function () {
        bij();
        /* Een directe link naar een hoofdstuk: opnieuw uitlijnen nu de hoogte van de header bekend is. */
        var doel = location.hash.length > 1 ? el(decodeURIComponent(location.hash.slice(1))) : null;
        if (doel && artikel.contains(doel) && offset > 0) { doel.scrollIntoView(); }
    });
    bij();
})();

/* Pijler: de kaart In this guide. Op een telefoon ingeklapt met Toon; vanaf vijf artikelen een slider die per vier schuift, met pijlen en de pagina in de kop. */
(function () {
    'use strict';
    var kaarten = [].slice.call(document.querySelectorAll('[data-sfp-gids]'));
    kaarten.forEach(function (kaart) {
        var knop = kaart.querySelector('.sfp-gids__knop');
        if (knop) {
            knop.addEventListener('click', function () {
                var open = !kaart.classList.contains('is-open');
                kaart.classList.toggle('is-open', open);
                knop.setAttribute('aria-expanded', open ? 'true' : 'false');
                var label = knop.querySelector('span');
                if (label) { label.textContent = open ? knop.getAttribute('data-sfp-verberg') : knop.getAttribute('data-sfp-toon'); }
                kaart.dispatchEvent(new CustomEvent('sfp-gids-open'));
            });
        }
        var strook = kaart.querySelector('.sfp-gids__lijst--slider');
        if (!strook) { return; }
        var paginas = [].slice.call(strook.querySelectorAll('.sfp-gids__pagina'));
        var vorige = kaart.querySelector('.sfp-gids__vorige');
        var volgende = kaart.querySelector('.sfp-gids__volgende');
        var teller = kaart.querySelector('.sfp-gids__teller');
        var huidig = 0;
        function stand() {
            if (!strook.clientWidth) { return; }
            var links = strook.scrollLeft, beste = 0, afstand = Infinity;
            paginas.forEach(function (p, i) {
                var d = Math.abs(p.offsetLeft - strook.offsetLeft - links);
                if (d < afstand) { afstand = d; beste = i; }
            });
            if (strook.scrollLeft + strook.clientWidth >= strook.scrollWidth - 2) { beste = paginas.length - 1; }
            huidig = beste;
            if (vorige) { vorige.disabled = huidig === 0; }
            if (volgende) { volgende.disabled = huidig >= paginas.length - 1; }
            if (teller) { teller.textContent = (huidig + 1) + ' / ' + paginas.length; }
        }
        function naar(i) {
            var p = paginas[Math.max(0, Math.min(paginas.length - 1, i))];
            if (!p) { return; }
            strook.scrollTo({ left: p.offsetLeft - strook.offsetLeft, behavior: 'smooth' });
        }
        if (vorige) { vorige.addEventListener('click', function () { naar(huidig - 1); }); }
        if (volgende) { volgende.addEventListener('click', function () { naar(huidig + 1); }); }
        var wacht;
        strook.addEventListener('scroll', function () { clearTimeout(wacht); wacht = setTimeout(stand, 60); }, { passive: true });
        window.addEventListener('resize', stand);
        kaart.addEventListener('sfp-gids-open', stand);
        stand();
    });
})();
