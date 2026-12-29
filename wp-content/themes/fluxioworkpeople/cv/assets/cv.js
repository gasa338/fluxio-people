/**
 * Modul CV (cv/):
 *  - ponavljanje: dodaj / ukloni red (radno mesto, škola, jezik) iz <template data-cv-sablon>,
 *  - iskačući prozor sa celim CV-om na profilu radnika.
 */
( function () {
	'use strict';

	// Ponavljanje.
	document.querySelectorAll( '[data-cv-ponavljanje]' ).forEach( function ( box ) {
		var redovi = box.querySelector( '[data-cv-redovi]' );
		var sablon = box.querySelector( 'template[data-cv-sablon]' );
		var dodaj = box.querySelector( '[data-cv-dodaj]' );
		var max = parseInt( box.getAttribute( 'data-max' ), 10 ) || 20;
		var brojac = Date.now(); // jedinstven indeks za nove redove

		function osvezi() {
			dodaj.hidden = redovi.querySelectorAll( '[data-cv-red]' ).length >= max;
		}

		function dodajRed( fokus ) {
			var tmp = document.createElement( 'div' );
			tmp.innerHTML = sablon.innerHTML.split( '__N__' ).join( String( brojac++ ) );
			var red = tmp.firstElementChild;
			redovi.appendChild( red );
			var prvo = red.querySelector( 'input, select, textarea' );
			if ( fokus && prvo ) {
				prvo.focus();
			}
			osvezi();
		}

		dodaj.addEventListener( 'click', function () {
			dodajRed( true );
		} );

		redovi.addEventListener( 'click', function ( e ) {
			var dugme = e.target.closest( '[data-cv-ukloni]' );
			if ( ! dugme ) {
				return;
			}
			var red = dugme.closest( '[data-cv-red]' );
			var popunjen = Array.prototype.some.call( red.querySelectorAll( 'input, select, textarea' ), function ( el ) {
				return el.value.trim() !== '';
			} );
			if ( popunjen && ! window.confirm( 'Ukloniti ovaj red?' ) ) {
				return;
			}
			red.remove();
			osvezi();
		} );

		// Prazan CV: odmah jedan prazan red da se vidi šta se popunjava.
		if ( ! redovi.querySelector( '[data-cv-red]' ) ) {
			dodajRed( false );
		}
		osvezi();
	} );

	// Koraci: "Dalje" ne pušta dalje dok obavezna polja trenutnog koraka nisu popunjena.
	// Prazan red (npr. nepopunjeno radno mesto) se ne proverava – server ga ionako izbacuje.
	var forma = document.querySelector( '[data-cv-forma]' );
	if ( forma ) {
		// Na mobilnom traka koraka se pomeri do trenutnog koraka.
		var aktivan = forma.querySelector( '[aria-current="step"]' );
		var traka = aktivan ? aktivan.closest( 'nav' ) : null;
		if ( traka ) {
			traka.scrollLeft = aktivan.offsetLeft - ( traka.clientWidth - aktivan.offsetWidth ) / 2;
		}
		var greska = forma.querySelector( '[data-cv-greska]' );
		forma.querySelectorAll( '[data-cv-dalje]' ).forEach( function ( dugme ) {
			dugme.addEventListener( 'click', function ( e ) {
				var sekcija = forma.querySelector( '[data-cv-sekcija]:not([hidden])' );
				if ( ! sekcija ) {
					return;
				}
				var prazna = Array.prototype.filter.call( sekcija.querySelectorAll( '[required]' ), function ( el ) {
					var red = el.closest( '[data-cv-red]' );
					if ( red && ! Array.prototype.some.call( red.querySelectorAll( 'input, select, textarea' ), function ( x ) {
						return x.value.trim() !== '';
					} ) ) {
						return false;
					}
					var nema = el.value.trim() === '';
					el.setAttribute( 'aria-invalid', nema ? 'true' : 'false' );
					return nema;
				} );
				if ( prazna.length ) {
					e.preventDefault();
					if ( greska ) {
						greska.hidden = false;
					}
					prazna[ 0 ].focus();
				}
			} );
		} );
	}

	// Iskačući prozor.
	document.querySelectorAll( '[data-cv-otvori]' ).forEach( function ( dugme ) {
		var dlg = document.getElementById( dugme.getAttribute( 'data-cv-otvori' ) );
		if ( ! dlg || typeof dlg.showModal !== 'function' ) {
			return;
		}
		dugme.addEventListener( 'click', function () {
			dlg.showModal();
		} );
		dlg.addEventListener( 'click', function ( e ) {
			if ( e.target === dlg || e.target.closest( '[data-cv-zatvori]' ) ) {
				dlg.close();
			}
		} );
	} );
	if ( window.location.hash === '#cv' ) {
		var prvi = document.querySelector( '[data-cv-otvori]' );
		if ( prvi ) {
			prvi.click();
		}
	}
} )();
