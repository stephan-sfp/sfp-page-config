/** node tests/dienst-opening.js */
'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const script = fs.readFileSync(path.join(__dirname, '../assets/dienst-opening.js'), 'utf8');

function proef(dga, metBalk, detail = false) {
    const titel = {};
    const woorden = [{ data: 'Incompanytraining' }, { data: 'Gespreksvaardigheden' }, { data: 'Activerende Werkvormen' }, { data: 'Advies\u00advaardigheden' }];
    const waarnemers = new Map();
    const root = { fontSize: '16px', style: { setProperty(naam, waarde) { this[naam] = waarde; } } };
    const zichtbaar = {
        getClientRects: () => [1],
        focus() { this.focusGekregen = true; }
    };
    const balk = {
        offsetHeight: 55,
        hidden: false,
        querySelector: () => ({ addEventListener: (naam, fn) => { balk[naam] = fn; } })
    };
    const koppen = ['masthead', 'ast-fixed-header'].map(id => ({
        id,
        paneel: {},
        knop: {
            hasAttribute(naam) { return naam in this; },
            setAttribute(naam, waarde) { this[naam] = waarde; }
        },
        querySelector(selector) {
            return selector === '.main-header-menu-toggle' ? this.knop : this.paneel;
        }
    }));
    const document = {
        documentElement: root,
        body: { matches: selector => selector === '.sfp-incompany-detail' ? detail : dga && selector === '.sfp-dienst-dga.sfp-dienst-coaching' },
        querySelector: () => titel,
        querySelectorAll: selector => selector === '#masthead, #ast-fixed-header' ?
            koppen : [{ getClientRects: () => [] }, zichtbaar],
        getElementById: id => id === 'sfp-banner' && metBalk ? balk : null,
        createTreeWalker() {
            let positie = 0;
            return { nextNode() { this.currentNode = woorden[positie++]; return this.currentNode; } };
        }
    };
    class ResizeObserver {
        constructor(fn) { this.fn = fn; }
        observe(doel) { waarnemers.set(doel, this.fn); }
    }
    const window = {
        ResizeObserver,
        innerWidth: 390,
        addEventListener(naam, fn) { this[naam] = fn; }
    };
    vm.runInNewContext(script, {
        document, window, ResizeObserver, NodeFilter: { SHOW_TEXT: 4 },
        getComputedStyle: el => el === root ? root : { visibility: 'visible' }
    });
    for (const kop of koppen) {
        assert.equal(kop.paneel.id, 'sfp-dienst-menu-' + kop.id);
        assert.equal(kop.knop['aria-controls'], kop.paneel.id);
    }
    if (metBalk) {
        waarnemers.get(balk)();
        assert.equal(root.style['--sfp-banner-h'], '55px');
        balk.hidden = true;
        balk.click({ detail: 1 });
        assert.ok(!zichtbaar.focusGekregen);
        balk.click({ detail: 0 });
        assert.ok(zichtbaar.focusGekregen);
        waarnemers.get(balk)();
        assert.equal(root.style['--sfp-banner-h'], '0px');
    }
    assert.equal(woorden[0].data, dga ? 'Incompanytraining' : 'Incompany\u00adtraining');
    window.innerWidth = 389;
    window.resize();
    assert.equal(woorden[1].data, 'Gespreks\u00advaardigheden');
    window.innerWidth = 1440;
    window.resize();
    assert.equal(woorden[0].data, 'Incompanytraining');
    for (const px of [20, 24, 32, 16]) {
        root.fontSize = px + 'px';
        waarnemers.get(titel)();
        assert.equal(woorden[0].data, px === 16 ? 'Incompanytraining' : 'In\u00adcom\u00adpany\u00adtrai\u00adning');
        assert.equal(woorden[2].data, detail && px > 16 ? 'Acti\u00adve\u00adren\u00adde Werk\u00advormen' : 'Activerende Werkvormen');
        assert.equal(woorden[1].data.replaceAll('\u00ad', ''), 'Gespreksvaardigheden');
    }
    assert.equal(woorden[1].data, 'Gespreksvaardigheden');
    for (const [breedte, px] of [[320, 16], [375, 16], [390, 16], [390, 32], [320, 32], [390, 32], [320, 16]]) {
        window.innerWidth = breedte;
        root.fontSize = px + 'px';
        window.resize();
        const extra = detail && breedte === 320 ? 'vaar\u00addig' : 'vaardig';
        assert.equal(woorden[3].data, px > 16 ? 'Advies\u00ad' + extra + '\u00adheden' : 'Advies\u00advaardigheden');
    }
}

vm.runInNewContext(script, { document: { querySelector: () => null } });
proef(false, true);
proef(true, false);
console.log('Dienstenheld, vergroting, toetsenbord en banner akkoord.');

// De twee knoppen eindigden op y=909 bij de hogere Astra-navigatie.
// Vier tussenruimtes nemen het verschil op. De foto blijft even groot.
const css = fs.readFileSync(path.join(__dirname, '../assets/dienst-opening.css'), 'utf8');
const tablet = css.split('@media (580px < width < 981px) {')[1].split('@media')[0];
const afstand = tablet.match(/body\.sfp-dienst-v2\.sfp-dienst-dst\.sfp-dienst-training #primary \.sfp-held--wit \.sfp-held__binnen\s*\{\s*row-gap:\s*clamp\((\d+)px,\s*(\d+)svh - (\d+)px,\s*(\d+)px\);\s*\}/);
assert.ok(afstand, 'Alleen de gestapelde opening van Schrijftraining');
const [laag, deel, min, hoog] = afstand.slice(1).map(Number);
for (const hoogte of [900, 906, 912, 918, 924, 1024, 1180]) {
    const ruimte = Math.max(laag, Math.min(hoog, hoogte * deel / 100 - min));
    assert.ok(ruimte >= 12 && ruimte <= 18);
    if (hoogte <= 924) assert.equal(hoogte - (909 - 4 * (18 - ruimte)), 15);
    else assert.equal(ruimte, 18);
}

proef(false, false, true);
