/**
 * Smena – mali JS bez zavisnosti.
 *
 * 1. Filteri berze se šalju automatski kad se promeni izbor.
 * 2. "Svi filteri" su otvoreni na desktopu.
 * Čet je u assets/js/chat.js.
 */
( function () {
	'use strict';

	// 1. Automatsko slanje filtera (osim polja za grad – ono se šalje na Enter).
	document.querySelectorAll( 'form[data-autosubmit]' ).forEach( function ( form ) {
		form.addEventListener( 'change', function ( e ) {
			if ( e.target.name !== 'grad' ) {
				form.submit();
			}
		} );
	} );

	// 2. Filteri otvoreni na desktopu.
	if ( window.matchMedia( '(min-width: 1024px)' ).matches ) {
		document.querySelectorAll( 'details[data-desktop-open]' ).forEach( function ( d ) {
			d.open = true;
		} );
	}

	// 2b. Mobilni meni: zatvori klikom van menija ili tasterom Esc.
	document.addEventListener( 'click', function ( e ) {
		document.querySelectorAll( 'details.smena-meni[open]' ).forEach( function ( d ) {
			if ( ! d.contains( e.target ) ) {
				d.open = false;
			}
		} );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			document.querySelectorAll( 'details.smena-meni[open]' ).forEach( function ( d ) {
				d.open = false;
			} );
		}
	} );

	// 2c. Dostupnost radnika: označen dan → prikaži red sa vremenom od–do (popunjen uobičajenim vremenom).
	document.querySelectorAll( '[data-termini]' ).forEach( function ( box ) {
		var forma = box.closest( 'form' );
		var uobicajeno = function ( ime ) {
			var el = forma ? forma.querySelector( '[name="smena[' + ime + ']"]' ) : null;
			return el ? el.value : '';
		};
		var vremena = function ( dan ) {
			var red = box.querySelector( '[data-red="' + dan + '"]' );
			return red ? red.querySelectorAll( 'input[type="time"]' ) : [];
		};
		box.querySelectorAll( 'input[data-dan]' ).forEach( function ( cb ) {
			cb.addEventListener( 'change', function () {
				var red = box.querySelector( '[data-red="' + cb.dataset.dan + '"]' );
				if ( ! red ) {
					return;
				}
				red.classList.toggle( 'hidden', ! cb.checked );
				var t = vremena( cb.dataset.dan );
				if ( cb.checked && t.length === 2 && ! t[0].value && ! t[1].value ) {
					t[0].value = uobicajeno( 'sati_od' );
					t[1].value = uobicajeno( 'sati_do' );
				}
			} );
		} );
		var dugme = box.querySelector( '[data-termini-primeni]' );
		if ( dugme ) {
			dugme.addEventListener( 'click', function () {
				box.querySelectorAll( 'input[data-dan]:checked' ).forEach( function ( cb ) {
					var t = vremena( cb.dataset.dan );
					if ( t.length === 2 ) {
						t[0].value = uobicajeno( 'sati_od' );
						t[1].value = uobicajeno( 'sati_do' );
					}
				} );
			} );
		}
	} );

	// 2d. Specijalnosti zavise od zanimanja: barmen vidi samo "Šank i bar", kuvar samo "Kuhinja"…
	document.querySelectorAll( '[data-zavisi]' ).forEach( function ( box ) {
		var forma = box.closest( 'form' );
		var ime = box.dataset.zavisi;
		var mapa = JSON.parse( box.dataset.mapa || '{}' );
		var izbori = forma ? forma.querySelectorAll( 'input[name="smena[' + ime + '][]"]' ) : [];
		var osvezi = function () {
			var grupe = {};
			Array.prototype.forEach.call( izbori, function ( i ) {
				if ( i.checked ) {
					( mapa[ i.value ] || [] ).forEach( function ( g ) {
						grupe[ g ] = true;
					} );
				}
			} );
			var ima = false;
			box.querySelectorAll( '[data-grupa]' ).forEach( function ( g ) {
				var vidljiva = !! grupe[ g.dataset.grupa ];
				g.hidden = ! vidljiva;
				ima = ima || vidljiva;
			} );
			var prazno = box.querySelector( '[data-zavisi-prazno]' );
			if ( prazno ) {
				prazno.hidden = ima;
			}
		};
		Array.prototype.forEach.call( izbori, function ( i ) {
			i.addEventListener( 'change', osvezi );
		} );
		osvezi();
	} );

	// 3–4. Čet (polje za poruku, osvežavanje) je u assets/js/chat.js – učitava se samo na stranici Poruke.

	// 3. Fioke sleva (filteri na mobilnom, meni kontrolne table, novo obaveštenje):
	//    [data-fioka-otvori="id"] otvara, [data-fioka-zatvori] / pozadina / Esc zatvara. Ulazi sa fade efektom.
	function fioka( el, otvori ) {
		var pozadina = document.querySelector( '[data-fioka-pozadina="' + el.id + '"]' );
		el.classList.toggle( 'is-open', otvori );
		if ( pozadina ) {
			pozadina.classList.toggle( 'is-open', otvori );
		}
		document.documentElement.style.overflow = otvori ? 'hidden' : '';
		document.querySelectorAll( '[data-fioka-otvori="' + el.id + '"]' ).forEach( function ( b ) {
			b.setAttribute( 'aria-expanded', otvori ? 'true' : 'false' );
		} );
		if ( otvori ) {
			var prvo = el.querySelector( 'input, select, button, a' );
			if ( prvo ) {
				setTimeout( function () {
					prvo.focus( { preventScroll: true } );
				}, 50 );
			}
		}
	}
	document.addEventListener( 'click', function ( e ) {
		var otvori = e.target.closest( '[data-fioka-otvori]' );
		if ( otvori ) {
			var el = document.getElementById( otvori.getAttribute( 'data-fioka-otvori' ) );
			if ( el ) {
				e.preventDefault();
				fioka( el, true );
			}
			return;
		}
		var zatvori = e.target.closest( '[data-fioka-zatvori]' );
		if ( zatvori && zatvori.closest( '[data-fioka]' ) ) {
			fioka( zatvori.closest( '[data-fioka]' ), false );
			return;
		}
		var poz = e.target.closest( '[data-fioka-pozadina]' );
		if ( poz ) {
			var f = document.getElementById( poz.getAttribute( 'data-fioka-pozadina' ) );
			if ( f ) {
				fioka( f, false );
			}
		}
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			document.querySelectorAll( '[data-fioka].is-open' ).forEach( function ( f ) {
				fioka( f, false );
			} );
		}
	} );

	// 4a. Prikaz grid/lista: zapamti izbor (kolačić 1 godina) – važi za sve liste.
	document.querySelectorAll( '[data-prikaz]' ).forEach( function ( a ) {
		a.addEventListener( 'click', function () {
			document.cookie = 'smena_prikaz=' + a.getAttribute( 'data-prikaz' ) + ';path=/;max-age=31536000;SameSite=Lax';
		} );
	} );

	// 5. "Prikaži još": dugme se pokaže samo ako je tekst stvarno skraćen (mobilni).
	document.querySelectorAll( '[data-skrati]' ).forEach( function ( box ) {
		var dugme = box.nextElementSibling;
		if ( ! dugme || ! dugme.hasAttribute( 'data-skrati-dugme' ) ) {
			return;
		}
		dugme.hidden = box.scrollHeight <= box.clientHeight + 4;
		dugme.addEventListener( 'click', function () {
			var otvoreno = box.classList.toggle( 'is-otvoreno' );
			dugme.textContent = otvoreno ? 'Prikaži manje' : 'Prikaži još';
			dugme.setAttribute( 'aria-expanded', otvoreno ? 'true' : 'false' );
		} );
	} );

	// 6. Slajder: strelice levo/desno pomeraju za jednu karticu.
	document.querySelectorAll( '[data-slajder-dugme]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var s = document.getElementById( b.getAttribute( 'aria-controls' ) );
			if ( s && s.firstElementChild ) {
				s.scrollBy( { left: ( 'nazad' === b.getAttribute( 'data-slajder-dugme' ) ? -1 : 1 ) * ( s.firstElementChild.offsetWidth + 16 ), behavior: 'smooth' } );
			}
		} );
	} );

	// 4. Sortiranje u berzi: promena odmah šalje formu.
	document.querySelectorAll( 'select[data-sort]' ).forEach( function ( s ) {
		s.addEventListener( 'change', function () {
			s.form.submit();
		} );
	} );

	// 5. Brza pretraga u hero delu: izabrano se ispisuje u polju, otvoren je samo jedan panel, klik van zatvara.
	var heroPolja = document.querySelectorAll( '[data-hero-polje]' );
	heroPolja.forEach( function ( polje ) {
		var tekst = polje.querySelector( '[data-hero-tekst]' );
		polje.addEventListener( 'toggle', function () {
			if ( polje.open ) {
				heroPolja.forEach( function ( drugo ) {
					if ( drugo !== polje ) {
						drugo.open = false;
					}
				} );
			}
		} );
		polje.addEventListener( 'change', function () {
			var nazivi = [];
			polje.querySelectorAll( 'input:checked' ).forEach( function ( i ) {
				nazivi.push( i.getAttribute( 'data-naziv' ) );
			} );
			tekst.textContent = nazivi.length ? ( nazivi.length > 2 ? nazivi[ 0 ] + ', ' + nazivi[ 1 ] + ' +' + ( nazivi.length - 2 ) : nazivi.join( ', ' ) ) : tekst.getAttribute( 'data-prazno' );
			tekst.classList.toggle( 'is-izabrano', nazivi.length > 0 );
		} );
	} );
	document.addEventListener( 'click', function ( e ) {
		heroPolja.forEach( function ( polje ) {
			if ( polje.open && ! polje.contains( e.target ) ) {
				polje.open = false;
			}
		} );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			heroPolja.forEach( function ( polje ) {
				polje.open = false;
			} );
		}
	} );

	// 6. Izbor datuma: polje → iskačući kalendar (više dana), "Očisti", "Primeni" (template-parts/datum-izbor.php).
	document.querySelectorAll( '[data-datum-izbor]' ).forEach( function ( box ) {
		var dialog = box.querySelector( '[data-datum-dialog]' );
		var inputi = box.querySelector( '[data-datum-inputi]' );
		var tekst = box.querySelector( '[data-datum-tekst]' );
		var dani = box.querySelectorAll( '[data-datum]' );
		if ( ! dialog || ! dialog.showModal ) {
			return;
		}
		var primenjeni = function () {
			return Array.prototype.map.call( inputi.querySelectorAll( 'input' ), function ( i ) {
				return i.value;
			} );
		};
		var oznaci = function ( lista ) {
			dani.forEach( function ( d ) {
				var da = lista.indexOf( d.getAttribute( 'data-datum' ) ) > -1;
				d.classList.toggle( 'is-izabran', da );
				d.setAttribute( 'aria-pressed', da ? 'true' : 'false' );
			} );
		};
		box.querySelector( '[data-datum-otvori]' ).addEventListener( 'click', function () {
			oznaci( primenjeni() );
			dialog.showModal();
		} );
		dani.forEach( function ( d ) {
			d.addEventListener( 'click', function () {
				var da = ! d.classList.contains( 'is-izabran' );
				d.classList.toggle( 'is-izabran', da );
				d.setAttribute( 'aria-pressed', da ? 'true' : 'false' );
			} );
		} );
		box.querySelector( '[data-datum-ocisti]' ).addEventListener( 'click', function () {
			oznaci( [] );
		} );
		box.querySelector( '[data-datum-zatvori]' ).addEventListener( 'click', function () {
			dialog.close();
		} );
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) {
				dialog.close(); // Klik na tamnu pozadinu.
			}
		} );
		box.querySelector( '[data-datum-primeni]' ).addEventListener( 'click', function () {
			var nazivi = [];
			inputi.innerHTML = '';
			box.querySelectorAll( '[data-datum].is-izabran' ).forEach( function ( d ) {
				var i = document.createElement( 'input' );
				i.type = 'hidden';
				i.name = 'datum[]';
				i.value = d.getAttribute( 'data-datum' );
				inputi.appendChild( i );
				nazivi.push( d.getAttribute( 'data-naziv' ) );
			} );
			tekst.textContent = nazivi.length ? ( nazivi.length > 2 ? nazivi[ 0 ] + ' +' + ( nazivi.length - 1 ) : nazivi.join( ', ' ) ) : tekst.getAttribute( 'data-prazno' );
			tekst.classList.toggle( 'is-izabrano', nazivi.length > 0 );
			box.querySelector( '[data-datum-otvori]' ).classList.toggle( 'is-izabrano', nazivi.length > 0 );
			dialog.close();
			var forma = box.closest( 'form' );
			if ( forma && box.hasAttribute( 'data-datum-posalji' ) ) {
				if ( forma.requestSubmit ) {
					forma.requestSubmit();
				} else {
					forma.submit();
				}
			}
		} );
	} );

	// 8. Klizač cene (template-parts/berza-filteri.php): dva klizača na istoj traci, ne mogu da se ukrste;
	//    ceo opseg se ne šalje (nema filtera po ceni).
	document.querySelectorAll( '[data-cena]' ).forEach( function ( box ) {
		var min = +box.getAttribute( 'data-min' );
		var max = +box.getAttribute( 'data-max' );
		var od = box.querySelector( '[data-cena-od]' );
		var dO = box.querySelector( '[data-cena-do]' );
		var traka = box.querySelector( '.smena-cena-traka' );
		var rsd = function ( v ) {
			return String( v ).replace( /\B(?=(\d{3})+(?!\d))/g, '.' );
		};
		var osvezi = function ( e ) {
			if ( +od.value > +dO.value ) {
				if ( e && e.target === od ) {
					od.value = dO.value;
				} else {
					dO.value = od.value;
				}
			}
			box.querySelector( '[data-cena-od-tekst]' ).textContent = rsd( od.value );
			box.querySelector( '[data-cena-do-tekst]' ).textContent = rsd( dO.value );
			var raspon = max > min ? max - min : 1;
			traka.style.setProperty( '--od', ( ( od.value - min ) / raspon * 100 ) + '%' );
			traka.style.setProperty( '--do', ( ( dO.value - min ) / raspon * 100 ) + '%' );
		};
		od.addEventListener( 'input', osvezi );
		dO.addEventListener( 'input', osvezi );
		var forma = box.closest( 'form' );
		if ( forma ) {
			forma.addEventListener( 'submit', function () {
				if ( +od.value <= min && +dO.value >= max ) {
					od.disabled = true;
					dO.disabled = true;
				}
			} );
		}
	} );

	// 9. Uputstvo u iskačućem prozoru: dugme "Kako?" (smena_pomoc_link) → REST smena/v1/pomoc/{ključ} → prozor.
	//    Bez JS-a (ili ako učitavanje ne uspe) link vodi na stranicu uputstva.
	var pomocDialog = document.querySelector( '[data-pomoc-dialog]' );
	if ( pomocDialog && pomocDialog.showModal && window.fetch ) {
		var pomocKes = {};
		var pomocNaslov = pomocDialog.querySelector( '[data-pomoc-naslov]' );
		var pomocSadrzaj = pomocDialog.querySelector( '[data-pomoc-sadrzaj]' );
		var pomocCeo = pomocDialog.querySelector( '[data-pomoc-ceo]' );
		var pomocPrikazi = function ( u ) {
			pomocNaslov.textContent = u.naslov;
			pomocSadrzaj.innerHTML = u.html; // Sadržaj uputstva iz baze znanja (Gutenberg, the_content na serveru).
			pomocCeo.href = u.url;
		};
		document.addEventListener( 'click', function ( e ) {
			var link = e.target.closest( '[data-pomoc]' );
			if ( ! link ) {
				return;
			}
			e.preventDefault();
			var kljuc = link.getAttribute( 'data-pomoc' );
			pomocNaslov.textContent = link.getAttribute( 'title' ) ? link.getAttribute( 'title' ).replace( /^Uputstvo: /, '' ) : 'Uputstvo';
			pomocSadrzaj.innerHTML = '<p class="text-muted-foreground">Učitavam…</p>';
			pomocCeo.href = link.href;
			pomocDialog.showModal();
			if ( pomocKes[ kljuc ] ) {
				pomocPrikazi( pomocKes[ kljuc ] );
				return;
			}
			fetch( pomocDialog.getAttribute( 'data-rest' ) + encodeURIComponent( kljuc ), { credentials: 'same-origin' } )
				.then( function ( r ) {
					if ( ! r.ok ) {
						throw new Error( r.status );
					}
					return r.json();
				} )
				.then( function ( u ) {
					pomocKes[ kljuc ] = u;
					pomocPrikazi( u );
				} )
				.catch( function () {
					window.location.href = link.href; // Rezerva: stranica uputstva.
				} );
		} );
		pomocDialog.querySelector( '[data-pomoc-zatvori]' ).addEventListener( 'click', function () {
			pomocDialog.close();
		} );
		pomocDialog.addEventListener( 'click', function ( e ) {
			if ( e.target === pomocDialog ) {
				pomocDialog.close();
			}
		} );
	}

	// 10. "Učitaj još" (template-parts/pagination.php): sledeća strana se učitava u pozadini i kartice se dodaju u listu.
	//     Bez JS-a dugme je običan link na sledeću stranu.
	document.addEventListener( 'click', function ( e ) {
		var dugme = e.target.closest( '[data-ucitaj-jos]' );
		if ( ! dugme || ! window.fetch || ! window.DOMParser ) {
			return;
		}
		var nav = dugme.closest( '[data-ucitaj-nav]' );
		var lista = document.querySelector( '[data-lista]' );
		if ( ! nav || ! lista ) {
			return;
		}
		e.preventDefault();
		if ( dugme.getAttribute( 'aria-busy' ) ) {
			return;
		}
		dugme.setAttribute( 'aria-busy', 'true' );
		var tekst = dugme.textContent;
		dugme.textContent = 'Učitavam…';
		fetch( dugme.href, { credentials: 'same-origin' } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( r.status );
				}
				return r.text();
			} )
			.then( function ( html ) {
				var doc = new DOMParser().parseFromString( html, 'text/html' );
				var nova = doc.querySelector( '[data-lista]' );
				var prvi = null;
				if ( nova ) {
					Array.prototype.slice.call( nova.children ).forEach( function ( el ) {
						var uvezen = document.importNode( el, true );
						prvi = prvi || uvezen;
						lista.appendChild( uvezen );
					} );
				}
				var noviNav = doc.querySelector( '[data-ucitaj-nav]' );
				var ukupno = +nav.getAttribute( 'data-ukupno' );
				var prikazano = lista.children.length;
				nav.querySelector( '[data-ucitaj-prikazano]' ).textContent = String( prikazano ).replace( /\B(?=(\d{3})+(?!\d))/g, '.' );
				var traka = nav.querySelector( '[data-ucitaj-traka]' );
				if ( traka && ukupno ) {
					traka.style.width = Math.round( prikazano / ukupno * 100 ) + '%';
				}
				var sledece = noviNav ? noviNav.querySelector( '[data-ucitaj-jos]' ) : null;
				if ( sledece ) {
					dugme.href = sledece.href;
					dugme.textContent = sledece.textContent;
					dugme.removeAttribute( 'aria-busy' );
				} else {
					dugme.remove();
				}
				if ( prvi && prvi.querySelector ) {
					var fokus = prvi.querySelector( 'a[href]' );
					if ( fokus ) {
						fokus.focus( { preventScroll: true } ); // Čitač ekrana nastavlja od novih kartica.
					}
				}
			} )
			.catch( function () {
				window.location.href = dugme.href; // Rezerva: obična sledeća strana.
			} )
			.finally( function () {
				if ( dugme.isConnected && dugme.textContent === 'Učitavam…' ) {
					dugme.textContent = tekst;
				}
			} );
	} );

	// 11. Dnevnica po zanimanju (polje "cene", inc/fields.php): vidljivi su samo redovi za izabrana zanimanja.
	document.querySelectorAll( '[data-cene-zavisi]' ).forEach( function ( box ) {
		var forma = box.closest( 'form' ) || document;
		var izbori = forma.querySelectorAll( 'input[name="smena[' + box.getAttribute( 'data-cene-zavisi' ) + '][]"]' );
		var osvezi = function () {
			var izabrano = [];
			Array.prototype.forEach.call( izbori, function ( i ) {
				if ( i.checked ) {
					izabrano.push( i.value );
				}
			} );
			box.querySelectorAll( '[data-cena-zanimanje]' ).forEach( function ( red ) {
				red.hidden = izabrano.indexOf( red.getAttribute( 'data-cena-zanimanje' ) ) < 0;
			} );
			box.querySelector( '[data-cene-prazno]' ).hidden = izabrano.length > 0;
		};
		Array.prototype.forEach.call( izbori, function ( i ) {
			i.addEventListener( 'change', osvezi );
		} );
		osvezi();
	} );

	// 12. Šabloni lokala u formi oglasa (polje "lista"): klik dodaje stavke šablona u polje, bez duplikata.
	document.addEventListener( 'click', function ( e ) {
		var dugme = e.target.closest( '[data-sablon-cilj]' );
		if ( ! dugme ) {
			return;
		}
		var polje = document.getElementById( dugme.getAttribute( 'data-sablon-cilj' ) );
		if ( ! polje ) {
			return;
		}
		var postojece = polje.value.split( /\r?\n/ ).map( function ( r ) {
			return r.trim();
		} ).filter( Boolean );
		var mala = postojece.map( function ( r ) {
			return r.toLowerCase();
		} );
		JSON.parse( dugme.getAttribute( 'data-sablon-stavke' ) || '[]' ).forEach( function ( st ) {
			if ( mala.indexOf( st.toLowerCase() ) < 0 ) {
				postojece.push( st );
				mala.push( st.toLowerCase() );
			}
		} );
		polje.value = postojece.join( '\n' );
		polje.rows = Math.max( 4, postojece.length + 1 );
		polje.focus();
	} );

	// 7. Deljenje (template-parts/podeli.php): na telefonu meni telefona (Web Share), inače meni sa kanalima; "Kopiraj link".
	document.querySelectorAll( '[data-podeli]' ).forEach( function ( d ) {
		var dodir = window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches;
		d.querySelector( 'summary' ).addEventListener( 'click', function ( e ) {
			if ( dodir && navigator.share ) {
				e.preventDefault();
				navigator.share( { title: d.getAttribute( 'data-naslov' ), text: d.getAttribute( 'data-tekst' ), url: d.getAttribute( 'data-url' ) } ).catch( function () {} );
			}
		} );
		var kopiraj = d.querySelector( '[data-podeli-kopiraj]' );
		kopiraj.addEventListener( 'click', function () {
			var url = d.getAttribute( 'data-url' );
			var gotovo = function () {
				kopiraj.textContent = 'Link je kopiran ✓';
				setTimeout( function () {
					kopiraj.textContent = 'Kopiraj link';
					d.open = false;
				}, 1500 );
			};
			if ( navigator.clipboard ) {
				navigator.clipboard.writeText( url ).then( gotovo, function () {
					window.prompt( 'Kopiraj link:', url );
				} );
			} else {
				window.prompt( 'Kopiraj link:', url );
			}
		} );
	} );
	document.addEventListener( 'click', function ( e ) {
		document.querySelectorAll( '[data-podeli][open]' ).forEach( function ( d ) {
			if ( ! d.contains( e.target ) ) {
				d.open = false;
			}
		} );
	} );

	// 13. Lozinka (template-parts/polje-lozinka.php): dugme „oko“ prikazuje / sakriva lozinku;
	//     polje sa data-smena-potvrda mora da ponovi lozinku iz drugog polja (npr. „Ponovi lozinku“ na registraciji).
	document.addEventListener( 'click', function ( e ) {
		var dugme = e.target.closest( '.smena-lozinka-oko' );
		if ( ! dugme ) {
			return;
		}
		var polje = document.getElementById( dugme.getAttribute( 'aria-controls' ) );
		if ( ! polje ) {
			return;
		}
		var prikazi = 'password' === polje.type;
		polje.type  = prikazi ? 'text' : 'password';
		dugme.setAttribute( 'aria-pressed', prikazi ? 'true' : 'false' );
		dugme.setAttribute( 'aria-label', prikazi ? 'Sakrij lozinku' : 'Prikaži lozinku' );
		dugme.setAttribute( 'title', prikazi ? 'Sakrij lozinku' : 'Prikaži lozinku' );
		polje.focus();
	} );
	document.querySelectorAll( '[data-smena-potvrda]' ).forEach( function ( potvrda ) {
		var lozinka = document.getElementById( potvrda.getAttribute( 'data-smena-potvrda' ) );
		if ( ! lozinka ) {
			return;
		}
		var proveri = function () {
			var razlicito = '' !== potvrda.value && potvrda.value !== lozinka.value;
			potvrda.setCustomValidity( razlicito ? 'Lozinke se ne poklapaju.' : '' );
		};
		potvrda.addEventListener( 'input', proveri );
		lozinka.addEventListener( 'input', proveri );
		// Lozinka upisana, a potvrda prazna (npr. na registraciji) – forma se ne šalje.
		if ( potvrda.form ) {
			potvrda.form.addEventListener( 'submit', function ( ev ) {
				if ( lozinka.value && potvrda.value !== lozinka.value ) {
					potvrda.setCustomValidity( 'Lozinke se ne poklapaju.' );
					potvrda.reportValidity();
					ev.preventDefault();
				}
			} );
		}
	} );
} )();
