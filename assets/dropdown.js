/**
 * SFP Page Config - Groep Dropdown Populator
 *
 * Fills the startmoment dropdown of the sign-up form from
 * window.sfpCourseData. Handles SureForms/Tom Select timing,
 * including WP Rocket delay-JS which defers script execution until
 * first user interaction.
 *
 * Which dropdown: a field with the class `sfp-startmoment-select` (the way
 * it worked until 2.12.0), otherwise the SureForms dropdown whose field name
 * is exactly Datum, Data, Startmoment, Startdatum, Startdata or its English
 * or Portuguese counterpart (see SLUG below). The script marks that field
 * itself, so such a form no longer needs the class. A field with another
 * name, such as "Kies een groep", still needs the class: a looser match
 * could fill a field that asks something else.
 *
 * Texts follow the language of the site (window.sfpDropdownConfig).
 *
 * Strategy:
 *   1. If no sfpCourseData: hide the dropdown and show a fallback message.
 *   2. Fill native <option> elements once (before SureForms runs).
 *   3. Listen for Tom Select initialisation via MutationObserver.
 *   4. Patch Tom Select render templates when it appears.
 *   5. Guard against re-entrant observer loops by tracking fill state.
 */
(function () {
    'use strict';

    var CFG = window.sfpDropdownConfig || {};
    var PLACEHOLDER = CFG.kiesGroep || 'Kies een groep';
    var GEEN_DATA = CFG.geenData || 'Neem contact op voor de eerstvolgende startdata.';
    var GROEP = CFG.groep || 'Groep %d';
    // Sinds 3.30.0: de wachtlijstkeuze als laatste keuze, alleen
    // op een pagina met Groepskaarten (een link met data-sfp-groep).
    var WACHTLIJST = CFG.wachtlijst || '';
    var gekozen = null; // Groep die een link of ?groep= vroeg, tot het menu er is.
    var KLASSE = 'sfp-startmoment-select';
    // Veldnamen van SureForms (srfm-slug-...) die over het startmoment gaan.
    var SLUG = /(^|\s)srfm-slug-(datum|data|datas|startmoment|startmomenten|startdatum|startdata|startdate|startdates|date|dates|turma)(-\d+)?(\s|$)/;

    /**
     * Zet de klasse op het veld met de startmomenten als het formulier die
     * nog niet heeft.
     */
    function markeer() {
        if (document.querySelector('.' + KLASSE)) return;
        // Hetzelfde formulier kan twee keer op de pagina staan: elk passend
        // veld krijgt de klasse.
        var velden = document.querySelectorAll('.srfm-dropdown-block, .srfm-block[class*="srfm-slug-"]');
        for (var i = 0; i < velden.length; i++) {
            if (SLUG.test(velden[i].className) && velden[i].querySelector('select')) {
                velden[i].classList.add(KLASSE);
            }
        }
    }

    var nativeOptionsFilled = false;  // True once native <option>s are set.
    var tomSelectPatched = false;
    var isPatching = false; // Guard flag: true during any DOM modification.
    var dropdownsHidden = false; // True once dropdowns are hidden (no data).

    function hideDropdowns() {
        if (dropdownsHidden) return;
        markeer();
        var ctaColor = (window.sfpDropdownConfig && window.sfpDropdownConfig.ctaColor) || 'currentColor';
        var containers = document.querySelectorAll('.sfp-startmoment-select');
        containers.forEach(function (container) {
            // Find the SureForms field wrapper (parent of the dropdown).
            var wrapper = container.closest('.srfm-block');
            var target = wrapper || container;
            // Replace with a styled fallback message in the brand colour.
            var msg = document.createElement('p');
            msg.className = 'sfp-no-coursedata-notice';
            msg.style.cssText = 'font-style:italic;color:' + ctaColor + ';margin:1em 0;';
            msg.textContent = GEEN_DATA;
            target.parentNode.insertBefore(msg, target);
            target.style.display = 'none';
        });
        dropdownsHidden = true;
    }

    /**
     * Sinds 3.32.0: komen de keuzes later toch (een uitgestelde vlag), dan
     * gaat de melding weg en is het menu weer zichtbaar.
     */
    function showDropdowns() {
        if (!dropdownsHidden) return;
        document.querySelectorAll('.sfp-no-coursedata-notice').forEach(function (n) {
            if (n.parentNode) n.parentNode.removeChild(n);
        });
        document.querySelectorAll('.sfp-startmoment-select').forEach(function (container) {
            var target = container.closest('.srfm-block') || container;
            target.style.display = '';
        });
        dropdownsHidden = false;
    }

    function buildOptions(data) {
        var options = [];
        for (var i = 0; i < data.length; i++) {
            var sm = data[i];
            var label = sm.label;
            if (!label || typeof label === 'undefined') {
                label = GROEP.replace('%d', sm.index || (i + 1));
                if (sm.dates && sm.dates.length) {
                    label += ': ' + sm.dates.join(' \u2022 ');
                }
            }
            options.push({
                value: sm.value || ('groep-' + (i + 1)),
                label: label
            });
        }
        if (WACHTLIJST && document.querySelector('[data-sfp-groep="wachtlijst"]')) {
            options.push({ value: 'wachtlijst', label: WACHTLIJST });
        }
        return options;
    }

    /**
     * De keuzes voor het menu, of null als het menu weg moet (3.31.0).
     */
    function opties() {
        var d = window.sfpCourseData;
        if (d && d.length) return buildOptions(d);
        if (window.sfpAlleenWachtlijst && WACHTLIJST) return buildOptions([]);
        return null;
    }

    /**
     * Kies een groep in elk keuzemenu met startmomenten (3.30.0). Werkt met
     * het gewone menu en met Tom Select van SureForms.
     */
    function kies(waarde) {
        var selects = document.querySelectorAll('.sfp-startmoment-select select, select.sfp-startmoment-select');
        if (!selects.length) return false;
        var gelukt = false;
        selects.forEach(function (select) {
            var bestaat = false;
            for (var i = 0; i < select.options.length; i++) {
                if (select.options[i].value === waarde) { bestaat = true; break; }
            }
            if (select.tomselect && select.tomselect.options && select.tomselect.options[waarde]) {
                bestaat = true;
            }
            if (!bestaat) return;
            if (select.tomselect) {
                select.tomselect.setValue(waarde);
                gelukt = true;
            } else {
                select.value = waarde;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                // SureForms zet Tom Select er later overheen en wist dan de
                // keuze: blijf wachten tot Tom Select er is.
                gelukt = !select.classList.contains('srfm-dropdown-input');
            }
        });
        return gelukt;
    }

    function vraag(groep) {
        var waarde = groep === 'wachtlijst' ? 'wachtlijst' : 'groep-' + parseInt(groep, 10);
        if (!kies(waarde)) gekozen = waarde;
    }

    // Een link van een groepskaart kiest die groep; de ankerlink springt zelf.
    document.addEventListener('click', function (e) {
        var a = e.target && e.target.closest ? e.target.closest('a[data-sfp-groep]') : null;
        if (a) vraag(a.getAttribute('data-sfp-groep'));
        // Sinds 3.31.0: een link op een pakketkaart kiest dat pakket in het
        // keuzemenu met de keuze die met de naam van het pakket begint.
        var p = e.target && e.target.closest ? e.target.closest('.sfp-kolommen--pakketten a[href^="#"]') : null;
        if (p) {
            var kop = p.closest('.sfp-kaart') ? p.closest('.sfp-kaart').querySelector('h3') : null;
            if (kop) kiesPakket(kop.textContent.trim());
        }
    });

    /** Kies in elk keuzemenu van een formulier de keuze die met de naam begint (3.31.0). */
    function kiesPakket(naam) {
        var laag = naam.toLowerCase();
        document.querySelectorAll('.srfm-dropdown-block select').forEach(function (select) {
            if (select.closest('.sfp-startmoment-select')) return;
            var ts = select.tomselect, waarde = null;
            var lijst = ts ? Object.keys(ts.options).map(function (k) { return { v: k, t: String(ts.options[k].text || ts.options[k].label || k) }; })
                : Array.prototype.map.call(select.options, function (o) { return { v: o.value, t: o.textContent }; });
            for (var i = 0; i < lijst.length; i++) {
                if (lijst[i].t.trim().toLowerCase().indexOf(laag) === 0) { waarde = lijst[i].v; break; }
            }
            if (waarde === null) return;
            if (ts) { ts.setValue(waarde); } else { select.value = waarde; select.dispatchEvent(new Event('change', { bubbles: true })); }
        });
    }
    // Terugval: ?groep=2 of ?groep=wachtlijst in het adres.
    (function () {
        var m = /[?&]groep=([^&#]+)/.exec(window.location.search);
        if (m) vraag(decodeURIComponent(m[1]));
    })();

    // SureForms leest de verborgen waarde. De zichtbare bediening is eerst
    // een select en na uitgesteld laden het invoerveld van Tom Select.
    function datumVerplicht(container, select, options) {
        var form = select.form;
        if (!CFG.datumFormulier || !form || form.id !== 'srfm-form-' + CFG.datumFormulier ||
            !container.classList.contains('srfm-slug-datum') || !options.length) return;
        var hidden = container.querySelector('.srfm-input-dropdown-hidden');
        var wrap = container.querySelector('.srfm-error-wrap');
        if (!hidden || !wrap || container.hasAttribute('data-sfp-datum')) return;
        container.setAttribute('data-sfp-datum', '1');
        [select, hidden].forEach(function (field) {
            field.setAttribute('data-required', 'true');
            field.setAttribute('aria-required', 'true');
        });
        var label = container.querySelector('label');
        if (label && !label.textContent.trim().endsWith('*')) label.append(' *');

        var error = document.createElement('div');
        error.id = 'sfp-datum-fout-' + CFG.datumFormulier;
        error.className = 'srfm-error-message';
        error.setAttribute('data-error-msg', CFG.datumFout);
        error.setAttribute('data-srfm-id', 'srfm-error-' + container.getAttribute('data-block-id'));
        error.setAttribute('role', 'alert');
        error.textContent = CFG.datumFout;
        wrap.appendChild(error);

        function control() {
            return (select.tomselect && select.tomselect.control_input) || select;
        }
        function sync() {
            var value = select.tomselect ? select.tomselect.getValue() : select.value;
            var valid = options.some(function (item) { return item.value === value; });
            hidden.value = valid ? value : '';
            if (valid) {
                container.classList.remove('srfm-error');
                select.removeAttribute('aria-invalid');
                control().removeAttribute('aria-invalid');
                control().removeAttribute('aria-errormessage');
            }
            return valid;
        }
        select.addEventListener('change', sync);
        sync();
        form.addEventListener('submit', function (event) {
            if (sync()) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            container.classList.add('srfm-error');
            var input = control();
            // SureForms kopieert de foutstatus van de select bij focus.
            select.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-errormessage', error.id);
            input.focus();
            container.scrollIntoView({ block: 'center' });
        }, true);
    }

    function fillNativeSelect(select, options) {
        isPatching = true;
        select.innerHTML = '';
        var ph = document.createElement('option');
        ph.value = '';
        ph.textContent = PLACEHOLDER;
        ph.disabled = true;
        // Bij meerdere formulieren bouwt SureForms het menu opnieuw op uit
        // de HTML. Bewaar ook daar de lege beginstand, anders kiest de
        // browser vanzelf de eerste beschikbare groep.
        if (CFG.datumFormulier && select.form && select.form.id === 'srfm-form-' + CFG.datumFormulier) {
            ph.defaultSelected = true;
        }
        ph.selected = true;
        select.appendChild(ph);
        for (var i = 0; i < options.length; i++) {
            var opt = document.createElement('option');
            opt.value = options[i].value;
            opt.textContent = options[i].label;
            select.appendChild(opt);
        }
        isPatching = false;
    }

    function patchTomSelect(ts, options) {
        isPatching = true;

        // Override SureForms' render templates to not use e.icon.
        ts.settings.render.option = function (data, escape) {
            if (data.value === '') {
                return '<div style="display:none;"></div>';
            }
            return '<div><span>' + escape(data.text) + '</span></div>';
        };
        ts.settings.render.item = function (data, escape) {
            return '<div><span>' + escape(data.text) + '</span></div>';
        };

        ts.settings.placeholder = PLACEHOLDER;
        if (ts.control_input) {
            ts.control_input.setAttribute('placeholder', PLACEHOLDER);
        }

        var verplicht = ts.input && ts.input.closest('[data-sfp-datum]');
        var vorige = verplicht ? ts.getValue() : '';
        if (verplicht && ts.control_input) ts.control_input.setAttribute('aria-required', 'true');
        ts.clear(true);
        ts.clearOptions();

        for (var i = 0; i < options.length; i++) {
            ts.addOption({ value: options[i].value, text: options[i].label, icon: '' });
        }
        if (vorige && options.some(function (o) { return o.value === vorige; })) ts.setValue(vorige);
        ts.refreshOptions(false);

        isPatching = false;
        if (gekozen && kies(gekozen)) gekozen = null;
    }

    function run() {
        markeer();
        var data = window.sfpCourseData;
        // Sinds 3.31.0: Groepskaarten zonder geplande groep, dan alleen de
        // wachtlijst in het keuzemenu. Bij een verplicht veld
        // kiest de bezoeker ook dan zelf, tenzij een link de keuze doorgaf.
        var alleenWachtlijst = (!data || !data.length) && window.sfpAlleenWachtlijst && WACHTLIJST;
        if ((!data || !data.length) && !alleenWachtlijst) {
            hideDropdowns();
            return;
        }
        showDropdowns();
        if (alleenWachtlijst) {
            data = [];
            if (!gekozen && !CFG.datumFormulier) gekozen = 'wachtlijst';
        }

        var options = buildOptions(data);
        var containers = document.querySelectorAll('.sfp-startmoment-select');
        if (!containers.length) return;

        containers.forEach(function (container) {
            var select = container.tagName === 'SELECT'
                ? container
                : container.querySelector('select');
            if (!select) return;

            // Fill native options ONCE. Skip if already done to prevent
            // MutationObserver re-entrance (observer callbacks fire async,
            // after isPatching is already reset to false).
            if (!nativeOptionsFilled) {
                fillNativeSelect(select, options);
            }

            datumVerplicht(container, select, options);
            var ts = select.tomselect;
            if (ts && !tomSelectPatched) {
                patchTomSelect(ts, options);
                tomSelectPatched = true;
            }
        });

        // Mark native options as filled after processing all containers.
        nativeOptionsFilled = true;
        if (gekozen && kies(gekozen)) gekozen = null;
    }

    // Phase 1: Fill native <option>s as early as possible.
    // Listen to both standard and WP Rocket delayed events.
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', run);
    } else {
        run();
    }
    // WP Rocket delay-JS dispatches its own DOMContentLoaded after
    // delayed scripts have executed. Listen for it so we can patch
    // Tom Select once SureForms has initialised it.
    window.addEventListener('rocket-DOMContentLoaded', run);

    // MutationObserver: catch SureForms initialising Tom Select.
    if (typeof MutationObserver !== 'undefined') {
        var observer = new MutationObserver(function () {
            // Skip mutations caused by our own DOM changes.
            if (isPatching) return;

            // Once Tom Select is patched, only re-patch if SureForms
            // has reset it (options missing the icon property).
            if (tomSelectPatched) {
                var sel = document.querySelector('.sfp-startmoment-select select');
                if (sel && sel.tomselect) {
                    var ts = sel.tomselect;
                    var keys = Object.keys(ts.options);
                    var needsPatch = false;
                    if (keys.length === 0) {
                        needsPatch = true;
                    } else {
                        for (var k = 0; k < keys.length; k++) {
                            if (!('icon' in ts.options[keys[k]])) {
                                needsPatch = true;
                                break;
                            }
                        }
                    }
                    if (needsPatch) {
                        var o1 = opties();
                        if (o1) {
                            patchTomSelect(ts, o1);
                        }
                    }
                }
            } else {
                // Native options already filled; only try to attach to
                // Tom Select if it has appeared since last check.
                var sel2 = document.querySelector('.sfp-startmoment-select select');
                if (sel2 && sel2.tomselect) {
                    var opts = opties();
                    if (opts) {
                        patchTomSelect(sel2.tomselect, opts);
                        tomSelectPatched = true;
                    }
                }
                // Do NOT call run() here. Native options are already filled
                // (nativeOptionsFilled is true). Calling run() would be a
                // no-op for native options but would still trigger the
                // observer check above, which is harmless. However, NOT
                // calling run() avoids any risk of re-entrant loops.
            }
        });

        // Narrow the observer scope to form containers.
        var formContainers = document.querySelectorAll('.srfm-section, .sureforms-form, form');
        if (formContainers.length) {
            formContainers.forEach(function(fc) {
                observer.observe(fc, { childList: true, subtree: true });
            });
        } else {
            // Fallback: observe body, childList only (no subtree).
            observer.observe(document.body || document.documentElement, { childList: true, subtree: false });
        }

        // Disconnect observer after 30 seconds.
        setTimeout(function() { observer.disconnect(); }, 30000);
    }
})();
