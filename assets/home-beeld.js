/* Het wachtlijstformulier behoudt zijn velden, validatie, meldingen en verzending. */
( () => {
    'use strict';
    function label() {
        const field = document.querySelector( 'body.sfp-home-v2.sfp-home-fl .sfp-kolommen--tekst-boek .is-style-sfp-wachtlijst #srfm-form-2937 input.srfm-input-email[type=email]' );
        if ( ! field || ! field.id || field.labels?.length || ! field.placeholder.trim() ) return;
        const name = document.createElement( 'label' );
        name.className = 'sfp-home-veldnaam';
        name.htmlFor = field.id;
        name.textContent = field.placeholder.trim();
        field.before( name );
    }
    if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', label, { once: true } );
    else label();
} )();
