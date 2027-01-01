/* Eigenaarschap van menu en balk blijft bij Astra en de bestaande banner. */
(function () {
    'use strict';

    const titel = document.querySelector('body.sfp-dienst-v2 .entry-content .sfp-held--wit h1');
    if (!titel) return;

    document.querySelectorAll('#masthead, #ast-fixed-header').forEach(function (header) {
        const knop = header.querySelector('.main-header-menu-toggle');
        const menu = header.querySelector('.ast-mobile-header-content');
        if (!knop || !menu || knop.hasAttribute('aria-controls')) return;
        if (!menu.id) menu.id = 'sfp-dienst-menu-' + header.id;
        knop.setAttribute('aria-controls', menu.id);
    });

    const balk = document.getElementById('sfp-banner');
    if (balk) {
        const sluit = balk.querySelector('.sfp-banner__sluit');
        if (sluit) sluit.addEventListener('click', function (e) {
            if (e.detail !== 0 || !balk.hidden) return;
            for (const logo of document.querySelectorAll('#masthead .custom-logo-link')) {
                if (logo.getClientRects().length && getComputedStyle(logo).visibility === 'visible') {
                    logo.focus({ preventScroll: true });
                    break;
                }
            }
        });
        if (window.ResizeObserver) {
            new ResizeObserver(function () {
                const hoogte = balk.hidden ? 0 : balk.offsetHeight;
                document.documentElement.style.setProperty('--sfp-banner-h', hoogte + 'px');
            }).observe(balk);
        }
    }

    // Voeg alleen afbreekmogelijkheden toe. Laat de Gutenberg-markering van de kop intact.
    const woorden = [
        'in-com-pany', 'presen-taties', 'presen-tatie', 'indi-vidu-ele', 'ge-spreks',
        'vaardig-heden', 'trainin-gen', 'trai-ning', 'coa-ching', 'commu-nice-ren',
        'effec-tief', 'didac-tische', 'didac-tiek', 'rende-ment', 'over-tui-gen',
        'schrij-ven', 'cur-sus'
    ];
    const detail = document.body.matches('.sfp-incompany-detail');
    if (detail) {
        woorden.unshift('pre-sen-te-ren', 'ge-weld-loos', 'as-ser-tief', 'com-mer-ci-ë-le', 'com-mer-ci-eel',
            'groeps-dyna-miek', 'acti-ve-ren-de', 'werk-vormen', 'in-for-ma-tief', 'stra-te-gisch', 'story-tel-ling');
    }
    const delen = new Map(woorden.map(function (woord) {
        return [woord.replaceAll('-', ''), woord.split('-')];
    }));
    const patroon = new RegExp(Array.from(delen.keys()).join('|'), 'gi');
    function afbreken(woord) {
        let start = 0;
        return delen.get(woord.toLowerCase()).map(function (deel) {
            const tekst = woord.slice(start, start + deel.length);
            start += deel.length;
            return tekst;
        }).join('\u00ad');
    }

    const tekst = [];
    const lezer = document.createTreeWalker(titel, NodeFilter.SHOW_TEXT);
    while (lezer.nextNode()) {
        const node = lezer.currentNode;
        const gewoon = node.data;
        const smal = gewoon.replace(/(presentatie|gespreks|incompany|schrijf)(training|coaching|cursus|vaardigheden)/gi, '$1\u00ad$2');
        const groot = smal.replace(patroon, afbreken);
        const krap = groot.replace('Advies\u00advaardig\u00adheden', 'Advies\u00advaar\u00addig\u00adheden');
        tekst.push({ node, gewoon, smal, groot, krap });
    }
    const grens = document.body.matches('.sfp-dienst-dga.sfp-dienst-coaching') ? 390 : 462;
    let vorige = 'gewoon';
    function pasAan() {
        const basis = parseFloat(getComputedStyle(document.documentElement).fontSize);
        // Onder 11 rem past op DGA ook het deel ‘vaardig’ niet meer naast het streepje.
        const groter = detail && window.innerWidth < 11 * basis ? 'krap' : 'groot';
        const stand = basis > 16 ? groter : window.innerWidth < grens ? 'smal' : 'gewoon';
        if (stand === vorige) return;
        vorige = stand;
        tekst.forEach(function (deel) {
            if (deel.node.data !== deel[stand]) deel.node.data = deel[stand];
        });
    }
    pasAan();
    window.addEventListener('resize', pasAan, { passive: true });
    if (window.ResizeObserver) new ResizeObserver(pasAan).observe(titel);
}());
