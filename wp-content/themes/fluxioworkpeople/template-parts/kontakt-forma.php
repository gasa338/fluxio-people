<?php
/**
 * Kontakt forma (koristi se u šablonu stranice Kontakt kao blok "smena/ekran" → smena_kontakt).
 *
 * @package fluxioworkpeople
 */

defined( 'ABSPATH' ) || exit;

$smena_user = wp_get_current_user();
$smena_tema = isset( $_GET['tema'] ) ? sanitize_text_field( wp_unslash( $_GET['tema'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- samo izbor u formi.
?>
<div id="kontakt-forma" class="flex flex-col gap-4">
	<?php echo smena_notice_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php echo smena_form_open( 'smena_kontakt', 'class="smena-card flex flex-col gap-4 p-5"' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="grid gap-4 md:grid-cols-2">
			<div>
				<label class="smena-label" for="k-ime">Ime i prezime ili naziv lokala</label>
				<input id="k-ime" name="ime" type="text" class="smena-input" required autocomplete="name" value="<?php echo esc_attr( $smena_user->exists() ? $smena_user->display_name : '' ); ?>">
			</div>
			<div>
				<label class="smena-label" for="k-email">Imejl za odgovor</label>
				<input id="k-email" name="email" type="email" class="smena-input" required autocomplete="email" value="<?php echo esc_attr( $smena_user->exists() ? $smena_user->user_email : '' ); ?>">
			</div>
		</div>
		<div>
			<label class="smena-label" for="k-tema">Tema</label>
			<select id="k-tema" name="tema" class="smena-input">
				<option<?php selected( $smena_tema, 'Pitanje radnika' ); ?>>Pitanje radnika</option>
				<option<?php selected( $smena_tema, 'Pitanje poslodavca' ); ?>>Pitanje poslodavca</option>
				<option<?php selected( $smena_tema, 'Pretplata i plaćanje' ); ?>>Pretplata i plaćanje</option>
				<option<?php selected( $smena_tema, 'Prijava problema ili korisnika' ); ?>>Prijava problema ili korisnika</option>
				<option<?php selected( $smena_tema, 'Saradnja i mediji' ); ?>>Saradnja i mediji</option>
				<option<?php selected( $smena_tema, 'Drugo' ); ?>>Drugo</option>
			</select>
		</div>
		<div>
			<label class="smena-label" for="k-poruka">Poruka</label>
			<textarea id="k-poruka" name="poruka" rows="5" class="smena-input" required minlength="10" placeholder="Napiši nam ukratko u čemu možemo da pomognemo."></textarea>
		</div>
		<div class="hidden" aria-hidden="true">
			<label for="k-website">Ne popunjavaj ovo polje</label>
			<input id="k-website" name="website" type="text" tabindex="-1" autocomplete="off">
		</div>
		<button type="submit" class="smena-btn">Pošalji poruku</button>
		<p class="smena-muted">Podatke iz forme koristimo samo da bismo ti odgovorili.</p>
	</form>
</div>
