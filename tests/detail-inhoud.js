/* Controle van de echte dagbediening en de keuzehulp zonder netwerk. */
'use strict';
const fs = require( 'node:fs' );
const vm = require( 'node:vm' );
const assert = require( 'node:assert/strict' );

function proef( bestand, context ) {
    vm.runInNewContext( fs.readFileSync( __dirname + '/../assets/' + bestand + '.js', 'utf8' ), context );
}

function onderdeel( hoogte ) {
    return {
        style: { removeProperty( naam ) {
            assert.equal( naam, 'min-height' );
            delete this.minHeight;
        } },
        getBoundingClientRect() { return { height: hoogte }; }
    };
}

for ( const aantal of [ 2, 3 ] ) {
    let wijzig, frame, breed = false;
    const dagen = Array.from( { length: aantal }, ( _, index ) => ( {
        open: false, kop: onderdeel( 56 + index * 6 ), lijst: onderdeel( 172 - index * 16 ),
        querySelector( selector ) { return selector.includes( 'summary' ) ? this.kop : this.lijst; },
        addEventListener( soort, fn ) { assert.equal( soort, 'toggle' ); this.schakelevent = fn; }
    } ) );
    const lijst = { querySelectorAll: () => dagen };
    const ResizeObserver = class {
        constructor( fn ) { wijzig = fn; }
        observe( el ) { assert.equal( el, lijst ); }
    };
    proef( 'detail-inhoud', {
        document: { querySelectorAll: () => [ lijst ] }, window: { ResizeObserver }, ResizeObserver,
        requestAnimationFrame( fn ) { frame = fn; return 1; },
        getComputedStyle: () => ( { getPropertyValue: () => breed ? '1' : '' } )
    } );
    function tik( dag ) {
        dag.open = ! dag.open;
        dag.schakelevent();
        frame();
    }
    function draai() {
        breed = ! breed;
        wijzig();
        frame();
    }
    assert.ok( dagen.every( dag => ! dag.open ) );
    tik( dagen[0] );
    assert.ok( dagen[0].open && ! dagen[1].open );
    draai();
    for ( const dag of dagen ) {
        assert.ok( dag.open );
        assert.equal( dag.kop.style.minHeight, 56 + ( aantal - 1 ) * 6 + 'px' );
        assert.equal( dag.lijst.style.minHeight, '172px' );
        tik( dag );
        assert.ok( dagen.every( item => ! item.open ) );
        tik( dag );
        assert.ok( dagen.every( item => item.open ) );
    }
    draai();
    assert.ok( dagen.every( dag => ! dag.kop.style.minHeight && ! dag.lijst.style.minHeight ) );
    tik( dagen[1] );
    assert.ok( dagen[0].open && ! dagen[1].open );
}

for ( const detail of [ false, true ] ) {
    let aantal = '', tempo = '', gesprek, doel;
    const link = { setAttribute( naam, waarde ) { doel = waarde; }, removeAttribute() {} };
    const opties = [ 'incompany', 'training', 'coaching', 'elearning' ].map( vorm => ( {
        getAttribute: () => vorm, classList: { toggle( naam, waarde ) { this[naam] = waarde; } }
    } ) );
    const kaarten = { querySelectorAll: () => opties, classList: { toggle() {} } };
    const tekst = { getAttribute: () => '' };
    const formulier = {
        closest: () => detail,
        classList: { add() {}, toggle( naam, waarde ) { gesprek = waarde; } },
        addEventListener( soort, fn ) { this.kies = fn; },
        querySelector( selector ) {
            if ( selector.includes( 'input' ) ) return { value: selector.includes( 'aantal' ) ? aantal : tempo };
            return { '.sfp-kv__kaarten': kaarten, '.sfp-kv__uitkomst': tekst, '.sfp-kv__gesprek': {}, '[data-sfp-kv-slot]': link }[selector];
        }
    };
    const boeking = { id: 'aanvragen', querySelector: () => ( { id: 'adviesgesprek' } ) };
    proef( 'blokken/keuzehulp-vorm', { document: { querySelectorAll: () => [ formulier ], querySelector: () => boeking } } );
    assert.equal( doel, detail ? '#adviesgesprek' : '#aanvragen' );
    assert.ok( opties[0].classList['is-uitgelicht'] );
    for ( aantal of [ '1', '2-3', '4-8', '9+' ] ) {
        for ( tempo of [ 'ja', 'nee' ] ) {
            formulier.kies();
            assert.equal( gesprek, aantal === '2-3' && tempo === 'nee' );
            const soort = tempo === 'ja' || aantal === '1' ? 'coaching' : 'incompany';
            assert.deepEqual( opties.filter( kaart => kaart.classList['is-uitgelicht'] ).map( kaart => kaart.getAttribute() ), [ soort ] );
        }
    }
}
console.log( 'Twee en drie dagen, draaien, advieslink en alle antwoordcombinaties gecontroleerd.' );
