<?php
/**
 * LOGO SAJTA – bira se u administraciji: Izgled → Prilagodi → Identitet sajta.
 *
 *  - "Logo" (standardni WordPress logo, custom_logo)  → podnožje (svetla pozadina) + SEO (Google, deljenje).
 *  - "Logo za zelenu traku" (smena_logo_tamna)        → zaglavlje i mobilni meni (tamnozelena pozadina).
 *    Ako nije izabran, i u zaglavlju se koristi standardni logo.
 *  - "Prikaži naziv sajta pored logoa"                → naziv iz Podešavanja → Opšte → Naslov sajta.
 *  - Ako logo nije izabran, prikazuje se kao ranije: znak (pribor) + naziv sajta.
 *
 * OŠTRINA NA RETINA EKRANIMA (gustina piksela):
 *  Logo se na ekranu prikazuje u fiksnoj VISINI (CSS, src/izgled.css → .smena-sajt-logo):
 *  zaglavlje 40 px (mobilni) / 48 px (računar), podnožje 48 px. Širina se računa sama.
 *  Zato se otprema DUPLO VEĆA slika: visina 96 px (ili više), npr. 448 × 96 px PNG/WebP sa providnom pozadinom.
 *  Na običnom ekranu browser je smanji na pola, a na retina ekranu (2×) iskoristi svaki piksel – logo je oštar.
 *  Slika se uvek učitava u punoj veličini (bez manjih kopija), da WordPress ne bi podmetnuo mutnu umanjenu verziju.
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Preporučena veličina logoa za otpremanje (2× prikazane veličine).
 * Prikaz: najviše 48 px visine i 224 px širine → otpremanje 96 × 448 px.
 */
define( 'SMENA_LOGO_VISINA', 96 );
define( 'SMENA_LOGO_SIRINA', 448 );

/**
 * Podrška za logo: predlog veličine u alatu za sečenje, uz slobodnu širinu i visinu.
 */
function smena_logo_podrska() {
	add_theme_support(
		'custom-logo',
		array(
			'height'      => SMENA_LOGO_VISINA,
			'width'       => SMENA_LOGO_SIRINA,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);
}
add_action( 'after_setup_theme', 'smena_logo_podrska' );

/**
 * Izgled → Prilagodi → Identitet sajta: dodatni logo za zelenu traku i prikaz naziva.
 * (Blok tema prikazuje stavku "Prilagodi" u meniju Izgled čim tema doda svoja podešavanja.)
 *
 * @param WP_Customize_Manager $wp_customize Prilagođavanje.
 */
function smena_logo_prilagodi( $wp_customize ) {
	$wp_customize->add_setting(
		'smena_logo_tamna',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Cropped_Image_Control(
			$wp_customize,
			'smena_logo_tamna',
			array(
				'label'       => 'Logo za zelenu traku (zaglavlje)',
				'description' => 'Svetla verzija logoa za tamnozelenu traku na vrhu sajta i mobilni meni. Ako je prazno, koristi se logo iznad. Otpremi duplo veću sliku zbog oštrine na retina ekranima: visina ' . SMENA_LOGO_VISINA . ' px (npr. ' . SMENA_LOGO_SIRINA . ' × ' . SMENA_LOGO_VISINA . ' px), providna pozadina.',
				'section'     => 'title_tagline',
				'priority'    => 9,
				'height'      => SMENA_LOGO_VISINA,
				'width'       => SMENA_LOGO_SIRINA,
				'flex_height' => true,
				'flex_width'  => true,
			)
		)
	);

	$wp_customize->add_setting(
		'smena_logo_naziv',
		array(
			'default'           => false,
			'sanitize_callback' => 'wp_validate_boolean',
		)
	);
	$wp_customize->add_control(
		'smena_logo_naziv',
		array(
			'label'       => 'Prikaži naziv sajta pored logoa',
			'description' => 'Uključi ako logo sadrži samo znak, bez naziva.',
			'section'     => 'title_tagline',
			'type'        => 'checkbox',
			'priority'    => 9,
		)
	);

	// Opis ispod standardnog logoa: preporuka za retina ekrane.
	$logo = $wp_customize->get_control( 'custom_logo' );
	if ( $logo ) {
		$logo->label       = 'Logo (podnožje i Google)';
		$logo->description = 'Logo za svetlu pozadinu. Otpremi duplo veću sliku zbog oštrine na retina ekranima: visina ' . SMENA_LOGO_VISINA . ' px (npr. ' . SMENA_LOGO_SIRINA . ' × ' . SMENA_LOGO_VISINA . ' px), PNG, WebP ili SVG.';
	}
}
add_action( 'customize_register', 'smena_logo_prilagodi', 20 );

/**
 * <img> logoa u punoj veličini; width/height = pola stvarne veličine (slika je 2×).
 *
 * @param int    $id    ID slike iz Medija.
 * @param string $mesto 'zaglavlje' – učitava se odmah i prvo (fetchpriority); 'podnozje' – tek kad se doskroluje (loading="lazy").
 * @return string HTML ili '' ako slika ne postoji.
 */
function smena_sajt_logo_img( $id, $mesto = 'zaglavlje' ) {
	$slika = $id ? wp_get_attachment_image_src( $id, 'full' ) : false;
	if ( ! $slika ) {
		return '';
	}
	list( $url, $sirina, $visina ) = $slika;

	$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
	$alt = $alt ? $alt : get_bloginfo( 'name' );

	$mere = '';
	if ( $sirina && $visina ) {
		$mere = ' width="' . (int) round( $sirina / 2 ) . '" height="' . (int) round( $visina / 2 ) . '"';
	}
	$ucitaj = 'podnozje' === $mesto ? ' loading="lazy"' : ' fetchpriority="high"';
	return '<img' . $ucitaj . ' src="' . esc_url( $url ) . '"' . $mere . ' alt="' . esc_attr( $alt ) . '" decoding="async">';
}

/**
 * Logo sa linkom na početnu.
 *
 * @param string $mesto 'zaglavlje' (zelena traka, mobilni meni) ili 'podnozje' (svetla pozadina).
 * @param string $klasa Dodatne CSS klase linka (boja teksta, razmak).
 * @return string HTML.
 */
function smena_sajt_logo_html( $mesto = 'zaglavlje', $klasa = '' ) {
	$id = (int) get_theme_mod( 'custom_logo' );
	if ( 'zaglavlje' === $mesto && get_theme_mod( 'smena_logo_tamna' ) ) {
		$id = (int) get_theme_mod( 'smena_logo_tamna' );
	}
	$naziv = get_bloginfo( 'name' );
	$img   = smena_sajt_logo_img( $id, $mesto );

	if ( $img ) {
		$sadrzaj = '<span class="smena-sajt-logo is-' . esc_attr( $mesto ) . '">' . $img . '</span>';
		if ( get_theme_mod( 'smena_logo_naziv' ) ) {
			$sadrzaj .= '<span class="font-display text-2xl font-bold">' . esc_html( mb_strtolower( $naziv ) ) . '</span>';
		}
	} else {
		// Bez izabranog logoa: znak (pribor) + naziv, kao ranije.
		$znak    = 'zaglavlje' === $mesto ? 'smena-logo-mark bg-highlight text-highlight-foreground' : 'smena-logo-mark';
		$sadrzaj = '<span class="' . $znak . '">' . smena_icon( 'pribor', 'size-5' ) . '</span>'
			. '<span class="font-display text-2xl font-bold">' . esc_html( mb_strtolower( $naziv ) ) . '</span>';
	}

	return '<a href="' . esc_url( home_url( '/' ) ) . '" class="inline-flex shrink-0 items-center gap-2.5 no-underline ' . esc_attr( $klasa ) . '"'
		. ' aria-label="' . esc_attr( $naziv . ' – početna' ) . '" rel="home">' . $sadrzaj . '</a>';
}
