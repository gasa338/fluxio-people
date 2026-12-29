<?php
/**
 * Title: Tezgarenje – Politika kolačića
 * Slug: fluxioworkpeople/smena-politika-kolacica
 * Categories: smena
 * Post Types: page
 * Description: Spisak kolačića koje sajt koristi (zakonska stranica, modul pravno/). Ako dodaš analitiku ili reklame, dopuni stranicu i dodaj baner za saglasnost.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_u = fn( $slug ) => esc_url( smena_b_url( $slug ) );

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_p( 'Pravne informacije', 'smena-nadnaslov' )
	. smena_b_naslov( 'Politika kolačića', 1, 'smena-display' )
	. smena_b_p( 'Tezgarenje koristi samo kolačiće bez kojih prijava, nalog i plaćanje ne rade. Bez praćenja, analitike i reklama. Važi od 28. decembra 2026.', 'smena-uvod' ),
	'smena-hero'
);

echo smena_b_sekcija( // phpcs:ignore WordPress.Security.EscapeOutput
	smena_b_naslov( 'Šta su kolačići', 2 )
	. smena_b_p( 'Kolačići su male tekstualne datoteke koje sajt upisuje u tvoj pregledač. Služe da te sajt prepozna posle prijave, da zapamti korpu ili izabrana podešavanja.' )

	. smena_b_naslov( 'Kolačići koje koristimo', 2 )
	. smena_b_lista(
		array(
			'<strong>wordpress_logged_in_…, wordpress_sec_…</strong> – drže te prijavljenim. Traju do odjave, a ako izabereš „Zapamti me“ najduže 14 dana.',
			'<strong>wordpress_test_cookie</strong> – proverava da li pregledač prihvata kolačiće (potrebno za prijavu). Traje do zatvaranja pregledača.',
			'<strong>wp_woocommerce_session_…, woocommerce_cart_hash, woocommerce_items_in_cart</strong> – korpa i plaćanje pretplate ili dodatka. Traju najduže 2 dana.',
			'<strong>smena_prikaz</strong> – pamti da li berzu poslova gledaš kao listu ili kao kartice. Upisuje se tek kada sam izabereš prikaz; traje godinu dana.',
		)
	)
	. smena_b_p( 'Svi kolačići su naši (postavlja ih sajt Tezgarenja). Ne koristimo kolačiće drugih firmi, Google Analytics, Facebook piksel niti kolačiće za praćenje porekla posete.' )

	. smena_b_naslov( 'Da li je potrebna saglasnost', 2 )
	. smena_b_p( 'Za kolačiće bez kojih usluga koju si zatražio ne može da radi (prijava, korpa, izabrani prikaz) saglasnost nije potrebna. Zato sajt nema baner za kolačiće. Ako ikada uvedemo kolačiće za analitiku ili reklame, pre upisivanja ćemo tražiti tvoju saglasnost i dopuniti ovu stranicu.' )

	. smena_b_naslov( 'Kako da obrišeš ili blokiraš kolačiće', 2 )
	. smena_b_p( 'Kolačiće možeš da obrišeš ili blokiraš u podešavanjima pregledača (Chrome, Firefox, Safari, Edge – odeljak „Privatnost“). Ako blokiraš neophodne kolačiće, nećeš moći da se prijaviš ni da platiš.' )

	. smena_b_naslov( 'Više informacija', 2 )
	. smena_b_p( 'Kako obrađujemo podatke opisano je u <a href="' . $smena_u( 'politika-privatnosti' ) . '">Politici privatnosti</a>. Pitanja šalji na [smena_firma polje="email_podaci"].' ),
	'smena-pravno'
);
