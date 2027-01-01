// SureForms herstelt bij een tweede initialisatie de oorspronkelijke HTML.
// Dan telt het selected-attribuut (defaultSelected), niet alleen de huidige selectie.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const script = fs.readFileSync(require.resolve('../assets/dropdown.js'), 'utf8');

function start(formId, datumFormulier, groepen = true) {
    const select = {
        tagName: 'SELECT',
        form: { id: 'srfm-form-' + formId },
        options: [],
        value: '',
        classList: { contains: () => false },
        dispatchEvent() {},
        appendChild(option) { this.options.push(option); },
    };
    const container = {
        classList: { contains: () => true },
        querySelector: selector => selector === 'select' ? select : null,
    };
    const document = {
        readyState: 'complete',
        addEventListener() {},
        createElement: () => ({}),
        querySelector: () => container,
        querySelectorAll: selector => selector === '.sfp-startmoment-select' ? [container] : [select],
    };
    const window = {
        location: { search: '' },
        addEventListener() {},
        sfpDropdownConfig: { datumFormulier, wachtlijst: 'Wachtlijst' },
        sfpCourseData: groepen ? [{ label: 'Groep 1' }] : [],
        sfpAlleenWachtlijst: !groepen,
    };
    vm.runInNewContext(script, { document, window, Event: class {} });
    return select;
}

for (const groepen of [true, false]) {
    const { options, value } = start(23153, 23153, groepen);
    assert.equal(value, '');
    assert.deepEqual(options.map(o => o.value), groepen ? ['', 'groep-1', 'wachtlijst'] : ['', 'wachtlijst']);
    assert.equal(options.find(o => o.selected).value, '');
    assert.deepEqual(options.filter(o => o.defaultSelected).map(o => o.value), ['']);
}
assert.ok(!start(23154, 23153).options.some(o => o.defaultSelected));
assert.ok(!start(23153, 0).options.some(o => o.defaultSelected));
assert.equal(start(23153, 0, false).value, 'wachtlijst');
console.log('OK  Datum blijft leeg bij herhaald laden van het inschrijfformulier.');
