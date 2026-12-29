/**
 * Smena – planer (modul planer/).
 *
 *  - Radnik (Moj raspored): kalendar 30 dana; klik na dan otvara iskačući prozor
 *    (dostupnost tog dana, smene tog dana, privatne smene). Izmene idu preko REST-a bez ponovnog učitavanja.
 *  - Lokal (Moje smene): kalendar oglasa sa brojem potvrđenih radnika.
 *
 * BEZBEDNOST: tekst se upisuje isključivo kroz textContent.
 */
( function () {
	'use strict';

	var cfg = window.smenaPlaner || {};

	function el( tag, klase, tekst ) {
		var e = document.createElement( tag );
		if ( klase ) {
			e.className = klase;
		}
		if ( undefined !== tekst && null !== tekst ) {
			e.textContent = tekst;
		}
		return e;
	}

	function zahtev( putanja, podaci ) {
		var p = new URLSearchParams();
		Object.keys( podaci || {} ).forEach( function ( k ) {
			p.set( k, podaci[ k ] );
		} );
		return fetch( cfg.api + putanja, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce, 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: p.toString(),
		} ).then( function ( odg ) {
			return odg.json().then( function ( d ) {
				if ( ! odg.ok ) {
					throw new Error( d && d.message ? d.message : 'Došlo je do greške. Pokušaj ponovo.' );
				}
				return d;
			} );
		} );
	}

	/* =====================================================================
	 * RADNIK – Moj raspored
	 * ================================================================== */
	var izvor = document.getElementById( 'planer-podaci' );
	var mreza = document.querySelector( '[data-planer-mreza]' );
	if ( izvor && mreza ) {
		var st = JSON.parse( izvor.textContent );
		var dialog = document.querySelector( '[data-planer-dialog]' );
		var dialogUob = document.querySelector( '[data-planer-dialog-uobicajeno]' );
		var porukaEl = document.querySelector( '[data-planer-poruka]' );
		var greskaEl = dialog.querySelector( '[data-dan-greska]' );
		var otvoren = null; // datum otvorenog dana
		var nedelje = [ 'sve nedelje', 'sve ponedeljke', 'sve utorke', 'sve srede', 'sve četvrtke', 'sve petke', 'sve subote' ];

		var poruka = function ( tekst ) {
			if ( ! porukaEl ) {
				return;
			}
			porukaEl.textContent = tekst || '';
			porukaEl.classList.toggle( 'hidden', ! tekst );
			window.clearTimeout( poruka.t );
			poruka.t = window.setTimeout( function () {
				porukaEl.classList.add( 'hidden' );
			}, 5000 );
		};
		var greska = function ( tekst ) {
			greskaEl.textContent = tekst || '';
			greskaEl.classList.toggle( 'hidden', ! tekst );
		};
		var dan = function ( datum ) {
			return st.dani.filter( function ( d ) {
				return d.datum === datum;
			} )[ 0 ];
		};

		/* ---------- Mreža ---------- */
		var crtaj = function () {
			mreza.textContent = '';
			st.dani.forEach( function ( d, i ) {
				var celija;
				if ( ! d.u_periodu ) {
					celija = el( 'div', 'smena-kal-dan is-van' );
				} else {
					celija = el( 'button', 'smena-kal-dan' + ( d.termin ? ' is-slobodan' : '' ) + ( d.danas ? ' is-danas' : '' ) );
					celija.type = 'button';
					var opis = d.kratko + ( d.termin ? ', slobodan ' + d.termin.tekst : '' ) + ( d.smene.length ? ', smena: ' + d.smene.length : '' ) + ( d.privatne.length ? ', privatna smena: ' + d.privatne.length : '' );
					celija.setAttribute( 'aria-label', opis );
					celija.addEventListener( 'click', function () {
						otvori( d.datum );
					} );
				}
				var vrh = el( 'span', 'flex items-baseline justify-between gap-1 text-xs font-bold sm:text-sm' );
				vrh.appendChild( el( 'span', 'smena-kal-broj', String( d.broj ) ) );
				if ( 0 === i || 1 === d.broj ) {
					vrh.appendChild( el( 'span', 'text-[10px] font-semibold text-muted-foreground', d.mesec ) );
				}
				celija.appendChild( vrh );
				if ( d.u_periodu && d.termin ) {
					celija.appendChild( el( 'span', 'truncate text-[10px] font-semibold text-primary sm:text-xs', d.termin.tekst.replace( ' h', '' ) ) );
				}
				( d.smene || [] ).forEach( function ( s ) {
					celija.appendChild( el( 'span', 'smena-kal-oznaka bg-primary text-primary-foreground', s.vreme.replace( ' h', '' ) + ' ' + s.lokal ) );
				} );
				( d.privatne || [] ).forEach( function ( p ) {
					celija.appendChild( el( 'span', 'smena-kal-oznaka bg-warning text-warning-foreground', p.vreme.replace( ' h', '' ) + ' ' + p.naziv ) );
				} );
				mreza.appendChild( celija );
			} );
			var u = document.querySelector( '[data-planer-uobicajeno-tekst]' );
			if ( u ) {
				u.textContent = st.uobicajeno.od || st.uobicajeno.do ? ( st.uobicajeno.od || '00:00' ) + '–' + ( st.uobicajeno.do || '24:00' ) : 'nije upisano';
			}
		};

		/* ---------- Iskačući prozor dana ---------- */
		var popuniDan = function () {
			var d = dan( otvoren );
			if ( ! d ) {
				return;
			}
			dialog.querySelector( '[data-dan-naslov]' ).textContent = d.naslov;

			// Smene tog dana (sa Smene).
			var smene = dialog.querySelector( '[data-dan-smene]' );
			smene.textContent = '';
			d.smene.forEach( function ( s ) {
				var k = el( 'div', 'rounded-2xl bg-primary p-4 text-primary-foreground' );
				k.appendChild( el( 'p', 'text-xs font-bold uppercase opacity-80', 'Dogovorena smena' ) );
				k.appendChild( el( 'p', 'font-display text-lg font-bold', s.lokal ) );
				k.appendChild( el( 'p', 'text-sm', s.smena + ' · ' + s.vreme + ' · ' + s.cena ) );
				var linkovi = el( 'p', 'mt-2 flex gap-4 text-sm font-bold' );
				var a1 = el( 'a', 'text-primary-foreground underline underline-offset-4', 'Čet sa lokalom' );
				a1.href = s.chat;
				var a2 = el( 'a', 'text-primary-foreground underline underline-offset-4', 'Oglas' );
				a2.href = s.url;
				linkovi.appendChild( a1 );
				linkovi.appendChild( a2 );
				k.appendChild( linkovi );
				smene.appendChild( k );
			} );

			// Dostupnost.
			var forma = dialog.querySelector( '[data-dan-dostupnost]' );
			forma.slobodan.checked = !! d.termin;
			forma.od.value = d.termin ? d.termin.od : '';
			forma.do.value = d.termin ? d.termin.do : '';
			forma.od.placeholder = st.uobicajeno.od || '';
			forma.do.placeholder = st.uobicajeno.do || '';
			forma.ponovi.checked = false;
			dialog.querySelector( '[data-dan-ime-nedelje]' ).textContent = nedelje[ new Date( d.datum + 'T12:00:00' ).getDay() ];
			dialog.querySelector( '[data-dan-vreme]' ).classList.toggle( 'opacity-50', ! forma.slobodan.checked );

			// Privatne smene.
			var lista = dialog.querySelector( '[data-dan-privatne]' );
			lista.textContent = '';
			d.privatne.forEach( function ( p ) {
				var red = el( 'div', 'flex items-center justify-between gap-3 rounded-2xl bg-warning p-3 text-warning-foreground' );
				var tekst = el( 'div', 'min-w-0' );
				tekst.appendChild( el( 'p', 'truncate font-bold', p.naziv ) );
				tekst.appendChild( el( 'p', 'text-sm', p.vreme + ( p.napomena ? ' · ' + p.napomena : '' ) ) );
				var obrisi = el( 'button', 'smena-link shrink-0 text-warning-foreground', 'Obriši' );
				obrisi.type = 'button';
				obrisi.addEventListener( 'click', function () {
					if ( window.confirm( 'Obrisati smenu „' + p.naziv + '"?' ) ) {
						posalji( '/privatna-obrisi', { id: p.id }, false );
					}
				} );
				red.appendChild( tekst );
				red.appendChild( obrisi );
				lista.appendChild( red );
			} );
			dialog.querySelector( '[data-dan-privatna-forma]' ).classList.toggle( 'hidden', ! st.plus );
			dialog.querySelector( '[data-dan-plus-ponuda]' ).classList.toggle( 'hidden', !! st.plus );
		};

		var otvori = function ( datum ) {
			otvoren = datum;
			greska( '' );
			popuniDan();
			dialog.showModal();
		};

		var posalji = function ( putanja, podaci, zatvori ) {
			greska( '' );
			return zahtev( putanja, podaci )
				.then( function ( d ) {
					st.dani = d.dani;
					st.plus = d.plus;
					st.uobicajeno = d.uobicajeno;
					crtaj();
					if ( zatvori ) {
						dialog.close();
						dialogUob.close();
					} else if ( dialog.open ) {
						popuniDan();
					}
					poruka( d.poruka );
					if ( ! zatvori && d.poruka && 0 === d.poruka.indexOf( 'Pažnja' ) ) {
						greska( d.poruka );
					}
					return d;
				} )
				.catch( function ( e ) {
					greska( e.message );
					if ( ! dialog.open ) {
						poruka( e.message );
					}
					throw e;
				} );
		};

		var formaDan = dialog.querySelector( '[data-dan-dostupnost]' );
		formaDan.slobodan.addEventListener( 'change', function () {
			dialog.querySelector( '[data-dan-vreme]' ).classList.toggle( 'opacity-50', ! formaDan.slobodan.checked );
		} );
		formaDan.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			posalji(
				'/dan',
				{
					datum: otvoren,
					slobodan: formaDan.slobodan.checked ? 1 : 0,
					od: formaDan.od.value,
					do: formaDan.do.value,
					ponovi: formaDan.ponovi.checked ? 1 : 0,
				},
				true
			).catch( function () {} );
		} );

		var formaPrivatna = dialog.querySelector( '[data-dan-privatna-forma]' );
		formaPrivatna.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			posalji(
				'/privatna',
				{ datum: otvoren, naziv: formaPrivatna.naziv.value, od: formaPrivatna.od.value, do: formaPrivatna.do.value, napomena: formaPrivatna.napomena.value },
				false
			)
				.then( function () {
					formaPrivatna.reset();
				} )
				.catch( function () {} );
		} );

		dialog.querySelectorAll( '[data-zatvori-dialog]' ).forEach( function ( a ) {
			a.addEventListener( 'click', function () {
				dialog.close();
			} );
		} );

		// Uobičajeno vreme.
		var dugmeUob = document.querySelector( '[data-planer-uobicajeno]' );
		var formaUob = dialogUob.querySelector( '[data-uobicajeno-forma]' );
		dugmeUob.addEventListener( 'click', function () {
			formaUob.od.value = st.uobicajeno.od || '';
			formaUob.do.value = st.uobicajeno.do || '';
			dialogUob.showModal();
		} );
		formaUob.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			posalji( '/uobicajeno', { od: formaUob.od.value, do: formaUob.do.value }, true ).catch( function () {} );
		} );

		// Klik na pozadinu zatvara prozor.
		[ dialog, dialogUob ].forEach( function ( d ) {
			d.addEventListener( 'click', function ( e ) {
				if ( e.target === d ) {
					d.close();
				}
			} );
		} );

		crtaj();

		// Link na dan: …/raspored/#dan-2026-12-15 otvara taj dan (npr. iz imejla).
		var hes = /^#dan-(\d{4}-\d{2}-\d{2})$/.exec( window.location.hash );
		if ( hes && dan( hes[1] ) && dan( hes[1] ).u_periodu ) {
			otvori( hes[1] );
		}
	}

	/* =====================================================================
	 * LOKAL – kalendar smena (Moje smene)
	 * ================================================================== */
	var izvorLokal = document.getElementById( 'planer-lokal-podaci' );
	var mrezaLokal = document.querySelector( '[data-planer-lokal-mreza]' );
	if ( izvorLokal && mrezaLokal ) {
		JSON.parse( izvorLokal.textContent ).forEach( function ( d, i ) {
			var celija = el( 'div', 'smena-kal-dan' + ( d.u_periodu ? '' : ' is-van' ) + ( d.danas ? ' is-danas' : '' ) );
			var vrh = el( 'span', 'flex items-baseline justify-between gap-1 text-xs font-bold sm:text-sm' );
			vrh.appendChild( el( 'span', 'smena-kal-broj', String( d.broj ) ) );
			if ( 0 === i || 1 === d.broj ) {
				vrh.appendChild( el( 'span', 'text-[10px] font-semibold text-muted-foreground', d.mesec ) );
			}
			celija.appendChild( vrh );
			( d.oglasi || [] ).forEach( function ( o ) {
				var pun = o.potvrdjeno >= o.trazeno;
				var a = el( 'a', 'smena-kal-oznaka no-underline ' + ( pun ? 'bg-primary text-primary-foreground' : ( o.potvrdjeno ? 'bg-secondary text-secondary-foreground' : 'bg-warning text-warning-foreground' ) ), o.vreme.replace( ' h', '' ) + ' · ' + o.potvrdjeno + '/' + o.trazeno );
				a.href = o.url;
				a.title = o.smena + ' – ' + o.vreme + ' – potvrđeno ' + o.potvrdjeno + '/' + o.trazeno + ( o.radnici.length ? ': ' + o.radnici.join( ', ' ) : '' ) + ( o.nacrt ? ' (nacrt)' : '' );
				celija.appendChild( a );
			} );
			mrezaLokal.appendChild( celija );
		} );
	}
} )();
