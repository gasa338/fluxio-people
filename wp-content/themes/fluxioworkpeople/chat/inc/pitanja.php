<?php
/**
 * Čet – brza pitanja (gotova pitanja iznad polja za pisanje), posebno za radnika i za lokal.
 *
 * Upravljaju se u adminu: Smena → Pitanja u četu (opcija "smena_chat_pitanja").
 * Klik na pitanje upisuje tekst u polje za poruku – korisnik ga može izmeniti pre slanja.
 *
 * Oznake koje se popunjavaju podacima smene (samo u razgovoru o oglasu):
 *   {smena} {datum} {vreme} {cena} {lokal} {radnik}
 * Pitanje sa oznakom se ne prikazuje u opštem razgovoru (bez smene), jer nema podataka.
 *
 * Deo modula chat/ (vidi chat/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

define( 'SMENA_CHAT_PITANJA_MAX', 12 );        // Najviše pitanja po ulozi.
define( 'SMENA_CHAT_PITANJE_ZNAKOVA', 200 );   // Najduže pitanje.

/**
 * Podrazumevana pitanja.
 */
function smena_chat_pitanja_podrazumevano() {
	return array(
		'ukljuceno'  => 1,
		'radnik'     => array(
			'Da li je potrebna uniforma ili posebna odeća?',
			'U koliko sati treba da dođem za smenu {datum}?',
			'Da li je obezbeđen obrok tokom smene?',
			'Kada i kako se vrši isplata?',
			'Da li je obezbeđen prevoz posle smene?',
			'Koliko ljudi radi u toj smeni?',
			'Da li je moguće da počnem malo kasnije?',
		),
		'poslodavac' => array(
			'Da li si slobodan za smenu {datum}, {vreme}?',
			'Koliko iskustva imaš na sličnom poslu?',
			'Da li ti odgovara cena {cena}?',
			'Da li imaš sanitarnu knjižicu?',
			'Možeš li da dođeš 15 minuta ranije?',
			'Imaš li crne pantalone i belu košulju?',
			'Da li si slobodan i narednih dana?',
		),
	);
}

/**
 * Trenutna podešavanja pitanja.
 */
function smena_chat_pitanja_podesavanja() {
	return wp_parse_args( (array) get_option( 'smena_chat_pitanja', array() ), smena_chat_pitanja_podrazumevano() );
}

/**
 * Pitanja za ulogu u razgovoru, sa popunjenim oznakama. Vraća niz čistih tekstova.
 *
 * @param string $uloga    'radnik' | 'poslodavac' (ko piše)
 * @param int    $oglas_id oglas razgovora (0 = opšti razgovor)
 * @param array  $par      [ radnik_id, poslodavac_id ]
 */
function smena_chat_pitanja( $uloga, $oglas_id = 0, $par = array( 0, 0 ) ) {
	$p = smena_chat_pitanja_podesavanja();
	if ( empty( $p['ukljuceno'] ) || empty( $p[ $uloga ] ) ) {
		return array();
	}
	$zamene = array();
	if ( $oglas_id ) {
		$zamene = array(
			'{smena}'  => get_the_title( $oglas_id ),
			'{datum}'  => smena_datum_kratko( smena_meta( $oglas_id, 'datum' ) ),
			'{vreme}'  => explode( ' · ', smena_vreme( smena_meta( $oglas_id, 'vreme_od' ), smena_meta( $oglas_id, 'vreme_do' ) ) )[0], // "18–23 h"
			'{cena}'   => smena_rsd( smena_meta( $oglas_id, 'naknada', 0 ) ),
			'{lokal}'  => get_the_title( (int) $par[1] ),
			'{radnik}' => get_the_title( (int) $par[0] ),
		);
	}
	$out = array();
	foreach ( (array) $p[ $uloga ] as $pitanje ) {
		$tekst = strtr( (string) $pitanje, $zamene );
		if ( preg_match( '/\{[a-z]+\}/', $tekst ) ) {
			continue; // Oznaka bez podatka (opšti razgovor) – pitanje se preskače.
		}
		$out[] = $tekst;
	}
	return $out;
}

/**
 * Očisti listu pitanja iz admin forme: jedno pitanje po redu, bez HTML-a, ograničena dužina i broj.
 */
function smena_chat_pitanja_ocisti( $tekst ) {
	$out = array();
	foreach ( preg_split( "/\r\n|\r|\n/", (string) $tekst ) as $red ) {
		$red = trim( sanitize_text_field( $red ) );
		if ( '' !== $red ) {
			$out[] = mb_substr( $red, 0, SMENA_CHAT_PITANJE_ZNAKOVA );
		}
	}
	return array_slice( array_values( array_unique( $out ) ), 0, SMENA_CHAT_PITANJA_MAX );
}

/* -------------------------------------------------------------------------
 * Admin: Smena → Pitanja u četu
 * ---------------------------------------------------------------------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'smena-promo', 'Pitanja u četu', 'Pitanja u četu', 'manage_options', 'smena-chat-pitanja', 'smena_chat_pitanja_admin' );
	},
	20
);

/**
 * Admin stranica.
 */
function smena_chat_pitanja_admin() {
	$p = smena_chat_pitanja_podesavanja();
	?>
	<div class="wrap">
		<h1>Pitanja u četu</h1>
		<?php if ( isset( $_GET['sacuvano'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p>Pitanja su sačuvana.</p></div>
		<?php endif; ?>
		<p>Gotova pitanja se prikazuju iznad polja za pisanje u četu. Klik na pitanje ga upisuje u poruku, a korisnik ga može izmeniti pre slanja.</p>
		<p class="description">
			Jedno pitanje po redu · najviše <?php echo (int) SMENA_CHAT_PITANJA_MAX; ?> pitanja i <?php echo (int) SMENA_CHAT_PITANJE_ZNAKOVA; ?> znakova po pitanju · samo tekst.<br>
			Oznake koje se popunjavaju podacima smene: <code>{smena}</code> <code>{datum}</code> <code>{vreme}</code> <code>{cena}</code> <code>{lokal}</code> <code>{radnik}</code>.
			Pitanje sa oznakom se ne prikazuje u opštem razgovoru (bez smene).
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'smena_chat_pitanja' ); ?>
			<input type="hidden" name="action" value="smena_chat_pitanja">
			<table class="form-table">
				<tr>
					<th>Prikaz</th>
					<td><label><input type="checkbox" name="ukljuceno" value="1" <?php checked( ! empty( $p['ukljuceno'] ) ); ?>> Prikaži brza pitanja u četu</label></td>
				</tr>
				<tr>
					<th><label for="smena-pitanja-radnik">Pitanja koja postavlja <strong>radnik</strong></label></th>
					<td><textarea id="smena-pitanja-radnik" name="radnik" rows="9" class="large-text"><?php echo esc_textarea( implode( "\n", (array) $p['radnik'] ) ); ?></textarea></td>
				</tr>
				<tr>
					<th><label for="smena-pitanja-poslodavac">Pitanja koja postavlja <strong>lokal</strong></label></th>
					<td><textarea id="smena-pitanja-poslodavac" name="poslodavac" rows="9" class="large-text"><?php echo esc_textarea( implode( "\n", (array) $p['poslodavac'] ) ); ?></textarea></td>
				</tr>
			</table>
			<?php submit_button( 'Sačuvaj pitanja' ); ?>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('Vratiti podrazumevana pitanja? Tvoja pitanja će biti zamenjena.');">
			<?php wp_nonce_field( 'smena_chat_pitanja' ); ?>
			<input type="hidden" name="action" value="smena_chat_pitanja">
			<input type="hidden" name="podrazumevano" value="1">
			<button class="button">Vrati podrazumevana pitanja</button>
		</form>
	</div>
	<?php
}

add_action(
	'admin_post_smena_chat_pitanja',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Nemaš pristup.' );
		}
		check_admin_referer( 'smena_chat_pitanja' );
		// phpcs:disable WordPress.Security.NonceVerification -- nonce je proveren iznad.
		if ( ! empty( $_POST['podrazumevano'] ) ) {
			delete_option( 'smena_chat_pitanja' );
		} else {
			update_option(
				'smena_chat_pitanja',
				array(
					'ukljuceno'  => empty( $_POST['ukljuceno'] ) ? 0 : 1,
					'radnik'     => smena_chat_pitanja_ocisti( isset( $_POST['radnik'] ) ? wp_unslash( $_POST['radnik'] ) : '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- čisti se u funkciji.
					'poslodavac' => smena_chat_pitanja_ocisti( isset( $_POST['poslodavac'] ) ? wp_unslash( $_POST['poslodavac'] ) : '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
				),
				false
			);
		}
		// phpcs:enable
		wp_safe_redirect( admin_url( 'admin.php?page=smena-chat-pitanja&sacuvano=1' ) );
		exit;
	}
);
