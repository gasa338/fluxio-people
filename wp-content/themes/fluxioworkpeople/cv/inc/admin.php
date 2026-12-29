<?php
/**
 * CV – admin: Smena → CV liste.
 *
 * Liste za izbor u CV-u (stručne veštine, meke veštine, sertifikati) – jedna stavka po redu.
 * Čuva se u opciji smena_cv_liste. Prazna lista = vraćaju se podrazumevane (cv/polja.php).
 * Nova lista: dodaj je u smena_cv_liste_podrazumevano() i koristi 'opcije' => 'lista:ime' u strukturi.
 *
 * Deo modula cv/ (vidi cv/README.md).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'smena-promo', 'CV liste', 'CV liste', 'manage_options', 'smena-cv-liste', 'smena_cv_admin' );
	},
	20
);

/**
 * Nazivi lista u adminu.
 */
function smena_cv_liste_nazivi() {
	return array(
		'strucne'     => 'Stručne veštine',
		'meke'        => 'Meke veštine',
		'sertifikati' => 'Sertifikati i obuke',
	);
}

function smena_cv_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$poruka = '';
	if ( isset( $_POST['smena_cv_liste'] ) && check_admin_referer( 'smena_cv_liste' ) ) {
		$nove = array();
		foreach ( array_keys( smena_cv_liste_podrazumevano() ) as $ime ) {
			$tekst = isset( $_POST['smena_cv_liste'][ $ime ] ) ? sanitize_textarea_field( wp_unslash( $_POST['smena_cv_liste'][ $ime ] ) ) : '';
			$stavke = array_values( array_unique( array_filter( array_map( fn( $s ) => mb_substr( trim( $s ), 0, 120 ), explode( "\n", $tekst ) ) ) ) );
			if ( $stavke ) {
				$nove[ $ime ] = array_slice( $stavke, 0, 60 );
			}
		}
		update_option( 'smena_cv_liste', $nove, false );
		$poruka = 'Liste su sačuvane.';
	}
	$liste = smena_cv_liste();
	?>
	<div class="wrap">
		<h1>CV liste</h1>
		<p>Stavke koje radnik bira u svom CV-u. Jedna stavka po redu. Ako obrišeš sve stavke liste, vraćaju se podrazumevane.<br>
		Radnici koji su već izabrali stavku koju obrišeš zadržavaju je dok ponovo ne sačuvaju CV. Polja i sekcije se menjaju u fajlu <code>cv/polja.php</code>.</p>
		<?php if ( $poruka ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( $poruka ); ?></p></div>
		<?php endif; ?>
		<form method="post">
			<?php wp_nonce_field( 'smena_cv_liste' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( smena_cv_liste_nazivi() as $ime => $naziv ) : ?>
					<tr>
						<th scope="row"><label for="cv-lista-<?php echo esc_attr( $ime ); ?>"><?php echo esc_html( $naziv ); ?></label></th>
						<td><textarea class="large-text" rows="9" id="cv-lista-<?php echo esc_attr( $ime ); ?>" name="smena_cv_liste[<?php echo esc_attr( $ime ); ?>]"><?php echo esc_textarea( implode( "\n", isset( $liste[ $ime ] ) ? (array) $liste[ $ime ] : array() ) ); ?></textarea></td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button( 'Sačuvaj liste' ); ?>
		</form>
	</div>
	<?php
}
