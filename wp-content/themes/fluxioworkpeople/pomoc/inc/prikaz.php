<?php
/**
 * Prikaz baze znanja:
 *  - smena_pomoc_link( 'kljuc' )  – dugme "Kako?" pored akcije; otvara uputstvo u iskačućem prozoru
 *  - iskačući prozor (jedan za celu stranicu, u podnožju) + REST smena/v1/pomoc/{kljuc}
 *  - stranica /pomoc/ (početna baze znanja) i stranica jednog uputstva (templates/single-uputstvo.html)
 *  - link "Pomoć" u podnožju i u meniju kontrolne table
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

/**
 * Uputstvo po ključu (slug), samo objavljeno.
 */
function smena_pomoc_uputstvo( $kljuc ) {
	$p = get_page_by_path( sanitize_title( $kljuc ), OBJECT, 'uputstvo' );
	return ( $p && 'publish' === $p->post_status ) ? $p : null;
}

/**
 * Dugme "Kako?" pored akcije. Bez JavaScript-a vodi na stranicu uputstva.
 *
 *   echo smena_pomoc_link( 'otkazivanje-smene' );
 *   echo smena_pomoc_link( 'objava-oglasa', 'Kako se objavljuje oglas?' );
 *
 * Ako uputstvo ne postoji (obrisano ili nije objavljeno), ne ispisuje ništa.
 */
function smena_pomoc_link( $kljuc, $tekst = 'Kako?', $klasa = '' ) {
	$u = smena_pomoc_uputstvo( $kljuc );
	if ( ! $u ) {
		return '';
	}
	return '<a href="' . esc_url( get_permalink( $u ) ) . '" class="smena-pomoc-link ' . esc_attr( $klasa ) . '" data-pomoc="' . esc_attr( $u->post_name ) . '" title="' . esc_attr( 'Uputstvo: ' . get_the_title( $u ) ) . '">'
		. smena_icon( 'pomoc', 'size-4 shrink-0' ) . '<span>' . esc_html( $tekst ) . '</span></a>';
}

/**
 * HTML sadržaja uputstva (Gutenberg blokovi → HTML).
 */
function smena_pomoc_html( $post ) {
	return apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- WP filter.
}

/**
 * REST: uputstvo za iskačući prozor (javno, samo objavljena uputstva).
 */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'smena/v1',
			'/pomoc/(?P<kljuc>[a-z0-9-]+)',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( $req ) {
					$u = smena_pomoc_uputstvo( $req['kljuc'] );
					if ( ! $u ) {
						return new WP_Error( 'smena_pomoc_nema', 'Uputstvo nije pronađeno.', array( 'status' => 404 ) );
					}
					return array(
						'naslov' => get_the_title( $u ),
						'html'   => smena_pomoc_html( $u ),
						'url'    => get_permalink( $u ),
					);
				},
			)
		);
	}
);

/**
 * Iskačući prozor uputstva – jedan za celu stranicu (puni ga smena.js, odeljak 9).
 */
add_action(
	'wp_footer',
	function () {
		?>
		<dialog class="smena-dialog smena-pomoc-dialog" id="smena-pomoc" data-pomoc-dialog data-rest="<?php echo esc_url( rest_url( 'smena/v1/pomoc/' ) ); ?>" aria-labelledby="smena-pomoc-naslov">
			<div class="flex items-start justify-between gap-4">
				<div class="min-w-0">
					<p class="smena-kicker flex items-center gap-1.5"><?php echo smena_icon( 'pomoc', 'size-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?> Uputstvo</p>
					<h2 id="smena-pomoc-naslov" class="mt-1 font-display text-2xl font-bold text-foreground" data-pomoc-naslov></h2>
				</div>
				<button type="button" class="smena-ikona-dugme shrink-0" data-pomoc-zatvori aria-label="Zatvori uputstvo"><?php echo smena_icon( 'zatvori', 'size-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			</div>
			<div class="smena-uputstvo-tekst mt-4" data-pomoc-sadrzaj aria-live="polite"></div>
			<div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
				<a class="smena-link" href="<?php echo esc_url( smena_page_url( 'pomoc' ) ); ?>">Sva uputstva →</a>
				<a class="smena-btn-outline smena-btn-sm w-auto" href="#" data-pomoc-ceo target="_blank" rel="noopener">Otvori na posebnoj stranici</a>
			</div>
		</dialog>
		<?php
	}
);

/* -------------------------------------------------------------------------
 * Stranice
 * ---------------------------------------------------------------------- */

/**
 * Stranica /pomoc/ (pravi se sama ako ne postoji).
 */
add_filter(
	'smena_app_pages',
	function ( $stranice ) {
		$stranice['pomoc'] = array( 'Pomoć i uputstva', 'smena_pomoc' );
		return $stranice;
	}
);
add_action(
	'init',
	function () {
		if ( get_option( 'smena_pomoc_stranica_v1' ) || get_page_by_path( 'pomoc' ) ) {
			update_option( 'smena_pomoc_stranica_v1', 1 );
			return;
		}
		wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => 'pomoc',
				'post_title'   => 'Pomoć i uputstva',
				'post_content' => '<!-- wp:shortcode -->[smena_pomoc]<!-- /wp:shortcode -->',
			)
		);
		update_option( 'smena_pomoc_stranica_v1', 1 );
		flush_rewrite_rules( false );
	},
	45
);

add_filter(
	'smena_shortcodes',
	function ( $kodovi ) {
		$kodovi['smena_pomoc'] = 'pomoc/views/pocetna'; // Stranica /pomoc/ i teme (taxonomy-uputstvo_tema.php). Jedno uputstvo: single-uputstvo.php.
		return $kodovi;
	}
);

/**
 * Link "Pomoć i uputstva" u podnožju i u meniju kontrolne table.
 */
add_filter(
	'smena_futer_kolone',
	function ( $kolone ) {
		if ( isset( $kolone['Usluge'] ) ) {
			$kolone['Usluge'][] = array( 'Pomoć i uputstva', smena_page_url( 'pomoc' ) );
		}
		return $kolone;
	}
);
add_action(
	'smena_dash_meni_kraj',
	function () {
		echo '<a href="' . esc_url( smena_page_url( 'pomoc' ) ) . '" class="smena-dash-link">' . smena_icon( 'pomoc', 'size-5 shrink-0' ) . ' <span class="flex-1">Pomoć i uputstva</span></a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

/* -------------------------------------------------------------------------
 * Administracija: Baza znanja → Podešavanja (vraćanje početnih uputstava)
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'edit.php?post_type=uputstvo',
			'Baza znanja – uputstvo za administratora',
			'Kako se povezuje',
			'manage_options',
			'smena-pomoc',
			function () {
				$vraceno = isset( $_GET['vraceno'] ) ? absint( $_GET['vraceno'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification
				echo '<div class="wrap"><h1>Baza znanja</h1>';
				if ( null !== $vraceno ) {
					echo '<div class="notice notice-success is-dismissible"><p>Vraćeno uputstava: ' . (int) $vraceno . '.</p></div>';
				}
				echo '<p>Uputstva uređuješ kao stranice (Gutenberg): <strong>Baza znanja → Sva uputstva</strong>. Teme (Za radnike, Za lokale…) su u <strong>Baza znanja → Teme</strong>. Redosled u temi određuje polje „Redosled“ (Atributi).</p>';
				echo '<p>Pored akcija u aplikaciji stoji dugme <strong>„Kako?“</strong> koje otvara uputstvo u iskačućem prozoru. Veza je preko <strong>adrese (slug) uputstva</strong> – zato adresu povezanih uputstava ne menjaj. Spisak:</p>';
				echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Ključ (adresa)</th><th>Uputstvo</th><th>Stanje</th></tr></thead><tbody>';
				foreach ( smena_pomoc_pocetna_uputstva() as $k => $u ) {
					$p = smena_pomoc_uputstvo( $k );
					echo '<tr><td><code>' . esc_html( $k ) . '</code></td><td>' . ( $p ? '<a href="' . esc_url( get_edit_post_link( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a>' : esc_html( $u[1] ) ) . '</td><td>' . ( $p ? '<span style="color:#16794a">● objavljeno</span>' : '<span style="color:#d65b3e">nema – dugme „Kako?“ se ne prikazuje</span>' ) . '</td></tr>';
				}
				echo '</tbody></table>';
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:16px">';
				wp_nonce_field( 'smena_pomoc_vrati' );
				echo '<input type="hidden" name="action" value="smena_pomoc_vrati"><button class="button">Vrati početna uputstva koja nedostaju</button> <span class="description">Postojeća uputstva se ne menjaju.</span></form>';
				echo '<p style="margin-top:24px"><strong>Za programera:</strong> <code>&lt;?php echo smena_pomoc_link( \'kljuc\' ); ?&gt;</code> – novo uputstvo se poveže tako što se napravi uputstvo sa tom adresom.</p></div>';
			}
		);
	}
);
add_action(
	'admin_post_smena_pomoc_vrati',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_pomoc_vrati' );
		$n = smena_pomoc_upisi_pocetna( true );
		wp_safe_redirect( admin_url( 'edit.php?post_type=uputstvo&page=smena-pomoc&vraceno=' . (int) $n ) );
		exit;
	}
);
