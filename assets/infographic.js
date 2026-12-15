/**
 * SFP Page Config - Infographics (3.89.0)
 *
 * De bediening van de zelfstandige infographicpagina (delen en kopiëren,
 * vergroten, tekstversie, pdf-keuze) en van het blok Infographic in een
 * artikel (het venster boven het artikel).
 *
 * Aanvullend: zonder dit script blijven de links, de tekst en de bestanden
 * bereikbaar. De kaart in een artikel gaat dan naar de zelfstandige pagina,
 * het beeld opent als bestand, en het deelblok staat onder de pagina. De
 * klasse sfp-ig-js op <html> zegt de opmaak dat het script draait.
 */
(function () {
    'use strict';

    var doc = document;
    var root = doc.documentElement;
    var kop = -1;

    function alle(selector, binnen) {
        return Array.prototype.slice.call((binnen || doc).querySelectorAll(selector));
    }

    function minderBeweging() {
        return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    }

    /* Hoogte van een vaste header (en de beheerbalk), zodat de introductie en de ankers eronder uitkomen. */
    function meetKop() {
        var hoogte = 0;
        alle('#wpadminbar,#ast-fixed-header,.ast-sticky-active,.main-header-bar-wrap.ast-sticky-active,.site-header').forEach(function (h) {
            var stijl = getComputedStyle(h);
            if (stijl.position !== 'fixed' && stijl.position !== 'sticky') { return; }
            if (stijl.display === 'none' || stijl.visibility === 'hidden') { return; }
            var r = h.getBoundingClientRect();
            if (r.height > 0 && r.top <= 1 && r.bottom > hoogte && r.bottom < window.innerHeight / 2) { hoogte = r.bottom; }
        });
        hoogte = Math.round(hoogte);
        if (hoogte !== kop) {
            kop = hoogte;
            root.style.setProperty('--sfp-ig-kop', hoogte + 'px');
        }
    }

    /* ---------------------------------------------------------------------
     * Het venster met de volledige infographic
     * ------------------------------------------------------------------ */

    function maakVenster(venster) {
        if (venster.sfpIg || !venster.showModal) { return venster.sfpIg || null; }
        var ruit = venster.querySelector('.sfp-ig-venster__ruit');
        var blad = venster.querySelector('.sfp-ig-venster__blad');
        var beeld = blad ? blad.querySelector('img') : null;
        var zoom = venster.querySelector('.sfp-ig-venster__zoom');
        var wissel = venster.querySelector('.sfp-ig-venster__wissel');
        var tekst = venster.querySelector('.sfp-ig-venster__tekst');
        if (!ruit || !blad || !beeld || !zoom) { return null; }

        var opener = null;
        var paginaPlek = 0;
        var beeldPlek = [0, 0];
        var tekstPlek = 0;

        function zetMaat(groot) {
            var midden = (ruit.scrollTop + ruit.clientHeight / 2) / Math.max(1, blad.offsetHeight);
            var boven = ruit.scrollTop < 1;
            blad.classList.toggle('is-groot', groot);
            zoom.setAttribute('aria-pressed', String(groot));
            var label = zoom.getAttribute(groot ? 'data-kleiner' : 'data-groter') || '';
            zoom.title = label;
            zoom.setAttribute('aria-label', label);
            ruit.scrollLeft = (ruit.scrollWidth - ruit.clientWidth) / 2;
            ruit.scrollTop = boven ? 0 : midden * blad.offsetHeight - ruit.clientHeight / 2;
        }

        function toonTekst(aan) {
            if (!tekst) { return; }
            blad.hidden = aan;
            zoom.hidden = aan;
            tekst.hidden = !aan;
            if (wissel) { wissel.textContent = wissel.getAttribute(aan ? 'data-beeld' : 'data-tekst') || ''; }
            if (aan) { ruit.scrollTo(0, tekstPlek); } else { ruit.scrollTo(beeldPlek[0], beeldPlek[1]); }
        }

        /* Laadt het beeld niet, dan verschijnt de tekstversie; zonder tekstversie sluit het venster en opent het bestand zelf. */
        beeld.addEventListener('error', function () {
            beeld.removeAttribute('src');
            if (tekst) {
                toonTekst(true);
                if (wissel) { wissel.hidden = true; }
                if (venster.open) { ruit.focus({ preventScroll: true }); }
            } else if (venster.open) {
                venster.close();
            }
        });

        if (wissel) {
            wissel.addEventListener('click', function () {
                if (blad.hidden) { tekstPlek = ruit.scrollTop; } else { beeldPlek = [ruit.scrollLeft, ruit.scrollTop]; }
                toonTekst(!blad.hidden);
            });
        }
        zoom.addEventListener('click', function () { zetMaat(!blad.classList.contains('is-groot')); });
        alle('[data-sluit]', venster).forEach(function (knop) {
            knop.addEventListener('click', function () { venster.close(); });
        });
        /* Een klik op de achtergrond sluit het venster. */
        venster.addEventListener('click', function (e) { if (e.target === venster) { venster.close(); } });
        /* Terug naar dezelfde leesplek en naar de kaart. */
        venster.addEventListener('close', function () {
            if (opener && opener.focus) { opener.focus({ preventScroll: true }); }
            window.scrollTo({ top: paginaPlek, behavior: 'instant' });
        });

        venster.sfpIg = {
            open: function (vanaf) {
                if (venster.open) { return true; }
                opener = vanaf || null;
                paginaPlek = window.scrollY;
                beeldPlek = [0, 0];
                tekstPlek = 0;
                if (wissel) { wissel.hidden = false; }
                /* Het grote beeld laadt pas nu. */
                if (!beeld.getAttribute('src')) { beeld.src = venster.getAttribute('data-beeld') || ''; }
                try {
                    venster.showModal();
                } catch (e) {
                    return false;
                }
                if (tekst) { toonTekst(false); }
                zetMaat(false);
                ruit.scrollTo(0, 0);
                var sluit = venster.querySelector('.sfp-ig-venster__sluit');
                if (sluit) { sluit.focus({ preventScroll: true }); }
                return true;
            }
        };
        return venster.sfpIg;
    }

    function koppelVensters() {
        alle('a[data-sfp-ig-venster]').forEach(function (link) {
            if (link.sfpIgKlaar) { return; }
            link.sfpIgKlaar = true;
            link.addEventListener('click', function (e) {
                /* Met een toets erbij (nieuw tabblad) of een andere knop: de gewone link. */
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button) { return; }
                var venster = doc.getElementById(link.getAttribute('data-sfp-ig-venster'));
                var bediening = venster ? maakVenster(venster) : null;
                /* Kan het venster niet openen, dan volgt de link: de zelfstandige pagina of het bestand. */
                if (bediening && bediening.open(link)) { e.preventDefault(); }
            });
        });
    }

    /* ---------------------------------------------------------------------
     * Delen: drie uitklapregels, elk met de exacte inhoud en een kopieerknop
     * ------------------------------------------------------------------ */

    function kopieer(platte, html) {
        if (navigator.clipboard && window.isSecureContext) {
            if (html && window.ClipboardItem && navigator.clipboard.write) {
                try {
                    return navigator.clipboard.write([new ClipboardItem({
                        'text/plain': new Blob([platte], { type: 'text/plain' }),
                        'text/html': new Blob([html], { type: 'text/html' })
                    })]).catch(function () { return navigator.clipboard.writeText(platte); });
                } catch (e) {
                    return navigator.clipboard.writeText(platte);
                }
            }
            if (navigator.clipboard.writeText) { return navigator.clipboard.writeText(platte); }
        }
        return new Promise(function (goed, fout) {
            var veld = doc.createElement('textarea');
            veld.value = platte;
            veld.setAttribute('readonly', '');
            veld.style.cssText = 'position:fixed;top:0;left:0;width:1px;height:1px;opacity:0';
            (doc.querySelector('dialog[open]') || doc.body).appendChild(veld);
            veld.select();
            var gelukt = false;
            try { gelukt = doc.execCommand('copy'); } catch (e) { gelukt = false; }
            veld.remove();
            if (gelukt) { goed(); } else { fout(); }
        });
    }

    function selecteer(el) {
        try {
            var bereik = doc.createRange();
            bereik.selectNodeContents(el);
            var keuze = window.getSelection();
            keuze.removeAllRanges();
            keuze.addRange(bereik);
        } catch (e) { /* de inhoud blijft met de hand te selecteren */ }
    }

    function maakDelen() {
        var venster = doc.getElementById('sfp-ig-delen');
        if (!venster) { return; }
        var regels = alle('.sfp-ig-deel__regel', venster);
        var melding = venster.querySelector('.sfp-ig-deel__melding');
        var opener = null;

        function meld(tekst, soort) {
            if (!melding) { return; }
            melding.className = 'sfp-ig-deel__melding' + (soort ? ' is-' + soort : '');
            /* Eerst leeg, zodat een schermlezer dezelfde melding opnieuw voorleest. */
            melding.textContent = '';
            window.setTimeout(function () { melding.textContent = tekst; }, 30);
        }

        /* Steeds één regel open (ook in browsers zonder het name-attribuut op details). */
        regels.forEach(function (regel) {
            regel.addEventListener('toggle', function () {
                if (!regel.open) { return; }
                regels.forEach(function (andere) { if (andere !== regel) { andere.open = false; } });
            });
        });

        alle('.sfp-ig-kopieer', venster).forEach(function (knop) {
            knop.addEventListener('click', function () {
                var staal = venster.querySelector('[data-staal="' + knop.getAttribute('data-kopieer') + '"]');
                if (!staal) { return; }
                var html = staal.getAttribute('data-html') || '';
                var platte = (staal.innerText || staal.textContent || '').replace(/ /g, ' ').trim();
                kopieer(platte, html).then(function () {
                    /* Pas na succes bevestigen. */
                    meld(venster.getAttribute('data-gekopieerd') || '', 'goed');
                }, function () {
                    selecteer(staal);
                    meld(venster.getAttribute('data-mislukt') || '', 'fout');
                });
            });
        });

        function open(vanaf, welke) {
            opener = vanaf || null;
            regels.forEach(function (regel) { regel.open = !!welke && regel.getAttribute('data-deel') === welke; });
            meld('', '');
            if (!venster.showModal) { return false; }
            if (!venster.open) {
                try { venster.showModal(); } catch (e) { return false; }
            }
            venster.scrollTop = 0;
            var sluit = venster.querySelector('[data-sluit]');
            if (sluit) { sluit.focus({ preventScroll: true }); }
            return true;
        }

        alle('[data-sluit]', venster).forEach(function (knop) {
            knop.addEventListener('click', function () { venster.close(); });
        });
        venster.addEventListener('click', function (e) { if (e.target === venster) { venster.close(); } });
        venster.addEventListener('close', function () {
            if (opener && opener.focus) { opener.focus({ preventScroll: true }); }
        });

        alle('[data-sfp-ig-delen]').forEach(function (knop) {
            knop.addEventListener('click', function (e) {
                if (open(knop, '')) { e.preventDefault(); }
            });
            /* De link gedraagt zich als knop: ook de spatiebalk opent het venster. */
            knop.addEventListener('keydown', function (e) {
                if (e.key === ' ' || e.key === 'Spacebar') { e.preventDefault(); knop.click(); }
            });
        });

        /* Het archief linkt naar een voorbeeld met de insluitcode uitgeklapt: #delen-insluitcode. */
        var anker = (window.location.hash || '').match(/^#delen(?:-(link|bron|insluitcode))?$/);
        if (anker) {
            open(doc.querySelector('[data-sfp-ig-delen]'), anker[1] || '');
        }
    }

    /* ---------------------------------------------------------------------
     * Tekstversie: de bovenste link opent het blok onder het beeld
     * ------------------------------------------------------------------ */

    function maakTekstlink() {
        var blok = doc.getElementById('sfp-ig-tekst');
        if (!blok) { return; }
        var regel = blok.querySelector('summary');

        function inBeeld() {
            meetKop();
            blok.scrollIntoView({ block: 'start', behavior: minderBeweging() ? 'auto' : 'smooth' });
        }

        alle('[data-sfp-ig-tekst]').forEach(function (link) {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                blok.open = true;
                if (regel) { regel.focus({ preventScroll: true }); }
                inBeeld();
            });
        });
        /* Na openen schuift de pagina zacht naar de uitklapregel (branding.md, Uitklappen). */
        blok.addEventListener('toggle', function () {
            if (blok.open && blok.getBoundingClientRect().top > window.innerHeight * 0.6) { inBeeld(); }
        });
        if (window.location.hash === '#sfp-ig-tekst') { blok.open = true; }
    }

    /* ---------------------------------------------------------------------
     * Pdf: het formulier waarmee de bezoeker de downloadlink per e-mail aanvraagt.
     * Het e-mailadres gaat alleen in het verzoek mee, nooit in een adres of meting.
     * ------------------------------------------------------------------ */

    function maakPdf() {
        var venster = doc.getElementById('sfp-ig-pdf');
        if (!venster) { return; }
        var form = venster.querySelector('form');
        var veld = venster.querySelector('input[type="email"]');
        var melding = venster.querySelector('.sfp-ig-deel__melding');
        var knop = venster.querySelector('.sfp-ig-pdf__verstuur');
        var opener = null;
        var bezig = false;

        function meld(tekst, soort) {
            if (!melding) { return; }
            melding.className = 'sfp-ig-deel__melding' + (soort ? ' is-' + soort : '');
            melding.textContent = '';
            window.setTimeout(function () { melding.textContent = tekst; }, 30);
        }

        function open(vanaf, houdMelding) {
            opener = vanaf || null;
            if (!houdMelding) {
                meld('', '');
                if (form) { form.hidden = false; }
            }
            if (!venster.showModal) { return false; }
            if (!venster.open) {
                try { venster.showModal(); } catch (e) { return false; }
            }
            if (veld && form && !form.hidden) { veld.focus({ preventScroll: true }); }
            return true;
        }

        alle('[data-sluit]', venster).forEach(function (k) {
            k.addEventListener('click', function () { venster.close(); });
        });
        venster.addEventListener('click', function (e) { if (e.target === venster) { venster.close(); } });
        venster.addEventListener('close', function () {
            if (opener && opener.focus) { opener.focus({ preventScroll: true }); }
        });
        alle('[data-sfp-ig-pdf]').forEach(function (k) {
            k.addEventListener('click', function (e) { if (open(k, false)) { e.preventDefault(); } });
            k.addEventListener('keydown', function (e) {
                if (e.key === ' ' || e.key === 'Spacebar') { e.preventDefault(); k.click(); }
            });
        });

        if (form && veld && window.fetch) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (bezig) { return; }
                var adres = (veld.value || '').trim();
                /* Een eerste controle in de browser; de server controleert opnieuw. */
                if (!adres || (veld.checkValidity && !veld.checkValidity()) || adres.indexOf('@') < 1) {
                    veld.setAttribute('aria-invalid', 'true');
                    meld(venster.getAttribute('data-ongeldig') || '', 'fout');
                    veld.focus();
                    return;
                }
                veld.removeAttribute('aria-invalid');
                bezig = true;
                if (knop) { knop.disabled = true; knop.setAttribute('aria-busy', 'true'); }
                var lok = form.querySelector('input[name="website"]');
                var id = form.querySelector('input[name="infographic"]');
                fetch(venster.getAttribute('data-route'), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    credentials: 'omit',
                    body: JSON.stringify({ infographic: parseInt(id ? id.value : '0', 10) || 0, email: adres, website: lok ? lok.value : '' })
                }).then(function (antwoord) {
                    return antwoord.json().then(function (data) { return data || {}; }, function () { return {}; });
                }).then(function (data) {
                    if (data.ok) {
                        /* De bevestiging bevat geen downloadlink: die staat alleen in de mail. */
                        form.hidden = true;
                        veld.value = '';
                        meld(data.message || '', 'goed');
                        var sluit = venster.querySelector('[data-sluit]');
                        if (sluit) { sluit.focus({ preventScroll: true }); }
                    } else {
                        if (data.code === 'ongeldig') { veld.setAttribute('aria-invalid', 'true'); veld.focus(); }
                        meld(data.message || venster.getAttribute('data-fout') || '', 'fout');
                    }
                }).catch(function () {
                    meld(venster.getAttribute('data-fout') || '', 'fout');
                }).then(function () {
                    bezig = false;
                    if (knop) { knop.disabled = false; knop.removeAttribute('aria-busy'); }
                });
            });
        }

        /* Terug van een verlopen link of van het formulier zonder script: ?pdf=<uitkomst>. De melding staat al in de pagina. */
        var uitkomst = (window.location.search || '').match(/[?&]pdf=([a-z]+)/);
        if (uitkomst) {
            if (uitkomst[1] === 'ok' && form) { form.hidden = true; }
            open(doc.querySelector('[data-sfp-ig-pdf]'), true);
            if (window.history && window.history.replaceState) {
                var adres = window.location.pathname + window.location.search.replace(/([?&])pdf=[a-z]+&?/, '$1').replace(/[?&]$/, '');
                window.history.replaceState(null, '', adres);
            }
        }
    }

    function start() {
        if (root.classList.contains('sfp-ig-js')) {
            /* Een tweede blok op dezelfde pagina: alleen nieuwe kaarten koppelen. */
            koppelVensters();
            return;
        }
        root.classList.add('sfp-ig-js');
        koppelVensters();
        if (doc.querySelector('.sfp-ig--pagina')) {
            meetKop();
            window.addEventListener('resize', meetKop);
            window.addEventListener('scroll', meetKop, { passive: true });
            maakDelen();
            maakTekstlink();
            maakPdf();
        } else if (doc.querySelector('.sfp-ig--archief')) {
            meetKop();
        }
    }

    if (doc.readyState === 'loading') {
        doc.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
})();
