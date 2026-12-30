<?php
/**
 * Kratki kodovi (shortcode) – kao WooCommerce stranice: stranica aplikacije u sadržaju ima svoj kratki kod
 * (npr. /profil/ → [smena_profil]) i vidi se u Stranice → Uredi. Kratki kod učitava fajl ekrana:
 *  - ekrani/{slug}.php – ekrani naloga (profil, objavi smenu, moje smene, istorija, ocene, pretplata),
 *  - ekrani MODULA (chat/, cv/, planer/, dashboard/, pomoc/),
 *  - delovi koji se ubacuju u sadržaj stranice (kontakt forma, najnovije smene).
 * Prijava i registracija NISU ovde: stranice imaju WooCommerce kratki kod [woocommerce_my_account],
 * a izgled je u woocommerce/myaccount/form-login.php (zbog dodataka za Google prijavu i sl.).
 * Javni tipovi sadržaja (oglas, radnik, lokal) imaju svoje šablone u korenu teme (single-oglas.php…).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode => view fajl.
 */
function smena_shortcodes() {
	// Filter smena_shortcodes: moduli (npr. dashboard/) dodaju svoje ekrane.
	return apply_filters( 'smena_shortcodes', array(
		// Delovi koji se ubacuju u sadržaj stranice blokom "smena/ekran" (Početna, Kontakt).
		'smena_kontakt'   => 'template-parts/kontakt-forma',
		'smena_najnovije' => 'template-parts/najnovije-smene',
		// Ekrani naloga – folder ekrani/ (stranica ima kratki kod u sadržaju; prikazuje je page.php).
		'smena_profil'       => 'ekrani/profil',
		'smena_objavi_smenu' => 'ekrani/objavi-smenu',
		'smena_moje_smene'   => 'ekrani/moje-smene',
		'smena_istorija'     => 'ekrani/istorija',
		'smena_ocene'        => 'ekrani/ocene',
		'smena_pretplata'    => 'ekrani/pretplata',
		// Ekrani modula (stranica ima kratki kod u sadržaju; prikazuje je page.php).
		'smena_raspored'  => 'planer/views/raspored', // Modul planer.
		'smena_poruke'    => 'chat/views/poruke', // Modul čet.
		'smena_cv'        => 'cv/views/forma', // Modul CV.
	) );
}

add_action(
	'init',
	function () {
		foreach ( smena_shortcodes() as $tag => $view ) {
			add_shortcode(
				$tag,
				function ( $atts = array() ) use ( $view ) {
					$html = smena_view( $view, array( 'atts' => (array) $atts ) );
					if ( 0 === strpos( $view, 'template-parts/' ) ) {
						return $html; // Deo stranice (kontakt forma, najnovije smene) – bez okvira ekrana.
					}
					return smena_ekran_omot( $html, $view );
				}
			);
		}
	}
);

/**
 * Okvir ekrana aplikacije: poruka (smena_notice_html) + <div class="smena-screen"> + filter smena_ekran_html
 * (npr. bočni meni kontrolne table oko ekrana – dashboard/dashboard.php).
 *
 * @param string $html Sadržaj ekrana.
 * @param string $ekran Naziv ekrana (npr. "oglas", "profil", "chat/views/poruke").
 */
function smena_ekran_omot( $html, $ekran = '' ) {
	// Tipografski navodnici („…”) i atributi slika (loading, srcset) – kao za sadržaj iz editora.
	$html   = wp_filter_content_tags( wptexturize( $html ), 'template' );
	$notice = smena_notice_html();
	$notice = $notice ? '<div class="smena-container pt-4">' . $notice . '</div>' : '';
	return apply_filters( 'smena_ekran_html', '<div class="smena-screen">' . $notice . $html . '</div>', $ekran );
}

/**
 * Upotreba u šablonu (single-oglas.php, archive-oglas.php…):
 *
 *   <?php smena_ekran_pocetak(); ?>
 *       … ceo HTML ekrana …
 *   <?php smena_ekran_kraj( 'profil' ); ?>
 *
 * Sve između se hvata i ispisuje unutar okvira ekrana (smena_ekran_omot).
 */
function smena_ekran_pocetak() {
	ob_start();
}

/**
 * Kraj ekrana – vidi smena_ekran_pocetak().
 *
 * @param string $ekran Naziv ekrana.
 */
function smena_ekran_kraj( $ekran = '' ) {
	echo smena_ekran_omot( ob_get_clean(), $ekran ); // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Dinamički blok "smena/ekran" – isti ekrani kao shortcode-ovi, za sadržaj stranice u blok editoru.
 * Shortcode blok prolazi kroz wpautop i dobija višak <p>/<br>, a dinamički blok se renderuje čist.
 *
 * Upotreba u sadržaju stranice: <!-- wp:smena/ekran {"ekran":"smena_kontakt"} /-->
 */
add_action(
	'init',
	function () {
		register_block_type(
			'smena/ekran',
			array(
				'title'           => 'Tezgarenje ekran',
				'category'        => 'theme',
				'attributes'      => array(
					'ekran' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'supports'        => array(
					'html'         => false,
					'autoRegister' => true,
				),
				'render_callback' => function ( $attrs ) {
					$tag = isset( $attrs['ekran'] ) ? $attrs['ekran'] : '';
					return isset( smena_shortcodes()[ $tag ] ) ? do_shortcode( '[' . $tag . ']' ) : '';
				},
			)
		);
	}
);

/**
 * Body klasa po ulozi – korisno za stilove.
 */
add_filter(
	'body_class',
	function ( $classes ) {
		$role      = smena_current_role();
		$classes[] = 'smena-app';
		$classes[] = $role ? 'smena-' . $role : 'smena-gost';
		return $classes;
	}
);
