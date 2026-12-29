/**
 * Smena – čet uživo (stranica Poruke).
 *
 *  - šalje i prima poruke preko REST API-ja (smena/v1/chat) sa X-WP-Nonce;
 *  - proverava nove poruke na 3 s dok je kartica otvorena (na 15 s kad nije u fokusu);
 *  - pregovor: Prihvatam smenu / Odbijam / Predloži cenu;
 *  - online status druge strane i oznaka "Viđeno";
 *  - brza pitanja: klik upisuje pitanje u polje za poruku (može da se izmeni pre slanja).
 *
 * BEZBEDNOST: tekst poruka se ubacuje ISKLJUČIVO kroz textContent – nikad kao HTML.
 */
// Sanduče: pretraga i filteri (Sve / Nepročitane / O smeni) – radi i kad razgovor nije otvoren.
( function () {
	'use strict';
	var sanduce = document.querySelector( '[data-sanduce]' );
	if ( ! sanduce ) {
		return;
	}
	var pretraga = sanduce.querySelector( '[data-sanduce-pretraga]' );
	var filter = 'sve';
	function osvezi() {
		var q = pretraga ? pretraga.value.trim().toLowerCase() : '';
		var vidljivih = 0;
		sanduce.querySelectorAll( '[data-razgovor]' ).forEach( function ( a ) {
			var ok = ( ! q || a.getAttribute( 'data-trazi' ).indexOf( q ) !== -1 )
				&& ( 'sve' === filter || ( 'neprocitano' === filter && '1' === a.dataset.neprocitano ) || ( 'smena' === filter && '1' === a.dataset.smena ) );
			a.hidden = ! ok;
			vidljivih += ok ? 1 : 0;
		} );
		var prazno = sanduce.querySelector( '[data-sanduce-prazno]' );
		if ( prazno ) {
			prazno.classList.toggle( 'hidden', vidljivih > 0 );
		}
	}
	if ( pretraga ) {
		pretraga.addEventListener( 'input', osvezi );
	}
	sanduce.querySelectorAll( '[data-sanduce-filter]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			filter = b.getAttribute( 'data-sanduce-filter' );
			sanduce.querySelectorAll( '[data-sanduce-filter]' ).forEach( function ( x ) {
				x.classList.toggle( 'is-active', x === b );
			} );
			osvezi();
		} );
	} );
} )();

( function () {
	'use strict';

	var cfg = window.smenaChat;
	var root = document.querySelector( '[data-smena-chat]' );
	if ( ! cfg || ! root ) {
		return;
	}

	var st = {
		r: parseInt( root.dataset.r, 10 ) || 0,
		sa: parseInt( root.dataset.sa, 10 ) || 0,
		oglas: parseInt( root.dataset.oglas, 10 ) || 0,
		posle: parseInt( root.dataset.posle, 10 ) || 0,
		uloga: root.dataset.uloga,
		druga: root.dataset.druga,
		zauzet: false,
		tajmer: null,
		mojaPoslednja: 0,
	};

	var lista = root.querySelector( '[data-poruke]' );
	var forma = root.querySelector( '[data-pisanje]' );
	var polje = forma ? forma.querySelector( 'textarea' ) : null;
	var greska = forma ? forma.querySelector( '[data-greska]' ) : null;
	var pregovor = root.querySelector( '[data-pregovor]' );

	/* ---------------- API ---------------- */

	function parametri( dodatno ) {
		var p = new URLSearchParams();
		if ( st.r ) {
			p.set( 'r', st.r );
		} else {
			p.set( 'sa', st.sa );
			p.set( 'oglas_id', st.oglas );
		}
		p.set( 'posle', st.posle );
		Object.keys( dodatno || {} ).forEach( function ( k ) {
			p.set( k, dodatno[ k ] );
		} );
		return p;
	}

	function zahtev( metod, putanja, dodatno ) {
		var p = parametri( dodatno );
		var url = cfg.api + putanja + ( 'GET' === metod ? '?' + p.toString() : '' );
		return fetch( url, {
			method: metod,
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce, 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: 'GET' === metod ? undefined : p.toString(),
		} ).then( function ( odg ) {
			return odg.json().then( function ( podaci ) {
				if ( ! odg.ok ) {
					throw new Error( podaci && podaci.message ? podaci.message : 'Došlo je do greške. Pokušaj ponovo.' );
				}
				return podaci;
			} );
		} );
	}

	/* ---------------- Prikaz poruka (samo textContent) ---------------- */

	function el( tag, klase, tekst ) {
		var e = document.createElement( tag );
		if ( klase ) {
			e.className = klase;
		}
		if ( undefined !== tekst ) {
			e.textContent = tekst;
		}
		return e;
	}

	// Isti izgled kao $smena_poruka_html u chat/views/poruke.php.
	var bojeDogadjaja = {
		cena: 'bg-accent text-accent-foreground',
		prihvatio: 'bg-accent text-accent-foreground',
		potvrdjeno: 'bg-brand text-white',
		odbio: 'bg-warning text-warning-foreground',
	};

	function poruka( m ) {
		var red;
		if ( 'tekst' !== m.tip ) {
			red = el( 'div', 'flex justify-center py-1' );
			var p = el( 'p', 'max-w-[90%] rounded-full px-4 py-1.5 text-center text-xs font-semibold ' + ( bojeDogadjaja[ m.tip ] || 'bg-muted text-muted-foreground' ), m.tekst + ' ' );
			p.appendChild( el( 'span', 'opacity-70', '· ' + m.vreme ) );
			red.appendChild( p );
		} else {
			var moja = m.od === st.uloga;
			red = el( 'div', 'smena-poruka' + ( moja ? ' is-moja' : '' ) );
			red.dataset.od = m.od;
			var b = el( 'div', 'smena-oblacic' );
			b.appendChild( el( 'span', 'whitespace-pre-line break-words', m.tekst ) );
			b.appendChild( el( 'span', 'smena-oblacic-vreme', m.vreme ) );
			red.appendChild( b );
		}
		red.dataset.id = m.id;
		red.dataset.dan = m.dan;
		return red;
	}

	// Razdelnik dana ("Pet, 11. dec") kad se dan promeni.
	function razdelnik( dan ) {
		var r = el( 'div', 'smena-dan-razdelnik' );
		r.dataset.razdelnik = dan;
		r.appendChild( el( 'span', '', dan ) );
		return r;
	}

	function naDnu() {
		return lista.scrollHeight - lista.scrollTop - lista.clientHeight < 80;
	}

	function skrolujDole() {
		lista.scrollTop = lista.scrollHeight;
	}

	function dodaj( poruke, uvekDole ) {
		if ( ! poruke || ! poruke.length ) {
			return;
		}
		var bioDole = naDnu();
		var prazno = lista.querySelector( '[data-prazno]' );
		if ( prazno ) {
			prazno.remove();
		}
		poruke.forEach( function ( m ) {
			if ( lista.querySelector( '[data-id="' + m.id + '"]' ) ) {
				return;
			}
			var poslednji = lista.querySelectorAll( '[data-dan]' );
			var dan = poslednji.length ? poslednji[ poslednji.length - 1 ].dataset.dan : '';
			if ( m.dan && m.dan !== dan ) {
				lista.appendChild( razdelnik( m.dan ) );
			}
			lista.appendChild( poruka( m ) );
			st.posle = Math.max( st.posle, m.id );
		} );
		if ( uvekDole || bioDole ) {
			skrolujDole();
		}
	}

	/* ---------------- Stanje (online, viđeno, pregovor) ---------------- */

	function stanje( s ) {
		if ( ! s ) {
			return;
		}
		var online = root.querySelector( '[data-online]' );
		var tacka = root.querySelector( '[data-online-tacka]' );
		if ( online ) {
			online.textContent = s.druga_status;
		}
		if ( tacka ) {
			tacka.className = 'inline-block size-2 shrink-0 rounded-full ' + ( s.druga_online ? 'bg-online' : 'bg-border' );
		}

		// "Viđeno" ispod moje poslednje poruke.
		var moje = lista.querySelectorAll( '[data-od="' + st.uloga + '"]' );
		var vidjeno = root.querySelector( '[data-vidjeno]' );
		if ( vidjeno ) {
			var poslednja = moje.length ? parseInt( moje[ moje.length - 1 ].dataset.id, 10 ) : 0;
			vidjeno.classList.toggle( 'hidden', ! poslednja || s.procitao_druga < poslednja );
		}

		if ( ! pregovor || ! s.ima_oglas ) {
			return;
		}
		var postavi = function ( sel, tekst ) {
			var e = pregovor.querySelector( sel );
			if ( e ) {
				e.textContent = tekst;
			}
		};
		postavi( '[data-cena]', s.cena_tekst );
		postavi( '[data-mesta]', String( s.mesta_slobodno ) );
		postavi( '[data-status-tekst]', s.status_tekst );
		var akcije = pregovor.querySelector( '[data-akcije]' );
		var cenaForma = pregovor.querySelector( '[data-cena-forma]' );
		if ( akcije ) {
			akcije.classList.toggle( 'hidden', ! s.moze_pregovor );
			var prihvati = akcije.querySelector( '[data-akcija="prihvati"]' );
			prihvati.disabled = !! s.moja_potvrda;
			prihvati.textContent = s.moja_potvrda ? 'Prihvaćeno ✓' : 'Prihvatam smenu';
		}
		if ( cenaForma ) {
			cenaForma.classList.toggle( 'hidden', ! s.moze_pregovor );
		}
	}

	function primeni( d, uvekDole ) {
		if ( d.r && ! st.r ) {
			// Prva poruka je napravila razgovor – adresa postaje ?r=ID.
			st.r = d.r;
			root.dataset.r = d.r;
			if ( window.history && window.history.replaceState ) {
				var url = new URL( window.location.href );
				url.search = '?r=' + d.r;
				window.history.replaceState( null, '', url.toString() );
			}
		}
		dodaj( d.poruke, uvekDole );
		stanje( d.stanje );
	}

	function prikaziGresku( poruka ) {
		if ( greska ) {
			greska.textContent = poruka;
			greska.classList.toggle( 'hidden', ! poruka );
		} else if ( poruka ) {
			window.alert( poruka );
		}
	}

	/* ---------------- Osvežavanje ---------------- */

	function zakazi() {
		window.clearTimeout( st.tajmer );
		st.tajmer = window.setTimeout( osvezi, document.hidden ? 15000 : cfg.interval );
	}

	function osvezi() {
		if ( ! st.r || st.zauzet ) {
			zakazi();
			return;
		}
		st.zauzet = true;
		zahtev( 'GET', '' )
			.then( function ( d ) {
				primeni( d, false );
			} )
			.catch( function () {} )
			.then( function () {
				st.zauzet = false;
				zakazi();
			} );
	}

	document.addEventListener( 'visibilitychange', function () {
		if ( ! document.hidden ) {
			osvezi();
		}
	} );

	/* ---------------- Slanje poruke ---------------- */

	if ( forma && polje ) {
		var rast = function () {
			polje.style.height = 'auto';
			polje.style.height = polje.scrollHeight + 'px';
		};
		polje.addEventListener( 'input', rast );
		polje.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key && ! e.shiftKey ) {
				e.preventDefault();
				forma.requestSubmit ? forma.requestSubmit() : forma.dispatchEvent( new Event( 'submit', { cancelable: true } ) );
			}
		} );
		// Brza pitanja (chat/inc/pitanja.php) – upiši u polje, ne šalji odmah.
		forma.querySelectorAll( '[data-pitanje]' ).forEach( function ( dugme ) {
			dugme.addEventListener( 'click', function () {
				var pitanje = dugme.dataset.pitanje || '';
				// Šablon (lista u više redova) ide u novi red; pitanje se nastavlja u istom redu.
				polje.value = polje.value.trim() ? polje.value.trim() + ( pitanje.indexOf( '\n' ) > -1 ? '\n\n' : ' ' ) + pitanje : pitanje;
				rast();
				polje.focus();
				polje.setSelectionRange( polje.value.length, polje.value.length );
			} );
		} );

		forma.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var tekst = polje.value.trim();
			if ( ! tekst || st.saljem ) {
				return;
			}
			if ( tekst.length > cfg.max ) {
				prikaziGresku( 'Poruka je duža od ' + cfg.max + ' znakova.' );
				return;
			}
			st.saljem = true;
			prikaziGresku( '' );
			zahtev( 'POST', '/poruka', { tekst: tekst } )
				.then( function ( d ) {
					polje.value = '';
					rast();
					primeni( d, true );
				} )
				.catch( function ( err ) {
					prikaziGresku( err.message );
				} )
				.then( function () {
					st.saljem = false;
					polje.focus();
				} );
		} );
	}

	/* ---------------- Pregovor ---------------- */

	function pregovaraj( akcija, iznos ) {
		prikaziGresku( '' );
		return zahtev( 'POST', '/pregovor', { akcija: akcija, iznos: iznos || 0 } )
			.then( function ( d ) {
				primeni( d, true );
			} )
			.catch( function ( err ) {
				prikaziGresku( err.message );
			} );
	}

	if ( pregovor ) {
		pregovor.querySelectorAll( '[data-akcija]' ).forEach( function ( dugme ) {
			dugme.addEventListener( 'click', function () {
				var akcija = dugme.dataset.akcija;
				var cena = pregovor.querySelector( '[data-cena]' );
				var pitanje = 'odbij' === akcija
					? 'Sigurno odbijaš ovu smenu? Pregovor se završava (bez penala).'
					: 'Prihvataš smenu uz cenu ' + ( cena ? cena.textContent : '' ) + '?';
				if ( window.confirm( pitanje ) ) {
					dugme.disabled = true;
					pregovaraj( akcija ).then( function () {
						if ( 'odbij' === akcija ) {
							dugme.disabled = false;
						}
					} );
				}
			} );
		} );
		var cenaForma = pregovor.querySelector( '[data-cena-forma]' );
		if ( cenaForma ) {
			cenaForma.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				var iznos = parseInt( cenaForma.iznos.value, 10 );
				if ( ! iznos || iznos < 1 ) {
					prikaziGresku( 'Upiši cenu u dinarima.' );
					return;
				}
				pregovaraj( 'cena', iznos ).then( function () {
					cenaForma.iznos.value = '';
				} );
			} );
		}
	}

	skrolujDole();
	zakazi();
} )();
