/* Laat details bedienen door de browser. Alleen naast elkaar delen dagen hun stand. */
( function () {
    'use strict';

    function programma( lijst ) {
        const dagen = Array.from( lijst.querySelectorAll( ':scope > details' ) );
        if ( dagen.length < 2 ) return;

        const koppen = dagen.map( dag => dag.querySelector( ':scope > summary' ) );
        const ochtenden = dagen.map( dag => dag.querySelector( ':scope > .sfp-uitklap__inhoud > .sfp-lijst' ) );
        if ( koppen.includes( null ) || ochtenden.includes( null ) ) return;

        const naast = () => getComputedStyle( lijst ).getPropertyValue( '--sfp-dagen-naast' ).trim() === '1';
        let frame;
        let samen = false;

        function zet( open ) {
            for ( const dag of dagen ) {
                if ( dag.open !== open ) dag.open = open;
            }
        }

        function lijnUit( groep ) {
            const hoogte = Math.max( ...groep.map( el => el.getBoundingClientRect().height ) );
            for ( const el of groep ) el.style.minHeight = hoogte + 'px';
        }

        function meet() {
            frame = null;
            const breed = naast();
            if ( breed && ! samen ) zet( dagen.some( dag => dag.open ) );
            samen = breed;
            for ( const el of [ ...koppen, ...ochtenden ] ) el.style.removeProperty( 'min-height' );
            if ( ! breed ) return;
            lijnUit( koppen );
            if ( dagen.every( dag => dag.open ) ) lijnUit( ochtenden );
        }

        function plan() {
            if ( ! frame ) frame = requestAnimationFrame( meet );
        }

        for ( const dag of dagen ) {
            dag.addEventListener( 'toggle', () => {
                if ( naast() ) zet( dag.open );
                plan();
            } );
        }
        if ( 'ResizeObserver' in window ) {
            new ResizeObserver( plan ).observe( lijst );
        } else {
            window.addEventListener( 'resize', plan );
        }
        if ( document.fonts ) document.fonts.ready.then( plan );
        meet();
    }

    function start() {
        document.querySelectorAll( 'body.sfp-incompany-detail #primary .sfp-uitklap--programma' ).forEach( programma );
    }
    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', start );
    else start();
}() );
